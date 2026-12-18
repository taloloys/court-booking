<?php

namespace Database\Factories;

use App\Models\BookableUnit;
use App\Models\UnitRatePackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitRatePackage>
 */
class UnitRatePackageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'bookable_unit_id' => BookableUnit::factory(),
            'label' => '3 Hours Short-Time',
            'duration_minutes' => 180,
            'price' => 450.00,
            'is_active' => true,
            'sort_order' => 10,
        ];
    }
}
