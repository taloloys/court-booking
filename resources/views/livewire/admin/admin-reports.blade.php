<div x-on:keydown.escape.window="$wire.closeRejectModal()">
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-16 sm:px-6 lg:px-8">
        {{-- Page Header & Export Actions --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">Reports &amp; SaaS Billing</h1>
                <p class="mt-1 text-sm text-myres-muted">
                    Financial ledger, subscription receivables, and partner money flow for <strong class="font-semibold text-myres-ink">{{ $report['range']['label'] }}</strong>.
                </p>
            </div>
            <div class="no-print flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:click="exportCsv"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                >
                    <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 3v10m0 0-3.5-3.5M10 13l3.5-3.5M4 16h12"/>
                    </svg>
                    <span>Venue Report CSV</span>
                </button>
                <button
                    type="button"
                    wire:click="exportLedgerCsv"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                >
                    <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 5h12M4 10h12M4 15h8"/>
                    </svg>
                    <span>Payment Ledger CSV</span>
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

        {{-- Period & Business Filter Bar --}}
        <div class="no-print mt-5 flex flex-col gap-3 rounded-2xl border border-myres-border bg-myres-surface p-3.5 shadow-[var(--shadow-myres-card)] xl:flex-row xl:items-center xl:justify-between">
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

                <select wire:model.live="businessFilter" aria-label="Filter report by business" class="min-h-11 w-full cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3 py-2 pr-8 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:w-auto sm:min-w-48">
                    <option value="all">All Partner Businesses</option>
                    @foreach ($businesses as $biz)
                        <option value="{{ $biz->id }}">{{ $biz->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Pending Subscription Payment Proof Approvals Queue (Highest Priority Action) --}}
        @if ($pendingQueue->isNotEmpty())
            <div class="mt-6 overflow-hidden rounded-2xl border border-slot-waitlist-border/55 bg-myres-surface shadow-[var(--shadow-myres-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slot-waitlist-border/35 bg-slot-waitlist-bg/65 px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-bold text-slot-waitlist-fg">
                            Pending SaaS Payment Approvals ({{ $pendingQueue->count() }})
                        </h2>
                        <p class="mt-0.5 text-xs text-myres-charcoal">
                            Verify GCash, GoTyme, or MariBank transfers to <span class="font-mono font-semibold">{{ config('billing.account_number') }}</span> before extending partner access.
                        </p>
                    </div>
                    <span class="rounded-full bg-myres-surface px-3 py-1 font-mono text-xs font-bold text-slot-waitlist-fg ring-1 ring-slot-waitlist-border/40 tabular-nums">
                        ₱{{ number_format((float) $pendingQueue->sum('amount'), 0) }} awaiting review
                    </span>
                </div>

                <ul class="divide-y divide-myres-border">
                    @foreach ($pendingQueue as $pending)
                        @php $owner = $pending->business?->owners->first(); @endphp
                        <li wire:key="pending-sub-{{ $pending->id }}" class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-myres-ink">{{ $pending->business?->name }}</span>
                                    <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[11px] font-bold text-myres-accent tabular-nums">
                                        {{ $pending->formattedAmount() }} · +{{ $pending->days_extended }}d
                                    </span>
                                    <span class="rounded-md bg-myres-subtle px-2 py-0.5 font-mono text-[11px] font-semibold text-myres-charcoal ring-1 ring-myres-border">
                                        {{ $pending->payment_channel }}
                                    </span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-myres-muted">
                                    <span>Phone: <strong class="font-mono text-myres-charcoal tabular-nums">{{ $pending->business?->contact_phone }}</strong></span>
                                    @if ($owner)
                                        <span>Owner: {{ $owner->email }}</span>
                                    @endif
                                    <span class="font-mono tabular-nums">Submitted {{ $pending->created_at?->timezone('Asia/Manila')->format('M j, Y h:i A') }}</span>
                                </div>
                            </div>

                            <div class="no-print flex flex-wrap items-center gap-2">
                                @if ($pending->proof_path)
                                    <a
                                        href="{{ route('admin.subscription-payments.proof', ['payment' => $pending->id]) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-11 items-center rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent"
                                    >
                                        View Screenshot ↗
                                    </a>
                                @endif
                                <button
                                    type="button"
                                    wire:click="approvePayment({{ $pending->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="approvePayment({{ $pending->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition duration-200 hover:bg-myres-accent-hover disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    Approve &amp; Extend (+{{ $pending->days_extended }}d)
                                </button>
                                <button
                                    type="button"
                                    wire:click="openRejectModal({{ $pending->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 text-xs font-bold text-slot-danger-fg transition duration-200 hover:bg-slot-danger-fg hover:text-white"
                                >
                                    Reject
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div wire:loading.class="opacity-65" wire:target="period,setPeriod,customFrom,customTo,businessFilter" class="transition-opacity duration-200">
            {{-- =================================================================
                 BAND 1: PLATFORM SAAS MONEY (YOUR INCOME — ₱700/MO FLAT)
            ================================================================== --}}
            <div class="mt-6 overflow-hidden rounded-2xl border border-white/10 bg-myres-ink text-myres-on-dark shadow-[var(--shadow-myres-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 bg-myres-ink-deep/65 px-5 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-myres-on-dark">Platform SaaS Revenue</h2>
                        <span class="rounded-full bg-myres-accent/25 px-2.5 py-0.5 font-mono text-[11px] font-semibold text-myres-accent-light">
                            Your Income · ₱{{ number_format((int) config('billing.monthly_rate', 700), 0) }}/mo Flat · {{ config('billing.account_number') }}
                        </span>
                    </div>
                    <div class="font-mono text-xs text-myres-on-dark-muted tabular-nums">
                        Lifetime Collected: <strong class="font-bold text-myres-on-dark">₱{{ number_format((float) $report['saas']['lifetime_collected'], 0) }}</strong>
                        ({{ $report['saas']['lifetime_approved_count'] }} {{ $report['saas']['lifetime_approved_count'] === 1 ? 'payment' : 'payments' }})
                    </div>
                </div>

                <dl class="grid grid-cols-1 divide-y divide-white/10 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
                    <div class="p-5">
                        <dt class="text-xs font-medium text-myres-on-dark-muted">Collected ({{ $report['range']['label'] }})</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold text-myres-accent-light tabular-nums sm:text-3xl">
                            ₱{{ number_format((float) $report['saas']['collected_revenue'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-on-dark-muted tabular-nums">
                            {{ $report['saas']['approved_count'] }} approved {{ $report['saas']['approved_count'] === 1 ? 'renewal' : 'renewals' }}
                        </dd>
                    </div>

                    <div class="p-5 sm:border-l sm:border-white/10">
                        <dt class="text-xs font-medium text-myres-on-dark-muted">Active Monthly Run Rate (MRR)</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold text-myres-on-dark tabular-nums sm:text-3xl">
                            ₱{{ number_format((float) $report['saas']['active_mrr'], 0) }}<span class="text-sm font-normal text-myres-on-dark-muted">/mo</span>
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-on-dark-muted tabular-nums">
                            {{ $report['saas']['paid_businesses_count'] }} paid · ARR ₱{{ number_format((float) $report['saas']['projected_arr'], 0) }} ·
                            <span class="text-myres-accent-light">+₱{{ number_format((float) $report['saas']['trial_pipeline_mrr'], 0) }} trial pipeline ({{ $report['saas']['trial_businesses_count'] }})</span>
                        </dd>
                    </div>

                    <div class="p-5 sm:border-t sm:border-white/10 lg:border-t-0 lg:border-l">
                        <dt class="text-xs font-medium text-myres-on-dark-muted">Pending &amp; Upcoming (7 Days)</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['saas']['pending_amount'] > 0 || $report['saas']['upcoming_renewal_amount'] > 0 ? 'text-amber-300' : 'text-myres-on-dark' }}">
                            ₱{{ number_format((float) ($report['saas']['pending_amount'] + $report['saas']['upcoming_renewal_amount']), 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-on-dark-muted tabular-nums">
                            ₱{{ number_format((float) $report['saas']['pending_amount'], 0) }} awaiting review ({{ $report['saas']['pending_count'] }}) ·
                            ₱{{ number_format((float) $report['saas']['upcoming_renewal_amount'], 0) }} unpaid due ({{ $report['saas']['expiring_soon_unsubmitted_count'] ?? $report['saas']['expiring_soon_count'] }} ≤7d
                            @if (($report['saas']['past_due_unsubmitted_count'] ?? 0) > 0)
                                , {{ $report['saas']['past_due_unsubmitted_count'] }} past due
                            @endif)
                        </dd>
                    </div>

                    <div class="p-5 sm:border-t sm:border-l sm:border-white/10 lg:border-t-0">
                        <dt class="text-xs font-medium text-myres-on-dark-muted">At-Risk &amp; Rejected</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['saas']['at_risk_mrr'] > 0 || $report['saas']['rejected_amount'] > 0 ? 'text-rose-300' : 'text-myres-on-dark' }}">
                            ₱{{ number_format((float) $report['saas']['at_risk_mrr'], 0) }}<span class="text-sm font-normal text-myres-on-dark-muted">/mo</span>
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-on-dark-muted tabular-nums">
                            {{ $report['saas']['suspended_businesses_count'] }} suspended
                            @if (($report['saas']['past_due_businesses_count'] ?? 0) > 0)
                                · {{ $report['saas']['past_due_businesses_count'] }} past due
                            @endif
                            · {{ $report['saas']['rejected_count'] }} rejected (₱{{ number_format((float) $report['saas']['rejected_amount'], 0) }})
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- =================================================================
                 BAND 2: PARTNER VENUE CUSTOMER MONEY FLOW (0% COMMISSION GMV)
            ================================================================== --}}
            <div class="mt-5 overflow-hidden rounded-2xl border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border bg-myres-subtle/70 px-5 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-myres-ink">Partner Venue Customer Money Flow</h2>
                        <span class="rounded-full bg-slot-available-bg px-2.5 py-0.5 text-[11px] font-semibold text-slot-available-fg">
                            100% Direct-to-Owner · 0% Platform Cut
                        </span>
                    </div>
                    <span class="font-mono text-xs text-myres-muted tabular-nums">
                        {{ $report['bookings']['total'] }} total bookings in period
                    </span>
                </div>

                <dl class="grid grid-cols-1 divide-y divide-myres-border sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
                    <div class="p-5">
                        <dt class="text-xs font-medium text-myres-muted">Net Verified Customer Volume</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold text-slot-available-fg tabular-nums sm:text-3xl">
                            ₱{{ number_format((float) $report['bookings']['customer_volume'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-muted tabular-nums">
                            {{ $report['bookings']['successful'] }} verified ({{ $report['bookings']['checked_in'] }} checked in · {{ $report['bookings']['walk_in'] }} walk-ins)
                            @if (($report['bookings']['consumable_overage_volume'] ?? 0) > 0)
                                · <strong class="font-mono text-slot-available-fg">+₱{{ number_format((float) $report['bookings']['consumable_overage_volume'], 0) }} overages</strong>
                            @endif
                        </dd>
                    </div>

                    <div class="p-5 sm:border-l sm:border-myres-border">
                        <dt class="text-xs font-medium text-myres-muted">Pending QR Holds (Unverified)</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['bookings']['pending_qr_volume'] > 0 ? 'text-slot-waitlist-fg' : 'text-myres-ink' }}">
                            ₱{{ number_format((float) $report['bookings']['pending_qr_volume'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-muted tabular-nums">
                            {{ $report['bookings']['pending_qr'] }} awaiting owner QR check · {{ $report['bookings']['waitlisted'] }} waitlisted
                        </dd>
                    </div>

                    <div class="p-5 sm:border-t sm:border-myres-border lg:border-t-0 lg:border-l">
                        <dt class="text-xs font-medium text-myres-muted">Customer Refunds</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold tabular-nums sm:text-3xl {{ $report['bookings']['refunded_amount'] > 0 ? 'text-slot-danger-fg' : 'text-myres-ink' }}">
                            ₱{{ number_format((float) $report['bookings']['refunded_amount'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-muted tabular-nums">
                            {{ $report['bookings']['refunded_count'] }} approved · {{ $report['bookings']['pending_refund_count'] }} requested (₱{{ number_format((float) $report['bookings']['pending_refund_amount'], 0) }})
                        </dd>
                    </div>

                    <div class="p-5 sm:border-t sm:border-l sm:border-myres-border lg:border-t-0">
                        <dt class="text-xs font-medium text-myres-muted">Cancelled / Lost Booking Value</dt>
                        <dd class="mt-1.5 font-mono text-2xl font-bold text-myres-ink tabular-nums sm:text-3xl">
                            ₱{{ number_format((float) $report['bookings']['lost_volume'], 0) }}
                        </dd>
                        <dd class="mt-1.5 text-xs text-myres-muted tabular-nums">
                            {{ $report['bookings']['cancelled'] }} cancelled · {{ $report['bookings']['no_show'] }} no-show · {{ $report['bookings']['expired'] }} expired · {{ $report['bookings']['moved'] }} moved
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- =================================================================
                 BAND 3: PAYMENT RECONCILIATION CHANNELS + 7-DAY PULSE
            ================================================================== --}}
            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                {{-- SaaS Collections by Digital Bank Channel --}}
                <div class="flex flex-col justify-between rounded-2xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)] lg:col-span-5">
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-myres-ink">SaaS Collections by Channel</h2>
                            <span class="font-mono text-xs text-myres-muted tabular-nums">Acct: {{ config('billing.account_number') }}</span>
                        </div>

                        <div class="mt-4 space-y-3.5">
                            @foreach ($report['saas']['channels'] as $ch)
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-myres-charcoal">
                                            {{ $ch['channel'] }}
                                            <span class="ml-1 font-normal text-myres-muted tabular-nums">({{ $ch['count'] }})</span>
                                            @if ($ch['pending_count'] > 0)
                                                <span class="ml-1.5 rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">
                                                    +₱{{ number_format((float) $ch['pending_amount'], 0) }} pending
                                                </span>
                                            @endif
                                        </span>
                                        <span class="font-mono font-bold text-myres-ink tabular-nums">
                                            ₱{{ number_format((float) $ch['amount'], 0) }}
                                            <span class="ml-1 font-normal text-myres-muted">{{ $ch['share'] }}%</span>
                                        </span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-myres-subtle ring-1 ring-myres-border/70">
                                        <div
                                            class="h-full rounded-full bg-myres-accent transition-all duration-300"
                                            style="width: {{ $ch['share'] }}%"
                                        ></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-myres-border pt-3.5 text-xs">
                        <span class="font-semibold text-myres-muted">Period Approved Total</span>
                        <span class="font-mono text-sm font-bold text-myres-accent tabular-nums">
                            ₱{{ number_format((float) $report['saas']['collected_revenue'], 0) }}
                        </span>
                    </div>
                </div>

                {{-- Customer Payment Methods + 7-Day Financial Pulse --}}
                <div class="grid grid-cols-1 gap-6 lg:col-span-7">
                    <div class="rounded-2xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-myres-ink">Partner Customer Payments by Method</h2>
                            <span class="font-mono text-xs text-myres-muted tabular-nums">Net verified: ₱{{ number_format((float) $report['bookings']['customer_volume'], 0) }}</span>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @foreach ($report['bookings']['payment_methods'] as $pm)
                                <div class="rounded-xl border border-myres-border bg-myres-subtle/75 p-3.5">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-myres-charcoal">{{ $pm['short_label'] }}</span>
                                        <span class="font-mono text-[11px] text-myres-muted tabular-nums">{{ $pm['share'] }}%</span>
                                    </div>
                                    <div class="mt-1.5 font-mono text-lg font-bold text-myres-ink tabular-nums">
                                        ₱{{ number_format((float) $pm['amount'], 0) }}
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-myres-muted tabular-nums">
                                        {{ $pm['count'] }} {{ $pm['count'] === 1 ? 'booking' : 'bookings' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="rounded-2xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-base font-bold text-myres-ink">7-Day Booking &amp; Volume Pulse</h2>
                            <span class="font-mono text-xs text-myres-muted">Asia/Manila daily activity</span>
                        </div>

                        <div class="no-scrollbar mt-4 overflow-x-auto">
                            <div class="grid h-36 min-w-[300px] grid-cols-7 items-end gap-1 pt-2 sm:gap-2" role="img" aria-label="Daily booking count and peso volume over the past 7 days">
                                @foreach ($report['pulse'] as $day)
                                    <div class="flex h-full min-w-0 flex-col items-center justify-end gap-1">
                                        <span class="font-mono text-[11px] font-bold text-myres-ink tabular-nums">{{ $day['bookings'] }}</span>
                                        <div class="flex w-full flex-1 items-end justify-center">
                                            <div
                                                class="w-full max-w-10 rounded-t-lg transition-all duration-300 {{ $day['bookings'] > 0 ? 'bg-myres-accent' : 'bg-myres-border/70' }}"
                                                style="height: {{ $day['height_pct'] }}%"
                                                title="{{ $day['label'] }} {{ $day['short_date'] }}: {{ $day['bookings'] }} bookings · ₱{{ number_format((float) $day['volume'], 0) }}"
                                            ></div>
                                        </div>
                                        <div class="w-full text-center leading-tight">
                                            <div class="text-[11px] font-semibold text-myres-charcoal">{{ $day['label'] }}</div>
                                            <div class="truncate font-mono text-[9px] text-myres-muted tabular-nums sm:text-[10px]">
                                                {{ $day['volume'] > 0 ? '₱'.number_format((float) $day['volume'], 0) : $day['short_date'] }}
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
                 BAND 4: CLIENT DIRECTORY & VENUE FINANCIAL PERFORMANCE TABLE
            ================================================================== --}}
            <div class="mt-6 overflow-hidden rounded-2xl border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border px-5 py-4">
                    <div>
                        <h2 class="text-base font-bold text-myres-ink">Client Directory &amp; Venue Performance Report</h2>
                        <p class="mt-0.5 text-xs text-myres-muted">Day-1 onboarding date, owner contact, renewal schedule, SaaS billing paid, refunds, and net customer volume.</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-myres-muted tabular-nums">{{ count($report['business_rows']) }} {{ count($report['business_rows']) === 1 ? 'venue' : 'venues' }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-myres-border bg-myres-subtle font-semibold text-myres-muted">
                            <tr>
                                <th class="px-5 py-3">Partner Venue &amp; Day 1</th>
                                <th class="px-4 py-3">Owner Contact</th>
                                <th class="px-4 py-3">Subscription &amp; Due</th>
                                <th class="px-4 py-3 text-right">SaaS Paid (Period / Life)</th>
                                <th class="px-4 py-3 text-right">Bookings</th>
                                <th class="px-4 py-3 text-right">Refunds</th>
                                <th class="px-5 py-3 text-right">Net Volume</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-myres-border">
                            @forelse ($report['business_rows'] as $row)
                                <tr wire:key="report-biz-{{ $row['id'] }}" class="transition-colors duration-150 hover:bg-myres-subtle/70">
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="font-bold text-myres-ink">{{ $row['name'] }}</div>
                                        <div class="mt-0.5 text-[11px] text-myres-muted">
                                            {{ $row['category'] }} · Day 1: <span class="font-mono tabular-nums">{{ $row['onboarded_at'] }}</span>
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-myres-muted">{{ $row['address'] }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="font-semibold text-myres-charcoal">{{ $row['owner_name'] }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] text-myres-ink tabular-nums">{{ $row['contact_phone'] }}</div>
                                        <div class="mt-0.5 text-[11px] text-myres-muted">{{ $row['owner_email'] }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <x-myres.status-pill :variant="$row['subscription_variant']">
                                            {{ $row['subscription_badge'] }}
                                        </x-myres.status-pill>
                                        <div class="mt-1 font-mono text-[11px] tabular-nums {{ $row['is_expiring_soon'] ? 'font-bold text-slot-waitlist-fg' : 'text-myres-muted' }}">
                                            Due: {{ $row['renewal_due_at'] }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-right align-top font-mono tabular-nums">
                                        <div class="font-bold text-myres-accent">₱{{ number_format((float) $row['period_saas_paid'], 0) }}</div>
                                        @if ($row['pending_saas_amount'] > 0)
                                            <div class="mt-0.5 text-[11px] font-semibold text-slot-waitlist-fg">
                                                +₱{{ number_format((float) $row['pending_saas_amount'], 0) }} pending
                                            </div>
                                        @endif
                                        <div class="mt-0.5 text-[11px] text-myres-muted">Life: ₱{{ number_format((float) $row['lifetime_saas_paid'], 0) }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-right align-top font-mono tabular-nums">
                                        <div class="font-bold text-myres-ink">{{ $row['total_bookings'] }} total</div>
                                        <div class="mt-0.5 text-[11px] text-myres-muted">
                                            {{ $row['successful_bookings'] }} ok · {{ $row['walk_in_bookings'] }} walk · {{ $row['cancelled_or_lost'] }} lost
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-right align-top font-mono tabular-nums">
                                        @if ($row['refunded_amount'] > 0)
                                            <div class="font-bold text-slot-danger-fg">₱{{ number_format((float) $row['refunded_amount'], 0) }}</div>
                                            <div class="mt-0.5 text-[11px] text-myres-muted">{{ $row['refunded_count'] }} {{ $row['refunded_count'] === 1 ? 'refund' : 'refunds' }}</div>
                                        @else
                                            <span class="text-myres-muted">₱0</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right align-top font-mono tabular-nums">
                                        <div class="font-bold text-myres-ink">₱{{ number_format((float) $row['customer_volume'], 0) }}</div>
                                        @if ($row['pending_qr_volume'] > 0)
                                            <div class="mt-0.5 text-[11px] text-slot-waitlist-fg">
                                                +₱{{ number_format((float) $row['pending_qr_volume'], 0) }} QR hold
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-myres-muted">No partner businesses found for this filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($report['business_rows'] !== [])
                            <tfoot class="border-t-2 border-myres-border bg-myres-subtle/80 font-mono text-xs font-bold text-myres-ink tabular-nums">
                                <tr>
                                    <td colspan="3" class="px-5 py-3 font-sans text-xs font-bold text-myres-ink">
                                        Totals ({{ count($report['business_rows']) }} {{ count($report['business_rows']) === 1 ? 'venue' : 'venues' }})
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="text-myres-accent">₱{{ number_format((float) $report['totals']['period_saas_paid'], 0) }}</div>
                                        <div class="text-[11px] font-medium text-myres-muted">Life: ₱{{ number_format((float) $report['totals']['lifetime_saas_paid'], 0) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div>{{ $report['totals']['total_bookings'] }} total</div>
                                        <div class="text-[11px] font-medium text-myres-muted">{{ $report['totals']['successful_bookings'] }} ok · {{ $report['totals']['cancelled_or_lost'] }} lost</div>
                                    </td>
                                    <td class="px-4 py-3 text-right {{ $report['totals']['refunded_amount'] > 0 ? 'text-slot-danger-fg' : 'text-myres-muted' }}">
                                        ₱{{ number_format((float) $report['totals']['refunded_amount'], 0) }}
                                    </td>
                                    <td class="px-5 py-3 text-right text-slot-available-fg">
                                        ₱{{ number_format((float) $report['totals']['customer_volume'], 0) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        {{-- =================================================================
             BAND 5: ITEMIZED SAAS SUBSCRIPTION PAYMENT LEDGER (RECONCILIATION)
        ================================================================== --}}
        <div class="mt-6 overflow-hidden rounded-2xl border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
            <div class="flex flex-col gap-3 border-b border-myres-border px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-base font-bold text-myres-ink">SaaS Subscription Payment Ledger</h2>
                    <p class="mt-0.5 text-xs text-myres-muted">Bank reconciliation log for every GCash, GoTyme, MariBank, and cash subscription transfer.</p>
                </div>

                <div class="no-print flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="relative w-full sm:w-auto sm:min-w-52 sm:flex-none">
                        <svg class="pointer-events-none absolute top-1/2 left-3 h-3.5 w-3.5 -translate-y-1/2 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="9" r="6"/><path d="M17 17l-3.5-3.5"/>
                        </svg>
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="ledgerSearch"
                            placeholder="Search channel, notes, or business…"
                            aria-label="Search payment ledger"
                            class="min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle pl-8.5 pr-3 text-xs text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none sm:min-h-10"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                        <select wire:model.live="ledgerChannelFilter" aria-label="Filter payment ledger by channel" class="min-h-11 w-full min-w-0 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3 py-2 pr-8 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:min-h-10 sm:w-auto">
                            <option value="all">All Channels</option>
                            @foreach ($paymentChannels as $channelOption)
                                <option value="{{ $channelOption }}">{{ $channelOption }}</option>
                            @endforeach
                        </select>

                        <select wire:model.live="ledgerStatusFilter" aria-label="Filter payment ledger by status" class="min-h-11 w-full min-w-0 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3 py-2 pr-8 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:outline-none sm:min-h-10 sm:w-auto">
                            <option value="all">All Statuses</option>
                            <option value="approved">Approved</option>
                            <option value="pending">Pending Review</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>

                    @if ($hasLedgerFilters)
                        <button
                            type="button"
                            wire:click="resetLedgerFilters"
                            class="min-h-11 cursor-pointer rounded-xl px-2.5 text-left text-xs font-bold text-myres-accent hover:underline sm:min-h-10 sm:text-center"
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
                        <span class="font-sans text-myres-muted">Approved:</span>
                        <strong class="font-bold text-slot-available-fg">₱{{ number_format((float) $ledgerTotals['approved_amount'], 0) }}</strong>
                        <span class="text-myres-muted">(+{{ $ledgerTotals['days_extended'] }}d)</span>
                    </span>
                    <span>
                        <span class="font-sans text-myres-muted">Pending:</span>
                        <strong class="font-bold text-slot-waitlist-fg">₱{{ number_format((float) $ledgerTotals['pending_amount'], 0) }}</strong>
                    </span>
                    <span>
                        <span class="font-sans text-myres-muted">Rejected:</span>
                        <strong class="font-bold text-slot-danger-fg">₱{{ number_format((float) $ledgerTotals['rejected_amount'], 0) }}</strong>
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-myres-border bg-myres-subtle font-semibold text-myres-muted">
                        <tr>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-4 py-3">Partner Business</th>
                            <th class="px-4 py-3">Channel &amp; Proof</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Reviewed By</th>
                            <th class="px-5 py-3 text-right">Amount / Days</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-myres-border">
                        @forelse ($ledgerPayments as $payment)
                            <tr wire:key="ledger-pay-{{ $payment->id }}" class="transition-colors duration-150 hover:bg-myres-subtle/70">
                                <td class="px-5 py-3.5 font-mono text-[11px] text-myres-muted tabular-nums">
                                    {{ ($payment->paid_at ?? $payment->created_at)?->timezone('Asia/Manila')->format('M j, Y h:i A') }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-myres-ink">
                                    {{ $payment->business?->name }}
                                </td>
                                <td class="px-4 py-3.5 font-mono">
                                    <span class="font-bold text-myres-charcoal">{{ $payment->payment_channel }}</span>
                                    @if ($payment->proof_path)
                                        <a
                                            href="{{ route('admin.subscription-payments.proof', ['payment' => $payment->id]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="no-print ml-2 font-sans text-[11px] font-bold text-myres-accent hover:underline"
                                        >
                                            Proof ↗
                                        </a>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-myres.status-pill :variant="$payment->status->badgeVariant()">
                                        {{ $payment->status->label() }}
                                    </x-myres.status-pill>
                                    @if ($payment->rejection_reason)
                                        <div class="mt-1 text-[11px] text-slot-danger-fg">{{ $payment->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-myres-muted">
                                    {{ $payment->reviewedBy?->name ?? 'Awaiting review' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums">
                                    <span class="font-bold text-myres-ink">{{ $payment->formattedAmount() }}</span>
                                    <span class="ml-1 text-myres-muted">(+{{ $payment->days_extended }}d)</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-myres-muted">
                                    No subscription payments recorded for this period yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($ledgerPayments->hasPages())
                <div class="no-print border-t border-myres-border bg-myres-subtle/50 px-5 py-3">
                    {{ $ledgerPayments->links() }}
                </div>
            @endif
        </div>

        {{-- Reject Subscription Payment Modal --}}
        @if ($showRejectModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeRejectModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="reject-sub-modal-title">
                    <h3 id="reject-sub-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Reject Payment Submission</h3>
                    <p class="mt-1 text-xs text-myres-muted">{{ $rejectPaymentLabel }}</p>

                    <form wire:submit="confirmRejectPayment" class="mt-4 space-y-3.5">
                        <div>
                            <label for="reject-sub-reason" class="block text-xs font-semibold text-myres-charcoal">Reason for Rejection</label>
                            <input id="reject-sub-reason" type="text" wire:model="rejectionReason" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                            @error('rejectionReason') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-3">
                            <x-myres.button type="button" variant="ghost" wire:click="closeRejectModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="danger" class="flex-1">Confirm Reject</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
