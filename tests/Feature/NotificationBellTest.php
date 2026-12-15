<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\StaffPermission;
use App\Enums\SubscriptionStatus;
use App\Livewire\Shared\NotificationBell;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\BusinessUserService;
use App\Services\GroupSessionService;
use App\Services\NotificationService;
use App\Services\PartnerApplicationService;
use App\Services\SlotBookingService;
use App\Services\SubscriptionService;
use App\Services\WalkInBlockerService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_bell_renders_across_all_portals_and_user_roles(): void
    {
        $business = Business::factory()->activeSubscription(20)->create(['name' => 'Metro Court Hub']);
        $suspendedBusiness = Business::factory()->create([
            'name' => 'Paused Studio',
            'subscription_status' => SubscriptionStatus::Suspended,
            'is_manually_suspended' => true,
        ]);

        $superAdmin = User::factory()->superAdmin()->create();
        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business)->create();
        $suspendedOwner = User::factory()->businessOwner($suspendedBusiness)->create();

        $booking = Booking::factory()->for($business)->create();

        // Public pages (landing, venue booking, and digital booking pass) hide the notification bell
        $this->get('/')
            ->assertOk()
            ->assertDontSee('aria-label="Notification center"', false);

        $this->get("/b/{$business->slug}")
            ->assertOk()
            ->assertDontSee('aria-label="Notification center"', false);

        $this->get("/bookings/{$booking->booking_code}")
            ->assertOk()
            ->assertDontSee('aria-label="Notification center"', false);

        // Super Admin dashboard
        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('aria-label="Notification center"', false);

        // Business Owner portal
        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk()
            ->assertSee('aria-label="Notification center"', false);

        // Business Staff portal
        $this->actingAs($staff)
            ->get('/owner')
            ->assertOk()
            ->assertSee('aria-label="Notification center"', false);

        // Suspended Business Owner on billing-locked screen still has their live notification bell
        $this->actingAs($suspendedOwner)
            ->get('/owner/billing-locked')
            ->assertOk()
            ->assertSee('aria-label="Notification center"', false);
    }

    public function test_super_admins_and_owners_receive_partner_application_and_subscription_notifications(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 09:00:00', 'Asia/Manila'));

        $superAdmin = User::factory()->superAdmin()->create();
        $activeBusiness = Business::factory()->activeSubscription(2)->create(['name' => 'Expiring Soon Venue']);
        $activeOwner = User::factory()->businessOwner($activeBusiness)->create();

        $overdueBusiness = Business::factory()->create([
            'name' => 'Overdue Trial Venue',
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->subDays(Business::SUBSCRIPTION_GRACE_DAYS + 1),
            'subscription_ends_at' => null,
            'is_manually_suspended' => false,
        ]);
        $overdueOwner = User::factory()->businessOwner($overdueBusiness)->create();

        $pastDueGraceBusiness = Business::factory()->create([
            'name' => 'Past Due Grace Venue',
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->subDays(2),
            'is_manually_suspended' => false,
        ]);
        $pastDueGraceOwner = User::factory()->businessOwner($pastDueGraceBusiness)->create();

        // 1. Partner application submitted -> notifies Super Admin
        $partnerService = app(PartnerApplicationService::class);
        $partnerService->submitApplication([
            'business_name' => 'Seaside Padel Club',
            'category' => 'sports_court',
            'unit_label' => 'Court',
            'units_count' => 3,
            'starting_rate' => 450,
            'address' => '123 Coastal Rd, Cebu',
            'contact_name' => 'Elena Cruz',
            'contact_phone' => '09171234567',
            'contact_email' => 'elena@seasidepadel.ph',
        ]);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $superAdmin->id,
            'type' => 'partner_application.submitted',
        ]);

        // 2. Owner submits SaaS renewal payment proof -> notifies Super Admin
        $subscriptionService = app(SubscriptionService::class);
        $payment = $subscriptionService->submitOwnerPaymentProof(
            actor: $activeOwner,
            business: $activeBusiness,
            paymentChannel: 'GCash',
            months: 1,
            proofPath: 'subscription-proofs/sample.jpg',
        );

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $superAdmin->id,
            'business_id' => $activeBusiness->id,
            'type' => 'subscription.proof_submitted',
        ]);

        // 3. Super Admin approves renewal -> notifies Owner
        $subscriptionService->approveSubscriptionPayment($superAdmin, $payment);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $activeOwner->id,
            'business_id' => $activeBusiness->id,
            'type' => 'subscription.payment_approved',
        ]);

        // 4. Daily expiration check suspends overdue trial (past 5-day grace), marks Past Due grace venue, & sends 5-day expiring-soon warning
        $expiringTrialBusiness = Business::factory()->create([
            'name' => 'Four Days Left Salon',
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->addDays(4),
            'subscription_ends_at' => null,
            'is_manually_suspended' => false,
        ]);
        $expiringTrialOwner = User::factory()->businessOwner($expiringTrialBusiness)->create();

        $suspendedCount = $subscriptionService->expireOverdueSubscriptions();
        $this->assertSame(1, $suspendedCount);
        $this->assertSame(SubscriptionStatus::PastDue, $pastDueGraceBusiness->fresh()->subscription_status);

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $overdueOwner->id,
            'business_id' => $overdueBusiness->id,
            'type' => 'subscription.auto_suspended',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $superAdmin->id,
            'business_id' => $overdueBusiness->id,
            'type' => 'subscription.auto_suspended',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $pastDueGraceOwner->id,
            'business_id' => $pastDueGraceBusiness->id,
            'type' => 'subscription.past_due',
            'severity' => UserNotification::SEVERITY_DANGER,
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $superAdmin->id,
            'business_id' => $pastDueGraceBusiness->id,
            'type' => 'subscription.past_due',
            'action_url' => '/admin/businesses?subscriptionFilter=past_due',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $expiringTrialOwner->id,
            'business_id' => $expiringTrialBusiness->id,
            'type' => 'subscription.expiring_soon',
        ]);

        // Running expiration check again on the same day does not duplicate Past Due or Expiring notifications
        $subscriptionService->expireOverdueSubscriptions();
        $this->assertSame(
            1,
            UserNotification::query()
                ->where('user_id', $pastDueGraceOwner->id)
                ->where('business_id', $pastDueGraceBusiness->id)
                ->where('type', 'subscription.past_due')
                ->count(),
        );
    }

    public function test_booking_payment_waitlist_and_refund_events_enforce_role_permission_and_tenant_isolation(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $businessA = Business::factory()->activeSubscription(30)->create([
            'name' => 'Alpha Sports Arena',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'auto_confirm_bookings' => false,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::OnSite->value],
            'max_daily_hours_per_customer' => 4,
        ]);
        $unitA1 = BookableUnit::factory()->create(['business_id' => $businessA->id, 'name' => 'Court 1', 'rate' => 400]);
        $unitA2 = BookableUnit::factory()->create(['business_id' => $businessA->id, 'name' => 'Court 2', 'rate' => 400]);

        $ownerA = User::factory()->businessOwner($businessA)->create();
        $cashierStaffA = User::factory()->businessStaff($businessA, [
            StaffPermission::CheckIn->value,
            StaffPermission::VerifyQrPayments->value,
            StaffPermission::ManageWaitlists->value,
        ])->create();
        $frontDeskStaffA = User::factory()->businessStaff($businessA, [
            StaffPermission::CheckIn->value,
        ])->create();

        // Separate tenant Business B (must receive ZERO notifications from Business A)
        $businessB = Business::factory()->activeSubscription(30)->create(['name' => 'Beta Salon']);
        $ownerB = User::factory()->businessOwner($businessB)->create();

        $bookingService = app(SlotBookingService::class);

        // 1. Guest creates pending QR booking -> guest + ownerA + cashierStaffA notified; frontDeskStaffA & ownerB NOT notified
        $booking = $bookingService->bookAvailableSlots(
            business: $businessA,
            customerName: 'Paolo Santos',
            phone: '09171112222',
            requestedSlots: [[
                'bookable_unit_id' => $unitA1->id,
                'date' => '2026-12-10',
                'start_time' => '15:00:00',
            ]],
            paymentMethod: PaymentMethod::GCash,
        );

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => null,
            'booking_code' => $booking->booking_code,
            'type' => 'booking.hold_created',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $ownerA->id,
            'type' => 'booking.hold_created',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $cashierStaffA->id,
            'type' => 'booking.hold_created',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $frontDeskStaffA->id,
            'type' => 'booking.hold_created',
        ]);

        // 2. Guest submits QR payment proof -> ownerA + cashierStaffA notified; frontDeskStaffA NOT notified
        $bookingService->submitPaymentProof($booking, 'payment-proofs/proof1.jpg');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $ownerA->id,
            'type' => 'payment.proof_submitted',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $cashierStaffA->id,
            'type' => 'payment.proof_submitted',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $frontDeskStaffA->id,
            'type' => 'payment.proof_submitted',
        ]);

        // 3. Owner A approves first booking -> Guest notified
        $booking = $bookingService->approvePendingBooking($ownerA, $booking->fresh());
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => null,
            'booking_code' => $booking->booking_code,
            'type' => 'payment.approved',
            'severity' => UserNotification::SEVERITY_SUCCESS,
        ]);

        // 5. Another guest joins waitlist for Court 1 15:00 -> guest, ownerA, cashierStaffA notified; frontDeskStaffA NOT notified
        $waitlistBooking = $bookingService->joinSlotWaitlist(
            unit: $unitA1,
            date: '2026-12-10',
            startTime: '15:00:00',
            customerName: 'Waitlist Mia',
            phone: '09173334444',
        );

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $ownerA->id,
            'type' => 'booking.waitlisted',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $cashierStaffA->id,
            'type' => 'booking.waitlisted',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $frontDeskStaffA->id,
            'type' => 'booking.waitlisted',
        ]);

        // 6. Customer requests refund -> OWNER ONLY notified (never staff!)
        $booking = $bookingService->requestRefund($booking->fresh(), 'Unexpected heavy rainstorm');
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $ownerA->id,
            'type' => 'booking.refund_requested',
            'severity' => UserNotification::SEVERITY_DANGER,
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $cashierStaffA->id,
            'type' => 'booking.refund_requested',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $frontDeskStaffA->id,
            'type' => 'booking.refund_requested',
        ]);

        // 7. Owner resolves refund (Approved) -> guest notified, slot released -> owner promotes waitlist -> waitlisted guest notified
        $bookingService->resolveRefund($ownerA, $booking->fresh(), RefundStatus::Approved, 'Refund sent via GCash');
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => null,
            'booking_code' => $booking->booking_code,
            'type' => 'booking.refund_approved',
            'severity' => UserNotification::SEVERITY_SUCCESS,
        ]);

        $promoted = $bookingService->promoteNextInQueue($ownerA, $unitA1, '2026-12-10', '15:00:00');
        $this->assertSame($waitlistBooking->id, $promoted->id);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => null,
            'booking_code' => $waitlistBooking->booking_code,
            'type' => 'waitlist.promoted',
            'severity' => UserNotification::SEVERITY_SUCCESS,
        ]);

        // 8. Owner disapproves promoted booking -> guest notified
        $bookingService->disapproveConfirmedBooking($ownerA, $promoted->fresh(), 'Emergency court maintenance');
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => null,
            'booking_code' => $promoted->booking_code,
            'type' => 'booking.owner_disapproved',
            'severity' => UserNotification::SEVERITY_DANGER,
        ]);

        // Strict multi-tenant isolation: Owner B received ZERO notifications from Business A
        $this->assertSame(0, UserNotification::query()->forUser($ownerB->id)->count());
    }

    public function test_staff_lifecycle_walk_ins_reschedules_and_open_play_trigger_expected_notifications(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'Asia/Manila'));

        $business = Business::factory()->activeSubscription(30)->create([
            'name' => 'Rally Badminton Center',
            'group_sessions_enabled' => true,
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'auto_confirm_bookings' => true,
        ]);
        $court1 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 1', 'rate' => 300]);
        $court2 = BookableUnit::factory()->create(['business_id' => $business->id, 'name' => 'Court 2', 'rate' => 300]);

        $owner = User::factory()->businessOwner($business)->create();

        // 1. Owner creates staff & updates permissions -> Staff receives welcome + permission update notifications
        $userService = app(BusinessUserService::class);
        $staff = $userService->createStaff(
            actor: $owner,
            business: $business,
            name: 'Carlo Frontdesk',
            email: 'carlo@rallybadminton.ph',
            password: 'StrongPassword!123',
            permissions: [
                StaffPermission::ManageWalkIns->value,
                StaffPermission::RescheduleBookings->value,
                StaffPermission::HostOpenPlay->value,
            ],
        );
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $staff->id,
            'type' => 'staff.welcome',
        ]);

        $userService->updateStaffPermissions($owner, $business, $staff, [
            StaffPermission::ManageWalkIns->value,
            StaffPermission::RescheduleBookings->value,
            StaffPermission::HostOpenPlay->value,
            StaffPermission::CheckIn->value,
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $staff->id,
            'type' => 'staff.permissions_updated',
        ]);

        // 2. Staff blocks walk-in slot -> Owner is notified (staff is NOT self-notified)
        $walkInService = app(WalkInBlockerService::class);
        $walkInService->blockSlot($staff->fresh(), $court1, '2026-12-10', '10:00:00', 'Walk-in Group');
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'type' => 'walk_in.blocked',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $staff->id,
            'type' => 'walk_in.blocked',
        ]);

        // 3. Staff reschedules customer booking -> Guest + Owner notified (staff not self-notified)
        $bookingService = app(SlotBookingService::class);
        $booking = $bookingService->bookAvailableSlots(
            business: $business,
            customerName: 'Rico Tan',
            phone: '09175556666',
            requestedSlots: [[
                'bookable_unit_id' => $court1->id,
                'date' => '2026-12-10',
                'start_time' => '14:00:00',
            ]],
            paymentMethod: PaymentMethod::GCash,
        );

        $bookingService->rescheduleBooking(
            booking: $booking,
            targetUnit: $court2,
            targetDate: '2026-12-10',
            targetStartTimes: ['15:00:00'],
            reason: 'Moved to cooler court',
            actor: $staff->fresh(),
        );

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => null,
            'booking_code' => $booking->booking_code,
            'type' => 'booking.owner_rescheduled',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'type' => 'booking.owner_rescheduled',
        ]);

        // 4. Open Play registration -> Owner + HostOpenPlay staff notified; staff without HostOpenPlay NOT notified
        $nonHostStaff = User::factory()->businessStaff($business, [StaffPermission::CheckIn->value])->create();
        $sessionService = app(GroupSessionService::class);
        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court2,
            title: 'Evening Smashes Open Play',
            sessionDate: '2026-12-10',
            startTime: '18:00:00',
            endTime: '20:00:00',
        );

        $sessionService->registerParticipant($session, 'Lia Gomez', '09178887777');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $owner->id,
            'type' => 'group_session.registered',
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $staff->id,
            'type' => 'group_session.registered',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $nonHostStaff->id,
            'type' => 'group_session.registered',
        ]);
    }

    public function test_notification_bell_livewire_actions_and_idor_protection_for_users_and_guests(): void
    {
        $businessA = Business::factory()->activeSubscription(30)->create();
        $businessB = Business::factory()->activeSubscription(30)->create();
        $ownerA = User::factory()->businessOwner($businessA)->create();
        $ownerB = User::factory()->businessOwner($businessB)->create();

        $notificationService = app(NotificationService::class);

        $notifA1 = $notificationService->notifyUser(
            user: $ownerA,
            type: 'booking.created',
            title: 'Owner A Booking 1',
            body: 'First booking for A',
            actionUrl: '/owner?date=2026-12-10',
            severity: UserNotification::SEVERITY_SUCCESS,
            business: $businessA,
        );
        $notifA2 = $notificationService->notifyUser(
            user: $ownerA,
            type: 'booking.cancelled',
            title: 'Owner A Booking 2',
            body: 'Second booking for A',
            actionUrl: '/owner',
            severity: UserNotification::SEVERITY_WARNING,
            business: $businessA,
        );
        $notifB1 = $notificationService->notifyUser(
            user: $ownerB,
            type: 'booking.created',
            title: 'Owner B Secret Alert',
            body: 'Private to B',
            actionUrl: '/owner',
            severity: UserNotification::SEVERITY_INFO,
            business: $businessB,
        );

        // Owner A sees ONLY their 2 notifications and cannot see Owner B's
        $this->actingAs($ownerA);
        Livewire::test(NotificationBell::class)
            ->assertSee('Owner A Booking 1')
            ->assertSee('Owner A Booking 2')
            ->assertDontSee('Owner B Secret Alert')
            // IDOR attempt: Owner A cannot mark Owner B's notification as read
            ->call('markAsRead', $notifB1->id)
            // Legitimate mark single read
            ->call('markAsRead', $notifA1->id)
            ->call('setFilter', 'unread')
            ->assertDontSee('Owner A Booking 1')
            ->assertSee('Owner A Booking 2')
            // Click openNotification marks read and redirects to internal path
            ->call('openNotification', $notifA2->id)
            ->assertRedirect('/owner');

        $this->assertNotNull($notifA1->fresh()->read_at);
        $this->assertNotNull($notifA2->fresh()->read_at);
        $this->assertNull($notifB1->fresh()->read_at);

        // Clear read removes only Owner A's read notifications, leaving Owner B untouched
        Livewire::test(NotificationBell::class)
            ->call('clearRead');

        $this->assertDatabaseMissing('user_notifications', ['id' => $notifA1->id]);
        $this->assertDatabaseMissing('user_notifications', ['id' => $notifA2->id]);
        $this->assertDatabaseHas('user_notifications', ['id' => $notifB1->id]);

        // Public guest scoped strictly to session-tracked booking codes
        auth()->logout();

        $guestNotifOwn = $notificationService->notifyGuestBooking(
            bookingCode: 'RL-20261210-AAA111',
            business: $businessA,
            type: 'payment.approved',
            title: 'Your Payment Was Approved',
            body: 'Ready to scan!',
            severity: UserNotification::SEVERITY_SUCCESS,
        );
        $guestNotifOther = $notificationService->notifyGuestBooking(
            bookingCode: 'RL-20261210-BBB222',
            business: $businessA,
            type: 'payment.approved',
            title: 'Other Guest Private Alert',
            body: 'Must not be visible',
            severity: UserNotification::SEVERITY_SUCCESS,
        );

        NotificationService::trackGuestBookingCode('RL-20261210-AAA111');

        Livewire::test(NotificationBell::class)
            ->assertSee('Your Payment Was Approved')
            ->assertDontSee('Other Guest Private Alert')
            ->assertDontSee('Owner B Secret Alert')
            // IDOR attempt against another guest's notification and an authenticated user's notification
            ->call('markAsRead', $guestNotifOther->id)
            ->call('markAsRead', $notifB1->id)
            // Opening own guest notification marks it read and redirects to booking pass
            ->call('openNotification', $guestNotifOwn->id)
            ->assertRedirect('/bookings/RL-20261210-AAA111');

        $this->assertNotNull($guestNotifOwn->fresh()->read_at);
        $this->assertNull($guestNotifOther->fresh()->read_at);
        $this->assertNull($notifB1->fresh()->read_at);
    }
}
