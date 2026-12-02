@props([
    'title' => 'RALLY Staff Portal',
    'portal' => 'owner', // owner | admin
    'roleLabel' => null,
    'venueName' => null,
])

@php
    $authUser = auth()->user();
    $resolvedRoleLabel = $roleLabel ?? ($authUser?->role?->label() ?? ($portal === 'admin' ? 'Super Admin' : 'Court Owner'));
    $resolvedVenueName = $venueName ?? ($authUser?->venue?->name ?? ($portal === 'admin' ? 'All Partner Venues' : 'Ormoc Pickleball Hub'));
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
<body class="min-h-screen bg-rally-ivory text-rally-charcoal">
    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Desktop Left Productivity Sidebar (Onda Operator Shell in RALLY Palette) --}}
        <aside class="hidden w-64 shrink-0 flex-col justify-between border-r border-rally-border bg-rally-subtle lg:flex">
            <div>
                <div class="flex items-center justify-between border-b border-rally-border px-5 py-4">
                    <a href="{{ $portal === 'admin' ? route('admin.dashboard') : route('owner.agenda') }}" class="rounded-lg">
                        <x-rally.brand-logo theme="light" :showSubtitle="false" />
                    </a>
                    <span class="rounded-full bg-rally-lime px-2.5 py-0.5 text-[10px] font-bold tracking-wide text-rally-forest uppercase">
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
                                    <a href="{{ route('owner.agenda') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('owner.agenda') ? 'bg-rally-surface text-rally-forest font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-ivory hover:text-rally-forest' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14"/>
                                            </svg>
                                            <span>Today's Grid</span>
                                        </span>
                                        <span class="rounded-full bg-rally-court-soft px-2 py-0.5 font-mono text-[11px] font-bold text-rally-court">Live</span>
                                        @if (request()->routeIs('owner.agenda'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-forest" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('owner.check-in') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('owner.check-in') ? 'bg-rally-surface text-rally-forest font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-ivory hover:text-rally-forest' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/>
                                            </svg>
                                            <span>QR Check-In</span>
                                        </span>
                                        @if (request()->routeIs('owner.check-in'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-forest" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('open-play.show', ['session' => 'friday-night-pickleball']) }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold text-rally-muted transition hover:bg-rally-ivory hover:text-rally-forest">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="7" cy="7" r="3"/><circle cx="13" cy="13" r="3"/><path d="M10 10l1.5 1.5"/>
                                            </svg>
                                            <span>Open Play Stack</span>
                                        </span>
                                        <span class="font-mono text-[11px] text-rally-muted">↗</span>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div>
                            <div class="px-3 font-mono text-[10px] font-bold tracking-widest text-rally-muted uppercase">
                                Venue Control
                            </div>
                            <ul class="mt-2 space-y-1">
                                <li>
                                    <a href="{{ route('owner.settings') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('owner.settings') ? 'bg-rally-surface text-rally-forest font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-ivory hover:text-rally-forest' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2M4.3 4.3l1.4 1.4M14.3 14.3l1.4 1.4M15.7 4.3l-1.4 1.4M5.7 14.3l-1.4 1.4"/>
                                            </svg>
                                            <span>Venue Settings</span>
                                        </span>
                                        @if (request()->routeIs('owner.settings'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-forest" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @else
                        <div>
                            <div class="px-3 font-mono text-[10px] font-bold tracking-widest text-rally-muted uppercase">
                                Oversight
                            </div>
                            <ul class="mt-2 space-y-1">
                                <li>
                                    <a href="{{ route('admin.dashboard') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-rally-surface text-rally-forest font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-ivory hover:text-rally-forest' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/>
                                            </svg>
                                            <span>Operations Monitor</span>
                                        </span>
                                        @if (request()->routeIs('admin.dashboard'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-forest" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.venues') }}" class="relative flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold transition {{ request()->routeIs('admin.venues') ? 'bg-rally-surface text-rally-forest font-bold shadow-xs ring-1 ring-rally-border' : 'text-rally-muted hover:bg-rally-ivory hover:text-rally-forest' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 17V5l7-2 7 2v12M3 17h14M8 9h4M8 13h4"/>
                                            </svg>
                                            <span>Venues &amp; Courts</span>
                                        </span>
                                        @if (request()->routeIs('admin.venues'))
                                            <span class="absolute top-2 right-0 bottom-2 w-1 rounded-l-full bg-rally-forest" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif
                </nav>
            </div>

            {{-- Bottom Venue / Role Switcher Card --}}
            <div class="border-t border-rally-border p-3.5">
                <div class="rounded-2xl border border-rally-border bg-rally-surface p-3.5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rally-forest font-mono text-xs font-bold text-rally-lime">
                            {{ $portal === 'admin' ? 'SA' : 'CO' }}
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-xs font-bold text-rally-forest">{{ $resolvedVenueName }}</div>
                            <div class="text-[11px] text-rally-muted">{{ $resolvedRoleLabel }}</div>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-1.5 border-t border-rally-border pt-2.5">
                        <a href="{{ route('venues.index') }}" class="flex min-h-9 items-center justify-center rounded-lg border border-rally-border bg-rally-subtle text-[11px] font-semibold text-rally-charcoal transition hover:border-rally-court">
                            Public Site ↗
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex min-h-9 w-full cursor-pointer items-center justify-center rounded-lg border border-rally-border bg-rally-subtle text-[11px] font-semibold text-rally-muted transition hover:text-rally-forest">
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Right Workspace Area --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Mobile + Tablet Compact Top Context Header (Venue & Switch Role always visible!) --}}
            <header class="sticky top-0 z-40 border-b border-white/10 bg-rally-forest text-rally-on-dark lg:border-rally-border lg:bg-rally-surface/95 lg:text-rally-charcoal lg:backdrop-blur-md">
                <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <a href="{{ $portal === 'admin' ? route('admin.dashboard') : route('owner.agenda') }}" class="lg:hidden">
                            <x-rally.brand-logo theme="dark" :showSubtitle="false" />
                        </a>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-rally-lime px-2.5 py-0.5 text-[10px] font-bold text-rally-forest uppercase">
                                    {{ $resolvedRoleLabel }}
                                </span>
                                <span class="truncate text-xs font-bold text-rally-on-dark lg:text-sm lg:text-rally-forest">
                                    {{ $resolvedVenueName }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="hidden items-center gap-1.5 rounded-full border border-rally-border bg-rally-subtle px-3 py-1 font-mono text-[11px] font-semibold text-rally-muted sm:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full bg-rally-court"></span>
                            GMT+8 · Asia/Manila
                        </span>
                        @if ($portal === 'owner')
                            <a href="{{ route('owner.check-in') }}" class="hidden min-h-11 items-center gap-1.5 rounded-xl border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-forest transition hover:border-rally-court lg:inline-flex">
                                <svg class="h-4 w-4 text-rally-court" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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

            <x-rally.toast />

            {{-- Workspace Content Canvas --}}
            <main class="flex-1 pb-24 lg:pb-10">
                {{ $slot }}
            </main>

            {{-- Mobile Staff Bottom Tab Bar (Thumb-Zone Navigation) --}}
            <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-rally-border bg-rally-surface/95 px-2 py-1.5 backdrop-blur-md lg:hidden" aria-label="Mobile staff navigation">
                <div class="mx-auto grid max-w-md {{ $portal === 'owner' ? 'grid-cols-4' : 'grid-cols-3' }} gap-1">
                    @if ($portal === 'owner')
                        <a href="{{ route('owner.agenda') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('owner.agenda') ? 'bg-rally-forest text-rally-lime' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14"/></svg>
                            <span>Grid</span>
                        </a>
                        <a href="{{ route('owner.check-in') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('owner.check-in') ? 'bg-rally-forest text-rally-lime' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/></svg>
                            <span>Check-In</span>
                        </a>
                        <a href="{{ route('owner.settings') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('owner.settings') ? 'bg-rally-forest text-rally-lime' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2"/></svg>
                            <span>Settings</span>
                        </a>
                        <a href="{{ route('venues.index') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-semibold text-rally-muted">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4h5v5M16 4l-7 7M15 11v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h4"/></svg>
                            <span>Public</span>
                        </a>
                    @else
                        <a href="{{ route('admin.dashboard') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-rally-forest text-rally-lime' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/></svg>
                            <span>Monitor</span>
                        </a>
                        <a href="{{ route('admin.venues') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-bold transition {{ request()->routeIs('admin.venues') ? 'bg-rally-forest text-rally-lime' : 'text-rally-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17V5l7-2 7 2v12M3 17h14"/></svg>
                            <span>Venues</span>
                        </a>
                        <a href="{{ route('venues.index') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-xl text-[11px] font-semibold text-rally-muted">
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
