<?php

namespace App\Http\Middleware;

use App\Enums\StaffPermission;
use App\Models\Business;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerHasBusinessAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            abort(403, 'Your account has been deactivated.');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (! $user->isBusinessMember() || $user->business_id === null) {
            abort(403, 'No business is assigned to this account.');
        }

        $routeBusiness = $request->route('business');

        if ($routeBusiness instanceof Business && ! $user->canOperateBusiness($routeBusiness)) {
            abort(403, 'You may only access your assigned business.');
        }

        if (is_numeric($routeBusiness) && ! $user->canOperateBusiness((int) $routeBusiness)) {
            abort(403, 'You may only access your assigned business.');
        }

        return $next($request);
    }

    /**
     * Fail-closed alias for administrative and financial business management (Owner & Super Admin only).
     *
     * @throws AuthorizationException
     */
    public static function assertCanAccessBusiness(User $user, Business|int $business): void
    {
        self::assertCanManageBusiness($user, $business);
    }

    /**
     * Require Business Owner (for that business) or Super Admin authority.
     *
     * @throws AuthorizationException
     */
    public static function assertCanManageBusiness(User $user, Business|int $business): void
    {
        $actor = self::resolveFreshActor($user);

        if (! $actor->canManageBusiness($business)) {
            throw new AuthorizationException('You do not have permission to manage this business.');
        }
    }

    /**
     * Require active Business Owner, assigned Business Staff, or Super Admin authority.
     *
     * @throws AuthorizationException
     */
    public static function assertCanOperateBusiness(User $user, Business|int $business): void
    {
        $actor = self::resolveFreshActor($user);

        if (! $actor->canOperateBusiness($business)) {
            throw new AuthorizationException('You do not have permission to access operations for this business.');
        }
    }

    /**
     * Require active business access AND a specific granular operational permission.
     *
     * @throws AuthorizationException
     */
    public static function assertCanPerformAction(User $user, Business|int $business, StaffPermission $permission): void
    {
        $actor = self::resolveFreshActor($user);

        if (! $actor->canPerformBusinessAction($business, $permission)) {
            throw new AuthorizationException("You do not have the \"{$permission->label()}\" permission for this business.");
        }
    }

    /**
     * @throws AuthorizationException
     */
    private static function resolveFreshActor(User $user): User
    {
        if (! $user->exists) {
            return $user;
        }

        $fresh = $user->fresh();
        if (! $fresh instanceof User) {
            throw new AuthorizationException('Your account is no longer active.');
        }

        return $fresh;
    }
}
