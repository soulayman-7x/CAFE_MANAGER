<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class AuditLogController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly AuditService $audit,
    ) {
        parent::__construct($session, $auth);
    }

    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 25;

        $filters = [
            'q' => is_string($request->query('q')) ? $request->query('q') : null,
            'user_id' => $request->query('user_id') ? (int) $request->query('user_id') : null,
            'entity_type' => is_string($request->query('entity_type')) ? $request->query('entity_type') : null,
            'date_from' => is_string($request->query('date_from')) ? $request->query('date_from') : null,
            'date_to' => is_string($request->query('date_to')) ? $request->query('date_to') : null,
        ];

        $result = $this->audit->queryLogs($filters, $page, $perPage);

        return $this->view('settings/audit_logs', [
            'title' => __('nav.audit_logs'),
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => $perPage,
            'entityTypes' => $result['entityTypes'],
            'users' => $result['users'],
            'filters' => $filters,
        ]);
    }
}
