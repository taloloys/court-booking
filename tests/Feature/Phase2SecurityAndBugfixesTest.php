<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\GroupSessionStatus;
use App\Enums\PaymentDenialReason;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\RegistrationStatus;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerCheckIn;
use App\Livewire\Owner\OwnerPayments;
use App\Livewire\Owner\OwnerReports;
use App\Livewire\Owner\OwnerSessions;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\DigitalBookingPass;
use App\Livewire\Public\GroupSessionBoard;
use App\Livewire\Public\PartnerApplicationForm;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\GroupSessionRegistration;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\DirectorySearchParser;
use App\Services\GroupSessionService;
use App\Services\OwnerPaymentHistoryService;
use App\Services\OwnerReportService;
use App\Services\PartnerApplicationService;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Services\WalkInBlockerService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2SecurityAndBugfixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_application_throttles_failed_email_probes_and_uses_neutral_error(): void
    {
        RateLimiter::clear('partner-application:127.0.0.1');
        User::factory()->create(['email' => 'secret-admin@myres.test']);

        for ($i = 0; $i < 5; $i++) {
            $component = Livewire::test(PartnerApplicationForm::class)
                ->set('businessName', "Probe Biz {$i}")
                ->set('unitsCount', '2')
                ->set('startingRate', '500')
                ->set('address', 'Real St., Ormoc City')
                ->set('contactName', 'Probe User')
                ->set('contactPhone', '09171234567')
                ->set('contactEmail', 'secret-admin@myres.test')
                ->set('ownerPassword', 'ProbePass123!')
                ->set('ownerPasswordConfirmation', 'ProbePass123!')
                ->call('submit')
                ->assertHasErrors(['contactEmail'])
                ->assertSee('cannot be used for a new application right now')
                ->assertDontSee('already registered to an existing account')
                // Plaintext password must be scrubbed from Livewire snapshot/state immediately
                ->assertSet('ownerPassword', '')
                ->assertSet('ownerPasswordConfirmation', '');

            $this->assertStringNotContainsString('ProbePass123!', json_encode($component->snapshot) ?: '');
        }

        // 6th attempt is blocked by rate limiter before validation runs
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Probe Biz 6')
            ->set('unitsCount', '2')
            ->set('startingRate', '500')
            ->set('address', 'Real St., Ormoc City')
            ->set('contactName', 'Probe User')
            ->set('contactPhone', '09171234567')
            ->set('contactEmail', 'new-email@example.test')
            ->set('ownerPassword', 'ProbePass123!')
            ->set('ownerPasswordConfirmation', 'ProbePass123!')
            ->call('submit')
            ->assertSee('Too many applications submitted recently');
    }

    public function test_partner_application_rejects_whitespace_passwords_blocks_duplicate_pending_email_and_purges_hash_on_review(): void
    {
        RateLimiter::clear('partner-application:127.0.0.1');
        $admin = User::factory()->superAdmin()->create();

        // Whitespace-only password is rejected
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Space Pass Venue')
            ->set('unitsCount', '1')
            ->set('startingRate', '300')
            ->set('address', 'Main Ave., Ormoc City')
            ->set('contactName', 'Juan Cruz')
            ->set('contactPhone', '09171234567')
            ->set('contactEmail', 'juan@spacepass.ph')
            ->set('ownerPassword', '        ')
            ->set('ownerPasswordConfirmation', '        ')
            ->call('submit')
            ->assertHasErrors(['ownerPassword'])
            ->assertSet('ownerPassword', '')
            ->assertSet('ownerPasswordConfirmation', '');

        // Valid application preserves leading/trailing password spaces without trimming
        $app1 = app(PartnerApplicationService::class)->submitApplication([
            'business_name' => 'Alpha Court Hub',
            'category' => 'sports_court',
            'unit_label' => 'Court',
            'units_count' => 2,
            'starting_rate' => 300,
            'address' => 'Alpha St., Ormoc City',
            'contact_name' => 'Alpha Owner',
            'contact_phone' => '09171112222',
            'contact_email' => 'shared@partner.ph',
            'owner_password' => ' PassWithSpace1! ',
        ]);

        // Duplicate pending email is blocked inside service transaction
        try {
            app(PartnerApplicationService::class)->submitApplication([
                'business_name' => 'Beta Court Hub',
                'category' => 'sports_court',
                'unit_label' => 'Court',
                'units_count' => 1,
                'starting_rate' => 300,
                'address' => 'Beta St., Ormoc City',
                'contact_name' => 'Beta Owner',
                'contact_phone' => '09173334444',
                'contact_email' => 'SHARED@PARTNER.PH',
                'owner_password' => 'OtherPass123!',
            ]);
            $this->fail('Expected duplicate pending email to throw DomainException.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('cannot be used for a new application', $e->getMessage());
        }

        // Approving purges owner_password hash from partner_applications and keeps exact untrimmed password on User
        $business = app(PartnerApplicationService::class)->approveApplication($admin, $app1, null);
        $this->assertNull($app1->fresh()->owner_password);

        $owner = User::query()->where('email', 'shared@partner.ph')->firstOrFail();
        $this->assertSame($business->id, $owner->business_id);
        $this->assertTrue(Hash::check(' PassWithSpace1! ', $owner->password));

        // Rejecting also purges owner_password hash from partner_applications
        $app2 = app(PartnerApplicationService::class)->submitApplication([
            'business_name' => 'Gamma Court Hub',
            'category' => 'sports_court',
            'unit_label' => 'Court',
            'units_count' => 1,
            'starting_rate' => 300,
            'address' => 'Gamma St., Ormoc City',
            'contact_name' => 'Gamma Owner',
            'contact_phone' => '09175556666',
            'contact_email' => 'gamma@partner.ph',
            'owner_password' => 'GammaPass123!',
        ]);
        $this->assertNotNull($app2->owner_password);

        app(PartnerApplicationService::class)->rejectApplication($admin, $app2, 'Incomplete docs');
        $this->assertNull($app2->fresh()->owner_password);
    }

    public function test_password_reset_enforces_max_length_hides_deactivated_status_without_valid_token_and_revokes_sessions(): void
    {
        $inactive = User::factory()->create([
            'email' => 'inactive@myres.test',
            'is_active' => false,
        ]);

        // Oversized password rejected server-side
        $longPass = str_repeat('A', 129);
        $this->post(route('password.update'), [
            'token' => 'fake-token',
            'email' => $inactive->email,
            'password' => $longPass,
            'password_confirmation' => $longPass,
        ])->assertSessionHasErrors('password');

        // Invalid token must NOT reveal deactivated account status
        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $inactive->email,
            'password' => 'NewValidPass123!',
            'password_confirmation' => 'NewValidPass123!',
        ]);
        $response->assertSessionHasErrors('email');
        $this->assertStringNotContainsString(
            'deactivated',
            strtolower((string) session('errors')->first('email')),
        );

        // Valid token for deactivated user IS rejected and token is deleted
        $inactiveToken = Password::broker()->createToken($inactive);
        $this->post(route('password.update'), [
            'token' => $inactiveToken,
            'email' => $inactive->email,
            'password' => 'NewValidPass123!',
            'password_confirmation' => 'NewValidPass123!',
        ])->assertSessionHasErrors('email');
        $this->assertFalse(Password::broker()->tokenExists($inactive, $inactiveToken));

        // Active user password reset clears database sessions
        $active = User::factory()->create(['email' => 'active@myres.test']);
        $origDriver = config('session.driver');
        config(['session.driver' => 'database']);

        try {
            DB::table('sessions')->insert([
                'id' => 'sess-to-revoke-123',
                'user_id' => $active->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'TestBrowser',
                'payload' => base64_encode('test'),
                'last_activity' => now()->timestamp,
            ]);

            $token = Password::broker()->createToken($active);
            $this->post(route('password.update'), [
                'token' => $token,
                'email' => $active->email,
                'password' => 'BrandNewPass99!',
                'password_confirmation' => 'BrandNewPass99!',
            ])->assertRedirect(route('login'));

            $this->assertDatabaseMissing('sessions', ['id' => 'sess-to-revoke-123']);
        } finally {
            config(['session.driver' => $origDriver]);
        }
    }

    public function test_open_play_online_payment_pass_manual_approval_checkin_and_reports_work_end_to_end(): void
    {
        $business = Business::factory()->create([
            'auto_confirm_bookings' => false,
            'gcash_account_name' => 'Smash Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $court1 = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $session = app(GroupSessionService::class)->createSession(
            actor: $owner,
            business: $business,
            unit: $court1,
            title: 'Friday Night Open Play',
            sessionDate: $tomorrow,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 8,
            ratePerParticipant: 150,
            batchSize: 4,
            allowPayAtCourt: false,
        );

        // Player registers online via GCash
        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('participantName', 'Alex Rivera')
            ->set('contact', '09171110001')
            ->set('paymentChoice', PaymentMethod::GCash->value)
            ->call('submitRegistration')
            ->assertHasNoErrors()
            ->assertRedirect();

        $reg = GroupSessionRegistration::query()->with('booking')->where('contact', '09171110001')->firstOrFail();
        $booking = $reg->booking;
        $this->assertNotNull($booking);
        $this->assertTrue($booking->isOpenPlayParticipantBooking());

        // Digital Booking Pass must render 200 OK (no 404!) with Open Play context
        $this->get(route('bookings.pass', ['booking' => $booking->booking_code]))
            ->assertOk()
            ->assertSee('Friday Night Open Play')
            ->assertSee('Queue #1');

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertOk()
            ->assertSee('Friday Night Open Play');

        // Unpaid check-in blocked when allow_pay_at_court = false
        try {
            app(GroupSessionService::class)->checkInParticipant($owner, $reg);
            $this->fail('Expected unpaid check-in to be blocked when pay-at-court is disabled.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('Online payment must be verified', $e->getMessage());
        }

        // Submit payment proof in Manual mode -> stays pending_verification
        app(SlotBookingService::class)->submitPaymentProof($booking, 'payment-proofs/op-manual.jpg', PaymentMethod::GCash);
        $this->assertSame(BookingStatus::PendingVerification, $booking->fresh()->status);

        // Owner sees Open Play pending payment on BOTH /owner (OwnerAgenda) and /owner/payments (OwnerPayments)
        $this->actingAs($owner);
        Livewire::test(OwnerAgenda::class)
            ->assertSee('Alex Rivera')
            ->assertSee('Friday Night Open Play');

        Livewire::test(OwnerPayments::class)
            ->assertSee($booking->booking_code)
            ->assertSee('Alex Rivera')
            ->call('approvePayment', $booking->id);

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PAID, $reg->fresh()->payment_status);

        // Owner checks in Open Play QR pass -> registration syncs to CheckedIn
        Livewire::test(OwnerCheckIn::class)
            ->set('bookingCode', $booking->booking_code)
            ->call('verifyAndCheckIn')
            ->assertSee('Alex Rivera')
            ->assertSee('Checked In');

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
        $this->assertSame(RegistrationStatus::CheckedIn, $reg->fresh()->status);

        // OwnerReportService KPIs include Open Play participant payment & match OwnerReports ledger
        $report = app(OwnerReportService::class)->buildReport($business, 'month');
        $this->assertSame(150.0, (float) $report['summary']['net_income']);

        Livewire::test(OwnerReports::class)
            ->assertSee($booking->booking_code)
            ->assertSee('₱150');
    }

    public function test_open_play_lifecycle_sync_on_expiry_rejection_disapproval_refund_leave_and_winners_stay_cap(): void
    {
        $business = Business::factory()->create([
            'auto_confirm_bookings' => false,
            'gcash_account_name' => 'Sync Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $court1 = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $sessionService = app(GroupSessionService::class);
        $bookingService = app(SlotBookingService::class);

        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court1,
            title: 'Sync Test Open Play',
            sessionDate: $tomorrow,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 4,
            ratePerParticipant: 100,
            batchSize: 4,
        );

        // 1. Hold expiry cancels linked registration and reopens a Full session
        $r1 = $sessionService->registerParticipant($session, 'Exp User', '09171110001', 'all_levels', null, false, PaymentMethod::GCash);
        $r2 = $sessionService->registerParticipant($session, 'Rej User', '09171110002', 'all_levels', null, false, PaymentMethod::GCash);
        $r3 = $sessionService->registerParticipant($session, 'Dis User', '09171110003', 'all_levels', null, false, PaymentMethod::GCash);
        $r4 = $sessionService->registerParticipant($session, 'Ref User', '09171110004', 'all_levels', null, false, PaymentMethod::GCash);
        $this->assertSame(GroupSessionStatus::Full, $session->fresh()->status);

        $r1->booking->update(['hold_expires_at' => now()->subMinute()]);
        $bookingService->releaseExpiredHolds($business->id);
        $this->assertSame(BookingStatus::Expired, $r1->booking->fresh()->status);
        $this->assertSame(RegistrationStatus::Cancelled, $r1->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_UNPAID, $r1->fresh()->payment_status);
        $this->assertSame(GroupSessionStatus::Open, $session->fresh()->status);

        // 2. Rejecting pending payment cancels registration & resets payment
        $bookingService->rejectPendingBooking($owner, $r2->booking, PaymentDenialReason::PaymentNotReceived);
        $this->assertSame(RegistrationStatus::Cancelled, $r2->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_UNPAID, $r2->fresh()->payment_status);

        // 3. Disapproving confirmed payment cancels registration & resets payment
        $bookingService->approvePendingBooking($owner, $r3->booking);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PAID, $r3->fresh()->payment_status);
        $bookingService->disapproveConfirmedBooking($owner, $r3->booking->fresh(), PaymentDenialReason::InvalidReceipt);
        $this->assertSame(RegistrationStatus::Cancelled, $r3->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_UNPAID, $r3->fresh()->payment_status);

        // 4. Approving refund cancels registration & resets payment
        $bookingService->approvePendingBooking($owner, $r4->booking);
        $bookingService->requestRefund($r4->booking->fresh(), 'Cannot attend tonight');
        $bookingService->resolveRefund($owner, $r4->booking->fresh(), RefundStatus::Approved, 'Refunded');
        $this->assertSame(RegistrationStatus::Cancelled, $r4->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_UNPAID, $r4->fresh()->payment_status);

        // 5. Player leaving cancels linked pending Booking
        $r5 = $sessionService->registerParticipant($session, 'Leave User', '09171110005', 'all_levels', null, false, PaymentMethod::GCash);
        $sessionService->cancelRegistration($r5, null, 'Leaving');
        $this->assertSame(BookingStatus::Cancelled, $r5->booking->fresh()->status);

        // 6. markParticipantPaid rejects cancelled registrations, and confirms pending linked booking for active ones
        try {
            $sessionService->markParticipantPaid($owner, $r5->fresh());
            $this->fail('Expected marking cancelled registration as paid to fail.');
        } catch (InvalidBookingStateException) {
            $this->assertTrue(true);
        }

        $r6 = $sessionService->registerParticipant($session, 'Cash Switch', '09171110006', 'all_levels', null, false, PaymentMethod::GCash);
        $sessionService->markParticipantPaid($owner, $r6, PaymentMethod::OnSite);
        $this->assertSame(BookingStatus::Confirmed, $r6->booking->fresh()->status);

        // 7. Winners Stay caps staying winners at floor(batchSize / 2) = 2 per court
        $session->update(['rotation_mode' => 'winners_stay', 'max_participants' => 12]);
        $p1 = $sessionService->registerParticipant($session->fresh(), 'Win 1', '09172220001', 'all_levels', $owner, true);
        $p2 = $sessionService->registerParticipant($session->fresh(), 'Win 2', '09172220002', 'all_levels', $owner, true);
        $p3 = $sessionService->registerParticipant($session->fresh(), 'Win 3', '09172220003', 'all_levels', $owner, true);
        $p4 = $sessionService->registerParticipant($session->fresh(), 'Win 4', '09172220004', 'all_levels', $owner, true);
        $p5 = $sessionService->registerParticipant($session->fresh(), 'Chal 1', '09172220005', 'all_levels', $owner, true);
        $p6 = $sessionService->registerParticipant($session->fresh(), 'Chal 2', '09172220006', 'all_levels', $owner, true);

        $sessionService->rotateNextBatch($owner, $session->fresh());
        $sessionService->rotateNextBatch($owner, $session->fresh(), [$p1->id, $p2->id, $p3->id, $p4->id]);

        $stayingCount = collect([$p1, $p2, $p3, $p4])
            ->filter(fn ($p) => $p->fresh()->status === RegistrationStatus::Active)
            ->count();
        $this->assertSame(2, $stayingCount);
        $this->assertSame(RegistrationStatus::Active, $p5->fresh()->status);
        $this->assertSame(RegistrationStatus::Active, $p6->fresh()->status);
    }

    public function test_24h_midnight_slot_prevents_double_booking_and_supports_midnight_sessions(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-26 14:00:00', 'Asia/Manila'));

        try {
            $business = Business::factory()->create([
                'is_open_24_hours' => true,
                'operating_open_time' => '00:00:00',
                'operating_close_time' => '23:59:59',
                'gcash_account_name' => '24H Club',
                'gcash_account_number' => '09171112222',
                'accepted_payment_methods' => [PaymentMethod::GCash->value],
            ]);
            $unit = BookableUnit::factory()->for($business)->create([
                'name' => 'Court 24H',
                'rate' => 400,
                'allow_half_hour' => true,
                'half_hour_rate' => 250,
            ]);
            $owner = User::factory()->businessOwner($business)->create();
            $today = '2026-12-26';

            $bookingService = app(SlotBookingService::class);
            $availabilityService = app(SlotAvailabilityService::class);

            // Before booking: 23:00-00:00 must NOT be marked has_ended at 2:00 PM
            $matrixBefore = $availabilityService->getDailyMatrix($business, $today);
            $midnightSlotBefore = $matrixBefore['units'][0]['slots']['23:00:00'];
            $this->assertFalse($midnightSlotBefore['has_ended']);
            $this->assertFalse($midnightSlotBefore['is_past']);
            $this->assertSame('available', $midnightSlotBefore['status']);

            // Book 23:00-00:00 full hour
            $booking = $bookingService->bookAvailableSlots($business, 'Night Owl', '09171234567', [
                ['bookable_unit_id' => $unit->id, 'date' => $today, 'start_time' => '23:00:00'],
            ]);
            $this->assertSame(BookingStatus::PendingVerification, $booking->status);

            // Daily matrix must show 23:00-00:00 AND half-hours 23:00-23:30 / 23:30-00:00 as booked
            $matrixAfter = $availabilityService->getDailyMatrix($business, $today);
            $this->assertSame('pending_verification', $matrixAfter['units'][0]['slots']['23:00:00']['status']);
            $this->assertSame('booked', $matrixAfter['units'][0]['half_hour_slots']['23:00:00']['status']);
            $this->assertSame('booked', $matrixAfter['units'][0]['half_hour_slots']['23:30:00']['status']);

            // Half-hour overlap on 23:00-23:30 MUST be rejected
            try {
                $bookingService->bookAvailableSlots($business, 'Conflict One', '09179990001', [
                    ['bookable_unit_id' => $unit->id, 'date' => $today, 'start_time' => '23:00:00', 'duration_minutes' => 30],
                ]);
                $this->fail('Expected 23:00-23:30 to conflict with 23:00-00:00.');
            } catch (SlotAlreadyTakenException) {
                $this->assertTrue(true);
            }

            // Half-hour overlap on 23:30-00:00 MUST be rejected
            try {
                $bookingService->bookAvailableSlots($business, 'Conflict Two', '09179990002', [
                    ['bookable_unit_id' => $unit->id, 'date' => $today, 'start_time' => '23:30:00', 'duration_minutes' => 30],
                ]);
                $this->fail('Expected 23:30-00:00 to conflict with 23:00-00:00.');
            } catch (SlotAlreadyTakenException) {
                $this->assertTrue(true);
            }

            // 21:00-00:00 Open Play session MUST detect conflict with 23:00-00:00 booking
            try {
                app(GroupSessionService::class)->createSession(
                    actor: $owner,
                    business: $business,
                    unit: $unit,
                    title: 'Midnight Conflict Session',
                    sessionDate: $today,
                    startTime: '21:00:00',
                    endTime: '00:00:00',
                );
                $this->fail('Expected 21:00-00:00 session to conflict with 23:00-00:00 booking.');
            } catch (SlotAlreadyTakenException) {
                $this->assertTrue(true);
            }

            // 21:00-00:00 Open Play session on tomorrow (no conflict) succeeds and locks 3 slots ending at 00:00:00
            $midnightSession = app(GroupSessionService::class)->createSession(
                actor: $owner,
                business: $business,
                unit: $unit,
                title: 'Late Night Open Play',
                sessionDate: '2026-12-27',
                startTime: '21:00:00',
                endTime: '00:00:00',
            );
            $this->assertSame(3, $midnightSession->blockBooking->slots()->count());
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_owner_settings_add_rate_package_does_not_fall_back_to_stale_scalar_label(): void
    {
        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Room 101']);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner);

        Livewire::test(OwnerSettings::class)
            ->set('newPackageLabel', 'Stale Legacy Package')
            ->set("newPackages.{$unit->id}.label", '')
            ->call('addRatePackage', $unit->id)
            ->assertSet('packageError', 'The label field is required.');

        $this->assertDatabaseMissing('unit_rate_packages', [
            'bookable_unit_id' => $unit->id,
            'label' => 'Stale Legacy Package',
        ]);
    }

    public function test_host_open_play_staff_cannot_confirm_pending_qr_booking_without_verify_qr_payments_permission(): void
    {
        $business = Business::factory()->create([
            'auto_confirm_bookings' => false,
            'gcash_account_name' => 'Perm Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business, [StaffPermission::HostOpenPlay->value])->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $sessionService = app(GroupSessionService::class);
        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Perm Check Open Play',
            sessionDate: $tomorrow,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 8,
            ratePerParticipant: 150,
        );

        $reg = $sessionService->registerParticipant($session, 'Online Player', '09174445555', 'all_levels', null, false, PaymentMethod::GCash);

        // Staff with ONLY HostOpenPlay MUST NOT bypass VerifyQrPayments
        try {
            $sessionService->markParticipantPaid($staff, $reg, PaymentMethod::OnSite);
            $this->fail('Expected AuthorizationException when HostOpenPlay-only staff tries to confirm pending QR booking.');
        } catch (AuthorizationException) {
            $this->assertSame(BookingStatus::PendingVerification, $reg->booking->fresh()->status);
        }

        // Owner CAN confirm, and checkInParticipant syncs Booking -> CheckedIn
        $sessionService->markParticipantPaid($owner, $reg, PaymentMethod::GCash);
        $this->assertSame(BookingStatus::Confirmed, $reg->booking->fresh()->status);

        $sessionService->checkInParticipant($staff, $reg->fresh());
        $this->assertSame(BookingStatus::CheckedIn, $reg->booking->fresh()->status);
    }

    public function test_open_play_paid_leave_block_cancel_session_sync_and_24h_walkin_midnight_overlap(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-26 14:00:00', 'Asia/Manila'));

        try {
            $business = Business::factory()->create([
                'is_open_24_hours' => true,
                'operating_open_time' => '00:00:00',
                'operating_close_time' => '23:59:59',
                'auto_confirm_bookings' => true,
                'gcash_account_name' => 'Midnight Club',
                'gcash_account_number' => '09171112222',
                'accepted_payment_methods' => [PaymentMethod::GCash->value],
            ]);
            $unit = BookableUnit::factory()->for($business)->create([
                'name' => 'Court 24H',
                'rate' => 400,
                'allow_half_hour' => true,
                'half_hour_rate' => 250,
            ]);
            $owner = User::factory()->businessOwner($business)->create();
            $today = '2026-12-26';

            $bookingService = app(SlotBookingService::class);
            $sessionService = app(GroupSessionService::class);
            $walkInService = app(WalkInBlockerService::class);

            // Walk-in blocker on 23:00-00:00 must reject existing half-hour 23:30-00:00 booking
            $bookingService->bookAvailableSlots($business, 'Late Player', '09178887777', [
                ['bookable_unit_id' => $unit->id, 'date' => $today, 'start_time' => '23:30:00', 'duration_minutes' => 30],
            ]);

            try {
                $walkInService->blockSlot($owner, $unit, $today, '23:00:00', 'Walk-in Conflict');
                $this->fail('Expected walk-in 23:00-00:00 to conflict with 23:30-00:00 booking.');
            } catch (SlotAlreadyTakenException) {
                $this->assertTrue(true);
            }

            // 23:00-00:00 Open Play session on tomorrow must still report isAcceptingRegistrations() === true
            $midnightSession = $sessionService->createSession(
                actor: $owner,
                business: $business,
                unit: $unit,
                title: 'Midnight Open Play',
                sessionDate: '2026-12-27',
                startTime: '23:00:00',
                endTime: '00:00:00',
                maxParticipants: 8,
                ratePerParticipant: 150,
            );
            $this->assertTrue($midnightSession->isAcceptingRegistrations());

            // Paid guest cannot silently leave via public board (must use Digital Booking Pass)
            $reg = $sessionService->registerParticipant($midnightSession, 'Paid Guest', '09173334444', 'all_levels', null, false, PaymentMethod::GCash);
            $bookingService->submitPaymentProof($reg->booking, 'payment-proofs/paid.jpg', PaymentMethod::GCash);

            try {
                $sessionService->cancelRegistration($reg->fresh(), null, 'Trying to leave');
                $this->fail('Expected paid guest self-leave to require Digital Booking Pass.');
            } catch (InvalidBookingStateException $e) {
                $this->assertStringContainsString('Digital Booking Pass', $e->getMessage());
            }

            // Also register and check in a second online-paid guest to ensure cancelSession cancels CheckedIn bookings too
            $checkedInReg = $sessionService->registerParticipant($midnightSession, 'Checked In Guest', '09173335555', 'all_levels', null, false, PaymentMethod::GCash);
            $bookingService->submitPaymentProof($checkedInReg->booking, 'payment-proofs/checked-in.jpg', PaymentMethod::GCash);
            $sessionService->checkInParticipant($owner, $checkedInReg->fresh());
            $this->assertSame(BookingStatus::CheckedIn, $checkedInReg->booking->fresh()->status);

            // Cancelling session marks active registrations cancelled, cancels linked Confirmed/CheckedIn bookings, and zeros collectedRevenue
            $sessionService->cancelSession($owner, $midnightSession, 'Maintenance');
            $this->assertSame(RegistrationStatus::Cancelled, $reg->fresh()->status);
            $this->assertSame(BookingStatus::Cancelled, $reg->booking->fresh()->status);
            $this->assertSame(RegistrationStatus::Cancelled, $checkedInReg->fresh()->status);
            $this->assertSame(BookingStatus::Cancelled, $checkedInReg->booking->fresh()->status);
            $board = $sessionService->getBoardState($midnightSession->fresh());
            $this->assertSame(0, $board['paidCount']);
            $this->assertSame(0.0, $board['collectedRevenue']);

            // Checking in a cancelled Open Play pass is rejected
            try {
                $bookingService->checkIn($owner, $reg->booking->fresh());
                $this->fail('Expected checkIn on cancelled Open Play pass to fail.');
            } catch (InvalidBookingStateException) {
                $this->assertTrue(true);
            }
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_open_play_rejects_unaccepted_online_payment_method_and_keeps_pending_amount_paid_zero(): void
    {
        $business = Business::factory()->create([
            'gcash_account_name' => 'GCash Only Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $sessionService = app(GroupSessionService::class);
        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Prepaid GCash Open Play',
            sessionDate: $tomorrow,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 8,
            ratePerParticipant: 150,
            allowPayAtCourt: false,
        );

        // Livewire board rejects tampered Maya paymentChoice
        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('participantName', 'Tamper Player')
            ->set('contact', '09171230001')
            ->set('paymentChoice', PaymentMethod::Maya->value)
            ->call('submitRegistration')
            ->assertHasErrors(['paymentChoice']);

        $this->assertSame(0, GroupSessionRegistration::query()->where('group_session_id', $session->id)->count());

        // Service directly rejects unaccepted/unconfigured online method
        try {
            $sessionService->registerParticipant($session, 'Direct Tamper', '09171230002', 'all_levels', null, false, PaymentMethod::Maya);
            $this->fail('Expected InvalidBookingStateException for unaccepted online method.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('not accepted', $e->getMessage());
        }

        // Valid GCash registration stays PAYMENT_PENDING with amount_paid = 0.0
        $reg = $sessionService->registerParticipant($session, 'Valid Player', '09171230003', 'all_levels', null, false, PaymentMethod::GCash);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PENDING, $reg->payment_status);
        $this->assertSame(0.0, (float) $reg->amount_paid);
    }

    public function test_open_play_staff_cannot_cancel_confirmed_or_checked_in_paid_bookings_while_owner_can(): void
    {
        $business = Business::factory()->create([
            'auto_confirm_bookings' => true,
            'gcash_account_name' => 'Auth Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business, [StaffPermission::HostOpenPlay->value])->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $sessionService = app(GroupSessionService::class);
        $bookingService = app(SlotBookingService::class);

        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Cancel Auth Open Play',
            sessionDate: $tomorrow,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 8,
            ratePerParticipant: 150,
            allowPayAtCourt: true,
        );

        // Pending guest leaving resets PAYMENT_PENDING -> PAYMENT_UNPAID and amount_paid = 0.0
        $pendingReg = $sessionService->registerParticipant($session, 'Pending Leave', '09175550001', 'all_levels', null, false, PaymentMethod::GCash);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PENDING, $pendingReg->payment_status);
        $sessionService->cancelRegistration($pendingReg, null, 'Changed mind');
        $this->assertSame(GroupSessionRegistration::PAYMENT_UNPAID, $pendingReg->fresh()->payment_status);
        $this->assertSame(0.0, (float) $pendingReg->fresh()->amount_paid);
        $this->assertSame(BookingStatus::Cancelled, $pendingReg->booking->fresh()->status);

        // Confirmed booking: HostOpenPlay-only staff blocked
        $confirmedReg = $sessionService->registerParticipant($session, 'Confirmed Player', '09175550002', 'all_levels', null, false, PaymentMethod::GCash);
        $bookingService->submitPaymentProof($confirmedReg->booking, 'payment-proofs/c.jpg', PaymentMethod::GCash);
        $this->assertSame(BookingStatus::Confirmed, $confirmedReg->booking->fresh()->status);

        try {
            $sessionService->cancelRegistration($confirmedReg->fresh(), $staff, 'Staff trying');
            $this->fail('Expected AuthorizationException when HostOpenPlay-only staff cancels a Confirmed online-paid booking.');
        } catch (AuthorizationException) {
            $this->assertSame(RegistrationStatus::Registered, $confirmedReg->fresh()->status);
            $this->assertSame(BookingStatus::Confirmed, $confirmedReg->booking->fresh()->status);
        }

        // CheckedIn booking: HostOpenPlay-only staff blocked, owner succeeds and cancels linked CheckedIn booking + notifies guest
        $checkedInReg = $sessionService->registerParticipant($session, 'CheckedIn Player', '09175550003', 'all_levels', null, false, PaymentMethod::GCash);
        $bookingService->submitPaymentProof($checkedInReg->booking, 'payment-proofs/ci.jpg', PaymentMethod::GCash);
        $sessionService->checkInParticipant($owner, $checkedInReg->fresh());
        $this->assertSame(BookingStatus::CheckedIn, $checkedInReg->booking->fresh()->status);

        try {
            $sessionService->cancelRegistration($checkedInReg->fresh(), $staff, 'Staff trying');
            $this->fail('Expected AuthorizationException when HostOpenPlay-only staff cancels a CheckedIn online-paid booking.');
        } catch (AuthorizationException) {
            $this->assertSame(RegistrationStatus::CheckedIn, $checkedInReg->fresh()->status);
            $this->assertSame(BookingStatus::CheckedIn, $checkedInReg->booking->fresh()->status);
        }

        $sessionService->cancelRegistration($checkedInReg->fresh(), $owner, 'Owner removal');
        $this->assertSame(RegistrationStatus::Cancelled, $checkedInReg->fresh()->status);
        $this->assertSame(BookingStatus::Cancelled, $checkedInReg->booking->fresh()->status);

        $this->assertTrue(
            UserNotification::query()
                ->where('business_id', $business->id)
                ->where('booking_code', $checkedInReg->booking->booking_code)
                ->where('type', 'booking.cancelled')
                ->exists(),
        );
    }

    public function test_submit_payment_proof_commits_expired_hold_and_blocks_cancelled_open_play_registrations(): void
    {
        $business = Business::factory()->create([
            'auto_confirm_bookings' => false,
            'gcash_account_name' => 'Proof Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $sessionService = app(GroupSessionService::class);
        $bookingService = app(SlotBookingService::class);

        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Expiry Commit Open Play',
            sessionDate: $tomorrow,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 8,
            ratePerParticipant: 150,
            allowPayAtCourt: false,
        );

        // 1. Expired standard booking hold must COMMIT Expired + clear active_lock_key before throwing
        $stdBooking = $bookingService->bookAvailableSlots($business, 'Late Std', '09176660001', [
            ['bookable_unit_id' => $court->id, 'date' => $tomorrow, 'start_time' => '10:00:00'],
        ]);
        $stdBooking->update(['hold_expires_at' => now()->subMinute()]);

        try {
            $bookingService->submitPaymentProof($stdBooking->fresh(), 'payment-proofs/late.jpg', PaymentMethod::GCash);
            $this->fail('Expected InvalidBookingStateException for expired hold.');
        } catch (InvalidBookingStateException) {
            $this->assertSame(BookingStatus::Expired, $stdBooking->fresh()->status);
            $this->assertNull($stdBooking->slots()->first()->fresh()->active_lock_key);
        }

        // 2. Expired Open Play hold must COMMIT Expired AND cancel linked registration
        $opExpiredReg = $sessionService->registerParticipant($session, 'Late OP', '09176660002', 'all_levels', null, false, PaymentMethod::GCash);
        $opExpiredReg->booking->update(['hold_expires_at' => now()->subMinute()]);

        try {
            $bookingService->submitPaymentProof($opExpiredReg->booking->fresh(), 'payment-proofs/late-op.jpg', PaymentMethod::GCash);
            $this->fail('Expected InvalidBookingStateException for expired Open Play hold.');
        } catch (InvalidBookingStateException) {
            $this->assertSame(BookingStatus::Expired, $opExpiredReg->booking->fresh()->status);
            $this->assertSame(RegistrationStatus::Cancelled, $opExpiredReg->fresh()->status);
            $this->assertSame(GroupSessionRegistration::PAYMENT_UNPAID, $opExpiredReg->fresh()->payment_status);
        }

        // 3. submitPaymentProof & approvePendingBooking reject confirming an Open Play booking whose registration is Cancelled
        $cancelledReg = $sessionService->registerParticipant($session, 'Cancelled OP', '09176660003', 'all_levels', null, false, PaymentMethod::GCash);
        $cancelledReg->update(['status' => RegistrationStatus::Cancelled]);

        try {
            $bookingService->submitPaymentProof($cancelledReg->booking->fresh(), 'payment-proofs/cancelled.jpg', PaymentMethod::GCash);
            $this->fail('Expected InvalidBookingStateException on submitPaymentProof for cancelled Open Play registration.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('no longer active', $e->getMessage());
            $this->assertSame(BookingStatus::PendingVerification, $cancelledReg->booking->fresh()->status);
        }

        try {
            $bookingService->approvePendingBooking($owner, $cancelledReg->booking->fresh());
            $this->fail('Expected InvalidBookingStateException on approvePendingBooking for cancelled Open Play registration.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('cancelled', strtolower($e->getMessage()));
            $this->assertSame(BookingStatus::PendingVerification, $cancelledReg->booking->fresh()->status);
        }

        // 4. Self-cancelling a PendingVerification Open Play booking via cancelOrMarkNoShow resets payment_status to unpaid
        $pendingSelfCancelReg = $sessionService->registerParticipant($session, 'Self Cancel OP', '09176660004', 'all_levels', null, false, PaymentMethod::GCash);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PENDING, $pendingSelfCancelReg->payment_status);

        $bookingService->cancelOrMarkNoShow(
            booking: $pendingSelfCancelReg->booking->fresh(),
            actor: null,
            newStatus: BookingStatus::Cancelled,
            reason: 'Changed mind',
        );
        $this->assertSame(RegistrationStatus::Cancelled, $pendingSelfCancelReg->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_UNPAID, $pendingSelfCancelReg->fresh()->payment_status);
        $this->assertSame(0.0, (float) $pendingSelfCancelReg->fresh()->amount_paid);

        // 5. Owner-cancelling a Confirmed Open Play booking via cancelOrMarkNoShow preserves paid payment_status
        $confirmedOwnerCancelReg = $sessionService->registerParticipant($session, 'Owner Cancel OP', '09176660005', 'all_levels', null, false, PaymentMethod::GCash);
        $bookingService->approvePendingBooking($owner, $confirmedOwnerCancelReg->booking->fresh());
        $this->assertSame(GroupSessionRegistration::PAYMENT_PAID, $confirmedOwnerCancelReg->fresh()->payment_status);

        $bookingService->cancelOrMarkNoShow(
            booking: $confirmedOwnerCancelReg->booking->fresh(),
            actor: $owner,
            newStatus: BookingStatus::Cancelled,
            reason: 'Cancelled by owner without refund',
        );
        $this->assertSame(RegistrationStatus::Cancelled, $confirmedOwnerCancelReg->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PAID, $confirmedOwnerCancelReg->fresh()->payment_status);
    }

    public function test_open_play_mark_paid_preserves_online_method_logs_audit_notifies_and_works_past_end_time(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-26 14:00:00', 'Asia/Manila'));

        try {
            $business = Business::factory()->create([
                'auto_confirm_bookings' => false,
                'gcash_account_name' => 'Audit Club',
                'gcash_account_number' => '09171112222',
                'accepted_payment_methods' => [PaymentMethod::GCash->value],
            ]);
            $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
            $owner = User::factory()->businessOwner($business)->create();
            $staff = User::factory()->businessStaff($business, [
                StaffPermission::HostOpenPlay->value,
                StaffPermission::VerifyQrPayments->value,
            ])->create();

            $sessionService = app(GroupSessionService::class);
            $session = $sessionService->createSession(
                actor: $owner,
                business: $business,
                unit: $court,
                title: 'Overtime Open Play',
                sessionDate: '2026-12-26',
                startTime: '18:00:00',
                endTime: '20:00:00',
                maxParticipants: 8,
                ratePerParticipant: 150,
                allowPayAtCourt: true,
            );

            $regOnline = $sessionService->registerParticipant($session, 'Online No Proof', '09177770001', 'all_levels', null, false, PaymentMethod::GCash);
            $regCash = $sessionService->registerParticipant($session, 'Late Cash', '09177770002', 'all_levels', null, false, PaymentMethod::OnSite);

            // Advance time past session resolvedEndAt() (20:00:00) while session is still Open
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-26 20:30:00', 'Asia/Manila'));
            $regOnline->booking->update(['hold_expires_at' => now()->addMinutes(15)]);

            // Staff marks online registration paid (passing OnSite should preserve GCash!)
            $paidOnline = $sessionService->markParticipantPaid($staff, $regOnline->fresh(), PaymentMethod::OnSite);
            $this->assertSame(GroupSessionRegistration::PAYMENT_PAID, $paidOnline->payment_status);
            $this->assertSame(PaymentMethod::GCash->value, $paidOnline->payment_method);
            $this->assertSame(PaymentMethod::GCash, $regOnline->booking->fresh()->payment_method);
            $this->assertSame(BookingStatus::Confirmed, $regOnline->booking->fresh()->status);

            $audit = AuditLog::query()
                ->where('business_id', $business->id)
                ->where('action', 'payment.approved')
                ->where('subject', "Booking {$regOnline->booking->booking_code}")
                ->firstOrFail();
            $this->assertTrue($audit->new_values['approved_without_proof'] ?? false);

            // Both guest notification and owner notification emitted
            $this->assertTrue(
                UserNotification::query()
                    ->where('business_id', $business->id)
                    ->where('booking_code', $regOnline->booking->booking_code)
                    ->where('type', 'payment.approved')
                    ->whereNull('user_id')
                    ->exists(),
            );
            $this->assertTrue(
                UserNotification::query()
                    ->where('business_id', $business->id)
                    ->where('booking_code', $regOnline->booking->booking_code)
                    ->where('type', 'payment.approved')
                    ->where('user_id', $owner->id)
                    ->exists(),
            );

            // checkInParticipant and rotateNextBatch also work past end time while Open/Full/InProgress
            $sessionService->markParticipantPaid($staff, $regCash->fresh(), PaymentMethod::OnSite);
            $sessionService->checkInParticipant($staff, $paidOnline->fresh());
            $sessionService->checkInParticipant($staff, $regCash->fresh());
            $rotated = $sessionService->rotateNextBatch($staff, $session->fresh());
            $this->assertSame(GroupSessionStatus::InProgress, $rotated->status);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_open_play_promote_waitlisted_on_prepaid_only_session_creates_pending_booking_with_8_char_suffix(): void
    {
        $business = Business::factory()->create([
            'gcash_account_name' => 'Waitlist Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
            'payment_hold_minutes' => 15,
        ]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $sessionService = app(GroupSessionService::class);
        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Full Prepaid Open Play',
            sessionDate: $tomorrow,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 2,
            ratePerParticipant: 150,
            batchSize: 2,
            allowPayAtCourt: false,
        );

        $r1 = $sessionService->registerParticipant($session, 'Spot 1', '09178880001', 'all_levels', null, false, PaymentMethod::GCash);
        $sessionService->registerParticipant($session, 'Spot 2', '09178880002', 'all_levels', null, false, PaymentMethod::GCash);
        $waitlisted = $sessionService->registerParticipant($session, 'Wait Player', '09178880003', 'all_levels', null, false, PaymentMethod::GCash);
        $this->assertSame(RegistrationStatus::Waitlist, $waitlisted->status);
        $this->assertNull($waitlisted->booking_id);

        // Free up a spot and promote waitlisted player
        $sessionService->cancelRegistration($r1, $owner, 'Dropped out');
        $promoted = $sessionService->promoteNextWaitlisted($owner, $session->fresh());

        $this->assertSame(RegistrationStatus::Registered, $promoted->status);
        $this->assertNotNull($promoted->booking_id);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PENDING, $promoted->payment_status);
        $this->assertSame(0.0, (float) $promoted->amount_paid);
        $this->assertSame(BookingStatus::PendingVerification, $promoted->booking->status);
        $this->assertMatchesRegularExpression('/^MR-\d{8}-[A-Z0-9]{8}$/', $promoted->booking->booking_code);
    }

    public function test_admin_business_manager_rejects_oversized_or_whitespace_owner_password(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        // Oversized password (> 128 chars)
        Livewire::test(BusinessManager::class)
            ->set('newName', 'Big Pass Venue')
            ->set('newCategory', 'sports_court')
            ->set('newUnitLabel', 'Court')
            ->set('newAddress', 'Main St., Ormoc City')
            ->set('newContactPhone', '09171234567')
            ->set('newUnitName', 'Court 1')
            ->set('newOwnerName', 'Owner One')
            ->set('newOwnerEmail', 'bigpass@myres.test')
            ->set('newOwnerPassword', str_repeat('P', 129))
            ->call('createBusiness')
            ->assertHasErrors(['newOwnerPassword']);

        // Whitespace-only password
        Livewire::test(BusinessManager::class)
            ->set('newName', 'Blank Pass Venue')
            ->set('newCategory', 'sports_court')
            ->set('newUnitLabel', 'Court')
            ->set('newAddress', 'Main St., Ormoc City')
            ->set('newContactPhone', '09171234567')
            ->set('newUnitName', 'Court 1')
            ->set('newOwnerName', 'Owner Two')
            ->set('newOwnerEmail', 'blankpass@myres.test')
            ->set('newOwnerPassword', '          ')
            ->call('createBusiness')
            ->assertHasErrors(['newOwnerPassword']);

        $this->assertDatabaseMissing('users', ['email' => 'bigpass@myres.test']);
        $this->assertDatabaseMissing('users', ['email' => 'blankpass@myres.test']);
    }

    public function test_midnight_range_search_open_slot_count_and_zero_length_scope_fix(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-26 14:00:00', 'Asia/Manila'));

        try {
            // 1. DirectorySearchParser handles 10pm-12am and 22:00-00:00
            $parser = app(DirectorySearchParser::class);
            $todayManila = CarbonImmutable::now('Asia/Manila');

            $parsed12 = $parser->parse('court 10pm-12am', $todayManila);
            $this->assertSame('22:00:00', $parsed12['detected_time']);
            $this->assertSame('00:00:00', $parsed12['detected_end_time']);
            $this->assertSame(2, $parsed12['detected_duration_hours']);

            $parsed24 = $parser->parse('court 22:00-00:00', $todayManila);
            $this->assertSame('22:00:00', $parsed24['detected_time']);
            $this->assertSame('00:00:00', $parsed24['detected_end_time']);
            $this->assertSame(2, $parsed24['detected_duration_hours']);

            // 2. countOpenSlotsByBusinessForDate with 22:00 + durationHours=2 returns 0 when 23:00-00:00 is booked
            $business = Business::factory()->create([
                'is_open_24_hours' => true,
                'operating_open_time' => '00:00:00',
                'operating_close_time' => '23:59:59',
                'gcash_account_name' => 'Night Club',
                'gcash_account_number' => '09171112222',
                'accepted_payment_methods' => [PaymentMethod::GCash->value],
            ]);
            $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
            $today = '2026-12-26';

            $countsBefore = app(SlotAvailabilityService::class)->countOpenSlotsByBusinessForDate(
                collect([$business]),
                $today,
                '22:00:00',
                null,
                2,
            );
            $this->assertSame(1, $countsBefore[$business->id]);

            app(SlotBookingService::class)->bookAvailableSlots($business, 'Late Book', '09179990011', [
                ['bookable_unit_id' => $unit->id, 'date' => $today, 'start_time' => '23:00:00'],
            ]);

            $countsAfter = app(SlotAvailabilityService::class)->countOpenSlotsByBusinessForDate(
                collect([$business]),
                $today,
                '22:00:00',
                null,
                2,
            );
            $this->assertSame(0, $countsAfter[$business->id]);

            // 3. BookingSlot::scopeOverlappingTimeRange ignores zero-length 00:00:00 -> 00:00:00 rows
            $dummyBooking = Booking::factory()->for($business)->create(['status' => BookingStatus::Confirmed]);
            BookingSlot::factory()->create([
                'booking_id' => $dummyBooking->id,
                'bookable_unit_id' => $unit->id,
                'date' => '2026-12-27',
                'start_time' => '00:00:00',
                'end_time' => '00:00:00',
                'active_lock_key' => null,
            ]);

            $overlaps = BookingSlot::query()
                ->where('bookable_unit_id', $unit->id)
                ->whereDate('date', '2026-12-27')
                ->overlappingTimeRange('10:00:00', '11:00:00')
                ->count();
            $this->assertSame(0, $overlaps);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_payment_history_summary_and_owner_reports_ledger_aggregates_handle_null_refund_status_and_all_states(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create();
        $range = app(OwnerPaymentHistoryService::class)->resolveDateRange('month');

        // Auto-confirmed (refund_status = NULL) -> 300
        Booking::factory()->for($business)->create([
            'booking_type' => BookingType::Standard,
            'payment_method' => PaymentMethod::GCash,
            'status' => BookingStatus::Confirmed,
            'total_amount' => 300,
            'payment_verified_at' => now(),
            'payment_verified_by_user_id' => null,
            'payment_denied_at' => null,
            'refund_status' => null,
        ]);

        // Manually verified (refund_status = NULL) -> 500
        Booking::factory()->for($business)->create([
            'booking_type' => BookingType::Standard,
            'payment_method' => PaymentMethod::Maya,
            'status' => BookingStatus::Confirmed,
            'total_amount' => 500,
            'payment_verified_at' => now(),
            'payment_verified_by_user_id' => $owner->id,
            'payment_denied_at' => null,
            'refund_status' => null,
        ]);

        // Pending verification -> 200
        Booking::factory()->for($business)->create([
            'booking_type' => BookingType::Standard,
            'payment_method' => PaymentMethod::GCash,
            'status' => BookingStatus::PendingVerification,
            'total_amount' => 200,
            'refund_status' => null,
        ]);

        // Refunded (approved) -> 400
        Booking::factory()->for($business)->create([
            'booking_type' => BookingType::Standard,
            'payment_method' => PaymentMethod::GCash,
            'status' => BookingStatus::Cancelled,
            'total_amount' => 400,
            'payment_verified_at' => now(),
            'payment_verified_by_user_id' => $owner->id,
            'refund_status' => RefundStatus::Approved,
        ]);

        // Denied -> 150
        Booking::factory()->for($business)->create([
            'booking_type' => BookingType::Standard,
            'payment_method' => PaymentMethod::Maya,
            'status' => BookingStatus::Cancelled,
            'total_amount' => 150,
            'payment_denied_at' => now(),
            'refund_status' => null,
        ]);

        // Expired -> 250
        Booking::factory()->for($business)->create([
            'booking_type' => BookingType::Standard,
            'payment_method' => PaymentMethod::GCash,
            'status' => BookingStatus::Expired,
            'total_amount' => 250,
            'refund_status' => null,
        ]);

        $summary = app(OwnerPaymentHistoryService::class)->bookingSummary($business, $range);
        $this->assertSame(800.0, $summary['verified_collected']);
        $this->assertSame(1, $summary['pending_count']);
        $this->assertSame(1, $summary['auto_confirmed_count']);
        $this->assertSame(1, $summary['manually_verified_count']);
        $this->assertSame(1, $summary['denied_count']);
        $this->assertSame(1, $summary['expired_count']);
        $this->assertSame(1, $summary['refunded_count']);

        $this->actingAs($owner);
        $component = Livewire::test(OwnerReports::class)
            ->assertViewHas('ledgerTotals', function (array $totals): bool {
                return $totals['count'] === 6
                    && $totals['verified_income'] === 800.0
                    && $totals['pending_qr'] === 200.0
                    && $totals['refunded'] === 400.0;
            });

        $this->assertNotNull($component);
    }

    public function test_owner_sessions_labels_midnight_end_time_option(): void
    {
        $business = Business::factory()->create([
            'is_open_24_hours' => true,
            'operating_open_time' => '00:00:00',
            'operating_close_time' => '23:59:59',
            'group_sessions_enabled' => true,
        ]);
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner);

        Livewire::test(OwnerSessions::class)
            ->assertViewHas('endOptions', function (array $options): bool {
                $midnight = collect($options)->firstWhere('value', '00:00:00');

                return $midnight !== null && $midnight['label'] === '12:00 AM (Midnight)';
            });
    }
}
