<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $userRole = $user->role?->value;

        if ($userRole === null || ! in_array($userRole, $roles, true)) {
            abort(403, 'You do not have permission to access this portal.');
        }

        return $next($request);
    }
}
