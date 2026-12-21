@php
    $authUser = auth()->user();
    $isOwnerOrAdmin = $authUser?->isBusinessOwner() || $authUser?->isSuperAdmin();
    $business = $authUser?->business;
    $unitLabel = $business?->unit_label ?: 'Unit';

    $chapters = [
        [
            'index' => 1,
            'time' => 0,
            'timestamp' => '0:00',
            'title' => 'Welcome & Owner Portal Tour',
            'summary' => 'Navigate Today\'s Agenda, live metrics, and daily booking controls.',
        ],
        [
            'index' => 2,
            'time' => 12.99,
            'timestamp' => '0:13',
            'title' => 'Adding Rooms, Courts & Spaces',
            'summary' => 'Create bookable units, set slot duration, and manage active availability.',
        ],
        [
            'index' => 3,
            'time' => 26.99,
            'timestamp' => '0:27',
            'title' => 'Setting Prices & Rates',
            'summary' => 'Update per-slot pricing, 30-min upsell rates, and consumable deposits.',
        ],
        [
            'index' => 4,
            'time' => 41.52,
            'timestamp' => '0:42',
            'title' => 'Payment Setup & Verification',
            'summary' => 'Configure GCash/Maya/Bank accounts and Auto-Confirm vs. Manual Approval.',
        ],
        [
            'index' => 5,
            'time' => 56.77,
            'timestamp' => '0:57',
            'title' => 'Showroom Pictures & Daily Ops',
            'summary' => 'Upload up to 5 Showroom photos, block walk-ins in 1 tap, and scan QR passes.',
        ],
        [
            'index' => 6,
            'time' => 70.79,
            'timestamp' => '1:11',
            'title' => 'Quick Recap & Support',
            'summary' => 'Checklist for going live and where to download the printable PDF manual.',
        ],
    ];
@endphp

