<?php

namespace App\Enums;

enum PaymentDenialReason: string
{
    case PaymentNotReceived = 'payment_not_received';
    case WrongAmount = 'wrong_amount';
    case InvalidReceipt = 'invalid_receipt';
    case DuplicateReference = 'duplicate_reference';
    case SlotUnavailable = 'slot_unavailable';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PaymentNotReceived => 'Payment not received in GCash/Maya',
            self::WrongAmount => 'Wrong or insufficient amount paid',
            self::InvalidReceipt => 'Invalid, blurry, or edited receipt screenshot',
            self::DuplicateReference => 'Duplicate or mismatched reference number',
            self::SlotUnavailable => 'Slot unavailable / maintenance / weather',
            self::Other => 'Other — specify below',
        };
    }

    public static function compose(self $reason, ?string $customNote = null): string
    {
        $cleanNote = trim((string) $customNote);

        if ($reason === self::Other) {
            return $cleanNote !== '' ? $cleanNote : 'Payment verification rejected by business owner';
        }

        return $cleanNote !== ''
            ? "{$reason->label()} — {$cleanNote}"
            : $reason->label();
    }
}
