<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Livewire\Public\BookingPassLookup;
use App\Livewire\Public\DigitalBookingPass;
use App\Livewire\Public\VenueDirectory;
use App\Livewire\Public\VenueSlotBooking;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\SlotBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PublicPlayerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_venue_directory_filters_by_environment_search_and_hides_inactive_venues(): void
    {
        $indoorVenue = Venue::factory()->create(['name' => 'Bayview Indoor Pickleball Arena']);
        Court::factory()->for($indoorVenue)->indoor()->create(['name' => 'Court 1', 'surface' => 'Taraflex Pro']);

        $outdoorVenue = Venue::factory()->create(['name' => 'Uptown Pickle Yard Ormoc']);
        Court::factory()->for($outdoorVenue)->outdoor()->create(['name' => 'Court 1', 'surface' => 'Acrylic Pro']);

        $inactiveVenue = Venue::factory()->inactive()->create(['name' => 'Closed Test Club']);
        Court::factory()->for($inactiveVenue)->indoor()->create(['name' => 'Court 1']);

        Livewire::test(VenueDirectory::class)
            ->assertSee('Bayview Indoor Pickleball Arena')
            ->assertSee('Uptown Pickle Yard Ormoc')
            ->assertDontSee('Closed Test Club')
            ->call('setEnvironment', 'indoor')
            ->assertSee('Bayview Indoor Pickleball Arena')
            ->assertDontSee('Uptown Pickle Yard Ormoc')
            ->call('setEnvironment', 'all')
            ->set('search', 'Acrylic')
            ->assertSee('Uptown Pickle Yard Ormoc')
            ->assertDontSee('Bayview Indoor Pickleball Arena')
            ->set('search', 'NonexistentClubXYZ')
            ->assertSee('No matching venues found')
            ->call('resetFilters')
            ->assertSee('Bayview Indoor Pickleball Arena')
            ->assertSee('Uptown Pickle Yard Ormoc');
    }

    public function test_guest_player_can_instantly_book_multiple_slots_and_view_qr_pass(): void
    {
        $venue = Venue::factory()->create([
            'name' => 'Ormoc Pickleball Hub',
            'max_daily_hours_per_player' => 2,
        ]);
        $court1 = Court::factory()->for($venue)->indoor()->create(['name' => 'Court 1']);
        $court2 = Court::factory()->for($venue)->indoor()->create(['name' => 'Court 2']);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $component = Livewire::test(VenueSlotBooking::class, ['venue' => $venue])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $court1->id, '17:00:00')
            ->call('toggleSlot', $court2->id, '18:00:00')
            ->assertCount('selectedSlots', 2)
            ->set('guestName', 'Camille Mendoza')
            ->set('guestPhone', '0917 555 0194')
            ->call('confirmBooking');

        $booking = Booking::query()->with('slots')->firstOrFail();

        $component->assertRedirect(route('bookings.pass', ['booking' => $booking->booking_code]));

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame('09175550194', $booking->phone);
        $this->assertCount(2, $booking->slots);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Confirmed — Ready to Play')
            ->assertSee($booking->booking_code)
            ->assertSee('Court 1')
            ->assertSee('05:00 PM – 06:00 PM')
            ->assertSee('Court 2')
            ->assertSee('06:00 PM – 07:00 PM')
            ->assertSeeHtml('<svg');
    }

    public function test_concurrent_slot_collision_prompts_second_player_to_join_waitlist_queue(): void
    {
        $venue = Venue::factory()->create(['max_daily_hours_per_player' => 2]);
        $court = Court::factory()->for($venue)->indoor()->create(['name' => 'Court 1']);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        // Player B selects the open slot first in their Livewire state
        $playerB = Livewire::test(VenueSlotBooking::class, ['venue' => $venue])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $court->id, '17:00:00')
            ->set('guestName', 'Marco Reyes')
            ->set('guestPhone', '09182304411');

        // Before Player B submits, Player A books the exact same slot
        app(SlotBookingService::class)->bookAvailableSlots($venue, 'Ana Santos', '09171112222', [
            ['court_id' => $court->id, 'date' => $tomorrow, 'start_time' => '17:00:00'],
        ]);

        // Player B submits -> clean collision message + waitlist fallback button offered
        $playerB->call('confirmBooking')
            ->assertNoRedirect()
            ->assertSet('collisionSlot.court_id', $court->id)
            ->assertSee('Join Waitlist for Court 1');
    }

    public function test_waitlist_join_self_cancel_and_owner_promotion_live_updates_digital_pass(): void
    {
        $venue = Venue::factory()->create(['max_daily_hours_per_player' => 2]);
        $court = Court::factory()->for($venue)->indoor()->create(['name' => 'Court 1']);
        $owner = User::factory()->courtOwner($venue)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $bookingService = app(SlotBookingService::class);
        $primary = $bookingService->bookAvailableSlots($venue, 'Ana Santos', '09171112222', [
            ['court_id' => $court->id, 'date' => $tomorrow, 'start_time' => '17:00:00'],
        ]);

        // Player 2 opens waitlist sheet and joins queue as #1
        $waitlistFlow = Livewire::test(VenueSlotBooking::class, ['venue' => $venue])
            ->call('selectDate', $tomorrow)
            ->call('openWaitlistSheet', $court->id, '17:00:00')
            ->assertSet('showWaitlistSheet', true)
            ->assertSet('waitlistNextRank', 1)
            ->set('waitlistName', 'Marco Reyes')
            ->set('waitlistPhone', '0918 230 4411')
            ->call('submitWaitlist');

        $waitlistBooking = Booking::query()
            ->where('status', BookingStatus::Waitlisted->value)
            ->firstOrFail();

        $waitlistFlow->assertRedirect(route('bookings.pass', ['booking' => $waitlistBooking->booking_code]));

        // Player 2's pass shows Waitlisted #1
        $player2Pass = Livewire::test(DigitalBookingPass::class, ['booking' => $waitlistBooking])
            ->assertSee('Waitlisted — Position #1 in Queue')
            ->assertSee('#1 IN LINE');

        // Primary player self-cancels via their Digital Booking Pass
        Livewire::test(DigitalBookingPass::class, ['booking' => $primary])
            ->call('startCancel')
            ->assertSet('confirmingCancel', true)
            ->call('confirmCancel')
            ->assertSee('Cancelled — Slot Released');

        $this->assertNull($primary->slots()->first()->active_lock_key);

        // Court Owner promotes next player in queue
        $bookingService->promoteNextInQueue($owner, $court, $tomorrow, '17:00:00');

        // Player 2's Digital Pass polls (refreshPass) and flips automatically to Confirmed
        $player2Pass->call('refreshPass')
            ->assertSee('Confirmed — Ready to Play')
            ->assertDontSee('#1 IN LINE');
    }

    public function test_daily_cap_error_is_surfaced_when_player_exceeds_venue_limit(): void
    {
        $venue = Venue::factory()->create(['max_daily_hours_per_player' => 1]);
        $court = Court::factory()->for($venue)->indoor()->create(['name' => 'Court 1']);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        // Player already holds 1 confirmed hour using 0917 format
        app(SlotBookingService::class)->bookAvailableSlots($venue, 'Camille Mendoza', '09175550194', [
            ['court_id' => $court->id, 'date' => $tomorrow, 'start_time' => '16:00:00'],
        ]);

        // Tries to book a second hour using +63 format
        Livewire::test(VenueSlotBooking::class, ['venue' => $venue])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $court->id, '17:00:00')
            ->set('guestName', 'Camille Mendoza')
            ->set('guestPhone', '+63 917 555 0194')
            ->call('confirmBooking')
            ->assertNoRedirect()
            ->assertSee('Daily limit reached');
    }

    public function test_booking_pass_lookup_finds_existing_code_and_reports_unknown_code(): void
    {
        $venue = Venue::factory()->create();
        $booking = Booking::factory()->for($venue)->create([
            'booking_code' => 'CP-20261203-ABC123',
        ]);

        Livewire::test(BookingPassLookup::class)
            ->set('bookingCode', 'CP-99999999-NOPE')
            ->call('findPass')
            ->assertNoRedirect()
            ->assertSee('No booking pass found')
            ->set('bookingCode', 'cp-20261203-abc123')
            ->call('findPass')
            ->assertRedirect(route('bookings.pass', ['booking' => $booking->booking_code]));
    }
}
