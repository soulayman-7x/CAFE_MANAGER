<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\RoleService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class RoleController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly RoleService $roles,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        return $this->view('settings/roles', [
            'title' => __('admin.roles_title'),
            'roles' => $this->roles->listRoles(),
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $this->roles->createRole(
            (string) $data['name'],
            isset($data['description']) ? (string) $data['description'] : null,
            $request->ip(),
            $request->userAgent()
        );
        $this->session->flash('success', __('admin.role_created'));

        return $this->redirect(app_url('/roles'));
    }

    public function editPermissions(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $ctx = $this->roles->getRoleMatrix($id);

        return $this->view('settings/role_edit', [
            'title' => __('admin.role_permissions_title') . ' — ' . $ctx['role']['name'],
            'role' => $ctx['role'],
            'permissions' => $ctx['permissions'],
            'assignedIds' => $ctx['assignedIds'],
            'limits' => $ctx['limits'],
            'success' => $this->session->getFlash('success'),
        ]);
    }

    public function updatePermissions(Request $request): Response
    {
        $id = (int) $request->routeParam('id', 0);
        $rawPerms = $request->post('permissions', []);
        $rawLimits = $request->post('max_percent', []);

        $permIds = is_array($rawPerms) ? array_map('intval', $rawPerms) : [];
        $limits = is_array($rawLimits) ? $rawLimits : [];

        $this->roles->updateRolePermissions($id, $permIds, $limits, $request->ip(), $request->userAgent());
        $this->session->flash('success', __('admin.permissions_updated'));

        return $this->redirect(app_url('/roles/' . $id . '/permissions'));
    }
}
