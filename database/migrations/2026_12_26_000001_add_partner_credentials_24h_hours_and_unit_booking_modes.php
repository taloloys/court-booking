<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_applications', function (Blueprint $table) {
            $table->string('owner_password')->nullable()->after('contact_email');
            $table->boolean('is_open_24_hours')->default(false)->after('preferred_booking_modes');
            $table->time('operating_open_time')->nullable()->after('is_open_24_hours');
            $table->time('operating_close_time')->nullable()->after('operating_open_time');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->boolean('is_open_24_hours')->default(false)->after('operating_close_time');
        });

        Schema::table('bookable_units', function (Blueprint $table) {
            $table->json('enabled_booking_modes')->nullable()->after('pricing_model');
        });
    }

    public function down(): void
    {
        Schema::table('bookable_units', function (Blueprint $table) {
            $table->dropColumn('enabled_booking_modes');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn('is_open_24_hours');
        });

        Schema::table('partner_applications', function (Blueprint $table) {
            $table->dropColumn([
                'owner_password',
                'is_open_24_hours',
                'operating_open_time',
                'operating_close_time',
            ]);
        });
    }
};
