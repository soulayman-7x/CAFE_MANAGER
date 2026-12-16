<?php

declare(strict_types=1);

namespace App\Helpers;

use InvalidArgumentException;

/**
 * Exact arbitrary-precision decimal arithmetic helper using bcmath (never PHP floats).
 */
final class Money
{
    private const CALC_SCALE = 6;

    public static function normalize(string|int $value, int $scale = 2): string
    {
        if (is_int($value)) {
            $base = (string) $value;
            return $scale > 0 ? $base . '.' . str_repeat('0', $scale) : $base;
        }

        $clean = trim($value);
        if (!preg_match('/^[+-]?\d+(\.\d+)?$/', $clean)) {
            throw new InvalidArgumentException("Invalid decimal value: {$value}");
        }

        return self::roundHalfUp($clean, $scale);
    }

    public static function add(string $a, string $b, int $scale = 2): string
    {
        return self::roundHalfUp(bcadd(self::raw($a), self::raw($b), self::CALC_SCALE), $scale);
    }

    public static function sub(string $a, string $b, int $scale = 2): string
    {
        return self::roundHalfUp(bcsub(self::raw($a), self::raw($b), self::CALC_SCALE), $scale);
    }

    public static function mul(string $a, string $b, int $scale = 2): string
    {
        return self::roundHalfUp(bcmul(self::raw($a), self::raw($b), self::CALC_SCALE), $scale);
    }

    public static function div(string $a, string $b, int $scale = 2): string
    {
        $divisor = self::raw($b);
        if (bccomp($divisor, '0', self::CALC_SCALE) === 0) {
            throw new InvalidArgumentException('Division by zero in Money::div.');
        }

        return self::roundHalfUp(bcdiv(self::raw($a), $divisor, self::CALC_SCALE + 2), $scale);
    }

    public static function cmp(string $a, string $b, int $scale = 2): int
    {
        return bccomp(self::normalize($a, $scale), self::normalize($b, $scale), $scale);
    }

    public static function isPositive(string $a, int $scale = 2): bool
    {
        return self::cmp($a, '0', $scale) > 0;
    }

    public static function isNegative(string $a, int $scale = 2): bool
    {
        return self::cmp($a, '0', $scale) < 0;
    }

    public static function min(string $a, string $b, int $scale = 2): string
    {
        return self::cmp($a, $b, $scale) <= 0 ? self::normalize($a, $scale) : self::normalize($b, $scale);
    }

    public static function max(string $a, string $b, int $scale = 2): string
    {
        return self::cmp($a, $b, $scale) >= 0 ? self::normalize($a, $scale) : self::normalize($b, $scale);
    }

    public static function percent(string $amount, string $percent, int $scale = 2): string
    {
        $raw = bcdiv(bcmul(self::raw($amount), self::raw($percent), self::CALC_SCALE + 2), '100', self::CALC_SCALE + 2);
        return self::roundHalfUp($raw, $scale);
    }

    public static function roundHalfUp(string $value, int $scale = 2): string
    {
        $clean = self::raw($value);
        $negative = str_starts_with($clean, '-');
        $abs = ltrim($clean, '+-');

        if ($scale <= 0) {
            $rounded = bcadd($abs, '0.5', 0);
            if ($rounded === '0') {
                return '0';
            }
            return ($negative ? '-' : '') . $rounded;
        }

        $increment = '0.' . str_repeat('0', $scale) . '5';
        $sum = bcadd($abs, $increment, $scale + 1);
        $truncated = bcadd($sum, '0', $scale);

        if (bccomp($truncated, '0', $scale) === 0) {
            return '0.' . str_repeat('0', $scale);
        }

        return ($negative ? '-' : '') . $truncated;
    }

    private static function raw(string $value): string
    {
        $clean = trim($value);
        if (!preg_match('/^[+-]?\d+(\.\d+)?$/', $clean)) {
            throw new InvalidArgumentException("Invalid decimal value: {$value}");
        }
        return ltrim($clean, '+');
    }
}
