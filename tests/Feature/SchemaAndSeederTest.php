<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\CourtEnvironment;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\PilotSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_slots_enforce_single_active_lock_while_allowing_multiple_waitlisted_rows(): void
    {
        $venue = Venue::factory()->create();
        $court = Court::factory()->for($venue)->indoor()->create(['name' => 'Court 1']);
        $date = now()->addDay()->toDateString();
        $lockKey = BookingSlot::makeActiveLockKey($court->id, $date, '17:00:00');

        $primaryBooking = Booking::factory()->for($venue)->create([
            'status' => BookingStatus::Confirmed,
        ]);

        BookingSlot::factory()->for($primaryBooking)->for($court)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => $lockKey,
        ]);

        // Multiple waitlisted bookings for the same coordinate with NULL active_lock_key are allowed
        $waitlist1 = Booking::factory()->for($venue)->waitlisted(1)->create();
        $waitlist2 = Booking::factory()->for($venue)->waitlisted(2)->create();

        BookingSlot::factory()->for($waitlist1)->for($court)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => null,
        ]);

        BookingSlot::factory()->for($waitlist2)->for($court)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => null,
        ]);

        $this->assertSame(3, BookingSlot::query()->where('court_id', $court->id)->count());

        // Attempting a second active lock on the exact same slot MUST fail at the DB constraint level
        $conflictingBooking = Booking::factory()->for($venue)->create([
            'status' => BookingStatus::Confirmed,
        ]);

        $this->expectException(QueryException::class);

        BookingSlot::factory()->for($conflictingBooking)->for($court)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => $lockKey,
        ]);
    }

    public function test_pilot_seeder_creates_ormoc_venues_courts_and_role_accounts_idempotently(): void
    {
        config()->set('rally.seed.super_admin_password', 'TestAdminPass!2026');
        config()->set('rally.seed.pilot_owner_password', 'TestOwnerPass!2026');

        $this->seed(PilotSeeder::class);
        $this->seed(PilotSeeder::class); // idempotent second run

        $this->assertDatabaseCount('venues', 2);
        $this->assertDatabaseCount('courts', 4);
        $this->assertDatabaseCount('users', 3);

        $ormocHub = Venue::query()->where('slug', 'ormoc-pickleball-hub')->firstOrFail();
        $uptownYard = Venue::query()->where('slug', 'uptown-pickle-yard-ormoc')->firstOrFail();

        $this->assertSame(2, $ormocHub->courts()->count());
        $this->assertTrue($ormocHub->courts->every(fn (Court $c) => $c->environment === CourtEnvironment::Indoor));

        $this->assertSame(2, $uptownYard->courts()->count());
        $this->assertTrue($uptownYard->courts->every(fn (Court $c) => $c->environment === CourtEnvironment::Outdoor));

        $admin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $this->assertNull($admin->venue_id);

        $ormocOwner = User::query()->where('email', 'owner@ormocpickleballhub.ph')->firstOrFail();
        $this->assertSame(UserRole::CourtOwner, $ormocOwner->role);
        $this->assertSame($ormocHub->id, $ormocOwner->venue_id);

        $uptownOwner = User::query()->where('email', 'owner@uptownpickleyard.ph')->firstOrFail();
        $this->assertSame(UserRole::CourtOwner, $uptownOwner->role);
        $this->assertSame($uptownYard->id, $uptownOwner->venue_id);
    }

    public function test_pilot_seeder_fails_when_initial_passwords_are_missing(): void
    {
        config()->set('rally.seed.super_admin_password', '');
        config()->set('rally.seed.pilot_owner_password', 'TestOwnerPass!2026');

        $this->expectException(RuntimeException::class);

        $this->seed(PilotSeeder::class);
    }
}
