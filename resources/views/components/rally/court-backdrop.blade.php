@props([
    'variant' => 'hero', // hero | card | dark
])

@php
    $stroke = $variant === 'card' ? 'var(--rally-grid-stroke-card, rgba(18, 32, 59, 0.06))' : 'var(--rally-grid-stroke, rgba(108, 229, 213, 0.16))';
    $secondaryStroke = $variant === 'card' ? 'var(--rally-grid-secondary-card, rgba(29, 111, 226, 0.07))' : 'var(--rally-grid-secondary, rgba(99, 165, 250, 0.13))';
    $slotFill = $variant === 'card' ? 'var(--rally-grid-slot-card, rgba(29, 111, 226, 0.04))' : 'var(--rally-grid-slot, rgba(43, 132, 240, 0.11))';
    $highlightFill = $variant === 'card' ? 'var(--rally-grid-highlight-card, rgba(18, 32, 59, 0.04))' : 'var(--rally-grid-highlight, rgba(108, 229, 213, 0.09))';
@endphp

<svg
    {{ $attributes->merge(['class' => 'pointer-events-none select-none']) }}
    viewBox="0 0 960 360"
    fill="none"
    preserveAspectRatio="xMidYMid slice"
    aria-hidden="true"
>
    {{-- Universal Multi-Industry Architectural Schedule & Time-Slot Grid --}}
    <path d="M0 72H960M0 144H960M0 216H960M0 288H960" stroke="{{ $secondaryStroke }}" stroke-width="1"/>
    <path d="M160 0V360M320 0V360M480 0V360M640 0V360M800 0V360" stroke="{{ $secondaryStroke }}" stroke-width="1" stroke-dasharray="4 6"/>

    {{-- Subtle Breathing Booked / Active Reservation Blocks on the Schedule Grid --}}
    <rect x="646" y="78" width="148" height="60" rx="10" fill="{{ $slotFill }}" stroke="{{ $stroke }}" stroke-width="1.2" class="{{ $variant !== 'card' ? 'slot-grid-pulse-1' : '' }}"/>
    <rect x="486" y="150" width="148" height="60" rx="10" fill="{{ $highlightFill }}" stroke="{{ $stroke }}" stroke-width="1.2" class="{{ $variant !== 'card' ? 'slot-grid-pulse-2' : '' }}"/>
    <rect x="806" y="150" width="136" height="60" rx="10" fill="{{ $slotFill }}" stroke="{{ $secondaryStroke }}" stroke-width="1" class="{{ $variant !== 'card' ? 'slot-grid-pulse-3' : '' }}"/>
    <rect x="646" y="222" width="148" height="60" rx="10" fill="{{ $slotFill }}" stroke="{{ $secondaryStroke }}" stroke-width="1"/>

    {{-- Crisp Grid Intersection Crosshairs --}}
    <path d="M475 72H485M480 67V77M635 144H645M640 139V149M795 216H805M800 211V221" stroke="{{ $stroke }}" stroke-width="1.25" stroke-linecap="round"/>
</svg>
