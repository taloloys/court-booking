<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookable_units', function (Blueprint $table) {
            $table->string('pricing_model', 32)
                ->default('per_hour')
                ->after('rate')
                ->index();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('is_consumable')
                ->default(false)
                ->after('total_amount');
            $table->decimal('consumable_credit', 10, 2)
                ->default(0)
                ->after('is_consumable');
            $table->decimal('actual_spend_amount', 10, 2)
                ->nullable()
                ->after('consumable_credit');
            $table->decimal('consumable_balance_due', 10, 2)
                ->default(0)
                ->after('actual_spend_amount');
            $table->string('consumable_notes', 255)
                ->nullable()
                ->after('consumable_balance_due');
            $table->timestamp('consumable_settled_at')
                ->nullable()
                ->after('consumable_notes');
            $table->foreignId('consumable_settled_by_user_id')
                ->nullable()
                ->after('consumable_settled_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('consumable_settled_by_user_id');
            $table->dropColumn([
                'is_consumable',
                'consumable_credit',
                'actual_spend_amount',
                'consumable_balance_due',
                'consumable_notes',
                'consumable_settled_at',
            ]);
        });

        Schema::table('bookable_units', function (Blueprint $table) {
            $table->dropIndex(['pricing_model']);
            $table->dropColumn('pricing_model');
        });
    }
};
