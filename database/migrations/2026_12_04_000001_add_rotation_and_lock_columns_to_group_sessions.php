<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_sessions', function (Blueprint $table) {
            $table->foreignId('block_booking_id')
                ->nullable()
                ->after('bookable_unit_id')
                ->constrained('bookings')
                ->nullOnDelete();
            $table->unsignedTinyInteger('batch_size')
                ->default(4)
                ->after('max_participants');
            $table->timestamp('current_round_started_at')
                ->nullable()
                ->after('status');
        });

        Schema::table('group_session_registrations', function (Blueprint $table) {
            $table->unsignedInteger('rotation_order')
                ->nullable()
                ->after('queue_number');
            $table->unsignedSmallInteger('games_played')
                ->default(0)
                ->after('rotation_order');
            $table->string('skill_level', 24)
                ->nullable()
                ->after('games_played');

            $table->index(['group_session_id', 'rotation_order'], 'gsr_session_rotation_idx');
        });
    }

    public function down(): void
    {
        Schema::table('group_session_registrations', function (Blueprint $table) {
            $table->dropIndex('gsr_session_rotation_idx');
            $table->dropColumn(['rotation_order', 'games_played', 'skill_level']);
        });

        Schema::table('group_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('block_booking_id');
            $table->dropColumn(['batch_size', 'current_round_started_at']);
        });
    }
};
