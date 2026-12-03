<?php

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 40)->unique();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('phone', 32);
            $table->string('booking_type', 24)->default(BookingType::Standard->value);
            $table->string('status', 24)->default(BookingStatus::Confirmed->value);
            $table->unsignedSmallInteger('queue_position')->nullable();

            // Direct-to-Owner Payment Verification
            $table->string('payment_method', 24)->default(PaymentMethod::OnSite->value);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('payment_reference_number', 80)->nullable();
            $table->string('payment_proof_path', 512)->nullable();
            $table->timestamp('payment_submitted_at')->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->timestamp('hold_expires_at')->nullable()->index();
            $table->boolean('is_duplicate_reference_flagged')->default(false);

            $table->string('external_bridge_url', 512)->nullable();
            $table->text('cancelled_reason')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'phone']);
            $table->unique(['business_id', 'payment_reference_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
