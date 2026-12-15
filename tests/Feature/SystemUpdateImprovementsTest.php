<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerNotificationBell;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\SlotBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SystemUpdateImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_profile_clearly_label_username_email_and_encrypted_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Username (Email Address)')
            ->assertSee('not your display name or business name');

        $admin = User::factory()->superAdmin()->create([
            'email' => 'admin@myreservation.space',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('Your Sign-In Credentials')
            ->assertSee('Username (Email Address)')
            ->assertSee('admin@myreservation.space')
            ->assertSee('(Encrypted)');
    }

    public function test_owner_can_configure_payment_instructions_and_bank_transfer_method(): void
    {
        $business = Business::factory()->create();
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();

        Livewire::actingAs($owner)
            ->test(OwnerSettings::class)
            ->set('gcashAccountName', 'Rally Sports Club')
            ->set('gcashAccountNumber', '09171234567')
            ->set('paymentInstructions', "BDO Savings: 0012-3456-7890\nMaya: 09181234567")
            ->set('acceptedPaymentMethods', [
                PaymentMethod::GCash->value,
                PaymentMethod::BankTransfer->value,
            ])
            ->call('saveSettings')
            ->assertHasNoErrors();

        $business->refresh();
        $this->assertSame('Rally Sports Club', $business->gcash_account_name);
        $this->assertSame("BDO Savings: 0012-3456-7890\nMaya: 09181234567", $business->payment_instructions);
        $this->assertContains(PaymentMethod::BankTransfer->value, $business->accepted_payment_methods);
    }

    public function test_online_reservation_requires_payment_screenshot_and_submits_as_pending_verification_without_qr(): void
    {
        Storage::fake();

        $business = Business::factory()->create([
            'auto_confirm_bookings' => true,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::BankTransfer->value],
            'gcash_account_name' => 'Bayview Arena',
            'gcash_account_number' => '09179998888',
            'payment_instructions' => 'Send exact total via GCash or BPI.',
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 400]);
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        // Attempting to submit without screenshot must fail validation
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit->id, '14:00:00')
            ->set('customerName', 'Andrea Lim')
            ->set('customerPhone', '09175551234')
            ->set('paymentMethod', PaymentMethod::GCash->value)
            ->assertSee('Bayview Arena')
            ->assertSee('09179998888')
            ->assertSee('Send exact total via GCash or BPI.')
            ->call('confirmBooking')
            ->assertHasErrors(['paymentProof']);

        // Submitting with screenshot creates a PendingVerification booking (NOT auto-confirmed)
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->call('toggleSlot', $unit->id, '14:00:00')
            ->set('customerName', 'Andrea Lim')
            ->set('customerPhone', '09175551234')
            ->set('paymentMethod', PaymentMethod::BankTransfer->value)
            ->set('paymentProof', UploadedFile::fake()->image('bpi-transfer.png'))
            ->call('confirmBooking')
            ->assertHasNoErrors();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame(BookingStatus::PendingVerification, $booking->status);
        $this->assertSame(PaymentMethod::BankTransfer, $booking->payment_method);
        $this->assertNotNull($booking->payment_proof_path);
        Storage::disk()->assertExists($booking->payment_proof_path);

        // Pass shows pending verification banner and hides check-in QR code until approved
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->assertSee('Reservation Submitted — Payment Subject to Verification')
            ->assertSee('Payment screenshot uploaded')
            ->assertDontSee('Confirmed — Ready for Your Slot')
            ->assertDontSee('Scannable QR code for booking');
    }

    public function test_business_directory_removes_available_only_filter_and_shows_search_button(): void
    {
        $business = Business::factory()->create(['name' => 'Space Hub Studio']);
        BookableUnit::factory()->for($business)->create(['name' => 'Studio A', 'rate' => 500]);

        Livewire::test(BusinessDirectory::class)
            ->assertDontSee('Available only')
            ->assertSee('Search');
    }

    public function test_public_calendar_displays_booked_status_and_never_reveals_customer_names(): void
    {
        $business = Business::factory()->create(['auto_confirm_bookings' => true]);
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Room A', 'rate' => 350]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        app(SlotBookingService::class)->bookAvailableSlots(
            business: $business,
            customerName: 'Secret Private Customer',
            phone: '09178889999',
            requestedSlots: [
                ['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '15:00:00'],
            ],
            paymentMethod: PaymentMethod::OnSite,
        );

        // Guest viewer
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->assertSee('BOOKED')
            ->assertDontSee('Secret Private Customer')
            ->assertDontSee('09178889999');

        // Logged-in viewer on public page still must not see customer names
        Livewire::actingAs($owner)
            ->test(BusinessSlotBooking::class, ['business' => $business])
            ->call('selectDate', $tomorrow)
            ->assertSee('BOOKED')
            ->assertDontSee('Secret Private Customer')
            ->assertDontSee('09178889999');
    }

    public function test_owner_notification_bell_displays_screenshot_and_supports_approve_and_decline_with_reasons(): void
    {
        Storage::fake();

        $business = Business::factory()->manualPaymentApproval(15)->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $tomorrow = now('Asia/Manila')->addDay()->toDateString();

        $proofPath1 = UploadedFile::fake()->image('proof1.jpg')->store('payment-proofs');
        $proofPath2 = UploadedFile::fake()->image('proof2.jpg')->store('payment-proofs');

        $bookingService = app(SlotBookingService::class);
        $bookingToApprove = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Marco Santos',
            phone: '09171112222',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '10:00:00']],
            paymentMethod: PaymentMethod::GCash,
            paymentProofPath: $proofPath1,
            requireVerification: true,
        );

        $bookingToDecline = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Fraud Test User',
            phone: '09173334444',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '11:00:00']],
            paymentMethod: PaymentMethod::GCash,
            paymentProofPath: $proofPath2,
            requireVerification: true,
        );

        // Notification Bell shows both pending verifications, opens actual image, approves #1
        Livewire::actingAs($owner)
            ->test(OwnerNotificationBell::class)
            ->call('toggleDropdown')
            ->assertSee('Pending Payment Verification (2)')
            ->assertSee('Marco Santos')
            ->call('openNotification', $bookingToApprove->id)
            ->assertSeeHtml(route('owner.bookings.payment-proof', ['booking' => $bookingToApprove->id]))
            ->assertSee('APPROVE PAYMENT')
            ->call('approveSelectedBooking');

        $this->assertSame(BookingStatus::Confirmed, $bookingToApprove->fresh()->status);

        // Decline #2 with "Other reasons." requires explanation, then declines with combined reason
        Livewire::actingAs($owner)
            ->test(OwnerNotificationBell::class)
            ->call('openNotification', $bookingToDecline->id)
            ->call('openDeclineForm')
            ->set('declineReasonOption', 'Other reasons.')
            ->set('declineAdditionalNotes', '')
            ->call('confirmDeclineSelectedBooking')
            ->assertHasErrors(['declineAdditionalNotes'])
            ->set('declineReasonOption', 'Invalid or unverifiable payment screenshot.')
            ->set('declineAdditionalNotes', 'Screenshot is cropped and missing reference number.')
            ->call('confirmDeclineSelectedBooking')
            ->assertHasNoErrors();

        $declined = $bookingToDecline->fresh();
        $this->assertSame(BookingStatus::Cancelled, $declined->status);
        $this->assertStringContainsString('Invalid or unverifiable payment screenshot.', (string) $declined->cancelled_reason);
        $this->assertStringContainsString('Screenshot is cropped', (string) $declined->cancelled_reason);

        // OwnerAgenda also displays inline screenshot image and Decline Modal
        $booking3 = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Clara Reyes',
            phone: '09175556666',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $tomorrow, 'start_time' => '12:00:00']],
            paymentMethod: PaymentMethod::Maya,
            paymentProofPath: $proofPath1,
            requireVerification: true,
        );

        Livewire::actingAs($owner)
            ->test(OwnerAgenda::class)
            ->call('selectDate', $tomorrow)
            ->assertSeeHtml(route('owner.bookings.payment-proof', ['booking' => $booking3->id]))
            ->call('openDeclineModal', $booking3->id)
            ->set('declineReasonOption', 'Payment not received.')
            ->set('declineAdditionalNotes', 'No Maya credit found in account history.')
            ->call('confirmDeclinePayment')
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking3->fresh()->status);
        $this->assertStringContainsString('Payment not received.', (string) $booking3->fresh()->cancelled_reason);
    }
}
