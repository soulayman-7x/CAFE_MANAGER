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

final class AuthFlowTest extends TestCase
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

    public function testUnauthenticatedDashboardRedirectsToLogin(): void
    {
        $response = $this->app->handle(new Request('GET', '/dashboard'));
        $this->assertSame(302, $response->status());
        $this->assertSame('/login', $response->headers()['Location'] ?? '');
    }

    public function testPostLoginWithoutCsrfReturns419(): void
    {
        $response = $this->app->handle(new Request('POST', '/login', '', [], [
            'username' => 'owner',
        ]));
        $this->assertSame(419, $response->status());
    }

    public function testInstallOwnerLoginMustChangePasswordAndDashboardFlow(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $firstCred = 'Init_' . bin2hex(random_bytes(6));
        $nextCred = 'Next_' . bin2hex(random_bytes(6));

        $ownerId = $authService->installInitialOwner('owner_test', 'Test Owner', $firstCred, 'fr', true);
        $this->assertGreaterThan(0, $ownerId);

        // First GET /login renders 200 and issues CSRF token
        $loginPage = $this->app->handle(new Request('GET', '/login'));
        $this->assertSame(200, $loginPage->status());
        $csrf = $this->app->session()->csrfToken();

        // Login with initial credentials -> redirects to /password/change
        $loginResp = $this->app->handle(new Request('POST', '/login', '', [], [
            '_csrf_token' => $csrf,
            'username' => 'owner_test',
            'password' => $firstCred,
        ]));
        $this->assertSame(302, $loginResp->status());
        $this->assertSame('/password/change', $loginResp->headers()['Location'] ?? '');
        $this->assertTrue($this->app->auth()->check());

        // CSRF token rotated on login
        $newCsrf = $this->app->session()->csrfToken();
        $this->assertNotSame($csrf, $newCsrf);

        // Accessing /dashboard while must_change_password=1 redirects back to /password/change
        $blockedDash = $this->app->handle(new Request('GET', '/dashboard'));
        $this->assertSame(302, $blockedDash->status());
        $this->assertSame('/password/change', $blockedDash->headers()['Location'] ?? '');

        // Change password -> redirects to /dashboard and clears must_change_password
        $changeResp = $this->app->handle(new Request('POST', '/password/change', '', [], [
            '_csrf_token' => $newCsrf,
            'current_password' => $firstCred,
            'new_password' => $nextCred,
            'new_password_confirmation' => $nextCred,
        ]));
        $this->assertSame(302, $changeResp->status());
        $this->assertSame('/dashboard', $changeResp->headers()['Location'] ?? '');

        $dashResp = $this->app->handle(new Request('GET', '/dashboard'));
        $this->assertSame(200, $dashResp->status());
        $this->assertStringContainsString('Test Owner', $dashResp->body());

        // Verify audit trail rows written
        $actions = $this->pdo->query('SELECT action FROM audit_logs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('auth.owner_installed', $actions);
        $this->assertContains('auth.login_success', $actions);
        $this->assertContains('auth.password_changed', $actions);
    }

    public function testLoginThrottlingLocksOutAfterFiveFailures(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $validInput = 'Valid_' . bin2hex(random_bytes(6));
        $badInput = 'Wrong_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('throttled_user', 'Throttled', $validInput, 'ar', false);

        for ($i = 0; $i < 5; $i++) {
            $res = $authService->attemptLogin('throttled_user', $badInput, '192.168.10.50', 'PHPUnit');
            $this->assertFalse($res['ok']);
            $this->assertFalse($res['locked'] ?? false);
        }

        // 6th attempt even with real credentials is locked out
        $lockedRes = $authService->attemptLogin('throttled_user', $validInput, '192.168.10.50', 'PHPUnit');
        $this->assertFalse($lockedRes['ok']);
        $this->assertTrue($lockedRes['locked'] ?? false);
        $this->assertSame('auth.too_many_attempts', $lockedRes['error_key'] ?? '');
    }

    public function testRbacRouteEnforcementOverridesAndLimits(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $credInput = 'Cash_' . bin2hex(random_bytes(6));
        $hash = password_hash($credInput, PASSWORD_BCRYPT);

        $cashierId = $userRepo->createUserWithRole($branchId, 'cashier_one', $hash, 'Cashier One', 'cashier', 'fr', false);

        // Register a permission-protected route dynamically for test
        $this->app->router()->get('/test-profit', static fn (): string => 'profit-secret')
            ->middleware('auth')
            ->can('reports.profit.view');

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('cashier_one', $credInput, '127.0.0.1', 'PHPUnit');

        // Cashier denied reports.profit.view -> 403
        $denied = $this->app->handle(new Request('GET', '/test-profit'));
        $this->assertSame(403, $denied->status());
        $this->assertSame('10.00', $this->app->auth()->limit('discounts.apply', 'max_percent'));

        // Explicit user allow override beats role
        $permId = (int) $this->pdo->query("SELECT id FROM permissions WHERE permission_key = 'reports.profit.view'")->fetchColumn();
        $this->pdo->prepare(
            "INSERT INTO user_permissions (user_id, permission_id, effect, created_at, updated_at) VALUES (:u, :p, 'allow', UTC_TIMESTAMP(), UTC_TIMESTAMP())"
        )->execute(['u' => $cashierId, 'p' => $permId]);
        $this->app->auth()->clearCache();

        $allowed = $this->app->handle(new Request('GET', '/test-profit'));
        $this->assertSame(200, $allowed->status());
        $this->assertSame('profit-secret', $allowed->body());

        // Explicit user deny override beats even owner
        $ownerId = $authService->installInitialOwner('owner_denied', 'Owner', $credInput, 'ar', false);
        $this->pdo->prepare(
            "INSERT INTO user_permissions (user_id, permission_id, effect, created_at, updated_at) VALUES (:u, :p, 'deny', UTC_TIMESTAMP(), UTC_TIMESTAMP())"
        )->execute(['u' => $ownerId, 'p' => $permId]);

        $authService->attemptLogin('owner_denied', $credInput, '127.0.0.1', 'PHPUnit');
        $ownerDenied = $this->app->handle(new Request('GET', '/test-profit'));
        $this->assertSame(403, $ownerDenied->status());
    }
}
