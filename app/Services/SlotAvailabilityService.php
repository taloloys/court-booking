<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PricingModel;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\GroupSession;
use App\Models\UnitRatePackage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class SlotAvailabilityService
{
    public function __construct(
        private readonly SlotBookingService $bookingService,
    ) {}

    /**
     * Generate time slot definitions between a business's operating open and close times.
     *
     * @return array<int, array{
     *     start_time: string,
     *     end_time: string,
     *     start_label: string,
     *     end_label: string,
     *     hour: int,
     *     period: string
     * }>
     */
    public function generateSlotTimes(Business $business, int $durationMinutes = 60): array
    {
        $open = $business->isOpen24Hours()
            ? CarbonImmutable::parse('00:00:00')
            : CarbonImmutable::parse($business->operating_open_time);
        $close = $business->isOpen24Hours()
            ? $open->addDay()
            : CarbonImmutable::parse($business->operating_close_time);
        $step = max(15, $durationMinutes);

        if ($close->lessThanOrEqualTo($open)) {
            return [];
        }

        $times = [];
        $cursor = $open;

        while ($cursor->addMinutes($step)->lessThanOrEqualTo($close)) {
            $next = $cursor->addMinutes($step);
            $hour = (int) $cursor->format('G');

            $times[] = [
                'start_time' => $cursor->format('H:i:s'),
                'end_time' => $next->format('H:i:s'),
                'start_label' => $cursor->format('h:i A'),
                'end_label' => $next->format('h:i A'),
                'hour' => $hour,
                'period' => match (true) {
                    $hour < 12 => 'morning',
                    $hour < 17 => 'afternoon',
                    default => 'evening',
                },
            ];

            $cursor = $next;
        }

        return $times;
    }

    /**
     * Build the full daily slot availability matrix for a business's active units.
     *
     * @return array{
     *     date: string,
     *     times: array<int, array<string, mixed>>,
     *     units: array<int, array<string, mixed>>
     * }
     */
    public function getDailyMatrix(Business $business, string $date): array
    {
        $this->bookingService->releaseExpiredHolds($business->id);

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $nowManila = CarbonImmutable::now('Asia/Manila');
        $units = $business->activeUnits()->get();

        if ($units->isEmpty()) {
            return [
                'date' => $normalizedDate,
                'times' => $this->generateSlotTimes($business),
                'units' => [],
            ];
        }

        $timesByStart = [];
        foreach ($units as $unit) {
            foreach ($this->generateSlotTimes($business, $unit->slot_duration_minutes) as $timeRow) {
                $timesByStart[$timeRow['start_time']] ??= $timeRow;
            }
        }
        ksort($timesByStart);
        $times = array_values($timesByStart);

        $bookingSlots = BookingSlot::query()
            ->with('booking')
            ->whereIn('bookable_unit_id', $units->pluck('id'))
            ->whereDate('date', $normalizedDate)
            ->whereHas('booking', fn ($q) => $q->whereIn('status', [
                BookingStatus::PendingVerification->value,
                BookingStatus::Confirmed->value,
                BookingStatus::CheckedIn->value,
                BookingStatus::Waitlisted->value,
            ]))
            ->get();

        $activeByCoord = [];
        $activeRangesByUnit = [];
        $waitlistByCoord = [];

        foreach ($bookingSlots as $slot) {
            $booking = $slot->booking;
            if ($booking === null) {
                continue;
            }

            $normalizedStart = BookingSlot::normalizeTime((string) $slot->start_time);
            $normalizedEnd = BookingSlot::normalizeTime((string) $slot->end_time);
            $coord = $slot->bookable_unit_id.'|'.$normalizedStart;

            if ($booking->status->holdsSlotLock()) {
                $activeByCoord[$coord] = $booking;
                $activeRangesByUnit[$slot->bookable_unit_id][] = [
                    'start_time' => $normalizedStart,
                    'end_time' => $normalizedEnd,
                    'booking' => $booking,
                ];
            } elseif ($booking->status === BookingStatus::Waitlisted) {
                $waitlistByCoord[$coord][] = [
                    'booking_id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'customer_name' => $booking->customer_name,
                    'phone' => $booking->phone,
                    'queue_position' => $booking->queue_position ?? 9999,
                ];
            }
        }

        foreach ($waitlistByCoord as &$entries) {
            usort(
                $entries,
                static fn (array $a, array $b): int => ($a['queue_position'] <=> $b['queue_position'])
                    ?: ($a['booking_id'] <=> $b['booking_id'])
            );
        }
        unset($entries);

        $groupSessionsByBlockId = GroupSession::query()
            ->where('business_id', $business->id)
            ->whereNotNull('block_booking_id')
            ->whereDate('session_date', $normalizedDate)
            ->get()
            ->keyBy('block_booking_id');

        $unitMatrices = [];

        foreach ($units as $unit) {
            $unitTimes = $this->generateSlotTimes($business, $unit->slot_duration_minutes);
            $unitSlots = [];
            $openCount = 0;

            foreach ($unitTimes as $timeDef) {
                $coord = $unit->id.'|'.$timeDef['start_time'];
                $activeBooking = $activeByCoord[$coord] ?? null;

                if ($activeBooking === null && isset($activeRangesByUnit[$unit->id])) {
                    foreach ($activeRangesByUnit[$unit->id] as $range) {
                        if (BookingSlot::rangesOverlap($range['start_time'], $range['end_time'], $timeDef['start_time'], $timeDef['end_time'])) {
                            $activeBooking = $range['booking'];
                            break;
                        }
                    }
                }

                $waitlist = $waitlistByCoord[$coord] ?? [];

                $slotStart = CarbonImmutable::parse($normalizedDate.' '.$timeDef['start_time'], 'Asia/Manila');
                $slotEnd = $timeDef['end_time'] === '00:00:00'
                    ? $slotStart->addDay()->startOfDay()
                    : CarbonImmutable::parse($normalizedDate.' '.$timeDef['end_time'], 'Asia/Manila');
                $isPast = $slotStart->lessThan($nowManila);
                $hasEnded = $slotEnd->lessThanOrEqualTo($nowManila);

                if ($activeBooking === null) {
                    $status = 'available';
                    if (! $isPast) {
                        $openCount++;
                    }
                } elseif ($activeBooking->booking_type === BookingType::GroupSession) {
                    $status = 'group_session';
                } elseif ($activeBooking->booking_type === BookingType::WalkIn) {
                    $status = 'walk_in_blocked';
                } elseif ($activeBooking->status === BookingStatus::PendingVerification) {
                    $status = 'pending_verification';
                } else {
                    $status = 'booked';
                }

                $linkedSession = $activeBooking ? ($groupSessionsByBlockId[$activeBooking->id] ?? null) : null;

                $unitSlots[$timeDef['start_time']] = [
                    'key' => $unit->id.'|'.$normalizedDate.'|'.$timeDef['start_time'],
                    'bookable_unit_id' => $unit->id,
                    'unit_name' => $unit->name,
                    'unit_rate' => (float) $unit->rate,
                    'pricing_model' => ($unit->pricing_model ?? PricingModel::PerHour)->value,
                    'is_consumable' => $unit->isConsumable(),
                    'formatted_rate' => $unit->formattedRate(),
                    'formatted_rate_with_basis' => $unit->formattedRateWithBasis($business->unit_label),
                    'date' => $normalizedDate,
                    'start_time' => $timeDef['start_time'],
                    'end_time' => $timeDef['end_time'],
                    'start_label' => $timeDef['start_label'],
                    'end_label' => $timeDef['end_label'],
                    'hour' => $timeDef['hour'],
                    'period' => $timeDef['period'],
                    'status' => $status,
                    'is_past' => $isPast,
                    'has_ended' => $hasEnded,
                    'waitlist_count' => count($waitlist),
                    'waitlist' => $waitlist,
                    'active_booking' => $activeBooking ? [
                        'id' => $activeBooking->id,
                        'booking_code' => $activeBooking->booking_code,
                        'customer_name' => $activeBooking->customer_name,
                        'phone' => $activeBooking->phone,
                        'special_instructions' => $activeBooking->special_instructions,
                        'payment_proof_note' => $activeBooking->payment_proof_note,
                        'status' => $activeBooking->status->value,
                        'booking_type' => $activeBooking->booking_type->value,
                        'payment_method' => $activeBooking->payment_method->value,
                        'total_amount' => (float) $activeBooking->total_amount,
                        'is_consumable' => (bool) $activeBooking->is_consumable,
                        'consumable_credit' => (float) $activeBooking->consumable_credit,
                        'actual_spend_amount' => $activeBooking->actual_spend_amount !== null ? (float) $activeBooking->actual_spend_amount : null,
                        'consumable_balance_due' => (float) $activeBooking->consumable_balance_due,
                        'consumable_notes' => $activeBooking->consumable_notes,
                        'consumable_settled_at' => $activeBooking->consumable_settled_at?->toIso8601String(),
                        'has_payment_proof' => is_string($activeBooking->payment_proof_path) && $activeBooking->payment_proof_path !== '',
                        'payment_submitted_at' => $activeBooking->payment_submitted_at?->toIso8601String(),
                        'payment_verified_at' => $activeBooking->payment_verified_at?->toIso8601String(),
                        'payment_verified_by_user_id' => $activeBooking->payment_verified_by_user_id,
                        'verification_badge' => $activeBooking->paymentVerificationBadge(),
                        'hold_expires_at' => $activeBooking->hold_expires_at?->toIso8601String(),
                        'reschedule_count' => (int) $activeBooking->reschedule_count,
                        'refund_status' => $activeBooking->refund_status?->value,
                        'external_bridge_url' => $activeBooking->external_bridge_url,
                        'group_session_id' => $linkedSession?->id,
                        'group_session_slug' => $linkedSession?->slug,
                    ] : null,
                ];
            }

            $halfHourSlots = [];
            if ($unit->supportsHalfHour()) {
                $halfTimes = $this->generateSlotTimes($business, 30);
                foreach ($halfTimes as $hDef) {
                    $hBooking = null;
                    if (isset($activeRangesByUnit[$unit->id])) {
                        foreach ($activeRangesByUnit[$unit->id] as $range) {
                            if (BookingSlot::rangesOverlap($range['start_time'], $range['end_time'], $hDef['start_time'], $hDef['end_time'])) {
                                $hBooking = $range['booking'];
                                break;
                            }
                        }
                    }

                    $hStart = CarbonImmutable::parse($normalizedDate.' '.$hDef['start_time'], 'Asia/Manila');
                    $hIsPast = $hStart->lessThan($nowManila);

                    $halfHourSlots[$hDef['start_time']] = [
                        'key' => $unit->id.'|'.$normalizedDate.'|'.$hDef['start_time'].'|30',
                        'bookable_unit_id' => $unit->id,
                        'unit_name' => $unit->name,
                        'unit_rate' => $unit->effectiveHalfHourRate(),
                        'formatted_rate' => $unit->formattedHalfHourRate(),
                        'duration_minutes' => 30,
                        'date' => $normalizedDate,
                        'start_time' => $hDef['start_time'],
                        'end_time' => $hDef['end_time'],
                        'start_label' => $hDef['start_label'],
                        'end_label' => $hDef['end_label'],
                        'hour' => $hDef['hour'],
                        'period' => $hDef['period'],
                        'status' => $hBooking === null ? 'available' : 'booked',
                        'is_past' => $hIsPast,
                    ];
                }
            }

            $unitMatrices[] = [
                'id' => $unit->id,
                'name' => $unit->name,
                'description' => $unit->description,
                'room_type' => $unit->room_type?->value,
                'room_type_label' => $unit->roomTypeLabel(),
                'room_type_short_label' => $unit->roomTypeShortLabel(),
                'room_type_badge' => $unit->roomTypeBadge(),
                'rate' => (float) $unit->rate,
                'pricing_model' => ($unit->pricing_model ?? PricingModel::PerHour)->value,
                'is_consumable' => $unit->isConsumable(),
                'formatted_rate' => $unit->formattedRate(),
                'formatted_rate_with_basis' => $unit->formattedRateWithBasis($business->unit_label),
                'allow_half_hour' => $unit->supportsHalfHour(),
                'half_hour_rate' => $unit->effectiveHalfHourRate(),
                'formatted_half_hour_rate' => $unit->formattedHalfHourRate(),
                'half_hour_savings' => $unit->halfHourSavingsVsTwoHalves(),
                'slot_duration_minutes' => $unit->slot_duration_minutes,
                'capacity' => $unit->capacity,
                'metadata' => $unit->metadata ?? [],
                'open_count' => $openCount,
                'total_count' => count($unitTimes),
                'slots' => $unitSlots,
                'half_hour_slots' => $halfHourSlots,
            ];
        }

        return [
            'date' => $normalizedDate,
            'times' => $times,
            'units' => $unitMatrices,
        ];
    }

    /**
     * Batch-count remaining open slots per business for a target date and optional period/hour/range/duration filter without N+1 queries.
     *
     * @param  Collection<int, Business>  $businesses
     * @return array<int, int>
     */
    public function countOpenSlotsByBusinessForDate(
        Collection $businesses,
        string $date,
        ?string $timeFilter = null,
        ?string $endTimeFilter = null,
        ?int $durationHours = null,
    ): array {
        if ($businesses->isEmpty()) {
            return [];
        }

        $this->bookingService->releaseExpiredHolds();

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $nowManila = CarbonImmutable::now('Asia/Manila');

        $units = BookableUnit::query()
            ->whereIn('business_id', $businesses->pluck('id'))
            ->where('is_active', true)
            ->get(['id', 'business_id', 'slot_duration_minutes']);

        $unitsByBusiness = $units->groupBy('business_id');

        $lockedSlots = BookingSlot::query()
            ->whereIn('bookable_unit_id', $units->pluck('id'))
            ->whereDate('date', $normalizedDate)
            ->whereNotNull('active_lock_key')
            ->get(['bookable_unit_id', 'start_time', 'end_time']);

        $lockedRangesByUnit = [];
        foreach ($lockedSlots as $slot) {
            $lockedRangesByUnit[$slot->bookable_unit_id][] = [
                'start_time' => BookingSlot::normalizeTime((string) $slot->start_time),
                'end_time' => BookingSlot::normalizeTime((string) $slot->end_time),
            ];
        }

        $effectiveTime = ($timeFilter === null || $timeFilter === '' || $timeFilter === 'all')
            ? 'all'
            : (in_array($timeFilter, ['morning', 'afternoon', 'evening'], true)
                ? $timeFilter
                : BookingSlot::normalizeTime($timeFilter));

        $isClockStart = preg_match('/^\d{2}:\d{2}:\d{2}$/', $effectiveTime) === 1;
        $normalizedEnd = ($endTimeFilter !== null && $endTimeFilter !== '')
            ? BookingSlot::normalizeTime($endTimeFilter)
            : null;

        if ($normalizedEnd === null && $isClockStart && $durationHours !== null && $durationHours > 1) {
            [$h, $m] = array_map('intval', explode(':', $effectiveTime));
            $endMinutes = ($h * 60) + $m + ($durationHours * 60);
            if ($endMinutes <= 1440) {
                $normalizedEnd = $endMinutes === 1440
                    ? '00:00:00'
                    : sprintf('%02d:%02d:00', intdiv($endMinutes, 60), $endMinutes % 60);
            }
        }

        $isExplicitRange = $isClockStart && $normalizedEnd !== null && BookingSlot::comparableEndTime($normalizedEnd) > $effectiveTime;
        $requiredMinutes = ($durationHours !== null && $durationHours > 1) ? $durationHours * 60 : null;

        $counts = [];

        foreach ($businesses as $business) {
            $businessUnits = $unitsByBusiness->get($business->id, collect());
            $open = 0;

            foreach ($businessUnits as $unit) {
                $times = $this->generateSlotTimes($business, $unit->slot_duration_minutes);
                $unitLockedRanges = $lockedRangesByUnit[$unit->id] ?? [];

                if ($isExplicitRange) {
                    $rangeSlots = [];
                    $comparableTargetEnd = BookingSlot::comparableEndTime($normalizedEnd);
                    foreach ($times as $timeDef) {
                        if ($timeDef['start_time'] >= $effectiveTime && BookingSlot::comparableEndTime($timeDef['end_time']) <= $comparableTargetEnd) {
                            $rangeSlots[] = $timeDef;
                        }
                    }

                    if ($this->rangeSlotsFullyOpen($rangeSlots, $effectiveTime, $normalizedEnd, $normalizedDate, $nowManila, $unitLockedRanges)) {
                        $open++;
                    }

                    continue;
                }

                if ($requiredMinutes !== null && ! $isClockStart) {
                    $totalSlots = count($times);
                    for ($i = 0; $i < $totalSlots; $i++) {
                        $firstSlot = $times[$i];
                        if ($effectiveTime !== 'all' && $firstSlot['period'] !== $effectiveTime) {
                            continue;
                        }

                        if ($this->hasConsecutiveOpenMinutes($times, $i, $requiredMinutes, $normalizedDate, $nowManila, $unitLockedRanges)) {
                            $open++;
                        }
                    }

                    continue;
                }

                foreach ($times as $timeDef) {
                    if ($effectiveTime !== 'all') {
                        if (in_array($effectiveTime, ['morning', 'afternoon', 'evening'], true)) {
                            if ($timeDef['period'] !== $effectiveTime) {
                                continue;
                            }
                        } elseif ($timeDef['start_time'] !== $effectiveTime) {
                            continue;
                        }
                    }

                    $slotStart = CarbonImmutable::parse($normalizedDate.' '.$timeDef['start_time'], 'Asia/Manila');
                    if ($slotStart->lessThan($nowManila)) {
                        continue;
                    }

                    if (! $this->isRangeLocked($unitLockedRanges, $timeDef['start_time'], $timeDef['end_time'])) {
                        $open++;
                    }
                }
            }

            $counts[$business->id] = $open;
        }

        return $counts;
    }

    /**
     * Collect live open unit-slot chips per business for a searched date and time window
     * (used on directory cards when 2+ businesses match a time-filtered search).
     *
     * @param  Collection<int, Business>  $businesses
     * @return array<int, array<int, array{
     *     unit_id: int,
     *     unit_name: string,
     *     start_time: string,
     *     end_time: string,
     *     time_label: string,
     *     rate: float,
     *     price_label: string
     * }>>
     */
    public function getOpenSlotChipsByBusinessForDate(
        Collection $businesses,
        string $date,
        ?string $timeFilter = null,
        ?string $endTimeFilter = null,
        ?int $durationHours = null,
        ?string $roomTypeFilter = null,
    ): array {
        if ($businesses->isEmpty()) {
            return [];
        }

        $this->bookingService->releaseExpiredHolds();

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $nowManila = CarbonImmutable::now('Asia/Manila');

        $unitsQuery = BookableUnit::query()
            ->whereIn('business_id', $businesses->pluck('id'))
            ->where('is_active', true)
            ->orderBy('id');

        if ($roomTypeFilter !== null && $roomTypeFilter !== '' && $roomTypeFilter !== 'all') {
            $unitsQuery->where('room_type', $roomTypeFilter);
        }

        $units = $unitsQuery->get(['id', 'business_id', 'name', 'rate', 'slot_duration_minutes']);
        $unitsByBusiness = $units->groupBy('business_id');

        $lockedSlots = BookingSlot::query()
            ->whereIn('bookable_unit_id', $units->pluck('id'))
            ->whereDate('date', $normalizedDate)
            ->whereNotNull('active_lock_key')
            ->get(['bookable_unit_id', 'start_time', 'end_time']);

        $lockedRangesByUnit = [];
        foreach ($lockedSlots as $slot) {
            $lockedRangesByUnit[$slot->bookable_unit_id][] = [
                'start_time' => BookingSlot::normalizeTime((string) $slot->start_time),
                'end_time' => BookingSlot::normalizeTime((string) $slot->end_time),
            ];
        }

        $effectiveTime = ($timeFilter === null || $timeFilter === '' || $timeFilter === 'all')
            ? 'all'
            : (in_array($timeFilter, ['morning', 'afternoon', 'evening'], true)
                ? $timeFilter
                : BookingSlot::normalizeTime($timeFilter));

        $isClockStart = preg_match('/^\d{2}:\d{2}:\d{2}$/', $effectiveTime) === 1;
        $normalizedEnd = ($endTimeFilter !== null && $endTimeFilter !== '')
            ? BookingSlot::normalizeTime($endTimeFilter)
            : null;

        if ($normalizedEnd === null && $isClockStart && $durationHours !== null && $durationHours > 1) {
            [$h, $m] = array_map('intval', explode(':', $effectiveTime));
            $endMinutes = ($h * 60) + $m + ($durationHours * 60);
            if ($endMinutes <= 1440) {
                $normalizedEnd = $endMinutes === 1440
                    ? '00:00:00'
                    : sprintf('%02d:%02d:00', intdiv($endMinutes, 60), $endMinutes % 60);
            }
        }

        $isExplicitRange = $isClockStart && $normalizedEnd !== null && BookingSlot::comparableEndTime($normalizedEnd) > $effectiveTime;
        $requiredMinutes = ($durationHours !== null && $durationHours > 1) ? $durationHours * 60 : null;

        $chipsByBusiness = [];

        foreach ($businesses as $business) {
            $businessUnits = $unitsByBusiness->get($business->id, collect());
            $chips = [];

            foreach ($businessUnits as $unit) {
                $times = $this->generateSlotTimes($business, $unit->slot_duration_minutes);
                $unitLockedRanges = $lockedRangesByUnit[$unit->id] ?? [];
                $unitRate = (float) $unit->rate;

                if ($isExplicitRange) {
                    $rangeSlots = [];
                    $comparableTargetEnd = BookingSlot::comparableEndTime($normalizedEnd);
                    foreach ($times as $timeDef) {
                        if ($timeDef['start_time'] >= $effectiveTime && BookingSlot::comparableEndTime($timeDef['end_time']) <= $comparableTargetEnd) {
                            $rangeSlots[] = $timeDef;
                        }
                    }

                    if ($this->rangeSlotsFullyOpen($rangeSlots, $effectiveTime, $normalizedEnd, $normalizedDate, $nowManila, $unitLockedRanges)) {
                        $totalRate = $unitRate * count($rangeSlots);
                        $chips[] = $this->buildSlotChip($unit, $effectiveTime, $normalizedEnd, $totalRate);
                    }

                    continue;
                }

                foreach ($times as $timeDef) {
                    if ($effectiveTime !== 'all') {
                        if (in_array($effectiveTime, ['morning', 'afternoon', 'evening'], true)) {
                            if ($timeDef['period'] !== $effectiveTime) {
                                continue;
                            }
                        } elseif ($timeDef['start_time'] !== $effectiveTime) {
                            continue;
                        }
                    }

                    if ($requiredMinutes !== null && ! $isClockStart) {
                        $idx = array_search($timeDef, $times, true);
                        if ($idx === false || ! $this->hasConsecutiveOpenMinutes($times, (int) $idx, $requiredMinutes, $normalizedDate, $nowManila, $unitLockedRanges)) {
                            continue;
                        }
                        $endIdx = (int) $idx + max(0, (int) ceil($requiredMinutes / max(15, (int) $unit->slot_duration_minutes)) - 1);
                        $rangeEnd = $times[$endIdx]['end_time'] ?? $timeDef['end_time'];
                        $slotCount = ($endIdx - (int) $idx) + 1;
                        $chips[] = $this->buildSlotChip($unit, $timeDef['start_time'], $rangeEnd, $unitRate * $slotCount);
                        break;
                    }

                    $slotStart = CarbonImmutable::parse($normalizedDate.' '.$timeDef['start_time'], 'Asia/Manila');
                    if ($slotStart->lessThan($nowManila)) {
                        continue;
                    }

                    if (! $this->isRangeLocked($unitLockedRanges, $timeDef['start_time'], $timeDef['end_time'])) {
                        $chips[] = $this->buildSlotChip($unit, $timeDef['start_time'], $timeDef['end_time'], $unitRate);
                        if (! $isClockStart) {
                            break;
                        }
                    }
                }
            }

            $chipsByBusiness[$business->id] = $chips;
        }

        return $chipsByBusiness;
    }

    /**
     * Find the first active unit on a business that can fulfill a requested start clock time
     * (and optional end time or duration), respecting the business's daily customer slot cap.
     *
     * @return array{
     *     matched: bool,
     *     unit_id: ?int,
     *     unit_name: ?string,
     *     slot_keys: array<int, string>,
     *     start_label: ?string,
     *     end_label: ?string,
     *     requested_hours: int,
     *     capped_by_daily_limit: bool,
     *     daily_limit: int
     * }
     */
    public function findFirstAvailableSlotsForRequest(
        Business $business,
        string $date,
        string $startTime,
        ?string $endTime = null,
        ?int $durationHours = null,
        ?int $preferredUnitId = null,
    ): array {
        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $normalizedEnd = ($endTime !== null && $endTime !== '')
            ? BookingSlot::normalizeTime($endTime)
            : null;

        $dailyLimit = max(1, (int) $business->max_daily_hours_per_customer);
        $maxMinutes = $dailyLimit * 60;

        $requestedMinutes = 60;
        if ($normalizedEnd !== null && BookingSlot::comparableEndTime($normalizedEnd) > $normalizedStart) {
            $requestedMinutes = max(30, BookingSlot::durationMinutesBetween($normalizedStart, $normalizedEnd));
        } elseif ($durationHours !== null && $durationHours >= 1) {
            $requestedMinutes = $durationHours * 60;
        }

        $cappedByDailyLimit = $requestedMinutes > $maxMinutes;
        $targetMinutes = min($requestedMinutes, $maxMinutes);

        $matrix = $this->getDailyMatrix($business, $date);
        $units = $matrix['units'];

        if ($preferredUnitId !== null && $preferredUnitId > 0) {
            usort($units, static fn (array $a, array $b): int => ((int) $b['id'] === $preferredUnitId ? 1 : 0) <=> ((int) $a['id'] === $preferredUnitId ? 1 : 0));
        }

        foreach ($units as $unit) {
            $slots = array_values($unit['slots']);
            $startIndex = null;

            foreach ($slots as $idx => $slot) {
                if ($slot['start_time'] === $normalizedStart) {
                    $startIndex = $idx;
                    break;
                }
            }

            if ($startIndex === null) {
                continue;
            }

            $pickedSlots = [];
            $accumulatedMinutes = 0;
            $expectedStart = $normalizedStart;

            for ($i = $startIndex; $i < count($slots); $i++) {
                $slot = $slots[$i];
                if ($slot['start_time'] !== $expectedStart) {
                    break;
                }
                if ($slot['is_past'] || $slot['status'] !== 'available') {
                    break;
                }

                $slotMinutes = max(15, (int) $unit['slot_duration_minutes']);
                $pickedSlots[] = $slot;
                $accumulatedMinutes += $slotMinutes;
                $expectedStart = $slot['end_time'];

                if ($accumulatedMinutes >= $targetMinutes) {
                    break;
                }
            }

            if ($pickedSlots !== [] && $accumulatedMinutes >= $targetMinutes) {
                $first = $pickedSlots[0];
                $last = $pickedSlots[count($pickedSlots) - 1];

                return [
                    'matched' => true,
                    'unit_id' => (int) $unit['id'],
                    'unit_name' => (string) $unit['name'],
                    'slot_keys' => array_map(static fn (array $s): string => (string) $s['key'], $pickedSlots),
                    'start_label' => (string) $first['start_label'],
                    'end_label' => (string) $last['end_label'],
                    'requested_hours' => max(1, (int) ceil($requestedMinutes / 60)),
                    'capped_by_daily_limit' => $cappedByDailyLimit,
                    'daily_limit' => $dailyLimit,
                ];
            }
        }

        return [
            'matched' => false,
            'unit_id' => null,
            'unit_name' => null,
            'slot_keys' => [],
            'start_label' => null,
            'end_label' => null,
            'requested_hours' => max(1, (int) ceil($requestedMinutes / 60)),
            'capped_by_daily_limit' => $cappedByDailyLimit,
            'daily_limit' => $dailyLimit,
        ];
    }

    /**
     * Evaluate availability of all active units for a continuous stay window (Short-Time, Per-Day, or Per-Month)
     * in a single batched query with zero N+1 queries.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableUnitsForStay(
        Business $business,
        CarbonImmutable $startAt,
        CarbonImmutable $endAt,
        PricingModel $mode,
    ): array {
        $this->bookingService->releaseExpiredHolds($business->id);

        $start = $startAt->timezone('Asia/Manila');
        $end = $endAt->timezone('Asia/Manila');

        $units = $business->activeUnits()->with('activeRatePackages')->get();
        if ($units->isEmpty() || ! $end->greaterThan($start)) {
            return [];
        }

        $matchingUnits = $units->filter(static fn (BookableUnit $u): bool => $u->supportsMode($mode))->values();
        if ($matchingUnits->isEmpty()) {
            return [];
        }

        $lockedSlots = BookingSlot::query()
            ->whereIn('bookable_unit_id', $matchingUnits->pluck('id'))
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->whereNotNull('active_lock_key')
            ->get(['bookable_unit_id', 'date', 'start_time', 'end_time']);

        $lockedByUnitDate = [];
        foreach ($lockedSlots as $slot) {
            $d = $slot->date?->toDateString() ?? '';
            if ($d === '') {
                continue;
            }
            $lockedByUnitDate[$slot->bookable_unit_id][$d][] = [
                'start_time' => BookingSlot::normalizeTime((string) $slot->start_time),
                'end_time' => BookingSlot::normalizeTime((string) $slot->end_time),
            ];
        }

        $segments = $this->buildWindowDateRanges($start, $end);
        $results = [];

        foreach ($matchingUnits as $unit) {
            $unitLocks = $lockedByUnitDate[$unit->id] ?? [];

            if ($mode === PricingModel::ShortTime) {
                $packages = [];
                $anyPackageAvailable = false;

                foreach ($unit->activeRatePackages as $pkg) {
                    /** @var UnitRatePackage $pkg */
                    $pkgEnd = $start->addMinutes(max(30, $pkg->duration_minutes));
                    $pkgSegments = $this->buildWindowDateRanges($start, $pkgEnd);
                    $isOpen = $this->areSegmentsFree($pkgSegments, $unitLocks);
                    if ($isOpen) {
                        $anyPackageAvailable = true;
                    }

                    $packages[] = [
                        'id' => $pkg->id,
                        'label' => $pkg->label,
                        'duration_minutes' => $pkg->duration_minutes,
                        'duration_label' => $pkg->durationLabel(),
                        'price' => (float) $pkg->price,
                        'formatted_price' => $pkg->formattedPrice(),
                        'check_out_label' => $pkgEnd->toDateString() === $start->toDateString()
                            ? $pkgEnd->format('h:i A')
                            : $pkgEnd->format('M j · h:i A'),
                        'is_cross_midnight' => $pkgEnd->toDateString() !== $start->toDateString(),
                        'available' => $isOpen,
                    ];
                }

                if ($packages === []) {
                    continue;
                }

                $results[] = [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'description' => $unit->description,
                    'room_type' => $unit->room_type?->value,
                    'room_type_label' => $unit->roomTypeLabel(),
                    'room_type_short_label' => $unit->roomTypeShortLabel(),
                    'room_type_badge' => $unit->roomTypeBadge(),
                    'capacity' => $unit->capacity,
                    'available' => $anyPackageAvailable,
                    'rate' => (float) ($unit->activeRatePackages->min('price') ?? $unit->rate),
                    'packages' => $packages,
                ];

                continue;
            }

            $isAvailable = $this->areSegmentsFree($segments, $unitLocks);
            $unitRate = $mode === PricingModel::PerDay
                ? ($unit->effectiveDailyRate() ?? 0.0)
                : ($unit->effectiveMonthlyRate() ?? 0.0);

            $results[] = [
                'id' => $unit->id,
                'name' => $unit->name,
                'description' => $unit->description,
                'room_type' => $unit->room_type?->value,
                'room_type_label' => $unit->roomTypeLabel(),
                'room_type_short_label' => $unit->roomTypeShortLabel(),
                'room_type_badge' => $unit->roomTypeBadge(),
                'capacity' => $unit->capacity,
                'available' => $isAvailable,
                'rate' => $unitRate,
                'formatted_rate' => $unitRate <= 0 ? 'Free' : '₱'.number_format($unitRate, 0),
                'packages' => [],
            ];
        }

        return $results;
    }

    /**
     * Build the Owner Stays & Occupancy summary for a specific date (arrivals, occupied, departures, overdue, checked out).
     *
     * @return array{
     *     date: string,
     *     arrivals: array<int, array<string, mixed>>,
     *     occupied: array<int, array<string, mixed>>,
     *     departures: array<int, array<string, mixed>>,
     *     checked_out: array<int, array<string, mixed>>,
     *     overdue_count: int,
     *     counts: array{arrivals: int, occupied: int, departures: int, overdue: int, checked_out: int}
     * }
     */
    public function getLodgingAgenda(Business $business, string $date): array
    {
        $this->bookingService->releaseExpiredHolds($business->id);

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $dayStart = CarbonImmutable::parse("{$normalizedDate} 00:00:00", 'Asia/Manila');
        $dayEnd = CarbonImmutable::parse("{$normalizedDate} 23:59:59", 'Asia/Manila');
        $nowManila = CarbonImmutable::now('Asia/Manila');

        $stays = Booking::query()
            ->with(['slots.bookableUnit', 'unitRatePackage', 'checkedOutBy'])
            ->where('business_id', $business->id)
            ->whereIn('booking_mode', [
                PricingModel::ShortTime->value,
                PricingModel::PerDay->value,
                PricingModel::PerMonth->value,
            ])
            ->whereIn('status', [
                BookingStatus::PendingVerification->value,
                BookingStatus::Confirmed->value,
                BookingStatus::CheckedIn->value,
                BookingStatus::CheckedOut->value,
            ])
            ->where(function ($q) use ($dayStart, $dayEnd): void {
                $q->where(function ($w) use ($dayStart, $dayEnd): void {
                    $w->whereNotNull('check_in_at')
                        ->where('check_in_at', '<=', $dayEnd)
                        ->where(function ($c) use ($dayStart): void {
                            $c->whereNull('check_out_at')->orWhere('check_out_at', '>=', $dayStart);
                        });
                })->orWhereBetween('checked_out_at', [$dayStart, $dayEnd]);
            })
            ->orderBy('check_in_at')
            ->get();

        $arrivals = [];
        $occupied = [];
        $departures = [];
        $checkedOut = [];
        $overdueCount = 0;

        foreach ($stays as $stay) {
            $firstSlot = $stay->slots->first();
            $unit = $firstSlot?->bookableUnit;
            $checkIn = $stay->check_in_at ? CarbonImmutable::instance($stay->check_in_at)->timezone('Asia/Manila') : null;
            $checkOut = $stay->check_out_at ? CarbonImmutable::instance($stay->check_out_at)->timezone('Asia/Manila') : null;
            $isOverdue = $stay->isOverdueCheckOut();

            if ($isOverdue) {
                $overdueCount++;
            }

            $row = [
                'id' => $stay->id,
                'booking_code' => $stay->booking_code,
                'customer_name' => $stay->customer_name,
                'phone' => $stay->phone,
                'unit_id' => $unit?->id,
                'unit_name' => $unit?->name ?? 'Room',
                'booking_type' => $stay->booking_type->value,
                'booking_mode' => ($stay->booking_mode ?? PricingModel::PerDay)->value,
                'booking_mode_label' => ($stay->booking_mode ?? PricingModel::PerDay)->shortLabel(),
                'status' => $stay->status->value,
                'status_label' => $stay->status->label(),
                'status_variant' => $stay->status->badgeVariant(),
                'stay_summary' => $stay->staySummaryLabel() ?? '',
                'check_in_label' => $checkIn?->format('M j · h:i A') ?? '—',
                'check_out_label' => $checkOut?->format('M j · h:i A') ?? '—',
                'checked_out_at_label' => $stay->checked_out_at
                    ? CarbonImmutable::instance($stay->checked_out_at)->timezone('Asia/Manila')->format('M j · h:i A')
                    : null,
                'total_amount' => (float) $stay->total_amount,
                'formatted_total' => $stay->formattedTotalAmount(),
                'is_overdue_checkout' => $isOverdue,
                'can_check_in' => $stay->status === BookingStatus::Confirmed,
                'can_check_out' => $stay->canCheckOut(),
                'can_extend' => in_array($stay->booking_mode, [PricingModel::PerDay, PricingModel::PerMonth], true)
                    && in_array($stay->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true),
                'has_payment_proof' => is_string($stay->payment_proof_path) && $stay->payment_proof_path !== '',
                'special_instructions' => $stay->special_instructions,
                'payment_proof_note' => $stay->payment_proof_note,
                'payment_submitted_at' => $stay->payment_submitted_at?->toIso8601String(),
                'verification_badge' => $stay->paymentVerificationBadge(),
                'is_active_now' => $stay->status === BookingStatus::CheckedIn
                    || ($stay->status === BookingStatus::Confirmed && $checkIn !== null && $checkIn->lessThanOrEqualTo($nowManila)),
            ];

            if ($stay->status === BookingStatus::CheckedOut) {
                $checkedOut[] = $row;

                continue;
            }

            if ($checkIn !== null && $checkIn->toDateString() === $normalizedDate) {
                $arrivals[] = $row;
            }

            if ($checkOut !== null && $checkOut->toDateString() === $normalizedDate) {
                $departures[] = $row;
            }

            if ($stay->status === BookingStatus::CheckedIn || ($checkIn !== null && $checkIn->toDateString() <= $normalizedDate && ($checkOut === null || $checkOut->toDateString() >= $normalizedDate))) {
                $occupied[] = $row;
            }
        }

        return [
            'date' => $normalizedDate,
            'arrivals' => $arrivals,
            'occupied' => $occupied,
            'departures' => $departures,
            'checked_out' => $checkedOut,
            'overdue_count' => $overdueCount,
            'counts' => [
                'arrivals' => count($arrivals),
                'occupied' => count($occupied),
                'departures' => count($departures),
                'overdue' => $overdueCount,
                'checked_out' => count($checkedOut),
            ],
        ];
    }

    /**
     * @return array<int, array{date: string, start_time: string, end_time: string}>
     */
    private function buildWindowDateRanges(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        if ($startDate === $endDate) {
            return [[
                'date' => $startDate,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $end->format('H:i:s'),
            ]];
        }

        $ranges = [];
        $cursor = $start->startOfDay();
        $endDay = $end->startOfDay();

        while ($cursor->lessThanOrEqualTo($endDay)) {
            $d = $cursor->toDateString();
            if ($d === $startDate) {
                $s = $start->format('H:i:s');
                $e = '23:59:59';
            } elseif ($d === $endDate) {
                if ($end->format('H:i:s') === '00:00:00') {
                    break;
                }
                $s = '00:00:00';
                $e = $end->format('H:i:s');
            } else {
                $s = '00:00:00';
                $e = '23:59:59';
            }

            if ($s < $e) {
                $ranges[] = ['date' => $d, 'start_time' => $s, 'end_time' => $e];
            }

            $cursor = $cursor->addDay();
        }

        return $ranges;
    }

    /**
     * @param  array<int, array{date: string, start_time: string, end_time: string}>  $segments
     * @param  array<string, array<int, array{start_time: string, end_time: string}>>  $unitLocksByDate
     */
    private function areSegmentsFree(array $segments, array $unitLocksByDate): bool
    {
        foreach ($segments as $seg) {
            $dayLocks = $unitLocksByDate[$seg['date']] ?? [];
            if ($this->isRangeLocked($dayLocks, $seg['start_time'], $seg['end_time'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array{start_time: string, end_time: string}>  $lockedRanges
     */
    private function isRangeLocked(array $lockedRanges, string $startTime, string $endTime): bool
    {
        foreach ($lockedRanges as $range) {
            if (BookingSlot::rangesOverlap($range['start_time'], $range['end_time'], $startTime, $endTime)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rangeSlots
     * @param  array<int, array{start_time: string, end_time: string}>  $lockedRanges
     */
    private function rangeSlotsFullyOpen(
        array $rangeSlots,
        string $expectedStart,
        string $expectedEnd,
        string $normalizedDate,
        CarbonImmutable $nowManila,
        array $lockedRanges,
    ): bool {
        if ($rangeSlots === []) {
            return false;
        }

        if ($rangeSlots[0]['start_time'] !== $expectedStart) {
            return false;
        }

        if ($rangeSlots[count($rangeSlots) - 1]['end_time'] !== $expectedEnd) {
            return false;
        }

        $cursor = $expectedStart;
        foreach ($rangeSlots as $slot) {
            if ($slot['start_time'] !== $cursor) {
                return false;
            }

            $slotStart = CarbonImmutable::parse($normalizedDate.' '.$slot['start_time'], 'Asia/Manila');
            if ($slotStart->lessThan($nowManila)) {
                return false;
            }

            if ($this->isRangeLocked($lockedRanges, $slot['start_time'], $slot['end_time'])) {
                return false;
            }

            $cursor = $slot['end_time'];
        }

        return true;
    }

    /**
     * @param  array<int, array<string, mixed>>  $times
     * @param  array<int, array{start_time: string, end_time: string}>  $lockedRanges
     */
    private function hasConsecutiveOpenMinutes(
        array $times,
        int $startIndex,
        int $requiredMinutes,
        string $normalizedDate,
        CarbonImmutable $nowManila,
        array $lockedRanges,
    ): bool {
        $accumulated = 0;
        $expectedStart = $times[$startIndex]['start_time'];

        for ($i = $startIndex; $i < count($times); $i++) {
            $slot = $times[$i];
            if ($slot['start_time'] !== $expectedStart) {
                return false;
            }

            $slotStart = CarbonImmutable::parse($normalizedDate.' '.$slot['start_time'], 'Asia/Manila');
            if ($slotStart->lessThan($nowManila)) {
                return false;
            }

            if ($this->isRangeLocked($lockedRanges, $slot['start_time'], $slot['end_time'])) {
                return false;
            }

            $accumulated += max(15, BookingSlot::durationMinutesBetween($slot['start_time'], $slot['end_time']));
            $expectedStart = $slot['end_time'];

            if ($accumulated >= $requiredMinutes) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a multi-day occupancy summary in a single eager-loaded query for calendar strips and week views.
     *
     * @return array<int, array{
     *     date: string,
     *     dow: string,
     *     day_label: string,
     *     month: string,
     *     day_num: string,
     *     short_date: string,
     *     total_slots: int,
     *     open_slots: int,
     *     booked_slots: int,
     *     pending_count: int,
     *     walk_in_count: int,
     *     occupancy_pct: int,
     *     availability_state: string,
     *     highlights: array<int, array{unit_name: string, time_label: string, customer_name: string, status: string}>
     * }>
     */
    public function getWeekOccupancySummary(Business $business, string $startDate, int $days = 7): array
    {
        $this->bookingService->releaseExpiredHolds($business->id);

        $days = max(1, min(14, $days));
        $start = CarbonImmutable::parse($startDate, 'Asia/Manila')->startOfDay();
        $end = $start->addDays($days - 1);
        $nowManila = CarbonImmutable::now('Asia/Manila');
        $today = $nowManila->startOfDay();

        $units = $business->activeUnits()->get();
        $slotDefsByUnit = [];
        $totalSlotsPerDay = 0;

        foreach ($units as $unit) {
            $defs = $this->generateSlotTimes($business, $unit->slot_duration_minutes);
            $slotDefsByUnit[$unit->id] = $defs;
            $totalSlotsPerDay += count($defs);
        }

        $bookingsByDate = [];
        if ($units->isNotEmpty()) {
            $slots = BookingSlot::query()
                ->with('booking')
                ->whereIn('bookable_unit_id', $units->pluck('id'))
                ->whereDate('date', '>=', $start->toDateString())
                ->whereDate('date', '<=', $end->toDateString())
                ->whereHas('booking', fn ($q) => $q->whereIn('status', [
                    BookingStatus::PendingVerification->value,
                    BookingStatus::Confirmed->value,
                    BookingStatus::CheckedIn->value,
                ]))
                ->get();

            foreach ($slots as $slot) {
                $booking = $slot->booking;
                if ($booking === null) {
                    continue;
                }
                $dateKey = $slot->date instanceof \DateTimeInterface
                    ? $slot->date->format('Y-m-d')
                    : (string) $slot->date;
                $bookingsByDate[$dateKey][$slot->bookable_unit_id][] = [
                    'start_time' => BookingSlot::normalizeTime((string) $slot->start_time),
                    'end_time' => BookingSlot::normalizeTime((string) $slot->end_time),
                    'booking' => $booking,
                ];
            }
        }

        $summary = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->addDays($i);
            $dateKey = $day->toDateString();
            $isToday = $day->isSameDay($today);
            $isTomorrow = $day->isSameDay($today->addDay());
            $dayRangesByUnit = $bookingsByDate[$dateKey] ?? [];

            $openSlots = 0;
            $bookedSlots = 0;
            $pendingCount = 0;
            $walkInCount = 0;
            $pendingBookingIds = [];
            $highlightMap = [];

            foreach ($units as $unit) {
                $ranges = $dayRangesByUnit[$unit->id] ?? [];
                foreach ($slotDefsByUnit[$unit->id] as $timeDef) {
                    $matched = null;
                    foreach ($ranges as $range) {
                        if (BookingSlot::rangesOverlap($range['start_time'], $range['end_time'], $timeDef['start_time'], $timeDef['end_time'])) {
                            $matched = $range['booking'];
                            break;
                        }
                    }

                    $slotStart = CarbonImmutable::parse($dateKey.' '.$timeDef['start_time'], 'Asia/Manila');
                    $isPast = $isToday && $slotStart->lessThan($nowManila);

                    if ($matched === null) {
                        if (! $isPast) {
                            $openSlots++;
                        }

                        continue;
                    }

                    $bookedSlots++;
                    if ($matched->booking_type === BookingType::WalkIn) {
                        $walkInCount++;
                    } elseif ($matched->status === BookingStatus::PendingVerification) {
                        if (! isset($pendingBookingIds[$matched->id])) {
                            $pendingBookingIds[$matched->id] = true;
                            $pendingCount++;
                        }
                    }

                    $highlightKey = $unit->id.'|'.$matched->id;
                    if (! isset($highlightMap[$highlightKey])) {
                        $highlightMap[$highlightKey] = [
                            'unit_name' => $unit->name,
                            'start_time' => $timeDef['start_time'],
                            'start_short' => CarbonImmutable::parse($timeDef['start_time'])->format('g:i A'),
                            'end_short' => CarbonImmutable::parse($timeDef['end_time'])->format('g:i A'),
                            'customer_name' => $matched->customer_name,
                            'status' => match (true) {
                                $matched->booking_type === BookingType::GroupSession => 'group_session',
                                $matched->booking_type === BookingType::WalkIn => 'walk_in_blocked',
                                $matched->status === BookingStatus::PendingVerification => 'pending_verification',
                                $matched->status === BookingStatus::CheckedIn => 'checked_in',
                                default => 'booked',
                            },
                            'priority' => $matched->booking_type === BookingType::WalkIn ? 2 : 1,
                        ];
                    } else {
                        $highlightMap[$highlightKey]['end_short'] = CarbonImmutable::parse($timeDef['end_time'])->format('g:i A');
                    }
                }
            }

            $highlights = array_values($highlightMap);
            usort(
                $highlights,
                static fn (array $a, array $b): int => ($a['priority'] <=> $b['priority'])
                    ?: strcmp($a['start_time'], $b['start_time']),
            );
            $highlights = array_map(
                static fn (array $item): array => [
                    'unit_name' => $item['unit_name'],
                    'time_label' => "{$item['start_short']}–{$item['end_short']}",
                    'customer_name' => $item['customer_name'],
                    'status' => $item['status'],
                ],
                array_slice($highlights, 0, 2),
            );

            $occupancyPct = $totalSlotsPerDay > 0
                ? min(100, (int) round(($bookedSlots / $totalSlotsPerDay) * 100))
                : 0;

            $availabilityState = match (true) {
                $openSlots <= 0 => 'full',
                $occupancyPct >= 75 => 'limited',
                $occupancyPct >= 40 => 'filling',
                default => 'open',
            };

            $summary[] = [
                'date' => $dateKey,
                'dow' => $day->format('D'),
                'day_label' => $isToday ? 'Today' : ($isTomorrow ? 'Tmrw' : $day->format('D')),
                'month' => $day->format('M'),
                'day_num' => $day->format('d'),
                'short_date' => $day->format('M j'),
                'total_slots' => $totalSlotsPerDay,
                'open_slots' => $openSlots,
                'booked_slots' => $bookedSlots,
                'pending_count' => $pendingCount,
                'walk_in_count' => $walkInCount,
                'occupancy_pct' => $occupancyPct,
                'availability_state' => $availabilityState,
                'highlights' => $highlights,
            ];
        }

        return $summary;
    }

    /**
     * Transform a daily matrix into vertical resource timeline columns with merged consecutive booking spans
     * and an optional current-time indicator.
     *
     * @param  array<string, mixed>  $matrix
     * @param  array<int, array<string, mixed>>|null  $unitsSubset
     * @return array{
     *     times: array<int, array<string, mixed>>,
     *     units: array<int, array<string, mixed>>,
     *     current_time_indicator: array{show: bool, label: string, row_offset: float}
     * }
     */
    public function buildMergedTimelineColumns(
        array $matrix,
        string $periodFilter = 'all',
        bool $hidePassedSlots = false,
        ?array $unitsSubset = null,
    ): array {
        $units = $unitsSubset ?? ($matrix['units'] ?? []);
        $times = $matrix['times'] ?? [];

        if ($periodFilter !== 'all') {
            $times = array_values(array_filter(
                $times,
                static fn (array $t): bool => ($t['period'] ?? 'all') === $periodFilter,
            ));
        }

        if ($hidePassedSlots && $units !== []) {
            $times = array_values(array_filter(
                $times,
                static function (array $t) use ($units): bool {
                    foreach ($units as $unit) {
                        $slot = $unit['slots'][$t['start_time']] ?? null;
                        if ($slot !== null && (! ($slot['is_past'] ?? false) || ($slot['active_booking'] ?? null) !== null)) {
                            return true;
                        }
                    }

                    return false;
                },
            ));
        }

        $timelineUnits = [];
        $timeCount = count($times);

        foreach ($units as $unit) {
            $segments = [];
            $i = 0;

            while ($i < $timeCount) {
                $timeDef = $times[$i];
                $slot = $unit['slots'][$timeDef['start_time']] ?? null;

                if ($slot === null) {
                    $segments[] = [
                        'type' => 'empty',
                        'start_index' => $i,
                        'span' => 1,
                        'start_label' => $timeDef['start_label'],
                        'end_label' => $timeDef['end_label'],
                        'slot' => null,
                        'slots_count' => 1,
                        'slot_keys' => [],
                    ];
                    $i++;

                    continue;
                }

                $booking = $slot['active_booking'] ?? null;
                $bookingId = is_array($booking) ? ($booking['id'] ?? null) : null;

                if ($bookingId !== null) {
                    $span = 1;
                    $endLabel = $slot['end_label'];
                    $slotKeys = [$slot['key']];

                    while (($i + $span) < $timeCount) {
                        $nextTime = $times[$i + $span];
                        $nextSlot = $unit['slots'][$nextTime['start_time']] ?? null;
                        $nextBookingId = is_array($nextSlot['active_booking'] ?? null)
                            ? ($nextSlot['active_booking']['id'] ?? null)
                            : null;

                        if ($nextBookingId !== $bookingId) {
                            break;
                        }

                        $endLabel = $nextSlot['end_label'];
                        $slotKeys[] = $nextSlot['key'];
                        $span++;
                    }

                    $segments[] = [
                        'type' => 'booking',
                        'start_index' => $i,
                        'span' => $span,
                        'start_label' => $slot['start_label'],
                        'end_label' => $endLabel,
                        'slot' => $slot,
                        'slots_count' => $span,
                        'slot_keys' => $slotKeys,
                    ];

                    $i += $span;
                } else {
                    $segments[] = [
                        'type' => 'open',
                        'start_index' => $i,
                        'span' => 1,
                        'start_label' => $slot['start_label'],
                        'end_label' => $slot['end_label'],
                        'slot' => $slot,
                        'slots_count' => 1,
                        'slot_keys' => [$slot['key']],
                    ];

                    $i++;
                }
            }

            $timelineUnits[] = [
                'unit' => $unit,
                'segments' => $segments,
            ];
        }

        $indicator = ['show' => false, 'label' => '', 'row_offset' => 0.0];
        $nowManila = CarbonImmutable::now('Asia/Manila');
        $matrixDate = (string) ($matrix['date'] ?? '');

        if ($matrixDate === $nowManila->toDateString() && $timeCount > 0) {
            foreach ($times as $idx => $t) {
                $slotStart = CarbonImmutable::parse($matrixDate.' '.$t['start_time'], 'Asia/Manila');
                $slotEnd = $t['end_time'] === '00:00:00'
                    ? $slotStart->addDay()->startOfDay()
                    : CarbonImmutable::parse($matrixDate.' '.$t['end_time'], 'Asia/Manila');

                if ($nowManila->greaterThanOrEqualTo($slotStart) && $nowManila->lessThan($slotEnd)) {
                    $durationMinutes = max(1, (int) $slotStart->diffInMinutes($slotEnd));
                    $elapsedMinutes = max(0, (int) $slotStart->diffInMinutes($nowManila));
                    $indicator = [
                        'show' => true,
                        'label' => $nowManila->format('g:i A'),
                        'row_offset' => $idx + ($elapsedMinutes / $durationMinutes),
                    ];
                    break;
                }
            }
        }

        return [
            'times' => $times,
            'units' => $timelineUnits,
            'current_time_indicator' => $indicator,
        ];
    }

    /**
     * @return array{
     *     unit_id: int,
     *     unit_name: string,
     *     start_time: string,
     *     end_time: string,
     *     time_label: string,
     *     rate: float,
     *     price_label: string
     * }
     */
    private function buildSlotChip(BookableUnit $unit, string $startTime, string $endTime, float $rate): array
    {
        return [
            'unit_id' => (int) $unit->id,
            'unit_name' => (string) $unit->name,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'time_label' => $this->formatCompactTimeRange($startTime, $endTime),
            'rate' => $rate,
            'price_label' => $rate <= 0.0 ? 'Free' : '₱'.number_format($rate, 0),
        ];
    }

    private function formatCompactTimeRange(string $startTime, string $endTime): string
    {
        $start = CarbonImmutable::createFromFormat('H:i:s', BookingSlot::normalizeTime($startTime), 'Asia/Manila');
        $normalizedEnd = BookingSlot::normalizeTime($endTime);
        $end = $normalizedEnd === '00:00:00'
            ? CarbonImmutable::createFromTime(0, 0, 0, 'Asia/Manila')
            : CarbonImmutable::createFromFormat('H:i:s', $normalizedEnd, 'Asia/Manila');

        $startTimePart = $start->minute === 0 ? $start->format('g') : $start->format('g:i');
        $endTimePart = $end->minute === 0 ? $end->format('g') : $end->format('g:i');

        if ($start->format('A') === $end->format('A')) {
            return "{$startTimePart}–{$endTimePart} {$end->format('A')}";
        }

        return "{$startTimePart} {$start->format('A')}–{$endTimePart} {$end->format('A')}";
    }
}
