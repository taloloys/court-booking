@php
    $buttonToneClasses = match ($tone) {
        'dark' => 'border-white/16 bg-rally-ink-deep/75 text-rally-on-dark hover:border-white/30 hover:bg-rally-ink-deep',
        'surface' => 'border-rally-border bg-rally-surface text-rally-charcoal hover:border-rally-accent hover:text-rally-ink',
        default => 'border-white/18 bg-white/8 text-rally-on-dark hover:bg-white/15 lg:border-rally-border lg:bg-rally-subtle lg:text-rally-charcoal lg:hover:border-rally-accent lg:hover:text-rally-ink',
    };

    $buttonSizeClasses = $compact
        ? 'h-11 w-11 md:h-9 md:w-9 rounded-[10px]'
        : 'h-11 w-11 rounded-xl';

    $badgeRingClasses = match ($tone) {
        'dark' => 'ring-[#0F1A2E]',
        'surface' => 'ring-rally-surface',
        default => 'ring-[#0F1A2E] lg:ring-rally-surface',
    };

    $badgeLabel = $unreadCount > 99 ? '99+' : (string) $unreadCount;
    $ariaLabel = $unreadCount > 0
        ? "Notifications ({$unreadCount} unread)"
        : 'Notifications';
@endphp

<div
    wire:poll.10s
    x-data="{ open: false }"
    x-on:click.outside="open = false"
    x-on:keydown.escape.window="open = false"
    class="relative shrink-0"
