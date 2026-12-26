<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use App\Services\StayBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class OwnerCheckIn extends Component
{
    private const MAX_INPUT_LENGTH = 256;

    #[Locked]
    public Business $business;

    public string $bookingCode = '';

    public ?string $resultStatus = null;

    public ?string $resultMessage = null;

    /** @var array{booking_id: int, code: string, customer_name: string, slots_summary: string, has_payment_proof: bool, payment_method_label: string, total_amount_formatted: string, is_auto_confirmed: bool, is_consumable: bool, consumable_credit: float, actual_spend_amount: ?float, consumable_balance_due: float, consumable_notes: ?string, consumable_settled: bool}|null */
    public ?array $verifiedDetails = null;

    public string $checkInSpendAmount = '';

    public string $checkInSpendNotes = '';

    public ?string $consumableMessage = null;

    public ?string $consumableError = null;

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeOwnerAction();
    }

    /**
     * Handle a raw string decoded by the live camera / photo QR scanner.
     */
    public function scanQrPayload(string $rawPayload, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->processVerification($actor, $rawPayload, $bookingService);
    }

    public function verifyAndCheckIn(SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->processVerification($actor, $this->bookingCode, $bookingService);
    }

    public function loadCheckedInBooking(int $bookingId): void
    {
        $this->authorizeOwnerAction();
        $this->consumableMessage = null;
        $this->consumableError = null;

        $booking = Booking::query()
            ->with(['slots.bookableUnit', 'groupSessionRegistrations.session'])
            ->where('business_id', $this->business->id)
            ->publicPasses()
            ->findOrFail($bookingId);

        $this->populateVerifiedDetails($booking);
        $this->resultStatus = 'already';
        $this->resultMessage = "Loaded {$booking->customer_name} ({$booking->booking_code}).";
    }

    public function checkOutVerifiedBooking(StayBookingService $stayService): void
    {
        $actor = $this->authorizeOwnerAction();
        $bookingId = $this->verifiedDetails['booking_id'] ?? null;
        if ($bookingId === null) {
            return;
        }

        $booking = Booking::query()
            ->with('slots.bookableUnit')
            ->where('business_id', $this->business->id)
            ->findOrFail($bookingId);

        try {
            $checkedOut = $stayService->checkOut($actor, $booking, releaseRemainingSlots: true);
            $this->populateVerifiedDetails($checkedOut);
            $this->resultStatus = 'success';
            $this->resultMessage = "Checked out {$checkedOut->customer_name} ({$checkedOut->booking_code}). Remaining room locks released.";
            $this->dispatch('myres-toast', message: $this->resultMessage);
        } catch (InvalidBookingStateException $e) {
            $this->resultStatus = 'error';
            $this->resultMessage = $e->getMessage();
        }
    }

    public function saveVerifiedConsumableSpend(SlotBookingService $bookingService, bool $markSettled = false): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->consumableMessage = null;
        $this->consumableError = null;

        $bookingId = $this->verifiedDetails['booking_id'] ?? null;
        if ($bookingId === null) {
            return;
        }

        $this->validate([
            'checkInSpendAmount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'checkInSpendNotes' => ['nullable', 'string', 'max:255'],
        ], [
            'checkInSpendAmount.required' => 'Enter the total on-site spend (coffee, snacks, etc.).',
        ]);

        $booking = Booking::query()
            ->with('slots.bookableUnit')
            ->where('business_id', $this->business->id)
            ->findOrFail($bookingId);

        try {
            $updated = $bookingService->recordConsumableSpend(
                actor: $actor,
                booking: $booking,
                actualSpend: (float) $this->checkInSpendAmount,
                notes: $this->checkInSpendNotes,
                markSettled: $markSettled,
            );

            $this->populateVerifiedDetails($updated);

            $spendFmt = '₱'.number_format((float) $updated->actual_spend_amount, 0);
            $creditFmt = '₱'.number_format($updated->consumable_credit, 0);
            $balanceFmt = '₱'.number_format($updated->consumable_balance_due, 0);

            $this->consumableMessage = $markSettled
                ? "Settled! {$spendFmt} orders − {$creditFmt} consumable credit = {$balanceFmt} paid."
                : "Computed! {$spendFmt} orders − {$creditFmt} consumable credit = {$balanceFmt} remaining balance.";
            $this->dispatch('myres-toast', message: $this->consumableMessage);
        } catch (\Throwable $e) {
            $this->consumableError = $e->getMessage();
        }
    }

    /**
     * Extract a strictly validated booking code from either a direct MR-... code
     * (or legacy RL-... code) or a Digital Booking Pass HTTP(S) URL (/bookings/{code}).
     */
    public static function extractBookingCode(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || strlen($trimmed) > self::MAX_INPUT_LENGTH) {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $trimmed) === 1) {
            $path = parse_url($trimmed, PHP_URL_PATH);
            if (! is_string($path) || preg_match('#/bookings/([A-Za-z0-9-]+)/?$#', $path, $matches) !== 1) {
                return null;
            }

            $candidate = strtoupper($matches[1]);
        } else {
            // Reject any non-http(s) URI schemes (e.g. javascript:, data:, file:) or unexpected punctuation
            if (str_contains($trimmed, ':') || str_contains($trimmed, '/')) {
                return null;
            }

            $candidate = strtoupper($trimmed);
        }

        if (preg_match('/^[A-Z0-9-]{4,32}$/', $candidate) !== 1) {
            return null;
        }

        return $candidate;
    }

    public function render(): View
    {
        $actor = $this->authorizeOwnerAction();

        $recentCheckIns = Booking::query()
            ->with(['slots.bookableUnit', 'groupSessionRegistrations.session'])
            ->where('business_id', $this->business->id)
            ->publicPasses()
            ->where('status', BookingStatus::CheckedIn->value)
            ->latest('updated_at')
            ->limit(6)
            ->get();

        return view('livewire.owner.owner-check-in', [
            'recentCheckIns' => $recentCheckIns,
            'canViewPaymentProof' => $actor->hasStaffPermission(StaffPermission::VerifyQrPayments),
        ])->layoutData([
            'portal' => 'owner',
            'title' => "QR Check-In — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function processVerification(User $actor, string $rawInput, SlotBookingService $bookingService): void
    {
        $this->resultStatus = null;
        $this->resultMessage = null;
        $previousBookingId = $this->verifiedDetails['booking_id'] ?? null;
        $previousSpendAmount = $this->checkInSpendAmount;
        $previousSpendNotes = $this->checkInSpendNotes;
        $this->verifiedDetails = null;
        $this->consumableMessage = null;
        $this->consumableError = null;
        $this->checkInSpendAmount = '';
        $this->checkInSpendNotes = '';

        $rateKey = 'owner:check-in:'.$actor->id;
        if (RateLimiter::tooManyAttempts($rateKey, 60)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->resultStatus = 'error';
            $this->resultMessage = "Too many check-in scans. Please wait {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($rateKey, 60);

        if (trim($rawInput) === '') {
            $this->resultStatus = 'error';
            $this->resultMessage = 'Scan a QR pass or enter a booking code to verify.';

            return;
        }

        $code = self::extractBookingCode($rawInput);
        if ($code === null) {
            $this->resultStatus = 'error';
            $this->resultMessage = 'Unrecognized QR code or booking code format. Scan a Digital Booking Pass or enter an MR-... code.';

            return;
        }

        $this->bookingCode = $code;

        $booking = Booking::query()
            ->with(['slots.bookableUnit', 'groupSessionRegistrations.session'])
            ->where('business_id', $this->business->id)
            ->publicPasses()
            ->where('booking_code', $code)
            ->first();

        if ($booking === null) {
            $this->resultStatus = 'error';
            $this->resultMessage = "No customer reservation matched {$code} at {$this->business->name}.";

            return;
        }

        $alreadyCheckedIn = $booking->status === BookingStatus::CheckedIn;

        try {
            $checked = $bookingService->checkIn($actor, $booking);
            $this->populateVerifiedDetails($checked);

            // Preserve in-progress counter inputs if the camera re-scanned the same open QR pass
            if ($previousBookingId === $checked->id && ($previousSpendAmount !== '' || $previousSpendNotes !== '')) {
                $this->checkInSpendAmount = $previousSpendAmount;
                $this->checkInSpendNotes = $previousSpendNotes;
            }

            $this->resultStatus = $alreadyCheckedIn ? 'already' : 'success';
            $this->resultMessage = $alreadyCheckedIn
                ? "{$checked->customer_name} was already checked in."
                : "Verified & checked in {$checked->customer_name}!";

            $this->dispatch('myres-toast', message: $this->resultMessage);
        } catch (InvalidBookingStateException $e) {
            $this->resultStatus = 'error';
            $this->resultMessage = $e->getMessage();
        }
    }

    private function populateVerifiedDetails(Booking $booking): void
    {
        $todayManila = CarbonImmutable::now('Asia/Manila')->toDateString();
        $slotDates = $booking->slots
            ->map(fn ($s) => $s->date?->toDateString())
            ->filter()
            ->unique()
            ->values();
        $isDifferentDate = $slotDates->isNotEmpty() && ! $slotDates->contains($todayManila);
        $scheduledDateLabel = $booking->slots->first()?->date?->format('D, M j, Y');

        $openPlayReg = $booking->isOpenPlayParticipantBooking()
            ? $booking->groupSessionRegistrations->first()
            : null;
        $openPlaySession = $openPlayReg?->session;

        $summary = $openPlaySession !== null
            ? ($openPlaySession->title.' · Queue #'.($openPlayReg?->queue_number ?? '—').' · '.$openPlaySession->formattedDate().' · '.$openPlaySession->formattedTimeWindow())
            : ($booking->isStayBooking() && $booking->staySummaryLabel()
                ? (($booking->slots->first()?->bookableUnit?->name ?? 'Room').' · '.$booking->staySummaryLabel())
                : $booking->slots
                    ->map(fn ($s) => ($s->date ? $s->date->format('M j, Y').' · ' : '').($s->bookableUnit?->name ?? 'Unit').' · '.$s->formattedTimeRange())
                    ->implode(' | '));

        $this->verifiedDetails = [
            'booking_id' => $booking->id,
            'code' => $booking->booking_code,
            'customer_name' => $booking->customer_name,
            'status' => $booking->status->value,
            'can_check_out' => ! $booking->isOpenPlayParticipantBooking() && $booking->canCheckOut(),
            'is_stay' => $booking->isStayBooking(),
            'slots_summary' => $summary,
            'scheduled_date_label' => $scheduledDateLabel,
            'is_different_date' => $isDifferentDate,
            'has_payment_proof' => is_string($booking->payment_proof_path) && $booking->payment_proof_path !== '',
            'payment_method_label' => $booking->payment_method->shortLabel(),
            'total_amount_formatted' => $booking->formattedTotalAmount(),
            'is_auto_confirmed' => $booking->isAutoConfirmedPayment(),
            'is_consumable' => $booking->hasConsumableCredit(),
            'consumable_credit' => (float) $booking->consumable_credit,
            'actual_spend_amount' => $booking->actual_spend_amount !== null ? (float) $booking->actual_spend_amount : null,
            'consumable_balance_due' => (float) $booking->consumable_balance_due,
            'consumable_notes' => $booking->consumable_notes,
            'consumable_settled' => $booking->isConsumableSettled(),
        ];

        $this->checkInSpendAmount = $booking->actual_spend_amount !== null
            ? (string) (float) $booking->actual_spend_amount
            : '';
        $this->checkInSpendNotes = (string) ($booking->consumable_notes ?? '');
    }

    private function authorizeOwnerAction(): User
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $this->business->id, StaffPermission::CheckIn);

        if (! $actor->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended.');
        }

        return $actor;
    }

    private function resolveBusiness(): Business
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Business::query()->firstOrFail();
        }

        if ($user->business === null) {
            abort(403);
        }

        return $user->business;
    }
}
