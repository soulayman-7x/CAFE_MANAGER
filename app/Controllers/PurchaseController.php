<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\InventoryService;
use App\Services\PurchasingService;
use App\Services\SupplierService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class PurchaseController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly PurchasingService $purchasing,
        private readonly SupplierService $suppliers,
        private readonly InventoryService $inventory,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $status = is_string($request->query('status')) && $request->query('status') !== ''
            ? $request->query('status')
            : null;
        $supplierId = $request->query('supplier_id') ? (int) $request->query('supplier_id') : null;

        return $this->view('purchases/index', [
            'title' => __('purchasing.purchase_orders_title'),
            'orders' => $this->purchasing->listPurchaseOrders($status, $supplierId),
            'suppliers' => $this->suppliers->listSuppliers(null, false),
            'dueAlerts' => $this->purchasing->dueInvoiceAlertsAndNotify(3, false),
            'filters' => [
                'status' => $status ?? '',
                'supplier_id' => $supplierId ?? 0,
            ],
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('purchasing.create');

        return $this->view('purchases/create', [
            'title' => __('purchasing.new_po'),
            'suppliers' => $this->suppliers->listSuppliers(null, true),
            'items' => $this->inventory->listItems(),
            'units' => $this->inventory->listUnits(),
            'scripts' => ['js/purchasing.js'],
        ]);
    }

    public function store(Request $request): Response
    {
        $itemIds = $request->input('line_item_id', []);
        $unitIds = $request->input('line_unit_id', []);
        $qtys = $request->input('line_quantity', []);
        $costs = $request->input('line_unit_cost', []);
        $taxes = $request->input('line_tax_rate', []);

        $lines = [];
        if (is_array($itemIds)) {
            foreach ($itemIds as $idx => $itemId) {
                $iid = (int) $itemId;
                $uid = (int) ($unitIds[$idx] ?? 0);
                $qty = trim((string) ($qtys[$idx] ?? ''));
                $cost = trim((string) ($costs[$idx] ?? ''));
                if ($iid <= 0 || $uid <= 0 || $qty === '') {
                    continue;
                }
                $lines[] = [
                    'inventory_item_id' => $iid,
                    'unit_id' => $uid,
                    'quantity_ordered' => $qty,
                    'unit_cost' => $cost !== '' ? $cost : '0.0000',
                    'tax_rate' => trim((string) ($taxes[$idx] ?? '0.00')) ?: '0.00',
                ];
            }
        }

        $poId = $this->purchasing->createPurchaseOrder($request->input(), $lines, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('purchasing.po_created'));

        return $this->redirect(app_url('/purchases/' . $poId));
    }

    public function show(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $detail = $this->purchasing->findPurchaseOrderDetail($id);
        if ($detail === null) {
            return $this->redirect(app_url('/purchases'));
        }

        return $this->view('purchases/show', [
            'title' => (string) $detail['po']['order_number'],
            'po' => $detail['po'],
            'items' => $detail['items'],
            'receipts' => $detail['receipts'],
            'invoices' => $detail['invoices'],
            'returns' => $detail['returns'],
            'locations' => $this->inventory->listLocations(),
            'units' => $this->inventory->listUnits(),
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function send(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->purchasing->sendPurchaseOrder($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('purchasing.po_sent'));

        return $this->redirect(app_url('/purchases/' . $id));
    }

    public function close(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->purchasing->closePurchaseOrder($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('purchasing.po_closed'));

        return $this->redirect(app_url('/purchases/' . $id));
    }

    public function cancel(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $reason = trim((string) $request->input('reason', 'Cancelled'));
        $this->purchasing->cancelPurchaseOrder($id, $reason !== '' ? $reason : 'Cancelled', $request->ip(), $request->userAgent());
        $this->session->flash('success', __('purchasing.po_cancelled'));

        return $this->redirect(app_url('/purchases/' . $id));
    }

    public function receive(Request $request): Response
    {
        $poId = (int) $request->routeParam('id', 0);
        $qtys = $request->input('receive_qty', []);
        $costs = $request->input('receive_cost', []);
        $batches = $request->input('receive_batch', []);
        $expiries = $request->input('receive_expiry', []);

        $lines = [];
        if (is_array($qtys)) {
            foreach ($qtys as $poiId => $qty) {
                $lines[] = [
                    'po_item_id' => (int) $poiId,
                    'quantity_received' => trim((string) $qty),
                    'unit_cost' => isset($costs[$poiId]) ? trim((string) $costs[$poiId]) : null,
                    'batch_code' => isset($batches[$poiId]) && trim((string) $batches[$poiId]) !== '' ? trim((string) $batches[$poiId]) : null,
                    'expiry_date' => isset($expiries[$poiId]) && trim((string) $expiries[$poiId]) !== '' ? trim((string) $expiries[$poiId]) : null,
                ];
            }
        }

        $this->purchasing->receive($poId, $lines, [
            'location_id' => $request->input('location_id') ? (int) $request->input('location_id') : null,
            'notes' => $request->input('notes'),
            'due_date' => $request->input('due_date'),
            'supplier_reference' => $request->input('supplier_reference'),
            'create_invoice' => $request->input('create_invoice') !== null,
        ], $request->ip(), $request->userAgent());

        $this->session->flash('success', __('purchasing.goods_received'));
        return $this->redirect(app_url('/purchases/' . $poId));
    }

    public function storeReturn(Request $request): Response
    {
        $poId = (int) $request->routeParam('id', 0);
        $detail = $this->purchasing->findPurchaseOrderDetail($poId);
        if ($detail === null) {
            return $this->redirect(app_url('/purchases'));
        }

        $invItemId = (int) $request->input('inventory_item_id', 0);
        $unitId = (int) $request->input('unit_id', 0);
        $qty = trim((string) $request->input('quantity', '0'));
        $unitCost = trim((string) $request->input('unit_cost', '0.0000'));
        $invoiceId = $request->input('supplier_invoice_id') ? (int) $request->input('supplier_invoice_id') : null;
        $locationId = $request->input('location_id') ? (int) $request->input('location_id') : null;
        $reason = (string) $request->input('reason', '');

        $this->purchasing->createReturn(
            (int) $detail['po']['supplier_id'],
            $poId,
            $invoiceId,
            $locationId,
            [[
                'inventory_item_id' => $invItemId,
                'unit_id' => $unitId,
                'quantity' => $qty,
                'unit_cost' => $unitCost,
            ]],
            $reason,
            $request->ip(),
            $request->userAgent()
        );

        $this->session->flash('success', __('purchasing.return_recorded'));
        return $this->redirect(app_url('/purchases/' . $poId));
    }

    public function invoices(Request $request): Response
    {
        $supplierId = $request->query('supplier_id') ? (int) $request->query('supplier_id') : null;
        $status = is_string($request->query('status')) && $request->query('status') !== ''
            ? $request->query('status')
            : null;

        return $this->view('purchases/invoices', [
            'title' => __('purchasing.invoices_title'),
            'invoices' => $this->purchasing->listSupplierInvoices($supplierId, $status),
            'suppliers' => $this->suppliers->listSuppliers(null, false),
            'dueAlerts' => $this->purchasing->dueInvoiceAlertsAndNotify(3, false),
            'filters' => [
                'supplier_id' => $supplierId ?? 0,
                'status' => $status ?? '',
            ],
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function showInvoice(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $detail = $this->purchasing->findInvoiceDetail($id);
        if ($detail === null) {
            return $this->redirect(app_url('/purchases/invoices'));
        }

        return $this->view('purchases/invoice_show', [
            'title' => (string) $detail['invoice']['invoice_number'],
            'invoice' => $detail['invoice'],
            'payments' => $detail['payments'],
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function storeInvoice(Request $request): Response
    {
        $invId = $this->purchasing->createSupplierInvoice($request->input(), $request->ip(), $request->userAgent());
        $this->session->flash('success', __('purchasing.invoice_created'));

        return $this->redirect(app_url('/purchases/invoices/' . $invId));
    }

    public function payInvoice(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'amount' => ['required', 'string', 'max:20'],
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer,check,card,other'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $this->purchasing->payInvoice(
            $id,
            (string) $data['amount'],
            (string) $data['payment_method'],
            $data['reference'] ?? null,
            $data['notes'] ?? null,
            $request->input('client_request_uuid'),
            $request->ip(),
            $request->userAgent()
        );

        $this->session->flash('success', __('purchasing.payment_recorded'));
        return $this->redirect(app_url('/purchases/invoices/' . $id));
    }
}
