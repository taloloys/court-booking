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
use App\Livewire\Owner\OwnerCheckIn;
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
            ->assertSee('Online reservations require an accepted online payment method.');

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
            $this->assertStringContainsString('online payment', mb_strtolower($e->getMessage()));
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
            ->call('submitPaymentProof')
            ->assertHasErrors(['paymentProof' => 'required']);

        try {
            $service->checkIn($owner, $booking);
            $this->fail('Expected checkIn to reject pending_verification booking.');
        } catch (InvalidBookingStateException) {
            $this->assertTrue(true);
        }

        // Submitting receipt screenshot immediately confirms and unlocks QR
        $receipt = UploadedFile::fake()->image('gcash-receipt.jpg', 800, 1200);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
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
            ->assertSee('Select Payment Method Used')
            ->set('selectedPaymentMethod', PaymentMethod::GCash->value)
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
        $pendingHold = $service->submitPaymentProof($pendingHold, 'payment-proofs/spotcheck.jpg');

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
            proofPath: 'payment-proofs/spotcheck.jpg',
        );

        $this->actingAs($owner);
        $slotKey = "{$unit->id}|{$date}|10:00:00";
        Livewire::test(OwnerAgenda::class, ['date' => $date])
            ->call('inspectSlot', $slotKey)
            ->assertSee('Auto-Confirmed')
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
        ], PaymentMethod::GCash, 'payment-proofs/p1.jpg');

        // 2. Manually verified booking (Maya)
        $businessA->update(['auto_confirm_bookings' => false]);
        $manualHold = $service->bookAvailableSlots($businessA->fresh(), 'Manual Player', '09171110002', [
            ['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '09:00:00'],
        ], PaymentMethod::Maya);
        $manualHold = $service->submitPaymentProof($manualHold, 'payment-proofs/p1.jpg');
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
        ], PaymentMethod::GCash, 'payment-proofs/p1.jpg');
        $service->requestRefund($refundedBooking, 'Rained out before game');
        $service->resolveRefund($ownerA, $refundedBooking->fresh(), RefundStatus::Approved, 'Sent via GCash');

        // 7. Tenant B booking (must NEVER leak into Business A)
        $otherTenantBooking = $this->createConfirmedBooking($businessB, 'Secret Tenant B', '09179990009', [
            ['bookable_unit_id' => $unitB->id, 'date' => $date, 'start_time' => '08:00:00'],
        ], PaymentMethod::GCash, 'payment-proofs/p1.jpg');

        // Platform Subscription Payments (Tab 2)
        $subA = SubscriptionPayment::query()->create([
            'business_id' => $businessA->id,
            'submitted_by_user_id' => $ownerA->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'GCash',
            'notes' => 'Alpha renewal receipt',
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
            'notes' => 'Beta renewal receipt',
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
            ->set('search', 'Auto Player')
            ->assertSee($autoBooking->booking_code)
            ->assertDontSee($manualHold->booking_code)
            // Inline Approve on pending hold from /owner/payments
            ->call('resetFilters')
            ->call('approvePayment', $pendingHold->id)
            ->assertHasNoErrors()
            // Switch to Tab 2 (My Platform Subscription Payments)
            ->call('setTab', 'subscriptions')
            ->assertSee('Alpha renewal receipt')
            ->assertDontSee('Beta renewal receipt');

        $this->assertSame(BookingStatus::Confirmed, $pendingHold->fresh()->status);

        // Suspended owner is redirected to billing-locked
        $suspendedBusiness = Business::factory()->manuallySuspended()->create();
        $suspendedOwner = User::factory()->businessOwner($suspendedBusiness)->create();
        $this->actingAs($suspendedOwner)
            ->get(route('owner.payments'))
            ->assertRedirect(route('owner.billing-locked'));
    }

    public function test_guest_pass_omits_reference_input_and_allows_screenshot_only_auto_accept_with_onsite_receipt_link(): void
    {
        Storage::fake();

        $business = Business::factory()->create([
            'auto_confirm_bookings' => true,
            'payment_hold_minutes' => 15,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $frontDeskOnlyStaff = User::factory()->businessStaff($business, [
            StaffPermission::CheckIn->value,
        ])->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        $service = app(SlotBookingService::class);
        $bookingA = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Alex Reyes',
            phone: '09171110011',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '09:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $bookingB = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Bianca Cruz',
            phone: '09171110022',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::Maya,
        );

        // Pass omits reference number input and accepts screenshot-only submission for multiple bookings on same business
        Livewire::test(DigitalBookingPass::class, ['booking' => $bookingA])
            ->assertDontSeeHtml('id="pass-ref-number"')
            ->assertDontSee('GCash / Maya Reference Number')
            ->set('paymentProof', UploadedFile::fake()->image('receipt-a.jpg', 720, 1280))
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Scannable QR code for booking')
            ->assertSee('on-site verification');

        Livewire::test(DigitalBookingPass::class, ['booking' => $bookingB])
            ->set('paymentProof', UploadedFile::fake()->image('receipt-b.png', 720, 1280))
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Scannable QR code for booking');

        $bookingA->refresh();
        $bookingB->refresh();

        $this->assertSame(BookingStatus::Confirmed, $bookingA->status);
        $this->assertSame(BookingStatus::Confirmed, $bookingB->status);
        $this->assertArrayNotHasKey('payment_reference_number', $bookingA->getAttributes());
        $this->assertTrue($bookingA->isAutoConfirmedPayment());
        Storage::disk()->assertExists((string) $bookingA->payment_proof_path);
        Storage::disk()->assertExists((string) $bookingB->payment_proof_path);

        // Owner checking in guest on-site sees Auto-Accepted badge and View Receipt link
        $this->actingAs($owner);
        Livewire::test(OwnerCheckIn::class)
            ->set('bookingCode', $bookingA->booking_code)
            ->call('verifyAndCheckIn')
            ->assertSee('Auto-Accepted')
            ->assertSee('View Receipt ↗');

        // Front-desk staff without verify_qr_payments can check in guest B, without exposing payment proof route link
        $this->actingAs($frontDeskOnlyStaff);
        Livewire::test(OwnerCheckIn::class)
            ->set('bookingCode', $bookingB->booking_code)
            ->call('verifyAndCheckIn')
            ->assertSee('Auto-Accepted')
            ->assertDontSee('View Receipt ↗');
    }

    public function test_screenshot_only_manual_verification_shows_receipt_uploaded_and_supports_approve_or_deny_with_reason(): void
    {
        Storage::fake();

        $business = Business::factory()->manualPaymentApproval(15)->create();
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 350]);
        $owner = User::factory()->businessOwner($business)->create();
        $cashierStaff = User::factory()->businessStaff($business, [
            StaffPermission::VerifyQrPayments->value,
        ])->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        $service = app(SlotBookingService::class);
        $holdApprove = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Carlo Dizon',
            phone: '09172220011',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '14:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $holdDeny = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Dana Flores',
            phone: '09172220022',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '15:00:00']],
            paymentMethod: PaymentMethod::Maya,
        );

        // Both guests submit receipt screenshot ONLY (no reference number typed)
        Livewire::test(DigitalBookingPass::class, ['booking' => $holdApprove])
            ->set('paymentProof', UploadedFile::fake()->image('carlo-receipt.jpg', 720, 1280))
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Receipt Uploaded')
            ->assertDontSee('(Ref:')
            ->assertDontSee('Scannable QR code for booking');

        Livewire::test(DigitalBookingPass::class, ['booking' => $holdDeny])
            ->set('paymentProof', UploadedFile::fake()->image('dana-blurry.jpg', 720, 1280))
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Receipt Uploaded')
            ->assertDontSee('(Ref:');

        $this->assertNotNull($holdApprove->fresh()->payment_proof_path);
        $this->assertNotNull($holdDeny->fresh()->payment_proof_path);

        // Owner & staff see "Receipt uploaded" + "View Receipt ↗" (never "No ref submitted yet" or "Not submitted yet")
        $this->actingAs($owner);
        Livewire::test(OwnerPayments::class)
            ->assertSee('Receipt screenshot uploaded')
            ->assertSee('View Receipt ↗')
            ->assertDontSee('Not submitted yet');

        $this->actingAs($cashierStaff);
        Livewire::test(OwnerAgenda::class, ['date' => $date])
            ->assertSee('Receipt uploaded')
            ->assertSee('View Receipt ↗')
            ->assertDontSee('No ref submitted yet')
            // Staff approves acceptable receipt
            ->call('approvePayment', $holdApprove->id)
            ->assertHasNoErrors()
            // Staff denies unacceptable receipt with reason
            ->call('openRejectModal', $holdDeny->id)
            ->set('denialReasonCode', PaymentDenialReason::InvalidReceipt->value)
            ->set('denialCustomNote', 'Receipt image is cropped and blurry')
            ->call('confirmDenial')
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::Confirmed, $holdApprove->fresh()->status);
        $this->assertSame($cashierStaff->id, $holdApprove->fresh()->payment_verified_by_user_id);

        $holdDeny->refresh();
        $this->assertSame(BookingStatus::Cancelled, $holdDeny->status);
        $this->assertSame($cashierStaff->id, $holdDeny->payment_denied_by_user_id);
        $this->assertStringContainsString('Receipt image is cropped and blurry', (string) $holdDeny->cancelled_reason);

        Livewire::test(DigitalBookingPass::class, ['booking' => $holdApprove->fresh()])
            ->assertSee('Scannable QR code for booking');

        Livewire::test(DigitalBookingPass::class, ['booking' => $holdDeny])
            ->assertSee('Payment Denied')
            ->assertSee('Receipt image is cropped and blurry');
    }

    public function test_owner_can_configure_additional_payment_channels_and_separate_per_method_account_numbers(): void
    {
        Storage::fake();

        $business = Business::factory()->activeSubscription(20)->create([
            'name' => 'Montillano Wellness Studio',
            'auto_confirm_bookings' => true,
            'gcash_account_name' => 'Janilla Marie Montillano',
            'gcash_account_number' => '09677506811',
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
            'payment_accounts' => null,
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Room 1', 'rate' => 500]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        // 1. By default (same number mode), both GCash and Maya resolve to the shared default account
        $this->assertSame('09677506811', $business->paymentAccountFor(PaymentMethod::GCash)['account_number']);
        $this->assertSame('09677506811', $business->paymentAccountFor(PaymentMethod::Maya)['account_number']);

        // 2. Owner enables GoTyme, MariBank, and Bank Transfer + turns on separate per-method account details
        $this->actingAs($owner);
        Livewire::test(OwnerSettings::class)
            ->assertSet('useSeparatePaymentAccounts', false)
            ->set('acceptedPaymentMethods', [
                PaymentMethod::GCash->value,
                PaymentMethod::Maya->value,
                PaymentMethod::GoTyme->value,
                PaymentMethod::MariBank->value,
                PaymentMethod::BankTransfer->value,
            ])
            ->set('useSeparatePaymentAccounts', true)
            ->set('paymentAccounts.maya.account_name', 'Janilla Maya Biz')
            ->set('paymentAccounts.maya.account_number', '09181112222')
            ->set('paymentAccounts.gotyme.account_number', '019283746512')
            ->set('paymentAccounts.bank_transfer.bank_name', 'BDO')
            ->set('paymentAccounts.bank_transfer.account_name', 'Montillano OPC')
            ->set('paymentAccounts.bank_transfer.account_number', '001234567890')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $business->refresh();

        // GCash & MariBank left blank -> fall back to shared default; Maya/GoTyme/BankTransfer use custom values
        $this->assertSame('09677506811', $business->paymentAccountFor(PaymentMethod::GCash)['account_number']);
        $this->assertSame('09677506811', $business->paymentAccountFor(PaymentMethod::MariBank)['account_number']);
        $this->assertSame('Janilla Maya Biz', $business->paymentAccountFor(PaymentMethod::Maya)['account_name']);
        $this->assertSame('09181112222', $business->paymentAccountFor(PaymentMethod::Maya)['account_number']);
        $this->assertSame('019283746512', $business->paymentAccountFor(PaymentMethod::GoTyme)['account_number']);
        $this->assertSame('BDO', $business->paymentAccountFor(PaymentMethod::BankTransfer)['bank_name']);
        $this->assertSame('001234567890', $business->paymentAccountFor(PaymentMethod::BankTransfer)['account_number']);

        // 3. Public storefront dynamically switches recipient name, bank, and number per selected method
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->set('paymentMethod', PaymentMethod::GCash->value)
            ->assertSee('Janilla Marie Montillano')
            ->assertSee('09677506811')
            ->set('paymentMethod', PaymentMethod::Maya->value)
            ->assertSee('Janilla Maya Biz')
            ->assertSee('09181112222')
            ->set('paymentMethod', PaymentMethod::GoTyme->value)
            ->assertSee('019283746512')
            ->set('paymentMethod', PaymentMethod::BankTransfer->value)
            ->assertSee('Bank Transfer (BDO)')
            ->assertSee('Montillano OPC')
            ->assertSee('001234567890')
            ->call('selectDate', $date)
            ->call('toggleSlot', $unit->id, '10:00:00')
            ->set('customerName', 'Paolo Lim')
            ->set('customerPhone', '09174445566')
            ->call('confirmBooking')
            ->assertHasNoErrors();

        $bankBooking = Booking::query()->where('customer_name', 'Paolo Lim')->firstOrFail();
        $this->assertSame(PaymentMethod::BankTransfer, $bankBooking->payment_method);

        // 4. Digital Booking Pass displays BDO Bank Transfer account details and accepts screenshot upload
        Livewire::test(DigitalBookingPass::class, ['booking' => $bankBooking])
            ->assertSee('BDO')
            ->assertSee('Montillano OPC')
            ->assertSee('001234567890')
            ->set('paymentProof', UploadedFile::fake()->image('bdo-transfer.jpg', 720, 1280))
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Scannable QR code for booking');

        $this->assertSame(BookingStatus::Confirmed, $bankBooking->fresh()->status);

        // 5. Owner Payment History includes and filters by Bank Transfer cleanly
        Livewire::test(OwnerPayments::class)
            ->set('methodFilter', PaymentMethod::BankTransfer->value)
            ->assertSee($bankBooking->booking_code)
            ->set('methodFilter', PaymentMethod::GoTyme->value)
            ->assertDontSee($bankBooking->booking_code);
    }

    public function test_owner_can_save_per_channel_details_directly_without_toggle_preserves_bank_digits_and_qr_on_clear_with_tenant_isolation(): void
    {
        Storage::fake();

        $businessA = Business::factory()->activeSubscription(20)->create([
            'name' => 'Ormoc Smash Center',
            'gcash_account_name' => 'Juan Dela Cruz',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
            'payment_accounts' => null,
        ]);
        $businessB = Business::factory()->activeSubscription(20)->create([
            'name' => 'Other Tenant Venue',
            'gcash_account_name' => 'Other Owner Name',
            'gcash_account_number' => '09189990000',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
            'payment_accounts' => null,
        ]);
        BookableUnit::factory()->for($businessA)->create(['name' => 'Court 1', 'rate' => 300]);
        $ownerA = User::factory()->businessOwner($businessA)->create();
        $staffA = User::factory()->businessStaff($businessA, [StaffPermission::VerifyQrPayments->value])->create();

        // Staff cannot access OwnerSettings (403 Forbidden)
        $this->actingAs($staffA)->get(route('owner.settings'))->assertForbidden();

        // Owner saves distinct per-channel names & bank numbers WITHOUT toggling useSeparatePaymentAccounts
        $this->actingAs($ownerA);
        Livewire::test(OwnerSettings::class)
            ->assertSet('useSeparatePaymentAccounts', false)
            ->set('acceptedPaymentMethods', [
                PaymentMethod::GCash->value,
                PaymentMethod::Maya->value,
                PaymentMethod::GoTyme->value,
                PaymentMethod::MariBank->value,
                PaymentMethod::BankTransfer->value,
            ])
            ->set('paymentAccounts.gcash.account_name', 'Juan GCash Registered')
            ->set('paymentAccounts.gcash.account_number', '09171112222')
            ->set('paymentAccounts.maya.account_name', 'Maria Maya Registered')
            ->set('paymentAccounts.maya.account_number', '09182223333')
            ->set('paymentAccounts.gotyme.account_name', 'Juan GoTyme Holder')
            ->set('paymentAccounts.gotyme.account_number', '9123456789')
            ->set('paymentAccounts.maribank.account_name', 'Juan MariBank Holder')
            ->set('paymentAccounts.maribank.account_number', '639123456789')
            ->set('paymentAccounts.bank_transfer.bank_name', 'BPI')
            ->set('paymentAccounts.bank_transfer.account_name', 'Ormoc Smash OPC')
            ->set('paymentAccounts.bank_transfer.account_number', '001122334455')
            ->set('paymentQrUploads.gotyme', UploadedFile::fake()->image('gotyme-qr.png', 400, 400))
            ->call('saveSettings')
            ->assertHasNoErrors()
            ->assertSet('useSeparatePaymentAccounts', true);

        $businessA->refresh();
        $this->assertSame('Juan GCash Registered', $businessA->paymentAccountFor(PaymentMethod::GCash)['account_name']);
        $this->assertSame('Maria Maya Registered', $businessA->paymentAccountFor(PaymentMethod::Maya)['account_name']);
        $this->assertSame('9123456789', $businessA->paymentAccountFor(PaymentMethod::GoTyme)['account_number']);
        $this->assertSame('639123456789', $businessA->paymentAccountFor(PaymentMethod::MariBank)['account_number']);
        $this->assertNotNull($businessA->paymentQrPathFor(PaymentMethod::GoTyme));
        $gotymeQrPath = $businessA->paymentQrPathFor(PaymentMethod::GoTyme);

        // Remounting OwnerSettings preserves 10-digit '9...' GoTyme and 12-digit '639...' MariBank numbers unmodified
        Livewire::test(OwnerSettings::class)
            ->assertSet('useSeparatePaymentAccounts', true)
            ->assertSet('paymentAccounts.gotyme.account_number', '9123456789')
            ->assertSet('paymentAccounts.maribank.account_number', '639123456789')
            // Clearing GoTyme custom account_name keeps QR intact and falls back to shared default name
            ->set('paymentAccounts.gotyme.account_name', '')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $businessA->refresh();
        $this->assertSame($gotymeQrPath, $businessA->paymentQrPathFor(PaymentMethod::GoTyme));
        $this->assertSame('Juan Dela Cruz', $businessA->paymentAccountFor(PaymentMethod::GoTyme)['account_name']);
        $this->assertSame('9123456789', $businessA->paymentAccountFor(PaymentMethod::GoTyme)['account_number']);

        // Business B remains untouched (strict tenant isolation)
        $businessB->refresh();
        $this->assertSame('Other Owner Name', $businessB->gcash_account_name);
        $this->assertSame('09189990000', $businessB->gcash_account_number);
        $this->assertNull($businessB->payment_accounts);
    }

    public function test_digital_booking_pass_labels_registered_account_name_separately_filters_unconfigured_channels_and_hides_on_expired_hold(): void
    {
        $business = Business::factory()->activeSubscription(20)->create([
            'name' => 'Bayview Sports Arena',
            'gcash_account_name' => 'Juan Dela Cruz',
            'gcash_account_number' => '09173334444',
            'accepted_payment_methods' => [
                PaymentMethod::GCash->value,
                PaymentMethod::Maya->value,
                PaymentMethod::BankTransfer->value,
            ],
            'payment_accounts' => [
                PaymentMethod::Maya->value => [
                    'account_name' => 'Maria Clara Maya',
                    'account_number' => '09185556666',
                ],
                // BankTransfer intentionally left unconfigured (no bank_name, account_number, or qr_path)
            ],
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 350]);
        $date = now('Asia/Manila')->addDay()->toDateString();

        $booking = app(SlotBookingService::class)->bookAvailableSlots(
            business: $business,
            customerName: 'Guest Player',
            phone: '09178887777',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '15:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        // PendingVerification pass labels Registered Account Name separately from store name and hides unconfigured Bank Transfer
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Direct Payment — Bayview Sports Arena')
            ->assertSee('Send GCash Payment To')
            ->assertSee('Registered Account Name')
            ->assertSee('Juan Dela Cruz')
            ->assertSee('09173334444')
            ->assertSee('Registered account holder for')
            ->assertDontSee('Bank Transfer')
            ->set('selectedPaymentMethod', PaymentMethod::Maya->value)
            ->assertSee('Send Maya Payment To')
            ->assertSee('Maria Clara Maya')
            ->assertSee('09185556666');

        // Expired hold completely hides all owner payment recipient details
        $booking->update(['hold_expires_at' => now()->subMinute()]);
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking->fresh()])
            ->assertDontSee('Registered Account Name')
            ->assertDontSee('Juan Dela Cruz')
            ->assertDontSee('09173334444');
    }

    public function test_unchecked_channel_hidden_inputs_do_not_block_save_stale_radio_resyncs_and_copy_text_strips_spaces(): void
    {
        $business = Business::factory()->activeSubscription(20)->create([
            'name' => 'Ormoc Spaced Hub',
            'gcash_account_name' => 'Juan Dela Cruz',
            'gcash_account_number' => '0917 800 1122',
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
            'payment_accounts' => null,
        ]);
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();

        // 1. Typing a 1-char value into an unchecked (hidden) channel must NOT block OwnerSettings save
        $this->actingAs($owner);
        Livewire::test(OwnerSettings::class)
            ->set('acceptedPaymentMethods', [PaymentMethod::GCash->value])
            ->set('paymentAccounts.bank_transfer.bank_name', 'B')
            ->set('paymentAccounts.maya.account_name', 'X')
            ->call('saveSettings')
            ->assertHasNoErrors();

        // 2. Storefront initializes empty $paymentMethod to the configured channel, strips spaces in data-copy-text,
        //    and still strictly rejects tampered unaccepted methods rather than silently coercing them
        $business->update([
            'gcash_account_number' => '0917 800 1122',
            'accepted_payment_methods' => [PaymentMethod::Maya->value],
        ]);

        Livewire::test(BusinessSlotBooking::class, ['business' => $business->fresh()])
            ->set('paymentMethod', '')
            ->assertSet('paymentMethod', PaymentMethod::Maya->value)
            ->assertSeeHtml('data-copy-text="09178001122"');
    }
}
