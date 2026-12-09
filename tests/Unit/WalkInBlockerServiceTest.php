<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Services\WalkInBlockerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalkInBlockerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_walk_in_block_locks_slot_blocks_public_booking_and_can_be_unblocked(): void
    {
        $business = Business::factory()->create([
            'operating_open_time' => '16:00:00',
            'operating_close_time' => '20:00:00',
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Chair 1']);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now()->addDay()->toDateString();

        $walkInService = app(WalkInBlockerService::class);
        $bookingService = app(SlotBookingService::class);
        $availabilityService = app(SlotAvailabilityService::class);

        $walkIn = $walkInService->blockSlot($owner, $unit, $date, '17:00:00');

        $this->assertSame(BookingType::WalkIn, $walkIn->booking_type);
        $this->assertSame(BookingStatus::Confirmed, $walkIn->status);
        $this->assertNotNull($walkIn->slots->first()->active_lock_key);

        $matrix = $availabilityService->getDailyMatrix($business, $date);
        $this->assertSame('walk_in_blocked', $matrix['units'][0]['slots']['17:00:00']['status']);
        $this->assertSame('available', $matrix['units'][0]['slots']['18:00:00']['status']);

        try {
            $bookingService->bookAvailableSlots($business, 'Guest', '09171234567', [
                ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '17:00:00'],
            ]);
            $this->fail('Expected SlotAlreadyTakenException on walk-in blocked slot.');
        } catch (SlotAlreadyTakenException) {
            $this->addToAssertionCount(1);
        }

        try {
            $bookingService->joinSlotWaitlist($unit, $date, '17:00:00', 'Guest', '09171234567');
            $this->fail('Expected SlotNotBookedException on walk-in blocked slot.');
        } catch (SlotNotBookedException) {
            $this->addToAssertionCount(1);
        }

        $unblocked = $walkInService->unblockSlot($owner, $walkIn);
        $this->assertSame(BookingStatus::Cancelled, $unblocked->status);
        $this->assertNull($unblocked->slots()->first()->active_lock_key);

        $publicBooking = $bookingService->bookAvailableSlots($business, 'Guest', '09171234567', [
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);
        $this->assertSame(BookingStatus::PendingVerification, $publicBooking->status);

        $this->assertDatabaseHas('audit_logs', ['action' => 'walk_in.blocked', 'user_id' => $owner->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'walk_in.unblocked', 'user_id' => $owner->id]);
    }
}
