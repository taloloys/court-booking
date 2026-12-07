<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Exceptions\SlotAlreadyTakenException;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessSlotBooking;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HalfHourUpsellAndPhase4Test extends TestCase
{
    use RefreshDatabase;

    public function test_half_hour_upsell_pricing_overlap_locking_and_full_hour_continuation_cap(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-08 07:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '08:00:00',
            'operating_close_time' => '22:00:00',
            'max_daily_hours_per_customer' => 2,
            'auto_confirm_bookings' => true,
            'accepted_payment_methods' => [PaymentMethod::OnSite->value],
        ]);

        $unit = BookableUnit::factory()->for($business)->create([
            'name' => 'Court 1',
            'rate' => 300.00,
            'allow_half_hour' => true,
            'half_hour_rate' => 180.00,
            'slot_duration_minutes' => 60,
        ]);

        $service = app(SlotBookingService::class);
        $date = '2026-12-08';

        // 1. Standalone 30-min booking is priced at half_hour_rate (₱180)
        $firstHalf = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Alex Rivera',
            phone: '09171234567',
            requestedSlots: [
                ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '09:00:00', 'duration_minutes' => 30],
            ],
            paymentMethod: PaymentMethod::OnSite,
        );

        $this->assertEquals(180.00, (float) $firstHalf->total_amount);

        // 2. Full 1-hour booking overlapping 09:00–09:30 is atomically rejected
        try {
            $service->bookAvailableSlots(
                business: $business,
                customerName: 'Other Player',
                phone: '09179998888',
                requestedSlots: [
                    ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '09:00:00'],
                ],
                paymentMethod: PaymentMethod::OnSite,
            );
            $this->fail('Expected SlotAlreadyTakenException when 1-hour booking overlaps a 30-minute booking.');
        } catch (SlotAlreadyTakenException) {
            $this->assertTrue(true);
        }

        // 3. Same customer extends into adjacent 09:30–10:00 -> billed only ₱120 (total capped at ₱300!)
        $secondHalf = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Alex Rivera',
            phone: '09171234567',
            requestedSlots: [
                ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '09:30:00', 'duration_minutes' => 30],
            ],
            paymentMethod: PaymentMethod::OnSite,
        );

        $this->assertEquals(120.00, (float) $secondHalf->total_amount);
        $this->assertEquals(300.00, (float) $firstHalf->total_amount + (float) $secondHalf->total_amount);

        // 4. Full 1-hour booking at 11:00–12:00 blocks a 30-min booking at 11:30–12:00
        $fullHour = $service->bookAvailableSlots(
            business: $business,
            customerName: 'Jamie Cruz',
            phone: '09185554444',
            requestedSlots: [
                ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '11:00:00'],
            ],
            paymentMethod: PaymentMethod::OnSite,
        );
        $this->assertEquals(300.00, (float) $fullHour->total_amount);

        $this->expectException(SlotAlreadyTakenException::class);
        $service->bookAvailableSlots(
            business: $business,
            customerName: 'Late Comer',
            phone: '09187776666',
            requestedSlots: [
                ['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '11:30:00', 'duration_minutes' => 30],
            ],
            paymentMethod: PaymentMethod::OnSite,
        );
    }

    public function test_owner_settings_and_public_storefront_support_half_hour_upsell_and_compact_agenda(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-08 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '08:00:00',
            'operating_close_time' => '20:00:00',
            'auto_confirm_bookings' => true,
            'accepted_payment_methods' => [PaymentMethod::OnSite->value],
        ]);
        $unit = BookableUnit::factory()->for($business)->create([
            'name' => 'Court A',
            'rate' => 300.00,
            'allow_half_hour' => false,
            'half_hour_rate' => null,
        ]);
        $owner = User::factory()->create([
            'role' => UserRole::BusinessOwner,
            'business_id' => $business->id,
        ]);

        // Owner enables 30-min upsell in /owner/settings
        $this->actingAs($owner);
        Livewire::test(OwnerSettings::class)
            ->set('unitsState.0.allow_half_hour', true)
            ->set('unitsState.0.half_hour_rate', 180)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $unit->refresh();
        $this->assertTrue($unit->allow_half_hour);
        $this->assertEquals(180.00, $unit->half_hour_rate);

        // Compact Owner Agenda supports time-block jump & tap-to-act slot inspection drawer
        $slotKey = "{$unit->id}|2026-12-08|09:00:00";
        Livewire::test(OwnerAgenda::class)
            ->call('setPeriodFilter', 'morning')
            ->assertSet('periodFilter', 'morning')
            ->call('inspectSlot', $slotKey)
            ->assertSet('inspectedSlotKey', $slotKey)
            ->assertSee('+ Walk-In Block')
            ->call('closeSlotDrawer')
            ->assertSet('inspectedSlotKey', null);

        // Public Storefront shows 1-Hour (Save ₱60) vs 30-Min selector
        auth()->logout();
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->assertSee('Choose Booking Duration')
            ->assertSee('Save ₱60')
            ->call('setDurationMode', 30)
            ->assertSet('durationMode', 30)
            ->assertSee('30-Min Slots');
    }
}
