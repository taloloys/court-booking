<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\LoginCaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

        $this->captchaService->clearVerificationState($request);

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
     * Issue a fresh 3x3 visual image-selection challenge for the "I'm not a robot" modal.
     */
    public function captchaChallenge(Request $request): JsonResponse
    {
        $previous = $request->session()->get(LoginCaptchaService::CHALLENGE_SESSION_KEY);
        $avoidCategory = ($request->boolean('refresh') && is_array($previous))
            ? (is_string($previous['target_category'] ?? null) ? $previous['target_category'] : null)
            : null;

        $challenge = $this->captchaService->createChallenge($request, $avoidCategory);

        return response()->json($challenge, 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Stream an illustrated scene tile SVG bound to a single-use opaque session token.
     */
    public function captchaTile(Request $request, string $token): Response
    {
        $svg = $this->captchaService->renderTileByToken($request, $token);
        if ($svg === null) {
            abort(404);
        }

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Verify selected 3x3 tile indices and issue a one-time verified token upon success.
     */
    public function verifyCaptchaChallenge(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'string', 'max:64'],
            'selected' => ['present', 'array', 'max:9'],
            'selected.*' => ['integer', 'between:0,8'],
        ]);

        $result = $this->captchaService->verifyChallengeSelection(
            $request,
            (string) $validated['challenge_id'],
            (array) $validated['selected'],
        );

        return response()->json($result, $result['verified'] ? 200 : 422, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        return $this->redirectToPortal($user);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectToPortal(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('owner.agenda');
    }
}
