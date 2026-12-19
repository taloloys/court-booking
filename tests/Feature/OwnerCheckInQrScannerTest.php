<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\SubscriptionStatus;
use App\Livewire\Owner\OwnerCheckIn;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesConfirmedBookings;
use Tests\TestCase;

class OwnerCheckInQrScannerTest extends TestCase
{
    use CreatesConfirmedBookings;
    use RefreshDatabase;

    public function test_owner_can_check_in_via_scanned_pass_url_and_repeat_scan_is_idempotent(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();

        $booking = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Marco Villanueva',
            phone: '09171112222',
            requestedSlots: [[
                'bookable_unit_id' => $unit->id,
                'date' => '2026-12-10',
                'start_time' => '15:00:00',
            ]],
        );

        $passUrl = route('bookings.pass', ['booking' => $booking->booking_code]).'?src=qr';

        $this->actingAs($owner);

        // 1. Live camera scanner delivers full pass URL (with query params) -> checks in cleanly
        Livewire::test(OwnerCheckIn::class)
            ->assertSee('Live Camera QR Scanner')
            ->assertSee('Start Camera')
            ->assertSee('Scan Photo')
            ->call('scanQrPayload', $passUrl)
            ->assertSet('resultStatus', 'success')
            ->assertSet('bookingCode', $booking->booking_code)
            ->assertSee('Verified & checked in Marco Villanueva!')
            // 2. Scanning the same QR pass again reports already checked in without error
            ->call('scanQrPayload', strtolower($passUrl))
            ->assertSet('resultStatus', 'already')
            ->assertSee('Marco Villanueva was already checked in.');

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'booking.checked_in',
            'subject' => "Booking {$booking->booking_code}",
        ]);
    }

    public function test_qr_scanner_rejects_malicious_payloads_cross_tenant_passes_and_internal_blocks(): void
    {
        $businessA = Business::factory()->create(['name' => 'Alpha Arena']);
        $businessB = Business::factory()->create(['name' => 'Beta Courts']);
        $ownerA = User::factory()->businessOwner($businessA)->create();

        $foreignBooking = Booking::factory()->for($businessB)->create([
            'booking_code' => 'MR-20261210-FORGN123',
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
        ]);

        $walkInBlock = Booking::factory()->for($businessA)->create([
            'booking_code' => 'WI-20261210-WALKIN12',
            'booking_type' => BookingType::WalkIn,
            'status' => BookingStatus::Confirmed,
        ]);

        $pendingBooking = Booking::factory()->for($businessA)->create([
            'booking_code' => 'MR-20261210-PEND1234',
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::PendingVerification,
        ]);

        $this->actingAs($ownerA);

        $component = Livewire::test(OwnerCheckIn::class);

        // Malicious / non-myreservation.space QR payloads must be rejected without echoing raw script text
        $badPayloads = [
            'javascript:alert(1)',
            '<script>alert(1)</script>',
            'https://evil.example/phish?x=1',
            str_repeat('A', 400),
            '   ',
        ];

        foreach ($badPayloads as $bad) {
            $component->call('scanQrPayload', $bad)
                ->assertSet('resultStatus', 'error')
                ->assertDontSee('<script>', false)
                ->assertDontSee('javascript:alert(1)', false);
        }

        // Cross-tenant pass URL is rejected and foreign booking stays Confirmed
        $component->call('scanQrPayload', 'https://myreservation.space/bookings/'.$foreignBooking->booking_code)
            ->assertSet('resultStatus', 'error')
            ->assertSee('No customer reservation matched');
        $this->assertSame(BookingStatus::Confirmed, $foreignBooking->fresh()->status);

        // Internal Walk-In block code is rejected (only Standard customer passes can check in)
        $component->call('scanQrPayload', $walkInBlock->booking_code)
            ->assertSet('resultStatus', 'error')
            ->assertSee('No customer reservation matched');
        $this->assertSame(BookingStatus::Confirmed, $walkInBlock->fresh()->status);

        // Unverified PendingVerification booking cannot check in
        $component->call('scanQrPayload', $pendingBooking->booking_code)
            ->assertSet('resultStatus', 'error')
            ->assertSee('Only confirmed bookings can be checked in.');
        $this->assertSame(BookingStatus::PendingVerification, $pendingBooking->fresh()->status);
    }

    public function test_suspended_owner_cannot_invoke_qr_scan_action(): void
    {
        $business = Business::factory()->create([
            'subscription_status' => SubscriptionStatus::Active,
        ]);
        $owner = User::factory()->businessOwner($business)->create();
        $booking = Booking::factory()->for($business)->create([
            'booking_code' => 'MR-20261210-SUSP1234',
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
        ]);

        $this->actingAs($owner);
        $component = Livewire::test(OwnerCheckIn::class);

        // Suspend business mid-session -> scanQrPayload must abort 403
        $business->update([
            'subscription_status' => SubscriptionStatus::Suspended,
            'is_manually_suspended' => true,
        ]);

        $component->call('scanQrPayload', $booking->booking_code)
            ->assertForbidden();

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_legacy_rl_booking_code_is_accepted_by_check_in_extractor_and_flow(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $this->assertSame('RL-20261203-LEGACY', OwnerCheckIn::extractBookingCode('RL-20261203-LEGACY'));

        $business = Business::factory()->activeSubscription(30)->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();

        $legacyBooking = Booking::factory()->for($business)->create([
            'booking_code' => 'RL-20261203-LEGACY',
            'customer_name' => 'Legacy Player',
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
        ]);
        $legacyBooking->slots()->create([
            'bookable_unit_id' => $unit->id,
            'date' => '2026-12-10',
            'start_time' => '15:00:00',
            'end_time' => '16:00:00',
            'unit_rate' => 300,
            'active_lock_key' => $unit->id.'|2026-12-10|15:00:00',
        ]);

        $this->actingAs($owner);

        Livewire::test(OwnerCheckIn::class)
            ->call('scanQrPayload', 'RL-20261203-LEGACY')
            ->assertSet('resultStatus', 'success')
            ->assertSet('bookingCode', 'RL-20261203-LEGACY')
            ->assertSee('Verified & checked in Legacy Player!');

        $this->assertSame(BookingStatus::CheckedIn, $legacyBooking->fresh()->status);
    }
}
