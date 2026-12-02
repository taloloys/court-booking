<x-layouts.staff title="Super Admin Operations Monitor | RALLY" portal="admin" roleLabel="Super Admin" venueName="All Partner Venues">
    <section class="mx-auto max-w-7xl px-4 py-7 pb-24 sm:px-6 lg:px-8" data-page="admin-dashboard">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-forest sm:text-3xl">Global Bookings &amp; Queue Monitor</h1>
                <p class="mt-1 text-sm text-rally-muted">Live oversight across all onboarded venues, slot waitlists, tournament blocks, and caretaker audit events.</p>
            </div>
            <x-rally.button :href="route('admin.venues')" variant="primary" :arrow="true" class="shrink-0">
                Manage Venues &amp; Courts
            </x-rally.button>
        </div>

        @php
            $confirmedCount = collect($bookings)->whereIn('filter_status', ['confirmed', 'walk_in', 'tournament', 'checked_in'])->count();
            $waitlistedCount = collect($bookings)->where('filter_status', 'waitlisted')->count();
            $checkedInCount = collect($bookings)->where('filter_status', 'checked_in')->count();
        @endphp

        {{-- Operational KPI Row (Synced to Dataset, Zero Financial Metrics) --}}
        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Active Venues · Courts</div>
                <div class="mt-2 font-mono text-3xl font-bold text-rally-forest tabular-nums">2 · 4</div>
                <div class="mt-1 text-xs text-rally-muted">4 Pickleball · 2 Indoor, 2 Outdoor</div>
            </div>
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Active Slot Locks</div>
                <div class="mt-2 font-mono text-3xl font-bold text-rally-court tabular-nums">{{ $confirmedCount }}</div>
                <div class="mt-1 text-xs text-rally-muted">Confirmed, walk-in &amp; tournament</div>
            </div>
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Waitlist Entries Shown</div>
                <div class="mt-2 font-mono text-3xl font-bold text-slot-waitlist-fg tabular-nums">{{ $waitlistedCount }}</div>
                <div class="mt-1 text-xs text-rally-muted">Per-slot manual promotion</div>
            </div>
            <div class="rounded-2xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                <div class="text-xs font-medium text-rally-muted">Checked In Today</div>
                <div class="mt-2 font-mono text-3xl font-bold text-slot-checked-fg tabular-nums">{{ $checkedInCount }}</div>
                <div class="mt-1 text-xs text-rally-muted">Verified via QR / booking code</div>
            </div>
        </div>

        {{-- Onda-Inspired Court Utilization Strip (Non-Financial Occupancy Bars) --}}
        <div class="mt-6 rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3">
                <h2 class="text-sm font-bold text-rally-forest">Evening Prime-Hour Court Utilization</h2>
                <span class="font-mono text-xs text-rally-muted tabular-nums">4 PM – 10 PM · Today</span>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['label' => 'Ormoc Hub · Court 1', 'pct' => 50, 'meta' => '3 / 6 slots locked'],
                    ['label' => 'Ormoc Hub · Court 2', 'pct' => 17, 'meta' => '1 / 6 slots locked'],
                    ['label' => 'Uptown Yard · Court 1', 'pct' => 33, 'meta' => '2 / 6 slots locked'],
                    ['label' => 'Uptown Yard · Court 2', 'pct' => 0, 'meta' => '0 / 6 slots locked'],
                ] as $bar)
                    <div class="rounded-2xl border border-rally-border bg-rally-subtle p-3.5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-rally-forest">{{ $bar['label'] }}</span>
                            <span class="font-mono font-bold text-rally-court tabular-nums">{{ $bar['pct'] }}%</span>
                        </div>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-rally-border/70">
                            <div class="h-full rounded-full bg-rally-court" style="width: {{ max($bar['pct'], 4) }}%"></div>
                        </div>
                        <div class="mt-1.5 font-mono text-[11px] text-rally-muted tabular-nums">{{ $bar['meta'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Master Bookings & Queue Table --}}
            <div class="overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)] lg:col-span-8">
                <div class="flex flex-col gap-3 border-b border-rally-border px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-base font-bold text-rally-forest">Master Bookings &amp; Waitlists</h2>
                    <div class="flex flex-wrap gap-2">
                        <select id="admin-filter-venue" aria-label="Filter by venue" class="min-h-11 rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal focus:border-rally-court focus:outline-none">
                            <option value="all">All Venues</option>
                            <option value="ormoc-pickleball-hub">Ormoc Pickleball Hub</option>
                            <option value="uptown-pickle-yard-ormoc">Uptown Pickle Yard Ormoc</option>
                        </select>
                        <select id="admin-filter-status" aria-label="Filter by status" class="min-h-11 rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs font-semibold text-rally-charcoal focus:border-rally-court focus:outline-none">
                            <option value="all">All Statuses</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="waitlisted">Waitlisted</option>
                            <option value="checked_in">Checked In</option>
                            <option value="walk_in">Walk-In Block</option>
                            <option value="tournament">Tournament Block</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-rally-border bg-rally-subtle text-xs font-semibold text-rally-muted">
                            <tr>
                                <th class="px-5 py-3">Code</th>
                                <th class="px-4 py-3">Venue · Court</th>
                                <th class="px-4 py-3">Slot</th>
                                <th class="px-4 py-3">Player / Event</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Bridge / Queue</th>
                            </tr>
                        </thead>
                        <tbody id="admin-master-rows" class="divide-y divide-rally-border">
                            @foreach ($bookings as $b)
                                <tr data-admin-row data-venue="{{ $b['venue_key'] }}" data-status="{{ $b['filter_status'] }}" class="transition hover:bg-rally-subtle/70">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-rally-forest">{{ $b['code'] }}</td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <div class="font-semibold text-rally-charcoal">{{ $b['venue'] }}</div>
                                        <div class="text-rally-muted">{{ $b['court'] }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-xs font-semibold text-rally-charcoal tabular-nums">{{ $b['slot'] }}</td>
                                    <td class="px-4 py-3.5 text-xs font-medium text-rally-charcoal">{{ $b['user'] }}</td>
                                    <td class="px-4 py-3.5">
                                        <x-rally.status-pill :variant="$b['pill_variant']">{{ $b['status_label'] }}</x-rally.status-pill>
                                    </td>
                                    <td class="px-5 py-3.5 text-right text-xs">
                                        @if (!empty($b['standings_url']))
                                            <a href="{{ $b['standings_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-full bg-rally-lime px-2.5 py-1 text-[11px] font-bold text-rally-forest transition hover:bg-rally-lime-hover">
                                                Live Standings ↗
                                            </a>
                                        @else
                                            <span class="font-mono text-rally-muted">{{ $b['meta'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="admin-empty-row" class="hidden">
                                <td colspan="6" class="px-5 py-10 text-center text-xs text-rally-muted">
                                    No bookings match the selected venue and status filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recent Audit Trail --}}
            <aside class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)] lg:col-span-4">
                <div class="pb-3">
                    <h2 class="text-base font-bold text-rally-forest">Recent Audit Logs</h2>
                    <p class="mt-0.5 text-xs text-rally-muted">Immutable trail of caretaker and admin mutations</p>
                </div>

                <x-rally.section-divider class="mb-4" />

                <ul class="space-y-4 text-xs">
                    @foreach ($auditLogs as $log)
                        <li class="border-b border-rally-border/70 pb-3.5 last:border-0 last:pb-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-rally-subtle px-2 py-0.5 font-mono text-[11px] font-bold text-rally-forest ring-1 ring-rally-border">
                                    {{ $log['action'] }}
                                </span>
                                <span class="font-mono text-[11px] text-rally-muted">{{ $log['time'] }}</span>
                            </div>
                            <p class="mt-1.5 font-medium text-rally-charcoal">{{ $log['detail'] }}</p>
                            <p class="mt-0.5 text-[11px] text-rally-muted">{{ $log['actor'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>

        {{-- Onda-Inspired Floating Bottom-Center Status Filter Pill Dock --}}
        <div class="fixed bottom-20 left-1/2 z-30 hidden -translate-x-1/2 sm:block lg:bottom-6">
            <div class="rally-pill-dock inline-flex items-center gap-1 rounded-full p-1.5" role="group" aria-label="Quick booking status filter">
                @foreach ([
                    ['key' => 'all', 'label' => 'All'],
                    ['key' => 'confirmed', 'label' => 'Confirmed'],
                    ['key' => 'waitlisted', 'label' => 'Waitlisted'],
                    ['key' => 'walk_in', 'label' => 'Walk-In'],
                    ['key' => 'tournament', 'label' => 'Tournament'],
                ] as $i => $tab)
                    <button
                        type="button"
                        data-admin-dock-status="{{ $tab['key'] }}"
                        class="admin-dock-btn min-h-10 rounded-full px-3.5 text-xs transition duration-200 cursor-pointer {{ $i === 0 ? 'bg-rally-lime font-bold text-rally-forest' : 'font-semibold text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                    >
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.staff>
