<div x-on:keydown.escape.window="$wire.cancelDeleteUnit()">
    <section class="mx-auto max-w-3xl px-4 py-6 pb-24 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">Business Settings &amp; Direct Payments</h1>
                <p class="mt-1 text-sm text-myres-muted">Configure operating hours, resource rates, and Auto-Accept vs. Manual QR Payment Approval for {{ $business->name }}.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('owner.manual') }}"
                    download="myreservation-space-business-owner-manual.pdf"
                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition duration-200 hover:border-myres-accent hover:text-myres-accent"
                >
                    <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 3v10m0 0-3.5-3.5M10 13l3.5-3.5M4 16h12"/>
                    </svg>
                    <span>Owner Manual (PDF)</span>
                </a>
                <a href="{{ route('owner.agenda') }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-myres-accent hover:underline">
                    ← Back to Today's Agenda
                </a>
            </div>
        </div>

        @if ($saveMessage)
            <div role="status" class="mt-5 rounded-2xl border border-slot-available-border bg-slot-available-bg px-4 py-3 text-xs font-bold text-slot-available-fg">
                {{ $saveMessage }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/35 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                <p class="font-bold">Please fix the highlighted settings before saving:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form wire:submit="saveSettings" class="mt-6 space-y-6">
            {{-- Schedule, Labels & Anti-Hoarding Cap --}}
            <div class="rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
                <h2 class="text-base font-bold text-myres-ink">Schedule, Terminology &amp; Customer Cap</h2>
                <p class="mt-1 text-xs text-myres-muted">Customize how your bookable spaces appear to customers.</p>

                <x-myres.section-divider class="my-5" />

                @if ($isSportsCategory)
                    <div class="mb-5 rounded-2xl border border-myres-accent/35 bg-myres-accent-soft/45 p-4">
                        <span class="block text-xs font-bold text-myres-ink">
                            Sport(s) Offered <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                        </span>
                        <p class="mt-0.5 text-[11px] text-myres-muted">
                            Specify every sport available at your venue so customers searching for a sport (e.g. Badminton or Pickleball) see only matching sports venues.
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                            @foreach ($sportTypeOptions as $sportCase)
                                <label wire:key="owner-sport-{{ $sportCase->value }}" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ in_array($sportCase->value, $sportTypes, true) ? 'border-myres-accent bg-myres-surface text-myres-accent shadow-xs' : 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent/60' }}">
                                    <input type="checkbox" wire:model.live="sportTypes" value="{{ $sportCase->value }}" class="h-4 w-4 shrink-0 rounded accent-myres-accent">
                                    <span class="truncate">{{ $sportCase->shortLabel() }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('sportTypes') <p class="mt-1.5 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="mb-4 rounded-2xl border border-myres-border bg-myres-subtle/60 p-3.5">
                    <span class="block text-xs font-bold text-myres-ink">Operating Schedule Mode</span>
                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-semibold transition {{ ! $isOpen24Hours ? 'border-myres-accent bg-myres-accent-soft text-myres-accent' : 'border-myres-border bg-myres-surface text-myres-charcoal' }}">
                            <input type="radio" wire:model.live="isOpen24Hours" value="0" @checked(! $isOpen24Hours) class="h-4 w-4 accent-myres-accent">
                            <span>Normal Business Hours (Set Opening &amp; Closing)</span>
                        </label>
                        <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-semibold transition {{ $isOpen24Hours ? 'border-myres-accent bg-myres-accent-soft text-myres-accent' : 'border-myres-border bg-myres-surface text-myres-charcoal' }}">
                            <input type="radio" wire:model.live="isOpen24Hours" value="1" @checked($isOpen24Hours) class="h-4 w-4 accent-myres-accent">
                            <span>Open 24 Hours (Hotels, Pension Houses, Boarding &amp; 24/7 Spaces)</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    @if (! $isOpen24Hours)
                        <div>
                            <label for="open-time" class="block text-xs font-semibold text-myres-charcoal">Opening Time</label>
                            <input id="open-time" type="time" wire:model="operatingOpenTime" class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                        </div>
                        <div>
                            <label for="close-time" class="block text-xs font-semibold text-myres-charcoal">Closing Time</label>
                            <input id="close-time" type="time" wire:model="operatingCloseTime" class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                            @error('operatingCloseTime') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div class="sm:col-span-2 flex items-center rounded-xl border border-slot-available-border/35 bg-slot-available-bg/60 px-4 py-3 text-xs font-semibold text-slot-available-fg">
                            Open 24 Hours — All 24-hour check-in windows and overnight stays are enabled.
                        </div>
                    @endif
                    <div>
                        <label for="max-daily-hours" class="block text-xs font-semibold text-myres-charcoal">Daily Slot Limit</label>
                        <input id="max-daily-hours" type="number" min="1" max="24" wire:model="maxDailyHoursPerCustomer" class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm font-semibold text-myres-ink focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                        <p class="mt-1 text-[11px] text-myres-muted">Hourly cap per customer (1–24)</p>
                        @error('maxDailyHoursPerCustomer') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                </div>

                @php
                    $hasLodgingModeSelected = array_intersect($enabledBookingModes, ['short_time', 'per_day', 'per_month']) !== [];
                @endphp

                <div class="mt-5 rounded-2xl border border-myres-border bg-myres-subtle/60 p-4">
                    <span class="block text-xs font-bold text-myres-ink">Enabled Reservation Modes</span>
                    <p class="mt-0.5 text-[11px] text-myres-muted">Choose every booking format your business accepts. Your public storefront adapts automatically.</p>
                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($pricingModels as $modeCase)
                            <label wire:key="owner-mode-{{ $modeCase->value }}" class="flex min-h-12 cursor-pointer items-start gap-2.5 rounded-xl border px-3 py-2.5 text-xs transition {{ in_array($modeCase->value, $enabledBookingModes, true) ? 'border-myres-accent bg-myres-accent-soft text-myres-ink' : 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent' }}">
                                <input type="checkbox" wire:model.live="enabledBookingModes" value="{{ $modeCase->value }}" class="mt-0.5 h-4 w-4 shrink-0 accent-myres-accent">
                                <span>
                                    <strong class="block font-bold">{{ $modeCase->label() }}</strong>
                                    <span class="mt-0.5 block text-[10px] leading-snug text-myres-muted">{{ $modeCase->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('enabledBookingModes') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror

                    @if ($hasLodgingModeSelected)
                        <div class="mt-4 grid grid-cols-1 gap-3 border-t border-myres-border pt-4 sm:grid-cols-3">
                            <div>
                                <label for="checkin-time" class="block text-xs font-semibold text-myres-charcoal">Standard Check-In Time</label>
                                <input id="checkin-time" type="time" wire:model="checkInTime" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 font-mono text-sm">
                                <p class="mt-1 text-[10px] text-myres-muted">Default 2:00 PM for daily/monthly stays</p>
                            </div>
                            <div>
                                <label for="checkout-time" class="block text-xs font-semibold text-myres-charcoal">Standard Check-Out Time</label>
                                <input id="checkout-time" type="time" wire:model="checkOutTime" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 font-mono text-sm">
                                <p class="mt-1 text-[10px] text-myres-muted">Default 12:00 PM (same-day turnaround)</p>
                            </div>
                            <div>
                                <label for="max-advance-days" class="block text-xs font-semibold text-myres-charcoal">Max Advance Booking (Days)</label>
                                <input id="max-advance-days" type="number" min="1" max="365" wire:model="maxAdvanceBookingDays" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 font-mono text-sm font-semibold text-myres-ink">
                                <p class="mt-1 text-[10px] text-myres-muted">Up to 365 days ahead for rooms/stays</p>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 {{ $supportsOpenPlay ? 'sm:grid-cols-2' : '' }}">
                    <div>
                        <label for="unit-label" class="block text-xs font-semibold text-myres-charcoal">Resource Label (e.g. Court, Chair, Room)</label>
                        <input id="unit-label" type="text" wire:model="unitLabel" class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                    </div>
                    @if ($supportsOpenPlay)
                        <div>
                            <label for="session-label" class="block text-xs font-semibold text-myres-charcoal">Open Play Label</label>
                            <input id="session-label" type="text" wire:model="sessionLabel" class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                        </div>
                    @endif
                </div>

                @if ($supportsOpenPlay)
                    <div class="mt-4">
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model="groupSessionsEnabled" class="h-4 w-4 accent-myres-accent">
                            <span>Enable Open Play / Drop-In Sessions Module ({{ $sessionLabel }})</span>
                        </label>
                    </div>
                @endif

                <div class="mt-4">
                    <label for="business-rules" class="block text-xs font-semibold text-myres-charcoal">Public Rules &amp; Policies</label>
                    <textarea id="business-rules" rows="3" wire:model="rules" class="mt-1.5 w-full rounded-xl border border-myres-border bg-myres-subtle p-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"></textarea>
                </div>

                <div class="mt-5">
                    <span class="block text-xs font-semibold text-myres-charcoal">Public Storefront Color Theme</span>
                    <p class="mt-0.5 text-[11px] text-myres-muted">Applied to your public booking page, passes, and sessions for all customers.</p>
                    <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($themePresets as $preset)
                            @php $swatches = $preset->swatches(); @endphp
                            <label
                                wire:key="storefront-theme-{{ $preset->value }}"
                                class="flex min-h-12 cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-xs transition {{ $themePreset === $preset->value ? 'border-myres-accent bg-myres-accent-soft font-bold text-myres-ink' : 'border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent' }}"
                            >
                                <input
                                    type="radio"
                                    wire:model.live="themePreset"
                                    value="{{ $preset->value }}"
                                    x-on:change="document.documentElement.dataset.themePreset = '{{ $preset->value }}'"
                                    class="sr-only"
                                >
                                <span class="flex shrink-0 -space-x-1" aria-hidden="true">
                                    <span class="h-4 w-4 rounded-full ring-1 ring-myres-surface" style="background-color: {{ $swatches[0] }}"></span>
                                    <span class="h-4 w-4 rounded-full ring-1 ring-myres-surface" style="background-color: {{ $swatches[1] }}"></span>
                                    <span class="h-4 w-4 rounded-full ring-1 ring-myres-surface" style="background-color: {{ $swatches[2] }}"></span>
                                </span>
                                <span class="truncate">{{ $preset->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('themePreset') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Direct-to-Owner Payment Verification & Auto-Accept Toggle --}}
            <div class="rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
                <h2 class="text-base font-bold text-myres-ink">Direct-to-Owner Payment &amp; Approval Mode</h2>
                <p class="mt-1 text-xs text-myres-muted">All public online reservations require a direct online payment receipt screenshot (GCash, Maya, GoTyme, MariBank, or Bank Transfer) before unlocking the Check-In QR. Staff or owners check the uploaded file directly. myreservation.space takes 0% commission.</p>

                <x-myres.section-divider class="my-5" />

                <div class="rounded-2xl border border-myres-border bg-myres-subtle p-4">
                    <label class="flex cursor-pointer items-start justify-between gap-4">
                        <div>
                            <div class="text-sm font-bold text-myres-ink">
                                {{ $autoConfirmBookings ? 'Auto-Accept on Receipt Upload (Verify On-Site)' : 'Manual Verification (Approve or Deny Uploaded Receipt)' }}
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-myres-muted">
                                {{ $autoConfirmBookings
                                    ? "Guests upload their payment receipt screenshot within {$paymentHoldMinutes} minutes to immediately unlock their Check-In QR. Staff or the owner verify the uploaded receipt on-site during check-in — and you can still disapprove with a reason anytime."
                                    : "Guests upload their payment receipt screenshot within {$paymentHoldMinutes} minutes. The Check-In QR stays locked until you (or authorized staff) check the uploaded file and decide to approve or deny with a reason." }}
                            </p>
                        </div>
                        <input type="checkbox" wire:model.live="autoConfirmBookings" class="mt-1 h-5 w-5 shrink-0 accent-myres-accent">
                    </label>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="hold-minutes" class="block text-xs font-semibold text-myres-charcoal">Hold Window (Minutes)</label>
                        <input id="hold-minutes" type="number" min="5" max="120" wire:model="paymentHoldMinutes" class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                        @error('paymentHoldMinutes') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="gcash-name" class="block text-xs font-semibold text-myres-charcoal">Default Registered Account Name (Shared)</label>
                        <input id="gcash-name" type="text" minlength="2" maxlength="100" wire:model.live.debounce.300ms="gcashAccountName" placeholder="e.g. Juan Dela Cruz" class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                        <p class="mt-1 text-[11px] leading-snug text-myres-muted">Exact account holder name registered on your e-wallet/bank (may differ from your store name).</p>
                    </div>
                    <div>
                        <label for="gcash-number" class="block text-xs font-semibold text-myres-charcoal">Default Mobile # (GCash / Maya Shared)</label>
                        <input
                            id="gcash-number"
                            type="tel"
                            inputmode="numeric"
                            pattern="09[0-9]{9}"
                            minlength="11"
                            maxlength="20"
                            data-digits-only
                            data-ph-mobile
                            wire:model.live.debounce.300ms="gcashAccountNumber"
                            title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09178001122)"
                            placeholder="09178001122"
                            class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                        >
                        <p class="mt-1 text-[11px] leading-snug text-myres-muted">Optional fallback when multiple channels share the same 09XX number.</p>
                        @error('gcashAccountNumber') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-5">
                    <span class="block text-xs font-semibold text-myres-charcoal">Accepted Online Payment Methods (Public Checkout)</span>
                    <p class="mt-0.5 text-[11px] text-myres-muted">Choose every e-wallet or bank channel customers can pay into directly. Walk-in cash bookings remain tracked internally via 1-Tap Walk-In Blocks.</p>
                    <div class="mt-2 flex flex-wrap gap-2.5">
                        @foreach ($paymentMethods as $method)
                            <label wire:key="accepted-method-{{ $method->value }}" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3.5 text-xs font-semibold transition {{ in_array($method->value, $acceptedPaymentMethods, true) ? 'border-myres-accent bg-myres-accent-soft text-myres-accent font-bold' : 'border-myres-border bg-myres-subtle text-myres-charcoal hover:border-myres-accent/50' }}">
                                <input type="checkbox" wire:model.live="acceptedPaymentMethods" value="{{ $method->value }}" class="h-4 w-4 accent-myres-accent">
                                <span>{{ $method->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('acceptedPaymentMethods') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>

                {{-- Always-Visible Per-Channel Recipient Details & Optional QR Cards --}}
                @php
                    $enabledChannelMethods = collect($paymentMethods)->filter(
                        fn ($m) => in_array($m->value, $acceptedPaymentMethods, true)
                    );
                @endphp

                @if ($enabledChannelMethods->isNotEmpty())
                    <div class="mt-5 rounded-2xl border border-myres-border bg-myres-subtle p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold text-myres-ink sm:text-sm">
                                    Per-Channel Recipient Details &amp; QR Codes
                                </div>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-myres-muted">
                                    Enter the exact <strong>Registered Account Name</strong> and <strong>Account / Mobile #</strong> for each enabled channel below. Leave any field blank to inherit the shared default above, or upload an optional static QR image (JPG, PNG, or WebP, max 5 MB).
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 space-y-3.5">
                            @foreach ($enabledChannelMethods as $m)
                                @php
                                    $isBank = $m->value === 'bank_transfer';
                                    $usesBankDigits = $m->usesBankAccountNumber();
                                    $diag = $channelDiagnostics[$m->value] ?? [];
                                    $existingQrUrl = $diag['qr_url'] ?? $business->paymentQrUrlFor($m);
                                    $missingName = (bool) ($diag['missing_account_name'] ?? false);
                                    $isIncompleteBank = (bool) ($diag['is_incomplete_bank'] ?? false);
                                    $isConfigured = (bool) ($diag['is_configured'] ?? false);
                                    $resolvedName = (string) ($diag['resolved_name'] ?? '');
                                    $resolvedNumber = (string) ($diag['resolved_number'] ?? '');
                                    $resolvedBank = (string) ($diag['bank_name'] ?? '');
                                @endphp
                                <div wire:key="pay-acct-{{ $m->value }}" class="rounded-2xl border {{ $isIncompleteBank ? 'border-slot-danger-fg/40' : ($missingName ? 'border-slot-waitlist-border/70' : 'border-myres-border') }} bg-myres-surface p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-myres-ink sm:text-sm">{{ $m->label() }}</span>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($isIncompleteBank)
                                                <span class="inline-flex items-center rounded-full bg-slot-danger-bg px-2.5 py-0.5 text-[11px] font-bold text-slot-danger-fg">
                                                    Incomplete — add Bank Name &amp; Account # or QR
                                                </span>
                                            @elseif (! $isConfigured)
                                                <span class="inline-flex items-center rounded-full bg-slot-waitlist-bg px-2.5 py-0.5 text-[11px] font-bold text-slot-waitlist-fg">
                                                    Add {{ $usesBankDigits ? 'Account #' : 'Mobile #' }} or QR
                                                </span>
                                            @elseif ($missingName)
                                                <span class="inline-flex items-center rounded-full bg-slot-waitlist-bg px-2.5 py-0.5 text-[11px] font-bold text-slot-waitlist-fg">
                                                    Add Registered Account Name
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-slot-available-bg px-2.5 py-0.5 text-[11px] font-bold text-slot-available-fg">
                                                    Configured
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($missingName && $isConfigured)
                                        <p class="mt-2 rounded-lg border border-slot-waitlist-border/50 bg-slot-waitlist-bg/60 px-3 py-2 text-[11px] leading-relaxed text-slot-waitlist-fg">
                                            No registered account name set yet for <strong>{{ $m->shortLabel() }}</strong>. Adding the exact account holder name helps customers verify transfers when your e-wallet/bank name differs from your store name.
                                        </p>
                                    @endif

                                    <div class="mt-3 grid grid-cols-1 gap-3 {{ $isBank ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
                                        @if ($isBank)
                                            <div>
                                                <label for="pay-bank-{{ $m->value }}" class="block text-[11px] font-semibold text-myres-charcoal">Bank Name</label>
                                                <input
                                                    id="pay-bank-{{ $m->value }}"
                                                    type="text"
                                                    minlength="2"
                                                    maxlength="60"
                                                    wire:model.live.debounce.300ms="paymentAccounts.{{ $m->value }}.bank_name"
                                                    placeholder="e.g. BDO, BPI, UnionBank"
                                                    class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-ink placeholder:text-myres-muted/50 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                                >
                                                @error("paymentAccounts.{$m->value}.bank_name") <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                            </div>
                                        @endif
                                        <div>
                                            <label for="pay-name-{{ $m->value }}" class="block text-[11px] font-semibold text-myres-charcoal">Registered Account Name</label>
                                            <input
                                                id="pay-name-{{ $m->value }}"
                                                type="text"
                                                minlength="2"
                                                maxlength="100"
                                                wire:model.live.debounce.300ms="paymentAccounts.{{ $m->value }}.account_name"
                                                placeholder="{{ trim($gcashAccountName) !== '' ? 'Inherits default: '.trim($gcashAccountName) : 'e.g. Juan Dela Cruz (as registered on '.$m->shortLabel().')' }}"
                                                class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-ink placeholder:text-myres-muted/50 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                            >
                                            @error("paymentAccounts.{$m->value}.account_name") <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label for="pay-num-{{ $m->value }}" class="block text-[11px] font-semibold text-myres-charcoal">{{ $usesBankDigits ? 'Account / Mobile #' : 'Mobile #' }}</label>
                                            <input
                                                id="pay-num-{{ $m->value }}"
                                                type="tel"
                                                inputmode="numeric"
                                                @if (! $usesBankDigits) pattern="09[0-9]{9}" minlength="11" data-ph-mobile title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09178001122)" @else data-max-digits="20" @endif
                                                maxlength="20"
                                                data-digits-only
                                                wire:model.live.debounce.300ms="paymentAccounts.{{ $m->value }}.account_number"
                                                placeholder="{{ $isBank ? 'e.g. 001234567890' : ($usesBankDigits ? (trim($gcashAccountNumber) !== '' ? 'Inherits default: '.trim($gcashAccountNumber) : 'e.g. 019283746512') : (trim($gcashAccountNumber) !== '' ? 'Inherits default: '.trim($gcashAccountNumber) : '09178001122')) }}"
                                                class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs text-myres-ink placeholder:font-sans placeholder:text-myres-muted/50 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                            >
                                            @error("paymentAccounts.{$m->value}.account_number") <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    {{-- Integrated Optional QR Upload Row --}}
                                    <div class="mt-3 flex flex-col gap-2 border-t border-myres-border/70 pt-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <label for="pay-qr-input-{{ $m->value }}" class="text-[11px] font-semibold text-myres-charcoal">
                                                    {{ $m->shortLabel() }} QR Code Image <span class="font-normal text-myres-muted">(Optional)</span>
                                                </label>
                                                @if ($existingQrUrl)
                                                    <a href="{{ $existingQrUrl }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-myres-accent hover:underline">View Current QR ↗</a>
                                                    <button type="button" wire:click="removePaymentQr('{{ $m->value }}')" class="cursor-pointer text-[11px] font-bold text-slot-danger-fg hover:underline">Remove</button>
                                                @endif
                                            </div>
                                            <input
                                                id="pay-qr-input-{{ $m->value }}"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                wire:model="paymentQrUploads.{{ $m->value }}"
                                                class="mt-1.5 block w-full text-[11px] text-myres-muted file:mr-2.5 file:min-h-9 file:cursor-pointer file:rounded-lg file:border-0 file:bg-myres-ink file:px-3 file:text-[11px] file:font-bold file:text-white"
                                            >
                                            @error("paymentQrUploads.{$m->value}") <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    @if ($resolvedName !== '' || $resolvedNumber !== '' || $resolvedBank !== '')
                                        <div class="mt-2.5 rounded-lg bg-myres-subtle/80 px-3 py-1.5 text-[11px] text-myres-muted">
                                            <span class="font-semibold text-myres-charcoal">Customer preview:</span>
                                            @if ($resolvedBank !== '') {{ $resolvedBank }} · @endif
                                            @if ($resolvedName !== '') <strong class="text-myres-ink">{{ $resolvedName }}</strong> @endif
                                            @if ($resolvedName !== '' && $resolvedNumber !== '') · @endif
                                            @if ($resolvedNumber !== '') <span class="font-mono font-semibold text-myres-accent tabular-nums">{{ $resolvedNumber }}</span> @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Bookable Units Toggle, Rename & Rates --}}
            <div class="rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
                <h2 class="text-base font-bold text-myres-ink">{{ $business->unitLabelPlural() }} &amp; Pricing</h2>
                <p class="mt-1 text-xs text-myres-muted">Set each {{ strtolower($business->unit_label) }} to <strong>Per Hour / Slot</strong> (e.g. courts, rooms, chairs) or <strong>Per Table · Consumable</strong> (e.g. study hub / cafe tables where the reservation payment is 100% consumable toward coffee, snacks &amp; orders).</p>

                @if ($unitError)
                    <div role="alert" class="mt-4 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                        {{ $unitError }}
                    </div>
                @endif

                <x-myres.section-divider class="my-4" />

                <div class="divide-y divide-myres-border">
                    @foreach ($unitsState as $index => $unitRow)
                        @php
                            $rowIsConsumable = ($unitRow['pricing_model'] ?? 'per_hour') === 'per_table_consumable';
                            $unitModelForBadge = $unitsById->get($unitRow['id']);
                        @endphp
                        <div wire:key="unit-setting-{{ $unitRow['id'] }}" class="flex flex-col gap-3 py-4">
                            @if ($unitModelForBadge?->room_type)
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full bg-myres-accent-soft px-2.5 py-0.5 text-[10px] font-bold text-myres-accent">
                                        {{ $unitModelForBadge->roomTypeBadge() }}
                                    </span>
                                </div>
                            @endif
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-myres-muted">Name</label>
                                    <input
                                        type="text"
                                        minlength="2"
                                        maxlength="80"
                                        required
                                        wire:model="unitsState.{{ $index }}.name"
                                        aria-label="Name for {{ $unitRow['name'] }}"
                                        class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-bold text-myres-ink"
                                    >
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-myres-muted">Details / Type</label>
                                    <input
                                        type="text"
                                        wire:model="unitsState.{{ $index }}.description"
                                        placeholder="e.g. Good for 4 · Outlets"
                                        aria-label="Description for {{ $unitRow['name'] }}"
                                        class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal"
                                    >
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-myres-muted">Billing Mode</label>
                                    <select
                                        wire:model.live="unitsState.{{ $index }}.pricing_model"
                                        aria-label="Billing mode for {{ $unitRow['name'] }}"
                                        class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 text-xs font-semibold text-myres-ink"
                                    >
                                        @foreach ($pricingModels as $modelCase)
                                            <option value="{{ $modelCase->value }}">{{ $modelCase->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    @php
                                        $rowPricingVal = $unitRow['pricing_model'] ?? 'per_hour';
                                        $rowRateLabel = match ($rowPricingVal) {
                                            'per_table_consumable' => 'Consumable (₱)',
                                            'per_day' => 'Rate / Night (₱)',
                                            'per_month' => 'Rate / Month (₱)',
                                            'short_time' => 'Base Rate (₱)',
                                            default => 'Rate / Hr (₱)',
                                        };
                                    @endphp
                                    <label class="block text-[11px] font-semibold text-myres-muted">{{ $rowRateLabel }}</label>
                                    <input
                                        type="number"
                                        min="0"
                                        step="1"
                                        wire:model="unitsState.{{ $index }}.rate"
                                        aria-label="Rate for {{ $unitRow['name'] }}"
                                        class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 font-mono text-xs font-bold text-myres-ink"
                                    >
                                </div>
                                <div class="sm:col-span-1">
                                    <label class="block text-[11px] font-semibold text-myres-muted">Cap.</label>
                                    <input
                                        type="number"
                                        min="1"
                                        max="500"
                                        wire:model="unitsState.{{ $index }}.capacity"
                                        aria-label="Capacity for {{ $unitRow['name'] }}"
                                        class="mt-1 min-h-10 w-full rounded-xl border border-myres-border bg-myres-subtle px-2 font-mono text-xs font-bold text-myres-ink"
                                    >
                                </div>
                                <div class="sm:col-span-5">
                                    <label for="unit-room-type-{{ $unitRow['id'] }}" class="block text-[11px] font-semibold text-myres-muted">Room / Space Type (Optional)</label>
                                    <select
                                        id="unit-room-type-{{ $unitRow['id'] }}"
                                        wire:model="unitsState.{{ $index }}.room_type"
                                        aria-label="Room or space type for {{ $unitRow['name'] }}"
                                        class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 text-xs font-semibold text-myres-ink focus:border-myres-accent focus:outline-none"
                                    >
                                        <option value="">None / General</option>
                                        @foreach (\App\Enums\RoomType::groupedOptions() as $groupLabel => $types)
                                            <optgroup label="{{ $groupLabel }}">
                                                @foreach ($types as $type)
                                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    @error("unitsState.{$index}.room_type") <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-4">
                                    <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-xs font-semibold text-myres-charcoal">
                                        <input type="checkbox" wire:model="unitsState.{{ $index }}.is_active" class="h-5 w-5 accent-myres-accent">
                                        <span>Active &amp; Bookable</span>
                                    </label>
                                    @if ($rowIsConsumable)
                                        <span class="inline-flex items-center rounded-full border border-slot-available-border/50 bg-slot-available-bg px-3 py-1 text-[11px] font-bold text-slot-available-fg">
                                            Flat ₱{{ number_format((float) ($unitRow['rate'] ?? 0), 0) }} consumable per {{ strtolower($business->unit_label) }} · Credited to coffee/snacks
                                        </span>
                                    @elseif (($unitRow['pricing_model'] ?? 'per_hour') === 'per_hour')
                                        <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-xs font-semibold text-myres-charcoal">
                                            <input type="checkbox" wire:model.live="unitsState.{{ $index }}.allow_half_hour" class="h-5 w-5 accent-myres-accent">
                                            <span>Allow 30-Min Upsell</span>
                                        </label>
                                        @if (! empty($unitRow['allow_half_hour']))
                                            <div class="inline-flex items-center gap-1.5">
                                                <label class="text-[11px] font-semibold text-myres-muted">30m Rate (₱)</label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    step="1"
                                                    wire:model="unitsState.{{ $index }}.half_hour_rate"
                                                    placeholder="e.g. 180"
                                                    aria-label="30-minute rate for {{ $unitRow['name'] }}"
                                                    class="min-h-9 w-24 rounded-lg border border-myres-border bg-myres-subtle px-2 font-mono text-xs font-bold text-myres-ink"
                                                >
                                            </div>
                                        @endif
                                    @endif

                                    @if (in_array('per_day', $enabledBookingModes, true) && ($unitRow['pricing_model'] ?? '') !== 'per_day')
                                        <div class="inline-flex items-center gap-1.5">
                                            <label class="text-[11px] font-semibold text-myres-muted">Optional Daily (₱)</label>
                                            <input type="number" min="0" step="1" wire:model="unitsState.{{ $index }}.daily_rate" placeholder="e.g. 1500" class="min-h-9 w-24 rounded-lg border border-myres-border bg-myres-subtle px-2 font-mono text-xs font-bold text-myres-ink">
                                        </div>
                                    @endif

                                    @if (in_array('per_month', $enabledBookingModes, true) && ($unitRow['pricing_model'] ?? '') !== 'per_month')
                                        <div class="inline-flex items-center gap-1.5">
                                            <label class="text-[11px] font-semibold text-myres-muted">Optional Monthly (₱)</label>
                                            <input type="number" min="0" step="1" wire:model="unitsState.{{ $index }}.monthly_rate" placeholder="e.g. 12000" class="min-h-9 w-28 rounded-lg border border-myres-border bg-myres-subtle px-2 font-mono text-xs font-bold text-myres-ink">
                                        </div>
                                    @endif
                                </div>
                                <button
                                    type="button"
                                    wire:click="promptDeleteUnit({{ $unitRow['id'] }})"
                                    class="min-h-10 cursor-pointer rounded-lg px-2.5 text-xs font-semibold text-slot-danger-fg hover:bg-slot-danger-bg"
                                >
                                    Delete Unused
                                </button>
                            </div>

                            @if (count($enabledBookingModes) > 1 || $hasLodgingModeSelected)
                                <div class="rounded-xl border border-myres-border/70 bg-myres-subtle/40 px-3 py-2.5">
                                    <span class="block text-[10px] font-bold tracking-wide text-myres-muted uppercase">Allowed Reservation Modes for {{ $unitRow['name'] }}</span>
                                    <div class="mt-1.5 flex flex-wrap gap-2">
                                        @foreach ($pricingModels as $modeCase)
                                            @if (in_array($modeCase->value, $enabledBookingModes, true))
                                                <label wire:key="unit-{{ $unitRow['id'] }}-mode-{{ $modeCase->value }}" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-myres-border bg-myres-surface px-2.5 py-1 text-[11px] font-semibold text-myres-charcoal">
                                                    <input type="checkbox" wire:model.live="unitsState.{{ $index }}.enabled_booking_modes" value="{{ $modeCase->value }}" class="h-3.5 w-3.5 accent-myres-accent">
                                                    <span>{{ $modeCase->shortLabel() }}</span>
                                                </label>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if (in_array('short_time', $enabledBookingModes, true) && in_array('short_time', $unitRow['enabled_booking_modes'] ?? $enabledBookingModes, true))
                                @php
                                    $unitModelForPkgs = $unitsById->get($unitRow['id']);
                                    $unitPkgs = $unitModelForPkgs?->ratePackages ?? collect();
                                @endphp
                                <div class="rounded-xl border border-myres-border/80 bg-myres-subtle/50 p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold tracking-wide text-myres-ink uppercase">Custom Duration / Short-Time Packages</span>
                                        <button
                                            type="button"
                                            wire:click="seedDefaultPackages({{ $unitRow['id'] }})"
                                            class="min-h-8 cursor-pointer rounded-lg border border-myres-border bg-myres-surface px-2.5 text-[11px] font-bold text-myres-accent hover:border-myres-accent"
                                        >
                                            + Add 3h / 6h / 12h / 24h Presets
                                        </button>
                                    </div>
                                    @if ($unitPkgs->isNotEmpty())
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            @foreach ($unitPkgs as $pkg)
                                                <div wire:key="unit-pkg-{{ $pkg->id }}" class="inline-flex items-center gap-2 rounded-lg border border-myres-border bg-myres-surface px-2.5 py-1.5 text-xs {{ $pkg->is_active ? '' : 'opacity-55' }}">
                                                    <span class="font-semibold text-myres-ink">{{ $pkg->label }}</span>
                                                    <span class="font-mono text-[10px] text-myres-muted">({{ $pkg->durationLabel() }})</span>
                                                    <span class="font-mono text-[11px] font-bold text-myres-accent">{{ $pkg->formattedPrice() }}</span>
                                                    <button type="button" wire:click="toggleRatePackage({{ $pkg->id }})" class="cursor-pointer text-[10px] font-bold text-myres-muted hover:text-myres-ink">{{ $pkg->is_active ? 'Pause' : 'Enable' }}</button>
                                                    <button type="button" wire:click="deleteRatePackage({{ $pkg->id }})" class="cursor-pointer text-[10px] font-bold text-slot-danger-fg hover:underline">Remove</button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="mt-1.5 text-[11px] text-myres-muted">No custom duration packages configured for this {{ strtolower($business->unit_label) }} yet.</p>
                                    @endif

                                    <div class="mt-2.5 flex flex-wrap items-end gap-2">
                                        <div class="min-w-36 flex-1">
                                            <label class="block text-[10px] font-semibold text-myres-muted">Package Label</label>
                                            <input type="text" maxlength="80" wire:model="newPackages.{{ $unitRow['id'] }}.label" placeholder="e.g. 5 Hours Stay or Overnight 12h" class="mt-0.5 min-h-9 w-full rounded-lg border border-myres-border bg-myres-surface px-2.5 text-xs">
                                        </div>
                                        <div class="w-24">
                                            <label class="block text-[10px] font-semibold text-myres-muted">Hours (1–24)</label>
                                            <input type="number" min="1" max="24" step="1" wire:model="newPackages.{{ $unitRow['id'] }}.duration_hours" placeholder="3" class="mt-0.5 min-h-9 w-full rounded-lg border border-myres-border bg-myres-surface px-2 font-mono text-xs font-bold">
                                        </div>
                                        <div class="w-24">
                                            <label class="block text-[10px] font-semibold text-myres-muted">Price (₱)</label>
                                            <input type="number" min="0" step="1" wire:model="newPackages.{{ $unitRow['id'] }}.price" class="mt-0.5 min-h-9 w-full rounded-lg border border-myres-border bg-myres-surface px-2 font-mono text-xs font-bold">
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="addRatePackage({{ $unitRow['id'] }})"
                                            class="min-h-9 cursor-pointer rounded-lg bg-myres-accent px-3 text-xs font-bold text-white hover:bg-myres-accent-hover"
                                        >
                                            Add Package
                                        </button>
                                    </div>
                                    @if ($packageError)
                                        <p class="mt-1 text-xs text-slot-danger-fg">{{ $packageError }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <x-myres.button type="submit" variant="primary" :arrow="true">
                    Save Business Settings
                </x-myres.button>
            </div>
        </form>

        {{-- Add New Bookable Unit (Self-Service) --}}
        <div class="mt-8 rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
            <h2 class="text-base font-bold text-myres-ink">Add New {{ $business->unit_label }}</h2>
            <p class="mt-1 text-xs text-myres-muted">Add another court, room, table, chair, or hall directly without waiting for admin intervention.</p>

            <form wire:submit="addUnit" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-3">
                    <label for="new-unit-name" class="block text-xs font-semibold text-myres-charcoal">{{ $business->unit_label }} Name</label>
                    <input id="new-unit-name" type="text" minlength="2" maxlength="80" wire:model="newUnitName" required placeholder="e.g. Table 1 or Court 3" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal">
                    @error('newUnitName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-3">
                    <label for="new-unit-desc" class="block text-xs font-semibold text-myres-charcoal">Description (Optional)</label>
                    <input id="new-unit-desc" type="text" wire:model="newUnitDescription" placeholder="e.g. 4-Seater · Power Outlets" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal">
                </div>
                <div class="sm:col-span-3">
                    <label for="new-unit-pricing" class="block text-xs font-semibold text-myres-charcoal">Billing Mode</label>
                    <select id="new-unit-pricing" wire:model.live="newUnitPricingModel" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-ink">
                        @foreach ($pricingModels as $modelCase)
                            <option value="{{ $modelCase->value }}">{{ $modelCase->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="new-unit-rate" class="block text-xs font-semibold text-myres-charcoal">{{ $newUnitPricingModel === 'per_table_consumable' ? 'Consumable (₱)' : 'Rate / Hr (₱)' }}</label>
                    <input id="new-unit-rate" type="number" min="0" step="1" wire:model="newUnitRate" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs font-bold text-myres-ink">
                    @error('newUnitRate') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-1">
                    <label for="new-unit-cap" class="block text-xs font-semibold text-myres-charcoal">Cap.</label>
                    <input id="new-unit-cap" type="number" min="1" max="500" wire:model="newUnitCapacity" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-2 font-mono text-xs font-bold text-myres-ink">
                    @error('newUnitCapacity') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-5">
                    <label for="new-unit-room-type" class="block text-xs font-semibold text-myres-charcoal">Room / Space Type (Optional)</label>
                    <select id="new-unit-room-type" wire:model="newUnitRoomType" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-ink focus:border-myres-accent focus:outline-none">
                        <option value="">None / General</option>
                        @foreach (\App\Enums\RoomType::groupedOptions() as $groupLabel => $types)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('newUnitRoomType') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-end justify-end sm:col-span-7">
                    <x-myres.button type="submit" variant="secondary">
                        + Add {{ $business->unit_label }}
                    </x-myres.button>
                </div>
            </form>
        </div>

        {{-- Business Promos Manager (REQ-05) --}}
        <div class="mt-8 rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-myres-ink">Promos &amp; Special Offers</h2>
                    <p class="mt-1 text-xs text-myres-muted">Publish promos (e.g. 3+1 hours, free water, morning discounts) shown live on your storefront and directory listing.</p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" wire:click="applyPromoPreset('3plus1')" class="min-h-9 cursor-pointer rounded-full border border-myres-border bg-myres-subtle px-3 text-[11px] font-semibold text-myres-charcoal hover:border-myres-accent">3+1 Hrs</button>
                    <button type="button" wire:click="applyPromoPreset('water')" class="min-h-9 cursor-pointer rounded-full border border-myres-border bg-myres-subtle px-3 text-[11px] font-semibold text-myres-charcoal hover:border-myres-accent">Free Water</button>
                    <button type="button" wire:click="applyPromoPreset('morning')" class="min-h-9 cursor-pointer rounded-full border border-myres-border bg-myres-subtle px-3 text-[11px] font-semibold text-myres-charcoal hover:border-myres-accent">Early Bird</button>
                </div>
            </div>

            <form wire:submit="addPromo" class="mt-4 space-y-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="promo-title" class="block text-xs font-semibold text-myres-charcoal">Promo Headline</label>
                        <input id="promo-title" type="text" wire:model="promoTitle" required placeholder="e.g. 3+1 Hours Barkada Promo" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal">
                        @error('promoTitle') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="promo-badge" class="block text-xs font-semibold text-myres-charcoal">Short Badge (Optional)</label>
                        <input id="promo-badge" type="text" wire:model="promoBadge" placeholder="e.g. 3+1 HRS" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs uppercase text-myres-charcoal">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label for="promo-desc" class="block text-xs font-semibold text-myres-charcoal">Details (Optional)</label>
                        <input id="promo-desc" type="text" wire:model="promoDescription" placeholder="Conditions or freebie details" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal">
                    </div>
                    <div>
                        <label for="promo-start" class="block text-xs font-semibold text-myres-charcoal">Starts On</label>
                        <input id="promo-start" type="date" wire:model="promoStartsOn" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 font-mono text-xs text-myres-charcoal">
                        @error('promoStartsOn') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="promo-end" class="block text-xs font-semibold text-myres-charcoal">Ends On</label>
                        <input id="promo-end" type="date" wire:model="promoEndsOn" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-2.5 font-mono text-xs text-myres-charcoal">
                        @error('promoEndsOn') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end">
                    <x-myres.button type="submit" variant="primary">Publish Promo</x-myres.button>
                </div>
            </form>

            @if ($promos->isNotEmpty())
                <x-myres.section-divider class="my-5" />
                <ul class="divide-y divide-myres-border">
                    @foreach ($promos as $promo)
                        <li wire:key="owner-promo-{{ $promo->id }}" class="flex flex-col justify-between gap-3 py-3 sm:flex-row sm:items-center">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($promo->badge_text)
                                        <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-myres-accent">{{ $promo->badge_text }}</span>
                                    @endif
                                    <span class="text-sm font-bold text-myres-ink">{{ $promo->title }}</span>
                                    <x-myres.status-pill :variant="$promo->is_active ? 'confirmed' : 'default'">
                                        {{ $promo->is_active ? 'Live' : 'Paused' }}
                                    </x-myres.status-pill>
                                </div>
                                @if ($promo->description)
                                    <p class="mt-0.5 text-xs text-myres-muted">{{ $promo->description }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="togglePromo({{ $promo->id }})" class="min-h-10 cursor-pointer rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal hover:border-myres-accent">
                                    {{ $promo->is_active ? 'Pause' : 'Activate' }}
                                </button>
                                <button type="button" wire:click="deletePromo({{ $promo->id }})" class="min-h-10 cursor-pointer rounded-xl px-3 text-xs font-semibold text-slot-danger-fg hover:bg-slot-danger-bg">
                                    Delete
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Facility Showroom Media Manager (Owner CMS) --}}
        <div id="showroom-manager" class="mt-8 scroll-mt-24 rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-myres-ink">Facility Showroom Media Manager</h2>
                    <p class="mt-1 text-xs text-myres-muted">Upload, caption, categorize, tag by bookable {{ strtolower($business->unit_label) }}, reorder, and toggle photos shown in your public Facility Showroom.</p>
                </div>
                <span class="rounded-full bg-myres-accent-soft px-3 py-1 font-mono text-[11px] font-bold text-myres-accent tabular-nums">
                    {{ count($showroomPhotos) }} / {{ \App\Services\ShowroomMediaService::MAX_PHOTOS_PER_BUSINESS }} photos
                </span>
            </div>

            @if ($showroomError)
                <div role="alert" class="mt-4 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                    {{ $showroomError }}
                </div>
            @endif

            <x-myres.section-divider class="my-5" />

            <form wire:submit="addShowroomPhoto" class="space-y-3.5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <label for="showroom-upload" class="block text-xs font-semibold text-myres-charcoal">Facility Photo <span class="text-slot-danger-fg">*</span></label>
                        <input
                            id="showroom-upload"
                            type="file"
                            accept="image/*"
                            wire:model="showroomPhotoUpload"
                            class="mt-1 block w-full text-xs text-myres-muted file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-myres-accent file:px-3.5 file:text-xs file:font-bold file:text-white hover:file:bg-myres-accent-hover"
                        >
                        @error('showroomPhotoUpload') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-4">
                        <label for="showroom-caption" class="block text-xs font-semibold text-myres-charcoal">Caption <span class="text-slot-danger-fg">*</span></label>
                        <input
                            id="showroom-caption"
                            type="text"
                            wire:model="showroomCaption"
                            required
                            placeholder="e.g. Main Lounge · Natural daylight & seating"
                            class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                        >
                        @error('showroomCaption') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-3">
                        <label for="showroom-category" class="block text-xs font-semibold text-myres-charcoal">Space Category</label>
                        <input
                            id="showroom-category"
                            type="text"
                            list="showroom-category-presets"
                            wire:model="showroomCategory"
                            required
                            class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                        >
                        <datalist id="showroom-category-presets">
                            @foreach ($showroomCategories as $catPreset)
                                <option value="{{ $catPreset }}"></option>
                            @endforeach
                        </datalist>
                        @error('showroomCategory') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex flex-wrap items-center gap-4">
                        <div>
                            <label for="showroom-unit" class="block text-xs font-semibold text-myres-charcoal">Tag Bookable {{ $business->unit_label }} (Optional)</label>
                            <select
                                id="showroom-unit"
                                wire:model="showroomUnitId"
                                class="mt-1 min-h-11 rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                                <option value="">General Facility / Amenity</option>
                                @foreach ($unitsById as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }} (Cap {{ $u->capacity }})</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 pt-4 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model="showroomVisible" class="h-4 w-4 accent-myres-accent">
                            <span>Visible in public showroom</span>
                        </label>
                    </div>

                    <x-myres.button type="submit" variant="primary" :arrow="true" wire:loading.attr="disabled" wire:target="addShowroomPhoto,showroomPhotoUpload">
                        <span wire:loading.remove wire:target="addShowroomPhoto,showroomPhotoUpload">Upload Showroom Photo</span>
                        <span wire:loading wire:target="addShowroomPhoto,showroomPhotoUpload">Uploading…</span>
                    </x-myres.button>
                </div>

                @if ($showroomPhotoUpload && method_exists($showroomPhotoUpload, 'temporaryUrl'))
                    <div class="overflow-hidden rounded-2xl border border-myres-border bg-myres-subtle p-2">
                        <img src="{{ $showroomPhotoUpload->temporaryUrl() }}" alt="Showroom upload preview" class="max-h-44 w-full rounded-xl object-contain">
                    </div>
                @endif
            </form>

            @if (count($showroomPhotos) > 0)
                <x-myres.section-divider class="my-5" />
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($showroomPhotos as $photo)
                        @php $taggedUnit = $photo['bookable_unit_id'] ? ($unitsById[$photo['bookable_unit_id']] ?? null) : null; @endphp
                        <div wire:key="cms-showroom-{{ $photo['id'] }}" class="flex flex-col justify-between gap-3 rounded-2xl border border-myres-border bg-myres-subtle/60 p-3.5">
                            <div class="flex gap-3">
                                <img
                                    src="{{ route('businesses.showroom-photo', ['business' => $business->slug, 'photoId' => $photo['id']]) }}"
                                    alt="{{ $photo['caption'] }}"
                                    class="h-20 w-24 shrink-0 rounded-xl border border-myres-border object-cover {{ $photo['is_visible'] ? '' : 'opacity-50 grayscale' }}"
                                >
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-full bg-myres-accent-soft px-2 py-0.5 font-mono text-[10px] font-bold text-myres-accent">{{ $photo['category'] }}</span>
                                        <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $photo['is_visible'] ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-blocked-bg text-slot-blocked-fg' }}">
                                            {{ $photo['is_visible'] ? 'Visible' : 'Hidden' }}
                                        </span>
                                    </div>
                                    <p class="mt-1 line-clamp-2 text-xs font-bold text-myres-ink">{{ $photo['caption'] }}</p>
                                    @if ($taggedUnit)
                                        <p class="mt-0.5 font-mono text-[10px] text-myres-muted">Linked: {{ $taggedUnit->name }}</p>
                                    @endif
                                </div>
                            </div>

                            @if ($editingShowroomPhotoId === $photo['id'])
                                <form wire:submit="saveShowroomPhoto" class="space-y-2 rounded-xl border border-myres-accent/35 bg-myres-surface p-3">
                                    <input type="text" wire:model="editShowroomCaption" required placeholder="Caption" class="min-h-10 w-full rounded-lg border border-myres-border bg-myres-subtle px-2.5 text-xs">
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" list="showroom-category-presets" wire:model="editShowroomCategory" required placeholder="Category" class="min-h-10 w-full rounded-lg border border-myres-border bg-myres-subtle px-2.5 text-xs">
                                        <select wire:model="editShowroomUnitId" class="min-h-10 w-full rounded-lg border border-myres-border bg-myres-subtle px-2 text-xs">
                                            <option value="">General Facility</option>
                                            @foreach ($unitsById as $u)
                                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="flex justify-end gap-1.5">
                                        <button type="button" wire:click="cancelEditShowroomPhoto" class="min-h-9 cursor-pointer rounded-lg border border-myres-border px-3 text-xs font-semibold text-myres-muted">Cancel</button>
                                        <button type="submit" class="min-h-9 cursor-pointer rounded-lg bg-myres-accent px-3 text-xs font-bold text-white">Save</button>
                                    </div>
                                </form>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-1.5 border-t border-myres-border pt-2.5">
                                <div class="flex items-center gap-1">
                                    <button type="button" wire:click="reorderShowroomPhoto('{{ $photo['id'] }}', 'up')" @disabled($loop->first) class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-myres-border bg-myres-surface text-xs font-bold text-myres-charcoal hover:border-myres-accent disabled:opacity-35" title="Move up" aria-label="Move photo up">↑</button>
                                    <button type="button" wire:click="reorderShowroomPhoto('{{ $photo['id'] }}', 'down')" @disabled($loop->last) class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-myres-border bg-myres-surface text-xs font-bold text-myres-charcoal hover:border-myres-accent disabled:opacity-35" title="Move down" aria-label="Move photo down">↓</button>
                                    <button type="button" wire:click="startEditShowroomPhoto('{{ $photo['id'] }}')" class="min-h-9 cursor-pointer rounded-lg border border-myres-border bg-myres-surface px-2.5 text-[11px] font-bold text-myres-charcoal hover:border-myres-accent">Edit</button>
                                    <button type="button" wire:click="toggleShowroomPhotoVisibility('{{ $photo['id'] }}')" class="min-h-9 cursor-pointer rounded-lg border border-myres-border bg-myres-surface px-2.5 text-[11px] font-bold text-myres-charcoal hover:border-myres-accent">
                                        {{ $photo['is_visible'] ? 'Hide' : 'Show' }}
                                    </button>
                                </div>
                                <button type="button" wire:click="deleteShowroomPhoto('{{ $photo['id'] }}')" class="min-h-9 cursor-pointer rounded-lg px-2.5 text-[11px] font-bold text-slot-danger-fg hover:bg-slot-danger-bg">
                                    Delete
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- SaaS Subscription Billing & Renewal Proof Upload (REQ-03) --}}
        <div id="subscription-renewal" class="mt-8 scroll-mt-24 rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
                <div>
                    <h2 class="text-base font-bold text-myres-ink">Platform Subscription &amp; Renewal Proof</h2>
                    <p class="mt-1 text-xs text-myres-muted">Status: <strong class="font-mono text-myres-ink">{{ $business->subscriptionBadgeText() }}</strong> · Flat ₱700/month with 0% commission.</p>
                </div>
            </div>
            <livewire:owner.subscription-renewal-form :business="$business" :wire:key="'owner-settings-renewal-'.$business->id" />
        </div>

        {{-- Delete Unused Unit Confirmation Alert --}}
        @if ($confirmingDeleteUnitId !== null)
            <div
                class="myres-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
                wire:click.self="cancelDeleteUnit"
            >
                <div
                    class="myres-sheet-enter w-full max-w-md rounded-t-[28px] border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-[28px] sm:p-6"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="delete-unit-alert-title"
                    aria-describedby="delete-unit-alert-desc"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slot-danger-bg text-slot-danger-fg" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 9v4m0 4h.01" />
                                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                                </svg>
                            </div>
                            <div>
                                <h3 id="delete-unit-alert-title" class="font-display text-lg font-bold tracking-tight text-myres-ink">
                                    Delete {{ $confirmingDeleteUnitName }}?
                                </h3>
                                <p id="delete-unit-alert-desc" class="mt-1 text-xs leading-relaxed text-myres-muted">
                                    Are you sure you want to permanently remove <strong class="font-semibold text-myres-ink">{{ $confirmingDeleteUnitName }}</strong>? This cannot be undone.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="cancelDeleteUnit"
                            class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-muted hover:border-myres-accent hover:text-myres-ink"
                            aria-label="Cancel delete"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                        </button>
                    </div>

                    <div class="mt-5 flex gap-3">
                        <button
                            type="button"
                            wire:click="cancelDeleteUnit"
                            class="min-h-11 flex-1 cursor-pointer rounded-[12px] border border-myres-border bg-myres-subtle px-4 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-ink"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            wire:click="confirmDeleteUnit"
                            wire:loading.attr="disabled"
                            wire:target="confirmDeleteUnit"
                            class="min-h-11 flex-1 cursor-pointer rounded-[12px] bg-slot-danger-fg px-4 text-xs font-bold text-white transition hover:opacity-90 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="confirmDeleteUnit">Confirm Delete</span>
                            <span wire:loading wire:target="confirmDeleteUnit">Deleting...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </section>
</div>
