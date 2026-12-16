<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Money;
use InvalidArgumentException;

/**
 * Pure server-side pricing, discount allocation, and tax (inclusive/exclusive) calculator.
 */
final class PricingService
{
    /**
     * Calculate exact line and order totals without floats.
     *
     * @param list<array{
     *   id?: int|string,
     *   unit_price: string,
     *   addons_unit_sum?: string,
     *   quantity: string,
     *   line_discount?: string,
     *   tax_rate?: string
     * }> $items
     * @return array{
     *   subtotal: string,
     *   line_discount_total: string,
     *   order_discount_amount: string,
     *   discount_total: string,
     *   tax_amount: string,
     *   total: string,
     *   tax_enabled: bool,
     *   tax_mode: string,
     *   lines: list<array{
     *     gross: string,
     *     line_discount: string,
     *     after_line_discount: string,
     *     order_discount_share: string,
     *     tax_rate: string,
     *     tax_amount: string,
     *     total: string
     *   }>
     * }
     */
    public function calculate(
        array $items,
        bool $taxEnabled = true,
        string $taxMode = 'inclusive',
        string $orderDiscountPercent = '0.00',
        string $orderDiscountFixed = '0.00',
    ): array {
        if (!in_array($taxMode, ['inclusive', 'exclusive'], true)) {
            throw new InvalidArgumentException("Unsupported tax mode: {$taxMode}");
        }

        $subtotal = '0.00';
        $lineDiscountTotal = '0.00';
        $afterLineSum = '0.00';
        $preparedLines = [];

        foreach ($items as $item) {
            $unitPrice = Money::normalize((string) $item['unit_price'], 2);
            $addonsUnit = Money::normalize((string) ($item['addons_unit_sum'] ?? '0.00'), 2);
            $qty = Money::normalize((string) $item['quantity'], 3);

            if (Money::cmp($unitPrice, '0.00', 2) < 0 || Money::cmp($addonsUnit, '0.00', 2) < 0 || Money::cmp($qty, '0.000', 3) <= 0) {
                throw new InvalidArgumentException('Item unit price, add-ons, and quantity must be valid non-negative/positive decimals.');
            }

            $effectiveUnit = Money::add($unitPrice, $addonsUnit, 2);
            $gross = Money::mul($effectiveUnit, $qty, 2);

            $lineDisc = Money::normalize((string) ($item['line_discount'] ?? '0.00'), 2);
            if (Money::cmp($lineDisc, '0.00', 2) < 0) {
                throw new InvalidArgumentException('Line discount cannot be negative.');
            }
            if (Money::cmp($lineDisc, $gross, 2) > 0) {
                $lineDisc = $gross;
            }

            $afterLine = Money::sub($gross, $lineDisc, 2);
            $rate = $taxEnabled ? Money::normalize((string) ($item['tax_rate'] ?? '0.00'), 2) : '0.00';

            $subtotal = Money::add($subtotal, $gross, 2);
            $lineDiscountTotal = Money::add($lineDiscountTotal, $lineDisc, 2);
            $afterLineSum = Money::add($afterLineSum, $afterLine, 2);

            $preparedLines[] = [
                'gross' => $gross,
                'line_discount' => $lineDisc,
                'after_line_discount' => $afterLine,
                'tax_rate' => $rate,
            ];
        }

        $pct = Money::normalize($orderDiscountPercent, 2);
        $fixed = Money::normalize($orderDiscountFixed, 2);
        if (Money::cmp($pct, '0.00', 2) < 0 || Money::cmp($pct, '100.00', 2) > 0 || Money::cmp($fixed, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Invalid order discount parameters.');
        }

        $orderDiscountAmount = '0.00';
        if (Money::isPositive($afterLineSum, 2)) {
            if (Money::isPositive($pct, 2)) {
                $orderDiscountAmount = Money::percent($afterLineSum, $pct, 2);
            } elseif (Money::isPositive($fixed, 2)) {
                $orderDiscountAmount = Money::min($fixed, $afterLineSum, 2);
            }
        }

        $shares = $this->allocateProportional($preparedLines, $afterLineSum, $orderDiscountAmount);

        $taxTotal = '0.00';
        $grandTotal = '0.00';
        $finalLines = [];

        foreach ($preparedLines as $idx => $line) {
            $share = $shares[$idx] ?? '0.00';
            $baseAmount = Money::sub($line['after_line_discount'], $share, 2);
            $rate = $line['tax_rate'];

            if (!$taxEnabled || Money::cmp($rate, '0.00', 2) <= 0 || Money::cmp($baseAmount, '0.00', 2) <= 0) {
                $lineTax = '0.00';
                $lineTotal = $baseAmount;
            } elseif ($taxMode === 'inclusive') {
                // Tax included in price: net = base / (1 + rate/100), tax = base - net
                $divisor = bcadd('1.000000', bcdiv($rate, '100', 6), 6);
                $net = Money::roundHalfUp(bcdiv($baseAmount, $divisor, 8), 2);
                $lineTax = Money::sub($baseAmount, $net, 2);
                $lineTotal = $baseAmount;
            } else {
                // Exclusive: tax added on top of net base
                $lineTax = Money::percent($baseAmount, $rate, 2);
                $lineTotal = Money::add($baseAmount, $lineTax, 2);
            }

            $taxTotal = Money::add($taxTotal, $lineTax, 2);
            $grandTotal = Money::add($grandTotal, $lineTotal, 2);

            $finalLines[] = [
                'gross' => $line['gross'],
                'line_discount' => $line['line_discount'],
                'after_line_discount' => $line['after_line_discount'],
                'order_discount_share' => $share,
                'tax_rate' => $rate,
                'tax_amount' => $lineTax,
                'total' => $lineTotal,
            ];
        }

        return [
            'subtotal' => $subtotal,
            'line_discount_total' => $lineDiscountTotal,
            'order_discount_amount' => $orderDiscountAmount,
            'discount_total' => Money::add($lineDiscountTotal, $orderDiscountAmount, 2),
            'tax_amount' => $taxTotal,
            'total' => $grandTotal,
            'tax_enabled' => $taxEnabled,
            'tax_mode' => $taxMode,
            'lines' => $finalLines,
        ];
    }

    /**
     * Proportionally allocate order-level discount across lines with exact cent reconciliation.
     *
     * @param list<array{after_line_discount: string}> $lines
     * @return list<string>
     */
    private function allocateProportional(array $lines, string $totalBase, string $discountAmount): array
    {
        $count = count($lines);
        if ($count === 0) {
            return [];
        }

        $shares = array_fill(0, $count, '0.00');
        if (!Money::isPositive($discountAmount, 2) || !Money::isPositive($totalBase, 2)) {
            return $shares;
        }

        $allocated = '0.00';
        $largestIdx = 0;
        $largestVal = '0.00';

        foreach ($lines as $idx => $line) {
            $base = $line['after_line_discount'];
            if (Money::cmp($base, $largestVal, 2) > 0) {
                $largestVal = $base;
                $largestIdx = $idx;
            }
            $rawShare = bcdiv(bcmul($base, $discountAmount, 6), $totalBase, 6);
            $roundedShare = Money::roundHalfUp($rawShare, 2);
            if (Money::cmp($roundedShare, $base, 2) > 0) {
                $roundedShare = $base;
            }
            $shares[$idx] = $roundedShare;
            $allocated = Money::add($allocated, $roundedShare, 2);
        }

        $diff = Money::sub($discountAmount, $allocated, 2);
        if (Money::cmp($diff, '0.00', 2) !== 0) {
            $adjusted = Money::add($shares[$largestIdx], $diff, 2);
            if (Money::cmp($adjusted, '0.00', 2) >= 0 && Money::cmp($adjusted, $lines[$largestIdx]['after_line_discount'], 2) <= 0) {
                $shares[$largestIdx] = $adjusted;
            }
        }

        return $shares;
    }
}
