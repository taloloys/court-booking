<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerReports;
use App\Livewire\Owner\OwnerSettings;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\BusinessPromo;
use App\Models\User;
use App\Services\OwnerReportService;
use App\Services\SlotBookingService;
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
            ->assertSee('All-Studios Timeline')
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
            ->assertSee('0 / 5 slots');
    }
}
