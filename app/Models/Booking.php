<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_code',
    'venue_id',
    'user_name',
    'phone',
    'booking_type',
    'status',
    'queue_position',
    'tournament_standings_url',
    'cancelled_reason',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'booking_type' => BookingType::class,
            'status' => BookingStatus::class,
            'queue_position' => 'integer',
        ];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class)->orderBy('date')->orderBy('start_time');
    }

    public function openPlayRegistrations(): HasMany
    {
        return $this->hasMany(OpenPlayRegistration::class);
    }
}
