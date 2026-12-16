<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ReservationService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class ReservationController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly ReservationService $reservations,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $filters = [
            'date' => is_string($request->query('date')) ? $request->query('date') : null,
            'status' => is_string($request->query('status')) ? $request->query('status') : null,
        ];

        $data = $this->reservations->listIndex($filters);

        return $this->view('reservations/index', [
            'title' => __('tables.reservations_title'),
            'reservations' => $data['reservations'],
            'tables' => $data['tables'],
            'filters' => $filters,
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'table_id' => ['required', 'integer'],
            'reservation_start' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:480'],
            'guests_count' => ['required', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reservations->create($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('tables.reservation_created'));

        return $this->redirect(app_url('/reservations'));
    }

    public function confirm(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->reservations->confirm($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('tables.reservation_updated'));

        return $this->redirect(app_url('/reservations'));
    }

    public function checkIn(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->reservations->checkIn($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('tables.reservation_updated'));

        return $this->redirect(app_url('/reservations'));
    }

    public function cancel(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->reservations->cancel($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('tables.reservation_updated'));

        return $this->redirect(app_url('/reservations'));
    }

    public function noShow(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->reservations->markNoShow($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('tables.reservation_updated'));

        return $this->redirect(app_url('/reservations'));
    }
}
