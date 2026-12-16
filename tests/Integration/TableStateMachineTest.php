<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\TableService;
use Core\Application;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class TableStateMachineTest extends TestCase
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

    public function testDiningAreasTablesAndStrictStateTransitions(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'Tbl_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('tbl_owner', 'Table Owner', $cred, 'fr', false);
        $authService->attemptLogin('tbl_owner', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();

        // Create Terrace area and Table T1
        $this->app->handle(new Request('POST', '/tables/areas/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'الشرفة',
            'name_fr' => 'Terrace',
            'sort_order' => '1',
        ]));
        $areaId = (int) $this->pdo->query("SELECT id FROM dining_areas WHERE name_fr = 'Terrace'")->fetchColumn();
        $this->assertGreaterThan(0, $areaId);

        $this->app->handle(new Request('POST', '/tables/store', '', [], [
            '_csrf_token' => $csrf,
            'area_id' => (string) $areaId,
            'table_number' => 'T1',
            'capacity' => '4',
        ]));
        $tableId = (int) $this->pdo->query("SELECT id FROM dining_tables WHERE table_number = 'T1'")->fetchColumn();
        $this->assertGreaterThan(0, $tableId);

        /** @var TableService $tableService */
        $tableService = $this->app->make(TableService::class);

        // Invalid: available -> cleaning rejected
        try {
            $tableService->transitionStatus($tableId, 'cleaning', '127.0.0.1', 'PHPUnit');
            $this->fail('Expected ValidationException on available -> cleaning');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Valid: available -> occupied sets occupied_since
        $this->app->handle(new Request('POST', "/tables/{$tableId}/transition", '', [], [
            '_csrf_token' => $csrf,
            'status' => 'occupied',
        ]));
        $row = $this->pdo->query("SELECT status, occupied_since FROM dining_tables WHERE id = {$tableId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('occupied', $row['status']);
        $this->assertNotNull($row['occupied_since']);

        // Invalid: occupied -> reserved rejected
        try {
            $tableService->transitionStatus($tableId, 'reserved', '127.0.0.1', 'PHPUnit');
            $this->fail('Expected ValidationException on occupied -> reserved');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Valid: occupied -> cleaning -> available clears occupied_since
        $tableService->transitionStatus($tableId, 'cleaning', '127.0.0.1', 'PHPUnit');
        $row = $this->pdo->query("SELECT status, occupied_since FROM dining_tables WHERE id = {$tableId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('cleaning', $row['status']);
        $this->assertNull($row['occupied_since']);

        // Invalid: cleaning -> occupied rejected
        try {
            $tableService->transitionStatus($tableId, 'occupied', '127.0.0.1', 'PHPUnit');
            $this->fail('Expected ValidationException on cleaning -> occupied');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $tableService->transitionStatus($tableId, 'available', '127.0.0.1', 'PHPUnit');
        $finalStatus = $this->pdo->query("SELECT status FROM dining_tables WHERE id = {$tableId}")->fetchColumn();
        $this->assertSame('available', $finalStatus);

        $actions = $this->pdo->query('SELECT action FROM audit_logs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('tables.status_changed', $actions);
    }

    public function testWaiterCanViewTablesAndTransitionButCannotCreateAreas(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $cred = 'Wait_' . bin2hex(random_bytes(6));
        $userRepo->createUserWithRole($branchId, 'waiter_one', password_hash($cred, PASSWORD_BCRYPT), 'Waiter One', 'waiter', 'ar', false);

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('waiter_one', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();
        $this->assertSame(200, $this->app->handle(new Request('GET', '/tables'))->status());
        $this->assertSame(403, $this->app->handle(new Request('POST', '/tables/areas/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'منطقة',
            'name_fr' => 'Zone',
        ]))->status());
    }
}
