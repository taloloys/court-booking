<?php

namespace App\Enums;

enum PricingModel: string
{
    case PerHour = 'per_hour';
    case PerTableConsumable = 'per_table_consumable';

    public function label(): string
    {
        return match ($this) {
            self::PerHour => 'Per Hour / Slot',
            self::PerTableConsumable => 'Per Table (Consumable)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PerHour => 'Per Hour',
            self::PerTableConsumable => 'Consumable',
        };
    }

    public function isConsumable(): bool
    {
        return $this === self::PerTableConsumable;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
