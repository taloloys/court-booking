<?php

namespace App\Http\Middleware;

use App\Enums\StaffPermission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasStaffPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            abort(403, 'Your account has been deactivated.');
        }

        $resolved = StaffPermission::tryFrom($permission);

        if ($resolved === null || ! $user->hasStaffPermission($resolved)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
