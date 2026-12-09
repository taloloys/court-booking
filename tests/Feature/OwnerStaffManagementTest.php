<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Exceptions\InvalidSlotRequestException;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerCheckIn;
use App\Livewire\Owner\OwnerSessionConsole;
use App\Livewire\Owner\OwnerSessions;
use App\Livewire\Owner\OwnerStaff;
use App\Livewire\Owner\SubscriptionRenewalForm;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\BusinessUserService;
use App\Services\GroupSessionService;
use App\Services\SlotBookingService;
use App\Services\SubscriptionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesConfirmedBookings;
use Tests\TestCase;

class OwnerStaffManagementTest extends TestCase
{
    use CreatesConfirmedBookings;
    use RefreshDatabase;

    public function test_owner_can_create_edit_update_permissions_reset_password_and_deactivate_staff(): void
    {
        $business = Business::factory()->activeSubscription(20)->create(['name' => 'Ormoc Pickleball Hub']);
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner);

        // Create staff via /owner/staff with default operational permissions (verify_qr_payments excluded)
        Livewire::test(OwnerStaff::class)
            ->call('openCreateModal')
            ->set('newName', 'Marco Cruz')
            ->set('newEmail', 'marco.staff@ormoc.ph')
            ->set('newPassword', 'StaffPass!2026')
            ->call('createStaff')
            ->assertHasNoErrors();

        $staff = User::query()->where('email', 'marco.staff@ormoc.ph')->firstOrFail();
        $this->assertSame(UserRole::BusinessStaff, $staff->role);
        $this->assertSame($business->id, $staff->business_id);
        $this->assertTrue($staff->isActive());
        $this->assertSame(StaffPermission::defaultValues(), $staff->effectiveStaffPermissions());
        $this->assertFalse($staff->hasStaffPermission(StaffPermission::VerifyQrPayments));

        // Update profile
        Livewire::test(OwnerStaff::class)
            ->call('openEditModal', $staff->id)
            ->set('editName', 'Marco A. Cruz')
            ->set('editEmail', 'marco.updated@ormoc.ph')
            ->call('saveStaff')
            ->assertHasNoErrors();

        $staff->refresh();
        $this->assertSame('Marco A. Cruz', $staff->name);
        $this->assertSame('marco.updated@ormoc.ph', $staff->email);

        // Update granular permissions (e.g. front_desk preset + verify_qr_payments)
        Livewire::test(OwnerStaff::class)
            ->call('openPermissionsModal', $staff->id)
            ->set('editPermissions', [
                StaffPermission::CheckIn->value,
                StaffPermission::ManageWalkIns->value,
                StaffPermission::VerifyQrPayments->value,
            ])
            ->call('saveStaffPermissions')
            ->assertHasNoErrors();

        $staff->refresh();
        $this->assertTrue($staff->hasStaffPermission(StaffPermission::CheckIn));
        $this->assertTrue($staff->hasStaffPermission(StaffPermission::VerifyQrPayments));
        $this->assertFalse($staff->hasStaffPermission(StaffPermission::ManageWaitlists));

        // Reject invalid / non-enum permission strings
        Livewire::test(OwnerStaff::class)
            ->call('openPermissionsModal', $staff->id)
            ->set('editPermissions', ['reports', 'settings', 'super_admin'])
            ->call('saveStaffPermissions')
            ->assertHasErrors('editPermissions.0');

