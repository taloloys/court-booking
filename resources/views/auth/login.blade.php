@php
    $isCaptchaEnabled = (bool) ($captchaEnabled ?? true);
    $useGoogleRecaptcha = $isCaptchaEnabled && (bool) ($recaptchaEnabled ?? false) && ! empty($recaptchaSiteKey);
    $initialLockout = max((int) ($lockoutSeconds ?? 0), (int) session('lockout_seconds', 0));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Staff Sign In — myreservation.store</title>
    <x-rally.theme-boot />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @keyframes captchaCheckPop {
            0% { transform: scale(0.4); opacity: 0; }
            70% { transform: scale(1.15); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }
        .captcha-check-pop {
            animation: captchaCheckPop 0.28s ease-out forwards;
        }
        @media (max-width: 360px) {
            .recaptcha-scale-box {
                transform: scale(0.86);
                transform-origin: left center;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-rally-canvas text-rally-charcoal flex flex-col">
    <div class="rally-page-enter flex flex-1 flex-col lg:flex-row">
        {{-- Left Velvet Slate Navy Brand Panel --}}
        <div class="relative flex flex-col justify-between overflow-hidden bg-gradient-to-b from-[#0F1A2E] via-[#13223B] to-[#162642] px-6 py-8 text-white lg:w-[46%] lg:px-12 lg:py-12">
            <x-rally.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-75" />

            <a href="{{ route('businesses.index') }}" class="relative w-fit rounded-lg focus-visible:outline-rally-accent-light">
                <x-rally.brand-logo theme="dark" />
            </a>

            <div class="relative my-10 max-w-md lg:my-0">
                <h1 class="font-display text-3xl font-semibold tracking-[-0.025em] text-white uppercase leading-[0.95] sm:text-5xl">
                    Slots, queues &amp; direct payments in <em class="italic text-rally-accent-light">one tap.</em>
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
                        <span>Protected by Visual Human Verification &amp; Brute-Force Lockout</span>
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

        {{-- Right Warm Cream Editorial Login Canvas --}}
        <div class="relative flex flex-1 items-center justify-center bg-rally-cream px-4 py-10 sm:px-8">
            <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
                <x-rally.theme-toggle tone="surface" />
            </div>

            <div class="w-full max-w-md rounded-[28px] border border-rally-border bg-rally-surface p-7 shadow-[var(--shadow-rally-card)] sm:p-9">
                <h2 class="font-display text-2xl font-bold tracking-[-0.02em] text-rally-ink sm:text-3xl">Staff Sign In</h2>
                <p class="mt-1.5 text-sm text-rally-muted">
                    Customers do not need an account to book slots. This portal is for Business Owners and Super Admins.
                </p>

                {{-- Live Lockout Banner --}}
                <div
                    id="login-lockout-banner"
                    class="{{ $initialLockout > 0 ? '' : 'hidden' }} mt-4 rounded-2xl border border-slot-waitlist-border bg-slot-waitlist-bg px-4 py-3 text-xs text-slot-waitlist-fg"
                    role="alert"
                >
                    <div class="font-bold">Sign-in temporarily paused</div>
                    <p class="mt-0.5">
                        Too many failed attempts. Please wait <span id="login-lockout-countdown" class="font-mono font-bold tabular-nums"></span> before trying again.
                    </p>
                </div>

                @if ($errors->any())
                    <div role="alert" class="mt-5 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form id="staff-login-form" method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                    @csrf

                    {{-- Silent Bot Honeypot Field --}}
                    <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">

                    {{-- Server-Verified 3x3 Image Challenge Token --}}
                    <input type="hidden" id="captcha-verified-token" name="captcha_token" value="">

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
                        <div class="relative mt-1.5">
                            <input
                                id="staff-password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••••••"
                                class="min-h-12 w-full rounded-xl border border-rally-border bg-rally-subtle px-4 pr-12 text-sm text-rally-charcoal placeholder:text-rally-muted focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                            >
                            <button
                                type="button"
                                id="toggle-password-btn"
                                class="absolute top-1/2 right-1 flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-rally-muted transition hover:text-rally-accent"
                                aria-label="Toggle password visibility"
                            >
                                <svg id="pw-eye-open" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1.5 10s3.2-5.5 8.5-5.5S18.5 10 18.5 10s-3.2 5.5-8.5 5.5S1.5 10 1.5 10Z"/>
                                    <circle cx="10" cy="10" r="2.2"/>
                                </svg>
                                <svg id="pw-eye-closed" class="hidden h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 3l14 14M8.5 8.5a2.2 2.2 0 0 0 3 3M6.2 6.4C3.5 7.9 1.5 10 1.5 10s3.2 5.5 8.5 5.5c1.5 0 2.9-.4 4.1-1.1M11.6 4.7c3.9.8 6.9 5.3 6.9 5.3a14.4 14.4 0 0 1-2.2 2.7"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    @if ($isCaptchaEnabled)
                        {{-- Human Verification Widget (Mode A: Google reCAPTCHA v2 if configured; Mode B: Built-in 3x3 Picture Challenge) --}}
                        <div class="pt-1 overflow-hidden">
                            <div id="google-recaptcha-wrapper" class="{{ $useGoogleRecaptcha ? 'flex' : 'hidden' }} min-h-[78px] items-center recaptcha-scale-box">
                                <div id="rally-google-recaptcha"></div>
                            </div>

                            <div
                                id="local-captcha-box"
                                class="{{ $useGoogleRecaptcha ? 'hidden' : '' }} w-full max-w-[304px] rounded-[4px] border bg-[#f9f9f9] px-3.5 py-3 shadow-xs transition-colors dark:bg-rally-subtle {{ $errors->has('captcha_verification') ? 'border-rose-400 bg-rose-50/30' : 'border-[#d3d3d3] dark:border-rally-border' }}"
                            >
                                <div class="flex items-center justify-between gap-2.5">
                                    <button
                                        type="button"
                                        id="captcha-checkbox-btn"
                                        class="group flex min-h-[44px] flex-1 min-w-0 cursor-pointer items-center gap-3 text-left focus:outline-none disabled:cursor-default touch-manipulation"
                                        aria-checked="false"
                                        role="checkbox"
                                    >
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center">
                                            {{-- Step 1: Unchecked Square --}}
                                            <span
                                                id="captcha-box-idle"
                                                class="block h-7 w-7 rounded-[2px] border-2 border-[#c1c1c1] bg-white shadow-inner transition group-hover:border-[#9e9e9e]"
                                            ></span>
                                            {{-- Loading Spinner --}}
                                            <span
                                                id="captcha-box-loading"
                                                class="hidden h-6 w-6 animate-spin rounded-full border-[3px] border-[#1a73e8] border-t-transparent"
                                            ></span>
                                            {{-- Step 3: Green Checkmark --}}
                                            <svg
                                                id="captcha-box-verified"
                                                class="hidden h-7 w-7 text-[#009e55] captcha-check-pop"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="3.2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                aria-hidden="true"
                                            >
                                                <path d="M4.5 12.75l5.25 5.25L19.5 6.75"/>
                                            </svg>
                                        </span>
                                        <span class="select-none text-sm font-medium leading-tight text-slate-800 dark:text-rally-charcoal">
                                            I'm not a robot
                                        </span>
                                    </button>

                                    {{-- Verification Security Emblem --}}
                                    <div class="flex shrink-0 select-none flex-col items-center justify-center pl-1 text-center">
                                        <svg class="h-8 w-8" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                                            <path d="M18 5a13 13 0 0 1 11.4 6.7l-3.1 1.7A9.5 9.5 0 0 0 18 8.5V5Z" fill="#1a73e8"/>
                                            <path d="M29.4 11.7 31 6.8l-5.1 1.2 3.5 3.7Z" fill="#1a73e8"/>
                                            <path d="M31 18a13 13 0 0 1-11.4 12.9l-.5-3.5A9.5 9.5 0 0 0 27.5 18H31Z" fill="#1D6FE2"/>
                                            <path d="M18 31A13 13 0 0 1 6.6 24.3l3.1-1.7A9.5 9.5 0 0 0 18 27.5V31Z" fill="#64748b"/>
                                            <path d="M6.6 24.3 5 29.2l5.1-1.2-3.5-3.7Z" fill="#64748b"/>
                                            <path d="M5 18A13 13 0 0 1 16.4 5.1l.5 3.5A9.5 9.5 0 0 0 8.5 18H5Z" fill="#12203B"/>
                                        </svg>
                                        <span class="mt-0.5 text-[9px] font-semibold leading-none text-slate-500 dark:text-rally-muted">Verification</span>
                                        <span class="text-[8px] leading-tight text-slate-400">Security Check</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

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

                    <button
                        type="submit"
                        id="staff-submit-btn"
                        @disabled($isCaptchaEnabled || $initialLockout > 0)
                        class="flex min-h-12 w-full items-center justify-between rounded-xl px-5 text-sm font-bold transition duration-200 {{ ($isCaptchaEnabled || $initialLockout > 0) ? 'cursor-not-allowed bg-rally-border text-rally-muted' : 'cursor-pointer bg-rally-accent text-white hover:bg-rally-accent-hover' }}"
                    >
                        <span id="staff-submit-label">
                            @if ($initialLockout > 0)
                                Temporarily Locked
                            @elseif ($isCaptchaEnabled)
                                Verify Above to Sign In
                            @else
                                Sign In to Portal
                            @endif
                        </span>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3.5 8h9M8.5 4l4 4-4 4"/>
                        </svg>
                    </button>
                </form>

                <x-rally.section-divider class="my-6" />

                <p class="text-center text-xs text-rally-muted">
                    Protected by {{ $isCaptchaEnabled ? '3×3 Visual Verification & ' : '' }}rate-limited session authentication · <span class="font-mono">Asia/Manila</span>
                </p>
            </div>
        </div>
    </div>

    {{-- STEP 2: Mobile-Responsive 3x3 Image Selection Challenge Modal (POS Format) --}}
    @if ($isCaptchaEnabled)
        <div
            id="captcha-modal"
            class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto overscroll-contain bg-slate-900/60 p-2.5 backdrop-blur-[1px] sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-hidden="true"
            aria-labelledby="captcha-modal-title"
        >
            <div
                id="captcha-modal-card"
                class="my-auto max-h-[calc(100dvh-1.25rem)] w-full max-w-[360px] overflow-y-auto rounded-md border border-slate-300 bg-white p-2 text-slate-900 shadow-2xl sm:rounded-[4px]"
            >
                {{-- Blue Instruction Header --}}
                <div class="rounded-[2px] bg-[#1a73e8] px-4 py-3 text-white sm:px-5 sm:py-4">
                    <div class="text-xs font-medium text-blue-50">
                        Select all images with <span id="captcha-prompt-article">a</span>
                    </div>
                    <h3 id="captcha-modal-title" class="mt-0.5 text-xl font-extrabold leading-tight tracking-tight sm:text-2xl">
                        bus
                    </h3>
                    <div class="mt-1 text-[11px] text-blue-100">
                        Click verify once there are none left.
                    </div>
                </div>

                {{-- 3x3 Illustrated Street-Scene Tile Grid --}}
                <div class="relative mt-2 bg-white">
                    <div id="captcha-grid" class="grid grid-cols-3 gap-1"></div>

                    {{-- Grid Loading Overlay --}}
                    <div id="captcha-grid-loading" class="hidden absolute inset-0 items-center justify-center bg-white/70">
                        <span class="h-8 w-8 animate-spin rounded-full border-[3px] border-[#1a73e8] border-t-transparent"></span>
                    </div>
                </div>

                {{-- Red Retry Notice --}}
                <div id="captcha-error-msg" class="hidden px-2 pt-2.5 pb-1 text-center text-xs font-semibold text-rose-600" role="alert"></div>

                {{-- Collapsible Help Tip --}}
                <div id="captcha-help-box" class="hidden mx-1 mt-2 rounded border border-slate-200 bg-slate-50 p-2.5 text-[11px] leading-relaxed text-slate-600">
                    Tap every square showing the item named in the blue box above, then tap <strong>VERIFY</strong>. Tap the refresh icon to load a new set of pictures.
                </div>

                {{-- Bottom Controls Bar --}}
                <div class="mt-2 flex items-center justify-between gap-2 border-t border-slate-200 px-1 pt-2.5">
                    <div class="flex items-center gap-0.5 text-slate-500">
                        <button
                            type="button"
                            id="captcha-refresh-btn"
                            class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full transition hover:bg-slate-100 hover:text-slate-800 touch-manipulation"
                            title="Get a new challenge"
                            aria-label="Get a new challenge"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/>
                            </svg>
                        </button>
                        <button
                            type="button"
                            id="captcha-help-btn"
                            class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full transition hover:bg-slate-100 hover:text-slate-800 touch-manipulation"
                            title="Help"
                            aria-label="Help"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6.5h.01"/>
                            </svg>
                        </button>
                        <button
                            type="button"
                            id="captcha-close-btn"
                            class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full transition hover:bg-slate-100 hover:text-slate-800 touch-manipulation"
                            title="Close"
                            aria-label="Close"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M5 5l10 10M15 5L5 15"/>
                            </svg>
                        </button>
                    </div>

                    <button
                        type="button"
                        id="captcha-verify-btn"
                        class="min-h-[40px] cursor-pointer rounded-[3px] bg-[#1a73e8] px-5 py-2.5 text-xs font-extrabold tracking-wider text-white uppercase shadow-xs transition hover:bg-[#1557b0] disabled:opacity-60 touch-manipulation"
                    >
                        VERIFY
                    </button>
                </div>
            </div>
        </div>
    @endif

    <x-rally.toast />

    <script>
        (() => {
            // Password visibility toggle
            const pwInput = document.getElementById('staff-password');
            const pwToggle = document.getElementById('toggle-password-btn');
            const pwOpen = document.getElementById('pw-eye-open');
            const pwClosed = document.getElementById('pw-eye-closed');
            pwToggle?.addEventListener('click', () => {
                if (!pwInput) return;
                const showing = pwInput.type === 'text';
                pwInput.type = showing ? 'password' : 'text';
                pwOpen?.classList.toggle('hidden', !showing);
                pwClosed?.classList.toggle('hidden', showing);
            });

            const config = {
                captchaEnabled: @js($isCaptchaEnabled),
                googleConfigured: @js($useGoogleRecaptcha),
                googleSiteKey: @js($recaptchaSiteKey ?? ''),
                initialLockout: @js($initialLockout),
                challengeUrl: @js(route('login.captcha.challenge')),
                verifyUrl: @js(route('login.captcha.verify')),
                csrfToken: @js(csrf_token()),
            };

            const state = {
                lockoutRemaining: Number(config.initialLockout || 0),
                verified: !config.captchaEnabled,
                loading: false,
                verifying: false,
                challengeId: '',
                tiles: [],
                selected: new Set(),
            };

            const submitBtn = document.getElementById('staff-submit-btn');
            const submitLabel = document.getElementById('staff-submit-label');
            const lockoutBanner = document.getElementById('login-lockout-banner');
            const lockoutCountdown = document.getElementById('login-lockout-countdown');

            const formatLockout = (sec) => {
                const m = Math.floor(sec / 60);
                const s = sec % 60;
                return m > 0 ? `${m}m ${String(s).padStart(2, '0')}s` : `${s}s`;
            };

            const syncSubmitButton = () => {
                if (!submitBtn || !submitLabel) return;
                const canSubmit = state.lockoutRemaining <= 0 && state.verified;
                submitBtn.disabled = !canSubmit;

                if (canSubmit) {
                    submitBtn.className = 'flex min-h-12 w-full cursor-pointer items-center justify-between rounded-xl bg-rally-accent px-5 text-sm font-bold text-white transition duration-200 hover:bg-rally-accent-hover';
                    submitLabel.textContent = 'Sign In to Portal';
                } else {
                    submitBtn.className = 'flex min-h-12 w-full cursor-not-allowed items-center justify-between rounded-xl bg-rally-border px-5 text-sm font-bold text-rally-muted transition duration-200';
                    submitLabel.textContent = state.lockoutRemaining > 0
                        ? `Locked (${formatLockout(state.lockoutRemaining)})`
                        : 'Verify Above to Sign In';
                }
            };

            if (state.lockoutRemaining > 0 && lockoutBanner && lockoutCountdown) {
                lockoutCountdown.textContent = formatLockout(state.lockoutRemaining);
                const timer = setInterval(() => {
                    if (state.lockoutRemaining > 0) {
                        state.lockoutRemaining--;
                        lockoutCountdown.textContent = formatLockout(state.lockoutRemaining);
                    } else {
                        clearInterval(timer);
                        lockoutBanner.classList.add('hidden');
                    }
                    syncSubmitButton();
                }, 1000);
            }

            syncSubmitButton();
            if (!config.captchaEnabled) return;

            const googleWrapper = document.getElementById('google-recaptcha-wrapper');
            const localBox = document.getElementById('local-captcha-box');
            const checkboxBtn = document.getElementById('captcha-checkbox-btn');
            const boxIdle = document.getElementById('captcha-box-idle');
            const boxLoading = document.getElementById('captcha-box-loading');
            const boxVerified = document.getElementById('captcha-box-verified');
            const verifiedTokenInput = document.getElementById('captcha-verified-token');

            const modal = document.getElementById('captcha-modal');
            const modalCard = document.getElementById('captcha-modal-card');
            const promptArticle = document.getElementById('captcha-prompt-article');
            const promptLabel = document.getElementById('captcha-modal-title');
            const grid = document.getElementById('captcha-grid');
            const gridLoading = document.getElementById('captcha-grid-loading');
            const errorMsg = document.getElementById('captcha-error-msg');
            const helpBox = document.getElementById('captcha-help-box');
            const refreshBtn = document.getElementById('captcha-refresh-btn');
            const helpBtn = document.getElementById('captcha-help-btn');
            const closeBtn = document.getElementById('captcha-close-btn');
            const verifyBtn = document.getElementById('captcha-verify-btn');

            const switchToLocalFallback = () => {
                googleWrapper?.classList.add('hidden');
                googleWrapper?.classList.remove('flex');
                localBox?.classList.remove('hidden');
            };

            if (config.googleConfigured && config.googleSiteKey) {
                let loaded = false;
                window.rallyOnRecaptchaLoad = () => {
                    loaded = true;
                    const container = document.getElementById('rally-google-recaptcha');
                    if (!container || typeof grecaptcha === 'undefined') {
                        switchToLocalFallback();
                        return;
                    }
                    try {
                        grecaptcha.render(container, {
                            sitekey: config.googleSiteKey,
                            callback: () => {
                                state.verified = true;
                                syncSubmitButton();
                            },
                            'expired-callback': () => {
                                state.verified = false;
                                syncSubmitButton();
                            },
                            'error-callback': () => {
                                state.verified = false;
                                syncSubmitButton();
                                switchToLocalFallback();
                            },
                        });
                    } catch {
                        switchToLocalFallback();
                    }
                };
                const script = document.createElement('script');
                script.src = 'https://www.google.com/recaptcha/api.js?onload=rallyOnRecaptchaLoad&render=explicit';
                script.async = true;
                script.defer = true;
                script.onerror = switchToLocalFallback;
                document.head.appendChild(script);
                setTimeout(() => { if (!loaded) switchToLocalFallback(); }, 4000);
            }

            const setBoxVisual = () => {
                boxIdle?.classList.toggle('hidden', state.loading || state.verified);
                boxLoading?.classList.toggle('hidden', !state.loading);
                boxVerified?.classList.toggle('hidden', state.loading || !state.verified);
                if (checkboxBtn) {
                    checkboxBtn.setAttribute('aria-checked', state.verified ? 'true' : 'false');
                    checkboxBtn.disabled = state.loading || state.verified;
                }
            };

            const setGridBusy = (busy) => {
                if (gridLoading) {
                    gridLoading.classList.toggle('hidden', !busy);
                    gridLoading.classList.toggle('flex', busy);
                }
                if (refreshBtn) refreshBtn.disabled = busy;
                if (verifyBtn) {
                    verifyBtn.disabled = busy;
                    verifyBtn.textContent = state.verifying ? 'CHECKING...' : 'VERIFY';
                }
            };

            const showError = (msg) => {
                if (!errorMsg) return;
                if (msg) {
                    errorMsg.textContent = msg;
                    errorMsg.classList.remove('hidden');
                } else {
                    errorMsg.textContent = '';
                    errorMsg.classList.add('hidden');
                }
            };

            const openModal = () => {
                if (!modal) return;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
            };

            const closeModal = () => {
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
                state.selected.clear();
                showError('');
            };

            const syncTileStates = () => {
                if (!grid) return;
                grid.querySelectorAll('[data-tile-index]').forEach((btn) => {
                    const idx = Number(btn.getAttribute('data-tile-index'));
                    const selected = state.selected.has(idx);
                    btn.setAttribute('aria-pressed', selected ? 'true' : 'false');

                    const img = btn.querySelector('[data-tile-img]');
                    const ring = btn.querySelector('[data-tile-ring]');
                    const badge = btn.querySelector('[data-tile-badge]');

                    if (img) {
                        img.classList.toggle('scale-[0.86]', selected);
                        img.classList.toggle('scale-100', !selected);
                        img.classList.toggle('group-hover:scale-[1.02]', !selected);
                    }
                    ring?.classList.toggle('hidden', !selected);
                    badge?.classList.toggle('hidden', !selected);
                    badge?.classList.toggle('flex', selected);
                });
            };

            const renderGrid = () => {
                if (!grid) return;
                grid.innerHTML = '';
                state.tiles.forEach((tile) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('data-tile-index', String(tile.index));
                    btn.setAttribute('aria-pressed', 'false');
                    btn.className = 'group relative aspect-square cursor-pointer overflow-hidden bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#1a73e8] touch-manipulation';

                    const img = document.createElement('img');
                    img.src = tile.url;
                    img.alt = '';
                    img.setAttribute('data-tile-img', 'true');
                    img.className = 'h-full w-full select-none pointer-events-none object-cover transition-transform duration-150 scale-100 group-hover:scale-[1.02]';
                    btn.appendChild(img);

                    const ring = document.createElement('div');
                    ring.setAttribute('data-tile-ring', 'true');
                    ring.className = 'hidden pointer-events-none absolute inset-0 ring-4 ring-inset ring-[#1a73e8]';
                    btn.appendChild(ring);

                    const badge = document.createElement('div');
                    badge.setAttribute('data-tile-badge', 'true');
                    badge.className = 'hidden pointer-events-none absolute top-1.5 left-1.5 h-6 w-6 items-center justify-center rounded-full bg-[#1a73e8] text-white shadow-md';
                    badge.innerHTML = '<svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 10.5l3.5 3.5 7.5-7.5"/></svg>';
                    btn.appendChild(badge);

                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (state.selected.has(tile.index)) {
                            state.selected.delete(tile.index);
                        } else {
                            state.selected.add(tile.index);
                        }
                        syncTileStates();
                    });

                    grid.appendChild(btn);
                });
                syncTileStates();
            };

            const applyChallenge = (data) => {
                state.challengeId = data.challenge_id || '';
                state.tiles = Array.isArray(data.tiles) ? data.tiles : [];
                state.selected.clear();
                if (promptArticle) promptArticle.textContent = data.prompt_article || 'a';
                if (promptLabel) promptLabel.textContent = data.prompt_label || '';
                renderGrid();
            };

            const loadChallenge = async (isRefresh) => {
                state.loading = true;
                setBoxVisual();
                setGridBusy(true);
                if (isRefresh) showError('');

                try {
                    const url = `${config.challengeUrl}${isRefresh ? '?refresh=1&t=' : '?t='}${Date.now()}`;
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('Failed to load challenge');
                    const data = await res.json();
                    applyChallenge(data);
                    openModal();
                } catch {
                    showError('Unable to load challenge. Please try again.');
                    openModal();
                } finally {
                    state.loading = false;
                    setBoxVisual();
                    setGridBusy(false);
                }
            };

            const submitSelection = async () => {
                if (state.verifying || state.loading) return;
                state.verifying = true;
                setGridBusy(true);
                showError('');

                try {
                    const res = await fetch(config.verifyUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            challenge_id: state.challengeId,
                            selected: Array.from(state.selected),
                        }),
                    });
                    const data = await res.json();

                    if (res.ok && data.verified && data.token) {
                        if (verifiedTokenInput) verifiedTokenInput.value = data.token;
                        state.verified = true;
                        closeModal();
                        setBoxVisual();
                        syncSubmitButton();
                    } else {
                        showError(data.message || 'Please try again.');
                        if (data.challenge) {
                            applyChallenge(data.challenge);
                        }
                    }
                } catch {
                    showError('Verification check failed. Please try again.');
                } finally {
                    state.verifying = false;
                    setGridBusy(false);
                }
            };

            checkboxBtn?.addEventListener('click', () => {
                if (state.verified || state.loading) return;
                helpBox?.classList.add('hidden');
                showError('');
                loadChallenge(false);
            });

            refreshBtn?.addEventListener('click', () => loadChallenge(true));
            helpBtn?.addEventListener('click', () => helpBox?.classList.toggle('hidden'));
            closeBtn?.addEventListener('click', closeModal);
            verifyBtn?.addEventListener('click', submitSelection);

            modal?.addEventListener('click', (e) => {
                if (e.target === modal) {
                    closeModal();
                }
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>
</body>
</html>
