@props([
    'theme' => 'light', // light | dark
])

<div {{ $attributes->merge(['class' => 'myres-divider '.($theme === 'dark' ? 'myres-divider-dark' : '')]) }} aria-hidden="true"></div>
