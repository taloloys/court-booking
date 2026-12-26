@php
    use App\Enums\GroupSessionStatus;
@endphp

<div wire:poll.8s.visible>
    <section class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        {{-- Top Bar --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('owner.sessions') }}" class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-myres-muted hover:text-myres-accent">
                ← Back to All {{ $business->session_label ?: 'Open Play' }} Sessions
            </a>

            <div class="flex flex-wrap items-center gap-2">
                @if ($canManageBusiness && $session->isAcceptingRegistrations())
                    <button
                        type="button"
                        wire:click="openEditModal"
                        class="min-h-11 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                    >
                        Edit Session
                    </button>
                @endif
                <button
                    type="button"
                    data-copy-text="{{ $publicUrl }}"
                    class="min-h-11 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                >
                    Copy Public Link
                </button>
                <a
                    href="{{ $publicUrl }}"
                    target="_blank"
                    class="inline-flex min-h-11 items-center rounded-xl border border-myres-border bg-myres-surface px-3.5 text-xs font-bold text-myres-accent transition hover:bg-myres-accent-soft"
                >
                    Open TV Board ↗
                </a>
            </div>
        </div>

        {{-- Hero Command Strip --}}
        <div class="relative overflow-hidden rounded-3xl bg-myres-ink p-6 text-myres-on-dark shadow-[var(--shadow-myres-card)]">
            <x-myres.court-backdrop variant="dark" class="absolute inset-0 h-full w-full opacity-70" />
            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-myres.status-pill
                            :variant="match ($session->status) {
                                GroupSessionStatus::Open => 'confirmed',
                                GroupSessionStatus::InProgress => 'accent',
                                GroupSessionStatus::Full => 'waitlisted',
                                GroupSessionStatus::Cancelled => 'cancelled',
                                default => 'default',
                            }"
                        >
                            {{ $session->status->label() }}
                        </x-myres.status-pill>
                        <span class="font-mono text-xs font-bold text-myres-accent-light tabular-nums">
                            {{ $board['activeRosterCount'] }}/{{ $session->max_participants }} Joined · {{ $board['checkedInCount'] }} Checked In · {{ $board['waitlistCount'] }} Waitlist
                        </span>
                    </div>
                    <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-myres-on-dark sm:text-3xl">
                        {{ $session->title }}
                    </h1>
                    <p class="mt-1 text-xs text-myres-on-dark-muted sm:text-sm">
                        {{ $session->courtSummaryLabel() }} · {{ $session->formattedDate() }} · <span class="font-mono">{{ $session->formattedTimeWindow() }}</span> · {{ $session->formattedRate() }} · {{ $session->skillTierLabel() }} · {{ $session->rotationModeLabel() }}
                        @if ($board['collectedRevenue'] > 0)
                            · <span class="font-mono font-bold text-myres-accent-light">₱{{ number_format($board['collectedRevenue'], 0) }} Collected ({{ $board['paidCount'] }} Paid)</span>
                        @endif
                    </p>
                </div>

                @if ($session->isAcceptingRegistrations())
                    <div class="flex flex-wrap items-center gap-3">
                        <x-myres.button
                            type="button"
                            wire:click="rotateNextBatch"
                            variant="primary"
                            class="min-h-14 px-6 text-base"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 10a7 7 0 1 1-2.05-4.95L17 7M17 3v4h-4"/>
                            </svg>
                            <span>{{ $board['onCourt']->isEmpty() ? "Start Round (Next {$session->batch_size})" : "Rotate Next {$session->batch_size} Up" }}</span>
                        </x-myres.button>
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
                <div class="rounded-3xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-myres-ink">On Court Now ({{ $board['onCourt']->count() }})</h2>
                        <span class="font-mono text-xs text-myres-muted">{{ $session->courtSummaryLabel() }} · {{ $session->rotationModeLabel() }}</span>
                    </div>

                    @if (($session->rotation_mode ?? 'paddle_stack') === 'winners_stay' && $board['onCourt']->isNotEmpty())
                        <p class="mt-2 text-[11px] font-semibold text-myres-accent">
                            Winners Stay (Max 2): check the winning players below before tapping Rotate.
                        </p>
                    @endif

                    @if ($board['onCourt']->isNotEmpty())
                        <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            @foreach ($board['onCourt'] as $player)
                                <div wire:key="host-active-{{ $player->id }}" class="flex items-center justify-between gap-2 rounded-2xl border border-myres-accent/30 bg-myres-accent-soft/75 px-3.5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        @if (($session->rotation_mode ?? 'paddle_stack') === 'winners_stay' && $session->isAcceptingRegistrations())
                                            <input type="checkbox" wire:model="winnerRegistrationIds" value="{{ $player->id }}" aria-label="Mark {{ $player->participant_name }} as winner" class="h-4 w-4 rounded accent-myres-accent">
                                        @endif
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-myres-accent font-mono text-xs font-bold text-white tabular-nums">#{{ $player->queue_number }}</span>
                                        <div>
                                            <div class="text-sm font-bold text-myres-ink">{{ $player->participant_name }}</div>
                                            <div class="text-[11px] text-myres-muted">
                                                {{ $player->skillLabel() }} · {{ $player->games_played }} played
                                                @if ($player->assignedUnit)
                                                    · <strong class="text-myres-accent">{{ $player->assignedUnit->name }}</strong>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    @if ($session->isAcceptingRegistrations())
                                        <div class="flex items-center gap-1">
                                            <button type="button" wire:click="togglePause({{ $player->id }})" class="min-h-10 cursor-pointer rounded-lg px-2 text-[11px] font-semibold text-myres-muted hover:bg-myres-surface hover:text-myres-ink">
                                                Sit Out
                                            </button>
                                            <button type="button" wire:click="removePlayer({{ $player->id }})" class="min-h-10 cursor-pointer px-2 text-xs font-semibold text-slot-danger-fg hover:underline">
                                                Remove
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 rounded-2xl border border-dashed border-myres-border bg-myres-subtle p-4 text-xs text-myres-muted">
                            No players on court yet. Check in arriving players on the right, then tap <strong>Start Round</strong>.
                        </p>
                    @endif
                </div>

                {{-- On Deck & Paddle Queue --}}
                <div class="rounded-3xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-myres-ink">
                            On Deck &amp; Checked-In Queue ({{ $board['onDeck']->count() + $board['waitingQueue']->count() }})
                        </h2>
                        <span class="rounded-full bg-myres-accent-soft px-2.5 py-0.5 font-mono text-[11px] font-bold text-myres-accent">
                            Next {{ $session->batch_size }} highlighted
                        </span>
                    </div>

                    @php $allQueued = $board['onDeck']->concat($board['waitingQueue']); @endphp
                    @if ($allQueued->isNotEmpty())
                        <ul class="mt-4 flex flex-col gap-2">
                            @foreach ($allQueued as $idx => $player)
                                @php $isOnDeck = $idx < $session->batch_size; @endphp
                                <li wire:key="host-queue-{{ $player->id }}" class="flex items-center justify-between gap-3 rounded-2xl border px-3.5 py-2.5 {{ $isOnDeck ? 'border-myres-accent/35 bg-myres-accent-soft/45' : 'border-myres-border bg-myres-subtle' }}">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg font-mono text-xs font-bold tabular-nums {{ $isOnDeck ? 'bg-myres-ink text-myres-accent-light' : 'bg-white text-myres-charcoal ring-1 ring-myres-border' }}">
                                            #{{ $player->queue_number }}
                                        </span>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm font-bold text-myres-ink">{{ $player->participant_name }}</span>
                                                @if ($isOnDeck)
                                                    <span class="rounded-md bg-myres-accent px-1.5 py-0.5 font-mono text-[10px] font-bold text-white">ON DECK</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-myres-muted">{{ $player->skillLabel() }} · {{ $player->games_played }} games played</div>
                                        </div>
                                    </div>
                                    @if ($session->isAcceptingRegistrations())
                                        <div class="flex items-center gap-1">
                                            <button type="button" wire:click="togglePause({{ $player->id }})" class="min-h-10 cursor-pointer rounded-lg px-2 text-[11px] font-semibold text-myres-muted hover:bg-myres-surface hover:text-myres-ink">
                                                Sit Out
                                            </button>
                                            <button type="button" wire:click="removePlayer({{ $player->id }})" class="min-h-10 cursor-pointer px-2 text-xs font-semibold text-slot-danger-fg hover:underline">
                                                Remove
                                            </button>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-xs text-myres-muted">No checked-in players waiting in the rotation queue.</p>
                    @endif

                    @if ($board['pausedPlayers']->isNotEmpty())
                        <div class="mt-4 border-t border-myres-border pt-3">
                            <div class="text-[11px] font-bold tracking-wide text-myres-muted uppercase">Sitting Out / Water Break ({{ $board['pausedPlayers']->count() }})</div>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($board['pausedPlayers'] as $paused)
                                    <div wire:key="host-paused-{{ $paused->id }}" class="inline-flex items-center gap-2 rounded-xl border border-myres-border bg-myres-subtle px-3 py-1.5 text-xs">
                                        <span class="font-mono font-bold text-myres-muted">#{{ $paused->queue_number }}</span>
                                        <span class="font-semibold text-myres-ink">{{ $paused->participant_name }}</span>
                                        <button type="button" wire:click="togglePause({{ $paused->id }})" class="cursor-pointer font-bold text-myres-accent hover:underline">Resume</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Session Lifecycle Controls --}}
                @if ($session->isAcceptingRegistrations())
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-myres-border bg-myres-surface p-5">
                        <div>
                            <div class="text-xs font-bold text-myres-ink uppercase">Session Controls</div>
                            <p class="mt-0.5 text-xs text-myres-muted">End the session when done, or cancel to immediately release court hours.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-myres.button
                                type="button"
                                wire:click="completeSession"
                                wire:confirm="Mark this Open Play session as Completed?"
                                variant="secondary"
                            >
                                Complete Session
                            </x-myres.button>
                            @if ($canManageBusiness)
                                <x-myres.button
                                    type="button"
                                    wire:click="cancelSession"
                                    wire:confirm="Cancel this session and release the locked court hours?"
                                    variant="danger"
                                >
                                    Cancel &amp; Release Court
                                </x-myres.button>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right 5 cols: Check-In Desk, Waitlist Promoter, Walk-In Add --}}
            <aside class="flex flex-col gap-5 lg:col-span-5">
                {{-- Pre-Check-In Roster --}}
                <div class="rounded-3xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-myres-ink">Awaiting Check-In ({{ $board['registered']->count() }})</h2>
                        <span class="font-mono text-xs text-myres-muted">Collect {{ $session->formattedRate() }}</span>
                    </div>

                    @if ($board['registered']->isNotEmpty())
                        <ul class="mt-4 flex flex-col gap-2.5">
                            @foreach ($board['registered'] as $player)
                                <li wire:key="host-reg-{{ $player->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-myres-border bg-myres-subtle p-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-bold text-myres-ink">#{{ $player->queue_number }} · {{ $player->participant_name }}</span>
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $player->isPaid() ? 'bg-slot-available-bg text-slot-available-fg' : 'bg-slot-waitlist-bg text-slot-waitlist-fg' }}">
                                                {{ $player->paymentStatusLabel() }}
                                            </span>
                                        </div>
                                        <div class="font-mono text-[11px] text-myres-muted">{{ $player->contact }} · {{ $player->skillLabel() }}</div>
                                    </div>
                                    @if ($session->isAcceptingRegistrations())
                                        <div class="flex items-center gap-1.5">
                                            @if (! $player->isPaid() && $session->rate_per_participant > 0)
                                                <button
                                                    type="button"
                                                    wire:click="markPaid({{ $player->id }})"
                                                    class="min-h-11 cursor-pointer rounded-xl border border-slot-available-border bg-slot-available-bg px-3 text-xs font-bold text-slot-available-fg transition hover:opacity-90"
                                                >
                                                    Mark Paid
                                                </button>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="checkInPlayer({{ $player->id }})"
                                                class="min-h-11 cursor-pointer rounded-xl bg-myres-accent px-3.5 text-xs font-bold text-white transition hover:bg-myres-accent-hover"
                                            >
                                                Check In
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="removePlayer({{ $player->id }})"
                                                class="min-h-11 cursor-pointer rounded-xl border border-myres-border bg-myres-surface px-2.5 text-xs font-semibold text-slot-danger-fg hover:bg-slot-danger-bg"
                                            >
                                                ✕
                                            </button>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-xs text-myres-muted">Everyone registered has already checked in.</p>
                    @endif
                </div>

                {{-- Overflow Waitlist Promoter --}}
                <div class="rounded-3xl border border-slot-waitlist-border/50 bg-slot-waitlist-bg/35 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-myres-ink">Waitlist ({{ $board['waitlistCount'] }})</h2>
                        @if ($session->isAcceptingRegistrations() && $board['waitlistCount'] > 0 && $board['spotsLeft'] > 0)
                            <button
                                type="button"
                                wire:click="promoteWaitlist"
                                class="min-h-11 cursor-pointer rounded-xl bg-myres-accent px-3.5 text-xs font-bold text-white transition hover:bg-myres-accent-hover"
                            >
                                Promote Next (#1)
                            </button>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-myres-muted">
                        @if ($board['spotsLeft'] > 0 && $board['waitlistCount'] > 0)
                            {{ $board['spotsLeft'] }} spot(s) open! Tap <strong>Promote Next</strong> to confirm the #1 waitlisted player.
                        @else
                            Remove a no-show player to open a spot, then promote the next person in line.
                        @endif
                    </p>

                    @if ($board['waitlist']->isNotEmpty())
                        <ul class="mt-3 flex flex-col gap-2">
                            @foreach ($board['waitlist'] as $idx => $player)
                                <li wire:key="host-wl-{{ $player->id }}" class="flex items-center justify-between rounded-xl border border-slot-waitlist-border/35 bg-myres-surface px-3 py-2 text-xs">
                                    <div>
                                        <span class="font-bold text-myres-ink">Waitlist #{{ $idx + 1 }} · {{ $player->participant_name }}</span>
                                        <span class="ml-1 font-mono text-myres-muted">({{ $player->contact }})</span>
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
                    <div class="rounded-3xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <h2 class="text-base font-bold text-myres-ink">Add Walk-In Player</h2>
                        <p class="mt-1 text-xs text-myres-muted">Register an on-site player directly into the session (or waitlist if full).</p>

                        <form wire:submit="addWalkInPlayer" class="mt-4 flex flex-col gap-3">
                            <div>
                                <input
                                    type="text"
                                    minlength="2"
                                    maxlength="100"
                                    wire:model="walkInName"
                                    required
                                    placeholder="Participant name"
                                    aria-label="Walk-in participant name"
                                    class="min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                @error('walkInName') <p class="mt-1 text-[11px] text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <input
                                        type="tel"
                                        inputmode="numeric"
                                        pattern="09[0-9]{9}"
                                        minlength="11"
                                        maxlength="11"
                                        data-digits-only
                                        wire:model="walkInPhone"
                                        required
                                        title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09175559001)"
                                        placeholder="09175559001"
                                        oninput="let d=this.value.replace(/\D/g,'');if(d.startsWith('639'))d='0'+d.slice(2);this.value=d.slice(0,11);"
                                        aria-label="Walk-in participant phone"
                                        class="min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                    >
                                    @error('walkInPhone') <p class="mt-1 text-[11px] text-slot-danger-fg">{{ $message }}</p> @enderror
                                </div>
                                <select
                                    wire:model="walkInSkill"
                                    aria-label="Walk-in player skill level"
                                    class="min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                    @foreach ($skillLevels as $val => $label)
                                        <option value="{{ $val }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-medium text-myres-charcoal">
                                <input type="checkbox" wire:model="walkInAutoCheckIn" class="h-4 w-4 rounded accent-myres-accent">
                                <span>Check in immediately &amp; add to live queue</span>
                            </label>
                            <x-myres.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="addWalkInPlayer" class="w-full">
                                Add Participant
                            </x-myres.button>
                        </form>
                    </div>
                @endif
            </aside>
        </div>

        @if ($showEditModal && $canManageBusiness)
            <div class="fixed inset-0 z-50 flex items-end justify-center bg-myres-ink-deep/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4" wire:click.self="$set('showEditModal', false)">
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6" role="dialog" aria-modal="true" aria-labelledby="edit-session-modal-title">
                    <h3 id="edit-session-modal-title" class="text-xl font-bold tracking-tight text-myres-ink">Edit Open Play Session</h3>
                    <form wire:submit="saveSessionEdits" class="mt-4 space-y-3.5">
                        <div>
                            <label for="edit-session-title" class="block text-xs font-semibold text-myres-charcoal">Session Title</label>
                            <input id="edit-session-title" type="text" minlength="3" maxlength="140" wire:model="editTitle" required class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm">
                            @error('editTitle') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label for="edit-session-max" class="block text-xs font-semibold text-myres-charcoal">Max Players</label>
                                <input id="edit-session-max" type="number" min="4" max="128" wire:model="editMaxParticipants" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                            </div>
                            <div>
                                <label for="edit-session-rate" class="block text-xs font-semibold text-myres-charcoal">Fee (₱)</label>
                                <input id="edit-session-rate" type="number" min="0" step="1" wire:model="editRatePerParticipant" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                            </div>
                            <div>
                                <label for="edit-session-batch" class="block text-xs font-semibold text-myres-charcoal">Per Round</label>
                                <input id="edit-session-batch" type="number" min="2" max="12" wire:model="editBatchSize" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="edit-session-skill" class="block text-xs font-semibold text-myres-charcoal">Skill Tier</label>
                                <select id="edit-session-skill" wire:model="editSkillTier" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold">
                                    @foreach ($skillTiers as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="edit-session-rotation" class="block text-xs font-semibold text-myres-charcoal">Rotation Format</label>
                                <select id="edit-session-rotation" wire:model="editRotationMode" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold">
                                    @foreach ($rotationModes as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model="editAllowPayAtCourt" class="h-4 w-4 rounded accent-myres-accent">
                            <span>Allow Pay-at-Court</span>
                        </label>
                        <div class="flex gap-3 pt-1">
                            <x-myres.button type="button" variant="ghost" wire:click="$set('showEditModal', false)" class="flex-1">Cancel</x-myres.button>
                            <x-myres.button type="submit" variant="primary" class="flex-1">Save Changes</x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
