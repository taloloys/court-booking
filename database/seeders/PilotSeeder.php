<?php

namespace Database\Seeders;

use App\Enums\CourtEnvironment;
use App\Enums\UserRole;
use App\Enums\VenueStatus;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use RuntimeException;

class PilotSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminPassword = config('rally.seed.super_admin_password');
        $pilotOwnerPassword = config('rally.seed.pilot_owner_password');

        if (! is_string($superAdminPassword) || trim($superAdminPassword) === '') {
            throw new RuntimeException('SUPER_ADMIN_INITIAL_PASSWORD must be configured before running PilotSeeder.');
        }

        if (! is_string($pilotOwnerPassword) || trim($pilotOwnerPassword) === '') {
            throw new RuntimeException('PILOT_OWNER_INITIAL_PASSWORD must be configured before running PilotSeeder.');
        }

        $ormocHub = Venue::query()->updateOrCreate(
            ['slug' => 'ormoc-pickleball-hub'],
            [
                'name' => 'Ormoc Pickleball Hub',
                'address' => 'Real St., Ormoc City, Leyte',
                'lat' => 11.0063900,
                'lng' => 124.6075000,
                'contact_phone' => '09178001122',
                'description' => 'Rain-or-shine indoor pickleball hub in Ormoc City with high ceilings, tournament-grade Taraflex surfaces, instant slot booking, and Friday night open-play paddle queues.',
                'rules' => "Maximum 2 active/waitlisted hours per mobile number per day.\nArrive 10 minutes before your slot and present your Digital QR Pass at the front desk.\nUnclaimed bookings 15 minutes past start time may be marked No-Show and promoted to the waitlist queue.",
                'operating_open_time' => '06:00:00',
                'operating_close_time' => '22:00:00',
                'max_daily_hours_per_player' => 2,
                'status' => VenueStatus::Active,
            ],
        );

        foreach (['Court 1', 'Court 2'] as $courtName) {
            Court::query()->updateOrCreate(
                ['venue_id' => $ormocHub->id, 'name' => $courtName],
                [
                    'environment' => CourtEnvironment::Indoor,
                    'surface' => 'Taraflex Pro',
                    'is_active' => true,
                ],
            );
        }

        $uptownYard = Venue::query()->updateOrCreate(
            ['slug' => 'uptown-pickle-yard-ormoc'],
            [
                'name' => 'Uptown Pickle Yard Ormoc',
                'address' => 'Brgy. Cogon Combado, Ormoc City, Leyte',
                'lat' => 11.0191200,
                'lng' => 124.6143800,
                'contact_phone' => '09178003344',
                'description' => 'Community outdoor pickleball yard in uptown Ormoc featuring cushioned pro-grade acrylic hard courts, stadium LED lighting, open-play nights, and fair per-slot waitlists.',
                'rules' => "Maximum 2 active/waitlisted hours per mobile number per day.\nNon-marking court shoes required on acrylic surfaces.\nUnclaimed bookings 15 minutes past start time may be marked No-Show and promoted to the waitlist queue.",
                'operating_open_time' => '06:00:00',
                'operating_close_time' => '22:00:00',
                'max_daily_hours_per_player' => 2,
                'status' => VenueStatus::Active,
            ],
        );

        foreach (['Court 1', 'Court 2'] as $courtName) {
            Court::query()->updateOrCreate(
                ['venue_id' => $uptownYard->id, 'name' => $courtName],
                [
                    'environment' => CourtEnvironment::Outdoor,
                    'surface' => 'Acrylic Pro',
                    'is_active' => true,
                ],
            );
        }

        User::query()->updateOrCreate(
            ['email' => (string) config('rally.seed.super_admin_email', 'admin@rally.ph')],
            [
                'name' => 'RALLY Super Admin',
                'password' => $superAdminPassword,
                'role' => UserRole::SuperAdmin,
                'venue_id' => null,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'owner@ormocpickleballhub.ph'],
            [
                'name' => 'Ormoc Hub Court Owner',
                'password' => $pilotOwnerPassword,
                'role' => UserRole::CourtOwner,
                'venue_id' => $ormocHub->id,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'owner@uptownpickleyard.ph'],
            [
                'name' => 'Uptown Yard Court Owner',
                'password' => $pilotOwnerPassword,
                'role' => UserRole::CourtOwner,
                'venue_id' => $uptownYard->id,
                'email_verified_at' => now(),
            ],
        );
    }
}
