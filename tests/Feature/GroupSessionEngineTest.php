<?php

namespace Tests\Feature;

use App\Enums\GroupSessionStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Livewire\Owner\OwnerSessionConsole;
use App\Livewire\Owner\OwnerSessions;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Owner\OwnerStaff;
use App\Livewire\Public\GroupSessionBoard;
use App\Models\BookableUnit;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\GroupSessionRegistration;
use App\Models\User;
use App\Services\BusinessAdminService;
use App\Services\GroupSessionService;
use App\Services\SlotBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GroupSessionEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_open_play_session_locks_court_hours_and_cancelling_releases_them(): void
    {
        $business = Business::factory()->sportsCourt()->create(['group_sessions_enabled' => true]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDays(2)->toDateString();

        $sessionService = app(GroupSessionService::class);
        $bookingService = app(SlotBookingService::class);

        $session = $sessionService->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Saturday Open Play',
            sessionDate: $date,
            startTime: '18:00:00',
            endTime: '21:00:00',
            maxParticipants: 16,
            ratePerParticipant: 150.0,
        );

        $this->assertNotNull($session->block_booking_id);
        $this->assertSame(3, BookingSlot::query()->where('booking_id', $session->block_booking_id)->whereNotNull('active_lock_key')->count());

        // Attempting a private hourly booking at 19:00 must fail due to the Open Play lock
        try {
            $bookingService->bookAvailableSlots($business, 'Alex Rivera', '09175551234', [
                ['bookable_unit_id' => $court->id, 'date' => $date, 'start_time' => '19:00:00'],
            ]);
            $this->fail('Expected SlotAlreadyTakenException when booking during an Open Play session.');
        } catch (SlotAlreadyTakenException) {
            // Expected collision
        }

        // Cancel session -> court hours are immediately released
        $cancelled = $sessionService->cancelSession($owner, $session, 'Heavy rain');
        $this->assertSame(GroupSessionStatus::Cancelled, $cancelled->status);
        $this->assertSame(0, BookingSlot::query()->where('booking_id', $session->block_booking_id)->whereNotNull('active_lock_key')->count());

        // Hourly booking now succeeds cleanly
        $booking = $bookingService->bookAvailableSlots($business, 'Alex Rivera', '09175551234', [
            ['bookable_unit_id' => $court->id, 'date' => $date, 'start_time' => '19:00:00'],
        ]);
        $this->assertSame('Alex Rivera', $booking->customer_name);
    }

    public function test_creating_open_play_session_overlapping_existing_booking_is_rejected(): void
    {
        $business = Business::factory()->sportsCourt()->create(['group_sessions_enabled' => true]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDays(2)->toDateString();

        app(SlotBookingService::class)->bookAvailableSlots($business, 'Existing Player', '09178889999', [
            ['bookable_unit_id' => $court->id, 'date' => $date, 'start_time' => '19:00:00'],
        ]);

        $this->expectException(SlotAlreadyTakenException::class);

        app(GroupSessionService::class)->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Conflicting Open Play',
            sessionDate: $date,
            startTime: '18:00:00',
            endTime: '21:00:00',
        );
    }

    public function test_public_guest_join_enforces_capacity_overflow_waitlist_duplicate_phone_and_leave(): void
    {
        $business = Business::factory()->sportsCourt()->create(['group_sessions_enabled' => true]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDays(2)->toDateString();

        $session = app(GroupSessionService::class)->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Capped 2-Spot Test',
            sessionDate: $date,
            startTime: '18:00:00',
            endTime: '20:00:00',
            maxParticipants: 2,
            ratePerParticipant: 150.0,
        );

        // Spot #1 via public Livewire board
        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('participantName', 'Player One')
            ->set('contact', '09171110001')
            ->set('skillLevel', 'intermediate')
            ->call('submitRegistration')
            ->assertSee('Your Spot: Player One')
            ->assertSee('#1');

        // Duplicate phone rejected
        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('participantName', 'Player One Clone')
            ->set('contact', '09171110001')
            ->call('submitRegistration')
            ->assertSee('already registered');

        // Spot #2 fills session -> status flips to Full
        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('participantName', 'Player Two')
            ->set('contact', '09171110002')
            ->call('submitRegistration');

        $this->assertSame(GroupSessionStatus::Full, $session->fresh()->status);

        // Spot #3 goes into overflow waitlist
        Livewire::test(GroupSessionBoard::class, ['session' => $session])
            ->call('openJoinModal')
            ->set('participantName', 'Waitlist Player')
            ->set('contact', '09171110003')
            ->call('submitRegistration')
            ->assertSee('Added to session waitlist as #3');

        $waitlisted = GroupSessionRegistration::query()->where('queue_number', 3)->firstOrFail();
        $this->assertSame(RegistrationStatus::Waitlist, $waitlisted->status);

        // Owner removes Player #1, then promotes Waitlist #3 -> Registered
        $player1 = GroupSessionRegistration::query()->where('queue_number', 1)->firstOrFail();
        $sessionService = app(GroupSessionService::class);
        $sessionService->cancelRegistration($player1, $owner, 'No show');
        $this->assertSame(GroupSessionStatus::Open, $session->fresh()->status);

        $promoted = $sessionService->promoteNextWaitlisted($owner, $session);
        $this->assertSame($waitlisted->id, $promoted->id);
        $this->assertSame(RegistrationStatus::Registered, $promoted->status);
        $this->assertSame(GroupSessionStatus::Full, $session->fresh()->status);
    }

    public function test_owner_check_in_and_paddle_stack_rotation_cycles_four_players_fairly(): void
    {
        $business = Business::factory()->sportsCourt()->create(['group_sessions_enabled' => true]);
        $court = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $owner = User::factory()->businessOwner($business)->create();
        $date = now('Asia/Manila')->addDays(2)->toDateString();

        $service = app(GroupSessionService::class);
        $session = $service->createSession(
            actor: $owner,
            business: $business,
            unit: $court,
            title: 'Paddle Stack Rotation Test',
            sessionDate: $date,
            startTime: '18:00:00',
            endTime: '21:00:00',
            maxParticipants: 16,
            ratePerParticipant: 150.0,
            batchSize: 4,
        );

        // Register and check in 6 players (#1..#6)
        for ($i = 1; $i <= 6; $i++) {
            $reg = $service->registerParticipant($session, "Player {$i}", "0917000000{$i}");
            $service->checkInParticipant($owner, $reg);
        }

        // Round 1: #1, #2, #3, #4 go Active on court; #5, #6 are On Deck
        $service->rotateNextBatch($owner, $session);
        $board1 = $service->getBoardState($session->fresh());

        $this->assertSame(GroupSessionStatus::InProgress, $session->fresh()->status);
        $this->assertSame([1, 2, 3, 4], $board1['onCourt']->pluck('queue_number')->all());
        $this->assertSame([5, 6], $board1['onDeck']->pluck('queue_number')->all());

        // Round 2: #1..#4 finish (+1 game played, sent to tail); #5, #6 + #1, #2 go on court; #3, #4 are On Deck
        $service->rotateNextBatch($owner, $session);
        $board2 = $service->getBoardState($session->fresh());

        $this->assertSame([5, 6, 1, 2], $board2['onCourt']->pluck('queue_number')->all());
        $this->assertSame([3, 4], $board2['onDeck']->pluck('queue_number')->all());
        $this->assertSame(1, GroupSessionRegistration::query()->where('group_session_id', $session->id)->where('queue_number', 1)->value('games_played'));
        $this->assertSame(0, GroupSessionRegistration::query()->where('group_session_id', $session->id)->where('queue_number', 5)->value('games_played'));
    }

    public function test_owner_sessions_console_enforces_multi_tenant_isolation_and_subscription_gate(): void
    {
        $bizA = Business::factory()->sportsCourt()->create(['group_sessions_enabled' => true]);
        $courtA = BookableUnit::factory()->for($bizA)->create(['name' => 'Court A']);
        $ownerA = User::factory()->businessOwner($bizA)->create();

        $bizB = Business::factory()->sportsCourt()->create(['group_sessions_enabled' => true]);
        $ownerB = User::factory()->businessOwner($bizB)->create();

        $date = now('Asia/Manila')->addDays(2)->toDateString();
        $sessionA = app(GroupSessionService::class)->createSession(
            actor: $ownerA,
            business: $bizA,
            unit: $courtA,
            title: 'Biz A Open Play',
            sessionDate: $date,
            startTime: '18:00:00',
            endTime: '20:00:00',
        );

        // Owner A can access /owner/sessions and /owner/sessions/{session}
        $this->actingAs($ownerA)
            ->get(route('owner.sessions'))
            ->assertOk()
            ->assertSee('Biz A Open Play');

        $this->actingAs($ownerA)
            ->get(route('owner.sessions.show', ['session' => $sessionA->id]))
            ->assertOk()
            ->assertSee('Biz A Open Play');

        // Owner B is strictly blocked (403) from Owner A's session console
        $this->actingAs($ownerB)
            ->get(route('owner.sessions.show', ['session' => $sessionA->id]))
            ->assertForbidden();

        // Owner A can add a walk-in player and rotate via Livewire console
        Livewire::actingAs($ownerA)
            ->test(OwnerSessionConsole::class, ['session' => $sessionA])
            ->set('walkInName', 'Walk-In Ace')
            ->set('walkInPhone', '09175559001')
            ->set('walkInAutoCheckIn', true)
            ->call('addWalkInPlayer')
            ->call('rotateNextBatch')
            ->assertSee('Walk-In Ace')
            ->assertSee('On Court Now (1)');

        // OwnerSessions component can create a new session cleanly
        $nextDate = now('Asia/Manila')->addDays(3)->toDateString();
        Livewire::actingAs($ownerA)
            ->test(OwnerSessions::class)
            ->set('bookableUnitId', $courtA->id)
            ->set('title', 'Sunday Smash Open Play')
            ->set('sessionDate', $nextDate)
            ->set('startTime', '17:00:00')
            ->set('endTime', '19:00:00')
            ->call('createSession')
            ->assertRedirect();

        $this->assertDatabaseHas('group_sessions', [
            'business_id' => $bizA->id,
            'title' => 'Sunday Smash Open Play',
        ]);

        // Suspended business blocks /owner/sessions and public joins
        $bizA->update(['is_manually_suspended' => true]);

        $this->actingAs($ownerA->fresh())
            ->get(route('owner.sessions'))
            ->assertRedirect(route('owner.billing-locked'));

        $this->expectException(InvalidBookingStateException::class);
        app(GroupSessionService::class)->registerParticipant($sessionA->fresh(), 'Paused Guest', '09175559999');
    }

    public function test_open_play_is_restricted_to_sports_court_businesses_across_owner_portal_settings_staff_and_service(): void
    {
        $boarding = Business::factory()->category('pension_house')->create([
            'name' => 'Ramas Boarding House',
            'session_label' => 'Group Check-In',
            'group_sessions_enabled' => false,
        ]);
        $room = BookableUnit::factory()->for($boarding)->create(['name' => 'Room 101', 'rate' => 3000]);
        $boardingOwner = User::factory()->businessOwner($boarding)->create();

        $courtBiz = Business::factory()->sportsCourt()->create([
            'name' => 'Alegria Pickleball Club',
            'session_label' => 'Open Play',
            'group_sessions_enabled' => true,
        ]);
        $courtOwner = User::factory()->businessOwner($courtBiz)->create();

        // Non-court owner does NOT see Group Check-In / Open Play nav link and gets 403 on /owner/sessions
        $this->actingAs($boardingOwner)
            ->get(route('owner.agenda'))
            ->assertOk()
            ->assertDontSee(route('owner.sessions'));

        $this->actingAs($boardingOwner)
            ->get(route('owner.sessions'))
            ->assertForbidden();

        // OwnerSettings hides Open Play toggle and refuses to flip group_sessions_enabled to true
        Livewire::actingAs($boardingOwner)
            ->test(OwnerSettings::class)
            ->assertDontSee('Enable Open Play / Drop-In Sessions Module')
            ->set('groupSessionsEnabled', true)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertFalse($boarding->fresh()->group_sessions_enabled);

        // OwnerStaff hides Host Open Play Rotations permission for non-court businesses
        Livewire::actingAs($boardingOwner)
            ->test(OwnerStaff::class)
            ->call('openCreateModal')
            ->assertDontSee('Host Open Play Rotations');

        // Super Admin update cannot force group_sessions_enabled = true on a non-court business
        $admin = User::factory()->superAdmin()->create();
        app(BusinessAdminService::class)->updateBusiness($admin, $boarding, [
            'group_sessions_enabled' => true,
        ]);
        $this->assertFalse($boarding->fresh()->group_sessions_enabled);

        // Court owner still sees the Open Play link and accesses /owner/sessions normally
        $this->actingAs($courtOwner)
            ->get(route('owner.agenda'))
            ->assertOk()
            ->assertSee(route('owner.sessions'));

        $this->actingAs($courtOwner)
            ->get(route('owner.sessions'))
            ->assertOk();

        // Service-level guard blocks creating a session for a non-court business
        $this->expectException(InvalidSlotRequestException::class);
        app(GroupSessionService::class)->createSession(
            actor: $boardingOwner,
            business: $boarding,
            unit: $room,
            title: 'Invalid Boarding Session',
            sessionDate: now('Asia/Manila')->addDay()->toDateString(),
            startTime: '18:00:00',
            endTime: '20:00:00',
        );
    }
}
