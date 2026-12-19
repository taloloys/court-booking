@props([
    'idPrefix' => 'b2b-calc',
])

@php
    $guarantees = [
        [
            'title' => 'Zero Double-Bookings',
            'detail' => 'Atomic database locks prevent online reservations and front-desk walk-ins from ever colliding.',
            'icon' => 'lock',
        ],
        [
            'title' => 'Direct-to-Owner Settlement',
            'detail' => 'Customers pay your GCash, Maya, GoTyme, MariBank, or Bank account directly — 0% cut, timed holds, and receipt screenshot verification.',
            'icon' => 'wallet',
        ],
        [
            'title' => 'Reports & Audit Trail',
            'detail' => 'Daily and monthly cash-flow reconciliation, refund logs, CSV exports, and immutable staff logs.',
            'icon' => 'chart',
        ],
        [
            'title' => 'Tenant-Isolated Portal',
            'detail' => 'Customize your own resource names (Room, Chair, Studio, Desk, Hall, Court), rates, hours, promos, and waitlists.',
            'icon' => 'shield',
        ],
    ];

    $paymentChannels = [
        ['name' => 'GCash & Maya Direct', 'fee' => '0% platform cut', 'note' => 'Paid straight to your e-wallet + QR'],
        ['name' => 'GoTyme, MariBank & Bank', 'fee' => '0% platform cut', 'note' => 'Direct digital bank or bank transfer'],
        ['name' => 'Front-Desk Walk-Ins', 'fee' => 'Free · Instant', 'note' => '1-Tap Walk-In slot blocker on-site'],
    ];

    $previewIndustries = [
        'all' => [
            'label' => 'All Industries',
            'subtitle' => 'One live schedule for any bookable resource.',
            'rows' => [
                ['key' => 'all-1', 'time' => '09:00 AM – 10:00 AM', 'unit' => 'Consult Room 2 · Dental Clinic', 'status' => 'Available · ₱450', 'mode' => 'open', 'hint' => 'Try instant book'],
                ['key' => 'all-2', 'time' => '11:00 AM – 12:00 PM', 'unit' => 'Styling Chair 1 · Salon & Spa', 'status' => 'Booked · 2 in Queue', 'mode' => 'booked', 'hint' => 'Join waitlist'],
                ['key' => 'all-3', 'time' => '02:00 PM – 03:00 PM', 'unit' => 'Studio B · Photo & Podcast', 'status' => 'GCash Verified · ₱900', 'mode' => 'verified', 'hint' => 'Inspect QR pass'],
                ['key' => 'all-4', 'time' => '06:00 PM – 07:00 PM', 'unit' => 'Function Hall A · Events / Court', 'status' => 'Walk-In Locked', 'mode' => 'walkin', 'hint' => 'Toggle walk-in'],
            ],
        ],
        'salon_clinic' => [
            'label' => 'Salons & Clinics',
            'subtitle' => 'Track chairs, treatment suites, and consultations.',
            'rows' => [
                ['key' => 'sc-1', 'time' => '09:30 AM – 10:30 AM', 'unit' => 'Treatment Room 1 · Dental Cleaning', 'status' => 'Checked In via QR', 'mode' => 'verified', 'hint' => 'Inspect QR pass'],
                ['key' => 'sc-2', 'time' => '11:00 AM – 12:00 PM', 'unit' => 'Styling Chair 2 · Color & Cut', 'status' => 'Available · ₱550', 'mode' => 'open', 'hint' => 'Try instant book'],
                ['key' => 'sc-3', 'time' => '01:00 PM – 02:00 PM', 'unit' => 'Spa Suite A · Full Massage', 'status' => 'Booked · 1 in Queue', 'mode' => 'booked', 'hint' => 'Join waitlist'],
                ['key' => 'sc-4', 'time' => '03:00 PM – 04:00 PM', 'unit' => 'Styling Chair 1 · Counter Walk-In', 'status' => 'Walk-In Locked', 'mode' => 'walkin', 'hint' => 'Toggle walk-in'],
            ],
        ],
        'rooms_spaces' => [
            'label' => 'Rooms & Spaces',
            'subtitle' => 'Manage pension rooms, study desks, and halls.',
            'rows' => [
                ['key' => 'rs-1', 'time' => '08:00 AM – 12:00 PM', 'unit' => 'Study Desk 12 · Co-Working Hub', 'status' => 'Checked In via QR', 'mode' => 'verified', 'hint' => 'Inspect QR pass'],
                ['key' => 'rs-2', 'time' => '01:00 PM – 05:00 PM', 'unit' => 'Conference Room B · Team Meeting', 'status' => 'Available · ₱800', 'mode' => 'open', 'hint' => 'Try instant book'],
                ['key' => 'rs-3', 'time' => '02:00 PM – Next Day', 'unit' => 'Deluxe Room 204 · Pension House', 'status' => 'Booked · 1 in Queue', 'mode' => 'booked', 'hint' => 'Join waitlist'],
                ['key' => 'rs-4', 'time' => '06:00 PM – 10:00 PM', 'unit' => 'Main Function Hall · Private Event', 'status' => 'Walk-In Locked', 'mode' => 'walkin', 'hint' => 'Toggle walk-in'],
            ],
        ],
        'studios_sports' => [
            'label' => 'Studios & Sports',
            'subtitle' => 'Run studios, rental bays, and sports courts.',
            'rows' => [
                ['key' => 'ss-1', 'time' => '10:00 AM – 12:00 PM', 'unit' => 'Photo Studio A · Daylight Cyclorama', 'status' => 'Available · ₱1,200', 'mode' => 'open', 'hint' => 'Try instant book'],
                ['key' => 'ss-2', 'time' => '02:00 PM – 04:00 PM', 'unit' => 'Audio Booth 1 · Podcast Recording', 'status' => 'Checked In via QR', 'mode' => 'verified', 'hint' => 'Inspect QR pass'],
                ['key' => 'ss-3', 'time' => '05:00 PM – 06:00 PM', 'unit' => 'Court 1 · Sports Facility', 'status' => 'Booked · 3 in Queue', 'mode' => 'booked', 'hint' => 'Join waitlist'],
                ['key' => 'ss-4', 'time' => '07:00 PM – 08:00 PM', 'unit' => 'Rental Bay 2 · On-Site Booking', 'status' => 'Walk-In Locked', 'mode' => 'walkin', 'hint' => 'Toggle walk-in'],
            ],
        ],
    ];

    $trialModalId = "{$idPrefix}-trial-modal";
