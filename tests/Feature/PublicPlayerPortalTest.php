<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Public\BookingPassLookup;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\DirectorySearchParser;
use App\Services\SlotBookingService;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesConfirmedBookings;
use Tests\TestCase;

class PublicPlayerPortalTest extends TestCase
{
    use CreatesConfirmedBookings;
    use RefreshDatabase;

    public function test_business_directory_shows_onboarding_empty_state_and_keeps_default_url_clean_when_no_businesses_exist(): void
    {
        Business::factory()->inactive()->create(['name' => 'Draft Venue']);

        $today = CarbonImmutable::now('Asia/Manila')->toDateString();
        $tomorrow = CarbonImmutable::now('Asia/Manila')->addDay()->toDateString();

        Livewire::test(BusinessDirectory::class)
            ->assertSet('date', '')
            ->assertSee('Now onboarding partners')
            ->assertSee('New venues are onboarding soon.')
            ->assertSee('No partner businesses listed yet')
            ->assertSee('Apply for 30-Day Free Trial')
            ->assertSee('How It Works')
            ->assertDontSee('No matching businesses found')
            ->assertDontSee('Reset Filters')
            ->assertDontSee('0 venues live')
            ->call('selectDate', $tomorrow)
            ->assertSet('date', $tomorrow)
            ->call('selectDate', $today)
            ->assertSet('date', '');
    }

    public function test_business_directory_filters_by_category_search_time_and_hides_inactive_businesses(): void
    {
        $sports = Business::factory()->sportsCourt()->create(['name' => 'Bayview Pickleball Arena']);
        BookableUnit::factory()->for($sports)->create(['name' => 'Court 1', 'rate' => 300]);

        $salon = Business::factory()->salonSpa()->create([
            'name' => 'Atelier Glow Salon',
            'operating_open_time' => '09:00:00',
            'operating_close_time' => '18:00:00',
        ]);
        BookableUnit::factory()->for($salon)->create(['name' => 'Chair 1', 'rate' => 450]);

        $inactive = Business::factory()->inactive()->create(['name' => 'Closed Test Space']);
        BookableUnit::factory()->for($inactive)->create(['name' => 'Room 1']);

        Livewire::test(BusinessDirectory::class)
            ->assertSee('Bayview Pickleball Arena')
            ->assertSee('Atelier Glow Salon')
            ->assertDontSee('Closed Test Space')
            ->call('setCategory', 'salon_spa')
            ->assertSee('Atelier Glow Salon')
            ->assertDontSee('Bayview Pickleball Arena')
            ->call('setCategory', 'all')
            ->set('search', 'Pickleball')
            ->assertSee('Bayview Pickleball Arena')
            ->assertDontSee('Atelier Glow Salon')
            ->set('search', 'NonexistentXYZ')
            ->assertSee('No matching businesses found')
            ->assertSee('NonexistentXYZ')
            ->call('resetFilters')
            ->assertSee('Bayview Pickleball Arena')
            ->assertSee('Atelier Glow Salon');
    }

