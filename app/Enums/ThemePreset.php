<?php

namespace App\Enums;

enum ThemePreset: string
{
    case Plum = 'plum';
    case Champagne = 'champagne';
    case Gold = 'gold';
    case Sapphire = 'sapphire';
    case Emerald = 'emerald';
    case Burgundy = 'burgundy';
    case Buttercream = 'buttercream';
    case Lemon = 'lemon';
    case Vanilla = 'vanilla';

    public function label(): string
    {
        return match ($this) {
            self::Plum => 'Deep & Light Plum',
            self::Champagne => 'Rose Champagne',
            self::Gold => 'Warm Champagne Gold',
            self::Sapphire => 'Velvet Sapphire',
            self::Emerald => 'Forest Emerald',
            self::Burgundy => 'Velvet Burgundy',
            self::Buttercream => 'Sunlit Buttercream & Honey',
            self::Lemon => 'Fresh Lemon & Charcoal',
            self::Vanilla => 'Soft Vanilla & Goldenrod',
        };
    }

    public function tagline(): string
    {
        return match ($this) {
            self::Plum => 'Royal plum & soft orchid mist',
            self::Champagne => 'Terracotta rose (#A67564) & blush',
            self::Gold => 'Burnished bronze & warm alabaster',
            self::Sapphire => 'Ocean sapphire & velvet navy',
            self::Emerald => 'Botanical jade & soft sage',
            self::Burgundy => 'Rich wineberry & pale rose',
            self::Buttercream => 'Warm sunlit cream & honey yellow',
            self::Lemon => 'Crisp alabaster & bright lemon yellow',
            self::Vanilla => 'Soft vanilla cream & warm goldenrod',
        };
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    public function swatches(): array
    {
        return match ($this) {
            self::Plum => ['#170C1B', '#7E3F7D', '#E2BBE6'],
            self::Champagne => ['#1B1412', '#A67564', '#E8C5B8'],
            self::Gold => ['#1A1511', '#9E7138', '#E7CFA3'],
            self::Sapphire => ['#0F1A2E', '#1D6FE2', '#6CE5D5'],
            self::Emerald => ['#0E1E19', '#1F7A5C', '#8CE0C2'],
            self::Burgundy => ['#1D0C12', '#9F2D46', '#F2B4C2'],
            self::Buttercream => ['#FEF3C7', '#F5B800', '#1F1A14'],
            self::Lemon => ['#FEF9C3', '#FACC15', '#18181B'],
            self::Vanilla => ['#F6E7BE', '#D99B07', '#262018'],
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $preset): string => $preset->value, self::cases());
    }
}
