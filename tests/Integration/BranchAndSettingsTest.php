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

final class BranchAndSettingsTest extends TestCase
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

    public function testOwnerCanManageBranchesAndSettingsWithAudit(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'Own_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('admin_owner', 'Admin Owner', $cred, 'fr', false);
        $authService->attemptLogin('admin_owner', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();

        // Create second branch
        $createResp = $this->app->handle(new Request('POST', '/branches/store', '', [], [
            '_csrf_token' => $csrf,
            'code' => 'casa_02',
            'name' => 'Casablanca Gueliz',
            'phone' => '0522000000',
            'address' => 'Av Mohammed V',
        ]));
        $this->assertSame(302, $createResp->status());

        $branchRow = $this->pdo->query("SELECT id, code, name FROM branches WHERE code = 'CASA_02'")->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($branchRow);
        $this->assertSame('Casablanca Gueliz', $branchRow['name']);

        // Update settings
        $settingsResp = $this->app->handle(new Request('POST', '/settings', '', [], [
            '_csrf_token' => $csrf,
            'cafe_name' => '7X Lounge',
            'currency' => 'MAD',
            'currency_symbol' => 'DH',
            'default_locale' => 'ar',
            'tax_enabled' => '1',
            'tax_rate' => '20.00',
            'tax_mode' => 'exclusive',
            'receipt_header' => 'Welcome to 7X',
            'receipt_footer' => 'Merci',
            'shift_mode' => 'per_cashier',
            'negative_stock_policy' => 'warn',
            'stock_deduction_timing' => 'on_payment',
        ]));
        $this->assertSame(302, $settingsResp->status());

        $taxRate = $this->pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'tax_rate'")->fetchColumn();
        $this->assertSame('20.00', $taxRate);

        $actions = $this->pdo->query('SELECT action FROM audit_logs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('branches.created', $actions);
        $this->assertContains('settings.updated', $actions);
    }

    public function testCashierIsDeniedBranchesAndSettingsRoutes(): void
    {
        /** @var UserRepository $users */
        $users = $this->app->make(UserRepository::class);
        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $cred = 'Cash_' . bin2hex(random_bytes(6));
        $users->createUserWithRole($branchId, 'cashier_deny', password_hash($cred, PASSWORD_BCRYPT), 'Cashier', 'cashier', 'ar', false);

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('cashier_deny', $cred, '127.0.0.1', 'PHPUnit');

        $this->assertSame(403, $this->app->handle(new Request('GET', '/branches'))->status());
        $this->assertSame(403, $this->app->handle(new Request('GET', '/settings'))->status());
    }
}
