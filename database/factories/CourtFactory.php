<?php

namespace Database\Factories;

use App\Enums\CourtEnvironment;
use App\Models\Court;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Court>
 */
class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            'name' => 'Court '.fake()->unique()->numberBetween(1, 99),
            'environment' => fake()->randomElement(CourtEnvironment::cases()),
            'surface' => fake()->randomElement(['Taraflex Pro', 'Acrylic Pro', 'Cushioned Concrete']),
            'is_active' => true,
        ];
    }

    public function indoor(): static
    {
        return $this->state(fn () => [
            'environment' => CourtEnvironment::Indoor,
            'surface' => 'Taraflex Pro',
        ]);
    }

    public function outdoor(): static
    {
        return $this->state(fn () => [
            'environment' => CourtEnvironment::Outdoor,
            'surface' => 'Acrylic Pro',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
