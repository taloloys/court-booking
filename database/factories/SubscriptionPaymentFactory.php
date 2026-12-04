<?php

namespace Database\Factories;

use App\Enums\SubscriptionPaymentStatus;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    protected $model = SubscriptionPayment::class;

    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'submitted_by_user_id' => null,
            'reviewed_by_user_id' => null,
            'amount' => 700.00,
            'days_extended' => 30,
            'payment_channel' => $this->faker->randomElement(['GCash', 'GoTyme', 'MariBank']),
            'reference_number' => 'REF-'.strtoupper($this->faker->bothify('####??##')),
            'proof_path' => null,
            'status' => SubscriptionPaymentStatus::Approved,
            'notes' => null,
            'rejection_reason' => null,
            'paid_at' => now(),
            'reviewed_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => SubscriptionPaymentStatus::Pending,
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
        ]);
    }
}
