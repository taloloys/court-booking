@php
    $whatElseItems = $showcaseCategories->map(function ($cat) use ($activeCountsByCategoryId): array {
        $isLive = ($activeCountsByCategoryId[$cat->id] ?? 0) > 0;

        return [
            'title' => $cat->name,
            'summary' => $cat->summary ?: "Bookable {$cat->defaultUnitLabel()} slots · Instant QR pass",
            'filter' => $cat->slug,
            'is_live' => $isLive,
            'status' => $isLive ? 'Live' : 'Partner',
        ];
    })->all();

    $faqs = [
        [
            'category' => 'Any Business',
            'question' => 'What types of businesses can track reservations here?',
            'answer' => 'Any business that schedules by time slot, room, chair, desk, bay, table, hall, or court — including salons, clinics, dental practices, spas, creative studios, study hubs, pension houses, boarding houses & stays, equipment rentals, event halls, and sports venues. You customize your own resource names, rates, durations, and hours.',
        ],
        [
            'category' => 'Your Customers',
            'question' => 'Do customers need to download an app or create an account?',
            'answer' => 'No. Guests pick an open slot, enter their name and mobile number, and immediately receive a scannable Digital QR Booking Pass link. They can upload payment proof, track their waitlist position, reschedule, or cancel right from their browser.',
        ],
        [
            'category' => 'Payments & Fees',
            'question' => 'Do you take a cut from my GCash, Maya, or bank transfer bookings?',
            'answer' => 'Never — 0% booking commission at any volume. Online customers pay directly to your own GCash, Maya, GoTyme, MariBank, or Bank account and upload their receipt screenshot. Walk-in cash guests are logged via 1-Tap Walk-In Block. myreservation.space never holds or splits your customer funds.',
        ],
        [
            'category' => 'Walk-Ins & Queues',
            'question' => 'How do you handle physical walk-ins alongside online bookings?',
            'answer' => 'Staff tap "1-Tap Walk-In Block" inside the Owner Companion portal. Database-level locks block that time slot online right away so a walk-in guest and an online customer can never double-book the same resource.',
        ],
        [
            'category' => 'Trial & Pricing',
            'question' => 'How does the 30-day free trial and ₱700/month plan work?',
            'answer' => 'Every new partner business starts with 30 days free and no lock-in contract. Afterward, keep everything running for a flat ₱700/month regardless of how many bookings, rooms, chairs, studios, or units you manage. If you ever pause, all historical records stay safely preserved.',
        ],
    ];

    $hasActiveFilters = trim($search) !== ''
        || $category !== 'all'
        || $roomTypeFilter !== 'all'
        || $sportFilter !== 'all'
        || $timeFilter !== 'all'
        || $durationHours > 0
        || $selectedDate !== $minDate;
@endphp

<div
    x-data
    x-on:directory-search-submitted.window="document.getElementById('partner-businesses')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })"
