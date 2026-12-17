<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Helpers\Money;
use App\Repositories\BranchRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SequenceRepository;
use App\Repositories\SettingRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;
use PDOException;

final class PaymentService
{
    public function __construct(
        private readonly Database $db,
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly BranchRepository $branches,
        private readonly SequenceRepository $sequences,
        private readonly SettingRepository $settings,
        private readonly OrderService $orderService,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * Record one or multiple (mixed) payments against an order or specific split invoice.
     *
     * @param list<array{method: string, amount: string, tendered_amount?: ?string, reference?: ?string}> $lines
     * @return array{order_id: int, invoice_id: int, payment_status: string, paid_amount: string, remaining: string}
     */
    public function pay(
        int $orderId,
        array $lines,
        ?string $clientRequestUuid = null,
        ?int $invoiceId = null,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): array {
        $this->auth->authorize('payments.create');
        if ($lines === []) {
            throw new ValidationException(['payments' => [__('pos.payment_lines_required')]]);
        }

        $uuid = ($clientRequestUuid !== null && trim($clientRequestUuid) !== '') ? trim($clientRequestUuid) : null;
        if ($uuid !== null) {
            $existingPayment = $this->payments->findByUuid($uuid);
            if ($existingPayment !== null) {
                return $this->buildPaySummary((int) $existingPayment['order_id'], (int) $existingPayment['invoice_id']);
            }
        }

        $normalizedLines = $this->validatePaymentLines($lines);

        try {
            return $this->db->transaction(function () use ($orderId, $normalizedLines, $uuid, $invoiceId, $ipAddress, $userAgent): array {
                if ($uuid !== null) {
                    $existingPayment = $this->payments->findByUuid($uuid);
                    if ($existingPayment !== null) {
                        return $this->buildPaySummary((int) $existingPayment['order_id'], (int) $existingPayment['invoice_id']);
                    }
                }

                $order = $this->orders->findById($orderId, true);
                if ($order === null) {
                    throw new ValidationException(['order' => [__('common.not_found')]]);
                }
                if ($order['status'] === OrderStatus::Cancelled->value) {
                    throw new ValidationException(['order' => [__('pos.order_already_cancelled')]]);
                }

                $orderTotal = Money::normalize((string) $order['total'], 2);
                if (!Money::isPositive($orderTotal, 2)) {
                    throw new ValidationException(['order' => [__('pos.order_empty')]]);
                }

                $currentOrderPaid = $this->payments->sumNetPaidByOrder($orderId);
                $orderRemaining = Money::sub($orderTotal, $currentOrderPaid, 2);

                $batchTotal = '0.00';
                foreach ($normalizedLines as $line) {
                    $batchTotal = Money::add($batchTotal, $line['amount'], 2);
                }

                if (Money::cmp($batchTotal, $orderRemaining, 2) > 0) {
                    throw new ValidationException(['amount' => [__('pos.payment_exceeds_remaining', ['remaining' => $orderRemaining])]]);
                }

                $targetInvoiceId = $this->resolveOrCreateInvoiceForPayment($order, $invoiceId, $batchTotal);
                $userId = $this->auth->id() ?? 0;
                $branchId = (int) $order['branch_id'];

                foreach ($normalizedLines as $idx => $line) {
                    $this->payments->insertPayment([
                        'order_id' => $orderId,
                        'invoice_id' => $targetInvoiceId,
                        'client_request_uuid' => $idx === 0 ? $uuid : null,
                        'branch_id' => $branchId,
                        'user_id' => $userId,
                        'payment_method' => $line['method'],
                        'amount' => $line['amount'],
                        'tendered_amount' => $line['tendered_amount'],
                        'change_amount' => $line['change_amount'],
                        'status' => 'completed',
                        'reference' => $line['reference'],
                    ]);
                }

                $newNetPaid = $this->payments->sumNetPaidByOrder($orderId);
                $paymentStatus = $this->derivePaymentStatus($newNetPaid, $orderTotal, true);
                $this->orders->updateOrderPaymentState($orderId, $paymentStatus, $newNetPaid);

                if ($paymentStatus === PaymentStatus::Paid->value
                    && $this->settings->getValue('stock_deduction_timing', 'on_confirm') === 'on_payment') {
                    $this->orderService->deductStockForOrderIfNotDeducted($orderId, $ipAddress, $userAgent);
                }

                // Update invoice paid amount
                $inv = $this->payments->findInvoiceById($targetInvoiceId, true);
                if ($inv !== null) {
                    $invNewPaid = Money::add((string) $inv['paid_amount'], $batchTotal, 2);
                    $invTotal = Money::normalize((string) $inv['total'], 2);
                    $invStatus = Money::cmp($invNewPaid, $invTotal, 2) >= 0 ? 'paid' : 'partial';
                    $this->payments->updateInvoicePaidAmount($targetInvoiceId, $invNewPaid, $invStatus);
                }

                $this->audit->log(
                    'payments.recorded',
                    'order',
                    $orderId,
                    ['paid_amount' => $currentOrderPaid, 'payment_status' => $order['payment_status']],
                    ['paid_amount' => $newNetPaid, 'payment_status' => $paymentStatus, 'batch_total' => $batchTotal, 'invoice_id' => $targetInvoiceId],
                    $userId,
                    $branchId,
                    $ipAddress,
                    $userAgent
                );

                return [
                    'order_id' => $orderId,
                    'invoice_id' => $targetInvoiceId,
                    'payment_status' => $paymentStatus,
                    'paid_amount' => $newNetPaid,
                    'remaining' => Money::max('0.00', Money::sub($orderTotal, $newNetPaid, 2), 2),
                ];
            });
        } catch (PDOException $e) {
            if ($uuid !== null && (string) $e->getCode() === '23000') {
                $existingPayment = $this->payments->findByUuid($uuid);
                if ($existingPayment !== null) {
                    return $this->buildPaySummary((int) $existingPayment['order_id'], (int) $existingPayment['invoice_id']);
                }
            }
            throw $e;
        }
    }

    /**
     * Split an unpaid order into N equal child invoices (remainder penny allocated cleanly).
     *
     * @return list<array<string, mixed>>
     */
    public function splitBill(int $orderId, int $parts, string $ipAddress = '127.0.0.1', string $userAgent = ''): array
    {
        $this->auth->authorize('orders.split');
        if ($parts < 2 || $parts > 10) {
            throw new ValidationException(['parts' => [__('pos.split_parts_invalid')]]);
        }

        return $this->db->transaction(function () use ($orderId, $parts, $ipAddress, $userAgent): array {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }
            if ($order['payment_status'] !== PaymentStatus::Unpaid->value || $order['status'] === OrderStatus::Cancelled->value) {
                throw new ValidationException(['order' => [__('pos.cannot_split_paid_order')]]);
            }

            $total = Money::normalize((string) $order['total'], 2);
            if (!Money::isPositive($total, 2)) {
                throw new ValidationException(['order' => [__('pos.order_empty')]]);
            }

            $existingInvoices = $this->payments->invoicesByOrder($orderId);
            foreach ($existingInvoices as $inv) {
                if ($inv['split_label'] !== null && $inv['status'] !== 'voided') {
                    throw new ValidationException(['order' => [__('pos.order_already_split')]]);
                }
            }

            $this->payments->voidUnpaidPrimaryInvoice($orderId);

            $branchId = (int) $order['branch_id'];
            $branch = $this->branches->findById($branchId);
            $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
            $userId = $this->auth->id() ?? 0;

            $partsStr = (string) $parts;
            $baseTotal = Money::roundHalfUp(bcdiv($total, $partsStr, 4), 2);
            $baseSub = Money::roundHalfUp(bcdiv((string) $order['subtotal'], $partsStr, 4), 2);
            $baseDisc = Money::roundHalfUp(bcdiv((string) $order['discount'], $partsStr, 4), 2);
            $baseTax = Money::roundHalfUp(bcdiv((string) $order['tax_amount'], $partsStr, 4), 2);

            $sumTotal = '0.00';
            $sumSub = '0.00';
            $sumDisc = '0.00';
            $sumTax = '0.00';

            $created = [];
            for ($i = 1; $i <= $parts; $i++) {
                $isLast = $i === $parts;
                $partTotal = $isLast ? Money::sub($total, $sumTotal, 2) : $baseTotal;
                $partSub = $isLast ? Money::sub((string) $order['subtotal'], $sumSub, 2) : $baseSub;
                $partDisc = $isLast ? Money::sub((string) $order['discount'], $sumDisc, 2) : $baseDisc;
                $partTax = $isLast ? Money::sub((string) $order['tax_amount'], $sumTax, 2) : $baseTax;

                $sumTotal = Money::add($sumTotal, $partTotal, 2);
                $sumSub = Money::add($sumSub, $partSub, 2);
                $sumDisc = Money::add($sumDisc, $partDisc, 2);
                $sumTax = Money::add($sumTax, $partTax, 2);

                $invNum = $this->sequences->nextFormatted($branchId, $branchCode, 'invoice', 'INV');
                $invId = $this->payments->createInvoice([
                    'invoice_number' => $invNum,
                    'order_id' => $orderId,
                    'branch_id' => $branchId,
                    'user_id' => $userId,
                    'customer_id' => $order['customer_id'],
                    'split_label' => "{$i}/{$parts}",
                    'subtotal' => $partSub,
                    'discount' => $partDisc,
                    'tax_amount' => $partTax,
                    'total' => $partTotal,
                    'paid_amount' => '0.00',
                    'status' => 'issued',
                ]);
                $created[] = $this->payments->findInvoiceById($invId);
            }

            $this->audit->log(
                'orders.split',
                'order',
                $orderId,
                null,
                ['parts' => $parts, 'total' => $total],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return array_values(array_filter($created));
        });
    }

    /**
     * Issue a refund as an append-only negative reversing row referencing the original payment.
     */
    public function refund(int $paymentId, ?string $amount, string $reason, string $ipAddress = '127.0.0.1', string $userAgent = ''): int
    {
        $this->auth->authorize('payments.refund');
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new ValidationException(['reason' => [__('pos.cancel_reason_required')]]);
        }

        return $this->db->transaction(function () use ($paymentId, $amount, $cleanReason, $ipAddress, $userAgent): int {
            $orig = $this->payments->findById($paymentId, true);
            if ($orig === null || $orig['reverses_id'] !== null || $orig['status'] !== 'completed') {
                throw new ValidationException(['payment' => [__('common.not_found')]]);
            }

            $orderId = (int) $orig['order_id'];
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            $origAmt = Money::normalize((string) $orig['amount'], 2);
            $alreadyRefunded = $this->payments->sumRefundedForPayment($paymentId);
            $refundable = Money::sub($origAmt, $alreadyRefunded, 2);

            $refundAmt = ($amount !== null && trim($amount) !== '')
                ? Money::normalize($amount, 2)
                : $refundable;

            if (!Money::isPositive($refundAmt, 2) || Money::cmp($refundAmt, $refundable, 2) > 0) {
                throw new ValidationException(['amount' => [__('pos.refund_exceeds_available')]]);
            }

            $userId = $this->auth->id() ?? 0;
            $refundId = $this->payments->insertPayment([
                'order_id' => $orderId,
                'invoice_id' => $orig['invoice_id'],
                'reverses_id' => $paymentId,
                'client_request_uuid' => null,
                'branch_id' => (int) $orig['branch_id'],
                'user_id' => $userId,
                'payment_method' => $orig['payment_method'],
                'amount' => Money::mul($refundAmt, '-1', 2),
                'status' => 'refunded',
                'reference' => 'REFUND: ' . $cleanReason,
            ]);

            $newNetPaid = $this->payments->sumNetPaidByOrder($orderId);
            $orderTotal = Money::normalize((string) $order['total'], 2);
            $paymentStatus = Money::cmp($newNetPaid, '0.00', 2) <= 0
                ? PaymentStatus::Refunded->value
                : (Money::cmp($newNetPaid, $orderTotal, 2) >= 0 ? PaymentStatus::Paid->value : PaymentStatus::Partial->value);

            $this->orders->updateOrderPaymentState($orderId, $paymentStatus, Money::max('0.00', $newNetPaid, 2));

            $this->audit->log(
                'payments.refunded',
                'payment',
                $refundId,
                ['original_payment_id' => $paymentId, 'original_amount' => $origAmt],
                ['refund_amount' => $refundAmt, 'reason' => $cleanReason, 'order_payment_status' => $paymentStatus],
                $userId,
                (int) $orig['branch_id'],
                $ipAddress,
                $userAgent
            );

            return $refundId;
        });
    }

