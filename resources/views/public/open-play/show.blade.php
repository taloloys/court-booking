<x-layouts.app title="Open Play Paddle Stack — Metro Pickleball Club | RALLY" :darkCanvas="true">
    <section class="relative mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" data-page="open-play">
        {{-- Onda-Inspired Courtside Scoreboard Header --}}
        <div class="flex flex-col gap-5 pb-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl font-bold tracking-tight text-rally-on-dark sm:text-4xl">
                        Friday Night Pickleball Open Play
                    </h1>
                    <x-rally.status-pill id="openplay-header-pill" variant="lime" class="font-mono tabular-nums">
                        16 / 16 FULL · 3 WAITLIST
                    </x-rally.status-pill>
                </div>
                <p class="mt-2 text-sm text-rally-on-dark-muted">
                    Metro Pickleball Club · Court 1 · 06:00 PM – 10:00 PM · Capped 16-Player Paddle Stack
                </p>

                {{-- Capacity Progress Bar --}}
                <div class="mt-4 max-w-md">
                    <div class="h-2 w-full overflow-hidden rounded-full bg-white/12">
                        <div class="h-full w-full rounded-full bg-gradient-to-r from-rally-court to-rally-lime"></div>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between font-mono text-[11px] text-rally-on-dark-muted tabular-nums">
                        <span>16 / 16 active players registered</span>
                        <span id="openplay-capacity-sub" class="text-rally-lime">3 in overflow waitlist</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-rally.button id="openplay-join-btn" type="button" variant="dark" :arrow="true">
                    Join Waitlist
                </x-rally.button>

                <div class="flex flex-col items-end gap-1">
                    <x-rally.button id="openplay-rotate-btn" type="button" variant="primary">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/>
                        </svg>
                        <span>Rotate Next 4 Onto Court</span>
                    </x-rally.button>
                    <span class="font-mono text-[10px] text-rally-on-dark-muted">Queue Master preview · Moves to /owner in Phase E</span>
                </div>
            </div>
        </div>

        <x-rally.section-divider theme="dark" />

        {{-- Live 3-Zone Paddle Stack with Visual 2v2 Court Net Diagram --}}
        <div class="mt-7 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                {{-- Visual 2v2 Court Net Diagram --}}
                <x-rally.court-net-diagram />

                {{-- On Deck / Next Up --}}
                <div class="rounded-2xl border border-rally-lime/60 bg-rally-forest/80 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="rounded-md bg-rally-lime px-2.5 py-0.5 font-mono text-xs font-bold text-rally-forest">ON DECK</span>
                            <h2 class="text-lg font-bold text-rally-on-dark">Next 4 Up — Prepare Paddles</h2>
                        </div>
                        <span class="font-mono text-xs font-semibold text-rally-lime">~10 min wait</span>
                    </div>
                    <div id="openplay-on-deck" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2"></div>
                </div>
            </div>

            {{-- Paddle Stack Queue & Overflow Waitlist --}}
            <aside class="space-y-5 lg:col-span-4">
                <div class="rounded-2xl border border-white/12 bg-rally-forest/75 p-5">
                    <div class="flex items-center justify-between pb-3">
                        <h2 class="text-base font-bold text-rally-on-dark">Paddle Stack Queue</h2>
                        <span class="font-mono text-xs font-bold text-rally-on-dark-muted tabular-nums">8 WAITING</span>
                    </div>
                    <x-rally.section-divider theme="dark" />
                    <ol id="openplay-queue-list" class="mt-3 divide-y divide-white/10"></ol>
                </div>

                <div class="rounded-2xl border border-slot-waitlist-border/45 bg-rally-forest/70 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-rally-on-dark">Session Waitlist</h3>
                        <x-rally.status-pill variant="waitlisted" id="openplay-waitlist-badge" class="font-mono tabular-nums">3 IN LINE</x-rally.status-pill>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-rally-on-dark-muted">
                        Capped at 16 active players. Overflow players auto-promote in order when a registered player cancels.
                    </p>
                    <ul id="openplay-waitlist-items" class="mt-3 space-y-2 text-xs">
                        <li class="flex items-center justify-between rounded-xl border border-white/8 bg-white/5 px-3 py-2.5">
                            <span class="font-medium text-rally-on-dark">#17 · Paolo Dizon</span>
                            <span class="font-mono text-rally-on-dark-muted">Waitlist #1</span>
                        </li>
                        <li class="flex items-center justify-between rounded-xl border border-white/8 bg-white/5 px-3 py-2.5">
                            <span class="font-medium text-rally-on-dark">#18 · Trish Villanueva</span>
                            <span class="font-mono text-rally-on-dark-muted">Waitlist #2</span>
                        </li>
                        <li class="flex items-center justify-between rounded-xl border border-white/8 bg-white/5 px-3 py-2.5">
                            <span class="font-medium text-rally-on-dark">#19 · Kenji Tan</span>
                            <span class="font-mono text-rally-on-dark-muted">Waitlist #3</span>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>

        {{-- Onda-Inspired Rounded-Top Open Play Waitlist Sheet --}}
        <div id="openplay-modal" data-modal-backdrop class="fixed inset-0 z-50 hidden items-end justify-center bg-black/70 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" aria-hidden="true">
            <div class="rally-sheet-enter w-full max-w-md rounded-t-3xl border border-rally-border bg-rally-surface p-6 text-rally-charcoal shadow-[var(--shadow-rally-float)] sm:rounded-3xl" role="dialog" aria-modal="true" aria-labelledby="openplay-modal-heading">
                <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-rally-border sm:hidden" aria-hidden="true"></div>
                <div class="flex items-start justify-between">
                    <div>
                        <x-rally.status-pill variant="waitlisted">Session Full (16/16)</x-rally.status-pill>
                        <h3 id="openplay-modal-heading" class="mt-2 text-xl font-bold tracking-tight text-rally-forest">Join Open Play Waitlist</h3>
                    </div>
                    <button type="button" data-close-openplay-modal class="flex h-11 w-11 items-center justify-center rounded-xl border border-rally-border text-rally-charcoal hover:bg-rally-subtle cursor-pointer" aria-label="Close modal">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M5 5l10 10M15 5L5 15"/>
                        </svg>
                    </button>
                </div>
                <form id="openplay-join-form" class="mt-4 space-y-3.5">
                    <div>
                        <label for="op-player-name" class="block text-xs font-semibold text-rally-charcoal">Player Name</label>
                        <input id="op-player-name" type="text" required placeholder="e.g. Jordan Reyes" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="op-player-phone" class="block text-xs font-semibold text-rally-charcoal">Mobile Contact</label>
                        <input id="op-player-phone" type="tel" required placeholder="0917 888 2210" class="mt-1 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div class="flex gap-3 pt-1">
                        <x-rally.button type="button" variant="ghost" data-close-openplay-modal class="flex-1">Cancel</x-rally.button>
                        <x-rally.button type="submit" variant="primary" :arrow="true" class="flex-1">Join Waitlist</x-rally.button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layouts.app>
