<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PricingService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PricingServiceTest extends TestCase
{
    private PricingService $pricing;

    protected function setUp(): void
    {
        $this->pricing = new PricingService();
    }

    public function testInclusiveTaxCalculationWithAddonsAndQuantity(): void
    {
        // 2x Cappuccino Medium (20.00) + Almond Milk (5.00) => 25.00 * 2 = 50.00 DH TTC at 10%
        $result = $this->pricing->calculate([
            [
                'unit_price' => '20.00',
                'addons_unit_sum' => '5.00',
                'quantity' => '2.000',
                'tax_rate' => '10.00',
            ],
        ], true, 'inclusive');

        // Net = 50 / 1.10 = 45.4545 -> 45.45, Tax = 50.00 - 45.45 = 4.55, Total = 50.00
        $this->assertSame('50.00', $result['subtotal']);
        $this->assertSame('0.00', $result['discount_total']);
        $this->assertSame('4.55', $result['tax_amount']);
        $this->assertSame('50.00', $result['total']);
    }

    public function testExclusiveTaxCalculationWithLineAndOrderDiscounts(): void
    {
        // Line 1: 2 x 15.00 = 30.00, line_discount 5.00 => 25.00
        // Line 2: 1 x 25.00 = 25.00 => 25.00
        // Total after line discount = 50.00; 10% order discount = 5.00 (2.50 each)
        // Line 1 taxable = 22.50 @ 20% = 4.50 -> 27.00
        // Line 2 taxable = 22.50 @ 10% = 2.25 -> 24.75
        $result = $this->pricing->calculate([
            [
                'unit_price' => '15.00',
                'quantity' => '2.000',
                'line_discount' => '5.00',
                'tax_rate' => '20.00',
            ],
            [
                'unit_price' => '25.00',
                'quantity' => '1.000',
                'tax_rate' => '10.00',
            ],
        ], true, 'exclusive', '10.00');

        $this->assertSame('55.00', $result['subtotal']);
        $this->assertSame('5.00', $result['line_discount_total']);
        $this->assertSame('5.00', $result['order_discount_amount']);
        $this->assertSame('10.00', $result['discount_total']);
        $this->assertSame('6.75', $result['tax_amount']);
        $this->assertSame('51.75', $result['total']);
    }

    public function testTaxDisabledYieldsZeroTaxAndPennyAllocationReconciles(): void
    {
        // 3 equal lines of 10.00 with fixed 10.00 discount -> shares must sum exactly to 10.00
        $result = $this->pricing->calculate([
            ['unit_price' => '10.00', 'quantity' => '1.000', 'tax_rate' => '20.00'],
            ['unit_price' => '10.00', 'quantity' => '1.000', 'tax_rate' => '20.00'],
            ['unit_price' => '10.00', 'quantity' => '1.000', 'tax_rate' => '20.00'],
        ], false, 'exclusive', '0.00', '10.00');

        $this->assertSame('30.00', $result['subtotal']);
        $this->assertSame('10.00', $result['order_discount_amount']);
        $this->assertSame('0.00', $result['tax_amount']);
        $this->assertSame('20.00', $result['total']);
    }

    public function testClampsExcessiveDiscountsAndHandlesEmptyCart(): void
    {
        $empty = $this->pricing->calculate([], true, 'inclusive');
        $this->assertSame('0.00', $empty['total']);

        $clamped = $this->pricing->calculate([
            ['unit_price' => '15.00', 'quantity' => '1.000', 'line_discount' => '50.00', 'tax_rate' => '10.00'],
        ], true, 'inclusive');
        $this->assertSame('15.00', $clamped['line_discount_total']);
        $this->assertSame('0.00', $clamped['total']);
    }

    public function testRejectsNegativeDiscount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->calculate([
            ['unit_price' => '10.00', 'quantity' => '1.000', 'line_discount' => '-1.00'],
        ]);
    }
}
