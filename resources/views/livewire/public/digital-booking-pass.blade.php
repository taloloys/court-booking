@php
    use App\Enums\BookingStatus;

    $statusBanner = match ($booking->status) {
        BookingStatus::Waitlisted => [
            'class' => 'bg-slot-waitlist-bg text-slot-waitlist-fg border-b border-slot-waitlist-border/40',
            'title' => 'Waitlisted — Position #'.($booking->queue_position ?? 1).' in Queue',
            'subtitle' => 'Keep this page open. Status updates automatically every 10 seconds when promoted by the Court Owner.',
            'pill' => 'Live Queue',
        ],
        BookingStatus::CheckedIn => [
            'class' => 'bg-slot-checked-bg text-slot-checked-fg border-b border-slot-checked-fg/20',
            'title' => 'Checked In — Enjoy Your Game',
            'subtitle' => 'Verified at the venue front desk.',
            'pill' => 'Verified',
        ],
        BookingStatus::NoShow => [
            'class' => 'bg-slot-danger-bg text-slot-danger-fg border-b border-slot-danger-fg/20',
            'title' => 'No-Show — Slot Released',
            'subtitle' => 'This booking was marked No-Show by the venue caretaker.',
            'pill' => 'Inactive',
        ],
        BookingStatus::Cancelled => [
            'class' => 'bg-slot-blocked-bg text-slot-blocked-fg border-b border-rally-border',
            'title' => 'Cancelled — Slot Released',
            'subtitle' => 'This booking is no longer active and the court slot has been released.',
            'pill' => 'Inactive',
        ],
        default => [
            'class' => 'bg-rally-forest text-rally-on-dark',
            'title' => 'Confirmed — Ready to Play',
            'subtitle' => 'Present this QR code to the court caretaker when checking in.',
            'pill' => 'Live Pass',
        ],
    };

    $isInactive = in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::NoShow], true);
@endphp

