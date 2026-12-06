<?php

use App\Enums\PartnerApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->string('business_name', 120);
            $table->string('category', 40)->index();
            $table->string('unit_label', 40);
            $table->unsignedSmallInteger('units_count')->default(1);
            $table->decimal('starting_rate', 10, 2)->default(0);
            $table->string('address', 255);
            $table->string('contact_name', 120);
            $table->string('contact_phone', 32);
            $table->string('contact_email', 120);
            $table->text('notes')->nullable();
            $table->string('status', 24)->default(PartnerApplicationStatus::Pending->value)->index();
            $table->foreignId('approved_business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_applications');
    }
};
