<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryItemType: string
{
    case Raw = 'raw';
    case Finished = 'finished';
    case Direct = 'direct';
    case Packaging = 'packaging';
    case Supplies = 'supplies';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
