<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\User;
use Database\Seeders\PilotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('myres.seed.super_admin_password', 'TestAdminPass!2026');
        config()->set('myres.seed.pilot_owner_password', 'TestOwnerPass!2026');
        $this->seed(PilotSeeder::class);
    }

    public function test_public_multi_industry_routes_and_legacy_redirects_render_cleanly(): void
    {
        $ormocHub = Business::query()->where('slug', 'ormoc-pickleball-hub')->firstOrFail();
        $court1 = $ormocHub->bookableUnits()->where('name', 'Court 1')->firstOrFail();
        $court2 = $ormocHub->bookableUnits()->where('name', 'Court 2')->firstOrFail();
        $date = now()->addDay()->toDateString();

        $confirmed = Booking::factory()->for($ormocHub)->create([
            'booking_code' => 'MR-20261203-X8F2',
            'customer_name' => 'Camille Mendoza',
            'phone' => '09175550194',
            'total_amount' => 600,
        ]);
        BookingSlot::factory()->for($confirmed)->for($court1)->create([
            'date' => $date,
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'unit_rate' => 300,
            'active_lock_key' => BookingSlot::makeActiveLockKey($court1->id, $date, '16:00:00'),
        ]);
        BookingSlot::factory()->for($confirmed)->for($court2)->create([
            'date' => $date,
            'start_time' => '19:00:00',
            'end_time' => '20:00:00',
            'unit_rate' => 300,
            'active_lock_key' => BookingSlot::makeActiveLockKey($court2->id, $date, '19:00:00'),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('myreservation')
            ->assertSee('myreservation.space')
            ->assertSee('No signup needed')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Atelier Glow Salon & Spa')
            ->assertSee('ClearView Dental & Wellness')
            ->assertSee('Pulse Sound & Photo Studio')
            ->assertSee('Find My Booking Pass')
            ->assertSee('What else we have')
            ->assertSee('For Business Owners')
            ->assertSee('Empty Slot Revenue Calculator')
            ->assertSee('Pickleball Court')
            ->assertSee('Pension Room')
            ->assertSee('₱8,400')
            ->assertSee('₱7,700')
            ->assertSee('2 bookings')
            ->assertSee('Pays for Itself In')
            ->assertSee('Zero Double-Bookings')
            ->assertSee('Start 30-Day Free Trial')
            ->assertSee('09224689057')
            ->assertSee('Jude Alexes M. Ramas')
            ->assertSee('KA-FE Electronics Software Systems')
            ->assertSee('https://kafeelectronics.store');

        $this->get('/for-business')
            ->assertStatus(301)
            ->assertRedirect('/#for-business-owners');

        $this->get('/b/ormoc-pickleball-hub?date='.$date)
            ->assertOk()
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Hold & Pay Direct');

        $this->get('/b/atelier-glow-salon-spa?date='.$date)
            ->assertOk()
            ->assertSee('Atelier Glow Salon & Spa')
            ->assertSee('Styling Chair 1');

        $this->get('/venues/ormoc-pickleball-hub?date='.$date)
            ->assertStatus(301);

        $this->get('/pass')
            ->assertStatus(301)
            ->assertRedirect('/#booking-pass');

        $this->get('/bookings/MR-20261203-X8F2')
            ->assertOk()
            ->assertSee('Confirmed — Ready for Your Slot')
            ->assertSee('MR-20261203-X8F2')
            ->assertSee('Court 1')
            ->assertSee('04:00 PM – 05:00 PM');

        $this->get('/sessions/friday-night-pickleball')
            ->assertOk()
            ->assertSee('Friday Night Open Play Stack')
            ->assertSee('Camille Mendoza')
            ->assertSee('On Court Now');

        $this->get('/open-play/friday-night-pickleball')
            ->assertOk()
            ->assertSee('Friday Night Open Play Stack');
    }

    public function test_staff_owner_and_admin_routes_render_cleanly_when_authenticated(): void
    {
        $owner = User::query()->where('email', 'owner@atelierglow.ph')->firstOrFail();
        $admin = User::query()->where('email', 'admin@myreservation.space')->firstOrFail();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Staff Sign In');

        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk()
            ->assertSee("Today's Chair Agenda", false)
            ->assertSee('Needs Attention')
            ->assertSee('Atelier Glow Salon & Spa');

        $this->actingAs($owner)
            ->get('/owner/check-in')
            ->assertOk()
            ->assertSee('Customer QR & Code Check-In');

        $this->actingAs($owner)
            ->get('/owner/settings')
            ->assertOk()
            ->assertSee('Direct-to-Owner Payment & Approval Mode');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Global Operations & SaaS Monitor');

        $this->actingAs($admin)
            ->get('/admin/businesses')
            ->assertOk()
            ->assertSee('Partner Businesses & SaaS Cutoffs')
            ->assertSee('Record ₱700 (+30 Days)');

        $this->actingAs($admin)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Reports & SaaS Billing')
            ->assertSee('SaaS Collections by Channel')
            ->assertSee('Client Directory & Venue Performance Report');

        $this->actingAs($admin)
            ->get('/admin/venues')
            ->assertStatus(301);
    }

    public function test_unknown_business_slug_and_booking_code_return_not_found(): void
    {
        $this->get('/b/non-existent-business')->assertNotFound();
        $this->get('/bookings/MR-00000000-NONE')->assertNotFound();
    }

    public function test_legacy_rl_booking_code_still_resolves_on_pass_route(): void
    {
        $ormocHub = Business::query()->where('slug', 'ormoc-pickleball-hub')->firstOrFail();
        $court1 = $ormocHub->bookableUnits()->where('name', 'Court 1')->firstOrFail();
        $date = now()->addDay()->toDateString();

        $legacy = Booking::factory()->for($ormocHub)->create([
            'booking_code' => 'RL-20261203-LEGACY',
            'customer_name' => 'Legacy Guest',
            'phone' => '09175550199',
            'total_amount' => 300,
        ]);
        BookingSlot::factory()->for($legacy)->for($court1)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'unit_rate' => 300,
            'active_lock_key' => BookingSlot::makeActiveLockKey($court1->id, $date, '17:00:00'),
        ]);

        $this->get('/bookings/RL-20261203-LEGACY')
            ->assertOk()
            ->assertSee('RL-20261203-LEGACY')
            ->assertSee('Legacy Guest');
    }
}