>
    <button
        type="button"
        x-on:click="open = ! open"
        :aria-expanded="open.toString()"
        aria-haspopup="true"
        aria-label="{{ $ariaLabel }}"
        title="{{ $ariaLabel }}"
        class="relative inline-flex shrink-0 cursor-pointer items-center justify-center border transition duration-200 ease-[var(--ease-onda)] active:scale-[0.96] {{ $buttonSizeClasses }} {{ $buttonToneClasses }}"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
        </svg>

        @if ($unreadCount > 0)
            <span class="pointer-events-none absolute -top-1 -right-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-slot-cancelled-text px-1 text-[10px] font-bold leading-none text-white ring-2 {{ $badgeRingClasses }}">
                {{ $badgeLabel }}
            </span>
        @endif
    </button>

    {{-- Live Notification Popover --}}
    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 -translate-y-1 scale-[0.98]"
        role="region"
        aria-label="Notification center"
        class="fixed top-[64px] right-3 left-3 z-50 overflow-hidden rounded-2xl border border-rally-border bg-rally-surface text-rally-ink shadow-[var(--shadow-rally-float)] sm:absolute sm:top-full sm:right-0 sm:left-auto sm:mt-2 sm:w-[23.5rem]"
    >
        {{-- Header --}}
        <div class="flex items-center justify-between gap-2 border-b border-rally-border bg-rally-subtle/60 px-4 py-3">
            <div class="flex min-w-0 items-center gap-2">
                <h3 class="font-display text-sm font-bold text-rally-ink">Notifications</h3>
                @if ($unreadCount > 0)
                    <span class="inline-flex items-center rounded-full bg-rally-accent px-2 py-0.5 text-[10px] font-bold text-white">
                        {{ $badgeLabel }} new
                    </span>
                @endif
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                @if ($unreadCount > 0)
                    <button
                        type="button"
                        wire:click="markAllAsRead"
                        class="inline-flex min-h-8 cursor-pointer items-center rounded-lg px-2 py-1 text-[11px] font-semibold text-rally-accent transition hover:bg-rally-accent-soft"
                    >
                        Mark all read
                    </button>
                @endif
                <button
                    type="button"
                    x-on:click="open = false"
                    aria-label="Close notifications"
                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-rally-muted transition hover:bg-rally-subtle hover:text-rally-ink"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M5 5l10 10M15 5L5 15"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Filter Tabs --}}
        <div class="flex items-center gap-1.5 border-b border-rally-border px-4 py-2">
            <button
                type="button"
                wire:click="setFilter('all')"
                class="inline-flex min-h-8 cursor-pointer items-center rounded-full px-3 text-[11px] font-semibold transition {{ $filter === 'all' ? 'bg-rally-accent text-white shadow-xs' : 'bg-rally-subtle text-rally-muted hover:text-rally-ink' }}"
            >
                All
            </button>
            <button
                type="button"
                wire:click="setFilter('unread')"
                class="inline-flex min-h-8 cursor-pointer items-center gap-1.5 rounded-full px-3 text-[11px] font-semibold transition {{ $filter === 'unread' ? 'bg-rally-accent text-white shadow-xs' : 'bg-rally-subtle text-rally-muted hover:text-rally-ink' }}"
            >
                <span>Unread</span>
                @if ($unreadCount > 0)
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] leading-none {{ $filter === 'unread' ? 'bg-white/20 text-white' : 'bg-rally-accent-soft text-rally-accent' }}">
                        {{ $badgeLabel }}
                    </span>
                @endif
            </button>
        </div>

        {{-- Notification Feed --}}
        <div class="max-h-[min(62vh,23rem)] divide-y divide-rally-border/75 overflow-y-auto">
            @forelse ($notifications as $item)
                @php
                    $isUnread = $item->isUnread();
                    $iconClasses = match ($item->severity) {
                        \App\Models\UserNotification::SEVERITY_SUCCESS => 'bg-slot-available-bg text-slot-available-text border-slot-available-border/35',
                        \App\Models\UserNotification::SEVERITY_WARNING => 'bg-slot-booked-bg text-slot-booked-text border-slot-booked-border/35',
                        \App\Models\UserNotification::SEVERITY_DANGER => 'bg-slot-cancelled-bg text-slot-cancelled-text border-slot-cancelled-border/35',
                        default => 'bg-rally-accent-soft text-rally-accent border-rally-accent/20',
                    };
                @endphp

                <div
                    wire:key="notif-{{ $item->id }}"
                    class="flex items-start gap-2.5 px-3.5 py-3 transition hover:bg-rally-subtle/75 {{ $isUnread ? 'bg-rally-accent-soft/40' : 'bg-rally-surface' }}"
                >
                    {{-- Severity Icon --}}
                    <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border {{ $iconClasses }}" aria-hidden="true">
                        @if ($item->severity === \App\Models\UserNotification::SEVERITY_SUCCESS)
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16.5 5.5 8.25 13.75 4 9.5"/>
                            </svg>
                        @elseif ($item->severity === \App\Models\UserNotification::SEVERITY_WARNING)
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="10" cy="10" r="7.5"/>
                                <path d="M10 6v4.5l2.5 1.5"/>
                            </svg>
                        @elseif ($item->severity === \App\Models\UserNotification::SEVERITY_DANGER)
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10 3.2 17.5 16.5H2.5L10 3.2Z"/>
                                <path d="M10 8v3.5M10 14.2h.01"/>
                            </svg>
                        @else
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="10" cy="10" r="7.5"/>
                                <path d="M10 9v4.5M10 6.5h.01"/>
                            </svg>
                        @endif
                    </span>

                    {{-- Main Clickable Content --}}
                    <button
                        type="button"
                        wire:click="openNotification({{ $item->id }})"
                        x-on:click="open = false"
                        class="min-w-0 flex-1 cursor-pointer text-left"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-xs leading-snug {{ $isUnread ? 'font-bold text-rally-ink' : 'font-semibold text-rally-charcoal' }}">
                                {{ $item->title }}
                            </p>
                            @if ($isUnread)
                                <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-rally-accent" aria-label="Unread"></span>
                            @endif
                        </div>

                        <p class="mt-0.5 text-[11px] leading-relaxed text-rally-muted">
                            {{ $item->body }}
                        </p>

                        <div class="mt-1.5 flex items-center gap-2 text-[10px] font-medium text-rally-muted">
                            <span>{{ $item->created_at?->diffForHumans() }}</span>
                            @if ($item->action_url)
                                <span aria-hidden="true">·</span>
                                <span class="font-semibold text-rally-accent">Open &rarr;</span>
                            @endif
                        </div>
                    </button>

                    {{-- Quick Mark-as-Read Button --}}
                    @if ($isUnread)
                        <button
                            type="button"
                            wire:click.stop="markAsRead({{ $item->id }})"
                            title="Mark as read"
                            aria-label="Mark notification as read"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-rally-muted transition hover:bg-rally-surface hover:text-rally-accent"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16.5 5.5 8.25 13.75 4 9.5"/>
                            </svg>
                        </button>
                    @endif
                </div>
            @empty
                <div class="px-5 py-8 text-center">
                    <div class="mx-auto mb-2.5 flex h-10 w-10 items-center justify-center rounded-full bg-rally-subtle text-rally-muted">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                        </svg>
                    </div>

                    @if ($filter === 'unread')
                        <p class="text-xs font-bold text-rally-ink">You're all caught up</p>
                        <p class="mt-1 text-[11px] text-rally-muted">No unread notifications right now.</p>
                        @if ($readCount > 0)
                            <button
                                type="button"
                                wire:click="setFilter('all')"
                                class="mt-3 inline-flex min-h-8 cursor-pointer items-center rounded-lg bg-rally-accent-soft px-3 text-[11px] font-semibold text-rally-accent transition hover:bg-rally-accent hover:text-white"
                            >
                                View recent notifications
                            </button>
                        @endif
                    @elseif (! $isAuthenticated && ! $hasTrackedPasses)
                        <p class="text-xs font-bold text-rally-ink">Live Reservation Alerts</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-rally-muted">
                            Book a slot or open your Booking Pass to receive live confirmation, QR payment, and waitlist updates right here.
                        </p>
                        <a
                            href="{{ route('bookings.lookup') }}"
                            x-on:click="open = false"
                            class="mt-3 inline-flex min-h-9 items-center rounded-lg bg-rally-accent px-3.5 text-[11px] font-bold text-white transition hover:bg-rally-accent-hover"
                        >
                            Find My Booking Pass
                        </a>
                    @else
                        <p class="text-xs font-bold text-rally-ink">No notifications yet</p>
                        <p class="mt-1 text-[11px] text-rally-muted">
                            Real-time updates for bookings, payments, queues, and account activity will appear here.
                        </p>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Footer --}}
        <div class="flex items-center justify-between border-t border-rally-border bg-rally-subtle/50 px-4 py-2.5 text-[11px] text-rally-muted">
            <span class="inline-flex items-center gap-1.5 font-mono text-[10px]">
                <span class="h-1.5 w-1.5 rounded-full bg-slot-available-border"></span>
                Live · 10s
            </span>

            @if ($readCount > 0)
                <button
                    type="button"
                    wire:click="clearRead"
                    class="cursor-pointer font-semibold text-rally-muted transition hover:text-slot-cancelled-text"
                >
                    Clear read ({{ $readCount }})
                </button>
            @else
                <span class="text-[10px]">Instant alerts enabled</span>
            @endif
        </div>
    </div>
</div>
