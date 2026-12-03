<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\GroupSession;
use App\Models\GroupSessionRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupSessionRegistration>
 */
class GroupSessionRegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'group_session_id' => GroupSession::factory(),
            'booking_id' => null,
            'participant_name' => fake()->name(),
            'contact' => '0917'.fake()->numerify('#######'),
            'queue_number' => 1,
            'status' => RegistrationStatus::Registered,
        ];
    }
}
