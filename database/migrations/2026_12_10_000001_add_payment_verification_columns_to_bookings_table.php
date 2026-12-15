<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('payment_verified_by_user_id')
                ->nullable()
                ->after('payment_verified_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('payment_denied_at')
                ->nullable()
                ->after('payment_verified_by_user_id');
            $table->foreignId('payment_denied_by_user_id')
                ->nullable()
                ->after('payment_denied_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['business_id', 'payment_verified_at']);
            $table->index(['business_id', 'payment_denied_at']);
        });

        // Strip legacy on_site from public accepted_payment_methods; fallback to ['gcash'] if empty.
        DB::table('businesses')
            ->select(['id', 'accepted_payment_methods'])
            ->orderBy('id')
            ->chunkById(100, function ($businesses): void {
                foreach ($businesses as $business) {
                    $decoded = is_string($business->accepted_payment_methods)
                        ? json_decode($business->accepted_payment_methods, true)
                        : $business->accepted_payment_methods;

                    $methods = is_array($decoded)
                        ? array_values(array_unique(array_filter(
                            $decoded,
                            static fn ($m): bool => in_array((string) $m, ['gcash', 'maya'], true),
                        )))
                        : [];

                    if ($methods === []) {
                        $methods = ['gcash'];
                    }

                    DB::table('businesses')
                        ->where('id', $business->id)
                        ->update(['accepted_payment_methods' => json_encode($methods)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex(['business_id', 'payment_verified_at']);
            $table->dropIndex(['business_id', 'payment_denied_at']);
            $table->dropConstrainedForeignId('payment_denied_by_user_id');
            $table->dropColumn('payment_denied_at');
            $table->dropConstrainedForeignId('payment_verified_by_user_id');
        });
    }
};
