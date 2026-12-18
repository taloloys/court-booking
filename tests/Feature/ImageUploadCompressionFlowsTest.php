<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Owner\OwnerShowroom;
use App\Livewire\Owner\SubscriptionRenewalForm;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\ShowroomMediaService;
use App\Services\SlotBookingService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class ImageUploadCompressionFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_payment_proof_upload_compresses_to_webp_and_cleans_up_on_service_failure(): void
    {
        Storage::fake();

        $business = Business::factory()->create([
            'auto_confirm_bookings' => true,
            'payment_hold_minutes' => 15,
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $date = now('Asia/Manila')->addDay()->toDateString();

        $bookingService = app(SlotBookingService::class);
        $booking = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Maria Clara',
            phone: '09171112222',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        // 1. Oversized receipt image is compressed to <= 1600px WebP
        $oversizedReceipt = UploadedFile::fake()->image('gcash-large.jpg', 2400, 1800);

        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->set('selectedPaymentMethod', PaymentMethod::GCash->value)
            ->set('paymentProof', $oversizedReceipt)
            ->call('submitPaymentProof')
            ->assertHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertNotNull($booking->payment_proof_path);
        $this->assertStringEndsWith('.webp', $booking->payment_proof_path);
        Storage::disk()->assertExists($booking->payment_proof_path);

        $info = getimagesizefromstring((string) Storage::disk()->get($booking->payment_proof_path));
        $this->assertSame(1600, $info[0]);
        $this->assertSame(1200, $info[1]);
        $this->assertSame(IMAGETYPE_WEBP, $info[2]);

        // 2. If SlotBookingService rejects after file write, stored WebP is cleaned up
        Storage::fake();
        $secondBooking = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Jose Rizal',
            phone: '09173334444',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '11:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        $failingBookingService = Mockery::mock(SlotBookingService::class)->makePartial();
        $failingBookingService->shouldReceive('releaseExpiredHolds')->andReturn(0);
        $failingBookingService->shouldReceive('submitPaymentProof')
            ->once()
            ->andThrow(new InvalidBookingStateException('Simulated service rejection.'));
        $this->app->instance(SlotBookingService::class, $failingBookingService);

        Livewire::test(DigitalBookingPass::class, ['booking' => $secondBooking])
            ->set('selectedPaymentMethod', PaymentMethod::GCash->value)
            ->set('paymentProof', UploadedFile::fake()->image('cleanup-check.png', 1000, 1000))
            ->call('submitPaymentProof')
            ->assertSet('actionError', 'Simulated service rejection.');

        $this->assertEmpty(Storage::disk()->allFiles('payment-proofs'));
    }

    public function test_subscription_renewal_upload_compresses_to_webp_and_cleans_up_on_failure(): void
    {
        Storage::fake();

        $business = Business::factory()->create([
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->addDays(2),
        ]);
        $owner = User::factory()->businessOwner($business)->create();
        $this->actingAs($owner);

        // 1. Happy path compresses oversized renewal screenshot
        Livewire::test(SubscriptionRenewalForm::class, ['business' => $business])
            ->set('paymentChannel', 'GCash')
            ->set('months', 1)
            ->set('proofScreenshot', UploadedFile::fake()->image('renewal.png', 2000, 3000))
            ->call('submitProof')
            ->assertHasNoErrors();

        $payment = SubscriptionPayment::query()->where('business_id', $business->id)->latest('id')->firstOrFail();
        $this->assertStringEndsWith('.webp', (string) $payment->proof_path);
        Storage::disk()->assertExists((string) $payment->proof_path);

        $info = getimagesizefromstring((string) Storage::disk()->get((string) $payment->proof_path));
        $this->assertSame(1067, $info[0]);
        $this->assertSame(1600, $info[1]);
        $this->assertSame(IMAGETYPE_WEBP, $info[2]);

        // 2. Cleanup on SubscriptionService failure
        Storage::fake();
        $failingSubService = Mockery::mock(SubscriptionService::class)->makePartial();
        $failingSubService->shouldReceive('submitOwnerPaymentProof')
            ->once()
            ->andThrow(new \InvalidArgumentException('Simulated subscription rejection.'));
        $this->app->instance(SubscriptionService::class, $failingSubService);

        Livewire::test(SubscriptionRenewalForm::class, ['business' => $business])
            ->set('paymentChannel', 'GoTyme')
            ->set('months', 1)
            ->set('proofScreenshot', UploadedFile::fake()->image('fail.png', 800, 800))
            ->call('submitProof')
            ->assertSet('submitError', 'Simulated subscription rejection.');

        $this->assertEmpty(Storage::disk()->allFiles('subscription-proofs'));
    }

    public function test_payment_qr_and_showroom_uploads_compress_to_preset_bounds_and_reject_decompression_bombs(): void
    {
        Storage::fake();

        $business = Business::factory()->create([
            'accepted_payment_methods' => [PaymentMethod::GCash->value],
        ]);
        BookableUnit::factory()->for($business)->create();
        $owner = User::factory()->businessOwner($business)->create();
        $this->actingAs($owner);

        // 1. Payment QR upload -> <= 1000px WebP
        Livewire::test(OwnerSettings::class)
            ->set('paymentQrUploads.gcash', UploadedFile::fake()->image('big-qr.png', 1800, 1800))
            ->call('saveSettings')
            ->assertHasNoErrors();

        $business->refresh();
        $qrPath = (string) $business->gcash_qr_path;
        $this->assertStringEndsWith('.webp', $qrPath);
        Storage::disk()->assertExists($qrPath);
        $qrInfo = getimagesizefromstring((string) Storage::disk()->get($qrPath));
        $this->assertSame(1000, $qrInfo[0]);
        $this->assertSame(1000, $qrInfo[1]);
        $this->assertSame(IMAGETYPE_WEBP, $qrInfo[2]);

        // 2. Showroom upload -> <= 1600px WebP
        Livewire::test(OwnerShowroom::class)
            ->set('photoUpload', UploadedFile::fake()->image('lounge-wide.jpg', 2400, 1200))
            ->set('caption', 'Main Indoor Lounge')
            ->set('category', 'Main Lounge')
            ->call('uploadPhoto')
            ->assertHasNoErrors();

        $photos = app(ShowroomMediaService::class)->allPhotos($business->fresh());
        $this->assertCount(1, $photos);
        $this->assertStringEndsWith('.webp', $photos[0]['path']);
        Storage::disk()->assertExists($photos[0]['path']);
        $photoInfo = getimagesizefromstring((string) Storage::disk()->get($photos[0]['path']));
        $this->assertSame(1600, $photoInfo[0]);
        $this->assertSame(800, $photoInfo[1]);

        // 3. Decompression bomb disguised as PNG is rejected cleanly without saving files
        $ihdrData = pack('NNCCCCC', 12_000, 12_000, 8, 2, 0, 0, 0);
        $bombPng = "\x89PNG\r\n\x1a\n".pack('N', strlen($ihdrData)).'IHDR'.$ihdrData.pack('N', crc32('IHDR'.$ihdrData));
        $bombUpload = UploadedFile::fake()->createWithContent('bomb.png', $bombPng);

        Livewire::test(OwnerSettings::class)
            ->set('paymentQrUploads.gcash', $bombUpload)
            ->call('saveSettings')
            ->assertHasErrors(['paymentQrUploads.gcash']);

        $this->assertSame($qrPath, $business->fresh()->gcash_qr_path);
    }
}
