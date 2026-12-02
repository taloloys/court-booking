<?php

namespace App\Enums;

enum BookingType: string
{
    case Hourly = 'hourly';
    case OpenPlay = 'open_play';
    case Tournament = 'tournament';
    case WalkIn = 'walk_in';

    public function label(): string
    {
        return match ($this) {
            self::Hourly => 'Hourly Booking',
            self::OpenPlay => 'Open Play',
            self::Tournament => 'Tournament',
            self::WalkIn => 'Walk-In Block',
        };
    }
}
