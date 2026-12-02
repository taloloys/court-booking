<x-layouts.app :title="$venue['name'].' — Live Slot Matrix | RALLY'">
    {{-- Compact Onda-Style Venue Header Strip --}}
    <section class="relative overflow-hidden bg-rally-forest text-rally-on-dark">
        <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-70" />
        <div class="relative mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8">
            <a href="{{ route('venues.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-rally-on-dark-muted transition hover:text-rally-lime">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>All Partner Venues</span>
            </a>

            <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-rally-on-dark sm:text-4xl">
                            {{ $venue['name'] }}
                        </h1>
                        <x-rally.status-pill variant="lime">
                            Pickleball · {{ $venue['environment_label'] }} · {{ $venue['surface'] }}
                        </x-rally.status-pill>
                    </div>
                    <p class="mt-2 text-sm text-rally-on-dark-muted">
                        {{ $venue['address'] }} · Open {{ $venue['hours'] }} · Max {{ $venue['max_daily_hours'] }} hrs/day per player · Zero payment checkout
                    </p>
                </div>

                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-white/15 bg-rally-forest-deep/75 px-3.5 py-1.5 font-mono text-[11px] font-semibold text-rally-on-dark">
                    <span class="h-2 w-2 rounded-full bg-rally-lime"></span>
                    Frontend Preview · Live 8s poll wired in Phase C
                </span>
            </div>
        </div>
    </section>

    {{-- Main Slot Matrix Workspace --}}
    <section
        class="mx-auto max-w-7xl px-4 py-7 pb-32 sm:px-6 lg:px-8 lg:pb-12"
        data-page="venue-booking"
        data-venue-slug="{{ $venue['slug'] }}"
        data-venue-name="{{ $venue['name'] }}"
        data-max-hours="{{ $venue['max_daily_hours'] }}"
        data-pass-base-url="{{ url('/bookings') }}"
    >
        {{-- Onda-Inspired Date Stepper, Court Filter & 4-State Legend --}}
        <div class="rounded-2xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)] sm:p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Select booking date">
                    @foreach ($dates as $idx => $d)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
                            data-booking-date="{{ $d['label'] }}"
                            data-date-index="{{ $idx }}"
                            class="booking-date-btn flex min-h-14 min-w-[76px] shrink-0 flex-col items-center justify-center rounded-xl border px-3 py-1.5 transition duration-200 cursor-pointer {{ $idx === 0 ? 'border-rally-forest bg-rally-lime text-rally-forest font-bold' : 'border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-court' }}"
                        >
                            <span class="text-[11px] leading-tight">{{ $d['day'] }}</span>
                            <span class="font-mono text-sm font-bold leading-tight tabular-nums">{{ $d['num'] }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Court Filter Pills --}}
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter courts">
                    <button type="button" data-court-filter="all" class="court-filter-btn min-h-11 rounded-full bg-rally-forest px-3.5 text-xs font-bold text-rally-lime transition cursor-pointer">
                        All Courts ({{ count($venue['courts']) }})
                    </button>
                    @foreach ($venue['courts'] as $court)
                        <button type="button" data-court-filter="{{ $court['id'] }}" class="court-filter-btn min-h-11 rounded-full border border-rally-border bg-rally-subtle px-3.5 text-xs font-semibold text-rally-charcoal transition hover:border-rally-court cursor-pointer">
                            {{ $court['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <x-rally.section-divider class="my-4" />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-rally-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-slot-available-border bg-slot-available-bg"></span>
                        Available
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border-2 border-rally-forest bg-rally-lime"></span>
                        Your Pick
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-slot-waitlist-border bg-slot-waitlist-bg"></span>
                        Booked · Join Queue
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-dashed border-rally-muted/50 bg-slot-blocked-bg"></span>
                        Walk-In Blocked
                    </span>
                </div>
                <span id="booking-active-date-label" class="font-mono text-xs font-bold text-rally-forest tabular-nums">
                    {{ $dates[0]['label'] }}
                </span>
            </div>
        </div>

        {{-- 2-Column Workspace: Court Column Matrix + Sticky Instant Booking Rail --}}
        <div class="mt-6 grid grid-cols-1 gap-7 lg:grid-cols-12">
            {{-- Left: Courts & Hourly Slots --}}
            <div class="space-y-6 lg:col-span-8">
                @foreach ($venue['courts'] as $court)
                    <div data-court-card="{{ $court['id'] }}" class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)] sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
                            <div>
                                <h2 class="text-lg font-bold tracking-tight text-rally-forest">{{ $court['name'] }}</h2>
                                <p class="text-xs text-rally-muted">{{ $court['surface'] }}</p>
                            </div>
                            <span class="rounded-full bg-rally-court-soft px-3 py-1 font-mono text-xs font-bold text-rally-court tabular-nums">
                                {{ collect($court['slots'])->where('status', 'available')->count() }} of {{ count($court['slots']) }} open
                            </span>
                        </div>

                        <x-rally.section-divider class="mb-4" />

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3">
                            @foreach ($court['slots'] as $slot)
                                @if ($slot['status'] === 'available')
                                    @php
                                        $defaultMeta = $slot['waitlist_count'] > 0
                                            ? $slot['waitlist_count'].' in queue · Open now'
                                            : 'Tap for instant book';
                                    @endphp
                                    <button
                                        type="button"
                                        data-slot-tile
                                        data-slot-id="{{ $slot['id'] }}"
                                        data-slot-state="available"
                                        data-court-name="{{ $court['name'] }}"
                                        data-slot-time="{{ $slot['time'] }} – {{ $slot['end'] }}"
                                        data-default-meta="{{ $defaultMeta }}"
                                        class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-slot-available-border bg-slot-available-bg p-3.5 text-left transition duration-200 ease-[var(--ease-onda)] hover:border-rally-forest hover:bg-rally-court-soft active:scale-[0.98] cursor-pointer"
                                    >
                                        <div class="flex w-full items-center justify-between">
                                            <span class="font-mono text-sm font-bold text-rally-forest tabular-nums">{{ $slot['time'] }}</span>
                                            <span data-slot-dot class="h-2.5 w-2.5 rounded-full bg-rally-court"></span>
                                        </div>
                                        <div class="mt-2">
                                            <div data-slot-label class="text-xs font-bold text-rally-court">Available</div>
                                            <div data-slot-meta class="text-[11px] text-rally-muted">{{ $defaultMeta }}</div>
                                        </div>
                                    </button>
                                @elseif ($slot['status'] === 'booked')
                                    <button
                                        type="button"
                                        data-waitlist-trigger
                                        data-court-name="{{ $court['name'] }}"
                                        data-slot-time="{{ $slot['time'] }} – {{ $slot['end'] }}"
                                        data-queue-count="{{ $slot['waitlist_count'] }}"
                                        class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg p-3.5 text-left transition duration-200 ease-[var(--ease-onda)] hover:border-slot-waitlist-fg active:scale-[0.98] cursor-pointer"
                                    >
                                        <div class="flex w-full items-center justify-between">
                                            <span class="font-mono text-sm font-bold text-rally-charcoal tabular-nums">{{ $slot['time'] }}</span>
                                            <span class="rounded-full bg-slot-waitlist-fg/12 px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">
                                                #{{ $slot['waitlist_count'] }} queue
                                            </span>
                                        </div>
                                        <div class="mt-2">
                                            <div class="text-xs font-bold text-slot-waitlist-fg">Booked · Join Queue</div>
                                            <div class="text-[11px] text-slot-waitlist-fg/85">{{ $slot['meta'] ?? 'Tap to get next rank' }}</div>
                                        </div>
                                    </button>
                                @else
                                    <div class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg p-3.5 text-left opacity-90" aria-disabled="true">
                                        <div class="flex w-full items-center justify-between">
                                            <span class="font-mono text-sm font-bold text-slot-blocked-fg tabular-nums">{{ $slot['time'] }}</span>
                                            <span class="h-2.5 w-2.5 rounded-full bg-slot-blocked-fg/60"></span>
                                        </div>
                                        <div class="mt-2">
                                            <div class="text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</div>
                                            <div class="text-[11px] text-rally-muted">Unavailable on-site</div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- Venue Rules Card --}}
                <div class="rounded-3xl border border-rally-border bg-rally-surface p-6">
                    <h3 class="text-sm font-bold text-rally-forest">Venue Rules &amp; Fair-Play Policy</h3>
                    <ul class="mt-3 space-y-2 text-xs leading-relaxed text-rally-muted">
                        <li>• Maximum {{ $venue['max_daily_hours'] }} active/waitlisted hours per mobile number per day at this venue.</li>
                        <li>• Arrive 10 minutes before your slot and present your Digital QR Pass at the front desk.</li>
                        <li>• Unclaimed bookings 15 minutes past start time may be marked No-Show and promoted to the waitlist queue.</li>
                    </ul>
                </div>
            </div>

            {{-- Right: Sticky Instant Booking Rail --}}
            <aside class="lg:col-span-4">
                <div class="sticky top-24 rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between pb-4">
                        <h2 class="text-lg font-bold tracking-tight text-rally-forest">Instant Booking</h2>
                        <span id="booking-cap-pill" class="rounded-full bg-rally-subtle px-3 py-1 font-mono text-xs font-bold text-rally-forest ring-1 ring-rally-border tabular-nums">
                            0 / {{ $venue['max_daily_hours'] }} hrs
                        </span>
                    </div>

                    <x-rally.section-divider class="mb-4" />

                    <div id="booking-cap-warning" class="mb-4 hidden rounded-xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-2.5 text-xs font-semibold text-slot-waitlist-fg">
                        Daily limit reached: max {{ $venue['max_daily_hours'] }} hours per player per venue per day.
                    </div>

                    {{-- Grouped Selected Slots Summary (Onda Multi-Slot Rollup) --}}
                    <div id="booking-selected-list" class="space-y-2">
                        <div class="rounded-2xl border border-dashed border-rally-border bg-rally-subtle px-4 py-5 text-center text-xs text-rally-muted">
                            Select 1 or {{ $venue['max_daily_hours'] }} <strong class="font-semibold text-rally-court">Available</strong> slots to confirm immediately.
                        </div>
                    </div>

                    <form id="venue-instant-book-form" class="mt-5 space-y-3.5">
                        <div>
                            <label for="guest-name" class="block text-xs font-semibold text-rally-charcoal">Player Name</label>
                            <input
                                id="guest-name"
                                name="user_name"
                                type="text"
                                required
                                placeholder="e.g. Camille Mendoza"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="guest-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                            <input
                                id="guest-phone"
                                name="phone"
                                type="tel"
                                required
                                placeholder="0917 555 0194"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                        </div>

                        <x-rally.button id="venue-confirm-cta" type="submit" variant="primary" :arrow="true" class="w-full justify-between" disabled>
                            Confirm Court Booking
                        </x-rally.button>

                        <p class="text-center text-xs text-rally-muted">
                            No login or payment required · Instant QR pass issued.
                        </p>
                    </form>
                </div>
            </aside>
        </div>

        {{-- Onda-Inspired Mobile Floating Grouped Summary Bar --}}
        <div id="mobile-sticky-bar" class="fixed inset-x-0 bottom-0 z-30 hidden border-t border-rally-border bg-rally-forest-deep px-4 py-3 text-rally-on-dark shadow-[var(--shadow-rally-float)] lg:hidden">
            <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
                <div class="min-w-0">
                    <div id="mobile-bar-count" class="text-xs font-bold text-rally-lime">1 slot selected</div>
                    <div id="mobile-bar-meta" class="truncate font-mono text-[11px] text-rally-on-dark-muted">Court 1 · 04:00 PM</div>
                </div>
                <a href="#venue-instant-book-form" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-xl bg-rally-lime px-4 text-xs font-bold text-rally-forest">
                    <span>Complete Booking</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>

        {{-- Onda-Inspired Rounded-Top Waitlist Bottom Sheet --}}
        <div id="venue-waitlist-modal" data-modal-backdrop class="fixed inset-0 z-50 hidden items-end justify-center bg-rally-forest-deep/70 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" aria-hidden="true">
            <div class="rally-sheet-enter w-full max-w-md rounded-t-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-float)] sm:rounded-3xl" role="dialog" aria-modal="true" aria-labelledby="waitlist-modal-heading">
                <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border sm:hidden" aria-hidden="true"></div>
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <x-rally.status-pill variant="waitlisted">Per-Slot Waitlist Queue</x-rally.status-pill>
                        <h3 id="waitlist-modal-heading" class="mt-2 text-xl font-bold tracking-tight text-rally-forest">Join Waitlist Queue</h3>
                        <p id="waitlist-modal-slot" class="mt-1 font-mono text-xs font-medium text-rally-muted"></p>
                    </div>
                    <button type="button" data-close-waitlist class="flex h-11 w-11 items-center justify-center rounded-xl border border-rally-border text-rally-charcoal transition hover:bg-rally-subtle cursor-pointer" aria-label="Close waitlist modal">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M5 5l10 10M15 5L5 15"/>
                        </svg>
                    </button>
                </div>

                <div class="mt-4 rounded-2xl border border-slot-waitlist-border/40 bg-slot-waitlist-bg/60 p-4">
                    <p id="waitlist-modal-rank" class="text-sm font-bold text-slot-waitlist-fg"></p>
                    <p class="mt-1 text-xs leading-relaxed text-rally-muted">
                        If the primary player cancels or is marked No-Show, the Court Owner promotes the next waitlisted player in 1 tap.
                    </p>
                </div>

                <form id="venue-waitlist-form" class="mt-4 space-y-3.5">
                    <div>
                        <label for="wl-guest-name" class="block text-xs font-semibold text-rally-charcoal">Player Name</label>
                        <input id="wl-guest-name" type="text" required placeholder="e.g. Marco Reyes" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="wl-guest-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                        <input id="wl-guest-phone" type="tel" required placeholder="0918 230 4411" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div class="flex gap-3 pt-1">
                        <x-rally.button type="button" variant="ghost" data-close-waitlist class="flex-1">Cancel</x-rally.button>
                        <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1">Join Waitlist</x-rally.button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layouts.app>
