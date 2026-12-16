<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\MenuService;
use App\Services\UploadService;
use Core\Application;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class MenuCatalogTest extends TestCase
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

    public function testCappuccinoSizesAddonsMinMaxSnapshotAndAudit(): void
    {
        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'Menu_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('menu_owner', 'Menu Owner', $cred, 'fr', false);
        $authService->attemptLogin('menu_owner', $cred, '127.0.0.1', 'PHPUnit');

        $csrf = $this->app->session()->csrfToken();

        // 1. Create Category: Hot Drinks
        $catResp = $this->app->handle(new Request('POST', '/menu/categories/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'مشروبات ساخنة',
            'name_fr' => 'Boissons Chaudes',
            'sort_order' => '1',
        ]));
        $this->assertSame(302, $catResp->status());
        $catId = (int) $this->pdo->query('SELECT id FROM categories LIMIT 1')->fetchColumn();

        // 2. Create Add-on Group (Milk Extras: required min=1, max=2) and 3 add-ons
        $this->app->handle(new Request('POST', '/menu/addons/groups/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'إضافات الحليب والنكهات',
            'name_fr' => 'Suppléments Lait & Arômes',
            'min_select' => '1',
            'max_select' => '2',
            'is_required' => '1',
        ]));
        $groupId = (int) $this->pdo->query('SELECT id FROM addon_groups LIMIT 1')->fetchColumn();

        $this->app->handle(new Request('POST', '/menu/addons/items/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'حليب اللوز',
            'name_fr' => 'Lait d amande',
            'price' => '5.00',
        ]));
        $this->app->handle(new Request('POST', '/menu/addons/items/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'فانيلا',
            'name_fr' => 'Sirop Vanille',
            'price' => '4.00',
        ]));
        $this->app->handle(new Request('POST', '/menu/addons/items/store', '', [], [
            '_csrf_token' => $csrf,
            'name_ar' => 'كراميل',
            'name_fr' => 'Sirop Caramel',
            'price' => '4.00',
        ]));

        $addonIds = $this->pdo->query('SELECT id FROM addons ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->app->handle(new Request('POST', "/menu/addons/groups/{$groupId}/assign", '', [], [
            '_csrf_token' => $csrf,
            'addon_ids' => $addonIds,
        ]));

        // 3. Create Cappuccino with S (15.00), M (20.00), L (25.00)
        $tax10Id = (int) $this->pdo->query("SELECT id FROM tax_rates WHERE rate = 10.00 LIMIT 1")->fetchColumn();
        $prodResp = $this->app->handle(new Request('POST', '/menu/products/store', '', [], [
            '_csrf_token' => $csrf,
            'category_id' => (string) $catId,
            'tax_rate_id' => (string) $tax10Id,
            'name_ar' => 'كابتشينو',
            'name_fr' => 'Cappuccino',
            'product_type' => 'drink',
            'station_type' => 'bar',
            'is_active' => '1',
            'addon_groups' => [(string) $groupId],
            'variants' => [
                ['name_ar' => 'صغير', 'name_fr' => 'Small', 'sku' => 'CAP-S', 'price' => '15.00', 'is_active' => '1'],
                ['name_ar' => 'متوسط', 'name_fr' => 'Medium', 'sku' => 'CAP-M', 'price' => '20.00', 'is_active' => '1'],
                ['name_ar' => 'كبير', 'name_fr' => 'Large', 'sku' => 'CAP-L', 'price' => '25.00', 'is_active' => '1'],
            ],
        ]));
        $this->assertSame(302, $prodResp->status());

        $productId = (int) $this->pdo->query("SELECT id FROM products WHERE name_fr = 'Cappuccino'")->fetchColumn();
        $this->assertGreaterThan(0, $productId);

        /** @var MenuService $menuService */
        $menuService = $this->app->make(MenuService::class);
        $mediumId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE sku = 'CAP-M'")->fetchColumn();
        $snap = $menuService->getVariantSnapshot($mediumId);

        $this->assertIsArray($snap);
        $this->assertSame('20.00', (string) $snap['unit_price']);
        $this->assertSame('10.00', (string) $snap['effective_tax_rate']);
        $this->assertSame('bar', $snap['station_type']);

        // 4. Add-on group min/max enforcement: 0 selected fails, 1 selected passes, 3 selected fails
        try {
            $menuService->validateSelectedAddons($productId, []);
            $this->fail('Expected ValidationException when required min=1 is not met.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $picked = $menuService->validateSelectedAddons($productId, [(int) $addonIds[0], (int) $addonIds[1]]);
        $this->assertCount(2, $picked);

        try {
            $menuService->validateSelectedAddons($productId, array_map('intval', $addonIds));
            $this->fail('Expected ValidationException when max=2 is exceeded.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // 5. Update variant price & verify audit entry
        $smallId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE sku = 'CAP-S'")->fetchColumn();
        $largeId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE sku = 'CAP-L'")->fetchColumn();
        $this->app->handle(new Request('POST', "/menu/products/{$productId}/update", '', [], [
            '_csrf_token' => $csrf,
            'category_id' => (string) $catId,
            'tax_rate_id' => (string) $tax10Id,
            'name_ar' => 'كابتشينو',
            'name_fr' => 'Cappuccino',
            'product_type' => 'drink',
            'station_type' => 'bar',
            'is_active' => '1',
            'addon_groups' => [(string) $groupId],
            'variants' => [
                ['id' => (string) $smallId, 'name_ar' => 'صغير', 'name_fr' => 'Small', 'sku' => 'CAP-S', 'price' => '16.00', 'is_active' => '1'],
                ['id' => (string) $mediumId, 'name_ar' => 'متوسط', 'name_fr' => 'Medium', 'sku' => 'CAP-M', 'price' => '20.00', 'is_active' => '1'],
                ['id' => (string) $largeId, 'name_ar' => 'كبير', 'name_fr' => 'Large', 'sku' => 'CAP-L', 'price' => '25.00', 'is_active' => '1'],
            ],
        ]));

        $actions = $this->pdo->query('SELECT action FROM audit_logs ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('menu.product_created', $actions);
        $this->assertContains('menu.product_updated', $actions);
    }

    public function testUploadServiceRejectsNonImageMimePayload(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'bad_upload_');
        file_put_contents($tmpFile, '<?php echo "unsafe"; ?>');

        try {
            /** @var UploadService $uploads */
            $uploads = $this->app->make(UploadService::class);
            $this->expectException(ValidationException::class);
            $uploads->storeMenuImage([
                'name' => 'shell.jpg',
                'type' => 'image/jpeg',
                'tmp_name' => $tmpFile,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($tmpFile),
            ]);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function testCashierCanViewMenuButIsDeniedMenuManage(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $cred = 'Cash_' . bin2hex(random_bytes(6));
        $userRepo->createUserWithRole($branchId, 'cashier_menu', password_hash($cred, PASSWORD_BCRYPT), 'Cashier Menu', 'cashier', 'ar', false);

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('cashier_menu', $cred, '127.0.0.1', 'PHPUnit');

        $this->assertSame(200, $this->app->handle(new Request('GET', '/menu'))->status());
        $this->assertSame(200, $this->app->handle(new Request('GET', '/menu/categories'))->status());
        $this->assertSame(403, $this->app->handle(new Request('GET', '/menu/products/create'))->status());
    }
}
