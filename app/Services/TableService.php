<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TableStatus;
use App\Repositories\TableRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;

final class TableService
{
    public function __construct(
        private readonly Database $db,
        private readonly TableRepository $tables,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array{areas: list<array<string, mixed>>, tablesByArea: array<int, list<array<string, mixed>>>, counts: array<string, int>}
     */
    public function floorView(?int $branchId = null): array
    {
        $this->auth->authorize('tables.view');
        $bid = $branchId ?? ($this->auth->branchId() ?? 1);

        $areas = $this->tables->areasByBranch($bid);
        $tables = $this->tables->tablesByBranch($bid);

        $tablesByArea = [];
        $counts = [
            'available' => 0,
            'occupied' => 0,
            'reserved' => 0,
            'cleaning' => 0,
        ];

        $nowTs = time();
        foreach ($tables as $t) {
            $status = (string) $t['status'];
            if (isset($counts[$status])) {
                $counts[$status]++;
            }

            $t['occupied_minutes'] = null;
            if ($status === TableStatus::Occupied->value && !empty($t['occupied_since'])) {
                $sinceTs = strtotime((string) $t['occupied_since'] . ' UTC');
                if ($sinceTs !== false) {
                    $t['occupied_minutes'] = max(0, (int) floor(($nowTs - $sinceTs) / 60));
                }
            }

            $enum = TableStatus::tryFrom($status) ?? TableStatus::Available;
            $t['allowed_next'] = array_map(static fn (TableStatus $s): string => $s->value, $enum->allowedNext());

            $tablesByArea[(int) $t['area_id']][] = $t;
        }

        return [
            'areas' => $areas,
            'tablesByArea' => $tablesByArea,
            'counts' => $counts,
        ];
    }

    public function createArea(string $nameAr, string $nameFr, int $sortOrder, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('tables.manage');
        $branchId = $this->auth->branchId() ?? 1;

        $cleanAr = trim($nameAr);
        $cleanFr = trim($nameFr);
        if ($this->tables->findAreaByBranchAndName($branchId, $cleanAr) !== null) {
            throw new ValidationException(['name_ar' => [__('tables.area_name_taken')]]);
        }

        return $this->db->transaction(function () use ($branchId, $cleanAr, $cleanFr, $sortOrder, $ipAddress, $userAgent): int {
            $id = $this->tables->createArea($branchId, $cleanAr, $cleanFr, $sortOrder);
            $this->audit->log(
                'tables.area_created',
                'dining_area',
                $id,
                null,
                ['name_ar' => $cleanAr, 'name_fr' => $cleanFr],
                null,
                $branchId,
                $ipAddress,
                $userAgent
            );
            return $id;
        });
    }

    public function createTable(int $areaId, string $tableNumber, int $capacity, string $ipAddress, string $userAgent): int
    {
        $this->auth->authorize('tables.manage');
        $branchId = $this->auth->branchId() ?? 1;

        $area = $this->tables->findAreaById($areaId);
        if ($area === null || (int) $area['branch_id'] !== $branchId) {
            throw new ValidationException(['area_id' => [__('common.not_found')]]);
        }

        $num = strtoupper(trim($tableNumber));
        if ($this->tables->findTableByAreaAndNumber($areaId, $num) !== null) {
            throw new ValidationException(['table_number' => [__('tables.table_number_taken')]]);
        }

        return $this->db->transaction(function () use ($areaId, $num, $capacity, $branchId, $ipAddress, $userAgent): int {
            $id = $this->tables->createTable($areaId, $num, $capacity);
            $this->audit->log(
                'tables.table_created',
                'dining_table',
                $id,
                null,
                ['area_id' => $areaId, 'table_number' => $num, 'capacity' => $capacity],
                null,
                $branchId,
                $ipAddress,
                $userAgent
            );
            return $id;
        });
    }

    /**
     * Transition a table through the strict state machine with row locking.
     */
    public function transitionStatus(int $tableId, string $targetStatusRaw, string $ipAddress, string $userAgent): void
    {
        $this->auth->authorize('tables.view');

        $target = TableStatus::tryFrom($targetStatusRaw);
        if ($target === null) {
            throw new ValidationException(['status' => [__('tables.invalid_transition')]]);
        }

        $this->db->transaction(function () use ($tableId, $target, $ipAddress, $userAgent): void {
            $table = $this->tables->findTableById($tableId, true);
            if ($table === null) {
                throw new ValidationException(['table' => [__('common.not_found')]]);
            }

            $current = TableStatus::tryFrom((string) $table['status']);
            if ($current === null || !$current->canTransitionTo($target)) {
                throw new ValidationException([
                    'status' => [__('tables.invalid_transition_from_to', [
                        'from' => (string) $table['status'],
                        'to' => $target->value,
                    ])],
                ]);
            }

            $occupiedSince = match ($target) {
                TableStatus::Occupied => !empty($table['occupied_since']) ? (string) $table['occupied_since'] : gmdate('Y-m-d H:i:s'),
                default => null,
            };

            $this->tables->updateStatus($tableId, $target->value, $occupiedSince);
            $this->audit->log(
                'tables.status_changed',
                'dining_table',
                $tableId,
                ['status' => $current->value],
                ['status' => $target->value],
                null,
                (int) $table['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }
}
