<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PricingModel;
use App\Exceptions\InvalidBookingStateException;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerCheckIn;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\User;
use App\Services\SlotBookingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ConsumablePricingAndSettlementTest extends TestCase
{
    use RefreshDatabase;

    public function test_per_hour_court_computes_per_hour_while_study_hub_per_table_computes_flat_consumable_credit(): void
    {
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();
        $bookingService = app(SlotBookingService::class);

        // 1. Standard Court (Per Hour): ₱300/hr × 3 hours = ₱900 (non-consumable)
        $courtBiz = Business::factory()->sportsCourt()->create([
            'name' => 'Hourly Pickleball Court',
            'max_daily_hours_per_customer' => 4,
        ]);
        $court1 = BookableUnit::factory()->for($courtBiz)->create([
            'name' => 'Court 1',
            'rate' => 300,
            'pricing_model' => PricingModel::PerHour,
        ]);

        $courtBooking = $bookingService->bookAvailableSlots($courtBiz, 'Juan Player', '09171110001', [
            ['bookable_unit_id' => $court1->id, 'date' => $tomorrow, 'start_time' => '14:00:00'],
            ['bookable_unit_id' => $court1->id, 'date' => $tomorrow, 'start_time' => '15:00:00'],
            ['bookable_unit_id' => $court1->id, 'date' => $tomorrow, 'start_time' => '16:00:00'],
        ]);

        $this->assertSame(900.0, $courtBooking->total_amount);
        $this->assertFalse($courtBooking->is_consumable);
        $this->assertSame(0.0, $courtBooking->consumable_credit);

        // 2. Study Hub (Per Table · Consumable): ₱300/table × 3 hours on Table 1 = ₱300 flat consumable
        $studyCategory = BusinessCategory::query()->where('slug', 'study_hub')->firstOrFail();
        $studyHub = Business::factory()->category($studyCategory)->create([
            'name' => 'Brew & Study Hub',
            'unit_label' => 'Table',
            'max_daily_hours_per_customer' => 6,
        ]);
        $table1 = BookableUnit::factory()->for($studyHub)->consumable(300)->create(['name' => 'Table 1']);
        $table2 = BookableUnit::factory()->for($studyHub)->consumable(400)->create(['name' => 'Table 2']);

        $singleTableBooking = $bookingService->bookAvailableSlots($studyHub, 'Maria Student', '09172220002', [
            ['bookable_unit_id' => $table1->id, 'date' => $tomorrow, 'start_time' => '14:00:00'],
            ['bookable_unit_id' => $table1->id, 'date' => $tomorrow, 'start_time' => '15:00:00'],
            ['bookable_unit_id' => $table1->id, 'date' => $tomorrow, 'start_time' => '16:00:00'],
        ]);

        $this->assertSame(300.0, $singleTableBooking->total_amount);
        $this->assertTrue($singleTableBooking->is_consumable);
        $this->assertSame(300.0, $singleTableBooking->consumable_credit);
        $this->assertSame(0.0, $singleTableBooking->consumable_balance_due);
        $this->assertCount(3, $singleTableBooking->slots);
        $this->assertSame([300.0, 0.0, 0.0], $singleTableBooking->slots->pluck('unit_rate')->all());

        // 3. Reserving two distinct consumable tables sums each table's consumable amount once (₱300 + ₱400 = ₱700)
        $twoTablesBooking = $bookingService->bookAvailableSlots($studyHub, 'Barkada Group', '09173330003', [
            ['bookable_unit_id' => $table1->id, 'date' => $tomorrow, 'start_time' => '10:00:00'],
            ['bookable_unit_id' => $table1->id, 'date' => $tomorrow, 'start_time' => '11:00:00'],
            ['bookable_unit_id' => $table2->id, 'date' => $tomorrow, 'start_time' => '10:00:00'],
            ['bookable_unit_id' => $table2->id, 'date' => $tomorrow, 'start_time' => '11:00:00'],
        ]);

        $this->assertSame(700.0, $twoTablesBooking->total_amount);
        $this->assertTrue($twoTablesBooking->is_consumable);
        $this->assertSame(700.0, $twoTablesBooking->consumable_credit);
    }

    public function test_owner_settings_public_booking_checkin_and_pass_compute_consumable_balance_end_to_end(): void
    {
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();
        $studyCategory = BusinessCategory::query()->where('slug', 'study_hub')->firstOrFail();

        $studyHub = Business::factory()->category($studyCategory)->create([
            'name' => 'Kape & Focus Study Hub',
            'unit_label' => 'Table',
            'max_daily_hours_per_customer' => 4,
            'auto_confirm_bookings' => true,
        ]);
        $table1 = BookableUnit::factory()->for($studyHub)->create([
            'name' => 'Table 1',
            'rate' => 200,
            'pricing_model' => PricingModel::PerHour,
        ]);
        $owner = User::factory()->businessOwner($studyHub)->create();

        // 1. Owner switches Table 1 to Per Table (Consumable) at ₱300 via OwnerSettings
        Livewire::actingAs($owner)
            ->test(OwnerSettings::class)
            ->set('unitsState.0.pricing_model', PricingModel::PerTableConsumable->value)
            ->set('unitsState.0.rate', 300)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $table1->refresh();
        $this->assertSame(PricingModel::PerTableConsumable, $table1->pricing_model);
        $this->assertSame(300.0, $table1->rate);

        // Directory card clearly advertises per-table consumable rate
        Livewire::test(BusinessDirectory::class)
            ->assertSee('Kape & Focus Study Hub')
            ->assertSee('From ₱300/table · Consumable');

        // 2. Guest selects 2 consecutive hours on Table 1 -> live total stays ₱300 consumable deposit
        $storefront = Livewire::test(BusinessSlotBooking::class, ['business' => $studyHub])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $table1->id, '14:00:00')
            ->call('toggleSlot', $table1->id, '15:00:00')
            ->assertSee('Consumable Deposit (Direct to Owner)')
            ->assertSee('₱300')
            ->assertSee('100% Consumable Credit')
            ->set('customerName', 'Alyssa Cruz')
            ->set('customerPhone', '09175550199')
            ->call('confirmBooking');

        $booking = Booking::query()->where('customer_name', 'Alyssa Cruz')->firstOrFail();
        $storefront->assertRedirect(route('bookings.pass', ['booking' => $booking->booking_code]));
        $this->assertSame(300.0, $booking->total_amount);
        $this->assertTrue($booking->is_consumable);
        $this->assertSame(300.0, $booking->consumable_credit);

        // 3. Guest uploads GCash proof -> auto-confirmed with ₱300 consumable credit unlocked
        Storage::fake();
        $receipt = UploadedFile::fake()->image('table-consumable.jpg', 640, 960);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('100% Consumable')
            ->set('paymentReferenceNumber', 'GCASH-STUDY-300')
            ->set('paymentProof', $receipt)
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Consumable Credit & On-Site Bill');

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);

        // 4. Guest checks in via OwnerCheckIn and spends ₱450 on coffee & snacks -> balance due = ₱150
        Livewire::actingAs($owner)
            ->test(OwnerCheckIn::class)
            ->set('bookingCode', $booking->booking_code)
            ->call('verifyAndCheckIn')
            ->assertSet('verifiedDetails.is_consumable', true)
            ->assertSet('verifiedDetails.consumable_credit', 300.0)
            ->set('checkInSpendAmount', '450')
            ->set('checkInSpendNotes', '2 Iced Spanish Latte, 1 Pasta')
            ->call('saveVerifiedConsumableSpend', false)
            ->assertHasNoErrors()
            ->assertSee('₱150 remaining balance');

        $booking->refresh();
        $this->assertSame(BookingStatus::CheckedIn, $booking->status);
        $this->assertSame(450.0, $booking->actual_spend_amount);
        $this->assertSame(150.0, $booking->consumable_balance_due);
        $this->assertNull($booking->consumable_settled_at);

        // Customer's Digital Pass reflects the exact ₱450 - ₱300 = ₱150 balance live
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Balance Due: ₱150')
            ->assertSee('2 Iced Spanish Latte, 1 Pasta')
            ->assertSee('₱450');

        // 5. Owner marks the ₱150 remaining balance paid from OwnerAgenda modal
        Livewire::actingAs($owner)
            ->test(OwnerAgenda::class)
            ->call('openConsumableModal', $booking->id)
            ->assertSet('showConsumableModal', true)
            ->assertSet('consumableCreditAmount', 300.0)
            ->set('consumableActualSpend', '450')
            ->call('saveConsumableSpend', true)
            ->assertSet('showConsumableModal', false);

        $booking->refresh();
        $this->assertTrue($booking->isConsumableSettled());
        $this->assertSame($owner->id, $booking->consumable_settled_by_user_id);
        $this->assertTrue(AuditLog::query()->where('action', 'booking.consumable_settled')->exists());

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Settled ✓');

        // 6. Spending less than consumable credit (₱250 < ₱300) computes ₱0 balance due and ₱50 credit remaining
        $updatedBelowCredit = app(SlotBookingService::class)->recordConsumableSpend(
            actor: $owner,
            booking: $booking,
            actualSpend: 250.0,
            notes: '1 Matcha Latte, 1 Muffin',
            markSettled: true,
        );

        $this->assertSame(0.0, $updatedBelowCredit->consumable_balance_due);
        $this->assertSame(50.0, $updatedBelowCredit->remainingConsumableCredit());
    }

    public function test_consumable_spend_enforces_tenant_isolation_and_booking_state_invariants(): void
    {
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();
        $bookingService = app(SlotBookingService::class);

        $studyHub = Business::factory()->create(['unit_label' => 'Table']);
        $table1 = BookableUnit::factory()->for($studyHub)->consumable(300)->create(['name' => 'Table 1']);
        $hubOwner = User::factory()->businessOwner($studyHub)->create();

        $otherBusiness = Business::factory()->create();
        $otherOwner = User::factory()->businessOwner($otherBusiness)->create();

        $pendingBooking = $bookingService->bookAvailableSlots($studyHub, 'Pending Guest', '09174440004', [
            ['bookable_unit_id' => $table1->id, 'date' => $tomorrow, 'start_time' => '13:00:00'],
        ]);

        // Cross-tenant owner is blocked with AuthorizationException
        try {
            $bookingService->recordConsumableSpend($otherOwner, $pendingBooking, 450.0);
            $this->fail('Expected AuthorizationException for cross-tenant consumable spend update.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Unverified pending_verification hold cannot deduct consumable spend yet
        try {
            $bookingService->recordConsumableSpend($hubOwner, $pendingBooking, 450.0);
            $this->fail('Expected InvalidBookingStateException for pending_verification booking.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('confirmed or checked in', mb_strtolower($e->getMessage()));
        }

        // Non-consumable hourly court rejects recordConsumableSpend
        $court = BookableUnit::factory()->for($studyHub)->create([
            'name' => 'Court 1',
            'rate' => 300,
            'pricing_model' => PricingModel::PerHour,
        ]);
        $hourlyBooking = $bookingService->bookAvailableSlots($studyHub, 'Hourly Guest', '09175550005', [
            ['bookable_unit_id' => $court->id, 'date' => $tomorrow, 'start_time' => '16:00:00'],
        ]);
        $bookingService->submitPaymentProof($hourlyBooking, 'REF-HOURLY-01', 'payment-proofs/hourly.jpg');

        try {
            $bookingService->recordConsumableSpend($hubOwner, $hourlyBooking->fresh(), 450.0);
            $this->fail('Expected InvalidBookingStateException for non-consumable hourly booking.');
        } catch (InvalidBookingStateException $e) {
            $this->assertStringContainsString('consumable deposit', mb_strtolower($e->getMessage()));
        }
    }
}
