<?php

namespace Database\Factories;

use App\Enums\BusinessCategory;
use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Hub';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'category' => BusinessCategory::SportsCourt,
            'unit_label' => 'Court',
            'session_label' => 'Open Play',
            'group_sessions_enabled' => false,
            'address' => fake()->streetAddress().', Ormoc City, Leyte',
            'lat' => 11.0050,
            'lng' => 124.6075,
            'contact_phone' => '0917'.fake()->numerify('#######'),
            'description' => 'Bookable slots with instant confirmation, direct QR payments, and fair per-slot waitlists.',
            'rules' => "Arrive 10 minutes before your scheduled slot.\nPresent your Digital QR Pass at the front desk.",
            'cover_photo_path' => null,
            'gallery_photos' => null,
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'max_daily_hours_per_customer' => 2,
            'status' => BusinessStatus::Active,
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->addDays(30),
            'subscription_ends_at' => null,
            'is_manually_suspended' => false,
            'suspension_reason' => null,
            'gcash_qr_path' => null,
            'maya_qr_path' => null,
            'gcash_account_name' => 'RALLY Partner Desk',
            'gcash_account_number' => '09178001122',
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::OnSite->value],
            'auto_confirm_bookings' => true,
            'payment_hold_minutes' => 15,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => BusinessStatus::Inactive]);
    }

    public function category(BusinessCategory $category): static
    {
        return $this->state(fn () => [
            'category' => $category,
            'unit_label' => $category->defaultUnitLabel(),
            'session_label' => $category->defaultSessionLabel(),
        ]);
    }

    public function sportsCourt(): static
    {
        return $this->category(BusinessCategory::SportsCourt);
    }

    public function salonSpa(): static
    {
        return $this->category(BusinessCategory::SalonSpa);
    }

    public function clinic(): static
    {
        return $this->category(BusinessCategory::Clinic);
    }

    public function studio(): static
    {
        return $this->category(BusinessCategory::Studio);
    }

    public function trial(int $daysLeft = 30): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->addDays($daysLeft),
            'subscription_ends_at' => null,
            'is_manually_suspended' => false,
            'suspension_reason' => null,
        ]);
    }

    public function activeSubscription(int $daysLeft = 30): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->addDays($daysLeft),
            'is_manually_suspended' => false,
            'suspension_reason' => null,
        ]);
    }

    public function expiredTrial(): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->subDay(),
            'is_manually_suspended' => false,
        ]);
    }

    public function expiredSubscription(): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->subDay(),
            'is_manually_suspended' => false,
        ]);
    }

    public function manuallySuspended(string $reason = 'Unpaid ₱700 monthly SaaS invoice'): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::Suspended,
            'is_manually_suspended' => true,
            'suspension_reason' => $reason,
        ]);
    }

    public function manualPaymentApproval(int $holdMinutes = 15): static
    {
        return $this->state(fn () => [
            'auto_confirm_bookings' => false,
            'payment_hold_minutes' => $holdMinutes,
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
        ]);
    }
}
