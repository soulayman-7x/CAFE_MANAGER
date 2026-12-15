<?php

declare(strict_types=1);

use Core\Application;
use Core\Auth;
use Core\Session;
use Core\Translator;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('__')) {
    /**
     * @param array<string, mixed> $replace
     */
    function __(string $key, array $replace = [], ?string $locale = null): string
    {
        return Application::getInstance()->translator()->get($key, $replace, $locale);
    }
}

if (!function_exists('current_locale')) {
    function current_locale(): string
    {
        return Application::getInstance()->translator()->locale();
    }
}

if (!function_exists('current_dir')) {
    function current_dir(): string
    {
        return Application::getInstance()->translator()->direction();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        /** @var Session $session */
        $session = Application::getInstance()->session();
        return $session->csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = '/'): string
    {
        $base = Application::getInstance()->currentBasePath();
        $clean = '/' . ltrim($path, '/');
        if ($clean === '//') {
            $clean = '/';
        }
        return ($base !== '' ? $base : '') . $clean;
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        return app_url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('auth')) {
    function auth(): Auth
    {
        return Application::getInstance()->auth();
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        $old = Application::getInstance()->session()->getFlash('old', []);
        if (!is_array($old)) {
            return $default;
        }

        return isset($old[$key]) ? (string) $old[$key] : $default;
    }
}

if (!function_exists('validation_errors')) {
    /**
     * @return array<string, list<string>>
     */
    function validation_errors(): array
    {
        $errors = Application::getInstance()->session()->getFlash('errors', []);
        return is_array($errors) ? $errors : [];
    }
}

if (!function_exists('money')) {
    /**
     * Format decimal string or integer minor units cleanly as "25.00 DH" without PHP floats.
     */
    function money(string|int $amount, bool $withCurrency = true): string
    {
        if (is_int($amount)) {
            $neg = $amount < 0 ? '-' : '';
            $abs = abs($amount);
            $formatted = sprintf('%s%d.%02d', $neg, intdiv($abs, 100), $abs % 100);
        } else {
            $str = trim($amount);
            $neg = str_starts_with($str, '-') ? '-' : '';
            $unsigned = ltrim($str, '+-');
            [$whole, $frac] = array_pad(explode('.', $unsigned, 2), 2, '0');
            $whole = $whole === '' ? '0' : ltrim($whole, '0');
            if ($whole === '') {
                $whole = '0';
            }
            $fracPadded = str_pad(substr($frac, 0, 2), 2, '0');
            $formatted = $neg . $whole . '.' . $fracPadded;
        }

        return $withCurrency ? $formatted . ' DH' : $formatted;
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $utcDatetime, string $format = 'Y-m-d H:i'): string
    {
        if ($utcDatetime === null || trim($utcDatetime) === '') {
            return '';
        }

        $tzName = (string) (Application::getInstance()->config('app')['timezone'] ?? 'Africa/Casablanca');
        $dt = new DateTimeImmutable($utcDatetime, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone($tzName))->format($format);
    }
}
