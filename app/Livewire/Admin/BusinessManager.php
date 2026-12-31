<?php

namespace App\Livewire\Admin;

use App\Enums\BusinessStatus;
use App\Enums\PricingModel;
use App\Enums\RoomType;
use App\Enums\SportType;
use App\Enums\StaffPermission;
use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Rules\PhilippineMobileNumber;
use App\Services\BusinessAdminService;
use App\Services\BusinessCategoryService;
use App\Services\BusinessUserService;
use App\Services\PartnerApplicationService;
use App\Services\SubscriptionService;
use App\Support\PhoneNormalizer;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
class BusinessManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = 'all';

    #[Url(except: 'all')]
    public string $subscriptionFilter = 'all';

    // Onboard New Business Modal
    public bool $showOnboardModal = false;

    public string $newName = '';

    public string $newCategory = 'sports_court';

    /** @var array<int, string> */
    public array $newSportTypes = [];

    public string $newUnitLabel = 'Court';

    public string $newAddress = '';

    public string $newContactPhone = '';

    public bool $newIsOpen24Hours = false;

    public string $newOperatingOpen = '06:00';

    public string $newOperatingClose = '22:00';

    public int $newMaxDailyHours = 2;

    public bool $newGroupSessionsEnabled = false;

    /** @var array<int, string> */
    public array $newEnabledBookingModes = ['per_hour'];

    public string $newCheckInTime = '14:00';

    public string $newCheckOutTime = '12:00';

    public int $newMaxAdvanceBookingDays = 14;

    public string $newUnitName = 'Court 1';

    public string $createUnitRoomType = '';

    public string $newUnitPricingModel = 'per_hour';

    public float $newUnitRate = 350.0;

    public int $newSlotDuration = 60;

    public string $newOwnerName = '';

    public string $newOwnerEmail = '';

    public string $newOwnerPassword = '';

    // Edit Business Modal
    public bool $showEditModal = false;

    public ?int $editBusinessId = null;

    public string $editName = '';

    public string $editCategory = 'sports_court';

    /** @var array<int, string> */
    public array $editSportTypes = [];

    public string $editStatus = 'active';

    public string $editUnitLabel = 'Court';

    public string $editSessionLabel = 'Open Play';

    public bool $editGroupSessionsEnabled = false;

    /** @var array<int, string> */
    public array $editEnabledBookingModes = ['per_hour'];

    public string $editCheckInTime = '14:00';

    public string $editCheckOutTime = '12:00';

    public int $editMaxAdvanceBookingDays = 14;

    public string $editAddress = '';

    public string $editContactPhone = '';

    public bool $editIsOpen24Hours = false;

    public string $editOperatingOpen = '06:00';

    public string $editOperatingClose = '22:00';

    public int $editMaxDailyHours = 2;

    // Add / Edit Bookable Unit Modal
    public bool $showUnitModal = false;

    public ?int $unitBusinessId = null;

    public string $unitBusinessName = '';

    public ?int $editingUnitId = null;

    public string $unitName = '';

    public string $unitDescription = '';

    public string $unitRoomType = '';

    public string $unitPricingModel = 'per_hour';

    public float $unitRate = 350.0;

    public int $unitSlotDuration = 60;

    public int $unitCapacity = 1;

    public bool $unitIsActive = true;

    // Manage Business Team Accounts Modal (Owners & Staff)
    public bool $showOwnerModal = false;

    #[Locked]
    public ?int $ownerBusinessId = null;

    public string $ownerBusinessName = '';

    public string $assignUserRole = 'business_owner';

    public string $assignOwnerName = '';

    public string $assignOwnerEmail = '';

    public string $assignOwnerPassword = '';

    /** @var array<int, string> */
    public array $assignStaffPermissions = [];

    #[Locked]
    public ?int $editingUserId = null;

    public string $editUserName = '';

    public string $editUserEmail = '';

    public string $editUserRole = 'business_owner';

    /** @var array<int, string> */
    public array $editStaffPermissions = [];

    #[Locked]
    public ?int $resetOwnerId = null;

    public string $resetOwnerPassword = '';

    // Billing & Renewal Options Modal
    public bool $showBillingModal = false;

    public ?int $billingBusinessId = null;

    public string $billingBusinessName = '';

    public int $billingDays = 30;

    public string $billingChannel = 'GCash';

    public int $trialExtendDays = 14;

    // Manual Suspend Modal
    public bool $showSuspendModal = false;

    public ?int $suspendBusinessId = null;

    public string $suspendBusinessName = '';

    public string $suspensionReason = '';

    // Partner Application Review Modals
    public bool $showApproveAppModal = false;

    public bool $showRejectAppModal = false;

    public ?int $reviewingAppId = null;

    public string $reviewingAppName = '';

    public string $reviewingAppEmail = '';

    public string $approveOwnerPassword = '';

    public ?string $approveAppError = null;

    public bool $reviewingAppHasDuplicateName = false;

    public bool $reviewingAppHasPresetPassword = false;

    public string $rejectAppReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage('businessesPage');
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage('businessesPage');
    }

    public function updatingSubscriptionFilter(): void
    {
        $this->resetPage('businessesPage');
    }

    public function closeAllModals(): void
    {
        $this->showOnboardModal = false;
        $this->showEditModal = false;
        $this->showUnitModal = false;
        $this->showOwnerModal = false;
        $this->showBillingModal = false;
        $this->showSuspendModal = false;
        $this->showApproveAppModal = false;
        $this->showRejectAppModal = false;
        $this->reviewingAppId = null;
        $this->approveOwnerPassword = '';
        $this->approveAppError = null;
        $this->reviewingAppHasDuplicateName = false;
        $this->reviewingAppHasPresetPassword = false;
        $this->rejectAppReason = '';
        $this->editingUserId = null;
        $this->resetOwnerId = null;
        $this->resetOwnerPassword = '';
        $this->assignOwnerPassword = '';
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = 'all';
        $this->subscriptionFilter = 'all';
        $this->resetPage('businessesPage');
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

    /* =====================================================================
       Onboard New Business
    ===================================================================== */
    public function openOnboardModal(BusinessCategoryService $categoryService): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();

        $defaultCat = $categoryService->findActiveBySlug($this->newCategory)
            ?? $categoryService->active()->first();

        if ($defaultCat !== null) {
            $this->newCategory = $defaultCat->slug;
            $this->newUnitLabel = $defaultCat->defaultUnitLabel();
            $this->newUnitName = $defaultCat->defaultUnitLabel().' 1';
            $this->newGroupSessionsEnabled = $defaultCat->default_group_sessions_enabled;
            $this->newEnabledBookingModes = $defaultCat->defaultBookingModes();
            $this->newUnitPricingModel = $defaultCat->primaryDefaultPricingModel()->value;
            $this->newIsOpen24Hours = $defaultCat->hasLodgingDefaultModes();
            $this->newMaxAdvanceBookingDays = $defaultCat->defaultMaxAdvanceBookingDays();
        }

        $this->newSportTypes = [];
        $this->createUnitRoomType = '';
        $this->showOnboardModal = true;
    }

    public function closeOnboardModal(): void
    {
        $this->showOnboardModal = false;
    }

    public function updatedNewCategory(string $value, BusinessCategoryService $categoryService): void
    {
        if ($value !== 'sports_court') {
            $this->newSportTypes = [];
        }

        $cat = $categoryService->findActiveBySlug($value);
        if ($cat !== null) {
            $this->newUnitLabel = $cat->defaultUnitLabel();
            $this->newUnitName = $cat->defaultUnitLabel().' 1';
            $this->newGroupSessionsEnabled = $cat->default_group_sessions_enabled;
            $this->newEnabledBookingModes = $cat->defaultBookingModes();
            $this->newUnitPricingModel = $cat->primaryDefaultPricingModel()->value;
            $this->newIsOpen24Hours = $cat->hasLodgingDefaultModes();
            $this->newMaxAdvanceBookingDays = $cat->defaultMaxAdvanceBookingDays();
        }
    }

    public function createBusiness(BusinessAdminService $adminService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $this->validate([
            'newName' => [
                'required',
                'string',
                'min:2',
                'max:120',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $clean = BusinessAdminService::cleanBusinessName((string) $value);
                    if (BusinessAdminService::businessNameExists($clean)) {
                        $fail("A business named \"{$clean}\" is already listed on the platform.");
                    }
                },
            ],
            'newCategory' => ['required', 'string', Rule::exists('business_categories', 'slug')->where('is_active', true)],
            'newSportTypes' => $this->newCategory === 'sports_court' ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'newSportTypes.*' => ['string', Rule::in(SportType::values())],
            'newUnitLabel' => ['required', 'string', 'min:2', 'max:40'],
            'newAddress' => ['required', 'string', 'min:4', 'max:255'],
            'newContactPhone' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
            'newIsOpen24Hours' => ['boolean'],
            'newOperatingOpen' => $this->newIsOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i'],
            'newOperatingClose' => $this->newIsOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i', 'after:newOperatingOpen'],
            'newMaxDailyHours' => ['required', 'integer', 'min:1', 'max:24'],
            'newEnabledBookingModes' => ['required', 'array', 'min:1'],
            'newEnabledBookingModes.*' => ['string', Rule::in(PricingModel::values())],
            'newCheckInTime' => ['required', 'date_format:H:i'],
            'newCheckOutTime' => ['required', 'date_format:H:i'],
            'newMaxAdvanceBookingDays' => ['required', 'integer', 'min:1', 'max:365'],
            'newUnitName' => ['required', 'string', 'min:2', 'max:80'],
            'createUnitRoomType' => ['nullable', 'string', Rule::in(array_merge([''], RoomType::values()))],
            'newUnitPricingModel' => ['required', 'string', Rule::in(PricingModel::values())],
            'newUnitRate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'newSlotDuration' => ['required', 'integer', 'in:30,45,60,90,120'],
            'newOwnerName' => ['nullable', 'string', 'min:2', 'max:100'],
            'newOwnerEmail' => ['nullable', 'email', 'unique:users,email'],
            'newOwnerPassword' => [
                'nullable',
                'required_with:newOwnerEmail',
                'string',
                'min:8',
                'max:128',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && $value !== '' && trim($value) === '') {
                        $fail('Owner password cannot be spaces only.');
                    }
                },
            ],
        ], [
            'newSportTypes.required' => 'Please select at least one sport for Sports & Courts.',
            'newSportTypes.min' => 'Please select at least one sport for Sports & Courts.',
            'newContactPhone.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09178001234).',
        ]);

        try {
            $business = $adminService->onboardBusiness($actor, [
                'name' => $this->newName,
                'category' => $this->newCategory,
                'sport_types' => $this->newCategory === 'sports_court' ? SportType::sanitizeValues($this->newSportTypes) : [],
                'unit_label' => $this->newUnitLabel,
                'address' => $this->newAddress,
                'contact_phone' => $this->newContactPhone,
                'is_open_24_hours' => $this->newIsOpen24Hours,
                'operating_open_time' => $this->newOperatingOpen,
                'operating_close_time' => $this->newOperatingClose,
                'max_daily_hours_per_customer' => $this->newMaxDailyHours,
                'group_sessions_enabled' => $this->newGroupSessionsEnabled,
                'enabled_booking_modes' => PricingModel::sanitizeValues($this->newEnabledBookingModes),
                'check_in_time' => $this->newCheckInTime,
                'check_out_time' => $this->newCheckOutTime,
                'max_advance_booking_days' => $this->newMaxAdvanceBookingDays,
                'unit_name' => $this->newUnitName,
                'room_type' => $this->createUnitRoomType !== '' ? $this->createUnitRoomType : null,
                'unit_pricing_model' => $this->newUnitPricingModel,
                'unit_rate' => $this->newUnitRate,
                'slot_duration_minutes' => $this->newSlotDuration,
                'owner_name' => $this->newOwnerName,
                'owner_email' => $this->newOwnerEmail,
                'owner_password' => $this->newOwnerPassword,
            ]);
        } catch (DomainException $e) {
            $this->addError('newName', $e->getMessage());

            return;
        }

        $this->reset([
            'newName', 'newSportTypes', 'newAddress', 'newContactPhone', 'newOwnerName', 'newOwnerEmail', 'newOwnerPassword', 'createUnitRoomType',
        ]);
        $this->showOnboardModal = false;
        $this->dispatch('myres-toast', message: "Onboarded {$business->name} with 30-day free trial.");
    }

    /* =====================================================================
       Edit Existing Business
    ===================================================================== */
    public function openEditModal(int $businessId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();

        $business = Business::query()->with(['businessCategory', 'bookableUnits'])->findOrFail($businessId);

        $this->editBusinessId = $business->id;
        $this->editName = $business->name;
        $this->editCategory = $business->categorySlug();
        $this->editSportTypes = $business->sportTypeValues();
        if ($business->isSportsCategory() && $this->editSportTypes === []) {
            $inferred = SportType::inferFromText(implode(' ', array_filter([
                $business->name,
                $business->description,
                $business->bookableUnits->pluck('name')->implode(' '),
            ])));
            if ($inferred !== []) {
                $this->editSportTypes = $inferred;
            }
        }
        $this->editStatus = $business->status->value;
        $this->editUnitLabel = $business->unit_label;
        $this->editSessionLabel = $business->session_label;
        $this->editGroupSessionsEnabled = $business->group_sessions_enabled;
        $this->editEnabledBookingModes = $business->enabledBookingModeValues();
        $this->editCheckInTime = substr($business->normalizedCheckInTime(), 0, 5);
        $this->editCheckOutTime = substr($business->normalizedCheckOutTime(), 0, 5);
        $this->editMaxAdvanceBookingDays = $business->effectiveAdvanceBookingDays();
        $this->editAddress = $business->address;
        $this->editContactPhone = PhoneNormalizer::normalize((string) $business->contact_phone);
        $this->editIsOpen24Hours = $business->isOpen24Hours();
        $this->editOperatingOpen = substr((string) $business->operating_open_time, 0, 5);
        $this->editOperatingClose = substr((string) $business->operating_close_time, 0, 5);
        $this->editMaxDailyHours = $business->max_daily_hours_per_customer;
        $this->showEditModal = true;
    }

    public function updatedEditCategory(string $value): void
    {
        if ($value !== 'sports_court') {
            $this->editSportTypes = [];
        }
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editBusinessId = null;
        $this->editSportTypes = [];
    }

    public function saveBusiness(BusinessAdminService $adminService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->editBusinessId === null) {
            return;
        }

        $editBusinessId = $this->editBusinessId;

        $this->validate([
            'editName' => [
                'required',
                'string',
                'min:2',
                'max:120',
                function (string $attribute, mixed $value, \Closure $fail) use ($editBusinessId): void {
                    $clean = BusinessAdminService::cleanBusinessName((string) $value);
                    if (BusinessAdminService::businessNameExists($clean, $editBusinessId)) {
                        $fail("A business named \"{$clean}\" is already listed on the platform.");
                    }
                },
            ],
            'editCategory' => ['required', 'string', Rule::exists('business_categories', 'slug')],
            'editSportTypes' => $this->editCategory === 'sports_court' ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'editSportTypes.*' => ['string', Rule::in(SportType::values())],
            'editStatus' => ['required', 'in:active,inactive'],
            'editUnitLabel' => ['required', 'string', 'min:2', 'max:40'],
            'editSessionLabel' => ['required', 'string', 'min:2', 'max:50'],
            'editAddress' => ['required', 'string', 'min:4', 'max:255'],
            'editContactPhone' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
            'editIsOpen24Hours' => ['boolean'],
            'editOperatingOpen' => $this->editIsOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i'],
            'editOperatingClose' => $this->editIsOpen24Hours ? ['nullable', 'date_format:H:i'] : ['required', 'date_format:H:i', 'after:editOperatingOpen'],
            'editMaxDailyHours' => ['required', 'integer', 'min:1', 'max:24'],
            'editEnabledBookingModes' => ['required', 'array', 'min:1'],
            'editEnabledBookingModes.*' => ['string', Rule::in(PricingModel::values())],
            'editCheckInTime' => ['required', 'date_format:H:i'],
            'editCheckOutTime' => ['required', 'date_format:H:i'],
            'editMaxAdvanceBookingDays' => ['required', 'integer', 'min:1', 'max:365'],
        ], [
            'editSportTypes.required' => 'Please select at least one sport for Sports & Courts.',
            'editSportTypes.min' => 'Please select at least one sport for Sports & Courts.',
            'editContactPhone.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09178001234).',
        ]);

        $business = Business::query()->findOrFail($this->editBusinessId);

        try {
            $updated = $adminService->updateBusiness($actor, $business, [
                'name' => $this->editName,
                'category' => $this->editCategory,
                'sport_types' => $this->editCategory === 'sports_court' ? SportType::sanitizeValues($this->editSportTypes) : [],
                'status' => $this->editStatus,
                'unit_label' => $this->editUnitLabel,
                'session_label' => $this->editSessionLabel,
                'group_sessions_enabled' => $this->editGroupSessionsEnabled,
                'enabled_booking_modes' => PricingModel::sanitizeValues($this->editEnabledBookingModes),
                'check_in_time' => $this->editCheckInTime,
                'check_out_time' => $this->editCheckOutTime,
                'max_advance_booking_days' => $this->editMaxAdvanceBookingDays,
                'address' => $this->editAddress,
                'contact_phone' => $this->editContactPhone,
                'is_open_24_hours' => $this->editIsOpen24Hours,
                'operating_open_time' => $this->editOperatingOpen,
                'operating_close_time' => $this->editOperatingClose,
                'max_daily_hours_per_customer' => $this->editMaxDailyHours,
            ]);
        } catch (DomainException $e) {
            $this->addError('editName', $e->getMessage());

            return;
        }

        $this->closeEditModal();
        $this->dispatch('myres-toast', message: "Updated {$updated->name}.");
    }

    /* =====================================================================
       Manage Bookable Units (Add / Edit / Toggle Active)
    ===================================================================== */
    public function openUnitModal(int $businessId, ?int $unitId = null): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();

        $business = Business::query()->withCount('bookableUnits')->findOrFail($businessId);
        $this->unitBusinessId = $business->id;
        $this->unitBusinessName = $business->name;

        if ($unitId !== null) {
            $unit = BookableUnit::query()
                ->where('business_id', $business->id)
                ->findOrFail($unitId);

            $this->editingUnitId = $unit->id;
            $this->unitName = $unit->name;
            $this->unitDescription = (string) ($unit->description ?? '');
            $this->unitRoomType = $unit->room_type?->value ?? '';
            $this->unitPricingModel = ($unit->pricing_model ?? PricingModel::PerHour)->value;
            $this->unitRate = (float) $unit->rate;
            $this->unitSlotDuration = $unit->slot_duration_minutes;
            $this->unitCapacity = $unit->capacity;
            $this->unitIsActive = $unit->is_active;
        } else {
            $nextNumber = $business->bookable_units_count + 1;
            $this->editingUnitId = null;
            $this->unitName = "{$business->unit_label} {$nextNumber}";
            $this->unitDescription = '';
            $this->unitRoomType = '';
            $this->unitPricingModel = $business->defaultPricingModel()->value;
            $this->unitRate = max(0.0, $business->startingRate() ?: 350.0);
            $this->unitSlotDuration = 60;
            $this->unitCapacity = 1;
            $this->unitIsActive = true;
        }

        $this->showUnitModal = true;
    }

    public function closeUnitModal(): void
    {
        $this->showUnitModal = false;
        $this->unitBusinessId = null;
        $this->editingUnitId = null;
        $this->unitRoomType = '';
    }

    public function saveUnit(BusinessAdminService $adminService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->unitBusinessId === null) {
            return;
        }

        $this->validate([
            'unitName' => ['required', 'string', 'min:2', 'max:80'],
            'unitDescription' => ['nullable', 'string', 'max:255'],
            'unitRoomType' => ['nullable', 'string', Rule::in(array_merge([''], RoomType::values()))],
            'unitPricingModel' => ['required', 'string', Rule::in(PricingModel::values())],
            'unitRate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'unitSlotDuration' => ['required', 'integer', 'in:30,45,60,90,120'],
            'unitCapacity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $business = Business::query()->findOrFail($this->unitBusinessId);
        $payload = [
            'name' => $this->unitName,
            'description' => $this->unitDescription,
            'room_type' => $this->unitRoomType !== '' ? $this->unitRoomType : null,
            'pricing_model' => $this->unitPricingModel,
            'rate' => $this->unitRate,
            'slot_duration_minutes' => $this->unitSlotDuration,
            'capacity' => $this->unitCapacity,
            'is_active' => $this->unitIsActive,
        ];

        if ($this->editingUnitId !== null) {
            $unit = BookableUnit::query()->where('business_id', $business->id)->findOrFail($this->editingUnitId);
            $saved = $adminService->updateUnit($actor, $unit, $payload);
            $message = "Updated {$saved->name} for {$business->name}.";
        } else {
            $saved = $adminService->addUnit($actor, $business, $payload);
            $message = "Added {$saved->name} to {$business->name}.";
        }

        $this->closeUnitModal();
        $this->dispatch('myres-toast', message: $message);
    }

    public function toggleUnitActive(int $unitId, BusinessAdminService $adminService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $unit = BookableUnit::query()->findOrFail($unitId);
        $toggled = $adminService->toggleUnitActive($actor, $unit);

        $stateLabel = $toggled->is_active ? 'activated' : 'paused';
        $this->dispatch('myres-toast', message: "{$toggled->name} {$stateLabel}.");
    }

    /* =====================================================================
       Manage Business Team Accounts (Owners & Staff Profiles)
    ===================================================================== */
    public function openOwnerModal(int $businessId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();

        $business = Business::query()->findOrFail($businessId);
        $this->ownerBusinessId = $business->id;
        $this->ownerBusinessName = $business->name;
        $this->assignUserRole = UserRole::BusinessOwner->value;
        $this->assignOwnerName = '';
        $this->assignOwnerEmail = '';
        $this->assignOwnerPassword = '';
        $this->assignStaffPermissions = StaffPermission::defaultValues();
        $this->editingUserId = null;
        $this->editUserName = '';
        $this->editUserEmail = '';
        $this->editUserRole = UserRole::BusinessOwner->value;
        $this->editStaffPermissions = StaffPermission::defaultValues();
        $this->resetOwnerId = null;
        $this->resetOwnerPassword = '';
        $this->showOwnerModal = true;
    }

    public function closeOwnerModal(): void
    {
        $this->showOwnerModal = false;
        $this->ownerBusinessId = null;
        $this->editingUserId = null;
        $this->resetOwnerId = null;
        $this->resetOwnerPassword = '';
        $this->assignOwnerPassword = '';
    }

    public function assignOwner(BusinessUserService $userService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->ownerBusinessId === null) {
            return;
        }

        $this->validate([
            'assignUserRole' => ['required', 'string', Rule::in([UserRole::BusinessOwner->value, UserRole::BusinessStaff->value])],
            'assignOwnerName' => ['required', 'string', 'min:2', 'max:120'],
            'assignOwnerEmail' => ['required', 'email', 'unique:users,email'],
            'assignOwnerPassword' => ['required', 'string', 'min:8', 'max:128'],
            'assignStaffPermissions' => ['array'],
            'assignStaffPermissions.*' => ['string', Rule::in(StaffPermission::values())],
        ]);

        $business = Business::query()->findOrFail($this->ownerBusinessId);
        $role = UserRole::from($this->assignUserRole);

        try {
            $user = $userService->createBusinessUser(
                actor: $actor,
                business: $business,
                role: $role,
                name: $this->assignOwnerName,
                email: $this->assignOwnerEmail,
                password: $this->assignOwnerPassword,
                permissions: $role === UserRole::BusinessStaff ? $this->assignStaffPermissions : null,
            );

            $this->reset(['assignOwnerName', 'assignOwnerEmail', 'assignOwnerPassword']);
            $this->assignStaffPermissions = StaffPermission::defaultValues();
            $roleLabel = $role === UserRole::BusinessStaff ? 'staff' : 'owner';
            $this->dispatch('myres-toast', message: "Assigned {$user->email} as {$roleLabel} of {$business->name}.");
        } catch (DomainException $e) {
            $this->addError('assignOwnerEmail', $e->getMessage());
        }
    }

    public function startEditBusinessUser(int $userId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        if ($this->ownerBusinessId === null) {
            return;
        }

        $this->resetValidation();
        $this->resetOwnerId = null;
        $this->resetOwnerPassword = '';

        $target = User::query()
            ->where('business_id', $this->ownerBusinessId)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BusinessStaff->value])
            ->findOrFail($userId);

        $this->editingUserId = $target->id;
        $this->editUserName = $target->name;
        $this->editUserEmail = $target->email;
        $this->editUserRole = $target->role?->value ?? UserRole::BusinessOwner->value;
        $this->editStaffPermissions = $target->isBusinessStaff()
            ? $target->effectiveStaffPermissions()
            : StaffPermission::defaultValues();
    }

    public function cancelEditBusinessUser(): void
    {
        $this->editingUserId = null;
        $this->editUserName = '';
        $this->editUserEmail = '';
    }

    public function saveBusinessUser(BusinessUserService $userService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->editingUserId === null || $this->ownerBusinessId === null) {
            return;
        }

        $this->validate([
            'editUserName' => ['required', 'string', 'min:2', 'max:120'],
            'editUserEmail' => ['required', 'email', 'max:255'],
            'editUserRole' => ['required', 'string', Rule::in([UserRole::BusinessOwner->value, UserRole::BusinessStaff->value])],
            'editStaffPermissions' => ['array'],
            'editStaffPermissions.*' => ['string', Rule::in(StaffPermission::values())],
        ]);

        $business = Business::query()->findOrFail($this->ownerBusinessId);
        $target = User::query()
            ->where('business_id', $business->id)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BusinessStaff->value])
            ->findOrFail($this->editingUserId);

        $role = UserRole::from($this->editUserRole);

        try {
            $updated = $userService->updateBusinessUser(
                actor: $actor,
                business: $business,
                target: $target,
                name: $this->editUserName,
                email: $this->editUserEmail,
                role: $role,
                permissions: $role === UserRole::BusinessStaff ? $this->editStaffPermissions : null,
            );

            $this->cancelEditBusinessUser();
            $this->dispatch('myres-toast', message: "Updated profile for {$updated->name} ({$updated->role?->label()}).");
        } catch (DomainException $e) {
            $this->addError('editUserEmail', $e->getMessage());
        }
    }

    public function toggleBusinessUserActive(int $userId, BusinessUserService $userService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->ownerBusinessId === null) {
            return;
        }

        $business = Business::query()->findOrFail($this->ownerBusinessId);
        $target = User::query()
            ->where('business_id', $business->id)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BusinessStaff->value])
            ->findOrFail($userId);

        $nextActive = ! $target->isActive();
        $updated = $userService->setBusinessUserActive($actor, $business, $target, $nextActive);

        $this->dispatch(
            'myres-toast',
            message: $nextActive
                ? "Reactivated {$updated->email}."
                : "Deactivated {$updated->email} and revoked active sessions.",
        );
    }

    public function startPasswordReset(int $ownerUserId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation('resetOwnerPassword');
        $this->editingUserId = null;
        $this->resetOwnerId = $ownerUserId;
        $this->resetOwnerPassword = '';
    }

    public function cancelPasswordReset(): void
    {
        $this->resetOwnerId = null;
        $this->resetOwnerPassword = '';
    }

    public function confirmPasswordReset(BusinessUserService $userService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->resetOwnerId === null || $this->ownerBusinessId === null) {
            return;
        }

        $this->validate([
            'resetOwnerPassword' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        $business = Business::query()->findOrFail($this->ownerBusinessId);
        $target = User::query()
            ->where('business_id', $business->id)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BusinessStaff->value])
            ->findOrFail($this->resetOwnerId);

        $userService->resetBusinessUserPassword($actor, $business, $target, $this->resetOwnerPassword);

        $this->resetOwnerId = null;
        $this->resetOwnerPassword = '';
        $this->dispatch('myres-toast', message: "Updated password for {$target->email}.");
    }

    /* =====================================================================
       SaaS Billing, Renewals, Trial Extension & Cutoffs
    ===================================================================== */
    public function recordPayment(int $businessId, SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $business = Business::query()->findOrFail($businessId);
        $subscriptionService->recordPaymentAndExtend($actor, $business, 30);

        $this->dispatch('myres-toast', message: "Recorded ₱700 payment for {$business->name} (+30 days).");
    }

    public function openBillingModal(int $businessId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();

        $business = Business::query()->findOrFail($businessId);
        $this->billingBusinessId = $business->id;
        $this->billingBusinessName = $business->name;
        $this->billingDays = 30;
        $this->billingChannel = 'GCash';
        $this->trialExtendDays = 14;
        $this->showBillingModal = true;
    }

    public function closeBillingModal(): void
    {
        $this->showBillingModal = false;
        $this->billingBusinessId = null;
    }

    public function recordCustomPayment(SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->billingBusinessId === null) {
            return;
        }

        $this->validate([
            'billingDays' => ['required', 'integer', 'in:30,60,90,180,365'],
            'billingChannel' => ['required', 'string', 'in:GCash,GoTyme,MariBank,Cash'],
        ]);

        $business = Business::query()->findOrFail($this->billingBusinessId);
        $subscriptionService->recordPaymentAndExtend(
            actor: $actor,
            business: $business,
            days: $this->billingDays,
            paymentChannel: $this->billingChannel,
        );

        $this->closeBillingModal();
        $this->dispatch('myres-toast', message: "Recorded {$this->billingChannel} renewal for {$business->name} (+{$this->billingDays} days).");
    }

    public function extendBusinessTrial(SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->billingBusinessId === null) {
            return;
        }

        $this->validate([
            'trialExtendDays' => ['required', 'integer', 'in:7,14,30'],
        ]);

        $business = Business::query()->findOrFail($this->billingBusinessId);
        $subscriptionService->extendTrial($actor, $business, $this->trialExtendDays);

        $this->closeBillingModal();
        $this->dispatch('myres-toast', message: "Extended {$business->name} trial by +{$this->trialExtendDays} days.");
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
        $this->dispatch('myres-toast', message: "Suspended {$business->name}.");
    }

    public function reactivateBusiness(int $businessId, SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $business = Business::query()->findOrFail($businessId);
        $subscriptionService->reactivate($actor, $business);

        $this->dispatch('myres-toast', message: "Reactivated {$business->name}.");
    }

    /* =====================================================================
       Self-Service Partner Applications (Approve / Decline)
    ===================================================================== */
    public function openApproveApplicationModal(int $applicationId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();

        $application = PartnerApplication::query()->pending()->findOrFail($applicationId);
        $this->reviewingAppId = $application->id;
        $this->reviewingAppName = $application->business_name;
        $this->reviewingAppEmail = $application->contact_email;
        $this->approveOwnerPassword = '';
        $this->reviewingAppHasPresetPassword = $application->hasPresetOwnerPassword();
        $this->reviewingAppHasDuplicateName = BusinessAdminService::businessNameExists($application->business_name);
        $this->approveAppError = $this->reviewingAppHasDuplicateName
            ? "Cannot approve: a business named \"{$application->business_name}\" is already listed. Decline this duplicate application instead."
            : null;
        $this->showApproveAppModal = true;
    }

    public function closeApproveApplicationModal(): void
    {
        $this->showApproveAppModal = false;
        $this->reviewingAppId = null;
        $this->approveOwnerPassword = '';
        $this->approveAppError = null;
        $this->reviewingAppHasDuplicateName = false;
        $this->reviewingAppHasPresetPassword = false;
    }

    public function confirmApproveApplication(PartnerApplicationService $applicationService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->reviewingAppId === null) {
            return;
        }

        $this->approveAppError = null;

        $this->validate([
            'approveOwnerPassword' => [
                'nullable',
                'string',
                'min:8',
                'max:128',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && $value !== '' && trim($value) === '') {
                        $fail('Password override cannot be spaces only.');
                    }
                },
            ],
        ]);

        $application = PartnerApplication::query()->findOrFail($this->reviewingAppId);

        $requestedOwnerLogin = $this->approveOwnerPassword !== '' || $application->hasPresetOwnerPassword();

        try {
            $business = $applicationService->approveApplication(
                actor: $actor,
                application: $application,
                ownerPassword: $requestedOwnerLogin ? $this->approveOwnerPassword : null,
            );
        } catch (DomainException $e) {
            $this->approveAppError = $e->getMessage();
            $this->reviewingAppHasDuplicateName = BusinessAdminService::businessNameExists($application->business_name);
            $this->dispatch('myres-toast', message: $e->getMessage());

            return;
        }

        $ownerSkippedDueToExistingEmail = $requestedOwnerLogin && $business->owners->isEmpty();

        $this->closeApproveApplicationModal();
        $this->dispatch(
            'myres-toast',
            message: $ownerSkippedDueToExistingEmail
                ? "Approved {$business->name} on a 30-day free trial. Note: {$application->contact_email} already has an account — assign an owner manually under Team."
                : "Approved {$business->name} on a 30-day free trial."
        );
    }

    public function openRejectApplicationModal(int $applicationId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();

        $application = PartnerApplication::query()->pending()->findOrFail($applicationId);
        $this->reviewingAppId = $application->id;
        $this->reviewingAppName = $application->business_name;
        $this->rejectAppReason = '';
        $this->showRejectAppModal = true;
    }

    public function closeRejectApplicationModal(): void
    {
        $this->showRejectAppModal = false;
        $this->reviewingAppId = null;
        $this->rejectAppReason = '';
    }

    public function confirmRejectApplication(PartnerApplicationService $applicationService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->reviewingAppId === null) {
            return;
        }

        $this->validate([
            'rejectAppReason' => ['nullable', 'string', 'max:255'],
        ]);

        $application = PartnerApplication::query()->findOrFail($this->reviewingAppId);

        try {
            $declined = $applicationService->rejectApplication($actor, $application, $this->rejectAppReason);
        } catch (DomainException $e) {
            $this->closeRejectApplicationModal();
            $this->dispatch('myres-toast', message: $e->getMessage());

            return;
        }

        $this->closeRejectApplicationModal();
        $this->dispatch('myres-toast', message: "Declined application for {$declined->business_name}.");
    }

    public function render(BusinessCategoryService $categoryService): View
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $allCategories = $categoryService->all();
        $activeCategories = $categoryService->active();

        $pendingApplications = PartnerApplication::query()
            ->pending()
            ->with('businessCategory')
            ->latest('id')
            ->get();

        $listedBusinessNames = Business::query()
            ->pluck('name')
            ->map(static fn (string $name): string => BusinessAdminService::normalizeBusinessName($name))
            ->flip()
            ->all();

        $duplicateApplicationIds = $pendingApplications
            ->filter(fn (PartnerApplication $app): bool => isset($listedBusinessNames[BusinessAdminService::normalizeBusinessName($app->business_name)]))
            ->pluck('id')
            ->flip()
            ->all();

        $query = Business::query()
            ->with([
                'businessCategory',
                'bookableUnits' => fn ($q) => $q->orderBy('name'),
                'owners' => fn ($q) => $q->orderBy('name'),
                'staff' => fn ($q) => $q->orderBy('name'),
            ])
            ->withSum(
                ['subscriptionPayments as lifetime_saas_paid' => fn ($q) => $q->where('status', SubscriptionPaymentStatus::Approved->value)],
                'amount',
            )
            ->orderBy('name');

        if ($this->categoryFilter !== 'all') {
            $selectedCat = $categoryService->findBySlug($this->categoryFilter);
            if ($selectedCat !== null) {
                $query->where('business_category_id', $selectedCat->id);
            }
        }

        $trimmedSearch = trim($this->search);
        if ($trimmedSearch !== '') {
            $like = '%'.mb_strtolower($trimmedSearch).'%';
            $query->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(address) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(contact_phone) LIKE ?', [$like])
                    ->orWhereHas('owners', fn ($oq) => $oq->whereRaw('LOWER(email) LIKE ?', [$like])->orWhereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        $allMatching = $query->get();

        if ($this->subscriptionFilter === 'suspended') {
            $filtered = $allMatching->filter(fn (Business $b) => $b->isSubscriptionSuspended())->values();
        } elseif ($this->subscriptionFilter === 'past_due') {
            $filtered = $allMatching->filter(fn (Business $b) => $b->isInGracePeriod())->values();
        } elseif ($this->subscriptionFilter === 'expiring') {
            $filtered = $allMatching->filter(fn (Business $b) => $b->isExpiringSoon(7))->values();
        } elseif ($this->subscriptionFilter !== 'all') {
            $filtered = $allMatching->filter(
                fn (Business $b) => ! $b->isSubscriptionSuspended() && ! $b->isInGracePeriod() && $b->subscription_status->value === $this->subscriptionFilter
            )->values();
        } else {
            $filtered = $allMatching->values();
        }

        $perPage = 10;
        $currentPage = max(1, (int) $this->getPage('businessesPage'));
        $businesses = new LengthAwarePaginator(
            items: $filtered->forPage($currentPage, $perPage)->values(),
            total: $filtered->count(),
            perPage: $perPage,
            currentPage: $currentPage,
            options: [
                'path' => request()->url(),
                'pageName' => 'businessesPage',
            ],
        );

        $managedOwnerBusiness = $this->ownerBusinessId !== null
            ? Business::query()->with(['teamUsers' => fn ($q) => $q->orderBy('role')->orderByDesc('is_active')->orderBy('name')])->find($this->ownerBusinessId)
            : null;

        $billingBusiness = $this->billingBusinessId !== null
            ? Business::query()->find($this->billingBusinessId)
            : null;
        $billingBusinessIsActivePaid = $billingBusiness !== null
            && $billingBusiness->subscription_status === SubscriptionStatus::Active
            && ! $billingBusiness->isSubscriptionSuspended();

        $editCategories = $activeCategories;
        if ($this->editCategory !== '' && ! $activeCategories->contains(fn ($cat) => $cat->slug === $this->editCategory)) {
            $currentArchived = $allCategories->first(fn ($cat) => $cat->slug === $this->editCategory);
            if ($currentArchived !== null) {
                $editCategories = $activeCategories->push($currentArchived);
            }
        }

        $newSelectedCategory = $allCategories->first(fn ($cat) => $cat->slug === $this->newCategory);
        $editSelectedCategory = $allCategories->first(fn ($cat) => $cat->slug === $this->editCategory);
        $managedOwnerSupportsOpenPlay = $managedOwnerBusiness?->supportsOpenPlay() ?? true;

        return view('livewire.admin.business-manager', [
            'businesses' => $businesses,
            'pendingApplications' => $pendingApplications,
            'duplicateApplicationIds' => $duplicateApplicationIds,
            'categories' => $allCategories,
            'activeCategories' => $activeCategories,
            'editCategories' => $editCategories,
            'sportTypeOptions' => SportType::cases(),
            'statuses' => BusinessStatus::cases(),
            'managedOwners' => $managedOwnerBusiness?->teamUsers ?? collect(),
            'billingBusinessIsActivePaid' => $billingBusinessIsActivePaid,
            'staffPermissionsCatalog' => StaffPermission::availableCases($managedOwnerSupportsOpenPlay),
            'newCategorySupportsOpenPlay' => $newSelectedCategory?->supportsOpenPlay() ?? false,
            'editCategorySupportsOpenPlay' => $editSelectedCategory?->supportsOpenPlay() ?? false,
            'hasActiveFilters' => $trimmedSearch !== '' || $this->categoryFilter !== 'all' || $this->subscriptionFilter !== 'all',
        ])->layoutData([
            'portal' => 'admin',
            'title' => 'Partner Businesses & SaaS Cutoffs — Super Admin | myreservation.space',
            'businessName' => 'All Partner Businesses',
        ]);
    }
}
