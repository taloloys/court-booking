<div>
    <section class="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Customer QR &amp; Code Check-In</h1>
                <p class="mt-1 text-sm text-rally-muted">Verify a customer's Digital Booking Pass for {{ $business->name }}.</p>
            </div>
            <a href="{{ route('owner.agenda') }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-rally-accent hover:underline">
                ← Back to Today's Agenda
            </a>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            {{-- QR Scanner Info Card --}}
            <div class="relative flex flex-col justify-between overflow-hidden rounded-3xl border border-rally-border bg-rally-ink p-6 text-rally-on-dark">
                <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-55" />
                <div class="relative">
                    <h2 class="text-base font-bold">Digital QR Pass Check-In</h2>
                    <p class="mt-1 text-xs text-rally-on-dark-muted">Scan the customer's QR pass URL or type the RALLY booking code on the right.</p>
                </div>

                <div class="relative my-6 flex aspect-square flex-col items-center justify-center rounded-2xl border-2 border-dashed border-rally-accent-light/55 bg-rally-ink-deep/85 p-6 text-center">
                    <svg class="h-12 w-12 text-rally-accent-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 8V5a1 1 0 0 1 1-1h3M20 8V5a1 1 0 0 0-1-1h-3M4 16v3a1 1 0 0 0 1 1h3M20 16v3a1 1 0 0 1-1 1h-3"/>
                        <rect x="8" y="8" width="8" height="8" rx="1"/>
                    </svg>
                    <p class="mt-3 text-xs font-semibold text-rally-on-dark">Scoped strictly to {{ $business->name }}</p>
                    <p class="mt-1 text-[11px] text-rally-on-dark-muted">Cross-business booking codes are automatically rejected.</p>
                </div>
            </div>

            {{-- Manual Code Verification --}}
            <div class="flex flex-col justify-between rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <div>
                    <h2 class="text-base font-bold text-rally-ink">Booking Code Lookup</h2>
                    <p class="mt-1 text-xs text-rally-muted">Enter the <code class="rounded bg-rally-subtle px-1.5 py-0.5 font-mono text-rally-ink">RL-...</code> pass code to verify and check in.</p>

                    <form wire:submit="verifyAndCheckIn" class="mt-4 space-y-3">
                        <label for="checkin-code-input" class="block text-xs font-semibold text-rally-charcoal">Booking Code</label>
                        <input
                            id="checkin-code-input"
                            type="text"
                            wire:model="bookingCode"
                            required
                            placeholder="RL-20261203-X8F2K9"
                            class="min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 font-mono text-sm uppercase text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                        >
                        <x-rally.button type="submit" variant="primary" :arrow="true" class="w-full justify-between">
                            Verify &amp; Mark Checked In
                        </x-rally.button>
                    </form>

                    @if ($resultStatus)
                        <div class="mt-5 rounded-2xl border p-4 {{ match ($resultStatus) {
                            'success' => 'border-slot-available-border bg-slot-available-bg text-slot-available-fg',
                            'already' => 'border-slot-checked-fg/30 bg-slot-checked-bg text-slot-checked-fg',
                            default => 'border-slot-danger-fg/30 bg-slot-danger-bg text-slot-danger-fg',
                        } }}">
                            <div class="text-xs font-bold">{{ $resultMessage }}</div>
                            @if ($verifiedDetails)
                                <div class="mt-1 font-mono text-xs text-rally-charcoal">{{ $verifiedDetails['code'] }} · {{ $verifiedDetails['slots_summary'] }}</div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="mt-6 pt-4">
                    <x-rally.section-divider class="mb-4" />
                    <h3 class="text-xs font-bold text-rally-ink">Recent Check-Ins</h3>
                    <ul class="mt-2.5 space-y-2 text-xs">
                        @forelse ($recentCheckIns as $checked)
                            <li wire:key="recent-ci-{{ $checked->id }}" class="flex items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3 py-2.5">
                                <div>
                                    <span class="font-semibold text-rally-charcoal">{{ $checked->customer_name }}</span>
                                    <span class="ml-1.5 font-mono text-rally-muted">{{ $checked->booking_code }}</span>
                                </div>
                                <x-rally.status-pill variant="checked_in">Checked In</x-rally.status-pill>
                            </li>
                        @empty
                            <li class="rounded-xl border border-dashed border-rally-border bg-rally-subtle px-3 py-3 text-center text-rally-muted">
                                No check-ins recorded yet.
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </section>
</div>
