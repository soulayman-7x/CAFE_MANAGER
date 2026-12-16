<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class KitchenRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function stationsByBranch(int $branchId): array
    {
        return $this->db->fetchAll(
            'SELECT id, branch_id, station_key, name_ar, name_fr, sort_order
             FROM kitchen_stations
             WHERE branch_id = :branch_id AND is_active = 1
             ORDER BY sort_order ASC, id ASC',
            ['branch_id' => $branchId]
        );
    }

    /** @return array<string, mixed>|null */
    public function stationByKey(int $branchId, string $stationKey): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, branch_id, station_key, name_ar, name_fr, sort_order
             FROM kitchen_stations
             WHERE branch_id = :branch_id AND station_key = :station_key AND is_active = 1
             LIMIT 1',
            ['branch_id' => $branchId, 'station_key' => $stationKey]
        );
    }

    public function nextVersion(int $branchId): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT IGNORE INTO kitchen_versions (branch_id, current_version, created_at, updated_at)
             VALUES (:branch_id, 0, :created_at, :updated_at)',
            ['branch_id' => $branchId, 'created_at' => $now, 'updated_at' => $now]
        );
        $row = $this->db->fetchOne(
            'SELECT id, current_version FROM kitchen_versions WHERE branch_id = :branch_id LIMIT 1 FOR UPDATE',
            ['branch_id' => $branchId]
        );
        $next = ((int) ($row['current_version'] ?? 0)) + 1;
        $this->db->execute(
            'UPDATE kitchen_versions SET current_version = :version, updated_at = :updated_at WHERE id = :id',
            ['id' => (int) $row['id'], 'version' => $next, 'updated_at' => $now]
        );
        return $next;
    }

    public function currentVersion(int $branchId): int
    {
        $row = $this->db->fetchOne('SELECT current_version FROM kitchen_versions WHERE branch_id = :branch_id LIMIT 1', ['branch_id' => $branchId]);
        return (int) ($row['current_version'] ?? 0);
    }

    public function createTicket(int $orderId, int $branchId, int $stationId, int $version): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO kitchen_tickets (order_id, branch_id, station_id, status, version, created_at, updated_at)
             VALUES (:order_id, :branch_id, :station_id, \'pending\', :version, :created_at, :updated_at)',
            ['order_id' => $orderId, 'branch_id' => $branchId, 'station_id' => $stationId, 'version' => $version, 'created_at' => $now, 'updated_at' => $now]
        );
        return (int) $this->db->lastInsertId();
    }

    public function createTicketItem(int $ticketId, int $orderItemId, int $version): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO kitchen_ticket_items (ticket_id, order_item_id, status, version, created_at, updated_at)
             VALUES (:ticket_id, :order_item_id, \'pending\', :version, :created_at, :updated_at)',
            ['ticket_id' => $ticketId, 'order_item_id' => $orderItemId, 'version' => $version, 'created_at' => $now, 'updated_at' => $now]
        );
    }

    /** @return array<string, mixed>|null */
    public function ticketItemById(int $ticketItemId, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return $this->db->fetchOne(
            "SELECT kti.*, kt.order_id, kt.branch_id, kt.station_id, kt.status AS ticket_status, ks.station_key,
                    oi.product_name_snapshot, oi.variant_name_snapshot, oi.quantity, oi.notes
             FROM kitchen_ticket_items kti
             INNER JOIN kitchen_tickets kt ON kt.id = kti.ticket_id
             INNER JOIN kitchen_stations ks ON ks.id = kt.station_id
             INNER JOIN order_items oi ON oi.id = kti.order_item_id
             WHERE kti.id = :id LIMIT 1{$lock}",
            ['id' => $ticketItemId]
        );
    }

    /** @return list<string> */
    public function itemStatusesForTicket(int $ticketId): array
    {
        $rows = $this->db->fetchAll('SELECT status FROM kitchen_ticket_items WHERE ticket_id = :ticket_id ORDER BY id ASC', ['ticket_id' => $ticketId]);
        return array_map(static fn (array $row): string => (string) $row['status'], $rows);
    }

    public function updateTicketItem(int $ticketItemId, string $status, int $version, ?int $cancelledBy = null, ?string $reason = null): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $fields = ['status = :status', 'version = :version', 'updated_at = :updated_at'];
        $params = ['id' => $ticketItemId, 'status' => $status, 'version' => $version, 'updated_at' => $now];

        if ($status === 'preparing') {
            $fields[] = 'started_at = COALESCE(started_at, :started_at)';
            $params['started_at'] = $now;
        }
        if ($status === 'ready') {
            $fields[] = 'ready_at = COALESCE(ready_at, :ready_at)';
            $params['ready_at'] = $now;
        }
        if ($status === 'served') {
            $fields[] = 'served_at = COALESCE(served_at, :served_at)';
            $params['served_at'] = $now;
        }
        if ($status === 'cancelled') {
            $fields[] = 'cancelled_at = :cancelled_at';
            $fields[] = 'cancelled_by = :cancelled_by';
            $fields[] = 'cancellation_reason = :reason';
            $params['cancelled_at'] = $now;
            $params['cancelled_by'] = $cancelledBy;
            $params['reason'] = $reason;
        }
        if ($status === 'pending') {
            $fields[] = 'cancelled_at = NULL';
            $fields[] = 'cancelled_by = NULL';
            $fields[] = 'cancellation_reason = NULL';
        }

        $this->db->execute('UPDATE kitchen_ticket_items SET ' . implode(', ', $fields) . ' WHERE id = :id', $params);
    }

    public function updateTicketStatus(int $ticketId, string $status, int $version): void
    {
        $this->db->execute(
            'UPDATE kitchen_tickets SET status = :status, version = :version, updated_at = :updated_at WHERE id = :id',
            ['id' => $ticketId, 'status' => $status, 'version' => $version, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function updateOrderItemStatus(int $orderItemId, string $status): void
    {
        $this->db->execute(
            'UPDATE order_items SET status = :status, updated_at = :updated_at WHERE id = :id',
            ['id' => $orderItemId, 'status' => $status, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function orderUserId(int $orderId): ?int
    {
        $row = $this->db->fetchOne('SELECT user_id FROM orders WHERE id = :id LIMIT 1', ['id' => $orderId]);
        return $row !== null ? (int) $row['user_id'] : null;
    }

    /** @return list<array<string, mixed>> */
    public function stationTickets(int $stationId, ?int $sinceVersion = null): array
    {
        $where = ['kt.station_id = :station_id'];
        $params = ['station_id' => $stationId];
        if ($sinceVersion !== null) {
            $where[] = 'kt.version > :since_version';
            $params['since_version'] = $sinceVersion;
        } else {
            $where[] = "kt.status IN ('pending', 'preparing', 'ready')";
        }

        $tickets = $this->db->fetchAll(
            'SELECT kt.id, kt.order_id, kt.status, kt.version, kt.created_at, kt.updated_at,
                    o.order_number, o.order_type, o.notes AS order_notes, t.table_number
             FROM kitchen_tickets kt
             INNER JOIN orders o ON o.id = kt.order_id
             LEFT JOIN dining_tables t ON t.id = o.table_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY kt.created_at ASC, kt.id ASC',
            $params
        );
        if ($tickets === []) {
            return [];
        }

        $ids = [];
        $itemParams = [];
        foreach ($tickets as $index => $ticket) {
            $key = 'ticket_' . $index;
            $ids[] = ':' . $key;
            $itemParams[$key] = (int) $ticket['id'];
        }
        $items = $this->db->fetchAll(
            'SELECT kti.id, kti.ticket_id, kti.order_item_id, kti.status, kti.version, kti.started_at, kti.ready_at, kti.served_at,
                    oi.product_name_snapshot, oi.variant_name_snapshot, oi.quantity, oi.notes
             FROM kitchen_ticket_items kti
             INNER JOIN order_items oi ON oi.id = kti.order_item_id
             WHERE kti.ticket_id IN (' . implode(', ', $ids) . ')
             ORDER BY kti.id ASC',
            $itemParams
        );
        $itemsByTicket = [];
        foreach ($items as $item) {
            $itemsByTicket[(int) $item['ticket_id']][] = $item;
        }
        foreach ($tickets as &$ticket) {
            $ticket['items'] = $itemsByTicket[(int) $ticket['id']] ?? [];
        }
        unset($ticket);
        return $tickets;
    }
}
