<?php

namespace App\Livewire\Owner;

use App\Enums\PaymentDenialReason;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\OwnerPaymentHistoryService;
use App\Services\SlotBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
class OwnerPayments extends Component
{
    use WithPagination;

    #[Locked]
    public Business $business;

    #[Url(except: 'bookings')]
    public string $activeTab = 'bookings';

    // Tab 1 — Customer Booking Payment Filters
    public string $search = '';

    public string $methodFilter = 'all';

    public string $statusFilter = 'all';

    public string $period = 'month';

    public string $customFrom = '';

    public string $customTo = '';

    // Tab 2 — Subscription Renewal Form Toggle
    public bool $showRenewalForm = false;

    // Unified Reject Hold / Disapprove Confirmed Booking Modal
    public bool $showDenialModal = false;

    #[Locked]
    public ?int $denialBookingId = null;

    #[Locked]
    public string $denialMode = 'reject';

    public string $denialBookingLabel = '';

    public string $denialReasonCode = 'payment_not_received';

    public string $denialCustomNote = '';

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeOwnerAction();

        if (! in_array($this->activeTab, ['bookings', 'subscriptions'], true)) {
            $this->activeTab = 'bookings';
        }

        $today = CarbonImmutable::now('Asia/Manila');
        $this->customFrom = $today->startOfMonth()->toDateString();
        $this->customTo = $today->toDateString();
    }

    #[On('subscription-renewal-submitted')]
    public function handleSubscriptionRenewalSubmitted(): void
    {
        $this->showRenewalForm = false;
        $this->resetPage('subsPage');
    }

    public function setTab(string $tab): void
    {
        $this->authorizeOwnerAction();
        if (in_array($tab, ['bookings', 'subscriptions'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function setPeriod(string $period): void
    {
        $this->authorizeOwnerAction();
        if (in_array($period, ['today', 'week', 'month', 'last_30_days', 'all_time', 'custom'], true)) {
            $this->period = $period;
            $this->resetPage('bookingsPage');
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatedMethodFilter(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatedCustomFrom(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatedCustomTo(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function resetFilters(): void
    {
        $this->authorizeOwnerAction();
        $this->search = '';
        $this->methodFilter = 'all';
        $this->statusFilter = 'all';
        $this->period = 'month';
        $this->resetPage('bookingsPage');
    }

    public function toggleRenewalForm(): void
    {
        $this->authorizeOwnerAction();
        $this->showRenewalForm = ! $this->showRenewalForm;
    }

    public function approvePayment(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOwnerAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->approvePendingBooking($actor, $booking);
            $this->dispatch('rally-toast', message: "Approved payment & confirmed {$booking->booking_code}.");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function openRejectModal(int $bookingId): void
    {
        $this->authorizeOwnerAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        $this->denialBookingId = $booking->id;
        $this->denialMode = 'reject';
        $this->denialBookingLabel = "{$booking->customer_name} ({$booking->booking_code})";
        $this->denialReasonCode = PaymentDenialReason::PaymentNotReceived->value;
        $this->denialCustomNote = '';
        $this->resetValidation(['denialReasonCode', 'denialCustomNote']);
        $this->showDenialModal = true;
    }

    public function openDisapproveModal(int $bookingId): void
    {
        $this->authorizeOwnerAction();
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

    public function confirmDenial(SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeOwnerAction();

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
                $this->dispatch('rally-toast', message: "Disapproved {$booking->booking_code} and released slot.");
            } else {
                $bookingService->rejectPendingBooking($actor, $booking, $reasonEnum, $this->denialCustomNote);
                $this->dispatch('rally-toast', message: "Rejected hold {$booking->booking_code} and released slot.");
            }

            $this->closeDenialModal();
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function render(OwnerPaymentHistoryService $paymentHistoryService, SlotBookingService $bookingService): View
    {
        $this->authorizeOwnerAction();
        $this->business->refresh();
        $bookingService->releaseExpiredHolds($this->business->id);

        $range = $paymentHistoryService->resolveDateRange($this->period, $this->customFrom, $this->customTo);
        $bookingSummary = $paymentHistoryService->bookingSummary($this->business, $range);
        $bookingPayments = $paymentHistoryService->bookingPayments($this->business, $range, [
            'search' => $this->search,
            'method' => $this->methodFilter,
            'status' => $this->statusFilter,
        ]);

        $subscriptionSummary = $paymentHistoryService->subscriptionSummary($this->business);
        $subscriptionPayments = $paymentHistoryService->subscriptionPayments($this->business);

        return view('livewire.owner.owner-payments', [
            'range' => $range,
            'bookingSummary' => $bookingSummary,
            'bookingPayments' => $bookingPayments,
            'subscriptionSummary' => $subscriptionSummary,
            'subscriptionPayments' => $subscriptionPayments,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Payment History — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function authorizeOwnerAction(): User
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $this->business->id);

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

        return Business::query()->findOrFail($user->business_id);
    }
}
