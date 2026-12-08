<?php

namespace Tests\Feature;

use App\Enums\ThemePreset;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_save_theme_preset_and_mode_to_their_account(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
        ]);

        $this->actingAs($admin)
            ->postJson(route('preferences.theme.update'), [
                'theme_preset' => ThemePreset::Champagne->value,
                'theme_mode' => 'dark',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'theme_preset' => 'champagne',
                'theme_mode' => 'dark',
            ]);

        $admin->refresh();
        $this->assertSame('champagne', $admin->theme_preset);
        $this->assertSame('dark', $admin->theme_mode);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee("const serverPreset = 'champagne';", false)
            ->assertSee("const serverMode = 'dark';", false);
    }

    public function test_invalid_theme_preset_or_mode_is_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
        ]);

        $this->actingAs($admin)
            ->postJson(route('preferences.theme.update'), [
                'theme_preset' => 'neon-rainbow',
                'theme_mode' => 'midnight',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['theme_preset', 'theme_mode']);
    }

    public function test_guest_cannot_update_account_theme_preferences(): void
    {
        $this->postJson(route('preferences.theme.update'), [
            'theme_preset' => ThemePreset::Emerald->value,
            'theme_mode' => 'dark',
        ])->assertUnauthorized();
    }
}
