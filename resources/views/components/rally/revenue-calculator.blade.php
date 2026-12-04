@props([
    'idPrefix' => 'calc',
])

@php
    $presets = [
        ['id' => 'pickleball', 'label' => 'Pickleball Court', 'rate' => 350, 'slots' => 6],
        ['id' => 'study', 'label' => 'Study Table', 'rate' => 150, 'slots' => 12],
        ['id' => 'salon', 'label' => 'Salon / Clinic', 'rate' => 450, 'slots' => 5],
        ['id' => 'pension', 'label' => 'Pension Room', 'rate' => 1200, 'slots' => 3],
    ];
    $defaultRate = 350;
    $defaultSlots = 6;
    $defaultMonthly = $defaultRate * $defaultSlots * 4;
    $defaultNet = max(0, $defaultMonthly - 700);
    $defaultBreakEven = max(1, (int) ceil(700 / $defaultRate));
@endphp

<div
    wire:ignore
    data-revenue-calculator
    {{ $attributes->merge(['class' => 'rounded-3xl border border-white/15 bg-rally-surface p-6 text-rally-charcoal shadow-[var(--shadow-rally-float)] sm:p-7']) }}
>
    <div>
        <h3 class="text-lg font-bold tracking-tight text-rally-ink">Empty Slot Revenue Calculator</h3>
        <p class="mt-1 text-xs leading-relaxed text-rally-muted">
            See how quickly ₱700/month pays for itself — pick a venue preset or drag the sliders to match your rate.
        </p>
    </div>

    {{-- Industry Quick Presets --}}
    <div class="mt-4 flex flex-wrap gap-1.5" role="group" aria-label="Calculator industry presets">
        @foreach ($presets as $preset)
            @php $isActive = $preset['id'] === 'pickleball'; @endphp
            <button
                type="button"
                data-calc-preset="{{ $preset['id'] }}"
                data-rate="{{ $preset['rate'] }}"
                data-slots="{{ $preset['slots'] }}"
                aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                class="min-h-11 cursor-pointer rounded-xl border px-3 text-xs font-semibold transition duration-200 ease-[var(--ease-onda)] {{ $isActive ? 'border-rally-accent bg-rally-accent text-white shadow-xs' : 'border-rally-border bg-rally-subtle text-rally-charcoal hover:border-rally-accent/40 hover:bg-rally-accent-soft/50' }}"
            >
                {{ $preset['label'] }}
            </button>
        @endforeach
    </div>

    <div class="mt-5 flex flex-col gap-5">
        <div>
            <div class="flex items-center justify-between text-xs font-semibold">
                <label for="{{ $idPrefix }}-rate" class="text-rally-charcoal">Your Price per Booking</label>
                <span data-calc-rate-output class="font-mono text-sm font-bold text-rally-ink tabular-nums">₱{{ number_format($defaultRate) }}</span>
            </div>
            <input
                id="{{ $idPrefix }}-rate"
                data-calc-rate
                type="range"
                min="100"
                max="3000"
                step="50"
                value="{{ $defaultRate }}"
                class="rally-range mt-2.5 w-full cursor-pointer"
            >
        </div>

        <div>
            <div class="flex items-center justify-between text-xs font-semibold">
                <label for="{{ $idPrefix }}-slots" class="text-rally-charcoal">Extra Bookings per Week</label>
                <span data-calc-slots-output class="font-mono text-sm font-bold text-rally-ink tabular-nums">{{ $defaultSlots }} bookings / wk</span>
            </div>
            <p class="mt-0.5 text-[11px] text-rally-muted">e.g. after-hours online bookings or cancelled slots filled from your waitlist</p>
            <input
                id="{{ $idPrefix }}-slots"
                data-calc-slots
                type="range"
                min="1"
                max="30"
                step="1"
                value="{{ $defaultSlots }}"
                class="rally-range mt-2.5 w-full cursor-pointer"
            >
        </div>
    </div>

    <x-rally.section-divider class="my-5" />

    {{-- Focal Net Outcome + Supporting Breakdown --}}
    <div class="overflow-hidden rounded-2xl border border-rally-border bg-rally-subtle">
        <div class="flex flex-wrap items-baseline justify-between gap-2 bg-rally-accent-soft/85 px-4 py-4">
            <div class="text-xs font-semibold text-rally-accent">You Keep (After ₱700)</div>
            <div
                data-calc-net
                data-num-value="{{ $defaultNet }}"
                class="font-mono text-3xl font-bold tracking-tight text-rally-ink tabular-nums"
            >
                ₱{{ number_format($defaultNet) }}
            </div>
        </div>

        <div class="grid grid-cols-2 divide-x divide-rally-border border-t border-rally-border bg-rally-surface">
            <div class="px-4 py-3.5">
                <div class="text-[11px] font-medium text-rally-muted">Extra Income / Month</div>
                <div
                    data-calc-monthly
                    data-num-value="{{ $defaultMonthly }}"
                    class="mt-0.5 font-mono text-base font-bold text-rally-ink tabular-nums"
                >
                    ₱{{ number_format($defaultMonthly) }}
                </div>
            </div>
            <div class="px-4 py-3.5">
                <div class="text-[11px] font-medium text-rally-muted">Pays for Itself In</div>
                <div
                    data-calc-breakeven
                    class="mt-0.5 font-mono text-base font-bold text-rally-ink tabular-nums"
                >
                    {{ $defaultBreakEven }} {{ $defaultBreakEven === 1 ? 'booking' : 'bookings' }}
                </div>
            </div>
        </div>
    </div>
</div>
