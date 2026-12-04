<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class OwnerCheckIn extends Component
{
    public Business $business;

    public string $bookingCode = '';

    public ?string $resultStatus = null;

    public ?string $resultMessage = null;

    /** @var array{code: string, customer_name: string, slots_summary: string}|null */
    public ?array $verifiedDetails = null;

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
    }

    public function verifyAndCheckIn(SlotBookingService $bookingService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $this->business->id);

        if (! $actor->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended.');
        }

        $this->resultStatus = null;
        $this->resultMessage = null;
        $this->verifiedDetails = null;

        $code = strtoupper(trim($this->bookingCode));
        if ($code === '') {
            $this->resultStatus = 'error';
            $this->resultMessage = 'Enter a booking code to verify.';

            return;
        }

        $booking = Booking::query()
            ->with('slots.bookableUnit')
            ->where('business_id', $this->business->id)
            ->where('booking_code', $code)
            ->first();

        if ($booking === null) {
            $this->resultStatus = 'error';
            $this->resultMessage = "No reservation matched {$code} at {$this->business->name}.";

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

    public function render(): View
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $this->business->id);
        if (! $actor->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended.');
        }

        $recentCheckIns = Booking::query()
            ->with('slots.bookableUnit')
            ->where('business_id', $this->business->id)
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
