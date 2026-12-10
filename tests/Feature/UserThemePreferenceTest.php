<?php

namespace Tests\Feature;

use App\Enums\ThemePreset;
use App\Enums\UserRole;
use App\Livewire\Owner\OwnerSettings;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

    public function test_business_owner_theme_syncs_to_public_storefront_for_all_guests_while_main_landing_stays_plum(): void
    {
        $business = Business::factory()->create([
            'name' => 'Atelier Glow Salon & Spa',
            'slug' => 'atelier-glow-theme-test',
        ]);
        BookableUnit::factory()->for($business)->create(['name' => 'Styling Chair 1', 'rate' => 450]);
        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business)->create();

        // 1. Business Owner changes theme from floating drawer -> syncs to business storefront
        $this->actingAs($owner)
            ->postJson(route('preferences.theme.update'), [
                'theme_preset' => ThemePreset::Champagne->value,
            ])
            ->assertOk();

        $this->assertSame('champagne', $business->fresh()->theme_preset);

        // 2. Business Staff changing personal theme does NOT overwrite business storefront theme
        $this->actingAs($staff)
            ->postJson(route('preferences.theme.update'), [
                'theme_preset' => ThemePreset::Emerald->value,
            ])
            ->assertOk();

        $this->assertSame('emerald', $staff->fresh()->theme_preset);
        $this->assertSame('champagne', $business->fresh()->theme_preset);

        // 3. Unauthenticated guest visiting /b/{slug} gets the business's chosen palette
        auth()->logout();
        $this->get(route('businesses.show', ['business' => $business->slug]))
            ->assertOk()
            ->assertSee("const businessPreset = 'champagne';", false);

        // 4. Main landing page / defaults to plum (not affected by business owner theme)
        $this->get(route('businesses.index'))
            ->assertOk()
            ->assertSee('const isLandingPage = true;', false)
            ->assertSee("const publicLandingPreset = 'plum';", false);

        // 5. Business Owner updating theme via /owner/settings also updates public storefront
        $this->actingAs($owner);
        Livewire::test(OwnerSettings::class)
            ->set('themePreset', ThemePreset::Burgundy->value)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('burgundy', $business->fresh()->theme_preset);

        auth()->logout();
        $this->get(route('businesses.show', ['business' => $business->slug]))
            ->assertOk()
            ->assertSee("const businessPreset = 'burgundy';", false);
    }

    public function test_super_admin_and_owner_can_select_all_three_light_yellow_theme_presets(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
        ]);
        $business = Business::factory()->create([
            'name' => 'Sunlit Pickleball Hub',
            'slug' => 'sunlit-pickleball-hub',
        ]);
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 450]);
        $owner = User::factory()->businessOwner($business)->create();

        foreach ([ThemePreset::Buttercream, ThemePreset::Lemon, ThemePreset::Vanilla] as $preset) {
            $this->actingAs($admin)
                ->postJson(route('preferences.theme.update'), [
                    'theme_preset' => $preset->value,
                    'theme_mode' => 'light',
                ])
                ->assertOk()
                ->assertJson([
                    'ok' => true,
                    'theme_preset' => $preset->value,
                    'theme_mode' => 'light',
                ]);

            $this->assertSame($preset->value, $admin->fresh()->theme_preset);

            $this->actingAs($owner)
                ->postJson(route('preferences.theme.update'), [
                    'theme_preset' => $preset->value,
                    'theme_mode' => 'light',
                ])
                ->assertOk();

            $this->assertSame($preset->value, $business->fresh()->theme_preset);

            auth()->logout();
            $this->get(route('businesses.show', ['business' => $business->slug]))
                ->assertOk()
                ->assertSee("const businessPreset = '{$preset->value}';", false);
        }

        // Main public landing page stays on plum until Super Admin explicitly applies a public landing theme
        $this->get(route('businesses.index'))
            ->assertOk()
            ->assertSee('const isLandingPage = true;', false)
            ->assertSee("const publicLandingPreset = 'plum';", false);
    }

    public function test_super_admin_can_explicitly_apply_theme_to_public_landing_page_without_affecting_individual_businesses(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
        ]);
        $business = Business::factory()->create([
            'name' => 'Velvet Court Club',
            'slug' => 'velvet-court-club',
            'theme_preset' => ThemePreset::Sapphire->value,
        ]);
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 450]);
        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business)->create();

        // 1. Non-super-admins and guests cannot change the public landing page theme
        $this->postJson(route('preferences.theme.public-landing'), [
            'theme_preset' => ThemePreset::Buttercream->value,
        ])->assertUnauthorized();

        $this->actingAs($owner)
            ->postJson(route('preferences.theme.public-landing'), [
                'theme_preset' => ThemePreset::Buttercream->value,
            ])
            ->assertForbidden();

        $this->actingAs($staff)
            ->postJson(route('preferences.theme.public-landing'), [
                'theme_preset' => ThemePreset::Buttercream->value,
            ])
            ->assertForbidden();

        // 2. Super Admin changing personal admin theme alone does NOT change public landing page /
        $this->actingAs($admin)
            ->postJson(route('preferences.theme.update'), [
                'theme_preset' => ThemePreset::Lemon->value,
            ])
            ->assertOk();

        auth()->logout();
        $this->get(route('businesses.index'))
            ->assertOk()
            ->assertSee("const publicLandingPreset = 'plum';", false);

        // 3. Super Admin explicitly applies Sunlit Buttercream to public landing page /
        $this->actingAs($admin)
            ->postJson(route('preferences.theme.public-landing'), [
                'theme_preset' => ThemePreset::Buttercream->value,
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'public_landing_theme_preset' => 'buttercream',
                'label' => ThemePreset::Buttercream->label(),
            ]);

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'public_landing_theme_preset',
            'value' => 'buttercream',
            'updated_by_user_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'platform.landing_theme_updated',
        ]);

        // 4. Guests on / now see buttercream, while individual business storefront keeps sapphire
        auth()->logout();
        $this->get(route('businesses.index'))
            ->assertOk()
            ->assertSee('const isLandingPage = true;', false)
            ->assertSee("const publicLandingPreset = 'buttercream';", false);

        $this->get(route('businesses.show', ['business' => $business->slug]))
            ->assertOk()
            ->assertSee("const businessPreset = 'sapphire';", false);
        $this->assertSame('sapphire', $business->fresh()->theme_preset);
    }
}
