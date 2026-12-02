<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BookingSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'court_id',
    'date',
    'start_time',
    'end_time',
    'active_lock_key',
])]
class BookingSlot extends Model
{
    /** @use HasFactory<BookingSlotFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public static function normalizeTime(string $time): string
    {
        return CarbonImmutable::parse($time)->format('H:i:s');
    }

    public static function makeActiveLockKey(int $courtId, string $date, string $startTime): string
    {
        $normalizedDate = CarbonImmutable::parse($date)->toDateString();
        $normalizedStart = self::normalizeTime($startTime);

        return "{$courtId}|{$normalizedDate}|{$normalizedStart}";
    }

    public function formattedTimeRange(): string
    {
        $start = CarbonImmutable::parse($this->start_time)->format('h:i A');
        $end = CarbonImmutable::parse($this->end_time)->format('h:i A');

        return "{$start} – {$end}";
    }
}
