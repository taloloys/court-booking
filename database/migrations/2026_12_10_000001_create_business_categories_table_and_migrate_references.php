<?php

use Database\Seeders\BusinessCategorySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 64)->unique();
            $table->string('summary', 160)->nullable();
            $table->string('default_unit_label', 40)->default('Unit');
            $table->string('default_session_label', 60)->default('Group Session');
            $table->boolean('default_group_sessions_enabled')->default(false);
            $table->string('search_keywords', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('show_in_showcase')->default(true);
            $table->timestamps();
        });

        BusinessCategorySeeder::seedBaselineRows();

        $categoryIdsBySlug = DB::table('business_categories')
            ->pluck('id', 'slug')
            ->all();

        $fallbackCategoryId = (int) ($categoryIdsBySlug['other'] ?? reset($categoryIdsBySlug));

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreignId('business_category_id')
                ->nullable()
                ->after('slug')
                ->constrained('business_categories')
                ->restrictOnDelete();
        });

        Schema::table('partner_applications', function (Blueprint $table) {
            $table->foreignId('business_category_id')
                ->nullable()
                ->after('business_name')
                ->constrained('business_categories')
                ->restrictOnDelete();
        });

        $businesses = DB::table('businesses')->select(['id', 'category'])->get();
        foreach ($businesses as $row) {
            $slug = strtolower(trim((string) ($row->category ?? '')));
            $categoryId = (int) ($categoryIdsBySlug[$slug] ?? $fallbackCategoryId);

            DB::table('businesses')
                ->where('id', $row->id)
                ->update(['business_category_id' => $categoryId]);
        }

        $applications = DB::table('partner_applications')->select(['id', 'category'])->get();
        foreach ($applications as $row) {
            $slug = strtolower(trim((string) ($row->category ?? '')));
            $categoryId = (int) ($categoryIdsBySlug[$slug] ?? $fallbackCategoryId);

            DB::table('partner_applications')
                ->where('id', $row->id)
                ->update(['business_category_id' => $categoryId]);
        }

        Schema::table('businesses', function (Blueprint $table) {
            $table->unsignedBigInteger('business_category_id')->nullable(false)->change();
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });

        Schema::table('partner_applications', function (Blueprint $table) {
            $table->unsignedBigInteger('business_category_id')->nullable(false)->change();
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('category', 32)->default('sports_court')->after('slug')->index();
        });

        Schema::table('partner_applications', function (Blueprint $table) {
            $table->string('category', 40)->default('sports_court')->after('business_name')->index();
        });

        $slugsById = DB::table('business_categories')
            ->pluck('slug', 'id')
            ->all();

        foreach (DB::table('businesses')->select(['id', 'business_category_id'])->get() as $row) {
            DB::table('businesses')
                ->where('id', $row->id)
                ->update(['category' => $slugsById[$row->business_category_id] ?? 'other']);
        }

        foreach (DB::table('partner_applications')->select(['id', 'business_category_id'])->get() as $row) {
            DB::table('partner_applications')
                ->where('id', $row->id)
                ->update(['category' => $slugsById[$row->business_category_id] ?? 'other']);
        }

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('business_category_id');
        });

        Schema::table('partner_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('business_category_id');
        });

        Schema::dropIfExists('business_categories');
    }
};
