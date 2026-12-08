<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\StaffPermission;
use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\AdminReports;
use App\Livewire\Admin\BusinessManager;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\AdminReportService;
use App\Services\BusinessAdminService;
use App\Services\BusinessUserService;
use App\Services\SubscriptionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_onboard_and_edit_business_with_audit_trail(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        Livewire::test(BusinessManager::class)
            ->call('openOnboardModal')
            ->set('newName', 'Bayview Pickleball Club')
            ->set('newCategory', 'sports_court')
            ->set('newAddress', 'Ormoc City, Leyte')
            ->set('newContactPhone', '09171234567')
            ->set('newOperatingOpen', '07:00')
            ->set('newOperatingClose', '21:00')
            ->set('newMaxDailyHours', 3)
            ->set('newGroupSessionsEnabled', true)
            ->set('newUnitLabel', 'Court')
            ->set('newUnitName', 'Court A')
            ->set('newUnitRate', 400)
            ->set('newSlotDuration', 60)
            ->set('newOwnerName', 'Marco Santos')
            ->set('newOwnerEmail', 'marco@bayview.ph')
            ->set('newOwnerPassword', 'SecurePass!2026')
            ->call('createBusiness')
            ->assertHasNoErrors();

        $business = Business::query()->where('name', 'Bayview Pickleball Club')->firstOrFail();
        $this->assertTrue($business->group_sessions_enabled);
        $this->assertSame('07:00:00', $business->operating_open_time);
        $this->assertSame('21:00:00', $business->operating_close_time);
        $this->assertSame(1, $business->bookableUnits()->count());
        $this->assertSame(1, $business->owners()->count());

        Livewire::test(BusinessManager::class)
            ->call('openEditModal', $business->id)
            ->set('editName', 'Bayview Pickleball & Cafe')
            ->set('editStatus', BusinessStatus::Inactive->value)
            ->set('editGroupSessionsEnabled', false)
            ->set('editMaxDailyHours', 4)
            ->call('saveBusiness')
            ->assertHasNoErrors();

        $fresh = $business->fresh();
        $this->assertSame('Bayview Pickleball & Cafe', $fresh->name);
        $this->assertSame(BusinessStatus::Inactive, $fresh->status);
        $this->assertFalse($fresh->group_sessions_enabled);
        $this->assertSame(4, $fresh->max_daily_hours_per_customer);

        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'business.onboarded',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $business->id,
            'action' => 'business.updated',
        ]);
    }

    public function test_super_admin_blocks_duplicate_business_names_and_non_numeric_contact_phones(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $existingA = Business::factory()->create(['name' => 'Solana Spa', 'contact_phone' => '09178001111']);
        $existingB = Business::factory()->create(['name' => 'Metro Courts', 'contact_phone' => '09178002222']);
        $this->actingAs($admin);

        // Duplicate name (case/whitespace-insensitive) & non-numeric phone rejected on create
        Livewire::test(BusinessManager::class)
            ->call('openOnboardModal')
            ->set('newName', '  solana   spa ')
            ->set('newCategory', 'salon_spa')
            ->set('newAddress', 'Ormoc City, Leyte')
            ->set('newContactPhone', '0917-ABC-1234')
            ->set('newOperatingOpen', '08:00')
            ->set('newOperatingClose', '20:00')
            ->set('newMaxDailyHours', 2)
            ->set('newUnitLabel', 'Chair')
            ->set('newUnitName', 'Chair 1')
            ->set('newUnitRate', 400)
            ->set('newSlotDuration', 60)
            ->call('createBusiness')
            ->assertHasErrors(['newName', 'newContactPhone']);

        $this->assertSame(2, Business::query()->count());

        // Renaming Business B to Business A's name or entering non-digits in phone is rejected on edit
        Livewire::test(BusinessManager::class)
            ->call('openEditModal', $existingB->id)
            ->set('editName', 'SOLANA SPA')
            ->set('editContactPhone', '0917 800 2222')
            ->call('saveBusiness')
            ->assertHasErrors(['editName', 'editContactPhone']);

        // Saving Business B with its own unchanged name and digits-only phone succeeds
        Livewire::test(BusinessManager::class)
            ->call('openEditModal', $existingB->id)
            ->set('editName', 'Metro Courts')
            ->set('editContactPhone', '09178009999')
            ->call('saveBusiness')
            ->assertHasNoErrors();

        $this->assertSame('09178009999', $existingB->fresh()->contact_phone);
    }

    public function test_super_admin_can_add_edit_and_toggle_bookable_units(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $business = Business::factory()->create(['name' => 'Harbor Courts', 'unit_label' => 'Court']);
        $this->actingAs($admin);

        Livewire::test(BusinessManager::class)
            ->call('openUnitModal', $business->id)
            ->set('unitName', 'Court 3 VIP')
            ->set('unitDescription', 'Indoor tournament court')
            ->set('unitRate', 500)
            ->set('unitSlotDuration', 90)
            ->set('unitCapacity', 4)
            ->call('saveUnit')
            ->assertHasNoErrors();

        $unit = BookableUnit::query()->where('business_id', $business->id)->where('name', 'Court 3 VIP')->firstOrFail();
        $this->assertSame(500.0, (float) $unit->rate);
        $this->assertSame(90, $unit->slot_duration_minutes);
        $this->assertTrue($unit->is_active);

        Livewire::test(BusinessManager::class)
            ->call('openUnitModal', $business->id, $unit->id)
            ->set('unitName', 'Court 3 Premier')
            ->set('unitRate', 550)
            ->call('saveUnit')
            ->assertHasNoErrors()
            ->call('toggleUnitActive', $unit->id);

        $refreshed = $unit->fresh();
        $this->assertSame('Court 3 Premier', $refreshed->name);
        $this->assertSame(550.0, (float) $refreshed->rate);
        $this->assertFalse($refreshed->is_active);

        $this->assertDatabaseHas('audit_logs', ['business_id' => $business->id, 'action' => 'unit.created']);
        $this->assertDatabaseHas('audit_logs', ['business_id' => $business->id, 'action' => 'unit.updated']);
        $this->assertDatabaseHas('audit_logs', ['business_id' => $business->id, 'action' => 'unit.toggled']);
    }

    public function test_super_admin_can_assign_owner_and_reset_password_without_logging_secret(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $business = Business::factory()->create(['name' => 'Solana Spa']);
        $this->actingAs($admin);

        Livewire::test(BusinessManager::class)
            ->call('openOwnerModal', $business->id)
            ->set('assignOwnerName', 'Elena Cruz')
            ->set('assignOwnerEmail', 'elena@solanaspa.ph')
            ->set('assignOwnerPassword', 'InitialPass!2026')
            ->call('assignOwner')
            ->assertHasNoErrors();

        $owner = User::query()->where('email', 'elena@solanaspa.ph')->firstOrFail();
        $this->assertSame(UserRole::BusinessOwner, $owner->role);
        $this->assertSame($business->id, $owner->business_id);

        Livewire::test(BusinessManager::class)
            ->call('openOwnerModal', $business->id)
            ->call('startPasswordReset', $owner->id)
            ->set('resetOwnerPassword', 'RotatedSecret!999')
            ->call('confirmPasswordReset')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('RotatedSecret!999', $owner->fresh()->password));

        $resetAudit = AuditLog::query()->where('action', 'owner.password_reset')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('RotatedSecret!999', json_encode($resetAudit->toArray()));
    }

    public function test_super_admin_can_record_custom_renewal_extend_trial_and_filter_expiring_businesses(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $expiringTrial = Business::factory()->trial(4)->create(['name' => 'Expiring Soon Venue']);
        $healthyPaid = Business::factory()->activeSubscription(25)->create(['name' => 'Healthy Paid Venue']);
        $overdueTrial = Business::factory()->expiredTrial()->create(['name' => 'Overdue Venue']);
        $this->actingAs($admin);

        // Expiring within 7 days filter shows only the expiring venue
        Livewire::test(BusinessManager::class)
            ->set('subscriptionFilter', 'expiring')
            ->assertSee('Expiring Soon Venue')
            ->assertDontSee('Healthy Paid Venue');

        // Record custom 60-day GoTyme payment with reference
        Livewire::test(BusinessManager::class)
            ->call('openBillingModal', $expiringTrial->id)
            ->set('billingDays', 60)
            ->set('billingChannel', 'GoTyme')
            ->set('billingReference', 'GT-884120')
            ->call('recordCustomPayment')
            ->assertHasNoErrors();

        $this->assertSame(SubscriptionStatus::Active, $expiringTrial->fresh()->subscription_status);
        $paymentAudit = AuditLog::query()->where('action', 'subscription.payment_recorded')->latest('id')->firstOrFail();
        $this->assertSame('GoTyme', $paymentAudit->new_values['payment_channel']);
        $this->assertSame('GT-884120', $paymentAudit->new_values['payment_reference']);

        // Extend trial on overdue venue restores trial access
        Livewire::test(BusinessManager::class)
            ->call('openBillingModal', $overdueTrial->id)
            ->set('trialExtendDays', 14)
            ->call('extendBusinessTrial')
            ->assertHasNoErrors();

        $this->assertSame(SubscriptionStatus::Trial, $overdueTrial->fresh()->subscription_status);
        $this->assertTrue($overdueTrial->fresh()->trial_ends_at->isFuture());

        // On-demand expiration check from AdminDashboard suspends overdue venues
        $anotherOverdue = Business::factory()->expiredSubscription()->create(['name' => 'Late Renewal Venue']);

        Livewire::test(AdminDashboard::class)
            ->call('runExpirationCheck');

        $this->assertSame(SubscriptionStatus::Suspended, $anotherOverdue->fresh()->subscription_status);
    }

    public function test_admin_dashboard_searches_bookings_and_filters_audit_logs(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $bizA = Business::factory()->create(['name' => 'Alpha Courts']);
        $bizB = Business::factory()->create(['name' => 'Beta Salon']);

        Booking::factory()->for($bizA)->create([
            'booking_code' => 'RL-20261204-ALPH',
            'customer_name' => 'Rafael Dizon',
            'phone' => '09179990001',
            'payment_reference_number' => 'GCASH-ALPHA-01',
        ]);
        Booking::factory()->for($bizB)->create([
            'booking_code' => 'RL-20261204-BETA',
            'customer_name' => 'Liza Soberano',
            'phone' => '09179990002',
        ]);

        AuditLog::factory()->create([
            'business_id' => $bizA->id,
            'action' => 'booking.confirmed',
            'subject' => 'Alpha booking confirmed',
        ]);
        AuditLog::factory()->create([
            'business_id' => $bizB->id,
            'action' => 'subscription.payment_recorded',
            'subject' => 'Beta renewal paid',
        ]);

        $this->actingAs($admin);

        Livewire::test(AdminDashboard::class)
            ->set('search', 'GCASH-ALPHA-01')
            ->assertSee('RL-20261204-ALPH')
            ->assertDontSee('RL-20261204-BETA')
            ->set('auditSearch', 'Beta renewal')
            ->assertSee('Beta renewal paid')
            ->assertDontSee('Alpha booking confirmed');
    }

    public function test_business_owner_cannot_invoke_super_admin_services_or_routes(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($owner)
            ->get('/admin/businesses')
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(BusinessAdminService::class)->addUnit($owner, $business, [
            'name' => 'Unauthorized Court',
            'rate' => 300,
        ]);
    }

    public function test_business_owner_cannot_extend_trial_via_subscription_service(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner)
            ->get('/admin/reports')
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(SubscriptionService::class)->extendTrial($owner, $business, 14);
    }

    public function test_super_admin_reports_approves_and_rejects_pending_subscription_payments_and_exports_csv(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $bizA = Business::factory()->trial(10)->create(['name' => 'Apex Courts']);
        $bizB = Business::factory()->trial(12)->create(['name' => 'Zen Spa']);

        $pendingApprove = SubscriptionPayment::factory()->pending()->create([
            'business_id' => $bizA->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'GCash',
            'reference_number' => 'GCASH-APPR-01',
        ]);
        $pendingReject = SubscriptionPayment::factory()->pending()->create([
            'business_id' => $bizB->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'MariBank',
            'reference_number' => 'MB-BAD-02',
        ]);

        $this->actingAs($admin);

        Livewire::test(AdminReports::class)
            ->assertSee('GCASH-APPR-01')
            ->assertSee('MB-BAD-02')
            ->call('approvePayment', $pendingApprove->id)
            ->call('openRejectModal', $pendingReject->id)
            ->set('rejectionReason', 'Screenshot amount mismatch')
            ->call('confirmRejectPayment')
            ->assertHasNoErrors();

        $this->assertSame(SubscriptionPaymentStatus::Approved, $pendingApprove->fresh()->status);
        $this->assertSame(SubscriptionStatus::Active, $bizA->fresh()->subscription_status);
        $this->assertTrue($bizA->fresh()->subscription_ends_at->isFuture());

        $this->assertSame(SubscriptionPaymentStatus::Rejected, $pendingReject->fresh()->status);
        $this->assertSame('Screenshot amount mismatch', $pendingReject->fresh()->rejection_reason);

        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $bizA->id,
            'action' => 'subscription.payment_approved',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $bizB->id,
            'action' => 'subscription.payment_rejected',
        ]);

        Livewire::test(AdminReports::class)
            ->call('exportCsv')
            ->assertFileDownloaded();
    }

    public function test_admin_reports_tracks_full_saas_and_partner_money_flow_and_filters_ledger(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $paidBiz = Business::factory()->create([
            'name' => 'Metro Sports Complex',
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->addDays(4), // Expiring soon (<= 7 days)
        ]);
        $trialBiz = Business::factory()->trial(15)->create(['name' => 'Harbor Pension House']);
        $suspendedBiz = Business::factory()->create([
            'name' => 'Paused Studio',
            'subscription_status' => SubscriptionStatus::Suspended,
            'is_manually_suspended' => true,
        ]);

        // SaaS Payments: 1 approved (₱700 GCash), 1 pending (₱700 GoTyme), 1 rejected (₱700 MariBank)
        SubscriptionPayment::factory()->create([
            'business_id' => $paidBiz->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'GCash',
            'reference_number' => 'GC-FIN-100',
            'status' => SubscriptionPaymentStatus::Approved,
            'paid_at' => now(),
        ]);
        SubscriptionPayment::factory()->pending()->create([
            'business_id' => $trialBiz->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'GoTyme',
            'reference_number' => 'GT-FIN-200',
            'paid_at' => now(),
        ]);
        SubscriptionPayment::factory()->create([
            'business_id' => $suspendedBiz->id,
            'amount' => 700,
            'days_extended' => 30,
            'payment_channel' => 'MariBank',
            'reference_number' => 'MB-FIN-300',
            'status' => SubscriptionPaymentStatus::Rejected,
            'rejection_reason' => 'Wrong account',
            'paid_at' => now(),
        ]);

        // Customer Bookings:
        // 1. Confirmed GCash ₱1,200 (counts in Verified Net Volume)
        Booking::factory()->for($paidBiz)->create([
            'status' => BookingStatus::Confirmed,
            'payment_method' => PaymentMethod::GCash,
            'total_amount' => 1200,
            'refund_status' => null,
        ]);
        // 2. Pending QR Hold ₱600 (tracked separately in Pending QR Holds, NOT Verified Net Volume)
        Booking::factory()->for($paidBiz)->create([
            'status' => BookingStatus::PendingVerification,
            'payment_method' => PaymentMethod::Maya,
            'total_amount' => 600,
            'refund_status' => null,
        ]);
        // 3. Approved Refund ₱400 (excluded from Net Volume, counted in Refunded Amount)
        Booking::factory()->for($paidBiz)->create([
            'status' => BookingStatus::Cancelled,
            'payment_method' => PaymentMethod::GCash,
            'total_amount' => 400,
            'refund_status' => RefundStatus::Approved,
        ]);
        // 4. Cancelled without refund ₱300 (counted in Lost Volume)
        Booking::factory()->for($paidBiz)->create([
            'status' => BookingStatus::Cancelled,
            'payment_method' => PaymentMethod::OnSite,
            'total_amount' => 300,
            'refund_status' => null,
        ]);

        $report = app(AdminReportService::class)->buildReport('month');

        // SaaS Financial Accuracy
        $this->assertSame(700.0, $report['saas']['collected_revenue']);
        $this->assertSame(700.0, $report['saas']['lifetime_collected']);
        $this->assertSame(700.0, $report['saas']['active_mrr']);
        $this->assertSame(8400.0, $report['saas']['projected_arr']);
        $this->assertSame(700.0, $report['saas']['trial_pipeline_mrr']);
        $this->assertSame(700.0, $report['saas']['upcoming_renewal_amount']);
        $this->assertSame(700.0, $report['saas']['pending_amount']);
        $this->assertSame(700.0, $report['saas']['at_risk_mrr']);
        $this->assertSame(700.0, $report['saas']['rejected_amount']);

        // Partner Customer Money Accuracy
        $this->assertSame(1200.0, $report['bookings']['customer_volume']);
        $this->assertSame(600.0, $report['bookings']['pending_qr_volume']);
        $this->assertSame(400.0, $report['bookings']['refunded_amount']);
        $this->assertSame(300.0, $report['bookings']['lost_volume']);

        // UI Render, Ledger Channel/Ref Filtering, and Ledger CSV Export
        $this->actingAs($admin);
        Livewire::test(AdminReports::class)
            ->assertSee('Platform SaaS Revenue')
            ->assertSee('Partner Venue Customer Money Flow')
            ->assertSee('Partner Customer Payments by Method')
            ->assertSee('GC-FIN-100')
            ->assertSee('GT-FIN-200')
            ->assertSee('MB-FIN-300')
            ->set('ledgerChannelFilter', 'GCash')
            ->assertSee('GC-FIN-100')
            ->assertDontSee('MB-FIN-300')
            ->call('resetLedgerFilters')
            ->set('ledgerSearch', 'MB-FIN-300')
            ->assertSee('MB-FIN-300')
            ->assertDontSee('GC-FIN-100')
            ->call('exportLedgerCsv')
            ->assertFileDownloaded();
    }

    public function test_super_admin_can_manage_multi_profile_owner_and_staff_accounts_with_scoping_and_revocation(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $business = Business::factory()->activeSubscription(20)->create(['name' => 'Metro Sports Club']);
        $otherBiz = Business::factory()->activeSubscription(20)->create(['name' => 'Other Venue']);
        $this->actingAs($admin);

        // Create Owner and Staff profiles via BusinessManager
        Livewire::test(BusinessManager::class)
            ->call('openOwnerModal', $business->id)
            ->set('assignUserRole', UserRole::BusinessOwner->value)
            ->set('assignOwnerName', 'Primary Owner')
            ->set('assignOwnerEmail', 'owner1@metrosports.ph')
            ->set('assignOwnerPassword', 'OwnerPass!2026')
            ->call('assignOwner')
            ->assertHasNoErrors()
            ->set('assignUserRole', UserRole::BusinessStaff->value)
            ->set('assignOwnerName', 'Front Desk Staff')
            ->set('assignOwnerEmail', 'staff1@metrosports.ph')
            ->set('assignOwnerPassword', 'StaffPass!2026')
            ->set('assignStaffPermissions', [StaffPermission::CheckIn->value])
            ->call('assignOwner')
            ->assertHasNoErrors();

        $owner1 = User::query()->where('email', 'owner1@metrosports.ph')->firstOrFail();
        $staff1 = User::query()->where('email', 'staff1@metrosports.ph')->firstOrFail();

        // Scoped Business::owners() excludes business_staff; Business::staff() includes only business_staff
        $this->assertSame([$owner1->id], $business->owners()->pluck('id')->all());
        $this->assertSame([$staff1->id], $business->staff()->pluck('id')->all());
        $this->assertSame(2, $business->teamUsers()->count());

        // Edit profile & demote Owner -> Staff (rotates remember_token & revokes sessions)
        $owner1->forceFill(['remember_token' => 'stale-owner-token'])->save();
        Livewire::test(BusinessManager::class)
            ->call('openOwnerModal', $business->id)
            ->call('startEditBusinessUser', $owner1->id)
            ->set('editUserName', 'Demoted Staff')
            ->set('editUserRole', UserRole::BusinessStaff->value)
            ->set('editStaffPermissions', [StaffPermission::CheckIn->value, StaffPermission::ManageWalkIns->value])
            ->call('saveBusinessUser')
            ->assertHasNoErrors();

        $owner1->refresh();
        $this->assertSame(UserRole::BusinessStaff, $owner1->role);
        $this->assertNotSame('stale-owner-token', $owner1->remember_token);
        $this->assertTrue($owner1->hasStaffPermission(StaffPermission::ManageWalkIns));
        $this->assertFalse($owner1->hasStaffPermission(StaffPermission::VerifyQrPayments));

        // Reset staff password without logging secret
        Livewire::test(BusinessManager::class)
            ->call('openOwnerModal', $business->id)
            ->call('startPasswordReset', $staff1->id)
            ->set('resetOwnerPassword', 'AdminResetStaff!99')
            ->call('confirmPasswordReset')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('AdminResetStaff!99', $staff1->fresh()->password));
        $audit = AuditLog::query()->where('action', 'staff.password_reset')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('AdminResetStaff!99', json_encode($audit->toArray()));

        // Deactivate & reactivate team profile
        Livewire::test(BusinessManager::class)
            ->call('openOwnerModal', $business->id)
            ->call('toggleBusinessUserActive', $staff1->id);
        $this->assertFalse($staff1->fresh()->isActive());

        Livewire::test(BusinessManager::class)
            ->call('openOwnerModal', $business->id)
            ->call('toggleBusinessUserActive', $staff1->id);
        $this->assertTrue($staff1->fresh()->isActive());

        // Super Admin user or cross-business user cannot be mutated via BusinessUserService business team methods
        $userService = app(BusinessUserService::class);
        foreach ([
            fn () => $userService->setBusinessUserActive($admin, $business, $admin, false),
            fn () => $userService->updateBusinessUser($admin, $otherBiz, $staff1, 'Wrong Biz', $staff1->email, UserRole::BusinessStaff),
            fn () => $userService->createBusinessUser($admin, $business, UserRole::SuperAdmin, 'Escalated', 'esc@rally.ph', 'EscPass!2026'),
        ] as $call) {
            try {
                $call();
                $this->fail('Expected AuthorizationException when targeting super_admin or cross-business user.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
