@php
    $initials = collect(explode(' ', trim($actor->name)))
        ->filter()
        ->take(2)
        ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';
@endphp

<div>
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-20 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="font-mono text-xs font-bold tracking-wider text-myres-accent uppercase">Personal Account &amp; Security</span>
                <h1 class="font-display mt-1 text-2xl font-bold tracking-[-0.025em] text-myres-ink sm:text-3xl">
                    Account &amp; Profile Settings
                </h1>
                <p class="mt-1 text-sm text-myres-muted">
                    Update your display name, login username (email address), and encrypted password. Sensitive changes require your current password.
                </p>
            </div>

            <a
                href="{{ $portal === 'admin' ? route('admin.dashboard') : route('owner.agenda') }}"
                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-surface px-4 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
            >
                <span aria-hidden="true">←</span>
                <span>{{ $portal === 'admin' ? 'Back to Monitor' : "Back to Today's Agenda" }}</span>
            </a>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left Column: Read-Only Identity, Business & Staff Permission Summary --}}
            <aside class="space-y-5 lg:col-span-4">
                <div class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                    <div class="myres-card-header-band px-5 py-6 text-white">
                        <div class="flex items-center gap-3.5">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-myres-accent font-mono text-sm font-bold text-white shadow-xs">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0">
                                <h2 class="font-display truncate text-base font-bold text-white">{{ $actor->name }}</h2>
                                <p class="mt-0.5 truncate font-mono text-[11px] text-myres-on-dark-muted">{{ $actor->email }}</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-white/12 px-2.5 py-1 font-mono text-[10px] font-bold tracking-wide text-myres-accent-light uppercase">
                                {{ $actor->role?->label() }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slot-available-bg/20 px-2.5 py-1 font-mono text-[10px] font-bold text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                Active
                            </span>
                        </div>
                    </div>

                    <div class="space-y-3 p-5 text-xs">
                        @if ($business)
                            <div class="rounded-2xl border border-myres-border bg-myres-subtle/70 p-3.5">
                                <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">Assigned Business</div>
                                <div class="font-display mt-1 text-sm font-bold text-myres-ink">{{ $business->name }}</div>
                                <div class="mt-0.5 text-[11px] text-myres-muted">{{ $business->categoryLabel() }}</div>
                            </div>
                        @elseif ($actor->isSuperAdmin())
                            <div class="rounded-2xl border border-myres-border bg-myres-subtle/70 p-3.5">
                                <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">Platform Scope</div>
                                <div class="font-display mt-1 text-sm font-bold text-myres-ink">Global Super Admin</div>
                                <div class="mt-0.5 text-[11px] text-myres-muted">Full oversight across all partner venues</div>
                            </div>
                        @endif

                        <div class="rounded-2xl border border-myres-accent/25 bg-myres-accent-soft/55 p-3.5 text-[11px]">
                            <div class="font-mono text-[10px] font-bold tracking-wider text-myres-accent uppercase">Your Sign-In Credentials</div>
                            <dl class="mt-2 space-y-1.5">
                                <div>
                                    <dt class="text-[10px] font-semibold text-myres-muted">Username (Use this to sign in)</dt>
                                    <dd class="mt-0.5 truncate font-mono text-xs font-bold text-myres-ink">{{ $actor->email }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-semibold text-myres-muted">Password</dt>
                                    <dd class="mt-0.5 font-mono text-xs font-semibold text-myres-charcoal">•••••••••••• <span class="font-sans text-[10px] font-normal text-myres-muted">(Encrypted)</span></dd>
                                </div>
                            </dl>
                            <p class="mt-2 text-[10px] leading-relaxed text-myres-muted">
                                Always sign in using your <strong>Username (Email Address)</strong> above — not your display name. Passwords are one-way encrypted and never stored in plain text.
                            </p>
                        </div>

                        <div class="rounded-2xl border border-myres-border bg-myres-cream p-3.5 text-[11px] leading-relaxed text-myres-muted">
                            <div class="font-bold text-myres-ink">Security Protection</div>
                            <p class="mt-1">
                                Changing your username (email) or password requires re-entering your current password. Password updates sign out all other active devices and rotate remember-me tokens.
                            </p>
                        </div>
                    </div>
                </div>

                @if ($actor->isBusinessStaff())
                    <div class="rounded-[24px] border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-display text-sm font-bold text-myres-ink">Your Operational Permissions</h3>
                            <span class="rounded-full bg-myres-subtle px-2 py-0.5 font-mono text-[10px] font-bold text-myres-muted">Read-Only</span>
                        </div>
                        <p class="mt-1 text-[11px] text-myres-muted">
                            Managed by your Business Owner in Staff &amp; Permissions.
                        </p>

                        <ul class="mt-3.5 space-y-2">
                            @foreach ($staffPermissions as $perm)
                                <li class="flex items-center justify-between gap-2 rounded-xl border px-3 py-2 text-xs {{ $perm['enabled'] ? 'border-myres-accent/30 bg-myres-accent-soft/45' : 'border-myres-border bg-myres-subtle/50 opacity-65' }}">
                                    <span class="font-semibold text-myres-ink">{{ $perm['label'] }}</span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $perm['enabled'] ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-myres-surface text-myres-muted ring-1 ring-myres-border' }}">
                                        {{ $perm['enabled'] ? 'On' : 'Off' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>

            {{-- Right Column: Profile Info Form + Change Password Form --}}
            <div class="space-y-6 lg:col-span-8">
                {{-- Card 1: Profile Information --}}
                <div
                    x-data="{ showEmailPass: false }"
                    class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]"
                >
                    <div class="border-b border-myres-border bg-myres-subtle/60 px-6 py-4">
                        <h2 class="font-display text-base font-bold text-myres-ink">Profile Information</h2>
                        <p class="mt-0.5 text-xs text-myres-muted">Keep your display name and login email up to date.</p>
                    </div>

                    <form wire:submit="saveProfile" class="space-y-4 p-6">
                        @if ($profileStatus)
                            <div role="status" class="rounded-2xl border border-slot-available-border/40 bg-slot-available-bg px-4 py-3 text-xs font-semibold text-slot-available-fg">
                                {{ $profileStatus }}
                            </div>
                        @endif

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="profile-name" class="block text-xs font-bold text-myres-charcoal">
                                    Display Name <span class="text-slot-danger-fg">*</span>
                                </label>
                                <input
                                    id="profile-name"
                                    type="text"
                                    minlength="2"
                                    maxlength="120"
                                    wire:model="name"
                                    required
                                    autocomplete="name"
                                    class="mt-1.5 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-ink transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                >
                                @error('name') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="profile-email" class="block text-xs font-bold text-myres-charcoal">
                                    Username (Email Address) <span class="text-slot-danger-fg">*</span>
                                </label>
                                <input
                                    id="profile-email"
                                    type="email"
                                    wire:model.live.debounce.250ms="email"
                                    required
                                    autocomplete="username"
                                    class="mt-1.5 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-ink transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                >
                                <p class="mt-1 text-[11px] text-myres-muted">This email serves as your login username on myreservation.space.</p>
                                @error('email') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @if ($emailChanged)
                            <div class="rounded-2xl border border-slot-waitlist-border/55 bg-slot-waitlist-bg/35 p-4">
                                <label for="profile-email-current-pass" class="block text-xs font-bold text-myres-ink">
                                    Confirm Current Password to Change Email <span class="text-slot-danger-fg">*</span>
                                </label>
                                <p class="mt-0.5 text-[11px] text-myres-muted">
                                    Because changing your email alters how you sign in, re-enter your current password to verify it's you.
                                </p>
                                <div class="relative mt-2">
                                    <input
                                        id="profile-email-current-pass"
                                        x-bind:type="showEmailPass ? 'text' : 'password'"
                                        wire:model="emailCurrentPassword"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Enter current password"
                                        class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-surface px-3.5 pr-12 text-sm text-myres-ink focus:border-myres-accent focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        x-on:click="showEmailPass = !showEmailPass"
                                        class="absolute top-1/2 right-1 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-myres-muted hover:bg-myres-subtle hover:text-myres-ink"
                                        x-bind:aria-label="showEmailPass ? 'Hide password' : 'Show password'"
                                    >
                                        <svg x-show="!showEmailPass" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10z"/><circle cx="10" cy="10" r="2.2"/>
                                        </svg>
                                        <svg x-show="showEmailPass" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 3l14 14M8.5 8.6a2.2 2.2 0 0 0 2.9 2.9M6.2 6.3C4.1 7.6 2.7 10 2.7 10s2.8 5.2 7.3 5.2c1.4 0 2.6-.4 3.7-1.1M10 4.8c4.5 0 7.3 5.2 7.3 5.2a13.2 13.2 0 0 1-2.1 2.7"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('emailCurrentPassword') <p class="mt-1.5 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        @endif

                        <div class="flex justify-end pt-1">
                            <x-myres.button
                                type="submit"
                                variant="primary"
                                :arrow="true"
                                wire:loading.attr="disabled"
                                wire:target="saveProfile"
                            >
                                <span wire:loading.remove wire:target="saveProfile">Save Profile</span>
                                <span wire:loading wire:target="saveProfile">Saving…</span>
                            </x-myres.button>
                        </div>
                    </form>
                </div>

                {{-- Card 2: Change Password & Session Security --}}
                <div
                    x-data="{ showCurrent: false, showNew: false }"
                    class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]"
                >
                    <div class="border-b border-myres-border bg-myres-subtle/60 px-6 py-4">
                        <h2 class="font-display text-base font-bold text-myres-ink">Change Password</h2>
                        <p class="mt-0.5 text-xs text-myres-muted">Use at least 8 characters. Updating your password signs out all other active devices.</p>
                    </div>

                    <form wire:submit="changePassword" class="space-y-4 p-6">
                        @if ($passwordStatus)
                            <div role="status" class="rounded-2xl border border-slot-available-border/40 bg-slot-available-bg px-4 py-3 text-xs font-semibold text-slot-available-fg">
                                {{ $passwordStatus }}
                            </div>
                        @endif

                        <div>
                            <label for="profile-current-password" class="block text-xs font-bold text-myres-charcoal">
                                Current Password <span class="text-slot-danger-fg">*</span>
                            </label>
                            <div class="relative mt-1.5">
                                <input
                                    id="profile-current-password"
                                    x-bind:type="showCurrent ? 'text' : 'password'"
                                    wire:model="currentPassword"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your current password"
                                    class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 pr-12 text-sm text-myres-ink transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    x-on:click="showCurrent = !showCurrent"
                                    class="absolute top-1/2 right-1 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-myres-muted hover:bg-myres-surface hover:text-myres-ink"
                                    x-bind:aria-label="showCurrent ? 'Hide current password' : 'Show current password'"
                                >
                                    <svg x-show="!showCurrent" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10z"/><circle cx="10" cy="10" r="2.2"/>
                                    </svg>
                                    <svg x-show="showCurrent" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 3l14 14M8.5 8.6a2.2 2.2 0 0 0 2.9 2.9M6.2 6.3C4.1 7.6 2.7 10 2.7 10s2.8 5.2 7.3 5.2c1.4 0 2.6-.4 3.7-1.1M10 4.8c4.5 0 7.3 5.2 7.3 5.2a13.2 13.2 0 0 1-2.1 2.7"/>
                                    </svg>
                                </button>
                            </div>
                            @error('currentPassword') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="profile-new-password" class="block text-xs font-bold text-myres-charcoal">
                                    New Password <span class="text-slot-danger-fg">*</span>
                                </label>
                                <div class="relative mt-1.5">
                                    <input
                                        id="profile-new-password"
                                        x-bind:type="showNew ? 'text' : 'password'"
                                        wire:model="newPassword"
                                        required
                                        autocomplete="new-password"
                                        placeholder="Minimum 8 characters"
                                        class="min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 pr-12 text-sm text-myres-ink transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        x-on:click="showNew = !showNew"
                                        class="absolute top-1/2 right-1 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-myres-muted hover:bg-myres-surface hover:text-myres-ink"
                                        x-bind:aria-label="showNew ? 'Hide new password' : 'Show new password'"
                                    >
                                        <svg x-show="!showNew" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10z"/><circle cx="10" cy="10" r="2.2"/>
                                        </svg>
                                        <svg x-show="showNew" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 3l14 14M8.5 8.6a2.2 2.2 0 0 0 2.9 2.9M6.2 6.3C4.1 7.6 2.7 10 2.7 10s2.8 5.2 7.3 5.2c1.4 0 2.6-.4 3.7-1.1M10 4.8c4.5 0 7.3 5.2 7.3 5.2a13.2 13.2 0 0 1-2.1 2.7"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('newPassword') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="profile-new-password-confirm" class="block text-xs font-bold text-myres-charcoal">
                                    Confirm New Password <span class="text-slot-danger-fg">*</span>
                                </label>
                                <input
                                    id="profile-new-password-confirm"
                                    x-bind:type="showNew ? 'text' : 'password'"
                                    wire:model="newPasswordConfirmation"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Re-enter new password"
                                    class="mt-1.5 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-ink transition focus:border-myres-accent focus:bg-myres-surface focus:ring-2 focus:ring-myres-accent/20 focus:outline-none"
                                >
                                @error('newPasswordConfirmation') <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <x-myres.button
                                type="submit"
                                variant="secondary"
                                :arrow="true"
                                wire:loading.attr="disabled"
                                wire:target="changePassword"
                            >
                                <span wire:loading.remove wire:target="changePassword">Update Password</span>
                                <span wire:loading wire:target="changePassword">Updating…</span>
                            </x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
