<div
    wire:poll.8s
    x-on:keydown.escape.window="$wire.closeWaitlistSheet(); $wire.closeMobileBookingSheet();"
    x-on:scroll-to-booking-matrix.window="document.getElementById('booking-slot-matrix')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })"
>
    {{-- Business Header Strip (Smoked Espresso & Champagne) --}}
    <section data-hero-spotlight class="myres-hero-band relative overflow-hidden text-white">
        <x-myres.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-70" />
        <div data-hero-spotlight-layer class="hero-spotlight pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <a href="{{ route('businesses.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-myres-on-dark-muted transition hover:text-myres-accent-light">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>All Partner Businesses</span>
            </a>

            <div class="mt-2.5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="myres-hero-beat-1 flex flex-wrap items-center gap-2.5">
                        <h1 class="font-display text-3xl font-semibold tracking-[-0.025em] text-white uppercase sm:text-4xl lg:text-5xl">
                            {{ $business->name }}
                        </h1>
                        <x-myres.status-pill variant="accent">
                            {{ $business->categoryWithSportsLabel() }} · {{ count($matrix['units']) }} {{ count($matrix['units']) === 1 ? $business->unit_label : $business->unitLabelPlural() }}
                        </x-myres.status-pill>
                    </div>
                    <p class="myres-hero-beat-2 mt-2.5 text-sm text-myres-on-dark-muted">
                        {{ $business->address }} · Open {{ $business->formattedOperatingHours() }} · Max {{ $business->max_daily_hours_per_customer }} slots/day · {{ $business->auto_confirm_bookings ? "Auto-confirm on payment proof ({$business->payment_hold_minutes}m hold)" : "Manual payment verification ({$business->payment_hold_minutes}m hold)" }}
                    </p>
                </div>

                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-white/15 bg-white/[0.06] px-4 py-2 font-mono text-[11px] font-semibold text-white">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-myres-accent-light"></span>
                    Live Sync · Auto-updates every 8s
                </span>
            </div>
        </div>
    </section>

    {{-- Main Slot Matrix Workspace --}}
    <section class="mx-auto max-w-7xl px-4 py-7 pb-32 sm:px-6 lg:px-8 lg:pb-12">
        @if ($isPaused)
            <div role="alert" class="mb-6 rounded-3xl border border-slot-danger-fg/35 bg-slot-danger-bg p-6 text-slot-danger-fg">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold">Online Reservations Temporarily Paused</h2>
                        <p class="mt-1 text-sm">
                            {{ $business->name }} is currently not accepting new online slot bookings. Existing booking passes remain accessible. Please contact {{ $business->contact_phone }} directly for assistance.
                        </p>
                    </div>
                    <x-myres.button :href="route('businesses.index')" variant="secondary" :arrow="true" class="shrink-0">
                        Browse Other Businesses
                    </x-myres.button>
                </div>
            </div>
        @elseif (! $onlinePaymentReady && ! $hasFreeUnit)
            <div role="alert" class="mb-6 rounded-3xl border border-slot-waitlist-border bg-slot-waitlist-bg p-6 text-slot-waitlist-fg">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold">Online Booking Unavailable</h2>
                        <p class="mt-1 text-sm">
                            {{ $business->name }} has not finished setting up its online payment details yet. Please contact {{ $business->contact_phone }} directly for reservations.
                        </p>
                    </div>
                    <x-myres.button :href="route('businesses.index')" variant="secondary" :arrow="true" class="shrink-0">
                        Browse Other Businesses
                    </x-myres.button>
                </div>
            </div>
        @endif

        @if ($activePromos->isNotEmpty())
            <div class="mb-6 rounded-[24px] border border-myres-border bg-myres-cream p-5 shadow-[var(--shadow-myres-card)] sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-myres-accent uppercase">
                        Active Promos &amp; Offers
                    </span>
                    <span class="text-xs text-myres-muted">Offered directly by {{ $business->name }}</span>
                </div>
                <div class="mt-3.5 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($activePromos as $promo)
                        <div wire:key="store-promo-{{ $promo->id }}" class="rounded-[18px] border border-myres-border bg-myres-surface p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($promo->badge_text)
                                    <span class="rounded-full bg-myres-accent px-2.5 py-0.5 font-mono text-[10px] font-bold text-white">
                                        {{ $promo->badge_text }}
                                    </span>
                                @endif
                                <span class="font-display text-sm font-bold text-myres-ink">{{ $promo->title }}</span>
                            </div>
                            @if ($promo->description)
                                <p class="mt-1.5 text-xs leading-relaxed text-myres-muted">{{ $promo->description }}</p>
                            @endif
                            @if ($promo->formattedDateRange())
                                <div class="mt-1.5 font-mono text-[10px] text-myres-muted">{{ $promo->formattedDateRange() }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($upcomingSessions->isNotEmpty())
            <div data-reveal data-reveal-variant="scale" class="mb-6 rounded-[24px] border border-white/12 bg-myres-ink-deep p-5 text-white shadow-[var(--shadow-myres-card)] sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-myres-accent-light uppercase">
                            Drop-In {{ $business->session_label ?: 'Open Play' }}
                        </span>
                        <h2 class="font-display mt-1 text-xl font-bold text-white">
                            Upcoming {{ $business->session_label ?: 'Open Play' }} Sessions
                        </h2>
                    </div>
                    <span class="text-xs text-myres-on-dark-muted">Join solo or with friends · Live rotating queue</span>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($upcomingSessions as $upcoming)
                        <div class="onda-dark-card flex flex-col justify-between gap-3 rounded-[18px] p-4 sm:flex-row sm:items-center">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-myres-on-dark">{{ $upcoming->title }}</span>
                                    <span class="rounded-full bg-myres-accent/25 px-2 py-0.5 font-mono text-[11px] font-bold text-myres-accent-light tabular-nums">
                                        {{ $upcoming->active_roster_count }}/{{ $upcoming->max_participants }} joined
                                    </span>
                                </div>
                                <div class="mt-1 text-xs text-myres-on-dark-muted">
                                    {{ $upcoming->courtSummaryLabel() }} · {{ $upcoming->formattedDate() }} · <span class="font-mono">{{ $upcoming->formattedTimeWindow() }}</span> · <strong class="text-myres-on-dark">{{ $upcoming->formattedRate() }}</strong>
                                </div>
                            </div>
                            <x-myres.button
                                :href="route('sessions.show', ['session' => $upcoming->slug])"
                                variant="primary"
                                :arrow="true"
                                class="shrink-0"
                            >
                                {{ $upcoming->active_roster_count >= $upcoming->max_participants ? 'Join Waitlist' : 'Join '.($business->session_label ?: 'Session') }}
                            </x-myres.button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($preselectedNotice)
            <div role="status" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-myres-accent/35 bg-myres-accent-soft px-4 py-3 text-sm text-myres-ink">
                <div class="flex items-start gap-2.5 sm:items-center">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-myres-accent text-xs font-bold text-white sm:mt-0" aria-hidden="true">✓</span>
                    <p class="font-medium leading-snug">{{ $preselectedNotice }}</p>
                </div>
                <button
                    type="button"
                    wire:click="dismissPreselectedNotice"
                    class="inline-flex min-h-11 shrink-0 cursor-pointer items-center rounded-full border border-myres-accent/30 bg-myres-surface px-3.5 text-xs font-bold text-myres-accent transition hover:bg-myres-accent hover:text-white"
                >
                    Got it
                </button>
            </div>
        @endif

        {{-- Interactive Facility Showroom (Spotlight Bento Gallery + Playful Lightbox) --}}
        @if ($showroomTotalCount > 0)
            <div
                id="facility-showroom"
                x-data="{
                    lightboxOpen: false,
                    activeIndex: 0,
                    photos: @js($showroomPhotos),
                    openLightbox(idx) {
                        this.activeIndex = idx;
                        this.lightboxOpen = true;
                        document.body.classList.add('overflow-hidden');
                    },
                    closeLightbox() {
                        this.lightboxOpen = false;
                        document.body.classList.remove('overflow-hidden');
                    },
                    prev() {
                        if (!this.photos.length) return;
                        this.activeIndex = (this.activeIndex - 1 + this.photos.length) % this.photos.length;
                    },
                    next() {
                        if (!this.photos.length) return;
                        this.activeIndex = (this.activeIndex + 1) % this.photos.length;
                    },
                    get current() {
                        return this.photos[this.activeIndex] || null;
                    }
                }"
                x-effect="photos = @js($showroomPhotos); if (activeIndex >= photos.length) activeIndex = 0;"
                x-on:keydown.escape.window="if (lightboxOpen) closeLightbox()"
                x-on:keydown.arrow-left.window="if (lightboxOpen) prev()"
                x-on:keydown.arrow-right.window="if (lightboxOpen) next()"
                class="mb-6 scroll-mt-24 rounded-[26px] border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)] sm:p-6"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-myres-accent uppercase">
                            Facility Showroom
                        </span>
                        <h2 class="font-display mt-1 text-xl font-bold tracking-tight text-myres-ink sm:text-2xl">
                            Explore {{ $business->name }} Spaces &amp; Amenities
                        </h2>
                        <p class="mt-0.5 text-xs text-myres-muted">
                            Inspect spaces before reserving — tap any photo to zoom or pre-select that space in the booking matrix.
                        </p>
                    </div>

                    @if (count($showroomCategories) > 1)
                        <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5" role="tablist" aria-label="Filter showroom by space category">
                            <button
                                type="button"
                                role="tab"
                                wire:click="setShowroomCategory('all')"
                                aria-selected="{{ $showroomCategoryFilter === 'all' ? 'true' : 'false' }}"
                                class="min-h-10 shrink-0 cursor-pointer rounded-full px-3.5 text-xs font-bold transition duration-300 {{ $showroomCategoryFilter === 'all' ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent' }}"
                            >
                                All Spaces ({{ $showroomTotalCount }})
                            </button>
                            @foreach ($showroomCategories as $sCat)
                                <button
                                    type="button"
                                    role="tab"
                                    wire:key="showroom-cat-{{ md5($sCat) }}"
                                    wire:click="setShowroomCategory('{{ addslashes($sCat) }}')"
                                    aria-selected="{{ $showroomCategoryFilter === $sCat ? 'true' : 'false' }}"
                                    class="min-h-10 shrink-0 cursor-pointer rounded-full px-3.5 text-xs font-bold transition duration-300 {{ $showroomCategoryFilter === $sCat ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent' }}"
                                >
                                    {{ $sCat }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Spotlight Bento Card Grid --}}
                <div class="mt-5 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($showroomPhotos as $idx => $sPhoto)
                        @php $isSpotlight = $idx === 0 && count($showroomPhotos) >= 3; @endphp
                        <article
                            wire:key="showroom-card-{{ $showroomCategoryFilter }}-{{ $sPhoto['id'] }}"
                            style="--showroom-delay: {{ ($idx % 6) * 70 }}ms;"
                            class="myres-showroom-card group relative flex flex-col justify-between overflow-hidden rounded-[22px] border border-myres-border bg-myres-subtle {{ $isSpotlight ? 'sm:col-span-2 lg:row-span-2' : '' }}"
                        >
                            <button
                                type="button"
                                x-on:click="openLightbox({{ $idx }})"
                                class="relative block w-full flex-1 cursor-zoom-in overflow-hidden text-left {{ $isSpotlight ? 'min-h-[260px] lg:min-h-[380px]' : 'aspect-[4/3]' }}"
                                aria-label="Zoom {{ $sPhoto['caption'] }}"
                            >
                                <img
                                    src="{{ $sPhoto['url'] }}"
                                    alt="{{ $sPhoto['caption'] }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition duration-500 ease-[cubic-bezier(0.22,1.15,0.36,1)] group-hover:scale-[1.04]"
                                >
                                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-black/75 via-black/30 to-transparent"></div>
                                <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-myres-ink-deep/85 px-2.5 py-1 font-mono text-[10px] font-bold tracking-wide text-myres-accent-light backdrop-blur-xs">
                                        {{ $sPhoto['category'] }}
                                    </span>
                                    @if ($sPhoto['unit_capacity'])
                                        <span class="rounded-full bg-white/90 px-2.5 py-1 font-mono text-[10px] font-bold text-myres-ink-deep tabular-nums">
                                            Up to {{ $sPhoto['unit_capacity'] }} guests
                                        </span>
                                    @endif
                                </div>
                                <span class="absolute top-3 right-3 inline-flex h-8 w-8 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur-xs transition group-hover:bg-myres-accent" aria-hidden="true">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="9" r="5.5"/><path d="m16 16-3-3M9 6.5v5M6.5 9h5"/>
                                    </svg>
                                </span>
                            </button>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-myres-border bg-myres-surface px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-myres-ink">{{ $sPhoto['caption'] }}</p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 font-mono text-[11px] text-myres-muted tabular-nums">
                                        @if ($sPhoto['unit_name'])
                                            <span class="font-semibold text-myres-charcoal">{{ $sPhoto['unit_name'] }}</span>
                                        @endif
                                        @if ($sPhoto['unit_rate_label'])
                                            <span>· {{ $sPhoto['unit_rate_label'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    wire:click="bookShowroomSpace({{ $sPhoto['bookable_unit_id'] ?? 'null' }})"
                                    class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1 rounded-xl bg-myres-accent px-3 text-[11px] font-bold text-white transition duration-300 hover:bg-myres-accent-hover active:scale-[0.97]"
                                >
                                    <span>Book This Space</span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Playful Spring Lightbox Zoom Modal --}}
                <div
                    x-show="lightboxOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-450"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-450"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    x-on:click.self="closeLightbox()"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-myres-ink-deep/85 p-3 backdrop-blur-sm sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Facility showroom photo lightbox"
                >
                    <div
                        x-show="lightboxOpen"
                        x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1.15,0.36,1)]"
                        x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition duration-450 ease-in"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                        class="relative w-full max-w-4xl overflow-hidden rounded-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)]"
                    >
                        <template x-if="current">
                            <div>
                                <div class="relative bg-myres-ink-deep">
                                    <img
                                        :src="current.url"
                                        :alt="current.caption"
                                        class="mx-auto max-h-[68dvh] w-full object-contain"
                                    >
                                    <button
                                        type="button"
                                        x-on:click="closeLightbox()"
                                        aria-label="Close lightbox"
                                        class="absolute top-3 right-3 inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl bg-black/55 text-white backdrop-blur-xs transition hover:bg-myres-accent"
                                    >
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                                    </button>
                                    <template x-if="photos.length > 1">
                                        <div>
                                            <button type="button" x-on:click="prev()" aria-label="Previous photo" class="absolute top-1/2 left-3 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-myres-accent">‹</button>
                                            <button type="button" x-on:click="next()" aria-label="Next photo" class="absolute top-1/2 right-3 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-myres-accent">›</button>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-myres-accent" x-text="current.category"></span>
                                            <template x-if="current.unit_capacity">
                                                <span class="font-mono text-[11px] font-semibold text-myres-muted tabular-nums" x-text="'Capacity: ' + current.unit_capacity"></span>
                                            </template>
                                            <template x-if="current.unit_rate_label">
                                                <span class="font-mono text-[11px] font-bold text-myres-ink tabular-nums" x-text="current.unit_rate_label"></span>
                                            </template>
                                        </div>
                                        <h3 class="font-display mt-1 text-base font-bold text-myres-ink" x-text="current.caption"></h3>
                                    </div>
                                    <button
                                        type="button"
                                        x-on:click="closeLightbox(); $wire.bookShowroomSpace(current.bookable_unit_id)"
                                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-myres-accent px-5 text-xs font-bold text-white transition hover:bg-myres-accent-hover"
                                    >
                                        <span>Book This Space</span>
                                        <span aria-hidden="true">→</span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        @endif

        {{-- Dynamic Reservation Mode Switcher (Only Shown When Business Supports Multiple Modes) --}}
        @if (count($bookingModeTabs) > 1)
            <div class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl border border-myres-border bg-myres-surface p-2 shadow-[var(--shadow-myres-card)]" role="tablist" aria-label="Choose reservation type">
                @foreach ($bookingModeTabs as $tab)
                    <button
                        type="button"
                        role="tab"
                        wire:key="mode-tab-{{ $tab['key'] }}"
                        wire:click="setActiveBookingMode('{{ $tab['key'] }}')"
                        aria-selected="{{ $activeBookingMode === $tab['key'] ? 'true' : 'false' }}"
                        class="min-h-11 flex-1 cursor-pointer rounded-xl px-4 text-xs font-bold transition sm:flex-none {{ $activeBookingMode === $tab['key'] ? 'bg-myres-accent text-white shadow-xs' : 'bg-myres-subtle text-myres-charcoal hover:bg-myres-accent-soft hover:text-myres-ink' }}"
                    >
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($activeBookingMode === 'hourly')
        {{-- Date Stepper, Unclipped 7-Day Availability Strip, Resource/Period Filters & Chips/Timeline Switcher --}}
        <div id="booking-slot-matrix" class="scroll-mt-24 rounded-2xl border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-5">
            {{-- Row 1: Full-Width Unclipped 7-Day Calendar Strip + Date Picker --}}
            <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
                <div class="flex min-w-0 flex-1 items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="previousDate"
                        @disabled(! $canGoPrevious)
                        aria-label="Previous date"
                        class="flex h-14 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-subtle text-myres-ink transition hover:border-myres-accent disabled:cursor-not-allowed disabled:opacity-40 sm:w-11"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.5 5l-5 5 5 5"/></svg>
                    </button>

                    <div class="no-scrollbar flex min-w-0 flex-1 items-center gap-1.5 overflow-x-auto md:grid md:grid-cols-7 md:overflow-visible" role="tablist" aria-label="Select booking date">
                        @foreach ($dateStrip as $d)
                            @php
                                $isActiveDate = $date === $d['value'];
                                $dState = $d['availability_state'] ?? 'open';
                                $dOpen = (int) ($d['open_slots'] ?? 0);
                                $dDotClass = match ($dState) {
                                    'full' => 'bg-slot-danger-fg',
                                    'limited' => 'bg-slot-waitlist-border',
                                    'filling' => 'bg-myres-accent',
                                    default => 'bg-slot-available-border',
                                };
                            @endphp
                            <button
                                type="button"
                                role="tab"
                                wire:key="date-tab-{{ $d['value'] }}"
                                wire:click="selectDate('{{ $d['value'] }}')"
                                aria-selected="{{ $isActiveDate ? 'true' : 'false' }}"
                                class="flex min-h-[60px] min-w-[70px] shrink-0 cursor-pointer flex-col items-center justify-center gap-0.5 rounded-xl border px-2 py-1.5 transition duration-200 md:min-w-0 {{ $isActiveDate ? 'border-myres-accent bg-myres-accent text-white shadow-xs' : 'border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:bg-myres-accent-soft/40' }}"
                            >
                                <span class="text-[11px] font-medium leading-tight {{ $isActiveDate ? 'text-white/90' : 'text-myres-muted' }}">{{ $d['day'] }}</span>
                                <span class="font-mono text-xs font-bold leading-tight whitespace-nowrap tabular-nums">{{ $d['month'] }} {{ $d['num'] }}</span>
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold leading-tight whitespace-nowrap tabular-nums {{ $isActiveDate ? 'text-white/90' : ($dState === 'full' ? 'text-slot-danger-fg' : ($dState === 'limited' ? 'text-slot-waitlist-fg' : 'text-slot-available-fg')) }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $isActiveDate ? 'bg-white' : $dDotClass }}" aria-hidden="true"></span>
                                    {{ $dOpen > 0 ? "{$dOpen} open" : 'Full' }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        wire:click="nextDate"
                        @disabled(! $canGoNext)
                        aria-label="Next date"
                        class="flex h-14 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-subtle text-myres-ink transition hover:border-myres-accent disabled:cursor-not-allowed disabled:opacity-40 sm:w-11"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.5 5l5 5-5 5"/></svg>
                    </button>
                </div>

                <div class="relative shrink-0 lg:w-auto">
                    <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="14" height="13" rx="2"/>
                        <path d="M7 2v4M13 2v4M3 9h14"/>
                    </svg>
                    <input
                        type="date"
                        wire:model.live="date"
                        min="{{ $minDate }}"
                        max="{{ $maxDate }}"
                        onclick="try { this.showPicker?.(); } catch {}"
                        aria-label="Pick any booking date within 14 days"
                        class="h-12 w-full cursor-pointer rounded-xl border border-myres-border bg-myres-subtle pl-9 pr-3 font-mono text-xs font-bold text-myres-ink tabular-nums [&::-webkit-calendar-picker-indicator]:hidden transition hover:border-myres-accent focus:border-myres-accent focus:bg-myres-surface focus:outline-none lg:h-14 lg:w-auto dark:[color-scheme:dark]"
                    >
                </div>
            </div>

            {{-- Row 2: Balanced Unit Filter, Time-of-Day Filter & Chips/Timeline Switcher --}}
            <div class="mt-3.5 flex flex-col gap-2.5 border-t border-myres-border/70 pt-3.5 md:flex-row md:flex-wrap md:items-center md:justify-between">
                <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5 md:flex-wrap md:overflow-visible md:pb-0" role="group" aria-label="Filter {{ $business->unitLabelPlural() }}">
                    <button
                        type="button"
                        wire:click="setUnitFilter('all')"
                        class="min-h-10 shrink-0 cursor-pointer rounded-full px-3.5 text-xs transition {{ $unitFilter === 'all' ? 'bg-myres-ink font-bold text-white dark:bg-myres-accent' : 'border border-myres-border bg-myres-subtle font-semibold text-myres-charcoal hover:border-myres-accent' }}"
                    >
                        All {{ $business->unitLabelPlural() }} ({{ count($matrixUnitsForFilter) }})
                    </button>
                    @foreach ($matrixUnitsForFilter as $unit)
                        <button
                            type="button"
                            wire:key="unit-filter-{{ $unit['id'] }}"
                            wire:click="setUnitFilter('{{ $unit['id'] }}')"
                            class="inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3.5 text-xs transition {{ $unitFilter === (string) $unit['id'] ? 'bg-myres-ink font-bold text-white dark:bg-myres-accent' : 'border border-myres-border bg-myres-subtle font-semibold text-myres-charcoal hover:border-myres-accent' }}"
                        >
                            <span>{{ $unit['name'] }}</span>
                            @if (! empty($unit['room_type_short_label']))
                                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold {{ $unitFilter === (string) $unit['id'] ? 'bg-white/20 text-white' : 'bg-myres-accent-soft text-myres-accent' }}">
                                    {{ $unit['room_type_short_label'] }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="no-scrollbar flex max-w-full items-center gap-1 overflow-x-auto rounded-full border border-myres-border bg-myres-subtle p-1" role="group" aria-label="Filter time of day">
                        @foreach (['all' => 'All Day', 'morning' => 'AM', 'afternoon' => 'PM', 'evening' => 'Evening'] as $periodKey => $periodLabel)
                            <button
                                type="button"
                                wire:key="period-{{ $periodKey }}"
                                wire:click="setPeriodFilter('{{ $periodKey }}')"
                                class="min-h-8 shrink-0 cursor-pointer rounded-full px-3 text-xs font-semibold transition {{ $periodFilter === $periodKey ? 'bg-myres-surface font-bold text-myres-ink shadow-xs ring-1 ring-myres-border' : 'text-myres-muted hover:text-myres-ink' }}"
                            >
                                {{ $periodLabel }}
                            </button>
                        @endforeach
                    </div>

                    @if ($durationMode === 60)
                        <div class="inline-flex items-center gap-1 rounded-full border border-myres-border bg-myres-subtle p-1" role="tablist" aria-label="Schedule display layout">
                            <button
                                type="button"
                                role="tab"
                                wire:click="setScheduleLayout('chips')"
                                aria-selected="{{ $scheduleLayout === 'chips' ? 'true' : 'false' }}"
                                class="inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-full px-3 text-xs font-semibold transition {{ $scheduleLayout === 'chips' ? 'bg-myres-accent font-bold text-white shadow-xs' : 'text-myres-muted hover:text-myres-ink' }}"
                            >
                                <span>Chips</span>
                            </button>
                            <button
                                type="button"
                                role="tab"
                                wire:click="setScheduleLayout('timeline')"
                                aria-selected="{{ $scheduleLayout === 'timeline' ? 'true' : 'false' }}"
                                class="inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-full px-3 text-xs font-semibold transition {{ $scheduleLayout === 'timeline' ? 'bg-myres-accent font-bold text-white shadow-xs' : 'text-myres-muted hover:text-myres-ink' }}"
                            >
                                <span>Calendar</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            @if (count($availableRoomTypes) >= 2)
                <div class="no-scrollbar mt-3 flex items-center gap-1.5 overflow-x-auto border-t border-myres-border/70 pt-3 pb-0.5" role="group" aria-label="Filter by room or space type">
                    <span class="mr-1 shrink-0 font-mono text-[11px] font-bold tracking-[0.06em] text-myres-muted uppercase">Type</span>
                    <button
                        type="button"
                        wire:click="setRoomTypeFilter('all')"
                        aria-pressed="{{ $roomTypeFilter === 'all' ? 'true' : 'false' }}"
                        class="inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3.5 text-xs font-bold transition {{ $roomTypeFilter === 'all' ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                    >
                        <span>All Types</span>
                        <span class="font-mono text-[10px] opacity-80 tabular-nums">{{ count($matrix['units']) }}</span>
                    </button>
                    @foreach ($availableRoomTypes as $rTypeOpt)
                        <button
                            type="button"
                            wire:key="hourly-rt-filter-{{ $rTypeOpt['value'] }}"
                            wire:click="setRoomTypeFilter('{{ $rTypeOpt['value'] }}')"
                            aria-pressed="{{ $roomTypeFilter === $rTypeOpt['value'] ? 'true' : 'false' }}"
                            class="inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3.5 text-xs font-bold transition {{ $roomTypeFilter === $rTypeOpt['value'] ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                        >
                            <span>{{ $rTypeOpt['label'] }}</span>
                            <span class="font-mono text-[10px] opacity-80 tabular-nums">{{ $rTypeOpt['count'] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            <x-myres.section-divider class="my-4" />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-myres-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-slot-available-border bg-slot-available-bg"></span>
                        Available
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border-2 border-myres-accent-hover bg-myres-accent"></span>
                        Your Pick
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-slot-waitlist-border bg-slot-waitlist-bg"></span>
                        Booked · Join Queue / Pending Hold
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-dashed border-myres-muted/50 bg-slot-blocked-bg"></span>
                        Walk-In Blocked
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-myres-accent font-semibold">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1.5 10s3.2-5.5 8.5-5.5S18.5 10 18.5 10s-3.2 5.5-8.5 5.5S1.5 10 1.5 10Z"/>
                            <circle cx="10" cy="10" r="2.2"/>
                        </svg>
                        Somebody is viewing now
                    </span>
                </div>
                <span class="font-mono text-xs font-bold text-myres-ink tabular-nums">
                    {{ $activeDateLabel }}
                </span>
            </div>
        </div>

        {{-- Mobile / Tablet Error & Waitlist Recovery Alert (Visible < 1024px) --}}
        @if ($bookingError && ! $showMobileBookingSheet)
            <div role="alert" class="mt-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-4 py-3 text-xs font-semibold text-slot-waitlist-fg lg:hidden">
                <p>{{ $bookingError }}</p>
                @if ($collisionSlot)
                    <button
                        type="button"
                        wire:click="openWaitlistSheet({{ $collisionSlot['bookable_unit_id'] }}, '{{ $collisionSlot['start_time'] }}')"
                        class="mt-2 inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-myres-ink px-3 text-xs font-bold text-white transition hover:bg-myres-ink-deep"
                    >
                        <span>Join Waitlist for {{ $collisionSlot['unit_name'] }} ({{ $collisionSlot['time_label'] }}) →</span>
                    </button>
                @endif
            </div>
        @endif

        {{-- 2-Column Workspace --}}
        <div class="mt-6 grid grid-cols-1 gap-7 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                @if (count($visibleUnits) === 0)
                    <div class="rounded-3xl border border-dashed border-myres-border bg-myres-surface p-10 text-center">
                        <p class="text-base font-bold text-myres-ink">No active {{ strtolower($business->unitLabelPlural()) }} configured</p>
                        <p class="mt-1 text-sm text-myres-muted">Check back shortly or browse another partner business.</p>
                    </div>
                @else
                    {{-- REQ-15: Optional 1-Hour (Best Value) vs. 30-Minute Upsell Duration Selector --}}
                    @if ($anyHalfHourEnabled && $halfHourSampleUnit)
                        <div class="mb-4 flex flex-col gap-3 rounded-2xl border border-myres-border bg-myres-surface p-3.5 shadow-[var(--shadow-myres-card)] sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="text-xs font-bold text-myres-ink">Choose Booking Duration</div>
                                <p class="mt-0.5 text-[11px] text-myres-muted">
                                    Full 1-hour slots offer best value — extending a 30-min booking to a full hour caps at the standard 1-hour rate.
                                </p>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5 sm:inline-flex" role="group" aria-label="Booking duration selector">
                                <button
                                    type="button"
                                    wire:click="setDurationMode(60)"
                                    class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-xl px-3.5 text-xs font-bold transition {{ $durationMode === 60 ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent' }}"
                                >
                                    <span>1 Hour</span>
                                    @if (($halfHourSampleUnit['half_hour_savings'] ?? 0) > 0)
                                        <span class="rounded-full px-1.5 py-0.5 font-mono text-[10px] {{ $durationMode === 60 ? 'bg-white/20 text-white' : 'bg-slot-available-bg text-slot-available-fg' }}">
                                            Save ₱{{ number_format($halfHourSampleUnit['half_hour_savings'], 0) }}
                                        </span>
                                    @endif
                                </button>
                                <button
                                    type="button"
                                    wire:click="setDurationMode(30)"
                                    class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-xl px-3.5 text-xs font-bold transition {{ $durationMode === 30 ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent' }}"
                                >
                                    <span>30 Mins</span>
                                    <span class="font-mono text-[10px] opacity-85">{{ $halfHourSampleUnit['formatted_half_hour_rate'] }}</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    @if ($durationMode === 30 && $anyHalfHourEnabled)
                        @php $visibleHalfHourUnits = collect($visibleUnits)->filter(fn ($u) => ! empty($u['allow_half_hour']))->values(); @endphp
                        @if ($visibleHalfHourUnits->isEmpty())
                            <div class="rounded-3xl border border-dashed border-myres-border bg-myres-surface p-8 text-center">
                                <p class="text-sm font-bold text-myres-ink">30-minute slots are not enabled for this {{ strtolower($business->unit_label) }}.</p>
                                <p class="mt-1 text-xs text-myres-muted">Switch back to 1 Hour or choose All {{ $business->unitLabelPlural() }} to view half-hour options.</p>
                                <button type="button" wire:click="setDurationMode(60)" class="mt-3 inline-flex min-h-10 cursor-pointer items-center rounded-xl bg-myres-accent px-4 text-xs font-bold text-white">
                                    Switch to 1 Hour
                                </button>
                            </div>
                        @else
                        {{-- 30-Minute Sub-Slot Picker Grid --}}
                        <div class="space-y-4">
                            @foreach ($visibleHalfHourUnits as $unit)
                                @if (! empty($unit['allow_half_hour']))
                                    <div wire:key="half-unit-{{ $unit['id'] }}" class="rounded-3xl border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-5">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border pb-3">
                                            <div>
                                                <h3 class="font-display text-base font-bold text-myres-ink">{{ $unit['name'] }}</h3>
                                                @if (! empty($unit['room_type_badge']))
                                                    <span class="mt-1 inline-flex items-center rounded-full bg-myres-accent-soft px-2.5 py-0.5 text-[10px] font-bold text-myres-accent">
                                                        {{ $unit['room_type_badge'] }}
                                                    </span>
                                                @endif
                                                <p class="mt-0.5 text-xs text-myres-muted">
                                                    30 mins: <strong class="font-mono text-myres-ink">{{ $unit['formatted_half_hour_rate'] }}</strong> · Full 1 hr cap: <strong class="font-mono text-myres-accent">{{ $unit['formatted_rate'] }}</strong>
                                                </p>
                                            </div>
                                            <span class="rounded-full bg-myres-accent-soft px-3 py-1 font-mono text-[11px] font-bold text-myres-accent">30-Min Slots</span>
                                        </div>
                                        <div class="mt-3.5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                                            @foreach ($unit['half_hour_slots'] as $hSlot)
                                                @if ($periodFilter === 'all' || $hSlot['period'] === $periodFilter)
                                                    @php
                                                        $isSelectedHalf = in_array($hSlot['key'], $selectedSlots, true);
                                                    @endphp
                                                    @if ($hSlot['is_past'])
                                                        <div class="rounded-xl border border-myres-border/70 bg-myres-subtle/60 px-3 py-2.5 opacity-60">
                                                            <div class="font-mono text-xs font-bold text-myres-muted">{{ $hSlot['start_label'] }}</div>
                                                            <div class="text-[10px] text-myres-muted">Passed</div>
                                                        </div>
                                                    @elseif ($hSlot['status'] === 'available')
                                                        <button
                                                            type="button"
                                                            @disabled($isPaused)
                                                            wire:click="toggleSlot({{ $unit['id'] }}, '{{ $hSlot['start_time'] }}')"
                                                            class="myres-slot-tile flex min-h-16 cursor-pointer flex-col justify-between rounded-xl px-3 py-2.5 text-left disabled:cursor-not-allowed disabled:opacity-50 {{ $isSelectedHalf ? 'border-2 border-myres-accent-hover bg-myres-accent text-white' : 'border border-slot-available-border bg-slot-available-bg text-slot-available-fg hover:border-myres-accent' }}"
                                                        >
                                                            <div class="font-mono text-xs font-bold tabular-nums">{{ $hSlot['start_label'] }} – {{ $hSlot['end_label'] }}</div>
                                                            <div class="flex items-center justify-between text-[11px] font-bold">
                                                                <span>{{ $isSelectedHalf ? 'Selected' : 'Open' }}</span>
                                                                <span class="font-mono tabular-nums">{{ $hSlot['formatted_rate'] }}</span>
                                                            </div>
                                                        </button>
                                                    @else
                                                        <div class="rounded-xl border border-myres-border bg-slot-blocked-bg/70 px-3 py-2.5">
                                                            <div class="font-mono text-xs font-bold text-slot-blocked-fg">{{ $hSlot['start_label'] }} – {{ $hSlot['end_label'] }}</div>
                                                            <div class="text-[10px] font-semibold text-slot-blocked-fg">Booked</div>
                                                        </div>
                                                    @endif
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        @endif
                    @elseif ($scheduleLayout === 'timeline')
                        {{-- Multi-Unit Vertical Resource Calendar Timeline (Concept A Public Option) --}}
                        @php
                            $pubTlTimes = $timelineData['times'] ?? [];
                            $pubTlUnits = $timelineData['units'] ?? [];
                            $pubTlIndicator = $timelineData['current_time_indicator'] ?? ['show' => false, 'label' => '', 'row_offset' => 0];
                            $pubTlRowH = 50;
                            $pubTlGridH = count($pubTlTimes) * $pubTlRowH;
                            $pubTlNowTop = ($pubTlIndicator['row_offset'] ?? 0) * $pubTlRowH;
                        @endphp
                        <div class="overflow-hidden rounded-3xl border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border bg-myres-subtle/75 px-4 py-3.5 sm:px-5">
                                <div>
                                    <h2 class="font-display text-base font-bold text-myres-ink">Calendar Timeline · {{ $activeDateLabel }}</h2>
                                    <p class="text-xs text-myres-muted">Compare {{ strtolower($business->unitLabelPlural()) }} side-by-side · Tap any open hour to select</p>
                                </div>
                                <button type="button" wire:click="setScheduleLayout('chips')" class="min-h-9 cursor-pointer rounded-full border border-myres-border bg-myres-surface px-3 text-xs font-bold text-myres-charcoal hover:border-myres-accent hover:text-myres-accent">
                                    Switch to Compact Chips
                                </button>
                            </div>

                            <div class="overflow-x-auto p-3.5 sm:p-4">
                                @if (count($pubTlTimes) === 0 || count($pubTlUnits) === 0)
                                    <div class="rounded-2xl border border-dashed border-myres-border bg-myres-subtle/50 px-5 py-10 text-center">
                                        <p class="font-display text-sm font-bold text-myres-ink">No slots in this time filter</p>
                                        <p class="mt-1 text-xs text-myres-muted">Switch back to All Day to see every available hour.</p>
                                        @if ($periodFilter !== 'all')
                                            <button type="button" wire:click="setPeriodFilter('all')" class="mt-3 inline-flex min-h-10 cursor-pointer items-center rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover">
                                                Show All Day
                                            </button>
                                        @endif
                                    </div>
                                @else
                                <div class="grid gap-2.5" style="grid-template-columns: 72px repeat({{ count($pubTlUnits) }}, minmax(168px, 1fr));">
                                    <div>
                                        <div class="mb-1.5 flex h-12 items-end border-b border-myres-border pb-2 font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">
                                            Time
                                        </div>
                                        <div class="relative" style="height: {{ $pubTlGridH }}px;">
                                            @foreach ($pubTlTimes as $tDef)
                                                <div class="flex items-start justify-end pr-2 pt-1 font-mono text-[11px] font-semibold text-myres-muted tabular-nums" style="height: {{ $pubTlRowH }}px;">
                                                    {{ $tDef['start_label'] }}
                                                </div>
                                            @endforeach
                                            @if ($pubTlIndicator['show'])
                                                <div class="pointer-events-none absolute right-0.5 rounded bg-slot-danger-fg px-1.5 py-0.5 font-mono text-[10px] font-bold text-white shadow-xs" style="top: {{ max(0, $pubTlNowTop - 10) }}px;">
                                                    {{ $pubTlIndicator['label'] }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    @foreach ($pubTlUnits as $col)
                                        @php $u = $col['unit']; @endphp
                                        <div wire:key="pub-tl-col-{{ $u['id'] }}" class="min-w-0">
                                            <div class="mb-1.5 flex h-12 items-center justify-between gap-2 border-b border-myres-border px-1 pb-2">
                                                <div class="min-w-0">
                                                    <div class="truncate text-sm font-bold text-myres-ink">{{ $u['name'] }}</div>
                                                    <div class="truncate font-mono text-[10px] text-myres-muted">
                                                        {{ ! empty($u['is_consumable']) ? $u['formatted_rate_with_basis'] : "{$u['formatted_rate']} · {$u['slot_duration_minutes']}m" }}
                                                    </div>
                                                </div>
                                                <span class="shrink-0 rounded-full bg-slot-available-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-available-fg tabular-nums">
                                                    {{ $u['open_count'] }} open
                                                </span>
                                            </div>

                                            <div class="relative" style="height: {{ $pubTlGridH }}px;">
                                                @foreach ($col['segments'] as $seg)
                                                    @php
                                                        $segH = ($seg['span'] * $pubTlRowH) - 4;
                                                        $slot = $seg['slot'];
                                                    @endphp
                                                    @if ($seg['type'] === 'empty' || $slot === null)
                                                        <div class="my-[2px] rounded-xl bg-myres-subtle/40" style="height: {{ $segH }}px;"></div>
                                                    @elseif ($seg['type'] === 'booking')
                                                        @if ($slot['status'] === 'group_session')
                                                            @php $sessionSlug = $slot['active_booking']['group_session_slug'] ?? null; @endphp
                                                            @if ($sessionSlug)
                                                                <a href="{{ route('sessions.show', ['session' => $sessionSlug]) }}" class="my-[2px] flex flex-col justify-center overflow-hidden rounded-xl border border-myres-accent/40 bg-myres-accent-soft px-3 py-1.5 transition hover:border-myres-accent" style="height: {{ $segH }}px;">
                                                                    <div class="flex items-center justify-between gap-2">
                                                                        <span class="truncate text-xs font-bold text-myres-accent">{{ $business->session_label ?: 'Open Play' }}</span>
                                                                        <span class="shrink-0 font-mono text-[10px] font-bold text-myres-accent">JOIN →</span>
                                                                    </div>
                                                                    <span class="truncate text-[11px] text-myres-charcoal">{{ $seg['start_label'] }} – {{ $seg['end_label'] }}</span>
                                                                </a>
                                                            @else
                                                                <div class="my-[2px] flex flex-col justify-center overflow-hidden rounded-xl border border-myres-accent/35 bg-myres-accent-soft px-3 py-1.5" style="height: {{ $segH }}px;">
                                                                    <span class="truncate text-xs font-bold text-myres-accent">{{ $business->session_label ?: 'Open Play' }}</span>
                                                                    <span class="truncate text-[11px] text-myres-charcoal">{{ $seg['start_label'] }} – {{ $seg['end_label'] }}</span>
                                                                </div>
                                                            @endif
                                                        @elseif ($slot['status'] === 'pending_verification')
                                                            <div class="my-[2px] flex flex-col justify-center overflow-hidden rounded-xl border border-slot-waitlist-border/60 bg-slot-waitlist-bg/65 px-3 py-1.5" style="height: {{ $segH }}px;" aria-disabled="true">
                                                                <span class="truncate text-xs font-bold text-slot-waitlist-fg">Pending QR Hold</span>
                                                                <span class="truncate font-mono text-[10px] text-slot-waitlist-fg/80">{{ $seg['start_label'] }} – {{ $seg['end_label'] }}</span>
                                                            </div>
                                                        @elseif ($slot['status'] === 'booked')
                                                            <button
                                                                type="button"
                                                                @disabled($isPaused)
                                                                wire:click="openWaitlistSheet({{ $u['id'] }}, '{{ $slot['start_time'] }}')"
                                                                class="my-[2px] flex w-full cursor-pointer flex-col justify-center overflow-hidden rounded-xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3 py-1.5 text-left transition hover:border-slot-waitlist-fg disabled:cursor-not-allowed disabled:opacity-50"
                                                                style="height: {{ $segH }}px;"
                                                            >
                                                                <div class="flex items-center justify-between gap-1.5">
                                                                    <span class="truncate text-xs font-bold text-slot-waitlist-fg">Booked · Queue</span>
                                                                    <span class="shrink-0 rounded-full bg-slot-waitlist-fg/12 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg">#{{ $slot['waitlist_count'] }}</span>
                                                                </div>
                                                                <span class="truncate font-mono text-[10px] text-slot-waitlist-fg/85">{{ $seg['start_label'] }} – {{ $seg['end_label'] }}</span>
                                                            </button>
                                                        @else
                                                            <div class="my-[2px] flex flex-col justify-center overflow-hidden rounded-xl border border-dashed border-myres-muted/45 bg-slot-blocked-bg px-3 py-1.5 opacity-90" style="height: {{ $segH }}px;" aria-disabled="true">
                                                                <span class="truncate text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</span>
                                                                <span class="truncate font-mono text-[10px] text-myres-muted">{{ $seg['start_label'] }} – {{ $seg['end_label'] }}</span>
                                                            </div>
                                                        @endif
                                                    @elseif ($slot['is_past'])
                                                        <div class="my-[2px] flex items-center rounded-xl border border-myres-border/60 bg-myres-subtle/50 px-3 text-[11px] text-myres-muted opacity-60" style="height: {{ $segH }}px;" aria-disabled="true">
                                                            Passed
                                                        </div>
                                                    @else
                                                        @php
                                                            $isSelected = in_array($slot['key'], $selectedSlots, true);
                                                            $otherViewers = $viewerCounts[$slot['key']] ?? 0;
                                                        @endphp
                                                        <button
                                                            type="button"
                                                            @disabled($isPaused)
                                                            wire:key="pub-tl-slot-{{ $slot['key'] }}"
                                                            wire:click="toggleSlot({{ $u['id'] }}, '{{ $slot['start_time'] }}')"
                                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                                            class="group my-[2px] flex w-full cursor-pointer items-center justify-between gap-1.5 rounded-xl border px-3 text-left transition active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 {{ $isSelected ? 'border-2 border-myres-accent-hover bg-myres-accent text-white shadow-xs' : 'border-dashed border-myres-border bg-myres-surface hover:border-slot-available-border hover:bg-slot-available-bg/55' }}"
                                                            style="height: {{ $segH }}px;"
                                                        >
                                                            <span class="truncate text-xs font-semibold {{ $isSelected ? 'text-white' : 'text-myres-muted group-hover:text-slot-available-fg' }}">
                                                                @if ($isSelected)
                                                                    ✓ Your Pick
                                                                @elseif ($otherViewers > 0)
                                                                    <span class="text-myres-accent">{{ $otherViewers > 1 ? "{$otherViewers} viewing" : 'Viewing now' }}</span>
                                                                @elseif ($slot['waitlist_count'] > 0)
                                                                    Open · Q:{{ $slot['waitlist_count'] }}
                                                                @else
                                                                    Open
                                                                @endif
                                                            </span>
                                                            <span class="shrink-0 font-mono text-[11px] font-bold tabular-nums {{ $isSelected ? 'text-white' : 'text-slot-available-fg opacity-0 transition group-hover:opacity-100' }}">
                                                                {{ $isSelected ? $slot['formatted_rate'] : '+ '.$slot['formatted_rate'] }}
                                                            </span>
                                                        </button>
                                                    @endif
                                                @endforeach

                                                @if ($pubTlIndicator['show'])
                                                    <div class="pointer-events-none absolute left-0 right-0 z-10 flex items-center" style="top: {{ $pubTlNowTop }}px;">
                                                        <span class="h-2 w-2 -ml-1 rounded-full bg-slot-danger-fg"></span>
                                                        <div class="h-[2px] flex-1 bg-slot-danger-fg"></div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>

                    @else
                        {{-- Concept B: Compact Time-Period Chip Matrix (Responsive Across Mobile, Tablet & Desktop) --}}
                        @php
                            $publicPeriods = [
                                ['key' => 'morning', 'label' => 'Morning'],
                                ['key' => 'afternoon', 'label' => 'Afternoon'],
                                ['key' => 'evening', 'label' => 'Evening'],
                            ];
                            $visibleTimesCol = collect($visibleTimes);
                        @endphp
                        @if ($visibleTimesCol->isEmpty())
                            <div class="rounded-3xl border border-dashed border-myres-border bg-myres-surface px-6 py-10 text-center shadow-[var(--shadow-myres-card)]">
                                <p class="font-display text-sm font-bold text-myres-ink">No slots in this time filter</p>
                                <p class="mt-1 text-xs text-myres-muted">Switch back to All Day to browse every open hour.</p>
                                @if ($periodFilter !== 'all')
                                    <button type="button" wire:click="setPeriodFilter('all')" class="mt-3 inline-flex min-h-10 cursor-pointer items-center rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover">
                                        Show All Day
                                    </button>
                                @endif
                            </div>
                        @else
                        <div class="space-y-4">
                            @foreach ($visibleUnits as $unit)
                                <div wire:key="chips-unit-{{ $unit['id'] }}" class="overflow-hidden rounded-3xl border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3.5">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h2 class="font-display text-lg font-bold tracking-tight text-myres-ink">{{ $unit['name'] }}</h2>
                                                @if (! empty($unit['room_type_badge']))
                                                    <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2.5 py-0.5 text-[10px] font-bold text-myres-accent">
                                                        {{ $unit['room_type_badge'] }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="mt-0.5 text-xs text-myres-muted">
                                                @if (! empty($unit['is_consumable']))
                                                    <span class="font-semibold text-slot-available-fg">{{ $unit['formatted_rate_with_basis'] }}</span>
                                                @else
                                                    {{ $unit['formatted_rate'] }} · {{ $unit['slot_duration_minutes'] }} min slots
                                                @endif
                                                @if ($unit['description'])
                                                    · {{ $unit['description'] }}
                                                @endif
                                            </p>
                                        </div>
                                        <span class="shrink-0 rounded-full px-3 py-1 font-mono text-xs font-bold tabular-nums {{ $unit['open_count'] > 0 ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}">
                                            {{ $unit['open_count'] }} open
                                        </span>
                                    </div>

                                    <x-myres.section-divider class="mb-4" />

                                    <div class="space-y-4">
                                        @foreach ($publicPeriods as $pGroup)
                                            @php
                                                $periodTimes = $visibleTimesCol->where('period', $pGroup['key'])->values();
                                            @endphp
                                            @if ($periodTimes->isNotEmpty())
                                                @php
                                                    $groupRangeLabel = $periodTimes->first()['start_label'].' – '.$periodTimes->last()['end_label'];
                                                    $groupOpenCount = $periodTimes->filter(function ($tDef) use ($unit) {
                                                        $s = $unit['slots'][$tDef['start_time']] ?? null;

                                                        return $s !== null && ! $s['is_past'] && $s['status'] === 'available';
                                                    })->count();
                                                @endphp
                                                <div wire:key="chips-group-{{ $unit['id'] }}-{{ $pGroup['key'] }}" class="space-y-2">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <div class="flex items-center gap-2">
                                                            <h3 class="text-xs font-bold tracking-wide text-myres-ink uppercase">{{ $pGroup['label'] }}</h3>
                                                            <span class="font-mono text-[11px] text-myres-muted">{{ $groupRangeLabel }}</span>
                                                        </div>
                                                        <span class="font-mono text-[11px] font-semibold tabular-nums {{ $groupOpenCount > 0 ? 'text-slot-available-fg' : 'text-myres-muted' }}">
                                                            {{ $groupOpenCount }} open
                                                        </span>
                                                    </div>

                                                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4">
                                                        @foreach ($periodTimes as $timeDef)
                                                            @php
                                                                $slot = $unit['slots'][$timeDef['start_time']] ?? null;
                                                                $isSelected = $slot !== null && in_array($slot['key'], $selectedSlots, true);
                                                                $otherViewers = $slot !== null ? ($viewerCounts[$slot['key']] ?? 0) : 0;
                                                            @endphp
                                                            @if ($slot !== null)
                                                                @if ($slot['is_past'])
                                                                    <div wire:key="chip-{{ $slot['key'] }}" class="flex min-h-[64px] flex-col justify-between rounded-2xl border border-myres-border/70 bg-myres-subtle/50 px-3 py-2.5 opacity-55" aria-disabled="true">
                                                                        <span class="font-mono text-xs font-bold text-myres-muted tabular-nums">{{ $slot['start_label'] }}</span>
                                                                        <span class="text-[11px] font-medium text-myres-muted">Passed</span>
                                                                    </div>
                                                                @elseif ($slot['status'] === 'available')
                                                                    <button
                                                                        type="button"
                                                                        @disabled($isPaused)
                                                                        wire:key="chip-{{ $slot['key'] }}"
                                                                        wire:click="toggleSlot({{ $unit['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                                                        class="group flex min-h-[64px] cursor-pointer flex-col justify-between rounded-2xl px-3 py-2.5 text-left transition duration-200 ease-[var(--ease-onda)] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 {{ $isSelected ? 'border-2 border-myres-accent-hover bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle/60 hover:border-myres-accent hover:bg-myres-accent-soft' }}"
                                                                    >
                                                                        <div class="flex w-full items-center justify-between gap-1.5">
                                                                            <span class="inline-flex items-center gap-1.5 font-mono text-xs font-bold tabular-nums {{ $isSelected ? 'text-white' : 'text-myres-ink' }}">
                                                                                @if (! $isSelected)
                                                                                    <span class="h-2 w-2 shrink-0 rounded-full bg-slot-available-border" aria-hidden="true"></span>
                                                                                @endif
                                                                                {{ $slot['start_label'] }}
                                                                            </span>
                                                                            <span class="font-mono text-[11px] font-bold tabular-nums {{ $isSelected ? 'text-white' : 'text-slot-available-fg' }}">
                                                                                {{ $isSelected ? '✓' : $slot['formatted_rate'] }}
                                                                            </span>
                                                                        </div>
                                                                        <div class="mt-1 flex w-full items-center justify-between gap-1 text-[11px]">
                                                                            @if ($isSelected)
                                                                                <span class="font-semibold text-white/95">Your Pick · {{ $slot['formatted_rate'] }}</span>
                                                                            @elseif ($otherViewers > 0)
                                                                                <span class="inline-flex items-center gap-1 font-bold text-myres-accent">
                                                                                    <svg class="h-3 w-3 animate-pulse" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                                        <path d="M1.5 10s3.2-5.5 8.5-5.5S18.5 10 18.5 10s-3.2 5.5-8.5 5.5S1.5 10 1.5 10Z"/>
                                                                                        <circle cx="10" cy="10" r="2.2"/>
                                                                                    </svg>
                                                                                    <span>{{ $otherViewers > 1 ? "{$otherViewers} viewing" : 'Viewing now' }}</span>
                                                                                </span>
                                                                            @elseif ($slot['waitlist_count'] > 0)
                                                                                <span class="font-semibold text-slot-waitlist-fg">{{ $slot['waitlist_count'] }} in waitlist</span>
                                                                            @else
                                                                                <span class="text-myres-muted group-hover:text-myres-accent">Available</span>
                                                                            @endif
                                                                        </div>
                                                                    </button>
                                                                @elseif ($slot['status'] === 'group_session')
                                                                    @php $sessionSlug = $slot['active_booking']['group_session_slug'] ?? null; @endphp
                                                                    @if ($sessionSlug)
                                                                        <a
                                                                            wire:key="chip-{{ $slot['key'] }}"
                                                                            href="{{ route('sessions.show', ['session' => $sessionSlug]) }}"
                                                                            class="flex min-h-[64px] flex-col justify-between rounded-2xl border border-myres-accent/40 bg-myres-accent-soft px-3 py-2.5 text-left transition hover:border-myres-accent"
                                                                        >
                                                                            <div class="flex items-center justify-between gap-1">
                                                                                <span class="font-mono text-xs font-bold text-myres-accent tabular-nums">{{ $slot['start_label'] }}</span>
                                                                                <span class="font-mono text-[10px] font-bold text-myres-accent">JOIN →</span>
                                                                            </div>
                                                                            <span class="truncate text-[11px] font-semibold text-myres-charcoal">{{ $business->session_label ?: 'Open Play' }}</span>
                                                                        </a>
                                                                    @else
                                                                        <div wire:key="chip-{{ $slot['key'] }}" class="flex min-h-[64px] flex-col justify-between rounded-2xl border border-myres-accent/35 bg-myres-accent-soft px-3 py-2.5">
                                                                            <span class="font-mono text-xs font-bold text-myres-accent tabular-nums">{{ $slot['start_label'] }}</span>
                                                                            <span class="truncate text-[11px] font-semibold text-myres-charcoal">{{ $business->session_label ?: 'Open Play' }}</span>
                                                                        </div>
                                                                    @endif
                                                                @elseif ($slot['status'] === 'pending_verification')
                                                                    <div wire:key="chip-{{ $slot['key'] }}" class="flex min-h-[64px] flex-col justify-between rounded-2xl border border-slot-waitlist-border/60 bg-slot-waitlist-bg/65 px-3 py-2.5" aria-disabled="true">
                                                                        <div class="flex items-center justify-between gap-1">
                                                                            <span class="font-mono text-xs font-bold text-slot-waitlist-fg tabular-nums">{{ $slot['start_label'] }}</span>
                                                                            <span class="h-2 w-2 rounded-full bg-slot-waitlist-border"></span>
                                                                        </div>
                                                                        <span class="text-[11px] font-semibold text-slot-waitlist-fg">Pending Hold</span>
                                                                    </div>
                                                                @elseif ($slot['status'] === 'booked')
                                                                    <button
                                                                        type="button"
                                                                        @disabled($isPaused)
                                                                        wire:key="chip-{{ $slot['key'] }}"
                                                                        wire:click="openWaitlistSheet({{ $unit['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                                        class="flex min-h-[64px] cursor-pointer flex-col justify-between rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3 py-2.5 text-left transition hover:border-slot-waitlist-fg active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
                                                                    >
                                                                        <div class="flex w-full items-center justify-between gap-1">
                                                                            <span class="font-mono text-xs font-bold text-myres-charcoal tabular-nums">{{ $slot['start_label'] }}</span>
                                                                            <span class="rounded-full bg-slot-waitlist-fg/12 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">#{{ $slot['waitlist_count'] }}</span>
                                                                        </div>
                                                                        <span class="text-[11px] font-bold text-slot-waitlist-fg">Join Queue</span>
                                                                    </button>
                                                                @else
                                                                    <div wire:key="chip-{{ $slot['key'] }}" class="flex min-h-[64px] flex-col justify-between rounded-2xl border border-dashed border-myres-muted/45 bg-slot-blocked-bg px-3 py-2.5 opacity-90" aria-disabled="true">
                                                                        <span class="font-mono text-xs font-bold text-slot-blocked-fg tabular-nums">{{ $slot['start_label'] }}</span>
                                                                        <span class="text-[11px] font-medium text-myres-muted">Walk-In Block</span>
                                                                    </div>
                                                                @endif
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @endif
                    @endif
                @endif

                {{-- Business Rules Card --}}
                <div class="rounded-3xl border border-myres-border bg-myres-surface p-6">
                    <h3 class="text-sm font-bold text-myres-ink">Booking Rules &amp; Payment Policy</h3>
                    <ul class="mt-3 space-y-2 text-xs leading-relaxed text-myres-muted">
                        @if (count($rulesLines) > 0)
                            @foreach ($rulesLines as $line)
                                <li wire:key="rule-{{ $loop->index }}">• {{ ltrim($line, "•- ") }}</li>
                            @endforeach
                        @else
                            <li>• Maximum {{ $business->max_daily_hours_per_customer }} active/waitlisted slots per mobile number per day.</li>
                            <li>• Present your Digital QR Pass at the reception desk upon arrival.</li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- Right: Sticky Booking Rail (Desktop) --}}
            <aside class="hidden lg:col-span-4 lg:block">
                <div class="sticky top-24 rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
                    <div class="flex items-center justify-between pb-4">
                        <h2 class="text-lg font-bold tracking-tight text-myres-ink">
                            {{ $isFreeSelection ? 'Reserve Free Slot' : 'Hold & Pay Direct' }}
                        </h2>
                        <span class="rounded-full px-3 py-1 font-mono text-xs font-bold tabular-nums {{ $selectedHoursValue >= $business->max_daily_hours_per_customer ? 'bg-myres-accent text-white' : 'bg-myres-subtle text-myres-ink ring-1 ring-myres-border' }}">
                            {{ $selectedHoursLabel }} / {{ $business->max_daily_hours_per_customer }} hrs
                        </span>
                    </div>

                    <x-myres.section-divider class="mb-4" />

                    @if ($bookingError)
                        <div role="alert" class="mb-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-3 text-xs font-semibold text-slot-waitlist-fg">
                            <p>{{ $bookingError }}</p>
                            @if ($collisionSlot)
                                <button
                                    type="button"
                                    wire:click="openWaitlistSheet({{ $collisionSlot['bookable_unit_id'] }}, '{{ $collisionSlot['start_time'] }}')"
                                    class="mt-2 inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-myres-ink px-3 text-xs font-bold text-white transition hover:bg-myres-ink-deep"
                                >
                                    <span>Join Waitlist for {{ $collisionSlot['unit_name'] }} ({{ $collisionSlot['time_label'] }}) →</span>
                                </button>
                            @endif
                        </div>
                    @endif

                    {{-- Multi-Slot Summary --}}
                    <div class="space-y-2">
                        @if (count($selectedDetails) === 0)
                            <div class="rounded-2xl border border-dashed border-myres-border bg-myres-subtle px-4 py-5 text-center text-xs text-myres-muted">
                                Select up to {{ $business->max_daily_hours_per_customer }} hrs of <strong class="font-semibold text-slot-available-fg">Available</strong> slots to reserve.
                            </div>
                        @else
                            @foreach ($selectedDetails as $item)
                                <div wire:key="picked-{{ $item['key'] }}" class="flex items-center justify-between gap-2 rounded-xl border border-myres-accent/25 bg-myres-accent-soft px-3.5 py-2.5 text-xs">
                                    <div>
                                        <div class="font-bold text-myres-ink">{{ $item['unit_name'] }} · {{ $item['formatted_rate'] }}</div>
                                        <div class="font-mono text-[11px] font-semibold text-myres-accent tabular-nums">{{ $item['time_range'] }}</div>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="removeSelectedSlot('{{ $item['key'] }}')"
                                        aria-label="Remove {{ $item['unit_name'] }} {{ $item['time_range'] }}"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-myres-accent/25 bg-myres-surface text-myres-ink transition hover:bg-myres-accent hover:text-white"
                                    >
                                        ×
                                    </button>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between rounded-xl bg-myres-subtle px-3.5 py-2 text-xs font-bold text-myres-ink">
                                <span>{{ $isFreeSelection ? 'Total Due' : ($selectedConsumableCredit > 0 ? 'Consumable Deposit (Direct to Owner)' : 'Total Due (Direct to Owner)') }}</span>
                                <span class="font-mono text-sm tabular-nums">{{ $isFreeSelection ? 'Free' : '₱'.number_format($selectedTotalAmount, 0) }}</span>
                            </div>
                            @if ($selectedConsumableCredit > 0)
                                <div class="rounded-xl border border-slot-available-border/50 bg-slot-available-bg/70 px-3.5 py-2.5 text-[11px] leading-relaxed text-slot-available-fg">
                                    <strong class="font-bold">100% Consumable Credit (₱{{ number_format($selectedConsumableCredit, 0) }}):</strong> Credited toward coffee, snacks &amp; orders on-site. If your bill is ₱{{ number_format($selectedConsumableCredit + 150, 0) }}, you only pay the ₱150 remaining balance.
                                </div>
                            @endif
                        @endif
                    </div>

                    <form wire:submit="confirmBooking" class="mt-5 space-y-3.5">
                        <div>
                            <label for="desktop-customer-name" class="block text-xs font-semibold text-myres-charcoal">Your Name</label>
                            <input
                                id="desktop-customer-name"
                                type="text"
                                minlength="2"
                                maxlength="100"
                                wire:model="customerName"
                                required
                                placeholder="e.g. Camille Mendoza"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('customerName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="desktop-customer-phone" class="block text-xs font-semibold text-myres-charcoal">Mobile Number</label>
                            <input
                                id="desktop-customer-phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="09[0-9]{9}"
                                minlength="11"
                                maxlength="20"
                                data-digits-only
                                data-ph-mobile
                                wire:model="customerPhone"
                                required
                                title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09175550194)"
                                placeholder="09175550194"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('customerPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        @if (! $isFreeSelection && count($acceptedMethods) > 0)
                            <div>
                                <span class="block text-xs font-semibold text-myres-charcoal">Payment Method (Direct to Business)</span>
                                <div class="mt-1.5 grid gap-1.5 {{ count($acceptedMethods) === 1 ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2' }}">
                                    @foreach ($acceptedMethods as $method)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 text-xs font-semibold transition {{ $paymentMethod === $method->value ? 'border-myres-accent bg-myres-accent-soft text-myres-accent font-bold' : 'border-myres-border bg-myres-subtle text-myres-charcoal' }}">
                                            <input type="radio" name="desktop_payment_method" wire:model.live="paymentMethod" value="{{ $method->value }}" class="accent-myres-accent">
                                            <span>{{ $method->shortLabel() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @if ($selectedPaymentAccount && ($selectedPaymentAccount['account_name'] || $selectedPaymentAccount['account_number']))
                                    <div class="mt-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5">
                                        <div class="text-[11px] font-semibold text-myres-muted">
                                            Send {{ $selectedPaymentAccount['channel_label'] }} Payment To
                                        </div>
                                        @if ($selectedPaymentAccount['account_name'])
                                            <div class="mt-0.5 text-sm font-bold text-myres-ink">
                                                {{ $selectedPaymentAccount['account_name'] }}
                                            </div>
                                        @endif
                                        @if ($selectedPaymentAccount['account_number'])
                                            <div class="mt-1 flex items-center justify-between gap-2">
                                                <div class="font-mono text-sm font-bold tracking-wide text-myres-accent tabular-nums">
                                                    {{ $selectedPaymentAccount['account_number'] }}
                                                </div>
                                                <button
                                                    type="button"
                                                    data-copy-text="{{ $selectedPaymentAccount['account_number'] }}"
                                                    data-copy-message="Account number copied!"
                                                    class="inline-flex min-h-8 shrink-0 cursor-pointer items-center rounded-lg border border-myres-border bg-myres-surface px-2.5 text-[11px] font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent"
                                                >
                                                    Copy
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="rounded-2xl border border-slot-waitlist-border/50 bg-slot-waitlist-bg/65 p-3 text-[11px] leading-relaxed text-slot-waitlist-fg">
                                @if ($isAutoConfirmMode)
                                    Your slot will be held for <strong>{{ $business->payment_hold_minutes }} minutes</strong>. On the next screen, pay via your chosen channel and upload your <strong>receipt screenshot</strong> to instantly unlock your Check-In QR (verified on-site).
                                @else
                                    Your slot will be held for <strong>{{ $business->payment_hold_minutes }} minutes</strong>. On the next screen, pay via your chosen channel and upload your <strong>receipt screenshot</strong> for owner/staff verification.
                                @endif
                            </div>
                        @elseif ($isFreeSelection)
                            <div class="rounded-2xl border border-slot-available-border/50 bg-slot-available-bg/70 p-3 text-[11px] leading-relaxed text-slot-available-fg">
                                This is a <strong>Free (₱0)</strong> reservation — your Check-In QR unlocks immediately with no receipt upload required.
                            </div>
                        @endif

                        <x-myres.button
                            type="submit"
                            variant="primary"
                            :arrow="true"
                            class="w-full justify-between"
                            :disabled="count($selectedSlots) === 0 || $bookingBlocked"
                            wire:loading.attr="disabled"
                            wire:target="confirmBooking"
                        >
                            <span wire:loading.remove wire:target="confirmBooking">
                                {{ $isFreeSelection ? 'Confirm Free Reservation' : 'Hold Slot & Proceed to Pay' }}
                            </span>
                            <span wire:loading wire:target="confirmBooking">Locking Slot...</span>
                        </x-myres.button>
                    </form>
                </div>
            </aside>
        </div>
        @else
            {{-- =============================================================
                 LODGING / STAY BOOKING INTERFACE (Short-Time, Per-Day, Monthly)
            ============================================================== --}}
            <div id="booking-slot-matrix" class="scroll-mt-24 grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="space-y-5 lg:col-span-8">
                    {{-- Stay Schedule Controls --}}
                    <div class="rounded-2xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-myres-accent uppercase">
                                    {{ match ($activeBookingMode) {
                                        'short_time' => 'Short-Time Stay Packages',
                                        'per_day' => 'Per Day / Overnight Stays',
                                        default => 'Monthly Room & Unit Stays',
                                    } }}
                                </span>
                                <h2 class="mt-1 text-lg font-bold text-myres-ink">Choose Your Stay Dates</h2>
                            </div>
                            <span class="rounded-full bg-myres-subtle px-3 py-1 font-mono text-[11px] font-semibold text-myres-muted">
                                Check-in {{ $business->formattedCheckInTime() }} · Out {{ $business->formattedCheckOutTime() }}
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @if ($activeBookingMode === 'short_time')
                                <div>
                                    <label for="st-date" class="block text-xs font-semibold text-myres-charcoal">Check-In Date</label>
                                    <input id="st-date" type="date" wire:model.live="stayCheckInDate" min="{{ $minDate }}" max="{{ $maxDate }}" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-bold text-myres-ink">
                                </div>
                                <div>
                                    <label for="st-time" class="block text-xs font-semibold text-myres-charcoal">Check-In Time (24-Hr Supported)</label>
                                    <select id="st-time" wire:model.live="shortTimeStart" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-bold text-myres-ink">
                                        @foreach ($shortTimeOptions as $stOpt)
                                            <option value="{{ $stOpt['value'] }}">{{ $stOpt['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif ($activeBookingMode === 'per_day')
                                <div>
                                    <label for="pd-in" class="block text-xs font-semibold text-myres-charcoal">Check-In Date</label>
                                    <input id="pd-in" type="date" wire:model.live="stayCheckInDate" min="{{ $minDate }}" max="{{ $maxDate }}" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-bold text-myres-ink">
                                </div>
                                <div>
                                    <label for="pd-out" class="block text-xs font-semibold text-myres-charcoal">Check-Out Date ({{ $stayNights }} {{ $stayNights === 1 ? 'night' : 'nights' }})</label>
                                    <input id="pd-out" type="date" wire:model.live="stayCheckOutDate" min="{{ \Carbon\CarbonImmutable::parse($stayCheckInDate)->addDay()->toDateString() }}" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-bold text-myres-ink">
                                </div>
                            @else
                                <div>
                                    <label for="pm-in" class="block text-xs font-semibold text-myres-charcoal">Move-In Date</label>
                                    <input id="pm-in" type="date" wire:model.live="stayCheckInDate" min="{{ $minDate }}" max="{{ $maxDate }}" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-bold text-myres-ink">
                                </div>
                                <div>
                                    <label for="pm-months" class="block text-xs font-semibold text-myres-charcoal">Duration</label>
                                    <select id="pm-months" wire:model.live="stayMonths" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-bold text-myres-ink">
                                        @for ($m = 1; $m <= 12; $m++)
                                            <option value="{{ $m }}">{{ $m }} {{ $m === 1 ? 'Month' : 'Months' }}</option>
                                        @endfor
                                    </select>
                                </div>
                            @endif
                        </div>

                        <p class="mt-3 font-mono text-xs font-semibold text-myres-muted">{{ $stayWindowLabel }}</p>

                        @if (count($availableRoomTypes) >= 2)
                            @php $totalStayTypeCount = array_sum(array_column($availableRoomTypes, 'count')); @endphp
                            <div class="no-scrollbar mt-4 flex items-center gap-1.5 overflow-x-auto border-t border-myres-border/70 pt-3 pb-0.5" role="group" aria-label="Filter stays by room or space type">
                                <span class="mr-1 shrink-0 font-mono text-[11px] font-bold tracking-[0.06em] text-myres-muted uppercase">Type</span>
                                <button
                                    type="button"
                                    wire:click="setRoomTypeFilter('all')"
                                    aria-pressed="{{ $roomTypeFilter === 'all' ? 'true' : 'false' }}"
                                    class="inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3.5 text-xs font-bold transition {{ $roomTypeFilter === 'all' ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                                >
                                    <span>All Types</span>
                                    <span class="font-mono text-[10px] opacity-80 tabular-nums">{{ $totalStayTypeCount }}</span>
                                </button>
                                @foreach ($availableRoomTypes as $rTypeOpt)
                                    <button
                                        type="button"
                                        wire:key="stay-rt-filter-{{ $rTypeOpt['value'] }}"
                                        wire:click="setRoomTypeFilter('{{ $rTypeOpt['value'] }}')"
                                        aria-pressed="{{ $roomTypeFilter === $rTypeOpt['value'] ? 'true' : 'false' }}"
                                        class="inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3.5 text-xs font-bold transition {{ $roomTypeFilter === $rTypeOpt['value'] ? 'bg-myres-accent text-white shadow-xs' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                                    >
                                        <span>{{ $rTypeOpt['label'] }}</span>
                                        <span class="font-mono text-[10px] opacity-80 tabular-nums">{{ $rTypeOpt['count'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Available Rooms / Units List --}}
                    <div class="space-y-3">
                        @forelse ($stayUnits as $sUnit)
                            @php $isPickedUnit = $selectedStayUnitId === $sUnit['id']; @endphp
                            <div wire:key="stay-unit-{{ $activeBookingMode }}-{{ $sUnit['id'] }}" class="rounded-2xl border p-5 transition {{ $isPickedUnit ? 'border-myres-accent bg-myres-accent-soft/40 ring-1 ring-myres-accent' : 'border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]' }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-base font-bold text-myres-ink">{{ $sUnit['name'] }}</h3>
                                            @if (! empty($sUnit['room_type_badge']))
                                                <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 text-[11px] font-bold text-myres-accent">{{ $sUnit['room_type_badge'] }}</span>
                                            @else
                                                <span class="rounded-full bg-myres-subtle px-2.5 py-0.5 font-mono text-[11px] font-semibold text-myres-muted">Up to {{ $sUnit['capacity'] }} guests</span>
                                            @endif
                                            @if ($sUnit['available'])
                                                <x-myres.status-pill variant="confirmed">Available</x-myres.status-pill>
                                            @else
                                                <x-myres.status-pill variant="cancelled">Occupied</x-myres.status-pill>
                                            @endif
                                        </div>
                                        @if (! empty($sUnit['description']))
                                            <p class="mt-1 text-xs text-myres-muted">{{ $sUnit['description'] }}</p>
                                        @endif
                                    </div>

                                    @if ($activeBookingMode !== 'short_time')
                                        @php
                                            $mult = $activeBookingMode === 'per_day' ? $stayNights : $stayMonths;
                                            $stayCost = round(((float) $sUnit['rate']) * $mult, 2);
                                        @endphp
                                        <div class="text-right">
                                            <div class="font-mono text-lg font-bold text-myres-ink tabular-nums">
                                                {{ $stayCost <= 0 ? 'Free' : '₱'.number_format($stayCost, 0) }}
                                            </div>
                                            <div class="font-mono text-[11px] text-myres-muted tabular-nums">
                                                {{ $sUnit['formatted_rate'] }}{{ $activeBookingMode === 'per_day' ? '/night' : '/month' }}
                                            </div>
                                            <button
                                                type="button"
                                                wire:click="selectStayUnit({{ $sUnit['id'] }})"
                                                @disabled(! $sUnit['available'] || $isPaused)
                                                class="mt-2 inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl px-4 text-xs font-bold transition {{ $isPickedUnit ? 'bg-myres-ink text-white' : 'bg-myres-accent text-white hover:bg-myres-accent-hover' }} disabled:cursor-not-allowed disabled:opacity-45"
                                            >
                                                {{ $isPickedUnit ? 'Selected ✓' : ($sUnit['available'] ? 'Select '.$business->unit_label : 'Unavailable') }}
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                @if ($activeBookingMode === 'short_time')
                                    <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        @foreach ($sUnit['packages'] as $pkg)
                                            @php $isPickedPkg = $isPickedUnit && $selectedPackageId === $pkg['id']; @endphp
                                            <button
                                                type="button"
                                                wire:key="stay-pkg-{{ $pkg['id'] }}"
                                                wire:click="selectStayUnit({{ $sUnit['id'] }}, {{ $pkg['id'] }})"
                                                @disabled(! $pkg['available'] || $isPaused)
                                                class="flex min-h-14 cursor-pointer items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-left transition {{ $isPickedPkg ? 'border-myres-accent bg-myres-accent text-white' : ($pkg['available'] ? 'border-slot-available-border/60 bg-slot-available-bg/60 text-myres-ink hover:border-myres-accent' : 'border-myres-border bg-myres-subtle text-myres-muted opacity-55') }} disabled:cursor-not-allowed"
                                            >
                                                <div>
                                                    <div class="text-xs font-bold">{{ $pkg['label'] }}</div>
                                                    <div class="font-mono text-[11px] {{ $isPickedPkg ? 'text-white/85' : 'text-myres-muted' }}">
                                                        Out {{ $pkg['check_out_label'] }}@if ($pkg['is_cross_midnight']) (Next day)@endif
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <div class="font-mono text-sm font-bold tabular-nums">{{ $pkg['formatted_price'] }}</div>
                                                    <div class="text-[10px] font-semibold {{ $isPickedPkg ? 'text-white/90' : ($pkg['available'] ? 'text-slot-available-fg' : 'text-slot-danger-fg') }}">
                                                        {{ $isPickedPkg ? 'Selected' : ($pkg['available'] ? 'Available' : 'Occupied') }}
                                                    </div>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-myres-border bg-myres-surface p-8 text-center text-xs text-myres-muted">
                                No {{ strtolower($business->unitLabelPlural()) }} are configured for this booking mode yet.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Sticky Stay Checkout Rail --}}
                <aside id="stay-checkout-rail" class="scroll-mt-24 lg:col-span-4">
                    <div class="sticky top-24 rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
                        <h2 class="text-lg font-bold tracking-tight text-myres-ink">
                            {{ ($staySelectedSummary['is_free'] ?? false) ? 'Confirm Free Stay' : 'Hold & Pay Direct' }}
                        </h2>
                        <x-myres.section-divider class="my-4" />

                        @if ($bookingError)
                            <div role="alert" class="mb-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-3 text-xs font-semibold text-slot-waitlist-fg">
                                {{ $bookingError }}
                            </div>
                        @endif

                        @if ($staySelectedSummary)
                            <div class="space-y-2 rounded-2xl border border-myres-accent/25 bg-myres-accent-soft p-3.5 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-myres-ink">{{ $staySelectedSummary['unit_name'] }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] font-semibold text-myres-accent">{{ $staySelectedSummary['detail'] }}</div>
                                        @if (! empty($staySelectedSummary['breakdown']))
                                            <div class="mt-0.5 font-mono text-[11px] text-myres-muted">{{ $staySelectedSummary['breakdown'] }}</div>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="clearStaySelection" aria-label="Clear selection" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-myres-accent/25 bg-myres-surface font-bold text-myres-ink">×</button>
                                </div>
                                <div class="flex items-center justify-between border-t border-myres-accent/20 pt-2 font-bold text-myres-ink">
                                    <span>Total Due (Direct to Owner)</span>
                                    <span class="font-mono text-sm tabular-nums">{{ $staySelectedSummary['formatted_total'] }}</span>
                                </div>
                            </div>
                        @else
                            <div class="rounded-2xl border border-dashed border-myres-border bg-myres-subtle px-4 py-5 text-center text-xs text-myres-muted">
                                Pick an <strong class="font-semibold text-slot-available-fg">Available</strong> {{ strtolower($business->unit_label) }} to hold your stay.
                            </div>
                        @endif

                        <form wire:submit="confirmStayBooking" class="mt-5 space-y-3.5">
                            <div>
                                <label for="stay-customer-name" class="block text-xs font-semibold text-myres-charcoal">Full Name</label>
                                <input id="stay-customer-name" type="text" minlength="2" maxlength="100" wire:model="customerName" required placeholder="e.g. Juan Dela Cruz" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                                @error('customerName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="stay-customer-phone" class="block text-xs font-semibold text-myres-charcoal">Mobile Number</label>
                                <input id="stay-customer-phone" type="tel" inputmode="numeric" pattern="09[0-9]{9}" minlength="11" maxlength="20" data-digits-only data-ph-mobile wire:model="customerPhone" required title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09175550194)" placeholder="09175550194" class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm">
                                @error('customerPhone') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>

                            @if (! ($staySelectedSummary['is_free'] ?? false) && count($acceptedMethods) > 0)
                                <div>
                                    <span class="block text-xs font-semibold text-myres-charcoal">Direct Payment Channel</span>
                                    <div class="mt-1.5 grid grid-cols-2 gap-2">
                                        @foreach ($acceptedMethods as $mCase)
                                            <label wire:key="stay-pm-{{ $mCase->value }}" class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border px-3 text-xs font-bold transition {{ $paymentMethod === $mCase->value ? 'border-myres-accent bg-myres-accent text-white' : 'border-myres-border bg-myres-subtle text-myres-charcoal' }}">
                                                <input type="radio" name="stay_payment_method" wire:model.live="paymentMethod" value="{{ $mCase->value }}" class="sr-only">
                                                <span>{{ $mCase->shortLabel() }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @if ($selectedPaymentAccount && ($selectedPaymentAccount['account_name'] || $selectedPaymentAccount['account_number']))
                                        <div class="mt-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5">
                                            <div class="text-[11px] font-semibold text-myres-muted">
                                                Send {{ $selectedPaymentAccount['channel_label'] }} Payment To
                                            </div>
                                            @if ($selectedPaymentAccount['account_name'])
                                                <div class="mt-0.5 text-sm font-bold text-myres-ink">
                                                    {{ $selectedPaymentAccount['account_name'] }}
                                                </div>
                                            @endif
                                            @if ($selectedPaymentAccount['account_number'])
                                                <div class="mt-1 flex items-center justify-between gap-2">
                                                    <div class="font-mono text-sm font-bold tracking-wide text-myres-accent tabular-nums">
                                                        {{ $selectedPaymentAccount['account_number'] }}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        data-copy-text="{{ $selectedPaymentAccount['account_number'] }}"
                                                        data-copy-message="Account number copied!"
                                                        class="inline-flex min-h-8 shrink-0 cursor-pointer items-center rounded-lg border border-myres-border bg-myres-surface px-2.5 text-[11px] font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent"
                                                    >
                                                        Copy
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="rounded-2xl border border-slot-waitlist-border/50 bg-slot-waitlist-bg/65 p-3 text-[11px] leading-relaxed text-slot-waitlist-fg">
                                    @if ($isAutoConfirmMode)
                                        Your stay will be held for <strong>{{ $business->payment_hold_minutes }} minutes</strong>. On the next screen, pay via your chosen channel and upload your <strong>receipt screenshot</strong> to unlock your Check-In QR immediately.
                                    @else
                                        Your stay will be held for <strong>{{ $business->payment_hold_minutes }} minutes</strong>. On the next screen, pay via your chosen channel and upload your <strong>receipt screenshot</strong> for owner/staff verification.
                                    @endif
                                </div>
                            @elseif ($staySelectedSummary && ($staySelectedSummary['is_free'] ?? false))
                                <div class="rounded-2xl border border-slot-available-border/50 bg-slot-available-bg/70 p-3 text-[11px] leading-relaxed text-slot-available-fg">
                                    This is a <strong>Free (₱0)</strong> reservation — your Check-In QR unlocks immediately with no receipt upload required.
                                </div>
                            @endif

                            <x-myres.button
                                type="submit"
                                variant="primary"
                                :arrow="true"
                                class="w-full justify-between"
                                :disabled="! $staySelectedSummary || $stayBookingBlocked"
                                wire:loading.attr="disabled"
                                wire:target="confirmStayBooking"
                            >
                                <span wire:loading.remove wire:target="confirmStayBooking">
                                    {{ ($staySelectedSummary['is_free'] ?? false) ? 'Confirm Free Stay' : 'Hold Stay & Proceed to Pay' }}
                                </span>
                                <span wire:loading wire:target="confirmStayBooking">Locking Stay...</span>
                            </x-myres.button>

                            @if (! $staySelectedSummary)
                                <p class="text-center text-[11px] font-medium text-myres-muted">
                                    Select an available {{ strtolower($business->unit_label) }} above to enable checkout.
                                </p>
                            @elseif ($stayBookingBlocked && ! $isPaused && ! $onlinePaymentReady)
                                <p class="text-center text-[11px] font-semibold text-slot-waitlist-fg">
                                    This business hasn't finished setting up online payment details yet.
                                </p>
                            @endif
                        </form>
                    </div>
                </aside>
            </div>
        @endif

        {{-- Mobile Floating Grouped Summary Bar --}}
        @if (count($selectedDetails) > 0)
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-white/12 bg-myres-ink-deep pt-3 pr-[max(1rem,env(safe-area-inset-right))] pb-[max(0.75rem,env(safe-area-inset-bottom))] pl-[max(1rem,env(safe-area-inset-left))] text-myres-on-dark shadow-[var(--shadow-myres-float)] lg:hidden">
                <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-myres-accent-light">
                            {{ count($selectedDetails) }} {{ count($selectedDetails) === 1 ? 'slot' : 'slots' }} · {{ $isFreeSelection ? 'Free' : '₱'.number_format($selectedTotalAmount, 0) }}
                        </div>
                        <div class="truncate font-mono text-[11px] text-myres-on-dark-muted">
                            @foreach ($groupedSummary as $uName => $timesList)
                                {{ $uName }}: {{ implode(' · ', $timesList) }}@if (! $loop->last) | @endif
                            @endforeach
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="openMobileBookingSheet"
                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover"
                    >
                        <span>Continue</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>
        @elseif ($activeBookingMode !== 'hourly' && $staySelectedSummary)
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-white/12 bg-myres-ink-deep pt-3 pr-[max(1rem,env(safe-area-inset-right))] pb-[max(0.75rem,env(safe-area-inset-bottom))] pl-[max(1rem,env(safe-area-inset-left))] text-myres-on-dark shadow-[var(--shadow-myres-float)] lg:hidden">
                <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-myres-accent-light">
                            {{ $staySelectedSummary['unit_name'] }} · {{ $staySelectedSummary['formatted_total'] }}
                        </div>
                        <div class="truncate font-mono text-[11px] text-myres-on-dark-muted">
                            {{ $staySelectedSummary['detail'] }}
                        </div>
                    </div>
                    <a
                        href="#stay-checkout-rail"
                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover"
                    >
                        <span>Checkout</span>
                        <span aria-hidden="true">↓</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- Mobile Booking Bottom Sheet --}}
        @if ($showMobileBookingSheet)
            <div
                class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] lg:hidden"
                wire:click.self="closeMobileBookingSheet"
            >
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="mobile-booking-sheet-title">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-myres-border" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <x-myres.status-pill variant="accent">{{ $isFreeSelection ? 'Free Reservation' : "Payment Hold ({$business->payment_hold_minutes}m)" }}</x-myres.status-pill>
                            <h3 id="mobile-booking-sheet-title" class="mt-2 text-xl font-bold tracking-tight text-myres-ink">Complete Reservation</h3>
                            <p class="mt-0.5 font-mono text-xs text-myres-muted">{{ $activeDateLabel }} · {{ $business->name }}</p>
                        </div>
                        <button type="button" wire:click="closeMobileBookingSheet" class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal" aria-label="Close booking sheet">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    @if ($bookingError)
                        <div role="alert" class="mt-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-3 text-xs font-semibold text-slot-waitlist-fg">
                            <p>{{ $bookingError }}</p>
                            @if ($collisionSlot)
                                <button
                                    type="button"
                                    wire:click="openWaitlistSheet({{ $collisionSlot['bookable_unit_id'] }}, '{{ $collisionSlot['start_time'] }}')"
                                    class="mt-2 inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-myres-ink px-3 text-xs font-bold text-white transition hover:bg-myres-ink-deep"
                                >
                                    <span>Join Waitlist for {{ $collisionSlot['unit_name'] }} ({{ $collisionSlot['time_label'] }}) →</span>
                                </button>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 space-y-2">
                        @if (count($selectedDetails) === 0)
                            <div class="rounded-xl border border-dashed border-myres-border bg-myres-subtle px-3.5 py-4 text-center text-xs text-myres-muted">
                                Your selected slot was taken or cleared. Tap <strong>Back</strong> to pick another open slot.
                            </div>
                        @else
                            @foreach ($selectedDetails as $item)
                                <div wire:key="sheet-picked-{{ $item['key'] }}" class="flex items-center justify-between rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs">
                                    <span class="font-bold text-myres-ink">{{ $item['unit_name'] }} · {{ $item['formatted_rate'] }}</span>
                                    <span class="font-mono font-semibold text-myres-charcoal tabular-nums">{{ $item['time_range'] }}</span>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between rounded-xl bg-myres-subtle px-3.5 py-2.5 text-xs font-bold text-myres-ink">
                                <span>{{ $isFreeSelection ? 'Total Due' : ($selectedConsumableCredit > 0 ? 'Consumable Deposit (Direct to Owner)' : 'Total Due (Direct to Owner)') }}</span>
                                <span class="font-mono text-sm tabular-nums">{{ $isFreeSelection ? 'Free' : '₱'.number_format($selectedTotalAmount, 0) }}</span>
                            </div>
                        @endif
                        @if ($selectedConsumableCredit > 0)
                            <div class="rounded-xl border border-slot-available-border/50 bg-slot-available-bg/70 px-3.5 py-2.5 text-[11px] leading-relaxed text-slot-available-fg">
                                <strong class="font-bold">₱{{ number_format($selectedConsumableCredit, 0) }} Consumable Deposit:</strong> 100% credited to your coffee, snacks &amp; orders on-site.
                            </div>
                        @endif
                    </div>

                    <form wire:submit="confirmBooking" class="mt-4 space-y-3.5">
                        <div>
                            <label for="mobile-customer-name" class="block text-xs font-semibold text-myres-charcoal">Your Name</label>
                            <input
                                id="mobile-customer-name"
                                type="text"
                                minlength="2"
                                maxlength="100"
                                wire:model="customerName"
                                required
                                placeholder="e.g. Camille Mendoza"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('customerName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="mobile-customer-phone" class="block text-xs font-semibold text-myres-charcoal">Mobile Number</label>
                            <input
                                id="mobile-customer-phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="09[0-9]{9}"
                                minlength="11"
                                maxlength="20"
                                data-digits-only
                                data-ph-mobile
                                wire:model="customerPhone"
                                required
                                title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09175550194)"
                                placeholder="09175550194"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('customerPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        @if (! $isFreeSelection && count($acceptedMethods) > 0)
                            <div>
                                <span class="block text-xs font-semibold text-myres-charcoal">Payment Method (Direct to Business)</span>
                                <div class="mt-1.5 grid gap-1.5 {{ count($acceptedMethods) === 1 ? 'grid-cols-1' : 'grid-cols-2' }}">
                                    @foreach ($acceptedMethods as $method)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 text-xs font-semibold {{ $paymentMethod === $method->value ? 'border-myres-accent bg-myres-accent-soft text-myres-accent font-bold' : 'border-myres-border bg-myres-subtle text-myres-charcoal' }}">
                                            <input type="radio" name="mobile_payment_method" wire:model.live="paymentMethod" value="{{ $method->value }}" class="accent-myres-accent">
                                            <span>{{ $method->shortLabel() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @if ($selectedPaymentAccount && ($selectedPaymentAccount['account_name'] || $selectedPaymentAccount['account_number']))
                                    <div class="mt-2 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5">
                                        <div class="text-[11px] font-semibold text-myres-muted">
                                            Send {{ $selectedPaymentAccount['channel_label'] }} Payment To
                                        </div>
                                        @if ($selectedPaymentAccount['account_name'])
                                            <div class="mt-0.5 text-sm font-bold text-myres-ink">
                                                {{ $selectedPaymentAccount['account_name'] }}
                                            </div>
                                        @endif
                                        @if ($selectedPaymentAccount['account_number'])
                                            <div class="mt-1 flex items-center justify-between gap-2">
                                                <div class="font-mono text-sm font-bold tracking-wide text-myres-accent tabular-nums">
                                                    {{ $selectedPaymentAccount['account_number'] }}
                                                </div>
                                                <button
                                                    type="button"
                                                    data-copy-text="{{ $selectedPaymentAccount['account_number'] }}"
                                                    data-copy-message="Account number copied!"
                                                    class="inline-flex min-h-8 shrink-0 cursor-pointer items-center rounded-lg border border-myres-border bg-myres-surface px-2.5 text-[11px] font-bold text-myres-ink"
                                                >
                                                    Copy
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="rounded-2xl border border-slot-waitlist-border/50 bg-slot-waitlist-bg/65 p-3 text-[11px] leading-relaxed text-slot-waitlist-fg">
                                @if ($isAutoConfirmMode)
                                    Held for <strong>{{ $business->payment_hold_minutes }} minutes</strong>. Pay via your chosen channel and upload your receipt screenshot on the next screen to unlock your Check-In QR immediately.
                                @else
                                    Held for <strong>{{ $business->payment_hold_minutes }} minutes</strong>. Upload your receipt screenshot on the next screen for owner/staff verification.
                                @endif
                            </div>
                        @endif
                        <div class="flex gap-3 pt-1">
                            <x-myres.button type="button" variant="ghost" wire:click="closeMobileBookingSheet" class="shrink-0 px-5">Back</x-myres.button>
                            <x-myres.button type="submit" variant="primary" :arrow="true" class="flex-1 justify-between whitespace-nowrap" :disabled="count($selectedSlots) === 0 || $bookingBlocked" wire:loading.attr="disabled" wire:target="confirmBooking">
                                {{ $isFreeSelection ? 'Confirm Free Slot' : 'Hold & Pay Direct' }}
                            </x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Waitlist Queue Bottom Sheet --}}
        @if ($showWaitlistSheet)
            <div
                class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
                wire:click.self="closeWaitlistSheet"
            >
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="waitlist-modal-heading">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-myres-border sm:hidden" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <x-myres.status-pill variant="waitlisted">Per-Slot Waitlist Queue</x-myres.status-pill>
                            <h3 id="waitlist-modal-heading" class="mt-2 text-xl font-bold tracking-tight text-myres-ink">Join Waitlist Queue</h3>
                            <p class="mt-1 font-mono text-xs font-medium text-myres-muted">
                                {{ $waitlistUnitName }} · {{ $waitlistTimeLabel }} · {{ $activeDateLabel }}
                            </p>
                        </div>
                        <button type="button" wire:click="closeWaitlistSheet" class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal transition hover:bg-myres-subtle" aria-label="Close waitlist modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M5 5l10 10M15 5L5 15"/>
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 rounded-2xl border border-slot-waitlist-border/40 bg-slot-waitlist-bg/60 p-4">
                        <p class="text-sm font-bold text-slot-waitlist-fg">
                            You will be #{{ $waitlistNextRank }} in line for this slot.
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-myres-muted">
                            If the primary booking cancels or is marked No-Show, the business owner promotes the next waitlisted customer in 1 tap.
                        </p>
                    </div>

                    @if ($waitlistError)
                        <div role="alert" class="mt-4 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $waitlistError }}
                        </div>
                    @endif

                    <form wire:submit="submitWaitlist" class="mt-4 space-y-3.5">
                        <div>
                            <label for="wl-customer-name" class="block text-xs font-semibold text-myres-charcoal">Your Name</label>
                            <input
                                id="wl-customer-name"
                                type="text"
                                minlength="2"
                                maxlength="100"
                                wire:model="waitlistName"
                                required
                                placeholder="e.g. Marco Reyes"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('waitlistName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="wl-customer-phone" class="block text-xs font-semibold text-myres-charcoal">Mobile Number</label>
                            <input
                                id="wl-customer-phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="09[0-9]{9}"
                                minlength="11"
                                maxlength="20"
                                data-digits-only
                                data-ph-mobile
                                wire:model="waitlistPhone"
                                required
                                title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09182304411)"
                                placeholder="09182304411"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('waitlistPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex gap-3 pt-1">
                            <x-myres.button type="button" variant="ghost" wire:click="closeWaitlistSheet" class="shrink-0 px-5">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" :arrow="true" class="flex-1 justify-between whitespace-nowrap" wire:loading.attr="disabled" wire:target="submitWaitlist">
                                <span wire:loading.remove wire:target="submitWaitlist">Join Waitlist</span>
                                <span wire:loading wire:target="submitWaitlist">Joining...</span>
                            </x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
