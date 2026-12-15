<?php

namespace Database\Factories;

use App\Enums\PricingModel;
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
            'pricing_model' => PricingModel::PerHour,
            'slot_duration_minutes' => 60,
            'capacity' => 1,
            'metadata' => ['environment' => 'Indoor'],
            'is_active' => true,
        ];
    }

    public function consumable(float $amount = 300.00): static
    {
        return $this->state(fn () => [
            'rate' => $amount,
            'pricing_model' => PricingModel::PerTableConsumable,
            'allow_half_hour' => false,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
