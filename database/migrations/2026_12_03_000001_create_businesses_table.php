<?php

use App\Enums\BusinessCategory;
use App\Enums\BusinessStatus;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 32)->default(BusinessCategory::SportsCourt->value)->index();
            $table->string('unit_label', 40)->default('Unit');
            $table->string('session_label', 60)->default('Group Session');
            $table->boolean('group_sessions_enabled')->default(false);
            $table->string('address');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('contact_phone', 32);
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->string('cover_photo_path', 512)->nullable();
            $table->json('gallery_photos')->nullable();
            $table->time('operating_open_time')->default('06:00:00');
            $table->time('operating_close_time')->default('22:00:00');
            $table->unsignedTinyInteger('max_daily_hours_per_customer')->default(2);
            $table->string('status', 20)->default(BusinessStatus::Active->value)->index();

            // B2B SaaS Subscription & Cutoff Gate
            $table->string('subscription_status', 24)->default(SubscriptionStatus::Trial->value)->index();
            $table->timestamp('trial_ends_at')->nullable()->index();
            $table->timestamp('subscription_ends_at')->nullable()->index();
            $table->boolean('is_manually_suspended')->default(false)->index();
            $table->text('suspension_reason')->nullable();

            // Direct-to-Owner Payment Verification & Anti-Ghosting
            $table->string('gcash_qr_path', 512)->nullable();
            $table->string('maya_qr_path', 512)->nullable();
            $table->string('gcash_account_name', 120)->nullable();
            $table->string('gcash_account_number', 32)->nullable();
            $table->json('accepted_payment_methods')->nullable();
            $table->boolean('auto_confirm_bookings')->default(true);
            $table->unsignedSmallInteger('payment_hold_minutes')->default(15);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
