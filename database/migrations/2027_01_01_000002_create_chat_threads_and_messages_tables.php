<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_threads', function (Blueprint $table): void {
            $table->id();
            $table->string('channel_type', 32)->index(); // customer_business | owner_admin
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_token', 64)->nullable()->index();
            $table->string('guest_name', 120)->nullable();
            $table->string('guest_phone', 32)->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('customer_last_read_at')->nullable();
            $table->timestamp('owner_last_read_at')->nullable();
            $table->timestamp('admin_last_read_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'channel_type', 'last_message_at'], 'chat_threads_biz_chan_last_idx');
            $table->index(['business_id', 'guest_token'], 'chat_threads_biz_guest_idx');
        });

        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->string('sender_type', 32); // guest | customer | business_owner | business_staff | super_admin
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name', 120);
            $table->text('body');
            $table->timestamps();

            $table->index(['chat_thread_id', 'id'], 'chat_messages_thread_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_threads');
    }
};
