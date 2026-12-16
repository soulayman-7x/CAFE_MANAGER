<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Services\InvoiceService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class OrderController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly OrderRepository $ordersRepo,
        private readonly PaymentRepository $paymentsRepo,
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
        private readonly InvoiceService $invoiceService,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $branchId = $this->auth->branchId() ?? 1;
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 25;

        $filters = [
            'status' => is_string($request->query('status')) ? $request->query('status') : null,
            'payment_status' => is_string($request->query('payment_status')) ? $request->query('payment_status') : null,
            'q' => is_string($request->query('q')) ? $request->query('q') : null,
        ];

        $result = $this->ordersRepo->paginateByBranch($branchId, $filters, $page, $perPage);

        return $this->view('orders/index', [
            'title' => __('pos.orders_title'),
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function show(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $detail = $this->orderService->getOrderDetail($id);

        return $this->view('orders/show', [
            'title' => __('pos.order_detail') . ' — ' . $detail['order']['order_number'],
            'order' => $detail['order'],
            'items' => $detail['items'],
            'history' => $detail['history'],
            'payments' => $this->paymentsRepo->paymentsByOrder($id),
            'invoices' => $this->paymentsRepo->invoicesByOrder($id),
            'prints' => $this->paymentsRepo->printsByOrder($id),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function receipt(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $invoiceId = $request->query('invoice_id') ? (int) $request->query('invoice_id') : null;
        $reason = is_string($request->query('reason')) ? $request->query('reason') : null;

        $receipt = $this->invoiceService->prepareReceiptAndLogPrint(
            $id,
            $invoiceId,
            $reason,
            $request->ip(),
            $request->userAgent()
        );

        return $this->view('orders/receipt', [
            'title' => $receipt['invoice']['invoice_number'],
            'receipt' => $receipt,
        ], 200, 'print');
    }

    public function complete(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->orderService->complete($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('pos.status_completed'));

        return $this->redirect(app_url('/orders/' . $id));
    }

    public function cancel(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, ['reason' => ['required', 'string', 'min:2', 'max:500']]);

        $this->orderService->cancel($id, (string) $data['reason'], null, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('pos.status_cancelled'));

        return $this->redirect(app_url('/orders/' . $id));
    }

    public function refund(Request $request): Response
    {
        $orderId = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'payment_id' => ['required', 'integer'],
            'amount' => ['nullable', 'decimal:2', 'min:0.01'],
            'reason' => ['required', 'string', 'min:2', 'max:500'],
        ]);

        $this->paymentService->refund(
            (int) $data['payment_id'],
            isset($data['amount']) ? (string) $data['amount'] : null,
            (string) $data['reason'],
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('pos.pay_status_refunded'));

        return $this->redirect(app_url('/orders/' . $orderId));
    }
}
