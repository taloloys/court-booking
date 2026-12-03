<?php

use App\Enums\RegistrationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_session_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_session_id')->constrained('group_sessions')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('participant_name');
            $table->string('contact', 32);
            $table->unsignedSmallInteger('queue_number');
            $table->string('status', 24)->default(RegistrationStatus::Registered->value);
            $table->timestamps();

            $table->unique(['group_session_id', 'queue_number']);
            $table->index(['group_session_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_session_registrations');
    }
};
