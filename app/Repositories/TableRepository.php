<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class TableRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function areasByBranch(int $branchId): array
    {
        return $this->db->fetchAll(
            'SELECT id, branch_id, name_ar, name_fr, sort_order, is_active
             FROM dining_areas
             WHERE branch_id = :branch_id AND is_active = 1
             ORDER BY sort_order ASC, id ASC',
            ['branch_id' => $branchId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findAreaById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, name_ar, name_fr, sort_order, is_active
             FROM dining_areas
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findAreaByBranchAndName(int $branchId, string $nameAr): ?array
    {
        return $this->db->fetchOne(
            'SELECT id FROM dining_areas WHERE branch_id = :branch_id AND name_ar = :name_ar LIMIT 1',
            ['branch_id' => $branchId, 'name_ar' => $nameAr]
        );
    }

    public function createArea(int $branchId, string $nameAr, string $nameFr, int $sortOrder): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO dining_areas (branch_id, name_ar, name_fr, sort_order, is_active, created_at, updated_at)
             VALUES (:branch_id, :name_ar, :name_fr, :sort_order, 1, :created_at, :updated_at)',
            [
                'branch_id' => $branchId,
                'name_ar' => $nameAr,
                'name_fr' => $nameFr,
                'sort_order' => $sortOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function tablesByBranch(int $branchId): array
    {
        return $this->db->fetchAll(
            'SELECT t.id, t.area_id, a.name_ar AS area_name_ar, a.name_fr AS area_name_fr,
                    t.table_number, t.capacity, t.status, t.occupied_since, t.is_active
             FROM dining_tables t
             INNER JOIN dining_areas a ON a.id = t.area_id
             WHERE a.branch_id = :branch_id AND t.is_active = 1 AND a.is_active = 1
             ORDER BY a.sort_order ASC, a.id ASC, t.table_number ASC',
            ['branch_id' => $branchId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findTableById(int $id, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return $this->db->fetchOne(
            "SELECT t.id, t.area_id, a.branch_id, t.table_number, t.capacity, t.status, t.occupied_since, t.is_active
             FROM dining_tables t
             INNER JOIN dining_areas a ON a.id = t.area_id
             WHERE t.id = :id
             LIMIT 1{$lock}",
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findTableByAreaAndNumber(int $areaId, string $tableNumber): ?array
    {
        return $this->db->fetchOne(
            'SELECT id FROM dining_tables WHERE area_id = :area_id AND table_number = :table_number LIMIT 1',
            ['area_id' => $areaId, 'table_number' => $tableNumber]
        );
    }

    public function createTable(int $areaId, string $tableNumber, int $capacity): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            "INSERT INTO dining_tables (area_id, table_number, capacity, status, occupied_since, is_active, created_at, updated_at)
             VALUES (:area_id, :table_number, :capacity, 'available', NULL, 1, :created_at, :updated_at)",
            [
                'area_id' => $areaId,
                'table_number' => $tableNumber,
                'capacity' => $capacity,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function updateStatus(int $tableId, string $status, ?string $occupiedSince): void
    {
        $this->db->execute(
            'UPDATE dining_tables
             SET status = :status, occupied_since = :occupied_since, updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $tableId,
                'status' => $status,
                'occupied_since' => $occupiedSince,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }
}
