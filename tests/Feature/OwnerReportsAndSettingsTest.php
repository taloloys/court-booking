<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RefundStatus;
use App\Enums\StaffPermission;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerReports;
use App\Livewire\Owner\OwnerSettings;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\BusinessPromo;
use App\Models\User;
use App\Services\GroupSessionService;
use App\Services\OwnerReportService;
use App\Services\SlotBookingService;
use App\Services\StayBookingService;
use App\Services\WalkInBlockerService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesConfirmedBookings;
use Tests\TestCase;

class OwnerReportsAndSettingsTest extends TestCase
{
    use CreatesConfirmedBookings;
    use RefreshDatabase;

    public function test_owner_reports_accurately_aggregates_income_moved_refunds_and_walk_ins_with_tenant_isolation(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();

        $otherBusiness = Business::factory()->create(['auto_confirm_bookings' => true]);
        $otherUnit = BookableUnit::factory()->create(['business_id' => $otherBusiness->id, 'rate' => 999]);

        $bookingService = app(SlotBookingService::class);
        $walkInService = app(WalkInBlockerService::class);

        // 1. Confirmed & rescheduled booking (₱300 net income)
        $movedBooking = $this->createConfirmedBooking(
            business: $business,
            customerName: '=CMD|calc',
            phone: '09171110001',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => '2026-12-10', 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $bookingService->rescheduleBooking($movedBooking, $unit, '2026-12-10', ['11:00:00'], actor: $owner, reason: 'Rain');

        // 2. Refunded booking (₱300 refunded, excluded from net income)
        $refundedBooking = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Refunded Player',
            phone: '09171110002',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => '2026-12-10', 'start_time' => '13:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $bookingService->requestRefund($refundedBooking, 'Unable to play');
        $bookingService->resolveRefund($owner, $refundedBooking, RefundStatus::Approved, 'Returned via GCash');

        // 3. Walk-In block
        $walkInService->blockSlot($owner, $unit, '2026-12-10', '14:00:00');

        // 4. Other business booking (must never leak into $business report)
        $this->createConfirmedBooking(
            business: $otherBusiness,
            customerName: 'Other Tenant',
            phone: '09179999999',
            requestedSlots: [['bookable_unit_id' => $otherUnit->id, 'date' => '2026-12-10', 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        $reportService = app(OwnerReportService::class);
        $report = $reportService->buildReport($business, 'month');

        // ₱300 moved online booking + ₱300 on-site walk-in = ₱600 net income (refunded ₱300 excluded)
        $this->assertSame(600.0, $report['summary']['net_income']);
        $this->assertSame(300.0, $report['summary']['refunded_amount']);
        $this->assertSame(1, $report['summary']['moved']);
        $this->assertSame(1, $report['summary']['refund_approved']);
        $this->assertSame(1, $report['summary']['walk_in']);

        // Formula injection neutralization in CSV export
        $csvRows = $reportService->exportCsvRows($business->bookings()->with('slots.bookableUnit')->get());
        $flattened = collect($csvRows)->flatten()->implode('|');
        $this->assertStringContainsString("'=CMD|calc", $flattened);

        // Livewire page renders for owner
        $this->actingAs($owner)
            ->get('/owner/reports')
            ->assertOk()
            ->assertSee('Income & Activity Reports')
            ->assertDontSee('Other Tenant');

        Livewire::test(OwnerReports::class)
            ->call('setPeriod', 'today')
            ->assertSee('Net Booking Income')
            ->call('exportCsv')
            ->assertFileDownloaded();
    }

    public function test_owner_reports_tracks_financial_reconciliation_pending_qr_holds_refunds_ledger_filters_and_unit_csv(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'name' => 'Bayview Courts',
            'unit_label' => 'Court',
            'auto_confirm_bookings' => false,
            'accepted_payment_methods' => ['gcash', 'maya'],
            'max_daily_hours_per_customer' => 6,
        ]);
        $courtA = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court A', 'rate' => 400]);
        $courtB = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court B', 'rate' => 500]);
        $owner = User::factory()->businessOwner($business)->create();

        $otherBusiness = Business::factory()->create(['auto_confirm_bookings' => true]);
        $otherUnit = BookableUnit::factory()->create(['business_id' => $otherBusiness->id, 'rate' => 2500]);

        $bookingService = app(SlotBookingService::class);
        $walkInService = app(WalkInBlockerService::class);

        // Prior-month verified booking (₱500) to confirm lifetime_net_income > period net_income
        $this->travelTo(CarbonImmutable::parse('2026-11-15 09:00:00', 'Asia/Manila'));
        $this->createConfirmedBooking(
            business: $business,
            customerName: 'Prior Month Player',
            phone: '09172220001',
            requestedSlots: [['bookable_unit_id' => $courtB->id, 'date' => '2026-11-15', 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        // Back to current month: Dec 10, 2026
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        // 1. Verified online GCash booking (₱400) — confirmed by owner
        $gcashBooking = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Ana Verified',
            phone: '09172220002',
            requestedSlots: [['bookable_unit_id' => $courtA->id, 'date' => '2026-12-10', 'start_time' => '09:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $gcashBooking = $bookingService->submitPaymentProof($gcashBooking, 'payment-proofs/ana.jpg');
        $bookingService->approvePendingBooking($owner, $gcashBooking);

        // 2. Pending QR Verification Maya hold (₱500)
        $pendingQr = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Ben PendingQR',
            phone: '09172220003',
            requestedSlots: [['bookable_unit_id' => $courtB->id, 'date' => '2026-12-10', 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::Maya,
        );
        $pendingQr = $bookingService->submitPaymentProof($pendingQr, 'payment-proofs/ben.jpg');

        // 3. On-site Walk-In block on Court A (₱400)
        $walkInService->blockSlot($owner, $courtA, '2026-12-10', '11:00:00');

        // 4. Approved Refund (₱400) — checked-in booking refunded by owner (excluded from net income, counted in refunded & gross)
        $refunded = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Cara Refunded',
            phone: '09172220004',
            requestedSlots: [['bookable_unit_id' => $courtA->id, 'date' => '2026-12-10', 'start_time' => '13:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $refunded = $bookingService->checkIn($owner, $refunded);
        $bookingService->requestRefund($refunded, 'Weather');
        $bookingService->resolveRefund($owner, $refunded, RefundStatus::Approved, 'Returned cash');

        // 5. Requested Refund (still pending owner approval, ₱500) — checked-in booking with pending refund request
        $requestedRefund = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Dan RefundReq',
            phone: '09172220005',
            requestedSlots: [['bookable_unit_id' => $courtB->id, 'date' => '2026-12-10', 'start_time' => '14:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $requestedRefund = $bookingService->checkIn($owner, $requestedRefund);
        $bookingService->requestRefund($requestedRefund, 'Schedule conflict');

        // 6. Cancelled booking without refund (₱400 lost value)
        $cancelled = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Eli Cancelled',
            phone: '09172220006',
            requestedSlots: [['bookable_unit_id' => $courtA->id, 'date' => '2026-12-10', 'start_time' => '15:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $bookingService->cancelOrMarkNoShow($cancelled, $owner, BookingStatus::Cancelled, 'Changed plans');

        // 7. Other tenant booking (₱2500 — must never leak)
        $this->createConfirmedBooking(
            business: $otherBusiness,
            customerName: 'Foreign Tenant',
            phone: '09178889999',
            requestedSlots: [['bookable_unit_id' => $otherUnit->id, 'date' => '2026-12-10', 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        $reportService = app(OwnerReportService::class);
        $report = $reportService->buildReport($business, 'month');

        // Period verified net income: Ana (₱400) + Walk-In (₱400) + Dan (₱500, refund still requested/not approved) = ₱1,300
        $this->assertSame(1300.0, $report['summary']['net_income']);
        // Gross = Net (₱1,300) + Refunded (₱400) = ₱1,700
        $this->assertSame(1700.0, $report['summary']['gross_income']);
        // Lifetime = Prior month (₱500) + Current month (₱1,300) = ₱1,800
        $this->assertSame(1800.0, $report['summary']['lifetime_net_income']);
        // Online vs Walk-In: Online = Ana (₱400) + Dan (₱500) = ₱900; Walk-In = ₱400
        $this->assertSame(900.0, $report['summary']['online_income']);
        $this->assertSame(400.0, $report['summary']['walk_in_income']);
        // Pending QR Verification: Ben (₱500)
        $this->assertSame(500.0, $report['summary']['pending_verification_amount']);
        $this->assertSame(1, $report['summary']['pending_verification']);
        // Refunds & Lost
        $this->assertSame(400.0, $report['summary']['refunded_amount']);
        $this->assertSame(500.0, $report['summary']['pending_refund_amount']);
        $this->assertSame(400.0, $report['summary']['lost_amount']);

        // Unit totals reconcile across Court A & Court B
        $this->assertSame(1300.0, $report['unit_totals']['net_income']);
        $this->assertSame(500.0, $report['unit_totals']['pending_amount']);
        $this->assertSame(400.0, $report['unit_totals']['refunded_amount']);

        // Unit summary CSV includes TOTAL footer
        $unitCsv = $reportService->exportUnitSummaryCsvRows($business, $report);
        $this->assertSame('TOTAL', $unitCsv[count($unitCsv) - 1][0]);
        $this->assertSame('1300.00', $unitCsv[count($unitCsv) - 1][9]);

        // Livewire OwnerReports UI, search, payment method filter, status filter & dual exports
        $this->actingAs($owner);

        Livewire::test(OwnerReports::class)
            ->assertSee('Venue Revenue & Cash Flow')
            ->assertSee('100% Yours · 0% Commission')
            ->assertSee('Ana Verified')
            ->assertSee('Ben PendingQR')
            ->assertDontSee('Foreign Tenant')
            ->set('paymentMethodFilter', 'maya')
            ->assertSee('Ben PendingQR')
            ->assertDontSee('Ana Verified')
            ->set('paymentMethodFilter', 'all')
            ->set('ledgerFilter', 'pending_qr')
            ->assertSee($pendingQr->booking_code)
            ->assertDontSee('Ana Verified')
            ->set('ledgerFilter', 'all')
            ->set('ledgerSearch', $gcashBooking->booking_code)
            ->assertSee('Ana Verified')
            ->assertDontSee('Ben PendingQR')
            ->call('resetLedgerFilters')
            ->assertSee('Ana Verified')
            ->assertSee('Ben PendingQR')
            ->call('exportUnitSummaryCsv')
            ->assertFileDownloaded();
    }

    public function test_owner_can_self_manage_units_and_publish_promos_visible_on_public_pages(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'name' => 'Summit Courts',
            'slug' => 'summit-courts',
            'unit_label' => 'Court',
        ]);
        $existingUnit = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();

        // Book existingUnit so deletion protection is exercised
        $this->createConfirmedBooking(
            business: $business,
            customerName: 'History Player',
            phone: '09175556666',
            requestedSlots: [['bookable_unit_id' => $existingUnit->id, 'date' => '2026-12-10', 'start_time' => '15:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        $this->actingAs($owner);

        // Add new unit, protect booked unit from delete, delete unused unit
        Livewire::test(OwnerSettings::class)
            ->set('newUnitName', 'Court 2 VIP')
            ->set('newUnitDescription', 'Covered Indoor LED')
            ->set('newUnitRate', 450)
            ->set('newUnitCapacity', 4)
            ->call('addUnit')
            ->assertHasNoErrors()
            ->call('deleteUnit', $existingUnit->id)
            ->assertSee('already has reservation history');

        $newUnit = BookableUnit::query()->where('business_id', $business->id)->where('name', 'Court 2 VIP')->firstOrFail();
        $this->assertSame(450.0, (float) $newUnit->rate);

        // Prompting Delete Unused opens confirm/cancel alert; Cancel keeps the unit intact; Confirm deletes it
        Livewire::test(OwnerSettings::class)
            ->call('promptDeleteUnit', $newUnit->id)
            ->assertSet('confirmingDeleteUnitId', $newUnit->id)
            ->assertSee('Delete Court 2 VIP?')
            ->assertSee('Cancel')
            ->assertSee('Confirm Delete')
            ->call('cancelDeleteUnit')
            ->assertSet('confirmingDeleteUnitId', null)
            ->assertDontSee('Delete Court 2 VIP?');

        $this->assertDatabaseHas('bookable_units', ['id' => $newUnit->id]);

        Livewire::test(OwnerSettings::class)
            ->call('promptDeleteUnit', $newUnit->id)
            ->call('confirmDeleteUnit')
            ->assertSet('confirmingDeleteUnitId', null)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('bookable_units', ['id' => $newUnit->id]);

        // Publish a business promo and verify public display on / and /b/{slug}
        Livewire::test(OwnerSettings::class)
            ->call('applyPromoPreset', '3plus1')
            ->call('addPromo')
            ->assertHasNoErrors();

        $promo = BusinessPromo::query()->where('business_id', $business->id)->firstOrFail();
        $this->assertSame('3+1 HRS', $promo->badge_text);

        $this->get('/')
            ->assertOk()
            ->assertSee('3+1 HRS');

        $this->get("/b/{$business->slug}")
            ->assertOk()
            ->assertSee('3+1 Hours Barkada Promo');

        // Pause promo removes it from public display
        Livewire::test(OwnerSettings::class)
            ->call('togglePromo', $promo->id);

        $this->get("/b/{$business->slug}")
            ->assertOk()
            ->assertDontSee('3+1 Hours Barkada Promo');
    }

    public function test_owner_agenda_supports_date_stepping_passed_slot_toggle_and_timeline_inspection(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-06 18:30:00', 'Asia/Manila'));

        $studio = Business::factory()->create([
            'name' => 'Pulse Sound & Photo Studio',
            'unit_label' => 'Studio',
            'operating_open_time' => '09:00:00',
            'operating_close_time' => '21:00:00',
        ]);
        $studioA = BookableUnit::factory()->create(['business_id' => $studio->id, 'name' => 'Studio A', 'rate' => 600]);
        $studioB = BookableUnit::factory()->create(['business_id' => $studio->id, 'name' => 'Studio B', 'rate' => 750]);
        $owner = User::factory()->businessOwner($studio)->create();

        $this->actingAs($owner);

        Livewire::test(OwnerAgenda::class)
            ->assertOk()
            ->assertSee("Today's Studio Agenda", false)
            ->assertSee('Passed')
            ->assertSee('Hide 10 passed')
            ->call('toggleHidePassedSlots')
            ->assertSet('hidePassedSlots', true)
            ->assertSee('Show 10 passed')
            ->call('setViewMode', 'timeline')
            ->assertSee('Day Calendar')
            ->call('inspectUnit', $studioB->id)
            ->assertSet('activeUnitId', $studioB->id)
            ->assertSet('viewMode', 'grid')
            ->call('nextDate')
            ->assertSet('date', '2026-12-07')
            ->call('previousDate')
            ->assertSet('date', '2026-12-06');
    }

    public function test_owner_settings_normalizes_legacy_spaced_gcash_number_and_updates_daily_slot_limit(): void
    {
        $business = Business::factory()->create([
            'name' => 'Atelier Glow Salon & Spa',
            'slug' => 'atelier-glow-test',
            'max_daily_hours_per_customer' => 2,
            'gcash_account_number' => '0917 800 5566',
        ]);
        BookableUnit::factory()->for($business)->create(['name' => 'Styling Chair 1', 'rate' => 450]);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner);

        // Mount strips legacy spaces so HTML5 digits-only pattern never blocks saving Daily Slot Limit
        Livewire::test(OwnerSettings::class)
            ->assertSee('Daily Slot Limit')
            ->assertSet('gcashAccountNumber', '09178005566')
            ->set('maxDailyHoursPerCustomer', 5)
            ->call('saveSettings')
            ->assertHasNoErrors()
            ->assertSee('Business settings & payment rules saved.');

        $fresh = $business->fresh();
        $this->assertSame(5, $fresh->max_daily_hours_per_customer);
        $this->assertSame('09178005566', $fresh->gcash_account_number);

        // Public storefront reflects the updated daily limit immediately
        $this->get("/b/{$fresh->slug}")
            ->assertOk()
            ->assertSee('Max 5 slots/day')
            ->assertSee('0 / 5 hrs');
    }

    public function test_owner_reports_handles_stay_summaries_open_play_reconciliation_cash_open_play_date_basis_drilldown_overages_bom_and_staff_lockout(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Manila'));

        // === Part A: Sports Court with Open Play (online + cash), advance court booking, consumable overage & staff 403 ===
        $courtBiz = Business::factory()->sportsCourt(['pickleball'])->create([
            'name' => 'Ormoc Rally Courts',
            'group_sessions_enabled' => true,
            'auto_confirm_bookings' => true,
            'max_daily_hours_per_customer' => 6,
        ]);
        $court1 = BookableUnit::factory()->for($courtBiz)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($courtBiz)->create();
        $staff = User::factory()->businessStaff($courtBiz, [StaffPermission::CheckIn->value])->create();

        // Business staff remains strictly locked out of /owner/reports (Option A: 403 Forbidden)
        $this->actingAs($staff)->get(route('owner.reports'))->assertForbidden();

        // 1. Open Play session on Dec 15 with 1 online paid participant (₱150) + 1 cash paid participant (₱150)
        $sessionService = app(GroupSessionService::class);
        $session = $sessionService->createSession(
            actor: $owner,
            business: $courtBiz,
            unit: $court1,
            title: 'Tuesday Smash Open Play',
            sessionDate: '2026-12-15',
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 16,
            ratePerParticipant: 150.0,
            allowPayAtCourt: true,
        );
        $onlineReg = $sessionService->registerParticipant(
            session: $session,
            participantName: 'Open Play Online Player',
            contact: '09171110011',
            skillLevel: 'intermediate',
            paymentMethod: PaymentMethod::GCash,
        );
        app(SlotBookingService::class)->submitPaymentProof($onlineReg->booking, 'payment-proofs/op-online.jpg');

        $cashReg = $sessionService->registerParticipant(
            session: $session,
            participantName: 'Open Play Cash Player',
            contact: '09171110012',
            skillLevel: 'intermediate',
            actor: $owner,
            autoCheckIn: true,
        );
        $sessionService->markParticipantPaid($owner, $cashReg);
        $cashReg->refresh();
        $this->assertNull($cashReg->booking_id);

        // 2. Advance court booking created on Dec 10 for Play Date Dec 22 (₱300) + settled consumable overage (+₱150)
        $advanceBooking = $this->createConfirmedBooking(
            business: $courtBiz,
            customerName: 'Advance Player',
            phone: '09171110013',
            requestedSlots: [['bookable_unit_id' => $court1->id, 'date' => '2026-12-22', 'start_time' => '14:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );
        $advanceBooking->update([
            'is_consumable' => true,
            'consumable_credit' => 300,
            'actual_spend_amount' => 450,
            'consumable_balance_due' => 150,
            'consumable_settled_at' => now(),
        ]);

        $reportService = app(OwnerReportService::class);
        $bookedMonth = $reportService->buildReport($courtBiz, 'month', dateBasis: OwnerReportService::DATE_BASIS_BOOKED);

        // Band 1 net_income (₱150 online Open Play + ₱300 advance = ₱450) reconciles 100% with Band 3 unit_totals!
        $this->assertSame(450.0, $bookedMonth['summary']['net_income']);
        $this->assertSame(450.0, $bookedMonth['unit_totals']['net_income']);
        $this->assertSame(450.0, $bookedMonth['unit_rows'][0]['net_income']);
        // Additive cash Open Play & settled consumable overages surfaced cleanly without breaking net_income
        $this->assertSame(1, $bookedMonth['summary']['open_play_cash_count']);
        $this->assertSame(150.0, $bookedMonth['summary']['open_play_cash_income']);
        $this->assertSame(150.0, $bookedMonth['summary']['consumable_overage_income']);
        // Prior month had ₱0 income -> delta_pct stays null (no misleading +100% division-by-zero)
        $this->assertNull($bookedMonth['previous_period']['delta_pct']);
        $this->assertSame(450.0, $bookedMonth['previous_period']['delta_amount']);

        // Date basis toggle: under 'today' (Dec 10), Booked Date includes both bookings (₱450); Play Date excludes Dec 15 & Dec 22 (₱0)!
        $bookedToday = $reportService->buildReport($courtBiz, 'today', dateBasis: OwnerReportService::DATE_BASIS_BOOKED);
        $serviceToday = $reportService->buildReport($courtBiz, 'today', dateBasis: OwnerReportService::DATE_BASIS_SERVICE);
        $serviceDec20To25 = $reportService->buildReport($courtBiz, 'custom', '2026-12-20', '2026-12-25', OwnerReportService::DATE_BASIS_SERVICE);
        $this->assertSame(450.0, $bookedToday['summary']['net_income']);
        $this->assertSame(0.0, $serviceToday['summary']['net_income']);
        $this->assertSame(300.0, $serviceDec20To25['summary']['net_income']);

        // OwnerReports UI shows Open Play summary, additive cash Open Play badge, drillDownLedger & UTF-8 BOM CSV
        $this->actingAs($owner);
        $ownerReports = Livewire::test(OwnerReports::class)
            ->assertSee('Open Play: Tuesday Smash Open Play')
            ->assertSee('+₱150 Cash Open Play (1)')
            ->assertSee('+₱150 consumable overages')
            ->call('drillDownLedger', 'pending_qr')
            ->assertSet('ledgerFilter', 'pending_qr')
            ->assertDispatched('owner-reports-scroll-ledger')
            ->call('resetLedgerFilters')
            ->call('setDateBasis', 'service_date')
            ->assertSet('dateBasis', 'service_date');

        $csvDownload = $ownerReports->call('exportCsv');
        $csvDownload->assertFileDownloaded();
        $csvBytes = base64_decode((string) ($csvDownload->effects['download']['content'] ?? ''));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvBytes);
        $this->assertStringContainsString('Open Play: Tuesday Smash Open Play', $csvBytes);

        // === Part B: Multi-Mode Lodging / Boarding House (30-day stay 1-line summary, no cross-month double-count, mode breakdown & rate_label) ===
        $lodge = Business::factory()->category('pension_house')->create([
            'name' => 'Harbor Crest Boarding',
            'unit_label' => 'Room',
            'enabled_booking_modes' => [PricingModel::PerDay->value, PricingModel::PerMonth->value],
            'auto_confirm_bookings' => true,
        ]);
        $room = BookableUnit::factory()->for($lodge)->create([
            'name' => 'Room 101',
            'pricing_model' => PricingModel::PerDay,
            'enabled_booking_modes' => [PricingModel::PerDay->value, PricingModel::PerMonth->value],
            'rate' => 1500,
            'daily_rate' => 1500,
            'monthly_rate' => 6500,
        ]);
        $lodgeOwner = User::factory()->businessOwner($lodge)->create();

        $stayService = app(StayBookingService::class);
        $monthlyStay = $stayService->bookMonthlyStay(
            business: $lodge,
            unit: $room,
            moveInDate: '2026-12-20',
            months: 1,
            customerName: 'Monthly Boarder',
            phone: '09172223333',
            paymentMethod: PaymentMethod::GCash,
        );
        app(SlotBookingService::class)->submitPaymentProof($monthlyStay, 'payment-proofs/monthly.jpg');
        $monthlyStay->refresh();
        $this->assertGreaterThanOrEqual(30, $monthlyStay->slots()->count());

        // Dec 20 -> Jan 20 stay is counted ONCE in Dec 2026 under service_date, and ZERO in Jan 2027!
        $decStayReport = $reportService->buildReport($lodge, 'custom', '2026-12-01', '2026-12-31', OwnerReportService::DATE_BASIS_SERVICE);
        $janStayReport = $reportService->buildReport($lodge, 'custom', '2027-01-01', '2027-01-31', OwnerReportService::DATE_BASIS_SERVICE);
        $this->assertSame(6500.0, $decStayReport['summary']['net_income']);
        $this->assertSame(0.0, $janStayReport['summary']['net_income']);
        $this->assertStringContainsString('/night', $decStayReport['unit_rows'][0]['rate_label']);

        // Ledger & CSV show concise 1-line stay summary (NOT 32 stacked daily slot strings)
        $summaryLine = $reportService->formatBookingScheduleSummary($monthlyStay->load('slots.bookableUnit'));
        $this->assertStringContainsString('Room 101 · 1 Month', $summaryLine);
        $this->assertStringNotContainsString(';', $summaryLine);

        $this->actingAs($lodgeOwner);
        Livewire::test(OwnerReports::class)
            ->assertSee('By Stay / Booking Type')
            ->assertSee('Room 101 · 1 Month')
            ->assertSee('₱1,500/night')
            ->set('modeFilter', PricingModel::PerMonth->value)
            ->assertSee('Monthly Boarder')
            ->set('modeFilter', PricingModel::PerDay->value)
            ->assertDontSee('Monthly Boarder');
    }
}
