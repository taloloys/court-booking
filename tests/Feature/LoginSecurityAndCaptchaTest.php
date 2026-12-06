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

    public function test_login_page_renders_pos_style_3x3_visual_captcha_and_enforces_one_time_verification(): void
    {
        config()->set('services.captcha.enabled', true);
        config()->set('services.recaptcha.site_key', '');
        config()->set('services.recaptcha.secret_key', '');

        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create([
            'email' => 'pos-captcha-owner@test.ph',
            'password' => 'StrongPass!123',
        ]);

        // 1. Login page renders the "I'm not a robot" checkbox & 3x3 modal
        $this->get('/login')
            ->assertOk()
            ->assertSee("I'm not a robot", false)
            ->assertSee('Select all images with');

        // 2. Submitting login without completing verification fails
        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');

        $this->assertGuest();

        // 3. Requesting a 3x3 challenge returns 9 opaque tile URLs and stores target indices server-side only
        $challengeRes = $this->getJson(route('login.captcha.challenge'))
            ->assertOk()
            ->assertJsonStructure([
                'challenge_id',
                'prompt_article',
                'prompt_label',
                'tiles' => [['index', 'url']],
            ]);

        $challengeData = $challengeRes->json();
        $this->assertCount(9, $challengeData['tiles']);
        $this->assertArrayNotHasKey('target_indices', $challengeData);

        // 4. Streaming a valid session-bound tile returns SVG; unknown token returns 404
        $firstTileUrl = (string) $challengeData['tiles'][0]['url'];
        $this->get($firstTileUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('<svg', false);

        $this->get(route('login.captcha.tile', ['token' => 'nonexistent-tile-token']))
            ->assertNotFound();

        // 5. Wrong selection fails with 422 and immediately rotates to a fresh challenge_id
        $stored = session(LoginCaptchaService::CHALLENGE_SESSION_KEY);
        $wrongIndices = array_values(array_diff(range(0, 8), $stored['target_indices']));

        $wrongRes = $this->postJson(route('login.captcha.verify'), [
            'challenge_id' => $challengeData['challenge_id'],
            'selected' => [$wrongIndices[0]],
        ])->assertStatus(422)
            ->assertJson(['verified' => false]);

        $rotatedChallengeId = (string) $wrongRes->json('challenge.challenge_id');
        $this->assertNotSame($challengeData['challenge_id'], $rotatedChallengeId);

        // 6. Solving the rotated challenge issues a one-time verified token
        $rotatedStored = session(LoginCaptchaService::CHALLENGE_SESSION_KEY);
        $verifyRes = $this->postJson(route('login.captcha.verify'), [
            'challenge_id' => $rotatedChallengeId,
            'selected' => $rotatedStored['target_indices'],
        ])->assertOk()
            ->assertJson(['verified' => true]);

        $verifiedToken = (string) $verifyRes->json('token');
        $this->assertNotSame('', $verifiedToken);

        // 7. Logging in with the verified token succeeds
        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'captcha_token' => $verifiedToken,
            ])
            ->assertRedirect('/owner');

        $this->assertAuthenticatedAs($owner);

        // 8. Replaying the same one-time token after logout fails
        $this->post('/logout');
        $this->from('/login')
            ->post('/login', [
                'email' => $owner->email,
                'password' => 'StrongPass!123',
                'captcha_token' => $verifiedToken,
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('captcha_verification');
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
}
