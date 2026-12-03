<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessSubscriptionActive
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

        $business = $user->business;

        if ($business === null) {
            abort(403, 'No business is assigned to this Business Owner account.');
        }

        if ($business->isSubscriptionSuspended()) {
            return redirect()->route('owner.billing-locked');
        }

        return $next($request);
    }
}
