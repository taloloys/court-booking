<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\PilotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('rally.seed.super_admin_password', 'TestAdminPass!2026');
        config()->set('rally.seed.pilot_owner_password', 'TestOwnerPass!2026');
        $this->seed(PilotSeeder::class);
    }

    public function test_public_player_portal_routes_render_cleanly(): void
    {
        $ormocHub = Venue::query()->where('slug', 'ormoc-pickleball-hub')->firstOrFail();
        $court1 = $ormocHub->courts()->where('name', 'Court 1')->firstOrFail();
        $court2 = $ormocHub->courts()->where('name', 'Court 2')->firstOrFail();
        $date = now()->addDay()->toDateString();

        $confirmed = Booking::factory()->for($ormocHub)->create([
            'booking_code' => 'CP-20261203-X8F2',
            'user_name' => 'Camille Mendoza',
            'phone' => '09175550194',
        ]);
        BookingSlot::factory()->for($confirmed)->for($court1)->create([
            'date' => $date,
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'active_lock_key' => BookingSlot::makeActiveLockKey($court1->id, $date, '16:00:00'),
        ]);
        BookingSlot::factory()->for($confirmed)->for($court2)->create([
            'date' => $date,
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'active_lock_key' => BookingSlot::makeActiveLockKey($court2->id, $date, '19:00:00'),
        ]);

        $waitlisted = Booking::factory()->for($ormocHub)->waitlisted(1)->create([
            'booking_code' => 'CP-20261203-W104',
            'user_name' => 'Marco Reyes',
            'phone' => '09182304411',
        ]);
        BookingSlot::factory()->for($waitlisted)->for($court1)->create([
            'date' => $date,
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'active_lock_key' => null,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Reserve your court. Skip the group chat.')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Uptown Pickle Yard Ormoc')
            ->assertDontSee('Badminton');

        $this->get('/venues/ormoc-pickleball-hub?date='.$date)
            ->assertOk()
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Instant Booking')
            ->assertSee('Walk-In Blocked')
            ->assertDontSee('Badminton');

        $this->get('/venues/uptown-pickle-yard-ormoc')
            ->assertOk()
            ->assertSee('Uptown Pickle Yard Ormoc')
            ->assertDontSee('Badminton');

        $this->get('/pass')
            ->assertOk()
            ->assertSee('Find My Booking Pass');

        $this->get('/bookings/CP-20261203-X8F2')
            ->assertOk()
            ->assertSee('Confirmed — Ready to Play')
            ->assertSee('CP-20261203-X8F2')
            ->assertSee('Court 1')
            ->assertSee('04:00 PM – 05:00 PM')
            ->assertSee('Court 2')
            ->assertSee('07:00 PM – 08:00 PM');

        $this->get('/bookings/CP-20261203-W104')
            ->assertOk()
            ->assertSee('Waitlisted — Position #1 in Queue');

        $this->get('/open-play/friday-night-pickleball')
            ->assertOk()
            ->assertSee('Friday Night Pickleball Open Play')
            ->assertSee('Now Playing on Court 1')
            ->assertSee('Rotate Next 4 Onto Court');
    }

    public function test_staff_owner_and_admin_routes_render_cleanly_when_authenticated(): void
    {
        $owner = User::query()->where('email', 'owner@ormocpickleballhub.ph')->firstOrFail();
        $admin = User::query()->where('email', 'admin@rally.ph')->firstOrFail();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Staff Sign In');

        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk()
            ->assertSee("Today's Court Grid", false)
            ->assertSee('Needs Attention')
            ->assertSee('Live Timeline')
            ->assertSee('Ormoc Pickleball Hub');

        $this->actingAs($owner)
            ->get('/owner/check-in')
            ->assertOk()
            ->assertSee('Player QR Check-In');

        $this->actingAs($owner)
            ->get('/owner/settings')
            ->assertOk()
            ->assertSee('Venue & Court Settings');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Global Bookings & Queue Monitor')
            ->assertSee('Evening Prime-Hour Court Utilization')
            ->assertSee('Live Standings')
            ->assertDontSee('Badminton');

        $this->actingAs($admin)
            ->get('/admin/venues')
            ->assertOk()
            ->assertSee('Partner Venues & Courts')
            ->assertDontSee('Badminton');
    }

    public function test_unknown_venue_slug_and_booking_code_return_not_found(): void
    {
        $this->get('/venues/non-existent-club')->assertNotFound();
        $this->get('/bookings/CP-00000000-NONE')->assertNotFound();
    }
}
