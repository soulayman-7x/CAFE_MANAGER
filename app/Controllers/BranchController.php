<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\BranchService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class BranchController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly BranchService $branches,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        return $this->view('settings/branches', [
            'title' => __('admin.branches_title'),
            'branches' => $this->branches->listAll(),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'code' => ['required', 'string', 'min:2', 'max:30'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $this->branches->create($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.branch_created'));

        return $this->redirect(app_url('/branches'));
    }

    public function update(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'code' => ['required', 'string', 'min:2', 'max:30'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $this->branches->update($id, $data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.branch_updated'));

        return $this->redirect(app_url('/branches'));
    }

    public function toggle(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $this->branches->toggleActive($id, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.branch_updated'));

        return $this->redirect(app_url('/branches'));
    }
}
