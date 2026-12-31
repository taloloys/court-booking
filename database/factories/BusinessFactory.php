<?php

namespace Database\Factories;

use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\SportType;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Services\BusinessCategoryService;
use Database\Seeders\BusinessCategorySeeder;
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
            'business_category_id' => fn () => $this->resolveCategory('sports_court')->id,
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
            'gcash_account_name' => 'myreservation.space Partner Desk',
            'gcash_account_number' => '09178001122',
            'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::Maya->value],
            'auto_confirm_bookings' => true,
            'payment_hold_minutes' => 15,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => BusinessStatus::Inactive]);
    }

    public function category(BusinessCategory|string $category): static
    {
        return $this->state(function () use ($category): array {
            $model = $category instanceof BusinessCategory
                ? $category
                : $this->resolveCategory($category);

            return [
                'business_category_id' => $model->id,
                'unit_label' => $model->defaultUnitLabel(),
                'session_label' => $model->defaultSessionLabel(),
            ];
        });
    }

    public function sportsCourt(?array $sports = null): static
    {
        return $this->category('sports_court')->state(fn () => [
            'sport_types' => $sports !== null ? SportType::sanitizeValues($sports) : null,
        ]);
    }

    /**
     * @param  array<int, SportType|string>  $sports
     */
    public function withSports(array $sports): static
    {
        $sanitized = SportType::sanitizeValues($sports);

        return $this->state(fn () => [
            'sport_types' => $sanitized !== [] ? $sanitized : null,
        ]);
    }

    public function salonSpa(): static
    {
        return $this->category('salon_spa');
    }

    public function clinic(): static
    {
        return $this->category('clinic');
    }

    public function studio(): static
    {
        return $this->category('studio');
    }

    private function resolveCategory(string $slug): BusinessCategory
    {
        $normalizedSlug = mb_strtolower(trim($slug));

        $category = BusinessCategory::query()->where('slug', $normalizedSlug)->first();
        if ($category !== null) {
            return $category;
        }

        $aliasSlug = BusinessCategoryService::LEGACY_SLUG_ALIASES[$normalizedSlug] ?? null;
        if ($aliasSlug !== null) {
            $aliased = BusinessCategory::query()->where('slug', $aliasSlug)->first();
            if ($aliased !== null) {
                return $aliased;
            }
        }

        BusinessCategorySeeder::seedBaselineRows();

        $category = BusinessCategory::query()->where('slug', $normalizedSlug)->first();
        if ($category !== null) {
            return $category;
        }

        if ($aliasSlug !== null) {
            $aliased = BusinessCategory::query()->where('slug', $aliasSlug)->first();
            if ($aliased !== null) {
                return $aliased;
            }
        }

        return BusinessCategory::query()->firstOrFail();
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

    public function pastDue(int $daysOverdue = 2): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::PastDue,
            'subscription_ends_at' => now()->subDays($daysOverdue),
            'is_manually_suspended' => false,
            'suspension_reason' => null,
        ]);
    }

    public function expiredTrial(): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::Trial,
            'trial_ends_at' => now()->subDays(Business::SUBSCRIPTION_GRACE_DAYS + 1),
            'is_manually_suspended' => false,
        ]);
    }

    public function expiredSubscription(): static
    {
        return $this->state(fn () => [
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->subDays(Business::SUBSCRIPTION_GRACE_DAYS + 1),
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
