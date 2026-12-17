<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class InventoryRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allUnits(): array
    {
        return $this->db->fetchAll(
            'SELECT id, code, name_ar, name_fr, symbol, unit_type, is_base
             FROM units
             ORDER BY unit_type ASC, is_base DESC, id ASC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findUnitById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, code, name_ar, name_fr, symbol, unit_type, is_base FROM units WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findUnitByCode(string $code): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, code, name_ar, name_fr, symbol, unit_type, is_base FROM units WHERE code = :code LIMIT 1',
            ['code' => $code]
        );
    }

    /**
     * @return array<string, string>
     */
    public function allConversionFactors(): array
    {
        $rows = $this->db->fetchAll('SELECT from_unit_id, to_unit_id, factor FROM unit_conversions');
        $map = [];
        foreach ($rows as $row) {
            $fromId = (int) $row['from_unit_id'];
            $toId = (int) $row['to_unit_id'];
            $map[$fromId . ':' . $toId] = (string) $row['factor'];
        }

        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function locationsByBranch(int $branchId): array
    {
        return $this->db->fetchAll(
            'SELECT id, branch_id, code, name_ar, name_fr, is_default, is_active
             FROM stock_locations
             WHERE branch_id = :branch_id AND is_active = 1
             ORDER BY is_default DESC, id ASC',
            ['branch_id' => $branchId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findLocationById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, code, name_ar, name_fr, is_default, is_active
             FROM stock_locations
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function defaultLocationForBranch(int $branchId): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, code, name_ar, name_fr, is_default, is_active
             FROM stock_locations
             WHERE branch_id = :branch_id AND is_active = 1
             ORDER BY is_default DESC, id ASC
             LIMIT 1',
            ['branch_id' => $branchId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listItems(int $branchId, ?string $search = null, ?string $itemType = null, bool $lowStockOnly = false): array
    {
        $sql = 'SELECT ii.id, ii.branch_id, ii.sku, ii.name_ar, ii.name_fr, ii.item_type, ii.base_unit_id,
                       ii.minimum_stock, ii.weighted_cost, ii.track_batches, ii.is_active,
                       u.code AS unit_code, u.name_ar AS unit_name_ar, u.name_fr AS unit_name_fr, u.symbol AS unit_symbol,
                       COALESCE(SUM(sb.quantity), 0.000) AS total_quantity
                FROM inventory_items ii
                INNER JOIN units u ON u.id = ii.base_unit_id
                LEFT JOIN stock_balances sb ON sb.item_id = ii.id
                WHERE ii.branch_id = :branch_id AND ii.deleted_at IS NULL';

        $params = ['branch_id' => $branchId];

        if ($itemType !== null && $itemType !== '') {
            $sql .= ' AND ii.item_type = :item_type';
            $params['item_type'] = $itemType;
        }

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= ' AND (ii.sku LIKE :q_sku OR ii.name_ar LIKE :q_ar OR ii.name_fr LIKE :q_fr)';
            $params['q_sku'] = $like;
            $params['q_ar'] = $like;
            $params['q_fr'] = $like;
        }

        $sql .= ' GROUP BY ii.id, ii.branch_id, ii.sku, ii.name_ar, ii.name_fr, ii.item_type, ii.base_unit_id,
                           ii.minimum_stock, ii.weighted_cost, ii.track_batches, ii.is_active,
                           u.code, u.name_ar, u.name_fr, u.symbol';

        if ($lowStockOnly) {
            $sql .= ' HAVING COALESCE(SUM(sb.quantity), 0.000) <= ii.minimum_stock';
        }

        $sql .= ' ORDER BY ii.id ASC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findItemById(int $id, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT ii.id, ii.branch_id, ii.sku, ii.name_ar, ii.name_fr, ii.item_type, ii.base_unit_id,
                       ii.minimum_stock, ii.weighted_cost, ii.track_batches, ii.is_active, ii.deleted_at,
                       u.code AS unit_code, u.symbol AS unit_symbol, u.name_ar AS unit_name_ar, u.name_fr AS unit_name_fr
                FROM inventory_items ii
                INNER JOIN units u ON u.id = ii.base_unit_id
                WHERE ii.id = :id AND ii.deleted_at IS NULL
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findItemBySku(string $sku): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, sku, name_ar, name_fr, item_type, base_unit_id, minimum_stock, weighted_cost, track_batches, is_active
             FROM inventory_items
             WHERE sku = :sku AND deleted_at IS NULL
             LIMIT 1',
            ['sku' => $sku]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createItem(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO inventory_items (branch_id, sku, name_ar, name_fr, item_type, base_unit_id, minimum_stock, weighted_cost, track_batches, is_active, created_at, updated_at)
             VALUES (:branch_id, :sku, :name_ar, :name_fr, :item_type, :base_unit_id, :minimum_stock, :weighted_cost, :track_batches, :is_active, :created_at, :updated_at)',
            [
                'branch_id' => $data['branch_id'],
                'sku' => $data['sku'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'item_type' => $data['item_type'],
                'base_unit_id' => $data['base_unit_id'],
                'minimum_stock' => $data['minimum_stock'],
                'weighted_cost' => $data['weighted_cost'],
                'track_batches' => $data['track_batches'],
                'is_active' => $data['is_active'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateItem(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE inventory_items
             SET sku = :sku,
                 name_ar = :name_ar,
                 name_fr = :name_fr,
                 item_type = :item_type,
                 base_unit_id = :base_unit_id,
                 minimum_stock = :minimum_stock,
                 track_batches = :track_batches,
                 is_active = :is_active,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'sku' => $data['sku'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'item_type' => $data['item_type'],
                'base_unit_id' => $data['base_unit_id'],
                'minimum_stock' => $data['minimum_stock'],
                'track_batches' => $data['track_batches'],
                'is_active' => $data['is_active'],
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updateWeightedCost(int $itemId, string $weightedCost): void
    {
        $this->db->execute(
            'UPDATE inventory_items SET weighted_cost = :weighted_cost, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $itemId,
                'weighted_cost' => $weightedCost,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function totalBalanceForItem(int $itemId, bool $forUpdate = false): string
    {
        $sql = 'SELECT COALESCE(SUM(quantity), 0.000) AS total_qty FROM stock_balances WHERE item_id = :item_id';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        $row = $this->db->fetchOne($sql, ['item_id' => $itemId]);

        return (string) ($row['total_qty'] ?? '0.000');
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrCreateBalanceForUpdate(int $itemId, int $locationId): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT IGNORE INTO stock_balances (item_id, location_id, quantity, created_at, updated_at)
             VALUES (:item_id, :location_id, 0.000, :created_at, :updated_at)',
            [
                'item_id' => $itemId,
                'location_id' => $locationId,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $row = $this->db->fetchOne(
            'SELECT id, item_id, location_id, quantity
             FROM stock_balances
             WHERE item_id = :item_id AND location_id = :location_id
             FOR UPDATE',
            [
                'item_id' => $itemId,
                'location_id' => $locationId,
            ]
        );

        return $row ?? [
            'id' => 0,
            'item_id' => $itemId,
            'location_id' => $locationId,
            'quantity' => '0.000',
        ];
    }

    public function getBalanceQuantity(int $itemId, int $locationId): string
    {
        $row = $this->db->fetchOne(
            'SELECT quantity FROM stock_balances WHERE item_id = :item_id AND location_id = :location_id LIMIT 1',
            ['item_id' => $itemId, 'location_id' => $locationId]
        );

        return $row !== null ? (string) $row['quantity'] : '0.000';
    }

    public function setBalance(int $itemId, int $locationId, string $newQuantity): void
    {
        $this->db->execute(
            'UPDATE stock_balances
             SET quantity = :quantity, updated_at = :updated_at
             WHERE item_id = :item_id AND location_id = :location_id',
            [
                'quantity' => $newQuantity,
                'updated_at' => gmdate('Y-m-d H:i:s'),
                'item_id' => $itemId,
                'location_id' => $locationId,
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listBalancesByLocation(int $branchId, int $locationId): array
    {
        return $this->db->fetchAll(
            'SELECT ii.id AS item_id, ii.sku, ii.name_ar, ii.name_fr, ii.weighted_cost,
                    u.symbol AS unit_symbol, COALESCE(sb.quantity, 0.000) AS quantity
             FROM inventory_items ii
             INNER JOIN units u ON u.id = ii.base_unit_id
             LEFT JOIN stock_balances sb ON sb.item_id = ii.id AND sb.location_id = :location_id
             WHERE ii.branch_id = :branch_id AND ii.deleted_at IS NULL AND ii.is_active = 1
             ORDER BY ii.id ASC',
            [
                'branch_id' => $branchId,
                'location_id' => $locationId,
            ]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createBatch(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO inventory_batches (item_id, location_id, batch_code, expiry_date, initial_quantity, remaining_quantity, unit_cost, received_at, created_at, updated_at)
             VALUES (:item_id, :location_id, :batch_code, :expiry_date, :initial_quantity, :remaining_quantity, :unit_cost, :received_at, :created_at, :updated_at)',
            [
                'item_id' => $data['item_id'],
                'location_id' => $data['location_id'],
                'batch_code' => $data['batch_code'],
                'expiry_date' => $data['expiry_date'],
                'initial_quantity' => $data['initial_quantity'],
                'remaining_quantity' => $data['remaining_quantity'],
                'unit_cost' => $data['unit_cost'],
                'received_at' => $data['received_at'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lockAvailableBatchesFefo(int $itemId, int $locationId): array
    {
        return $this->db->fetchAll(
            'SELECT id, item_id, location_id, batch_code, expiry_date, initial_quantity, remaining_quantity, unit_cost, received_at
             FROM inventory_batches
             WHERE item_id = :item_id AND location_id = :location_id AND remaining_quantity > 0
             ORDER BY (expiry_date IS NULL) ASC, expiry_date ASC, received_at ASC, id ASC
             FOR UPDATE',
            [
                'item_id' => $itemId,
                'location_id' => $locationId,
            ]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBatchById(int $batchId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT id, item_id, location_id, batch_code, expiry_date, initial_quantity, remaining_quantity, unit_cost, received_at
                FROM inventory_batches
                WHERE id = :id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->fetchOne($sql, ['id' => $batchId]);
    }

    public function updateBatchRemaining(int $batchId, string $remaining): void
    {
        $this->db->execute(
            'UPDATE inventory_batches SET remaining_quantity = :remaining, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $batchId,
                'remaining' => $remaining,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function batchesByItem(int $itemId, int $branchId): array
    {
        return $this->db->fetchAll(
            'SELECT ib.id, ib.item_id, ib.location_id, ib.batch_code, ib.expiry_date, ib.initial_quantity, ib.remaining_quantity, ib.unit_cost, ib.received_at,
                    sl.name_ar AS location_name_ar, sl.name_fr AS location_name_fr
             FROM inventory_batches ib
             INNER JOIN stock_locations sl ON sl.id = ib.location_id
             WHERE ib.item_id = :item_id AND sl.branch_id = :branch_id
             ORDER BY (ib.expiry_date IS NULL) ASC, ib.expiry_date ASC, ib.received_at ASC, ib.id ASC',
            [
                'item_id' => $itemId,
                'branch_id' => $branchId,
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function nearExpiryBatches(int $branchId, string $cutoffDate): array
    {
        return $this->db->fetchAll(
            'SELECT ib.id, ib.item_id, ib.location_id, ib.batch_code, ib.expiry_date, ib.remaining_quantity,
                    ii.sku, ii.name_ar, ii.name_fr, sl.name_ar AS location_name_ar, sl.name_fr AS location_name_fr
             FROM inventory_batches ib
             INNER JOIN inventory_items ii ON ii.id = ib.item_id
             INNER JOIN stock_locations sl ON sl.id = ib.location_id
             WHERE ii.branch_id = :branch_id
               AND ii.deleted_at IS NULL
               AND ib.remaining_quantity > 0
               AND ib.expiry_date IS NOT NULL
               AND ib.expiry_date <= :cutoff_date
             ORDER BY ib.expiry_date ASC, ib.id ASC',
            [
                'branch_id' => $branchId,
                'cutoff_date' => $cutoffDate,
            ]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createMovement(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO stock_movements (branch_id, item_id, location_id, batch_id, reverses_id, movement_type, quantity, unit_cost, total_cost, reason, reference_type, reference_id, user_id, created_at, updated_at)
             VALUES (:branch_id, :item_id, :location_id, :batch_id, :reverses_id, :movement_type, :quantity, :unit_cost, :total_cost, :reason, :reference_type, :reference_id, :user_id, :created_at, :updated_at)',
            [
                'branch_id' => $data['branch_id'],
                'item_id' => $data['item_id'],
                'location_id' => $data['location_id'],
                'batch_id' => $data['batch_id'] ?? null,
                'reverses_id' => $data['reverses_id'] ?? null,
                'movement_type' => $data['movement_type'],
                'quantity' => $data['quantity'],
                'unit_cost' => $data['unit_cost'],
                'total_cost' => $data['total_cost'],
                'reason' => $data['reason'] ?? null,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'user_id' => $data['user_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findMovementById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, item_id, location_id, batch_id, reverses_id, movement_type, quantity, unit_cost, total_cost, reason, reference_type, reference_id, user_id, created_at
             FROM stock_movements
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findReversalOf(int $movementId): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, item_id, location_id, batch_id, reverses_id, movement_type, quantity, unit_cost, total_cost, reason, reference_type, reference_id, user_id, created_at
             FROM stock_movements
             WHERE reverses_id = :reverses_id
             LIMIT 1',
            ['reverses_id' => $movementId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function movementsByReference(string $referenceType, int $referenceId, ?string $movementType = null): array
    {
        $sql = 'SELECT id, branch_id, item_id, location_id, batch_id, reverses_id, movement_type, quantity, unit_cost, total_cost, reason, reference_type, reference_id, user_id, created_at
                FROM stock_movements
                WHERE reference_type = :ref_type AND reference_id = :ref_id AND reverses_id IS NULL';

        $params = [
            'ref_type' => $referenceType,
            'ref_id' => $referenceId,
        ];

        if ($movementType !== null && $movementType !== '') {
            $sql .= ' AND movement_type = :movement_type';
            $params['movement_type'] = $movementType;
        }

        $sql .= ' ORDER BY id ASC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * @param array{item_id?: int|null, movement_type?: string|null, location_id?: int|null} $filters
     * @return array<int, array<string, mixed>>
     */
    public function listMovements(int $branchId, array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $sql = 'SELECT sm.id, sm.branch_id, sm.item_id, sm.location_id, sm.batch_id, sm.reverses_id, sm.movement_type,
                       sm.quantity, sm.unit_cost, sm.total_cost, sm.reason, sm.reference_type, sm.reference_id,
                       sm.user_id, sm.created_at,
                       ii.sku, ii.name_ar AS item_name_ar, ii.name_fr AS item_name_fr,
                       u.symbol AS unit_symbol,
                       sl.name_ar AS location_name_ar, sl.name_fr AS location_name_fr,
                       usr.full_name AS user_name
                FROM stock_movements sm
                INNER JOIN inventory_items ii ON ii.id = sm.item_id
                INNER JOIN units u ON u.id = ii.base_unit_id
                INNER JOIN stock_locations sl ON sl.id = sm.location_id
                INNER JOIN users usr ON usr.id = sm.user_id
                WHERE sm.branch_id = :branch_id';

        $params = ['branch_id' => $branchId];

        if (!empty($filters['item_id'])) {
            $sql .= ' AND sm.item_id = :item_id';
            $params['item_id'] = (int) $filters['item_id'];
        }
        if (!empty($filters['location_id'])) {
            $sql .= ' AND sm.location_id = :location_id';
            $params['location_id'] = (int) $filters['location_id'];
        }
        if (!empty($filters['movement_type'])) {
            $sql .= ' AND sm.movement_type = :movement_type';
            $params['movement_type'] = (string) $filters['movement_type'];
        }

        $sql .= ' ORDER BY sm.id DESC LIMIT ' . max(1, min(500, $limit)) . ' OFFSET ' . max(0, $offset);

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Compare stock_balances.quantity against SUM(stock_movements.quantity) across every (item_id, location_id).
     *
     * @return array<int, array<string, mixed>>
     */
    public function allReconciliationRows(): array
    {
        return $this->db->fetchAll(
            'SELECT pairs.item_id,
                    pairs.location_id,
                    ii.sku,
                    COALESCE(sb.quantity, 0.000) AS balance_quantity,
                    COALESCE(mv.movements_sum, 0.000) AS movements_sum
             FROM (
                 SELECT item_id, location_id FROM stock_balances
                 UNION
                 SELECT item_id, location_id FROM stock_movements
             ) AS pairs
             INNER JOIN inventory_items ii ON ii.id = pairs.item_id
             LEFT JOIN stock_balances sb ON sb.item_id = pairs.item_id AND sb.location_id = pairs.location_id
             LEFT JOIN (
                 SELECT item_id, location_id, SUM(quantity) AS movements_sum
                 FROM stock_movements
                 GROUP BY item_id, location_id
             ) AS mv ON mv.item_id = pairs.item_id AND mv.location_id = pairs.location_id
             ORDER BY pairs.item_id ASC, pairs.location_id ASC'
        );
    }
}
