@php
    use App\Enums\GroupSessionStatus;
@endphp

<div>
    <section class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="font-mono text-xs font-bold tracking-wider text-myres-accent uppercase">Drop-In Community Sessions</span>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-myres-ink sm:text-3xl">
                    {{ $sessionLabel }} Manager
                </h1>
                <p class="mt-1 text-sm text-myres-muted">
                    Schedule capped drop-in sessions on any {{ strtolower($business->unit_label) }}. Hourly slots lock automatically to prevent double-booking.
                </p>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Create New Open Play Session (Owner Only) --}}
            @if ($canManageBusiness)
                <div class="lg:col-span-5">
                <div class="rounded-3xl border border-myres-border bg-myres-surface p-6 shadow-[var(--shadow-myres-card)]">
                    <h2 class="text-base font-bold text-myres-ink">Schedule New {{ $sessionLabel }}</h2>
                    <p class="mt-1 text-xs text-myres-muted">
                        Locks the selected {{ strtolower($business->unit_label) }} across these hours and publishes a live join link for players.
                    </p>

                    @if ($formError)
                        <div role="alert" class="mt-4 rounded-xl border border-slot-danger-fg/30 bg-slot-danger-bg px-3.5 py-2.5 text-xs font-semibold text-slot-danger-fg">
                            {{ $formError }}
                        </div>
                    @endif

                    <form wire:submit="createSession" class="mt-5 flex flex-col gap-4">
                        <div>
                            <label for="session-title" class="block text-xs font-semibold text-myres-charcoal">Session Title</label>
                            <input
                                id="session-title"
                                type="text"
                                minlength="3"
                                maxlength="140"
                                wire:model="title"
                                required
                                placeholder="e.g. Friday Night Open Play"
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('title')
                                <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <span class="block text-xs font-semibold text-myres-charcoal">Select {{ $business->unit_label }}(s) to Lock</span>
                            <div class="mt-1.5 grid grid-cols-2 gap-2">
                                @foreach ($units as $unit)
                                    <label wire:key="session-unit-opt-{{ $unit->id }}" class="flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ in_array($unit->id, array_map('intval', $selectedUnitIds), true) ? 'border-myres-accent bg-myres-accent-soft text-myres-accent' : 'border-myres-border bg-myres-subtle text-myres-charcoal' }}">
                                        <input type="checkbox" wire:model.live="selectedUnitIds" value="{{ $unit->id }}" class="h-4 w-4 rounded accent-myres-accent">
                                        <span class="truncate">{{ $unit->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('bookableUnitId') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="session-date" class="block text-xs font-semibold text-myres-charcoal">Date</label>
                            <input
                                id="session-date"
                                type="date"
                                wire:model="sessionDate"
                                required
                                class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                            >
                            @error('sessionDate') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="session-start" class="block text-xs font-semibold text-myres-charcoal">Start Time</label>
                                <select
                                    id="session-start"
                                    wire:model="startTime"
                                    class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                    @foreach ($startOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('startTime') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="session-end" class="block text-xs font-semibold text-myres-charcoal">End Time</label>
                                <select
                                    id="session-end"
                                    wire:model="endTime"
                                    class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-xs focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                    @foreach ($endOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('endTime') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3">
                            <div>
                                <label for="session-max" class="block text-xs font-semibold text-myres-charcoal">Max Players</label>
                                <input
                                    id="session-max"
                                    type="number"
                                    min="4"
                                    max="128"
                                    wire:model="maxParticipants"
                                    class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm tabular-nums focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                @error('maxParticipants') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="session-rate" class="block text-xs font-semibold text-myres-charcoal">Fee (₱)</label>
                                <input
                                    id="session-rate"
                                    type="number"
                                    min="0"
                                    step="1"
                                    wire:model="ratePerParticipant"
                                    class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm tabular-nums focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                @error('ratePerParticipant') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="session-batch" class="block text-xs font-semibold text-myres-charcoal">Per Round</label>
                                <input
                                    id="session-batch"
                                    type="number"
                                    min="2"
                                    max="12"
                                    wire:model="batchSize"
                                    class="mt-1 min-h-12 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 font-mono text-sm tabular-nums focus:border-myres-accent focus:bg-myres-surface focus:outline-none"
                                >
                                @error('batchSize') <p class="mt-1 text-xs text-slot-danger-fg">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="session-skill-tier" class="block text-xs font-semibold text-myres-charcoal">Skill Tier</label>
                                <select id="session-skill-tier" wire:model="skillTier" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                                    @foreach ($skillTiers as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="session-rotation-mode" class="block text-xs font-semibold text-myres-charcoal">Rotation Format</label>
                                <select id="session-rotation-mode" wire:model="rotationMode" class="mt-1 min-h-11 w-full rounded-xl border border-myres-border bg-myres-subtle px-3 text-xs font-semibold text-myres-charcoal focus:border-myres-accent focus:bg-myres-surface focus:outline-none">
                                    @foreach ($rotationModes as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-myres-border bg-myres-subtle px-3.5 py-2.5 text-xs font-semibold text-myres-charcoal">
                            <input type="checkbox" wire:model="allowPayAtCourt" class="h-4 w-4 rounded accent-myres-accent">
                            <span>Allow Pay-at-Court (otherwise players prepay online via GCash/Maya QR)</span>
                        </label>

                        <x-myres.button type="submit" variant="primary" :arrow="true" class="w-full justify-between">
                            Create {{ $sessionLabel }} &amp; Lock {{ $business->unit_label }}(s)
                        </x-myres.button>
                    </form>
                </div>
            </div>
            @endif

            {{-- Sessions Roster List --}}
            <div class="flex flex-col gap-4 {{ $canManageBusiness ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                @forelse ($sessions as $session)
                    <article wire:key="owner-session-{{ $session->id }}" class="rounded-3xl border border-myres-border bg-myres-surface p-5 shadow-[var(--shadow-myres-card)]">
                        <div class="flex flex-wrap items-start justify-between gap-3">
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
                                    <span class="font-mono text-xs font-bold text-myres-muted tabular-nums">
                                        {{ $session->active_roster_count }} / {{ $session->max_participants }} players
                                        @if ($session->waitlist_count > 0)
                                            · {{ $session->waitlist_count }} waitlist
                                        @endif
                                    </span>
                                </div>
                                <h3 class="mt-2 text-lg font-bold text-myres-ink">{{ $session->title }}</h3>
                                <p class="mt-1 text-xs text-myres-muted">
                                    {{ $session->courtSummaryLabel() }} · {{ $session->formattedDate() }} · <span class="font-mono">{{ $session->formattedTimeWindow() }}</span> · <strong class="text-myres-ink">{{ $session->formattedRate() }}</strong>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('sessions.show', ['session' => $session->slug]) }}"
                                    target="_blank"
                                    class="inline-flex min-h-11 items-center rounded-xl border border-myres-border bg-myres-subtle px-3.5 text-xs font-bold text-myres-charcoal transition hover:border-myres-accent hover:text-myres-accent"
                                >
                                    Public Board ↗
                                </a>
                                <x-myres.button
                                    :href="route('owner.sessions.show', ['session' => $session->id])"
                                    variant="primary"
                                    :arrow="true"
                                >
                                    Host Console
                                </x-myres.button>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-3xl border border-dashed border-myres-border bg-myres-surface p-10 text-center">
                        <p class="text-base font-bold text-myres-ink">No {{ strtolower($sessionLabel) }} sessions yet</p>
                        <p class="mt-1 text-sm text-myres-muted">
                            @if ($canManageBusiness)
                                Create your first drop-in session on the left to automatically lock the {{ strtolower($business->unit_label) }} and share a live signup link.
                            @else
                                No sessions have been scheduled yet. Ask your Business Owner to create one.
                            @endif
                        </p>
                    </div>
                @endforelse

                @if ($sessions->hasPages())
                    <div class="mt-2">
                        {{ $sessions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>
