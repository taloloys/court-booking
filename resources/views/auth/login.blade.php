<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Login — RALLY</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-rally-ivory text-rally-charcoal flex flex-col">
    <div class="flex flex-1 flex-col lg:flex-row">
        {{-- Left Deep Forest Editorial Brand Panel --}}
        <div class="relative flex flex-col justify-between overflow-hidden bg-rally-forest px-6 py-8 text-rally-on-dark lg:w-[46%] lg:px-12 lg:py-12">
            <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-75" />

            <a href="{{ route('venues.index') }}" class="relative w-fit rounded-lg focus-visible:outline-rally-lime">
                <x-rally.brand-logo theme="dark" />
            </a>

            <div class="relative my-10 max-w-md lg:my-0">
                <h1 class="text-3xl font-bold tracking-[-0.03em] text-rally-on-dark leading-[1.02] sm:text-5xl">
                    Venue &amp; court operations in <span class="text-rally-lime">one tap.</span>
                </h1>
                <p class="mt-4 text-sm leading-relaxed text-rally-on-dark-muted">
                    Sign in to manage daily court schedules, block walk-in players instantly, verify QR passes, and promote waitlisted players when slots open.
                </p>

                <x-rally.section-divider theme="dark" class="my-7" />

                <div class="space-y-3 text-xs text-rally-on-dark-muted">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-rally-lime"></span>
                        <span>Court Owners access strictly their assigned venue</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-rally-lime"></span>
                        <span>Super Admins oversee all partner venues, queues &amp; audit logs</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('venues.index') }}" class="relative inline-flex min-h-11 w-fit items-center gap-1.5 text-xs font-semibold text-rally-on-dark-muted transition hover:text-rally-lime">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>Back to Public Court Booking</span>
            </a>
        </div>

        {{-- Right Warm Ivory Login Card --}}
        <div class="flex flex-1 items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md rounded-3xl border border-rally-border bg-rally-surface p-7 shadow-[var(--shadow-rally-card)] sm:p-9">
                <h2 class="text-2xl font-bold tracking-tight text-rally-forest">Staff Sign In</h2>
                <p class="mt-1.5 text-sm text-rally-muted">
                    Players do not need an account to reserve courts. This portal is for Court Owners and Super Admins.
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
                            placeholder="owner@ormocpickleballhub.ph"
                            class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-court focus:bg-rally-surface focus:outline-none"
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
                            class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-court focus:bg-rally-surface focus:outline-none"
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
                                class="h-4 w-4 rounded border-rally-border accent-rally-forest"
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
