<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\OrderType;
use App\Repositories\InventoryRepository;
use App\Services\AuthService;
use App\Services\CostingService;
use App\Services\InventoryService;
use App\Services\MenuService;
use App\Services\OrderService;
use App\Services\RecipeService;
use Core\Application;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class RecipeCostingAndSaleDeductionTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private InventoryService $inventory;
    private InventoryRepository $inventoryRepo;
    private RecipeService $recipes;
    private CostingService $costing;
    private OrderService $orders;
    private MenuService $menu;
    private int $branchId;
    private int $mainLocId;
    private int $gId;
    private int $kgId;
    private int $mlId;
    private int $lId;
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
        $cred = 'Rec_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('rec_owner', 'Recipe Owner', $cred, 'fr', false);
        $authService->attemptLogin('rec_owner', $cred, '127.0.0.1', 'PHPUnit');

        $this->branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $this->mainLocId = (int) $this->pdo->query("SELECT id FROM stock_locations WHERE branch_id = {$this->branchId} AND is_default = 1 LIMIT 1")->fetchColumn();
        $this->gId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'g' LIMIT 1")->fetchColumn();
        $this->kgId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'kg' LIMIT 1")->fetchColumn();
        $this->mlId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'ml' LIMIT 1")->fetchColumn();
        $this->lId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'l' LIMIT 1")->fetchColumn();
        $this->unitId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'unit' LIMIT 1")->fetchColumn();

        $this->inventory = $this->app->make(InventoryService::class);
        $this->inventoryRepo = $this->app->make(InventoryRepository::class);
        $this->recipes = $this->app->make(RecipeService::class);
        $this->costing = $this->app->make(CostingService::class);
        $this->orders = $this->app->make(OrderService::class);
        $this->menu = $this->app->make(MenuService::class);
    }

    public function testCappuccinoRecipeSaleDeductionCogsSnapshotAndCancelReversal(): void
    {
        // Inventory items
        $coffeeId = $this->inventory->createItem([
            'sku' => 'RAW-COFFEE',
            'name_ar' => 'قهوة مطحونة',
            'name_fr' => 'Café grains',
            'item_type' => 'raw',
            'base_unit_id' => $this->gId,
        ]);
        // 1 kg @ 200.00 MAD => 1000 g @ 0.2000 MAD/g
        $this->inventory->receive($coffeeId, $this->mainLocId, '1.000', $this->kgId, '200.0000');

        $milkId = $this->inventory->createItem([
            'sku' => 'RAW-MILK',
            'name_ar' => 'حليب',
            'name_fr' => 'Lait',
            'item_type' => 'raw',
            'base_unit_id' => $this->mlId,
        ]);
        // 2 L @ 20.00 MAD/L => 2000 ml @ 0.0200 MAD/ml
        $this->inventory->receive($milkId, $this->mainLocId, '2.000', $this->lId, '20.0000');

        $cupId = $this->inventory->createItem([
            'sku' => 'PKG-CUP-M',
            'name_ar' => 'كأس وسط',
            'name_fr' => 'Gobelet M',
            'item_type' => 'packaging',
            'base_unit_id' => $this->unitId,
            'weighted_cost' => '0.5000',
            'opening_quantity' => '100.000',
        ]);

        $almondMilkId = $this->inventory->createItem([
            'sku' => 'RAW-ALMOND',
            'name_ar' => 'حليب اللوز',
            'name_fr' => 'Lait amande',
            'item_type' => 'raw',
            'base_unit_id' => $this->mlId,
        ]);
        // 1 L @ 30.00 MAD => 1000 ml @ 0.0300 MAD/ml
        $this->inventory->receive($almondMilkId, $this->mainLocId, '1.000', $this->lId, '30.0000');

        $bottleInvId = $this->inventory->createItem([
            'sku' => 'DIR-WATER',
            'name_ar' => 'قنينة ماء 50cl',
            'name_fr' => 'Eau 50cl',
            'item_type' => 'direct',
            'base_unit_id' => $this->unitId,
            'weighted_cost' => '2.0000',
            'opening_quantity' => '10.000',
        ]);

        // Menu items
        $catId = $this->menu->createCategory(['name_ar' => 'قهوة', 'name_fr' => 'Café', 'sort_order' => 1], '127.0.0.1', 'PHPUnit');
        $addonGroupId = $this->menu->createAddonGroup('حليب نباتي', 'Laits végétaux', 0, 2, false, '127.0.0.1', 'PHPUnit');
        $almondAddonId = $this->menu->createAddon('حليب اللوز', 'Lait amande', '5.00', '127.0.0.1', 'PHPUnit');
        $this->menu->assignAddonsToGroup($addonGroupId, [$almondAddonId], '127.0.0.1', 'PHPUnit');

        $capProdId = $this->menu->createProduct([
            'category_id' => $catId,
            'name_ar' => 'كابوتشينو',
            'name_fr' => 'Cappuccino',
            'product_type' => 'drink',
            'station_type' => 'bar',
            'is_active' => '1',
        ], [[
            'name_ar' => 'وسط',
            'name_fr' => 'M',
            'sku' => 'CAP-M',
            'price' => '20.00',
            'is_active' => '1',
        ]], [$addonGroupId], null, '127.0.0.1', 'PHPUnit');
        $capVarMId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE product_id = {$capProdId} LIMIT 1")->fetchColumn();

        $waterProdId = $this->menu->createProduct([
            'category_id' => $catId,
            'name_ar' => 'ماء معدني',
            'name_fr' => 'Eau minérale',
            'product_type' => 'direct_sale',
            'station_type' => 'cold_drinks',
            'is_active' => '1',
        ], [[
            'name_ar' => '50cl',
            'name_fr' => '50cl',
            'sku' => 'WAT-50',
            'price' => '8.00',
            'is_active' => '1',
        ]], [], null, '127.0.0.1', 'PHPUnit');
        $waterVarId = (int) $this->pdo->query("SELECT id FROM product_variants WHERE product_id = {$waterProdId} LIMIT 1")->fetchColumn();

        // Attach recipe to Cappuccino M: 18g coffee + 150ml milk + 1 cup M
        $capRecipeId = $this->recipes->saveRecipe(null, [
            'code' => 'RCP-CAP-M',
            'name_ar' => 'وصفة كابوتشينو وسط',
            'name_fr' => 'Recette Cappuccino M',
            'yield_quantity' => '1.000',
            'yield_unit_id' => $this->unitId,
            'variant_id' => $capVarMId,
        ], [
            ['inventory_item_id' => $coffeeId, 'quantity' => '18.000', 'unit_id' => $this->gId],
            ['inventory_item_id' => $milkId, 'quantity' => '150.000', 'unit_id' => $this->mlId],
            ['inventory_item_id' => $cupId, 'quantity' => '1.000', 'unit_id' => $this->unitId],
        ]);

        // Attach recipe to Almond milk addon: 100ml almond milk
        $this->recipes->saveRecipe(null, [
            'code' => 'RCP-ADD-ALMOND',
            'name_ar' => 'إضافة حليب اللوز',
            'name_fr' => 'Extra lait amande',
            'yield_quantity' => '1.000',
            'yield_unit_id' => $this->unitId,
            'addon_id' => $almondAddonId,
        ], [
            ['inventory_item_id' => $almondMilkId, 'quantity' => '100.000', 'unit_id' => $this->mlId],
        ]);

        // Link direct water item 1:1
        $this->recipes->linkDirectInventoryItem($waterProdId, $bottleInvId);

        // Verify live cost & margin calculation on Cappuccino M (18*0.20 + 150*0.02 + 1*0.50 = 7.1000)
        $margin = $this->costing->calculateVariantMargin($capVarMId);
        $this->assertNotNull($margin);
        $this->assertSame('7.1000', $margin['cost_price']);
        $this->assertSame('12.90', $margin['margin_amount']);
        $this->assertSame('64.50', $margin['margin_percent']);

        // Create takeaway order: 2x Cappuccino M (w/ Almond Milk) + 1x Water
        $orderId = $this->orders->create(OrderType::Takeaway->value, null);
        $capItemId = $this->orders->addItem($orderId, $capVarMId, '2.000', [$almondAddonId]);
        $watItemId = $this->orders->addItem($orderId, $waterVarId, '1.000');

        // Confirm order -> deducts stock in same transaction
        $this->orders->confirm($orderId);

        // Expected deductions:
        // Coffee: 1000 - (2*18) = 964.000 g
        // Milk: 2000 - (2*150) = 1700.000 ml
        // Cup: 100 - 2 = 98.000
        // Almond milk: 1000 - (2*100) = 800.000 ml
        // Water: 10 - 1 = 9.000
        $this->assertSame('964.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId));
        $this->assertSame('1700.000', $this->inventoryRepo->getBalanceQuantity($milkId, $this->mainLocId));
        $this->assertSame('98.000', $this->inventoryRepo->getBalanceQuantity($cupId, $this->mainLocId));
        $this->assertSame('800.000', $this->inventoryRepo->getBalanceQuantity($almondMilkId, $this->mainLocId));
        $this->assertSame('9.000', $this->inventoryRepo->getBalanceQuantity($bottleInvId, $this->mainLocId));

        // Verify COGS snapshot recorded on order_items (2*7.10 + 2*3.00 = 20.20; water = 2.00)
        $capRow = $this->pdo->query("SELECT cogs_snapshot FROM order_items WHERE id = {$capItemId}")->fetch(PDO::FETCH_ASSOC);
        $watRow = $this->pdo->query("SELECT cogs_snapshot FROM order_items WHERE id = {$watItemId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('20.20', $capRow['cogs_snapshot']);
        $this->assertSame('2.00', $watRow['cogs_snapshot']);

        // Receive coffee at higher price later -> existing order_items.cogs_snapshot must remain immutable!
        $this->inventory->receive($coffeeId, $this->mainLocId, '1.000', $this->kgId, '400.0000');
        $capRowAfter = $this->pdo->query("SELECT cogs_snapshot FROM order_items WHERE id = {$capItemId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('20.20', $capRowAfter['cogs_snapshot']);

        // Cancel order -> reverses exact deducted amounts back to stock
        $this->orders->cancel($orderId, 'Customer changed mind');
        $this->assertSame('2000.000', $this->inventoryRepo->getBalanceQuantity($coffeeId, $this->mainLocId)); // 964 + 1000 new + 36 reversed
        $this->assertSame('2000.000', $this->inventoryRepo->getBalanceQuantity($milkId, $this->mainLocId));
        $this->assertSame('100.000', $this->inventoryRepo->getBalanceQuantity($cupId, $this->mainLocId));
        $this->assertSame('1000.000', $this->inventoryRepo->getBalanceQuantity($almondMilkId, $this->mainLocId));
        $this->assertSame('10.000', $this->inventoryRepo->getBalanceQuantity($bottleInvId, $this->mainLocId));

        $this->assertSame([], $this->inventory->reconcileAll());
    }

    public function testSubRecipeExplosionAndCycleRejection(): void
    {
        $sugarId = $this->inventory->createItem([
            'sku' => 'RAW-SUGAR',
            'name_ar' => 'سكر',
            'name_fr' => 'Sucre',
            'item_type' => 'raw',
            'base_unit_id' => $this->gId,
            'weighted_cost' => '0.0100',
            'opening_quantity' => '1000.000',
        ]);

        // Sub-recipe A: Simple Syrup yields 500 ml using 250g sugar (=> 0.5g sugar per 1ml syrup)
        $subAId = $this->recipes->saveRecipe(null, [
            'code' => 'SUB-SYRUP-A',
            'name_ar' => 'شراب السكر',
            'name_fr' => 'Sirop simple',
            'yield_quantity' => '500.000',
            'yield_unit_id' => $this->mlId,
            'is_sub_recipe' => 1,
        ], [
            ['inventory_item_id' => $sugarId, 'quantity' => '250.000', 'unit_id' => $this->gId],
        ]);

        // Sub-recipe B uses 100 ml of Sub-recipe A
        $subBId = $this->recipes->saveRecipe(null, [
            'code' => 'SUB-SYRUP-B',
            'name_ar' => 'شراب مركب',
            'name_fr' => 'Sirop composé',
            'yield_quantity' => '100.000',
            'yield_unit_id' => $this->mlId,
            'is_sub_recipe' => 1,
        ], [
            ['sub_recipe_id' => $subAId, 'quantity' => '100.000', 'unit_id' => $this->mlId],
        ]);

        $exploded = $this->recipes->explodeRecipe($subBId, '1.000');
        $this->assertSame('50.000', $exploded[$sugarId]);

        // Cycle check: updating Sub-recipe A to depend on Sub-recipe B must throw ValidationException
        $this->expectException(ValidationException::class);
        $this->recipes->saveRecipe($subAId, [
            'code' => 'SUB-SYRUP-A',
            'name_ar' => 'شراب السكر',
            'name_fr' => 'Sirop simple',
            'yield_quantity' => '500.000',
            'yield_unit_id' => $this->mlId,
            'is_sub_recipe' => 1,
        ], [
            ['sub_recipe_id' => $subBId, 'quantity' => '10.000', 'unit_id' => $this->mlId],
        ]);
    }
}
