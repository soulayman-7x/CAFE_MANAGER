<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * HTTP response builder with centralized security headers and view/JSON helpers.
 */
final class Response
{
    /** @var array<string, string> */
    private array $headers = [];

    private static string $viewsPath = '';

    /** @var array<string, string> */
    private static array $defaultSecurityHeaders = [];

    public function __construct(
        private string $body = '',
        private int $status = 200,
        array $headers = [],
    ) {
        $this->headers = array_merge(self::$defaultSecurityHeaders, $headers);
    }

    public static function configure(string $viewsPath, array $securityHeaders = []): void
    {
        self::$viewsPath = rtrim($viewsPath, '/\\');
        self::$defaultSecurityHeaders = $securityHeaders;
    }

    public static function html(string $html, int $status = 200, array $headers = []): self
    {
        return new self(
            $html,
            $status,
            array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $headers)
        );
    }

    public static function json(bool $ok, mixed $data = null, ?array $error = null, int $status = 200, array $headers = []): self
    {
        $payload = [
            'ok' => $ok,
            'data' => $data,
            'error' => $error,
        ];

        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            $encoded = '{"ok":false,"data":null,"error":{"code":"encode_error","message":"JSON encoding failed"}}';
            $status = 500;
        }

        return new self(
            $encoded,
            $status,
            array_merge(['Content-Type' => 'application/json; charset=UTF-8'], $headers)
        );
    }

    public static function redirect(string $url, int $status = 302): self
    {
        return new self('', $status, ['Location' => $url]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function view(string $view, array $data = [], int $status = 200, ?string $layout = 'app'): self
    {
        if (self::$viewsPath === '') {
            throw new RuntimeException('Views path is not configured on Response.');
        }

        $viewFile = self::$viewsPath . DIRECTORY_SEPARATOR . str_replace(['/', '\\', '.'], DIRECTORY_SEPARATOR, $view) . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$view}");
        }

        $content = self::renderPhpFile($viewFile, $data);

        if ($layout !== null && $layout !== '') {
            $layoutFile = self::$viewsPath . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . $layout . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout not found: {$layout}");
            }
            $data['content'] = $content;
            $content = self::renderPhpFile($layoutFile, $data);
        }

        return self::html($content, $status);
    }

    public static function partial(string $view, array $data = []): string
    {
        if (self::$viewsPath === '') {
            throw new RuntimeException('Views path is not configured on Response.');
        }

        $viewFile = self::$viewsPath . DIRECTORY_SEPARATOR . str_replace(['/', '\\', '.'], DIRECTORY_SEPARATOR, $view) . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("Partial view not found: {$view}");
        }

        return self::renderPhpFile($viewFile, $data);
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;
        return $clone;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        echo $this->body;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function renderPhpFile(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
