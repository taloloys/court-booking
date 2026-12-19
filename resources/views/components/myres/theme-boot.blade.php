@props([
    'businessPreset' => null,
])

{{-- Zero-FOUC early theme + color preset hydration before first paint --}}
@php
    $isLandingPage = request()->routeIs('businesses.index');
    $authUser = auth()->user();
    $resolvedBusinessPreset = is_string($businessPreset) && in_array($businessPreset, \App\Enums\ThemePreset::values(), true)
        ? $businessPreset
        : null;
    $publicLandingPreset = $isLandingPage
        ? app(\App\Services\PlatformThemeService::class)->currentLandingPreset()
        : null;
    $userPreset = $isLandingPage
        ? $publicLandingPreset
        : ($resolvedBusinessPreset ?? $authUser?->resolvedThemePreset());
    $userMode = $authUser?->resolvedThemeMode();
@endphp
<script>
    (() => {
        try {
            const isLandingPage = @js($isLandingPage);
            const publicLandingPreset = @js($publicLandingPreset);
            const businessPreset = @js($resolvedBusinessPreset);
            const serverPreset = @js($userPreset);
            const serverMode = @js($userMode);

            const readMigratedStorage = (newKey, oldKey) => {
                const current = localStorage.getItem(newKey);
                if (current !== null) return current;
                const legacy = localStorage.getItem(oldKey);
                if (legacy !== null) {
                    localStorage.setItem(newKey, legacy);
                    localStorage.removeItem(oldKey);
                }
                return legacy;
            };

            const preset = isLandingPage
                ? (publicLandingPreset || 'plum')
                : (businessPreset || serverPreset || readMigratedStorage('myres-theme-preset', 'rally-theme-preset') || 'plum');
            document.documentElement.dataset.themePreset = preset;
            if (!isLandingPage && !businessPreset && serverPreset) {
                localStorage.setItem('myres-theme-preset', serverPreset);
            }

            const savedMode = serverMode || readMigratedStorage('myres-theme', 'rally-theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const useDark = savedMode === 'dark' || (!savedMode && prefersDark);

            document.documentElement.classList.toggle('dark', useDark);
            if (serverMode) {
                localStorage.setItem('myres-theme', serverMode);
            }
        } catch (_) {}
    })();
</script>
