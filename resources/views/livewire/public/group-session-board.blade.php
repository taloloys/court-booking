@php
    use App\Enums\GroupSessionStatus;
    use App\Enums\RegistrationStatus;

    $business = $session->business;
    $sessionLabel = $business?->session_label ?: 'Open Play';
@endphp

<div
    wire:poll.8s
    x-on:keydown.escape.window="$wire.closeJoinModal()"
>
    <section class="relative mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Top Breadcrumb & Live Sync Badge --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            @if ($business)
                <a
                    href="{{ route('businesses.show', ['business' => $business->slug]) }}"
                    class="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-myres-on-dark-muted transition hover:text-myres-accent-light"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 10H4M9 5l-5 5 5 5"/>
                    </svg>
                    <span>Back to {{ $business->name }}</span>
                </a>
            @endif

            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-myres-ink/80 px-3.5 py-1.5 font-mono text-[11px] font-semibold text-myres-on-dark">
                <span class="h-2 w-2 animate-pulse rounded-full bg-slot-available-border"></span>
                Live Board · Syncs every 8s
            </span>
        </div>

        {{-- Header Bar --}}
        <div class="flex flex-col gap-5 pb-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="rounded-full border border-white/15 bg-myres-ink px-3 py-1 font-mono text-[11px] font-bold text-myres-accent-light uppercase">
                        {{ $sessionLabel }}
                    </span>
                    <x-myres.status-pill
                        :variant="match ($session->status) {
                            GroupSessionStatus::Open => 'confirmed',
                            GroupSessionStatus::InProgress => 'accent',
                            GroupSessionStatus::Full => 'waitlisted',
                            GroupSessionStatus::Cancelled => 'cancelled',
                            default => 'default',
                        }"
                        class="font-mono tabular-nums"
                    >
                        {{ $board['activeRosterCount'] }} / {{ $session->max_participants }}
                        {{ $board['isFull'] ? 'FULL' : 'JOINED' }}
                        @if ($board['waitlistCount'] > 0)
                            · {{ $board['waitlistCount'] }} WAITLIST
                        @endif
                    </x-myres.status-pill>
                </div>

                <h1 class="font-display mt-3 text-3xl font-semibold tracking-[-0.025em] text-white uppercase sm:text-5xl">
                    {{ $session->title }}
                </h1>

                <p class="mt-2 text-sm text-myres-on-dark-muted">
                    {{ $business?->name }} · {{ $session->courtSummaryLabel() }} · {{ $session->formattedDate() }} · <span class="font-mono">{{ $session->formattedTimeWindow() }}</span> · <strong class="text-myres-on-dark">{{ $session->formattedRate() }}</strong>
                </p>

                <div class="mt-4 max-w-md">
                    <div class="h-2 w-full overflow-hidden rounded-full bg-white/12">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-myres-accent to-myres-accent-light transition-all duration-300"
                            style="width: {{ $board['capacityPercent'] }}%"
                        ></div>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between font-mono text-[11px] text-myres-on-dark-muted tabular-nums">
                        <span>{{ $board['activeRosterCount'] }} / {{ $session->max_participants }} active spots taken</span>
                        <span class="text-myres-accent-light">
                            @if ($board['spotsLeft'] > 0)
                                {{ $board['spotsLeft'] }} {{ $board['spotsLeft'] === 1 ? 'spot' : 'spots' }} open
                            @else
                                {{ $board['waitlistCount'] }} in overflow waitlist
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if ($canJoin)
                    <x-myres.button
                        type="button"
                        wire:click="openJoinModal"
                        variant="primary"
                        :arrow="true"
                    >
                        {{ $board['isFull'] ? 'Join Waitlist' : "Join {$sessionLabel}" }}
                    </x-myres.button>
                @else
                    <span class="inline-flex min-h-12 items-center rounded-xl border border-white/15 bg-myres-ink px-4 text-xs font-semibold text-myres-on-dark-muted">
                        {{ $isPaused ? 'Registrations Paused' : "Session {$session->status->label()}" }}
                    </span>
                @endif
            </div>
        </div>

        @if ($statusNotice)
            <div role="status" class="mb-5 rounded-2xl border border-slot-available-border/50 bg-slot-available-bg px-4 py-3 text-xs font-semibold text-slot-available-fg">
                {{ $statusNotice }}
            </div>
        @endif

        @if ($myRegistration)
            <div class="mb-6 flex flex-col justify-between gap-3 rounded-2xl border border-myres-accent-light/40 bg-myres-ink px-5 py-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-3.5">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-myres-accent font-mono text-sm font-bold text-white tabular-nums">
                        #{{ $myRegistration->queue_number }}
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-myres-on-dark">Your Spot: {{ $myRegistration->participant_name }}</span>
                            <x-myres.status-pill
                                :variant="match ($myRegistration->status) {
                                    RegistrationStatus::Active => 'accent',
                                    RegistrationStatus::CheckedIn => 'confirmed',
                                    RegistrationStatus::Waitlist => 'waitlisted',
                                    default => 'checked_in',
                                }"
                            >
                                {{ $myRegistration->status === RegistrationStatus::Active ? 'Active Now' : $myRegistration->status->label() }}
                            </x-myres.status-pill>
                        </div>
                        <p class="mt-0.5 text-xs text-myres-on-dark-muted">
                            @if ($myRegistration->status === RegistrationStatus::Registered)
                                Show your name &amp; #{{ $myRegistration->queue_number }} at the front desk to check in and pay {{ $session->formattedRate() }}.
                            @elseif ($myRegistration->status === RegistrationStatus::Waitlist)
                                You are on the waitlist. The host will promote you if a spot opens.
                            @elseif ($myRegistration->status === RegistrationStatus::Active)
                                You are currently active on {{ $session->courtSummaryLabel() }}. Have a great session!
                            @else
                                Checked in · {{ $myRegistration->games_played }} {{ $myRegistration->games_played === 1 ? 'round' : 'rounds' }} completed · Watch the board for your turn.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($session->isAcceptingRegistrations())
                    <button
                        type="button"
                        wire:click="leaveSession"
                        wire:confirm="Leave this {{ strtolower($sessionLabel) }} session and release your spot?"
                        class="min-h-11 shrink-0 cursor-pointer rounded-xl border border-white/18 bg-myres-ink-deep px-4 text-xs font-bold text-myres-on-dark-muted transition hover:border-slot-danger-fg hover:text-white"
                    >
                        Leave Session
                    </button>
                @endif
            </div>
        @endif

        <x-myres.section-divider theme="dark" />

        {{-- Live Paddle Stack Board --}}
        <div class="mt-7 grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="flex flex-col gap-6 lg:col-span-8">
                <x-myres.court-net-diagram
                    :side-a="$board['sideA']"
                    :side-b="$board['sideB']"
                    :round-started-at="$session->current_round_started_at"
                    :unit-name="$session->courtSummaryLabel()"
                />

                {{-- On Deck (Next 4 Up) --}}
                <div class="rounded-2xl border border-myres-accent-light/40 bg-myres-ink/80 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="rounded-md bg-myres-accent px-2.5 py-0.5 font-mono text-xs font-bold text-white">ON DECK</span>
                            <h2 class="text-lg font-bold text-myres-on-dark">Next {{ $session->batch_size }} Up</h2>
                        </div>
                        <span class="font-mono text-xs font-semibold text-myres-accent-light tabular-nums">
                            {{ $board['onDeck']->count() }} READY
                        </span>
                    </div>

                    @if ($board['onDeck']->isNotEmpty())
                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($board['onDeck'] as $player)
                                <div wire:key="on-deck-{{ $player->id }}" class="flex items-center justify-between rounded-xl border border-myres-accent-light/30 bg-myres-ink-deep/85 px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-myres-accent font-mono text-xs font-bold text-white tabular-nums">
                                            #{{ $player->queue_number }}
                                        </span>
                                        <div>
                                            <div class="text-sm font-bold text-myres-on-dark">{{ $player->participant_name }}</div>
                                            <div class="text-xs text-myres-on-dark-muted">
                                                {{ $player->skillLabel() }} · {{ $player->games_played }} {{ $player->games_played === 1 ? 'game' : 'games' }}
                                            </div>
                                        </div>
                                    </div>
                                    <span class="font-mono text-xs font-bold text-myres-accent-light">Next Up</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 rounded-xl border border-dashed border-white/15 bg-myres-ink-deep/60 p-4 text-xs text-myres-on-dark-muted">
                            Waiting for players to check in at the court desk. Checked-in players line up here automatically.
                        </p>
                    @endif
                </div>
            </div>

            {{-- Right Column: Waiting Queue, Registered (Pre-Check-In), Waitlist --}}
            <aside class="flex flex-col gap-5 lg:col-span-4">
                {{-- Checked-In Waiting Queue --}}
                <div class="rounded-2xl border border-white/12 bg-myres-ink/75 p-5">
                    <div class="flex items-center justify-between pb-3">
                        <h2 class="text-base font-bold text-myres-on-dark">Paddle Queue</h2>
                        <span class="font-mono text-xs font-bold text-myres-on-dark-muted tabular-nums">
                            {{ $board['waitingQueue']->count() }} WAITING
                        </span>
                    </div>
                    <x-myres.section-divider theme="dark" />
                    @if ($board['waitingQueue']->isNotEmpty())
                        <ol class="mt-3 divide-y divide-white/10">
                            @foreach ($board['waitingQueue'] as $idx => $player)
                                <li wire:key="waiting-{{ $player->id }}" class="flex items-center justify-between py-2.5 text-sm">
                                    <div class="flex items-center gap-3">
                                        <span class="font-mono text-xs font-bold text-myres-on-dark-muted tabular-nums">#{{ $player->queue_number }}</span>
                                        <div>
                                            <div class="font-medium text-myres-on-dark">{{ $player->participant_name }}</div>
                                            <div class="text-[11px] text-myres-on-dark-muted">{{ $player->skillLabel() }} · {{ $player->games_played }} played</div>
                                        </div>
                                    </div>
                                    <span class="font-mono text-xs text-myres-on-dark-muted tabular-nums">Queue +{{ $idx + 1 }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="mt-3 text-xs text-myres-on-dark-muted">No extra checked-in players waiting behind On Deck yet.</p>
                    @endif
                </div>

                {{-- Registered (Awaiting Court Check-In) --}}
                <div class="rounded-2xl border border-white/12 bg-myres-ink/75 p-5">
                    <div class="flex items-center justify-between pb-3">
                        <h3 class="text-sm font-bold text-myres-on-dark">Registered Roster</h3>
                        <span class="font-mono text-xs font-bold text-myres-accent-light tabular-nums">
                            {{ $board['registered']->count() }} PRE-CHECK-IN
                        </span>
                    </div>
                    <x-myres.section-divider theme="dark" />
                    @if ($board['registered']->isNotEmpty())
                        <ul class="mt-3 flex flex-col gap-2 text-xs">
                            @foreach ($board['registered'] as $player)
                                <li wire:key="registered-{{ $player->id }}" class="flex items-center justify-between rounded-xl border border-white/8 bg-white/5 px-3 py-2.5">
                                    <span class="font-medium text-myres-on-dark">#{{ $player->queue_number }} · {{ $player->participant_name }}</span>
                                    <span class="font-mono text-[11px] text-myres-on-dark-muted">{{ $player->skillLabel() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-xs text-myres-on-dark-muted">All registered players are checked in (or no signups yet).</p>
                    @endif
                </div>

                {{-- Overflow Waitlist --}}
                <div class="rounded-2xl border border-slot-waitlist-border/45 bg-myres-ink/70 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-myres-on-dark">Session Waitlist</h3>
                        <x-myres.status-pill variant="waitlisted" class="font-mono tabular-nums">
                            {{ $board['waitlistCount'] }} IN LINE
                        </x-myres.status-pill>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-myres-on-dark-muted">
                        Capped at {{ $session->max_participants }} active players. If a spot opens, the court host promotes the next person in order.
                    </p>

                    @if ($board['waitlist']->isNotEmpty())
                        <ul class="mt-3 flex flex-col gap-2 text-xs">
                            @foreach ($board['waitlist'] as $idx => $player)
                                <li wire:key="waitlist-{{ $player->id }}" class="flex items-center justify-between rounded-xl border border-white/8 bg-white/5 px-3 py-2.5">
                                    <span class="font-medium text-myres-on-dark">#{{ $player->queue_number }} · {{ $player->participant_name }}</span>
                                    <span class="font-mono text-myres-on-dark-muted">Waitlist #{{ $idx + 1 }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-xs text-myres-on-dark-muted">No players on the waitlist right now.</p>
                    @endif
                </div>
            </aside>
        </div>

        {{-- Guest Join / Waitlist Modal --}}
        @if ($showJoinModal)
            <div
                wire:click.self="closeJoinModal"
                class="fixed inset-0 z-50 flex items-end justify-center bg-black/75 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="openplay-modal-heading"
            >
                <div class="myres-sheet-enter max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-3xl border border-myres-border bg-myres-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-myres-charcoal shadow-[var(--shadow-myres-float)] sm:rounded-3xl sm:p-6">
                    <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-myres-border sm:hidden" aria-hidden="true"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <x-myres.status-pill :variant="$board['isFull'] ? 'waitlisted' : 'confirmed'">
                                {{ $board['isFull'] ? "Session Full ({$board['activeRosterCount']}/{$session->max_participants})" : "{$board['spotsLeft']} Spots Left · {$session->formattedRate()}" }}
                            </x-myres.status-pill>
                            <h3 id="openplay-modal-heading" class="mt-2 text-xl font-bold tracking-tight text-myres-ink">
                                {{ $board['isFull'] ? 'Join Session Waitlist' : "Join {$sessionLabel}" }}
                            </h3>
                            <p class="mt-1 text-xs text-myres-muted">
                                {{ $session->skillTierLabel() }} · {{ $session->rotationModeLabel() }} · {{ $session->courtSummaryLabel() }}
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeJoinModal"
                            class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-myres-border text-myres-charcoal hover:bg-myres-subtle"
                            aria-label="Close registration modal"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M5 5l10 10M15 5L5 15"/>
                            </svg>
                        </button>
                    </div>

                    @if ($formError)
                        <div role="alert" class="mt-4 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $formError }}
                        </div>
                    @endif

                    <form wire:submit="submitRegistration" class="mt-4 flex flex-col gap-3.5">
                        <div>
                            <label for="op-player-name" class="block text-xs font-semibold text-myres-charcoal">Your Name</label>
                            <input
                                id="op-player-name"
                                type="text"
                                minlength="2"
                                maxlength="100"
                                wire:model="participantName"
                                required
                                placeholder="e.g. Jordan Reyes"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('participantName')
                                <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="op-player-phone" class="block text-xs font-semibold text-myres-charcoal">Mobile Number</label>
                            <input
                                id="op-player-phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="09[0-9]{9}"
                                minlength="11"
                                maxlength="20"
                                data-digits-only
                                data-ph-mobile
                                wire:model="contact"
                                required
                                title="Enter an 11-digit Philippine mobile number starting with 09 (e.g. 09178882210)"
                                placeholder="09178882210"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 font-mono text-sm placeholder:font-normal placeholder:text-myres-muted/45 focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('contact')
                                <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="op-skill-level" class="block text-xs font-semibold text-myres-charcoal">Skill Level <span class="font-normal text-myres-muted">(Optional)</span></label>
                            <select
                                id="op-skill-level"
                                wire:model="skillLevel"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                                @foreach ($skillLevels as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if (! $board['isFull'] && $session->rate_per_participant > 0 && count($onlinePaymentMethods) > 0)
                            <div>
                                <span class="block text-xs font-semibold text-myres-charcoal">Payment Option ({{ $session->formattedRate() }})</span>
                                <div class="mt-1.5 grid grid-cols-2 gap-2">
                                    @foreach ($onlinePaymentMethods as $mCase)
                                        <label wire:key="op-pm-{{ $mCase->value }}" class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border px-3 text-xs font-bold transition {{ $paymentChoice === $mCase->value ? 'border-myres-accent bg-myres-accent text-white' : 'border-myres-border bg-myres-subtle text-myres-charcoal' }}">
                                            <input type="radio" wire:model.live="paymentChoice" value="{{ $mCase->value }}" class="sr-only">
                                            <span>Pay via {{ $mCase->shortLabel() }}</span>
                                        </label>
                                    @endforeach
                                    @if ($session->allowsPayAtCourt())
                                        <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border px-3 text-xs font-bold transition {{ $paymentChoice === 'on_site' ? 'border-myres-accent bg-myres-accent text-white' : 'border-myres-border bg-myres-subtle text-myres-charcoal' }}">
                                            <input type="radio" wire:model.live="paymentChoice" value="on_site" class="sr-only">
                                            <span>Pay at Court</span>
                                        </label>
                                    @endif
                                </div>
                                @if ($selectedPaymentMethod && $selectedPaymentAccount)
                                    <x-myres.payment-recipient-card
                                        :account="$selectedPaymentAccount"
                                        :method="$selectedPaymentMethod"
                                        :business-name="$session->business?->name"
                                        :compact="true"
                                        class="mt-2.5"
                                    />
                                @endif
                                <p class="mt-1.5 text-[11px] text-myres-muted">
                                    {{ $paymentChoice === 'on_site' ? 'Pay at the front desk upon arrival.' : 'You will get a Digital QR Pass to upload your payment receipt.' }}
                                </p>
                            </div>
                        @endif

                        @error('paymentChoice')
                            <p class="mt-1 text-xs font-medium text-slot-danger-fg">{{ $message }}</p>
                        @enderror

                        <div class="flex gap-3 pt-1">
                            <x-myres.button type="button" variant="ghost" wire:click="closeJoinModal" class="flex-1">
                                Cancel
                            </x-myres.button>
                            <x-myres.button type="submit" variant="primary" :arrow="true" class="flex-1" wire:loading.attr="disabled" wire:target="submitRegistration">
                                <span wire:loading.remove wire:target="submitRegistration">{{ $board['isFull'] ? 'Join Waitlist' : 'Confirm Spot' }}</span>
                                <span wire:loading wire:target="submitRegistration">Submitting...</span>
                            </x-myres.button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </section>
</div>
