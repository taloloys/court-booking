@props([
    'idPrefix' => 'b2b-calc',
])

@php
    $reasons = [
        [
            'title' => 'Zero Double-Bookings',
            'description' => 'Database-level slot locking ensures online customers, group chats, and physical walk-ins never clash on the same court, chair, table, or room.',
            'icon' => 'lock',
        ],
        [
            'title' => 'Keep 100% of Every Booking',
            'description' => 'Customers pay straight to your GCash, Maya, or front desk. Toggle between Auto-Confirm or Manual QR Proof Verification with duplicate-reference blocking.',
            'icon' => 'wallet',
        ],
        [
            'title' => '1-Tap Walk-In & Waitlist Control',
            'description' => 'Lock walk-in slots on-site in one tap, and promote the next waitlisted customer in one tap when someone cancels or no-shows.',
            'icon' => 'bolt',
        ],
        [
            'title' => 'Built for Pickleball & Any Venue',
            'description' => 'Supports hourly courts, Pickleball Open Play queues, pension house rooms, coffee shop tables, study hubs, salons, clinics, and function halls.',
            'icon' => 'grid',
        ],
        [
            'title' => 'Real-Time Operations Visibility',
            'description' => 'See today\'s full agenda, pending QR payment approvals, checked-in guests, and walk-in blocks in one clean screen — zero messy notebooks.',
            'icon' => 'chart',
        ],
        [
            'title' => 'Self-Serve & Low Maintenance',
            'description' => 'Update your operating hours, unit names, hourly rates, payment QR details, and booking rules anytime without waiting on tech support.',
            'icon' => 'sliders',
        ],
    ];

    $onboardingSteps = [
        [
            'step' => '1',
            'title' => 'List Your Venue & Units',
            'description' => 'Set up your courts, rooms, chairs, or study tables with your rates, operating hours, and direct payment QR.',
        ],
        [
            'step' => '2',
            'title' => 'Share Your Booking Link (30 Days Free)',
            'description' => 'Post your myreservation.store link on Facebook, Viber, or a counter QR standee so customers reserve 24/7 with no signup required.',
        ],
        [
            'step' => '3',
            'title' => 'Stay Active for ₱700/mo Flat',
            'description' => 'After your free month, renew easily via GCash, GoTyme, or MariBank. Zero commission per booking and no lock-in contracts.',
        ],
    ];

    $trialModalId = "{$idPrefix}-trial-modal";
@endphp

