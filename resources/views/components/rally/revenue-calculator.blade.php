@props([
    'idPrefix' => 'calc',
    'trialModalId' => null,
])

@php
    $presets = [
        ['id' => 'appointment', 'label' => 'Standard Slot', 'rate' => 350, 'slots' => 6],
        ['id' => 'salon', 'label' => 'Salon / Clinic', 'rate' => 450, 'slots' => 5],
        ['id' => 'study', 'label' => 'Study Table', 'rate' => 150, 'slots' => 12],
        ['id' => 'pension', 'label' => 'Pension Room', 'rate' => 1200, 'slots' => 3],
        ['id' => 'studio', 'label' => 'Studio / Hall', 'rate' => 700, 'slots' => 4],
        ['id' => 'pickleball', 'label' => 'Pickleball Court', 'rate' => 350, 'slots' => 6],
    ];
    $defaultRate = 350;
    $defaultSlots = 6;
    $defaultMonthly = $defaultRate * $defaultSlots * 4;
    $defaultNet = max(0, $defaultMonthly - 700);
    $defaultBreakEven = max(1, (int) ceil(700 / $defaultRate));
    $defaultKeepPct = $defaultMonthly > 0 ? (int) round(($defaultNet / $defaultMonthly) * 100) : 0;
    $resolvedTrialModalId = $trialModalId ?? "{$idPrefix}-trial-modal";
@endphp

