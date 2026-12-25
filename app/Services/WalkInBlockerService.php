<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class WalkInBlockerService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Atomically block an open slot for physical walk-in customers (1-Tap Quick Block).
     */
    public function blockSlot(
        User $actor,
        BookableUnit $unit,
        string $date,
        string $startTime,
        ?string $label = null,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $unit->business_id, StaffPermission::ManageWalkIns);

        $business = $unit->business;
        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $duration = max(15, $unit->slot_duration_minutes);
        $start = CarbonImmutable::parse($startTime);
        $end = $start->addMinutes($duration);
        $normalizedStart = $start->format('H:i:s');
        $normalizedEnd = $end->format('H:i:s');

        $is24Hours = $business !== null && $business->isOpen24Hours();
        $openCarbon = ($business !== null && ! $is24Hours)
            ? CarbonImmutable::parse($business->operating_open_time)
            : CarbonImmutable::parse('00:00:00');
        $openMinutes = ($openCarbon->hour * 60) + $openCarbon->minute;
        $startMinutes = ($start->hour * 60) + $start->minute;
        $endMinutes = $startMinutes + $duration;

        if ($start->second !== 0 || (($startMinutes - $openMinutes) % $duration !== 0)) {
            throw new InvalidSlotRequestException('Walk-in blocks must align to unit slot boundaries.');
        }

        if ($business !== null) {
            $closeMinutes = $is24Hours
                ? 1440
                : ((CarbonImmutable::parse($business->operating_close_time)->hour * 60) + CarbonImmutable::parse($business->operating_close_time)->minute);

            if ($startMinutes < $openMinutes || $endMinutes > $closeMinutes) {
                throw new InvalidSlotRequestException('Cannot block a slot outside business operating hours.');
            }
        }

        $lockKey = BookingSlot::makeActiveLockKey($unit->id, $normalizedDate, $normalizedStart);

        try {
            return DB::transaction(function () use ($actor, $unit, $normalizedDate, $normalizedStart, $normalizedEnd, $lockKey, $label): Booking {
                $lockedUnit = BookableUnit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();

                if (! $lockedUnit->is_active) {
                    throw new InvalidSlotRequestException('Cannot block an inactive resource.');
                }

                $hasOverlap = BookingSlot::query()
                    ->where('bookable_unit_id', $unit->id)
                    ->whereDate('date', $normalizedDate)
                    ->whereNotNull('active_lock_key')
                    ->where('start_time', '<', $normalizedEnd)
                    ->where('end_time', '>', $normalizedStart)
                    ->exists();

                if ($hasOverlap) {
                    throw new SlotAlreadyTakenException(
                        message: 'This slot already has an active booking or walk-in block.',
                        bookableUnitId: $unit->id,
                        date: $normalizedDate,
                        startTime: $normalizedStart,
                    );
                }

                $booking = Booking::query()->create([
                    'booking_code' => $this->generateWalkInCode($normalizedDate),
                    'business_id' => $unit->business_id,
                    'customer_name' => $label !== null && trim($label) !== '' ? trim($label) : 'On-Site Walk-In',
                    'phone' => 'WALK-IN',
                    'booking_type' => BookingType::WalkIn,
                    'status' => BookingStatus::Confirmed,
                    'payment_method' => PaymentMethod::OnSite,
                    'total_amount' => (float) $lockedUnit->rate,
                ]);

                $booking->slots()->create([
                    'bookable_unit_id' => $unit->id,
                    'date' => $normalizedDate,
                    'start_time' => $normalizedStart,
                    'end_time' => $normalizedEnd,
                    'unit_rate' => (float) $lockedUnit->rate,
                    'active_lock_key' => $lockKey,
                ]);

                $this->auditLogger->log(
                    user: $actor,
                    business: $unit->business_id,
                    action: 'walk_in.blocked',
                    subject: "{$unit->name} ({$normalizedDate} {$normalizedStart})",
                    newValues: [
                        'booking_id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'bookable_unit_id' => $unit->id,
                        'date' => $normalizedDate,
                        'start_time' => $normalizedStart,
                    ],
                );

                if ($actor->isBusinessStaff()) {
                    $startDisplay = CarbonImmutable::parse($normalizedStart)->format('g:i A');
                    $this->notificationService->notifyBusinessOwners(
                        business: $unit->business_id,
                        type: 'walk_in.blocked',
                        title: 'Walk-In Slot Blocked by Staff',
                        body: "{$actor->name} blocked {$unit->name} on {$normalizedDate} at {$startDisplay} ({$booking->customer_name}).",
                        actionUrl: "/owner?date={$normalizedDate}",
                        severity: UserNotification::SEVERITY_INFO,
                        excludeUserId: $actor->id,
                        bookingCode: $booking->booking_code,
                    );
                }

                return $booking->load(['business', 'slots.bookableUnit']);
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if (in_array($sqlState, ['23000', '23505'], true)) {
                throw new SlotAlreadyTakenException(
                    message: 'This slot was just reserved before the walk-in block could be applied.',
                    bookableUnitId: $unit->id,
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
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $walkInBooking->business_id, StaffPermission::ManageWalkIns);

        return DB::transaction(function () use ($actor, $walkInBooking): Booking {
            $locked = Booking::query()
                ->with(['slots.bookableUnit'])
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
                business: $locked->business_id,
                action: 'walk_in.unblocked',
                subject: "Walk-In {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::Confirmed->value],
                newValues: ['status' => BookingStatus::Cancelled->value],
            );

            if ($actor->isBusinessStaff()) {
                $firstSlot = $locked->slots->first();
                $slotDate = $firstSlot?->date?->toDateString() ?? now('Asia/Manila')->toDateString();
                $unitName = $firstSlot?->bookableUnit?->name ?? 'a resource';
                $this->notificationService->notifyBusinessOwners(
                    business: $locked->business_id,
                    type: 'walk_in.unblocked',
                    title: 'Walk-In Block Released by Staff',
                    body: "{$actor->name} reopened {$unitName} ({$locked->booking_code}) on {$slotDate}.",
                    actionUrl: "/owner?date={$slotDate}",
                    severity: UserNotification::SEVERITY_INFO,
                    excludeUserId: $actor->id,
                    bookingCode: $locked->booking_code,
                );
            }

            return $locked->fresh(['business', 'slots.bookableUnit']);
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
