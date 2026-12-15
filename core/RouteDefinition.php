<?php

declare(strict_types=1);

namespace Core;

/**
 * Fluent route definition holding HTTP method, path, handler, middleware, name, and RBAC permission.
 */
final class RouteDefinition
{
    /** @var list<string> */
    private array $middlewares = [];

    private ?string $permission = null;
    private ?string $name = null;

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param list<string> $middlewares
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly mixed $handler,
        array $middlewares = [],
        ?string $namePrefix = null,
    ) {
        $this->middlewares = $middlewares;
        if ($namePrefix !== null && $namePrefix !== '') {
            $this->name = $namePrefix;
        }
    }

    public function name(string $name): self
    {
        $prefix = ($this->name !== null && str_ends_with($this->name, '.')) ? $this->name : '';
        $this->name = $prefix . $name;
        return $this;
    }

    /**
     * @param string|list<string> $middleware
     */
    public function middleware(string|array $middleware): self
    {
        $items = is_array($middleware) ? $middleware : [$middleware];
        foreach ($items as $item) {
            if ($item !== '' && !in_array($item, $this->middlewares, true)) {
                $this->middlewares[] = $item;
            }
        }
        return $this;
    }

    public function can(string $permission): self
    {
        $this->permission = $permission;
        return $this;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return callable|array{0: class-string, 1: string}
     */
    public function handler(): mixed
    {
        return $this->handler;
    }

    /**
     * @return list<string>
     */
    public function middlewares(): array
    {
        return $this->middlewares;
    }

    public function permission(): ?string
    {
        return $this->permission;
    }

    public function getName(): ?string
    {
        return $this->name;
    }
}
