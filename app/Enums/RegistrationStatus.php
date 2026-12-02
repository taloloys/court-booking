<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Registered = 'registered';
    case Waitlist = 'waitlist';
    case CheckedIn = 'checked_in';
    case OnCourt = 'on_court';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered',
            self::Waitlist => 'Waitlist',
            self::CheckedIn => 'Checked In',
            self::OnCourt => 'On Court',
            self::Cancelled => 'Cancelled',
        };
    }
}
