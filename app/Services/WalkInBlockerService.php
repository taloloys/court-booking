<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Http\Middleware\EnsureOwnerHasVenueAccess;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class WalkInBlockerService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Atomically block an open slot for physical walk-in players (1-Tap Quick Block).
     */
    public function blockSlot(
        User $actor,
        Court $court,
        string $date,
        string $startTime,
        ?string $label = null,
    ): Booking {
        EnsureOwnerHasVenueAccess::assertCanAccessVenue($actor, $court->venue_id);

        $venue = $court->venue;
        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $start = CarbonImmutable::parse($startTime);
        $end = $start->addHour();
        $normalizedStart = $start->format('H:i:s');
        $normalizedEnd = $end->format('H:i:s');

        if ($start->minute !== 0 || $start->second !== 0) {
            throw new InvalidSlotRequestException('Walk-in blocks must align to hourly boundaries.');
        }

        if ($venue !== null) {
            $open = CarbonImmutable::parse($venue->operating_open_time)->format('H:i:s');
            $close = CarbonImmutable::parse($venue->operating_close_time)->format('H:i:s');

            if ($normalizedStart < $open || $normalizedEnd > $close) {
                throw new InvalidSlotRequestException('Cannot block a slot outside venue operating hours.');
            }
        }

        $lockKey = BookingSlot::makeActiveLockKey($court->id, $normalizedDate, $normalizedStart);

        try {
            return DB::transaction(function () use ($actor, $court, $normalizedDate, $normalizedStart, $normalizedEnd, $lockKey, $label): Booking {
                $lockedCourt = Court::query()->whereKey($court->id)->lockForUpdate()->firstOrFail();

                if (! $lockedCourt->is_active) {
                    throw new InvalidSlotRequestException('Cannot block an inactive court.');
                }

                if (BookingSlot::query()->where('active_lock_key', $lockKey)->exists()) {
                    throw new SlotAlreadyTakenException(
                        message: 'This slot already has an active booking or walk-in block.',
                        courtId: $court->id,
                        date: $normalizedDate,
                        startTime: $normalizedStart,
                    );
                }

                $booking = Booking::query()->create([
                    'booking_code' => $this->generateWalkInCode($normalizedDate),
                    'venue_id' => $court->venue_id,
                    'user_name' => $label !== null && trim($label) !== '' ? trim($label) : 'On-Site Walk-In',
                    'phone' => 'WALK-IN',
                    'booking_type' => BookingType::WalkIn,
                    'status' => BookingStatus::Confirmed,
                ]);

                $booking->slots()->create([
                    'court_id' => $court->id,
                    'date' => $normalizedDate,
                    'start_time' => $normalizedStart,
                    'end_time' => $normalizedEnd,
                    'active_lock_key' => $lockKey,
                ]);

                $this->auditLogger->log(
                    user: $actor,
                    venue: $court->venue_id,
                    action: 'walk_in.blocked',
                    subject: "{$court->name} ({$normalizedDate} {$normalizedStart})",
                    newValues: [
                        'booking_id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'court_id' => $court->id,
                        'date' => $normalizedDate,
                        'start_time' => $normalizedStart,
                    ],
                );

                return $booking->load(['venue', 'slots.court']);
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if (in_array($sqlState, ['23000', '23505'], true)) {
                throw new SlotAlreadyTakenException(
                    message: 'This slot was just reserved before the walk-in block could be applied.',
                    courtId: $court->id,
                    date: $normalizedDate,
                    startTime: $normalizedStart,
                );
            }

            throw $e;
        }
    }

    /**
     * Remove a walk-in block and release its active slot lock.
     */
    public function unblockSlot(User $actor, Booking $walkInBooking): Booking
    {
        EnsureOwnerHasVenueAccess::assertCanAccessVenue($actor, $walkInBooking->venue_id);

        return DB::transaction(function () use ($actor, $walkInBooking): Booking {
            $locked = Booking::query()
                ->with('slots')
                ->whereKey($walkInBooking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->booking_type !== BookingType::WalkIn) {
                throw new InvalidBookingStateException('Only walk-in blocks can be unblocked via WalkInBlockerService.');
            }

            if ($locked->status !== BookingStatus::Confirmed) {
                throw new InvalidBookingStateException('This walk-in block is already released.');
            }

            $locked->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_reason' => 'Walk-in block removed',
            ]);

            BookingSlot::query()
                ->where('booking_id', $locked->id)
                ->update(['active_lock_key' => null]);

            $this->auditLogger->log(
                user: $actor,
                venue: $locked->venue_id,
                action: 'walk_in.unblocked',
                subject: "Walk-In {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::Confirmed->value],
                newValues: ['status' => BookingStatus::Cancelled->value],
            );

            return $locked->fresh(['venue', 'slots.court']);
        });
    }

    private function generateWalkInCode(string $date): string
    {
        $dateStamp = CarbonImmutable::parse($date)->format('Ymd');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $code = "WI-{$dateStamp}-{$suffix}";
            if (! Booking::query()->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique walk-in block code.');
    }
}
