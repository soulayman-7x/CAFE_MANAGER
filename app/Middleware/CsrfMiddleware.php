<?php

declare(strict_types=1);

namespace App\Middleware;

use Core\Exceptions\CsrfException;
use Core\Request;
use Core\Response;
use Core\Session;

final class CsrfMiddleware
{
    public function __construct(
        private readonly Session $session,
    ) {
    }

    /**
     * @param callable(Request): Response $next
     */
    public function handle(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $expected = $this->session->csrfToken();
        $provided = (string) ($request->header('x-csrf-token') ?? $request->post('_csrf_token') ?? '');

        if ($provided === '' || !hash_equals($expected, $provided)) {
            throw new CsrfException();
        }

        return $next($request);
    }
}
