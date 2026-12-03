<?php

namespace App\Http\Middleware;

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

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (! $user->isBusinessOwner() || $user->business_id === null) {
            abort(403, 'No business is assigned to this Business Owner account.');
        }

        $routeBusiness = $request->route('business');

        if ($routeBusiness instanceof Business && ! $user->canAccessBusiness($routeBusiness)) {
            abort(403, 'You may only access your assigned business.');
        }

        if (is_numeric($routeBusiness) && ! $user->canAccessBusiness((int) $routeBusiness)) {
            abort(403, 'You may only access your assigned business.');
        }

        return $next($request);
    }

    /**
     * Server-side multi-tenant business authorization check for services and Livewire actions.
     *
     * @throws AuthorizationException
     */
    public static function assertCanAccessBusiness(User $user, Business|int $business): void
    {
        if (! $user->canAccessBusiness($business)) {
            throw new AuthorizationException('You do not have permission to manage this business.');
        }
    }
}
