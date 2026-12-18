<?php

namespace App\Enums;

enum PricingModel: string
{
    case PerHour = 'per_hour';
    case PerTableConsumable = 'per_table_consumable';
    case ShortTime = 'short_time';
    case PerDay = 'per_day';
    case PerMonth = 'per_month';

    public function label(): string
    {
        return match ($this) {
            self::PerHour => 'Per Hour / Slot',
            self::PerTableConsumable => 'Per Table (Consumable)',
            self::ShortTime => 'Short-Time Packages',
            self::PerDay => 'Per Day / Night',
            self::PerMonth => 'Per Month',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PerHour => 'Per Hour',
            self::PerTableConsumable => 'Consumable',
            self::ShortTime => 'Short-Time',
            self::PerDay => 'Per Day',
            self::PerMonth => 'Monthly',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PerHour => 'Hourly or 30-min time slots (sports courts, salons, clinics, studios).',
            self::PerTableConsumable => 'Table deposit 100% consumable on food, coffee, or workspace orders.',
            self::ShortTime => 'Fixed 3, 6, 12, or 24-hour stay packages including cross-midnight locks.',
            self::PerDay => 'Check-in / check-out daily or overnight room stays with turnaround buffer.',
            self::PerMonth => '1 to 12 month room, bedspace, or apartment stays with extend & move-out.',
        };
    }

    public function isConsumable(): bool
    {
        return $this === self::PerTableConsumable;
    }

    public function isLodging(): bool
    {
        return in_array($this, [self::ShortTime, self::PerDay, self::PerMonth], true);
    }

    public function usesHourlyGrid(): bool
    {
        return in_array($this, [self::PerHour, self::PerTableConsumable], true);
    }

    public function defaultAdvanceBookingDays(): int
    {
        return match ($this) {
            self::PerHour, self::PerTableConsumable => 14,
            self::ShortTime => 60,
            self::PerDay => 180,
            self::PerMonth => 365,
        };
    }

    public function rateSuffix(?string $unitLabel = null): string
    {
        return match ($this) {
            self::PerHour => '/hr',
            self::PerTableConsumable => '/'.strtolower(trim((string) ($unitLabel ?: 'table'))).' · Consumable',
            self::ShortTime => ' package',
            self::PerDay => '/night',
            self::PerMonth => '/month',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * Sanitize an untrusted array of mode strings against valid enum values, preserving canonical order.
     *
     * @param  array<int, mixed>  $raw
     * @return array<int, string>
     */
    public static function sanitizeValues(array $raw): array
    {
        $valid = array_flip(self::values());
        $result = [];

        foreach ($raw as $v) {
            $str = (string) $v;
            if (isset($valid[$str]) && ! in_array($str, $result, true)) {
                $result[] = $str;
            }
        }

        return $result;
    }
}
