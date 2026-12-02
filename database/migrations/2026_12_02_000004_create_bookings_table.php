<?php

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 40)->unique();
            $table->foreignId('venue_id')->constrained('venues')->cascadeOnDelete();
            $table->string('user_name');
            $table->string('phone', 32);
            $table->string('booking_type', 24)->default(BookingType::Hourly->value);
            $table->string('status', 24)->default(BookingStatus::Confirmed->value);
            $table->unsignedSmallInteger('queue_position')->nullable();
            $table->string('tournament_standings_url', 512)->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->timestamps();

            $table->index(['venue_id', 'status']);
            $table->index(['venue_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
