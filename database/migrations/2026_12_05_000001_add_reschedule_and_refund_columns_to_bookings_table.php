<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestamp('rescheduled_at')->nullable()->after('cancelled_reason');
            $table->unsignedSmallInteger('reschedule_count')->default(0)->after('rescheduled_at');
            $table->string('reschedule_reason')->nullable()->after('reschedule_count');

            $table->string('refund_status', 24)->nullable()->after('reschedule_reason');
            $table->text('refund_reason')->nullable()->after('refund_status');
            $table->timestamp('refund_requested_at')->nullable()->after('refund_reason');
            $table->timestamp('refund_resolved_at')->nullable()->after('refund_requested_at');
            $table->foreignId('refund_resolved_by_user_id')
                ->nullable()
                ->after('refund_resolved_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('refund_notes')->nullable()->after('refund_resolved_by_user_id');

            $table->index(['business_id', 'refund_status']);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'refund_status']);
            $table->dropConstrainedForeignId('refund_resolved_by_user_id');
            $table->dropColumn([
                'rescheduled_at',
                'reschedule_count',
                'reschedule_reason',
                'refund_status',
                'refund_reason',
                'refund_requested_at',
                'refund_resolved_at',
                'refund_notes',
            ]);
        });
    }
};
