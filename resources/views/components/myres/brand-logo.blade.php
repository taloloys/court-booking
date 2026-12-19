@props([
    'theme' => 'dark', // dark | light
    'showSubtitle' => true,
    'compact' => false,
])

@php
    $isDark = $theme === 'dark';
    $iconClass = $compact ? 'h-7 w-7' : 'h-9 w-9';
    $titleClass = $compact ? 'text-sm sm:text-[15px]' : 'text-[15px] sm:text-[17px]';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex min-w-0 items-center '.($compact ? 'gap-1.5 sm:gap-2' : 'gap-2.5')]) }}>
    <img
        src="{{ asset('images/brand-logo.png') }}"
        alt=""
        aria-hidden="true"
        width="36"
        height="36"
        class="{{ $iconClass }} shrink-0 object-cover {{ $compact ? 'rounded-[8px]' : 'rounded-[10px]' }} {{ $isDark ? 'ring-1 ring-white/15' : 'ring-1 ring-myres-border shadow-xs' }}"
    >
    <span class="min-w-0">
        <span class="font-display block truncate {{ $titleClass }} font-bold tracking-[-0.03em] leading-none {{ $isDark ? 'text-white' : 'text-myres-ink' }}">
            myreservation<span class="{{ $isDark ? 'text-myres-accent-light' : 'text-myres-accent' }}">.space</span>
        </span>
        @if ($showSubtitle && ! $compact)
            <span class="mt-0.5 block truncate text-[11px] font-medium leading-none {{ $isDark ? 'text-myres-on-dark-muted' : 'text-myres-muted' }}">
                Live Slots · Instant QR Pass
            </span>
        @endif
    </span>
</span>
