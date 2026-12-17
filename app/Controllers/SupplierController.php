<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\SupplierService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class SupplierController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly SupplierService $suppliers,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $search = is_string($request->query('q')) ? $request->query('q') : null;

        return $this->view('suppliers/index', [
            'title' => __('purchasing.suppliers_title'),
            'suppliers' => $this->suppliers->listSuppliers($search),
            'aging' => $this->suppliers->agingSummary(),
            'search' => $search ?? '',
            'success' => $this->session->getFlash('success'),
            'error' => $this->session->getFlash('error'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('suppliers.manage');

        return $this->view('suppliers/form', [
            'title' => __('purchasing.add_supplier'),
            'supplier' => null,
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $data['is_active'] = $request->input('is_active') !== null ? 1 : 0;

        $this->suppliers->createSupplier($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('purchasing.supplier_created'));

        return $this->redirect(app_url('/suppliers'));
    }

    public function edit(Request $request): Response
    {
        $this->authorize('suppliers.manage');
        $id = (int) $request->routeParam('id', 0);
        $supplier = $this->suppliers->findSupplier($id);
        if ($supplier === null) {
            return $this->redirect(app_url('/suppliers'));
        }

        return $this->view('suppliers/form', [
            'title' => __('purchasing.edit_supplier'),
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'code' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $data['is_active'] = $request->input('is_active') !== null ? 1 : 0;

        $this->suppliers->updateSupplier($id, $data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('purchasing.supplier_updated'));

        return $this->redirect(app_url('/suppliers'));
    }

    public function prices(Request $request): Response
    {
        $itemId = $request->query('item_id') ? (int) $request->query('item_id') : null;

        return $this->view('suppliers/prices', [
            'title' => __('purchasing.price_comparison_title'),
            'rows' => $this->suppliers->priceComparison($itemId),
        ]);
    }
}
