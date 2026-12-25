<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_sessions', function (Blueprint $table) {
            $table->string('skill_tier', 24)->default('all_levels')->after('batch_size');
            $table->string('rotation_mode', 24)->default('paddle_stack')->after('skill_tier');
            $table->boolean('allow_pay_at_court')->default(true)->after('rate_per_participant');
            $table->text('description')->nullable()->after('title');
        });

        Schema::create('group_session_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_session_id')->constrained('group_sessions')->cascadeOnDelete();
            $table->foreignId('bookable_unit_id')->constrained('bookable_units')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['group_session_id', 'bookable_unit_id']);
        });

        // Backfill existing sessions into the multi-court pivot table
        $existingSessions = DB::table('group_sessions')->select(['id', 'bookable_unit_id', 'created_at', 'updated_at'])->get();
        foreach ($existingSessions as $row) {
            if ($row->bookable_unit_id !== null) {
                DB::table('group_session_units')->insertOrIgnore([
                    'group_session_id' => $row->id,
                    'bookable_unit_id' => $row->bookable_unit_id,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }

        Schema::table('group_session_registrations', function (Blueprint $table) {
            $table->string('payment_status', 24)->default('unpaid')->after('status');
            $table->string('payment_method', 24)->nullable()->after('payment_status');
            $table->decimal('amount_paid', 10, 2)->default(0)->after('payment_method');
            $table->timestamp('paid_at')->nullable()->after('amount_paid');
            $table->boolean('is_paused')->default(false)->after('games_played');
            $table->unsignedTinyInteger('consecutive_wins')->default(0)->after('is_paused');
            $table->foreignId('assigned_unit_id')->nullable()->after('group_session_id')->constrained('bookable_units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('group_session_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_unit_id');
            $table->dropColumn([
                'payment_status',
                'payment_method',
                'amount_paid',
                'paid_at',
                'is_paused',
                'consecutive_wins',
            ]);
        });

        Schema::dropIfExists('group_session_units');

        Schema::table('group_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'skill_tier',
                'rotation_mode',
                'allow_pay_at_court',
                'description',
            ]);
        });
    }
};
