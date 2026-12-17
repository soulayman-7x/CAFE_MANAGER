<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\InventoryRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\InventoryService;
use Core\Application;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use Core\Migrator;
use Database\Seeders\CoreSeeder;
use PDO;
use PHPUnit\Framework\TestCase;

final class InventoryLedgerTest extends TestCase
{
    private Application $app;
    private PDO $pdo;
    private InventoryService $inventory;
    private InventoryRepository $repo;
    private int $branchId;
    private int $ownerId;
    private int $gUnitId;
    private int $kgUnitId;
    private int $unitUnitId;
    private int $mainLocId;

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
        $cred = 'Inv_' . bin2hex(random_bytes(6));
        $this->ownerId = $authService->installInitialOwner('inv_owner', 'Inventory Owner', $cred, 'fr', false);
        $authService->attemptLogin('inv_owner', $cred, '127.0.0.1', 'PHPUnit');

        $this->branchId = (int) $this->pdo->query("SELECT id FROM branches WHERE code = 'MAIN' LIMIT 1")->fetchColumn();
        $this->mainLocId = (int) $this->pdo->query("SELECT id FROM stock_locations WHERE branch_id = {$this->branchId} AND is_default = 1 LIMIT 1")->fetchColumn();
        $this->gUnitId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'g' LIMIT 1")->fetchColumn();
        $this->kgUnitId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'kg' LIMIT 1")->fetchColumn();
        $this->unitUnitId = (int) $this->pdo->query("SELECT id FROM units WHERE code = 'unit' LIMIT 1")->fetchColumn();

