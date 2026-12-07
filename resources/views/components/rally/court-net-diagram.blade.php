@props([
    'sideA' => collect(),
    'sideB' => collect(),
    'roundStartedAt' => null,
    'unitName' => 'Court',
])

@php
    $activeCount = $sideA->count() + $sideB->count();
    $elapsedMinutes = $roundStartedAt ? max(0, (int) $roundStartedAt->diffInMinutes(now())) : null;
@endphp

{{-- Live On-Court 4-Player Paddle Stack Board --}}
<div class="relative overflow-hidden rounded-2xl border border-white/15 bg-rally-ink p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="h-2.5 w-2.5 rounded-full {{ $activeCount > 0 ? 'animate-pulse bg-slot-available-border ring-4 ring-slot-available-border/20' : 'bg-rally-accent-light ring-4 ring-rally-accent-light/20' }}"></span>
            <h2 class="text-lg font-bold tracking-tight text-rally-on-dark">On Court Now · {{ $unitName }}</h2>
        </div>
        <span class="rounded-full border border-white/15 bg-rally-ink-deep/80 px-3 py-1 font-mono text-xs font-bold text-rally-accent-light tabular-nums">
            {{ $activeCount }} ACTIVE NOW
        </span>
    </div>

    {{-- Court Blueprint Container --}}
    <div class="relative rounded-2xl border border-rally-accent-light/30 bg-rally-ink-deep/85 p-4 sm:p-5">
        <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-25" viewBox="0 0 600 220" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <rect x="14" y="14" width="572" height="192" rx="8" stroke="#E8C5B8" stroke-width="1.25"/>
            <line x1="210" y1="14" x2="210" y2="206" stroke="#F8FAFC" stroke-width="1" stroke-dasharray="4 4"/>
            <line x1="390" y1="14" x2="390" y2="206" stroke="#F8FAFC" stroke-width="1" stroke-dasharray="4 4"/>
            <line x1="14" y1="110" x2="210" y2="110" stroke="#F8FAFC" stroke-width="1"/>
            <line x1="390" y1="110" x2="586" y2="110" stroke="#F8FAFC" stroke-width="1"/>
        </svg>

        @if ($activeCount > 0)
            <div class="relative grid grid-cols-1 items-center gap-4 md:grid-cols-11">
                <div class="flex flex-col gap-3 md:col-span-5">
                    @foreach ($sideA as $player)
                        <div class="flex items-center justify-between rounded-xl border border-white/15 bg-rally-ink/90 px-3.5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rally-accent font-mono text-xs font-bold text-white tabular-nums">
                                    #{{ $player->queue_number }}
                                </span>
                                <div>
                                    <div class="text-sm font-bold text-rally-on-dark">{{ $player->participant_name }}</div>
                                    <div class="text-[11px] text-rally-on-dark-muted">Side A · {{ $player->skillLabel() }}</div>
                                </div>
                            </div>
                            <span class="rounded-full bg-rally-accent/25 px-2.5 py-0.5 text-[11px] font-bold text-rally-accent-light">Playing</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-row items-center justify-center gap-3 md:col-span-1 md:flex-col">
                    <div class="h-px flex-1 bg-rally-accent-light/40 md:h-12 md:w-px md:flex-none"></div>
                    <div class="flex flex-col items-center rounded-xl border border-rally-accent-light/50 bg-rally-ink px-3 py-1.5 text-center shadow-xs">
                        <span class="text-[10px] font-semibold tracking-wider text-rally-on-dark-muted uppercase">NET</span>
                        <span class="font-mono text-xs font-bold text-rally-accent-light tabular-nums">
                            {{ $elapsedMinutes !== null ? "{$elapsedMinutes}m" : 'LIVE' }}
                        </span>
                    </div>
                    <div class="h-px flex-1 bg-rally-accent-light/40 md:h-12 md:w-px md:flex-none"></div>
                </div>

                <div class="flex flex-col gap-3 md:col-span-5">
                    @foreach ($sideB as $player)
                        <div class="flex items-center justify-between rounded-xl border border-white/15 bg-rally-ink/90 px-3.5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rally-accent font-mono text-xs font-bold text-white tabular-nums">
                                    #{{ $player->queue_number }}
                                </span>
                                <div>
                                    <div class="text-sm font-bold text-rally-on-dark">{{ $player->participant_name }}</div>
                                    <div class="text-[11px] text-rally-on-dark-muted">Side B · {{ $player->skillLabel() }}</div>
                                </div>
                            </div>
                            <span class="rounded-full bg-rally-accent/25 px-2.5 py-0.5 text-[11px] font-bold text-rally-accent-light">Playing</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="relative py-8 text-center">
                <p class="text-sm font-bold text-rally-on-dark">Waiting for the host to start the first round</p>
                <p class="mt-1 text-xs text-rally-on-dark-muted">
                    Check in at the court desk when you arrive—once 4 players are checked in, the host rotates the first batch onto {{ $unitName }}.
                </p>
            </div>
        @endif
    </div>
</div>
