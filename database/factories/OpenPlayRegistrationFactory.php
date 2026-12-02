<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\OpenPlayRegistration;
use App\Models\OpenPlaySession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OpenPlayRegistration>
 */
class OpenPlayRegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'session_id' => OpenPlaySession::factory(),
            'booking_id' => null,
            'player_name' => fake()->name(),
            'contact' => '0917'.fake()->numerify('#######'),
            'queue_number' => fake()->unique()->numberBetween(1, 500),
            'status' => RegistrationStatus::Registered,
        ];
    }
}
