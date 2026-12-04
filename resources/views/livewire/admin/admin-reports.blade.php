<div x-on:keydown.escape.window="$wire.closeRejectModal()">
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-16 sm:px-6 lg:px-8">
        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Reports &amp; SaaS Billing</h1>
                <p class="mt-1 text-sm text-rally-muted">
                    Financial revenue ledger, subscription proof approvals, per-venue CRM activity, and downloadable summaries for <strong class="font-semibold text-rally-ink">{{ $report['range']['label'] }}</strong>.
                </p>
            </div>
            <div class="no-print flex flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    wire:click="exportCsv"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-rally-border bg-rally-surface px-4 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent hover:text-rally-accent"
                >
                    <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 3v10m0 0-3.5-3.5M10 13l3.5-3.5M4 16h12"/>
                    </svg>
                    <span>Export CSV</span>
                </button>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl bg-rally-ink px-4 text-xs font-bold text-rally-on-dark transition duration-200 hover:bg-rally-ink-deep"
                >
                    <svg class="h-4 w-4 text-rally-accent-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 7V3h10v4M5 14H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1M6 12h8v5H6v-5Z"/>
                    </svg>
                    <span>Print Report</span>
                </button>
            </div>
        </div>

        {{-- Period & Business Filter Bar --}}
        <div class="no-print mt-5 flex flex-col gap-3 rounded-2xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)] xl:flex-row xl:items-center xl:justify-between">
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
                        class="min-h-10 cursor-pointer rounded-full px-3.5 text-xs transition duration-150 {{ $period === $key ? 'bg-rally-accent font-bold text-white shadow-xs' : 'border border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-accent/40 hover:text-rally-ink' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($period === 'custom')
                    <div class="flex items-center gap-1.5 text-xs">
                        <input type="date" wire:model.live="customFrom" aria-label="Start date" class="min-h-10 rounded-xl border border-rally-border bg-rally-subtle px-2.5 font-mono text-xs text-rally-charcoal focus:border-rally-accent focus:outline-none">
                        <span class="text-rally-muted">to</span>
                        <input type="date" wire:model.live="customTo" aria-label="End date" class="min-h-10 rounded-xl border border-rally-border bg-rally-subtle px-2.5 font-mono text-xs text-rally-charcoal focus:border-rally-accent focus:outline-none">
                    </div>
                @endif

                <select wire:model.live="businessFilter" aria-label="Filter report by business" class="min-h-10 min-w-44 rounded-xl border border-rally-border bg-rally-subtle px-3 pr-8 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none">
                    <option value="all">All Partner Businesses</option>
                    @foreach ($businesses as $biz)
                        <option value="{{ $biz->id }}">{{ $biz->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Pending Subscription Payment Proof Approvals Queue (REQ-03) --}}
        @if ($pendingQueue->isNotEmpty())
            <div class="mt-6 overflow-hidden rounded-2xl border border-slot-waitlist-border/55 bg-rally-surface shadow-[var(--shadow-rally-card)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slot-waitlist-border/35 bg-slot-waitlist-bg/65 px-5 py-3.5">
                    <div>
                        <h2 class="text-sm font-bold text-slot-waitlist-fg">
                            Pending SaaS Payment Approvals ({{ $pendingQueue->count() }})
                        </h2>
                        <p class="mt-0.5 text-xs text-rally-charcoal">
                            Verify GCash, GoTyme, or MariBank transfers to 09224689057 before extending partner access.
                        </p>
                    </div>
                    <span class="font-mono text-xs font-bold text-slot-waitlist-fg tabular-nums">
                        ₱{{ number_format((float) $pendingQueue->sum('amount'), 0) }} awaiting review
                    </span>
                </div>

                <ul class="divide-y divide-rally-border">
                    @foreach ($pendingQueue as $pending)
                        @php $owner = $pending->business?->owners->first(); @endphp
                        <li wire:key="pending-sub-{{ $pending->id }}" class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-rally-ink">{{ $pending->business?->name }}</span>
                                    <span class="rounded-full bg-rally-accent-soft px-2.5 py-0.5 font-mono text-[11px] font-bold text-rally-accent tabular-nums">
                                        {{ $pending->formattedAmount() }} · +{{ $pending->days_extended }}d
                                    </span>
                                    <span class="rounded-md bg-rally-subtle px-2 py-0.5 font-mono text-[11px] font-semibold text-rally-charcoal ring-1 ring-rally-border">
                                        {{ $pending->payment_channel }}
                                    </span>
                                    @if ($pending->reference_number)
                                        <span class="font-mono text-xs font-bold text-rally-ink">Ref: {{ $pending->reference_number }}</span>
                                    @endif
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-rally-muted">
                                    <span>Phone: <strong class="font-mono text-rally-charcoal tabular-nums">{{ $pending->business?->contact_phone }}</strong></span>
                                    @if ($owner)
                                        <span>Owner: {{ $owner->email }}</span>
                                    @endif
                                    <span class="font-mono tabular-nums">Submitted {{ $pending->created_at?->timezone('Asia/Manila')->format('M j, Y h:i A') }}</span>
                                </div>
                            </div>

                            <div class="no-print flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="approvePayment({{ $pending->id }})"
                                    class="min-h-11 cursor-pointer rounded-xl bg-rally-accent px-4 text-xs font-bold text-white transition duration-200 hover:bg-rally-accent-hover"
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

        {{-- Executive Financial & Operations KPI Strip --}}
        <dl class="mt-6 grid grid-cols-2 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] lg:grid-cols-4">
            <div class="p-5">
                <dt class="text-xs font-medium text-rally-muted">SaaS Revenue Collected</dt>
                <dd class="mt-1.5 font-mono text-2xl font-bold text-rally-accent tabular-nums sm:text-3xl">
                    ₱{{ number_format((float) $report['saas']['collected_revenue'], 0) }}
                </dd>
                <dd class="mt-1 text-xs text-rally-muted tabular-nums">
                    {{ $report['saas']['approved_count'] }} approved {{ $report['saas']['approved_count'] === 1 ? 'renewal' : 'renewals' }} · MRR ₱{{ number_format((float) $report['saas']['active_mrr'], 0) }}
                </dd>
            </div>

            <div class="border-l border-rally-border p-5">
                <dt class="text-xs font-medium text-rally-muted">Customer Booking Volume</dt>
                <dd class="mt-1.5 font-mono text-2xl font-bold text-rally-ink tabular-nums sm:text-3xl">
                    ₱{{ number_format((float) $report['bookings']['customer_volume'], 0) }}
                </dd>
                <dd class="mt-1 text-xs text-rally-muted">100% direct to partner venues (0% cut)</dd>
            </div>

            <div class="border-t border-rally-border p-5 lg:border-t-0 lg:border-l">
                <dt class="text-xs font-medium text-rally-muted">Successful &amp; Walk-In Bookings</dt>
                <dd class="mt-1.5 font-mono text-2xl font-bold text-slot-available-fg tabular-nums sm:text-3xl">
                    {{ $report['bookings']['confirmed'] + $report['bookings']['checked_in'] }}
                </dd>
                <dd class="mt-1 text-xs text-rally-muted tabular-nums">
                    {{ $report['bookings']['checked_in'] }} checked in · {{ $report['bookings']['walk_in'] }} walk-ins · {{ $report['bookings']['waitlisted'] }} waitlisted
                </dd>
            </div>

            <div class="border-t border-l border-rally-border p-5 lg:border-t-0">
                <dt class="text-xs font-medium text-rally-muted">Cancelled / No-Show / Expired</dt>
                <dd class="mt-1.5 font-mono text-2xl font-bold text-rally-ink tabular-nums sm:text-3xl">
                    {{ $report['bookings']['cancelled'] + $report['bookings']['no_show'] + $report['bookings']['expired'] }}
                </dd>
                <dd class="mt-1 text-xs text-rally-muted tabular-nums">
                    {{ $report['bookings']['cancelled'] }} cancelled · {{ $report['bookings']['no_show'] }} no-show · {{ $report['bookings']['expired'] }} expired
                </dd>
            </div>
        </dl>

        {{-- Analytical Split: Payment Channels + 7-Day Booking Pulse --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)] lg:col-span-6">
                <div class="flex items-baseline justify-between gap-2">
                    <h2 class="text-base font-bold text-rally-ink">SaaS Collections by Channel</h2>
                    <span class="font-mono text-xs text-rally-muted tabular-nums">09224689057 · Flat ₱700/mo</span>
                </div>

                <div class="mt-5 space-y-3.5">
                    @foreach ($report['saas']['channels'] as $ch)
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-rally-charcoal">
                                    {{ $ch['channel'] }}
                                    <span class="ml-1 font-normal text-rally-muted tabular-nums">({{ $ch['count'] }} {{ $ch['count'] === 1 ? 'payment' : 'payments' }})</span>
                                </span>
                                <span class="font-mono font-bold text-rally-ink tabular-nums">
                                    ₱{{ number_format((float) $ch['amount'], 0) }}
                                    <span class="ml-1 font-normal text-rally-muted">{{ $ch['share'] }}%</span>
                                </span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-rally-subtle ring-1 ring-rally-border/70">
                                <div
                                    class="h-full rounded-full bg-rally-accent transition-all duration-300"
                                    style="width: {{ $ch['share'] }}%"
                                ></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)] lg:col-span-6">
                <div class="flex items-baseline justify-between gap-2">
                    <h2 class="text-base font-bold text-rally-ink">7-Day Booking Pulse</h2>
                    <span class="font-mono text-xs text-rally-muted">Asia/Manila daily reservations</span>
                </div>

                <div class="mt-5 grid h-40 grid-cols-7 items-end gap-2.5 pt-4" role="img" aria-label="Daily booking volume over the past 7 days">
                    @foreach ($report['pulse'] as $day)
                        <div class="flex h-full flex-col items-center justify-end gap-1.5">
                            <span class="font-mono text-[11px] font-bold text-rally-ink tabular-nums">{{ $day['bookings'] }}</span>
                            <div class="flex w-full flex-1 items-end justify-center">
                                <div
                                    class="w-full max-w-10 rounded-t-lg transition-all duration-300 {{ $day['bookings'] > 0 ? 'bg-rally-accent' : 'bg-rally-border/70' }}"
                                    style="height: {{ $day['height_pct'] }}%"
                                ></div>
                            </div>
                            <div class="text-center leading-tight">
                                <div class="text-[11px] font-semibold text-rally-charcoal">{{ $day['label'] }}</div>
                                <div class="font-mono text-[10px] text-rally-muted tabular-nums">{{ $day['short_date'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Per-Business Client CRM & Activity Report Table (REQ-03 & REQ-11) --}}
        <div class="mt-6 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rally-border px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-rally-ink">Client Directory &amp; Venue Performance Report</h2>
                    <p class="mt-0.5 text-xs text-rally-muted">Day-1 onboarding date, direct owner contact details, SaaS payment history, and reservation breakdown.</p>
                </div>
                <span class="font-mono text-xs text-rally-muted tabular-nums">{{ count($report['business_rows']) }} venues</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-rally-border bg-rally-subtle font-semibold text-rally-muted">
                        <tr>
                            <th class="px-5 py-3">Partner Venue &amp; Day 1</th>
                            <th class="px-4 py-3">Owner CRM Contact</th>
                            <th class="px-4 py-3">Subscription</th>
                            <th class="px-4 py-3 text-right">SaaS Paid (Period / Life)</th>
                            <th class="px-4 py-3 text-right">Bookings (OK / Walk / Lost)</th>
                            <th class="px-5 py-3 text-right">Customer Volume</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rally-border">
                        @forelse ($report['business_rows'] as $row)
                            <tr wire:key="report-biz-{{ $row['id'] }}" class="transition-colors duration-150 hover:bg-rally-subtle/70">
                                <td class="px-5 py-3.5 align-top">
                                    <div class="font-bold text-rally-ink">{{ $row['name'] }}</div>
                                    <div class="mt-0.5 text-[11px] text-rally-muted">
                                        {{ $row['category'] }} · Day 1: <span class="font-mono tabular-nums">{{ $row['onboarded_at'] }}</span>
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-rally-muted">{{ $row['address'] }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-rally-charcoal">{{ $row['owner_name'] }}</div>
                                    <div class="mt-0.5 font-mono text-[11px] text-rally-ink tabular-nums">{{ $row['contact_phone'] }}</div>
                                    <div class="mt-0.5 text-[11px] text-rally-muted">{{ $row['owner_email'] }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <x-rally.status-pill :variant="$row['subscription_variant']">
                                        {{ $row['subscription_badge'] }}
                                    </x-rally.status-pill>
                                </td>
                                <td class="px-4 py-3.5 text-right align-top font-mono tabular-nums">
                                    <div class="font-bold text-rally-accent">₱{{ number_format((float) $row['period_saas_paid'], 0) }}</div>
                                    <div class="mt-0.5 text-[11px] text-rally-muted">Life: ₱{{ number_format((float) $row['lifetime_saas_paid'], 0) }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-right align-top font-mono tabular-nums">
                                    <div class="font-bold text-rally-ink">{{ $row['total_bookings'] }} total</div>
                                    <div class="mt-0.5 text-[11px] text-rally-muted">
                                        {{ $row['successful_bookings'] }} ok · {{ $row['walk_in_bookings'] }} walk · {{ $row['cancelled_or_lost'] }} lost
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right align-top font-mono font-bold text-rally-ink tabular-nums">
                                    ₱{{ number_format((float) $row['customer_volume'], 0) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-rally-muted">No partner businesses found for this filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Itemized Subscription Payment Ledger --}}
        <div class="mt-6 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rally-border px-5 py-4">
                <div>
                    <h2 class="text-base font-bold text-rally-ink">SaaS Subscription Payment Ledger</h2>
                    <p class="mt-0.5 text-xs text-rally-muted">Every approved renewal, pending proof submission, and rejected transfer in this period.</p>
                </div>
                <select wire:model.live="ledgerStatusFilter" aria-label="Filter payment ledger by status" class="no-print min-h-10 rounded-xl border border-rally-border bg-rally-subtle px-3 pr-8 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none">
                    <option value="all">All Payment Statuses</option>
                    <option value="approved">Approved</option>
                    <option value="pending">Pending Review</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-rally-border bg-rally-subtle font-semibold text-rally-muted">
                        <tr>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-4 py-3">Partner Business</th>
                            <th class="px-4 py-3">Channel &amp; Ref #</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Reviewed By</th>
                            <th class="px-5 py-3 text-right">Amount / Days</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rally-border">
                        @forelse ($ledgerPayments as $payment)
                            <tr wire:key="ledger-pay-{{ $payment->id }}" class="transition-colors duration-150 hover:bg-rally-subtle/70">
                                <td class="px-5 py-3.5 font-mono text-[11px] text-rally-muted tabular-nums">
                                    {{ ($payment->paid_at ?? $payment->created_at)?->timezone('Asia/Manila')->format('M j, Y h:i A') }}
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-rally-ink">
                                    {{ $payment->business?->name }}
                                </td>
                                <td class="px-4 py-3.5 font-mono">
                                    <span class="font-bold text-rally-charcoal">{{ $payment->payment_channel }}</span>
                                    @if ($payment->reference_number)
                                        <span class="ml-1.5 text-rally-muted">· {{ $payment->reference_number }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-rally.status-pill :variant="$payment->status->badgeVariant()">
                                        {{ $payment->status->label() }}
                                    </x-rally.status-pill>
                                    @if ($payment->rejection_reason)
                                        <div class="mt-1 text-[11px] text-slot-danger-fg">{{ $payment->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-rally-muted">
                                    {{ $payment->reviewedBy?->name ?? 'Awaiting review' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums">
                                    <span class="font-bold text-rally-ink">{{ $payment->formattedAmount() }}</span>
                                    <span class="ml-1 text-rally-muted">(+{{ $payment->days_extended }}d)</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-rally-muted">
                                    No subscription payments recorded for this period yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($ledgerPayments->hasPages())
                <div class="no-print border-t border-rally-border bg-rally-subtle/50 px-5 py-3">
                    {{ $ledgerPayments->links() }}
                </div>
            @endif
        </div>

        {{-- Reject Subscription Payment Modal --}}
        @if ($showRejectModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeRejectModal">
                <div class="rally-sheet-enter w-full max-w-md rounded-t-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-float)] sm:rounded-3xl" role="dialog" aria-modal="true" aria-labelledby="reject-sub-modal-title">
                    <h3 id="reject-sub-modal-title" class="text-xl font-bold tracking-tight text-rally-ink">Reject Payment Submission</h3>
                    <p class="mt-1 text-xs text-rally-muted">{{ $rejectPaymentLabel }}</p>

                    <form wire:submit="confirmRejectPayment" class="mt-4 space-y-3.5">
                        <div>
                            <label for="reject-sub-reason" class="block text-xs font-semibold text-rally-charcoal">Reason for Rejection</label>
                            <input id="reject-sub-reason" type="text" wire:model="rejectionReason" required class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm">
                            @error('rejectionReason') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-3">
                            <x-rally.button type="button" variant="ghost" wire:click="closeRejectModal" class="flex-1">Cancel</x-rally.button>
                            <x-rally.button type="submit" variant="danger" class="flex-1">Confirm Reject</x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
