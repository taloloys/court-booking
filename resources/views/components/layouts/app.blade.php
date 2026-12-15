@props([
    'title' => 'myreservation.space — Book Courts, Rooms, Cafes & Spaces',
    'darkCanvas' => false,
    'themePreset' => null,
])

@php
    $isHome = request()->routeIs('businesses.index');
    $isShowroomRoute = request()->routeIs('showroom.index');
    $isBookingPassRoute = request()->routeIs('bookings.pass');
    $bookSlotHref = $isHome ? '#book-a-slot' : route('businesses.index').'#book-a-slot';
    $bookingPassHref = $isHome ? '#booking-pass' : route('businesses.index').'#booking-pass';
    $showroomHref = route('showroom.index');
    $forOwnersHref = $isHome ? '#for-business-owners' : route('businesses.index').'#for-business-owners';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <x-rally.favicon-links />
    <x-rally.theme-boot :businessPreset="$themePreset" />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col {{ $darkCanvas ? 'bg-rally-ink-deep text-rally-on-dark' : 'bg-rally-canvas text-rally-charcoal' }}">
    @if ($isHome)
        {{-- Compact Editorial Top Announcement Strip (Pure Factual Product Truth) --}}
        <div class="no-print overflow-hidden border-b border-white/10 bg-rally-ink-deep text-white">
            <div class="onda-ticker-track items-center gap-8 py-1.5 text-[10px] font-semibold tracking-[0.06em] uppercase">
                @for ($i = 0; $i < 4; $i++)
                    <div class="flex shrink-0 items-center gap-3.5 px-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rally-accent-light/16 px-2 py-0.5 font-mono text-[9px] font-bold tracking-wider text-rally-accent-light ring-1 ring-rally-accent-light/35">
                            <span class="h-1.5 w-1.5 rounded-full bg-rally-signal" aria-hidden="true"></span>
                            LIVE
                        </span>
                        <span class="text-white/90">ALL-IN-ONE RESERVATION TRACKING</span>
                        <span class="text-white/30" aria-hidden="true">·</span>
                        <span class="text-white/80">CLINICS · SALONS · STUDIOS · ROOMS · CAFES · EVENTS · COURTS</span>
                        <span class="text-white/30" aria-hidden="true">·</span>
                        <span class="text-rally-accent-light">FLAT ₱700/MONTH</span>
                        <span class="text-white/30" aria-hidden="true">·</span>
                        <span class="text-white/90">0% COMMISSION</span>
                        <span class="text-white/30" aria-hidden="true">·</span>
                        <span class="text-white/85">30-DAY FREE TRIAL</span>
                    </div>
                @endfor
            </div>
        </div>
    @endif

    {{-- Slim Editorial Top Navigation --}}
    <header class="rally-public-header sticky top-0 z-40 border-b border-white/10 bg-rally-ink-deep/95 text-rally-on-dark backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-3 py-2 sm:gap-3 sm:px-6 lg:px-8">
            <a href="{{ route('businesses.index') }}" class="min-w-0 max-w-full rounded-lg focus-visible:outline-rally-accent-light">
                <x-rally.brand-logo theme="dark" :compact="true" class="max-w-full" />
            </a>

            <nav
                data-nav-track
                class="rally-nav-pill-track hidden items-center gap-0.5 rounded-full border border-white/12 bg-white/[0.04] p-[3px] md:flex"
                aria-label="Main navigation"
            >
                <span data-nav-indicator class="rally-nav-indicator" aria-hidden="true"></span>

                <a
                    href="{{ $bookSlotHref }}"
                    data-nav-section="book-a-slot"
                    data-nav-active="{{ request()->routeIs('businesses.*') ? 'true' : 'false' }}"
                    class="relative z-10 inline-flex h-8 items-center rounded-full px-3.5 text-xs font-semibold transition-colors duration-200 {{ request()->routeIs('businesses.*') ? 'text-white font-bold' : 'text-rally-on-dark-muted hover:text-white' }}"
                >
                    Book a Slot
                </a>
                <a
                    href="{{ $bookingPassHref }}"
                    data-nav-section="booking-pass"
                    data-nav-active="{{ $isBookingPassRoute ? 'true' : 'false' }}"
                    class="relative z-10 inline-flex h-8 items-center rounded-full px-3.5 text-xs font-semibold transition-colors duration-200 {{ $isBookingPassRoute ? 'text-white font-bold' : 'text-rally-on-dark-muted hover:text-white' }}"
                >
                    My Booking Pass
                </a>
                <a
                    href="{{ $showroomHref }}"
                    data-nav-section="showroom"
                    data-nav-active="{{ $isShowroomRoute ? 'true' : 'false' }}"
                    class="relative z-10 inline-flex h-8 items-center rounded-full px-3.5 text-xs font-semibold transition-colors duration-200 {{ $isShowroomRoute ? 'text-white font-bold' : 'text-rally-on-dark-muted hover:text-white' }}"
                >
                    Showroom
                </a>
                <a
                    href="{{ $forOwnersHref }}"
                    data-nav-section="for-business-owners"
                    data-nav-active="false"
                    class="relative z-10 inline-flex h-8 items-center rounded-full px-3.5 text-xs font-semibold transition-colors duration-200 text-rally-on-dark-muted hover:text-white"
                >
                    For Business Owners
                </a>
            </nav>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                @if (request()->routeIs('owner.billing-locked'))
                    <livewire:shared.notification-bell tone="dark" :compact="true" />
                @endif
                <x-rally.theme-toggle tone="dark" :compact="true" />
                <a
                    href="{{ $forOwnersHref }}"
                    class="hidden h-9 items-center rounded-[10px] border border-white/20 bg-white/8 px-3.5 text-xs font-semibold text-white backdrop-blur-xs transition duration-200 ease-[var(--ease-onda-snap)] hover:border-rally-accent-light/50 hover:bg-white/14 lg:inline-flex"
                >
                    List Your Business
                </a>
                <a
                    href="{{ route('login') }}"
                    class="group hidden h-9 items-center gap-2 rounded-[10px] bg-rally-accent pl-3.5 pr-1.5 text-xs font-bold text-white shadow-[var(--shadow-rally-accent)] transition duration-200 ease-[var(--ease-onda-snap)] hover:bg-rally-accent-hover active:scale-[0.98] sm:inline-flex"
                >
                    <span>Sign In</span>
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-[6px] bg-white text-rally-ink-deep transition-transform duration-200 ease-[var(--ease-onda-snap)] group-hover:translate-x-0.5" aria-hidden="true">
                        <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                        </svg>
                    </span>
                </a>
                <button
                    type="button"
                    data-mobile-nav-toggle
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] border border-white/18 bg-white/6 text-white transition duration-200 hover:bg-white/14 md:hidden cursor-pointer"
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
        class="rally-overlay fixed inset-0 z-50 hidden flex-col justify-between overflow-y-auto bg-rally-ink-deep/98 px-5 py-5 text-white backdrop-blur-md sm:px-6 sm:py-6 md:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Mobile navigation drawer"
        aria-hidden="true"
    >
        <div class="rally-overlay-panel flex min-h-full flex-col justify-between gap-6">
            <div>
                <div class="flex items-center justify-between gap-3 border-b border-white/12 pb-4">
                    <a href="{{ route('businesses.index') }}" class="min-w-0 rounded-lg">
                        <x-rally.brand-logo theme="dark" :compact="true" />
                    </a>
                    <button
                        type="button"
                        data-mobile-nav-close
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[12px] border border-white/18 bg-white/8 text-white transition hover:bg-white/14 cursor-pointer"
                        aria-label="Close navigation menu"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M5 5l10 10M15 5L5 15"/>
                        </svg>
                    </button>
                </div>

                <nav class="mt-4 divide-y divide-white/12 sm:mt-6" aria-label="Mobile navigation">
                    <a
                        href="{{ $bookSlotHref }}"
                        data-mobile-nav-link
                        data-mobile-nav-section="book-a-slot"
                        class="font-display flex min-h-14 items-center justify-between text-xl font-bold tracking-tight transition-colors duration-200 sm:min-h-16 sm:text-2xl {{ request()->routeIs('businesses.*') ? 'text-rally-accent-light' : 'text-white' }}"
                    >
                        <span>Book a Slot</span>
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    <a
                        href="{{ $bookingPassHref }}"
                        data-mobile-nav-link
                        data-mobile-nav-section="booking-pass"
                        class="font-display flex min-h-14 items-center justify-between text-xl font-bold tracking-tight transition-colors duration-200 sm:min-h-16 sm:text-2xl {{ $isBookingPassRoute ? 'text-rally-accent-light' : 'text-white' }}"
                    >
                        <span>My Booking Pass</span>
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    <a
                        href="{{ $showroomHref }}"
                        data-mobile-nav-link
                        class="font-display flex min-h-14 items-center justify-between text-xl font-bold tracking-tight transition-colors duration-200 sm:min-h-16 sm:text-2xl {{ $isShowroomRoute ? 'text-rally-accent-light' : 'text-white' }}"
                    >
                        <span>Showroom</span>
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    <a
                        href="{{ $forOwnersHref }}"
                        data-mobile-nav-link
                        data-mobile-nav-section="for-business-owners"
                        class="font-display flex min-h-14 items-center justify-between text-xl font-bold tracking-tight transition-colors duration-200 text-white sm:min-h-16 sm:text-2xl"
                    >
                        <span>For Business Owners</span>
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                    <a
                        href="{{ route('login') }}"
                        data-mobile-nav-link
                        class="font-display flex min-h-14 items-center justify-between text-xl font-bold tracking-tight text-rally-on-dark-muted transition-colors duration-200 hover:text-white sm:min-h-16 sm:text-2xl"
                    >
                        <span>Owner / Admin Portal</span>
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                    </a>
                </nav>
            </div>

            <div class="flex shrink-0 flex-col gap-3 border-t border-white/12 pt-4 pb-[env(safe-area-inset-bottom)]">
                <x-rally.button :href="$bookSlotHref" variant="primary" :arrow="true" data-mobile-nav-link class="w-full justify-between">
                    Find an Available Slot
                </x-rally.button>
                <p class="text-center text-xs text-rally-on-dark-muted">
                    Clinics · Salons · Studios · Rooms · Events · Courts · <span class="font-mono">Asia/Manila</span>
                </p>
            </div>
        </div>
    </div>

    <x-rally.toast />

    <main class="rally-page-enter flex-1">
        {{ $slot }}
    </main>

    {{-- Editorial Footer --}}
    <footer class="mt-auto border-t border-white/10 bg-rally-ink-deep text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 pb-8 md:grid-cols-12">
                <div class="md:col-span-5">
                    <x-rally.brand-logo theme="dark" />
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-rally-on-dark-muted">
                        Live multi-industry reservations, waitlists, Open Play queues, and direct-to-owner QR booking passes.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-6 text-xs md:col-span-7 sm:grid-cols-3">
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-[0.12em] text-rally-on-dark-muted uppercase">Customers</div>
                        <ul class="mt-3 space-y-2.5 text-sm text-white/85">
                            <li><a href="{{ $bookSlotHref }}" class="hover:text-rally-accent-light transition-colors duration-200">Book a Slot</a></li>
                            <li><a href="{{ route('businesses.index') }}#partner-businesses" class="hover:text-rally-accent-light transition-colors duration-200">Partner Venues</a></li>
                            <li><a href="{{ $bookingPassHref }}" class="hover:text-rally-accent-light transition-colors duration-200">Find My Booking Pass</a></li>
                        </ul>
                    </div>
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-[0.12em] text-rally-on-dark-muted uppercase">Business Owners</div>
                        <ul class="mt-3 space-y-2.5 text-sm text-white/85">
                            <li><a href="{{ $forOwnersHref }}" class="hover:text-rally-accent-light transition-colors duration-200">₱700/mo Plan &amp; Calculator</a></li>
                            <li><a href="{{ route('login') }}" class="hover:text-rally-accent-light transition-colors duration-200">Owner / Staff Sign In</a></li>
                        </ul>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <div class="font-mono text-[11px] font-bold tracking-[0.12em] text-rally-on-dark-muted uppercase">Platform</div>
                        <ul class="mt-3 space-y-2.5 text-sm text-rally-on-dark-muted">
                            <li class="font-mono text-xs text-white/85">Asia/Manila (GMT+8)</li>
                            <li>0% Booking Commission</li>
                            <li class="font-mono text-xs text-rally-accent-light">Direct GCash · Maya · GoTyme · MariBank · Bank</li>
                        </ul>
                    </div>
                </div>
            </div>

            <x-rally.section-divider theme="dark" />

            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 text-xs text-rally-on-dark-muted">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="font-mono font-bold text-white/90">MYRESERVATION.SPACE</span>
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
                <a href="#" class="group inline-flex min-h-11 items-center gap-2 rounded-full border border-white/14 bg-white/[0.04] px-3.5 font-mono text-[11px] font-bold tracking-wider text-white/90 transition duration-200 hover:border-rally-accent-light/50 hover:text-rally-accent-light">
                    <span>BACK TO TOP</span>
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-white/10 transition-transform duration-200 group-hover:-translate-y-0.5" aria-hidden="true">↑</span>
                </a>
            </div>
        </div>
    </footer>
</body>
</html>
