<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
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
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/venues')->assertRedirect('/login');
    }

    public function test_super_admin_login_redirects_to_admin_and_allows_all_staff_portals(): void
    {
        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@rally.ph',
            'password' => 'SecretAdmin!2026',
        ]);

        $this->post('/login', [
            'email' => 'admin@rally.ph',
            'password' => 'SecretAdmin!2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/venues')->assertOk();
        $this->get('/owner')->assertOk();
    }

    public function test_court_owner_login_redirects_to_owner_and_is_forbidden_from_admin(): void
    {
        $venue = Venue::factory()->create(['name' => 'Ormoc Pickleball Hub']);
        $owner = User::factory()->courtOwner($venue)->create([
            'email' => 'owner@ormocpickleballhub.ph',
            'password' => 'SecretOwner!2026',
        ]);

        $this->post('/login', [
            'email' => 'owner@ormocpickleballhub.ph',
            'password' => 'SecretOwner!2026',
        ])->assertRedirect(route('owner.agenda'));

        $this->assertAuthenticatedAs($owner);

        $this->get('/owner')->assertOk()->assertSee('Ormoc Pickleball Hub');
        $this->get('/owner/check-in')->assertOk();
        $this->get('/owner/settings')->assertOk();

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/venues')->assertForbidden();
    }

    public function test_court_owner_without_assigned_venue_is_forbidden_from_owner_portal(): void
    {
        $unassignedOwner = User::factory()->create([
            'venue_id' => null,
        ]);

        $this->actingAs($unassignedOwner)
            ->get('/owner')
            ->assertForbidden();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->superAdmin()->create([
            'email' => 'rate-test@rally.ph',
            'password' => 'CorrectPass!2026',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'rate-test@rally.ph',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'rate-test@rally.ph',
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

    public function test_court_owner_cannot_mutate_another_venues_slots_or_bookings(): void
    {
        $venueA = Venue::factory()->create();
        $venueB = Venue::factory()->create();
        $courtB = Court::factory()->for($venueB)->create(['name' => 'Court 1']);

        $ownerA = User::factory()->courtOwner($venueA)->create();
        $date = now()->addDay()->toDateString();

        $bookingService = app(SlotBookingService::class);
        $walkInService = app(WalkInBlockerService::class);

        $bookingB = $bookingService->bookAvailableSlots(
            $venueB,
            'Player B',
            '09171234567',
            [['court_id' => $courtB->id, 'date' => $date, 'start_time' => '17:00:00']],
        );

        try {
            $walkInService->blockSlot($ownerA, $courtB, $date, '18:00:00');
            $this->fail('Expected AuthorizationException when Owner A tries to block Venue B slot.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $bookingService->checkIn($ownerA, $bookingB);
            $this->fail('Expected AuthorizationException when Owner A tries to check in Venue B booking.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $bookingService->cancelOrMarkNoShow($bookingB, $ownerA, BookingStatus::NoShow);
            $this->fail('Expected AuthorizationException when Owner A tries to mark Venue B booking no-show.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $bookingService->promoteNextInQueue($ownerA, $courtB, $date, '17:00:00');
            $this->fail('Expected AuthorizationException when Owner A tries to promote Venue B waitlist.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }
}
