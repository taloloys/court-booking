<div>
    {{-- Multi-Industry Editorial Midnight Slate Hero --}}
    <section class="relative overflow-hidden bg-rally-ink text-rally-on-dark">
        <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-90" />

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-rally-ink-deep/80 px-3 py-1 font-mono text-[11px] font-bold text-rally-accent-light">
                        COURTS · SALONS · CLINICS · STUDIOS · SPACES
                    </span>
                    <h1 class="mt-4 text-4xl font-bold tracking-[-0.03em] text-rally-on-dark leading-[0.98] sm:text-5xl lg:text-6xl">
                        Reserve your slot. <span class="text-rally-accent-light">Skip the group chat.</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-sm leading-relaxed text-rally-on-dark-muted sm:text-base">
                        Discover live hourly availability across local sports courts, salons, clinics, and creative studios. Book in seconds with direct QR or on-site confirmation and fair waitlist queues.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="#partner-businesses" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-rally-accent px-4 text-sm font-bold text-white transition duration-300 ease-[var(--ease-onda)] hover:bg-rally-accent-hover">
                        <span>Browse Businesses</span>
                        <span class="rounded-md bg-white/18 px-1.5 py-0.5 font-mono text-[11px] font-bold tabular-nums">{{ $totalActiveBusinesses }}</span>
                    </a>
                    <x-rally.button href="#for-business-owners" variant="dark" :arrow="true">
                        For Business Owners
                    </x-rally.button>
                </div>
            </div>

            <x-rally.section-divider theme="dark" class="mt-9" />

            {{-- Cross-Business Search, Industry Category Filter & Date/Time Availability Search --}}
            <div class="mt-6 space-y-4">
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-12">
                    <div class="relative lg:col-span-5">
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-rally-on-dark-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/>
                            <path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            id="business-search-input"
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Search business, city, chair, court, room..."
                            aria-label="Search businesses and services"
                            class="min-h-12 w-full rounded-xl border border-white/18 bg-rally-ink-deep/85 pl-10 pr-4 text-sm text-rally-on-dark placeholder:text-rally-on-dark-muted focus:border-rally-accent-light focus:outline-none"
                        >
                    </div>

                    <div class="flex flex-wrap items-center gap-2 lg:col-span-7 lg:justify-end">
                        <label for="directory-time-filter" class="sr-only">Filter by time availability</label>
                        <select
                            id="directory-time-filter"
                            wire:model.live="timeFilter"
                            aria-label="Filter by time window"
                            class="min-h-12 rounded-xl border border-white/18 bg-rally-ink-deep/85 px-3.5 text-xs font-semibold text-rally-on-dark focus:border-rally-accent-light focus:outline-none"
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

                        <label class="inline-flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border border-white/18 bg-rally-ink-deep/85 px-3.5 text-xs font-semibold text-rally-on-dark">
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
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter businesses by industry category">
                    <button
                        type="button"
                        wire:click="setCategory('all')"
                        class="min-h-11 cursor-pointer rounded-full px-4 text-xs transition duration-200 {{ $category === 'all' ? 'bg-rally-accent font-bold text-white hover:bg-rally-accent-hover' : 'border border-white/18 bg-white/8 font-semibold text-rally-on-dark hover:bg-white/15' }}"
                    >
                        All Categories
                    </button>
                    @foreach ($categories as $cat)
                        <button
                            type="button"
                            wire:key="cat-pill-{{ $cat->value }}"
                            wire:click="setCategory('{{ $cat->value }}')"
                            class="min-h-11 cursor-pointer rounded-full px-4 text-xs transition duration-200 {{ $category === $cat->value ? 'bg-rally-accent font-bold text-white hover:bg-rally-accent-hover' : 'border border-white/18 bg-white/8 font-semibold text-rally-on-dark hover:bg-white/15' }}"
                        >
                            {{ $cat->label() }}
                        </button>
                    @endforeach
                </div>

                {{-- Horizontal Date Filter Chips --}}
                <div class="flex items-center gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Check open slots by date">
                    @foreach ($dateChips as $chip)
                        <button
                            type="button"
                            role="tab"
                            wire:key="dir-date-{{ $chip['value'] }}"
                            wire:click="selectDate('{{ $chip['value'] }}')"
                            aria-selected="{{ $date === $chip['value'] ? 'true' : 'false' }}"
                            class="flex min-h-12 shrink-0 cursor-pointer items-center gap-2 rounded-xl border px-3.5 py-2 text-xs transition duration-200 {{ $date === $chip['value'] ? 'border-rally-accent bg-rally-accent font-bold text-white' : 'border-white/15 bg-rally-ink-deep/70 font-semibold text-rally-on-dark hover:border-white/30 hover:bg-rally-ink-deep' }}"
                        >
                            <span>{{ $chip['top'] }}</span>
                            <span class="font-mono text-[11px] tabular-nums {{ $date === $chip['value'] ? 'text-white/85' : 'text-rally-on-dark-muted' }}">{{ $chip['bottom'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Partner Businesses Directory --}}
    <section id="partner-businesses" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Partner Businesses</h2>
                <p class="mt-1 text-sm text-rally-muted">
                    Live availability for <strong class="font-semibold text-rally-ink">{{ $selectedDateLabel }}</strong> · Pick a business to book slots or join a waitlist.
                </p>
            </div>
            <span class="font-mono text-xs font-semibold text-rally-muted tabular-nums">
                Showing {{ $businesses->count() }} {{ $businesses->count() === 1 ? 'business' : 'businesses' }}
            </span>
        </div>

        @if ($businesses->isNotEmpty())
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($businesses as $business)
                    @php
                        $units = $business->activeUnits;
                        $openSlots = $openCounts[$business->id] ?? 0;
                        $startingRate = $business->startingRate();
                        $isPaused = $business->isSubscriptionSuspended();
                    @endphp
                    <article
                        wire:key="business-card-{{ $business->id }}"
                        class="group flex flex-col justify-between overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] transition duration-300 ease-[var(--ease-onda)] hover:border-rally-accent"
                    >
                        <div>
                            <div class="relative overflow-hidden border-b border-rally-border bg-rally-ink px-6 py-5 text-rally-on-dark">
                                <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-80" />
                                <div class="relative flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center rounded-full border border-white/15 bg-rally-ink-deep/80 px-3 py-1 text-[11px] font-bold text-rally-accent-light">
                                            {{ $business->category->label() }} · {{ $units->count() }} {{ $units->count() === 1 ? $business->unit_label : $business->unitLabelPlural() }}
                                        </span>
                                        <h3 class="mt-3 text-xl font-bold tracking-tight text-rally-on-dark sm:text-2xl">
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
                                    <p class="mt-4 text-sm leading-relaxed text-rally-muted">
                                        {{ $business->description }}
                                    </p>
                                @endif

                                <div class="mt-4 flex flex-wrap gap-2">
                                    <span class="rounded-full border border-rally-border bg-rally-subtle px-2.5 py-1 text-[11px] font-semibold text-rally-charcoal">
                                        {{ $business->auto_confirm_bookings ? 'Instant Confirmation' : "QR Hold ({$business->payment_hold_minutes}m)" }}
                                    </span>
                                    @foreach ($business->acceptedPaymentMethods() as $method)
                                        <span class="rounded-full border border-rally-border bg-rally-subtle px-2.5 py-1 font-mono text-[11px] font-semibold text-rally-muted">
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
                                    Cap: <strong class="font-bold text-rally-ink">{{ $business->max_daily_hours_per_customer }} slots/day</strong> · Digital QR pass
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

        {{-- For Business Owners: B2B SaaS Section & Interactive Empty Slot Revenue Calculator --}}
        <section id="for-business-owners" class="relative mt-14 overflow-hidden rounded-3xl border border-white/10 bg-rally-ink p-6 text-rally-on-dark sm:p-10">
            <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-70" />

            <div class="relative grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-6">
                    <x-rally.status-pill variant="accent">For Business Owners</x-rally.status-pill>
                    <h2 class="mt-4 text-3xl font-bold tracking-tight text-rally-on-dark sm:text-4xl">
                        Fill empty slots for <span class="text-rally-accent-light">₱700/month flat.</span>
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-rally-on-dark-muted">
                        Stop losing bookings in slow Facebook or Viber chats. Give customers a 24/7 booking matrix, collect direct GCash/Maya QR payments with zero gateway cuts, and backfill cancellations from your waitlist in one tap.
                    </p>

                    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div class="rounded-2xl border border-white/12 bg-rally-ink-deep/80 p-3.5">
                            <div class="font-mono text-lg font-bold text-rally-accent-light tabular-nums">30 Days</div>
                            <div class="mt-0.5 text-xs text-rally-on-dark-muted">Free trial</div>
                        </div>
                        <div class="rounded-2xl border border-white/12 bg-rally-ink-deep/80 p-3.5">
                            <div class="font-mono text-lg font-bold text-rally-accent-light tabular-nums">0%</div>
                            <div class="mt-0.5 text-xs text-rally-on-dark-muted">Booking commission</div>
                        </div>
                        <div class="col-span-2 rounded-2xl border border-white/12 bg-rally-ink-deep/80 p-3.5 sm:col-span-1">
                            <div class="font-mono text-lg font-bold text-rally-accent-light tabular-nums">₱700/mo</div>
                            <div class="mt-0.5 text-xs text-rally-on-dark-muted">No lock-in</div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <x-rally.button :href="route('login')" variant="primary" :arrow="true">
                            Owner Portal Sign In
                        </x-rally.button>
                    </div>
                </div>

                {{-- Interactive Empty Slot Revenue Calculator --}}
                <div
                    class="rounded-3xl border border-white/15 bg-rally-surface p-6 text-rally-charcoal shadow-[var(--shadow-rally-float)] lg:col-span-6"
                    x-data="{
                        rate: 350,
                        slotsPerWeek: 4,
                        get monthlyGross() { return this.rate * this.slotsPerWeek * 4; },
                        get netProfit() { return Math.max(0, this.monthlyGross - 700); },
                        get breakEvenSlots() { return Math.max(1, Math.ceil(700 / Math.max(1, this.rate))); }
                    }"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-lg font-bold text-rally-ink">Empty Slot Revenue Calculator</h3>
                        <span class="rounded-full bg-rally-accent-soft px-2.5 py-0.5 font-mono text-[11px] font-bold text-rally-accent">ROI vs ₱700/mo</span>
                    </div>
                    <p class="mt-1 text-xs text-rally-muted">
                        Estimate how much extra monthly revenue your business recovers by letting customers book &amp; waitlist online.
                    </p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold">
                                <label for="calc-rate" class="text-rally-charcoal">Average Slot Rate</label>
                                <span class="font-mono font-bold text-rally-ink tabular-nums" x-text="'₱' + Number(rate).toLocaleString()"></span>
                            </div>
                            <input
                                id="calc-rate"
                                type="range"
                                min="150"
                                max="2500"
                                step="50"
                                x-model.number="rate"
                                class="mt-2 h-2 w-full cursor-pointer accent-rally-accent"
                            >
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs font-semibold">
                                <label for="calc-slots" class="text-rally-charcoal">Recovered Empty Slots / Week</label>
                                <span class="font-mono font-bold text-rally-ink tabular-nums" x-text="slotsPerWeek + ' slots / wk'"></span>
                            </div>
                            <input
                                id="calc-slots"
                                type="range"
                                min="1"
                                max="30"
                                step="1"
                                x-model.number="slotsPerWeek"
                                class="mt-2 h-2 w-full cursor-pointer accent-rally-accent"
                            >
                        </div>
                    </div>

                    <x-rally.section-divider class="my-5" />

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-2xl border border-rally-border bg-rally-subtle p-3.5">
                            <div class="text-[11px] font-medium text-rally-muted">Monthly Recovered</div>
                            <div class="mt-1 font-mono text-xl font-bold text-rally-ink tabular-nums" x-text="'₱' + monthlyGross.toLocaleString()"></div>
                        </div>
                        <div class="rounded-2xl border border-rally-accent/25 bg-rally-accent-soft p-3.5">
                            <div class="text-[11px] font-medium text-rally-accent">Net After ₱700 Fee</div>
                            <div class="mt-1 font-mono text-xl font-bold text-rally-ink tabular-nums" x-text="'₱' + netProfit.toLocaleString()"></div>
                        </div>
                        <div class="rounded-2xl border border-rally-border bg-rally-subtle p-3.5">
                            <div class="text-[11px] font-medium text-rally-muted">Break-Even</div>
                            <div class="mt-1 font-mono text-xl font-bold text-rally-ink tabular-nums" x-text="breakEvenSlots + (breakEvenSlots === 1 ? ' slot/mo' : ' slots/mo')"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </section>
</div>
