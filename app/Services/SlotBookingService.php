<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\DuplicatePaymentReferenceException;
use App\Exceptions\EmptyWaitlistException;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SlotBookingService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Release expired unpaid QR payment holds so slots return to availability.
     */
    public function releaseExpiredHolds(?int $businessId = null): int
    {
        $query = Booking::query()->expiredHolds();
        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        $expiredBookings = $query->get();
        $released = 0;

        foreach ($expiredBookings as $expired) {
            DB::transaction(function () use ($expired, &$released): void {
                $locked = Booking::query()->whereKey($expired->id)->lockForUpdate()->first();
                if ($locked === null || $locked->status !== BookingStatus::PendingVerification) {
                    return;
                }

                if ($locked->hold_expires_at === null || $locked->hold_expires_at->isFuture()) {
                    return;
                }

                $locked->update([
                    'status' => BookingStatus::Expired,
                    'cancelled_reason' => 'Payment hold expired without verification',
                ]);

                BookingSlot::query()
                    ->where('booking_id', $locked->id)
                    ->update(['active_lock_key' => null]);

                $this->auditLogger->log(
                    user: null,
                    business: $locked->business_id,
                    action: 'booking.hold_expired',
                    subject: "Booking {$locked->booking_code}",
                    oldValues: ['status' => BookingStatus::PendingVerification->value],
                    newValues: ['status' => BookingStatus::Expired->value],
                );

                $released++;
            });
        }

        return $released;
    }

    /**
     * Atomically reserve one or more available slots.
     * Auto-confirms if auto_confirm_bookings is enabled or on-site payment is chosen;
     * otherwise locks the slot(s) under a temporary pending_verification hold.
     *
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string}>  $requestedSlots
     */
    public function bookAvailableSlots(
        Business $business,
        string $customerName,
        string $phone,
        array $requestedSlots,
        PaymentMethod $paymentMethod = PaymentMethod::OnSite,
        ?string $paymentReferenceNumber = null,
        ?string $paymentProofPath = null,
    ): Booking {
        if (! $business->isAcceptingPublicBookings()) {
            throw new InvalidSlotRequestException('This business is currently not accepting online reservations.');
        }

        if (! $business->acceptsPaymentMethod($paymentMethod)) {
            throw new InvalidSlotRequestException("{$paymentMethod->label()} is not accepted by {$business->name}.");
        }

        $cleanName = trim($customerName);
        if ($cleanName === '') {
            throw new InvalidSlotRequestException('Customer name is required.');
        }

        if (! PhoneNormalizer::isValid($phone)) {
            throw new InvalidSlotRequestException('Please provide a valid mobile number.');
        }

        $normalizedPhone = PhoneNormalizer::normalize($phone);

        if ($requestedSlots === []) {
            throw new InvalidSlotRequestException('Select at least one available time slot.');
        }

        $cleanRef = $paymentReferenceNumber !== null ? strtoupper(trim($paymentReferenceNumber)) : null;
        if ($cleanRef === '') {
            $cleanRef = null;
        }

        try {
            return DB::transaction(function () use (
                $business,
                $cleanName,
                $normalizedPhone,
                $requestedSlots,
                $paymentMethod,
                $cleanRef,
                $paymentProofPath,
            ): Booking {
                $this->releaseExpiredHolds($business->id);

                $unitIds = array_values(array_unique(array_map(
                    static fn (array $s): int => (int) ($s['bookable_unit_id'] ?? 0),
                    $requestedSlots,
                )));
                sort($unitIds);

                $lockedUnits = BookableUnit::query()
                    ->where('business_id', $business->id)
                    ->whereIn('id', $unitIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($unitIds as $unitId) {
                    $unit = $lockedUnits->get($unitId);
                    if ($unit === null || ! $unit->is_active) {
                        throw new InvalidSlotRequestException('One or more selected resources are unavailable.');
                    }
                }

                $normalizedRequests = $this->normalizeAndValidateRequestedSlots($business, $requestedSlots, $lockedUnits);

                $countsByDate = [];
                foreach ($normalizedRequests as $req) {
                    $countsByDate[$req['date']] = ($countsByDate[$req['date']] ?? 0) + 1;
                }

                foreach ($countsByDate as $date => $requestedForDate) {
                    $existingHours = $this->countDailyHoursForPhone($business->id, $normalizedPhone, $date);
                    if ($existingHours + $requestedForDate > $business->max_daily_hours_per_customer) {
                        throw new DailyBookingLimitExceededException(
                            limit: $business->max_daily_hours_per_customer,
                            currentCount: $existingHours,
                        );
                    }
                }

                foreach ($normalizedRequests as $req) {
                    $lockKey = BookingSlot::makeActiveLockKey($req['bookable_unit_id'], $req['date'], $req['start_time']);
                    $alreadyLocked = BookingSlot::query()
                        ->where('active_lock_key', $lockKey)
                        ->exists();

                    if ($alreadyLocked) {
                        throw new SlotAlreadyTakenException(
                            message: 'One of your selected slots was just reserved. You can join its waitlist queue instead.',
                            bookableUnitId: $req['bookable_unit_id'],
                            date: $req['date'],
                            startTime: $req['start_time'],
                        );
                    }
                }

                if ($cleanRef !== null) {
                    $duplicateExists = Booking::query()
                        ->where('business_id', $business->id)
                        ->where('payment_reference_number', $cleanRef)
                        ->exists();

                    if ($duplicateExists) {
                        throw new DuplicatePaymentReferenceException(
                            message: "Payment reference {$cleanRef} has already been used at {$business->name}.",
                            referenceNumber: $cleanRef,
                        );
                    }
                }

                $isInstantConfirm = $business->auto_confirm_bookings || $paymentMethod === PaymentMethod::OnSite;
                $status = $isInstantConfirm ? BookingStatus::Confirmed : BookingStatus::PendingVerification;
                $holdExpiresAt = $isInstantConfirm ? null : now()->addMinutes(max(5, $business->payment_hold_minutes));

                $totalAmount = array_reduce(
                    $normalizedRequests,
                    static fn (float $sum, array $req): float => $sum + $req['unit_rate'],
                    0.0,
                );

                $firstDate = $normalizedRequests[0]['date'];
                $booking = Booking::query()->create([
                    'booking_code' => $this->generateUniqueBookingCode('RL', $firstDate),
                    'business_id' => $business->id,
                    'customer_name' => $cleanName,
                    'phone' => $normalizedPhone,
                    'booking_type' => BookingType::Standard,
                    'status' => $status,
                    'queue_position' => null,
                    'payment_method' => $paymentMethod,
                    'total_amount' => $totalAmount,
                    'payment_reference_number' => $cleanRef,
                    'payment_proof_path' => $paymentProofPath,
                    'payment_submitted_at' => $cleanRef !== null ? now() : null,
                    'payment_verified_at' => $isInstantConfirm ? now() : null,
                    'hold_expires_at' => $holdExpiresAt,
                ]);

                foreach ($normalizedRequests as $req) {
                    $booking->slots()->create([
                        'bookable_unit_id' => $req['bookable_unit_id'],
                        'date' => $req['date'],
                        'start_time' => $req['start_time'],
                        'end_time' => $req['end_time'],
                        'unit_rate' => $req['unit_rate'],
                        'active_lock_key' => BookingSlot::makeActiveLockKey(
                            $req['bookable_unit_id'],
                            $req['date'],
                            $req['start_time'],
                        ),
                    ]);
                }

                $this->auditLogger->log(
                    user: null,
                    business: $business,
                    action: $isInstantConfirm ? 'booking.confirmed' : 'booking.hold_created',
                    subject: "Booking {$booking->booking_code}",
                    newValues: [
                        'booking_id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'customer_name' => $cleanName,
                        'payment_method' => $paymentMethod->value,
                        'total_amount' => $totalAmount,
                        'slots_count' => count($normalizedRequests),
                    ],
                );

                return $booking->load(['business', 'slots.bookableUnit']);
            });
        } catch (DuplicatePaymentReferenceException $e) {
            $this->auditLogger->log(
                user: null,
                business: $business,
                action: 'payment.duplicate_reference_blocked',
                subject: 'Ref '.($e->referenceNumber ?? 'UNKNOWN'),
                newValues: ['phone' => $normalizedPhone, 'reference_number' => $e->referenceNumber],
            );

            throw $e;
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new SlotAlreadyTakenException(
                    message: 'One of your selected slots was just reserved by another customer. You can join its waitlist queue instead.',
                );
            }

            throw $e;
        }
    }

    /**
     * Submit direct-to-owner GCash/Maya payment reference and optional proof screenshot.
     */
    public function submitPaymentProof(
        Booking $booking,
        string $referenceNumber,
        ?string $proofPath = null,
    ): Booking {
        $cleanRef = strtoupper(trim($referenceNumber));
        if ($cleanRef === '') {
            throw new InvalidBookingStateException('Enter your GCash or Maya payment reference number.');
        }

        try {
            return DB::transaction(function () use ($booking, $cleanRef, $proofPath): Booking {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== BookingStatus::PendingVerification) {
                    throw new InvalidBookingStateException('Payment proof can only be submitted for pending verification holds.');
                }

                if ($locked->isHoldExpired()) {
                    $locked->update([
                        'status' => BookingStatus::Expired,
                        'cancelled_reason' => 'Payment hold expired before proof submission',
                    ]);
                    BookingSlot::query()->where('booking_id', $locked->id)->update(['active_lock_key' => null]);

                    throw new InvalidBookingStateException('Your payment hold has expired and the slot has been released.');
                }

                $duplicateExists = Booking::query()
                    ->where('business_id', $locked->business_id)
                    ->where('payment_reference_number', $cleanRef)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                if ($duplicateExists) {
                    throw new DuplicatePaymentReferenceException(
                        message: "Reference number {$cleanRef} has already been submitted for another reservation at this business.",
                        referenceNumber: $cleanRef,
                    );
                }

                $locked->update([
                    'payment_reference_number' => $cleanRef,
                    'payment_proof_path' => $proofPath ?? $locked->payment_proof_path,
                    'payment_submitted_at' => now(),
                    'is_duplicate_reference_flagged' => false,
                ]);

                $this->auditLogger->log(
                    user: null,
                    business: $locked->business_id,
                    action: 'payment.proof_submitted',
                    subject: "Booking {$locked->booking_code}",
                    newValues: [
                        'payment_reference_number' => $cleanRef,
                        'has_proof_image' => $locked->payment_proof_path !== null,
                    ],
                );

                return $locked->fresh(['business', 'slots.bookableUnit']);
            });
        } catch (DuplicatePaymentReferenceException $e) {
            $this->auditLogger->log(
                user: null,
                business: $booking->business_id,
                action: 'payment.duplicate_reference_blocked',
                subject: "Booking {$booking->booking_code}",
                newValues: ['reference_number' => $cleanRef],
            );

            throw $e;
        }
    }

    /**
     * Business Owner approves a pending QR payment hold, confirming the booking.
     */
    public function approvePendingBooking(User $actor, Booking $booking): Booking
    {
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $booking->business_id);

        return DB::transaction(function () use ($actor, $booking): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BookingStatus::Confirmed) {
                return $locked->load(['business', 'slots.bookableUnit']);
            }

            if ($locked->status !== BookingStatus::PendingVerification) {
                throw new InvalidBookingStateException('Only pending verification bookings can be approved.');
            }

            $locked->update([
                'status' => BookingStatus::Confirmed,
                'hold_expires_at' => null,
                'payment_verified_at' => now(),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'payment.approved',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::PendingVerification->value],
                newValues: [
                    'status' => BookingStatus::Confirmed->value,
                    'payment_reference_number' => $locked->payment_reference_number,
                ],
            );

            return $locked->fresh(['business', 'slots.bookableUnit']);
        });
    }

    /**
     * Business Owner rejects a pending QR payment hold and immediately releases the slot lock.
     */
    public function rejectPendingBooking(User $actor, Booking $booking, ?string $reason = null): Booking
    {
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $booking->business_id);

        return DB::transaction(function () use ($actor, $booking, $reason): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BookingStatus::PendingVerification) {
                throw new InvalidBookingStateException('Only pending verification bookings can be rejected.');
            }

            $cleanReason = $reason !== null && trim($reason) !== ''
                ? trim($reason)
                : 'Payment verification rejected by business owner';

            $locked->update([
                'status' => BookingStatus::Cancelled,
                'hold_expires_at' => null,
                'cancelled_reason' => $cleanReason,
            ]);

            BookingSlot::query()
                ->where('booking_id', $locked->id)
                ->update(['active_lock_key' => null]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'payment.rejected',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::PendingVerification->value],
                newValues: [
                    'status' => BookingStatus::Cancelled->value,
                    'reason' => $cleanReason,
                ],
            );

            return $locked->fresh(['business', 'slots.bookableUnit']);
        });
    }

    /**
     * Join the per-slot waitlist queue for an already locked slot.
     */
    public function joinSlotWaitlist(
        BookableUnit $unit,
        string $date,
        string $startTime,
        string $customerName,
        string $phone,
    ): Booking {
        $business = $unit->business;
        if ($business === null || ! $business->isAcceptingPublicBookings()) {
            throw new InvalidSlotRequestException('This business is currently not accepting waitlist requests.');
        }

        $cleanName = trim($customerName);
        if ($cleanName === '') {
            throw new InvalidSlotRequestException('Customer name is required.');
        }

        if (! PhoneNormalizer::isValid($phone)) {
            throw new InvalidSlotRequestException('Please provide a valid mobile number.');
        }

        $normalizedPhone = PhoneNormalizer::normalize($phone);

        return DB::transaction(function () use ($business, $unit, $date, $startTime, $cleanName, $normalizedPhone): Booking {
            $this->releaseExpiredHolds($business->id);

            $lockedUnit = BookableUnit::query()
                ->whereKey($unit->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedUnit->is_active) {
                throw new InvalidSlotRequestException('This resource is currently inactive.');
            }

            $unitsMap = collect([$lockedUnit->id => $lockedUnit]);
            $normalizedSlot = $this->normalizeAndValidateRequestedSlots($business, [[
                'bookable_unit_id' => $lockedUnit->id,
                'date' => $date,
                'start_time' => $startTime,
            ]], $unitsMap)[0];

            $lockKey = BookingSlot::makeActiveLockKey(
                $lockedUnit->id,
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
                throw new AlreadyWaitlistedException('You already hold the active reservation for this time slot.');
            }

            $alreadyQueued = BookingSlot::query()
                ->where('bookable_unit_id', $lockedUnit->id)
                ->whereDate('date', $normalizedSlot['date'])
                ->where('start_time', $normalizedSlot['start_time'])
                ->whereHas('booking', fn ($q) => $q
                    ->where('status', BookingStatus::Waitlisted->value)
                    ->where('phone', $normalizedPhone))
                ->exists();

            if ($alreadyQueued) {
                throw new AlreadyWaitlistedException('This mobile number is already on the waitlist queue for this time slot.');
            }

            $existingHours = $this->countDailyHoursForPhone($business->id, $normalizedPhone, $normalizedSlot['date']);
            if ($existingHours + 1 > $business->max_daily_hours_per_customer) {
                throw new DailyBookingLimitExceededException(
                    limit: $business->max_daily_hours_per_customer,
                    currentCount: $existingHours,
                );
            }

            $maxQueuePosition = Booking::query()
                ->where('status', BookingStatus::Waitlisted->value)
                ->whereHas('slots', fn ($q) => $q
                    ->where('bookable_unit_id', $lockedUnit->id)
                    ->whereDate('date', $normalizedSlot['date'])
                    ->where('start_time', $normalizedSlot['start_time']))
                ->max('queue_position');

            $nextPosition = ((int) $maxQueuePosition) + 1;

            $booking = Booking::query()->create([
                'booking_code' => $this->generateUniqueBookingCode('RL', $normalizedSlot['date']),
                'business_id' => $business->id,
                'customer_name' => $cleanName,
                'phone' => $normalizedPhone,
                'booking_type' => BookingType::Standard,
                'status' => BookingStatus::Waitlisted,
                'queue_position' => $nextPosition,
                'payment_method' => PaymentMethod::OnSite,
                'total_amount' => $normalizedSlot['unit_rate'],
            ]);

            $booking->slots()->create([
                'bookable_unit_id' => $lockedUnit->id,
                'date' => $normalizedSlot['date'],
                'start_time' => $normalizedSlot['start_time'],
                'end_time' => $normalizedSlot['end_time'],
                'unit_rate' => $normalizedSlot['unit_rate'],
                'active_lock_key' => null,
            ]);

            $this->auditLogger->log(
                user: null,
                business: $business,
                action: 'booking.waitlisted',
                subject: "Booking {$booking->booking_code}",
                newValues: [
                    'booking_id' => $booking->id,
                    'bookable_unit_id' => $lockedUnit->id,
                    'date' => $normalizedSlot['date'],
                    'start_time' => $normalizedSlot['start_time'],
                    'queue_position' => $nextPosition,
                ],
            );

            return $booking->load(['business', 'slots.bookableUnit']);
        });
    }

    /**
     * Cancel a booking (by guest self-cancel or staff) or mark it No-Show, releasing its active slot locks.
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
            EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $booking->business_id);
        } elseif ($newStatus === BookingStatus::NoShow) {
            throw new InvalidBookingStateException('Only business staff can mark a booking as No-Show.');
        }

        return DB::transaction(function () use ($booking, $actor, $newStatus, $reason): Booking {
            $lockedBooking = Booking::query()
                ->with('slots')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $lockedBooking->status;
            $oldQueuePosition = $lockedBooking->queue_position;

            if (in_array($oldStatus, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired], true)) {
                throw new InvalidBookingStateException('This booking is already inactive.');
            }

            if ($actor === null && $lockedBooking->booking_type !== BookingType::Standard) {
                throw new InvalidBookingStateException('Only standard customer reservations can be self-cancelled.');
            }

            if ($actor === null && ! in_array($oldStatus, [BookingStatus::PendingVerification, BookingStatus::Confirmed, BookingStatus::Waitlisted], true)) {
                throw new InvalidBookingStateException('Checked-in bookings cannot be self-cancelled.');
            }

            if ($newStatus === BookingStatus::NoShow && $oldStatus !== BookingStatus::Confirmed) {
                throw new InvalidBookingStateException('Only confirmed bookings can be marked as No-Show.');
            }

            $unitIds = $lockedBooking->slots->pluck('bookable_unit_id')->unique()->sort()->values()->all();
            if ($unitIds !== []) {
                BookableUnit::query()->whereIn('id', $unitIds)->orderBy('id')->lockForUpdate()->get();
            }

            $lockedBooking->update([
                'status' => $newStatus,
                'queue_position' => null,
                'hold_expires_at' => null,
                'cancelled_reason' => $reason !== null ? trim($reason) : null,
            ]);

            BookingSlot::query()
                ->where('booking_id', $lockedBooking->id)
                ->update(['active_lock_key' => null]);

            if ($oldStatus === BookingStatus::Waitlisted) {
                foreach ($lockedBooking->slots as $slot) {
                    $this->resequenceWaitlist(
                        $slot->bookable_unit_id,
                        $slot->date->toDateString(),
                        BookingSlot::normalizeTime((string) $slot->start_time),
                    );
                }
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedBooking->business_id,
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

            return $lockedBooking->fresh(['business', 'slots.bookableUnit']);
        });
    }

    /**
     * Manually promote the next (or specifically chosen) waitlisted customer into a Confirmed booking.
     */
    public function promoteNextInQueue(
        User $actor,
        BookableUnit $unit,
        string $date,
        string $startTime,
        ?Booking $specificWaitlistBooking = null,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $unit->business_id);

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $lockKey = BookingSlot::makeActiveLockKey($unit->id, $normalizedDate, $normalizedStart);

        try {
            return DB::transaction(function () use ($actor, $unit, $normalizedDate, $normalizedStart, $lockKey, $specificWaitlistBooking): Booking {
                BookableUnit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();
                $this->releaseExpiredHolds($unit->business_id);

                $hasActiveBooking = BookingSlot::query()
                    ->where('active_lock_key', $lockKey)
                    ->exists();

                if ($hasActiveBooking) {
                    throw new SlotAlreadyTakenException(
                        message: 'Cannot promote from waitlist while this slot still has an active booking.',
                        bookableUnitId: $unit->id,
                        date: $normalizedDate,
                        startTime: $normalizedStart,
                    );
                }

                $candidateQuery = Booking::query()
                    ->where('business_id', $unit->business_id)
                    ->where('status', BookingStatus::Waitlisted->value)
                    ->whereHas('slots', fn ($q) => $q
                        ->where('bookable_unit_id', $unit->id)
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
                    throw new EmptyWaitlistException('No waitlisted customers are queued for this time slot.');
                }

                $previousPosition = $promotedBooking->queue_position;

                $promotedBooking->update([
                    'status' => BookingStatus::Confirmed,
                    'queue_position' => null,
                ]);

                BookingSlot::query()
                    ->where('booking_id', $promotedBooking->id)
                    ->where('bookable_unit_id', $unit->id)
                    ->whereDate('date', $normalizedDate)
                    ->where('start_time', $normalizedStart)
                    ->update(['active_lock_key' => $lockKey]);

                $this->resequenceWaitlist($unit->id, $normalizedDate, $normalizedStart);

                $this->auditLogger->log(
                    user: $actor,
                    business: $unit->business_id,
                    action: 'waitlist.promoted',
                    subject: "Booking {$promotedBooking->booking_code}",
                    oldValues: [
                        'status' => BookingStatus::Waitlisted->value,
                        'queue_position' => $previousPosition,
                    ],
                    newValues: [
                        'status' => BookingStatus::Confirmed->value,
                        'bookable_unit_id' => $unit->id,
                        'date' => $normalizedDate,
                        'start_time' => $normalizedStart,
                    ],
                );

                return $promotedBooking->fresh(['business', 'slots.bookableUnit']);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new SlotAlreadyTakenException(
                    message: 'Another booking locked this slot before promotion could complete.',
                    bookableUnitId: $unit->id,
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
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $booking->business_id);

        return DB::transaction(function () use ($actor, $booking): Booking {
            $locked = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === BookingStatus::CheckedIn) {
                return $locked->load(['business', 'slots.bookableUnit']);
            }

            if ($locked->status !== BookingStatus::Confirmed) {
                throw new InvalidBookingStateException('Only confirmed bookings can be checked in.');
            }

            $locked->update(['status' => BookingStatus::CheckedIn]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'booking.checked_in',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::Confirmed->value],
                newValues: ['status' => BookingStatus::CheckedIn->value],
            );

            return $locked->fresh(['business', 'slots.bookableUnit']);
        });
    }

    /**
     * Count active (pending_verification, confirmed, checked_in, waitlisted) slots held by a phone at a business on a date.
     */
    public function countDailyHoursForPhone(int $businessId, string $phone, string $date): int
    {
        $normalizedPhone = PhoneNormalizer::normalize($phone);
        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();

        return BookingSlot::query()
            ->whereDate('date', $normalizedDate)
            ->whereHas('booking', fn ($q) => $q
                ->where('business_id', $businessId)
                ->where('phone', $normalizedPhone)
                ->whereIn('status', [
                    BookingStatus::PendingVerification->value,
                    BookingStatus::Confirmed->value,
                    BookingStatus::CheckedIn->value,
                    BookingStatus::Waitlisted->value,
                ]))
            ->count();
    }

    /**
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string}>  $requestedSlots
     * @param  Collection<int, BookableUnit>  $unitsMap
     * @return array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, unit_rate: float}>
     */
    private function normalizeAndValidateRequestedSlots(Business $business, array $requestedSlots, $unitsMap): array
    {
        $open = CarbonImmutable::parse($business->operating_open_time);
        $close = CarbonImmutable::parse($business->operating_close_time);
        $nowManila = CarbonImmutable::now('Asia/Manila');
        $maxBookableDate = $nowManila->startOfDay()->addDays(14);

        $seen = [];
        $normalized = [];

        foreach ($requestedSlots as $slot) {
            $unitId = (int) ($slot['bookable_unit_id'] ?? 0);
            $rawDate = (string) ($slot['date'] ?? '');
            $rawStart = (string) ($slot['start_time'] ?? '');

            if ($unitId <= 0 || $rawDate === '' || $rawStart === '') {
                throw new InvalidSlotRequestException('Each slot must specify a unit, date, and start time.');
            }

            /** @var BookableUnit|null $unit */
            $unit = $unitsMap->get($unitId);
            $duration = $unit ? max(15, $unit->slot_duration_minutes) : 60;

            try {
                $parsedDate = CarbonImmutable::parse($rawDate, 'Asia/Manila')->startOfDay();
                $start = CarbonImmutable::parse($rawStart);
            } catch (\Throwable) {
                throw new InvalidSlotRequestException('Invalid date or time format provided.');
            }

            $date = $parsedDate->toDateString();
            $end = $start->addMinutes($duration);

            if ($start->second !== 0 || ($duration === 60 && $start->minute !== 0)) {
                throw new InvalidSlotRequestException('Slots must align to valid schedule boundaries.');
            }

            $startTime = $start->format('H:i:s');
            $endTime = $end->format('H:i:s');

            if ($startTime < $open->format('H:i:s') || $endTime > $close->format('H:i:s')) {
                throw new InvalidSlotRequestException('Selected time slot is outside business operating hours.');
            }

            if ($parsedDate->greaterThan($maxBookableDate)) {
                throw new InvalidSlotRequestException('Reservations can only be made up to 14 days in advance.');
            }

            $slotStartManila = CarbonImmutable::parse("{$date} {$startTime}", 'Asia/Manila');
            if ($slotStartManila->lessThan($nowManila)) {
                throw new InvalidSlotRequestException('Cannot reserve or waitlist a time slot that has already started.');
            }

            $coordKey = "{$unitId}|{$date}|{$startTime}";
            if (isset($seen[$coordKey])) {
                throw new InvalidSlotRequestException('Duplicate time slots cannot be selected.');
            }

            $seen[$coordKey] = true;
            $normalized[] = [
                'bookable_unit_id' => $unitId,
                'date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'unit_rate' => $unit ? (float) $unit->rate : 0.0,
            ];
        }

        return $normalized;
    }

    private function resequenceWaitlist(int $unitId, string $date, string $startTime): void
    {
        $remaining = Booking::query()
            ->where('status', BookingStatus::Waitlisted->value)
            ->whereHas('slots', fn ($q) => $q
                ->where('bookable_unit_id', $unitId)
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
            for ($i = 0; $i < 8; $i++) {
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
