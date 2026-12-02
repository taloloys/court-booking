<?php

namespace App\Enums;

enum CourtEnvironment: string
{
    case Indoor = 'indoor';
    case Outdoor = 'outdoor';

    public function label(): string
    {
        return match ($this) {
            self::Indoor => 'Indoor',
            self::Outdoor => 'Outdoor',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Indoor => 'lime',
            self::Outdoor => 'confirmed',
        };
    }
}
