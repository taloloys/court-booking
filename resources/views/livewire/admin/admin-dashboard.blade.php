<div>
    <section class="mx-auto max-w-7xl px-4 py-7 pb-24 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Global Operations &amp; SaaS Monitor</h1>
                <p class="mt-1 text-sm text-rally-muted">Live multi-industry oversight across partner businesses, QR payment holds, waitlist queues, and audit logs.</p>
            </div>
            <x-rally.button :href="route('admin.businesses')" variant="primary" :arrow="true" class="shrink-0">
                Manage Businesses &amp; Cutoffs
            </x-rally.button>
        </div>

        {{-- SaaS & Operational KPI Row --}}
        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Businesses · Bookable Units</div>
                <div class="mt-2 font-mono text-3xl font-bold text-rally-ink tabular-nums">{{ $totalBusinesses }} · {{ $totalUnits }}</div>
                <div class="mt-1 text-xs text-rally-muted">{{ $paidCount }} paid · {{ $trialCount }} trial · {{ $suspendedCount }} suspended</div>
            </div>
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Active Slot Locks</div>
                <div class="mt-2 font-mono text-3xl font-bold text-rally-accent tabular-nums">{{ $activeLocksCount }}</div>
                <div class="mt-1 text-xs text-rally-muted">Pending holds, confirmed &amp; checked-in</div>
            </div>
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Pending QR Verification</div>
                <div class="mt-2 font-mono text-3xl font-bold text-slot-waitlist-fg tabular-nums">{{ $pendingVerificationCount }}</div>
                <div class="mt-1 text-xs text-rally-muted">Direct GCash/Maya holds</div>
            </div>
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Waitlist Entries</div>
                <div class="mt-2 font-mono text-3xl font-bold text-slot-checked-fg tabular-nums">{{ $waitlistedCount }}</div>
                <div class="mt-1 text-xs text-rally-muted">Per-slot manual promotion</div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Master Bookings Table --}}
            <div class="overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] lg:col-span-8">
                <div class="flex flex-col gap-3 border-b border-rally-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-base font-bold text-rally-ink">Master Reservations &amp; Queues</h2>
                    <div class="flex flex-wrap gap-2">
                        <select wire:model.live="businessFilter" aria-label="Filter by business" class="min-h-11 rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none">
                            <option value="all">All Businesses</option>
                            @foreach ($businesses as $biz)
                                <option value="{{ $biz->id }}">{{ $biz->name }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="categoryFilter" aria-label="Filter by category" class="min-h-11 rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none">
                            <option value="all">All Categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="statusFilter" aria-label="Filter by status" class="min-h-11 rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none">
                            <option value="all">All Statuses</option>
                            <option value="pending_verification">Pending QR</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="waitlisted">Waitlisted</option>
                            <option value="checked_in">Checked In</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-rally-border bg-rally-subtle text-xs font-semibold text-rally-muted">
                            <tr>
                                <th class="px-5 py-3">Code</th>
                                <th class="px-4 py-3">Business · Unit</th>
                                <th class="px-4 py-3">Customer</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Amount / Method</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rally-border">
                            @forelse ($bookings as $b)
                                <tr wire:key="admin-booking-{{ $b->id }}" class="transition hover:bg-rally-subtle/70">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-rally-ink">{{ $b->booking_code }}</td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <div class="font-semibold text-rally-charcoal">{{ $b->business?->name }}</div>
                                        <div class="text-rally-muted">{{ $b->slots->first()?->bookableUnit?->name ?? '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-medium text-rally-charcoal">{{ $b->customer_name }}</td>
                                    <td class="px-4 py-3.5">
                                        <x-rally.status-pill :variant="$b->status->badgeVariant()">{{ $b->status->label() }}</x-rally.status-pill>
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-xs text-rally-muted">
                                        {{ $b->formattedTotalAmount() }} · {{ $b->payment_method->shortLabel() }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-xs text-rally-muted">
                                        No bookings match the selected filters yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Immutable Audit Feed --}}
            <aside class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)] lg:col-span-4">
                <div class="pb-3">
                    <h2 class="text-base font-bold text-rally-ink">Recent Audit Logs</h2>
                    <p class="mt-0.5 text-xs text-rally-muted">Immutable trail of bookings, payments &amp; cutoffs</p>
                </div>

                <x-rally.section-divider class="mb-4" />

                <ul class="space-y-4 text-xs">
                    @forelse ($auditLogs as $log)
                        <li wire:key="audit-log-{{ $log->id }}" class="border-b border-rally-border/70 pb-3.5 last:border-0 last:pb-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-rally-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-rally-ink ring-1 ring-rally-border">
                                    {{ $log->action }}
                                </span>
                                <span class="font-mono text-[11px] text-rally-muted">{{ $log->created_at?->timezone('Asia/Manila')->format('h:i A') }}</span>
                            </div>
                            <p class="mt-1.5 font-medium text-rally-charcoal">{{ $log->subject }}</p>
                            <p class="mt-0.5 text-[11px] text-rally-muted">{{ $log->business?->name ?? 'Platform' }} · {{ $log->user?->name ?? 'System / Guest' }}</p>
                        </li>
                    @empty
                        <li class="py-4 text-center text-rally-muted">No audit events recorded yet.</li>
                    @endforelse
                </ul>
            </aside>
        </div>

        {{-- Floating Status Pill Dock --}}
        <div class="fixed bottom-20 left-1/2 z-30 hidden -translate-x-1/2 sm:block lg:bottom-6">
            <div class="rally-pill-dock inline-flex items-center gap-1 rounded-full p-1.5" role="group" aria-label="Quick booking status filter">
                @foreach ([
                    'all' => 'All',
                    'pending_verification' => 'Pending QR',
                    'confirmed' => 'Confirmed',
                    'waitlisted' => 'Waitlisted',
                    'checked_in' => 'Checked In',
                ] as $key => $label)
                    <button
                        type="button"
                        wire:click="setStatusFilter('{{ $key }}')"
                        class="min-h-10 cursor-pointer rounded-full px-3.5 text-xs transition duration-200 {{ $statusFilter === $key ? 'bg-rally-accent font-bold text-white' : 'font-semibold text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>
</div>
