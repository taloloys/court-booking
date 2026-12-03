<?php

namespace Database\Factories;

use App\Models\BookableUnit;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookableUnit>
 */
class BookableUnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'name' => 'Unit '.fake()->unique()->numberBetween(1, 999),
            'description' => 'Standard hourly slot resource',
            'rate' => 350.00,
            'slot_duration_minutes' => 60,
            'capacity' => 1,
            'metadata' => ['environment' => 'Indoor'],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
