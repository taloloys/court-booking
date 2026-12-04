@php
    $whatElseItems = [
        [
            'title' => 'Pickleball & Sports Courts',
            'detail' => 'Hourly court reservations, waitlist queues, and Open Play sessions.',
            'filter' => 'sports_court',
            'status' => 'Live Now',
        ],
        [
            'title' => 'Salons & Spas',
            'detail' => 'Reserve specific styling chairs, treatment rooms, and time slots.',
            'filter' => 'salon_spa',
            'status' => 'Live Now',
        ],
        [
            'title' => 'Clinics & Wellness',
            'detail' => 'Book consultation rooms and avoid crowded waiting areas.',
            'filter' => 'clinic',
            'status' => 'Live Now',
        ],
        [
            'title' => 'Studios & Creative Spaces',
            'detail' => 'Hourly photo, audio, and rehearsal rooms with direct QR booking.',
            'filter' => 'studio',
            'status' => 'Live Now',
        ],
        [
            'title' => 'Coffee Shops & Study Hubs',
            'detail' => 'Pick specific study desks, co-working tables, or quiet zones.',
            'filter' => null,
            'status' => 'Open for Partners',
        ],
        [
            'title' => 'Pension Houses & Function Halls',
            'detail' => 'Single, Good for 2, Family rooms, and event halls by date & time.',
            'filter' => 'events',
            'status' => 'Open for Partners',
        ],
    ];
@endphp

