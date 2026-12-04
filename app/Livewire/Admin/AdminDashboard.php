<?php

namespace App\Livewire\Admin;

use App\Enums\BookingStatus;
use App\Enums\BusinessCategory;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class AdminDashboard extends Component
{
    public string $businessFilter = 'all';

    public string $categoryFilter = 'all';

    public string $statusFilter = 'all';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $businesses = Business::query()->withCount('activeUnits')->orderBy('name')->get();

        $bookingsQuery = Booking::query()
            ->with(['business', 'slots.bookableUnit'])
            ->latest('id')
            ->limit(50);

        if ($this->businessFilter !== 'all') {
            $bookingsQuery->where('business_id', (int) $this->businessFilter);
        }

        if ($this->categoryFilter !== 'all') {
            $bookingsQuery->whereHas('business', fn ($q) => $q->where('category', $this->categoryFilter));
        }

        if ($this->statusFilter !== 'all') {
            $bookingsQuery->where('status', $this->statusFilter);
        }

        $bookings = $bookingsQuery->get();
        $auditLogs = AuditLog::query()->with(['user', 'business'])->latest('id')->limit(12)->get();

        $totalBusinesses = $businesses->count();
        $totalUnits = BookableUnit::query()->where('is_active', true)->count();
        $paidCount = $businesses->where('subscription_status', SubscriptionStatus::Active)->count();
        $trialCount = $businesses->where('subscription_status', SubscriptionStatus::Trial)->count();
        $suspendedCount = $businesses->filter(fn (Business $b) => $b->isSubscriptionSuspended())->count();

        $activeLocksCount = Booking::query()->whereIn('status', [
            BookingStatus::PendingVerification->value,
            BookingStatus::Confirmed->value,
            BookingStatus::CheckedIn->value,
        ])->count();

        $pendingVerificationCount = Booking::query()->where('status', BookingStatus::PendingVerification->value)->count();
        $waitlistedCount = Booking::query()->where('status', BookingStatus::Waitlisted->value)->count();

        return view('livewire.admin.admin-dashboard', [
            'businesses' => $businesses,
            'categories' => BusinessCategory::cases(),
            'bookings' => $bookings,
            'auditLogs' => $auditLogs,
            'totalBusinesses' => $totalBusinesses,
            'totalUnits' => $totalUnits,
            'paidCount' => $paidCount,
            'trialCount' => $trialCount,
            'suspendedCount' => $suspendedCount,
            'activeLocksCount' => $activeLocksCount,
            'pendingVerificationCount' => $pendingVerificationCount,
            'waitlistedCount' => $waitlistedCount,
        ])->layoutData([
            'portal' => 'admin',
            'title' => 'Super Admin Operations Monitor | myreservation.store',
            'businessName' => 'All Partner Businesses',
        ]);
    }
}
