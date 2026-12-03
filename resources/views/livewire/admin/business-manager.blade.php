<div x-on:keydown.escape.window="$wire.closeOnboardModal(); $wire.closeSuspendModal();">
    <section class="mx-auto max-w-7xl px-4 py-7 pb-24 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Partner Businesses &amp; SaaS Cutoffs</h1>
                <p class="mt-1 text-sm text-rally-muted">Onboard multi-industry businesses (30-day free trial, ₱700/mo), record renewals, or suspend/reactivate access.</p>
            </div>
            <x-rally.button type="button" wire:click="openOnboardModal" variant="primary" :arrow="true" class="shrink-0">
                + Onboard Business
            </x-rally.button>
        </div>

        {{-- Filters --}}
        <div class="mt-5 flex flex-wrap items-center gap-3 rounded-2xl border border-rally-border bg-rally-surface p-3.5">
            <select wire:model.live="categoryFilter" aria-label="Filter by category" class="min-h-11 rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal">
                <option value="all">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                @endforeach
            </select>

            <select wire:model.live="subscriptionFilter" aria-label="Filter by subscription" class="min-h-11 rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal">
                <option value="all">All Subscriptions</option>
                <option value="active">Active (₱700/mo)</option>
                <option value="trial">30-Day Trial</option>
                <option value="suspended">Suspended / Expired</option>
            </select>
        </div>

        {{-- Businesses Grid --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($businesses as $business)
                @php
                    $isSuspended = $business->isSubscriptionSuspended();
                    $ownerEmail = $business->owners->first()?->email ?? 'Unassigned';
                @endphp
                <article wire:key="admin-biz-{{ $business->id }}" class="rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-bold tracking-tight text-rally-ink">{{ $business->name }}</h2>
                                <x-rally.status-pill :variant="$isSuspended ? 'suspended' : $business->subscription_status->badgeVariant()">
                                    {{ $business->subscriptionBadgeText() }}
                                </x-rally.status-pill>
                            </div>
                            <p class="mt-1 text-xs text-rally-muted">
                                {{ $business->category->label() }} · {{ $business->address }} · {{ $business->contact_phone }}
                            </p>
                        </div>
                        <a href="{{ route('businesses.show', ['business' => $business->slug]) }}" class="inline-flex min-h-11 shrink-0 items-center text-xs font-semibold text-rally-accent hover:underline">
                            Public Page ↗
                        </a>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 rounded-2xl border border-rally-border bg-rally-subtle p-4 text-xs sm:grid-cols-3">
                        <div>
                            <div class="text-rally-muted">Hours &amp; Cap</div>
                            <div class="mt-0.5 font-mono font-bold text-rally-charcoal">{{ $business->max_daily_hours_per_customer }} slots/day</div>
                        </div>
                        <div>
                            <div class="text-rally-muted">Approval Mode</div>
                            <div class="mt-0.5 font-bold text-rally-ink">{{ $business->auto_confirm_bookings ? 'Auto-Confirm' : 'Manual QR Hold' }}</div>
                        </div>
                        <div>
                            <div class="text-rally-muted">Owner</div>
                            <div class="mt-0.5 truncate font-semibold text-rally-charcoal">{{ $ownerEmail }}</div>
                        </div>
                    </div>

                    @if ($isSuspended && $business->suspension_reason)
                        <div class="mt-3 rounded-xl border border-slot-danger-fg/25 bg-slot-danger-bg px-3.5 py-2 text-xs text-slot-danger-fg">
                            <strong>Suspended:</strong> {{ $business->suspension_reason }}
                        </div>
                    @endif

                    <x-rally.section-divider class="my-4" />

                    <div>
                        <h3 class="text-xs font-bold text-rally-ink">Configured {{ $business->unitLabelPlural() }} ({{ $business->bookableUnits->count() }})</h3>
                        <ul class="mt-2 divide-y divide-rally-border rounded-2xl border border-rally-border">
                            @foreach ($business->bookableUnits as $unit)
                                <li wire:key="admin-unit-{{ $unit->id }}" class="flex items-center justify-between px-4 py-2.5 text-xs">
                                    <div>
                                        <span class="font-bold text-rally-charcoal">{{ $unit->name }}</span>
                                        <span class="ml-2 font-mono text-rally-muted">{{ $unit->formattedRate() }} · {{ $unit->durationLabel() }}</span>
                                    </div>
                                    <x-rally.status-pill :variant="$unit->is_active ? 'confirmed' : 'walk_in'">
                                        {{ $unit->is_active ? 'Active' : 'Paused' }}
                                    </x-rally.status-pill>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- 1-Tap SaaS Subscription & Cutoff Actions --}}
                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <button type="button" wire:click="recordPayment({{ $business->id }})" class="min-h-11 flex-1 cursor-pointer rounded-xl bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover">
                            Record ₱700 (+30 Days)
                        </button>
                        @if ($isSuspended)
                            <button type="button" wire:click="reactivateBusiness({{ $business->id }})" class="min-h-11 flex-1 cursor-pointer rounded-xl bg-rally-ink px-4 text-xs font-bold text-rally-on-dark transition hover:bg-rally-ink-deep">
                                Reactivate Access
                            </button>
                        @else
                            <button type="button" wire:click="openSuspendModal({{ $business->id }})" class="min-h-11 flex-1 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 text-xs font-bold text-slot-danger-fg transition hover:bg-slot-danger-fg hover:text-white">
                                Suspend Access
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Onboard New Business Modal --}}
        @if ($showOnboardModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeOnboardModal">
                <div class="rally-sheet-enter w-full max-w-lg rounded-t-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-float)] sm:rounded-3xl" role="dialog" aria-modal="true" aria-labelledby="onboard-modal-title">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border sm:hidden" aria-hidden="true"></div>
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 id="onboard-modal-title" class="text-xl font-bold tracking-tight text-rally-ink">Onboard Partner Business</h3>
                            <p class="mt-1 text-xs text-rally-muted">Starts with a 30-day free trial (₱700/mo flat thereafter, 0% commission).</p>
                        </div>
                        <button type="button" wire:click="closeOnboardModal" class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-rally-border text-rally-charcoal hover:bg-rally-subtle" aria-label="Close onboard modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="createBusiness" class="mt-4 space-y-3.5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="new-biz-name" class="block text-xs font-semibold text-rally-charcoal">Business Name</label>
                                <input id="new-biz-name" type="text" wire:model="newName" required placeholder="e.g. Luma Dental Studio" class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                                @error('newName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="new-biz-cat" class="block text-xs font-semibold text-rally-charcoal">Industry Category</label>
                                <select id="new-biz-cat" wire:model.live="newCategory" class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="new-biz-address" class="block text-xs font-semibold text-rally-charcoal">Address</label>
                                <input id="new-biz-address" type="text" wire:model="newAddress" required placeholder="Ormoc City, Leyte" class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                            </div>
                            <div>
                                <label for="new-biz-phone" class="block text-xs font-semibold text-rally-charcoal">Contact Phone</label>
                                <input id="new-biz-phone" type="text" wire:model="newContactPhone" required placeholder="0917 800 1234" class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label for="new-unit-label" class="block text-xs font-semibold text-rally-charcoal">Unit Label</label>
                                <input id="new-unit-label" type="text" wire:model="newUnitLabel" required class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 text-sm">
                            </div>
                            <div>
                                <label for="new-unit-name" class="block text-xs font-semibold text-rally-charcoal">First Unit Name</label>
                                <input id="new-unit-name" type="text" wire:model="newUnitName" required class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 text-sm">
                            </div>
                            <div>
                                <label for="new-unit-rate" class="block text-xs font-semibold text-rally-charcoal">Rate (₱)</label>
                                <input id="new-unit-rate" type="number" min="0" wire:model="newUnitRate" required class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 font-mono text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="new-owner-email" class="block text-xs font-semibold text-rally-charcoal">Owner Email (Optional)</label>
                                <input id="new-owner-email" type="email" wire:model="newOwnerEmail" placeholder="owner@business.ph" class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                                @error('newOwnerEmail') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="new-owner-pass" class="block text-xs font-semibold text-rally-charcoal">Owner Password</label>
                                <input id="new-owner-pass" type="password" wire:model="newOwnerPassword" placeholder="Min 8 chars" class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                                @error('newOwnerPassword') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex gap-3 pt-2">
                            <x-rally.button type="button" variant="ghost" wire:click="closeOnboardModal" class="flex-1">Cancel</x-rally.button>
                            <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1">Create Business</x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Manual Suspend Confirmation Modal --}}
        @if ($showSuspendModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeSuspendModal">
                <div class="rally-sheet-enter w-full max-w-md rounded-t-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-float)] sm:rounded-3xl" role="dialog" aria-modal="true" aria-labelledby="suspend-modal-title">
                    <h3 id="suspend-modal-title" class="text-xl font-bold tracking-tight text-rally-ink">Suspend {{ $suspendBusinessName }}?</h3>
                    <p class="mt-1 text-xs text-rally-muted">Owner routes will redirect to Billing Locked and public bookings will pause while preserving all records.</p>

                    <form wire:submit="confirmSuspend" class="mt-4 space-y-3.5">
                        <div>
                            <label for="suspend-reason" class="block text-xs font-semibold text-rally-charcoal">Suspension Reason</label>
                            <input id="suspend-reason" type="text" wire:model="suspensionReason" required class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                        </div>
                        <div class="flex gap-3">
                            <x-rally.button type="button" variant="ghost" wire:click="closeSuspendModal" class="flex-1">Cancel</x-rally.button>
                            <x-rally.button type="submit" variant="danger" class="flex-1">Confirm Suspend</x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
