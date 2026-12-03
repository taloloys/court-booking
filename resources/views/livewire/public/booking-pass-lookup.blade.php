<div>
    <section class="mx-auto max-w-xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="rounded-3xl border border-rally-border bg-rally-surface p-7 shadow-[var(--shadow-rally-card)] sm:p-9">
            <x-rally.status-pill variant="accent">Digital QR Pass</x-rally.status-pill>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Find My Booking Pass</h1>
            <p class="mt-1.5 text-sm text-rally-muted">
                Enter your RALLY booking code to view your QR pass, upload GCash/Maya proof, check waitlist rank, or self-cancel.
            </p>

            @if ($recentBooking)
                <div class="mt-6 rounded-2xl border border-rally-accent/25 bg-rally-accent-soft p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-mono text-[11px] font-bold tracking-wider text-rally-accent uppercase">Recent Booking on This Device</div>
                            <div class="mt-1 font-mono text-sm font-bold text-rally-ink">{{ $recentBooking->booking_code }}</div>
                            <div class="text-xs text-rally-muted">
                                {{ $recentBooking->business?->name }} · {{ $recentBooking->status->label() }}
                            </div>
                        </div>
                        <x-rally.button :href="route('bookings.pass', ['booking' => $recentBooking->booking_code])" variant="primary" :arrow="true">
                            Open Pass
                        </x-rally.button>
                    </div>
                </div>
            @endif

            @if ($lookupError)
                <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                    {{ $lookupError }}
                </div>
            @endif

            <form wire:submit="findPass" class="mt-6 space-y-4">
                <div>
                    <label for="lookup-booking-code" class="block text-xs font-semibold text-rally-charcoal">Booking Code</label>
                    <input
                        id="lookup-booking-code"
                        type="text"
                        wire:model="bookingCode"
                        required
                        placeholder="e.g. RL-20261203-X8F2K9"
                        class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 font-mono text-sm text-rally-charcoal uppercase placeholder:text-rally-muted focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                    >
                </div>

                <x-rally.button type="submit" variant="secondary" :arrow="true" class="w-full justify-between">
                    Open Booking Pass
                </x-rally.button>
            </form>
        </div>
    </section>
</div>
