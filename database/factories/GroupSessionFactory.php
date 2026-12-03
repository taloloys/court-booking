<?php

namespace Database\Factories;

use App\Enums\GroupSessionStatus;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\GroupSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GroupSession>
 */
class GroupSessionFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Community Group Session';

        return [
            'business_id' => Business::factory(),
            'bookable_unit_id' => BookableUnit::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'session_date' => now()->addDay()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
            'max_participants' => 16,
            'rate_per_participant' => 150.00,
            'status' => GroupSessionStatus::Open,
        ];
    }
}
