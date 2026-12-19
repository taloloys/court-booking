<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\LoginCaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly LoginCaptchaService $captchaService,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            return $this->redirectToPortal($user);
        }

        $ipKey = 'login:ip:'.($request->ip() ?? 'unknown');
        $lockoutSeconds = RateLimiter::tooManyAttempts($ipKey, LoginRequest::MAX_IP_ATTEMPTS)
            ? RateLimiter::availableIn($ipKey)
            : 0;

        return view('auth.login', [
            'captchaEnabled' => $this->captchaService->isEnabled(),
            'recaptchaEnabled' => $this->captchaService->isEnabled() && $this->captchaService->isGoogleRecaptchaConfigured(),
            'recaptchaSiteKey' => $this->captchaService->googleSiteKey(),
            'lockoutSeconds' => $lockoutSeconds,
        ]);
    }

    /**
     * Issue a fresh self-hosted ALTCHA Proof-of-Work challenge for the login form.
     */
    public function captchaChallenge(): JsonResponse
    {
        abort_if(
            ! $this->captchaService->isEnabled() || $this->captchaService->isGoogleRecaptchaConfigured(),
            404,
        );

        return response()->json($this->captchaService->createAltchaChallenge(), 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        $request->session()->put([
            'auth.user_id' => $user->id,
            'auth.password_hash' => $user->getAuthPassword(),
        ]);

        $request->session()->flash('myres_alert', [
            'type' => 'welcome',
            'title' => 'Successfully Logged In',
            'message' => "Welcome back, {$user->name}!",
        ]);

        return $this->redirectToPortal($user);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('myres_alert', [
            'type' => 'info',
            'title' => 'Signed Out',
            'message' => 'You have been signed out safely. See you next time!',
        ]);
    }

    private function redirectToPortal(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('owner.agenda');
    }
}
