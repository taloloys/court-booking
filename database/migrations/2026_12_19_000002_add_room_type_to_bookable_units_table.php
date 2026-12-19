<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookable_units', function (Blueprint $table): void {
            $table->string('room_type', 40)->nullable()->index()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('bookable_units', function (Blueprint $table): void {
            $table->dropIndex(['room_type']);
            $table->dropColumn('room_type');
        });
    }
};
