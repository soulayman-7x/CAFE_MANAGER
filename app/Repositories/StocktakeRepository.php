<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class StocktakeRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByBranch(int $branchId): array
    {
        return $this->db->fetchAll(
            'SELECT st.id, st.stocktake_number, st.branch_id, st.location_id, st.user_id, st.approved_by,
                    st.status, st.notes, st.started_at, st.approved_at,
                    sl.name_ar AS location_name_ar, sl.name_fr AS location_name_fr,
                    u.full_name AS started_by_name,
                    app_u.full_name AS approved_by_name,
                    COUNT(sti.id) AS items_count,
                    SUM(CASE WHEN sti.variance_quantity != 0 THEN 1 ELSE 0 END) AS variance_items_count
             FROM stocktakes st
             INNER JOIN stock_locations sl ON sl.id = st.location_id
             INNER JOIN users u ON u.id = st.user_id
             LEFT JOIN users app_u ON app_u.id = st.approved_by
             LEFT JOIN stocktake_items sti ON sti.stocktake_id = st.id
             WHERE st.branch_id = :branch_id
             GROUP BY st.id, st.stocktake_number, st.branch_id, st.location_id, st.user_id, st.approved_by,
                      st.status, st.notes, st.started_at, st.approved_at,
                      sl.name_ar, sl.name_fr, u.full_name, app_u.full_name
             ORDER BY st.id DESC',
            ['branch_id' => $branchId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT st.*, sl.name_ar AS location_name_ar, sl.name_fr AS location_name_fr,
                       u.full_name AS started_by_name, app_u.full_name AS approved_by_name
                FROM stocktakes st
                INNER JOIN stock_locations sl ON sl.id = st.location_id
                INNER JOIN users u ON u.id = st.user_id
                LEFT JOIN users app_u ON app_u.id = st.approved_by
                WHERE st.id = :id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createStocktake(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO stocktakes (stocktake_number, branch_id, location_id, user_id, approved_by, status, notes, started_at, approved_at, created_at, updated_at)
             VALUES (:num, :branch_id, :location_id, :user_id, NULL, :status, :notes, :started_at, NULL, :created_at, :updated_at)',
            [
                'num' => $data['stocktake_number'],
                'branch_id' => $data['branch_id'],
                'location_id' => $data['location_id'],
                'user_id' => $data['user_id'],
                'status' => $data['status'],
                'notes' => $data['notes'],
                'started_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status, ?int $approvedBy = null, ?string $approvedAt = null): void
    {
        $this->db->execute(
            'UPDATE stocktakes
             SET status = :status,
                 approved_by = COALESCE(:approved_by, approved_by),
                 approved_at = COALESCE(:approved_at, approved_at),
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'status' => $status,
                'approved_by' => $approvedBy,
                'approved_at' => $approvedAt,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertItem(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO stocktake_items (stocktake_id, item_id, theoretical_quantity, counted_quantity, variance_quantity, unit_cost, notes, created_at, updated_at)
             VALUES (:stocktake_id, :item_id, :theoretical, :counted, :variance, :unit_cost, :notes, :created_at, :updated_at)',
            [
                'stocktake_id' => $data['stocktake_id'],
                'item_id' => $data['item_id'],
                'theoretical' => $data['theoretical_quantity'],
                'counted' => $data['counted_quantity'],
                'variance' => $data['variance_quantity'],
                'unit_cost' => $data['unit_cost'],
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function itemsForStocktake(int $stocktakeId): array
    {
        return $this->db->fetchAll(
            'SELECT sti.id, sti.stocktake_id, sti.item_id, sti.theoretical_quantity, sti.counted_quantity,
                    sti.variance_quantity, sti.unit_cost, sti.notes,
                    ii.sku, ii.name_ar, ii.name_fr, u.symbol AS unit_symbol
             FROM stocktake_items sti
             INNER JOIN inventory_items ii ON ii.id = sti.item_id
             INNER JOIN units u ON u.id = ii.base_unit_id
             WHERE sti.stocktake_id = :stocktake_id
             ORDER BY ii.sku ASC, sti.id ASC',
            ['stocktake_id' => $stocktakeId]
        );
    }

    public function updateCountedQuantity(int $stocktakeId, int $itemId, string $countedQty, string $varianceQty, ?string $notes = null): void
    {
        $this->db->execute(
            'UPDATE stocktake_items
             SET counted_quantity = :counted,
                 variance_quantity = :variance,
                 notes = COALESCE(:notes, notes),
                 updated_at = :updated_at
             WHERE stocktake_id = :stocktake_id AND item_id = :item_id',
            [
                'stocktake_id' => $stocktakeId,
                'item_id' => $itemId,
                'counted' => $countedQty,
                'variance' => $varianceQty,
                'notes' => $notes,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }
}
