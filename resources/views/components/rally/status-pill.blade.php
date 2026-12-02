@props([
    'variant' => 'confirmed', // confirmed | waitlisted | checked_in | walk_in | cancelled | lime | tournament
])

@php
    $classes = match ($variant) {
        'confirmed' => 'bg-slot-available-bg text-rally-court',
        'waitlisted' => 'bg-slot-waitlist-bg text-slot-waitlist-fg',
        'checked_in' => 'bg-slot-checked-bg text-slot-checked-fg',
        'walk_in' => 'bg-slot-blocked-bg text-slot-blocked-fg',
        'cancelled' => 'bg-slot-danger-bg text-slot-danger-fg',
        'lime', 'tournament' => 'bg-rally-lime text-rally-forest',
        default => 'bg-rally-subtle text-rally-charcoal ring-1 ring-rally-border',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {$classes}"]) }}>
    {{ $slot }}
</span>
