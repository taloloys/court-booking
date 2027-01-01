<?php

namespace App\Livewire\Public;

use App\Enums\BusinessStatus;
use App\Enums\GroupSessionStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RegistrationStatus;
use App\Enums\RoomType;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Models\BookableUnit;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\UnitRatePackage;
use App\Rules\PhilippineMobileNumber;
use App\Services\NotificationService;
use App\Services\ShowroomMediaService;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Services\SlotPresenceService;
use App\Services\StayBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class BusinessSlotBooking extends Component
{
    public Business $business;

    #[Url(except: '')]
    public string $date = '';

    #[Url(as: 'time', except: '')]
    public string $requestedTime = '';

    #[Url(as: 'end', except: '')]
    public string $requestedEnd = '';

    #[Url(as: 'hours', except: 0)]
    public int $requestedHours = 0;

    #[Url(as: 'unit', except: 0)]
    public int $requestedUnitId = 0;

    #[Url(as: 'autoscroll', except: 0)]
    public int $autoScrollToSlots = 0;

    public ?string $preselectedNotice = null;

    public string $unitFilter = 'all';

    #[Url(as: 'room_type', except: 'all')]
    public string $roomTypeFilter = 'all';

    public string $showroomCategoryFilter = 'all';

    public string $periodFilter = 'all';

    public string $scheduleLayout = 'chips';

    public int $durationMode = 60;

    // Multi-Mode Lodging State (hourly | short_time | per_day | per_month)
    public string $activeBookingMode = 'hourly';

    public string $stayCheckInDate = '';

    public string $stayCheckOutDate = '';

    public string $shortTimeStart = '14:00';

    public int $stayMonths = 1;

    #[Locked]
    public ?int $selectedStayUnitId = null;

    #[Locked]
    public ?int $selectedPackageId = null;

    /** @var array<int, string> */
    #[Locked]
    public array $selectedSlots = [];

    public string $customerName = '';

    public string $customerPhone = '';

    public string $specialInstructions = '';

    public string $paymentMethod = 'gcash';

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

    public function mount(Business $business, SlotAvailabilityService $availabilityService): void
    {
        if ($business->status !== BusinessStatus::Active) {
            abort(404);
        }

        $this->business = $business->load(['businessCategory', 'activeUnits.activeRatePackages', 'activePromos']);
        $this->date = $this->resolveValidDate($this->date);
        if ($this->roomTypeFilter !== 'all' && ! in_array($this->roomTypeFilter, RoomType::values(), true)) {
            $this->roomTypeFilter = 'all';
        }
        $this->viewerToken = $this->resolveViewerToken();

        $todayManila = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $this->stayCheckInDate = $this->date;
        $this->stayCheckOutDate = CarbonImmutable::parse($this->date, 'Asia/Manila')->addDay()->toDateString();
        $nextHour = CarbonImmutable::now('Asia/Manila')->addHour()->minute(0)->second(0);
        $this->shortTimeStart = $nextHour->toDateString() === $todayManila->toDateString()
            ? $nextHour->format('H:i')
            : substr($this->business->normalizedCheckInTime(), 0, 5);

        $modeTabs = $this->resolveBookingModeTabs();
        $this->activeBookingMode = $modeTabs[0]['key'] ?? 'hourly';

        $configured = $this->business->configuredPublicPaymentMethods();
        $accepted = $configured !== [] ? $configured : $this->business->publicPaymentMethods();
        $this->paymentMethod = $accepted !== [] ? $accepted[0]->value : '';

        if ($this->activeBookingMode === 'hourly') {
            $this->applyRequestedSchedule($availabilityService);
        }
    }

    public function setActiveBookingMode(string $mode): void
    {
        $validKeys = array_column($this->resolveBookingModeTabs(), 'key');
        if (! in_array($mode, $validKeys, true)) {
            return;
        }

        if ($this->activeBookingMode !== $mode) {
            $this->activeBookingMode = $mode;
            $this->selectedSlots = [];
            $this->selectedStayUnitId = null;
            $this->selectedPackageId = null;
            $this->bookingError = null;
            $this->collisionSlot = null;
            $this->showMobileBookingSheet = false;
        }
    }

    public function updatedStayCheckInDate(): void
    {
        $this->stayCheckInDate = $this->resolveValidDate($this->stayCheckInDate);
        $in = CarbonImmutable::parse($this->stayCheckInDate, 'Asia/Manila')->startOfDay();
        $out = CarbonImmutable::parse($this->stayCheckOutDate ?: $this->stayCheckInDate, 'Asia/Manila')->startOfDay();
        if ($out->lessThanOrEqualTo($in)) {
            $this->stayCheckOutDate = $in->addDay()->toDateString();
        }
        $this->bookingError = null;
    }

    public function updatedStayCheckOutDate(): void
    {
        $in = CarbonImmutable::parse($this->resolveValidDate($this->stayCheckInDate), 'Asia/Manila')->startOfDay();
        try {
            $out = CarbonImmutable::parse($this->stayCheckOutDate, 'Asia/Manila')->startOfDay();
        } catch (\Throwable) {
            $out = $in->addDay();
        }
        if ($out->lessThanOrEqualTo($in)) {
            $out = $in->addDay();
        }
        if ($in->diffInDays($out) > StayBookingService::MAX_PER_DAY_NIGHTS) {
            $out = $in->addDays(StayBookingService::MAX_PER_DAY_NIGHTS);
        }
        $this->stayCheckOutDate = $out->toDateString();
        $this->bookingError = null;
    }

    public function updatedShortTimeStart(): void
    {
        $this->bookingError = null;
    }

    public function updatedStayMonths(): void
    {
        $this->stayMonths = max(1, min(StayBookingService::MAX_PER_MONTH_DURATION, (int) $this->stayMonths));
        $this->bookingError = null;
    }

    public function selectStayUnit(int $unitId, ?int $packageId = null): void
    {
        $this->bookingError = null;
        if (! $this->business->isAcceptingPublicBookings()) {
            $this->bookingError = 'Online reservations are temporarily paused for this business.';

            return;
        }

        $unit = $this->business->activeUnits()->with('activeRatePackages')->find($unitId);
        if ($unit === null) {
            return;
        }

        if ($this->activeBookingMode === 'short_time') {
            if ($packageId === null) {
                return;
            }
            $pkg = $unit->activeRatePackages->firstWhere('id', $packageId);
            if ($pkg === null) {
                return;
            }
            $isStayFree = (float) $pkg->price <= 0.0;
            if (! $isStayFree && ! $this->business->hasOnlinePaymentConfigured()) {
                $this->bookingError = 'Online booking is temporarily unavailable until this business finishes online payment setup.';
                $this->dispatch('myres-toast', message: $this->bookingError);

                return;
            }
            $this->selectedStayUnitId = $unit->id;
            $this->selectedPackageId = $pkg->id;
        } else {
            $unitStayRate = $this->activeBookingMode === 'per_day'
                ? ($unit->effectiveDailyRate() ?? 0.0)
                : ($unit->effectiveMonthlyRate() ?? 0.0);
            $isStayFree = (float) $unitStayRate <= 0.0;
            if (! $isStayFree && ! $this->business->hasOnlinePaymentConfigured()) {
                $this->bookingError = 'Online booking is temporarily unavailable until this business finishes online payment setup.';
                $this->dispatch('myres-toast', message: $this->bookingError);

                return;
            }
            $this->selectedStayUnitId = $unit->id;
            $this->selectedPackageId = null;
        }
    }

    public function clearStaySelection(): void
    {
        $this->selectedStayUnitId = null;
        $this->selectedPackageId = null;
        $this->bookingError = null;
    }

    public function confirmStayBooking(StayBookingService $stayService): mixed
    {
        $this->bookingError = null;

        $throttleKey = 'public:booking:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 12)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->bookingError = "Too many booking attempts. Please wait {$seconds} seconds and try again.";

            return null;
        }
        RateLimiter::hit($throttleKey, 60);

        if ($this->selectedStayUnitId === null) {
            $this->bookingError = 'Select an available '.$this->business->unit_label.' first.';

            return null;
        }

        $this->validate([
            'customerName' => ['required', 'string', 'min:2', 'max:100'],
            'customerPhone' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
            'paymentMethod' => ['nullable', 'string'],
        ], [
            'customerName.required' => 'Enter your name to continue.',
            'customerName.min' => 'Name must be at least 2 characters.',
            'customerName.max' => 'Name may not exceed 100 characters.',
            'customerPhone.required' => 'Enter your mobile number so the business can verify your pass.',
            'customerPhone.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09175550194).',
        ]);

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->where('is_active', true)
            ->find($this->selectedStayUnitId);

        if ($unit === null) {
            $this->bookingError = 'Selected '.$this->business->unit_label.' is no longer available.';

            return null;
        }

        $configuredMethods = $this->business->configuredPublicPaymentMethods();
        $method = PaymentMethod::tryFrom($this->paymentMethod);
        if ($method === PaymentMethod::OnSite || ($this->paymentMethod !== '' && $method === null)) {
            $this->bookingError = 'Online reservations require an accepted online payment method.';

            return null;
        }
        if ($method === null || ($configuredMethods !== [] && ! in_array($method, $configuredMethods, true))) {
            $method = $configuredMethods[0] ?? PaymentMethod::GCash;
        }

        try {
            if ($this->activeBookingMode === 'short_time') {
                $package = UnitRatePackage::query()
                    ->where('bookable_unit_id', $unit->id)
                    ->where('is_active', true)
                    ->find($this->selectedPackageId);

                if ($package === null) {
                    $this->bookingError = 'Select an available short-time package first.';

                    return null;
                }

                $booking = $stayService->bookShortTimePackage(
                    business: $this->business,
                    unit: $unit,
                    package: $package,
                    date: $this->stayCheckInDate,
                    startTime: $this->shortTimeStart,
                    customerName: $this->customerName,
                    phone: $this->customerPhone,
                    paymentMethod: $method,
                    specialInstructions: $this->specialInstructions,
                );
            } elseif ($this->activeBookingMode === 'per_day') {
                $booking = $stayService->bookPerDayStay(
                    business: $this->business,
                    unit: $unit,
                    checkInDate: $this->stayCheckInDate,
                    checkOutDate: $this->stayCheckOutDate,
                    customerName: $this->customerName,
                    phone: $this->customerPhone,
                    paymentMethod: $method,
                    specialInstructions: $this->specialInstructions,
                );
            } elseif ($this->activeBookingMode === 'per_month') {
                $booking = $stayService->bookMonthlyStay(
                    business: $this->business,
                    unit: $unit,
                    moveInDate: $this->stayCheckInDate,
                    months: $this->stayMonths,
                    customerName: $this->customerName,
                    phone: $this->customerPhone,
                    paymentMethod: $method,
                    specialInstructions: $this->specialInstructions,
                );
            } else {
                $this->bookingError = 'Unsupported reservation mode.';

                return null;
            }

            NotificationService::trackGuestBookingCode($booking->booking_code);

            return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
        } catch (InvalidSlotRequestException $e) {
            $this->bookingError = $e->getMessage();
        } catch (SlotAlreadyTakenException $e) {
            $this->bookingError = $e->getMessage();
            $this->selectedStayUnitId = null;
            $this->selectedPackageId = null;
        }

        return null;
    }

    public function dismissPreselectedNotice(): void
    {
        $this->preselectedNotice = null;
    }

    public function selectDate(string $date, SlotPresenceService $presenceService): void
    {
        $resolved = $this->resolveValidDate($date);
        if ($resolved !== $this->date) {
            if ($this->date !== '') {
                $presenceService->clearViewer($this->business->id, $this->date, $this->resolveViewerToken());
            }
            $this->date = $resolved;
            $this->requestedTime = '';
            $this->requestedEnd = '';
            $this->requestedHours = 0;
            $this->preselectedNotice = null;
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
        $maxDate = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDays($this->business->effectiveAdvanceBookingDays());
        $current = CarbonImmutable::parse($this->resolveValidDate($this->date), 'Asia/Manila')->startOfDay();

        if ($current->lessThan($maxDate)) {
            $this->selectDate($current->addDay()->toDateString(), $presenceService);
        }
    }

    public function setUnitFilter(string $filter): void
    {
        $this->unitFilter = $filter;
    }

    public function updatedRoomTypeFilter(string $value): void
    {
        $this->setRoomTypeFilter($value);
    }

    public function setRoomTypeFilter(string $type): void
    {
        $sanitized = ($type === 'all' || in_array($type, RoomType::values(), true))
            ? $type
            : 'all';

        $this->roomTypeFilter = $sanitized;
        $this->unitFilter = 'all';
        $this->selectedStayUnitId = null;
        $this->selectedPackageId = null;
        $this->bookingError = null;

        if ($this->roomTypeFilter !== 'all' && $this->selectedSlots !== []) {
            $allowedUnitIds = $this->business->activeUnits
                ->filter(fn (BookableUnit $u): bool => $u->room_type?->value === $this->roomTypeFilter)
                ->pluck('id')
                ->all();

            $this->selectedSlots = array_values(array_filter(
                $this->selectedSlots,
                static function (string $key) use ($allowedUnitIds): bool {
                    $parts = explode('|', $key);

                    return count($parts) >= 3 && in_array((int) $parts[0], $allowedUnitIds, true);
                },
            ));
        }
    }

    public function setShowroomCategory(string $category): void
    {
        $this->showroomCategoryFilter = trim($category) !== '' ? trim($category) : 'all';
    }

    public function bookShowroomSpace(?int $unitId = null): void
    {
        if ($unitId !== null && $unitId > 0) {
            $unit = $this->business->activeUnits->firstWhere('id', $unitId);
            if ($unit !== null) {
                $this->unitFilter = (string) $unit->id;
                $this->preselectedNotice = "Showing available time slots for {$unit->name}. Pick a slot below to reserve.";
            }
        } else {
            $this->unitFilter = 'all';
            $this->preselectedNotice = 'Pick an available time slot below to complete your reservation.';
        }

        $this->dispatch('scroll-to-booking-matrix');
    }

    public function setPeriodFilter(string $period): void
    {
        if (in_array($period, ['all', 'morning', 'afternoon', 'evening'], true)) {
            $this->periodFilter = $period;
        }
    }

    public function setScheduleLayout(string $layout): void
    {
        if (in_array($layout, ['chips', 'timeline'], true)) {
            $this->scheduleLayout = $layout;
        }
    }

    public function setDurationMode(int $minutes): void
    {
        if (in_array($minutes, [30, 60], true) && $this->durationMode !== $minutes) {
            $this->durationMode = $minutes;
            $this->selectedSlots = [];
            $this->preselectedNotice = null;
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

        $unitRateCheck = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->whereKey($unitId)
            ->value('rate');
        $isUnitFree = $unitRateCheck !== null && (float) $unitRateCheck <= 0.0;

        if (! $isUnitFree && ! $this->business->hasOnlinePaymentConfigured()) {
            $this->bookingError = 'Online booking is temporarily unavailable until this business finishes online payment setup.';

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

        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date);
        $slotData = $isHalfHour
            ? $this->findHalfHourSlotInMatrix($matrix, $unitId, $normalizedStart)
            : $this->findSlotInMatrix($matrix, $unitId, $normalizedStart);

        if ($slotData === null || $slotData['is_past'] || $slotData['status'] !== 'available') {
            $this->bookingError = 'That slot is no longer available for booking.';
            $this->dispatch('myres-toast', message: $this->bookingError);

            return;
        }

        $selectedMinutes = array_reduce(
            $this->selectedSlots,
            static fn (int $sum, string $k): int => $sum + (count(explode('|', $k)) === 4 ? 30 : 60),
            0,
        );
        $nextMinutes = $selectedMinutes + ($isHalfHour ? 30 : 60);

        if ($nextMinutes > $this->business->max_daily_hours_per_customer * 60) {
            $this->bookingError = "Daily limit reached: you can select up to {$this->business->max_daily_hours_per_customer} hrs per day at {$this->business->name}.";
            $this->dispatch('myres-toast', message: "Max {$this->business->max_daily_hours_per_customer} hrs/day at this business.");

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

        $this->validate([
            'customerName' => ['required', 'string', 'min:2', 'max:100'],
            'customerPhone' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
            'paymentMethod' => ['nullable', 'string'],
        ], [
            'customerName.required' => 'Enter your name to continue.',
            'customerName.min' => 'Name must be at least 2 characters.',
            'customerName.max' => 'Name may not exceed 100 characters.',
            'customerPhone.required' => 'Enter your mobile number so the business can verify your pass.',
            'customerPhone.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09175550194).',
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

        $configuredMethods = $this->business->configuredPublicPaymentMethods();
        $method = PaymentMethod::tryFrom($this->paymentMethod);
        if ($method === PaymentMethod::OnSite || ($this->paymentMethod !== '' && $method === null)) {
            $this->bookingError = 'Online reservations require an accepted online payment method.';

            return null;
        }
        if ($method === null || ($configuredMethods !== [] && ! in_array($method, $configuredMethods, true))) {
            $method = $configuredMethods[0] ?? PaymentMethod::GCash;
        }

        try {
            $booking = $bookingService->bookAvailableSlots(
                business: $this->business,
                customerName: $this->customerName,
                phone: $this->customerPhone,
                requestedSlots: $requestedSlots,
                paymentMethod: $method,
                specialInstructions: $this->specialInstructions,
            );

            $presenceService->clearViewer($this->business->id, $this->date, $this->resolveViewerToken());
            NotificationService::trackGuestBookingCode($booking->booking_code);

            return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
        } catch (DailyBookingLimitExceededException|InvalidSlotRequestException $e) {
            $this->bookingError = $e->getMessage();
        } catch (SlotAlreadyTakenException $e) {
            $this->bookingError = $e->getMessage();

            $matrix = $availabilityService->getDailyMatrix($this->business, $this->date);
            $this->selectedSlots = array_values(array_filter(
                $this->selectedSlots,
                function (string $key) use ($matrix): bool {
                    $parts = explode('|', $key);
                    if (count($parts) < 3) {
                        return false;
                    }
                    [$uId, , $sTime] = $parts;
                    $isHalf = count($parts) === 4 && (int) $parts[3] === 30;
                    $slot = $isHalf
                        ? $this->findHalfHourSlotInMatrix($matrix, (int) $uId, $sTime)
                        : $this->findSlotInMatrix($matrix, (int) $uId, $sTime);

                    return $slot !== null && $slot['status'] === 'available' && ! $slot['is_past'];
                },
            ));

            if ($e->bookableUnitId !== null && $e->startTime !== null) {
                $slot = $this->findSlotInMatrix($matrix, $e->bookableUnitId, $e->startTime)
                    ?? $this->findHalfHourSlotInMatrix($matrix, $e->bookableUnitId, $e->startTime);
                if ($slot !== null && in_array($slot['status'], ['booked', 'pending_verification'], true)) {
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
            $this->dispatch('myres-toast', message: 'Online reservations are temporarily paused for this business.');

            return;
        }

        $normalizedStart = BookingSlot::normalizeTime($startTime);
        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date);
        $slot = $this->findSlotInMatrix($matrix, $unitId, $normalizedStart);

        if ($slot === null || $slot['is_past'] || ! in_array($slot['status'], ['booked', 'pending_verification'], true)) {
            $this->dispatch('myres-toast', message: 'This slot is no longer accepting waitlist entries.');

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
            'waitlistPhone' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
        ], [
            'waitlistName.required' => 'Enter your name to join the waitlist.',
            'waitlistName.min' => 'Name must be at least 2 characters.',
            'waitlistName.max' => 'Name may not exceed 100 characters.',
            'waitlistPhone.required' => 'Enter your mobile number so the business can contact you when promoted.',
            'waitlistPhone.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09175550194).',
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
            NotificationService::trackGuestBookingCode($booking->booking_code);

            return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
        } catch (DailyBookingLimitExceededException|AlreadyWaitlistedException|SlotNotBookedException|InvalidSlotRequestException $e) {
            $this->waitlistError = $e->getMessage();
        }

        return null;
    }

    public function render(
        SlotAvailabilityService $availabilityService,
        SlotPresenceService $presenceService,
        ShowroomMediaService $showroomService,
    ): View {
        $this->date = $this->resolveValidDate($this->date);
        $token = $this->resolveViewerToken();
        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date);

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

        $matrixUnitsForFilter = $matrix['units'];
        $availableRoomTypes = [];

        if ($this->activeBookingMode === 'hourly') {
            $availableRoomTypes = $this->buildAvailableRoomTypes($matrix['units']);
            if ($this->roomTypeFilter !== 'all' && ! collect($availableRoomTypes)->contains('value', $this->roomTypeFilter)) {
                $this->roomTypeFilter = 'all';
            }

            if ($this->roomTypeFilter !== 'all') {
                $matrixUnitsForFilter = collect($matrix['units'])
                    ->where('room_type', $this->roomTypeFilter)
                    ->values()
                    ->all();
            }

            if ($this->unitFilter !== 'all' && ! collect($matrixUnitsForFilter)->contains('id', (int) $this->unitFilter)) {
                $this->unitFilter = 'all';
            }
        }

        $visibleUnits = collect($matrixUnitsForFilter)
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
        $selectedConsumableCredit = 0.0;

        $pairedHalfHours = [];
        $billedConsumableUnits = [];
        foreach ($this->selectedSlots as $key) {
            $parts = explode('|', $key);
            [$uId, , $sTime] = $parts;
            $isHalf = count($parts) === 4 && (int) $parts[3] === 30;
            $slot = $isHalf
                ? $this->findHalfHourSlotInMatrix($matrix, (int) $uId, $sTime)
                : $this->findSlotInMatrix($matrix, (int) $uId, $sTime);

            if ($slot !== null) {
                $isConsumableSlot = (bool) ($slot['is_consumable'] ?? false);
                $effectiveRate = (float) $slot['unit_rate'];
                $includedInTable = false;

                if ($isConsumableSlot) {
                    if (isset($billedConsumableUnits[$uId])) {
                        $effectiveRate = 0.0;
                        $includedInTable = true;
                    } else {
                        $billedConsumableUnits[$uId] = true;
                        $selectedConsumableCredit += $effectiveRate;
                    }
                } elseif ($isHalf) {
                    $hourKey = $uId.'|'.substr($sTime, 0, 2);
                    $unitInfo = collect($matrix['units'])->firstWhere('id', (int) $uId);
                    if (isset($pairedHalfHours[$hourKey]) && $unitInfo !== null) {
                        $effectiveRate = max(0.0, round((float) $unitInfo['rate'] - $pairedHalfHours[$hourKey], 2));
                    } else {
                        $pairedHalfHours[$hourKey] = $effectiveRate;
                    }
                }

                $formattedRate = $includedInTable
                    ? 'Included'
                    : ($effectiveRate > 0
                        ? '₱'.number_format($effectiveRate, 0).($isConsumableSlot ? ' consumable' : '')
                        : 'Free');

                $selectedDetails[] = [
                    'key' => $key,
                    'unit_name' => $slot['unit_name'],
                    'time_range' => "{$slot['start_label']} – {$slot['end_label']}",
                    'start_label' => $slot['start_label'],
                    'formatted_rate' => $formattedRate,
                    'unit_rate' => $effectiveRate,
                    'is_consumable' => $isConsumableSlot,
                    'included_in_table' => $includedInTable,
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
        $weekOccupancy = $availabilityService->getWeekOccupancySummary($this->business, $today->toDateString(), 7);
        $dateStrip = array_map(static fn (array $day): array => [
            'value' => $day['date'],
            'day' => $day['day_label'],
            'num' => $day['day_num'],
            'month' => $day['month'],
            'open_slots' => $day['open_slots'],
            'availability_state' => $day['availability_state'],
        ], $weekOccupancy);

        $timelineData = $this->scheduleLayout === 'timeline'
            ? $availabilityService->buildMergedTimelineColumns($matrix, $this->periodFilter, false, $visibleUnits)
            : null;

        $rulesLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->business->rules) ?: []),
        ));

        $publicMethods = $this->business->configuredPublicPaymentMethods();
        $onlinePaymentReady = $publicMethods !== [];
        $hasFreeHourlyUnit = collect($matrix['units'])->contains(static fn (array $u): bool => (float) ($u['rate'] ?? 0) <= 0.0);
        $isFreeSelection = count($selectedDetails) > 0 && round($selectedTotalAmount, 2) <= 0.0;
        $requiresQrHold = ! $isFreeSelection;
        $activeMethodEnum = PaymentMethod::tryFrom($this->paymentMethod);
        if ($activeMethodEnum === null || ! in_array($activeMethodEnum, $publicMethods, true)) {
            $activeMethodEnum = $publicMethods[0] ?? PaymentMethod::GCash;
            if ($publicMethods !== [] && $this->paymentMethod === '') {
                $this->paymentMethod = $activeMethodEnum->value;
            }
        }
        $selectedPaymentAccount = $this->business->paymentAccountFor($activeMethodEnum);
        $selectedPaymentQrUrl = $this->business->paymentQrUrlFor($activeMethodEnum);

        $selectedMinutes = array_reduce(
            $this->selectedSlots,
            static fn (int $sum, string $k): int => $sum + (count(explode('|', $k)) === 4 ? 30 : 60),
            0,
        );
        $selectedHoursValue = $selectedMinutes / 60;
        $selectedHoursLabel = fmod($selectedHoursValue, 1.0) === 0.0
            ? (string) (int) $selectedHoursValue
            : number_format($selectedHoursValue, 1);

        $nowManila = CarbonImmutable::now('Asia/Manila');
        $upcomingSessions = ($this->business->supportsOpenPlay() && $this->business->group_sessions_enabled)
            ? $this->business->groupSessions()
                ->with(['bookableUnit', 'bookableUnits'])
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
                ->limit(8)
                ->get()
                ->filter(fn ($session): bool => ($session->resolvedEndAt()?->greaterThan($nowManila)) ?? false)
                ->take(4)
                ->values()
            : collect();

        $allShowroomPhotos = $showroomService->visiblePhotos($this->business);
        $showroomCategories = array_values(array_unique(array_map(
            static fn (array $p): string => $p['category'],
            $allShowroomPhotos,
        )));

        if ($this->showroomCategoryFilter !== 'all' && ! in_array($this->showroomCategoryFilter, $showroomCategories, true)) {
            $this->showroomCategoryFilter = 'all';
        }

        $unitsById = $this->business->activeUnits->keyBy('id');
        $filteredShowroomPhotos = array_values(array_map(
            function (array $photo) use ($unitsById): array {
                $unit = $photo['bookable_unit_id'] ? $unitsById->get($photo['bookable_unit_id']) : null;

                return [
                    ...$photo,
                    'url' => route('businesses.showroom-photo', [
                        'business' => $this->business->slug,
                        'photoId' => $photo['id'],
                    ]),
                    'unit_name' => $unit?->name,
                    'unit_capacity' => $unit?->capacity,
                    'unit_rate_label' => $unit?->formattedRate(),
                ];
            },
            array_filter(
                $allShowroomPhotos,
                fn (array $p): bool => $this->showroomCategoryFilter === 'all' || $p['category'] === $this->showroomCategoryFilter,
            ),
        ));

        $bookingModeTabs = $this->resolveBookingModeTabs();
        $validModeKeys = array_column($bookingModeTabs, 'key');
        if (! in_array($this->activeBookingMode, $validModeKeys, true)) {
            $this->activeBookingMode = $validModeKeys[0] ?? 'hourly';
        }

        $stayUnits = [];
        $stayNights = 1;
        $staySelectedSummary = null;
        $stayWindowLabel = '';
        $stayAdvanceDays = $this->business->effectiveAdvanceBookingDays();
        $shortTimeOptions = [];

        if ($this->activeBookingMode !== 'hourly') {
            $inDate = $this->resolveValidDate($this->stayCheckInDate);
            $this->stayCheckInDate = $inDate;

            if ($this->activeBookingMode === 'short_time') {
                $minShortTimeAt = $nowManila->subMinutes(5);
                $buildHourOptions = static function (string $targetDate) use ($minShortTimeAt): array {
                    $options = [];
                    for ($h = 0; $h < 24; $h++) {
                        $val = sprintf('%02d:00', $h);
                        $slotAt = CarbonImmutable::parse("{$targetDate} {$val}:00", 'Asia/Manila');
                        if ($slotAt->lessThan($minShortTimeAt)) {
                            continue;
                        }
                        $options[] = [
                            'value' => $val,
                            'label' => $slotAt->format('h:i A'),
                        ];
                    }

                    return $options;
                };

                $shortTimeOptions = $buildHourOptions($inDate);
                if ($shortTimeOptions === []) {
                    $inDate = $today->addDay()->toDateString();
                    $this->stayCheckInDate = $inDate;
                    $shortTimeOptions = $buildHourOptions($inDate);
                }

                $validOptionValues = array_column($shortTimeOptions, 'value');
                $rawStart = trim((string) $this->shortTimeStart);
                $normalizedShortStart = preg_match('/^([01]\d|2[0-3]):([0-5]\d)/', $rawStart, $m) === 1
                    ? "{$m[1]}:{$m[2]}"
                    : '';

                if ($normalizedShortStart === '' || ! in_array($normalizedShortStart, $validOptionValues, true)) {
                    $normalizedShortStart = $validOptionValues[0] ?? '14:00';
                    $this->shortTimeStart = $normalizedShortStart;
                }

                $startTime = BookingSlot::normalizeTime($normalizedShortStart);
                $stayStart = CarbonImmutable::parse("{$inDate} {$startTime}", 'Asia/Manila');
                $stayEnd = $stayStart->addHours(24);
                $stayUnits = $availabilityService->getAvailableUnitsForStay($this->business, $stayStart, $stayEnd, PricingModel::ShortTime);
                $stayWindowLabel = 'Check-in '.$stayStart->format('M j, Y · h:i A');
            } elseif ($this->activeBookingMode === 'per_day') {
                $inDay = CarbonImmutable::parse($inDate, 'Asia/Manila')->startOfDay();
                $outDay = CarbonImmutable::parse($this->stayCheckOutDate ?: $inDay->addDay()->toDateString(), 'Asia/Manila')->startOfDay();
                if ($outDay->lessThanOrEqualTo($inDay)) {
                    $outDay = $inDay->addDay();
                }
                $this->stayCheckOutDate = $outDay->toDateString();
                $stayNights = max(1, (int) $inDay->diffInDays($outDay));
                $stayStart = CarbonImmutable::parse("{$inDate} {$this->business->normalizedCheckInTime()}", 'Asia/Manila');
                $stayEnd = CarbonImmutable::parse("{$outDay->toDateString()} {$this->business->normalizedCheckOutTime()}", 'Asia/Manila');
                $stayUnits = $availabilityService->getAvailableUnitsForStay($this->business, $stayStart, $stayEnd, PricingModel::PerDay);
                $stayWindowLabel = $stayStart->format('M j (h:i A)').' → '.$stayEnd->format('M j, Y (h:i A)')." · {$stayNights} ".($stayNights === 1 ? 'night' : 'nights');
            } elseif ($this->activeBookingMode === 'per_month') {
                $months = max(1, min(StayBookingService::MAX_PER_MONTH_DURATION, (int) $this->stayMonths));
                $this->stayMonths = $months;
                $inDay = CarbonImmutable::parse($inDate, 'Asia/Manila')->startOfDay();
                $outDay = $inDay->addMonthsNoOverflow($months);
                $stayStart = CarbonImmutable::parse("{$inDate} {$this->business->normalizedCheckInTime()}", 'Asia/Manila');
                $stayEnd = CarbonImmutable::parse("{$outDay->toDateString()} {$this->business->normalizedCheckOutTime()}", 'Asia/Manila');
                $stayUnits = $availabilityService->getAvailableUnitsForStay($this->business, $stayStart, $stayEnd, PricingModel::PerMonth);
                $stayWindowLabel = $stayStart->format('M j, Y').' → '.$stayEnd->format('M j, Y')." · {$months} ".($months === 1 ? 'month' : 'months');
            }

            $availableRoomTypes = $this->buildAvailableRoomTypes($stayUnits);
            if ($this->roomTypeFilter !== 'all' && ! collect($availableRoomTypes)->contains('value', $this->roomTypeFilter)) {
                $this->roomTypeFilter = 'all';
            }

            if ($this->roomTypeFilter !== 'all') {
                $stayUnits = collect($stayUnits)
                    ->where('room_type', $this->roomTypeFilter)
                    ->values()
                    ->all();
            }

            if ($this->selectedStayUnitId !== null) {
                $pickedUnit = collect($stayUnits)->firstWhere('id', $this->selectedStayUnitId);
                if ($pickedUnit === null) {
                    $this->selectedStayUnitId = null;
                    $this->selectedPackageId = null;
                } else {
                    if ($this->activeBookingMode === 'short_time') {
                        $pickedPkg = collect($pickedUnit['packages'] ?? [])->firstWhere('id', $this->selectedPackageId);
                        if ($pickedPkg !== null && ! empty($pickedPkg['available'])) {
                            $staySelectedSummary = [
                                'unit_name' => $pickedUnit['name'],
                                'detail' => $pickedPkg['label'].' · Out '.$pickedPkg['check_out_label'],
                                'total_amount' => (float) $pickedPkg['price'],
                                'formatted_total' => $pickedPkg['formatted_price'],
                                'is_free' => (float) $pickedPkg['price'] <= 0.0,
                            ];
                        } else {
                            $this->selectedStayUnitId = null;
                            $this->selectedPackageId = null;
                        }
                    } elseif (! empty($pickedUnit['available'])) {
                        $multiplier = $this->activeBookingMode === 'per_day' ? $stayNights : $this->stayMonths;
                        $unitWord = $this->activeBookingMode === 'per_day'
                            ? ($stayNights === 1 ? 'night' : 'nights')
                            : ($this->stayMonths === 1 ? 'month' : 'months');
                        $total = round(((float) $pickedUnit['rate']) * $multiplier, 2);
                        $staySelectedSummary = [
                            'unit_name' => $pickedUnit['name'],
                            'detail' => "{$stayWindowLabel}",
                            'breakdown' => "{$pickedUnit['formatted_rate']} × {$multiplier} {$unitWord}",
                            'total_amount' => $total,
                            'formatted_total' => $total <= 0 ? 'Free' : '₱'.number_format($total, 0),
                            'is_free' => $total <= 0.0,
                        ];
                    } else {
                        $this->selectedStayUnitId = null;
                        $this->selectedPackageId = null;
                    }
                }
            }
        }

        $hasFreeStayOption = collect($stayUnits)->contains(static function (array $u): bool {
            if (! empty($u['packages'])) {
                return collect($u['packages'])->contains(static fn (array $p): bool => (float) ($p['price'] ?? 0) <= 0.0);
            }

            return (float) ($u['rate'] ?? 0) <= 0.0;
        });
        $hasFreeUnit = $this->activeBookingMode === 'hourly' ? $hasFreeHourlyUnit : $hasFreeStayOption;
        $isStayFreeSelection = (bool) ($staySelectedSummary['is_free'] ?? false);
        $stayBookingBlocked = ! $this->business->isAcceptingPublicBookings()
            || (! $onlinePaymentReady && ! $isStayFreeSelection);

        return view('livewire.public.business-slot-booking', [
            'bookingModeTabs' => $bookingModeTabs,
            'stayUnits' => $stayUnits,
            'stayNights' => $stayNights,
            'stayWindowLabel' => $stayWindowLabel,
            'staySelectedSummary' => $staySelectedSummary,
            'shortTimeOptions' => $shortTimeOptions,
            'stayBookingBlocked' => $stayBookingBlocked,
            'showroomPhotos' => $filteredShowroomPhotos,
            'showroomTotalCount' => count($allShowroomPhotos),
            'showroomCategories' => $showroomCategories,
            'matrix' => $matrix,
            'matrixUnitsForFilter' => $matrixUnitsForFilter,
            'availableRoomTypes' => $availableRoomTypes,
            'visibleUnits' => $visibleUnits,
            'visibleTimes' => $visibleTimes,
            'selectedDetails' => $selectedDetails,
            'groupedSummary' => $groupedSummary,
            'selectedTotalAmount' => $selectedTotalAmount,
            'selectedConsumableCredit' => $selectedConsumableCredit,
            'selectedHoursLabel' => $selectedHoursLabel,
            'selectedHoursValue' => $selectedHoursValue,
            'isFreeSelection' => $isFreeSelection,
            'hasFreeUnit' => $hasFreeUnit,
            'acceptedMethods' => $publicMethods,
            'activePaymentMethod' => $activeMethodEnum,
            'selectedPaymentAccount' => $selectedPaymentAccount,
            'selectedPaymentQrUrl' => $selectedPaymentQrUrl,
            'onlinePaymentReady' => $onlinePaymentReady,
            'requiresQrHold' => $requiresQrHold,
            'isAutoConfirmMode' => (bool) $this->business->auto_confirm_bookings,
            'isPaused' => ! $this->business->isAcceptingPublicBookings(),
            'bookingBlocked' => ! $this->business->isAcceptingPublicBookings() || (! $onlinePaymentReady && ! $isFreeSelection && ! $hasFreeUnit),
            'dateStrip' => $dateStrip,
            'scheduleLayout' => $this->scheduleLayout,
            'timelineData' => $timelineData,
            'minDate' => $today->toDateString(),
            'maxDate' => $today->addDays($stayAdvanceDays)->toDateString(),
            'activeDateLabel' => $activeCarbon->format('D, M j, Y'),
            'canGoPrevious' => $activeCarbon->greaterThan($today),
            'canGoNext' => $activeCarbon->lessThan($today->addDays($stayAdvanceDays)),
            'rulesLines' => $rulesLines,
            'upcomingSessions' => $upcomingSessions,
            'activePromos' => $this->business->activePromos()->get(),
            'viewerCounts' => $viewerCounts,
            'anyHalfHourEnabled' => $anyHalfHourEnabled,
            'halfHourSampleUnit' => $halfHourSampleUnit,
        ])->layoutData([
            'themePreset' => $this->business->resolvedThemePreset(),
        ])->title("{$this->business->name} — Book {$this->business->unitLabelPlural()} | myreservation.space");
    }

    /**
     * @return array<int, array{key: string, label: string}>
     */
    private function resolveBookingModeTabs(): array
    {
        $enabled = $this->business->enabledBookingModes();
        $tabs = [];
        $hasHourly = false;

        foreach ($enabled as $mode) {
            if ($mode->usesHourlyGrid()) {
                if (! $hasHourly) {
                    $tabs[] = ['key' => 'hourly', 'label' => $mode === PricingModel::PerTableConsumable ? 'Table Slots' : 'Hourly Slots'];
                    $hasHourly = true;
                }
            } elseif ($mode === PricingModel::ShortTime) {
                $tabs[] = ['key' => 'short_time', 'label' => 'Short-Time'];
            } elseif ($mode === PricingModel::PerDay) {
                $tabs[] = ['key' => 'per_day', 'label' => 'Per Day / Night'];
            } elseif ($mode === PricingModel::PerMonth) {
                $tabs[] = ['key' => 'per_month', 'label' => 'Monthly'];
            }
        }

        return $tabs !== [] ? $tabs : [['key' => 'hourly', 'label' => 'Hourly Slots']];
    }

    /**
     * Build ordered room-type filter pills with unit counts for the active mode.
     *
     * @param  array<int, array<string, mixed>>  $units
     * @return array<int, array{value: string, label: string, count: int}>
     */
    private function buildAvailableRoomTypes(array $units): array
    {
        $counts = [];
        foreach ($units as $unit) {
            $typeValue = $unit['room_type'] ?? null;
            if (is_string($typeValue) && $typeValue !== '') {
                $counts[$typeValue] = ($counts[$typeValue] ?? 0) + 1;
            }
        }

        if ($counts === []) {
            return [];
        }

        $options = [];
        foreach (RoomType::cases() as $case) {
            if (isset($counts[$case->value])) {
                $options[] = [
                    'value' => $case->value,
                    'label' => $case->shortLabel(),
                    'count' => $counts[$case->value],
                ];
            }
        }

        return $options;
    }

    private function resolveViewerToken(): string
    {
        if ($this->viewerToken !== '') {
            return $this->viewerToken;
        }

        $token = session('myres.viewer_token');
        if (! is_string($token) || $token === '') {
            $token = (string) Str::uuid();
            session()->put('myres.viewer_token', $token);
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

    private function applyRequestedSchedule(SlotAvailabilityService $availabilityService): void
    {
        $rawTime = trim($this->requestedTime);
        if ($rawTime === '') {
            return;
        }

        if (in_array($rawTime, ['morning', 'afternoon', 'evening'], true)) {
            $this->periodFilter = $rawTime;

            return;
        }

        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $rawTime) !== 1) {
            $this->requestedTime = '';
            $this->requestedEnd = '';
            $this->requestedHours = 0;

            return;
        }

        $normalizedStart = BookingSlot::normalizeTime($rawTime);
        $rawEnd = trim($this->requestedEnd);
        $normalizedEnd = preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $rawEnd) === 1
            ? BookingSlot::normalizeTime($rawEnd)
            : null;
        $hours = ($this->requestedHours >= 1 && $this->requestedHours <= 8) ? $this->requestedHours : null;

        $startHour = (int) substr($normalizedStart, 0, 2);
        $startPeriod = $startHour < 12 ? 'morning' : ($startHour < 17 ? 'afternoon' : 'evening');

        if ($normalizedEnd !== null && BookingSlot::comparableEndTime($normalizedEnd) > $normalizedStart) {
            [$eh, $em] = array_map('intval', explode(':', BookingSlot::comparableEndTime($normalizedEnd)));
            $lastSlotStartHour = $em > 0 ? $eh : max($startHour, $eh - 1);
        } else {
            $lastSlotStartHour = $startHour + max(0, ($hours ?? 1) - 1);
        }

        $endPeriod = $lastSlotStartHour < 12 ? 'morning' : ($lastSlotStartHour < 17 ? 'afternoon' : 'evening');
        $this->periodFilter = $startPeriod === $endPeriod ? $startPeriod : 'all';

        if (! $this->business->isAcceptingPublicBookings() || ! $this->business->hasOnlinePaymentConfigured()) {
            return;
        }

        $match = $availabilityService->findFirstAvailableSlotsForRequest(
            $this->business,
            $this->date,
            $normalizedStart,
            $normalizedEnd,
            $hours,
            $this->requestedUnitId > 0 ? $this->requestedUnitId : null,
        );

        if ($match['matched']) {
            $matchedUnit = $this->business->activeUnits->firstWhere('id', $match['unit_id']);
            if ($this->roomTypeFilter !== 'all' && $matchedUnit?->room_type?->value !== $this->roomTypeFilter) {
                return;
            }
            $this->selectedSlots = $match['slot_keys'];
            $this->preselectedNotice = $match['capped_by_daily_limit']
                ? "Pre-selected {$match['unit_name']} ({$match['start_label']} – {$match['end_label']}). This venue allows up to {$match['daily_limit']} ".($match['daily_limit'] === 1 ? 'hr' : 'hrs').'/day per guest.'
                : "Pre-selected from your search: {$match['unit_name']} · {$match['start_label']} – {$match['end_label']}. Enter your name & mobile below to reserve, or tap slots to adjust.";
        } else {
            $this->preselectedNotice = 'Your searched time is no longer fully open — pick another open slot below or join the waitlist.';
        }
    }

    private function resolveValidDate(string $raw): string
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $maxDate = $today->addDays($this->business->effectiveAdvanceBookingDays());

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
