@php
    $billingAccountName = (string) config('billing.account_name', 'Jude Alexes M. Ramas');
    $billingAccountNumber = (string) config('billing.account_number', '09224689057');
    $billingRate = (int) config('billing.monthly_rate', 700);
@endphp

<div class="space-y-4">
    <div class="rounded-2xl border border-myres-border bg-myres-subtle p-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-bold tracking-wider text-myres-ink uppercase">Official Subscription Channels (₱{{ number_format($billingRate, 0) }} / Month)</span>
            <span class="font-mono font-bold text-myres-accent">0% Booking Cut</span>
        </div>
        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
            <div class="rounded-xl border border-myres-border bg-myres-surface px-3 py-2">
                <div class="font-bold text-myres-ink">GCash</div>
                <div class="font-mono text-[11px] text-myres-charcoal">{{ $billingAccountNumber }}</div>
            </div>
            <div class="rounded-xl border border-myres-border bg-myres-surface px-3 py-2">
                <div class="font-bold text-myres-ink">GoTyme</div>
                <div class="font-mono text-[11px] text-myres-charcoal">{{ $billingAccountNumber }}</div>
            </div>
            <div class="rounded-xl border border-myres-border bg-myres-surface px-3 py-2">
                <div class="font-bold text-myres-ink">MariBank</div>
                <div class="font-mono text-[11px] text-myres-charcoal">{{ $billingAccountNumber }}</div>
            </div>
        </div>
        <p class="mt-2 text-[11px] text-myres-muted">
            Account Name: <strong class="font-semibold text-myres-ink">{{ $billingAccountName }}</strong> (same mobile number across all 3 digital banks). Upload your screenshot below so Super Admin can verify and extend your access.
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
                <label for="sub-channel-{{ $this->getId() }}" class="block text-xs font-semibold text-myres-charcoal">Payment Channel</label>
                <select
                    id="sub-channel-{{ $this->getId() }}"
                    wire:model="paymentChannel"
                    class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-sm font-semibold text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                >
                    <option value="GCash">GCash ({{ $billingAccountNumber }})</option>
                    <option value="GoTyme">GoTyme ({{ $billingAccountNumber }})</option>
                    <option value="MariBank">MariBank ({{ $billingAccountNumber }})</option>
                </select>
                @error('paymentChannel') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="sub-months-{{ $this->getId() }}" class="block text-xs font-semibold text-myres-charcoal">Renewal Period</label>
                <select
                    id="sub-months-{{ $this->getId() }}"
                    wire:model.live="months"
                    class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm font-semibold text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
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

        <div>
            <label for="sub-proof-{{ $this->getId() }}" class="block text-xs font-semibold text-myres-charcoal">Payment Screenshot (Required)</label>
            <input
                id="sub-proof-{{ $this->getId() }}"
                type="file"
                accept="image/*"
                wire:model="proofScreenshot"
                required
                class="mt-1 block w-full text-xs text-myres-muted file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-xl file:border-0 file:bg-myres-ink file:px-3.5 file:text-xs file:font-bold file:text-white"
            >
            <p class="mt-1 text-[11px] text-myres-muted">Upload a clear screenshot of your GCash, GoTyme, or MariBank transfer receipt for Super Admin verification.</p>
            @error('proofScreenshot') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="sub-notes-{{ $this->getId() }}" class="block text-xs font-semibold text-myres-charcoal">Notes (Optional)</label>
            <input
                id="sub-notes-{{ $this->getId() }}"
                type="text"
                wire:model="notes"
                placeholder="e.g. Sent from owner's GCash account"
                class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
            >
        </div>

        <x-myres.button type="submit" variant="primary" :arrow="true" class="w-full justify-between" wire:loading.attr="disabled" wire:target="submitProof,proofScreenshot">
            <span wire:loading.remove wire:target="submitProof,proofScreenshot">Submit ₱{{ number_format($expectedAmount, 0) }} Renewal Proof for Approval</span>
            <span wire:loading wire:target="submitProof,proofScreenshot">Uploading proof...</span>
        </x-myres.button>
    </form>

    @if ($recentPayments->isNotEmpty())
        <div class="rounded-2xl border border-myres-border bg-myres-subtle p-4">
            <div class="text-[11px] font-bold tracking-wider text-myres-muted uppercase">Recent Subscription Submissions</div>
            <ul class="mt-2.5 divide-y divide-myres-border text-xs">
                @foreach ($recentPayments as $pay)
                    <li wire:key="owner-sub-pay-{{ $pay->id }}" class="flex flex-wrap items-center justify-between gap-2 py-2 first:pt-0 last:pb-0">
                        <div>
                            <span class="font-mono font-bold text-myres-ink">{{ $pay->formattedAmount() }}</span>
                            <span class="text-myres-muted">· {{ $pay->payment_channel }}</span>
                            @if ($pay->rejection_reason)
                                <div class="mt-0.5 text-[11px] text-slot-danger-fg">{{ $pay->rejection_reason }}</div>
                            @endif
                        </div>
                        <x-myres.status-pill :variant="$pay->status->badgeVariant()">
                            {{ $pay->status->label() }}
                        </x-myres.status-pill>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
