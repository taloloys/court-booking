<div
    wire:poll.8s
    x-on:keydown.escape.window="$wire.closeWaitlistSheet(); $wire.closeMobileBookingSheet();"
    x-on:scroll-to-booking-matrix.window="document.getElementById('booking-slot-matrix')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })"
>
    {{-- Business Header Strip (Smoked Espresso & Champagne) --}}
    <section data-hero-spotlight class="rally-hero-band relative overflow-hidden text-white">
        <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-70" />
        <div data-hero-spotlight-layer class="hero-spotlight pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <a href="{{ route('businesses.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-rally-on-dark-muted transition hover:text-rally-accent-light">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>All Partner Businesses</span>
            </a>

            <div class="mt-2.5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="rally-hero-beat-1 flex flex-wrap items-center gap-2.5">
                        <h1 class="font-display text-3xl font-semibold tracking-[-0.025em] text-white uppercase sm:text-4xl lg:text-5xl">
                            {{ $business->name }}
                        </h1>
                        <x-rally.status-pill variant="accent">
                            {{ $business->categoryLabel() }} · {{ count($matrix['units']) }} {{ count($matrix['units']) === 1 ? $business->unit_label : $business->unitLabelPlural() }}
                        </x-rally.status-pill>
                    </div>
                    <p class="rally-hero-beat-2 mt-2.5 text-sm text-rally-on-dark-muted">
                        {{ $business->address }} · Open {{ $business->formattedOperatingHours() }} · Max {{ $business->max_daily_hours_per_customer }} slots/day · {{ $business->auto_confirm_bookings ? "Auto-confirm on payment proof ({$business->payment_hold_minutes}m hold)" : "Manual payment verification ({$business->payment_hold_minutes}m hold)" }}
                    </p>
                </div>

                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-white/15 bg-white/[0.06] px-4 py-2 font-mono text-[11px] font-semibold text-white">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-rally-accent-light"></span>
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
                    <x-rally.button :href="route('businesses.index')" variant="secondary" :arrow="true" class="shrink-0">
                        Browse Other Businesses
                    </x-rally.button>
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
                    <x-rally.button :href="route('businesses.index')" variant="secondary" :arrow="true" class="shrink-0">
                        Browse Other Businesses
                    </x-rally.button>
                </div>
            </div>
        @endif

        @if ($activePromos->isNotEmpty())
            <div class="mb-6 rounded-[24px] border border-rally-border bg-rally-cream p-5 shadow-[var(--shadow-rally-card)] sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-rally-accent uppercase">
                        Active Promos &amp; Offers
                    </span>
                    <span class="text-xs text-rally-muted">Offered directly by {{ $business->name }}</span>
                </div>
                <div class="mt-3.5 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($activePromos as $promo)
                        <div wire:key="store-promo-{{ $promo->id }}" class="rounded-[18px] border border-rally-border bg-rally-surface p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($promo->badge_text)
                                    <span class="rounded-full bg-rally-accent px-2.5 py-0.5 font-mono text-[10px] font-bold text-white">
                                        {{ $promo->badge_text }}
                                    </span>
                                @endif
                                <span class="font-display text-sm font-bold text-rally-ink">{{ $promo->title }}</span>
                            </div>
                            @if ($promo->description)
                                <p class="mt-1.5 text-xs leading-relaxed text-rally-muted">{{ $promo->description }}</p>
                            @endif
                            @if ($promo->formattedDateRange())
                                <div class="mt-1.5 font-mono text-[10px] text-rally-muted">{{ $promo->formattedDateRange() }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($upcomingSessions->isNotEmpty())
            <div data-reveal data-reveal-variant="scale" class="mb-6 rounded-[24px] border border-white/12 bg-rally-ink-deep p-5 text-white shadow-[var(--shadow-rally-card)] sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-rally-accent-light uppercase">
                            Drop-In {{ $business->session_label ?: 'Open Play' }}
                        </span>
                        <h2 class="font-display mt-1 text-xl font-bold text-white">
                            Upcoming {{ $business->session_label ?: 'Open Play' }} Sessions
                        </h2>
                    </div>
                    <span class="text-xs text-rally-on-dark-muted">Join solo or with friends · Live rotating queue</span>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($upcomingSessions as $upcoming)
                        <div class="onda-dark-card flex flex-col justify-between gap-3 rounded-[18px] p-4 sm:flex-row sm:items-center">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-rally-on-dark">{{ $upcoming->title }}</span>
                                    <span class="rounded-full bg-rally-accent/25 px-2 py-0.5 font-mono text-[11px] font-bold text-rally-accent-light tabular-nums">
                                        {{ $upcoming->active_roster_count }}/{{ $upcoming->max_participants }} joined
                                    </span>
                                </div>
                                <div class="mt-1 text-xs text-rally-on-dark-muted">
                                    {{ $upcoming->bookableUnit?->name }} · {{ $upcoming->formattedDate() }} · <span class="font-mono">{{ $upcoming->formattedTimeWindow() }}</span> · <strong class="text-rally-on-dark">{{ $upcoming->formattedRate() }}</strong>
                                </div>
                            </div>
                            <x-rally.button
                                :href="route('sessions.show', ['session' => $upcoming->slug])"
                                variant="primary"
                                :arrow="true"
                                class="shrink-0"
                            >
                                {{ $upcoming->active_roster_count >= $upcoming->max_participants ? 'Join Waitlist' : 'Join '.($business->session_label ?: 'Session') }}
                            </x-rally.button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($preselectedNotice)
            <div role="status" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rally-accent/35 bg-rally-accent-soft px-4 py-3 text-sm text-rally-ink">
                <div class="flex items-start gap-2.5 sm:items-center">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rally-accent text-xs font-bold text-white sm:mt-0" aria-hidden="true">✓</span>
                    <p class="font-medium leading-snug">{{ $preselectedNotice }}</p>
                </div>
                <button
                    type="button"
                    wire:click="dismissPreselectedNotice"
                    class="inline-flex min-h-11 shrink-0 cursor-pointer items-center rounded-full border border-rally-accent/30 bg-rally-surface px-3.5 text-xs font-bold text-rally-accent transition hover:bg-rally-accent hover:text-white"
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
                class="mb-6 scroll-mt-24 rounded-[26px] border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)] sm:p-6"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-rally-accent uppercase">
                            Facility Showroom
                        </span>
                        <h2 class="font-display mt-1 text-xl font-bold tracking-tight text-rally-ink sm:text-2xl">
                            Explore {{ $business->name }} Spaces &amp; Amenities
                        </h2>
                        <p class="mt-0.5 text-xs text-rally-muted">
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
                                class="min-h-10 shrink-0 cursor-pointer rounded-full px-3.5 text-xs font-bold transition duration-300 {{ $showroomCategoryFilter === 'all' ? 'bg-rally-accent text-white shadow-xs' : 'border border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent' }}"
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
                                    class="min-h-10 shrink-0 cursor-pointer rounded-full px-3.5 text-xs font-bold transition duration-300 {{ $showroomCategoryFilter === $sCat ? 'bg-rally-accent text-white shadow-xs' : 'border border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent' }}"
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
                            class="rally-showroom-card group relative flex flex-col justify-between overflow-hidden rounded-[22px] border border-rally-border bg-rally-subtle {{ $isSpotlight ? 'sm:col-span-2 lg:row-span-2' : '' }}"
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
                                    <span class="rounded-full bg-rally-ink-deep/85 px-2.5 py-1 font-mono text-[10px] font-bold tracking-wide text-rally-accent-light backdrop-blur-xs">
                                        {{ $sPhoto['category'] }}
                                    </span>
                                    @if ($sPhoto['unit_capacity'])
                                        <span class="rounded-full bg-white/90 px-2.5 py-1 font-mono text-[10px] font-bold text-rally-ink-deep tabular-nums">
                                            Up to {{ $sPhoto['unit_capacity'] }} guests
                                        </span>
                                    @endif
                                </div>
                                <span class="absolute top-3 right-3 inline-flex h-8 w-8 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur-xs transition group-hover:bg-rally-accent" aria-hidden="true">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="9" cy="9" r="5.5"/><path d="m16 16-3-3M9 6.5v5M6.5 9h5"/>
                                    </svg>
                                </span>
                            </button>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-rally-border bg-rally-surface px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-bold text-rally-ink">{{ $sPhoto['caption'] }}</p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-2 font-mono text-[11px] text-rally-muted tabular-nums">
                                        @if ($sPhoto['unit_name'])
                                            <span class="font-semibold text-rally-charcoal">{{ $sPhoto['unit_name'] }}</span>
                                        @endif
                                        @if ($sPhoto['unit_rate_label'])
                                            <span>· {{ $sPhoto['unit_rate_label'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    wire:click="bookShowroomSpace({{ $sPhoto['bookable_unit_id'] ?? 'null' }})"
                                    class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1 rounded-xl bg-rally-accent px-3 text-[11px] font-bold text-white transition duration-300 hover:bg-rally-accent-hover active:scale-[0.97]"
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
                    class="fixed inset-0 z-50 flex items-center justify-center bg-rally-ink-deep/85 p-3 backdrop-blur-sm sm:p-6"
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
                        class="relative w-full max-w-4xl overflow-hidden rounded-[28px] border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-float)]"
                    >
                        <template x-if="current">
                            <div>
                                <div class="relative bg-rally-ink-deep">
                                    <img
                                        :src="current.url"
                                        :alt="current.caption"
                                        class="mx-auto max-h-[68dvh] w-full object-contain"
                                    >
                                    <button
                                        type="button"
                                        x-on:click="closeLightbox()"
                                        aria-label="Close lightbox"
                                        class="absolute top-3 right-3 inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl bg-black/55 text-white backdrop-blur-xs transition hover:bg-rally-accent"
                                    >
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                                    </button>
                                    <template x-if="photos.length > 1">
                                        <div>
                                            <button type="button" x-on:click="prev()" aria-label="Previous photo" class="absolute top-1/2 left-3 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-rally-accent">‹</button>
                                            <button type="button" x-on:click="next()" aria-label="Next photo" class="absolute top-1/2 right-3 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-rally-accent">›</button>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-rally-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-rally-accent" x-text="current.category"></span>
                                            <template x-if="current.unit_capacity">
                                                <span class="font-mono text-[11px] font-semibold text-rally-muted tabular-nums" x-text="'Capacity: ' + current.unit_capacity"></span>
                                            </template>
                                            <template x-if="current.unit_rate_label">
                                                <span class="font-mono text-[11px] font-bold text-rally-ink tabular-nums" x-text="current.unit_rate_label"></span>
                                            </template>
                                        </div>
                                        <h3 class="font-display mt-1 text-base font-bold text-rally-ink" x-text="current.caption"></h3>
                                    </div>
                                    <button
                                        type="button"
                                        x-on:click="closeLightbox(); $wire.bookShowroomSpace(current.bookable_unit_id)"
                                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-rally-accent px-5 text-xs font-bold text-white transition hover:bg-rally-accent-hover"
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
            <div class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl border border-rally-border bg-rally-surface p-2 shadow-[var(--shadow-rally-card)]" role="tablist" aria-label="Choose reservation type">
                @foreach ($bookingModeTabs as $tab)
                    <button
                        type="button"
                        role="tab"
                        wire:key="mode-tab-{{ $tab['key'] }}"
                        wire:click="setActiveBookingMode('{{ $tab['key'] }}')"
                        aria-selected="{{ $activeBookingMode === $tab['key'] ? 'true' : 'false' }}"
                        class="min-h-11 flex-1 cursor-pointer rounded-xl px-4 text-xs font-bold transition sm:flex-none {{ $activeBookingMode === $tab['key'] ? 'bg-rally-accent text-white shadow-xs' : 'bg-rally-subtle text-rally-charcoal hover:bg-rally-accent-soft hover:text-rally-ink' }}"
                    >
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($activeBookingMode === 'hourly')
        {{-- Date Stepper, Resource & Period Filters, and Legend --}}
        <div id="booking-slot-matrix" class="scroll-mt-24 rounded-2xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)] sm:p-5">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex min-w-0 items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="previousDate"
                        @disabled(! $canGoPrevious)
                        aria-label="Previous date"
                        class="flex h-12 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-subtle text-rally-ink transition hover:border-rally-accent disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.5 5l-5 5 5 5"/></svg>
                    </button>

                    <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto" role="tablist" aria-label="Select booking date">
                        @foreach ($dateStrip as $d)
                            <button
                                type="button"
                                role="tab"
                                wire:key="date-tab-{{ $d['value'] }}"
                                wire:click="selectDate('{{ $d['value'] }}')"
                                aria-selected="{{ $date === $d['value'] ? 'true' : 'false' }}"
                                class="flex min-h-14 min-w-[68px] shrink-0 cursor-pointer flex-col items-center justify-center rounded-xl border px-2.5 py-1.5 transition duration-200 {{ $date === $d['value'] ? 'border-rally-accent bg-rally-accent font-bold text-white' : 'border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent' }}"
                            >
                                <span class="text-[11px] leading-tight">{{ $d['day'] }}</span>
                                <span class="font-mono text-xs font-bold leading-tight tabular-nums">{{ $d['month'] }} {{ $d['num'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        wire:click="nextDate"
                        @disabled(! $canGoNext)
                        aria-label="Next date"
                        class="flex h-12 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-subtle text-rally-ink transition hover:border-rally-accent disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.5 5l5 5-5 5"/></svg>
                    </button>

                    <input
                        type="date"
                        wire:model.live="date"
                        min="{{ $minDate }}"
                        max="{{ $maxDate }}"
                        aria-label="Pick any booking date within 14 days"
                        class="hidden h-12 shrink-0 rounded-xl border border-rally-border bg-rally-subtle px-2.5 font-mono text-xs font-bold text-rally-ink focus:border-rally-accent focus:bg-rally-surface focus:outline-none sm:block"
                    >
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5 sm:flex-wrap sm:overflow-visible sm:pb-0" role="group" aria-label="Filter {{ $business->unitLabelPlural() }}">
                        <button
                            type="button"
                            wire:click="setUnitFilter('all')"
                            class="min-h-11 shrink-0 cursor-pointer rounded-full px-3.5 text-xs transition {{ $unitFilter === 'all' ? 'bg-rally-ink font-bold text-white' : 'border border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-accent' }}"
                        >
                            All {{ $business->unitLabelPlural() }} ({{ count($matrix['units']) }})
                        </button>
                        @foreach ($matrix['units'] as $unit)
                            <button
                                type="button"
                                wire:key="unit-filter-{{ $unit['id'] }}"
                                wire:click="setUnitFilter('{{ $unit['id'] }}')"
                                class="min-h-11 shrink-0 cursor-pointer rounded-full px-3.5 text-xs transition {{ $unitFilter === (string) $unit['id'] ? 'bg-rally-ink font-bold text-white' : 'border border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-accent' }}"
                            >
                                {{ $unit['name'] }}
                            </button>
                        @endforeach
                    </div>

                    <div class="no-scrollbar flex max-w-full items-center gap-1 overflow-x-auto rounded-full border border-rally-border bg-rally-subtle p-1" role="group" aria-label="Filter time of day">
                        @foreach (['all' => 'All Day', 'morning' => 'AM', 'afternoon' => 'PM', 'evening' => 'Evening'] as $periodKey => $periodLabel)
                            <button
                                type="button"
                                wire:key="period-{{ $periodKey }}"
                                wire:click="setPeriodFilter('{{ $periodKey }}')"
                                class="min-h-9 shrink-0 cursor-pointer rounded-full px-3 text-xs font-semibold transition {{ $periodFilter === $periodKey ? 'bg-rally-surface font-bold text-rally-ink shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:text-rally-ink' }}"
                            >
                                {{ $periodLabel }}
                            </button>
                        @endforeach
                    </div>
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
                        <span class="h-3 w-3 rounded-sm border-2 border-rally-accent-hover bg-rally-accent"></span>
                        Your Pick
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-slot-waitlist-border bg-slot-waitlist-bg"></span>
                        Booked · Join Queue / Pending Hold
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-dashed border-rally-muted/50 bg-slot-blocked-bg"></span>
                        Walk-In Blocked
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-rally-accent font-semibold">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1.5 10s3.2-5.5 8.5-5.5S18.5 10 18.5 10s-3.2 5.5-8.5 5.5S1.5 10 1.5 10Z"/>
                            <circle cx="10" cy="10" r="2.2"/>
                        </svg>
                        Somebody is viewing now
                    </span>
                </div>
                <span class="font-mono text-xs font-bold text-rally-ink tabular-nums">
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
                        class="mt-2 inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-rally-ink px-3 text-xs font-bold text-white transition hover:bg-rally-ink-deep"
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
                    <div class="rounded-3xl border border-dashed border-rally-border bg-rally-surface p-10 text-center">
                        <p class="text-base font-bold text-rally-ink">No active {{ strtolower($business->unitLabelPlural()) }} configured</p>
                        <p class="mt-1 text-sm text-rally-muted">Check back shortly or browse another partner business.</p>
                    </div>
                @else
                    {{-- REQ-15: Optional 1-Hour (Best Value) vs. 30-Minute Upsell Duration Selector --}}
                    @if ($anyHalfHourEnabled && $halfHourSampleUnit)
                        <div class="mb-4 flex flex-col gap-3 rounded-2xl border border-rally-border bg-rally-surface p-3.5 shadow-[var(--shadow-rally-card)] sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="text-xs font-bold text-rally-ink">Choose Booking Duration</div>
                                <p class="mt-0.5 text-[11px] text-rally-muted">
                                    Full 1-hour slots offer best value — extending a 30-min booking to a full hour caps at the standard 1-hour rate.
                                </p>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5 sm:inline-flex" role="group" aria-label="Booking duration selector">
                                <button
                                    type="button"
                                    wire:click="setDurationMode(60)"
                                    class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-xl px-3.5 text-xs font-bold transition {{ $durationMode === 60 ? 'bg-rally-accent text-white shadow-xs' : 'border border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent' }}"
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
                                    class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-xl px-3.5 text-xs font-bold transition {{ $durationMode === 30 ? 'bg-rally-accent text-white shadow-xs' : 'border border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent' }}"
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
                            <div class="rounded-3xl border border-dashed border-rally-border bg-rally-surface p-8 text-center">
                                <p class="text-sm font-bold text-rally-ink">30-minute slots are not enabled for this {{ strtolower($business->unit_label) }}.</p>
                                <p class="mt-1 text-xs text-rally-muted">Switch back to 1 Hour or choose All {{ $business->unitLabelPlural() }} to view half-hour options.</p>
                                <button type="button" wire:click="setDurationMode(60)" class="mt-3 inline-flex min-h-10 cursor-pointer items-center rounded-xl bg-rally-accent px-4 text-xs font-bold text-white">
                                    Switch to 1 Hour
                                </button>
                            </div>
                        @else
                        {{-- 30-Minute Sub-Slot Picker Grid --}}
                        <div class="space-y-4">
                            @foreach ($visibleHalfHourUnits as $unit)
                                @if (! empty($unit['allow_half_hour']))
                                    <div wire:key="half-unit-{{ $unit['id'] }}" class="rounded-3xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)] sm:p-5">
                                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rally-border pb-3">
                                            <div>
                                                <h3 class="font-display text-base font-bold text-rally-ink">{{ $unit['name'] }}</h3>
                                                <p class="text-xs text-rally-muted">
                                                    30 mins: <strong class="font-mono text-rally-ink">{{ $unit['formatted_half_hour_rate'] }}</strong> · Full 1 hr cap: <strong class="font-mono text-rally-accent">{{ $unit['formatted_rate'] }}</strong>
                                                </p>
                                            </div>
                                            <span class="rounded-full bg-rally-accent-soft px-3 py-1 font-mono text-[11px] font-bold text-rally-accent">30-Min Slots</span>
                                        </div>
                                        <div class="mt-3.5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                                            @foreach ($unit['half_hour_slots'] as $hSlot)
                                                @if ($periodFilter === 'all' || $hSlot['period'] === $periodFilter)
                                                    @php
                                                        $isSelectedHalf = in_array($hSlot['key'], $selectedSlots, true);
                                                    @endphp
                                                    @if ($hSlot['is_past'])
                                                        <div class="rounded-xl border border-rally-border/70 bg-rally-subtle/60 px-3 py-2.5 opacity-60">
                                                            <div class="font-mono text-xs font-bold text-rally-muted">{{ $hSlot['start_label'] }}</div>
                                                            <div class="text-[10px] text-rally-muted">Passed</div>
                                                        </div>
                                                    @elseif ($hSlot['status'] === 'available')
                                                        <button
                                                            type="button"
                                                            @disabled($isPaused)
                                                            wire:click="toggleSlot({{ $unit['id'] }}, '{{ $hSlot['start_time'] }}')"
                                                            class="rally-slot-tile flex min-h-16 cursor-pointer flex-col justify-between rounded-xl px-3 py-2.5 text-left disabled:cursor-not-allowed disabled:opacity-50 {{ $isSelectedHalf ? 'border-2 border-rally-accent-hover bg-rally-accent text-white' : 'border border-slot-available-border bg-slot-available-bg text-slot-available-fg hover:border-rally-accent' }}"
                                                        >
                                                            <div class="font-mono text-xs font-bold tabular-nums">{{ $hSlot['start_label'] }} – {{ $hSlot['end_label'] }}</div>
                                                            <div class="flex items-center justify-between text-[11px] font-bold">
                                                                <span>{{ $isSelectedHalf ? 'Selected' : 'Open' }}</span>
                                                                <span class="font-mono tabular-nums">{{ $hSlot['formatted_rate'] }}</span>
                                                            </div>
                                                        </button>
                                                    @else
                                                        <div class="rounded-xl border border-rally-border bg-slot-blocked-bg/70 px-3 py-2.5">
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
                    @else
                    {{-- Desktop Matrix --}}
                    <div class="hidden overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] md:block">
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left">
                                <thead>
                                    <tr class="border-b border-rally-border bg-rally-subtle">
                                        <th scope="col" class="w-32 px-5 py-4 font-mono text-[11px] font-bold tracking-wider text-rally-muted uppercase">
                                            Time Slot
                                        </th>
                                        @foreach ($visibleUnits as $unit)
                                            <th scope="col" wire:key="col-head-{{ $unit['id'] }}" class="min-w-[200px] border-l border-rally-border px-4 py-4">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div>
                                                        <div class="text-sm font-bold text-rally-ink">{{ $unit['name'] }}</div>
                                                        <div class="text-[11px] font-medium text-rally-muted">
                                                            @if (! empty($unit['is_consumable']))
                                                                <span class="font-semibold text-slot-available-fg">{{ $unit['formatted_rate_with_basis'] }}</span>
                                                            @else
                                                                {{ $unit['formatted_rate'] }} · {{ $unit['slot_duration_minutes'] }}m
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <span class="rounded-full bg-slot-available-bg px-2.5 py-0.5 font-mono text-[11px] font-bold text-slot-available-fg tabular-nums">
                                                        {{ $unit['open_count'] }} open
                                                    </span>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rally-border">
                                    @foreach ($visibleTimes as $timeDef)
                                        <tr wire:key="row-{{ $date }}-{{ $timeDef['start_time'] }}" class="transition hover:bg-rally-subtle/40">
                                            <td class="px-5 py-3 align-middle">
                                                <div class="font-mono text-sm font-bold text-rally-ink tabular-nums">{{ $timeDef['start_label'] }}</div>
                                                <div class="font-mono text-[11px] text-rally-muted tabular-nums">to {{ $timeDef['end_label'] }}</div>
                                            </td>
                                            @foreach ($visibleUnits as $unit)
                                                @php
                                                    $slot = $unit['slots'][$timeDef['start_time']] ?? null;
                                                    $isSelected = $slot !== null && in_array($slot['key'], $selectedSlots, true);
                                                    $otherViewers = $slot !== null ? ($viewerCounts[$slot['key']] ?? 0) : 0;
                                                @endphp
                                                <td wire:key="cell-{{ $unit['id'] }}-{{ $date }}-{{ $timeDef['start_time'] }}" class="border-l border-rally-border p-2.5 align-middle">
                                                    @if ($slot === null)
                                                        <div class="min-h-14 rounded-xl bg-rally-subtle"></div>
                                                    @elseif ($slot['is_past'])
                                                        <div class="flex min-h-16 flex-col justify-center rounded-xl border border-rally-border/70 bg-rally-subtle/70 px-3.5 py-2 opacity-70" aria-disabled="true">
                                                            <span class="text-xs font-semibold text-rally-muted">Passed</span>
                                                            <span class="text-[11px] text-rally-muted">Slot window started</span>
                                                        </div>
                                                    @elseif ($slot['status'] === 'available')
                                                        <button
                                                            type="button"
                                                            @disabled($isPaused)
                                                            wire:click="toggleSlot({{ $unit['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                                            class="flex min-h-16 w-full cursor-pointer flex-col justify-between rounded-xl px-3.5 py-2.5 text-left transition duration-200 ease-[var(--ease-onda)] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 {{ $isSelected ? 'border-2 border-rally-accent-hover bg-rally-accent text-white hover:bg-rally-accent-hover' : 'border border-slot-available-border bg-slot-available-bg hover:border-rally-accent hover:bg-rally-accent-soft' }}"
                                                        >
                                                            <div class="flex w-full items-center justify-between gap-2">
                                                                <span class="text-xs font-bold {{ $isSelected ? 'text-white' : 'text-slot-available-fg' }}">
                                                                    {{ $isSelected ? 'Your Pick' : 'Available' }}
                                                                </span>
                                                                <span class="font-mono text-[11px] font-bold {{ $isSelected ? 'text-white' : 'text-slot-available-fg' }} tabular-nums">
                                                                    {{ $slot['formatted_rate'] }}
                                                                </span>
                                                            </div>
                                                            <div class="flex w-full items-center justify-between gap-1.5 text-[11px] {{ $isSelected ? 'font-medium text-white/85' : 'text-rally-muted' }}">
                                                                <span>
                                                                    @if ($isSelected)
                                                                        Tap again to remove
                                                                    @elseif ($slot['waitlist_count'] > 0)
                                                                        {{ $slot['waitlist_count'] }} in waitlist · Open now
                                                                    @else
                                                                        {{ $business->auto_confirm_bookings ? 'Instant confirm' : 'QR hold available' }}
                                                                    @endif
                                                                </span>
                                                                @if ($otherViewers > 0)
                                                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $isSelected ? 'bg-white/20 text-white' : 'bg-rally-accent-soft text-rally-accent' }}" title="Somebody is viewing now">
                                                                        <svg class="h-3 w-3 animate-pulse" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                            <path d="M1.5 10s3.2-5.5 8.5-5.5S18.5 10 18.5 10s-3.2 5.5-8.5 5.5S1.5 10 1.5 10Z"/>
                                                                            <circle cx="10" cy="10" r="2.2"/>
                                                                        </svg>
                                                                        <span>{{ $otherViewers > 1 ? "{$otherViewers} viewing" : 'Viewing now' }}</span>
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </button>
                                                    @elseif ($slot['status'] === 'group_session')
                                                        @php $sessionSlug = $slot['active_booking']['group_session_slug'] ?? null; @endphp
                                                        @if ($sessionSlug)
                                                            <a
                                                                href="{{ route('sessions.show', ['session' => $sessionSlug]) }}"
                                                                class="flex min-h-16 flex-col justify-between rounded-xl border border-rally-accent/35 bg-rally-accent-soft px-3.5 py-2.5 text-left transition duration-200 hover:border-rally-accent hover:bg-rally-accent-soft/80"
                                                            >
                                                                <div class="flex items-center justify-between gap-2">
                                                                    <span class="text-xs font-bold text-rally-accent">{{ $business->session_label ?: 'Open Play' }}</span>
                                                                    <span class="font-mono text-[10px] font-bold text-rally-accent">JOIN →</span>
                                                                </div>
                                                                <span class="truncate text-[11px] text-rally-charcoal">{{ $slot['active_booking']['customer_name'] ?? 'Drop-In Session' }}</span>
                                                            </a>
                                                        @else
                                                            <div class="flex min-h-16 flex-col justify-between rounded-xl border border-rally-accent/30 bg-rally-accent-soft px-3.5 py-2.5">
                                                                <span class="text-xs font-bold text-rally-accent">{{ $business->session_label ?: 'Open Play' }}</span>
                                                                <span class="truncate text-[11px] text-rally-charcoal">{{ $slot['active_booking']['customer_name'] ?? 'Drop-In Session' }}</span>
                                                            </div>
                                                        @endif
                                                    @elseif ($slot['status'] === 'pending_verification')
                                                        <div class="flex min-h-16 flex-col justify-between rounded-xl border border-slot-waitlist-border/60 bg-slot-waitlist-bg/65 px-3.5 py-2.5" aria-disabled="true">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span class="text-xs font-bold text-slot-waitlist-fg">Pending QR Hold</span>
                                                                <span class="h-2 w-2 rounded-full bg-slot-waitlist-border"></span>
                                                            </div>
                                                            <span class="text-[11px] text-slot-waitlist-fg/85">Awaiting payment proof</span>
                                                        </div>
                                                    @elseif ($slot['status'] === 'booked')
                                                        <button
                                                            type="button"
                                                            @disabled($isPaused)
                                                            wire:click="openWaitlistSheet({{ $unit['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                            class="flex min-h-16 w-full cursor-pointer flex-col justify-between rounded-xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-2.5 text-left transition duration-200 ease-[var(--ease-onda)] hover:border-slot-waitlist-fg active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
                                                        >
                                                            <div class="flex w-full items-center justify-between gap-2">
                                                                <span class="text-xs font-bold text-slot-waitlist-fg">Booked · Join Queue</span>
                                                                <span class="rounded-full bg-slot-waitlist-fg/12 px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">
                                                                    #{{ $slot['waitlist_count'] }} queue
                                                                </span>
                                                            </div>
                                                            <div class="text-[11px] text-slot-waitlist-fg/85">
                                                                {{ $slot['waitlist_count'] > 0 ? $slot['waitlist_count'].' waiting · Tap for #'.($slot['waitlist_count'] + 1) : 'Tap to claim #1 in waitlist' }}
                                                            </div>
                                                        </button>
                                                    @else
                                                        <div class="flex min-h-16 flex-col justify-between rounded-xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg px-3.5 py-2.5 opacity-90" aria-disabled="true">
                                                            <div class="flex items-center justify-between">
                                                                <span class="text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</span>
                                                                <span class="h-2 w-2 rounded-full bg-slot-blocked-fg/60"></span>
                                                            </div>
                                                            <span class="text-[11px] text-rally-muted">Reserved on-site</span>
                                                        </div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Mobile Stacked Unit Cards --}}
                    <div class="space-y-5 md:hidden">
                        @foreach ($visibleUnits as $unit)
                            <div wire:key="mobile-unit-{{ $unit['id'] }}" class="rounded-3xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)] sm:p-5">
                                <div class="flex items-center justify-between gap-2 pb-3.5">
                                    <div class="min-w-0">
                                        <h2 class="truncate text-lg font-bold tracking-tight text-rally-ink">{{ $unit['name'] }}</h2>
                                        <p class="text-xs text-rally-muted">
                                            @if (! empty($unit['is_consumable']))
                                                <span class="font-semibold text-slot-available-fg">{{ $unit['formatted_rate_with_basis'] }}</span>
                                            @else
                                                {{ $unit['formatted_rate'] }} · {{ $unit['slot_duration_minutes'] }} min
                                            @endif
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-slot-available-bg px-3 py-1 font-mono text-xs font-bold text-slot-available-fg tabular-nums">
                                        {{ $unit['open_count'] }} open
                                    </span>
                                </div>

                                <x-rally.section-divider class="mb-4" />

                                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                    @foreach ($visibleTimes as $timeDef)
                                        @php
                                            $slot = $unit['slots'][$timeDef['start_time']] ?? null;
                                            $isSelected = $slot !== null && in_array($slot['key'], $selectedSlots, true);
                                            $otherViewers = $slot !== null ? ($viewerCounts[$slot['key']] ?? 0) : 0;
                                        @endphp
                                        @if ($slot !== null)
                                            @if ($slot['is_past'])
                                                <div wire:key="m-slot-{{ $slot['key'] }}" class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-rally-border/70 bg-rally-subtle/70 p-3 opacity-65" aria-disabled="true">
                                                    <span class="font-mono text-xs font-bold text-rally-muted tabular-nums">{{ $slot['start_label'] }}</span>
                                                    <div>
                                                        <div class="text-xs font-semibold text-rally-muted">Passed</div>
                                                        <div class="text-[11px] text-rally-muted">Unavailable</div>
                                                    </div>
                                                </div>
                                            @elseif ($slot['status'] === 'available')
                                                <button
                                                    type="button"
                                                    @disabled($isPaused)
                                                    wire:key="m-slot-{{ $slot['key'] }}"
                                                    wire:click="toggleSlot({{ $unit['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                    aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                                    class="flex min-h-[84px] cursor-pointer flex-col justify-between rounded-2xl p-3 text-left transition duration-200 ease-[var(--ease-onda)] active:scale-[0.98] disabled:opacity-50 {{ $isSelected ? 'border-2 border-rally-accent-hover bg-rally-accent text-white' : 'border border-slot-available-border bg-slot-available-bg' }}"
                                                >
                                                    <div class="flex w-full items-center justify-between">
                                                        <span class="font-mono text-xs font-bold {{ $isSelected ? 'text-white' : 'text-rally-ink' }} tabular-nums">{{ $slot['start_label'] }}</span>
                                                        <span class="font-mono text-[11px] font-bold {{ $isSelected ? 'text-white' : 'text-slot-available-fg' }} tabular-nums">{{ $slot['formatted_rate'] }}</span>
                                                    </div>
                                                    <div>
                                                        <div class="text-xs font-bold {{ $isSelected ? 'text-white' : 'text-slot-available-fg' }}">
                                                            {{ $isSelected ? 'Your Pick' : 'Available' }}
                                                        </div>
                                                        @if ($otherViewers > 0)
                                                            <div class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-bold {{ $isSelected ? 'text-white' : 'text-rally-accent' }}">
                                                                <svg class="h-3 w-3 animate-pulse" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                    <path d="M1.5 10s3.2-5.5 8.5-5.5S18.5 10 18.5 10s-3.2 5.5-8.5 5.5S1.5 10 1.5 10Z"/>
                                                                    <circle cx="10" cy="10" r="2.2"/>
                                                                </svg>
                                                                <span>{{ $otherViewers > 1 ? "{$otherViewers} viewing" : 'Viewing now' }}</span>
                                                            </div>
                                                        @else
                                                            <div class="text-[11px] {{ $isSelected ? 'text-white/85' : 'text-rally-muted' }}">
                                                                {{ $isSelected ? 'Tap to remove' : 'Tap to select' }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </button>
                                            @elseif ($slot['status'] === 'group_session')
                                                @php $sessionSlug = $slot['active_booking']['group_session_slug'] ?? null; @endphp
                                                @if ($sessionSlug)
                                                    <a
                                                        wire:key="m-slot-{{ $slot['key'] }}"
                                                        href="{{ route('sessions.show', ['session' => $sessionSlug]) }}"
                                                        class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-rally-accent/35 bg-rally-accent-soft p-3 text-left transition hover:border-rally-accent"
                                                    >
                                                        <span class="font-mono text-xs font-bold text-rally-accent tabular-nums">{{ $slot['start_label'] }}</span>
                                                        <div>
                                                            <div class="text-xs font-bold text-rally-accent">{{ $business->session_label ?: 'Open Play' }}</div>
                                                            <div class="text-[11px] text-rally-charcoal">Join drop-in →</div>
                                                        </div>
                                                    </a>
                                                @else
                                                    <div wire:key="m-slot-{{ $slot['key'] }}" class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-rally-accent/30 bg-rally-accent-soft p-3">
                                                        <span class="font-mono text-xs font-bold text-rally-accent tabular-nums">{{ $slot['start_label'] }}</span>
                                                        <div>
                                                            <div class="text-xs font-bold text-rally-accent">{{ $business->session_label ?: 'Open Play' }}</div>
                                                            <div class="text-[11px] text-rally-charcoal">Group session</div>
                                                        </div>
                                                    </div>
                                                @endif
                                            @elseif ($slot['status'] === 'pending_verification')
                                                <div wire:key="m-slot-{{ $slot['key'] }}" class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-slot-waitlist-border/60 bg-slot-waitlist-bg/65 p-3" aria-disabled="true">
                                                    <span class="font-mono text-xs font-bold text-slot-waitlist-fg tabular-nums">{{ $slot['start_label'] }}</span>
                                                    <div>
                                                        <div class="text-xs font-bold text-slot-waitlist-fg">Pending Hold</div>
                                                        <div class="text-[11px] text-slot-waitlist-fg/80">QR Verification</div>
                                                    </div>
                                                </div>
                                            @elseif ($slot['status'] === 'booked')
                                                <button
                                                    type="button"
                                                    @disabled($isPaused)
                                                    wire:key="m-slot-{{ $slot['key'] }}"
                                                    wire:click="openWaitlistSheet({{ $unit['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                    class="flex min-h-[84px] cursor-pointer flex-col justify-between rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg p-3 text-left transition active:scale-[0.98]"
                                                >
                                                    <div class="flex w-full items-center justify-between gap-1">
                                                        <span class="font-mono text-xs font-bold text-rally-charcoal tabular-nums">{{ $slot['start_label'] }}</span>
                                                        <span class="rounded-full bg-slot-waitlist-fg/12 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">#{{ $slot['waitlist_count'] }}</span>
                                                    </div>
                                                    <div>
                                                        <div class="text-xs font-bold text-slot-waitlist-fg">Join Queue</div>
                                                        <div class="text-[11px] text-slot-waitlist-fg/85">Claim #{{ $slot['waitlist_count'] + 1 }}</div>
                                                    </div>
                                                </button>
                                            @else
                                                <div wire:key="m-slot-{{ $slot['key'] }}" class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg p-3 opacity-90" aria-disabled="true">
                                                    <span class="font-mono text-xs font-bold text-slot-blocked-fg tabular-nums">{{ $slot['start_label'] }}</span>
                                                    <div>
                                                        <div class="text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</div>
                                                        <div class="text-[11px] text-rally-muted">On-site only</div>
                                                    </div>
                                                </div>
                                            @endif
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @endif
                @endif

                {{-- Business Rules Card --}}
                <div class="rounded-3xl border border-rally-border bg-rally-surface p-6">
                    <h3 class="text-sm font-bold text-rally-ink">Booking Rules &amp; Payment Policy</h3>
                    <ul class="mt-3 space-y-2 text-xs leading-relaxed text-rally-muted">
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
                <div class="sticky top-24 rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between pb-4">
                        <h2 class="text-lg font-bold tracking-tight text-rally-ink">
                            {{ $isFreeSelection ? 'Reserve Free Slot' : 'Hold & Pay Direct' }}
                        </h2>
                        <span class="rounded-full px-3 py-1 font-mono text-xs font-bold tabular-nums {{ $selectedHoursValue >= $business->max_daily_hours_per_customer ? 'bg-rally-accent text-white' : 'bg-rally-subtle text-rally-ink ring-1 ring-rally-border' }}">
                            {{ $selectedHoursLabel }} / {{ $business->max_daily_hours_per_customer }} hrs
                        </span>
                    </div>

                    <x-rally.section-divider class="mb-4" />

                    @if ($bookingError)
                        <div role="alert" class="mb-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-3 text-xs font-semibold text-slot-waitlist-fg">
                            <p>{{ $bookingError }}</p>
                            @if ($collisionSlot)
                                <button
                                    type="button"
                                    wire:click="openWaitlistSheet({{ $collisionSlot['bookable_unit_id'] }}, '{{ $collisionSlot['start_time'] }}')"
                                    class="mt-2 inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-rally-ink px-3 text-xs font-bold text-white transition hover:bg-rally-ink-deep"
                                >
                                    <span>Join Waitlist for {{ $collisionSlot['unit_name'] }} ({{ $collisionSlot['time_label'] }}) →</span>
                                </button>
                            @endif
                        </div>
                    @endif

                    {{-- Multi-Slot Summary --}}
                    <div class="space-y-2">
                        @if (count($selectedDetails) === 0)
                            <div class="rounded-2xl border border-dashed border-rally-border bg-rally-subtle px-4 py-5 text-center text-xs text-rally-muted">
                                Select up to {{ $business->max_daily_hours_per_customer }} hrs of <strong class="font-semibold text-slot-available-fg">Available</strong> slots to reserve.
                            </div>
                        @else
                            @foreach ($selectedDetails as $item)
                                <div wire:key="picked-{{ $item['key'] }}" class="flex items-center justify-between gap-2 rounded-xl border border-rally-accent/25 bg-rally-accent-soft px-3.5 py-2.5 text-xs">
                                    <div>
                                        <div class="font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['formatted_rate'] }}</div>
                                        <div class="font-mono text-[11px] font-semibold text-rally-accent tabular-nums">{{ $item['time_range'] }}</div>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="removeSelectedSlot('{{ $item['key'] }}')"
                                        aria-label="Remove {{ $item['unit_name'] }} {{ $item['time_range'] }}"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-rally-accent/25 bg-rally-surface text-rally-ink transition hover:bg-rally-accent hover:text-white"
                                    >
                                        ×
                                    </button>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between rounded-xl bg-rally-subtle px-3.5 py-2 text-xs font-bold text-rally-ink">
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
                            <label for="desktop-customer-name" class="block text-xs font-semibold text-rally-charcoal">Your Name</label>
                            <input
                                id="desktop-customer-name"
                                type="text"
                                wire:model="customerName"
                                required
                                placeholder="e.g. Camille Mendoza"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                            @error('customerName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="desktop-customer-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                            <input
                                id="desktop-customer-phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="[0-9]{10,13}"
                                maxlength="24"
                                data-digits-only
                                wire:model="customerPhone"
                                required
                                title="Enter 10 to 13 digits only (e.g. 09175550194)"
                                placeholder="09175550194"
                                oninput="const d = this.value.replace(/\D/g, ''); this.value = (d.length > 13 ? d.slice(-11) : d).slice(0, 13);"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                            @error('customerPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        @if (! $isFreeSelection && count($acceptedMethods) > 0)
                            <div>
                                <span class="block text-xs font-semibold text-rally-charcoal">Payment Method (Direct to Business)</span>
                                <div class="mt-1.5 grid gap-1.5 {{ count($acceptedMethods) === 1 ? 'grid-cols-1' : 'grid-cols-1 sm:grid-cols-2' }}">
                                    @foreach ($acceptedMethods as $method)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 text-xs font-semibold transition {{ $paymentMethod === $method->value ? 'border-rally-accent bg-rally-accent-soft text-rally-accent font-bold' : 'border-rally-border bg-rally-subtle text-rally-charcoal' }}">
                                            <input type="radio" name="desktop_payment_method" wire:model.live="paymentMethod" value="{{ $method->value }}" class="accent-rally-accent">
                                            <span>{{ $method->shortLabel() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @if ($selectedPaymentAccount && ($selectedPaymentAccount['account_name'] || $selectedPaymentAccount['account_number']))
                                    <div class="mt-2.5 rounded-xl border border-rally-border bg-rally-subtle px-3.5 py-2.5">
                                        <div class="text-[11px] font-semibold text-rally-muted">
                                            Send {{ $selectedPaymentAccount['channel_label'] }} Payment To
                                        </div>
                                        @if ($selectedPaymentAccount['account_name'])
                                            <div class="mt-0.5 text-sm font-bold text-rally-ink">
                                                {{ $selectedPaymentAccount['account_name'] }}
                                            </div>
                                        @endif
                                        @if ($selectedPaymentAccount['account_number'])
                                            <div class="mt-1 flex items-center justify-between gap-2">
                                                <div class="font-mono text-sm font-bold tracking-wide text-rally-accent tabular-nums">
                                                    {{ $selectedPaymentAccount['account_number'] }}
                                                </div>
                                                <button
                                                    type="button"
                                                    data-copy-text="{{ $selectedPaymentAccount['account_number'] }}"
                                                    data-copy-message="Account number copied!"
                                                    class="inline-flex min-h-8 shrink-0 cursor-pointer items-center rounded-lg border border-rally-border bg-rally-surface px-2.5 text-[11px] font-bold text-rally-ink transition hover:border-rally-accent hover:text-rally-accent"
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

                        <x-rally.button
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
                        </x-rally.button>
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
                    <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-rally-accent uppercase">
                                    {{ match ($activeBookingMode) {
                                        'short_time' => 'Short-Time Stay Packages',
                                        'per_day' => 'Per Day / Overnight Stays',
                                        default => 'Monthly Room & Unit Stays',
                                    } }}
                                </span>
                                <h2 class="mt-1 text-lg font-bold text-rally-ink">Choose Your Stay Dates</h2>
                            </div>
                            <span class="rounded-full bg-rally-subtle px-3 py-1 font-mono text-[11px] font-semibold text-rally-muted">
                                Check-in {{ $business->formattedCheckInTime() }} · Out {{ $business->formattedCheckOutTime() }}
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @if ($activeBookingMode === 'short_time')
                                <div>
                                    <label for="st-date" class="block text-xs font-semibold text-rally-charcoal">Check-In Date</label>
                                    <input id="st-date" type="date" wire:model.live="stayCheckInDate" min="{{ $minDate }}" max="{{ $maxDate }}" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm font-bold text-rally-ink">
                                </div>
                                <div>
                                    <label for="st-time" class="block text-xs font-semibold text-rally-charcoal">Check-In Time (24-Hr Supported)</label>
                                    <select id="st-time" wire:model.live="shortTimeStart" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm font-bold text-rally-ink">
                                        @for ($h = 0; $h < 24; $h++)
                                            @php $val = sprintf('%02d:00', $h); $lbl = \Carbon\CarbonImmutable::createFromTime($h, 0)->format('h:i A'); @endphp
                                            <option value="{{ $val }}">{{ $lbl }}</option>
                                        @endfor
                                    </select>
                                </div>
                            @elseif ($activeBookingMode === 'per_day')
                                <div>
                                    <label for="pd-in" class="block text-xs font-semibold text-rally-charcoal">Check-In Date</label>
                                    <input id="pd-in" type="date" wire:model.live="stayCheckInDate" min="{{ $minDate }}" max="{{ $maxDate }}" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm font-bold text-rally-ink">
                                </div>
                                <div>
                                    <label for="pd-out" class="block text-xs font-semibold text-rally-charcoal">Check-Out Date ({{ $stayNights }} {{ $stayNights === 1 ? 'night' : 'nights' }})</label>
                                    <input id="pd-out" type="date" wire:model.live="stayCheckOutDate" min="{{ \Carbon\CarbonImmutable::parse($stayCheckInDate)->addDay()->toDateString() }}" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm font-bold text-rally-ink">
                                </div>
                            @else
                                <div>
                                    <label for="pm-in" class="block text-xs font-semibold text-rally-charcoal">Move-In Date</label>
                                    <input id="pm-in" type="date" wire:model.live="stayCheckInDate" min="{{ $minDate }}" max="{{ $maxDate }}" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm font-bold text-rally-ink">
                                </div>
                                <div>
                                    <label for="pm-months" class="block text-xs font-semibold text-rally-charcoal">Duration</label>
                                    <select id="pm-months" wire:model.live="stayMonths" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm font-bold text-rally-ink">
                                        @for ($m = 1; $m <= 12; $m++)
                                            <option value="{{ $m }}">{{ $m }} {{ $m === 1 ? 'Month' : 'Months' }}</option>
                                        @endfor
                                    </select>
                                </div>
                            @endif
                        </div>

                        <p class="mt-3 font-mono text-xs font-semibold text-rally-muted">{{ $stayWindowLabel }}</p>
                    </div>

                    {{-- Available Rooms / Units List --}}
                    <div class="space-y-3">
                        @forelse ($stayUnits as $sUnit)
                            @php $isPickedUnit = $selectedStayUnitId === $sUnit['id']; @endphp
                            <div wire:key="stay-unit-{{ $activeBookingMode }}-{{ $sUnit['id'] }}" class="rounded-2xl border p-5 transition {{ $isPickedUnit ? 'border-rally-accent bg-rally-accent-soft/40 ring-1 ring-rally-accent' : 'border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]' }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-base font-bold text-rally-ink">{{ $sUnit['name'] }}</h3>
                                            <span class="rounded-full bg-rally-subtle px-2.5 py-0.5 font-mono text-[11px] font-semibold text-rally-muted">Up to {{ $sUnit['capacity'] }} guests</span>
                                            @if ($sUnit['available'])
                                                <x-rally.status-pill variant="confirmed">Available</x-rally.status-pill>
                                            @else
                                                <x-rally.status-pill variant="cancelled">Occupied</x-rally.status-pill>
                                            @endif
                                        </div>
                                        @if (! empty($sUnit['description']))
                                            <p class="mt-1 text-xs text-rally-muted">{{ $sUnit['description'] }}</p>
                                        @endif
                                    </div>

                                    @if ($activeBookingMode !== 'short_time')
                                        @php
                                            $mult = $activeBookingMode === 'per_day' ? $stayNights : $stayMonths;
                                            $stayCost = round(((float) $sUnit['rate']) * $mult, 2);
                                        @endphp
                                        <div class="text-right">
                                            <div class="font-mono text-lg font-bold text-rally-ink tabular-nums">
                                                {{ $stayCost <= 0 ? 'Free' : '₱'.number_format($stayCost, 0) }}
                                            </div>
                                            <div class="font-mono text-[11px] text-rally-muted tabular-nums">
                                                {{ $sUnit['formatted_rate'] }}{{ $activeBookingMode === 'per_day' ? '/night' : '/month' }}
                                            </div>
                                            <button
                                                type="button"
                                                wire:click="selectStayUnit({{ $sUnit['id'] }})"
                                                @disabled(! $sUnit['available'] || $isPaused)
                                                class="mt-2 inline-flex min-h-11 cursor-pointer items-center justify-center rounded-xl px-4 text-xs font-bold transition {{ $isPickedUnit ? 'bg-rally-ink text-white' : 'bg-rally-accent text-white hover:bg-rally-accent-hover' }} disabled:cursor-not-allowed disabled:opacity-45"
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
                                                class="flex min-h-14 cursor-pointer items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-left transition {{ $isPickedPkg ? 'border-rally-accent bg-rally-accent text-white' : ($pkg['available'] ? 'border-slot-available-border/60 bg-slot-available-bg/60 text-rally-ink hover:border-rally-accent' : 'border-rally-border bg-rally-subtle text-rally-muted opacity-55') }} disabled:cursor-not-allowed"
                                            >
                                                <div>
                                                    <div class="text-xs font-bold">{{ $pkg['label'] }}</div>
                                                    <div class="font-mono text-[11px] {{ $isPickedPkg ? 'text-white/85' : 'text-rally-muted' }}">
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
                            <div class="rounded-2xl border border-dashed border-rally-border bg-rally-surface p-8 text-center text-xs text-rally-muted">
                                No {{ strtolower($business->unitLabelPlural()) }} are configured for this booking mode yet.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Sticky Stay Checkout Rail --}}
                <aside class="lg:col-span-4">
                    <div class="sticky top-24 rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                        <h2 class="text-lg font-bold tracking-tight text-rally-ink">
                            {{ ($staySelectedSummary['is_free'] ?? false) ? 'Confirm Free Stay' : 'Hold & Pay Direct' }}
                        </h2>
                        <x-rally.section-divider class="my-4" />

                        @if ($bookingError)
                            <div role="alert" class="mb-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-3 text-xs font-semibold text-slot-waitlist-fg">
                                {{ $bookingError }}
                            </div>
                        @endif

                        @if ($staySelectedSummary)
                            <div class="space-y-2 rounded-2xl border border-rally-accent/25 bg-rally-accent-soft p-3.5 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-rally-ink">{{ $staySelectedSummary['unit_name'] }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] font-semibold text-rally-accent">{{ $staySelectedSummary['detail'] }}</div>
                                        @if (! empty($staySelectedSummary['breakdown']))
                                            <div class="mt-0.5 font-mono text-[11px] text-rally-muted">{{ $staySelectedSummary['breakdown'] }}</div>
                                        @endif
                                    </div>
                                    <button type="button" wire:click="clearStaySelection" aria-label="Clear selection" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-rally-accent/25 bg-rally-surface font-bold text-rally-ink">×</button>
                                </div>
                                <div class="flex items-center justify-between border-t border-rally-accent/20 pt-2 font-bold text-rally-ink">
                                    <span>Total Due (Direct to Owner)</span>
                                    <span class="font-mono text-sm tabular-nums">{{ $staySelectedSummary['formatted_total'] }}</span>
                                </div>
                            </div>
                        @else
                            <div class="rounded-2xl border border-dashed border-rally-border bg-rally-subtle px-4 py-5 text-center text-xs text-rally-muted">
                                Pick an <strong class="font-semibold text-slot-available-fg">Available</strong> {{ strtolower($business->unit_label) }} to hold your stay.
                            </div>
                        @endif

                        <form wire:submit="confirmStayBooking" class="mt-5 space-y-3.5">
                            <div>
                                <label for="stay-customer-name" class="block text-xs font-semibold text-rally-charcoal">Full Name</label>
                                <input id="stay-customer-name" type="text" wire:model="customerName" required placeholder="e.g. Juan Dela Cruz" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                                @error('customerName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="stay-customer-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                                <input id="stay-customer-phone" type="tel" inputmode="numeric" wire:model="customerPhone" required placeholder="09175550194" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm">
                                @error('customerPhone') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>

                            @if (! ($staySelectedSummary['is_free'] ?? false) && count($acceptedMethods) > 0)
                                <div>
                                    <span class="block text-xs font-semibold text-rally-charcoal">Direct Payment Channel</span>
                                    <div class="mt-1.5 grid grid-cols-2 gap-2">
                                        @foreach ($acceptedMethods as $mCase)
                                            <label wire:key="stay-pm-{{ $mCase->value }}" class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border px-3 text-xs font-bold transition {{ $paymentMethod === $mCase->value ? 'border-rally-accent bg-rally-accent text-white' : 'border-rally-border bg-rally-subtle text-rally-charcoal' }}">
                                                <input type="radio" wire:model.live="paymentMethod" value="{{ $mCase->value }}" class="sr-only">
                                                <span>{{ $mCase->shortLabel() }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <x-rally.button
                                type="submit"
                                variant="primary"
                                :arrow="true"
                                class="w-full justify-between"
                                :disabled="! $staySelectedSummary || $bookingBlocked"
                                wire:loading.attr="disabled"
                                wire:target="confirmStayBooking"
                            >
                                <span wire:loading.remove wire:target="confirmStayBooking">
                                    {{ ($staySelectedSummary['is_free'] ?? false) ? 'Confirm Free Stay' : 'Hold Stay & Proceed to Pay' }}
                                </span>
                                <span wire:loading wire:target="confirmStayBooking">Locking Stay...</span>
                            </x-rally.button>
                        </form>
                    </div>
                </aside>
            </div>
        @endif

        {{-- Mobile Floating Grouped Summary Bar --}}
        @if (count($selectedDetails) > 0)
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-white/12 bg-rally-ink-deep pt-3 pr-[max(1rem,env(safe-area-inset-right))] pb-[max(0.75rem,env(safe-area-inset-bottom))] pl-[max(1rem,env(safe-area-inset-left))] text-rally-on-dark shadow-[var(--shadow-rally-float)] lg:hidden">
                <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-rally-accent-light">
                            {{ count($selectedDetails) }} {{ count($selectedDetails) === 1 ? 'slot' : 'slots' }} · {{ $isFreeSelection ? 'Free' : '₱'.number_format($selectedTotalAmount, 0) }}
                        </div>
                        <div class="truncate font-mono text-[11px] text-rally-on-dark-muted">
                            @foreach ($groupedSummary as $uName => $timesList)
                                {{ $uName }}: {{ implode(' · ', $timesList) }}@if (! $loop->last) | @endif
                            @endforeach
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="openMobileBookingSheet"
                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-xl bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover"
                    >
                        <span>Continue</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- Mobile Booking Bottom Sheet --}}
        @if ($showMobileBookingSheet)
            <div
                class="fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] lg:hidden"
                wire:click.self="closeMobileBookingSheet"
            >
                <div class="rally-sheet-enter max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-3xl border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="mobile-booking-sheet-title">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <x-rally.status-pill variant="accent">{{ $isFreeSelection ? 'Free Reservation' : "Payment Hold ({$business->payment_hold_minutes}m)" }}</x-rally.status-pill>
                            <h3 id="mobile-booking-sheet-title" class="mt-2 text-xl font-bold tracking-tight text-rally-ink">Complete Reservation</h3>
                            <p class="mt-0.5 font-mono text-xs text-rally-muted">{{ $activeDateLabel }} · {{ $business->name }}</p>
                        </div>
                        <button type="button" wire:click="closeMobileBookingSheet" class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-rally-border text-rally-charcoal" aria-label="Close booking sheet">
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
                                    class="mt-2 inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-rally-ink px-3 text-xs font-bold text-white transition hover:bg-rally-ink-deep"
                                >
                                    <span>Join Waitlist for {{ $collisionSlot['unit_name'] }} ({{ $collisionSlot['time_label'] }}) →</span>
                                </button>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 space-y-2">
                        @if (count($selectedDetails) === 0)
                            <div class="rounded-xl border border-dashed border-rally-border bg-rally-subtle px-3.5 py-4 text-center text-xs text-rally-muted">
                                Your selected slot was taken or cleared. Tap <strong>Back</strong> to pick another open slot.
                            </div>
                        @else
                            @foreach ($selectedDetails as $item)
                                <div wire:key="sheet-picked-{{ $item['key'] }}" class="flex items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3.5 py-2.5 text-xs">
                                    <span class="font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['formatted_rate'] }}</span>
                                    <span class="font-mono font-semibold text-rally-charcoal tabular-nums">{{ $item['time_range'] }}</span>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between rounded-xl bg-rally-subtle px-3.5 py-2.5 text-xs font-bold text-rally-ink">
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
                            <label for="mobile-customer-name" class="block text-xs font-semibold text-rally-charcoal">Your Name</label>
                            <input
                                id="mobile-customer-name"
                                type="text"
                                wire:model="customerName"
                                required
                                placeholder="e.g. Camille Mendoza"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                            @error('customerName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="mobile-customer-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                            <input
                                id="mobile-customer-phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="[0-9]{10,13}"
                                maxlength="24"
                                data-digits-only
                                wire:model="customerPhone"
                                required
                                title="Enter 10 to 13 digits only (e.g. 09175550194)"
                                placeholder="09175550194"
                                oninput="const d = this.value.replace(/\D/g, ''); this.value = (d.length > 13 ? d.slice(-11) : d).slice(0, 13);"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                            @error('customerPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        @if (! $isFreeSelection && count($acceptedMethods) > 0)
                            <div>
                                <span class="block text-xs font-semibold text-rally-charcoal">Payment Method (Direct to Business)</span>
                                <div class="mt-1.5 grid gap-1.5 {{ count($acceptedMethods) === 1 ? 'grid-cols-1' : 'grid-cols-2' }}">
                                    @foreach ($acceptedMethods as $method)
                                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 text-xs font-semibold {{ $paymentMethod === $method->value ? 'border-rally-accent bg-rally-accent-soft text-rally-accent font-bold' : 'border-rally-border bg-rally-subtle text-rally-charcoal' }}">
                                            <input type="radio" name="mobile_payment_method" wire:model.live="paymentMethod" value="{{ $method->value }}" class="accent-rally-accent">
                                            <span>{{ $method->shortLabel() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @if ($selectedPaymentAccount && ($selectedPaymentAccount['account_name'] || $selectedPaymentAccount['account_number']))
                                    <div class="mt-2 rounded-xl border border-rally-border bg-rally-subtle px-3.5 py-2.5">
                                        <div class="text-[11px] font-semibold text-rally-muted">
                                            Send {{ $selectedPaymentAccount['channel_label'] }} Payment To
                                        </div>
                                        @if ($selectedPaymentAccount['account_name'])
                                            <div class="mt-0.5 text-sm font-bold text-rally-ink">
                                                {{ $selectedPaymentAccount['account_name'] }}
                                            </div>
                                        @endif
                                        @if ($selectedPaymentAccount['account_number'])
                                            <div class="mt-1 flex items-center justify-between gap-2">
                                                <div class="font-mono text-sm font-bold tracking-wide text-rally-accent tabular-nums">
                                                    {{ $selectedPaymentAccount['account_number'] }}
                                                </div>
                                                <button
                                                    type="button"
                                                    data-copy-text="{{ $selectedPaymentAccount['account_number'] }}"
                                                    data-copy-message="Account number copied!"
                                                    class="inline-flex min-h-8 shrink-0 cursor-pointer items-center rounded-lg border border-rally-border bg-rally-surface px-2.5 text-[11px] font-bold text-rally-ink"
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
                            <x-rally.button type="button" variant="ghost" wire:click="closeMobileBookingSheet" class="shrink-0 px-5">Back</x-rally.button>
                            <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1 justify-between whitespace-nowrap" :disabled="count($selectedSlots) === 0 || $bookingBlocked" wire:loading.attr="disabled" wire:target="confirmBooking">
                                {{ $isFreeSelection ? 'Confirm Free Slot' : 'Hold & Pay Direct' }}
                            </x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Waitlist Queue Bottom Sheet --}}
        @if ($showWaitlistSheet)
            <div
                class="fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
                wire:click.self="closeWaitlistSheet"
            >
                <div class="rally-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="waitlist-modal-heading">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border sm:hidden" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <x-rally.status-pill variant="waitlisted">Per-Slot Waitlist Queue</x-rally.status-pill>
                            <h3 id="waitlist-modal-heading" class="mt-2 text-xl font-bold tracking-tight text-rally-ink">Join Waitlist Queue</h3>
                            <p class="mt-1 font-mono text-xs font-medium text-rally-muted">
                                {{ $waitlistUnitName }} · {{ $waitlistTimeLabel }} · {{ $activeDateLabel }}
                            </p>
                        </div>
                        <button type="button" wire:click="closeWaitlistSheet" class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-rally-border text-rally-charcoal transition hover:bg-rally-subtle" aria-label="Close waitlist modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M5 5l10 10M15 5L5 15"/>
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 rounded-2xl border border-slot-waitlist-border/40 bg-slot-waitlist-bg/60 p-4">
                        <p class="text-sm font-bold text-slot-waitlist-fg">
                            You will be #{{ $waitlistNextRank }} in line for this slot.
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-rally-muted">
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
                            <label for="wl-customer-name" class="block text-xs font-semibold text-rally-charcoal">Your Name</label>
                            <input
                                id="wl-customer-name"
                                type="text"
                                wire:model="waitlistName"
                                required
                                placeholder="e.g. Marco Reyes"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                            @error('waitlistName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="wl-customer-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                            <input
                                id="wl-customer-phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="[0-9]{10,13}"
                                maxlength="24"
                                data-digits-only
                                wire:model="waitlistPhone"
                                required
                                title="Enter 10 to 13 digits only (e.g. 09182304411)"
                                placeholder="09182304411"
                                oninput="const d = this.value.replace(/\D/g, ''); this.value = (d.length > 13 ? d.slice(-11) : d).slice(0, 13);"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                            @error('waitlistPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex gap-3 pt-1">
                            <x-rally.button type="button" variant="ghost" wire:click="closeWaitlistSheet" class="shrink-0 px-5">Cancel</x-rally.button>
                            <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1 justify-between whitespace-nowrap" wire:loading.attr="disabled" wire:target="submitWaitlist">
                                <span wire:loading.remove wire:target="submitWaitlist">Join Waitlist</span>
                                <span wire:loading wire:target="submitWaitlist">Joining...</span>
                            </x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
