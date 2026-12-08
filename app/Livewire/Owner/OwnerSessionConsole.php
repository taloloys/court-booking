<?php

namespace App\Livewire\Owner;

use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\GroupSession;
use App\Models\GroupSessionRegistration;
use App\Models\User;
use App\Services\GroupSessionService;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class OwnerSessionConsole extends Component
{
    #[Locked]
    public GroupSession $session;

    #[Locked]
    public Business $business;

    public string $walkInName = '';

    public string $walkInPhone = '';

    public string $walkInSkill = 'all_levels';

    public bool $walkInAutoCheckIn = true;

    public ?string $actionError = null;

    public function mount(GroupSession $session): void
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($user, $session->business_id, StaffPermission::HostOpenPlay);

        $this->session = $session->load(['business', 'bookableUnit']);
        $this->business = $this->session->business;

        if (! $user->isSuperAdmin() && $this->business->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }
    }

    public function rotateNextBatch(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        try {
            $this->session = $sessionService->rotateNextBatch($actor, $this->session);
            $this->dispatch('rally-toast', message: "Rotated! Next {$this->session->batch_size} players are now on court.");
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function checkInPlayer(int $registrationId, GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        $registration = GroupSessionRegistration::query()
            ->where('group_session_id', $this->session->id)
            ->findOrFail($registrationId);

        try {
            $sessionService->checkInParticipant($actor, $registration);
            $this->dispatch('rally-toast', message: "Checked in #{$registration->queue_number} {$registration->participant_name}.");
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function removePlayer(int $registrationId, GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        $registration = GroupSessionRegistration::query()
            ->where('group_session_id', $this->session->id)
            ->findOrFail($registrationId);

        $sessionService->cancelRegistration($registration, $actor, 'Removed by host');
        $this->session->refresh();
        $this->dispatch('rally-toast', message: "Removed {$registration->participant_name} from session.");
    }

    public function promoteWaitlist(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        try {
            $promoted = $sessionService->promoteNextWaitlisted($actor, $this->session);
            $this->session->refresh();
            $this->dispatch('rally-toast', message: "Promoted #{$promoted->queue_number} {$promoted->participant_name} from waitlist!");
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function addWalkInPlayer(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        $this->validate([
            'walkInName' => ['required', 'string', 'min:2', 'max:120'],
            'walkInPhone' => [
                'required',
                'string',
                'max:32',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneNormalizer::isValid((string) $value)) {
                        $fail('Mobile number must contain digits only (10–13 digits, e.g. 09175559001).');
                    }
                },
            ],
            'walkInSkill' => ['required', 'string', 'in:'.implode(',', array_keys(GroupSessionRegistration::SKILL_LEVELS))],
        ]);

        try {
            $registration = $sessionService->registerParticipant(
                session: $this->session,
                participantName: $this->walkInName,
                contact: $this->walkInPhone,
                skillLevel: $this->walkInSkill,
                actor: $actor,
                autoCheckIn: $this->walkInAutoCheckIn,
            );

            $this->walkInName = '';
            $this->walkInPhone = '';
            $this->walkInSkill = 'all_levels';
            $this->session->refresh();

            $this->dispatch('rally-toast', message: "Added #{$registration->queue_number} {$registration->participant_name} ({$registration->status->label()}).");
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function completeSession(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        try {
            $this->session = $sessionService->completeSession($actor, $this->session);
            $this->dispatch('rally-toast', message: 'Session marked as Completed.');
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function cancelSession(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeOwnerManagementAction();
        $this->actionError = null;

        $this->session = $sessionService->cancelSession($actor, $this->session, 'Cancelled by owner via host console');
        $this->dispatch('rally-toast', message: 'Session cancelled and court hours released back to open availability.');
    }

    public function render(GroupSessionService $sessionService): View
    {
        $actor = $this->authorizeAction();
        $canManageBusiness = $actor->canManageBusiness($this->session->business_id);
        $this->session->refresh()->load(['business', 'bookableUnit']);
        $board = $sessionService->getBoardState($this->session);

        return view('livewire.owner.owner-session-console', [
            'board' => $board,
            'publicUrl' => route('sessions.show', ['session' => $this->session->slug]),
            'skillLevels' => GroupSessionRegistration::SKILL_LEVELS,
            'canManageBusiness' => $canManageBusiness,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Host Console — {$this->session->title} | myreservation.space",
            'businessName' => $this->business->name,
        ]);
    }

    private function authorizeAction(): User
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($user, $this->session->business_id, StaffPermission::HostOpenPlay);

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
    }

    private function authorizeOwnerManagementAction(): User
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($user, $this->session->business_id);

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
    }
}
