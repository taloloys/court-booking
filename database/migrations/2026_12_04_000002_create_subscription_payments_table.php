<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2)->default(700.00);
            $table->unsignedSmallInteger('days_extended')->default(30);
            $table->string('payment_channel', 32)->default('GCash');
            $table->string('reference_number', 80)->nullable();
            $table->string('proof_path')->nullable();
            $table->string('status', 24)->default('approved')->index();
            $table->string('notes')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
