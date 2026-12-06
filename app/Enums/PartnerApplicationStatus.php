<?php

namespace App\Enums;

enum PartnerApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending Review',
            self::Approved => 'Approved',
            self::Rejected => 'Declined',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Pending => 'waitlisted',
            self::Approved => 'confirmed',
            self::Rejected => 'cancelled',
        };
    }
}
