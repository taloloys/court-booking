<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case GCash = 'gcash';
    case Maya = 'maya';
    case OnSite = 'on_site';

    public function label(): string
    {
        return match ($this) {
            self::GCash => 'GCash QR (Direct)',
            self::Maya => 'Maya QR (Direct)',
            self::OnSite => 'Pay On-Site',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::GCash => 'GCash',
            self::Maya => 'Maya',
            self::OnSite => 'On-Site',
        };
    }

    public function requiresQrProof(): bool
    {
        return in_array($this, [self::GCash, self::Maya], true);
    }

    /**
     * Online e-wallet methods allowed for public self-service reservations.
     *
     * @return array<int, self>
     */
    public static function publicOnlineCases(): array
    {
        return [self::GCash, self::Maya];
    }
}
