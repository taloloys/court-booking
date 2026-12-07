{{-- Single shared live-feedback toast positioned clear of mobile bottom bars --}}
<div
    id="rally-toast"
    role="status"
    aria-live="polite"
    class="rally-toast pointer-events-none fixed inset-x-4 bottom-24 z-50 hidden rounded-2xl border border-white/15 bg-rally-ink-deep px-4 py-3 text-sm font-medium text-rally-on-dark shadow-[var(--shadow-rally-float)] sm:inset-x-auto sm:right-4 sm:max-w-sm lg:bottom-6"
>
    <div class="flex items-center gap-2.5">
        <span class="h-2 w-2 shrink-0 rounded-full bg-rally-accent-light"></span>
        <span id="rally-toast-msg"></span>
    </div>
</div>
