<?php

namespace App\Livewire\Admin;

use App\Enums\BookingStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\PartnerApplication;
use App\Services\AdminReportService;
use App\Services\BusinessCategoryService;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
class AdminDashboard extends Component
{
    use WithPagination;

    public string $search = '';

    public string $businessFilter = 'all';

    public string $categoryFilter = 'all';

    public string $statusFilter = 'all';

    public string $auditSearch = '';

    public string $auditBusinessFilter = 'all';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatingBusinessFilter(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage('bookingsPage');
    }

    public function updatingAuditSearch(): void
    {
        $this->resetPage('auditPage');
    }

    public function updatingAuditBusinessFilter(): void
    {
        $this->resetPage('auditPage');
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = $status;
        $this->resetPage('bookingsPage');
    }

    public function resetBookingFilters(): void
    {
        $this->search = '';
        $this->businessFilter = 'all';
        $this->categoryFilter = 'all';
        $this->statusFilter = 'all';
        $this->resetPage('bookingsPage');
    }

    public function runExpirationCheck(SubscriptionService $subscriptionService): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $count = $subscriptionService->expireOverdueSubscriptions();

        $message = $count > 0
            ? "Auto-suspended {$count} expired ".($count === 1 ? 'business subscription.' : 'business subscriptions.')
            : 'All partner trials and subscriptions are up to date.';

        $this->dispatch('myres-toast', message: $message);
    }

    public function render(BusinessCategoryService $categoryService): View
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $businesses = Business::query()->with('businessCategory')->withCount('activeUnits')->orderBy('name')->get();

        $bookingsQuery = Booking::query()
            ->with(['business', 'slots.bookableUnit'])
            ->latest('id');

        $trimmedSearch = trim($this->search);
        if ($trimmedSearch !== '') {
            $like = '%'.mb_strtolower($trimmedSearch).'%';
            $bookingsQuery->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(booking_code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(customer_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(phone) LIKE ?', [$like])
                    ->orWhereHas('business', fn ($bq) => $bq->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        if ($this->businessFilter !== 'all') {
            $bookingsQuery->where('business_id', (int) $this->businessFilter);
        }

        if ($this->categoryFilter !== 'all') {
            $selectedCat = $categoryService->findBySlug($this->categoryFilter);
            if ($selectedCat !== null) {
                $bookingsQuery->whereHas('business', fn ($q) => $q->where('business_category_id', $selectedCat->id));
            }
        }

        if ($this->statusFilter !== 'all') {
            $bookingsQuery->where('status', $this->statusFilter);
        }

        $bookings = $bookingsQuery->paginate(12, ['*'], 'bookingsPage');

        $auditQuery = AuditLog::query()->with(['user', 'business'])->latest('id');

        if ($this->auditBusinessFilter !== 'all') {
            $auditQuery->where('business_id', (int) $this->auditBusinessFilter);
        }

        $trimmedAuditSearch = trim($this->auditSearch);
        if ($trimmedAuditSearch !== '') {
            $like = '%'.mb_strtolower($trimmedAuditSearch).'%';
            $auditQuery->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(action) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(subject) LIKE ?', [$like])
                    ->orWhereHas('business', fn ($bq) => $bq->whereRaw('LOWER(name) LIKE ?', [$like]))
                    ->orWhereHas('user', fn ($uq) => $uq->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        $auditLogs = $auditQuery->paginate(10, ['*'], 'auditPage');

        $totalBusinesses = $businesses->count();
        $totalUnits = BookableUnit::query()->where('is_active', true)->count();
        $paidCount = $businesses->filter(
            fn (Business $b) => ! $b->isSubscriptionSuspended() && ! $b->isInGracePeriod() && $b->subscription_status === SubscriptionStatus::Active
        )->count();
        $trialCount = $businesses->filter(
            fn (Business $b) => ! $b->isSubscriptionSuspended() && ! $b->isInGracePeriod() && $b->subscription_status === SubscriptionStatus::Trial
        )->count();
        $pastDueBusinesses = $businesses->filter(fn (Business $b) => $b->isInGracePeriod())->values();
        $pastDueCount = $pastDueBusinesses->count();
        $suspendedCount = $businesses->filter(fn (Business $b) => $b->isSubscriptionSuspended())->count();
        $expiringSoonBusinesses = $businesses->filter(fn (Business $b) => $b->isExpiringSoon(7))->values();
        $estimatedMrr = $paidCount * AdminReportService::monthlyPlanRate();

        $activeLocksCount = Booking::query()->whereIn('status', [
            BookingStatus::PendingVerification->value,
            BookingStatus::Confirmed->value,
            BookingStatus::CheckedIn->value,
        ])->count();

        $pendingVerificationCount = Booking::query()->where('status', BookingStatus::PendingVerification->value)->count();
        $waitlistedCount = Booking::query()->where('status', BookingStatus::Waitlisted->value)->count();
        $pendingPartnerApplicationsCount = PartnerApplication::query()->pending()->count();

        $hasActiveBookingFilters = $trimmedSearch !== ''
            || $this->businessFilter !== 'all'
            || $this->categoryFilter !== 'all'
            || $this->statusFilter !== 'all';

        return view('livewire.admin.admin-dashboard', [
            'businesses' => $businesses,
            'categories' => $categoryService->all(),
            'bookings' => $bookings,
            'auditLogs' => $auditLogs,
            'totalBusinesses' => $totalBusinesses,
            'totalUnits' => $totalUnits,
            'paidCount' => $paidCount,
            'trialCount' => $trialCount,
            'pastDueCount' => $pastDueCount,
            'pastDueBusinesses' => $pastDueBusinesses,
            'suspendedCount' => $suspendedCount,
            'estimatedMrr' => $estimatedMrr,
            'expiringSoonBusinesses' => $expiringSoonBusinesses,
            'activeLocksCount' => $activeLocksCount,
            'pendingVerificationCount' => $pendingVerificationCount,
            'waitlistedCount' => $waitlistedCount,
            'pendingPartnerApplicationsCount' => $pendingPartnerApplicationsCount,
            'hasActiveBookingFilters' => $hasActiveBookingFilters,
        ])->layoutData([
            'portal' => 'admin',
            'title' => 'Super Admin Operations Monitor | myreservation.space',
            'businessName' => 'All Partner Businesses',
        ]);
    }
}
