<?php

namespace App\Enums;

enum BookingType: string
{
    case Standard = 'standard';
    case GroupSession = 'group_session';
    case EventBlock = 'event_block';
    case WalkIn = 'walk_in';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard Reservation',
            self::GroupSession => 'Group Session',
            self::EventBlock => 'Event Block',
            self::WalkIn => 'Walk-In Block',
        };
    }
}
