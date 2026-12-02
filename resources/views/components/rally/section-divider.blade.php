@props([
    'theme' => 'light', // light | dark
])

<div {{ $attributes->merge(['class' => 'rally-divider '.($theme === 'dark' ? 'rally-divider-dark' : '')]) }} aria-hidden="true"></div>
