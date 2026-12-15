<div
    wire:poll.8s
    x-on:keydown.escape.window="$wire.closeRescheduleModal(); $wire.closeDisapproveModal(); $wire.closeRefundModal(); $wire.closeProofModal(); $wire.closeDeclineModal();"
>
    <section class="mx-auto max-w-[1440px] px-4 py-6 pb-20 sm:px-6 lg:px-8">
        {{-- Pre-Expiry Subscription Reminder Banner --}}
        @if ($isExpiringSoon)
            <div role="status" class="mb-5 overflow-hidden rounded-[22px] border border-slot-waitlist-border bg-slot-waitlist-bg/70 shadow-[var(--shadow-rally-card)]">
                <div class="flex flex-col justify-between gap-3 px-5 py-4 sm:flex-row sm:items-center">
                    <div>
                        <div class="font-mono text-xs font-bold tracking-wider text-slot-waitlist-fg uppercase">
                            Subscription Renewal Reminder · {{ max(1, (int) ($daysUntilExpiry ?? 1)) }} {{ max(1, (int) ($daysUntilExpiry ?? 1)) === 1 ? 'Day' : 'Days' }} Left
                        </div>
                        <p class="mt-0.5 text-xs text-rally-charcoal">
                            Your {{ $business->subscription_status->label() }} window ends on <strong class="font-mono text-rally-ink">{{ $renewalExpiryLabel }}</strong>. Submit your ₱700 GCash / GoTyme / MariBank proof (<span class="font-mono font-bold">09224689057</span>) before cutoff so online bookings stay uninterrupted.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="toggleRenewalForm"
                        class="min-h-11 shrink-0 cursor-pointer rounded-[12px] bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover"
                    >
                        {{ $showRenewalForm ? 'Hide Proof Form' : 'Upload Renewal Proof' }}
                    </button>
                </div>

                @if ($showRenewalForm)
                    <div class="border-t border-slot-waitlist-border/40 bg-rally-surface p-5">
                        <livewire:owner.subscription-renewal-form :business="$business" :compact="true" />
                    </div>
                @endif
            </div>
        @endif

        {{-- Operational Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-2xl font-bold tracking-[-0.025em] text-rally-ink sm:text-3xl">
                        Today's {{ $business->unit_label }} Agenda
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rally-border bg-rally-surface px-3 py-1 font-mono text-[11px] font-semibold text-slot-available-fg">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-slot-available-border"></span>
                        Live 8s Sync
                    </span>
                </div>
                <p class="mt-1 text-sm text-rally-muted">
                    <strong class="font-semibold text-rally-ink">{{ $business->name }}</strong>
                    · {{ $business->auto_confirm_bookings ? 'Instant Auto-Confirm' : "Manual QR Verification ({$business->payment_hold_minutes}m hold)" }}
                    · {{ $business->formattedOperatingHours() }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                <a
                    href="{{ route('businesses.show', ['business' => $business->slug, 'date' => $date]) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-[12px] border border-rally-border bg-rally-surface px-3 text-xs font-bold text-rally-charcoal transition hover:border-rally-accent hover:text-rally-accent sm:px-3.5"
                >
                    <span class="truncate">Public Storefront</span>
                    <span aria-hidden="true">↗</span>
                </a>
                @if ($canCheckIn)
                    <x-rally.button :href="route('owner.check-in')" variant="secondary" :arrow="true" class="justify-between sm:shrink-0">
                        <span class="truncate">Scan QR Check-In</span>
                    </x-rally.button>
                @endif
            </div>
        </div>

        {{-- Velvet Slate Navy Daily Command KPI Strip --}}
        <dl data-reveal class="mt-5 grid grid-cols-2 overflow-hidden rounded-[22px] border border-white/10 bg-rally-ink-deep text-white shadow-[var(--shadow-rally-card)] lg:grid-cols-4">
            <div class="min-w-0 p-3.5 sm:p-5">
                <dt class="text-xs font-medium text-rally-on-dark-muted">Open Slots</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-rally-accent-light tabular-nums sm:text-3xl">
                    {{ $totalOpenSlots }}
                </dd>
                <dd class="mt-0.5 text-[11px] text-rally-on-dark-muted tabular-nums">
                    Across {{ count($units) }} {{ count($units) === 1 ? strtolower($business->unit_label) : strtolower($business->unitLabelPlural()) }}
                </dd>
            </div>

            <div class="min-w-0 border-l border-white/10 p-3.5 sm:p-5">
                <dt class="text-xs font-medium text-rally-on-dark-muted">Booked &amp; Checked In</dt>
                <dd class="font-display mt-1 text-2xl font-bold text-white tabular-nums sm:text-3xl">
                    {{ $bookedCount }}
                </dd>
                <dd class="mt-0.5 text-[11px] text-rally-on-dark-muted tabular-nums">
                    {{ $checkedInCount }} checked in · {{ count($awaitingCheckIn) }} awaiting arrival
                </dd>
            </div>

            <div class="min-w-0 border-t border-white/10 p-3.5 sm:p-5 lg:border-t-0 lg:border-l">
                <dt class="text-xs font-medium text-rally-on-dark-muted">Needs Attention</dt>
                <dd class="font-display mt-1 text-2xl font-bold tabular-nums sm:text-3xl {{ $attentionTotal > 0 ? 'text-amber-300' : 'text-white' }}">
                    {{ $attentionTotal }}
                </dd>
                <dd class="mt-0.5 text-[11px] text-rally-on-dark-muted tabular-nums">
                    @if ($canManageBusiness)
                        {{ $canVerifyQrPayments ? count($pendingVerifications).' QR hold · ' : '' }}{{ $pendingRefundRequests->count() }} refund
                    @else
                        {{ $canVerifyQrPayments ? count($pendingVerifications).' QR hold · ' : '' }}{{ count($promotableQueues) }} queue · {{ count($awaitingCheckIn) }} check-in
                    @endif
                </dd>
            </div>

            <div class="min-w-0 border-t border-l border-white/10 p-3.5 sm:p-5 lg:border-t-0">
                <dt class="text-xs font-medium text-rally-on-dark-muted">Walk-Ins &amp; Queue</dt>
                <dd class="font-display mt-1 flex flex-wrap items-baseline gap-x-1.5 text-2xl font-bold text-white tabular-nums sm:text-3xl">
                    <span>{{ $walkInCount }}</span>
                    <span class="font-mono text-xs font-semibold text-rally-on-dark-muted sm:text-sm">walk-in</span>
                </dd>
                <dd class="mt-0.5 text-[11px] text-rally-on-dark-muted tabular-nums">
                    {{ $queueCount }} waiting in slot queues
                </dd>
            </div>
        </dl>

        {{-- Unified Schedule Control Bar (Date Picker + Quick Day Pills + View Mode + Resource Pills) --}}
        <div class="mt-5 rounded-[22px] border border-rally-border bg-rally-surface p-3.5 shadow-[var(--shadow-rally-card)] sm:p-4">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                {{-- Date Stepper + Calendar Date Picker + Quick Today/Tomorrow --}}
                <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="flex w-full items-center gap-1 sm:inline-flex sm:w-auto">
                        <button
                            type="button"
                            wire:click="previousDate"
                            @disabled(! $canGoPrevious)
                            aria-label="Previous date"
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-rally-border bg-rally-subtle text-rally-ink transition hover:border-rally-accent hover:text-rally-accent disabled:cursor-not-allowed disabled:opacity-40 sm:w-10"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.5 5l-5 5 5 5"/></svg>
                        </button>

                        <div class="relative min-w-0 flex-1 sm:flex-none">
                            <label for="owner-agenda-date" class="sr-only">Choose agenda date</label>
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                                class="h-11 w-full cursor-pointer rounded-[12px] border border-rally-border bg-rally-subtle pl-9 pr-3 font-mono text-xs font-bold text-rally-ink tabular-nums [&::-webkit-calendar-picker-indicator]:hidden transition hover:border-rally-accent focus:border-rally-accent focus:bg-rally-surface focus:outline-none sm:w-auto dark:[color-scheme:dark]"
                            >
                        </div>

                        <button
                            type="button"
                            wire:click="nextDate"
                            @disabled(! $canGoNext)
                            aria-label="Next date"
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-rally-border bg-rally-subtle text-rally-ink transition hover:border-rally-accent hover:text-rally-accent disabled:cursor-not-allowed disabled:opacity-40 sm:w-10"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.5 5l5 5-5 5"/></svg>
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-1.5 sm:flex sm:items-center">
                        <button
                            type="button"
                            wire:click="selectDate('{{ $todayDate }}')"
                            class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs font-bold transition {{ $date === $todayDate ? 'bg-rally-ink text-white dark:bg-rally-accent' : 'border border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent hover:text-rally-accent' }}"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            wire:click="selectDate('{{ $tomorrowDate }}')"
                            class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs font-bold transition {{ $date === $tomorrowDate ? 'bg-rally-ink text-white dark:bg-rally-accent' : 'border border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent hover:text-rally-accent' }}"
                        >
                            Tomorrow
                        </button>
                    </div>
                </div>

                {{-- Integrated View Switcher (Replaces Obtrusive Floating Bottom Dock) --}}
                <div class="grid w-full grid-cols-2 items-center gap-1 rounded-[14px] border border-rally-border bg-rally-subtle p-1 sm:inline-flex sm:w-fit" role="tablist" aria-label="Switch agenda view">
                    <button
                        type="button"
                        role="tab"
                        wire:click="setViewMode('grid')"
                        aria-selected="{{ $viewMode === 'grid' ? 'true' : 'false' }}"
                        class="min-h-10 cursor-pointer truncate rounded-[10px] px-3 text-xs font-bold transition sm:px-3.5 {{ $viewMode === 'grid' ? 'bg-rally-surface text-rally-ink shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:text-rally-ink' }}"
                    >
                        Single {{ $business->unit_label }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        wire:click="setViewMode('timeline')"
                        aria-selected="{{ $viewMode === 'timeline' ? 'true' : 'false' }}"
                        class="min-h-10 cursor-pointer truncate rounded-[10px] px-3 text-xs font-bold transition sm:px-3.5 {{ $viewMode === 'timeline' ? 'bg-rally-surface text-rally-ink shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:text-rally-ink' }}"
                    >
                        All-{{ $business->unitLabelPlural() }} Timeline
                    </button>
                </div>
            </div>

            {{-- Single Compact Resource Selector Strip (Replaces Duplicate Status Strip + Tabs) --}}
            @if ($viewMode === 'grid' && count($units) > 0)
                <div class="mt-3.5 border-t border-rally-border pt-3.5">
                    <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-0.5" role="tablist" aria-label="Select {{ strtolower($business->unit_label) }}">
                        @foreach ($units as $unit)
                            @php $isSelectedUnit = ($activeUnit['id'] ?? null) === $unit['id']; @endphp
                            <button
                                type="button"
                                role="tab"
                                wire:key="owner-unit-pill-{{ $unit['id'] }}"
                                wire:click="selectUnit({{ $unit['id'] }})"
                                aria-selected="{{ $isSelectedUnit ? 'true' : 'false' }}"
                                class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2.5 rounded-[12px] border px-3.5 text-xs transition {{ $isSelectedUnit ? 'border-rally-accent bg-rally-accent font-bold text-white shadow-xs' : 'border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-accent/50 hover:text-rally-ink' }}"
                            >
                                <span class="h-2 w-2 rounded-full {{ $isSelectedUnit ? 'bg-rally-accent-light' : ($unit['open_count'] > 0 ? 'bg-slot-available-border' : 'bg-slot-waitlist-border') }}"></span>
                                <span>{{ $unit['name'] }}</span>
                                <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold tabular-nums {{ $isSelectedUnit ? 'bg-white/18 text-white' : 'bg-rally-surface text-rally-muted ring-1 ring-rally-border' }}">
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
                        <div class="overflow-hidden rounded-[24px] border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
                            {{-- Unit Board Header + Quick Time-Block Jumps --}}
                            <div class="border-b border-rally-border bg-rally-subtle/75 px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="font-display text-lg font-bold text-rally-ink">{{ $activeUnit['name'] }}</h2>
                                            <span class="rounded-full bg-rally-surface px-2.5 py-0.5 font-mono text-[11px] font-bold text-rally-charcoal ring-1 ring-rally-border tabular-nums">
                                                {{ $activeUnit['formatted_rate'] }}
                                            </span>
                                            <span class="rounded-full px-2.5 py-0.5 font-mono text-[11px] font-bold tabular-nums {{ $activeUnit['open_count'] > 0 ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}">
                                                {{ $activeUnit['open_count'] }} open
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-rally-muted">
                                            {{ $selectedDateLabel }}@if ($activeUnit['description']) · {{ $activeUnit['description'] }}@endif · Tap any slot tile to act
                                        </p>
                                    </div>

                                    @if ($passedSlotCount > 0)
                                        <button
                                            type="button"
                                            wire:click="toggleHidePassedSlots"
                                            class="min-h-10 cursor-pointer rounded-full border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-charcoal transition hover:border-rally-accent hover:text-rally-accent"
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
                                            class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-full px-3 text-[11px] font-bold transition {{ $periodFilter === $pKey ? 'bg-rally-ink text-white dark:bg-rally-accent' : 'border border-rally-border bg-rally-surface text-rally-charcoal hover:border-rally-accent hover:text-rally-accent' }}"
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
                                                $isPast = (bool) ($slot['is_past'] ?? false);
                                                $isSelected = $inspectedSlotKey === $slot['key'];
                                                $isPassedOpen = $slot['status'] === 'available' && $isPast;

                                                $tileClasses = match (true) {
                                                    $isSelected => 'border-rally-accent bg-rally-accent-soft ring-2 ring-rally-accent/40',
                                                    $isPassedOpen => 'border-rally-border/70 bg-rally-subtle/45 opacity-60',
                                                    $slot['status'] === 'available' && $slot['waitlist_count'] > 0 => 'border-slot-waitlist-border bg-slot-waitlist-bg/60 hover:border-rally-accent',
                                                    $slot['status'] === 'available' => 'border-slot-available-border/45 bg-slot-available-bg/55 hover:border-slot-available-border',
                                                    $slot['status'] === 'group_session' => 'border-rally-accent/45 bg-rally-accent-soft/75 hover:border-rally-accent',
                                                    $slot['status'] === 'walk_in_blocked' => 'border-rally-border bg-slot-blocked-bg/85 hover:border-rally-accent',
                                                    $slot['status'] === 'pending_verification' => 'border-slot-waitlist-border bg-slot-waitlist-bg/70 hover:border-rally-accent',
                                                    $ab && $ab['status'] === 'checked_in' => 'border-slot-checked-fg/35 bg-slot-checked-bg/75 hover:border-rally-accent',
                                                    default => 'border-rally-accent/35 bg-rally-surface hover:border-rally-accent',
                                                };
                                            @endphp
                                            <button
                                                type="button"
                                                wire:key="agenda-slot-{{ $slot['key'] }}"
                                                wire:click="inspectSlot('{{ $slot['key'] }}')"
                                                @disabled($isPassedOpen)
                                                class="rally-slot-tile flex min-h-24 cursor-pointer flex-col justify-between rounded-[16px] border p-3 text-left disabled:cursor-not-allowed"
                                                x-bind:class="''"
                                                @class([$tileClasses])
                                            >
                                                <div class="flex items-start justify-between gap-1.5">
                                                    <span class="font-mono text-xs font-bold text-rally-ink tabular-nums">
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
                                                        <span class="rounded-full bg-rally-surface px-2 py-0.5 text-[10px] font-bold text-slot-blocked-fg ring-1 ring-rally-border">Walk-In</span>
                                                    @elseif ($slot['status'] === 'group_session')
                                                        <span class="rounded-full bg-rally-accent px-2 py-0.5 text-[10px] font-bold text-white">Session</span>
                                                    @elseif ($ab && $ab['status'] === 'checked_in')
                                                        <span class="rounded-full bg-slot-checked-bg px-2 py-0.5 text-[10px] font-bold text-slot-checked-fg">Checked In</span>
                                                    @else
                                                        <span class="rounded-full bg-slot-available-bg px-2 py-0.5 text-[10px] font-bold text-slot-available-fg">Booked</span>
                                                    @endif
                                                </div>

                                                <div class="mt-2 min-w-0">
                                                    @if ($isPassedOpen)
                                                        <div class="truncate text-[11px] font-medium text-rally-muted">Window elapsed</div>
                                                    @elseif ($slot['status'] === 'available' && $slot['waitlist_count'] > 0)
                                                        <div class="truncate text-xs font-bold text-rally-ink">#1 {{ $slot['waitlist'][0]['customer_name'] }}</div>
                                                        <div class="mt-0.5 text-[10px] font-semibold text-slot-waitlist-fg">Ready to promote</div>
                                                    @elseif ($slot['status'] === 'available')
                                                        <div class="text-xs font-bold text-slot-available-fg">Available</div>
                                                        <div class="mt-0.5 font-mono text-[10px] text-rally-muted tabular-nums">{{ $slot['formatted_rate'] }}</div>
                                                    @elseif ($ab)
                                                        <div class="truncate text-xs font-bold text-rally-ink">{{ $ab['customer_name'] }}</div>
                                                        <div class="mt-0.5 flex items-center justify-between gap-1 font-mono text-[10px] text-rally-muted">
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
                                        <div class="rally-panel-enter mt-4 rounded-[20px] border border-rally-accent/45 bg-rally-cream/75 p-4 sm:p-5" role="region" aria-label="Selected slot actions">
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-mono text-xs font-bold text-rally-accent tabular-nums">
                                                            {{ $inspectedSlot['start_label'] }} – {{ $inspectedSlot['end_label'] }}
                                                        </span>
                                                        <span class="font-mono text-xs font-semibold text-rally-muted tabular-nums">{{ $inspectedSlot['formatted_rate'] }}</span>
                                                    </div>
                                                    @if ($iab)
                                                        <h3 class="font-display mt-1 text-base font-bold text-rally-ink">{{ $iab['customer_name'] }}</h3>
                                                        <p class="mt-0.5 font-mono text-[11px] text-rally-muted">
                                                            {{ $iab['booking_code'] }} · {{ $iab['phone'] }}
                                                            @if ($iab['payment_reference_number'])
                                                                · Ref: <strong class="text-rally-ink">{{ $iab['payment_reference_number'] }}</strong>
                                                            @endif
                                                        </p>
                                                    @elseif ($inspectedSlot['waitlist_count'] > 0)
                                                        <h3 class="font-display mt-1 text-base font-bold text-rally-ink">
                                                            Open Slot · {{ $inspectedSlot['waitlist_count'] }} in Waitlist
                                                        </h3>
                                                        <p class="mt-0.5 text-xs text-rally-charcoal">
                                                            Next in queue: <strong>#1 {{ $inspectedSlot['waitlist'][0]['customer_name'] }}</strong> (<span class="font-mono">{{ $inspectedSlot['waitlist'][0]['phone'] }}</span>)
                                                        </p>
                                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                                            <a href="tel:{{ $inspectedSlot['waitlist'][0]['phone'] }}" class="inline-flex min-h-8 items-center rounded-lg border border-rally-border bg-rally-surface px-2.5 text-[11px] font-bold text-rally-ink hover:border-rally-accent">Call #1</a>
                                                            <a href="sms:{{ $inspectedSlot['waitlist'][0]['phone'] }}" class="inline-flex min-h-8 items-center rounded-lg border border-rally-border bg-rally-surface px-2.5 text-[11px] font-bold text-rally-ink hover:border-rally-accent">SMS #1</a>
                                                        </div>
                                                    @else
                                                        <h3 class="font-display mt-1 text-base font-bold text-slot-available-fg">Open &amp; Available</h3>
                                                        <p class="mt-0.5 text-xs text-rally-muted">Lock this slot for a physical walk-in guest with 1 tap.</p>
                                                    @endif
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="closeSlotDrawer"
                                                    class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-surface text-rally-muted hover:border-rally-accent hover:text-rally-ink"
                                                    aria-label="Close slot actions"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                                                </button>
                                            </div>

                                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                                @if ($inspectedSlot['status'] === 'available')
                                                    @if ($inspectedSlot['waitlist_count'] > 0 && $canManageWaitlists)
                                                        <button type="button" wire:click="promoteWaitlist({{ $activeUnit['id'] }}, '{{ $inspectedSlot['start_time'] }}')" class="min-h-11 cursor-pointer rounded-[12px] bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover">
                                                            Promote #1 {{ $inspectedSlot['waitlist'][0]['customer_name'] }}
                                                        </button>
                                                    @endif
                                                    @if ($canManageWalkIns)
                                                        <button type="button" wire:click="blockWalkIn({{ $activeUnit['id'] }}, '{{ $inspectedSlot['start_time'] }}')" class="min-h-11 cursor-pointer rounded-[12px] bg-rally-ink px-4 text-xs font-bold text-white transition hover:opacity-90 dark:bg-rally-accent dark:hover:bg-rally-accent-hover">
                                                            + Walk-In Block
                                                        </button>
                                                    @endif
                                                @elseif ($inspectedSlot['status'] === 'walk_in_blocked' && $iab && $canManageWalkIns)
                                                    <button type="button" wire:click="unblockWalkIn({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-rally-border bg-rally-surface px-4 text-xs font-bold text-rally-ink hover:border-rally-accent hover:text-rally-accent">
                                                        Unblock Walk-In
                                                    </button>
                                                @elseif ($inspectedSlot['status'] === 'group_session' && $iab && $iab['group_session_id'] && $canHostOpenPlay)
                                                    <a href="{{ route('owner.sessions.show', ['session' => $iab['group_session_id']]) }}" class="inline-flex min-h-11 items-center rounded-[12px] bg-rally-accent px-4 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                                        Open Host Console →
                                                    </a>
                                                @elseif ($inspectedSlot['status'] === 'pending_verification' && $iab)
                                                    @if ($canVerifyQrPayments)
                                                        @if ($iab['has_payment_proof'])
                                                            <div class="mb-3 w-full rounded-2xl border border-rally-border bg-rally-surface p-2.5">
                                                                <div class="mb-1.5 flex items-center justify-between gap-2 text-[11px]">
                                                                    <span class="font-bold text-rally-ink">Uploaded Payment Screenshot</span>
                                                                    <button type="button" wire:click="openProofModal({{ $iab['id'] }})" class="cursor-pointer font-bold text-rally-accent hover:underline">
                                                                        Tap to Zoom / Inspect
                                                                    </button>
                                                                </div>
                                                                <button type="button" wire:click="openProofModal({{ $iab['id'] }})" class="block w-full cursor-zoom-in overflow-hidden rounded-xl border border-rally-border bg-rally-ink-deep/90">
                                                                    <img
                                                                        src="{{ route('owner.bookings.payment-proof', ['booking' => $iab['id']]) }}"
                                                                        alt="Payment screenshot for {{ $iab['booking_code'] }}"
                                                                        class="mx-auto max-h-56 w-full object-contain"
                                                                    >
                                                                </button>
                                                            </div>
                                                        @endif
                                                        <button type="button" wire:click="approvePayment({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] bg-rally-accent px-4 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                                            APPROVE
                                                        </button>
                                                        <button type="button" wire:click="openDeclineModal({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-rally-surface px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                                            DECLINE
                                                        </button>
                                                    @else
                                                        <span class="rounded-full bg-slot-waitlist-bg px-3 py-1.5 font-mono text-[11px] font-semibold text-slot-waitlist-fg">Awaiting Owner Verification</span>
                                                    @endif
                                                @elseif ($iab)
                                                    @if ($iab['status'] !== 'checked_in')
                                                        @if ($canCheckIn)
                                                            <button type="button" wire:click="checkInBooking({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] bg-rally-accent px-4 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                                                Check In Guest
                                                            </button>
                                                        @endif
                                                        @if ($canReschedule)
                                                            <button type="button" wire:click="openRescheduleModal({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-charcoal hover:border-rally-accent hover:text-rally-accent">
                                                                Reschedule
                                                            </button>
                                                        @endif
                                                        @if ($canManageBusiness)
                                                            <button type="button" wire:click="openDisapproveModal({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-rally-surface px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                                                Disapprove
                                                            </button>
                                                        @endif
                                                    @endif
                                                    @if ($canMarkNoShow)
                                                        <button type="button" wire:click="markNoShow({{ $iab['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-fg hover:text-white">
                                                            Mark No-Show
                                                        </button>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @else
                                    <div class="px-5 py-10 text-center">
                                        <p class="font-display text-sm font-bold text-rally-ink">No slots in this time block</p>
                                        <p class="mt-1 text-xs text-rally-muted">Switch to All Day, show passed slots, or view Tomorrow.</p>
                                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                                            @if ($periodFilter !== 'all')
                                                <button type="button" wire:click="setPeriodFilter('all')" class="min-h-11 cursor-pointer rounded-[12px] border border-rally-border bg-rally-subtle px-4 text-xs font-bold text-rally-ink hover:border-rally-accent">
                                                    Show All Day
                                                </button>
                                            @endif
                                            @if ($hidePassedSlots)
                                                <button type="button" wire:click="toggleHidePassedSlots" class="min-h-11 cursor-pointer rounded-[12px] border border-rally-border bg-rally-subtle px-4 text-xs font-bold text-rally-ink hover:border-rally-accent">
                                                    Show Passed Slots
                                                </button>
                                            @endif
                                            <button type="button" wire:click="selectDate('{{ $tomorrowDate }}')" class="min-h-11 cursor-pointer rounded-[12px] bg-rally-accent px-4 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                                View Tomorrow →
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="rounded-[24px] border border-dashed border-rally-border bg-rally-surface p-10 text-center">
                            <p class="font-display text-base font-bold text-rally-ink">No active {{ strtolower($business->unitLabelPlural()) }} configured</p>
                            <p class="mt-1 text-xs text-rally-muted">Add or activate a {{ strtolower($business->unit_label) }} in Settings to begin tracking bookings.</p>
                        </div>
                    @endif
                @else
                    {{-- Multi-Unit Side-by-Side Live Timeline Matrix --}}
                    <div class="overflow-hidden rounded-[24px] border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-rally-border bg-rally-subtle/75 px-5 py-4">
                            <div>
                                <h2 class="font-display text-lg font-bold text-rally-ink">All-{{ $business->unitLabelPlural() }} Timeline</h2>
                                <p class="text-xs text-rally-muted">{{ $selectedDateLabel }} · Side-by-side hourly view across all {{ count($units) }} resources</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[580px] border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-rally-border bg-rally-subtle text-rally-ink">
                                        <th class="w-28 px-4 py-3 font-mono text-[11px] font-bold uppercase text-rally-muted">Time</th>
                                        @foreach ($units as $u)
                                            <th class="border-l border-rally-border px-3 py-3">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-display font-bold text-rally-ink">{{ $u['name'] }}</span>
                                                    <span class="rounded-full bg-slot-available-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-available-fg tabular-nums">{{ $u['open_count'] }}</span>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rally-border">
                                    @foreach ($matrix['times'] as $t)
                                        <tr>
                                            <td class="px-4 py-2.5 font-mono font-bold text-rally-muted tabular-nums">{{ $t['start_label'] }}</td>
                                            @foreach ($units as $u)
                                                @php
                                                    $s = $u['slots'][$t['start_time']] ?? null;
                                                    $isPastCell = (bool) ($s['is_past'] ?? false);
                                                @endphp
                                                <td class="border-l border-rally-border p-2">
                                                    @if ($s && $s['status'] === 'available' && $isPastCell)
                                                        <div class="flex min-h-11 items-center rounded-[10px] bg-rally-subtle/50 px-3 text-[11px] text-rally-muted opacity-60">
                                                            Passed
                                                        </div>
                                                    @elseif ($s && $s['status'] === 'available')
                                                        @if ($canManageWalkIns)
                                                            <button type="button" wire:click="blockWalkIn({{ $u['id'] }}, '{{ $s['start_time'] }}')" class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-[10px] border border-slot-available-border/35 bg-slot-available-bg/70 px-3 py-2 text-[11px] font-bold text-slot-available-fg transition hover:border-rally-accent hover:bg-rally-accent-soft hover:text-rally-accent">
                                                                <span>Open</span>
                                                                <span>+ Walk-In</span>
                                                            </button>
                                                        @else
                                                            <div class="flex min-h-11 items-center rounded-[10px] border border-slot-available-border/25 bg-slot-available-bg/50 px-3 py-2 text-[11px] font-bold text-slot-available-fg">
                                                                Open
                                                            </div>
                                                        @endif
                                                    @elseif ($s && $s['status'] === 'walk_in_blocked' && $s['active_booking'])
                                                        <button type="button" wire:click="inspectUnit({{ $u['id'] }})" class="w-full cursor-pointer rounded-[10px] border border-dashed border-rally-muted/40 bg-slot-blocked-bg px-3 py-2 text-left transition hover:border-rally-accent">
                                                            <div class="truncate font-bold text-slot-blocked-fg">Walk-In Blocked</div>
                                                            <div class="font-mono text-[10px] text-rally-muted">{{ $s['active_booking']['booking_code'] }}</div>
                                                        </button>
                                                    @elseif ($s && $s['status'] === 'pending_verification' && $s['active_booking'])
                                                        <button type="button" wire:click="{{ $canVerifyQrPayments ? 'openProofModal('.$s['active_booking']['id'].')' : 'inspectUnit('.$u['id'].')' }}" class="w-full cursor-pointer rounded-[10px] border border-slot-waitlist-border bg-slot-waitlist-bg/70 px-3 py-2 text-left transition hover:border-rally-accent">
                                                            <div class="truncate font-bold text-slot-waitlist-fg">{{ $s['active_booking']['customer_name'] }}</div>
                                                            <div class="font-mono text-[10px] text-slot-waitlist-fg/80">Pending Verification · Tap</div>
                                                        </button>
                                                    @elseif ($s && $s['active_booking'])
                                                        <button type="button" wire:click="inspectUnit({{ $u['id'] }})" class="w-full cursor-pointer rounded-[10px] border border-rally-accent/30 bg-rally-accent-soft px-3 py-2 text-left transition hover:border-rally-accent">
                                                            <div class="truncate font-bold text-rally-ink">{{ $s['active_booking']['customer_name'] }}</div>
                                                            <div class="font-mono text-[10px] text-rally-muted">{{ $s['active_booking']['status'] === 'checked_in' ? 'Checked In' : $s['active_booking']['booking_code'] }}</div>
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
                <div class="sticky top-20 overflow-hidden rounded-[24px] border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2 border-b border-rally-border bg-rally-subtle/75 px-5 py-4">
                        <div>
                            <h2 class="font-display text-base font-bold text-rally-ink">Needs Attention</h2>
                            <p class="text-xs text-rally-muted">QR holds, refunds, queues &amp; check-ins</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 font-mono text-xs font-bold tabular-nums {{ $attentionTotal > 0 ? 'bg-slot-waitlist-bg text-slot-waitlist-fg' : 'bg-slot-available-bg text-slot-available-fg' }}">
                            {{ $attentionTotal }}
                        </span>
                    </div>

                    <div class="p-4 sm:p-5">
                        @if ($attentionTotal === 0)
                            <div class="rounded-[18px] border border-rally-border bg-rally-cream p-5 text-center">
                                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slot-available-bg text-slot-available-fg" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 10.5l3.2 3.2L15 7"/></svg>
                                </div>
                                <p class="font-display mt-2.5 text-sm font-bold text-rally-ink">All caught up</p>
                                <p class="mt-1 text-xs leading-relaxed text-rally-muted">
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
                                                <span class="font-mono font-bold text-rally-ink tabular-nums">{{ $refundItem->formattedTotalAmount() }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-rally-ink">{{ $refundItem->customer_name }} · <span class="font-mono font-normal text-rally-muted">{{ $refundItem->booking_code }}</span></p>
                                            <p class="mt-1 line-clamp-2 text-[11px] text-rally-muted">{{ $refundItem->refund_reason }}</p>
                                            <button type="button" wire:click="openRefundModal({{ $refundItem->id }})" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-[12px] bg-rally-ink px-3 text-xs font-bold text-white transition duration-200 hover:opacity-90 active:scale-[0.98] dark:bg-rally-accent dark:hover:bg-rally-accent-hover">
                                                Review Refund Request
                                            </button>
                                        </div>
                                    @endforeach
                                @endif

                                @if ($canVerifyQrPayments)
                                    @foreach ($pendingVerifications as $item)
                                        <div wire:key="att-pv-{{ $item['booking']['id'] }}" class="rounded-[18px] border border-slot-waitlist-border bg-slot-waitlist-bg/60 p-3.5">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-slot-waitlist-fg uppercase">Verify Payment</span>
                                                <span class="font-mono font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-rally-ink">{{ $item['booking']['customer_name'] }}</p>
                                            <div class="mt-0.5 flex flex-wrap items-center justify-between gap-2 font-mono text-[11px] text-rally-muted">
                                                <span>{{ $item['booking']['payment_reference_number'] ? 'Ref: '.$item['booking']['payment_reference_number'] : 'Screenshot submitted' }}</span>
                                                @if ($item['booking']['has_payment_proof'])
                                                    <button type="button" wire:click="openProofModal({{ $item['booking']['id'] }})" class="cursor-pointer font-sans font-bold text-rally-accent hover:underline">
                                                        Inspect Full Image
                                                    </button>
                                                @endif
                                            </div>
                                            @if ($item['booking']['has_payment_proof'])
                                                <button
                                                    type="button"
                                                    wire:click="openProofModal({{ $item['booking']['id'] }})"
                                                    class="mt-2 block w-full cursor-zoom-in overflow-hidden rounded-xl border border-rally-border bg-rally-ink-deep/90"
                                                >
                                                    <img
                                                        src="{{ route('owner.bookings.payment-proof', ['booking' => $item['booking']['id']]) }}"
                                                        alt="Payment screenshot for {{ $item['booking']['booking_code'] }}"
                                                        class="mx-auto max-h-40 w-full object-contain"
                                                    >
                                                </button>
                                            @endif
                                            <div class="mt-2.5 flex gap-2">
                                                <button type="button" wire:click="approvePayment({{ $item['booking']['id'] }})" class="min-h-11 flex-1 cursor-pointer rounded-[12px] bg-rally-accent px-3 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                                    APPROVE
                                                </button>
                                                <button type="button" wire:click="openDeclineModal({{ $item['booking']['id'] }})" class="min-h-11 cursor-pointer rounded-[12px] border border-slot-danger-fg/30 bg-rally-surface px-3.5 text-xs font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                                    DECLINE
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif

                                @if ($canManageWaitlists)
                                    @foreach ($promotableQueues as $item)
                                        <div wire:key="att-pr-{{ $item['slot']['key'] }}" class="rounded-[18px] border border-rally-accent/30 bg-rally-accent-soft/60 p-3.5">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-rally-accent uppercase">Queue Ready</span>
                                                <span class="font-mono font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-rally-ink">#1 {{ $item['next']['customer_name'] }} waiting</p>
                                            <div class="mt-1 flex items-center gap-2 font-mono text-[11px] text-rally-muted">
                                                <span>{{ $item['next']['phone'] }}</span>
                                                <a href="tel:{{ $item['next']['phone'] }}" class="font-sans font-bold text-rally-accent hover:underline">Call</a>
                                                <span>·</span>
                                                <a href="sms:{{ $item['next']['phone'] }}" class="font-sans font-bold text-rally-accent hover:underline">SMS</a>
                                            </div>
                                            <button type="button" wire:click="promoteWaitlist({{ $item['unit_id'] }}, '{{ $item['slot']['start_time'] }}')" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-[12px] bg-rally-accent px-3 text-xs font-bold text-white hover:bg-rally-accent-hover">
                                                Promote #1 {{ $item['next']['customer_name'] }}
                                            </button>
                                        </div>
                                    @endforeach
                                @endif

                                @if ($canCheckIn)
                                    @foreach ($awaitingCheckIn as $item)
                                        <div wire:key="att-ci-{{ $item['booking']['id'] }}" class="rounded-[18px] border border-rally-border bg-rally-subtle p-3.5">
                                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                                <span class="font-bold text-rally-accent uppercase">Awaiting Check-In</span>
                                                <span class="font-mono font-bold text-rally-ink">{{ $item['unit_name'] }} · {{ $item['slot']['start_label'] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs font-bold text-rally-ink">{{ $item['booking']['customer_name'] }}</p>
                                            <p class="font-mono text-[11px] text-rally-muted">{{ $item['booking']['booking_code'] }}</p>
                                            <button type="button" wire:click="checkInBooking({{ $item['booking']['id'] }})" class="mt-2.5 min-h-11 w-full cursor-pointer rounded-[12px] bg-rally-ink px-3 text-xs font-bold text-white transition duration-200 hover:opacity-90 active:scale-[0.98] dark:bg-rally-accent dark:hover:bg-rally-accent-hover">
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
            <div class="rally-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeRescheduleModal">
                <div class="rally-sheet-enter max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:rounded-[28px] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="owner-resched-title">
                    <h3 id="owner-resched-title" class="font-display text-xl font-bold tracking-tight text-rally-ink">Reschedule Reservation</h3>
                    <p class="mt-1 text-xs text-rally-muted">{{ $rescheduleBookingLabel }} · Bypasses the 1-hour customer cutoff so you retain the booking.</p>

                    @if ($rescheduleError)
                        <div role="alert" class="mt-3 rounded-[12px] border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $rescheduleError }}
                        </div>
                    @endif

                    <div class="mt-4 space-y-3.5">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="owner-resched-date" class="block text-xs font-bold text-rally-charcoal">New Date</label>
                                <select id="owner-resched-date" wire:model.live="rescheduleDate" class="mt-1 min-h-11 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal">
                                    @foreach ($rescheduleDateOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="owner-resched-unit" class="block text-xs font-bold text-rally-charcoal">Target {{ $business->unit_label }}</label>
                                <select id="owner-resched-unit" wire:model.live="rescheduleUnitId" class="mt-1 min-h-11 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal">
                                    @foreach ($rescheduleUnits as $u)
                                        <option value="{{ $u['id'] }}">{{ $u['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-rally-charcoal">Select {{ $rescheduleRequiredSlots }} Open {{ $rescheduleRequiredSlots === 1 ? 'Slot' : 'Slots' }} ({{ count($rescheduleStartTimes) }}/{{ $rescheduleRequiredSlots }})</span>
                            @if ($availableRescheduleSlots === [])
                                <p class="mt-2 rounded-[12px] border border-dashed border-rally-border bg-rally-subtle p-3 text-xs text-rally-muted">No open slots on this date/resource.</p>
                            @else
                                <div class="mt-2 grid max-h-48 grid-cols-2 gap-2 overflow-y-auto sm:grid-cols-3">
                                    @foreach ($availableRescheduleSlots as $optSlot)
                                        @php $picked = in_array($optSlot['start_time'], $rescheduleStartTimes, true); @endphp
                                        <button
                                            type="button"
                                            wire:key="owner-resched-slot-{{ $optSlot['start_time'] }}"
                                            wire:click="toggleRescheduleTime('{{ $optSlot['start_time'] }}')"
                                            class="min-h-11 cursor-pointer rounded-[12px] border px-2.5 py-2 text-left text-xs transition {{ $picked ? 'border-rally-accent bg-rally-accent font-bold text-white' : 'border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent' }}"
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
                            <label for="owner-resched-reason" class="block text-xs font-bold text-rally-charcoal">Reason</label>
                            <input id="owner-resched-reason" type="text" wire:model="rescheduleReason" class="mt-1 min-h-11 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-3.5 text-xs text-rally-charcoal">
                        </div>

                        <div class="flex gap-3 pt-1">
                            <x-rally.button type="button" variant="ghost" wire:click="closeRescheduleModal" class="flex-1">Cancel</x-rally.button>
                            <x-rally.button type="button" variant="primary" wire:click="confirmOwnerReschedule" class="flex-1">Move Reservation</x-rally.button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Mobile-Friendly Payment Screenshot Inspection Modal --}}
        @if ($inspectedProofBooking && $canVerifyQrPayments)
            <div class="rally-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/80 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeProofModal">
                <div class="rally-sheet-enter max-h-[94dvh] w-full max-w-2xl overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:rounded-[28px] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="agenda-proof-title">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="font-mono text-xs font-bold text-rally-accent">{{ $inspectedProofBooking->booking_code }}</span>
                            <h3 id="agenda-proof-title" class="font-display mt-0.5 text-xl font-bold text-rally-ink">{{ $inspectedProofBooking->customer_name }}</h3>
                            <p class="mt-0.5 font-mono text-xs text-rally-muted">
                                {{ $inspectedProofBooking->phone }} · {{ $inspectedProofBooking->payment_method->label() }} · <strong class="text-rally-ink">{{ $inspectedProofBooking->formattedTotalAmount() }}</strong>
                            </p>
                        </div>
                        <button type="button" wire:click="closeProofModal" class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-subtle text-rally-ink" aria-label="Close screenshot viewer">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <div class="mt-3 space-y-1 rounded-2xl border border-rally-border bg-rally-subtle p-3 text-xs">
                        @foreach ($inspectedProofBooking->slots as $ps)
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-rally-ink">{{ $ps->bookableUnit?->name ?? 'Unit' }}</span>
                                <span class="font-mono text-rally-charcoal">{{ $ps->date?->format('D, M j, Y') }} · {{ $ps->formattedTimeRange() }}</span>
                            </div>
                        @endforeach
                        @if ($inspectedProofBooking->payment_reference_number)
                            <div class="border-t border-rally-border pt-1 font-mono text-[11px] text-rally-muted">
                                Ref #: <strong class="text-rally-ink">{{ $inspectedProofBooking->payment_reference_number }}</strong>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-rally-ink">Payment Screenshot</span>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="toggleProofZoom" class="min-h-8 cursor-pointer rounded-lg border border-rally-border bg-rally-subtle px-2.5 text-[11px] font-bold text-rally-charcoal">
                                    {{ $zoomProof ? 'Fit to Screen' : 'Zoom In' }}
                                </button>
                                <a href="{{ route('owner.bookings.payment-proof', ['booking' => $inspectedProofBooking->id]) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-8 items-center rounded-lg border border-rally-border bg-rally-subtle px-2.5 text-[11px] font-bold text-rally-accent">
                                    Open Original ↗
                                </a>
                            </div>
                        </div>
                        @if ($inspectedProofBooking->payment_proof_path)
                            <div class="mt-2 overflow-auto rounded-2xl border border-rally-border bg-rally-ink-deep/95 p-2 text-center">
                                <img
                                    src="{{ route('owner.bookings.payment-proof', ['booking' => $inspectedProofBooking->id]) }}"
                                    alt="Payment screenshot for {{ $inspectedProofBooking->booking_code }}"
                                    wire:click="toggleProofZoom"
                                    class="mx-auto cursor-zoom-in rounded-xl transition-all duration-200 {{ $zoomProof ? 'w-full max-w-none' : 'max-h-[58dvh] w-auto max-w-full object-contain' }}"
                                >
                            </div>
                        @else
                            <div class="mt-2 rounded-2xl border border-dashed border-rally-border bg-rally-subtle p-5 text-center text-xs text-rally-muted">
                                No payment screenshot attached.
                            </div>
                        @endif
                    </div>

                    @if ($inspectedProofBooking->status === \App\Enums\BookingStatus::PendingVerification)
                        <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                            <button type="button" wire:click="approvePayment({{ $inspectedProofBooking->id }})" class="min-h-12 flex-1 cursor-pointer rounded-xl bg-rally-accent px-5 text-sm font-bold text-white hover:bg-rally-accent-hover">
                                APPROVE PAYMENT
                            </button>
                            <button type="button" wire:click="openDeclineModal({{ $inspectedProofBooking->id }})" class="min-h-12 flex-1 cursor-pointer rounded-xl border border-slot-danger-fg/35 bg-slot-danger-bg px-5 text-sm font-bold text-slot-danger-fg hover:bg-slot-danger-fg hover:text-white">
                                DECLINE RESERVATION
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Decline Pending Reservation Modal (Selectable Reasons + Additional Explanation) --}}
        @if ($showDeclineModal && $canVerifyQrPayments)
            <div class="rally-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeDeclineModal">
                <div class="rally-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:rounded-[28px] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="owner-decline-title">
                    <h3 id="owner-decline-title" class="font-display text-xl font-bold tracking-tight text-rally-ink">Decline Reservation</h3>
                    <p class="mt-1 text-xs text-rally-muted">{{ $declineBookingLabel }} · Declining releases the slot immediately.</p>

                    <form wire:submit="confirmDeclinePayment" class="mt-4 space-y-3.5">
                        <div class="space-y-2">
                            <span class="block text-xs font-bold text-rally-charcoal">Select Reason for Declining</span>
                            @foreach ($declineReasons as $reasonOpt)
                                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-semibold {{ $declineReasonOption === $reasonOpt ? 'border-slot-danger-fg bg-slot-danger-bg/35 text-rally-ink' : 'border-rally-border bg-rally-subtle text-rally-charcoal' }}">
                                    <input type="radio" wire:model.live="declineReasonOption" value="{{ $reasonOpt }}" class="accent-slot-danger-fg">
                                    <span>{{ $reasonOpt }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div>
                            <label for="decline-additional-notes" class="block text-xs font-bold text-rally-charcoal">
                                Additional Explanation {{ $declineReasonOption === 'Other reasons.' ? '(Required)' : '(Optional)' }}
                            </label>
                            <textarea
                                id="decline-additional-notes"
                                rows="3"
                                wire:model="declineAdditionalNotes"
                                placeholder="Provide extra details (e.g., amount mismatch, screenshot cut off, transfer not found)..."
                                class="mt-1 w-full rounded-[12px] border border-rally-border bg-rally-subtle p-3 text-xs text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            ></textarea>
                            @error('declineAdditionalNotes') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex gap-3">
                            <x-rally.button type="button" variant="ghost" wire:click="closeDeclineModal" class="flex-1">Cancel</x-rally.button>
                            <x-rally.button type="submit" variant="danger" class="flex-1">Confirm Decline</x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Owner Disapprove / Cancel Confirmed Booking Modal --}}
        @if ($showDisapproveModal && $canManageBusiness)
            <div class="rally-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeDisapproveModal">
                <div class="rally-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:rounded-[28px] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="owner-disapprove-title">
                    <h3 id="owner-disapprove-title" class="font-display text-xl font-bold tracking-tight text-rally-ink">Disapprove &amp; Release Slot</h3>
                    <p class="mt-1 text-xs text-rally-muted">{{ $disapproveBookingLabel }} · Cancels this booking and immediately opens the slot.</p>
                    <form wire:submit="confirmDisapproveBooking" class="mt-4 space-y-3.5">
                        <div>
                            <label for="disapprove-reason" class="block text-xs font-bold text-rally-charcoal">Reason</label>
                            <input id="disapprove-reason" type="text" wire:model="disapproveReason" required class="mt-1 min-h-11 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-3.5 text-sm">
                            @error('disapproveReason') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex gap-3">
                            <x-rally.button type="button" variant="ghost" wire:click="closeDisapproveModal" class="flex-1">Keep Booking</x-rally.button>
                            <x-rally.button type="submit" variant="danger" class="flex-1">Disapprove Booking</x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Owner Refund Resolution Modal --}}
        @if ($showRefundModal && $canManageBusiness)
            <div class="rally-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="closeRefundModal">
                <div class="rally-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:rounded-[28px] sm:p-6" role="dialog" aria-modal="true" aria-labelledby="owner-refund-title">
                    <h3 id="owner-refund-title" class="font-display text-xl font-bold tracking-tight text-rally-ink">Review Customer Refund Request</h3>
                    <p class="mt-1 font-mono text-xs text-rally-muted">{{ $refundBookingLabel }}</p>

                    <div class="mt-3 rounded-[16px] border border-rally-border bg-rally-cream p-3.5 text-xs">
                        <div class="font-mono font-bold text-rally-ink uppercase">Customer's Reason</div>
                        <p class="mt-1 text-rally-charcoal">{{ $refundCustomerReason }}</p>
                    </div>

                    <div class="mt-3.5">
                        <label for="owner-refund-notes" class="block text-xs font-bold text-rally-charcoal">Owner Resolution Notes (Optional)</label>
                        <input id="owner-refund-notes" type="text" wire:model="refundNotes" placeholder="e.g. Refunded ₱300 via GCash ref #..." class="mt-1 min-h-11 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-3.5 text-xs">
                    </div>

                    <p class="mt-2.5 text-[11px] text-rally-muted">
                        Approving records the refund in your Owner Reports and automatically releases any active slot lock.
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2.5">
                        <x-rally.button type="button" variant="ghost" wire:click="closeRefundModal" class="flex-1">Close</x-rally.button>
                        <x-rally.button type="button" variant="secondary" wire:click="rejectRefundRequest" class="flex-1">Decline</x-rally.button>
                        <x-rally.button type="button" variant="danger" wire:click="approveRefundRequest" class="w-full">Approve &amp; Mark Refunded</x-rally.button>
                    </div>
                </div>
            </div>
        @endif
    </section>
</div>
