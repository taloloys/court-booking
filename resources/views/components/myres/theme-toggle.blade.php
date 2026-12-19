@props([
    'tone' => 'auto', // dark | auto | surface
    'compact' => false,
])

@php
    $classes = match ($tone) {
        'dark' => 'border-white/16 bg-myres-ink-deep/75 text-myres-on-dark hover:border-white/30 hover:bg-myres-ink-deep',
        'surface' => 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent hover:text-myres-ink',
        default => 'border-white/18 bg-white/8 text-myres-on-dark hover:bg-white/15 lg:border-myres-border lg:bg-myres-subtle lg:text-myres-charcoal lg:hover:border-myres-accent lg:hover:text-myres-ink',
    };
    $sizeClasses = $compact
        ? 'h-11 w-11 md:h-9 md:w-9 rounded-[10px]'
        : 'h-11 w-11 rounded-xl';
@endphp

<button
    type="button"
    data-theme-toggle
    aria-label="Toggle light and dark mode"
    aria-pressed="false"
    title="Toggle light / dark mode"
    {{ $attributes->merge(['class' => "inline-flex shrink-0 cursor-pointer items-center justify-center border transition duration-200 ease-[var(--ease-onda)] active:scale-[0.96] {$sizeClasses} {$classes}"]) }}
>
    {{-- Moon icon (shown in light mode -> click to enter dark mode) --}}
    <svg class="myres-theme-icon-moon h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/>
    </svg>
    {{-- Sun icon (shown in dark mode -> click to enter light mode) --}}
    <svg class="myres-theme-icon-sun h-4 w-4 text-myres-accent-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="4"/>
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
    </svg>
</button>