>
    {{-- =====================================================================
         BAND 1: EDITORIAL HERO & UNIFIED LIVE BOOKING BAR
    ====================================================================== --}}
    <section id="book-a-slot" data-hero-spotlight class="myres-hero-band relative z-30 bg-myres-ink-deep text-white">
        <div wire:ignore class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-myres.court-backdrop variant="hero" data-parallax="0.16" class="h-full w-full opacity-75" />
            <div data-hero-spotlight-layer class="hero-spotlight absolute inset-0"></div>
            <div data-parallax="-0.22" class="absolute -top-24 right-1/4 h-72 w-72 rounded-full bg-myres-accent/22 blur-3xl"></div>
            <div data-parallax="0.20" class="absolute -bottom-24 left-1/5 h-64 w-64 rounded-full bg-myres-accent-light/14 blur-3xl"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 pt-9 pb-10 sm:px-6 sm:pt-12 sm:pb-12 lg:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-3xl">
                    <h1 class="myres-hero-beat-1 font-display text-[1.95rem] font-semibold tracking-[-0.025em] text-white uppercase leading-[0.94] sm:text-5xl lg:text-[3.75rem]">
                        Find a vacant slot.
                        <span class="block text-white/70">Reserve in <em class="font-semibold italic text-myres-accent-light">seconds.</em></span>
                    </h1>
                    <p class="myres-hero-beat-2 mt-4 max-w-xl text-sm leading-relaxed text-myres-on-dark-muted sm:text-base">
                        Real-time availability across local salons, clinics, studios, rooms, study hubs, event spaces, and sports venues. <strong class="font-semibold text-white">No signup needed.</strong>
                    </p>
                </div>

                <div class="myres-hero-beat-2 hidden shrink-0 items-center gap-2.5 lg:flex">
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.06] px-3.5 py-2 text-xs font-semibold text-white/90">
                        <span class="h-2 w-2 rounded-full bg-myres-accent-light"></span>
                        @if ($totalActiveBusinesses > 0)
                            <span class="font-mono tabular-nums">{{ $totalMatchedBusinesses }} {{ $totalMatchedBusinesses === 1 ? 'venue' : 'venues' }} live</span>
                        @else
                            <span class="font-mono">Now onboarding partners</span>
                        @endif
                    </div>
                    <a
                        href="#booking-pass"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-white/15 bg-white/[0.04] px-4 text-xs font-bold text-myres-accent-light transition duration-200 hover:border-myres-accent-light/50 hover:bg-white/10"
                    >
                        <span>Already booked? Find Pass</span>
                        <span aria-hidden="true">↓</span>
                    </a>
                </div>
            </div>

            {{-- Clean Two-Row Booking Search Card --}}
            <form
                wire:submit="submitSearch"
                class="myres-hero-beat-3 onda-dark-card mt-7 rounded-[20px] p-4 sm:p-5"
            >
                {{-- Row 1: Natural Search Input + Dedicated Search Button --}}
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-myres-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/>
                            <path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            id="business-search-input"
                            type="text"
                            wire:model.live.debounce.350ms="search"
                            autocomplete="off"
                            placeholder="Try 'court 2-5pm on Dec. 15, 2026' or 'salon 2pm on 12-15-2026'…"
                            aria-label="Search what, when, and what time to reserve"
                            class="h-12 w-full rounded-[12px] border-[1.5px] border-white/25 bg-myres-ink-deep/90 pl-10 {{ trim($search) !== '' ? 'pr-11' : 'pr-4' }} text-sm font-medium text-white caret-myres-accent-light placeholder:font-normal placeholder:text-myres-on-dark-muted/80 [color-scheme:dark] transition duration-200 hover:border-white/40 focus:border-myres-accent-light focus:outline-none"
                        >

                        @if (trim($search) !== '')
                            <button
                                type="button"
                                wire:click="clearSearch"
                                aria-label="Clear search"
                                class="absolute top-1/2 right-1 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-myres-on-dark-muted transition hover:bg-white/10 hover:text-white"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M6 6l8 8M14 6l-8 8"/>
                                </svg>
                            </button>
                        @endif
                    </div>

                    <x-myres.button
                        type="submit"
                        variant="primary"
                        :arrow="true"
                        class="h-12 w-full shrink-0 justify-between sm:w-auto sm:min-w-[138px]"
                    >
                        <span wire:loading.remove wire:target="submitSearch">Search</span>
                        <span wire:loading wire:target="submitSearch">Searching…</span>
                    </x-myres.button>
                </div>

                {{-- Row 2: Guided Pickers — When? What Time / How Long? What to Reserve? --}}
                <div class="mt-4 grid grid-cols-2 gap-3 border-t border-white/15 pt-4 lg:grid-cols-12">
                    <div class="min-w-0 lg:col-span-3">
                        <label for="directory-date-filter" class="mb-1.5 block font-mono text-[11px] font-bold tracking-[0.08em] text-myres-on-dark uppercase">
                            When
                        </label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-myres-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="14" height="13" rx="2"/>
                                <path d="M7 2v4M13 2v4M3 9h14"/>
                            </svg>
                            <input
                                id="directory-date-filter"
                                wire:key="directory-date-{{ $effectiveDate }}"
                                type="date"
                                value="{{ $effectiveDate }}"
                                wire:change="selectDate($event.target.value)"
                                min="{{ $minDate }}"
                                max="{{ $maxDate }}"
                                onclick="try { this.showPicker?.(); } catch {}"
                                aria-label="Choose booking date"
                                title="Choose booking date"
                                class="h-11 w-full min-w-0 cursor-pointer rounded-[12px] border-[1.5px] border-white/25 bg-myres-ink-deep/90 pl-9 pr-2.5 font-mono text-[13px] font-semibold text-white tabular-nums [color-scheme:dark] [&::-webkit-calendar-picker-indicator]:hidden transition duration-200 hover:border-white/40 focus:border-myres-accent-light focus:outline-none"
                            >
                        </div>
                    </div>

                    <div class="min-w-0 lg:col-span-3">
                        <label for="directory-time-filter" class="mb-1.5 block font-mono text-[11px] font-bold tracking-[0.08em] text-myres-on-dark uppercase">
                            Time
                        </label>
                        <select
                            id="directory-time-filter"
                            wire:model.live="timeFilter"
                            aria-label="Filter by time availability"
                            class="h-11 w-full min-w-0 cursor-pointer rounded-[12px] border-[1.5px] border-white/25 bg-myres-ink-deep/90 pl-3 pr-7 text-[13px] font-semibold text-white transition duration-200 hover:border-white/40 focus:border-myres-accent-light focus:outline-none"
                        >
                            @foreach ($timeOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0 lg:col-span-2">
                        <label for="directory-duration-filter" class="mb-1.5 block font-mono text-[11px] font-bold tracking-[0.08em] text-myres-on-dark uppercase">
                            How Long
                        </label>
                        <select
                            id="directory-duration-filter"
                            wire:model.live="durationHours"
                            aria-label="Filter by number of hours"
                            class="h-11 w-full min-w-0 cursor-pointer rounded-[12px] border-[1.5px] border-white/25 bg-myres-ink-deep/90 pl-3 pr-7 text-[13px] font-semibold text-white transition duration-200 hover:border-white/40 focus:border-myres-accent-light focus:outline-none"
                        >
                            <option value="0">Any</option>
                            <option value="1">1 hr</option>
                            <option value="2">2 hrs</option>
                            <option value="3">3 hrs</option>
                            <option value="4">4 hrs</option>
                        </select>
                    </div>

                    <div class="min-w-0 lg:col-span-4">
                        <label for="directory-category-filter" class="mb-1.5 block font-mono text-[11px] font-bold tracking-[0.08em] text-myres-on-dark uppercase">
                            What to Reserve
                        </label>
                        <select
                            id="directory-category-filter"
                            wire:model.live="category"
                            aria-label="Filter by industry category"
                            class="h-11 w-full min-w-0 cursor-pointer rounded-[12px] border-[1.5px] border-white/25 bg-myres-ink-deep/90 pl-3 pr-7 text-[13px] font-semibold text-white transition duration-200 hover:border-white/40 focus:border-myres-accent-light focus:outline-none"
                        >
                            <option value="all">All Categories (Court, Room, Chair, Salon…)</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($category === 'sports_court' && count($availableSportTypes) > 0)
                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-white/10 pt-3" role="group" aria-label="Specify sport">
                        <span class="font-mono text-[11px] font-bold tracking-[0.08em] text-myres-accent-light uppercase">Specify Sport:</span>
                        <button
                            type="button"
                            wire:click="setSportFilter('all')"
                            aria-pressed="{{ $sportFilter === 'all' ? 'true' : 'false' }}"
                            class="inline-flex min-h-9 cursor-pointer items-center rounded-full px-3 text-xs font-bold transition {{ $sportFilter === 'all' ? 'bg-myres-accent text-white shadow-xs' : 'border border-white/20 bg-white/8 text-myres-on-dark hover:border-myres-accent-light hover:text-white' }}"
                        >
                            All Sports
                        </button>
                        @foreach ($availableSportTypes as $sType)
                            <button
                                type="button"
                                wire:key="hero-sport-{{ $sType->value }}"
                                wire:click="setSportFilter('{{ $sType->value }}')"
                                aria-pressed="{{ $sportFilter === $sType->value ? 'true' : 'false' }}"
                                class="inline-flex min-h-9 cursor-pointer items-center rounded-full px-3 text-xs font-bold transition {{ $sportFilter === $sType->value ? 'bg-myres-accent text-white shadow-xs' : 'border border-white/20 bg-white/8 text-myres-on-dark hover:border-myres-accent-light hover:text-white' }}"
                            >
                                {{ $sType->shortLabel() }}
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($parsedSearch['detected_date_label'] || $parsedSearch['detected_time_label'] || $parsedSearch['detected_duration_hours'] || $hasActiveFilters)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($parsedSearch['detected_date_label'] || $parsedSearch['detected_time_label'] || $parsedSearch['detected_duration_hours'])
                                <span class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-myres-accent-light/30 bg-myres-accent/15 px-3 font-mono text-[11px] font-semibold text-myres-accent-light">
                                    <span aria-hidden="true">✓</span>
                                    <span>
                                        {{ $selectedDateLabel }}@if ($effectiveTimeLabel) · {{ $effectiveTimeLabel }}@endif
                                    </span>
                                </span>
                            @endif
                        </div>

                        @if ($hasActiveFilters)
                            <button
                                type="button"
                                wire:click="resetFilters"
                                class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center rounded-full border border-white/15 px-3.5 text-xs font-bold text-myres-accent-light transition duration-200 hover:border-myres-accent-light/50 hover:text-white"
                            >
                                Clear filters
                            </button>
                        @endif
                    </div>
                @endif

                @if ($totalActiveBusinesses === 0)
                    <div class="mt-3 flex flex-col gap-3 border-t border-white/10 pt-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-2.5 text-xs leading-relaxed text-myres-on-dark-muted sm:items-center">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-myres-accent-light sm:mt-0" aria-hidden="true"></span>
                            <span>
                                <strong class="font-semibold text-white">New venues are onboarding soon.</strong>
                                Own a salon, clinic, studio, room, or court? Launch your live booking page with a 30-day free trial.
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                            <x-myres.button
                                type="button"
                                variant="primary"
                                :arrow="true"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="w-full justify-between sm:w-auto"
                            >
                                Apply for 30-Day Free Trial
                            </x-myres.button>
                            <x-myres.button
                                href="#for-business-owners"
                                variant="dark"
                                class="w-full sm:w-auto"
                            >
                                How It Works
                            </x-myres.button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </section>

    {{-- =====================================================================
         BAND 2: CRISP WHITE LIVE PARTNER BUSINESSES DIRECTORY
    ====================================================================== --}}
    <section id="partner-businesses" class="scroll-mt-24 bg-myres-surface py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-3" data-reveal data-reveal-variant="curtain">
                <div>
                    <h2 class="font-display text-2xl font-semibold tracking-[-0.025em] text-myres-ink uppercase sm:text-4xl">
                        Partner Businesses
                    </h2>
                    <p class="mt-1.5 text-sm text-myres-muted">
                        @if ($totalActiveBusinesses > 0)
                            Live open slots for <strong class="font-bold text-myres-ink">{{ $selectedDateLabel }}</strong>@if ($effectiveTimeLabel) · <strong class="font-bold text-myres-ink">{{ $effectiveTimeLabel }}</strong>@endif — pick a venue to reserve immediately.
                        @else
                            First local partner venues are onboarding now — live booking slots will appear here as soon as they go live.
                        @endif
                    </p>
                </div>
                <span class="rounded-full border border-myres-border bg-myres-subtle px-3.5 py-1.5 font-mono text-xs font-bold text-myres-ink tabular-nums">
                    @if ($totalActiveBusinesses > 0)
                        {{ $totalMatchedBusinesses }} {{ $totalMatchedBusinesses === 1 ? 'venue' : 'venues' }}
                    @else
                        Onboarding
                    @endif
                </span>
            </div>

            @if ($totalActiveBusinesses > 0)
                <x-myres.section-divider class="mt-5" />
            @endif

            <div
                wire:loading.class="opacity-65"
                wire:target="search,category,roomTypeFilter,sportFilter,date,timeFilter,durationHours,submitSearch,setCategory,setRoomTypeFilter,setSportFilter,setTimeFilter,setDurationHours,selectDate,clearSearch,resetFilters,showMore,showLess"
                class="transition-opacity duration-200"
            >
                @if ($totalActiveBusinesses > 0 && count($availableSportTypes) > 0 && ($category === 'all' || $category === 'sports_court'))
                    <div class="mt-5 flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar" role="group" aria-label="Filter by sport">
                        <span class="mr-1 shrink-0 font-mono text-[11px] font-bold tracking-[0.06em] text-myres-muted uppercase">Sport</span>
                        <button
                            type="button"
                            wire:click="setSportFilter('all')"
                            aria-pressed="{{ $sportFilter === 'all' ? 'true' : 'false' }}"
                            class="inline-flex min-h-10 shrink-0 cursor-pointer items-center rounded-full px-3.5 text-xs font-bold transition {{ $sportFilter === 'all' ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                        >
                            All Sports
                        </button>
                        @foreach ($availableSportTypes as $sType)
                            <button
                                type="button"
                                wire:key="dir-sport-type-{{ $sType->value }}"
                                wire:click="setSportFilter('{{ $sType->value }}')"
                                aria-pressed="{{ $sportFilter === $sType->value ? 'true' : 'false' }}"
                                class="inline-flex min-h-10 shrink-0 cursor-pointer items-center rounded-full px-3.5 text-xs font-bold transition {{ $sportFilter === $sType->value ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                            >
                                {{ $sType->shortLabel() }}
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($totalActiveBusinesses > 0 && count($availableRoomTypes) > 0)
                    <div class="mt-5 flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar" role="group" aria-label="Filter by room or space type">
                        <span class="mr-1 shrink-0 font-mono text-[11px] font-bold tracking-[0.06em] text-myres-muted uppercase">Space Type</span>
                        <button
                            type="button"
                            wire:click="setRoomTypeFilter('all')"
                            aria-pressed="{{ $roomTypeFilter === 'all' ? 'true' : 'false' }}"
                            class="inline-flex min-h-10 shrink-0 cursor-pointer items-center rounded-full px-3.5 text-xs font-bold transition {{ $roomTypeFilter === 'all' ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                        >
                            All Types
                        </button>
                        @foreach ($availableRoomTypes as $rType)
                            <button
                                type="button"
                                wire:key="dir-room-type-{{ $rType->value }}"
                                wire:click="setRoomTypeFilter('{{ $rType->value }}')"
                                aria-pressed="{{ $roomTypeFilter === $rType->value ? 'true' : 'false' }}"
                                class="inline-flex min-h-10 shrink-0 cursor-pointer items-center rounded-full px-3.5 text-xs font-bold transition {{ $roomTypeFilter === $rType->value ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                            >
                                {{ $rType->shortLabel() }}
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($totalActiveBusinesses > 0 && trim($search) !== '')
                    <div class="mt-5 flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-medium text-myres-muted">Showing results for</span>
                        <button
                            type="button"
                            wire:click="clearSearch"
                            class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-full border border-myres-accent/30 bg-myres-accent-soft px-3.5 font-bold text-myres-accent transition hover:bg-myres-accent hover:text-white"
                            title="Clear search query"
                        >
                            <span>“{{ trim($search) }}”</span>
                            <span aria-hidden="true">×</span>
                        </button>
                        @if ($parsedSearch['detected_date_label'])
                            <span class="inline-flex min-h-10 items-center rounded-full border border-myres-border bg-myres-subtle px-3.5 font-mono font-semibold text-myres-charcoal">
                                Date: {{ $parsedSearch['detected_date_label'] }}
                            </span>
                        @endif
                        @if ($parsedSearch['detected_time_label'])
                            <span class="inline-flex min-h-10 items-center rounded-full border border-myres-border bg-myres-subtle px-3.5 font-mono font-semibold text-myres-charcoal">
                                Time: {{ $parsedSearch['detected_time_label'] }}
                            </span>
                        @endif
                        @if ($parsedSearch['detected_duration_hours'] && ! $parsedSearch['detected_end_time'])
                            <span class="inline-flex min-h-10 items-center rounded-full border border-myres-border bg-myres-subtle px-3.5 font-mono font-semibold text-myres-charcoal">
                                Hours: {{ $parsedSearch['detected_duration_hours'] }} {{ $parsedSearch['detected_duration_hours'] === 1 ? 'hr' : 'hrs' }}
                            </span>
                        @endif
                        @if ($parsedSearch['detected_room_types'] !== [])
                            @foreach ($parsedSearch['detected_room_types'] as $detectedTypeValue)
                                @php $detectedTypeEnum = \App\Enums\RoomType::tryFrom($detectedTypeValue); @endphp
                                @if ($detectedTypeEnum)
                                    <span wire:key="dir-detected-rt-{{ $detectedTypeValue }}" class="inline-flex min-h-10 items-center rounded-full border border-myres-accent/25 bg-myres-accent-soft px-3.5 font-semibold text-myres-accent">
                                        Type: {{ $detectedTypeEnum->shortLabel() }}
                                    </span>
                                @endif
                            @endforeach
                        @endif
                        @if ($parsedSearch['detected_sport_types'] !== [])
                            @foreach ($parsedSearch['detected_sport_types'] as $detectedSportValue)
                                @php $detectedSportEnum = \App\Enums\SportType::tryFrom($detectedSportValue); @endphp
                                @if ($detectedSportEnum)
                                    <span wire:key="dir-detected-st-{{ $detectedSportValue }}" class="inline-flex min-h-10 items-center rounded-full border border-myres-accent/25 bg-myres-accent-soft px-3.5 font-semibold text-myres-accent">
                                        Sport: {{ $detectedSportEnum->shortLabel() }}
                                    </span>
                                @endif
                            @endforeach
                        @endif
                        @if ($parsedSearch['date_notice'])
                            <span class="text-xs font-medium text-slot-waitlist-fg">{{ $parsedSearch['date_notice'] }}</span>
                        @endif
                    </div>
                @endif

                @if ($businesses->isNotEmpty())
                    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 {{ $businesses->count() >= 5 ? 'xl:grid-cols-3' : '' }}">
                        @foreach ($businesses as $business)
                            @php
                                $units = $business->activeUnits;
                                $openSlots = $openCounts[$business->id] ?? 0;
                                $startingRate = $business->startingRate();
                                $isPaused = $business->isSubscriptionSuspended();
                                $paymentSummary = collect($business->acceptedPaymentMethods())
                                    ->map(fn ($method) => $method->shortLabel())
                                    ->implode(' · ');
                                $coverUrl = $business->cover_photo_path
                                    ? \Illuminate\Support\Facades\Storage::disk('public')->url($business->cover_photo_path)
                                    : null;
                                $slotStatusLabel = $openSlots > 0
                                    ? ($isExplicitRange
                                        ? "{$openSlots} ".($openSlots === 1 ? $business->unit_label : $business->unitLabelPlural()).' open'
                                        : "{$openSlots} open")
                                    : 'Waitlist';
                                $hasDirectSchedule = preg_match('/^\d{2}:\d{2}:\d{2}$/', $effectiveTimeFilter) === 1;
                            @endphp
                            <article
                                wire:key="business-card-{{ $business->id }}"
                                data-reveal
                                data-reveal-variant="scale"
                                style="--reveal-delay: {{ ($loop->index % 3) * 70 }}ms"
                                class="myres-card-interactive group flex flex-col justify-between overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)] hover:border-myres-accent/45"
                            >
                                <div>
                                    {{-- Photo-Ready Editorial Venue Header --}}
                                    <div
                                        data-has-cover="{{ $coverUrl ? 'true' : 'false' }}"
                                        class="myres-card-header-band relative overflow-hidden bg-myres-ink-deep px-6 {{ $coverUrl ? 'pt-24 pb-5' : 'py-5' }} text-white"
                                    >
                                        @if ($coverUrl)
                                            <img
                                                src="{{ $coverUrl }}"
                                                alt="{{ $business->name }}"
                                                loading="lazy"
                                                class="absolute inset-0 h-full w-full object-cover"
                                            >
                                            <div class="absolute inset-0 bg-gradient-to-t from-myres-ink-deep/95 via-myres-ink-deep/55 to-myres-ink-deep/20" aria-hidden="true"></div>
                                        @else
                                            <x-myres.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-70" />
                                        @endif

                                        <div class="relative flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="font-mono text-[11px] font-semibold tracking-wider text-myres-accent-light uppercase">
                                                    {{ $business->categoryWithSportsLabel() }} · {{ $units->count() }} {{ $units->count() === 1 ? $business->unit_label : $business->unitLabelPlural() }}
                                                </div>
                                                <h3 class="font-display mt-1.5 text-xl font-bold tracking-[-0.02em] text-white sm:text-[1.4rem]">
                                                    {{ $business->name }}
                                                </h3>
                                            </div>
                                            @php
                                                $isSetupPending = ! $isPaused && ! $business->hasOnlinePaymentConfigured() && $startingRate > 0;
                                            @endphp
                                            @if ($isPaused)
                                                <x-myres.status-pill variant="suspended" class="shrink-0">Paused</x-myres.status-pill>
                                            @elseif ($isSetupPending)
                                                <x-myres.status-pill variant="waitlisted" class="shrink-0">Setup In Progress</x-myres.status-pill>
                                            @else
                                                <x-myres.status-pill :variant="$openSlots > 0 ? 'confirmed' : 'waitlisted'" class="shrink-0 font-mono tabular-nums">
                                                    {{ $slotStatusLabel }}
                                                </x-myres.status-pill>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Scannable Core Details --}}
                                    <div class="px-6 pt-5 pb-4">
                                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-myres-muted">
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-myres-charcoal">
                                                <svg class="h-3.5 w-3.5 shrink-0 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M10 17s6-4.35 6-9a6 6 0 1 0-12 0c0 4.65 6 9 6 9Z"/>
                                                    <circle cx="10" cy="8" r="2"/>
                                                </svg>
                                                <span>{{ $business->address }}</span>
                                            </span>
                                            <span class="font-mono font-medium tabular-nums">{{ $business->formattedOperatingHours() }}</span>
                                        </div>

                                        @php
                                            $cardMatchReason = $matchReasons[$business->id] ?? null;
                                            $cardRoomTypes = $business->distinctRoomTypes();
                                            $visibleCardRoomTypes = array_slice($cardRoomTypes, 0, 3);
                                            $extraRoomTypeCount = max(0, count($cardRoomTypes) - 3);
                                        @endphp
                                        @if ($visibleCardRoomTypes !== [])
                                            <div class="mt-3 flex flex-wrap items-center gap-1.5" aria-label="Available space types">
                                                @foreach ($visibleCardRoomTypes as $cardRoomType)
                                                    <span wire:key="dir-card-rt-{{ $business->id }}-{{ $cardRoomType->value }}" class="inline-flex items-center rounded-full border border-myres-border bg-myres-subtle px-2.5 py-0.5 text-[11px] font-semibold text-myres-charcoal">
                                                        {{ $cardRoomType->shortLabel() }}
                                                    </span>
                                                @endforeach
                                                @if ($extraRoomTypeCount > 0)
                                                    <span class="inline-flex items-center rounded-full border border-myres-border bg-myres-subtle px-2.5 py-0.5 font-mono text-[10px] font-semibold text-myres-muted tabular-nums">
                                                        +{{ $extraRoomTypeCount }} more
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                        @if ($business->activePromos->isNotEmpty() || $cardMatchReason)
                                            <div class="mt-3.5 flex flex-wrap gap-1.5">
                                                @foreach ($business->activePromos->take(2) as $promo)
                                                    <span wire:key="dir-promo-{{ $promo->id }}" class="inline-flex items-center gap-1 rounded-full bg-myres-accent-soft px-3 py-1 text-[11px] font-bold text-myres-accent">
                                                        <span>{{ $promo->badge_text ?: $promo->title }}</span>
                                                    </span>
                                                @endforeach
                                                @if ($cardMatchReason)
                                                    <span class="inline-flex items-center rounded-full border border-myres-border bg-myres-subtle px-3 py-1 text-[11px] font-semibold text-myres-charcoal">
                                                        Matched · {{ $cardMatchReason }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif

                                        @php
                                            $cardChips = $shouldRequireOpen ? ($openSlotChips[$business->id] ?? []) : [];
                                            $visibleCardChips = array_slice($cardChips, 0, 4);
                                            $extraChipCount = max(0, count($cardChips) - count($visibleCardChips));
                                        @endphp
                                        @if ($visibleCardChips !== [])
                                            <div class="mt-4 border-t border-myres-border/60 pt-3.5">
                                                <div class="mb-2 flex items-center justify-between gap-2">
                                                    <span class="font-mono text-[10px] font-bold tracking-[0.06em] text-myres-open-text uppercase">
                                                        Open {{ $effectiveTimeLabel ?: 'Slots' }} · Tap to Book
                                                    </span>
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($visibleCardChips as $chip)
                                                        @php
                                                            $chipUrl = route('businesses.show', array_merge(
                                                                ['business' => $business->slug],
                                                                $bookingLinkParams,
                                                                [
                                                                    'time' => $chip['start_time'],
                                                                    'end' => $chip['end_time'],
                                                                    'unit' => $chip['unit_id'],
                                                                    'autoscroll' => 1,
                                                                ]
                                                            )).'#booking-slot-matrix';
                                                        @endphp
                                                        <a
                                                            wire:key="dir-chip-{{ $business->id }}-{{ $chip['unit_id'] }}-{{ $chip['start_time'] }}"
                                                            href="{{ $chipUrl }}"
                                                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-myres-accent/30 bg-myres-accent-soft px-3 py-2 text-xs font-bold text-myres-accent transition hover:border-myres-accent hover:bg-myres-accent hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-myres-accent"
                                                        >
                                                            <span>{{ $chip['unit_name'] }} · {{ $chip['time_label'] }} · {{ $chip['price_label'] }}</span>
                                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <path d="M5 10h10M11 6l4 4-4 4"/>
                                                            </svg>
                                                        </a>
                                                    @endforeach
                                                    @if ($extraChipCount > 0)
                                                        <a
                                                            href="{{ route('businesses.show', array_merge(['business' => $business->slug], $bookingLinkParams, ['autoscroll' => 1])).'#booking-slot-matrix' }}"
                                                            class="inline-flex min-h-11 items-center rounded-xl border border-myres-border bg-myres-subtle px-3 py-2 font-mono text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                                        >
                                                            +{{ $extraChipCount }} more
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Rate, Payment Summary & Onda Signature Arrow-Box Action --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-myres-border/75 bg-myres-subtle/45 px-6 py-4">
                                    <div class="min-w-0">
                                        @php
                                            $unitWordLower = strtolower($business->unit_label ?: 'slot');
                                            $isConsumableBusiness = $business->allActiveUnitsConsumable();
                                            $hasConsumableOption = $business->hasConsumableUnits();
                                        @endphp
                                        <div class="font-display text-base font-bold tracking-tight text-myres-ink tabular-nums">
                                            @if ($startingRate <= 0)
                                                Free reservation
                                            @elseif ($isConsumableBusiness)
                                                From ₱{{ number_format($startingRate, 0) }}/{{ $unitWordLower }} · Consumable
                                            @elseif ($hasConsumableOption)
                                                From ₱{{ number_format($startingRate, 0) }}/slot · Consumable options
                                            @else
                                                From ₱{{ number_format($startingRate, 0) }}/slot
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-xs text-myres-muted">
                                            @if ($isSetupPending)
                                                Payment setup in progress
                                            @else
                                                {{ $business->auto_confirm_bookings ? 'Auto-Accept' : "Manual Review ({$business->payment_hold_minutes}m hold)" }}@if ($paymentSummary) · {{ $paymentSummary }}@endif
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="openContactModal({{ $business->id }})"
                                            class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                            </svg>
                                            <span>Contact Owner</span>
                                        </button>
                                        <x-myres.button
                                            variant="{{ $hasDirectSchedule && ! $isSetupPending && $openSlots > 0 ? 'primary' : 'secondary' }}"
                                            :href="route('businesses.show', array_merge(['business' => $business->slug], $bookingLinkParams))"
                                            :arrow="true"
                                        >
                                            {{ $isSetupPending ? 'View Venue' : ($hasDirectSchedule && $openSlots > 0 ? 'Reserve Now' : 'View Slots') }}
                                        </x-myres.button>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($remainingBusinessesCount > 0 || $canShowLess)
                        <div class="mt-8 flex flex-col items-center justify-center gap-3">
                            <p class="font-mono text-xs font-semibold text-myres-muted tabular-nums">
                                Showing {{ $businesses->count() }} of {{ $totalMatchedBusinesses }} {{ $totalMatchedBusinesses === 1 ? 'venue' : 'venues' }}
                            </p>
                            <div class="flex flex-wrap items-center justify-center gap-2.5">
                                @if ($remainingBusinessesCount > 0)
                                    <x-myres.button
                                        type="button"
                                        variant="outline"
                                        wire:click="showMore"
                                        wire:loading.attr="disabled"
                                        wire:target="showMore"
                                        class="min-w-[190px]"
                                    >
                                        <span wire:loading.remove wire:target="showMore">Show More ({{ $remainingBusinessesCount }} more)</span>
                                        <span wire:loading wire:target="showMore">Loading…</span>
                                    </x-myres.button>
                                @endif
                                @if ($canShowLess)
                                    <button
                                        type="button"
                                        wire:click="showLess"
                                        class="inline-flex min-h-12 cursor-pointer items-center justify-center rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                    >
                                        Show Less
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                @elseif ($shouldRequireOpen && $soldOutBusinesses->isNotEmpty())
                    <div class="mt-6 rounded-[24px] border border-amber-200/80 bg-amber-50/50 p-6 sm:p-8">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 font-mono text-[11px] font-bold tracking-[0.06em] text-amber-900 uppercase">
                                    {{ $effectiveTimeLabel ? "{$effectiveTimeLabel} is full" : 'All slots full' }}
                                </span>
                                <h3 class="font-display mt-2 text-lg font-bold text-myres-ink sm:text-xl">
                                    All matching venues are booked for {{ $effectiveTimeLabel ?: 'that time' }} on {{ $selectedDateLabel }}
                                </h3>
                                <p class="mt-1 text-sm text-myres-muted">
                                    Pick a venue below to view other open times or join the waitlist if a slot opens up.
                                </p>
                            </div>
                            <x-myres.button type="button" variant="outline" wire:click="resetFilters" class="shrink-0">
                                Reset Filters
                            </x-myres.button>
                        </div>

                        <div class="mt-5 grid gap-4 md:grid-cols-2">
                            @foreach ($soldOutBusinesses as $soldOut)
                                <article wire:key="dir-soldout-main-{{ $soldOut->id }}" class="flex flex-col justify-between gap-4 rounded-[20px] border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <span class="font-mono text-[10px] font-bold tracking-[0.08em] text-myres-muted uppercase">
                                                    {{ $soldOut->categoryWithSportsLabel() }}
                                                </span>
                                                <h4 class="font-display mt-1 text-xl font-bold text-myres-ink">{{ $soldOut->name }}</h4>
                                            </div>
                                            <x-myres.status-pill variant="waitlist">Full at {{ $effectiveTimeLabel ?: 'Selected Time' }}</x-myres.status-pill>
                                        </div>
                                        <p class="mt-1.5 text-sm text-myres-muted">{{ $soldOut->address }}</p>
                                    </div>
                                    <x-myres.button
                                        variant="secondary"
                                        :href="route('businesses.show', ['business' => $soldOut->slug, 'date' => $effectiveDate, 'autoscroll' => 1]).'#booking-slot-matrix'"
                                        :arrow="true"
                                        class="w-full justify-between"
                                    >
                                        {{ $effectiveTimeLabel ? "{$effectiveTimeLabel} is full — View other open times / Join Waitlist" : 'View other open times / Join Waitlist' }}
                                    </x-myres.button>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @elseif ($totalActiveBusinesses === 0)
                    <div class="mt-6 rounded-[24px] border border-myres-border bg-myres-cream p-8 text-center sm:p-10">
                        <span class="inline-flex items-center gap-2 rounded-full border border-myres-accent/25 bg-myres-accent-soft px-3.5 py-1 font-mono text-[11px] font-bold tracking-[0.08em] text-myres-accent uppercase">
                            <span class="h-1.5 w-1.5 rounded-full bg-myres-accent" aria-hidden="true"></span>
                            <span>Now Onboarding Partners</span>
                        </span>
                        <h3 class="font-display mt-4 text-xl font-bold tracking-tight text-myres-ink sm:text-2xl">
                            No partner businesses listed yet
                        </h3>
                        <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-myres-muted">
                            We’re currently onboarding local salons, clinics, studios, rooms, study hubs, and sports courts. Run a bookable space? Launch your live schedule with a 30-day free trial and 0% booking commission.
                        </p>
                        <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                            <x-myres.button
                                type="button"
                                variant="primary"
                                :arrow="true"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="w-full justify-between sm:w-auto"
                            >
                                Apply for 30-Day Free Trial
                            </x-myres.button>
                            <x-myres.button
                                href="#for-business-owners"
                                variant="outline"
                                class="w-full sm:w-auto"
                            >
                                See How It Works
                            </x-myres.button>
                        </div>
                    </div>
                @else
                    <div class="mt-6 rounded-[24px] border border-dashed border-myres-border bg-myres-cream p-8 text-center">
                        <p class="font-display text-lg font-bold text-myres-ink">No matching businesses found</p>
                        <p class="mt-1 text-sm text-myres-muted">
                            @if (trim($search) !== '')
                                No venues matched <strong class="font-semibold text-myres-ink">“{{ trim($search) }}”</strong> for {{ $selectedDateLabel }}.
                            @else
                                Try clearing your search or picking another date or category.
                            @endif
                        </p>

                        @if ($didYouMeanSuggestions !== [])
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs">
                                <span class="font-semibold text-myres-muted">Did you mean:</span>
                                @foreach ($didYouMeanSuggestions as $suggestion)
                                    <button
                                        type="button"
                                        wire:click="applySuggestedSearch('{{ addslashes($suggestion) }}')"
                                        class="min-h-11 cursor-pointer rounded-full border border-myres-accent/35 bg-myres-accent-soft px-4 font-bold text-myres-accent transition hover:bg-myres-accent hover:text-white"
                                    >
                                        {{ $suggestion }}
                                    </button>
                                @endforeach
                            </div>
                        @elseif (trim($search) !== '')
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-1.5 text-xs">
                                <span class="font-semibold text-myres-muted">Try:</span>
                                @foreach ($quickSearches as $term)
                                    <button
                                        type="button"
                                        wire:click="applySuggestedSearch('{{ $term }}')"
                                        class="min-h-11 cursor-pointer rounded-full border border-myres-border bg-myres-surface px-3.5 font-semibold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                    >
                                        {{ $term }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-5">
                            <x-myres.button type="button" variant="outline" wire:click="resetFilters">
                                Reset Filters
                            </x-myres.button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Contact Owner & Direct Chat Modal --}}
    @if ($contactBusiness)
        <div
            class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
            wire:click.self="closeContactModal"
            x-on:keydown.escape.window="$wire.closeContactModal()"
        >
            <div
                class="myres-sheet-enter max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-[28px] border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-[28px] sm:p-6"
                role="dialog"
                aria-modal="true"
                aria-label="Contact {{ $contactBusiness->name }}"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="font-mono text-[10px] font-bold tracking-[0.08em] text-myres-accent uppercase">Contact Owner</span>
                        <h3 class="font-display mt-0.5 text-xl font-bold text-myres-ink">{{ $contactBusiness->name }}</h3>
                        <p class="mt-0.5 text-xs text-myres-muted">{{ $contactBusiness->address }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeContactModal"
                        class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-ink"
                        aria-label="Close"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                    </button>
                </div>

                <div class="mt-4 rounded-2xl border border-myres-border bg-myres-subtle/75 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">Owner / Front Desk Mobile</div>
                            <div class="mt-0.5 font-mono text-base font-bold text-myres-ink tabular-nums">{{ $contactBusiness->contact_phone ?: 'Not listed' }}</div>
                            <div class="mt-0.5 text-[11px] text-myres-muted">Open {{ $contactBusiness->formattedOperatingHours() }}</div>
                        </div>
                        @if ($contactBusiness->contact_phone)
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-copy-text="{{ $contactBusiness->contact_phone }}"
                                    class="min-h-10 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-bold text-myres-charcoal hover:border-myres-accent hover:text-myres-accent"
                                >
                                    Copy
                                </button>
                                <a
                                    href="tel:{{ $contactBusiness->contact_phone }}"
                                    class="inline-flex min-h-10 items-center rounded-xl bg-myres-ink px-3.5 text-xs font-bold text-white hover:opacity-90"
                                >
                                    Call / SMS
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-4">
                    <livewire:public.business-chat-widget
                        :business="$contactBusiness"
                        :inline="true"
                        :wire:key="'dir-contact-chat-'.$contactBusiness->id"
                    />
                </div>
            </div>
        </div>
    @endif

    {{-- =====================================================================
         BAND 3: WARM LINEN UTILITY BAND — ALREADY BOOKED? FIND MY BOOKING PASS
    ====================================================================== --}}
    <section
        id="booking-pass"
        class="scroll-mt-24 border-y border-myres-border bg-myres-cream py-12 sm:py-16"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" data-reveal data-reveal-variant="scale">
            <livewire:public.booking-pass-lookup wire:key="directory-booking-pass-lookup" />
        </div>
    </section>

    {{-- =====================================================================
         BAND 4 & 5: ONDA EDITORIAL B2B SHOWCASE, ₱700/MO PRICING & CALCULATOR
    ====================================================================== --}}
    <x-myres.for-business-section id-prefix="home-calc" />

    {{-- =====================================================================
         BAND 6: WARM LINEN SUPPORTED VERTICALS — WHAT ELSE WE HAVE
    ====================================================================== --}}
    <section class="border-y border-myres-border bg-myres-cream py-14 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4" data-reveal data-reveal-variant="curtain">
                <div class="max-w-2xl">
                    <h2 class="font-display text-2xl font-semibold tracking-[-0.025em] text-myres-ink uppercase sm:text-4xl">
                        What else we have
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-myres-muted sm:text-base">
                        Any business that tracks reservations by hour, chair, room, desk, studio, bay, hall, or court can run here.
                    </p>
                </div>
                <button
                    type="button"
                    data-trial-modal-open="home-calc-trial-modal"
                    class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-full border border-myres-ink/20 bg-myres-surface px-4 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                >
                    <span>Apply as a partner</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>

            <div class="mt-7 overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]" data-reveal data-reveal-variant="scale" style="--reveal-delay: 80ms">
                <div class="grid grid-cols-1 divide-y divide-myres-border sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-3">
                    @foreach ($whatElseItems as $index => $item)
                        @php
                            $cellBorders = [];
                            if ($index >= 2) {
                                $cellBorders[] = 'sm:border-t sm:border-myres-border';
                            }
                            if ($index >= 3) {
                                $cellBorders[] = 'lg:border-t lg:border-myres-border';
                            } elseif ($index === 2) {
                                $cellBorders[] = 'lg:border-t-0';
                            }
                            if ($index % 2 === 1) {
                                $cellBorders[] = 'sm:border-l sm:border-myres-border';
                            }
                            if ($index % 3 !== 0) {
                                $cellBorders[] = 'lg:border-l lg:border-myres-border';
                            } else {
                                $cellBorders[] = 'lg:border-l-0';
                            }
                        @endphp

                        @if ($item['is_live'])
                            <button
                                type="button"
                                wire:click="setCategory('{{ $item['filter'] }}')"
                                onclick="document.getElementById('partner-businesses')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                                class="group flex min-h-20 w-full cursor-pointer items-center justify-between gap-3 px-6 py-5 text-left transition-colors duration-150 hover:bg-myres-subtle/80 {{ implode(' ', $cellBorders) }}"
                            >
                                <div class="min-w-0">
                                    <div class="font-display text-base font-bold text-myres-ink group-hover:text-myres-accent">
                                        {{ $item['title'] }}
                                    </div>
                                    <div class="mt-1 text-xs text-myres-muted">{{ $item['summary'] }}</div>
                                </div>
                                <span class="shrink-0 rounded-full bg-slot-available-bg px-3 py-1 text-[11px] font-bold text-slot-available-fg">
                                    {{ $item['status'] }}
                                </span>
                            </button>
                        @else
                            <button
                                type="button"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="group flex min-h-20 w-full cursor-pointer items-center justify-between gap-3 px-6 py-5 text-left transition-colors duration-150 hover:bg-myres-subtle/80 {{ implode(' ', $cellBorders) }}"
                            >
                                <div class="min-w-0">
                                    <div class="font-display text-base font-bold text-myres-ink group-hover:text-myres-accent">
                                        {{ $item['title'] }}
                                    </div>
                                    <div class="mt-1 text-xs text-myres-muted">{{ $item['summary'] }}</div>
                                </div>
                                <span class="shrink-0 rounded-full bg-myres-accent-soft px-3 py-1 text-[11px] font-bold text-myres-accent">
                                    {{ $item['status'] }}
                                </span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 7: PURE WHITE FAQ ACCORDION ("COMMON QUESTIONS.")
    ====================================================================== --}}
    <section class="bg-myres-surface py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl" data-reveal data-reveal-variant="curtain">
                <h2 class="font-display text-3xl font-semibold tracking-[-0.025em] text-myres-ink uppercase leading-[0.95] sm:text-5xl">
                    Common questions.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-myres-muted sm:text-base">
                    How multi-industry reservation tracking, direct payments, walk-ins, and the flat ₱700/month plan work.
                </p>
            </div>

            <div data-stagger="70" data-stagger-variant="curtain" class="mt-10 divide-y divide-myres-border border-y border-myres-border">
                @foreach ($faqs as $idx => $faq)
                    <details class="onda-faq-item group" @if ($idx === 0) open @endif>
                        <summary class="flex cursor-pointer items-start justify-between gap-3 py-5 sm:items-center sm:gap-6 sm:py-6">
                            <div class="flex min-w-0 flex-1 flex-col gap-1.5 sm:flex-row sm:items-center sm:gap-6">
                                <span class="shrink-0 font-mono text-xs font-semibold tracking-[0.12em] text-myres-muted uppercase transition-colors duration-200 group-open:text-myres-accent sm:w-44">
                                    {{ $faq['category'] }}
                                </span>
                                <span class="onda-faq-q font-display flex-1 text-lg font-semibold tracking-[-0.015em] text-myres-ink sm:text-2xl">
                                    {{ $faq['question'] }}
                                </span>
                            </div>
                            <span class="onda-faq-plus inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-myres-border bg-myres-subtle text-myres-ink group-open:border-myres-accent group-open:bg-myres-accent group-open:text-white" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M8 3v10M3 8h10"/>
                                </svg>
                            </span>
                        </summary>
                        <div class="pb-6 sm:pl-50 sm:pr-16">
                            <p class="max-w-2xl text-sm leading-relaxed text-myres-muted sm:text-base">
                                {{ $faq['answer'] }}
                            </p>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 8: VELVET SLATE NAVY PARTNER CLOSING CTA BAND
    ====================================================================== --}}
    <section class="myres-cta-band relative overflow-hidden bg-myres-ink-deep py-16 text-white sm:py-24">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-myres.court-backdrop variant="hero" class="h-full w-full opacity-55" />
            <div class="absolute right-0 bottom-0 h-80 w-80 rounded-full bg-myres-accent-vivid/12 blur-3xl"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-6" data-reveal data-reveal-variant="left">
                    <h2 class="font-display text-3xl font-semibold tracking-[-0.025em] text-white uppercase leading-[0.94] sm:text-5xl">
                        Track every booking
                        <span class="block text-myres-accent-light italic">without the chaos.</span>
                    </h2>
                    <p class="mt-4 max-w-lg text-sm leading-relaxed text-myres-on-dark-muted sm:text-base">
                        Try myreservation.space free for 30 days with your actual rooms, chairs, studios, desks, halls, or courts. Pay ₱700/month flat only when you decide to continue.
                    </p>

                    <ol class="mt-8 space-y-4 text-sm">
                        <li class="flex items-start gap-3.5">
                            <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-myres-accent-light/40 bg-myres-accent-light/12 font-mono text-xs font-bold text-myres-accent-light">1</span>
                            <div>
                                <div class="font-bold text-white">Configure your bookable resources</div>
                                <div class="mt-0.5 text-xs text-myres-on-dark-muted">Set up your rooms, chairs, desks, studios, bays, halls, or courts with your own rates and hours.</div>
                            </div>
                        </li>
                        <li class="flex items-start gap-3.5">
                            <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-myres-accent-light/40 bg-myres-accent-light/12 font-mono text-xs font-bold text-myres-accent-light">2</span>
                            <div>
                                <div class="font-bold text-white">Go live on your 30-day free trial</div>
                                <div class="mt-0.5 text-xs text-myres-on-dark-muted">Receive your public booking page and dedicated Owner Companion portal.</div>
                            </div>
                        </li>
                        <li class="flex items-start gap-3.5">
                            <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-myres-accent-light/40 bg-myres-accent-light/12 font-mono text-xs font-bold text-myres-accent-light">3</span>
                            <div>
                                <div class="font-bold text-white">Collect 100% directly to your wallet</div>
                                <div class="mt-0.5 text-xs text-myres-on-dark-muted">Direct GCash, Maya, GoTyme, MariBank, or Bank payments with zero booking commissions.</div>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="lg:col-span-6" data-reveal data-reveal-variant="right" style="--reveal-delay: 90ms">
                    <div class="onda-dark-card rounded-[28px] p-6 sm:p-9">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold tracking-[0.12em] text-myres-accent-light uppercase">
                                Direct Partner Onboarding
                            </span>
                            <span class="rounded-full bg-white/10 px-3 py-1 font-mono text-[11px] font-bold text-white">
                                30 Days Free
                            </span>
                        </div>

                        <h3 class="font-display mt-3 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                            Apply online or talk directly with onboarding.
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-myres-on-dark-muted">
                            No automated sales maze. Submit your venue details directly to our Super Admin queue or reach out via SMS, call, GCash, GoTyme, or MariBank.
                        </p>

                        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                            <x-myres.button
                                type="button"
                                variant="primary"
                                :arrow="true"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="flex-1 justify-between"
                            >
                                Apply for 30-Day Free Trial
                            </x-myres.button>
                            <x-myres.button
                                :href="route('login')"
                                variant="dark"
                                :arrow="true"
                                class="justify-between"
                            >
                                Owner Sign In
                            </x-myres.button>
                        </div>

                        <x-myres.section-divider theme="dark" class="my-6" />

                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <div class="font-mono text-[11px] font-semibold tracking-wider text-myres-on-dark-muted uppercase">Direct Contact</div>
                                <div class="mt-1 flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5">
                                    <span class="text-base font-bold text-white">{{ config('billing.account_name') }}</span>
                                    <span class="font-mono text-sm font-bold text-myres-accent-light tabular-nums">{{ config('billing.account_number') }}</span>
                                </div>
                                <div class="mt-0.5 text-xs text-myres-on-dark-muted">SMS / Call · GCash · GoTyme · MariBank</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-copy-text="{{ config('billing.account_number') }}"
                                    class="min-h-11 cursor-pointer rounded-[12px] border border-white/18 bg-white/8 px-3.5 text-xs font-bold text-white transition duration-200 hover:border-myres-accent-light/60 hover:text-myres-accent-light"
                                >
                                    Copy Number
                                </button>
                                <a
                                    href="tel:{{ config('billing.account_number') }}"
                                    class="inline-flex min-h-11 items-center rounded-[12px] bg-white px-4 text-xs font-bold text-myres-ink-deep transition duration-200 hover:bg-myres-accent-soft"
                                >
                                    Call / Text
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
