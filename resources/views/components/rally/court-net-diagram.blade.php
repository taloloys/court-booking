{{-- Onda-inspired 2v2 visual court net diagram with centered live match clock --}}
<div class="relative overflow-hidden rounded-2xl border border-white/15 bg-rally-forest p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="h-2.5 w-2.5 rounded-full bg-rally-lime ring-4 ring-rally-lime/20"></span>
            <h2 class="text-lg font-bold tracking-tight text-rally-on-dark">Now Playing on Court 1</h2>
        </div>
        <span class="rounded-full border border-white/15 bg-rally-forest-deep/80 px-3 py-1 font-mono text-xs font-bold text-rally-lime tabular-nums">
            4 ON COURT · 2v2
        </span>
    </div>

    {{-- Court Floor Blueprint Container --}}
    <div class="relative rounded-2xl border border-rally-lime/30 bg-rally-forest-deep/85 p-4 sm:p-5">
        {{-- Subtle Court Kitchen & Baseline Geometry --}}
        <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-25" viewBox="0 0 600 220" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <rect x="14" y="14" width="572" height="192" rx="8" stroke="#C8F169" stroke-width="1.25"/>
            <line x1="210" y1="14" x2="210" y2="206" stroke="#F4F1E7" stroke-width="1" stroke-dasharray="4 4"/>
            <line x1="390" y1="14" x2="390" y2="206" stroke="#F4F1E7" stroke-width="1" stroke-dasharray="4 4"/>
            <line x1="14" y1="110" x2="210" y2="110" stroke="#F4F1E7" stroke-width="1"/>
            <line x1="390" y1="110" x2="586" y2="110" stroke="#F4F1E7" stroke-width="1"/>
        </svg>

        <div class="relative grid grid-cols-1 items-center gap-4 md:grid-cols-11">
            {{-- Side A (2 players) --}}
            <div id="openplay-side-a" class="space-y-3 md:col-span-5"></div>

            {{-- Center Net + Live Match Clock --}}
            <div class="flex flex-row items-center justify-center gap-3 md:col-span-1 md:flex-col">
                <div class="h-px flex-1 bg-rally-lime/40 md:h-12 md:w-px md:flex-none"></div>
                <div class="flex flex-col items-center rounded-xl border border-rally-lime/50 bg-rally-forest px-3 py-1.5 text-center shadow-xs">
                    <span class="text-[10px] font-semibold tracking-wider text-rally-on-dark-muted uppercase">NET</span>
                    <span id="openplay-clock" class="font-mono text-sm font-bold text-rally-lime tabular-nums">11:24</span>
                </div>
                <div class="h-px flex-1 bg-rally-lime/40 md:h-12 md:w-px md:flex-none"></div>
            </div>

            {{-- Side B (2 players) --}}
            <div id="openplay-side-b" class="space-y-3 md:col-span-5"></div>
        </div>
    </div>
</div>
