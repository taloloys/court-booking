<x-layouts.app :title="'Booking Pass '.$pass['code'].' | RALLY'">
    <section class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:px-8" data-page="booking-pass">
        <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('venues.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-rally-forest hover:text-rally-court">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>Back to Venues</span>
            </a>

            {{-- Frontend state switcher for previewing Confirmed vs Waitlisted pass states --}}
            <div class="flex items-center gap-1.5 rounded-full border border-rally-border bg-rally-surface p-1 text-xs">
                <a href="{{ route('bookings.pass', ['code' => 'CP-20261129-X8F2']) }}" class="inline-flex min-h-9 items-center rounded-full px-3 font-semibold transition {{ $pass['status'] === 'confirmed' ? 'bg-rally-forest text-rally-lime' : 'text-rally-muted hover:text-rally-forest' }}">
                    Confirmed
                </a>
                <a href="{{ route('bookings.pass', ['code' => 'CP-20261129-W104']) }}" class="inline-flex min-h-9 items-center rounded-full px-3 font-semibold transition {{ $pass['status'] === 'waitlisted' ? 'bg-rally-forest text-rally-lime' : 'text-rally-muted hover:text-rally-forest' }}">
                    Waitlisted #1
                </a>
            </div>
        </div>

        @php
            $statusBanner = match ($pass['status']) {
                'waitlisted' => [
                    'class' => 'bg-slot-waitlist-bg text-slot-waitlist-fg border-b border-slot-waitlist-border/40',
                    'title' => 'Waitlisted — Position #'.$pass['queue_position'].' in Queue',
                    'subtitle' => 'Keep this page open. Status updates automatically when promoted by the Court Owner.',
                ],
                'checked_in' => [
                    'class' => 'bg-slot-checked-bg text-slot-checked-fg border-b border-slot-checked-fg/20',
                    'title' => 'Checked In — Enjoy Your Game',
                    'subtitle' => 'Verified at the venue front desk.',
                ],
                'cancelled' => [
                    'class' => 'bg-slot-blocked-bg text-slot-blocked-fg border-b border-rally-border',
                    'title' => 'Cancelled — Slot Released',
                    'subtitle' => 'This booking is no longer active.',
                ],
                default => [
                    'class' => 'bg-rally-forest text-rally-on-dark',
                    'title' => 'Confirmed — Ready to Play',
                    'subtitle' => 'Present this QR code to the court caretaker when checking in.',
                ],
            };
        @endphp

        {{-- Digital QR Booking Pass Card --}}
        <article id="digital-pass-card" class="overflow-hidden rounded-3xl border border-rally-border bg-rally-surface shadow-[var(--shadow-rally-float)]">
            <div id="pass-status-banner" class="relative overflow-hidden px-6 py-6 {{ $statusBanner['class'] }}">
                @if ($pass['status'] === 'confirmed')
                    <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-55" />
                @endif
                <div class="relative">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-mono text-xs font-bold tracking-wider uppercase">{{ $pass['code'] }}</span>
                        <span id="pass-live-pill" class="inline-flex items-center gap-1.5 rounded-full bg-black/15 px-3 py-1 font-mono text-[11px] font-semibold">
                            <span id="pass-live-dot" class="h-1.5 w-1.5 rounded-full {{ $pass['status'] === 'confirmed' ? 'bg-rally-lime' : 'bg-current' }}"></span>
                            {{ $pass['status'] === 'cancelled' ? 'Inactive' : 'Digital Pass' }}
                        </span>
                    </div>
                    <h1 id="pass-status-title" class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">{{ $statusBanner['title'] }}</h1>
                    <p id="pass-status-subtitle" class="mt-1 text-xs opacity-90">{{ $statusBanner['subtitle'] }}</p>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                {{-- Verification QR Block --}}
                <div id="pass-qr-wrapper" class="flex flex-col items-center rounded-2xl border border-rally-border bg-rally-subtle p-6 text-center transition">
                    <div id="pass-qr-target" data-qr-code="{{ $pass['code'] }}" class="rounded-2xl bg-white p-3 shadow-xs ring-1 ring-rally-border">
                        {{-- Vector QR preview rendered by rally-ui.js (upgraded to ISO SVG QR in Phase C) --}}
                    </div>
                    <p class="mt-3 font-mono text-base font-bold tracking-wider text-rally-forest">{{ $pass['code'] }}</p>
                    <p id="pass-qr-caption" class="mt-0.5 text-xs text-rally-muted">Screenshot or print this pass for court check-in</p>
                </div>

                @if ($pass['status'] === 'waitlisted')
                    <div class="mt-5 rounded-2xl border border-slot-waitlist-border/45 bg-slot-waitlist-bg/65 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slot-waitlist-fg">Queue Status</span>
                            <span class="rounded-full bg-slot-waitlist-fg px-2.5 py-0.5 font-mono text-[11px] font-bold text-white">
                                #{{ $pass['queue_position'] }} IN LINE
                            </span>
                        </div>
                        <p class="mt-1.5 text-xs leading-relaxed text-rally-muted">
                            You will be promoted manually by the Court Owner if the current slot holder cancels or is marked No-Show.
                        </p>
                    </div>
                @endif

                {{-- Booking Details --}}
                <dl class="mt-6 divide-y divide-rally-border text-sm">
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Venue</dt>
                        <dd class="text-right font-bold text-rally-forest">{{ $pass['venue'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Date</dt>
                        <dd class="text-right font-mono text-xs font-bold text-rally-charcoal tabular-nums">{{ $pass['date'] }}</dd>
                    </div>
                    <div class="py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Reserved Slot(s)</dt>
                        <dd class="mt-2 space-y-2">
                            @foreach ($pass['slots'] as $bookedSlot)
                                <div class="flex items-center justify-between rounded-xl border border-rally-border bg-rally-subtle px-3.5 py-2.5 text-xs">
                                    <span class="font-bold text-rally-forest">{{ $bookedSlot['court'] }}</span>
                                    <span class="font-mono font-semibold text-rally-charcoal tabular-nums">{{ $bookedSlot['time'] }}</span>
                                </div>
                            @endforeach
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-xs font-medium text-rally-muted">Player</dt>
                        <dd class="text-right">
                            <span class="font-semibold text-rally-charcoal">{{ $pass['user'] }}</span>
                            <span class="ml-1.5 font-mono text-xs text-rally-muted">{{ $pass['phone'] }}</span>
                        </dd>
                    </div>
                </dl>

                {{-- Actions --}}
                <div id="pass-actions" class="no-print mt-6 flex flex-col gap-3 pt-4 sm:flex-row">
                    <x-rally.button type="button" variant="ghost" onclick="window.print()" class="flex-1">
                        Print / Save Pass
                    </x-rally.button>

                    @if (in_array($pass['status'], ['confirmed', 'waitlisted']))
                        <x-rally.button id="self-cancel-trigger" type="button" variant="danger" class="flex-1">
                            {{ $pass['status'] === 'confirmed' ? 'Cancel My Booking' : 'Leave Waitlist Queue' }}
                        </x-rally.button>
                    @endif
                </div>

                {{-- Inline Self-Cancel Confirmation Box --}}
                <div id="self-cancel-confirm" class="no-print mt-4 hidden rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg p-4">
                    <p class="text-sm font-bold text-slot-danger-fg">Release this slot?</p>
                    <p class="mt-1 text-xs text-slot-danger-fg/90">
                        Cancelling frees your reservation immediately so the Court Owner can promote the next player in the waitlist queue.
                    </p>
                    <div class="mt-3 flex gap-2.5">
                        <button type="button" id="cancel-abort-btn" class="min-h-11 flex-1 rounded-xl border border-rally-border bg-white px-3 text-xs font-semibold text-rally-charcoal cursor-pointer">
                            Keep Pass
                        </button>
                        <button type="button" id="cancel-confirm-btn" class="min-h-11 flex-1 rounded-xl bg-slot-danger-fg px-3 text-xs font-bold text-white cursor-pointer">
                            Yes, Cancel Pass
                        </button>
                    </div>
                </div>
            </div>
        </article>
    </section>
</x-layouts.app>
