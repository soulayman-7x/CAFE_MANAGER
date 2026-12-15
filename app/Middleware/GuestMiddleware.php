<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Auth;
use Core\Request;
use Core\Response;

final class GuestMiddleware
{
    public function __construct(
        private readonly Auth $auth,
    ) {
    }

    /**
     * @param callable(Request): Response $next
     */
    public function handle(Request $request, callable $next): Response
    {
        if ($this->auth->check()) {
            $base = $request->basePath();
            return Response::redirect(($base !== '' ? $base : '') . '/dashboard');
        }

        return $next($request);
    }
}
