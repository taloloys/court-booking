@php
    use App\Enums\BookingStatus;

    $statusBanner = match ($booking->status) {
        BookingStatus::PendingVerification => $booking->payment_submitted_at !== null
            ? [
                'class' => 'bg-slot-waitlist-bg text-slot-waitlist-fg border-b border-slot-waitlist-border/40',
                'title' => 'Proof Submitted — Awaiting Owner Approval',
                'subtitle' => 'Your payment receipt screenshot is under review by staff/owner. Your Check-In QR will unlock automatically once approved.',
                'pill' => 'Awaiting Approval',
            ]
            : [
                'class' => 'bg-slot-waitlist-bg text-slot-waitlist-fg border-b border-slot-waitlist-border/40',
                'title' => 'Slot Held — Submit Payment Proof to Unlock QR',
                'subtitle' => ($booking->hold_expires_at
                    ? 'Hold expires at '.$booking->hold_expires_at->timezone('Asia/Manila')->format('h:i A').'. '
                    : '').($booking->business?->auto_confirm_bookings
                    ? 'Upload your payment receipt screenshot below to immediately unlock your Check-In QR (verified on-site).'
                    : 'Upload your payment receipt screenshot below for owner/staff verification.'),
                'pill' => 'Payment Required',
            ],
        BookingStatus::Waitlisted => [
            'class' => 'bg-slot-waitlist-bg text-slot-waitlist-fg border-b border-slot-waitlist-border/40',
            'title' => 'Waitlisted — Position #'.($booking->queue_position ?? 1).' in Queue',
            'subtitle' => 'Keep this page open. Status updates automatically every 10 seconds when promoted by the Business Owner.',
            'pill' => 'Live Queue',
        ],
        BookingStatus::CheckedIn => [
            'class' => 'bg-slot-checked-bg text-slot-checked-fg border-b border-slot-checked-fg/20',
            'title' => 'Checked In — All Set',
            'subtitle' => 'Verified at the reception desk.',
            'pill' => 'Verified',
        ],
        BookingStatus::CheckedOut => [
            'class' => 'bg-slot-available-bg text-slot-available-fg border-b border-slot-available-border/40',
            'title' => 'Checked Out — Stay Completed',
            'subtitle' => $booking->checked_out_at
                ? 'Checked out on '.$booking->checked_out_at->timezone('Asia/Manila')->format('M j, Y · h:i A').'. Thank you for booking with us!'
                : 'Your stay has been checked out. Thank you for booking with us!',
            'pill' => 'Completed',
        ],
        BookingStatus::NoShow => [
            'class' => 'bg-slot-danger-bg text-slot-danger-fg border-b border-slot-danger-fg/20',
            'title' => 'No-Show — Slot Released',
            'subtitle' => 'This reservation was marked No-Show by the business.',
            'pill' => 'Inactive',
        ],
        BookingStatus::Expired => [
            'class' => 'bg-slot-danger-bg text-slot-danger-fg border-b border-slot-danger-fg/20',
            'title' => 'Hold Expired — Slot Released',
            'subtitle' => 'The payment hold window elapsed before proof submission and the slot returned to availability.',
            'pill' => 'Expired',
        ],
        BookingStatus::Cancelled => $booking->isPaymentDenied()
            ? [
                'class' => 'bg-slot-danger-bg text-slot-danger-fg border-b border-slot-danger-fg/20',
                'title' => 'Payment Denied — Slot Released',
                'subtitle' => $booking->cancelled_reason ?: 'Your payment could not be verified and the slot was returned to availability.',
                'pill' => 'Payment Denied',
            ]
            : [
                'class' => 'bg-slot-blocked-bg text-slot-blocked-fg border-b border-myres-border',
                'title' => 'Cancelled — Slot Released',
                'subtitle' => $booking->cancelled_reason ?: 'This booking is no longer active and the slot has been released.',
                'pill' => 'Inactive',
            ],
        default => [
            'class' => 'myres-card-header-band text-white',
            'title' => 'Confirmed — Ready for Your Slot',
            'subtitle' => $booking->isAutoConfirmedPayment()
                ? 'Auto-accepted upon receipt upload. Present this QR code at the reception desk for on-site verification.'
                : 'Present this QR code at the reception desk when checking in.',
            'pill' => 'Live Pass',
        ],
    };

    $isInactive = in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired], true);
    $isTerminal = $isInactive || in_array($booking->status, [BookingStatus::CheckedIn, BookingStatus::CheckedOut], true);
    $isHoldExpiredNow = $booking->status === BookingStatus::PendingVerification && $booking->isHoldExpired();
    $shouldPoll = ! $isTerminal && ! $showReschedulePanel && ! $showRefundPanel;
    $passUrl = route('bookings.pass', ['booking' => $booking->booking_code]);
@endphp

