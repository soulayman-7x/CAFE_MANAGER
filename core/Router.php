<?php

declare(strict_types=1);

namespace Core;

use Core\Exceptions\HttpException;
use InvalidArgumentException;

/**
 * HTTP router supporting GET/POST/PUT/DELETE, route params, groups, middleware, ->can(), and named routes.
 */
final class Router
{
    /** @var list<RouteDefinition> */
    private array $routes = [];

    private string $groupPrefix = '';

    /** @var list<string> */
    private array $groupMiddlewares = [];

    private string $groupNamePrefix = '';

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function get(string $path, mixed $handler): RouteDefinition
    {
        return $this->addRoute('GET', $path, $handler);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function post(string $path, mixed $handler): RouteDefinition
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function put(string $path, mixed $handler): RouteDefinition
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function delete(string $path, mixed $handler): RouteDefinition
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * @param list<string> $methods
     * @param callable|array{0: class-string, 1: string} $handler
     * @return list<RouteDefinition>
     */
    public function match(array $methods, string $path, mixed $handler): array
    {
        $defs = [];
        foreach ($methods as $method) {
            $defs[] = $this->addRoute(strtoupper($method), $path, $handler);
        }
        return $defs;
    }

    /**
     * @param array{prefix?: string, middleware?: string|list<string>, name?: string} $options
     */
    public function group(array $options, callable $callback): void
    {
        $prevPrefix = $this->groupPrefix;
        $prevMiddlewares = $this->groupMiddlewares;
        $prevNamePrefix = $this->groupNamePrefix;

        if (!empty($options['prefix'])) {
            $this->groupPrefix = $prevPrefix . '/' . trim((string) $options['prefix'], '/');
        }

        if (!empty($options['middleware'])) {
            $extra = is_array($options['middleware']) ? $options['middleware'] : [$options['middleware']];
            $this->groupMiddlewares = array_values(array_unique(array_merge($prevMiddlewares, $extra)));
        }

        if (!empty($options['name'])) {
            $this->groupNamePrefix = $prevNamePrefix . (string) $options['name'];
        }

        try {
            $callback($this);
        } finally {
            $this->groupPrefix = $prevPrefix;
            $this->groupMiddlewares = $prevMiddlewares;
            $this->groupNamePrefix = $prevNamePrefix;
        }
    }

    /**
     * @return array{route: RouteDefinition, params: array<string, string>}
     */
    public function resolve(string $method, string $path): array
    {
        $method = strtoupper($method);
        $path = $this->normalizePath($path);
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $params = $this->matchPath($route->path(), $path);
            if ($params === null) {
                continue;
            }

            if ($route->method() === $method) {
                return ['route' => $route, 'params' => $params];
            }

            $allowedMethods[] = $route->method();
        }

        if ($allowedMethods !== []) {
            $allowed = implode(', ', array_values(array_unique($allowedMethods)));
            throw new HttpException(405, 'Method Not Allowed', 'method_not_allowed', ['Allow' => $allowed]);
        }

        throw new HttpException(404, 'Not Found', 'not_found');
    }

    /**
     * @param array<string, scalar> $params
     */
    public function url(string $name, array $params = [], string $basePath = ''): string
    {
        foreach ($this->routes as $route) {
            if ($route->getName() !== $name) {
                continue;
            }

            $path = $route->path();
            foreach ($params as $key => $value) {
                $path = preg_replace('/\{' . preg_quote((string) $key, '/') . '(?::[^}]+)?\}/', rawurlencode((string) $value), $path) ?? $path;
            }

            if (preg_match('/\{[^}]+\}/', $path) === 1) {
                throw new InvalidArgumentException("Missing route parameter(s) for named route '{$name}'.");
            }

            $base = rtrim($basePath, '/');
            return ($base !== '' ? $base : '') . $path;
        }

        throw new InvalidArgumentException("Named route '{$name}' is not defined.");
    }

    /**
     * @return list<RouteDefinition>
     */
    public function routes(): array
    {
        return $this->routes;
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    private function addRoute(string $method, string $path, mixed $handler): RouteDefinition
    {
        $fullPath = $this->normalizePath($this->groupPrefix . '/' . ltrim($path, '/'));
        $def = new RouteDefinition($method, $fullPath, $handler, $this->groupMiddlewares, $this->groupNamePrefix);
        $this->routes[] = $def;
        return $def;
    }

    private function normalizePath(string $path): string
    {
        $clean = '/' . trim($path, '/');
        return $clean === '//' ? '/' : $clean;
    }

    /**
     * @return array<string, string>|null
     */
    private function matchPath(string $pattern, string $actualPath): ?array
    {
        if ($pattern === $actualPath) {
            return [];
        }

        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/',
            static function (array $m): string {
                $name = $m[1];
                $constraint = $m[2] ?? '[^/]+';
                return '(?P<' . $name . '>' . $constraint . ')';
            },
            $pattern
        );

        if ($regex === null) {
            return null;
        }

        if (preg_match('#^' . $regex . '$#', $actualPath, $matches) !== 1) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = rawurldecode($value);
            }
        }

        return $params;
    }
}
