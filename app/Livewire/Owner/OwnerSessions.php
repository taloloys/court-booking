<?php

namespace App\Livewire\Owner;

use App\Enums\RegistrationStatus;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidSlotRequestException;
use App\Exceptions\SlotAlreadyTakenException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\GroupSessionService;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
class OwnerSessions extends Component
{
    use WithPagination;

    #[Locked]
    public Business $business;

    public ?int $bookableUnitId = null;

    public string $title = '';

    public string $sessionDate = '';

    public string $startTime = '18:00:00';

    public string $endTime = '21:00:00';

    public int $maxParticipants = 16;

    public float $ratePerParticipant = 150.0;

    public int $batchSize = 4;

    public ?string $formError = null;

    public function mount(SlotAvailabilityService $availabilityService): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeBusinessAction();
        $this->bookableUnitId = $this->business->activeUnits()->value('id');
        $this->title = ($this->business->session_label ?: 'Open Play').' Session';
        $this->sessionDate = CarbonImmutable::now('Asia/Manila')->addDay()->toDateString();

        $slots = $availabilityService->generateSlotTimes($this->business);
        if ($slots !== []) {
            $evening = collect($slots)->firstWhere('start_time', '18:00:00') ?? $slots[0];
            $this->startTime = $evening['start_time'];
            $endCarbon = CarbonImmutable::parse($this->startTime)->addHours(3);
            $closeCarbon = CarbonImmutable::parse($this->business->operating_close_time);
            $this->endTime = ($endCarbon->greaterThan($closeCarbon) ? $closeCarbon : $endCarbon)->format('H:i:s');
        }
    }

    public function createSession(GroupSessionService $sessionService): mixed
    {
        $actor = $this->authorizeOwnerManagementAction();
        $this->formError = null;

        $this->validate([
            'bookableUnitId' => ['required', 'integer'],
            'title' => ['required', 'string', 'min:3', 'max:140'],
            'sessionDate' => ['required', 'date'],
            'startTime' => ['required', 'string'],
            'endTime' => ['required', 'string'],
            'maxParticipants' => ['required', 'integer', 'min:4', 'max:128'],
            'ratePerParticipant' => ['required', 'numeric', 'min:0', 'max:100000'],
            'batchSize' => ['required', 'integer', 'min:2', 'max:12'],
        ]);

        $unit = BookableUnit::query()
            ->where('business_id', $this->business->id)
            ->findOrFail($this->bookableUnitId);

        try {
            $session = $sessionService->createSession(
                actor: $actor,
                business: $this->business,
                unit: $unit,
                title: $this->title,
                sessionDate: $this->sessionDate,
                startTime: $this->startTime,
                endTime: $this->endTime,
                maxParticipants: $this->maxParticipants,
                ratePerParticipant: $this->ratePerParticipant,
                batchSize: $this->batchSize,
            );

            if (! $this->business->group_sessions_enabled) {
                $this->business->update(['group_sessions_enabled' => true]);
            }

            $this->dispatch('rally-toast', message: "Created {$session->title} and locked {$unit->name}.");

            return $this->redirectRoute('owner.sessions.show', ['session' => $session->id]);
        } catch (InvalidSlotRequestException|SlotAlreadyTakenException $e) {
            $this->formError = $e->getMessage();

            return null;
        }
    }

    public function render(SlotAvailabilityService $availabilityService): View
    {
        $actor = $this->authorizeBusinessAction();
        $canManageBusiness = $actor->canManageBusiness($this->business->id);
        $this->business->refresh();

        $units = $this->business->activeUnits()->get();
        $sessions = $this->business->groupSessions()
            ->with(['bookableUnit'])
            ->withCount([
                'registrations as active_roster_count' => fn ($q) => $q->whereIn('status', [
                    RegistrationStatus::Registered->value,
                    RegistrationStatus::CheckedIn->value,
                    RegistrationStatus::Active->value,
                ]),
                'registrations as waitlist_count' => fn ($q) => $q->where('status', RegistrationStatus::Waitlist->value),
            ])
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->paginate(10, ['*'], 'sessionsPage');

        $slotTimes = $availabilityService->generateSlotTimes($this->business);
        $startOptions = array_map(static fn (array $s) => [
            'value' => $s['start_time'],
            'label' => $s['start_label'],
        ], $slotTimes);

        $endOptions = array_map(static fn (array $s) => [
            'value' => $s['end_time'],
            'label' => $s['end_label'],
        ], $slotTimes);

        $sessionLabel = $this->business->session_label ?: 'Open Play';

        return view('livewire.owner.owner-sessions', [
            'units' => $units,
            'sessions' => $sessions,
            'startOptions' => $startOptions,
            'endOptions' => $endOptions,
            'sessionLabel' => $sessionLabel,
            'canManageBusiness' => $canManageBusiness,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "{$sessionLabel} Manager — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
        ]);
    }

    private function resolveBusiness(): Business
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Business::query()->firstOrFail();
        }

        if ($user->business === null) {
            abort(403, 'No business is assigned to this account.');
        }

        return $user->business;
    }

    private function authorizeBusinessAction(): User
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($user, $this->business->id, StaffPermission::HostOpenPlay);

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
    }

    private function authorizeOwnerManagementAction(): User
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($user, $this->business->id);

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
    }
}
