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
            {{-- Live Camera & Photo Fallback QR Scanner (wire:ignore preserves active camera stream across Livewire updates) --}}
            <div
                wire:ignore
                data-qr-scanner
                class="relative flex flex-col justify-between overflow-hidden rounded-3xl border border-rally-border bg-rally-ink p-6 text-rally-on-dark"
            >
                <x-rally.court-backdrop variant="dark" class="pointer-events-none absolute inset-0 h-full w-full opacity-55" />

                <div class="relative flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold">Live Camera QR Scanner</h2>
                        <p class="mt-1 text-xs text-rally-on-dark-muted">Point at the customer's QR pass — URLs and <code class="font-mono text-rally-accent-light">RL-...</code> codes are verified instantly.</p>
                    </div>
                    <span class="inline-flex shrink-0 items-center rounded-full border border-rally-accent-light/35 bg-rally-ink-deep/80 px-2.5 py-1 text-[10px] font-bold tracking-wide text-rally-accent-light uppercase">
                        Scoped
                    </span>
                </div>

                {{-- Camera Viewport --}}
                <div class="relative mx-auto my-5 aspect-square max-h-[55dvh] w-full max-w-[360px] overflow-hidden rounded-2xl border-2 border-dashed border-rally-accent-light/55 bg-rally-ink-deep/90 md:max-h-none md:max-w-none">
                    {{-- Idle State --}}
                    <div data-qr-idle class="flex h-full w-full flex-col items-center justify-center p-6 text-center">
                        <svg class="h-12 w-12 text-rally-accent-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 8V5a1 1 0 0 1 1-1h3M20 8V5a1 1 0 0 0-1-1h-3M4 16v3a1 1 0 0 0 1 1h3M20 16v3a1 1 0 0 1-1 1h-3"/>
                            <rect x="8" y="8" width="8" height="8" rx="1"/>
                        </svg>
                        <p class="mt-3 text-xs font-semibold text-rally-on-dark">Scoped strictly to {{ $business->name }}</p>
                        <p class="mt-1 text-[11px] text-rally-on-dark-muted">Tap <strong>Start Camera</strong> below to scan passes on phone or desktop.</p>
                    </div>

                    {{-- Live Video Feed --}}
                    <video
                        data-qr-video
                        playsinline
                        muted
                        autoplay
                        class="hidden h-full w-full object-cover"
                        aria-label="Live QR code scanner camera feed"
                    ></video>

                    {{-- Target Reticle Overlay --}}
                    <div data-qr-viewfinder class="pointer-events-none hidden absolute inset-0 flex items-center justify-center">
                        <div class="h-52 w-52 rounded-2xl border-2 border-rally-accent-light/90 shadow-[0_0_0_9999px_rgba(11,15,25,0.42)]"></div>
                    </div>

                    {{-- Scan Detection Flash --}}
                    <div data-qr-flash class="pointer-events-none absolute inset-0 bg-emerald-400/35 opacity-0 transition-opacity duration-200"></div>

                    {{-- Hidden Offscreen Canvas for jsQR Decoding --}}
                    <canvas data-qr-canvas class="hidden" aria-hidden="true"></canvas>
                </div>

                {{-- Status & Error Feedback --}}
                <div class="relative space-y-2.5">
                    <p data-qr-status role="status" aria-live="polite" class="text-xs font-medium text-rally-on-dark-muted">
                        Tap Start Camera to scan customer QR passes.
                    </p>

                    <div
                        data-qr-error
                        role="alert"
                        class="hidden rounded-xl border border-rose-400/40 bg-rose-950/75 px-3 py-2 text-xs font-semibold text-rose-100"
                    ></div>

                    {{-- Scanner Action Controls (44x44px minimum touch targets) --}}
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button
                            type="button"
                            data-qr-start
                            class="inline-flex min-h-11 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl bg-rally-accent px-4 text-xs font-bold text-white transition hover:bg-rally-accent-hover touch-manipulation"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                                <circle cx="12" cy="13" r="4"/>
                            </svg>
                            <span>Start Camera</span>
                        </button>

                        <button
                            type="button"
                            data-qr-stop
                            class="hidden min-h-11 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-xs font-bold text-white transition hover:bg-white/20 touch-manipulation"
                        >
                            <span>Stop Camera</span>
                        </button>

                        <button
                            type="button"
                            data-qr-switch
                            class="hidden min-h-11 cursor-pointer items-center justify-center rounded-xl border border-white/25 bg-white/10 px-3 text-xs font-bold text-white transition hover:bg-white/20 touch-manipulation"
                            title="Switch front or rear camera"
                            aria-label="Switch front or rear camera"
                        >
                            Flip
                        </button>

                        <label class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-rally-accent-light/40 bg-rally-ink-deep/80 px-3.5 text-xs font-bold text-rally-accent-light transition hover:bg-rally-ink-deep touch-manipulation">
                            <input type="file" accept="image/*" data-qr-photo-input class="sr-only">
                            <span>Scan Photo</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Manual Code / USB Scanner Verification --}}
            <div class="flex flex-col justify-between rounded-3xl border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)]">
                <div>
                    <h2 class="text-base font-bold text-rally-ink">Booking Code &amp; URL Lookup</h2>
                    <p class="mt-1 text-xs text-rally-muted">Enter an <code class="rounded bg-rally-subtle px-1.5 py-0.5 font-mono text-rally-ink">RL-...</code> code or scan/paste a full QR pass URL with a USB scanner.</p>

                    <form wire:submit="verifyAndCheckIn" class="mt-4 space-y-3">
                        <label for="checkin-code-input" class="block text-xs font-semibold text-rally-charcoal">Booking Code or Pass URL</label>
                        <input
                            id="checkin-code-input"
                            type="text"
                            wire:model="bookingCode"
                            required
                            maxlength="256"
                            autocomplete="off"
                            placeholder="RL-20261203-X8F2K9"
                            class="min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 font-mono text-sm text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                        >
                        <x-rally.button type="submit" variant="primary" :arrow="true" class="w-full justify-between" wire:loading.attr="disabled" wire:target="verifyAndCheckIn,scanQrPayload">
                            <span wire:loading.remove wire:target="verifyAndCheckIn,scanQrPayload">Verify &amp; Mark Checked In</span>
                            <span wire:loading wire:target="verifyAndCheckIn,scanQrPayload">Verifying...</span>
                        </x-rally.button>
                    </form>

                    @if ($resultStatus)
                        <div role="{{ $resultStatus === 'error' ? 'alert' : 'status' }}" class="mt-5 rounded-2xl border p-4 {{ match ($resultStatus) {
                            'success' => 'border-slot-available-border bg-slot-available-bg text-slot-available-fg',
                            'already' => 'border-slot-checked-fg/30 bg-slot-checked-bg text-slot-checked-fg',
                            default => 'border-slot-danger-fg/30 bg-slot-danger-bg text-slot-danger-fg',
                        } }}">
                            <div class="text-xs font-bold">{{ $resultMessage }}</div>
                            @if ($verifiedDetails)
                                <div class="mt-1 font-mono text-xs text-rally-charcoal">{{ $verifiedDetails['code'] }} · {{ $verifiedDetails['slots_summary'] }}</div>
                                @if (! empty($verifiedDetails['is_different_date']))
                                    <div role="alert" class="mt-2 rounded-xl border border-slot-waitlist-border bg-slot-waitlist-bg px-3 py-2 text-[11px] font-bold text-slot-waitlist-fg">
                                        Schedule Date Notice: This pass is booked for {{ $verifiedDetails['scheduled_date_label'] ?? 'a different date' }} (not today). Double-check the date before assigning a slot.
                                    </div>
                                @endif
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <span class="font-mono font-semibold text-rally-charcoal">
                                        {{ $verifiedDetails['payment_method_label'] }} · {{ $verifiedDetails['total_amount_formatted'] }}
                                        @if (! empty($verifiedDetails['is_auto_confirmed']))
                                            <span class="ml-1 rounded-full bg-rally-surface px-2 py-0.5 font-sans text-[10px] font-bold text-rally-ink ring-1 ring-rally-border">
                                                {{ $canViewPaymentProof ? 'Auto-Accepted · Verify On-Site' : 'Auto-Accepted · Ask Owner/Cashier to Verify Receipt' }}
                                            </span>
                                        @endif
                                    </span>
                                    @if ($canViewPaymentProof && ! empty($verifiedDetails['has_payment_proof']))
                                        <a
                                            href="{{ route('owner.bookings.payment-proof', ['booking' => $verifiedDetails['booking_id']]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-rally-border bg-rally-surface px-2.5 text-xs font-bold text-rally-ink transition hover:border-rally-accent hover:text-rally-accent"
                                        >
                                            View Receipt ↗
                                        </a>
                                    @endif
                                </div>
                                @if (! empty($verifiedDetails['can_check_out']))
                                    <div class="mt-3 border-t border-rally-border/50 pt-3">
                                        <button
                                            type="button"
                                            wire:click="checkOutVerifiedBooking"
                                            wire:confirm="Check out {{ $verifiedDetails['customer_name'] }} now and release remaining locked dates?"
                                            class="inline-flex min-h-10 cursor-pointer items-center rounded-xl bg-rally-ink px-4 text-xs font-bold text-white transition hover:bg-rally-ink-deep"
                                        >
                                            Check Out Guest &amp; Free Remaining Dates
                                        </button>
                                    </div>
                                @elseif (($verifiedDetails['status'] ?? '') === 'checked_out')
                                    <div class="mt-2 font-mono text-[11px] font-bold text-slot-available-fg">Checked Out ✓</div>
                                @endif
                            @endif
                        </div>
                    @endif

                    @if ($verifiedDetails && ! empty($verifiedDetails['is_consumable']))
                        <div
                            wire:key="checkin-consumable-{{ $verifiedDetails['booking_id'] }}-{{ $verifiedDetails['consumable_credit'] }}"
                            x-data="{
                                credit: {{ (float) $verifiedDetails['consumable_credit'] }},
                                spend: @entangle('checkInSpendAmount'),
                                get parsedSpend() { const v = parseFloat(this.spend); return Number.isFinite(v) && v >= 0 ? v : 0; },
                                get balanceDue() { return Math.max(0, Math.round((this.parsedSpend - this.credit) * 100) / 100); },
                                get creditLeft() { return Math.max(0, Math.round((this.credit - this.parsedSpend) * 100) / 100); }
                            }"
                            class="mt-4 rounded-2xl border border-slot-available-border/60 bg-rally-cream p-4"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-rally-ink uppercase tracking-wide">Consumable Bill Calculator</span>
                                @if (! empty($verifiedDetails['consumable_settled']))
                                    <x-rally.status-pill variant="confirmed">Settled ✓</x-rally.status-pill>
                                @else
                                    <span class="rounded-full bg-slot-available-bg px-2.5 py-0.5 font-mono text-[11px] font-bold text-slot-available-fg tabular-nums">
                                        Credit: ₱{{ number_format((float) $verifiedDetails['consumable_credit'], 0) }}
                                    </span>
                                @endif
                            </div>

                            @if ($consumableMessage)
                                <div role="status" class="mt-2.5 rounded-xl border border-slot-available-border bg-slot-available-bg px-3 py-2 text-xs font-semibold text-slot-available-fg">
                                    {{ $consumableMessage }}
                                </div>
                            @endif
                            @if ($consumableError)
                                <div role="alert" class="mt-2.5 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3 py-2 text-xs font-semibold text-slot-danger-fg">
                                    {{ $consumableError }}
                                </div>
                            @endif

                            <div class="mt-3 space-y-2.5">
                                <div>
                                    <label for="checkin-spend-input" class="block text-xs font-semibold text-rally-charcoal">Total Coffee / Snacks / Orders (₱)</label>
                                    <input
                                        id="checkin-spend-input"
                                        type="number"
                                        min="0"
                                        step="1"
                                        wire:model="checkInSpendAmount"
                                        placeholder="e.g. 450"
                                        class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-surface px-3.5 font-mono text-sm font-bold text-rally-ink focus:border-rally-accent focus:outline-none"
                                    >
                                    @error('checkInSpendAmount') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>

                                <div class="rounded-xl border border-rally-border bg-rally-surface px-3.5 py-2.5 text-xs space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-rally-muted">Reservation Consumable Paid</span>
                                        <span class="font-mono font-bold text-slot-available-fg tabular-nums">−₱{{ number_format((float) $verifiedDetails['consumable_credit'], 0) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between border-t border-rally-border pt-1.5">
                                        <span class="font-bold text-rally-ink">Remaining Balance to Pay</span>
                                        <span class="font-mono text-base font-bold text-rally-accent tabular-nums" x-text="'₱' + balanceDue.toLocaleString('en-PH', { maximumFractionDigits: 2 })">
                                            ₱{{ number_format((float) $verifiedDetails['consumable_balance_due'], 0) }}
                                        </span>
                                    </div>
                                    <p x-show="parsedSpend > 0 && creditLeft > 0" x-cloak class="text-[11px] font-medium text-slot-available-fg">
                                        Covered by consumable · <strong x-text="'₱' + creditLeft.toLocaleString('en-PH', { maximumFractionDigits: 2 })"></strong> credit remaining
                                    </p>
                                </div>

                                <div>
                                    <label for="checkin-spend-notes" class="block text-xs font-semibold text-rally-charcoal">Order Notes (Optional)</label>
                                    <input
                                        id="checkin-spend-notes"
                                        type="text"
                                        wire:model="checkInSpendNotes"
                                        placeholder="e.g. 2 Iced Coffee, 1 Fries"
                                        class="mt-1 min-h-10 w-full rounded-xl border border-rally-border bg-rally-surface px-3 text-xs text-rally-charcoal focus:border-rally-accent focus:outline-none"
                                    >
                                </div>

                                <div class="flex flex-wrap gap-2 pt-1">
                                    <button
                                        type="button"
                                        wire:click="saveVerifiedConsumableSpend(false)"
                                        class="min-h-11 flex-1 cursor-pointer rounded-xl border border-rally-border bg-rally-surface px-3 text-xs font-bold text-rally-ink transition hover:border-rally-accent hover:text-rally-accent"
                                    >
                                        Save Bill
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="saveVerifiedConsumableSpend(true)"
                                        class="min-h-11 flex-1 cursor-pointer rounded-xl bg-rally-accent px-3 text-xs font-bold text-white transition hover:bg-rally-accent-hover"
                                    >
                                        Save &amp; Mark Paid
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-6 pt-4">
                    <x-rally.section-divider class="mb-4" />
                    <h3 class="text-xs font-bold text-rally-ink">Recent Check-Ins</h3>
                    <ul class="mt-2.5 space-y-2 text-xs">
                        @forelse ($recentCheckIns as $checked)
                            <li wire:key="recent-ci-{{ $checked->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rally-border bg-rally-subtle px-3 py-2.5">
                                <div class="min-w-0">
                                    <span class="font-semibold text-rally-charcoal">{{ $checked->customer_name }}</span>
                                    <span class="ml-1.5 font-mono text-rally-muted">{{ $checked->booking_code }}</span>
                                    @if ($checked->hasConsumableCredit())
                                        <span class="ml-1.5 font-mono text-[11px] font-bold text-slot-available-fg">
                                            · ₱{{ number_format($checked->consumable_credit, 0) }} consumable
                                            @if ($checked->actual_spend_amount !== null)
                                                (Bal ₱{{ number_format($checked->consumable_balance_due, 0) }}{{ $checked->isConsumableSettled() ? ' ✓' : '' }})
                                            @endif
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5">
                                    @if ($canViewPaymentProof && is_string($checked->payment_proof_path) && $checked->payment_proof_path !== '')
                                        <a
                                            href="{{ route('owner.bookings.payment-proof', ['booking' => $checked->id]) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-rally-border bg-rally-surface px-2.5 text-[11px] font-bold text-rally-ink transition hover:border-rally-accent hover:text-rally-accent"
                                        >
                                            Receipt ↗
                                        </a>
                                    @endif
                                    @if ($checked->hasConsumableCredit())
                                        <button
                                            type="button"
                                            wire:click="loadCheckedInBooking({{ $checked->id }})"
                                            class="min-h-9 cursor-pointer rounded-lg border border-rally-accent/35 bg-rally-accent-soft px-2.5 text-[11px] font-bold text-rally-accent transition hover:bg-rally-accent hover:text-white"
                                        >
                                            Compute Bill
                                        </button>
                                    @endif
                                    <x-rally.status-pill variant="checked_in" class="shrink-0">Checked In</x-rally.status-pill>
                                </div>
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
