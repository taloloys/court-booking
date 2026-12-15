<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case GCash = 'gcash';
    case Maya = 'maya';
    case GoTyme = 'gotyme';
    case MariBank = 'maribank';
    case BankTransfer = 'bank_transfer';
    case OnSite = 'on_site';

    public function label(): string
    {
        return match ($this) {
            self::GCash => 'GCash QR (Direct)',
            self::Maya => 'Maya QR (Direct)',
            self::GoTyme => 'GoTyme Bank',
            self::MariBank => 'MariBank (SeaBank)',
            self::BankTransfer => 'Bank Transfer (InstaPay / PESONet)',
            self::OnSite => 'Pay On-Site',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::GCash => 'GCash',
            self::Maya => 'Maya',
            self::GoTyme => 'GoTyme',
            self::MariBank => 'MariBank',
            self::BankTransfer => 'Bank Transfer',
            self::OnSite => 'On-Site',
        };
    }

    public function requiresQrProof(): bool
    {
        return $this !== self::OnSite;
    }

    public function usesBankAccountNumber(): bool
    {
        return in_array($this, [self::GoTyme, self::MariBank, self::BankTransfer], true);
    }

    /**
     * Direct-to-owner online payment methods allowed for public self-service reservations.
     *
     * @return array<int, self>
     */
    public static function publicOnlineCases(): array
    {
        return [
            self::GCash,
            self::Maya,
            self::GoTyme,
            self::MariBank,
            self::BankTransfer,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function publicOnlineValues(): array
    {
        return array_map(static fn (self $method): string => $method->value, self::publicOnlineCases());
    }
}
