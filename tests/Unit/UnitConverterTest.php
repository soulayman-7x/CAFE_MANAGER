<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\UnitConverter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UnitConverterTest extends TestCase
{
    public function testConvertsExactDecimalQuantitiesBetweenUnits(): void
    {
        $map = [
            '2:1' => '1000.000000', // kg -> g
            '4:3' => '1000.000000', // l -> ml
        ];

        $this->assertSame('10000.000', UnitConverter::convert('10.000', 2, 1, $map));
        $this->assertSame('0.018', UnitConverter::convert('18.000', 1, 2, $map));
        $this->assertSame('150.000', UnitConverter::convert('0.150', 4, 3, $map));
        $this->assertSame('5.000', UnitConverter::convert('5.000', 5, 5, $map));

        $this->assertSame('18.000', UnitConverter::convertByCode('0.018', 'kg', 'g'));
        $this->assertSame('0.150', UnitConverter::convertByCode('150', 'ml', 'l'));
    }

    public function testRejectsIncompatibleUnitConversion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UnitConverter::convert('1.000', 1, 3, ['2:1' => '1000.000000']);
    }
}
