<div x-on:keydown.escape.window="$wire.closeAllModals()">
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-16 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">Partner Businesses &amp; SaaS Cutoffs</h1>
                <p class="mt-1 text-sm text-myres-muted">Onboard venues, configure bookable units and owner accounts, record ₱700 renewals, or suspend/reactivate access.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    wire:click="runExpirationCheck"
                    wire:loading.attr="disabled"
                    wire:target="runExpirationCheck"
                    class="inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-4 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="runExpirationCheck">Check Expired Now</span>
                    <span wire:loading wire:target="runExpirationCheck">Checking…</span>
                </button>
                <x-myres.button type="button" wire:click="openOnboardModal" variant="primary" :arrow="true" class="shrink-0">
                    + Onboard Business
                </x-myres.button>
            </div>
        </div>

        {{-- Pending Partner Self-Registration Applications Queue --}}
        @if ($pendingApplications->isNotEmpty())
            <div id="pending-applications" data-reveal class="mt-5 overflow-hidden rounded-3xl border border-myres-accent/35 bg-myres-surface shadow-[var(--shadow-myres-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border bg-myres-accent-soft/70 px-5 py-3.5">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-sm font-bold text-myres-ink">Pending Partner Applications</h2>
                        <span class="inline-flex rounded-full bg-myres-accent px-2.5 py-0.5 font-mono text-[11px] font-bold text-white tabular-nums">
                            {{ $pendingApplications->count() }}
                        </span>
                    </div>
                    <span class="text-xs text-myres-muted">Approve to activate storefront + 30-day free trial automatically</span>
                </div>

                <div class="divide-y divide-myres-border">
                    @foreach ($pendingApplications as $app)
                        @php $isDuplicateListedName = isset($duplicateApplicationIds[$app->id]); @endphp
                        <div wire:key="partner-app-{{ $app->id }}" class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between {{ $isDuplicateListedName ? 'bg-slot-danger-bg/35' : '' }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-base font-bold text-myres-ink">{{ $app->business_name }}</span>
                                    <x-myres.status-pill variant="waitlisted">{{ $app->categoryLabel() }}</x-myres.status-pill>
                                    @if ($app->sportTypesLabel() !== null)
                                        <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-myres-accent">
                                            {{ $app->sportTypesLabel() }}
                                        </span>
                                    @endif
                                    @if ($isDuplicateListedName)
                                        <x-myres.status-pill variant="suspended">Duplicate Name — Already Listed</x-myres.status-pill>
                                    @endif
                                    <span class="font-mono text-xs text-myres-muted tabular-nums">{{ $app->reference_code }}</span>
                                </div>
                                @if ($isDuplicateListedName)
                                    <p class="mt-1.5 text-xs font-semibold text-slot-danger-fg">
                                        A listed venue already uses this exact business name. Decline this duplicate application instead of approving it.
                                    </p>
                                @endif
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-myres-muted">
                                    <span>{{ $app->address }}</span>
                                    <span>·</span>
                                    <span class="font-mono font-semibold text-myres-charcoal tabular-nums">
                                        {{ $app->units_count }} {{ $app->units_count === 1 ? $app->unit_label : \Illuminate\Support\Str::plural($app->unit_label) }} · ₱{{ number_format($app->starting_rate, 0) }}/slot
                                    </span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-myres-charcoal">
                                    <span>Contact: <strong>{{ $app->contact_name }}</strong></span>
                                    <span class="font-mono tabular-nums">{{ $app->contact_phone }}</span>
                                    <span>{{ $app->contact_email }}</span>
                                    <span class="text-myres-muted">· {{ $app->created_at?->timezone('Asia/Manila')->format('M j, Y g:i A') }}</span>
                                </div>
                                @if ($app->notes)
                                    <p class="mt-1.5 text-xs text-myres-muted">Note: {{ $app->notes }}</p>
                                @endif
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="openApproveApplicationModal({{ $app->id }})"
                                    @disabled($isDuplicateListedName)
                                    class="min-h-11 rounded-xl px-4 text-xs font-bold transition duration-200 {{ $isDuplicateListedName ? 'cursor-not-allowed border border-myres-border bg-myres-subtle text-myres-muted opacity-60' : 'cursor-pointer bg-myres-accent text-white hover:bg-myres-accent-hover' }}"
                                    title="{{ $isDuplicateListedName ? 'Cannot approve because a venue with this business name is already listed.' : 'Approve and activate business' }}"
                                >
                                    Approve &amp; Activate
                                </button>
                                <button
                                    type="button"
                                    wire:click="openRejectApplicationModal({{ $app->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 text-xs font-bold text-slot-danger-fg transition duration-200 hover:bg-slot-danger-fg hover:text-white"
                                >
                                    Decline
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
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
                    placeholder="Search venue name, address, phone, or owner email…"
                    aria-label="Search partner businesses"
                    class="min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle pl-9 pr-3 text-xs text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                >
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2.5">
                <select wire:model.live="categoryFilter" aria-label="Filter by category" class="min-h-11 w-full min-w-0 rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:w-auto">
                    <option value="all">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->slug }}">{{ $cat->name }}{{ ! $cat->is_active ? ' (Archived)' : '' }}</option>
                    @endforeach
                </select>

                <select wire:model.live="subscriptionFilter" aria-label="Filter by subscription" class="min-h-11 w-full min-w-0 rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:w-auto">
                    <option value="all">All Subscriptions</option>
                    <option value="active">Active (₱700/mo)</option>
                    <option value="trial">30-Day Trial</option>
                    <option value="expiring">Expiring Within 7 Days</option>
                    <option value="past_due">Past Due (5-Day Grace)</option>
                    <option value="suspended">Suspended / Expired</option>
                </select>

                @if ($hasActiveFilters)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="col-span-2 min-h-11 cursor-pointer rounded-xl px-3 text-xs font-bold text-myres-accent hover:underline sm:col-span-1"
                    >
                        Reset
                    </button>
                @endif
            </div>
        </div>

        {{-- Partner Businesses Grid --}}
        <div
            wire:loading.class="opacity-65"
            wire:target="search,categoryFilter,subscriptionFilter,resetFilters"
            class="mt-6 transition-opacity duration-200"
        >
            @if ($businesses->isNotEmpty())
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    @foreach ($businesses as $business)
                        @php
                            $isSuspended = $business->isSubscriptionSuspended();
                            $isPastDue = $business->isInGracePeriod();
                            $isExpiring = $business->isExpiringSoon(7);
                            $ownerCount = $business->owners->count();
                            $staffCount = $business->staff->count();
                            $primaryOwnerEmail = $business->owners->first()?->email ?? 'No owner assigned';
                        @endphp
                        <article
                            wire:key="admin-biz-{{ $business->id }}"
                            class="flex flex-col justify-between rounded-3xl border {{ $isPastDue ? 'border-slot-danger-fg/50' : ($isExpiring ? 'border-slot-waitlist-border/60' : 'border-myres-border') }} bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]"
                        >
                            <div>
                                {{-- Header Row --}}
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="text-xl font-bold tracking-tight text-myres-ink">{{ $business->name }}</h2>
                                            <x-myres.status-pill :variant="$isSuspended ? 'suspended' : ($isPastDue ? 'waitlisted' : $business->subscription_status->badgeVariant())">
                                                {{ $business->subscriptionBadgeText() }}
                                            </x-myres.status-pill>
                                            @if ($business->status->value === 'inactive')
                                                <x-myres.status-pill variant="walk_in">Hidden</x-myres.status-pill>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-xs text-myres-muted">
                                            {{ $business->categoryWithSportsLabel() }} · {{ $business->address }} · <span class="font-mono tabular-nums">{{ $business->contact_phone }}</span>
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-myres-muted">
                                            Day 1: <span class="font-mono font-semibold text-myres-charcoal tabular-nums">{{ $business->created_at?->timezone('Asia/Manila')->format('M j, Y') }}</span>
                                            · Lifetime SaaS Paid: <span class="font-mono font-semibold text-myres-accent tabular-nums">₱{{ number_format((float) ($business->lifetime_saas_paid ?? 0), 0) }}</span>
                                        </p>
                                    </div>
                                    <a href="{{ route('businesses.show', ['business' => $business->slug]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 shrink-0 items-center text-xs font-semibold text-myres-accent hover:underline">
                                        Storefront ↗
                                    </a>
                                </div>

                                {{-- Operational Summary Hairline Strip --}}
                                <dl class="mt-4 grid grid-cols-2 gap-3 rounded-2xl border border-myres-border bg-myres-subtle p-3.5 text-xs sm:grid-cols-4">
                                    <div>
                                        <dt class="text-myres-muted">Hours</dt>
                                        <dd class="mt-0.5 font-mono font-bold text-myres-charcoal tabular-nums">{{ substr((string) $business->operating_open_time, 0, 5) }}–{{ substr((string) $business->operating_close_time, 0, 5) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-myres-muted">Daily Cap</dt>
                                        <dd class="mt-0.5 font-mono font-bold text-myres-charcoal tabular-nums">{{ $business->max_daily_hours_per_customer }} slots/day</dd>
                                    </div>
                                    <div>
                                        <dt class="text-myres-muted">Approval</dt>
                                        <dd class="mt-0.5 font-bold text-myres-ink">{{ $business->auto_confirm_bookings ? 'Auto-Confirm' : 'Manual QR' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-myres-muted">Group Sessions</dt>
                                        <dd class="mt-0.5 font-bold {{ $business->group_sessions_enabled ? 'text-slot-available-fg' : 'text-myres-muted' }}">
                                            {{ $business->group_sessions_enabled ? $business->session_label : 'Off' }}
                                        </dd>
                                    </div>
                                </dl>

                                {{-- Owner & Quick Profile Action Strip --}}
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-myres-border px-3.5 py-2.5 text-xs">
                                    <div class="min-w-0 truncate">
                                        <span class="text-myres-muted">Owner{{ $ownerCount > 1 ? 's' : '' }}:</span>
                                        <strong class="ml-1 font-semibold text-myres-charcoal">{{ $primaryOwnerEmail }}</strong>
                                        @if ($ownerCount > 1)
                                            <span class="ml-1 font-mono text-[11px] text-myres-muted">+{{ $ownerCount - 1 }}</span>
                                        @endif
                                        @if ($staffCount > 0)
                                            <span class="ml-1.5 rounded-full bg-myres-subtle px-2 py-0.5 font-mono text-[10px] font-bold text-myres-muted ring-1 ring-myres-border">
                                                {{ $staffCount }} staff
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openOwnerModal({{ $business->id }})"
                                            class="min-h-9 cursor-pointer rounded-lg border border-myres-border bg-myres-subtle px-2.5 text-[11px] font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                        >
                                            Team ({{ $ownerCount + $staffCount }})
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="openEditModal({{ $business->id }})"
                                            class="min-h-9 cursor-pointer rounded-lg border border-myres-border bg-myres-subtle px-2.5 text-[11px] font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                        >
                                            Edit Venue
                                        </button>
                                    </div>
                                </div>

                                @if ($isSuspended && $business->suspension_reason)
                                    <div class="mt-3 rounded-xl border border-slot-danger-fg/25 bg-slot-danger-bg px-3.5 py-2 text-xs text-slot-danger-fg">
                                        <strong>Suspended:</strong> {{ $business->suspension_reason }}
                                    </div>
                                @endif

                                <x-myres.section-divider class="my-4" />

                                {{-- Bookable Units Management List --}}
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="text-xs font-bold text-myres-ink">
                                            Configured {{ $business->unitLabelPlural() }} ({{ $business->bookableUnits->count() }})
                                        </h3>
                                        <button
                                            type="button"
                                            wire:click="openUnitModal({{ $business->id }})"
                                            class="min-h-9 cursor-pointer rounded-lg px-2.5 text-xs font-bold text-myres-accent transition hover:bg-myres-accent-soft"
                                        >
                                            + Add {{ $business->unit_label }}
                                        </button>
                                    </div>

                                    <ul class="mt-2 divide-y divide-myres-border rounded-2xl border border-myres-border">
                                        @forelse ($business->bookableUnits as $unit)
                                            <li wire:key="admin-unit-{{ $unit->id }}" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-xs">
                                                <div class="min-w-0">
                                                    <span class="font-bold text-myres-charcoal">{{ $unit->name }}</span>
                                                    @if ($unit->room_type)
                                                        <span class="ml-1.5 inline-flex items-center rounded-full bg-myres-accent-soft px-2 py-0.5 text-[10px] font-bold text-myres-accent">
                                                            {{ $unit->roomTypeBadge() }}
                                                        </span>
                                                    @endif
                                                    <span class="ml-2 font-mono text-myres-muted tabular-nums">{{ $unit->formattedRate() }} · {{ $unit->durationLabel() }}</span>
                                                </div>
                                                <div class="flex items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        wire:click="openUnitModal({{ $business->id }}, {{ $unit->id }})"
                                                        class="min-h-8 cursor-pointer rounded-lg px-2 text-[11px] font-semibold text-myres-muted transition hover:bg-myres-subtle hover:text-myres-ink"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="toggleUnitActive({{ $unit->id }})"
                                                        class="min-h-8 cursor-pointer rounded-full px-2.5 text-[11px] font-semibold transition {{ $unit->is_active ? 'bg-slot-available-bg text-slot-available-fg hover:opacity-80' : 'bg-slot-blocked-bg text-slot-blocked-fg hover:opacity-80' }}"
                                                        title="Click to toggle active status"
                                                    >
                                                        {{ $unit->is_active ? 'Active' : 'Paused' }}
                                                    </button>
                                                </div>
                                            </li>
                                        @empty
                                            <li class="px-4 py-3 text-center text-xs text-myres-muted">
                                                No units configured yet.
                                            </li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>

                            {{-- SaaS Subscription & Cutoff Actions --}}
                            <div class="mt-5 flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    wire:click="recordPayment({{ $business->id }})"
                                    wire:confirm="Record a ₱700 (+30 days) subscription payment for {{ addslashes($business->name) }}?"
                                    wire:loading.attr="disabled"
                                    wire:target="recordPayment({{ $business->id }})"
                                    class="min-h-11 flex-1 cursor-pointer rounded-xl bg-myres-accent px-3.5 text-xs font-bold text-white transition duration-200 hover:bg-myres-accent-hover disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    Record ₱700 (+30 Days)
                                </button>
                                <button
                                    type="button"
                                    wire:click="openBillingModal({{ $business->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-xs font-bold text-myres-charcoal transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                                >
                                    Billing Options
                                </button>
                                @if ($isSuspended)
                                    <button
                                        type="button"
                                        wire:click="reactivateBusiness({{ $business->id }})"
                                        class="min-h-11 cursor-pointer rounded-xl bg-myres-ink px-4 text-xs font-bold text-myres-on-dark transition duration-200 hover:bg-myres-ink-deep"
                                    >
                                        Reactivate Access
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        wire:click="openSuspendModal({{ $business->id }})"
                                        class="min-h-11 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 text-xs font-bold text-slot-danger-fg transition duration-200 hover:bg-slot-danger-fg hover:text-white"
                                    >
                                        Suspend Access
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($businesses->hasPages())
                    <div class="mt-6">
                        {{ $businesses->links() }}
                    </div>
                @endif
            @else
                <div class="rounded-3xl border border-dashed border-myres-border bg-myres-surface p-10 text-center">
                    <p class="text-base font-bold text-myres-ink">No partner businesses match these filters</p>
                    <p class="mt-1 text-xs text-myres-muted">Try clearing your search or switching subscription status.</p>
                    <div class="mt-4">
                        <x-myres.button type="button" variant="outline" wire:click="resetFilters">Reset Filters</x-myres.button>
                    </div>
                </div>
            @endif
        </div>

        {{-- =================================================================
             MODAL 1: ONBOARD NEW PARTNER BUSINESS
        ================================================================== --}}
        @if ($showOnboardModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeOnboardModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-xl overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="onboard-modal-title">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-myres-border sm:hidden" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="onboard-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Onboard Partner Business</h3>
                            <p class="mt-1 text-xs text-myres-muted">Starts with a 30-day free trial (₱700/mo flat thereafter, 0% commission).</p>
                        </div>
                        <button type="button" wire:click="closeOnboardModal" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal hover:bg-myres-subtle" aria-label="Close onboard modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="createBusiness" class="mt-4 space-y-3.5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="new-biz-name" class="block text-xs font-semibold text-myres-charcoal">Business Name</label>
                                <input id="new-biz-name" type="text" minlength="2" maxlength="120" wire:model="newName" required placeholder="e.g. Luma Dental Studio" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                                @error('newName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="new-biz-cat" class="block text-xs font-semibold text-myres-charcoal">Industry Category</label>
                                <select id="new-biz-cat" wire:model.live="newCategory" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                                    @foreach ($activeCategories as $cat)
                                        <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if ($newCategory === 'sports_court')
                            <div class="rounded-2xl border border-myres-accent/35 bg-myres-accent-soft/45 p-3.5">
                                <span class="block text-xs font-bold text-myres-ink">
                                    Specify Sport(s) Offered <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                                </span>
                                <p class="mt-0.5 text-[11px] text-myres-muted">Select every sport played at this venue so customers searching for a sport see only matching courts.</p>
                                <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($sportTypeOptions as $sportCase)
                                        <label wire:key="onboard-sport-{{ $sportCase->value }}" class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ in_array($sportCase->value, $newSportTypes, true) ? 'border-myres-accent bg-myres-surface text-myres-accent shadow-xs' : 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent/60' }}">
                                            <input type="checkbox" wire:model.live="newSportTypes" value="{{ $sportCase->value }}" class="h-4 w-4 shrink-0 rounded accent-myres-accent">
                                            <span class="truncate">{{ $sportCase->shortLabel() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('newSportTypes') <p class="mt-1.5 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="new-biz-address" class="block text-xs font-semibold text-myres-charcoal">Address</label>
                                <input id="new-biz-address" type="text" wire:model="newAddress" required placeholder="Ormoc City, Leyte" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                                @error('newAddress') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="new-biz-phone" class="block text-xs font-semibold text-myres-charcoal">Contact Phone</label>
                                <input
                                    id="new-biz-phone"
                                    type="tel"
                                    inputmode="numeric"
                                    pattern="09[0-9]{9}"
                                    minlength="11"
                                    maxlength="20"
                                    data-digits-only
                                    data-ph-mobile
                                    wire:model="newContactPhone"
                                    required
                                    title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09178001234)"
                                    placeholder="09178001234"
                                    class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm placeholder:font-normal placeholder:text-myres-muted/45"
                                >
                                @error('newContactPhone') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model.live="newIsOpen24Hours" class="h-4 w-4 rounded accent-myres-accent">
                            <span>Open 24 Hours (Hotels, Pension Houses, Boarding &amp; 24/7 Spaces)</span>
                        </label>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            @if (! $newIsOpen24Hours)
                                <div>
                                    <label for="new-open-time" class="block text-xs font-semibold text-myres-charcoal">Opens</label>
                                    <input id="new-open-time" type="time" wire:model="newOperatingOpen" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                                </div>
                                <div>
                                    <label for="new-close-time" class="block text-xs font-semibold text-myres-charcoal">Closes</label>
                                    <input id="new-close-time" type="time" wire:model="newOperatingClose" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                                    @error('newOperatingClose') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                            @else
                                <div class="col-span-2 flex items-center rounded-xl border border-slot-available-border/35 bg-slot-available-bg/60 px-3 py-2 text-xs font-semibold text-slot-available-fg">
                                    Open 24 Hours (00:00 – 24:00)
                                </div>
                            @endif
                            <div class="col-span-2 sm:col-span-1">
                                <label for="new-daily-cap" class="block text-xs font-semibold text-myres-charcoal">Daily Cap</label>
                                <input id="new-daily-cap" type="number" min="1" max="24" wire:model="newMaxDailyHours" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                            </div>
                        </div>

                        <div class="rounded-2xl border border-myres-border bg-myres-subtle/50 p-3.5">
                            <span class="block text-xs font-semibold text-myres-charcoal">Reservation Modes</span>
                            <p class="mt-0.5 text-[11px] text-myres-muted">Auto-filled from category. Check all booking modes this business accepts.</p>
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach (\App\Enums\PricingModel::cases() as $modeCase)
                                    <label wire:key="onboard-mode-{{ $modeCase->value }}" class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3 py-1.5 text-xs font-semibold text-myres-charcoal">
                                        <input type="checkbox" wire:model.live="newEnabledBookingModes" value="{{ $modeCase->value }}" class="h-4 w-4 rounded accent-myres-accent">
                                        <span>{{ $modeCase->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('newEnabledBookingModes') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror

                            @if (array_intersect($newEnabledBookingModes, ['short_time', 'per_day', 'per_month']) !== [])
                                <div class="mt-3 grid grid-cols-3 gap-2 border-t border-myres-border/70 pt-3">
                                    <div>
                                        <label for="new-checkin-time" class="block text-[11px] font-semibold text-myres-charcoal">Check-In</label>
                                        <input id="new-checkin-time" type="time" wire:model="newCheckInTime" class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-surface px-2.5 font-mono text-xs">
                                    </div>
                                    <div>
                                        <label for="new-checkout-time" class="block text-[11px] font-semibold text-myres-charcoal">Check-Out</label>
                                        <input id="new-checkout-time" type="time" wire:model="newCheckOutTime" class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-surface px-2.5 font-mono text-xs">
                                    </div>
                                    <div>
                                        <label for="new-advance-days" class="block text-[11px] font-semibold text-myres-charcoal">Max Days Ahead</label>
                                        <input id="new-advance-days" type="number" min="1" max="365" wire:model="newMaxAdvanceBookingDays" class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-surface px-2.5 font-mono text-xs">
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label for="new-unit-label" class="block text-xs font-semibold text-myres-charcoal">Unit Label</label>
                                <input id="new-unit-label" type="text" wire:model="newUnitLabel" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm">
                                @error('newUnitLabel') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="new-unit-name" class="block text-xs font-semibold text-myres-charcoal">First Unit</label>
                                <input id="new-unit-name" type="text" minlength="2" maxlength="80" wire:model="newUnitName" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm">
                                @error('newUnitName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="new-unit-room-type" class="block text-xs font-semibold text-myres-charcoal">Room / Space Type (Optional)</label>
                            <select id="new-unit-room-type" wire:model="createUnitRoomType" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-ink focus:border-myres-accent focus:outline-none">
                                <option value="">None / General</option>
                                @foreach (\App\Enums\RoomType::groupedOptions() as $groupLabel => $types)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach ($types as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('createUnitRoomType') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            <div class="col-span-2 sm:col-span-1">
                                <label for="new-unit-pricing" class="block text-xs font-semibold text-myres-charcoal">Billing Mode</label>
                                <select id="new-unit-pricing" wire:model.live="newUnitPricingModel" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 text-xs font-semibold text-myres-ink">
                                    @foreach (\App\Enums\PricingModel::cases() as $modeCase)
                                        <option value="{{ $modeCase->value }}">{{ $modeCase->label() }}</option>
                                    @endforeach
                                </select>
                                @error('newUnitPricingModel') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="new-unit-rate" class="block text-xs font-semibold text-myres-charcoal">{{ $newUnitPricingModel === 'per_table_consumable' ? 'Consumable (₱)' : 'Rate (₱)' }}</label>
                                <input id="new-unit-rate" type="number" min="0" step="1" wire:model="newUnitRate" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                                @error('newUnitRate') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="new-slot-duration" class="block text-xs font-semibold text-myres-charcoal">Duration</label>
                                <select id="new-slot-duration" wire:model="newSlotDuration" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 font-mono text-sm">
                                    <option value="30">30m</option>
                                    <option value="45">45m</option>
                                    <option value="60">60m</option>
                                    <option value="90">90m</option>
                                    <option value="120">120m</option>
                                </select>
                                @error('newSlotDuration') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @if ($newCategorySupportsOpenPlay)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                                <input type="checkbox" wire:model="newGroupSessionsEnabled" class="h-4 w-4 rounded accent-myres-accent">
                                <span>Enable Open Play / Group Sessions board for this venue</span>
                            </label>
                        @endif

                        <div class="rounded-2xl border border-myres-border bg-myres-subtle/60 p-3.5">
                            <div class="text-xs font-bold text-myres-ink">Initial Owner Account (Optional)</div>
                            <div class="mt-2.5 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                <div>
                                    <label for="new-owner-name" class="block text-[11px] font-semibold text-myres-charcoal">Owner Name</label>
                                    <input id="new-owner-name" type="text" minlength="2" maxlength="100" wire:model="newOwnerName" placeholder="Full Name" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 text-xs">
                                </div>
                                <div>
                                    <label for="new-owner-email" class="block text-[11px] font-semibold text-myres-charcoal">Owner Email</label>
                                    <input id="new-owner-email" type="email" wire:model="newOwnerEmail" placeholder="owner@venue.ph" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 text-xs">
                                    @error('newOwnerEmail') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="new-owner-pass" class="block text-[11px] font-semibold text-myres-charcoal">Password</label>
                                    <input id="new-owner-pass" type="password" wire:model="newOwnerPassword" placeholder="Min 8 chars" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 text-xs">
                                    @error('newOwnerPassword') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-3 pt-2">
                            <x-myres.button type="button" variant="ghost" wire:click="closeOnboardModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" :arrow="true" class="flex-1">Create Business</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 2: EDIT PARTNER BUSINESS
        ================================================================== --}}
        @if ($showEditModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeEditModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-xl overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="edit-biz-modal-title">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="edit-biz-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Edit Partner Venue</h3>
                            <p class="mt-1 text-xs text-myres-muted">Changes are logged immediately to the immutable audit trail.</p>
                        </div>
                        <button type="button" wire:click="closeEditModal" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal hover:bg-myres-subtle" aria-label="Close edit modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="saveBusiness" class="mt-4 space-y-3.5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="edit-biz-name" class="block text-xs font-semibold text-myres-charcoal">Business Name</label>
                                <input id="edit-biz-name" type="text" minlength="2" maxlength="120" wire:model="editName" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                                @error('editName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="edit-biz-cat" class="block text-xs font-semibold text-myres-charcoal">Industry Category</label>
                                <select id="edit-biz-cat" wire:model.live="editCategory" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                                    @foreach ($editCategories as $cat)
                                        <option value="{{ $cat->slug }}">{{ $cat->name }}{{ ! $cat->is_active ? ' (Archived)' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if ($editCategory === 'sports_court')
                            <div class="rounded-2xl border border-myres-accent/35 bg-myres-accent-soft/45 p-3.5">
                                <span class="block text-xs font-bold text-myres-ink">
                                    Specify Sport(s) Offered <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                                </span>
                                <p class="mt-0.5 text-[11px] text-myres-muted">Select every sport played at this venue so customers searching for a sport see only matching courts.</p>
                                <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($sportTypeOptions as $sportCase)
                                        <label wire:key="edit-sport-{{ $sportCase->value }}" class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ in_array($sportCase->value, $editSportTypes, true) ? 'border-myres-accent bg-myres-surface text-myres-accent shadow-xs' : 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent/60' }}">
                                            <input type="checkbox" wire:model.live="editSportTypes" value="{{ $sportCase->value }}" class="h-4 w-4 shrink-0 rounded accent-myres-accent">
                                            <span class="truncate">{{ $sportCase->shortLabel() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('editSportTypes') <p class="mt-1.5 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="edit-biz-address" class="block text-xs font-semibold text-myres-charcoal">Address</label>
                                <input id="edit-biz-address" type="text" wire:model="editAddress" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                            </div>
                            <div>
                                <label for="edit-biz-phone" class="block text-xs font-semibold text-myres-charcoal">Contact Phone</label>
                                <input
                                    id="edit-biz-phone"
                                    type="tel"
                                    inputmode="numeric"
                                    pattern="09[0-9]{9}"
                                    minlength="11"
                                    maxlength="20"
                                    data-digits-only
                                    data-ph-mobile
                                    wire:model="editContactPhone"
                                    required
                                    title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09178001234)"
                                    placeholder="09178001234"
                                    class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm placeholder:font-normal placeholder:text-myres-muted/45"
                                >
                                @error('editContactPhone') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 {{ $editCategorySupportsOpenPlay ? 'sm:grid-cols-3' : '' }}">
                            <div>
                                <label for="edit-unit-label" class="block text-xs font-semibold text-myres-charcoal">Unit Label</label>
                                <input id="edit-unit-label" type="text" wire:model="editUnitLabel" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm">
                            </div>
                            @if ($editCategorySupportsOpenPlay)
                                <div>
                                    <label for="edit-session-label" class="block text-xs font-semibold text-myres-charcoal">Session Label</label>
                                    <input id="edit-session-label" type="text" wire:model="editSessionLabel" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm">
                                </div>
                            @endif
                            <div class="{{ $editCategorySupportsOpenPlay ? 'col-span-2 sm:col-span-1' : '' }}">
                                <label for="edit-biz-status" class="block text-xs font-semibold text-myres-charcoal">Directory Status</label>
                                <select id="edit-biz-status" wire:model="editStatus" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm">
                                    @foreach ($statuses as $st)
                                        <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model.live="editIsOpen24Hours" class="h-4 w-4 rounded accent-myres-accent">
                            <span>Open 24 Hours (Hotels, Pension Houses, Boarding &amp; 24/7 Spaces)</span>
                        </label>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            @if (! $editIsOpen24Hours)
                                <div>
                                    <label for="edit-open-time" class="block text-xs font-semibold text-myres-charcoal">Opens</label>
                                    <input id="edit-open-time" type="time" wire:model="editOperatingOpen" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                                </div>
                                <div>
                                    <label for="edit-close-time" class="block text-xs font-semibold text-myres-charcoal">Closes</label>
                                    <input id="edit-close-time" type="time" wire:model="editOperatingClose" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                                    @error('editOperatingClose') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                            @else
                                <div class="col-span-2 flex items-center rounded-xl border border-slot-available-border/35 bg-slot-available-bg/60 px-3 py-2 text-xs font-semibold text-slot-available-fg">
                                    Open 24 Hours (00:00 – 24:00)
                                </div>
                            @endif
                            <div class="col-span-2 sm:col-span-1">
                                <label for="edit-daily-cap" class="block text-xs font-semibold text-myres-charcoal">Daily Cap</label>
                                <input id="edit-daily-cap" type="number" min="1" max="24" wire:model="editMaxDailyHours" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                            </div>
                        </div>

                        <div class="rounded-2xl border border-myres-border bg-myres-subtle/50 p-3.5">
                            <span class="block text-xs font-semibold text-myres-charcoal">Reservation Modes</span>
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach (\App\Enums\PricingModel::cases() as $modeCase)
                                    <label wire:key="edit-mode-{{ $modeCase->value }}" class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3 py-1.5 text-xs font-semibold text-myres-charcoal">
                                        <input type="checkbox" wire:model.live="editEnabledBookingModes" value="{{ $modeCase->value }}" class="h-4 w-4 rounded accent-myres-accent">
                                        <span>{{ $modeCase->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('editEnabledBookingModes') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror

                            @if (array_intersect($editEnabledBookingModes, ['short_time', 'per_day', 'per_month']) !== [])
                                <div class="mt-3 grid grid-cols-3 gap-2 border-t border-myres-border/70 pt-3">
                                    <div>
                                        <label for="edit-checkin-time" class="block text-[11px] font-semibold text-myres-charcoal">Check-In</label>
                                        <input id="edit-checkin-time" type="time" wire:model="editCheckInTime" class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-surface px-2.5 font-mono text-xs">
                                    </div>
                                    <div>
                                        <label for="edit-checkout-time" class="block text-[11px] font-semibold text-myres-charcoal">Check-Out</label>
                                        <input id="edit-checkout-time" type="time" wire:model="editCheckOutTime" class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-surface px-2.5 font-mono text-xs">
                                    </div>
                                    <div>
                                        <label for="edit-advance-days" class="block text-[11px] font-semibold text-myres-charcoal">Max Days Ahead</label>
                                        <input id="edit-advance-days" type="number" min="1" max="365" wire:model="editMaxAdvanceBookingDays" class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-surface px-2.5 font-mono text-xs">
                                    </div>
                                </div>
                            @endif
                        </div>

                        @if ($editCategorySupportsOpenPlay)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                                <input type="checkbox" wire:model="editGroupSessionsEnabled" class="h-4 w-4 rounded accent-myres-accent">
                                <span>Enable Open Play / Group Sessions board</span>
                            </label>
                        @endif

                        <div class="flex gap-3 pt-2">
                            <x-myres.button type="button" variant="ghost" wire:click="closeEditModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" :arrow="true" class="flex-1">Save Changes</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 3: ADD / EDIT BOOKABLE UNIT
        ================================================================== --}}
        @if ($showUnitModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeUnitModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="unit-modal-title">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="unit-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">
                                {{ $editingUnitId ? 'Edit Bookable Unit' : 'Add Bookable Unit' }}
                            </h3>
                            <p class="mt-1 text-xs text-myres-muted">{{ $unitBusinessName }}</p>
                        </div>
                        <button type="button" wire:click="closeUnitModal" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal hover:bg-myres-subtle" aria-label="Close unit modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="saveUnit" class="mt-4 space-y-3.5">
                        <div>
                            <label for="unit-name-input" class="block text-xs font-semibold text-myres-charcoal">Unit Name</label>
                            <input id="unit-name-input" type="text" minlength="2" maxlength="80" wire:model="unitName" required placeholder="e.g. Court 3 or Suite B" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                            @error('unitName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="unit-desc-input" class="block text-xs font-semibold text-myres-charcoal">Short Note (Optional)</label>
                            <input id="unit-desc-input" type="text" wire:model="unitDescription" placeholder="e.g. Covered tournament court with LED lighting" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                        </div>

                        <div>
                            <label for="unit-room-type-input" class="block text-xs font-semibold text-myres-charcoal">Room / Space Type (Optional)</label>
                            <select id="unit-room-type-input" wire:model="unitRoomType" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm font-semibold text-myres-ink focus:border-myres-accent focus:outline-none">
                                <option value="">None / General</option>
                                @foreach (\App\Enums\RoomType::groupedOptions() as $groupLabel => $types)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach ($types as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('unitRoomType') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="unit-pricing-input" class="block text-xs font-semibold text-myres-charcoal">Billing Mode</label>
                            <select id="unit-pricing-input" wire:model.live="unitPricingModel" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm font-semibold text-myres-ink">
                                <option value="per_hour">Per Hour / Slot (e.g. Court, Room, Chair)</option>
                                <option value="per_table_consumable">Per Table · Consumable (e.g. Study Hub / Cafe)</option>
                            </select>
                            @if ($unitPricingModel === 'per_table_consumable')
                                <p class="mt-1 text-[11px] text-myres-muted">Guest pays this flat consumable deposit per table — 100% credited to coffee, snacks &amp; orders on-site.</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            <div>
                                <label for="unit-rate-input" class="block text-xs font-semibold text-myres-charcoal">{{ $unitPricingModel === 'per_table_consumable' ? 'Consumable (₱)' : 'Rate (₱)' }}</label>
                                <input id="unit-rate-input" type="number" min="0" step="1" wire:model="unitRate" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                                @error('unitRate') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="unit-duration-input" class="block text-xs font-semibold text-myres-charcoal">Duration</label>
                                <select id="unit-duration-input" wire:model="unitSlotDuration" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 font-mono text-sm">
                                    <option value="30">30 min</option>
                                    <option value="45">45 min</option>
                                    <option value="60">60 min</option>
                                    <option value="90">90 min</option>
                                    <option value="120">120 min</option>
                                </select>
                                @error('unitSlotDuration') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="unit-cap-input" class="block text-xs font-semibold text-myres-charcoal">Capacity</label>
                                <input id="unit-cap-input" type="number" min="1" max="100" wire:model="unitCapacity" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                                @error('unitCapacity') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model="unitIsActive" class="h-4 w-4 rounded accent-myres-accent">
                            <span>Active and open for public slot booking</span>
                        </label>

                        <div class="flex gap-3 pt-2">
                            <x-myres.button type="button" variant="ghost" wire:click="closeUnitModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" :arrow="true" class="flex-1">
                                {{ $editingUnitId ? 'Save Unit' : 'Add Unit' }}
                            </x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 4: MANAGE BUSINESS TEAM PROFILES (OWNERS & STAFF)
        ================================================================== --}}
        @if ($showOwnerModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeOwnerModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="owner-modal-title">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="owner-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Team Profiles (Owners &amp; Staff)</h3>
                            <p class="mt-1 text-xs text-myres-muted">{{ $ownerBusinessName }} — manage multi-profile roles, credentials, and operational permissions</p>
                        </div>
                        <button type="button" wire:click="closeOwnerModal" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal hover:bg-myres-subtle" aria-label="Close owner modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    {{-- Existing Team Profiles List --}}
                    <div class="mt-4">
                        <div class="text-xs font-bold text-myres-ink">Assigned Profiles ({{ $managedOwners->count() }})</div>
                        <ul class="mt-2 divide-y divide-myres-border rounded-2xl border border-myres-border">
                            @forelse ($managedOwners as $teamUser)
                                @php $isTeamStaff = $teamUser->isBusinessStaff(); @endphp
                                <li wire:key="managed-owner-{{ $teamUser->id }}" class="p-3.5 text-xs {{ $teamUser->isActive() ? '' : 'bg-myres-subtle/50 opacity-75' }}">
                                    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-bold text-myres-ink">{{ $teamUser->name }}</span>
                                                <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $isTeamStaff ? 'bg-myres-subtle text-myres-charcoal ring-1 ring-myres-border' : 'bg-myres-accent-soft text-myres-accent' }}">
                                                    {{ $teamUser->role?->label() }}
                                                </span>
                                                @if (! $teamUser->isActive())
                                                    <span class="rounded-full bg-slot-danger-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-danger-fg">Deactivated</span>
                                                @endif
                                            </div>
                                            <div class="mt-0.5 truncate font-mono text-[11px] text-myres-muted">{{ $teamUser->email }}</div>
                                            @if ($isTeamStaff)
                                                <div class="mt-1 font-mono text-[10px] text-myres-muted">
                                                    {{ count($teamUser->effectiveStaffPermissions()) }}/{{ count($staffPermissionsCatalog) }} operational permissions enabled
                                                </div>
                                            @endif
                                        </div>

                                        <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="startEditBusinessUser({{ $teamUser->id }})"
                                                class="min-h-9 cursor-pointer rounded-lg border border-myres-border bg-myres-subtle px-2.5 text-[11px] font-bold text-myres-charcoal hover:border-myres-accent hover:text-myres-accent"
                                            >
                                                Edit
                                            </button>
                                            @if ($resetOwnerId !== $teamUser->id)
                                                <button
                                                    type="button"
                                                    wire:click="startPasswordReset({{ $teamUser->id }})"
                                                    class="min-h-9 cursor-pointer rounded-lg border border-myres-border bg-myres-subtle px-2.5 text-[11px] font-bold text-myres-charcoal hover:border-myres-accent hover:text-myres-accent"
                                                >
                                                    Reset Password
                                                </button>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="toggleBusinessUserActive({{ $teamUser->id }})"
                                                class="min-h-9 cursor-pointer rounded-lg border px-2.5 text-[11px] font-bold {{ $teamUser->isActive() ? 'border-slot-danger-fg/30 bg-slot-danger-bg text-slot-danger-fg' : 'border-slot-available-border/40 bg-slot-available-bg text-slot-available-fg' }}"
                                            >
                                                {{ $teamUser->isActive() ? 'Deactivate' : 'Reactivate' }}
                                            </button>
                                        </div>
                                    </div>

                                    @if ($editingUserId === $teamUser->id)
                                        <form wire:submit="saveBusinessUser" class="mt-3 space-y-2.5 rounded-xl border border-myres-border bg-myres-subtle/70 p-3">
                                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                                <div>
                                                    <label class="block text-[10px] font-bold text-myres-charcoal">Name</label>
                                                    <input type="text" minlength="2" maxlength="120" wire:model="editUserName" required class="mt-0.5 min-h-10 w-full rounded-lg border border-myres-border bg-myres-surface px-2.5 text-xs">
                                                    @error('editUserName') <p class="mt-0.5 text-[11px] text-slot-danger-fg">{{ $message }}</p> @enderror
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-myres-charcoal">Username (Email)</label>
                                                    <input type="email" wire:model="editUserEmail" required class="mt-0.5 min-h-10 w-full rounded-lg border border-myres-border bg-myres-surface px-2.5 text-xs">
                                                    @error('editUserEmail') <p class="mt-0.5 text-[11px] text-slot-danger-fg">{{ $message }}</p> @enderror
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-myres-charcoal">Role</label>
                                                    <select wire:model.live="editUserRole" class="mt-0.5 min-h-10 w-full rounded-lg border border-myres-border bg-myres-surface px-2.5 text-xs font-semibold">
                                                        <option value="business_owner">Business Owner</option>
                                                        <option value="business_staff">Business Staff</option>
                                                    </select>
                                                </div>
                                            </div>

                                            @if ($editUserRole === 'business_staff')
                                                <div class="grid grid-cols-1 gap-1.5 pt-1 sm:grid-cols-2">
                                                    @foreach ($staffPermissionsCatalog as $perm)
                                                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-myres-border bg-myres-surface px-2.5 py-1.5 text-[11px]">
                                                            <input type="checkbox" value="{{ $perm->value }}" wire:model="editStaffPermissions" class="h-3.5 w-3.5 rounded accent-myres-accent">
                                                            <span class="font-semibold text-myres-charcoal">{{ $perm->label() }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <div class="flex justify-end gap-1.5">
                                                <button type="button" wire:click="cancelEditBusinessUser" class="min-h-9 cursor-pointer rounded-lg border border-myres-border px-3 text-xs font-semibold text-myres-muted hover:text-myres-ink">Cancel</button>
                                                <button type="submit" class="min-h-9 cursor-pointer rounded-lg bg-myres-accent px-3 text-xs font-bold text-white hover:bg-myres-accent-hover">Save Profile</button>
                                            </div>
                                        </form>
                                    @endif

                                    @if ($resetOwnerId === $teamUser->id)
                                        <form wire:submit="confirmPasswordReset" class="mt-3 flex flex-col gap-2 sm:flex-row">
                                            <input
                                                type="password"
                                                wire:model="resetOwnerPassword"
                                                required
                                                placeholder="New password (min 8 chars)"
                                                aria-label="New user password"
                                                class="min-h-10 flex-1 rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs"
                                            >
                                            <div class="flex gap-1.5">
                                                <button type="submit" class="min-h-10 cursor-pointer rounded-xl bg-myres-accent px-3 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                    Save
                                                </button>
                                                <button type="button" wire:click="cancelPasswordReset" class="min-h-10 cursor-pointer rounded-xl border border-myres-border px-2.5 text-xs font-semibold text-myres-muted hover:text-myres-ink">
                                                    Cancel
                                                </button>
                                            </div>
                                        </form>
                                        @error('resetOwnerPassword') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                    @endif
                                </li>
                            @empty
                                <li class="p-4 text-center text-xs text-myres-muted">No team logins assigned to this venue yet.</li>
                            @endforelse
                        </ul>
                    </div>

                    <x-myres.section-divider class="my-5" />

                    {{-- Add New Team User Form (Owner or Staff) --}}
                    <form wire:submit="assignOwner" class="space-y-3">
                        <div class="text-xs font-bold text-myres-ink">Add Team Account</div>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                            <div>
                                <label for="assign-user-role" class="block text-[11px] font-semibold text-myres-charcoal">Role</label>
                                <select id="assign-user-role" wire:model.live="assignUserRole" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold">
                                    <option value="business_owner">Business Owner</option>
                                    <option value="business_staff">Business Staff</option>
                                </select>
                            </div>
                            <div>
                                <label for="assign-owner-name" class="block text-[11px] font-semibold text-myres-charcoal">Full Name</label>
                                <input id="assign-owner-name" type="text" minlength="2" maxlength="120" wire:model="assignOwnerName" required placeholder="Full Name" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs">
                                @error('assignOwnerName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="assign-owner-email" class="block text-[11px] font-semibold text-myres-charcoal">Username (Work Email)</label>
                                <input id="assign-owner-email" type="email" wire:model="assignOwnerEmail" required placeholder="owner@venue.space" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs">
                                @error('assignOwnerEmail') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label for="assign-owner-pass" class="block text-[11px] font-semibold text-myres-charcoal">Temporary Password</label>
                            <input id="assign-owner-pass" type="password" wire:model="assignOwnerPassword" required placeholder="Minimum 8 characters" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs">
                            @error('assignOwnerPassword') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        @if ($assignUserRole === 'business_staff')
                            <div class="rounded-2xl border border-myres-border bg-myres-subtle/70 p-3">
                                <div class="text-[11px] font-bold text-myres-ink">Staff Operational Permissions</div>
                                <div class="mt-2 grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    @foreach ($staffPermissionsCatalog as $perm)
                                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-myres-border bg-myres-surface px-2.5 py-2 text-[11px]">
                                            <input type="checkbox" value="{{ $perm->value }}" wire:model="assignStaffPermissions" class="h-3.5 w-3.5 rounded accent-myres-accent">
                                            <span class="font-semibold text-myres-charcoal">{{ $perm->label() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="flex justify-end pt-1">
                            <x-myres.button type="submit" variant="primary" :arrow="true">
                                {{ $assignUserRole === 'business_staff' ? 'Add Staff Account' : 'Assign Owner Account' }}
                            </x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 5: BILLING & RENEWAL OPTIONS (CHANNEL & TRIAL EXTEND)
        ================================================================== --}}
        @if ($showBillingModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeBillingModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="billing-modal-title">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="billing-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Billing &amp; Renewal</h3>
                            <p class="mt-1 text-xs text-myres-muted">{{ $billingBusinessName }} · ₱700/month flat</p>
                        </div>
                        <button type="button" wire:click="closeBillingModal" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal hover:bg-myres-subtle" aria-label="Close billing modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="recordCustomPayment" class="mt-4 space-y-3.5">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="billing-days" class="block text-xs font-semibold text-myres-charcoal">Duration</label>
                                <select id="billing-days" wire:model="billingDays" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold">
                                    <option value="30">+30 Days (₱700)</option>
                                    <option value="60">+60 Days (₱1,400)</option>
                                    <option value="90">+90 Days (₱2,100)</option>
                                    <option value="180">+180 Days (₱4,200)</option>
                                    <option value="365">+365 Days (₱8,400)</option>
                                </select>
                            </div>
                            <div>
                                <label for="billing-channel" class="block text-xs font-semibold text-myres-charcoal">Payment Channel</label>
                                <select id="billing-channel" wire:model="billingChannel" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold">
                                    <option value="GCash">GCash</option>
                                    <option value="GoTyme">GoTyme</option>
                                    <option value="MariBank">MariBank</option>
                                    <option value="Cash">Cash</option>
                                </select>
                            </div>
                        </div>

                        <x-myres.button type="submit" variant="primary" :arrow="true" class="w-full justify-between">
                            Record Paid Renewal
                        </x-myres.button>
                    </form>

                    @if (! $billingBusinessIsActivePaid)
                        <x-myres.section-divider class="my-5" />

                        <form wire:submit="extendBusinessTrial" class="flex items-end gap-2.5">
                            <div class="flex-1">
                                <label for="trial-extend-days" class="block text-xs font-semibold text-myres-charcoal">Or Extend Free Trial</label>
                                <select id="trial-extend-days" wire:model="trialExtendDays" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold">
                                    <option value="7">+7 Days Trial</option>
                                    <option value="14">+14 Days Trial</option>
                                    <option value="30">+30 Days Trial</option>
                                </select>
                            </div>
                            <x-myres.button type="submit" variant="outline" class="shrink-0">
                                Extend Trial
                            </x-myres.button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 6: MANUAL SUSPEND CONFIRMATION
        ================================================================== --}}
        @if ($showSuspendModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeSuspendModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="suspend-modal-title">
                    <h3 id="suspend-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Suspend {{ $suspendBusinessName }}?</h3>
                    <p class="mt-1 text-xs text-myres-muted">Owner routes will redirect to Billing Locked and public bookings will pause while preserving all records.</p>

                    <form wire:submit="confirmSuspend" class="mt-4 space-y-3.5">
                        <div>
                            <label for="suspend-reason" class="block text-xs font-semibold text-myres-charcoal">Suspension Reason</label>
                            <input id="suspend-reason" type="text" wire:model="suspensionReason" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                            @error('suspensionReason') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-3">
                            <x-myres.button type="button" variant="ghost" wire:click="closeSuspendModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="danger" class="flex-1">Confirm Suspend</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 7: APPROVE PARTNER APPLICATION
        ================================================================== --}}
        @if ($showApproveAppModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeApproveApplicationModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="approve-app-modal-title">
                    <h3 id="approve-app-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Approve {{ $reviewingAppName }}?</h3>
                    <p class="mt-1 text-xs leading-relaxed text-myres-muted">
                        Creates the live storefront and requested units with a <strong>30-day free trial</strong>. Optionally set a temporary password to create the owner login for <span class="font-mono text-myres-charcoal">{{ $reviewingAppEmail }}</span> right now.
                    </p>

                    @if ($approveAppError)
                        <div role="alert" class="mt-3 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $approveAppError }}
                        </div>
                    @endif

                    <form wire:submit="confirmApproveApplication" class="mt-4 space-y-3.5">
                        @if ($reviewingAppHasPresetPassword)
                            <div class="rounded-xl border border-slot-available-border/35 bg-slot-available-bg/75 px-3.5 py-2.5 text-xs font-semibold text-slot-available-fg">
                                Partner already set a login password during application. Leave blank below to activate their chosen credentials automatically.
                            </div>
                        @endif
                        <div>
                            <label for="approve-owner-pass" class="block text-xs font-semibold text-myres-charcoal">
                                {{ $reviewingAppHasPresetPassword ? 'Override Owner Password (Optional)' : 'Initial Owner Password (Optional)' }}
                            </label>
                            <input
                                id="approve-owner-pass"
                                type="password"
                                wire:model="approveOwnerPassword"
                                placeholder="{{ $reviewingAppHasPresetPassword ? 'Leave blank to use partner password' : 'Min 8 chars — leave blank to assign later' }}"
                                class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm"
                            >
                            @error('approveOwnerPassword') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-3">
                            <x-myres.button type="button" variant="ghost" wire:click="closeApproveApplicationModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" :arrow="true" :disabled="$reviewingAppHasDuplicateName" class="flex-1">Approve &amp; Go Live</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- =================================================================
             MODAL 8: DECLINE PARTNER APPLICATION
        ================================================================== --}}
        @if ($showRejectAppModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeRejectApplicationModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="reject-app-modal-title">
                    <h3 id="reject-app-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Decline {{ $reviewingAppName }}?</h3>
                    <p class="mt-1 text-xs text-myres-muted">Marks this application as declined and records the note in the audit log.</p>

                    <form wire:submit="confirmRejectApplication" class="mt-4 space-y-3.5">
                        <div>
                            <label for="reject-app-reason" class="block text-xs font-semibold text-myres-charcoal">Reason / Note (Optional)</label>
                            <input
                                id="reject-app-reason"
                                type="text"
                                wire:model="rejectAppReason"
                                placeholder="e.g. Duplicate submission or incomplete details"
                                class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm"
                            >
                            @error('rejectAppReason') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-3">
                            <x-myres.button type="button" variant="ghost" wire:click="closeRejectApplicationModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="danger" class="flex-1">Confirm Decline</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
