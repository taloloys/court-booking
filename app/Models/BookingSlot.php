<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BookingSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'bookable_unit_id',
    'date',
    'start_time',
    'end_time',
    'unit_rate',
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
            'unit_rate' => 'float',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function bookableUnit(): BelongsTo
    {
        return $this->belongsTo(BookableUnit::class);
    }

    public static function normalizeTime(string $time): string
    {
        return CarbonImmutable::parse($time)->format('H:i:s');
    }

    public static function comparableEndTime(string $endTime): string
    {
        $normalized = self::normalizeTime($endTime);

        return $normalized === '00:00:00' ? '24:00:00' : $normalized;
    }

    public static function rangesOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        $normStartA = self::normalizeTime($startA);
        $normStartB = self::normalizeTime($startB);

        return $normStartA < self::comparableEndTime($endB)
            && self::comparableEndTime($endA) > $normStartB;
    }

    public static function durationMinutesBetween(string $startTime, string $endTime): int
    {
        $normStart = self::normalizeTime($startTime);
        $normEnd = self::normalizeTime($endTime);

        [$sh, $sm] = array_map('intval', explode(':', $normStart));
        $startMins = ($sh * 60) + $sm;

        if ($normEnd === '00:00:00') {
            $endMins = 1440;
        } else {
            [$eh, $em] = array_map('intval', explode(':', $normEnd));
            $endMins = ($eh * 60) + $em;
        }

        $diff = $endMins - $startMins;

        return $diff > 0 ? $diff : 60;
    }

    public function scopeOverlappingTimeRange(Builder $query, string $startTime, string $endTime): Builder
    {
        $normStart = self::normalizeTime($startTime);
        $comparableEnd = self::comparableEndTime($endTime);

        return $query
            ->where('start_time', '<', $comparableEnd)
            ->where(function (Builder $q) use ($normStart): void {
                $q->where('end_time', '>', $normStart)
                    ->orWhere(fn (Builder $m) => $m->where('end_time', '00:00:00')->where('start_time', '!=', '00:00:00'));
            });
    }

    public static function makeActiveLockKey(int $bookableUnitId, string $date, string $startTime): string
    {
        $normalizedDate = CarbonImmutable::parse($date)->toDateString();
        $normalizedStart = self::normalizeTime($startTime);

        return "{$bookableUnitId}|{$normalizedDate}|{$normalizedStart}";
    }

    public function formattedTimeRange(): string
    {
        $start = CarbonImmutable::parse($this->start_time)->format('h:i A');
        $end = CarbonImmutable::parse($this->end_time)->format('h:i A');

        return "{$start} – {$end}";
    }
}
