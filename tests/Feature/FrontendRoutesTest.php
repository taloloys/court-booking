<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendRoutesTest extends TestCase
{
    public function test_public_player_portal_routes_render_cleanly(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Reserve your court. Skip the group chat.')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Uptown Pickle Yard Ormoc')
            ->assertDontSee('Badminton');

        $this->get('/venues/ormoc-pickleball-hub')
            ->assertOk()
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Instant Booking')
            ->assertSee('Walk-In Blocked')
            ->assertDontSee('Badminton');

        $this->get('/venues/uptown-pickle-yard-ormoc')
            ->assertOk()
            ->assertSee('Uptown Pickle Yard Ormoc')
            ->assertDontSee('Badminton');

        $this->get('/bookings/CP-20261129-X8F2')
            ->assertOk()
            ->assertSee('Confirmed — Ready to Play')
            ->assertSee('CP-20261129-X8F2');

        $this->get('/bookings/CP-20261129-W104')
            ->assertOk()
            ->assertSee('Waitlisted — Position #1 in Queue');

        $slotsParam = urlencode(json_encode([
            ['court' => 'Court 1', 'time' => '04:00 PM – 05:00 PM'],
            ['court' => 'Court 2', 'time' => '07:00 PM – 08:00 PM'],
        ]));

        $this->get("/bookings/CP-20261129-M2S1?slots={$slotsParam}")
            ->assertOk()
            ->assertSee('Court 1')
            ->assertSee('04:00 PM – 05:00 PM')
            ->assertSee('Court 2')
            ->assertSee('07:00 PM – 08:00 PM');

        $this->get('/open-play/friday-night-pickleball')
            ->assertOk()
            ->assertSee('Friday Night Pickleball Open Play')
            ->assertSee('Now Playing on Court 1')
            ->assertSee('Rotate Next 4 Onto Court');
    }

    public function test_staff_owner_and_admin_frontend_routes_render_cleanly(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Staff Sign In');

        $this->get('/owner')
            ->assertOk()
            ->assertSee("Today's Court Grid", false)
            ->assertSee('Needs Attention')
            ->assertSee('Live Timeline')
            ->assertSee('Ormoc Pickleball Hub');

        $this->get('/owner/check-in')
            ->assertOk()
            ->assertSee('Player QR Check-In');

        $this->get('/owner/settings')
            ->assertOk()
            ->assertSee('Venue & Court Settings');

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Global Bookings & Queue Monitor')
            ->assertSee('Evening Prime-Hour Court Utilization')
            ->assertSee('Live Standings')
            ->assertDontSee('Badminton');

        $this->get('/admin/venues')
            ->assertOk()
            ->assertSee('Partner Venues & Courts')
            ->assertDontSee('Badminton');
    }

    public function test_unknown_venue_slug_returns_not_found(): void
    {
        $this->get('/venues/non-existent-club')->assertNotFound();
    }
}
