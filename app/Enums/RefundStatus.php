<?php

namespace App\Enums;

enum RefundStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Refund Requested',
            self::Approved => 'Refunded by Owner',
            self::Rejected => 'Refund Declined',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Requested => 'pending_verification',
            self::Approved => 'cancelled',
            self::Rejected => 'default',
        };
    }
}
