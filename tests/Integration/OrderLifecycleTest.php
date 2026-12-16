<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\MenuService;
use App\Services\OrderService;
use App\Services\TableService;
use Core\Application;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class OrderLifecycleTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private OrderService $orders;
    private int $branchId;
    private int $table1Id;
    private int $table2Id;
    private int $capMediumId;
    private int $almondAddonId;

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

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $cred = 'Ord_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('ord_owner', 'Order Owner', $cred, 'fr', false);
        $authService->attemptLogin('ord_owner', $cred, '127.0.0.1', 'PHPUnit');

        $this->branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();

        /** @var TableService $tableSvc */
        $tableSvc = $this->app->make(TableService::class);
        $areaId = $tableSvc->createArea('الصالة', 'Salle', 1, '127.0.0.1', 'PHPUnit');
        $this->table1Id = $tableSvc->createTable($areaId, 'T1', 4, '127.0.0.1', 'PHPUnit');
        $this->table2Id = $tableSvc->createTable($areaId, 'T2', 4, '127.0.0.1', 'PHPUnit');

        /** @var MenuService $menuSvc */
        $menuSvc = $this->app->make(MenuService::class);
        $catId = $menuSvc->createCategory(['name_ar' => 'مشروبات', 'name_fr' => 'Boissons', 'sort_order' => 1], '127.0.0.1', 'PHPUnit');
        $groupId = $menuSvc->createAddonGroup('إضافات', 'Extras', 0, 2, false, '127.0.0.1', 'PHPUnit');
        $this->almondAddonId = $menuSvc->createAddon('حليب اللوز', 'Lait amande', '5.00', '127.0.0.1', 'PHPUnit');
        $menuSvc->assignAddonsToGroup($groupId, [$this->almondAddonId], '127.0.0.1', 'PHPUnit');

        $tax10Id = (int) $this->pdo->query("SELECT id FROM tax_rates WHERE rate = 10.00 LIMIT 1")->fetchColumn();
        $this->pdo->exec("UPDATE settings SET setting_value = '1' WHERE setting_key = 'tax_enabled'");

        $prodId = $menuSvc->createProduct([
            'category_id' => $catId,
            'tax_rate_id' => $tax10Id,
            'name_ar' => 'كابتشينو',
            'name_fr' => 'Cappuccino',
            'product_type' => 'drink',
            'station_type' => 'bar',
            'is_active' => '1',
        ], [
            ['name_ar' => 'متوسط', 'name_fr' => 'Medium', 'sku' => 'CAP-M', 'price' => '20.00', 'is_active' => '1'],
        ], [$groupId], null, '127.0.0.1', 'PHPUnit');

        $this->capMediumId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE product_id = {$prodId} LIMIT 1")->fetchColumn();
        $this->orders = $this->app->make(OrderService::class);
    }

    public function testIdempotentCreateCannotConfirmEmptyAndLifecycleMoveMergeHoldCancel(): void
    {
        $uuid = '11111111-1111-4111-8111-111111111111';
        $orderId1 = $this->orders->create('dine_in', $this->table1Id, null, 'Window', $uuid);
        $orderId2 = $this->orders->create('dine_in', $this->table1Id, null, 'Window', $uuid);

        // Double-click returns same order ID without error
        $this->assertSame($orderId1, $orderId2);

        // Confirming empty order rejected
        try {
            $this->orders->confirm($orderId1);
            $this->fail('Expected ValidationException when confirming empty order');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Add item with add-on: (20.00 + 5.00) * 2 = 50.00 DH
        $itemId = $this->orders->addItem($orderId1, $this->capMediumId, '2.000', [$this->almondAddonId], 'Extra hot');
        $detail = $this->orders->getOrderDetail($orderId1);
        $this->assertSame('50.00', $detail['order']['total']);
        $this->assertCount(1, $detail['items']);

        // Update item qty to 3 -> 75.00 DH
        $this->orders->updateItem($orderId1, $itemId, '3.000', 'Less sugar');
        $detail = $this->orders->getOrderDetail($orderId1);
        $this->assertSame('75.00', $detail['order']['total']);

        // Hold and resume
        $this->orders->hold($orderId1);
        $this->assertSame('held', $this->orders->getOrderDetail($orderId1)['order']['status']);
        $this->orders->resume($orderId1);
        $this->assertSame('open', $this->orders->getOrderDetail($orderId1)['order']['status']);

        // Move to Table 2 -> frees Table 1
        $this->orders->moveTable($orderId1, $this->table2Id);
        $t1Status = $this->pdo->query("SELECT status FROM dining_tables WHERE id = {$this->table1Id}")->fetchColumn();
        $t2Status = $this->pdo->query("SELECT status FROM dining_tables WHERE id = {$this->table2Id}")->fetchColumn();
        $this->assertSame('available', $t1Status);
        $this->assertSame('occupied', $t2Status);

        // Create second order on Table 1 and merge into orderId1
        $sourceId = $this->orders->create('dine_in', $this->table1Id);
        $this->orders->addItem($sourceId, $this->capMediumId, '1.000');
        $this->orders->merge($sourceId, $orderId1);

        $merged = $this->orders->getOrderDetail($orderId1);
        $this->assertSame('95.00', $merged['order']['total']); // 75.00 + 20.00
        $this->assertSame('cancelled', $this->orders->getOrderDetail($sourceId)['order']['status']);
        $this->assertSame('available', $this->pdo->query("SELECT status FROM dining_tables WHERE id = {$this->table1Id}")->fetchColumn());

        // Confirm order -> cannot edit/add items afterwards
        $this->orders->confirm($orderId1);
        $this->assertSame('confirmed', $this->orders->getOrderDetail($orderId1)['order']['status']);

        try {
            $this->orders->addItem($orderId1, $this->capMediumId, '1.000');
            $this->fail('Expected ValidationException when adding item after confirm');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Cancel confirmed unpaid order with reason -> table becomes cleaning
        $this->orders->cancel($orderId1, 'Customer left before payment');
        $this->assertSame('cancelled', $this->orders->getOrderDetail($orderId1)['order']['status']);
        $this->assertSame('cleaning', $this->pdo->query("SELECT status FROM dining_tables WHERE id = {$this->table2Id}")->fetchColumn());
    }

    public function testCashierDiscountLimitAndWaiterPaidCancelDenial(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $cashCred = 'Cash_' . bin2hex(random_bytes(6));
        $waitCred = 'Wait_' . bin2hex(random_bytes(6));
        $userRepo->createUserWithRole($this->branchId, 'pos_cashier', password_hash($cashCred, PASSWORD_BCRYPT), 'Cashier', 'cashier', 'fr', false);
        $userRepo->createUserWithRole($this->branchId, 'pos_waiter', password_hash($waitCred, PASSWORD_BCRYPT), 'Waiter', 'waiter', 'fr', false);

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('pos_cashier', $cashCred, '127.0.0.1', 'PHPUnit');

        $orderId = $this->orders->create('takeaway', null);
        $this->orders->addItem($orderId, $this->capMediumId, '5.000'); // 100.00 DH

        // Cashier can apply 10% (within limit)
        $this->orders->applyDiscount($orderId, '10.00');
        $this->assertSame('90.00', $this->orders->getOrderDetail($orderId)['order']['total']);

        // Cashier denied 15% (exceeds 10% limit) without manager approval
        try {
            $this->orders->applyDiscount($orderId, '15.00');
            $this->fail('Expected AuthorizationException on over-limit discount');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // Simulate paid order and test waiter cannot void paid order
        $this->pdo->exec("UPDATE orders SET payment_status = 'paid', paid_amount = 90.00 WHERE id = {$orderId}");
        $authService->attemptLogin('pos_waiter', $waitCred, '127.0.0.1', 'PHPUnit');

        $this->expectException(AuthorizationException::class);
        $this->orders->cancel($orderId, 'Waiter attempting void');
    }

    public function testSecondCashierCannotOpenAnAlreadyLockedDiningTable(): void
    {
        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $firstCred = 'TableA_' . bin2hex(random_bytes(6));
        $secondCred = 'TableB_' . bin2hex(random_bytes(6));
        $userRepo->createUserWithRole($this->branchId, 'table_cashier_a', password_hash($firstCred, PASSWORD_BCRYPT), 'Cashier A', 'cashier', 'fr', false);
        $userRepo->createUserWithRole($this->branchId, 'table_cashier_b', password_hash($secondCred, PASSWORD_BCRYPT), 'Cashier B', 'cashier', 'fr', false);

        /** @var AuthService $authService */
        $authService = $this->app->make(AuthService::class);
        $authService->attemptLogin('table_cashier_a', $firstCred, '127.0.0.1', 'PHPUnit');
        $this->orders->create('dine_in', $this->table1Id, null, null, 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa');

        $authService->attemptLogin('table_cashier_b', $secondCred, '127.0.0.1', 'PHPUnit');
        $this->expectException(ValidationException::class);
        $this->orders->create('dine_in', $this->table1Id, null, null, 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb');
    }
}
