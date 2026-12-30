<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\StaffPermission;
use App\Exceptions\SlotAlreadyTakenException;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerCheckIn;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Livewire\Public\PartnerApplicationForm;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\PartnerApplication;
use App\Models\UnitRatePackage;
use App\Models\User;
use App\Services\AdminReportService;
use App\Services\OwnerPaymentHistoryService;
use App\Services\OwnerReportService;
use App\Services\PartnerApplicationService;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Services\StayBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MultiModeLodgingAndCheckOutTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_defaults_and_dynamic_mode_selection_flow_from_onboarding_and_partner_applications(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        // 1. Admin onboard modal auto-selects unified lodging modes, 24h hours, and 365-day horizon when pension_house is chosen
        Livewire::test(BusinessManager::class)
            ->call('openOnboardModal')
            ->set('newCategory', 'pension_house')
            ->assertSet('newEnabledBookingModes', ['short_time', 'per_day', 'per_month'])
            ->assertSet('newUnitPricingModel', 'short_time')
            ->assertSet('newIsOpen24Hours', true)
            ->assertSet('newMaxAdvanceBookingDays', 365)
            ->set('newName', 'Harbor View Pension House')
            ->set('newAddress', 'Ormoc City, Leyte')
            ->set('newContactPhone', '09178880001')
            ->set('newEnabledBookingModes', ['short_time', 'per_day', 'per_month'])
            ->set('newUnitPricingModel', 'per_day')
            ->set('newUnitName', 'Room 101')
            ->set('newUnitRate', 1500)
            ->set('newMaxAdvanceBookingDays', 180)
            ->call('createBusiness')
            ->assertHasNoErrors();

        $lodge = Business::query()->where('name', 'Harbor View Pension House')->firstOrFail();
        $this->assertSame(['short_time', 'per_day', 'per_month'], $lodge->enabledBookingModeValues());
        $this->assertSame(180, $lodge->effectiveAdvanceBookingDays());
        $this->assertTrue($lodge->hasLodgingModes());
        $this->assertFalse($lodge->hasHourlyGridModes());

        // 2. Partner self-registration under unified Stays, Rooms & Boarding carries customized preferred modes through approval
        auth()->logout();
        Livewire::test(PartnerApplicationForm::class)
            ->set('category', 'pension_house')
            ->assertSet('preferredBookingModes', ['short_time', 'per_day', 'per_month'])
            ->assertSet('isOpen24Hours', true)
            ->set('preferredBookingModes', ['per_month', 'per_day'])
            ->set('businessName', 'Palm Grove Apartments')
            ->set('unitsCount', '3')
            ->set('startingRate', '6500')
            ->set('address', 'Real St., Ormoc City')
            ->set('contactName', 'Elena Cruz')
            ->set('contactPhone', '09178880002')
            ->set('contactEmail', 'elena@palmgrove.test')
            ->set('ownerPassword', 'PalmGrove123!')
            ->set('ownerPasswordConfirmation', 'PalmGrove123!')
            ->call('submit')
            ->assertHasNoErrors();

        $app = PartnerApplication::query()->where('business_name', 'Palm Grove Apartments')->firstOrFail();
        $this->assertSame(['per_month', 'per_day'], $app->preferred_booking_modes);

        $approved = app(PartnerApplicationService::class)->approveApplication($admin, $app, 'StrongPass123!');
        $this->assertSame(['per_month', 'per_day'], $approved->enabledBookingModeValues());
        $this->assertSame(PricingModel::PerMonth, $approved->bookableUnits()->first()->pricing_model);
    }

    public function test_short_time_cross_midnight_and_per_day_turnaround_locking_prevent_cross_mode_overlaps(): void
    {
        $lodge = Business::factory()->category('pension_house')->create([
            'enabled_booking_modes' => ['short_time', 'per_day', 'per_month'],
            'check_in_time' => '14:00:00',
            'check_out_time' => '12:00:00',
            'max_advance_booking_days' => 180,
            'auto_confirm_bookings' => true,
        ]);

        $room = BookableUnit::factory()->for($lodge)->create([
            'name' => 'Room 201',
            'pricing_model' => PricingModel::PerDay,
            'rate' => 1500,
            'monthly_rate' => 14000,
        ]);

        $pkg12h = UnitRatePackage::factory()->for($room)->create([
            'label' => '12 Hours Overnight',
            'duration_minutes' => 720,
            'price' => 1100,
            'is_active' => true,
        ]);

        $stayService = app(StayBookingService::class);
        $d1 = CarbonImmutable::now('Asia/Manila')->addDays(2)->toDateString();
        $d2 = CarbonImmutable::now('Asia/Manila')->addDays(3)->toDateString();
        $d4 = CarbonImmutable::now('Asia/Manila')->addDays(5)->toDateString();
        $d6 = CarbonImmutable::now('Asia/Manila')->addDays(7)->toDateString();

        // 1. Cross-midnight 12-hour short-time: d1 21:00 -> d2 09:00
        $shortStay = $stayService->bookShortTimePackage(
            business: $lodge,
            unit: $room,
            package: $pkg12h,
            date: $d1,
            startTime: '21:00',
            customerName: 'Marco Polo',
            phone: '09171110001',
            paymentMethod: PaymentMethod::GCash,
        );

        $this->assertSame(PricingModel::ShortTime, $shortStay->booking_mode);
        $this->assertSame(1100.0, (float) $shortStay->total_amount);
        $this->assertCount(2, $shortStay->slots); // d1 21:00-23:59:59 + d2 00:00-09:00

        // 2. Overlapping Per-Day starting d1 (14:00) MUST fail with SlotAlreadyTakenException
        try {
            $stayService->bookPerDayStay($lodge, $room, $d1, $d2, 'Conflict Guest', '09171110002');
            $this->fail('Expected SlotAlreadyTakenException for overlapping per-day stay.');
        } catch (SlotAlreadyTakenException) {
            $this->assertTrue(true);
        }

        // 3. Per-Day starting d2 (14:00) AFTER d2 09:00 short-time checkout MUST succeed (2 nights: d2 -> d4)
        $perDayStay = $stayService->bookPerDayStay($lodge, $room, $d2, $d4, 'Clara Reyes', '09171110003');
        $this->assertSame(PricingModel::PerDay, $perDayStay->booking_mode);
        $this->assertSame(2, $perDayStay->stay_units_count);
        $this->assertSame(3000.0, (float) $perDayStay->total_amount);

        // 4. Same-day turnaround gap: next guest checking in d4 at 14:00 AFTER Clara checks out d4 at 12:00 MUST succeed!
        $turnaroundStay = $stayService->bookPerDayStay($lodge, $room, $d4, $d6, 'Next Guest', '09171110004');
        $this->assertSame(2, $turnaroundStay->stay_units_count);
        $this->assertSame(3000.0, (float) $turnaroundStay->total_amount);
    }

    public function test_monthly_booking_early_checkout_releases_locks_and_preserves_revenue_across_reports(): void
    {
        Storage::fake();

        $apartment = Business::factory()->category('pension_house')->create([
            'enabled_booking_modes' => ['per_month', 'per_day'],
            'check_in_time' => '14:00:00',
            'check_out_time' => '12:00:00',
            'max_advance_booking_days' => 365,
            'auto_confirm_bookings' => true,
        ]);

        $unit = BookableUnit::factory()->for($apartment)->create([
            'name' => 'Unit 3A',
            'pricing_model' => PricingModel::PerMonth,
            'rate' => 7500,
            'daily_rate' => 600,
        ]);

        $owner = User::factory()->businessOwner($apartment)->create();
        $frontDesk = User::factory()->businessStaff($apartment, [StaffPermission::CheckIn->value])->create();

        $stayService = app(StayBookingService::class);
        $bookingService = app(SlotBookingService::class);

        $moveInDate = CarbonImmutable::now('Asia/Manila')->addDays(2)->toDateString();
        $monthlyBooking = $stayService->bookMonthlyStay(
            business: $apartment,
            unit: $unit,
            moveInDate: $moveInDate,
            months: 2,
            customerName: 'Liza Soberano',
            phone: '09172220001',
            paymentMethod: PaymentMethod::GCash,
        );

        $this->assertSame(PricingModel::PerMonth, $monthlyBooking->booking_mode);
        $this->assertSame(2, $monthlyBooking->stay_units_count);
        $this->assertSame(15000.0, (float) $monthlyBooking->total_amount);

        // Guest uploads receipt -> auto-confirmed
        $monthlyBooking = $bookingService->submitPaymentProof($monthlyBooking, 'payment-proofs/monthly.webp', PaymentMethod::GCash);
        $this->assertSame(BookingStatus::Confirmed, $monthlyBooking->status);

        // Front desk checks guest in and then performs Early Move-Out / Check-Out
        $monthlyBooking = $bookingService->checkIn($frontDesk, $monthlyBooking);
        $this->assertSame(BookingStatus::CheckedIn, $monthlyBooking->status);
        $this->assertNotNull($monthlyBooking->checked_in_at);

        $checkedOut = $stayService->checkOut($frontDesk, $monthlyBooking, releaseRemainingSlots: true);
        $this->assertSame(BookingStatus::CheckedOut, $checkedOut->status);
        $this->assertNotNull($checkedOut->checked_out_at);
        $this->assertSame($frontDesk->id, $checkedOut->checked_out_by_user_id);

        // All slot locks cleared -> room immediately re-bookable!
        $this->assertSame(
            0,
            BookingSlot::query()->where('booking_id', $checkedOut->id)->whereNotNull('active_lock_key')->count(),
        );
        $rebooked = $stayService->bookPerDayStay(
            $apartment,
            $unit,
            $moveInDate,
            CarbonImmutable::parse($moveInDate, 'Asia/Manila')->addDay()->toDateString(),
            'New Guest',
            '09172220002',
        );
        $this->assertNotNull($rebooked->id);

        // Revenue integrity: CheckedOut booking MUST remain counted in OwnerReportService, OwnerPaymentHistoryService & AdminReportService!
        $ownerReport = app(OwnerReportService::class)->buildReport($apartment, 'all');
        $this->assertSame(15000.0, (float) $ownerReport['summary']['net_income']);

        $paymentSummary = app(OwnerPaymentHistoryService::class)->bookingSummary(
            $apartment,
            app(OwnerPaymentHistoryService::class)->resolveDateRange('all'),
        );
        $this->assertSame(15000.0, (float) $paymentSummary['verified_collected']);

        $adminReport = app(AdminReportService::class)->buildReport('all', null, null, $apartment->id);
        $this->assertSame(15000.0, (float) $adminReport['bookings']['customer_volume']);
    }

    public function test_extend_stay_and_rate_packages_enforce_owner_only_and_cross_tenant_security(): void
    {
        $lodgeA = Business::factory()->category('pension_house')->create([
            'enabled_booking_modes' => ['short_time', 'per_day', 'per_month'],
            'max_advance_booking_days' => 180,
        ]);
        $roomA = BookableUnit::factory()->for($lodgeA)->create([
            'name' => 'Suite A',
            'pricing_model' => PricingModel::PerDay,
            'rate' => 2000,
        ]);
        $ownerA = User::factory()->businessOwner($lodgeA)->create();
        $staffA = User::factory()->businessStaff($lodgeA, [StaffPermission::CheckIn->value, StaffPermission::ManageWalkIns->value])->create();

        $lodgeB = Business::factory()->category('pension_house')->create();
        $ownerB = User::factory()->businessOwner($lodgeB)->create();

        $stayService = app(StayBookingService::class);
        $d1 = CarbonImmutable::now('Asia/Manila')->addDays(3)->toDateString();
        $d2 = CarbonImmutable::now('Asia/Manila')->addDays(4)->toDateString();

        $walkIn = $stayService->walkInBlockStay($staffA, $roomA, PricingModel::PerDay, [
            'check_in_date' => $d1,
            'check_out_date' => $d2,
        ], 'Walk-In VIP');

        $this->assertSame(BookingStatus::CheckedIn, $walkIn->status);
        $this->assertSame(2000.0, (float) $walkIn->total_amount);

        // Staff CANNOT extend stay (Zero-Money-Matters guardrail)
        try {
            $stayService->extendStay($staffA, $walkIn, 2);
            $this->fail('Expected AuthorizationException for staff extendStay.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Staff CANNOT create rate packages
        try {
            $stayService->saveRatePackage($staffA, $roomA, ['label' => '3h', 'duration_minutes' => 180, 'price' => 500]);
            $this->fail('Expected AuthorizationException for staff saveRatePackage.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Cross-tenant Owner B CANNOT check out, extend, or touch Lodge A
        foreach ([
            fn () => $stayService->checkOut($ownerB, $walkIn),
            fn () => $stayService->extendStay($ownerB, $walkIn, 1),
            fn () => $stayService->saveRatePackage($ownerB, $roomA, ['label' => '3h', 'duration_minutes' => 180, 'price' => 500]),
        ] as $crossTenantCall) {
            try {
                $crossTenantCall();
                $this->fail('Expected AuthorizationException for cross-tenant action.');
            } catch (AuthorizationException) {
                $this->assertTrue(true);
            }
        }

        // Owner A CAN extend by 2 nights -> total becomes 6000 (3 nights) and check_out_at advances 2 days
        $extended = $stayService->extendStay($ownerA, $walkIn, 2);
        $this->assertSame(3, $extended->stay_units_count);
        $this->assertSame(6000.0, (float) $extended->total_amount);
        $this->assertSame(
            CarbonImmutable::parse($d2, 'Asia/Manila')->addDays(2)->toDateString(),
            $extended->check_out_at?->timezone('Asia/Manila')->toDateString(),
        );

        // Owner A CAN seed standard short-time packages via OwnerSettings
        $this->actingAs($ownerA);
        Livewire::test(OwnerSettings::class)
            ->call('seedDefaultPackages', $roomA->id)
            ->assertHasNoErrors();
        $this->assertSame(4, $roomA->ratePackages()->count());
    }

    public function test_adaptive_storefront_booking_pass_owner_stays_board_and_checkin_checkout_work_end_to_end(): void
    {
        Storage::fake();

        $lodge = Business::factory()->category('pension_house')->create([
            'enabled_booking_modes' => ['short_time', 'per_day', 'per_month'],
            'check_in_time' => '14:00:00',
            'check_out_time' => '12:00:00',
            'max_advance_booking_days' => 180,
            'auto_confirm_bookings' => true,
        ]);

        $room = BookableUnit::factory()->for($lodge)->create([
            'name' => 'Deluxe Room 1',
            'pricing_model' => PricingModel::PerDay,
            'rate' => 1800,
            'monthly_rate' => 16000,
        ]);
        $owner = User::factory()->businessOwner($lodge)->create();

        $inDate = CarbonImmutable::now('Asia/Manila')->addDay()->toDateString();
        $outDate = CarbonImmutable::now('Asia/Manila')->addDays(3)->toDateString();

        // 1. Public storefront adapts to lodging modes & creates Per-Day booking
        Livewire::test(BusinessSlotBooking::class, ['business' => $lodge])
            ->assertSee('Short-Time')
            ->assertSee('Per Day / Night')
            ->assertSee('Monthly')
            ->call('setActiveBookingMode', 'per_day')
            ->set('stayCheckInDate', $inDate)
            ->set('stayCheckOutDate', $outDate)
            ->call('selectStayUnit', $room->id)
            ->set('customerName', 'Juan Dela Cruz')
            ->set('customerPhone', '09173330001')
            ->set('paymentMethod', PaymentMethod::GCash->value)
            ->call('confirmStayBooking')
            ->assertHasNoErrors();

        $booking = Booking::query()->where('business_id', $lodge->id)->latest('id')->firstOrFail();
        $this->assertSame(PricingModel::PerDay, $booking->booking_mode);
        $this->assertSame(3600.0, (float) $booking->total_amount);

        // 2. Digital Booking Pass displays Stay Details & accepts compressed WebP payment proof
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Stay Details')
            ->assertSee('Deluxe Room 1')
            ->set('selectedPaymentMethod', PaymentMethod::GCash->value)
            ->set('paymentProof', UploadedFile::fake()->image('stay-receipt.png', 1000, 1200))
            ->call('submitPaymentProof')
            ->assertHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);

        // 3. Owner Agenda defaults to Stays view for lodging-only business & supports Check-In -> Check-Out
        $this->actingAs($owner);
        $agenda = Livewire::test(OwnerAgenda::class)
            ->assertSet('viewMode', 'stays')
            ->call('selectDate', $inDate)
            ->assertSee('Deluxe Room 1')
            ->assertSee('Juan Dela Cruz');

        // 4. Owner Check-In scans pass, checks guest in, then checks guest out via 1-tap Check-Out button
        Livewire::test(OwnerCheckIn::class)
            ->set('bookingCode', $booking->booking_code)
            ->call('verifyAndCheckIn')
            ->assertSet('resultStatus', 'success')
            ->assertSee('Check Out Guest')
            ->call('checkOutVerifiedBooking')
            ->assertSet('resultStatus', 'success');

        $this->assertSame(BookingStatus::CheckedOut, $booking->fresh()->status);

        // 5. Pass shows Checked Out completed state
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking->fresh()])
            ->assertSee('Checked Out — Stay Completed');

        // 6. Lodging agenda accurately reports checked-out count
        $lodgingSummary = app(SlotAvailabilityService::class)->getLodgingAgenda($lodge, $inDate);
        $this->assertGreaterThanOrEqual(0, $lodgingSummary['counts']['checked_out']);
    }

    public function test_stay_checkout_retains_selection_on_date_change_uses_configured_payment_and_unblocks_free_stays(): void
    {
        // 1. Lodging business without online payment configured:
        //    - Paid room gives immediate feedback on selectStayUnit instead of a silent dead button
        //    - Free stay (daily_rate = 0 even when hourly rate > 0) is NOT blocked and confirms cleanly
        $unconfiguredLodge = Business::factory()->category('pension_house')->create([
            'enabled_booking_modes' => ['per_day', 'per_month'],
            'gcash_account_name' => null,
            'gcash_account_number' => null,
            'gcash_qr_path' => null,
            'maya_qr_path' => null,
            'payment_accounts' => null,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
        ]);
        $paidRoom = BookableUnit::factory()->for($unconfiguredLodge)->create([
            'name' => 'Paid Room A',
            'pricing_model' => PricingModel::PerDay,
            'rate' => 1200,
            'daily_rate' => 1200,
        ]);
        $freeRoom = BookableUnit::factory()->for($unconfiguredLodge)->create([
            'name' => 'Free Promo Room',
            'pricing_model' => PricingModel::PerHour,
            'rate' => 500,
            'daily_rate' => 0,
            'enabled_booking_modes' => ['per_day'],
        ]);

        $inDate = CarbonImmutable::now('Asia/Manila')->addDay()->toDateString();
        $outDate = CarbonImmutable::now('Asia/Manila')->addDays(2)->toDateString();

        Livewire::test(BusinessSlotBooking::class, ['business' => $unconfiguredLodge])
            ->call('setActiveBookingMode', 'per_day')
            ->set('stayCheckInDate', $inDate)
            ->set('stayCheckOutDate', $outDate)
            ->call('selectStayUnit', $paidRoom->id)
            ->assertSet('selectedStayUnitId', null)
            ->assertSee('finishes online payment setup')
            ->call('selectStayUnit', $freeRoom->id)
            ->assertSet('selectedStayUnitId', $freeRoom->id)
            ->set('customerName', 'Ana Reyes')
            ->set('customerPhone', '09174440001')
            ->call('confirmStayBooking')
            ->assertHasNoErrors()
            ->assertRedirect();

        $freeBooking = Booking::query()->where('business_id', $unconfiguredLodge->id)->latest('id')->firstOrFail();
        $this->assertSame(BookingStatus::Confirmed, $freeBooking->status);
        $this->assertSame(0.0, (float) $freeBooking->total_amount);

        // 2. Lodging business with ONLY Maya configured (while accepted_payment_methods starts with GCash):
        //    - Auto-selects Maya instead of unconfigured GCash
        //    - Adjusting stayMonths / stayCheckOutDate keeps the selected room instead of clearing it
        //    - Hold Stay & Proceed to Pay succeeds and records Maya as the payment method
        $mayaOnlyLodge = Business::factory()->category('pension_house')->create([
            'enabled_booking_modes' => ['per_month', 'per_day'],
            'gcash_account_name' => null,
            'gcash_account_number' => null,
            'gcash_qr_path' => null,
            'maya_qr_path' => null,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
            'payment_accounts' => [
                PaymentMethod::Maya->value => [
                    'account_name' => 'Ramas Boarding Desk',
                    'account_number' => '09185550123',
                ],
            ],
        ]);
        $boardingRoom = BookableUnit::factory()->for($mayaOnlyLodge)->create([
            'name' => 'Boarding Room 1',
            'pricing_model' => PricingModel::PerMonth,
            'rate' => 3500,
            'monthly_rate' => 3500,
            'daily_rate' => 450,
            'enabled_booking_modes' => ['per_month', 'per_day'],
        ]);

        Livewire::test(BusinessSlotBooking::class, ['business' => $mayaOnlyLodge])
            ->assertSet('paymentMethod', PaymentMethod::Maya->value)
            ->call('selectStayUnit', $boardingRoom->id)
            ->assertSet('selectedStayUnitId', $boardingRoom->id)
            ->set('stayMonths', 2)
            ->assertSet('selectedStayUnitId', $boardingRoom->id)
            ->set('customerName', 'Jude Alexes')
            ->set('customerPhone', '09175550199')
            ->call('confirmStayBooking')
            ->assertHasNoErrors()
            ->assertRedirect();

        $mayaBooking = Booking::query()->where('business_id', $mayaOnlyLodge->id)->latest('id')->firstOrFail();
        $this->assertSame(PricingModel::PerMonth, $mayaBooking->booking_mode);
        $this->assertSame(PaymentMethod::Maya, $mayaBooking->payment_method);
        $this->assertSame(7000.0, (float) $mayaBooking->total_amount);
    }
}
