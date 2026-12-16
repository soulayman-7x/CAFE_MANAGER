<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testExactBcmathArithmeticAndHalfUpRounding(): void
    {
        // Classic float trap: 0.1 + 0.2
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('25.00', Money::mul('12.50', '2.000'));
        $this->assertSame('1.01', Money::roundHalfUp('1.005', 2));
        $this->assertSame('1.00', Money::roundHalfUp('1.004', 2));
        $this->assertSame('-1.01', Money::roundHalfUp('-1.005', 2));
        $this->assertSame('3.33', Money::div('10.00', '3.00'));
        $this->assertSame('2.50', Money::percent('25.00', '10.00'));
    }

    public function testRejectsInvalidOrZeroDivision(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::div('10.00', '0');
    }
}
