@props([
    'title' => 'myreservation.store — Book Courts, Rooms, Cafes & Spaces',
    'darkCanvas' => false,
])

@php
    $isHome = request()->routeIs('businesses.index');
    $isBookingPassRoute = request()->routeIs('bookings.pass');
    $bookSlotHref = $isHome ? '#book-a-slot' : route('businesses.index').'#book-a-slot';
    $bookingPassHref = $isHome ? '#booking-pass' : route('businesses.index').'#booking-pass';
    $forOwnersHref = $isHome ? '#for-business-owners' : route('businesses.index').'#for-business-owners';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <x-rally.theme-boot />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col {{ $darkCanvas ? 'bg-rally-ink-deep text-rally-on-dark' : 'bg-rally-canvas text-rally-charcoal' }}">
    {{-- Midnight Slate Top Navigation --}}
    <header class="sticky top-0 z-40 border-b border-white/10 bg-rally-ink/95 text-rally-on-dark backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('businesses.index') }}" class="rounded-lg focus-visible:outline-rally-accent-light">
                <x-rally.brand-logo theme="dark" />
            </a>

            <nav
                data-nav-track
                class="rally-nav-pill-track hidden items-center gap-1 rounded-full border border-white/12 bg-rally-ink-deep/75 p-1 md:flex"
                aria-label="Main navigation"
            >
                <span data-nav-indicator class="rally-nav-indicator" aria-hidden="true"></span>

                <a
                    href="{{ $bookSlotHref }}"
                    data-nav-section="book-a-slot"
                    data-nav-active="{{ request()->routeIs('businesses.*') ? 'true' : 'false' }}"
                    class="relative z-10 inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors duration-200 {{ request()->routeIs('businesses.*') ? 'text-white font-bold' : 'text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                >
                    Book a Slot
                </a>
                <a
                    href="{{ $bookingPassHref }}"
                    data-nav-section="booking-pass"
                    data-nav-active="{{ $isBookingPassRoute ? 'true' : 'false' }}"
                    class="relative z-10 inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors duration-200 {{ $isBookingPassRoute ? 'text-white font-bold' : 'text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                >
                    My Booking Pass
                </a>
                <a
                    href="{{ $forOwnersHref }}"
                    data-nav-section="for-business-owners"
                    data-nav-active="false"
                    class="relative z-10 inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition-colors duration-200 text-rally-on-dark-muted hover:text-rally-on-dark"
                >
                    For Business Owners
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <x-rally.theme-toggle tone="dark" />
                <a
                    href="{{ route('login') }}"
                    class="group hidden min-h-11 items-center gap-2 rounded-xl border border-white/18 bg-rally-ink-deep/75 px-4 text-xs font-bold text-rally-on-dark transition duration-200 ease-[var(--ease-onda)] hover:border-white/30 hover:bg-rally-ink-deep sm:inline-flex"
                >
                    <span>Owner / Admin</span>
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-white/12 text-rally-accent-light transition-transform duration-200 ease-[var(--ease-onda)] group-hover:translate-x-0.5" aria-hidden="true">
                        <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                        </svg>
                    </span>
                </a>
                <button
                    type="button"
                    data-mobile-nav-toggle
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-white/18 bg-rally-ink-deep/70 text-rally-on-dark transition duration-200 hover:bg-white/12 md:hidden cursor-pointer"
                    aria-label="Open navigation menu"
                    aria-expanded="false"
                    aria-controls="public-mobile-nav"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 9h16M4 15h16"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    {{-- Full-Viewport Editorial Mobile Overlay Drawer --}}
    <div
        id="public-mobile-nav"
        class="rally-overlay fixed inset-0 z-50 hidden flex-col justify-between bg-rally-ink-deep/98 px-6 py-6 text-rally-on-dark backdrop-blur-md md:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Mobile navigation drawer"
        aria-hidden="true"
    >
        <div class="rally-overlay-panel flex h-full flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-white/12 pb-4">
                    <a href="{{ route('businesses.index') }}" class="rounded-lg">
                        <x-rally.brand-logo theme="dark" />
                    </a>
                    <button
                        type="button"
                        data-mobile-nav-close
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-white/18 bg-white/6 text-rally-on-dark transition hover:bg-white/12 cursor-pointer"
                        aria-label="Close navigation menu"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M5 5l10 10M15 5L5 15"/>
                        </svg>
                    </button>
                </div>

                <nav class="mt-6 divide-y divide-white/12" aria-label="Mobile navigation">
                    <a
                        href="{{ $bookSlotHref }}"
                        data-mobile-nav-link
                        data-mobile-nav-section="book-a-slot"
                        class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight transition-colors duration-200 {{ request()->routeIs('businesses.*') ? 'text-rally-accent-light' : 'text-rally-on-dark' }}"
                    >
                        <span>Book a Slot</span>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    <a
                        href="{{ $bookingPassHref }}"
                        data-mobile-nav-link
                        data-mobile-nav-section="booking-pass"
                        class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight transition-colors duration-200 {{ $isBookingPassRoute ? 'text-rally-accent-light' : 'text-rally-on-dark' }}"
                    >
                        <span>My Booking Pass</span>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    <a
                        href="{{ $forOwnersHref }}"
                        data-mobile-nav-link
                        data-mobile-nav-section="for-business-owners"
                        class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight transition-colors duration-200 text-rally-on-dark"
                    >
                        <span>For Business Owners</span>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    <a
                        href="{{ route('login') }}"
                        data-mobile-nav-link
                        class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight text-rally-on-dark-muted transition-colors duration-200 hover:text-rally-on-dark"
                    >
                        <span>Owner / Admin Portal</span>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                </nav>
            </div>

            <div class="flex flex-col gap-3 border-t border-white/12 pt-5">
                <x-rally.button :href="$bookSlotHref" variant="primary" :arrow="true" data-mobile-nav-link class="w-full justify-between">
                    Find an Available Slot
                </x-rally.button>
                <p class="text-center text-xs text-rally-on-dark-muted">
                    Courts · Cafes · Study Hubs · Rooms · Salons · <span class="font-mono">Asia/Manila</span>
                </p>
            </div>
        </div>
    </div>

    <x-rally.toast />

    <main class="rally-page-enter flex-1">
        {{ $slot }}
    </main>

    {{-- Midnight Slate Editorial Footer --}}
    <footer class="mt-auto overflow-hidden border-t border-white/10 bg-rally-ink-deep text-rally-on-dark">
        <div class="mx-auto max-w-7xl px-4 pt-10 pb-6 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 pb-8 md:grid-cols-12">
                <div class="md:col-span-5">
                    <x-rally.brand-logo theme="dark" />
                    <p class="mt-3 max-w-sm text-xs leading-relaxed text-rally-on-dark-muted">
                        Simple multi-industry reservations, live waitlists, and direct-to-owner GCash/Maya verification — built for pickleball courts, cafes, study hubs, pension houses, salons, clinics, and local spaces.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-6 text-xs md:col-span-7 sm:grid-cols-3">
                    <div>
                        <div class="text-[11px] font-bold tracking-wider text-rally-on-dark-muted uppercase">For Customers</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark/90">
                            <li><a href="{{ $bookSlotHref }}" class="hover:text-rally-accent-light transition-colors duration-200">Book a Slot</a></li>
                            <li><a href="{{ route('sessions.show', ['session' => 'friday-night-pickleball']) }}" class="hover:text-rally-accent-light transition-colors duration-200">Open Play &amp; Sessions</a></li>
                            <li><a href="{{ $bookingPassHref }}" class="hover:text-rally-accent-light transition-colors duration-200">Find My Booking Pass</a></li>
                        </ul>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold tracking-wider text-rally-on-dark-muted uppercase">For Business Owners</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark/90">
                            <li><a href="{{ $forOwnersHref }}" class="hover:text-rally-accent-light transition-colors duration-200">Why Switch &amp; ₱700/mo Plan</a></li>
                            <li><a href="{{ $forOwnersHref }}" class="hover:text-rally-accent-light transition-colors duration-200">Revenue Calculator</a></li>
                            <li><a href="{{ route('login') }}" class="hover:text-rally-accent-light transition-colors duration-200">Owner / Staff Sign In</a></li>
                        </ul>
                    </div>
                    <div>
                        <div class="text-[11px] font-bold tracking-wider text-rally-on-dark-muted uppercase">Platform</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark-muted">
                            <li class="font-mono">Asia/Manila (GMT+8)</li>
                            <li>No Customer Signup Needed</li>
                            <li>0% Booking Commission</li>
                        </ul>
                    </div>
                </div>
            </div>

            <x-rally.section-divider theme="dark" />

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-[11px] text-rally-on-dark-muted">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="font-mono">MYRESERVATION.STORE</span>
                    <span aria-hidden="true">·</span>
                    <span>
                        Powered by
                        <a
                            href="https://kafeelectronics.store"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-bold text-rally-accent-light underline decoration-rally-accent-light/40 hover:text-white transition-colors duration-200"
                        >
                            KA-FE Electronics Software Systems
                        </a>
                    </span>
                </div>
                <a href="#" class="inline-flex items-center gap-1 font-mono hover:text-rally-accent-light transition-colors duration-200">
                    <span>BACK TO TOP</span>
                    <span aria-hidden="true">↑</span>
                </a>
            </div>
        </div>

        <div class="pointer-events-none select-none overflow-hidden px-4 leading-none" aria-hidden="true">
            <div class="mx-auto max-w-7xl translate-y-3 text-center text-[clamp(1.75rem,7.5vw,5.25rem)] font-bold tracking-[0.14em] text-white/[0.04]">
                MYRESERVATION.STORE
            </div>
        </div>
    </footer>
</body>
</html>
