<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LoginCaptchaService
{
    public const ALTCHA_ALGORITHM = 'SHA-256';

    private const TTL_SECONDS = 300; // 5 minutes

    public function isEnabled(): bool
    {
        return (bool) config('services.captcha.enabled', true);
    }

    public function isGoogleRecaptchaConfigured(): bool
    {
        return trim((string) config('services.recaptcha.site_key', '')) !== ''
            && trim((string) config('services.recaptcha.secret_key', '')) !== '';
    }

    public function googleSiteKey(): string
    {
        return trim((string) config('services.recaptcha.site_key', ''));
    }

    /**
     * Verify a Google reCAPTCHA v2 token against Google's siteverify API.
     */
    public function verifyGoogleRecaptcha(string $responseToken, ?string $ip = null): bool
    {
        $secret = trim((string) config('services.recaptcha.secret_key', ''));
        $token = trim($responseToken);

        if ($secret === '' || $token === '') {
            return false;
        }

        $verifyUrl = (string) config('services.recaptcha.verify_url', 'https://www.google.com/recaptcha/api/siteverify');

        try {
            $payload = [
                'secret' => $secret,
                'response' => $token,
            ];
            if ($ip !== null && $ip !== '') {
                $payload['remoteip'] = $ip;
            }

            $response = Http::asForm()
                ->timeout(5)
                ->post($verifyUrl, $payload);

            if (! $response->successful()) {
                return false;
            }

            return (bool) $response->json('success', false);
        } catch (\Throwable $e) {
            Log::warning('Google reCAPTCHA verification request failed: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Issue an ALTCHA v1 SHA-256 Proof-of-Work challenge signed with the server HMAC key.
     *
     * @return array{algorithm: string, challenge: string, maxnumber: int, salt: string, signature: string}
     */
    public function createAltchaChallenge(?int $maxNumberOverride = null): array
    {
        $configuredMax = $maxNumberOverride ?? (int) config('services.altcha.max_number', 100000);
        $maxNumber = max(10, min(1000000, $configuredMax));

        $expiresAt = now()->timestamp + self::TTL_SECONDS;
        $salt = bin2hex(random_bytes(12)).'?expires='.$expiresAt;
        $secretNumber = random_int(0, $maxNumber);

        $challenge = hash('sha256', $salt.$secretNumber);
        $signature = hash_hmac('sha256', $challenge, $this->hmacKey());

        return [
            'algorithm' => self::ALTCHA_ALGORITHM,
            'challenge' => $challenge,
            'maxnumber' => $maxNumber,
            'salt' => $salt,
            'signature' => $signature,
        ];
    }

    /**
     * Verify a base64-encoded JSON ALTCHA payload and atomically mark its signature as consumed (one-time use).
     */
    public function verifyAltchaPayload(string $encodedPayload): bool
    {
        $trimmed = trim($encodedPayload);
        if ($trimmed === '' || strlen($trimmed) > 2048) {
            return false;
        }

        $decodedJson = base64_decode($trimmed, true);
        if (! is_string($decodedJson) || $decodedJson === '') {
            return false;
        }

        try {
            $payload = json_decode($decodedJson, true, 8, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return false;
        }

        if (! is_array($payload)) {
            return false;
        }

        $algorithm = $payload['algorithm'] ?? null;
        $challenge = $payload['challenge'] ?? null;
        $salt = $payload['salt'] ?? null;
        $signature = $payload['signature'] ?? null;
        $number = $payload['number'] ?? null;

        if (
            $algorithm !== self::ALTCHA_ALGORITHM
            || ! is_string($challenge) || $challenge === ''
            || ! is_string($salt) || $salt === ''
            || ! is_string($signature) || $signature === ''
            || ! is_int($number) || $number < 0
        ) {
            return false;
        }

        $expiresAt = $this->extractExpiresTimestamp($salt);
        $nowTs = now()->timestamp;
        if ($expiresAt === null || $expiresAt < $nowTs || $expiresAt > ($nowTs + self::TTL_SECONDS + 60)) {
            return false;
        }

        $expectedChallenge = hash('sha256', $salt.$number);
        if (! hash_equals($expectedChallenge, $challenge)) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $challenge, $this->hmacKey());
        if (! hash_equals($expectedSignature, $signature)) {
            return false;
        }

        // Single-use replay guard: reject if this solved signature has already been redeemed
        $cacheTtl = max(60, ($expiresAt - $nowTs) + 60);

        return Cache::add('altcha:consumed:'.$signature, 1, $cacheTtl);
    }

    private function extractExpiresTimestamp(string $salt): ?int
    {
        $query = parse_url($salt, PHP_URL_QUERY);
        if (! is_string($query) || $query === '') {
            return null;
        }

        parse_str($query, $params);
        $raw = $params['expires'] ?? null;

        if (! is_string($raw) || ! ctype_digit($raw)) {
            return null;
        }

        return (int) $raw;
    }

    private function hmacKey(): string
    {
        $configured = trim((string) config('services.altcha.hmac_key', ''));
        if ($configured !== '') {
            return $configured;
        }

        return hash_hmac('sha256', 'rally-altcha-v1', (string) config('app.key', 'rally-fallback-key'));
    }
}
