@props([
    'idPrefix' => 'b2b-calc',
])

@php
    $guarantees = [
        [
            'title' => 'Zero Double-Bookings',
            'detail' => 'Atomic locks prevent online & walk-in clashes.',
            'icon' => 'lock',
        ],
        [
            'title' => 'Direct-to-Owner Settlement',
            'detail' => 'Paid straight to your GCash, Maya, or counter.',
            'icon' => 'wallet',
        ],
        [
            'title' => 'Reports & Audit Trail',
            'detail' => 'Cash-flow reports, CSV exports & staff logs.',
            'icon' => 'chart',
        ],
        [
            'title' => 'Tenant-Isolated Portal',
            'detail' => 'Custom units, rates, hours, promos & waitlists.',
            'icon' => 'shield',
        ],
    ];

    $paymentChannels = [
        ['name' => 'GCash Direct QR', 'fee' => '0% cut', 'note' => 'Direct to your GCash'],
        ['name' => 'Maya Direct QR', 'fee' => '0% cut', 'note' => 'Direct to your Maya'],
        ['name' => 'On-Site Counter', 'fee' => 'Free', 'note' => 'Cash or front desk'],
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
         BAND 4: MATTE SLATE MULTI-INDUSTRY RESERVATION TRACKING SHOWCASE
    ====================================================================== --}}
    <section data-hero-spotlight class="relative overflow-hidden bg-[#141E2C] py-12 text-rally-on-dark sm:py-16">
        <div wire:ignore class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <x-rally.court-backdrop variant="hero" class="h-full w-full opacity-55" />
            <div data-hero-spotlight-layer class="hero-spotlight absolute inset-0"></div>
        </div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-6" data-reveal>
                    <h2 class="font-display text-3xl font-semibold tracking-[-0.025em] text-rally-on-dark uppercase leading-[0.95] sm:text-5xl">
                        Track every reservation.
                        <span class="block text-white/65">Zero <em class="italic text-rally-accent-light">double-bookings.</em></span>
                    </h2>
                    <p class="mt-3 max-w-lg text-sm leading-relaxed text-rally-on-dark-muted">
                        One live booking schedule for rooms, chairs, studios, halls, or courts.
                    </p>

                    <div class="mt-6 divide-y divide-white/10 border-y border-white/10">
                        @foreach ($guarantees as $item)
                            <div class="flex items-start gap-3.5 py-3">
                                <span class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] border border-white/12 bg-white/[0.05] text-rally-accent-light" aria-hidden="true">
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
                                    <h3 class="font-display text-sm font-bold text-rally-on-dark">{{ $item['title'] }}</h3>
                                    <p class="mt-0.5 text-xs text-rally-on-dark-muted">{{ $item['detail'] }}</p>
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
                                    this.lastEvent = { tone: 'neutral', code: 'SLOT RELEASED', text: unit + ' (' + time + ') reopened.' };
                                } else {
                                    const code = 'RL-LIVE-' + String(1000 + ((key.length * 197 + this.eventSeq * 131) % 8999));
                                    this.booked = { ...this.booked, [key]: code };
                                    this.lastEvent = { tone: 'emerald', code, text: 'Slot locked · QR Pass issued for ' + unit + '.' };
                                }
                                return;
                            }
                            if (mode === 'booked') {
                                if (this.waitlisted[key]) {
                                    const next = { ...this.waitlisted };
                                    delete next[key];
                                    this.waitlisted = next;
                                    this.lastEvent = { tone: 'neutral', code: 'QUEUE LEFT', text: 'Left waitlist for ' + unit + '.' };
                                } else {
                                    this.waitlisted = { ...this.waitlisted, [key]: true };
                                    this.lastEvent = { tone: 'amber', code: 'WAITLIST JOINED', text: 'Queued for ' + unit + ' · 1-tap owner promote.' };
                                }
                                return;
                            }
                            if (mode === 'walkin') {
                                if (this.unlockedWalkins[key]) {
                                    const next = { ...this.unlockedWalkins };
                                    delete next[key];
                                    this.unlockedWalkins = next;
                                    this.lastEvent = { tone: 'neutral', code: 'WALK-IN LOCKED', text: 'Walk-in block restored on ' + unit + '.' };
                                } else {
                                    this.unlockedWalkins = { ...this.unlockedWalkins, [key]: true };
                                    this.lastEvent = { tone: 'emerald', code: 'SLOT OPENED', text: unit + ' reopened for online booking.' };
                                }
                                return;
                            }
                            this.lastEvent = { tone: 'sky', code: 'QR VERIFIED', text: 'Paid direct to owner · 0% cut on ' + unit + '.' };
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
                    <div class="onda-preview-frame p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-3.5">
                            <div>
                                <div class="font-mono text-[10px] font-bold tracking-[0.12em] text-rally-accent-light uppercase">
                                    Live Demo
                                </div>
                                <div class="font-display mt-0.5 text-sm font-bold text-rally-on-dark">
                                    Tap any slot to try booking &amp; queuing
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    x-show="hasChanges()"
                                    x-cloak
                                    x-transition.opacity.duration.150ms
                                    x-on:click="resetDemo()"
                                    class="min-h-8 cursor-pointer rounded-full border border-white/16 bg-white/[0.06] px-2.5 font-mono text-[10px] font-bold text-white/80 transition hover:border-rally-accent-light/50 hover:text-white"
                                >
                                    Reset
                                </button>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#5E9880]/16 px-2.5 py-1 font-mono text-[10px] font-bold text-[#8BBBA6]">
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#5E9880]"></span>
                                    Atomic Lock
                                </span>
                            </div>
                        </div>

                        {{-- Industry Switcher Tabs --}}
                        <div class="no-scrollbar mt-3.5 flex items-center gap-1.5 overflow-x-auto pb-1" role="tablist" aria-label="Preview by business type">
                            @foreach ($previewIndustries as $tabKey => $tabData)
                                <button
                                    type="button"
                                    role="tab"
                                    x-on:click="tab = '{{ $tabKey }}'"
                                    x-bind:aria-selected="tab === '{{ $tabKey }}' ? 'true' : 'false'"
                                    x-bind:class="tab === '{{ $tabKey }}' ? 'bg-rally-accent text-white border-rally-accent' : 'bg-white/[0.04] text-rally-on-dark-muted border-white/12 hover:border-white/24 hover:text-white'"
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
                                class="mt-3.5 space-y-2"
                            >
                                @foreach ($tabData['rows'] as $row)
                                    @php
                                        $k = $row['key'];
                                        $m = $row['mode'];
                                        $rowClassExpr = match ($m) {
                                            'open' => "booked['{$k}'] ? 'border-[#94B4CC]/45 bg-[#3A5A8A]/25' : 'border-[#5E9880]/28 bg-[#5E9880]/10 hover:border-[#5E9880]/50 hover:bg-[#5E9880]/15'",
                                            'booked' => "waitlisted['{$k}'] ? 'border-[#94B4CC]/40 bg-[#BD8E48]/18' : 'border-[#BD8E48]/28 bg-[#BD8E48]/10 hover:border-[#BD8E48]/48 hover:bg-[#BD8E48]/15'",
                                            'verified' => "'border-[#6185B5]/30 bg-[#3A5A8A]/14 hover:border-[#94B4CC]/40 hover:bg-[#3A5A8A]/20'",
                                            default => "unlockedWalkins['{$k}'] ? 'border-[#5E9880]/30 bg-[#5E9880]/10 hover:border-[#5E9880]/50' : 'border-white/10 bg-white/[0.04] hover:border-white/24 hover:bg-white/[0.07]'",
                                        };
                                        $badgeClassExpr = match ($m) {
                                            'open' => "booked['{$k}'] ? 'bg-[#3A5A8A] text-white' : 'bg-[#5E9880]/20 text-[#8BBBA6]'",
                                            'booked' => "waitlisted['{$k}'] ? 'bg-[#BD8E48] text-[#141E2C]' : 'bg-[#BD8E48]/20 text-[#D2AE78]'",
                                            'verified' => "'bg-[#4B6E9E]/25 text-[#A1B9D6]'",
                                            default => "unlockedWalkins['{$k}'] ? 'bg-[#5E9880]/20 text-[#8BBBA6]' : 'bg-white/10 text-white/75'",
                                        };
                                    @endphp
                                    <button
                                        type="button"
                                        data-demo-slot="{{ $k }}"
                                        x-on:click="interact('{{ $k }}', '{{ $m }}', @js($row['unit']), @js($row['time']))"
                                        x-bind:class="{{ $rowClassExpr }}"
                                        class="demo-slot-row group flex w-full cursor-pointer flex-wrap items-center justify-between gap-2 rounded-[12px] border px-3.5 py-2.5 text-left"
                                    >
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-xs font-bold text-rally-on-dark tabular-nums">{{ $row['time'] }}</span>
                                                <span class="hidden text-[10px] font-medium text-rally-accent-light/85 opacity-0 transition-opacity duration-200 group-hover:opacity-100 sm:inline">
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
                                            <div class="mt-0.5 truncate text-[11px] text-rally-on-dark-muted">{{ $row['unit'] }}</div>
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
                        <div class="mt-4 rounded-[14px] border border-white/10 bg-[#121B28]/90 px-3.5 py-2.5 text-xs">
                            <div
                                x-show="!lastEvent"
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <span class="text-rally-on-dark-muted">Live sync every <strong class="font-mono text-rally-on-dark">8s</strong></span>
                                <span class="font-mono font-bold text-rally-accent-light">0% Commission</span>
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
                                <div class="flex min-w-0 items-center gap-2">
                                    <span
                                        x-bind:class="lastEvent?.tone === 'emerald' ? 'bg-[#5E9880]/20 text-[#8BBBA6]' : (lastEvent?.tone === 'amber' ? 'bg-[#BD8E48]/20 text-[#D2AE78]' : (lastEvent?.tone === 'sky' ? 'bg-[#4B6E9E]/25 text-[#A1B9D6]' : 'bg-white/10 text-white/80'))"
                                        class="shrink-0 rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold tracking-wider"
                                        x-text="lastEvent?.code"
                                    ></span>
                                    <span class="truncate text-rally-on-dark" x-text="lastEvent?.text"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 5: SOFT PAPER TRANSPARENT PRICING (₱700/MO) + 2-COLUMN CALCULATOR
    ====================================================================== --}}
    <section
        data-anchor-surface
        class="bg-rally-surface py-12 sm:py-16"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- Giant Flat Pricing Header + Payment Fee Transparency --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-end" data-reveal>
                <div class="lg:col-span-7">
                    <h2 class="font-display text-3xl font-semibold tracking-[-0.025em] text-rally-ink uppercase leading-[0.95] sm:text-5xl">
                        For Business Owners:
                        <span class="block text-rally-accent">Fill empty slots. Keep 100%.</span>
                    </h2>
                    <p class="mt-3 max-w-lg text-sm leading-relaxed text-rally-muted">
                        Unlimited bookings, units, QR passes &amp; reports. Cancel anytime.
                    </p>
                </div>

                <div class="lg:col-span-5 lg:text-right">
                    <div class="inline-flex flex-col lg:items-end">
                        <div class="flex items-baseline gap-2">
                            <span class="font-display text-5xl font-semibold tracking-[-0.04em] text-rally-ink tabular-nums sm:text-6xl">₱700</span>
                            <span class="font-mono text-xs font-bold text-rally-muted uppercase">/ month flat</span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-1.5 lg:justify-end">
                            <span class="rounded-full bg-slot-available-bg px-2.5 py-1 font-mono text-[11px] font-bold text-slot-available-fg">30 Days Free</span>
                            <span class="rounded-full bg-rally-accent-soft px-2.5 py-1 font-mono text-[11px] font-bold text-rally-accent">0% Commission</span>
                            <span class="rounded-full border border-rally-border bg-rally-subtle px-2.5 py-1 font-mono text-[11px] font-bold text-rally-charcoal">No Lock-In</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Transparent Direct Payment Channel Strip --}}
            <div class="mt-6 grid grid-cols-1 gap-2.5 sm:grid-cols-3" data-reveal style="--reveal-delay: 70ms">
                @foreach ($paymentChannels as $channel)
                    <div class="flex items-center justify-between gap-3 rounded-[16px] border border-rally-border bg-rally-subtle/70 px-4 py-3">
                        <div>
                            <div class="font-display text-sm font-bold text-rally-ink">{{ $channel['name'] }}</div>
                            <div class="text-xs text-rally-muted">{{ $channel['note'] }}</div>
                        </div>
                        <span class="shrink-0 rounded-full bg-rally-surface px-2.5 py-1 font-mono text-xs font-bold text-slot-available-fg ring-1 ring-rally-border">
                            {{ $channel['fee'] }}
                        </span>
                    </div>
                @endforeach
            </div>

            {{-- Interactive 2-Column Empty Slot Revenue Calculator --}}
            <div class="mt-8" data-reveal style="--reveal-delay: 120ms">
                <x-rally.revenue-calculator :id-prefix="$idPrefix" :trial-modal-id="$trialModalId" />
            </div>
        </div>
    </section>

    {{-- Partner Self-Registration & Direct Onboarding Modal --}}
    <div
        id="{{ $trialModalId }}"
        wire:ignore.self
        data-modal-backdrop
        class="rally-overlay fixed inset-0 z-50 hidden items-end justify-center bg-[#141E2C]/80 p-0 backdrop-blur-xs sm:items-center sm:p-4"
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-labelledby="{{ $idPrefix }}-trial-modal-title"
    >
        <div
            class="rally-overlay-panel max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-float)] sm:rounded-[28px]"
        >
            <div class="relative overflow-hidden bg-[#141E2C] px-6 py-6 text-rally-on-dark">
                <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-70" />
                <div class="relative flex items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex rounded-full bg-rally-accent px-3 py-1 font-mono text-[11px] font-bold text-white">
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

            <div class="flex flex-col gap-5 p-6 text-rally-charcoal">
                {{-- Structured Partner Application Form (Routed to Super Admin Approval) --}}
                <div>
                    <livewire:public.partner-application-form />
                </div>

                {{-- Direct Human Onboarding & Billing Contact --}}
                <div class="rounded-[18px] border border-rally-border bg-rally-cream p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-mono text-[11px] font-bold tracking-wider text-rally-accent uppercase">Or Contact Onboarding Directly</div>
                            <div class="mt-1 flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5">
                                <span class="text-sm font-bold text-rally-ink">Jude Alexes M. Ramas</span>
                                <span class="font-mono text-sm font-bold text-rally-charcoal tabular-nums">09224689057</span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-rally-muted">
                                SMS / Call · GCash · GoTyme · MariBank
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                data-copy-text="09224689057"
                                class="min-h-11 cursor-pointer rounded-[12px] border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent hover:text-rally-accent"
                            >
                                Copy Number
                            </button>
                            <a
                                href="tel:09224689057"
                                class="inline-flex min-h-11 items-center rounded-[12px] bg-rally-ink px-4 text-xs font-bold text-white transition duration-200 hover:bg-[#1B3054] dark:bg-rally-accent dark:hover:bg-rally-accent-hover"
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
