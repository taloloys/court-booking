<x-layouts.staff title="Daily Court Agenda — Court Owner Companion | RALLY" portal="owner" roleLabel="Court Owner" venueName="Metro Pickleball Club">
    <section class="mx-auto max-w-7xl px-4 py-6 pb-20 sm:px-6 lg:px-8" data-page="owner-agenda">
        {{-- Compact Operational Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-rally-forest sm:text-3xl">Today's Court Grid</h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rally-border bg-rally-surface px-3 py-1 font-mono text-[11px] font-semibold text-rally-court">
                        <span class="h-2 w-2 rounded-full bg-rally-court"></span>
                        Preview · 8s poll in Phase D
                    </span>
                </div>
                <p class="mt-1 text-sm text-rally-muted">Metro Pickleball Club · Tap open slots for 1-tap walk-in locks or promote waitlisted players.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-rally.button :href="route('owner.check-in')" variant="secondary" :arrow="true" class="shrink-0">
                    Scan QR Check-In
                </x-rally.button>
            </div>
        </div>

        {{-- Onda-Inspired Live Court Status Strip --}}
        <div id="owner-live-courts" class="mt-5 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
            {{-- Hydrated live by rally-ui.js --}}
        </div>

        {{-- Date Strip + Court Tabs --}}
        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-rally-border bg-rally-surface p-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0">
                @foreach (['Today · Nov 29', 'Tomorrow · Nov 30', 'Tue · Dec 1', 'Wed · Dec 2'] as $i => $d)
                    <button type="button" data-owner-date="{{ $d }}" class="owner-date-btn min-h-11 shrink-0 rounded-xl border px-3.5 text-xs font-bold transition cursor-pointer {{ $i === 0 ? 'border-rally-forest bg-rally-lime text-rally-forest' : 'border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-court' }}">
                        {{ $d }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-2 gap-1.5 rounded-xl border border-rally-border bg-rally-subtle p-1 sm:w-64">
                <button type="button" data-owner-court-tab="court-1" class="owner-court-tab min-h-11 rounded-lg bg-rally-forest text-xs font-bold text-rally-lime transition cursor-pointer">
                    Court 1
                </button>
                <button type="button" data-owner-court-tab="court-2" class="owner-court-tab min-h-11 rounded-lg text-xs font-semibold text-rally-muted transition hover:text-rally-forest cursor-pointer">
                    Court 2
                </button>
            </div>
        </div>

        {{-- Main 2-Column Operator Workspace: Court Grid/Timeline + Needs Attention Rail --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-5 lg:col-span-8">
                {{-- Quick Summary Counters --}}
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-2xl border border-rally-border bg-rally-surface px-4 py-3.5">
                        <div class="text-[11px] font-medium text-rally-muted">Booked / Checked In</div>
                        <div id="owner-stat-booked" class="mt-0.5 font-mono text-2xl font-bold text-rally-forest tabular-nums">2</div>
                    </div>
                    <div class="rounded-2xl border border-rally-border bg-rally-surface px-4 py-3.5">
                        <div class="text-[11px] font-medium text-rally-muted">Waiting in Queue</div>
                        <div id="owner-stat-queue" class="mt-0.5 font-mono text-2xl font-bold text-slot-waitlist-fg tabular-nums">4</div>
                    </div>
                    <div class="rounded-2xl border border-rally-border bg-rally-surface px-4 py-3.5">
                        <div class="text-[11px] font-medium text-rally-muted">Walk-In Blocks</div>
                        <div id="owner-stat-walkin" class="mt-0.5 font-mono text-2xl font-bold text-slot-blocked-fg tabular-nums">1</div>
                    </div>
                </div>

                {{-- View A: Actionable Hourly Agenda Stack --}}
                <div id="owner-agenda-cards" class="space-y-3.5">
                    {{-- Rendered & updated live by rally-ui.js --}}
                </div>

                {{-- View B: Onda-Inspired Multi-Court Live Timeline --}}
                <div id="owner-timeline-view" class="hidden rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
                        <div>
                            <h2 class="text-base font-bold text-rally-forest">All-Courts Timeline</h2>
                            <p id="owner-timeline-date-label" class="text-xs text-rally-muted">Today · Nov 29 · Side-by-side hourly view</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rally-court-soft px-3 py-1 font-mono text-[11px] font-bold text-rally-court">
                            <span class="h-2 w-2 rounded-full bg-rally-court"></span>
                            Now · 05:25 PM
                        </span>
                    </div>
                    <div id="owner-timeline-grid" class="overflow-x-auto">
                        {{-- Rendered live by rally-ui.js --}}
                    </div>
                </div>
            </div>

            {{-- Right Column: Onda-Inspired "Needs Attention" Action Rail --}}
            <aside class="lg:col-span-4">
                <div class="sticky top-24 rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2 pb-3">
                        <div>
                            <h2 class="text-base font-bold text-rally-forest">Needs Attention</h2>
                            <p class="text-xs text-rally-muted">Pending check-ins &amp; promotable queues</p>
                        </div>
                        <span id="owner-attention-count" class="rounded-full bg-slot-waitlist-bg px-2.5 py-1 font-mono text-xs font-bold text-slot-waitlist-fg tabular-nums">0</span>
                    </div>

                    <x-rally.section-divider class="mb-4" />

                    <div id="owner-needs-attention" class="space-y-3">
                        {{-- Hydrated live by rally-ui.js --}}
                    </div>
                </div>
            </aside>
        </div>

        {{-- Onda-Inspired Floating Bottom-Center Dark Pill Dock --}}
        <div class="fixed bottom-20 left-1/2 z-30 -translate-x-1/2 lg:bottom-6">
            <div class="rally-pill-dock inline-flex items-center gap-1 rounded-full p-1.5" role="tablist" aria-label="Switch owner view">
                <button type="button" data-owner-view-mode="grid" class="owner-view-btn min-h-10 rounded-full bg-rally-lime px-4 text-xs font-bold text-rally-forest transition duration-200 cursor-pointer">
                    Court Grid
                </button>
                <button type="button" data-owner-view-mode="timeline" class="owner-view-btn min-h-10 rounded-full px-4 text-xs font-semibold text-rally-on-dark-muted transition duration-200 hover:text-rally-on-dark cursor-pointer">
                    Live Timeline
                </button>
            </div>
        </div>
    </section>
</x-layouts.staff>
