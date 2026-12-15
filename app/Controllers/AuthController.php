<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class AuthController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly AuthService $authService,
    ) {
        parent::__construct($session, $auth);
    }

    public function showLogin(Request $request): Response
    {
        return $this->view('auth/login', [
            'title' => __('auth.login_title'),
            'error' => $this->session->getFlash('auth_error'),
        ], 200, 'auth');
    }

    public function login(Request $request): Response
    {
        $data = $this->validate($request, [
            'username' => ['required', 'string', 'min:2', 'max:80'],
            'password' => ['required', 'string', 'min:1', 'max:200'],
        ]);

        $result = $this->authService->attemptLogin(
            (string) $data['username'],
            (string) $data['password'],
            $request->ip(),
            $request->userAgent()
        );

        if (!$result['ok']) {
            $this->session->flash('auth_error', __((string) ($result['error_key'] ?? 'auth.invalid_credentials')));
            $this->session->flash('old', ['username' => (string) $data['username']]);
            return $this->redirect(app_url('/login'));
        }

        $user = $result['user'] ?? [];
        if (!empty($user['must_change_password'])) {
            return $this->redirect(app_url('/password/change'));
        }

        return $this->redirect(app_url('/dashboard'));
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout($request->ip(), $request->userAgent());
        return $this->redirect(app_url('/login'));
    }

    public function showChangePassword(Request $request): Response
    {
        return $this->view('auth/change_password', [
            'title' => __('auth.change_password_title'),
            'error' => $this->session->getFlash('auth_error'),
            'user' => $this->auth->user(),
        ], 200, 'auth');
    }

    public function changePassword(Request $request): Response
    {
        $data = $this->validate($request, [
            'current_password' => ['required', 'string', 'min:1', 'max:200'],
            'new_password' => ['required', 'string', 'min:8', 'max:200'],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ]);

        $userId = $this->auth->id();
        if ($userId === null) {
            return $this->redirect(app_url('/login'));
        }

        $changed = $this->authService->changePassword(
            $userId,
            (string) $data['current_password'],
            (string) $data['new_password'],
            $request->ip(),
            $request->userAgent()
        );

        if (!$changed) {
            $this->session->flash('auth_error', __('auth.current_password_invalid'));
            return $this->redirect(app_url('/password/change'));
        }

        $this->session->flash('success', __('auth.password_updated'));
        return $this->redirect(app_url('/dashboard'));
    }
}
