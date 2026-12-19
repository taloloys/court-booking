<?php

namespace App\Livewire\Admin;

use App\Enums\PricingModel;
use App\Models\BusinessCategory;
use App\Models\User;
use App\Services\BusinessCategoryService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class CategoryManager extends Component
{
    public string $search = '';

    public string $statusFilter = 'all';

    // Create / Edit Modal
    public bool $showFormModal = false;

    #[Locked]
    public ?int $editingCategoryId = null;

    public string $formName = '';

    public string $formSlug = '';

    public bool $slugManuallyEdited = false;

    public string $formSummary = '';

    public string $formDefaultUnitLabel = 'Unit';

    public string $formDefaultSessionLabel = 'Group Session';

    public bool $formDefaultGroupSessions = false;

    /** @var array<int, string> */
    public array $formDefaultBookingModes = ['per_hour'];

    public string $formSearchKeywords = '';

    public bool $formShowInShowcase = true;

    public string $formSortOrder = '';

    public ?string $actionError = null;

    // Delete / Reassign Modal
    public bool $showDeleteModal = false;

    #[Locked]
    public ?int $deletingCategoryId = null;

    public string $deletingCategoryName = '';

    public int $deletingBusinessesCount = 0;

    public int $deletingApplicationsCount = 0;

    public string $reassignToCategoryId = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
    }

    public function closeAllModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->editingCategoryId = null;
        $this->deletingCategoryId = null;
        $this->actionError = null;
    }

    public function openCreateModal(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();
        $this->actionError = null;

        $this->editingCategoryId = null;
        $this->formName = '';
        $this->formSlug = '';
        $this->slugManuallyEdited = false;
        $this->formSummary = '';
        $this->formDefaultUnitLabel = 'Unit';
        $this->formDefaultSessionLabel = 'Group Session';
        $this->formDefaultGroupSessions = false;
        $this->formDefaultBookingModes = [PricingModel::PerHour->value];
        $this->formSearchKeywords = '';
        $this->formShowInShowcase = true;
        $this->formSortOrder = '';
        $this->showFormModal = true;
    }

    public function openEditModal(int $categoryId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();
        $this->actionError = null;

        $category = BusinessCategory::query()->findOrFail($categoryId);

        $this->editingCategoryId = $category->id;
        $this->formName = $category->name;
        $this->formSlug = $category->slug;
        $this->slugManuallyEdited = true;
        $this->formSummary = (string) ($category->summary ?? '');
        $this->formDefaultUnitLabel = $category->default_unit_label;
        $this->formDefaultSessionLabel = $category->default_session_label;
        $this->formDefaultGroupSessions = $category->default_group_sessions_enabled;
        $this->formDefaultBookingModes = $category->defaultBookingModes();
        $this->formSearchKeywords = (string) ($category->search_keywords ?? '');
        $this->formShowInShowcase = $category->show_in_showcase;
        $this->formSortOrder = (string) $category->sort_order;
        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editingCategoryId = null;
        $this->actionError = null;
    }

    public function updatedFormName(string $value): void
    {
        if ($this->editingCategoryId === null && ! $this->slugManuallyEdited) {
            $this->formSlug = BusinessCategoryService::normalizeSlug($value);
        }
    }

    public function updatedFormSlug(): void
    {
        if ($this->editingCategoryId === null) {
            $this->slugManuallyEdited = true;
        }
    }

    public function saveCategory(BusinessCategoryService $categoryService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $this->actionError = null;

        $rules = [
            'formName' => ['required', 'string', 'min:2', 'max:80'],
            'formSummary' => ['nullable', 'string', 'max:160'],
            'formDefaultUnitLabel' => ['required', 'string', 'min:2', 'max:40'],
            'formDefaultSessionLabel' => ['required', 'string', 'min:2', 'max:60'],
            'formDefaultBookingModes' => ['required', 'array', 'min:1'],
            'formDefaultBookingModes.*' => ['string', 'in:'.implode(',', PricingModel::values())],
            'formSearchKeywords' => ['nullable', 'string', 'max:255'],
            'formSortOrder' => ['nullable', 'integer', 'min:0', 'max:65000'],
        ];

        if ($this->editingCategoryId === null) {
            $rules['formSlug'] = ['required', 'string', 'min:2', 'max:64', 'regex:/^[a-z0-9_]+$/'];
        }

        $this->validate($rules, [
            'formSlug.regex' => 'Slug may only contain lowercase letters, numbers, and underscores (e.g. pension_house).',
        ], [
            'formName' => 'category name',
            'formSlug' => 'slug',
            'formSummary' => 'showcase summary',
            'formDefaultUnitLabel' => 'default unit label',
            'formDefaultSessionLabel' => 'default session label',
            'formSearchKeywords' => 'search keywords',
            'formSortOrder' => 'sort order',
        ]);

        $payload = [
            'name' => $this->formName,
            'slug' => $this->formSlug,
            'summary' => $this->formSummary,
            'default_unit_label' => $this->formDefaultUnitLabel,
            'default_session_label' => $this->formDefaultSessionLabel,
            'default_group_sessions_enabled' => $this->formDefaultGroupSessions,
            'default_booking_modes' => PricingModel::sanitizeValues($this->formDefaultBookingModes),
            'search_keywords' => $this->formSearchKeywords,
            'show_in_showcase' => $this->formShowInShowcase,
            'sort_order' => $this->formSortOrder,
        ];

        try {
            if ($this->editingCategoryId === null) {
                $created = $categoryService->createCategory($actor, $payload);
                $this->closeFormModal();
                $this->dispatch('myres-toast', message: "Created category \"{$created->name}\".");
            } else {
                $category = BusinessCategory::query()->findOrFail($this->editingCategoryId);
                $updated = $categoryService->updateCategory($actor, $category, $payload);
                $this->closeFormModal();
                $this->dispatch('myres-toast', message: "Updated category \"{$updated->name}\".");
            }
        } catch (DomainException $e) {
            if (str_contains(mb_strtolower($e->getMessage()), 'slug')) {
                $this->addError('formSlug', $e->getMessage());
            } else {
                $this->addError('formName', $e->getMessage());
            }
        }
    }

    public function toggleActive(int $categoryId, BusinessCategoryService $categoryService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $this->actionError = null;
        $category = BusinessCategory::query()->findOrFail($categoryId);

        try {
            $updated = $categoryService->toggleActive($actor, $category);
            $status = $updated->is_active ? 'activated' : 'archived';
            $this->dispatch('myres-toast', message: "\"{$updated->name}\" {$status}.");
        } catch (DomainException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function moveUp(int $categoryId, BusinessCategoryService $categoryService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $this->actionError = null;
        $category = BusinessCategory::query()->findOrFail($categoryId);
        $categoryService->moveOrder($actor, $category, 'up');
    }

    public function moveDown(int $categoryId, BusinessCategoryService $categoryService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $this->actionError = null;
        $category = BusinessCategory::query()->findOrFail($categoryId);
        $categoryService->moveOrder($actor, $category, 'down');
    }

    public function openDeleteModal(int $categoryId, BusinessCategoryService $categoryService): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);
        $this->resetValidation();
        $this->actionError = null;

        $category = BusinessCategory::query()
            ->withCount(['businesses', 'partnerApplications'])
            ->findOrFail($categoryId);

        $this->deletingCategoryId = $category->id;
        $this->deletingCategoryName = $category->name;
        $this->deletingBusinessesCount = (int) $category->businesses_count;
        $this->deletingApplicationsCount = (int) $category->partner_applications_count;

        $firstReplacement = $categoryService->active()
            ->first(static fn (BusinessCategory $item): bool => $item->id !== $category->id);
        $this->reassignToCategoryId = $firstReplacement !== null ? (string) $firstReplacement->id : '';

        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingCategoryId = null;
        $this->reassignToCategoryId = '';
        $this->actionError = null;
    }

    public function confirmDelete(BusinessCategoryService $categoryService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->deletingCategoryId === null) {
            return;
        }

        $category = BusinessCategory::query()
            ->withCount(['businesses', 'partnerApplications'])
            ->findOrFail($this->deletingCategoryId);

        $requiresReassignment = ((int) $category->businesses_count + (int) $category->partner_applications_count) > 0;
        $reassignId = null;

        if ($requiresReassignment) {
            $this->validate([
                'reassignToCategoryId' => ['required', 'integer', 'exists:business_categories,id'],
            ], [
                'reassignToCategoryId.required' => 'Choose a replacement category for existing businesses/applications.',
            ]);
            $reassignId = (int) $this->reassignToCategoryId;
        }

        try {
            $name = $category->name;
            $categoryService->deleteCategory($actor, $category, $reassignId);
            $this->closeDeleteModal();
            $this->dispatch('myres-toast', message: $requiresReassignment
                ? "Reassigned records and deleted \"{$name}\"."
                : "Deleted category \"{$name}\".");
        } catch (DomainException $e) {
            $this->addError('reassignToCategoryId', $e->getMessage());
        }
    }

    public function render(BusinessCategoryService $categoryService): View
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $allCategories = BusinessCategory::query()
            ->withCount(['businesses', 'partnerApplications'])
            ->ordered()
            ->get();

        $trimmedSearch = trim($this->search);
        $needle = mb_strtolower($needleRaw = $trimmedSearch);

        $filtered = $allCategories->filter(function (BusinessCategory $cat) use ($needle): bool {
            if ($this->statusFilter === 'active' && ! $cat->is_active) {
                return false;
            }
            if ($this->statusFilter === 'archived' && $cat->is_active) {
                return false;
            }
            if ($needle !== '') {
                $haystack = mb_strtolower(
                    $cat->name.' '.
                    $cat->slug.' '.
                    $cat->default_unit_label.' '.
                    $cat->default_session_label.' '.
                    ($cat->summary ?? '').' '.
                    ($cat->search_keywords ?? '')
                );

                return str_contains($haystack, $needle);
            }

            return true;
        })->values();

        $totalCount = $allCategories->count();
        $activeCount = $allCategories->where('is_active', true)->count();
        $archivedCount = $totalCount - $activeCount;
        $showcaseCount = $allCategories->where('is_active', true)->where('show_in_showcase', true)->count();

        $reassignmentOptions = $categoryService->active()
            ->filter(fn (BusinessCategory $item): bool => $item->id !== $this->deletingCategoryId)
            ->values();

        $hasActiveFilters = $trimmedSearch !== '' || $this->statusFilter !== 'all';

        return view('livewire.admin.category-manager', [
            'categories' => $filtered,
            'totalCount' => $totalCount,
            'activeCount' => $activeCount,
            'archivedCount' => $archivedCount,
            'showcaseCount' => $showcaseCount,
            'reassignmentOptions' => $reassignmentOptions,
            'hasActiveFilters' => $hasActiveFilters,
            'canReorder' => ! $hasActiveFilters && $totalCount > 1,
        ])->layoutData([
            'portal' => 'admin',
            'title' => 'Business Categories — Super Admin | myreservation.space',
            'businessName' => 'All Partner Businesses',
        ]);
    }
}
