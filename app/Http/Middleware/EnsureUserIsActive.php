<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $freshUser = $user instanceof User ? $user->fresh() : null;

        if ($freshUser === null || ! $freshUser->isActive()) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                abort(403, 'Your account has been deactivated.');
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Your account is no longer active. Please contact your administrator.',
                ]);
        }

        Auth::guard('web')->setUser($freshUser);

        return $next($request);
    }
}
