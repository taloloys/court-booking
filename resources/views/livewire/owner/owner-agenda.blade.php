<div
    @if (! $anyModalOpen) wire:poll.8s @endif
    x-on:keydown.escape.window="if ($event.target && $event.target.tagName === 'SELECT') return; $wire.closeRescheduleModal(); $wire.closeDenialModal(); $wire.closeRefundModal(); $wire.closeConsumableModal(); $wire.dismissBillingWarningModal();"
>
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-20 sm:px-6 lg:px-8">
        {{-- Past-Due Grace Period & Pre-Expiry Subscription Reminder Banner (Owners Only) --}}
        @if ($canManageBusiness && ($isPastDueGrace || $isExpiringSoon))
            <div
                role="{{ $isPastDueGrace ? 'alert' : 'status' }}"
                class="mb-5 overflow-hidden rounded-[22px] border shadow-[var(--shadow-myres-card)] {{ $isPastDueGrace ? 'border-slot-danger-fg/40 bg-slot-danger-bg/85' : 'border-slot-waitlist-border bg-slot-waitlist-bg/70' }}"
            >
                <div class="flex flex-col justify-between gap-3 px-5 py-4 sm:flex-row sm:items-center">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold tracking-wider uppercase {{ $isPastDueGrace ? 'text-slot-danger-fg' : 'text-slot-waitlist-fg' }}">
                                @if ($isPastDueGrace)
                                    Payment Overdue · {{ $graceDaysRemaining }} {{ $graceDaysRemaining === 1 ? 'Day' : 'Days' }} Left in 5-Day Grace Period
                                @else
                                    Subscription Renewal Reminder · {{ max(1, (int) ($daysUntilExpiry ?? 1)) }} {{ max(1, (int) ($daysUntilExpiry ?? 1)) === 1 ? 'Day' : 'Days' }} Left
                                @endif
                            </span>
                            @if ($hasPendingRenewalPayment)
                                <span class="inline-flex items-center rounded-full border border-slot-available-border bg-slot-available-bg px-2.5 py-0.5 font-mono text-[10px] font-bold text-slot-available-fg">
                                    Proof Submitted · Pending Review
                                </span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-myres-charcoal">
                            @if ($isPastDueGrace)
                                Your subscription is past due (Day <strong class="font-mono text-myres-ink">{{ $daysOverdue }}</strong> of {{ \App\Models\Business::SUBSCRIPTION_GRACE_DAYS }}). Please settle your ₱{{ number_format((int) config('billing.monthly_rate', 700), 0) }} GCash / GoTyme / MariBank payment (<span class="font-mono font-bold">{{ config('billing.account_number') }}</span>) before <strong class="font-mono text-slot-danger-fg">{{ $graceCutoffLabel }}</strong> so your workspace and online bookings are not paused.
                            @else
                                Your {{ $business->subscription_status->label() }} window ends on <strong class="font-mono text-myres-ink">{{ $renewalExpiryLabel }}</strong>. Please settle your ₱{{ number_format((int) config('billing.monthly_rate', 700), 0) }} GCash / GoTyme / MariBank renewal (<span class="font-mono font-bold">{{ config('billing.account_number') }}</span>) before cutoff so online bookings stay uninterrupted.
                            @endif
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="toggleRenewalForm"
                        class="min-h-11 shrink-0 cursor-pointer rounded-[12px] px-4 text-xs font-bold text-white transition {{ $isPastDueGrace ? 'bg-slot-danger-fg hover:opacity-90' : 'bg-myres-accent hover:bg-myres-accent-hover' }}"
                    >
                        {{ $showRenewalForm ? 'Hide Proof Form' : ($isPastDueGrace ? 'Settle Payment Now' : 'Upload Renewal Proof') }}
                    </button>
                </div>

                @if ($showRenewalForm)
                    <div class="border-t {{ $isPastDueGrace ? 'border-slot-danger-fg/20' : 'border-slot-waitlist-border/40' }} bg-myres-surface p-5">
                        <livewire:owner.subscription-renewal-form :business="$business" :compact="true" :wire:key="'owner-agenda-renewal-'.$business->id" />
                    </div>
                @endif
            </div>
        @endif

        {{-- Operational Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-2xl font-bold tracking-[-0.025em] text-myres-ink sm:text-3xl">
                        Today's {{ $business->unit_label }} Agenda
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-myres-border bg-myres-surface px-3 py-1 font-mono text-[11px] font-semibold text-slot-available-fg">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-slot-available-border"></span>
                        Live 8s Sync
                    </span>
                </div>
                <p class="mt-1 text-sm text-myres-muted">
                    <strong class="font-semibold text-myres-ink">{{ $business->name }}</strong>
                    · {{ $business->auto_confirm_bookings ? 'Auto-Accept (Verify On-Site)' : "Manual Verification ({$business->payment_hold_minutes}m hold)" }}
                    · {{ $business->formattedOperatingHours() }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                @if ($canManageBusiness)
                    <button
                        type="button"
                        role="switch"
                        aria-checked="{{ $business->auto_confirm_bookings ? 'true' : 'false' }}"
                        wire:click="toggleAutoConfirmMode"
                        wire:loading.attr="disabled"
                        wire:target="toggleAutoConfirmMode"
                        class="col-span-2 inline-flex min-h-11 cursor-pointer items-center justify-between gap-2.5 rounded-[12px] border px-3.5 text-xs font-bold transition sm:col-span-1 {{ $business->auto_confirm_bookings ? 'border-slot-available-border bg-slot-available-bg text-slot-available-fg hover:opacity-90' : 'border-slot-waitlist-border bg-slot-waitlist-bg text-slot-waitlist-fg hover:opacity-90' }}"
                        title="Switch between Auto-Accept on receipt upload (verified on-site) and Manual owner/staff review"
                    >
                        <span class="truncate">
                            {{ $business->auto_confirm_bookings ? 'Mode: Auto-Accept' : 'Mode: Manual Verify' }}
                        </span>
                        <span class="inline-flex h-5 w-9 shrink-0 items-center rounded-full p-0.5 transition {{ $business->auto_confirm_bookings ? 'bg-slot-available-fg justify-end' : 'bg-slot-waitlist-fg justify-start' }}">
                            <span class="h-4 w-4 rounded-full bg-white shadow-xs"></span>
                        </span>
                    </button>
                @endif
                <a
                    href="{{ route('businesses.show', ['business' => $business->slug, 'date' => $date]) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-surface px-3 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent sm:px-3.5"
                >
                    <span class="truncate">Public Storefront</span>
                    <span aria-hidden="true">↗</span>
                </a>
                @if ($canCheckIn)
                    <x-myres.button :href="route('owner.check-in')" variant="secondary" :arrow="true" class="justify-between sm:shrink-0">
                        <span class="truncate">Scan QR Check-In</span>
                    </x-myres.button>
                @endif
            </div>
        </div>

        {{-- Velvet Slate Navy Daily Command KPI Strip --}}
        <dl data-reveal class="mt-5 grid grid-cols-2 overflow-hidden rounded-[22px] border border-white/10 bg-myres-ink-deep text-white shadow-[var(--shadow-myres-card)] lg:grid-cols-4">
            <div class="min-w-0 p-3.5 sm:p-5">
                <dt class="text-xs font-medium text-myres-on-dark-muted">Open Slots</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-myres-accent-light tabular-nums sm:text-3xl">
                    {{ $totalOpenSlots }}
                </dd>
                <dd class="mt-0.5 text-[11px] text-myres-on-dark-muted tabular-nums">
                    Across {{ count($units) }} {{ count($units) === 1 ? strtolower($business->unit_label) : strtolower($business->unitLabelPlural()) }}
                </dd>
            </div>

            <div class="min-w-0 border-l border-white/10 p-3.5 sm:p-5">
                <dt class="text-xs font-medium text-myres-on-dark-muted">Booked &amp; Checked In</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-white tabular-nums sm:text-3xl">
                    {{ $bookedCount }}
                </dd>
                <dd class="mt-0.5 text-[11px] text-myres-on-dark-muted tabular-nums">
                    {{ $checkedInCount }} checked in · {{ count($awaitingCheckIn) }} awaiting arrival
                </dd>
            </div>

            <div class="min-w-0 border-t border-white/10 p-3.5 sm:p-5 lg:border-t-0 lg:border-l">
                <dt class="text-xs font-medium text-myres-on-dark-muted">Needs Attention</dt>
                <dd class="font-display mt-1 text-2xl font-bold tabular-nums sm:text-3xl {{ $attentionTotal > 0 ? 'text-amber-300' : 'text-white' }}">
                    {{ $attentionTotal }}
                </dd>
                <dd class="mt-0.5 text-[11px] text-myres-on-dark-muted tabular-nums">
                    {{ $canVerifyQrPayments ? count($pendingVerifications).' hold · ' : '' }}{{ $canManageBusiness ? $pendingRefundRequests->count().' refund · ' : '' }}{{ count($promotableQueues) }} queue · {{ count($awaitingCheckIn) }} check-in
                </dd>
            </div>

            <div class="min-w-0 border-t border-l border-white/10 p-3.5 sm:p-5 lg:border-t-0">
                <dt class="text-xs font-medium text-myres-on-dark-muted">Walk-Ins &amp; Queue</dt>
                <dd class="font-display mt-1 flex flex-wrap items-baseline gap-x-1.5 text-2xl font-bold text-white tabular-nums sm:text-3xl">
                    <span>{{ $walkInCount }}</span>
                    <span class="font-mono text-xs font-semibold text-myres-on-dark-muted sm:text-sm">walk-in</span>
                </dd>
                <dd class="mt-0.5 text-[11px] text-myres-on-dark-muted tabular-nums">
                    {{ $queueCount }} waiting in slot queues
                </dd>
            </div>
        </dl>

        {{-- Unified Schedule Control Bar (Date Picker + Quick Day Pills + View Mode + Resource Pills) --}}
        <div class="mt-5 rounded-[22px] border border-myres-border bg-myres-surface p-3.5 shadow-[var(--shadow-myres-card)] sm:p-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                {{-- Date Stepper + Calendar Date Picker + Quick Today/Tomorrow --}}
                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="flex w-full items-center gap-1 sm:inline-flex sm:w-auto">
                        <button
                            type="button"
                            wire:click="previousDate"
                            @disabled(! $canGoPrevious)
                            aria-label="Previous date"
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-myres-border bg-myres-subtle text-myres-ink transition hover:border-myres-accent hover:text-myres-accent disabled:cursor-not-allowed disabled:opacity-40 sm:w-10"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.5 5l-5 5 5 5"/></svg>
                        </button>

                        <div class="relative min-w-0 flex-1 sm:flex-none">
                            <label for="owner-agenda-date" class="sr-only">Choose agenda date</label>
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="14" height="13" rx="2"/>
                                <path d="M7 2v4M13 2v4M3 9h14"/>
                            </svg>
                            <input
                                id="owner-agenda-date"
                                type="date"
                                wire:model.live="date"
                                min="{{ $minDate }}"
                                max="{{ $maxDate }}"
                                onclick="try { this.showPicker?.(); } catch {}"
                                aria-label="Choose agenda date"
                                class="h-11 w-full cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle pl-9 pr-3 font-mono text-xs font-bold text-myres-ink tabular-nums [&::-webkit-calendar-picker-indicator]:hidden transition hover:border-myres-accent focus:border-myres-accent focus:bg-myres-surface focus:outline-none sm:w-auto dark:[color-scheme:dark]"
                            >
                        </div>

                        <button
                            type="button"
                            wire:click="nextDate"
                            @disabled(! $canGoNext)
                            aria-label="Next date"
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-myres-border bg-myres-subtle text-myres-ink transition hover:border-myres-accent hover:text-myres-accent disabled:cursor-not-allowed disabled:opacity-40 sm:w-10"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.5 5l5 5-5 5"/></svg>
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-1.5 sm:flex sm:items-center">
                        <button
                            type="button"
                            wire:click="selectDate('{{ $todayDate }}')"
                            class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs font-bold transition {{ $date === $todayDate ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            wire:click="selectDate('{{ $tomorrowDate }}')"
                            class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs font-bold transition {{ $date === $tomorrowDate ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'border border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                        >
                            Tomorrow
                        </button>
                    </div>
                </div>

                {{-- Integrated View Switcher (Replaces Obtrusive Floating Bottom Dock) --}}
                <div class="grid w-full {{ $hasLodgingModes ? 'grid-cols-3' : 'grid-cols-2' }} items-center gap-1 rounded-[14px] border border-myres-border bg-myres-subtle p-1 sm:inline-flex sm:w-fit" role="tablist" aria-label="Switch agenda view">
                    @if ($hasLodgingModes)
                        <button
                            type="button"
                            role="tab"
                            wire:click="setViewMode('stays')"
                            aria-selected="{{ $viewMode === 'stays' ? 'true' : 'false' }}"
                            class="min-h-10 cursor-pointer truncate rounded-[10px] px-3 text-xs font-bold transition sm:px-3.5 {{ $viewMode === 'stays' ? 'bg-myres-surface text-myres-ink shadow-xs ring-1 ring-myres-border' : 'text-myres-muted hover:text-myres-ink' }}"
                        >
                            Stays &amp; Rooms
                        </button>
                    @endif
                    <button
                        type="button"
                        role="tab"
                        wire:click="setViewMode('grid')"
                        aria-selected="{{ $viewMode === 'grid' ? 'true' : 'false' }}"
                        class="min-h-10 cursor-pointer truncate rounded-[10px] px-3 text-xs font-bold transition sm:px-3.5 {{ $viewMode === 'grid' ? 'bg-myres-surface text-myres-ink shadow-xs ring-1 ring-myres-border' : 'text-myres-muted hover:text-myres-ink' }}"
                    >
                        Single {{ $business->unit_label }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        wire:click="setViewMode('timeline')"
                        aria-selected="{{ $viewMode === 'timeline' ? 'true' : 'false' }}"
                        class="min-h-10 cursor-pointer truncate rounded-[10px] px-3 text-xs font-bold transition sm:px-3.5 {{ $viewMode === 'timeline' ? 'bg-myres-surface text-myres-ink shadow-xs ring-1 ring-myres-border' : 'text-myres-muted hover:text-myres-ink' }}"
                    >
                        All-{{ $business->unitLabelPlural() }} Timeline
                    </button>
                </div>
            </div>

            @if ($viewMode === 'stays' && $lodgingAgenda)
                <div class="mt-4 space-y-5 border-t border-myres-border pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full bg-myres-accent-soft px-3 py-1 font-mono font-bold text-myres-accent">Arrivals: {{ $lodgingAgenda['counts']['arrivals'] }}</span>
                            <span class="rounded-full bg-slot-checked-bg px-3 py-1 font-mono font-bold text-slot-checked-fg">Occupied: {{ $lodgingAgenda['counts']['occupied'] }}</span>
                            <span class="rounded-full bg-slot-waitlist-bg px-3 py-1 font-mono font-bold text-slot-waitlist-fg">Departures: {{ $lodgingAgenda['counts']['departures'] }}</span>
                            @if ($lodgingAgenda['counts']['overdue'] > 0)
                                <span class="rounded-full bg-slot-danger-bg px-3 py-1 font-mono font-bold text-slot-danger-fg">Overdue Check-Out: {{ $lodgingAgenda['counts']['overdue'] }}</span>
                            @endif
                            <span class="rounded-full bg-slot-available-bg px-3 py-1 font-mono font-bold text-slot-available-fg">Checked Out: {{ $lodgingAgenda['counts']['checked_out'] }}</span>
                        </div>

                        @if ($canManageWalkIns)
                            <button
                                type="button"
                                wire:click="openWalkInStayModal"
                                class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover"
                            >
                                + 1-Tap Walk-In Stay
                            </button>
                        @endif
                    </div>

                    @if (count($lodgingAgenda['occupied']) === 0 && count($lodgingAgenda['arrivals']) === 0 && count($lodgingAgenda['checked_out']) === 0)
                        <div class="rounded-2xl border border-dashed border-myres-border bg-myres-subtle p-8 text-center text-xs text-myres-muted">
                            No Short-Time, Per-Day, or Monthly stays scheduled for {{ $selectedDateLabel }}.
                        </div>
                    @else
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            @php $unitRoomTypeBadges = collect($units)->pluck('room_type_badge', 'id'); @endphp
                            @foreach ($lodgingAgenda['occupied'] as $stay)
                                @php $stayRoomBadge = $stay['room_type_badge'] ?? ($unitRoomTypeBadges[$stay['unit_id'] ?? null] ?? null); @endphp
                                <div wire:key="stay-card-{{ $stay['id'] }}" class="rounded-2xl border p-4 {{ $stay['is_overdue_checkout'] ? 'border-slot-danger-fg/50 bg-slot-danger-bg/35' : 'border-myres-border bg-myres-surface' }}">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="text-sm font-bold text-myres-ink">{{ $stay['unit_name'] }}</span>
                                                @if ($stayRoomBadge)
                                                    <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2 py-0.5 text-[10px] font-bold text-myres-accent">
                                                        {{ $stayRoomBadge }}
                                                    </span>
                                                @endif
                                                <span class="rounded-full bg-myres-accent-soft px-2 py-0.5 font-mono text-[10px] font-bold text-myres-accent">{{ $stay['booking_mode_label'] }}</span>
                                                <x-myres.status-pill :variant="$stay['status_variant']">{{ $stay['status_label'] }}</x-myres.status-pill>
                                                @if ($stay['is_overdue_checkout'])
                                                    <x-myres.status-pill variant="cancelled">Overdue Check-Out</x-myres.status-pill>
                                                @endif
                                            </div>
                                            <div class="mt-1 text-xs font-semibold text-myres-charcoal">{{ $stay['customer_name'] }} · <span class="font-mono text-[11px] text-myres-muted">{{ $stay['booking_code'] }}</span></div>
                                            <div class="mt-0.5 font-mono text-[11px] text-myres-muted">{{ $stay['stay_summary'] }} · <strong class="text-myres-ink">{{ $stay['formatted_total'] }}</strong></div>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-myres-border pt-3">
                                        @if ($canCheckIn && $stay['can_check_in'])
                                            <button type="button" wire:click="checkInBooking({{ $stay['id'] }})" class="min-h-10 cursor-pointer rounded-xl bg-myres-accent px-3.5 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                Check In
                                            </button>
                                        @endif
                                        @if ($canCheckIn && $stay['can_check_out'])
                                            <button type="button" wire:click="checkOutBooking({{ $stay['id'] }})" wire:confirm="Check out {{ $stay['customer_name'] }} now and free any remaining locked dates?" class="min-h-10 cursor-pointer rounded-xl bg-myres-ink px-3.5 text-xs font-bold text-white hover:bg-myres-ink-deep">
                                                Check Out / Free Room
                                            </button>
                                        @endif
                                        @if ($canManageBusiness && $stay['can_extend'])
                                            <button type="button" wire:click="openExtendStayModal({{ $stay['id'] }})" class="min-h-10 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-xs font-bold text-myres-ink hover:border-myres-accent">
                                                Extend Stay
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                            @foreach ($lodgingAgenda['checked_out'] as $doneStay)
                                @php $doneStayRoomBadge = $doneStay['room_type_badge'] ?? ($unitRoomTypeBadges[$doneStay['unit_id'] ?? null] ?? null); @endphp
                                <div wire:key="stay-done-{{ $doneStay['id'] }}" class="rounded-2xl border border-myres-border/70 bg-myres-subtle/60 p-4 opacity-85">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-bold text-myres-ink">{{ $doneStay['unit_name'] }} · {{ $doneStay['customer_name'] }}</span>
                                            @if ($doneStayRoomBadge)
                                                <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2 py-0.5 text-[10px] font-bold text-myres-accent">
                                                    {{ $doneStayRoomBadge }}
                                                </span>
                                            @endif
                                        </div>
                                        <x-myres.status-pill variant="checked_out">Checked Out ✓</x-myres.status-pill>
                                    </div>
                                    <div class="mt-1 font-mono text-[11px] text-myres-muted">{{ $doneStay['booking_code'] }} · {{ $doneStay['stay_summary'] }} · {{ $doneStay['formatted_total'] }}</div>
                                    @if ($doneStay['checked_out_at_label'])
                                        <div class="mt-1 text-[11px] font-semibold text-slot-available-fg">Departed {{ $doneStay['checked_out_at_label'] }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- Single Compact Resource Selector Strip (Replaces Duplicate Status Strip + Tabs) --}}
            @if ($viewMode === 'grid' && count($units) > 0)
                <div class="mt-3.5 border-t border-myres-border pt-3.5">
                    <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-0.5" role="tablist" aria-label="Select {{ strtolower($business->unit_label) }}">
                        @foreach ($units as $unit)
                            @php $isSelectedUnit = ($activeUnit['id'] ?? null) === $unit['id']; @endphp
                            <button
                                type="button"
                                role="tab"
                                wire:key="owner-unit-pill-{{ $unit['id'] }}"
                                wire:click="selectUnit({{ $unit['id'] }})"
                                aria-selected="{{ $isSelectedUnit ? 'true' : 'false' }}"
                                class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2.5 rounded-[12px] border px-3.5 text-xs transition {{ $isSelectedUnit ? 'border-myres-accent bg-myres-accent font-bold text-white shadow-xs' : 'border-myres-border bg-myres-subtle font-semibold text-myres-charcoal hover:border-myres-accent/50 hover:text-myres-ink' }}"
                            >
                                <span class="h-2 w-2 rounded-full {{ $isSelectedUnit ? 'bg-myres-accent-light' : ($unit['open_count'] > 0 ? 'bg-slot-available-border' : 'bg-slot-waitlist-border') }}"></span>
                                <span>{{ $unit['name'] }}</span>
                                <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold tabular-nums {{ $isSelectedUnit ? 'bg-white/18 text-white' : 'bg-myres-surface text-myres-muted ring-1 ring-myres-border' }}">
                                    {{ $unit['open_count'] }} open
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Main 2-Column Operator Workspace --}}
        <div
            wire:loading.class="opacity-65"
            wire:target="date,selectDate,previousDate,nextDate,selectUnit,setViewMode,toggleHidePassedSlots"
            class="mt-6 grid grid-cols-1 gap-6 transition-opacity duration-200 lg:grid-cols-12"
        >
            {{-- Left Column: Compact Agenda Board or Side-by-Side Timeline --}}
            <div class="lg:col-span-8">
                @if ($viewMode === 'grid')
                    @if ($activeUnit)
                        @php
                            $allUnitSlots = collect($activeUnit['slots']);
                            $baseSlots = $hidePassedSlots
                                ? $allUnitSlots->reject(fn ($s) => $s['is_past'] && $s['active_booking'] === null)
                                : $allUnitSlots;
                            $periodCounts = [
                                'all' => $baseSlots->count(),
                                'morning' => $baseSlots->where('period', 'morning')->count(),
                                'afternoon' => $baseSlots->where('period', 'afternoon')->count(),
                                'evening' => $baseSlots->where('period', 'evening')->count(),
                            ];
                            $visibleUnitSlots = ($periodFilter === 'all'
                                ? $baseSlots
                                : $baseSlots->where('period', $periodFilter)
                            )->all();
                            $inspectedSlot = $inspectedSlotKey !== null
                                ? $allUnitSlots->firstWhere('key', $inspectedSlotKey)
                                : null;
                        @endphp
                        <div class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                            {{-- Unit Board Header + Quick Time-Block Jumps --}}
                            <div class="border-b border-myres-border bg-myres-subtle/75 px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="font-display text-lg font-bold text-myres-ink">{{ $activeUnit['name'] }}</h2>
                                            @if (! empty($activeUnit['room_type_badge']))
                                                <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2.5 py-0.5 text-[10px] font-bold text-myres-accent">
                                                    {{ $activeUnit['room_type_badge'] }}
                                                </span>
                                            @endif
                                            <span class="rounded-full bg-myres-surface px-2.5 py-0.5 font-mono text-[11px] font-bold text-myres-charcoal ring-1 ring-myres-border tabular-nums">
                                                {{ $activeUnit['formatted_rate'] }}
                                            </span>
                                            <span class="rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold tabular-nums {{ $activeUnit['open_count'] > 0 ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}">
                                                {{ $activeUnit['open_count'] }} open
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-myres-muted">
                                            {{ $selectedDateLabel }}@if ($activeUnit['description']) · {{ $activeUnit['description'] }}@endif · Tap any slot tile to act
                                        </p>
                                    </div>

                                    @if ($passedSlotCount > 0)
                                        <button
                                            type="button"
                                            wire:click="toggleHidePassedSlots"
                                            class="min-h-10 cursor-pointer rounded-full border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                        >
                                            {{ $hidePassedSlots ? "Show {$passedSlotCount} passed" : "Hide {$passedSlotCount} passed" }}
                                        </button>
                                    @endif
                                </div>

                                {{-- Quick Time-Block Filter Pills --}}
                                <div class="no-scrollbar mt-3 flex items-center gap-1.5 overflow-x-auto pb-0.5" role="group" aria-label="Jump to time block">
                                    @foreach ([
                                        'all' => 'All Day',
                                        'morning' => 'Morning',
                                        'afternoon' => 'Afternoon',
                                        'evening' => 'Evening',
                                    ] as $pKey => $pLabel)
                                        <button
                                            type="button"
                                            wire:click="setPeriodFilter('{{ $pKey }}')"
                                            class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3 text-[11px] font-bold transition {{ $periodFilter === $pKey ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'border border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                                        >
                                            <span>{{ $pLabel }}</span>
                                            <span class="font-mono text-[10px] opacity-80 tabular-nums">{{ $periodCounts[$pKey] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Compact At-a-Glance Calendar Tile Grid --}}
                            <div class="p-4 sm:p-5">
                                @if (count($visibleUnitSlots) > 0)
                                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                        @foreach ($visibleUnitSlots as $slot)
                                            @php
                                                $ab = $slot['active_booking'];
                                                $isPast = (bool) ($slot['has_ended'] ?? $slot['is_past'] ?? false);
                                                $isSelected = $inspectedSlotKey === $slot['key'];
                                                $isPassedOpen = $slot['status'] === 'available' && $isPast;

                                                $tileClasses = match (true) {
                                                    $isSelected => 'border-myres-accent bg-myres-accent-soft ring-2 ring-myres-accent/40',
                                                    $isPassedOpen => 'border-myres-border/70 bg-myres-subtle/45 opacity-60',
                                                    $slot['status'] === 'available' && $slot['waitlist_count'] > 0 => 'border-slot-waitlist-border bg-slot-waitlist-bg/60 hover:border-myres-accent',
                                                    $slot['status'] === 'available' => 'border-slot-available-border/45 bg-slot-available-bg/55 hover:border-slot-available-border',
                                                    $slot['status'] === 'group_session' => 'border-myres-accent/45 bg-myres-accent-soft/75 hover:border-myres-accent',
                                                    $slot['status'] === 'walk_in_blocked' => 'border-myres-border bg-slot-blocked-bg/85 hover:border-myres-accent',
                                                    $slot['status'] === 'pending_verification' => 'border-slot-waitlist-border bg-slot-waitlist-bg/70 hover:border-myres-accent',
                                                    $ab && $ab['status'] === 'checked_in' => 'border-slot-checked-fg/35 bg-slot-checked-bg/75 hover:border-myres-accent',
                                                    default => 'border-myres-accent/35 bg-myres-surface hover:border-myres-accent',
                                                };
                                            @endphp
                                            <button
                                                type="button"
                                                wire:key="agenda-slot-{{ $slot['key'] }}"
                                                wire:click="inspectSlot('{{ $slot['key'] }}')"
                                                @disabled($isPassedOpen)
                                                class="myres-slot-tile flex min-h-24 cursor-pointer flex-col justify-between rounded-[16px] border p-3 text-left disabled:cursor-not-allowed"
                                                x-bind:class="''"
                                                @class([$tileClasses])
                                            >
                                                <div class="flex items-start justify-between gap-1.5">
                                                    <span class="font-mono text-xs font-bold text-myres-ink tabular-nums">
                                                        {{ $slot['start_label'] }}
                                                    </span>
                                                    @if ($isPassedOpen)
                                                        <span class="rounded-full bg-slot-blocked-bg px-2 py-0.5 text-[10px] font-bold text-slot-blocked-fg">Passed</span>
                                                    @elseif ($slot['status'] === 'available' && $slot['waitlist_count'] > 0)
                                                        <span class="rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg">Q:{{ $slot['waitlist_count'] }}</span>
                                                    @elseif ($slot['status'] === 'available')
                                                        <span class="h-2.5 w-2.5 rounded-full bg-slot-available-border" aria-hidden="true"></span>
                                                    @elseif ($slot['status'] === 'pending_verification')
                                                        <span class="rounded-full bg-slot-waitlist-bg px-2 py-0.5 text-[10px] font-bold text-slot-waitlist-fg">QR Hold</span>
                                                    @elseif ($slot['status'] === 'walk_in_blocked')
                                                        <span class="rounded-full bg-myres-surface px-2 py-0.5 text-[10px] font-bold text-slot-blocked-fg ring-1 ring-myres-border">Walk-In</span>
                                                    @elseif ($slot['status'] === 'group_session')
                                                        <span class="rounded-full bg-myres-accent px-2 py-0.5 text-[10px] font-bold text-white">Session</span>
                                                    @elseif ($ab && $ab['status'] === 'checked_in')
                                                        <span class="rounded-full bg-slot-checked-bg px-2 py-0.5 text-[10px] font-bold text-slot-checked-fg">Checked In</span>
                                                    @else
                                                        <span class="rounded-full bg-slot-available-bg px-2 py-0.5 text-[10px] font-bold text-slot-available-fg">Booked</span>
                                                    @endif
                                                </div>

                                                <div class="mt-2 min-w-0">
                                                    @if ($isPassedOpen)
                                                        <div class="truncate text-[11px] font-medium text-myres-muted">Window elapsed</div>
                                                    @elseif ($slot['status'] === 'available' && $slot['waitlist_count'] > 0)
                                                        <div class="truncate text-xs font-bold text-myres-ink">#1 {{ $slot['waitlist'][0]['customer_name'] }}</div>
                                                        <div class="mt-0.5 text-[10px] font-semibold text-slot-waitlist-fg">Ready to promote</div>
                                                    @elseif ($slot['status'] === 'available')
                                                        <div class="text-xs font-bold text-slot-available-fg">Available</div>
                                                        <div class="mt-0.5 font-mono text-[10px] text-myres-muted tabular-nums">{{ $slot['formatted_rate'] }}</div>
                                                    @elseif ($ab)
                                                        <div class="truncate text-xs font-bold text-myres-ink">{{ $ab['customer_name'] }}</div>
                                                        <div class="mt-0.5 flex items-center justify-between gap-1 font-mono text-[10px] text-myres-muted">
                                                            <span class="truncate">{{ $ab['booking_code'] }}</span>
                                                            @if ($slot['waitlist_count'] > 0)
                                                                <span class="shrink-0 font-bold text-slot-waitlist-fg">+{{ $slot['waitlist_count'] }}Q</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>

                                    {{-- Tap-to-Act Slot Inspection Drawer --}}
                                    @if ($inspectedSlot)
                                        @php
                                            $iab = $inspectedSlot['active_booking'];
                                        @endphp
                                        <div class="myres-panel-enter mt-4 rounded-[20px] border border-myres-accent/45 bg-myres-cream/75 p-4 sm:p-5" role="region" aria-label="Selected slot actions">
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-display text-xs font-bold text-myres-ink">{{ $activeUnit['name'] }}</span>
                                                        @if (! empty($activeUnit['room_type_badge']))
                                                            <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2 py-0.5 text-[10px] font-bold text-myres-accent">
                                                                {{ $activeUnit['room_type_badge'] }}
                                                            </span>
                                                        @endif
                                                        <span class="font-mono text-xs font-bold text-myres-accent tabular-nums">
                                                            {{ $inspectedSlot['start_label'] }} – {{ $inspectedSlot['end_label'] }}
                                                        </span>
                                                        <span class="font-mono text-xs font-semibold text-myres-muted tabular-nums">{{ $inspectedSlot['formatted_rate'] }}</span>
                                                    </div>
                                                    @if ($iab)
                                                        <div class="mt-1 flex flex-wrap items-center gap-2">
                                                            <h3 class="font-display text-base font-bold text-myres-ink">{{ $iab['customer_name'] }}</h3>
                                                            @if (isset($iab['verification_badge']))
                                                                <x-myres.status-pill :variant="$iab['verification_badge']['variant']">
                                                                    {{ $iab['verification_badge']['label'] }}
                                                                </x-myres.status-pill>
                                                            @endif
                                                        </div>
                                                        <p class="mt-0.5 font-mono text-[11px] text-myres-muted">
                                                            {{ $iab['booking_code'] }} · {{ $iab['phone'] }}
                                                        </p>
                                                        @if (! empty($iab['is_consumable']) && ($iab['consumable_credit'] ?? 0) > 0)
                                                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[11px]">
                                                                <span class="inline-flex items-center rounded-full bg-slot-available-bg px-2.5 py-0.5 font-mono font-bold text-slot-available-fg tabular-nums">
                                                                    Consumable Paid: ₱{{ number_format((float) $iab['consumable_credit'], 0) }}
                                                                </span>
                                                                @if ($iab['actual_spend_amount'] !== null)
                                                                    <span class="inline-flex items-center rounded-full border border-myres-border bg-myres-surface px-2.5 py-0.5 font-mono font-semibold text-myres-ink tabular-nums">
                                                                        Orders: ₱{{ number_format((float) $iab['actual_spend_amount'], 0) }} · Balance: ₱{{ number_format((float) $iab['consumable_balance_due'], 0) }}
                                                                    </span>
                                                                    @if ($iab['consumable_settled_at'])
                                                                        <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-bold text-myres-accent">Settled ✓</span>
                                                                    @endif
                                                                @endif
                                                            </div>
                                                        @endif
                                                    @elseif ($inspectedSlot['waitlist_count'] > 0)
                                                        <h3 class="font-display mt-1 text-base font-bold text-myres-ink">
                                                            Open Slot · {{ $inspectedSlot['waitlist_count'] }} in Waitlist
                                                        </h3>
                                                        <p class="mt-0.5 text-xs text-myres-charcoal">
                                                            Next in queue: <strong>#1 {{ $inspectedSlot['waitlist'][0]['customer_name'] }}</strong> (<span class="font-mono">{{ $inspectedSlot['waitlist'][0]['phone'] }}</span>)
                                                        </p>
                                                    @else
                                                        <h3 class="font-display mt-1 text-base font-bold text-slot-available-fg">Open &amp; Available</h3>
                                                        <p class="mt-0.5 text-xs text-myres-muted">Lock this slot for a physical walk-in guest with 1 tap.</p>
                                                    @endif
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="closeSlotDrawer"
                                                    class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl border border-myres-border bg-myres-surface text-myres-muted hover:border-myres-accent hover:text-myres-ink"
                                                    aria-label="Close slot actions"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                                                </button>
                                            </div>

                                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                                @if ($inspectedSlot['status'] === 'available')
                                                    @if ($inspectedSlot['waitlist_count'] > 0 && $canManageWaitlists)
                                                        <button type="button" wire:click="promoteWaitlist({{ $activeUnit['id'] }}, '{{ $inspectedSlot['start_time'] }}')" class="min-h-11 cursor-pointer rounded-[12px] bg-myres-accent px-4 text-xs font-bold text-white transition hover:bg-myres-accent-hover">
                                                            Promote #1 {{ $inspectedSlot['waitlist'][0]['customer_name'] }}
                                                        </button>
                                                    @endif
                                                    @if ($canManageWalkIns)
                                                        <button type="button" wire:click="blockWalkIn({{ $activeUnit['id'] }}, '{{ $inspectedSlot['start_time'] }}')" class="min-h-11 cursor-pointer rounded-[12px] bg-myres-ink px-4 text-xs font-bold text-white transition hover:opacity-90 dark:bg-myres-accent dark:hover:bg-myres-accent-hover">
                                                            + Walk-In Block
                                                        </button>
                                                    @endif
                                                @elseif ($inspectedSlot['status'] === 'walk_in_blocked' && $iab && $canManageWalkIns)
                                                    <button type="button" wire:click="unblockWalkIn({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-surface px-4 text-xs font-bold text-myres-ink hover:border-myres-accent hover:text-myres-accent">
                                                        Unblock Walk-In
                                                    </button>
                                                @elseif ($inspectedSlot['status'] === 'group_session' && $iab && $iab['group_session_id'] && $canHostOpenPlay)
                                                    <a href="{{ route('owner.sessions.show', ['session' => $iab['group_session_id']]) }}" class="inline-flex min-h-11 items-center rounded-[12px] bg-myres-accent px-4 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                        Open Host Console →
                                                    </a>
                                                @elseif ($inspectedSlot['status'] === 'pending_verification' && $iab)
                                                    @if ($canVerifyQrPayments)
                                                        @if ($iab['has_payment_proof'])
                                                            <a href="{{ route('owner.bookings.payment-proof', ['booking' => $iab['id']]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center rounded-[12px] border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink hover:border-myres-accent">
                                                                View Receipt ↗
                                                            </a>
                                                        @endif
                                                        <button type="button" wire:click="approvePayment({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] bg-myres-accent px-4 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                            Approve Payment
                                                        </button>
                                                        <button type="button" wire:click="openRejectModal({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-myres-surface px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                                            Reject Hold
                                                        </button>
                                                    @else
                                                        <span class="rounded-full bg-slot-waitlist-bg px-3 py-1.5 font-mono text-[11px] font-semibold text-slot-waitlist-fg">Awaiting Owner Verification</span>
                                                    @endif
                                                @elseif ($iab)
                                                    @if ($iab['has_payment_proof'] && $canVerifyQrPayments)
                                                        <a href="{{ route('owner.bookings.payment-proof', ['booking' => $iab['id']]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center rounded-[12px] border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink hover:border-myres-accent">
                                                            View Receipt ↗
                                                        </a>
                                                    @endif
                                                    @if (! empty($iab['is_consumable']) && ($iab['consumable_credit'] ?? 0) > 0 && $canCheckIn)
                                                        <button type="button" wire:click="openConsumableModal({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-available-border bg-slot-available-bg px-3.5 text-xs font-bold text-slot-available-fg transition hover:bg-slot-available-fg hover:text-white">
                                                            {{ $iab['actual_spend_amount'] !== null ? 'Update Consumable Bill' : 'Compute Consumable Bill' }}
                                                        </button>
                                                    @endif
                                                    @if ($iab['status'] !== 'checked_in')
                                                        @if ($canCheckIn)
                                                            <button type="button" wire:click="checkInBooking({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] bg-myres-accent px-4 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                                Check In Guest
                                                            </button>
                                                        @endif
                                                        @if ($canReschedule)
                                                            <button type="button" wire:click="openRescheduleModal({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-charcoal hover:border-myres-accent hover:text-myres-accent">
                                                                Reschedule
                                                            </button>
                                                        @endif
                                                        @if ($canManageBusiness)
                                                            <button type="button" wire:click="openDisapproveModal({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-myres-surface px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                                                Disapprove
                                                            </button>
                                                        @endif
                                                        @if ($canMarkNoShow)
                                                            <button type="button" wire:click="markNoShow({{ $iab['id'] }})" wire:confirm="Mark this reservation as No-Show and release the slot?" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-fg hover:text-white">
                                                                Mark No-Show
                                                            </button>
                                                        @endif
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @else
                                    <div class="px-5 py-10 text-center">
                                        <p class="font-display text-sm font-bold text-myres-ink">No slots in this time block</p>
                                        <p class="mt-1 text-xs text-myres-muted">Switch to All Day, show passed slots, or view Tomorrow.</p>
                                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                                            @if ($periodFilter !== 'all')
                                                <button type="button" wire:click="setPeriodFilter('all')" class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-ink hover:border-myres-accent">
                                                    Show All Day
                                                </button>
                                            @endif
                                            @if ($hidePassedSlots)
                                                <button type="button" wire:click="toggleHidePassedSlots" class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-ink hover:border-myres-accent">
                                                    Show Passed Slots
                                                </button>
                                            @endif
                                            <button type="button" wire:click="selectDate('{{ $tomorrowDate }}')" class="min-h-11 cursor-pointer rounded-[12px] bg-myres-accent px-4 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                View Tomorrow →
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="rounded-[24px] border border-dashed border-myres-border bg-myres-surface p-10 text-center">
                            <p class="font-display text-base font-bold text-myres-ink">No active {{ strtolower($business->unitLabelPlural()) }} configured</p>
                            <p class="mt-1 text-xs text-myres-muted">Add or activate a {{ strtolower($business->unit_label) }} in Settings to begin tracking bookings.</p>
                        </div>
                    @endif
                @else
                    {{-- Multi-Unit Side-by-Side Live Timeline Matrix --}}
                    <div class="overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-myres-border bg-myres-subtle/75 px-5 py-4">
                            <div>
                                <h2 class="font-display text-lg font-bold text-myres-ink">All-{{ $business->unitLabelPlural() }} Timeline</h2>
                                <p class="text-xs text-myres-muted">{{ $selectedDateLabel }} · Side-by-side hourly view across all {{ count($units) }} resources</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[580px] border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-myres-border bg-myres-subtle text-myres-ink">
                                        <th class="w-28 px-4 py-3 font-mono text-[11px] font-bold uppercase text-myres-muted">Time</th>
                                        @foreach ($units as $u)
                                            <th class="border-l border-myres-border px-3 py-3">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <span class="font-display font-bold text-myres-ink">{{ $u['name'] }}</span>
                                                        @if (! empty($u['room_type_badge']))
                                                            <span class="mt-0.5 inline-flex w-fit items-center rounded-full bg-myres-accent-soft px-2 py-0.5 text-[10px] font-bold text-myres-accent">
                                                                {{ $u['room_type_badge'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <span class="shrink-0 rounded-full bg-slot-available-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-available-fg tabular-nums">{{ $u['open_count'] }}</span>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-myres-border">
                                    @foreach ($matrix['times'] as $t)
                                        <tr>
                                            <td class="px-4 py-2.5 font-mono font-bold text-myres-muted tabular-nums">{{ $t['start_label'] }}</td>
                                            @foreach ($units as $u)
                                                @php
                                                    $s = $u['slots'][$t['start_time']] ?? null;
                                                    $isPastCell = (bool) ($s['has_ended'] ?? $s['is_past'] ?? false);
                                                @endphp
                                                <td class="border-l border-myres-border p-2">
                                                    @if ($s && $s['status'] === 'available' && $isPastCell)
                                                        <div class="flex min-h-11 items-center rounded-[10px] bg-myres-subtle/50 px-3 text-[11px] text-myres-muted opacity-60">
                                                            Passed
                                                        </div>
                                                    @elseif ($s && $s['status'] === 'available' && ($s['waitlist_count'] ?? 0) > 0)
                                                        <button type="button" wire:click="inspectUnitSlot({{ $u['id'] }}, '{{ $s['key'] }}')" class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-[10px] border border-slot-waitlist-border bg-slot-waitlist-bg/65 px-3 py-2 text-[11px] font-bold text-slot-waitlist-fg transition hover:border-myres-accent">
                                                            <span>Open</span>
                                                            <span class="rounded-full bg-myres-surface px-1.5 py-0.5 font-mono text-[10px]">Q:{{ $s['waitlist_count'] }}</span>
                                                        </button>
                                                    @elseif ($s && $s['status'] === 'available')
                                                        @if ($canManageWalkIns)
                                                            <button type="button" wire:click="blockWalkIn({{ $u['id'] }}, '{{ $s['start_time'] }}')" class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-[10px] border border-slot-available-border/35 bg-slot-available-bg/70 px-3 py-2 text-[11px] font-bold text-slot-available-fg transition hover:border-myres-accent hover:bg-myres-accent-soft hover:text-myres-accent">
                                                                <span>Open</span>
                                                                <span>+ Walk-In</span>
                                                            </button>
                                                        @else
                                                            <div class="flex min-h-11 items-center rounded-[10px] border border-slot-available-border/25 bg-slot-available-bg/50 px-3 py-2 text-[11px] font-bold text-slot-available-fg">
                                                                Open
                                                            </div>
                                                        @endif
                                                    @elseif ($s && $s['status'] === 'walk_in_blocked' && $s['active_booking'])
                                                        <button type="button" wire:click="inspectUnitSlot({{ $u['id'] }}, '{{ $s['key'] }}')" class="w-full cursor-pointer rounded-[10px] border border-dashed border-myres-muted/40 bg-slot-blocked-bg px-3 py-2 text-left transition hover:border-myres-accent">
                                                            <div class="truncate font-bold text-slot-blocked-fg">Walk-In Blocked</div>
                                                            <div class="font-mono text-[10px] text-myres-muted">{{ $s['active_booking']['booking_code'] }}</div>
                                                        </button>
                                                    @elseif ($s && $s['status'] === 'group_session' && $s['active_booking'])
                                                        <button type="button" wire:click="inspectUnitSlot({{ $u['id'] }}, '{{ $s['key'] }}')" class="w-full cursor-pointer rounded-[10px] border border-myres-accent/35 bg-myres-accent-soft/80 px-3 py-2 text-left transition hover:border-myres-accent">
                                                            <div class="truncate font-bold text-myres-accent">{{ $s['active_booking']['customer_name'] }}</div>
                                                            <div class="font-mono text-[10px] text-myres-muted">{{ $business->session_label ?: 'Group Session' }}</div>
                                                        </button>
                                                    @elseif ($s && $s['status'] === 'pending_verification' && $s['active_booking'])
                                                        <button type="button" wire:click="inspectUnitSlot({{ $u['id'] }}, '{{ $s['key'] }}')" class="w-full cursor-pointer rounded-[10px] border border-slot-waitlist-border bg-slot-waitlist-bg/70 px-3 py-2 text-left transition hover:border-myres-accent">
                                                            <div class="truncate font-bold text-slot-waitlist-fg">{{ $s['active_booking']['customer_name'] }}</div>
                                                            <div class="font-mono text-[10px] text-slot-waitlist-fg/80">Pending Payment</div>
                                                        </button>
                                                    @elseif ($s && $s['active_booking'])
                                                        <button type="button" wire:click="inspectUnitSlot({{ $u['id'] }}, '{{ $s['key'] }}')" class="w-full cursor-pointer rounded-[10px] border border-myres-accent/30 bg-myres-accent-soft px-3 py-2 text-left transition hover:border-myres-accent">
                                                            <div class="truncate font-bold text-myres-ink">{{ $s['active_booking']['customer_name'] }}</div>
                                                            <div class="font-mono text-[10px] text-myres-muted">{{ $s['active_booking']['status'] === 'checked_in' ? 'Checked In' : $s['active_booking']['booking_code'] }}</div>
                                                        </button>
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

            {{-- Right Column: Sticky Needs Attention Rail --}}
            <aside class="lg:col-span-4">
                <div class="sticky top-20 overflow-hidden rounded-[24px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-card)]">
                    <div class="flex items-center justify-between gap-2 border-b border-myres-border bg-myres-subtle/75 px-5 py-4">
                        <div>
                            <h2 class="font-display text-base font-bold text-myres-ink">Needs Attention</h2>
                            <p class="text-xs text-myres-muted">QR holds, refunds, queues &amp; check-ins</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 font-mono text-xs font-bold tabular-nums {{ $attentionTotal > 0 ? 'bg-slot-waitlist-bg text-slot-waitlist-fg' : 'bg-slot-available-bg text-slot-available-fg' }}">
                            {{ $attentionTotal }}
                        </span>
                    </div>

                    <div class="p-4 sm:p-5">
                        @if ($attentionTotal === 0)
                            <div class="rounded-[18px] border border-myres-border bg-myres-cream p-5 text-center">
                                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slot-available-bg text-slot-available-fg" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 10.5l3.2 3.2L15 7"/></svg>
                                </div>
                                <p class="font-display mt-2.5 text-sm font-bold text-myres-ink">All caught up</p>
                                <p class="mt-1 text-xs leading-relaxed text-myres-muted">
                                    No pending QR approvals, refund requests, waitlists, or arrivals right now.
                                </p>
                            </div>
                        @else
                            <div class="space-y-3">
                                @if ($canManageBusiness)
                                    @foreach ($pendingRefundRequests as $refundItem)
                                        <div wire:key="att-rf-{{ $refundItem->id }}" class="rounded-[18px] border border-slot-danger-fg/30 bg-slot-danger-bg/45 p-3.5">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-slot-danger-fg uppercase">Refund Request</span>
                                                <span class="font-mono font-bold text-myres-ink tabular-nums">{{ $refundItem->formattedTotalAmount() }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-myres-ink">{{ $refundItem->customer_name }} · <span class="font-mono font-normal text-myres-muted">{{ $refundItem->booking_code }}</span></p>
                                            <p class="mt-1 line-clamp-2 text-[11px] text-myres-muted">{{ $refundItem->refund_reason }}</p>
                                            <button type="button" wire:click="openRefundModal({{ $refundItem->id }})" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-[12px] bg-myres-ink px-3 text-xs font-bold text-white transition duration-200 hover:opacity-90 active:scale-[0.98] dark:bg-myres-accent dark:hover:bg-myres-accent-hover">
                                                Review Refund Request
                                            </button>
                                        </div>
                                    @endforeach
                                @endif

                                @if ($canVerifyQrPayments)
                                    @foreach ($pendingVerifications as $item)
                                        <div wire:key="att-pv-{{ $item['booking']['id'] }}" class="rounded-[18px] border border-slot-waitlist-border bg-slot-waitlist-bg/60 p-3.5">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-slot-waitlist-fg uppercase">Verify QR Payment</span>
                                                <span class="font-mono font-bold text-myres-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-myres-ink">{{ $item['booking']['customer_name'] }}</p>
                                            <div class="mt-1 flex flex-wrap items-center justify-between gap-2 text-[11px] text-myres-muted">
                                                @if ($item['booking']['has_payment_proof'])
                                                    <span class="font-semibold text-slot-available-fg">Receipt uploaded</span>
                                                    <a href="{{ route('owner.bookings.payment-proof', ['booking' => $item['booking']['id']]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-8 items-center rounded-lg border border-myres-border bg-myres-surface px-2.5 text-[11px] font-bold text-myres-accent transition hover:border-myres-accent">
                                                        View Receipt ↗
                                                    </a>
                                                @else
                                                    <span>Awaiting receipt screenshot</span>
                                                @endif
                                            </div>
                                            <div class="mt-2.5 flex gap-2">
                                                <button type="button" wire:click="approvePayment({{ $item['booking']['id'] }})" class="min-h-11 flex-1 cursor-pointer rounded-[12px] bg-myres-accent px-3 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                    Approve
                                                </button>
                                                <button type="button" wire:click="openRejectModal({{ $item['booking']['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-myres-surface px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                                    Reject
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif

                                @if ($canManageWaitlists)
                                    @foreach ($promotableQueues as $item)
                                        <div wire:key="att-pr-{{ $item['slot']['key'] }}" class="rounded-[18px] border border-myres-accent/30 bg-myres-accent-soft/60 p-3.5">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-myres-accent uppercase">Queue Ready</span>
                                                <span class="font-mono font-bold text-myres-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-myres-ink">#1 {{ $item['next']['customer_name'] }} waiting</p>
                                            <button type="button" wire:click="promoteWaitlist({{ $item['unit_id'] }}, '{{ $item['slot']['start_time'] }}')" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-[12px] bg-myres-accent px-3 text-xs font-bold text-white hover:bg-myres-accent-hover">
                                                Promote #1 {{ $item['next']['customer_name'] }}
                                            </button>
                                        </div>
                                    @endforeach
                                @endif

                                @if ($canCheckIn)
                                    @foreach ($awaitingCheckIn as $item)
                                        <div wire:key="att-ci-{{ $item['booking']['id'] }}" class="rounded-[18px] border border-myres-border bg-myres-subtle p-3.5">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-myres-accent uppercase">Awaiting Check-In</span>
                                                <span class="font-mono font-bold text-myres-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-myres-ink">{{ $item['booking']['customer_name'] }}</p>
                                            <p class="font-mono text-[11px] text-myres-muted">{{ $item['booking']['booking_code'] }}</p>
                                            <button type="button" wire:click="checkInBooking({{ $item['booking']['id'] }})" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-[12px] bg-myres-ink px-3 text-xs font-bold text-white transition duration-200 hover:opacity-90 active:scale-[0.98] dark:bg-myres-accent dark:hover:bg-myres-accent-hover">
                                                1-Tap Check In
                                            </button>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </aside>
        </div>

        {{-- Owner Move / Reschedule Reservation Modal --}}
        @if ($showRescheduleModal)
            <div class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeRescheduleModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-[28px] border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-[28px] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="owner-resched-title">
                    <h3 id="owner-resched-title" class="font-display text-xl font-bold tracking-tight text-myres-ink">Reschedule Reservation</h3>
                    <p class="mt-1 text-xs text-myres-muted">{{ $rescheduleBookingLabel }} · Bypasses the 1-hour customer cutoff so you retain the booking.</p>

                    @if ($rescheduleError)
                        <div role="alert" class="mt-3 rounded-[12px] border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $rescheduleError }}
                        </div>
                    @endif

                    <div class="mt-4 space-y-3.5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="owner-resched-date" class="block text-xs font-bold text-myres-charcoal">New Date</label>
                                <select id="owner-resched-date" wire:model.live="rescheduleDate" class="mt-1 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal">
                                    @foreach ($rescheduleDateOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="owner-resched-unit" class="block text-xs font-bold text-myres-charcoal">Target {{ $business->unit_label }}</label>
                                <select id="owner-resched-unit" wire:model.live="rescheduleUnitId" class="mt-1 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal">
                                    @foreach ($rescheduleUnits as $u)
                                        <option value="{{ $u['id'] }}">{{ $u['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-myres-charcoal">Select {{ $rescheduleRequiredSlots }} Open {{ $rescheduleRequiredSlots === 1 ? 'Slot' : 'Slots' }} ({{ count($rescheduleStartTimes) }}/{{ $rescheduleRequiredSlots }})</span>
                            @if ($availableRescheduleSlots === [])
                                <p class="mt-2 rounded-[12px] border border-dashed border-myres-border bg-myres-subtle p-3 text-xs text-myres-muted">No open slots on this date/resource.</p>
                            @else
                                <div class="mt-2 grid max-h-48 grid-cols-2 gap-2 overflow-y-auto sm:grid-cols-3">
                                    @foreach ($availableRescheduleSlots as $optSlot)
                                        @php $picked = in_array($optSlot['start_time'], $rescheduleStartTimes, true); @endphp
                                        <button
                                            type="button"
                                            wire:key="owner-resched-slot-{{ $optSlot['start_time'] }}"
                                            wire:click="toggleRescheduleTime('{{ $optSlot['start_time'] }}')"
                                            class="min-h-11 cursor-pointer rounded-[12px] border px-2.5 py-2 text-left text-xs transition {{ $picked ? 'border-myres-accent bg-myres-accent font-bold text-white' : 'border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent' }}"
                                        >
                                            <div class="font-mono tabular-nums">{{ $optSlot['label'] }}</div>
                                            @if ($optSlot['is_current'])
                                                <div class="text-[10px] opacity-80">Current slot</div>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div>
                            <label for="owner-resched-reason" class="block text-xs font-bold text-myres-charcoal">Reason</label>
                            <input id="owner-resched-reason" type="text" wire:model="rescheduleReason" class="mt-1 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-xs text-myres-charcoal">
                        </div>

                        <div class="flex gap-3 pt-1">
                            <x-myres.button type="button" variant="ghost" wire:click="closeRescheduleModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="button" variant="primary" wire:click="confirmOwnerReschedule" class="flex-1">Move Reservation</x-myres.button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Unified Reject Hold / Disapprove Booking Modal --}}
        <x-myres.payment-denial-modal
            :show="$showDenialModal"
            :mode="$denialMode"
            :booking-label="$denialBookingLabel"
            close-method="closeDenialModal"
            submit-method="confirmDenial"
            reason-model="denialReasonCode"
            custom-note-model="denialCustomNote"
            :selected-reason-code="$denialReasonCode"
        />

        {{-- Owner Refund Resolution Modal --}}
        @if ($showRefundModal && $canManageBusiness)
            <div class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeRefundModal">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-[28px] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="owner-refund-title">
                    <h3 id="owner-refund-title" class="font-display text-xl font-bold tracking-tight text-myres-ink">Review Customer Refund Request</h3>
                    <p class="mt-1 font-mono text-xs text-myres-muted">{{ $refundBookingLabel }}</p>

                    <div class="mt-3 rounded-[16px] border border-myres-border bg-myres-cream p-3.5 text-xs">
                        <div class="font-mono font-bold text-myres-ink uppercase">Customer's Reason</div>
                        <p class="mt-1 text-myres-charcoal">{{ $refundCustomerReason }}</p>
                    </div>

                    <div class="mt-3.5">
                        <label for="owner-refund-notes" class="block text-xs font-bold text-myres-charcoal">Owner Resolution Notes (Optional)</label>
                        <input id="owner-refund-notes" type="text" wire:model="refundNotes" placeholder="e.g. Refunded ₱300 via GCash" class="mt-1 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-xs">
                    </div>

                    <p class="mt-2.5 text-[11px] text-myres-muted">
                        Approving records the refund in your Owner Reports and automatically releases any active slot lock.
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2.5">
                        <x-myres.button type="button" variant="ghost" wire:click="closeRefundModal" class="flex-1">Close</x-myres.button>
                        <x-myres.button type="button" variant="secondary" wire:click="rejectRefundRequest" class="flex-1">Decline</x-myres.button>
                        <x-myres.button type="button" variant="danger" wire:click="approveRefundRequest" class="w-full">Approve &amp; Mark Refunded</x-myres.button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Consumable Credit & On-Site Balance Calculator Modal --}}
        @if ($showConsumableModal && $canCheckIn)
            <div
                class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
                wire:click.self="closeConsumableModal"
            >
                <div
                    x-data="{
                        credit: {{ (float) $consumableCreditAmount }},
                        spend: @entangle('consumableActualSpend'),
                        get parsedSpend() { const v = parseFloat(this.spend); return Number.isFinite(v) && v >= 0 ? v : 0; },
                        get balanceDue() { return Math.max(0, Math.round((this.parsedSpend - this.credit) * 100) / 100); },
                        get creditLeft() { return Math.max(0, Math.round((this.credit - this.parsedSpend) * 100) / 100); }
                    }"
                    class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-[28px] sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="owner-consumable-title"
                >
                    <h3 id="owner-consumable-title" class="font-display text-xl font-bold tracking-tight text-myres-ink">Consumable Credit &amp; Balance</h3>
                    <p class="mt-1 font-mono text-xs text-myres-muted">{{ $consumableBookingLabel }}</p>

                    @if ($consumableError)
                        <div role="alert" class="mt-3 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $consumableError }}
                        </div>
                    @endif

                    <div class="mt-4 space-y-3.5">
                        <div>
                            <label for="owner-consumable-spend" class="block text-xs font-bold text-myres-charcoal">Total On-Site Orders (Coffee, Snacks, etc.) in ₱</label>
                            <input
                                id="owner-consumable-spend"
                                type="number"
                                min="0"
                                step="1"
                                wire:model="consumableActualSpend"
                                placeholder="e.g. 450"
                                class="mt-1 min-h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 font-mono text-base font-bold text-myres-ink focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('consumableActualSpend') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="rounded-[18px] border border-myres-border bg-myres-cream p-4 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-myres-muted">Total Orders / Spend</span>
                                <span class="font-mono font-bold text-myres-ink tabular-nums" x-text="'₱' + parsedSpend.toLocaleString('en-PH', { maximumFractionDigits: 2 })">₱0</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-myres-muted">Less Reservation Consumable Paid</span>
                                <span class="font-mono font-bold text-slot-available-fg tabular-nums">−₱{{ number_format((float) $consumableCreditAmount, 0) }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-myres-border pt-2">
                                <span class="font-bold text-myres-ink">Remaining Balance Customer Pays</span>
                                <span class="font-mono text-lg font-bold text-myres-accent tabular-nums" x-text="'₱' + balanceDue.toLocaleString('en-PH', { maximumFractionDigits: 2 })">₱0</span>
                            </div>
                            <p x-show="parsedSpend > 0 && creditLeft > 0" x-cloak class="text-[11px] font-semibold text-slot-available-fg">
                                Fully covered by reservation consumable · <strong x-text="'₱' + creditLeft.toLocaleString('en-PH', { maximumFractionDigits: 2 })"></strong> unused credit remaining.
                            </p>
                        </div>

                        <div>
                            <label for="owner-consumable-notes" class="block text-xs font-bold text-myres-charcoal">Order Notes (Optional)</label>
                            <input
                                id="owner-consumable-notes"
                                type="text"
                                wire:model="consumableNotes"
                                placeholder="e.g. 2 Iced Spanish Latte, 1 Pasta"
                                class="mt-1 min-h-11 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-xs text-myres-charcoal"
                            >
                        </div>

                        <div class="flex flex-wrap gap-2.5 pt-1">
                            <x-myres.button type="button" variant="ghost" wire:click="closeConsumableModal" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="button" variant="secondary" wire:click="saveConsumableSpend(false)" class="flex-1">Save Bill</x-myres.button>
                            <x-myres.button type="button" variant="primary" wire:click="saveConsumableSpend(true)" class="w-full">Save &amp; Mark Balance Paid</x-myres.button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Owner Past-Due Grace Period & Pre-Expiry Settlement Pop-Up Modal --}}
        @if ($showBillingWarningModal && $canManageBusiness && ($isPastDueGrace || $isExpiringSoon))
            <div
                class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
                wire:click.self="dismissBillingWarningModal"
            >
                <div
                    class="myres-sheet-enter max-h-[92dvh] w-full {{ $showModalRenewalForm ? 'max-w-xl' : 'max-w-lg' }} overflow-y-auto rounded-t-[28px] border {{ $isPastDueGrace ? 'border-slot-danger-fg/40' : 'border-slot-waitlist-border' }} bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-[28px] sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="owner-billing-warning-title"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3.5">
                            <div
                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $isPastDueGrace ? 'bg-slot-danger-bg text-slot-danger-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}"
                                aria-hidden="true"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 9v4m0 4h.01" />
                                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold tracking-wider uppercase {{ $isPastDueGrace ? 'bg-slot-danger-bg text-slot-danger-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}">
                                    {{ $isPastDueGrace ? 'Past Due · 5-Day Grace Period' : 'Renewal Warning' }}
                                </span>
                                <h3 id="owner-billing-warning-title" class="font-display mt-1.5 text-xl font-bold tracking-tight text-myres-ink">
                                    {{ $isPastDueGrace ? 'Payment Overdue — Please Settle Payment' : 'Subscription Expiring Soon — Please Settle Payment' }}
                                </h3>
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="dismissBillingWarningModal"
                            class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-muted transition hover:border-myres-accent hover:text-myres-ink"
                            aria-label="Dismiss payment warning"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-myres-charcoal">
                        @if ($isPastDueGrace)
                            <strong class="font-semibold text-myres-ink">{{ $business->name }}</strong> is past due (Day <strong class="font-mono text-slot-danger-fg">{{ $daysOverdue }}</strong> of {{ \App\Models\Business::SUBSCRIPTION_GRACE_DAYS }}). Your workspace and online bookings stay active during your grace window, but access will pause automatically if payment is not settled by <strong class="font-mono text-slot-danger-fg">{{ $graceCutoffLabel }}</strong>.
                        @else
                            <strong class="font-semibold text-myres-ink">{{ $business->name }}</strong>'s {{ $business->subscription_status->label() }} window ends on <strong class="font-mono text-myres-ink">{{ $renewalExpiryLabel }}</strong> ({{ max(1, (int) ($daysUntilExpiry ?? 1)) }} {{ max(1, (int) ($daysUntilExpiry ?? 1)) === 1 ? 'day' : 'days' }} remaining). Please settle your ₱700/month renewal to avoid any interruption.
                        @endif
                    </p>

                    <dl class="mt-4 grid grid-cols-1 gap-2.5 rounded-[18px] border border-myres-border bg-myres-subtle p-4 text-xs sm:grid-cols-3">
                        <div>
                            <dt class="text-myres-muted">{{ $isPastDueGrace ? 'Grace Remaining' : 'Time Remaining' }}</dt>
                            <dd class="mt-0.5 font-mono font-bold tabular-nums {{ $isPastDueGrace ? 'text-slot-danger-fg' : 'text-slot-waitlist-fg' }}">
                                @if ($isPastDueGrace)
                                    {{ $graceDaysRemaining }} {{ $graceDaysRemaining === 1 ? 'Day' : 'Days' }} Left
                                @else
                                    {{ max(1, (int) ($daysUntilExpiry ?? 1)) }} {{ max(1, (int) ($daysUntilExpiry ?? 1)) === 1 ? 'Day' : 'Days' }} Left
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-myres-muted">{{ $isPastDueGrace ? 'Suspension Cutoff' : 'Renewal Due Date' }}</dt>
                            <dd class="mt-0.5 font-mono font-bold text-myres-ink tabular-nums">
                                {{ $isPastDueGrace ? $graceCutoffLabel : $renewalExpiryLabel }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-myres-muted">Flat Monthly Plan</dt>
                            <dd class="mt-0.5 font-mono font-bold text-myres-accent tabular-nums">₱700 / mo · 0% Cut</dd>
                        </div>
                    </dl>

                    @if ($showModalRenewalForm)
                        <div class="mt-4 rounded-[20px] border border-myres-border bg-myres-surface p-4">
                            <livewire:owner.subscription-renewal-form :business="$business" :compact="true" :wire:key="'owner-modal-renewal-'.$business->id" />
                        </div>

                        <div class="mt-4 flex justify-end">
                            <button
                                type="button"
                                wire:click="dismissBillingWarningModal"
                                class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle px-5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-ink"
                            >
                                Close
                            </button>
                        </div>
                    @else
                        <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                            <button
                                type="button"
                                wire:click="openModalRenewalForm"
                                class="min-h-11 flex-1 cursor-pointer rounded-[12px] px-4 text-xs font-bold text-white transition {{ $isPastDueGrace ? 'bg-slot-danger-fg hover:opacity-90' : 'bg-myres-accent hover:bg-myres-accent-hover' }}"
                            >
                                Settle Payment / Upload Proof
                            </button>
                            <button
                                type="button"
                                wire:click="dismissBillingWarningModal"
                                class="min-h-11 cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-ink"
                            >
                                Remind Me Later
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        @if ($showExtendStayModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeExtendStayModal">
                <div class="myres-sheet-enter w-full max-w-md rounded-t-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-float)] sm:rounded-3xl" role="dialog" aria-modal="true">
                    <h3 class="text-lg font-bold text-myres-ink">Extend Stay</h3>
                    <p class="mt-1 text-xs text-myres-muted">{{ $extendBookingLabel }}</p>
                    @if ($extendStayError)
                        <div role="alert" class="mt-3 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3 py-2 text-xs font-semibold text-slot-danger-fg">{{ $extendStayError }}</div>
                    @endif
                    <form wire:submit="submitExtendStay" class="mt-4 space-y-4">
                        <div>
                            <label for="extend-units" class="block text-xs font-semibold text-myres-charcoal">
                                Additional {{ $extendBookingMode === 'per_month' ? 'Months' : 'Nights' }}
                            </label>
                            <input id="extend-units" type="number" min="1" max="{{ $extendBookingMode === 'per_month' ? 12 : 30 }}" wire:model="extendUnits" required class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-bold text-myres-ink">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="closeExtendStayModal" class="min-h-11 cursor-pointer rounded-xl border border-myres-border px-4 text-xs font-bold text-myres-charcoal">Cancel</button>
                            <button type="submit" class="min-h-11 cursor-pointer rounded-xl bg-myres-accent px-5 text-xs font-bold text-white hover:bg-myres-accent-hover">Confirm Extension</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if ($showWalkInStayModal)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeWalkInStayModal">
                <div class="myres-sheet-enter w-full max-w-md rounded-t-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-float)] sm:rounded-3xl" role="dialog" aria-modal="true">
                    <h3 class="text-lg font-bold text-myres-ink">1-Tap Walk-In Stay Block</h3>
                    <p class="mt-1 text-xs text-myres-muted">Lock a room immediately for an on-site guest.</p>
                    @if ($walkInStayError)
                        <div role="alert" class="mt-3 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3 py-2 text-xs font-semibold text-slot-danger-fg">{{ $walkInStayError }}</div>
                    @endif
                    <form wire:submit="submitWalkInStay" class="mt-4 space-y-3">
                        <div>
                            <label for="wi-unit" class="block text-xs font-semibold text-myres-charcoal">{{ $business->unit_label }}</label>
                            <select id="wi-unit" wire:model.live="walkInStayUnitId" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm font-semibold">
                                @foreach ($walkInStayUnits as $wUnit)
                                    <option value="{{ $wUnit->id }}">{{ $wUnit->name }}@if ($wUnit->roomTypeBadge()) · {{ $wUnit->roomTypeBadge() }}@endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="wi-mode" class="block text-xs font-semibold text-myres-charcoal">Stay Mode</label>
                            <select id="wi-mode" wire:model.live="walkInStayMode" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm font-semibold">
                                <option value="short_time">Short-Time Package</option>
                                <option value="per_day">Per Day / Night</option>
                                <option value="per_month">Monthly</option>
                            </select>
                        </div>
                        @if ($walkInStayMode === 'short_time')
                            @php $selectedWiUnit = $walkInStayUnits->firstWhere('id', (int) $walkInStayUnitId); @endphp
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold text-myres-charcoal">Date</label>
                                    <input type="date" wire:model="walkInStayStartDate" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-myres-charcoal">Start Time</label>
                                    <input type="time" wire:model="walkInStayStartTime" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-myres-charcoal">Package</label>
                                <select wire:model="walkInStayPackageId" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold">
                                    <option value="">Select package...</option>
                                    @foreach ($selectedWiUnit?->activeRatePackages ?? [] as $wPkg)
                                        <option value="{{ $wPkg->id }}">{{ $wPkg->label }} ({{ $wPkg->formattedPrice() }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($walkInStayMode === 'per_day')
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold text-myres-charcoal">Check-In</label>
                                    <input type="date" wire:model="walkInStayStartDate" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-myres-charcoal">Check-Out</label>
                                    <input type="date" wire:model="walkInStayEndDate" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs">
                                </div>
                            </div>
                        @else
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-semibold text-myres-charcoal">Move-In Date</label>
                                    <input type="date" wire:model="walkInStayStartDate" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-myres-charcoal">Months</label>
                                    <input type="number" min="1" max="12" wire:model="walkInStayMonths" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs font-bold">
                                </div>
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-semibold text-myres-charcoal">Guest Name / Note (Optional)</label>
                            <input type="text" wire:model="walkInStayGuestLabel" placeholder="Walk-In Guest" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeWalkInStayModal" class="min-h-11 cursor-pointer rounded-xl border border-myres-border px-4 text-xs font-bold text-myres-charcoal">Cancel</button>
                            <button type="submit" class="min-h-11 cursor-pointer rounded-xl bg-myres-accent px-5 text-xs font-bold text-white hover:bg-myres-accent-hover">Lock Walk-In Stay</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
