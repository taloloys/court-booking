<?php

namespace App\Support;

class PhoneNormalizer
{
    public static function normalize(string $phone): string
    {
        $trimmed = trim($phone);

        if (strtoupper($trimmed) === 'WALK-IN') {
            return 'WALK-IN';
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return '';
        }

        // Convert Philippine +639XXXXXXXXX or 639XXXXXXXXX to canonical 09XXXXXXXXX
        if (strlen($digits) === 12 && str_starts_with($digits, '639')) {
            return '0'.substr($digits, 2);
        }

        // Convert 10-digit 9XXXXXXXXX to canonical 09XXXXXXXXX
        if (strlen($digits) === 10 && str_starts_with($digits, '9') && ! $hasPlus) {
            return '0'.$digits;
        }

        return $digits;
    }

    public static function isValid(string $phone): bool
    {
        $trimmed = trim($phone);

        // Strictly enforce 11-digit Philippine mobile numbers starting with 09 (digits only)
        return preg_match('/^09\d{9}$/', $trimmed) === 1;
    }

    public static function format(string $phone): string
    {
        $normalized = self::normalize($phone);

        if (preg_match('/^09\d{9}$/', $normalized) === 1) {
            return substr($normalized, 0, 4).' '.substr($normalized, 4, 3).' '.substr($normalized, 7, 4);
        }

        return $phone;
    }
}
