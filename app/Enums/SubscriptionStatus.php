<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Trial => '30-Day Trial',
            self::Active => 'Active (₱700/mo)',
            self::PastDue => 'Past Due',
            self::Suspended => 'Suspended',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Trial => 'lime',
            self::Active => 'confirmed',
            self::PastDue => 'waitlisted',
            self::Suspended => 'cancelled',
        };
    }
}
