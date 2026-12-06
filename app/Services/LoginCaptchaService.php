<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoginCaptchaService
{
    public const CHALLENGE_SESSION_KEY = 'login_captcha_challenge';

    public const VERIFIED_TOKEN_SESSION_KEY = 'login_captcha_verified_token';

    public const VERIFIED_EXPIRES_SESSION_KEY = 'login_captcha_verified_expires_at';

    private const TTL_SECONDS = 600; // 10 minutes

    /**
     * Unambiguous street-scene categories modeled after standard 3x3 visual challenges.
     *
     * @var array<string, array{article: string, label: string}>
     */
    private const CATEGORIES = [
        'bus' => ['article' => 'a', 'label' => 'bus'],
        'traffic_light' => ['article' => 'a', 'label' => 'traffic light'],
        'bicycle' => ['article' => 'a', 'label' => 'bicycle'],
        'hydrant' => ['article' => 'a', 'label' => 'fire hydrant'],
        'crosswalk' => ['article' => 'a', 'label' => 'crosswalk'],
        'car' => ['article' => 'a', 'label' => 'car'],
    ];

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
     * Create and store a fresh server-signed 3x3 visual image-selection challenge in session.
     *
     * @return array{challenge_id: string, prompt_article: string, prompt_label: string, tiles: array<int, array{index: int, url: string}>}
     */
    public function createChallenge(Request $request, ?string $avoidCategory = null): array
    {
        $categoryKeys = array_keys(self::CATEGORIES);
        if ($avoidCategory !== null && count($categoryKeys) > 1) {
            $filtered = array_values(array_filter($categoryKeys, fn (string $k) => $k !== $avoidCategory));
            $targetCategory = $filtered[random_int(0, count($filtered) - 1)];
        } else {
            $targetCategory = $categoryKeys[random_int(0, count($categoryKeys) - 1)];
        }

        $distractorCategories = array_values(array_filter($categoryKeys, fn (string $k) => $k !== $targetCategory));
        $targetCount = random_int(3, 4);

        $targetVariants = [0, 1, 2, 3];
        shuffle($targetVariants);

        $tiles = [];
        for ($i = 0; $i < $targetCount; $i++) {
            $tiles[] = [
                'category' => $targetCategory,
                'variant' => $targetVariants[$i],
                'is_target' => true,
            ];
        }

        // Fill remaining tiles with varied distractors from other categories
        $distractorPool = [];
        foreach ($distractorCategories as $cat) {
            foreach ([0, 1, 2, 3] as $variant) {
                $distractorPool[] = ['category' => $cat, 'variant' => $variant];
            }
        }
        shuffle($distractorPool);

        $remaining = 9 - $targetCount;
        for ($i = 0; $i < $remaining; $i++) {
            $pick = $distractorPool[$i];
            $tiles[] = [
                'category' => $pick['category'],
                'variant' => $pick['variant'],
                'is_target' => false,
            ];
        }

        shuffle($tiles);

        $challengeId = Str::random(24);
        $storedTiles = [];
        $publicTiles = [];
        $targetIndices = [];

        foreach ($tiles as $index => $tile) {
            $tileToken = Str::random(28);
            $seed = random_int(1000, 999999);

            $storedTiles[$tileToken] = [
                'index' => $index,
                'category' => $tile['category'],
                'variant' => $tile['variant'],
                'is_target' => $tile['is_target'],
                'seed' => $seed,
            ];

            if ($tile['is_target']) {
                $targetIndices[] = $index;
            }

            $publicTiles[] = [
                'index' => $index,
                'url' => route('login.captcha.tile', ['token' => $tileToken]),
            ];
        }

        sort($targetIndices);

        $request->session()->put(self::CHALLENGE_SESSION_KEY, [
            'id' => $challengeId,
            'target_category' => $targetCategory,
            'target_indices' => $targetIndices,
            'tiles' => $storedTiles,
            'expires_at' => now()->timestamp + self::TTL_SECONDS,
        ]);

        // Issuing a new challenge clears any stale previously verified token
        $request->session()->forget([
            self::VERIFIED_TOKEN_SESSION_KEY,
            self::VERIFIED_EXPIRES_SESSION_KEY,
        ]);

        $meta = self::CATEGORIES[$targetCategory];

        return [
            'challenge_id' => $challengeId,
            'prompt_article' => $meta['article'],
            'prompt_label' => $meta['label'],
            'tiles' => $publicTiles,
        ];
    }

    /**
     * Render a single illustrated scene SVG for a session-bound opaque tile token.
     */
    public function renderTileByToken(Request $request, string $token): ?string
    {
        $challenge = $request->session()->get(self::CHALLENGE_SESSION_KEY);
        if (! is_array($challenge) || ($challenge['expires_at'] ?? 0) < now()->timestamp) {
            return null;
        }

        $tile = $challenge['tiles'][$token] ?? null;
        if (! is_array($tile)) {
            return null;
        }

        return $this->renderSceneSvg(
            (string) $tile['category'],
            (int) $tile['variant'],
            (int) ($tile['seed'] ?? 12345),
        );
    }

    /**
     * Validate the user's selected tile indices against the server-stored challenge.
     *
     * @param  array<int, mixed>  $selectedIndices
     * @return array{verified: bool, token?: string, message?: string, challenge?: array<string, mixed>}
     */
    public function verifyChallengeSelection(Request $request, string $challengeId, array $selectedIndices): array
    {
        $challenge = $request->session()->get(self::CHALLENGE_SESSION_KEY);
        $previousCategory = is_array($challenge) ? ($challenge['target_category'] ?? null) : null;

        if (
            ! is_array($challenge)
            || ($challenge['expires_at'] ?? 0) < now()->timestamp
            || ! hash_equals((string) ($challenge['id'] ?? ''), $challengeId)
        ) {
            return [
                'verified' => false,
                'message' => 'Challenge expired. Please try again.',
                'challenge' => $this->createChallenge($request, is_string($previousCategory) ? $previousCategory : null),
            ];
        }

        $normalized = array_values(array_unique(array_filter(
            array_map(static fn ($v) => is_numeric($v) ? (int) $v : -1, $selectedIndices),
            static fn (int $i) => $i >= 0 && $i <= 8,
        )));
        sort($normalized);

        $expected = array_values(array_map('intval', (array) ($challenge['target_indices'] ?? [])));
        sort($expected);

        if ($normalized === $expected && count($expected) > 0) {
            $verifiedToken = Str::random(40);
            $request->session()->forget(self::CHALLENGE_SESSION_KEY);
            $request->session()->put(self::VERIFIED_TOKEN_SESSION_KEY, $verifiedToken);
            $request->session()->put(self::VERIFIED_EXPIRES_SESSION_KEY, now()->timestamp + self::TTL_SECONDS);

            return [
                'verified' => true,
                'token' => $verifiedToken,
            ];
        }

        // Rotate immediately on wrong selection to prevent brute-force guessing
        return [
            'verified' => false,
            'message' => 'Please try again.',
            'challenge' => $this->createChallenge($request, is_string($previousCategory) ? $previousCategory : null),
        ];
    }

    /**
     * Consume a one-time session-verified token upon login submission.
     */
    public function consumeVerifiedToken(Request $request, string $submittedToken): bool
    {
        $expected = (string) $request->session()->pull(self::VERIFIED_TOKEN_SESSION_KEY, '');
        $expiresAt = (int) $request->session()->pull(self::VERIFIED_EXPIRES_SESSION_KEY, 0);
        $request->session()->forget(self::CHALLENGE_SESSION_KEY);

        if ($expected === '' || $submittedToken === '' || $expiresAt < now()->timestamp) {
            return false;
        }

        return hash_equals($expected, trim($submittedToken));
    }

    public function clearVerificationState(Request $request): void
    {
        $request->session()->forget([
            self::CHALLENGE_SESSION_KEY,
            self::VERIFIED_TOKEN_SESSION_KEY,
            self::VERIFIED_EXPIRES_SESSION_KEY,
        ]);
    }

    /**
     * Render a crisp 200x200 illustrated street-scene SVG tile with per-tile variation.
     */
    private function renderSceneSvg(string $category, int $variant, int $seed): string
    {
        $dx = ($seed % 11) - 5;
        $dy = (($seed >> 3) % 7) - 3;
        $cloudX = 25 + ($seed % 65);
        $cloudY = 22 + (($seed >> 4) % 20);
        $sunX = ($seed % 2 === 0) ? 168 : 34;

        $body = match ($category) {
            'bus' => $this->drawBusScene($variant, $dx, $dy, $cloudX, $cloudY, $sunX),
            'traffic_light' => $this->drawTrafficLightScene($variant, $dx, $dy, $cloudX, $cloudY),
            'bicycle' => $this->drawBicycleScene($variant, $dx, $dy, $cloudX, $cloudY),
            'hydrant' => $this->drawHydrantScene($variant, $dx, $dy, $cloudX, $cloudY),
            'crosswalk' => $this->drawCrosswalkScene($variant, $dx, $dy, $cloudX, $cloudY),
            default => $this->drawCarScene($variant, $dx, $dy, $cloudX, $cloudY, $sunX),
        };

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200" role="img" aria-label="Verification image tile">
    {$body}
</svg>
SVG;
    }

    private function drawBusScene(int $variant, int $dx, int $dy, int $cloudX, int $cloudY, int $sunX): string
    {
        $palettes = [
            0 => ['sky1' => '#87ceeb', 'sky2' => '#dbeafe', 'body' => '#f59e0b', 'stripe' => '#b45309', 'roof' => '#fbbf24'],
            1 => ['sky1' => '#7dd3fc', 'sky2' => '#e0f2fe', 'body' => '#f8fafc', 'stripe' => '#0284c7', 'roof' => '#e2e8f0'],
            2 => ['sky1' => '#93c5fd', 'sky2' => '#eff6ff', 'body' => '#2563eb', 'stripe' => '#1e40af', 'roof' => '#60a5fa'],
            3 => ['sky1' => '#bae6fd', 'sky2' => '#fef3c7', 'body' => '#dc2626', 'stripe' => '#991b1b', 'roof' => '#ef4444'],
        ];
        $p = $palettes[$variant % 4];
        $flip = ($variant % 2 === 1) ? 'translate(200,0) scale(-1,1)' : '';

        return <<<SVG
    <defs>
        <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="{$p['sky1']}"/>
            <stop offset="100%" stop-color="{$p['sky2']}"/>
        </linearGradient>
    </defs>
    <rect width="200" height="128" fill="url(#sky)"/>
    <circle cx="{$sunX}" cy="28" r="14" fill="#fef08a" opacity="0.85"/>
    <g fill="#ffffff" opacity="0.85">
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="20" ry="8"/>
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="12" ry="10" transform="translate(10,-4)"/>
    </g>
    <rect x="0" y="96" width="200" height="32" fill="#86efac" opacity="0.55"/>
    <rect x="14" y="68" width="28" height="40" fill="#94a3b8" opacity="0.45"/>
    <rect x="150" y="60" width="34" height="48" fill="#64748b" opacity="0.4"/>
    <rect x="0" y="124" width="200" height="76" fill="#475569"/>
    <rect x="0" y="124" width="200" height="5" fill="#cbd5e1"/>
    <line x1="8" y1="168" x2="46" y2="168" stroke="#facc15" stroke-width="4" stroke-dasharray="22 16"/>
    <line x1="78" y1="168" x2="194" y2="168" stroke="#facc15" stroke-width="4" stroke-dasharray="22 16"/>
    <g transform="{$flip} translate({$dx}, {$dy})">
        <ellipse cx="102" cy="154" rx="74" ry="8" fill="#1e293b" opacity="0.45"/>
        <rect x="20" y="66" width="162" height="76" rx="12" fill="{$p['body']}" stroke="#1e293b" stroke-width="2.5"/>
        <rect x="24" y="62" width="152" height="10" rx="5" fill="{$p['roof']}"/>
        <rect x="20" y="114" width="162" height="11" fill="{$p['stripe']}"/>
        <rect x="30" y="76" width="24" height="28" rx="3" fill="#1e3a5f" stroke="#0f172a" stroke-width="1.5"/>
        <rect x="60" y="76" width="24" height="28" rx="3" fill="#1e3a5f" stroke="#0f172a" stroke-width="1.5"/>
        <rect x="90" y="76" width="24" height="28" rx="3" fill="#1e3a5f" stroke="#0f172a" stroke-width="1.5"/>
        <rect x="120" y="76" width="22" height="28" rx="3" fill="#1e3a5f" stroke="#0f172a" stroke-width="1.5"/>
        <path d="M148 76 H172 Q178 76 179 84 L181 104 H148 Z" fill="#38bdf8" stroke="#0f172a" stroke-width="1.5"/>
        <rect x="150" y="68" width="24" height="6" rx="2" fill="#0f172a"/>
        <rect x="174" y="124" width="8" height="8" rx="2" fill="#fef08a"/>
        <rect x="20" y="124" width="6" height="8" rx="1" fill="#ef4444"/>
        <circle cx="54" cy="143" r="15" fill="#111827" stroke="#334155" stroke-width="3"/>
        <circle cx="54" cy="143" r="6" fill="#cbd5e1"/>
        <circle cx="146" cy="143" r="15" fill="#111827" stroke="#334155" stroke-width="3"/>
        <circle cx="146" cy="143" r="6" fill="#cbd5e1"/>
    </g>
SVG;
    }

    private function drawTrafficLightScene(int $variant, int $dx, int $dy, int $cloudX, int $cloudY): string
    {
        $skies = [
            0 => ['#60a5fa', '#e0f2fe', '#ef4444', '#475569', '#475569'],
            1 => ['#7dd3fc', '#f0f9ff', '#475569', '#f59e0b', '#475569'],
            2 => ['#3b82f6', '#fde68a', '#475569', '#475569', '#22c55e'],
            3 => ['#93c5fd', '#dbeafe', '#ef4444', '#475569', '#22c55e'],
        ];
        [$sky1, $sky2, $red, $amber, $green] = $skies[$variant % 4];
        $overhead = ($variant === 1);

        $poleMarkup = $overhead
            ? '<rect x="0" y="42" width="200" height="9" fill="#475569"/><rect x="94" y="48" width="12" height="16" fill="#334155"/>'
            : '<rect x="93" y="138" width="14" height="64" fill="#475569" stroke="#1e293b" stroke-width="2"/><rect x="82" y="190" width="36" height="10" rx="2" fill="#334155"/>';

        return <<<SVG
    <defs>
        <linearGradient id="tlsky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="{$sky1}"/>
            <stop offset="100%" stop-color="{$sky2}"/>
        </linearGradient>
    </defs>
    <rect width="200" height="200" fill="url(#tlsky)"/>
    <g fill="#ffffff" opacity="0.8">
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="22" ry="8"/>
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="12" ry="10" transform="translate(12,-4)"/>
    </g>
    <rect x="0" y="150" width="200" height="50" fill="#94a3b8" opacity="0.45"/>
    <rect x="12" y="110" width="42" height="90" fill="#64748b" opacity="0.35"/>
    <rect x="148" y="98" width="44" height="102" fill="#475569" opacity="0.35"/>
    <g transform="translate({$dx}, {$dy})">
        {$poleMarkup}
        <rect x="68" y="24" width="64" height="122" rx="14" fill="#1e293b" stroke="#0f172a" stroke-width="3"/>
        <path d="M68 42 L55 50 L68 54 Z M132 42 L145 50 L132 54 Z" fill="#0f172a"/>
        <path d="M68 74 L55 82 L68 86 Z M132 74 L145 82 L132 86 Z" fill="#0f172a"/>
        <path d="M68 106 L55 114 L68 118 Z M132 106 L145 114 L132 118 Z" fill="#0f172a"/>
        <circle cx="100" cy="51" r="14" fill="{$red}" stroke="#0f172a" stroke-width="2.5"/>
        <circle cx="100" cy="85" r="14" fill="{$amber}" stroke="#0f172a" stroke-width="2.5"/>
        <circle cx="100" cy="119" r="14" fill="{$green}" stroke="#0f172a" stroke-width="2.5"/>
        <circle cx="95" cy="46" r="4" fill="#ffffff" opacity="0.45"/>
        <circle cx="95" cy="80" r="4" fill="#ffffff" opacity="0.45"/>
        <circle cx="95" cy="114" r="4" fill="#ffffff" opacity="0.45"/>
    </g>
SVG;
    }

    private function drawBicycleScene(int $variant, int $dx, int $dy, int $cloudX, int $cloudY): string
    {
        $frames = [
            0 => ['#0284c7', '#bbf7d0', '#e2e8f0'],
            1 => ['#dc2626', '#cbd5e1', '#64748b'],
            2 => ['#059669', '#dcfce7', '#d6d3d1'],
            3 => ['#ea580c', '#fed7aa', '#94a3b8'],
        ];
        [$frame, $bgMid, $ground] = $frames[$variant % 4];
        $flip = ($variant % 2 === 1) ? 'translate(200,0) scale(-1,1)' : '';

        return <<<SVG
    <rect width="200" height="118" fill="#bae6fd"/>
    <g fill="#ffffff" opacity="0.85">
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="19" ry="7"/>
    </g>
    <rect x="0" y="92" width="200" height="44" fill="{$bgMid}"/>
    <rect x="0" y="134" width="200" height="66" fill="{$ground}"/>
    <line x1="0" y1="134" x2="200" y2="134" stroke="#64748b" stroke-width="2"/>
    <g transform="{$flip} translate({$dx}, {$dy})">
        <ellipse cx="100" cy="166" rx="68" ry="7" fill="#334155" opacity="0.3"/>
        <circle cx="54" cy="136" r="28" fill="none" stroke="#1e293b" stroke-width="6"/>
        <circle cx="54" cy="136" r="22" fill="none" stroke="#94a3b8" stroke-width="1.5"/>
        <line x1="54" y1="112" x2="54" y2="160" stroke="#94a3b8" stroke-width="1.5"/>
        <line x1="30" y1="136" x2="78" y2="136" stroke="#94a3b8" stroke-width="1.5"/>
        <circle cx="148" cy="136" r="28" fill="none" stroke="#1e293b" stroke-width="6"/>
        <circle cx="148" cy="136" r="22" fill="none" stroke="#94a3b8" stroke-width="1.5"/>
        <line x1="148" y1="112" x2="148" y2="160" stroke="#94a3b8" stroke-width="1.5"/>
        <line x1="124" y1="136" x2="172" y2="136" stroke="#94a3b8" stroke-width="1.5"/>
        <path d="M54 136 L94 136 L128 96 L78 96 Z" fill="none" stroke="{$frame}" stroke-width="6" stroke-linejoin="round"/>
        <line x1="94" y1="136" x2="76" y2="82" stroke="{$frame}" stroke-width="6" stroke-linecap="round"/>
        <line x1="148" y1="136" x2="124" y2="78" stroke="{$frame}" stroke-width="6" stroke-linecap="round"/>
        <line x1="64" y1="82" x2="88" y2="82" stroke="#0f172a" stroke-width="6" stroke-linecap="round"/>
        <path d="M114 78 H134 Q142 78 140 88" fill="none" stroke="#0f172a" stroke-width="5" stroke-linecap="round"/>
        <circle cx="94" cy="136" r="8" fill="#334155"/>
        <circle cx="54" cy="136" r="4" fill="#334155"/>
        <circle cx="148" cy="136" r="4" fill="#334155"/>
    </g>
SVG;
    }

    private function drawHydrantScene(int $variant, int $dx, int $dy, int $cloudX, int $cloudY): string
    {
        $palettes = [
            0 => ['#dc2626', '#991b1b', '#e2e8f0', '#64748b'],
            1 => ['#ef4444', '#b91c1c', '#facc15', '#475569'],
            2 => ['#b91c1c', '#7f1d1d', '#cbd5e1', '#64748b'],
            3 => ['#eab308', '#a16207', '#fef08a', '#57534e'],
        ];
        [$main, $dark, $cap, $road] = $palettes[$variant % 4];

        return <<<SVG
    <rect width="200" height="110" fill="#bae6fd"/>
    <g fill="#ffffff" opacity="0.8">
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="18" ry="7"/>
    </g>
    <rect x="0" y="96" width="200" height="44" fill="#bbf7d0"/>
    <rect x="0" y="132" width="200" height="40" fill="#cbd5e1"/>
    <rect x="0" y="170" width="200" height="30" fill="{$road}"/>
    <line x1="0" y1="170" x2="200" y2="170" stroke="#94a3b8" stroke-width="3"/>
    <g transform="translate({$dx}, {$dy})">
        <ellipse cx="100" cy="166" rx="36" ry="7" fill="#1e293b" opacity="0.35"/>
        <rect x="68" y="152" width="64" height="14" rx="4" fill="{$dark}" stroke="#1e293b" stroke-width="2.5"/>
        <rect x="76" y="76" width="48" height="78" rx="6" fill="{$main}" stroke="#1e293b" stroke-width="2.5"/>
        <rect x="69" y="68" width="62" height="12" rx="4" fill="{$dark}" stroke="#1e293b" stroke-width="2.5"/>
        <path d="M76 68 Q100 34 124 68 Z" fill="{$cap}" stroke="#1e293b" stroke-width="2.5"/>
        <rect x="93" y="34" width="14" height="12" rx="3" fill="{$dark}" stroke="#1e293b" stroke-width="2"/>
        <rect x="56" y="92" width="20" height="18" rx="4" fill="{$dark}" stroke="#1e293b" stroke-width="2.5"/>
        <rect x="124" y="92" width="20" height="18" rx="4" fill="{$dark}" stroke="#1e293b" stroke-width="2.5"/>
        <circle cx="100" cy="112" r="14" fill="{$cap}" stroke="#1e293b" stroke-width="2.5"/>
        <circle cx="100" cy="112" r="6" fill="{$dark}"/>
    </g>
SVG;
    }

    private function drawCrosswalkScene(int $variant, int $dx, int $dy, int $cloudX, int $cloudY): string
    {
        $asphalts = ['#334155', '#3f3f46', '#1e293b', '#475569'];
        $asphalt = $asphalts[$variant % 4];
        $curb = ($variant % 2 === 0) ? '#facc15' : '#cbd5e1';

        return <<<SVG
    <rect width="200" height="72" fill="#93c5fd"/>
    <g fill="#ffffff" opacity="0.8">
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="18" ry="7"/>
    </g>
    <rect x="0" y="54" width="200" height="22" fill="#86efac"/>
    <polygon points="0,76 200,76 200,200 0,200" fill="{$asphalt}"/>
    <polygon points="0,76 34,76 14,200 0,200" fill="#cbd5e1"/>
    <polygon points="166,76 200,76 200,200 186,200" fill="#cbd5e1"/>
    <line x1="34" y1="76" x2="14" y2="200" stroke="{$curb}" stroke-width="4"/>
    <line x1="166" y1="76" x2="186" y2="200" stroke="{$curb}" stroke-width="4"/>
    <g transform="translate({$dx}, {$dy})" fill="#f8fafc">
        <polygon points="36,104 56,104 42,178 18,178"/>
        <polygon points="68,104 90,104 82,178 58,178"/>
        <polygon points="102,104 124,104 126,178 100,178"/>
        <polygon points="136,104 158,104 170,178 144,178"/>
        <rect x="34" y="88" width="132" height="7" rx="2" opacity="0.9"/>
    </g>
SVG;
    }

    private function drawCarScene(int $variant, int $dx, int $dy, int $cloudX, int $cloudY, int $sunX): string
    {
        $palettes = [
            0 => ['#dc2626', '#991b1b', '#bae6fd'],
            1 => ['#2563eb', '#1e40af', '#dbeafe'],
            2 => ['#e2e8f0', '#64748b', '#7dd3fc'],
            3 => ['#334155', '#0f172a', '#93c5fd'],
        ];
        [$body, $dark, $sky] = $palettes[$variant % 4];
        $flip = ($variant % 2 === 1) ? 'translate(200,0) scale(-1,1)' : '';

        return <<<SVG
    <rect width="200" height="122" fill="{$sky}"/>
    <circle cx="{$sunX}" cy="26" r="12" fill="#fef08a" opacity="0.8"/>
    <g fill="#ffffff" opacity="0.85">
        <ellipse cx="{$cloudX}" cy="{$cloudY}" rx="18" ry="7"/>
    </g>
    <path d="M0 122 Q50 88 105 114 T200 104 L200 126 L0 126 Z" fill="#86efac"/>
    <rect x="0" y="124" width="200" height="76" fill="#475569"/>
    <line x1="12" y1="168" x2="188" y2="168" stroke="#f8fafc" stroke-width="3" stroke-dasharray="18 16" opacity="0.75"/>
    <g transform="{$flip} translate({$dx}, {$dy})">
        <ellipse cx="100" cy="154" rx="64" ry="7" fill="#1e293b" opacity="0.4"/>
        <path d="M30 142 L34 118 Q36 112 46 111 L68 108 L86 84 Q92 78 104 78 H130 Q140 78 148 88 L162 110 L174 114 Q180 116 180 124 V142 Z"
              fill="{$body}" stroke="#1e293b" stroke-width="2.5" stroke-linejoin="round"/>
        <path d="M74 108 L90 86 H112 V108 Z" fill="#38bdf8" stroke="#1e293b" stroke-width="1.8"/>
        <path d="M117 86 H131 Q137 86 142 93 L152 108 H117 Z" fill="#38bdf8" stroke="#1e293b" stroke-width="1.8"/>
        <line x1="34" y1="126" x2="176" y2="126" stroke="{$dark}" stroke-width="2.5"/>
        <rect x="171" y="120" width="9" height="8" rx="2" fill="#fef08a"/>
        <rect x="30" y="120" width="6" height="8" rx="1" fill="#f87171"/>
        <circle cx="64" cy="144" r="15" fill="#111827" stroke="#334155" stroke-width="3"/>
        <circle cx="64" cy="144" r="6" fill="#cbd5e1"/>
        <circle cx="144" cy="144" r="15" fill="#111827" stroke="#334155" stroke-width="3"/>
        <circle cx="144" cy="144" r="6" fill="#cbd5e1"/>
    </g>
SVG;
    }
}