@endphp

<div id="for-business-owners" class="scroll-mt-24">
    {{-- =====================================================================
         BAND 4: VELVET SLATE NAVY MULTI-INDUSTRY RESERVATION TRACKING SHOWCASE
    ====================================================================== --}}
    <section data-hero-spotlight class="myres-showcase-band relative overflow-hidden bg-myres-ink-deep py-16 text-white sm:py-24">
        <div wire:ignore class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-myres.court-backdrop variant="hero" data-parallax="0.16" class="h-full w-full opacity-60" />
            <div data-hero-spotlight-layer class="hero-spotlight absolute inset-0"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-12 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-6" data-reveal data-reveal-variant="left">
                    <h2 class="font-display text-3xl font-semibold tracking-[-0.025em] text-white uppercase leading-[0.94] sm:text-5xl">
                        Track every reservation.
                        <span class="block text-white/65">Zero <em class="italic text-myres-accent-light">double-bookings.</em></span>
                    </h2>
                    <p class="mt-4 max-w-xl text-sm leading-relaxed text-myres-on-dark-muted sm:text-base">
                        Built for any business that schedules by time slot, room, chair, desk, bay, hall, or court. Replace scattered chat messages and paper logbooks with one live booking ledger.
                    </p>

                    <div data-stagger="75" data-stagger-variant="left" class="mt-8 divide-y divide-white/10 border-y border-white/10">
                        @foreach ($guarantees as $item)
                            <div class="flex items-start gap-4 py-4">
                                <span class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] border border-white/12 bg-white/[0.06] text-myres-accent-light" aria-hidden="true">
                                    @switch($item['icon'])
                                        @case('lock')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                                            @break
                                        @case('wallet')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><path d="M16 12h2"/></svg>
                                            @break
                                        @case('chart')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15v2M12 11v6M17 7v10"/></svg>
                                            @break
                                        @default
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8.2-7 10-4-1.8-7-5.5-7-10V6l7-3Z"/><path d="M9.5 12l1.8 1.8L15 10"/></svg>
                                    @endswitch
                                </span>
                                <div class="min-w-0">
                                    <h3 class="font-display text-base font-bold text-white">{{ $item['title'] }}</h3>
                                    <p class="mt-0.5 text-xs leading-relaxed text-myres-on-dark-muted sm:text-sm">{{ $item['detail'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Interactive Clickable Multi-Industry Live Schedule Simulator --}}
                <div
                    wire:ignore
                    class="lg:col-span-6"
                    data-reveal
                    data-reveal-variant="right"
                    style="--reveal-delay: 90ms"
                    x-data="{
                        tab: 'all',
                        booked: {},
                        waitlisted: {},
                        unlockedWalkins: {},
                        lastEvent: null,
                        eventSeq: 0,
                        interact(key, mode, unit, time) {
                            this.eventSeq++;
                            if (mode === 'open') {
                                if (this.booked[key]) {
                                    const next = { ...this.booked };
                                    delete next[key];
                                    this.booked = next;
                                    this.lastEvent = { tone: 'neutral', code: 'SLOT RELEASED', text: unit + ' (' + time + ') returned to open availability.' };
                                } else {
                                    const code = 'MR-LIVE-' + String(1000 + ((key.length * 197 + this.eventSeq * 131) % 8999));
                                    this.booked = { ...this.booked, [key]: code };
                                    this.lastEvent = { tone: 'emerald', code, text: 'Atomic lock engaged · Instant QR Pass issued for ' + unit + '.' };
                                }
                                return;
                            }
                            if (mode === 'booked') {
                                if (this.waitlisted[key]) {
                                    const next = { ...this.waitlisted };
                                    delete next[key];
                                    this.waitlisted = next;
                                    this.lastEvent = { tone: 'neutral', code: 'QUEUE LEFT', text: 'Stepped out of the waitlist for ' + unit + '.' };
                                } else {
                                    this.waitlisted = { ...this.waitlisted, [key]: true };
                                    this.lastEvent = { tone: 'amber', code: 'WAITLIST JOINED', text: 'Added to live queue for ' + unit + ' · Owner promotes in 1 tap.' };
                                }
                                return;
                            }
                            if (mode === 'walkin') {
                                if (this.unlockedWalkins[key]) {
                                    const next = { ...this.unlockedWalkins };
                                    delete next[key];
                                    this.unlockedWalkins = next;
                                    this.lastEvent = { tone: 'neutral', code: 'WALK-IN LOCKED', text: '1-Tap Walk-In Block restored on ' + unit + '.' };
                                } else {
                                    this.unlockedWalkins = { ...this.unlockedWalkins, [key]: true };
                                    this.lastEvent = { tone: 'emerald', code: 'SLOT OPENED', text: 'Walk-in unblocked · ' + unit + ' is live for online bookings.' };
                                }
                                return;
                            }
                            this.lastEvent = { tone: 'sky', code: 'DIRECT QR VERIFIED', text: 'Paid straight to owner · 0% platform commission on ' + unit + '.' };
                        },
                        hasChanges() {
                            return Object.keys(this.booked).length > 0 || Object.keys(this.waitlisted).length > 0 || Object.keys(this.unlockedWalkins).length > 0 || this.lastEvent !== null;
                        },
                        resetDemo() {
                            this.booked = {};
                            this.waitlisted = {};
                            this.unlockedWalkins = {};
                            this.lastEvent = null;
                        }
                    }"
                >
                    <div class="onda-preview-frame p-5 sm:p-7">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-4">
                            <div>
                                <div class="font-mono text-[10px] font-bold tracking-[0.14em] text-myres-accent-light uppercase">
                                    Interactive Multi-Industry Preview
                                </div>
                                <div class="font-display mt-1 text-base font-bold text-white">
                                    Tap any slot below to try live booking &amp; queuing
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    x-show="hasChanges()"
                                    x-cloak
                                    x-transition.opacity.duration.150ms
                                    x-on:click="resetDemo()"
                                    class="min-h-8 cursor-pointer rounded-full border border-white/18 bg-white/[0.06] px-2.5 font-mono text-[10px] font-bold text-white/85 transition hover:border-myres-accent-light/50 hover:text-white"
                                >
                                    Reset Demo
                                </button>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-myres-signal/16 px-3 py-1 font-mono text-[11px] font-bold text-myres-accent-light">
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-myres-signal"></span>
                                    Atomic Lock
                                </span>
                            </div>
                        </div>

                        {{-- Industry Switcher Tabs --}}
                        <div class="no-scrollbar mt-4 flex items-center gap-1.5 overflow-x-auto pb-1" role="tablist" aria-label="Preview by business type">
                            @foreach ($previewIndustries as $tabKey => $tabData)
                                <button
                                    type="button"
                                    role="tab"
                                    x-on:click="tab = '{{ $tabKey }}'"
                                    x-bind:aria-selected="tab === '{{ $tabKey }}' ? 'true' : 'false'"
                                    x-bind:class="tab === '{{ $tabKey }}' ? 'bg-myres-accent text-white border-myres-accent shadow-xs' : 'bg-white/[0.04] text-myres-on-dark-muted border-white/12 hover:border-white/25 hover:text-white'"
                                    class="min-h-10 shrink-0 cursor-pointer rounded-full border px-3 text-[11px] font-bold transition duration-200"
                                >
                                    {{ $tabData['label'] }}
                                </button>
                            @endforeach
                        </div>

                        {{-- Interactive Schedule Rows per Industry Tab --}}
                        @foreach ($previewIndustries as $tabKey => $tabData)
                            <div
                                x-show="tab === '{{ $tabKey }}'"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 translate-y-1.5"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                @if ($tabKey !== 'all') x-cloak @endif
                                class="mt-4 space-y-2.5"
                            >
                                @foreach ($tabData['rows'] as $row)
                                    @php
                                        $k = $row['key'];
                                        $m = $row['mode'];
                                        $rowClassExpr = match ($m) {
                                            'open' => "booked['{$k}'] ? 'border-myres-accent-light/55 bg-myres-accent/25 shadow-[0_8px_22px_-12px_rgba(231,207,163,0.40)]' : 'border-[#34D399]/30 bg-[#34D399]/10 hover:border-[#34D399]/60 hover:bg-[#34D399]/16'",
                                            'booked' => "waitlisted['{$k}'] ? 'border-myres-accent-light/50 bg-[#F59E0B]/18' : 'border-[#F59E0B]/30 bg-[#F59E0B]/10 hover:border-[#F59E0B]/55 hover:bg-[#F59E0B]/15'",
                                            'verified' => "'border-myres-accent-light/35 bg-myres-accent/18 hover:border-myres-accent-light/55 hover:bg-myres-accent/24'",
                                            default => "unlockedWalkins['{$k}'] ? 'border-[#34D399]/35 bg-[#34D399]/10 hover:border-[#34D399]/60' : 'border-white/12 bg-white/[0.04] hover:border-white/28 hover:bg-white/[0.08]'",
                                        };
                                        $badgeClassExpr = match ($m) {
                                            'open' => "booked['{$k}'] ? 'bg-myres-accent text-white' : 'bg-[#34D399]/20 text-[#6EE7B7]'",
                                            'booked' => "waitlisted['{$k}'] ? 'bg-[#F59E0B] text-myres-ink-deep' : 'bg-[#F59E0B]/20 text-[#FCD34D]'",
                                            'verified' => "'bg-myres-accent-light/20 text-myres-accent-light'",
                                            default => "unlockedWalkins['{$k}'] ? 'bg-[#34D399]/20 text-[#6EE7B7]' : 'bg-white/12 text-white/80'",
                                        };
                                    @endphp
                                    <button
                                        type="button"
                                        data-demo-slot="{{ $k }}"
                                        x-on:click="interact('{{ $k }}', '{{ $m }}', @js($row['unit']), @js($row['time']))"
                                        x-bind:class="{{ $rowClassExpr }}"
                                        class="demo-slot-row group flex w-full cursor-pointer flex-wrap items-center justify-between gap-2 rounded-[14px] border px-4 py-3 text-left"
                                    >
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-xs font-bold text-white tabular-nums">{{ $row['time'] }}</span>
                                                <span class="hidden text-[10px] font-medium text-myres-accent-light/85 opacity-0 transition-opacity duration-200 group-hover:opacity-100 sm:inline">
                                                    @if ($m === 'open')
                                                        <span x-text="booked['{{ $k }}'] ? 'Click to release' : '{{ $row['hint'] }}'">{{ $row['hint'] }}</span>
                                                    @elseif ($m === 'booked')
                                                        <span x-text="waitlisted['{{ $k }}'] ? 'Click to leave queue' : '{{ $row['hint'] }}'">{{ $row['hint'] }}</span>
                                                    @elseif ($m === 'walkin')
                                                        <span x-text="unlockedWalkins['{{ $k }}'] ? 'Click to re-lock' : '{{ $row['hint'] }}'">{{ $row['hint'] }}</span>
                                                    @else
                                                        {{ $row['hint'] }}
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="mt-0.5 truncate text-[11px] text-myres-on-dark-muted">{{ $row['unit'] }}</div>
                                        </div>
                                        <span
                                            x-bind:class="{{ $badgeClassExpr }}"
                                            class="shrink-0 rounded-full px-2.5 py-1 font-mono text-[11px] font-bold transition-colors duration-200"
                                        >
                                            @if ($m === 'open')
                                                <span x-text="booked['{{ $k }}'] ? ('Booked · ' + booked['{{ $k }}']) : @js($row['status'])">{{ $row['status'] }}</span>
                                            @elseif ($m === 'booked')
                                                <span x-text="waitlisted['{{ $k }}'] ? 'You Joined Queue' : @js($row['status'])">{{ $row['status'] }}</span>
                                            @elseif ($m === 'walkin')
                                                <span x-text="unlockedWalkins['{{ $k }}'] ? 'Available · Open Online' : @js($row['status'])">{{ $row['status'] }}</span>
                                            @else
                                                {{ $row['status'] }}
                                            @endif
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach

                        {{-- Live Simulation Feedback Bar --}}
                        <div class="mt-5 rounded-[16px] border border-white/10 bg-myres-ink-deep/90 px-4 py-3 text-xs">
                            <div
                                x-show="!lastEvent"
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <span class="text-myres-on-dark-muted">Auto-syncs every <strong class="font-mono text-white">8s</strong> across customer &amp; staff portals</span>
                                <span class="font-mono font-bold text-myres-accent-light">0% Commission</span>
                            </div>

                            <div
                                x-show="lastEvent"
                                x-cloak
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="flex flex-wrap items-center justify-between gap-2"
                                role="status"
                                aria-live="polite"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        x-bind:class="lastEvent?.tone === 'emerald' ? 'bg-[#34D399]/20 text-[#6EE7B7]' : (lastEvent?.tone === 'amber' ? 'bg-[#F59E0B]/20 text-[#FCD34D]' : (lastEvent?.tone === 'sky' ? 'bg-myres-accent-light/20 text-myres-accent-light' : 'bg-white/12 text-white/85'))"
                                        class="shrink-0 rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold tracking-wider"
                                        x-text="lastEvent?.code"
                                    ></span>
                                    <span class="truncate text-white/90" x-text="lastEvent?.text"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 5: PURE WHITE TRANSPARENT PRICING (₱700/MO) + 2-COLUMN CALCULATOR
    ====================================================================== --}}
    <section
        data-anchor-surface
        class="bg-myres-surface py-16 sm:py-24"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- Giant Flat Pricing Header + Payment Fee Transparency --}}
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-end" data-reveal data-reveal-variant="curtain">
                <div class="lg:col-span-7">
                    <h2 class="font-display text-3xl font-semibold tracking-[-0.025em] text-myres-ink uppercase leading-[0.94] sm:text-5xl">
                        For Business Owners:
                        <span class="block text-myres-accent">Fill empty slots. Keep 100%.</span>
                    </h2>
                    <p class="mt-4 max-w-xl text-sm leading-relaxed text-myres-muted sm:text-base">
                        One flat monthly subscription for unlimited reservations, bookable resources, QR passes, waitlists, and financial reports — with a full 30-day free trial and zero lock-in.
                    </p>
                </div>

                <div class="lg:col-span-5 lg:text-right">
                    <div class="inline-flex flex-col lg:items-end">
                        <div class="flex items-baseline gap-2">
                            <span class="font-display text-6xl font-semibold tracking-[-0.04em] text-myres-ink tabular-nums sm:text-7xl">₱700</span>
                            <span class="font-mono text-sm font-bold text-myres-muted uppercase">/ month flat</span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2 lg:justify-end">
                            <span class="rounded-full bg-slot-available-bg px-3 py-1 font-mono text-[11px] font-bold text-slot-available-fg">30 Days Free Trial</span>
                            <span class="rounded-full bg-myres-accent-soft px-3 py-1 font-mono text-[11px] font-bold text-myres-accent">0% Commission</span>
                            <span class="rounded-full border border-myres-border bg-myres-subtle px-3 py-1 font-mono text-[11px] font-bold text-myres-charcoal">No Lock-In</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Transparent Direct Payment Channel Strip --}}
            <div data-stagger="85" data-stagger-variant="scale" class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ($paymentChannels as $channel)
                    <div class="flex items-center justify-between gap-3 rounded-[18px] border border-myres-border bg-myres-subtle/70 px-5 py-4">
                        <div>
                            <div class="font-display text-sm font-bold text-myres-ink">{{ $channel['name'] }}</div>
                            <div class="mt-0.5 text-xs text-myres-muted">{{ $channel['note'] }}</div>
                        </div>
                        <span class="shrink-0 rounded-full bg-myres-surface px-3 py-1 font-mono text-xs font-bold text-slot-available-fg ring-1 ring-myres-border">
                            {{ $channel['fee'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            {{-- Interactive 2-Column Empty Slot Revenue Calculator --}}
            <div class="mt-10" data-reveal data-reveal-variant="scale" style="--reveal-delay: 120ms">
                <x-myres.revenue-calculator :id-prefix="$idPrefix" :trial-modal-id="$trialModalId" />
            </div>
        </div>
    </section>

    {{-- Partner Self-Registration & Direct Onboarding Modal --}}
    <div
        id="{{ $trialModalId }}"
        wire:ignore.self
        data-modal-backdrop
        class="myres-overlay fixed inset-0 z-50 hidden items-end justify-center bg-myres-ink-deep/80 p-0 backdrop-blur-xs sm:items-center sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="{{ $idPrefix }}-trial-modal-title"
    >
        <div
            class="myres-overlay-panel max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)] sm:rounded-[28px]"
        >
            <div class="relative overflow-hidden bg-myres-ink-deep px-6 py-6 text-white">
                <x-myres.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-70" />
                <div class="relative flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex rounded-full bg-myres-accent px-3 py-1 font-mono text-[11px] font-bold text-white">
                            30 DAYS FREE · ₱700/MO AFTER · 0% COMMISSION
                        </span>
                        <h3 id="{{ $idPrefix }}-trial-modal-title" class="font-display mt-3 text-2xl font-bold tracking-tight text-white">
                            List Your Business on myreservation.space
                        </h3>
                    </div>
                    <button
                        type="button"
                        data-trial-modal-close="{{ $trialModalId }}"
                        class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-white/18 bg-white/8 text-white transition duration-200 hover:bg-white/18"
                        aria-label="Close free trial dialog"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M5 5l10 10M15 5L5 15"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-5 p-6 text-myres-charcoal">
                {{-- Structured Partner Application Form (Routed to Super Admin Approval) --}}
                <div>
                    <livewire:public.partner-application-form :wire:key="$idPrefix.'-partner-application-form'" />
                </div>

                {{-- Direct Human Onboarding & Billing Contact --}}
                <div class="rounded-[18px] border border-myres-border bg-myres-cream p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-mono text-[11px] font-bold tracking-wider text-myres-accent uppercase">Or Contact Onboarding Directly</div>
                            <div class="mt-1 flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5">
                                <span class="text-sm font-bold text-myres-ink">{{ config('billing.account_name') }}</span>
                                <span class="font-mono text-sm font-bold text-myres-charcoal tabular-nums">{{ config('billing.account_number') }}</span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-myres-muted">
                                SMS / Call · GCash · GoTyme · MariBank
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                data-copy-text="{{ config('billing.account_number') }}"
                                class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                            >
                                Copy Number
                            </button>
                            <a
                                href="tel:{{ config('billing.account_number') }}"
                                class="inline-flex min-h-11 items-center rounded-[12px] bg-myres-ink px-4 text-xs font-bold text-white transition duration-200 hover:opacity-90 dark:bg-myres-accent dark:hover:bg-myres-accent-hover"
                            >
                                Call / Text
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
