<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Exceptions\AlreadyWaitlistedException;
use App\Exceptions\DailyBookingLimitExceededException;
use App\Exceptions\DuplicatePaymentReferenceException;
use App\Exceptions\EmptyWaitlistException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Exceptions\SlotNotBookedException;
use App\Models\BookableUnit;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesConfirmedBookings;
use Tests\TestCase;

class SlotBookingServiceTest extends TestCase
{
    use CreatesConfirmedBookings;
    use RefreshDatabase;

    private SlotBookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SlotBookingService::class);
    }

    public function test_instant_confirmation_creates_booking_slots_locks_rates_and_audit_log(): void
    {
        $business = Business::factory()->create(['max_daily_hours_per_customer' => 2, 'auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300.00]);
        $date = now()->addDay()->toDateString();

        $hold = $this->service->bookAvailableSlots($business, 'Camille Mendoza', '+63 917 555 0194', [
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '17:00:00'],
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '18:00:00'],
        ]);

        $this->assertSame(BookingStatus::PendingVerification, $hold->status);
        $this->assertNotNull($hold->hold_expires_at);

        $booking = $this->service->submitPaymentProof($hold, 'GCASH-INSTANT-01', 'payment-proofs/instant.jpg');

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(BookingType::Standard, $booking->booking_type);
        $this->assertSame('09175550194', $booking->phone);
        $this->assertSame(600.0, $booking->total_amount);
        $this->assertStringStartsWith('RL-', $booking->booking_code);
        $this->assertCount(2, $booking->slots);
        $this->assertNotNull($booking->slots[0]->active_lock_key);
        $this->assertNotNull($booking->slots[1]->active_lock_key);

        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'payment.auto_confirmed',
            'subject' => "Booking {$booking->booking_code}",
        ]);
    }

    public function test_manual_qr_approval_mode_creates_hold_blocks_duplicate_reference_and_allows_owner_approval(): void
    {
        $business = Business::factory()->salonSpa()->manualPaymentApproval(15)->create();
        $chair = BookableUnit::factory()->for($business)->create(['name' => 'Chair 1', 'rate' => 450.00]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now()->addDay()->toDateString();

        $hold1 = $this->service->bookAvailableSlots(
            $business,
            'Lea Cruz',
            '09171112222',
            [['bookable_unit_id' => $chair->id, 'date' => $date, 'start_time' => '10:00:00']],
            PaymentMethod::GCash,
        );

        $this->assertSame(BookingStatus::PendingVerification, $hold1->status);
        $this->assertNotNull($hold1->hold_expires_at);
        $this->assertNotNull($hold1->slots->first()->active_lock_key);

        $submitted = $this->service->submitPaymentProof($hold1, 'gcash-ref-1001', 'payment-proofs/receipt.jpg');
        $this->assertSame('GCASH-REF-1001', $submitted->payment_reference_number);
        $this->assertNotNull($submitted->payment_submitted_at);

        // Second customer cannot reuse the same GCash reference number at the same business
        $hold2 = $this->service->bookAvailableSlots(
            $business,
            'Mark Santos',
            '09183334444',
            [['bookable_unit_id' => $chair->id, 'date' => $date, 'start_time' => '11:00:00']],
            PaymentMethod::GCash,
        );

        try {
            $this->service->submitPaymentProof($hold2, 'GCASH-REF-1001', 'payment-proofs/dup.jpg');
            $this->fail('Expected DuplicatePaymentReferenceException.');
        } catch (DuplicatePaymentReferenceException) {
            $this->addToAssertionCount(1);
        }

        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'payment.duplicate_reference_blocked',
        ]);

        // Owner approves hold1 -> Confirmed; rejects hold2 -> Cancelled and slot lock released
        $approved = $this->service->approvePendingBooking($owner, $hold1);
        $this->assertSame(BookingStatus::Confirmed, $approved->status);
        $this->assertNotNull($approved->payment_verified_at);

        $rejected = $this->service->rejectPendingBooking($owner, $hold2, 'No payment received');
        $this->assertSame(BookingStatus::Cancelled, $rejected->status);
        $this->assertNull($rejected->slots()->first()->active_lock_key);
    }

    public function test_expired_payment_hold_releases_slot_lock_automatically(): void
    {
        $business = Business::factory()->manualPaymentApproval(15)->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Studio A']);
        $date = now()->addDay()->toDateString();

        $hold = $this->service->bookAvailableSlots(
            $business,
            'Ghost Booker',
            '09171110000',
            [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '14:00:00']],
            PaymentMethod::Maya,
        );

        // Simulate hold expiration
        $hold->update(['hold_expires_at' => now()->subMinute()]);

        // Next customer books the same slot -> expired hold is released cleanly and new hold succeeds
        $nextBooking = $this->service->bookAvailableSlots(
            $business,
            'Paying Customer',
            '09172220000',
            [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '14:00:00']],
            PaymentMethod::Maya,
        );

        $this->assertSame(BookingStatus::Expired, $hold->fresh()->status);
        $this->assertSame(BookingStatus::PendingVerification, $nextBooking->status);
    }

    public function test_double_booking_same_slot_throws_slot_already_taken_exception(): void
    {
        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create();
        $date = now()->addDay()->toDateString();

        $this->service->bookAvailableSlots($business, 'Customer One', '09171112222', [
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        $this->expectException(SlotAlreadyTakenException::class);

        $this->service->bookAvailableSlots($business, 'Customer Two', '09183334444', [
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);
    }

    public function test_daily_anti_hoarding_cap_is_enforced_across_statuses_and_phone_formats(): void
    {
        $business = Business::factory()->create(['max_daily_hours_per_customer' => 2]);
        $unit1 = BookableUnit::factory()->for($business)->create(['name' => 'Unit 1']);
        $unit2 = BookableUnit::factory()->for($business)->create(['name' => 'Unit 2']);
        $date = now()->addDay()->toDateString();

        $this->service->bookAvailableSlots($business, 'Other Customer', '09190001111', [
            ['bookable_unit_id' => $unit2->id, 'date' => $date, 'start_time' => '18:00:00'],
        ]);

        $this->service->bookAvailableSlots($business, 'Ana Santos', '0917 555 0194', [
            ['bookable_unit_id' => $unit1->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        $this->service->joinSlotWaitlist($unit2, $date, '18:00:00', 'Ana Santos', '+63 917-555-0194');

        $this->expectException(DailyBookingLimitExceededException::class);

        $this->service->bookAvailableSlots($business, 'Ana Santos', '639175550194', [
            ['bookable_unit_id' => $unit1->id, 'date' => $date, 'start_time' => '19:00:00'],
        ]);
    }

    public function test_waitlist_queue_ordering_cancellation_lock_release_and_manual_owner_promotion(): void
    {
        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Room 1']);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now()->addDay()->toDateString();

        $primary = $this->service->bookAvailableSlots($business, 'Primary Customer', '09171110001', [
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        $wl1 = $this->service->joinSlotWaitlist($unit, $date, '17:00:00', 'Waitlist One', '09171110002');
        $wl2 = $this->service->joinSlotWaitlist($unit, $date, '17:00:00', 'Waitlist Two', '09171110003');

        $this->assertSame(BookingStatus::Waitlisted, $wl1->status);
        $this->assertSame(1, $wl1->queue_position);
        $this->assertNull($wl1->slots->first()->active_lock_key);

        $this->service->cancelOrMarkNoShow($primary, null, BookingStatus::Cancelled, 'Self-cancelled');

        $this->assertSame(BookingStatus::Cancelled, $primary->fresh()->status);
        $this->assertNull($primary->slots()->first()->active_lock_key);
        $this->assertSame(BookingStatus::Waitlisted, $wl1->fresh()->status);

        $promoted = $this->service->promoteNextInQueue($owner, $unit, $date, '17:00:00');

        $this->assertSame($wl1->id, $promoted->id);
        $this->assertSame(BookingStatus::PendingVerification, $promoted->status);
        $this->assertNotNull($promoted->hold_expires_at);
        $this->assertNull($promoted->queue_position);
        $this->assertSame(
            BookingSlot::makeActiveLockKey($unit->id, $date, '17:00:00'),
            $promoted->slots()->first()->active_lock_key,
        );
        $this->assertSame(1, $wl2->fresh()->queue_position);
    }

    public function test_joining_waitlist_rejects_open_slots_and_duplicate_phone_entries(): void
    {
        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create();
        $date = now()->addDay()->toDateString();

        try {
            $this->service->joinSlotWaitlist($unit, $date, '17:00:00', 'Early Bird', '09170000001');
            $this->fail('Expected SlotNotBookedException.');
        } catch (SlotNotBookedException) {
            $this->addToAssertionCount(1);
        }

        $this->service->bookAvailableSlots($business, 'Primary', '09170000001', [
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '17:00:00'],
        ]);

        $this->service->joinSlotWaitlist($unit, $date, '17:00:00', 'Waitlister', '09170000002');

        $this->expectException(AlreadyWaitlistedException::class);

        $this->service->joinSlotWaitlist($unit, $date, '17:00:00', 'Waitlister Again', '+63 917 000 0002');
    }

    public function test_promoting_from_empty_waitlist_throws_empty_waitlist_exception(): void
    {
        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create();
        $owner = User::factory()->businessOwner($business)->create();
        $date = now()->addDay()->toDateString();

        $this->expectException(EmptyWaitlistException::class);

        $this->service->promoteNextInQueue($owner, $unit, $date, '17:00:00');
    }

    public function test_check_in_is_idempotent_and_logs_once(): void
    {
        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create();
        $owner = User::factory()->businessOwner($business)->create();
        $date = now()->addDay()->toDateString();

        $booking = $this->createConfirmedBooking($business, 'Diego Navarro', '09179998888', [
            ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '19:00:00'],
        ]);

        $first = $this->service->checkIn($owner, $booking);
        $second = $this->service->checkIn($owner, $first);

        $this->assertSame(BookingStatus::CheckedIn, $second->status);
        $this->assertSame(1, $business->auditLogs()->where('action', 'booking.checked_in')->count());
    }
}
