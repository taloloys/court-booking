@props([
    'title' => 'myreservation.space Staff Portal',
    'portal' => 'owner', // owner | admin
    'roleLabel' => null,
    'businessName' => null,
    'subscriptionBadge' => null,
])

@php
    $portal = request()->routeIs('admin.*') ? 'admin' : $portal;
    $authUser = auth()->user();
    $isStaffUser = $authUser?->isBusinessStaff() ?? false;
    $isOwnerOrAdmin = $authUser?->isBusinessOwner() || $authUser?->isSuperAdmin();
    $canCheckInNav = $authUser?->hasStaffPermission(\App\Enums\StaffPermission::CheckIn) ?? false;
    $resolvedRoleLabel = $roleLabel ?? ($authUser?->role?->label() ?? ($portal === 'admin' ? 'Super Admin' : 'Business Owner'));
    $resolvedBusiness = $portal === 'admin' ? null : $authUser?->business;
    $canOpenPlayNav = ($resolvedBusiness?->supportsOpenPlay() ?? false)
        && ($authUser?->hasStaffPermission(\App\Enums\StaffPermission::HostOpenPlay) ?? false);
    $resolvedBusinessName = $businessName ?? ($portal === 'admin' ? 'All Partner Businesses' : ($resolvedBusiness?->name ?? 'Partner Business'));
    $resolvedSubBadge = $isOwnerOrAdmin
        ? ($subscriptionBadge ?? ($portal === 'owner' && $resolvedBusiness ? $resolvedBusiness->subscriptionBadgeText() : null))
        : null;
    $pendingSubPaymentsCount = $portal === 'admin'
        ? \App\Models\SubscriptionPayment::query()->where('status', \App\Enums\SubscriptionPaymentStatus::Pending->value)->count()
        : 0;
    $adminPageCrumb = match (true) {
        request()->routeIs('admin.businesses') => 'Businesses & SaaS Cutoffs',
        request()->routeIs('admin.categories') => 'Business Categories',
        request()->routeIs('admin.reports') => 'Reports & Billing',
        request()->routeIs('admin.messages') => 'Partner Messages',
        request()->routeIs('admin.profile') => 'Account & Profile',
        default => 'Operations Monitor',
    };
    $profileRoute = $portal === 'admin' ? route('admin.profile') : route('owner.profile');
    $isProfileActive = request()->routeIs('admin.profile', 'owner.profile');
    $mobileOwnerNavCount = 1 + ($canCheckInNav ? 1 : 0) + ($isOwnerOrAdmin ? 2 : ($canOpenPlayNav ? 1 : 0));
    $mobileOwnerGridClass = match ($mobileOwnerNavCount) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-3',
        default => 'grid-cols-4',
    };
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <x-myres.favicon-links />
    <x-myres.theme-boot />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-myres-canvas text-myres-charcoal">
    <div class="flex min-h-screen flex-col lg:flex-row">
        {{-- Desktop Left Productivity Sidebar (Onda-Inspired Crisp Ice/Navy Precision) --}}
        <aside class="hidden w-64 shrink-0 border-r border-myres-border bg-myres-surface lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
            <div class="shrink-0 border-b border-myres-border px-4 py-4">
                <a href="{{ $portal === 'admin' ? route('admin.dashboard') : route('owner.agenda') }}" class="flex items-center gap-2.5 rounded-lg">
                    <img
                        src="{{ asset('images/brand-logo.png') }}"
                        alt=""
                        aria-hidden="true"
                        width="36"
                        height="36"
                        class="h-9 w-9 shrink-0 rounded-[10px] object-cover ring-1 ring-myres-border shadow-xs dark:ring-white/15"
                    >
                    <div class="min-w-0">
                        <div class="font-display truncate text-[15px] font-bold tracking-[-0.03em] leading-none text-myres-ink">
                            myreservation<span class="text-myres-accent">.space</span>
                        </div>
                        <div class="mt-1 inline-flex items-center gap-1.5 text-[11px] font-semibold text-myres-muted leading-none">
                            <span class="h-1.5 w-1.5 rounded-full bg-myres-accent" aria-hidden="true"></span>
                            <span>{{ $portal === 'admin' ? 'Super Admin Console' : ($isStaffUser ? 'Staff Companion' : 'Owner Companion') }}</span>
                        </div>
                    </div>
                </a>
            </div>

            <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-3.5 pb-6" aria-label="Staff sidebar navigation">
                @if ($portal === 'owner')
                    <div>
                        <div class="px-3 font-mono text-[10px] font-bold tracking-[0.14em] text-myres-muted uppercase">
                            Operations
                        </div>
                        <ul class="mt-2 space-y-1">
                            <li>
                                <a href="{{ route('owner.agenda') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.agenda') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 {{ request()->routeIs('owner.agenda') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14"/>
                                        </svg>
                                        <span>Today's Agenda</span>
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ request()->routeIs('owner.agenda') ? 'bg-white/15 text-myres-accent-light dark:text-white' : 'bg-slot-available-bg text-slot-available-fg' }}">Live</span>
                                </a>
                            </li>
                            @if ($canCheckInNav)
                                <li>
                                    <a href="{{ route('owner.check-in') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.check-in') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.check-in') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/>
                                            </svg>
                                            <span>QR Check-In</span>
                                        </span>
                                    </a>
                                </li>
                            @endif
                            @if ($canOpenPlayNav)
                                <li>
                                    <a href="{{ route('owner.sessions') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.sessions*') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.sessions*') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/>
                                            </svg>
                                            <span>{{ $resolvedBusiness?->session_label ?: 'Open Play' }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>

                    <div>
                        <div class="px-3 font-mono text-[10px] font-bold tracking-[0.14em] text-myres-muted uppercase">
                            {{ $isOwnerOrAdmin ? 'Business Control' : 'Storefront' }}
                        </div>
                        <ul class="mt-2 space-y-1">
                            @if ($isOwnerOrAdmin)
                                <li>
                                    <a href="{{ route('owner.payments') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.payments') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.payments') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="2.5" y="4.5" width="15" height="11" rx="2"/><path d="M2.5 8.5h15M6 12.5h3"/>
                                            </svg>
                                            <span>Payment History</span>
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('owner.reports') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.reports') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.reports') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 3v14h14"/><path d="M7 13v2M11 9v6M15 6v9"/>
                                            </svg>
                                            <span>Income &amp; Reports</span>
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('owner.staff') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.staff') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.staff') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="8" cy="7" r="3"/><path d="M2.5 17a5.5 5.5 0 0 1 11 0M14 8.5a2.5 2.5 0 1 0 0-5M15.5 12.5a4 4 0 0 1 2.5 3.7"/>
                                            </svg>
                                            <span>Staff &amp; Permissions</span>
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('owner.showroom') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.showroom') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.showroom') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="2.5" y="4" width="15" height="12" rx="2"/><circle cx="7.5" cy="8.5" r="1.2"/><path d="m17.5 13-4-4-6.5 7"/>
                                            </svg>
                                            <span>Showroom Pictures</span>
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('owner.settings') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.settings') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.settings') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2M4.3 4.3l1.4 1.4M14.3 14.3l1.4 1.4M15.7 4.3l-1.4 1.4M5.7 14.3l-1.4 1.4"/>
                                            </svg>
                                            <span>Settings &amp; Payments</span>
                                        </span>
                                    </a>
                                </li>
                            @endif
                            @if ($resolvedBusiness)
                                @php
                                    $ownerChatUnread = app(\App\Services\ChatService::class)->unreadCountForBusiness($resolvedBusiness->id);
                                @endphp
                                <li>
                                    <a href="{{ route('owner.messages') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.messages') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 {{ request()->routeIs('owner.messages') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M17 12.5a1.5 1.5 0 0 1-1.5 1.5H6l-3 3V4.5A1.5 1.5 0 0 1 4.5 3h11A1.5 1.5 0 0 1 17 4.5v8Z"/>
                                            </svg>
                                            <span>Messages</span>
                                        </span>
                                        @if ($ownerChatUnread > 0)
                                            <span class="rounded-full bg-red-600 px-2 py-0.5 font-mono text-[10px] font-bold text-white tabular-nums">{{ $ownerChatUnread }}</span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('businesses.show', ['business' => $resolvedBusiness->slug]) }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold text-myres-muted hover:bg-myres-subtle hover:text-myres-ink">
                                        <span class="inline-flex items-center gap-2.5">
                                            <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4h5v5M16 4l-7 7M15 11v4a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h4"/>
                                            </svg>
                                            <span>Public Page</span>
                                        </span>
                                        <span class="font-mono text-[11px] text-myres-muted">↗</span>
                                    </a>
                                </li>
                            @endif
                            <li>
                                <a href="{{ route('owner.system-manual') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('owner.system-manual') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 {{ request()->routeIs('owner.system-manual') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="10" cy="10" r="7.5"/><path d="M8.5 7.2 13 10l-4.5 2.8V7.2Z" fill="currentColor" stroke="none"/>
                                        </svg>
                                        <span>System Manual (Video)</span>
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ request()->routeIs('owner.system-manual') ? 'bg-white/15 text-myres-accent-light dark:text-white' : 'bg-myres-accent-soft text-myres-accent' }}">Video</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('owner.manual') }}" download="myreservation-space-business-owner-manual.pdf" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold text-myres-muted hover:bg-myres-subtle hover:text-myres-ink">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M10 3v10m0 0-3.5-3.5M10 13l3.5-3.5M4 16h12"/>
                                        </svg>
                                        <span>Owner Manual</span>
                                    </span>
                                    <span class="rounded-full bg-myres-accent-soft px-2 py-0.5 font-mono text-[10px] font-bold text-myres-accent">PDF</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                @else
                    <div>
                        <div class="px-3 font-mono text-[10px] font-bold tracking-[0.14em] text-myres-muted uppercase">
                            Oversight
                        </div>
                        <ul class="mt-2 space-y-1">
                            <li>
                                <a href="{{ route('admin.dashboard') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 {{ request()->routeIs('admin.dashboard') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/>
                                        </svg>
                                        <span>Operations Monitor</span>
                                    </span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.businesses') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('admin.businesses') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 {{ request()->routeIs('admin.businesses') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 17V5l7-2 7 2v12M3 17h14M8 9h4M8 13h4"/>
                                        </svg>
                                        <span>Businesses &amp; SaaS</span>
                                    </span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.categories') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('admin.categories') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 {{ request()->routeIs('admin.categories') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3.5 9.5V4.5a1 1 0 0 1 1-1h5l6.8 6.8a1 1 0 0 1 0 1.4l-4.6 4.6a1 1 0 0 1-1.4 0L3.5 9.5Z"/><circle cx="7" cy="7" r="1"/>
                                        </svg>
                                        <span>Categories</span>
                                    </span>
                                </a>
                            </li>
                            @php
                                $adminChatUnread = app(\App\Services\ChatService::class)->unreadCountForAdmin();
                            @endphp
                            <li>
                                <a href="{{ route('admin.messages') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('admin.messages') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 {{ request()->routeIs('admin.messages') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M17 12.5a1.5 1.5 0 0 1-1.5 1.5H6l-3 3V4.5A1.5 1.5 0 0 1 4.5 3h11A1.5 1.5 0 0 1 17 4.5v8Z"/>
                                        </svg>
                                        <span>Partner Messages</span>
                                    </span>
                                    @if ($adminChatUnread > 0)
                                        <span class="rounded-full bg-red-600 px-2 py-0.5 font-mono text-[10px] font-bold text-white tabular-nums">{{ $adminChatUnread }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports') }}" class="myres-sidebar-link relative flex min-h-11 items-center justify-between rounded-[12px] px-3 text-sm font-semibold {{ request()->routeIs('admin.reports') ? 'bg-myres-ink text-white font-bold shadow-xs dark:bg-myres-accent' : 'text-myres-muted hover:bg-myres-subtle hover:text-myres-ink' }}">
                                    <span class="inline-flex items-center gap-2.5">
                                        <svg class="h-4 w-4 {{ request()->routeIs('admin.reports') ? 'text-myres-accent-light dark:text-white' : 'text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 3v14h14"/><path d="M7 13v2M11 9v6M15 6v9"/>
                                        </svg>
                                        <span>Reports &amp; Billing</span>
                                    </span>
                                    @if ($pendingSubPaymentsCount > 0)
                                        <span class="rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[11px] font-bold text-slot-waitlist-fg tabular-nums">{{ $pendingSubPaymentsCount }}</span>
                                    @endif
                                </a>
                            </li>
                        </ul>
                    </div>
                @endif
            </nav>

            {{-- Bottom Business / Role Card (Warm Cream Accent on Light, Elevated Navy on Dark) --}}
            <div class="shrink-0 border-t border-myres-border p-3.5">
                <div class="rounded-2xl border border-myres-border bg-myres-cream p-3.5">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-myres-ink font-mono text-xs font-bold text-myres-accent-light">
                            {{ $portal === 'admin' ? 'SA' : ($isStaffUser ? 'BS' : 'BO') }}
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-xs font-bold text-myres-ink">{{ $resolvedBusinessName }}</div>
                            <div class="text-[11px] text-myres-muted">{{ $resolvedRoleLabel }}</div>
                        </div>
                    </div>
                    @if ($resolvedSubBadge)
                        <div class="mt-2.5">
                            <span class="inline-flex rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[10px] font-bold text-myres-accent">
                                {{ $resolvedSubBadge }}
                            </span>
                        </div>
                    @endif
                    <div class="mt-3 space-y-2 border-t border-myres-border pt-2.5">
                        <a
                            href="{{ $profileRoute }}"
                            class="flex min-h-10 w-full items-center justify-center gap-2 rounded-[10px] border text-xs font-semibold transition duration-200 {{ $isProfileActive ? 'border-myres-accent bg-myres-accent text-white' : 'border-myres-border bg-myres-surface text-myres-charcoal hover:border-myres-accent hover:text-myres-accent' }}"
                        >
                            <svg class="h-3.5 w-3.5 {{ $isProfileActive ? 'text-white' : 'text-myres-muted' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="10" cy="6.5" r="3"/><path d="M4 16.5a6 6 0 0 1 12 0"/>
                            </svg>
                            <span>Profile Settings</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex min-h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-[10px] border border-myres-border bg-myres-surface text-xs font-semibold text-myres-charcoal transition duration-200 hover:border-myres-ink/35 hover:text-myres-ink">
                                <svg class="h-3.5 w-3.5 text-myres-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M13 15l4-5-4-5M17 10H8M8 3H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/>
                                </svg>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Right Workspace Area --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Mobile + Tablet Compact Top Context Header --}}
            <header class="myres-staff-header sticky top-0 z-40 border-b border-white/10 bg-myres-ink-deep text-white lg:border-myres-border lg:bg-myres-surface/95 lg:text-myres-charcoal lg:backdrop-blur-md">
                <div class="myres-staff-header-inner flex items-center justify-between gap-2 px-3 py-2.5 sm:px-5 lg:gap-3 lg:px-8 lg:py-3">
                    <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-2.5">
                        <button
                            type="button"
                            data-staff-nav-toggle
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-white/18 bg-white/6 text-white transition hover:bg-white/14 lg:hidden"
                            aria-label="Open staff menu"
                            aria-expanded="false"
                            aria-controls="staff-mobile-nav"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M4 8h16M4 16h16"/>
                            </svg>
                        </button>
                        <a href="{{ $portal === 'admin' ? route('admin.dashboard') : route('owner.agenda') }}" class="min-w-0 flex-1 overflow-hidden lg:hidden">
                            <x-myres.brand-logo theme="dark" :showSubtitle="false" :compact="true" class="max-w-full" />
                        </a>
                        <div class="hidden min-w-0 lg:block">
                            @if ($portal === 'admin')
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="font-semibold text-myres-muted">Super Admin</span>
                                    <span class="text-myres-border" aria-hidden="true">/</span>
                                    <span class="font-display truncate text-sm font-bold text-myres-ink dark:text-myres-on-dark">{{ $adminPageCrumb }}</span>
                                </div>
                            @else
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full bg-myres-accent px-2.5 py-0.5 text-[10px] font-bold text-white uppercase">
                                        {{ $resolvedRoleLabel }}
                                    </span>
                                    <span class="font-display truncate text-sm font-bold text-myres-ink dark:text-myres-on-dark">
                                        {{ $resolvedBusinessName }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        @if ($resolvedSubBadge)
                            <span class="hidden items-center rounded-full border border-myres-border bg-myres-accent-soft px-3 py-1 font-mono text-[11px] font-semibold text-myres-accent xl:inline-flex">
                                {{ $resolvedSubBadge }}
                            </span>
                        @endif
                        <span class="hidden items-center gap-1.5 rounded-full border border-myres-border bg-myres-subtle px-3 py-1 font-mono text-[11px] font-semibold text-myres-muted lg:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full bg-slot-available-border"></span>
                            GMT+8 · Asia/Manila
                        </span>
                        <livewire:shared.notification-bell tone="auto" />
                        <x-myres.theme-toggle tone="auto" />
                        @if ($portal === 'owner')
                            <a
                                href="{{ route('owner.system-manual') }}"
                                title="System Manual &amp; Video Guide"
                                aria-label="System Manual &amp; Video Guide"
                                class="inline-flex min-h-11 shrink-0 touch-manipulation items-center gap-1.5 whitespace-nowrap rounded-[12px] border px-2.5 text-[11px] font-bold transition sm:px-3.5 sm:text-xs {{ request()->routeIs('owner.system-manual') ? 'border-myres-accent bg-myres-accent text-white shadow-xs' : 'border-white/18 bg-white/8 text-white hover:bg-white/15 lg:border-myres-border lg:bg-myres-surface lg:text-myres-ink lg:hover:border-myres-accent lg:hover:text-myres-accent' }}"
                            >
                                <svg class="h-4 w-4 shrink-0 {{ request()->routeIs('owner.system-manual') ? 'text-white' : 'text-myres-accent-light lg:text-myres-accent' }}" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="10" cy="10" r="7.5"/><path d="M8.5 7.2 13 10l-4.5 2.8V7.2Z" fill="currentColor" stroke="none"/>
                                </svg>
                                <span class="hidden sm:inline">System Manual</span>
                                <span class="sm:hidden">Guide</span>
                            </a>
                        @endif
                        @if ($portal === 'owner' && $canCheckInNav)
                            <a href="{{ route('owner.check-in') }}" class="hidden min-h-11 items-center gap-1.5 rounded-[12px] border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-ink transition hover:border-myres-accent hover:text-myres-accent lg:inline-flex">
                                <svg class="h-4 w-4 text-myres-accent" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/>
                                </svg>
                                <span>Scan QR</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="shrink-0 lg:hidden">
                            @csrf
                            <button
                                type="submit"
                                title="Sign Out"
                                aria-label="Sign Out"
                                class="inline-flex h-11 w-11 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-[12px] border border-white/18 bg-white/8 text-xs font-semibold text-white transition hover:bg-white/15 sm:w-auto sm:px-3.5"
                            >
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M13 15l4-5-4-5M17 10H8M8 3H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/>
                                </svg>
                                <span class="hidden sm:inline">Sign Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- Mobile Staff Navigation Drawer --}}
            <div
                id="staff-mobile-nav"
                data-staff-nav-backdrop
                class="myres-overlay fixed inset-0 z-50 hidden bg-myres-ink-deep/75 backdrop-blur-[2px] lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Staff navigation drawer"
                aria-hidden="true"
            >
                <div class="myres-drawer-panel flex h-dvh max-h-dvh w-80 max-w-[85vw] flex-col bg-myres-ink-deep p-5 text-white shadow-[var(--shadow-myres-float)] sm:p-6">
                    <div class="flex shrink-0 items-center justify-between gap-2 border-b border-white/12 pb-4">
                        <x-myres.brand-logo theme="dark" :compact="true" class="min-w-0" />
                        <button
                            type="button"
                            data-staff-nav-close
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-[12px] border border-white/18 bg-white/8 text-white"
                            aria-label="Close staff menu"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M5 5l10 10M15 5L5 15"/>
                            </svg>
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto py-4">
                        <div class="rounded-2xl border border-white/12 bg-white/5 p-3.5">
                            <div class="text-xs font-bold text-myres-accent-light">{{ $resolvedRoleLabel }}</div>
                            <div class="font-display mt-0.5 truncate text-sm font-bold text-white">{{ $resolvedBusinessName }}</div>
                            @if ($resolvedSubBadge)
                                <div class="mt-1 font-mono text-[11px] text-myres-on-dark-muted">{{ $resolvedSubBadge }}</div>
                            @endif
                        </div>

                        <nav class="mt-4 space-y-1.5" aria-label="Mobile staff drawer links">
                            @if ($portal === 'owner')
                                <a href="{{ route('owner.agenda') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.agenda') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    Today's Agenda
                                </a>
                                @if ($canCheckInNav)
                                    <a href="{{ route('owner.check-in') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.check-in') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                        QR &amp; Code Check-In
                                    </a>
                                @endif
                                @if ($canOpenPlayNav)
                                    <a href="{{ route('owner.sessions') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.sessions*') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                        {{ $resolvedBusiness?->session_label ?: 'Open Play' }} Sessions
                                    </a>
                                @endif
                                @if ($isOwnerOrAdmin)
                                    <a href="{{ route('owner.payments') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.payments') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                        Payment History
                                    </a>
                                    <a href="{{ route('owner.reports') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.reports') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                        Income &amp; Activity Reports
                                    </a>
                                    <a href="{{ route('owner.staff') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.staff') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                        Staff &amp; Permissions
                                    </a>
                                    <a href="{{ route('owner.showroom') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.showroom') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                        Showroom Pictures
                                    </a>
                                    <a href="{{ route('owner.settings') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.settings') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                        Settings &amp; Direct QR Payments
                                    </a>
                                @endif
                                @if ($resolvedBusiness)
                                    <a href="{{ route('businesses.show', ['business' => $resolvedBusiness->slug]) }}" data-staff-nav-link class="flex min-h-12 items-center justify-between rounded-[12px] px-3.5 text-sm font-semibold text-myres-on-dark-muted hover:bg-white/10">
                                        <span>Public Booking Page</span>
                                        <span>↗</span>
                                    </a>
                                @endif
                                <a href="{{ route('owner.system-manual') }}" data-staff-nav-link class="flex min-h-12 items-center justify-between rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.system-manual') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    <span>System Manual (Video)</span>
                                    <span class="rounded-full bg-white/15 px-2 py-0.5 font-mono text-[10px] font-bold text-white">Video</span>
                                </a>
                                <a href="{{ route('owner.manual') }}" download="myreservation-space-business-owner-manual.pdf" data-staff-nav-link class="flex min-h-12 items-center justify-between rounded-[12px] px-3.5 text-sm font-semibold text-myres-accent-light hover:bg-white/10">
                                    <span>Download Owner Manual</span>
                                    <span class="rounded-full bg-white/12 px-2 py-0.5 font-mono text-[10px] font-bold text-white">PDF</span>
                                </a>
                                <a href="{{ route('owner.profile') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('owner.profile') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    Account &amp; Profile
                                </a>
                            @else
                                <a href="{{ route('admin.dashboard') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('admin.dashboard') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    Operations Monitor
                                </a>
                                <a href="{{ route('admin.businesses') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('admin.businesses') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    Businesses &amp; SaaS Cutoffs
                                </a>
                                <a href="{{ route('admin.categories') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('admin.categories') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    Business Categories
                                </a>
                                <a href="{{ route('admin.reports') }}" data-staff-nav-link class="flex min-h-12 items-center justify-between rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('admin.reports') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    <span>Reports &amp; Billing</span>
                                    @if ($pendingSubPaymentsCount > 0)
                                        <span class="rounded-full bg-slot-waitlist-bg px-2 py-0.5 font-mono text-[11px] font-bold text-slot-waitlist-fg tabular-nums">{{ $pendingSubPaymentsCount }}</span>
                                    @endif
                                </a>
                                <a href="{{ route('admin.profile') }}" data-staff-nav-link class="flex min-h-12 items-center rounded-[12px] px-3.5 text-sm font-bold {{ request()->routeIs('admin.profile') ? 'bg-myres-accent text-white' : 'text-white hover:bg-white/10' }}">
                                    Account &amp; Profile
                                </a>
                            @endif
                        </nav>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="shrink-0 border-t border-white/12 pt-4">
                        @csrf
                        <button type="submit" class="flex min-h-12 w-full cursor-pointer items-center justify-center rounded-[12px] bg-white/10 px-4 text-sm font-bold text-white hover:bg-white/18">
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>

            <x-myres.toast />
            <x-myres.theme-customizer />

            {{-- Workspace Content Canvas --}}
            <main class="myres-workspace-enter flex-1 pb-[calc(5.5rem+env(safe-area-inset-bottom))] lg:pb-10">
                {{ $slot }}
            </main>

            {{-- Mobile Staff Bottom Tab Bar --}}
            <nav class="myres-mobile-bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-myres-border bg-myres-surface/95 px-2 pt-1.5 pb-[max(0.375rem,env(safe-area-inset-bottom))] backdrop-blur-md lg:hidden" aria-label="Mobile staff navigation">
                <div class="mx-auto grid max-w-md {{ $portal === 'owner' ? $mobileOwnerGridClass : 'grid-cols-4' }} gap-1 sm:max-w-xl">
                    @if ($portal === 'owner')
                        <a href="{{ route('owner.agenda') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('owner.agenda') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="14" height="13" rx="2"/><path d="M7 2v4M13 2v4M3 9h14"/></svg>
                            <span>Agenda</span>
                        </a>
                        @if ($canCheckInNav)
                            <a href="{{ route('owner.check-in') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('owner.check-in') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V4a1 1 0 0 1 1-1h3M17 7V4a1 1 0 0 0-1-1h-3M3 13v3a1 1 0 0 0 1 1h3M17 13v3a1 1 0 0 1-1 1h-3M7 10h6"/></svg>
                                <span>Check-In</span>
                            </a>
                        @endif
                        @if ($isOwnerOrAdmin)
                            <a href="{{ route('owner.settings') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('owner.settings') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2"/></svg>
                                <span>Settings</span>
                            </a>
                            <a href="{{ route('owner.reports') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('owner.reports') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v14h14"/><path d="M7 13v2M11 9v6M15 6v9"/></svg>
                                <span>Reports</span>
                            </a>
                        @elseif ($canOpenPlayNav)
                            <a href="{{ route('owner.sessions') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('owner.sessions*') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/></svg>
                                <span>Sessions</span>
                            </a>
                        @endif
                    @else
                        <a href="{{ route('admin.dashboard') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/></svg>
                            <span>Monitor</span>
                        </a>
                        <a href="{{ route('admin.businesses') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('admin.businesses') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17V5l7-2 7 2v12M3 17h14"/></svg>
                            <span>Businesses</span>
                        </a>
                        <a href="{{ route('admin.categories') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('admin.categories') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 9.5V4.5a1 1 0 0 1 1-1h5l6.8 6.8a1 1 0 0 1 0 1.4l-4.6 4.6a1 1 0 0 1-1.4 0L3.5 9.5Z"/><circle cx="7" cy="7" r="1"/></svg>
                            <span>Categories</span>
                        </a>
                        <a href="{{ route('admin.reports') }}" class="flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[12px] text-[11px] font-bold transition {{ request()->routeIs('admin.reports') ? 'bg-myres-ink text-white dark:bg-myres-accent' : 'text-myres-muted' }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v14h14"/><path d="M7 13v2M11 9v6M15 6v9"/></svg>
                            <span>Reports</span>
                        </a>
                    @endif
                </div>
            </nav>
        </div>
    </div>

    @if ($authUser?->isSuperAdmin() && ! request()->routeIs('admin.messages'))
        <livewire:admin.admin-chat-widget :wire:key="'admin-float-chat'" />
    @elseif ($portal === 'owner' && $resolvedBusiness && ! request()->routeIs('owner.messages'))
        <livewire:owner.owner-chat-widget :business="$resolvedBusiness" :wire:key="'owner-float-chat-'.$resolvedBusiness->id" />
    @endif
</body>
</html>
