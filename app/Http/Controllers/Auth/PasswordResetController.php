<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function createLink(): View
    {
        return view('auth.forgot-password');
    }

    public function storeLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        // Only dispatch reset links for active accounts, while always returning
        // a neutral success message to prevent account enumeration.
        if ($user !== null && $user->isActive()) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return back()->with(
            'status',
            'If an active staff or owner account matches that email, a password reset link has been sent. Check your inbox or contact your Super Admin if you need immediate access.'
        );
    }

    public function createReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function storeReset(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', 'max:128', PasswordRule::min(8)],
        ]);

        $email = mb_strtolower(trim($validated['email']));

        $targetUser = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (
            $targetUser !== null
            && ! $targetUser->isActive()
            && Password::broker()->tokenExists($targetUser, $validated['token'])
        ) {
            Password::broker()->deleteToken($targetUser);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This account has been deactivated. Contact your Business Owner or Super Admin.']);
        }

        $status = Password::reset(
            [
                'token' => $validated['token'],
                'email' => $targetUser?->email ?? $email,
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function (User $user, string $password) use ($auditLogger): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::table((string) config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->delete();
                }

                event(new PasswordReset($user));

                $auditLogger->log(
                    user: $user,
                    business: $user->business,
                    action: 'auth.password_reset',
                    subject: $user->email,
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Your password has been reset. You can now sign in with your new password.');
    }
}
