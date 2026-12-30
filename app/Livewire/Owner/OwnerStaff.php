<?php

namespace App\Livewire\Owner;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\User;
use App\Services\BusinessUserService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
class OwnerStaff extends Component
{
    use WithPagination;

    #[Locked]
    public Business $business;

    public string $search = '';

    public string $statusFilter = 'all';

    // Create Staff Modal
    public bool $showCreateModal = false;

    public string $newName = '';

    public string $newEmail = '';

    public string $newPassword = '';

    /** @var array<int, string> */
    public array $newPermissions = [];

    // Edit Staff Modal
    public bool $showEditModal = false;

    #[Locked]
    public ?int $editingStaffId = null;

    public string $editName = '';

    public string $editEmail = '';

    // Granular Permissions Modal
    public bool $showPermissionsModal = false;

    #[Locked]
    public ?int $permissionsStaffId = null;

    public string $permissionsStaffLabel = '';

    /** @var array<int, string> */
    public array $editPermissions = [];

    // Reset Password Modal
    public bool $showResetPasswordModal = false;

    #[Locked]
    public ?int $resetPasswordStaffId = null;

    public string $resetPasswordStaffLabel = '';

    public string $resetPasswordValue = '';

    public ?string $actionError = null;

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeOwnerAction();
        $this->newPermissions = StaffPermission::defaultValuesFor($this->business->supportsOpenPlay());
    }

    public function updatingSearch(): void
    {
        $this->resetPage('staffPage');
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage('staffPage');
    }

    public function closeAllModals(): void
    {
        $this->showCreateModal = false;
        $this->showEditModal = false;
        $this->showPermissionsModal = false;
        $this->showResetPasswordModal = false;
        $this->editingStaffId = null;
        $this->permissionsStaffId = null;
        $this->resetPasswordStaffId = null;
        $this->newPassword = '';
        $this->resetPasswordValue = '';
        $this->actionError = null;
    }

    public function openCreateModal(): void
    {
        $this->authorizeOwnerAction();
        $this->resetValidation();
        $this->actionError = null;
        $this->newName = '';
        $this->newEmail = '';
        $this->newPassword = '';
        $this->newPermissions = StaffPermission::defaultValuesFor($this->business->supportsOpenPlay());
        $this->showCreateModal = true;
    }

    public function applyNewPermissionPreset(string $presetKey): void
    {
        $this->authorizeOwnerAction();
        $presets = StaffPermission::presetsFor($this->business->supportsOpenPlay());
        if (isset($presets[$presetKey])) {
            $this->newPermissions = $presets[$presetKey]['permissions'];
        }
    }

    public function createStaff(BusinessUserService $userService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->actionError = null;

        $rateKey = 'owner:staff-mgmt:'.$actor->id;
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->actionError = "Too many staff account updates. Please wait {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $this->validate([
            'newName' => ['required', 'string', 'min:2', 'max:120'],
            'newEmail' => ['required', 'string', 'email', 'max:255'],
            'newPassword' => ['required', 'string', 'min:8', 'max:128'],
            'newPermissions' => ['array'],
            'newPermissions.*' => ['string', Rule::in(StaffPermission::values())],
        ]);

        try {
            $staff = $userService->createStaff(
                actor: $actor,
                business: $this->business,
                name: $this->newName,
                email: $this->newEmail,
                password: $this->newPassword,
                permissions: $this->newPermissions,
            );

            $this->newPassword = '';
            $this->showCreateModal = false;
            $this->dispatch('myres-toast', message: "Created staff account for {$staff->name}.");
        } catch (DomainException $e) {
            $this->addError('newEmail', $e->getMessage());
        }
    }

    public function openEditModal(int $staffId): void
    {
        $this->authorizeOwnerAction();
        $this->resetValidation();
        $this->actionError = null;

        $staff = $this->findBusinessStaff($staffId);
        $this->editingStaffId = $staff->id;
        $this->editName = $staff->name;
        $this->editEmail = $staff->email;
        $this->showEditModal = true;
    }

    public function saveStaff(BusinessUserService $userService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->actionError = null;

        if ($this->editingStaffId === null) {
            return;
        }

        $this->validate([
            'editName' => ['required', 'string', 'min:2', 'max:120'],
            'editEmail' => ['required', 'string', 'email', 'max:255'],
        ]);

        $staff = $this->findBusinessStaff($this->editingStaffId);

        try {
            $updated = $userService->updateStaff(
                actor: $actor,
                business: $this->business,
                target: $staff,
                name: $this->editName,
                email: $this->editEmail,
            );

            $this->closeAllModals();
            $this->dispatch('myres-toast', message: "Updated profile for {$updated->name}.");
        } catch (DomainException $e) {
            $this->addError('editEmail', $e->getMessage());
        }
    }

    public function openPermissionsModal(int $staffId): void
    {
        $this->authorizeOwnerAction();
        $this->resetValidation();
        $this->actionError = null;

        $staff = $this->findBusinessStaff($staffId);
        $this->permissionsStaffId = $staff->id;
        $this->permissionsStaffLabel = "{$staff->name} ({$staff->email})";
        $this->editPermissions = $staff->effectiveStaffPermissions();
        $this->showPermissionsModal = true;
    }

    public function applyEditPermissionPreset(string $presetKey): void
    {
        $this->authorizeOwnerAction();
        $presets = StaffPermission::presets();
        if (isset($presets[$presetKey])) {
            $this->editPermissions = $presets[$presetKey]['permissions'];
        }
    }

    public function saveStaffPermissions(BusinessUserService $userService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->actionError = null;

        if ($this->permissionsStaffId === null) {
            return;
        }

        $this->validate([
            'editPermissions' => ['array'],
            'editPermissions.*' => ['string', Rule::in(StaffPermission::values())],
        ]);

        $staff = $this->findBusinessStaff($this->permissionsStaffId);

        $updated = $userService->updateStaffPermissions(
            actor: $actor,
            business: $this->business,
            target: $staff,
            permissions: $this->editPermissions,
        );

        $this->closeAllModals();
        $this->dispatch('myres-toast', message: "Saved permissions for {$updated->name}.");
    }

    public function openResetPasswordModal(int $staffId): void
    {
        $this->authorizeOwnerAction();
        $this->resetValidation();
        $this->actionError = null;

        $staff = $this->findBusinessStaff($staffId);
        $this->resetPasswordStaffId = $staff->id;
        $this->resetPasswordStaffLabel = "{$staff->name} ({$staff->email})";
        $this->resetPasswordValue = '';
        $this->showResetPasswordModal = true;
    }

    public function confirmResetPassword(BusinessUserService $userService): void
    {
        $actor = $this->authorizeOwnerAction();
        $this->actionError = null;

        if ($this->resetPasswordStaffId === null) {
            return;
        }

        $rateKey = 'owner:staff-mgmt:'.$actor->id;
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->actionError = "Too many password updates. Please wait {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $this->validate([
            'resetPasswordValue' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        $staff = $this->findBusinessStaff($this->resetPasswordStaffId);

        $userService->resetStaffPassword(
            actor: $actor,
            business: $this->business,
            target: $staff,
            newPassword: $this->resetPasswordValue,
        );

        $this->resetPasswordValue = '';
        $this->closeAllModals();
        $this->dispatch('myres-toast', message: "Password updated and active sessions revoked for {$staff->name}.");
    }

    public function toggleStaffActive(int $staffId, BusinessUserService $userService): void
    {
        $actor = $this->authorizeOwnerAction();
        $staff = $this->findBusinessStaff($staffId);

        $nextActive = ! $staff->isActive();
        $updated = $userService->setStaffActive(
            actor: $actor,
            business: $this->business,
            target: $staff,
            active: $nextActive,
        );

        $this->dispatch(
            'myres-toast',
            message: $nextActive
                ? "Reactivated {$updated->name}'s staff access."
                : "Deactivated {$updated->name} and revoked active sessions.",
        );
    }

    public function render(): View
    {
        $this->authorizeOwnerAction();
        $this->business->refresh();

        $baseQuery = User::query()
            ->where('business_id', $this->business->id)
            ->where('role', UserRole::BusinessStaff->value);

        $totalStaffCount = (clone $baseQuery)->count();
        $activeStaffCount = (clone $baseQuery)->where('is_active', true)->count();

        $filteredQuery = (clone $baseQuery)->orderByDesc('is_active')->orderBy('name');

        if ($this->statusFilter === 'active') {
            $filteredQuery->where('is_active', true);
        } elseif ($this->statusFilter === 'deactivated') {
            $filteredQuery->where('is_active', false);
        }

        $trimmedSearch = trim($this->search);
        if ($trimmedSearch !== '') {
            $like = '%'.mb_strtolower($trimmedSearch).'%';
            $filteredQuery->where(function (Builder $q) use ($like): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
            });
        }

        $staffMembers = $filteredQuery->paginate(12, ['*'], 'staffPage');

        $supportsOpenPlay = $this->business->supportsOpenPlay();

        return view('livewire.owner.owner-staff', [
            'staffMembers' => $staffMembers,
            'totalStaffCount' => $totalStaffCount,
            'activeStaffCount' => $activeStaffCount,
            'maxStaffLimit' => BusinessUserService::MAX_STAFF_PER_BUSINESS,
            'allPermissions' => StaffPermission::availableCases($supportsOpenPlay),
            'permissionPresets' => StaffPermission::presetsFor($supportsOpenPlay),
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Staff & Permissions — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function findBusinessStaff(int $staffId): User
    {
        return User::query()
            ->where('business_id', $this->business->id)
            ->where('role', UserRole::BusinessStaff->value)
            ->findOrFail($staffId);
    }

    private function resolveBusiness(): Business
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Business::query()->firstOrFail();
        }

        if ($user->business === null) {
            abort(403, 'No business is assigned to this account.');
        }

        return $user->business;
    }

    private function authorizeOwnerAction(): User
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $this->business->id);

        if (! $actor->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $actor;
    }
}
