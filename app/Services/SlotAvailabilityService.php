<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\BookableUnit;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\GroupSession;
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
        $open = CarbonImmutable::parse($business->operating_open_time);
        $close = CarbonImmutable::parse($business->operating_close_time);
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
    public function getDailyMatrix(Business $business, string $date, bool $includeCustomerDetails = true): array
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

        $defaultDuration = (int) ($units->first()?->slot_duration_minutes ?? 60);
        $times = $this->generateSlotTimes($business, $defaultDuration);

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
                $waitlistByCoord[$coord][] = $includeCustomerDetails
                    ? [
                        'booking_id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'customer_name' => $booking->customer_name,
                        'phone' => $booking->phone,
                        'queue_position' => $booking->queue_position ?? 9999,
                    ]
                    : [
                        'queue_position' => $booking->queue_position ?? 9999,
                    ];
            }
        }

        foreach ($waitlistByCoord as &$entries) {
            usort(
                $entries,
                static fn (array $a, array $b): int => ($a['queue_position'] <=> $b['queue_position'])
                    ?: (($a['booking_id'] ?? 0) <=> ($b['booking_id'] ?? 0))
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
                        if ($range['start_time'] < $timeDef['end_time'] && $range['end_time'] > $timeDef['start_time']) {
                            $activeBooking = $range['booking'];
                            break;
                        }
                    }
                }

                $waitlist = $waitlistByCoord[$coord] ?? [];

                $slotStart = CarbonImmutable::parse($normalizedDate.' '.$timeDef['start_time'], 'Asia/Manila');
                $isPast = $slotStart->lessThan($nowManila);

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
                    'formatted_rate' => $unit->formattedRate(),
                    'date' => $normalizedDate,
                    'start_time' => $timeDef['start_time'],
                    'end_time' => $timeDef['end_time'],
                    'start_label' => $timeDef['start_label'],
                    'end_label' => $timeDef['end_label'],
                    'hour' => $timeDef['hour'],
                    'period' => $timeDef['period'],
                    'status' => $status,
                    'is_past' => $isPast,
                    'waitlist_count' => count($waitlist),
                    'waitlist' => $waitlist,
                    'active_booking' => $activeBooking ? ($includeCustomerDetails ? [
                        'id' => $activeBooking->id,
                        'booking_code' => $activeBooking->booking_code,
                        'customer_name' => $activeBooking->customer_name,
                        'phone' => $activeBooking->phone,
                        'status' => $activeBooking->status->value,
                        'booking_type' => $activeBooking->booking_type->value,
                        'payment_method' => $activeBooking->payment_method->value,
                        'total_amount' => (float) $activeBooking->total_amount,
                        'payment_reference_number' => $activeBooking->payment_reference_number,
                        'has_payment_proof' => is_string($activeBooking->payment_proof_path) && $activeBooking->payment_proof_path !== '',
                        'payment_submitted_at' => $activeBooking->payment_submitted_at?->toIso8601String(),
                        'hold_expires_at' => $activeBooking->hold_expires_at?->toIso8601String(),
                        'reschedule_count' => (int) $activeBooking->reschedule_count,
                        'refund_status' => $activeBooking->refund_status?->value,
                        'external_bridge_url' => $activeBooking->external_bridge_url,
                        'group_session_id' => $linkedSession?->id,
                        'group_session_slug' => $linkedSession?->slug,
                    ] : [
                        'status' => $activeBooking->status->value,
                        'booking_type' => $activeBooking->booking_type->value,
                        'group_session_title' => $linkedSession?->title,
                        'group_session_slug' => $linkedSession?->slug,
                    ]) : null,
                ];
            }

            $halfHourSlots = [];
            if ($unit->supportsHalfHour()) {
                $halfTimes = $this->generateSlotTimes($business, 30);
                foreach ($halfTimes as $hDef) {
                    $hBooking = null;
                    if (isset($activeRangesByUnit[$unit->id])) {
                        foreach ($activeRangesByUnit[$unit->id] as $range) {
                            if ($range['start_time'] < $hDef['end_time'] && $range['end_time'] > $hDef['start_time']) {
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
                'rate' => (float) $unit->rate,
                'formatted_rate' => $unit->formattedRate(),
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
     * Batch-count remaining open slots per business for a target date and optional period/hour filter without N+1 queries.
     *
     * @param  Collection<int, Business>  $businesses
     * @return array<int, int>
     */
    public function countOpenSlotsByBusinessForDate(Collection $businesses, string $date, ?string $timeFilter = null): array
    {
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
            ->get(['bookable_unit_id', 'start_time']);

        $lockedLookup = [];
        foreach ($lockedSlots as $slot) {
            $lockedLookup[$slot->bookable_unit_id.'|'.BookingSlot::normalizeTime((string) $slot->start_time)] = true;
        }

        $counts = [];

        foreach ($businesses as $business) {
            $businessUnits = $unitsByBusiness->get($business->id, collect());
            $open = 0;

            foreach ($businessUnits as $unit) {
                $times = $this->generateSlotTimes($business, $unit->slot_duration_minutes);

                foreach ($times as $timeDef) {
                    if ($timeFilter !== null && $timeFilter !== 'all') {
                        if (in_array($timeFilter, ['morning', 'afternoon', 'evening'], true)) {
                            if ($timeDef['period'] !== $timeFilter) {
                                continue;
                            }
                        } elseif ($timeDef['start_time'] !== BookingSlot::normalizeTime($timeFilter)) {
                            continue;
                        }
                    }

                    $slotStart = CarbonImmutable::parse($normalizedDate.' '.$timeDef['start_time'], 'Asia/Manila');
                    if ($slotStart->lessThan($nowManila)) {
                        continue;
                    }

                    $key = $unit->id.'|'.$timeDef['start_time'];
                    if (! isset($lockedLookup[$key])) {
                        $open++;
                    }
                }
            }

            $counts[$business->id] = $open;
        }

        return $counts;
    }
}
