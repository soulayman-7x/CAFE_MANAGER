<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InventoryItemType;
use App\Enums\StockMovementType;
use App\Helpers\Money;
use App\Helpers\UnitConverter;
use App\Repositories\InventoryRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\SettingRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use Core\Validator;

/**
 * Sole authorized writer of stock_movements and stock_balances.
 */
final class InventoryService
{
    public function __construct(
        private readonly Database $db,
        private readonly InventoryRepository $inventory,
        private readonly SettingRepository $settings,
        private readonly NotificationRepository $notifications,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listUnits(): array
    {
        return $this->inventory->allUnits();
    }

    /**
     * @return array<string, string>
     */
    public function conversionFactorMap(): array
    {
        return $this->inventory->allConversionFactors();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listLocations(?int $branchId = null): array
    {
        return $this->inventory->locationsByBranch($this->resolveBranchId($branchId));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listItems(?int $branchId = null, ?string $search = null, ?string $itemType = null, bool $lowStockOnly = false): array
    {
        $this->requirePermission('inventory.view');

        return $this->inventory->listItems($this->resolveBranchId($branchId), $search, $itemType, $lowStockOnly);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findItem(int $id): ?array
    {
        return $this->inventory->findItemById($id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listBatches(int $itemId, ?int $branchId = null): array
    {
        $this->requirePermission('inventory.view');

        return $this->inventory->batchesByItem($itemId, $this->resolveBranchId($branchId));
    }

    /**
     * @param array{item_id?: int|null, movement_type?: string|null, location_id?: int|null} $filters
     * @return array<int, array<string, mixed>>
     */
    public function listMovements(?int $branchId = null, array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $this->requirePermission('inventory.view');

        return $this->inventory->listMovements($this->resolveBranchId($branchId), $filters, $limit, $offset);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lowStockAlerts(?int $branchId = null): array
    {
        return $this->inventory->listItems($this->resolveBranchId($branchId), null, null, true);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function nearExpiryAlerts(?int $branchId = null, int $withinDays = 7): array
    {
        $days = max(1, $withinDays);
        $cutoff = gmdate('Y-m-d', strtotime('+' . $days . ' days'));

        return $this->inventory->nearExpiryBatches($this->resolveBranchId($branchId), $cutoff);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createItem(array $input, string $ipAddress = '127.0.0.1', string $userAgent = ''): int
    {
        $this->requirePermission('inventory.adjust');

        $validator = Validator::make($input, [
            'sku' => ['required', 'string', 'max:80'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_fr' => ['required', 'string', 'max:150'],
            'item_type' => ['required', 'string', 'in:raw,finished,direct,packaging,supplies'],
            'base_unit_id' => ['required', 'integer'],
            'minimum_stock' => ['nullable', 'string', 'max:20'],
            'weighted_cost' => ['nullable', 'string', 'max:20'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), 'Invalid inventory item data.');
        }

        $sku = strtoupper(trim((string) $input['sku']));
        if ($this->inventory->findItemBySku($sku) !== null) {
            throw new ValidationException(['sku' => ['SKU already exists.']], 'SKU already exists.');
        }

        $baseUnitId = (int) $input['base_unit_id'];
        if ($this->inventory->findUnitById($baseUnitId) === null) {
            throw new ValidationException(['base_unit_id' => ['Unit not found.']], 'Unit not found.');
        }

        $minStock = $this->normalizeNonNegativeDecimal((string) ($input['minimum_stock'] ?? '0.000'), 3, 'minimum_stock');
        $weightedCost = $this->normalizeNonNegativeDecimal((string) ($input['weighted_cost'] ?? '0.0000'), 4, 'weighted_cost');
        $branchId = $this->resolveBranchId(isset($input['branch_id']) ? (int) $input['branch_id'] : null);
        $userId = $this->requireActorId();

        return $this->db->transaction(function () use ($input, $sku, $baseUnitId, $minStock, $weightedCost, $branchId, $userId, $ipAddress, $userAgent): int {
            $itemId = $this->inventory->createItem([
                'branch_id' => $branchId,
                'sku' => $sku,
                'name_ar' => trim((string) $input['name_ar']),
                'name_fr' => trim((string) $input['name_fr']),
                'item_type' => InventoryItemType::from((string) $input['item_type'])->value,
                'base_unit_id' => $baseUnitId,
                'minimum_stock' => $minStock,
                'weighted_cost' => $weightedCost,
                'track_batches' => !empty($input['track_batches']) ? 1 : 0,
                'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : 1,
            ]);

            $openingQty = isset($input['opening_quantity']) && trim((string) $input['opening_quantity']) !== ''
                ? $this->normalizeNonNegativeDecimal((string) $input['opening_quantity'], 3, 'opening_quantity')
                : '0.000';

            if (Money::isPositive($openingQty, 3)) {
                $locationId = isset($input['location_id']) && (int) $input['location_id'] > 0
                    ? (int) $input['location_id']
                    : null;
                $this->recordIncoming(
                    $itemId,
                    $locationId,
                    $openingQty,
                    $baseUnitId,
                    $weightedCost,
                    [
                        'movement_type' => StockMovementType::Opening->value,
                        'reason' => 'Opening stock',
                        'batch_code' => $input['batch_code'] ?? null,
                        'expiry_date' => $input['expiry_date'] ?? null,
                        'user_id' => $userId,
                        'ip_address' => $ipAddress,
                        'user_agent' => $userAgent,
                    ]
                );
            }

            $this->audit->log(
                'inventory.item.created',
                'inventory_item',
                $itemId,
                null,
                ['sku' => $sku, 'item_type' => $input['item_type'], 'base_unit_id' => $baseUnitId],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return $itemId;
        });
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateItem(int $id, array $input, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('inventory.adjust');

        $existing = $this->inventory->findItemById($id);
        if ($existing === null) {
            throw new ValidationException(['item' => ['Inventory item not found.']], 'Inventory item not found.');
        }

        $validator = Validator::make($input, [
            'sku' => ['required', 'string', 'max:80'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_fr' => ['required', 'string', 'max:150'],
            'item_type' => ['required', 'string', 'in:raw,finished,direct,packaging,supplies'],
            'base_unit_id' => ['required', 'integer'],
            'minimum_stock' => ['nullable', 'string', 'max:20'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), 'Invalid inventory item data.');
        }

        $sku = strtoupper(trim((string) $input['sku']));
        $duplicate = $this->inventory->findItemBySku($sku);
        if ($duplicate !== null && (int) $duplicate['id'] !== $id) {
            throw new ValidationException(['sku' => ['SKU already exists.']], 'SKU already exists.');
        }

        $baseUnitId = (int) $input['base_unit_id'];
        if ($this->inventory->findUnitById($baseUnitId) === null) {
            throw new ValidationException(['base_unit_id' => ['Unit not found.']], 'Unit not found.');
        }

        $minStock = $this->normalizeNonNegativeDecimal((string) ($input['minimum_stock'] ?? '0.000'), 3, 'minimum_stock');
        $userId = $this->requireActorId();

        $this->inventory->updateItem($id, [
            'sku' => $sku,
            'name_ar' => trim((string) $input['name_ar']),
            'name_fr' => trim((string) $input['name_fr']),
            'item_type' => InventoryItemType::from((string) $input['item_type'])->value,
            'base_unit_id' => $baseUnitId,
            'minimum_stock' => $minStock,
            'track_batches' => !empty($input['track_batches']) ? 1 : 0,
            'is_active' => array_key_exists('is_active', $input) ? (!empty($input['is_active']) ? 1 : 0) : 1,
        ]);

        $this->audit->log(
            'inventory.item.updated',
            'inventory_item',
            $id,
            ['sku' => $existing['sku'], 'minimum_stock' => $existing['minimum_stock']],
            ['sku' => $sku, 'minimum_stock' => $minStock],
            $userId,
            (int) $existing['branch_id'],
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Manual stock receipt (opening / receipt).
     *
     * @param array<string, mixed> $options
     * @return array{movement_id: int, batch_id: int|null, base_quantity: string, new_balance: string, weighted_cost: string}
     */
    public function receive(
        int $itemId,
        ?int $locationId,
        string $quantity,
        ?int $unitId = null,
        ?string $unitCostPerInputUnit = null,
        array $options = [],
    ): array {
        $this->requirePermission('inventory.adjust');
        $options['user_id'] ??= $this->requireActorId();

        return $this->recordIncoming($itemId, $locationId, $quantity, $unitId, $unitCostPerInputUnit, $options);
    }

    /**
     * Manual stock adjustment (positive or negative delta) with mandatory reason.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function adjust(
        int $itemId,
        ?int $locationId,
        string $signedQuantity,
        string $reason,
        ?int $unitId = null,
        array $options = [],
    ): array {
        $this->requirePermission('inventory.adjust');

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new ValidationException(['reason' => ['Reason is required.']], 'Reason is required.');
        }

        $qty = Money::normalize($signedQuantity, 3);
        if (Money::cmp($qty, '0.000', 3) === 0) {
            throw new ValidationException(['quantity' => ['Adjustment quantity must be non-zero.']], 'Adjustment quantity must be non-zero.');
        }

        $options['reason'] = $cleanReason;
        $options['user_id'] ??= $this->requireActorId();

        if (Money::isPositive($qty, 3)) {
            $options['movement_type'] = StockMovementType::AdjustIn->value;
            return $this->recordIncoming($itemId, $locationId, $qty, $unitId, $options['unit_cost'] ?? null, $options);
        }

        $absQty = ltrim($qty, '-');
        return $this->recordOutgoing($itemId, $locationId, $absQty, $unitId, StockMovementType::AdjustOut->value, $options);
    }

    /**
     * Record waste / spoilage with mandatory reason.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function waste(
        int $itemId,
        ?int $locationId,
        string $quantity,
        string $reason,
        ?int $unitId = null,
        array $options = [],
    ): array {
        $this->requirePermission('inventory.waste');

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new ValidationException(['reason' => ['Reason is required.']], 'Reason is required.');
        }

        $options['reason'] = $cleanReason;
        $options['user_id'] ??= $this->requireActorId();

        return $this->recordOutgoing($itemId, $locationId, $quantity, $unitId, StockMovementType::Waste->value, $options);
    }

    /**
     * Atomic transfer between two locations in the same branch.
     *
     * @param array<string, mixed> $options
     * @return array{out: array<string, mixed>, in: array<string, mixed>}
     */
    public function transfer(
        int $itemId,
        int $fromLocationId,
        int $toLocationId,
        string $quantity,
        string $reason = '',
        ?int $unitId = null,
        array $options = [],
    ): array {
        $this->requirePermission('inventory.adjust');

        if ($fromLocationId === $toLocationId) {
            throw new ValidationException(['to_location_id' => ['Source and destination locations must differ.']], 'Locations must differ.');
        }

        $options['user_id'] ??= $this->requireActorId();
        $cleanReason = trim($reason) !== '' ? trim($reason) : 'Stock transfer';

        return $this->db->transaction(function () use ($itemId, $fromLocationId, $toLocationId, $quantity, $unitId, $cleanReason, $options): array {
            $fromLoc = $this->inventory->findLocationById($fromLocationId);
            $toLoc = $this->inventory->findLocationById($toLocationId);
            if ($fromLoc === null || $toLoc === null || (int) $fromLoc['branch_id'] !== (int) $toLoc['branch_id']) {
                throw new ValidationException(['location_id' => ['Locations must belong to the same branch.']], 'Invalid transfer locations.');
            }

            $outResult = $this->recordOutgoing(
                $itemId,
                $fromLocationId,
                $quantity,
                $unitId,
                StockMovementType::TransferOut->value,
                [
                    'reason' => $cleanReason,
                    'reference_type' => 'transfer',
                    'reference_id' => $toLocationId,
                    'user_id' => $options['user_id'],
                    'ip_address' => $options['ip_address'] ?? '127.0.0.1',
                    'user_agent' => $options['user_agent'] ?? '',
                ]
            );

            $inResult = $this->recordIncoming(
                $itemId,
                $toLocationId,
                $outResult['base_quantity'],
                null,
                null,
                [
                    'movement_type' => StockMovementType::TransferIn->value,
                    'reason' => $cleanReason,
                    'reference_type' => 'transfer',
                    'reference_id' => $fromLocationId,
                    'user_id' => $options['user_id'],
                    'ip_address' => $options['ip_address'] ?? '127.0.0.1',
                    'user_agent' => $options['user_agent'] ?? '',
                    'preserve_weighted_cost' => true,
                ]
            );

            return ['out' => $outResult, 'in' => $inResult];
        });
    }

    /**
     * Reverse an existing movement by appending an opposite ledger row (never deleting).
     */
    public function reverse(
        int $movementId,
        string $reason = 'Manual reversal',
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): int {
        $this->requirePermission('inventory.adjust');

        return $this->reverseInternal(
            $movementId,
            $reason,
            StockMovementType::Reversal->value,
            $this->requireActorId(),
            $ipAddress,
            $userAgent
        );
    }

    /**
     * Purchase goods receipt entry called inside PurchasingService transaction.
     *
     * @param array<string, mixed> $options
     * @return array{movement_id: int, batch_id: int|null, base_quantity: string, new_balance: string, weighted_cost: string}
     */
    public function receiveFromPurchase(
        int $itemId,
        ?int $locationId,
        string $quantity,
        int $unitId,
        string $unitCostPerInputUnit,
        int $goodsReceiptItemId,
        int $userId,
        array $options = [],
    ): array {
        $options['movement_type'] = StockMovementType::Receive->value;
        $options['reference_type'] = 'goods_receipt_item';
        $options['reference_id'] = $goodsReceiptItemId;
        $options['user_id'] = $userId;

        return $this->recordIncoming($itemId, $locationId, $quantity, $unitId, $unitCostPerInputUnit, $options);
    }

    /**
     * Return purchased stock to supplier called inside PurchasingService transaction.
     *
     * @param array<string, mixed> $options
     * @return array{movement_ids: array<int, int>, base_quantity: string, total_cost: string, new_balance: string, warning: bool}
     */
    public function returnToSupplier(
        int $itemId,
        ?int $locationId,
        string $quantity,
        int $unitId,
        int $purchaseReturnId,
        int $userId,
        string $reason,
        array $options = [],
    ): array {
        $options['reason'] = $reason;
        $options['reference_type'] = 'purchase_return';
        $options['reference_id'] = $purchaseReturnId;
        $options['user_id'] = $userId;

        return $this->recordOutgoing($itemId, $locationId, $quantity, $unitId, StockMovementType::PurchaseReturn->value, $options);
    }

    /**
     * Internal sale deduction used by OrderService/PaymentService inside the sale transaction.
     *
     * @param array<string, mixed> $options
     * @return array{movement_ids: array<int, int>, base_quantity: string, total_cost: string, new_balance: string, warning: bool}
     */
    public function consumeForSale(
        int $itemId,
        string $baseQuantity,
        int $orderItemId,
        int $userId,
        ?int $locationId = null,
        string $reason = 'Order sale deduction',
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): array {
        return $this->recordOutgoing(
            $itemId,
            $locationId,
            $baseQuantity,
            null,
            StockMovementType::SaleDeduction->value,
            [
                'reason' => $reason,
                'reference_type' => 'order_item',
                'reference_id' => $orderItemId,
                'user_id' => $userId,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]
        );
    }

    /**
     * Reverse all sale deductions tied to an entity reference (e.g. order_item on cancel).
     *
     * @return array<int, int> Reversal movement IDs
     */
    public function reverseByReference(
        string $referenceType,
        int $referenceId,
        string $reason,
        int $userId,
        string $movementType = StockMovementType::SaleReversal->value,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): array {
        return $this->db->transaction(function () use ($referenceType, $referenceId, $reason, $userId, $movementType, $ipAddress, $userAgent): array {
            $movements = $this->inventory->movementsByReference($referenceType, $referenceId, StockMovementType::SaleDeduction->value);
            $reversalIds = [];
            foreach ($movements as $movement) {
                $reversalIds[] = $this->reverseInternal(
                    (int) $movement['id'],
                    $reason,
                    $movementType,
                    $userId,
                    $ipAddress,
                    $userAgent
                );
            }

            return $reversalIds;
        });
    }

    /**
     * Internal stocktake variance posting used by StocktakeService upon approval.
     *
     * @return array<string, mixed>
     */
    public function applyStocktakeVariance(
        int $itemId,
        int $locationId,
        string $varianceQuantity,
        int $stocktakeId,
        int $userId,
        string $reason,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): array {
        $qty = Money::normalize($varianceQuantity, 3);
        if (Money::cmp($qty, '0.000', 3) === 0) {
            return ['movement_id' => null, 'base_quantity' => '0.000'];
        }

        if (Money::isPositive($qty, 3)) {
            return $this->recordIncoming(
                $itemId,
                $locationId,
                $qty,
                null,
                null,
                [
                    'movement_type' => StockMovementType::StocktakeIn->value,
                    'reason' => $reason,
                    'reference_type' => 'stocktake',
                    'reference_id' => $stocktakeId,
                    'user_id' => $userId,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'preserve_weighted_cost' => true,
                ]
            );
        }

        return $this->recordOutgoing(
            $itemId,
            $locationId,
            ltrim($qty, '-'),
            null,
            StockMovementType::StocktakeOut->value,
            [
                'reason' => $reason,
                'reference_type' => 'stocktake',
                'reference_id' => $stocktakeId,
                'user_id' => $userId,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'allow_negative_override' => true,
            ]
        );
    }

    /**
     * Reconcile every (item_id, location_id): verify stock_balances.quantity == SUM(stock_movements.quantity).
     *
     * @return array<int, array{item_id: int, location_id: int, sku: string, balance_quantity: string, movements_sum: string}>
     */
    public function reconcileAll(): array
    {
        $rows = $this->inventory->allReconciliationRows();
        $mismatches = [];

        foreach ($rows as $row) {
            $bal = Money::normalize((string) $row['balance_quantity'], 3);
            $sum = Money::normalize((string) $row['movements_sum'], 3);
            if (Money::cmp($bal, $sum, 3) !== 0) {
                $mismatches[] = [
                    'item_id' => (int) $row['item_id'],
                    'location_id' => (int) $row['location_id'],
                    'sku' => (string) $row['sku'],
                    'balance_quantity' => $bal,
                    'movements_sum' => $sum,
                ];
            }
        }

        return $mismatches;
    }

    /**
     * @param array<string, mixed> $options
     * @return array{movement_id: int, batch_id: int|null, base_quantity: string, new_balance: string, weighted_cost: string}
     */
    private function recordIncoming(
        int $itemId,
        ?int $locationId,
        string $quantity,
        ?int $unitId,
        ?string $unitCostPerInputUnit,
        array $options,
    ): array {
        $qty = $this->normalizePositiveDecimal($quantity, 3, 'quantity');
        $movementType = (string) ($options['movement_type'] ?? StockMovementType::Receive->value);
        $userId = (int) ($options['user_id'] ?? $this->requireActorId());
        $ipAddress = (string) ($options['ip_address'] ?? '127.0.0.1');
        $userAgent = (string) ($options['user_agent'] ?? '');

        return $this->db->transaction(function () use (
            $itemId,
            $locationId,
            $qty,
            $unitId,
            $unitCostPerInputUnit,
            $movementType,
            $options,
            $userId,
            $ipAddress,
            $userAgent
        ): array {
            $item = $this->inventory->findItemById($itemId, true);
            if ($item === null) {
                throw new ValidationException(['item_id' => ['Inventory item not found.']], 'Inventory item not found.');
            }

            $loc = $this->resolveLocation($locationId, (int) $item['branch_id']);
            $baseUnitId = (int) $item['base_unit_id'];
            $inputUnitId = $unitId ?? $baseUnitId;

            $factorMap = $this->inventory->allConversionFactors();
            $baseQty = UnitConverter::convert($qty, $inputUnitId, $baseUnitId, $factorMap);

            $currentWeightedCost = Money::normalize((string) $item['weighted_cost'], 4);
            if ($unitCostPerInputUnit !== null && trim($unitCostPerInputUnit) !== '') {
                $inputCost = $this->normalizeNonNegativeDecimal($unitCostPerInputUnit, 4, 'unit_cost');
                $unitFactor = UnitConverter::convert('1.000', $inputUnitId, $baseUnitId, $factorMap);
                $baseUnitCost = Money::div($inputCost, $unitFactor, 4);
            } else {
                $baseUnitCost = $currentWeightedCost;
            }

            $preserveCost = !empty($options['preserve_weighted_cost']);
            $balanceRow = $this->inventory->getOrCreateBalanceForUpdate($itemId, (int) $loc['id']);
            $currentTotalQty = $this->inventory->totalBalanceForItem($itemId, false);
            $effectiveOldQty = Money::isPositive($currentTotalQty, 3) ? $currentTotalQty : '0.000';

            $oldBalance = Money::normalize((string) $balanceRow['quantity'], 3);
            $newBalance = Money::add($oldBalance, $baseQty, 3);
            $this->inventory->setBalance($itemId, (int) $loc['id'], $newBalance);

            $newWeightedCost = $currentWeightedCost;
            if (!$preserveCost && $unitCostPerInputUnit !== null && trim($unitCostPerInputUnit) !== '') {
                if (Money::isPositive($effectiveOldQty, 3)) {
                    $oldValue = Money::mul($effectiveOldQty, $currentWeightedCost, 6);
                    $inValue = Money::mul($baseQty, $baseUnitCost, 6);
                    $totalQtyAfter = Money::add($effectiveOldQty, $baseQty, 6);
                    $newWeightedCost = Money::div(Money::add($oldValue, $inValue, 6), $totalQtyAfter, 4);
                } else {
                    $newWeightedCost = $baseUnitCost;
                }
                $this->inventory->updateWeightedCost($itemId, $newWeightedCost);
            }

            $batchId = null;
            if ((int) $item['track_batches'] === 1) {
                $batchCode = trim((string) ($options['batch_code'] ?? ''));
                if ($batchCode === '') {
                    $batchCode = 'B-' . gmdate('YmdHis') . '-' . $itemId;
                }
                $expiryDate = isset($options['expiry_date']) && trim((string) $options['expiry_date']) !== ''
                    ? trim((string) $options['expiry_date'])
                    : null;

                $batchId = $this->inventory->createBatch([
                    'item_id' => $itemId,
                    'location_id' => (int) $loc['id'],
                    'batch_code' => $batchCode,
                    'expiry_date' => $expiryDate,
                    'initial_quantity' => $baseQty,
                    'remaining_quantity' => $baseQty,
                    'unit_cost' => $baseUnitCost,
                    'received_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }

            $totalCost = Money::mul($baseQty, $baseUnitCost, 2);
            $movementId = $this->inventory->createMovement([
                'branch_id' => (int) $item['branch_id'],
                'item_id' => $itemId,
                'location_id' => (int) $loc['id'],
                'batch_id' => $batchId,
                'reverses_id' => null,
                'movement_type' => $movementType,
                'quantity' => $baseQty,
                'unit_cost' => $baseUnitCost,
                'total_cost' => $totalCost,
                'reason' => $options['reason'] ?? null,
                'reference_type' => $options['reference_type'] ?? null,
                'reference_id' => $options['reference_id'] ?? null,
                'user_id' => $userId,
            ]);

            $this->audit->log(
                'inventory.' . $movementType,
                'stock_movement',
                $movementId,
                ['balance' => $oldBalance, 'weighted_cost' => $currentWeightedCost],
                ['balance' => $newBalance, 'delta' => $baseQty, 'weighted_cost' => $newWeightedCost],
                $userId,
                (int) $item['branch_id'],
                $ipAddress,
                $userAgent
            );

            return [
                'movement_id' => $movementId,
                'batch_id' => $batchId,
                'base_quantity' => $baseQty,
                'new_balance' => $newBalance,
                'weighted_cost' => $newWeightedCost,
            ];
        });
    }

    /**
     * @param array<string, mixed> $options
     * @return array{movement_ids: array<int, int>, base_quantity: string, total_cost: string, new_balance: string, warning: bool}
     */
    private function recordOutgoing(
        int $itemId,
        ?int $locationId,
        string $quantity,
        ?int $unitId,
        string $movementType,
        array $options,
    ): array {
        $qty = $this->normalizePositiveDecimal($quantity, 3, 'quantity');
        $userId = (int) ($options['user_id'] ?? $this->requireActorId());
        $ipAddress = (string) ($options['ip_address'] ?? '127.0.0.1');
        $userAgent = (string) ($options['user_agent'] ?? '');

        return $this->db->transaction(function () use (
            $itemId,
            $locationId,
            $qty,
            $unitId,
            $movementType,
            $options,
            $userId,
            $ipAddress,
            $userAgent
        ): array {
            $item = $this->inventory->findItemById($itemId, true);
            if ($item === null) {
                throw new ValidationException(['item_id' => ['Inventory item not found.']], 'Inventory item not found.');
            }

            $loc = $this->resolveLocation($locationId, (int) $item['branch_id']);
            $baseUnitId = (int) $item['base_unit_id'];
            $inputUnitId = $unitId ?? $baseUnitId;

            $factorMap = $this->inventory->allConversionFactors();
            $baseQty = UnitConverter::convert($qty, $inputUnitId, $baseUnitId, $factorMap);

            $balanceRow = $this->inventory->getOrCreateBalanceForUpdate($itemId, (int) $loc['id']);
            $oldBalance = Money::normalize((string) $balanceRow['quantity'], 3);
            $newBalance = Money::sub($oldBalance, $baseQty, 3);

            $policy = $this->settings->getValue('negative_stock_policy', 'block');
            $allowOverride = !empty($options['allow_negative_override']);
            $negativeWarning = false;

            if (Money::isNegative($newBalance, 3)) {
                if (!$allowOverride && $policy === 'block') {
                    throw new ValidationException(
                        ['stock' => ['Insufficient stock for ' . $item['sku'] . '.']],
                        'Insufficient stock for ' . $item['sku'] . '.'
                    );
                }
                if ($policy === 'warn') {
                    $negativeWarning = true;
                    $this->notifications->create(
                        (int) $item['branch_id'],
                        null,
                        'Negative stock warning: ' . $item['sku'],
                        'Stock for ' . $item['name_fr'] . ' dropped to ' . $newBalance,
                        'warning',
                        'inventory_item',
                        $itemId
                    );
                }
            }

            $this->inventory->setBalance($itemId, (int) $loc['id'], $newBalance);
            $unitCost = Money::normalize((string) $item['weighted_cost'], 4);
            $movementIds = [];
            $accumulatedCost = '0.00';

            if ((int) $item['track_batches'] === 1) {
                $remainingToDeduct = $baseQty;
                $batches = $this->inventory->lockAvailableBatchesFefo($itemId, (int) $loc['id']);

                foreach ($batches as $batch) {
                    if (Money::cmp($remainingToDeduct, '0.000', 3) <= 0) {
                        break;
                    }

                    $batchRem = Money::normalize((string) $batch['remaining_quantity'], 3);
                    if (!Money::isPositive($batchRem, 3)) {
                        continue;
                    }

                    $take = Money::min($remainingToDeduct, $batchRem, 3);
                    $this->inventory->updateBatchRemaining((int) $batch['id'], Money::sub($batchRem, $take, 3));

                    $lineCost = Money::mul($take, $unitCost, 2);
                    $accumulatedCost = Money::add($accumulatedCost, $lineCost, 2);

                    $movementIds[] = $this->inventory->createMovement([
                        'branch_id' => (int) $item['branch_id'],
                        'item_id' => $itemId,
                        'location_id' => (int) $loc['id'],
                        'batch_id' => (int) $batch['id'],
                        'reverses_id' => null,
                        'movement_type' => $movementType,
                        'quantity' => '-' . $take,
                        'unit_cost' => $unitCost,
                        'total_cost' => $lineCost,
                        'reason' => $options['reason'] ?? null,
                        'reference_type' => $options['reference_type'] ?? null,
                        'reference_id' => $options['reference_id'] ?? null,
                        'user_id' => $userId,
                    ]);

                    $remainingToDeduct = Money::sub($remainingToDeduct, $take, 3);
                }

                if (Money::isPositive($remainingToDeduct, 3)) {
                    $lineCost = Money::mul($remainingToDeduct, $unitCost, 2);
                    $accumulatedCost = Money::add($accumulatedCost, $lineCost, 2);

                    $movementIds[] = $this->inventory->createMovement([
                        'branch_id' => (int) $item['branch_id'],
                        'item_id' => $itemId,
                        'location_id' => (int) $loc['id'],
                        'batch_id' => null,
                        'reverses_id' => null,
                        'movement_type' => $movementType,
                        'quantity' => '-' . $remainingToDeduct,
                        'unit_cost' => $unitCost,
                        'total_cost' => $lineCost,
                        'reason' => $options['reason'] ?? null,
                        'reference_type' => $options['reference_type'] ?? null,
                        'reference_id' => $options['reference_id'] ?? null,
                        'user_id' => $userId,
                    ]);
                }
            } else {
                $accumulatedCost = Money::mul($baseQty, $unitCost, 2);
                $movementIds[] = $this->inventory->createMovement([
                    'branch_id' => (int) $item['branch_id'],
                    'item_id' => $itemId,
                    'location_id' => (int) $loc['id'],
                    'batch_id' => null,
                    'reverses_id' => null,
                    'movement_type' => $movementType,
                    'quantity' => '-' . $baseQty,
                    'unit_cost' => $unitCost,
                    'total_cost' => $accumulatedCost,
                    'reason' => $options['reason'] ?? null,
                    'reference_type' => $options['reference_type'] ?? null,
                    'reference_id' => $options['reference_id'] ?? null,
                    'user_id' => $userId,
                ]);
            }

            $minStock = Money::normalize((string) $item['minimum_stock'], 3);
            if (Money::cmp($newBalance, '0.000', 3) <= 0 || (Money::isPositive($minStock, 3) && Money::cmp($newBalance, $minStock, 3) <= 0)) {
                $alertType = Money::cmp($newBalance, '0.000', 3) <= 0 ? 'out_of_stock' : 'low_stock';
                $this->notifications->create(
                    (int) $item['branch_id'],
                    null,
                    ucfirst(str_replace('_', ' ', $alertType)) . ': ' . $item['sku'],
                    $item['name_fr'] . ' balance is ' . $newBalance,
                    $alertType,
                    'inventory_item',
                    $itemId
                );
            }

            $this->audit->log(
                'inventory.' . $movementType,
                'stock_movement',
                $movementIds[0] ?? null,
                ['balance' => $oldBalance],
                ['balance' => $newBalance, 'delta' => '-' . $baseQty, 'total_cost' => $accumulatedCost],
                $userId,
                (int) $item['branch_id'],
                $ipAddress,
                $userAgent
            );

            return [
                'movement_ids' => $movementIds,
                'base_quantity' => $baseQty,
                'total_cost' => $accumulatedCost,
                'new_balance' => $newBalance,
                'warning' => $negativeWarning,
            ];
        });
    }

    private function reverseInternal(
        int $movementId,
        string $reason,
        string $movementType,
        int $userId,
        string $ipAddress,
        string $userAgent,
    ): int {
        return $this->db->transaction(function () use ($movementId, $reason, $movementType, $userId, $ipAddress, $userAgent): int {
            $original = $this->inventory->findMovementById($movementId);
            if ($original === null) {
                throw new ValidationException(['movement_id' => ['Stock movement not found.']], 'Stock movement not found.');
            }

            $existingReversal = $this->inventory->findReversalOf($movementId);
            if ($existingReversal !== null) {
                return (int) $existingReversal['id'];
            }

            $origQty = Money::normalize((string) $original['quantity'], 3);
            $reverseQty = Money::mul($origQty, '-1', 3);

            $itemId = (int) $original['item_id'];
            $locationId = (int) $original['location_id'];

            $balanceRow = $this->inventory->getOrCreateBalanceForUpdate($itemId, $locationId);
            $oldBalance = Money::normalize((string) $balanceRow['quantity'], 3);
            $newBalance = Money::add($oldBalance, $reverseQty, 3);
            $this->inventory->setBalance($itemId, $locationId, $newBalance);

            if ($original['batch_id'] !== null) {
                $batch = $this->inventory->findBatchById((int) $original['batch_id'], true);
                if ($batch !== null) {
                    $batchRem = Money::normalize((string) $batch['remaining_quantity'], 3);
                    $newBatchRem = Money::add($batchRem, $reverseQty, 3);
                    $this->inventory->updateBatchRemaining((int) $batch['id'], $newBatchRem);
                }
            }

            $reversalId = $this->inventory->createMovement([
                'branch_id' => (int) $original['branch_id'],
                'item_id' => $itemId,
                'location_id' => $locationId,
                'batch_id' => $original['batch_id'] !== null ? (int) $original['batch_id'] : null,
                'reverses_id' => $movementId,
                'movement_type' => $movementType,
                'quantity' => $reverseQty,
                'unit_cost' => Money::normalize((string) $original['unit_cost'], 4),
                'total_cost' => Money::normalize((string) $original['total_cost'], 2),
                'reason' => $reason,
                'reference_type' => $original['reference_type'],
                'reference_id' => $original['reference_id'] !== null ? (int) $original['reference_id'] : null,
                'user_id' => $userId,
            ]);

            $this->audit->log(
                'inventory.' . $movementType,
                'stock_movement',
                $reversalId,
                ['reverses_id' => $movementId, 'balance' => $oldBalance],
                ['balance' => $newBalance, 'delta' => $reverseQty],
                $userId,
                (int) $original['branch_id'],
                $ipAddress,
                $userAgent
            );

            return $reversalId;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveLocation(?int $locationId, int $branchId): array
    {
        if ($locationId !== null && $locationId > 0) {
            $loc = $this->inventory->findLocationById($locationId);
            if ($loc === null || (int) $loc['branch_id'] !== $branchId || (int) $loc['is_active'] !== 1) {
                throw new ValidationException(['location_id' => ['Invalid stock location for branch.']], 'Invalid stock location.');
            }
            return $loc;
        }

        $default = $this->inventory->defaultLocationForBranch($branchId);
        if ($default === null) {
            throw new ValidationException(['location_id' => ['No default stock location found for branch.']], 'No stock location.');
        }

        return $default;
    }

    private function resolveBranchId(?int $branchId): int
    {
        if ($branchId !== null && $branchId > 0) {
            return $branchId;
        }

        $user = $this->auth->user();
        if ($user !== null && !empty($user['branch_id'])) {
            return (int) $user['branch_id'];
        }

        $row = $this->db->fetchOne('SELECT id FROM branches WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
        return $row !== null ? (int) $row['id'] : 1;
    }

    private function requirePermission(string $permission): void
    {
        if (!$this->auth->can($permission)) {
            throw new AuthorizationException('Permission denied: ' . $permission);
        }
    }

    private function requireActorId(): int
    {
        $id = $this->auth->id();
        if ($id === null) {
            throw new AuthorizationException('Authentication required.');
        }

        return $id;
    }

    private function normalizePositiveDecimal(string $value, int $scale, string $field): string
    {
        try {
            $norm = Money::normalize($value, $scale);
        } catch (\InvalidArgumentException) {
            throw new ValidationException([$field => ['Invalid decimal format.']], 'Invalid decimal format.');
        }

        if (!Money::isPositive($norm, $scale)) {
            throw new ValidationException([$field => ['Value must be greater than zero.']], 'Value must be greater than zero.');
        }

        return $norm;
    }

    private function normalizeNonNegativeDecimal(string $value, int $scale, string $field): string
    {
        try {
            $norm = Money::normalize($value, $scale);
        } catch (\InvalidArgumentException) {
            throw new ValidationException([$field => ['Invalid decimal format.']], 'Invalid decimal format.');
        }

        if (Money::isNegative($norm, $scale)) {
            throw new ValidationException([$field => ['Value cannot be negative.']], 'Value cannot be negative.');
        }

        return $norm;
    }
}
