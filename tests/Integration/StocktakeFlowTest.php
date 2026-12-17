<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\StocktakeStatus;
use App\Repositories\InventoryRepository;
use App\Services\AuthService;
use App\Services\InventoryService;
use App\Services\StocktakeService;
use Core\Application;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class StocktakeFlowTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private InventoryService $inventory;
    private InventoryRepository $inventoryRepo;
    private StocktakeService $stocktakes;
    private int $mainLocId;
    private int $gId;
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
        $cred = 'Stk_' . bin2hex(random_bytes(6));
        $authService->installInitialOwner('stk_owner', 'Stocktake Owner', $cred, 'fr', false);
        $authService->attemptLogin('stk_owner', $cred, '127.0.0.1', 'PHPUnit');

        $branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $this->mainLocId = (int) $this->pdo->query("SELECT id FROM stock_locations WHERE branch_id = {$branchId} AND is_default = 1 LIMIT 1")->fetchColumn();
        $this->gId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'g' LIMIT 1")->fetchColumn();
        $this->unitId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'unit' LIMIT 1")->fetchColumn();

        $this->inventory = $this->app->make(InventoryService::class);
        $this->inventoryRepo = $this->app->make(InventoryRepository::class);
        $this->stocktakes = $this->app->make(StocktakeService::class);
    }

    public function testStartCountAndApproveStocktakePostsVarianceMovements(): void
    {
        $teaId = $this->inventory->createItem([
            'sku' => 'RAW-TEA',
            'name_ar' => 'شاي أخضر',
            'name_fr' => 'Thé vert',
            'item_type' => 'raw',
            'base_unit_id' => $this->gId,
            'weighted_cost' => '0.0800',
            'opening_quantity' => '500.000',
        ]);
        $lidId = $this->inventory->createItem([
            'sku' => 'PKG-LID',
            'name_ar' => 'غطاء كأس',
            'name_fr' => 'Couvercle',
            'item_type' => 'packaging',
            'base_unit_id' => $this->unitId,
            'weighted_cost' => '0.2000',
            'opening_quantity' => '40.000',
        ]);

        $stId = $this->stocktakes->start($this->mainLocId, 'Monthly count');
        $this->stocktakes->recordCounts($stId, [
            $teaId => '450.000', // -50g shortage
            $lidId => '43.000',  // +3 lids surplus
        ], [
            $teaId => 'Moisture loss',
        ]);

        $detail = $this->stocktakes->findWithItems($stId);
        $this->assertNotNull($detail);
        $this->assertSame(StocktakeStatus::InProgress->value, $detail['stocktake']['status']);

        $this->stocktakes->approve($stId);

        $approved = $this->stocktakes->findWithItems($stId);
        $this->assertSame(StocktakeStatus::Approved->value, $approved['stocktake']['status']);
        $this->assertNotNull($approved['stocktake']['approved_at']);

        // Balances match physical counts & movements balance out cleanly
        $this->assertSame('450.000', $this->inventoryRepo->getBalanceQuantity($teaId, $this->mainLocId));
        $this->assertSame('43.000', $this->inventoryRepo->getBalanceQuantity($lidId, $this->mainLocId));
        $this->assertSame([], $this->inventory->reconcileAll());

        // Cannot approve an already approved stocktake
        $this->expectException(ValidationException::class);
        $this->stocktakes->approve($stId);
    }
}
