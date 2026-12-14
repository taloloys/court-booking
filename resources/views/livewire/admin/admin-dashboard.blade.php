<div wire:poll.15s>
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-16 sm:px-6 lg:px-8">
        {{-- Header Bar --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Global Operations &amp; SaaS Monitor</h1>
                <p class="mt-1 text-sm text-rally-muted">Live oversight across partner venues, ₱700/mo subscriptions, QR holds, waitlist queues, and immutable audit logs.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    wire:click="runExpirationCheck"
                    wire:loading.attr="disabled"
                    wire:target="runExpirationCheck"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-rally-border bg-rally-surface px-4 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent hover:text-rally-accent disabled:opacity-50"
                >
                    <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="10" cy="10" r="7"/><path d="M10 6v4l2.5 1.5"/>
                    </svg>
                    <span wire:loading.remove wire:target="runExpirationCheck">Check Expired Now</span>
                    <span wire:loading wire:target="runExpirationCheck">Checking…</span>
                </button>
                <x-rally.button :href="route('admin.businesses')" variant="primary" :arrow="true" class="shrink-0">
                    Manage Businesses
                </x-rally.button>
            </div>
        </div>

        {{-- Unified SaaS & Operational Metric Bar --}}
        <dl data-reveal class="rally-kpi-card mt-6 grid grid-cols-2 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] lg:grid-cols-4">
            <div class="min-w-0 p-4 sm:p-5">
                <dt class="text-xs font-medium text-rally-muted">Estimated Monthly MRR</dt>
                <dd class="mt-1.5 break-words font-mono text-xl font-bold text-rally-ink tabular-nums sm:text-3xl">₱{{ number_format($estimatedMrr) }}</dd>
                <dd class="mt-1 text-xs text-rally-muted tabular-nums">{{ $paidCount }} paid · {{ $trialCount }} trial @if ($pastDueCount > 0) · <span class="font-semibold text-slot-danger-fg">{{ $pastDueCount }} past due</span>@endif · {{ $suspendedCount }} suspended</dd>
            </div>

            <div class="min-w-0 border-l border-rally-border p-4 sm:p-5">
                <dt class="text-xs font-medium text-rally-muted">Expiring Within 7 Days</dt>
                <dd class="mt-1.5 font-mono text-xl font-bold tabular-nums sm:text-3xl {{ $expiringSoonBusinesses->isNotEmpty() ? 'text-slot-waitlist-fg' : 'text-rally-ink' }}">
                    {{ $expiringSoonBusinesses->count() }}
                </dd>
                <dd class="mt-1 text-xs">
                    @if ($expiringSoonBusinesses->isNotEmpty())
                        <a href="{{ route('admin.businesses', ['subscriptionFilter' => 'expiring']) }}" class="font-semibold text-rally-accent hover:underline">
                            Review renewals →
                        </a>
                    @else
                        <span class="text-rally-muted">No imminent cutoffs</span>
                    @endif
                </dd>
            </div>

            <div class="min-w-0 border-t border-rally-border p-4 sm:p-5 lg:border-t-0 lg:border-l">
                <dt class="text-xs font-medium text-rally-muted">Active Slot Locks</dt>
                <dd class="mt-1.5 font-mono text-xl font-bold text-rally-accent tabular-nums sm:text-3xl">{{ $activeLocksCount }}</dd>
                <dd class="mt-1 text-xs text-rally-muted tabular-nums">{{ $pendingVerificationCount }} pending QR verification</dd>
            </div>

            <div class="min-w-0 border-t border-l border-rally-border p-4 sm:p-5 lg:border-t-0">
                <dt class="text-xs font-medium text-rally-muted">Network &amp; Queues</dt>
                <dd class="mt-1.5 font-mono text-xl font-bold text-rally-ink tabular-nums sm:text-3xl">{{ $totalBusinesses }} · {{ $totalUnits }}</dd>
                <dd class="mt-1 text-xs text-rally-muted tabular-nums">Venues · active units ({{ $waitlistedCount }} waitlisted)</dd>
            </div>
        </dl>

        {{-- Pending Partner Applications Alert Strip --}}
        @if ($pendingPartnerApplicationsCount > 0)
            <div class="mt-5 rounded-2xl border border-rally-accent/30 bg-rally-accent-soft/80 p-4 sm:px-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-rally-accent">
                            {{ $pendingPartnerApplicationsCount }} {{ $pendingPartnerApplicationsCount === 1 ? 'new business partner application awaits' : 'new business partner applications await' }} review
                        </h2>
                        <p class="mt-0.5 text-xs text-rally-charcoal">
                            Approve to activate their storefront and 30-day free trial in one step, or decline with a note.
                        </p>
                    </div>
                    <x-rally.button :href="route('admin.businesses').'#pending-applications'" variant="primary" :arrow="true" class="shrink-0">
                        Review Applications
                    </x-rally.button>
                </div>
            </div>
        @endif

        {{-- Past-Due Grace Period Alert Strip --}}
        @if ($pastDueBusinesses->isNotEmpty())
            <div class="mt-5 rounded-2xl border border-slot-danger-fg/35 bg-slot-danger-bg/80 p-4 sm:px-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slot-danger-fg">
                            {{ $pastDueBusinesses->count() }} {{ $pastDueBusinesses->count() === 1 ? 'partner business is' : 'partner businesses are' }} past due (5-day grace period)
                        </h2>
                        <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-rally-charcoal">
                            @foreach ($pastDueBusinesses as $pastDue)
                                <span class="inline-flex items-center gap-1.5">
                                    <strong class="font-semibold text-rally-ink">{{ $pastDue->name }}</strong>
                                    <span class="font-mono text-slot-danger-fg tabular-nums">
                                        ({{ $pastDue->subscriptionBadgeText() }} · {{ $pastDue->contact_phone }})
                                    </span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <x-rally.button :href="route('admin.businesses', ['subscriptionFilter' => 'past_due'])" variant="danger" :arrow="true" class="shrink-0">
                        Review Past Due
                    </x-rally.button>
                </div>
            </div>
        @endif

        {{-- Expiring Soon Renewal Alert Strip --}}
        @if ($expiringSoonBusinesses->isNotEmpty())
            <div class="mt-5 rounded-2xl border border-slot-waitlist-border/45 bg-slot-waitlist-bg/65 p-4 sm:px-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slot-waitlist-fg">
                            {{ $expiringSoonBusinesses->count() }} {{ $expiringSoonBusinesses->count() === 1 ? 'partner business expires' : 'partner businesses expire' }} within 7 days
                        </h2>
                        <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-rally-charcoal">
                            @foreach ($expiringSoonBusinesses as $expiring)
                                <span class="inline-flex items-center gap-1.5">
                                    <strong class="font-semibold text-rally-ink">{{ $expiring->name }}</strong>
                                    <span class="font-mono text-rally-muted tabular-nums">
                                        ({{ $expiring->subscriptionBadgeText() }} · {{ $expiring->contact_phone }})
                                    </span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <x-rally.button :href="route('admin.businesses', ['subscriptionFilter' => 'expiring'])" variant="secondary" :arrow="true" class="shrink-0">
                        Open Renewals
                    </x-rally.button>
                </div>
            </div>
        @endif

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
            {{-- Master Bookings Table --}}
            <div class="overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] xl:col-span-8">
                <div class="border-b border-rally-border px-5 py-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-baseline gap-2.5">
                            <h2 class="text-base font-bold text-rally-ink">Master Reservations &amp; Queues</h2>
                            <span class="font-mono text-xs text-rally-muted tabular-nums">
                                {{ $bookings->total() }} {{ $bookings->total() === 1 ? 'record' : 'records' }}
                            </span>
                        </div>
                        @if ($hasActiveBookingFilters)
                            <button
                                type="button"
                                wire:click="resetBookingFilters"
                                class="inline-flex min-h-9 cursor-pointer items-center text-xs font-bold text-rally-accent hover:underline"
                            >
                                Reset Filters
                            </button>
                        @endif
                    </div>

                    {{-- Inline Status Filter Tabs (Replaces Floating Dock & Duplicate Dropdown) --}}
                    <div class="mt-3 flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter bookings by status">
                        @foreach ([
                            'all' => 'All',
                            'pending_verification' => 'Pending Payment',
                            'confirmed' => 'Confirmed',
                            'waitlisted' => 'Waitlisted',
                            'checked_in' => 'Checked In',
                            'no_show' => 'No-Show',
                            'cancelled' => 'Cancelled',
                            'expired' => 'Expired',
                        ] as $key => $label)
                            <button
                                type="button"
                                wire:click="setStatusFilter('{{ $key }}')"
                                class="min-h-9 cursor-pointer rounded-full px-3.5 text-xs transition duration-150 {{ $statusFilter === $key ? 'bg-rally-accent font-bold text-white shadow-xs' : 'border border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-accent/40 hover:text-rally-ink' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Search, Business & Category Toolbar --}}
                    <div class="mt-3 flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-rally-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="9" cy="9" r="6"/><path d="M17 17l-3.5-3.5"/>
                            </svg>
                            <input
                                type="search"
                                wire:model.live.debounce.250ms="search"
                                placeholder="Search booking code, customer, phone, or business…"
                                aria-label="Search bookings"
                                class="min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle pl-9 pr-3 text-xs text-rally-charcoal placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                        </div>

                        <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:flex-wrap sm:items-center">
                            <select wire:model.live="businessFilter" aria-label="Filter by business" class="min-h-11 w-full min-w-0 rounded-xl border border-rally-border bg-rally-subtle px-3 pr-8 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none sm:w-auto sm:min-w-40">
                                <option value="all">All Businesses</option>
                                @foreach ($businesses as $biz)
                                    <option value="{{ $biz->id }}">{{ $biz->name }}</option>
                                @endforeach
                            </select>

                            <select wire:model.live="categoryFilter" aria-label="Filter by category" class="min-h-11 w-full min-w-0 rounded-xl border border-rally-border bg-rally-subtle px-3 pr-8 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none sm:w-auto sm:min-w-36">
                                <option value="all">All Categories</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->slug }}">{{ $cat->name }}{{ ! $cat->is_active ? ' (Archived)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div
                    wire:loading.class="opacity-60"
                    wire:target="search,businessFilter,categoryFilter,statusFilter,setStatusFilter,resetBookingFilters"
                    class="overflow-x-auto transition-opacity duration-200"
                >
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-rally-border bg-rally-subtle text-xs font-semibold text-rally-muted">
                            <tr>
                                <th class="px-5 py-3">Booking Pass</th>
                                <th class="px-4 py-3">Business · Slot</th>
                                <th class="px-4 py-3">Customer</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Amount / Channel</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rally-border">
                            @forelse ($bookings as $b)
                                @php $firstSlot = $b->slots->first(); @endphp
                                <tr wire:key="admin-booking-{{ $b->id }}" class="transition-colors duration-150 hover:bg-rally-subtle/75">
                                    <td class="px-5 py-3.5 align-top">
                                        @if ($b->booking_type === \App\Enums\BookingType::Standard)
                                            <a
                                                href="{{ route('bookings.pass', ['booking' => $b->booking_code]) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="font-mono text-xs font-bold text-rally-accent hover:underline"
                                            >
                                                {{ $b->booking_code }} ↗
                                            </a>
                                        @else
                                            <span class="font-mono text-xs font-bold text-rally-ink">{{ $b->booking_code }}</span>
                                        @endif
                                        <div class="mt-0.5 text-[11px] text-rally-muted">{{ $b->booking_type->label() }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-xs">
                                        <div class="font-semibold text-rally-charcoal">{{ $b->business?->name }}</div>
                                        <div class="mt-0.5 text-rally-muted">
                                            {{ $firstSlot?->bookableUnit?->name ?? '—' }}
                                            @if ($firstSlot)
                                                · <span class="font-mono tabular-nums">{{ $firstSlot->date?->format('M j') }} {{ substr((string) $firstSlot->start_time, 0, 5) }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top text-xs">
                                        <div class="font-medium text-rally-charcoal">{{ $b->customer_name }}</div>
                                        <div class="mt-0.5 font-mono text-[11px] text-rally-muted tabular-nums">{{ $b->phone }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <x-rally.status-pill :variant="$b->status->badgeVariant()">{{ $b->status->label() }}</x-rally.status-pill>
                                    </td>
                                    <td class="px-5 py-3.5 text-right align-top font-mono text-xs tabular-nums">
                                        <div class="font-bold text-rally-ink">{{ $b->formattedTotalAmount() }} · {{ $b->payment_method->shortLabel() }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center text-xs text-rally-muted">
                                        No bookings match the selected filters yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($bookings->hasPages())
                    <div class="border-t border-rally-border bg-rally-subtle/50 px-5 py-3">
                        {{ $bookings->links() }}
                    </div>
                @endif
            </div>

            {{-- Searchable Immutable Audit Feed --}}
            <aside class="flex flex-col justify-between overflow-hidden rounded-2xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] xl:col-span-4">
                <div class="p-5">
                    <div>
                        <h2 class="text-base font-bold text-rally-ink">Audit Trail</h2>
                        <p class="mt-0.5 text-xs text-rally-muted">Immutable log of bookings, payments, edits &amp; cutoffs</p>
                    </div>

                    <div class="mt-3 space-y-2">
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="auditSearch"
                            placeholder="Filter action, subject, actor…"
                            aria-label="Search audit logs"
                            class="min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs text-rally-charcoal placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                        >
                        <select
                            wire:model.live="auditBusinessFilter"
                            aria-label="Filter audit logs by business"
                            class="min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 pr-8 text-xs font-semibold text-rally-charcoal focus:border-rally-accent focus:outline-none"
                        >
                            <option value="all">All Businesses &amp; Platform</option>
                            @foreach ($businesses as $biz)
                                <option value="{{ $biz->id }}">{{ $biz->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <x-rally.section-divider class="my-4" />

                    <ul class="space-y-3.5 text-xs">
                        @forelse ($auditLogs as $log)
                            <li wire:key="audit-log-{{ $log->id }}" class="border-b border-rally-border/70 pb-3 last:border-0 last:pb-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-md bg-rally-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-rally-ink ring-1 ring-rally-border">
                                        {{ $log->action }}
                                    </span>
                                    <span class="shrink-0 font-mono text-[11px] text-rally-muted tabular-nums">
                                        {{ $log->created_at?->timezone('Asia/Manila')->format('M j, h:i A') }}
                                    </span>
                                </div>
                                <p class="mt-1.5 font-medium text-rally-charcoal">{{ $log->subject }}</p>
                                <p class="mt-0.5 text-[11px] text-rally-muted">
                                    {{ $log->business?->name ?? 'Platform' }} · {{ $log->user?->name ?? 'System / Guest' }}
                                </p>
                            </li>
                        @empty
                            <li class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-rally-border bg-rally-subtle/60 px-4 py-8 text-center">
                                <svg class="h-6 w-6 text-rally-muted/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                                    <rect x="9" y="3" width="6" height="4" rx="1"/>
                                    <path d="M9 12h6M9 16h4"/>
                                </svg>
                                <p class="mt-2 font-semibold text-rally-charcoal">No audit events yet</p>
                                <p class="mt-0.5 text-[11px] text-rally-muted">Bookings, renewals, edits, and cutoffs appear here automatically.</p>
                            </li>
                        @endforelse
                    </ul>
                </div>

                @if ($auditLogs->hasPages())
                    <div class="border-t border-rally-border bg-rally-subtle/50 px-4 py-3">
                        {{ $auditLogs->links() }}
                    </div>
                @endif
            </aside>
        </div>
    </section>
</div>
