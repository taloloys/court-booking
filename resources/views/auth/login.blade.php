<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Sign In — myreservation.store</title>
    <x-rally.theme-boot />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-rally-canvas text-rally-charcoal flex flex-col">
    <div class="rally-page-enter flex flex-1 flex-col lg:flex-row">
        {{-- Left Midnight Slate Brand Panel --}}
        <div class="relative flex flex-col justify-between overflow-hidden bg-rally-ink px-6 py-8 text-rally-on-dark lg:w-[46%] lg:px-12 lg:py-12">
            <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-75" />

            <a href="{{ route('businesses.index') }}" class="relative w-fit rounded-lg focus-visible:outline-rally-accent-light">
                <x-rally.brand-logo theme="dark" />
            </a>

            <div class="relative my-10 max-w-md lg:my-0">
                <h1 class="text-3xl font-bold tracking-[-0.03em] text-rally-on-dark leading-[1.02] sm:text-5xl">
                    Slots, queues &amp; direct payments in <span class="text-rally-accent-light">one tap.</span>
                </h1>
                <p class="mt-4 text-sm leading-relaxed text-rally-on-dark-muted">
                    Sign in to manage daily bookings, verify direct GCash or Maya QR holds, lock walk-in slots, and promote waitlisted customers when spots open.
                </p>

                <x-rally.section-divider theme="dark" class="my-7" />

                <div class="space-y-3 text-xs text-rally-on-dark-muted">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-rally-accent-light"></span>
                        <span>Business Owners access strictly their assigned business workspace</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-rally-accent-light"></span>
                        <span>₱700/mo flat SaaS plan · 30-day free trial · 0% booking commission</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-rally-accent-light"></span>
                        <span>Super Admins oversee partner businesses, cutoffs &amp; immutable audit logs</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('businesses.index') }}" class="relative inline-flex min-h-11 w-fit items-center gap-1.5 text-xs font-semibold text-rally-on-dark-muted transition hover:text-rally-accent-light">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>Back to Public Directory</span>
            </a>
        </div>

        {{-- Right Cool Porcelain Login Card --}}
        <div class="relative flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
            <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
                <x-rally.theme-toggle tone="surface" />
            </div>
            <div class="w-full max-w-md rounded-3xl border border-rally-border bg-rally-surface p-7 shadow-[var(--shadow-rally-card)] sm:p-9">
                <h2 class="text-2xl font-bold tracking-tight text-rally-ink">Staff Sign In</h2>
                <p class="mt-1.5 text-sm text-rally-muted">
                    Customers do not need an account to book slots. This portal is for Business Owners and Super Admins.
                </p>

                @if ($errors->any())
                    <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="staff-email" class="block text-xs font-semibold text-rally-charcoal">Work Email</label>
                        <input
                            id="staff-email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="owner@yourbusiness.ph"
                            class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="staff-password" class="block text-xs font-semibold text-rally-charcoal">Password</label>
                        <input
                            id="staff-password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••••••"
                            class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label for="staff-remember" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-rally-muted">
                            <input
                                id="staff-remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 rounded border-rally-border accent-rally-accent"
                            >
                            <span>Keep me signed in on this desk device</span>
                        </label>
                    </div>

                    <x-rally.button type="submit" variant="primary" :arrow="true" class="w-full justify-between">
                        Sign In to Portal
                    </x-rally.button>
                </form>

                <x-rally.section-divider class="my-6" />

                <p class="text-center text-xs text-rally-muted">
                    Protected by rate-limited session authentication · <span class="font-mono">Asia/Manila</span>
                </p>
            </div>
        </div>
    </div>

    <x-rally.toast />
</body>
</html>
