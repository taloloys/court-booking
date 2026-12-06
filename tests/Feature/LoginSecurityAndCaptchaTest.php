<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\LoginCaptchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginSecurityAndCaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_self_hosted_altcha_and_enforces_one_time_proof_of_work(): void
    {
        config()->set('services.captcha.enabled', true);
        config()->set('services.altcha.max_number', 500);
        config()->set('services.recaptcha.site_key', '');
        config()->set('services.recaptcha.secret_key', '');

        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create([
            'email' => 'altcha-owner@test.ph',
            'password' => 'StrongPass!123',
        ]);

        // 1. Login page renders the ALTCHA "I'm not a robot" widget (no static 3x3 image modal)
        $this->get('/login')
            ->assertOk()
            ->assertSee("I'm not a robot", false)
            ->assertSee('ALTCHA')
            ->assertDontSee('Select all images with');

        // 2. Submitting login without an ALTCHA payload fails
        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');

        $this->assertGuest();

        // 3. Requesting an ALTCHA challenge returns signed SHA-256 PoW parameters
        $challenge = $this->getJson(route('login.captcha.challenge'))
            ->assertOk()
            ->assertJsonStructure([
                'algorithm',
                'challenge',
                'maxnumber',
                'salt',
                'signature',
            ])
            ->json();

        $this->assertSame('SHA-256', $challenge['algorithm']);

        // 4. Tampered / wrong-number payload is rejected
        $wrongPayload = base64_encode(json_encode([
            'algorithm' => $challenge['algorithm'],
            'challenge' => $challenge['challenge'],
            'number' => 9999999,
            'salt' => $challenge['salt'],
            'signature' => $challenge['signature'],
        ], JSON_THROW_ON_ERROR));

        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'altcha' => $wrongPayload,
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');

        $this->assertGuest();

        // 5. Solving the SHA-256 Proof-of-Work challenge allows login
        $solvedPayload = $this->solveAltchaChallenge($challenge);

        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'altcha' => $solvedPayload,
            ])
            ->assertRedirect('/owner');

        $this->assertAuthenticatedAs($owner);

        // 6. Replaying the exact same ALTCHA payload after logout fails (single-use consumption)
        $this->post('/logout');
        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'altcha' => $solvedPayload,
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');

        $this->assertGuest();
    }

    public function test_expired_and_forged_altcha_payloads_are_rejected(): void
    {
        config()->set('services.captcha.enabled', true);
        config()->set('services.altcha.max_number', 50);
        config()->set('services.recaptcha.site_key', '');
        config()->set('services.recaptcha.secret_key', '');

        $service = app(LoginCaptchaService::class);
        $challenge = $service->createAltchaChallenge(50);
        $solvedPayload = $this->solveAltchaChallenge($challenge);

        // Forged signature fails
        $decoded = json_decode((string) base64_decode($solvedPayload, true), true);
        $decoded['signature'] = str_repeat('a', 64);
        $forged = base64_encode(json_encode($decoded, JSON_THROW_ON_ERROR));
        $this->assertFalse($service->verifyAltchaPayload($forged));

        // Expired challenge fails after TTL passes
        $this->travel(6)->minutes();
        $this->assertFalse($service->verifyAltchaPayload($solvedPayload));
    }

    public function test_optional_google_recaptcha_v2_verifies_when_configured(): void
    {
        config()->set('services.captcha.enabled', true);
        config()->set('services.recaptcha.site_key', 'google-site-key');
        config()->set('services.recaptcha.secret_key', 'google-secret-key');

        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create([
            'email' => 'google-owner@test.ph',
            'password' => 'StrongPass!123',
        ]);

        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::sequence()
                ->push(['success' => false], 200)
                ->push(['success' => true], 200),
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'g-recaptcha-response' => 'invalid-google-token',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');

        $this->assertGuest();

        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'g-recaptcha-response' => 'valid-google-token',
            ])
            ->assertRedirect('/owner');

        $this->assertAuthenticatedAs($owner);
    }

    public function test_google_recaptcha_mode_blocks_altcha_endpoint_and_downgrade_bypass(): void
    {
        config()->set('services.captcha.enabled', true);
        config()->set('services.altcha.max_number', 50);
        config()->set('services.recaptcha.site_key', 'google-site-key');
        config()->set('services.recaptcha.secret_key', 'google-secret-key');

        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create([
            'email' => 'no-downgrade@test.ph',
            'password' => 'StrongPass!123',
        ]);

        // ALTCHA challenge endpoint must return 404 when Google reCAPTCHA is configured
        $this->getJson(route('login.captcha.challenge'))->assertNotFound();

        // Submitting a valid ALTCHA payload without g-recaptcha-response cannot bypass Google reCAPTCHA
        $challenge = app(LoginCaptchaService::class)->createAltchaChallenge(50);
        $solvedAltcha = $this->solveAltchaChallenge($challenge);

        $this->from('/login')->post('/login', [
            'email' => $owner->email,
            'password' => 'StrongPass!123',
            'altcha' => $solvedAltcha,
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');

        $this->assertGuest();
    }

    public function test_honeypot_field_blocks_automated_bots_even_with_valid_credentials(): void
    {
        config()->set('services.captcha.enabled', false);

        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create([
            'email' => 'honeypot-owner@test.ph',
            'password' => 'StrongPass!123',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'website_hp' => 'https://spam-bot.example',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');

        $this->assertGuest();
    }

    public function test_ip_wide_rate_limit_blocks_credential_stuffing_across_multiple_emails(): void
    {
        config()->set('services.captcha.enabled', false);

        $business = Business::factory()->create();
        $realOwner = User::factory()->businessOwner($business)->create([
            'email' => 'real-owner@test.ph',
            'password' => 'StrongPass!123',
        ]);

        for ($i = 1; $i <= 15; $i++) {
            $this->from('/login')
                ->post('/login', [
                    'email' => "spray-{$i}@example.com",
                    'password' => 'wrong-pass',
                ])
                ->assertRedirect('/login');
        }

        $this->from('/login')
            ->post('/login', [
                'email' => $realOwner->email,
                'password' => 'StrongPass!123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * @param  array{algorithm: string, challenge: string, maxnumber: int, salt: string, signature: string}  $challenge
     */
    private function solveAltchaChallenge(array $challenge): string
    {
        for ($n = 0; $n <= (int) $challenge['maxnumber']; $n++) {
            if (hash('sha256', $challenge['salt'].$n) === $challenge['challenge']) {
                return base64_encode(json_encode([
                    'algorithm' => $challenge['algorithm'],
                    'challenge' => $challenge['challenge'],
                    'number' => $n,
                    'salt' => $challenge['salt'],
                    'signature' => $challenge['signature'],
                    'took' => 1,
                ], JSON_THROW_ON_ERROR));
            }
        }

        $this->fail('Failed to solve ALTCHA challenge within maxnumber.');
    }
}
