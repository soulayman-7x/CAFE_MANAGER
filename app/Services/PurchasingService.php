<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Helpers\Money;
use App\Repositories\BranchRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\PurchasingRepository;
use App\Repositories\SequenceRepository;
use Core\Auth;
use Core\Database;
use Core\Exceptions\AuthorizationException;
use Core\Exceptions\ValidationException;
use Core\Validator;

final class PurchasingService
{
    public function __construct(
        private readonly Database $db,
        private readonly PurchasingRepository $purchasing,
        private readonly InventoryRepository $inventoryRepo,
        private readonly InventoryService $inventoryService,
        private readonly BranchRepository $branches,
        private readonly SequenceRepository $sequences,
        private readonly NotificationRepository $notifications,
        private readonly AuditService $audit,
        private readonly Auth $auth,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPurchaseOrders(?string $status = null, ?int $supplierId = null): array
    {
        $this->requirePermission('purchasing.view');

        return $this->purchasing->listPurchaseOrders($this->resolveBranchId(), $status, $supplierId);
    }

    /**
     * @return array{
     *   po: array<string, mixed>,
     *   items: array<int, array<string, mixed>>,
     *   receipts: array<int, array<string, mixed>>,
     *   invoices: array<int, array<string, mixed>>,
     *   returns: array<int, array<string, mixed>>
     * }|null
     */
    public function findPurchaseOrderDetail(int $poId): ?array
    {
        $this->requirePermission('purchasing.view');

        $po = $this->purchasing->findPurchaseOrderById($poId);
        if ($po === null) {
            return null;
        }

        return [
            'po' => $po,
            'items' => $this->purchasing->itemsForPurchaseOrder($poId),
            'receipts' => $this->purchasing->receiptsForPurchaseOrder($poId),
            'invoices' => $this->purchasing->invoicesForPurchaseOrder($poId),
            'returns' => $this->purchasing->returnsForPurchaseOrder($poId),
        ];
    }

    /**
     * Create a Purchase Order in draft status (does NOT alter inventory stock).
     *
     * @param array<string, mixed> $input
     * @param array<int, array<string, mixed>> $itemsInput
     */
    public function createPurchaseOrder(
        array $input,
        array $itemsInput,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): int {
        $this->requirePermission('purchasing.create');

        $validator = Validator::make($input, [
            'supplier_id' => ['required', 'integer'],
            'order_date' => ['nullable', 'string', 'max:20'],
            'expected_date' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), 'Invalid purchase order data.');
        }

        $supplierId = (int) $input['supplier_id'];
        $supplier = $this->purchasing->findSupplierById($supplierId);
        if ($supplier === null || (int) $supplier['is_active'] !== 1) {
            throw new ValidationException(['supplier_id' => ['Active supplier not found.']], 'Supplier not found.');
        }

        if ($itemsInput === []) {
            throw new ValidationException(['items' => ['Purchase order must contain at least one line item.']], 'PO items required.');
        }

        $factorMap = $this->inventoryRepo->allConversionFactors();
        $validatedLines = [];
        $subtotal = '0.00';
        $taxTotal = '0.00';

        foreach ($itemsInput as $line) {
            $itemId = (int) ($line['inventory_item_id'] ?? 0);
            $unitId = (int) ($line['unit_id'] ?? 0);
            $invItem = $this->inventoryRepo->findItemById($itemId);
            if ($invItem === null) {
                throw new ValidationException(['items' => ['Inventory item not found.']], 'Invalid inventory item.');
            }
            if ($this->inventoryRepo->findUnitById($unitId) === null) {
                throw new ValidationException(['items' => ['Unit not found.']], 'Invalid unit.');
            }

            // Ensure unit converts cleanly to item base unit
            try {
                \App\Helpers\UnitConverter::convert('1.000', $unitId, (int) $invItem['base_unit_id'], $factorMap);
            } catch (\InvalidArgumentException $e) {
                throw new ValidationException(['items' => [$e->getMessage()]], $e->getMessage());
            }

            $qty = Money::normalize((string) ($line['quantity_ordered'] ?? '0'), 3);
            if (!Money::isPositive($qty, 3)) {
                throw new ValidationException(['items' => ['Ordered quantity must be positive.']], 'Invalid quantity.');
            }

            $unitCost = Money::normalize((string) ($line['unit_cost'] ?? '0'), 4);
            if (Money::isNegative($unitCost, 4)) {
                throw new ValidationException(['items' => ['Unit cost cannot be negative.']], 'Invalid unit cost.');
            }

            $taxRate = Money::normalize((string) ($line['tax_rate'] ?? '0.00'), 2);
            if (Money::isNegative($taxRate, 2)) {
                throw new ValidationException(['items' => ['Tax rate cannot be negative.']], 'Invalid tax rate.');
            }

            $lineSubtotal = Money::mul($qty, $unitCost, 2);
            $lineTax = Money::percent($lineSubtotal, $taxRate, 2);
            $lineTotal = Money::add($lineSubtotal, $lineTax, 2);

            $subtotal = Money::add($subtotal, $lineSubtotal, 2);
            $taxTotal = Money::add($taxTotal, $lineTax, 2);

            $validatedLines[] = [
                'inventory_item_id' => $itemId,
                'unit_id' => $unitId,
                'quantity_ordered' => $qty,
                'unit_cost' => $unitCost,
                'tax_rate' => $taxRate,
                'tax_amount' => $lineTax,
                'line_total' => $lineTotal,
                'notes' => isset($line['notes']) && trim((string) $line['notes']) !== '' ? trim((string) $line['notes']) : null,
            ];
        }

        $grandTotal = Money::add($subtotal, $taxTotal, 2);
        $branchId = $this->resolveBranchId();
        $userId = $this->requireActorId();
        $orderDate = !empty($input['order_date']) ? trim((string) $input['order_date']) : gmdate('Y-m-d');
        $expectedDate = !empty($input['expected_date']) ? trim((string) $input['expected_date']) : null;
        $notes = isset($input['notes']) && trim((string) $input['notes']) !== '' ? trim((string) $input['notes']) : null;

        return $this->db->transaction(function () use (
            $branchId,
            $supplierId,
            $userId,
            $orderDate,
            $expectedDate,
            $subtotal,
            $taxTotal,
            $grandTotal,
            $notes,
            $validatedLines,
            $ipAddress,
            $userAgent
        ): int {
            $branch = $this->branches->findById($branchId);
            $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
            $orderNumber = $this->sequences->nextFormatted($branchId, $branchCode, 'purchase_order', 'PO');

            $poId = $this->purchasing->createPurchaseOrder([
                'order_number' => $orderNumber,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'user_id' => $userId,
                'status' => PurchaseOrderStatus::Draft->value,
                'order_date' => $orderDate,
                'expected_date' => $expectedDate,
                'subtotal' => $subtotal,
                'tax_amount' => $taxTotal,
                'total' => $grandTotal,
                'notes' => $notes,
            ]);

            foreach ($validatedLines as $line) {
                $line['purchase_order_id'] = $poId;
                $this->purchasing->insertPurchaseOrderItem($line);
            }

            $this->audit->log(
                'purchasing.po_created',
                'purchase_order',
                $poId,
                null,
                ['order_number' => $orderNumber, 'supplier_id' => $supplierId, 'total' => $grandTotal],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return $poId;
        });
    }

    /**
     * Send a draft PO to the supplier (draft -> sent). Does NOT modify stock.
     */
    public function sendPurchaseOrder(int $poId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('purchasing.create');
        $userId = $this->requireActorId();

        $this->db->transaction(function () use ($poId, $userId, $ipAddress, $userAgent): void {
            $po = $this->purchasing->findPurchaseOrderById($poId, true);
            if ($po === null) {
                throw new ValidationException(['po' => ['Purchase order not found.']], 'PO not found.');
            }
            if ((string) $po['status'] !== PurchaseOrderStatus::Draft->value) {
                throw new ValidationException(['po' => ['Only draft purchase orders can be sent.']], 'Invalid PO transition.');
            }

            $this->purchasing->updatePurchaseOrderStatus($poId, PurchaseOrderStatus::Sent->value, gmdate('Y-m-d H:i:s'));

            $this->audit->log(
                'purchasing.po_sent',
                'purchase_order',
                $poId,
                ['status' => PurchaseOrderStatus::Draft->value],
                ['status' => PurchaseOrderStatus::Sent->value],
                $userId,
                (int) $po['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function closePurchaseOrder(int $poId, string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('purchasing.create');
        $userId = $this->requireActorId();

        $this->db->transaction(function () use ($poId, $userId, $ipAddress, $userAgent): void {
            $po = $this->purchasing->findPurchaseOrderById($poId, true);
            if ($po === null) {
                throw new ValidationException(['po' => ['Purchase order not found.']], 'PO not found.');
            }
            if (!in_array((string) $po['status'], [PurchaseOrderStatus::Received->value, PurchaseOrderStatus::PartiallyReceived->value], true)) {
                throw new ValidationException(['po' => ['Only received or partially received POs can be closed.']], 'Invalid PO transition.');
            }

            $this->purchasing->updatePurchaseOrderStatus($poId, PurchaseOrderStatus::Closed->value, null, gmdate('Y-m-d H:i:s'));

            $this->audit->log(
                'purchasing.po_closed',
                'purchase_order',
                $poId,
                ['status' => $po['status']],
                ['status' => PurchaseOrderStatus::Closed->value],
                $userId,
                (int) $po['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    public function cancelPurchaseOrder(int $poId, string $reason = 'Cancelled', string $ipAddress = '127.0.0.1', string $userAgent = ''): void
    {
        $this->requirePermission('purchasing.create');
        $userId = $this->requireActorId();

        $this->db->transaction(function () use ($poId, $reason, $userId, $ipAddress, $userAgent): void {
            $po = $this->purchasing->findPurchaseOrderById($poId, true);
            if ($po === null) {
                throw new ValidationException(['po' => ['Purchase order not found.']], 'PO not found.');
            }
            if (!in_array((string) $po['status'], [PurchaseOrderStatus::Draft->value, PurchaseOrderStatus::Sent->value], true)) {
                throw new ValidationException(['po' => ['Cannot cancel a PO that already has goods receipts.']], 'Invalid PO transition.');
            }

            $this->purchasing->updatePurchaseOrderStatus($poId, PurchaseOrderStatus::Cancelled->value, null, null, gmdate('Y-m-d H:i:s'));

            $this->audit->log(
                'purchasing.po_cancelled',
                'purchase_order',
                $poId,
                ['status' => $po['status']],
                ['status' => PurchaseOrderStatus::Cancelled->value, 'reason' => $reason],
                $userId,
                (int) $po['branch_id'],
                $ipAddress,
                $userAgent
            );
        });
    }

    /**
     * Receive goods against a PO (supports partial receipts), atomically posting stock movements via InventoryService
     * and optionally creating the linked supplier invoice.
     *
     * @param array<int, array{po_item_id: int, quantity_received: string, unit_cost?: ?string, batch_code?: ?string, expiry_date?: ?string}> $lines
     * @param array<string, mixed> $options Optional: location_id, notes, create_invoice (bool), due_date, supplier_reference
     * @return array{receipt_id: int, invoice_id: int|null, po_status: string}
     */
    public function receive(
        int $poId,
        array $lines,
        array $options = [],
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): array {
        $this->requirePermission('purchasing.receive');
        $userId = $this->requireActorId();

        if ($lines === []) {
            throw new ValidationException(['lines' => ['Select at least one line quantity to receive.']], 'Receipt lines required.');
        }

        return $this->db->transaction(function () use ($poId, $lines, $options, $userId, $ipAddress, $userAgent): array {
            $po = $this->purchasing->findPurchaseOrderById($poId, true);
            if ($po === null) {
                throw new ValidationException(['po' => ['Purchase order not found.']], 'PO not found.');
            }

            $status = PurchaseOrderStatus::tryFrom((string) $po['status']);
            if ($status === null || !$status->canReceive()) {
                throw new ValidationException(['po' => ['Purchase order must be sent or partially received to record receipts.']], 'Invalid PO state for receiving.');
            }

            $branchId = (int) $po['branch_id'];
            $locationId = !empty($options['location_id']) ? (int) $options['location_id'] : null;
            if ($locationId !== null) {
                $loc = $this->inventoryRepo->findLocationById($locationId);
                if ($loc === null || (int) $loc['branch_id'] !== $branchId) {
                    throw new ValidationException(['location_id' => ['Invalid location for branch.']], 'Invalid stock location.');
                }
            } else {
                $defaultLoc = $this->inventoryRepo->defaultLocationForBranch($branchId);
                if ($defaultLoc === null) {
                    throw new ValidationException(['location_id' => ['No default stock location found.']], 'No stock location.');
                }
                $locationId = (int) $defaultLoc['id'];
            }

            $poItems = [];
            foreach ($this->purchasing->itemsForPurchaseOrder($poId, true) as $row) {
                $poItems[(int) $row['id']] = $row;
            }

            $branch = $this->branches->findById($branchId);
            $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
            $receiptNumber = $this->sequences->nextFormatted($branchId, $branchCode, 'goods_receipt', 'GR');

            $receiptId = $this->purchasing->createGoodsReceipt([
                'receipt_number' => $receiptNumber,
                'purchase_order_id' => $poId,
                'supplier_id' => (int) $po['supplier_id'],
                'branch_id' => $branchId,
                'location_id' => $locationId,
                'user_id' => $userId,
                'notes' => isset($options['notes']) && trim((string) $options['notes']) !== '' ? trim((string) $options['notes']) : null,
            ]);

            $receiptSubtotal = '0.00';
            $receiptTax = '0.00';
            $receivedLinesCount = 0;

            foreach ($lines as $line) {
                $poiId = (int) ($line['po_item_id'] ?? 0);
                if (!isset($poItems[$poiId])) {
                    throw new ValidationException(['lines' => ['PO item not found.']], 'Invalid PO item.');
                }
                $poItem = $poItems[$poiId];

                $qtyRaw = trim((string) ($line['quantity_received'] ?? '0'));
                if ($qtyRaw === '' || Money::cmp($qtyRaw, '0.000', 3) === 0) {
                    continue;
                }

                $qtyReceived = Money::normalize($qtyRaw, 3);
                if (!Money::isPositive($qtyReceived, 3)) {
                    throw new ValidationException(['quantity_received' => ['Received quantity must be positive.']], 'Invalid received quantity.');
                }

                $ordered = Money::normalize((string) $poItem['quantity_ordered'], 3);
                $alreadyRec = Money::normalize((string) $poItem['quantity_received'], 3);
                $remaining = Money::sub($ordered, $alreadyRec, 3);

                if (Money::cmp($qtyReceived, $remaining, 3) > 0) {
                    throw new ValidationException(
                        ['quantity_received' => ['Cannot receive more than remaining ordered quantity (' . $remaining . ').']],
                        'Over-receipt blocked.'
                    );
                }

                $unitCost = isset($line['unit_cost']) && trim((string) $line['unit_cost']) !== ''
                    ? Money::normalize((string) $line['unit_cost'], 4)
                    : Money::normalize((string) $poItem['unit_cost'], 4);
                if (Money::isNegative($unitCost, 4)) {
                    throw new ValidationException(['unit_cost' => ['Unit cost cannot be negative.']], 'Invalid unit cost.');
                }

                $griId = $this->purchasing->insertGoodsReceiptItem([
                    'goods_receipt_id' => $receiptId,
                    'purchase_order_item_id' => $poiId,
                    'inventory_item_id' => (int) $poItem['inventory_item_id'],
                    'unit_id' => (int) $poItem['unit_id'],
                    'quantity_received' => $qtyReceived,
                    'base_quantity' => '0.000',
                    'unit_cost' => $unitCost,
                    'batch_code' => $line['batch_code'] ?? null,
                    'expiry_date' => $line['expiry_date'] ?? null,
                ]);

                $invResult = $this->inventoryService->receiveFromPurchase(
                    (int) $poItem['inventory_item_id'],
                    $locationId,
                    $qtyReceived,
                    (int) $poItem['unit_id'],
                    $unitCost,
                    $griId,
                    $userId,
                    [
                        'reason' => 'PO ' . $po['order_number'] . ' / ' . $receiptNumber,
                        'batch_code' => $line['batch_code'] ?? null,
                        'expiry_date' => $line['expiry_date'] ?? null,
                        'ip_address' => $ipAddress,
                        'user_agent' => $userAgent,
                    ]
                );

                $this->purchasing->linkGoodsReceiptItemMovement($griId, $invResult['base_quantity'], $invResult['movement_id']);

                $newRec = Money::add($alreadyRec, $qtyReceived, 3);
                $this->purchasing->updatePurchaseOrderItemReceived($poiId, $newRec);
                $poItems[$poiId]['quantity_received'] = $newRec;

                $lineSub = Money::mul($qtyReceived, $unitCost, 2);
                $lineTax = Money::percent($lineSub, (string) $poItem['tax_rate'], 2);
                $receiptSubtotal = Money::add($receiptSubtotal, $lineSub, 2);
                $receiptTax = Money::add($receiptTax, $lineTax, 2);
                $receivedLinesCount++;
            }

            if ($receivedLinesCount === 0) {
                throw new ValidationException(['lines' => ['At least one line must have positive received quantity.']], 'No quantities received.');
            }

            // Recompute PO status across all PO lines
            $allReceived = true;
            foreach ($poItems as $pi) {
                if (Money::cmp((string) $pi['quantity_received'], (string) $pi['quantity_ordered'], 3) < 0) {
                    $allReceived = false;
                    break;
                }
            }
            $nextStatus = $allReceived ? PurchaseOrderStatus::Received->value : PurchaseOrderStatus::PartiallyReceived->value;
            $this->purchasing->updatePurchaseOrderStatus($poId, $nextStatus);

            $invoiceId = null;
            $createInvoice = !array_key_exists('create_invoice', $options) || !empty($options['create_invoice']);
            if ($createInvoice) {
                $invoiceTotal = Money::add($receiptSubtotal, $receiptTax, 2);
                $invNumber = $this->sequences->nextFormatted($branchId, $branchCode, 'supplier_invoice', 'SINV');
                $dueDate = !empty($options['due_date']) ? trim((string) $options['due_date']) : null;

                $invoiceId = $this->purchasing->createSupplierInvoice([
                    'invoice_number' => $invNumber,
                    'supplier_reference' => $options['supplier_reference'] ?? null,
                    'branch_id' => $branchId,
                    'supplier_id' => (int) $po['supplier_id'],
                    'purchase_order_id' => $poId,
                    'goods_receipt_id' => $receiptId,
                    'user_id' => $userId,
                    'status' => SupplierInvoiceStatus::Unpaid->value,
                    'invoice_date' => gmdate('Y-m-d'),
                    'due_date' => $dueDate,
                    'subtotal' => $receiptSubtotal,
                    'tax_amount' => $receiptTax,
                    'total' => $invoiceTotal,
                    'notes' => 'Auto-created from ' . $receiptNumber,
                ]);
            }

            $this->audit->log(
                'purchasing.goods_received',
                'goods_receipt',
                $receiptId,
                ['po_status' => $po['status']],
                ['po_status' => $nextStatus, 'receipt_number' => $receiptNumber, 'invoice_id' => $invoiceId],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return [
                'receipt_id' => $receiptId,
                'invoice_id' => $invoiceId,
                'po_status' => $nextStatus,
            ];
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listSupplierInvoices(?int $supplierId = null, ?string $status = null): array
    {
        $this->requirePermission('purchasing.view');

        return $this->purchasing->listSupplierInvoices($this->resolveBranchId(), $supplierId, $status);
    }

    /**
     * @return array{invoice: array<string, mixed>, payments: array<int, array<string, mixed>>}|null
     */
    public function findInvoiceDetail(int $invoiceId): ?array
    {
        $this->requirePermission('purchasing.view');
        $inv = $this->purchasing->findSupplierInvoiceById($invoiceId);
        if ($inv === null) {
            return null;
        }

        return [
            'invoice' => $inv,
            'payments' => $this->purchasing->paymentsForInvoice($invoiceId),
        ];
    }

    /**
     * Create a manual supplier invoice (for unlinked or custom billing).
     *
     * @param array<string, mixed> $input
     */
    public function createSupplierInvoice(array $input, string $ipAddress = '127.0.0.1', string $userAgent = ''): int
    {
        $this->requirePermission('purchasing.create');

        $validator = Validator::make($input, [
            'supplier_id' => ['required', 'integer'],
            'purchase_order_id' => ['nullable', 'integer'],
            'supplier_reference' => ['nullable', 'string', 'max:80'],
            'invoice_date' => ['nullable', 'string', 'max:20'],
            'due_date' => ['nullable', 'string', 'max:20'],
            'subtotal' => ['required', 'string', 'max:20'],
            'tax_amount' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), 'Invalid supplier invoice data.');
        }

        $supplierId = (int) $input['supplier_id'];
        if ($this->purchasing->findSupplierById($supplierId) === null) {
            throw new ValidationException(['supplier_id' => ['Supplier not found.']], 'Supplier not found.');
        }

        $subtotal = Money::normalize((string) $input['subtotal'], 2);
        $taxAmount = Money::normalize((string) ($input['tax_amount'] ?? '0.00'), 2);
        if (!Money::isPositive($subtotal, 2) || Money::isNegative($taxAmount, 2)) {
            throw new ValidationException(['subtotal' => ['Subtotal must be positive and tax non-negative.']], 'Invalid invoice totals.');
        }

        $total = Money::add($subtotal, $taxAmount, 2);
        $branchId = $this->resolveBranchId();
        $userId = $this->requireActorId();

        return $this->db->transaction(function () use ($input, $supplierId, $subtotal, $taxAmount, $total, $branchId, $userId, $ipAddress, $userAgent): int {
            $branch = $this->branches->findById($branchId);
            $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
            $invNumber = $this->sequences->nextFormatted($branchId, $branchCode, 'supplier_invoice', 'SINV');

            $invId = $this->purchasing->createSupplierInvoice([
                'invoice_number' => $invNumber,
                'supplier_reference' => $input['supplier_reference'] ?? null,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'purchase_order_id' => !empty($input['purchase_order_id']) ? (int) $input['purchase_order_id'] : null,
                'goods_receipt_id' => null,
                'user_id' => $userId,
                'status' => SupplierInvoiceStatus::Unpaid->value,
                'invoice_date' => !empty($input['invoice_date']) ? trim((string) $input['invoice_date']) : gmdate('Y-m-d'),
                'due_date' => !empty($input['due_date']) ? trim((string) $input['due_date']) : null,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'notes' => $input['notes'] ?? null,
            ]);

            $this->audit->log(
                'purchasing.invoice_created',
                'supplier_invoice',
                $invId,
                null,
                ['invoice_number' => $invNumber, 'total' => $total],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return $invId;
        });
    }

    /**
     * Record a payment against a supplier invoice (validates amount <= remaining balance; supports idempotency UUID).
     *
     * @return array{payment_id: int, invoice_status: string, remaining: string}
     */
    public function payInvoice(
        int $invoiceId,
        string $amount,
        string $method,
        ?string $reference = null,
        ?string $notes = null,
        ?string $clientRequestUuid = null,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): array {
        $this->requirePermission('purchasing.pay');
        $userId = $this->requireActorId();

        $payMethod = SupplierPaymentMethod::tryFrom($method);
        if ($payMethod === null) {
            throw new ValidationException(['payment_method' => ['Invalid payment method.']], 'Invalid payment method.');
        }

        $payAmount = Money::normalize($amount, 2);
        if (!Money::isPositive($payAmount, 2)) {
            throw new ValidationException(['amount' => ['Payment amount must be greater than zero.']], 'Invalid payment amount.');
        }

        $uuid = ($clientRequestUuid !== null && trim($clientRequestUuid) !== '') ? trim($clientRequestUuid) : null;
        if ($uuid !== null) {
            $existingPay = $this->purchasing->findPaymentByUuid($uuid);
            if ($existingPay !== null) {
                $inv = $this->purchasing->findSupplierInvoiceById((int) $existingPay['supplier_invoice_id']);
                $rem = $inv !== null ? Money::sub(Money::sub((string) $inv['total'], (string) $inv['paid_amount'], 2), (string) $inv['credited_amount'], 2) : '0.00';
                return [
                    'payment_id' => (int) $existingPay['id'],
                    'invoice_status' => $inv['status'] ?? 'paid',
                    'remaining' => $rem,
                ];
            }
        }

        return $this->db->transaction(function () use ($invoiceId, $payAmount, $payMethod, $reference, $notes, $uuid, $userId, $ipAddress, $userAgent): array {
            $invoice = $this->purchasing->findSupplierInvoiceById($invoiceId, true);
            if ($invoice === null) {
                throw new ValidationException(['invoice' => ['Supplier invoice not found.']], 'Invoice not found.');
            }
            if ((string) $invoice['status'] === SupplierInvoiceStatus::Voided->value) {
                throw new ValidationException(['invoice' => ['Cannot pay a voided invoice.']], 'Voided invoice.');
            }

            $total = Money::normalize((string) $invoice['total'], 2);
            $paid = Money::normalize((string) $invoice['paid_amount'], 2);
            $credited = Money::normalize((string) $invoice['credited_amount'], 2);
            $remaining = Money::sub(Money::sub($total, $paid, 2), $credited, 2);

            if (Money::cmp($payAmount, $remaining, 2) > 0) {
                throw new ValidationException(
                    ['amount' => ['Payment exceeds remaining invoice balance (' . $remaining . ' DH).']],
                    'Payment exceeds remaining balance.'
                );
            }

            $branchId = (int) $invoice['branch_id'];
            $branch = $this->branches->findById($branchId);
            $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
            $payNumber = $this->sequences->nextFormatted($branchId, $branchCode, 'supplier_payment', 'SPAY');

            $paymentId = $this->purchasing->createSupplierPayment([
                'payment_number' => $payNumber,
                'client_request_uuid' => $uuid,
                'branch_id' => $branchId,
                'supplier_id' => (int) $invoice['supplier_id'],
                'supplier_invoice_id' => $invoiceId,
                'reverses_id' => null,
                'user_id' => $userId,
                'payment_method' => $payMethod->value,
                'amount' => $payAmount,
                'status' => 'completed',
                'reference' => $reference,
                'notes' => $notes,
            ]);

            $newPaid = Money::add($paid, $payAmount, 2);
            $newRemaining = Money::sub($remaining, $payAmount, 2);
            $nextStatus = Money::cmp($newRemaining, '0.00', 2) <= 0
                ? SupplierInvoiceStatus::Paid->value
                : SupplierInvoiceStatus::Partial->value;

            $this->purchasing->updateSupplierInvoiceAmounts($invoiceId, $newPaid, $credited, $nextStatus);

            $this->audit->log(
                'purchasing.payment_recorded',
                'supplier_payment',
                $paymentId,
                ['paid_amount' => $paid, 'invoice_status' => $invoice['status']],
                ['paid_amount' => $newPaid, 'invoice_status' => $nextStatus, 'amount' => $payAmount, 'method' => $payMethod->value],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return [
                'payment_id' => $paymentId,
                'invoice_status' => $nextStatus,
                'remaining' => Money::max($newRemaining, '0.00', 2),
            ];
        });
    }

    /**
     * Return purchased goods to supplier: deducts stock via InventoryService::returnToSupplier
     * and credits the supplier invoice (if supplied) without deleting ledger/invoice records.
     *
     * @param array<int, array{inventory_item_id: int, unit_id: int, quantity: string, unit_cost: string}> $lines
     */
    public function createReturn(
        int $supplierId,
        ?int $poId,
        ?int $invoiceId,
        ?int $locationId,
        array $lines,
        string $reason,
        string $ipAddress = '127.0.0.1',
        string $userAgent = '',
    ): int {
        $this->requirePermission('purchasing.receive');
        $userId = $this->requireActorId();

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new ValidationException(['reason' => ['Return reason is required.']], 'Reason required.');
        }
        if ($lines === []) {
            throw new ValidationException(['lines' => ['Return must contain at least one item.']], 'Return items required.');
        }

        return $this->db->transaction(function () use ($supplierId, $poId, $invoiceId, $locationId, $lines, $cleanReason, $userId, $ipAddress, $userAgent): int {
            $supplier = $this->purchasing->findSupplierById($supplierId);
            if ($supplier === null) {
                throw new ValidationException(['supplier_id' => ['Supplier not found.']], 'Supplier not found.');
            }

            $branchId = (int) $supplier['branch_id'];
            if ($locationId !== null && $locationId > 0) {
                $loc = $this->inventoryRepo->findLocationById($locationId);
                if ($loc === null || (int) $loc['branch_id'] !== $branchId) {
                    throw new ValidationException(['location_id' => ['Invalid stock location.']], 'Invalid stock location.');
                }
            } else {
                $loc = $this->inventoryRepo->defaultLocationForBranch($branchId);
                if ($loc === null) {
                    throw new ValidationException(['location_id' => ['No default stock location found.']], 'No stock location.');
                }
                $locationId = (int) $loc['id'];
            }

            $branch = $this->branches->findById($branchId);
            $branchCode = $branch !== null ? (string) $branch['code'] : 'MAIN';
            $retNumber = $this->sequences->nextFormatted($branchId, $branchCode, 'purchase_return', 'PRET');

            $returnTotal = '0.00';
            $prepared = [];

            foreach ($lines as $line) {
                $itemId = (int) ($line['inventory_item_id'] ?? 0);
                $unitId = (int) ($line['unit_id'] ?? 0);
                $qty = Money::normalize((string) ($line['quantity'] ?? '0'), 3);
                $unitCost = Money::normalize((string) ($line['unit_cost'] ?? '0'), 4);

                if (!Money::isPositive($qty, 3) || Money::isNegative($unitCost, 4)) {
                    throw new ValidationException(['lines' => ['Return quantity must be positive and unit cost non-negative.']], 'Invalid return line.');
                }

                $lineTotal = Money::mul($qty, $unitCost, 2);
                $returnTotal = Money::add($returnTotal, $lineTotal, 2);

                $prepared[] = [
                    'inventory_item_id' => $itemId,
                    'unit_id' => $unitId,
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                ];
            }

            $returnId = $this->purchasing->createPurchaseReturn([
                'return_number' => $retNumber,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'purchase_order_id' => $poId,
                'supplier_invoice_id' => $invoiceId,
                'location_id' => $locationId,
                'user_id' => $userId,
                'return_date' => gmdate('Y-m-d'),
                'total_amount' => $returnTotal,
                'reason' => $cleanReason,
            ]);

            foreach ($prepared as $line) {
                $invOut = $this->inventoryService->returnToSupplier(
                    $line['inventory_item_id'],
                    $locationId,
                    $line['quantity'],
                    $line['unit_id'],
                    $returnId,
                    $userId,
                    'Purchase return ' . $retNumber . ': ' . $cleanReason,
                    ['ip_address' => $ipAddress, 'user_agent' => $userAgent]
                );

                $this->purchasing->insertPurchaseReturnItem([
                    'purchase_return_id' => $returnId,
                    'inventory_item_id' => $line['inventory_item_id'],
                    'unit_id' => $line['unit_id'],
                    'quantity' => $line['quantity'],
                    'base_quantity' => $invOut['base_quantity'],
                    'unit_cost' => $line['unit_cost'],
                    'line_total' => $line['line_total'],
                    'stock_movement_id' => $invOut['movement_ids'][0] ?? null,
                ]);
            }

            if ($invoiceId !== null && $invoiceId > 0) {
                $inv = $this->purchasing->findSupplierInvoiceById($invoiceId, true);
                if ($inv !== null && (int) $inv['supplier_id'] === $supplierId) {
                    $newCredited = Money::add((string) $inv['credited_amount'], $returnTotal, 2);
                    $remaining = Money::sub(Money::sub((string) $inv['total'], (string) $inv['paid_amount'], 2), $newCredited, 2);
                    $nextStatus = Money::cmp($remaining, '0.00', 2) <= 0
                        ? SupplierInvoiceStatus::Paid->value
                        : (Money::isPositive((string) $inv['paid_amount'], 2) ? SupplierInvoiceStatus::Partial->value : SupplierInvoiceStatus::Unpaid->value);
                    $this->purchasing->updateSupplierInvoiceAmounts($invoiceId, (string) $inv['paid_amount'], $newCredited, $nextStatus);
                }
            }

            $this->audit->log(
                'purchasing.return_created',
                'purchase_return',
                $returnId,
                null,
                ['return_number' => $retNumber, 'supplier_id' => $supplierId, 'total_amount' => $returnTotal, 'invoice_id' => $invoiceId],
                $userId,
                $branchId,
                $ipAddress,
                $userAgent
            );

            return $returnId;
        });
    }

    /**
     * Check due/overdue unpaid supplier invoices within $withinDays and generate notifications.
     *
     * @return array<int, array<string, mixed>>
     */
    public function dueInvoiceAlertsAndNotify(int $withinDays = 3, bool $emitNotifications = false): array
    {
        $branchId = $this->resolveBranchId();
        $cutoff = gmdate('Y-m-d', strtotime('+' . max(0, $withinDays) . ' days'));
        $dueList = $this->purchasing->dueOrOverdueInvoices($branchId, $cutoff);

        if ($emitNotifications) {
            foreach ($dueList as $inv) {
                $this->notifications->create(
                    $branchId,
                    null,
                    'Supplier invoice due: ' . $inv['invoice_number'],
                    $inv['supplier_name'] . ' due ' . $inv['due_date'] . ' (' . $inv['remaining_amount'] . ' DH)',
                    'warning',
                    'supplier_invoice',
                    (int) $inv['id']
                );
            }
        }

        return $dueList;
    }

    private function resolveBranchId(): int
    {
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
