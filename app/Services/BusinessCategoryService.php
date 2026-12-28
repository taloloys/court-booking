<?php

namespace App\Services;

use App\Enums\PricingModel;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\PartnerApplication;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessCategoryService
{
    public const CACHE_KEY = 'myres.business_categories.v2.rows';

    /** @var list<string> Legacy cache keys evicted during deploys from the former brand prefix. */
    public const LEGACY_CACHE_KEYS = [
        'rally.business_categories.v2.rows',
        'rally.business_categories.all',
    ];

    /** @var array<string, string> Retired category slugs that resolve to their surviving canonical slug. */
    public const LEGACY_SLUG_ALIASES = [
        'apartment_boarding' => 'pension_house',
    ];

    public const RESERVED_SLUGS = ['all'];

    /** @var Collection<int, BusinessCategory>|null */
    private ?Collection $memoizedAll = null;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public static function cleanName(string $name): string
    {
        return trim((string) (preg_replace('/\s+/', ' ', trim($name)) ?? trim($name)));
    }

    public static function normalizeSlug(string $raw): string
    {
        $slug = Str::slug(trim($raw), '_');

        return mb_substr($slug, 0, 64);
    }

    public static function cleanKeywords(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $parts = array_values(array_filter(
            array_map(
                static fn (string $part): string => trim((string) (preg_replace('/\s+/', ' ', trim($part)) ?? '')),
                explode(',', $raw)
            ),
            static fn (string $part): bool => $part !== ''
        ));

        if ($parts === []) {
            return null;
        }

        return mb_substr(implode(', ', array_unique($parts)), 0, 255);
    }

    /**
     * @return Collection<int, BusinessCategory>
     */
    public function all(): Collection
    {
        if ($this->memoizedAll !== null) {
            return $this->memoizedAll;
        }

        $rows = Cache::remember(
            self::CACHE_KEY,
            now()->addHour(),
            static fn (): array => BusinessCategory::query()
                ->ordered()
                ->get()
                ->map(static fn (BusinessCategory $category): array => $category->getAttributes())
                ->all(),
        );

        if (! is_array($rows)) {
            Cache::forget(self::CACHE_KEY);
            $rows = BusinessCategory::query()
                ->ordered()
                ->get()
                ->map(static fn (BusinessCategory $category): array => $category->getAttributes())
                ->all();
        }

        $this->memoizedAll = BusinessCategory::hydrate($rows)->values();

        return $this->memoizedAll;
    }

    /**
     * @return Collection<int, BusinessCategory>
     */
    public function active(): Collection
    {
        return $this->all()
            ->filter(static fn (BusinessCategory $cat): bool => $cat->is_active)
            ->values();
    }

    /**
     * @return Collection<int, BusinessCategory>
     */
    public function showcase(): Collection
    {
        return $this->active()
            ->filter(static fn (BusinessCategory $cat): bool => $cat->show_in_showcase)
            ->values();
    }

    public function findBySlug(string $slug): ?BusinessCategory
    {
        $needle = mb_strtolower(trim($slug));
        if ($needle === '') {
            return null;
        }

        $all = $this->all();

        $exact = $all->first(
            static fn (BusinessCategory $cat): bool => mb_strtolower($cat->slug) === $needle
        );

        if ($exact !== null) {
            return $exact;
        }

        $aliasTarget = self::LEGACY_SLUG_ALIASES[$needle] ?? null;
        if ($aliasTarget === null) {
            return null;
        }

        return $all->first(
            static fn (BusinessCategory $cat): bool => mb_strtolower($cat->slug) === $aliasTarget
        );
    }

    public function findActiveBySlug(string $slug): ?BusinessCategory
    {
        $category = $this->findBySlug($slug);

        return $category !== null && $category->is_active ? $category : null;
    }

    public function findById(int $id): ?BusinessCategory
    {
        return $this->all()->first(
            static fn (BusinessCategory $cat): bool => $cat->id === $id
        );
    }

    public function fallbackCategory(): BusinessCategory
    {
        $all = $this->all();

        $other = $all->first(static fn (BusinessCategory $cat): bool => $cat->slug === 'other');
        if ($other !== null) {
            return $other;
        }

        $firstActive = $all->first(static fn (BusinessCategory $cat): bool => $cat->is_active);
        if ($firstActive !== null) {
            return $firstActive;
        }

        return BusinessCategory::query()->ordered()->firstOrFail();
    }

    public function resolveOrFallback(string|int|BusinessCategory|null $input, bool $activeOnly = false): BusinessCategory
    {
        if ($input instanceof BusinessCategory) {
            return $input;
        }

        if (is_int($input) || (is_string($input) && ctype_digit($input))) {
            $byId = $this->findById((int) $input);
            if ($byId !== null && (! $activeOnly || $byId->is_active)) {
                return $byId;
            }
        }

        if (is_string($input) && trim($input) !== '') {
            $bySlug = $activeOnly ? $this->findActiveBySlug($input) : $this->findBySlug($input);
            if ($bySlug !== null) {
                return $bySlug;
            }
        }

        return $this->fallbackCategory();
    }

    public function clearCache(): void
    {
        $this->memoizedAll = null;
        Cache::forget(self::CACHE_KEY);
        foreach (self::LEGACY_CACHE_KEYS as $legacyKey) {
            Cache::forget($legacyKey);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createCategory(User $actor, array $payload): BusinessCategory
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can create business categories.');

        $name = self::cleanName((string) ($payload['name'] ?? ''));
        $rawSlug = trim((string) ($payload['slug'] ?? ''));
        $slug = self::normalizeSlug($rawSlug !== '' ? $rawSlug : $name);
        $summary = trim((string) ($payload['summary'] ?? '')) ?: null;
        $defaultUnitLabel = self::cleanName((string) ($payload['default_unit_label'] ?? '')) ?: 'Unit';
        $defaultSessionLabel = self::cleanName((string) ($payload['default_session_label'] ?? '')) ?: 'Group Session';
        $defaultGroupSessions = (bool) ($payload['default_group_sessions_enabled'] ?? false);
        $defaultBookingModes = isset($payload['default_booking_modes']) && is_array($payload['default_booking_modes'])
            ? PricingModel::sanitizeValues($payload['default_booking_modes'])
            : [PricingModel::PerHour->value];
        if ($defaultBookingModes === []) {
            $defaultBookingModes = [PricingModel::PerHour->value];
        }
        $searchKeywords = self::cleanKeywords(isset($payload['search_keywords']) ? (string) $payload['search_keywords'] : null);
        $showInShowcase = (bool) ($payload['show_in_showcase'] ?? true);
        $isActive = (bool) ($payload['is_active'] ?? true);

        if ($name === '') {
            throw new DomainException('Category name is required.');
        }

        if ($slug === '' || in_array($slug, self::RESERVED_SLUGS, true)) {
            throw new DomainException('Category slug is invalid or uses a reserved keyword ("all").');
        }

        $category = DB::transaction(function () use (
            $actor,
            $payload,
            $name,
            $slug,
            $summary,
            $defaultUnitLabel,
            $defaultSessionLabel,
            $defaultGroupSessions,
            $defaultBookingModes,
            $searchKeywords,
            $showInShowcase,
            $isActive,
        ): BusinessCategory {
            $this->assertUniqueNameAndSlug($name, $slug);

            $maxSort = (int) (BusinessCategory::query()->max('sort_order') ?? 0);
            $sortOrder = isset($payload['sort_order']) && $payload['sort_order'] !== '' && $payload['sort_order'] !== null
                ? max(0, min(65000, (int) $payload['sort_order']))
                : ($maxSort + 10);

            $category = BusinessCategory::query()->create([
                'name' => $name,
                'slug' => $slug,
                'summary' => $summary,
                'default_unit_label' => $defaultUnitLabel,
                'default_session_label' => $defaultSessionLabel,
                'default_group_sessions_enabled' => $defaultGroupSessions,
                'default_booking_modes' => $defaultBookingModes,
                'search_keywords' => $searchKeywords,
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
                'show_in_showcase' => $showInShowcase,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: null,
                action: 'business_category.created',
                subject: "{$category->name} ({$category->slug})",
                newValues: [
                    'category_id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'default_unit_label' => $category->default_unit_label,
                    'default_session_label' => $category->default_session_label,
                    'default_group_sessions_enabled' => $category->default_group_sessions_enabled,
                    'is_active' => $category->is_active,
                    'show_in_showcase' => $category->show_in_showcase,
                ],
            );

            return $category;
        });

        $this->clearCache();

        return $category;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateCategory(User $actor, BusinessCategory $category, array $payload): BusinessCategory
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can edit business categories.');

        $updated = DB::transaction(function () use ($actor, $category, $payload): BusinessCategory {
            $locked = BusinessCategory::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            $name = self::cleanName((string) ($payload['name'] ?? $locked->name));
            if ($name === '') {
                throw new DomainException('Category name is required.');
            }

            $this->assertUniqueNameAndSlug($name, $locked->slug, $locked->id);

            $oldValues = [
                'name' => $locked->name,
                'summary' => $locked->summary,
                'default_unit_label' => $locked->default_unit_label,
                'default_session_label' => $locked->default_session_label,
                'default_group_sessions_enabled' => $locked->default_group_sessions_enabled,
                'search_keywords' => $locked->search_keywords,
                'sort_order' => $locked->sort_order,
                'show_in_showcase' => $locked->show_in_showcase,
            ];

            $nextSort = array_key_exists('sort_order', $payload) && $payload['sort_order'] !== '' && $payload['sort_order'] !== null
                ? max(0, min(65000, (int) $payload['sort_order']))
                : $locked->sort_order;

            $locked->update([
                'name' => $name,
                'summary' => array_key_exists('summary', $payload)
                    ? (trim((string) $payload['summary']) ?: null)
                    : $locked->summary,
                'default_unit_label' => self::cleanName((string) ($payload['default_unit_label'] ?? $locked->default_unit_label)) ?: 'Unit',
                'default_session_label' => self::cleanName((string) ($payload['default_session_label'] ?? $locked->default_session_label)) ?: 'Group Session',
                'default_group_sessions_enabled' => array_key_exists('default_group_sessions_enabled', $payload)
                    ? (bool) $payload['default_group_sessions_enabled']
                    : $locked->default_group_sessions_enabled,
                'default_booking_modes' => array_key_exists('default_booking_modes', $payload) && is_array($payload['default_booking_modes'])
                    ? (PricingModel::sanitizeValues($payload['default_booking_modes']) ?: $locked->defaultBookingModes())
                    : $locked->default_booking_modes,
                'search_keywords' => array_key_exists('search_keywords', $payload)
                    ? self::cleanKeywords($payload['search_keywords'] !== null ? (string) $payload['search_keywords'] : null)
                    : $locked->search_keywords,
                'sort_order' => $nextSort,
                'show_in_showcase' => array_key_exists('show_in_showcase', $payload)
                    ? (bool) $payload['show_in_showcase']
                    : $locked->show_in_showcase,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: null,
                action: 'business_category.updated',
                subject: "{$locked->name} ({$locked->slug})",
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'summary' => $locked->summary,
                    'default_unit_label' => $locked->default_unit_label,
                    'default_session_label' => $locked->default_session_label,
                    'default_group_sessions_enabled' => $locked->default_group_sessions_enabled,
                    'search_keywords' => $locked->search_keywords,
                    'sort_order' => $locked->sort_order,
                    'show_in_showcase' => $locked->show_in_showcase,
                ],
            );

            return $locked->fresh();
        });

        $this->clearCache();

        return $updated;
    }

    public function toggleActive(User $actor, BusinessCategory $category): BusinessCategory
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can archive or activate business categories.');

        $updated = DB::transaction(function () use ($actor, $category): BusinessCategory {
            $locked = BusinessCategory::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_active) {
                $otherActiveCount = BusinessCategory::query()
                    ->active()
                    ->whereKeyNot($locked->id)
                    ->count();

                if ($otherActiveCount === 0) {
                    throw new DomainException('At least one active category must remain available on the platform.');
                }
            }

            $wasActive = $locked->is_active;
            $locked->update([
                'is_active' => ! $wasActive,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: null,
                action: 'business_category.toggled',
                subject: "{$locked->name} ({$locked->slug})",
                oldValues: ['is_active' => $wasActive],
                newValues: ['is_active' => $locked->is_active],
            );

            return $locked->fresh();
        });

        $this->clearCache();

        return $updated;
    }

    public function moveOrder(User $actor, BusinessCategory $category, string $direction): void
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can reorder business categories.');

        if (! in_array($direction, ['up', 'down'], true)) {
            throw new DomainException('Invalid reorder direction.');
        }

        DB::transaction(function () use ($actor, $category, $direction): void {
            /** @var Collection<int, BusinessCategory> $ordered */
            $ordered = BusinessCategory::query()->ordered()->lockForUpdate()->get()->values();
            $index = $ordered->search(static fn (BusinessCategory $item): bool => $item->id === $category->id);

            if ($index === false) {
                return;
            }

            $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($targetIndex < 0 || $targetIndex >= $ordered->count()) {
                return;
            }

            $items = $ordered->all();
            [$items[$index], $items[$targetIndex]] = [$items[$targetIndex], $items[$index]];

            foreach ($items as $position => $item) {
                $nextSort = ($position + 1) * 10;
                if ((int) $item->sort_order !== $nextSort) {
                    $item->update(['sort_order' => $nextSort]);
                }
            }

            $this->auditLogger->log(
                user: $actor,
                business: null,
                action: 'business_category.reordered',
                subject: "{$category->name} ({$category->slug})",
                newValues: [
                    'direction' => $direction,
                    'new_position' => $targetIndex + 1,
                ],
            );
        });

        $this->clearCache();
    }

    public function deleteCategory(User $actor, BusinessCategory $category, ?int $reassignToCategoryId = null): void
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can delete business categories.');

        DB::transaction(function () use ($actor, $category, $reassignToCategoryId): void {
            $locked = BusinessCategory::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_active) {
                $otherActiveCount = BusinessCategory::query()
                    ->active()
                    ->whereKeyNot($locked->id)
                    ->count();

                if ($otherActiveCount === 0) {
                    throw new DomainException('Cannot delete the last remaining active category.');
                }
            }

            $businessesCount = Business::query()->where('business_category_id', $locked->id)->count();
            $applicationsCount = PartnerApplication::query()->where('business_category_id', $locked->id)->count();
            $reassignedTo = null;

            if ($businessesCount > 0 || $applicationsCount > 0) {
                if ($reassignToCategoryId === null) {
                    throw new DomainException(
                        "Cannot delete \"{$locked->name}\" while it is linked to {$businessesCount} ".
                        ($businessesCount === 1 ? 'business' : 'businesses').
                        " and {$applicationsCount} ".
                        ($applicationsCount === 1 ? 'application' : 'applications').
                        '. Choose a replacement category to reassign them first.'
                    );
                }

                if ($reassignToCategoryId === $locked->id) {
                    throw new DomainException('Please choose a different replacement category.');
                }

                $target = BusinessCategory::query()
                    ->whereKey($reassignToCategoryId)
                    ->lockForUpdate()
                    ->first();

                if ($target === null || ! $target->is_active) {
                    throw new DomainException('Replacement category must be an existing active category.');
                }

                if ($businessesCount > 0) {
                    Business::query()
                        ->where('business_category_id', $locked->id)
                        ->update(['business_category_id' => $target->id]);
                }

                if ($applicationsCount > 0) {
                    PartnerApplication::query()
                        ->where('business_category_id', $locked->id)
                        ->update(['business_category_id' => $target->id]);
                }

                $reassignedTo = $target;
            }

            $deletedSnapshot = [
                'category_id' => $locked->id,
                'name' => $locked->name,
                'slug' => $locked->slug,
                'businesses_reassigned' => $businessesCount,
                'applications_reassigned' => $applicationsCount,
                'reassigned_to_slug' => $reassignedTo?->slug,
            ];

            $locked->delete();

            $this->auditLogger->log(
                user: $actor,
                business: null,
                action: 'business_category.deleted',
                subject: "{$deletedSnapshot['name']} ({$deletedSnapshot['slug']})",
                oldValues: $deletedSnapshot,
            );
        });

        $this->clearCache();
    }

    private function assertUniqueNameAndSlug(string $name, string $slug, ?int $ignoreId = null): void
    {
        $normalizedName = mb_strtolower($name);
        $normalizedSlug = mb_strtolower($slug);

        $existing = BusinessCategory::query()
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get(['id', 'name', 'slug']);

        foreach ($existing as $row) {
            if (mb_strtolower(self::cleanName($row->name)) === $normalizedName) {
                throw new DomainException("A category named \"{$name}\" already exists.");
            }

            if (mb_strtolower($row->slug) === $normalizedSlug) {
                throw new DomainException("A category with slug \"{$slug}\" already exists.");
            }
        }
    }

    private function assertSuperAdmin(User $actor, string $message): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException($message);
        }
    }
}