<section id="for-business-owners" class="scroll-mt-24">
    {{-- B2B Pitch + Live Revenue Calculator Split --}}
    <div
        data-reveal
        data-anchor-surface
        class="relative overflow-hidden rounded-3xl border border-white/10 bg-rally-ink text-rally-on-dark shadow-[var(--shadow-rally-float)]"
    >
        <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-70" />

        <div class="relative p-6 sm:p-10 lg:p-12">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-6">
                    <h2 class="text-3xl font-bold tracking-[-0.03em] text-rally-on-dark leading-[1.04] sm:text-4xl lg:text-[2.75rem]">
                        For Business Owners: Fill empty slots for <span class="text-rally-accent-light">₱700/month flat.</span>
                    </h2>

                    <p class="mt-4 max-w-[54ch] text-sm leading-relaxed text-rally-on-dark-muted sm:text-base">
                        Stop losing customers in slow Facebook Messenger or Viber chats. Give your venue a 24/7 live reservation calendar, collect direct GCash, Maya, or on-site payments with zero gateway cuts, and manage walk-ins and waitlists from your phone.
                    </p>

                    {{-- Inline Hairline Key-Terms Bar (Replaces Generic 4-Box Grid) --}}
                    <dl class="mt-7 grid grid-cols-2 border-y border-white/12 py-4 sm:grid-cols-4">
                        <div class="pr-4 pb-3 sm:pb-0">
                            <dt class="text-xs text-rally-on-dark-muted">Free trial</dt>
                            <dd class="mt-0.5 font-mono text-lg font-bold text-rally-accent-light tabular-nums">30 Days</dd>
                        </div>
                        <div class="border-l border-white/12 pl-4 pb-3 sm:pr-4 sm:pb-0">
                            <dt class="text-xs text-rally-on-dark-muted">Commission</dt>
                            <dd class="mt-0.5 font-mono text-lg font-bold text-rally-accent-light tabular-nums">0%</dd>
                        </div>
                        <div class="border-t border-white/12 pt-3 pr-4 sm:border-t-0 sm:border-l sm:pt-0 sm:pl-4">
                            <dt class="text-xs text-rally-on-dark-muted">Flat fee</dt>
                            <dd class="mt-0.5 font-mono text-lg font-bold text-rally-accent-light tabular-nums">₱700/mo</dd>
                        </div>
                        <div class="border-t border-l border-white/12 pt-3 pl-4 sm:border-t-0 sm:pt-0">
                            <dt class="text-xs text-rally-on-dark-muted">Cancel anytime</dt>
                            <dd class="mt-0.5 text-lg font-bold text-rally-on-dark">No Lock-In</dd>
                        </div>
                    </dl>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <x-rally.button
                            type="button"
                            variant="primary"
                            :arrow="true"
                            data-trial-modal-open="{{ $trialModalId }}"
                        >
                            Start 30-Day Free Trial
                        </x-rally.button>

                        <x-rally.button
                            :href="route('login')"
                            variant="dark"
                            :arrow="true"
                        >
                            Owner Portal Sign In
                        </x-rally.button>
                    </div>
                </div>

                {{-- Interactive Empty Slot Revenue Calculator --}}
                <div class="lg:col-span-6">
                    <x-rally.revenue-calculator :id-prefix="$idPrefix" />
                </div>
            </div>
        </div>
    </div>

    {{-- Why Owners Switch — Architectural 2-Column Capability Ledger --}}
    <div data-reveal class="mt-12">
        <div class="max-w-2xl">
            <h3 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">
                Built to replace group chats, notebooks, and double-bookings
            </h3>
            <p class="mt-2 text-sm leading-relaxed text-rally-muted">
                Whether you run pickleball courts, a pension house, a coffee shop, a study hub, or a salon — every tool works straight out of the box.
            </p>
        </div>

        <div class="mt-6 overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
            <div class="grid grid-cols-1 divide-y divide-rally-border md:grid-cols-2 md:divide-y-0">
                @foreach ($reasons as $index => $reason)
                    @php
                        $ledgerBorders = [];
                        if ($index >= 2) {
                            $ledgerBorders[] = 'md:border-t md:border-rally-border';
                        }
                        if ($index % 2 === 1) {
                            $ledgerBorders[] = 'md:border-l md:border-rally-border';
                        }
                    @endphp
                    <div class="flex items-start gap-4 p-6 transition-colors duration-200 hover:bg-rally-subtle/60 sm:p-7 {{ implode(' ', $ledgerBorders) }}">
                        <span class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rally-accent-soft text-rally-accent" aria-hidden="true">
                            @switch($reason['icon'])
                                @case('lock')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                    @break
                                @case('wallet')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><path d="M16 12h2"/></svg>
                                    @break
                                @case('bolt')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h7l-1 8 10-12h-7l1-8Z"/></svg>
                                    @break
                                @case('grid')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                                    @break
                                @case('chart')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15v2M12 11v6M17 7v10"/></svg>
                                    @break
                                @default
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M2 14h4M10 8h4M18 16h4"/></svg>
                            @endswitch
                        </span>
                        <div class="min-w-0">
                            <h4 class="text-base font-bold text-rally-ink">{{ $reason['title'] }}</h4>
                            <p class="mt-1.5 text-xs leading-relaxed text-rally-muted sm:text-sm">{{ $reason['description'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- 3-Step Owner Onboarding Strip --}}
        <div class="mt-6 rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)] sm:p-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-xl font-bold tracking-tight text-rally-ink sm:text-2xl">
                        Go live in 3 steps — first 30 days on us
                    </h3>
                    <p class="mt-1 text-sm text-rally-muted">
                        Fast onboarding with zero setup fees and direct human support.
                    </p>
                </div>
                <x-rally.button
                    type="button"
                    variant="primary"
                    :arrow="true"
                    data-trial-modal-open="{{ $trialModalId }}"
                >
                    Avail 30-Day Free Trial
                </x-rally.button>
            </div>

            <x-rally.section-divider class="my-6" />

            <ol class="grid grid-cols-1 gap-6 md:grid-cols-3">
                @foreach ($onboardingSteps as $step)
                    <li class="flex items-start gap-3.5">
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-rally-ink font-mono text-xs font-bold text-rally-accent-light">
                            {{ $step['step'] }}
                        </span>
                        <div>
                            <h4 class="text-sm font-bold text-rally-ink">{{ $step['title'] }}</h4>
                            <p class="mt-1 text-xs leading-relaxed text-rally-muted">{{ $step['description'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    {{-- Free Trial / Partner Onboarding Modal --}}
    <div
        id="{{ $trialModalId }}"
        data-modal-backdrop
        class="rally-overlay fixed inset-0 z-50 hidden items-end justify-center bg-rally-ink-deep/75 p-4 backdrop-blur-xs sm:items-center"
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="{{ $idPrefix }}-trial-modal-title"
    >
        <div
            class="rally-overlay-panel w-full max-w-lg overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-float)]"
        >
            <div class="relative overflow-hidden bg-rally-ink px-6 py-5 text-rally-on-dark">
                <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-70" />
                <div class="relative flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex rounded-full bg-rally-accent px-2.5 py-0.5 font-mono text-[11px] font-bold text-white">
                            30 DAYS FREE · ₱700/MO AFTER
                        </span>
                        <h3 id="{{ $idPrefix }}-trial-modal-title" class="mt-2.5 text-xl font-bold tracking-tight text-rally-on-dark">
                            List Your Business on myreservation.store
                        </h3>
                        <p class="mt-1 text-xs text-rally-on-dark-muted">
                            Zero commission per booking. No lock-in. Works for courts, cafes, study hubs, pension houses, salons, clinics, and more.
                        </p>
                    </div>
                    <button
                        type="button"
                        data-trial-modal-close="{{ $trialModalId }}"
                        class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-white/15 bg-rally-ink-deep/70 text-rally-on-dark transition duration-200 hover:bg-white/15"
                        aria-label="Close free trial dialog"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M5 5l10 10M15 5L5 15"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-4 p-6 text-rally-charcoal">
                <div class="rounded-2xl border border-rally-accent/25 bg-rally-accent-soft/75 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-rally-accent">
                                Direct Onboarding &amp; Billing Contact
                            </div>
                            <div class="mt-1 text-base font-bold text-rally-ink">Jude Alexes M. Ramas</div>
                            <div class="mt-0.5 font-mono text-sm font-bold text-rally-charcoal tabular-nums">
                                09224689057
                            </div>
                            <div class="mt-1 text-[11px] text-rally-muted">
                                Same number for SMS / Call · GCash · GoTyme · MariBank
                            </div>
                        </div>
                        <button
                            type="button"
                            data-copy-text="09224689057"
                            class="min-h-11 cursor-pointer rounded-xl border border-rally-accent/30 bg-rally-surface px-3.5 text-xs font-bold text-rally-accent transition duration-200 hover:bg-rally-accent hover:text-white"
                        >
                            Copy Number
                        </button>
                    </div>
                </div>

                <div class="rounded-2xl border border-rally-border bg-rally-subtle p-4">
                    <div class="text-xs font-bold text-rally-ink">How to start your free month</div>
                    <ol class="mt-2.5 list-decimal space-y-1.5 pl-4 text-xs leading-relaxed text-rally-charcoal">
                        <li>Send your <strong>Business Name</strong>, <strong>Category</strong> (e.g., Pickleball Court, Pension House, Study Hub), <strong>Location</strong>, and <strong>number of courts/rooms/tables</strong> to <strong>09224689057</strong>.</li>
                        <li>We set up your live booking page and Owner Portal with <strong>30 days free access</strong>.</li>
                        <li>Only pay <strong>₱700/month</strong> after your trial via GCash, GoTyme, or MariBank — keep 100% of every reservation.</li>
                    </ol>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <a
                        href="tel:09224689057"
                        class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-rally-accent px-5 text-sm font-bold text-white transition duration-200 hover:bg-rally-accent-hover"
                    >
                        <span>Call / Text 09224689057</span>
                    </a>
                    <x-rally.button :href="route('login')" variant="ghost">
                        Already Listed? Sign In
                    </x-rally.button>
                </div>
            </div>
        </div>
    </div>
</section>
