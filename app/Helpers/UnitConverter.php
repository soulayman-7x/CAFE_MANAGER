<?php

declare(strict_types=1);

namespace App\Helpers;

use InvalidArgumentException;

/**
 * Exact arbitrary-precision unit converter using bcmath (no floats).
 */
final class UnitConverter
{
    private const CALC_SCALE = 8;

    /**
     * Convert quantity between two units using an explicit conversion factor map.
     *
     * @param array<string, string> $factorMap Map of "from_id:to_id" => decimal factor
     */
    public static function convert(string $quantity, int $fromUnitId, int $toUnitId, array $factorMap): string
    {
        $qty = Money::normalize($quantity, 3);
        if ($fromUnitId === $toUnitId) {
            return $qty;
        }

        $directKey = $fromUnitId . ':' . $toUnitId;
        if (isset($factorMap[$directKey])) {
            $raw = bcmul($qty, $factorMap[$directKey], self::CALC_SCALE);
            return Money::roundHalfUp($raw, 3);
        }

        $inverseKey = $toUnitId . ':' . $fromUnitId;
        if (isset($factorMap[$inverseKey]) && bccomp($factorMap[$inverseKey], '0', self::CALC_SCALE) > 0) {
            $raw = bcdiv($qty, $factorMap[$inverseKey], self::CALC_SCALE);
            return Money::roundHalfUp($raw, 3);
        }

        throw new InvalidArgumentException("No unit conversion defined between unit {$fromUnitId} and {$toUnitId}.");
    }

    /**
     * Convert quantity between known standard unit codes (kg<->g, l<->ml, unit<->unit).
     */
    public static function convertByCode(string $quantity, string $fromCode, string $toCode): string
    {
        $from = strtolower(trim($fromCode));
        $to = strtolower(trim($toCode));
        $qty = Money::normalize($quantity, 3);

        if ($from === $to) {
            return $qty;
        }

        $factors = [
            'kg:g' => '1000',
            'g:kg' => '0.001',
            'l:ml' => '1000',
            'ml:l' => '0.001',
        ];

        $key = $from . ':' . $to;
        if (!isset($factors[$key])) {
            throw new InvalidArgumentException("Incompatible unit codes: {$fromCode} -> {$toCode}.");
        }

        return Money::roundHalfUp(bcmul($qty, $factors[$key], self::CALC_SCALE), 3);
    }
}
