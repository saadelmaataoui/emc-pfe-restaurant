<?php

namespace App\Enum;

enum Unit: string
{
    case KG = 'kg';
    case G = 'g';
    case L = 'l';
    case ML = 'ml';
    case PIECE = 'piece';

    public function family(): string
    {
        return match ($this) {
            self::KG, self::G => 'mass',
            self::L, self::ML => 'volume',
            self::PIECE => 'unit',
        };
    }

    public function toBaseFactor(): float
    {
        return match ($this) {
            self::KG, self::L => 1000.0,
            self::G, self::ML, self::PIECE => 1.0,
        };
    }
}