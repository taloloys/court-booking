<?php

namespace App\Livewire\Public;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidImageUploadException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\UserNotification;
use App\Services\ImageUploadService;
use App\Services\NotificationService;
use App\Services\QrCodeGenerator;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class DigitalBookingPass extends Component
{
    use WithFileUploads;

    public Booking $booking;

    public bool $confirmingCancel = false;

    public ?string $actionError = null;

    public ?string $actionSuccess = null;

    public string $selectedPaymentMethod = 'gcash';

    public mixed $paymentProof = null;

    public string $paymentProofNote = '';

    public ?string $paymentSuccess = null;

    // Schedule Move (1-Hour Cutoff)
    public bool $showReschedulePanel = false;

    public string $rescheduleDate = '';

    public ?int $rescheduleUnitId = null;

    /** @var array<int, string> */
    public array $rescheduleStartTimes = [];

    public string $rescheduleReason = '';

    // Customer Refund Request
    public bool $showRefundPanel = false;

    public string $refundReason = '';

    public function mount(Booking $booking, SlotBookingService $bookingService): void
    {
        if ($booking->booking_type !== BookingType::Standard && ! $booking->isOpenPlayParticipantBooking()) {
            abort(404);
        }

        if ($booking->status === BookingStatus::PendingVerification) {
            $bookingService->releaseExpiredHolds($booking->business_id);
            $booking->refresh();
        }

        $relations = ['business.activeUnits', 'slots.bookableUnit'];
        if ($booking->isOpenPlayParticipantBooking()) {
            $relations[] = 'groupSessionRegistrations.session.bookableUnits';
            $relations[] = 'groupSessionRegistrations.session.bookableUnit';
        }
        $this->booking = $booking->load($relations);
        $configuredMethods = $this->booking->business?->configuredPublicPaymentMethods() ?? [];
        $publicMethods = $configuredMethods !== []
            ? $configuredMethods
            : ($this->booking->business?->publicPaymentMethods() ?: PaymentMethod::publicOnlineCases());
        $this->selectedPaymentMethod = $this->booking->payment_method->requiresQrProof()
            ? $this->booking->payment_method->value
            : ($publicMethods[0]->value ?? PaymentMethod::GCash->value);
        $firstSlot = $this->booking->slots->first();
        $this->rescheduleDate = $firstSlot?->date?->toDateString() ?? CarbonImmutable::now('Asia/Manila')->toDateString();
        $this->rescheduleUnitId = $firstSlot?->bookable_unit_id ?? $this->booking->business?->activeUnits->first()?->id;

        NotificationService::trackGuestBookingCode($this->booking->booking_code);
    }

    public function refreshPass(SlotBookingService $bookingService): void
    {
        if ($this->booking->status === BookingStatus::PendingVerification) {
            $bookingService->releaseExpiredHolds($this->booking->business_id);
        }

        $relations = ['business.activeUnits', 'slots.bookableUnit'];
        if ($this->booking->isOpenPlayParticipantBooking()) {
            $relations[] = 'groupSessionRegistrations.session.bookableUnits';
            $relations[] = 'groupSessionRegistrations.session.bookableUnit';
        }
        $this->booking->refresh()->load($relations);
    }

    public function submitPaymentProof(
        SlotBookingService $bookingService,
        ImageUploadService $imageUploadService,
    ): void {
        $this->actionError = null;
        $this->actionSuccess = null;
        $this->paymentSuccess = null;

        $throttleKey = 'public:payment-proof:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->actionError = "Too many payment proof attempts. Please try again in {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'selectedPaymentMethod' => ['required', 'string', Rule::in(PaymentMethod::publicOnlineValues())],
            'paymentProof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'paymentProofNote' => ['nullable', 'string', 'max:500'],
        ], [
            'selectedPaymentMethod.required' => 'Select a payment method to submit your payment proof.',
            'paymentProof.required' => 'Upload a screenshot of your payment receipt.',
            'paymentProof.image' => 'Receipt proof must be a valid image file (JPG, PNG, or WebP).',
            'paymentProof.mimes' => 'Receipt proof must be JPG, PNG, or WebP.',
            'paymentProof.max' => 'Receipt screenshot must be 5 MB or smaller.',
        ]);

        $bookingService->releaseExpiredHolds($this->booking->business_id);
        $this->booking->refresh();

        if ($this->booking->status !== BookingStatus::PendingVerification || $this->booking->isHoldExpired()) {
            $this->paymentProof = null;
            $this->actionError = ($this->booking->status === BookingStatus::Expired || $this->booking->isHoldExpired())
                ? 'Payment proof can only be submitted while your verification hold is active — your hold has expired and the slot has been released. Do not send payment.'
                : 'Payment proof can only be submitted while your verification hold is active.';

            return;
        }

        $chosenMethod = PaymentMethod::from($this->selectedPaymentMethod);
        $previousProofPath = $this->booking->payment_proof_path;

        try {
            $storedPath = $imageUploadService->store(
                file: $this->paymentProof,
                directory: 'payment-proofs',
                preset: ImageUploadService::PRESET_RECEIPT,
            );
        } catch (InvalidImageUploadException $e) {
            $this->paymentProof = null;
            $this->actionError = $e->getMessage();

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->paymentProof = null;
            $this->actionError = 'Unable to save your receipt image right now. Please try uploading again.';

            return;
        }

        try {
            $this->booking = $bookingService->submitPaymentProof(
                booking: $this->booking,
                proofPath: $storedPath,
                paymentMethod: $chosenMethod,
                paymentProofNote: $this->paymentProofNote,
            );

            if ($previousProofPath !== null && $previousProofPath !== $storedPath) {
                Storage::disk()->delete($previousProofPath);
            }

            $this->paymentProof = null;
            $this->paymentProofNote = '';
            if ($this->booking->status === BookingStatus::Confirmed) {
                $this->paymentSuccess = 'Receipt uploaded! Your reservation is auto-accepted and your Check-In QR is now unlocked (verified on-site).';
                $this->dispatch('myres-toast', message: 'Booking confirmed! Check-In QR unlocked.');
            } else {
                $this->paymentSuccess = 'Payment proof submitted! Staff or the owner will review your uploaded receipt to approve your pass.';
                $this->dispatch('myres-toast', message: 'Payment receipt submitted for review.');
            }
        } catch (InvalidBookingStateException $e) {
            Storage::disk()->delete($storedPath);
            $this->actionError = $e->getMessage();
        } catch (\Throwable $e) {
            Storage::disk()->delete($storedPath);
            report($e);
            $this->actionError = 'Something went wrong while saving your receipt. Please try again.';
        }
    }

    public function openReschedulePanel(): void
    {
        $this->actionError = null;
        $this->actionSuccess = null;
        $this->confirmingCancel = false;
        $this->showRefundPanel = false;
        $this->rescheduleStartTimes = [];

        $firstSlot = $this->booking->slots->first();
        $this->rescheduleDate = $this->resolveValidRescheduleDate($firstSlot?->date?->toDateString() ?? '');
        $this->rescheduleUnitId = $firstSlot?->bookable_unit_id ?? $this->booking->business?->activeUnits->first()?->id;
        $this->showReschedulePanel = true;
    }

    public function closeReschedulePanel(): void
    {
        $this->showReschedulePanel = false;
        $this->rescheduleStartTimes = [];
    }

    public function updatedRescheduleDate(): void
    {
        $this->rescheduleDate = $this->resolveValidRescheduleDate($this->rescheduleDate);
        $this->rescheduleStartTimes = [];
    }

    public function updatedRescheduleUnitId(): void
    {
        $this->rescheduleStartTimes = [];
    }

    public function toggleRescheduleTime(string $startTime): void
    {
        if (! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTime)) {
            return;
        }

        $requiredCount = max(1, $this->booking->slots->count());

        if (in_array($startTime, $this->rescheduleStartTimes, true)) {
            $this->rescheduleStartTimes = array_values(array_diff($this->rescheduleStartTimes, [$startTime]));

            return;
        }

        if ($requiredCount === 1) {
            $this->rescheduleStartTimes = [$startTime];

            return;
        }

        if (count($this->rescheduleStartTimes) >= $requiredCount) {
            array_shift($this->rescheduleStartTimes);
        }

        $this->rescheduleStartTimes[] = $startTime;
    }

    public function confirmReschedule(SlotBookingService $bookingService): void
    {
        $this->actionError = null;
        $this->actionSuccess = null;

        $throttleKey = 'public:reschedule:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->actionError = "Too many reschedule attempts. Please try again in {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($throttleKey, 60);

        if ($this->rescheduleUnitId === null || $this->rescheduleStartTimes === []) {
            $this->actionError = 'Choose a target date, resource, and available time slot(s).';

            return;
        }

        $targetUnit = BookableUnit::query()
            ->where('business_id', $this->booking->business_id)
            ->find($this->rescheduleUnitId);

        if ($targetUnit === null) {
            $this->actionError = 'Selected resource was not found for this business.';

            return;
        }

        try {
            $this->booking = $bookingService->rescheduleBooking(
                booking: $this->booking,
                targetUnit: $targetUnit,
                targetDate: $this->rescheduleDate,
                targetStartTimes: $this->rescheduleStartTimes,
                actor: null,
                reason: $this->rescheduleReason,
            );
            $this->booking->load(['business.activeUnits', 'slots.bookableUnit']);
            $this->showReschedulePanel = false;
            $this->rescheduleStartTimes = [];
            $this->rescheduleReason = '';
            $this->actionSuccess = 'Schedule updated! Your QR Booking Pass now reflects your new slot.';
            $this->dispatch('myres-toast', message: 'Reservation schedule updated.');
        } catch (InvalidBookingStateException|InvalidSlotRequestException|SlotAlreadyTakenException|DailyBookingLimitExceededException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function openRefundPanel(): void
    {
        $this->actionError = null;
        $this->actionSuccess = null;
        $this->confirmingCancel = false;
        $this->showReschedulePanel = false;
        $this->showRefundPanel = true;
    }

    public function closeRefundPanel(): void
    {
        $this->showRefundPanel = false;
    }

    public function submitRefundRequest(SlotBookingService $bookingService): void
    {
        $this->actionError = null;
        $this->actionSuccess = null;

        $throttleKey = 'public:refund-request:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 6)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->actionError = "Too many refund requests. Please wait {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'refundReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'refundReason.required' => 'Please describe why you are requesting a refund.',
            'refundReason.min' => 'Please enter at least 5 characters explaining your refund reason.',
        ]);

        try {
            $this->booking = $bookingService->requestRefund($this->booking, $this->refundReason);
            $this->booking->load(['business.activeUnits', 'slots.bookableUnit']);
            $this->showRefundPanel = false;
            $this->refundReason = '';
            $this->actionSuccess = 'Refund request sent to the business owner. Refunds are reviewed and processed directly by the venue.';
            $this->dispatch('myres-toast', message: 'Refund request submitted to business owner.');
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function startCancel(): void
    {
        $this->actionError = null;
        $this->showReschedulePanel = false;
        $this->showRefundPanel = false;
        $this->confirmingCancel = true;
    }

    public function abortCancel(): void
    {
        $this->confirmingCancel = false;
        $this->actionError = null;
    }

    public function confirmCancel(SlotBookingService $bookingService): void
    {
        $this->actionError = null;
        $this->actionSuccess = null;

        try {
            $this->booking = $bookingService->cancelOrMarkNoShow(
                booking: $this->booking,
                actor: null,
                newStatus: BookingStatus::Cancelled,
                reason: 'Customer self-cancelled via Digital Booking Pass',
            );
            $this->confirmingCancel = false;
            $this->dispatch('myres-toast', message: 'Booking cancelled and slot released.');
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
            $this->confirmingCancel = false;
        }
    }

    public function render(QrCodeGenerator $qrCodeGenerator, SlotAvailabilityService $availabilityService): View
    {
        $relations = ['business.activeUnits', 'slots.bookableUnit'];
        if ($this->booking->booking_type === BookingType::GroupSession) {
            $relations[] = 'groupSessionRegistrations.session.bookableUnits';
            $relations[] = 'groupSessionRegistrations.session.bookableUnit';
        }
        $this->booking->loadMissing($relations);

        $isOpenPlayParticipant = $this->booking->isOpenPlayParticipantBooking();
        $openPlayRegistration = $isOpenPlayParticipant
            ? $this->booking->groupSessionRegistrations->first()
            : null;
        $openPlaySession = $openPlayRegistration?->session;

        $passUrl = route('bookings.pass', ['booking' => $this->booking->booking_code]);
        $canRevealCheckInQr = $this->booking->canRevealCheckInQr();
        $qrSvg = $canRevealCheckInQr ? $qrCodeGenerator->svg($passUrl, 184) : null;

        $firstSlot = $this->booking->slots->first();
        $firstSlotDate = $firstSlot?->date ?? $openPlaySession?->session_date;
        $isHalfHourBooking = $firstSlot !== null
            && BookingSlot::durationMinutesBetween((string) $firstSlot->start_time, (string) $firstSlot->end_time) === 30;
        $business = $this->booking->business;

        $availableRescheduleSlots = [];
        $rescheduleDateOptions = [];
        if ($this->showReschedulePanel && $business !== null) {
            $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
            for ($i = 0; $i < 15; $i++) {
                $d = $today->addDays($i);
                $rescheduleDateOptions[] = [
                    'value' => $d->toDateString(),
                    'label' => $i === 0 ? 'Today · '.$d->format('M j') : ($i === 1 ? 'Tomorrow · '.$d->format('M j') : $d->format('D · M j, Y')),
                ];
            }

            $matrix = $availabilityService->getDailyMatrix($business, $this->resolveValidRescheduleDate($this->rescheduleDate));
            $targetUnitMatrix = collect($matrix['units'])->firstWhere('id', (int) $this->rescheduleUnitId);

            if (is_array($targetUnitMatrix)) {
                $candidateSlots = $isHalfHourBooking
                    ? ($targetUnitMatrix['half_hour_slots'] ?? [])
                    : ($targetUnitMatrix['slots'] ?? []);

                foreach ($candidateSlots as $slot) {
                    $isOwnedByThisBooking = ($slot['active_booking']['id'] ?? null) === $this->booking->id;
                    if (! $slot['is_past'] && ($slot['status'] === 'available' || $isOwnedByThisBooking)) {
                        $availableRescheduleSlots[] = [
                            'start_time' => $slot['start_time'],
                            'label' => "{$slot['start_label']} – {$slot['end_label']}",
                            'formatted_rate' => $slot['formatted_rate'],
                            'is_current' => $isOwnedByThisBooking,
                        ];
                    }
                }
            }
        }

        $isRescheduleStatusEligible = $this->booking->booking_type === BookingType::Standard
            && in_array($this->booking->status, [BookingStatus::Confirmed, BookingStatus::PendingVerification], true);
        $canGuestReschedule = $this->booking->canGuestReschedule();

        $requiredSlotCount = max(1, $this->booking->slots->count());
        $hasOnlinePayment = $this->booking->payment_method->requiresQrProof();
        $currentUnitIds = $this->booking->slots->pluck('bookable_unit_id')->all();
        $rescheduleUnits = ($business?->activeUnits ?? collect())->filter(
            function (BookableUnit $unit) use ($hasOnlinePayment, $requiredSlotCount, $currentUnitIds, $isHalfHourBooking): bool {
                if ($isHalfHourBooking && ! $unit->supportsHalfHour()) {
                    return false;
                }

                if (! $hasOnlinePayment || in_array($unit->id, $currentUnitIds, true)) {
                    return true;
                }

                $projectedCost = $unit->isConsumable()
                    ? (float) $unit->rate
                    : (($isHalfHourBooking ? $unit->effectiveHalfHourRate() : (float) $unit->rate) * $requiredSlotCount);

                return $projectedCost <= (float) $this->booking->total_amount;
            },
        )->values();

        $configuredMethods = $business?->configuredPublicPaymentMethods() ?? [];
        $publicMethods = $configuredMethods !== []
            ? $configuredMethods
            : ($business?->publicPaymentMethods() ?: PaymentMethod::publicOnlineCases());
        if (
            $this->booking->payment_method->requiresQrProof()
            && ! in_array($this->booking->payment_method, $publicMethods, true)
        ) {
            array_unshift($publicMethods, $this->booking->payment_method);
        }

        $selectedMethodEnum = PaymentMethod::tryFrom($this->selectedPaymentMethod);
        if ($selectedMethodEnum === null || ! in_array($selectedMethodEnum, $publicMethods, true)) {
            $selectedMethodEnum = in_array($this->booking->payment_method, $publicMethods, true)
                ? $this->booking->payment_method
                : ($publicMethods[0] ?? PaymentMethod::GCash);
            $this->selectedPaymentMethod = $selectedMethodEnum->value;
        }

        $activePaymentMethod = $selectedMethodEnum;
        $activePaymentAccount = $business?->paymentAccountFor($activePaymentMethod);
        $activePaymentQrUrl = ($business !== null && method_exists($business, 'paymentQrUrlFor'))
            ? $business->paymentQrUrlFor($activePaymentMethod)
            : null;

        $guestUpdates = UserNotification::query()
            ->whereNull('user_id')
            ->where('booking_code', $this->booking->booking_code)
            ->latest('id')
            ->limit(3)
            ->get();

        return view('livewire.public.digital-booking-pass', [
            'canRevealCheckInQr' => $canRevealCheckInQr,
            'qrSvg' => $qrSvg,
            'publicPaymentMethods' => $publicMethods,
            'activePaymentMethod' => $activePaymentMethod,
            'activePaymentAccount' => $activePaymentAccount,
            'activePaymentQrUrl' => $activePaymentQrUrl,
            'guestUpdates' => $guestUpdates,
            'needsMethodPicker' => ! $this->booking->payment_method->requiresQrProof(),
            'formattedPhone' => PhoneNormalizer::format($this->booking->phone),
            'displayDate' => $firstSlotDate ? $firstSlotDate->format('D, M j, Y') : $this->booking->created_at?->format('D, M j, Y'),
            'openPlayRegistration' => $openPlayRegistration,
            'openPlaySession' => $openPlaySession,
            'canSelfCancel' => ($this->booking->booking_type === BookingType::Standard || $isOpenPlayParticipant)
                && in_array($this->booking->status, [
                    BookingStatus::PendingVerification,
                    BookingStatus::Confirmed,
                    BookingStatus::Waitlisted,
                ], true),
            'canGuestReschedule' => $canGuestReschedule,
            'rescheduleLockedByCutoff' => $isRescheduleStatusEligible && ! $canGuestReschedule,
            'canRequestRefund' => $this->booking->canRequestRefund(),
            'rescheduleUnits' => $rescheduleUnits,
            'rescheduleDateOptions' => $rescheduleDateOptions,
            'availableRescheduleSlots' => $availableRescheduleSlots,
            'requiredSlotCount' => $requiredSlotCount,
        ])->layoutData([
            'themePreset' => $this->booking->business?->resolvedThemePreset(),
        ])->title("Booking Pass {$this->booking->booking_code} | myreservation.space");
    }

    private function resolveValidRescheduleDate(string $raw): string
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
