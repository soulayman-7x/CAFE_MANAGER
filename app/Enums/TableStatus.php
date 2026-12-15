<?php

declare(strict_types=1);

namespace App\Enums;

enum TableStatus: string
{
    case Available = 'available';
    case Occupied = 'occupied';
    case Reserved = 'reserved';
    case Cleaning = 'cleaning';

    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return false;
        }

        return match ($this) {
            self::Available => in_array($target, [self::Occupied, self::Reserved], true),
            self::Reserved => in_array($target, [self::Occupied, self::Available], true),
            self::Occupied => in_array($target, [self::Cleaning, self::Available], true),
            self::Cleaning => $target === self::Available,
        };
    }

    /**
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Available => [self::Occupied, self::Reserved],
            self::Reserved => [self::Occupied, self::Available],
            self::Occupied => [self::Cleaning, self::Available],
            self::Cleaning => [self::Available],
        };
    }
}
