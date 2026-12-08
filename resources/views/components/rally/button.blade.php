@props([
    'variant' => 'primary', // primary | secondary | outline | danger | ghost | dark | light
    'href' => null,
    'type' => 'button',
    'arrow' => false,
])

@php
    $base = 'group inline-flex min-h-12 items-center justify-center gap-3 rounded-[12px] px-5 py-2.5 text-sm font-bold tracking-[-0.01em] transition duration-300 ease-[var(--ease-onda-snap)] active:scale-[0.98] cursor-pointer disabled:cursor-not-allowed disabled:opacity-50';
    $styles = match ($variant) {
        'primary' => 'bg-rally-accent text-white hover:bg-rally-accent-hover shadow-xs',
        'secondary' => 'bg-rally-ink text-rally-on-dark hover:bg-[#253549] dark:border dark:border-white/14 dark:hover:bg-[#253549]',
        'outline' => 'border border-rally-ink/25 bg-rally-surface text-rally-ink hover:border-rally-accent hover:bg-rally-accent-soft hover:text-rally-accent dark:border-white/18 dark:text-rally-on-dark',
        'danger' => 'border border-slot-danger-fg/30 bg-slot-danger-bg text-slot-danger-fg hover:bg-slot-danger-fg hover:text-white',
        'ghost' => 'border border-rally-border bg-rally-surface text-rally-charcoal hover:border-rally-ink/30 hover:bg-rally-subtle',
        'dark' => 'border border-white/18 bg-white/8 text-rally-on-dark backdrop-blur-xs hover:border-white/30 hover:bg-white/14',
        'light' => 'bg-[#F3F5F8] text-[#1C2838] hover:bg-[#E8ECF2] shadow-xs',
        default => 'bg-rally-accent text-white hover:bg-rally-accent-hover',
    };
    $chipStyles = match ($variant) {
        'primary' => 'bg-white/90 text-[#1C2838] shadow-xs',
        'secondary', 'dark' => 'bg-white/90 text-[#1C2838] shadow-xs',
        'light' => 'bg-[#1C2838] text-white',
        'outline' => 'bg-rally-ink text-white group-hover:bg-rally-accent dark:bg-rally-accent',
        'danger' => 'bg-slot-danger-fg/12 text-slot-danger-fg group-hover:bg-white/20 group-hover:text-white',
        'ghost' => 'bg-rally-subtle text-rally-ink group-hover:bg-rally-ink group-hover:text-white',
        default => 'bg-white/90 text-[#1C2838]',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "{$base} {$styles}"]) }}>
        <span class="inline-flex items-center gap-2">{{ $slot }}</span>
        @if ($arrow)
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[7px] transition-transform duration-300 ease-[var(--ease-onda-snap)] group-hover:translate-x-0.5 {{ $chipStyles }}" aria-hidden="true">
                <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                </svg>
            </span>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "{$base} {$styles}"]) }}>
        <span class="inline-flex items-center gap-2">{{ $slot }}</span>
        @if ($arrow)
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[7px] transition-transform duration-300 ease-[var(--ease-onda-snap)] group-hover:translate-x-0.5 {{ $chipStyles }}" aria-hidden="true">
                <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                </svg>
            </span>
        @endif
    </button>
@endif
