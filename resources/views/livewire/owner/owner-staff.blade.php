@php
    use App\Enums\StaffPermission;

    $standardPermissions = array_values(array_filter(
        $allPermissions,
        static fn (StaffPermission $p): bool => ! $p->isSensitiveOptIn(),
    ));
    $sensitivePermissions = array_values(array_filter(
        $allPermissions,
        static fn (StaffPermission $p): bool => $p->isSensitiveOptIn(),
    ));
    $presetMatrixJson = collect($permissionPresets)
        ->mapWithKeys(fn (array $preset, string $key): array => [$key => array_values($preset['permissions'])])
        ->all();
    $presetLabelsJson = collect($permissionPresets)
        ->mapWithKeys(fn (array $preset, string $key): array => [$key => $preset['label']])
        ->all();
@endphp

<div x-on:keydown.escape.window="$wire.closeAllModals()">
    <section class="mx-auto max-w-6xl px-4 py-6 pb-20 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="font-mono text-xs font-bold tracking-wider text-myres-accent uppercase">Owner-Only Team &amp; Access Control</span>
                <h1 class="font-display mt-1 text-2xl font-bold tracking-[-0.025em] text-myres-ink sm:text-3xl">
                    Staff &amp; Permissions
                </h1>
                <p class="mt-1 text-sm text-myres-muted">
                    Create staff logins for <strong class="font-semibold text-myres-ink">{{ $business->name }}</strong> and control exactly which floor operations each staff member can perform.
                </p>
            </div>

            <x-myres.button
                type="button"
                wire:click="openCreateModal"
                variant="primary"
                :arrow="true"
                class="shrink-0"
            >
                + Add Staff Account
            </x-myres.button>
        </div>

        {{-- Summary & Hard Security Guardrail Strip --}}
        <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="myres-kpi-card rounded-[22px] border border-white/10 bg-myres-ink-deep p-5 text-white shadow-[var(--shadow-myres-card)] lg:col-span-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-medium text-myres-on-dark-muted">Active Staff Accounts</div>
                        <div class="font-display mt-1 text-3xl font-bold text-myres-accent-light tabular-nums">
                            {{ $activeStaffCount }} <span class="font-mono text-sm font-semibold text-myres-on-dark-muted">/ {{ $maxStaffLimit }} max</span>
                        </div>
                        <p class="mt-1 text-[11px] text-myres-on-dark-muted tabular-nums">
                            {{ $totalStaffCount }} total profiles ({{ $totalStaffCount - $activeStaffCount }} deactivated)
                        </p>
                    </div>
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white/10 text-myres-accent-light" aria-hidden="true">
                        <svg class="h-6 w-6" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="8" cy="7" r="3"/><path d="M2.5 17a5.5 5.5 0 0 1 11 0M14 8.5a2.5 2.5 0 1 0 0-5M15.5 12.5a4 4 0 0 1 2.5 3.7"/>
                        </svg>
                    </span>
                </div>
            </div>

            <div class="rounded-[22px] border border-myres-border bg-myres-cream p-5 lg:col-span-7">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-myres-accent-soft text-myres-accent" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 2l7 3v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V5l7-3z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="font-display text-sm font-bold text-myres-ink">Always Owner-Only (Protected)</h2>
                        <p class="mt-1 text-xs leading-relaxed text-myres-muted">
                            Staff accounts can <strong class="text-myres-ink">never</strong> access Income &amp; Reports, Unit Pricing &amp; Payment QR Settings, SaaS Billing Renewals, Customer Refunds, Disapproving Confirmed Bookings, or Staff Management. Deactivating a staff account or resetting their password logs them out immediately.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Search & Status Filter Toolbar --}}
        <div class="mt-5 flex flex-col gap-3 rounded-[20px] border border-myres-border bg-myres-surface p-3.5 shadow-[var(--shadow-myres-card)] sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="9" r="6"/><path d="M17 17l-3.5-3.5"/>
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Search staff name or email…"
                    aria-label="Search staff accounts"
                    class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle pl-9 pr-3 text-xs text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                >
            </div>

            <select wire:model.live="statusFilter" aria-label="Filter staff status" class="min-h-11 rounded-[12px] border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none">
                <option value="all">All Staff</option>
                <option value="active">Active Only</option>
                <option value="deactivated">Deactivated Only</option>
            </select>
        </div>

        {{-- Staff Roster List --}}
        <div class="mt-5 space-y-3.5">
            @forelse ($staffMembers as $staff)
                @php
                    $effectivePerms = $staff->effectiveStaffPermissions();
                    $hasSensitiveQr = in_array(StaffPermission::VerifyQrPayments->value, $effectivePerms, true);
                @endphp
                <article wire:key="owner-staff-{{ $staff->id }}" class="rounded-[24px] border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)] {{ $staff->isActive() ? '' : 'opacity-75' }}">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-display text-base font-bold text-myres-ink">{{ $staff->name }}</h3>
                                <x-myres.status-pill :variant="$staff->isActive() ? 'confirmed' : 'cancelled'">
                                    {{ $staff->isActive() ? 'Active' : 'Deactivated' }}
                                </x-myres.status-pill>
                                <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-myres-accent tabular-nums">
                                    {{ count($effectivePerms) }}/{{ count($allPermissions) }} permissions
                                </span>
                                @if ($hasSensitiveQr)
                                    <span class="rounded-full bg-slot-waitlist-bg px-2.5 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg">
                                        Opt-In: QR Payment Verify
                                    </span>
                                @endif
                            </div>

                            <div class="mt-1 font-mono text-xs text-myres-muted">{{ $staff->email }}</div>

                            {{-- Permission Chips --}}
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @if ($effectivePerms === [])
                                    <span class="rounded-full border border-myres-border bg-myres-subtle px-2.5 py-1 text-[11px] font-semibold text-myres-muted">
                                        View-Only Agenda (no write actions enabled)
                                    </span>
                                @else
                                    @foreach ($allPermissions as $perm)
                                        @if (in_array($perm->value, $effectivePerms, true))
                                            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $perm->isSensitiveOptIn() ? 'border border-slot-waitlist-border bg-slot-waitlist-bg/60 text-slot-waitlist-fg' : 'border border-myres-border bg-myres-subtle text-myres-charcoal' }}">
                                                {{ $perm->label() }}
                                            </span>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </div>

                        {{-- Action Buttons (>= 44px touch targets) --}}
                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                type="button"
                                wire:click="openPermissionsModal({{ $staff->id }})"
                                class="min-h-11 cursor-pointer rounded-[12px] bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover"
                            >
                                Permissions
                            </button>
                            <button
                                type="button"
                                wire:click="openEditModal({{ $staff->id }})"
                                class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                wire:click="openResetPasswordModal({{ $staff->id }})"
                                class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                            >
                                Reset Password
                            </button>
                            <button
                                type="button"
                                wire:click="toggleStaffActive({{ $staff->id }})"
                                @if ($staff->isActive())
                                    wire:confirm="Deactivate {{ $staff->name }}? They will be logged out immediately."
                                @endif
                                class="min-h-11 cursor-pointer rounded-[12px] border px-3.5 text-xs font-bold transition {{ $staff->isActive() ? 'border-slot-danger-fg/30 bg-slot-danger-bg text-slot-danger-fg hover:bg-slot-danger-fg hover:text-white' : 'border-slot-available-border/40 bg-slot-available-bg text-slot-available-fg hover:border-slot-available-border' }}"
                            >
                                {{ $staff->isActive() ? 'Deactivate' : 'Reactivate' }}
                            </button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-[24px] border border-dashed border-myres-border bg-myres-surface p-10 text-center">
                    <p class="font-display text-base font-bold text-myres-ink">No staff accounts yet</p>
                    <p class="mt-1 text-xs text-myres-muted">
                        Add front-desk or court staff accounts so your team can scan QR passes, block walk-ins, and host Open Play without seeing your income reports or settings.
                    </p>
                    <div class="mt-4">
                        <x-myres.button type="button" wire:click="openCreateModal" variant="primary" :arrow="true">
                            Add Your First Staff Member
                        </x-myres.button>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($staffMembers->hasPages())
            <div class="mt-5">
                {{ $staffMembers->links() }}
            </div>
        @endif

        {{-- MODAL 1: CREATE STAFF ACCOUNT + PERMISSIONS --}}
        @if ($showCreateModal)
            <div
                class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[3px] sm:items-center sm:p-5"
                wire:click.self="closeAllModals"
            >
                <div
                    x-data="{
                        selected: $wire.entangle('newPermissions'),
                        presets: @js($presetMatrixJson),
                        presetLabels: @js($presetLabelsJson),
                        showPass: false,
                        has(val) {
                            return Array.isArray(this.selected) && this.selected.includes(val);
                        },
                        matchesPreset(key) {
                            if (!Array.isArray(this.selected) || !Array.isArray(this.presets[key])) return false;
                            if (this.selected.length !== this.presets[key].length) return false;
                            return this.presets[key].every((v) => this.selected.includes(v));
                        },
                        activePresetLabel() {
                            for (const key of Object.keys(this.presets)) {
                                if (this.matchesPreset(key)) return this.presetLabels[key];
                            }
                            return 'Custom Permissions';
                        },
                        generatePassword() {
                            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
                            const bytes = new Uint32Array(12);
                            window.crypto.getRandomValues(bytes);
                            const generated = Array.from(bytes, (b) => chars[b % chars.length]).join('');
                            $wire.set('newPassword', generated);
                            this.showPass = true;
                        },
                    }"
                    class="myres-sheet-enter flex max-h-[92dvh] w-full max-w-3xl flex-col overflow-hidden rounded-t-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)] sm:max-h-[88dvh] sm:rounded-[28px]"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="create-staff-title"
                >
                    {{-- Sticky Modal Header --}}
                    <div class="flex shrink-0 items-start justify-between gap-4 border-b border-myres-border bg-myres-surface px-5 py-4 sm:px-7 sm:py-5">
                        <div class="flex min-w-0 items-start gap-3.5">
                            <span class="mt-0.5 hidden h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-myres-accent-soft text-myres-accent sm:flex" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="8" cy="6.5" r="3"/><path d="M2.5 16.5a5.5 5.5 0 0 1 11 0M15.5 7v5M13 9.5h5"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 id="create-staff-title" class="font-display text-lg font-bold tracking-[-0.02em] text-myres-ink sm:text-xl">
                                        Add Business Staff Account
                                    </h3>
                                    <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-myres-accent">
                                        {{ $business->name }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-myres-muted">
                                    Create a floor-operations login with granular access. Financial reports, settings, and billing stay locked.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="closeAllModals"
                            class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-subtle/70 text-myres-charcoal transition hover:border-myres-accent/40 hover:bg-myres-subtle hover:text-myres-ink focus-visible:ring-2 focus-visible:ring-myres-accent"
                            aria-label="Close modal"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    {{-- Scrollable Form Body + Sticky Footer --}}
                    <form wire:submit="createStaff" class="flex min-h-0 flex-1 flex-col">
                        <div class="flex-1 space-y-6 overflow-y-auto px-5 py-5 sm:px-7 sm:py-6">
                            @if ($actionError)
                                <div role="alert" class="rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                                    {{ $actionError }}
                                </div>
                            @endif

                            {{-- Section 01: Account Credentials --}}
                            <section aria-labelledby="staff-step-1-heading">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-myres-ink font-mono text-[10px] font-bold text-myres-accent-light dark:bg-myres-accent dark:text-white">01</span>
                                    <h4 id="staff-step-1-heading" class="font-display text-sm font-bold text-myres-ink">Account Credentials</h4>
                                </div>

                                <div class="mt-3.5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="staff-new-name" class="block text-xs font-bold text-myres-charcoal">
                                            Full Name <span class="text-slot-danger-fg">*</span>
                                        </label>
                                        <div class="relative mt-1.5">
                                            <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="10" cy="6.5" r="3"/><path d="M4 16.5a6 6 0 0 1 12 0"/>
                                            </svg>
                                            <input
                                                id="staff-new-name"
                                                type="text"
                                                minlength="2"
                                                maxlength="120"
                                                wire:model="newName"
                                                required
                                                autocomplete="name"
                                                placeholder="e.g. Marco Cruz"
                                                class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle pl-10 pr-3.5 text-sm text-myres-ink placeholder:font-normal placeholder:text-myres-muted/45 transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                            >
                                        </div>
                                        @error('newName') <p class="mt-1.5 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label for="staff-new-email" class="block text-xs font-bold text-myres-charcoal">
                                            Login Email <span class="text-slot-danger-fg">*</span>
                                        </label>
                                        <div class="relative mt-1.5">
                                            <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="M3.5 6l6.5 4.5L16.5 6"/>
                                            </svg>
                                            <input
                                                id="staff-new-email"
                                                type="email"
                                                wire:model="newEmail"
                                                required
                                                autocomplete="email"
                                                placeholder="staff@venue.ph"
                                                class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle pl-10 pr-3.5 text-sm text-myres-ink placeholder:font-normal placeholder:text-myres-muted/45 transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                            >
                                        </div>
                                        @error('newEmail') <p class="mt-1.5 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <label for="staff-new-pass" class="block text-xs font-bold text-myres-charcoal">
                                            Temporary Password <span class="text-slot-danger-fg">*</span>
                                        </label>
                                        <button
                                            type="button"
                                            x-on:click="generatePassword()"
                                            class="inline-flex min-h-7 cursor-pointer items-center gap-1 rounded-lg px-2 text-[11px] font-bold text-myres-accent transition hover:bg-myres-accent-soft"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M16.5 10a6.5 6.5 0 1 1-1.9-4.6L16.5 7M16.5 3.5V7H13"/>
                                            </svg>
                                            <span>Generate strong password</span>
                                        </button>
                                    </div>
                                    <div class="relative mt-1.5">
                                        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="4" y="9" width="12" height="8" rx="2"/><path d="M7 9V6.5a3 3 0 0 1 6 0V9"/>
                                        </svg>
                                        <input
                                            id="staff-new-pass"
                                            x-bind:type="showPass ? 'text' : 'password'"
                                            wire:model="newPassword"
                                            required
                                            autocomplete="new-password"
                                            placeholder="Minimum 8 characters"
                                            class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle pl-10 pr-12 font-mono text-sm text-myres-ink placeholder:font-sans placeholder:font-normal placeholder:text-myres-muted/45 transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                        >
                                        <button
                                            type="button"
                                            x-on:click="showPass = !showPass"
                                            class="absolute top-1/2 right-1 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-myres-muted transition hover:bg-myres-surface hover:text-myres-ink"
                                            x-bind:aria-label="showPass ? 'Hide password' : 'Show password'"
                                        >
                                            <svg x-show="!showPass" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10z"/><circle cx="10" cy="10" r="2.2"/>
                                            </svg>
                                            <svg x-show="showPass" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 3l14 14M8.5 8.6a2.2 2.2 0 0 0 2.9 2.9M6.2 6.3C4.1 7.6 2.7 10 2.7 10s2.8 5.2 7.3 5.2c1.4 0 2.6-.4 3.7-1.1M10 4.8c4.5 0 7.3 5.2 7.3 5.2a13.2 13.2 0 0 1-2.1 2.7"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <p class="mt-1 text-[11px] text-myres-muted">Minimum 8 characters. Share directly with your staff member for sign-in at <span class="font-mono">/login</span>.</p>
                                    @error('newPassword') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                            </section>

                            <div class="border-t border-myres-border"></div>

                            {{-- Section 02: Operational Permissions --}}
                            <section aria-labelledby="staff-step-2-heading">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-myres-ink font-mono text-[10px] font-bold text-myres-accent-light dark:bg-myres-accent dark:text-white">02</span>
                                        <div>
                                            <h4 id="staff-step-2-heading" class="font-display text-sm font-bold text-myres-ink">Operational Permissions</h4>
                                        </div>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full border border-myres-border bg-myres-subtle px-2.5 py-1 font-mono text-[11px] font-bold text-myres-ink tabular-nums"
                                        x-text="(selected?.length ?? 0) + ' / {{ count($allPermissions) }} enabled'"
                                    ></span>
                                </div>

                                {{-- Balanced 4-Column Preset Selector --}}
                                <div class="mt-3.5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                    @foreach ($permissionPresets as $key => $preset)
                                        <button
                                            type="button"
                                            wire:click="applyNewPermissionPreset('{{ $key }}')"
                                            x-bind:class="matchesPreset('{{ $key }}')
                                                ? 'border-myres-accent bg-myres-accent-soft text-myres-accent ring-1 ring-myres-accent/30 shadow-xs'
                                                : 'border-myres-border bg-myres-subtle/60 text-myres-charcoal hover:border-myres-accent/45 hover:bg-myres-surface'"
                                            class="flex min-h-12 cursor-pointer flex-col items-start justify-center rounded-xl border px-3 py-2 text-left transition"
                                        >
                                            <span class="flex w-full items-center justify-between gap-1 text-[11px] font-bold leading-tight">
                                                <span class="truncate">{{ $preset['label'] }}</span>
                                                <span
                                                    x-show="matchesPreset('{{ $key }}')"
                                                    class="h-2 w-2 shrink-0 rounded-full bg-myres-accent"
                                                    aria-hidden="true"
                                                ></span>
                                            </span>
                                            <span class="mt-0.5 font-mono text-[10px] opacity-75 tabular-nums">
                                                {{ count($preset['permissions']) === 0 ? 'Read-only' : count($preset['permissions']).' enabled' }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>

                                {{-- 2-Column Standard Floor Operational Toggle Cards --}}
                                <div class="mt-3.5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    @foreach ($standardPermissions as $perm)
                                        <label
                                            x-bind:class="has('{{ $perm->value }}')
                                                ? 'border-myres-accent/45 bg-myres-accent-soft/45 dark:bg-myres-accent-soft'
                                                : 'border-myres-border bg-myres-surface hover:border-myres-accent/30'"
                                            class="group relative flex cursor-pointer items-start justify-between gap-3 rounded-2xl border p-3.5 transition duration-150"
                                        >
                                            <input
                                                type="checkbox"
                                                value="{{ $perm->value }}"
                                                wire:model="newPermissions"
                                                class="peer sr-only"
                                            >
                                            <span class="flex min-w-0 items-start gap-2.5">
                                                <span
                                                    x-bind:class="has('{{ $perm->value }}') ? 'bg-myres-accent text-white' : 'bg-myres-subtle text-myres-muted'"
                                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl transition"
                                                    aria-hidden="true"
                                                >
                                                    @if ($perm === StaffPermission::CheckIn)
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/></svg>
                                                    @elseif ($perm === StaffPermission::ManageWalkIns)
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="9" width="12" height="8" rx="2"/><path d="M7 9V6.5a3 3 0 0 1 6 0V9"/></svg>
                                                    @elseif ($perm === StaffPermission::ManageWaitlists)
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10 15V5M6 9l4-4 4 4M4 17h12"/></svg>
                                                    @elseif ($perm === StaffPermission::RescheduleBookings)
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14M10 12h3"/></svg>
                                                    @elseif ($perm === StaffPermission::MarkNoShow)
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="8.5" cy="6.5" r="3"/><path d="M3 16.5a5.5 5.5 0 0 1 9.5-3.7M14 13l3.5 3.5M17.5 13L14 16.5"/></svg>
                                                    @else
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/></svg>
                                                    @endif
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-bold text-myres-ink leading-snug">{{ $perm->label() }}</span>
                                                    <span class="mt-0.5 block text-[11px] leading-relaxed text-myres-muted">{{ $perm->description() }}</span>
                                                </span>
                                            </span>

                                            <span
                                                x-bind:class="has('{{ $perm->value }}') ? 'bg-myres-accent' : 'bg-myres-border dark:bg-white/15'"
                                                class="relative mt-1 inline-flex h-6 w-10 shrink-0 items-center rounded-full transition-colors duration-200 peer-focus-visible:ring-2 peer-focus-visible:ring-myres-accent peer-focus-visible:ring-offset-2"
                                                aria-hidden="true"
                                            >
                                                <span
                                                    x-bind:class="has('{{ $perm->value }}') ? 'translate-x-4.5' : 'translate-x-0.5'"
                                                    class="inline-block h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200"
                                                ></span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>

                                {{-- Separated Full-Width Opt-In Sensitive Permission --}}
                                @foreach ($sensitivePermissions as $perm)
                                    <label
                                        x-bind:class="has('{{ $perm->value }}')
                                            ? 'border-slot-waitlist-border bg-slot-waitlist-bg/65 ring-1 ring-slot-waitlist-border/35'
                                            : 'border-slot-waitlist-border/50 bg-slot-waitlist-bg/25 hover:border-slot-waitlist-border'"
                                        class="mt-3 flex cursor-pointer items-start justify-between gap-3 rounded-2xl border p-4 transition duration-150"
                                    >
                                        <input
                                            type="checkbox"
                                            value="{{ $perm->value }}"
                                            wire:model="newPermissions"
                                            class="peer sr-only"
                                        >
                                        <span class="flex min-w-0 items-start gap-3">
                                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slot-waitlist-bg text-slot-waitlist-fg ring-1 ring-slot-waitlist-border/40" aria-hidden="true">
                                                <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M5 3h10a1 1 0 0 1 1 1v13l-2.5-1.5L11 17l-2.5-1.5L6 17l-2-1.2V4a1 1 0 0 1 1-1z"/><path d="M7.5 8h5M7.5 11.5h3.5"/>
                                                </svg>
                                            </span>
                                            <span class="min-w-0">
                                                <span class="flex flex-wrap items-center gap-2 text-xs font-bold text-myres-ink">
                                                    <span>{{ $perm->label() }}</span>
                                                    <span class="rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg ring-1 ring-slot-waitlist-border/35">
                                                        Sensitive Opt-In · Off by Default
                                                    </span>
                                                </span>
                                                <span class="mt-1 block text-[11px] leading-relaxed text-myres-muted">{{ $perm->description() }}</span>
                                            </span>
                                        </span>

                                        <span
                                            x-bind:class="has('{{ $perm->value }}') ? 'bg-slot-waitlist-border' : 'bg-myres-border dark:bg-white/15'"
                                            class="relative mt-1 inline-flex h-6 w-10 shrink-0 items-center rounded-full transition-colors duration-200 peer-focus-visible:ring-2 peer-focus-visible:ring-slot-waitlist-border peer-focus-visible:ring-offset-2"
                                            aria-hidden="true"
                                        >
                                            <span
                                                x-bind:class="has('{{ $perm->value }}') ? 'translate-x-4.5' : 'translate-x-0.5'"
                                                class="inline-block h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200"
                                            ></span>
                                        </span>
                                    </label>
                                @endforeach

                                @error('newPermissions.*') <p class="mt-2 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror

                                <div class="mt-3 flex items-center gap-2 rounded-xl border border-myres-border bg-myres-cream/80 px-3.5 py-2.5 text-[11px] text-myres-muted">
                                    <svg class="h-4 w-4 shrink-0 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M10 2l7 3v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V5l7-3z"/>
                                    </svg>
                                    <span>Income Reports, Pricing &amp; Payment QR Settings, SaaS Billing, Refunds, and Staff Management always remain <strong class="text-myres-ink">Owner-only</strong>.</span>
                                </div>
                            </section>
                        </div>

                        {{-- Sticky Modal Footer --}}
                        <div class="flex shrink-0 flex-col gap-3 border-t border-myres-border bg-myres-subtle/75 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                            <div class="hidden items-center gap-2 text-xs text-myres-muted sm:flex">
                                <span class="h-2 w-2 rounded-full bg-myres-accent" aria-hidden="true"></span>
                                <span class="font-semibold text-myres-ink" x-text="activePresetLabel()"></span>
                                <span>·</span>
                                <span class="font-mono tabular-nums" x-text="(selected?.length ?? 0) + ' permissions'"></span>
                            </div>

                            <div class="flex w-full items-center gap-2.5 sm:w-auto">
                                <x-myres.button type="button" variant="ghost" wire:click="closeAllModals" class="flex-1 sm:flex-none">
                                    Cancel
                                </x-myres.button>
                                <x-myres.button
                                    type="submit"
                                    variant="primary"
                                    :arrow="true"
                                    wire:loading.attr="disabled"
                                    wire:target="createStaff"
                                    class="flex-1 sm:flex-none"
                                >
                                    <span wire:loading.remove wire:target="createStaff">Create Staff Account</span>
                                    <span wire:loading wire:target="createStaff">Creating…</span>
                                </x-myres.button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- MODAL 2: MANAGE GRANULAR STAFF PERMISSIONS --}}
        @if ($showPermissionsModal)
            <div
                class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[3px] sm:items-center sm:p-5"
                wire:click.self="closeAllModals"
            >
                <div
                    x-data="{
                        selected: $wire.entangle('editPermissions'),
                        presets: @js($presetMatrixJson),
                        presetLabels: @js($presetLabelsJson),
                        has(val) {
                            return Array.isArray(this.selected) && this.selected.includes(val);
                        },
                        matchesPreset(key) {
                            if (!Array.isArray(this.selected) || !Array.isArray(this.presets[key])) return false;
                            if (this.selected.length !== this.presets[key].length) return false;
                            return this.presets[key].every((v) => this.selected.includes(v));
                        },
                        activePresetLabel() {
                            for (const key of Object.keys(this.presets)) {
                                if (this.matchesPreset(key)) return this.presetLabels[key];
                            }
                            return 'Custom Permissions';
                        },
                    }"
                    class="myres-sheet-enter flex max-h-[92dvh] w-full max-w-2xl flex-col overflow-hidden rounded-t-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)] sm:max-h-[88dvh] sm:rounded-[28px]"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="edit-perms-title"
                >
                    <div class="flex shrink-0 items-start justify-between gap-4 border-b border-myres-border bg-myres-surface px-5 py-4 sm:px-7 sm:py-5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 id="edit-perms-title" class="font-display text-lg font-bold tracking-[-0.02em] text-myres-ink sm:text-xl">Staff Permissions</h3>
                                <span
                                    class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-myres-accent tabular-nums"
                                    x-text="(selected?.length ?? 0) + ' / {{ count($allPermissions) }} enabled'"
                                ></span>
                            </div>
                            <p class="mt-0.5 truncate font-mono text-xs text-myres-muted">{{ $permissionsStaffLabel }}</p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeAllModals"
                            class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-subtle/70 text-myres-charcoal transition hover:border-myres-accent/40 hover:bg-myres-subtle"
                            aria-label="Close permissions modal"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="saveStaffPermissions" class="flex min-h-0 flex-1 flex-col">
                        <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-7">
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ($permissionPresets as $key => $preset)
                                    <button
                                        type="button"
                                        wire:click="applyEditPermissionPreset('{{ $key }}')"
                                        x-bind:class="matchesPreset('{{ $key }}')
                                            ? 'border-myres-accent bg-myres-accent-soft text-myres-accent ring-1 ring-myres-accent/30 shadow-xs'
                                            : 'border-myres-border bg-myres-subtle/60 text-myres-charcoal hover:border-myres-accent/45 hover:bg-myres-surface'"
                                        class="flex min-h-12 cursor-pointer flex-col items-start justify-center rounded-xl border px-3 py-2 text-left transition"
                                    >
                                        <span class="flex w-full items-center justify-between gap-1 text-[11px] font-bold leading-tight">
                                            <span class="truncate">{{ $preset['label'] }}</span>
                                            <span x-show="matchesPreset('{{ $key }}')" class="h-2 w-2 shrink-0 rounded-full bg-myres-accent" aria-hidden="true"></span>
                                        </span>
                                        <span class="mt-0.5 font-mono text-[10px] opacity-75 tabular-nums">
                                            {{ count($preset['permissions']) === 0 ? 'Read-only' : count($preset['permissions']).' enabled' }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                @foreach ($standardPermissions as $perm)
                                    <label
                                        x-bind:class="has('{{ $perm->value }}')
                                            ? 'border-myres-accent/45 bg-myres-accent-soft/45 dark:bg-myres-accent-soft'
                                            : 'border-myres-border bg-myres-surface hover:border-myres-accent/30'"
                                        class="flex cursor-pointer items-start justify-between gap-3 rounded-2xl border p-3.5 transition duration-150"
                                    >
                                        <input
                                            type="checkbox"
                                            value="{{ $perm->value }}"
                                            wire:model="editPermissions"
                                            class="peer sr-only"
                                        >
                                        <span class="min-w-0">
                                            <span class="block text-xs font-bold text-myres-ink leading-snug">{{ $perm->label() }}</span>
                                            <span class="mt-0.5 block text-[11px] leading-relaxed text-myres-muted">{{ $perm->description() }}</span>
                                        </span>
                                        <span
                                            x-bind:class="has('{{ $perm->value }}') ? 'bg-myres-accent' : 'bg-myres-border dark:bg-white/15'"
                                            class="relative mt-1 inline-flex h-6 w-10 shrink-0 items-center rounded-full transition-colors duration-200 peer-focus-visible:ring-2 peer-focus-visible:ring-myres-accent peer-focus-visible:ring-offset-2"
                                            aria-hidden="true"
                                        >
                                            <span
                                                x-bind:class="has('{{ $perm->value }}') ? 'translate-x-4.5' : 'translate-x-0.5'"
                                                class="inline-block h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200"
                                            ></span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            @foreach ($sensitivePermissions as $perm)
                                <label
                                    x-bind:class="has('{{ $perm->value }}')
                                        ? 'border-slot-waitlist-border bg-slot-waitlist-bg/65 ring-1 ring-slot-waitlist-border/35'
                                        : 'border-slot-waitlist-border/50 bg-slot-waitlist-bg/25 hover:border-slot-waitlist-border'"
                                    class="flex cursor-pointer items-start justify-between gap-3 rounded-2xl border p-4 transition duration-150"
                                >
                                    <input
                                        type="checkbox"
                                        value="{{ $perm->value }}"
                                        wire:model="editPermissions"
                                        class="peer sr-only"
                                    >
                                    <span class="min-w-0">
                                        <span class="flex flex-wrap items-center gap-2 text-xs font-bold text-myres-ink">
                                            <span>{{ $perm->label() }}</span>
                                            <span class="rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg">Sensitive Opt-In</span>
                                        </span>
                                        <span class="mt-1 block text-[11px] leading-relaxed text-myres-muted">{{ $perm->description() }}</span>
                                    </span>
                                    <span
                                        x-bind:class="has('{{ $perm->value }}') ? 'bg-slot-waitlist-border' : 'bg-myres-border dark:bg-white/15'"
                                        class="relative mt-1 inline-flex h-6 w-10 shrink-0 items-center rounded-full transition-colors duration-200 peer-focus-visible:ring-2 peer-focus-visible:ring-slot-waitlist-border peer-focus-visible:ring-offset-2"
                                        aria-hidden="true"
                                    >
                                        <span
                                            x-bind:class="has('{{ $perm->value }}') ? 'translate-x-4.5' : 'translate-x-0.5'"
                                            class="inline-block h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200"
                                        ></span>
                                    </span>
                                </label>
                            @endforeach

                            @error('editPermissions.*') <p class="text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex shrink-0 flex-col gap-3 border-t border-myres-border bg-myres-subtle/75 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                            <div class="hidden items-center gap-2 text-xs text-myres-muted sm:flex">
                                <span class="h-2 w-2 rounded-full bg-myres-accent" aria-hidden="true"></span>
                                <span class="font-semibold text-myres-ink" x-text="activePresetLabel()"></span>
                            </div>
                            <div class="flex w-full items-center gap-2.5 sm:w-auto">
                                <x-myres.button type="button" variant="ghost" wire:click="closeAllModals" class="flex-1 sm:flex-none">Cancel</x-myres.button>
                                <x-myres.button
                                    type="submit"
                                    variant="primary"
                                    :arrow="true"
                                    wire:loading.attr="disabled"
                                    wire:target="saveStaffPermissions"
                                    class="flex-1 sm:flex-none"
                                >
                                    <span wire:loading.remove wire:target="saveStaffPermissions">Save Permissions</span>
                                    <span wire:loading wire:target="saveStaffPermissions">Saving…</span>
                                </x-myres.button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- MODAL 3: EDIT STAFF PROFILE --}}
        @if ($showEditModal)
            <div class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[3px] sm:items-center sm:p-4" wire:click.self="closeAllModals">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)] sm:rounded-[28px]" role="dialog" aria-modal="true" aria-labelledby="edit-staff-title">
                    <div class="flex items-start justify-between gap-3 border-b border-myres-border px-6 py-4">
                        <div>
                            <h3 id="edit-staff-title" class="font-display text-lg font-bold tracking-tight text-myres-ink">Edit Staff Profile</h3>
                            <p class="mt-0.5 text-xs text-myres-muted">Update display name or sign-in email.</p>
                        </div>
                        <button type="button" wire:click="closeAllModals" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-subtle/70 text-myres-charcoal hover:bg-myres-subtle" aria-label="Close edit modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="saveStaff" class="space-y-4 p-6">
                        <div>
                            <label for="staff-edit-name" class="block text-xs font-bold text-myres-charcoal">Full Name</label>
                            <input id="staff-edit-name" type="text" minlength="2" maxlength="120" wire:model="editName" required class="mt-1.5 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-ink focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none">
                            @error('editName') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="staff-edit-email" class="block text-xs font-bold text-myres-charcoal">Login Email</label>
                            <input id="staff-edit-email" type="email" wire:model="editEmail" required class="mt-1.5 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-ink focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none">
                            @error('editEmail') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-2.5 pt-2">
                            <x-myres.button type="button" variant="ghost" wire:click="closeAllModals" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveStaff" class="flex-1">Save Changes</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- MODAL 4: RESET STAFF PASSWORD --}}
        @if ($showResetPasswordModal)
            <div class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[3px] sm:items-center sm:p-4" wire:click.self="closeAllModals">
                <div
                    x-data="{
                        showResetPass: false,
                        generateResetPassword() {
                            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
                            const bytes = new Uint32Array(12);
                            window.crypto.getRandomValues(bytes);
                            const generated = Array.from(bytes, (b) => chars[b % chars.length]).join('');
                            $wire.set('resetPasswordValue', generated);
                            this.showResetPass = true;
                        },
                    }"
                    class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)] sm:rounded-[28px]"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="reset-staff-pass-title"
                >
                    <div class="flex items-start justify-between gap-3 border-b border-myres-border px-6 py-4">
                        <div class="min-w-0">
                            <h3 id="reset-staff-pass-title" class="font-display text-lg font-bold tracking-tight text-myres-ink">Reset Staff Password</h3>
                            <p class="mt-0.5 truncate font-mono text-xs text-myres-muted">{{ $resetPasswordStaffLabel }}</p>
                        </div>
                        <button type="button" wire:click="closeAllModals" class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-subtle/70 text-myres-charcoal hover:bg-myres-subtle" aria-label="Close password modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <form wire:submit="confirmResetPassword" class="space-y-4 p-6">
                        <p class="rounded-xl border border-myres-border bg-myres-cream px-3.5 py-2.5 text-xs text-myres-muted">
                            Saving a new password immediately signs this staff account out of all active devices.
                        </p>

                        @if ($actionError)
                            <div role="alert" class="rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                                {{ $actionError }}
                            </div>
                        @endif

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label for="staff-reset-pass" class="block text-xs font-bold text-myres-charcoal">New Password</label>
                                <button
                                    type="button"
                                    x-on:click="generateResetPassword()"
                                    class="inline-flex min-h-7 cursor-pointer items-center gap-1 rounded-lg px-2 text-[11px] font-bold text-myres-accent hover:bg-myres-accent-soft"
                                >
                                    <span>Generate strong password</span>
                                </button>
                            </div>
                            <div class="relative mt-1.5">
                                <input
                                    id="staff-reset-pass"
                                    x-bind:type="showResetPass ? 'text' : 'password'"
                                    wire:model="resetPasswordValue"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Minimum 8 characters"
                                    class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 pr-12 font-mono text-sm text-myres-ink placeholder:font-sans focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    x-on:click="showResetPass = !showResetPass"
                                    class="absolute top-1/2 right-1 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-myres-muted hover:bg-myres-surface hover:text-myres-ink"
                                    x-bind:aria-label="showResetPass ? 'Hide password' : 'Show password'"
                                >
                                    <svg x-show="!showResetPass" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10z"/><circle cx="10" cy="10" r="2.2"/>
                                    </svg>
                                    <svg x-show="showResetPass" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 3l14 14M8.5 8.6a2.2 2.2 0 0 0 2.9 2.9M6.2 6.3C4.1 7.6 2.7 10 2.7 10s2.8 5.2 7.3 5.2c1.4 0 2.6-.4 3.7-1.1M10 4.8c4.5 0 7.3 5.2 7.3 5.2a13.2 13.2 0 0 1-2.1 2.7"/>
                                    </svg>
                                </button>
                            </div>
                            @error('resetPasswordValue') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-2.5 pt-1">
                            <x-myres.button type="button" variant="ghost" wire:click="closeAllModals" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="confirmResetPassword" class="flex-1">Update Password</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
