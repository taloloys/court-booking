<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default(UserRole::CourtOwner->value)->after('password')->index();
            $table->foreignId('venue_id')->nullable()->after('role')->constrained('venues')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('venue_id');
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
