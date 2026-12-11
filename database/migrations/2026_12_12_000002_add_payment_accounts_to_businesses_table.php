<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('businesses') && ! Schema::hasColumn('businesses', 'payment_accounts')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->json('payment_accounts')->nullable()->after('gcash_account_number');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('businesses') && Schema::hasColumn('businesses', 'payment_accounts')) {
            Schema::table('businesses', function (Blueprint $table) {
                $table->dropColumn('payment_accounts');
            });
        }
    }
};
