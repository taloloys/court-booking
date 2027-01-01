<?php

namespace Database\Seeders;

use App\Enums\BusinessStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminAndOwnerSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminPassword = config('myres.seed.super_admin_password');
        $pilotOwnerPassword = config('myres.seed.pilot_owner_password');

        if (! is_string($superAdminPassword) || trim($superAdminPassword) === '') {
            throw new RuntimeException('SUPER_ADMIN_INITIAL_PASSWORD must be configured before running AdminAndOwnerSeeder.');
        }

        if (! is_string($pilotOwnerPassword) || trim($pilotOwnerPassword) === '') {
            throw new RuntimeException('PILOT_OWNER_INITIAL_PASSWORD must be configured before running AdminAndOwnerSeeder.');
        }

        BusinessCategorySeeder::seedBaselineRows();

        User::query()->updateOrCreate(
            ['email' => (string) config('myres.seed.super_admin_email', 'admin@myreservation.space')],
            [
                'name' => 'Platform Super Admin',
                'password' => $superAdminPassword,
                'role' => UserRole::SuperAdmin,
                'business_id' => null,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $business = Business::query()->orderBy('id')->first();
        if ($business === null) {
            $categoryId = BusinessCategory::query()->where('slug', 'sports_court')->value('id')
                ?? BusinessCategory::query()->value('id');

            $business = Business::query()->create([
                'name' => 'Ormoc Pickleball Hub',
                'slug' => 'ormoc-pickleball-hub',
                'business_category_id' => $categoryId,
                'unit_label' => 'Court',
                'session_label' => 'Open Play',
                'group_sessions_enabled' => true,
                'address' => 'Real St., Ormoc City, Leyte',
                'contact_phone' => '09178001122',
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Active,
                'subscription_ends_at' => now()->addDays(30),
            ]);
        }

        User::query()->updateOrCreate(
            ['email' => 'owner@ormocpickleballhub.ph'],
            [
                'name' => 'Ormoc Hub Owner',
                'password' => $pilotOwnerPassword,
                'role' => UserRole::BusinessOwner,
                'business_id' => $business->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
    }
}
