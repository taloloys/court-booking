<?php

namespace App\Livewire\Owner;

use App\Enums\PaymentMethod;
use App\Enums\StaffPermission;
use App\Exceptions\InvalidBookingStateException;
use App\Exceptions\InvalidSlotRequestException;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\GroupSession;
use App\Models\GroupSessionRegistration;
use App\Models\User;
use App\Rules\PhilippineMobileNumber;
use App\Services\GroupSessionService;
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

    /** @var array<int, int|string> */
    public array $winnerRegistrationIds = [];

    // Owner Edit Session Modal
    public bool $showEditModal = false;

    public string $editTitle = '';

    public string $editDescription = '';

    public int $editMaxParticipants = 16;

    public float $editRatePerParticipant = 150.0;

    public int $editBatchSize = 4;

    public string $editSkillTier = 'all_levels';

    public string $editRotationMode = 'paddle_stack';

    public bool $editAllowPayAtCourt = true;

    public ?string $actionError = null;

    public function mount(GroupSession $session): void
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanPerformAction($user, $session->business_id, StaffPermission::HostOpenPlay);

        $this->session = $session->load(['business', 'bookableUnit', 'bookableUnits']);
        $this->business = $this->session->business;

        if (! $this->business->supportsOpenPlay()) {
            abort(403, 'Open Play & group sessions are only available for Sports & Courts businesses.');
        }

        if (! $user->isSuperAdmin() && $this->business->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }
    }

    public function rotateNextBatch(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        try {
            $winnerIds = array_values(array_filter(array_map('intval', $this->winnerRegistrationIds)));
            $this->session = $sessionService->rotateNextBatch($actor, $this->session, $winnerIds);
            $this->winnerRegistrationIds = [];
            $this->dispatch('myres-toast', message: 'Rotated! Next players are now on court.');
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function markPaid(int $registrationId, GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        $registration = GroupSessionRegistration::query()
            ->where('group_session_id', $this->session->id)
            ->findOrFail($registrationId);

        $sessionService->markParticipantPaid($actor, $registration, PaymentMethod::OnSite);
        $this->dispatch('myres-toast', message: "Marked #{$registration->queue_number} {$registration->participant_name} as Paid.");
    }

    public function togglePause(int $registrationId, GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        $registration = GroupSessionRegistration::query()
            ->where('group_session_id', $this->session->id)
            ->findOrFail($registrationId);

        try {
            $updated = $sessionService->togglePauseParticipant($actor, $registration);
            $this->dispatch('myres-toast', message: $updated->is_paused
                ? "#{$updated->queue_number} {$updated->participant_name} is sitting out (paused)."
                : "#{$updated->queue_number} {$updated->participant_name} is back in the paddle stack.");
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function openEditModal(): void
    {
        $this->authorizeOwnerManagementAction();
        $this->session->refresh();
        $this->editTitle = $this->session->title;
        $this->editDescription = (string) ($this->session->description ?? '');
        $this->editMaxParticipants = $this->session->max_participants;
        $this->editRatePerParticipant = (float) $this->session->rate_per_participant;
        $this->editBatchSize = $this->session->batch_size;
        $this->editSkillTier = $this->session->skill_tier ?? 'all_levels';
        $this->editRotationMode = $this->session->rotation_mode ?? 'paddle_stack';
        $this->editAllowPayAtCourt = (bool) ($this->session->allow_pay_at_court ?? true);
        $this->showEditModal = true;
    }

    public function saveSessionEdits(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeOwnerManagementAction();
        $this->actionError = null;

        $this->validate([
            'editTitle' => ['required', 'string', 'min:3', 'max:140'],
            'editDescription' => ['nullable', 'string', 'max:500'],
            'editMaxParticipants' => ['required', 'integer', 'min:4', 'max:128'],
            'editRatePerParticipant' => ['required', 'numeric', 'min:0', 'max:100000'],
            'editBatchSize' => ['required', 'integer', 'min:2', 'max:12'],
            'editSkillTier' => ['required', 'string', 'in:'.implode(',', array_keys(GroupSession::SKILL_TIERS))],
            'editRotationMode' => ['required', 'string', 'in:'.implode(',', array_keys(GroupSession::ROTATION_MODES))],
            'editAllowPayAtCourt' => ['boolean'],
        ]);

        try {
            $this->session = $sessionService->updateSession($actor, $this->session, [
                'title' => $this->editTitle,
                'description' => $this->editDescription,
                'max_participants' => $this->editMaxParticipants,
                'rate_per_participant' => $this->editRatePerParticipant,
                'batch_size' => $this->editBatchSize,
                'skill_tier' => $this->editSkillTier,
                'rotation_mode' => $this->editRotationMode,
                'allow_pay_at_court' => $this->editAllowPayAtCourt,
            ]);
            $this->showEditModal = false;
            $this->dispatch('myres-toast', message: 'Open Play session updated.');
        } catch (InvalidBookingStateException|InvalidSlotRequestException $e) {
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
            $this->dispatch('myres-toast', message: "Checked in #{$registration->queue_number} {$registration->participant_name}.");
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
        $this->dispatch('myres-toast', message: "Removed {$registration->participant_name} from session.");
    }

    public function promoteWaitlist(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        try {
            $promoted = $sessionService->promoteNextWaitlisted($actor, $this->session);
            $this->session->refresh();
            $this->dispatch('myres-toast', message: "Promoted #{$promoted->queue_number} {$promoted->participant_name} from waitlist!");
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function addWalkInPlayer(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeAction();
        $this->actionError = null;

        $this->validate([
            'walkInName' => ['required', 'string', 'min:2', 'max:100'],
            'walkInPhone' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
            'walkInSkill' => ['required', 'string', 'in:'.implode(',', array_keys(GroupSessionRegistration::SKILL_LEVELS))],
        ], [
            'walkInPhone.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09175559001).',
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

            $this->dispatch('myres-toast', message: "Added #{$registration->queue_number} {$registration->participant_name} ({$registration->status->label()}).");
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
            $this->dispatch('myres-toast', message: 'Session marked as Completed.');
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
        }
    }

    public function cancelSession(GroupSessionService $sessionService): void
    {
        $actor = $this->authorizeOwnerManagementAction();
        $this->actionError = null;

        $this->session = $sessionService->cancelSession($actor, $this->session, 'Cancelled by owner via host console');
        $this->dispatch('myres-toast', message: 'Session cancelled and court hours released back to open availability.');
    }

    public function render(GroupSessionService $sessionService): View
    {
        $actor = $this->authorizeAction();
        $canManageBusiness = $actor->canManageBusiness($this->session->business_id);
        $this->session->refresh()->load(['business', 'bookableUnit', 'bookableUnits']);
        $board = $sessionService->getBoardState($this->session);

        return view('livewire.owner.owner-session-console', [
            'board' => $board,
            'publicUrl' => route('sessions.show', ['session' => $this->session->slug]),
            'skillLevels' => GroupSessionRegistration::SKILL_LEVELS,
            'skillTiers' => GroupSession::SKILL_TIERS,
            'rotationModes' => GroupSession::ROTATION_MODES,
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

        if (! $this->business->supportsOpenPlay()) {
            abort(403, 'Open Play & group sessions are only available for Sports & Courts businesses.');
        }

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

        if (! $this->business->supportsOpenPlay()) {
            abort(403, 'Open Play & group sessions are only available for Sports & Courts businesses.');
        }

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
    }
}
