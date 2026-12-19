@php
    $featuredSlides = $facilities->flatMap(function (array $facility): array {
        $biz = $facility['business'];
        $first = $facility['slides'][0] ?? null;
        if ($first === null) {
            return [];
        }

        return [[
            'id' => 'feat-'.$biz->id.'-'.$first['id'],
            'url' => $first['url'],
            'caption' => $first['caption'],
            'category' => $first['category'],
            'business_name' => $biz->name,
            'business_category' => $biz->categoryLabel(),
            'address' => $biz->address,
            'starting_rate' => $facility['starting_rate'] > 0 ? 'From ₱'.number_format($facility['starting_rate'], 0) : 'Free',
            'units_label' => $facility['units_count'].' '.($facility['units_count'] === 1 ? $biz->unit_label : $biz->unitLabelPlural()),
            'book_url' => route('businesses.show', ['business' => $biz->slug]),
            'slides_count' => count($facility['slides']),
        ]];
    })->values()->all();
@endphp

<div>
    {{-- =====================================================================
         CINEMATIC FULL-WIDTH FEATURED SHOWROOM STAGE (Ken Burns + Story Progress)
    ====================================================================== --}}
    <section data-hero-spotlight class="myres-hero-band relative overflow-hidden text-white">
        <div wire:ignore class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-myres.court-backdrop variant="hero" class="h-full w-full opacity-55" />
            <div data-hero-spotlight-layer class="hero-spotlight absolute inset-0"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 pt-8 pb-10 sm:px-6 sm:pt-10 sm:pb-12 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.06] px-3 py-1 font-mono text-[10px] font-bold tracking-[0.14em] text-myres-accent-light uppercase">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-myres-accent-light"></span>
                        Interactive Facility Showroom
                    </span>
                    <h1 class="myres-hero-beat-1 font-display mt-2.5 text-3xl font-semibold tracking-[-0.025em] text-white uppercase leading-[0.95] sm:text-5xl">
                        Step inside <em class="italic text-myres-accent-light">every space.</em>
                    </h1>
                </div>
                <div class="myres-hero-beat-2 flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.06] px-3.5 py-2 font-mono text-xs font-semibold text-white tabular-nums">
                        {{ $facilities->count() }} {{ $facilities->count() === 1 ? 'facility' : 'facilities' }} · {{ $totalSlides }} {{ $totalSlides === 1 ? 'photo' : 'photos' }}
                    </span>
                    <x-myres.button :href="route('businesses.index')" variant="dark">
                        ← Directory
                    </x-myres.button>
                </div>
            </div>

            {{-- Featured Spotlight Cinema Stage --}}
            @if (count($featuredSlides) > 0)
                <div
                    wire:key="featured-stage-{{ md5($category.'|'.$search.'|'.count($featuredSlides)) }}"
                    x-data="{
                        slides: @js($featuredSlides),
                        current: 0,
                        direction: 1,
                        autoplay: true,
                        paused: false,
                        touchStartX: 0,
                        timer: null,
                        duration: 5400,
                        init() {
                            if (this.slides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                this.startTimer();
                            }
                        },
                        startTimer() {
                            this.stopTimer();
                            this.timer = setInterval(() => {
                                if (this.autoplay && !this.paused) this.next();
                            }, this.duration);
                        },
                        stopTimer() {
                            if (this.timer) clearInterval(this.timer);
                            this.timer = null;
                        },
                        next() {
                            this.direction = 1;
                            this.current = (this.current + 1) % this.slides.length;
                            if (this.autoplay) this.startTimer();
                        },
                        prev() {
                            this.direction = -1;
                            this.current = (this.current - 1 + this.slides.length) % this.slides.length;
                            if (this.autoplay) this.startTimer();
                        },
                        go(idx) {
                            this.direction = idx >= this.current ? 1 : -1;
                            this.current = idx;
                            if (this.autoplay) this.startTimer();
                        },
                        onTouchStart(e) {
                            this.touchStartX = e.changedTouches[0].clientX;
                        },
                        onTouchEnd(e) {
                            const dx = e.changedTouches[0].clientX - this.touchStartX;
                            if (Math.abs(dx) > 45) dx < 0 ? this.next() : this.prev();
                        }
                    }"
                    x-on:mouseenter="paused = true"
                    x-on:mouseleave="paused = false"
                    x-on:touchstart.passive="onTouchStart($event)"
                    x-on:touchend.passive="onTouchEnd($event)"
                    :class="{ 'myres-slideshow-paused': paused || !autoplay }"
                    style="--slide-duration: 5400ms;"
                    class="myres-hero-beat-3 relative mt-6 overflow-hidden rounded-[28px] border border-white/15 bg-myres-ink-deep shadow-[var(--shadow-myres-float)]"
                >
                    {{-- Segmented Story Progress Bars --}}
                    <div class="absolute top-3.5 right-4 left-4 z-20 flex items-center gap-1.5 sm:top-4 sm:right-6 sm:left-6">
                        <template x-for="(s, idx) in slides" :key="'prog-' + s.id">
                            <button
                                type="button"
                                x-on:click="go(idx)"
                                :aria-label="'Jump to ' + s.business_name"
                                class="group relative h-1.5 flex-1 cursor-pointer overflow-hidden rounded-full bg-white/25 transition hover:bg-white/40"
                            >
                                <span
                                    x-show="idx < current"
                                    class="absolute inset-0 rounded-full bg-white"
                                ></span>
                                <template x-if="idx === current">
                                    <span
                                        :key="'fill-' + current + '-' + autoplay"
                                        class="absolute inset-0 rounded-full bg-myres-accent-light"
                                        :class="autoplay ? 'myres-story-fill' : ''"
                                    ></span>
                                </template>
                            </button>
                        </template>
                    </div>

                    {{-- Widescreen Ken Burns Viewport (Stacked info card on mobile < 640px so text NEVER overlaps photo; floating glass overlay on sm+/lg+) --}}
                    <div class="relative">
                        <div class="relative aspect-[4/3] min-h-[240px] w-full overflow-hidden sm:aspect-[16/9] lg:h-[490px] lg:aspect-auto">
                            <template x-for="(slide, idx) in slides" :key="slide.id">
                                <div
                                    x-show="current === idx"
                                    x-transition:enter="transition duration-650 ease-[cubic-bezier(0.22,1.15,0.36,1)]"
                                    x-transition:enter-start="opacity-0 scale-105"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition duration-500 ease-in"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-98"
                                    class="absolute inset-0"
                                >
                                    <img
                                        :src="slide.url"
                                        :alt="slide.caption"
                                        class="myres-ken-burns h-full w-full object-cover"
                                    >
                                    {{-- Rich Cinematic Vignette --}}
                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/80 via-black/25 to-black/30 sm:from-black/90 sm:via-black/35"></div>
                                    <div class="pointer-events-none absolute inset-0 hidden bg-gradient-to-r from-black/65 via-transparent to-transparent sm:block"></div>

                                    {{-- Desktop / Tablet Floating Editorial Glass Overlay --}}
                                    <div class="absolute inset-x-6 bottom-6 z-10 hidden flex-col gap-4 sm:flex lg:flex-row lg:items-end lg:justify-between">
                                        <div class="max-w-xl rounded-[22px] border border-white/15 bg-black/45 p-5 backdrop-blur-md">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="rounded-full bg-myres-accent px-2.5 py-0.5 font-mono text-[10px] font-bold tracking-wider text-white uppercase" x-text="slide.business_category"></span>
                                                <span class="rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 font-mono text-[10px] font-semibold text-myres-accent-light" x-text="slide.category"></span>
                                                <span class="font-mono text-[11px] font-semibold text-white/80 tabular-nums" x-text="slide.starting_rate + ' · ' + slide.units_label"></span>
                                            </div>
                                            <h2 class="font-display mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl" x-text="slide.business_name"></h2>
                                            <p class="mt-1 text-sm leading-relaxed text-white/85" x-text="slide.caption"></p>
                                            <p class="mt-1 text-[11px] text-white/65" x-text="slide.address"></p>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2.5">
                                            <a
                                                :href="slide.book_url"
                                                class="myres-btn-shimmer group inline-flex min-h-12 items-center gap-3 rounded-[14px] bg-myres-accent px-5 text-sm font-bold text-white shadow-[var(--shadow-myres-accent)] transition duration-300 hover:bg-myres-accent-hover active:scale-[0.98]"
                                            >
                                                <span>Book This Space</span>
                                                <span class="inline-flex h-7 w-7 items-center justify-center rounded-[8px] bg-white text-myres-ink-deep transition-transform duration-300 group-hover:translate-x-0.5">→</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Floating Glass Controls (Top Right + Side Arrows) --}}
                            <div class="absolute top-8 right-3 z-20 flex items-center gap-1.5 sm:top-10 sm:right-6">
                                <span class="rounded-full border border-white/15 bg-black/50 px-2.5 py-1 font-mono text-[10px] font-bold text-white tabular-nums backdrop-blur-md sm:px-3 sm:py-1.5 sm:text-[11px]" x-text="(current + 1) + ' / ' + slides.length"></span>
                                <template x-if="slides.length > 1">
                                    <button
                                        type="button"
                                        x-on:click="autoplay = !autoplay; if (autoplay) startTimer(); else stopTimer();"
                                        class="inline-flex min-h-8 cursor-pointer items-center gap-1.5 rounded-full border border-white/15 bg-black/50 px-2.5 font-mono text-[10px] font-bold text-white backdrop-blur-md transition hover:bg-myres-accent sm:px-3"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full" :class="autoplay ? 'bg-emerald-400 animate-pulse' : 'bg-white/40'"></span>
                                        <span x-text="autoplay ? 'PLAYING' : 'PAUSED'"></span>
                                    </button>
                                </template>
                            </div>

                            <template x-if="slides.length > 1">
                                <div>
                                    <button
                                        type="button"
                                        x-on:click="prev()"
                                        aria-label="Previous featured facility"
                                        class="absolute top-1/2 left-2.5 z-20 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/45 text-xl font-bold text-white backdrop-blur-md transition duration-300 hover:scale-105 hover:bg-myres-accent sm:left-5 sm:h-12 sm:w-12"
                                    >‹</button>
                                    <button
                                        type="button"
                                        x-on:click="next()"
                                        aria-label="Next featured facility"
                                        class="absolute top-1/2 right-2.5 z-20 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/45 text-xl font-bold text-white backdrop-blur-md transition duration-300 hover:scale-105 hover:bg-myres-accent sm:right-5 sm:h-12 sm:w-12"
                                    >›</button>
                                </div>
                            </template>
                        </div>

                        {{-- Mobile Clean Stacked Info Panel (Zero overlap on 320px-639px phones) --}}
                        <div class="border-t border-white/12 bg-myres-ink-deep/95 p-4 sm:hidden">
                            <template x-if="slides[current]">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-full bg-myres-accent px-2.5 py-0.5 font-mono text-[10px] font-bold tracking-wider text-white uppercase" x-text="slides[current].business_category"></span>
                                        <span class="rounded-full border border-white/15 bg-white/10 px-2 py-0.5 font-mono text-[10px] font-semibold text-myres-accent-light" x-text="slides[current].category"></span>
                                        <span class="font-mono text-[11px] font-semibold text-white/80 tabular-nums" x-text="slides[current].starting_rate"></span>
                                    </div>
                                    <h2 class="font-display mt-2 text-xl font-bold tracking-tight text-white" x-text="slides[current].business_name"></h2>
                                    <p class="mt-1 text-xs leading-relaxed text-white/80" x-text="slides[current].caption"></p>
                                    <p class="mt-0.5 truncate text-[11px] text-white/55" x-text="slides[current].address"></p>
                                    <a
                                        :href="slides[current].book_url"
                                        class="myres-btn-shimmer mt-3.5 inline-flex min-h-12 w-full items-center justify-between rounded-[14px] bg-myres-accent px-4 text-sm font-bold text-white shadow-[var(--shadow-myres-accent)] transition active:scale-[0.98]"
                                    >
                                        <span>Book This Space</span>
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-[8px] bg-white text-myres-ink-deep">→</span>
                                    </a>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Search & Category Filter Bar --}}
            <div class="onda-dark-card mt-5 rounded-[20px] p-3 sm:p-4">
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-myres-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/><path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="search"
                            placeholder="Search facility name, city, or space…"
                            aria-label="Search showroom facilities"
                            class="h-11 w-full rounded-[12px] border border-white/14 bg-myres-ink-deep/90 pl-10 pr-4 text-base text-white placeholder:text-myres-on-dark-muted focus:border-myres-accent-light focus:outline-none sm:text-sm"
                        >
                    </div>

                    <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5 sm:pb-0">
                        <button
                            type="button"
                            wire:click="setCategory('all')"
                            class="min-h-11 shrink-0 cursor-pointer rounded-[12px] px-3.5 text-xs font-bold transition {{ $category === 'all' ? 'bg-myres-accent text-white' : 'border border-white/14 bg-myres-ink-deep/80 text-myres-on-dark-muted hover:text-white' }}"
                        >
                            All Categories
                        </button>
                        @foreach ($categories as $cat)
                            <button
                                type="button"
                                wire:key="sr-cat-{{ $cat->id }}"
                                wire:click="setCategory('{{ $cat->slug }}')"
                                class="min-h-11 shrink-0 cursor-pointer rounded-[12px] px-3.5 text-xs font-bold transition {{ $category === $cat->slug ? 'bg-myres-accent text-white' : 'border border-white/14 bg-myres-ink-deep/80 text-myres-on-dark-muted hover:text-white' }}"
                            >
                                {{ $cat->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         PER-FACILITY CINEMATIC SLIDESHOW CARDS (Ken Burns + Story Progress + Swipe)
    ====================================================================== --}}
    <section class="mx-auto max-w-7xl px-4 py-10 pb-20 sm:px-6 lg:px-8">
        @if ($facilities->isEmpty())
            <div class="rounded-[28px] border border-dashed border-myres-border bg-myres-surface p-12 text-center shadow-[var(--shadow-myres-card)]">
                <h2 class="font-display text-xl font-bold text-myres-ink">No showroom galleries yet</h2>
                <p class="mt-2 text-sm text-myres-muted">
                    @if ($category !== 'all' || trim($search) !== '')
                        No facilities matched your filter. Try clearing your filters to view all spaces.
                    @else
                        Partner facilities will appear here as soon as business owners upload their showroom pictures.
                    @endif
                </p>
                <div class="mt-5 flex justify-center gap-3">
                    @if ($category !== 'all' || trim($search) !== '')
                        <x-myres.button type="button" wire:click="clearFilters" variant="secondary">Clear Filters</x-myres.button>
                    @endif
                    <x-myres.button :href="route('businesses.index')" variant="primary" :arrow="true">Browse All Venues</x-myres.button>
                </div>
            </div>
        @else
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <span class="font-mono text-[11px] font-bold tracking-[0.12em] text-myres-accent uppercase">All Partner Galleries</span>
                    <h2 class="font-display mt-1 text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">Explore Every Facility Up Close</h2>
                </div>
                <span class="text-xs text-myres-muted">Hover to pause · Swipe or tap thumbnails to switch slides</span>
            </div>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">
                @foreach ($facilities as $idx => $facility)
                    @php
                        /** @var \App\Models\Business $biz */
                        $biz = $facility['business'];
                        $slides = $facility['slides'];
                    @endphp
                    <article
                        wire:key="showroom-biz-{{ $biz->id }}"
                        style="--showroom-delay: {{ ($idx % 6) * 70 }}ms; --slide-duration: 4800ms;"
                        x-data="{
                            slides: @js($slides),
                            current: 0,
                            autoplay: true,
                            paused: false,
                            lightbox: false,
                            touchStartX: 0,
                            timer: null,
                            init() {
                                if (this.slides.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                    // Slight per-card stagger so slideshows feel organic rather than robotic
                                    setTimeout(() => this.startTimer(), {{ ($idx % 4) * 750 }});
                                }
                            },
                            startTimer() {
                                this.stopTimer();
                                this.timer = setInterval(() => {
                                    if (this.autoplay && !this.paused && !this.lightbox) this.next();
                                }, 4800);
                            },
                            stopTimer() {
                                if (this.timer) clearInterval(this.timer);
                                this.timer = null;
                            },
                            next() {
                                this.current = (this.current + 1) % this.slides.length;
                                if (this.autoplay) this.startTimer();
                            },
                            prev() {
                                this.current = (this.current - 1 + this.slides.length) % this.slides.length;
                                if (this.autoplay) this.startTimer();
                            },
                            go(i) {
                                this.current = i;
                                if (this.autoplay) this.startTimer();
                            },
                            onTouchStart(e) {
                                this.touchStartX = e.changedTouches[0].clientX;
                            },
                            onTouchEnd(e) {
                                const dx = e.changedTouches[0].clientX - this.touchStartX;
                                if (Math.abs(dx) > 40) dx < 0 ? this.next() : this.prev();
                            }
                        }"
                        x-on:mouseenter="paused = true"
                        x-on:mouseleave="paused = false"
                        x-on:keydown.escape.window="lightbox = false"
                        :class="{ 'myres-slideshow-paused': paused || !autoplay || lightbox }"
                        class="myres-showroom-card group/card flex flex-col overflow-hidden rounded-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]"
                    >
                        {{-- Animated Ken Burns Slideshow Viewport --}}
                        <div
                            x-on:touchstart.passive="onTouchStart($event)"
                            x-on:touchend.passive="onTouchEnd($event)"
                            class="relative aspect-[4/3] w-full overflow-hidden bg-myres-ink-deep sm:aspect-[16/10]"
                        >
                            {{-- Segmented Story Progress Bars --}}
                            <template x-if="slides.length > 1">
                                <div class="absolute top-3 right-3.5 left-3.5 z-20 flex items-center gap-1.5">
                                    <template x-for="(s, pIdx) in slides" :key="'cp-' + s.id">
                                        <button
                                            type="button"
                                            x-on:click="go(pIdx)"
                                            :aria-label="'Slide ' + (pIdx + 1)"
                                            class="relative h-1 flex-1 cursor-pointer overflow-hidden rounded-full bg-white/30"
                                        >
                                            <span x-show="pIdx < current" class="absolute inset-0 rounded-full bg-white"></span>
                                            <template x-if="pIdx === current">
                                                <span
                                                    :key="'cfill-' + current + '-' + autoplay"
                                                    class="absolute inset-0 rounded-full bg-myres-accent-light"
                                                    :class="autoplay ? 'myres-story-fill' : ''"
                                                ></span>
                                            </template>
                                        </button>
                                    </template>
                                </div>
                            </template>

                            <template x-for="(slide, sIdx) in slides" :key="slide.id">
                                <div
                                    x-show="current === sIdx"
                                    x-transition:enter="transition duration-600 ease-[cubic-bezier(0.22,1.15,0.36,1)]"
                                    x-transition:enter-start="opacity-0 scale-105"
                                    x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition duration-450 ease-in"
                                    x-transition:leave-start="opacity-100 scale-100"
                                    x-transition:leave-end="opacity-0 scale-97"
                                    class="absolute inset-0"
                                >
                                    <img
                                        :src="slide.url"
                                        :alt="slide.caption"
                                        x-on:click="lightbox = true"
                                        class="myres-ken-burns h-full w-full cursor-zoom-in object-cover"
                                    >
                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-black/25"></div>
                                    <div class="absolute right-3.5 bottom-3.5 left-3.5 z-10 flex items-end justify-between gap-2 text-white">
                                        <div class="min-w-0 rounded-2xl border border-white/12 bg-black/40 px-3.5 py-2 backdrop-blur-md">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="rounded-full bg-myres-accent px-2 py-0.5 font-mono text-[9px] font-bold tracking-wider uppercase" x-text="slide.category"></span>
                                                <template x-if="slide.unit_name">
                                                    <span class="font-mono text-[10px] font-semibold text-myres-accent-light" x-text="slide.unit_name"></span>
                                                </template>
                                            </div>
                                            <p class="mt-1 truncate text-xs font-bold sm:text-sm" x-text="slide.caption"></p>
                                        </div>
                                        <span class="shrink-0 rounded-full border border-white/15 bg-black/50 px-2.5 py-1 font-mono text-[11px] font-bold tabular-nums backdrop-blur-md" x-text="(current + 1) + ' / ' + slides.length"></span>
                                    </div>
                                </div>
                            </template>

                            {{-- Top Overlay Badges & Controls --}}
                            <div class="absolute top-6 right-3.5 left-3.5 z-20 flex items-center justify-between gap-2">
                                <span class="rounded-full border border-white/15 bg-black/45 px-3 py-1 font-mono text-[10px] font-bold text-myres-accent-light backdrop-blur-md">
                                    {{ $biz->categoryLabel() }}
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <template x-if="slides.length > 1">
                                        <button
                                            type="button"
                                            x-on:click="autoplay = !autoplay; if (autoplay) startTimer(); else stopTimer();"
                                            class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-full border border-white/15 bg-black/45 px-2.5 font-mono text-[10px] font-bold text-white backdrop-blur-md transition hover:bg-myres-accent"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full" :class="autoplay ? 'bg-emerald-400 animate-pulse' : 'bg-white/40'"></span>
                                            <span x-text="autoplay ? 'Auto' : 'Paused'"></span>
                                        </button>
                                    </template>
                                    <button
                                        type="button"
                                        x-on:click="lightbox = true"
                                        aria-label="Zoom photo"
                                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border border-white/15 bg-black/45 text-white backdrop-blur-md transition hover:scale-105 hover:bg-myres-accent"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="9" r="5.5"/><path d="m16 16-3-3M9 6.5v5M6.5 9h5"/></svg>
                                    </button>
                                </div>
                            </div>

                            {{-- Prev / Next Glass Arrows --}}
                            <template x-if="slides.length > 1">
                                <div>
                                    <button
                                        type="button"
                                        x-on:click="prev()"
                                        aria-label="Previous slide"
                                        class="absolute top-1/2 left-3 z-20 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/45 text-lg font-bold text-white opacity-90 backdrop-blur-md transition duration-300 hover:scale-110 hover:bg-myres-accent sm:opacity-0 sm:group-hover/card:opacity-100"
                                    >‹</button>
                                    <button
                                        type="button"
                                        x-on:click="next()"
                                        aria-label="Next slide"
                                        class="absolute top-1/2 right-3 z-20 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/45 text-lg font-bold text-white opacity-90 backdrop-blur-md transition duration-300 hover:scale-110 hover:bg-myres-accent sm:opacity-0 sm:group-hover/card:opacity-100"
                                    >›</button>
                                </div>
                            </template>
                        </div>

                        {{-- Interactive Thumbnail Filmstrip Selector (up to 5 photos, snap scroll on mobile) --}}
                        @if (count($slides) > 1)
                            <div class="no-scrollbar flex snap-x snap-mandatory items-center gap-2 border-b border-myres-border bg-myres-subtle/80 px-3.5 py-2.5 overflow-x-auto sm:px-4">
                                <template x-for="(thumb, tIdx) in slides" :key="'th-' + thumb.id">
                                    <button
                                        type="button"
                                        x-on:click="go(tIdx)"
                                        class="relative h-12 w-18 shrink-0 snap-start cursor-pointer overflow-hidden rounded-xl border-2 transition duration-300 ease-[cubic-bezier(0.22,1.15,0.36,1)] sm:w-20"
                                        :class="current === tIdx ? 'border-myres-accent scale-105 shadow-sm ring-2 ring-myres-accent/25' : 'border-transparent opacity-55 hover:opacity-100 hover:scale-[1.03]'"
                                        :aria-label="'View photo ' + (tIdx + 1)"
                                    >
                                        <img :src="thumb.url" :alt="thumb.caption" class="h-full w-full object-cover">
                                    </button>
                                </template>
                            </div>
                        @endif

                        {{-- Facility Details & Direct Booking CTA --}}
                        <div class="flex flex-1 flex-col justify-between gap-4 p-4 sm:p-5">
                            <div>
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <h3 class="font-display text-lg font-bold tracking-tight text-myres-ink sm:text-xl">{{ $biz->name }}</h3>
                                        <p class="mt-0.5 text-xs text-myres-muted">{{ $biz->address }}</p>
                                    </div>
                                    <div class="shrink-0 text-right font-mono">
                                        <div class="text-sm font-bold text-myres-ink tabular-nums">
                                            {{ $facility['starting_rate'] > 0 ? 'From ₱'.number_format($facility['starting_rate'], 0) : 'Free' }}
                                        </div>
                                        <div class="text-[11px] text-myres-muted tabular-nums">
                                            {{ $facility['units_count'] }} {{ $facility['units_count'] === 1 ? $biz->unit_label : $biz->unitLabelPlural() }}
                                        </div>
                                    </div>
                                </div>
                                @if ($biz->description)
                                    <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-myres-charcoal">{{ $biz->description }}</p>
                                @endif
                            </div>

                            <div class="flex flex-col gap-3 border-t border-myres-border pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <span class="font-mono text-[11px] font-semibold text-myres-muted">
                                    Open {{ $biz->formattedOperatingHours() }}
                                </span>
                                <x-myres.button :href="route('businesses.show', ['business' => $biz->slug])" variant="primary" :arrow="true" class="w-full justify-between sm:w-auto">
                                    Book This Facility
                                </x-myres.button>
                            </div>
                        </div>

                        {{-- Fullscreen Cinema Lightbox Modal (Touch-swipe + safe-area mobile friendly) --}}
                        <div
                            x-show="lightbox"
                            x-cloak
                            x-transition:enter="transition ease-out duration-450"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition ease-in duration-450"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            x-on:click.self="lightbox = false"
                            class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/90 p-0 backdrop-blur-md sm:items-center sm:p-6"
                            role="dialog"
                            aria-modal="true"
                        >
                            <div
                                x-show="lightbox"
                                x-on:touchstart.passive="onTouchStart($event)"
                                x-on:touchend.passive="onTouchEnd($event)"
                                x-transition:enter="transition duration-500 ease-[cubic-bezier(0.22,1.15,0.36,1)]"
                                x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition duration-450 ease-in"
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                                class="relative max-h-[94dvh] w-full max-w-5xl overflow-y-auto rounded-t-[28px] border border-white/15 bg-myres-surface pb-[env(safe-area-inset-bottom)] shadow-[var(--shadow-myres-float)] sm:rounded-[28px] sm:pb-0"
                            >
                                <div class="relative bg-myres-ink-deep">
                                    <img :src="slides[current]?.url" :alt="slides[current]?.caption" class="mx-auto max-h-[58dvh] w-full object-contain sm:max-h-[68dvh]">
                                    <button type="button" x-on:click="lightbox = false" aria-label="Close lightbox" class="absolute top-3 right-3 inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-white/20 bg-black/60 text-white backdrop-blur-md transition hover:bg-myres-accent">✕</button>
                                    <template x-if="slides.length > 1">
                                        <div>
                                            <button type="button" x-on:click="prev()" aria-label="Previous" class="absolute top-1/2 left-3 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/60 text-xl text-white backdrop-blur-md transition hover:bg-myres-accent">‹</button>
                                            <button type="button" x-on:click="next()" aria-label="Next" class="absolute top-1/2 right-3 inline-flex h-11 w-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/60 text-xl text-white backdrop-blur-md transition hover:bg-myres-accent">›</button>
                                        </div>
                                    </template>
                                </div>
                                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                                    <div class="min-w-0">
                                        <div class="font-mono text-[10px] font-bold text-myres-accent uppercase" x-text="slides[current]?.category + ' · ' + (current + 1) + ' / ' + slides.length"></div>
                                        <div class="font-display text-base font-bold text-myres-ink" x-text="slides[current]?.caption"></div>
                                    </div>
                                    <x-myres.button :href="route('businesses.show', ['business' => $biz->slug])" variant="primary" :arrow="true" class="w-full justify-between sm:w-auto">
                                        Book {{ $biz->name }}
                                    </x-myres.button>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
