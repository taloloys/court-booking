<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\StaffPermission;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OwnerNotificationBell extends Component
{
    public const DECLINE_REASONS = [
        'Payment details do not match.',
        'Payment not received.',
        'Invalid or unverifiable payment screenshot.',
        'Other reasons.',
    ];

    #[Locked]
    public ?int $businessId = null;

    public bool $dropdownOpen = false;

    #[Locked]
    public ?int $selectedBookingId = null;

    public bool $showDeclineForm = false;

    public string $declineReasonOption = 'Payment details do not match.';

    public string $declineAdditionalNotes = '';

    public bool $zoomScreenshot = false;

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return;
        }

        if ($user->isSuperAdmin()) {
            $this->businessId = Business::query()->value('id');
        } else {
            $this->businessId = $user->business_id;
        }
    }

    public function toggleDropdown(): void
    {
        $this->dropdownOpen = ! $this->dropdownOpen;
    }

    public function closeDropdown(): void
    {
        $this->dropdownOpen = false;
    }

    public function openNotification(int $bookingId): void
    {
        if ($this->businessId === null) {
            return;
        }

        $actor = $this->authorizeAccess();
        EnsureOwnerHasBusinessAccess::assertCanOperateBusiness($actor, $this->businessId);

        $exists = Booking::query()
            ->where('business_id', $this->businessId)
            ->whereKey($bookingId)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->dropdownOpen = false;
        $this->selectedBookingId = $bookingId;
        $this->showDeclineForm = false;
        $this->declineReasonOption = self::DECLINE_REASONS[0];
        $this->declineAdditionalNotes = '';
        $this->zoomScreenshot = false;
        $this->resetValidation();
    }

    public function closeInspectionModal(): void
    {
        $this->selectedBookingId = null;
        $this->showDeclineForm = false;
        $this->declineAdditionalNotes = '';
        $this->zoomScreenshot = false;
        $this->resetValidation();
    }

    public function toggleZoom(): void
    {
        $this->zoomScreenshot = ! $this->zoomScreenshot;
    }

    public function openDeclineForm(): void
    {
        $this->showDeclineForm = true;
        $this->declineReasonOption = self::DECLINE_REASONS[0];
        $this->declineAdditionalNotes = '';
        $this->resetValidation();
    }

    public function cancelDeclineForm(): void
    {
        $this->showDeclineForm = false;
        $this->resetValidation();
    }

    public function approveSelectedBooking(SlotBookingService $bookingService): void
    {
        if ($this->selectedBookingId === null || $this->businessId === null) {
            return;
        }

        $actor = $this->authorizeAccess();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $this->businessId, StaffPermission::VerifyQrPayments);

        $booking = Booking::query()
            ->where('business_id', $this->businessId)
            ->findOrFail($this->selectedBookingId);

        try {
            $bookingService->approvePendingBooking($actor, $booking);
            $this->closeInspectionModal();
            $this->dispatch('owner-booking-updated');
            $this->dispatch('rally-toast', message: "Approved payment & confirmed {$booking->booking_code}.");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function confirmDeclineSelectedBooking(SlotBookingService $bookingService): void
    {
        if ($this->selectedBookingId === null || $this->businessId === null) {
            return;
        }

        $actor = $this->authorizeAccess();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($actor, $this->businessId, StaffPermission::VerifyQrPayments);

        $rules = [
            'declineReasonOption' => ['required', 'string', 'in:'.implode(',', self::DECLINE_REASONS)],
            'declineAdditionalNotes' => $this->declineReasonOption === 'Other reasons.'
                ? ['required', 'string', 'min:4', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];

        $this->validate($rules, [
            'declineAdditionalNotes.required' => 'Please provide an explanation when selecting "Other reasons."',
        ]);

        $booking = Booking::query()
            ->where('business_id', $this->businessId)
            ->findOrFail($this->selectedBookingId);

        $notes = trim($this->declineAdditionalNotes);
        $finalReason = $notes !== ''
            ? "{$this->declineReasonOption} — {$notes}"
            : $this->declineReasonOption;

        try {
            $bookingService->rejectPendingBooking($actor, $booking, $finalReason);
            $this->closeInspectionModal();
            $this->dispatch('owner-booking-updated');
            $this->dispatch('rally-toast', message: "Declined {$booking->booking_code} and released slot.");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $pendingBookings = collect();
        $recentBookings = collect();
        $selectedBooking = null;
        $canVerifyPayments = false;

        $actor = auth()->user();
        if ($actor instanceof User && $this->businessId !== null && $actor->canOperateBusiness($this->businessId)) {
            $canVerifyPayments = $actor->hasStaffPermission(StaffPermission::VerifyQrPayments);

            $pendingBookings = Booking::query()
                ->with(['slots.bookableUnit'])
                ->where('business_id', $this->businessId)
                ->where('booking_type', BookingType::Standard->value)
                ->where('status', BookingStatus::PendingVerification->value)
                ->latest('id')
                ->limit(15)
                ->get();

            $recentBookings = Booking::query()
                ->with(['slots.bookableUnit'])
                ->where('business_id', $this->businessId)
                ->where('booking_type', BookingType::Standard->value)
                ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Waitlisted->value])
                ->where('created_at', '>=', now()->subHours(24))
                ->latest('id')
                ->limit(8)
                ->get();

            if ($this->selectedBookingId !== null) {
                $selectedBooking = Booking::query()
                    ->with(['slots.bookableUnit'])
                    ->where('business_id', $this->businessId)
                    ->find($this->selectedBookingId);
            }
        }

        return view('livewire.owner.owner-notification-bell', [
            'pendingBookings' => $pendingBookings,
            'recentBookings' => $recentBookings,
            'pendingCount' => $pendingBookings->count(),
            'selectedBooking' => $selectedBooking,
            'canVerifyPayments' => $canVerifyPayments,
            'declineReasons' => self::DECLINE_REASONS,
        ]);
    }

    private function authorizeAccess(): User
    {
        /** @var User|null $actor */
        $actor = auth()->user();
        if (! $actor instanceof User || ! $actor->isActive()) {
            abort(403);
        }

        return $actor;
    }
}
