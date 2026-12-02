<?php

namespace App\Models;

use App\Enums\VenueStatus;
use Carbon\CarbonImmutable;
use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'address',
    'lat',
    'lng',
    'contact_phone',
    'description',
    'rules',
    'operating_open_time',
    'operating_close_time',
    'max_daily_hours_per_player',
    'status',
])]
class Venue extends Model
{
    /** @use HasFactory<VenueFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'max_daily_hours_per_player' => 'integer',
            'status' => VenueStatus::class,
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', VenueStatus::Active->value);
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class);
    }

    public function activeCourts(): HasMany
    {
        return $this->hasMany(Court::class)->where('is_active', true)->orderBy('name');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function openPlaySessions(): HasMany
    {
        return $this->hasMany(OpenPlaySession::class);
    }

    public function owners(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function formattedOperatingHours(): string
    {
        $open = CarbonImmutable::parse($this->operating_open_time)->format('h:i A');
        $close = CarbonImmutable::parse($this->operating_close_time)->format('h:i A');

        return "{$open} – {$close}";
    }
}
