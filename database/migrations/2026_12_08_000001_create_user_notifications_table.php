<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('business_id')->nullable()->constrained('businesses')->cascadeOnDelete();
            $table->string('booking_code', 40)->nullable()->index();
            $table->string('type', 64)->index();
            $table->string('severity', 20)->default('info');
            $table->string('title', 160);
            $table->string('body', 500);
            $table->string('action_url', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at'], 'user_notif_user_read_created_idx');
            $table->index(['booking_code', 'read_at', 'created_at'], 'user_notif_booking_read_created_idx');
            $table->index(['business_id', 'created_at'], 'user_notif_biz_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
