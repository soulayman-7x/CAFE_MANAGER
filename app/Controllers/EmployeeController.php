<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\EmployeeService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class EmployeeController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly EmployeeService $employees,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 20;
        $search = $request->query('q');
        $status = $request->query('status');

        $result = $this->employees->list(
            $page,
            $perPage,
            is_string($search) ? $search : null,
            is_string($status) ? $status : null
        );

        return $this->view('employees/index', [
            'title' => __('admin.employees_title'),
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => $perPage,
            'canViewSensitive' => $result['canViewSensitive'],
            'search' => is_string($search) ? $search : '',
            'status' => is_string($status) ? $status : '',
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function create(Request $request): Response
    {
        $ctx = $this->employees->formContext(null);
        return $this->view('employees/form', [
            'title' => __('admin.employee_add'),
            'employee' => null,
            'branches' => $ctx['branches'],
            'users' => $ctx['users'],
            'canViewSensitive' => $ctx['canViewSensitive'],
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'branch_id' => ['required', 'integer'],
            'employee_code' => ['nullable', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'job_title' => ['required', 'string', 'min:2', 'max:100'],
            'hire_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:active,on_leave,terminated'],
            'base_salary' => ['nullable', 'decimal:2', 'min:0'],
            'linked_user_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->employees->create($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.employee_created'));

        return $this->redirect(app_url('/employees'));
    }

    public function edit(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $ctx = $this->employees->formContext($id);

        return $this->view('employees/form', [
            'title' => __('admin.employee_edit') . ' — ' . ($ctx['employee']['full_name'] ?? ''),
            'employee' => $ctx['employee'],
            'branches' => $ctx['branches'],
            'users' => $ctx['users'],
            'canViewSensitive' => $ctx['canViewSensitive'],
        ]);
    }

    public function update(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'branch_id' => ['required', 'integer'],
            'employee_code' => ['nullable', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'job_title' => ['required', 'string', 'min:2', 'max:100'],
            'hire_date' => ['required', 'date'],
            'status' => ['required', 'string', 'in:active,on_leave,terminated'],
            'base_salary' => ['nullable', 'decimal:2', 'min:0'],
            'linked_user_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->employees->update($id, $data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.employee_updated'));

        return $this->redirect(app_url('/employees'));
    }
}
