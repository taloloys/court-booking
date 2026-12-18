<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingVerification = 'pending_verification';
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Pending Payment Verification',
            self::Confirmed => 'Confirmed',
            self::Waitlisted => 'Waitlisted',
            self::CheckedIn => 'Checked In',
            self::CheckedOut => 'Checked Out',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No-Show',
            self::Expired => 'Hold Expired',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PendingVerification, self::Waitlisted => 'waitlisted',
            self::Confirmed => 'confirmed',
            self::CheckedIn => 'checked_in',
            self::CheckedOut => 'checked_out',
            self::Cancelled, self::NoShow, self::Expired => 'cancelled',
        };
    }

    public function holdsSlotLock(): bool
    {
        return in_array($this, [self::PendingVerification, self::Confirmed, self::CheckedIn], true);
    }

    public function isSuccessful(): bool
    {
        return in_array($this, [self::Confirmed, self::CheckedIn, self::CheckedOut], true);
    }

    /**
     * @return array<int, self>
     */
    public static function successfulCases(): array
    {
        return [self::Confirmed, self::CheckedIn, self::CheckedOut];
    }

    /**
     * @return array<int, string>
     */
    public static function successfulValues(): array
    {
        return [
            self::Confirmed->value,
            self::CheckedIn->value,
            self::CheckedOut->value,
        ];
    }

    public function countsTowardDailyCap(): bool
    {
        return in_array($this, [self::PendingVerification, self::Confirmed, self::CheckedIn, self::Waitlisted], true);
    }
}
