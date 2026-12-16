<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\AuthService;
use App\Services\KitchenService;
use App\Services\MenuService;
use App\Services\OrderService;
use Core\Application;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Core\Request;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class KitchenFlowTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private OrderService $orders;
    private KitchenService $kitchen;
    private int $barVariantId;
    private int $kitchenVariantId;
    private int $directVariantId;

    protected function setUp(): void
    {
        putenv('APP_ENV=testing');
        $_ENV['APP_ENV'] = 'testing';
        $root = dirname(__DIR__, 2);
        $this->app = new Application($root);
        $this->app->loadRoutes();
        $this->pdo = $this->app->database()->pdo();
        $config = $this->app->config('database');
        (new Migrator($this->pdo, $root . '/database/migrations', (string) $config['database']))->fresh(true);
        (new CoreSeeder())->seed($this->pdo, $this->app->config('permissions'));

        /** @var AuthService $auth */
        $auth = $this->app->make(AuthService::class);
        $credential = 'Kit_' . bin2hex(random_bytes(6));
        $auth->installInitialOwner('kitchen_owner', 'Kitchen Owner', $credential, 'fr', false);
        $auth->attemptLogin('kitchen_owner', $credential, '127.0.0.1', 'PHPUnit');

        /** @var MenuService $menu */
        $menu = $this->app->make(MenuService::class);
        $categoryId = $menu->createCategory(['name_ar' => 'القائمة', 'name_fr' => 'Menu', 'sort_order' => 1], '127.0.0.1', 'PHPUnit');
        $this->barVariantId = $this->createProductVariant($menu, $categoryId, 'قهوة', 'Coffee', 'bar', 'KIT-BAR');
        $this->kitchenVariantId = $this->createProductVariant($menu, $categoryId, 'ساندويتش', 'Sandwich', 'kitchen', 'KIT-KIT');
        $this->directVariantId = $this->createProductVariant($menu, $categoryId, 'ماء', 'Water', 'direct', 'KIT-DIR');
        $this->orders = $this->app->make(OrderService::class);
        $this->kitchen = $this->app->make(KitchenService::class);
    }

    public function testConfirmationRoutesItemsAndPollingReturnsOnlyChanges(): void
    {
        $orderId = $this->orders->create('takeaway', null);
        $this->orders->addItem($orderId, $this->barVariantId, '1.000');
        $this->orders->addItem($orderId, $this->kitchenVariantId, '1.000');
        $this->orders->addItem($orderId, $this->directVariantId, '1.000');
        $this->orders->confirm($orderId);

        $barBoard = $this->kitchen->stationBoard('bar');
        $kitchenBoard = $this->kitchen->stationBoard('kitchen');
        $this->assertCount(1, $barBoard['tickets']);
        $this->assertCount(1, $kitchenBoard['tickets']);
        $this->assertSame('pending', $barBoard['tickets'][0]['items'][0]['status']);
        $this->assertSame('pending', $kitchenBoard['tickets'][0]['items'][0]['status']);

        $detail = $this->orders->getOrderDetail($orderId);
        $direct = array_values(array_filter($detail['items'], static fn (array $item): bool => $item['station_type_snapshot'] === 'direct'))[0];
        $this->assertSame('served', $direct['status']);

        $same = $this->kitchen->poll('bar', $barBoard['version']);
        $this->assertFalse($same['changed']);
        $this->assertSame([], $same['tickets']);
    }

    public function testPreparationTransitionsValidateAndNotifyWhenReady(): void
    {
        $orderId = $this->orders->create('takeaway', null);
        $this->orders->addItem($orderId, $this->barVariantId, '1.000');
        $this->orders->confirm($orderId);
        $itemId = (int) $this->kitchen->stationBoard('bar')['tickets'][0]['items'][0]['id'];

        try {
            $this->kitchen->transitionItem($itemId, 'ready');
            $this->fail('Pending item must not jump directly to ready.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame('preparing', $this->kitchen->transitionItem($itemId, 'preparing')['item_status']);
        $ready = $this->kitchen->transitionItem($itemId, 'ready');
        $this->assertSame('ready', $ready['item_status']);
        $this->assertSame('ready', $ready['ticket_status']);
        $this->assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM notifications WHERE type = 'order_ready'")->fetchColumn());
        $this->assertSame('served', $this->kitchen->transitionItem($itemId, 'served')['item_status']);

        $actions = $this->pdo->query("SELECT action FROM audit_logs WHERE action LIKE 'kitchen.%' ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('kitchen.tickets_created', $actions);
        $this->assertContains('kitchen.item_status_updated', $actions);
    }

    public function testCancellationReopenAndKitchenScreenArePermissionedAndAudited(): void
    {
        $orderId = $this->orders->create('takeaway', null);
        $this->orders->addItem($orderId, $this->barVariantId, '1.000');
        $this->orders->confirm($orderId);
        $itemId = (int) $this->kitchen->stationBoard('bar')['tickets'][0]['items'][0]['id'];
        $this->kitchen->transitionItem($itemId, 'preparing');

        $cancelled = $this->kitchen->cancelItem($itemId, 'Spilled during preparation');
        $this->assertSame('cancelled', $cancelled['item_status']);
        $row = $this->pdo->query("SELECT status, cancellation_reason FROM kitchen_ticket_items WHERE id = {$itemId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('cancelled', $row['status']);
        $this->assertSame('Spilled during preparation', $row['cancellation_reason']);
        $this->assertSame('pending', $this->kitchen->reopenItem($itemId)['item_status']);

        $screen = $this->app->handle(new Request('GET', '/kitchen/bar'));
        $this->assertSame(200, $screen->status());
        $this->assertStringContainsString('id="kitchen-screen"', $screen->body());
        $api = $this->app->handle(new Request('GET', '/api/kitchen/bar', '', ['since' => 0], [], ['x-requested-with' => 'XMLHttpRequest']));
        $this->assertSame(200, $api->status());
        $this->assertStringContainsString('"changed":true', $api->body());

        $actions = $this->pdo->query("SELECT action FROM audit_logs WHERE action LIKE 'kitchen.%' ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('kitchen.item_cancelled', $actions);
        $this->assertContains('kitchen.item_reopened', $actions);
    }

    private function createProductVariant(MenuService $menu, int $categoryId, string $nameAr, string $nameFr, string $station, string $sku): int
    {
        $productId = $menu->createProduct([
            'category_id' => $categoryId,
            'name_ar' => $nameAr,
            'name_fr' => $nameFr,
            'product_type' => 'drink',
            'station_type' => $station,
            'is_active' => '1',
        ], [[
            'name_ar' => 'عادي', 'name_fr' => 'Normal', 'sku' => $sku, 'price' => '10.00', 'is_active' => '1',
        ]], [], null, '127.0.0.1', 'PHPUnit');
        return (int) $this->pdo->query("SELECT id FROM product_variants WHERE product_id = {$productId} LIMIT 1")->fetchColumn();
    }
}
