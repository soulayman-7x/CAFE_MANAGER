<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Application;
use Core\Auth;
use Core\Request;
use Core\Response;

final class AuthMiddleware
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Application $app,
    ) {
    }

    /**
     * @param callable(Request): Response $next
     */
    public function handle(Request $request, callable $next): Response
    {
        if (!$this->auth->check()) {
            if ($request->expectsJson()) {
                return Response::json(false, null, [
                    'code' => 'unauthenticated',
                    'message' => $this->app->translator()->get('auth.unauthenticated'),
                ], 401);
            }

            $base = $request->basePath();
            return Response::redirect(($base !== '' ? $base : '') . '/login');
        }

        $user = $this->auth->user();
        $sessionPermVersion = (int) $this->app->session()->get('auth_perm_version', 0);
        $currentPermVersion = (int) ($user['permissions_version'] ?? 1);
        if ($sessionPermVersion !== $currentPermVersion) {
            $this->app->session()->regenerate();
            $this->app->session()->set('auth_perm_version', $currentPermVersion);
            $this->app->session()->rotateCsrfToken();
        }

        if (!empty($user['must_change_password']) && !in_array($request->path(), ['/password/change', '/logout'], true)) {
            if ($request->expectsJson()) {
                return Response::json(false, null, [
                    'code' => 'password_change_required',
                    'message' => $this->app->translator()->get('auth.must_change_password'),
                ], 403);
            }

            $base = $request->basePath();
            return Response::redirect(($base !== '' ? $base : '') . '/password/change');
        }

        return $next($request);
    }
}
