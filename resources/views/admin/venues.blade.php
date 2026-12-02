<x-layouts.staff title="Partner Venues & Courts — Super Admin | RALLY" portal="admin" roleLabel="Super Admin" venueName="All Partner Venues">
    <section class="mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8" data-page="admin-venues">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-forest sm:text-3xl">Partner Venues &amp; Courts</h1>
                <p class="mt-1 text-sm text-rally-muted">Onboard partner court facilities, assign Court Owner accounts, and configure daily anti-hoarding slot limits.</p>
            </div>
            <x-rally.button id="open-onboard-venue-btn" type="button" variant="primary" :arrow="true" class="shrink-0">
                + Onboard Partner Venue
            </x-rally.button>
        </div>

        {{-- Partner Venues List --}}
        <div id="admin-venues-list" class="mt-7 grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($venues as $venue)
                <article class="rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-bold tracking-tight text-rally-forest">{{ $venue['name'] }}</h2>
                                <x-rally.status-pill variant="confirmed">Active</x-rally.status-pill>
                            </div>
                            <p class="mt-1 text-xs text-rally-muted">{{ $venue['address'] }} · {{ $venue['phone'] }}</p>
                        </div>
                        <a href="{{ route('venues.show', ['venue' => $venue['slug']]) }}" class="inline-flex min-h-11 shrink-0 items-center text-xs font-semibold text-rally-court hover:underline">
                            Public Matrix ↗
                        </a>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 rounded-2xl border border-rally-border bg-rally-subtle p-4 text-xs sm:grid-cols-3">
                        <div>
                            <div class="text-rally-muted">Operating Hours</div>
                            <div class="mt-0.5 font-mono font-bold text-rally-charcoal">{{ $venue['hours'] }}</div>
                        </div>
                        <div>
                            <div class="text-rally-muted">Daily Player Cap</div>
                            <div class="mt-0.5 font-mono font-bold text-rally-forest">{{ $venue['max_daily_hours'] }} hrs / day</div>
                        </div>
                        <div>
                            <div class="text-rally-muted">Assigned Owner</div>
                            <div class="mt-0.5 truncate font-semibold text-rally-charcoal">{{ $venue['owner_email'] }}</div>
                        </div>
                    </div>

                    <x-rally.section-divider class="my-5" />

                    <div>
                        <h3 class="text-xs font-bold text-rally-forest">Configured Courts ({{ count($venue['courts']) }})</h3>
                        <ul class="mt-2.5 divide-y divide-rally-border rounded-2xl border border-rally-border">
                            @foreach ($venue['courts'] as $court)
                                <li class="flex items-center justify-between px-4 py-3 text-xs">
                                    <div>
                                        <span class="font-bold text-rally-charcoal">{{ $court['name'] }}</span>
                                        <span class="ml-2 text-rally-muted">Pickleball · {{ $court['surface'] }}</span>
                                    </div>
                                    <x-rally.status-pill variant="confirmed">Active</x-rally.status-pill>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Onda-Inspired Rounded-Top Onboard New Venue Sheet --}}
        <div id="onboard-venue-modal" data-modal-backdrop class="fixed inset-0 z-50 hidden items-end justify-center bg-rally-forest-deep/70 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" aria-hidden="true">
            <div class="rally-sheet-enter w-full max-w-lg rounded-t-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-float)] sm:rounded-3xl" role="dialog" aria-modal="true" aria-labelledby="onboard-modal-title">
                <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border sm:hidden" aria-hidden="true"></div>
                <div class="flex items-start justify-between">
                    <div>
                        <h3 id="onboard-modal-title" class="text-xl font-bold tracking-tight text-rally-forest">Onboard Partner Venue</h3>
                        <p class="mt-1 text-xs text-rally-muted">Configure facility hours, anti-hoarding cap, and initial court owner.</p>
                    </div>
                    <button type="button" data-close-onboard-modal class="flex h-11 w-11 items-center justify-center rounded-xl border border-rally-border text-rally-charcoal hover:bg-rally-subtle cursor-pointer" aria-label="Close onboard modal">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M5 5l10 10M15 5L5 15"/>
                        </svg>
                    </button>
                </div>

                <form id="onboard-venue-form" class="mt-4 space-y-3.5">
                    <div>
                        <label for="new-venue-name" class="block text-xs font-semibold text-rally-charcoal">Venue Name</label>
                        <input id="new-venue-name" type="text" required placeholder="e.g. Ace Pickleball Hub Ormoc" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new-venue-address" class="block text-xs font-semibold text-rally-charcoal">Location / Address</label>
                            <input id="new-venue-address" type="text" required placeholder="Brgy. Linao, Ormoc City, Leyte" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                        </div>
                        <div>
                            <label for="new-venue-environment" class="block text-xs font-semibold text-rally-charcoal">Court Environment</label>
                            <select id="new-venue-environment" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                                <option value="Indoor">Indoor</option>
                                <option value="Outdoor">Outdoor</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new-venue-cap" class="block text-xs font-semibold text-rally-charcoal">Max Daily Hrs / Player</label>
                            <input id="new-venue-cap" type="number" min="1" max="6" value="2" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                        </div>
                        <div>
                            <label for="new-venue-owner" class="block text-xs font-semibold text-rally-charcoal">Court Owner Email</label>
                            <input id="new-venue-owner" type="email" required placeholder="owner@acepickleballormoc.ph" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                        </div>
                    </div>
                    <div class="flex gap-3 pt-2">
                        <x-rally.button type="button" variant="ghost" data-close-onboard-modal class="flex-1">Cancel</x-rally.button>
                        <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1">Create Venue (Preview)</x-rally.button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layouts.staff>
