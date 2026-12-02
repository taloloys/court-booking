<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Models\Booking;
use App\Models\Venue;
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
            'booking_code' => 'CP-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'venue_id' => Venue::factory(),
            'user_name' => fake()->name(),
            'phone' => '0917'.fake()->numerify('#######'),
            'booking_type' => BookingType::Hourly,
            'status' => BookingStatus::Confirmed,
            'queue_position' => null,
            'tournament_standings_url' => null,
            'cancelled_reason' => null,
        ];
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
            'booking_code' => 'WI-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'user_name' => 'On-Site Walk-In',
            'phone' => 'WALK-IN',
            'booking_type' => BookingType::WalkIn,
            'status' => BookingStatus::Confirmed,
        ]);
    }
}
