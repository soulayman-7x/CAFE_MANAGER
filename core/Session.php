<?php

declare(strict_types=1);

namespace Core;

/**
 * Hardened session manager with HttpOnly/SameSite/Secure cookies, idle & absolute timeouts, and CLI test mode.
 */
final class Session
{
    private bool $started = false;

    /** @var array<string, mixed> */
    private array $memoryStore = [];

    private bool $useMemoryStore = false;

    /**
     * @param array{
     *   name?: string,
     *   idle_timeout_minutes?: int,
     *   absolute_timeout_minutes?: int,
     *   cookie_httponly?: bool,
     *   cookie_samesite?: string,
     *   cookie_secure?: bool
     * } $config
     */
    public function __construct(
        private readonly array $config = [],
        ?bool $forceMemoryStore = null,
    ) {
        $this->useMemoryStore = $forceMemoryStore ?? (PHP_SAPI === 'cli');
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }

        if ($this->useMemoryStore) {
            $this->started = true;
            $this->enforceTimeouts();
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            $name = (string) ($this->config['name'] ?? 'cafe_session');
            $lifetime = max(60, ((int) ($this->config['absolute_timeout_minutes'] ?? 480)) * 60);
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string) $lifetime);

            session_name($name);
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => (bool) ($this->config['cookie_secure'] ?? false) || $isHttps,
                'httponly' => (bool) ($this->config['cookie_httponly'] ?? true),
                'samesite' => (string) ($this->config['cookie_samesite'] ?? 'Lax'),
            ]);

            session_start();
        }

        $this->started = true;
        $this->enforceTimeouts();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        $store = &$this->store();
        return $store[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $store = &$this->store();
        $store[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();
        $store = &$this->store();
        return array_key_exists($key, $store);
    }

    public function remove(string $key): void
    {
        $this->start();
        $store = &$this->store();
        unset($store[$key]);
    }

    public function flash(string $key, mixed $value): void
    {
        $this->start();
        $store = &$this->store();
        $store['_flash_new'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $this->start();
        $store = &$this->store();
        if (isset($store['_flash_old']) && array_key_exists($key, $store['_flash_old'])) {
            return $store['_flash_old'][$key];
        }
        if (isset($store['_flash_new']) && array_key_exists($key, $store['_flash_new'])) {
            return $store['_flash_new'][$key];
        }
        return $default;
    }

    public function ageFlashData(): void
    {
        $this->start();
        $store = &$this->store();
        $store['_flash_old'] = $store['_flash_new'] ?? [];
        $store['_flash_new'] = [];
    }

    public function regenerate(): void
    {
        $this->start();
        if (!$this->useMemoryStore && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $store = &$this->store();
        $now = time();
        $store['_started_at'] = $now;
        $store['_last_activity_at'] = $now;
    }

    public function destroy(): void
    {
        if ($this->useMemoryStore) {
            $this->memoryStore = [];
            $this->started = false;
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();
        }
        $this->started = false;
    }

    public function csrfToken(): string
    {
        $token = $this->get('_csrf_token');
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $this->set('_csrf_token', $token);
        }
        return $token;
    }

    public function rotateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->set('_csrf_token', $token);
        return $token;
    }

    private function enforceTimeouts(): void
    {
        $store = &$this->store();
        $now = time();

        $idleLimit = max(1, (int) ($this->config['idle_timeout_minutes'] ?? 60)) * 60;
        $absLimit = max(1, (int) ($this->config['absolute_timeout_minutes'] ?? 480)) * 60;

        $startedAt = isset($store['_started_at']) ? (int) $store['_started_at'] : $now;
        $lastActivity = isset($store['_last_activity_at']) ? (int) $store['_last_activity_at'] : $now;

        if (($now - $lastActivity) > $idleLimit || ($now - $startedAt) > $absLimit) {
            $locale = $store['locale'] ?? null;
            $store = [];
            if ($locale !== null) {
                $store['locale'] = $locale;
            }
            if (!$this->useMemoryStore && session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $store['_started_at'] = $now;
        } elseif (!isset($store['_started_at'])) {
            $store['_started_at'] = $now;
        }

        $store['_last_activity_at'] = $now;
    }

    /**
     * @return array<string, mixed>
     */
    private function &store(): array
    {
        if ($this->useMemoryStore) {
            return $this->memoryStore;
        }

        return $_SESSION;
    }
}
