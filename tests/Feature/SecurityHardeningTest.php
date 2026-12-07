<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Http\Middleware\EnsureBusinessSubscriptionActive;
use App\Http\Middleware\EnsureHasStaffPermission;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Public\BookingPassLookup;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\AdminReportService;
use App\Services\SlotBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_guests_cannot_view_lookup_or_cancel_walk_in_or_open_play_block_bookings(): void
    {
        $business = Business::factory()->create();

        $walkIn = Booking::factory()->for($business)->create([
            'booking_code' => 'WI-20261205-ABCDE',
            'booking_type' => BookingType::WalkIn,
            'status' => BookingStatus::Confirmed,
        ]);

        $openPlayBlock = Booking::factory()->for($business)->create([
            'booking_code' => 'OP-20261205-FGHIJ',
            'booking_type' => BookingType::GroupSession,
            'status' => BookingStatus::Confirmed,
        ]);

        $this->get('/bookings/'.$walkIn->booking_code)->assertNotFound();
        $this->get('/bookings/'.$openPlayBlock->booking_code)->assertNotFound();

        Livewire::test(BookingPassLookup::class)
            ->set('bookingCode', $walkIn->booking_code)
            ->call('findPass')
            ->assertNoRedirect()
            ->assertSee('No booking pass found');

        $service = app(SlotBookingService::class);

        try {
            $service->cancelOrMarkNoShow($openPlayBlock, actor: null, newStatus: BookingStatus::Cancelled);
            $this->fail('Expected guest cancellation of GroupSession block to fail.');
        } catch (InvalidBookingStateException) {
            $this->assertSame(BookingStatus::Confirmed, $openPlayBlock->fresh()->status);
        }
    }

    public function test_custom_security_middlewares_are_registered_as_livewire_persistent_and_owner_render_blocks_suspended_tabs(): void
    {
        $persistent = Livewire::getPersistentMiddleware();

        $this->assertContains(EnsureUserIsActive::class, $persistent);
        $this->assertContains(EnsureUserHasRole::class, $persistent);
        $this->assertContains(EnsureOwnerHasBusinessAccess::class, $persistent);
        $this->assertContains(EnsureBusinessSubscriptionActive::class, $persistent);
        $this->assertContains(EnsureHasStaffPermission::class, $persistent);

        $business = Business::factory()->activeSubscription(20)->create();
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner);
        $component = Livewire::test(OwnerAgenda::class)->assertOk();

        // Suspend business mid-session (simulating Super Admin cutoff while tab is open)
        $business->update([
            'subscription_status' => SubscriptionStatus::Suspended,
            'is_manually_suspended' => true,
            'suspension_reason' => 'Unpaid invoice',
        ]);

        $component->call('selectDate', now('Asia/Manila')->addDay()->toDateString())
            ->assertForbidden();
    }

    public function test_slot_booking_service_rejects_past_slots_and_beyond_14_day_horizon_and_generates_8_char_suffix(): void
    {
        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $service = app(SlotBookingService::class);

        $yesterday = now('Asia/Manila')->subDay()->toDateString();
        try {
            $service->bookAvailableSlots($business, 'Past Player', '09171112222', [[
                'bookable_unit_id' => $unit->id,
                'date' => $yesterday,
                'start_time' => '10:00:00',
            ]]);
            $this->fail('Expected past-date booking to throw InvalidSlotRequestException.');
        } catch (InvalidSlotRequestException) {
            $this->assertTrue(true);
        }

        $tooFar = now('Asia/Manila')->addDays(20)->toDateString();
        try {
            $service->bookAvailableSlots($business, 'Future Player', '09171112223', [[
                'bookable_unit_id' => $unit->id,
                'date' => $tooFar,
                'start_time' => '10:00:00',
            ]]);
            $this->fail('Expected >14-day booking to throw InvalidSlotRequestException.');
        } catch (InvalidSlotRequestException) {
            $this->assertTrue(true);
        }

        $validBooking = $service->bookAvailableSlots($business, 'Valid Player', '09171112224', [[
            'bookable_unit_id' => $unit->id,
            'date' => now('Asia/Manila')->addDay()->toDateString(),
            'start_time' => '10:00:00',
        ]]);

        $this->assertMatchesRegularExpression('/^RL-\d{8}-[A-Z2-9]{8}$/', $validBooking->booking_code);
    }

    public function test_payment_proof_uses_private_disk_cleans_up_failed_uploads_and_enforces_tenant_download_auth(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $bizA = Business::factory()->activeSubscription(20)->create(['auto_confirm_bookings' => false]);
        $bizB = Business::factory()->activeSubscription(20)->create(['auto_confirm_bookings' => false]);
        $ownerA = User::factory()->businessOwner($bizA)->create();
        $ownerB = User::factory()->businessOwner($bizB)->create();

        // Existing booking already holds reference DUP-REF-99
        Booking::factory()->for($bizA)->create([
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
            'payment_reference_number' => 'DUP-REF-99',
        ]);

        // Already-confirmed booking must reject upload BEFORE writing any file
        $confirmedBooking = Booking::factory()->for($bizA)->create([
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
        ]);

        Livewire::test(DigitalBookingPass::class, ['booking' => $confirmedBooking])
            ->set('paymentReferenceNumber', 'NEW-REF-11')
            ->set('paymentProof', UploadedFile::fake()->image('receipt.png'))
            ->call('submitPaymentProof')
            ->assertSee('while your verification hold is active');

        $this->assertEmpty(Storage::disk('local')->allFiles('payment-proofs'));
        $this->assertEmpty(Storage::disk('public')->allFiles('payment-proofs'));

        // Pending booking with duplicate reference must clean up orphaned upload
        $pendingBooking = Booking::factory()->for($bizA)->create([
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::PendingVerification,
            'payment_method' => PaymentMethod::GCash,
            'hold_expires_at' => now()->addMinutes(15),
        ]);

        Livewire::test(DigitalBookingPass::class, ['booking' => $pendingBooking])
            ->set('paymentReferenceNumber', 'DUP-REF-99')
            ->set('paymentProof', UploadedFile::fake()->image('dup.png'))
            ->call('submitPaymentProof')
            ->assertSee('already been submitted');

        $this->assertEmpty(Storage::disk('local')->allFiles('payment-proofs'));

        // Valid upload stores privately on local disk (not public)
        Livewire::test(DigitalBookingPass::class, ['booking' => $pendingBooking])
            ->set('paymentReferenceNumber', 'VALID-REF-77')
            ->set('paymentProof', UploadedFile::fake()->image('valid.png'))
            ->call('submitPaymentProof')
            ->assertSee('Payment proof submitted!');

        $storedPath = $pendingBooking->fresh()->payment_proof_path;
        $this->assertNotNull($storedPath);
        Storage::disk('local')->assertExists($storedPath);
        $this->assertEmpty(Storage::disk('public')->allFiles('payment-proofs'));

        // Guest redirected to login; Owner B gets 403; Owner A gets 200
        $proofUrl = route('owner.bookings.payment-proof', ['booking' => $pendingBooking->id]);
        $this->get($proofUrl)->assertRedirect(route('login'));
        $this->actingAs($ownerB)->get($proofUrl)->assertForbidden();
        $this->actingAs($ownerA)->get($proofUrl)->assertOk();
    }

    public function test_public_pass_lookup_enforces_rate_limiting(): void
    {
        RateLimiter::clear('public:pass-lookup:127.0.0.1');

        $component = Livewire::test(BookingPassLookup::class);
        for ($i = 0; $i < 15; $i++) {
            $component->set('bookingCode', "RL-20261205-TEST{$i}")->call('findPass');
        }

        $component->set('bookingCode', 'RL-20261205-OVER')
            ->call('findPass')
            ->assertSee('Too many lookup attempts');

        RateLimiter::clear('public:pass-lookup:127.0.0.1');
    }

    public function test_admin_report_csv_export_neutralizes_spreadsheet_formula_prefixes(): void
    {
        Business::factory()->create([
            'name' => '=HYPERLINK("https://evil.example","Click")',
            'address' => '@SUM(1+1)',
            'contact_phone' => '+639171234567',
        ]);

        $reportService = app(AdminReportService::class);
        $report = $reportService->buildReport('all_time');
        $rows = $reportService->exportCsvRows($report);

        $dataRow = $rows[1];
        $this->assertStringStartsWith("'=", (string) $dataRow[0]);
        $this->assertStringStartsWith("'@", (string) $dataRow[3]);
        $this->assertStringStartsWith("'+", (string) $dataRow[4]);
    }
}
