<div x-on:owner-reports-scroll-ledger.window="document.getElementById('owner-ledger')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })">
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-24 sm:px-6 lg:px-8">
        {{-- Page Header & Dual Exports --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">Income &amp; Activity Reports</h1>
                <p class="mt-1 text-sm text-myres-muted">
                    {{ $business->name }} · Revenue reconciliation, payment channels, refunds, and booking audit for <strong class="font-semibold text-myres-ink">{{ $report['range']['label'] }}</strong>
                    <span class="text-xs">({{ $dateBasis === 'service_date' ? 'by Play / Check-In Date' : 'by Booked Date' }})</span>.
                </p>
            </div>
            <div class="no-print flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('owner.payments') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-myres-accent/40 bg-myres-accent-soft px-3.5 text-xs font-bold text-myres-accent transition duration-200 hover:bg-myres-accent hover:text-white"
                >
                    <span>Payment History &amp; Receipts</span>
                    <span aria-hidden="true">→</span>
                </a>
                <button
                    type="button"
                    wire:click="exportUnitSummaryCsv"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                >
                    <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 5h12M4 10h12M4 15h8"/>
                    </svg>
                    <span>{{ $business->unit_label }} Summary CSV</span>
                </button>
                <button
                    type="button"
                    wire:click="exportCsv"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                >
                    <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 3v10m0 0-3.5-3.5M10 13l3.5-3.5M4 16h12"/>
                    </svg>
                    <span>Transactions CSV</span>
                </button>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl bg-myres-ink px-4 text-xs font-bold text-myres-on-dark transition duration-200 hover:bg-myres-ink-deep dark:border dark:border-white/15"
                >
                    <svg class="h-4 w-4 text-myres-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 7V3h10v4M5 14H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1M6 12h8v5H6v-5Z"/>
                    </svg>
                    <span>Print Report</span>
                </button>
            </div>
        </div>

        {{-- Period & Date Basis Selector --}}
        <div data-reveal class="no-print mt-5 flex flex-col gap-3 rounded-2xl border border-myres-border bg-myres-surface p-3.5 shadow-[var(--shadow-myres-card)] xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Report date period">
                @foreach ([
                    'today' => 'Today',
                    'week' => 'This Week',
                    'month' => 'This Month',
                    'last_30_days' => 'Last 30 Days',
                    'all_time' => 'All Time',
                    'custom' => 'Custom',
                ] as $key => $label)
                    <button
                        type="button"
                        wire:key="owner-period-{{ $key }}"
                        wire:click="setPeriod('{{ $key }}')"
                        class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs transition duration-150 {{ $period === $key ? 'bg-myres-accent font-bold text-white shadow-xs' : 'border border-myres-border bg-myres-subtle font-semibold text-myres-charcoal hover:border-myres-accent/40 hover:text-myres-ink' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
                @if ($period === 'custom')
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <input type="date" wire:model.live="customFrom" aria-label="Start date" class="min-h-11 min-w-0 flex-1 rounded-xl border border-myres-border bg-myres-subtle px-2.5 font-mono text-xs text-myres-charcoal focus:border-myres-accent focus:outline-none sm:flex-none dark:[color-scheme:dark]">
                        <span class="text-myres-muted">to</span>
                        <input type="date" wire:model.live="customTo" aria-label="End date" class="min-h-11 min-w-0 flex-1 rounded-xl border border-myres-border bg-myres-subtle px-2.5 font-mono text-xs text-myres-charcoal focus:border-myres-accent focus:outline-none sm:flex-none dark:[color-scheme:dark]">
                    </div>
                @endif

                <div class="inline-flex items-center rounded-xl border border-myres-border bg-myres-subtle p-1" role="group" aria-label="Report date basis">
                    <button
                        type="button"
                        wire:click="setDateBasis('created_at')"
                        title="Count bookings by when they were booked/paid (cash basis)"
                        class="min-h-11 cursor-pointer rounded-lg px-3 text-xs transition duration-150 sm:min-h-9 {{ $dateBasis === 'created_at' ? 'bg-myres-surface font-bold text-myres-accent shadow-xs' : 'font-semibold text-myres-muted hover:text-myres-ink' }}"
                    >
                        Booked Date
                    </button>
                    <button
                        type="button"
                        wire:click="setDateBasis('service_date')"
                        title="Count bookings by their play date, Open Play session date, or stay check-in date"
                        class="min-h-11 cursor-pointer rounded-lg px-3 text-xs transition duration-150 sm:min-h-9 {{ $dateBasis === 'service_date' ? 'bg-myres-surface font-bold text-myres-accent shadow-xs' : 'font-semibold text-myres-muted hover:text-myres-ink' }}"
                    >
                        Play / Check-In Date
                    </button>
                </div>
            </div>
        </div>

        <div wire:loading.class="opacity-65" wire:target="period,setPeriod,dateBasis,setDateBasis,customFrom,customTo" class="transition-opacity duration-200">
            {{-- =================================================================
                 BAND 1: EXECUTIVE VENUE MONEY SUMMARY (100% YOURS · 0% CUT)
            ================================================================== --}}
            @php
                $prevPeriod = $report['previous_period'] ?? null;
                $prevDeltaPct = is_array($prevPeriod) ? ($prevPeriod['delta_pct'] ?? null) : null;
                $prevDeltaAmt = is_array($prevPeriod) ? (float) ($prevPeriod['delta_amount'] ?? 0) : 0.0;
                $cashOpenPlayIncome = (float) ($report['summary']['open_play_cash_income'] ?? 0);
                $cashOpenPlayCount = (int) ($report['summary']['open_play_cash_count'] ?? 0);
                $consumableOverageIncome = (float) ($report['summary']['consumable_overage_income'] ?? 0);
            @endphp
            <div class="mt-6 overflow-hidden rounded-2xl border border-white/10 bg-myres-ink text-myres-on-dark shadow-[var(--shadow-myres-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 bg-myres-ink-deep/65 px-5 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-myres-on-dark">Venue Revenue &amp; Cash Flow</h2>
                        <span class="rounded-full bg-myres-accent/25 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-myres-accent-light">
                            100% Yours · 0% Commission
                        </span>
                    </div>
                    <div class="font-mono text-xs text-myres-on-dark-muted tabular-nums">
                        Lifetime Earned: <strong class="font-bold text-myres-on-dark">₱{{ number_format((float) $report['summary']['lifetime_net_income'], 0) }}</strong>
                    </div>
                </div>

                <div class="grid grid-cols-1 divide-y divide-white/10 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
                    <div class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs font-medium text-myres-on-dark-muted">
                            <span>Net Booking Income</span>
                            @if ($prevPeriod !== null && $prevDeltaPct !== null)
                                <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold tabular-nums {{ $prevDeltaAmt > 0 ? 'bg-emerald-400/20 text-emerald-200' : ($prevDeltaAmt < 0 ? 'bg-rose-400/20 text-rose-200' : 'bg-white/10 text-myres-on-dark-muted') }}">
                                    {{ $prevDeltaAmt > 0 ? '+' : '' }}{{ $prevDeltaPct }}% vs {{ $prevPeriod['label'] }}
                                </span>
                            @elseif ($prevPeriod !== null && $prevDeltaAmt > 0)
                                <span class="rounded-full bg-emerald-400/20 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-200 tabular-nums">
                                    +₱{{ number_format($prevDeltaAmt, 0) }} vs {{ $prevPeriod['label'] }}
                                </span>
                            @endif
                        </div>
                        <div class="mt-1.5 font-mono text-2xl font-bold text-myres-accent-light tabular-nums sm:text-3xl">
                            ₱{{ number_format((float) $report['summary']['net_income'], 0) }}
                        </div>
                        <div class="mt-1.5 text-xs text-myres-on-dark-muted tabular-nums">
                            {{ $report['summary']['successful'] }} verified · Gross ₱{{ number_format((float) $report['summary']['gross_income'], 0) }}
                        </div>
                        @if ($cashOpenPlayIncome > 0 || $consumableOverageIncome > 0)
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @if ($cashOpenPlayIncome > 0)
                                    <span class="inline-flex items-center rounded-full bg-emerald-400/15 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-emerald-200 tabular-nums">
                                        +₱{{ number_format($cashOpenPlayIncome, 0) }} Cash Open Play ({{ $cashOpenPlayCount }})
                                    </span>
                                @endif
                                @if ($consumableOverageIncome > 0)
                                    <span class="inline-flex items-center rounded-full bg-sky-400/15 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-sky-200 tabular-nums">
                                        +₱{{ number_format($consumableOverageIncome, 0) }} consumable overages
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="p-5 sm:border-l sm:border-white/10">
                        <div class="text-xs font-medium text-myres-on-dark-muted">Online vs. On-Site Walk-In</div>
                        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5 font-mono tabular-nums">
                            <span class="text-2xl font-bold text-myres-on-dark sm:text-3xl">₱{{ number_format((float) $report['summary']['online_income'], 0) }}</span>
                            <span class="text-xs text-myres-on-dark-muted">online</span>
                        </div>
                        <div class="mt-1.5 text-xs text-myres-on-dark-muted tabular-nums">
                            Walk-In: <strong class="font-mono text-myres-on-dark">₱{{ number_format((float) $report['summary']['walk_in_income'], 0) }}</strong> ({{ $report['summary']['walk_in'] }}) ·
                            Avg ₱{{ number_format((float) $report['summary']['avg_booking_value'], 0) }}/booking
                        </div>
                    </div>

                    <div class="p-0 sm:border-t sm:border-white/10 lg:border-t-0 lg:border-l">
                        <button
                            type="button"
                            wire:click="drillDownLedger('pending_qr')"
                            class="block h-full w-full cursor-pointer p-5 text-left transition duration-150 hover:bg-white/5 focus:bg-white/5 focus:outline-none"
                        >
                            <span class="flex items-center justify-between gap-2 text-xs font-medium text-myres-on-dark-muted">
                                <span>Pending QR Verification</span>
                                <span class="no-print text-[10px] font-bold text-myres-accent-light">View ↓</span>
                            </span>
                            <span class="mt-1.5 block font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['summary']['pending_verification_amount'] > 0 ? 'text-amber-300' : 'text-myres-on-dark' }}">
                                ₱{{ number_format((float) $report['summary']['pending_verification_amount'], 0) }}
                            </span>
                            <span class="mt-1.5 block text-xs text-myres-on-dark-muted tabular-nums">
                                {{ $report['summary']['pending_verification'] }} awaiting QR check · {{ $report['summary']['waitlisted'] }} waitlisted
                            </span>
                        </button>
                    </div>

                    <div class="p-0 sm:border-t sm:border-l sm:border-white/10 lg:border-t-0">
                        <button
                            type="button"
                            wire:click="drillDownLedger('refunds')"
                            class="block h-full w-full cursor-pointer p-5 text-left transition duration-150 hover:bg-white/5 focus:bg-white/5 focus:outline-none"
                        >
                            <span class="flex items-center justify-between gap-2 text-xs font-medium text-myres-on-dark-muted">
                                <span>Refunds &amp; Cancelled Value</span>
                                <span class="no-print text-[10px] font-bold text-myres-accent-light">View ↓</span>
                            </span>
                            <span class="mt-1.5 block font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['summary']['refunded_amount'] > 0 || $report['summary']['pending_refund_amount'] > 0 ? 'text-rose-300' : 'text-myres-on-dark' }}">
                                ₱{{ number_format((float) $report['summary']['refunded_amount'], 0) }}
                            </span>
                            <span class="mt-1.5 block text-xs text-myres-on-dark-muted tabular-nums">
                                {{ $report['summary']['refund_approved'] }} refunded · {{ $report['summary']['refund_requested'] }} requested (₱{{ number_format((float) $report['summary']['pending_refund_amount'], 0) }}) ·
                                ₱{{ number_format((float) $report['summary']['lost_amount'], 0) }} lost
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- =================================================================
                 BAND 2: PAYMENT CHANNELS + OUTCOMES & 7-DAY INCOME PULSE
            ================================================================== --}}
            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                {{-- Income by Payment Channel (Cashier Drawer / Digital Wallet Reconciliation) --}}
                <div class="flex flex-col justify-between rounded-2xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)] lg:col-span-5">
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-myres-ink">Income by Payment Channel</h2>
                            <span class="font-mono text-xs text-myres-muted">Direct to {{ $business->name }}</span>
                        </div>

                        <div class="mt-4 space-y-3.5">
                            @foreach ($report['payment_breakdown'] as $ch)
                                <div wire:key="owner-ch-{{ $ch['value'] }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-myres-charcoal">
                                            {{ $ch['method'] }}
                                            <span class="ml-1 font-normal text-myres-muted tabular-nums">({{ $ch['count'] }})</span>
                                            @if ($ch['pending_count'] > 0)
                                                <span class="ml-1.5 rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">
                                                    +₱{{ number_format((float) $ch['pending_amount'], 0) }} QR hold
                                                </span>
                                            @endif
                                        </span>
                                        <span class="font-mono font-bold text-myres-ink tabular-nums">
                                            ₱{{ number_format((float) $ch['amount'], 0) }}
                                            <span class="ml-1 font-normal text-myres-muted">{{ $ch['share'] }}%</span>
                                        </span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-myres-subtle ring-1 ring-myres-border/70">
                                        <div class="h-full rounded-full bg-myres-accent transition-all duration-300" style="width: {{ $ch['share'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5 space-y-1.5 border-t border-myres-border pt-3.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-myres-muted">Period Net Verified Income</span>
                            <span class="font-mono text-sm font-bold text-myres-accent tabular-nums">
                                ₱{{ number_format((float) $report['summary']['net_income'], 0) }}
                            </span>
                        </div>
                        @if ($cashOpenPlayIncome > 0)
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-semibold text-slot-available-fg">+ Cash Open Play collected ({{ $cashOpenPlayCount }})</span>
                                <span class="font-mono font-bold text-slot-available-fg tabular-nums">+₱{{ number_format($cashOpenPlayIncome, 0) }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Booking Outcomes Strip + Optional Mode Strip + 7-Day Income Pulse --}}
                <div class="grid grid-cols-1 gap-6 lg:col-span-7">
                    <div class="rounded-2xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-myres-ink">Booking Activity Breakdown</h2>
                            <span class="font-mono text-xs text-myres-muted tabular-nums">{{ $report['summary']['total_bookings'] }} total · tap any card to filter ledger</span>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <button
                                type="button"
                                wire:click="drillDownLedger('successful')"
                                class="min-h-20 cursor-pointer rounded-xl border p-3 text-left transition {{ $ledgerFilter === 'successful' ? 'border-myres-accent bg-myres-accent-soft/60' : 'border-myres-border bg-myres-subtle/75 hover:border-myres-accent/50' }}"
                            >
                                <span class="block text-[11px] font-medium text-myres-muted">Successful</span>
                                <span class="mt-1 block font-mono text-xl font-bold text-slot-available-fg tabular-nums">{{ $report['summary']['successful'] }}</span>
                                <span class="mt-0.5 block text-[11px] text-myres-muted tabular-nums">{{ $report['summary']['checked_in'] }} checked in</span>
                            </button>
                            <button
                                type="button"
                                wire:click="drillDownLedger('walk_in')"
                                class="min-h-20 cursor-pointer rounded-xl border p-3 text-left transition {{ $ledgerFilter === 'walk_in' ? 'border-myres-accent bg-myres-accent-soft/60' : 'border-myres-border bg-myres-subtle/75 hover:border-myres-accent/50' }}"
                            >
                                <span class="block text-[11px] font-medium text-myres-muted">On-Site Walk-Ins</span>
                                <span class="mt-1 block font-mono text-xl font-bold text-myres-ink tabular-nums">{{ $report['summary']['walk_in'] }}</span>
                                <span class="mt-0.5 block text-[11px] text-myres-muted tabular-nums">₱{{ number_format((float) $report['summary']['walk_in_income'], 0) }}</span>
                            </button>
                            <button
                                type="button"
                                wire:click="drillDownLedger('moved')"
                                class="min-h-20 cursor-pointer rounded-xl border p-3 text-left transition {{ $ledgerFilter === 'moved' ? 'border-myres-accent bg-myres-accent-soft/60' : 'border-myres-border bg-myres-subtle/75 hover:border-myres-accent/50' }}"
                            >
                                <span class="block text-[11px] font-medium text-myres-muted">Moved / Rescheduled</span>
                                <span class="mt-1 block font-mono text-xl font-bold text-myres-accent tabular-nums">{{ $report['summary']['moved'] }}</span>
                                <span class="mt-0.5 block text-[11px] text-myres-muted">Saved revenue</span>
                            </button>
                            <button
                                type="button"
                                wire:click="drillDownLedger('cancelled')"
                                class="min-h-20 cursor-pointer rounded-xl border p-3 text-left transition {{ $ledgerFilter === 'cancelled' ? 'border-myres-accent bg-myres-accent-soft/60' : 'border-myres-border bg-myres-subtle/75 hover:border-myres-accent/50' }}"
                            >
                                <span class="block text-[11px] font-medium text-myres-muted">Cancelled / Lost</span>
                                <span class="mt-1 block font-mono text-xl font-bold text-slot-danger-fg tabular-nums">{{ $report['summary']['cancelled'] + $report['summary']['no_show'] + $report['summary']['expired'] }}</span>
                                <span class="mt-0.5 block text-[11px] text-myres-muted tabular-nums">{{ $report['summary']['cancelled'] }} canc · {{ $report['summary']['no_show'] }} no-show</span>
                            </button>
                        </div>

                        @if ($showModeControls && count($activeModeRows) > 0)
                            <div class="mt-4 border-t border-myres-border pt-4">
                                <div class="text-[11px] font-bold tracking-wide text-myres-muted uppercase">By Stay / Booking Type</div>
                                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($activeModeRows as $modeRow)
                                        <div wire:key="owner-mode-row-{{ $modeRow['value'] }}" class="rounded-xl border border-myres-border bg-myres-subtle/60 px-3 py-2 text-xs">
                                            <div class="flex items-center justify-between gap-1.5">
                                                <span class="truncate font-semibold text-myres-charcoal">{{ $modeRow['short_label'] }}</span>
                                                <span class="font-mono text-[10px] text-myres-muted tabular-nums">{{ $modeRow['share'] }}%</span>
                                            </div>
                                            <div class="mt-1 font-mono text-sm font-bold text-myres-ink tabular-nums">
                                                ₱{{ number_format((float) $modeRow['amount'], 0) }}
                                                <span class="text-[11px] font-normal text-myres-muted">({{ $modeRow['count'] }})</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-2xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-myres-ink">7-Day Income &amp; Booking Pulse</h2>
                            <span class="font-mono text-xs text-myres-muted">Asia/Manila daily earnings</span>
                        </div>

                        <div class="no-scrollbar mt-4 overflow-x-auto">
                            <div class="grid h-36 min-w-[300px] grid-cols-7 items-end gap-1 pt-2 sm:gap-2" role="img" aria-label="Daily bookings and peso earnings over the past 7 days">
                                @foreach ($report['pulse'] as $day)
                                    <div wire:key="owner-pulse-{{ $day['date'] }}" class="flex h-full min-w-0 flex-col items-center justify-end gap-1">
                                        <span class="font-mono text-[11px] font-bold text-myres-ink tabular-nums">{{ $day['bookings'] }}</span>
                                        <div class="flex w-full flex-1 items-end justify-center">
                                            <div
                                                class="w-full max-w-10 rounded-t-lg transition-all duration-300 {{ $day['bookings'] > 0 ? 'bg-myres-accent' : 'bg-myres-border/70' }}"
                                                style="height: {{ $day['height_pct'] }}%"
                                                title="{{ $day['label'] }} {{ $day['short_date'] }}: {{ $day['bookings'] }} bookings · ₱{{ number_format((float) $day['income'], 0) }}"
                                            ></div>
                                        </div>
                                        <div class="w-full text-center leading-tight">
                                            <div class="text-[11px] font-semibold text-myres-charcoal">{{ $day['label'] }}</div>
                                            <div class="truncate font-mono text-[9px] text-myres-muted tabular-nums sm:text-[10px]">
                                                {{ $day['income'] > 0 ? '₱'.number_format((float) $day['income'], 0) : $day['short_date'] }}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =================================================================
                 BAND 3: PERFORMANCE BY UNIT TABLE (WITH REFUNDS & TOTALS ROW)
            ================================================================== --}}
            <div class="mt-6 overflow-hidden rounded-2xl border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-myres-ink">Performance by {{ $business->unit_label }}</h2>
                        <p class="mt-0.5 text-xs text-myres-muted">Revenue, walk-ins, reschedules, and refunds across every configured {{ strtolower($business->unit_label) }}.</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-myres-muted tabular-nums">{{ count($report['unit_rows']) }} {{ strtolower($business->unitLabelPlural()) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-myres-border bg-myres-subtle font-semibold text-myres-muted">
                            <tr>
                                <th class="px-5 py-3">{{ $business->unit_label }}</th>
                                <th class="px-4 py-3 text-right">Rate</th>
                                <th class="px-4 py-3 text-right">Successful</th>
                                <th class="px-4 py-3 text-right">Walk-In</th>
                                <th class="px-4 py-3 text-right">Moved</th>
                                <th class="px-4 py-3 text-right">Cancelled</th>
                                <th class="px-4 py-3 text-right">Refunds</th>
                                <th class="px-5 py-3 text-right">Net Income</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-myres-border">
                            @forelse ($report['unit_rows'] as $uRow)
                                <tr wire:key="owner-unit-row-{{ $uRow['id'] }}" class="transition-colors duration-150 hover:bg-myres-subtle/70">
                                    <td class="px-5 py-3.5 font-bold text-myres-ink">
                                        {{ $uRow['name'] }}
                                        @if (! $uRow['is_active'])
                                            <span class="ml-1.5 rounded-full bg-slot-blocked-bg px-2 py-0.5 text-[10px] font-semibold text-slot-blocked-fg">Paused</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right font-mono text-myres-muted tabular-nums">{{ $uRow['rate_label'] ?? ('₱'.number_format((float) $uRow['rate'], 0)) }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono font-bold text-slot-available-fg tabular-nums">{{ $uRow['successful'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono text-myres-charcoal tabular-nums">{{ $uRow['walk_in'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono text-myres-accent tabular-nums">{{ $uRow['moved'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono text-myres-muted tabular-nums">{{ $uRow['cancelled_or_refunded'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono tabular-nums {{ $uRow['refunded_amount'] > 0 ? 'font-bold text-slot-danger-fg' : 'text-myres-muted' }}">
                                        ₱{{ number_format((float) $uRow['refunded_amount'], 0) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono tabular-nums">
                                        <div class="font-bold text-myres-ink">₱{{ number_format((float) $uRow['net_income'], 0) }}</div>
                                        @if ($uRow['pending_amount'] > 0)
                                            <div class="mt-0.5 text-[11px] text-slot-waitlist-fg">+₱{{ number_format((float) $uRow['pending_amount'], 0) }} QR hold</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-8 text-center text-myres-muted">No units configured yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($report['unit_rows'] !== [])
                            <tfoot class="border-t-2 border-myres-border bg-myres-subtle/80 font-mono text-xs font-bold text-myres-ink tabular-nums">
                                <tr>
                                    <td colspan="2" class="px-5 py-3 font-sans text-xs font-bold text-myres-ink">
                                        Totals ({{ count($report['unit_rows']) }} {{ strtolower($business->unitLabelPlural()) }})
                                    </td>
                                    <td class="px-4 py-3 text-right text-slot-available-fg">{{ $report['unit_totals']['successful'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $report['unit_totals']['walk_in'] }}</td>
                                    <td class="px-4 py-3 text-right text-myres-accent">{{ $report['unit_totals']['moved'] }}</td>
                                    <td class="px-4 py-3 text-right text-myres-muted">{{ $report['unit_totals']['cancelled_or_refunded'] }}</td>
                                    <td class="px-4 py-3 text-right {{ $report['unit_totals']['refunded_amount'] > 0 ? 'text-slot-danger-fg' : 'text-myres-muted' }}">
                                        ₱{{ number_format((float) $report['unit_totals']['refunded_amount'], 0) }}
                                    </td>
                                    <td class="px-5 py-3 text-right text-myres-accent">
                                        <div>₱{{ number_format((float) $report['unit_totals']['net_income'], 0) }}</div>
                                        @if ($report['unit_totals']['pending_amount'] > 0)
                                            <div class="mt-0.5 text-[11px] font-semibold text-slot-waitlist-fg">+₱{{ number_format((float) $report['unit_totals']['pending_amount'], 0) }} QR hold</div>
                                        @endif
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                @if (! empty($report['has_multi_unit_bookings']))
                    <div class="border-t border-myres-border bg-myres-subtle/50 px-5 py-2.5 text-[11px] text-myres-muted">
                        Multi-{{ strtolower($business->unit_label) }} bookings appear under each {{ strtolower($business->unit_label) }} they used; the Totals row reflects unique bookings and exact net income.
                    </div>
                @endif
            </div>
        </div>

        {{-- =================================================================
             BAND 4: ITEMIZED RESERVATION & REFUND LEDGER (RECONCILIATION)
        ================================================================== --}}
        <div id="owner-ledger" class="mt-6 overflow-hidden rounded-2xl border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
            <div class="flex flex-col gap-3 border-b border-myres-border px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-base font-bold text-myres-ink">Reservation &amp; Refund Ledger</h2>
                    <p class="mt-0.5 text-xs text-myres-muted">Search and reconcile every booking, payment screenshot, reschedule, and refund.</p>
                </div>

                <div class="no-print flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="relative w-full sm:w-auto sm:min-w-52 sm:flex-none">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/><path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="ledgerSearch"
                            placeholder="Search code, customer, or phone…"
                            aria-label="Search reservation ledger"
                            class="min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle pl-8.5 pr-3 text-xs text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                        @if ($showModeControls)
                            <select wire:model.live="modeFilter" aria-label="Filter by booking mode" class="min-h-11 w-full min-w-0 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3 py-2 pr-8 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:w-auto">
                                <option value="all">All Modes</option>
                                @foreach ($pricingModels as $modeCase)
                                    <option value="{{ $modeCase->value }}">{{ $modeCase->shortLabel() }}</option>
                                @endforeach
                            </select>
                        @endif

                        <select wire:model.live="paymentMethodFilter" aria-label="Filter by payment method" class="min-h-11 w-full min-w-0 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3 py-2 pr-8 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:w-auto">
                            <option value="all">All Methods</option>
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->shortLabel() }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="ledgerFilter" aria-label="Filter transactions" class="min-h-11 w-full min-w-0 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3 py-2 pr-8 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:w-auto">
                            <option value="all">All Transactions</option>
                            <option value="successful">Successful (Confirmed / Checked-In)</option>
                            <option value="pending_qr">Pending QR Verification</option>
                            <option value="moved">Moved / Rescheduled</option>
                            <option value="refunds">Refund Requests &amp; Refunded</option>
                            <option value="cancelled">Cancelled / No-Show / Expired</option>
                            <option value="walk_in">On-Site Walk-In Blocks</option>
                        </select>
                    </div>

                    @if ($hasLedgerFilters)
                        <button
                            type="button"
                            wire:click="resetLedgerFilters"
                            class="min-h-11 cursor-pointer rounded-xl px-2.5 text-left text-xs font-bold text-myres-accent hover:underline sm:text-center"
                        >
                            Reset
                        </button>
                    @endif
                </div>
            </div>

            {{-- Filtered Ledger Money Reconciliation Strip --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-myres-border bg-myres-subtle/60 px-5 py-2.5 text-xs">
                <span class="font-mono font-semibold text-myres-muted tabular-nums">
                    {{ $ledgerTotals['count'] }} {{ $ledgerTotals['count'] === 1 ? 'transaction' : 'transactions' }} shown
                </span>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-1 font-mono tabular-nums">
                    <span>
                        <span class="font-sans text-myres-muted">Verified:</span>
                        <strong class="font-bold text-slot-available-fg">₱{{ number_format((float) $ledgerTotals['verified_income'], 0) }}</strong>
                    </span>
                    <span>
                        <span class="font-sans text-myres-muted">Pending QR:</span>
                        <strong class="font-bold text-slot-waitlist-fg">₱{{ number_format((float) $ledgerTotals['pending_qr'], 0) }}</strong>
                    </span>
                    <span>
                        <span class="font-sans text-myres-muted">Refunded:</span>
                        <strong class="font-bold text-slot-danger-fg">₱{{ number_format((float) $ledgerTotals['refunded'], 0) }}</strong>
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-myres-border bg-myres-subtle font-semibold text-myres-muted">
                        <tr>
                            <th class="px-5 py-3">Date / Code</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Schedule / Stay</th>
                            <th class="px-4 py-3">Status &amp; Flags</th>
                            <th class="px-4 py-3">Payment &amp; Proof</th>
                            <th class="px-5 py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-myres-border">
                        @forelse ($ledgerBookings as $booking)
                            @php
                                $isRefunded = $booking->refund_status === \App\Enums\RefundStatus::Approved;
                                $bookingMode = $booking->resolvedBookingMode();
                                $scheduleText = $scheduleSummaries[$booking->id] ?? '—';
                                $settledOverage = ($booking->consumable_settled_at !== null && (float) ($booking->consumable_balance_due ?? 0) > 0)
                                    ? (float) $booking->consumable_balance_due
                                    : 0.0;
                            @endphp
                            <tr wire:key="owner-ledger-{{ $booking->id }}" class="transition-colors duration-150 hover:bg-myres-subtle/70">
                                <td class="px-5 py-3.5 align-top font-mono tabular-nums">
                                    <div class="font-bold text-myres-ink">{{ $booking->booking_code }}</div>
                                    <div class="mt-0.5 text-[11px] text-myres-muted">{{ $booking->created_at?->timezone('Asia/Manila')->format('M j, Y h:i A') }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-myres-charcoal">{{ $booking->customer_name }}</div>
                                    <div class="font-mono text-[11px] text-myres-muted">{{ $booking->phone }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="text-[11px] font-medium text-myres-charcoal">{{ $scheduleText }}</div>
                                    @if ($booking->isStayBooking() || $booking->isOpenPlayParticipantBooking() || $bookingMode !== \App\Enums\PricingModel::PerHour)
                                        <span class="mt-1 inline-flex items-center rounded-full bg-myres-subtle px-2 py-0.5 text-[10px] font-bold text-myres-muted ring-1 ring-myres-border">
                                            {{ $booking->isOpenPlayParticipantBooking() ? 'Open Play' : $bookingMode->shortLabel() }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <x-myres.status-pill :variant="$booking->status->badgeVariant()">
                                            {{ $booking->status->label() }}
                                        </x-myres.status-pill>
                                        @if ($booking->reschedule_count > 0)
                                            <span class="rounded-full bg-myres-accent-soft px-2 py-0.5 font-mono text-[10px] font-bold text-myres-accent">Moved {{ $booking->reschedule_count }}×</span>
                                        @endif
                                        @if ($booking->refund_status !== null)
                                            <x-myres.status-pill :variant="$booking->refund_status->badgeVariant()">
                                                {{ $booking->refund_status->label() }}
                                            </x-myres.status-pill>
                                        @endif
                                    </div>
                                    @if ($booking->refund_reason)
                                        <div class="mt-1 text-[11px] text-myres-muted">Refund: {{ $booking->refund_reason }}</div>
                                    @elseif ($booking->cancelled_reason)
                                        <div class="mt-1 text-[11px] text-myres-muted">{{ $booking->cancelled_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top font-mono text-[11px]">
                                    <div class="font-semibold text-myres-charcoal">{{ $booking->payment_method->shortLabel() }}</div>
                                    @if ($booking->payment_proof_path)
                                        <a
                                            href="{{ route('owner.bookings.payment-proof', ['booking' => $booking->id]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="no-print mt-0.5 inline-block font-sans text-[11px] font-bold text-myres-accent hover:underline"
                                        >
                                            View Proof ↗
                                        </a>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right align-top font-mono tabular-nums">
                                    <div class="font-bold {{ $isRefunded ? 'text-slot-danger-fg line-through' : 'text-myres-ink' }}">
                                        {{ $booking->formattedTotalAmount() }}
                                    </div>
                                    @if ($settledOverage > 0 && ! $isRefunded)
                                        <div class="mt-0.5 text-[10px] font-semibold text-slot-available-fg">+₱{{ number_format($settledOverage, 0) }} overage</div>
                                    @endif
                                    @if ($isRefunded)
                                        <div class="mt-0.5 font-sans text-[10px] font-semibold text-slot-danger-fg">Refunded</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-myres-muted">No transactions match this period and filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($ledgerBookings->hasPages())
                <div class="no-print border-t border-myres-border bg-myres-subtle/50 px-5 py-3">
                    {{ $ledgerBookings->links() }}
                </div>
            @endif
        </div>
    </section>
</div>