<div
    wire:ignore
    data-revenue-calculator
    {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-6 lg:grid-cols-12']) }}
>
    {{-- Left Panel: Warm Cream Controls --}}
    <div class="rounded-[24px] border border-rally-border bg-rally-cream p-6 text-rally-charcoal sm:p-8 lg:col-span-6">
        <div>
            <h3 class="font-display text-xl font-bold tracking-[-0.02em] text-rally-ink sm:text-2xl">
                Empty Slot Revenue Calculator
            </h3>
            <p class="mt-1 text-xs text-rally-muted sm:text-sm">
                Pick any business type or drag the sliders to estimate extra monthly earnings from filling open booking slots.
            </p>
        </div>

        {{-- Industry Quick Presets --}}
        <div class="mt-5 flex flex-wrap gap-2" role="group" aria-label="Calculator industry presets">
            @foreach ($presets as $preset)
                @php $isActive = $preset['id'] === 'appointment'; @endphp
                <button
                    type="button"
                    data-calc-preset="{{ $preset['id'] }}"
                    data-rate="{{ $preset['rate'] }}"
                    data-slots="{{ $preset['slots'] }}"
                    aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                    class="min-h-11 cursor-pointer rounded-full border px-4 text-xs font-bold transition duration-200 ease-[var(--ease-onda-snap)] {{ $isActive ? 'border-rally-accent bg-rally-accent text-white shadow-xs' : 'border-rally-border bg-rally-surface text-rally-charcoal hover:border-rally-accent/40 hover:bg-rally-accent-soft/50' }}"
                >
                    {{ $preset['label'] }}
                </button>
            @endforeach
        </div>

        <x-rally.section-divider class="my-6" />

        <div class="flex flex-col gap-6">
            <div>
                <div class="flex items-center justify-between gap-3 text-sm font-semibold">
                    <label for="{{ $idPrefix }}-rate" class="text-rally-ink">Price per Booking</label>
                    <span data-calc-rate-output class="shrink-0 whitespace-nowrap font-mono text-base font-bold text-rally-ink tabular-nums">₱{{ number_format($defaultRate) }}</span>
                </div>
                <input
                    id="{{ $idPrefix }}-rate"
                    data-calc-rate
                    type="range"
                    min="100"
                    max="3000"
                    step="50"
                    value="{{ $defaultRate }}"
                    class="rally-range mt-3 w-full cursor-pointer"
                >
                <div class="mt-1.5 flex justify-between font-mono text-[11px] text-rally-muted">
                    <span>₱100</span>
                    <span>₱3,000</span>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between gap-3 text-sm font-semibold">
                    <label for="{{ $idPrefix }}-slots" class="text-rally-ink">Extra Bookings per Week</label>
                    <span data-calc-slots-output class="shrink-0 whitespace-nowrap font-mono text-base font-bold text-rally-ink tabular-nums">{{ $defaultSlots }} bookings / wk</span>
                </div>
                <input
                    id="{{ $idPrefix }}-slots"
                    data-calc-slots
                    type="range"
                    min="1"
                    max="30"
                    step="1"
                    value="{{ $defaultSlots }}"
                    class="rally-range mt-3 w-full cursor-pointer"
                >
                <div class="mt-1.5 flex justify-between font-mono text-[11px] text-rally-muted">
                    <span>1 / wk</span>
                    <span>30 / wk</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Panel: Deep Editorial KPI Outcome Card --}}
    <div class="relative flex flex-col justify-between overflow-hidden rounded-[24px] bg-rally-ink p-6 text-white shadow-[var(--shadow-rally-float)] sm:p-8 lg:col-span-6">
        <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-55" />

        <div class="relative">
            <div class="font-mono text-xs font-semibold tracking-[0.1em] text-rally-on-dark-muted uppercase">
                You Keep (After ₱700)
            </div>
            <div class="mt-2 flex flex-wrap items-baseline gap-2.5">
                <div
                    data-calc-net
                    data-num-value="{{ $defaultNet }}"
                    class="font-display text-5xl font-semibold tracking-[-0.035em] text-rally-accent-light tabular-nums sm:text-6xl"
                >
                    ₱{{ number_format($defaultNet) }}
                </div>
                <span class="font-mono text-xs font-semibold text-white/75 uppercase">/ month net</span>
            </div>

            <div class="mt-6 grid grid-cols-2 divide-x divide-white/14 rounded-[18px] border border-white/12 bg-rally-ink-deep/75">
                <div class="min-w-0 p-3.5 sm:p-5">
                    <div class="text-xs font-medium text-rally-on-dark-muted">Extra Income / Month</div>
                    <div
                        data-calc-monthly
                        data-num-value="{{ $defaultMonthly }}"
                        class="font-display mt-1 break-words text-xl font-bold text-white tabular-nums sm:text-3xl"
                    >
                        ₱{{ number_format($defaultMonthly) }}
                    </div>
                </div>
                <div class="min-w-0 p-3.5 sm:p-5">
                    <div class="text-xs font-medium text-rally-on-dark-muted">Pays for Itself In</div>
                    <div
                        data-calc-breakeven
                        class="font-display mt-1 break-words text-xl font-bold text-white tabular-nums sm:text-3xl"
                    >
                        {{ $defaultBreakEven }} {{ $defaultBreakEven === 1 ? 'booking' : 'bookings' }}
                    </div>
                </div>
            </div>

            {{-- Live Animated Keep-Ratio Bar --}}
            <div class="mt-4 rounded-[14px] border border-white/10 bg-rally-ink-deep/55 px-4 py-3">
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="font-medium text-rally-on-dark-muted">Share of extra revenue you keep</span>
                    <span data-calc-keep-pct class="font-mono font-bold text-rally-accent-light tabular-nums">{{ $defaultKeepPct }}% kept</span>
                </div>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-white/10" aria-hidden="true">
                    <div
                        data-calc-keep-bar
                        class="h-full rounded-full bg-gradient-to-r from-rally-accent via-rally-accent-vivid to-rally-accent-light transition-[width] duration-300 ease-[var(--ease-onda)]"
                        style="width: {{ $defaultKeepPct }}%"
                    ></div>
                </div>
                <div class="mt-1.5 flex items-center justify-between text-[10px] text-rally-on-dark-muted">
                    <span>Flat ₱700 subscription</span>
                    <span class="font-mono text-white/80">0% per-booking cut</span>
                </div>
            </div>
        </div>

        <div class="relative mt-6 flex flex-col gap-2.5 sm:flex-row">
            <x-rally.button
                type="button"
                variant="primary"
                :arrow="true"
                data-trial-modal-open="{{ $resolvedTrialModalId }}"
                class="flex-1 justify-between"
            >
                Start 30-Day Free Trial
            </x-rally.button>

            <x-rally.button
                :href="route('login')"
                variant="dark"
                :arrow="true"
                class="justify-between"
            >
                Owner Sign In
            </x-rally.button>
        </div>
    </div>
</div>
