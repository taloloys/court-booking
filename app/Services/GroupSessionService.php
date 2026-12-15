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
     * Create an Open Play / Group Session and atomically lock its unit's slots so private hourly bookings cannot collide.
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
    ): GroupSession {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        if ($unit->business_id !== $business->id) {
            throw new InvalidSlotRequestException('Selected unit does not belong to this business.');
        }

        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            throw new InvalidSlotRequestException('Session title is required.');
        }

        $normalizedDate = CarbonImmutable::parse($sessionDate, 'Asia/Manila')->toDateString();
        $duration = max(15, (int) $unit->slot_duration_minutes);
        $start = CarbonImmutable::parse($startTime);
        $end = CarbonImmutable::parse($endTime);
        $normalizedStart = $start->format('H:i:s');
        $normalizedEnd = $end->format('H:i:s');

        if ($end->lessThanOrEqualTo($start)) {
            throw new InvalidSlotRequestException('Session end time must be after start time.');
        }

        $open = CarbonImmutable::parse($business->operating_open_time)->format('H:i:s');
        $close = CarbonImmutable::parse($business->operating_close_time)->format('H:i:s');
        if ($normalizedStart < $open || $normalizedEnd > $close) {
            throw new InvalidSlotRequestException('Session hours must fall within business operating hours.');
        }

        // Build slot intervals covering [start, end)
        $intervals = [];
        $cursor = $start;
        while ($cursor->lessThan($end)) {
            $next = $cursor->addMinutes($duration);
            if ($next->greaterThan($end)) {
                throw new InvalidSlotRequestException("Session duration must align to {$duration}-minute slot intervals.");
            }
            $intervals[] = [
                'start_time' => $cursor->format('H:i:s'),
                'end_time' => $next->format('H:i:s'),
                'lock_key' => BookingSlot::makeActiveLockKey($unit->id, $normalizedDate, $cursor->format('H:i:s')),
            ];
            $cursor = $next;
        }

        if ($intervals === []) {
            throw new InvalidSlotRequestException('Session must cover at least one bookable slot.');
        }

        try {
            return DB::transaction(function () use (
                $actor,
                $business,
                $unit,
                $cleanTitle,
                $normalizedDate,
                $normalizedStart,
                $normalizedEnd,
                $maxParticipants,
                $ratePerParticipant,
                $batchSize,
                $intervals,
            ): GroupSession {
                $lockedUnit = BookableUnit::query()->whereKey($unit->id)->lockForUpdate()->firstOrFail();
                if (! $lockedUnit->is_active) {
                    throw new InvalidSlotRequestException('Cannot create a session on an inactive unit.');
                }

                $conflictingSlot = BookingSlot::query()
                    ->where('bookable_unit_id', $lockedUnit->id)
                    ->whereDate('date', $normalizedDate)
                    ->whereNotNull('active_lock_key')
                    ->where('start_time', '<', $normalizedEnd)
                    ->where('end_time', '>', $normalizedStart)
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

                foreach ($intervals as $interval) {
                    $blockBooking->slots()->create([
                        'bookable_unit_id' => $lockedUnit->id,
                        'date' => $normalizedDate,
                        'start_time' => $interval['start_time'],
                        'end_time' => $interval['end_time'],
                        'unit_rate' => 0,
                        'active_lock_key' => $interval['lock_key'],
                    ]);
                }

                $session = GroupSession::query()->create([
                    'business_id' => $business->id,
                    'bookable_unit_id' => $lockedUnit->id,
                    'block_booking_id' => $blockBooking->id,
                    'title' => $cleanTitle,
                    'slug' => $this->generateUniqueSlug($cleanTitle, $normalizedDate),
                    'session_date' => $normalizedDate,
                    'start_time' => $normalizedStart,
                    'end_time' => $normalizedEnd,
                    'max_participants' => max(2, min(128, $maxParticipants)),
                    'batch_size' => max(2, min(12, $batchSize)),
                    'rate_per_participant' => max(0, $ratePerParticipant),
                    'status' => GroupSessionStatus::Open,
                ]);

                $this->auditLogger->log(
                    user: $actor,
                    business: $business->id,
                    action: 'group_session.created',
                    subject: "{$session->title} ({$lockedUnit->name} · {$normalizedDate})",
                    newValues: [
                        'group_session_id' => $session->id,
                        'slug' => $session->slug,
                        'block_booking_id' => $blockBooking->id,
                        'max_participants' => $session->max_participants,
                        'rate_per_participant' => $session->rate_per_participant,
                    ],
                );

                return $session->load(['business', 'bookableUnit', 'registrations']);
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
     * Register a participant (public guest or owner walk-in) into an Open Play session or its overflow waitlist.
     */
    public function registerParticipant(
        GroupSession $session,
        string $participantName,
        string $contact,
        ?string $skillLevel = null,
        ?User $actor = null,
        bool $autoCheckIn = false,
    ): GroupSessionRegistration {
        if ($actor !== null) {
            EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);
        }

        $cleanName = trim($participantName);
        if ($cleanName === '') {
            throw new InvalidBookingStateException('Participant name is required.');
        }

        $normalizedPhone = PhoneNormalizer::normalize($contact);
        if (! PhoneNormalizer::isValid($contact)) {
            throw new InvalidBookingStateException('Enter a valid mobile contact number.');
        }

        $resolvedSkill = array_key_exists((string) $skillLevel, GroupSessionRegistration::SKILL_LEVELS)
            ? (string) $skillLevel
            : 'all_levels';

        return DB::transaction(function () use ($session, $cleanName, $normalizedPhone, $resolvedSkill, $actor, $autoCheckIn): GroupSessionRegistration {
            $lockedSession = GroupSession::query()
                ->with('business')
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

            $registration = GroupSessionRegistration::query()->create([
                'group_session_id' => $lockedSession->id,
                'participant_name' => $cleanName,
                'contact' => $normalizedPhone,
                'queue_number' => $nextQueueNumber,
                'rotation_order' => $rotationOrder,
                'games_played' => 0,
                'skill_level' => $resolvedSkill,
                'status' => $status,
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

            return $registration->fresh(['session']);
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

            if (! $lockedSession->isAcceptingRegistrations()) {
                throw new InvalidBookingStateException('Cannot check in players for a completed or cancelled session.');
            }

            if ($lockedReg->status === RegistrationStatus::CheckedIn || $lockedReg->status === RegistrationStatus::Active) {
                return $lockedReg;
            }

            if ($lockedReg->status !== RegistrationStatus::Registered) {
                throw new InvalidBookingStateException('Only confirmed registered players can be checked in. Promote waitlisted players first.');
            }

            $nextOrder = ((int) GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->max('rotation_order')) + 1;

            $lockedReg->update([
                'status' => RegistrationStatus::CheckedIn,
                'rotation_order' => $nextOrder,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.checked_in',
                subject: "{$lockedSession->title} · #{$lockedReg->queue_number} {$lockedReg->participant_name}",
                oldValues: ['status' => RegistrationStatus::Registered->value],
                newValues: ['status' => RegistrationStatus::CheckedIn->value, 'rotation_order' => $nextOrder],
            );

            return $lockedReg->fresh();
        });
    }

    /**
     * 1-Tap Paddle Stack Rotation: cycles current active players to the back of the queue and brings the next batch onto the court.
     */
    public function rotateNextBatch(User $actor, GroupSession $session): GroupSession
    {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $session): GroupSession {
            $lockedSession = GroupSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $lockedSession->isAcceptingRegistrations()) {
                throw new InvalidBookingStateException('Cannot rotate a completed or cancelled session.');
            }

            $batchSize = max(2, (int) ($lockedSession->batch_size ?: 4));

            $currentActive = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->where('status', RegistrationStatus::Active->value)
                ->orderBy('rotation_order')
                ->orderBy('queue_number')
                ->get();

            $tailOrder = (int) GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->max('rotation_order');

            foreach ($currentActive as $finished) {
                $tailOrder++;
                $finished->update([
                    'status' => RegistrationStatus::CheckedIn,
                    'games_played' => $finished->games_played + 1,
                    'rotation_order' => $tailOrder,
                ]);
            }

            $nextBatch = GroupSessionRegistration::query()
                ->where('group_session_id', $lockedSession->id)
                ->where('status', RegistrationStatus::CheckedIn->value)
                ->orderByRaw('CASE WHEN rotation_order IS NULL THEN 1 ELSE 0 END')
                ->orderBy('rotation_order')
                ->orderBy('queue_number')
                ->limit($batchSize)
                ->get();

            if ($nextBatch->isEmpty()) {
                throw new InvalidBookingStateException('Check in at least 1 player before starting or rotating a round.');
            }

            foreach ($nextBatch as $player) {
                $player->update([
                    'status' => RegistrationStatus::Active,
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
                    'active_queue_numbers' => $nextBatch->pluck('queue_number')->all(),
                    'cycled_out_queue_numbers' => $currentActive->pluck('queue_number')->all(),
                ],
            );

            return $lockedSession->fresh(['business', 'bookableUnit', 'registrations']);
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
            $lockedReg->update([
                'status' => RegistrationStatus::Cancelled,
                'rotation_order' => null,
            ]);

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
            }

            return $lockedReg->fresh();
        });
    }

    /**
     * Owner manually promotes the next waitlisted player (#1 in waitlist) into a confirmed Registered spot.
     */
    public function promoteNextWaitlisted(User $actor, GroupSession $session): GroupSessionRegistration
    {
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $session->business_id, StaffPermission::HostOpenPlay);

        return DB::transaction(function () use ($actor, $session): GroupSessionRegistration {
            $lockedSession = GroupSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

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

            $nextWaitlisted->update([
                'status' => RegistrationStatus::Registered,
            ]);

            if (($activeRosterCount + 1) >= $lockedSession->max_participants && $lockedSession->status === GroupSessionStatus::Open) {
                $lockedSession->update(['status' => GroupSessionStatus::Full]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.waitlist_promoted',
                subject: "{$lockedSession->title} · #{$nextWaitlisted->queue_number} {$nextWaitlisted->participant_name}",
                oldValues: ['status' => RegistrationStatus::Waitlist->value],
                newValues: ['status' => RegistrationStatus::Registered->value],
            );

            return $nextWaitlisted->fresh();
        });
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

            $this->auditLogger->log(
                user: $actor,
                business: $lockedSession->business_id,
                action: 'group_session.cancelled',
                subject: $lockedSession->title,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => GroupSessionStatus::Cancelled->value, 'reason' => $reason],
            );

            return $lockedSession->fresh(['business', 'bookableUnit', 'registrations']);
        });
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
        $all = $session->registrations()->get();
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

        $onDeck = $checkedInWaiting->take($batchSize)->values();
        $waitingQueue = $checkedInWaiting->slice($batchSize)->values();

        $registered = $all
            ->where('status', RegistrationStatus::Registered)
            ->sortBy('queue_number')
            ->values();

        $waitlist = $all
            ->where('status', RegistrationStatus::Waitlist)
            ->sortBy('queue_number')
            ->values();

        $activeRosterCount = $onCourt->count() + $checkedInWaiting->count() + $registered->count();
        $max = max(1, (int) $session->max_participants);
        $spotsLeft = max(0, $max - $activeRosterCount);

        return [
            'onCourt' => $onCourt,
            'sideA' => $onCourt->take($half)->values(),
            'sideB' => $onCourt->slice($half)->values(),
            'onDeck' => $onDeck,
            'waitingQueue' => $waitingQueue,
            'registered' => $registered,
            'waitlist' => $waitlist,
            'activeRosterCount' => $activeRosterCount,
            'checkedInCount' => $onCourt->count() + $checkedInWaiting->count(),
            'waitlistCount' => $waitlist->count(),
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
}
