<x-layouts.staff title="QR & Code Check-In — Court Owner Companion | RALLY" portal="owner" roleLabel="Court Owner" venueName="Metro Pickleball Club">
    <section class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8" data-page="owner-checkin">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-forest sm:text-3xl">Player QR Check-In</h1>
                <p class="mt-1 text-sm text-rally-muted">Scan a player's Digital Booking Pass or enter their booking code manually.</p>
            </div>
            <a href="{{ route('owner.agenda') }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-rally-court hover:underline">
                ← Back to Court Grid
            </a>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            {{-- Camera QR Scanner Placeholder Card --}}
            <div class="relative flex flex-col justify-between overflow-hidden rounded-3xl border border-rally-border bg-rally-forest p-6 text-rally-on-dark">
                <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-55" />
                <div class="relative">
                    <h2 class="text-base font-bold">Camera QR Scanner</h2>
                    <p class="mt-1 text-xs text-rally-on-dark-muted">Point your phone or tablet camera at the player's RALLY pass.</p>
                </div>

                <div class="relative my-6 flex aspect-square flex-col items-center justify-center rounded-2xl border-2 border-dashed border-rally-lime/60 bg-rally-forest-deep/85 p-6 text-center">
                    <svg class="h-12 w-12 text-rally-lime" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 8V5a1 1 0 0 1 1-1h3M20 8V5a1 1 0 0 0-1-1h-3M4 16v3a1 1 0 0 0 1 1h3M20 16v3a1 1 0 0 1-1 1h-3"/>
                        <rect x="8" y="8" width="8" height="8" rx="1"/>
                    </svg>
                    <p class="mt-3 text-xs font-semibold text-rally-on-dark">Camera viewfinder ready</p>
                    <p class="mt-1 text-[11px] text-rally-on-dark-muted">Live camera QR scanning activates in Phase D</p>
                </div>

                <x-rally.button id="simulate-qr-scan-btn" type="button" variant="primary" :arrow="true" class="relative w-full justify-between">
                    Simulate Valid QR Scan
                </x-rally.button>
            </div>

            {{-- Manual Code Verification --}}
            <div class="flex flex-col justify-between rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <div>
                    <h2 class="text-base font-bold text-rally-forest">Manual Booking Code Lookup</h2>
                    <p class="mt-1 text-xs text-rally-muted">Try <code class="rounded bg-rally-subtle px-1.5 py-0.5 font-mono text-rally-forest">CP-20261129-M3K1</code> or <code class="rounded bg-rally-subtle px-1.5 py-0.5 font-mono text-rally-forest">CP-20261129-X8F2</code>.</p>

                    <form id="manual-checkin-form" class="mt-4 space-y-3">
                        <label for="checkin-code-input" class="block text-xs font-semibold text-rally-charcoal">Booking Code</label>
                        <input
                            id="checkin-code-input"
                            type="text"
                            required
                            placeholder="CP-20261129-M3K1"
                            class="min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 font-mono text-sm uppercase text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none"
                        >
                        <x-rally.button type="submit" variant="secondary" :arrow="true" class="w-full justify-between">
                            Verify &amp; Mark Checked In
                        </x-rally.button>
                    </form>

                    {{-- Verification Result Card --}}
                    <div id="checkin-result-box" class="mt-5 hidden rounded-2xl border p-4"></div>
                </div>

                <div class="mt-6 pt-4">
                    <x-rally.section-divider class="mb-4" />
                    <h3 class="text-xs font-bold text-rally-forest">Recent Check-Ins Today</h3>
                    <ul id="recent-checkins-list" class="mt-2.5 space-y-2 text-xs">
                        <li data-checked-code="CP-20261129-R8P2" class="flex items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3 py-2.5">
                            <div>
                                <span class="font-semibold text-rally-charcoal">Diego Navarro</span>
                                <span class="ml-1.5 font-mono text-rally-muted">CP-20261129-R8P2</span>
                            </div>
                            <x-rally.status-pill variant="checked_in">Court 1 · 7 PM</x-rally.status-pill>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</x-layouts.staff>
