@props([
    'title' => 'myreservation.store Staff Portal',
    'portal' => 'owner', // owner | admin
    'roleLabel' => null,
    'businessName' => null,
    'subscriptionBadge' => null,
])

@php
    $authUser = auth()->user();
    $resolvedRoleLabel = $roleLabel ?? ($authUser?->role?->label() ?? ($portal === 'admin' ? 'Super Admin' : 'Business Owner'));
    $resolvedBusiness = $authUser?->business;
    $resolvedBusinessName = $businessName ?? ($resolvedBusiness?->name ?? ($portal === 'admin' ? 'All Partner Businesses' : 'Partner Business'));
    $resolvedSubBadge = $subscriptionBadge ?? ($portal === 'owner' && $resolvedBusiness ? $resolvedBusiness->subscriptionBadgeText() : null);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-rally-canvas text-rally-charcoal">
    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Desktop Left Productivity Sidebar --}}
        <aside class="hidden w-64 shrink-0 flex-col justify-between border-r border-rally-border bg-rally-subtle lg:flex">
            <div>
                <div class="flex items-center justify-between border-b border-rally-border px-5 py-4">
                    <a href="{{ $portal === 'admin' ? route('admin.dashboard') : route('owner.agenda') }}" class="rounded-lg">
                        <x-rally.brand-logo theme="light" :showSubtitle="false" />
                    </a>
                    <span class="rounded-full bg-rally-accent px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">
                        {{ $portal === 'admin' ? 'Admin' : 'Owner' }}
                    </span>
                </div>

                <nav class="space-y-6 px-3 py-5" aria-label="Staff sidebar navigation">
                    @if ($portal === 'owner')
                        <div>
                            <div class="px-3 font-mono text-[10px] font-bold tracking-widest text-rally-muted uppercase">
                                Operations
                            </div>
                            <ul class="mt-2 space-y-1">
                                <li>
                                    <a href="{{ route('owner.agenda') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('owner.agenda') ? 'bg-rally-surface text-rally-ink font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-canvas hover:text-rally-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14"/>
                                            </svg>
                                            <span>Today's Agenda</span>
                                        </span>
                                        <span class="rounded-full bg-slot-available-bg px-2 py-0.5 font-mono text-[11px] font-bold text-slot-available-fg">Live</span>
                                        @if (request()->routeIs('owner.agenda'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-accent" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('owner.check-in') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('owner.check-in') ? 'bg-rally-surface text-rally-ink font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-canvas hover:text-rally-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/>
                                            </svg>
                                            <span>QR Check-In</span>
                                        </span>
                                        @if (request()->routeIs('owner.check-in'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-accent" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('owner.sessions') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('owner.sessions*') ? 'bg-rally-surface text-rally-ink font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-canvas hover:text-rally-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/>
                                            </svg>
                                            <span>{{ $resolvedBusiness?->session_label ?: 'Open Play' }}</span>
                                        </span>
                                        @if (request()->routeIs('owner.sessions*'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-accent" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <div class="px-3 font-mono text-[10px] font-bold tracking-widest text-rally-muted uppercase">
                                Business Control
                            </div>
                            <ul class="mt-2 space-y-1">
                                <li>
                                    <a href="{{ route('owner.settings') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('owner.settings') ? 'bg-rally-surface text-rally-ink font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-canvas hover:text-rally-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2M4.3 4.3l1.4 1.4M14.3 14.3l1.4 1.4M15.7 4.3l-1.4 1.4M5.7 14.3l-1.4 1.4"/>
                                            </svg>
                                            <span>Settings &amp; Payments</span>
                                        </span>
                                        @if (request()->routeIs('owner.settings'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-accent" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                                @if ($resolvedBusiness)
                                    <li>
                                        <a href="{{ route('businesses.show', ['business' => $resolvedBusiness->slug]) }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold text-rally-muted transition hover:bg-rally-canvas hover:text-rally-ink">
                                            <span class="inline-flex items-center gap-2.5">
                                                <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M11 4h5v5M16 4l-7 7M15 11v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h4"/>
                                                </svg>
                                                <span>Public Page</span>
                                            </span>
                                            <span class="font-mono text-[11px] text-rally-muted">↗</span>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    @else
                        <div>
                            <div class="px-3 font-mono text-[10px] font-bold tracking-widest text-rally-muted uppercase">
                                Oversight
                            </div>
                            <ul class="mt-2 space-y-1">
                                <li>
                                    <a href="{{ route('admin.dashboard') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-rally-surface text-rally-ink font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-canvas hover:text-rally-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/>
                                            </svg>
                                            <span>Operations Monitor</span>
                                        </span>
                                        @if (request()->routeIs('admin.dashboard'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-accent" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.businesses') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('admin.businesses') ? 'bg-rally-surface text-rally-ink font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-canvas hover:text-rally-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 17V5l7-2 7 2v12M3 17h14M8 9h4M8 13h4"/>
                                            </svg>
                                            <span>Businesses &amp; SaaS</span>
                                        </span>
                                        @if (request()->routeIs('admin.businesses'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-accent" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif
                </nav>
            </div>

            {{-- Bottom Business / Role Card --}}
            <div class="border-t border-rally-border p-3.5">
                <div class="rounded-2xl border border-rally-border bg-rally-surface p-3.5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rally-ink font-mono text-xs font-bold text-rally-accent-light">
                            {{ $portal === 'admin' ? 'SA' : 'BO' }}
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-xs font-bold text-rally-ink">{{ $resolvedBusinessName }}</div>
                            <div class="text-[11px] text-rally-muted">{{ $resolvedRoleLabel }}</div>
                        </div>
                    </div>
                    @if ($resolvedSubBadge)
                        <div class="mt-2.5">
                            <span class="inline-flex rounded-full bg-rally-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-rally-accent">
                                {{ $resolvedSubBadge }}
                            </span>
                        </div>
                    @endif
                    <div class="mt-3 grid grid-cols-2 gap-1.5 border-t border-rally-border pt-2.5">
                        <a href="{{ route('businesses.index') }}" class="flex min-h-9 items-center justify-center rounded-lg border border-rally-border bg-rally-subtle text-[11px] font-semibold text-rally-charcoal transition hover:border-rally-accent">
                            Directory ↗
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex min-h-9 w-full cursor-pointer items-center justify-center rounded-lg border border-rally-border bg-rally-subtle text-[11px] font-semibold text-rally-muted transition hover:text-rally-ink">
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Right Workspace Area --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Mobile + Tablet Compact Top Context Header --}}
            <header class="sticky top-0 z-40 border-b border-white/10 bg-rally-ink text-rally-on-dark lg:border-rally-border lg:bg-rally-surface/95 lg:text-rally-charcoal lg:backdrop-blur-md">
                <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <button
                            type="button"
                            data-staff-nav-toggle
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-white/18 bg-rally-ink-deep/70 text-rally-on-dark transition hover:bg-white/12 lg:hidden"
                            aria-label="Open staff menu"
                            aria-expanded="false"
                            aria-controls="staff-mobile-nav"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M4 8h16M4 16h16"/>
                            </svg>
                        </button>
                        <a href="{{ $portal === 'admin' ? route('admin.dashboard') : route('owner.agenda') }}" class="lg:hidden">
                            <x-rally.brand-logo theme="dark" :showSubtitle="false" />
                        </a>
                        <div class="hidden min-w-0 sm:block">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-rally-accent px-2.5 py-0.5 text-[10px] font-bold text-white uppercase">
                                    {{ $resolvedRoleLabel }}
                                </span>
                                <span class="truncate text-xs font-bold text-rally-on-dark lg:text-sm lg:text-rally-ink">
                                    {{ $resolvedBusinessName }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($resolvedSubBadge)
                            <span class="hidden items-center rounded-full border border-rally-border bg-rally-accent-soft px-3 py-1 font-mono text-[11px] font-semibold text-rally-accent xl:inline-flex">
                                {{ $resolvedSubBadge }}
                            </span>
                        @endif
                        <span class="hidden items-center gap-1.5 rounded-full border border-rally-border bg-rally-subtle px-3 py-1 font-mono text-[11px] font-semibold text-rally-muted sm:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full bg-slot-available-border"></span>
                            GMT+8 · Asia/Manila
                        </span>
                        @if ($portal === 'owner')
                            <a href="{{ route('owner.check-in') }}" class="hidden min-h-11 items-center gap-1.5 rounded-xl border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-ink transition hover:border-rally-accent lg:inline-flex">
                                <svg class="h-4 w-4 text-rally-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/>
                                </svg>
                                <span>Scan QR</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center rounded-xl border border-white/18 bg-white/8 px-3 text-xs font-semibold text-rally-on-dark transition hover:bg-white/15">
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- Mobile Staff Navigation Drawer --}}
            <div
                id="staff-mobile-nav"
                data-staff-nav-backdrop
                class="rally-overlay fixed inset-0 z-50 hidden bg-rally-ink-deep/75 backdrop-blur-[2px] lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Staff navigation drawer"
                aria-hidden="true"
            >
                <div class="rally-drawer-panel flex h-full w-80 max-w-[85vw] flex-col justify-between bg-rally-ink-deep p-6 text-rally-on-dark shadow-[var(--shadow-rally-float)]">
                    <div>
                        <div class="flex items-center justify-between border-b border-white/12 pb-4">
                            <x-rally.brand-logo theme="dark" />
                            <button
                                type="button"
                                data-staff-nav-close
                                class="inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl border border-white/18 bg-white/8 text-rally-on-dark"
                                aria-label="Close staff menu"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <path d="M5 5l10 10M15 5L5 15"/>
                                </svg>
                            </button>
                        </div>

                        <div class="mt-4 rounded-2xl border border-white/12 bg-white/5 p-3.5">
                            <div class="text-xs font-bold text-rally-accent-light">{{ $resolvedRoleLabel }}</div>
                            <div class="mt-0.5 truncate text-sm font-bold text-rally-on-dark">{{ $resolvedBusinessName }}</div>
                            @if ($resolvedSubBadge)
                                <div class="mt-1 font-mono text-[11px] text-rally-on-dark-muted">{{ $resolvedSubBadge }}</div>
                            @endif
                        </div>

                        <nav class="mt-5 space-y-1.5" aria-label="Mobile staff drawer links">
                            @if ($portal === 'owner')
                                <a href="{{ route('owner.agenda') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-xl px-3.5 text-sm font-bold {{ request()->routeIs('owner.agenda') ? 'bg-rally-accent text-white' : 'text-rally-on-dark hover:bg-white/10' }}">
                                    Today's Agenda
                                </a>
                                <a href="{{ route('owner.check-in') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-xl px-3.5 text-sm font-bold {{ request()->routeIs('owner.check-in') ? 'bg-rally-accent text-white' : 'text-rally-on-dark hover:bg-white/10' }}">
                                    QR &amp; Code Check-In
                                </a>
                                <a href="{{ route('owner.sessions') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-xl px-3.5 text-sm font-bold {{ request()->routeIs('owner.sessions*') ? 'bg-rally-accent text-white' : 'text-rally-on-dark hover:bg-white/10' }}">
                                    {{ $resolvedBusiness?->session_label ?: 'Open Play' }} Sessions
                                </a>
                                <a href="{{ route('owner.settings') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-xl px-3.5 text-sm font-bold {{ request()->routeIs('owner.settings') ? 'bg-rally-accent text-white' : 'text-rally-on-dark hover:bg-white/10' }}">
                                    Settings &amp; Direct QR Payments
                                </a>
                                @if ($resolvedBusiness)
                                    <a href="{{ route('businesses.show', ['business' => $resolvedBusiness->slug]) }}" data-staff-nav-link class="flex min-h-12 items-center justify-between rounded-xl px-3.5 text-sm font-semibold text-rally-on-dark-muted hover:bg-white/10">
                                        <span>Public Booking Page</span>
                                        <span>↗</span>
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('admin.dashboard') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-xl px-3.5 text-sm font-bold {{ request()->routeIs('admin.dashboard') ? 'bg-rally-accent text-white' : 'text-rally-on-dark hover:bg-white/10' }}">
                                    Operations Monitor
                                </a>
                                <a href="{{ route('admin.businesses') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-xl px-3.5 text-sm font-bold {{ request()->routeIs('admin.businesses') ? 'bg-rally-accent text-white' : 'text-rally-on-dark hover:bg-white/10' }}">
                                    Businesses &amp; SaaS Cutoffs
                                </a>
                                <a href="{{ route('businesses.index') }}" data-staff-nav-link class="flex min-h-12 items-center justify-between rounded-xl px-3.5 text-sm font-semibold text-rally-on-dark-muted hover:bg-white/10">
                                    <span>Public Directory</span>
                                    <span>↗</span>
                                </a>
                            @endif
                        </nav>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="border-t border-white/12 pt-4">
                        @csrf
                        <button type="submit" class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-xl bg-white/10 px-4 text-sm font-bold text-rally-on-dark hover:bg-white/18">
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>

            <x-rally.toast />

            {{-- Workspace Content Canvas --}}
            <main class="rally-workspace-enter flex-1 pb-24 lg:pb-10">
                {{ $slot }}
            </main>

            {{-- Mobile Staff Bottom Tab Bar --}}
            <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-rally-border bg-rally-surface/95 px-2 py-1.5 backdrop-blur-md lg:hidden" aria-label="Mobile staff navigation">
                <div class="mx-auto grid max-w-md {{ $portal === 'owner' ? 'grid-cols-4' : 'grid-cols-3' }} gap-1">
                    @if ($portal === 'owner')
                        <a href="{{ route('owner.agenda') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('owner.agenda') ? 'bg-rally-accent text-white' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14"/></svg>
                            <span>Agenda</span>
                        </a>
                        <a href="{{ route('owner.check-in') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('owner.check-in') ? 'bg-rally-accent text-white' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/></svg>
                            <span>Check-In</span>
                        </a>
                        <a href="{{ route('owner.settings') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('owner.settings') ? 'bg-rally-accent text-white' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2"/></svg>
                            <span>Settings</span>
                        </a>
                        <a href="{{ route('businesses.index') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-semibold text-rally-muted">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4h5v5M16 4l-7 7M15 11v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h4"/></svg>
                            <span>Public</span>
                        </a>
                    @else
                        <a href="{{ route('admin.dashboard') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-rally-accent text-white' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/></svg>
                            <span>Monitor</span>
                        </a>
                        <a href="{{ route('admin.businesses') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('admin.businesses') ? 'bg-rally-accent text-white' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17V5l7-2 7 2v12M3 17h14"/></svg>
                            <span>Businesses</span>
                        </a>
                        <a href="{{ route('businesses.index') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-semibold text-rally-muted">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4h5v5M16 4l-7 7M15 11v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h4"/></svg>
                            <span>Public</span>
                        </a>
                    @endif
                </div>
            </nav>
        </div>
    </div>
</body>
</html>
