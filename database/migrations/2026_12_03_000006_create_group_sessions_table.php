<?php

use App\Enums\GroupSessionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('bookable_unit_id')->constrained('bookable_units')->cascadeOnDelete();
            $table->string('title', 140);
            $table->string('slug', 160)->unique();
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('max_participants')->default(16);
            $table->decimal('rate_per_participant', 10, 2)->default(0);
            $table->string('status', 24)->default(GroupSessionStatus::Open->value)->index();
            $table->timestamps();

            $table->index(['business_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_sessions');
    }
};
