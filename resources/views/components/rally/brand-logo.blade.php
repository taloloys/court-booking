@props([
    'theme' => 'dark', // dark | light
    'showSubtitle' => true,
])

@php
    $isDark = $theme === 'dark';
    $boxFill = $isDark ? '#C8F169' : '#173F32';
    $strokeColor = $isDark ? '#173F32' : '#C8F169';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg class="h-9 w-9 shrink-0" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="36" height="36" rx="10" fill="{{ $boxFill }}"/>
        <circle cx="16.5" cy="15.5" r="6.75" stroke="{{ $strokeColor }}" stroke-width="2.5"/>
        <path d="M21.5 20.5L27.5 26.5" stroke="{{ $strokeColor }}" stroke-width="2.75" stroke-linecap="round"/>
        <circle cx="16.5" cy="15.5" r="1.75" fill="{{ $strokeColor }}"/>
    </svg>
    <span>
        <span class="block text-base font-bold tracking-[0.12em] leading-none {{ $isDark ? 'text-rally-on-dark' : 'text-rally-forest' }}">
            RALLY
        </span>
        @if ($showSubtitle)
            <span class="mt-0.5 block text-[11px] font-medium leading-none {{ $isDark ? 'text-rally-on-dark-muted' : 'text-rally-muted' }}">
                Pickleball · CourtPass
            </span>
        @endif
    </span>
</span>