<div>
    {{-- =====================================================================
         HERO & LIVE AVAILABILITY FINDER
    ====================================================================== --}}
    <section id="book-a-slot" class="relative overflow-hidden bg-rally-ink text-rally-on-dark">
        <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-80" />

        <div class="relative mx-auto max-w-7xl px-4 pt-10 pb-10 sm:px-6 sm:pt-14 sm:pb-12 lg:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="rally-hero-beat-1 text-4xl font-bold tracking-[-0.03em] text-rally-on-dark leading-[1.02] sm:text-5xl lg:text-[3.5rem]">
                        Find a vacant slot. <span class="text-rally-accent-light">Reserve in seconds.</span>
                    </h1>
                    <p class="rally-hero-beat-2 mt-4 max-w-[58ch] text-sm leading-relaxed text-rally-on-dark-muted sm:text-base">
                        Check live availability by date and time across local pickleball courts, salons, clinics, studios, and spaces. No signup needed — just reserve and keep your instant QR Booking Pass.
                    </p>
                </div>

                <div class="rally-hero-beat-2 flex flex-wrap items-center gap-2.5">
                    <a
                        href="#partner-businesses"
                        class="group inline-flex min-h-12 items-center gap-2.5 rounded-xl bg-rally-accent px-5 text-sm font-bold text-white shadow-xs transition duration-200 ease-[var(--ease-onda)] hover:bg-rally-accent-hover active:scale-[0.985]"
                    >
                        <span>Browse Venues</span>
                        <span class="rounded-md bg-white/18 px-1.5 py-0.5 font-mono text-[11px] font-bold tabular-nums">{{ $totalActiveBusinesses }}</span>
                    </a>
                    <x-rally.button href="#booking-pass" variant="dark" :arrow="true">
                        My Booking Pass
                    </x-rally.button>
                </div>
            </div>

            {{-- Grounded Live Search & Filter Control Bar --}}
            <div class="rally-hero-beat-3 mt-8 rounded-2xl border border-white/12 bg-rally-ink-deep/80 p-4 backdrop-blur-xs sm:p-5">
                <div class="flex flex-col gap-4">
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-12">
                        <div class="relative lg:col-span-6">
                            <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-rally-on-dark-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="9" cy="9" r="6"/>
                                <path d="M17 17l-3.5-3.5"/>
                            </svg>
                            <input
                                id="business-search-input"
                                type="search"
                                wire:model.live.debounce.250ms="search"
                                placeholder="Search pickleball court, salon, clinic, studio, or city…"
                                aria-label="Search businesses and services"
                                class="min-h-12 w-full rounded-xl border border-white/15 bg-rally-ink/90 pl-10 pr-4 text-sm text-rally-on-dark placeholder:text-rally-on-dark-muted transition duration-200 focus:border-rally-accent-light focus:outline-none"
                            >
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 lg:col-span-6 lg:justify-end">
                            <label for="directory-time-filter" class="sr-only">Filter by time availability</label>
                            <select
                                id="directory-time-filter"
                                wire:model.live="timeFilter"
                                aria-label="Filter by time window"
                                class="min-h-12 flex-1 rounded-xl border border-white/15 bg-rally-ink/90 px-3.5 text-xs font-semibold text-rally-on-dark transition duration-200 focus:border-rally-accent-light focus:outline-none sm:flex-none"
                            >
                                <option value="all">Any Time of Day</option>
                                <option value="morning">Morning (6 AM – 12 PM)</option>
                                <option value="afternoon">Afternoon (12 PM – 5 PM)</option>
                                <option value="evening">Evening (5 PM – 10 PM)</option>
                                <option value="09:00:00">9:00 AM Slot</option>
                                <option value="14:00:00">2:00 PM Slot</option>
                                <option value="17:00:00">5:00 PM Slot</option>
                                <option value="19:00:00">7:00 PM Slot</option>
                            </select>

                            <label class="inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border border-white/15 bg-rally-ink/90 px-3.5 text-xs font-semibold text-rally-on-dark transition duration-200 hover:border-white/28">
                                <input
                                    type="checkbox"
                                    wire:model.live="onlyAvailable"
                                    class="h-4 w-4 rounded accent-rally-accent"
                                >
                                <span>Available only</span>
                            </label>
                        </div>
                    </div>

                    {{-- Industry Category Pills --}}
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter businesses by industry category">
                        <button
                            type="button"
                            wire:click="setCategory('all')"
                            class="min-h-11 cursor-pointer rounded-full px-4 text-xs transition duration-200 ease-[var(--ease-onda)] {{ $category === 'all' ? 'bg-rally-accent font-bold text-white shadow-xs hover:bg-rally-accent-hover' : 'border border-white/14 bg-white/6 font-semibold text-rally-on-dark hover:bg-white/12' }}"
                        >
                            All Categories
                        </button>
                        @foreach ($categories as $cat)
                            <button
                                type="button"
                                wire:key="cat-pill-{{ $cat->value }}"
                                wire:click="setCategory('{{ $cat->value }}')"
                                class="min-h-11 cursor-pointer rounded-full px-4 text-xs transition duration-200 ease-[var(--ease-onda)] {{ $category === $cat->value ? 'bg-rally-accent font-bold text-white shadow-xs hover:bg-rally-accent-hover' : 'border border-white/14 bg-white/6 font-semibold text-rally-on-dark hover:bg-white/12' }}"
                            >
                                {{ $cat->label() }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Horizontal Date Filter Chips --}}
                    <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pt-1" role="tablist" aria-label="Check open slots by date">
                        @foreach ($dateChips as $chip)
                            <button
                                type="button"
                                role="tab"
                                wire:key="dir-date-{{ $chip['value'] }}"
                                wire:click="selectDate('{{ $chip['value'] }}')"
                                aria-selected="{{ $date === $chip['value'] ? 'true' : 'false' }}"
                                class="flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-xl border px-3.5 py-2 text-xs transition duration-200 ease-[var(--ease-onda)] {{ $date === $chip['value'] ? 'border-rally-accent bg-rally-accent font-bold text-white shadow-xs' : 'border-white/12 bg-rally-ink/70 font-semibold text-rally-on-dark hover:border-white/28 hover:bg-rally-ink' }}"
                            >
                                <span>{{ $chip['top'] }}</span>
                                <span class="font-mono text-[11px] tabular-nums {{ $date === $chip['value'] ? 'text-white/85' : 'text-rally-on-dark-muted' }}">{{ $chip['bottom'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        {{-- =================================================================
             PARTNER BUSINESSES LIVE DIRECTORY
        ================================================================== --}}
        <section id="partner-businesses" class="scroll-mt-24">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Partner Businesses</h2>
                    <p class="mt-1.5 text-sm text-rally-muted">
                        Live availability for <strong class="font-semibold text-rally-ink">{{ $selectedDateLabel }}</strong> — pick a venue to reserve slots or join a waitlist.
                    </p>
                </div>
                <span class="font-mono text-xs font-semibold text-rally-muted tabular-nums">
                    {{ $businesses->count() }} {{ $businesses->count() === 1 ? 'venue' : 'venues' }} shown
                </span>
            </div>

            <div
                wire:loading.class="opacity-65"
                wire:target="search,category,date,timeFilter,onlyAvailable,setCategory,selectDate,resetFilters"
                class="transition-opacity duration-200"
            >
                @if ($businesses->isNotEmpty())
                    <div class="mt-7 grid grid-cols-1 gap-6 md:grid-cols-2">
                        @foreach ($businesses as $business)
                            @php
                                $units = $business->activeUnits;
                                $openSlots = $openCounts[$business->id] ?? 0;
                                $startingRate = $business->startingRate();
                                $isPaused = $business->isSubscriptionSuspended();
                            @endphp
                            <article
                                wire:key="business-card-{{ $business->id }}"
                                class="rally-card-interactive group flex flex-col justify-between overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] hover:border-rally-accent/45"
                            >
                                <div>
                                    <div class="relative overflow-hidden border-b border-rally-border bg-rally-ink px-6 py-5 text-rally-on-dark">
                                        <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-75" />
                                        <div class="relative flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-xs font-semibold text-rally-accent-light">
                                                    {{ $business->category->label() }} · {{ $units->count() }} {{ $units->count() === 1 ? $business->unit_label : $business->unitLabelPlural() }}
                                                </div>
                                                <h3 class="mt-1.5 text-xl font-bold tracking-tight text-rally-on-dark sm:text-2xl">
                                                    {{ $business->name }}
                                                </h3>
                                            </div>
                                            @if ($isPaused)
                                                <x-rally.status-pill variant="suspended" class="shrink-0">Paused</x-rally.status-pill>
                                            @else
                                                <x-rally.status-pill :variant="$openSlots > 0 ? 'confirmed' : 'waitlisted'" class="shrink-0 font-mono tabular-nums">
                                                    {{ $openSlots }} open
                                                </x-rally.status-pill>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="p-6">
                                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-rally-muted">
                                            <span class="inline-flex items-center gap-1.5 text-rally-charcoal">
                                                <svg class="h-4 w-4 shrink-0 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M10 17s6-4.35 6-9a6 6 0 1 0-12 0c0 4.65 6 9 6 9Z"/>
                                                    <circle cx="10" cy="8" r="2"/>
                                                </svg>
                                                <span>{{ $business->address }}</span>
                                            </span>
                                            <span class="font-mono tabular-nums">{{ $business->formattedOperatingHours() }}</span>
                                            <span class="font-mono font-bold text-rally-ink tabular-nums">
                                                {{ $startingRate > 0 ? 'From ₱'.number_format($startingRate, 0).'/slot' : 'Free reservation' }}
                                            </span>
                                        </div>

                                        @if ($business->description)
                                            <p class="mt-3.5 text-sm leading-relaxed text-rally-muted">
                                                {{ $business->description }}
                                            </p>
                                        @endif

                                        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-rally-muted">
                                            <span class="rounded-lg bg-rally-subtle px-2.5 py-1 font-semibold text-rally-charcoal ring-1 ring-rally-border">
                                                {{ $business->auto_confirm_bookings ? 'Instant Confirmation' : "QR Hold ({$business->payment_hold_minutes}m)" }}
                                            </span>
                                            @foreach ($business->acceptedPaymentMethods() as $method)
                                                <span class="rounded-lg bg-rally-subtle px-2.5 py-1 font-medium text-rally-muted ring-1 ring-rally-border">
                                                    {{ $method->shortLabel() }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div class="px-6 pb-6">
                                    <x-rally.section-divider class="mb-4" />
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="text-xs font-medium text-rally-muted">
                                            Cap: <strong class="font-bold text-rally-ink tabular-nums">{{ $business->max_daily_hours_per_customer }} slots/day</strong> · QR pass included
                                        </div>
                                        <x-rally.button
                                            variant="primary"
                                            :href="route('businesses.show', ['business' => $business->slug, 'date' => $date])"
                                            :arrow="true"
                                        >
                                            View Live Slots
                                        </x-rally.button>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="mt-8 rounded-3xl border border-dashed border-rally-border bg-rally-surface p-10 text-center">
                        <p class="text-base font-bold text-rally-ink">No matching businesses found</p>
                        <p class="mt-1 text-sm text-rally-muted">Try clearing your search, switching categories, or picking another time window.</p>
                        <div class="mt-5">
                            <x-rally.button type="button" variant="outline" wire:click="resetFilters">
                                Reset Filters
                            </x-rally.button>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- =================================================================
             EMBEDDED BOOKING PASS LOOKUP SECTION (#booking-pass)
        ================================================================== --}}
        <section id="booking-pass" data-reveal class="mt-16 scroll-mt-24 sm:mt-20">
            <livewire:public.booking-pass-lookup />
        </section>

        {{-- =================================================================
             MULTI-INDUSTRY COVERAGE — ARCHITECTURAL INDEX (NO CARD GRID SLOP)
        ================================================================== --}}
        <section data-reveal class="mt-16 sm:mt-20">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <h2 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">What else we have</h2>
                    <p class="mt-1.5 text-sm text-rally-muted">
                        Built for pickleball courts first, and flexible enough for any local venue that books by time or space.
                    </p>
                </div>
                <a
                    href="#for-business-owners"
                    class="inline-flex min-h-11 shrink-0 items-center gap-1.5 text-xs font-bold text-rally-accent transition-colors duration-200 hover:text-rally-accent-hover hover:underline"
                >
                    <span>List your business with us</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="mt-6 overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
                <div class="grid grid-cols-1 divide-y divide-rally-border md:grid-cols-2 md:divide-y-0">
                    @foreach ($whatElseItems as $index => $item)
                        @php
                            $borderClasses = [];
                            if ($index >= 2) {
                                $borderClasses[] = 'md:border-t md:border-rally-border';
                            }
                            if ($index % 2 === 1) {
                                $borderClasses[] = 'md:border-l md:border-rally-border';
                            }
                        @endphp
                        <div class="flex flex-col justify-between gap-3 p-6 transition-colors duration-200 hover:bg-rally-subtle/70 {{ implode(' ', $borderClasses) }}">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <h3 class="text-base font-bold text-rally-ink">{{ $item['title'] }}</h3>
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $item['status'] === 'Live Now' ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-rally-accent-soft text-rally-accent' }}">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                                <p class="mt-1.5 text-xs leading-relaxed text-rally-muted sm:text-sm">{{ $item['detail'] }}</p>
                            </div>

                            <div>
                                @if ($item['filter'])
                                    <button
                                        type="button"
                                        wire:click="setCategory('{{ $item['filter'] }}')"
                                        onclick="document.getElementById('partner-businesses')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                                        class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 text-xs font-bold text-rally-accent transition-colors duration-200 hover:text-rally-accent-hover hover:underline"
                                    >
                                        <span>Filter {{ $item['title'] }}</span>
                                        <span aria-hidden="true">→</span>
                                    </button>
                                @else
                                    <a
                                        href="#for-business-owners"
                                        class="inline-flex min-h-11 items-center gap-1.5 text-xs font-bold text-rally-charcoal transition-colors duration-200 hover:text-rally-accent hover:underline"
                                    >
                                        <span>Partner as a business</span>
                                        <span aria-hidden="true">→</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- =================================================================
             FOR BUSINESS OWNERS (SINGLE UNIFIED B2B SECTION + CALCULATOR)
        ================================================================== --}}
        <div class="mt-16 sm:mt-20">
            <x-rally.for-business-section id-prefix="home-calc" />
        </div>
    </div>
</div>
