<?php

namespace App\Models;

use App\Enums\PricingModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'summary',
    'default_unit_label',
    'default_session_label',
    'default_group_sessions_enabled',
    'default_booking_modes',
    'search_keywords',
    'sort_order',
    'is_active',
    'show_in_showcase',
])]
class BusinessCategory extends Model
{
    protected function casts(): array
    {
        return [
            'default_group_sessions_enabled' => 'boolean',
            'default_booking_modes' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'show_in_showcase' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeShowcase(Builder $query): Builder
    {
        return $query->active()->where('show_in_showcase', true)->ordered();
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'business_category_id');
    }

    public function partnerApplications(): HasMany
    {
        return $this->hasMany(PartnerApplication::class, 'business_category_id');
    }

    public function label(): string
    {
        return $this->name;
    }

    public function defaultUnitLabel(): string
    {
        return $this->default_unit_label ?: 'Unit';
    }

    public function defaultSessionLabel(): string
    {
        return $this->default_session_label ?: 'Group Session';
    }

    /**
     * Open Play / drop-in court rotations are restricted to Sports & Courts categories.
     */
    public function supportsOpenPlay(): bool
    {
        return $this->slug === 'sports_court' || (bool) $this->default_group_sessions_enabled;
    }

    /**
     * @return array<int, string>
     */
    public function defaultBookingModes(): array
    {
        $raw = $this->default_booking_modes;
        if (is_array($raw)) {
            $sanitized = PricingModel::sanitizeValues($raw);
            if ($sanitized !== []) {
                return $sanitized;
            }
        }

        return match ($this->slug) {
            'pension_house' => [
                PricingModel::ShortTime->value,
                PricingModel::PerDay->value,
                PricingModel::PerMonth->value,
            ],
            'coffee_shop', 'study_hub' => [PricingModel::PerTableConsumable->value],
            default => [PricingModel::PerHour->value],
        };
    }

    public function primaryDefaultPricingModel(): PricingModel
    {
        $modes = $this->defaultBookingModes();

        return PricingModel::tryFrom($modes[0] ?? '') ?? PricingModel::PerHour;
    }

    public function hasLodgingDefaultModes(): bool
    {
        foreach ($this->defaultBookingModes() as $mode) {
            if (PricingModel::tryFrom($mode)?->isLodging() === true) {
                return true;
            }
        }

        return false;
    }

    public function defaultMaxAdvanceBookingDays(): int
    {
        $maxDays = 14;

        foreach ($this->defaultBookingModes() as $mode) {
            $days = PricingModel::tryFrom($mode)?->defaultAdvanceBookingDays();
            if ($days !== null && $days > $maxDays) {
                $maxDays = $days;
            }
        }

        return $maxDays;
    }
}
