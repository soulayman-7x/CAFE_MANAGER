<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BranchRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SequenceRepository;
use App\Repositories\SettingRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\ValidationException;

final class InvoiceService
{
    public function __construct(
        private readonly Database $db,
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly BranchRepository $branches,
        private readonly SequenceRepository $sequences,
        private readonly SettingRepository $settings,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * Ensure an invoice exists for the order and log original print or permission-checked reprint.
     *
     * @return array{
     *   order: array<string, mixed>,
     *   items: list<array<string, mixed>>,
     *   invoice: array<string, mixed>,
     *   payments: list<array<string, mixed>>,
     *   prints: list<array<string, mixed>>,
     *   print_type: string,
     *   header: string,
     *   footer: string
     * }
     */
    public function prepareReceiptAndLogPrint(
        int $orderId,
        ?int $invoiceId = null,
        ?string $reprintReason = null,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): array {
        $this->auth->authorize('pos.access');

        $result = $this->db->transaction(function () use ($orderId, $invoiceId, $reprintReason, $ipAddress, $userAgent): array {
            $order = $this->orders->findById($orderId, true);
            if ($order === null) {
                throw new ValidationException(['order' => [__('common.not_found')]]);
            }

            $items = $this->orders->itemsWithAddons($orderId);
            if ($items === []) {
                throw new ValidationException(['order' => [__('pos.order_empty')]]);
            }

            if ($invoiceId !== null) {
                $invoice = $this->payments->findInvoiceById($invoiceId, true);
                if ($invoice === null || (int) $invoice['order_id'] !== $orderId) {
                    throw new ValidationException(['invoice' => [__('common.not_found')]]);
                }
            } else {
                $invoice = $this->payments->findPrimaryInvoice($orderId);
                if ($invoice === null) {
                    $allInvoices = $this->payments->invoicesByOrder($orderId);
                    foreach ($allInvoices as $inv) {
                        if ($inv['status'] !== 'voided') {
                            $invoice = $inv;
                            break;
                        }
                    }
                }
                if ($invoice === null) {
                    $branchId = (int) $order['branch_id'];
                    $branch = $this->branches->findById($branchId);
                    $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
                    $invNum = $this->sequences->nextFormatted($branchId, $branchCode, 'invoice', 'INV');
                    $newInvId = $this->payments->createInvoice([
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
                        'paid_amount' => $order['paid_amount'],
                        'status' => $order['payment_status'] === 'paid' ? 'paid' : 'issued',
                    ]);
                    $invoice = $this->payments->findInvoiceById($newInvId);
                }
            }

            $invId = (int) $invoice['id'];
            $priorPrints = $this->payments->countPrints($invId);
            $printType = $priorPrints === 0 ? 'original' : 'reprint';

            if ($printType === 'reprint') {
                $this->auth->authorize('invoices.reprint');
            }

            $userId = $this->auth->id() ?? 0;
            $cleanReason = ($reprintReason !== null && trim($reprintReason) !== '') ? trim($reprintReason) : null;
            $this->payments->recordPrint($invId, $orderId, $userId, $printType, $cleanReason);

            if ($printType === 'reprint') {
                $this->audit->log(
                    'invoices.reprinted',
                    'invoice',
                    $invId,
                    ['prior_prints' => $priorPrints],
                    ['invoice_number' => $invoice['invoice_number'], 'reason' => $cleanReason],
                    $userId,
                    (int) $order['branch_id'],
                    $ipAddress,
                    $userAgent
                );
            }

            return [
                'order' => $order,
                'items' => $items,
                'invoice' => $invoice,
                'payments' => $this->payments->paymentsByOrder($orderId),
                'prints' => $this->payments->printsByOrder($orderId),
                'print_type' => $printType,
                'header' => $this->settings->getValue('receipt_header', $this->settings->getValue('cafe_name', '7X Café Manager')),
                'footer' => $this->settings->getValue('receipt_footer', ''),
            ];
        });

        return $result;
    }
}
