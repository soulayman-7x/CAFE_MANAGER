<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class OrderRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return $this->db->fetchOne(
            "SELECT o.*, b.code AS branch_code, b.name AS branch_name,
                    t.table_number, a.name_ar AS area_name_ar, a.name_fr AS area_name_fr,
                    u.username AS cashier_username, u.full_name AS cashier_name,
                    c.name AS customer_name, c.phone AS customer_phone
             FROM orders o
             INNER JOIN branches b ON b.id = o.branch_id
             LEFT JOIN dining_tables t ON t.id = o.table_id
             LEFT JOIN dining_areas a ON a.id = t.area_id
             INNER JOIN users u ON u.id = o.user_id
             LEFT JOIN customers c ON c.id = o.customer_id
             WHERE o.id = :id
             LIMIT 1{$lock}",
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUuid(string $uuid): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, order_number, status, payment_status, total FROM orders WHERE client_request_uuid = :uuid LIMIT 1',
            ['uuid' => $uuid]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveTableOrder(int $tableId, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return $this->db->fetchOne(
            "SELECT id, order_number, status
             FROM orders
             WHERE table_id = :table_id AND status IN ('open', 'held', 'confirmed')
             ORDER BY id DESC
             LIMIT 1{$lock}",
            ['table_id' => $tableId]
        );
    }

    /**
     * @param array{status?: ?string, payment_status?: ?string, q?: ?string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginateByBranch(int $branchId, array $filters, int $page, int $perPage): array
    {
        $where = ['o.branch_id = :branch_id'];
        $params = ['branch_id' => $branchId];

        if (!empty($filters['status'])) {
            $where[] = 'o.status = :status';
            $params['status'] = (string) $filters['status'];
        }
        if (!empty($filters['payment_status'])) {
            $where[] = 'o.payment_status = :payment_status';
            $params['payment_status'] = (string) $filters['payment_status'];
        }
        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(o.order_number LIKE :q_num OR u.username LIKE :q_user)';
            $params['q_num'] = $term;
            $params['q_user'] = $term;
        }

        $whereSql = implode(' AND ', $where);
        $countRow = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt FROM orders o INNER JOIN users u ON u.id = o.user_id WHERE {$whereSql}",
            $params
        );
        $total = $countRow !== null ? (int) $countRow['cnt'] : 0;

        $offset = max(0, ($page - 1) * $perPage);
        $rows = $this->db->fetchAll(
            "SELECT o.id, o.order_number, o.order_type, o.status, o.payment_status,
                    o.subtotal, o.discount, o.tax_amount, o.total, o.paid_amount,
                    o.created_at, t.table_number, u.full_name AS cashier_name
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             LEFT JOIN dining_tables t ON t.id = o.table_id
             WHERE {$whereSql}
             ORDER BY o.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $rows, 'total' => $total];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listOpenAndHeldByBranch(int $branchId): array
    {
        return $this->db->fetchAll(
            "SELECT o.id, o.order_number, o.order_type, o.status, o.payment_status,
                    o.total, o.paid_amount, o.table_id, t.table_number, o.created_at
             FROM orders o
             LEFT JOIN dining_tables t ON t.id = o.table_id
             WHERE o.branch_id = :branch_id AND o.status IN ('open', 'held', 'confirmed') AND o.payment_status != 'paid'
             ORDER BY o.id DESC",
            ['branch_id' => $branchId]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function itemsWithAddons(int $orderId): array
    {
        $items = $this->db->fetchAll(
            'SELECT id, order_id, product_id, variant_id, product_name_snapshot, variant_name_snapshot,
                    station_type_snapshot, quantity, unit_price, unit_cost, cogs_snapshot, discount, tax_rate,
                    tax_mode, tax_amount, total, notes, status
             FROM order_items
             WHERE order_id = :order_id
             ORDER BY id ASC',
            ['order_id' => $orderId]
        );

        if ($items === []) {
            return [];
        }

        $addonRows = $this->db->fetchAll(
            'SELECT oia.id, oia.order_item_id, oia.addon_id, oia.addon_name_snapshot, oia.price, oia.quantity, oia.total
             FROM order_item_addons oia
             INNER JOIN order_items oi ON oi.id = oia.order_item_id
             WHERE oi.order_id = :order_id
             ORDER BY oia.id ASC',
            ['order_id' => $orderId]
        );

        $addonsByItem = [];
        foreach ($addonRows as $a) {
            $addonsByItem[(int) $a['order_item_id']][] = $a;
        }

        foreach ($items as &$item) {
            $item['addons'] = $addonsByItem[(int) $item['id']] ?? [];
        }
        unset($item);

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findItemById(int $orderId, int $itemId): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM order_items WHERE id = :id AND order_id = :order_id LIMIT 1',
            ['id' => $itemId, 'order_id' => $orderId]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createOrder(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO orders (order_number, client_request_uuid, branch_id, customer_id, table_id, user_id,
                                 order_type, status, payment_status, tax_mode_snapshot, subtotal, discount,
                                 discount_percent, tax_amount, total, paid_amount, notes, created_at, updated_at)
             VALUES (:order_number, :uuid, :branch_id, :customer_id, :table_id, :user_id,
                     :order_type, :status, :payment_status, :tax_mode, 0.00, 0.00,
                     0.00, 0.00, 0.00, 0.00, :notes, :created_at, :updated_at)',
            [
                'order_number' => $data['order_number'],
                'uuid' => $data['client_request_uuid'],
                'branch_id' => $data['branch_id'],
                'customer_id' => $data['customer_id'],
                'table_id' => $data['table_id'],
                'user_id' => $data['user_id'],
                'order_type' => $data['order_type'],
                'status' => $data['status'],
                'payment_status' => $data['payment_status'],
                'tax_mode' => $data['tax_mode_snapshot'],
                'notes' => $data['notes'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createOrderItem(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO order_items (order_id, product_id, variant_id, product_name_snapshot, variant_name_snapshot,
                                      station_type_snapshot, quantity, unit_price, unit_cost, discount, tax_rate,
                                      tax_mode, tax_amount, total, notes, status, created_at, updated_at)
             VALUES (:order_id, :product_id, :variant_id, :prod_name, :var_name,
                     :station, :qty, :unit_price, :unit_cost, :discount, :tax_rate,
                     :tax_mode, :tax_amount, :total, :notes, :status, :created_at, :updated_at)',
            [
                'order_id' => $data['order_id'],
                'product_id' => $data['product_id'],
                'variant_id' => $data['variant_id'],
                'prod_name' => $data['product_name_snapshot'],
                'var_name' => $data['variant_name_snapshot'],
                'station' => $data['station_type_snapshot'],
                'qty' => $data['quantity'],
                'unit_price' => $data['unit_price'],
                'unit_cost' => $data['unit_cost'],
                'discount' => $data['discount'],
                'tax_rate' => $data['tax_rate'],
                'tax_mode' => $data['tax_mode'],
                'tax_amount' => $data['tax_amount'],
                'total' => $data['total'],
                'notes' => $data['notes'],
                'status' => $data['status'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function createOrderItemAddon(int $orderItemId, int $addonId, string $nameSnapshot, string $price, string $qty, string $total): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO order_item_addons (order_item_id, addon_id, addon_name_snapshot, price, quantity, total, created_at, updated_at)
             VALUES (:item_id, :addon_id, :name, :price, :qty, :total, :created_at, :updated_at)',
            [
                'item_id' => $orderItemId,
                'addon_id' => $addonId,
                'name' => $nameSnapshot,
                'price' => $price,
                'qty' => $qty,
                'total' => $total,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    public function updateOrderItemFields(int $itemId, string $quantity, string $discount, ?string $notes): void
    {
        $this->db->execute(
            'UPDATE order_items SET quantity = :qty, discount = :discount, notes = :notes, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $itemId,
                'qty' => $quantity,
                'discount' => $discount,
                'notes' => $notes,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updateOrderItemTotals(int $itemId, string $taxAmount, string $total): void
    {
        $this->db->execute(
            'UPDATE order_items SET tax_amount = :tax_amount, total = :total, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $itemId,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updateOrderItemCogs(int $itemId, string $cogsSnapshot, string $unitCost): void
    {
        $this->db->execute(
            'UPDATE order_items SET cogs_snapshot = :cogs, unit_cost = :unit_cost, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $itemId,
                'cogs' => $cogsSnapshot,
                'unit_cost' => $unitCost,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function deleteOrderItem(int $itemId): void
    {
        $this->db->execute('DELETE FROM order_item_addons WHERE order_item_id = :id', ['id' => $itemId]);
        $this->db->execute('DELETE FROM order_items WHERE id = :id', ['id' => $itemId]);
    }

    public function updateOrderTotals(int $orderId, string $subtotal, string $discount, string $discountPercent, string $taxAmount, string $total, ?int $approvedBy = null): void
    {
        $this->db->execute(
            'UPDATE orders
             SET subtotal = :subtotal,
                 discount = :discount,
                 discount_percent = :discount_percent,
                 tax_amount = :tax_amount,
                 total = :total,
                 approved_by = COALESCE(:approved_by, approved_by),
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $orderId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_percent' => $discountPercent,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'approved_by' => $approvedBy,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updateOrderStatus(int $orderId, string $status, ?string $confirmedAt = null, ?string $completedAt = null): void
    {
        $this->db->execute(
            'UPDATE orders
             SET status = :status,
                 confirmed_at = COALESCE(:confirmed_at, confirmed_at),
                 completed_at = COALESCE(:completed_at, completed_at),
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $orderId,
                'status' => $status,
                'confirmed_at' => $confirmedAt,
                'completed_at' => $completedAt,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updateOrderPaymentState(int $orderId, string $paymentStatus, string $paidAmount): void
    {
        $this->db->execute(
            'UPDATE orders SET payment_status = :ps, paid_amount = :paid, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $orderId,
                'ps' => $paymentStatus,
                'paid' => $paidAmount,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updateOrderNotes(int $orderId, ?string $notes): void
    {
        $this->db->execute(
            'UPDATE orders SET notes = :notes, updated_at = :updated_at WHERE id = :id',
            ['id' => $orderId, 'notes' => $notes, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function updateOrderTable(int $orderId, ?int $tableId): void
    {
        $this->db->execute(
            'UPDATE orders SET table_id = :table_id, updated_at = :updated_at WHERE id = :id',
            ['id' => $orderId, 'table_id' => $tableId, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function reassignItems(int $fromOrderId, int $toOrderId): void
    {
        $this->db->execute(
            'UPDATE order_items SET order_id = :to_id, updated_at = :updated_at WHERE order_id = :from_id',
            ['from_id' => $fromOrderId, 'to_id' => $toOrderId, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function markPendingItemsCancelled(int $orderId): void
    {
        $this->db->execute(
            "UPDATE order_items SET status = 'cancelled', updated_at = :updated_at WHERE order_id = :order_id AND status != 'cancelled'",
            ['order_id' => $orderId, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function recordStatusHistory(int $orderId, ?int $userId, ?string $fromStatus, string $toStatus, ?string $notes = null): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO order_status_history (order_id, user_id, from_status, to_status, notes, created_at, updated_at)
             VALUES (:order_id, :user_id, :from_status, :to_status, :notes, :created_at, :updated_at)',
            [
                'order_id' => $orderId,
                'user_id' => $userId,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'notes' => $notes,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    public function recordCancellation(int $orderId, int $userId, ?int $approvedBy, bool $wasPaid, string $reason): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO order_cancellations (order_id, user_id, approved_by, was_paid, reason, cancelled_at, created_at, updated_at)
             VALUES (:order_id, :user_id, :approved_by, :was_paid, :reason, :cancelled_at, :created_at, :updated_at)',
            [
                'order_id' => $orderId,
                'user_id' => $userId,
                'approved_by' => $approvedBy,
                'was_paid' => $wasPaid ? 1 : 0,
                'reason' => $reason,
                'cancelled_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function statusHistory(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT h.id, h.from_status, h.to_status, h.notes, h.created_at, u.username
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = :order_id
             ORDER BY h.id ASC',
            ['order_id' => $orderId]
        );
    }
}
