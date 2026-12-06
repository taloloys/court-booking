@props([
    'theme' => 'dark', // dark | light
    'showSubtitle' => true,
    'compact' => false,
])

@php
    $isDark = $theme === 'dark';
    $boxFill = $isDark ? '#1D6FE2' : '#12203B';
    $strokeColor = $isDark ? '#FFFFFF' : '#6CE5D5';
    $iconClass = $compact ? 'h-7 w-7' : 'h-9 w-9';
    $titleClass = $compact ? 'text-sm sm:text-[15px]' : 'text-[15px] sm:text-[17px]';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center '.($compact ? 'gap-2' : 'gap-2.5')]) }}>
    <svg class="{{ $iconClass }} shrink-0" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="36" height="36" rx="10" fill="{{ $boxFill }}"/>
        <rect x="8.5" y="8.5" width="19" height="19" rx="5" stroke="{{ $strokeColor }}" stroke-width="2.3"/>
        <path d="M13 18h10M18 13v10" stroke="{{ $strokeColor }}" stroke-width="2.3" stroke-linecap="round"/>
    </svg>
    <span>
        <span class="font-display block {{ $titleClass }} font-bold tracking-[-0.03em] leading-none {{ $isDark ? 'text-white' : 'text-rally-ink' }}">
            myreservation<span class="{{ $isDark ? 'text-rally-accent-light' : 'text-rally-accent' }}">.store</span>
        </span>
        @if ($showSubtitle && ! $compact)
            <span class="mt-0.5 block text-[11px] font-medium leading-none {{ $isDark ? 'text-rally-on-dark-muted' : 'text-rally-muted' }}">
                Live Slots · Instant QR Pass
            </span>
        @endif
    </span>
</span>
