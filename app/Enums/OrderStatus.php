<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Open = 'open';
    case Held = 'held';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function isMutableItems(): bool
    {
        return in_array($this, [self::Open, self::Held], true);
    }

    public function isActiveTableOccupancy(): bool
    {
        return in_array($this, [self::Open, self::Held, self::Confirmed], true);
    }
}
