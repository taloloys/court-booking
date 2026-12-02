<?php

use App\Enums\OpenPlayStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('open_play_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained('venues')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('courts')->cascadeOnDelete();
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('max_players')->default(16);
            $table->string('status', 24)->default(OpenPlayStatus::Open->value)->index();
            $table->timestamps();

            $table->index(['venue_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('open_play_sessions');
    }
};
