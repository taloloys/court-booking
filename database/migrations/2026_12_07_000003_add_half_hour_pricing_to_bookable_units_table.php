<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookable_units', function (Blueprint $table): void {
            $table->boolean('allow_half_hour')->default(false)->after('rate');
            $table->decimal('half_hour_rate', 10, 2)->nullable()->after('allow_half_hour');
        });
    }

    public function down(): void
    {
        Schema::table('bookable_units', function (Blueprint $table): void {
            $table->dropColumn(['allow_half_hour', 'half_hour_rate']);
        });
    }
};
