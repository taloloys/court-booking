@props([
    'title' => 'RALLY — Smart Multi-Industry Booking & Queues',
    'darkCanvas' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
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

            <nav class="hidden items-center gap-1 rounded-full border border-white/12 bg-rally-ink-deep/70 p-1 md:flex" aria-label="Main navigation">
                <a
                    href="{{ route('businesses.index') }}"
                    class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition duration-200 {{ request()->routeIs('businesses.*') ? 'bg-rally-accent text-white font-bold' : 'text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                >
                    Browse Businesses
                </a>
                <a
                    href="{{ route('businesses.index') }}#for-business-owners"
                    class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold text-rally-on-dark-muted transition duration-200 hover:text-rally-on-dark"
                >
                    For Business Owners
                </a>
                <a
                    href="{{ route('bookings.lookup') }}"
                    class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition duration-200 {{ request()->routeIs('bookings.*') ? 'bg-rally-accent text-white font-bold' : 'text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                >
                    My Booking Pass
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('login') }}"
                    class="hidden min-h-11 items-center gap-2 rounded-xl border border-white/18 bg-rally-ink-deep/75 px-4 text-xs font-bold text-rally-on-dark transition duration-300 ease-[var(--ease-onda)] hover:bg-rally-ink-deep sm:inline-flex"
                >
                    <span>Owner / Admin</span>
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-white/12 text-rally-accent-light" aria-hidden="true">
                        <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                        </svg>
                    </span>
                </a>
                <button
                    type="button"
                    data-mobile-nav-toggle
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-white/18 bg-rally-ink-deep/70 text-rally-on-dark transition hover:bg-white/12 md:hidden cursor-pointer"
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
        class="fixed inset-0 z-50 hidden flex-col justify-between bg-rally-ink-deep px-6 py-6 text-rally-on-dark md:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Mobile navigation drawer"
        aria-hidden="true"
    >
        <div>
            <div class="flex items-center justify-between border-b border-white/12 pb-4">
                <a href="{{ route('businesses.index') }}" class="rounded-lg">
                    <x-rally.brand-logo theme="dark" />
                </a>
                <button
                    type="button"
                    data-mobile-nav-close
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-white/18 bg-white/6 text-rally-on-dark cursor-pointer"
                    aria-label="Close navigation menu"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M5 5l10 10M15 5L5 15"/>
                    </svg>
                </button>
            </div>

            <nav class="mt-6 divide-y divide-white/12" aria-label="Mobile navigation">
                <a href="{{ route('businesses.index') }}" data-mobile-nav-link class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight {{ request()->routeIs('businesses.*') ? 'text-rally-accent-light' : 'text-rally-on-dark' }}">
                    <span>BROWSE BUSINESSES</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
                <a href="{{ route('businesses.index') }}#for-business-owners" data-mobile-nav-link class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight text-rally-on-dark">
                    <span>FOR BUSINESS OWNERS</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
                <a href="{{ route('bookings.lookup') }}" data-mobile-nav-link class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight {{ request()->routeIs('bookings.*') ? 'text-rally-accent-light' : 'text-rally-on-dark' }}">
                    <span>MY BOOKING PASS</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
                <a href="{{ route('login') }}" data-mobile-nav-link class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight text-rally-on-dark-muted">
                    <span>OWNER / ADMIN PORTAL</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
            </nav>
        </div>

        <div class="space-y-3 border-t border-white/12 pt-5">
            <x-rally.button :href="route('businesses.index')" variant="primary" :arrow="true" class="w-full justify-between">
                Find an Available Slot
            </x-rally.button>
            <p class="text-center font-mono text-[11px] text-rally-on-dark-muted">
                Courts · Salons · Clinics · Studios · Direct QR · Asia/Manila
            </p>
        </div>
    </div>

    <x-rally.toast />

    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Midnight Slate Editorial Footer --}}
    <footer class="mt-auto overflow-hidden border-t border-white/10 bg-rally-ink-deep text-rally-on-dark">
        <div class="mx-auto max-w-7xl px-4 pt-10 pb-6 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 pb-8 md:grid-cols-12">
                <div class="md:col-span-5">
                    <x-rally.brand-logo theme="dark" />
                    <p class="mt-3 max-w-sm text-xs leading-relaxed text-rally-on-dark-muted">
                        Multi-industry slot reservations, fair waitlists, and direct-to-owner GCash/Maya verification — built for courts, salons, clinics, studios, and local spaces.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-6 text-xs md:col-span-7 sm:grid-cols-3">
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-widest text-rally-on-dark-muted uppercase">Customers</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark/90">
                            <li><a href="{{ route('businesses.index') }}" class="hover:text-rally-accent-light transition">Browse Businesses</a></li>
                            <li><a href="{{ route('sessions.show', ['session' => 'friday-night-pickleball']) }}" class="hover:text-rally-accent-light transition">Group Sessions</a></li>
                            <li><a href="{{ route('bookings.lookup') }}" class="hover:text-rally-accent-light transition">Find My Booking Pass</a></li>
                        </ul>
                    </div>
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-widest text-rally-on-dark-muted uppercase">For Owners</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark/90">
                            <li><a href="{{ route('businesses.index') }}#for-business-owners" class="hover:text-rally-accent-light transition">₱700/mo SaaS Plan</a></li>
                            <li><a href="{{ route('login') }}" class="hover:text-rally-accent-light transition">Staff Sign In</a></li>
                            <li><a href="{{ route('owner.agenda') }}" class="hover:text-rally-accent-light transition">Owner Companion</a></li>
                        </ul>
                    </div>
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-widest text-rally-on-dark-muted uppercase">Platform</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark-muted">
                            <li class="font-mono">Asia/Manila (GMT+8)</li>
                            <li>0% Booking Commission</li>
                            <li>Atomic Slot Locking</li>
                        </ul>
                    </div>
                </div>
            </div>

            <x-rally.section-divider theme="dark" />

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-[11px] font-mono text-rally-on-dark-muted">
                <span>RALLY · MULTI-INDUSTRY BOOKING SAAS</span>
                <a href="#" class="inline-flex items-center gap-1 hover:text-rally-accent-light transition">
                    <span>BACK TO TOP</span>
                    <span aria-hidden="true">↑</span>
                </a>
            </div>
        </div>

        <div class="pointer-events-none select-none overflow-hidden px-4 leading-none" aria-hidden="true">
            <div class="mx-auto max-w-7xl translate-y-3 text-center text-[clamp(3.5rem,13vw,9.5rem)] font-bold tracking-[0.18em] text-white/[0.04]">
                RALLY
            </div>
        </div>
    </footer>
</body>
</html>
