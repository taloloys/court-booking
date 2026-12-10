<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\BusinessStatus;
use App\Enums\GroupSessionStatus;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationStatus;
use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessPromo;
use App\Models\GroupSession;
use App\Models\GroupSessionRegistration;
use App\Models\SubscriptionPayment;
use App\Models\User;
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

        BusinessCategorySeeder::seedBaselineRows();
        $categoryIds = BusinessCategory::query()->pluck('id', 'slug')->all();

        // 1. Sports Court Pilot
        $pickleHub = Business::query()->updateOrCreate(
            ['slug' => 'ormoc-pickleball-hub'],
            [
                'name' => 'Ormoc Pickleball Hub',
                'business_category_id' => $categoryIds['sports_court'],
                'unit_label' => 'Court',
                'session_label' => 'Open Play',
                'group_sessions_enabled' => true,
                'address' => 'Real St., Ormoc City, Leyte',
                'lat' => 11.0063900,
                'lng' => 124.6075000,
                'contact_phone' => '09178001122',
                'description' => 'Rain-or-shine indoor sports court facility with tournament-grade Taraflex surfaces, instant slot booking, and Friday night open-play paddle queues.',
                'rules' => "Maximum 2 active/waitlisted hours per mobile number per day.\nArrive 10 minutes before your slot and present your Digital QR Pass at the front desk.\nUnclaimed bookings 15 minutes past start time may be marked No-Show.",
                'operating_open_time' => '06:00:00',
                'operating_close_time' => '22:00:00',
                'max_daily_hours_per_customer' => 2,
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Active,
                'trial_ends_at' => now()->subDays(5),
                'subscription_ends_at' => now()->addDays(25),
                'is_manually_suspended' => false,
                'gcash_account_name' => 'Ormoc Pickleball Hub',
                'gcash_account_number' => '09178001122',
                'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
                'auto_confirm_bookings' => true,
                'payment_hold_minutes' => 15,
            ],
        );

        $court1 = null;
        foreach (['Court 1', 'Court 2'] as $index => $courtName) {
            $unit = BookableUnit::query()->updateOrCreate(
                ['business_id' => $pickleHub->id, 'name' => $courtName],
                [
                    'description' => 'Indoor Taraflex Pro · Climate Controlled',
                    'rate' => 300.00,
                    'slot_duration_minutes' => 60,
                    'capacity' => 4,
                    'metadata' => ['environment' => 'Indoor', 'surface' => 'Taraflex Pro'],
                    'is_active' => true,
                ],
            );
            if ($index === 0) {
                $court1 = $unit;
            }
        }

        BusinessPromo::query()->updateOrCreate(
            ['business_id' => $pickleHub->id, 'title' => '3+1 Hours Barkada Court Promo + Free Water'],
            [
                'badge_text' => '3+1 HRS + FREE WATER',
                'description' => 'Book 3 hours with your group and enjoy 1 bonus off-peak hour plus complimentary cold drinking water at the front desk.',
                'is_active' => true,
            ],
        );

        if ($court1 !== null) {
            $sessionDate = now('Asia/Manila')->addDay()->toDateString();

            $blockBooking = Booking::query()->updateOrCreate(
                ['booking_code' => 'OP-PILOT-FRIDAY'],
                [
                    'business_id' => $pickleHub->id,
                    'customer_name' => 'Friday Night Open Play Stack',
                    'phone' => 'OPEN-PLAY',
                    'booking_type' => BookingType::GroupSession,
                    'status' => BookingStatus::Confirmed,
                    'payment_method' => PaymentMethod::OnSite,
                    'total_amount' => 0,
                ],
            );

            foreach (['18:00:00' => '19:00:00', '19:00:00' => '20:00:00', '20:00:00' => '21:00:00', '21:00:00' => '22:00:00'] as $slotStart => $slotEnd) {
                $lockKey = BookingSlot::makeActiveLockKey($court1->id, $sessionDate, $slotStart);
                BookingSlot::query()->updateOrCreate(
                    ['booking_id' => $blockBooking->id, 'bookable_unit_id' => $court1->id, 'start_time' => $slotStart],
                    [
                        'date' => $sessionDate,
                        'end_time' => $slotEnd,
                        'unit_rate' => 0,
                        'active_lock_key' => $lockKey,
                    ],
                );
            }

            $openPlay = GroupSession::query()->updateOrCreate(
                ['slug' => 'friday-night-pickleball'],
                [
                    'business_id' => $pickleHub->id,
                    'bookable_unit_id' => $court1->id,
                    'block_booking_id' => $blockBooking->id,
                    'title' => 'Friday Night Open Play Stack',
                    'session_date' => $sessionDate,
                    'start_time' => '18:00:00',
                    'end_time' => '22:00:00',
                    'max_participants' => 16,
                    'batch_size' => 4,
                    'rate_per_participant' => 150.00,
                    'status' => GroupSessionStatus::InProgress,
                    'current_round_started_at' => now()->subMinutes(8),
                ],
            );

            $demoPlayers = [
                ['queue' => 1, 'name' => 'Camille Mendoza', 'phone' => '09171000001', 'status' => RegistrationStatus::Active, 'order' => 1, 'games' => 1, 'skill' => 'intermediate'],
                ['queue' => 2, 'name' => 'Rico Villanueva', 'phone' => '09171000002', 'status' => RegistrationStatus::Active, 'order' => 2, 'games' => 1, 'skill' => 'intermediate'],
                ['queue' => 3, 'name' => 'Tricia Aquino', 'phone' => '09171000003', 'status' => RegistrationStatus::Active, 'order' => 3, 'games' => 1, 'skill' => 'all_levels'],
                ['queue' => 4, 'name' => 'Miguel Tan', 'phone' => '09171000004', 'status' => RegistrationStatus::Active, 'order' => 4, 'games' => 1, 'skill' => 'advanced'],
                ['queue' => 5, 'name' => 'Jules Castillo', 'phone' => '09171000005', 'status' => RegistrationStatus::CheckedIn, 'order' => 5, 'games' => 0, 'skill' => 'intermediate'],
                ['queue' => 6, 'name' => 'Nadine Ramos', 'phone' => '09171000006', 'status' => RegistrationStatus::CheckedIn, 'order' => 6, 'games' => 0, 'skill' => 'beginner'],
                ['queue' => 7, 'name' => 'Gelo Ocampo', 'phone' => '09171000007', 'status' => RegistrationStatus::Registered, 'order' => null, 'games' => 0, 'skill' => 'all_levels'],
                ['queue' => 8, 'name' => 'Katrina Uy', 'phone' => '09171000008', 'status' => RegistrationStatus::Registered, 'order' => null, 'games' => 0, 'skill' => 'beginner'],
            ];

            foreach ($demoPlayers as $player) {
                GroupSessionRegistration::query()->updateOrCreate(
                    ['group_session_id' => $openPlay->id, 'queue_number' => $player['queue']],
                    [
                        'participant_name' => $player['name'],
                        'contact' => $player['phone'],
                        'rotation_order' => $player['order'],
                        'games_played' => $player['games'],
                        'skill_level' => $player['skill'],
                        'status' => $player['status'],
                    ],
                );
            }
        }

        // 2. Salon & Spa Pilot (Manual GCash/Maya QR Verification Mode)
        $atelierGlow = Business::query()->updateOrCreate(
            ['slug' => 'atelier-glow-salon-spa'],
            [
                'name' => 'Atelier Glow Salon & Spa',
                'business_category_id' => $categoryIds['salon_spa'],
                'unit_label' => 'Chair',
                'session_label' => 'Walk-In Queue',
                'group_sessions_enabled' => false,
                'address' => 'Bonifacio St., Ormoc City, Leyte',
                'lat' => 11.0074000,
                'lng' => 124.6061000,
                'contact_phone' => '09178005566',
                'description' => 'Boutique hair styling, scalp spa, and nail studio with direct GCash/Maya QR slot holds and zero-waiting chair scheduling.',
                'rules' => "Pay booking deposit via GCash or Maya QR within 15 minutes to lock your chair.\nEnter your exact reference number on your booking pass.\nPlease arrive 10 minutes before your appointment.",
                'operating_open_time' => '09:00:00',
                'operating_close_time' => '20:00:00',
                'max_daily_hours_per_customer' => 2,
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(21),
                'subscription_ends_at' => null,
                'is_manually_suspended' => false,
                'gcash_account_name' => 'Atelier Glow Studio OPC',
                'gcash_account_number' => '09178005566',
                'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
                'auto_confirm_bookings' => false,
                'payment_hold_minutes' => 15,
            ],
        );

        foreach ([
            ['name' => 'Styling Chair 1', 'description' => 'Senior Stylist · Cut, Color & Blowout', 'rate' => 450.00],
            ['name' => 'Styling Chair 2', 'description' => 'Express Cut & Keratin Treatment', 'rate' => 350.00],
            ['name' => 'Private Spa Room', 'description' => 'Aromatherapy Facial & Scalp Therapy', 'rate' => 850.00],
        ] as $unitData) {
            BookableUnit::query()->updateOrCreate(
                ['business_id' => $atelierGlow->id, 'name' => $unitData['name']],
                [
                    'description' => $unitData['description'],
                    'rate' => $unitData['rate'],
                    'slot_duration_minutes' => 60,
                    'capacity' => 1,
                    'metadata' => ['service_tier' => 'Signature'],
                    'is_active' => true,
                ],
            );
        }

        // 3. Clinic & Wellness Pilot
        $clearViewClinic = Business::query()->updateOrCreate(
            ['slug' => 'clearview-dental-wellness'],
            [
                'name' => 'ClearView Dental & Wellness',
                'business_category_id' => $categoryIds['clinic'],
                'unit_label' => 'Room',
                'session_label' => 'Patient Queue',
                'group_sessions_enabled' => false,
                'address' => 'Aviles St., Ormoc City, Leyte',
                'lat' => 11.0089000,
                'lng' => 124.6092000,
                'contact_phone' => '09189007788',
                'description' => 'Modern dental prophylaxis, orthodontic consults, and wellness diagnostics with predictable hourly room reservations and fair waitlist backfills.',
                'rules' => "Arrive 15 minutes early for patient intake.\nPresent your Digital QR Pass at reception.\nCancel at least 2 hours prior so waitlisted patients can take the slot.",
                'operating_open_time' => '08:00:00',
                'operating_close_time' => '18:00:00',
                'max_daily_hours_per_customer' => 2,
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Active,
                'trial_ends_at' => now()->subDays(12),
                'subscription_ends_at' => now()->addDays(18),
                'is_manually_suspended' => false,
                'gcash_account_name' => 'ClearView Clinic',
                'gcash_account_number' => '09189007788',
                'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
                'auto_confirm_bookings' => true,
                'payment_hold_minutes' => 15,
            ],
        );

        foreach ([
            ['name' => 'Consult Room A', 'description' => 'Dental Prophylaxis & Digital Checkup', 'rate' => 600.00],
            ['name' => 'Consult Room B', 'description' => 'Orthodontic & Cosmetic Suite', 'rate' => 750.00],
        ] as $unitData) {
            BookableUnit::query()->updateOrCreate(
                ['business_id' => $clearViewClinic->id, 'name' => $unitData['name']],
                [
                    'description' => $unitData['description'],
                    'rate' => $unitData['rate'],
                    'slot_duration_minutes' => 60,
                    'capacity' => 1,
                    'metadata' => ['air_filtered' => true],
                    'is_active' => true,
                ],
            );
        }

        // 4. Studio & Creative Pilot (Manual Payment Approval + Group Sessions enabled)
        $pulseStudio = Business::query()->updateOrCreate(
            ['slug' => 'pulse-sound-photo-studio'],
            [
                'name' => 'Pulse Sound & Photo Studio',
                'business_category_id' => $categoryIds['studio'],
                'unit_label' => 'Studio',
                'session_label' => 'Group Session',
                'group_sessions_enabled' => true,
                'address' => 'Lilia Ave., Cogon, Ormoc City, Leyte',
                'lat' => 11.0152000,
                'lng' => 124.6130000,
                'contact_phone' => '09178009900',
                'description' => 'Acoustically treated podcast booth and cyclorama photography studio with direct GCash/Maya booking holds and batch workshop queues.',
                'rules' => "Upload GCash or Maya screenshot + reference number within 20 minutes to confirm your studio hold.\nRespect studio turnaround buffers between sessions.",
                'operating_open_time' => '08:00:00',
                'operating_close_time' => '22:00:00',
                'max_daily_hours_per_customer' => 3,
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(14),
                'subscription_ends_at' => null,
                'is_manually_suspended' => false,
                'gcash_account_name' => 'Pulse Creative Space',
                'gcash_account_number' => '09178009900',
                'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
                'auto_confirm_bookings' => false,
                'payment_hold_minutes' => 20,
            ],
        );

        foreach ([
            ['name' => 'Studio A · Cyclorama', 'description' => 'Full Strobe Lighting & Seamless Backdrop', 'rate' => 950.00],
            ['name' => 'Podcast Booth B', 'description' => '4-Mic Treated Vocal & Video Suite', 'rate' => 550.00],
        ] as $unitData) {
            BookableUnit::query()->updateOrCreate(
                ['business_id' => $pulseStudio->id, 'name' => $unitData['name']],
                [
                    'description' => $unitData['description'],
                    'rate' => $unitData['rate'],
                    'slot_duration_minutes' => 60,
                    'capacity' => 4,
                    'metadata' => ['acoustics' => 'Treated'],
                    'is_active' => true,
                ],
            );
        }

        // Staff Accounts
        $superAdmin = User::query()->updateOrCreate(
            ['email' => (string) config('rally.seed.super_admin_email', 'admin@rally.ph')],
            [
                'name' => 'RALLY Super Admin',
                'password' => $superAdminPassword,
                'role' => UserRole::SuperAdmin,
                'business_id' => null,
                'email_verified_at' => now(),
            ],
        );

        foreach ([
            ['email' => 'owner@ormocpickleballhub.ph', 'name' => 'Ormoc Hub Owner', 'business' => $pickleHub],
            ['email' => 'owner@atelierglow.ph', 'name' => 'Atelier Glow Owner', 'business' => $atelierGlow],
            ['email' => 'owner@clearviewclinic.ph', 'name' => 'ClearView Clinic Owner', 'business' => $clearViewClinic],
            ['email' => 'owner@pulsestudio.ph', 'name' => 'Pulse Studio Owner', 'business' => $pulseStudio],
        ] as $ownerSeed) {
            User::query()->updateOrCreate(
                ['email' => $ownerSeed['email']],
                [
                    'name' => $ownerSeed['name'],
                    'password' => $pilotOwnerPassword,
                    'role' => UserRole::BusinessOwner,
                    'business_id' => $ownerSeed['business']->id,
                    'email_verified_at' => now(),
                ],
            );
        }

        // Sample SaaS Subscription Payment Ledger (Idempotent by reference_number)
        SubscriptionPayment::query()->updateOrCreate(
            ['reference_number' => 'GCASH-PILOT-OPH01'],
            [
                'business_id' => $pickleHub->id,
                'submitted_by_user_id' => $superAdmin->id,
                'reviewed_by_user_id' => $superAdmin->id,
                'amount' => 700.00,
                'days_extended' => 30,
                'payment_channel' => 'GCash',
                'status' => SubscriptionPaymentStatus::Approved,
                'notes' => 'Monthly ₱700 SaaS renewal',
                'paid_at' => now()->subDays(5),
                'reviewed_at' => now()->subDays(5),
            ],
        );

        SubscriptionPayment::query()->updateOrCreate(
            ['reference_number' => 'GOTYME-PILOT-CVD01'],
            [
                'business_id' => $clearViewClinic->id,
                'submitted_by_user_id' => $superAdmin->id,
                'reviewed_by_user_id' => $superAdmin->id,
                'amount' => 700.00,
                'days_extended' => 30,
                'payment_channel' => 'GoTyme',
                'status' => SubscriptionPaymentStatus::Approved,
                'notes' => 'Monthly ₱700 SaaS renewal',
                'paid_at' => now()->subDays(2),
                'reviewed_at' => now()->subDays(2),
            ],
        );

        SubscriptionPayment::query()->updateOrCreate(
            ['reference_number' => 'MARIBANK-PILOT-PLS01'],
            [
                'business_id' => $pulseStudio->id,
                'submitted_by_user_id' => null,
                'reviewed_by_user_id' => null,
                'amount' => 700.00,
                'days_extended' => 30,
                'payment_channel' => 'MariBank',
                'status' => SubscriptionPaymentStatus::Pending,
                'notes' => 'Early conversion from 30-day trial',
                'paid_at' => now()->subHours(3),
                'reviewed_at' => null,
            ],
        );
    }
}
