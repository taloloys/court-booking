<?php

namespace Tests\Feature;

use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Livewire\Admin\AdminReports;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\SubscriptionRenewalForm;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OwnerSubscriptionUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_expiring_soon_owner_sees_reminder_banner_and_can_upload_proof_for_admin_approval(): void
    {
        Storage::fake('local');

        $business = Business::factory()->create([
            'name' => 'Bayfront Pickleball',
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->addDays(3),
            'subscription_ends_at' => null,
            'is_manually_suspended' => false,
        ]);
        BookableUnit::factory()->create(['business_id' => $business->id]);
        $owner = User::factory()->businessOwner($business)->create();
        $otherBusiness = Business::factory()->create();
        $otherOwner = User::factory()->businessOwner($otherBusiness)->create();
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($owner);

        // Pre-expiry countdown banner appears on /owner
        Livewire::test(OwnerAgenda::class)
            ->assertSee('Subscription Renewal Reminder')
            ->assertSee('09224689057');

        // Owner uploads renewal proof screenshot
        $proofFile = UploadedFile::fake()->image('gcash-renewal.png', 600, 900);

        Livewire::test(SubscriptionRenewalForm::class, ['business' => $business])
            ->set('paymentChannel', 'GoTyme')
            ->set('months', 1)
            ->set('referenceNumber', 'GT-99887766')
            ->set('proofScreenshot', $proofFile)
            ->set('notes', 'Paid for month 1')
            ->call('submitProof')
            ->assertHasNoErrors();

        $payment = SubscriptionPayment::query()
            ->where('business_id', $business->id)
            ->where('reference_number', 'GT-99887766')
            ->firstOrFail();

        $this->assertSame(SubscriptionPaymentStatus::Pending, $payment->status);
        $this->assertSame(700.0, $payment->amount);
        $this->assertSame(30, $payment->days_extended);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        // Duplicate reference number is rejected for same business
        Livewire::test(SubscriptionRenewalForm::class, ['business' => $business])
            ->set('paymentChannel', 'GoTyme')
            ->set('months', 1)
            ->set('referenceNumber', 'GT-99887766')
            ->set('proofScreenshot', UploadedFile::fake()->image('dup.png'))
            ->call('submitProof')
            ->assertSee('has already been submitted');

        // Private proof screenshot endpoint is restricted strictly to Super Admin
        $this->actingAs($otherOwner)
            ->get(route('admin.subscription-payments.proof', ['payment' => $payment->id]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('admin.subscription-payments.proof', ['payment' => $payment->id]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.subscription-payments.proof', ['payment' => $payment->id]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Super Admin sees proof link & approves payment, activating business
        Livewire::test(AdminReports::class)
            ->assertSee('GT-99887766')
            ->assertSee('View Screenshot')
            ->call('approvePayment', $payment->id);

        $this->assertSame(SubscriptionPaymentStatus::Approved, $payment->fresh()->status);
        $this->assertSame(SubscriptionStatus::Active, $business->fresh()->subscription_status);
    }

    public function test_suspended_owner_can_access_billing_locked_and_upload_renewal_proof(): void
    {
        Storage::fake('local');

        $business = Business::factory()->create([
            'subscription_status' => SubscriptionStatus::Suspended,
            'is_manually_suspended' => true,
            'suspension_reason' => 'Trial expired.',
        ]);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner)
            ->get('/owner/billing-locked')
            ->assertOk()
            ->assertSee('09224689057')
            ->assertSee('Jude Alexes M. Ramas');

        Livewire::test(SubscriptionRenewalForm::class, ['business' => $business])
            ->set('paymentChannel', 'MariBank')
            ->set('months', 2)
            ->set('referenceNumber', 'MB-55443322')
            ->set('proofScreenshot', UploadedFile::fake()->image('maribank.png'))
            ->call('submitProof')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('subscription_payments', [
            'business_id' => $business->id,
            'payment_channel' => 'MariBank',
            'reference_number' => 'MB-55443322',
            'amount' => 1400.00,
            'days_extended' => 60,
            'status' => SubscriptionPaymentStatus::Pending->value,
        ]);
    }
}