<div wire:poll.10s="refreshPass">
    <section class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ $booking->venue ? route('venues.show', ['venue' => $booking->venue->slug]) : route('venues.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-rally-forest hover:text-rally-court">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>Back to {{ $booking->venue?->name ?? 'Partner Venues' }}</span>
            </a>

            <span class="inline-flex items-center gap-1.5 rounded-full border border-rally-border bg-rally-surface px-3 py-1 font-mono text-[11px] font-semibold text-rally-muted">
                <span class="h-1.5 w-1.5 rounded-full {{ $isInactive ? 'bg-rally-muted' : 'animate-pulse bg-rally-court' }}"></span>
                Auto-refresh 10s
            </span>
        </div>

        {{-- Digital QR Booking Pass Card --}}
        <article id="digital-pass-card" class="overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-float)]">
            <div class="relative overflow-hidden px-6 py-6 {{ $statusBanner['class'] }}">
                @if ($booking->status === BookingStatus::Confirmed)
                    <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-55" />
                @endif
                <div class="relative">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-mono text-xs font-bold tracking-wider uppercase">{{ $booking->booking_code }}</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-black/15 px-3 py-1 font-mono text-[11px] font-semibold">
                            <span class="h-1.5 w-1.5 rounded-full {{ $booking->status === BookingStatus::Confirmed ? 'bg-rally-lime' : 'bg-current' }}"></span>
                            {{ $statusBanner['pill'] }}
                        </span>
                    </div>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">{{ $statusBanner['title'] }}</h1>
                    <p class="mt-1 text-xs opacity-90">{{ $statusBanner['subtitle'] }}</p>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                {{-- Scannable ISO-Compliant Verification QR Block --}}
                <div class="flex flex-col items-center rounded-2xl border border-rally-border bg-rally-subtle p-6 text-center transition {{ $isInactive ? 'opacity-45 grayscale' : '' }}">
                    <div class="rounded-2xl bg-white p-3 shadow-xs ring-1 ring-rally-border" role="img" aria-label="Scannable QR code for booking {{ $booking->booking_code }}">
                        {!! $qrSvg !!}
                    </div>
                    <p class="mt-3 font-mono text-base font-bold tracking-wider text-rally-forest">{{ $booking->booking_code }}</p>
                    <p class="mt-0.5 text-xs text-rally-muted">
                        {{ $isInactive ? 'Pass voided — slot returned to availability' : 'Screenshot or print this pass for court check-in' }}
                    </p>
                </div>

                @if ($booking->status === BookingStatus::Waitlisted)
                    <div class="mt-5 rounded-2xl border border-slot-waitlist-border/45 bg-slot-waitlist-bg/65 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slot-waitlist-fg">Live Queue Rank</span>
                            <span class="rounded-full bg-slot-waitlist-fg px-2.5 py-0.5 font-mono text-[11px] font-bold text-white tabular-nums">
                                #{{ $booking->queue_position ?? 1 }} IN LINE
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-rally-muted">
                            You will be promoted manually by the Court Owner if the current slot holder cancels or is marked No-Show. This pass flips to Confirmed automatically.
                        </p>
                    </div>
                @endif

                @if ($booking->tournament_standings_url)
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rally-forest/20 bg-rally-lime/25 p-4">
                        <div>
                            <div class="text-xs font-bold text-rally-forest">Tournament Live Standings Bridge</div>
                            <div class="text-[11px] text-rally-muted">Follow live bracket scores for this tournament block.</div>
                        </div>
                        <x-rally.button :href="$booking->tournament_standings_url" target="_blank" rel="noopener noreferrer" variant="secondary" :arrow="true">
                            Live Standings
                        </x-rally.button>
                    </div>
                @endif

                @if ($actionError)
                    <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                        {{ $actionError }}
                    </div>
                @endif

                {{-- Full Multi-Slot Booking Breakdown --}}
                <dl class="mt-6 divide-y divide-rally-border text-sm">
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Venue</dt>
                        <dd class="text-right font-bold text-rally-forest">{{ $booking->venue?->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Date</dt>
                        <dd class="text-right font-mono text-xs font-bold text-rally-charcoal tabular-nums">{{ $displayDate }}</dd>
                    </div>
                    <div class="py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Reserved Slot(s)</dt>
                        <dd class="mt-2 space-y-2">
                            @foreach ($booking->slots as $bookedSlot)
                                <div wire:key="pass-slot-{{ $bookedSlot->id }}" class="flex items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3.5 py-2.5 text-xs">
                                    <div>
                                        <span class="font-bold text-rally-forest">{{ $bookedSlot->court?->name ?? 'Court' }}</span>
                                        @if ($bookedSlot->court)
                                            <span class="ml-1.5 text-[11px] text-rally-muted">· {{ $bookedSlot->court->environment->label() }}</span>
                                        @endif
                                    </div>
                                    <span class="font-mono font-semibold text-rally-charcoal tabular-nums">{{ $bookedSlot->formattedTimeRange() }}</span>
                                </div>
                            @endforeach
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Player</dt>
                        <dd class="text-right">
                            <span class="font-semibold text-rally-charcoal">{{ $booking->user_name }}</span>
                            <span class="ml-1.5 font-mono text-xs text-rally-muted">{{ $formattedPhone }}</span>
                        </dd>
                    </div>
                </dl>

                {{-- Actions --}}
                <div class="no-print mt-6 flex flex-col gap-3 pt-4 sm:flex-row">
                    <x-rally.button type="button" variant="ghost" onclick="window.print()" class="flex-1">
                        Print / Save Pass
                    </x-rally.button>

                    @if ($canSelfCancel && ! $confirmingCancel)
                        <x-rally.button type="button" variant="danger" wire:click="startCancel" class="flex-1">
                            {{ $booking->status === BookingStatus::Confirmed ? 'Cancel My Booking' : 'Leave Waitlist Queue' }}
                        </x-rally.button>
                    @endif
                </div>

                {{-- Inline Self-Cancel Confirmation Box --}}
                @if ($confirmingCancel && $canSelfCancel)
                    <div class="no-print mt-4 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg p-4">
                        <p class="text-sm font-bold text-slot-danger-fg">
                            {{ $booking->status === BookingStatus::Confirmed ? 'Release this court slot?' : 'Leave this waitlist queue?' }}
                        </p>
                        <p class="mt-1 text-xs text-slot-danger-fg/90">
                            {{ $booking->status === BookingStatus::Confirmed
                                ? 'Cancelling frees your reservation immediately so the Court Owner can promote the next player in the waitlist queue.'
                                : 'You will lose your current position in the waitlist queue for this slot.' }}
                        </p>
                        <div class="mt-3 flex gap-2.5">
                            <button type="button" wire:click="abortCancel" class="min-h-11 flex-1 cursor-pointer rounded-xl border border-rally-border bg-white px-3 text-xs font-semibold text-rally-charcoal">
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
