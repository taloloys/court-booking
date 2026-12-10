<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentDenialReason;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\StaffPermission;
use App\Enums\SubscriptionPaymentStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerPayments;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\SlotBookingService;
use App\Services\WalkInBlockerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesConfirmedBookings;
use Tests\TestCase;

class PaymentVerificationAndHistoryTest extends TestCase
{
    use CreatesConfirmedBookings;
    use RefreshDatabase;

    public function test_public_checkout_rejects_on_site_while_walk_in_blocks_preserve_on_site(): void
    {
        $business = Business::factory()->create([
            'auto_confirm_bookings' => true,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        // Storefront never offers Pay On-Site and rejects tampered on_site payload
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->assertDontSee('Pay On-Site')
            ->call('selectDate', $date)
            ->call('toggleSlot', $unit->id, '09:00:00')
            ->set('customerName', 'Juan Dela Cruz')
            ->set('customerPhone', '09175550111')
            ->set('paymentMethod', PaymentMethod::OnSite->value)
            ->call('confirmBooking')
            ->assertSee('Online reservations require GCash or Maya payment.');

        $this->assertSame(0, Booking::query()->count());

        // Service also rejects OnSite directly
        $service = app(SlotBookingService::class);
        try {
            $service->bookAvailableSlots(
                business: $business,
                customerName: 'Juan Dela Cruz',
                phone: '09175550111',
                requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '09:00:00']],
                paymentMethod: PaymentMethod::OnSite,
            );
            $this->fail('Expected InvalidSlotRequestException for public on_site booking.');
        } catch (InvalidSlotRequestException $e) {
            $this->assertStringContainsString('GCash or Maya', $e->getMessage());
        }

        // Walk-In Blocker still records PaymentMethod::OnSite internally
        $walkIn = app(WalkInBlockerService::class)->blockSlot($owner, $unit, $date, '10:00:00');
        $this->assertSame(PaymentMethod::OnSite, $walkIn->payment_method);
        $this->assertSame(BookingStatus::Confirmed, $walkIn->status);
    }

    public function test_storefront_blocks_booking_when_ewallet_details_are_not_configured(): void
    {
        $business = Business::factory()->create([
            'gcash_account_number' => null,
            'gcash_qr_path' => null,
            'maya_qr_path' => null,
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $unit = BookableUnit::factory()->for($business)->create();

        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->assertSee('Online Booking Unavailable')
            ->call('toggleSlot', $unit->id, '09:00:00')
            ->assertSet('selectedSlots', []);
    }

    public function test_auto_confirm_mode_requires_ref_and_screenshot_before_unlocking_checkin_qr(): void
    {
        Storage::fake();

        $business = Business::factory()->create([
            'auto_confirm_bookings' => true,
            'payment_hold_minutes' => 15,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 350]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        $service = app(SlotBookingService::class);
        $booking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Camille Santos',
            phone: '09171234567',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '09:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        // Starts as pending_verification even in Auto-Confirm mode
        $this->assertSame(BookingStatus::PendingVerification, $booking->status);
        $this->assertNotNull($booking->hold_expires_at);
        $this->assertFalse($booking->canRevealCheckInQr());

        // Check-In QR is hidden on pass and server check-in rejects pending booking
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Check-In QR Locked')
            ->assertDontSee('Scannable QR code for booking')
            ->set('paymentReferenceNumber', 'GCASH-AUTO-991')
            ->call('submitPaymentProof')
            ->assertHasErrors(['paymentProof' => 'required']);

        try {
            $service->checkIn($owner, $booking);
            $this->fail('Expected checkIn to reject pending_verification booking.');
        } catch (InvalidBookingStateException) {
            $this->assertTrue(true);
        }

        // Submitting BOTH reference # and receipt screenshot immediately confirms and unlocks QR
        $receipt = UploadedFile::fake()->image('gcash-receipt.jpg', 800, 1200);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->set('paymentReferenceNumber', 'GCASH-AUTO-991')
            ->set('paymentProof', $receipt)
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Scannable QR code for booking')
            ->assertDontSee('Check-In QR Locked');

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertNotNull($booking->payment_verified_at);
        $this->assertNull($booking->payment_verified_by_user_id);
        $this->assertNull($booking->hold_expires_at);
        $this->assertTrue($booking->isAutoConfirmedPayment());
        Storage::disk()->assertExists((string) $booking->payment_proof_path);

        $this->assertTrue(AuditLog::query()
            ->where('business_id', $business->id)
            ->where('action', 'payment.auto_confirmed')
            ->exists());
    }

    public function test_manual_verification_keeps_qr_locked_stops_expiry_and_unlocks_only_on_approval(): void
    {
        Storage::fake();

        $business = Business::factory()->manualPaymentApproval(15)->create();
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 400]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        $service = app(SlotBookingService::class);
        $booking = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Marco Lim',
            phone: '09181112233',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '11:00:00']],
            paymentMethod: PaymentMethod::Maya,
        );

