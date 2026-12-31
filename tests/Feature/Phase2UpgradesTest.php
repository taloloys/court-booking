<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RegistrationStatus;
use App\Livewire\Owner\OwnerSessionConsole;
use App\Livewire\Owner\OwnerSessions;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\GroupSessionBoard;
use App\Livewire\Public\PartnerApplicationForm;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\GroupSessionRegistration;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\BrandedResetPasswordNotification;
use App\Services\GroupSessionService;
use App\Services\PartnerApplicationService;
use App\Services\SlotAvailabilityService;
use App\Services\SlotBookingService;
use App\Support\PhoneNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class Phase2UpgradesTest extends TestCase
{
    use RefreshDatabase;

    public function test_strict_ph_mobile_and_name_length_validation_across_forms(): void
    {
        // Strict PH mobile: exact 11 digits starting with 09
        $this->assertTrue(PhoneNormalizer::isValid('09175550194'));
        $this->assertFalse(PhoneNormalizer::isValid('0917 555 0194'));
        $this->assertFalse(PhoneNormalizer::isValid('+639175550194'));
        $this->assertFalse(PhoneNormalizer::isValid('639175550194'));
        $this->assertFalse(PhoneNormalizer::isValid('08175550194'));
        $this->assertFalse(PhoneNormalizer::isValid('0917555019'));
        $this->assertFalse(PhoneNormalizer::isValid('091755501945'));

        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        // Name too short + phone too long rejected on public slot booking
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit->id, '17:00:00')
            ->set('customerName', 'A')
            ->set('customerPhone', '091755501945')
            ->call('confirmBooking')
            ->assertHasErrors(['customerName', 'customerPhone']);

        // Name > 100 chars rejected
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit->id, '17:00:00')
            ->set('customerName', str_repeat('J', 101))
            ->set('customerPhone', '09175550194')
            ->call('confirmBooking')
            ->assertHasErrors(['customerName']);
    }

    public function test_partner_onboarding_captures_hashed_credentials_and_24h_pension_house_provisions_bookable_rooms(): void
    {
        $admin = User::factory()->superAdmin()->create();
        User::factory()->create(['email' => 'taken@hotel.ph']);

        // Duplicate email rejected
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Sunrise Pension House')
            ->set('category', 'pension_house')
            ->assertSet('isOpen24Hours', true)
            ->set('unitsCount', '2')
            ->set('startingRate', '1200')
            ->set('address', 'Real St., Ormoc City')
            ->set('contactName', 'Rosa Lim')
            ->set('contactPhone', '09171234567')
            ->set('contactEmail', 'taken@hotel.ph')
            ->set('ownerPassword', 'MyHotelPass123!')
            ->set('ownerPasswordConfirmation', 'MyHotelPass123!')
            ->call('submit')
            ->assertHasErrors(['contactEmail']);

        // Valid 24-hour Pension House application with owner password
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Sunrise Pension House')
            ->set('category', 'pension_house')
            ->assertSet('isOpen24Hours', true)
            ->set('unitsCount', '2')
            ->set('startingRate', '1200')
            ->set('address', 'Real St., Ormoc City')
            ->set('contactName', 'Rosa Lim')
            ->set('contactPhone', '09171234567')
            ->set('contactEmail', 'rosa@sunrisepension.ph')
            ->set('ownerPassword', 'MyHotelPass123!')
            ->set('ownerPasswordConfirmation', 'MyHotelPass123!')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Application Received');

        $app = PartnerApplication::query()->where('business_name', 'Sunrise Pension House')->firstOrFail();
        $this->assertTrue($app->is_open_24_hours);
        $this->assertTrue($app->hasPresetOwnerPassword());
        $this->assertNotSame('MyHotelPass123!', $app->owner_password);
        $this->assertTrue(Hash::check('MyHotelPass123!', $app->owner_password));

        // Super Admin approves WITHOUT typing an override password -> partner's chosen password activates automatically!
        $business = app(PartnerApplicationService::class)->approveApplication($admin, $app, null);

        $this->assertTrue($business->isOpen24Hours());
        $this->assertSame('Open 24 Hours', $business->formattedOperatingHours());
        $this->assertCount(2, $business->bookableUnits);

        // Both rooms are immediately bookable for Short-Time AND Per-Day out of the box
        foreach ($business->bookableUnits as $room) {
            $this->assertTrue($room->supportsMode(PricingModel::PerDay));
            $this->assertTrue($room->supportsMode(PricingModel::ShortTime));
            $this->assertSame(1200.0, $room->effectiveDailyRate());
        }

        // Newly activated owner account can authenticate immediately with their chosen password
        $owner = User::query()->where('email', 'rosa@sunrisepension.ph')->firstOrFail();
        $this->assertSame($business->id, $owner->business_id);
        $this->assertTrue(Hash::check('MyHotelPass123!', $owner->password));
    }

    public function test_open_24_hours_generates_all_24_hourly_slots_and_per_room_custom_modes(): void
    {
        $business = Business::factory()->create([
            'is_open_24_hours' => true,
            'operating_open_time' => '00:00:00',
            'operating_close_time' => '23:59:59',
            'enabled_booking_modes' => [PricingModel::ShortTime->value, PricingModel::PerDay->value, PricingModel::PerMonth->value],
        ]);
        $room101 = BookableUnit::factory()->for($business)->create([
            'name' => 'Room 101',
            'pricing_model' => PricingModel::PerDay,
            'enabled_booking_modes' => [PricingModel::ShortTime->value, PricingModel::PerDay->value],
            'rate' => 1500,
            'daily_rate' => 1500,
        ]);
        $room201 = BookableUnit::factory()->for($business)->create([
            'name' => 'Room 201',
            'pricing_model' => PricingModel::PerMonth,
            'enabled_booking_modes' => [PricingModel::PerMonth->value],
            'rate' => 12000,
            'monthly_rate' => 12000,
        ]);

        // 24-hour slot generation covers all 24 hours including 23:00 -> 00:00
        $slots = app(SlotAvailabilityService::class)->generateSlotTimes($business, 60);
        $this->assertCount(24, $slots);
        $this->assertSame('00:00:00', $slots[0]['start_time']);
        $this->assertSame('23:00:00', $slots[23]['start_time']);

        // Owner adds a custom 5-hour package on Room 101 via per-unit keyed newPackages
        $owner = User::factory()->businessOwner($business)->create();
        $this->actingAs($owner);

        Livewire::test(OwnerSettings::class)
            ->set("newPackages.{$room101->id}.label", '5 Hours Quick Rest')
            ->set("newPackages.{$room101->id}.duration_hours", 5)
            ->set("newPackages.{$room101->id}.price", 650)
            ->call('addRatePackage', $room101->id)
            ->assertHasNoErrors();

        $room101->refresh()->load('activeRatePackages');
        $this->assertTrue($room101->supportsMode(PricingModel::ShortTime));
        $this->assertTrue($room101->supportsMode(PricingModel::PerDay));
        $this->assertFalse($room101->supportsMode(PricingModel::PerMonth));

        $this->assertTrue($room201->supportsMode(PricingModel::PerMonth));
        $this->assertFalse($room201->supportsMode(PricingModel::PerDay));
        $this->assertFalse($room201->supportsMode(PricingModel::ShortTime));
    }

    public function test_owner_managed_multi_court_open_play_with_per_head_online_payment_sit_out_and_winners_stay(): void
    {
        $business = Business::factory()->create([
            'auto_confirm_bookings' => true,
            'gcash_account_name' => 'Rally Club',
            'gcash_account_number' => '09171112222',
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $court1 = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $court2 = BookableUnit::factory()->for($business)->create(['name' => 'Court 2', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $this->actingAs($owner);

        // Owner creates a 2-court Open Play session with Winners Stay & Online/Pay-at-Court options
        Livewire::test(OwnerSessions::class)
            ->set('title', 'Saturday Smash Open Play')
            ->set('selectedUnitIds', [$court1->id, $court2->id])
            ->set('sessionDate', $tomorrow)
            ->set('startTime', '18:00:00')
            ->set('endTime', '20:00:00')
            ->set('maxParticipants', 16)
            ->set('ratePerParticipant', 150)
            ->set('batchSize', 4)
            ->set('skillTier', 'intermediate')
            ->set('rotationMode', 'winners_stay')
            ->set('allowPayAtCourt', true)
            ->call('createSession')
            ->assertHasNoErrors();

        $session = $business->groupSessions()->with('bookableUnits')->firstOrFail();
        $this->assertCount(2, $session->bookableUnits);
        $this->assertSame('Court 1, Court 2', $session->courtSummaryLabel());
        $this->assertSame('winners_stay', $session->rotation_mode);

        // Owner edits session title & cap
        Livewire::test(OwnerSessionConsole::class, ['session' => $session])
            ->call('openEditModal')
            ->set('editTitle', 'Saturday Smash Open Play (Updated)')
            ->set('editMaxParticipants', 20)
            ->call('saveSessionEdits')
            ->assertHasNoErrors();

        $this->assertSame('Saturday Smash Open Play (Updated)', $session->fresh()->title);
        $this->assertSame(20, $session->fresh()->max_participants);

        // Player 1 joins online via GCash -> creates linked Booking & redirects to Digital QR Pass
        auth()->logout();
        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('participantName', 'Alex Rivera')
            ->set('contact', '09171110001')
            ->set('paymentChoice', PaymentMethod::GCash->value)
            ->call('submitRegistration')
            ->assertHasNoErrors()
            ->assertRedirect();

        $reg1 = GroupSessionRegistration::query()->where('contact', '09171110001')->with('booking')->firstOrFail();
        $this->assertNotNull($reg1->booking);
        $this->assertSame(150.0, (float) $reg1->booking->total_amount);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PENDING, $reg1->payment_status);

        // Submitting proof on the Digital Pass auto-confirms the Booking AND marks Open Play registration Paid
        app(SlotBookingService::class)->submitPaymentProof($reg1->booking, 'payment-proofs/op-receipt.jpg');
        $this->assertSame(BookingStatus::Confirmed, $reg1->booking->fresh()->status);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PAID, $reg1->fresh()->payment_status);

        // Player 2 & 3 join Pay-at-Court; Owner marks Player 2 paid, checks in all 3, pauses Player 3
        $sessionService = app(GroupSessionService::class);
        $reg2 = $sessionService->registerParticipant($session, 'Bea Santos', '09171110002', 'intermediate', $owner, true);
        $reg3 = $sessionService->registerParticipant($session, 'Carlo Cruz', '09171110003', 'intermediate', $owner, true);
        $sessionService->checkInParticipant($owner, $reg1->fresh());
        $sessionService->markParticipantPaid($owner, $reg2);
        $this->assertSame(GroupSessionRegistration::PAYMENT_PAID, $reg2->fresh()->payment_status);

        // Pause Player 3 (sit out) -> skipped during rotation
        $sessionService->togglePauseParticipant($owner, $reg3);
        $this->assertTrue($reg3->fresh()->is_paused);

        $sessionService->rotateNextBatch($owner, $session);
        $this->assertSame(RegistrationStatus::Active, $reg1->fresh()->status);
        $this->assertSame(RegistrationStatus::Active, $reg2->fresh()->status);
        $this->assertSame(RegistrationStatus::CheckedIn, $reg3->fresh()->status); // skipped because paused!

        // Winners Stay: reg1 wins round 1 -> stays on court (consecutive_wins = 1), reg2 rotates off
        $sessionService->rotateNextBatch($owner, $session, [$reg1->id]);
        $this->assertSame(RegistrationStatus::Active, $reg1->fresh()->status);
        $this->assertSame(1, $reg1->fresh()->consecutive_wins);
    }

    public function test_password_reset_sends_branded_notification(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['email' => 'owner@branded.ph']);
        $owner->sendPasswordResetNotification('sample-token-123');

        Notification::assertSentTo($owner, BrandedResetPasswordNotification::class);
    }

    public function test_stay_checkout_and_open_play_modal_render_registered_payment_recipient_card_and_hide_for_pay_at_court(): void
    {
        // 1. Stay / Lodging checkout (per_day) displays labeled Registered Account Name & Account / Mobile #
        $lodge = Business::factory()->category('pension_house')->activeSubscription(20)->create([
            'name' => 'Harbor Crest Pension House',
            'enabled_booking_modes' => [PricingModel::PerDay->value],
            'gcash_account_name' => 'Elena Santos',
            'gcash_account_number' => '09171234567',
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::GoTyme->value],
            'payment_accounts' => [
                PaymentMethod::GoTyme->value => [
                    'account_name' => 'Elena GoTyme Savings',
                    'account_number' => '9123456789',
                ],
            ],
        ]);
        BookableUnit::factory()->for($lodge)->create([
            'name' => 'Deluxe Room 201',
            'pricing_model' => PricingModel::PerDay,
            'enabled_booking_modes' => [PricingModel::PerDay->value],
            'rate' => 1500,
            'daily_rate' => 1500,
        ]);

        Livewire::test(BusinessSlotBooking::class, ['business' => $lodge])
            ->assertSet('activeBookingMode', 'per_day')
            ->assertSee('Send GCash Payment To')
            ->assertSee('Registered Account Name')
            ->assertSee('Elena Santos')
            ->assertSee('09171234567')
            ->assertSee('Registered account holder for')
            ->set('paymentMethod', PaymentMethod::GoTyme->value)
            ->assertSee('Send GoTyme Payment To')
            ->assertSee('Elena GoTyme Savings')
            ->assertSee('9123456789');

        // 2. Open Play join modal displays Registered Account Name & number for online channels and hides them for Pay at Court
        $courtBiz = Business::factory()->sportsCourt(['pickleball'])->activeSubscription(20)->create([
            'name' => 'Rally Courts Ormoc',
            'group_sessions_enabled' => true,
            'gcash_account_name' => 'Marco Reyes',
            'gcash_account_number' => '09179876543',
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::GoTyme->value],
            'payment_accounts' => [
                PaymentMethod::GoTyme->value => [
                    'account_name' => 'Marco GoTyme Club',
                    'account_number' => '019283746512',
                ],
            ],
        ]);
        $court = BookableUnit::factory()->for($courtBiz)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($courtBiz)->create();

        $session = app(GroupSessionService::class)->createSession(
            actor: $owner,
            business: $courtBiz,
            unit: $court,
            title: 'Sunday Open Play',
            sessionDate: now('Asia/Manila')->addDay()->toDateString(),
            startTime: '17:00:00',
            endTime: '19:00:00',
            maxParticipants: 16,
            ratePerParticipant: 150.0,
            allowPayAtCourt: true,
        );

        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('paymentChoice', PaymentMethod::GCash->value)
            ->assertSee('Send GCash Payment To')
            ->assertSee('Registered Account Name')
            ->assertSee('Marco Reyes')
            ->assertSee('09179876543')
            ->set('paymentChoice', PaymentMethod::GoTyme->value)
            ->assertSee('Send GoTyme Payment To')
            ->assertSee('Marco GoTyme Club')
            ->assertSee('019283746512')
            ->set('paymentChoice', PaymentMethod::OnSite->value)
            ->assertDontSee('Registered Account Name')
            ->assertDontSee('Marco Reyes')
            ->assertDontSee('019283746512');
    }
}
