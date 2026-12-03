<?php

namespace Database\Factories;

use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\BookingSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingSlot>
 */
class BookingSlotFactory extends Factory
{
    public function definition(): array
    {
        $date = now()->addDay()->toDateString();
        $startTime = '17:00:00';
        $endTime = '18:00:00';

        return [
            'booking_id' => Booking::factory(),
            'bookable_unit_id' => BookableUnit::factory(),
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'unit_rate' => 350.00,
            'active_lock_key' => null,
        ];
    }

    public function locked(): static
    {
        return $this->state(fn (array $attributes) => [
            'active_lock_key' => BookingSlot::makeActiveLockKey(
                (int) $attributes['bookable_unit_id'],
                (string) $attributes['date'],
                (string) $attributes['start_time'],
            ),
        ]);
    }
}
