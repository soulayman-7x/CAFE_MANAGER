<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use Core\Application;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;
use Core\Session;

final class LocaleController extends Controller
{
    public function __construct(
        Session $session,
        Auth $auth,
        private readonly Application $app,
        private readonly UserRepository $users,
    ) {
        parent::__construct($session, $auth);
    }

    public function switch(Request $request): Response
    {
        $data = $this->validate($request, [
            'locale' => ['required', 'string', 'in:ar,fr'],
        ]);

        $locale = (string) $data['locale'];
        $this->session->set('locale', $locale);
        $this->app->translator()->setLocale($locale);

        $userId = $this->auth->id();
        if ($userId !== null) {
            $this->users->updatePreferredLocale($userId, $locale);
            $this->auth->clearCache();
        }

        if ($request->expectsJson()) {
            return $this->json(true, [
                'locale' => $locale,
                'dir' => $this->app->translator()->direction($locale),
            ]);
        }

        $redirectTo = $this->safeRedirectTarget($request);
        return $this->redirect($redirectTo);
    }

    private function safeRedirectTarget(Request $request): string
    {
        $candidate = (string) ($request->post('redirect_to') ?? '');
        if ($candidate !== '' && str_starts_with($candidate, '/') && !str_starts_with($candidate, '//')) {
            return app_url($candidate);
        }

        $referer = (string) ($request->header('referer') ?? '');
        if ($referer !== '') {
            $parsedPath = parse_url($referer, PHP_URL_PATH);
            $parsedQuery = parse_url($referer, PHP_URL_QUERY);
            if (is_string($parsedPath) && str_starts_with($parsedPath, '/') && !str_starts_with($parsedPath, '//')) {
                $base = $request->basePath();
                if ($base !== '' && str_starts_with($parsedPath, $base)) {
                    $parsedPath = substr($parsedPath, strlen($base)) ?: '/';
                }
                return app_url($parsedPath . (is_string($parsedQuery) && $parsedQuery !== '' ? '?' . $parsedQuery : ''));
            }
        }

        return app_url($this->auth->check() ? '/dashboard' : '/login');
    }
}
