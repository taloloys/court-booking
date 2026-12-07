<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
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

    /** @var array{code: string, customer_name: string, slots_summary: string}|null */
    public ?array $verifiedDetails = null;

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

    /**
     * Extract a strictly validated booking code from either a direct RL-... code
     * or a Digital Booking Pass HTTP(S) URL (/bookings/{code}).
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
        $this->authorizeOwnerAction();

        $recentCheckIns = Booking::query()
            ->with('slots.bookableUnit')
            ->where('business_id', $this->business->id)
            ->where('booking_type', BookingType::Standard->value)
            ->where('status', BookingStatus::CheckedIn->value)
            ->latest('updated_at')
            ->limit(6)
            ->get();

        return view('livewire.owner.owner-check-in', [
            'recentCheckIns' => $recentCheckIns,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "QR Check-In — {$this->business->name} | myreservation.store",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function processVerification(User $actor, string $rawInput, SlotBookingService $bookingService): void
    {
        $this->resultStatus = null;
        $this->resultMessage = null;
        $this->verifiedDetails = null;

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
            $this->resultMessage = 'Unrecognized QR code or booking code format. Scan a RALLY Digital Booking Pass or enter an RL-... code.';

            return;
        }

        $this->bookingCode = $code;

        $booking = Booking::query()
            ->with('slots.bookableUnit')
            ->where('business_id', $this->business->id)
            ->where('booking_type', BookingType::Standard->value)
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
            $summary = $checked->slots
                ->map(fn ($s) => ($s->bookableUnit?->name ?? 'Unit').' · '.$s->formattedTimeRange())
                ->implode(' | ');

            $this->verifiedDetails = [
                'code' => $checked->booking_code,
                'customer_name' => $checked->customer_name,
                'slots_summary' => $summary,
            ];

            $this->resultStatus = $alreadyCheckedIn ? 'already' : 'success';
            $this->resultMessage = $alreadyCheckedIn
                ? "{$checked->customer_name} was already checked in."
                : "Verified & checked in {$checked->customer_name}!";

            $this->dispatch('rally-toast', message: $this->resultMessage);
        } catch (InvalidBookingStateException $e) {
            $this->resultStatus = 'error';
            $this->resultMessage = $e->getMessage();
        }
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
