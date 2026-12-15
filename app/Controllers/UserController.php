<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\UserManagementService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class UserController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly UserManagementService $users,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        return $this->view('settings/users', [
            'title' => __('admin.users_title'),
            'users' => $this->users->listUsers(),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function create(Request $request): Response
    {
        $ctx = $this->users->formContext();
        return $this->view('settings/user_form', [
            'title' => __('admin.user_add'),
            'editUser' => null,
            'branches' => $ctx['branches'],
            'roles' => $ctx['roles'],
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'branch_id' => ['required', 'integer'],
            'username' => ['required', 'string', 'min:3', 'max:80'],
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'role_id' => ['required', 'integer'],
            'preferred_locale' => ['required', 'string', 'in:ar,fr'],
            'password' => ['required', 'string', 'min:8', 'max:200'],
        ]);

        $this->users->createUser($data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.user_created'));

        return $this->redirect(app_url('/users'));
    }

    public function edit(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $ctx = $this->users->getUserForEdit($id);

        return $this->view('settings/user_form', [
            'title' => __('admin.user_edit') . ' — ' . $ctx['user']['username'],
            'editUser' => $ctx['user'],
            'branches' => $ctx['branches'],
            'roles' => $ctx['roles'],
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function update(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'branch_id' => ['required', 'integer'],
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'role_id' => ['required', 'integer'],
            'preferred_locale' => ['required', 'string', 'in:ar,fr'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (!array_key_exists('is_active', $request->post())) {
            $data['is_active'] = '0';
        }

        $this->users->updateUser($id, $data, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.user_updated'));

        return $this->redirect(app_url('/users'));
    }

    public function resetPassword(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $data = $this->validate($request, [
            'new_password' => ['required', 'string', 'min:8', 'max:200'],
        ]);

        $this->users->resetPassword($id, (string) $data['new_password'], $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.password_reset_done'));

        return $this->redirect(app_url('/users/' . $id . '/edit'));
    }

    public function editPermissions(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $ctx = $this->users->getUserPermissionsContext($id);

        return $this->view('settings/user_permissions', [
            'title' => __('admin.user_permissions_title') . ' — ' . $ctx['user']['username'],
            'editUser' => $ctx['user'],
            'permissions' => $ctx['permissions'],
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function updatePermissions(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $rawEffects = $request->post('effects', []);
        $rawLimits = $request->post('max_percent', []);

        $this->users->updateUserPermissions(
            $id,
            is_array($rawEffects) ? $rawEffects : [],
            is_array($rawLimits) ? $rawLimits : [],
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('admin.permissions_updated'));

        return $this->redirect(app_url('/users/' . $id . '/permissions'));
    }
}
