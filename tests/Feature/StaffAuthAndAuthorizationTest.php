<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use App\Services\WalkInBlockerService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_on_staff_portals(): void
    {
        $this->get('/owner')->assertRedirect('/login');
        $this->get('/owner/check-in')->assertRedirect('/login');
        $this->get('/owner/settings')->assertRedirect('/login');
        $this->get('/owner/billing-locked')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/businesses')->assertRedirect('/login');
    }

    public function test_super_admin_login_redirects_to_admin_and_allows_all_staff_portals(): void
    {
        Business::factory()->create();
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@myreservation.space',
            'password' => 'SecretAdmin!2026',
        ]);

        $this->post('/login', [
            'email' => 'admin@myreservation.space',
            'password' => 'SecretAdmin!2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/businesses')->assertOk();
        $this->get('/owner')->assertOk();
    }

    public function test_business_owner_login_redirects_to_owner_and_is_forbidden_from_admin(): void
    {
        $business = Business::factory()->salonSpa()->trial(20)->create(['name' => 'Atelier Glow Salon']);
        BookableUnit::factory()->for($business)->create(['name' => 'Chair 1']);
        $owner = User::factory()->businessOwner($business)->create([
            'email' => 'owner@atelierglow.ph',
            'password' => 'SecretOwner!2026',
        ]);

        $this->post('/login', [
            'email' => 'owner@atelierglow.ph',
            'password' => 'SecretOwner!2026',
        ])->assertRedirect(route('owner.agenda'));

        $this->assertAuthenticatedAs($owner);

        $this->get('/owner')->assertOk()->assertSee('Atelier Glow Salon');
        $this->get('/owner/check-in')->assertOk();
        $this->get('/owner/settings')->assertOk();

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/businesses')->assertForbidden();
    }

    public function test_suspended_or_expired_owner_is_redirected_to_billing_locked(): void
    {
        $expiredTrialBiz = Business::factory()->expiredTrial()->create(['name' => 'Expired Trial Studio']);
        $expiredOwner = User::factory()->businessOwner($expiredTrialBiz)->create();

        $this->actingAs($expiredOwner)
            ->get('/owner')
            ->assertRedirect(route('owner.billing-locked'));

        $this->actingAs($expiredOwner)
            ->get('/owner/settings')
            ->assertRedirect(route('owner.billing-locked'));

        $this->actingAs($expiredOwner)
            ->get('/owner/billing-locked')
            ->assertOk()
            ->assertSee('Subscription Suspended');

        $manualSuspendedBiz = Business::factory()->manuallySuspended('Invoice overdue')->create();
        $suspendedOwner = User::factory()->businessOwner($manualSuspendedBiz)->create();

        $this->actingAs($suspendedOwner)
            ->get('/owner/check-in')
            ->assertRedirect(route('owner.billing-locked'));
    }

    public function test_business_owner_without_assigned_business_is_forbidden_from_owner_portal(): void
    {
        $unassignedOwner = User::factory()->create([
            'business_id' => null,
        ]);

        $this->actingAs($unassignedOwner)
            ->get('/owner')
            ->assertForbidden();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'rate-test@myreservation.space',
            'password' => 'CorrectPass!2026',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'rate-test@myreservation.space',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'rate-test@myreservation.space',
            'password' => 'CorrectPass!2026',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_staff_can_log_out(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_business_owner_cannot_mutate_another_business_units_or_bookings(): void
    {
        $bizA = Business::factory()->create();
        $bizB = Business::factory()->create();
        $unitB = BookableUnit::factory()->for($bizB)->create(['name' => 'Room 1']);

        $ownerA = User::factory()->businessOwner($bizA)->create();
        $date = now()->addDay()->toDateString();

        $bookingService = app(SlotBookingService::class);
        $walkInService = app(WalkInBlockerService::class);

        $bookingB = $bookingService->bookAvailableSlots(
            $bizB,
            'Customer B',
            '09171234567',
            [['bookable_unit_id' => $unitB->id, 'date' => $date, 'start_time' => '17:00:00']],
        );

        try {
            $walkInService->blockSlot($ownerA, $unitB, $date, '18:00:00');
            $this->fail('Expected AuthorizationException when Owner A tries to block Business B slot.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $bookingService->checkIn($ownerA, $bookingB);
            $this->fail('Expected AuthorizationException when Owner A tries to check in Business B booking.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $bookingService->cancelOrMarkNoShow($bookingB, $ownerA, BookingStatus::NoShow);
            $this->fail('Expected AuthorizationException when Owner A tries to mark Business B booking no-show.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $bookingService->promoteNextInQueue($ownerA, $unitB, $date, '17:00:00');
            $this->fail('Expected AuthorizationException when Owner A tries to promote Business B waitlist.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_business_staff_login_redirects_to_owner_and_is_isolated_to_assigned_business(): void
    {
        $bizA = Business::factory()->activeSubscription(20)->create(['name' => 'Alpha Pickleball']);
        $bizB = Business::factory()->activeSubscription(20)->create(['name' => 'Beta Pickleball']);
        BookableUnit::factory()->for($bizA)->create(['name' => 'Court A1']);
        $unitB = BookableUnit::factory()->for($bizB)->create(['name' => 'Court B1']);

        $staffA = User::factory()->businessStaff($bizA)->create([
            'email' => 'staff@alpha.ph',
            'password' => 'SecretStaff!2026',
        ]);

        $this->post('/login', [
            'email' => 'staff@alpha.ph',
            'password' => 'SecretStaff!2026',
        ])->assertRedirect(route('owner.agenda'));

        $this->assertAuthenticatedAs($staffA);

        $this->get('/owner')->assertOk()->assertSee('Alpha Pickleball');
        $this->get('/owner/check-in')->assertOk();
        $this->get('/owner/reports')->assertForbidden();
        $this->get('/owner/settings')->assertForbidden();
        $this->get('/owner/staff')->assertForbidden();
        $this->get('/admin')->assertForbidden();

        // Cross-tenant mutation is denied
        try {
            app(WalkInBlockerService::class)->blockSlot($staffA, $unitB, now()->addDay()->toDateString(), '18:00:00');
            $this->fail('Expected AuthorizationException when Staff A tries to block Business B slot.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // Unassigned staff cannot access /owner
        $unassignedStaff = User::factory()->businessStaff(null)->create([
            'business_id' => null,
        ]);

        $this->actingAs($unassignedStaff)
            ->get('/owner')
            ->assertForbidden();
    }
}
