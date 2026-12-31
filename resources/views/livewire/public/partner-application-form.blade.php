<div>
    @if ($submittedReferenceCode)
        <div class="myres-panel-enter rounded-[20px] border border-slot-available-border/35 bg-slot-available-bg/75 p-5">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slot-available-fg text-white" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 10.5l3.2 3.2L15 7"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h4 class="font-display text-base font-bold text-slot-available-fg">Application Received</h4>
                    <p class="mt-1 text-xs leading-relaxed text-myres-charcoal">
                        <strong>{{ $submittedBusinessName }}</strong> is now queued for admin approval with your 30-day free trial.
                    </p>
                    <div class="mt-2.5 inline-flex items-center gap-2 rounded-[10px] border border-slot-available-border/30 bg-myres-surface px-3 py-1.5 text-xs">
                        <span class="text-myres-muted">Reference:</span>
                        <span class="font-mono font-bold text-myres-ink tabular-nums">{{ $submittedReferenceCode }}</span>
                    </div>
                    <div class="mt-3">
                        <button
                            type="button"
                            wire:click="startAnother"
                            class="min-h-11 cursor-pointer text-xs font-bold text-myres-accent hover:underline"
                        >
                            Submit another venue
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @else
        @if ($rateLimitError)
            <div role="alert" class="mb-3 rounded-[14px] border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                {{ $rateLimitError }}
            </div>
        @endif

        <form
            x-data="{ ownerPassword: '', ownerPasswordConfirmation: '', showPass: false, showConfirm: false }"
            x-on:partner-app-submitted.window="ownerPassword = ''; ownerPasswordConfirmation = '';"
            @submit.prevent="$wire.submit(ownerPassword, ownerPasswordConfirmation)"
            class="space-y-3.5"
        >
            {{-- Anti-spam honeypot --}}
            <div class="hidden" aria-hidden="true">
                <label for="partner-website-hp">Website</label>
                <input id="partner-website-hp" type="text" wire:model="websiteHp" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div class="group">
                    <label for="pa-business-name" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Business / Venue Name <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="pa-business-name"
                        type="text"
                        minlength="2"
                        maxlength="120"
                        wire:model="businessName"
                        required
                        aria-required="true"
                        placeholder="e.g. Bayview Sports & Events"
                        class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                    @error('businessName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>

                <div class="group">
                    <label for="pa-category" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Industry <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="pa-category"
                        wire:model.live="category"
                        required
                        aria-required="true"
                        class="mt-1 min-h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($category === 'sports_court')
                <div class="rounded-2xl border border-myres-accent/35 bg-myres-accent-soft/45 p-3.5">
                    <span class="block text-xs font-bold text-myres-ink">
                        Specify Sport(s) Offered <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </span>
                    <p class="mt-0.5 text-[11px] text-myres-muted">
                        Choose the exact sport(s) played at your venue so customers searching for a specific sport (e.g. Badminton or Pickleball) find only matching venues.
                    </p>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach ($sportTypeOptions as $sportCase)
                            <label wire:key="pa-sport-{{ $sportCase->value }}" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ in_array($sportCase->value, $sportTypes, true) ? 'border-myres-accent bg-myres-surface text-myres-accent shadow-xs' : 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent/60' }}">
                                <input type="checkbox" wire:model.live="sportTypes" value="{{ $sportCase->value }}" class="h-4 w-4 shrink-0 rounded accent-myres-accent">
                                <span class="truncate">{{ $sportCase->shortLabel() }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('sportTypes') <p class="mt-1.5 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="rounded-2xl border border-myres-border bg-myres-subtle/60 p-3.5">
                <span class="block text-xs font-bold text-myres-charcoal">Reservation Type(s) You Offer <span class="text-slot-danger-fg" aria-hidden="true">*</span></span>
                <p class="mt-0.5 text-[11px] text-myres-muted">Pre-selected from your industry — select all that apply (you can change this anytime).</p>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach ($bookingModes as $modeCase)
                        <label wire:key="pa-mode-{{ $modeCase->value }}" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-myres-border bg-myres-surface px-3 py-1.5 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model="preferredBookingModes" value="{{ $modeCase->value }}" class="h-4 w-4 rounded accent-myres-accent">
                            <span>{{ $modeCase->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('preferredBookingModes') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-2xl border border-myres-border bg-myres-subtle/60 p-3.5">
                <span class="block text-xs font-bold text-myres-charcoal">Operating Hours <span class="text-slot-danger-fg" aria-hidden="true">*</span></span>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ ! $isOpen24Hours ? 'border-myres-accent bg-myres-accent-soft text-myres-accent' : 'border-myres-border bg-myres-surface text-myres-charcoal' }}">
                        <input type="radio" wire:model.live="isOpen24Hours" value="0" @checked(! $isOpen24Hours) class="h-4 w-4 accent-myres-accent">
                        <span>Normal Business Hours</span>
                    </label>
                    <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ $isOpen24Hours ? 'border-myres-accent bg-myres-accent-soft text-myres-accent' : 'border-myres-border bg-myres-surface text-myres-charcoal' }}">
                        <input type="radio" wire:model.live="isOpen24Hours" value="1" @checked($isOpen24Hours) class="h-4 w-4 accent-myres-accent">
                        <span>Open 24 Hours (Hotels / Stays)</span>
                    </label>
                </div>
                @if (! $isOpen24Hours)
                    <div class="mt-2.5 grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="pa-open-time" class="block text-[11px] font-semibold text-myres-charcoal">Opens At</label>
                            <input id="pa-open-time" type="time" wire:model="operatingOpenTime" required class="mt-1 h-11 w-full rounded-[12px] border border-myres-border bg-myres-surface px-3 font-mono text-xs text-myres-charcoal focus:border-myres-accent focus:outline-none">
                            @error('operatingOpenTime') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="pa-close-time" class="block text-[11px] font-semibold text-myres-charcoal">Closes At</label>
                            <input id="pa-close-time" type="time" wire:model="operatingCloseTime" required class="mt-1 h-11 w-full rounded-[12px] border border-myres-border bg-myres-surface px-3 font-mono text-xs text-myres-charcoal focus:border-myres-accent focus:outline-none">
                            @error('operatingCloseTime') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                <div class="group col-span-2 sm:col-span-1">
                    <label for="pa-unit-label" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Unit Type <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="pa-unit-label"
                        type="text"
                        wire:model="unitLabel"
                        required
                        aria-required="true"
                        placeholder="Court / Room"
                        class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                    @error('unitLabel') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>

                <div class="group">
                    <label for="pa-units-count" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Units <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="pa-units-count"
                        type="number"
                        inputmode="numeric"
                        min="1"
                        max="50"
                        step="1"
                        wire:model="unitsCount"
                        required
                        aria-required="true"
                        onkeydown="if (['e', 'E', '+', '-'].includes(event.key)) event.preventDefault();"
                        oninput="const base = String(this.value).split('.')[0]; this.value = base.replace(/\D/g, '');"
                        class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 font-mono text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                    @error('unitsCount') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>

                <div class="group">
                    <label for="pa-starting-rate" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Rate (₱) <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="pa-starting-rate"
                        type="number"
                        inputmode="numeric"
                        min="0"
                        max="100000"
                        step="1"
                        wire:model="startingRate"
                        required
                        aria-required="true"
                        onkeydown="if (['e', 'E', '+', '-'].includes(event.key)) event.preventDefault();"
                        oninput="const base = String(this.value).split('.')[0]; this.value = base.replace(/\D/g, '');"
                        class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 font-mono text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                    @error('startingRate') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="group">
                <label for="pa-address" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                    Location / City <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                </label>
                <input
                    id="pa-address"
                    type="text"
                    wire:model="address"
                    required
                    aria-required="true"
                    placeholder="Street, Barangay, City"
                    class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                >
                @error('address') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                <div class="group">
                    <label for="pa-contact-name" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Contact Person <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="pa-contact-name"
                        type="text"
                        minlength="2"
                        maxlength="100"
                        wire:model="contactName"
                        required
                        aria-required="true"
                        placeholder="Full Name"
                        class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                    @error('contactName') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>

                <div class="group">
                    <label for="pa-contact-phone" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Mobile Number <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="pa-contact-phone"
                        type="tel"
                        inputmode="numeric"
                        pattern="09[0-9]{9}"
                        minlength="11"
                        maxlength="20"
                        data-digits-only
                        data-ph-mobile
                        wire:model="contactPhone"
                        required
                        aria-required="true"
                        title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09170000000)"
                        placeholder="09170000000"
                        class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 font-mono text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                    <p class="mt-1 text-[11px] text-myres-muted">11-digit PH mobile (09XXXXXXXXX).</p>
                    @error('contactPhone') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>

                <div class="group">
                    <label for="pa-contact-email" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">
                        Work Email <span class="text-slot-danger-fg" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="pa-contact-email"
                        type="email"
                        wire:model="contactEmail"
                        required
                        aria-required="true"
                        placeholder="owner@company.ph"
                        class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                    >
                    @error('contactEmail') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="rounded-2xl border border-myres-border bg-myres-subtle/60 p-3.5">
                <span class="block text-xs font-bold text-myres-charcoal">Owner Portal Login Password <span class="text-slot-danger-fg" aria-hidden="true">*</span></span>
                <p class="mt-0.5 text-[11px] text-myres-muted">Set the password you'll use with your Work Email to sign in as soon as your business is approved.</p>
                <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="pa-owner-password" class="block text-[11px] font-semibold text-myres-charcoal">Password</label>
                        <div class="relative mt-1">
                            <input
                                id="pa-owner-password"
                                :type="showPass ? 'text' : 'password'"
                                minlength="8"
                                maxlength="128"
                                x-model="ownerPassword"
                                required
                                autocomplete="new-password"
                                placeholder="Minimum 8 characters"
                                class="h-11 w-full rounded-[12px] border border-myres-border bg-myres-surface px-3 pr-14 text-sm text-myres-charcoal placeholder:text-myres-muted/45 focus:border-myres-accent focus:outline-none"
                            >
                            <button type="button" @click="showPass = !showPass" class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer text-xs font-semibold text-myres-muted hover:text-myres-ink" x-text="showPass ? 'Hide' : 'Show'">Show</button>
                        </div>
                        @error('ownerPassword') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="pa-owner-password-confirm" class="block text-[11px] font-semibold text-myres-charcoal">Confirm Password</label>
                        <div class="relative mt-1">
                            <input
                                id="pa-owner-password-confirm"
                                :type="showConfirm ? 'text' : 'password'"
                                minlength="8"
                                maxlength="128"
                                x-model="ownerPasswordConfirmation"
                                required
                                autocomplete="new-password"
                                placeholder="Re-enter password"
                                class="h-11 w-full rounded-[12px] border border-myres-border bg-myres-surface px-3 pr-14 text-sm text-myres-charcoal placeholder:text-myres-muted/45 focus:border-myres-accent focus:outline-none"
                            >
                            <button type="button" @click="showConfirm = !showConfirm" class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer text-xs font-semibold text-myres-muted hover:text-myres-ink" x-text="showConfirm ? 'Hide' : 'Show'">Show</button>
                        </div>
                        @error('ownerPasswordConfirmation') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="group">
                <label for="pa-notes" class="block text-xs font-bold text-myres-charcoal transition-colors duration-200 group-focus-within:text-myres-accent">Notes (Optional)</label>
                <input
                    id="pa-notes"
                    type="text"
                    wire:model="notes"
                    placeholder="Operating hours, room types, or multiple branches"
                    class="mt-1 h-12 w-full rounded-[12px] border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                >
                @error('notes') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>

            <x-myres.button
                type="submit"
                variant="primary"
                :arrow="true"
                wire:loading.attr="disabled"
                wire:target="submit"
                class="w-full justify-between"
            >
                <span wire:loading.remove wire:target="submit">Submit 30-Day Free Trial Application</span>
                <span wire:loading wire:target="submit">Submitting…</span>
            </x-myres.button>
        </form>
    @endif
</div>
