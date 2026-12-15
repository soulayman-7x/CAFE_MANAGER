<?php

declare(strict_types=1);

namespace Core;

/**
 * Base MVC controller providing thin helpers for views, JSON responses, redirects, and validation.
 */
abstract class Controller
{
    public function __construct(
        protected readonly Session $session,
        protected readonly Auth $auth,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $view, array $data = [], int $status = 200, ?string $layout = 'app'): Response
    {
        return Response::view($view, $data, $status, $layout);
    }

    protected function json(bool $ok, mixed $data = null, ?array $error = null, int $status = 200): Response
    {
        return Response::json($ok, $data, $error, $status);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }

    /**
     * @param array<string, string|list<string>> $rules
     * @return array<string, mixed>
     */
    protected function validate(Request $request, array $rules): array
    {
        $validator = Validator::make($request->input(), $rules);
        if ($validator->fails()) {
            throw new Exceptions\ValidationException($validator->errors());
        }

        return $validator->validated();
    }

    protected function authorize(string $permission): void
    {
        $this->auth->authorize($permission);
    }
}
