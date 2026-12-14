@php
    $authUser = auth()->user();
    $business = $authUser?->business;
    $isStaffUser = $authUser?->isBusinessStaff() ?? false;
@endphp

<x-layouts.app title="Workspace Paused | myreservation.space">
    <section class="mx-auto max-w-2xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-[28px] border border-slot-danger-fg/30 bg-rally-surface shadow-[var(--shadow-rally-float)]">
            <div class="bg-slot-danger-bg px-6 py-7 text-slot-danger-fg sm:px-8">
                <x-rally.status-pill variant="suspended">{{ $isStaffUser ? 'Workspace Paused' : 'Subscription Suspended' }}</x-rally.status-pill>
                <h1 class="font-display mt-3 text-2xl font-bold tracking-[-0.02em] sm:text-3xl">
                    {{ $isStaffUser ? 'Operations Temporarily Paused' : 'Owner Workspace Paused' }}
                </h1>
                <p class="mt-1.5 text-sm">
                    @if ($isStaffUser)
                        {{ $business?->name ?? 'This business' }}'s workspace is currently paused. Please contact your Business Owner to restore operational access.
                    @else
                        {{ $business?->name ?? 'Your business' }} currently requires subscription renewal to restore owner portal access and public bookings.
                    @endif
                </p>
            </div>

            <div class="space-y-5 p-6 sm:p-8">
                @if ($isStaffUser)
                    <div class="rounded-[18px] border border-rally-border bg-rally-cream p-5 text-sm">
                        <h2 class="font-display font-bold text-rally-ink">Your records are safely preserved</h2>
                        <p class="mt-1 text-xs leading-relaxed text-rally-muted">
                            Existing reservations, walk-in blocks, and session schedules remain safely stored. Ask your Business Owner to sign in and reactivate the workspace.
                        </p>
                    </div>
                @else
                    @if ($business?->suspension_reason)
                        <div class="rounded-[18px] border border-rally-border bg-rally-subtle p-4 text-xs">
                            <div class="font-mono font-bold tracking-wider text-rally-ink uppercase">Reason</div>
                            <p class="mt-1 text-sm font-medium text-rally-charcoal">{{ $business->suspension_reason }}</p>
                        </div>
                    @endif

                    <div class="rounded-[18px] border border-rally-border bg-rally-cream p-5 text-sm">
                        <h2 class="font-display font-bold text-rally-ink">Your data is 100% preserved</h2>
                        <p class="mt-1 text-xs leading-relaxed text-rally-muted">
                            All existing bookings, customer passes, unit settings, and audit logs remain safely stored. Renew your flat <strong>₱700/month</strong> subscription to reactivate immediately with zero per-booking fees.
                        </p>
                    </div>

                    <div class="rounded-[18px] border border-rally-border bg-rally-subtle p-5">
                        <h3 class="text-xs font-bold tracking-wider text-rally-ink uppercase">Submit Renewal Proof (₱{{ number_format((int) config('billing.monthly_rate', 700), 0) }} / Month)</h3>
                        <p class="mt-1 text-xs text-rally-muted">
                            Send ₱{{ number_format((int) config('billing.monthly_rate', 700), 0) }}/month via GCash, GoTyme, or MariBank to <strong>{{ config('billing.account_name') }} ({{ config('billing.account_number') }})</strong> and upload your payment screenshot directly below. Super Admin will verify and restore your access immediately.
                        </p>
                        @if ($business)
                            <div class="mt-4">
                                <livewire:owner.subscription-renewal-form :business="$business" />
                            </div>
                        @endif
                    </div>
                @endif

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
