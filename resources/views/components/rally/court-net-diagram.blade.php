{{-- Visual batch queue board with live session clock --}}
<div class="relative overflow-hidden rounded-2xl border border-white/15 bg-rally-ink p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="h-2.5 w-2.5 rounded-full bg-rally-accent-light ring-4 ring-rally-accent-light/20"></span>
            <h2 class="text-lg font-bold tracking-tight text-rally-on-dark">Active Session Batch</h2>
        </div>
        <span class="rounded-full border border-white/15 bg-rally-ink-deep/80 px-3 py-1 font-mono text-xs font-bold text-rally-accent-light tabular-nums">
            4 ACTIVE NOW
        </span>
    </div>

    {{-- Session Blueprint Container --}}
    <div class="relative rounded-2xl border border-rally-accent-light/30 bg-rally-ink-deep/85 p-4 sm:p-5">
        <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-25" viewBox="0 0 600 220" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <rect x="14" y="14" width="572" height="192" rx="8" stroke="#A5B4FC" stroke-width="1.25"/>
            <line x1="210" y1="14" x2="210" y2="206" stroke="#F8FAFC" stroke-width="1" stroke-dasharray="4 4"/>
            <line x1="390" y1="14" x2="390" y2="206" stroke="#F8FAFC" stroke-width="1" stroke-dasharray="4 4"/>
            <line x1="14" y1="110" x2="210" y2="110" stroke="#F8FAFC" stroke-width="1"/>
            <line x1="390" y1="110" x2="586" y2="110" stroke="#F8FAFC" stroke-width="1"/>
        </svg>

        <div class="relative grid grid-cols-1 items-center gap-4 md:grid-cols-11">
            <div id="openplay-side-a" class="space-y-3 md:col-span-5"></div>

            <div class="flex flex-row items-center justify-center gap-3 md:col-span-1 md:flex-col">
                <div class="h-px flex-1 bg-rally-accent-light/40 md:h-12 md:w-px md:flex-none"></div>
                <div class="flex flex-col items-center rounded-xl border border-rally-accent-light/50 bg-rally-ink px-3 py-1.5 text-center shadow-xs">
                    <span class="text-[10px] font-semibold tracking-wider text-rally-on-dark-muted uppercase">LIVE</span>
                    <span id="openplay-clock" class="font-mono text-sm font-bold text-rally-accent-light tabular-nums">11:24</span>
                </div>
                <div class="h-px flex-1 bg-rally-accent-light/40 md:h-12 md:w-px md:flex-none"></div>
            </div>

            <div id="openplay-side-b" class="space-y-3 md:col-span-5"></div>
        </div>
    </div>
</div>
