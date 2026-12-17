<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\OrderType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Repositories\InventoryRepository;
use App\Repositories\PurchasingRepository;
use App\Services\AuthService;
use App\Services\InventoryService;
use App\Services\MenuService;
use App\Services\OrderService;
use App\Services\PurchasingService;
use App\Services\RecipeService;
use App\Services\SupplierService;
use Core\Application;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class PurchasingFlowTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private SupplierService $suppliers;
    private PurchasingService $purchasing;
    private PurchasingRepository $purchasingRepo;
    private InventoryService $inventory;
    private InventoryRepository $inventoryRepo;
    private MenuService $menu;
    private RecipeService $recipes;
    private OrderService $orders;
    private int $branchId;
    private int $mainLocId;
    private int $gId;
    private int $kgId;
    private int $unitId;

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
        $cred = 'Pur_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('pur_owner', 'Purchasing Owner', $cred, 'fr', false);
        $authService->attemptLogin('pur_owner', $cred, '127.0.0.1', 'PHPUnit');

        $this->branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $this->mainLocId = (int) $this->pdo->query("SELECT id FROM stock_locations WHERE branch_id = {$this->branchId} AND is_default = 1 LIMIT 1")->fetchColumn();
        $this->gId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'g' LIMIT 1")->fetchColumn();
        $this->kgId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'kg' LIMIT 1")->fetchColumn();
        $this->unitId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'unit' LIMIT 1")->fetchColumn();

        $this->suppliers = $this->app->make(SupplierService::class);
        $this->purchasing = $this->app->make(PurchasingService::class);
        $this->purchasingRepo = $this->app->make(PurchasingRepository::class);
        $this->inventory = $this->app->make(InventoryService::class);
        $this->inventoryRepo = $this->app->make(InventoryRepository::class);
        $this->menu = $this->app->make(MenuService::class);
        $this->recipes = $this->app->make(RecipeService::class);
        $this->orders = $this->app->make(OrderService::class);
    }

    public function testBuyCoffeeReceiveSellDrinksConsistentStockCostAndSupplierDebt(): void
    {
        $supA = $this->suppliers->createSupplier([
            'code' => 'SUP-ATLAS',
            'name' => 'Atlas Coffee Roasters',
            'phone' => '+212600000001',
        ]);

        $coffeeId = $this->inventory->createItem([
            'sku' => 'COF-PUR',
            'name_ar' => 'بن أرابيكا',
            'name_fr' => 'Café Arabica',
            'item_type' => 'raw',
            'base_unit_id' => $this->gId,
            'minimum_stock' => '500.000',
        ]);

        // Create PO for 10 kg coffee @ 200.00 MAD/kg (total 2000.00 DH)
        $poId = $this->purchasing->createPurchaseOrder([
            'supplier_id' => $supA,
            'notes' => 'Weekly coffee order',
        ], [[
            'inventory_item_id' => $coffeeId,
            'unit_id' => $this->kgId,
            'quantity_ordered' => '10.000',
            'unit_cost' => '200.0000',
            'tax_rate' => '0.00',
        ]]);

        // Creating a PO does NOT add stock
        $this->assertSame('0.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId));

        $poItems = $this->purchasingRepo->itemsForPurchaseOrder($poId);
        $poItemId = (int) $poItems[0]['id'];

        // Cannot receive before PO is sent
        try {
            $this->purchasing->receive($poId, [['po_item_id' => $poItemId, 'quantity_received' => '4.000']]);
            $this->fail('Expected ValidationException when receiving draft PO.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Send PO -> still 0 stock
        $this->purchasing->sendPurchaseOrder($poId);
        $this->assertSame('0.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId));

        // Partial receipt 1: 4 kg
        $rec1 = $this->purchasing->receive($poId, [[
            'po_item_id' => $poItemId,
            'quantity_received' => '4.000',
            'unit_cost' => '200.0000',
        ]], [
            'location_id' => $this->mainLocId,
            'due_date' => gmdate('Y-m-d', strtotime('+1 day')),
        ]);
        $this->assertSame(PurchaseOrderStatus::PartiallyReceived->value, $rec1['po_status']);
        $this->assertSame('4000.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId));

        // Over-receipt blocked (only 6 kg remaining, trying 7 kg)
        try {
            $this->purchasing->receive($poId, [['po_item_id' => $poItemId, 'quantity_received' => '7.000']]);
            $this->fail('Expected ValidationException for over-receipt.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Partial receipt 2: remaining 6 kg -> PO becomes received
        $rec2 = $this->purchasing->receive($poId, [[
            'po_item_id' => $poItemId,
            'quantity_received' => '6.000',
            'unit_cost' => '200.0000',
        ]], [
            'location_id' => $this->mainLocId,
            'due_date' => gmdate('Y-m-d', strtotime('+15 days')),
        ]);
        $this->assertSame(PurchaseOrderStatus::Received->value, $rec2['po_status']);
        $this->assertSame('10000.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId));

        $itemRow = $this->inventoryRepo->findItemById($coffeeId);
        $this->assertSame('0.2000', $itemRow['weighted_cost']);

        // Now sell 1 Espresso using 18 g coffee -> stock drops to 9982.000 g, COGS = 3.60 DH
        $catId = $this->menu->createCategory(['name_ar' => 'قهوة', 'name_fr' => 'Café', 'sort_order' => 1], '127.0.0.1', 'PHPUnit');
        $prodId = $this->menu->createProduct([
            'category_id' => $catId,
            'name_ar' => 'إسبريسو',
            'name_fr' => 'Espresso',
            'product_type' => 'drink',
            'station_type' => 'bar',
            'is_active' => '1',
        ], [[
            'name_ar' => 'عادي',
            'name_fr' => 'Standard',
            'sku' => 'ESP-PUR',
            'price' => '15.00',
            'is_active' => '1',
        ]], [], null, '127.0.0.1', 'PHPUnit');
        $varId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE product_id = {$prodId} LIMIT 1")->fetchColumn();

        $this->recipes->saveRecipe(null, [
            'code' => 'RCP-ESP-PUR',
            'name_ar' => 'وصفة إسبريسو',
            'name_fr' => 'Recette Espresso',
            'yield_quantity' => '1.000',
            'yield_unit_id' => $this->unitId,
            'variant_id' => $varId,
        ], [
            ['inventory_item_id' => $coffeeId, 'quantity' => '18.000', 'unit_id' => $this->gId],
        ]);

        $orderId = $this->orders->create(OrderType::Takeaway->value, null);
        $orderItemId = $this->orders->addItem($orderId, $varId, '1.000');
        $this->orders->confirm($orderId);

        $this->assertSame('9982.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId));
        $cogs = $this->pdo->query("SELECT cogs_snapshot FROM order_items WHERE id = {$orderItemId}")->fetchColumn();
        $this->assertSame('3.60', $cogs);

        // Supplier outstanding debt equals 800.00 + 1200.00 = 2000.00 DH
        $supRows = $this->suppliers->listSuppliers('SUP-ATLAS');
        $this->assertSame('2000.00', $supRows[0]['outstanding_balance']);

        // Pay invoice 1 partially (500.00 DH) with idempotency
        $inv1Id = (int) $rec1['invoice_id'];
        $uuid = 'pay-sup-1111';
        $p1 = $this->purchasing->payInvoice($inv1Id, '500.00', 'bank_transfer', 'VIR-001', 'Partial', $uuid);
        $p1Dup = $this->purchasing->payInvoice($inv1Id, '500.00', 'bank_transfer', 'VIR-001', 'Partial', $uuid);
        $this->assertSame($p1['payment_id'], $p1Dup['payment_id']);
        $this->assertSame(SupplierInvoiceStatus::Partial->value, $p1['invoice_status']);
        $this->assertSame('300.00', $p1['remaining']);

        // Overpayment rejected (> remaining 300.00 DH)
        try {
            $this->purchasing->payInvoice($inv1Id, '350.00', 'cash');
            $this->fail('Expected ValidationException when paying more than invoice balance.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Purchase return: return 1 kg @ 200.00 MAD against invoice 1 -> credits 200.00 DH and reverses 1000 g stock
        $this->purchasing->createReturn($supA, $poId, $inv1Id, $this->mainLocId, [[
            'inventory_item_id' => $coffeeId,
            'unit_id' => $this->kgId,
            'quantity' => '1.000',
            'unit_cost' => '200.0000',
        ]], 'Damaged bag');

        $this->assertSame('8982.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId));
        $inv1After = $this->purchasingRepo->findSupplierInvoiceById($inv1Id);
        $this->assertSame('500.00', $inv1After['paid_amount']);
        $this->assertSame('200.00', $inv1After['credited_amount']);
        $this->assertSame(SupplierInvoiceStatus::Partial->value, $inv1After['status']); // 800 - 500 - 200 = 100 remaining

        $this->assertSame([], $this->inventory->reconcileAll());
    }

    public function testPriceComparisonAgingAndDueNotifications(): void
    {
        $supA = $this->suppliers->createSupplier(['code' => 'SUP-A', 'name' => 'Supplier A']);
        $supB = $this->suppliers->createSupplier(['code' => 'SUP-B', 'name' => 'Supplier B']);

        $coffeeId = $this->inventory->createItem([
            'sku' => 'COF-COMP',
            'name_ar' => 'بن مقارنة',
            'name_fr' => 'Café comparaison',
            'item_type' => 'raw',
            'base_unit_id' => $this->gId,
        ]);

        // PO from Supplier A @ 210 MAD/kg
        $poA = $this->purchasing->createPurchaseOrder(['supplier_id' => $supA], [[
            'inventory_item_id' => $coffeeId,
            'unit_id' => $this->kgId,
            'quantity_ordered' => '2.000',
            'unit_cost' => '210.0000',
        ]]);
        $this->purchasing->sendPurchaseOrder($poA);
        $poAItems = $this->purchasingRepo->itemsForPurchaseOrder($poA);
        $this->purchasing->receive($poA, [['po_item_id' => (int) $poAItems[0]['id'], 'quantity_received' => '2.000']], [
            'due_date' => gmdate('Y-m-d', strtotime('-15 days')), // 1-30 days overdue bucket
        ]);

        // PO from Supplier B @ 190 MAD/kg (cheaper!)
        $poB = $this->purchasing->createPurchaseOrder(['supplier_id' => $supB], [[
            'inventory_item_id' => $coffeeId,
            'unit_id' => $this->kgId,
            'quantity_ordered' => '2.000',
            'unit_cost' => '190.0000',
        ]]);
        $this->purchasing->sendPurchaseOrder($poB);
        $poBItems = $this->purchasingRepo->itemsForPurchaseOrder($poB);
        $this->purchasing->receive($poB, [['po_item_id' => (int) $poBItems[0]['id'], 'quantity_received' => '2.000']], [
            'due_date' => gmdate('Y-m-d', strtotime('+2 days')), // due within 3 days
        ]);

        // Cheapest supplier appears first
        $cmp = $this->suppliers->priceComparison($coffeeId);
        $this->assertCount(2, $cmp);
        $this->assertSame('SUP-B', $cmp[0]['supplier_code']);
        $this->assertSame('190.0000', $cmp[0]['min_unit_cost']);

        // Aging buckets
        $aging = $this->suppliers->agingSummary(gmdate('Y-m-d'));
        $byCode = [];
        foreach ($aging as $row) {
            $byCode[$row['supplier_code']] = $row;
        }
        $this->assertSame('420.00', $byCode['SUP-A']['bucket_1_30']);
        $this->assertSame('380.00', $byCode['SUP-B']['current_amount']);

        // Due alerts trigger notifications
        $due = $this->purchasing->dueInvoiceAlertsAndNotify(3, true);
        $this->assertCount(2, $due);
        $notifCount = (int) $this->pdo->query("SELECT COUNT(*) FROM notifications WHERE reference_type = 'supplier_invoice'")->fetchColumn();
        $this->assertSame(2, $notifCount);
    }
}
