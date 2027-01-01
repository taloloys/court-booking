<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\GroupSessionStatus;
use App\Enums\PaymentDenialReason;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\RegistrationStatus;
use App\Enums\StaffPermission;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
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
use App\Models\GroupSession;
use App\Models\GroupSessionRegistration;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SlotBookingService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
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
            $sessionIds = $this->linkedOpenPlaySessionIds($expired);

            DB::transaction(function () use ($expired, $sessionIds, &$released): void {
                $openPlayContext = $this->lockLinkedOpenPlayContext($expired->id, $sessionIds);

                $locked = Booking::query()->whereKey($expired->id)->lockForUpdate()->first();
                if ($locked === null || $locked->status !== BookingStatus::PendingVerification) {
                    return;
                }

                if ($locked->payment_submitted_at !== null) {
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

                $this->syncLinkedGroupSessionRegistration($locked, cancelRegistration: true, resetPayment: true, lockedContext: $openPlayContext);

                $this->auditLogger->log(
                    user: null,
                    business: $locked->business_id,
                    action: 'booking.hold_expired',
                    subject: "Booking {$locked->booking_code}",
                    oldValues: ['status' => BookingStatus::PendingVerification->value],
                    newValues: ['status' => BookingStatus::Expired->value],
                );

                $this->notificationService->notifyBusinessTeam(
                    business: $locked->business_id,
                    type: 'booking.hold_expired',
                    title: 'QR Payment Hold Expired',
                    body: "Hold for {$locked->customer_name} ({$locked->booking_code}) expired and the slot returned to availability.",
                    actionUrl: '/owner',
                    severity: UserNotification::SEVERITY_WARNING,
                    requiredStaffPermission: StaffPermission::VerifyQrPayments,
                    bookingCode: $locked->booking_code,
                );

                $this->notificationService->notifyGuestBooking(
                    bookingCode: $locked->booking_code,
                    business: $locked->business_id,
                    type: 'booking.hold_expired',
                    title: 'Payment Hold Expired',
                    body: "Your QR hold for {$locked->booking_code} expired before verification and the slot was released.",
                    severity: UserNotification::SEVERITY_DANGER,
                );

                $released++;
            }, attempts: 3);
        }

        return $released;
    }

    /**
     * Atomically reserve one or more available slots under a payment-first temporary hold.
     * Public online bookings require direct e-wallet payment (GCash or Maya); slot locks remain
     * pending_verification until a payment receipt screenshot is uploaded.
     *
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string, duration_minutes?: int}>  $requestedSlots
     */
    public function bookAvailableSlots(
        Business $business,
        string $customerName,
        string $phone,
        array $requestedSlots,
        PaymentMethod $paymentMethod = PaymentMethod::GCash,
        ?string $specialInstructions = null,
    ): Booking {
        if (! $business->isAcceptingPublicBookings()) {
            throw new InvalidSlotRequestException('This business is currently not accepting online reservations.');
        }

        $cleanName = trim($customerName);
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 100) {
            throw new InvalidSlotRequestException('Customer name must be between 2 and 100 characters.');
        }

        if (! PhoneNormalizer::isValid($phone)) {
            throw new InvalidSlotRequestException('Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09175550194).');
        }

        $normalizedPhone = PhoneNormalizer::normalize($phone);
        $cleanInstructions = $specialInstructions !== null ? mb_substr(trim($specialInstructions), 0, 500) : '';
        $cleanInstructions = $cleanInstructions !== '' ? $cleanInstructions : null;

        if ($requestedSlots === []) {
            throw new InvalidSlotRequestException('Select at least one available time slot.');
        }

        try {
            return DB::transaction(function () use (
                $business,
                $cleanName,
                $normalizedPhone,
                $cleanInstructions,
                $requestedSlots,
                $paymentMethod,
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

                $minutesByDate = [];
                foreach ($normalizedRequests as $req) {
                    $minutesByDate[$req['date']] = ($minutesByDate[$req['date']] ?? 0) + $req['duration_minutes'];
                }

                foreach ($minutesByDate as $date => $requestedMinutesForDate) {
                    $existingMinutes = $this->countDailyMinutesForPhone($business->id, $normalizedPhone, $date);
                    $maxMinutes = $business->max_daily_hours_per_customer * 60;
                    if ($existingMinutes + $requestedMinutesForDate > $maxMinutes) {
                        throw new DailyBookingLimitExceededException(
                            limit: $business->max_daily_hours_per_customer,
                            currentCount: (int) ceil($existingMinutes / 60),
                        );
                    }
                }

                // Atomic range-overlap guard (covers both exact 1h/30m matches, partial overlaps, and 23:00-00:00 midnight slots)
                foreach ($normalizedRequests as $req) {
                    $overlappingExists = BookingSlot::query()
                        ->where('bookable_unit_id', $req['bookable_unit_id'])
                        ->whereDate('date', $req['date'])
                        ->whereNotNull('active_lock_key')
                        ->overlappingTimeRange($req['start_time'], $req['end_time'])
                        ->exists();

                    if ($overlappingExists) {
                        throw new SlotAlreadyTakenException(
                            message: 'One of your selected slots was just reserved. You can join its waitlist queue instead.',
                            bookableUnitId: $req['bookable_unit_id'],
                            date: $req['date'],
                            startTime: $req['start_time'],
                        );
                    }
                }

                $normalizedRequests = $this->applyHalfHourContinuationCap(
                    business: $business,
                    normalizedPhone: $normalizedPhone,
                    normalizedRequests: $normalizedRequests,
                    unitsMap: $lockedUnits,
                );

                $normalizedRequests = $this->applyConsumableTablePricing(
                    normalizedRequests: $normalizedRequests,
                    unitsMap: $lockedUnits,
                );

                $holdMinutes = max(5, (int) $business->payment_hold_minutes);
                $holdExpiresAt = now()->addMinutes($holdMinutes);

                $totalAmount = round(array_reduce(
                    $normalizedRequests,
                    static fn (float $sum, array $req): float => $sum + $req['unit_rate'],
                    0.0,
                ), 2);

                $isFreeReservation = $totalAmount <= 0.0;

                if (! $isFreeReservation) {
                    if (! $business->hasOnlinePaymentConfigured()) {
                        throw new InvalidSlotRequestException("{$business->name} has not finished setting up online payment details yet.");
                    }

                    if (! $paymentMethod->requiresQrProof()) {
                        throw new InvalidSlotRequestException('Online reservations require direct online payment (GCash, Maya, GoTyme, MariBank, or Bank Transfer).');
                    }

                    if (! $business->acceptsPublicPaymentMethod($paymentMethod)) {
                        throw new InvalidSlotRequestException("{$paymentMethod->label()} is not accepted by {$business->name}.");
                    }
                }

                $consumableCredit = array_reduce(
                    $normalizedRequests,
                    static function (float $sum, array $req) use ($lockedUnits): float {
                        /** @var BookableUnit|null $unit */
                        $unit = $lockedUnits->get($req['bookable_unit_id']);

                        return ($unit && $unit->isConsumable()) ? ($sum + $req['unit_rate']) : $sum;
                    },
                    0.0,
                );

                $firstDate = $normalizedRequests[0]['date'];
                $resolvedPaymentMethod = $isFreeReservation ? PaymentMethod::OnSite : $paymentMethod;
                $booking = Booking::query()->create([
                    'booking_code' => $this->generateUniqueBookingCode('MR', $firstDate),
                    'business_id' => $business->id,
                    'customer_name' => $cleanName,
                    'phone' => $normalizedPhone,
                    'special_instructions' => $cleanInstructions,
                    'booking_type' => BookingType::Standard,
                    'status' => $isFreeReservation ? BookingStatus::Confirmed : BookingStatus::PendingVerification,
                    'queue_position' => null,
                    'payment_method' => $resolvedPaymentMethod,
                    'total_amount' => $totalAmount,
                    'is_consumable' => $consumableCredit > 0,
                    'consumable_credit' => round($consumableCredit, 2),
                    'consumable_balance_due' => 0.0,
                    'payment_proof_path' => null,
                    'payment_submitted_at' => null,
                    'payment_verified_at' => $isFreeReservation ? now() : null,
                    'payment_verified_by_user_id' => null,
                    'hold_expires_at' => $isFreeReservation ? null : $holdExpiresAt,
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
                    action: $isFreeReservation ? 'booking.confirmed' : 'booking.hold_created',
                    subject: "Booking {$booking->booking_code}",
                    newValues: [
                        'booking_id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'customer_name' => $cleanName,
                        'payment_method' => $resolvedPaymentMethod->value,
                        'total_amount' => $totalAmount,
                        'slots_count' => count($normalizedRequests),
                        'auto_confirm_mode' => (bool) $business->auto_confirm_bookings,
                        'free_reservation' => $isFreeReservation,
                    ],
                );

                $loadedBooking = $booking->load(['business', 'slots.bookableUnit']);
                $firstUnitName = $loadedBooking->slots->first()?->bookableUnit?->name ?? $business->unit_label;
                $firstTimeLabel = CarbonImmutable::parse($normalizedRequests[0]['start_time'])->format('g:i A');
                $slotCountLabel = count($normalizedRequests) > 1 ? ' (+'.(count($normalizedRequests) - 1).' more)' : '';
                $amountLabel = $totalAmount > 0 ? ' · ₱'.number_format($totalAmount, 0) : ' · Free';

                if ($isFreeReservation) {
                    $this->notificationService->notifyBusinessTeam(
                        business: $business,
                        type: 'booking.confirmed',
                        title: 'New Free Reservation Confirmed',
                        body: "{$cleanName} reserved {$firstUnitName} ({$firstDate} {$firstTimeLabel}{$slotCountLabel}{$amountLabel}).",
                        actionUrl: "/owner?date={$firstDate}",
                        severity: UserNotification::SEVERITY_SUCCESS,
                        requiredStaffPermission: StaffPermission::CheckIn,
                        bookingCode: $booking->booking_code,
                    );

                    $this->notificationService->notifyGuestBooking(
                        bookingCode: $booking->booking_code,
                        business: $business,
                        type: 'booking.confirmed',
                        title: "Reservation Confirmed ({$business->name})",
                        body: "{$firstUnitName} ({$firstTimeLabel}) is confirmed (Free reservation). Your Check-In QR is ready.",
                        severity: UserNotification::SEVERITY_SUCCESS,
                    );
                } else {
                    $this->notificationService->notifyBusinessTeam(
                        business: $business,
                        type: 'booking.hold_created',
                        title: 'New Payment Hold',
                        body: "{$cleanName} placed a {$holdMinutes}m payment hold on {$firstUnitName} ({$firstDate} {$firstTimeLabel}{$slotCountLabel}{$amountLabel}).",
                        actionUrl: "/owner?date={$firstDate}",
                        severity: UserNotification::SEVERITY_WARNING,
                        requiredStaffPermission: StaffPermission::VerifyQrPayments,
                        bookingCode: $booking->booking_code,
                    );

                    $guestNextStep = $business->auto_confirm_bookings
                        ? "Upload your {$paymentMethod->shortLabel()} receipt screenshot within {$holdMinutes} minutes to instantly unlock your Check-In QR (verified on-site)."
                        : "Upload your {$paymentMethod->shortLabel()} receipt screenshot within {$holdMinutes} minutes for owner/staff verification.";

                    $this->notificationService->notifyGuestBooking(
                        bookingCode: $booking->booking_code,
                        business: $business,
                        type: 'booking.hold_created',
                        title: "Slot Held — Submit Payment Proof ({$business->name})",
                        body: "{$firstUnitName} ({$firstTimeLabel}) is temporarily held. {$guestNextStep}",
                        severity: UserNotification::SEVERITY_WARNING,
                    );
                }

                return $loadedBooking;
            });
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
     * Submit direct-to-owner GCash/Maya receipt screenshot for owner/staff verification.
     * In Auto-Accept mode, uploading a valid receipt immediately confirms the booking and unlocks Check-In QR for on-site verification.
     * In Manual Verification mode, stops the expiry timer and queues the booking for owner/staff approval or denial with reason.
     */
    public function submitPaymentProof(
        Booking $booking,
        string $proofPath,
        ?PaymentMethod $paymentMethod = null,
        ?string $paymentProofNote = null,
    ): Booking {
        $cleanProofPath = trim($proofPath);
        if ($cleanProofPath === '') {
            throw new InvalidBookingStateException('Please upload a screenshot of your online payment receipt.');
        }

        $cleanProofNote = $paymentProofNote !== null ? mb_substr(trim($paymentProofNote), 0, 500) : '';
        $cleanProofNote = $cleanProofNote !== '' ? $cleanProofNote : null;

        $sessionIds = $this->linkedOpenPlaySessionIds($booking);

        $result = DB::transaction(function () use ($booking, $cleanProofPath, $paymentMethod, $cleanProofNote, $sessionIds): ?Booking {
            $openPlayContext = $this->lockLinkedOpenPlayContext($booking->id, $sessionIds);
            $lockedRegs = $openPlayContext['registrations'];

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
                $this->syncLinkedGroupSessionRegistration($locked, cancelRegistration: true, resetPayment: true, lockedContext: $openPlayContext);

                return null;
            }

            if ($locked->booking_type === BookingType::GroupSession
                && ($lockedRegs->isEmpty() || $lockedRegs->every(fn (GroupSessionRegistration $reg): bool => $reg->status === RegistrationStatus::Cancelled))
            ) {
                throw new InvalidBookingStateException('Your Open Play registration is no longer active and cannot be confirmed.');
            }

            $business = Business::query()->findOrFail($locked->business_id);

            $resolvedMethod = $paymentMethod ?? $locked->payment_method;
            if (! $resolvedMethod->requiresQrProof()) {
                throw new InvalidBookingStateException('Select an accepted online payment method before submitting payment proof.');
            }

            if ($paymentMethod !== null && ! $business->acceptsPublicPaymentMethod($paymentMethod)) {
                throw new InvalidBookingStateException("{$paymentMethod->label()} is not accepted by {$business->name}.");
            }

            $isAutoConfirm = (bool) $business->auto_confirm_bookings;

            if ($isAutoConfirm) {
                $locked->update([
                    'payment_method' => $resolvedMethod,
                    'payment_proof_path' => $cleanProofPath,
                    'payment_proof_note' => $cleanProofNote,
                    'payment_submitted_at' => now(),
                    'payment_verified_at' => now(),
                    'payment_verified_by_user_id' => null,
                    'status' => BookingStatus::Confirmed,
                    'hold_expires_at' => null,
                ]);

                if ($lockedRegs->isNotEmpty()) {
                    foreach ($lockedRegs as $reg) {
                        if ($reg->status !== RegistrationStatus::Cancelled) {
                            $reg->update([
                                'payment_status' => GroupSessionRegistration::PAYMENT_PAID,
                                'payment_method' => $resolvedMethod->value,
                                'amount_paid' => (float) $locked->total_amount,
                                'paid_at' => now(),
                            ]);
                        }
                    }
                }

                $this->auditLogger->log(
                    user: null,
                    business: $locked->business_id,
                    action: 'payment.auto_confirmed',
                    subject: "Booking {$locked->booking_code}",
                    oldValues: ['status' => BookingStatus::PendingVerification->value],
                    newValues: [
                        'status' => BookingStatus::Confirmed->value,
                        'payment_method' => $resolvedMethod->value,
                        'has_proof_image' => true,
                    ],
                );

                $freshBooking = $locked->fresh(['business', 'slots.bookableUnit']);
                $firstSlot = $freshBooking->slots->first();
                $slotDate = $firstSlot?->date?->toDateString();
                $firstUnitName = $firstSlot?->bookableUnit?->name ?? $business->unit_label;
                $firstTimeLabel = $firstSlot?->start_time
                    ? CarbonImmutable::parse($firstSlot->start_time)->format('g:i A')
                    : '';

                $this->notificationService->notifyBusinessTeam(
                    business: $business,
                    type: 'booking.confirmed',
                    title: 'New Auto-Accepted Reservation',
                    body: "{$locked->customer_name} uploaded a {$resolvedMethod->shortLabel()} receipt for {$firstUnitName} ({$slotDate} {$firstTimeLabel} · {$freshBooking->formattedTotalAmount()}). Ready for on-site verification.",
                    actionUrl: $slotDate ? "/owner?date={$slotDate}" : '/owner',
                    severity: UserNotification::SEVERITY_SUCCESS,
                    bookingCode: $locked->booking_code,
                );

                $this->notificationService->notifyGuestBooking(
                    bookingCode: $locked->booking_code,
                    business: $business,
                    type: 'booking.confirmed',
                    title: "Reservation Confirmed — {$business->name}",
                    body: "Payment receipt received. Your Digital Check-In QR Pass for {$locked->booking_code} is now unlocked and will be verified on-site.",
                    severity: UserNotification::SEVERITY_SUCCESS,
                );

                return $freshBooking;
            }

            $locked->update([
                'payment_method' => $resolvedMethod,
                'payment_proof_path' => $cleanProofPath,
                'payment_proof_note' => $cleanProofNote,
                'payment_submitted_at' => now(),
                'hold_expires_at' => null,
            ]);

            $this->auditLogger->log(
                user: null,
                business: $locked->business_id,
                action: 'payment.proof_submitted',
                subject: "Booking {$locked->booking_code}",
                newValues: [
                    'payment_method' => $resolvedMethod->value,
                    'has_proof_image' => true,
                ],
            );

            $freshBooking = $locked->fresh(['business', 'slots.bookableUnit']);
            $slotDate = $freshBooking->slots->first()?->date?->toDateString();

            $this->notificationService->notifyBusinessTeam(
                business: $locked->business_id,
                type: 'payment.proof_submitted',
                title: 'Payment Receipt Ready for Review',
                body: "{$locked->customer_name} uploaded a {$resolvedMethod->shortLabel()} receipt for {$locked->booking_code} ({$freshBooking->formattedTotalAmount()}).",
                actionUrl: $slotDate ? "/owner?date={$slotDate}" : '/owner',
                severity: UserNotification::SEVERITY_WARNING,
                requiredStaffPermission: StaffPermission::VerifyQrPayments,
                bookingCode: $locked->booking_code,
            );

            $this->notificationService->notifyGuestBooking(
                bookingCode: $locked->booking_code,
                business: $business,
                type: 'payment.proof_submitted',
                title: 'Payment Receipt Submitted — Awaiting Approval',
                body: "Receipt screenshot received for {$locked->booking_code}. Your Check-In QR will unlock once {$business->name} reviews and approves your payment.",
                severity: UserNotification::SEVERITY_INFO,
            );

            return $freshBooking;
        }, attempts: 3);

        if ($result === null) {
            throw new InvalidBookingStateException('Your payment hold has expired and the slot has been released.');
        }

        return $result;
    }

    /**
     * Business Owner (or authorized staff) approves a pending QR payment hold, confirming the booking.
     * Supports direct approval without uploaded proof when settled on-site (logged in audit trail).
     */
    public function approvePendingBooking(User $actor, Booking $booking): Booking
    {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::VerifyQrPayments);

        $sessionIds = $this->linkedOpenPlaySessionIds($booking);

        return DB::transaction(function () use ($actor, $booking, $sessionIds): Booking {
            $openPlayContext = $this->lockLinkedOpenPlayContext($booking->id, $sessionIds);
            $lockedRegs = $openPlayContext['registrations'];

            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BookingStatus::Confirmed) {
                return $locked->load(['business', 'slots.bookableUnit']);
            }

            if ($locked->status !== BookingStatus::PendingVerification) {
                throw new InvalidBookingStateException('Only pending verification bookings can be approved.');
            }

            if ($locked->booking_type === BookingType::GroupSession
                && ($lockedRegs->isEmpty() || $lockedRegs->every(fn (GroupSessionRegistration $reg): bool => $reg->status === RegistrationStatus::Cancelled))
            ) {
                throw new InvalidBookingStateException('Cannot confirm an Open Play booking whose registration has been cancelled.');
            }

            $approvedWithoutProof = $locked->payment_submitted_at === null && $locked->payment_proof_path === null;

            $locked->update([
                'status' => BookingStatus::Confirmed,
                'hold_expires_at' => null,
                'payment_verified_at' => now(),
                'payment_verified_by_user_id' => $actor->id,
            ]);

            if ($lockedRegs->isNotEmpty()) {
                foreach ($lockedRegs as $reg) {
                    if ($reg->status !== RegistrationStatus::Cancelled) {
                        $reg->update([
                            'payment_status' => GroupSessionRegistration::PAYMENT_PAID,
                            'payment_method' => $locked->payment_method?->value ?? PaymentMethod::GCash->value,
                            'amount_paid' => (float) $locked->total_amount,
                            'paid_at' => now(),
                        ]);
                    }
                }
            }

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'payment.approved',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::PendingVerification->value],
                newValues: [
                    'status' => BookingStatus::Confirmed->value,
                    'approved_without_proof' => $approvedWithoutProof,
                ],
            );

            $fresh = $locked->fresh(['business', 'slots.bookableUnit']);
            $slotDate = $fresh->slots->first()?->date?->toDateString();

            $this->notificationService->notifyGuestBooking(
                bookingCode: $fresh->booking_code,
                business: $fresh->business_id,
                type: 'payment.approved',
                title: 'Payment Verified & Booking Confirmed!',
                body: "Your reservation {$fresh->booking_code} at ".($fresh->business?->name ?? 'the venue').' is confirmed. Your Check-In QR Pass is now unlocked!',
                severity: UserNotification::SEVERITY_SUCCESS,
            );

            if ($actor->isBusinessStaff()) {
                $this->notificationService->notifyBusinessOwners(
                    business: $fresh->business_id,
                    type: 'payment.approved',
                    title: 'QR Payment Approved by Staff',
                    body: "{$actor->name} approved QR payment for {$fresh->customer_name} ({$fresh->booking_code}).",
                    actionUrl: $slotDate ? "/owner?date={$slotDate}" : '/owner',
                    severity: UserNotification::SEVERITY_SUCCESS,
                    excludeUserId: $actor->id,
                    bookingCode: $fresh->booking_code,
                );
            }

            return $fresh;
        }, attempts: 3);
    }

    /**
     * Business Owner (or authorized staff) rejects a pending QR payment hold and immediately releases the slot lock.
     */
    public function rejectPendingBooking(
        User $actor,
        Booking $booking,
        PaymentDenialReason|string|null $reason = null,
        ?string $customNote = null,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::VerifyQrPayments);

        [$reasonCode, $cleanReason] = $this->resolveDenialReason($reason, $customNote, PaymentDenialReason::PaymentNotReceived);

        $sessionIds = $this->linkedOpenPlaySessionIds($booking);

        return DB::transaction(function () use ($actor, $booking, $sessionIds, $reasonCode, $cleanReason): Booking {
            $openPlayContext = $this->lockLinkedOpenPlayContext($booking->id, $sessionIds);

            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BookingStatus::PendingVerification) {
                throw new InvalidBookingStateException('Only pending verification bookings can be rejected.');
            }

            $locked->update([
                'status' => BookingStatus::Cancelled,
                'hold_expires_at' => null,
                'cancelled_reason' => $cleanReason,
                'payment_denied_at' => now(),
                'payment_denied_by_user_id' => $actor->id,
            ]);

            BookingSlot::query()
                ->where('booking_id', $locked->id)
                ->update(['active_lock_key' => null]);

            $this->syncLinkedGroupSessionRegistration($locked, cancelRegistration: true, resetPayment: true, lockedContext: $openPlayContext);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'payment.rejected',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::PendingVerification->value],
                newValues: [
                    'status' => BookingStatus::Cancelled->value,
                    'reason_code' => $reasonCode,
                    'reason' => $cleanReason,
                ],
            );

            $fresh = $locked->fresh(['business', 'slots.bookableUnit']);
            $slotDate = $fresh->slots->first()?->date?->toDateString();

            $this->notificationService->notifyGuestBooking(
                bookingCode: $fresh->booking_code,
                business: $fresh->business_id,
                type: 'payment.rejected',
                title: 'Payment Verification Rejected',
                body: "Reservation {$fresh->booking_code} was released: {$cleanReason}.",
                severity: UserNotification::SEVERITY_DANGER,
            );

            if ($actor->isBusinessStaff()) {
                $this->notificationService->notifyBusinessOwners(
                    business: $fresh->business_id,
                    type: 'payment.rejected',
                    title: 'QR Payment Rejected by Staff',
                    body: "{$actor->name} rejected QR payment for {$fresh->customer_name} ({$fresh->booking_code}). Reason: {$cleanReason}.",
                    actionUrl: $slotDate ? "/owner?date={$slotDate}" : '/owner',
                    severity: UserNotification::SEVERITY_WARNING,
                    excludeUserId: $actor->id,
                    bookingCode: $fresh->booking_code,
                );
            }

            return $fresh;
        }, attempts: 3);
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
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 100) {
            throw new InvalidSlotRequestException('Customer name must be between 2 and 100 characters.');
        }

        if (! PhoneNormalizer::isValid($phone)) {
            throw new InvalidSlotRequestException('Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09175550194).');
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
            $requestedEntry = [
                'bookable_unit_id' => $lockedUnit->id,
                'date' => $date,
                'start_time' => $startTime,
            ];

            if ($lockedUnit->allow_half_hour) {
                try {
                    $parsedOpen = CarbonImmutable::parse($business->operating_open_time);
                    $parsedStart = CarbonImmutable::parse($startTime);
                    $openMins = ($parsedOpen->hour * 60) + $parsedOpen->minute;
                    $startMins = ($parsedStart->hour * 60) + $parsedStart->minute;
                    $unitDuration = max(15, (int) $lockedUnit->slot_duration_minutes);

                    if (($startMins - $openMins) % $unitDuration !== 0 && ($startMins - $openMins) % 30 === 0) {
                        $requestedEntry['duration_minutes'] = 30;
                    }
                } catch (\Throwable) {
                    // Let normalizeAndValidateRequestedSlots raise the standard format error
                }
            }

            $normalizedSlot = $this->normalizeAndValidateRequestedSlots($business, [$requestedEntry], $unitsMap)[0];

            $overlappingSlots = BookingSlot::query()
                ->with('booking')
                ->where('bookable_unit_id', $lockedUnit->id)
                ->whereDate('date', $normalizedSlot['date'])
                ->whereNotNull('active_lock_key')
                ->overlappingTimeRange($normalizedSlot['start_time'], $normalizedSlot['end_time'])
                ->get()
                ->filter(static fn (BookingSlot $slot): bool => $slot->booking !== null);

            if ($overlappingSlots->isEmpty()) {
                throw new SlotNotBookedException('This slot is currently available — you can book it directly without joining the waitlist.');
            }

            if ($overlappingSlots->every(static fn (BookingSlot $slot): bool => $slot->booking->booking_type === BookingType::WalkIn)) {
                throw new SlotNotBookedException('Walk-in blocked slots are managed on-site and do not accept waitlist requests.');
            }

            if ($overlappingSlots->contains(static fn (BookingSlot $slot): bool => $slot->booking->phone === $normalizedPhone)) {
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
            $unitRate = round((float) $normalizedSlot['unit_rate'], 2);
            $isConsumableUnit = $lockedUnit->isConsumable() && $unitRate > 0.0;

            $booking = Booking::query()->create([
                'booking_code' => $this->generateUniqueBookingCode('MR', $normalizedSlot['date']),
                'business_id' => $business->id,
                'customer_name' => $cleanName,
                'phone' => $normalizedPhone,
                'booking_type' => BookingType::Standard,
                'status' => BookingStatus::Waitlisted,
                'queue_position' => $nextPosition,
                'payment_method' => PaymentMethod::OnSite,
                'total_amount' => $unitRate,
                'is_consumable' => $isConsumableUnit,
                'consumable_credit' => $isConsumableUnit ? $unitRate : 0.0,
                'consumable_balance_due' => 0.0,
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

            $waitlistTimeLabel = CarbonImmutable::parse($normalizedSlot['start_time'])->format('g:i A');
            $this->notificationService->notifyBusinessTeam(
                business: $business,
                type: 'booking.waitlisted',
                title: "New Waitlist Entry (#{$nextPosition})",
                body: "{$cleanName} joined the waitlist for {$lockedUnit->name} on {$normalizedSlot['date']} at {$waitlistTimeLabel}.",
                actionUrl: "/owner?date={$normalizedSlot['date']}",
                severity: UserNotification::SEVERITY_INFO,
                requiredStaffPermission: StaffPermission::ManageWaitlists,
                bookingCode: $booking->booking_code,
            );

            $this->notificationService->notifyGuestBooking(
                bookingCode: $booking->booking_code,
                business: $business,
                type: 'booking.waitlisted',
                title: "Waitlisted (#{$nextPosition} in Queue) — {$business->name}",
                body: "You're #{$nextPosition} in line for {$lockedUnit->name} on {$normalizedSlot['date']} at {$waitlistTimeLabel}. You'll be notified here if promoted.",
                severity: UserNotification::SEVERITY_INFO,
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
            if ($newStatus === BookingStatus::NoShow) {
                EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::MarkNoShow);
            } else {
                EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $booking->business_id);
            }
        } elseif ($newStatus === BookingStatus::NoShow) {
            throw new InvalidBookingStateException('Only business staff can mark a booking as No-Show.');
        }

        $sessionIds = $this->linkedOpenPlaySessionIds($booking);

        return DB::transaction(function () use ($booking, $sessionIds, $actor, $newStatus, $reason): Booking {
            $openPlayContext = $this->lockLinkedOpenPlayContext($booking->id, $sessionIds);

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

            if ($actor === null && $lockedBooking->booking_type !== BookingType::Standard && ! $lockedBooking->isOpenPlayParticipantBooking()) {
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

            $this->syncLinkedGroupSessionRegistration($lockedBooking, cancelRegistration: true, resetPayment: $oldStatus === BookingStatus::PendingVerification, lockedContext: $openPlayContext);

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

            $fresh = $lockedBooking->fresh(['business', 'slots.bookableUnit']);
            $slotDate = $fresh->slots->first()?->date?->toDateString();

            if ($actor === null) {
                $this->notificationService->notifyBusinessTeam(
                    business: $fresh->business_id,
                    type: 'booking.cancelled',
                    title: 'Customer Cancelled Booking',
                    body: "{$fresh->customer_name} cancelled {$fresh->booking_code}. The slot is now open.",
                    actionUrl: $slotDate ? "/owner?date={$slotDate}" : '/owner',
                    severity: UserNotification::SEVERITY_WARNING,
                    requiredStaffPermission: StaffPermission::ManageWaitlists,
                    bookingCode: $fresh->booking_code,
                );
            } else {
                $isNoShow = $newStatus === BookingStatus::NoShow;
                $this->notificationService->notifyGuestBooking(
                    bookingCode: $fresh->booking_code,
                    business: $fresh->business_id,
                    type: $isNoShow ? 'booking.no_show' : 'booking.cancelled',
                    title: $isNoShow ? 'Booking Marked as No-Show' : 'Reservation Cancelled by Venue',
                    body: $isNoShow
                        ? "Booking {$fresh->booking_code} was marked No-Show and its slot was released."
                        : "Booking {$fresh->booking_code} was cancelled".($fresh->cancelled_reason ? ": {$fresh->cancelled_reason}." : '.'),
                    severity: UserNotification::SEVERITY_DANGER,
                );

                if ($actor->isBusinessStaff()) {
                    $this->notificationService->notifyBusinessOwners(
                        business: $fresh->business_id,
                        type: $isNoShow ? 'booking.no_show' : 'booking.cancelled',
                        title: $isNoShow ? 'Booking Marked No-Show by Staff' : 'Booking Cancelled by Staff',
                        body: "{$actor->name} marked {$fresh->customer_name} ({$fresh->booking_code}) as {$newStatus->label()}.",
                        actionUrl: $slotDate ? "/owner?date={$slotDate}" : '/owner',
                        severity: UserNotification::SEVERITY_WARNING,
                        excludeUserId: $actor->id,
                        bookingCode: $fresh->booking_code,
                    );
                }
            }

            return $fresh;
        }, attempts: 3);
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
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $unit->business_id, StaffPermission::ManageWaitlists);

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $lockKey = BookingSlot::makeActiveLockKey($unit->id, $normalizedDate, $normalizedStart);

        try {
            $this->releaseExpiredHolds($unit->business_id);

            return DB::transaction(function () use ($actor, $unit, $normalizedDate, $normalizedStart, $lockKey, $specificWaitlistBooking): Booking {
                $lockedUnit = BookableUnit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();

                $slotDuration = max(15, (int) $lockedUnit->slot_duration_minutes);
                $normalizedEnd = CarbonImmutable::parse($normalizedStart)->addMinutes($slotDuration)->format('H:i:s');

                $hasActiveBooking = BookingSlot::query()
                    ->where('bookable_unit_id', $lockedUnit->id)
                    ->whereDate('date', $normalizedDate)
                    ->whereNotNull('active_lock_key')
                    ->overlappingTimeRange($normalizedStart, $normalizedEnd)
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
                $business = Business::query()->findOrFail($unit->business_id);
                $holdMinutes = max(5, (int) $business->payment_hold_minutes);
                $holdExpiresAt = now()->addMinutes($holdMinutes);
                $isFree = round((float) $promotedBooking->total_amount, 2) <= 0.0;
                $isConsumableUnit = $lockedUnit->isConsumable() && ! $isFree;

                $promotedBooking->update([
                    'status' => $isFree ? BookingStatus::Confirmed : BookingStatus::PendingVerification,
                    'queue_position' => null,
                    'hold_expires_at' => $isFree ? null : $holdExpiresAt,
                    'payment_verified_at' => $isFree ? now() : null,
                    'is_consumable' => $promotedBooking->is_consumable || $isConsumableUnit,
                    'consumable_credit' => ($promotedBooking->is_consumable && (float) $promotedBooking->consumable_credit > 0)
                        ? (float) $promotedBooking->consumable_credit
                        : ($isConsumableUnit ? round((float) $promotedBooking->total_amount, 2) : 0.0),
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
                        'status' => ($isFree ? BookingStatus::Confirmed : BookingStatus::PendingVerification)->value,
                        'bookable_unit_id' => $unit->id,
                        'date' => $normalizedDate,
                        'start_time' => $normalizedStart,
                        'hold_expires_at' => $isFree ? null : $holdExpiresAt->toIso8601String(),
                    ],
                );

                $freshPromoted = $promotedBooking->fresh(['business', 'slots.bookableUnit']);
                $promotedTimeLabel = CarbonImmutable::parse($normalizedStart)->format('g:i A');

                $this->notificationService->notifyGuestBooking(
                    bookingCode: $freshPromoted->booking_code,
                    business: $unit->business_id,
                    type: 'waitlist.promoted',
                    title: 'You Were Promoted from the Waitlist!',
                    body: $isFree
                        ? "Your spot for {$unit->name} on {$normalizedDate} at {$promotedTimeLabel} is now confirmed (Free reservation). Your Check-In QR is ready."
                        : "Your spot for {$unit->name} on {$normalizedDate} at {$promotedTimeLabel} is now held for {$holdMinutes} minutes. Upload your online payment receipt screenshot on your pass to unlock your Check-In QR.",
                    severity: UserNotification::SEVERITY_SUCCESS,
                );

                if ($actor->isBusinessStaff()) {
                    $this->notificationService->notifyBusinessOwners(
                        business: $unit->business_id,
                        type: 'waitlist.promoted',
                        title: 'Waitlist Promoted by Staff',
                        body: "{$actor->name} promoted {$freshPromoted->customer_name} ({$freshPromoted->booking_code}) into {$unit->name} ({$promotedTimeLabel}).",
                        actionUrl: "/owner?date={$normalizedDate}",
                        severity: UserNotification::SEVERITY_INFO,
                        excludeUserId: $actor->id,
                        bookingCode: $freshPromoted->booking_code,
                    );
                }

                return $freshPromoted;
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
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::CheckIn);

        $sessionIds = $this->linkedOpenPlaySessionIds($booking);

        return DB::transaction(function () use ($actor, $booking, $sessionIds): Booking {
            $openPlayContext = $this->lockLinkedOpenPlayContext($booking->id, $sessionIds);
            $lockedSessions = $openPlayContext['sessions'];
            $lockedRegs = $openPlayContext['registrations'];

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

            if ($lockedRegs->isNotEmpty()) {
                foreach ($lockedRegs as $reg) {
                    $session = $lockedSessions->get($reg->group_session_id);
                    if ($reg->status === RegistrationStatus::Cancelled || ($session !== null && in_array($session->status, [GroupSessionStatus::Cancelled, GroupSessionStatus::Completed], true))) {
                        throw new InvalidBookingStateException('Cannot check in a cancelled or ended Open Play pass.');
                    }

                    if ($reg->status === RegistrationStatus::Registered) {
                        $nextOrder = ((int) GroupSessionRegistration::query()
                            ->where('group_session_id', $reg->group_session_id)
                            ->max('rotation_order')) + 1;

                        $reg->update([
                            'status' => RegistrationStatus::CheckedIn,
                            'rotation_order' => $nextOrder,
                        ]);
                    }
                }
            }

            $locked->update([
                'status' => BookingStatus::CheckedIn,
                'checked_in_at' => $locked->checked_in_at ?? now(),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'booking.checked_in',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => BookingStatus::Confirmed->value],
                newValues: ['status' => BookingStatus::CheckedIn->value],
            );

            $fresh = $locked->fresh(['business', 'slots.bookableUnit']);
            $slotDate = $fresh->slots->first()?->date?->toDateString();

            $this->notificationService->notifyGuestBooking(
                bookingCode: $fresh->booking_code,
                business: $fresh->business_id,
                type: 'booking.checked_in',
                title: 'Checked In — You\'re All Set!',
                body: "Your Digital QR Pass {$fresh->booking_code} was verified at reception.",
                severity: UserNotification::SEVERITY_SUCCESS,
            );

            if ($actor->isBusinessStaff()) {
                $this->notificationService->notifyBusinessOwners(
                    business: $fresh->business_id,
                    type: 'booking.checked_in',
                    title: 'Customer Checked In by Staff',
                    body: "{$actor->name} checked in {$fresh->customer_name} ({$fresh->booking_code}).",
                    actionUrl: $slotDate ? "/owner?date={$slotDate}" : '/owner',
                    severity: UserNotification::SEVERITY_INFO,
                    excludeUserId: $actor->id,
                    bookingCode: $fresh->booking_code,
                );
            }

            return $fresh;
        }, attempts: 3);
    }

    /**
     * Atomically reschedule a reservation to new unit/date/time slot(s).
     * Customers ($actor === null) must reschedule at least 60 minutes before start;
     * Business Owners/Staff ($actor !== null) bypass the cutoff (e.g., rain/weather override).
     *
     * @param  array<int, string>  $targetStartTimes
     */
    public function rescheduleBooking(
        Booking $booking,
        BookableUnit $targetUnit,
        string $targetDate,
        array $targetStartTimes,
        ?User $actor = null,
        ?string $reason = null,
    ): Booking {
        if ($actor !== null) {
            EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::RescheduleBookings);
        }

        if ($targetUnit->business_id !== $booking->business_id) {
            throw new InvalidSlotRequestException('Target resource must belong to the same business.');
        }

        $cleanReason = $reason !== null && trim($reason) !== ''
            ? trim($reason)
            : ($actor !== null ? "Rescheduled by {$actor->role->label()}" : 'Customer self-rescheduled via Digital Booking Pass');

        try {
            return DB::transaction(function () use ($booking, $targetUnit, $targetDate, $targetStartTimes, $actor, $cleanReason): Booking {
                $this->releaseExpiredHolds($booking->business_id);

                $lockedBooking = Booking::query()
                    ->with(['business', 'slots.bookableUnit'])
                    ->whereKey($booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $business = $lockedBooking->business;
                if ($business === null) {
                    throw new InvalidBookingStateException('Booking business record not found.');
                }

                if ($actor === null && ! $business->isAcceptingPublicBookings()) {
                    throw new InvalidBookingStateException('This business is currently not accepting online schedule changes.');
                }

                if ($lockedBooking->booking_type !== BookingType::Standard) {
                    throw new InvalidBookingStateException('Only standard customer reservations can be rescheduled.');
                }

                if (! in_array($lockedBooking->status, [BookingStatus::Confirmed, BookingStatus::PendingVerification], true)) {
                    throw new InvalidBookingStateException('Only active confirmed or pending verification bookings can be moved.');
                }

                if (in_array($lockedBooking->refund_status, [RefundStatus::Requested, RefundStatus::Approved], true)) {
                    throw new InvalidBookingStateException('Reservations with a pending or approved refund cannot be rescheduled.');
                }

                $originalSlots = $lockedBooking->slots;
                if ($originalSlots->isEmpty()) {
                    throw new InvalidBookingStateException('This booking has no time slots to reschedule.');
                }

                if ($actor === null) {
                    $earliestStart = $lockedBooking->earliestSlotStart();
                    if ($earliestStart === null || CarbonImmutable::now('Asia/Manila')->addMinutes(60)->greaterThan($earliestStart)) {
                        throw new InvalidBookingStateException(
                            'Reservations can only be moved at least 1 hour before the scheduled start time. Please contact the business directly for urgent or weather-related changes.'
                        );
                    }
                }

                if (count($targetStartTimes) !== $originalSlots->count()) {
                    $needed = $originalSlots->count();
                    throw new InvalidSlotRequestException("Please select exactly {$needed} time ".($needed === 1 ? 'slot' : 'slots').' to move this reservation.');
                }

                $unitIds = $originalSlots->pluck('bookable_unit_id')->push($targetUnit->id)->unique()->sort()->values()->all();
                $lockedUnits = BookableUnit::query()
                    ->where('business_id', $business->id)
                    ->whereIn('id', $unitIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $lockedTargetUnit = $lockedUnits->get($targetUnit->id);
                if ($lockedTargetUnit === null || ! $lockedTargetUnit->is_active) {
                    throw new InvalidSlotRequestException('The selected target resource is currently inactive.');
                }

                $firstOriginalSlot = $originalSlots->first();
                $originalSlotDuration = $firstOriginalSlot !== null
                    ? max(15, BookingSlot::durationMinutesBetween((string) $firstOriginalSlot->start_time, (string) $firstOriginalSlot->end_time))
                    : max(15, (int) $lockedTargetUnit->slot_duration_minutes);

                $requestedSlots = array_map(
                    static fn (string $start): array => [
                        'bookable_unit_id' => $lockedTargetUnit->id,
                        'date' => $targetDate,
                        'start_time' => $start,
                        'duration_minutes' => $originalSlotDuration,
                    ],
                    $targetStartTimes,
                );

                $normalizedRequests = $this->normalizeAndValidateRequestedSlots($business, $requestedSlots, $lockedUnits);
                $normalizedRequests = $this->applyConsumableTablePricing($normalizedRequests, $lockedUnits);

                $oldCoords = $originalSlots
                    ->map(fn (BookingSlot $s): string => $s->bookable_unit_id.'|'.$s->date->toDateString().'|'.BookingSlot::normalizeTime((string) $s->start_time))
                    ->sort()
                    ->values()
                    ->all();

                $newCoords = collect($normalizedRequests)
                    ->map(fn (array $req): string => $req['bookable_unit_id'].'|'.$req['date'].'|'.$req['start_time'])
                    ->sort()
                    ->values()
                    ->all();

                if ($oldCoords === $newCoords) {
                    throw new InvalidSlotRequestException('Select a different date, resource, or time slot to move this reservation.');
                }

                if ($actor === null) {
                    $targetNormalizedDate = $normalizedRequests[0]['date'];
                    $existingOtherMinutes = BookingSlot::query()
                        ->whereDate('date', $targetNormalizedDate)
                        ->where('booking_id', '!=', $lockedBooking->id)
                        ->whereHas('booking', fn ($q) => $q
                            ->where('business_id', $business->id)
                            ->where('phone', $lockedBooking->phone)
                            ->whereIn('status', [
                                BookingStatus::PendingVerification->value,
                                BookingStatus::Confirmed->value,
                                BookingStatus::CheckedIn->value,
                                BookingStatus::Waitlisted->value,
                            ]))
                        ->get(['start_time', 'end_time'])
                        ->sum(static fn (BookingSlot $s): int => max(15, BookingSlot::durationMinutesBetween((string) $s->start_time, (string) $s->end_time)));

                    $requestedMinutes = array_reduce(
                        $normalizedRequests,
                        static fn (int $carry, array $req): int => $carry + (int) $req['duration_minutes'],
                        0,
                    );

                    if ($existingOtherMinutes + $requestedMinutes > ($business->max_daily_hours_per_customer * 60)) {
                        throw new DailyBookingLimitExceededException(
                            limit: $business->max_daily_hours_per_customer,
                            currentCount: (int) ceil($existingOtherMinutes / 60),
                        );
                    }
                }

                foreach ($normalizedRequests as $req) {
                    $takenByOther = BookingSlot::query()
                        ->where('bookable_unit_id', $req['bookable_unit_id'])
                        ->whereDate('date', $req['date'])
                        ->whereNotNull('active_lock_key')
                        ->where('booking_id', '!=', $lockedBooking->id)
                        ->overlappingTimeRange($req['start_time'], $req['end_time'])
                        ->exists();

                    if ($takenByOther) {
                        throw new SlotAlreadyTakenException(
                            message: 'One of the target time slots is already reserved. Please pick another open slot.',
                            bookableUnitId: $req['bookable_unit_id'],
                            date: $req['date'],
                            startTime: $req['start_time'],
                        );
                    }
                }

                $newTotalAmount = round(array_reduce(
                    $normalizedRequests,
                    static fn (float $carry, array $req): float => $carry + (float) $req['unit_rate'],
                    0.0,
                ), 2);

                $newConsumableCredit = round(array_reduce(
                    $normalizedRequests,
                    static fn (float $carry, array $req): float => $lockedTargetUnit->isConsumable() ? ($carry + (float) $req['unit_rate']) : $carry,
                    0.0,
                ), 2);

                $hasOnlinePayment = $lockedBooking->payment_method->requiresQrProof();

                if ($actor === null && $hasOnlinePayment && $newTotalAmount > (float) $lockedBooking->total_amount) {
                    throw new InvalidSlotRequestException(
                        'Moving an online-paid reservation to a higher-rate resource requires owner assistance to settle the price difference. Please contact the business directly.'
                    );
                }

                if ($actor !== null && $actor->isBusinessStaff() && round($newTotalAmount, 2) !== round((float) $lockedBooking->total_amount, 2)) {
                    throw new InvalidSlotRequestException(
                        'Moving a reservation to a differently priced resource requires Business Owner approval.'
                    );
                }

                BookingSlot::query()->where('booking_id', $lockedBooking->id)->delete();

                foreach ($normalizedRequests as $req) {
                    $lockedBooking->slots()->create([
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

                $preservePaidAmount = $actor === null
                    && $hasOnlinePayment
                    && in_array($lockedBooking->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true);
                $persistedTotalAmount = $preservePaidAmount
                    ? max($newTotalAmount, round((float) $lockedBooking->total_amount, 2))
                    : $newTotalAmount;

                $updatePayload = [
                    'total_amount' => $persistedTotalAmount,
                    'rescheduled_at' => now(),
                    'reschedule_count' => $lockedBooking->reschedule_count + 1,
                    'reschedule_reason' => $cleanReason,
                ];

                if ($lockedTargetUnit->isConsumable() && $newConsumableCredit > 0) {
                    $updatePayload['is_consumable'] = true;
                    $updatePayload['consumable_credit'] = $preservePaidAmount
                        ? max($newConsumableCredit, round((float) $lockedBooking->consumable_credit, 2))
                        : $newConsumableCredit;
                } elseif (! $preservePaidAmount) {
                    $updatePayload['is_consumable'] = false;
                    $updatePayload['consumable_credit'] = 0.0;
                }

                $lockedBooking->update($updatePayload);

                $this->auditLogger->log(
                    user: $actor,
                    business: $business,
                    action: $actor !== null ? 'booking.owner_rescheduled' : 'booking.rescheduled',
                    subject: "Booking {$lockedBooking->booking_code}",
                    oldValues: ['slots' => $oldCoords],
                    newValues: [
                        'slots' => $newCoords,
                        'reason' => $cleanReason,
                        'reschedule_count' => $lockedBooking->reschedule_count,
                    ],
                );

                $newDate = $normalizedRequests[0]['date'] ?? now('Asia/Manila')->toDateString();
                $newStartDisplay = CarbonImmutable::parse($normalizedRequests[0]['start_time'] ?? '00:00:00')->format('g:i A');
                $reasonSuffix = $cleanReason !== null ? " Note: {$cleanReason}" : '';

                if ($actor === null) {
                    $this->notificationService->notifyBusinessTeam(
                        business: $business,
                        type: 'booking.rescheduled',
                        title: 'Booking Rescheduled by Customer',
                        body: "{$lockedBooking->customer_name} moved {$lockedBooking->booking_code} to {$lockedTargetUnit->name} ({$newDate} · {$newStartDisplay}).{$reasonSuffix}",
                        actionUrl: "/owner?date={$newDate}",
                        severity: UserNotification::SEVERITY_INFO,
                        requiredStaffPermission: StaffPermission::RescheduleBookings,
                        bookingCode: $lockedBooking->booking_code,
                    );
                } else {
                    $this->notificationService->notifyGuestBooking(
                        bookingCode: $lockedBooking->booking_code,
                        business: $business,
                        type: 'booking.owner_rescheduled',
                        title: 'Reservation Rescheduled',
                        body: "{$business->name} moved your booking ({$lockedBooking->booking_code}) to {$lockedTargetUnit->name} on {$newDate} at {$newStartDisplay}.{$reasonSuffix}",
                        severity: UserNotification::SEVERITY_INFO,
                    );

                    if ($actor->isBusinessStaff()) {
                        $this->notificationService->notifyBusinessOwners(
                            business: $business,
                            type: 'booking.owner_rescheduled',
                            title: 'Booking Rescheduled by Staff',
                            body: "{$actor->name} moved {$lockedBooking->customer_name}'s booking ({$lockedBooking->booking_code}) to {$lockedTargetUnit->name} ({$newDate} · {$newStartDisplay}).",
                            actionUrl: "/owner?date={$newDate}",
                            severity: UserNotification::SEVERITY_INFO,
                            excludeUserId: $actor->id,
                            bookingCode: $lockedBooking->booking_code,
                        );
                    }
                }

                return $lockedBooking->fresh(['business', 'slots.bookableUnit']);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new SlotAlreadyTakenException(
                    message: 'One of the target time slots was just booked by someone else. Please pick another open slot.',
                );
            }

            throw $e;
        }
    }

    /**
     * Public guest submits a refund request with a reason. Refund fulfillment is handled directly by the business owner.
     */
    public function requestRefund(Booking $booking, string $reason): Booking
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw new InvalidBookingStateException('Please enter a brief reason (at least 5 characters) for your refund request.');
        }

        return DB::transaction(function () use ($booking, $cleanReason): Booking {
            $locked = Booking::query()->with(['business', 'slots'])->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canRequestRefund()) {
                throw new InvalidBookingStateException('This reservation is not eligible for a refund request.');
            }

            $locked->update([
                'refund_status' => RefundStatus::Requested,
                'refund_reason' => $cleanReason,
                'refund_requested_at' => now(),
                'refund_resolved_at' => null,
                'refund_resolved_by_user_id' => null,
                'refund_notes' => null,
            ]);

            $this->auditLogger->log(
                user: null,
                business: $locked->business_id,
                action: 'booking.refund_requested',
                subject: "Booking {$locked->booking_code}",
                newValues: [
                    'refund_status' => RefundStatus::Requested->value,
                    'refund_reason' => $cleanReason,
                    'total_amount' => $locked->total_amount,
                ],
            );

            $slotDate = $locked->slots->first()?->date?->toDateString() ?? now('Asia/Manila')->toDateString();
            $amountLabel = '₱'.number_format((float) $locked->total_amount, 2);

            $this->notificationService->notifyBusinessOwners(
                business: $locked->business_id,
                type: 'booking.refund_requested',
                title: 'Refund Request Received',
                body: "{$locked->customer_name} requested a refund for {$locked->booking_code} ({$amountLabel}). Reason: {$cleanReason}",
                actionUrl: "/owner?date={$slotDate}",
                severity: UserNotification::SEVERITY_DANGER,
                bookingCode: $locked->booking_code,
            );

            return $locked->fresh(['business', 'slots.bookableUnit']);
        });
    }

    /**
     * Business Owner approves (marking refunded and releasing any active slot lock) or declines a customer's refund request.
     */
    public function resolveRefund(
        User $actor,
        Booking $booking,
        RefundStatus $decision,
        ?string $notes = null,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $booking->business_id);

        if (! in_array($decision, [RefundStatus::Approved, RefundStatus::Rejected], true)) {
            throw new InvalidBookingStateException('Refund decision must be Approved or Rejected.');
        }

        $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        $sessionIds = $this->linkedOpenPlaySessionIds($booking);

        return DB::transaction(function () use ($actor, $booking, $sessionIds, $decision, $cleanNotes): Booking {
            $openPlayContext = $this->lockLinkedOpenPlayContext($booking->id, $sessionIds);

            $locked = Booking::query()
                ->with(['business', 'slots'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->refund_status !== RefundStatus::Requested) {
                throw new InvalidBookingStateException('Only pending refund requests can be reviewed.');
            }

            $oldStatus = $locked->status;
            $updates = [
                'refund_status' => $decision,
                'refund_resolved_at' => now(),
                'refund_resolved_by_user_id' => $actor->id,
                'refund_notes' => $cleanNotes,
            ];

            if ($decision === RefundStatus::Approved && in_array($locked->status, [BookingStatus::Confirmed, BookingStatus::PendingVerification], true)) {
                $updates['status'] = BookingStatus::Cancelled;
                $updates['hold_expires_at'] = null;
                $updates['cancelled_reason'] = $cleanNotes
                    ? "Refund approved by owner: {$cleanNotes}"
                    : 'Refund approved by business owner';

                BookingSlot::query()
                    ->where('booking_id', $locked->id)
                    ->update(['active_lock_key' => null]);

                $this->syncLinkedGroupSessionRegistration($locked, cancelRegistration: true, resetPayment: true, lockedContext: $openPlayContext);
            }

            $locked->update($updates);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: $decision === RefundStatus::Approved ? 'booking.refund_approved' : 'booking.refund_rejected',
                subject: "Booking {$locked->booking_code}",
                oldValues: [
                    'status' => $oldStatus->value,
                    'refund_status' => RefundStatus::Requested->value,
                ],
                newValues: [
                    'status' => $locked->status->value,
                    'refund_status' => $decision->value,
                    'refund_notes' => $cleanNotes,
                ],
            );

            $businessName = $locked->business?->name ?? 'the business';
            $notesSuffix = $cleanNotes !== null ? " Note: {$cleanNotes}" : '';

            if ($decision === RefundStatus::Approved) {
                $this->notificationService->notifyGuestBooking(
                    bookingCode: $locked->booking_code,
                    business: $locked->business_id,
                    type: 'booking.refund_approved',
                    title: 'Refund Request Approved',
                    body: "{$businessName} approved your refund request for {$locked->booking_code}.{$notesSuffix}",
                    severity: UserNotification::SEVERITY_SUCCESS,
                );
            } else {
                $this->notificationService->notifyGuestBooking(
                    bookingCode: $locked->booking_code,
                    business: $locked->business_id,
                    type: 'booking.refund_rejected',
                    title: 'Refund Request Declined',
                    body: "{$businessName} declined your refund request for {$locked->booking_code}.{$notesSuffix}",
                    severity: UserNotification::SEVERITY_WARNING,
                );
            }

            return $locked->fresh(['business', 'slots.bookableUnit']);
        }, attempts: 3);
    }

    /**
     * Business Owner disapproves/cancels a confirmed (including auto-approved) booking anytime, releasing its slot locks.
     */
    public function disapproveConfirmedBooking(
        User $actor,
        Booking $booking,
        PaymentDenialReason|string $reason,
        ?string $customNote = null,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $booking->business_id);

        [$reasonCode, $cleanReason] = $this->resolveDenialReason($reason, $customNote, PaymentDenialReason::InvalidReceipt);

        $sessionIds = $this->linkedOpenPlaySessionIds($booking);

        return DB::transaction(function () use ($actor, $booking, $sessionIds, $reasonCode, $cleanReason): Booking {
            $openPlayContext = $this->lockLinkedOpenPlayContext($booking->id, $sessionIds);

            $locked = Booking::query()
                ->with(['business', 'slots'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [BookingStatus::Confirmed, BookingStatus::PendingVerification], true)) {
                throw new InvalidBookingStateException('Only confirmed or pending verification bookings can be disapproved.');
            }

            $oldStatus = $locked->status;

            $locked->update([
                'status' => BookingStatus::Cancelled,
                'hold_expires_at' => null,
                'cancelled_reason' => $cleanReason,
                'payment_denied_at' => now(),
                'payment_denied_by_user_id' => $actor->id,
            ]);

            BookingSlot::query()
                ->where('booking_id', $locked->id)
                ->update(['active_lock_key' => null]);

            $this->syncLinkedGroupSessionRegistration($locked, cancelRegistration: true, resetPayment: true, lockedContext: $openPlayContext);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'booking.owner_disapproved',
                subject: "Booking {$locked->booking_code}",
                oldValues: ['status' => $oldStatus->value],
                newValues: [
                    'status' => BookingStatus::Cancelled->value,
                    'reason_code' => $reasonCode,
                    'cancelled_reason' => $cleanReason,
                ],
            );

            $businessName = $locked->business?->name ?? 'the business';
            $this->notificationService->notifyGuestBooking(
                bookingCode: $locked->booking_code,
                business: $locked->business_id,
                type: 'booking.owner_disapproved',
                title: 'Booking Cancelled by Business',
                body: "{$businessName} cancelled your reservation ({$locked->booking_code}). Reason: {$cleanReason}",
                severity: UserNotification::SEVERITY_DANGER,
            );

            return $locked->fresh(['business', 'slots.bookableUnit']);
        }, attempts: 3);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDenialReason(
        PaymentDenialReason|string|null $reason,
        ?string $customNote,
        PaymentDenialReason $default,
    ): array {
        if ($reason instanceof PaymentDenialReason) {
            if ($reason === PaymentDenialReason::Other && trim((string) $customNote) === '') {
                throw new InvalidBookingStateException('Please enter a custom reason when selecting Other.');
            }

            return [$reason->value, PaymentDenialReason::compose($reason, $customNote)];
        }

        $clean = is_string($reason) ? trim($reason) : '';
        if ($clean === '') {
            return [$default->value, $default->label()];
        }

        return [PaymentDenialReason::Other->value, $clean];
    }

    /**
     * Count active (pending_verification, confirmed, checked_in, waitlisted) slots held by a phone at a business on a date.
     */
    public function countDailyHoursForPhone(int $businessId, string $phone, string $date): int
    {
        return (int) ceil($this->countDailyMinutesForPhone($businessId, $phone, $date) / 60);
    }

    public function countDailyMinutesForPhone(int $businessId, string $phone, string $date): int
    {
        $normalizedPhone = PhoneNormalizer::normalize($phone);
        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();

        $slots = BookingSlot::query()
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
            ->get(['start_time', 'end_time']);

        $totalMinutes = 0;
        foreach ($slots as $slot) {
            $totalMinutes += BookingSlot::durationMinutesBetween((string) $slot->start_time, (string) $slot->end_time);
        }

        return $totalMinutes;
    }

    /**
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string, duration_minutes?: int}>  $requestedSlots
     * @param  Collection<int, BookableUnit>  $unitsMap
     * @return array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, duration_minutes: int, unit_rate: float}>
     */
    private function normalizeAndValidateRequestedSlots(Business $business, array $requestedSlots, $unitsMap): array
    {
        if ($business->isOpen24Hours()) {
            $openMinutes = 0;
            $closeMinutes = 1440;
        } else {
            $open = CarbonImmutable::parse($business->operating_open_time);
            $close = CarbonImmutable::parse($business->operating_close_time);
            $openMinutes = ($open->hour * 60) + $open->minute;
            $closeMinutes = ($close->hour * 60) + $close->minute;
        }
        $nowManila = CarbonImmutable::now('Asia/Manila');
        $maxBookableDate = $nowManila->startOfDay()->addDays(14);

        $seenRanges = [];
        $normalized = [];

        foreach ($requestedSlots as $slot) {
            $unitId = (int) ($slot['bookable_unit_id'] ?? 0);
            $rawDate = (string) ($slot['date'] ?? '');
            $rawStart = (string) ($slot['start_time'] ?? '');
            $requestedDuration = isset($slot['duration_minutes']) ? (int) $slot['duration_minutes'] : null;

            if ($unitId <= 0 || $rawDate === '' || $rawStart === '') {
                throw new InvalidSlotRequestException('Each slot must specify a unit, date, and start time.');
            }

            /** @var BookableUnit|null $unit */
            $unit = $unitsMap->get($unitId);
            $defaultDuration = $unit ? max(15, $unit->slot_duration_minutes) : 60;

            $isHalfHourRequest = $requestedDuration === 30 && $defaultDuration === 60;
            if ($isHalfHourRequest) {
                if (! $unit || ! $unit->supportsHalfHour()) {
                    throw new InvalidSlotRequestException('Half-hour (30-minute) bookings are not enabled for this resource.');
                }
                $duration = 30;
            } elseif ($requestedDuration !== null && $requestedDuration !== $defaultDuration) {
                throw new InvalidSlotRequestException('Unsupported slot duration requested.');
            } else {
                $duration = $defaultDuration;
            }

            try {
                $parsedDate = CarbonImmutable::parse($rawDate, 'Asia/Manila')->startOfDay();
                $start = CarbonImmutable::parse($rawStart);
            } catch (\Throwable) {
                throw new InvalidSlotRequestException('Invalid date or time format provided.');
            }

            $date = $parsedDate->toDateString();
            $end = $start->addMinutes($duration);
            $startMinutes = ($start->hour * 60) + $start->minute;
            $endMinutes = $startMinutes + $duration;

            if ($start->second !== 0) {
                throw new InvalidSlotRequestException('Slots must align to valid schedule boundaries.');
            }

            if ($startMinutes < $openMinutes || $endMinutes > $closeMinutes) {
                throw new InvalidSlotRequestException('Selected time slot is outside business operating hours.');
            }

            if (($startMinutes - $openMinutes) % $duration !== 0) {
                throw new InvalidSlotRequestException(
                    $duration === 30
                        ? 'Half-hour slots must align to 30-minute schedule boundaries.'
                        : 'Slots must align to valid schedule boundaries.'
                );
            }

            $startTime = $start->format('H:i:s');
            $endTime = $end->format('H:i:s');

            if ($parsedDate->greaterThan($maxBookableDate)) {
                throw new InvalidSlotRequestException('Reservations can only be made up to 14 days in advance.');
            }

            $slotStartManila = CarbonImmutable::parse("{$date} {$startTime}", 'Asia/Manila');
            if ($slotStartManila->lessThan($nowManila)) {
                throw new InvalidSlotRequestException('Cannot reserve or waitlist a time slot that has already started.');
            }

            foreach ($seenRanges as $prior) {
                if (
                    $prior['bookable_unit_id'] === $unitId
                    && $prior['date'] === $date
                    && BookingSlot::rangesOverlap($prior['start_time'], $prior['end_time'], $startTime, $endTime)
                ) {
                    throw new InvalidSlotRequestException('Duplicate or overlapping time slots cannot be selected.');
                }
            }

            $seenRanges[] = [
                'bookable_unit_id' => $unitId,
                'date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];

            $unitRate = $unit
                ? ($isHalfHourRequest ? $unit->effectiveHalfHourRate() : (float) $unit->rate)
                : 0.0;

            $normalized[] = [
                'bookable_unit_id' => $unitId,
                'date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_minutes' => $duration,
                'unit_rate' => $unitRate,
            ];
        }

        return $normalized;
    }

    /**
     * Record a customer's on-site orders/spend (coffee, snacks, food, etc.) against a consumable
     * reservation deposit and automatically compute remaining balance due:
     *   balance_due = max(0, actual_spend - consumable_credit)
     * Example: ₱300 reservation consumable + ₱450 total orders => ₱150 remaining balance to pay.
     */
    public function recordConsumableSpend(
        User $actor,
        Booking $booking,
        float $actualSpend,
        ?string $notes = null,
        bool $markSettled = false,
    ): Booking {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $booking->business_id, StaffPermission::CheckIn);

        if ($actualSpend < 0 || $actualSpend > 1000000) {
            throw new InvalidSlotRequestException('Total on-site spend must be between ₱0 and ₱1,000,000.');
        }

        return DB::transaction(function () use ($actor, $booking, $actualSpend, $notes, $markSettled): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->hasConsumableCredit()) {
                throw new InvalidBookingStateException('This reservation does not have a consumable deposit attached.');
            }

            if (! in_array($locked->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)) {
                throw new InvalidBookingStateException('On-site consumable spend can only be recorded after payment is confirmed or checked in.');
            }

            $oldValues = [
                'actual_spend_amount' => $locked->actual_spend_amount,
                'consumable_balance_due' => $locked->consumable_balance_due,
                'consumable_settled_at' => $locked->consumable_settled_at?->toIso8601String(),
            ];

            $credit = round((float) $locked->consumable_credit, 2);
            $spend = round($actualSpend, 2);
            $balanceDue = max(0.0, round($spend - $credit, 2));
            $cleanNotes = trim((string) ($notes ?? ''));

            $settledAt = $markSettled ? now() : null;
            $settledById = $markSettled ? $actor->id : null;

            $locked->update([
                'actual_spend_amount' => $spend,
                'consumable_balance_due' => $balanceDue,
                'consumable_notes' => $cleanNotes !== '' ? mb_substr($cleanNotes, 0, 255) : null,
                'consumable_settled_at' => $settledAt,
                'consumable_settled_by_user_id' => $settledById,
            ]);

            $action = $markSettled ? 'booking.consumable_settled' : 'booking.consumable_spend_recorded';
            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: $action,
                subject: "Booking {$locked->booking_code}",
                oldValues: $oldValues,
                newValues: [
                    'consumable_credit' => $credit,
                    'actual_spend_amount' => $spend,
                    'consumable_balance_due' => $balanceDue,
                    'consumable_notes' => $locked->consumable_notes,
                    'settled' => $markSettled,
                ],
            );

            $spendFmt = '₱'.number_format($spend, 0);
            $creditFmt = '₱'.number_format($credit, 0);
            $balanceFmt = '₱'.number_format($balanceDue, 0);

            $guestBody = $markSettled
                ? "Your consumable bill ({$spendFmt} orders − {$creditFmt} reservation credit = {$balanceFmt} balance) has been marked settled."
                : ($balanceDue > 0
                    ? "Total orders: {$spendFmt} − {$creditFmt} reservation consumable = {$balanceFmt} remaining balance to pay on-site."
                    : "Total orders: {$spendFmt} fully covered by your {$creditFmt} reservation consumable credit (₱0 balance).");

            $this->notificationService->notifyGuestBooking(
                bookingCode: $locked->booking_code,
                business: $locked->business_id,
                type: $action,
                title: $markSettled ? 'Consumable Bill Settled' : 'Consumable Bill Updated',
                body: $guestBody,
                severity: $markSettled ? UserNotification::SEVERITY_SUCCESS : UserNotification::SEVERITY_INFO,
            );

            return $locked->fresh(['business', 'slots.bookableUnit', 'consumableSettledBy']);
        });
    }

    /**
     * For per-table consumable units (e.g. Study Hub / Coffee Shop tables), charge the unit's flat
     * consumable deposit once per distinct (bookable_unit_id, date) instead of multiplying per hour.
     * Additional reserved hours on the same table are included at ₱0 so the guest's uploaded
     * payment matches the table's consumable credit set by the owner.
     *
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, duration_minutes: int, unit_rate: float}>  $normalizedRequests
     * @param  Collection<int, BookableUnit>  $unitsMap
     * @return array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, duration_minutes: int, unit_rate: float}>
     */
    private function applyConsumableTablePricing(array $normalizedRequests, Collection $unitsMap): array
    {
        $billedTableDates = [];

        foreach ($normalizedRequests as $idx => $req) {
            /** @var BookableUnit|null $unit */
            $unit = $unitsMap->get($req['bookable_unit_id']);
            if ($unit === null || ! $unit->isConsumable()) {
                continue;
            }

            $tableDateKey = "{$req['bookable_unit_id']}|{$req['date']}";
            if (isset($billedTableDates[$tableDateKey])) {
                $normalizedRequests[$idx]['unit_rate'] = 0.0;
            } else {
                $normalizedRequests[$idx]['unit_rate'] = round((float) $unit->rate, 2);
                $billedTableDates[$tableDateKey] = true;
            }
        }

        return $normalizedRequests;
    }

    /**
     * REQ-15: When a 30-minute reservation extends into the adjacent 30 minutes of the same hour
     * (either in the same request or continuing an existing active 30-min booking by the same phone),
     * cap combined billing for that full hour at the unit's standard 1-hour rate.
     *
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, duration_minutes: int, unit_rate: float}>  $normalizedRequests
     * @param  Collection<int, BookableUnit>  $unitsMap
     * @return array<int, array{bookable_unit_id: int, date: string, start_time: string, end_time: string, duration_minutes: int, unit_rate: float}>
     */
    private function applyHalfHourContinuationCap(
        Business $business,
        string $normalizedPhone,
        array $normalizedRequests,
        $unitsMap,
    ): array {
        $pairedInBatch = [];

        foreach ($normalizedRequests as $idx => $req) {
            if ($req['duration_minutes'] !== 30) {
                continue;
            }

            /** @var BookableUnit|null $unit */
            $unit = $unitsMap->get($req['bookable_unit_id']);
            if (! $unit || ! $unit->supportsHalfHour()) {
                continue;
            }

            $start = CarbonImmutable::parse($req['start_time']);
            $hourKey = "{$req['bookable_unit_id']}|{$req['date']}|{$start->format('H')}";
            $partnerStart = $start->minute === 0
                ? $start->addMinutes(30)->format('H:i:s')
                : $start->subMinutes(30)->format('H:i:s');

            // Case 1: Partner half-hour was already priced earlier in this same batch
            if (isset($pairedInBatch[$hourKey])) {
                $firstHalfRate = $pairedInBatch[$hourKey];
                $normalizedRequests[$idx]['unit_rate'] = max(0.0, round((float) $unit->rate - $firstHalfRate, 2));

                continue;
            }

            // Case 2: Same customer already holds an active 30-min slot for the adjacent half of this hour
            $existingHalf = BookingSlot::query()
                ->where('bookable_unit_id', $req['bookable_unit_id'])
                ->whereDate('date', $req['date'])
                ->where('start_time', $partnerStart)
                ->whereNotNull('active_lock_key')
                ->whereHas('booking', fn ($q) => $q
                    ->where('business_id', $business->id)
                    ->where('phone', $normalizedPhone)
                    ->whereIn('status', [
                        BookingStatus::PendingVerification->value,
                        BookingStatus::Confirmed->value,
                        BookingStatus::CheckedIn->value,
                    ]))
                ->first();

            if ($existingHalf !== null) {
                $existingDuration = BookingSlot::durationMinutesBetween(
                    (string) $existingHalf->start_time,
                    (string) $existingHalf->end_time,
                );

                if ($existingDuration === 30) {
                    $normalizedRequests[$idx]['unit_rate'] = max(
                        0.0,
                        round((float) $unit->rate - (float) $existingHalf->unit_rate, 2),
                    );
                }
            }

            $pairedInBatch[$hourKey] = $normalizedRequests[$idx]['unit_rate'];
        }

        return $normalizedRequests;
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

    /**
     * @return array<int, int>
     */
    private function linkedOpenPlaySessionIds(Booking $booking): array
    {
        if ($booking->booking_type !== BookingType::GroupSession) {
            return [];
        }

        return GroupSessionRegistration::query()
            ->where('booking_id', $booking->id)
            ->pluck('group_session_id')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Lock linked Open Play parent sessions (asc) and registrations (asc) before locking bookings
     * to match GroupSessionService's lock hierarchy and prevent AB-BA deadlocks.
     *
     * @param  array<int, int>  $sessionIds
     * @return array{sessions: Collection<int, GroupSession>, registrations: Collection<int, GroupSessionRegistration>}
     */
    private function lockLinkedOpenPlayContext(int $bookingId, array $sessionIds): array
    {
        if ($sessionIds === []) {
            return ['sessions' => collect(), 'registrations' => collect()];
        }

        $sessions = GroupSession::query()
            ->whereIn('id', $sessionIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $registrations = GroupSessionRegistration::query()
            ->where('booking_id', $bookingId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        return ['sessions' => $sessions, 'registrations' => $registrations];
    }

    /**
     * @param  array{sessions: Collection<int, GroupSession>, registrations: Collection<int, GroupSessionRegistration>}|null  $lockedContext
     */
    private function syncLinkedGroupSessionRegistration(
        Booking $lockedBooking,
        bool $cancelRegistration,
        bool $resetPayment = false,
        ?array $lockedContext = null,
    ): void {
        if ($lockedBooking->booking_type !== BookingType::GroupSession) {
            return;
        }

        $context = $lockedContext ?? $this->lockLinkedOpenPlayContext(
            $lockedBooking->id,
            $this->linkedOpenPlaySessionIds($lockedBooking),
        );

        $lockedSessions = $context['sessions'];
        $registrations = $context['registrations'];

        if ($registrations->isEmpty()) {
            return;
        }

        foreach ($registrations as $registration) {
            $updates = [];

            if ($cancelRegistration && $registration->status !== RegistrationStatus::Cancelled) {
                $updates['status'] = RegistrationStatus::Cancelled;
                $updates['rotation_order'] = null;
                $updates['assigned_unit_id'] = null;
                $updates['is_paused'] = false;
            }

            if ($resetPayment) {
                $updates['payment_status'] = GroupSessionRegistration::PAYMENT_UNPAID;
                $updates['amount_paid'] = 0.0;
                $updates['paid_at'] = null;
            }

            if ($updates !== []) {
                $registration->update($updates);
            }

            if ($cancelRegistration) {
                $session = $lockedSessions->get($registration->group_session_id);

                if ($session !== null && $session->status === GroupSessionStatus::Full) {
                    $activeRosterCount = GroupSessionRegistration::query()
                        ->where('group_session_id', $session->id)
                        ->whereIn('status', [
                            RegistrationStatus::Registered->value,
                            RegistrationStatus::CheckedIn->value,
                            RegistrationStatus::Active->value,
                        ])
                        ->count();

                    if ($activeRosterCount < $session->max_participants) {
                        $session->update(['status' => GroupSessionStatus::Open]);
                    }
                }
            }
        }
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
