<?php

namespace App\Livewire\Public;

use App\Enums\VenueStatus;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Venue;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class VenueSlotBooking extends Component
{
    public Venue $venue;

    #[Url(except: '')]
    public string $date = '';

    public string $courtFilter = 'all';

    public string $periodFilter = 'all';

    /** @var array<int, string> */
    public array $selectedSlots = [];

    public string $guestName = '';

    public string $guestPhone = '';

    public bool $showMobileBookingSheet = false;

    public ?string $bookingError = null;

    /** @var array{court_id: int, court_name: string, start_time: string, time_label: string}|null */
    public ?array $collisionSlot = null;

    // Waitlist Bottom Sheet State
    public bool $showWaitlistSheet = false;

    public ?int $waitlistCourtId = null;

    public string $waitlistCourtName = '';

    public string $waitlistStartTime = '';

    public string $waitlistTimeLabel = '';

    public int $waitlistNextRank = 1;

    public string $waitlistName = '';

    public string $waitlistPhone = '';

    public ?string $waitlistError = null;

    public function mount(Venue $venue): void
    {
        if ($venue->status !== VenueStatus::Active) {
            abort(404);
        }

        $this->venue = $venue->load('activeCourts');
        $this->date = $this->resolveValidDate($this->date);
    }

    public function selectDate(string $date): void
    {
        $resolved = $this->resolveValidDate($date);
        if ($resolved !== $this->date) {
            $this->date = $resolved;
            $this->selectedSlots = [];
            $this->bookingError = null;
            $this->collisionSlot = null;
            $this->closeWaitlistSheet();
        }
    }

    public function previousDate(): void
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $current = CarbonImmutable::parse($this->resolveValidDate($this->date), 'Asia/Manila')->startOfDay();

        if ($current->greaterThan($today)) {
            $this->selectDate($current->subDay()->toDateString());
        }
    }

    public function nextDate(): void
    {
        $maxDate = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDays(14);
        $current = CarbonImmutable::parse($this->resolveValidDate($this->date), 'Asia/Manila')->startOfDay();

        if ($current->lessThan($maxDate)) {
            $this->selectDate($current->addDay()->toDateString());
        }
    }

    public function setCourtFilter(string $filter): void
    {
        $this->courtFilter = $filter;
    }

    public function setPeriodFilter(string $period): void
    {
        if (in_array($period, ['all', 'morning', 'afternoon', 'evening'], true)) {
            $this->periodFilter = $period;
        }
    }

    public function toggleSlot(int $courtId, string $startTime, SlotAvailabilityService $availabilityService): void
    {
        $this->bookingError = null;
        $this->collisionSlot = null;

        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $slotKey = "{$courtId}|{$this->date}|{$normalizedStart}";

        if (in_array($slotKey, $this->selectedSlots, true)) {
            $this->selectedSlots = array_values(array_diff($this->selectedSlots, [$slotKey]));

            return;
        }

        // Verify slot is currently available and not in the past
        $matrix = $availabilityService->getDailyMatrix($this->venue, $this->date);
        $slotData = $this->findSlotInMatrix($matrix, $courtId, $normalizedStart);

        if ($slotData === null || $slotData['is_past'] || $slotData['status'] !== 'available') {
            $this->bookingError = 'That slot is no longer available for instant booking.';

            return;
        }

        if (count($this->selectedSlots) >= $this->venue->max_daily_hours_per_player) {
            $this->bookingError = "Daily limit reached: you can select up to {$this->venue->max_daily_hours_per_player} hours per day at {$this->venue->name}.";
            $this->dispatch('rally-toast', message: "Max {$this->venue->max_daily_hours_per_player} hrs/day at this venue.");

            return;
        }

        $this->selectedSlots[] = $slotKey;
    }

    public function removeSelectedSlot(string $slotKey): void
    {
        $this->selectedSlots = array_values(array_diff($this->selectedSlots, [$slotKey]));
        $this->bookingError = null;
    }

    public function openMobileBookingSheet(): void
    {
        $this->showMobileBookingSheet = true;
    }

    public function closeMobileBookingSheet(): void
    {
        $this->showMobileBookingSheet = false;
    }

    public function confirmBooking(
        SlotBookingService $bookingService,
        SlotAvailabilityService $availabilityService,
    ): mixed {
        $this->bookingError = null;
        $this->collisionSlot = null;

        if ($this->selectedSlots === []) {
            $this->bookingError = 'Select at least one available time slot first.';

            return null;
        }

        $this->validate([
            'guestName' => ['required', 'string', 'min:2', 'max:100'],
            'guestPhone' => ['required', 'string', 'max:32', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! PhoneNormalizer::isValid((string) $value)) {
                    $fail('Enter a valid mobile number (e.g. 0917 555 0194).');
                }
            }],
        ], [
            'guestName.required' => 'Enter your player name to confirm.',
            'guestPhone.required' => 'Enter your mobile number so the caretaker can verify your pass.',
        ]);

        $requestedSlots = [];
        foreach ($this->selectedSlots as $slotKey) {
            [$courtId, $slotDate, $startTime] = explode('|', $slotKey);
            $requestedSlots[] = [
                'court_id' => (int) $courtId,
                'date' => $slotDate,
                'start_time' => $startTime,
            ];
        }

        try {
            $booking = $bookingService->bookAvailableSlots(
                venue: $this->venue,
                userName: $this->guestName,
                phone: $this->guestPhone,
                requestedSlots: $requestedSlots,
            );

            session()->put('rally.last_booking_code', $booking->booking_code);

            return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
        } catch (DailyBookingLimitExceededException|InvalidSlotRequestException $e) {
            $this->bookingError = $e->getMessage();
        } catch (SlotAlreadyTakenException $e) {
            $this->bookingError = $e->getMessage();

            // Remove any taken slot from selection and offer immediate Waitlist Queue fallback
            $matrix = $availabilityService->getDailyMatrix($this->venue, $this->date);
            $this->selectedSlots = array_values(array_filter(
                $this->selectedSlots,
                function (string $key) use ($matrix): bool {
                    [$cId, , $sTime] = explode('|', $key);
                    $slot = $this->findSlotInMatrix($matrix, (int) $cId, $sTime);

                    return $slot !== null && $slot['status'] === 'available' && ! $slot['is_past'];
                },
            ));

            if ($e->courtId !== null && $e->startTime !== null) {
                $slot = $this->findSlotInMatrix($matrix, $e->courtId, $e->startTime);
                if ($slot !== null && $slot['status'] === 'booked') {
                    $this->collisionSlot = [
                        'court_id' => $slot['court_id'],
                        'court_name' => $slot['court_name'],
                        'start_time' => $slot['start_time'],
                        'time_label' => "{$slot['start_label']} – {$slot['end_label']}",
                    ];
                }
            }
        }

        return null;
    }

    public function openWaitlistSheet(int $courtId, string $startTime, SlotAvailabilityService $availabilityService): void
    {
        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $matrix = $availabilityService->getDailyMatrix($this->venue, $this->date);
        $slot = $this->findSlotInMatrix($matrix, $courtId, $normalizedStart);

        if ($slot === null || $slot['is_past'] || $slot['status'] !== 'booked') {
            $this->dispatch('rally-toast', message: 'This slot is no longer accepting waitlist entries.');

            return;
        }

        $this->waitlistCourtId = $courtId;
        $this->waitlistCourtName = $slot['court_name'];
        $this->waitlistStartTime = $slot['start_time'];
        $this->waitlistTimeLabel = "{$slot['start_label']} – {$slot['end_label']}";
        $this->waitlistNextRank = $slot['waitlist_count'] + 1;
        $this->waitlistName = $this->waitlistName !== '' ? $this->waitlistName : $this->guestName;
        $this->waitlistPhone = $this->waitlistPhone !== '' ? $this->waitlistPhone : $this->guestPhone;
        $this->waitlistError = null;
        $this->showMobileBookingSheet = false;
        $this->showWaitlistSheet = true;
    }

    public function closeWaitlistSheet(): void
    {
        $this->showWaitlistSheet = false;
        $this->waitlistError = null;
    }

    public function submitWaitlist(SlotBookingService $bookingService): mixed
    {
        $this->waitlistError = null;

        if ($this->waitlistCourtId === null || $this->waitlistStartTime === '') {
            $this->waitlistError = 'Select a booked time slot to join its waitlist.';

            return null;
        }

        $this->validate([
            'waitlistName' => ['required', 'string', 'min:2', 'max:100'],
            'waitlistPhone' => ['required', 'string', 'max:32', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! PhoneNormalizer::isValid((string) $value)) {
                    $fail('Enter a valid mobile number (e.g. 0918 230 4411).');
                }
            }],
        ], [
            'waitlistName.required' => 'Enter your player name to join the waitlist.',
            'waitlistPhone.required' => 'Enter your mobile number so the Court Owner can contact you when promoted.',
        ]);

        $court = Court::query()
            ->where('venue_id', $this->venue->id)
            ->findOrFail($this->waitlistCourtId);

        try {
            $booking = $bookingService->joinSlotWaitlist(
                court: $court,
                date: $this->date,
                startTime: $this->waitlistStartTime,
                userName: $this->waitlistName,
                phone: $this->waitlistPhone,
            );

            session()->put('rally.last_booking_code', $booking->booking_code);

            return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
        } catch (DailyBookingLimitExceededException|AlreadyWaitlistedException|SlotNotBookedException|InvalidSlotRequestException $e) {
            $this->waitlistError = $e->getMessage();
        }

        return null;
    }

    public function render(SlotAvailabilityService $availabilityService): View
    {
        $this->date = $this->resolveValidDate($this->date);
        $matrix = $availabilityService->getDailyMatrix($this->venue, $this->date);

        // Automatically prune any selected slot that became taken/past during wire:poll.8s
        $this->selectedSlots = array_values(array_filter(
            $this->selectedSlots,
            function (string $key) use ($matrix): bool {
                [$cId, $sDate, $sTime] = explode('|', $key);
                if ($sDate !== $this->date) {
                    return false;
                }
                $slot = $this->findSlotInMatrix($matrix, (int) $cId, $sTime);

                return $slot !== null && $slot['status'] === 'available' && ! $slot['is_past'];
            },
        ));

        $visibleCourts = collect($matrix['courts'])
            ->when($this->courtFilter !== 'all', fn ($c) => $c->where('id', (int) $this->courtFilter))
            ->values()
            ->all();

        $visibleTimes = collect($matrix['times'])
            ->when($this->periodFilter !== 'all', fn ($t) => $t->where('period', $this->periodFilter))
            ->values()
            ->all();

        // Build grouped multi-slot summary (Onda pattern: "Court 1: 5:00 PM · 6:00 PM")
        $selectedDetails = [];
        $groupedSummary = [];
        foreach ($this->selectedSlots as $key) {
            [$cId, , $sTime] = explode('|', $key);
            $slot = $this->findSlotInMatrix($matrix, (int) $cId, $sTime);
            if ($slot !== null) {
                $selectedDetails[] = [
                    'key' => $key,
                    'court_name' => $slot['court_name'],
                    'time_range' => "{$slot['start_label']} – {$slot['end_label']}",
                    'start_label' => $slot['start_label'],
                ];
                $groupedSummary[$slot['court_name']][] = $slot['start_label'];
            }
        }

        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $activeCarbon = CarbonImmutable::parse($this->date, 'Asia/Manila')->startOfDay();
        $dateStrip = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $today->addDays($i);
            $dateStrip[] = [
                'value' => $day->toDateString(),
                'day' => $i === 0 ? 'Today' : ($i === 1 ? 'Tmrw' : $day->format('D')),
                'num' => $day->format('d'),
                'month' => $day->format('M'),
            ];
        }

        $rulesLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->venue->rules) ?: []),
        ));

        return view('livewire.public.venue-slot-booking', [
            'matrix' => $matrix,
            'visibleCourts' => $visibleCourts,
            'visibleTimes' => $visibleTimes,
            'selectedDetails' => $selectedDetails,
            'groupedSummary' => $groupedSummary,
            'dateStrip' => $dateStrip,
            'activeDateLabel' => $activeCarbon->format('D, M j, Y'),
            'canGoPrevious' => $activeCarbon->greaterThan($today),
            'canGoNext' => $activeCarbon->lessThan($today->addDays(14)),
            'rulesLines' => $rulesLines,
        ])->title("{$this->venue->name} — Live Slot Matrix | RALLY");
    }

    /**
     * @param  array<string, mixed>  $matrix
     * @return array<string, mixed>|null
     */
    private function findSlotInMatrix(array $matrix, int $courtId, string $startTime): ?array
    {
        foreach ($matrix['courts'] as $court) {
            if ((int) $court['id'] === $courtId) {
                return $court['slots'][$startTime] ?? null;
            }
        }

        return null;
    }

    private function resolveValidDate(string $raw): string
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $maxDate = $today->addDays(14);

        if ($raw === '') {
            return $today->toDateString();
        }

        try {
            $parsed = CarbonImmutable::parse($raw, 'Asia/Manila')->startOfDay();
        } catch (\Throwable) {
            return $today->toDateString();
        }

        if ($parsed->lessThan($today) || $parsed->greaterThan($maxDate)) {
            return $today->toDateString();
        }

        return $parsed->toDateString();
    }
}
