<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\UserManagementService;
use Core\Application;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class RbacManagementTest extends TestCase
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

    public function testRoleDenialMatrixAcrossAllRoles(): void
    {
        // Register sample protected routes for sensitive actions
        $this->app->router()->get('/gate/profit', static fn (): string => 'profit')->middleware('auth')->can('reports.profit.view');
        $this->app->router()->get('/gate/cancel-paid', static fn (): string => 'void')->middleware('auth')->can('orders.cancel_paid');

        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $cred = 'Mat_' . bin2hex(random_bytes(6));
        $hash = password_hash($cred, PASSWORD_BCRYPT);

        $matrix = [
            'cashier' => [
                'allowed' => ['/dashboard'],
                'denied' => ['/gate/profit', '/gate/cancel-paid', '/users', '/roles', '/settings', '/branches'],
            ],
            'waiter' => [
                'allowed' => ['/dashboard'],
                'denied' => ['/gate/profit', '/gate/cancel-paid', '/users', '/settings'],
            ],
            'barista' => [
                'allowed' => ['/dashboard'],
                'denied' => ['/gate/profit', '/users', '/settings'],
            ],
            'chef' => [
                'allowed' => ['/dashboard'],
                'denied' => ['/gate/profit', '/users', '/settings'],
            ],
            'accountant' => [
                'allowed' => ['/gate/profit'],
                'denied' => ['/gate/cancel-paid', '/users', '/roles'],
            ],
        ];

        foreach ($matrix as $role => $checks) {
            $uname = 'u_' . $role;
            $userRepo->createUserWithRole($branchId, $uname, $hash, ucfirst($role), $role, 'ar', false);
            $authService->attemptLogin($uname, $cred, '127.0.0.1', 'PHPUnit');

            foreach ($checks['allowed'] as $path) {
                $this->assertSame(200, $this->app->handle(new Request('GET', $path))->status(), "{$role} should access {$path}");
            }
            foreach ($checks['denied'] as $path) {
                $this->assertSame(403, $this->app->handle(new Request('GET', $path))->status(), "{$role} must be denied {$path}");
            }
        }
    }

    public function testUserManagementOverridesLimitsAuditAndSessionVersionBump(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $ownerCred = 'Own_' . bin2hex(random_bytes(6));
        $cashierCred = 'Cash_' . bin2hex(random_bytes(6));

        $authService->installInitialOwner('rbac_owner', 'RBAC Owner', $ownerCred, 'fr', false);
        $authService->attemptLogin('rbac_owner', $ownerCred, '127.0.0.1', 'PHPUnit');

        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $cashierRoleId = (int) $this->pdo->query("SELECT id FROM roles WHERE name = 'cashier' LIMIT 1")->fetchColumn();
        $csrf = $this->app->session()->csrfToken();

        // Owner creates a cashier via HTTP endpoint
        $storeResp = $this->app->handle(new Request('POST', '/users/store', '', [], [
            '_csrf_token' => $csrf,
            'branch_id' => (string) $branchId,
            'username' => 'cashier_new',
            'full_name' => 'New Cashier',
            'role_id' => (string) $cashierRoleId,
            'preferred_locale' => 'ar',
            'password' => $cashierCred,
        ]));
        $this->assertSame(302, $storeResp->status());

        $cashierId = (int) $this->pdo->query("SELECT id FROM users WHERE username = 'cashier_new'")->fetchColumn();
        $this->assertGreaterThan(0, $cashierId);

        $discountPermId = (int) $this->pdo->query("SELECT id FROM permissions WHERE permission_key = 'discounts.apply'")->fetchColumn();
        $profitPermId = (int) $this->pdo->query("SELECT id FROM permissions WHERE permission_key = 'reports.profit.view'")->fetchColumn();

        // Owner grants reports.profit.view + increases discounts.apply limit to 25.00%
        $permResp = $this->app->handle(new Request('POST', "/users/{$cashierId}/permissions/update", '', [], [
            '_csrf_token' => $csrf,
            'effects' => [
                $profitPermId => 'allow',
                $discountPermId => 'inherit',
            ],
            'max_percent' => [
                $discountPermId => '25',
            ],
        ]));
        $this->assertSame(302, $permResp->status());

        // Verify permissions_version incremented from 1 to 2 and audit row recorded
        $permVer = (int) $this->pdo->query("SELECT permissions_version FROM users WHERE id = {$cashierId}")->fetchColumn();
        $this->assertSame(2, $permVer);

        $auditActions = $this->pdo->query('SELECT action FROM audit_logs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('users.created', $auditActions);
        $this->assertContains('users.permissions_updated', $auditActions);

        // Cashier logs in with initial password (must_change_password=1), changes password, and checks custom override + limit
        /** @var UserManagementService $mgmt */
        $mgmt = $this->app->make(UserManagementService::class);
        $this->assertNotNull($mgmt);

        $authService->logout('127.0.0.1', 'PHPUnit');
        $loginRes = $authService->attemptLogin('cashier_new', $cashierCred, '127.0.0.1', 'PHPUnit');
        $this->assertTrue($loginRes['ok']);
        $this->assertTrue($this->app->auth()->can('reports.profit.view'));
        $this->assertSame('25.00', $this->app->auth()->limit('discounts.apply', 'max_percent'));

        // Simulate privilege change while cashier has stale auth_perm_version in session -> AuthMiddleware rotates CSRF & syncs version
        $this->pdo->exec("UPDATE users SET permissions_version = 3 WHERE id = {$cashierId}");
        $this->app->auth()->clearCache();
        $beforeCsrf = $this->app->session()->csrfToken();
        $this->app->handle(new Request('GET', '/password/change'));
        $afterCsrf = $this->app->session()->csrfToken();
        $this->assertNotSame($beforeCsrf, $afterCsrf);
        $this->assertSame(3, (int) $this->app->session()->get('auth_perm_version'));
    }
}
