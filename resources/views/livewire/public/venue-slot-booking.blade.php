<div
    wire:poll.8s
    x-on:keydown.escape.window="$wire.closeWaitlistSheet(); $wire.closeMobileBookingSheet();"
>
    {{-- Compact Onda-Style Venue Header Strip --}}
    <section class="relative overflow-hidden bg-rally-forest text-rally-on-dark">
        <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-70" />
        <div class="relative mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8">
            <a href="{{ route('venues.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-rally-on-dark-muted transition hover:text-rally-lime">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>All Partner Venues</span>
            </a>

            @php
                $courtEnvironments = collect($matrix['courts'])->pluck('environment_label')->unique()->implode(' / ');
                $courtSurfaces = collect($matrix['courts'])->pluck('surface')->unique()->implode(' · ');
            @endphp

            <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl font-bold tracking-tight text-rally-on-dark sm:text-4xl">
                            {{ $venue->name }}
                        </h1>
                        <x-rally.status-pill variant="lime">
                            Pickleball{{ $courtEnvironments !== '' ? ' · '.$courtEnvironments : '' }}{{ $courtSurfaces !== '' ? ' · '.$courtSurfaces : '' }}
                        </x-rally.status-pill>
                    </div>
                    <p class="mt-2 text-sm text-rally-on-dark-muted">
                        {{ $venue->address }} · Open {{ $venue->formattedOperatingHours() }} · Max {{ $venue->max_daily_hours_per_player }} hrs/day per player · Zero payment checkout
                    </p>
                </div>

                <span class="inline-flex w-fit items-center gap-2 rounded-full border border-white/15 bg-rally-forest-deep/75 px-3.5 py-1.5 font-mono text-[11px] font-semibold text-rally-on-dark">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-rally-lime"></span>
                    Live Sync · Auto-updates every 8s
                </span>
            </div>
        </div>
    </section>

    {{-- Main Slot Matrix Workspace --}}
    <section class="mx-auto max-w-7xl px-4 py-7 pb-32 sm:px-6 lg:px-8 lg:pb-12">
        {{-- Onda-Inspired Date Stepper, Court & Period Filters, and 4-State Legend --}}
        <div class="rounded-2xl border border-rally-border bg-rally-surface p-4 shadow-[var(--shadow-rally-card)] sm:p-5">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                {{-- Date Stepper + 7-Day Strip --}}
                <div class="flex min-w-0 items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="previousDate"
                        @disabled(! $canGoPrevious)
                        aria-label="Previous date"
                        class="flex h-12 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-subtle text-rally-forest transition hover:border-rally-court disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.5 5l-5 5 5 5"/></svg>
                    </button>

                    <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto" role="tablist" aria-label="Select booking date">
                        @foreach ($dateStrip as $d)
                            <button
                                type="button"
                                role="tab"
                                wire:key="date-tab-{{ $d['value'] }}"
                                wire:click="selectDate('{{ $d['value'] }}')"
                                aria-selected="{{ $date === $d['value'] ? 'true' : 'false' }}"
                                class="flex min-h-14 min-w-[68px] shrink-0 cursor-pointer flex-col items-center justify-center rounded-xl border px-2.5 py-1.5 transition duration-200 {{ $date === $d['value'] ? 'border-rally-forest bg-rally-lime font-bold text-rally-forest' : 'border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-court' }}"
                            >
                                <span class="text-[11px] leading-tight">{{ $d['day'] }}</span>
                                <span class="font-mono text-xs font-bold leading-tight tabular-nums">{{ $d['month'] }} {{ $d['num'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        wire:click="nextDate"
                        @disabled(! $canGoNext)
                        aria-label="Next date"
                        class="flex h-12 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-subtle text-rally-forest transition hover:border-rally-court disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.5 5l5 5-5 5"/></svg>
                    </button>
                </div>

                {{-- Court & Period Filter Controls --}}
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter courts">
                        <button
                            type="button"
                            wire:click="setCourtFilter('all')"
                            class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs transition {{ $courtFilter === 'all' ? 'bg-rally-forest font-bold text-rally-lime' : 'border border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-court' }}"
                        >
                            All Courts ({{ count($matrix['courts']) }})
                        </button>
                        @foreach ($matrix['courts'] as $court)
                            <button
                                type="button"
                                wire:key="court-filter-{{ $court['id'] }}"
                                wire:click="setCourtFilter('{{ $court['id'] }}')"
                                class="min-h-11 cursor-pointer rounded-full px-3.5 text-xs transition {{ $courtFilter === (string) $court['id'] ? 'bg-rally-forest font-bold text-rally-lime' : 'border border-rally-border bg-rally-subtle font-semibold text-rally-charcoal hover:border-rally-court' }}"
                            >
                                {{ $court['name'] }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-1 rounded-full border border-rally-border bg-rally-subtle p-1" role="group" aria-label="Filter time of day">
                        @foreach (['all' => 'All Day', 'morning' => 'AM', 'afternoon' => 'PM', 'evening' => 'Evening'] as $periodKey => $periodLabel)
                            <button
                                type="button"
                                wire:key="period-{{ $periodKey }}"
                                wire:click="setPeriodFilter('{{ $periodKey }}')"
                                class="min-h-9 cursor-pointer rounded-full px-3 text-xs font-semibold transition {{ $periodFilter === $periodKey ? 'bg-rally-surface font-bold text-rally-forest shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:text-rally-forest' }}"
                            >
                                {{ $periodLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <x-rally.section-divider class="my-4" />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-rally-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-slot-available-border bg-slot-available-bg"></span>
                        Available
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border-2 border-rally-forest bg-rally-lime"></span>
                        Your Pick
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-slot-waitlist-border bg-slot-waitlist-bg"></span>
                        Booked · Join Queue
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-sm border border-dashed border-rally-muted/50 bg-slot-blocked-bg"></span>
                        Walk-In Blocked
                    </span>
                </div>
                <span class="font-mono text-xs font-bold text-rally-forest tabular-nums">
                    {{ $activeDateLabel }}
                </span>
            </div>
        </div>

        {{-- 2-Column Workspace: Multi-Court Matrix + Sticky Instant Booking Rail --}}
        <div class="mt-6 grid grid-cols-1 gap-7 lg:grid-cols-12">
            {{-- Left: Onda Multi-Court Column Matrix (Desktop) & Stacked Court Cards (Mobile) --}}
            <div class="space-y-6 lg:col-span-8">
                @if (count($visibleCourts) === 0)
                    <div class="rounded-3xl border border-dashed border-rally-border bg-rally-surface p-10 text-center">
                        <p class="text-base font-bold text-rally-forest">No active courts configured</p>
                        <p class="mt-1 text-sm text-rally-muted">Check back shortly or browse another partner Pickleball venue.</p>
                    </div>
                @else
                    {{-- Desktop (md+): Onda-Style Side-by-Side Multi-Court Column Matrix --}}
                    <div class="hidden overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] md:block">
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left">
                                <thead>
                                    <tr class="border-b border-rally-border bg-rally-subtle">
                                        <th scope="col" class="w-32 px-5 py-4 font-mono text-[11px] font-bold tracking-wider text-rally-muted uppercase">
                                            Time Slot
                                        </th>
                                        @foreach ($visibleCourts as $court)
                                            <th scope="col" wire:key="col-head-{{ $court['id'] }}" class="min-w-[200px] border-l border-rally-border px-4 py-4">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div>
                                                        <div class="text-sm font-bold text-rally-forest">{{ $court['name'] }}</div>
                                                        <div class="text-[11px] font-medium text-rally-muted">{{ $court['surface'] }} · {{ $court['environment_label'] }}</div>
                                                    </div>
                                                    <span class="rounded-full bg-rally-court-soft px-2.5 py-0.5 font-mono text-[11px] font-bold text-rally-court tabular-nums">
                                                        {{ $court['open_count'] }} open
                                                    </span>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rally-border">
                                    @foreach ($visibleTimes as $timeDef)
                                        <tr wire:key="row-{{ $date }}-{{ $timeDef['start_time'] }}" class="transition hover:bg-rally-subtle/40">
                                            <td class="px-5 py-3 align-middle">
                                                <div class="font-mono text-sm font-bold text-rally-forest tabular-nums">{{ $timeDef['start_label'] }}</div>
                                                <div class="font-mono text-[11px] text-rally-muted tabular-nums">to {{ $timeDef['end_label'] }}</div>
                                            </td>
                                            @foreach ($visibleCourts as $court)
                                                @php
                                                    $slot = $court['slots'][$timeDef['start_time']] ?? null;
                                                    $isSelected = $slot !== null && in_array($slot['key'], $selectedSlots, true);
                                                @endphp
                                                <td wire:key="cell-{{ $court['id'] }}-{{ $date }}-{{ $timeDef['start_time'] }}" class="border-l border-rally-border p-2.5 align-middle">
                                                    @if ($slot === null)
                                                        <div class="min-h-14 rounded-xl bg-rally-subtle"></div>
                                                    @elseif ($slot['is_past'])
                                                        <div class="flex min-h-16 flex-col justify-center rounded-xl border border-rally-border/70 bg-rally-subtle/70 px-3.5 py-2 opacity-70" aria-disabled="true">
                                                            <span class="text-xs font-semibold text-rally-muted">Passed</span>
                                                            <span class="text-[11px] text-rally-muted">Slot window started</span>
                                                        </div>
                                                    @elseif ($slot['status'] === 'available')
                                                        <button
                                                            type="button"
                                                            wire:click="toggleSlot({{ $court['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                                            class="flex min-h-16 w-full cursor-pointer flex-col justify-between rounded-xl px-3.5 py-2.5 text-left transition duration-200 ease-[var(--ease-onda)] active:scale-[0.98] {{ $isSelected ? 'border-2 border-rally-forest bg-rally-lime text-rally-forest hover:bg-rally-lime-hover' : 'border border-slot-available-border bg-slot-available-bg hover:border-rally-forest hover:bg-rally-court-soft' }}"
                                                        >
                                                            <div class="flex w-full items-center justify-between gap-2">
                                                                <span class="text-xs font-bold {{ $isSelected ? 'text-rally-forest' : 'text-rally-court' }}">
                                                                    {{ $isSelected ? 'Your Pick · 1 hr' : 'Available' }}
                                                                </span>
                                                                <span class="h-2.5 w-2.5 rounded-full {{ $isSelected ? 'bg-rally-forest' : 'bg-rally-court' }}"></span>
                                                            </div>
                                                            <div class="text-[11px] {{ $isSelected ? 'font-medium text-rally-forest/85' : 'text-rally-muted' }}">
                                                                @if ($isSelected)
                                                                    Tap again to remove
                                                                @elseif ($slot['waitlist_count'] > 0)
                                                                    {{ $slot['waitlist_count'] }} in waitlist · Open now
                                                                @else
                                                                    Instant confirm
                                                                @endif
                                                            </div>
                                                        </button>
                                                    @elseif ($slot['status'] === 'booked')
                                                        <button
                                                            type="button"
                                                            wire:click="openWaitlistSheet({{ $court['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                            class="flex min-h-16 w-full cursor-pointer flex-col justify-between rounded-xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-2.5 text-left transition duration-200 ease-[var(--ease-onda)] hover:border-slot-waitlist-fg active:scale-[0.98]"
                                                        >
                                                            <div class="flex w-full items-center justify-between gap-2">
                                                                <span class="text-xs font-bold text-slot-waitlist-fg">Booked · Join Queue</span>
                                                                <span class="rounded-full bg-slot-waitlist-fg/12 px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">
                                                                    #{{ $slot['waitlist_count'] }} queue
                                                                </span>
                                                            </div>
                                                            <div class="text-[11px] text-slot-waitlist-fg/85">
                                                                {{ $slot['waitlist_count'] > 0 ? $slot['waitlist_count'].' waiting · Tap for #'.($slot['waitlist_count'] + 1) : 'Tap to claim #1 in waitlist' }}
                                                            </div>
                                                        </button>
                                                    @else
                                                        <div class="flex min-h-16 flex-col justify-between rounded-xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg px-3.5 py-2.5 opacity-90" aria-disabled="true">
                                                            <div class="flex items-center justify-between">
                                                                <span class="text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</span>
                                                                <span class="h-2 w-2 rounded-full bg-slot-blocked-fg/60"></span>
                                                            </div>
                                                            <span class="text-[11px] text-rally-muted">Reserved on-site</span>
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

                    {{-- Mobile (< md): Clean Stacked Court Cards with >= 44px Touch Tiles --}}
                    <div class="space-y-5 md:hidden">
                        @foreach ($visibleCourts as $court)
                            <div wire:key="mobile-court-{{ $court['id'] }}" class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                                <div class="flex items-center justify-between gap-2 pb-3.5">
                                    <div>
                                        <h2 class="text-lg font-bold tracking-tight text-rally-forest">{{ $court['name'] }}</h2>
                                        <p class="text-xs text-rally-muted">{{ $court['surface'] }} · {{ $court['environment_label'] }}</p>
                                    </div>
                                    <span class="rounded-full bg-rally-court-soft px-3 py-1 font-mono text-xs font-bold text-rally-court tabular-nums">
                                        {{ $court['open_count'] }} open
                                    </span>
                                </div>

                                <x-rally.section-divider class="mb-4" />

                                <div class="grid grid-cols-2 gap-2.5">
                                    @foreach ($visibleTimes as $timeDef)
                                        @php
                                            $slot = $court['slots'][$timeDef['start_time']] ?? null;
                                            $isSelected = $slot !== null && in_array($slot['key'], $selectedSlots, true);
                                        @endphp
                                        @if ($slot !== null)
                                            @if ($slot['is_past'])
                                                <div wire:key="m-slot-{{ $slot['key'] }}" class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-rally-border/70 bg-rally-subtle/70 p-3 opacity-65" aria-disabled="true">
                                                    <span class="font-mono text-xs font-bold text-rally-muted tabular-nums">{{ $slot['start_label'] }}</span>
                                                    <div>
                                                        <div class="text-xs font-semibold text-rally-muted">Passed</div>
                                                        <div class="text-[11px] text-rally-muted">Unavailable</div>
                                                    </div>
                                                </div>
                                            @elseif ($slot['status'] === 'available')
                                                <button
                                                    type="button"
                                                    wire:key="m-slot-{{ $slot['key'] }}"
                                                    wire:click="toggleSlot({{ $court['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                    aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                                    class="flex min-h-[84px] cursor-pointer flex-col justify-between rounded-2xl p-3 text-left transition duration-200 ease-[var(--ease-onda)] active:scale-[0.98] {{ $isSelected ? 'border-2 border-rally-forest bg-rally-lime text-rally-forest' : 'border border-slot-available-border bg-slot-available-bg' }}"
                                                >
                                                    <div class="flex w-full items-center justify-between">
                                                        <span class="font-mono text-xs font-bold text-rally-forest tabular-nums">{{ $slot['start_label'] }}</span>
                                                        <span class="h-2.5 w-2.5 rounded-full {{ $isSelected ? 'bg-rally-forest' : 'bg-rally-court' }}"></span>
                                                    </div>
                                                    <div>
                                                        <div class="text-xs font-bold {{ $isSelected ? 'text-rally-forest' : 'text-rally-court' }}">
                                                            {{ $isSelected ? 'Your Pick' : 'Available' }}
                                                        </div>
                                                        <div class="text-[11px] {{ $isSelected ? 'text-rally-forest/80' : 'text-rally-muted' }}">
                                                            {{ $isSelected ? 'Tap to remove' : 'Tap to select' }}
                                                        </div>
                                                    </div>
                                                </button>
                                            @elseif ($slot['status'] === 'booked')
                                                <button
                                                    type="button"
                                                    wire:key="m-slot-{{ $slot['key'] }}"
                                                    wire:click="openWaitlistSheet({{ $court['id'] }}, '{{ $timeDef['start_time'] }}')"
                                                    class="flex min-h-[84px] cursor-pointer flex-col justify-between rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg p-3 text-left transition active:scale-[0.98]"
                                                >
                                                    <div class="flex w-full items-center justify-between gap-1">
                                                        <span class="font-mono text-xs font-bold text-rally-charcoal tabular-nums">{{ $slot['start_label'] }}</span>
                                                        <span class="rounded-full bg-slot-waitlist-fg/12 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg tabular-nums">#{{ $slot['waitlist_count'] }}</span>
                                                    </div>
                                                    <div>
                                                        <div class="text-xs font-bold text-slot-waitlist-fg">Join Queue</div>
                                                        <div class="text-[11px] text-slot-waitlist-fg/85">Claim #{{ $slot['waitlist_count'] + 1 }}</div>
                                                    </div>
                                                </button>
                                            @else
                                                <div wire:key="m-slot-{{ $slot['key'] }}" class="flex min-h-[84px] flex-col justify-between rounded-2xl border border-dashed border-rally-muted/45 bg-slot-blocked-bg p-3 opacity-90" aria-disabled="true">
                                                    <span class="font-mono text-xs font-bold text-slot-blocked-fg tabular-nums">{{ $slot['start_label'] }}</span>
                                                    <div>
                                                        <div class="text-xs font-semibold text-slot-blocked-fg">Walk-In Blocked</div>
                                                        <div class="text-[11px] text-rally-muted">On-site only</div>
                                                    </div>
                                                </div>
                                            @endif
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Venue Rules Card --}}
                <div class="rounded-3xl border border-rally-border bg-rally-surface p-6">
                    <h3 class="text-sm font-bold text-rally-forest">Venue Rules &amp; Fair-Play Policy</h3>
                    <ul class="mt-3 space-y-2 text-xs leading-relaxed text-rally-muted">
                        @if (count($rulesLines) > 0)
                            @foreach ($rulesLines as $line)
                                <li wire:key="rule-{{ $loop->index }}">• {{ ltrim($line, "•- ") }}</li>
                            @endforeach
                        @else
                            <li>• Maximum {{ $venue->max_daily_hours_per_player }} active/waitlisted hours per mobile number per day at this venue.</li>
                            <li>• Arrive 10 minutes before your slot and present your Digital QR Pass at the front desk.</li>
                            <li>• Unclaimed bookings 15 minutes past start time may be marked No-Show and promoted to the waitlist queue.</li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- Right: Sticky Instant Booking Rail (Desktop) --}}
            <aside class="hidden lg:col-span-4 lg:block">
                <div class="sticky top-24 rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between pb-4">
                        <h2 class="text-lg font-bold tracking-tight text-rally-forest">Instant Booking</h2>
                        <span class="rounded-full px-3 py-1 font-mono text-xs font-bold tabular-nums {{ count($selectedSlots) >= $venue->max_daily_hours_per_player ? 'bg-rally-lime text-rally-forest' : 'bg-rally-subtle text-rally-forest ring-1 ring-rally-border' }}">
                            {{ count($selectedSlots) }} / {{ $venue->max_daily_hours_per_player }} hrs
                        </span>
                    </div>

                    <x-rally.section-divider class="mb-4" />

                    @if ($bookingError)
                        <div role="alert" class="mb-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-3 text-xs font-semibold text-slot-waitlist-fg">
                            <p>{{ $bookingError }}</p>
                            @if ($collisionSlot)
                                <button
                                    type="button"
                                    wire:click="openWaitlistSheet({{ $collisionSlot['court_id'] }}, '{{ $collisionSlot['start_time'] }}')"
                                    class="mt-2 inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-rally-forest px-3 text-xs font-bold text-rally-lime transition hover:bg-rally-forest-deep"
                                >
                                    <span>Join Waitlist for {{ $collisionSlot['court_name'] }} ({{ $collisionSlot['time_label'] }}) →</span>
                                </button>
                            @endif
                        </div>
                    @endif

                    {{-- Grouped Multi-Slot Summary --}}
                    <div class="space-y-2">
                        @if (count($selectedDetails) === 0)
                            <div class="rounded-2xl border border-dashed border-rally-border bg-rally-subtle px-4 py-5 text-center text-xs text-rally-muted">
                                Select 1 or {{ $venue->max_daily_hours_per_player }} <strong class="font-semibold text-rally-court">Available</strong> slots to confirm immediately.
                            </div>
                        @else
                            @foreach ($selectedDetails as $item)
                                <div wire:key="picked-{{ $item['key'] }}" class="flex items-center justify-between gap-2 rounded-xl border border-rally-forest/20 bg-rally-lime/25 px-3.5 py-2.5 text-xs">
                                    <div>
                                        <div class="font-bold text-rally-forest">{{ $item['court_name'] }}</div>
                                        <div class="font-mono text-[11px] font-semibold text-rally-charcoal tabular-nums">{{ $item['time_range'] }}</div>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="removeSelectedSlot('{{ $item['key'] }}')"
                                        aria-label="Remove {{ $item['court_name'] }} {{ $item['time_range'] }}"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-rally-forest/20 bg-rally-surface text-rally-forest transition hover:bg-rally-forest hover:text-rally-lime"
                                    >
                                        ×
                                    </button>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <form wire:submit="confirmBooking" class="mt-5 space-y-3.5">
                        <div>
                            <label for="desktop-guest-name" class="block text-xs font-semibold text-rally-charcoal">Player Name</label>
                            <input
                                id="desktop-guest-name"
                                type="text"
                                wire:model="guestName"
                                required
                                placeholder="e.g. Camille Mendoza"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                            @error('guestName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="desktop-guest-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                            <input
                                id="desktop-guest-phone"
                                type="tel"
                                wire:model="guestPhone"
                                required
                                placeholder="0917 555 0194"
                                class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                            @error('guestPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <x-rally.button
                            type="submit"
                            variant="primary"
                            :arrow="true"
                            class="w-full justify-between"
                            :disabled="count($selectedSlots) === 0"
                            wire:loading.attr="disabled"
                            wire:target="confirmBooking"
                        >
                            <span wire:loading.remove wire:target="confirmBooking">Confirm Court Booking</span>
                            <span wire:loading wire:target="confirmBooking">Confirming Slot...</span>
                        </x-rally.button>

                        <p class="text-center text-xs text-rally-muted">
                            No login or payment required · Instant QR pass issued.
                        </p>
                    </form>
                </div>
            </aside>
        </div>

        {{-- Onda-Inspired Mobile Floating Grouped Summary Bar --}}
        @if (count($selectedDetails) > 0)
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-white/12 bg-rally-forest-deep px-4 py-3 text-rally-on-dark shadow-[var(--shadow-rally-float)] lg:hidden">
                <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-rally-lime">
                            {{ count($selectedDetails) }} {{ count($selectedDetails) === 1 ? 'slot' : 'slots' }} selected · {{ count($selectedDetails) }}/{{ $venue->max_daily_hours_per_player }} hrs
                        </div>
                        <div class="truncate font-mono text-[11px] text-rally-on-dark-muted">
                            @foreach ($groupedSummary as $cName => $timesList)
                                {{ $cName }}: {{ implode(' · ', $timesList) }}@if (! $loop->last) | @endif
                            @endforeach
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="openMobileBookingSheet"
                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-xl bg-rally-lime px-4 text-xs font-bold text-rally-forest transition hover:bg-rally-lime-hover"
                    >
                        <span>Confirm Booking</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- Onda-Inspired Rounded-Top Mobile Instant Booking Bottom Sheet --}}
        @if ($showMobileBookingSheet)
            <div
                class="fixed inset-0 z-50 flex items-end justify-center bg-rally-forest-deep/70 p-0 backdrop-blur-[2px] lg:hidden"
                wire:click.self="closeMobileBookingSheet"
            >
                <div class="rally-sheet-enter w-full max-w-lg rounded-t-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-float)]" role="dialog" aria-modal="true" aria-labelledby="mobile-booking-sheet-title">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <x-rally.status-pill variant="lime">Instant Confirmation</x-rally.status-pill>
                            <h3 id="mobile-booking-sheet-title" class="mt-2 text-xl font-bold tracking-tight text-rally-forest">Complete Booking</h3>
                            <p class="mt-0.5 font-mono text-xs text-rally-muted">{{ $activeDateLabel }} · {{ $venue->name }}</p>
                        </div>
                        <button type="button" wire:click="closeMobileBookingSheet" class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-rally-border text-rally-charcoal" aria-label="Close booking sheet">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    @if ($bookingError)
                        <div role="alert" class="mt-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3.5 py-3 text-xs font-semibold text-slot-waitlist-fg">
                            <p>{{ $bookingError }}</p>
                            @if ($collisionSlot)
                                <button
                                    type="button"
                                    wire:click="openWaitlistSheet({{ $collisionSlot['court_id'] }}, '{{ $collisionSlot['start_time'] }}')"
                                    class="mt-2 inline-flex min-h-9 cursor-pointer items-center gap-1 rounded-lg bg-rally-forest px-3 text-xs font-bold text-rally-lime"
                                >
                                    Join Waitlist Instead →
                                </button>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 space-y-2">
                        @foreach ($selectedDetails as $item)
                            <div wire:key="sheet-picked-{{ $item['key'] }}" class="flex items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3.5 py-2.5 text-xs">
                                <span class="font-bold text-rally-forest">{{ $item['court_name'] }}</span>
                                <span class="font-mono font-semibold text-rally-charcoal tabular-nums">{{ $item['time_range'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <form wire:submit="confirmBooking" class="mt-4 space-y-3.5">
                        <div>
                            <label for="mobile-guest-name" class="block text-xs font-semibold text-rally-charcoal">Player Name</label>
                            <input
                                id="mobile-guest-name"
                                type="text"
                                wire:model="guestName"
                                required
                                placeholder="e.g. Camille Mendoza"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                            @error('guestName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="mobile-guest-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                            <input
                                id="mobile-guest-phone"
                                type="tel"
                                wire:model="guestPhone"
                                required
                                placeholder="0917 555 0194"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                            @error('guestPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex gap-3 pt-1">
                            <x-rally.button type="button" variant="ghost" wire:click="closeMobileBookingSheet" class="shrink-0 px-5">Back</x-rally.button>
                            <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1 justify-between whitespace-nowrap" wire:loading.attr="disabled" wire:target="confirmBooking">
                                Confirm Booking
                            </x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Onda-Inspired Rounded-Top Waitlist Queue Bottom Sheet --}}
        @if ($showWaitlistSheet)
            <div
                class="fixed inset-0 z-50 flex items-end justify-center bg-rally-forest-deep/70 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
                wire:click.self="closeWaitlistSheet"
            >
                <div class="rally-sheet-enter w-full max-w-md rounded-t-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-float)] sm:rounded-3xl" role="dialog" aria-modal="true" aria-labelledby="waitlist-modal-heading">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border sm:hidden" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <x-rally.status-pill variant="waitlisted">Per-Slot Waitlist Queue</x-rally.status-pill>
                            <h3 id="waitlist-modal-heading" class="mt-2 text-xl font-bold tracking-tight text-rally-forest">Join Waitlist Queue</h3>
                            <p class="mt-1 font-mono text-xs font-medium text-rally-muted">
                                {{ $waitlistCourtName }} · {{ $waitlistTimeLabel }} · {{ $activeDateLabel }}
                            </p>
                        </div>
                        <button type="button" wire:click="closeWaitlistSheet" class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-rally-border text-rally-charcoal transition hover:bg-rally-subtle" aria-label="Close waitlist modal">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M5 5l10 10M15 5L5 15"/>
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 rounded-2xl border border-slot-waitlist-border/40 bg-slot-waitlist-bg/60 p-4">
                        <p class="text-sm font-bold text-slot-waitlist-fg">
                            You will be #{{ $waitlistNextRank }} in line for this slot.
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-rally-muted">
                            If the primary player cancels or is marked No-Show, the Court Owner promotes the next waitlisted player in 1 tap.
                        </p>
                    </div>

                    @if ($waitlistError)
                        <div role="alert" class="mt-4 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $waitlistError }}
                        </div>
                    @endif

                    <form wire:submit="submitWaitlist" class="mt-4 space-y-3.5">
                        <div>
                            <label for="wl-guest-name" class="block text-xs font-semibold text-rally-charcoal">Player Name</label>
                            <input
                                id="wl-guest-name"
                                type="text"
                                wire:model="waitlistName"
                                required
                                placeholder="e.g. Marco Reyes"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                            @error('waitlistName')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="wl-guest-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Number</label>
                            <input
                                id="wl-guest-phone"
                                type="tel"
                                wire:model="waitlistPhone"
                                required
                                placeholder="0918 230 4411"
                                class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                            >
                            @error('waitlistPhone')
                                <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex gap-3 pt-1">
                            <x-rally.button type="button" variant="ghost" wire:click="closeWaitlistSheet" class="shrink-0 px-5">Cancel</x-rally.button>
                            <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1 justify-between whitespace-nowrap" wire:loading.attr="disabled" wire:target="submitWaitlist">
                                <span wire:loading.remove wire:target="submitWaitlist">Join Waitlist</span>
                                <span wire:loading wire:target="submitWaitlist">Joining...</span>
                            </x-rally.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
