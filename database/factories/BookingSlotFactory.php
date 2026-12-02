<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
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
            'court_id' => Court::factory(),
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'active_lock_key' => null,
        ];
    }

    public function locked(): static
    {
        return $this->state(fn (array $attributes) => [
            'active_lock_key' => BookingSlot::makeActiveLockKey(
                (int) $attributes['court_id'],
                (string) $attributes['date'],
                (string) $attributes['start_time'],
            ),
        ]);
    }
}
