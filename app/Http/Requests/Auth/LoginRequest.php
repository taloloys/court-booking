<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\LoginCaptchaService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public const MAX_ACCOUNT_ATTEMPTS = 5;

    public const MAX_IP_ATTEMPTS = 15;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'website_hp' => ['nullable', 'string', 'max:255'],
            'altcha' => ['nullable', 'string', 'max:2048'],
            'g-recaptcha-response' => ['nullable', 'string', 'max:4096'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $captchaService = app(LoginCaptchaService::class);

        // 1. Silent bot honeypot trap
        if (trim((string) $this->input('website_hp', '')) !== '') {
            RateLimiter::hit($this->ipThrottleKey(), 300);

            throw ValidationException::withMessages([
                'captcha_verification' => 'Human verification failed. Please try again.',
            ]);
        }

        // 2. Dual rate limiting (per account+IP and per IP)
        $this->ensureIsNotRateLimited();

        // 3. Verify "I'm not a robot" (Google reCAPTCHA v2 if configured, or self-hosted ALTCHA Proof-of-Work)
        if ($captchaService->isEnabled()) {
            $humanVerified = false;
            $googleResponse = trim((string) $this->input('g-recaptcha-response', ''));
            $altchaPayload = trim((string) $this->input('altcha', ''));

            if ($captchaService->isGoogleRecaptchaConfigured()) {
                $humanVerified = $googleResponse !== ''
                    && $captchaService->verifyGoogleRecaptcha($googleResponse, $this->ip());
            } elseif ($altchaPayload !== '') {
                $humanVerified = $captchaService->verifyAltchaPayload($altchaPayload);
            }

            if (! $humanVerified) {
                RateLimiter::hit($this->ipThrottleKey(), 300);

                throw ValidationException::withMessages([
                    'captcha_verification' => 'Please complete the "I\'m not a robot" verification before signing in.',
                ]);
            }
        }

        if (! Auth::once($this->only('email', 'password'))) {
            RateLimiter::hit($this->throttleKey(), 60);
            RateLimiter::hit($this->ipThrottleKey(), 300);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        /** @var User|null $authenticated */
        $authenticated = Auth::user();
        if (! $authenticated instanceof User || ! $authenticated->isActive()) {
            Auth::guard('web')->logout();
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Contact your Business Owner or Super Admin.',
            ]);
        }

        Auth::login($authenticated, $this->boolean('remember'));
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (RateLimiter::tooManyAttempts($this->ipThrottleKey(), self::MAX_IP_ATTEMPTS)) {
            event(new Lockout($this));

            $seconds = RateLimiter::availableIn($this->ipThrottleKey());
            session()->flash('lockout_seconds', $seconds);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => (int) ceil($seconds / 60),
                ]),
            ]);
        }

        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ACCOUNT_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        session()->flash('lockout_seconds', $seconds);

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->string('email')).'|'.$this->ip());
    }

    public function ipThrottleKey(): string
    {
        return 'login:ip:'.($this->ip() ?? 'unknown');
    }
}