        $this->inventory = $this->app->make(InventoryService::class);
        $this->repo = $this->app->make(InventoryRepository::class);
    }

    public function testReceiveUnitConversionAndWeightedAverageCost(): void
    {
        $coffeeId = $this->inventory->createItem([
            'sku' => 'COF-ARABICA',
            'name_ar' => 'حبوب قهوة أرابيكا',
            'name_fr' => 'Grains café Arabica',
            'item_type' => 'raw',
            'base_unit_id' => $this->gUnitId,
            'minimum_stock' => '250.000',
        ]);

        // Receive 1 kg @ 100.00 MAD/kg => 1000.000 g @ 0.1000 MAD/g
        $r1 = $this->inventory->receive($coffeeId, $this->mainLocId, '1.000', $this->kgUnitId, '100.0000', [
            'reason' => 'PO-001 receipt',
        ]);
        $this->assertSame('1000.000', $r1['base_quantity']);
        $this->assertSame('1000.000', $r1['new_balance']);
        $this->assertSame('0.1000', $r1['weighted_cost']);

        // Receive 1 kg @ 120.00 MAD/kg => total 2000.000 g, weighted_cost = 0.1100 MAD/g
        $r2 = $this->inventory->receive($coffeeId, $this->mainLocId, '1.000', $this->kgUnitId, '120.0000', [
            'reason' => 'PO-002 receipt',
        ]);
        $this->assertSame('2000.000', $r2['new_balance']);
        $this->assertSame('0.1100', $r2['weighted_cost']);

        $this->assertSame([], $this->inventory->reconcileAll());
    }

    public function testFefoBatchDeductionAndReversal(): void
    {
        $milkId = $this->inventory->createItem([
            'sku' => 'MILK-FRESH',
            'name_ar' => 'حليب طازج',
            'name_fr' => 'Lait frais',
            'item_type' => 'raw',
            'base_unit_id' => $this->unitUnitId,
            'minimum_stock' => '2.000',
            'track_batches' => 1,
        ]);

        // Batch A expires later than Batch B; FEFO must consume Batch B first
        $b1 = $this->inventory->receive($milkId, $this->mainLocId, '5.000', $this->unitUnitId, '10.0000', [
            'batch_code' => 'BATCH-LATER',
            'expiry_date' => '2027-06-01',
        ]);
        $b2 = $this->inventory->receive($milkId, $this->mainLocId, '3.000', $this->unitUnitId, '10.0000', [
            'batch_code' => 'BATCH-SOONER',
            'expiry_date' => '2027-02-01',
        ]);

        // Consume 4 units -> should exhaust BATCH-SOONER (3) and take 1 from BATCH-LATER
        $out = $this->inventory->consumeForSale($milkId, '4.000', 101, $this->ownerId, $this->mainLocId);
        $this->assertSame('4.000', $out['new_balance']);
        $this->assertCount(2, $out['movement_ids']);

        $batchSooner = $this->repo->findBatchById((int) $b2['batch_id']);
        $batchLater = $this->repo->findBatchById((int) $b1['batch_id']);
        $this->assertSame('0.000', $batchSooner['remaining_quantity']);
        $this->assertSame('4.000', $batchLater['remaining_quantity']);

        // Reverse by reference restores both batch quantities and balance
        $reversals = $this->inventory->reverseByReference('order_item', 101, 'Order cancelled', $this->ownerId);
        $this->assertCount(2, $reversals);
        $this->assertSame('8.000', $this->repo->getBalanceQuantity($milkId, $this->mainLocId));
        $this->assertSame('3.000', $this->repo->findBatchById((int) $b2['batch_id'])['remaining_quantity']);
        $this->assertSame('5.000', $this->repo->findBatchById((int) $b1['batch_id'])['remaining_quantity']);

        // Second reversal is idempotent
        $reversals2 = $this->inventory->reverseByReference('order_item', 101, 'Order cancelled again', $this->ownerId);
        $this->assertSame($reversals, $reversals2);
        $this->assertSame('8.000', $this->repo->getBalanceQuantity($milkId, $this->mainLocId));
        $this->assertSame([], $this->inventory->reconcileAll());
    }

    public function testNegativeStockPoliciesWasteAndTransfer(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->pdo->exec(
            "INSERT INTO stock_locations (branch_id, code, name_ar, name_fr, is_default, is_active, created_at, updated_at)
             VALUES ({$this->branchId}, 'BAR_STORE', 'مخزن البار', 'Stock Bar', 0, 1, '{$now}', '{$now}')"
        );
        $barLocId = (int) $this->pdo->lastInsertId();

        $cupsId = $this->inventory->createItem([
            'sku' => 'CUP-M',
            'name_ar' => 'كأس متوسط',
            'name_fr' => 'Gobelet M',
            'item_type' => 'packaging',
            'base_unit_id' => $this->unitUnitId,
            'minimum_stock' => '5.000',
            'weighted_cost' => '0.5000',
            'opening_quantity' => '6.000',
            'location_id' => $this->mainLocId,
        ]);

        // Transfer 2 units from MAIN to BAR_STORE
        $tr = $this->inventory->transfer($cupsId, $this->mainLocId, $barLocId, '2.000', 'Bar replenishment');
        $this->assertSame('4.000', $tr['out']['new_balance']);
        $this->assertSame('2.000', $tr['in']['new_balance']);

        // Waste 1 unit from BAR_STORE (creates low_stock notification because 1 <= min 5)
        $waste = $this->inventory->waste($cupsId, $barLocId, '1.000', 'Crushed cup');
        $this->assertSame('1.000', $waste['new_balance']);

        // Block policy rejects consuming 2 units from BAR_STORE (only 1 remaining)
        try {
            $this->inventory->consumeForSale($cupsId, '2.000', 202, $this->ownerId, $barLocId);
            $this->fail('Expected ValidationException under block policy.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stock', $e->errors);
        }

        // Switch policy to warn -> allows and records warning notification
        $this->pdo->exec("UPDATE settings SET setting_value = 'warn' WHERE setting_key = 'negative_stock_policy'");
        $warnOut = $this->inventory->consumeForSale($cupsId, '2.000', 203, $this->ownerId, $barLocId);
        $this->assertTrue($warnOut['warning']);
        $this->assertSame('-1.000', $warnOut['new_balance']);

        $notifCount = (int) $this->pdo->query("SELECT COUNT(*) FROM notifications WHERE type = 'warning' AND reference_id = {$cupsId}")->fetchColumn();
        $this->assertGreaterThanOrEqual(1, $notifCount);
        $this->assertSame([], $this->inventory->reconcileAll());
    }

    public function testConcurrentLastUnitSaleNeverDoubleDeductsAndReconciles(): void
    {
        $bottleId = $this->inventory->createItem([
            'sku' => 'BTL-WATER',
            'name_ar' => 'قنينة ماء',
            'name_fr' => 'Bouteille eau',
            'item_type' => 'direct',
            'base_unit_id' => $this->unitUnitId,
            'minimum_stock' => '0.000',
            'weighted_cost' => '2.0000',
            'opening_quantity' => '1.000',
            'location_id' => $this->mainLocId,
        ]);

        // Inline PHP worker invoked simultaneously by two OS processes
        $root = dirname(__DIR__, 2);
        $workerCode = <<<'PHP'
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
require $argv[1] . '/vendor/autoload.php';
$app = new Core\Application($argv[1]);
$inv = $app->make(App\Services\InventoryService::class);
$itemId = (int) $argv[2];
$locId = (int) $argv[3];
$userId = (int) $argv[4];
$orderItemId = (int) $argv[5];
try {
    $res = $inv->consumeForSale($itemId, '1.000', $orderItemId, $userId, $locId);
    echo 'OK:' . $res['new_balance'];
    exit(0);
} catch (Core\Exceptions\ValidationException $e) {
    echo 'BLOCKED:' . $e->getMessage();
    exit(2);
}
PHP;

        $procs = [];
        $pipesList = [];
        for ($i = 0; $i < 2; $i++) {
            $cmd = [
                PHP_BINARY,
                '-r',
                $workerCode,
                $root,
                (string) $bottleId,
                (string) $this->mainLocId,
                (string) $this->ownerId,
                (string) (500 + $i),
            ];
            $proc = proc_open($cmd, [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ], $pipes, $root);
            $this->assertIsResource($proc);
            fclose($pipes[0]);
            $procs[] = $proc;
            $pipesList[] = $pipes;
        }

        $exitCodes = [];
        $outputs = [];
        foreach ($procs as $idx => $proc) {
            $outputs[$idx] = stream_get_contents($pipesList[$idx][1]);
            $err = stream_get_contents($pipesList[$idx][2]);
            fclose($pipesList[$idx][1]);
            fclose($pipesList[$idx][2]);
            $exitCodes[$idx] = proc_close($proc);
            $this->assertSame('', $err, 'Worker stderr was not empty: ' . $err);
        }

        sort($exitCodes);
        $this->assertSame([0, 2], $exitCodes, 'Expected one process to win (0) and one to be blocked (2). Outputs: ' . implode(' | ', $outputs));
        $this->assertSame('0.000', $this->repo->getBalanceQuantity($bottleId, $this->mainLocId));
        $this->assertSame([], $this->inventory->reconcileAll());

        // Also run bin/stock-reconcile CLI directly
        $cliCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/bin/stock-reconcile') . ' --env=test';
        exec($cliCmd, $cliOut, $cliCode);
        $this->assertSame(0, $cliCode, implode("\n", $cliOut));
    }

    public function testPermissionsRequiredForManualAdjustAndWaste(): void
    {
        $itemId = $this->inventory->createItem([
            'sku' => 'SUGAR-WHITE',
            'name_ar' => 'سكر أبيض',
            'name_fr' => 'Sucre blanc',
            'item_type' => 'raw',
            'base_unit_id' => $this->gUnitId,
            'opening_quantity' => '500.000',
        ]);

        /** @var UserRepository $userRepo */
        $userRepo = $this->app->make(UserRepository::class);
        $cred = 'Wait_' . bin2hex(random_bytes(5));
        $userRepo->createUserWithRole(
            $this->branchId,
            'inv_waiter',
            password_hash($cred, PASSWORD_BCRYPT),
            'Waiter Test',
            'waiter',
            'fr',
            false
        );

        /** @var AuthService $auth */
        $auth = $this->app->make(AuthService::class);
        $auth->logout('127.0.0.1', 'PHPUnit');
        $auth->attemptLogin('inv_waiter', $cred, '127.0.0.1', 'PHPUnit');

        $this->expectException(AuthorizationException::class);
        $this->inventory->adjust($itemId, $this->mainLocId, '10.000', 'Unauthorized');
    }
}
