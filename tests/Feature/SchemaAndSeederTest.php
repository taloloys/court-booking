<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\User;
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
        $business = Business::factory()->create();
        $unit = BookableUnit::factory()->for($business)->create(['name' => 'Court 1']);
        $date = now()->addDay()->toDateString();
        $lockKey = BookingSlot::makeActiveLockKey($unit->id, $date, '17:00:00');

        $primaryBooking = Booking::factory()->for($business)->create([
            'status' => BookingStatus::Confirmed,
        ]);

        BookingSlot::factory()->for($primaryBooking)->for($unit)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => $lockKey,
        ]);

        $waitlist1 = Booking::factory()->for($business)->waitlisted(1)->create();
        $waitlist2 = Booking::factory()->for($business)->waitlisted(2)->create();

        BookingSlot::factory()->for($waitlist1)->for($unit)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => null,
        ]);

        BookingSlot::factory()->for($waitlist2)->for($unit)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => null,
        ]);

        $this->assertSame(3, BookingSlot::query()->where('bookable_unit_id', $unit->id)->count());

        $conflictingBooking = Booking::factory()->for($business)->create([
            'status' => BookingStatus::Confirmed,
        ]);

        $this->expectException(QueryException::class);

        BookingSlot::factory()->for($conflictingBooking)->for($unit)->create([
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '18:00:00',
            'active_lock_key' => $lockKey,
        ]);
    }

    public function test_payment_reference_number_is_unique_per_business(): void
    {
        $bizA = Business::factory()->create();
        $bizB = Business::factory()->create();

        Booking::factory()->for($bizA)->create([
            'payment_method' => PaymentMethod::GCash,
            'payment_reference_number' => 'GCASH-998877',
        ]);

        // Same reference at a different business is allowed
        Booking::factory()->for($bizB)->create([
            'payment_method' => PaymentMethod::GCash,
            'payment_reference_number' => 'GCASH-998877',
        ]);

        $this->expectException(QueryException::class);

        // Duplicate reference within the same business is rejected at DB level
        Booking::factory()->for($bizA)->create([
            'payment_method' => PaymentMethod::GCash,
            'payment_reference_number' => 'GCASH-998877',
        ]);
    }

    public function test_pilot_seeder_creates_multi_industry_businesses_units_and_role_accounts_idempotently(): void
    {
        config()->set('rally.seed.super_admin_password', 'TestAdminPass!2026');
        config()->set('rally.seed.pilot_owner_password', 'TestOwnerPass!2026');

        $this->seed(PilotSeeder::class);
        $this->seed(PilotSeeder::class);

        $this->assertDatabaseCount('businesses', 4);
        $this->assertDatabaseCount('bookable_units', 9);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('group_sessions', 1);

        $sports = Business::query()->with('businessCategory')->where('slug', 'ormoc-pickleball-hub')->firstOrFail();
        $salon = Business::query()->with('businessCategory')->where('slug', 'atelier-glow-salon-spa')->firstOrFail();
        $clinic = Business::query()->with('businessCategory')->where('slug', 'clearview-dental-wellness')->firstOrFail();
        $studio = Business::query()->with('businessCategory')->where('slug', 'pulse-sound-photo-studio')->firstOrFail();

        $this->assertSame('sports_court', $sports->categorySlug());
        $this->assertSame('salon_spa', $salon->categorySlug());
        $this->assertSame('clinic', $clinic->categorySlug());
        $this->assertSame('studio', $studio->categorySlug());

        $admin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $this->assertNull($admin->business_id);

        $salonOwner = User::query()->where('email', 'owner@atelierglow.ph')->firstOrFail();
        $this->assertSame(UserRole::BusinessOwner, $salonOwner->role);
        $this->assertSame($salon->id, $salonOwner->business_id);
    }

    public function test_pilot_seeder_fails_when_initial_passwords_are_missing(): void
    {
        config()->set('rally.seed.super_admin_password', '');
        config()->set('rally.seed.pilot_owner_password', 'TestOwnerPass!2026');

        $this->expectException(RuntimeException::class);

        $this->seed(PilotSeeder::class);
    }
}
