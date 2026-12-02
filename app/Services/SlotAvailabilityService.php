<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class SlotAvailabilityService
{
    /**
     * Generate 1-hour time slot definitions between a venue's operating open and close times.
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
    public function generateHourlyTimes(Venue $venue): array
    {
        $open = CarbonImmutable::parse($venue->operating_open_time);
        $close = CarbonImmutable::parse($venue->operating_close_time);

        if ($close->lessThanOrEqualTo($open)) {
            return [];
        }

        $times = [];
        $cursor = $open;

        while ($cursor->addHour()->lessThanOrEqualTo($close)) {
            $next = $cursor->addHour();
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
     * Build the full daily slot availability matrix for a venue's active courts.
     *
     * @return array{
     *     date: string,
     *     times: array<int, array<string, mixed>>,
     *     courts: array<int, array<string, mixed>>
     * }
     */
    public function getDailyMatrix(Venue $venue, string $date): array
    {
        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $nowManila = CarbonImmutable::now('Asia/Manila');
        $times = $this->generateHourlyTimes($venue);

        $courts = $venue->activeCourts()->get();

        if ($courts->isEmpty()) {
            return [
                'date' => $normalizedDate,
                'times' => $times,
                'courts' => [],
            ];
        }

        $bookingSlots = BookingSlot::query()
            ->with('booking')
            ->whereIn('court_id', $courts->pluck('id'))
            ->whereDate('date', $normalizedDate)
            ->whereHas('booking', fn ($q) => $q->whereIn('status', [
                BookingStatus::Confirmed->value,
                BookingStatus::CheckedIn->value,
                BookingStatus::Waitlisted->value,
            ]))
            ->get();

        $activeByCoord = [];
        $waitlistByCoord = [];

        foreach ($bookingSlots as $slot) {
            $booking = $slot->booking;
            if ($booking === null) {
                continue;
            }

            $coord = $slot->court_id.'|'.BookingSlot::normalizeTime((string) $slot->start_time);

            if ($booking->status->holdsSlotLock()) {
                $activeByCoord[$coord] = $booking;
            } elseif ($booking->status === BookingStatus::Waitlisted) {
                $waitlistByCoord[$coord][] = [
                    'booking_id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'user_name' => $booking->user_name,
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

        $courtMatrices = [];

        foreach ($courts as $court) {
            $courtSlots = [];
            $openCount = 0;

            foreach ($times as $timeDef) {
                $coord = $court->id.'|'.$timeDef['start_time'];
                $activeBooking = $activeByCoord[$coord] ?? null;
                $waitlist = $waitlistByCoord[$coord] ?? [];

                $slotStart = CarbonImmutable::parse($normalizedDate.' '.$timeDef['start_time'], 'Asia/Manila');
                $isPast = $slotStart->lessThan($nowManila);

                if ($activeBooking === null) {
                    $status = 'available';
                    if (! $isPast) {
                        $openCount++;
                    }
                } elseif ($activeBooking->booking_type === BookingType::WalkIn) {
                    $status = 'walk_in_blocked';
                } else {
                    $status = 'booked';
                }

                $courtSlots[$timeDef['start_time']] = [
                    'key' => $court->id.'|'.$normalizedDate.'|'.$timeDef['start_time'],
                    'court_id' => $court->id,
                    'court_name' => $court->name,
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
                    'active_booking' => $activeBooking ? [
                        'id' => $activeBooking->id,
                        'booking_code' => $activeBooking->booking_code,
                        'user_name' => $activeBooking->user_name,
                        'phone' => $activeBooking->phone,
                        'status' => $activeBooking->status->value,
                        'booking_type' => $activeBooking->booking_type->value,
                        'tournament_standings_url' => $activeBooking->tournament_standings_url,
                    ] : null,
                ];
            }

            $courtMatrices[] = [
                'id' => $court->id,
                'name' => $court->name,
                'environment' => $court->environment->value,
                'environment_label' => $court->environment->label(),
                'surface' => $court->surface,
                'open_count' => $openCount,
                'total_count' => count($times),
                'slots' => $courtSlots,
            ];
        }

        return [
            'date' => $normalizedDate,
            'times' => $times,
            'courts' => $courtMatrices,
        ];
    }

    /**
     * Batch-count remaining open slots per venue for a target date without N+1 queries.
     *
     * @param  Collection<int, Venue>  $venues
     * @return array<int, int>
     */
    public function countOpenSlotsByVenueForDate(Collection $venues, string $date): array
    {
        if ($venues->isEmpty()) {
            return [];
        }

        $normalizedDate = CarbonImmutable::parse($date, 'Asia/Manila')->toDateString();
        $nowManila = CarbonImmutable::now('Asia/Manila');

        $courts = Court::query()
            ->whereIn('venue_id', $venues->pluck('id'))
            ->where('is_active', true)
            ->get(['id', 'venue_id']);

        $courtsByVenue = $courts->groupBy('venue_id');

        $lockedSlots = BookingSlot::query()
            ->whereIn('court_id', $courts->pluck('id'))
            ->whereDate('date', $normalizedDate)
            ->whereNotNull('active_lock_key')
            ->get(['court_id', 'start_time']);

        $lockedLookup = [];
        foreach ($lockedSlots as $slot) {
            $lockedLookup[$slot->court_id.'|'.BookingSlot::normalizeTime((string) $slot->start_time)] = true;
        }

        $counts = [];

        foreach ($venues as $venue) {
            $venueCourts = $courtsByVenue->get($venue->id, collect());
            $times = $this->generateHourlyTimes($venue);
            $open = 0;

            foreach ($times as $timeDef) {
                $slotStart = CarbonImmutable::parse($normalizedDate.' '.$timeDef['start_time'], 'Asia/Manila');
                if ($slotStart->lessThan($nowManila)) {
                    continue;
                }

                foreach ($venueCourts as $court) {
                    $key = $court->id.'|'.$timeDef['start_time'];
                    if (! isset($lockedLookup[$key])) {
                        $open++;
                    }
                }
            }

            $counts[$venue->id] = $open;
        }

        return $counts;
    }
}
