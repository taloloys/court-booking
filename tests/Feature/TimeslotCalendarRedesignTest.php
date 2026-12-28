<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Public\BusinessSlotBooking;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TimeslotCalendarRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_week_occupancy_summary_and_merged_timeline_columns_merge_multi_hour_bookings(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:30:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '08:00:00',
            'operating_close_time' => '14:00:00',
        ]);
        $court1 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 2', 'rate' => 300]);

        $booking = Booking::factory()->create([
            'business_id' => $business->id,
            'customer_name' => 'Camille Mendoza',
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
            'payment_method' => PaymentMethod::GCash,
            'total_amount' => 600,
        ]);

        foreach (['09:00:00' => '10:00:00', '10:00:00' => '11:00:00'] as $start => $end) {
            BookingSlot::create([
                'booking_id' => $booking->id,
                'bookable_unit_id' => $court1->id,
                'date' => '2026-12-10',
                'start_time' => $start,
                'end_time' => $end,
                'unit_rate' => 300,
                'active_lock_key' => BookingSlot::makeActiveLockKey($court1->id, '2026-12-10', $start),
            ]);
        }

        $service = app(SlotAvailabilityService::class);
        $summary = $service->getWeekOccupancySummary($business, '2026-12-10', 7);

        $this->assertCount(7, $summary);
        $this->assertSame('Today', $summary[0]['day_label']);
        $this->assertSame(12, $summary[0]['total_slots']);
        $this->assertSame(2, $summary[0]['booked_slots']);
        $this->assertSame(17, $summary[0]['occupancy_pct']);
        $this->assertNotEmpty($summary[0]['highlights']);
        $this->assertSame('Camille Mendoza', $summary[0]['highlights'][0]['customer_name']);

        $matrix = $service->getDailyMatrix($business, '2026-12-10');
        $timeline = $service->buildMergedTimelineColumns($matrix, 'all', false);

        $this->assertTrue($timeline['current_time_indicator']['show']);
        $this->assertSame('10:30 AM', $timeline['current_time_indicator']['label']);

        $court1Segments = $timeline['units'][0]['segments'];
        $mergedSegment = collect($court1Segments)->firstWhere('type', 'booking');
        $this->assertNotNull($mergedSegment);
        $this->assertSame(2, $mergedSegment['span']);
        $this->assertSame('09:00 AM', $mergedSegment['start_label']);
        $this->assertSame('11:00 AM', $mergedSegment['end_label']);
    }

    public function test_owner_agenda_supports_day_calendar_week_calendar_compact_grid_and_walk_in_mode(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        $court1 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        $court2 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 2', 'rate' => 300]);
        $owner = User::factory()->create([
            'role' => UserRole::BusinessOwner,
            'business_id' => $business->id,
        ]);

        $date = '2026-12-10';
        $court2Key = "{$court2->id}|{$date}|14:00:00";

        Livewire::actingAs($owner)
            ->test(OwnerAgenda::class)
            ->assertSet('viewMode', 'timeline')
            ->assertSee('Day Calendar')
            ->assertSee('Week Calendar')
            ->assertSee('Compact Grid')
            ->call('inspectSlot', $court2Key)
            ->assertSee('Court 2')
            ->assertSee('Open & Available')
            ->call('toggleWalkInMode')
            ->assertSet('walkInMode', true)
            ->call('handleSlotTap', $court1->id, "{$court1->id}|{$date}|13:00:00")
            ->assertSee('Walk-In Block')
            ->call('setViewMode', 'week')
            ->assertSee('7-Day Occupancy Calendar')
            ->call('jumpToDayFromWeek', '2026-12-11')
            ->assertSet('date', '2026-12-11')
            ->assertSet('viewMode', 'timeline')
            ->call('setViewMode', 'grid')
            ->assertSee('Morning')
            ->assertSee('Afternoon')
            ->assertSee('Evening');

        $this->assertTrue(
            BookingSlot::query()
                ->where('bookable_unit_id', $court1->id)
                ->whereDate('date', '2026-12-10')
                ->where('start_time', '13:00:00')
                ->exists()
        );
    }

    public function test_public_booking_view_defaults_to_chips_and_switches_to_timeline_with_enriched_date_strip(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 2', 'rate' => 350]);

        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->assertSet('scheduleLayout', 'chips')
            ->assertSee('Morning')
            ->assertSee('Afternoon')
            ->assertSee('Evening')
            ->assertSee('open')
            ->call('setScheduleLayout', 'timeline')
            ->assertSet('scheduleLayout', 'timeline')
            ->assertSee('Calendar Timeline')
            ->assertSee('Court 1')
            ->assertSee('Court 2');
    }
}
