<?php

namespace App\Services;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\User;
use App\Models\UserNotification;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessUserService
{
    public const MAX_STAFF_PER_BUSINESS = 25;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Business Owner creates a business_staff account strictly scoped to their own business.
     *
     * @param  array<int, string>|null  $permissions
     */
    public function createStaff(
        User $actor,
        Business $business,
        string $name,
        string $email,
        string $password,
        ?array $permissions = null,
    ): User {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business);

        $cleanName = trim($name);
        $normalizedEmail = $this->normalizeEmail($email);
        $resolvedPermissions = $permissions === null
            ? StaffPermission::defaultValues()
            : StaffPermission::sanitize($permissions);

        return DB::transaction(function () use ($actor, $business, $cleanName, $normalizedEmail, $password, $resolvedPermissions): User {
            $lockedBusiness = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $staffCount = User::query()
                ->where('business_id', $lockedBusiness->id)
                ->where('role', UserRole::BusinessStaff->value)
                ->where('is_active', true)
                ->count();

            if ($staffCount >= self::MAX_STAFF_PER_BUSINESS) {
                throw new DomainException('This business has reached the maximum limit of '.self::MAX_STAFF_PER_BUSINESS.' active staff accounts.');
            }

            $this->assertEmailAvailable($normalizedEmail);

            $staff = User::query()->create([
                'name' => $cleanName,
                'email' => $normalizedEmail,
                'password' => $password,
                'role' => UserRole::BusinessStaff,
                'business_id' => $lockedBusiness->id,
                'is_active' => true,
                'deactivated_at' => null,
                'staff_permissions' => $resolvedPermissions,
                'email_verified_at' => now(),
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $lockedBusiness,
                action: 'staff.created',
                subject: "{$staff->name} ({$staff->email})",
                newValues: [
                    'staff_user_id' => $staff->id,
                    'email' => $staff->email,
                    'staff_permissions' => $resolvedPermissions,
                ],
            );

            $this->notificationService->notifyUser(
                user: $staff,
                type: 'staff.welcome',
                title: "Welcome to {$lockedBusiness->name}",
                body: 'Your Business Staff workspace account is active. Review your permissions and today\'s agenda anytime.',
                actionUrl: '/owner',
                severity: UserNotification::SEVERITY_SUCCESS,
                business: $lockedBusiness,
            );

            return $staff->fresh();
        });
    }

    /**
     * Business Owner updates profile details (and optionally permissions) for a staff member in their business.
     *
     * @param  array<int, string>|null  $permissions
     */
    public function updateStaff(
        User $actor,
        Business $business,
        User $target,
        string $name,
        string $email,
        ?array $permissions = null,
    ): User {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business);

        $cleanName = trim($name);
        $normalizedEmail = $this->normalizeEmail($email);

        return DB::transaction(function () use ($actor, $business, $target, $cleanName, $normalizedEmail, $permissions): User {
            $locked = $this->lockManageableStaff($actor, $business, $target);
            $this->assertEmailAvailable($normalizedEmail, $locked->id);

            $oldValues = [
                'name' => $locked->name,
                'email' => $locked->email,
                'staff_permissions' => $locked->effectiveStaffPermissions(),
            ];

            $updates = [
                'name' => $cleanName,
                'email' => $normalizedEmail,
            ];

            if ($permissions !== null) {
                $updates['staff_permissions'] = StaffPermission::sanitize($permissions);
            }

            $locked->update($updates);

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'staff.updated',
                subject: "{$locked->name} ({$locked->email})",
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'email' => $locked->email,
                    'staff_permissions' => $locked->effectiveStaffPermissions(),
                ],
            );

            if ($permissions !== null && $oldValues['staff_permissions'] !== $locked->effectiveStaffPermissions()) {
                $count = count($locked->effectiveStaffPermissions());
                $this->notificationService->notifyUser(
                    user: $locked,
                    type: 'staff.permissions_updated',
                    title: 'Your Staff Permissions Updated',
                    body: "{$actor->name} updated your operational access for {$business->name} ({$count} ".($count === 1 ? 'permission' : 'permissions').' enabled).',
                    actionUrl: '/owner/profile',
                    severity: UserNotification::SEVERITY_INFO,
                    business: $business,
                );
            }

            return $locked->fresh();
        });
    }

    /**
     * Business Owner updates granular operational permissions for a staff member in their business.
     *
     * @param  array<int, string>  $permissions
     */
    public function updateStaffPermissions(
        User $actor,
        Business $business,
        User $target,
        array $permissions,
    ): User {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business);

        $sanitized = StaffPermission::sanitize($permissions);

        return DB::transaction(function () use ($actor, $business, $target, $sanitized): User {
            $locked = $this->lockManageableStaff($actor, $business, $target);
            $oldPermissions = $locked->effectiveStaffPermissions();

            $locked->update([
                'staff_permissions' => $sanitized,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'staff.permissions_updated',
                subject: "{$locked->name} ({$locked->email})",
                oldValues: ['staff_permissions' => $oldPermissions],
                newValues: ['staff_permissions' => $sanitized],
            );

            $this->notificationService->notifyUser(
                user: $locked,
                type: 'staff.permissions_updated',
                title: 'Your Staff Permissions Updated',
                body: "{$actor->name} updated your operational access for {$business->name} (".count($sanitized).' '.(count($sanitized) === 1 ? 'permission' : 'permissions').' enabled).',
                actionUrl: '/owner/profile',
                severity: UserNotification::SEVERITY_INFO,
                business: $business,
            );

            return $locked->fresh();
        });
    }

    /**
     * Business Owner resets a staff member's password and immediately revokes all active sessions.
     */
    public function resetStaffPassword(
        User $actor,
        Business $business,
        User $target,
        string $newPassword,
    ): User {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business);

        return DB::transaction(function () use ($actor, $business, $target, $newPassword): User {
            $locked = $this->lockManageableStaff($actor, $business, $target);

            $locked->update([
                'password' => $newPassword,
            ]);

            $this->revokeSessions($locked);

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'staff.password_reset',
                subject: "{$locked->name} ({$locked->email})",
                newValues: ['staff_user_id' => $locked->id],
            );

            return $locked->fresh();
        });
    }

    /**
     * Business Owner activates or deactivates a staff account, revoking sessions on deactivation.
     */
    public function setStaffActive(
        User $actor,
        Business $business,
        User $target,
        bool $active,
    ): User {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business);

        return DB::transaction(function () use ($actor, $business, $target, $active): User {
            $locked = $this->lockManageableStaff($actor, $business, $target);
            $wasActive = $locked->isActive();

            $locked->update([
                'is_active' => $active,
                'deactivated_at' => $active ? null : now(),
            ]);

            if (! $active) {
                $this->revokeSessions($locked);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: $active ? 'staff.reactivated' : 'staff.deactivated',
                subject: "{$locked->name} ({$locked->email})",
                oldValues: ['is_active' => $wasActive],
                newValues: ['is_active' => $active, 'staff_user_id' => $locked->id],
            );

            if ($active && ! $wasActive) {
                $this->notificationService->notifyUser(
                    user: $locked,
                    type: 'staff.reactivated',
                    title: 'Your Staff Access Was Restored',
                    body: "{$actor->name} reactivated your staff access for {$business->name}.",
                    actionUrl: '/owner',
                    severity: UserNotification::SEVERITY_SUCCESS,
                    business: $business,
                );
            }

            return $locked->fresh();
        });
    }

    /**
     * Super Admin creates a Business Owner or Business Staff profile for a partner business.
     *
     * @param  array<int, string>|null  $permissions
     */
    public function createBusinessUser(
        User $actor,
        Business $business,
        UserRole $role,
        string $name,
        string $email,
        string $password,
        ?array $permissions = null,
    ): User {
        $this->assertSuperAdmin($actor, 'Only Super Admins can create business team profiles.');

        if (! $role->isBusinessTier()) {
            throw new AuthorizationException('Only Business Owner or Business Staff roles can be assigned to a business.');
        }

        $cleanName = trim($name);
        $normalizedEmail = $this->normalizeEmail($email);
        $resolvedPermissions = $role === UserRole::BusinessStaff
            ? ($permissions === null ? StaffPermission::defaultValues() : StaffPermission::sanitize($permissions))
            : null;

        return DB::transaction(function () use ($actor, $business, $role, $cleanName, $normalizedEmail, $password, $resolvedPermissions): User {
            $lockedBusiness = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            if ($role === UserRole::BusinessStaff) {
                $staffCount = User::query()
                    ->where('business_id', $lockedBusiness->id)
                    ->where('role', UserRole::BusinessStaff->value)
                    ->count();

                if ($staffCount >= self::MAX_STAFF_PER_BUSINESS) {
                    throw new DomainException('This business has reached the maximum limit of '.self::MAX_STAFF_PER_BUSINESS.' staff accounts.');
                }
            }

            $this->assertEmailAvailable($normalizedEmail);

            $user = User::query()->create([
                'name' => $cleanName,
                'email' => $normalizedEmail,
                'password' => $password,
                'role' => $role,
                'business_id' => $lockedBusiness->id,
                'is_active' => true,
                'deactivated_at' => null,
                'staff_permissions' => $resolvedPermissions,
                'email_verified_at' => now(),
            ]);

            if ($role === UserRole::BusinessOwner) {
                $this->auditLogger->log(
                    user: $actor,
                    business: $lockedBusiness,
                    action: 'owner.assigned',
                    subject: "{$user->name} ({$user->email})",
                    newValues: [
                        'owner_user_id' => $user->id,
                        'email' => $user->email,
                    ],
                );
            } else {
                $this->auditLogger->log(
                    user: $actor,
                    business: $lockedBusiness,
                    action: 'staff.created',
                    subject: "{$user->name} ({$user->email})",
                    newValues: [
                        'staff_user_id' => $user->id,
                        'email' => $user->email,
                        'staff_permissions' => $resolvedPermissions,
                    ],
                );
            }

            $this->notificationService->notifyUser(
                user: $user,
                type: 'account.assigned',
                title: "Welcome to {$lockedBusiness->name}",
                body: "You've been assigned as {$role->label()} for {$lockedBusiness->name}.",
                actionUrl: '/owner',
                severity: UserNotification::SEVERITY_SUCCESS,
                business: $lockedBusiness,
            );

            return $user->fresh();
        });
    }

    /**
     * Super Admin updates a business team user's name, email, role (Owner <-> Staff), and staff permissions.
     *
     * @param  array<int, string>|null  $permissions
     */
    public function updateBusinessUser(
        User $actor,
        Business $business,
        User $target,
        string $name,
        string $email,
        UserRole $role,
        ?array $permissions = null,
    ): User {
        $this->assertSuperAdmin($actor, 'Only Super Admins can edit business team profiles.');

        if (! $role->isBusinessTier()) {
            throw new AuthorizationException('Target role must be Business Owner or Business Staff.');
        }

        $cleanName = trim($name);
        $normalizedEmail = $this->normalizeEmail($email);

        return DB::transaction(function () use ($actor, $business, $target, $cleanName, $normalizedEmail, $role, $permissions): User {
            $locked = $this->lockBusinessMemberForAdmin($business, $target);
            $this->assertEmailAvailable($normalizedEmail, $locked->id);

            $wasOwner = $locked->isBusinessOwner();
            $oldValues = [
                'name' => $locked->name,
                'email' => $locked->email,
                'role' => $locked->role?->value,
                'staff_permissions' => $locked->staff_permissions,
            ];

            $resolvedPermissions = match ($role) {
                UserRole::BusinessOwner => null,
                UserRole::BusinessStaff => $permissions === null
                    ? ($locked->staff_permissions !== null ? StaffPermission::sanitize($locked->staff_permissions) : StaffPermission::defaultValues())
                    : StaffPermission::sanitize($permissions),
                default => null,
            };

            $locked->update([
                'name' => $cleanName,
                'email' => $normalizedEmail,
                'role' => $role,
                'staff_permissions' => $resolvedPermissions,
            ]);

            if ($wasOwner && $role === UserRole::BusinessStaff) {
                $this->revokeSessions($locked);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: 'business_user.updated',
                subject: "{$locked->name} ({$locked->email})",
                oldValues: $oldValues,
                newValues: [
                    'name' => $locked->name,
                    'email' => $locked->email,
                    'role' => $role->value,
                    'staff_permissions' => $resolvedPermissions,
                ],
            );

            if ($oldValues['role'] !== $role->value || $oldValues['staff_permissions'] !== $resolvedPermissions) {
                $this->notificationService->notifyUser(
                    user: $locked,
                    type: 'business_user.updated',
                    title: 'Account Role or Access Updated',
                    body: "Your profile at {$business->name} was updated to {$role->label()}.",
                    actionUrl: '/owner/profile',
                    severity: UserNotification::SEVERITY_INFO,
                    business: $business,
                );
            }

            return $locked->fresh();
        });
    }

    /**
     * Super Admin resets password for a Business Owner or Business Staff member without logging secrets.
     */
    public function resetBusinessUserPassword(
        User $actor,
        Business $business,
        User $target,
        string $newPassword,
    ): User {
        $this->assertSuperAdmin($actor, 'Only Super Admins can reset business user passwords.');

        return DB::transaction(function () use ($actor, $business, $target, $newPassword): User {
            $locked = $this->lockBusinessMemberForAdmin($business, $target);

            $locked->update([
                'password' => $newPassword,
            ]);

            $this->revokeSessions($locked);

            $isOwner = $locked->isBusinessOwner();
            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: $isOwner ? 'owner.password_reset' : 'staff.password_reset',
                subject: "{$locked->name} ({$locked->email})",
                newValues: [
                    ($isOwner ? 'owner_user_id' : 'staff_user_id') => $locked->id,
                ],
            );

            return $locked->fresh();
        });
    }

    /**
     * Super Admin activates or deactivates a Business Owner or Business Staff account.
     */
    public function setBusinessUserActive(
        User $actor,
        Business $business,
        User $target,
        bool $active,
    ): User {
        $this->assertSuperAdmin($actor, 'Only Super Admins can change business user status.');

        return DB::transaction(function () use ($actor, $business, $target, $active): User {
            $locked = $this->lockBusinessMemberForAdmin($business, $target);

            if ($locked->id === $actor->id) {
                throw new AuthorizationException('You cannot deactivate your own account.');
            }

            $wasActive = $locked->isActive();

            $locked->update([
                'is_active' => $active,
                'deactivated_at' => $active ? null : now(),
            ]);

            if (! $active) {
                $this->revokeSessions($locked);
            }

            $this->auditLogger->log(
                user: $actor,
                business: $business,
                action: $active ? 'business_user.reactivated' : 'business_user.deactivated',
                subject: "{$locked->name} ({$locked->email})",
                oldValues: ['is_active' => $wasActive],
                newValues: [
                    'is_active' => $active,
                    'user_id' => $locked->id,
                    'role' => $locked->role?->value,
                ],
            );

            return $locked->fresh();
        });
    }

    private function lockManageableStaff(User $actor, Business $business, User $target): User
    {
        $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

        if ($locked->business_id !== $business->id || ! $locked->isBusinessStaff() || $locked->id === $actor->id) {
            throw new AuthorizationException('You may only manage staff accounts assigned to your business.');
        }

        return $locked;
    }

    private function lockBusinessMemberForAdmin(Business $business, User $target): User
    {
        $locked = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();

        if ($locked->isSuperAdmin() || $locked->business_id !== $business->id || ! $locked->isBusinessMember()) {
            throw new AuthorizationException('Target user does not belong to this business team.');
        }

        return $locked;
    }

    private function revokeSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }

    private function assertEmailAvailable(string $normalizedEmail, ?int $ignoreUserId = null): void
    {
        $query = User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail]);
        if ($ignoreUserId !== null) {
            $query->where('id', '!=', $ignoreUserId);
        }

        if ($query->exists()) {
            throw new DomainException('That email address is already registered.');
        }
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function assertSuperAdmin(User $actor, string $message): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException($message);
        }
    }
}