<x-layouts.staff portal="owner" title="System Manual & Video Guide | myreservation.space">
    <section
        class="mx-auto max-w-[1440px] px-4 py-6 pb-24 sm:px-6 lg:px-8"
        x-data="{
            chapters: @js($chapters),
            activeIndex: 0,
            isPlaying: false,
            playbackRate: 1,
            currentSeconds: 0,
            playOrToggle() {
                const video = this.$refs.player;
                if (!video) return;
                if (video.paused || video.ended) {
                    if (video.ended) {
                        video.currentTime = 0;
                    }
                    video.playbackRate = this.playbackRate;
                    video.play().catch(() => {});
                } else {
                    video.pause();
                }
            },
            jumpTo(seconds, index) {
                const video = this.$refs.player;
                if (!video) return;
                this.activeIndex = index;
                video.currentTime = seconds;
                video.playbackRate = this.playbackRate;
                video.play().catch(() => {});
            },
            setSpeed(rate) {
                this.playbackRate = rate;
                const video = this.$refs.player;
                if (video) {
                    video.playbackRate = rate;
                }
            },
            syncChapter() {
                const video = this.$refs.player;
                if (!video) return;
                const t = video.currentTime || 0;
                this.currentSeconds = Math.floor(t);
                let matched = 0;
                for (let i = 0; i < this.chapters.length; i++) {
                    if (t >= this.chapters[i].time) {
                        matched = i;
                    }
                }
                this.activeIndex = matched;
            },
            formatTime(sec) {
                const mins = Math.floor(sec / 60);
                const rem = Math.floor(sec % 60);
                return mins + ':' + String(rem).padStart(2, '0');
            }
        }"
    >
        {{-- Page Header --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <span class="font-mono text-xs font-bold tracking-wider text-myres-accent uppercase">Owner Training &amp; Quick Start</span>
                <h1 class="font-display mt-1 text-2xl font-bold tracking-[-0.025em] text-myres-ink sm:text-3xl">
                    Business Owner System Manual
                </h1>
                <p class="mt-1.5 text-sm leading-relaxed text-myres-muted">
                    Watch the 1-minute interactive walkthrough to configure your {{ strtolower($unitLabel) }}s, update pricing, set up direct GCash/Maya QR verification, and showcase your facility.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center sm:gap-2.5">
                @if ($isOwnerOrAdmin)
                    <a
                        href="{{ route('owner.settings') }}"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-[12px] bg-myres-accent px-4 text-xs font-bold text-white shadow-xs transition hover:bg-myres-accent-hover sm:w-auto"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2M4.3 4.3l1.4 1.4M14.3 14.3l1.4 1.4M15.7 4.3l-1.4 1.4M5.7 14.3l-1.4 1.4"/>
                        </svg>
                        <span>Open Settings &amp; Pricing</span>
                    </a>
                    <a
                        href="{{ route('owner.showroom') }}"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-[12px] border border-myres-border bg-myres-surface px-4 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent sm:w-auto"
                    >
                        <svg class="h-4 w-4 shrink-0 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2.5" y="4" width="15" height="12" rx="2"/><circle cx="7.5" cy="8.5" r="1.2"/><path d="m17.5 13-4-4-6.5 7"/>
                        </svg>
                        <span>Manage Showroom Pictures</span>
                    </a>
                @endif
                <a
                    href="{{ route('owner.manual') }}"
                    download="myreservation-space-business-owner-manual.pdf"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-[12px] border border-myres-border bg-myres-surface px-4 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent sm:w-auto"
                >
                    <svg class="h-4 w-4 shrink-0 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 3v10m0 0-3.5-3.5M10 13l3.5-3.5M4 16h12"/>
                    </svg>
                    <span>Download PDF Manual</span>
                </a>
            </div>
        </div>

        {{-- Featured Video Player + Chapter Side Rail --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Video Player Card --}}
            <div class="lg:col-span-8">
                <div class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                    <div class="relative bg-myres-ink-deep">
                        <video
                            id="owner-guide-video"
                            x-ref="player"
                            controls
                            playsinline
                            preload="metadata"
                            poster="{{ asset('videos/business-owner-guide-poster.jpg') }}?v={{ @filemtime(public_path('videos/business-owner-guide-poster.jpg')) ?: 2 }}"
                            @timeupdate="syncChapter()"
                            @play="isPlaying = true"
                            @pause="isPlaying = false"
                            @ended="isPlaying = false"
                            class="aspect-video w-full bg-myres-ink-deep object-contain"
                        >
                            <source src="{{ asset('videos/business-owner-guide.mp4') }}?v={{ @filemtime(public_path('videos/business-owner-guide.mp4')) ?: 2 }}" type="video/mp4">
                            Your browser does not support HTML5 video playback. You can download the PDF manual above.
                        </video>
                    </div>

                    {{-- Player Controls Bar --}}
                    <div class="flex flex-col gap-3 border-t border-myres-border bg-myres-surface p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:gap-3">
                            <button
                                type="button"
                                @click="playOrToggle()"
                                class="inline-flex min-h-11 w-full cursor-pointer touch-manipulation items-center justify-center gap-2 rounded-[12px] bg-myres-accent px-5 text-xs font-bold text-white shadow-xs transition hover:bg-myres-accent-hover sm:w-auto"
                            >
                                <svg x-show="!isPlaying" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M6.5 4.8 15.5 10l-9 5.2V4.8Z"/>
                                </svg>
                                <svg x-show="isPlaying" x-cloak class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <rect x="5" y="4.5" width="3.5" height="11" rx="1"/><rect x="11.5" y="4.5" width="3.5" height="11" rx="1"/>
                                </svg>
                                <span x-text="isPlaying ? 'Pause Tutorial Video' : 'Play Tutorial Video'">Play Tutorial Video</span>
                            </button>

                            <div class="min-w-0">
                                <div class="font-mono text-[10px] font-bold tracking-wider text-myres-muted uppercase">Now Playing</div>
                                <div class="truncate text-xs font-bold text-myres-ink" x-text="chapters[activeIndex]?.timestamp + ' · ' + chapters[activeIndex]?.title">
                                    0:00 · Welcome &amp; Owner Portal Tour
                                </div>
                            </div>
                        </div>

                        <div class="flex w-full items-center justify-between gap-1.5 border-t border-myres-border pt-3 sm:w-auto sm:justify-start sm:border-t-0 sm:pt-0" role="group" aria-label="Playback speed">
                            <span class="mr-1 font-mono text-[11px] font-semibold text-myres-muted">Speed:</span>
                            <div class="flex items-center gap-1.5">
                            @foreach ([1 => '1x', 1.25 => '1.25x', 1.5 => '1.5x'] as $rate => $label)
                                <button
                                    type="button"
                                    @click="setSpeed({{ $rate }})"
                                    :class="playbackRate === {{ $rate }}
                                        ? 'border-myres-accent bg-myres-accent text-white'
                                        : 'border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent'"
                                    class="inline-flex min-h-11 min-w-11 cursor-pointer touch-manipulation items-center justify-center rounded-[10px] border px-3 font-mono text-xs font-bold transition"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Video Chapters Rail --}}
            <aside class="lg:col-span-4" aria-label="Video chapters">
                <div class="flex h-full flex-col rounded-[24px] border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-5">
                    <div class="flex items-center justify-between gap-2 border-b border-myres-border pb-3.5">
                        <div>
                            <h2 class="font-display text-base font-bold text-myres-ink">Video Chapters</h2>
                            <p class="mt-0.5 text-xs text-myres-muted">Tap any topic to jump straight to that step.</p>
                        </div>
                        <span class="rounded-full bg-myres-accent-soft px-2.5 py-1 font-mono text-[11px] font-bold text-myres-accent">
                            6 Chapters
                        </span>
                    </div>

                    <div class="mt-3.5 space-y-2">
                        @foreach ($chapters as $idx => $chapter)
                            <button
                                type="button"
                                @click="jumpTo({{ $chapter['time'] }}, {{ $idx }})"
                                :aria-current="activeIndex === {{ $idx }} ? 'true' : 'false'"
                                :class="activeIndex === {{ $idx }}
                                    ? 'border-myres-accent bg-myres-accent-soft/80 ring-1 ring-myres-accent/30'
                                    : 'border-myres-border bg-myres-surface hover:border-myres-accent/50 hover:bg-myres-subtle'"
                                class="flex min-h-14 w-full cursor-pointer items-start gap-3 rounded-[16px] border p-3 text-left transition"
                            >
                                <span
                                    :class="activeIndex === {{ $idx }}
                                        ? 'bg-myres-accent text-white'
                                        : 'bg-myres-subtle text-myres-ink'"
                                    class="mt-0.5 inline-flex shrink-0 items-center justify-center rounded-lg px-2 py-1 font-mono text-[11px] font-bold tabular-nums transition"
                                >
                                    {{ $chapter['timestamp'] }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-bold text-myres-ink">
                                        {{ $chapter['index'] }}. {{ $chapter['title'] }}
                                    </span>
                                    <span class="mt-0.5 block text-[11px] leading-snug text-myres-muted">
                                        {{ $chapter['summary'] }}
                                    </span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>

        {{-- Companion Quick-Start Cards --}}
        <div class="mt-8">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="font-mono text-[11px] font-bold tracking-wider text-myres-accent uppercase">Step-by-Step Companion</span>
                    <h2 class="font-display mt-0.5 text-lg font-bold text-myres-ink sm:text-xl">
                        Quick Action Setup Guides
                    </h2>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-3">
                {{-- Card 1: Add Rooms / Spaces --}}
                <article class="flex flex-col justify-between rounded-[24px] border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-6">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-myres-accent-soft font-mono text-sm font-bold text-myres-accent">
                                01
                            </span>
                            <h3 class="font-display text-base font-bold text-myres-ink">
                                How to Add Rooms / Spaces
                            </h3>
                        </div>
                        <ol class="mt-4 space-y-2.5 text-xs leading-relaxed text-myres-charcoal">
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">1.</span>
                                <span>Open <strong>Settings &amp; Payments</strong> from your left menu.</span>
                            </li>
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">2.</span>
                                <span>Scroll to <strong>Bookable {{ $unitLabel }}s</strong> and enter a clear name (e.g. Court 1, Studio A, Chair 2).</span>
                            </li>
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">3.</span>
                                <span>Set slot duration, capacity, and save — new slots appear live on your public booking page immediately.</span>
                            </li>
                        </ol>
                    </div>
                    @if ($isOwnerOrAdmin)
                        <div class="mt-5 border-t border-myres-border pt-4">
                            <a href="{{ route('owner.settings') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:bg-myres-accent hover:text-white">
                                <span>Go to Settings &amp; Units</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    @endif
                </article>

                {{-- Card 2: Set & Update Prices --}}
                <article class="flex flex-col justify-between rounded-[24px] border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-6">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-myres-accent-soft font-mono text-sm font-bold text-myres-accent">
                                02
                            </span>
                            <h3 class="font-display text-base font-bold text-myres-ink">
                                How to Set &amp; Update Prices
                            </h3>
                        </div>
                        <ol class="mt-4 space-y-2.5 text-xs leading-relaxed text-myres-charcoal">
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">1.</span>
                                <span>Open <strong>Settings &amp; Payments</strong> and locate any active room, court, or space.</span>
                            </li>
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">2.</span>
                                <span>Adjust the per-slot rate in pesos (₱) and confirm your operating hours and payment hold timer.</span>
                            </li>
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">3.</span>
                                <span>Upload your <strong>GCash</strong> or <strong>Maya</strong> QR image so customers pay directly to you with 0% commission.</span>
                            </li>
                        </ol>
                    </div>
                    @if ($isOwnerOrAdmin)
                        <div class="mt-5 border-t border-myres-border pt-4">
                            <a href="{{ route('owner.settings') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:bg-myres-accent hover:text-white">
                                <span>Update Rates &amp; QR</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    @endif
                </article>

                {{-- Card 3: Upload Showroom Pictures --}}
                <article class="flex flex-col justify-between rounded-[24px] border border-myres-border bg-myres-surface p-4 shadow-[var(--shadow-myres-card)] sm:p-6">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-myres-accent-soft font-mono text-sm font-bold text-myres-accent">
                                03
                            </span>
                            <h3 class="font-display text-base font-bold text-myres-ink">
                                How to Upload Showroom Pictures
                            </h3>
                        </div>
                        <ol class="mt-4 space-y-2.5 text-xs leading-relaxed text-myres-charcoal">
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">1.</span>
                                <span>Open <strong>Showroom Pictures</strong> in your Owner sidebar.</span>
                            </li>
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">2.</span>
                                <span>Upload up to <strong>5 crisp photos</strong> of your facility with short captions and space categories.</span>
                            </li>
                            <li class="flex gap-2">
                                <span class="font-mono font-bold text-myres-accent">3.</span>
                                <span>Your photos automatically animate on the public Showroom and your business booking page.</span>
                            </li>
                        </ol>
                    </div>
                    @if ($isOwnerOrAdmin)
                        <div class="mt-5 border-t border-myres-border pt-4">
                            <a href="{{ route('owner.showroom') }}" class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:bg-myres-accent hover:text-white">
                                <span>Manage Showroom Photos</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    @endif
                </article>
            </div>
        </div>
    </section>
</x-layouts.staff>
