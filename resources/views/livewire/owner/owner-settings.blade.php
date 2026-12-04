<div>
    <section class="mx-auto max-w-3xl px-4 py-6 pb-24 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-rally-ink sm:text-3xl">Business Settings &amp; Direct Payments</h1>
                <p class="mt-1 text-sm text-rally-muted">Configure operating hours, resource rates, and Auto-Accept vs. Manual QR Payment Approval for {{ $business->name }}.</p>
            </div>
            <a href="{{ route('owner.agenda') }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-rally-accent hover:underline">
                ← Back to Today's Agenda
            </a>
        </div>

        @if ($saveMessage)
            <div role="status" class="mt-5 rounded-2xl border border-slot-available-border bg-slot-available-bg px-4 py-3 text-xs font-bold text-slot-available-fg">
                {{ $saveMessage }}
            </div>
        @endif

        <form wire:submit="saveSettings" class="mt-6 space-y-6">
            {{-- Schedule, Labels & Anti-Hoarding Cap --}}
            <div class="rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <h2 class="text-base font-bold text-rally-ink">Schedule, Terminology &amp; Customer Cap</h2>
                <p class="mt-1 text-xs text-rally-muted">Customize how your bookable spaces appear to customers.</p>

                <x-rally.section-divider class="my-5" />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="open-time" class="block text-xs font-semibold text-rally-charcoal">Opening Time</label>
                        <input id="open-time" type="time" wire:model="operatingOpenTime" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="close-time" class="block text-xs font-semibold text-rally-charcoal">Closing Time</label>
                        <input id="close-time" type="time" wire:model="operatingCloseTime" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="max-daily-hours" class="block text-xs font-semibold text-rally-charcoal">Max Slots / Customer / Day</label>
                        <input id="max-daily-hours" type="number" min="1" max="12" wire:model="maxDailyHoursPerCustomer" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm font-semibold text-rally-ink focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="unit-label" class="block text-xs font-semibold text-rally-charcoal">Resource Label (e.g. Court, Chair, Room)</label>
                        <input id="unit-label" type="text" wire:model="unitLabel" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="session-label" class="block text-xs font-semibold text-rally-charcoal">Group Queue Label</label>
                        <input id="session-label" type="text" wire:model="sessionLabel" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-xs font-semibold text-rally-charcoal">
                        <input type="checkbox" wire:model="groupSessionsEnabled" class="h-4 w-4 accent-rally-accent">
                        <span>Enable Group / Batch Sessions Module ({{ $sessionLabel }})</span>
                    </label>
                </div>

                <div class="mt-4">
                    <label for="business-rules" class="block text-xs font-semibold text-rally-charcoal">Public Rules &amp; Policies</label>
                    <textarea id="business-rules" rows="3" wire:model="rules" class="mt-1.5 w-full rounded-xl border border-rally-border bg-rally-subtle p-3.5 text-sm text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"></textarea>
                </div>
            </div>

            {{-- Direct-to-Owner Payment Verification & Auto-Accept Toggle --}}
            <div class="rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <h2 class="text-base font-bold text-rally-ink">Direct-to-Owner Payment &amp; Approval Mode</h2>
                <p class="mt-1 text-xs text-rally-muted">Customers pay directly to your GCash/Maya QR or on-site. myreservation.store takes 0% commission.</p>

                <x-rally.section-divider class="my-5" />

                <div class="rounded-2xl border border-rally-border bg-rally-subtle p-4">
                    <label class="flex cursor-pointer items-start justify-between gap-4">
                        <div>
                            <div class="text-sm font-bold text-rally-ink">
                                {{ $autoConfirmBookings ? 'Auto-Accept Bookings (Instant Confirm)' : 'Manual QR Payment Approval (Anti-Ghosting Hold)' }}
                            </div>
                            <p class="mt-1 text-xs text-rally-muted">
                                {{ $autoConfirmBookings
                                    ? 'Bookings confirm immediately upon submission. Best for pay-on-site or trust-based regulars.'
                                    : "Online QR bookings lock temporarily for {$paymentHoldMinutes} minutes while customers upload their GCash/Maya reference number for your approval." }}
                            </p>
                        </div>
                        <input type="checkbox" wire:model.live="autoConfirmBookings" class="mt-1 h-5 w-5 shrink-0 accent-rally-accent">
                    </label>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="hold-minutes" class="block text-xs font-semibold text-rally-charcoal">Hold Window (Minutes)</label>
                        <input id="hold-minutes" type="number" min="5" max="120" wire:model="paymentHoldMinutes" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="gcash-name" class="block text-xs font-semibold text-rally-charcoal">GCash / Maya Account Name</label>
                        <input id="gcash-name" type="text" wire:model="gcashAccountName" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                    <div>
                        <label for="gcash-number" class="block text-xs font-semibold text-rally-charcoal">GCash / Maya Mobile #</label>
                        <input id="gcash-number" type="text" wire:model="gcashAccountNumber" class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none">
                    </div>
                </div>

                <div class="mt-4">
                    <span class="block text-xs font-semibold text-rally-charcoal">Accepted Payment Methods</span>
                    <div class="mt-2 flex flex-wrap gap-2.5">
                        @foreach ($paymentMethods as $method)
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-xs font-semibold text-rally-charcoal">
                                <input type="checkbox" wire:model="acceptedPaymentMethods" value="{{ $method->value }}" class="h-4 w-4 accent-rally-accent">
                                <span>{{ $method->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Bookable Units Toggle & Rates --}}
            <div class="rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <h2 class="text-base font-bold text-rally-ink">{{ $business->unitLabelPlural() }} &amp; Hourly Rates</h2>
                <p class="mt-1 text-xs text-rally-muted">Update rates or temporarily pause a {{ strtolower($business->unit_label) }} without losing history.</p>

                <x-rally.section-divider class="my-4" />

                <div class="divide-y divide-rally-border">
                    @foreach ($unitsState as $index => $unitRow)
                        <div wire:key="unit-setting-{{ $unitRow['id'] }}" class="flex flex-col justify-between gap-3 py-3.5 sm:flex-row sm:items-center">
                            <div>
                                <div class="text-sm font-bold text-rally-charcoal">{{ $unitRow['name'] }}</div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono text-xs text-rally-muted">₱</span>
                                    <input
                                        type="number"
                                        min="0"
                                        step="10"
                                        wire:model="unitsState.{{ $index }}.rate"
                                        aria-label="Rate for {{ $unitRow['name'] }}"
                                        class="min-h-10 w-24 rounded-xl border border-rally-border bg-rally-subtle px-2.5 font-mono text-xs font-bold text-rally-ink"
                                    >
                                </div>
                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-xs font-semibold text-rally-charcoal">
                                    <input type="checkbox" wire:model="unitsState.{{ $index }}.is_active" class="h-5 w-5 accent-rally-accent">
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <x-rally.button type="submit" variant="primary" :arrow="true">
                    Save Business Settings
                </x-rally.button>
            </div>
        </form>
    </section>
</div>
