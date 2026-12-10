@props([
    'businessPreset' => null,
])

{{-- Zero-FOUC early theme + color preset hydration before first paint --}}
@php
    $isLockedMainPage = request()->routeIs('businesses.index');
    $authUser = auth()->user();
    $resolvedBusinessPreset = is_string($businessPreset) && in_array($businessPreset, \App\Enums\ThemePreset::values(), true)
        ? $businessPreset
        : null;
    $userPreset = $isLockedMainPage
        ? 'plum'
        : ($resolvedBusinessPreset ?? $authUser?->resolvedThemePreset());
    $userMode = $authUser?->resolvedThemeMode();
@endphp
<script>
    (() => {
        try {
            const isLockedMainPage = @js($isLockedMainPage);
            const businessPreset = @js($resolvedBusinessPreset);
            const serverPreset = @js($userPreset);
            const serverMode = @js($userMode);

            const preset = isLockedMainPage
                ? 'plum'
                : (businessPreset || serverPreset || localStorage.getItem('rally-theme-preset') || 'plum');
            document.documentElement.dataset.themePreset = preset;
            if (!isLockedMainPage && !businessPreset && serverPreset) {
                localStorage.setItem('rally-theme-preset', serverPreset);
            }

            const savedMode = serverMode || localStorage.getItem('rally-theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const useDark = savedMode === 'dark' || (!savedMode && prefersDark);

            document.documentElement.classList.toggle('dark', useDark);
            if (serverMode) {
                localStorage.setItem('rally-theme', serverMode);
            }
        } catch (_) {}
    })();
</script>
