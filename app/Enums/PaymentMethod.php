<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case GCash = 'gcash';
    case Maya = 'maya';
    case BankTransfer = 'bank_transfer';
    case OnSite = 'on_site';

    public function label(): string
    {
        return match ($this) {
            self::GCash => 'GCash (Direct Transfer)',
            self::Maya => 'Maya (Direct Transfer)',
            self::BankTransfer => 'Online Banking / Bank Transfer',
            self::OnSite => 'Pay On-Site',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::GCash => 'GCash',
            self::Maya => 'Maya',
            self::BankTransfer => 'Online Banking',
            self::OnSite => 'On-Site',
        };
    }

    public function requiresQrProof(): bool
    {
        return in_array($this, [self::GCash, self::Maya, self::BankTransfer], true);
    }
}
