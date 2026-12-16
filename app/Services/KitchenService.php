<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\KitchenRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\SettingRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;

final class KitchenService
{
    public function __construct(
        private readonly Database $db,
        private readonly KitchenRepository $kitchen,
        private readonly NotificationRepository $notifications,
        private readonly SettingRepository $settings,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * Called by OrderService inside its confirmation transaction.
     *
     * @param array<string, mixed> $order
     * @param list<array<string, mixed>> $items
     */
    public function createTicketsForConfirmedOrder(array $order, array $items, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $branchId = (int) $order['branch_id'];
        $itemsByStation = [];
        foreach ($items as $item) {
            $stationKey = (string) $item['station_type_snapshot'];
            if ($stationKey === 'direct') {
                $this->kitchen->updateOrderItemStatus((int) $item['id'], 'served');
                continue;
            }
            $itemsByStation[$stationKey][] = $item;
        }
        if ($itemsByStation === []) {
            return;
        }

        $version = $this->kitchen->nextVersion($branchId);
        $created = [];
        foreach ($itemsByStation as $stationKey => $stationItems) {
            $station = $this->kitchen->stationByKey($branchId, $stationKey);
            if ($station === null) {
                throw new ValidationException(['station' => [__('kitchen.station_unavailable')]]);
            }
            $ticketId = $this->kitchen->createTicket((int) $order['id'], $branchId, (int) $station['id'], $version);
            foreach ($stationItems as $item) {
                $this->kitchen->createTicketItem($ticketId, (int) $item['id'], $version);
            }
            $created[] = ['ticket_id' => $ticketId, 'station' => $stationKey, 'items' => count($stationItems)];
        }

        $this->audit->log(
            'kitchen.tickets_created',
            'order',
            (int) $order['id'],
            null,
            ['version' => $version, 'tickets' => $created],
            $this->auth->id(),
            $branchId,
            $ipAddress,
            $userAgent
        );
    }

    /** @return array{station: array<string, mixed>, version: int, thresholds: array{warning: int, critical: int}, tickets: list<array<string, mixed>>} */
    public function stationBoard(string $stationKey): array
    {
        $this->auth->authorize('kitchen.view');
        $branchId = $this->auth->branchId() ?? 1;
        $station = $this->stationOrFail($branchId, $stationKey);
        return [
            'station' => $station,
            'version' => $this->kitchen->currentVersion($branchId),
            'thresholds' => $this->thresholds(),
            'tickets' => $this->kitchen->stationTickets((int) $station['id']),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function stationsForCurrentBranch(): array
    {
        $this->auth->authorize('kitchen.view');
        return $this->kitchen->stationsByBranch($this->auth->branchId() ?? 1);
    }

    /** @return array{station: array<string, mixed>, version: int, thresholds: array{warning: int, critical: int}, changed: bool, tickets: list<array<string, mixed>>} */
    public function poll(string $stationKey, int $since): array
    {
        $this->auth->authorize('kitchen.view');
        $branchId = $this->auth->branchId() ?? 1;
        $station = $this->stationOrFail($branchId, $stationKey);
        $version = $this->kitchen->currentVersion($branchId);
        if ($since >= $version) {
            return ['station' => $station, 'version' => $version, 'thresholds' => $this->thresholds(), 'changed' => false, 'tickets' => []];
        }
        return [
            'station' => $station,
            'version' => $version,
            'thresholds' => $this->thresholds(),
            'changed' => true,
            'tickets' => $this->kitchen->stationTickets((int) $station['id']),
        ];
    }

    /** @return array{version: int, ticket_status: string, item_status: string} */
    public function transitionItem(int $ticketItemId, string $targetStatus, string $ipAddress = '127.0.0.1', string $userAgent = ''): array
    {
        $this->auth->authorize('kitchen.update');
        if (!in_array($targetStatus, ['preparing', 'ready', 'served'], true)) {
            throw new ValidationException(['status' => [__('kitchen.invalid_transition')]]);
        }

        return $this->db->transaction(function () use ($ticketItemId, $targetStatus, $ipAddress, $userAgent): array {
            $item = $this->kitchen->ticketItemById($ticketItemId, true);
            if ($item === null) {
                throw new ValidationException(['item' => [__('common.not_found')]]);
            }
            $this->ensureSameBranch((int) $item['branch_id']);
            $current = (string) $item['status'];
            $allowed = [
                'pending' => ['preparing'],
                'preparing' => ['ready'],
                'ready' => ['served'],
            ];
            if (!in_array($targetStatus, $allowed[$current] ?? [], true)) {
                throw new ValidationException(['status' => [__('kitchen.invalid_transition')]]);
            }

            $version = $this->kitchen->nextVersion((int) $item['branch_id']);
            $this->kitchen->updateTicketItem($ticketItemId, $targetStatus, $version);
            $this->kitchen->updateOrderItemStatus((int) $item['order_item_id'], $targetStatus);
            $ticketStatus = $this->deriveTicketStatus($this->kitchen->itemStatusesForTicket((int) $item['ticket_id']));
            $this->kitchen->updateTicketStatus((int) $item['ticket_id'], $ticketStatus, $version);

            if ($targetStatus === 'ready') {
                $this->notifications->create(
                    (int) $item['branch_id'],
                    (int) $item['order_id'] > 0 ? $this->kitchen->orderUserId((int) $item['order_id']) : null,
                    __('kitchen.ready_notification_title'),
                    __('kitchen.ready_notification_message', ['order' => $item['order_id']]),
                    'order_ready',
                    'order',
                    (int) $item['order_id']
                );
            }

            $this->audit->log(
                'kitchen.item_status_updated',
                'kitchen_ticket_item',
                $ticketItemId,
                ['status' => $current],
                ['status' => $targetStatus, 'ticket_status' => $ticketStatus, 'version' => $version],
                null,
                (int) $item['branch_id'],
                $ipAddress,
                $userAgent
            );
            return ['version' => $version, 'ticket_status' => $ticketStatus, 'item_status' => $targetStatus];
        });
    }

    /** @return array{version: int, ticket_status: string, item_status: string} */
    public function cancelItem(int $ticketItemId, string $reason, string $ipAddress = '127.0.0.1', string $userAgent = ''): array
    {
        $this->auth->authorize('kitchen.cancel');
        $reason = trim($reason);
        if ($reason === '') {
            throw new ValidationException(['reason' => [__('kitchen.cancellation_reason_required')]]);
        }
        return $this->changeSpecialStatus($ticketItemId, 'cancelled', $reason, $ipAddress, $userAgent);
    }

    /** @return array{version: int, ticket_status: string, item_status: string} */
    public function reopenItem(int $ticketItemId, string $ipAddress = '127.0.0.1', string $userAgent = ''): array
    {
        $this->auth->authorize('kitchen.reopen');
        return $this->changeSpecialStatus($ticketItemId, 'pending', null, $ipAddress, $userAgent);
    }

    /** @return array<string, mixed> */
    private function stationOrFail(int $branchId, string $stationKey): array
    {
        $station = $this->kitchen->stationByKey($branchId, $stationKey);
        if ($station === null) {
            throw new ValidationException(['station' => [__('kitchen.station_unavailable')]]);
        }
        return $station;
    }

    private function ensureSameBranch(int $branchId): void
    {
        if (($this->auth->branchId() ?? 1) !== $branchId) {
            throw new AuthorizationException(__('common.forbidden'), 'kitchen.update');
        }
    }

    /** @return array{version: int, ticket_status: string, item_status: string} */
    private function changeSpecialStatus(int $ticketItemId, string $targetStatus, ?string $reason, string $ipAddress, string $userAgent): array
    {
        return $this->db->transaction(function () use ($ticketItemId, $targetStatus, $reason, $ipAddress, $userAgent): array {
            $item = $this->kitchen->ticketItemById($ticketItemId, true);
            if ($item === null) {
                throw new ValidationException(['item' => [__('common.not_found')]]);
            }
            $this->ensureSameBranch((int) $item['branch_id']);
            $current = (string) $item['status'];
            if (($targetStatus === 'cancelled' && in_array($current, ['served', 'cancelled'], true)) || ($targetStatus === 'pending' && $current !== 'cancelled')) {
                throw new ValidationException(['status' => [__('kitchen.invalid_transition')]]);
            }

            $version = $this->kitchen->nextVersion((int) $item['branch_id']);
            $this->kitchen->updateTicketItem($ticketItemId, $targetStatus, $version, $targetStatus === 'cancelled' ? $this->auth->id() : null, $reason);
            $this->kitchen->updateOrderItemStatus((int) $item['order_item_id'], $targetStatus);
            $ticketStatus = $this->deriveTicketStatus($this->kitchen->itemStatusesForTicket((int) $item['ticket_id']));
            $this->kitchen->updateTicketStatus((int) $item['ticket_id'], $ticketStatus, $version);
            $this->audit->log(
                $targetStatus === 'cancelled' ? 'kitchen.item_cancelled' : 'kitchen.item_reopened',
                'kitchen_ticket_item',
                $ticketItemId,
                ['status' => $current],
                ['status' => $targetStatus, 'reason' => $reason, 'ticket_status' => $ticketStatus, 'version' => $version],
                null,
                (int) $item['branch_id'],
                $ipAddress,
                $userAgent
            );
            return ['version' => $version, 'ticket_status' => $ticketStatus, 'item_status' => $targetStatus];
        });
    }

    /** @param list<string> $statuses */
    private function deriveTicketStatus(array $statuses): string
    {
        $active = array_values(array_filter($statuses, static fn (string $status): bool => $status !== 'cancelled'));
        if ($active === []) {
            return 'cancelled';
        }
        if (in_array('preparing', $active, true)) {
            return 'preparing';
        }
        if (in_array('pending', $active, true)) {
            return 'pending';
        }
        if (in_array('ready', $active, true)) {
            return 'ready';
        }
        return 'served';
    }

    /** @return array{warning: int, critical: int} */
    private function thresholds(): array
    {
        $warning = max(1, (int) $this->settings->getValue('kitchen_warning_minutes', '10'));
        $critical = max($warning + 1, (int) $this->settings->getValue('kitchen_critical_minutes', '20'));
        return ['warning' => $warning, 'critical' => $critical];
    }
}
