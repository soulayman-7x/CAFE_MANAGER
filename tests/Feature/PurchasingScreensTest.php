<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Repositories\PurchasingRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\InventoryService;
use Core\Application;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class PurchasingScreensTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private int $branchId;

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

        $this->branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
    }

    public function testPurchasingAndSupplierScreensRenderAndExecuteEndToEnd(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'PurUi_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('pur_ui_owner', 'Purchasing UI Owner', $cred, 'ar', false);
        $authService->attemptLogin('pur_ui_owner', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();
        $gId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'g' LIMIT 1")->fetchColumn();
        $kgId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'kg' LIMIT 1")->fetchColumn();

        /** @var InventoryService $inv */
        $inv = $this->app->make(InventoryService::class);
        $coffeeId = $inv->createItem([
            'sku' => 'COF-UI-PO',
            'name_ar' => 'بن الشراء',
            'name_fr' => 'Café Achat',
            'item_type' => 'raw',
            'base_unit_id' => $gId,
        ]);

        // Create supplier via POST /suppliers/store
        $supResp = $this->app->handle(new Request('POST', '/suppliers/store', '', [], [
            '_csrf_token' => $csrf,
            'code' => 'SUP-UI',
            'name' => 'Roaster Maroc',
            'phone' => '+212611223344',
            'is_active' => '1',
        ]));
        $this->assertSame(302, $supResp->status());
        $supId = (int) $this->pdo->query("SELECT id FROM suppliers WHERE code = 'SUP-UI' LIMIT 1")->fetchColumn();

        // AR view /suppliers
        $supAr = $this->app->handle(new Request('GET', '/suppliers'));
        $this->assertSame(200, $supAr->status());
        $this->assertStringContainsString('lang="ar" dir="rtl"', $supAr->body());
        $this->assertStringContainsString('Roaster Maroc', $supAr->body());

        // Create PO via POST /purchases/store
        $poStore = $this->app->handle(new Request('POST', '/purchases/store', '', [], [
            '_csrf_token' => $csrf,
            'supplier_id' => (string) $supId,
            'line_item_id' => [(string) $coffeeId],
            'line_unit_id' => [(string) $kgId],
            'line_quantity' => ['5.000'],
            'line_unit_cost' => ['180.0000'],
            'line_tax_rate' => ['0.00'],
        ]));
        $this->assertSame(302, $poStore->status());
        $poId = (int) $this->pdo->query('SELECT id FROM purchase_orders ORDER BY id DESC LIMIT 1')->fetchColumn();

        // Send and receive PO via HTTP
        $this->app->handle(new Request('POST', '/purchases/' . $poId . '/send', '', [], ['_csrf_token' => $csrf]));

        /** @var PurchasingRepository $purRepo */
        $purRepo = $this->app->make(PurchasingRepository::class);
        $poItems = $purRepo->itemsForPurchaseOrder($poId);
        $poiId = (int) $poItems[0]['id'];

        $recResp = $this->app->handle(new Request('POST', '/purchases/' . $poId . '/receive', '', [], [
            '_csrf_token' => $csrf,
            'create_invoice' => '1',
            'receive_qty' => [$poiId => '5.000'],
            'receive_cost' => [$poiId => '180.0000'],
        ]));
        $this->assertSame(302, $recResp->status());

        $invId = (int) $this->pdo->query('SELECT id FROM supplier_invoices ORDER BY id DESC LIMIT 1')->fetchColumn();
        $payResp = $this->app->handle(new Request('POST', '/purchases/invoices/' . $invId . '/pay', '', [], [
            '_csrf_token' => $csrf,
            'amount' => '900.00',
            'payment_method' => 'bank_transfer',
            'reference' => 'VIR-UI-900',
        ]));
        $this->assertSame(302, $payResp->status());

        // Switch to FR LTR and verify pages render cleanly
        $this->app->handle(new Request('POST', '/locale', '', [], [
            '_csrf_token' => $csrf,
            'locale' => 'fr',
            'redirect_to' => '/purchases',
        ]));

        foreach (['/purchases', '/purchases/' . $poId, '/purchases/invoices', '/purchases/invoices/' . $invId, '/suppliers/prices'] as $path) {
            $resp = $this->app->handle(new Request('GET', $path));
            $this->assertSame(200, $resp->status(), "Failed rendering {$path}");
            $this->assertStringContainsString('lang="fr" dir="ltr"', $resp->body());
        }

        $this->assertSame([], $inv->reconcileAll());
    }

    public function testWaiterCannotAccessPurchasingOrSuppliers(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $cred = 'WaitPur_' . bin2hex(random_bytes(5));
        $userRepo->createUserWithRole(
            $this->branchId,
            'waiter_pur',
            password_hash($cred, PASSWORD_BCRYPT),
            'Waiter Pur',
            'waiter',
            'ar',
            false
        );

        /** @var AuthService $auth */
        $auth = $this->app->make(AuthService::class);
        $auth->attemptLogin('waiter_pur', $cred, '127.0.0.1', 'PHPUnit');

        foreach (['/purchases', '/purchases/invoices', '/suppliers', '/suppliers/prices'] as $path) {
            $resp = $this->app->handle(new Request('GET', $path));
            $this->assertSame(403, $resp->status(), "Waiter must be denied {$path}");
        }
    }
}
