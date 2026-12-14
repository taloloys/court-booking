<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Choose New Password — myreservation.space</title>
    <x-rally.favicon-links />
    <x-rally.theme-boot />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-rally-cream text-rally-charcoal flex flex-col">
    <x-rally.toast />
    <div class="relative flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
            <x-rally.theme-toggle tone="surface" />
        </div>

        <div class="w-full max-w-md rounded-[28px] border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)] sm:p-8">
            <a href="{{ route('businesses.index') }}" class="inline-block">
                <x-rally.brand-logo />
            </a>

            <h1 class="font-display mt-5 text-2xl font-bold tracking-[-0.02em] text-rally-ink">
                Choose a New Password
            </h1>
            <p class="mt-1.5 text-sm leading-relaxed text-rally-muted">
                Enter your work email and choose a strong password (at least 8 characters).
            </p>

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="reset-email" class="block text-xs font-semibold text-rally-charcoal">Work Email</label>
                    <input
                        id="reset-email"
                        name="email"
                        type="email"
                        value="{{ old('email', $email) }}"
                        required
                        autocomplete="email"
                        class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 text-sm text-rally-charcoal focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                    >
                </div>

                <div>
                    <label for="reset-password" class="block text-xs font-semibold text-rally-charcoal">New Password</label>
                    <input
                        id="reset-password"
                        name="password"
                        type="password"
                        required
                        autofocus
                        autocomplete="new-password"
                        placeholder="Minimum 8 characters"
                        class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 text-sm text-rally-charcoal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                    >
                </div>

                <div>
                    <label for="reset-password-confirm" class="block text-xs font-semibold text-rally-charcoal">Confirm New Password</label>
                    <input
                        id="reset-password-confirm"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="Re-enter new password"
                        class="mt-1.5 min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 text-sm text-rally-charcoal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                    >
                </div>

                <x-rally.button type="submit" variant="primary" :arrow="true" class="w-full justify-between">
                    Save New Password
                </x-rally.button>
            </form>

            <div class="mt-6 border-t border-rally-border pt-4 text-xs">
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-rally-accent hover:underline">
                    ← Back to Sign In
                </a>
            </div>
        </div>
    </div>
</body>
</html>
