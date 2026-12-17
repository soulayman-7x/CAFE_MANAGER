<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StocktakeStatus;
use App\Helpers\Money;
use App\Repositories\BranchRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\SequenceRepository;
use App\Repositories\StocktakeRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;

final class StocktakeService
{
    public function __construct(
        private readonly Database $db,
        private readonly StocktakeRepository $stocktakes,
        private readonly InventoryRepository $inventory,
        private readonly InventoryService $inventoryService,
        private readonly BranchRepository $branches,
        private readonly SequenceRepository $sequences,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByBranch(?int $branchId = null): array
    {
        $this->requirePermission('inventory.stocktake');

        return $this->stocktakes->listByBranch($this->resolveBranchId($branchId));
    }

    /**
     * @return array{stocktake: array<string, mixed>, items: array<int, array<string, mixed>>}|null
     */
    public function findWithItems(int $stocktakeId): ?array
    {
        $this->requirePermission('inventory.stocktake');

        $st = $this->stocktakes->findById($stocktakeId);
        if ($st === null) {
            return null;
        }

        return [
            'stocktake' => $st,
            'items' => $this->stocktakes->itemsForStocktake($stocktakeId),
        ];
    }

    /**
     * Start a stocktake for a location, snapshotting every active inventory item's theoretical balance.
     */
    public function start(?int $locationId = null, string $notes = '', string $ipAddress = '127.0.0.1', string $userAgent = ''): int
    {
        $this->requirePermission('inventory.stocktake');
        $userId = $this->requireActorId();
        $branchId = $this->resolveBranchId(null);

        return $this->db->transaction(function () use ($locationId, $notes, $userId, $branchId, $ipAddress, $userAgent): int {
            $loc = $locationId !== null && $locationId > 0
                ? $this->inventory->findLocationById($locationId)
                : $this->inventory->defaultLocationForBranch($branchId);

            if ($loc === null || (int) $loc['branch_id'] !== $branchId) {
                throw new ValidationException(['location_id' => ['Invalid stock location for branch.']], 'Invalid stock location.');
            }

            $branch = $this->branches->findById($branchId);
            $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
            $number = $this->sequences->nextFormatted($branchId, $branchCode, 'stocktake', 'ST');

            $stocktakeId = $this->stocktakes->createStocktake([
                'stocktake_number' => $number,
                'branch_id' => $branchId,
                'location_id' => (int) $loc['id'],
                'user_id' => $userId,
                'status' => StocktakeStatus::Draft->value,
                'notes' => trim($notes) !== '' ? trim($notes) : null,
            ]);

            $balances = $this->inventory->listBalancesByLocation($branchId, (int) $loc['id']);
            foreach ($balances as $row) {
                $qty = Money::normalize((string) $row['quantity'], 3);
                $this->stocktakes->insertItem([
                    'stocktake_id' => $stocktakeId,
                    'item_id' => (int) $row['item_id'],
                    'theoretical_quantity' => $qty,
                    'counted_quantity' => $qty,
                    'variance_quantity' => '0.000',
                    'unit_cost' => Money::normalize((string) $row['weighted_cost'], 4),
                    'notes' => null,
                ]);
            }

            $this->audit->log(
                'stocktakes.started',
                'stocktake',
                $stocktakeId,
                null,
                ['stocktake_number' => $number, 'location_id' => (int) $loc['id'], 'items_count' => count($balances)],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return $stocktakeId;
        });
    }

    /**
     * Save physical counted quantities and compute variances against theoretical snapshot.
     *
     * @param array<int, string|int> $counts Map of item_id => counted_quantity
     * @param array<int, string> $notesMap Optional per-item notes
     */
    public function recordCounts(int $stocktakeId, array $counts, array $notesMap = [], string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('inventory.stocktake');
        $userId = $this->requireActorId();

        $this->db->transaction(function () use ($stocktakeId, $counts, $notesMap, $userId, $ipAddress, $userAgent): void {
            $st = $this->stocktakes->findById($stocktakeId, true);
            if ($st === null) {
                throw new ValidationException(['stocktake' => ['Stocktake not found.']], 'Stocktake not found.');
            }
            if (!in_array((string) $st['status'], [StocktakeStatus::Draft->value, StocktakeStatus::InProgress->value], true)) {
                throw new ValidationException(['stocktake' => ['Stocktake is locked and cannot be edited.']], 'Stocktake is locked.');
            }

            $existingItems = [];
            foreach ($this->stocktakes->itemsForStocktake($stocktakeId) as $itemRow) {
                $existingItems[(int) $itemRow['item_id']] = $itemRow;
            }

            foreach ($counts as $itemId => $rawCounted) {
                $itemIdInt = (int) $itemId;
                if (!isset($existingItems[$itemIdInt])) {
                    continue;
                }

                $counted = Money::normalize((string) $rawCounted, 3);
                if (Money::isNegative($counted, 3)) {
                    throw new ValidationException(['counts' => ['Counted quantity cannot be negative.']], 'Invalid counted quantity.');
                }

                $theoretical = Money::normalize((string) $existingItems[$itemIdInt]['theoretical_quantity'], 3);
                $variance = Money::sub($counted, $theoretical, 3);
                $note = isset($notesMap[$itemIdInt]) && trim((string) $notesMap[$itemIdInt]) !== ''
                    ? trim((string) $notesMap[$itemIdInt])
                    : null;

                $this->stocktakes->updateCountedQuantity($stocktakeId, $itemIdInt, $counted, $variance, $note);
            }

            if ((string) $st['status'] === StocktakeStatus::Draft->value) {
                $this->stocktakes->updateStatus($stocktakeId, StocktakeStatus::InProgress->value);
            }

            $this->audit->log(
                'stocktakes.counted',
                'stocktake',
                $stocktakeId,
                ['status' => $st['status']],
                ['status' => StocktakeStatus::InProgress->value],
                $userId,
                (int) $st['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    /**
     * Approve a stocktake and post stocktake_in / stocktake_out ledger adjustments for non-zero variances.
     */
    public function approve(int $stocktakeId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('inventory.stocktake');
        $userId = $this->requireActorId();

        $this->db->transaction(function () use ($stocktakeId, $userId, $ipAddress, $userAgent): void {
            $st = $this->stocktakes->findById($stocktakeId, true);
            if ($st === null) {
                throw new ValidationException(['stocktake' => ['Stocktake not found.']], 'Stocktake not found.');
            }

            if (!in_array((string) $st['status'], [StocktakeStatus::Draft->value, StocktakeStatus::InProgress->value], true)) {
                throw new ValidationException(['stocktake' => ['Only draft or in-progress stocktakes can be approved.']], 'Invalid stocktake transition.');
            }

            $items = $this->stocktakes->itemsForStocktake($stocktakeId);
            $locationId = (int) $st['location_id'];

            foreach ($items as $item) {
                $variance = Money::normalize((string) $item['variance_quantity'], 3);
                if (Money::cmp($variance, '0.000', 3) === 0) {
                    continue;
                }

                $this->inventoryService->applyStocktakeVariance(
                    (int) $item['item_id'],
                    $locationId,
                    $variance,
                    $stocktakeId,
                    $userId,
                    'Stocktake ' . $st['stocktake_number'] . ' variance',
                    $ipAddress,
                    $userAgent
                );
            }

            $now = gmdate('Y-m-d H:i:s');
            $this->stocktakes->updateStatus($stocktakeId, StocktakeStatus::Approved->value, $userId, $now);

            $this->audit->log(
                'stocktakes.approved',
                'stocktake',
                $stocktakeId,
                ['status' => $st['status']],
                ['status' => StocktakeStatus::Approved->value, 'approved_by' => $userId],
                $userId,
                (int) $st['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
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
}
