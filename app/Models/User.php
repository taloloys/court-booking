<?php

namespace App\Models;

use App\Enums\StaffPermission;
use App\Enums\ThemePreset;
use App\Enums\UserRole;
use App\Notifications\BrandedResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'business_id', 'is_active', 'deactivated_at', 'staff_permissions', 'theme_preset', 'theme_mode'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
            'staff_permissions' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isBusinessOwner(): bool
    {
        return $this->role === UserRole::BusinessOwner;
    }

    public function isBusinessStaff(): bool
    {
        return $this->role === UserRole::BusinessStaff;
    }

    public function isBusinessMember(): bool
    {
        return $this->isBusinessOwner() || $this->isBusinessStaff();
    }

    public function resolvedThemePreset(): string
    {
        $preset = is_string($this->theme_preset) ? $this->theme_preset : '';

        return in_array($preset, ThemePreset::values(), true)
            ? $preset
            : ThemePreset::Plum->value;
    }

    public function resolvedThemeMode(): ?string
    {
        return in_array($this->theme_mode, ['light', 'dark'], true)
            ? $this->theme_mode
            : null;
    }

    public function canManageBusiness(Business|int $business): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isBusinessOwner() || $this->business_id === null) {
            return false;
        }

        $targetBusinessId = $business instanceof Business ? $business->id : $business;

        return $this->business_id === $targetBusinessId;
    }

    public function canOperateBusiness(Business|int $business): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isBusinessMember() || $this->business_id === null) {
            return false;
        }

        $targetBusinessId = $business instanceof Business ? $business->id : $business;

        return $this->business_id === $targetBusinessId;
    }

    /**
     * Fail-closed alias for administrative/financial business management.
     */
    public function canAccessBusiness(Business|int $business): bool
    {
        return $this->canManageBusiness($business);
    }

    /**
     * @return array<int, string>
     */
    public function effectiveStaffPermissions(): array
    {
        if (! $this->isActive()) {
            return [];
        }

        if ($this->isSuperAdmin() || $this->isBusinessOwner()) {
            return StaffPermission::values();
        }

        if (! $this->isBusinessStaff()) {
            return [];
        }

        if ($this->staff_permissions === null) {
            return StaffPermission::defaultValues();
        }

        return StaffPermission::sanitize($this->staff_permissions);
    }

    public function hasStaffPermission(StaffPermission|string $permission): bool
    {
        $resolved = $permission instanceof StaffPermission
            ? $permission
            : StaffPermission::tryFrom($permission);

        if ($resolved === null) {
            return false;
        }

        return in_array($resolved->value, $this->effectiveStaffPermissions(), true);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new BrandedResetPasswordNotification($token));
    }

    public function canPerformBusinessAction(Business|int $business, StaffPermission|string $permission): bool
    {
        return $this->canOperateBusiness($business) && $this->hasStaffPermission($permission);
    }
}
