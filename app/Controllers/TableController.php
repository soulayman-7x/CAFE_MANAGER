<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\TableService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class TableController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly TableService $tables,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $floor = $this->tables->floorView();

        return $this->view('tables/index', [
            'title' => __('nav.tables'),
            'areas' => $floor['areas'],
            'tablesByArea' => $floor['tablesByArea'],
            'counts' => $floor['counts'],
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function storeArea(Request $request): Response
    {
        $data = $this->validate($request, [
            'name_ar' => ['required', 'string', 'min:2', 'max:100'],
            'name_fr' => ['required', 'string', 'min:2', 'max:100'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $this->tables->createArea(
            (string) $data['name_ar'],
            (string) $data['name_fr'],
            (int) ($data['sort_order'] ?? 0),
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('tables.area_created'));

        return $this->redirect(app_url('/tables'));
    }

    public function storeTable(Request $request): Response
    {
        $data = $this->validate($request, [
            'area_id' => ['required', 'integer'],
            'table_number' => ['required', 'string', 'min:1', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $this->tables->createTable(
            (int) $data['area_id'],
            (string) $data['table_number'],
            (int) $data['capacity'],
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('tables.table_created'));

        return $this->redirect(app_url('/tables'));
    }

    public function transition(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'status' => ['required', 'string', 'in:available,occupied,reserved,cleaning'],
        ]);

        $this->tables->transitionStatus(
            $id,
            (string) $data['status'],
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('tables.status_updated'));

        return $this->redirect(app_url('/tables'));
    }
}