        // Reset password (never logged in audit_logs, rotates remember_token, clears DB sessions)
        $oldRememberToken = 'old-remember-token-123';
        $staff->forceFill(['remember_token' => $oldRememberToken])->save();

        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->insert([
                'id' => 'staff-sess-1',
                'user_id' => $staff->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => time(),
            ]);
        }

        Livewire::test(OwnerStaff::class)
            ->call('openResetPasswordModal', $staff->id)
            ->set('resetPasswordValue', 'RotatedStaff!999')
            ->call('confirmResetPassword')
            ->assertHasNoErrors();

        $staff->refresh();
        $this->assertTrue(Hash::check('RotatedStaff!999', $staff->password));
        $this->assertNotSame($oldRememberToken, $staff->remember_token);
        if (config('session.driver') === 'database') {
            $this->assertDatabaseMissing((string) config('session.table', 'sessions'), ['user_id' => $staff->id]);
        }

        $resetAudit = AuditLog::query()->where('action', 'staff.password_reset')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('RotatedStaff!999', json_encode($resetAudit->toArray()));

        // Deactivate & reactivate
        Livewire::test(OwnerStaff::class)
            ->call('toggleStaffActive', $staff->id);
        $this->assertFalse($staff->fresh()->isActive());
        $this->assertNotNull($staff->fresh()->deactivated_at);

        Livewire::test(OwnerStaff::class)
            ->call('toggleStaffActive', $staff->id);
        $this->assertTrue($staff->fresh()->isActive());
        $this->assertNull($staff->fresh()->deactivated_at);
    }

    public function test_granular_staff_permissions_enforce_route_livewire_and_service_access(): void
    {
        Storage::fake('local');

        $business = Business::factory()->activeSubscription(20)->create([
            'auto_confirm_bookings' => false,
            'group_sessions_enabled' => true,
        ]);
        $unitA = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $unitB = BookableUnit::factory()->for($business)->create(['name' => 'Court 2', 'rate' => 300]);
        $unitVip = BookableUnit::factory()->for($business)->create(['name' => 'VIP Court', 'rate' => 700]);

        $owner = User::factory()->businessOwner($business)->create();
        // Start with zero permissions (View-Only Agenda)
        $staff = User::factory()->businessStaff($business, [])->create();

        $date = now('Asia/Manila')->addDay()->toDateString();
        $bookingService = app(SlotBookingService::class);

        $confirmedBooking = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Confirmed Player',
            phone: '09171110001',
            requestedSlots: [['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '09:00:00']],
            paymentMethod: PaymentMethod::GCash,
        );

        // Waitlisted player on 09:00:00 (after cancelling confirmedBooking later)
        $waitlistBooking = $bookingService->joinSlotWaitlist($unitA, $date, '09:00:00', 'Waitlist Player', '09171110002');

        $proofPath = 'payment-proofs/sample.png';
        Storage::disk('local')->put($proofPath, 'fake-png-content');
        $pendingQrBooking = $bookingService->bookAvailableSlots(
            $business,
            'QR Hold Player',
            '09171110003',
            [['bookable_unit_id' => $unitA->id, 'date' => $date, 'start_time' => '11:00:00']],
            PaymentMethod::GCash,
        );
        $pendingQrBooking = $bookingService->submitPaymentProof($pendingQrBooking, 'GCASH-TEST-881', $proofPath);

        $session = app(GroupSessionService::class)->createSession(
            actor: $owner,
            business: $business,
            unit: $unitB,
            title: 'Evening Open Play',
            sessionDate: $date,
            startTime: '18:00:00',
            endTime: '20:00:00',
        );

        $this->actingAs($staff);

        // With empty permissions: can view /owner agenda, but blocked from /owner/check-in, /owner/sessions, proof route, and all actions
        $this->get('/owner')->assertOk();
        $this->get('/owner/check-in')->assertForbidden();
        $this->get('/owner/sessions')->assertForbidden();
        $this->get('/owner/sessions/'.$session->id)->assertForbidden();
        $this->get(route('owner.bookings.payment-proof', ['booking' => $pendingQrBooking->id]))->assertForbidden();

        Livewire::test(OwnerAgenda::class)
            ->call('checkInBooking', $confirmedBooking->id)->assertForbidden();
        Livewire::test(OwnerAgenda::class)
            ->call('blockWalkIn', $unitA->id, '13:00:00')->assertForbidden();
        Livewire::test(OwnerAgenda::class)
            ->call('openRescheduleModal', $confirmedBooking->id)->assertForbidden();
        Livewire::test(OwnerAgenda::class)
            ->call('markNoShow', $confirmedBooking->id)->assertForbidden();
        Livewire::test(OwnerAgenda::class)
            ->call('approvePayment', $pendingQrBooking->id)->assertForbidden();
        Livewire::test(OwnerAgenda::class)
            ->call('rejectPayment', $pendingQrBooking->id)->assertForbidden();

        // Grant check_in + manage_walk_ins + reschedule_bookings + mark_no_show + host_open_play + manage_waitlists
        $staff->update([
            'staff_permissions' => [
                StaffPermission::CheckIn->value,
                StaffPermission::ManageWalkIns->value,
                StaffPermission::ManageWaitlists->value,
                StaffPermission::RescheduleBookings->value,
                StaffPermission::MarkNoShow->value,
                StaffPermission::HostOpenPlay->value,
            ],
        ]);
        $staff->refresh();

        $this->get('/owner/check-in')->assertOk();
        $this->get('/owner/sessions')->assertOk()->assertDontSee('Schedule New');
        $this->get('/owner/sessions/'.$session->id)->assertOk()->assertDontSee('Cancel & Release Court');

        // Walk-in block & unblock works
        Livewire::test(OwnerAgenda::class)
            ->call('selectDate', $date)
            ->call('blockWalkIn', $unitA->id, '13:00:00')
            ->assertOk();

        // Reschedule to same-rate Court 2 works
        Livewire::test(OwnerAgenda::class)
            ->call('openRescheduleModal', $confirmedBooking->id)
            ->set('rescheduleUnitId', $unitB->id)
            ->set('rescheduleStartTimes', ['10:00:00'])
            ->call('confirmOwnerReschedule')
            ->assertOk();
        $this->assertSame($unitB->id, $confirmedBooking->fresh()->slots->first()->bookable_unit_id);

        // Staff CANNOT reschedule to a differently priced unit (VIP Court ₱700 vs ₱300)
        try {
            $bookingService->rescheduleBooking(
                booking: $confirmedBooking->fresh(),
                targetUnit: $unitVip,
                targetDate: $date,
                targetStartTimes: ['12:00:00'],
                actor: $staff,
            );
            $this->fail('Expected staff cross-rate reschedule to be rejected.');
        } catch (InvalidSlotRequestException) {
            $this->assertSame(300.0, (float) $confirmedBooking->fresh()->total_amount);
        }

        // Waitlist promotion works now that Court 1 09:00 is freed (enters payment hold until paid/approved)
        Livewire::test(OwnerAgenda::class)
            ->call('selectDate', $date)
            ->call('promoteWaitlist', $unitA->id, '09:00:00')
            ->assertOk();
        $this->assertSame(BookingStatus::PendingVerification, $waitlistBooking->fresh()->status);

        // Owner approves promoted hold so staff can verify Check-In & No-Show
        $bookingService->approvePendingBooking($owner, $waitlistBooking->fresh());

        // Check-in & No-Show work
        Livewire::test(OwnerCheckIn::class)
            ->set('bookingCode', $waitlistBooking->booking_code)
            ->call('verifyAndCheckIn')
            ->assertOk();
        $this->assertSame(BookingStatus::CheckedIn, $waitlistBooking->fresh()->status);

        Livewire::test(OwnerAgenda::class)
            ->call('markNoShow', $confirmedBooking->id)
            ->assertOk();
        $this->assertSame(BookingStatus::NoShow, $confirmedBooking->fresh()->status);

        // QR payment verify still OFF -> still 403
        $this->get(route('owner.bookings.payment-proof', ['booking' => $pendingQrBooking->id]))->assertForbidden();
        Livewire::test(OwnerAgenda::class)
            ->call('approvePayment', $pendingQrBooking->id)->assertForbidden();

        // Owner opts staff into verify_qr_payments -> proof & approve now succeed
        $staff->update(['staff_permissions' => StaffPermission::values()]);
        $staff->refresh();

        $this->get(route('owner.bookings.payment-proof', ['booking' => $pendingQrBooking->id]))->assertOk();
        Livewire::test(OwnerAgenda::class)
            ->call('approvePayment', $pendingQrBooking->id)
            ->assertOk();
        $this->assertSame(BookingStatus::Confirmed, $pendingQrBooking->fresh()->status);
    }

    public function test_business_staff_with_all_permissions_still_cannot_access_any_money_or_admin_controls(): void
    {
        $business = Business::factory()->activeSubscription(20)->create([
            'group_sessions_enabled' => true,
        ]);
        $unit = BookableUnit::factory()->for($business)->create(['rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business, StaffPermission::values())->create();

        $date = now('Asia/Manila')->addDay()->toDateString();
        $bookingService = app(SlotBookingService::class);

        $paidBooking = $this->createConfirmedBooking(
            business: $business,
            customerName: 'Paid Player',
            phone: '09172223333',
            requestedSlots: [['bookable_unit_id' => $unit->id, 'date' => $date, 'start_time' => '14:00:00']],
            paymentMethod: PaymentMethod::GCash,
            referenceNumber: 'GCASH-PAID-001',
        );
        $bookingService->requestRefund($paidBooking, 'Rainy weather refund request');

        $session = app(GroupSessionService::class)->createSession(
            actor: $owner,
            business: $business,
            unit: $unit,
            title: 'Protected Session',
            sessionDate: $date,
            startTime: '18:00:00',
            endTime: '20:00:00',
        );

        $this->actingAs($staff);

        // Owner-only & Admin-only routes are strictly 403
        $this->get('/owner/payments')->assertForbidden();
        $this->get('/owner/reports')->assertForbidden();
        $this->get('/owner/settings')->assertForbidden();
        $this->get('/owner/staff')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/businesses')->assertForbidden();
        $this->get('/admin/reports')->assertForbidden();

        // Forged Livewire calls on shared components are strictly 403
        Livewire::test(OwnerAgenda::class)->call('toggleRenewalForm')->assertForbidden();
        Livewire::test(OwnerAgenda::class)->call('openRefundModal', $paidBooking->id)->assertForbidden();
        Livewire::test(OwnerAgenda::class)->call('openDisapproveModal', $paidBooking->id)->assertForbidden();
        Livewire::test(OwnerSessions::class)
            ->set('bookableUnitId', $unit->id)
            ->set('title', 'Unauthorized Staff Session')
            ->set('sessionDate', $date)
            ->set('startTime', '15:00:00')
            ->set('endTime', '17:00:00')
            ->call('createSession')
            ->assertForbidden();
        Livewire::test(OwnerSessionConsole::class, ['session' => $session])
            ->call('cancelSession')
            ->assertForbidden();
        Livewire::test(SubscriptionRenewalForm::class, ['business' => $business])
            ->assertForbidden();

        // Direct service calls are strictly rejected
        foreach ([
            fn () => app(SubscriptionService::class)->submitOwnerPaymentProof($staff, $business, 'GCash', 'SUB-TEST-1'),
            fn () => $bookingService->resolveRefund($staff, $paidBooking->fresh(), RefundStatus::Approved, 'Attempted bypass'),
            fn () => $bookingService->disapproveConfirmedBooking($staff, $paidBooking->fresh(), 'Attempted bypass'),
            fn () => $bookingService->cancelOrMarkNoShow($paidBooking->fresh(), $staff, BookingStatus::Cancelled, 'Attempted cancel'),
            fn () => app(GroupSessionService::class)->createSession($staff, $business, $unit, 'Bypass', $date, '15:00:00', '16:00:00'),
            fn () => app(GroupSessionService::class)->cancelSession($staff, $session),
            fn () => app(BusinessUserService::class)->createStaff($staff, $business, 'Rogue', 'rogue@test.ph', 'Pass12345!'),
        ] as $call) {
            try {
                $call();
                $this->fail('Expected AuthorizationException for money/admin action invoked by business_staff.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_owner_cannot_escalate_roles_or_mutate_other_owners_or_other_business_staff(): void
    {
        $bizA = Business::factory()->activeSubscription(20)->create();
        $bizB = Business::factory()->activeSubscription(20)->create();

        $ownerA = User::factory()->businessOwner($bizA)->create();
        $coOwnerA = User::factory()->businessOwner($bizA)->create();
        $staffB = User::factory()->businessStaff($bizB)->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $userService = app(BusinessUserService::class);

        $this->actingAs($ownerA);

        // Cannot mutate Business B's staff via Livewire or Service
        Livewire::test(OwnerStaff::class)
            ->call('openPermissionsModal', $staffB->id)
            ->assertNotFound();

        foreach ([
            fn () => $userService->updateStaff($ownerA, $bizA, $staffB, 'Hacked', 'hack@test.ph'),
            fn () => $userService->updateStaffPermissions($ownerA, $bizA, $staffB, StaffPermission::values()),
            fn () => $userService->resetStaffPassword($ownerA, $bizA, $staffB, 'HackedPass!2026'),
            fn () => $userService->setStaffActive($ownerA, $bizA, $staffB, false),
            fn () => $userService->updateStaff($ownerA, $bizA, $coOwnerA, 'Demoted', $coOwnerA->email),
            fn () => $userService->setStaffActive($ownerA, $bizA, $coOwnerA, false),
            fn () => $userService->setStaffActive($ownerA, $bizA, $superAdmin, false),
            fn () => $userService->createStaff($ownerA, $bizB, 'Cross Tenant', 'cross@bizb.ph', 'CrossPass!2026'),
        ] as $call) {
            try {
                $call();
                $this->fail('Expected AuthorizationException on cross-tenant or role-escalation mutation.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_deactivated_staff_cannot_login_and_mid_session_deactivation_immediately_blocks_access(): void
    {
        $business = Business::factory()->activeSubscription(20)->create();
        BookableUnit::factory()->for($business)->create();
        $owner = User::factory()->businessOwner($business)->create();

        $deactivatedStaff = User::factory()->businessStaff($business)->deactivated()->create([
            'email' => 'fired@ormoc.ph',
            'password' => 'SecretStaff!2026',
        ]);

        // Deactivated login returns generic auth.failed without exposing account status
        $this->post('/login', [
            'email' => 'fired@ormoc.ph',
            'password' => 'SecretStaff!2026',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Active staff gets deactivated mid-session -> Livewire & HTTP immediately block & log out
        $activeStaff = User::factory()->businessStaff($business)->create();
        $this->actingAs($activeStaff);

        $agenda = Livewire::test(OwnerAgenda::class)->assertOk();

        app(BusinessUserService::class)->setStaffActive($owner, $business, $activeStaff, false);

        $agenda->call('selectDate', now('Asia/Manila')->addDay()->toDateString())
            ->assertForbidden();

        $this->get('/owner')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_suspended_business_shows_neutral_billing_locked_screen_to_staff_without_pricing_or_renewal_form(): void
    {
        $suspendedBiz = Business::factory()->manuallySuspended('Invoice overdue')->create(['name' => 'Paused Court']);
        $owner = User::factory()->businessOwner($suspendedBiz)->create();
        $staff = User::factory()->businessStaff($suspendedBiz)->create();

        $this->actingAs($staff)
            ->get('/owner')
            ->assertRedirect(route('owner.billing-locked'));

        $this->actingAs($staff)
            ->get('/owner/billing-locked')
            ->assertOk()
            ->assertSee('Operations Temporarily Paused')
            ->assertSee('contact your Business Owner')
            ->assertDontSee('09224689057')
            ->assertDontSee('Submit Renewal Proof');

        $this->actingAs($owner)
            ->get('/owner/billing-locked')
            ->assertOk()
            ->assertSee('Submit Renewal Proof')
            ->assertSee('09224689057');
    }
}
