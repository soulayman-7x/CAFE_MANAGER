<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductType: string
{
    case Drink = 'drink';
    case Food = 'food';
    case DirectSale = 'direct_sale';
    case Packaged = 'packaged';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
