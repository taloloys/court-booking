<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\BookableUnit;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RescheduleAndRefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_reschedule_more_than_one_hour_before_start_and_transfers_atomic_lock(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'auto_confirm_bookings' => true,
        ]);
        $court1 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        $court2 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 2', 'rate' => 350]);

        $service = app(SlotBookingService::class);
        $booking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Alex Reyes',
            phone: '09171234567',
            requestedSlots: [[
                'bookable_unit_id' => $court1->id,
                'date' => '2026-12-10',
                'start_time' => '15:00:00',
            ]],
            paymentMethod: PaymentMethod::OnSite,
        );

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->call('openReschedulePanel')
            ->set('rescheduleDate', '2026-12-11')
            ->set('rescheduleUnitId', $court2->id)
            ->call('toggleRescheduleTime', '17:00:00')
            ->set('rescheduleReason', 'Team running late')
            ->call('confirmReschedule')
            ->assertHasNoErrors();

        $fresh = $booking->fresh('slots');
        $this->assertSame(1, $fresh->reschedule_count);
        $this->assertSame(350.0, $fresh->total_amount);
        $this->assertCount(1, $fresh->slots);
        $this->assertSame($court2->id, $fresh->slots->first()->bookable_unit_id);
        $this->assertSame('17:00:00', BookingSlot::normalizeTime((string) $fresh->slots->first()->start_time));

        // Old slot lock is released and new slot lock is held
        $oldKey = BookingSlot::makeActiveLockKey($court1->id, '2026-12-10', '15:00:00');
        $newKey = BookingSlot::makeActiveLockKey($court2->id, '2026-12-11', '17:00:00');
        $this->assertDatabaseMissing('booking_slots', ['active_lock_key' => $oldKey]);
        $this->assertDatabaseHas('booking_slots', ['booking_id' => $booking->id, 'active_lock_key' => $newKey]);
    }

    public function test_guest_is_blocked_within_one_hour_cutoff_while_owner_rain_override_succeeds(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 14:20:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'auto_confirm_bookings' => true,
        ]);
        $court1 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $otherBusiness = Business::factory()->create();
        $otherOwner = User::factory()->businessOwner($otherBusiness)->create();

        $service = app(SlotBookingService::class);
        $booking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Bianca Cruz',
            phone: '09181234567',
            requestedSlots: [[
                'bookable_unit_id' => $court1->id,
                'date' => '2026-12-10',
                'start_time' => '15:00:00', // only 40 minutes away!
            ]],
            paymentMethod: PaymentMethod::OnSite,
        );

        // Guest self-reschedule blocked (< 60 minutes)
        $this->assertFalse($booking->canGuestReschedule());
        try {
            $service->rescheduleBooking($booking, $court1, '2026-12-11', ['18:00:00'], actor: null);
            $this->fail('Expected InvalidBookingStateException for <1h guest reschedule.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('at least 1 hour before', $e->getMessage());
        }

        // Cross-tenant owner cannot reschedule another business's booking
        $this->expectException(AuthorizationException::class);
        try {
            $service->rescheduleBooking($booking, $court1, '2026-12-11', ['18:00:00'], actor: $otherOwner);
        } finally {
            // Legitimate owner weather override succeeds even within 1-hour window
            $moved = $service->rescheduleBooking(
                booking: $booking,
                targetUnit: $court1,
                targetDate: '2026-12-11',
                targetStartTimes: ['18:00:00'],
                actor: $owner,
                reason: 'Heavy rain on outdoor court',
            );
            $this->assertSame(1, $moved->reschedule_count);
            $this->assertSame('Heavy rain on outdoor court', $moved->reschedule_reason);
            $this->assertDatabaseHas('audit_logs', [
                'business_id' => $business->id,
                'action' => 'booking.owner_rescheduled',
            ]);
        }
    }

    public function test_customer_refund_request_and_owner_approval_releases_slot_and_logs_audit(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->create(['business_id' => $business->id, 'rate' => 450]);
        $owner = User::factory()->businessOwner($business)->create();

        $service = app(SlotBookingService::class);
        $booking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Carlo Dizon',
            phone: '09172223333',
            requestedSlots: [[
                'bookable_unit_id' => $unit->id,
                'date' => '2026-12-10',
                'start_time' => '16:00:00',
            ]],
            paymentMethod: PaymentMethod::GCash,
        );

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->call('openRefundPanel')
            ->set('refundReason', 'Family emergency came up today')
            ->call('submitRefundRequest')
            ->assertHasNoErrors();

        $this->assertSame(RefundStatus::Requested, $booking->fresh()->refund_status);

        $this->actingAs($owner);
        Livewire::test(OwnerAgenda::class)
            ->assertSee('Refund Request')
            ->call('openRefundModal', $booking->id)
            ->set('refundNotes', 'Sent ₱450 back via GCash')
            ->call('approveRefundRequest');

        $fresh = $booking->fresh('slots');
        $this->assertSame(RefundStatus::Approved, $fresh->refund_status);
        $this->assertSame(BookingStatus::Cancelled, $fresh->status);
        $this->assertNull($fresh->slots->first()->active_lock_key);
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'booking.refund_approved',
        ]);
    }

    public function test_owner_can_disapprove_auto_confirmed_booking_anytime(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->create(['business_id' => $business->id, 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();

        $booking = app(SlotBookingService::class)->bookAvailableSlots(
            business: $business,
            customerName: 'Dina Lim',
            phone: '09173334444',
            requestedSlots: [[
                'bookable_unit_id' => $unit->id,
                'date' => '2026-12-10',
                'start_time' => '18:00:00',
            ]],
            paymentMethod: PaymentMethod::GCash,
        );

        $this->assertSame(BookingStatus::Confirmed, $booking->status);

        $this->actingAs($owner);
        Livewire::test(OwnerAgenda::class)
            ->call('openDisapproveModal', $booking->id)
            ->set('disapproveReason', 'Fake receipt detected on verification')
            ->call('confirmDisapproveBooking')
            ->assertHasNoErrors();

        $fresh = $booking->fresh('slots');
        $this->assertSame(BookingStatus::Cancelled, $fresh->status);
        $this->assertSame('Fake receipt detected on verification', $fresh->cancelled_reason);
        $this->assertNull($fresh->slots->first()->active_lock_key);
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'booking.owner_disapproved',
        ]);
    }

    public function test_guest_cannot_self_reschedule_online_paid_booking_to_higher_rate_unit_while_owner_can(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'auto_confirm_bookings' => true,
        ]);
        $standardCourt = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Outdoor Court', 'rate' => 200]);
        $vipCourt = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'VIP Indoor Court', 'rate' => 1200]);
        $owner = User::factory()->businessOwner($business)->create();

        $service = app(SlotBookingService::class);
        $booking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Elena Ramos',
            phone: '09174445555',
            requestedSlots: [[
                'bookable_unit_id' => $standardCourt->id,
                'date' => '2026-12-10',
                'start_time' => '15:00:00',
            ]],
            paymentMethod: PaymentMethod::GCash,
        );

        try {
            $service->rescheduleBooking($booking, $vipCourt, '2026-12-11', ['17:00:00'], actor: null);
            $this->fail('Expected InvalidSlotRequestException when guest upgrades online-paid booking to higher-rate unit.');
        } catch (InvalidSlotRequestException $e) {
            $this->assertStringContainsString('higher-rate resource', $e->getMessage());
        }

        // Total amount and original slot remain unchanged
        $this->assertSame(200.0, $booking->fresh()->total_amount);

        // Owner override can still move to higher-rate unit
        $moved = $service->rescheduleBooking($booking, $vipCourt, '2026-12-11', ['17:00:00'], actor: $owner, reason: 'Customer paid upgrade difference');
        $this->assertSame(1200.0, $moved->total_amount);
        $this->assertSame(1, $moved->reschedule_count);
    }

    public function test_unpaid_on_site_bookings_cannot_request_refund_and_declined_refunds_cannot_be_overwritten(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->create(['business_id' => $business->id, 'rate' => 350]);
        $owner = User::factory()->businessOwner($business)->create();
        $service = app(SlotBookingService::class);

        // 1. Unpaid on-site confirmed booking is not eligible for refund request
        $onSiteBooking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Gino Santos',
            phone: '09175556666',
            requestedSlots: [[
                'bookable_unit_id' => $unit->id,
                'date' => '2026-12-10',
                'start_time' => '15:00:00',
            ]],
            paymentMethod: PaymentMethod::OnSite,
        );

        $this->assertFalse($onSiteBooking->canRequestRefund());

        try {
            $service->requestRefund($onSiteBooking, 'Want a refund even though I never paid');
            $this->fail('Expected InvalidBookingStateException for unpaid on-site booking refund request.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('not eligible for a refund', $e->getMessage());
        }

        // 2. Online-paid booking with a pending refund cannot be rescheduled, and once declined cannot be overwritten
        $gcashBooking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Hanna Reyes',
            phone: '09176667777',
            requestedSlots: [[
                'bookable_unit_id' => $unit->id,
                'date' => '2026-12-10',
                'start_time' => '16:00:00',
            ]],
            paymentMethod: PaymentMethod::GCash,
        );

        $requested = $service->requestRefund($gcashBooking, 'Schedule changed unexpectedly');
        $this->assertFalse($requested->canGuestReschedule());

        $declined = $service->resolveRefund($owner, $requested, RefundStatus::Rejected, 'Outside 24-hour refund policy');
        $this->assertSame(RefundStatus::Rejected, $declined->refund_status);
        $this->assertFalse($declined->canRequestRefund());

        try {
            $service->requestRefund($declined, 'Trying to re-submit and wipe owner decline note');
            $this->fail('Expected InvalidBookingStateException when re-submitting a declined refund request.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('not eligible for a refund', $e->getMessage());
        }

        $this->assertSame(RefundStatus::Rejected, $declined->fresh()->refund_status);
        $this->assertSame('Outside 24-hour refund policy', $declined->fresh()->refund_notes);
    }
}
