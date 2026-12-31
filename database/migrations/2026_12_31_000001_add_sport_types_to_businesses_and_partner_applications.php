<?php

use App\Enums\SportType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('businesses', 'sport_types')) {
            Schema::table('businesses', function (Blueprint $table): void {
                $table->json('sport_types')->nullable()->after('business_category_id');
            });
        }

        if (! Schema::hasColumn('partner_applications', 'sport_types')) {
            Schema::table('partner_applications', function (Blueprint $table): void {
                $table->json('sport_types')->nullable()->after('business_category_id');
            });
        }

        // Safely backfill existing Sports & Courts businesses based on their existing name, description, and units.
        $sportsCategoryId = DB::table('business_categories')
            ->where('slug', 'sports_court')
            ->value('id');

        if ($sportsCategoryId !== null) {
            $sportsBusinesses = DB::table('businesses')
                ->where('business_category_id', $sportsCategoryId)
                ->whereNull('sport_types')
                ->get(['id', 'name', 'description']);

            foreach ($sportsBusinesses as $biz) {
                $unitNames = DB::table('bookable_units')
                    ->where('business_id', $biz->id)
                    ->pluck('name')
                    ->implode(' ');

                $inferred = SportType::inferFromText(trim("{$biz->name} {$biz->description} {$unitNames}"));
                if ($inferred !== []) {
                    DB::table('businesses')
                        ->where('id', $biz->id)
                        ->update(['sport_types' => json_encode($inferred)]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('partner_applications', 'sport_types')) {
            Schema::table('partner_applications', function (Blueprint $table): void {
                $table->dropColumn('sport_types');
            });
        }

        if (Schema::hasColumn('businesses', 'sport_types')) {
            Schema::table('businesses', function (Blueprint $table): void {
                $table->dropColumn('sport_types');
            });
        }
    }
};
