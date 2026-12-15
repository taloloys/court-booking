<?php

namespace App\Livewire\Account;

use App\Enums\StaffPermission;
use App\Models\User;
use App\Services\UserProfileService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class UserProfile extends Component
{
    public const MAX_REAUTH_ATTEMPTS = 5;

    public const REAUTH_DECAY_SECONDS = 300;

    #[Locked]
    public string $portal = 'owner';

    // Profile Information Form
    public string $name = '';

    public string $email = '';

    public string $emailCurrentPassword = '';

    // Change Password Form
    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public ?string $profileStatus = null;

    public ?string $passwordStatus = null;

    public function mount(): void
    {
        if (request()->routeIs('admin.*')) {
            $this->portal = 'admin';
        } elseif (request()->routeIs('owner.*')) {
            $this->portal = 'owner';
        } else {
            $this->portal = auth()->user()?->isSuperAdmin() ? 'admin' : 'owner';
        }

        $actor = $this->authorizeSelfAction();
        $this->name = $actor->name;
        $this->email = $actor->email;
    }

    public function saveProfile(UserProfileService $profileService): void
    {
        $actor = $this->authorizeSelfAction();
        $this->profileStatus = null;
        $this->resetErrorBag(['name', 'email', 'emailCurrentPassword']);

        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));
        $emailChanged = $this->email !== mb_strtolower($actor->email);

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];

        if ($emailChanged) {
            $rules['emailCurrentPassword'] = ['required', 'string'];
        }

        $this->validate($rules, [
            'emailCurrentPassword.required' => 'Enter your current password to confirm changing your login email.',
        ]);

        $rateKey = $this->reauthThrottleKey($actor);
        if ($emailChanged && RateLimiter::tooManyAttempts($rateKey, self::MAX_REAUTH_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->emailCurrentPassword = '';
            $this->addError('emailCurrentPassword', "Too many failed password checks. Please wait {$seconds} seconds.");

            return;
        }

        try {
            $result = $profileService->updateProfile(
                actor: $actor,
                name: $this->name,
                email: $this->email,
                currentPassword: $emailChanged ? $this->emailCurrentPassword : null,
            );

            if ($emailChanged) {
                RateLimiter::clear($rateKey);
            }

            /** @var User $updated */
            $updated = $result['user'];
            Auth::guard('web')->setUser($updated);

            $this->name = $updated->name;
            $this->email = $updated->email;
            $this->emailCurrentPassword = '';

            if ($result['changed']) {
                $this->profileStatus = $result['email_changed']
                    ? 'Profile and login email updated.'
                    : 'Display name updated.';
                $this->dispatch('rally-toast', message: $this->profileStatus);
            } else {
                $this->profileStatus = 'No changes to save.';
            }
        } catch (InvalidArgumentException $e) {
            RateLimiter::hit($rateKey, self::REAUTH_DECAY_SECONDS);
            $this->emailCurrentPassword = '';
            $this->addError('emailCurrentPassword', $e->getMessage());
        } catch (DomainException $e) {
            $this->emailCurrentPassword = '';
            $this->addError('email', $e->getMessage());
        }
    }

    public function changePassword(UserProfileService $profileService): void
    {
        $actor = $this->authorizeSelfAction();
        $this->passwordStatus = null;
        $this->resetErrorBag(['currentPassword', 'newPassword', 'newPasswordConfirmation']);

        $rateKey = $this->reauthThrottleKey($actor);
        if (RateLimiter::tooManyAttempts($rateKey, self::MAX_REAUTH_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->clearPasswordInputs();
            $this->addError('currentPassword', "Too many failed password attempts. Please wait {$seconds} seconds.");

            return;
        }

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8', 'max:128', 'same:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required', 'string'],
        ], [
            'newPassword.same' => 'The new password confirmation does not match.',
        ]);

        try {
            $currentSessionId = request()->hasSession() ? request()->session()->getId() : null;
            $result = $profileService->updatePassword(
                actor: $actor,
                currentPassword: $this->currentPassword,
                newPassword: $this->newPassword,
                currentSessionId: $currentSessionId,
            );

            RateLimiter::clear($rateKey);

            /** @var User $updated */
            $updated = $result['user'];
            Auth::guard('web')->setUser($updated);

            if (request()->hasSession()) {
                request()->session()->put([
                    'password_hash_web' => $updated->getAuthPassword(),
                    'auth.user_id' => $updated->id,
                    'auth.password_hash' => $updated->getAuthPassword(),
                ]);
                request()->session()->regenerate();
            }

            $this->clearPasswordInputs();
            $revoked = (int) $result['other_sessions_revoked'];
            $this->passwordStatus = $revoked > 0
                ? "Password updated and {$revoked} other active ".($revoked === 1 ? 'session' : 'sessions').' signed out.'
                : 'Password updated. All other remembered devices have been invalidated.';

            $this->dispatch('rally-toast', message: 'Password updated securely.');
        } catch (InvalidArgumentException $e) {
            RateLimiter::hit($rateKey, self::REAUTH_DECAY_SECONDS);
            $this->currentPassword = '';
            $this->addError('currentPassword', $e->getMessage());
        } catch (DomainException $e) {
            $this->newPassword = '';
            $this->newPasswordConfirmation = '';
            $this->addError('newPassword', $e->getMessage());
        }
    }

    public function render(): View
    {
        $actor = $this->authorizeSelfAction();
        $business = $actor->business?->loadMissing('businessCategory');
        $isOwnerOrAdmin = $actor->isBusinessOwner() || $actor->isSuperAdmin();
        $emailChanged = mb_strtolower(trim($this->email)) !== mb_strtolower($actor->email);

        $staffPermissions = [];
        if ($actor->isBusinessStaff()) {
            $enabled = $actor->effectiveStaffPermissions();
            foreach (StaffPermission::cases() as $perm) {
                $staffPermissions[] = [
                    'label' => $perm->label(),
                    'description' => $perm->description(),
                    'enabled' => in_array($perm->value, $enabled, true),
                    'sensitive' => $perm->isSensitiveOptIn(),
                ];
            }
        }

        return view('livewire.account.user-profile', [
            'actor' => $actor,
            'business' => $business,
            'emailChanged' => $emailChanged,
            'staffPermissions' => $staffPermissions,
        ])->layoutData([
            'portal' => $this->portal,
            'title' => 'Account & Profile Settings | myreservation.space',
            'businessName' => $this->portal === 'admin'
                ? 'All Partner Businesses'
                : ($business?->name ?? 'Partner Business'),
            'subscriptionBadge' => ($this->portal === 'owner' && $isOwnerOrAdmin && $business !== null)
                ? $business->subscriptionBadgeText()
                : null,
        ]);
    }

    private function authorizeSelfAction(): User
    {
        /** @var User|null $actor */
        $actor = auth()->user()?->fresh();

        if (! $actor instanceof User || ! $actor->isActive()) {
            abort(403, 'Your account is no longer active.');
        }

        if ($this->portal === 'admin' && ! $actor->isSuperAdmin()) {
            abort(403, 'Only Super Admins can access the admin profile portal.');
        }

        if ($this->portal === 'owner' && ! $actor->isSuperAdmin()) {
            if (! $actor->isBusinessMember() || $actor->business_id === null) {
                abort(403, 'No business is assigned to this account.');
            }

            if ($actor->business?->isSubscriptionSuspended()) {
                abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
            }
        }

        return $actor;
    }

    private function reauthThrottleKey(User $actor): string
    {
        return 'profile:reauth:'.$actor->id;
    }

    private function clearPasswordInputs(): void
    {
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
    }
}
