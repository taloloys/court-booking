<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Registered = 'registered';
    case Waitlist = 'waitlist';
    case CheckedIn = 'checked_in';
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered',
            self::Waitlist => 'Waitlist',
            self::CheckedIn => 'Checked In',
            self::Active => 'Active',
            self::Cancelled => 'Cancelled',
        };
    }
}
