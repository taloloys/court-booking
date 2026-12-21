@php
    $isCaptchaEnabled = (bool) ($captchaEnabled ?? true);
    $useGoogleRecaptcha = $isCaptchaEnabled && (bool) ($recaptchaEnabled ?? false) && ! empty($recaptchaSiteKey);
    $initialLockout = max((int) ($lockoutSeconds ?? 0), (int) session('lockout_seconds', 0));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Staff Sign In — myreservation.space</title>
    <x-myres.favicon-links />
    <x-myres.theme-boot />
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
<body class="min-h-screen bg-myres-canvas text-myres-charcoal flex flex-col">
    <x-myres.toast />
    <div class="myres-page-enter flex flex-1 flex-col lg:flex-row">
        {{-- Left Smoked Espresso & Champagne Brand Panel --}}
        <div data-hero-spotlight class="myres-hero-band relative flex flex-col justify-between overflow-hidden px-5 py-6 text-white sm:px-6 sm:py-8 lg:w-[46%] lg:px-12 lg:py-12">
            <x-myres.court-backdrop variant="hero" class="absolute inset-0 h-full w-full opacity-75" />
            <div data-hero-spotlight-layer class="hero-spotlight pointer-events-none absolute inset-0" aria-hidden="true"></div>

            <a href="{{ route('businesses.index') }}" class="relative w-fit rounded-lg focus-visible:outline-myres-accent-light">
                <x-myres.brand-logo theme="dark" />
            </a>

            <div class="relative my-6 max-w-md sm:my-8 lg:my-0">
                <h1 class="myres-hero-beat-1 font-display text-2xl font-semibold tracking-[-0.025em] text-white uppercase leading-[0.95] sm:text-5xl">
                    Slots, queues &amp; direct payments in <em class="italic text-myres-accent-light">one tap.</em>
                </h1>
                <p class="myres-hero-beat-2 mt-3 text-sm leading-relaxed text-myres-on-dark-muted sm:mt-4">
                    Sign in to manage daily bookings, verify direct online payment receipts, lock walk-in slots, and promote waitlisted customers when spots open.
                </p>

                <x-myres.section-divider theme="dark" class="my-5 hidden sm:block lg:my-7" />

                <div class="hidden space-y-3 text-xs text-myres-on-dark-muted sm:block">
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-myres-accent-light"></span>
                        <span>Business Owners access strictly their assigned business workspace</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-myres-accent-light"></span>
                        <span>₱700/mo flat SaaS plan · 30-day free trial · 0% booking commission</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="h-2 w-2 rounded-full bg-myres-accent-light"></span>
                        <span>Protected by Visual Human Verification &amp; Brute-Force Lockout</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('businesses.index') }}" class="relative inline-flex min-h-11 w-fit items-center gap-1.5 text-xs font-semibold text-myres-on-dark-muted transition hover:text-myres-accent-light">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 10H4M9 5l-5 5 5 5"/>
                </svg>
                <span>Back to Public Directory</span>
            </a>
        </div>

        {{-- Right Warm Cream Editorial Login Canvas --}}
        <div class="relative flex flex-1 items-center justify-center bg-myres-cream px-4 pt-18 pb-10 sm:px-8 sm:py-10">
            <div class="absolute top-4 right-4 sm:top-6 sm:right-6">
                <x-myres.theme-toggle tone="surface" />
            </div>

            <div class="w-full max-w-md rounded-[28px] border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)] sm:p-9">
                <h2 class="font-display text-2xl font-bold tracking-[-0.02em] text-myres-ink sm:text-3xl">Staff Sign In</h2>
                <p class="mt-1.5 text-sm text-myres-muted">
                    Customers do not need an account to book slots. This portal is for Business Owners, Staff, and Super Admins.
                </p>

                @if (session('status'))
                    <div role="status" class="mt-4 rounded-2xl border border-slot-available-border bg-slot-available-bg px-4 py-3 text-xs font-semibold text-slot-available-fg">
                        {{ session('status') }}
                    </div>
                @endif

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

                    {{-- Self-Hosted ALTCHA Proof-of-Work Payload --}}
                    <input type="hidden" id="altcha-payload-input" name="altcha" value="">

                    <div>
                        <label for="staff-email" class="block text-xs font-semibold text-myres-charcoal">Work Email</label>
                        <input
                            id="staff-email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="owner@yourbusiness.ph"
                            class="mt-1.5 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-4 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="staff-password" class="block text-xs font-semibold text-myres-charcoal">Password</label>
                        <div class="relative mt-1.5">
                            <input
                                id="staff-password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="••••••••••••"
                                class="min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-4 pr-12 text-sm text-myres-charcoal placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            <button
                                type="button"
                                id="toggle-password-btn"
                                class="absolute top-1/2 right-1 flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-myres-muted transition hover:text-myres-accent"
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
                        {{-- Human Verification Widget (Mode A: Google reCAPTCHA v2 if configured; Mode B: Self-Hosted ALTCHA Proof-of-Work) --}}
                        <div class="pt-1 overflow-hidden">
                            <div id="google-recaptcha-wrapper" class="{{ $useGoogleRecaptcha ? 'flex' : 'hidden' }} min-h-[78px] flex-col items-start justify-center gap-2 recaptcha-scale-box">
                                <div id="myres-google-recaptcha"></div>
                                <p id="google-recaptcha-error" class="hidden text-xs font-semibold text-slot-danger-fg" role="alert">
                                    Unable to load Google reCAPTCHA. Check your network connection and refresh the page to sign in.
                                </p>
                            </div>

                            <div
                                id="local-captcha-box"
                                class="{{ $useGoogleRecaptcha ? 'hidden' : '' }} w-full max-w-[304px] rounded-[4px] border bg-[#f9f9f9] px-3.5 py-3 shadow-xs transition-colors dark:bg-myres-subtle {{ $errors->has('captcha_verification') ? 'border-rose-400 bg-rose-50/30' : 'border-[#d3d3d3] dark:border-myres-border' }}"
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
                                            {{-- Idle Unchecked Square --}}
                                            <span
                                                id="captcha-box-idle"
                                                class="block h-7 w-7 rounded-[2px] border-2 border-[#c1c1c1] bg-white shadow-inner transition group-hover:border-[#9e9e9e]"
                                            ></span>
                                            {{-- Proof-of-Work Solving Spinner --}}
                                            <span
                                                id="captcha-box-loading"
                                                class="hidden h-6 w-6 animate-spin rounded-full border-[3px] border-[#1a73e8] border-t-transparent"
                                            ></span>
                                            {{-- Verified Green Checkmark --}}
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
                                        <span id="captcha-box-label" class="select-none text-sm font-medium leading-tight text-slate-800 dark:text-myres-charcoal">
                                            I'm not a robot
                                        </span>
                                    </button>

                                    {{-- ALTCHA Proof-of-Work Emblem --}}
                                    <div class="flex shrink-0 select-none flex-col items-center justify-center pl-1 text-center">
                                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <path d="M12 2.5 4.5 5.8v5.6c0 4.7 3.2 8.9 7.5 10.1 4.3-1.2 7.5-5.4 7.5-10.1V5.8L12 2.5Z" stroke="#7E3F7D" stroke-width="1.8" fill="#F5ECF7"/>
                                            <path d="M8.8 12.2 11 14.4l4.5-4.6" stroke="#231428" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span class="mt-0.5 text-[9px] font-bold tracking-wide leading-none text-slate-600 dark:text-myres-muted">ALTCHA</span>
                                        <span class="text-[8px] leading-tight text-myres-muted">Proof-of-Work</span>
                                    </div>
                                </div>
                                <p id="altcha-error-msg" class="hidden mt-2 text-xs font-semibold text-slot-danger-fg" role="alert"></p>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                        <label for="staff-remember" class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-myres-muted">
                            <input
                                id="staff-remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 rounded border-myres-border accent-myres-accent"
                            >
                            <span>Keep me signed in on this desk device</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-myres-accent hover:underline">
                            Forgot password?
                        </a>
                    </div>

                    <button
                        type="submit"
                        id="staff-submit-btn"
                        @disabled($isCaptchaEnabled || $initialLockout > 0)
                        class="flex min-h-12 w-full items-center justify-between rounded-xl px-5 text-sm font-bold transition duration-200 {{ ($isCaptchaEnabled || $initialLockout > 0) ? 'cursor-not-allowed bg-myres-border text-myres-muted' : 'cursor-pointer bg-myres-accent text-white hover:bg-myres-accent-hover' }}"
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

                <x-myres.section-divider class="my-6" />

                <p class="text-center text-xs text-myres-muted">
                    Protected by {{ $isCaptchaEnabled ? ($useGoogleRecaptcha ? 'reCAPTCHA & ' : 'ALTCHA Proof-of-Work & ') : '' }}rate-limited session authentication · <span class="font-mono">Asia/Manila</span>
                </p>
            </div>
        </div>
    </div>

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
            };

            const state = {
                lockoutRemaining: Number(config.initialLockout || 0),
                verified: !config.captchaEnabled,
                loading: false,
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
                    submitBtn.className = 'flex min-h-12 w-full cursor-pointer items-center justify-between rounded-xl bg-myres-accent px-5 text-sm font-bold text-white transition duration-200 hover:bg-myres-accent-hover';
                    submitLabel.textContent = 'Sign In to Portal';
                } else {
                    submitBtn.className = 'flex min-h-12 w-full cursor-not-allowed items-center justify-between rounded-xl bg-myres-border px-5 text-sm font-bold text-myres-muted transition duration-200';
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

            const googleErrorMsg = document.getElementById('google-recaptcha-error');
            const showGoogleLoadError = () => {
                googleErrorMsg?.classList.remove('hidden');
                state.verified = false;
                syncSubmitButton();
            };

            if (config.googleConfigured && config.googleSiteKey) {
                let loaded = false;
                window.myresOnRecaptchaLoad = () => {
                    loaded = true;
                    const container = document.getElementById('myres-google-recaptcha');
                    if (!container || typeof grecaptcha === 'undefined') {
                        showGoogleLoadError();
                        return;
                    }
                    try {
                        googleErrorMsg?.classList.add('hidden');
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
                                showGoogleLoadError();
                            },
                        });
                    } catch {
                        showGoogleLoadError();
                    }
                };
                const script = document.createElement('script');
                script.src = 'https://www.google.com/recaptcha/api.js?onload=myresOnRecaptchaLoad&render=explicit';
                script.async = true;
                script.defer = true;
                script.onerror = showGoogleLoadError;
                document.head.appendChild(script);
                setTimeout(() => { if (!loaded) showGoogleLoadError(); }, 6000);
                return;
            }

            // Self-Hosted ALTCHA SHA-256 Proof-of-Work Solver
            const checkboxBtn = document.getElementById('captcha-checkbox-btn');
            const boxIdle = document.getElementById('captcha-box-idle');
            const boxLoading = document.getElementById('captcha-box-loading');
            const boxVerified = document.getElementById('captcha-box-verified');
            const boxLabel = document.getElementById('captcha-box-label');
            const altchaInput = document.getElementById('altcha-payload-input');
            const altchaErrorMsg = document.getElementById('altcha-error-msg');

            const setBoxVisual = () => {
                boxIdle?.classList.toggle('hidden', state.loading || state.verified);
                boxLoading?.classList.toggle('hidden', !state.loading);
                boxVerified?.classList.toggle('hidden', state.loading || !state.verified);
                if (boxLabel) {
                    boxLabel.textContent = state.loading
                        ? 'Verifying...'
                        : (state.verified ? 'Verified' : "I'm not a robot");
                }
                if (checkboxBtn) {
                    checkboxBtn.setAttribute('aria-checked', state.verified ? 'true' : 'false');
                    checkboxBtn.disabled = state.loading || state.verified;
                }
            };

            const showAltchaError = (msg) => {
                if (!altchaErrorMsg) return;
                altchaErrorMsg.textContent = msg || '';
                altchaErrorMsg.classList.toggle('hidden', !msg);
            };

            // Compact pure-JS SHA-256 fallback for non-HTTPS local LAN environments where crypto.subtle is unavailable
            const sha256FallbackHex = (ascii) => {
                const rightRotate = (v, a) => (v >>> a) | (v << (32 - a));
                const maxWord = 2 ** 32;
                const words = [];
                const bitLen = ascii.length * 8;
                const hash = [];
                const k = [];
                let primeCounter = 0;
                const isComposite = {};
                for (let cand = 2; primeCounter < 64; cand++) {
                    if (!isComposite[cand]) {
                        for (let i = 0; i < 313; i += cand) isComposite[i] = cand;
                        hash[primeCounter] = (Math.pow(cand, 0.5) * maxWord) | 0;
                        k[primeCounter++] = (Math.pow(cand, 1 / 3) * maxWord) | 0;
                    }
                }
                ascii += '\x80';
                while (ascii.length % 64 - 56) ascii += '\x00';
                for (let i = 0; i < ascii.length; i++) {
                    words[i >> 2] |= ascii.charCodeAt(i) << ((3 - i) % 4) * 8;
                }
                words[words.length] = (bitLen / maxWord) | 0;
                words[words.length] = bitLen;
                for (let j = 0; j < words.length;) {
                    const w = words.slice(j, j += 16);
                    const oldHash = hash.slice(0, 8);
                    for (let i = 0; i < 64; i++) {
                        const w15 = w[i - 15], w2 = w[i - 2];
                        const a = hash[0], e = hash[4];
                        const temp1 = hash[7]
                            + (rightRotate(e, 6) ^ rightRotate(e, 11) ^ rightRotate(e, 25))
                            + ((e & hash[5]) ^ ((~e) & hash[6]))
                            + k[i]
                            + (w[i] = i < 16 ? w[i] : (
                                w[i - 16]
                                + (rightRotate(w15, 7) ^ rightRotate(w15, 18) ^ (w15 >>> 3))
                                + w[i - 7]
                                + (rightRotate(w2, 17) ^ rightRotate(w2, 19) ^ (w2 >>> 10))
                            ) | 0);
                        const temp2 = (rightRotate(a, 2) ^ rightRotate(a, 13) ^ rightRotate(a, 22))
                            + ((a & hash[1]) ^ (a & hash[2]) ^ (hash[1] & hash[2]));
                        hash.unshift((temp1 + temp2) | 0);
                        hash[4] = (hash[4] + temp1) | 0;
                        hash.pop();
                    }
                    for (let i = 0; i < 8; i++) hash[i] = (hash[i] + oldHash[i]) | 0;
                }
                let out = '';
                for (let i = 0; i < 8; i++) {
                    for (let j = 3; j + 1; j--) {
                        const b = (hash[i] >> (j * 8)) & 255;
                        out += (b < 16 ? '0' : '') + b.toString(16);
                    }
                }
                return out;
            };

            const encoder = new TextEncoder();
            const useWebCrypto = Boolean(window.crypto && window.crypto.subtle && typeof window.crypto.subtle.digest === 'function');

            const sha256Hex = async (text) => {
                if (!useWebCrypto) {
                    return sha256FallbackHex(text);
                }
                const buf = await window.crypto.subtle.digest('SHA-256', encoder.encode(text));
                const bytes = new Uint8Array(buf);
                let hex = '';
                for (let i = 0; i < bytes.length; i++) {
                    hex += bytes[i].toString(16).padStart(2, '0');
                }
                return hex;
            };

            const solveAltcha = async (challengeData) => {
                const start = performance.now();
                const max = Number(challengeData.maxnumber || 100000);
                const salt = String(challengeData.salt || '');
                const target = String(challengeData.challenge || '');

                for (let n = 0; n <= max; n++) {
                    const digest = await sha256Hex(`${salt}${n}`);
                    if (digest === target) {
                        return {
                            algorithm: challengeData.algorithm,
                            challenge: target,
                            number: n,
                            salt,
                            signature: challengeData.signature,
                            took: Math.round(performance.now() - start),
                        };
                    }
                    if (n > 0 && n % 1500 === 0) {
                        await new Promise((resolve) => setTimeout(resolve, 0));
                    }
                }
                return null;
            };

            let altchaExpiryTimer = null;

            const runVerification = async () => {
                if (state.verified || state.loading) return;
                state.loading = true;
                showAltchaError('');
                setBoxVisual();

                try {
                    const res = await fetch(`${config.challengeUrl}?t=${Date.now()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) throw new Error('Failed to fetch challenge');
                    const challengeData = await res.json();
                    const solution = await solveAltcha(challengeData);
                    if (!solution) throw new Error('Unable to solve verification challenge');

                    if (altchaInput) {
                        altchaInput.value = btoa(JSON.stringify(solution));
                    }
                    state.verified = true;
                    syncSubmitButton();

                    if (altchaExpiryTimer) {
                        clearTimeout(altchaExpiryTimer);
                    }
                    altchaExpiryTimer = setTimeout(() => {
                        state.verified = false;
                        if (altchaInput) altchaInput.value = '';
                        setBoxVisual();
                        syncSubmitButton();
                        showAltchaError('Verification expired after 5 minutes. Please check the box again to sign in.');
                    }, 285000);
                } catch {
                    showAltchaError('Verification failed. Please click the checkbox to try again.');
                    state.verified = false;
                    syncSubmitButton();
                } finally {
                    state.loading = false;
                    setBoxVisual();
                }
            };

            checkboxBtn?.addEventListener('click', runVerification);
        })();
    </script>
</body>
</html>
