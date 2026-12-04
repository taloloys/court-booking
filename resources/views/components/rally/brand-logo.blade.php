@props([
    'theme' => 'dark', // dark | light
    'showSubtitle' => true,
])

@php
    $isDark = $theme === 'dark';
    $boxFill = $isDark ? '#4338CA' : '#111827';
    $strokeColor = $isDark ? '#FFFFFF' : '#A5B4FC';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="36" height="36" rx="10" fill="{{ $boxFill }}"/>
        <rect x="9" y="9" width="18" height="18" rx="5" stroke="{{ $strokeColor }}" stroke-width="2.5"/>
        <path d="M13 18h10M18 13v10" stroke="{{ $strokeColor }}" stroke-width="2.4" stroke-linecap="round"/>
    </svg>
    <span>
        <span class="block text-sm font-bold tracking-[-0.02em] leading-none sm:text-base {{ $isDark ? 'text-rally-on-dark' : 'text-rally-ink' }}">
            myreservation<span class="{{ $isDark ? 'text-rally-accent-light' : 'text-rally-accent' }}">.store</span>
        </span>
        @if ($showSubtitle)
            <span class="mt-0.5 block text-[11px] font-medium leading-none {{ $isDark ? 'text-rally-on-dark-muted' : 'text-rally-muted' }}">
                Instant Booking · QR Pass
            </span>
        @endif
    </span>
</span>
