@props([
    'variant' => 'confirmed', // confirmed | waitlisted | pending_verification | checked_in | walk_in | cancelled | expired | suspended | accent | lime | trial | tournament
])

@php
    $classes = match ($variant) {
        'confirmed', 'active' => 'bg-slot-available-bg text-slot-available-fg',
        'waitlisted', 'pending_verification', 'past_due' => 'bg-slot-waitlist-bg text-slot-waitlist-fg',
        'checked_in' => 'bg-slot-checked-bg text-slot-checked-fg',
        'checked_out' => 'bg-rally-subtle text-rally-ink ring-1 ring-rally-border',
        'walk_in' => 'bg-slot-blocked-bg text-slot-blocked-fg',
        'cancelled', 'no_show', 'expired', 'suspended' => 'bg-slot-danger-bg text-slot-danger-fg',
        'accent', 'lime', 'trial', 'tournament' => 'bg-rally-accent text-white',
        default => 'bg-rally-subtle text-rally-charcoal ring-1 ring-rally-border',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {$classes}"]) }}>
    {{ $slot }}
</span>
