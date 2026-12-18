<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_categories', function (Blueprint $table) {
            $table->json('default_booking_modes')->nullable()->after('default_group_sessions_enabled');
        });

        $defaultModesBySlug = [
            'pension_house' => ['short_time', 'per_day'],
            'coffee_shop' => ['per_table_consumable'],
            'study_hub' => ['per_table_consumable'],
            'apartment_boarding' => ['per_month', 'per_day'],
        ];

        foreach (DB::table('business_categories')->select(['id', 'slug'])->get() as $row) {
            $modes = $defaultModesBySlug[$row->slug] ?? ['per_hour'];
            DB::table('business_categories')
                ->where('id', $row->id)
                ->update(['default_booking_modes' => json_encode($modes)]);
        }

        if (! DB::table('business_categories')->where('slug', 'apartment_boarding')->exists()) {
            $now = now();
            DB::table('business_categories')->insert([
                'name' => 'Apartment & Boarding House',
                'slug' => 'apartment_boarding',
                'summary' => 'Monthly rooms · Bedspaces · Transient & long-term stays',
                'default_unit_label' => 'Unit',
                'default_session_label' => 'Tenant Check-In',
                'default_group_sessions_enabled' => false,
                'default_booking_modes' => json_encode(['per_month', 'per_day']),
                'search_keywords' => 'apartment, boarding house, bedspace, dorm, dormitory, condo, monthly, room for rent, pad',
                'sort_order' => 110,
                'is_active' => true,
                'show_in_showcase' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('businesses', function (Blueprint $table) {
            $table->json('enabled_booking_modes')->nullable()->after('group_sessions_enabled');
            $table->time('check_in_time')->default('14:00:00')->after('operating_close_time');
            $table->time('check_out_time')->default('12:00:00')->after('check_in_time');
            $table->unsignedSmallInteger('max_advance_booking_days')->default(14)->after('max_daily_hours_per_customer');
        });

        Schema::table('bookable_units', function (Blueprint $table) {
            $table->decimal('daily_rate', 10, 2)->nullable()->after('half_hour_rate');
            $table->decimal('monthly_rate', 10, 2)->nullable()->after('daily_rate');
        });

        Schema::create('unit_rate_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bookable_unit_id')->constrained('bookable_units')->cascadeOnDelete();
            $table->string('label', 80);
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['bookable_unit_id', 'is_active', 'sort_order'], 'unit_rate_packages_unit_active_sort_idx');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('booking_mode', 32)->default('per_hour')->after('booking_type');
            $table->foreignId('unit_rate_package_id')->nullable()->after('booking_mode')->constrained('unit_rate_packages')->nullOnDelete();
            $table->string('package_label', 80)->nullable()->after('unit_rate_package_id');
            $table->dateTime('check_in_at')->nullable()->after('package_label');
            $table->dateTime('check_out_at')->nullable()->after('check_in_at');
            $table->unsignedSmallInteger('stay_units_count')->nullable()->after('check_out_at');
            $table->dateTime('checked_in_at')->nullable()->after('stay_units_count');
            $table->dateTime('checked_out_at')->nullable()->after('checked_in_at');
            $table->foreignId('checked_out_by_user_id')->nullable()->after('checked_out_at')->constrained('users')->nullOnDelete();

            $table->index(['business_id', 'booking_mode', 'status'], 'bookings_biz_mode_status_idx');
            $table->index(['business_id', 'check_in_at', 'check_out_at'], 'bookings_biz_stay_window_idx');
        });

        Schema::table('partner_applications', function (Blueprint $table) {
            $table->json('preferred_booking_modes')->nullable()->after('unit_label');
        });
    }

    public function down(): void
    {
        Schema::table('partner_applications', function (Blueprint $table) {
            $table->dropColumn('preferred_booking_modes');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_biz_mode_status_idx');
            $table->dropIndex('bookings_biz_stay_window_idx');
            $table->dropConstrainedForeignId('checked_out_by_user_id');
            $table->dropConstrainedForeignId('unit_rate_package_id');
            $table->dropColumn([
                'booking_mode',
                'package_label',
                'check_in_at',
                'check_out_at',
                'stay_units_count',
                'checked_in_at',
                'checked_out_at',
            ]);
        });

        Schema::dropIfExists('unit_rate_packages');

        Schema::table('bookable_units', function (Blueprint $table) {
            $table->dropColumn(['daily_rate', 'monthly_rate']);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn([
                'enabled_booking_modes',
                'check_in_time',
                'check_out_time',
                'max_advance_booking_days',
            ]);
        });

        Schema::table('business_categories', function (Blueprint $table) {
            $table->dropColumn('default_booking_modes');
        });
    }
};
