<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BusinessCategorySeeder extends Seeder
{
    /**
     * Authoritative baseline categories seeded during migration and database seeding.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function baselineDefinitions(): array
    {
        return [
            [
                'name' => 'Sports & Courts',
                'slug' => 'sports_court',
                'summary' => 'Courts · Waitlists · Group sessions',
                'default_unit_label' => 'Court',
                'default_session_label' => 'Open Play',
                'default_group_sessions_enabled' => true,
                'default_booking_modes' => ['per_hour'],
                'search_keywords' => 'pickleball, badminton, tennis, basketball, volleyball, court, sports',
                'sort_order' => 10,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Salon & Spa',
                'slug' => 'salon_spa',
                'summary' => 'Styling chairs · Spa suites · Treatments',
                'default_unit_label' => 'Chair',
                'default_session_label' => 'Walk-In Queue',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_hour'],
                'search_keywords' => 'barber, barbershop, hair, haircut, massage, nails, spa, salon, beauty',
                'sort_order' => 20,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Clinic & Wellness',
                'slug' => 'clinic',
                'summary' => 'Consult rooms · Dental & therapy bays',
                'default_unit_label' => 'Room',
                'default_session_label' => 'Patient Queue',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_hour'],
                'search_keywords' => 'dental, dentist, doctor, medical, therapy, wellness, clinic, consult',
                'sort_order' => 30,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Studio & Creative',
                'slug' => 'studio',
                'summary' => 'Photo, podcast, audio & rehearsal rooms',
                'default_unit_label' => 'Studio',
                'default_session_label' => 'Group Session',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_hour'],
                'search_keywords' => 'photo, photography, podcast, recording, music, dance, rehearsal, studio',
                'sort_order' => 40,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Pension House & Stays',
                'slug' => 'pension_house',
                'summary' => 'Rooms by type · Short-time & overnight stays',
                'default_unit_label' => 'Room',
                'default_session_label' => 'Group Check-In',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['short_time', 'per_day'],
                'search_keywords' => 'pension, hotel, inn, lodge, motel, stay, room, overnight',
                'sort_order' => 50,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Apartment & Boarding House',
                'slug' => 'apartment_boarding',
                'summary' => 'Monthly rooms · Bedspaces · Transient & long-term stays',
                'default_unit_label' => 'Unit',
                'default_session_label' => 'Tenant Check-In',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_month', 'per_day'],
                'search_keywords' => 'apartment, boarding house, bedspace, dorm, dormitory, pad, room for rent, monthly, condo',
                'sort_order' => 110,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Coffee Shop & Tables',
                'slug' => 'coffee_shop',
                'summary' => 'Cafe tables · Booths · Work-friendly seats',
                'default_unit_label' => 'Table',
                'default_session_label' => 'Group Table',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_table_consumable'],
                'search_keywords' => 'coffee, cafe, kape, table, booth, lounge',
                'sort_order' => 60,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Study Hub & Co-Working',
                'slug' => 'study_hub',
                'summary' => 'Study desks · Co-working tables · Pods',
                'default_unit_label' => 'Desk',
                'default_session_label' => 'Study Session',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_table_consumable'],
                'search_keywords' => 'study, coworking, co-working, desk, pod, workspace, review',
                'sort_order' => 70,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Event Spaces & Halls',
                'slug' => 'events',
                'summary' => 'Function halls · Meeting & event venues',
                'default_unit_label' => 'Space',
                'default_session_label' => 'Guest Check-In',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_hour', 'per_day'],
                'search_keywords' => 'event, hall, function, conference, party, meeting, venue',
                'sort_order' => 80,
                'is_active' => true,
                'show_in_showcase' => true,
            ],
            [
                'name' => 'Rentals & Bays',
                'slug' => 'rental',
                'summary' => 'Equipment bays · Vehicles & gear rentals',
                'default_unit_label' => 'Bay',
                'default_session_label' => 'Batch Queue',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_hour'],
                'search_keywords' => 'rental, rent, bay, gear, equipment, garage',
                'sort_order' => 90,
                'is_active' => true,
                'show_in_showcase' => false,
            ],
            [
                'name' => 'Other Services',
                'slug' => 'other',
                'summary' => 'Custom slot- or resource-based bookings',
                'default_unit_label' => 'Slot',
                'default_session_label' => 'Group Session',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => ['per_hour'],
                'search_keywords' => 'service, slot, booking, appointment, other',
                'sort_order' => 100,
                'is_active' => true,
                'show_in_showcase' => false,
            ],
        ];
    }

    public static function seedBaselineRows(): void
    {
        $now = now();
        $hasBookingModesColumn = Schema::hasColumn('business_categories', 'default_booking_modes');

        foreach (self::baselineDefinitions() as $definition) {
            $exists = DB::table('business_categories')
                ->where('slug', $definition['slug'])
                ->exists();

            if (! $exists) {
                $row = $definition;
                if ($hasBookingModesColumn) {
                    $row['default_booking_modes'] = json_encode($row['default_booking_modes'] ?? ['per_hour']);
                } else {
                    unset($row['default_booking_modes']);
                }

                DB::table('business_categories')->insert([
                    ...$row,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function run(): void
    {
        self::seedBaselineRows();
    }
}
