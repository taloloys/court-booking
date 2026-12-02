<div>
    {{-- Onda-Inspired Editorial Deep Forest Hero with Geometric Court Backdrop --}}
    <section class="relative overflow-hidden bg-rally-forest text-rally-on-dark">
        <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-90" />

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h1 class="text-4xl font-bold tracking-[-0.03em] text-rally-on-dark leading-[0.98] sm:text-5xl lg:text-6xl">
                        Reserve your court. <span class="text-rally-lime">Skip the group chat.</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-sm leading-relaxed text-rally-on-dark-muted sm:text-base">
                        Browse live hourly Pickleball slots across partner clubs. Instant confirmation with zero payment checkout, plus fair per-slot waitlists when prime hours fill up.
                    </p>
                </div>

                {{-- Dual Top Mode Switcher (Onda Player App Pattern) --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="#partner-venues" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-rally-lime px-4 text-sm font-bold text-rally-forest transition duration-300 ease-[var(--ease-onda)] hover:bg-rally-lime-hover">
                        <span>Book a Court</span>
                        <span class="rounded-md bg-rally-forest/15 px-1.5 py-0.5 font-mono text-[11px] font-bold tabular-nums">{{ $totalActiveVenues }}</span>
                    </a>
                    <x-rally.button :href="route('open-play.show', ['session' => 'friday-night-pickleball'])" variant="dark" :arrow="true">
                        Open Play Stack
                    </x-rally.button>
                </div>
            </div>

            <x-rally.section-divider theme="dark" class="mt-9" />

            {{-- Integrated Search, Environment Filter & Horizontal Onda Date Chips --}}
            <div class="mt-6 space-y-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="relative w-full max-w-md">
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-rally-on-dark-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/>
                            <path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            id="venue-search-input"
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Search club name, city, or court surface..."
                            aria-label="Search pickleball venues"
                            class="min-h-12 w-full rounded-xl border border-white/18 bg-rally-forest-deep/80 pl-10 pr-4 text-sm text-rally-on-dark placeholder:text-rally-on-dark-muted focus:border-rally-lime focus:outline-none"
                        >
                    </div>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter pickleball clubs by environment">
                        <button
                            type="button"
                            wire:click="setEnvironment('all')"
                            class="min-h-11 cursor-pointer rounded-full px-4 text-sm transition duration-200 {{ $environment === 'all' ? 'bg-rally-lime font-bold text-rally-forest hover:bg-rally-lime-hover' : 'border border-white/18 bg-white/8 font-semibold text-rally-on-dark hover:bg-white/15' }}"
                        >
                            All Courts
                        </button>
                        <button
                            type="button"
                            wire:click="setEnvironment('indoor')"
                            class="min-h-11 cursor-pointer rounded-full px-4 text-sm transition duration-200 {{ $environment === 'indoor' ? 'bg-rally-lime font-bold text-rally-forest hover:bg-rally-lime-hover' : 'border border-white/18 bg-white/8 font-semibold text-rally-on-dark hover:bg-white/15' }}"
                        >
                            Indoor
                        </button>
                        <button
                            type="button"
                            wire:click="setEnvironment('outdoor')"
                            class="min-h-11 cursor-pointer rounded-full px-4 text-sm transition duration-200 {{ $environment === 'outdoor' ? 'bg-rally-lime font-bold text-rally-forest hover:bg-rally-lime-hover' : 'border border-white/18 bg-white/8 font-semibold text-rally-on-dark hover:bg-white/15' }}"
                        >
                            Outdoor
                        </button>
                    </div>
                </div>

                {{-- Horizontal Date Filter Chips --}}
                <div class="flex items-center gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Check open court slots by date">
                    @foreach ($dateChips as $chip)
                        <button
                            type="button"
                            role="tab"
                            wire:key="dir-date-{{ $chip['value'] }}"
                            wire:click="selectDate('{{ $chip['value'] }}')"
                            aria-selected="{{ $date === $chip['value'] ? 'true' : 'false' }}"
                            class="flex min-h-12 shrink-0 cursor-pointer items-center gap-2 rounded-xl border px-3.5 py-2 text-xs transition duration-200 {{ $date === $chip['value'] ? 'border-rally-lime bg-rally-lime font-bold text-rally-forest' : 'border-white/15 bg-rally-forest-deep/65 font-semibold text-rally-on-dark hover:border-white/30 hover:bg-rally-forest-deep' }}"
                        >
                            <span>{{ $chip['top'] }}</span>
                            <span class="font-mono text-[11px] tabular-nums {{ $date === $chip['value'] ? 'text-rally-forest/80' : 'text-rally-on-dark-muted' }}">{{ $chip['bottom'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Partner Venues Directory --}}
    <section id="partner-venues" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-rally-forest sm:text-3xl">Partner Venues</h2>
                <p class="mt-1 text-sm text-rally-muted">
                    Live availability for <strong class="font-semibold text-rally-forest">{{ $selectedDateLabel }}</strong> · Select a venue to book or join a slot waitlist.
                </p>
            </div>
            <span class="font-mono text-xs font-semibold text-rally-muted tabular-nums">
                Showing {{ $venues->count() }} active {{ $venues->count() === 1 ? 'venue' : 'venues' }}
            </span>
        </div>

        @if ($venues->isNotEmpty())
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($venues as $venue)
                    @php
                        $courts = $venue->activeCourts;
                        $environments = $courts->map(fn ($c) => $c->environment->label())->unique()->implode(' / ');
                        $surfaces = $courts->pluck('surface')->unique()->implode(' · ');
                        $openSlots = $openCounts[$venue->id] ?? 0;
                    @endphp
                    <article
                        wire:key="venue-card-{{ $venue->id }}"
                        class="group flex flex-col justify-between overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] transition duration-300 ease-[var(--ease-onda)] hover:border-rally-court"
                    >
                        <div>
                            {{-- Clean Geometric Court Blueprint Header Band --}}
                            <div class="relative overflow-hidden border-b border-rally-border bg-rally-forest px-6 py-5 text-rally-on-dark">
                                <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-80" />
                                <div class="relative flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center rounded-full border border-white/15 bg-rally-forest-deep/75 px-3 py-1 text-[11px] font-bold text-rally-lime">
                                            Pickleball{{ $environments !== '' ? ' · '.$environments : '' }}{{ $surfaces !== '' ? ' · '.$surfaces : '' }}
                                        </span>
                                        <h3 class="mt-3 text-xl font-bold tracking-tight text-rally-on-dark sm:text-2xl">
                                            {{ $venue->name }}
                                        </h3>
                                    </div>
                                    <x-rally.status-pill :variant="$openSlots > 0 ? 'lime' : 'waitlisted'" class="shrink-0 font-mono tabular-nums">
                                        {{ $openSlots }} open
                                    </x-rally.status-pill>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-rally-muted">
                                    <span class="inline-flex items-center gap-1.5 text-rally-charcoal">
                                        <svg class="h-4 w-4 shrink-0 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M10 17s6-4.35 6-9a6 6 0 1 0-12 0c0 4.65 6 9 6 9Z"/>
                                            <circle cx="10" cy="8" r="2"/>
                                        </svg>
                                        <span>{{ $venue->address }}</span>
                                    </span>
                                    <span class="font-mono tabular-nums">{{ $venue->formattedOperatingHours() }}</span>
                                    <span>{{ $courts->count() }} {{ $courts->count() === 1 ? 'Court' : 'Courts' }}</span>
                                </div>

                                @if ($venue->description)
                                    <p class="mt-4 text-sm leading-relaxed text-rally-muted">
                                        {{ $venue->description }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="px-6 pb-6">
                            <x-rally.section-divider class="mb-4" />
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="text-xs font-medium text-rally-muted">
                                    Daily cap: <strong class="font-bold text-rally-forest">{{ $venue->max_daily_hours_per_player }} hrs/player</strong> · Instant QR pass
                                </div>
                                <x-rally.button
                                    variant="primary"
                                    :href="route('venues.show', ['venue' => $venue->slug, 'date' => $date])"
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
                <p class="text-base font-bold text-rally-forest">No matching venues found</p>
                <p class="mt-1 text-sm text-rally-muted">Try clearing your search or switching back to All Courts.</p>
                <div class="mt-5">
                    <x-rally.button type="button" variant="outline" wire:click="resetFilters">
                        Reset Filters
                    </x-rally.button>
                </div>
            </div>
        @endif

        {{-- Onda-Inspired Architectural How-It-Works Strip --}}
        <div class="mt-12 rounded-3xl border border-rally-border bg-rally-surface p-6 sm:p-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
                <div class="lg:col-span-4">
                    <h2 class="text-2xl font-bold tracking-tight text-rally-forest">Built for real court flow.</h2>
                    <p class="mt-2 text-sm leading-relaxed text-rally-muted">
                        Fast public reservations with zero login friction, paired with fair queue controls for caretakers on-site.
                    </p>
                </div>
                <div class="lg:col-span-8">
                    <div class="space-y-4">
                        <x-rally.section-divider />
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                            <span class="text-sm font-bold text-rally-forest">Instant confirmation, zero checkout</span>
                            <span class="text-xs text-rally-muted">Reserve up to your venue's daily hour cap and receive a QR pass immediately.</span>
                        </div>
                        <x-rally.section-divider />
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                            <span class="text-sm font-bold text-rally-forest">Fair per-slot waitlist queues</span>
                            <span class="text-xs text-rally-muted">Prime hour booked? Claim #1 in line and watch your pass update when promoted.</span>
                        </div>
                        <x-rally.section-divider />
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                            <span class="text-sm font-bold text-rally-forest">Live 2v2 Open Play paddle stack</span>
                            <span class="text-xs text-rally-muted">Capped drop-in sessions with automatic overflow waitlists and clear on-deck order.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Featured Open Play Drop-In Banner (Onda Capacity Bar Treatment) --}}
        <div class="relative mt-8 overflow-hidden rounded-3xl border border-white/10 bg-rally-forest p-6 text-rally-on-dark sm:p-8">
            <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-70" />
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-rally.status-pill variant="lime">Community Open Play</x-rally.status-pill>
                        <span class="font-mono text-xs font-semibold text-rally-on-dark-muted tabular-nums">16 / 16 FULL · 3 WAITLIST</span>
                    </div>
                    <h2 class="mt-3 text-2xl font-bold tracking-tight text-rally-on-dark sm:text-3xl">
                        Friday Night Pickleball Open Play &amp; Live Paddle Stack
                    </h2>
                    <p class="mt-2 text-sm text-rally-on-dark-muted">
                        Capped 16-player drop-in session with automatic waitlist promotion and a live 2v2 court rotation board at Ormoc Pickleball Hub.
                    </p>
                    <div class="mt-4 max-w-md">
                        <div class="h-2 w-full overflow-hidden rounded-full bg-white/12">
                            <div class="h-full w-full rounded-full bg-gradient-to-r from-rally-court to-rally-lime"></div>
                        </div>
                        <div class="mt-1.5 flex justify-between font-mono text-[11px] text-rally-on-dark-muted tabular-nums">
                            <span>16 / 16 active spots filled</span>
                            <span class="text-rally-lime">Waitlist open</span>
                        </div>
                    </div>
                </div>
                <x-rally.button variant="primary" :href="route('open-play.show', ['session' => 'friday-night-pickleball'])" :arrow="true" class="shrink-0">
                    Open Live Paddle Board
                </x-rally.button>
            </div>
        </div>
    </section>
</div>
