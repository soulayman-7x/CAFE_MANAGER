<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class PurchasingRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSuppliers(int $branchId, ?string $search = null, bool $activeOnly = false): array
    {
        $sql = "SELECT s.id, s.branch_id, s.code, s.name, s.contact_person, s.phone, s.email, s.address, s.tax_id, s.notes, s.is_active,
                       COALESCE(SUM(CASE WHEN si.status IN ('unpaid', 'partial') THEN GREATEST(0, si.total - si.paid_amount - si.credited_amount) ELSE 0 END), 0.00) AS outstanding_balance
                FROM suppliers s
                LEFT JOIN supplier_invoices si ON si.supplier_id = s.id AND si.branch_id = s.branch_id
                WHERE s.branch_id = :branch_id AND s.deleted_at IS NULL";
        $params = ['branch_id' => $branchId];

        if ($activeOnly) {
            $sql .= ' AND s.is_active = 1';
        }
        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $sql .= ' AND (s.code LIKE :q_code OR s.name LIKE :q_name OR s.phone LIKE :q_phone)';
            $params['q_code'] = $like;
            $params['q_name'] = $like;
            $params['q_phone'] = $like;
        }

        $sql .= ' GROUP BY s.id, s.branch_id, s.code, s.name, s.contact_person, s.phone, s.email, s.address, s.tax_id, s.notes, s.is_active
                  ORDER BY s.id DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findSupplierById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM suppliers WHERE id = :id AND deleted_at IS NULL LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findSupplierByCode(string $code): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, code FROM suppliers WHERE code = :code AND deleted_at IS NULL LIMIT 1',
            ['code' => $code]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createSupplier(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO suppliers (branch_id, code, name, contact_person, phone, email, address, tax_id, notes, is_active, created_at, updated_at)
             VALUES (:branch_id, :code, :name, :contact_person, :phone, :email, :address, :tax_id, :notes, :is_active, :created_at, :updated_at)',
            [
                'branch_id' => $data['branch_id'],
                'code' => $data['code'],
                'name' => $data['name'],
                'contact_person' => $data['contact_person'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'],
                'tax_id' => $data['tax_id'],
                'notes' => $data['notes'],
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
    public function updateSupplier(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE suppliers
             SET code = :code,
                 name = :name,
                 contact_person = :contact_person,
                 phone = :phone,
                 email = :email,
                 address = :address,
                 tax_id = :tax_id,
                 notes = :notes,
                 is_active = :is_active,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'code' => $data['code'],
                'name' => $data['name'],
                'contact_person' => $data['contact_person'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'address' => $data['address'],
                'tax_id' => $data['tax_id'],
                'notes' => $data['notes'],
                'is_active' => $data['is_active'],
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPurchaseOrders(int $branchId, ?string $status = null, ?int $supplierId = null): array
    {
        $sql = 'SELECT po.id, po.order_number, po.branch_id, po.supplier_id, po.user_id, po.status,
                       po.order_date, po.expected_date, po.subtotal, po.tax_amount, po.total,
                       po.sent_at, po.closed_at, po.cancelled_at, po.created_at,
                       s.name AS supplier_name, s.code AS supplier_code,
                       u.full_name AS created_by_name
                FROM purchase_orders po
                INNER JOIN suppliers s ON s.id = po.supplier_id
                INNER JOIN users u ON u.id = po.user_id
                WHERE po.branch_id = :branch_id';
        $params = ['branch_id' => $branchId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND po.status = :status';
            $params['status'] = $status;
        }
        if ($supplierId !== null && $supplierId > 0) {
            $sql .= ' AND po.supplier_id = :supplier_id';
            $params['supplier_id'] = $supplierId;
        }

        $sql .= ' ORDER BY po.id DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPurchaseOrderById(int $id, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT po.*, s.name AS supplier_name, s.code AS supplier_code, s.phone AS supplier_phone,
                       u.full_name AS created_by_name
                FROM purchase_orders po
                INNER JOIN suppliers s ON s.id = po.supplier_id
                INNER JOIN users u ON u.id = po.user_id
                WHERE po.id = :id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function itemsForPurchaseOrder(int $poId, bool $forUpdate = false): array
    {
        $sql = 'SELECT poi.*, ii.sku, ii.name_ar AS item_name_ar, ii.name_fr AS item_name_fr,
                       ii.base_unit_id, ii.track_batches,
                       u.code AS unit_code, u.symbol AS unit_symbol, u.name_ar AS unit_name_ar, u.name_fr AS unit_name_fr
                FROM purchase_order_items poi
                INNER JOIN inventory_items ii ON ii.id = poi.inventory_item_id
                INNER JOIN units u ON u.id = poi.unit_id
                WHERE poi.purchase_order_id = :po_id
                ORDER BY poi.id ASC';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->fetchAll($sql, ['po_id' => $poId]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createPurchaseOrder(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO purchase_orders (order_number, branch_id, supplier_id, user_id, approved_by, status, order_date, expected_date, subtotal, tax_amount, total, notes, created_at, updated_at)
             VALUES (:order_number, :branch_id, :supplier_id, :user_id, NULL, :status, :order_date, :expected_date, :subtotal, :tax_amount, :total, :notes, :created_at, :updated_at)',
            [
                'order_number' => $data['order_number'],
                'branch_id' => $data['branch_id'],
                'supplier_id' => $data['supplier_id'],
                'user_id' => $data['user_id'],
                'status' => $data['status'],
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'],
                'subtotal' => $data['subtotal'],
                'tax_amount' => $data['tax_amount'],
                'total' => $data['total'],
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
    public function insertPurchaseOrderItem(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO purchase_order_items (purchase_order_id, inventory_item_id, unit_id, quantity_ordered, quantity_received, unit_cost, tax_rate, tax_amount, line_total, notes, created_at, updated_at)
             VALUES (:po_id, :item_id, :unit_id, :qty_ordered, 0.000, :unit_cost, :tax_rate, :tax_amount, :line_total, :notes, :created_at, :updated_at)',
            [
                'po_id' => $data['purchase_order_id'],
                'item_id' => $data['inventory_item_id'],
                'unit_id' => $data['unit_id'],
                'qty_ordered' => $data['quantity_ordered'],
                'unit_cost' => $data['unit_cost'],
                'tax_rate' => $data['tax_rate'],
                'tax_amount' => $data['tax_amount'],
                'line_total' => $data['line_total'],
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function updatePurchaseOrderStatus(
        int $poId,
        string $status,
        ?string $sentAt = null,
        ?string $closedAt = null,
        ?string $cancelledAt = null,
    ): void {
        $this->db->execute(
            'UPDATE purchase_orders
             SET status = :status,
                 sent_at = COALESCE(:sent_at, sent_at),
                 closed_at = COALESCE(:closed_at, closed_at),
                 cancelled_at = COALESCE(:cancelled_at, cancelled_at),
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $poId,
                'status' => $status,
                'sent_at' => $sentAt,
                'closed_at' => $closedAt,
                'cancelled_at' => $cancelledAt,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function updatePurchaseOrderItemReceived(int $poiId, string $newReceivedQty): void
    {
        $this->db->execute(
            'UPDATE purchase_order_items SET quantity_received = :qty, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $poiId,
                'qty' => $newReceivedQty,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createGoodsReceipt(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO goods_receipts (receipt_number, purchase_order_id, supplier_id, branch_id, location_id, user_id, received_at, notes, created_at, updated_at)
             VALUES (:receipt_number, :po_id, :supplier_id, :branch_id, :location_id, :user_id, :received_at, :notes, :created_at, :updated_at)',
            [
                'receipt_number' => $data['receipt_number'],
                'po_id' => $data['purchase_order_id'],
                'supplier_id' => $data['supplier_id'],
                'branch_id' => $data['branch_id'],
                'location_id' => $data['location_id'],
                'user_id' => $data['user_id'],
                'received_at' => $now,
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertGoodsReceiptItem(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO goods_receipt_items (goods_receipt_id, purchase_order_item_id, inventory_item_id, unit_id, quantity_received, base_quantity, unit_cost, batch_code, expiry_date, stock_movement_id, created_at, updated_at)
             VALUES (:receipt_id, :poi_id, :item_id, :unit_id, :qty_received, :base_qty, :unit_cost, :batch_code, :expiry_date, NULL, :created_at, :updated_at)',
            [
                'receipt_id' => $data['goods_receipt_id'],
                'poi_id' => $data['purchase_order_item_id'],
                'item_id' => $data['inventory_item_id'],
                'unit_id' => $data['unit_id'],
                'qty_received' => $data['quantity_received'],
                'base_qty' => $data['base_quantity'],
                'unit_cost' => $data['unit_cost'],
                'batch_code' => $data['batch_code'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function linkGoodsReceiptItemMovement(int $griId, string $baseQty, int $movementId): void
    {
        $this->db->execute(
            'UPDATE goods_receipt_items SET base_quantity = :base_qty, stock_movement_id = :mov_id, updated_at = :updated_at WHERE id = :id',
            [
                'id' => $griId,
                'base_qty' => $baseQty,
                'mov_id' => $movementId,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function receiptsForPurchaseOrder(int $poId): array
    {
        return $this->db->fetchAll(
            'SELECT gr.*, sl.name_ar AS location_name_ar, sl.name_fr AS location_name_fr, u.full_name AS received_by_name
             FROM goods_receipts gr
             INNER JOIN stock_locations sl ON sl.id = gr.location_id
             INNER JOIN users u ON u.id = gr.user_id
             WHERE gr.purchase_order_id = :po_id
             ORDER BY gr.id DESC',
            ['po_id' => $poId]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createSupplierInvoice(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO supplier_invoices (invoice_number, supplier_reference, branch_id, supplier_id, purchase_order_id, goods_receipt_id, user_id, status, invoice_date, due_date, subtotal, tax_amount, total, paid_amount, credited_amount, notes, created_at, updated_at)
             VALUES (:inv_num, :sup_ref, :branch_id, :supplier_id, :po_id, :gr_id, :user_id, :status, :inv_date, :due_date, :subtotal, :tax_amount, :total, 0.00, 0.00, :notes, :created_at, :updated_at)',
            [
                'inv_num' => $data['invoice_number'],
                'sup_ref' => $data['supplier_reference'] ?? null,
                'branch_id' => $data['branch_id'],
                'supplier_id' => $data['supplier_id'],
                'po_id' => $data['purchase_order_id'] ?? null,
                'gr_id' => $data['goods_receipt_id'] ?? null,
                'user_id' => $data['user_id'],
                'status' => $data['status'],
                'inv_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $data['subtotal'],
                'tax_amount' => $data['tax_amount'],
                'total' => $data['total'],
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
    public function listSupplierInvoices(int $branchId, ?int $supplierId = null, ?string $status = null): array
    {
        $sql = 'SELECT si.*, s.name AS supplier_name, s.code AS supplier_code, po.order_number AS po_number
                FROM supplier_invoices si
                INNER JOIN suppliers s ON s.id = si.supplier_id
                LEFT JOIN purchase_orders po ON po.id = si.purchase_order_id
                WHERE si.branch_id = :branch_id';
        $params = ['branch_id' => $branchId];

        if ($supplierId !== null && $supplierId > 0) {
            $sql .= ' AND si.supplier_id = :supplier_id';
            $params['supplier_id'] = $supplierId;
        }
        if ($status !== null && $status !== '') {
            $sql .= ' AND si.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY si.id DESC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findSupplierInvoiceById(int $id, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT si.*, s.name AS supplier_name, s.code AS supplier_code
                FROM supplier_invoices si
                INNER JOIN suppliers s ON s.id = si.supplier_id
                WHERE si.id = :id
                LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        return $this->db->fetchOne($sql, ['id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function invoicesForPurchaseOrder(int $poId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM supplier_invoices WHERE purchase_order_id = :po_id ORDER BY id DESC',
            ['po_id' => $poId]
        );
    }

    public function updateSupplierInvoiceAmounts(int $invoiceId, string $paidAmount, string $creditedAmount, string $status): void
    {
        $this->db->execute(
            'UPDATE supplier_invoices
             SET paid_amount = :paid_amount,
                 credited_amount = :credited_amount,
                 status = :status,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $invoiceId,
                'paid_amount' => $paidAmount,
                'credited_amount' => $creditedAmount,
                'status' => $status,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPaymentByUuid(string $uuid): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM supplier_payments WHERE client_request_uuid = :uuid LIMIT 1',
            ['uuid' => $uuid]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createSupplierPayment(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO supplier_payments (payment_number, client_request_uuid, branch_id, supplier_id, supplier_invoice_id, reverses_id, user_id, payment_method, amount, status, reference, notes, paid_at, created_at, updated_at)
             VALUES (:pay_num, :uuid, :branch_id, :supplier_id, :invoice_id, :reverses_id, :user_id, :method, :amount, :status, :reference, :notes, :paid_at, :created_at, :updated_at)',
            [
                'pay_num' => $data['payment_number'],
                'uuid' => $data['client_request_uuid'] ?? null,
                'branch_id' => $data['branch_id'],
                'supplier_id' => $data['supplier_id'],
                'invoice_id' => $data['supplier_invoice_id'],
                'reverses_id' => $data['reverses_id'] ?? null,
                'user_id' => $data['user_id'],
                'method' => $data['payment_method'],
                'amount' => $data['amount'],
                'status' => $data['status'] ?? 'completed',
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'paid_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paymentsForInvoice(int $invoiceId): array
    {
        return $this->db->fetchAll(
            'SELECT sp.*, u.full_name AS user_name
             FROM supplier_payments sp
             INNER JOIN users u ON u.id = sp.user_id
             WHERE sp.supplier_invoice_id = :invoice_id
             ORDER BY sp.id DESC',
            ['invoice_id' => $invoiceId]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createPurchaseReturn(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            "INSERT INTO purchase_returns (return_number, branch_id, supplier_id, purchase_order_id, supplier_invoice_id, location_id, user_id, status, return_date, total_amount, reason, created_at, updated_at)
             VALUES (:ret_num, :branch_id, :supplier_id, :po_id, :invoice_id, :location_id, :user_id, 'completed', :return_date, :total_amount, :reason, :created_at, :updated_at)",
            [
                'ret_num' => $data['return_number'],
                'branch_id' => $data['branch_id'],
                'supplier_id' => $data['supplier_id'],
                'po_id' => $data['purchase_order_id'] ?? null,
                'invoice_id' => $data['supplier_invoice_id'] ?? null,
                'location_id' => $data['location_id'],
                'user_id' => $data['user_id'],
                'return_date' => $data['return_date'],
                'total_amount' => $data['total_amount'],
                'reason' => $data['reason'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertPurchaseReturnItem(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO purchase_return_items (purchase_return_id, inventory_item_id, unit_id, quantity, base_quantity, unit_cost, line_total, stock_movement_id, created_at, updated_at)
             VALUES (:return_id, :item_id, :unit_id, :qty, :base_qty, :unit_cost, :line_total, :mov_id, :created_at, :updated_at)',
            [
                'return_id' => $data['purchase_return_id'],
                'item_id' => $data['inventory_item_id'],
                'unit_id' => $data['unit_id'],
                'qty' => $data['quantity'],
                'base_qty' => $data['base_quantity'],
                'unit_cost' => $data['unit_cost'],
                'line_total' => $data['line_total'],
                'mov_id' => $data['stock_movement_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function returnsForPurchaseOrder(int $poId): array
    {
        return $this->db->fetchAll(
            'SELECT pr.*, u.full_name AS user_name
             FROM purchase_returns pr
             INNER JOIN users u ON u.id = pr.user_id
             WHERE pr.purchase_order_id = :po_id
             ORDER BY pr.id DESC',
            ['po_id' => $poId]
        );
    }

    /**
     * Supplier price history and cheapest quote comparison per inventory item (normalized per input unit as purchased).
     *
     * @return array<int, array<string, mixed>>
     */
    public function priceComparisonByItem(int $branchId, ?int $itemId = null): array
    {
        $sql = 'SELECT gri.inventory_item_id,
                       ii.sku, ii.name_ar AS item_name_ar, ii.name_fr AS item_name_fr,
                       gr.supplier_id, s.name AS supplier_name, s.code AS supplier_code,
                       u.symbol AS unit_symbol, u.code AS unit_code,
                       MIN(gri.unit_cost) AS min_unit_cost,
                       MAX(gri.unit_cost) AS max_unit_cost,
                       SUBSTRING_INDEX(GROUP_CONCAT(gri.unit_cost ORDER BY gr.received_at DESC, gri.id DESC), \',\', 1) AS last_unit_cost,
                       MAX(gr.received_at) AS last_received_at
                FROM goods_receipt_items gri
                INNER JOIN goods_receipts gr ON gr.id = gri.goods_receipt_id
                INNER JOIN suppliers s ON s.id = gr.supplier_id
                INNER JOIN inventory_items ii ON ii.id = gri.inventory_item_id
                INNER JOIN units u ON u.id = gri.unit_id
                WHERE gr.branch_id = :branch_id';
        $params = ['branch_id' => $branchId];

        if ($itemId !== null && $itemId > 0) {
            $sql .= ' AND gri.inventory_item_id = :item_id';
            $params['item_id'] = $itemId;
        }

        $sql .= ' GROUP BY gri.inventory_item_id, ii.sku, ii.name_ar, ii.name_fr, gr.supplier_id, s.name, s.code, u.symbol, u.code
                  ORDER BY ii.sku ASC, min_unit_cost ASC';

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Unpaid/partial supplier invoices due within $withinDays or overdue.
     *
     * @return array<int, array<string, mixed>>
     */
    public function dueOrOverdueInvoices(int $branchId, string $cutoffDate): array
    {
        return $this->db->fetchAll(
            "SELECT si.id, si.invoice_number, si.supplier_id, s.name AS supplier_name,
                    si.due_date, si.total, si.paid_amount, si.credited_amount,
                    (si.total - si.paid_amount - si.credited_amount) AS remaining_amount
             FROM supplier_invoices si
             INNER JOIN suppliers s ON s.id = si.supplier_id
             WHERE si.branch_id = :branch_id
               AND si.status IN ('unpaid', 'partial')
               AND si.due_date IS NOT NULL
               AND si.due_date <= :cutoff_date
               AND (si.total - si.paid_amount - si.credited_amount) > 0
             ORDER BY si.due_date ASC, si.id ASC",
            [
                'branch_id' => $branchId,
                'cutoff_date' => $cutoffDate,
            ]
        );
    }

    /**
     * Supplier aging buckets (current, 1-30, 31-60, 61+) relative to $asOfDate (UTC Y-m-d).
     *
     * @return array<int, array<string, mixed>>
     */
    public function agingSummaryBySupplier(int $branchId, string $asOfDate): array
    {
        return $this->db->fetchAll(
            "SELECT s.id AS supplier_id, s.code AS supplier_code, s.name AS supplier_name,
                    COALESCE(SUM(CASE WHEN si.status IN ('unpaid', 'partial') AND (si.due_date IS NULL OR DATEDIFF(:d1, si.due_date) <= 0) THEN GREATEST(0, si.total - si.paid_amount - si.credited_amount) ELSE 0 END), 0.00) AS current_amount,
                    COALESCE(SUM(CASE WHEN si.status IN ('unpaid', 'partial') AND DATEDIFF(:d2, si.due_date) BETWEEN 1 AND 30 THEN GREATEST(0, si.total - si.paid_amount - si.credited_amount) ELSE 0 END), 0.00) AS bucket_1_30,
                    COALESCE(SUM(CASE WHEN si.status IN ('unpaid', 'partial') AND DATEDIFF(:d3, si.due_date) BETWEEN 31 AND 60 THEN GREATEST(0, si.total - si.paid_amount - si.credited_amount) ELSE 0 END), 0.00) AS bucket_31_60,
                    COALESCE(SUM(CASE WHEN si.status IN ('unpaid', 'partial') AND DATEDIFF(:d4, si.due_date) > 60 THEN GREATEST(0, si.total - si.paid_amount - si.credited_amount) ELSE 0 END), 0.00) AS bucket_61_plus,
                    COALESCE(SUM(CASE WHEN si.status IN ('unpaid', 'partial') THEN GREATEST(0, si.total - si.paid_amount - si.credited_amount) ELSE 0 END), 0.00) AS total_outstanding
             FROM suppliers s
             LEFT JOIN supplier_invoices si ON si.supplier_id = s.id AND si.branch_id = s.branch_id
             WHERE s.branch_id = :branch_id AND s.deleted_at IS NULL
             GROUP BY s.id, s.code, s.name
             HAVING total_outstanding > 0
             ORDER BY total_outstanding DESC",
            [
                'branch_id' => $branchId,
                'd1' => $asOfDate,
                'd2' => $asOfDate,
                'd3' => $asOfDate,
                'd4' => $asOfDate,
            ]
        );
    }
}
