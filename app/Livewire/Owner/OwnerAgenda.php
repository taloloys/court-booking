<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentDenialReason;
use App\Enums\PricingModel;
use App\Enums\RefundStatus;
use App\Enums\StaffPermission;
use App\Enums\SubscriptionPaymentStatus;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\User;
use App\Services\BusinessPaymentSettingsService;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Services\StayBookingService;
use App\Services\WalkInBlockerService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class OwnerAgenda extends Component
{
    #[Locked]
    public Business $business;

    #[Url(except: '')]
    public string $date = '';

    public ?int $activeUnitId = null;

    public string $viewMode = 'timeline';

    public bool $walkInMode = false;

    public string $periodFilter = 'all';

    public ?string $inspectedSlotKey = null;

    public bool $hidePassedSlots = false;

    // Pre-expiry & Past-Due Grace Subscription Renewal Warning Modal & Drawer
    public bool $showRenewalForm = false;

    public bool $showBillingWarningModal = false;

    public bool $showModalRenewalForm = false;

    // Owner Move / Reschedule Modal
    public bool $showRescheduleModal = false;

    #[Locked]
    public ?int $rescheduleBookingId = null;

    public string $rescheduleBookingLabel = '';

    #[Locked]
    public int $rescheduleRequiredSlots = 1;

    #[Locked]
    public float $rescheduleBookingTotalAmount = 0.0;

    public string $rescheduleDate = '';

    public ?int $rescheduleUnitId = null;

    /** @var array<int, string> */
    public array $rescheduleStartTimes = [];

    public string $rescheduleReason = 'Schedule adjustment by business staff';

    public ?string $rescheduleError = null;

    // Unified Reject / Disapprove Booking Modal
    public bool $showDenialModal = false;

    #[Locked]
    public ?int $denialBookingId = null;

    #[Locked]
    public string $denialMode = 'reject';

    public string $denialBookingLabel = '';

    public string $denialReasonCode = 'payment_not_received';

    public string $denialCustomNote = '';

    // Owner Refund Resolution Modal
    public bool $showRefundModal = false;

    #[Locked]
    public ?int $refundBookingId = null;

    public string $refundBookingLabel = '';

    public string $refundCustomerReason = '';

    public string $refundNotes = '';

    // Consumable Credit & On-Site Spend Balance Modal
    public bool $showConsumableModal = false;

    #[Locked]
    public ?int $consumableBookingId = null;

    public string $consumableBookingLabel = '';

    #[Locked]
    public float $consumableCreditAmount = 0.0;

    public string $consumableActualSpend = '';

    public string $consumableNotes = '';

    public ?string $consumableError = null;

    // Extend Stay Modal (Owner-Only)
    public bool $showExtendStayModal = false;

    #[Locked]
    public ?int $extendBookingId = null;

    public string $extendBookingLabel = '';

    #[Locked]
    public string $extendBookingMode = 'per_day';

    public int $extendUnits = 1;

    public ?string $extendStayError = null;

    // Walk-In Stay Block Modal (Lodging Modes)
    public bool $showWalkInStayModal = false;

    public ?int $walkInStayUnitId = null;

    public string $walkInStayMode = 'per_day';

    public string $walkInStayStartDate = '';

    public string $walkInStayEndDate = '';

    public string $walkInStayStartTime = '14:00';

    public ?int $walkInStayPackageId = null;

    public int $walkInStayMonths = 1;

    public string $walkInStayGuestLabel = '';

    public ?string $walkInStayError = null;

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $actor = $this->authorizeOperationalAction();
        $this->date = $this->resolveValidDate($this->date);
        $this->activeUnitId = $this->business->activeUnits()->value('id');

        if ($this->business->hasLodgingModes() && ! $this->business->hasHourlyGridModes()) {
            $this->viewMode = 'stays';
        }

        if ($actor->canManageBusiness($this->business) && $this->business->needsRenewalPopup()) {
            $hasPendingRenewal = $this->business->subscriptionPayments()
                ->where('status', SubscriptionPaymentStatus::Pending->value)
                ->exists();

            if (! $hasPendingRenewal && session()->get($this->billingWarningSessionKey()) !== $this->billingWarningDismissalToken()) {
                $this->showBillingWarningModal = true;
            }
        }
    }

    public function selectDate(string $date): void
    {
        $this->date = $this->resolveValidDate($date);
        $this->inspectedSlotKey = null;
    }

    public function updatedDate(string $value): void
    {
        $this->date = $this->resolveValidDate($value);
        $this->inspectedSlotKey = null;
    }

    public function previousDate(): void
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $current = CarbonImmutable::parse($this->resolveValidDate($this->date), 'Asia/Manila')->startOfDay();

        if ($current->greaterThan($today)) {
            $this->date = $current->subDay()->toDateString();
        }
    }

    public function nextDate(): void
    {
        $maxDate = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDays($this->business->effectiveAdvanceBookingDays());
        $current = CarbonImmutable::parse($this->resolveValidDate($this->date), 'Asia/Manila')->startOfDay();

        if ($current->lessThan($maxDate)) {
            $this->date = $current->addDay()->toDateString();
        }
    }

    public function toggleHidePassedSlots(): void
    {
        $this->hidePassedSlots = ! $this->hidePassedSlots;
    }

    public function selectUnit(int $unitId): void
    {
        $this->activeUnitId = $unitId;
        $this->inspectedSlotKey = null;
    }

    public function inspectUnit(int $unitId): void
    {
        $this->activeUnitId = $unitId;
        $this->viewMode = 'grid';
        $this->inspectedSlotKey = null;
    }

    public function inspectUnitSlot(int $unitId, string $slotKey): void
    {
        $this->activeUnitId = $unitId;
        $this->inspectedSlotKey = $this->inspectedSlotKey === $slotKey ? null : $slotKey;
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['grid', 'timeline', 'week', 'stays'], true)) {
            $this->viewMode = $mode;
            $this->inspectedSlotKey = null;
        }
    }

    public function toggleWalkInMode(): void
    {
        $this->authorizeOperationalAction(StaffPermission::ManageWalkIns);
        $this->walkInMode = ! $this->walkInMode;
    }

    public function jumpToDayFromWeek(string $date): void
    {
        $this->date = $this->resolveValidDate($date);
        $this->viewMode = 'timeline';
        $this->inspectedSlotKey = null;
    }

    public function handleSlotTap(
        int $unitId,
        string $slotKey,
        SlotAvailabilityService $availabilityService,
        WalkInBlockerService $walkInService,
    ): void {
        $this->activeUnitId = $unitId;

        if (! $this->walkInMode) {
            $this->inspectedSlotKey = $this->inspectedSlotKey === $slotKey ? null : $slotKey;

            return;
        }

        $actor = $this->authorizeOperationalAction(StaffPermission::ManageWalkIns);
        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date);
        $unit = collect($matrix['units'])->firstWhere('id', $unitId);
        $slot = is_array($unit)
            ? collect($unit['slots'])->firstWhere('key', $slotKey)
            : null;

        if (! is_array($slot)) {
            $this->inspectedSlotKey = $slotKey;

            return;
        }

        $isEnded = (bool) ($slot['has_ended'] ?? $slot['is_past'] ?? false);
        if ($slot['status'] === 'available' && ! $isEnded) {
            $unitModel = BookableUnit::query()->where('business_id', $this->business->id)->findOrFail($unitId);
            try {
                $walkInService->blockSlot($actor, $unitModel, $this->date, (string) $slot['start_time']);
                $this->inspectedSlotKey = $slotKey;
                $this->dispatch('myres-toast', message: "Walk-in locked for {$unitModel->name} · {$slot['start_label']}.");
            } catch (\Throwable $e) {
                $this->dispatch('myres-toast', message: $e->getMessage());
            }

            return;
        }

        if ($slot['status'] === 'walk_in_blocked' && is_array($slot['active_booking'] ?? null)) {
            $booking = Booking::query()->where('business_id', $this->business->id)->find($slot['active_booking']['id']);
            if ($booking !== null) {
                try {
                    $walkInService->unblockSlot($actor, $booking);
                    $this->inspectedSlotKey = $slotKey;
                    $this->dispatch('myres-toast', message: "Released walk-in block on {$unit['name']} · {$slot['start_label']}.");
                } catch (\Throwable $e) {
                    $this->dispatch('myres-toast', message: $e->getMessage());
                }

                return;
            }
        }

        $this->inspectedSlotKey = $this->inspectedSlotKey === $slotKey ? null : $slotKey;
    }

    public function checkOutBooking(int $bookingId, StayBookingService $stayService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::CheckIn);

        $booking = Booking::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($bookingId);

        try {
            $checkedOut = $stayService->checkOut($actor, $booking, releaseRemainingSlots: true);
            $this->inspectedSlotKey = null;
            $this->dispatch('myres-toast', message: "Checked out {$checkedOut->customer_name} ({$checkedOut->booking_code}). Room locks released.");
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function openExtendStayModal(int $bookingId): void
    {
        $this->authorizeOwnerFinancialAction();
        $this->extendStayError = null;

        $booking = Booking::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($bookingId);

        $this->extendBookingId = $booking->id;
        $this->extendBookingLabel = "{$booking->customer_name} ({$booking->booking_code})";
        $this->extendBookingMode = ($booking->booking_mode ?? PricingModel::PerDay)->value;
        $this->extendUnits = 1;
        $this->showExtendStayModal = true;
    }

    public function closeExtendStayModal(): void
    {
        $this->showExtendStayModal = false;
        $this->extendBookingId = null;
        $this->extendStayError = null;
    }

    public function submitExtendStay(StayBookingService $stayService): void
    {
        $actor = $this->authorizeOwnerFinancialAction();
        $this->extendStayError = null;

        if ($this->extendBookingId === null) {
            return;
        }

        $booking = Booking::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($this->extendBookingId);

        try {
            $updated = $stayService->extendStay($actor, $booking, max(1, (int) $this->extendUnits));
            $this->closeExtendStayModal();
            $this->dispatch('myres-toast', message: "Extended {$updated->customer_name}'s stay to ".$updated->check_out_at?->timezone('Asia/Manila')->format('M j, Y · h:i A').'.');
        } catch (\Throwable $e) {
            $this->extendStayError = $e->getMessage();
        }
    }

    public function openWalkInStayModal(): void
    {
        $this->authorizeOperationalAction(StaffPermission::ManageWalkIns);
        $this->walkInStayError = null;

        $firstUnit = $this->business->activeUnits()->with('activeRatePackages')->first();
        $this->walkInStayUnitId = $firstUnit?->id;
        $this->walkInStayMode = $this->business->supportsBookingMode(PricingModel::PerDay)
            ? PricingModel::PerDay->value
            : ($this->business->supportsBookingMode(PricingModel::ShortTime)
                ? PricingModel::ShortTime->value
                : PricingModel::PerMonth->value);
        $this->walkInStayStartDate = $this->date;
        $this->walkInStayEndDate = CarbonImmutable::parse($this->date, 'Asia/Manila')->addDay()->toDateString();
        $this->walkInStayStartTime = CarbonImmutable::now('Asia/Manila')->format('H:00');
        $this->walkInStayPackageId = $firstUnit?->activeRatePackages->first()?->id;
        $this->walkInStayMonths = 1;
        $this->walkInStayGuestLabel = '';
        $this->showWalkInStayModal = true;
    }

    public function closeWalkInStayModal(): void
    {
        $this->showWalkInStayModal = false;
        $this->walkInStayError = null;
    }

    public function submitWalkInStay(StayBookingService $stayService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::ManageWalkIns);
        $this->walkInStayError = null;

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->where('is_active', true)
            ->find($this->walkInStayUnitId);

        if ($unit === null) {
            $this->walkInStayError = 'Select an active '.$this->business->unit_label.'.';

            return;
        }

        $mode = PricingModel::tryFrom($this->walkInStayMode);
        if ($mode === null || ! $mode->isLodging()) {
            $this->walkInStayError = 'Select a valid stay mode.';

            return;
        }

        try {
            $booking = $stayService->walkInBlockStay(
                actor: $actor,
                unit: $unit,
                mode: $mode,
                params: [
                    'date' => $this->walkInStayStartDate,
                    'start_time' => $this->walkInStayStartTime,
                    'package_id' => $this->walkInStayPackageId,
                    'check_in_date' => $this->walkInStayStartDate,
                    'check_out_date' => $this->walkInStayEndDate,
                    'move_in_date' => $this->walkInStayStartDate,
                    'months' => $this->walkInStayMonths,
                ],
                guestLabel: $this->walkInStayGuestLabel,
            );
            $this->closeWalkInStayModal();
            $this->dispatch('myres-toast', message: "Walk-in stay locked on {$unit->name} ({$booking->booking_code}).");
        } catch (\Throwable $e) {
            $this->walkInStayError = $e->getMessage();
        }
    }

    public function setPeriodFilter(string $period): void
    {
        if (in_array($period, ['all', 'morning', 'afternoon', 'evening'], true)) {
            $this->periodFilter = $period;
        }
    }

    public function inspectSlot(string $slotKey): void
    {
        $this->inspectedSlotKey = $this->inspectedSlotKey === $slotKey ? null : $slotKey;
    }

    public function closeSlotDrawer(): void
    {
        $this->inspectedSlotKey = null;
    }

    public function toggleRenewalForm(): void
    {
        $this->authorizeOwnerFinancialAction();
        $this->showRenewalForm = ! $this->showRenewalForm;
        if ($this->showRenewalForm) {
            $this->showBillingWarningModal = false;
            $this->showModalRenewalForm = false;
        }
    }

    public function openModalRenewalForm(): void
    {
        $this->authorizeOwnerFinancialAction();
        $this->showRenewalForm = false;
        $this->showBillingWarningModal = true;
        $this->showModalRenewalForm = true;
    }

    public function dismissBillingWarningModal(): void
    {
        if (! $this->showBillingWarningModal) {
            return;
        }

        $this->showBillingWarningModal = false;
        $this->showModalRenewalForm = false;
        session()->put($this->billingWarningSessionKey(), $this->billingWarningDismissalToken());
    }

    #[On('subscription-renewal-submitted')]
    public function handleSubscriptionRenewalSubmitted(): void
    {
        $this->showRenewalForm = false;
        session()->put($this->billingWarningSessionKey(), $this->billingWarningDismissalToken());
    }

    public function blockWalkIn(int $unitId, string $startTime, WalkInBlockerService $walkInService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::ManageWalkIns);
        $unit = BookableUnit::query()->where('business_id', $this->business->id)->findOrFail($unitId);

        try {
            $walkInService->blockSlot($actor, $unit, $this->date, $startTime);
            $this->dispatch('myres-toast', message: "Walk-in locked for {$unit->name}.");
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function unblockWalkIn(int $bookingId, WalkInBlockerService $walkInService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::ManageWalkIns);
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $walkInService->unblockSlot($actor, $booking);
            $this->dispatch('myres-toast', message: 'Walk-in block released.');
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function toggleAutoConfirmMode(BusinessPaymentSettingsService $paymentSettingsService): void
    {
        $actor = $this->authorizeOwnerFinancialAction();
        $nextState = ! (bool) $this->business->auto_confirm_bookings;

        $this->business = $paymentSettingsService->setAutoConfirm($actor, $this->business, $nextState);

        $modeLabel = $this->business->auto_confirm_bookings
            ? 'Auto-Confirm (unlocks QR upon proof)'
            : 'Manual Verification (owner/staff approval required)';

        $this->dispatch('myres-toast', message: "Switched to {$modeLabel}.");
    }

    public function approvePayment(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::VerifyQrPayments);
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->approvePendingBooking($actor, $booking);
            $this->dispatch('myres-toast', message: "Approved payment & confirmed {$booking->booking_code}.");
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function openRejectModal(int $bookingId): void
    {
        $this->authorizeOperationalAction(StaffPermission::VerifyQrPayments);
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        $this->denialBookingId = $booking->id;
        $this->denialMode = 'reject';
        $this->denialBookingLabel = "{$booking->customer_name} ({$booking->booking_code})";
        $this->denialReasonCode = PaymentDenialReason::PaymentNotReceived->value;
        $this->denialCustomNote = '';
        $this->resetValidation(['denialReasonCode', 'denialCustomNote']);
        $this->showDenialModal = true;
    }

    public function rejectPayment(int $bookingId): void
    {
        $this->openRejectModal($bookingId);
    }

    public function checkInBooking(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::CheckIn);
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->checkIn($actor, $booking);
            $this->dispatch('myres-toast', message: "Checked in {$booking->customer_name}.");
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function markNoShow(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::MarkNoShow);
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->cancelOrMarkNoShow(
                $booking,
                $actor,
                BookingStatus::NoShow,
                "Marked No-Show by {$actor->role->label()}",
            );
            $this->dispatch('myres-toast', message: 'Marked No-Show and released slot.');
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function openRescheduleModal(int $bookingId): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::RescheduleBookings);
        $booking = Booking::query()
            ->with('slots.bookableUnit')
            ->where('business_id', $this->business->id)
            ->findOrFail($bookingId);

        $firstSlot = $booking->slots->first();
        $this->rescheduleBookingId = $booking->id;
        $this->rescheduleBookingLabel = "{$booking->customer_name} ({$booking->booking_code})";
        $this->rescheduleRequiredSlots = max(1, $booking->slots->count());
        $this->rescheduleBookingTotalAmount = (float) $booking->total_amount;
        $this->rescheduleDate = $this->resolveValidDate($firstSlot?->date?->toDateString() ?? $this->date);
        $this->rescheduleUnitId = $firstSlot?->bookable_unit_id ?? $this->business->activeUnits()->value('id');
        $this->rescheduleStartTimes = [];
        $this->rescheduleReason = "Schedule adjustment by {$actor->role->label()}";
        $this->rescheduleError = null;
        $this->showRescheduleModal = true;
    }

    public function closeRescheduleModal(): void
    {
        $this->showRescheduleModal = false;
        $this->rescheduleBookingId = null;
        $this->rescheduleBookingTotalAmount = 0.0;
        $this->rescheduleStartTimes = [];
        $this->rescheduleError = null;
    }

    public function updatedRescheduleDate(): void
    {
        $this->rescheduleDate = $this->resolveValidDate($this->rescheduleDate);
        $this->rescheduleStartTimes = [];
    }

    public function updatedRescheduleUnitId(): void
    {
        $this->rescheduleStartTimes = [];
    }

    public function toggleRescheduleTime(string $startTime): void
    {
        if (in_array($startTime, $this->rescheduleStartTimes, true)) {
            $this->rescheduleStartTimes = array_values(array_diff($this->rescheduleStartTimes, [$startTime]));

            return;
        }

        if ($this->rescheduleRequiredSlots === 1) {
            $this->rescheduleStartTimes = [$startTime];

            return;
        }

        if (count($this->rescheduleStartTimes) >= $this->rescheduleRequiredSlots) {
            array_shift($this->rescheduleStartTimes);
        }

        $this->rescheduleStartTimes[] = $startTime;
    }

    public function confirmOwnerReschedule(SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::RescheduleBookings);
        $this->rescheduleError = null;

        if ($this->rescheduleBookingId === null || $this->rescheduleUnitId === null || $this->rescheduleStartTimes === []) {
            $this->rescheduleError = 'Choose a target date, resource, and available time slot(s).';

            return;
        }

        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($this->rescheduleBookingId);
        $unit = BookableUnit::query()->where('business_id', $this->business->id)->findOrFail($this->rescheduleUnitId);

        try {
            $bookingService->rescheduleBooking(
                booking: $booking,
                targetUnit: $unit,
                targetDate: $this->rescheduleDate,
                targetStartTimes: $this->rescheduleStartTimes,
                actor: $actor,
                reason: $this->rescheduleReason,
            );
            $this->closeRescheduleModal();
            $this->dispatch('myres-toast', message: "Moved {$booking->booking_code} to {$unit->name} on {$this->rescheduleDate}.");
        } catch (\Throwable $e) {
            $this->rescheduleError = $e->getMessage();
        }
    }

    public function openDisapproveModal(int $bookingId): void
    {
        $this->authorizeOwnerFinancialAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        $this->denialBookingId = $booking->id;
        $this->denialMode = 'disapprove';
        $this->denialBookingLabel = "{$booking->customer_name} ({$booking->booking_code})";
        $this->denialReasonCode = PaymentDenialReason::InvalidReceipt->value;
        $this->denialCustomNote = '';
        $this->resetValidation(['denialReasonCode', 'denialCustomNote']);
        $this->showDenialModal = true;
    }

    public function closeDenialModal(): void
    {
        $this->showDenialModal = false;
        $this->denialBookingId = null;
        $this->denialCustomNote = '';
        $this->resetValidation(['denialReasonCode', 'denialCustomNote']);
    }

    public function closeDisapproveModal(): void
    {
        $this->closeDenialModal();
    }

    public function confirmDenial(SlotBookingService $bookingService): void
    {
        $actor = $this->denialMode === 'disapprove'
            ? $this->authorizeOwnerFinancialAction()
            : $this->authorizeOperationalAction(StaffPermission::VerifyQrPayments);

        if ($this->denialBookingId === null) {
            return;
        }

        $reasonValues = array_map(static fn (PaymentDenialReason $r): string => $r->value, PaymentDenialReason::cases());
        $isOther = $this->denialReasonCode === PaymentDenialReason::Other->value;

        $this->validate([
            'denialReasonCode' => ['required', 'string', 'in:'.implode(',', $reasonValues)],
            'denialCustomNote' => $isOther
                ? ['required', 'string', 'min:4', 'max:255']
                : ['nullable', 'string', 'max:255'],
        ], [
            'denialCustomNote.required' => 'Please enter a custom reason when selecting Other.',
            'denialCustomNote.min' => 'Custom reason must be at least 4 characters.',
        ]);

        $reasonEnum = PaymentDenialReason::from($this->denialReasonCode);
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($this->denialBookingId);

        try {
            if ($this->denialMode === 'disapprove') {
                $bookingService->disapproveConfirmedBooking($actor, $booking, $reasonEnum, $this->denialCustomNote);
                $this->dispatch('myres-toast', message: "Disapproved {$booking->booking_code} and released slot.");
            } else {
                $bookingService->rejectPendingBooking($actor, $booking, $reasonEnum, $this->denialCustomNote);
                $this->dispatch('myres-toast', message: "Rejected hold {$booking->booking_code} and released slot.");
            }

            $this->closeDenialModal();
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function openRefundModal(int $bookingId): void
    {
        $this->authorizeOwnerFinancialAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        $this->refundBookingId = $booking->id;
        $this->refundBookingLabel = "{$booking->customer_name} · {$booking->booking_code} · {$booking->formattedTotalAmount()}";
        $this->refundCustomerReason = (string) ($booking->refund_reason ?? '');
        $this->refundNotes = '';
        $this->showRefundModal = true;
    }

    public function closeRefundModal(): void
    {
        $this->showRefundModal = false;
        $this->refundBookingId = null;
        $this->refundNotes = '';
    }

    public function approveRefundRequest(SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOwnerFinancialAction();

        if ($this->refundBookingId === null) {
            return;
        }

        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($this->refundBookingId);

        try {
            $bookingService->resolveRefund($actor, $booking, RefundStatus::Approved, $this->refundNotes ?: 'Refund processed directly by business owner');
            $this->closeRefundModal();
            $this->dispatch('myres-toast', message: "Marked {$booking->booking_code} as Refunded.");
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function rejectRefundRequest(SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOwnerFinancialAction();

        if ($this->refundBookingId === null) {
            return;
        }

        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($this->refundBookingId);

        try {
            $bookingService->resolveRefund($actor, $booking, RefundStatus::Rejected, $this->refundNotes ?: 'Refund request declined by business owner');
            $this->closeRefundModal();
            $this->dispatch('myres-toast', message: "Declined refund request for {$booking->booking_code}.");
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function openConsumableModal(int $bookingId): void
    {
        $this->authorizeOperationalAction(StaffPermission::CheckIn);

        $booking = Booking::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($bookingId);

        $this->consumableBookingId = $booking->id;
        $this->consumableBookingLabel = "{$booking->customer_name} ({$booking->booking_code})";
        $this->consumableCreditAmount = (float) $booking->consumable_credit;
        $this->consumableActualSpend = $booking->actual_spend_amount !== null
            ? (string) (float) $booking->actual_spend_amount
            : '';
        $this->consumableNotes = (string) ($booking->consumable_notes ?? '');
        $this->consumableError = null;
        $this->resetValidation(['consumableActualSpend', 'consumableNotes']);
        $this->showConsumableModal = true;
    }

    public function closeConsumableModal(): void
    {
        $this->showConsumableModal = false;
        $this->consumableBookingId = null;
        $this->consumableActualSpend = '';
        $this->consumableNotes = '';
        $this->consumableError = null;
    }

    public function saveConsumableSpend(SlotBookingService $bookingService, bool $markSettled = false): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::CheckIn);
        $this->consumableError = null;

        if ($this->consumableBookingId === null) {
            return;
        }

        $this->validate([
            'consumableActualSpend' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'consumableNotes' => ['nullable', 'string', 'max:255'],
        ], [
            'consumableActualSpend.required' => 'Enter the customer\'s total orders / spend amount (e.g. 450).',
        ]);

        $booking = Booking::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($this->consumableBookingId);

        try {
            $updated = $bookingService->recordConsumableSpend(
                actor: $actor,
                booking: $booking,
                actualSpend: (float) $this->consumableActualSpend,
                notes: $this->consumableNotes,
                markSettled: $markSettled,
            );

            $balanceFmt = '₱'.number_format($updated->consumable_balance_due, 0);
            $spendFmt = '₱'.number_format((float) $updated->actual_spend_amount, 0);
            $creditFmt = '₱'.number_format($updated->consumable_credit, 0);

            $this->closeConsumableModal();
            $this->dispatch(
                'myres-toast',
                message: $markSettled
                    ? "Settled {$updated->customer_name}: {$spendFmt} − {$creditFmt} consumable = {$balanceFmt} paid."
                    : "Updated bill: {$spendFmt} − {$creditFmt} consumable = {$balanceFmt} remaining balance.",
            );
        } catch (\Throwable $e) {
            $this->consumableError = $e->getMessage();
        }
    }

    public function promoteWaitlist(int $unitId, string $startTime, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOperationalAction(StaffPermission::ManageWaitlists);
        $unit = BookableUnit::query()->where('business_id', $this->business->id)->findOrFail($unitId);

        try {
            $promoted = $bookingService->promoteNextInQueue($actor, $unit, $this->date, $startTime);
            $this->dispatch('myres-toast', message: "Promoted #1 {$promoted->customer_name} to payment hold!");
        } catch (\Throwable $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function render(SlotAvailabilityService $availabilityService): View
    {
        $actor = $this->authorizeOperationalAction();
        $canManageBusiness = $actor->canManageBusiness($this->business->id);
        $canCheckIn = $actor->hasStaffPermission(StaffPermission::CheckIn);
        $canManageWalkIns = $actor->hasStaffPermission(StaffPermission::ManageWalkIns);
        $canManageWaitlists = $actor->hasStaffPermission(StaffPermission::ManageWaitlists);
        $canReschedule = $actor->hasStaffPermission(StaffPermission::RescheduleBookings);
        $canMarkNoShow = $actor->hasStaffPermission(StaffPermission::MarkNoShow);
        $canVerifyQrPayments = $actor->hasStaffPermission(StaffPermission::VerifyQrPayments);
        $canHostOpenPlay = $actor->hasStaffPermission(StaffPermission::HostOpenPlay);

        if (! $canManageBusiness) {
            $this->showRenewalForm = false;
            $this->showRefundModal = false;
            if ($this->denialMode === 'disapprove') {
                $this->showDenialModal = false;
            }
        }

        if (! $canVerifyQrPayments && $this->denialMode === 'reject') {
            $this->showDenialModal = false;
        }

        $this->business->refresh();
        $this->date = $this->resolveValidDate($this->date);
        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date);
        $units = $matrix['units'];

        $activeUnit = collect($units)->firstWhere('id', $this->activeUnitId) ?? ($units[0] ?? null);
        if ($activeUnit !== null) {
            $this->activeUnitId = $activeUnit['id'];
        }

        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $minDate = $today->toDateString();
        $maxDate = $today->addDays(14)->toDateString();
        $tomorrowDate = $today->addDay()->toDateString();
        $selectedCarbon = CarbonImmutable::parse($this->date, 'Asia/Manila')->startOfDay();
        $canGoPrevious = $selectedCarbon->greaterThan($today);
        $canGoNext = $selectedCarbon->lessThan($today->addDays(14));
        $selectedDateLabel = $selectedCarbon->isSameDay($today)
            ? 'Today · '.$selectedCarbon->format('D, M j, Y')
            : ($selectedCarbon->isSameDay($today->addDay())
                ? 'Tomorrow · '.$selectedCarbon->format('D, M j, Y')
                : $selectedCarbon->format('D, M j, Y'));

        $dateStrip = [];
        for ($i = 0; $i < 5; $i++) {
            $day = $today->addDays($i);
            $dateStrip[] = [
                'value' => $day->toDateString(),
                'label' => match ($i) {
                    0 => 'Today · '.$day->format('M j'),
                    1 => 'Tomorrow · '.$day->format('M j'),
                    default => $day->format('D · M j'),
                },
            ];
        }

        $pendingVerificationsByBooking = [];
        $promotableQueues = [];
        $awaitingCheckInByBooking = [];
        $bookedCount = 0;
        $checkedInCount = 0;
        $queueCount = 0;
        $walkInCount = 0;
        $totalOpenSlots = 0;

        foreach ($units as $unit) {
            $totalOpenSlots += (int) ($unit['open_count'] ?? 0);
            foreach ($unit['slots'] as $slot) {
                $queueCount += $slot['waitlist_count'];

                if ($slot['status'] === 'walk_in_blocked') {
                    $walkInCount++;
                } elseif ($slot['status'] === 'pending_verification' && $slot['active_booking']) {
                    $bId = (int) $slot['active_booking']['id'];
                    if (! isset($pendingVerificationsByBooking[$bId])) {
                        $pendingVerificationsByBooking[$bId] = [
                            'unit_name' => $unit['name'],
                            'slot' => $slot,
                            'booking' => $slot['active_booking'],
                            'slot_count' => 1,
                        ];
                    } else {
                        $pendingVerificationsByBooking[$bId]['slot_count']++;
                    }
                } elseif ($slot['status'] === 'booked' && $slot['active_booking']) {
                    $bookedCount++;
                    if ($slot['active_booking']['status'] === BookingStatus::CheckedIn->value) {
                        $checkedInCount++;
                    } elseif ($slot['active_booking']['status'] === BookingStatus::Confirmed->value) {
                        $bId = (int) $slot['active_booking']['id'];
                        if (! isset($awaitingCheckInByBooking[$bId])) {
                            $awaitingCheckInByBooking[$bId] = [
                                'unit_name' => $unit['name'],
                                'slot' => $slot,
                                'booking' => $slot['active_booking'],
                                'slot_count' => 1,
                            ];
                        } else {
                            $awaitingCheckInByBooking[$bId]['slot_count']++;
                        }
                    }
                } elseif ($slot['status'] === 'available' && ! ($slot['has_ended'] ?? $slot['is_past']) && $slot['waitlist_count'] > 0) {
                    $promotableQueues[] = [
                        'unit_id' => $unit['id'],
                        'unit_name' => $unit['name'],
                        'slot' => $slot,
                        'next' => $slot['waitlist'][0],
                    ];
                }
            }
        }

        // Include Open Play participant QR holds (which have no booking_slots rows)
        if ($canVerifyQrPayments) {
            $openPlayPendingBookings = Booking::query()
                ->with('groupSessionRegistrations.session')
                ->where('business_id', $this->business->id)
                ->where('booking_type', BookingType::GroupSession->value)
                ->whereHas('groupSessionRegistrations')
                ->where('status', BookingStatus::PendingVerification->value)
                ->orderBy('created_at')
                ->get();

            foreach ($openPlayPendingBookings as $opBooking) {
                if (isset($pendingVerificationsByBooking[$opBooking->id])) {
                    continue;
                }
                $opReg = $opBooking->groupSessionRegistrations->first();
                $opSession = $opReg?->session;
                $opStartLabel = $opSession !== null
                    ? CarbonImmutable::parse((string) $opSession->start_time)->format('h:i A')
                    : ($opBooking->created_at?->timezone('Asia/Manila')->format('M j, h:i A') ?? 'Session');

                $pendingVerificationsByBooking[$opBooking->id] = [
                    'unit_name' => $opSession?->title ?? ($this->business->session_label ?: 'Open Play'),
                    'slot' => [
                        'start_label' => $opStartLabel,
                        'date' => $opSession?->session_date?->toDateString() ?? $this->date,
                    ],
                    'booking' => [
                        'id' => $opBooking->id,
                        'booking_code' => $opBooking->booking_code,
                        'customer_name' => $opBooking->customer_name,
                        'special_instructions' => $opBooking->special_instructions,
                        'payment_proof_note' => $opBooking->payment_proof_note,
                        'has_payment_proof' => is_string($opBooking->payment_proof_path) && $opBooking->payment_proof_path !== '',
                    ],
                    'slot_count' => 1,
                ];
            }
        }

        $pendingVerifications = array_values($pendingVerificationsByBooking);
        $awaitingCheckIn = array_values($awaitingCheckInByBooking);

        $passedSlotCount = $activeUnit !== null
            ? collect($activeUnit['slots'])->where('is_past', true)->count()
            : 0;

        $pendingRefundRequests = $canManageBusiness
            ? Booking::query()
                ->with('slots.bookableUnit')
                ->where('business_id', $this->business->id)
                ->where('refund_status', RefundStatus::Requested->value)
                ->latest('refund_requested_at')
                ->limit(10)
                ->get()
            : collect();

        $rescheduleDateOptions = [];
        $availableRescheduleSlots = [];
        $rescheduleUnits = $units;
        if ($this->showRescheduleModal && $canReschedule) {
            $rescheduleBookingModel = $this->rescheduleBookingId !== null
                ? Booking::query()
                    ->where('business_id', $this->business->id)
                    ->with('slots')
                    ->find($this->rescheduleBookingId)
                : null;
            $firstReschedSlot = $rescheduleBookingModel?->slots->first();
            $isRescheduleHalfHour = $firstReschedSlot !== null
                && BookingSlot::durationMinutesBetween((string) $firstReschedSlot->start_time, (string) $firstReschedSlot->end_time) === 30;

            if ($actor->isBusinessStaff()) {
                $rescheduleUnits = array_values(array_filter(
                    $units,
                    function (array $u) use ($isRescheduleHalfHour): bool {
                        if ($isRescheduleHalfHour && empty($u['allow_half_hour'])) {
                            return false;
                        }

                        $isConsumableUnit = (bool) ($u['is_consumable'] ?? false);
                        $expectedCost = $isConsumableUnit
                            ? (float) $u['rate']
                            : (($isRescheduleHalfHour ? (float) ($u['half_hour_rate'] ?? $u['rate']) : (float) $u['rate']) * max(1, $this->rescheduleRequiredSlots));

                        return round($expectedCost, 2) === round($this->rescheduleBookingTotalAmount, 2);
                    },
                ));
            } elseif ($isRescheduleHalfHour) {
                $rescheduleUnits = array_values(array_filter(
                    $units,
                    static fn (array $u): bool => ! empty($u['allow_half_hour']),
                ));
            }

            for ($i = 0; $i < 15; $i++) {
                $d = $today->addDays($i);
                $rescheduleDateOptions[] = [
                    'value' => $d->toDateString(),
                    'label' => $i === 0 ? 'Today · '.$d->format('M j') : ($i === 1 ? 'Tomorrow · '.$d->format('M j') : $d->format('D · M j, Y')),
                ];
            }

            $resolvedRescheduleDate = $this->resolveValidDate($this->rescheduleDate);
            $reschedMatrix = $resolvedRescheduleDate === $this->date
                ? $matrix
                : $availabilityService->getDailyMatrix($this->business, $resolvedRescheduleDate);
            $targetUnitMatrix = collect($reschedMatrix['units'])->firstWhere('id', (int) $this->rescheduleUnitId);
            if (is_array($targetUnitMatrix)) {
                $candidateSlots = $isRescheduleHalfHour
                    ? ($targetUnitMatrix['half_hour_slots'] ?? [])
                    : ($targetUnitMatrix['slots'] ?? []);
                foreach ($candidateSlots as $slot) {
                    $isOwned = ($slot['active_booking']['id'] ?? null) === $this->rescheduleBookingId;
                    if (! $slot['is_past'] && ($slot['status'] === 'available' || $isOwned)) {
                        $availableRescheduleSlots[] = [
                            'start_time' => $slot['start_time'],
                            'label' => "{$slot['start_label']} – {$slot['end_label']}",
                            'is_current' => $isOwned,
                        ];
                    }
                }
            }
        }

        $isPastDueGrace = $canManageBusiness && $this->business->isInGracePeriod();
        $isExpiringSoon = $canManageBusiness && ! $isPastDueGrace && $this->business->isExpiringSoon(7);
        $renewalExpiryDate = $canManageBusiness ? $this->business->renewalExpiryDate() : null;
        $graceCutoffDate = $isPastDueGrace ? $this->business->gracePeriodEndsAt() : null;
        $hasPendingRenewalPayment = ($isPastDueGrace || $isExpiringSoon)
            && $this->business->subscriptionPayments()
                ->where('status', SubscriptionPaymentStatus::Pending->value)
                ->exists();

        $attentionTotal = ($canVerifyQrPayments ? count($pendingVerifications) : 0)
            + ($canManageWaitlists ? count($promotableQueues) : 0)
            + ($canCheckIn ? count($awaitingCheckIn) : 0)
            + ($canManageBusiness ? $pendingRefundRequests->count() : 0);

        if (! $canManageWalkIns) {
            $this->walkInMode = false;
        }

        $hasLodgingModes = $this->business->hasLodgingModes();
        $lodgingAgenda = $hasLodgingModes
            ? $availabilityService->getLodgingAgenda($this->business, $this->date)
            : null;
        $walkInStayUnits = $this->showWalkInStayModal
            ? $this->business->activeUnits()->with('activeRatePackages')->get()
            : collect();

        $inspectedSlot = null;
        $inspectedUnit = null;
        if ($this->inspectedSlotKey !== null) {
            foreach ($units as $candidateUnit) {
                $matched = collect($candidateUnit['slots'])->firstWhere('key', $this->inspectedSlotKey);
                if (is_array($matched)) {
                    $inspectedSlot = $matched;
                    $inspectedUnit = $candidateUnit;
                    break;
                }
            }
        }

        $timelineData = $this->viewMode === 'timeline'
            ? $availabilityService->buildMergedTimelineColumns($matrix, $this->periodFilter, $this->hidePassedSlots)
            : null;

        $weekSummary = $this->viewMode === 'week'
            ? $availabilityService->getWeekOccupancySummary($this->business, $today->toDateString(), 7)
            : [];

        return view('livewire.owner.owner-agenda', [
            'hasLodgingModes' => $hasLodgingModes,
            'lodgingAgenda' => $lodgingAgenda,
            'walkInStayUnits' => $walkInStayUnits,
            'matrix' => $matrix,
            'units' => $units,
            'activeUnit' => $activeUnit,
            'inspectedSlot' => $inspectedSlot,
            'inspectedUnit' => $inspectedUnit,
            'timelineData' => $timelineData,
            'weekSummary' => $weekSummary,
            'dateStrip' => $dateStrip,
            'minDate' => $minDate,
            'maxDate' => $maxDate,
            'todayDate' => $minDate,
            'tomorrowDate' => $tomorrowDate,
            'canGoPrevious' => $canGoPrevious,
            'canGoNext' => $canGoNext,
            'selectedDateLabel' => $selectedDateLabel,
            'passedSlotCount' => $passedSlotCount,
            'pendingVerifications' => $pendingVerifications,
            'promotableQueues' => $promotableQueues,
            'awaitingCheckIn' => $awaitingCheckIn,
            'pendingRefundRequests' => $pendingRefundRequests,
            'attentionTotal' => $attentionTotal,
            'totalOpenSlots' => $totalOpenSlots,
            'bookedCount' => $bookedCount,
            'checkedInCount' => $checkedInCount,
            'queueCount' => $queueCount,
            'walkInCount' => $walkInCount,
            'isPastDueGrace' => $isPastDueGrace,
            'graceDaysRemaining' => $isPastDueGrace ? ($this->business->graceDaysRemaining() ?? 1) : null,
            'daysOverdue' => $isPastDueGrace ? $this->business->daysOverdue() : 0,
            'graceCutoffLabel' => $graceCutoffDate?->timezone('Asia/Manila')->format('M j, Y'),
            'hasPendingRenewalPayment' => $hasPendingRenewalPayment,
            'isExpiringSoon' => $isExpiringSoon,
            'daysUntilExpiry' => $canManageBusiness ? $this->business->daysUntilRenewalExpiry() : null,
            'renewalExpiryLabel' => $renewalExpiryDate?->timezone('Asia/Manila')->format('M j, Y'),
            'rescheduleDateOptions' => $rescheduleDateOptions,
            'rescheduleUnits' => $rescheduleUnits,
            'availableRescheduleSlots' => $availableRescheduleSlots,
            'canManageBusiness' => $canManageBusiness,
            'canCheckIn' => $canCheckIn,
            'canManageWalkIns' => $canManageWalkIns,
            'canManageWaitlists' => $canManageWaitlists,
            'canReschedule' => $canReschedule,
            'canMarkNoShow' => $canMarkNoShow,
            'canVerifyQrPayments' => $canVerifyQrPayments,
            'canHostOpenPlay' => $canHostOpenPlay,
            'anyModalOpen' => $this->showRescheduleModal
                || $this->showDenialModal
                || $this->showRefundModal
                || $this->showConsumableModal
                || $this->showExtendStayModal
                || $this->showWalkInStayModal
                || $this->showBillingWarningModal
                || $this->showRenewalForm,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Today's Agenda — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $canManageBusiness ? $this->business->subscriptionBadgeText() : null,
        ]);
    }

    private function resolveBusiness(): Business
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Business::query()->firstOrFail();
        }

        if ($user->business === null) {
            abort(403, 'No business is assigned to this account.');
        }

        return $user->business;
    }

    private function authorizeOperationalAction(?StaffPermission $permission = null): User
    {
        /** @var User|null $user */
        $user = auth()->user()?->fresh();
        if (! $user instanceof User) {
            abort(403, 'Authentication required.');
        }

        if ($permission !== null) {
            EnsureOwnerHasBusinessAccess::assertCanPerformAction($user, $this->business->id, $permission);
        } else {
            EnsureOwnerHasBusinessAccess::assertCanOperateBusiness($user, $this->business->id);
        }

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
    }

    private function authorizeOwnerFinancialAction(): User
    {
        /** @var User|null $user */
        $user = auth()->user()?->fresh();
        if (! $user instanceof User) {
            abort(403, 'Authentication required.');
        }

        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($user, $this->business->id);

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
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

    private function billingWarningSessionKey(): string
    {
        return "billing_warning_dismissed_{$this->business->id}";
    }

    private function billingWarningDismissalToken(): string
    {
        $phase = $this->business->isInGracePeriod() ? 'grace' : 'expiring';

        return "{$phase}_".CarbonImmutable::now('Asia/Manila')->toDateString();
    }
}
