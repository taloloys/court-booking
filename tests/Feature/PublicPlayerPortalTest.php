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
            // Sport typo tolerance directly matches Pickleball
            ->set('search', 'pikleball')
            ->assertSee('Ormoc Pickleball Hub')
            ->assertDontSee('No matching businesses found')
            // Typo-tolerant "Did you mean" suggestion & 1-click apply for venue name typos
            ->set('search', 'atlier')
            ->assertSee('No matching businesses found')
            ->assertSee('Did you mean:')
            ->assertSee('Atelier Glow Salon')
            ->call('applySuggestedSearch', 'Atelier Glow Salon')
            ->assertSee('Atelier Glow Salon')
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
            'gcash_account_name' => 'Ormoc Pickleball OPC',
            'gcash_account_number' => '09178889900',
        ]);
        $unit1 = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $unit2 = BookableUnit::factory()->for($business)->create(['name' => 'Court 2', 'rate' => 350]);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();
        $dayAfter = now('Asia/Manila')->addDays(2)->toDateString();

        // Date-tab switching resets previously selected slots & shows owner's e-wallet account details
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->assertSee('Ormoc Pickleball OPC')
            ->assertSee('09178889900')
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
            ->set('customerPhone', '09175550194')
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

    public function test_manual_qr_hold_pass_accepts_receipt_screenshot_and_awaits_owner_approval(): void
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

        Storage::fake();
        $goodReceipt = UploadedFile::fake()->image('good-receipt.jpg', 640, 960);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Slot Held — Submit Payment Proof to Unlock QR')
            ->assertDontSeeHtml('id="pass-ref-number"')
            ->set('paymentProof', $goodReceipt)
            ->call('submitPaymentProof')
            ->assertHasNoErrors()
            ->assertSee('Proof Submitted')
            ->assertSee('Awaiting Owner Approval');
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
            ->set('waitlistPhone', '09182304411')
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
            ->set('customerPhone', '09175550194')
            ->call('confirmBooking')
            ->assertNoRedirect()
            ->assertSee('Daily limit reached');
    }

    public function test_booking_pass_lookup_finds_existing_code_and_reports_unknown_code(): void
    {
        $business = Business::factory()->create();
        $booking = Booking::factory()->for($business)->create([
            'booking_code' => 'MR-20261203-ABC123',
        ]);

        Livewire::test(BookingPassLookup::class)
            ->set('bookingCode', 'MR-99999999-NOPE')
            ->call('findPass')
            ->assertNoRedirect()
            ->assertSee('No booking pass found')
            ->set('bookingCode', 'mr-20261203-abc123')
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

    public function test_directory_search_parser_understands_numeric_dates_time_ranges_and_durations(): void
    {
        $parser = app(DirectorySearchParser::class);
        $today = CarbonImmutable::parse('2026-12-10', 'Asia/Manila')->startOfDay();

        // "2pm on 12-15-2026"
        $numericDate = $parser->parse('2pm on 12-15-2026', $today);
        $this->assertSame('2026-12-15', $numericDate['detected_date']);
        $this->assertSame('14:00:00', $numericDate['detected_time']);
        $this->assertNull($numericDate['detected_end_time']);
        $this->assertSame('2:00 PM', $numericDate['detected_time_label']);
        $this->assertSame([], $numericDate['keywords']);

        // "2-5pm on dec. 15, 2026"
        $rangeMonth = $parser->parse('2-5pm on dec. 15, 2026', $today);
        $this->assertSame('2026-12-15', $rangeMonth['detected_date']);
        $this->assertSame('14:00:00', $rangeMonth['detected_time']);
        $this->assertSame('17:00:00', $rangeMonth['detected_end_time']);
        $this->assertSame(3, $rangeMonth['detected_duration_hours']);
        $this->assertSame('2:00 PM – 5:00 PM', $rangeMonth['detected_time_label']);
        $this->assertSame([], $rangeMonth['keywords']);

        // Keyword + range + slash date
        $courtRange = $parser->parse('court 2-5pm on 12/15/2026', $today);
        $this->assertSame(['court'], $courtRange['keywords']);
        $this->assertSame('2026-12-15', $courtRange['detected_date']);
        $this->assertSame('14:00:00', $courtRange['detected_time']);
        $this->assertSame('17:00:00', $courtRange['detected_end_time']);

        // Cross-noon inferred AM + unambiguous DD-MM-YYYY
        $crossNoon = $parser->parse('room 11-2pm on 15-12-2026', $today);
        $this->assertSame(['room'], $crossNoon['keywords']);
        $this->assertSame('2026-12-15', $crossNoon['detected_date']);
        $this->assertSame('11:00:00', $crossNoon['detected_time']);
        $this->assertSame('14:00:00', $crossNoon['detected_end_time']);
        $this->assertSame(3, $crossNoon['detected_duration_hours']);

        // Start time + explicit duration + day-first month name
        $startPlusHours = $parser->parse('salon 2pm for 3 hours on 15 Dec 2026', $today);
        $this->assertSame(['salon'], $startPlusHours['keywords']);
        $this->assertSame('2026-12-15', $startPlusHours['detected_date']);
        $this->assertSame('14:00:00', $startPlusHours['detected_time']);
        $this->assertSame('17:00:00', $startPlusHours['detected_end_time']);
        $this->assertSame(3, $startPlusHours['detected_duration_hours']);

        // Promo tokens like "3+1 hrs" must not be misinterpreted as a duration
        $promo = $parser->parse('3+1 hrs free water', $today);
        $this->assertNull($promo['detected_duration_hours']);
        $this->assertContains('3+1', $promo['keywords']);

        // 24-hour range & conversational filler stripping
        $range24 = $parser->parse('14:00 - 17:00', $today);
        $this->assertSame('14:00:00', $range24['detected_time']);
        $this->assertSame('17:00:00', $range24['detected_end_time']);
        $this->assertSame(3, $range24['detected_duration_hours']);
        $this->assertSame([], $range24['keywords']);

        $conversational = $parser->parse('available salon 2pm - 5pm', $today);
        $this->assertSame(['salon'], $conversational['keywords']);
        $this->assertSame('14:00:00', $conversational['detected_time']);
        $this->assertSame('17:00:00', $conversational['detected_end_time']);

        // Plural-to-singular expansion
        $this->assertContains('salon', $parser->tokenVariants('salons'));
        $this->assertContains('clinic', $parser->tokenVariants('clinics'));
        $this->assertContains('studio', $parser->tokenVariants('studios'));
        $this->assertContains('booth', $parser->tokenVariants('booths'));
        $this->assertSame(['wellness'], $parser->tokenVariants('wellness'));
    }

    public function test_directory_plurals_conversational_queries_and_period_dropdown_only_show_matching_open_businesses(): void
    {
        $tomorrow = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDay()->toDateString();

        $daySalon = Business::factory()->salonSpa()->create([
            'name' => 'Morning Glow Salon',
            'operating_open_time' => '09:00:00',
            'operating_close_time' => '17:00:00',
        ]);
        BookableUnit::factory()->for($daySalon)->create(['name' => 'Chair 1', 'rate' => 350]);

        $lateStudio = Business::factory()->studio()->create([
            'name' => 'Night Owl Studio',
            'operating_open_time' => '10:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        BookableUnit::factory()->for($lateStudio)->create(['name' => 'Podcast Booth B', 'rate' => 550]);

        Livewire::test(BusinessDirectory::class)
            ->call('selectDate', $tomorrow)
            // Plurals find singular businesses & units
            ->set('search', 'salons')
            ->assertSee('Morning Glow Salon')
            ->assertDontSee('Night Owl Studio')
            ->set('search', 'booths')
            ->assertSee('Night Owl Studio')
            ->assertDontSee('Morning Glow Salon')
            // Conversational phrase + time range
            ->set('search', 'available salon 2pm - 5pm')
            ->assertSee('Morning Glow Salon')
            ->assertDontSee('Night Owl Studio')
            // Period dropdown ("evening") excludes business that closes at 5:00 PM
            ->call('clearSearch')
            ->set('timeFilter', 'evening')
            ->assertSee('Night Owl Studio')
            ->assertDontSee('Morning Glow Salon')
            // Typing a new time range in search overrides stale Time dropdown
            ->set('search', '2pm - 5pm')
            ->assertSet('timeFilter', 'all')
            ->assertSee('Morning Glow Salon')
            ->assertSee('Night Owl Studio');
    }

    public function test_directory_filters_contiguous_time_ranges_and_preselects_slots_on_booking_page(): void
    {
        $targetDay = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDays(3);
        $targetIso = $targetDay->toDateString();
        $targetMonthLabel = $targetDay->format('M. j, Y');
        $targetNumericLabel = $targetDay->format('m-d-Y');

        $openArena = Business::factory()->sportsCourt()->create([
            'name' => 'Ormoc Open Arena',
            'max_daily_hours_per_customer' => 4,
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        $openCourt = BookableUnit::factory()->for($openArena)->create(['name' => 'Court 1', 'rate' => 300]);

        $partialArena = Business::factory()->sportsCourt()->create([
            'name' => 'Mid-Slot Busy Arena',
            'max_daily_hours_per_customer' => 4,
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        $busyCourt = BookableUnit::factory()->for($partialArena)->create(['name' => 'Court 1', 'rate' => 300]);

        // Block 3:00 PM – 4:00 PM on Mid-Slot Busy Arena so 2-5pm is NOT continuously free
        app(SlotBookingService::class)->bookAvailableSlots($partialArena, 'Existing Guest', '09171234567', [
            ['bookable_unit_id' => $busyCourt->id, 'date' => $targetIso, 'start_time' => '15:00:00'],
        ]);

        // Natural range search "2-5pm on Dec. XX, YYYY" filters while typing and auto-redirects on Search submit (1 match)
        Livewire::test(BusinessDirectory::class)
            ->set('search', "2-5pm on {$targetMonthLabel}")
            ->assertSee('Ormoc Open Arena')
            ->assertSee('2:00 PM – 5:00 PM')
            ->assertDontSee('Mid-Slot Busy Arena')
            ->call('submitSearch')
            ->assertRedirect(route('businesses.show', [
                'business' => $openArena->slug,
                'date' => $targetIso,
                'time' => '14:00:00',
                'end' => '17:00:00',
                'autoscroll' => 1,
                'unit' => $openCourt->id,
            ]).'#booking-slot-matrix');

        Livewire::test(BusinessDirectory::class)
            // Numeric date search "2pm on MM-DD-YYYY" finds both since 2-3pm is open on both
            ->set('search', "2pm on {$targetNumericLabel}")
            ->assertSee('Ormoc Open Arena')
            ->assertSee('Mid-Slot Busy Arena')
            // Guided dropdowns: Date + 2:00 PM + 3 hrs filters out Mid-Slot Busy Arena
            ->call('resetFilters')
            ->call('selectDate', $targetIso)
            ->set('timeFilter', '14:00:00')
            ->set('durationHours', 3)
            ->assertSee('Ormoc Open Arena')
            ->assertDontSee('Mid-Slot Busy Arena');

        // Direct handoff to BusinessSlotBooking pre-selects all 3 consecutive slots (2-5pm)
        $bookingPage = Livewire::withQueryParams([
            'date' => $targetIso,
            'time' => '14:00:00',
            'end' => '17:00:00',
        ])->test(BusinessSlotBooking::class, ['business' => $openArena])
            ->assertSet('date', $targetIso)
            ->assertSet('periodFilter', 'afternoon')
            ->assertSet('selectedSlots', [
                "{$openCourt->id}|{$targetIso}|14:00:00",
                "{$openCourt->id}|{$targetIso}|15:00:00",
                "{$openCourt->id}|{$targetIso}|16:00:00",
            ])
            ->assertSee('Pre-selected from your search: Court 1')
            ->set('customerName', 'Paolo Lim')
            ->set('customerPhone', '09175550188')
            ->call('confirmBooking');

        $created = Booking::query()->where('customer_name', 'Paolo Lim')->with('slots')->firstOrFail();
        $bookingPage->assertRedirect(route('bookings.pass', ['booking' => $created->booking_code]));
        $this->assertCount(3, $created->slots);

        // Daily limit capping on pre-selection (venue allows max 2 hrs/day, guest asked for 3 hrs)
        $cappedBusiness = Business::factory()->sportsCourt()->create([
            'name' => 'Two-Hour Cap Hub',
            'max_daily_hours_per_customer' => 2,
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        $cappedCourt = BookableUnit::factory()->for($cappedBusiness)->create(['name' => 'Court A', 'rate' => 250]);

        Livewire::withQueryParams([
            'date' => $targetIso,
            'time' => '14:00:00',
            'end' => '17:00:00',
        ])->test(BusinessSlotBooking::class, ['business' => $cappedBusiness])
            ->assertSet('selectedSlots', [
                "{$cappedCourt->id}|{$targetIso}|14:00:00",
                "{$cappedCourt->id}|{$targetIso}|15:00:00",
            ])
            ->assertSee('allows up to 2 hrs/day');
    }

    public function test_business_directory_paginates_partner_businesses_with_show_more_and_show_less(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $biz = Business::factory()->sportsCourt()->create([
                'name' => sprintf('Partner Venue %02d', $i),
            ]);
            BookableUnit::factory()->for($biz)->create(['name' => 'Court 1', 'rate' => 300]);
        }

        Livewire::test(BusinessDirectory::class)
            ->assertSee('8 venues')
            ->assertSee('Partner Venue 01')
            ->assertSee('Partner Venue 06')
            ->assertDontSee('Partner Venue 07')
            ->assertSee('Showing 6 of 8 venues')
            ->assertSee('Show More (2 more)')
            ->assertDontSee('Show Less')
            ->call('showMore')
            ->assertSee('Partner Venue 07')
            ->assertSee('Partner Venue 08')
            ->assertSee('Showing 8 of 8 venues')
            ->assertDontSee('Show More')
            ->assertSee('Show Less')
            ->call('showLess')
            ->assertSee('Partner Venue 06')
            ->assertDontSee('Partner Venue 07')
            ->assertSee('Show More (2 more)')
            // Changing search resets visibleLimit back to default batch size
            ->call('showMore')
            ->assertSet('visibleLimit', BusinessDirectory::PER_PAGE * 2)
            ->set('search', 'Partner Venue 08')
            ->assertSet('visibleLimit', BusinessDirectory::PER_PAGE)
            ->assertSee('Partner Venue 08')
            ->assertDontSee('Show More');
    }

    public function test_business_directory_preserves_nested_livewire_child_keys_and_ids_across_search_and_date_updates(): void
    {
        $biz = Business::factory()->sportsCourt()->create(['name' => 'Ormoc Pickleball Hub']);
        BookableUnit::factory()->for($biz)->create(['name' => 'Court 1', 'rate' => 300]);

        $targetDay = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDays(4);
        $targetNumeric = $targetDay->format('m-d-Y');

        $component = Livewire::test(BusinessDirectory::class);
        $initialChildren = $component->snapshot['memo']['children'] ?? [];

        $this->assertArrayHasKey('directory-booking-pass-lookup', $initialChildren);
        $this->assertArrayHasKey('home-calc-partner-application-form', $initialChildren);

        // Date change via natural-language search, zero-match search, and reset must keep child IDs stable
        $component->set('search', "2pm - 5pm on {$targetNumeric}");
        $this->assertSame($initialChildren, $component->snapshot['memo']['children'] ?? []);

        $component->set('search', 'nonexistentxyz');
        $this->assertSame($initialChildren, $component->snapshot['memo']['children'] ?? []);

        $component->call('resetFilters');
        $this->assertSame($initialChildren, $component->snapshot['memo']['children'] ?? []);
    }

    public function test_phone_validation_strictly_rejects_letters_and_invalid_symbols(): void
    {
        $this->assertFalse(PhoneNormalizer::isValid('abc09175550194'));
        $this->assertFalse(PhoneNormalizer::isValid('0917-ABC-1234'));
        $this->assertFalse(PhoneNormalizer::isValid('0917!5550194'));
        $this->assertFalse(PhoneNormalizer::isValid('12345'));
        $this->assertFalse(PhoneNormalizer::isValid('+63 917 555 0194'));
        $this->assertFalse(PhoneNormalizer::isValid('091755501945'));
        $this->assertFalse(PhoneNormalizer::isValid('08175550194'));
        $this->assertTrue(PhoneNormalizer::isValid('09175550194'));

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

    public function test_specific_sport_search_excludes_other_sports_in_the_same_category(): void
    {
        $tomorrow = CarbonImmutable::now('Asia/Manila')->startOfDay()->addDay()->toDateString();

        $pickleball = Business::factory()->sportsCourt()->create([
            'name' => 'Leyte Rally Pickleball Club',
            'description' => 'Indoor acrylic pickleball courts with open play.',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        $pickleCourt = BookableUnit::factory()->for($pickleball)->create([
            'name' => 'Pickleball Court 1',
            'rate' => 320,
        ]);

        $badminton = Business::factory()->sportsCourt()->create([
            'name' => 'SmashZone Badminton Center',
            'description' => 'High-ceiling BWF Taraflex badminton courts.',
            'operating_open_time' => '07:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        BookableUnit::factory()->for($badminton)->create([
            'name' => 'Badminton Court 1',
            'rate' => 280,
        ]);

        Livewire::test(BusinessDirectory::class)
            ->call('selectDate', $tomorrow)
            // Searching Pickleball 4pm-5pm must ONLY show Pickleball, never Badminton
            ->set('search', 'Pickleball 4pm-5pm')
            ->assertSee('Leyte Rally Pickleball Club')
            ->assertDontSee('SmashZone Badminton Center')
            // Searching Badminton 4pm-5pm must ONLY show Badminton, never Pickleball
            ->set('search', 'Badminton 4pm-5pm')
            ->assertSee('SmashZone Badminton Center')
            ->assertDontSee('Leyte Rally Pickleball Club')
            // Searching Tennis (no tennis venue exists) must show neither Pickleball nor Badminton
            ->set('search', 'Tennis 4pm-5pm')
            ->assertSee('No matching businesses found')
            ->assertDontSee('Leyte Rally Pickleball Club')
            ->assertDontSee('SmashZone Badminton Center')
            // Broad category / unit search ("Court 4pm-5pm") still returns BOTH sports venues
            ->set('search', 'Court 4pm-5pm')
            ->assertSee('Leyte Rally Pickleball Club')
            ->assertSee('SmashZone Badminton Center');

        // Even if Pickleball is fully booked at 4pm-5pm while Badminton is open,
        // searching "Pickleball 4pm-5pm" must NOT fall back to showing Badminton.
        app(SlotBookingService::class)->bookAvailableSlots($pickleball, 'Afternoon Player', '09175551234', [
            ['bookable_unit_id' => $pickleCourt->id, 'date' => $tomorrow, 'start_time' => '16:00:00'],
        ]);

        Livewire::test(BusinessDirectory::class)
            ->call('selectDate', $tomorrow)
            ->set('search', 'Pickleball 4pm-5pm')
            ->assertSee('Leyte Rally Pickleball Club')
            ->assertSee('4:00 PM – 5:00 PM is full — View other open times / Join Waitlist')
            ->assertDontSee('SmashZone Badminton Center');
    }
}
