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

        // Strictly reject letters or unexpected symbols; allow digits with optional formatting (+, spaces, hyphens)
        if ($trimmed === '' || preg_match('/^\+?[\d\s-]+$/', $trimmed) !== 1) {
            return false;
        }

        $normalized = self::normalize($trimmed);

        if (preg_match('/^09\d{9}$/', $normalized) === 1) {
            return true;
        }

        return preg_match('/^\d{10,13}$/', $normalized) === 1;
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
