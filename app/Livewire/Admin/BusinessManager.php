<?php

namespace App\Livewire\Admin;

use App\Enums\BusinessCategory;
use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class BusinessManager extends Component
{
    public string $categoryFilter = 'all';

    public string $subscriptionFilter = 'all';

    // Onboard New Business Modal
    public bool $showOnboardModal = false;

    public string $newName = '';

    public string $newCategory = 'sports_court';

    public string $newUnitLabel = 'Court';

    public string $newAddress = '';

    public string $newContactPhone = '';

    public int $newMaxDailyHours = 2;

    public string $newUnitName = 'Unit 1';

    public float $newUnitRate = 350.0;

    public string $newOwnerName = '';

    public string $newOwnerEmail = '';

    public string $newOwnerPassword = '';

    // Manual Suspend Modal
    public bool $showSuspendModal = false;

    public ?int $suspendBusinessId = null;

    public string $suspendBusinessName = '';

    public string $suspensionReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function openOnboardModal(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();
        $this->showOnboardModal = true;
    }

    public function closeOnboardModal(): void
    {
        $this->showOnboardModal = false;
    }

    public function updatedNewCategory(string $value): void
    {
        $cat = BusinessCategory::tryFrom($value);
        if ($cat !== null) {
            $this->newUnitLabel = $cat->defaultUnitLabel();
            $this->newUnitName = $cat->defaultUnitLabel().' 1';
        }
    }

    public function createBusiness(AuditLogger $auditLogger): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $this->validate([
            'newName' => ['required', 'string', 'min:2', 'max:120'],
            'newCategory' => ['required', 'string'],
            'newUnitLabel' => ['required', 'string', 'min:2', 'max:40'],
            'newAddress' => ['required', 'string', 'min:4', 'max:255'],
            'newContactPhone' => ['required', 'string', 'min:7', 'max:32'],
            'newMaxDailyHours' => ['required', 'integer', 'min:1', 'max:12'],
            'newUnitName' => ['required', 'string', 'min:1', 'max:100'],
            'newUnitRate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'newOwnerEmail' => ['nullable', 'email', 'unique:users,email'],
            'newOwnerPassword' => ['nullable', 'required_with:newOwnerEmail', 'string', 'min:8'],
        ]);

        $category = BusinessCategory::tryFrom($this->newCategory) ?? BusinessCategory::Other;
        $baseSlug = Str::slug($this->newName) ?: 'business';
        $slug = $baseSlug;
        $suffix = 1;
        while (Business::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        $business = DB::transaction(function () use ($actor, $category, $slug, $auditLogger): Business {
            $business = Business::query()->create([
                'name' => trim($this->newName),
                'slug' => $slug,
                'category' => $category,
                'unit_label' => trim($this->newUnitLabel),
                'session_label' => $category->defaultSessionLabel(),
                'group_sessions_enabled' => false,
                'address' => trim($this->newAddress),
                'contact_phone' => trim($this->newContactPhone),
                'max_daily_hours_per_customer' => $this->newMaxDailyHours,
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(30),
                'is_manually_suspended' => false,
                'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::OnSite->value],
                'auto_confirm_bookings' => true,
                'payment_hold_minutes' => 15,
            ]);

            BookableUnit::query()->create([
                'business_id' => $business->id,
                'name' => trim($this->newUnitName),
                'rate' => (float) $this->newUnitRate,
                'slot_duration_minutes' => 60,
                'capacity' => 1,
                'is_active' => true,
            ]);

            if (trim($this->newOwnerEmail) !== '') {
                User::query()->create([
                    'name' => trim($this->newOwnerName) !== '' ? trim($this->newOwnerName) : "{$business->name} Owner",
                    'email' => trim($this->newOwnerEmail),
                    'password' => $this->newOwnerPassword,
                    'role' => UserRole::BusinessOwner,
                    'business_id' => $business->id,
                    'email_verified_at' => now(),
                ]);
            }

            $auditLogger->log(
                user: $actor,
                business: $business,
                action: 'business.onboarded',
                subject: $business->name,
                newValues: [
                    'category' => $category->value,
                    'subscription_status' => SubscriptionStatus::Trial->value,
                ],
            );

            return $business;
        });

        $this->reset([
            'newName', 'newAddress', 'newContactPhone', 'newOwnerName', 'newOwnerEmail', 'newOwnerPassword',
        ]);
        $this->showOnboardModal = false;
        $this->dispatch('rally-toast', message: "Onboarded {$business->name} with 30-day free trial.");
    }

    public function recordPayment(int $businessId, SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $business = Business::query()->findOrFail($businessId);
        $subscriptionService->recordPaymentAndExtend($actor, $business, 30);

        $this->dispatch('rally-toast', message: "Recorded ₱700 payment for {$business->name} (+30 days).");
    }

    public function openSuspendModal(int $businessId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $business = Business::query()->findOrFail($businessId);

        $this->suspendBusinessId = $business->id;
        $this->suspendBusinessName = $business->name;
        $this->suspensionReason = 'Unpaid ₱700 monthly SaaS invoice';
        $this->showSuspendModal = true;
    }

    public function closeSuspendModal(): void
    {
        $this->showSuspendModal = false;
        $this->suspendBusinessId = null;
        $this->suspensionReason = '';
    }

    public function confirmSuspend(SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->suspendBusinessId === null) {
            return;
        }

        $business = Business::query()->findOrFail($this->suspendBusinessId);
        $subscriptionService->manuallySuspend($actor, $business, $this->suspensionReason);

        $this->closeSuspendModal();
        $this->dispatch('rally-toast', message: "Suspended {$business->name}.");
    }

    public function reactivateBusiness(int $businessId, SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $business = Business::query()->findOrFail($businessId);
        $subscriptionService->reactivate($actor, $business);

        $this->dispatch('rally-toast', message: "Reactivated {$business->name}.");
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $query = Business::query()
            ->with(['bookableUnits', 'owners'])
            ->orderBy('name');

        if ($this->categoryFilter !== 'all' && BusinessCategory::tryFrom($this->categoryFilter) !== null) {
            $query->category($this->categoryFilter);
        }

        $businesses = $query->get();

        if ($this->subscriptionFilter === 'suspended') {
            $businesses = $businesses->filter(fn (Business $b) => $b->isSubscriptionSuspended())->values();
        } elseif ($this->subscriptionFilter !== 'all') {
            $businesses = $businesses->filter(
                fn (Business $b) => ! $b->isSubscriptionSuspended() && $b->subscription_status->value === $this->subscriptionFilter
            )->values();
        }

        return view('livewire.admin.business-manager', [
            'businesses' => $businesses,
            'categories' => BusinessCategory::cases(),
        ])->layoutData([
            'portal' => 'admin',
            'title' => 'Partner Businesses & SaaS Cutoffs — Super Admin | myreservation.store',
            'businessName' => 'All Partner Businesses',
        ]);
    }
}
