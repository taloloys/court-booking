@props([
    'variant' => 'primary', // primary | secondary | outline | danger | ghost | dark
    'href' => null,
    'type' => 'button',
    'arrow' => false,
])

@php
    $base = 'group inline-flex min-h-12 items-center justify-center gap-3 rounded-xl px-5 py-2.5 text-sm font-bold transition duration-300 ease-[var(--ease-onda)] active:scale-[0.98] cursor-pointer disabled:cursor-not-allowed disabled:opacity-50';
    $styles = match ($variant) {
        'primary' => 'bg-rally-accent text-white hover:bg-rally-accent-hover shadow-xs',
        'secondary' => 'bg-rally-ink text-rally-on-dark hover:bg-rally-ink-deep dark:border dark:border-white/15 dark:hover:bg-white/10',
        'outline' => 'border border-rally-accent bg-rally-surface text-rally-accent hover:bg-rally-accent-soft',
        'danger' => 'border border-slot-danger-fg/30 bg-slot-danger-bg text-slot-danger-fg hover:bg-slot-danger-fg hover:text-white',
        'ghost' => 'border border-rally-border bg-rally-surface text-rally-charcoal hover:bg-rally-subtle',
        'dark' => 'border border-white/18 bg-rally-ink-deep/80 text-rally-on-dark hover:bg-rally-ink-deep',
        default => 'bg-rally-accent text-white hover:bg-rally-accent-hover',
    };
    $chipStyles = match ($variant) {
        'primary' => 'bg-white/16 text-white',
        'secondary', 'dark' => 'bg-white/14 text-rally-accent-light',
        'outline' => 'bg-rally-accent/12 text-rally-accent',
        'danger' => 'bg-slot-danger-fg/12 text-slot-danger-fg group-hover:bg-white/20 group-hover:text-white',
        default => 'bg-white/16 text-white',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "{$base} {$styles}"]) }}>
        <span class="inline-flex items-center gap-2">{{ $slot }}</span>
        @if ($arrow)
            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-transform duration-300 ease-[var(--ease-onda)] group-hover:translate-x-0.5 {{ $chipStyles }}" aria-hidden="true">
                <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                </svg>
            </span>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "{$base} {$styles}"]) }}>
        <span class="inline-flex items-center gap-2">{{ $slot }}</span>
        @if ($arrow)
            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md transition-transform duration-300 ease-[var(--ease-onda)] group-hover:translate-x-0.5 {{ $chipStyles }}" aria-hidden="true">
                <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                </svg>
            </span>
        @endif
    </button>
@endif