    public function test_business_directory_supports_multi_word_promo_description_and_natural_time_date_search(): void
    {
        $sports = Business::factory()->sportsCourt()->create([
            'name' => 'Ormoc Pickleball Hub',
            'address' => 'Real St., Ormoc City',
            'description' => 'Indoor Taraflex tournament courts.',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        BookableUnit::factory()->for($sports)->create(['name' => 'Court 1', 'rate' => 300]);
        $sports->promos()->create([
            'title' => '3+1 Barkada Promo',
            'badge_text' => '3+1 HRS + FREE WATER',
            'description' => 'Complimentary cold drinking water',
            'is_active' => true,
        ]);

        $salon = Business::factory()->salonSpa()->create([
            'name' => 'Atelier Glow Salon',
            'address' => 'Bonifacio St., Ormoc City',
            'description' => 'Hair styling and scalp spa.',
            'operating_open_time' => '09:00:00',
            'operating_close_time' => '18:00:00',
        ]);
        BookableUnit::factory()->for($salon)->create(['name' => 'Chair 1', 'rate' => 450]);

        Livewire::test(BusinessDirectory::class)
            // Multi-word across name + address
            ->set('search', 'ormoc salon')
            ->assertSee('Atelier Glow Salon')
            ->assertDontSee('Ormoc Pickleball Hub')
            // Promo keyword search + match-reason badge
            ->set('search', 'free water')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Matched · Promo: 3+1 HRS + FREE WATER')
            ->assertDontSee('Atelier Glow Salon')
            // Description keyword search + match-reason badge
            ->set('search', 'taraflex')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertSee('Matched · Details:')
            ->assertDontSee('Atelier Glow Salon')
            // Typo-tolerant "Did you mean" suggestion & 1-click apply
            ->set('search', 'pikleball')
            ->assertSee('No matching businesses found')
            ->assertSee('Did you mean:')
            ->assertSee('Ormoc Pickleball Hub')
            ->call('applySuggestedSearch', 'Ormoc Pickleball Hub')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertDontSee('No matching businesses found')
            // Natural time + date query (7pm tomorrow: only sports open until 10pm; salon closes at 6pm)
            ->set('search', '7pm tomorrow')
            ->assertSee('Time: 7:00 PM')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertDontSee('Atelier Glow Salon')
            ->call('clearSearch')
            ->assertSee('Atelier Glow Salon')
            ->assertSee('Ormoc Pickleball Hub');
    }

    public function test_customer_can_book_multiple_slots_preserving_each_unit_and_date_switch_resets_selection(): void
    {
        $business = Business::factory()->create([
            'name' => 'Ormoc Pickleball Hub',
            'max_daily_hours_per_customer' => 2,
            'auto_confirm_bookings' => true,
        ]);
        $unit1 = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $unit2 = BookableUnit::factory()->for($business)->create(['name' => 'Court 2', 'rate' => 350]);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();
        $dayAfter = now('Asia/Manila')->addDays(2)->toDateString();

        // Date-tab switching resets previously selected slots
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit1->id, '17:00:00')
            ->assertCount('selectedSlots', 1)
            ->call('selectDate', $dayAfter)
            ->assertCount('selectedSlots', 0);

        $component = Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit1->id, '17:00:00')
            ->call('toggleSlot', $unit2->id, '18:00:00')
            ->assertCount('selectedSlots', 2)
            ->assertSee('Court 1 · ₱300')
            ->assertSee('Court 2 · ₱350')
            ->set('customerName', 'Camille Mendoza')
            ->set('customerPhone', '0917 555 0194')
            ->call('confirmBooking');

        $booking = Booking::query()->with('slots')->firstOrFail();

        $component->assertRedirect(route('bookings.pass', ['booking' => $booking->booking_code]));

        $this->assertSame(BookingStatus::PendingVerification, $booking->status);
        $this->assertSame(650.0, $booking->total_amount);
        $this->assertCount(2, $booking->slots);

        Storage::fake();
        $receipt = UploadedFile::fake()->image('multi-slot-receipt.jpg', 800, 1200);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Check-In QR Locked')
            ->set('paymentReferenceNumber', 'GCASH-MULTI-01')
            ->set('paymentProof', $receipt)
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Confirmed — Ready for Your Slot')
            ->assertSee($booking->booking_code)
            ->assertSee('Court 1')
            ->assertSee('05:00 PM – 06:00 PM')
            ->assertSee('Court 2')
            ->assertSee('06:00 PM – 07:00 PM')
            ->assertSeeHtml('<svg');
    }

    public function test_manual_qr_hold_pass_accepts_reference_and_blocks_duplicates(): void
    {
        $business = Business::factory()->salonSpa()->manualPaymentApproval(15)->create();
        $chair = BookableUnit::factory()->for($business)->create(['name' => 'Chair 1', 'rate' => 450]);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $chair->id, '10:00:00')
            ->set('customerName', 'Tricia Aquino')
            ->set('customerPhone', '09175550100')
            ->set('paymentMethod', PaymentMethod::GCash->value)
            ->call('confirmBooking');

        $booking = Booking::query()->firstOrFail();
        $this->assertSame(BookingStatus::PendingVerification, $booking->status);

        // Pre-existing booking with REF-8888
        Booking::factory()->for($business)->create([
            'payment_method' => PaymentMethod::GCash,
            'payment_reference_number' => 'REF-8888',
        ]);

