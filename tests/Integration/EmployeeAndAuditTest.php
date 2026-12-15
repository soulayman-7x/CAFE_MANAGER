<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use Core\Application;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class EmployeeAndAuditTest extends TestCase
{
    private Application $app;
    private PDO $pdo;

    protected function setUp(): void
    {
        putenv('APP_ENV=testing');
        $_ENV['APP_ENV'] = 'testing';

        $root = dirname(__DIR__, 2);
        $this->app = new Application($root);
        $this->app->loadRoutes();

        $dbConfig = $this->app->config('database');
        $this->pdo = $this->app->database()->pdo();

        $migrator = new Migrator($this->pdo, $root . '/database/migrations', (string) $dbConfig['database']);
        $migrator->fresh(true);
        (new CoreSeeder())->seed($this->pdo, $this->app->config('permissions'));
    }

    public function testEmployeeCrudLinkedUserSensitiveFieldGuardAndAuditViewer(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);

        $ownerCred = 'Own_' . bin2hex(random_bytes(6));
        $staffCred = 'Staff_' . bin2hex(random_bytes(6));

        $authService->installInitialOwner('emp_owner', 'Emp Owner', $ownerCred, 'fr', false);

        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $baristaId = $userRepo->createUserWithRole(
            $branchId,
            'barista_samir',
            password_hash($staffCred, PASSWORD_BCRYPT),
            'Samir Barista',
            'barista',
            'ar',
            false
        );

        // Login as owner -> create employee with salary linked to barista_samir
        $authService->attemptLogin('emp_owner', $ownerCred, '127.0.0.1', 'PHPUnit');
        $csrf = $this->app->session()->csrfToken();

        $storeResp = $this->app->handle(new Request('POST', '/employees/store', '', [], [
            '_csrf_token' => $csrf,
            'branch_id' => (string) $branchId,
            'employee_code' => 'EMP-001',
            'full_name' => 'Samir El Amrani',
            'phone' => '0612345678',
            'email' => 'samir@cafe.local',
            'job_title' => 'Head Barista',
            'hire_date' => '2026-01-10',
            'status' => 'active',
            'base_salary' => '4500.00',
            'linked_user_id' => (string) $baristaId,
        ]));
        $this->assertSame(302, $storeResp->status());

        // Verify users.employee_id link
        $linkedEmpId = (int) $this->pdo->query("SELECT employee_id FROM users WHERE id = {$baristaId}")->fetchColumn();
        $this->assertGreaterThan(0, $linkedEmpId);

        // Owner sees base_salary on /employees
        $ownerList = $this->app->handle(new Request('GET', '/employees'));
        $this->assertSame(200, $ownerList->status());
        $this->assertStringContainsString('4500.00 DH', $ownerList->body());
        $this->assertStringContainsString('barista_samir', $ownerList->body());

        // Owner can view & filter /audit-logs
        $auditResp = $this->app->handle(new Request('GET', '/audit-logs', '', ['entity_type' => 'employee']));
        $this->assertSame(200, $auditResp->status());
        $this->assertStringContainsString('employees.created', $auditResp->body());

        // Grant barista_samir ONLY employees.view (NOT employees.sensitive.view)
        $empViewPermId = (int) $this->pdo->query("SELECT id FROM permissions WHERE permission_key = 'employees.view'")->fetchColumn();
        $this->pdo->prepare(
            "INSERT INTO user_permissions (user_id, permission_id, effect, created_at, updated_at) VALUES (:u, :p, 'allow', UTC_TIMESTAMP(), UTC_TIMESTAMP())"
        )->execute(['u' => $baristaId, 'p' => $empViewPermId]);

        $authService->logout('127.0.0.1', 'PHPUnit');
        $authService->attemptLogin('barista_samir', $staffCred, '127.0.0.1', 'PHPUnit');

        // Barista sees employees list WITHOUT salary, and is denied /audit-logs & /employees/create
        $staffList = $this->app->handle(new Request('GET', '/employees'));
        $this->assertSame(200, $staffList->status());
        $this->assertStringContainsString('Samir El Amrani', $staffList->body());
        $this->assertStringNotContainsString('4500.00', $staffList->body());
        $this->assertSame(403, $this->app->handle(new Request('GET', '/employees/create'))->status());
        $this->assertSame(403, $this->app->handle(new Request('GET', '/audit-logs'))->status());
    }
}
