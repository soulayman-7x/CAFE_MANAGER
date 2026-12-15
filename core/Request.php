<?php

declare(strict_types=1);

namespace Core;

/**
 * Immutable-like HTTP request wrapper with base-path normalization and typed accessors.
 */
final class Request
{
    /** @var array<string, mixed>|null */
    private ?array $parsedJson = null;

    /** @var array<string, string> */
    private array $routeParams = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     * @param array<string, string> $cookies
     * @param array<string, mixed> $server
     * @param array<string, mixed> $files
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly string $basePath = '',
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $headers = [],
        private readonly array $cookies = [],
        private readonly array $server = [],
        private readonly array $files = [],
        private readonly ?string $rawBody = null,
    ) {
    }

    public static function capture(?string $configuredBasePath = null): self
    {
        $rawMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $body = $_POST;

        if ($rawMethod === 'POST' && isset($body['_method'])) {
            $override = strtoupper((string) $body['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $rawMethod = $override;
            }
        }

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?: '/');

        $basePath = $configuredBasePath !== null
            ? rtrim($configuredBasePath, '/')
            : self::detectBasePath((string) ($_SERVER['SCRIPT_NAME'] ?? ''));

        $path = $rawPath;
        if ($basePath !== '' && str_starts_with($rawPath, $basePath)) {
            $path = substr($rawPath, strlen($basePath)) ?: '/';
        }
        $path = '/' . ltrim($path, '/');
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = strtolower(str_replace('_', '-', $key));
                $headers[$name] = (string) $value;
            }
        }

        $rawInput = file_get_contents('php://input');

        return new self(
            method: $rawMethod,
            path: $path,
            basePath: $basePath,
            query: $_GET,
            body: $body,
            headers: $headers,
            cookies: $_COOKIE,
            server: $_SERVER,
            files: $_FILES,
            rawBody: $rawInput === false ? null : $rawInput,
        );
    }

    private static function detectBasePath(string $scriptName): string
    {
        $dir = str_replace('\\', '/', dirname($scriptName));
        if ($dir === '/' || $dir === '.' || $dir === '\\') {
            return '';
        }

        return rtrim($dir, '/');
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        $all = array_merge($this->query, $this->body, $this->json());
        if ($key === null) {
            return $all;
        }

        return $all[$key] ?? $default;
    }

    public function post(?string $key = null, mixed $default = null): mixed
    {
        $merged = array_merge($this->body, $this->json());
        if ($key === null) {
            return $merged;
        }

        return $merged[$key] ?? $default;
    }

    /**
     * @param list<string> $keys
     * @return array<string, mixed>
     */
    public function only(array $keys): array
    {
        $all = $this->input();
        $result = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $all)) {
                $result[$key] = $all[$key];
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function json(): array
    {
        if ($this->parsedJson !== null) {
            return $this->parsedJson;
        }

        $contentType = strtolower((string) $this->header('content-type', ''));
        if (!str_contains($contentType, 'application/json') || $this->rawBody === null || trim($this->rawBody) === '') {
            $this->parsedJson = [];
            return $this->parsedJson;
        }

        $decoded = json_decode($this->rawBody, true);
        $this->parsedJson = is_array($decoded) ? $decoded : [];

        return $this->parsedJson;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $normalized = strtolower($name);
        return $this->headers[$normalized] ?? $default;
    }

    public function cookie(string $name, ?string $default = null): ?string
    {
        return $this->cookies[$name] ?? $default;
    }

    public function file(string $key): mixed
    {
        return $this->files[$key] ?? null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public function userAgent(): string
    {
        return substr((string) ($this->header('user-agent') ?? $this->server['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public function isAjax(): bool
    {
        return strtolower((string) $this->header('x-requested-with', '')) === 'xmlhttprequest'
            || str_contains(strtolower((string) $this->header('accept', '')), 'application/json')
            || str_contains(strtolower((string) $this->header('content-type', '')), 'application/json');
    }

    public function expectsJson(): bool
    {
        return str_starts_with($this->path, '/api/') || $this->isAjax();
    }

    /**
     * @param array<string, string> $params
     */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function routeParam(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function routeParams(): array
    {
        return $this->routeParams;
    }
}
