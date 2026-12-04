<?php

namespace App\Services;

use App\Enums\BusinessCategory;
use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessAdminService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Onboard a new partner business with its first bookable unit and optional owner account.
     *
     * @param  array<string, mixed>  $payload
     */
    public function onboardBusiness(User $actor, array $payload): Business
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can onboard partner businesses.');

        $category = BusinessCategory::tryFrom((string) ($payload['category'] ?? '')) ?? BusinessCategory::Other;
        $name = trim((string) ($payload['name'] ?? ''));
        $unitLabel = trim((string) ($payload['unit_label'] ?? '')) ?: $category->defaultUnitLabel();
        $sessionLabel = trim((string) ($payload['session_label'] ?? '')) ?: $category->defaultSessionLabel();

        $baseSlug = Str::slug($name) ?: 'business';
        $slug = $baseSlug;
        $suffix = 1;
        while (Business::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return DB::transaction(function () use ($actor, $payload, $category, $name, $unitLabel, $sessionLabel, $slug): Business {
            $business = Business::query()->create([
                'name' => $name,
                'slug' => $slug,
                'category' => $category,
                'unit_label' => $unitLabel,
                'session_label' => $sessionLabel,
                'group_sessions_enabled' => (bool) ($payload['group_sessions_enabled'] ?? false),
                'address' => trim((string) ($payload['address'] ?? '')),
                'contact_phone' => trim((string) ($payload['contact_phone'] ?? '')),
                'operating_open_time' => $this->normalizeTime((string) ($payload['operating_open_time'] ?? '06:00:00')),
                'operating_close_time' => $this->normalizeTime((string) ($payload['operating_close_time'] ?? '22:00:00')),
                'max_daily_hours_per_customer' => (int) ($payload['max_daily_hours_per_customer'] ?? 2),
                'status' => BusinessStatus::Active,
                'subscription_status' => SubscriptionStatus::Trial,
                'trial_ends_at' => now()->addDays(30),
                'is_manually_suspended' => false,
                'accepted_payment_methods' => [PaymentMethod::GCash->value, PaymentMethod::OnSite->value],
                'auto_confirm_bookings' => true,
                'payment_hold_minutes' => 15,
            ]);

            BookableUnit::query()->create([
                'business_id' => $business->id,
                'name' => trim((string) ($payload['unit_name'] ?? "{$unitLabel} 1")),
                'rate' => (float) ($payload['unit_rate'] ?? 0),
                'slot_duration_minutes' => max(15, (int) ($payload['slot_duration_minutes'] ?? 60)),
                'capacity' => max(1, (int) ($payload['unit_capacity'] ?? 1)),
                'is_active' => true,
            ]);

            $ownerEmail = trim((string) ($payload['owner_email'] ?? ''));
            if ($ownerEmail !== '') {
                $ownerName = trim((string) ($payload['owner_name'] ?? ''));
                User::query()->create([
                    'name' => $ownerName !== '' ? $ownerName : "{$business->name} Owner",
                    'email' => $ownerEmail,
                    'password' => (string) ($payload['owner_password'] ?? ''),
                    'role' => UserRole::BusinessOwner,
                    'business_id' => $business->id,
                    'email_verified_at' => now(),
                ]);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'business.onboarded',
                subject: $business->name,
                newValues: [
                    'category' => $category->value,
                    'subscription_status' => SubscriptionStatus::Trial->value,
                    'group_sessions_enabled' => $business->group_sessions_enabled,
                ],
            );

            return $business->fresh(['bookableUnits', 'owners']);
        });
    }

    /**
     * Update an existing partner business profile and operational parameters.
     *
     * @param  array<string, mixed>  $payload
     */
    public function updateBusiness(User $actor, Business $business, array $payload): Business
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can edit partner business profiles.');

        return DB::transaction(function () use ($actor, $business, $payload): Business {
            $locked = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name' => $locked->name,
                'category' => $locked->category->value,
                'status' => $locked->status->value,
                'unit_label' => $locked->unit_label,
                'session_label' => $locked->session_label,
                'group_sessions_enabled' => $locked->group_sessions_enabled,
                'operating_open_time' => $locked->operating_open_time,
                'operating_close_time' => $locked->operating_close_time,
                'max_daily_hours_per_customer' => $locked->max_daily_hours_per_customer,
            ];

            $category = BusinessCategory::tryFrom((string) ($payload['category'] ?? '')) ?? $locked->category;
            $status = BusinessStatus::tryFrom((string) ($payload['status'] ?? '')) ?? $locked->status;

            $locked->update([
                'name' => trim((string) ($payload['name'] ?? $locked->name)),
                'category' => $category,
                'status' => $status,
                'unit_label' => trim((string) ($payload['unit_label'] ?? $locked->unit_label)),
                'session_label' => trim((string) ($payload['session_label'] ?? $locked->session_label)) ?: $category->defaultSessionLabel(),
                'group_sessions_enabled' => (bool) ($payload['group_sessions_enabled'] ?? $locked->group_sessions_enabled),
                'address' => trim((string) ($payload['address'] ?? $locked->address)),
                'contact_phone' => trim((string) ($payload['contact_phone'] ?? $locked->contact_phone)),
                'operating_open_time' => $this->normalizeTime((string) ($payload['operating_open_time'] ?? $locked->operating_open_time)),
                'operating_close_time' => $this->normalizeTime((string) ($payload['operating_close_time'] ?? $locked->operating_close_time)),
                'max_daily_hours_per_customer' => (int) ($payload['max_daily_hours_per_customer'] ?? $locked->max_daily_hours_per_customer),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'business.updated',
                subject: $locked->name,
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'category' => $locked->category->value,
                    'status' => $locked->status->value,
                    'unit_label' => $locked->unit_label,
                    'session_label' => $locked->session_label,
                    'group_sessions_enabled' => $locked->group_sessions_enabled,
                    'operating_open_time' => $locked->operating_open_time,
                    'operating_close_time' => $locked->operating_close_time,
                    'max_daily_hours_per_customer' => $locked->max_daily_hours_per_customer,
                ],
            );

            return $locked->fresh(['bookableUnits', 'owners']);
        });
    }

    /**
     * Add a new bookable unit to an existing partner business.
     *
     * @param  array<string, mixed>  $payload
     */
    public function addUnit(User $actor, Business $business, array $payload): BookableUnit
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can add bookable units from the admin console.');

        return DB::transaction(function () use ($actor, $business, $payload): BookableUnit {
            $unit = BookableUnit::query()->create([
                'business_id' => $business->id,
                'name' => trim((string) ($payload['name'] ?? '')),
                'description' => trim((string) ($payload['description'] ?? '')) ?: null,
                'rate' => (float) ($payload['rate'] ?? 0),
                'slot_duration_minutes' => max(15, (int) ($payload['slot_duration_minutes'] ?? 60)),
                'capacity' => max(1, (int) ($payload['capacity'] ?? 1)),
                'is_active' => (bool) ($payload['is_active'] ?? true),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'unit.created',
                subject: "{$business->name} · {$unit->name}",
                newValues: [
                    'unit_id' => $unit->id,
                    'rate' => $unit->rate,
                    'slot_duration_minutes' => $unit->slot_duration_minutes,
                    'capacity' => $unit->capacity,
                    'is_active' => $unit->is_active,
                ],
            );

            return $unit;
        });
    }

    /**
     * Update a bookable unit's configuration.
     *
     * @param  array<string, mixed>  $payload
     */
    public function updateUnit(User $actor, BookableUnit $unit, array $payload): BookableUnit
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can edit bookable units from the admin console.');

        return DB::transaction(function () use ($actor, $unit, $payload): BookableUnit {
            $locked = BookableUnit::query()->with('business')->whereKey($unit->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name' => $locked->name,
                'rate' => $locked->rate,
                'slot_duration_minutes' => $locked->slot_duration_minutes,
                'capacity' => $locked->capacity,
                'is_active' => $locked->is_active,
            ];

            $locked->update([
                'name' => trim((string) ($payload['name'] ?? $locked->name)),
                'description' => array_key_exists('description', $payload)
                    ? (trim((string) $payload['description']) ?: null)
                    : $locked->description,
                'rate' => (float) ($payload['rate'] ?? $locked->rate),
                'slot_duration_minutes' => max(15, (int) ($payload['slot_duration_minutes'] ?? $locked->slot_duration_minutes)),
                'capacity' => max(1, (int) ($payload['capacity'] ?? $locked->capacity)),
                'is_active' => (bool) ($payload['is_active'] ?? $locked->is_active),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business,
                action: 'unit.updated',
                subject: "{$locked->business?->name} · {$locked->name}",
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'rate' => $locked->rate,
                    'slot_duration_minutes' => $locked->slot_duration_minutes,
                    'capacity' => $locked->capacity,
                    'is_active' => $locked->is_active,
                ],
            );

            return $locked->fresh();
        });
    }

    /**
     * Toggle a bookable unit between Active and Paused.
     */
    public function toggleUnitActive(User $actor, BookableUnit $unit): BookableUnit
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can toggle unit availability from the admin console.');

        return DB::transaction(function () use ($actor, $unit): BookableUnit {
            $locked = BookableUnit::query()->with('business')->whereKey($unit->id)->lockForUpdate()->firstOrFail();
            $wasActive = $locked->is_active;

            $locked->update([
                'is_active' => ! $wasActive,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business,
                action: 'unit.toggled',
                subject: "{$locked->business?->name} · {$locked->name}",
                oldValues: ['is_active' => $wasActive],
                newValues: ['is_active' => $locked->is_active],
            );

            return $locked->fresh();
        });
    }

    /**
     * Create and bind a new business_owner account to a partner business.
     */
    public function assignOwner(User $actor, Business $business, string $name, string $email, string $password): User
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can assign business owner accounts.');

        return DB::transaction(function () use ($actor, $business, $name, $email, $password): User {
            $owner = User::query()->create([
                'name' => trim($name),
                'email' => mb_strtolower(trim($email)),
                'password' => $password,
                'role' => UserRole::BusinessOwner,
                'business_id' => $business->id,
                'email_verified_at' => now(),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'owner.assigned',
                subject: "{$owner->name} ({$owner->email})",
                newValues: [
                    'owner_user_id' => $owner->id,
                    'email' => $owner->email,
                ],
            );

            return $owner;
        });
    }

    /**
     * Reset a business_owner account password without ever logging credentials.
     */
    public function resetOwnerPassword(User $actor, User $owner, string $newPassword): User
    {
        $this->assertSuperAdmin($actor, 'Only Super Admins can reset business owner passwords.');

        if (! $owner->isBusinessOwner()) {
            throw new AuthorizationException('Password resets here are restricted to Business Owner accounts.');
        }

        return DB::transaction(function () use ($actor, $owner, $newPassword): User {
            $locked = User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'password' => $newPassword,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked->business_id,
                action: 'owner.password_reset',
                subject: "{$locked->name} ({$locked->email})",
                newValues: [
                    'owner_user_id' => $locked->id,
                ],
            );

            return $locked->fresh();
        });
    }

    private function assertSuperAdmin(User $actor, string $message): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException($message);
        }
    }

    private function normalizeTime(string $time): string
    {
        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1) {
            return "{$trimmed}:00";
        }

        return $trimmed !== '' ? $trimmed : '06:00:00';
    }
}
