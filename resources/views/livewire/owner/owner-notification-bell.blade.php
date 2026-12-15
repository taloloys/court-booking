<div
    wire:poll.10s
    x-on:keydown.escape.window="$wire.closeDropdown(); $wire.closeInspectionModal();"
    class="relative"
>
    {{-- Notification Bell Trigger --}}
    <button
        type="button"
        wire:click="toggleDropdown"
        aria-label="Reservation notifications"
        aria-expanded="{{ $dropdownOpen ? 'true' : 'false' }}"
        class="relative inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-[12px] border border-white/18 bg-white/8 text-white transition hover:bg-white/15 lg:border-rally-border lg:bg-rally-surface lg:text-rally-ink lg:hover:border-rally-accent lg:hover:text-rally-accent"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        @if ($pendingCount > 0)
            <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-slot-danger-fg px-1 font-mono text-[10px] font-bold text-white shadow-xs tabular-nums">
                {{ $pendingCount > 99 ? '99+' : $pendingCount }}
            </span>
        @endif
    </button>

    {{-- Notification Dropdown Panel --}}
    @if ($dropdownOpen)
        <div
            class="fixed inset-x-3 top-16 z-50 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface text-rally-charcoal shadow-[var(--shadow-rally-float)] sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-96"
            role="region"
            aria-label="Reservation notifications list"
        >
            <div class="flex items-center justify-between gap-2 border-b border-rally-border bg-rally-subtle/80 px-4 py-3">
                <div>
                    <div class="font-display text-sm font-bold text-rally-ink">Reservation Notifications</div>
                    <div class="text-[11px] text-rally-muted">
                        {{ $pendingCount > 0 ? "{$pendingCount} awaiting payment verification" : 'All payments verified' }}
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="closeDropdown"
                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-rally-muted hover:bg-rally-surface hover:text-rally-ink"
                    aria-label="Close notifications"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                </button>
            </div>

            <div class="max-h-[70dvh] divide-y divide-rally-border overflow-y-auto">
                @if ($pendingBookings->isNotEmpty())
                    <div class="bg-slot-waitlist-bg/45 px-4 py-1.5 font-mono text-[10px] font-bold tracking-wider text-slot-waitlist-fg uppercase">
                        Pending Payment Verification ({{ $pendingCount }})
                    </div>
                    @foreach ($pendingBookings as $item)
                        @php $firstSlot = $item->slots->first(); @endphp
                        <button
                            type="button"
                            wire:key="notif-pending-{{ $item->id }}"
                            wire:click="openNotification({{ $item->id }})"
                            class="flex w-full cursor-pointer items-start justify-between gap-3 px-4 py-3 text-left transition hover:bg-rally-subtle"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-slot-waitlist-border"></span>
                                    <span class="truncate text-xs font-bold text-rally-ink">{{ $item->customer_name }}</span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-rally-muted">
                                    {{ $firstSlot?->bookableUnit?->name ?? 'Slot' }} · {{ $firstSlot?->date?->format('M j') }} · {{ $firstSlot?->formattedTimeRange() }}
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[10px] font-bold text-slot-waitlist-fg">
                                        {{ $item->payment_method->shortLabel() }} · {{ $item->formattedTotalAmount() }}
                                    </span>
                                    @if ($item->payment_proof_path)
                                        <span class="rounded-full bg-rally-accent-soft px-2 py-0.5 text-[10px] font-bold text-rally-accent">
                                            Screenshot attached
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <span class="shrink-0 font-mono text-[10px] font-bold text-rally-accent">Inspect →</span>
                        </button>
                    @endforeach
                @endif

                @if ($recentBookings->isNotEmpty())
                    <div class="bg-rally-subtle/70 px-4 py-1.5 font-mono text-[10px] font-bold tracking-wider text-rally-muted uppercase">
                        Recent Bookings (24h)
                    </div>
                    @foreach ($recentBookings as $item)
                        @php $firstSlot = $item->slots->first(); @endphp
                        <button
                            type="button"
                            wire:key="notif-recent-{{ $item->id }}"
                            wire:click="openNotification({{ $item->id }})"
                            class="flex w-full cursor-pointer items-start justify-between gap-3 px-4 py-2.5 text-left transition hover:bg-rally-subtle"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-xs font-semibold text-rally-ink">{{ $item->customer_name }}</div>
                                <div class="mt-0.5 text-[11px] text-rally-muted">
                                    {{ $firstSlot?->bookableUnit?->name ?? 'Slot' }} · {{ $firstSlot?->date?->format('M j') }} · {{ $firstSlot?->formattedTimeRange() }}
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $item->status === \App\Enums\BookingStatus::Waitlisted ? 'bg-slot-waitlist-bg text-slot-waitlist-fg' : 'bg-slot-available-bg text-slot-available-fg' }}">
                                {{ $item->status->label() }}
                            </span>
                        </button>
                    @endforeach
                @endif

                @if ($pendingBookings->isEmpty() && $recentBookings->isEmpty())
                    <div class="px-4 py-8 text-center text-xs text-rally-muted">
                        No pending or recent reservation notifications.
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Reservation & Payment Screenshot Inspection Modal (Mobile-Optimized) --}}
    @if ($selectedBooking)
        <div
            class="fixed inset-0 z-50 flex items-end justify-center bg-rally-ink-deep/80 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
            wire:click.self="closeInspectionModal"
        >
            <div
                class="rally-sheet-enter max-h-[94dvh] w-full max-w-2xl overflow-y-auto rounded-t-[28px] border border-rally-border bg-rally-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-rally-charcoal shadow-[var(--shadow-rally-float)] sm:rounded-[28px] sm:p-6"
                role="dialog"
                aria-modal="true"
                aria-labelledby="notif-inspect-title"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-rally-accent">{{ $selectedBooking->booking_code }}</span>
                            <x-rally.status-pill :variant="$selectedBooking->status->badgeVariant()">
                                {{ $selectedBooking->status->label() }}
                            </x-rally.status-pill>
                        </div>
                        <h3 id="notif-inspect-title" class="font-display mt-1 text-xl font-bold text-rally-ink">
                            {{ $selectedBooking->customer_name }}
                        </h3>
                        <p class="mt-0.5 font-mono text-xs text-rally-muted">
                            {{ $selectedBooking->phone }} · {{ $selectedBooking->payment_method->label() }} · <strong class="text-rally-ink">{{ $selectedBooking->formattedTotalAmount() }}</strong>
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeInspectionModal"
                        class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-subtle text-rally-ink hover:border-rally-accent"
                        aria-label="Close reservation details"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5l10 10M15 5L5 15"/></svg>
                    </button>
                </div>

                {{-- Reserved Slots Summary --}}
                <div class="mt-4 space-y-1.5 rounded-2xl border border-rally-border bg-rally-subtle p-3.5 text-xs">
                    @foreach ($selectedBooking->slots as $slot)
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-rally-ink">{{ $slot->bookableUnit?->name ?? 'Unit' }}</span>
                            <span class="font-mono text-rally-charcoal tabular-nums">
                                {{ $slot->date?->format('D, M j, Y') }} · {{ $slot->formattedTimeRange() }}
                            </span>
                        </div>
                    @endforeach
                    @if ($selectedBooking->payment_reference_number)
                        <div class="border-t border-rally-border pt-1.5 font-mono text-[11px] text-rally-muted">
                            Reference #: <strong class="text-rally-ink">{{ $selectedBooking->payment_reference_number }}</strong>
                        </div>
                    @endif
                </div>

                {{-- Actual Uploaded Payment Screenshot Viewer (Mobile-Ready) --}}
                <div class="mt-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-rally-ink">Uploaded Payment Screenshot</span>
                        @if ($selectedBooking->payment_proof_path && $canVerifyPayments)
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="toggleZoom"
                                    class="min-h-8 cursor-pointer rounded-lg border border-rally-border bg-rally-subtle px-2.5 text-[11px] font-bold text-rally-charcoal hover:border-rally-accent"
                                >
                                    {{ $zoomScreenshot ? 'Fit to Screen' : 'Zoom In' }}
                                </button>
                                <a
                                    href="{{ route('owner.bookings.payment-proof', ['booking' => $selectedBooking->id]) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-8 items-center rounded-lg border border-rally-border bg-rally-subtle px-2.5 text-[11px] font-bold text-rally-accent hover:border-rally-accent"
                                >
                                    Open Original ↗
                                </a>
                            </div>
                        @endif
                    </div>

                    @if ($selectedBooking->payment_proof_path && $canVerifyPayments)
                        <div class="mt-2 overflow-auto rounded-2xl border border-rally-border bg-rally-ink-deep/95 p-2 text-center">
                            <img
                                src="{{ route('owner.bookings.payment-proof', ['booking' => $selectedBooking->id]) }}"
                                alt="Payment screenshot for {{ $selectedBooking->booking_code }}"
                                wire:click="toggleZoom"
                                class="mx-auto cursor-zoom-in rounded-xl transition-all duration-200 {{ $zoomScreenshot ? 'w-full max-w-none' : 'max-h-[55dvh] w-auto max-w-full object-contain' }}"
                            >
                        </div>
                        <p class="mt-1.5 text-[11px] text-rally-muted">
                            Tap the screenshot to zoom in/out and compare against your GCash, Maya, or bank transaction records.
                        </p>
                    @else
                        <div class="mt-2 rounded-2xl border border-dashed border-rally-border bg-rally-subtle p-5 text-center text-xs text-rally-muted">
                            No payment screenshot uploaded for this reservation.
                        </div>
                    @endif
                </div>

                {{-- Approve / Decline Actions --}}
                @if ($selectedBooking->status === \App\Enums\BookingStatus::PendingVerification && $canVerifyPayments)
                    @if (! $showDeclineForm)
                        <div class="mt-5 flex flex-col gap-2.5 sm:flex-row">
                            <button
                                type="button"
                                wire:click="approveSelectedBooking"
                                wire:loading.attr="disabled"
                                class="min-h-12 flex-1 cursor-pointer rounded-xl bg-rally-accent px-5 text-sm font-bold text-white transition hover:bg-rally-accent-hover disabled:opacity-50"
                            >
                                APPROVE PAYMENT
                            </button>
                            <button
                                type="button"
                                wire:click="openDeclineForm"
                                class="min-h-12 flex-1 cursor-pointer rounded-xl border border-slot-danger-fg/35 bg-slot-danger-bg px-5 text-sm font-bold text-slot-danger-fg transition hover:bg-slot-danger-fg hover:text-white"
                            >
                                DECLINE RESERVATION
                            </button>
                        </div>
                    @else
                        <form wire:submit="confirmDeclineSelectedBooking" class="mt-5 space-y-3 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg/35 p-4">
                            <div class="text-xs font-bold text-slot-danger-fg">Select Reason for Declining</div>
                            <div class="space-y-2">
                                @foreach ($declineReasons as $reasonOpt)
                                    <label class="flex min-h-10 cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-semibold {{ $declineReasonOption === $reasonOpt ? 'border-slot-danger-fg bg-rally-surface text-rally-ink' : 'border-rally-border bg-rally-surface/70 text-rally-charcoal' }}">
                                        <input type="radio" wire:model.live="declineReasonOption" value="{{ $reasonOpt }}" class="accent-slot-danger-fg">
                                        <span>{{ $reasonOpt }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div>
                                <label for="notif-decline-notes" class="block text-xs font-bold text-rally-charcoal">
                                    Additional Explanation {{ $declineReasonOption === 'Other reasons.' ? '(Required)' : '(Optional)' }}
                                </label>
                                <textarea
                                    id="notif-decline-notes"
                                    rows="2"
                                    wire:model="declineAdditionalNotes"
                                    placeholder="Add details so the customer knows why this reservation was declined..."
                                    class="mt-1 w-full rounded-xl border border-rally-border bg-rally-surface p-3 text-xs text-rally-charcoal focus:border-rally-accent focus:outline-none"
                                ></textarea>
                                @error('declineAdditionalNotes')
                                    <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex gap-2.5">
                                <button
                                    type="button"
                                    wire:click="cancelDeclineForm"
                                    class="min-h-11 flex-1 cursor-pointer rounded-xl border border-rally-border bg-rally-surface px-4 text-xs font-bold text-rally-charcoal"
                                >
                                    Back
                                </button>
                                <button
                                    type="submit"
                                    class="min-h-11 flex-1 cursor-pointer rounded-xl bg-slot-danger-fg px-4 text-xs font-bold text-white hover:opacity-90"
                                >
                                    Confirm Decline &amp; Release Slot
                                </button>
                            </div>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    @endif
</div>
