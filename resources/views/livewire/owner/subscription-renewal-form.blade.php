<div class="space-y-4">
    <div class="rounded-2xl border border-rally-border bg-rally-subtle p-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-bold tracking-wider text-rally-ink uppercase">Official Subscription Channels (₱700 / Month)</span>
            <span class="font-mono font-bold text-rally-accent">0% Booking Cut</span>
        </div>
        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
            <div class="rounded-xl border border-rally-border bg-rally-surface px-3 py-2">
                <div class="font-bold text-rally-ink">GCash</div>
                <div class="font-mono text-[11px] text-rally-charcoal">09224689057</div>
            </div>
            <div class="rounded-xl border border-rally-border bg-rally-surface px-3 py-2">
                <div class="font-bold text-rally-ink">GoTyme</div>
                <div class="font-mono text-[11px] text-rally-charcoal">09224689057</div>
            </div>
            <div class="rounded-xl border border-rally-border bg-rally-surface px-3 py-2">
                <div class="font-bold text-rally-ink">MariBank</div>
                <div class="font-mono text-[11px] text-rally-charcoal">09224689057</div>
            </div>
        </div>
        <p class="mt-2 text-[11px] text-rally-muted">
            Account Name: <strong class="font-semibold text-rally-ink">Jude Alexes M. Ramas</strong> (same mobile number across all 3 digital banks). Upload your screenshot below so Super Admin can verify and extend your access.
        </p>
    </div>

    @if ($submitSuccess)
        <div role="status" class="rounded-2xl border border-slot-available-border bg-slot-available-bg px-4 py-3 text-xs font-bold text-slot-available-fg">
            {{ $submitSuccess }}
        </div>
    @endif

    @if ($submitError)
        <div role="alert" class="rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
            {{ $submitError }}
        </div>
    @endif

    <form wire:submit="submitProof" class="space-y-3.5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="sub-channel-{{ $this->getId() }}" class="block text-xs font-semibold text-rally-charcoal">Payment Channel</label>
                <select
                    id="sub-channel-{{ $this->getId() }}"
                    wire:model="paymentChannel"
                    class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 text-sm font-semibold text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                >
                    <option value="GCash">GCash (09224689057)</option>
                    <option value="GoTyme">GoTyme (09224689057)</option>
                    <option value="MariBank">MariBank (09224689057)</option>
                </select>
                @error('paymentChannel') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sub-months-{{ $this->getId() }}" class="block text-xs font-semibold text-rally-charcoal">Renewal Period</label>
                <select
                    id="sub-months-{{ $this->getId() }}"
                    wire:model.live="months"
                    class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 font-mono text-sm font-semibold text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                >
                    <option value="1">1 Month (+30 days) — ₱700</option>
                    <option value="2">2 Months (+60 days) — ₱1,400</option>
                    <option value="3">3 Months (+90 days) — ₱2,100</option>
                    <option value="6">6 Months (+180 days) — ₱4,200</option>
                    <option value="12">12 Months (+360 days) — ₱8,400</option>
                </select>
                @error('months') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label for="sub-ref-{{ $this->getId() }}" class="block text-xs font-semibold text-rally-charcoal">Transfer Reference Number</label>
                <input
                    id="sub-ref-{{ $this->getId() }}"
                    type="text"
                    wire:model="referenceNumber"
                    required
                    placeholder="e.g. GCASH-902819482"
                    class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 font-mono text-sm uppercase text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                >
                @error('referenceNumber') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sub-proof-{{ $this->getId() }}" class="block text-xs font-semibold text-rally-charcoal">Payment Screenshot (Required)</label>
                <input
                    id="sub-proof-{{ $this->getId() }}"
                    type="file"
                    accept="image/*"
                    wire:model="proofScreenshot"
                    required
                    class="mt-1 block w-full text-xs text-rally-muted file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-rally-ink file:px-3.5 file:text-xs file:font-bold file:text-white"
                >
                @error('proofScreenshot') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="sub-notes-{{ $this->getId() }}" class="block text-xs font-semibold text-rally-charcoal">Notes (Optional)</label>
            <input
                id="sub-notes-{{ $this->getId() }}"
                type="text"
                wire:model="notes"
                placeholder="e.g. Sent from owner's GCash account"
                class="mt-1 min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
            >
        </div>

        <x-rally.button type="submit" variant="primary" :arrow="true" class="w-full justify-between" wire:loading.attr="disabled" wire:target="submitProof,proofScreenshot">
            <span wire:loading.remove wire:target="submitProof,proofScreenshot">Submit ₱{{ number_format($expectedAmount, 0) }} Renewal Proof for Approval</span>
            <span wire:loading wire:target="submitProof,proofScreenshot">Uploading proof...</span>
        </x-rally.button>
    </form>

    @if ($recentPayments->isNotEmpty())
        <div class="rounded-2xl border border-rally-border bg-rally-subtle p-4">
            <div class="text-[11px] font-bold tracking-wider text-rally-muted uppercase">Recent Subscription Submissions</div>
            <ul class="mt-2.5 divide-y divide-rally-border text-xs">
                @foreach ($recentPayments as $pay)
                    <li wire:key="owner-sub-pay-{{ $pay->id }}" class="flex flex-wrap items-center justify-between gap-2 py-2 first:pt-0 last:pb-0">
                        <div>
                            <span class="font-mono font-bold text-rally-ink">{{ $pay->formattedAmount() }}</span>
                            <span class="text-rally-muted">· {{ $pay->payment_channel }}</span>
                            @if ($pay->reference_number)
                                <span class="font-mono text-rally-charcoal">· {{ $pay->reference_number }}</span>
                            @endif
                            @if ($pay->rejection_reason)
                                <div class="mt-0.5 text-[11px] text-slot-danger-fg">{{ $pay->rejection_reason }}</div>
                            @endif
                        </div>
                        <x-rally.status-pill :variant="$pay->status->badgeVariant()">
                            {{ $pay->status->label() }}
                        </x-rally.status-pill>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
