<?php

use App\Services\BusinessCategoryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CANONICAL_SLUG = 'pension_house';

    private const RETIRED_SLUG = 'apartment_boarding';

    private const CANONICAL_NAME = 'Stays, Rooms & Boarding';

    private const CANONICAL_SUMMARY = 'Rooms, suites & bedspaces · Short-time, daily & monthly stays';

    private const CANONICAL_UNIT_LABEL = 'Room';

    private const CANONICAL_SESSION_LABEL = 'Group Check-In';

    /** @var list<string> */
    private const CANONICAL_MODES = ['short_time', 'per_day', 'per_month'];

    private const CANONICAL_KEYWORDS = 'pension, hotel, mini hotel, inn, lodge, motel, stay, room, overnight, transient, apartment, boarding house, bedspace, dorm, dormitory, pad, room for rent, monthly, condo';

    public function up(): void
    {
        if (! Schema::hasTable('business_categories')) {
            return;
        }

        $hasBookingModesColumn = Schema::hasColumn('business_categories', 'default_booking_modes');
        $hasBusinessesTable = Schema::hasTable('businesses');
        $hasPartnerApplicationsTable = Schema::hasTable('partner_applications');
        $hasAuditLogsTable = Schema::hasTable('audit_logs');

        DB::transaction(function () use (
            $hasBookingModesColumn,
            $hasBusinessesTable,
            $hasPartnerApplicationsTable,
            $hasAuditLogsTable,
        ): void {
            $now = now();

            $pension = DB::table('business_categories')
                ->where('slug', self::CANONICAL_SLUG)
                ->lockForUpdate()
                ->first();

            $apartment = DB::table('business_categories')
                ->where('slug', self::RETIRED_SLUG)
                ->lockForUpdate()
                ->first();

            // State 4: neither exists — no-op.
            if ($pension === null && $apartment === null) {
                return;
            }

            // State 1: both pension_house & apartment_boarding exist.
            if ($pension !== null && $apartment !== null) {
                $businessesReassigned = $hasBusinessesTable
                    ? DB::table('businesses')
                        ->where('business_category_id', $apartment->id)
                        ->update(['business_category_id' => $pension->id])
                    : 0;

                $applicationsReassigned = $hasPartnerApplicationsTable
                    ? DB::table('partner_applications')
                        ->where('business_category_id', $apartment->id)
                        ->update(['business_category_id' => $pension->id])
                    : 0;

                $mergedKeywords = $this->mergeKeywords(
                    $pension->search_keywords ?? null,
                    $apartment->search_keywords ?? null,
                );
                $isActive = (bool) $pension->is_active || (bool) $apartment->is_active;

                $update = [
                    'name' => self::CANONICAL_NAME,
                    'summary' => self::CANONICAL_SUMMARY,
                    'default_unit_label' => self::CANONICAL_UNIT_LABEL,
                    'default_session_label' => self::CANONICAL_SESSION_LABEL,
                    'default_group_sessions_enabled' => false,
                    'search_keywords' => $mergedKeywords,
                    'is_active' => $isActive,
                    'show_in_showcase' => true,
                    'updated_at' => $now,
                ];

                if ($hasBookingModesColumn) {
                    $update['default_booking_modes'] = json_encode(self::CANONICAL_MODES);
                }

                DB::table('business_categories')
                    ->where('id', $pension->id)
                    ->update($update);

                DB::table('business_categories')
                    ->where('id', $apartment->id)
                    ->delete();

                if ($hasAuditLogsTable) {
                    DB::table('audit_logs')->insert([
                        'user_id' => null,
                        'business_id' => null,
                        'action' => 'business_category.merged',
                        'subject' => 'Apartment & Boarding House -> Stays, Rooms & Boarding',
                        'old_values' => json_encode([
                            'retired_category_id' => $apartment->id,
                            'retired_slug' => $apartment->slug,
                            'retired_name' => $apartment->name,
                            'retired_is_active' => (bool) $apartment->is_active,
                            'target_category_id' => $pension->id,
                            'target_previous_name' => $pension->name,
                            'target_previous_is_active' => (bool) $pension->is_active,
                        ]),
                        'new_values' => json_encode([
                            'surviving_category_id' => $pension->id,
                            'surviving_slug' => self::CANONICAL_SLUG,
                            'surviving_name' => self::CANONICAL_NAME,
                            'default_booking_modes' => self::CANONICAL_MODES,
                            'is_active' => $isActive,
                            'businesses_reassigned' => $businessesReassigned,
                            'partner_applications_reassigned' => $applicationsReassigned,
                        ]),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                return;
            }

            // State 2: only apartment_boarding exists.
            if ($apartment !== null) {
                $mergedKeywords = $this->mergeKeywords($apartment->search_keywords ?? null);

                $update = [
                    'slug' => self::CANONICAL_SLUG,
                    'name' => self::CANONICAL_NAME,
                    'summary' => self::CANONICAL_SUMMARY,
                    'default_unit_label' => self::CANONICAL_UNIT_LABEL,
                    'default_session_label' => self::CANONICAL_SESSION_LABEL,
                    'default_group_sessions_enabled' => false,
                    'search_keywords' => $mergedKeywords,
                    'show_in_showcase' => true,
                    'updated_at' => $now,
                ];

                if ($hasBookingModesColumn) {
                    $update['default_booking_modes'] = json_encode(self::CANONICAL_MODES);
                }

                DB::table('business_categories')
                    ->where('id', $apartment->id)
                    ->update($update);

                return;
            }

            // State 3: only pension_house exists.
            $mergedKeywords = $this->mergeKeywords($pension->search_keywords ?? null);

            $update = [
                'name' => self::CANONICAL_NAME,
                'summary' => self::CANONICAL_SUMMARY,
                'default_unit_label' => self::CANONICAL_UNIT_LABEL,
                'default_session_label' => self::CANONICAL_SESSION_LABEL,
                'default_group_sessions_enabled' => false,
                'search_keywords' => $mergedKeywords,
                'show_in_showcase' => true,
                'updated_at' => $now,
            ];

            if ($hasBookingModesColumn) {
                $update['default_booking_modes'] = json_encode(self::CANONICAL_MODES);
            }

            DB::table('business_categories')
                ->where('id', $pension->id)
                ->update($update);
        });

        $this->clearCategoryCaches();
    }

    public function down(): void
    {
        if (! Schema::hasTable('business_categories')) {
            return;
        }

        $hasBookingModesColumn = Schema::hasColumn('business_categories', 'default_booking_modes');

        DB::transaction(function () use ($hasBookingModesColumn): void {
            $now = now();

            $pension = DB::table('business_categories')
                ->where('slug', self::CANONICAL_SLUG)
                ->lockForUpdate()
                ->first();

            if ($pension !== null) {
                $restore = [
                    'name' => 'Pension House & Stays',
                    'summary' => 'Rooms by type · Short-time & overnight stays',
                    'default_unit_label' => 'Room',
                    'default_session_label' => 'Group Check-In',
                    'default_group_sessions_enabled' => false,
                    'search_keywords' => 'pension, hotel, inn, lodge, motel, stay, room, overnight',
                    'updated_at' => $now,
                ];

                if ($hasBookingModesColumn) {
                    $restore['default_booking_modes'] = json_encode(['short_time', 'per_day']);
                }

                DB::table('business_categories')
                    ->where('id', $pension->id)
                    ->update($restore);
            }

            $apartmentExists = DB::table('business_categories')
                ->where('slug', self::RETIRED_SLUG)
                ->exists();

            if (! $apartmentExists) {
                $row = [
                    'name' => 'Apartment & Boarding House',
                    'slug' => self::RETIRED_SLUG,
                    'summary' => 'Monthly rooms · Bedspaces · Transient & long-term stays',
                    'default_unit_label' => 'Unit',
                    'default_session_label' => 'Tenant Check-In',
                    'default_group_sessions_enabled' => false,
                    'search_keywords' => 'apartment, boarding house, bedspace, dorm, dormitory, pad, room for rent, monthly, condo',
                    'sort_order' => 110,
                    'is_active' => true,
                    'show_in_showcase' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($hasBookingModesColumn) {
                    $row['default_booking_modes'] = json_encode(['per_month', 'per_day']);
                }

                DB::table('business_categories')->insert($row);
            }
        });

        $this->clearCategoryCaches();
    }

    private function mergeKeywords(?string ...$existing): ?string
    {
        $segments = [self::CANONICAL_KEYWORDS];

        foreach ($existing as $raw) {
            if (is_string($raw) && trim($raw) !== '') {
                $segments[] = $raw;
            }
        }

        return BusinessCategoryService::cleanKeywords(implode(', ', $segments));
    }

    private function clearCategoryCaches(): void
    {
        Cache::forget(BusinessCategoryService::CACHE_KEY);

        foreach (BusinessCategoryService::LEGACY_CACHE_KEYS as $legacyKey) {
            Cache::forget($legacyKey);
        }
    }
};
