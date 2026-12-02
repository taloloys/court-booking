<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\EmptyWaitlistException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\SlotBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotBookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private SlotBookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SlotBookingService::class);
    }

    public function test_instant_confirmation_creates_booking_slots_locks_and_audit_log(): void
    {
        $venue = Venue::factory()->create(['max_daily_hours_per_player' => 2]);
        $court = Court::factory()->for($venue)->indoor()->create(['name' => 'Court 1']);
        $date = now()->addDay()->toDateString();

        $booking = $this->service->bookAvailableSlots($venue, 'Camille Mendoza', '+63 917 555 0194', [
            ['court_id' => $court->id, 'date' => $date, 'start_time' => '17:00:00'],
            ['court_id' => $court->id, 'date' => $date, 'start_time' => '18:00:00'],
        ]);

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(BookingType::Hourly, $booking->booking_type);
        $this->assertSame('09175550194', $booking->phone);
        $this->assertStringStartsWith('CP-', $booking->booking_code);
        $this->assertCount(2, $booking->slots);
        $this->assertNotNull($booking->slots[0]->active_lock_key);
        $this->assertNotNull($booking->slots[1]->active_lock_key);

        $this->assertDatabaseHas('audit_logs', [
            'venue_id' => $venue->id,
            'action' => 'booking.confirmed',
            'subject' => "Booking {$booking->booking_code}",
        ]);
    }

    public function test_double_booking_same_slot_throws_slot_already_taken_exception(): void
    {
        $venue = Venue::factory()->create();
        $court = Court::factory()->for($venue)->create();
        $date = now()->addDay()->toDateString();

        $this->service->bookAvailableSlots($venue, 'Player One', '09171112222', [
            ['court_id' => $court->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        $this->expectException(SlotAlreadyTakenException::class);

        $this->service->bookAvailableSlots($venue, 'Player Two', '09183334444', [
            ['court_id' => $court->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);
    }

    public function test_daily_anti_hoarding_cap_is_enforced_across_confirmed_checked_in_and_waitlisted_and_phone_formats(): void
    {
        $venue = Venue::factory()->create(['max_daily_hours_per_player' => 2]);
        $court1 = Court::factory()->for($venue)->create(['name' => 'Court 1']);
        $court2 = Court::factory()->for($venue)->create(['name' => 'Court 2']);
        $date = now()->addDay()->toDateString();

        // Another player holds Court 2 at 18:00 so our test player can waitlist it
        $this->service->bookAvailableSlots($venue, 'Other Player', '09190001111', [
            ['court_id' => $court2->id, 'date' => $date, 'start_time' => '18:00:00'],
        ]);

        // Player uses 1 confirmed hour using 0917 format
        $this->service->bookAvailableSlots($venue, 'Ana Santos', '0917 555 0194', [
            ['court_id' => $court1->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        // Same player uses 1 waitlisted hour using +63 format (now at 2/2 daily cap)
        $this->service->joinSlotWaitlist($court2, $date, '18:00:00', 'Ana Santos', '+63 917-555-0194');

        // Attempting a 3rd hour on the same date with 639... format must be rejected
        $this->expectException(DailyBookingLimitExceededException::class);

        $this->service->bookAvailableSlots($venue, 'Ana Santos', '639175550194', [
            ['court_id' => $court1->id, 'date' => $date, 'start_time' => '19:00:00'],
        ]);
    }

    public function test_waitlist_queue_ordering_cancellation_lock_release_and_manual_owner_promotion(): void
    {
        $venue = Venue::factory()->create();
        $court = Court::factory()->for($venue)->create(['name' => 'Court 1']);
        $owner = User::factory()->courtOwner($venue)->create();
        $date = now()->addDay()->toDateString();

        $primary = $this->service->bookAvailableSlots($venue, 'Primary Player', '09171110001', [
            ['court_id' => $court->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        $wl1 = $this->service->joinSlotWaitlist($court, $date, '17:00:00', 'Waitlist One', '09171110002');
        $wl2 = $this->service->joinSlotWaitlist($court, $date, '17:00:00', 'Waitlist Two', '09171110003');

        $this->assertSame(BookingStatus::Waitlisted, $wl1->status);
        $this->assertSame(1, $wl1->queue_position);
        $this->assertNull($wl1->slots->first()->active_lock_key);

        $this->assertSame(BookingStatus::Waitlisted, $wl2->status);
        $this->assertSame(2, $wl2->queue_position);

        // Primary self-cancels: lock is released, waitlist is NOT auto-promoted
        $this->service->cancelOrMarkNoShow($primary, null, BookingStatus::Cancelled, 'Player self-cancelled');

        $this->assertSame(BookingStatus::Cancelled, $primary->fresh()->status);
        $this->assertNull($primary->slots()->first()->active_lock_key);
        $this->assertSame(BookingStatus::Waitlisted, $wl1->fresh()->status);

        // Court Owner taps "Promote Next in Queue" -> wl1 becomes confirmed and locks slot, wl2 shifts to #1
        $promoted = $this->service->promoteNextInQueue($owner, $court, $date, '17:00:00');

        $this->assertSame($wl1->id, $promoted->id);
        $this->assertSame(BookingStatus::Confirmed, $promoted->status);
        $this->assertNull($promoted->queue_position);
        $this->assertSame(
            BookingSlot::makeActiveLockKey($court->id, $date, '17:00:00'),
            $promoted->slots()->first()->active_lock_key,
        );
        $this->assertSame(1, $wl2->fresh()->queue_position);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'venue_id' => $venue->id,
            'action' => 'waitlist.promoted',
        ]);
    }

    public function test_joining_waitlist_rejects_open_slots_and_duplicate_phone_entries(): void
    {
        $venue = Venue::factory()->create();
        $court = Court::factory()->for($venue)->create();
        $date = now()->addDay()->toDateString();

        try {
            $this->service->joinSlotWaitlist($court, $date, '17:00:00', 'Early Bird', '09170000001');
            $this->fail('Expected SlotNotBookedException for open slot.');
        } catch (SlotNotBookedException) {
            $this->addToAssertionCount(1);
        }

        $this->service->bookAvailableSlots($venue, 'Primary', '09170000001', [
            ['court_id' => $court->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        $this->service->joinSlotWaitlist($court, $date, '17:00:00', 'Waitlister', '09170000002');

        $this->expectException(AlreadyWaitlistedException::class);

        $this->service->joinSlotWaitlist($court, $date, '17:00:00', 'Waitlister Again', '+63 917 000 0002');
    }

    public function test_promoting_from_empty_waitlist_throws_empty_waitlist_exception(): void
    {
        $venue = Venue::factory()->create();
        $court = Court::factory()->for($venue)->create();
        $owner = User::factory()->courtOwner($venue)->create();
        $date = now()->addDay()->toDateString();

        $this->expectException(EmptyWaitlistException::class);

        $this->service->promoteNextInQueue($owner, $court, $date, '17:00:00');
    }

    public function test_check_in_is_idempotent_and_logs_once(): void
    {
        $venue = Venue::factory()->create();
        $court = Court::factory()->for($venue)->create();
        $owner = User::factory()->courtOwner($venue)->create();
        $date = now()->addDay()->toDateString();

        $booking = $this->service->bookAvailableSlots($venue, 'Diego Navarro', '09179998888', [
            ['court_id' => $court->id, 'date' => $date, 'start_time' => '19:00:00'],
        ]);

        $first = $this->service->checkIn($owner, $booking);
        $second = $this->service->checkIn($owner, $first);

        $this->assertSame(BookingStatus::CheckedIn, $second->status);
        $this->assertSame(1, $venue->auditLogs()->where('action', 'booking.checked_in')->count());
    }
}
