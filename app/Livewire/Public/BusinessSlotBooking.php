<?php

namespace App\Livewire\Public;

use App\Enums\BusinessStatus;
use App\Enums\GroupSessionStatus;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationStatus;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\DuplicatePaymentReferenceException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Models\BookableUnit;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Services\SlotPresenceService;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class BusinessSlotBooking extends Component
{
    use WithFileUploads;

    public Business $business;

    #[Url(except: '')]
    public string $date = '';

    public string $unitFilter = 'all';

    public string $periodFilter = 'all';

    public int $durationMode = 60;

    /** @var array<int, string> */
    #[Locked]
    public array $selectedSlots = [];

    public string $customerName = '';

    public string $customerPhone = '';

    public string $paymentMethod = 'on_site';

    public mixed $paymentProof = null;

    public string $paymentReferenceNumber = '';

    public bool $showMobileBookingSheet = false;

    public ?string $bookingError = null;

    /** @var array{bookable_unit_id: int, unit_name: string, start_time: string, time_label: string}|null */
    public ?array $collisionSlot = null;

    // Waitlist Bottom Sheet State
    public bool $showWaitlistSheet = false;

    #[Locked]
    public ?int $waitlistUnitId = null;

    public string $waitlistUnitName = '';

    #[Locked]
    public string $waitlistStartTime = '';

    public string $waitlistTimeLabel = '';

    public int $waitlistNextRank = 1;

    public string $waitlistName = '';

    public string $waitlistPhone = '';

    public ?string $waitlistError = null;

    #[Locked]
    public string $viewerToken = '';

    public function mount(Business $business): void
    {
        if ($business->status !== BusinessStatus::Active) {
            abort(404);
        }

        $this->business = $business->load(['activeUnits', 'activePromos']);
        $this->date = $this->resolveValidDate($this->date);
        $this->viewerToken = $this->resolveViewerToken();

        $accepted = $this->business->acceptedPaymentMethods();
        $this->paymentMethod = ($this->business->auto_confirm_bookings && in_array(PaymentMethod::OnSite, $accepted, true))
            ? PaymentMethod::OnSite->value
            : $accepted[0]->value;
    }

    public function selectDate(string $date, SlotPresenceService $presenceService): void
    {
        $resolved = $this->resolveValidDate($date);
        if ($resolved !== $this->date) {
            if ($this->date !== '') {
                $presenceService->clearViewer($this->business->id, $this->date, $this->resolveViewerToken());
            }
            $this->date = $resolved;
            $this->selectedSlots = [];
            $this->bookingError = null;
            $this->collisionSlot = null;
            $this->showMobileBookingSheet = false;
            $this->closeWaitlistSheet();
        }
    }

    public function previousDate(SlotPresenceService $presenceService): void
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $current = CarbonImmutable::parse($this->resolveValidDate($this->date), 'Asia/Manila')->startOfDay();

        if ($current->greaterThan($today)) {
            $this->selectDate($current->subDay()->toDateString(), $presenceService);
        }
    }

    public function nextDate(SlotPresenceService $presenceService): void
    {
        $maxDate = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDays(14);
        $current = CarbonImmutable::parse($this->resolveValidDate($this->date), 'Asia/Manila')->startOfDay();

        if ($current->lessThan($maxDate)) {
            $this->selectDate($current->addDay()->toDateString(), $presenceService);
        }
    }

    public function setUnitFilter(string $filter): void
    {
        $this->unitFilter = $filter;
    }

    public function setPeriodFilter(string $period): void
    {
        if (in_array($period, ['all', 'morning', 'afternoon', 'evening'], true)) {
            $this->periodFilter = $period;
        }
    }

    public function setDurationMode(int $minutes): void
    {
        if (in_array($minutes, [30, 60], true) && $this->durationMode !== $minutes) {
            $this->durationMode = $minutes;
            $this->selectedSlots = [];
            $this->bookingError = null;
        }
    }

    public function toggleSlot(int $unitId, string $startTime, SlotAvailabilityService $availabilityService): void
    {
        $this->bookingError = null;
        $this->collisionSlot = null;

        if (! $this->business->isAcceptingPublicBookings()) {
            $this->bookingError = 'Online reservations are temporarily paused for this business.';

            return;
        }

        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $isHalfHour = $this->durationMode === 30;
        $slotKey = $isHalfHour
            ? "{$unitId}|{$this->date}|{$normalizedStart}|30"
            : "{$unitId}|{$this->date}|{$normalizedStart}";

        if (in_array($slotKey, $this->selectedSlots, true)) {
            $this->selectedSlots = array_values(array_diff($this->selectedSlots, [$slotKey]));

            return;
        }

        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date, includeCustomerDetails: false);
        $slotData = $isHalfHour
            ? $this->findHalfHourSlotInMatrix($matrix, $unitId, $normalizedStart)
            : $this->findSlotInMatrix($matrix, $unitId, $normalizedStart);

        if ($slotData === null || $slotData['is_past'] || $slotData['status'] !== 'available') {
            $this->bookingError = 'That slot is no longer available for booking.';

            return;
        }

        $selectedMinutes = array_reduce(
            $this->selectedSlots,
            static fn (int $sum, string $k): int => $sum + (count(explode('|', $k)) === 4 ? 30 : 60),
            0,
        );
        $nextMinutes = $selectedMinutes + ($isHalfHour ? 30 : 60);

        if ($nextMinutes > $this->business->max_daily_hours_per_customer * 60) {
            $this->bookingError = "Daily limit reached: you can select up to {$this->business->max_daily_hours_per_customer} slots per day at {$this->business->name}.";
            $this->dispatch('rally-toast', message: "Max {$this->business->max_daily_hours_per_customer} slots/day at this business.");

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
        SlotPresenceService $presenceService,
    ): mixed {
        $this->bookingError = null;
        $this->collisionSlot = null;

        if (! $this->business->isAcceptingPublicBookings()) {
            $this->bookingError = 'Online reservations are temporarily paused for this business.';

            return null;
        }

        $throttleKey = 'public:book-slots:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->bookingError = "Too many booking requests. Please wait {$seconds} seconds and try again.";

            return null;
        }
        RateLimiter::hit($throttleKey, 60);

        if ($this->selectedSlots === []) {
            $this->bookingError = 'Select at least one available time slot first.';

            return null;
        }

        $method = PaymentMethod::tryFrom($this->paymentMethod) ?? PaymentMethod::OnSite;
        $requiresOnlineScreenshot = $method->requiresQrProof();

        $rules = [
            'customerName' => ['required', 'string', 'min:2', 'max:100'],
            'customerPhone' => ['required', 'string', 'max:32', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! PhoneNormalizer::isValid((string) $value)) {
                    $fail('Enter a valid mobile number (e.g. 0917 555 0194).');
                }
            }],
            'paymentMethod' => ['required', 'string'],
            'paymentReferenceNumber' => ['nullable', 'string', 'min:4', 'max:80'],
        ];

        if ($requiresOnlineScreenshot) {
            $rules['paymentProof'] = ['required', 'image', 'max:5120'];
        } else {
            $rules['paymentProof'] = ['nullable', 'image', 'max:5120'];
        }

        $this->validate($rules, [
            'customerName.required' => 'Enter your name to continue.',
            'customerPhone.required' => 'Enter your cellphone number so the establishment can contact you.',
            'paymentProof.required' => 'Please upload a screenshot of your payment (GCash, Maya, or online banking) before submitting.',
            'paymentProof.image' => 'The uploaded payment proof must be a valid image file (JPG, PNG, or WebP).',
            'paymentProof.max' => 'Payment screenshot must be 5MB or smaller.',
        ]);

        $requestedSlots = [];
        foreach ($this->selectedSlots as $slotKey) {
            $parts = explode('|', $slotKey);
            if (count($parts) !== 3 && count($parts) !== 4) {
                continue;
            }
            $unitId = (int) $parts[0];
            $slotDate = $parts[1];
            $startTime = $parts[2];
            $duration = count($parts) === 4 ? (int) $parts[3] : null;

            $entry = [
                'bookable_unit_id' => $unitId,
                'date' => $slotDate,
                'start_time' => $startTime,
            ];
            if ($duration === 30) {
                $entry['duration_minutes'] = 30;
            }
            $requestedSlots[] = $entry;
        }

        if ($requestedSlots === []) {
            $this->bookingError = 'Select at least one available time slot first.';

            return null;
        }

        $storedProofPath = null;
        if ($this->paymentProof !== null) {
            $storedProofPath = $this->paymentProof->store('payment-proofs');
        }

        try {
            $booking = $bookingService->bookAvailableSlots(
                business: $this->business,
                customerName: $this->customerName,
                phone: $this->customerPhone,
                requestedSlots: $requestedSlots,
                paymentMethod: $method,
                paymentReferenceNumber: trim($this->paymentReferenceNumber) !== '' ? trim($this->paymentReferenceNumber) : null,
                paymentProofPath: $storedProofPath,
                requireVerification: $requiresOnlineScreenshot,
            );

            $this->paymentProof = null;
            $presenceService->clearViewer($this->business->id, $this->date, $this->resolveViewerToken());
            session()->put('rally.last_booking_code', $booking->booking_code);

            return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
        } catch (DailyBookingLimitExceededException|InvalidSlotRequestException|DuplicatePaymentReferenceException $e) {
            if ($storedProofPath !== null) {
                Storage::disk()->delete($storedProofPath);
            }
            $this->bookingError = $e->getMessage();
        } catch (SlotAlreadyTakenException $e) {
            if ($storedProofPath !== null) {
                Storage::disk()->delete($storedProofPath);
            }
            $this->bookingError = $e->getMessage();

            $matrix = $availabilityService->getDailyMatrix($this->business, $this->date, includeCustomerDetails: false);
            $this->selectedSlots = array_values(array_filter(
                $this->selectedSlots,
                function (string $key) use ($matrix): bool {
                    [$uId, , $sTime] = explode('|', $key);
                    $slot = $this->findSlotInMatrix($matrix, (int) $uId, $sTime);

                    return $slot !== null && $slot['status'] === 'available' && ! $slot['is_past'];
                },
            ));

            if ($e->bookableUnitId !== null && $e->startTime !== null) {
                $slot = $this->findSlotInMatrix($matrix, $e->bookableUnitId, $e->startTime);
                if ($slot !== null && $slot['status'] === 'booked') {
                    $this->collisionSlot = [
                        'bookable_unit_id' => $slot['bookable_unit_id'],
                        'unit_name' => $slot['unit_name'],
                        'start_time' => $slot['start_time'],
                        'time_label' => "{$slot['start_label']} – {$slot['end_label']}",
                    ];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $matrix
     * @return array<string, mixed>|null
     */
    private function findHalfHourSlotInMatrix(array $matrix, int $unitId, string $startTime): ?array
    {
        foreach ($matrix['units'] as $unit) {
            if ($unit['id'] === $unitId) {
                return $unit['half_hour_slots'][$startTime] ?? null;
            }
        }

        return null;
    }

    public function openWaitlistSheet(int $unitId, string $startTime, SlotAvailabilityService $availabilityService): void
    {
        if (! $this->business->isAcceptingPublicBookings()) {
            $this->dispatch('rally-toast', message: 'Online reservations are temporarily paused for this business.');

            return;
        }

        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date, includeCustomerDetails: false);
        $slot = $this->findSlotInMatrix($matrix, $unitId, $normalizedStart);

        if ($slot === null || $slot['is_past'] || $slot['status'] !== 'booked') {
            $this->dispatch('rally-toast', message: 'This slot is no longer accepting waitlist entries.');

            return;
        }

        $this->waitlistUnitId = $unitId;
        $this->waitlistUnitName = $slot['unit_name'];
        $this->waitlistStartTime = $slot['start_time'];
        $this->waitlistTimeLabel = "{$slot['start_label']} – {$slot['end_label']}";
        $this->waitlistNextRank = $slot['waitlist_count'] + 1;
        $this->waitlistName = $this->waitlistName !== '' ? $this->waitlistName : $this->customerName;
        $this->waitlistPhone = $this->waitlistPhone !== '' ? $this->waitlistPhone : $this->customerPhone;
        $this->waitlistError = null;
        $this->showMobileBookingSheet = false;
        $this->showWaitlistSheet = true;
    }

    public function closeWaitlistSheet(): void
    {
        $this->showWaitlistSheet = false;
        $this->waitlistError = null;
    }

    public function submitWaitlist(
        SlotBookingService $bookingService,
        SlotPresenceService $presenceService,
    ): mixed {
        $this->waitlistError = null;

        if ($this->waitlistUnitId === null || $this->waitlistStartTime === '') {
            $this->waitlistError = 'Select a booked time slot to join its waitlist.';

            return null;
        }

        $throttleKey = 'public:join-waitlist:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->waitlistError = "Too many waitlist requests. Please wait {$seconds} seconds and try again.";

            return null;
        }
        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'waitlistName' => ['required', 'string', 'min:2', 'max:100'],
            'waitlistPhone' => ['required', 'string', 'max:32', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! PhoneNormalizer::isValid((string) $value)) {
                    $fail('Enter a valid mobile number (e.g. 0918 230 4411).');
                }
            }],
        ], [
            'waitlistName.required' => 'Enter your name to join the waitlist.',
            'waitlistPhone.required' => 'Enter your mobile number so the business can contact you when promoted.',
        ]);

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($this->waitlistUnitId);

        try {
            $booking = $bookingService->joinSlotWaitlist(
                unit: $unit,
                date: $this->date,
                startTime: $this->waitlistStartTime,
                customerName: $this->waitlistName,
                phone: $this->waitlistPhone,
            );

            $presenceService->clearViewer($this->business->id, $this->date, $this->resolveViewerToken());
            session()->put('rally.last_booking_code', $booking->booking_code);

            return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
        } catch (DailyBookingLimitExceededException|AlreadyWaitlistedException|SlotNotBookedException|InvalidSlotRequestException $e) {
            $this->waitlistError = $e->getMessage();
        }

        return null;
    }

    public function render(
        SlotAvailabilityService $availabilityService,
        SlotPresenceService $presenceService,
    ): View {
        $this->date = $this->resolveValidDate($this->date);
        $token = $this->resolveViewerToken();
        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date, includeCustomerDetails: false);

        $this->selectedSlots = array_values(array_filter(
            $this->selectedSlots,
            function (string $key) use ($matrix): bool {
                $parts = explode('|', $key);
                if (count($parts) < 3) {
                    return false;
                }
                [$uId, $sDate, $sTime] = $parts;
                if ($sDate !== $this->date) {
                    return false;
                }
                $isHalf = count($parts) === 4 && (int) $parts[3] === 30;
                $slot = $isHalf
                    ? $this->findHalfHourSlotInMatrix($matrix, (int) $uId, $sTime)
                    : $this->findSlotInMatrix($matrix, (int) $uId, $sTime);

                return $slot !== null && $slot['status'] === 'available' && ! $slot['is_past'];
            },
        ));

        $presenceService->syncViewerSelection($this->business->id, $this->date, $token, $this->selectedSlots);
        $viewerCounts = $presenceService->otherViewerCounts($this->business->id, $this->date, $token);

        $visibleUnits = collect($matrix['units'])
            ->when($this->unitFilter !== 'all', fn ($u) => $u->where('id', (int) $this->unitFilter))
            ->values()
            ->all();

        $visibleTimes = collect($matrix['times'])
            ->when($this->periodFilter !== 'all', fn ($t) => $t->where('period', $this->periodFilter))
            ->values()
            ->all();

        $selectedDetails = [];
        $groupedSummary = [];
        $selectedTotalAmount = 0.0;

        $pairedHalfHours = [];
        foreach ($this->selectedSlots as $key) {
            $parts = explode('|', $key);
            [$uId, , $sTime] = $parts;
            $isHalf = count($parts) === 4 && (int) $parts[3] === 30;
            $slot = $isHalf
                ? $this->findHalfHourSlotInMatrix($matrix, (int) $uId, $sTime)
                : $this->findSlotInMatrix($matrix, (int) $uId, $sTime);

            if ($slot !== null) {
                $effectiveRate = (float) $slot['unit_rate'];
                if ($isHalf) {
                    $hourKey = $uId.'|'.substr($sTime, 0, 2);
                    $unitInfo = collect($matrix['units'])->firstWhere('id', (int) $uId);
                    if (isset($pairedHalfHours[$hourKey]) && $unitInfo !== null) {
                        $effectiveRate = max(0.0, round((float) $unitInfo['rate'] - $pairedHalfHours[$hourKey], 2));
                    } else {
                        $pairedHalfHours[$hourKey] = $effectiveRate;
                    }
                }

                $selectedDetails[] = [
                    'key' => $key,
                    'unit_name' => $slot['unit_name'],
                    'time_range' => "{$slot['start_label']} – {$slot['end_label']}",
                    'start_label' => $slot['start_label'],
                    'formatted_rate' => $effectiveRate > 0 ? '₱'.number_format($effectiveRate, 0) : 'Free',
                    'unit_rate' => $effectiveRate,
                ];
                $groupedSummary[$slot['unit_name']][] = $slot['start_label'];
                $selectedTotalAmount += $effectiveRate;
            }
        }

        $halfHourCapableUnits = collect($matrix['units'])->where('allow_half_hour', true)->values();
        $anyHalfHourEnabled = $halfHourCapableUnits->isNotEmpty();
        $halfHourSampleUnit = $halfHourCapableUnits->first();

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
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->business->rules) ?: []),
        ));

        $selectedMethod = PaymentMethod::tryFrom($this->paymentMethod) ?? PaymentMethod::OnSite;
        $requiresQrHold = $selectedMethod->requiresQrProof();

        $upcomingSessions = $this->business->group_sessions_enabled
            ? $this->business->groupSessions()
                ->with(['bookableUnit'])
                ->withCount([
                    'registrations as active_roster_count' => fn ($q) => $q->whereIn('status', [
                        RegistrationStatus::Registered->value,
                        RegistrationStatus::CheckedIn->value,
                        RegistrationStatus::Active->value,
                    ]),
                ])
                ->whereDate('session_date', '>=', $today->toDateString())
                ->whereIn('status', [
                    GroupSessionStatus::Open->value,
                    GroupSessionStatus::Full->value,
                    GroupSessionStatus::InProgress->value,
                ])
                ->orderBy('session_date')
                ->orderBy('start_time')
                ->limit(4)
                ->get()
            : collect();

        return view('livewire.public.business-slot-booking', [
            'matrix' => $matrix,
            'visibleUnits' => $visibleUnits,
            'visibleTimes' => $visibleTimes,
            'selectedDetails' => $selectedDetails,
            'groupedSummary' => $groupedSummary,
            'selectedTotalAmount' => $selectedTotalAmount,
            'acceptedMethods' => $this->business->acceptedPaymentMethods(),
            'requiresQrHold' => $requiresQrHold,
            'isPaused' => ! $this->business->isAcceptingPublicBookings(),
            'dateStrip' => $dateStrip,
            'activeDateLabel' => $activeCarbon->format('D, M j, Y'),
            'canGoPrevious' => $activeCarbon->greaterThan($today),
            'canGoNext' => $activeCarbon->lessThan($today->addDays(14)),
            'rulesLines' => $rulesLines,
            'upcomingSessions' => $upcomingSessions,
            'activePromos' => $this->business->activePromos()->get(),
            'viewerCounts' => $viewerCounts,
            'anyHalfHourEnabled' => $anyHalfHourEnabled,
            'halfHourSampleUnit' => $halfHourSampleUnit,
        ])->title("{$this->business->name} — Book {$this->business->unitLabelPlural()} | myreservation.space");
    }

    private function resolveViewerToken(): string
    {
        if ($this->viewerToken !== '') {
            return $this->viewerToken;
        }

        $token = session('rally.viewer_token');
        if (! is_string($token) || $token === '') {
            $token = (string) Str::uuid();
            session()->put('rally.viewer_token', $token);
        }

        $this->viewerToken = $token;

        return $token;
    }

    /**
     * @param  array<string, mixed>  $matrix
     * @return array<string, mixed>|null
     */
    private function findSlotInMatrix(array $matrix, int $unitId, string $startTime): ?array
    {
        foreach ($matrix['units'] as $unit) {
            if ((int) $unit['id'] === $unitId) {
                return $unit['slots'][$startTime] ?? null;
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
