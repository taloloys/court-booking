@props([
    'title' => 'RALLY — Pickleball Court Booking',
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
<body class="min-h-screen flex flex-col {{ $darkCanvas ? 'bg-rally-forest-deep text-rally-on-dark' : 'bg-rally-ivory text-rally-charcoal' }}">
    {{-- Onda-Inspired Deep Forest Top Bar --}}
    <header class="sticky top-0 z-40 border-b border-white/10 bg-rally-forest/95 text-rally-on-dark backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('venues.index') }}" class="rounded-lg focus-visible:outline-rally-lime">
                <x-rally.brand-logo theme="dark" />
            </a>

            <nav class="hidden items-center gap-1 rounded-full border border-white/12 bg-rally-forest-deep/65 p-1 md:flex" aria-label="Main navigation">
                <a
                    href="{{ route('venues.index') }}"
                    class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition duration-200 {{ request()->routeIs('venues.*') ? 'bg-rally-lime text-rally-forest font-bold' : 'text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                >
                    Book a Court
                </a>
                <a
                    href="{{ route('open-play.show', ['session' => 'friday-night-pickleball']) }}"
                    class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition duration-200 {{ request()->routeIs('open-play.*') ? 'bg-rally-lime text-rally-forest font-bold' : 'text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                >
                    Open Play
                </a>
                <a
                    href="{{ route('bookings.pass', ['code' => 'CP-20261129-X8F2']) }}"
                    class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold transition duration-200 {{ request()->routeIs('bookings.*') ? 'bg-rally-lime text-rally-forest font-bold' : 'text-rally-on-dark-muted hover:text-rally-on-dark' }}"
                >
                    My Booking Pass
                </a>
            </nav>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('login') }}"
                    class="hidden min-h-11 items-center gap-2 rounded-xl border border-white/18 bg-rally-forest-deep/70 px-4 text-xs font-bold text-rally-on-dark transition duration-300 ease-[var(--ease-onda)] hover:bg-rally-forest-deep sm:inline-flex"
                >
                    <span>Staff Portal</span>
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-white/12 text-rally-lime" aria-hidden="true">
                        <svg class="h-3 w-3" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                        </svg>
                    </span>
                </a>
                <button
                    type="button"
                    data-mobile-nav-toggle
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-white/18 bg-rally-forest-deep/65 text-rally-on-dark transition hover:bg-white/12 md:hidden cursor-pointer"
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

    {{-- Onda-Inspired Full-Viewport Editorial Mobile Overlay Drawer --}}
    <div
        id="public-mobile-nav"
        class="fixed inset-0 z-50 hidden flex-col justify-between bg-rally-forest-deep px-6 py-6 text-rally-on-dark md:hidden"
        aria-hidden="true"
    >
        <div>
            <div class="flex items-center justify-between border-b border-white/12 pb-4">
                <a href="{{ route('venues.index') }}" class="rounded-lg">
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
                <a href="{{ route('venues.index') }}" class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight {{ request()->routeIs('venues.*') ? 'text-rally-lime' : 'text-rally-on-dark' }}">
                    <span>BOOK A COURT</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
                <a href="{{ route('open-play.show', ['session' => 'friday-night-pickleball']) }}" class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight {{ request()->routeIs('open-play.*') ? 'text-rally-lime' : 'text-rally-on-dark' }}">
                    <span>OPEN PLAY QUEUE</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
                <a href="{{ route('bookings.pass', ['code' => 'CP-20261129-X8F2']) }}" class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight {{ request()->routeIs('bookings.*') ? 'text-rally-lime' : 'text-rally-on-dark' }}">
                    <span>MY BOOKING PASS</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
                <a href="{{ route('login') }}" class="flex min-h-16 items-center justify-between text-xl font-bold tracking-tight text-rally-on-dark-muted">
                    <span>COURT OWNER / ADMIN</span>
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>
                </a>
            </nav>
        </div>

        <div class="space-y-3 border-t border-white/12 pt-5">
            <x-rally.button :href="route('venues.index')" variant="primary" :arrow="true" class="w-full justify-between">
                Find an Available Court
            </x-rally.button>
            <p class="text-center font-mono text-[11px] text-rally-on-dark-muted">
                Zero payment checkout · Instant QR pass · Asia/Manila
            </p>
        </div>
    </div>

    <x-rally.toast />

    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Onda-Inspired Editorial Deep Forest Footer --}}
    <footer class="mt-auto overflow-hidden border-t border-white/10 bg-rally-forest-deep text-rally-on-dark">
        <div class="mx-auto max-w-7xl px-4 pt-10 pb-6 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 pb-8 md:grid-cols-12">
                <div class="md:col-span-5">
                    <x-rally.brand-logo theme="dark" />
                    <p class="mt-3 max-w-sm text-xs leading-relaxed text-rally-on-dark-muted">
                        Multi-venue Pickleball court reservations, fair per-slot waitlists, and community Open Play paddle queues — instant confirmation with zero payment checkout.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-6 text-xs md:col-span-7 sm:grid-cols-3">
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-widest text-rally-on-dark-muted uppercase">Players</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark/90">
                            <li><a href="{{ route('venues.index') }}" class="hover:text-rally-lime transition">Partner Venues</a></li>
                            <li><a href="{{ route('open-play.show', ['session' => 'friday-night-pickleball']) }}" class="hover:text-rally-lime transition">Open Play Board</a></li>
                            <li><a href="{{ route('bookings.pass', ['code' => 'CP-20261129-X8F2']) }}" class="hover:text-rally-lime transition">Sample QR Pass</a></li>
                        </ul>
                    </div>
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-widest text-rally-on-dark-muted uppercase">Operations</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark/90">
                            <li><a href="{{ route('login') }}" class="hover:text-rally-lime transition">Staff Sign In</a></li>
                            <li><a href="{{ route('owner.agenda') }}" class="hover:text-rally-lime transition">Owner Companion</a></li>
                            <li><a href="{{ route('admin.dashboard') }}" class="hover:text-rally-lime transition">Super Admin</a></li>
                        </ul>
                    </div>
                    <div>
                        <div class="font-mono text-[11px] font-bold tracking-widest text-rally-on-dark-muted uppercase">Platform</div>
                        <ul class="mt-3 space-y-2.5 text-rally-on-dark-muted">
                            <li class="font-mono">Asia/Manila (GMT+8)</li>
                            <li>Instant Confirmation</li>
                            <li>Fair Queue Promotion</li>
                        </ul>
                    </div>
                </div>
            </div>

            <x-rally.section-divider theme="dark" />

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 text-[11px] font-mono text-rally-on-dark-muted">
                <span>RALLY · PICKLEBALL COURTPASS</span>
                <a href="#" class="inline-flex items-center gap-1 hover:text-rally-lime transition">
                    <span>BACK TO TOP</span>
                    <span aria-hidden="true">↑</span>
                </a>
            </div>
        </div>

        {{-- Subtle Tonal Edge-to-Edge Wordmark Floor --}}
        <div class="pointer-events-none select-none overflow-hidden px-4 leading-none" aria-hidden="true">
            <div class="mx-auto max-w-7xl translate-y-3 text-center text-[clamp(3.5rem,13vw,9.5rem)] font-bold tracking-[0.18em] text-white/[0.04]">
                RALLY
            </div>
        </div>
    </footer>
</body>
</html>
