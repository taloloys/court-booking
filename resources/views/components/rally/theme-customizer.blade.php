@php
    $authUser = auth()->user();
    $presets = \App\Enums\ThemePreset::cases();
    $isAuthenticated = $authUser !== null;
@endphp

{{-- Floating Right-Edge Personalize Theme Trigger --}}
<button
    type="button"
    data-theme-drawer-open
    aria-label="Personalize system color and theme"
    aria-controls="rally-theme-drawer"
    aria-expanded="false"
    title="Personalize Theme"
    class="no-print group fixed top-1/2 right-0 z-40 inline-flex h-12 -translate-y-1/2 cursor-pointer items-center gap-2 rounded-l-2xl border border-r-0 border-rally-border bg-rally-surface/95 pr-2.5 pl-3 text-xs font-bold text-rally-ink shadow-[var(--shadow-rally-float)] backdrop-blur-md transition duration-200 hover:pr-3.5 hover:border-rally-accent hover:text-rally-accent"
>
    <svg class="h-4 w-4 text-rally-accent transition-transform duration-300 group-hover:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/>
        <circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/>
        <circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>
        <circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/>
        <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2Z"/>
    </svg>
    <span class="hidden sm:inline">Theme</span>
</button>

{{-- Slide-Over Personalize Appearance Side Drawer --}}
<div
    id="rally-theme-drawer"
    data-theme-drawer-backdrop
    data-authenticated="{{ $isAuthenticated ? 'true' : 'false' }}"
    data-save-url="{{ route('preferences.theme.update') }}"
    class="no-print rally-overlay fixed inset-0 z-50 hidden justify-end bg-rally-ink-deep/60 backdrop-blur-[2px]"
    role="dialog"
    aria-modal="true"
    aria-label="Personalize system appearance"
    aria-hidden="true"
>
    <div class="rally-drawer-panel-right flex h-dvh w-full max-w-sm flex-col border-l border-rally-border bg-rally-surface text-rally-charcoal shadow-[var(--shadow-rally-float)]">
        <div class="flex items-center justify-between gap-3 border-b border-rally-border px-5 py-4">
            <div>
                <div class="font-mono text-[10px] font-bold tracking-[0.14em] text-rally-accent uppercase">
                    Appearance
                </div>
                <h2 class="font-display text-lg font-bold text-rally-ink">
                    Personalize Your Theme
                </h2>
            </div>
            <button
                type="button"
                data-theme-drawer-close
                class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rally-border bg-rally-subtle text-rally-ink transition hover:border-rally-accent hover:text-rally-accent"
                aria-label="Close theme customizer"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M5 5l10 10M15 5L5 15"/>
                </svg>
            </button>
        </div>

        <div class="flex-1 space-y-6 overflow-y-auto px-5 py-5">
            {{-- Light / Dark Mode Selector --}}
            <div>
                <div class="text-xs font-bold text-rally-ink">Display Mode</div>
                <p class="mt-0.5 text-[11px] text-rally-muted">Switch cleanly between Light and Dark mode.</p>
                <div class="mt-3 grid grid-cols-2 gap-2.5">
                    <button
                        type="button"
                        data-theme-mode-choice="light"
                        class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-2xl border border-rally-border bg-rally-subtle px-3 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent"
                    >
                        <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                        </svg>
                        <span>Light Mode</span>
                    </button>
                    <button
                        type="button"
                        data-theme-mode-choice="dark"
                        class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-2xl border border-rally-border bg-rally-subtle px-3 text-xs font-bold text-rally-ink transition duration-200 hover:border-rally-accent"
                    >
                        <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/>
                        </svg>
                        <span>Dark Mode</span>
                    </button>
                </div>
            </div>

            {{-- Curated Color Palette Picker --}}
            <div>
                <div class="text-xs font-bold text-rally-ink">Color Palette</div>
                <p class="mt-0.5 text-[11px] text-rally-muted">Pick the color mood that feels best on your eyes.</p>
                <div class="mt-3 space-y-2">
                    @foreach ($presets as $preset)
                        @php $swatches = $preset->swatches(); @endphp
                        <button
                            type="button"
                            data-theme-preset-choice="{{ $preset->value }}"
                            data-preset-label="{{ $preset->label() }}"
                            class="group flex w-full cursor-pointer items-center justify-between gap-3 rounded-2xl border border-rally-border bg-rally-subtle/70 px-3.5 py-3 text-left transition duration-200 hover:border-rally-accent hover:bg-rally-accent-soft/60"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex shrink-0 -space-x-1.5" aria-hidden="true">
                                    <span class="h-6 w-6 rounded-full ring-2 ring-rally-surface" style="background-color: {{ $swatches[0] }}"></span>
                                    <span class="h-6 w-6 rounded-full ring-2 ring-rally-surface" style="background-color: {{ $swatches[1] }}"></span>
                                    <span class="h-6 w-6 rounded-full ring-2 ring-rally-surface" style="background-color: {{ $swatches[2] }}"></span>
                                </span>
                                <div class="min-w-0">
                                    <div class="font-display truncate text-xs font-bold text-rally-ink">{{ $preset->label() }}</div>
                                    <div class="truncate text-[11px] text-rally-muted">{{ $preset->tagline() }}</div>
                                </div>
                            </div>
                            <span data-preset-check class="hidden h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rally-accent text-white">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 8.5 6.5 11.5 12.5 5"/></svg>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="border-t border-rally-border bg-rally-cream/70 px-5 py-3.5 text-[11px] leading-relaxed text-rally-muted">
            @if ($isAuthenticated && $authUser->isBusinessOwner() && $authUser->business)
                <strong class="font-bold text-rally-ink">Synced to {{ $authUser->business->name }}</strong> — your color palette applies to both your portal and your public booking page for all customers.
            @elseif ($isAuthenticated)
                <strong class="font-bold text-rally-ink">Synced to {{ $authUser->email }}</strong> — your color palette and Light/Dark preference follow your account automatically whenever you log in.
            @else
                Saved on this browser. <a href="{{ route('login') }}" class="font-bold text-rally-accent hover:underline">Sign in</a> to save your preferred color palette to your account across devices.
            @endif
        </div>
    </div>
</div>
