@props([
    'variant' => 'hero', // hero | card | dark
])

@php
    $stroke = $variant === 'card' ? 'rgba(23, 63, 50, 0.08)' : 'rgba(200, 241, 105, 0.14)';
    $secondaryStroke = $variant === 'card' ? 'rgba(36, 118, 78, 0.06)' : 'rgba(244, 241, 231, 0.08)';
@endphp

<svg
    {{ $attributes->merge(['class' => 'pointer-events-none select-none']) }}
    viewBox="0 0 960 360"
    fill="none"
    preserveAspectRatio="xMidYMid slice"
    aria-hidden="true"
>
    {{-- Perspective pickleball court blueprint geometry --}}
    <path d="M120 340L260 40H700L840 340H120Z" stroke="{{ $stroke }}" stroke-width="1.5"/>
    <path d="M214 140H746" stroke="{{ $stroke }}" stroke-width="1.5" stroke-dasharray="6 6"/>
    <path d="M180 212H780" stroke="{{ $secondaryStroke }}" stroke-width="1.25"/>
    <path d="M480 40V340" stroke="{{ $secondaryStroke }}" stroke-width="1.25"/>
    <path d="M148 280H812" stroke="{{ $secondaryStroke }}" stroke-width="1"/>
    <circle cx="760" cy="96" r="54" stroke="{{ $stroke }}" stroke-width="1.25"/>
    <circle cx="760" cy="96" r="24" stroke="{{ $secondaryStroke }}" stroke-width="1"/>
</svg>
