<?php

namespace App\Http\Controllers\Account;

use App\Enums\ThemePreset;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PlatformThemeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserThemePreferenceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'theme_preset' => ['sometimes', 'string', Rule::in(ThemePreset::values())],
            'theme_mode' => ['sometimes', 'string', Rule::in(['light', 'dark'])],
        ]);

        $updates = [];

        if (array_key_exists('theme_preset', $validated)) {
            $updates['theme_preset'] = $validated['theme_preset'];
        }

        if (array_key_exists('theme_mode', $validated)) {
            $updates['theme_mode'] = $validated['theme_mode'];
        }

        if ($updates !== []) {
            $user->forceFill($updates)->save();

            // When a Business Owner picks a color palette, sync it to their business's public storefront
            if (array_key_exists('theme_preset', $updates) && $user->isBusinessOwner() && $user->business !== null) {
                $user->business->forceFill([
                    'theme_preset' => $updates['theme_preset'],
                ])->save();
            }
        }

        return response()->json([
            'ok' => true,
            'theme_preset' => $user->resolvedThemePreset(),
            'theme_mode' => $user->resolvedThemeMode(),
        ]);
    }

    public function updatePublicLanding(Request $request, PlatformThemeService $platformThemeService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'theme_preset' => ['required', 'string', Rule::in(ThemePreset::values())],
        ]);

        $savedPreset = $platformThemeService->updateLandingPreset($user, $validated['theme_preset']);
        $enum = ThemePreset::from($savedPreset);

        return response()->json([
            'ok' => true,
            'public_landing_theme_preset' => $savedPreset,
            'label' => $enum->label(),
            'swatches' => $enum->swatches(),
        ]);
    }
}
