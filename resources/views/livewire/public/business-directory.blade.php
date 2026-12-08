@php
    $whatElseItems = collect([
        [
            'title' => 'Salons & Spas',
            'summary' => 'Chairs · Spa suites',
            'filter' => 'salon_spa',
        ],
        [
            'title' => 'Clinics & Wellness',
            'summary' => 'Consult & dental rooms',
            'filter' => 'clinic',
        ],
        [
            'title' => 'Studios & Creative',
            'summary' => 'Photo · Audio · Rehearsal',
            'filter' => 'studio',
        ],
        [
            'title' => 'Cafes & Study Hubs',
            'summary' => 'Desks · Co-working pods',
            'filter' => null,
        ],
        [
            'title' => 'Rooms & Event Halls',
            'summary' => 'Pension rooms · Function halls',
            'filter' => null,
        ],
        [
            'title' => 'Sports Courts',
            'summary' => 'Courts · Waitlists · Open play',
            'filter' => 'sports_court',
        ],
    ])->map(function (array $item) use ($activeCountsByCategory): array {
        $isLive = $item['filter'] !== null && ($activeCountsByCategory[$item['filter']] ?? 0) > 0;

        return [
            ...$item,
            'is_live' => $isLive,
            'status' => $isLive ? 'Live' : 'Partner',
        ];
    })->all();

    $faqs = [
        [
            'category' => 'Any Business',
            'question' => 'What businesses can use this?',
            'answer' => 'Any venue that books by time slot, room, chair, studio, desk, hall, or court — with your own names, rates, and hours.',
        ],
        [
            'category' => 'Customers',
            'question' => 'Do guests need an app or account?',
            'answer' => 'No. Guests pick a slot, enter their name and mobile number, and instantly get a Digital QR Pass in their browser.',
        ],
        [
            'category' => 'Payments',
            'question' => 'Is there a cut on GCash or Maya bookings?',
            'answer' => 'Zero commission. Customers pay straight to your GCash QR, Maya QR, or front desk.',
        ],
        [
            'category' => 'Walk-Ins',
            'question' => 'How are walk-ins handled alongside online slots?',
            'answer' => 'Tap "1-Tap Walk-In Block" in the Owner portal — atomic locks immediately prevent double-bookings.',
        ],
        [
            'category' => 'Pricing',
            'question' => 'How does the 30-day free trial and ₱700/mo plan work?',
            'answer' => 'Start free for 30 days with no lock-in, then pay a flat ₱700/month for unlimited bookings and units.',
        ],
    ];

    $hasActiveFilters = trim($search) !== ''
        || $category !== 'all'
        || $timeFilter !== 'all'
        || $onlyAvailable
        || $selectedDate !== $minDate;
@endphp

