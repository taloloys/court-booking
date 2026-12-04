@php
    $business = auth()->user()?->business;
@endphp

<x-layouts.app title="Subscription Paused — Owner Portal Locked | myreservation.store">
    <section class="mx-auto max-w-2xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-3xl border border-slot-danger-fg/30 bg-rally-surface shadow-[var(--shadow-rally-float)]">
            <div class="bg-slot-danger-bg px-6 py-6 text-slot-danger-fg sm:px-8">
                <x-rally.status-pill variant="suspended">Subscription Suspended</x-rally.status-pill>
                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">
                    Owner Workspace Paused
                </h1>
                <p class="mt-1.5 text-sm">
                    {{ $business?->name ?? 'Your business' }} currently requires subscription renewal to restore owner portal access and public bookings.
                </p>
            </div>

            <div class="space-y-5 p-6 sm:p-8">
                @if ($business?->suspension_reason)
                    <div class="rounded-2xl border border-rally-border bg-rally-subtle p-4 text-xs">
                        <div class="font-bold text-rally-ink uppercase">Reason</div>
                        <p class="mt-1 text-sm font-medium text-rally-charcoal">{{ $business->suspension_reason }}</p>
                    </div>
                @endif

                <div class="rounded-2xl border border-rally-accent/25 bg-rally-accent-soft/70 p-5 text-sm">
                    <h2 class="font-bold text-rally-ink">Your data is 100% preserved</h2>
                    <p class="mt-1 text-xs leading-relaxed text-rally-muted">
                        All existing bookings, customer passes, unit settings, and audit logs remain safely stored. Renew your flat <strong>₱700/month</strong> subscription to reactivate immediately with zero per-booking fees.
                    </p>
                </div>

                <div class="rounded-2xl border border-rally-border bg-rally-subtle p-5">
                    <h3 class="text-xs font-bold tracking-wider text-rally-ink uppercase">How to Renew (₱700 / Month)</h3>
                    <ol class="mt-2.5 list-decimal space-y-1.5 pl-4 text-xs text-rally-charcoal">
                        <li>Send <strong>₱700.00</strong> via GCash, GoTyme, or MariBank to <strong>Jude Alexes M. Ramas</strong> (<span class="font-mono font-bold">09224689057</span>).</li>
                        <li>Send your business name (<span class="font-semibold">{{ $business?->name }}</span>) and payment screenshot/reference to myreservation.store Billing Support.</li>
                        <li>Once verified by Super Admin, your portal and public booking matrix reactivate immediately for +30 days.</li>
                    </ol>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <a href="{{ route('businesses.index') }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-rally-accent hover:underline">
                        ← Return to Public Directory
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-rally.button type="submit" variant="secondary">
                            Sign Out
                        </x-rally.button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
