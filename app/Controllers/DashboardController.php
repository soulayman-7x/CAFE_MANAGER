<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;

final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('dashboard/index', [
            'title' => __('nav.dashboard'),
            'user' => $this->auth->user(),
            'success' => $this->session->getFlash('success'),
        ], 200, 'app');
    }
}
