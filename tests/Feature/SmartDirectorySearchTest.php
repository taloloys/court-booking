<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\SportType;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Services\DirectorySearchParser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SmartDirectorySearchTest extends TestCase
{
    use RefreshDatabase;

    private function createSportsBusiness(string $name, array $sportTypes, int $unitCount = 2, float $rate = 300.0): Business
    {
        $category = BusinessCategory::query()->where('slug', 'sports_court')->firstOrFail();

        $business = Business::factory()->create([
            'name' => $name,
            'business_category_id' => $category->id,
            'sport_types' => $sportTypes,
            'unit_label' => 'Court',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'gcash_account_name' => 'Owner GCash',
            'gcash_account_number' => '09171234567',
            'accepted_payment_methods' => ['gcash'],
        ]);

        for ($i = 1; $i <= $unitCount; $i++) {
            BookableUnit::factory()->create([
                'business_id' => $business->id,
                'name' => "Court {$i}",
                'rate' => $rate,
                'slot_duration_minutes' => 60,
                'is_active' => true,
            ]);
        }

        return $business->fresh(['activeUnits']);
    }

    public function test_typo_tolerance_matches_sport_keywords_and_strips_misspelled_tokens(): void
    {
        $parser = app(DirectorySearchParser::class);
        $today = CarbonImmutable::parse('2027-01-01', 'Asia/Manila');

        $badminton = $parser->parse('Badmintion 4-5pm', $today);
        $this->assertSame([SportType::Badminton->value], $badminton['detected_sport_types']);
        $this->assertSame('16:00:00', $badminton['detected_time']);
        $this->assertSame('17:00:00', $badminton['detected_end_time']);
        $this->assertSame([], $badminton['keywords']);

        $pickleball = $parser->parse('Picleball 4-5pm tomorrow', $today);
        $this->assertSame([SportType::Pickleball->value], $pickleball['detected_sport_types']);
        $this->assertSame('16:00:00', $pickleball['detected_time']);
        $this->assertSame('17:00:00', $pickleball['detected_end_time']);
        $this->assertSame('2027-01-02', $pickleball['detected_date']);
        $this->assertSame([], $pickleball['keywords']);
    }

    public function test_single_matching_store_auto_redirects_on_submit_but_not_while_typing(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 09:00:00', 'Asia/Manila'));

        $badmintonShop = $this->createSportsBusiness('Smash Zone Badminton', [SportType::Badminton->value], 2, 300);
        $this->createSportsBusiness('Dink Club Pickleball', [SportType::Pickleball->value], 2, 350);

        $firstUnit = $badmintonShop->activeUnits->first();

        // Typing (updatedSearch) must NOT redirect
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'Badmintion 4-5pm')
            ->assertNoRedirect()
            ->assertSee('Smash Zone Badminton')
            ->assertDontSee('Dink Club Pickleball');

        // Explicit Search (submitSearch) auto-redirects directly to that store's slot matrix
        $expectedUrl = route('businesses.show', [
            'business' => $badmintonShop->slug,
            'date' => '2027-01-02',
            'time' => '16:00:00',
            'end' => '17:00:00',
            'autoscroll' => 1,
            'unit' => $firstUnit->id,
        ]).'#booking-slot-matrix';

        Livewire::test(BusinessDirectory::class)
            ->set('search', 'Badmintion 4-5pm')
            ->call('submitSearch')
            ->assertRedirect($expectedUrl);

        CarbonImmutable::setTestNow();
    }

    public function test_multiple_matching_stores_show_live_open_court_chips_capped_at_four(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 09:00:00', 'Asia/Manila'));

        $shopA = $this->createSportsBusiness('Alpha Pickleball Hub', [SportType::Pickleball->value], 5, 300);
        $shopB = $this->createSportsBusiness('Beta Pickleball Arena', [SportType::Pickleball->value], 2, 400);

        // Book Court 1 at 4-5pm on shopB so only Court 2 is open there
        $shopBCourt1 = $shopB->activeUnits->firstWhere('name', 'Court 1');
        $booking = Booking::factory()->create([
            'business_id' => $shopB->id,
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
            'payment_method' => PaymentMethod::GCash,
            'total_amount' => 400,
        ]);
        BookingSlot::create([
            'booking_id' => $booking->id,
            'bookable_unit_id' => $shopBCourt1->id,
            'date' => '2027-01-02',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'unit_rate' => 400,
            'active_lock_key' => BookingSlot::makeActiveLockKey($shopBCourt1->id, '2027-01-02', '16:00:00'),
        ]);

        Livewire::test(BusinessDirectory::class)
            ->set('search', 'pickleball 4-5pm')
            ->call('submitSearch')
            ->assertNoRedirect()
            ->assertSee('Alpha Pickleball Hub')
            ->assertSee('Beta Pickleball Arena')
            ->assertSee('Court 1 · 4–5 PM · ₱300')
            ->assertSee('Court 4 · 4–5 PM · ₱300')
            ->assertDontSee('Court 5 · 4–5 PM · ₱300')
            ->assertSee('+1 more')
            ->assertSee('Court 2 · 4–5 PM · ₱400')
            ->assertDontSee('Court 1 · 4–5 PM · ₱400');

        // Verify clicking Court 2 on Beta Pickleball Arena pre-selects Court 2 specifically
        $shopBCourt2 = $shopB->activeUnits->firstWhere('name', 'Court 2');
        Livewire::withQueryParams([
            'date' => '2027-01-02',
            'time' => '16:00:00',
            'end' => '17:00:00',
            'unit' => $shopBCourt2->id,
            'autoscroll' => 1,
        ])
            ->test(BusinessSlotBooking::class, ['business' => $shopB])
            ->assertSet('selectedSlots', ["{$shopBCourt2->id}|2027-01-02|16:00:00"]);

        CarbonImmutable::setTestNow();
    }

    public function test_sold_out_stores_at_searched_time_show_waitlist_fallback_instead_of_dead_end(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 09:00:00', 'Asia/Manila'));

        $shop = $this->createSportsBusiness('Full House Badminton', [SportType::Badminton->value], 1, 300);
        $court1 = $shop->activeUnits->first();

        $booking = Booking::factory()->create([
            'business_id' => $shop->id,
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
            'payment_method' => PaymentMethod::GCash,
            'total_amount' => 300,
        ]);
        BookingSlot::create([
            'booking_id' => $booking->id,
            'bookable_unit_id' => $court1->id,
            'date' => '2027-01-02',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'unit_rate' => 300,
            'active_lock_key' => BookingSlot::makeActiveLockKey($court1->id, '2027-01-02', '16:00:00'),
        ]);

        Livewire::test(BusinessDirectory::class)
            ->set('search', 'badminton 4-5pm')
            ->call('submitSearch')
            ->assertNoRedirect()
            ->assertSee('Full House Badminton')
            ->assertSee('4:00 PM – 5:00 PM is full — View other open times / Join Waitlist')
            ->assertDontSee('No matching businesses found');

        CarbonImmutable::setTestNow();
    }
}
