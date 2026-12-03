<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Owner\OwnerSettings;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionAndCutoffTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_command_automatically_suspends_expired_trials_and_subscriptions_and_logs_audit(): void
    {
        $expiredTrial = Business::factory()->expiredTrial()->create(['name' => 'Expired Trial Biz']);
        $expiredPaid = Business::factory()->expiredSubscription()->create(['name' => 'Expired Paid Biz']);
        $activeBiz = Business::factory()->activeSubscription(20)->create(['name' => 'Active Paid Biz']);
        $validTrial = Business::factory()->trial(10)->create(['name' => 'Valid Trial Biz']);

        $this->artisan('subscriptions:check-expirations')
            ->expectsOutputToContain('Suspended 2 expired business subscription(s).')
            ->assertExitCode(0);

        $this->assertSame(SubscriptionStatus::Suspended, $expiredTrial->fresh()->subscription_status);
        $this->assertSame(SubscriptionStatus::Suspended, $expiredPaid->fresh()->subscription_status);
        $this->assertSame(SubscriptionStatus::Active, $activeBiz->fresh()->subscription_status);
        $this->assertSame(SubscriptionStatus::Trial, $validTrial->fresh()->subscription_status);

        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $expiredTrial->id,
            'action' => 'subscription.auto_suspended',
        ]);
    }

    public function test_super_admin_can_onboard_record_payment_suspend_and_reactivate_business(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $business = Business::factory()->trial(15)->create(['name' => 'Luma Wellness']);
        BookableUnit::factory()->for($business)->create(['name' => 'Suite 1']);

        $this->actingAs($admin);

        Livewire::test(BusinessManager::class)
            ->call('openSuspendModal', $business->id)
            ->set('suspensionReason', 'Manual billing hold')
            ->call('confirmSuspend');

        $this->assertTrue($business->fresh()->is_manually_suspended);
        $this->assertSame(SubscriptionStatus::Suspended, $business->fresh()->subscription_status);

        // Public page pauses gracefully while preserving data
        $this->get('/b/'.$business->slug)
            ->assertOk()
            ->assertSee('Online Reservations Temporarily Paused');

        Livewire::test(BusinessManager::class)
            ->call('recordPayment', $business->id);

        $refreshed = $business->fresh();
        $this->assertFalse($refreshed->is_manually_suspended);
        $this->assertSame(SubscriptionStatus::Active, $refreshed->subscription_status);
        $this->assertTrue($refreshed->subscription_ends_at->isFuture());

        Livewire::test(BusinessManager::class)
            ->call('openSuspendModal', $business->id)
            ->set('suspensionReason', 'Audit hold')
            ->call('confirmSuspend')
            ->call('reactivateBusiness', $business->id);

        $this->assertFalse($business->fresh()->is_manually_suspended);
    }

    public function test_owner_can_toggle_auto_confirm_and_payment_settings_with_audit_log(): void
    {
        $business = Business::factory()->salonSpa()->create(['auto_confirm_bookings' => true]);
        $chair = BookableUnit::factory()->for($business)->create(['name' => 'Chair 1', 'rate' => 400]);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner);

        Livewire::test(OwnerSettings::class)
            ->set('autoConfirmBookings', false)
            ->set('paymentHoldMinutes', 20)
            ->set('gcashAccountName', 'Atelier Owner')
            ->set('gcashAccountNumber', '0917 888 1234')
            ->set('acceptedPaymentMethods', ['gcash', 'maya'])
            ->set('unitsState.0.rate', 550)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $fresh = $business->fresh();
        $this->assertFalse($fresh->auto_confirm_bookings);
        $this->assertSame(20, $fresh->payment_hold_minutes);
        $this->assertSame(550.0, (float) $chair->fresh()->rate);

        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'action' => 'business.settings_updated',
        ]);
    }
}