        $receipt = UploadedFile::fake()->image('maya-receipt.png', 720, 1080);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->set('paymentReferenceNumber', 'MAYA-MAN-551')
            ->set('paymentProof', $receipt)
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Proof Submitted')
            ->assertSee('Awaiting Owner Approval')
            ->assertDontSee('Scannable QR code for booking');

        $booking->refresh();
        $this->assertSame(BookingStatus::PendingVerification, $booking->status);
        $this->assertNotNull($booking->payment_submitted_at);
        $this->assertNull($booking->hold_expires_at);

        // Submitted proof in Manual mode does NOT auto-expire when releaseExpiredHolds runs
        $this->assertSame(0, $service->releaseExpiredHolds($business->id));
        $this->assertSame(BookingStatus::PendingVerification, $booking->fresh()->status);

        // Explicit owner approval unlocks the Check-In QR and records payment_verified_by_user_id
        $service->approvePendingBooking($owner, $booking);

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame($owner->id, $booking->payment_verified_by_user_id);
        $this->assertTrue($booking->isManuallyVerifiedPayment());

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Scannable QR code for booking');
    }

    public function test_direct_owner_approval_without_proof_is_allowed_and_audited(): void
    {
        $business = Business::factory()->manualPaymentApproval(15)->create();
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        $service = app(SlotBookingService::class);
        $hold = $service->bookAvailableSlots(
            business: $business,
            customerName: 'On-Site Settled Guest',
            phone: '09179998877',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '13:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        $approved = $service->approvePendingBooking($owner, $hold);
        $this->assertSame(BookingStatus::Confirmed, $approved->status);
        $this->assertSame($owner->id, $approved->payment_verified_by_user_id);

        $audit = AuditLog::query()
            ->where('business_id', $business->id)
            ->where('action', 'payment.approved')
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue((bool) ($audit->new_values['approved_without_proof'] ?? false));
    }

    public function test_waitlist_promotion_creates_payment_hold_and_lets_customer_choose_ewallet_on_pass(): void
    {
        Storage::fake();

        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        $first = $this->createConfirmedBooking(
            business: $business,
            customerName: 'First Holder',
            phone: '09170000001',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '14:00:00']],
        );

        $service = app(SlotBookingService::class);
        $waitlisted = $service->joinSlotWaitlist($unit, $date, '14:00:00', 'Waitlist Player', '09170000002');
        $service->cancelOrMarkNoShow($first, null, BookingStatus::Cancelled);

        $promoted = $service->promoteNextInQueue($owner, $unit, $date, '14:00:00');
        $this->assertSame($waitlisted->id, $promoted->id);
        $this->assertSame(BookingStatus::PendingVerification, $promoted->status);
        $this->assertNotNull($promoted->hold_expires_at);
        $this->assertFalse($promoted->canRevealCheckInQr());

        $receipt = UploadedFile::fake()->image('waitlist-gcash.jpg', 600, 900);
        Livewire::test(DigitalBookingPass::class, ['booking' => $promoted])
            ->assertSee('Select E-Wallet Used')
            ->set('selectedPaymentMethod', PaymentMethod::GCash->value)
            ->set('paymentReferenceNumber', 'GCASH-WL-777')
            ->set('paymentProof', $receipt)
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Scannable QR code for booking');

        $promoted->refresh();
        $this->assertSame(BookingStatus::Confirmed, $promoted->status);
        $this->assertSame(PaymentMethod::GCash, $promoted->payment_method);
    }

    public function test_owner_agenda_quick_toggle_spot_check_and_unified_denial_modal(): void
    {
        Storage::fake();
        Storage::disk()->put('payment-proofs/spotcheck.jpg', 'fake-image');

        $business = Business::factory()->manualPaymentApproval(15)->create();
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $staffWithVerify = User::factory()->businessStaff($business, [
            StaffPermission::CheckIn->value,
            StaffPermission::VerifyQrPayments->value,
        ])->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        $service = app(SlotBookingService::class);

        // Hold with proof submitted while in Manual mode
        $pendingHold = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Pending Manual Guest',
            phone: '09172223344',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '09:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $pendingHold = $service->submitPaymentProof($pendingHold, 'REF-PENDING-01', 'payment-proofs/spotcheck.jpg');

        // Staff cannot toggle mode
        $this->actingAs($staffWithVerify);
        Livewire::test(OwnerAgenda::class, ['date' => $date])
            ->call('toggleAutoConfirmMode')
            ->assertForbidden();

        // Owner toggles Manual -> Auto-Confirm; does NOT bulk-confirm already-submitted pending hold
        $this->actingAs($owner);
        Livewire::test(OwnerAgenda::class, ['date' => $date])
            ->call('toggleAutoConfirmMode')
            ->assertHasNoErrors();

        $business->refresh();
        $this->assertTrue((bool) $business->auto_confirm_bookings);
        $this->assertSame(BookingStatus::PendingVerification, $pendingHold->fresh()->status);
        $this->assertTrue(AuditLog::query()
            ->where('business_id', $business->id)
            ->where('action', 'settings.auto_confirm_toggled')
            ->exists());

        // Settings page reflects the updated mode & hides Pay On-Site
        Livewire::test(OwnerSettings::class)
            ->assertSet('autoConfirmBookings', true)
            ->assertDontSee('Pay On-Site');

        // Staff with verify_qr_payments CAN reject pending hold via unified modal (requires custom note if Other)
        $this->actingAs($staffWithVerify);
        Livewire::test(OwnerAgenda::class, ['date' => $date])
            ->call('openRejectModal', $pendingHold->id)
            ->set('denialReasonCode', PaymentDenialReason::Other->value)
            ->set('denialCustomNote', '')
            ->call('confirmDenial')
            ->assertHasErrors(['denialCustomNote' => 'required'])
            ->set('denialReasonCode', PaymentDenialReason::WrongAmount->value)
            ->set('denialCustomNote', 'Paid 150 instead of 300')
            ->call('confirmDenial')
            ->assertHasNoErrors();

        $pendingHold->refresh();
        $this->assertSame(BookingStatus::Cancelled, $pendingHold->status);
        $this->assertNotNull($pendingHold->payment_denied_at);
        $this->assertSame($staffWithVerify->id, $pendingHold->payment_denied_by_user_id);
        $this->assertSame('Wrong or insufficient amount paid — Paid 150 instead of 300', $pendingHold->cancelled_reason);
        $this->assertNull(BookingSlot::query()->where('booking_id', $pendingHold->id)->value('active_lock_key'));

        // Customer booking pass displays the denial reason
        Livewire::test(DigitalBookingPass::class, ['booking' => $pendingHold])
            ->assertSee('Payment Denied')
            ->assertSee('Wrong or insufficient amount paid — Paid 150 instead of 300');

        // Auto-confirmed booking exposes View Receipt spot-check in /owner Slot Inspection Drawer
        $confirmedBooking = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Auto Spotcheck Guest',
            phone: '09173334455',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '10:00:00']],
            referenceNumber: 'REF-SPOT-02',
            proofPath: 'payment-proofs/spotcheck.jpg',
        );

        $this->actingAs($owner);
        $slotKey = "{$unit->id}|{$date}|10:00:00";
        Livewire::test(OwnerAgenda::class, ['date' => $date])
            ->call('inspectSlot', $slotKey)
            ->assertSee('Auto-Confirmed')
            ->assertSee('REF-SPOT-02')
            ->assertSee('View Receipt ↗')
            ->call('openDisapproveModal', $confirmedBooking->id)
            ->set('denialReasonCode', PaymentDenialReason::InvalidReceipt->value)
            ->call('confirmDenial')
            ->assertHasNoErrors();

        $confirmedBooking->refresh();
        $this->assertSame(BookingStatus::Cancelled, $confirmedBooking->status);
        $this->assertNotNull($confirmedBooking->payment_denied_at);
        $this->assertSame($owner->id, $confirmedBooking->payment_denied_by_user_id);
        $this->assertSame(PaymentDenialReason::InvalidReceipt->label(), $confirmedBooking->cancelled_reason);
    }

    public function test_owner_payments_page_filters_both_tabs_tenant_isolation_and_staff_lockout(): void
    {
        Storage::fake();
        Storage::disk()->put('payment-proofs/p1.jpg', 'img');
        Storage::disk()->put('subscription-proofs/sub-owner.jpg', 'img');
        Storage::disk()->put('subscription-proofs/sub-other.jpg', 'img');

        $businessA = Business::factory()->activeSubscription(20)->create(['name' => 'Alpha Arena', 'auto_confirm_bookings' => true]);
        $unitA = BookableUnit::factory()->for($businessA)->create(['rate' => 300]);
        $ownerA = User::factory()->businessOwner($businessA)->create();
        $staffA = User::factory()->businessStaff($businessA, [StaffPermission::VerifyQrPayments->value])->create();

        $businessB = Business::factory()->activeSubscription(20)->create(['name' => 'Beta Arena', 'auto_confirm_bookings' => true]);
        $unitB = BookableUnit::factory()->for($businessB)->create(['rate' => 300]);
        $ownerB = User::factory()->businessOwner($businessB)->create();

        $date = now('Asia/Manila')->addDay()->toDateString();
        $service = app(SlotBookingService::class);

        // 1. Auto-confirmed booking (GCash)
        $autoBooking = $this->createConfirmedBooking($businessA, 'Auto Player', '09171110001', [
            ['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '08:00:00'],
        ], PaymentMethod::GCash, 'REF-AUTO-1', 'payment-proofs/p1.jpg');

        // 2. Manually verified booking (Maya)
        $businessA->update(['auto_confirm_bookings' => false]);
        $manualHold = $service->bookAvailableSlots($businessA->fresh(), 'Manual Player', '09171110002', [
            ['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '09:00:00'],
        ], PaymentMethod::Maya);
        $manualHold = $service->submitPaymentProof($manualHold, 'REF-MAN-2', 'payment-proofs/p1.jpg');
        $service->approvePendingBooking($ownerA, $manualHold);

        // 3. Pending hold (GCash)
        $pendingHold = $service->bookAvailableSlots($businessA->fresh(), 'Pending Player', '09171110003', [
            ['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '10:00:00'],
        ], PaymentMethod::GCash);

        // 4. Denied booking
        $deniedHold = $service->bookAvailableSlots($businessA->fresh(), 'Denied Player', '09171110004', [
            ['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '11:00:00'],
        ], PaymentMethod::GCash);
        $service->rejectPendingBooking($ownerA, $deniedHold, PaymentDenialReason::PaymentNotReceived);

        // 5. Expired hold
        $expiredHold = $service->bookAvailableSlots($businessA->fresh(), 'Expired Player', '09171110005', [
            ['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '12:00:00'],
        ], PaymentMethod::GCash);
        $expiredHold->update(['hold_expires_at' => now()->subMinutes(5)]);
        $service->releaseExpiredHolds($businessA->id);

        // 6. Refunded booking
        $refundedBooking = $this->createConfirmedBooking($businessA, 'Refund Player', '09171110006', [
            ['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '13:00:00'],
        ], PaymentMethod::GCash, 'REF-RF-6', 'payment-proofs/p1.jpg');
        $service->requestRefund($refundedBooking, 'Rained out before game');
        $service->resolveRefund($ownerA, $refundedBooking->fresh(), RefundStatus::Approved, 'Sent via GCash');

        // 7. Tenant B booking (must NEVER leak into Business A)
        $otherTenantBooking = $this->createConfirmedBooking($businessB, 'Secret Tenant B', '09179990009', [
            ['bookable_unit_id' => $unitB->id, 'date' => $date, 'start_time' => '08:00:00'],
        ], PaymentMethod::GCash, 'REF-SECRET-B', 'payment-proofs/p1.jpg');

        // Platform Subscription Payments (Tab 2)
        $subA = SubscriptionPayment::query()->create([
            'business_id' => $businessA->id,
            'submitted_by_user_id' => $ownerA->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'GCash',
            'reference_number' => 'SUB-ALPHA-700',
            'proof_path' => 'subscription-proofs/sub-owner.jpg',
            'status' => SubscriptionPaymentStatus::Approved,
            'paid_at' => now(),
            'reviewed_at' => now(),
        ]);

        $subB = SubscriptionPayment::query()->create([
            'business_id' => $businessB->id,
            'submitted_by_user_id' => $ownerB->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'GoTyme',
            'reference_number' => 'SUB-BETA-999',
            'proof_path' => 'subscription-proofs/sub-other.jpg',
            'status' => SubscriptionPaymentStatus::Pending,
            'paid_at' => now(),
        ]);

        // Staff (even with VerifyQrPayments) gets 403 on /owner/payments and owner subscription proof
        $this->actingAs($staffA)->get(route('owner.payments'))->assertForbidden();
        $this->actingAs($staffA)->get(route('owner.subscription-payments.proof', $subA))->assertForbidden();

        // Owner A sees own payments across filters and never sees Business B
        $this->actingAs($ownerA);
        $this->get(route('owner.payments'))->assertOk()->assertSee('Payment History');
        $this->get(route('owner.subscription-payments.proof', $subA))->assertOk();
        $this->get(route('owner.subscription-payments.proof', $subB))->assertForbidden();

        Livewire::test(OwnerPayments::class)
            ->assertSee($autoBooking->booking_code)
            ->assertDontSee($otherTenantBooking->booking_code)
            ->set('statusFilter', 'auto_confirmed')
            ->assertSee($autoBooking->booking_code)
            ->assertDontSee($manualHold->booking_code)
            ->set('statusFilter', 'manually_verified')
            ->assertSee($manualHold->booking_code)
            ->assertDontSee($autoBooking->booking_code)
            ->set('statusFilter', 'pending_verification')
            ->assertSee($pendingHold->booking_code)
            ->assertDontSee($autoBooking->booking_code)
            ->set('statusFilter', 'denied')
            ->assertSee($deniedHold->booking_code)
            ->set('statusFilter', 'expired')
            ->assertSee($expiredHold->booking_code)
            ->set('statusFilter', 'refunded')
            ->assertSee($refundedBooking->booking_code)
            ->set('statusFilter', 'all')
            ->set('methodFilter', 'maya')
            ->assertSee($manualHold->booking_code)
            ->assertDontSee($autoBooking->booking_code)
            ->set('methodFilter', 'all')
            ->set('search', 'REF-AUTO-1')
            ->assertSee($autoBooking->booking_code)
            ->assertDontSee($manualHold->booking_code)
            // Inline Approve on pending hold from /owner/payments
            ->call('resetFilters')
            ->call('approvePayment', $pendingHold->id)
            ->assertHasNoErrors()
            // Switch to Tab 2 (My Platform Subscription Payments)
            ->call('setTab', 'subscriptions')
            ->assertSee('SUB-ALPHA-700')
            ->assertDontSee('SUB-BETA-999');

        $this->assertSame(BookingStatus::Confirmed, $pendingHold->fresh()->status);

        // Suspended owner is redirected to billing-locked
        $suspendedBusiness = Business::factory()->manuallySuspended()->create();
        $suspendedOwner = User::factory()->businessOwner($suspendedBusiness)->create();
        $this->actingAs($suspendedOwner)
            ->get(route('owner.payments'))
            ->assertRedirect(route('owner.billing-locked'));
    }
}
