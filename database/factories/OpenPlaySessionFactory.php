<?php

namespace Database\Factories;

use App\Enums\OpenPlayStatus;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OpenPlaySession>
 */
class OpenPlaySessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            'court_id' => Court::factory(),
            'session_date' => now()->addDay()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
            'max_players' => 16,
            'status' => OpenPlayStatus::Open,
        ];
    }
}
