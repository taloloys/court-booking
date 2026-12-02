<?php

namespace Database\Factories;

use App\Enums\VenueStatus;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Venue>
 */
class VenueFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Pickleball Club';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'address' => fake()->streetAddress().', Ormoc City, Leyte',
            'lat' => 11.0050,
            'lng' => 124.6075,
            'contact_phone' => '0917'.fake()->numerify('#######'),
            'description' => 'Community Pickleball courts with instant booking and fair per-slot waitlist queues.',
            'rules' => "Arrive 10 minutes before your slot.\nPresent your Digital QR Pass at the front desk.",
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'max_daily_hours_per_player' => 2,
            'status' => VenueStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => VenueStatus::Inactive]);
    }
}
