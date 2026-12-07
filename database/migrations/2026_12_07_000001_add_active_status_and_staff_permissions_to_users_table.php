<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('business_id')->index();
            $table->timestamp('deactivated_at')->nullable()->after('is_active');
            $table->json('staff_permissions')->nullable()->after('deactivated_at');
            $table->index(['business_id', 'role', 'is_active'], 'users_business_role_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_business_role_active_idx');
            $table->dropIndex(['is_active']);
            $table->dropColumn(['is_active', 'deactivated_at', 'staff_permissions']);
        });
    }
};
