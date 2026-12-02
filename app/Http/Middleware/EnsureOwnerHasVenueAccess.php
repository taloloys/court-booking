<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\Venue;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerHasVenueAccess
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

        if (! $user->isCourtOwner() || $user->venue_id === null) {
            abort(403, 'No venue is assigned to this Court Owner account.');
        }

        $routeVenue = $request->route('venue');

        if ($routeVenue instanceof Venue && ! $user->canAccessVenue($routeVenue)) {
            abort(403, 'You may only access your assigned venue.');
        }

        if (is_numeric($routeVenue) && ! $user->canAccessVenue((int) $routeVenue)) {
            abort(403, 'You may only access your assigned venue.');
        }

        return $next($request);
    }

    /**
     * Server-side multi-tenant venue authorization check for services and Livewire actions.
     *
     * @throws AuthorizationException
     */
    public static function assertCanAccessVenue(User $user, Venue|int $venue): void
    {
        if (! $user->canAccessVenue($venue)) {
            throw new AuthorizationException('You do not have permission to manage this venue.');
        }
    }
}
