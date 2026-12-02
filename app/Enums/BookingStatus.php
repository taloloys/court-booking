<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case CheckedIn = 'checked_in';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmed',
            self::Waitlisted => 'Waitlisted',
            self::CheckedIn => 'Checked In',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No-Show',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Confirmed => 'confirmed',
            self::Waitlisted => 'waitlisted',
            self::CheckedIn => 'checked_in',
            self::Cancelled, self::NoShow => 'cancelled',
        };
    }

    public function holdsSlotLock(): bool
    {
        return in_array($this, [self::Confirmed, self::CheckedIn], true);
    }

    public function countsTowardDailyCap(): bool
    {
        return in_array($this, [self::Confirmed, self::CheckedIn, self::Waitlisted], true);
    }
}
