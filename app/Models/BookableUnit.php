<?php

namespace App\Models;

use App\Enums\PricingModel;
use App\Enums\RoomType;
use Database\Factories\BookableUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_id',
    'name',
    'description',
    'room_type',
    'rate',
    'pricing_model',
    'enabled_booking_modes',
    'allow_half_hour',
    'half_hour_rate',
    'daily_rate',
    'monthly_rate',
    'slot_duration_minutes',
    'capacity',
    'metadata',
    'is_active',
])]
class BookableUnit extends Model
{
    /** @use HasFactory<BookableUnitFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rate' => 'float',
            'room_type' => RoomType::class,
            'pricing_model' => PricingModel::class,
            'enabled_booking_modes' => 'array',
            'allow_half_hour' => 'boolean',
            'half_hour_rate' => 'float',
            'daily_rate' => 'float',
            'monthly_rate' => 'float',
            'slot_duration_minutes' => 'integer',
            'capacity' => 'integer',
            'metadata' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function bookingSlots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function groupSessions(): HasMany
    {
        return $this->hasMany(GroupSession::class);
    }

    public function ratePackages(): HasMany
    {
        return $this->hasMany(UnitRatePackage::class)->ordered();
    }

    public function activeRatePackages(): HasMany
    {
        return $this->hasMany(UnitRatePackage::class)->active()->ordered();
    }

    public function effectiveDailyRate(): ?float
    {
        if ($this->pricing_model === PricingModel::PerDay) {
            return round((float) $this->rate, 2);
        }

        if ($this->daily_rate !== null && $this->daily_rate >= 0) {
            return round((float) $this->daily_rate, 2);
        }

        return null;
    }

    public function effectiveMonthlyRate(): ?float
    {
        if ($this->pricing_model === PricingModel::PerMonth) {
            return round((float) $this->rate, 2);
        }

        if ($this->monthly_rate !== null && $this->monthly_rate >= 0) {
            return round((float) $this->monthly_rate, 2);
        }

        return null;
    }

    /**
     * Explicit per-unit enabled booking modes, or backward-compatible inferred modes.
     *
     * @return array<int, string>
     */
    public function enabledBookingModes(): array
    {
        if (is_array($this->enabled_booking_modes) && $this->enabled_booking_modes !== []) {
            $sanitized = PricingModel::sanitizeValues($this->enabled_booking_modes);
            if ($sanitized !== []) {
                return $sanitized;
            }
        }

        $inferred = [($this->pricing_model ?? PricingModel::PerHour)->value];

        if ($this->daily_rate !== null && $this->daily_rate >= 0) {
            $inferred[] = PricingModel::PerDay->value;
        }
        if ($this->monthly_rate !== null && $this->monthly_rate >= 0) {
            $inferred[] = PricingModel::PerMonth->value;
        }
        $packages = $this->relationLoaded('activeRatePackages')
            ? $this->activeRatePackages
            : $this->activeRatePackages()->get();
        if ($packages->isNotEmpty()) {
            $inferred[] = PricingModel::ShortTime->value;
        }

        return PricingModel::sanitizeValues($inferred);
    }

    public function supportsMode(PricingModel $mode): bool
    {
        // When per-room modes are explicitly configured, require the mode to be enabled on this unit.
        if (is_array($this->enabled_booking_modes) && $this->enabled_booking_modes !== []) {
            if (! in_array($mode->value, $this->enabledBookingModes(), true)) {
                return false;
            }

            return match ($mode) {
                PricingModel::ShortTime => ($this->relationLoaded('activeRatePackages')
                    ? $this->activeRatePackages
                    : $this->activeRatePackages()->get())->isNotEmpty(),
                PricingModel::PerDay => $this->effectiveDailyRate() !== null,
                PricingModel::PerMonth => $this->effectiveMonthlyRate() !== null,
                default => true,
            };
        }

        $primary = $this->pricing_model ?? PricingModel::PerHour;

        if ($primary === $mode) {
            if ($mode === PricingModel::ShortTime) {
                $packages = $this->relationLoaded('activeRatePackages')
                    ? $this->activeRatePackages
                    : $this->activeRatePackages()->get();

                return $packages->isNotEmpty();
            }

            return true;
        }

        return match ($mode) {
            PricingModel::ShortTime => ($this->relationLoaded('activeRatePackages')
                ? $this->activeRatePackages
                : $this->activeRatePackages()->get())->isNotEmpty(),
            PricingModel::PerDay => $this->daily_rate !== null && $this->daily_rate >= 0,
            PricingModel::PerMonth => $this->monthly_rate !== null && $this->monthly_rate >= 0,
            default => false,
        };
    }

    public function isConsumable(): bool
    {
        return $this->pricing_model === PricingModel::PerTableConsumable;
    }

    public function pricingModelLabel(): string
    {
        return ($this->pricing_model ?? PricingModel::PerHour)->label();
    }

    public function roomTypeLabel(): ?string
    {
        return $this->room_type?->label();
    }

    public function roomTypeShortLabel(): ?string
    {
        return $this->room_type?->shortLabel();
    }

    public function roomTypeBadge(): ?string
    {
        if ($this->room_type === null) {
            return null;
        }

        $pax = max(1, (int) $this->capacity);

        return $this->room_type->shortLabel().' · '.$pax.' pax';
    }

    public function formattedRate(): string
    {
        if ($this->rate <= 0) {
            return 'Free';
        }

        return '₱'.number_format($this->rate, 0);
    }

    public function formattedRateWithBasis(?string $unitLabel = null): string
    {
        $model = $this->pricing_model ?? PricingModel::PerHour;

        if ($model === PricingModel::ShortTime) {
            $packages = $this->relationLoaded('activeRatePackages')
                ? $this->activeRatePackages
                : $this->activeRatePackages()->get();

            if ($packages->isNotEmpty()) {
                $minPrice = (float) $packages->min('price');

                return $minPrice <= 0 ? 'Free' : 'From ₱'.number_format($minPrice, 0).'/pkg';
            }
        }

        if ($this->rate <= 0) {
            return 'Free';
        }

        return $this->formattedRate().$model->rateSuffix($unitLabel ?: $this->business?->unit_label);
    }

    public function durationLabel(): string
    {
        return "{$this->slot_duration_minutes} min";
    }

    public function supportsHalfHour(): bool
    {
        $model = $this->pricing_model ?? PricingModel::PerHour;
        if ($model !== PricingModel::PerHour) {
            return false;
        }

        return (bool) $this->allow_half_hour && $this->slot_duration_minutes === 60;
    }

    public function effectiveHalfHourRate(): float
    {
        if ($this->half_hour_rate !== null && $this->half_hour_rate > 0) {
            return round((float) $this->half_hour_rate, 2);
        }

        return round((float) $this->rate * 0.6, 2);
    }

    public function formattedHalfHourRate(): string
    {
        $rate = $this->effectiveHalfHourRate();

        return $rate <= 0 ? 'Free' : '₱'.number_format($rate, 0);
    }

    public function halfHourSavingsVsTwoHalves(): float
    {
        return max(0.0, round(($this->effectiveHalfHourRate() * 2) - (float) $this->rate, 2));
    }
}
