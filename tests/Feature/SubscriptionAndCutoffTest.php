<?php

namespace Tests\Feature;

use App\Enums\StaffPermission;
use App\Enums\SubscriptionStatus;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerSettings;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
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

    public function test_five_day_past_due_grace_period_warns_owner_with_popup_and_bell_before_suspending_on_day_six(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 09:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'name' => 'Grace Window Arena',
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->subDays(2),
            'is_manually_suspended' => false,
        ]);
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 400]);

        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business, [StaffPermission::CheckIn->value])->create();
        $admin = User::factory()->superAdmin()->create();

        // Day 2 overdue: inside 5-day grace window -> NOT suspended, storefront & owner portal stay open
        $this->assertTrue($business->isInGracePeriod());
        $this->assertFalse($business->isSubscriptionSuspended());
        $this->assertSame(3, $business->graceDaysRemaining());
        $this->assertSame('Past Due · 3d grace left', $business->subscriptionBadgeText());

        $this->get('/b/'.$business->slug)
            ->assertOk()
            ->assertDontSee('Online Reservations Temporarily Paused');

        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk();

        // Daily check transitions status to PastDue (0 suspended), logs audit, and sends daily bell warning
        $this->artisan('subscriptions:check-expirations')
            ->expectsOutputToContain('Suspended 0 expired business subscription(s).')
            ->assertExitCode(0);

        $this->assertSame(SubscriptionStatus::PastDue, $business->fresh()->subscription_status);
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'subscription.past_due',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'business_id' => $business->id,
            'type' => 'subscription.past_due',
            'severity' => UserNotification::SEVERITY_DANGER,
        ]);

        // Super Admin can filter Past Due grace businesses directly
        $this->actingAs($admin);
        Livewire::test(BusinessManager::class)
            ->set('subscriptionFilter', 'past_due')
            ->assertSee('Grace Window Arena')
            ->assertSee('Past Due · 3d grace left');

        // Business Owner sees the urgent Pop-Up settlement warning modal and can open inline proof upload or dismiss it
        $this->actingAs($owner);
        Livewire::test(OwnerAgenda::class)
            ->assertSet('showBillingWarningModal', true)
            ->assertSee('Payment Overdue — Please Settle Payment')
            ->assertSee('Settle Payment / Upload Proof')
            ->call('openModalRenewalForm')
            ->assertSet('showModalRenewalForm', true)
            ->call('dismissBillingWarningModal')
            ->assertSet('showBillingWarningModal', false);

        // Reloading in the same browser session today does not auto-reopen after dismissal
        Livewire::test(OwnerAgenda::class)
            ->assertSet('showBillingWarningModal', false)
            ->assertSee('Payment Overdue · 3 Days Left in 5-Day Grace Period');

        // Business Staff NEVER see the Owner billing warning pop-up or banner
        $this->actingAs($staff);
        Livewire::test(OwnerAgenda::class)
            ->assertSet('showBillingWarningModal', false)
            ->assertDontSee('Payment Overdue — Please Settle Payment')
            ->assertDontSee('Settle Payment Now');

        // Advance 4 more days (now 6 days unpaid — past the 5-day grace cutoff) -> hard suspension!
        $this->travel(4)->days();

        $this->assertTrue($business->fresh()->isSubscriptionSuspended());
        $this->assertFalse($business->fresh()->isInGracePeriod());

        $this->actingAs($owner)
            ->get('/owner')
            ->assertRedirect(route('owner.billing-locked'));

        $this->artisan('subscriptions:check-expirations')
            ->expectsOutputToContain('Suspended 1 expired business subscription(s).')
            ->assertExitCode(0);

        $this->assertSame(SubscriptionStatus::Suspended, $business->fresh()->subscription_status);
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'subscription.auto_suspended',
        ]);
    }

    public function test_owner_sees_pre_expiry_warning_popup_within_five_days_and_stops_auto_opening_once_proof_is_submitted(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 09:00:00', 'Asia/Manila'));

        $business = Business::factory()->activeSubscription(4)->create(['name' => 'Four Days Left Studio']);
        BookableUnit::factory()->for($business)->create(['name' => 'Studio A', 'rate' => 500]);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner);

        // Within 5 days before expiry -> Pop-Up reminder appears automatically
        Livewire::test(OwnerAgenda::class)
            ->assertSet('showBillingWarningModal', true)
            ->assertSee('Subscription Expiring Soon — Please Settle Payment');

        // Once Owner submits renewal proof awaiting Super Admin review -> Pop-Up stops nagging on fresh mount
        app(SubscriptionService::class)->submitOwnerPaymentProof(
            actor: $owner,
            business: $business,
            paymentChannel: 'GCash',
            months: 1,
            proofPath: 'subscription-proofs/renewal-receipt.jpg',
        );

        session()->flush();
        $this->actingAs($owner);

        Livewire::test(OwnerAgenda::class)
            ->assertSet('showBillingWarningModal', false)
            ->assertSee('Proof Submitted · Pending Review');
    }
}
