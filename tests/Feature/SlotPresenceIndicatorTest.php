<?php

namespace Tests\Feature;

use App\Livewire\Public\BusinessSlotBooking;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Services\SlotPresenceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SlotPresenceIndicatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_visitor_sees_somebody_is_viewing_now_when_first_visitor_selects_slot(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        $unit = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        $date = '2026-12-10';
        $slotKey = "{$unit->id}|{$date}|15:00:00";

        // Visitor A selects 3:00 PM slot
        $presence = app(SlotPresenceService::class);
        $presence->syncViewerSelection($business->id, $date, 'visitor-a-token', [$slotKey]);

        // Visitor A does not count themselves
        $this->assertSame([], $presence->otherViewerCounts($business->id, $date, 'visitor-a-token'));

        // Visitor B sees 1 other viewer on that exact slot
        $this->assertSame([$slotKey => 1], $presence->otherViewerCounts($business->id, $date, 'visitor-b-token'));

        // Livewire storefront renders the legend & "Viewing now" badge for Visitor B
        session()->put('rally.viewer_token', 'visitor-b-token');

        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->set('date', $date)
            ->assertSee('Somebody is viewing now')
            ->assertSee('Viewing now');

        // Clearing Visitor A removes the indicator
        $presence->clearViewer($business->id, $date, 'visitor-a-token');
        $this->assertSame([], $presence->otherViewerCounts($business->id, $date, 'visitor-b-token'));
    }
}
