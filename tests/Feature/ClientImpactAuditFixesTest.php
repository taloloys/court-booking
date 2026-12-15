<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\AdminReportService;
use App\Services\GroupSessionService;
use App\Services\OwnerReportService;
use App\Services\SlotBookingService;
use App\Services\SubscriptionService;
use App\Services\WalkInBlockerService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesConfirmedBookings;
use Tests\TestCase;

class ClientImpactAuditFixesTest extends TestCase
{
    use CreatesConfirmedBookings;
    use RefreshDatabase;

    public function test_evening_manila_bookings_and_saas_payments_appear_in_todays_reports(): void
    {
        // 6:30 PM Asia/Manila is after 4:00 PM PH (08:00 UTC) — catches the old ->utc() 8-hour bug.
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 18, 30, 0, 'Asia/Manila'));

        try {
            $business = Business::factory()->activeSubscription(30)->create();
            $unit = BookableUnit::factory()->for($business)->create(['rate' => 450]);
            $admin = User::factory()->superAdmin()->create();
            $tomorrow = now('Asia/Manila')->addDay()->toDateString();

            $this->createConfirmedBooking(
                business: $business,
                customerName: 'Evening Booker',
                phone: '09175551122',
                requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '10:00:00']],
            );

            app(SubscriptionService::class)->recordPaymentAndExtend(
                actor: $admin,
                business: $business,
                days: 30,
                paymentChannel: 'GCash',
            );

            $ownerReport = app(OwnerReportService::class)->buildReport($business, 'today');
            $this->assertSame(1, $ownerReport['summary']['total_bookings']);
            $this->assertEquals(450.0, $ownerReport['summary']['net_income']);

            $adminReport = app(AdminReportService::class)->buildReport('today');
            $this->assertEquals(700.0, $adminReport['saas']['collected_revenue']);
            $this->assertEquals(450.0, $adminReport['totals']['customer_volume']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_expired_holds_auto_expire_via_command_and_digital_pass_mount(): void
    {
        $business = Business::factory()->activeSubscription(20)->create([
            'gcash_account_name' => 'Secret Owner Name',
            'gcash_account_number' => '09179998888',
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $bookingService = app(SlotBookingService::class);
        $holdA = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Expired Command Guest',
            phone: '09171110001',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '09:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $holdA->forceFill(['hold_expires_at' => now()->subMinutes(3)])->save();

        $this->artisan('bookings:release-expired-holds')
            ->assertSuccessful();

        $holdA->refresh();
        $this->assertSame(BookingStatus::Expired, $holdA->status);
        $this->assertNull($holdA->slots()->first()->active_lock_key);

        // Second expired hold visited directly on DigitalBookingPass expires on mount and hides payment details
        $holdB = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Expired Pass Guest',
            phone: '09171110002',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $holdB->forceFill(['hold_expires_at' => now()->subMinutes(2)])->save();

        Livewire::test(DigitalBookingPass::class, ['booking' => $holdB])
            ->assertSee('Hold Expired')
            ->assertSee('Do Not Send Payment')
            ->assertDontSee('09179998888');

        $this->assertSame(BookingStatus::Expired, $holdB->fresh()->status);
    }

    public function test_30_minute_overlap_is_blocked_across_walk_in_group_session_reschedule_and_waitlist(): void
    {
        $business = Business::factory()->activeSubscription(20)->create([
            'group_sessions_enabled' => true,
        ]);
        $unit = BookableUnit::factory()->for($business)->create([
            'rate' => 400,
            'allow_half_hour' => true,
            'half_hour_rate' => 220,
        ]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        // Book a 30-min slot at 09:30–10:00
        $halfBooking = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Half Hour Player',
            phone: '09172220001',
            requestedSlots: [[
                'bookable_unit_id' => $unit->id,
                'date' => $date,
                'start_time' => '09:30:00',
                'duration_minutes' => 30,
            ]],
        );

        // Walk-in blocker for 09:00–10:00 overlaps 09:30–10:00 and MUST fail
        try {
            app(WalkInBlockerService::class)->blockSlot($owner, $unit, $date, '09:00:00');
            $this->fail('Expected WalkInBlockerService to block overlapping 09:00–10:00 slot.');
        } catch (InvalidSlotRequestException|SlotAlreadyTakenException) {
            $this->addToAssertionCount(1);
        }

        // Group session for 09:00–11:00 overlaps 09:30–10:00 and MUST fail
        try {
            app(GroupSessionService::class)->createSession(
                actor: $owner,
                business: $business,
                unit: $unit,
                title: 'Morning Drop-In',
                sessionDate: $date,
                startTime: '09:00:00',
                endTime: '11:00:00',
                maxParticipants: 12,
                ratePerParticipant: 100.0,
            );
            $this->fail('Expected GroupSessionService to block overlapping 09:00–11:00 session.');
        } catch (InvalidSlotRequestException|SlotAlreadyTakenException) {
            $this->addToAssertionCount(1);
        }

        // Rescheduling another hourly booking onto 09:00–10:00 overlaps 09:30–10:00 and MUST fail
        $otherBooking = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Hourly Mover',
            phone: '09172220002',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '14:00:00']],
        );

        try {
            app(SlotBookingService::class)->rescheduleBooking($otherBooking, $unit, $date, ['09:00:00'], $owner);
            $this->fail('Expected rescheduleBooking to block overlapping 09:00–10:00 slot.');
        } catch (InvalidSlotRequestException|SlotAlreadyTakenException) {
            $this->addToAssertionCount(1);
        }

        // Waitlisting on 14:30:00 when 14:00–15:00 is booked MUST succeed via range overlap check
        $waitlisted = app(SlotBookingService::class)->joinSlotWaitlist(
            unit: $unit,
            date: $date,
            startTime: '14:30:00',
            customerName: 'Half Hour Waitlister',
            phone: '09172220003',
        );
        $this->assertSame(BookingStatus::Waitlisted, $waitlisted->status);
        $this->assertNotNull($halfBooking->id);
    }

    public function test_non_zero_minute_opening_hours_and_free_units_confirm_immediately_without_ewallet(): void
    {
        $business = Business::factory()->activeSubscription(20)->create([
            'operating_open_time' => '08:30:00',
            'operating_close_time' => '17:30:00',
            'gcash_account_number' => null,
            'gcash_account_name' => null,
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $freeUnit = BookableUnit::factory()->for($business)->create(['rate' => 0]);
        $date = now('Asia/Manila')->addDay()->toDateString();

        $booking = app(SlotBookingService::class)->bookAvailableSlots(
            business: $business,
            customerName: 'Free Clinic Patient',
            phone: '09173330001',
            requestedSlots: [['bookable_unit_id' => $freeUnit->id, 'date' => $date, 'start_time' => '08:30:00']],
        );

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertEquals(0.0, (float) $booking->total_amount);
        $this->assertTrue($booking->canRevealCheckInQr());

        // Midnight wrap 23:00–00:00 must still be rejected
        $lateBiz = Business::factory()->activeSubscription(20)->create([
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '23:00:00',
        ]);
        $lateUnit = BookableUnit::factory()->for($lateBiz)->create(['rate' => 200]);

        try {
            app(SlotBookingService::class)->bookAvailableSlots(
                business: $lateBiz,
                customerName: 'Midnight Tester',
                phone: '09173330002',
                requestedSlots: [['bookable_unit_id' => $lateUnit->id, 'date' => $date, 'start_time' => '23:00:00']],
            );
            $this->fail('Expected 23:00–00:00 midnight wrap slot to be rejected.');
        } catch (InvalidSlotRequestException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_consumable_reschedule_waitlist_and_guest_cheaper_unit_move_preserve_financial_integrity(): void
    {
        $business = Business::factory()->activeSubscription(20)->create(['max_daily_hours_per_customer' => 4]);
        $table = BookableUnit::factory()->for($business)->create([
            'name' => 'Study Table 1',
            'rate' => 300,
            'pricing_model' => PricingModel::PerTableConsumable,
        ]);
        $vipCourt = BookableUnit::factory()->for($business)->create(['name' => 'VIP Court', 'rate' => 500]);
        $stdCourt = BookableUnit::factory()->for($business)->create(['name' => 'Standard Court', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDay()->toDateString();

        // 2-hour consumable booking = flat ₱300
        $consumable = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Study Student',
            phone: '09174440001',
            requestedSlots: [
                ['bookable_unit_id' => $table->id, 'date' => $date, 'start_time' => '10:00:00'],
                ['bookable_unit_id' => $table->id, 'date' => $date, 'start_time' => '11:00:00'],
            ],
        );
        $this->assertEquals(300.0, (float) $consumable->total_amount);
        $this->assertEquals(300.0, (float) $consumable->consumable_credit);

        // Reschedule to 14:00 & 15:00 — MUST stay flat ₱300 (not ₱600!)
        $moved = app(SlotBookingService::class)->rescheduleBooking($consumable, $table, $date, ['14:00:00', '15:00:00'], $owner);
        $this->assertEquals(300.0, (float) $moved->total_amount);
        $this->assertEquals(300.0, (float) $moved->consumable_credit);

        // Waitlist on consumable table preserves is_consumable & consumable_credit through promotion
        $wl = app(SlotBookingService::class)->joinSlotWaitlist($table, $date, '14:00:00', 'Waitlist Student', '09174440002');
        $this->assertTrue($wl->is_consumable);
        $this->assertEquals(300.0, (float) $wl->consumable_credit);

        app(SlotBookingService::class)->cancelOrMarkNoShow($moved, $owner, BookingStatus::Cancelled);
        $promoted = app(SlotBookingService::class)->promoteNextInQueue($owner, $table, $date, '14:00:00');
        $this->assertTrue($promoted->is_consumable);
        $this->assertEquals(300.0, (float) $promoted->consumable_credit);

        // Guest rescheduling confirmed ₱500 booking onto ₱300 unit preserves paid ₱500 total_amount
        $paidVip = $this->createConfirmedBooking(
            business: $business,
            customerName: 'VIP Guest',
            phone: '09174440003',
            requestedSlots: [['bookable_unit_id' => $vipCourt->id, 'date' => $date, 'start_time' => '16:00:00']],
        );
        $movedDown = app(SlotBookingService::class)->rescheduleBooking($paidVip, $stdCourt, $date, ['16:00:00'], null);
        $this->assertEquals(500.0, (float) $movedDown->total_amount);
    }

    public function test_annual_renewal_charges_8400_early_trial_stacks_and_suspended_owner_can_view_proof(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('subscription-proofs/renewal.png', 'fake-image-bytes');

        $admin = User::factory()->superAdmin()->create();
        $trialEnd = now()->addDays(20)->startOfSecond();
        $trialBiz = Business::factory()->create([
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => $trialEnd,
            'subscription_ends_at' => null,
        ]);

        app(SubscriptionService::class)->recordPaymentAndExtend($admin, $trialBiz, 365, 'GCash');

        $payment = SubscriptionPayment::query()->where('business_id', $trialBiz->id)->latest('id')->firstOrFail();
        $this->assertEquals(8400.0, (float) $payment->amount);

        $trialBiz->refresh();
        $this->assertTrue($trialBiz->subscription_ends_at->greaterThanOrEqualTo($trialEnd->copy()->addDays(364)));

        // Suspended owner can still download/view their own renewal proof without hitting billing-locked redirect
        $suspendedBiz = Business::factory()->create([
            'subscription_status' => SubscriptionStatus::Suspended,
            'is_manually_suspended' => true,
            'suspension_reason' => 'Overdue',
        ]);
        $owner = User::factory()->businessOwner($suspendedBiz)->create();
        $subPayment = SubscriptionPayment::query()->create([
            'business_id' => $suspendedBiz->id,
            'submitted_by_user_id' => $owner->id,
            'amount' => 700,
            'payment_channel' => 'GCash',
            'days_extended' => 30,
            'status' => SubscriptionPaymentStatus::Pending,
            'proof_path' => 'subscription-proofs/renewal.png',
        ]);

        $this->actingAs($owner)
            ->get(route('owner.subscription-payments.proof', ['payment' => $subPayment->id]))
            ->assertOk();
    }

    public function test_per_method_qr_upload_streaming_and_bank_transfer_requires_bank_details(): void
    {
        Storage::fake('local');

        $business = Business::factory()->activeSubscription(20)->create([
            'gcash_account_name' => 'Owner Wallet',
            'gcash_account_number' => '09171234567',
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::BankTransfer->value],
            'payment_accounts' => null,
        ]);
        $owner = User::factory()->businessOwner($business)->create();

        // Bank transfer must NOT silently fall back to GCash mobile number without bank_name
        $this->assertTrue($business->isPaymentMethodConfigured(PaymentMethod::GCash));
        $this->assertFalse($business->isPaymentMethodConfigured(PaymentMethod::BankTransfer));

        // Upload GCash QR image in OwnerSettings and verify public streaming endpoint serves it
        $qrFile = UploadedFile::fake()->image('gcash-qr.png', 400, 400);
        $this->actingAs($owner);

        Livewire::test(OwnerSettings::class)
            ->set('paymentQrUploads.gcash', $qrFile)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $business->refresh();
        $this->assertNotNull($business->paymentQrPathFor(PaymentMethod::GCash));

        $this->get(route('businesses.payment-qr', ['business' => $business->slug, 'method' => 'gcash']))
            ->assertOk();

        // Removing QR cleans up storage and returns 404 on QR endpoint
        Livewire::test(OwnerSettings::class)
            ->call('removePaymentQr', 'gcash');

        $this->assertNull($business->fresh()->paymentQrPathFor(PaymentMethod::GCash));
        $this->get(route('businesses.payment-qr', ['business' => $business->slug, 'method' => 'gcash']))
            ->assertNotFound();
    }

    public function test_password_reset_flow_and_deactivated_login_message_and_stale_session_logout(): void
    {
        Notification::fake();

        $business = Business::factory()->activeSubscription(20)->create();
        $owner = User::factory()->businessOwner($business)->create([
            'email' => 'recover@example.com',
            'password' => Hash::make('OldPassword123!'),
        ]);

        // Forgot password form renders cleanly
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset Your Password');

        // Request reset link + complete password reset
        $this->post(route('password.email'), ['email' => 'recover@example.com'])
            ->assertRedirect();

        $token = Password::broker()->createToken($owner);
        $this->get(route('password.reset', ['token' => $token, 'email' => 'recover@example.com']))
            ->assertOk()
            ->assertSee('Choose a New Password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'recover@example.com',
            'password' => 'NewSecurePass99!',
            'password_confirmation' => 'NewSecurePass99!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecurePass99!', $owner->fresh()->password));

        // Stale session hash gets signed out on next request even without database sessions
        $this->actingAs($owner->fresh())
            ->withSession([
                'auth.user_id' => $owner->id,
                'auth.password_hash' => Hash::make('OldPassword123!'),
            ])
            ->get('/owner')
            ->assertRedirect(route('login'));

        // Deactivated user receives an explicit deactivation message on login
        config(['security.login_captcha_enabled' => false]);
        $owner->forceFill(['is_active' => false])->save();

        $this->post('/login', [
            'email' => 'recover@example.com',
            'password' => 'NewSecurePass99!',
        ])->assertSessionHasErrors([
            'email' => 'Your account has been deactivated. Contact your Business Owner or Super Admin.',
        ]);
    }
}
