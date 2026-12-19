<?php

namespace Tests\Feature;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Livewire\Account\UserProfile;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use App\Services\UserProfileService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class UserProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_and_role_and_subscription_guards_are_enforced_on_profile_routes(): void
    {
        $this->get('/admin/profile')->assertRedirect(route('login'));
        $this->get('/owner/profile')->assertRedirect(route('login'));

        $activeBiz = Business::factory()->activeSubscription(20)->create(['name' => 'Active Pickle Hub']);
        $suspendedBiz = Business::factory()->manuallySuspended('Invoice unpaid')->create(['name' => 'Paused Venue']);

        $admin = User::factory()->superAdmin()->create();
        $owner = User::factory()->businessOwner($activeBiz)->create();
        $staff = User::factory()->businessStaff($activeBiz, [StaffPermission::CheckIn->value])->create();
        $suspendedOwner = User::factory()->businessOwner($suspendedBiz)->create();
        $suspendedStaff = User::factory()->businessStaff($suspendedBiz)->create();

        // Super Admin can access /admin/profile
        $this->actingAs($admin)->get('/admin/profile')->assertOk()->assertSee('Global Super Admin');

        // Owner & Staff can access /owner/profile, forbidden on /admin/profile
        $this->actingAs($owner)->get('/owner/profile')->assertOk()->assertSee('Active Pickle Hub');
        $this->actingAs($owner)->get('/admin/profile')->assertForbidden();

        $this->actingAs($staff)
            ->get('/owner/profile')
            ->assertOk()
            ->assertSee('Your Operational Permissions')
            ->assertSee('QR & Code Check-In')
            ->assertDontSee('Active · Until');
        $this->actingAs($staff)->get('/admin/profile')->assertForbidden();

        // Suspended business redirects both Owner & Staff away from /owner/profile to /owner/billing-locked
        $this->actingAs($suspendedOwner)->get('/owner/profile')->assertRedirect(route('owner.billing-locked'));
        $this->actingAs($suspendedStaff)->get('/owner/profile')->assertRedirect(route('owner.billing-locked'));

        // Deactivated user is immediately kicked out
        $deactivated = User::factory()->businessOwner($activeBiz)->deactivated()->create();
        $this->actingAs($deactivated)->get('/owner/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_users_can_update_own_display_name_and_require_current_password_for_email_changes(): void
    {
        $business = Business::factory()->activeSubscription(20)->create();
        $existingOther = User::factory()->businessOwner($business)->create([
            'email' => 'taken@venue.ph',
        ]);
        $owner = User::factory()->businessOwner($business)->create([
            'name' => 'Original Owner',
            'email' => 'owner@venue.ph',
            'password' => 'OwnerPass!2026',
        ]);

        $this->actingAs($owner);

        // Display-name-only change succeeds without current password and logs audit trail
        Livewire::test(UserProfile::class)
            ->set('name', 'Updated Owner Name')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $owner->refresh();
        $this->assertSame('Updated Owner Name', $owner->name);
        $this->assertSame('owner@venue.ph', $owner->email);
        $this->assertSame(UserRole::BusinessOwner, $owner->role);
        $this->assertSame($business->id, $owner->business_id);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'business_id' => $business->id,
            'action' => 'profile.updated',
        ]);

        // No-op submit does not create redundant audit logs
        $auditCountBefore = AuditLog::query()->where('action', 'profile.updated')->count();
        Livewire::test(UserProfile::class)
            ->call('saveProfile')
            ->assertHasNoErrors();
        $this->assertSame($auditCountBefore, AuditLog::query()->where('action', 'profile.updated')->count());

        // Email change without current password is rejected
        Livewire::test(UserProfile::class)
            ->set('email', 'newowner@venue.ph')
            ->call('saveProfile')
            ->assertHasErrors('emailCurrentPassword');
        $this->assertSame('owner@venue.ph', $owner->fresh()->email);

        // Email change with wrong current password is rejected
        Livewire::test(UserProfile::class)
            ->set('email', 'newowner@venue.ph')
            ->set('emailCurrentPassword', 'WrongPassword!123')
            ->call('saveProfile')
            ->assertHasErrors('emailCurrentPassword');
        $this->assertSame('owner@venue.ph', $owner->fresh()->email);

        // Email change to an already-registered email (case-insensitive) is rejected
        Livewire::test(UserProfile::class)
            ->set('email', 'TAKEN@VENUE.PH')
            ->set('emailCurrentPassword', 'OwnerPass!2026')
            ->call('saveProfile')
            ->assertHasErrors('email');
        $this->assertSame('owner@venue.ph', $owner->fresh()->email);
        $this->assertSame('taken@venue.ph', $existingOther->fresh()->email);

        // Email change with valid current password normalizes email to lowercase and clears password field
        Livewire::test(UserProfile::class)
            ->set('email', '  NewOwner@Venue.PH  ')
            ->set('emailCurrentPassword', 'OwnerPass!2026')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->assertSet('emailCurrentPassword', '');

        $this->assertSame('newowner@venue.ph', $owner->fresh()->email);
    }

    public function test_password_change_validates_current_password_revokes_other_sessions_and_never_logs_secrets(): void
    {
        $business = Business::factory()->activeSubscription(20)->create();
        $staff = User::factory()->businessStaff($business, [StaffPermission::CheckIn->value])->create([
            'email' => 'staff@venue.ph',
            'password' => 'OldStaffPass!2026',
            'remember_token' => 'stale-remember-token-xyz',
        ]);

        $this->actingAs($staff);

        // Wrong current password rejected
        Livewire::test(UserProfile::class)
            ->set('currentPassword', 'WrongOldPass!')
            ->set('newPassword', 'NewStaffPass!2026')
            ->set('newPasswordConfirmation', 'NewStaffPass!2026')
            ->call('changePassword')
            ->assertHasErrors('currentPassword');

        // Mismatched confirmation rejected
        Livewire::test(UserProfile::class)
            ->set('currentPassword', 'OldStaffPass!2026')
            ->set('newPassword', 'NewStaffPass!2026')
            ->set('newPasswordConfirmation', 'DifferentPass!2026')
            ->call('changePassword')
            ->assertHasErrors('newPassword');

        // Reusing identical password rejected
        Livewire::test(UserProfile::class)
            ->set('currentPassword', 'OldStaffPass!2026')
            ->set('newPassword', 'OldStaffPass!2026')
            ->set('newPasswordConfirmation', 'OldStaffPass!2026')
            ->call('changePassword')
            ->assertHasErrors('newPassword');

        // Seed another active DB session for the same user to verify revocation
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->insert([
                'id' => 'other-device-session-id',
                'user_id' => $staff->id,
                'ip_address' => '203.0.113.55',
                'user_agent' => 'OtherDevice',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => time(),
            ]);
        }

        // Valid password change updates hash, rotates remember_token, revokes other sessions, and clears form inputs
        Livewire::test(UserProfile::class)
            ->set('currentPassword', 'OldStaffPass!2026')
            ->set('newPassword', 'BrandNewStaff!999')
            ->set('newPasswordConfirmation', 'BrandNewStaff!999')
            ->call('changePassword')
            ->assertHasNoErrors()
            ->assertSet('currentPassword', '')
            ->assertSet('newPassword', '')
            ->assertSet('newPasswordConfirmation', '');

        $staff->refresh();
        $this->assertTrue(Hash::check('BrandNewStaff!999', $staff->password));
        $this->assertNotSame('stale-remember-token-xyz', $staff->remember_token);
        // Staff role & permissions remain strictly immutable
        $this->assertSame(UserRole::BusinessStaff, $staff->role);
        $this->assertSame([StaffPermission::CheckIn->value], $staff->effectiveStaffPermissions());

        if (config('session.driver') === 'database') {
            $this->assertDatabaseMissing((string) config('session.table', 'sessions'), [
                'id' => 'other-device-session-id',
            ]);
        }

        $audit = AuditLog::query()
            ->where('user_id', $staff->id)
            ->where('action', 'profile.password_updated')
            ->latest('id')
            ->firstOrFail();

        $encoded = json_encode($audit->toArray());
        $this->assertStringNotContainsString('OldStaffPass!2026', $encoded);
        $this->assertStringNotContainsString('BrandNewStaff!999', $encoded);
    }

    public function test_super_admin_profile_update_reauth_rate_limiting_and_deactivated_service_guard(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'name' => 'Platform Admin',
            'email' => 'admin@myreservation.space',
            'password' => 'AdminSecret!2026',
        ]);

        $rateKey = 'profile:reauth:'.$admin->id;
        RateLimiter::clear($rateKey);

        $this->actingAs($admin);

        // 5 consecutive failed current-password attempts trigger rate limiting
        for ($i = 0; $i < UserProfile::MAX_REAUTH_ATTEMPTS; $i++) {
            Livewire::test(UserProfile::class)
                ->set('currentPassword', 'WrongAttempt!'.$i)
                ->set('newPassword', 'FreshAdmin!2026')
                ->set('newPasswordConfirmation', 'FreshAdmin!2026')
                ->call('changePassword')
                ->assertHasErrors('currentPassword');
        }

        // 6th attempt is blocked even with the correct password
        Livewire::test(UserProfile::class)
            ->set('currentPassword', 'AdminSecret!2026')
            ->set('newPassword', 'FreshAdmin!2026')
            ->set('newPasswordConfirmation', 'FreshAdmin!2026')
            ->call('changePassword')
            ->assertHasErrors('currentPassword')
            ->assertSee('Too many failed password attempts');

        $this->assertTrue(Hash::check('AdminSecret!2026', $admin->fresh()->password));
        RateLimiter::clear($rateKey);

        // Direct service call rejects deactivated user
        $deactivated = User::factory()->superAdmin()->deactivated()->create([
            'password' => 'DeactivatedPass!2026',
        ]);

        try {
            app(UserProfileService::class)->updateProfile($deactivated, 'Blocked Name', $deactivated->email);
            $this->fail('Expected AuthorizationException for deactivated user.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }
}
