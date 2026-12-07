<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class UserProfileService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Update the authenticated user's own display name and email.
     * Changing email requires verifying the user's current password to prevent session-hijack account takeover.
     *
     * @return array{user: User, changed: bool, email_changed: bool}
     */
    public function updateProfile(
        User $actor,
        string $name,
        string $email,
        ?string $currentPassword = null,
    ): array {
        $cleanName = trim($name);
        if ($cleanName === '') {
            throw new DomainException('Display name cannot be blank.');
        }

        $normalizedEmail = mb_strtolower(trim($email));

        try {
            return DB::transaction(function () use ($actor, $cleanName, $normalizedEmail, $currentPassword): array {
                $locked = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isActive()) {
                    throw new AuthorizationException('Your account is no longer active.');
                }

                $nameChanged = $cleanName !== $locked->name;
                $emailChanged = $normalizedEmail !== mb_strtolower($locked->email);

                if (! $nameChanged && ! $emailChanged) {
                    return [
                        'user' => $locked,
                        'changed' => false,
                        'email_changed' => false,
                    ];
                }

                if ($emailChanged) {
                    if ($currentPassword === null || $currentPassword === '' || ! Hash::check($currentPassword, $locked->password)) {
                        throw new InvalidArgumentException('Your current password is incorrect.');
                    }

                    $duplicateExists = User::query()
                        ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                        ->where('id', '!=', $locked->id)
                        ->exists();

                    if ($duplicateExists) {
                        throw new DomainException('That email address is already registered.');
                    }
                }

                $oldValues = [
                    'name' => $locked->name,
                    'email' => $locked->email,
                ];

                $locked->forceFill([
                    'name' => $cleanName,
                    'email' => $normalizedEmail,
                ])->save();

                $this->auditLogger->log(
                    user: $locked,
                    business: $locked->business_id,
                    action: 'profile.updated',
                    subject: "{$locked->name} ({$locked->email})",
                    oldValues: $oldValues,
                    newValues: [
                        'name' => $locked->name,
                        'email' => $locked->email,
                    ],
                );

                return [
                    'user' => $locked->fresh(),
                    'changed' => true,
                    'email_changed' => $emailChanged,
                ];
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if (in_array($sqlState, ['23000', '23505'], true)) {
                throw new DomainException('That email address is already registered.');
            }

            throw $e;
        }
    }

    /**
     * Update the authenticated user's own password, rotate remember_token,
     * and revoke all other active database sessions without logging any secret.
     *
     * @return array{user: User, other_sessions_revoked: int}
     */
    public function updatePassword(
        User $actor,
        string $currentPassword,
        string $newPassword,
        ?string $currentSessionId = null,
    ): array {
        return DB::transaction(function () use ($actor, $currentPassword, $newPassword, $currentSessionId): array {
            $locked = User::query()->whereKey($actor->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                throw new AuthorizationException('Your account is no longer active.');
            }

            if (! Hash::check($currentPassword, $locked->password)) {
                throw new InvalidArgumentException('Your current password is incorrect.');
            }

            if (Hash::check($newPassword, $locked->password)) {
                throw new DomainException('Your new password must be different from your current password.');
            }

            $locked->forceFill([
                'password' => $newPassword,
                'remember_token' => Str::random(60),
            ])->save();

            $revokedCount = 0;
            if (config('session.driver') === 'database') {
                $revokedCount = DB::table((string) config('session.table', 'sessions'))
                    ->where('user_id', $locked->id)
                    ->when(
                        $currentSessionId !== null && $currentSessionId !== '',
                        fn ($q) => $q->where('id', '!=', $currentSessionId),
                    )
                    ->delete();
            }

            $this->auditLogger->log(
                user: $locked,
                business: $locked->business_id,
                action: 'profile.password_updated',
                subject: "{$locked->name} ({$locked->email})",
                newValues: [
                    'user_id' => $locked->id,
                    'other_sessions_revoked' => $revokedCount,
                ],
            );

            return [
                'user' => $locked->fresh(),
                'other_sessions_revoked' => $revokedCount,
            ];
        });
    }
}
