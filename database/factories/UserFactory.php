<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::BusinessOwner,
            'business_id' => null,
            'is_active' => true,
            'deactivated_at' => null,
            'staff_permissions' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::SuperAdmin,
            'business_id' => null,
            'staff_permissions' => null,
        ]);
    }

    public function businessOwner(?Business $business = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::BusinessOwner,
            'business_id' => $business?->id ?? Business::factory(),
            'staff_permissions' => null,
        ]);
    }

    /**
     * @param  array<int, string>|null  $permissions
     */
    public function businessStaff(?Business $business = null, ?array $permissions = null): static
    {
        return $this->state(fn () => [
            'role' => UserRole::BusinessStaff,
            'business_id' => $business?->id ?? Business::factory(),
            'staff_permissions' => $permissions,
        ]);
    }

    public function deactivated(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
            'deactivated_at' => now(),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
        ]);
    }
}
