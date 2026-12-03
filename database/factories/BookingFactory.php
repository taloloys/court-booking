<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_code' => 'RL-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'business_id' => Business::factory(),
            'customer_name' => fake()->name(),
            'phone' => '0917'.fake()->numerify('#######'),
            'booking_type' => BookingType::Standard,
            'status' => BookingStatus::Confirmed,
            'queue_position' => null,
            'payment_method' => PaymentMethod::OnSite,
            'total_amount' => 350.00,
            'payment_reference_number' => null,
            'payment_proof_path' => null,
            'payment_submitted_at' => null,
            'payment_verified_at' => null,
            'hold_expires_at' => null,
            'is_duplicate_reference_flagged' => false,
            'external_bridge_url' => null,
            'cancelled_reason' => null,
        ];
    }

    public function pendingVerification(int $holdMinutes = 15): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::PendingVerification,
            'payment_method' => PaymentMethod::GCash,
            'hold_expires_at' => now()->addMinutes($holdMinutes),
        ]);
    }

    public function waitlisted(int $position = 1): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Waitlisted,
            'queue_position' => $position,
        ]);
    }

    public function checkedIn(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::CheckedIn,
        ]);
    }

    public function walkIn(): static
    {
        return $this->state(fn () => [
            'booking_code' => 'WI-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),
            'customer_name' => 'On-Site Walk-In',
            'phone' => 'WALK-IN',
            'booking_type' => BookingType::WalkIn,
            'status' => BookingStatus::Confirmed,
            'payment_method' => PaymentMethod::OnSite,
            'total_amount' => 0.00,
        ]);
    }
}
