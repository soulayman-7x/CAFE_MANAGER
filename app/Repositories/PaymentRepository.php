<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class PaymentRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUuid(string $uuid): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, order_id, invoice_id, amount, status FROM payments WHERE client_request_uuid = :uuid LIMIT 1',
            ['uuid' => $uuid]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return $this->db->fetchOne(
            "SELECT * FROM payments WHERE id = :id LIMIT 1{$lock}",
            ['id' => $id]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function paymentsByOrder(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, u.username AS cashier_username, u.full_name AS cashier_name
             FROM payments p
             INNER JOIN users u ON u.id = p.user_id
             WHERE p.order_id = :order_id
             ORDER BY p.id ASC',
            ['order_id' => $orderId]
        );
    }

    public function sumNetPaidByOrder(int $orderId): string
    {
        $row = $this->db->fetchOne(
            "SELECT COALESCE(SUM(amount), 0.00) AS net_paid
             FROM payments
             WHERE order_id = :order_id AND status IN ('completed', 'refunded')",
            ['order_id' => $orderId]
        );

        if ($row === null || $row['net_paid'] === null) {
            return '0.00';
        }
        return \App\Helpers\Money::normalize((string) $row['net_paid'], 2);
    }

    public function sumRefundedForPayment(int $paymentId): string
    {
        $row = $this->db->fetchOne(
            'SELECT COALESCE(SUM(ABS(amount)), 0.00) AS refunded_total
             FROM payments
             WHERE reverses_id = :pid',
            ['pid' => $paymentId]
        );

        if ($row === null || $row['refunded_total'] === null) {
            return '0.00';
        }
        return \App\Helpers\Money::normalize((string) $row['refunded_total'], 2);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insertPayment(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO payments (order_id, invoice_id, reverses_id, client_request_uuid, branch_id, user_id,
                                   cash_session_id, payment_method, amount, tendered_amount, change_amount,
                                   status, reference, paid_at, created_at, updated_at)
             VALUES (:order_id, :invoice_id, :reverses_id, :uuid, :branch_id, :user_id,
                     :cash_session_id, :method, :amount, :tendered, :change_amt,
                     :status, :reference, :paid_at, :created_at, :updated_at)',
            [
                'order_id' => $data['order_id'],
                'invoice_id' => $data['invoice_id'],
                'reverses_id' => $data['reverses_id'] ?? null,
                'uuid' => $data['client_request_uuid'] ?? null,
                'branch_id' => $data['branch_id'],
                'user_id' => $data['user_id'],
                'cash_session_id' => $data['cash_session_id'] ?? null,
                'method' => $data['payment_method'],
                'amount' => $data['amount'],
                'tendered' => $data['tendered_amount'] ?? null,
                'change_amt' => $data['change_amount'] ?? null,
                'status' => $data['status'] ?? 'completed',
                'reference' => $data['reference'] ?? null,
                'paid_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function invoicesByOrder(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM invoices WHERE order_id = :order_id ORDER BY id ASC',
            ['order_id' => $orderId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findInvoiceById(int $invoiceId, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        return $this->db->fetchOne(
            "SELECT * FROM invoices WHERE id = :id LIMIT 1{$lock}",
            ['id' => $invoiceId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPrimaryInvoice(int $orderId): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM invoices WHERE order_id = :order_id AND split_label IS NULL AND status != 'voided' ORDER BY id ASC LIMIT 1",
            ['order_id' => $orderId]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createInvoice(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO invoices (invoice_number, order_id, branch_id, user_id, customer_id, split_label,
                                   subtotal, discount, tax_amount, total, paid_amount, status, issued_at, created_at, updated_at)
             VALUES (:inv_num, :order_id, :branch_id, :user_id, :customer_id, :split_label,
                     :subtotal, :discount, :tax_amount, :total, :paid_amount, :status, :issued_at, :created_at, :updated_at)',
            [
                'inv_num' => $data['invoice_number'],
                'order_id' => $data['order_id'],
                'branch_id' => $data['branch_id'],
                'user_id' => $data['user_id'],
                'customer_id' => $data['customer_id'],
                'split_label' => $data['split_label'] ?? null,
                'subtotal' => $data['subtotal'],
                'discount' => $data['discount'],
                'tax_amount' => $data['tax_amount'],
                'total' => $data['total'],
                'paid_amount' => $data['paid_amount'] ?? '0.00',
                'status' => $data['status'] ?? 'issued',
                'issued_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    public function updateInvoicePaidAmount(int $invoiceId, string $paidAmount, string $status): void
    {
        $this->db->execute(
            'UPDATE invoices SET paid_amount = :paid, status = :status, updated_at = :updated_at WHERE id = :id',
            ['id' => $invoiceId, 'paid' => $paidAmount, 'status' => $status, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function voidUnpaidPrimaryInvoice(int $orderId): void
    {
        $this->db->execute(
            "UPDATE invoices SET status = 'voided', updated_at = :updated_at
             WHERE order_id = :order_id AND split_label IS NULL AND paid_amount = 0.00",
            ['order_id' => $orderId, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    public function countPrints(int $invoiceId): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM invoice_prints WHERE invoice_id = :id', ['id' => $invoiceId]);
        return $row !== null ? (int) $row['cnt'] : 0;
    }

    public function recordPrint(int $invoiceId, int $orderId, int $userId, string $printType, ?string $reason): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO invoice_prints (invoice_id, order_id, user_id, print_type, reason, printed_at, created_at, updated_at)
             VALUES (:invoice_id, :order_id, :user_id, :print_type, :reason, :printed_at, :created_at, :updated_at)',
            [
                'invoice_id' => $invoiceId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'print_type' => $printType,
                'reason' => $reason,
                'printed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function printsByOrder(int $orderId): array
    {
        return $this->db->fetchAll(
            'SELECT ip.*, i.invoice_number, u.username
             FROM invoice_prints ip
             INNER JOIN invoices i ON i.id = ip.invoice_id
             INNER JOIN users u ON u.id = ip.user_id
             WHERE ip.order_id = :order_id
             ORDER BY ip.id ASC',
            ['order_id' => $orderId]
        );
    }
}
