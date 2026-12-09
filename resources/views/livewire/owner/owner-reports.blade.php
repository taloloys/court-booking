<div>
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-24 sm:px-6 lg:px-8">
        {{-- Page Header & Dual Exports --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Income &amp; Activity Reports</h1>
                <p class="mt-1 text-sm text-rally-muted">
                    {{ $business->name }} · Revenue reconciliation, payment channels, refunds, and booking audit for <strong class="font-semibold text-rally-ink">{{ $report['range']['label'] }}</strong>.
                </p>
            </div>
            <div class="no-print flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('owner.payments') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-rally-accent/40 bg-rally-accent-soft px-3.5 text-xs font-bold text-rally-accent transition duration-200 hover:bg-rally-accent hover:text-white"
                >
                    <span>Payment History &amp; Receipts</span>
                    <span aria-hidden="true">→</span>
                </a>
                <button
                    type="button"
                    wire:click="exportUnitSummaryCsv"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent hover:text-rally-accent"
                >
                    <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 5h12M4 10h12M4 15h8"/>
                    </svg>
                    <span>{{ $business->unit_label }} Summary CSV</span>
                </button>
                <button
                    type="button"
                    wire:click="exportCsv"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent hover:text-rally-accent"
                >
                    <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 3v10m0 0-3.5-3.5M10 13l3.5-3.5M4 16h12"/>
                    </svg>
                    <span>Transactions CSV</span>
                </button>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl bg-rally-ink px-4 text-xs font-bold text-rally-on-dark transition duration-200 hover:bg-rally-ink-deep dark:border dark:border-white/15"
                >
                    <svg class="h-4 w-4 text-rally-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 7V3h10v4M5 14H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1M6 12h8v5H6v-5Z"/>
                    </svg>
                    <span>Print Report</span>
                </button>
            </div>
        </div>

        {{-- Period Selector --}}
        <div data-reveal class="no-print mt-5 flex flex-col gap-3 rounded-2xl border border-rally-border bg-rally-surface p-3.5 shadow-[var(--shadow-rally-card)] xl:flex-row xl:items-center xl:justify-between">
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
                        class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs transition duration-150 {{ $period === $key ? 'bg-rally-accent font-bold text-white shadow-xs' : 'border border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-accent/40 hover:text-rally-ink' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @if ($period === 'custom')
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <input type="date" wire:model.live="customFrom" aria-label="Start date" class="min-h-11 min-w-0 flex-1 rounded-xl border border-rally-border bg-rally-subtle px-2.5 font-mono text-xs text-rally-charcoal focus:border-rally-accent focus:outline-none sm:flex-none dark:[color-scheme:dark]">
                    <span class="text-rally-muted">to</span>
                    <input type="date" wire:model.live="customTo" aria-label="End date" class="min-h-11 min-w-0 flex-1 rounded-xl border border-rally-border bg-rally-subtle px-2.5 font-mono text-xs text-rally-charcoal focus:border-rally-accent focus:outline-none sm:flex-none dark:[color-scheme:dark]">
                </div>
            @endif
        </div>

        <div wire:loading.class="opacity-65" wire:target="period,setPeriod,customFrom,customTo" class="transition-opacity duration-200">
            {{-- =================================================================
                 BAND 1: EXECUTIVE VENUE MONEY SUMMARY (100% YOURS · 0% CUT)
            ================================================================== --}}
            <div class="mt-6 overflow-hidden rounded-2xl border border-white/10 bg-rally-ink text-rally-on-dark shadow-[var(--shadow-rally-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 bg-rally-ink-deep/65 px-5 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-rally-on-dark">Venue Revenue &amp; Cash Flow</h2>
                        <span class="rounded-full bg-rally-accent/25 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-rally-accent-light">
                            100% Yours · 0% Commission
                        </span>
                    </div>
                    <div class="font-mono text-xs text-rally-on-dark-muted tabular-nums">
                        Lifetime Earned: <strong class="font-bold text-rally-on-dark">₱{{ number_format((float) $report['summary']['lifetime_net_income'], 0) }}</strong>
                    </div>
                </div>

                <dl class="grid grid-cols-1 divide-y divide-white/10 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
                    <div class="p-5">
                        <dt class="text-xs font-medium text-rally-on-dark-muted">Net Booking Income</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold text-rally-accent-light tabular-nums sm:text-3xl">
                            ₱{{ number_format((float) $report['summary']['net_income'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-rally-on-dark-muted tabular-nums">
                            {{ $report['summary']['successful'] }} verified · Gross ₱{{ number_format((float) $report['summary']['gross_income'], 0) }}
                        </dd>
                    </div>

                    <div class="p-5 sm:border-l sm:border-white/10">
                        <dt class="text-xs font-medium text-rally-on-dark-muted">Online vs. On-Site Walk-In</dt>
                        <dd class="mt-1.5 flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5 font-mono tabular-nums">
                            <span class="text-2xl font-bold text-rally-on-dark sm:text-3xl">₱{{ number_format((float) $report['summary']['online_income'], 0) }}</span>
                            <span class="text-xs text-rally-on-dark-muted">online</span>
                        </dd>
                        <dd class="mt-1.5 text-xs text-rally-on-dark-muted tabular-nums">
                            Walk-In: <strong class="font-mono text-rally-on-dark">₱{{ number_format((float) $report['summary']['walk_in_income'], 0) }}</strong> ({{ $report['summary']['walk_in'] }}) ·
                            Avg ₱{{ number_format((float) $report['summary']['avg_booking_value'], 0) }}/booking
                        </dd>
                    </div>

                    <div class="p-5 sm:border-t sm:border-white/10 lg:border-t-0 lg:border-l">
                        <dt class="text-xs font-medium text-rally-on-dark-muted">Pending QR Verification</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['summary']['pending_verification_amount'] > 0 ? 'text-amber-300' : 'text-rally-on-dark' }}">
                            ₱{{ number_format((float) $report['summary']['pending_verification_amount'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-rally-on-dark-muted tabular-nums">
                            {{ $report['summary']['pending_verification'] }} awaiting QR check · {{ $report['summary']['waitlisted'] }} waitlisted
                        </dd>
                    </div>

                    <div class="p-5 sm:border-t sm:border-l sm:border-white/10 lg:border-t-0">
                        <dt class="text-xs font-medium text-rally-on-dark-muted">Refunds &amp; Cancelled Value</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['summary']['refunded_amount'] > 0 || $report['summary']['pending_refund_amount'] > 0 ? 'text-rose-300' : 'text-rally-on-dark' }}">
                            ₱{{ number_format((float) $report['summary']['refunded_amount'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-rally-on-dark-muted tabular-nums">
                            {{ $report['summary']['refund_approved'] }} refunded · {{ $report['summary']['refund_requested'] }} requested (₱{{ number_format((float) $report['summary']['pending_refund_amount'], 0) }}) ·
                            ₱{{ number_format((float) $report['summary']['lost_amount'], 0) }} lost
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- =================================================================
                 BAND 2: PAYMENT CHANNELS + OUTCOMES & 7-DAY INCOME PULSE
            ================================================================== --}}
            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                {{-- Income by Payment Channel (Cashier Drawer / Digital Wallet Reconciliation) --}}
                <div class="flex flex-col justify-between rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)] lg:col-span-5">
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-rally-ink">Income by Payment Channel</h2>
                            <span class="font-mono text-xs text-rally-muted">Direct to {{ $business->name }}</span>
                        </div>

                        <div class="mt-4 space-y-3.5">
                            @foreach ($report['payment_breakdown'] as $ch)
                                <div wire:key="owner-ch-{{ $ch['value'] }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-rally-charcoal">
                                            {{ $ch['method'] }}
                                            <span class="ml-1 font-normal text-rally-muted tabular-nums">({{ $ch['count'] }})</span>
                                            @if ($ch['pending_count'] > 0)
                                                <span class="ml-1.5 rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">
                                                    +₱{{ number_format((float) $ch['pending_amount'], 0) }} QR hold
                                                </span>
                                            @endif
                                        </span>
                                        <span class="font-mono font-bold text-rally-ink tabular-nums">
                                            ₱{{ number_format((float) $ch['amount'], 0) }}
                                            <span class="ml-1 font-normal text-rally-muted">{{ $ch['share'] }}%</span>
                                        </span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-rally-subtle ring-1 ring-rally-border/70">
                                        <div class="h-full rounded-full bg-rally-accent transition-all duration-300" style="width: {{ $ch['share'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-rally-border pt-3.5 text-xs">
                        <span class="font-semibold text-rally-muted">Period Net Verified Income</span>
                        <span class="font-mono text-sm font-bold text-rally-accent tabular-nums">
                            ₱{{ number_format((float) $report['summary']['net_income'], 0) }}
                        </span>
                    </div>
                </div>

                {{-- Booking Outcomes Strip + 7-Day Income Pulse --}}
                <div class="grid grid-cols-1 gap-6 lg:col-span-7">
                    <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-rally-ink">Booking Activity Breakdown</h2>
                            <span class="font-mono text-xs text-rally-muted tabular-nums">{{ $report['summary']['total_bookings'] }} total in period</span>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl border border-rally-border bg-rally-subtle/75 p-3">
                                <dt class="text-[11px] font-medium text-rally-muted">Successful</dt>
                                <dd class="mt-1 font-mono text-xl font-bold text-slot-available-fg tabular-nums">{{ $report['summary']['successful'] }}</dd>
                                <dd class="mt-0.5 text-[11px] text-rally-muted tabular-nums">{{ $report['summary']['checked_in'] }} checked in</dd>
                            </div>
                            <div class="rounded-xl border border-rally-border bg-rally-subtle/75 p-3">
                                <dt class="text-[11px] font-medium text-rally-muted">On-Site Walk-Ins</dt>
                                <dd class="mt-1 font-mono text-xl font-bold text-rally-ink tabular-nums">{{ $report['summary']['walk_in'] }}</dd>
                                <dd class="mt-0.5 text-[11px] text-rally-muted tabular-nums">₱{{ number_format((float) $report['summary']['walk_in_income'], 0) }}</dd>
                            </div>
                            <div class="rounded-xl border border-rally-border bg-rally-subtle/75 p-3">
                                <dt class="text-[11px] font-medium text-rally-muted">Moved / Rescheduled</dt>
                                <dd class="mt-1 font-mono text-xl font-bold text-rally-accent tabular-nums">{{ $report['summary']['moved'] }}</dd>
                                <dd class="mt-0.5 text-[11px] text-rally-muted">Saved revenue</dd>
                            </div>
                            <div class="rounded-xl border border-rally-border bg-rally-subtle/75 p-3">
                                <dt class="text-[11px] font-medium text-rally-muted">Cancelled / Lost</dt>
                                <dd class="mt-1 font-mono text-xl font-bold text-slot-danger-fg tabular-nums">{{ $report['summary']['cancelled'] + $report['summary']['no_show'] + $report['summary']['expired'] }}</dd>
                                <dd class="mt-0.5 text-[11px] text-rally-muted tabular-nums">{{ $report['summary']['cancelled'] }} canc · {{ $report['summary']['no_show'] }} no-show</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-rally-ink">7-Day Income &amp; Booking Pulse</h2>
                            <span class="font-mono text-xs text-rally-muted">Asia/Manila daily earnings</span>
                        </div>

                        <div class="no-scrollbar mt-4 overflow-x-auto">
                            <div class="grid h-36 min-w-[300px] grid-cols-7 items-end gap-1 pt-2 sm:gap-2" role="img" aria-label="Daily bookings and peso earnings over the past 7 days">
                                @foreach ($report['pulse'] as $day)
                                    <div wire:key="owner-pulse-{{ $day['date'] }}" class="flex h-full min-w-0 flex-col items-center justify-end gap-1">
                                        <span class="font-mono text-[11px] font-bold text-rally-ink tabular-nums">{{ $day['bookings'] }}</span>
                                        <div class="flex w-full flex-1 items-end justify-center">
                                            <div
                                                class="w-full max-w-10 rounded-t-lg transition-all duration-300 {{ $day['bookings'] > 0 ? 'bg-rally-accent' : 'bg-rally-border/70' }}"
                                                style="height: {{ $day['height_pct'] }}%"
                                                title="{{ $day['label'] }} {{ $day['short_date'] }}: {{ $day['bookings'] }} bookings · ₱{{ number_format((float) $day['income'], 0) }}"
                                            ></div>
                                        </div>
                                        <div class="w-full text-center leading-tight">
                                            <div class="text-[11px] font-semibold text-rally-charcoal">{{ $day['label'] }}</div>
                                            <div class="truncate font-mono text-[9px] text-rally-muted tabular-nums sm:text-[10px]">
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
            <div class="mt-6 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rally-border px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-rally-ink">Performance by {{ $business->unit_label }}</h2>
                        <p class="mt-0.5 text-xs text-rally-muted">Revenue, walk-ins, reschedules, and refunds across every configured {{ strtolower($business->unit_label) }}.</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-rally-muted tabular-nums">{{ count($report['unit_rows']) }} {{ strtolower($business->unitLabelPlural()) }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-rally-border bg-rally-subtle font-semibold text-rally-muted">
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
                        <tbody class="divide-y divide-rally-border">
                            @forelse ($report['unit_rows'] as $uRow)
                                <tr wire:key="owner-unit-row-{{ $uRow['id'] }}" class="transition-colors duration-150 hover:bg-rally-subtle/70">
                                    <td class="px-5 py-3.5 font-bold text-rally-ink">
                                        {{ $uRow['name'] }}
                                        @if (! $uRow['is_active'])
                                            <span class="ml-1.5 rounded-full bg-slot-blocked-bg px-2 py-0.5 text-[10px] font-semibold text-slot-blocked-fg">Paused</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right font-mono text-rally-muted tabular-nums">₱{{ number_format((float) $uRow['rate'], 0) }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono font-bold text-slot-available-fg tabular-nums">{{ $uRow['successful'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono text-rally-charcoal tabular-nums">{{ $uRow['walk_in'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono text-rally-accent tabular-nums">{{ $uRow['moved'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono text-rally-muted tabular-nums">{{ $uRow['cancelled_or_refunded'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-mono tabular-nums {{ $uRow['refunded_amount'] > 0 ? 'font-bold text-slot-danger-fg' : 'text-rally-muted' }}">
                                        ₱{{ number_format((float) $uRow['refunded_amount'], 0) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono tabular-nums">
                                        <div class="font-bold text-rally-ink">₱{{ number_format((float) $uRow['net_income'], 0) }}</div>
                                        @if ($uRow['pending_amount'] > 0)
                                            <div class="mt-0.5 text-[11px] text-slot-waitlist-fg">+₱{{ number_format((float) $uRow['pending_amount'], 0) }} QR hold</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-8 text-center text-rally-muted">No units configured yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($report['unit_rows'] !== [])
                            <tfoot class="border-t-2 border-rally-border bg-rally-subtle/80 font-mono text-xs font-bold text-rally-ink tabular-nums">
                                <tr>
                                    <td colspan="2" class="px-5 py-3 font-sans text-xs font-bold text-rally-ink">
                                        Totals ({{ count($report['unit_rows']) }} {{ strtolower($business->unitLabelPlural()) }})
                                    </td>
                                    <td class="px-4 py-3 text-right text-slot-available-fg">{{ $report['unit_totals']['successful'] }}</td>
                                    <td class="px-4 py-3 text-right">{{ $report['unit_totals']['walk_in'] }}</td>
                                    <td class="px-4 py-3 text-right text-rally-accent">{{ $report['unit_totals']['moved'] }}</td>
                                    <td class="px-4 py-3 text-right text-rally-muted">{{ $report['unit_totals']['cancelled_or_refunded'] }}</td>
                                    <td class="px-4 py-3 text-right {{ $report['unit_totals']['refunded_amount'] > 0 ? 'text-slot-danger-fg' : 'text-rally-muted' }}">
                                        ₱{{ number_format((float) $report['unit_totals']['refunded_amount'], 0) }}
                                    </td>
                                    <td class="px-5 py-3 text-right text-rally-accent">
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
            </div>
        </div>

        {{-- =================================================================
             BAND 4: ITEMIZED RESERVATION & REFUND LEDGER (RECONCILIATION)
        ================================================================== --}}
        <div class="mt-6 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
            <div class="flex flex-col gap-3 border-b border-rally-border px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-base font-bold text-rally-ink">Reservation &amp; Refund Ledger</h2>
                    <p class="mt-0.5 text-xs text-rally-muted">Search and reconcile every booking, payment reference, screenshot proof, reschedule, and refund.</p>
                </div>

                <div class="no-print flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="relative w-full sm:w-auto sm:min-w-52 sm:flex-none">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-rally-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/><path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="ledgerSearch"
                            placeholder="Search code, customer, phone, ref #…"
                            aria-label="Search reservation ledger"
                            class="min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle pl-8.5 pr-3 text-xs text-rally-charcoal placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                        <select wire:model.live="paymentMethodFilter" aria-label="Filter by payment method" class="min-h-11 w-full min-w-0 cursor-pointer rounded-xl border border-rally-border bg-rally-subtle px-3 py-2 pr-8 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none sm:w-auto">
                            <option value="all">All Methods</option>
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->value }}">{{ $method->shortLabel() }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="ledgerFilter" aria-label="Filter transactions" class="min-h-11 w-full min-w-0 cursor-pointer rounded-xl border border-rally-border bg-rally-subtle px-3 py-2 pr-8 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none sm:w-auto">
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
                            class="min-h-11 cursor-pointer rounded-xl px-2.5 text-left text-xs font-bold text-rally-accent hover:underline sm:text-center"
                        >
                            Reset
                        </button>
                    @endif
                </div>
            </div>

            {{-- Filtered Ledger Money Reconciliation Strip --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rally-border bg-rally-subtle/60 px-5 py-2.5 text-xs">
                <span class="font-mono font-semibold text-rally-muted tabular-nums">
                    {{ $ledgerTotals['count'] }} {{ $ledgerTotals['count'] === 1 ? 'transaction' : 'transactions' }} shown
                </span>
                <div class="flex flex-wrap items-center gap-x-5 gap-y-1 font-mono tabular-nums">
                    <span>
                        <span class="font-sans text-rally-muted">Verified:</span>
                        <strong class="font-bold text-slot-available-fg">₱{{ number_format((float) $ledgerTotals['verified_income'], 0) }}</strong>
                    </span>
                    <span>
                        <span class="font-sans text-rally-muted">Pending QR:</span>
                        <strong class="font-bold text-slot-waitlist-fg">₱{{ number_format((float) $ledgerTotals['pending_qr'], 0) }}</strong>
                    </span>
                    <span>
                        <span class="font-sans text-rally-muted">Refunded:</span>
                        <strong class="font-bold text-slot-danger-fg">₱{{ number_format((float) $ledgerTotals['refunded'], 0) }}</strong>
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-rally-border bg-rally-subtle font-semibold text-rally-muted">
                        <tr>
                            <th class="px-5 py-3">Date / Code</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Slot(s)</th>
                            <th class="px-4 py-3">Status &amp; Flags</th>
                            <th class="px-4 py-3">Payment &amp; Ref #</th>
                            <th class="px-5 py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rally-border">
                        @forelse ($ledgerBookings as $booking)
                            @php $isRefunded = $booking->refund_status === \App\Enums\RefundStatus::Approved; @endphp
                            <tr wire:key="owner-ledger-{{ $booking->id }}" class="transition-colors duration-150 hover:bg-rally-subtle/70">
                                <td class="px-5 py-3.5 align-top font-mono tabular-nums">
                                    <div class="font-bold text-rally-ink">{{ $booking->booking_code }}</div>
                                    <div class="mt-0.5 text-[11px] text-rally-muted">{{ $booking->created_at?->timezone('Asia/Manila')->format('M j, Y h:i A') }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-rally-charcoal">{{ $booking->customer_name }}</div>
                                    <div class="font-mono text-[11px] text-rally-muted">{{ $booking->phone }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    @foreach ($booking->slots as $slot)
                                        <div class="text-[11px] text-rally-charcoal">
                                            <strong>{{ $slot->bookableUnit?->name ?? 'Unit' }}</strong> ·
                                            <span class="font-mono">{{ $slot->date?->format('M j') }} {{ $slot->formattedTimeRange() }}</span>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="flex flex-wrap gap-1">
                                        <x-rally.status-pill :variant="$booking->status->badgeVariant()">
                                            {{ $booking->status->label() }}
                                        </x-rally.status-pill>
                                        @if ($booking->reschedule_count > 0)
                                            <span class="rounded-full bg-rally-accent-soft px-2 py-0.5 font-mono text-[10px] font-bold text-rally-accent">Moved {{ $booking->reschedule_count }}×</span>
                                        @endif
                                        @if ($booking->refund_status !== null)
                                            <x-rally.status-pill :variant="$booking->refund_status->badgeVariant()">
                                                {{ $booking->refund_status->label() }}
                                            </x-rally.status-pill>
                                        @endif
                                    </div>
                                    @if ($booking->refund_reason)
                                        <div class="mt-1 text-[11px] text-rally-muted">Refund: {{ $booking->refund_reason }}</div>
                                    @elseif ($booking->cancelled_reason)
                                        <div class="mt-1 text-[11px] text-rally-muted">{{ $booking->cancelled_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top font-mono text-[11px]">
                                    <div class="font-semibold text-rally-charcoal">{{ $booking->payment_method->shortLabel() }}</div>
                                    @if ($booking->payment_reference_number)
                                        <div class="text-rally-muted">{{ $booking->payment_reference_number }}</div>
                                    @endif
                                    @if ($booking->payment_proof_path)
                                        <a
                                            href="{{ route('owner.bookings.payment-proof', ['booking' => $booking->id]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="no-print mt-0.5 inline-block font-sans text-[11px] font-bold text-rally-accent hover:underline"
                                        >
                                            View Proof ↗
                                        </a>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right align-top font-mono tabular-nums">
                                    <div class="font-bold {{ $isRefunded ? 'text-slot-danger-fg line-through' : 'text-rally-ink' }}">
                                        {{ $booking->formattedTotalAmount() }}
                                    </div>
                                    @if ($isRefunded)
                                        <div class="mt-0.5 font-sans text-[10px] font-semibold text-slot-danger-fg">Refunded</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-rally-muted">No transactions match this period and filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($ledgerBookings->hasPages())
                <div class="no-print border-t border-rally-border bg-rally-subtle/50 px-5 py-3">
                    {{ $ledgerBookings->links() }}
                </div>
            @endif
        </div>
    </section>
</div>
