@props([
    'show' => false,
    'mode' => 'reject',
    'bookingLabel' => '',
    'closeMethod' => 'closeDenialModal',
    'submitMethod' => 'confirmDenial',
    'reasonModel' => 'denialReasonCode',
    'customNoteModel' => 'denialCustomNote',
    'selectedReasonCode' => 'payment_not_received',
])

@php
    $isDisapprove = $mode === 'disapprove';
    $title = $isDisapprove ? 'Disapprove & Release Slot' : 'Reject Hold & Release Slot';
    $submitLabel = $isDisapprove ? 'Disapprove & Release' : 'Reject Hold & Release';
    $isOther = $selectedReasonCode === \App\Enums\PaymentDenialReason::Other->value;
@endphp

@if ($show)
    <div
        class="rally-modal-backdrop fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
        wire:click.self="{{ $closeMethod }}"
    >
        <div
            class="rally-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-rally-float)] sm:rounded-[28px] sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="payment-denial-modal-title"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="payment-denial-modal-title" class="font-display text-xl font-bold tracking-tight text-rally-ink">
                        {{ $title }}
                    </h3>
                    <p class="mt-1 text-xs text-rally-muted">
                        {{ $bookingLabel }} · Releases the slot lock immediately and sends this reason to the customer's booking pass.
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="{{ $closeMethod }}"
                    class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border text-rally-muted hover:border-rally-accent hover:text-rally-ink"
                    aria-label="Close modal"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                </button>
            </div>

            <form wire:submit="{{ $submitMethod }}" class="mt-4 space-y-3.5">
                <div>
                    <label for="denial-reason-select" class="block text-xs font-bold text-rally-charcoal">
                        Common Reason <span class="text-slot-danger-fg">*</span>
                    </label>
                    <select
                        id="denial-reason-select"
                        wire:model.live="{{ $reasonModel }}"
                        required
                        class="mt-1.5 min-h-11 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-3 text-sm font-semibold text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                    >
                        @foreach (\App\Enums\PaymentDenialReason::cases() as $reasonOption)
                            <option value="{{ $reasonOption->value }}">{{ $reasonOption->label() }}</option>
                        @endforeach
                    </select>
                    @error($reasonModel)
                        <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="denial-custom-note" class="block text-xs font-bold text-rally-charcoal">
                        {{ $isOther ? 'Custom Reason (Required)' : 'Additional Note (Optional)' }}
                        @if ($isOther)
                            <span class="text-slot-danger-fg">*</span>
                        @endif
                    </label>
                    <textarea
                        id="denial-custom-note"
                        rows="3"
                        wire:model="{{ $customNoteModel }}"
                        @if ($isOther) required @endif
                        placeholder="{{ $isOther ? 'Explain clearly why this booking/payment is being denied...' : 'Optional details (e.g. expected ₱300, received ₱150)...' }}"
                        class="mt-1.5 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-3.5 py-2.5 text-sm text-rally-charcoal placeholder:text-rally-muted/60 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                    ></textarea>
                    @error($customNoteModel)
                        <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-3 pt-1">
                    <x-rally.button type="button" variant="ghost" wire:click="{{ $closeMethod }}" class="flex-1">
                        Keep Booking
                    </x-rally.button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="{{ $submitMethod }}"
                        class="min-h-11 flex-1 cursor-pointer rounded-[12px] bg-slot-danger-fg px-4 text-xs font-bold text-white transition hover:opacity-90 disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="{{ $submitMethod }}">{{ $submitLabel }}</span>
                        <span wire:loading wire:target="{{ $submitMethod }}">Processing...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
