<?php

namespace App\Models;

use App\Enums\PricingModel;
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
    'rate',
    'pricing_model',
    'allow_half_hour',
    'half_hour_rate',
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
            'pricing_model' => PricingModel::class,
            'allow_half_hour' => 'boolean',
            'half_hour_rate' => 'float',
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

    public function isConsumable(): bool
    {
        return $this->pricing_model === PricingModel::PerTableConsumable;
    }

    public function pricingModelLabel(): string
    {
        return ($this->pricing_model ?? PricingModel::PerHour)->label();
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
        if ($this->rate <= 0) {
            return 'Free';
        }

        if ($this->isConsumable()) {
            $label = strtolower(trim((string) ($unitLabel ?: $this->business?->unit_label ?: 'table')));

            return $this->formattedRate()."/{$label} · Consumable";
        }

        return $this->formattedRate().'/hr';
    }

    public function durationLabel(): string
    {
        return "{$this->slot_duration_minutes} min";
    }

    public function supportsHalfHour(): bool
    {
        if ($this->isConsumable()) {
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
