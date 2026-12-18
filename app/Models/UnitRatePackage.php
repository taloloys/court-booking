<?php

namespace App\Models;

use Database\Factories\UnitRatePackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bookable_unit_id',
    'label',
    'duration_minutes',
    'price',
    'is_active',
    'sort_order',
])]
class UnitRatePackage extends Model
{
    /** @use HasFactory<UnitRatePackageFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'bookable_unit_id' => 'integer',
            'duration_minutes' => 'integer',
            'price' => 'float',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('duration_minutes')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->ordered();
    }

    public function bookableUnit(): BelongsTo
    {
        return $this->belongsTo(BookableUnit::class);
    }

    public function formattedPrice(): string
    {
        if ($this->price <= 0) {
            return 'Free';
        }

        return '₱'.number_format($this->price, 0);
    }

    public function durationLabel(): string
    {
        $minutes = max(15, (int) $this->duration_minutes);
        if ($minutes % 60 === 0) {
            $hours = intdiv($minutes, 60);

            return $hours === 1 ? '1 hr' : "{$hours} hrs";
        }

        return "{$minutes} mins";
    }
}
