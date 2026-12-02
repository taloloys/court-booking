<x-layouts.staff title="Venue & Court Settings — Court Owner Companion | RALLY" portal="owner" roleLabel="Court Owner" venueName="Metro Pickleball Club">
    <section class="mx-auto max-w-3xl px-4 py-6 sm:px-6 lg:px-8" data-page="owner-settings">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-forest sm:text-3xl">Venue &amp; Court Settings</h1>
                <p class="mt-1 text-sm text-rally-muted">Configure operating hours, daily anti-hoarding limits, and active courts for Metro Pickleball Club.</p>
            </div>
            <a href="{{ route('owner.agenda') }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-rally-court hover:underline">
                ← Back to Court Grid
            </a>
        </div>

        <form id="owner-settings-form" class="mt-6 space-y-6">
            {{-- Operating Window & Anti-Hoarding Cap --}}
            <div class="rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <h2 class="text-base font-bold text-rally-forest">Schedule &amp; Anti-Hoarding Limit</h2>
                <p class="mt-1 text-xs text-rally-muted">All configuration updates are recorded in the venue audit trail.</p>

                <x-rally.section-divider class="my-5" />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="open-time" class="block text-xs font-semibold text-rally-charcoal">Opening Time</label>
                        <input id="open-time" type="time" value="06:00" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="close-time" class="block text-xs font-semibold text-rally-charcoal">Closing Time</label>
                        <input id="close-time" type="time" value="22:00" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="max-daily-hours" class="block text-xs font-semibold text-rally-charcoal">Max Hours / Player / Day</label>
                        <select id="max-daily-hours" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm font-semibold text-rally-forest focus:border-rally-court focus:bg-rally-surface focus:outline-none">
                            <option value="1">1 hour / day</option>
                            <option value="2" selected>2 hours / day (Default)</option>
                            <option value="3">3 hours / day</option>
                            <option value="4">4 hours / day</option>
                        </select>
                    </div>
                </div>

                <div class="mt-5">
                    <label for="venue-rules" class="block text-xs font-semibold text-rally-charcoal">Public Venue Rules</label>
                    <textarea id="venue-rules" rows="3" class="mt-1.5 w-full rounded-xl border border-rally-border bg-rally-subtle p-3.5 text-sm text-rally-charcoal focus:border-rally-court focus:bg-rally-surface focus:outline-none">Non-marking indoor court shoes required on Taraflex surfaces. Unclaimed bookings 15 minutes past start time may be marked No-Show and promoted to the waitlist queue.</textarea>
                </div>
            </div>

            {{-- Court Availability Toggles --}}
            <div class="rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <h2 class="text-base font-bold text-rally-forest">Courts at Metro Pickleball Club</h2>
                <p class="mt-1 text-xs text-rally-muted">Temporarily pause a court during maintenance without deleting existing records.</p>

                <x-rally.section-divider class="my-4" />

                <div class="divide-y divide-rally-border">
                    <label class="flex min-h-16 items-center justify-between gap-4 py-3 cursor-pointer">
                        <div>
                            <div class="text-sm font-bold text-rally-charcoal">Court 1</div>
                            <div class="text-xs text-rally-muted">Pickleball · Taraflex Pro · Indoor</div>
                        </div>
                        <input type="checkbox" checked class="h-5 w-5 accent-rally-court">
                    </label>
                    <label class="flex min-h-16 items-center justify-between gap-4 py-3 cursor-pointer">
                        <div>
                            <div class="text-sm font-bold text-rally-charcoal">Court 2</div>
                            <div class="text-xs text-rally-muted">Pickleball · Taraflex Pro · Indoor</div>
                        </div>
                        <input type="checkbox" checked class="h-5 w-5 accent-rally-court">
                    </label>
                </div>
            </div>

            <div class="flex justify-end">
                <x-rally.button type="submit" variant="primary" :arrow="true">
                    Save Venue Settings
                </x-rally.button>
            </div>
        </form>
    </section>
</x-layouts.staff>
