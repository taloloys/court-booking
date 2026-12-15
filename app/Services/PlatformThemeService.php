<?php

namespace App\Services;

use App\Enums\ThemePreset;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class PlatformThemeService
{
    public const SETTING_KEY = 'public_landing_theme_preset';

    public const CACHE_KEY = 'platform.public_landing_theme_preset';

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function currentLandingPreset(): string
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_string($cached) && in_array($cached, ThemePreset::values(), true)) {
            return $cached;
        }

        if (! Schema::hasTable('platform_settings')) {
            return ThemePreset::Plum->value;
        }

        $value = PlatformSetting::query()->whereKey(self::SETTING_KEY)->value('value');
        $resolved = is_string($value) && in_array($value, ThemePreset::values(), true)
            ? $value
            : ThemePreset::Plum->value;

        Cache::forever(self::CACHE_KEY, $resolved);

        return $resolved;
    }

    public function updateLandingPreset(User $actor, string $preset): string
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can update the public landing page theme.');
        }

        $resolved = ThemePreset::tryFrom($preset);
        if ($resolved === null) {
            throw new InvalidArgumentException("Unsupported theme preset [{$preset}].");
        }

        $previous = $this->currentLandingPreset();

        DB::transaction(function () use ($actor, $resolved, $previous): void {
            PlatformSetting::query()->updateOrCreate(
                ['key' => self::SETTING_KEY],
                [
                    'value' => $resolved->value,
                    'updated_by_user_id' => $actor->id,
                ],
            );

            $this->auditLogger->log(
                user: $actor,
                business: null,
                action: 'platform.landing_theme_updated',
                subject: 'Public Landing Page Theme',
                oldValues: ['theme_preset' => $previous],
                newValues: ['theme_preset' => $resolved->value],
            );
        });

        Cache::forever(self::CACHE_KEY, $resolved->value);

        return $resolved->value;
    }
}
