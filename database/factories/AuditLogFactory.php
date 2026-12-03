<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'business_id' => null,
            'action' => 'booking.confirmed',
            'subject' => 'Booking RL-20261203-ABCD',
            'old_values' => null,
            'new_values' => ['status' => 'confirmed'],
        ];
    }
}
