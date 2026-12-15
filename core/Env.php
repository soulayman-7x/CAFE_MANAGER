<?php

declare(strict_types=1);

namespace Core;

/**
 * Lightweight .env file loader with typed accessors.
 */
final class Env
{
    private static bool $loaded = false;

    public static function load(string $filePath, bool $overwrite = false): void
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (str_starts_with($trimmed, 'export ')) {
                $trimmed = trim(substr($trimmed, 7));
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            $rawValue = trim(substr($trimmed, $eqPos + 1));

            if ($key === '' || !preg_match('/^[A-Z0-9_]+$/i', $key)) {
                continue;
            }

            $value = self::parseValue($rawValue);

            if (!$overwrite && (array_key_exists($key, $_ENV) || getenv($key) !== false)) {
                continue;
            }

            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv($key . '=' . $value);
        }

        self::$loaded = true;
    }

    public static function isLoaded(): bool
    {
        return self::$loaded;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        $val = getenv($key);
        if ($val !== false) {
            return $val;
        }

        return $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $val = self::get($key);
        if ($val === null || $val === '') {
            return $default;
        }

        if (is_bool($val)) {
            return $val;
        }

        return match (strtolower(trim((string) $val))) {
            '1', 'true', 'yes', 'on' => true,
            '0', 'false', 'no', 'off' => false,
            default => $default,
        };
    }

    public static function int(string $key, int $default = 0): int
    {
        $val = self::get($key);
        if ($val === null || $val === '' || !is_numeric($val)) {
            return $default;
        }

        return (int) $val;
    }

    private static function parseValue(string $rawValue): string
    {
        if ($rawValue === '') {
            return '';
        }

        $firstChar = $rawValue[0];
        if ($firstChar === '"' || $firstChar === "'") {
            $closingPos = self::findClosingQuote($rawValue, $firstChar);
            if ($closingPos !== null) {
                $inner = substr($rawValue, 1, $closingPos - 1);
                return $firstChar === '"'
                    ? str_replace(['\\n', '\\r', '\\t', '\\"'], ["\n", "\r", "\t", '"'], $inner)
                    : $inner;
            }
        }

        $hashPos = strpos($rawValue, ' #');
        if ($hashPos !== false) {
            $rawValue = substr($rawValue, 0, $hashPos);
        }

        return trim($rawValue);
    }

    private static function findClosingQuote(string $value, string $quote): ?int
    {
        $len = strlen($value);
        for ($i = 1; $i < $len; $i++) {
            if ($value[$i] === $quote && ($quote === "'" || $value[$i - 1] !== '\\')) {
                return $i;
            }
        }

        return null;
    }
}