<div @if ($shouldPoll) wire:poll.10s="refreshPass" @endif>
    <section class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-2">
            @if (! empty($openPlaySession))
                <a href="{{ route('sessions.show', ['session' => $openPlaySession->slug]) }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-myres-ink hover:text-myres-accent">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 10H4M9 5l-5 5 5 5"/>
                    </svg>
                    <span>Back to {{ $openPlaySession->title }} Board</span>
                </a>
            @else
                <a href="{{ $booking->business ? route('businesses.show', ['business' => $booking->business->slug]) : route('businesses.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-myres-ink hover:text-myres-accent">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 10H4M9 5l-5 5 5 5"/>
                    </svg>
                    <span>Back to {{ $booking->business?->name ?? 'Partner Businesses' }}</span>
                </a>
            @endif

            <span class="inline-flex items-center gap-1.5 rounded-full border border-myres-border bg-myres-surface px-3 py-1 font-mono text-[11px] font-semibold text-myres-muted">
                <span class="h-1.5 w-1.5 rounded-full {{ $isTerminal ? 'bg-myres-muted' : 'animate-pulse bg-slot-available-border' }}"></span>
                {{ $isTerminal ? 'Final Status' : 'Auto-refresh 10s' }}
            </span>
        </div>

        <article id="digital-pass-card" class="overflow-hidden rounded-[28px] border border-myres-border bg-myres-surface shadow-[var(--shadow-myres-float)]">
            <div class="relative overflow-hidden px-6 py-7 {{ $isHoldExpiredNow ? 'bg-slot-danger-bg text-slot-danger-fg' : $statusBanner['class'] }}">
                @if ($booking->status === BookingStatus::Confirmed)
                    <x-myres.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-60" />
                @endif
                <div class="relative">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <div class="inline-flex items-center gap-2">
                            <span class="font-mono text-xs font-bold tracking-[0.12em] uppercase">{{ $booking->booking_code }}</span>
                            <button
                                type="button"
                                data-copy-text="{{ $booking->booking_code }}"
                                data-copy-message="Booking code copied!"
                                class="no-print inline-flex min-h-8 cursor-pointer items-center rounded-lg bg-black/20 px-2.5 text-[11px] font-bold transition hover:bg-black/35"
                            >
                                Copy Code
                            </button>
                            <button
                                type="button"
                                data-copy-text="{{ $passUrl }}"
                                data-copy-message="Pass link copied! Save it to reopen anytime."
                                class="no-print inline-flex min-h-8 cursor-pointer items-center rounded-lg bg-black/20 px-2.5 text-[11px] font-bold transition hover:bg-black/35"
                            >
                                Copy Link
                            </button>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-black/25 px-3 py-1 font-mono text-[11px] font-semibold">
                            <span class="h-1.5 w-1.5 rounded-full {{ $booking->status === BookingStatus::Confirmed ? 'bg-myres-accent-light' : 'bg-current' }}"></span>
                            {{ $isHoldExpiredNow ? 'Hold Expired' : $statusBanner['pill'] }}
                        </span>
                    </div>
                    <h1 class="font-display mt-3 text-2xl font-bold tracking-[-0.02em] sm:text-3xl">{{ $isHoldExpiredNow ? 'Payment Hold Expired' : $statusBanner['title'] }}</h1>
                    <p class="mt-1.5 text-xs opacity-90 sm:text-sm">{{ $isHoldExpiredNow ? 'The hold timer elapsed before payment proof was submitted. Do not send payment — book a fresh open slot instead.' : $statusBanner['subtitle'] }}</p>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                @if ($actionError)
                    <div role="alert" class="mb-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                        {{ $actionError }}
                    </div>
                @endif

                @if ($actionSuccess)
                    <div role="status" class="mb-5 rounded-2xl border border-slot-available-border bg-slot-available-bg px-4 py-3 text-xs font-bold text-slot-available-fg">
                        {{ $actionSuccess }}
                    </div>
                @endif

                @if ($booking->status === BookingStatus::PendingVerification && ! $isHoldExpiredNow)
                    <div class="mb-6 rounded-2xl border border-slot-waitlist-border/60 bg-slot-waitlist-bg/65 p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2.5">
                            <span class="text-xs font-bold tracking-wide text-slot-waitlist-fg uppercase sm:text-sm">
                                {{ $booking->hasConsumableCredit() ? 'Consumable Deposit to ' : 'Direct Payment to ' }}{{ $booking->business?->name }}
                            </span>
                            <span class="font-mono text-lg font-bold text-myres-ink tabular-nums sm:text-xl">
                                {{ $booking->formattedTotalAmount() }}@if ($booking->hasConsumableCredit()) <span class="ml-1.5 rounded-full bg-slot-available-bg px-2.5 py-0.5 font-sans text-[11px] font-bold text-slot-available-fg">100% Consumable</span>@endif
                            </span>
                        </div>
                        @if ($booking->hasConsumableCredit())
                            <p class="mt-2.5 rounded-xl border border-slot-available-border/40 bg-slot-available-bg/70 px-3.5 py-2.5 text-xs font-medium leading-relaxed text-slot-available-fg">
                                Your <strong>₱{{ number_format($booking->consumable_credit, 0) }}</strong> reservation payment is <strong>100% consumable</strong> for coffee, snacks, and on-site orders — any bill above ₱{{ number_format($booking->consumable_credit, 0) }} only pays the remaining difference.
                            </p>
                        @endif

                        <div class="mt-3.5 rounded-xl border border-myres-border bg-myres-surface p-4 sm:p-5">
                            <div class="text-sm font-semibold text-myres-charcoal">
                                Method: <strong class="text-myres-ink">{{ $activePaymentMethod->label() }}</strong>
                                @if (! empty($activePaymentAccount['bank_name']))
                                    <span class="ml-1 rounded-full bg-myres-accent-soft px-2 py-0.5 text-xs font-bold text-myres-accent">{{ $activePaymentAccount['bank_name'] }}</span>
                                @endif
                            </div>
                            @if ($activePaymentAccount && ($activePaymentAccount['account_name'] || $activePaymentAccount['account_number']))
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <div class="font-mono text-base font-semibold tracking-wide text-myres-ink sm:text-lg">
                                        {{ $activePaymentAccount['account_name'] }}@if ($activePaymentAccount['account_name'] && $activePaymentAccount['account_number']) · @endif<strong class="font-bold">{{ $activePaymentAccount['account_number'] }}</strong>
                                    </div>
                                    @if (! empty($activePaymentAccount['account_number']))
                                        <button
                                            type="button"
                                            data-copy-text="{{ $activePaymentAccount['account_number'] }}"
                                            data-copy-message="Account number copied!"
                                            class="no-print inline-flex min-h-9 shrink-0 cursor-pointer items-center rounded-lg border border-myres-border bg-myres-subtle px-3 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent"
                                        >
                                            Copy Number
                                        </button>
                                    @endif
                                </div>
                            @endif
                            @if (! empty($activePaymentQrUrl))
                                <div class="mt-3.5 flex flex-col items-center rounded-xl border border-myres-border bg-myres-subtle p-3">
                                    <img
                                        src="{{ $activePaymentQrUrl }}"
                                        alt="{{ $activePaymentMethod->shortLabel() }} payment QR for {{ $booking->business?->name }}"
                                        class="max-h-56 w-auto rounded-lg object-contain"
                                        loading="lazy"
                                    >
                                    <span class="mt-1.5 text-[11px] font-medium text-myres-muted">Scan this {{ $activePaymentMethod->shortLabel() }} QR directly in your app</span>
                                </div>
                            @endif
                            @if ($booking->payment_submitted_at)
                                <div class="mt-2.5 inline-flex flex-wrap items-center gap-1.5 rounded-full bg-slot-available-bg px-3 py-1 text-xs font-bold text-slot-available-fg">
                                    <span>Receipt Uploaded · Awaiting Owner Approval</span>
                                </div>
                            @endif
                        </div>

                        @if ($paymentSuccess)
                            <div role="status" class="mt-3.5 rounded-xl border border-slot-available-border bg-slot-available-bg px-4 py-3 text-xs font-semibold text-slot-available-fg sm:text-sm">
                                {{ $paymentSuccess }}
                            </div>
                        @endif

                        <form wire:submit="submitPaymentProof" class="mt-5 space-y-4">
                            @if ($needsMethodPicker || count($publicPaymentMethods) > 1)
                                <div>
                                    <span class="block text-sm font-semibold text-myres-charcoal">Select Payment Method Used</span>
                                    <div class="mt-2 grid grid-cols-2 gap-2.5">
                                        @foreach ($publicPaymentMethods as $pMethod)
                                            <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3.5 text-sm font-semibold {{ $selectedPaymentMethod === $pMethod->value ? 'border-myres-accent bg-myres-accent-soft text-myres-accent font-bold' : 'border-myres-border bg-myres-surface text-myres-charcoal' }}">
                                                <input type="radio" name="pass_payment_method" wire:model.live="selectedPaymentMethod" value="{{ $pMethod->value }}" class="accent-myres-accent">
                                                <span>{{ $pMethod->shortLabel() }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('selectedPaymentMethod')
                                        <p class="mt-1.5 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif

                            <div>
                                <label for="pass-proof-file" class="block text-sm font-semibold text-myres-charcoal">Payment Receipt Screenshot <span class="text-slot-danger-fg">*</span></label>
                                <div class="mt-2 rounded-xl border border-dashed border-myres-border bg-myres-surface p-3">
                                    <input
                                        id="pass-proof-file"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        wire:model="paymentProof"
                                        required
                                        class="block w-full text-sm text-myres-muted file:mr-3.5 file:min-h-11 file:cursor-pointer file:rounded-xl file:border-0 file:bg-myres-ink file:px-4 file:text-xs file:font-bold file:text-white hover:file:opacity-90 sm:file:text-sm"
                                    >
                                </div>
                                <p class="mt-1.5 text-xs leading-relaxed text-myres-muted">JPG, PNG, or WebP (max 5 MB). Make sure the transfer amount and receipt details are clearly visible.</p>
                                @error('paymentProof')
                                    <p class="mt-1.5 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p>
                                @enderror
                            </div>
                            <x-myres.button type="submit" variant="primary" :arrow="true" class="w-full justify-between" wire:loading.attr="disabled" wire:target="submitPaymentProof,paymentProof">
                                <span wire:loading.remove wire:target="submitPaymentProof,paymentProof">
                                    {{ $booking->business?->auto_confirm_bookings ? 'Upload Receipt & Unlock Check-In QR' : ($booking->payment_submitted_at ? 'Replace Receipt Screenshot' : 'Upload Receipt for Approval') }}
                                </span>
                                <span wire:loading wire:target="paymentProof">Preparing photo...</span>
                                <span wire:loading wire:target="submitPaymentProof">Uploading receipt...</span>
                            </x-myres.button>
                        </form>
                    </div>
                @elseif ($isHoldExpiredNow || $booking->status === BookingStatus::Expired)
                    <div role="alert" class="mb-6 rounded-2xl border border-slot-danger-fg/35 bg-slot-danger-bg p-5 text-slot-danger-fg">
                        <div class="text-sm font-bold">Hold Expired — Do Not Send Payment</div>
                        <p class="mt-1 text-xs leading-relaxed">
                            This reservation hold expired before payment proof was submitted and the time slot has been released back to open availability.
                        </p>
                        @if ($booking->business)
                            <div class="mt-3.5">
                                <x-myres.button :href="route('businesses.show', ['business' => $booking->business->slug])" variant="primary" :arrow="true">
                                    Book a New Slot
                                </x-myres.button>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($canRevealCheckInQr && $qrSvg)
                    <div class="flex flex-col items-center rounded-[22px] border border-myres-border bg-myres-cream p-5 text-center transition sm:p-6">
                        <div class="max-w-full rounded-[18px] bg-white p-3.5 shadow-xs ring-1 ring-myres-border [&>svg]:h-auto [&>svg]:max-w-full" role="img" aria-label="Scannable QR code for booking {{ $booking->booking_code }}">
                            {!! $qrSvg !!}
                        </div>
                        <p class="mt-3.5 font-mono text-base font-bold tracking-wider text-myres-ink">{{ $booking->booking_code }}</p>
                        <p class="mt-0.5 text-xs text-myres-muted">
                            Screenshot or print this pass for check-in
                        </p>
                    </div>
                @else
                    <div class="flex flex-col items-center rounded-[22px] border border-dashed border-myres-border bg-myres-subtle p-6 text-center">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-myres-border bg-myres-surface text-myres-muted">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="11" width="16" height="10" rx="2" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg>
                        </div>
                        <p class="mt-3 font-mono text-base font-bold tracking-wider text-myres-ink">{{ $booking->booking_code }}</p>
                        <p class="mt-1 max-w-sm text-xs leading-relaxed text-myres-muted">
                            @if ($booking->status === BookingStatus::PendingVerification && ! $isHoldExpiredNow && $booking->payment_submitted_at !== null)
                                <strong class="font-semibold text-slot-waitlist-fg">Check-In QR Locked · Proof Submitted · Awaiting Owner Approval.</strong> Your QR pass will appear automatically as soon as staff or the owner reviews and approves your uploaded receipt.
                            @elseif ($booking->status === BookingStatus::PendingVerification && ! $isHoldExpiredNow)
                                <strong class="font-semibold text-myres-ink">Check-In QR Locked.</strong> Upload your online payment receipt screenshot above to unlock your check-in QR.
                            @elseif ($booking->status === BookingStatus::Waitlisted)
                                <strong class="font-semibold text-myres-ink">Check-In QR Locked.</strong> You are currently #{{ $booking->queue_position ?? 1 }} on the waitlist.
                            @elseif ($booking->status === BookingStatus::CheckedOut)
                                <strong class="font-semibold text-slot-available-fg">Stay Completed.</strong> You have been checked out. Keep this receipt link for your records.
                            @else
                                Pass voided — slot returned to availability.
                            @endif
                        </p>
                    </div>
                @endif

                @if ($booking->isPaymentDenied() && $booking->cancelled_reason)
                    <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs text-slot-danger-fg">
                        <div class="font-bold">Reason from {{ $booking->business?->name ?? 'Business Owner' }}</div>
                        <p class="mt-1">{{ $booking->cancelled_reason }}</p>
                    </div>
                @endif

                @if ($booking->status === BookingStatus::Waitlisted)
                    <div class="mt-5 rounded-2xl border border-slot-waitlist-border/45 bg-slot-waitlist-bg/65 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slot-waitlist-fg">Live Queue Rank</span>
                            <span class="rounded-full bg-slot-waitlist-fg px-2.5 py-0.5 font-mono text-[11px] font-bold text-white tabular-nums">
                                #{{ $booking->queue_position ?? 1 }} IN LINE
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-myres-muted">
                            You will be promoted manually by the Business Owner if the current slot holder cancels or is marked No-Show. Keep this pass link saved to see your live status.
                        </p>
                    </div>
                @endif

                @if (! empty($guestUpdates) && $guestUpdates->isNotEmpty())
                    <div class="no-print mt-5 rounded-2xl border border-myres-border bg-myres-subtle p-4">
                        <div class="font-mono text-[11px] font-bold tracking-wider text-myres-muted uppercase">Latest Pass Updates</div>
                        <ul class="mt-2 space-y-2 text-xs">
                            @foreach ($guestUpdates as $update)
                                <li wire:key="guest-update-{{ $update->id }}" class="rounded-xl border border-myres-border bg-myres-surface px-3 py-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-myres-ink">{{ $update->title }}</span>
                                        <span class="font-mono text-[10px] text-myres-muted">{{ $update->created_at?->timezone('Asia/Manila')->format('M j, g:i A') }}</span>
                                    </div>
                                    <p class="mt-0.5 text-myres-charcoal">{{ $update->body }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($booking->external_bridge_url)
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-myres-accent/25 bg-myres-accent-soft p-4">
                        <div>
                            <div class="text-xs font-bold text-myres-ink">Live Event / Bracket Bridge</div>
                            <div class="text-[11px] text-myres-muted">Follow live updates for this event block.</div>
                        </div>
                        <x-myres.button :href="$booking->external_bridge_url" target="_blank" rel="noopener noreferrer" variant="secondary" :arrow="true">
                            Open Live Link
                        </x-myres.button>
                    </div>
                @endif

                @if ($booking->reschedule_count > 0)
                    <div class="mt-5 rounded-2xl border border-myres-accent/30 bg-myres-accent-soft px-4 py-3 text-xs">
                        <div class="font-bold text-myres-ink">
                            Schedule Moved ({{ $booking->reschedule_count }}×)
                        </div>
                        @if ($booking->reschedule_reason)
                            <p class="mt-0.5 text-myres-charcoal">{{ $booking->reschedule_reason }}</p>
                        @endif
                    </div>
                @endif

                @if ($booking->refund_status !== null)
                    <div class="mt-5 rounded-2xl border border-myres-border bg-myres-subtle p-4 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-myres-ink">Refund Status</span>
                            <x-myres.status-pill :variant="$booking->refund_status->badgeVariant()">
                                {{ $booking->refund_status->label() }}
                            </x-myres.status-pill>
                        </div>
                        @if ($booking->refund_reason)
                            <p class="mt-1.5 text-myres-charcoal"><strong>Reason:</strong> {{ $booking->refund_reason }}</p>
                        @endif
                        @if ($booking->refund_notes)
                            <p class="mt-1 text-myres-muted"><strong>Owner note:</strong> {{ $booking->refund_notes }}</p>
                        @elseif ($booking->refund_status === \App\Enums\RefundStatus::Requested)
                            <p class="mt-1 text-myres-muted">Refunds are reviewed and fulfilled directly by {{ $booking->business?->name }}.</p>
                        @endif
                    </div>
                @endif

                @if ($booking->hasConsumableCredit())
                    <div class="mt-5 rounded-2xl border border-slot-available-border/50 bg-slot-available-bg/65 p-4 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-slot-available-fg uppercase tracking-wide">Consumable Credit &amp; On-Site Bill</span>
                            @if ($booking->isConsumableSettled())
                                <x-myres.status-pill variant="confirmed">Settled ✓</x-myres.status-pill>
                            @elseif ($booking->actual_spend_amount !== null && $booking->consumable_balance_due > 0)
                                <x-myres.status-pill variant="pending_verification">Balance Due: ₱{{ number_format($booking->consumable_balance_due, 0) }}</x-myres.status-pill>
                            @else
                                <span class="rounded-full bg-slot-available-fg/12 px-2.5 py-0.5 font-mono text-[11px] font-bold text-slot-available-fg">100% Consumable</span>
                            @endif
                        </div>

                        <div class="mt-3 space-y-1.5 rounded-xl border border-myres-border bg-myres-surface p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-myres-muted">Reservation Payment (Consumable Credit)</span>
                                <span class="font-mono font-bold text-slot-available-fg tabular-nums">₱{{ number_format($booking->consumable_credit, 0) }}</span>
                            </div>

                            @if ($booking->actual_spend_amount !== null)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-myres-muted">Total On-Site Orders (Coffee, Snacks, etc.)</span>
                                    <span class="font-mono font-bold text-myres-ink tabular-nums">₱{{ number_format($booking->actual_spend_amount, 0) }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 border-t border-myres-border pt-2">
                                    <span class="font-bold text-myres-ink">
                                        {{ $booking->isConsumableSettled() ? 'Balance Settled On-Site' : 'Remaining Balance to Pay' }}
                                    </span>
                                    <span class="font-mono text-sm font-bold tabular-nums {{ $booking->consumable_balance_due > 0 && ! $booking->isConsumableSettled() ? 'text-slot-waitlist-fg' : 'text-slot-available-fg' }}">
                                        ₱{{ number_format($booking->consumable_balance_due, 0) }}
                                    </span>
                                </div>
                                @if ($booking->remainingConsumableCredit() > 0)
                                    <p class="pt-1 text-[11px] font-medium text-slot-available-fg">
                                        You still have <strong>₱{{ number_format($booking->remainingConsumableCredit(), 0) }}</strong> unused consumable credit remaining.
                                    </p>
                                @endif
                                @if ($booking->consumable_notes)
                                    <p class="pt-1 text-[11px] text-myres-muted"><strong>Orders:</strong> {{ $booking->consumable_notes }}</p>
                                @endif
                            @else
                                <p class="pt-1 text-[11px] leading-relaxed text-myres-muted">
                                    Valid for coffee, snacks, and on-site orders. Your <strong>₱{{ number_format($booking->consumable_credit, 0) }}</strong> reservation payment will automatically be deducted from your total bill.
                                </p>
                            @endif
                        </div>
                    </div>
                @endif

                <dl class="mt-6 divide-y divide-myres-border text-sm">
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="shrink-0 text-xs font-medium text-myres-muted">Business</dt>
                        <dd class="min-w-0 break-words text-right font-bold text-myres-ink">{{ $booking->business?->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="shrink-0 text-xs font-medium text-myres-muted">Date</dt>
                        <dd class="text-right font-mono text-xs font-bold text-myres-charcoal tabular-nums">{{ $displayDate }}</dd>
                    </div>
                    <div class="py-3.5">
                        <dt class="text-xs font-medium text-myres-muted">{{ ! empty($openPlaySession) ? ($booking->business?->session_label ?: 'Open Play').' Session' : ($booking->isStayBooking() ? 'Stay Details' : 'Reserved '.($booking->business?->unitLabelPlural() ?? 'Slots')) }}</dt>
                        <dd class="mt-2 space-y-2">
                            @if (! empty($openPlaySession) && ! empty($openPlayRegistration))
                                <div class="rounded-xl border border-myres-accent/25 bg-myres-accent-soft/55 p-4 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-bold text-myres-ink">{{ $openPlaySession->title }}</span>
                                        <span class="rounded-full bg-myres-accent px-2.5 py-0.5 font-mono text-[11px] font-bold text-white tabular-nums">
                                            Queue #{{ $openPlayRegistration->queue_number }}
                                        </span>
                                    </div>
                                    <div class="mt-1.5 text-myres-charcoal">
                                        {{ $openPlaySession->courtSummaryLabel() }} · {{ $openPlaySession->formattedDate() }} · <span class="font-mono font-semibold">{{ $openPlaySession->formattedTimeWindow() }}</span>
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-myres-muted">
                                        <span class="rounded-full border border-myres-border bg-myres-surface px-2 py-0.5 font-semibold text-myres-charcoal">{{ $openPlaySession->skillTierLabel() }}</span>
                                        <span class="rounded-full border border-myres-border bg-myres-surface px-2 py-0.5 font-semibold text-myres-charcoal">{{ $openPlaySession->rotationModeLabel() }}</span>
                                        <a href="{{ route('sessions.show', ['session' => $openPlaySession->slug]) }}" class="no-print font-bold text-myres-accent hover:underline">View Live Board →</a>
                                    </div>
                                </div>
                            @elseif ($booking->isStayBooking())
                                @php
                                    $stayUnit = $booking->slots->first()?->bookableUnit;
                                    $stayUnitName = $stayUnit?->name ?? ($booking->business?->unit_label ?? 'Room');
                                    $stayUnitRoomType = $stayUnit?->roomTypeLabel();
                                @endphp
                                <div class="rounded-xl border border-myres-border bg-myres-subtle p-4 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-bold text-myres-ink">{{ $stayUnitName }}</span>
                                            @if ($stayUnitRoomType)
                                                <span class="rounded-full border border-myres-border bg-myres-surface px-2 py-0.5 text-[10px] font-semibold text-myres-charcoal">
                                                    {{ $stayUnitRoomType }}
                                                </span>
                                            @endif
                                        </div>
                                        <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[11px] font-bold text-myres-accent">
                                            {{ ($booking->booking_mode ?? \App\Enums\PricingModel::PerDay)->shortLabel() }}
                                        </span>
                                    </div>
                                    <div class="mt-2 font-mono text-xs font-semibold text-myres-charcoal">{{ $booking->staySummaryLabel() }}</div>
                                    <div class="mt-2 grid grid-cols-2 gap-2 border-t border-myres-border pt-2 font-mono text-[11px] text-myres-muted">
                                        <div>
                                            <span class="block text-[10px] uppercase">Check-In</span>
                                            <strong class="text-myres-ink">{{ $booking->check_in_at?->timezone('Asia/Manila')->format('M j, Y · h:i A') ?? '—' }}</strong>
                                        </div>
                                        <div>
                                            <span class="block text-[10px] uppercase">Check-Out</span>
                                            <strong class="text-myres-ink">{{ $booking->check_out_at?->timezone('Asia/Manila')->format('M j, Y · h:i A') ?? '—' }}</strong>
                                        </div>
                                    </div>
                                </div>
                            @else
                            @foreach ($booking->slots as $bookedSlot)
                                <div wire:key="pass-slot-{{ $bookedSlot->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-bold text-myres-ink">{{ $bookedSlot->bookableUnit?->name ?? 'Unit' }}</span>
                                            @if ($bookedSlot->bookableUnit?->roomTypeLabel())
                                                <span class="rounded-full border border-myres-border bg-myres-surface px-2 py-0.5 text-[10px] font-semibold text-myres-charcoal">
                                                    {{ $bookedSlot->bookableUnit->roomTypeLabel() }}
                                                </span>
                                            @endif
                                            <span class="font-mono text-[11px] text-myres-muted">
                                                @php $slotUnitConsumable = $bookedSlot->bookableUnit?->isConsumable() ?? false; @endphp
                                                @if ($slotUnitConsumable && $bookedSlot->unit_rate <= 0)
                                                    Included
                                                @elseif ($slotUnitConsumable)
                                                    ₱{{ number_format($bookedSlot->unit_rate, 0) }} consumable
                                                @else
                                                    ₱{{ number_format($bookedSlot->unit_rate, 0) }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    <span class="shrink-0 font-mono font-semibold text-myres-charcoal tabular-nums">{{ $bookedSlot->formattedTimeRange() }}</span>
                                </div>
                            @endforeach
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="shrink-0 text-xs font-medium text-myres-muted">{{ $booking->hasConsumableCredit() ? 'Payment & Consumable Deposit' : 'Payment & Total' }}</dt>
                        <dd class="text-right font-mono text-xs font-bold text-myres-ink tabular-nums">
                            {{ $booking->payment_method->shortLabel() }} · {{ $booking->formattedTotalAmount() }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="shrink-0 text-xs font-medium text-myres-muted">Customer</dt>
                        <dd class="min-w-0 break-words text-right">
                            <span class="font-semibold text-myres-charcoal">{{ $booking->customer_name }}</span>
                            <span class="ml-1.5 font-mono text-xs text-myres-muted">{{ $formattedPhone }}</span>
                        </dd>
                    </div>
                </dl>

                <div class="no-print mt-6 flex flex-wrap gap-2.5 pt-4">
                    <x-myres.button type="button" variant="ghost" onclick="window.print()" class="min-w-[140px] flex-1">
                        Print / Save Pass
                    </x-myres.button>

                    @if ($canGuestReschedule && ! $showReschedulePanel)
                        <x-myres.button type="button" variant="secondary" wire:click="openReschedulePanel" class="min-w-[140px] flex-1">
                            Move Schedule
                        </x-myres.button>
                    @endif

                    @if ($canRequestRefund && ! $showRefundPanel)
                        <x-myres.button type="button" variant="secondary" wire:click="openRefundPanel" class="min-w-[140px] flex-1">
                            Request Refund
                        </x-myres.button>
                    @endif

                    @if ($canSelfCancel && ! $confirmingCancel)
                        <x-myres.button type="button" variant="danger" wire:click="startCancel" class="min-w-[160px] flex-1">
                            {{ $booking->status === BookingStatus::Waitlisted ? 'Leave Waitlist Queue' : 'Cancel My Booking' }}
                        </x-myres.button>
                    @endif
                </div>

                @if ($rescheduleLockedByCutoff)
                    <p class="no-print mt-3 text-center text-[11px] text-myres-muted">
                        Self-rescheduling closes 1 hour before start time. For weather or urgent schedule moves, contact {{ $booking->business?->name }} at <strong class="font-mono text-myres-charcoal">{{ $booking->business?->contact_phone }}</strong>.
                    </p>
                @endif

                @if ($showReschedulePanel && $canGuestReschedule)
                    <div class="no-print mt-4 rounded-2xl border border-myres-accent/35 bg-myres-subtle p-5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-myres-ink">Move Reservation Schedule</h2>
                                <p class="mt-0.5 text-xs text-myres-muted">
                                    Select {{ $requiredSlotCount }} open {{ $requiredSlotCount === 1 ? 'slot' : 'slots' }} (available up to 1 hour before start time).
                                </p>
                            </div>
                            <button type="button" wire:click="closeReschedulePanel" class="min-h-9 cursor-pointer rounded-lg px-2 text-xs font-semibold text-myres-muted hover:text-myres-ink">
                                Close
                            </button>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="guest-resched-date" class="block text-xs font-semibold text-myres-charcoal">New Date</label>
                                <select id="guest-resched-date" wire:model.live="rescheduleDate" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-semibold text-myres-charcoal">
                                    @foreach ($rescheduleDateOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="guest-resched-unit" class="block text-xs font-semibold text-myres-charcoal">Target {{ $booking->business?->unit_label ?? 'Resource' }}</label>
                                <select id="guest-resched-unit" wire:model.live="rescheduleUnitId" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-semibold text-myres-charcoal">
                                    @foreach ($rescheduleUnits as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->formattedRate() }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mt-3">
                            <span class="block text-xs font-semibold text-myres-charcoal">
                                Open Time Slots ({{ count($rescheduleStartTimes) }}/{{ $requiredSlotCount }} selected)
                            </span>
                            @if ($availableRescheduleSlots === [])
                                <p class="mt-2 rounded-xl border border-dashed border-myres-border bg-myres-surface p-3 text-xs text-myres-muted">
                                    No available time slots left on this date/resource. Try another date.
                                </p>
                            @else
                                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    @foreach ($availableRescheduleSlots as $optSlot)
                                        @php $picked = in_array($optSlot['start_time'], $rescheduleStartTimes, true); @endphp
                                        <button
                                            type="button"
                                            wire:key="resched-slot-{{ $optSlot['start_time'] }}"
                                            wire:click="toggleRescheduleTime('{{ $optSlot['start_time'] }}')"
                                            class="min-h-11 cursor-pointer rounded-xl border px-2.5 py-2 text-left text-xs transition {{ $picked ? 'border-myres-accent bg-myres-accent font-bold text-white' : 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent' }}"
                                        >
                                            <div class="font-mono tabular-nums">{{ $optSlot['label'] }}</div>
                                            <div class="text-[10px] {{ $picked ? 'text-white/85' : 'text-myres-muted' }}">
                                                {{ $optSlot['is_current'] ? 'Current slot' : $optSlot['formatted_rate'] }}
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="mt-3">
                            <label for="guest-resched-reason" class="block text-xs font-semibold text-myres-charcoal">Reason (Optional)</label>
                            <input id="guest-resched-reason" type="text" wire:model="rescheduleReason" placeholder="e.g. Schedule conflict with group" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-surface px-3 text-xs text-myres-charcoal">
                        </div>

                        <div class="mt-4 flex gap-2.5">
                            <button type="button" wire:click="closeReschedulePanel" class="min-h-11 flex-1 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-semibold text-myres-charcoal">
                                Cancel
                            </button>
                            <button
                                type="button"
                                wire:click="confirmReschedule"
                                wire:loading.attr="disabled"
                                wire:target="confirmReschedule"
                                class="min-h-11 flex-1 cursor-pointer rounded-xl bg-myres-accent px-3 text-xs font-bold text-white hover:bg-myres-accent-hover disabled:opacity-50"
                            >
                                Confirm Schedule Move
                            </button>
                        </div>
                    </div>
                @endif

                @if ($showRefundPanel && $canRequestRefund)
                    <div class="no-print mt-4 rounded-2xl border border-slot-waitlist-border/60 bg-slot-waitlist-bg/45 p-5">
                        <h2 class="text-sm font-bold text-myres-ink">Request a Refund from {{ $booking->business?->name }}</h2>
                        <p class="mt-1 text-xs text-myres-charcoal">
                            Refunds are reviewed and fulfilled directly by the business owner (not myreservation.space). State your reason below:
                        </p>
                        <form wire:submit="submitRefundRequest" class="mt-3 space-y-3">
                            <div>
                                <label for="guest-refund-reason" class="block text-xs font-semibold text-myres-charcoal">Reason for Refund</label>
                                <textarea
                                    id="guest-refund-reason"
                                    rows="3"
                                    wire:model="refundReason"
                                    required
                                    placeholder="Explain why you are requesting a refund (e.g., sudden emergency, double transfer, weather issue)..."
                                    class="mt-1 w-full rounded-xl border border-myres-border bg-myres-surface p-3 text-xs text-myres-charcoal focus:border-myres-accent focus:outline-none"
                                ></textarea>
                                @error('refundReason') <p class="mt-1 text-xs font-semibold text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex gap-2.5">
                                <button type="button" wire:click="closeRefundPanel" class="min-h-11 flex-1 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-semibold text-myres-charcoal">
                                    Cancel
                                </button>
                                <button type="submit" class="min-h-11 flex-1 cursor-pointer rounded-xl bg-myres-ink px-3 text-xs font-bold text-white hover:bg-myres-ink-deep">
                                    Submit Refund Request
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                @if ($confirmingCancel && $canSelfCancel)
                    <div class="no-print mt-4 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg p-4">
                        <p class="text-sm font-bold text-slot-danger-fg">
                            {{ $booking->status === BookingStatus::Waitlisted ? 'Leave this waitlist queue?' : 'Release this reserved slot?' }}
                        </p>
                        <p class="mt-1 text-xs text-slot-danger-fg/90">
                            @if ($booking->status === BookingStatus::Waitlisted)
                                You will lose your current position in the waitlist queue for this slot.
                            @elseif ($booking->status === BookingStatus::PendingVerification && $booking->payment_submitted_at !== null)
                                Cancelling releases your reservation lock immediately. Since you already uploaded payment proof, you will be able to submit a Refund Request on this pass right after cancelling.
                            @else
                                Cancelling releases your reservation lock immediately.
                            @endif
                        </p>
                        <div class="mt-3 flex gap-2.5">
                            <button type="button" wire:click="abortCancel" class="min-h-11 flex-1 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3 text-xs font-semibold text-myres-charcoal">
                                Keep Pass
                            </button>
                            <button
                                type="button"
                                wire:click="confirmCancel"
                                wire:loading.attr="disabled"
                                wire:target="confirmCancel"
                                class="min-h-11 flex-1 cursor-pointer rounded-xl bg-slot-danger-fg px-3 text-xs font-bold text-white"
                            >
                                <span wire:loading.remove wire:target="confirmCancel">Yes, Cancel Pass</span>
                                <span wire:loading wire:target="confirmCancel">Cancelling...</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </article>
    </section>
</div>
