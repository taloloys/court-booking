<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings')) {
            if (Schema::hasIndex('bookings', ['business_id', 'payment_reference_number'], 'unique')) {
                Schema::table('bookings', function (Blueprint $table) {
                    $table->dropUnique(['business_id', 'payment_reference_number']);
                });
            }

            $columnsToDrop = array_values(array_filter(
                ['payment_reference_number', 'is_duplicate_reference_flagged'],
                static fn (string $column): bool => Schema::hasColumn('bookings', $column),
            ));

            if ($columnsToDrop !== []) {
                Schema::table('bookings', function (Blueprint $table) use ($columnsToDrop) {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }

        if (Schema::hasTable('subscription_payments') && Schema::hasColumn('subscription_payments', 'reference_number')) {
            Schema::table('subscription_payments', function (Blueprint $table) {
                $table->dropColumn('reference_number');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (! Schema::hasColumn('bookings', 'payment_reference_number')) {
                    $table->string('payment_reference_number', 80)->nullable()->after('total_amount');
                }

                if (! Schema::hasColumn('bookings', 'is_duplicate_reference_flagged')) {
                    $table->boolean('is_duplicate_reference_flagged')->default(false)->after('hold_expires_at');
                }
            });

            if (! Schema::hasIndex('bookings', ['business_id', 'payment_reference_number'], 'unique')) {
                Schema::table('bookings', function (Blueprint $table) {
                    $table->unique(['business_id', 'payment_reference_number']);
                });
            }
        }

        if (Schema::hasTable('subscription_payments') && ! Schema::hasColumn('subscription_payments', 'reference_number')) {
            Schema::table('subscription_payments', function (Blueprint $table) {
                $table->string('reference_number', 80)->nullable()->after('payment_channel');
            });
        }
    }
};
