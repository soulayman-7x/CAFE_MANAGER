<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\InventoryService;
use App\Services\MenuService;
use Core\Application;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class InventoryScreensTest extends TestCase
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

    public function testInventoryRecipesAndStocktakeScreensRenderBilingualAndSupportFullHttpFlow(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'UiInv_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('ui_inv_owner', 'UI Owner', $cred, 'ar', false);
        $authService->attemptLogin('ui_inv_owner', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();
        $gId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'g' LIMIT 1")->fetchColumn();
        $unitId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'unit' LIMIT 1")->fetchColumn();
        $mainLocId = (int) $this->pdo->query("SELECT id FROM stock_locations WHERE branch_id = {$this->branchId} AND is_default = 1 LIMIT 1")->fetchColumn();

        // AR RTL check
        $invAr = $this->app->handle(new Request('GET', '/inventory'));
        $this->assertSame(200, $invAr->status());
        $this->assertStringContainsString('lang="ar" dir="rtl"', $invAr->body());
        $this->assertStringContainsString('مواد المخزون', $invAr->body());

        // Create inventory item via POST /inventory/items/store
        $createItemResp = $this->app->handle(new Request('POST', '/inventory/items/store', '', [], [
            '_csrf_token' => $csrf,
            'sku' => 'UI-COFFEE',
            'name_ar' => 'بن عربي',
            'name_fr' => 'Café Arabica',
            'item_type' => 'raw',
            'base_unit_id' => (string) $gId,
            'minimum_stock' => '100.000',
            'weighted_cost' => '0.2500',
            'opening_quantity' => '500.000',
            'location_id' => (string) $mainLocId,
            'is_active' => '1',
        ]));
        $this->assertSame(302, $createItemResp->status());
        $itemId = (int) $this->pdo->query("SELECT id FROM inventory_items WHERE sku = 'UI-COFFEE' LIMIT 1")->fetchColumn();
        $this->assertGreaterThan(0, $itemId);

        // Create menu item & recipe via POST /recipes/store
        /** @var MenuService $menu */
        $menu = $this->app->make(MenuService::class);
        $catId = $menu->createCategory(['name_ar' => 'قهوة', 'name_fr' => 'Café', 'sort_order' => 1], '127.0.0.1', 'PHPUnit');
        $prodId = $menu->createProduct([
            'category_id' => $catId,
            'name_ar' => 'إسبريسو',
            'name_fr' => 'Espresso',
            'product_type' => 'drink',
            'station_type' => 'bar',
            'is_active' => '1',
        ], [[
            'name_ar' => 'عادي',
            'name_fr' => 'Standard',
            'sku' => 'ESP-UI',
            'price' => '15.00',
            'is_active' => '1',
        ]], [], null, '127.0.0.1', 'PHPUnit');
        $variantId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE product_id = {$prodId} LIMIT 1")->fetchColumn();

        $recipeResp = $this->app->handle(new Request('POST', '/recipes/store', '', [], [
            '_csrf_token' => $csrf,
            'code' => 'RCP-ESP-UI',
            'name_ar' => 'وصفة إسبريسو',
            'name_fr' => 'Recette Espresso',
            'variant_id' => (string) $variantId,
            'yield_quantity' => '1.000',
            'yield_unit_id' => (string) $unitId,
            'line_kind' => ['item'],
            'line_target_id' => [(string) $itemId],
            'line_quantity' => ['18.000'],
            'line_unit_id' => [(string) $gId],
        ]));
        $this->assertSame(302, $recipeResp->status());

        // Switch to FR LTR and verify recipes/costing/stocktakes render in French
        $this->app->handle(new Request('POST', '/locale', '', [], [
            '_csrf_token' => $csrf,
            'locale' => 'fr',
            'redirect_to' => '/recipes',
        ]));

        $recipesFr = $this->app->handle(new Request('GET', '/recipes'));
        $this->assertSame(200, $recipesFr->status());
        $this->assertStringContainsString('lang="fr" dir="ltr"', $recipesFr->body());
        $this->assertStringContainsString('RCP-ESP-UI', $recipesFr->body());
        $this->assertStringContainsString('4.50 DH', $recipesFr->body()); // 18 * 0.2500 = 4.50

        $movResp = $this->app->handle(new Request('GET', '/inventory/movements'));
        $this->assertSame(200, $movResp->status());
        $this->assertStringContainsString('UI-COFFEE', $movResp->body());

        // Start stocktake -> save count -> approve via HTTP
        $startSt = $this->app->handle(new Request('POST', '/stocktakes/start', '', [], [
            '_csrf_token' => $csrf,
            'location_id' => (string) $mainLocId,
            'notes' => 'UI check',
        ]));
        $this->assertSame(302, $startSt->status());
        $stId = (int) $this->pdo->query("SELECT id FROM stocktakes ORDER BY id DESC LIMIT 1")->fetchColumn();

        $stShow = $this->app->handle(new Request('GET', '/stocktakes/' . $stId));
        $this->assertSame(200, $stShow->status());

        $this->app->handle(new Request('POST', '/stocktakes/' . $stId . '/count', '', [], [
            '_csrf_token' => $csrf,
            'counts' => [$itemId => '490.000'],
        ]));
        $approveResp = $this->app->handle(new Request('POST', '/stocktakes/' . $stId . '/approve', '', [], [
            '_csrf_token' => $csrf,
        ]));
        $this->assertSame(302, $approveResp->status());

        /** @var InventoryService $invService */
        $invService = $this->app->make(InventoryService::class);
        $this->assertSame([], $invService->reconcileAll());
    }

    public function testRbacDeniesUnauthorizedAccessToInventoryRecipesAndStocktakes(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $cred = 'WaitUi_' . bin2hex(random_bytes(5));
        $userRepo->createUserWithRole(
            $this->branchId,
            'waiter_ui',
            password_hash($cred, PASSWORD_BCRYPT),
            'Waiter UI',
            'waiter',
            'ar',
            false
        );

        /** @var AuthService $auth */
        $auth = $this->app->make(AuthService::class);
        $auth->attemptLogin('waiter_ui', $cred, '127.0.0.1', 'PHPUnit');

        foreach (['/inventory', '/inventory/movements', '/recipes', '/stocktakes'] as $path) {
            $resp = $this->app->handle(new Request('GET', $path));
            $this->assertSame(403, $resp->status(), "Waiter must be denied {$path}");
        }
    }
}