    /**
     * @param list<array{method: string, amount: string, tendered_amount?: ?string, reference?: ?string}> $lines
     * @return list<array{method: string, amount: string, tendered_amount: ?string, change_amount: ?string, reference: ?string}>
     */
    private function validatePaymentLines(array $lines): array
    {
        $out = [];
        foreach ($lines as $line) {
            $method = trim((string) ($line['method'] ?? ''));
            if (!in_array($method, PaymentMethod::values(), true)) {
                throw new ValidationException(['method' => [__('common.validation_failed')]]);
            }

            $amount = Money::normalize((string) ($line['amount'] ?? '0'), 2);
            if (!Money::isPositive($amount, 2)) {
                throw new ValidationException(['amount' => [__('common.validation_failed')]]);
            }

            $tendered = null;
            $change = null;
            if ($method === PaymentMethod::Cash->value && isset($line['tendered_amount']) && trim((string) $line['tendered_amount']) !== '') {
                $tendered = Money::normalize((string) $line['tendered_amount'], 2);
                if (Money::cmp($tendered, $amount, 2) < 0) {
                    throw new ValidationException(['tendered_amount' => [__('pos.tendered_less_than_amount')]]);
                }
                $change = Money::sub($tendered, $amount, 2);
            }

            $ref = isset($line['reference']) && trim((string) $line['reference']) !== '' ? trim((string) $line['reference']) : null;
            $out[] = [
                'method' => $method,
                'amount' => $amount,
                'tendered_amount' => $tendered,
                'change_amount' => $change,
                'reference' => $ref,
            ];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $order
     */
    private function resolveOrCreateInvoiceForPayment(array $order, ?int $invoiceId, string $batchTotal): int
    {
        $orderId = (int) $order['id'];
        if ($invoiceId !== null) {
            $inv = $this->payments->findInvoiceById($invoiceId, true);
            if ($inv === null || (int) $inv['order_id'] !== $orderId || $inv['status'] === 'voided') {
                throw new ValidationException(['invoice_id' => [__('common.not_found')]]);
            }
            $invRemaining = Money::sub((string) $inv['total'], (string) $inv['paid_amount'], 2);
            if (Money::cmp($batchTotal, $invRemaining, 2) > 0) {
                throw new ValidationException(['amount' => [__('pos.payment_exceeds_remaining', ['remaining' => $invRemaining])]]);
            }
            return $invoiceId;
        }

        $primary = $this->payments->findPrimaryInvoice($orderId);
        if ($primary !== null) {
            return (int) $primary['id'];
        }

        $branchId = (int) $order['branch_id'];
        $branch = $this->branches->findById($branchId);
        $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
        $invNum = $this->sequences->nextFormatted($branchId, $branchCode, 'invoice', 'INV');

        return $this->payments->createInvoice([
            'invoice_number' => $invNum,
            'order_id' => $orderId,
            'branch_id' => $branchId,
            'user_id' => $this->auth->id() ?? (int) $order['user_id'],
            'customer_id' => $order['customer_id'],
            'split_label' => null,
            'subtotal' => $order['subtotal'],
            'discount' => $order['discount'],
            'tax_amount' => $order['tax_amount'],
            'total' => $order['total'],
            'paid_amount' => '0.00',
            'status' => 'issued',
        ]);
    }

    private function derivePaymentStatus(string $netPaid, string $total, bool $hasPayments): string
    {
        if (!$hasPayments || Money::cmp($netPaid, '0.00', 2) <= 0) {
            return PaymentStatus::Unpaid->value;
        }
        if (Money::cmp($netPaid, $total, 2) >= 0) {
            return PaymentStatus::Paid->value;
        }
        return PaymentStatus::Partial->value;
    }

    /**
     * @return array{order_id: int, invoice_id: int, payment_status: string, paid_amount: string, remaining: string}
     */
    private function buildPaySummary(int $orderId, int $invoiceId): array
    {
        $order = $this->orders->findById($orderId);
        $total = $order !== null ? Money::normalize((string) $order['total'], 2) : '0.00';
        $paid = $order !== null ? Money::normalize((string) $order['paid_amount'], 2) : '0.00';

        return [
            'order_id' => $orderId,
            'invoice_id' => $invoiceId,
            'payment_status' => $order !== null ? (string) $order['payment_status'] : PaymentStatus::Unpaid->value,
            'paid_amount' => $paid,
            'remaining' => Money::max('0.00', Money::sub($total, $paid, 2), 2),
        ];
    }
}
