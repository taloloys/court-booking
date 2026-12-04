<div
    data-anchor-surface
    class="overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-card)]"
>
    <div class="grid grid-cols-1 lg:grid-cols-12">
        {{-- Left Column: Direct Booking Code Lookup --}}
        <div class="p-6 sm:p-8 lg:col-span-7 lg:p-10">
            <h2 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">
                Find My Booking Pass
            </h2>
            <p class="mt-2 max-w-[54ch] text-sm leading-relaxed text-rally-muted">
                Enter your booking code to open your QR pass, upload GCash or Maya payment proof, check your live waitlist position, or cancel your slot.
            </p>

            @if ($recentBooking)
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-rally-accent/25 bg-rally-accent-soft/80 px-4 py-3.5">
                    <div>
                        <div class="text-xs font-semibold text-rally-accent">Recent booking on this device</div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold text-rally-ink">{{ $recentBooking->booking_code }}</span>
                            <span class="text-xs text-rally-muted">
                                {{ $recentBooking->business?->name }} · {{ $recentBooking->status->label() }}
                            </span>
                        </div>
                    </div>
                    <x-rally.button :href="route('bookings.pass', ['booking' => $recentBooking->booking_code])" variant="primary" :arrow="true">
                        Open Pass
                    </x-rally.button>
                </div>
            @endif

            @if ($lookupError)
                <div role="alert" class="rally-panel-enter mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                    {{ $lookupError }}
                </div>
            @endif

            <form wire:submit="findPass" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="lookup-booking-code" class="block text-xs font-semibold text-rally-charcoal">
                        Booking Code
                    </label>
                    <input
                        id="lookup-booking-code"
                        type="text"
                        wire:model="bookingCode"
                        required
                        autocomplete="off"
                        placeholder="e.g. RL-20261203-X8F2K9"
                        class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 font-mono text-sm text-rally-charcoal uppercase placeholder:text-rally-muted transition duration-200 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                    >
                </div>

                <x-rally.button
                    type="submit"
                    variant="secondary"
                    :arrow="true"
                    wire:loading.attr="disabled"
                    wire:target="findPass"
                    class="w-full justify-between sm:w-auto sm:shrink-0"
                >
                    <span wire:loading.remove wire:target="findPass">Open Booking Pass</span>
                    <span wire:loading wire:target="findPass">Checking code…</span>
                </x-rally.button>
            </form>
        </div>

        {{-- Right Column: Editorial Pass Capabilities Spec List --}}
        <div class="border-t border-rally-border bg-rally-subtle/75 p-6 sm:p-8 lg:col-span-5 lg:border-t-0 lg:border-l lg:p-10">
            <h3 class="text-sm font-bold text-rally-ink">
                No account required — your pass handles everything
            </h3>

            <dl class="mt-5 divide-y divide-rally-border text-sm">
                <div class="pb-4">
                    <dt class="flex items-center gap-2.5 font-semibold text-rally-ink">
                        <svg class="h-4 w-4 shrink-0 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14"/>
                        </svg>
                        <span>Reserve with name &amp; mobile number</span>
                    </dt>
                    <dd class="mt-1 pl-6.5 text-xs leading-relaxed text-rally-muted">
                        Pick any open date and slot across local venues. Your code is issued immediately with zero password setup.
                    </dd>
                </div>

                <div class="py-4">
                    <dt class="flex items-center gap-2.5 font-semibold text-rally-ink">
                        <svg class="h-4 w-4 shrink-0 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 7a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><path d="M13 10h2"/>
                        </svg>
                        <span>Submit GCash or Maya proof directly</span>
                    </dt>
                    <dd class="mt-1 pl-6.5 text-xs leading-relaxed text-rally-muted">
                        When a business requires QR verification, upload your reference number right on the pass before the hold expires.
                    </dd>
                </div>

                <div class="pt-4">
                    <dt class="flex items-center gap-2.5 font-semibold text-rally-ink">
                        <svg class="h-4 w-4 shrink-0 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/>
                        </svg>
                        <span>Scan QR at reception or self-cancel</span>
                    </dt>
                    <dd class="mt-1 pl-6.5 text-xs leading-relaxed text-rally-muted">
                        Track real-time waitlist rank, present your scannable QR code on arrival, or release your slot if plans change.
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</div>