<div>
    {{-- =====================================================================
         BAND 1: MATTE SLATE HERO & COMPACT LIVE BOOKING BAR
    ====================================================================== --}}
    <section id="book-a-slot" data-hero-spotlight class="relative z-30 bg-gradient-to-b from-[#141E2C] via-[#172232] to-[#1A2637] text-rally-on-dark">
        <div wire:ignore class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-rally.court-backdrop variant="hero" class="h-full w-full opacity-65" />
            <div data-hero-spotlight-layer class="hero-spotlight absolute inset-0"></div>
            <div class="absolute -top-24 right-1/4 h-72 w-72 rounded-full bg-rally-accent/10 blur-3xl"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 pt-6 pb-7 sm:px-6 sm:pt-8 sm:pb-9 lg:px-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="rally-hero-beat-1 font-display text-[1.95rem] font-semibold tracking-[-0.025em] text-rally-on-dark uppercase leading-[0.94] sm:text-5xl lg:text-[3.75rem]">
                        Find a vacant slot.
                        <span class="block text-white/65">Reserve in <em class="font-semibold italic text-rally-accent-light">seconds.</em></span>
                    </h1>
                    <p class="rally-hero-beat-2 mt-2.5 text-sm text-rally-on-dark-muted">
                        Live local availability. <strong class="font-semibold text-rally-on-dark">No signup needed.</strong>
                    </p>
                </div>

                <div class="rally-hero-beat-2 hidden shrink-0 items-center gap-2 lg:flex">
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/14 bg-white/[0.05] px-3 py-1.5 text-xs font-semibold text-rally-on-dark">
                        <span class="h-1.5 w-1.5 rounded-full bg-rally-accent-light"></span>
                        @if ($totalActiveBusinesses > 0)
                            <span class="font-mono tabular-nums">{{ $businesses->count() }} {{ $businesses->count() === 1 ? 'venue' : 'venues' }} live</span>
                        @else
                            <span class="font-mono">Now onboarding partners</span>
                        @endif
                    </div>
                    <a
                        href="#booking-pass"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-full border border-white/14 bg-white/[0.04] px-3.5 text-xs font-bold text-rally-accent-light transition duration-200 hover:border-rally-accent-light/45 hover:bg-white/8"
                    >
                        <span>Find Pass</span>
                        <span aria-hidden="true">↓</span>
                    </a>
                </div>
            </div>

            {{-- Elevated Dark Booking Bar --}}
            <div class="rally-hero-beat-3 onda-dark-card mt-5 rounded-[18px] p-2.5 sm:p-3.5">
                <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
                    {{-- Search Input + Instant Live Results Dropdown --}}
                    <div
                        x-data="{ open: false }"
                        x-on:click.outside="open = false"
                        x-on:keydown.escape.window="open = false"
                        class="relative flex-1"
                    >
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-rally-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/>
                            <path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            id="business-search-input"
                            type="text"
                            wire:model.live.debounce.200ms="search"
                            x-on:focus="open = true"
                            x-on:input="open = true"
                            x-on:keydown.enter.prevent="open = false; document.getElementById('partner-businesses')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })"
                            autocomplete="off"
                            placeholder="Search salon, clinic, studio, court, or '2pm tomorrow'…"
                            aria-label="Search businesses and services"
                            aria-autocomplete="list"
                            aria-controls="directory-search-dropdown"
                            x-bind:aria-expanded="open ? 'true' : 'false'"
                            class="h-12 w-full rounded-[12px] border border-white/14 bg-[#121B28]/90 pl-10 {{ trim($search) !== '' ? 'pr-10' : 'pr-4' }} text-sm text-rally-on-dark caret-rally-accent-light placeholder:font-normal placeholder:text-rally-on-dark-muted/55 [color-scheme:dark] transition duration-200 focus:border-rally-accent-light focus:outline-none"
                        >

                        @if (trim($search) !== '')
                            <button
                                type="button"
                                wire:click="clearSearch"
                                x-on:click="open = false"
                                aria-label="Clear search"
                                class="absolute top-1/2 right-1.5 inline-flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-rally-on-dark-muted transition hover:bg-white/10 hover:text-white"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M6 6l8 8M14 6l-8 8"/>
                                </svg>
                            </button>
                        @endif

                        {{-- Floating Instant Preview Dropdown --}}
                        <div
                            id="directory-search-dropdown"
                            x-show="open"
                            x-cloak
                            x-transition.opacity.duration.150ms
                            role="region"
                            aria-label="Instant search results"
                            class="absolute top-full right-0 left-0 z-40 mt-2 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface text-rally-charcoal shadow-[var(--shadow-rally-float)]"
                        >
                            @if ($totalActiveBusinesses === 0)
                                <div class="p-4">
                                    <p class="font-display text-sm font-bold text-rally-ink">
                                        New venues are onboarding soon.
                                    </p>
                                    <p class="mt-1 text-xs leading-relaxed text-rally-muted">
                                        Local salons, clinics, studios, rooms, and courts will appear here as soon as they go live.
                                    </p>
                                    <div class="mt-3">
                                        <button
                                            type="button"
                                            x-on:click="open = false"
                                            data-trial-modal-open="home-calc-trial-modal"
                                            class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-full border border-rally-accent/35 bg-rally-accent-soft px-3.5 text-xs font-bold text-rally-accent transition hover:bg-rally-accent hover:text-white"
                                        >
                                            <span>Apply to list your business</span>
                                            <span aria-hidden="true">→</span>
                                        </button>
                                    </div>
                                </div>
                            @elseif (trim($search) === '')
                                <div class="p-4">
                                    <div class="font-mono text-[11px] font-bold tracking-[0.1em] text-rally-muted uppercase">Quick searches</div>
                                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                                        @foreach ($quickSearches as $term)
                                            <button
                                                type="button"
                                                wire:click="applySuggestedSearch('{{ $term }}')"
                                                x-on:click="open = true"
                                                class="min-h-10 cursor-pointer rounded-full border border-rally-border bg-rally-subtle px-3.5 text-xs font-semibold text-rally-charcoal transition hover:border-rally-accent/45 hover:bg-rally-accent-soft hover:text-rally-accent"
                                            >
                                                {{ $term }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif ($businesses->isNotEmpty())
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rally-border bg-rally-subtle/80 px-4 py-2.5 text-[11px] font-semibold text-rally-muted">
                                    <span>
                                        {{ $businesses->count() }} {{ $businesses->count() === 1 ? 'match' : 'matches' }} for <strong class="text-rally-ink">“{{ trim($search) }}”</strong>
                                    </span>
                                    <span class="font-mono tabular-nums">
                                        {{ $selectedDateLabel }}@if ($parsedSearch['detected_time_label']) · {{ $parsedSearch['detected_time_label'] }}@endif
                                    </span>
                                </div>

                                <ul class="max-h-80 divide-y divide-rally-border overflow-y-auto">
                                    @foreach ($businesses->take(5) as $preview)
                                        @php
                                            $previewOpen = $openCounts[$preview->id] ?? 0;
                                            $previewRate = $preview->startingRate();
                                            $previewReason = $matchReasons[$preview->id] ?? null;
                                        @endphp
                                        <li wire:key="search-preview-{{ $preview->id }}">
                                            <a
                                                href="{{ route('businesses.show', ['business' => $preview->slug, 'date' => $effectiveDate]) }}"
                                                class="flex min-h-14 items-center justify-between gap-3 px-4 py-2.5 transition hover:bg-rally-subtle"
                                            >
                                                <div class="min-w-0">
                                                    <div class="font-display truncate text-sm font-bold text-rally-ink">{{ $preview->name }}</div>
                                                    <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-rally-muted">
                                                        <span>{{ $preview->category->label() }}</span>
                                                        <span aria-hidden="true">·</span>
                                                        <span class="truncate">{{ $preview->address }}</span>
                                                    </div>
                                                    @if ($previewReason)
                                                        <div class="mt-1 inline-flex rounded-md bg-rally-accent-soft px-2 py-0.5 text-[11px] font-semibold text-rally-accent">
                                                            Matched · {{ $previewReason }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="shrink-0 text-right">
                                                    <span class="inline-flex rounded-full px-2.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums {{ $previewOpen > 0 ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}">
                                                        {{ $previewOpen > 0 ? "{$previewOpen} open" : 'Waitlist' }}
                                                    </span>
                                                    <div class="mt-0.5 font-mono text-[11px] font-bold text-rally-ink tabular-nums">
                                                        {{ $previewRate > 0 ? '₱'.number_format($previewRate, 0) : 'Free' }}
                                                    </div>
                                                </div>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>

                                <button
                                    type="button"
                                    x-on:click="open = false; document.getElementById('partner-businesses')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })"
                                    class="flex min-h-11 w-full cursor-pointer items-center justify-between border-t border-rally-border bg-rally-subtle/80 px-4 text-xs font-bold text-rally-accent transition hover:bg-rally-accent-soft"
                                >
                                    <span>View all {{ $businesses->count() }} {{ $businesses->count() === 1 ? 'venue' : 'venues' }} below</span>
                                    <span aria-hidden="true">↓</span>
                                </button>
                            @else
                                <div class="p-4">
                                    <p class="text-xs font-semibold text-rally-ink">
                                        No exact match for “{{ trim($search) }}”
                                    </p>

                                    @if ($didYouMeanSuggestions !== [])
                                        <div class="mt-2.5">
                                            <div class="text-[11px] font-bold text-rally-muted">Did you mean:</div>
                                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                @foreach ($didYouMeanSuggestions as $suggestion)
                                                    <button
                                                        type="button"
                                                        wire:click="applySuggestedSearch('{{ addslashes($suggestion) }}')"
                                                        class="min-h-10 cursor-pointer rounded-full border border-rally-accent/35 bg-rally-accent-soft px-3.5 text-xs font-bold text-rally-accent transition hover:bg-rally-accent hover:text-white"
                                                    >
                                                        {{ $suggestion }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <div class="mt-3 border-t border-rally-border pt-2.5">
                                        <div class="text-[11px] font-semibold text-rally-muted">Popular searches</div>
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @foreach ($quickSearches as $term)
                                                <button
                                                    type="button"
                                                    wire:click="applySuggestedSearch('{{ $term }}')"
                                                    class="min-h-10 cursor-pointer rounded-full border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal transition hover:border-rally-accent/45 hover:text-rally-accent"
                                                >
                                                    {{ $term }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Inline Calendar, Time, Category & Available-Only Controls --}}
                    <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center lg:shrink-0 lg:flex-nowrap">
                        <div class="relative min-w-0">
                            <label for="directory-date-filter" class="sr-only">Choose booking date</label>
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-rally-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="14" height="13" rx="2"/>
                                <path d="M7 2v4M13 2v4M3 9h14"/>
                            </svg>
                            <input
                                id="directory-date-filter"
                                type="date"
                                value="{{ $selectedDate }}"
                                wire:change="selectDate($event.target.value)"
                                min="{{ $minDate }}"
                                max="{{ $maxDate }}"
                                onclick="try { this.showPicker?.(); } catch {}"
                                aria-label="Choose booking date"
                                title="Choose booking date"
                                class="h-12 w-full min-w-0 cursor-pointer rounded-[12px] border border-white/14 bg-[#121B28]/90 pl-9 pr-2.5 font-mono text-xs font-semibold text-rally-on-dark tabular-nums [color-scheme:dark] [&::-webkit-calendar-picker-indicator]:hidden transition duration-200 hover:border-white/28 focus:border-rally-accent-light focus:outline-none sm:w-auto sm:pr-3"
                            >
                        </div>

                        <label for="directory-time-filter" class="sr-only">Filter by time availability</label>
                        <select
                            id="directory-time-filter"
                            wire:model.live="timeFilter"
                            aria-label="Filter by time window"
                            class="min-h-12 w-full min-w-0 cursor-pointer rounded-[12px] border border-white/14 bg-[#121B28]/90 py-[15px] pl-3 pr-7 text-xs leading-4 font-semibold text-rally-on-dark transition duration-200 hover:border-white/28 focus:border-rally-accent-light focus:outline-none sm:w-auto sm:pl-3.5 sm:pr-8"
                        >
                            <option value="all">Any Time</option>
                            <option value="morning">Morning (6 AM – 12 PM)</option>
                            <option value="afternoon">Afternoon (12 PM – 5 PM)</option>
                            <option value="evening">Evening (5 PM – 10 PM)</option>
                            <option value="09:00:00">9:00 AM Slot</option>
                            <option value="14:00:00">2:00 PM Slot</option>
                            <option value="17:00:00">5:00 PM Slot</option>
                            <option value="19:00:00">7:00 PM Slot</option>
                        </select>

                        <label for="directory-category-filter" class="sr-only">Filter by industry category</label>
                        <select
                            id="directory-category-filter"
                            wire:model.live="category"
                            aria-label="Filter by industry category"
                            class="min-h-12 w-full min-w-0 cursor-pointer rounded-[12px] border border-white/14 bg-[#121B28]/90 py-[15px] pl-3 pr-7 text-xs leading-4 font-semibold text-rally-on-dark transition duration-200 hover:border-white/28 focus:border-rally-accent-light focus:outline-none sm:w-auto sm:pl-3.5 sm:pr-8"
                        >
                            <option value="all">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </select>

                        <label class="inline-flex h-12 min-w-0 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-[12px] border border-white/14 bg-[#121B28]/90 px-2.5 text-xs font-semibold text-rally-on-dark transition duration-200 hover:border-white/28 sm:px-3.5">
                            <input
                                type="checkbox"
                                wire:model.live="onlyAvailable"
                                class="h-4 w-4 rounded accent-rally-accent-vivid"
                            >
                            <span>Available only</span>
                        </label>

                        @if ($hasActiveFilters)
                            <button
                                type="button"
                                wire:click="resetFilters"
                                class="col-span-2 inline-flex h-12 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-white/15 px-3.5 text-xs font-bold text-rally-accent-light transition duration-200 hover:border-rally-accent-light/50 hover:text-white sm:col-span-1"
                            >
                                Clear
                            </button>
                        @endif
                    </div>
                </div>

                @if ($totalActiveBusinesses === 0)
                    <div class="mt-3 flex flex-col gap-3 border-t border-white/10 pt-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-2.5 text-xs leading-relaxed text-rally-on-dark-muted sm:items-center">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-rally-accent-light sm:mt-0" aria-hidden="true"></span>
                            <span>
                                <strong class="font-semibold text-rally-on-dark">New venues are onboarding soon.</strong>
                                Run a venue? Try 30 days free.
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                            <x-rally.button
                                type="button"
                                variant="primary"
                                :arrow="true"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="w-full justify-between sm:w-auto"
                            >
                                Apply for 30-Day Free Trial
                            </x-rally.button>
                            <x-rally.button
                                href="#for-business-owners"
                                variant="dark"
                                class="w-full sm:w-auto"
                            >
                                How It Works
                            </x-rally.button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 2: SOFT PAPER LIVE PARTNER BUSINESSES DIRECTORY
    ====================================================================== --}}
    <section id="partner-businesses" class="scroll-mt-24 bg-rally-surface py-9 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-display text-2xl font-semibold tracking-[-0.025em] text-rally-ink uppercase sm:text-3xl">
                        Partner Businesses
                    </h2>
                    <p class="mt-1 text-xs text-rally-muted sm:text-sm">
                        @if ($totalActiveBusinesses > 0)
                            Open slots for <strong class="font-bold text-rally-ink">{{ $selectedDateLabel }}</strong>
                        @else
                            Local partner venues onboarding soon.
                        @endif
                    </p>
                </div>
                <span class="rounded-full border border-rally-border bg-rally-subtle px-3.5 py-1.5 font-mono text-xs font-bold text-rally-ink tabular-nums">
                    @if ($totalActiveBusinesses > 0)
                        {{ $businesses->count() }} {{ $businesses->count() === 1 ? 'venue' : 'venues' }}
                    @else
                        Onboarding
                    @endif
                </span>
            </div>

            {{-- Clean Pill Category Bar --}}
            @if ($totalActiveBusinesses > 0)
                <div class="mt-6">
                    <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-1" role="group" aria-label="Quick category filter">
                        <button
                            type="button"
                            wire:click="setCategory('all')"
                            class="min-h-11 shrink-0 cursor-pointer rounded-full px-4 text-xs transition duration-200 ease-[var(--ease-onda-snap)] {{ $category === 'all' ? 'bg-rally-ink font-bold text-white shadow-xs dark:bg-rally-accent' : 'border border-rally-border bg-rally-surface font-semibold text-rally-charcoal hover:border-rally-accent hover:text-rally-accent' }}"
                        >
                            All
                        </button>
                        @foreach ($categories as $cat)
                            <button
                                type="button"
                                wire:key="cat-pill-{{ $cat->value }}"
                                wire:click="setCategory('{{ $cat->value }}')"
                                class="min-h-11 shrink-0 cursor-pointer rounded-full px-4 text-xs transition duration-200 ease-[var(--ease-onda-snap)] {{ $category === $cat->value ? 'bg-rally-ink font-bold text-white shadow-xs dark:bg-rally-accent' : 'border border-rally-border bg-rally-surface font-semibold text-rally-charcoal hover:border-rally-accent hover:text-rally-accent' }}"
                            >
                                {{ $cat->label() }}
                            </button>
                        @endforeach
                    </div>
                    <x-rally.section-divider class="mt-4" />
                </div>
            @endif

            <div
                wire:loading.class="opacity-65"
                wire:target="search,category,date,timeFilter,onlyAvailable,setCategory,selectDate,clearSearch,resetFilters"
                class="transition-opacity duration-200"
            >
                @if ($totalActiveBusinesses > 0 && trim($search) !== '')
                    <div class="mt-5 flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-medium text-rally-muted">Showing results for</span>
                        <button
                            type="button"
                            wire:click="clearSearch"
                            class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-full border border-rally-accent/30 bg-rally-accent-soft px-3.5 font-bold text-rally-accent transition hover:bg-rally-accent hover:text-white"
                            title="Clear search query"
                        >
                            <span>“{{ trim($search) }}”</span>
                            <span aria-hidden="true">×</span>
                        </button>
                        @if ($parsedSearch['detected_date_label'])
                            <span class="inline-flex min-h-10 items-center rounded-full border border-rally-border bg-rally-subtle px-3.5 font-mono font-semibold text-rally-charcoal">
                                Date: {{ $parsedSearch['detected_date_label'] }}
                            </span>
                        @endif
                        @if ($parsedSearch['detected_time_label'])
                            <span class="inline-flex min-h-10 items-center rounded-full border border-rally-border bg-rally-subtle px-3.5 font-mono font-semibold text-rally-charcoal">
                                Time: {{ $parsedSearch['detected_time_label'] }}
                            </span>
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
                            @endphp
                            <article
                                wire:key="business-card-{{ $business->id }}"
                                class="rally-card-interactive group flex flex-col justify-between overflow-hidden rounded-[24px] border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] hover:border-rally-accent/45"
                            >
                                <div>
                                    {{-- Photo-Ready Matte Slate Venue Header --}}
                                    <div class="relative overflow-hidden bg-gradient-to-br from-[#141E2C] to-[#1D2A3D] px-5 {{ $coverUrl ? 'pt-20 pb-4' : 'py-4' }} text-rally-on-dark">
                                        @if ($coverUrl)
                                            <img
                                                src="{{ $coverUrl }}"
                                                alt="{{ $business->name }}"
                                                loading="lazy"
                                                class="absolute inset-0 h-full w-full object-cover"
                                            >
                                            <div class="absolute inset-0 bg-gradient-to-t from-[#141E2C]/92 via-[#141E2C]/55 to-[#141E2C]/20" aria-hidden="true"></div>
                                        @else
                                            <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-65" />
                                        @endif

                                        <div class="relative flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="font-mono text-[11px] font-semibold tracking-wider text-rally-accent-light uppercase">
                                                    {{ $business->category->label() }} · {{ $units->count() }} {{ $units->count() === 1 ? $business->unit_label : $business->unitLabelPlural() }}
                                                </div>
                                                <h3 class="font-display mt-1 text-xl font-bold tracking-[-0.02em] text-rally-on-dark sm:text-[1.4rem]">
                                                    {{ $business->name }}
                                                </h3>
                                            </div>
                                            @if ($isPaused)
                                                <x-rally.status-pill variant="suspended" class="shrink-0">Paused</x-rally.status-pill>
                                            @else
                                                <x-rally.status-pill :variant="$openSlots > 0 ? 'confirmed' : 'waitlisted'" class="shrink-0 font-mono tabular-nums">
                                                    {{ $openSlots > 0 ? "{$openSlots} open" : 'Waitlist' }}
                                                </x-rally.status-pill>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Scannable Core Details --}}
                                    <div class="px-6 pt-5 pb-4">
                                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-rally-muted">
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-rally-charcoal">
                                                <svg class="h-3.5 w-3.5 shrink-0 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M10 17s6-4.35 6-9a6 6 0 1 0-12 0c0 4.65 6 9 6 9Z"/>
                                                    <circle cx="10" cy="8" r="2"/>
                                                </svg>
                                                <span>{{ $business->address }}</span>
                                            </span>
                                            <span class="font-mono font-medium tabular-nums">{{ $business->formattedOperatingHours() }}</span>
                                        </div>

                                        @php
                                            $cardMatchReason = $matchReasons[$business->id] ?? null;
                                        @endphp
                                        @if ($business->activePromos->isNotEmpty() || $cardMatchReason)
                                            <div class="mt-3.5 flex flex-wrap gap-1.5">
                                                @foreach ($business->activePromos->take(2) as $promo)
                                                    <span wire:key="dir-promo-{{ $promo->id }}" class="inline-flex items-center gap-1 rounded-full bg-rally-accent-soft px-3 py-1 text-[11px] font-bold text-rally-accent">
                                                        <span>{{ $promo->badge_text ?: $promo->title }}</span>
                                                    </span>
                                                @endforeach
                                                @if ($cardMatchReason)
                                                    <span class="inline-flex items-center rounded-full border border-rally-border bg-rally-subtle px-3 py-1 text-[11px] font-semibold text-rally-charcoal">
                                                        Matched · {{ $cardMatchReason }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Rate, Payment Summary & Onda Signature Arrow-Box Action --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-rally-border/75 bg-rally-subtle/45 px-6 py-4">
                                    <div class="min-w-0">
                                        <div class="font-display text-base font-bold tracking-tight text-rally-ink tabular-nums">
                                            {{ $startingRate > 0 ? 'From ₱'.number_format($startingRate, 0).'/slot' : 'Free reservation' }}
                                        </div>
                                        <div class="mt-0.5 text-xs text-rally-muted">
                                            {{ $business->auto_confirm_bookings ? 'Instant' : "QR Hold ({$business->payment_hold_minutes}m)" }}@if ($paymentSummary) · {{ $paymentSummary }}@endif
                                        </div>
                                    </div>
                                    <x-rally.button
                                        variant="secondary"
                                        :href="route('businesses.show', ['business' => $business->slug, 'date' => $effectiveDate])"
                                        :arrow="true"
                                    >
                                        View Slots
                                    </x-rally.button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @elseif ($totalActiveBusinesses === 0)
                    <div class="mt-6 rounded-[22px] border border-rally-border bg-rally-cream p-7 text-center sm:p-8">
                        <span class="inline-flex items-center gap-2 rounded-full border border-rally-accent/25 bg-rally-accent-soft px-3 py-1 font-mono text-[11px] font-bold tracking-[0.08em] text-rally-accent uppercase">
                            <span class="h-1.5 w-1.5 rounded-full bg-rally-accent" aria-hidden="true"></span>
                            <span>Now Onboarding Partners</span>
                        </span>
                        <h3 class="font-display mt-3.5 text-xl font-bold tracking-tight text-rally-ink">
                            No partner businesses listed yet
                        </h3>
                        <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-rally-muted sm:text-sm">
                            Run a bookable space? Start with 30 days free and 0% booking commission.
                        </p>
                        <div class="mt-5 flex flex-col items-center justify-center gap-2.5 sm:flex-row">
                            <x-rally.button
                                type="button"
                                variant="primary"
                                :arrow="true"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="w-full justify-between sm:w-auto"
                            >
                                Apply for 30-Day Free Trial
                            </x-rally.button>
                            <x-rally.button
                                href="#for-business-owners"
                                variant="outline"
                                class="w-full sm:w-auto"
                            >
                                See How It Works
                            </x-rally.button>
                        </div>
                    </div>
                @else
                    <div class="mt-6 rounded-[22px] border border-dashed border-rally-border bg-rally-cream p-7 text-center">
                        <p class="font-display text-lg font-bold text-rally-ink">No matching businesses found</p>
                        <p class="mt-1 text-xs text-rally-muted sm:text-sm">
                            @if (trim($search) !== '')
                                No venues matched <strong class="font-semibold text-rally-ink">“{{ trim($search) }}”</strong> for {{ $selectedDateLabel }}.
                            @else
                                Try clearing your search or picking another date or category.
                            @endif
                        </p>

                        @if ($didYouMeanSuggestions !== [])
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs">
                                <span class="font-semibold text-rally-muted">Did you mean:</span>
                                @foreach ($didYouMeanSuggestions as $suggestion)
                                    <button
                                        type="button"
                                        wire:click="applySuggestedSearch('{{ addslashes($suggestion) }}')"
                                        class="min-h-11 cursor-pointer rounded-full border border-rally-accent/35 bg-rally-accent-soft px-4 font-bold text-rally-accent transition hover:bg-rally-accent hover:text-white"
                                    >
                                        {{ $suggestion }}
                                    </button>
                                @endforeach
                            </div>
                        @elseif (trim($search) !== '')
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-1.5 text-xs">
                                <span class="font-semibold text-rally-muted">Try:</span>
                                @foreach ($quickSearches as $term)
                                    <button
                                        type="button"
                                        wire:click="applySuggestedSearch('{{ $term }}')"
                                        class="min-h-11 cursor-pointer rounded-full border border-rally-border bg-rally-surface px-3.5 font-semibold text-rally-charcoal transition hover:border-rally-accent hover:text-rally-accent"
                                    >
                                        {{ $term }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-5">
                            <x-rally.button type="button" variant="outline" wire:click="resetFilters">
                                Reset Filters
                            </x-rally.button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 3: WARM STONE UTILITY BAND — FIND MY BOOKING PASS
    ====================================================================== --}}
    <section
        id="booking-pass"
        class="scroll-mt-24 border-y border-rally-border bg-rally-cream py-8 sm:py-10"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" data-reveal>
            <livewire:public.booking-pass-lookup />
        </div>
    </section>

    {{-- =====================================================================
         BAND 4 & 5: B2B SHOWCASE, ₱700/MO PRICING & CALCULATOR
    ====================================================================== --}}
    <x-rally.for-business-section id-prefix="home-calc" />

    {{-- =====================================================================
         BAND 6: SUPPORTED VERTICALS — WHAT ELSE WE HAVE
    ====================================================================== --}}
    <section class="border-y border-rally-border bg-rally-cream py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div class="max-w-xl">
                    <h2 class="font-display text-2xl font-semibold tracking-[-0.025em] text-rally-ink uppercase sm:text-3xl">
                        What else we have
                    </h2>
                    <p class="mt-1 text-xs text-rally-muted sm:text-sm">
                        Built for any slot, room, chair, or venue.
                    </p>
                </div>
                <button
                    type="button"
                    data-trial-modal-open="home-calc-trial-modal"
                    class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-full border border-rally-ink/20 bg-rally-surface px-4 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent hover:text-rally-accent"
                >
                    <span>Apply as a partner</span>
                    <span aria-hidden="true">→</span>
                </button>
            </div>

            <div class="mt-6 overflow-hidden rounded-[22px] border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]" data-reveal style="--reveal-delay: 80ms">
                <div class="grid grid-cols-1 divide-y divide-rally-border sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-3">
                    @foreach ($whatElseItems as $index => $item)
                        @php
                            $cellBorders = [];
                            if ($index >= 2) {
                                $cellBorders[] = 'sm:border-t sm:border-rally-border';
                            }
                            if ($index >= 3) {
                                $cellBorders[] = 'lg:border-t lg:border-rally-border';
                            } elseif ($index === 2) {
                                $cellBorders[] = 'lg:border-t-0';
                            }
                            if ($index % 2 === 1) {
                                $cellBorders[] = 'sm:border-l sm:border-rally-border';
                            }
                            if ($index % 3 !== 0) {
                                $cellBorders[] = 'lg:border-l lg:border-rally-border';
                            } else {
                                $cellBorders[] = 'lg:border-l-0';
                            }
                        @endphp

                        @if ($item['is_live'])
                            <button
                                type="button"
                                wire:click="setCategory('{{ $item['filter'] }}')"
                                onclick="document.getElementById('partner-businesses')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                                class="group flex min-h-18 w-full cursor-pointer items-center justify-between gap-3 px-5 py-4 text-left transition-colors duration-150 hover:bg-rally-subtle/80 {{ implode(' ', $cellBorders) }}"
                            >
                                <div class="min-w-0">
                                    <div class="font-display text-sm font-bold text-rally-ink group-hover:text-rally-accent">
                                        {{ $item['title'] }}
                                    </div>
                                    <div class="mt-0.5 text-xs text-rally-muted">{{ $item['summary'] }}</div>
                                </div>
                                <span class="shrink-0 rounded-full bg-slot-available-bg px-2.5 py-0.5 text-[11px] font-bold text-slot-available-fg">
                                    {{ $item['status'] }}
                                </span>
                            </button>
                        @else
                            <button
                                type="button"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="group flex min-h-18 w-full cursor-pointer items-center justify-between gap-3 px-5 py-4 text-left transition-colors duration-150 hover:bg-rally-subtle/80 {{ implode(' ', $cellBorders) }}"
                            >
                                <div class="min-w-0">
                                    <div class="font-display text-sm font-bold text-rally-ink group-hover:text-rally-accent">
                                        {{ $item['title'] }}
                                    </div>
                                    <div class="mt-0.5 text-xs text-rally-muted">{{ $item['summary'] }}</div>
                                </div>
                                <span class="shrink-0 rounded-full bg-rally-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-rally-accent">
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
         BAND 7: COMPACT FAQ ACCORDION ("COMMON QUESTIONS.")
    ====================================================================== --}}
    <section class="bg-rally-surface py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-xl" data-reveal>
                <h2 class="font-display text-2xl font-semibold tracking-[-0.025em] text-rally-ink uppercase leading-[0.98] sm:text-4xl">
                    Common questions.
                </h2>
                <p class="mt-1.5 text-xs text-rally-muted sm:text-sm">
                    Quick answers for venues &amp; guests.
                </p>
            </div>

            <div class="mt-7 divide-y divide-rally-border border-y border-rally-border" data-reveal style="--reveal-delay: 80ms">
                @foreach ($faqs as $faq)
                    <details class="onda-faq-item group">
                        <summary class="flex cursor-pointer items-center justify-between gap-3 py-4 sm:gap-6">
                            <div class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:items-center sm:gap-5">
                                <span class="shrink-0 font-mono text-[11px] font-semibold tracking-[0.1em] text-rally-muted uppercase transition-colors duration-200 group-open:text-rally-accent sm:w-36">
                                    {{ $faq['category'] }}
                                </span>
                                <span class="onda-faq-q font-display flex-1 text-base font-semibold tracking-[-0.015em] text-rally-ink sm:text-lg">
                                    {{ $faq['question'] }}
                                </span>
                            </div>
                            <span class="onda-faq-plus inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-rally-border bg-rally-subtle text-rally-ink group-open:border-rally-accent group-open:bg-rally-accent group-open:text-white" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M8 3v10M3 8h10"/>
                                </svg>
                            </span>
                        </summary>
                        <div class="pb-4 sm:pl-41 sm:pr-14">
                            <p class="max-w-2xl text-xs leading-relaxed text-rally-muted sm:text-sm">
                                {{ $faq['answer'] }}
                            </p>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 8: MATTE SLATE PARTNER CLOSING CTA BAND
    ====================================================================== --}}
    <section class="relative overflow-hidden bg-[#141E2C] py-12 text-rally-on-dark sm:py-16">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-rally.court-backdrop variant="hero" class="h-full w-full opacity-50" />
            <div class="absolute right-0 bottom-0 h-72 w-72 rounded-full bg-rally-accent/8 blur-3xl"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-6" data-reveal>
                    <h2 class="font-display text-3xl font-semibold tracking-[-0.025em] text-rally-on-dark uppercase leading-[0.95] sm:text-4xl">
                        Track every booking
                        <span class="block text-rally-accent-light italic">without the chaos.</span>
                    </h2>
                    <p class="mt-3 max-w-md text-xs leading-relaxed text-rally-on-dark-muted sm:text-sm">
                        Start free for 30 days. ₱700/month flat only if you continue.
                    </p>

                    <ol class="mt-6 space-y-2.5 text-sm">
                        <li class="flex items-center gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-rally-accent-light/35 bg-rally-accent-light/10 font-mono text-[11px] font-bold text-rally-accent-light">1</span>
                            <span class="font-semibold text-rally-on-dark">Add your units, rates &amp; hours</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-rally-accent-light/35 bg-rally-accent-light/10 font-mono text-[11px] font-bold text-rally-accent-light">2</span>
                            <span class="font-semibold text-rally-on-dark">Go live on your 30-day free trial</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-rally-accent-light/35 bg-rally-accent-light/10 font-mono text-[11px] font-bold text-rally-accent-light">3</span>
                            <span class="font-semibold text-rally-on-dark">Keep 100% — direct GCash, Maya, or cash</span>
                        </li>
                    </ol>
                </div>

                <div class="lg:col-span-6" data-reveal style="--reveal-delay: 90ms">
                    <div class="onda-dark-card rounded-[24px] p-5 sm:p-7">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-bold tracking-[0.1em] text-rally-accent-light uppercase">
                                Partner Onboarding
                            </span>
                            <span class="rounded-full bg-white/10 px-2.5 py-0.5 font-mono text-[11px] font-bold text-rally-on-dark">
                                30 Days Free
                            </span>
                        </div>

                        <h3 class="font-display mt-2.5 text-xl font-semibold tracking-tight text-rally-on-dark sm:text-2xl">
                            Apply online or contact us directly.
                        </h3>
                        <p class="mt-1 text-xs leading-relaxed text-rally-on-dark-muted sm:text-sm">
                            Submit your venue details or message our onboarding team.
                        </p>

                        <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                            <x-rally.button
                                type="button"
                                variant="primary"
                                :arrow="true"
                                data-trial-modal-open="home-calc-trial-modal"
                                class="flex-1 justify-between"
                            >
                                Apply for 30-Day Free Trial
                            </x-rally.button>
                            <x-rally.button
                                :href="route('login')"
                                variant="dark"
                                :arrow="true"
                                class="justify-between"
                            >
                                Owner Sign In
                            </x-rally.button>
                        </div>

                        <x-rally.section-divider theme="dark" class="my-5" />

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-mono text-[10px] font-semibold tracking-wider text-rally-on-dark-muted uppercase">Direct Contact</div>
                                <div class="mt-1 flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5">
                                    <span class="text-sm font-bold text-rally-on-dark">Jude Alexes M. Ramas</span>
                                    <span class="font-mono text-sm font-bold text-rally-accent-light tabular-nums">09224689057</span>
                                </div>
                                <div class="mt-0.5 text-xs text-rally-on-dark-muted">SMS / Call · GCash · GoTyme · MariBank</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-copy-text="09224689057"
                                    class="min-h-11 cursor-pointer rounded-[12px] border border-white/16 bg-white/8 px-3.5 text-xs font-bold text-rally-on-dark transition duration-200 hover:border-rally-accent-light/50 hover:text-rally-accent-light"
                                >
                                    Copy Number
                                </button>
                                <a
                                    href="tel:09224689057"
                                    class="inline-flex min-h-11 items-center rounded-[12px] bg-[#E8EDF3] px-4 text-xs font-bold text-[#1C2838] transition duration-200 hover:bg-[#DCE4EE]"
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