        Storage::fake();
        $dupReceipt = UploadedFile::fake()->image('dup-receipt.jpg', 640, 960);
        $goodReceipt = UploadedFile::fake()->image('good-receipt.jpg', 640, 960);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Slot Held — Submit Payment Proof to Unlock QR')
            ->set('paymentReferenceNumber', 'REF-8888')
            ->set('paymentProof', $dupReceipt)
            ->call('submitPaymentProof')
            ->assertSee('already been submitted')
            ->set('paymentReferenceNumber', 'REF-9999')
            ->set('paymentProof', $goodReceipt)
            ->call('submitPaymentProof')
            ->assertSee('Proof Submitted')
            ->assertSee('REF-9999');
    }

    public function test_concurrent_slot_collision_prompts_second_customer_to_join_waitlist_queue(): void
    {
        $business = Business::factory()->create(['max_daily_hours_per_customer' => 2]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $playerB = Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit->id, '17:00:00')
            ->set('customerName', 'Marco Reyes')
            ->set('customerPhone', '09182304411');

        app(SlotBookingService::class)->bookAvailableSlots($business, 'Ana Santos', '09171112222', [
            ['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '17:00:00'],
        ]);

        $playerB->call('confirmBooking')
            ->assertNoRedirect()
            ->assertSet('collisionSlot.bookable_unit_id', $unit->id)
            ->assertSee('Join Waitlist for Court 1');
    }

    public function test_waitlist_join_self_cancel_and_owner_promotion_live_updates_digital_pass(): void
    {
        $business = Business::factory()->create(['max_daily_hours_per_customer' => 2]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Room 1']);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $bookingService = app(SlotBookingService::class);
        $primary = $bookingService->bookAvailableSlots($business, 'Ana Santos', '09171112222', [
            ['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '17:00:00'],
        ]);

        $waitlistFlow = Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('openWaitlistSheet', $unit->id, '17:00:00')
            ->assertSet('showWaitlistSheet', true)
            ->assertSet('waitlistNextRank', 1)
            ->set('waitlistName', 'Marco Reyes')
            ->set('waitlistPhone', '0918 230 4411')
            ->call('submitWaitlist');

        $waitlistBooking = Booking::query()
            ->where('status', BookingStatus::Waitlisted->value)
            ->firstOrFail();

        $waitlistFlow->assertRedirect(route('bookings.pass', ['booking' => $waitlistBooking->booking_code]));

        $player2Pass = Livewire::test(DigitalBookingPass::class, ['booking' => $waitlistBooking])
            ->assertSee('Waitlisted — Position #1 in Queue');

        Livewire::test(DigitalBookingPass::class, ['booking' => $primary])
            ->call('startCancel')
            ->call('confirmCancel')
            ->assertSee('Cancelled — Slot Released');

        $bookingService->promoteNextInQueue($owner, $unit, $tomorrow, '17:00:00');

        $player2Pass->call('refreshPass')
            ->assertSee('Slot Held — Submit Payment Proof to Unlock QR')
            ->assertDontSee('#1 IN LINE');
    }

    public function test_daily_cap_error_is_surfaced_when_customer_exceeds_business_limit(): void
    {
        $business = Business::factory()->create(['max_daily_hours_per_customer' => 1]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        app(SlotBookingService::class)->bookAvailableSlots($business, 'Camille Mendoza', '09175550194', [
            ['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '16:00:00'],
        ]);

        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit->id, '17:00:00')
            ->set('customerName', 'Camille Mendoza')
            ->set('customerPhone', '+63 917 555 0194')
            ->call('confirmBooking')
            ->assertNoRedirect()
            ->assertSee('Daily limit reached');
    }

    public function test_booking_pass_lookup_finds_existing_code_and_reports_unknown_code(): void
    {
        $business = Business::factory()->create();
        $booking = Booking::factory()->for($business)->create([
            'booking_code' => 'RL-20261203-ABC123',
        ]);

        Livewire::test(BookingPassLookup::class)
            ->set('bookingCode', 'RL-99999999-NOPE')
            ->call('findPass')
            ->assertNoRedirect()
            ->assertSee('No booking pass found')
            ->set('bookingCode', 'rl-20261203-abc123')
            ->call('findPass')
            ->assertRedirect(route('bookings.pass', ['booking' => $booking->booking_code]));
    }

    public function test_directory_search_parser_bounds_raw_length_and_keyword_count(): void
    {
        $parser = app(DirectorySearchParser::class);
        $today = CarbonImmutable::parse('2026-12-10', 'Asia/Manila')->startOfDay();

        $oversizedQuery = implode(' ', array_map(
            static fn (int $i): string => "term{$i}",
            range(1, 60),
        ));

        $parsed = $parser->parse($oversizedQuery, $today);

        $this->assertLessThanOrEqual(DirectorySearchParser::MAX_RAW_LENGTH, mb_strlen($parsed['raw']));
        $this->assertCount(DirectorySearchParser::MAX_KEYWORDS, $parsed['keywords']);
    }

    public function test_phone_validation_strictly_rejects_letters_and_invalid_symbols(): void
    {
        $this->assertFalse(PhoneNormalizer::isValid('abc09175550194'));
        $this->assertFalse(PhoneNormalizer::isValid('0917-ABC-1234'));
        $this->assertFalse(PhoneNormalizer::isValid('0917!5550194'));
        $this->assertFalse(PhoneNormalizer::isValid('12345'));
        $this->assertTrue(PhoneNormalizer::isValid('09175550194'));
        $this->assertTrue(PhoneNormalizer::isValid('+63 917 555 0194'));

        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit->id, '17:00:00')
            ->set('customerName', 'Juan Tester')
            ->set('customerPhone', 'abc09175550194')
            ->call('confirmBooking')
            ->assertHasErrors(['customerPhone']);

        $this->assertDatabaseCount('bookings', 0);
    }
}
