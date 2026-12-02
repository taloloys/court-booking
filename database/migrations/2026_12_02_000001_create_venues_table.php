<?php

use App\Enums\VenueStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('address');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('contact_phone', 32);
            $table->text('description')->nullable();
            $table->text('rules')->nullable();
            $table->time('operating_open_time')->default('06:00:00');
            $table->time('operating_close_time')->default('22:00:00');
            $table->unsignedTinyInteger('max_daily_hours_per_player')->default(2);
            $table->string('status', 20)->default(VenueStatus::Active->value)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venues');
    }
};
