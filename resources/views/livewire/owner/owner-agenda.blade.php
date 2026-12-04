<div wire:poll.8s>
    <section class="mx-auto max-w-7xl px-4 py-6 pb-24 sm:px-6 lg:px-8">
        {{-- Operational Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Today's {{ $business->unit_label }} Agenda</h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rally-border bg-rally-surface px-3 py-1 font-mono text-[11px] font-semibold text-slot-available-fg">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-slot-available-border"></span>
                        Live 8s Sync
                    </span>
                </div>
                <p class="mt-1 text-sm text-rally-muted">
                    {{ $business->name }} · {{ $business->auto_confirm_bookings ? 'Auto-Confirm Mode' : 'Manual QR Verification Mode' }} · Tap open slots for 1-tap walk-in locks or promote waitlisted customers.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-rally.button :href="route('owner.check-in')" variant="secondary" :arrow="true" class="shrink-0">
                    Scan QR Check-In
                </x-rally.button>
            </div>
        </div>

        {{-- Live Resource Status Strip --}}
        <div class="mt-5 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($units as $unit)
                <div wire:key="strip-unit-{{ $unit['id'] }}" class="rounded-2xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full {{ $unit['open_count'] > 0 ? 'bg-slot-available-border' : 'bg-rally-accent' }}"></span>
                            <span class="text-sm font-bold text-rally-ink">{{ $unit['name'] }}</span>
                        </div>
                        <span class="font-mono text-[11px] font-semibold text-rally-muted tabular-nums">{{ $unit['formatted_rate'] }} · {{ $unit['open_count'] }} open</span>
                    </div>
                    <div class="mt-3 flex items-center justify-between text-[11px] text-rally-muted">
                        <span>{{ $unit['description'] ?: $business->category->label() }}</span>
                        <button type="button" wire:click="selectUnit({{ $unit['id'] }})" class="shrink-0 cursor-pointer font-semibold text-rally-accent hover:underline">
                            Inspect →
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Working Date Strip + Unit Tabs --}}
        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-rally-border bg-rally-surface p-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0" role="tablist" aria-label="Select agenda date">
                @foreach ($dateStrip as $d)
                    <button
                        type="button"
                        role="tab"
                        wire:key="owner-date-{{ $d['value'] }}"
                        wire:click="selectDate('{{ $d['value'] }}')"
                        aria-selected="{{ $date === $d['value'] ? 'true' : 'false' }}"
                        class="min-h-11 shrink-0 cursor-pointer rounded-xl border px-3.5 text-xs font-bold transition {{ $date === $d['value'] ? 'border-rally-accent bg-rally-accent text-white' : 'border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent' }}"
                    >
                        {{ $d['label'] }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap gap-1.5 rounded-xl border border-rally-border bg-rally-subtle p-1">
                @foreach ($units as $unit)
                    <button
                        type="button"
                        wire:key="owner-unit-tab-{{ $unit['id'] }}"
                        wire:click="selectUnit({{ $unit['id'] }})"
                        class="min-h-11 cursor-pointer rounded-lg px-3.5 text-xs transition {{ ($activeUnit['id'] ?? null) === $unit['id'] ? 'bg-rally-ink font-bold text-white' : 'font-semibold text-rally-muted hover:text-rally-ink' }}"
                    >
                        {{ $unit['name'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Main 2-Column Operator Workspace --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-5 lg:col-span-8">
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-2xl border border-rally-border bg-rally-surface px-4 py-3.5">
                        <div class="text-[11px] font-medium text-rally-muted">Booked / Checked In</div>
                        <div class="mt-0.5 font-mono text-2xl font-bold text-rally-ink tabular-nums">{{ $bookedCount }}</div>
                    </div>
                    <div class="rounded-2xl border border-rally-border bg-rally-surface px-4 py-3.5">
                        <div class="text-[11px] font-medium text-rally-muted">Waiting in Queue</div>
                        <div class="mt-0.5 font-mono text-2xl font-bold text-slot-waitlist-fg tabular-nums">{{ $queueCount }}</div>
                    </div>
                    <div class="rounded-2xl border border-rally-border bg-rally-surface px-4 py-3.5">
                        <div class="text-[11px] font-medium text-rally-muted">Walk-In Blocks</div>
                        <div class="mt-0.5 font-mono text-2xl font-bold text-slot-blocked-fg tabular-nums">{{ $walkInCount }}</div>
                    </div>
                </div>

                @if ($viewMode === 'grid')
                    @if ($activeUnit)
                        <div class="space-y-3.5">
                            @foreach ($activeUnit['slots'] as $slot)
                                @php $ab = $slot['active_booking']; @endphp
                                <div wire:key="agenda-slot-{{ $slot['key'] }}">
                                    @if ($slot['status'] === 'available' && $slot['waitlist_count'] > 0)
                                        @php $next = $slot['waitlist'][0]; @endphp
                                        <article class="rounded-3xl border-2 border-rally-accent bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-mono text-base font-bold text-rally-ink tabular-nums">{{ $slot['start_label'] }} – {{ $slot['end_label'] }}</span>
                                                <span class="rounded-full bg-slot-waitlist-bg px-3 py-1 text-xs font-bold text-slot-waitlist-fg">Open · {{ $slot['waitlist_count'] }} in Waitlist</span>
                                            </div>
                                            <p class="mt-2 text-sm text-rally-muted">
                                                Next in queue: <strong class="font-bold text-rally-charcoal">#1 {{ $next['customer_name'] }}</strong> · <span class="font-mono text-xs">{{ $next['phone'] }}</span>
                                            </p>
                                            <div class="mt-4 flex flex-col gap-2.5 sm:flex-row">
                                                <button type="button" wire:click="promoteWaitlist({{ $activeUnit['id'] }}, '{{ $slot['start_time'] }}')" class="min-h-12 flex-1 cursor-pointer rounded-xl bg-rally-accent px-4 text-sm font-bold text-white transition hover:bg-rally-accent-hover">
                                                    Promote Next in Queue (#1 · {{ $next['customer_name'] }})
                                                </button>
                                                <button type="button" wire:click="blockWalkIn({{ $activeUnit['id'] }}, '{{ $slot['start_time'] }}')" class="min-h-12 cursor-pointer rounded-xl border border-rally-border bg-rally-subtle px-4 text-xs font-semibold text-rally-charcoal hover:bg-rally-border/50">
                                                    1-Tap Walk-In
                                                </button>
                                            </div>
                                        </article>
                                    @elseif ($slot['status'] === 'available')
                                        <article class="flex flex-col justify-between gap-3 rounded-3xl border border-rally-border bg-rally-surface p-5 sm:flex-row sm:items-center">
                                            <div>
                                                <span class="font-mono text-base font-bold text-rally-ink tabular-nums">{{ $slot['start_label'] }} – {{ $slot['end_label'] }}</span>
                                                <div class="mt-1 flex items-center gap-2">
                                                    <span class="rounded-full bg-slot-available-bg px-2.5 py-0.5 text-xs font-semibold text-slot-available-fg">Available Open Slot</span>
                                                    <span class="font-mono text-xs text-rally-muted">{{ $slot['formatted_rate'] }}</span>
                                                </div>
                                            </div>
                                            <button type="button" wire:click="blockWalkIn({{ $activeUnit['id'] }}, '{{ $slot['start_time'] }}')" class="min-h-12 cursor-pointer rounded-xl bg-rally-ink px-5 text-sm font-bold text-rally-on-dark transition hover:bg-rally-ink-deep">
                                                1-Tap Quick Block (Walk-In)
                                            </button>
                                        </article>
                                    @elseif ($slot['status'] === 'group_session' && $ab)
                                        <article class="flex flex-col justify-between gap-3 rounded-3xl border border-rally-accent/35 bg-rally-accent-soft/75 p-5 sm:flex-row sm:items-center">
                                            <div>
                                                <div class="flex items-center gap-2.5">
                                                    <span class="font-mono text-base font-bold text-rally-ink tabular-nums">{{ $slot['start_label'] }} – {{ $slot['end_label'] }}</span>
                                                    <x-rally.status-pill variant="accent">{{ $business->session_label ?: 'Open Play' }}</x-rally.status-pill>
                                                </div>
                                                <p class="mt-1 text-xs font-medium text-rally-charcoal">{{ $ab['customer_name'] }} · {{ $ab['booking_code'] }}</p>
                                            </div>
                                            @if ($ab['group_session_id'])
                                                <a href="{{ route('owner.sessions.show', ['session' => $ab['group_session_id']]) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover">
                                                    Open Host Console →
                                                </a>
                                            @endif
                                        </article>
                                    @elseif ($slot['status'] === 'walk_in_blocked' && $ab)
                                        <article class="flex flex-col justify-between gap-3 rounded-3xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg p-5 sm:flex-row sm:items-center">
                                            <div>
                                                <div class="flex items-center gap-2.5">
                                                    <span class="font-mono text-base font-bold text-slot-blocked-fg tabular-nums">{{ $slot['start_label'] }} – {{ $slot['end_label'] }}</span>
                                                    <span class="rounded-full bg-white/80 px-2.5 py-0.5 text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</span>
                                                </div>
                                                <p class="mt-1 text-xs text-rally-muted">{{ $ab['customer_name'] }} · {{ $ab['booking_code'] }}</p>
                                            </div>
                                            <button type="button" wire:click="unblockWalkIn({{ $ab['id'] }})" class="min-h-11 cursor-pointer rounded-xl border border-rally-border bg-rally-surface px-4 text-xs font-bold text-rally-charcoal hover:border-rally-accent">
                                                Unblock Slot
                                            </button>
                                        </article>
                                    @elseif ($slot['status'] === 'pending_verification' && $ab)
                                        <article class="rounded-3xl border-2 border-slot-waitlist-border bg-slot-waitlist-bg/45 p-5 shadow-[var(--shadow-rally-card)]">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-mono text-base font-bold text-rally-ink tabular-nums">{{ $slot['start_label'] }} – {{ $slot['end_label'] }}</span>
                                                <x-rally.status-pill variant="pending_verification">Pending QR Verification</x-rally.status-pill>
                                            </div>
                                            <div class="mt-2">
                                                <div class="text-sm font-bold text-rally-charcoal">{{ $ab['customer_name'] }}</div>
                                                <div class="font-mono text-xs text-rally-muted">
                                                    {{ $ab['booking_code'] }} · {{ $ab['phone'] }}
                                                    @if ($ab['payment_reference_number'])
                                                        · Ref: <strong class="text-rally-ink">{{ $ab['payment_reference_number'] }}</strong>
                                                    @else
                                                        · Awaiting reference submission
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="mt-4 flex flex-col gap-2.5 sm:flex-row">
                                                <button type="button" wire:click="approvePayment({{ $ab['id'] }})" class="min-h-11 flex-1 cursor-pointer rounded-xl bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover">
                                                    Approve Payment &amp; Confirm
                                                </button>
                                                <button type="button" wire:click="rejectPayment({{ $ab['id'] }})" class="min-h-11 flex-1 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 text-xs font-bold text-slot-danger-fg">
                                                    Reject Hold &amp; Release
                                                </button>
                                            </div>
                                        </article>
                                    @elseif ($ab)
                                        <article class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-mono text-base font-bold text-rally-ink tabular-nums">{{ $slot['start_label'] }} – {{ $slot['end_label'] }}</span>
                                                <div class="flex items-center gap-2">
                                                    @if ($slot['waitlist_count'] > 0)
                                                        <span class="rounded-full bg-slot-waitlist-bg px-2.5 py-0.5 font-mono text-xs font-bold text-slot-waitlist-fg">Queue: {{ $slot['waitlist_count'] }}</span>
                                                    @endif
                                                    <x-rally.status-pill :variant="$ab['status'] === 'checked_in' ? 'checked_in' : 'confirmed'">
                                                        {{ $ab['status'] === 'checked_in' ? 'Checked In' : 'Confirmed' }}
                                                    </x-rally.status-pill>
                                                </div>
                                            </div>
                                            <div class="mt-2">
                                                <div class="text-sm font-bold text-rally-charcoal">{{ $ab['customer_name'] }}</div>
                                                <div class="font-mono text-xs text-rally-muted">{{ $ab['booking_code'] }} · {{ $ab['phone'] }}</div>
                                            </div>
                                            <div class="mt-4 flex flex-col gap-2.5 sm:flex-row">
                                                @if ($ab['status'] !== 'checked_in')
                                                    <button type="button" wire:click="checkInBooking({{ $ab['id'] }})" class="min-h-11 flex-1 cursor-pointer rounded-xl bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover">
                                                        Check In Customer
                                                    </button>
                                                @endif
                                                <button type="button" wire:click="markNoShow({{ $ab['id'] }})" class="min-h-11 flex-1 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 text-xs font-bold text-slot-danger-fg transition hover:bg-slot-danger-fg hover:text-white">
                                                    Mark No-Show / Release
                                                </button>
                                            </div>
                                        </article>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                @else
                    {{-- Multi-Unit Timeline View --}}
                    <div class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
                            <div>
                                <h2 class="text-base font-bold text-rally-ink">All-{{ $business->unitLabelPlural() }} Timeline</h2>
                                <p class="text-xs text-rally-muted">{{ $date }} · Side-by-side hourly view</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[540px] border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-rally-border text-rally-ink">
                                        <th class="py-2 pr-3 font-mono">Time</th>
                                        @foreach ($units as $u)
                                            <th class="px-2 py-2">{{ $u['name'] }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rally-border">
                                    @foreach ($matrix['times'] as $t)
                                        <tr>
                                            <td class="py-2.5 pr-3 font-mono font-bold text-rally-muted tabular-nums">{{ $t['start_label'] }}</td>
                                            @foreach ($units as $u)
                                                @php $s = $u['slots'][$t['start_time']] ?? null; @endphp
                                                <td class="px-2 py-2">
                                                    @if ($s && $s['status'] === 'available')
                                                        <button type="button" wire:click="blockWalkIn({{ $u['id'] }}, '{{ $s['start_time'] }}')" class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3 py-2 font-semibold text-rally-muted hover:border-rally-accent hover:text-rally-ink">
                                                            <span>Open</span>
                                                            <span>+ Walk-In</span>
                                                        </button>
                                                    @elseif ($s && $s['active_booking'])
                                                        <div class="rounded-xl border border-rally-accent/25 bg-rally-accent-soft px-3 py-2">
                                                            <div class="truncate font-bold text-rally-ink">{{ $s['active_booking']['customer_name'] }}</div>
                                                            <div class="font-mono text-[10px] text-rally-muted">{{ $s['active_booking']['booking_code'] }}</div>
                                                        </div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right Column: Needs Attention Rail --}}
            <aside class="lg:col-span-4">
                <div class="sticky top-24 rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2 pb-3">
                        <div>
                            <h2 class="text-base font-bold text-rally-ink">Needs Attention</h2>
                            <p class="text-xs text-rally-muted">QR verifications, queues &amp; check-ins</p>
                        </div>
                        <span class="rounded-full bg-slot-waitlist-bg px-2.5 py-1 font-mono text-xs font-bold text-slot-waitlist-fg tabular-nums">{{ $attentionTotal }}</span>
                    </div>

                    <x-rally.section-divider class="mb-4" />

                    @if ($attentionTotal === 0)
                        <div class="rounded-2xl border border-dashed border-rally-border bg-rally-subtle p-5 text-center text-xs text-rally-muted">
                            All caught up! No pending payment approvals, check-ins, or waitlists right now.
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach ($pendingVerifications as $item)
                                <div wire:key="att-pv-{{ $item['booking']['id'] }}" class="rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg/60 p-3.5">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-bold text-slot-waitlist-fg">Verify QR Payment</span>
                                        <span class="font-mono font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                    </div>
                                    <p class="mt-1 text-xs font-semibold text-rally-charcoal">{{ $item['booking']['customer_name'] }}</p>
                                    <p class="font-mono text-[11px] text-rally-muted">
                                        {{ $item['booking']['payment_reference_number'] ? 'Ref: '.$item['booking']['payment_reference_number'] : 'No ref submitted yet' }}
                                    </p>
                                    <div class="mt-2.5 flex gap-2">
                                        <button type="button" wire:click="approvePayment({{ $item['booking']['id'] }})" class="min-h-11 flex-1 cursor-pointer rounded-xl bg-rally-accent px-3 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                            Approve
                                        </button>
                                        <button type="button" wire:click="rejectPayment({{ $item['booking']['id'] }})" class="min-h-11 cursor-pointer rounded-xl border border-slot-danger-fg/30 bg-white px-3 text-xs font-bold text-slot-danger-fg">
                                            Reject
                                        </button>
                                    </div>
                                </div>
                            @endforeach

                            @foreach ($promotableQueues as $item)
                                <div wire:key="att-pr-{{ $item['slot']['key'] }}" class="rounded-2xl border border-rally-accent/30 bg-rally-accent-soft/60 p-3.5">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-bold text-slot-waitlist-fg">Open Slot · Queue Ready</span>
                                        <span class="font-mono font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                    </div>
                                    <p class="mt-1 text-xs font-semibold text-rally-charcoal">#1 {{ $item['next']['customer_name'] }} waiting</p>
                                    <button type="button" wire:click="promoteWaitlist({{ $item['unit_id'] }}, '{{ $item['slot']['start_time'] }}')" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-xl bg-rally-accent px-3 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                        Promote #1 {{ $item['next']['customer_name'] }}
                                    </button>
                                </div>
                            @endforeach

                            @foreach ($awaitingCheckIn as $item)
                                <div wire:key="att-ci-{{ $item['booking']['id'] }}" class="rounded-2xl border border-rally-border bg-rally-subtle p-3.5">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-bold text-rally-accent">Awaiting Check-In</span>
                                        <span class="font-mono font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                    </div>
                                    <p class="mt-1 text-xs font-semibold text-rally-charcoal">{{ $item['booking']['customer_name'] }}</p>
                                    <p class="font-mono text-[11px] text-rally-muted">{{ $item['booking']['booking_code'] }}</p>
                                    <button type="button" wire:click="checkInBooking({{ $item['booking']['id'] }})" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-xl bg-rally-ink px-3 text-xs font-bold text-rally-on-dark hover:bg-rally-ink-deep">
                                        1-Tap Check In
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </aside>
        </div>

        {{-- Floating Bottom Pill Dock --}}
        <div class="fixed bottom-20 left-1/2 z-30 -translate-x-1/2 lg:bottom-6">
            <div class="rally-pill-dock inline-flex items-center gap-1 rounded-full p-1.5" role="tablist" aria-label="Switch owner view">
                <button type="button" wire:click="setViewMode('grid')" class="min-h-10 cursor-pointer rounded-full px-4 text-xs transition duration-200 {{ $viewMode === 'grid' ? 'bg-rally-accent font-bold text-white' : 'font-semibold text-rally-on-dark-muted hover:text-rally-on-dark' }}">
                    {{ $business->unit_label }} Grid
                </button>
                <button type="button" wire:click="setViewMode('timeline')" class="min-h-10 cursor-pointer rounded-full px-4 text-xs transition duration-200 {{ $viewMode === 'timeline' ? 'bg-rally-accent font-bold text-white' : 'font-semibold text-rally-on-dark-muted hover:text-rally-on-dark' }}">
                    Live Timeline
                </button>
            </div>
        </div>
    </section>
</div>
