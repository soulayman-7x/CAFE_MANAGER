<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CategoryRepository;
use App\Repositories\MenuRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\TableRepository;
use App\Services\OrderService;
use App\Services\PaymentService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class POSController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly CategoryRepository $categories,
        private readonly MenuRepository $menu,
        private readonly TableRepository $tables,
        private readonly OrderRepository $orderRepo,
        private readonly PaymentRepository $paymentRepo,
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $branchId = $this->auth->branchId() ?? 1;
        $categories = $this->categories->allActive();
        $products = $this->menu->listProducts(['active_only' => true]);
        $tables = $this->tables->tablesByBranch($branchId);
        $openOrders = $this->orderRepo->listOpenAndHeldByBranch($branchId);

        $catalogProducts = [];
        foreach ($products as $p) {
            $pid = (int) $p['id'];
            $p['variants'] = array_values(array_filter(
                $this->menu->variantsByProduct($pid),
                static fn (array $v): bool => !empty($v['is_active'])
            ));
            $p['addon_groups'] = $this->menu->productAddonGroupsWithItems($pid);
            if ($p['variants'] !== []) {
                $catalogProducts[] = $p;
            }
        }

        $activeOrderId = $request->query('order_id') ? (int) $request->query('order_id') : null;

        return $this->view('pos/index', [
            'title' => __('pos.pos_title'),
            'categories' => $categories,
            'catalogProducts' => $catalogProducts,
            'tables' => $tables,
            'openOrders' => $openOrders,
            'initialOrderId' => $activeOrderId,
            'scripts' => ['js/pos.js'],
        ]);
    }

    public function showOrderJson(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $detail = $this->orderService->getOrderDetail($id);
        $detail['invoices'] = $this->paymentRepo->invoicesByOrder($id);
        $detail['payments'] = $this->paymentRepo->paymentsByOrder($id);
        return $this->json(true, $detail);
    }

    public function createOrder(Request $request): Response
    {
        $data = $this->validate($request, [
            'order_type' => ['required', 'string', 'in:dine_in,takeaway,delivery'],
            'table_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'client_request_uuid' => ['nullable', 'uuid'],
        ]);

        $uuid = $request->header('x-idempotency-key') ?? ($data['client_request_uuid'] ?? null);
        $orderId = $this->orderService->create(
            (string) $data['order_type'],
            !empty($data['table_id']) ? (int) $data['table_id'] : null,
            !empty($data['customer_id']) ? (int) $data['customer_id'] : null,
            isset($data['notes']) ? (string) $data['notes'] : null,
            is_string($uuid) ? $uuid : null,
            $request->ip(),
            $request->userAgent()
        );

        return $this->json(true, $this->orderService->getOrderDetail($orderId), null, 201);
    }

    public function addItem(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'decimal:3'],
            'notes' => ['nullable', 'string', 'max:300'],
            'line_discount' => ['nullable', 'decimal:2'],
        ]);

        $addonIds = $request->input('addon_ids', []);
        $cleanAddons = is_array($addonIds) ? array_map('intval', $addonIds) : [];

        $itemId = $this->orderService->addItem(
            $orderId,
            (int) $data['variant_id'],
            (string) $data['quantity'],
            $cleanAddons,
            isset($data['notes']) ? (string) $data['notes'] : null,
            (string) ($data['line_discount'] ?? '0.00'),
            $request->ip(),
            $request->userAgent()
        );

        $detail = $this->orderService->getOrderDetail($orderId);
        $detail['added_item_id'] = $itemId;
        return $this->json(true, $detail);
    }

    public function updateItem(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $itemId = (int) $request->routeParam('itemId', 0);
        $data = $this->validate($request, [
            'quantity' => ['required', 'decimal:3'],
            'notes' => ['nullable', 'string', 'max:300'],
            'line_discount' => ['nullable', 'decimal:2'],
        ]);

        $this->orderService->updateItem(
            $orderId,
            $itemId,
            (string) $data['quantity'],
            isset($data['notes']) ? (string) $data['notes'] : null,
            (string) ($data['line_discount'] ?? '0.00'),
            $request->ip(),
            $request->userAgent()
        );

        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function removeItem(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $itemId = (int) $request->routeParam('itemId', 0);

        $this->orderService->removeItem($orderId, $itemId, $request->ip(), $request->userAgent());
        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function applyDiscount(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'discount_percent' => ['nullable', 'decimal:2', 'min:0', 'max:100'],
            'discount_fixed' => ['nullable', 'decimal:2', 'min:0'],
        ]);

        $this->orderService->applyDiscount(
            $orderId,
            (string) ($data['discount_percent'] ?? '0.00'),
            (string) ($data['discount_fixed'] ?? '0.00'),
            null,
            $request->ip(),
            $request->userAgent()
        );

        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function setNotes(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, ['notes' => ['nullable', 'string', 'max:500']]);

        $this->orderService->setNotes(
            $orderId,
            isset($data['notes']) ? (string) $data['notes'] : null,
            $request->ip(),
            $request->userAgent()
        );

        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function holdOrder(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $this->orderService->hold($orderId, $request->ip(), $request->userAgent());
        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function resumeOrder(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $this->orderService->resume($orderId, $request->ip(), $request->userAgent());
        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function moveTable(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, ['table_id' => ['required', 'integer']]);
        $this->orderService->moveTable($orderId, (int) $data['table_id'], $request->ip(), $request->userAgent());
        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function mergeOrders(Request $request): Response
    {
        $targetOrderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, ['source_order_id' => ['required', 'integer']]);
        $this->orderService->merge((int) $data['source_order_id'], $targetOrderId, $request->ip(), $request->userAgent());
        return $this->json(true, $this->orderService->getOrderDetail($targetOrderId));
    }

    public function confirmOrder(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $this->orderService->confirm($orderId, $request->ip(), $request->userAgent());
        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }

    public function payOrder(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $lines = $request->input('lines', []);
        if (!is_array($lines)) {
            $lines = [];
        }

        $uuid = $request->header('x-idempotency-key') ?? $request->input('client_request_uuid');
        $invoiceId = $request->input('invoice_id') ? (int) $request->input('invoice_id') : null;

        $summary = $this->paymentService->pay(
            $orderId,
            $lines,
            is_string($uuid) ? $uuid : null,
            $invoiceId,
            $request->ip(),
            $request->userAgent()
        );

        $detail = $this->orderService->getOrderDetail($orderId);
        $detail['payment_summary'] = $summary;
        $detail['invoices'] = $this->paymentRepo->invoicesByOrder($orderId);
        $detail['payments'] = $this->paymentRepo->paymentsByOrder($orderId);

        return $this->json(true, $detail);
    }

    public function splitOrder(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, ['parts' => ['required', 'integer', 'min:2', 'max:10']]);

        $invoices = $this->paymentService->splitBill($orderId, (int) $data['parts'], $request->ip(), $request->userAgent());
        $detail = $this->orderService->getOrderDetail($orderId);
        $detail['invoices'] = $invoices;

        return $this->json(true, $detail);
    }

    public function cancelOrder(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, ['reason' => ['required', 'string', 'min:2', 'max:500']]);

        $this->orderService->cancel($orderId, (string) $data['reason'], null, $request->ip(), $request->userAgent());
        return $this->json(true, $this->orderService->getOrderDetail($orderId));
    }
}
