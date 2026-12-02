<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\VenueStatus;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\EmptyWaitlistException;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Http\Middleware\EnsureOwnerHasVenueAccess;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SlotBookingService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Atomically reserve one or more available 1-hour slots with instant confirmation.
     *
     * @param  array<int, array{court_id: int, date: string, start_time: string}>  $requestedSlots
     */
    public function bookAvailableSlots(
        Venue $venue,
        string $userName,
        string $phone,
        array $requestedSlots,
    ): Booking {
        if ($venue->status !== VenueStatus::Active) {
            throw new InvalidSlotRequestException('This venue is currently not accepting bookings.');
        }

        $cleanName = trim($userName);
        if ($cleanName === '') {
            throw new InvalidSlotRequestException('Player name is required.');
        }

        if (! PhoneNormalizer::isValid($phone)) {
            throw new InvalidSlotRequestException('Please provide a valid mobile number.');
        }

        $normalizedPhone = PhoneNormalizer::normalize($phone);

        if ($requestedSlots === []) {
            throw new InvalidSlotRequestException('Select at least one available time slot.');
        }

        $normalizedRequests = $this->normalizeAndValidateRequestedSlots($venue, $requestedSlots);
        $courtIds = array_values(array_unique(array_column($normalizedRequests, 'court_id')));
        sort($courtIds);

        try {
            return DB::transaction(function () use ($venue, $cleanName, $normalizedPhone, $normalizedRequests, $courtIds): Booking {
                $lockedCourts = Court::query()
                    ->where('venue_id', $venue->id)
                    ->whereIn('id', $courtIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($courtIds as $courtId) {
                    $court = $lockedCourts->get($courtId);
                    if ($court === null || ! $court->is_active) {
                        throw new InvalidSlotRequestException('One or more selected courts are unavailable.');
                    }
                }

                // Enforce daily anti-hoarding cap per date across confirmed, checked_in, and waitlisted slots
                $countsByDate = [];
                foreach ($normalizedRequests as $req) {
                    $countsByDate[$req['date']] = ($countsByDate[$req['date']] ?? 0) + 1;
                }

                foreach ($countsByDate as $date => $requestedForDate) {
                    $existingHours = $this->countDailyHoursForPhone($venue->id, $normalizedPhone, $date);
                    if ($existingHours + $requestedForDate > $venue->max_daily_hours_per_player) {
                        throw new DailyBookingLimitExceededException(
                            limit: $venue->max_daily_hours_per_player,
                            currentCount: $existingHours,
                        );
                    }
                }

                // Ensure no active lock exists on any requested coordinate
                foreach ($normalizedRequests as $req) {
                    $lockKey = BookingSlot::makeActiveLockKey($req['court_id'], $req['date'], $req['start_time']);
                    $alreadyLocked = BookingSlot::query()
                        ->where('active_lock_key', $lockKey)
                        ->exists();

                    if ($alreadyLocked) {
                        throw new SlotAlreadyTakenException(
                            message: 'One of your selected slots was just reserved. You can join its waitlist queue instead.',
                            courtId: $req['court_id'],
                            date: $req['date'],
                            startTime: $req['start_time'],
                        );
                    }
                }

                $firstDate = $normalizedRequests[0]['date'];
                $booking = Booking::query()->create([
                    'booking_code' => $this->generateUniqueBookingCode('CP', $firstDate),
                    'venue_id' => $venue->id,
                    'user_name' => $cleanName,
                    'phone' => $normalizedPhone,
                    'booking_type' => BookingType::Hourly,
                    'status' => BookingStatus::Confirmed,
                    'queue_position' => null,
                ]);

                foreach ($normalizedRequests as $req) {
                    $booking->slots()->create([
                        'court_id' => $req['court_id'],
                        'date' => $req['date'],
                        'start_time' => $req['start_time'],
                        'end_time' => $req['end_time'],
                        'active_lock_key' => BookingSlot::makeActiveLockKey(
                            $req['court_id'],
                            $req['date'],
                            $req['start_time'],
                        ),
                    ]);
                }

                $this->auditLogger->log(
                    user: null,
                    venue: $venue,
                    action: 'booking.confirmed',
                    subject: "Booking {$booking->booking_code}",
                    newValues: [
                        'booking_id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'user_name' => $cleanName,
                        'slots_count' => count($normalizedRequests),
                    ],
                );

                return $booking->load(['venue', 'slots.court']);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new SlotAlreadyTakenException(
                    message: 'One of your selected slots was just reserved by another player. You can join its waitlist queue instead.',
                );
            }

            throw $e;
        }
    }

    /**
     * Join the per-slot waitlist queue for an already booked slot.
     */
    public function joinSlotWaitlist(
        Court $court,
        string $date,
        string $startTime,
        string $userName,
        string $phone,
    ): Booking {
        $venue = $court->venue;
        if ($venue === null || $venue->status !== VenueStatus::Active) {
            throw new InvalidSlotRequestException('This venue is currently not accepting waitlist requests.');
        }

        $cleanName = trim($userName);
        if ($cleanName === '') {
            throw new InvalidSlotRequestException('Player name is required.');
        }

        if (! PhoneNormalizer::isValid($phone)) {
            throw new InvalidSlotRequestException('Please provide a valid mobile number.');
        }

        $normalizedPhone = PhoneNormalizer::normalize($phone);
        $normalizedSlot = $this->normalizeAndValidateRequestedSlots($venue, [[
            'court_id' => $court->id,
            'date' => $date,
            'start_time' => $startTime,
        ]])[0];

        return DB::transaction(function () use ($venue, $court, $normalizedSlot, $cleanName, $normalizedPhone): Booking {
            $lockedCourt = Court::query()
                ->whereKey($court->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedCourt->is_active) {
                throw new InvalidSlotRequestException('This court is currently inactive.');
            }

            $lockKey = BookingSlot::makeActiveLockKey(
                $lockedCourt->id,
                $normalizedSlot['date'],
                $normalizedSlot['start_time'],
            );

            $activeSlot = BookingSlot::query()
                ->with('booking')
                ->where('active_lock_key', $lockKey)
                ->first();

            if ($activeSlot === null || $activeSlot->booking === null) {
                throw new SlotNotBookedException('This slot is currently available — you can book it directly without joining the waitlist.');
            }

            if ($activeSlot->booking->booking_type === BookingType::WalkIn) {
                throw new SlotNotBookedException('Walk-in blocked slots are managed on-site and do not accept waitlist requests.');
            }

            if ($activeSlot->booking->phone === $normalizedPhone) {
                throw new AlreadyWaitlistedException('You already hold the confirmed reservation for this time slot.');
            }

            $alreadyQueued = BookingSlot::query()
                ->where('court_id', $lockedCourt->id)
                ->whereDate('date', $normalizedSlot['date'])
                ->where('start_time', $normalizedSlot['start_time'])
                ->whereHas('booking', fn ($q) => $q
                    ->where('status', BookingStatus::Waitlisted->value)
                    ->where('phone', $normalizedPhone))
                ->exists();

            if ($alreadyQueued) {
                throw new AlreadyWaitlistedException('This mobile number is already on the waitlist queue for this time slot.');
            }

            $existingHours = $this->countDailyHoursForPhone($venue->id, $normalizedPhone, $normalizedSlot['date']);
            if ($existingHours + 1 > $venue->max_daily_hours_per_player) {
                throw new DailyBookingLimitExceededException(
                    limit: $venue->max_daily_hours_per_player,
                    currentCount: $existingHours,
                );
            }

            $maxQueuePosition = Booking::query()
                ->where('status', BookingStatus::Waitlisted->value)
                ->whereHas('slots', fn ($q) => $q
                    ->where('court_id', $lockedCourt->id)
                    ->whereDate('date', $normalizedSlot['date'])
                    ->where('start_time', $normalizedSlot['start_time']))
                ->max('queue_position');

            $nextPosition = ((int) $maxQueuePosition) + 1;

            $booking = Booking::query()->create([
                'booking_code' => $this->generateUniqueBookingCode('CP', $normalizedSlot['date']),
                'venue_id' => $venue->id,
                'user_name' => $cleanName,
                'phone' => $normalizedPhone,
                'booking_type' => BookingType::Hourly,
                'status' => BookingStatus::Waitlisted,
                'queue_position' => $nextPosition,
            ]);

            $booking->slots()->create([
                'court_id' => $lockedCourt->id,
                'date' => $normalizedSlot['date'],
                'start_time' => $normalizedSlot['start_time'],
                'end_time' => $normalizedSlot['end_time'],
                'active_lock_key' => null,
            ]);

            $this->auditLogger->log(
                user: null,
                venue: $venue,
                action: 'booking.waitlisted',
                subject: "Booking {$booking->booking_code}",
                newValues: [
                    'booking_id' => $booking->id,
                    'court_id' => $lockedCourt->id,
                    'date' => $normalizedSlot['date'],
                    'start_time' => $normalizedSlot['start_time'],
                    'queue_position' => $nextPosition,
                ],
            );

            return $booking->load(['venue', 'slots.court']);
        });
    }

    /**
     * Cancel a booking (by guest self-cancel or staff) or mark it No-Show, releasing its active slot locks.
     * Intentionally does NOT auto-promote waitlisted bookings; Court Owners promote manually.
     */
    public function cancelOrMarkNoShow(
        Booking $booking,
        ?User $actor = null,
        BookingStatus $newStatus = BookingStatus::Cancelled,
        ?string $reason = null,
    ): Booking {
        if (! in_array($newStatus, [BookingStatus::Cancelled, BookingStatus::NoShow], true)) {
            throw new InvalidBookingStateException('Target status must be cancelled or no_show.');
        }

        if ($actor !== null) {
            EnsureOwnerHasVenueAccess::assertCanAccessVenue($actor, $booking->venue_id);
        } elseif ($newStatus === BookingStatus::NoShow) {
            throw new InvalidBookingStateException('Only venue staff can mark a booking as No-Show.');
        }

        return DB::transaction(function () use ($booking, $actor, $newStatus, $reason): Booking {
            $lockedBooking = Booking::query()
                ->with('slots')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $lockedBooking->status;
            $oldQueuePosition = $lockedBooking->queue_position;

            if (in_array($oldStatus, [BookingStatus::Cancelled, BookingStatus::NoShow], true)) {
                throw new InvalidBookingStateException('This booking is already inactive.');
            }

            if ($actor === null && ! in_array($oldStatus, [BookingStatus::Confirmed, BookingStatus::Waitlisted], true)) {
                throw new InvalidBookingStateException('Checked-in bookings cannot be self-cancelled.');
            }

            if ($newStatus === BookingStatus::NoShow && $oldStatus !== BookingStatus::Confirmed) {
                throw new InvalidBookingStateException('Only confirmed bookings can be marked as No-Show.');
            }

            $courtIds = $lockedBooking->slots->pluck('court_id')->unique()->sort()->values()->all();
            if ($courtIds !== []) {
                Court::query()->whereIn('id', $courtIds)->orderBy('id')->lockForUpdate()->get();
            }

            $lockedBooking->update([
                'status' => $newStatus,
                'queue_position' => null,
                'cancelled_reason' => $reason !== null ? trim($reason) : null,
            ]);

            BookingSlot::query()
                ->where('booking_id', $lockedBooking->id)
                ->update(['active_lock_key' => null]);

            // Keep remaining waitlist positions sequential if a waitlisted booking was cancelled
            if ($oldStatus === BookingStatus::Waitlisted) {
                foreach ($lockedBooking->slots as $slot) {
                    $this->resequenceWaitlist(
                        $slot->court_id,
                        $slot->date->toDateString(),
                        BookingSlot::normalizeTime((string) $slot->start_time),
                    );
                }
            }

            $this->auditLogger->log(
                user: $actor,
                venue: $lockedBooking->venue_id,
                action: $newStatus === BookingStatus::NoShow ? 'booking.no_show' : 'booking.cancelled',
                subject: "Booking {$lockedBooking->booking_code}",
                oldValues: [
                    'status' => $oldStatus->value,
                    'queue_position' => $oldQueuePosition,
                ],
                newValues: [
                    'status' => $newStatus->value,
                    'cancelled_reason' => $lockedBooking->cancelled_reason,
                ],
            );

            return $lockedBooking->fresh(['venue', 'slots.court']);
        });
    }

    /**
     * Manually promote the next (or specifically chosen) waitlisted player into a Confirmed booking.
     */
    public function promoteNextInQueue(
        User $actor,
        Court $court,
        string $date,
        string $startTime,
        ?Booking $specificWaitlistBooking = null,
    ): Booking {
        EnsureOwnerHasVenueAccess::assertCanAccessVenue($actor, $court->venue_id);

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $lockKey = BookingSlot::makeActiveLockKey($court->id, $normalizedDate, $normalizedStart);

        try {
            return DB::transaction(function () use ($actor, $court, $normalizedDate, $normalizedStart, $lockKey, $specificWaitlistBooking): Booking {
                Court::query()->whereKey($court->id)->lockForUpdate()->firstOrFail();

                $hasActiveBooking = BookingSlot::query()
                    ->where('active_lock_key', $lockKey)
                    ->exists();

                if ($hasActiveBooking) {
                    throw new SlotAlreadyTakenException(
                        message: 'Cannot promote from waitlist while this slot still has an active booking.',
                        courtId: $court->id,
                        date: $normalizedDate,
                        startTime: $normalizedStart,
                    );
                }

                $candidateQuery = Booking::query()
                    ->where('venue_id', $court->venue_id)
                    ->where('status', BookingStatus::Waitlisted->value)
                    ->whereHas('slots', fn ($q) => $q
                        ->where('court_id', $court->id)
                        ->whereDate('date', $normalizedDate)
                        ->where('start_time', $normalizedStart));

                if ($specificWaitlistBooking !== null) {
                    $candidateQuery->whereKey($specificWaitlistBooking->id);
                }

                $promotedBooking = $candidateQuery
                    ->orderBy('queue_position')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($promotedBooking === null) {
                    throw new EmptyWaitlistException('No waitlisted players are queued for this time slot.');
                }

                $previousPosition = $promotedBooking->queue_position;

                $promotedBooking->update([
                    'status' => BookingStatus::Confirmed,
                    'queue_position' => null,
                ]);

                BookingSlot::query()
                    ->where('booking_id', $promotedBooking->id)
                    ->where('court_id', $court->id)
                    ->whereDate('date', $normalizedDate)
                    ->where('start_time', $normalizedStart)
                    ->update(['active_lock_key' => $lockKey]);

                $this->resequenceWaitlist($court->id, $normalizedDate, $normalizedStart);

                $this->auditLogger->log(
                    user: $actor,
                    venue: $court->venue_id,
                    action: 'waitlist.promoted',
                    subject: "Booking {$promotedBooking->booking_code}",
                    oldValues: [
                        'status' => BookingStatus::Waitlisted->value,
                        'queue_position' => $previousPosition,
                    ],
                    newValues: [
                        'status' => BookingStatus::Confirmed->value,
                        'court_id' => $court->id,
                        'date' => $normalizedDate,
                        'start_time' => $normalizedStart,
                    ],
                );

                return $promotedBooking->fresh(['venue', 'slots.court']);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new SlotAlreadyTakenException(
                    message: 'Another booking locked this slot before promotion could complete.',
                    courtId: $court->id,
                    date: $normalizedDate,
                    startTime: $normalizedStart,
                );
            }

            throw $e;
        }
    }

    /**
     * Mark a confirmed booking as checked in (idempotent if already checked in).
     */
    public function checkIn(User $actor, Booking $booking): Booking
    {
        EnsureOwnerHasVenueAccess::assertCanAccessVenue($actor, $booking->venue_id);

        return DB::transaction(function () use ($actor, $booking): Booking {
            $locked = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === BookingStatus::CheckedIn) {
                return $locked->load(['venue', 'slots.court']);
            }

            if ($locked->status !== BookingStatus::Confirmed) {
                throw new InvalidBookingStateException('Only confirmed bookings can be checked in.');
            }

            $locked->update(['status' => BookingStatus::CheckedIn]);

            $this->auditLogger->log(
                user: $actor,
                venue: $locked->venue_id,
                action: 'booking.checked_in',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::Confirmed->value],
                newValues: ['status' => BookingStatus::CheckedIn->value],
            );

            return $locked->fresh(['venue', 'slots.court']);
        });
    }

    /**
     * Count active (confirmed, checked_in, waitlisted) 1-hour slots held by a phone at a venue on a date.
     */
    public function countDailyHoursForPhone(int $venueId, string $phone, string $date): int
    {
        $normalizedPhone = PhoneNormalizer::normalize($phone);
        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();

        return BookingSlot::query()
            ->whereDate('date', $normalizedDate)
            ->whereHas('booking', fn ($q) => $q
                ->where('venue_id', $venueId)
                ->where('phone', $normalizedPhone)
                ->whereIn('status', [
                    BookingStatus::Confirmed->value,
                    BookingStatus::CheckedIn->value,
                    BookingStatus::Waitlisted->value,
                ]))
            ->count();
    }

    /**
     * @param  array<int, array{court_id: int, date: string, start_time: string}>  $requestedSlots
     * @return array<int, array{court_id: int, date: string, start_time: string, end_time: string}>
     */
    private function normalizeAndValidateRequestedSlots(Venue $venue, array $requestedSlots): array
    {
        $open = CarbonImmutable::parse($venue->operating_open_time);
        $close = CarbonImmutable::parse($venue->operating_close_time);

        $seen = [];
        $normalized = [];

        foreach ($requestedSlots as $slot) {
            $courtId = (int) ($slot['court_id'] ?? 0);
            $rawDate = (string) ($slot['date'] ?? '');
            $rawStart = (string) ($slot['start_time'] ?? '');

            if ($courtId <= 0 || $rawDate === '' || $rawStart === '') {
                throw new InvalidSlotRequestException('Each slot must specify a court, date, and start time.');
            }

            $date = CarbonImmutable::parse($rawDate, 'Asia/Manila')->toDateString();
            $start = CarbonImmutable::parse($rawStart);
            $end = $start->addHour();

            if ($start->minute !== 0 || $start->second !== 0) {
                throw new InvalidSlotRequestException('Slots must align to hourly boundaries.');
            }

            $startTime = $start->format('H:i:s');
            $endTime = $end->format('H:i:s');

            if ($startTime < $open->format('H:i:s') || $endTime > $close->format('H:i:s')) {
                throw new InvalidSlotRequestException('Selected time slot is outside venue operating hours.');
            }

            $coordKey = "{$courtId}|{$date}|{$startTime}";
            if (isset($seen[$coordKey])) {
                throw new InvalidSlotRequestException('Duplicate time slots cannot be selected.');
            }

            $seen[$coordKey] = true;
            $normalized[] = [
                'court_id' => $courtId,
                'date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];
        }

        return $normalized;
    }

    private function resequenceWaitlist(int $courtId, string $date, string $startTime): void
    {
        $remaining = Booking::query()
            ->where('status', BookingStatus::Waitlisted->value)
            ->whereHas('slots', fn ($q) => $q
                ->where('court_id', $courtId)
                ->whereDate('date', $date)
                ->where('start_time', $startTime))
            ->orderBy('queue_position')
            ->orderBy('id')
            ->get();

        $position = 1;
        foreach ($remaining as $entry) {
            if ($entry->queue_position !== $position) {
                $entry->update(['queue_position' => $position]);
            }
            $position++;
        }
    }

    private function generateUniqueBookingCode(string $prefix, string $date): string
    {
        $dateStamp = CarbonImmutable::parse($date)->format('Ymd');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $code = "{$prefix}-{$dateStamp}-{$suffix}";
            if (! Booking::query()->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique booking code.');
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
