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

        if ($request->hasSession()) {
            $sessionUserId = $request->session()->get('auth.user_id');
            $sessionPasswordHash = $request->session()->get('auth.password_hash');

            if (
                $sessionUserId === $freshUser->id
                && is_string($sessionPasswordHash)
                && $sessionPasswordHash !== ''
                && ! hash_equals($sessionPasswordHash, (string) $freshUser->getAuthPassword())
            ) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                    abort(401, 'Your password was changed. Please sign in again.');
                }

                return redirect()
                    ->route('login')
                    ->withErrors([
                        'email' => 'Your password was changed. Please sign in again.',
                    ]);
            }
        }

        Auth::guard('web')->setUser($freshUser);

        return $next($request);
    }
}
