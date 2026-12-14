<div
    data-anchor-surface
    class="rounded-[24px] border border-rally-border bg-rally-surface p-6 shadow-[var(--shadow-rally-card)] sm:p-8"
>
    <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between lg:gap-10">
        <div class="flex items-start gap-4 max-w-lg">
            <span class="mt-0.5 inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-rally-ink text-rally-accent-light shadow-xs dark:bg-rally-accent dark:text-white" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <path d="M14 14h3v3h-3zM20 14v3h-1M14 20h7"/>
                </svg>
            </span>
            <div>
                <h2 class="font-display text-2xl font-semibold tracking-[-0.02em] text-rally-ink sm:text-3xl">
                    Find My Booking Pass
                </h2>
                <p class="mt-1 text-sm leading-relaxed text-rally-muted">
                    Already reserved a slot? Open your scannable QR pass, upload your payment receipt, reschedule, or cancel.
                </p>
            </div>
        </div>

        <form wire:submit="findPass" class="flex flex-1 flex-col gap-2.5 sm:flex-row sm:items-end lg:max-w-xl">
            <div class="group flex-1">
                <label for="lookup-booking-code" class="block font-mono text-[11px] font-bold tracking-[0.1em] text-rally-muted uppercase transition-colors duration-200 group-focus-within:text-rally-accent">
                    Booking Code
                </label>
                <input
                    id="lookup-booking-code"
                    type="text"
                    wire:model="bookingCode"
                    required
                    autocomplete="off"
                    placeholder="e.g. RL-20261203-X8F2K9"
                    class="mt-1.5 min-h-12 w-full rounded-[12px] border border-rally-border bg-rally-subtle px-4 font-mono text-sm font-semibold text-rally-ink uppercase placeholder:font-normal placeholder:text-rally-muted/45 transition-[border-color] duration-200 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                >
            </div>

            <x-rally.button
                type="submit"
                variant="secondary"
                :arrow="true"
                wire:loading.attr="disabled"
                wire:target="findPass"
                class="w-full justify-between sm:w-auto sm:shrink-0"
            >
                <span wire:loading.remove wire:target="findPass">Open Pass</span>
                <span wire:loading wire:target="findPass">Checking…</span>
            </x-rally.button>
        </form>
    </div>

    @if (isset($recentBookings) && $recentBookings->isNotEmpty())
        <div class="mt-5 rounded-[16px] border border-rally-accent/25 bg-rally-accent-soft/75 p-4">
            <div class="flex items-center justify-between gap-2 text-xs">
                <span class="font-bold text-rally-accent">
                    Recent {{ $recentBookings->count() === 1 ? 'pass' : 'passes ('.$recentBookings->count().')' }} on this device:
                </span>
            </div>
            <div class="mt-2.5 flex flex-col gap-2">
                @foreach ($recentBookings as $item)
                    <div wire:key="recent-pass-{{ $item->id }}" class="flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-rally-accent/15 bg-rally-surface/85 px-3.5 py-2.5">
                        <div class="min-w-0 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs">
                            <span class="font-mono font-bold text-rally-ink">{{ $item->booking_code }}</span>
                            <span class="text-rally-muted">{{ $item->business?->name }} · {{ $item->status->label() }}</span>
                        </div>
                        <x-rally.button :href="route('bookings.pass', ['booking' => $item->booking_code])" variant="primary" :arrow="true">
                            Open Pass
                        </x-rally.button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($lookupError)
        <div role="alert" class="rally-panel-enter mt-5 rounded-[14px] border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
            {{ $lookupError }}
        </div>
    @endif
</div>
