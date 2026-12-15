@php
    use App\Enums\GroupSessionStatus;
@endphp

<div wire:poll.8s.visible>
    <section class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        {{-- Top Bar --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('owner.sessions') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-rally-muted hover:text-rally-accent">
                ← Back to All {{ $business->session_label ?: 'Open Play' }} Sessions
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    data-copy-text="{{ $publicUrl }}"
                    class="min-h-11 cursor-pointer rounded-xl border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-charcoal transition hover:border-rally-accent hover:text-rally-accent"
                >
                    Copy Public Link
                </button>
                <a
                    href="{{ $publicUrl }}"
                    target="_blank"
                    class="inline-flex min-h-11 items-center rounded-xl border border-rally-border bg-rally-surface px-3.5 text-xs font-bold text-rally-accent transition hover:bg-rally-accent-soft"
                >
                    Open TV Board ↗
                </a>
            </div>
        </div>

        {{-- Hero Command Strip --}}
        <div class="relative overflow-hidden rounded-3xl bg-rally-ink p-6 text-rally-on-dark shadow-[var(--shadow-rally-card)]">
            <x-rally.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-70" />
            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-rally.status-pill
                            :variant="match ($session->status) {
                                GroupSessionStatus::Open => 'confirmed',
                                GroupSessionStatus::InProgress => 'accent',
                                GroupSessionStatus::Full => 'waitlisted',
                                GroupSessionStatus::Cancelled => 'cancelled',
                                default => 'default',
                            }"
                        >
                            {{ $session->status->label() }}
                        </x-rally.status-pill>
                        <span class="font-mono text-xs font-bold text-rally-accent-light tabular-nums">
                            {{ $board['activeRosterCount'] }}/{{ $session->max_participants }} Joined · {{ $board['checkedInCount'] }} Checked In · {{ $board['waitlistCount'] }} Waitlist
                        </span>
                    </div>
                    <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-rally-on-dark sm:text-3xl">
                        {{ $session->title }}
                    </h1>
                    <p class="mt-1 text-xs text-rally-on-dark-muted sm:text-sm">
                        {{ $session->bookableUnit?->name }} · {{ $session->formattedDate() }} · <span class="font-mono">{{ $session->formattedTimeWindow() }}</span> · {{ $session->formattedRate() }}
                    </p>
                </div>

                @if ($session->isAcceptingRegistrations())
                    <div class="flex flex-wrap items-center gap-3">
                        <x-rally.button
                            type="button"
                            wire:click="rotateNextBatch"
                            variant="primary"
                            class="min-h-14 px-6 text-base"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/>
                            </svg>
                            <span>{{ $board['onCourt']->isEmpty() ? "Start Round (Next {$session->batch_size})" : "Rotate Next {$session->batch_size} Up" }}</span>
                        </x-rally.button>
                    </div>
                @endif
            </div>
        </div>

        @if ($actionError)
            <div role="alert" class="mt-4 rounded-2xl border border-slot-danger-fg/30 bg-slot-danger-bg px-4 py-3 text-xs font-semibold text-slot-danger-fg">
                {{ $actionError }}
            </div>
        @endif

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left 7 cols: Active Court + On Deck + Waiting Queue --}}
            <div class="flex flex-col gap-5 lg:col-span-7">
                {{-- On Court --}}
                <div class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-rally-ink">On Court Now ({{ $board['onCourt']->count() }})</h2>
                        <span class="font-mono text-xs text-rally-muted">{{ $session->bookableUnit?->name }}</span>
                    </div>

                    @if ($board['onCourt']->isNotEmpty())
                        <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            @foreach ($board['onCourt'] as $player)
                                <div wire:key="host-active-{{ $player->id }}" class="flex items-center justify-between rounded-2xl border border-rally-accent/30 bg-rally-accent-soft/75 px-3.5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rally-accent font-mono text-xs font-bold text-white tabular-nums">#{{ $player->queue_number }}</span>
                                        <div>
                                            <div class="text-sm font-bold text-rally-ink">{{ $player->participant_name }}</div>
                                            <div class="text-[11px] text-rally-muted">{{ $player->skillLabel() }} · {{ $player->games_played }} played</div>
                                        </div>
                                    </div>
                                    @if ($session->isAcceptingRegistrations())
                                        <button type="button" wire:click="removePlayer({{ $player->id }})" class="min-h-11 cursor-pointer px-2 text-xs font-semibold text-slot-danger-fg hover:underline">
                                            Remove
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 rounded-2xl border border-dashed border-rally-border bg-rally-subtle p-4 text-xs text-rally-muted">
                            No players on court yet. Check in arriving players on the right, then tap <strong>Start Round</strong>.
                        </p>
                    @endif
                </div>

                {{-- On Deck & Paddle Queue --}}
                <div class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-rally-ink">
                            On Deck &amp; Checked-In Queue ({{ $board['onDeck']->count() + $board['waitingQueue']->count() }})
                        </h2>
                        <span class="rounded-full bg-rally-accent-soft px-2.5 py-0.5 font-mono text-[11px] font-bold text-rally-accent">
                            Next {{ $session->batch_size }} highlighted
                        </span>
                    </div>

                    @php $allQueued = $board['onDeck']->concat($board['waitingQueue']); @endphp
                    @if ($allQueued->isNotEmpty())
                        <ul class="mt-4 flex flex-col gap-2">
                            @foreach ($allQueued as $idx => $player)
                                @php $isOnDeck = $idx < $session->batch_size; @endphp
                                <li wire:key="host-queue-{{ $player->id }}" class="flex items-center justify-between gap-3 rounded-2xl border px-3.5 py-2.5 {{ $isOnDeck ? 'border-rally-accent/35 bg-rally-accent-soft/45' : 'border-rally-border bg-rally-subtle' }}">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg font-mono text-xs font-bold tabular-nums {{ $isOnDeck ? 'bg-rally-ink text-rally-accent-light' : 'bg-white text-rally-charcoal ring-1 ring-rally-border' }}">
                                            #{{ $player->queue_number }}
                                        </span>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm font-bold text-rally-ink">{{ $player->participant_name }}</span>
                                                @if ($isOnDeck)
                                                    <span class="rounded-md bg-rally-accent px-1.5 py-0.5 font-mono text-[10px] font-bold text-white">ON DECK</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-rally-muted">{{ $player->skillLabel() }} · {{ $player->games_played }} games played</div>
                                        </div>
                                    </div>
                                    @if ($session->isAcceptingRegistrations())
                                        <button type="button" wire:click="removePlayer({{ $player->id }})" class="min-h-11 cursor-pointer px-2 text-xs font-semibold text-slot-danger-fg hover:underline">
                                            Remove
                                        </button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-xs text-rally-muted">No checked-in players waiting in the rotation queue.</p>
                    @endif
                </div>

                {{-- Session Lifecycle Controls --}}
                @if ($session->isAcceptingRegistrations())
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-rally-border bg-rally-surface p-5">
                        <div>
                            <div class="text-xs font-bold text-rally-ink uppercase">Session Controls</div>
                            <p class="mt-0.5 text-xs text-rally-muted">End the session when done, or cancel to immediately release court hours.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-rally.button
                                type="button"
                                wire:click="completeSession"
                                wire:confirm="Mark this Open Play session as Completed?"
                                variant="secondary"
                            >
                                Complete Session
                            </x-rally.button>
                            @if ($canManageBusiness)
                                <x-rally.button
                                    type="button"
                                    wire:click="cancelSession"
                                    wire:confirm="Cancel this session and release the locked court hours?"
                                    variant="danger"
                                >
                                    Cancel &amp; Release Court
                                </x-rally.button>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right 5 cols: Check-In Desk, Waitlist Promoter, Walk-In Add --}}
            <aside class="flex flex-col gap-5 lg:col-span-5">
                {{-- Pre-Check-In Roster --}}
                <div class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-rally-ink">Awaiting Check-In ({{ $board['registered']->count() }})</h2>
                        <span class="font-mono text-xs text-rally-muted">Collect {{ $session->formattedRate() }}</span>
                    </div>

                    @if ($board['registered']->isNotEmpty())
                        <ul class="mt-4 flex flex-col gap-2.5">
                            @foreach ($board['registered'] as $player)
                                <li wire:key="host-reg-{{ $player->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-rally-border bg-rally-subtle p-3">
                                    <div>
                                        <div class="text-sm font-bold text-rally-ink">#{{ $player->queue_number }} · {{ $player->participant_name }}</div>
                                        <div class="font-mono text-[11px] text-rally-muted">{{ $player->contact }} · {{ $player->skillLabel() }}</div>
                                    </div>
                                    @if ($session->isAcceptingRegistrations())
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="checkInPlayer({{ $player->id }})"
                                                class="min-h-11 cursor-pointer rounded-xl bg-rally-accent px-3.5 text-xs font-bold text-white transition hover:bg-rally-accent-hover"
                                            >
                                                Check In
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="removePlayer({{ $player->id }})"
                                                class="min-h-11 cursor-pointer rounded-xl border border-rally-border bg-rally-surface px-2.5 text-xs font-semibold text-slot-danger-fg hover:bg-slot-danger-bg"
                                            >
                                                ✕
                                            </button>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-xs text-rally-muted">Everyone registered has already checked in.</p>
                    @endif
                </div>

                {{-- Overflow Waitlist Promoter --}}
                <div class="rounded-3xl border border-slot-waitlist-border/50 bg-slot-waitlist-bg/35 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-rally-ink">Waitlist ({{ $board['waitlistCount'] }})</h2>
                        @if ($session->isAcceptingRegistrations() && $board['waitlistCount'] > 0 && $board['spotsLeft'] > 0)
                            <button
                                type="button"
                                wire:click="promoteWaitlist"
                                class="min-h-11 cursor-pointer rounded-xl bg-rally-accent px-3.5 text-xs font-bold text-white transition hover:bg-rally-accent-hover"
                            >
                                Promote Next (#1)
                            </button>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-rally-muted">
                        @if ($board['spotsLeft'] > 0 && $board['waitlistCount'] > 0)
                            {{ $board['spotsLeft'] }} spot(s) open! Tap <strong>Promote Next</strong> to confirm the #1 waitlisted player.
                        @else
                            Remove a no-show player to open a spot, then promote the next person in line.
                        @endif
                    </p>

                    @if ($board['waitlist']->isNotEmpty())
                        <ul class="mt-3 flex flex-col gap-2">
                            @foreach ($board['waitlist'] as $idx => $player)
                                <li wire:key="host-wl-{{ $player->id }}" class="flex items-center justify-between rounded-xl border border-slot-waitlist-border/35 bg-rally-surface px-3 py-2 text-xs">
                                    <div>
                                        <span class="font-bold text-rally-ink">Waitlist #{{ $idx + 1 }} · {{ $player->participant_name }}</span>
                                        <span class="ml-1 font-mono text-rally-muted">({{ $player->contact }})</span>
                                    </div>
                                    @if ($session->isAcceptingRegistrations())
                                        <button type="button" wire:click="removePlayer({{ $player->id }})" class="min-h-9 cursor-pointer px-1.5 font-semibold text-slot-danger-fg hover:underline">
                                            Remove
                                        </button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Quick Walk-In Player Form --}}
                @if ($session->isAcceptingRegistrations())
                    <div class="rounded-3xl border border-rally-border bg-rally-surface p-5 shadow-[var(--shadow-rally-card)]">
                        <h2 class="text-base font-bold text-rally-ink">Add Walk-In Player</h2>
                        <p class="mt-1 text-xs text-rally-muted">Register an on-site player directly into the session (or waitlist if full).</p>

                        <form wire:submit="addWalkInPlayer" class="mt-4 flex flex-col gap-3">
                            <div>
                                <input
                                    type="text"
                                    wire:model="walkInName"
                                    required
                                    placeholder="Participant name"
                                    aria-label="Walk-in participant name"
                                    class="min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3.5 text-sm focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                                >
                                @error('walkInName') <p class="mt-1 text-[11px] text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <input
                                        type="tel"
                                        inputmode="numeric"
                                        pattern="[0-9]{10,13}"
                                        maxlength="24"
                                        data-digits-only
                                        wire:model="walkInPhone"
                                        required
                                        title="Enter 10 to 13 digits only (e.g. 09175559001)"
                                        placeholder="09175559001"
                                        oninput="this.value = this.value.replace(/\D/g, '').slice(0, 13);"
                                        aria-label="Walk-in participant phone"
                                        class="min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 font-mono text-xs placeholder:font-normal placeholder:text-rally-muted/45 focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                                    >
                                    @error('walkInPhone') <p class="mt-1 text-[11px] text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                                <select
                                    wire:model="walkInSkill"
                                    aria-label="Walk-in player skill level"
                                    class="min-h-11 w-full rounded-xl border border-rally-border bg-rally-subtle px-3 text-xs focus:border-rally-accent focus:bg-rally-surface focus:outline-none"
                                >
                                    @foreach ($skillLevels as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-medium text-rally-charcoal">
                                <input type="checkbox" wire:model="walkInAutoCheckIn" class="h-4 w-4 rounded accent-rally-accent">
                                <span>Check in immediately &amp; add to live queue</span>
                            </label>
                            <x-rally.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="addWalkInPlayer" class="w-full">
                                Add Participant
                            </x-rally.button>
                        </form>
                    </div>
                @endif
            </aside>
        </div>
    </section>
</div>
