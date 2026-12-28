<div x-on:keydown.escape.window="$wire.closeAllModals()">
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">Business Categories</h1>
                <p class="mt-1 text-sm text-myres-muted">Manage industry categories, default resource labels, landing page showcase cards, and search synonyms dynamically.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('admin.businesses') }}"
                    class="inline-flex min-h-12 items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-4 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                >
                    ← Partner Businesses
                </a>
                <x-myres.button type="button" wire:click="openCreateModal" variant="primary" :arrow="true" class="shrink-0">
                    + Add Category
                </x-myres.button>
            </div>
        </div>

        {{-- Compact KPI Strip --}}
        <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)]">
                <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">Total Categories</div>
                <div class="font-display mt-1 text-2xl font-bold text-myres-ink tabular-nums">{{ $totalCount }}</div>
            </div>
            <div class="rounded-2xl border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)]">
                <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">Active Public</div>
                <div class="font-display mt-1 text-2xl font-bold text-slot-available-fg tabular-nums">{{ $activeCount }}</div>
            </div>
            <div class="rounded-2xl border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)]">
                <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">In Showcase Grid</div>
                <div class="font-display mt-1 text-2xl font-bold text-myres-accent tabular-nums">{{ $showcaseCount }}</div>
            </div>
            <div class="rounded-2xl border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)]">
                <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">Archived</div>
                <div class="font-display mt-1 text-2xl font-bold text-myres-muted tabular-nums">{{ $archivedCount }}</div>
            </div>
        </div>

        @if ($actionError)
            <div role="alert" class="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-slot-danger-fg/35 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                <span>{{ $actionError }}</span>
                <button type="button" wire:click="$set('actionError', null)" class="min-h-9 cursor-pointer rounded-lg px-2 text-xs font-bold hover:underline">Dismiss</button>
            </div>
        @endif

        {{-- Search & Filter Toolbar --}}
        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-myres-border bg-myres-surface p-3.5 shadow-[var(--shadow-myres-card)] sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="9" r="6"/><path d="M17 17l-3.5-3.5"/>
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Search category name, slug, default unit, or keywords…"
                    aria-label="Search business categories"
                    class="min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle pl-9 pr-3 text-xs text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="statusFilter" aria-label="Filter by status" class="min-h-11 rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none">
                    <option value="all">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="archived">Archived Only</option>
                </select>

                @if ($hasActiveFilters)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="min-h-11 cursor-pointer rounded-xl border border-myres-border px-3.5 text-xs font-bold text-myres-accent transition hover:border-myres-accent"
                    >
                        Reset
                    </button>
                @endif
            </div>
        </div>

        {{-- Category List --}}
        <div class="mt-5 overflow-hidden rounded-3xl border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border bg-myres-subtle/60 px-5 py-3.5">
                <div class="text-xs font-bold text-myres-ink">
                    Configured Categories <span class="ml-1 font-mono text-myres-muted tabular-nums">({{ $categories->count() }})</span>
                </div>
                <span class="text-[11px] text-myres-muted">
                    @if ($canReorder)
                        Use ↑ / ↓ arrows to control public pill bar &amp; showcase order
                    @else
                        Clear search/filters to reorder categories
                    @endif
                </span>
            </div>

            @if ($categories->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-bold text-myres-ink">No matching categories</p>
                    <p class="mt-1 text-xs text-myres-muted">Try adjusting your search or add a new category above.</p>
                </div>
            @else
                <div class="divide-y divide-myres-border">
                    @foreach ($categories as $index => $cat)
                        <div wire:key="category-row-{{ $cat->id }}" class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between {{ ! $cat->is_active ? 'bg-myres-subtle/45' : '' }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-display text-base font-bold text-myres-ink">{{ $cat->name }}</span>
                                    <span class="rounded-lg border border-myres-border bg-myres-subtle px-2 py-0.5 font-mono text-[11px] font-semibold text-myres-muted">
                                        {{ $cat->slug }}
                                    </span>
                                    @if ($cat->is_active)
                                        <x-myres.status-pill variant="confirmed">Active</x-myres.status-pill>
                                    @else
                                        <x-myres.status-pill variant="walk_in">Archived</x-myres.status-pill>
                                    @endif
                                    @if ($cat->is_active && $cat->show_in_showcase)
                                        <x-myres.status-pill variant="accent">Showcase</x-myres.status-pill>
                                    @endif
                                    @if ($cat->default_group_sessions_enabled)
                                        <x-myres.status-pill variant="checked_in">Group Sessions Default</x-myres.status-pill>
                                    @endif
                                </div>

                                @if ($cat->summary)
                                    <p class="mt-1.5 text-xs text-myres-charcoal">{{ $cat->summary }}</p>
                                @endif

                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-myres-muted">
                                    <span>Unit: <strong class="text-myres-charcoal">{{ $cat->default_unit_label }}</strong></span>
                                    <span>Session: <strong class="text-myres-charcoal">{{ $cat->default_session_label }}</strong></span>
                                    <span class="font-mono tabular-nums">
                                        Usage: <strong class="text-myres-ink">{{ $cat->businesses_count }}</strong> {{ $cat->businesses_count === 1 ? 'business' : 'businesses' }}
                                        · <strong class="text-myres-ink">{{ $cat->partner_applications_count }}</strong> {{ $cat->partner_applications_count === 1 ? 'app' : 'apps' }}
                                    </span>
                                    <span class="font-mono tabular-nums">Order: #{{ $cat->sort_order }}</span>
                                </div>

                                @if ($cat->search_keywords)
                                    <div class="mt-1.5 text-[11px] text-myres-muted">
                                        <span class="font-semibold text-myres-charcoal">Search keywords:</span> {{ $cat->search_keywords }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if ($canReorder)
                                    <div class="inline-flex overflow-hidden rounded-xl border border-myres-border bg-myres-subtle">
                                        <button
                                            type="button"
                                            wire:click="moveUp({{ $cat->id }})"
                                            @disabled($index === 0)
                                            aria-label="Move {{ $cat->name }} up"
                                            title="Move up"
                                            class="inline-flex h-11 w-11 items-center justify-center text-xs font-bold text-myres-charcoal transition hover:bg-myres-surface hover:text-myres-accent disabled:cursor-not-allowed disabled:opacity-35"
                                        >
                                            ↑
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="moveDown({{ $cat->id }})"
                                            @disabled($index === $categories->count() - 1)
                                            aria-label="Move {{ $cat->name }} down"
                                            title="Move down"
                                            class="inline-flex h-11 w-11 items-center justify-center border-l border-myres-border text-xs font-bold text-myres-charcoal transition hover:bg-myres-surface hover:text-myres-accent disabled:cursor-not-allowed disabled:opacity-35"
                                        >
                                            ↓
                                        </button>
                                    </div>
                                @endif

                                <button
                                    type="button"
                                    wire:click="openEditModal({{ $cat->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent"
                                >
                                    Edit
                                </button>

                                <button
                                    type="button"
                                    wire:click="toggleActive({{ $cat->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                >
                                    {{ $cat->is_active ? 'Archive' : 'Activate' }}
                                </button>

                                <button
                                    type="button"
                                    wire:click="openDeleteModal({{ $cat->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 text-xs font-bold text-slot-danger-fg transition hover:bg-slot-danger-fg hover:text-white"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- =================================================================
             MODAL 1: CREATE / EDIT BUSINESS CATEGORY
        ================================================================== --}}
        @if ($showFormModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeFormModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-xl overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="cat-form-modal-title">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-myres-border sm:hidden" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="cat-form-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">
                                {{ $editingCategoryId === null ? 'Add Business Category' : 'Edit Business Category' }}
                            </h3>
                            <p class="mt-1 text-xs text-myres-muted">Changes immediately reflect on public directory filters, search, and onboarding forms.</p>
                        </div>
                        <button type="button" wire:click="closeFormModal" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal hover:bg-myres-subtle" aria-label="Close category modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="saveCategory" class="mt-4 space-y-3.5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="cat-name" class="block text-xs font-semibold text-myres-charcoal">Category Name</label>
                                <input id="cat-name" type="text" minlength="2" maxlength="80" wire:model.live.debounce.200ms="formName" required placeholder="e.g. Stays, Rooms & Boarding" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                                @error('formName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cat-slug" class="block text-xs font-semibold text-myres-charcoal">URL Slug</label>
                                <input
                                    id="cat-slug"
                                    type="text"
                                    wire:model.blur="formSlug"
                                    @readonly($editingCategoryId !== null)
                                    required
                                    placeholder="pension_house"
                                    class="mt-1 min-h-11 w-full rounded-xl border border-myres-border px-3.5 font-mono text-sm focus:border-myres-accent focus:outline-none {{ $editingCategoryId !== null ? 'cursor-not-allowed bg-myres-subtle/60 text-myres-muted' : 'bg-myres-subtle text-myres-charcoal focus:bg-myres-surface' }}"
                                >
                                @if ($editingCategoryId !== null)
                                    <p class="mt-1 text-[11px] text-myres-muted">Locked after creation to protect shared links (<code>?category={{ $formSlug }}</code>).</p>
                                @else
                                    <p class="mt-1 text-[11px] text-myres-muted">Lowercase letters, numbers, and underscores only.</p>
                                @endif
                                @error('formSlug') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="cat-summary" class="block text-xs font-semibold text-myres-charcoal">Showcase Summary (Optional)</label>
                            <input id="cat-summary" type="text" wire:model="formSummary" placeholder="e.g. Rooms by type · Short-time & overnight stays" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                            <p class="mt-1 text-[11px] text-myres-muted">Displayed in the public landing page "What else we have?" showcase grid.</p>
                            @error('formSummary') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label for="cat-unit-label" class="block text-xs font-semibold text-myres-charcoal">Default Unit Label</label>
                                <input id="cat-unit-label" type="text" wire:model="formDefaultUnitLabel" required placeholder="Room / Court / Desk" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                                @error('formDefaultUnitLabel') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cat-session-label" class="block text-xs font-semibold text-myres-charcoal">Default Session Label</label>
                                <input id="cat-session-label" type="text" wire:model="formDefaultSessionLabel" required placeholder="Open Play / Queue" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                                @error('formDefaultSessionLabel') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="cat-sort-order" class="block text-xs font-semibold text-myres-charcoal">Sort Order</label>
                                <input id="cat-sort-order" type="number" min="0" max="65000" wire:model="formSortOrder" placeholder="Auto" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                                @error('formSortOrder') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="cat-keywords" class="block text-xs font-semibold text-myres-charcoal">Search Keywords / Synonyms (Optional)</label>
                            <input id="cat-keywords" type="text" wire:model="formSearchKeywords" placeholder="e.g. hotel, inn, lodge, stay, overnight" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                            <p class="mt-1 text-[11px] text-myres-muted">Comma-separated keywords used by the public natural-language search box.</p>
                            @error('formSearchKeywords') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-myres-charcoal">Default Reservation Modes</span>
                            <p class="mt-0.5 text-[11px] text-myres-muted">Pre-selected when onboarding a new business in this category.</p>
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach (\App\Enums\PricingModel::cases() as $modeCase)
                                    <label wire:key="cat-mode-{{ $modeCase->value }}" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-subtle/70 px-3 py-2 text-xs font-semibold text-myres-charcoal">
                                        <input type="checkbox" wire:model="formDefaultBookingModes" value="{{ $modeCase->value }}" class="h-4 w-4 rounded border-myres-border text-myres-accent focus:ring-myres-accent">
                                        <span>{{ $modeCase->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('formDefaultBookingModes') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <label class="flex min-h-12 cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle/70 px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                                <input type="checkbox" wire:model="formShowInShowcase" class="h-4 w-4 rounded border-myres-border text-myres-accent focus:ring-myres-accent">
                                <span>Feature in Landing Showcase</span>
                            </label>
                            <label class="flex min-h-12 cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle/70 px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                                <input type="checkbox" wire:model="formDefaultGroupSessions" class="h-4 w-4 rounded border-myres-border text-myres-accent focus:ring-myres-accent">
                                <span>Enable Group Sessions by Default</span>
                            </label>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-myres-border pt-4">
                            <button type="button" wire:click="closeFormModal" class="min-h-11 cursor-pointer rounded-xl border border-myres-border px-4 text-xs font-bold text-myres-charcoal hover:bg-myres-subtle">
                                Cancel
                            </button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveCategory" class="min-h-11 cursor-pointer rounded-xl bg-myres-accent px-5 text-xs font-bold text-white transition hover:bg-myres-accent-hover disabled:opacity-50">
                                <span wire:loading.remove wire:target="saveCategory">{{ $editingCategoryId === null ? 'Create Category' : 'Save Changes' }}</span>
                                <span wire:loading wire:target="saveCategory">Saving…</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 2: DELETE / REASSIGN CATEGORY
        ================================================================== --}}
        @if ($showDeleteModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeDeleteModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="cat-delete-modal-title">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-myres-border sm:hidden" aria-hidden="true"></div>
                    <h3 id="cat-delete-modal-title" class="text-lg font-bold text-myres-ink">Delete "{{ $deletingCategoryName }}"?</h3>

                    @if ($deletingBusinessesCount > 0 || $deletingApplicationsCount > 0)
                        <p class="mt-2 text-xs leading-relaxed text-myres-charcoal">
                            This category is currently assigned to
                            <strong class="font-mono tabular-nums">{{ $deletingBusinessesCount }}</strong> {{ $deletingBusinessesCount === 1 ? 'business' : 'businesses' }}
                            and
                            <strong class="font-mono tabular-nums">{{ $deletingApplicationsCount }}</strong> {{ $deletingApplicationsCount === 1 ? 'partner application' : 'partner applications' }}.
                            Choose an active replacement category below to reassign them atomically before deletion.
                        </p>

                        <div class="mt-4">
                            <label for="cat-reassign-to" class="block text-xs font-semibold text-myres-charcoal">Reassign Existing Records To</label>
                            <select id="cat-reassign-to" wire:model="reassignToCategoryId" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:outline-none">
                                <option value="">Select replacement category…</option>
                                @foreach ($reassignmentOptions as $opt)
                                    <option value="{{ $opt->id }}">{{ $opt->name }} ({{ $opt->slug }})</option>
                                @endforeach
                            </select>
                            @error('reassignToCategoryId') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <p class="mt-2 text-xs leading-relaxed text-myres-muted">
                            No businesses or partner applications currently use this category. You can safely delete it now, or archive it instead if you may reuse it later.
                        </p>
                        @error('reassignToCategoryId') <p class="mt-2 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    @endif

                    <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-myres-border pt-4">
                        <button type="button" wire:click="closeDeleteModal" class="min-h-11 cursor-pointer rounded-xl border border-myres-border px-4 text-xs font-bold text-myres-charcoal hover:bg-myres-subtle">
                            Cancel
                        </button>
                        <button type="button" wire:click="confirmDelete" wire:loading.attr="disabled" wire:target="confirmDelete" class="min-h-11 cursor-pointer rounded-xl bg-slot-danger-fg px-4 text-xs font-bold text-white transition hover:opacity-90 disabled:opacity-50">
                            {{ ($deletingBusinessesCount + $deletingApplicationsCount) > 0 ? 'Reassign & Delete' : 'Delete Category' }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </section>
</div>
