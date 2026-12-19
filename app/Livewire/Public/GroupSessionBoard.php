<?php

namespace App\Livewire\Public;

use App\Enums\BusinessStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Models\GroupSession;
use App\Models\GroupSessionRegistration;
use App\Services\GroupSessionService;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['darkCanvas' => true])]
class GroupSessionBoard extends Component
{
    public GroupSession $session;

    public bool $showJoinModal = false;

    public string $participantName = '';

    public string $contact = '';

    public string $skillLevel = 'all_levels';

    public ?string $formError = null;

    public ?string $statusNotice = null;

    public function mount(GroupSession $session): void
    {
        $this->session = $session->load(['business', 'bookableUnit']);
        if ($this->session->business === null || $this->session->business->status !== BusinessStatus::Active) {
            abort(404);
        }
    }

    public function openJoinModal(): void
    {
        $this->formError = null;
        $this->showJoinModal = true;
    }

    public function closeJoinModal(): void
    {
        $this->showJoinModal = false;
        $this->formError = null;
    }

    public function submitRegistration(GroupSessionService $sessionService): void
    {
        $this->formError = null;
        $this->statusNotice = null;

        $throttleKey = 'public:session-join:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->formError = "Too many registration attempts. Please wait {$seconds} seconds and try again.";

            return;
        }
        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'participantName' => ['required', 'string', 'min:2', 'max:120'],
            'contact' => [
                'required',
                'string',
                'max:32',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PhoneNormalizer::isValid((string) $value)) {
                        $fail('Mobile number must contain digits only (10–13 digits, e.g. 09178882210).');
                    }
                },
            ],
            'skillLevel' => ['required', 'string', 'in:'.implode(',', array_keys(GroupSessionRegistration::SKILL_LEVELS))],
        ], [
            'participantName.required' => 'Enter your name so the host can call you on court.',
            'contact.required' => 'Enter your mobile number (used as your player reference).',
        ]);

        try {
            $registration = $sessionService->registerParticipant(
                session: $this->session,
                participantName: $this->participantName,
                contact: $this->contact,
                skillLevel: $this->skillLevel,
            );

            session()->put($this->sessionKey(), $registration->id);
            $this->session->refresh();
            $this->showJoinModal = false;
            $this->participantName = '';
            $this->contact = '';
            $this->skillLevel = 'all_levels';

            $message = $registration->status === RegistrationStatus::Waitlist
                ? "Added to session waitlist as #{$registration->queue_number}."
                : "You're registered as #{$registration->queue_number}! Check in with the host on court.";

            $this->statusNotice = $message;
            $this->dispatch('myres-toast', message: $message);
        } catch (InvalidBookingStateException $e) {
            $this->formError = $e->getMessage();
        }
    }

    public function leaveSession(GroupSessionService $sessionService): void
    {
        $myId = session($this->sessionKey());
        if (! is_int($myId) && ! is_numeric($myId)) {
            return;
        }

        $registration = GroupSessionRegistration::query()
            ->where('group_session_id', $this->session->id)
            ->find((int) $myId);

        if ($registration === null || $registration->status === RegistrationStatus::Cancelled) {
            session()->forget($this->sessionKey());

            return;
        }

        $sessionService->cancelRegistration(
            registration: $registration,
            actor: null,
            reason: 'Participant left session via public board',
        );

        session()->forget($this->sessionKey());
        $this->session->refresh();
        $this->statusNotice = 'You have left this session and released your spot.';
        $this->dispatch('myres-toast', message: 'Left Open Play session.');
    }

    public function render(GroupSessionService $sessionService): View
    {
        $this->session->refresh()->load(['business', 'bookableUnit']);
        $board = $sessionService->getBoardState($this->session);

        $myRegistration = null;
        $myId = session($this->sessionKey());
        if (is_int($myId) || is_numeric($myId)) {
            $found = GroupSessionRegistration::query()
                ->where('group_session_id', $this->session->id)
                ->find((int) $myId);

            if ($found !== null && $found->status !== RegistrationStatus::Cancelled) {
                $myRegistration = $found;
            }
        }

        $isPaused = $this->session->business !== null && ! $this->session->business->isAcceptingPublicBookings();
        $canJoin = $this->session->isAcceptingRegistrations() && ! $isPaused;

        return view('livewire.public.group-session-board', [
            'board' => $board,
            'myRegistration' => $myRegistration,
            'isPaused' => $isPaused,
            'canJoin' => $canJoin,
            'skillLevels' => GroupSessionRegistration::SKILL_LEVELS,
        ])->layoutData([
            'themePreset' => $this->session->business?->resolvedThemePreset(),
        ])->title("{$this->session->title} — {$this->session->business?->name} | myreservation.space");
    }

    private function sessionKey(): string
    {
        return "myres.open_play_registration.{$this->session->id}";
    }
}
