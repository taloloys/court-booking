<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Services\WalkInBlockerService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class OwnerAgenda extends Component
{
    public Business $business;

    #[Url(except: '')]
    public string $date = '';

    public ?int $activeUnitId = null;

    public string $viewMode = 'grid';

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->date = $this->resolveValidDate($this->date);
        $this->activeUnitId = $this->business->activeUnits()->value('id');
    }

    public function selectDate(string $date): void
    {
        $this->date = $this->resolveValidDate($date);
    }

    public function selectUnit(int $unitId): void
    {
        $this->activeUnitId = $unitId;
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['grid', 'timeline'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function blockWalkIn(int $unitId, string $startTime, WalkInBlockerService $walkInService): void
    {
        $actor = $this->authorizeBusinessAction();
        $unit = BookableUnit::query()->where('business_id', $this->business->id)->findOrFail($unitId);

        try {
            $walkInService->blockSlot($actor, $unit, $this->date, $startTime);
            $this->dispatch('rally-toast', message: "Walk-in locked for {$unit->name}.");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function unblockWalkIn(int $bookingId, WalkInBlockerService $walkInService): void
    {
        $actor = $this->authorizeBusinessAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $walkInService->unblockSlot($actor, $booking);
            $this->dispatch('rally-toast', message: 'Walk-in block released.');
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function approvePayment(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeBusinessAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->approvePendingBooking($actor, $booking);
            $this->dispatch('rally-toast', message: "Approved payment & confirmed {$booking->booking_code}.");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function rejectPayment(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeBusinessAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->rejectPendingBooking($actor, $booking);
            $this->dispatch('rally-toast', message: "Rejected hold {$booking->booking_code} and released slot.");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function checkInBooking(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeBusinessAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->checkIn($actor, $booking);
            $this->dispatch('rally-toast', message: "Checked in {$booking->customer_name}.");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function markNoShow(int $bookingId, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeBusinessAction();
        $booking = Booking::query()->where('business_id', $this->business->id)->findOrFail($bookingId);

        try {
            $bookingService->cancelOrMarkNoShow($booking, $actor, BookingStatus::NoShow, 'Marked No-Show by owner');
            $this->dispatch('rally-toast', message: 'Marked No-Show and released slot.');
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function promoteWaitlist(int $unitId, string $startTime, SlotBookingService $bookingService): void
    {
        $actor = $this->authorizeBusinessAction();
        $unit = BookableUnit::query()->where('business_id', $this->business->id)->findOrFail($unitId);

        try {
            $promoted = $bookingService->promoteNextInQueue($actor, $unit, $this->date, $startTime);
            $this->dispatch('rally-toast', message: "Promoted #1 {$promoted->customer_name} to Confirmed!");
        } catch (\Throwable $e) {
            $this->dispatch('rally-toast', message: $e->getMessage());
        }
    }

    public function render(SlotAvailabilityService $availabilityService): View
    {
        $this->authorizeBusinessAction();
        $this->business->refresh();
        $this->date = $this->resolveValidDate($this->date);
        $matrix = $availabilityService->getDailyMatrix($this->business, $this->date);
        $units = $matrix['units'];

        $activeUnit = collect($units)->firstWhere('id', $this->activeUnitId) ?? ($units[0] ?? null);
        if ($activeUnit !== null) {
            $this->activeUnitId = $activeUnit['id'];
        }

        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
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

        // Needs Attention: pending verifications, promotable open-slot waitlists, and un-checked-in confirmed bookings
        $pendingVerifications = [];
        $promotableQueues = [];
        $awaitingCheckIn = [];
        $bookedCount = 0;
        $queueCount = 0;
        $walkInCount = 0;

        foreach ($units as $unit) {
            foreach ($unit['slots'] as $slot) {
                $queueCount += $slot['waitlist_count'];

                if ($slot['status'] === 'walk_in_blocked') {
                    $walkInCount++;
                } elseif ($slot['status'] === 'pending_verification' && $slot['active_booking']) {
                    $pendingVerifications[] = [
                        'unit_name' => $unit['name'],
                        'slot' => $slot,
                        'booking' => $slot['active_booking'],
                    ];
                } elseif ($slot['status'] === 'booked' && $slot['active_booking']) {
                    $bookedCount++;
                    if ($slot['active_booking']['status'] === BookingStatus::Confirmed->value) {
                        $awaitingCheckIn[] = [
                            'unit_name' => $unit['name'],
                            'slot' => $slot,
                            'booking' => $slot['active_booking'],
                        ];
                    }
                } elseif ($slot['status'] === 'available' && $slot['waitlist_count'] > 0) {
                    $promotableQueues[] = [
                        'unit_id' => $unit['id'],
                        'unit_name' => $unit['name'],
                        'slot' => $slot,
                        'next' => $slot['waitlist'][0],
                    ];
                }
            }
        }

        return view('livewire.owner.owner-agenda', [
            'matrix' => $matrix,
            'units' => $units,
            'activeUnit' => $activeUnit,
            'dateStrip' => $dateStrip,
            'pendingVerifications' => $pendingVerifications,
            'promotableQueues' => $promotableQueues,
            'awaitingCheckIn' => $awaitingCheckIn,
            'attentionTotal' => count($pendingVerifications) + count($promotableQueues) + count($awaitingCheckIn),
            'bookedCount' => $bookedCount,
            'queueCount' => $queueCount,
            'walkInCount' => $walkInCount,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Today's Agenda — {$this->business->name} | myreservation.store",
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
            abort(403, 'No business is assigned to this owner account.');
        }

        return $user->business;
    }

    private function authorizeBusinessAction(): User
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($user, $this->business->id);

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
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
