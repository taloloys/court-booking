<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\GroupSessionStatus;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationStatus;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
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
use Illuminate\Support\Str;

class GroupSessionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Create an Open Play / Group Session and atomically lock its court(s) so private hourly bookings cannot collide.
     *
     * @param  array<int, int>  $additionalUnitIds
     */
    public function createSession(
        User $actor,
        Business $business,
        BookableUnit $unit,
        string $title,
        string $sessionDate,
        string $startTime,
        string $endTime,
        int $maxParticipants = 16,
        float $ratePerParticipant = 150.0,
        int $batchSize = 4,
        array $additionalUnitIds = [],
        string $skillTier = 'all_levels',
        string $rotationMode = 'paddle_stack',
        bool $allowPayAtCourt = true,
        ?string $description = null,
    ): GroupSession {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        if (! $business->supportsOpenPlay()) {
            throw new InvalidSlotRequestException('Open Play sessions are only available for Sports & Courts businesses.');
        }

        if ($unit->business_id !== $business->id) {
            throw new InvalidSlotRequestException('Selected unit does not belong to this business.');
        }

        $cleanTitle = trim($title);
        if (mb_strlen($cleanTitle) < 2 || mb_strlen($cleanTitle) > 140) {
            throw new InvalidSlotRequestException('Session title must be between 2 and 140 characters.');
        }

        $resolvedSkillTier = array_key_exists($skillTier, GroupSession::SKILL_TIERS) ? $skillTier : 'all_levels';
        $resolvedRotationMode = array_key_exists($rotationMode, GroupSession::ROTATION_MODES) ? $rotationMode : 'paddle_stack';

        $unitIds = array_values(array_unique(array_merge([$unit->id], array_map('intval', $additionalUnitIds))));
        $targetUnits = BookableUnit::query()
            ->where('business_id', $business->id)
            ->whereIn('id', $unitIds)
            ->orderBy('name')
            ->get();

        if ($targetUnits->count() !== count($unitIds)) {
            throw new InvalidSlotRequestException('One or more selected courts do not belong to this business.');
        }

        $normalizedDate = CarbonImmutable::parse($sessionDate, 'Asia/Manila')->toDateString();
        $start = CarbonImmutable::parse($startTime);
        $end = CarbonImmutable::parse($endTime);
        $normalizedStart = $start->format('H:i:s');
        $normalizedEnd = $end->format('H:i:s');

        if ($business->isOpen24Hours() && $normalizedEnd === '00:00:00' && $normalizedStart !== '00:00:00') {
            $end = $start->startOfDay()->addDay();
        }

        if ($end->lessThanOrEqualTo($start)) {
            throw new InvalidSlotRequestException('Session end time must be after start time.');
        }

        if (! $business->isOpen24Hours()) {
            $open = CarbonImmutable::parse($business->operating_open_time)->format('H:i:s');
            $close = CarbonImmutable::parse($business->operating_close_time)->format('H:i:s');
            if ($normalizedStart < $open || $normalizedEnd > $close) {
                throw new InvalidSlotRequestException('Session hours must fall within business operating hours.');
            }
        }

        // Build slot intervals covering [start, end) for every selected court
        $intervalsByUnit = [];
        foreach ($targetUnits as $targetUnit) {
            $duration = max(15, (int) $targetUnit->slot_duration_minutes);
            $unitIntervals = [];
            $cursor = $start;
            while ($cursor->lessThan($end)) {
                $next = $cursor->addMinutes($duration);
                if ($next->greaterThan($end)) {
                    throw new InvalidSlotRequestException("Session duration must align to {$duration}-minute slot intervals for {$targetUnit->name}.");
                }
                $unitIntervals[] = [
                    'start_time' => $cursor->format('H:i:s'),
                    'end_time' => $next->format('H:i:s'),
                    'lock_key' => BookingSlot::makeActiveLockKey($targetUnit->id, $normalizedDate, $cursor->format('H:i:s')),
                ];
                $cursor = $next;
            }
            if ($unitIntervals === []) {
                throw new InvalidSlotRequestException('Session must cover at least one bookable slot.');
            }
            $intervalsByUnit[$targetUnit->id] = $unitIntervals;
        }

        try {
            return DB::transaction(function () use (
                $actor,
                $business,
                $unit,
                $unitIds,
                $cleanTitle,
                $description,
                $normalizedDate,
                $normalizedStart,
                $normalizedEnd,
                $maxParticipants,
                $ratePerParticipant,
                $batchSize,
                $resolvedSkillTier,
                $resolvedRotationMode,
                $allowPayAtCourt,
                $intervalsByUnit,
            ): GroupSession {
                $lockedUnits = BookableUnit::query()
                    ->whereIn('id', $unitIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($lockedUnits as $lockedUnit) {
                    if (! $lockedUnit->is_active) {
                        throw new InvalidSlotRequestException("Cannot create a session on inactive unit {$lockedUnit->name}.");
                    }

                    $conflictingSlot = BookingSlot::query()
                        ->where('bookable_unit_id', $lockedUnit->id)
                        ->whereDate('date', $normalizedDate)
                        ->whereNotNull('active_lock_key')
                        ->overlappingTimeRange($normalizedStart, $normalizedEnd)
                        ->first();

                    if ($conflictingSlot !== null) {
                        $conflictLabel = CarbonImmutable::parse((string) $conflictingSlot->start_time)->format('h:i A');
                        throw new SlotAlreadyTakenException(
                            message: "{$lockedUnit->name} already has a booking or block at {$conflictLabel} on {$normalizedDate}.",
                            bookableUnitId: $lockedUnit->id,
                            date: $normalizedDate,
                            startTime: (string) $conflictingSlot->start_time,
                        );
                    }
                }

                $blockBooking = Booking::query()->create([
                    'booking_code' => $this->generateSessionBlockCode($normalizedDate),
                    'business_id' => $business->id,
                    'customer_name' => $cleanTitle,
                    'phone' => 'OPEN-PLAY',
                    'booking_type' => BookingType::GroupSession,
                    'status' => BookingStatus::Confirmed,
                    'payment_method' => PaymentMethod::OnSite,
                    'total_amount' => 0,
                ]);

                foreach ($lockedUnits as $lockedUnit) {
                    foreach ($intervalsByUnit[$lockedUnit->id] as $interval) {
                        $blockBooking->slots()->create([
                            'bookable_unit_id' => $lockedUnit->id,
                            'date' => $normalizedDate,
                            'start_time' => $interval['start_time'],
                            'end_time' => $interval['end_time'],
                            'unit_rate' => 0,
                            'active_lock_key' => $interval['lock_key'],
                        ]);
                    }
                }

                $session = GroupSession::query()->create([
                    'business_id' => $business->id,
                    'bookable_unit_id' => $unit->id,
                    'block_booking_id' => $blockBooking->id,
                    'title' => $cleanTitle,
                    'description' => trim((string) ($description ?? '')) ?: null,
                    'slug' => $this->generateUniqueSlug($cleanTitle, $normalizedDate),
                    'session_date' => $normalizedDate,
                    'start_time' => $normalizedStart,
                    'end_time' => $normalizedEnd,
                    'max_participants' => max(2, min(128, $maxParticipants)),
                    'batch_size' => max(2, min(12, $batchSize)),
                    'skill_tier' => $resolvedSkillTier,
                    'rotation_mode' => $resolvedRotationMode,
                    'rate_per_participant' => max(0, $ratePerParticipant),
                    'allow_pay_at_court' => $allowPayAtCourt,
                    'status' => GroupSessionStatus::Open,
                ]);

                $session->bookableUnits()->sync($lockedUnits->pluck('id')->all());

                $courtNames = $lockedUnits->pluck('name')->implode(', ');

                $this->auditLogger->log(
                    user: $actor,
                    business: $business->id,
                    action: 'group_session.created',
                    subject: "{$session->title} ({$courtNames} · {$normalizedDate})",
                    newValues: [
                        'group_session_id' => $session->id,
                        'slug' => $session->slug,
                        'unit_ids' => $lockedUnits->pluck('id')->all(),
                        'block_booking_id' => $blockBooking->id,
                        'max_participants' => $session->max_participants,
                        'rate_per_participant' => $session->rate_per_participant,
                        'skill_tier' => $session->skill_tier,
                        'rotation_mode' => $session->rotation_mode,
                        'allow_pay_at_court' => $session->allow_pay_at_court,
                    ],
                );

                return $session->load(['business', 'bookableUnit', 'bookableUnits', 'registrations']);
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if (in_array($sqlState, ['23000', '23505'], true)) {
                throw new SlotAlreadyTakenException(
                    message: 'One of the selected hours was just booked before this Open Play session could lock the court.',
                    bookableUnitId: $unit->id,
                    date: $normalizedDate,
                    startTime: $normalizedStart,
                );
            }

            throw $e;
        }
    }

    /**
     * Owner-only update of Open Play session configuration (title, cap, rate, skill tier, rotation mode, payment option).
     *
     * @param  array<string, mixed>  $payload
     */
    public function updateSession(User $actor, GroupSession $session, array $payload): GroupSession
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $session->business_id);

        return DB::transaction(function () use ($actor, $session, $payload): GroupSession {
            $locked = GroupSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [GroupSessionStatus::Completed, GroupSessionStatus::Cancelled], true)) {
                throw new InvalidBookingStateException('Cannot edit a completed or cancelled session.');
            }

            $title = isset($payload['title']) ? trim((string) $payload['title']) : $locked->title;
            if (mb_strlen($title) < 2 || mb_strlen($title) > 140) {
                throw new InvalidSlotRequestException('Session title must be between 2 and 140 characters.');
            }

            $maxParticipants = isset($payload['max_participants'])
                ? max(2, min(128, (int) $payload['max_participants']))
                : $locked->max_participants;
            $batchSize = isset($payload['batch_size'])
                ? max(2, min(12, (int) $payload['batch_size']))
                : $locked->batch_size;
            $rate = isset($payload['rate_per_participant'])
                ? max(0.0, (float) $payload['rate_per_participant'])
                : (float) $locked->rate_per_participant;
            $skillTier = isset($payload['skill_tier']) && array_key_exists((string) $payload['skill_tier'], GroupSession::SKILL_TIERS)
                ? (string) $payload['skill_tier']
                : ($locked->skill_tier ?? 'all_levels');
            $rotationMode = isset($payload['rotation_mode']) && array_key_exists((string) $payload['rotation_mode'], GroupSession::ROTATION_MODES)
                ? (string) $payload['rotation_mode']
                : ($locked->rotation_mode ?? 'paddle_stack');
            $allowPayAtCourt = array_key_exists('allow_pay_at_court', $payload)
                ? (bool) $payload['allow_pay_at_court']
                : (bool) ($locked->allow_pay_at_court ?? true);
            $description = array_key_exists('description', $payload)
                ? (trim((string) $payload['description']) ?: null)
                : $locked->description;

            $activeRosterCount = GroupSessionRegistration::query()
                ->where('group_session_id', $locked->id)
                ->whereIn('status', [
                    RegistrationStatus::Registered->value,
                    RegistrationStatus::CheckedIn->value,
                    RegistrationStatus::Active->value,
                ])
                ->count();

            $nextStatus = $locked->status;
            if ($locked->status === GroupSessionStatus::Full && $activeRosterCount < $maxParticipants) {
                $nextStatus = GroupSessionStatus::Open;
            } elseif ($locked->status === GroupSessionStatus::Open && $activeRosterCount >= $maxParticipants) {
                $nextStatus = GroupSessionStatus::Full;
            }

            $locked->update([
                'title' => $title,
                'description' => $description,
                'max_participants' => $maxParticipants,
                'batch_size' => $batchSize,
                'skill_tier' => $skillTier,
                'rotation_mode' => $rotationMode,
                'rate_per_participant' => $rate,
                'allow_pay_at_court' => $allowPayAtCourt,
                'status' => $nextStatus,
            ]);

            if ($locked->block_booking_id !== null) {
                Booking::query()->whereKey($locked->block_booking_id)->update(['customer_name' => $title]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'group_session.updated',
                subject: $locked->title,
                newValues: [
                    'max_participants' => $maxParticipants,
                    'rate_per_participant' => $rate,
                    'skill_tier' => $skillTier,
                    'rotation_mode' => $rotationMode,
                    'allow_pay_at_court' => $allowPayAtCourt,
                ],
            );

            return $locked->fresh(['business', 'bookableUnit', 'bookableUnits', 'registrations']);
        });
    }

    /**
     * Register a participant (public guest or owner walk-in) into an Open Play session or its overflow waitlist.
     */
    public function registerParticipant(
        GroupSession $session,
        string $participantName,
        string $contact,
        ?string $skillLevel = null,
        ?User $actor = null,
        bool $autoCheckIn = false,
        ?PaymentMethod $paymentMethod = null,
    ): GroupSessionRegistration {
        if ($actor !== null) {
            EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);
        }

        $cleanName = trim($participantName);
        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 100) {
            throw new InvalidBookingStateException('Participant name must be between 2 and 100 characters.');
        }

        $normalizedPhone = PhoneNormalizer::normalize($contact);
        if (! PhoneNormalizer::isValid($contact)) {
            throw new InvalidBookingStateException('Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09178882210).');
        }

        $resolvedSkill = array_key_exists((string) $skillLevel, GroupSessionRegistration::SKILL_LEVELS)
            ? (string) $skillLevel
            : 'all_levels';

        return DB::transaction(function () use ($session, $cleanName, $normalizedPhone, $resolvedSkill, $actor, $autoCheckIn, $paymentMethod): GroupSessionRegistration {
            $lockedSession = GroupSession::query()
                ->with(['business', 'bookableUnit', 'bookableUnits'])
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSession->business !== null && ! $lockedSession->business->isAcceptingPublicBookings() && $actor === null) {
                throw new InvalidBookingStateException('Online registrations are temporarily paused for this business.');
            }

            if (! $lockedSession->isAcceptingRegistrations()) {
                throw new InvalidBookingStateException('This session is no longer accepting new registrations.');
            }

            $duplicate = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->where('contact', $normalizedPhone)
                ->whereIn('status', [
                    RegistrationStatus::Registered->value,
                    RegistrationStatus::Waitlist->value,
                    RegistrationStatus::CheckedIn->value,
                    RegistrationStatus::Active->value,
                ])
                ->exists();

            if ($duplicate) {
                throw new InvalidBookingStateException('This mobile number is already registered in this session.');
            }

            $activeRosterCount = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->whereIn('status', [
                    RegistrationStatus::Registered->value,
                    RegistrationStatus::CheckedIn->value,
                    RegistrationStatus::Active->value,
                ])
                ->count();

            $nextQueueNumber = ((int) GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->max('queue_number')) + 1;

            $hasSpot = $activeRosterCount < $lockedSession->max_participants;
            $status = RegistrationStatus::Waitlist;
            $rotationOrder = null;

            if ($hasSpot) {
                if ($autoCheckIn && $actor !== null) {
                    $status = RegistrationStatus::CheckedIn;
                    $rotationOrder = ((int) GroupSessionRegistration::query()
                        ->where('group_session_id', $lockedSession->id)
                        ->max('rotation_order')) + 1;
                } else {
                    $status = RegistrationStatus::Registered;
                }
            }

            $rate = (float) $lockedSession->rate_per_participant;
            $business = $lockedSession->business;
            $wantsOnlinePayment = $paymentMethod !== null && $paymentMethod->requiresQrProof();

            if ($actor === null && $hasSpot && $rate > 0.0 && ! $lockedSession->allowsPayAtCourt() && ! $wantsOnlinePayment) {
                throw new InvalidBookingStateException('Online payment is required to reserve a spot in this Open Play session.');
            }

            $linkedBooking = null;
            $paymentStatus = $rate <= 0.0 ? GroupSessionRegistration::PAYMENT_WAIVED : GroupSessionRegistration::PAYMENT_UNPAID;
            $resolvedMethodValue = $rate <= 0.0 ? null : PaymentMethod::OnSite->value;
            $amountPaid = 0.0;

            if ($hasSpot && $rate > 0.0 && $wantsOnlinePayment) {
                if ($business === null || ! $business->acceptsPublicPaymentMethod($paymentMethod) || ! $business->isPaymentMethodConfigured($paymentMethod)) {
                    throw new InvalidBookingStateException('Selected online payment method is not accepted or configured for this business.');
                }

                $holdMinutes = max(5, (int) ($business->payment_hold_minutes ?: 15));
                $linkedBooking = Booking::query()->create([
                    'booking_code' => $this->generatePlayerPassCode((string) $lockedSession->session_date?->toDateString()),
                    'business_id' => $business->id,
                    'customer_name' => $cleanName,
                    'phone' => $normalizedPhone,
                    'booking_type' => BookingType::GroupSession,
                    'status' => BookingStatus::PendingVerification,
                    'payment_method' => $paymentMethod,
                    'total_amount' => $rate,
                    'hold_expires_at' => now()->addMinutes($holdMinutes),
                ]);

                $paymentStatus = GroupSessionRegistration::PAYMENT_PENDING;
                $resolvedMethodValue = $paymentMethod->value;
                $amountPaid = 0.0;
            }

            $registration = GroupSessionRegistration::query()->create([
                'group_session_id' => $lockedSession->id,
                'booking_id' => $linkedBooking?->id,
                'participant_name' => $cleanName,
                'contact' => $normalizedPhone,
                'queue_number' => $nextQueueNumber,
                'rotation_order' => $rotationOrder,
                'games_played' => 0,
                'is_paused' => false,
                'consecutive_wins' => 0,
                'skill_level' => $resolvedSkill,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'payment_method' => $resolvedMethodValue,
                'amount_paid' => $amountPaid,
            ]);

            if ($hasSpot && ($activeRosterCount + 1) >= $lockedSession->max_participants && $lockedSession->status === GroupSessionStatus::Open) {
                $lockedSession->update(['status' => GroupSessionStatus::Full]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: $hasSpot ? 'group_session.registered' : 'group_session.waitlisted',
                subject: "{$lockedSession->title} · #{$registration->queue_number} {$registration->participant_name}",
                newValues: [
                    'registration_id' => $registration->id,
                    'booking_id' => $linkedBooking?->id,
                    'payment_status' => $paymentStatus,
                    'payment_method' => $resolvedMethodValue,
                    'queue_number' => $registration->queue_number,
                    'status' => $registration->status->value,
                    'skill_level' => $registration->skill_level,
                ],
            );

            if ($actor === null) {
                $sessionLabel = $lockedSession->business?->session_label ?: 'Open Play';
                $this->notificationService->notifyBusinessTeam(
                    business: $lockedSession->business_id,
                    type: $hasSpot ? 'group_session.registered' : 'group_session.waitlisted',
                    title: $hasSpot ? "New {$sessionLabel} Signup" : "New {$sessionLabel} Waitlist",
                    body: "{$registration->participant_name} joined {$lockedSession->title} as #{$registration->queue_number}.",
                    actionUrl: "/owner/sessions/{$lockedSession->id}",
                    severity: $hasSpot ? UserNotification::SEVERITY_INFO : UserNotification::SEVERITY_WARNING,
                    requiredStaffPermission: StaffPermission::HostOpenPlay,
                );
            }

            return $registration->fresh(['session', 'booking']);
        });
    }

    /**
     * Host marks a pay-at-court Open Play participant as Paid.
     */
    public function markParticipantPaid(
        User $actor,
        GroupSessionRegistration $registration,
        PaymentMethod $method = PaymentMethod::OnSite,
    ): GroupSessionRegistration {
        $session = $registration->session()->firstOrFail();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $registration, $session, $method): GroupSessionRegistration {
            $lockedSession = GroupSession::query()->with('business')->whereKey($session->id)->lockForUpdate()->firstOrFail();
            if (! $lockedSession->isLiveOrOpen()) {
                throw new InvalidBookingStateException('Cannot record payments for a completed or cancelled session.');
            }

            $lockedReg = GroupSessionRegistration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedReg->status, [RegistrationStatus::Cancelled, RegistrationStatus::Waitlist], true)) {
                throw new InvalidBookingStateException('Cannot mark a cancelled or waitlisted registration as paid.');
            }

            if ($lockedReg->payment_status === GroupSessionRegistration::PAYMENT_PAID) {
                return $lockedReg;
            }

            $linkedBooking = $lockedReg->booking_id !== null
                ? Booking::query()->whereKey($lockedReg->booking_id)->lockForUpdate()->first()
                : null;

            $approvingPendingQrBooking = $linkedBooking !== null
                && $linkedBooking->status === BookingStatus::PendingVerification;

            if ($approvingPendingQrBooking) {
                EnsureOwnerHasBusinessAccess::assertCanPerformAction(
                    $actor,
                    $session->business_id,
                    StaffPermission::VerifyQrPayments,
                );

                if ($linkedBooking->isHoldExpired()) {
                    throw new InvalidBookingStateException('This player\'s online payment hold has already expired.');
                }
            }

            $amount = (float) $lockedSession->rate_per_participant;
            $effectiveMethod = ($approvingPendingQrBooking && $linkedBooking->payment_method?->requiresQrProof())
                ? $linkedBooking->payment_method
                : $method;

            $lockedReg->update([
                'payment_status' => GroupSessionRegistration::PAYMENT_PAID,
                'payment_method' => $effectiveMethod->value,
                'amount_paid' => $amount,
                'paid_at' => now(),
            ]);

            if ($approvingPendingQrBooking) {
                $approvedWithoutProof = $linkedBooking->payment_submitted_at === null && $linkedBooking->payment_proof_path === null;

                $linkedBooking->update([
                    'status' => BookingStatus::Confirmed,
                    'hold_expires_at' => null,
                    'payment_method' => $effectiveMethod,
                    'payment_verified_at' => now(),
                    'payment_verified_by_user_id' => $actor->id,
                ]);

                $this->auditLogger->log(
                    user: $actor,
                    business: $lockedSession->business_id,
                    action: 'payment.approved',
                    subject: "Booking {$linkedBooking->booking_code}",
                    oldValues: ['status' => BookingStatus::PendingVerification->value],
                    newValues: [
                        'status' => BookingStatus::Confirmed->value,
                        'approved_via' => 'open_play_console',
                        'payment_method' => $effectiveMethod->value,
                        'approved_without_proof' => $approvedWithoutProof,
                    ],
                );

                $this->notificationService->notifyGuestBooking(
                    bookingCode: $linkedBooking->booking_code,
                    business: $lockedSession->business_id,
                    type: 'payment.approved',
                    title: 'Payment Verified & Booking Confirmed!',
                    body: "Your reservation {$linkedBooking->booking_code} at ".($lockedSession->business?->name ?? 'the venue').' is confirmed. Your Check-In QR Pass is now unlocked!',
                    severity: UserNotification::SEVERITY_SUCCESS,
                );

                if ($actor->isBusinessStaff()) {
                    $this->notificationService->notifyBusinessOwners(
                        business: $lockedSession->business_id,
                        type: 'payment.approved',
                        title: 'QR Payment Approved by Staff',
                        body: "{$actor->name} approved QR payment for {$linkedBooking->customer_name} ({$linkedBooking->booking_code}).",
                        actionUrl: "/owner/sessions/{$lockedSession->id}",
                        severity: UserNotification::SEVERITY_SUCCESS,
                        excludeUserId: $actor->id,
                        bookingCode: $linkedBooking->booking_code,
                    );
                }
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.payment_collected',
                subject: "{$lockedSession->title} · #{$lockedReg->queue_number} {$lockedReg->participant_name}",
                newValues: [
                    'amount_paid' => $amount,
                    'payment_method' => $effectiveMethod->value,
                ],
            );

            return $lockedReg->fresh();
        }, attempts: 3);
    }

    /**
     * Toggle sit-out / pause for a checked-in player so they are skipped during rotation without losing their spot.
     */
    public function togglePauseParticipant(User $actor, GroupSessionRegistration $registration): GroupSessionRegistration
    {
        $session = $registration->session()->firstOrFail();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $registration, $session): GroupSessionRegistration {
            $lockedReg = GroupSessionRegistration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedReg->status, [RegistrationStatus::CheckedIn, RegistrationStatus::Active], true)) {
                throw new InvalidBookingStateException('Only checked-in players can pause or sit out.');
            }

            $nextPaused = ! (bool) $lockedReg->is_paused;
            $updates = ['is_paused' => $nextPaused];

            if ($nextPaused && $lockedReg->status === RegistrationStatus::Active) {
                $updates['status'] = RegistrationStatus::CheckedIn;
                $updates['assigned_unit_id'] = null;
                $updates['consecutive_wins'] = 0;
            }

            $lockedReg->update($updates);

            $this->auditLogger->log(
                user: $actor,
                business: $session->business_id,
                action: $nextPaused ? 'group_session.player_paused' : 'group_session.player_resumed',
                subject: "{$session->title} · #{$lockedReg->queue_number} {$lockedReg->participant_name}",
            );

            return $lockedReg->fresh();
        });
    }

    /**
     * Owner marks an arriving registered player as Checked In and appends them to the live rotation order.
     */
    public function checkInParticipant(User $actor, GroupSessionRegistration $registration): GroupSessionRegistration
    {
        $session = $registration->session()->firstOrFail();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $registration, $session): GroupSessionRegistration {
            $lockedSession = GroupSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            $lockedReg = GroupSessionRegistration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $lockedSession->isLiveOrOpen()) {
                throw new InvalidBookingStateException('Cannot check in players for a completed or cancelled session.');
            }

            if ($lockedReg->status === RegistrationStatus::CheckedIn || $lockedReg->status === RegistrationStatus::Active) {
                return $lockedReg;
            }

            if ($lockedReg->status !== RegistrationStatus::Registered) {
                throw new InvalidBookingStateException('Only confirmed registered players can be checked in. Promote waitlisted players first.');
            }

            if (! $lockedSession->allowsPayAtCourt() && (float) $lockedSession->rate_per_participant > 0 && ! $lockedReg->isPaid()) {
                throw new InvalidBookingStateException('Online payment must be verified before checking in for this session.');
            }

            $nextOrder = ((int) GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->max('rotation_order')) + 1;

            $lockedReg->update([
                'status' => RegistrationStatus::CheckedIn,
                'rotation_order' => $nextOrder,
            ]);

            if ($lockedReg->booking_id !== null) {
                $linkedBooking = Booking::query()->whereKey($lockedReg->booking_id)->lockForUpdate()->first();
                if ($linkedBooking !== null && $linkedBooking->status === BookingStatus::Confirmed) {
                    $linkedBooking->update([
                        'status' => BookingStatus::CheckedIn,
                        'checked_in_at' => $linkedBooking->checked_in_at ?? now(),
                    ]);
                }
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.checked_in',
                subject: "{$lockedSession->title} · #{$lockedReg->queue_number} {$lockedReg->participant_name}",
                oldValues: ['status' => RegistrationStatus::Registered->value],
                newValues: ['status' => RegistrationStatus::CheckedIn->value, 'rotation_order' => $nextOrder],
            );

            return $lockedReg->fresh();
        }, attempts: 3);
    }

    /**
     * 1-Tap Paddle Stack / 4-On 4-Off / Winners Stay Rotation across 1 or more courts.
     *
     * @param  array<int, int>  $winnerRegistrationIds
     */
    public function rotateNextBatch(User $actor, GroupSession $session, array $winnerRegistrationIds = []): GroupSession
    {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $session, $winnerRegistrationIds): GroupSession {
            $lockedSession = GroupSession::query()
                ->with(['bookableUnit', 'bookableUnits'])
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedSession->isLiveOrOpen()) {
                throw new InvalidBookingStateException('Cannot rotate a completed or cancelled session.');
            }

            $batchSize = max(2, (int) ($lockedSession->batch_size ?: 4));
            $units = $lockedSession->resolvedUnits()->values();
            $courtCount = max(1, $units->count());
            $totalCapacity = $batchSize * $courtCount;
            $isWinnersStay = ($lockedSession->rotation_mode ?? 'paddle_stack') === 'winners_stay';
            $winnerIds = array_map('intval', $winnerRegistrationIds);

            $currentActive = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->where('status', RegistrationStatus::Active->value)
                ->orderBy('rotation_order')
                ->orderBy('queue_number')
                ->get();

            $tailOrder = (int) GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->max('rotation_order');

            $stayingWinners = collect();
            $cycledOut = collect();
            $maxWinnersPerCourt = max(1, (int) floor($batchSize / 2));
            $winnersKeptPerCourt = [];

            foreach ($currentActive as $finished) {
                $assignedUnitId = $finished->assigned_unit_id ?? $units->first()?->id;
                $unitWinnerCount = $assignedUnitId !== null ? ($winnersKeptPerCourt[$assignedUnitId] ?? 0) : 0;

                $canStay = $isWinnersStay
                    && in_array($finished->id, $winnerIds, true)
                    && ! $finished->is_paused
                    && ((int) $finished->consecutive_wins) < 1
                    && $unitWinnerCount < $maxWinnersPerCourt;

                if ($canStay) {
                    $finished->update([
                        'games_played' => $finished->games_played + 1,
                        'consecutive_wins' => ((int) $finished->consecutive_wins) + 1,
                        'assigned_unit_id' => $assignedUnitId,
                    ]);
                    if ($assignedUnitId !== null) {
                        $winnersKeptPerCourt[$assignedUnitId] = $unitWinnerCount + 1;
                    }
                    $stayingWinners->push($finished);
                } else {
                    $tailOrder++;
                    $finished->update([
                        'status' => RegistrationStatus::CheckedIn,
                        'games_played' => $finished->games_played + 1,
                        'consecutive_wins' => 0,
                        'assigned_unit_id' => null,
                        'rotation_order' => $tailOrder,
                    ]);
                    $cycledOut->push($finished);
                }
            }

            $slotsNeeded = max(0, $totalCapacity - $stayingWinners->count());

            $nextBatch = $slotsNeeded > 0
                ? GroupSessionRegistration::query()
                    ->where('group_session_id', $lockedSession->id)
                    ->where('status', RegistrationStatus::CheckedIn->value)
                    ->where('is_paused', false)
                    ->orderByRaw('CASE WHEN rotation_order IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('rotation_order')
                    ->orderBy('queue_number')
                    ->limit($slotsNeeded)
                    ->get()
                : collect();

            if ($stayingWinners->isEmpty() && $nextBatch->isEmpty()) {
                throw new InvalidBookingStateException('Check in at least 1 unpaused player before starting or rotating a round.');
            }

            $courtSlotsUsed = [];
            foreach ($stayingWinners as $winner) {
                $uid = $winner->assigned_unit_id ?? $units->first()?->id;
                if ($uid !== null) {
                    $courtSlotsUsed[$uid] = ($courtSlotsUsed[$uid] ?? 0) + 1;
                }
            }

            foreach ($nextBatch as $player) {
                $assignedUnitId = $units->first()?->id;
                foreach ($units as $candidateUnit) {
                    if (($courtSlotsUsed[$candidateUnit->id] ?? 0) < $batchSize) {
                        $assignedUnitId = $candidateUnit->id;
                        $courtSlotsUsed[$candidateUnit->id] = ($courtSlotsUsed[$candidateUnit->id] ?? 0) + 1;
                        break;
                    }
                }

                $player->update([
                    'status' => RegistrationStatus::Active,
                    'assigned_unit_id' => $assignedUnitId,
                    'consecutive_wins' => 0,
                ]);
            }

            $lockedSession->update([
                'status' => GroupSessionStatus::InProgress,
                'current_round_started_at' => now(),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.rotated',
                subject: "{$lockedSession->title} · Next {$nextBatch->count()} on court",
                newValues: [
                    'rotation_mode' => $lockedSession->rotation_mode ?? 'paddle_stack',
                    'active_queue_numbers' => $stayingWinners->concat($nextBatch)->pluck('queue_number')->all(),
                    'cycled_out_queue_numbers' => $cycledOut->pluck('queue_number')->all(),
                ],
            );

            return $lockedSession->fresh(['business', 'bookableUnit', 'bookableUnits', 'registrations']);
        });
    }

    /**
     * Cancel/remove a participant registration. Does not auto-promote waitlist; owner promotes manually.
     */
    public function cancelRegistration(
        GroupSessionRegistration $registration,
        ?User $actor = null,
        ?string $reason = null,
    ): GroupSessionRegistration {
        $session = $registration->session()->firstOrFail();

        if ($actor !== null) {
            EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);
        }

        return DB::transaction(function () use ($registration, $session, $actor, $reason): GroupSessionRegistration {
            $lockedSession = GroupSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();
            $lockedReg = GroupSessionRegistration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if ($lockedReg->status === RegistrationStatus::Cancelled) {
                return $lockedReg;
            }

            $oldStatus = $lockedReg->status->value;
            $linkedBooking = $lockedReg->booking_id !== null
                ? Booking::query()->whereKey($lockedReg->booking_id)->lockForUpdate()->first()
                : null;

            if ($linkedBooking !== null && in_array($linkedBooking->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)) {
                if ($actor === null) {
                    throw new InvalidBookingStateException("Paid spots must be cancelled or refunded from your Digital Booking Pass ({$linkedBooking->booking_code}).");
                }

                EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $session->business_id);
            }

            $regUpdates = [
                'status' => RegistrationStatus::Cancelled,
                'rotation_order' => null,
                'assigned_unit_id' => null,
                'is_paused' => false,
            ];

            if ($lockedReg->payment_status === GroupSessionRegistration::PAYMENT_PENDING) {
                $regUpdates['payment_status'] = GroupSessionRegistration::PAYMENT_UNPAID;
                $regUpdates['amount_paid'] = 0.0;
            }

            $lockedReg->update($regUpdates);

            if ($linkedBooking !== null) {
                if ($linkedBooking->status === BookingStatus::PendingVerification) {
                    $linkedBooking->update([
                        'status' => BookingStatus::Cancelled,
                        'hold_expires_at' => null,
                        'cancelled_reason' => $reason ?: 'Participant left Open Play session',
                    ]);
                } elseif ($actor !== null && in_array($linkedBooking->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)) {
                    $linkedBooking->update([
                        'status' => BookingStatus::Cancelled,
                        'hold_expires_at' => null,
                        'cancelled_reason' => $reason ?: 'Removed from Open Play session by host',
                    ]);
                }
            }

            if ($lockedSession->status === GroupSessionStatus::Full) {
                $activeRosterCount = GroupSessionRegistration::query()
                    ->where('group_session_id', $lockedSession->id)
                    ->whereIn('status', [
                        RegistrationStatus::Registered->value,
                        RegistrationStatus::CheckedIn->value,
                        RegistrationStatus::Active->value,
                    ])
                    ->count();

                if ($activeRosterCount < $lockedSession->max_participants) {
                    $lockedSession->update(['status' => GroupSessionStatus::Open]);
                }
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.registration_cancelled',
                subject: "{$lockedSession->title} · #{$lockedReg->queue_number} {$lockedReg->participant_name}",
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => RegistrationStatus::Cancelled->value, 'reason' => $reason],
            );

            if ($actor === null) {
                $sessionLabel = $lockedSession->business?->session_label ?: 'Open Play';
                $this->notificationService->notifyBusinessTeam(
                    business: $lockedSession->business_id,
                    type: 'group_session.registration_cancelled',
                    title: "{$sessionLabel} Spot Released",
                    body: "{$lockedReg->participant_name} (#{$lockedReg->queue_number}) left {$lockedSession->title}.",
                    actionUrl: "/owner/sessions/{$lockedSession->id}",
                    severity: UserNotification::SEVERITY_WARNING,
                    requiredStaffPermission: StaffPermission::HostOpenPlay,
                );
            } elseif ($linkedBooking !== null) {
                $this->notificationService->notifyGuestBooking(
                    bookingCode: $linkedBooking->booking_code,
                    business: $lockedSession->business_id,
                    type: 'booking.cancelled',
                    title: 'Open Play Registration Cancelled',
                    body: "Your spot for {$lockedSession->title} ({$linkedBooking->booking_code}) was cancelled"
                        .($reason ? ": {$reason}." : '.'),
                    severity: UserNotification::SEVERITY_DANGER,
                );
            }

            return $lockedReg->fresh();
        }, attempts: 3);
    }

    /**
     * Owner manually promotes the next waitlisted player (#1 in waitlist) into a confirmed Registered spot.
     */
    public function promoteNextWaitlisted(User $actor, GroupSession $session): GroupSessionRegistration
    {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $session): GroupSessionRegistration {
            $lockedSession = GroupSession::query()->with('business')->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $lockedSession->isAcceptingRegistrations()) {
                throw new InvalidBookingStateException('Cannot promote waitlist on a completed or cancelled session.');
            }

            $activeRosterCount = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->whereIn('status', [
                    RegistrationStatus::Registered->value,
                    RegistrationStatus::CheckedIn->value,
                    RegistrationStatus::Active->value,
                ])
                ->count();

            if ($activeRosterCount >= $lockedSession->max_participants) {
                throw new InvalidBookingStateException('Session is already at full capacity. Remove a no-show or cancelled player first.');
            }

            $nextWaitlisted = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->where('status', RegistrationStatus::Waitlist->value)
                ->orderBy('queue_number')
                ->lockForUpdate()
                ->first();

            if ($nextWaitlisted === null) {
                throw new InvalidBookingStateException('There are no waitlisted players in this session.');
            }

            $regUpdates = [
                'status' => RegistrationStatus::Registered,
            ];
            $promotedBooking = null;

            if (! $lockedSession->allowsPayAtCourt()
                && (float) $lockedSession->rate_per_participant > 0.0
                && $lockedSession->supportsOnlinePayment()
                && $nextWaitlisted->booking_id === null
            ) {
                $business = $lockedSession->business;
                $firstMethod = $business?->configuredPublicPaymentMethods()[0] ?? null;

                if ($business === null || $firstMethod === null) {
                    throw new InvalidBookingStateException('Online payment must be configured before promoting players on a prepaid-only session.');
                }

                $holdMinutes = max(5, (int) ($business->payment_hold_minutes ?: 15));
                $promotedBooking = Booking::query()->create([
                    'booking_code' => $this->generatePlayerPassCode((string) $lockedSession->session_date?->toDateString()),
                    'business_id' => $business->id,
                    'customer_name' => $nextWaitlisted->participant_name,
                    'phone' => $nextWaitlisted->contact,
                    'booking_type' => BookingType::GroupSession,
                    'status' => BookingStatus::PendingVerification,
                    'payment_method' => $firstMethod,
                    'total_amount' => (float) $lockedSession->rate_per_participant,
                    'hold_expires_at' => now()->addMinutes($holdMinutes),
                ]);

                $regUpdates['booking_id'] = $promotedBooking->id;
                $regUpdates['payment_status'] = GroupSessionRegistration::PAYMENT_PENDING;
                $regUpdates['payment_method'] = $firstMethod->value;
                $regUpdates['amount_paid'] = 0.0;
            }

            $nextWaitlisted->update($regUpdates);

            if (($activeRosterCount + 1) >= $lockedSession->max_participants && $lockedSession->status === GroupSessionStatus::Open) {
                $lockedSession->update(['status' => GroupSessionStatus::Full]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.waitlist_promoted',
                subject: "{$lockedSession->title} · #{$nextWaitlisted->queue_number} {$nextWaitlisted->participant_name}",
                oldValues: ['status' => RegistrationStatus::Waitlist->value],
                newValues: array_filter([
                    'status' => RegistrationStatus::Registered->value,
                    'booking_id' => $promotedBooking?->id,
                    'booking_code' => $promotedBooking?->booking_code,
                ], static fn ($value) => $value !== null),
            );

            if ($promotedBooking !== null) {
                $holdMinutes = max(5, (int) ($lockedSession->business?->payment_hold_minutes ?: 15));
                $this->notificationService->notifyGuestBooking(
                    bookingCode: $promotedBooking->booking_code,
                    business: $lockedSession->business_id,
                    type: 'group_session.waitlist_promoted',
                    title: 'You Were Promoted from the Open Play Waitlist!',
                    body: "A spot opened in {$lockedSession->title}! Your pass {$promotedBooking->booking_code} is held for {$holdMinutes} minutes — submit your {$promotedBooking->payment_method->shortLabel()} receipt screenshot to lock it in.",
                    severity: UserNotification::SEVERITY_SUCCESS,
                );
            }

            return $nextWaitlisted->fresh(['session', 'booking']);
        }, attempts: 3);
    }

    /**
     * Mark an Open Play session as Completed.
     */
    public function completeSession(User $actor, GroupSession $session): GroupSession
    {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $session): GroupSession {
            $lockedSession = GroupSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($lockedSession->status === GroupSessionStatus::Cancelled) {
                throw new InvalidBookingStateException('A cancelled session cannot be marked completed.');
            }

            $activePlayers = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->where('status', RegistrationStatus::Active->value)
                ->get();

            foreach ($activePlayers as $player) {
                $player->update([
                    'status' => RegistrationStatus::CheckedIn,
                    'games_played' => $player->games_played + 1,
                ]);
            }

            $oldStatus = $lockedSession->status->value;
            $lockedSession->update([
                'status' => GroupSessionStatus::Completed,
                'current_round_started_at' => null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.completed',
                subject: $lockedSession->title,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => GroupSessionStatus::Completed->value],
            );

            return $lockedSession->fresh(['business', 'bookableUnit', 'registrations']);
        });
    }

    /**
     * Cancel an Open Play session and release its court booking_slots lock so hourly reservations re-open immediately.
     */
    public function cancelSession(User $actor, GroupSession $session, ?string $reason = null): GroupSession
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $session->business_id);

        return DB::transaction(function () use ($actor, $session, $reason): GroupSession {
            $lockedSession = GroupSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($lockedSession->status === GroupSessionStatus::Cancelled) {
                return $lockedSession;
            }

            $oldStatus = $lockedSession->status->value;
            $lockedSession->update([
                'status' => GroupSessionStatus::Cancelled,
                'current_round_started_at' => null,
            ]);

            if ($lockedSession->block_booking_id !== null) {
                Booking::query()
                    ->whereKey($lockedSession->block_booking_id)
                    ->update([
                        'status' => BookingStatus::Cancelled->value,
                        'cancelled_reason' => $reason ?: 'Open Play session cancelled by owner',
                    ]);

                BookingSlot::query()
                    ->where('booking_id', $lockedSession->block_booking_id)
                    ->update(['active_lock_key' => null]);
            }

            $participantRegs = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->where('status', '!=', RegistrationStatus::Cancelled->value)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $participantBookingIds = $participantRegs
                ->pluck('booking_id')
                ->filter()
                ->all();

            foreach ($participantRegs as $reg) {
                $regUpdates = [
                    'status' => RegistrationStatus::Cancelled,
                    'rotation_order' => null,
                    'assigned_unit_id' => null,
                    'is_paused' => false,
                ];
                if ($reg->payment_status === GroupSessionRegistration::PAYMENT_PENDING) {
                    $regUpdates['payment_status'] = GroupSessionRegistration::PAYMENT_UNPAID;
                    $regUpdates['amount_paid'] = 0.0;
                }
                $reg->update($regUpdates);
            }

            if ($participantBookingIds !== []) {
                Booking::query()
                    ->whereIn('id', $participantBookingIds)
                    ->whereIn('status', [
                        BookingStatus::PendingVerification->value,
                        BookingStatus::Confirmed->value,
                        BookingStatus::CheckedIn->value,
                    ])
                    ->update([
                        'status' => BookingStatus::Cancelled->value,
                        'hold_expires_at' => null,
                        'cancelled_reason' => $reason ?: 'Open Play session cancelled by owner',
                    ]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.cancelled',
                subject: $lockedSession->title,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => GroupSessionStatus::Cancelled->value, 'reason' => $reason],
            );

            return $lockedSession->fresh(['business', 'bookableUnit', 'registrations']);
        }, attempts: 3);
    }

    /**
     * Compute structured paddle stack board groups for both public view and owner host console.
     *
     * @return array{
     *     onCourt: Collection<int, GroupSessionRegistration>,
     *     sideA: Collection<int, GroupSessionRegistration>,
     *     sideB: Collection<int, GroupSessionRegistration>,
     *     onDeck: Collection<int, GroupSessionRegistration>,
     *     waitingQueue: Collection<int, GroupSessionRegistration>,
     *     registered: Collection<int, GroupSessionRegistration>,
     *     waitlist: Collection<int, GroupSessionRegistration>,
     *     activeRosterCount: int,
     *     checkedInCount: int,
     *     waitlistCount: int,
     *     spotsLeft: int,
     *     capacityPercent: int,
     *     isFull: bool
     * }
     */
    public function getBoardState(GroupSession $session): array
    {
        $all = $session->registrations()->with(['assignedUnit', 'booking'])->get();
        $batchSize = max(2, (int) ($session->batch_size ?: 4));
        $half = (int) ceil($batchSize / 2);

        $onCourt = $all
            ->where('status', RegistrationStatus::Active)
            ->sortBy(fn (GroupSessionRegistration $r) => [$r->rotation_order ?? PHP_INT_MAX, $r->queue_number])
            ->values();

        $checkedInWaiting = $all
            ->where('status', RegistrationStatus::CheckedIn)
            ->sortBy(fn (GroupSessionRegistration $r) => [$r->rotation_order ?? PHP_INT_MAX, $r->queue_number])
            ->values();

        $registered = $all
            ->where('status', RegistrationStatus::Registered)
            ->sortBy('queue_number')
            ->values();

        $waitlist = $all
            ->where('status', RegistrationStatus::Waitlist)
            ->sortBy('queue_number')
            ->values();

        $activeRosterCount = $onCourt->count() + $checkedInWaiting->count() + $registered->count();
        $pausedPlayers = $checkedInWaiting->where('is_paused', true)->values();
        $readyWaiting = $checkedInWaiting->where('is_paused', false)->values();
        $max = max(1, (int) $session->max_participants);
        $spotsLeft = max(0, $max - $activeRosterCount);
        $paidRegs = $all
            ->where('status', '!=', RegistrationStatus::Cancelled)
            ->where('payment_status', GroupSessionRegistration::PAYMENT_PAID);

        return [
            'onCourt' => $onCourt,
            'sideA' => $onCourt->take($half)->values(),
            'sideB' => $onCourt->slice($half)->values(),
            'onDeck' => $readyWaiting->take($session->totalActiveCapacity())->values(),
            'waitingQueue' => $readyWaiting->slice($session->totalActiveCapacity())->values(),
            'pausedPlayers' => $pausedPlayers,
            'registered' => $registered,
            'waitlist' => $waitlist,
            'activeRosterCount' => $activeRosterCount,
            'checkedInCount' => $onCourt->count() + $checkedInWaiting->count(),
            'waitlistCount' => $waitlist->count(),
            'paidCount' => $paidRegs->count(),
            'collectedRevenue' => (float) $paidRegs->sum('amount_paid'),
            'spotsLeft' => $spotsLeft,
            'capacityPercent' => (int) min(100, round(($activeRosterCount / $max) * 100)),
            'isFull' => $activeRosterCount >= $max,
        ];
    }

    private function generateUniqueSlug(string $title, string $date): string
    {
        $base = Str::slug($title.'-'.CarbonImmutable::parse($date)->format('M-j'));
        if ($base === '') {
            $base = 'open-play-'.$date;
        }

        $slug = $base;
        $counter = 2;
        while (GroupSession::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function generateSessionBlockCode(string $date): string
    {
        $dateStamp = CarbonImmutable::parse($date)->format('Ymd');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $code = "OP-{$dateStamp}-{$suffix}";
            if (! Booking::query()->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique Open Play block code.');
    }

    private function generatePlayerPassCode(string $date): string
    {
        $dateStamp = CarbonImmutable::parse($date !== '' ? $date : now('Asia/Manila')->toDateString())->format('Ymd');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 15; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 8; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $code = "MR-{$dateStamp}-{$suffix}";
            if (! Booking::query()->where('booking_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique Open Play player pass code.');
    }
}
