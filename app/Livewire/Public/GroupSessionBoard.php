<?php

namespace App\Livewire\Public;

use App\Enums\BusinessStatus;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Models\GroupSession;
use App\Models\GroupSessionRegistration;
use App\Rules\PhilippineMobileNumber;
use App\Services\GroupSessionService;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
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

    public string $paymentChoice = 'on_site';

    public ?string $formError = null;

    public ?string $statusNotice = null;

    public function mount(GroupSession $session): void
    {
        $this->session = $session->load(['business', 'bookableUnit', 'bookableUnits']);
        if ($this->session->business === null || $this->session->business->status !== BusinessStatus::Active) {
            abort(404);
        }

        if ($this->session->supportsOnlinePayment() && ! $this->session->allowsPayAtCourt()) {
            $firstMethod = $this->session->business->configuredPublicPaymentMethods()[0] ?? PaymentMethod::GCash;
            $this->paymentChoice = $firstMethod->value;
        } else {
            $this->paymentChoice = PaymentMethod::OnSite->value;
        }
    }

    public function openJoinModal(): void
    {
        $this->formError = null;
        $this->session->loadMissing('business');
        if ($this->session->supportsOnlinePayment() && ! $this->session->allowsPayAtCourt()) {
            $configured = $this->session->business?->configuredPublicPaymentMethods() ?? [];
            $parsed = PaymentMethod::tryFrom($this->paymentChoice);
            if ($configured !== [] && ($parsed === null || ! in_array($parsed, $configured, true))) {
                $this->paymentChoice = $configured[0]->value;
            }
        }
        $this->showJoinModal = true;
    }

    public function closeJoinModal(): void
    {
        $this->showJoinModal = false;
        $this->formError = null;
    }

    public function submitRegistration(GroupSessionService $sessionService): mixed
    {
        $this->formError = null;
        $this->statusNotice = null;

        $throttleKey = 'public:session-join:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->formError = "Too many registration attempts. Please wait {$seconds} seconds and try again.";

            return null;
        }
        RateLimiter::hit($throttleKey, 60);

        $this->session->loadMissing('business');

        $allowedPaymentChoices = $this->session->supportsOnlinePayment()
            ? array_map(
                static fn (PaymentMethod $method): string => $method->value,
                $this->session->business?->configuredPublicPaymentMethods() ?? [],
            )
            : [];
        if ($this->session->allowsPayAtCourt()) {
            $allowedPaymentChoices[] = PaymentMethod::OnSite->value;
        }
        $allowedPaymentChoices = array_values(array_unique($allowedPaymentChoices));

        $this->validate([
            'participantName' => ['required', 'string', 'min:2', 'max:100'],
            'contact' => ['required', 'string', 'size:11', new PhilippineMobileNumber],
            'skillLevel' => ['required', 'string', 'in:'.implode(',', array_keys(GroupSessionRegistration::SKILL_LEVELS))],
            'paymentChoice' => ['required', 'string', Rule::in($allowedPaymentChoices)],
        ], [
            'participantName.required' => 'Enter your name so the host can call you on court.',
            'participantName.min' => 'Name must be at least 2 characters.',
            'participantName.max' => 'Name may not exceed 100 characters.',
            'contact.required' => 'Enter your mobile number (used as your player reference).',
            'contact.size' => 'Enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09178882210).',
            'paymentChoice.required' => 'Select a valid payment method for this session.',
            'paymentChoice.in' => 'The selected payment method is not accepted for this session.',
        ]);

        $chosenMethod = PaymentMethod::from($this->paymentChoice);

        try {
            $registration = $sessionService->registerParticipant(
                session: $this->session,
                participantName: $this->participantName,
                contact: $this->contact,
                skillLevel: $this->skillLevel,
                paymentMethod: $chosenMethod,
            );

            session()->put($this->sessionKey(), $registration->id);
            $this->session->refresh();
            $this->showJoinModal = false;
            $this->participantName = '';
            $this->contact = '';
            $this->skillLevel = 'all_levels';

            if ($registration->booking !== null) {
                NotificationService::trackGuestBookingCode($registration->booking->booking_code);

                return $this->redirectRoute('bookings.pass', ['booking' => $registration->booking->booking_code]);
            }

            $message = $registration->status === RegistrationStatus::Waitlist
                ? "Added to session waitlist as #{$registration->queue_number}."
                : "You're registered as #{$registration->queue_number}! Check in with the host on court.";

            $this->statusNotice = $message;
            $this->dispatch('myres-toast', message: $message);

            return null;
        } catch (InvalidBookingStateException $e) {
            $this->formError = $e->getMessage();

            return null;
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

        try {
            $sessionService->cancelRegistration(
                registration: $registration,
                actor: null,
                reason: 'Participant left session via public board',
            );
        } catch (InvalidBookingStateException $e) {
            $this->formError = $e->getMessage();

            return;
        }

        session()->forget($this->sessionKey());
        $this->session->refresh();
        $this->statusNotice = 'You have left this session and released your spot.';
        $this->dispatch('myres-toast', message: 'Left Open Play session.');
    }

    public function render(GroupSessionService $sessionService): View
    {
        $this->session->refresh()->load(['business', 'bookableUnit', 'bookableUnits']);
        $board = $sessionService->getBoardState($this->session);

        $myRegistration = null;
        $myId = session($this->sessionKey());
        if (is_int($myId) || is_numeric($myId)) {
            $found = GroupSessionRegistration::query()
                ->with('booking')
                ->where('group_session_id', $this->session->id)
                ->find((int) $myId);

            if ($found !== null && $found->status !== RegistrationStatus::Cancelled) {
                $myRegistration = $found;
            }
        }

        $isPaused = $this->session->business !== null && ! $this->session->business->isAcceptingPublicBookings();
        $canJoin = $this->session->isAcceptingRegistrations() && ! $isPaused;
        $onlinePaymentMethods = $this->session->supportsOnlinePayment()
            ? ($this->session->business?->configuredPublicPaymentMethods() ?? [])
            : [];

        $selectedPaymentMethod = null;
        $selectedPaymentAccount = null;
        if ($this->session->supportsOnlinePayment() && $this->paymentChoice !== PaymentMethod::OnSite->value) {
            $parsedChoice = PaymentMethod::tryFrom($this->paymentChoice);
            if ($parsedChoice !== null && in_array($parsedChoice, $onlinePaymentMethods, true)) {
                $selectedPaymentMethod = $parsedChoice;
                $selectedPaymentAccount = $this->session->business?->paymentAccountFor($parsedChoice);
            } elseif ($this->paymentChoice === '' && $onlinePaymentMethods !== []) {
                $selectedPaymentMethod = $onlinePaymentMethods[0];
                $this->paymentChoice = $selectedPaymentMethod->value;
                $selectedPaymentAccount = $this->session->business?->paymentAccountFor($selectedPaymentMethod);
            }
        }

        return view('livewire.public.group-session-board', [
            'board' => $board,
            'myRegistration' => $myRegistration,
            'isPaused' => $isPaused,
            'canJoin' => $canJoin,
            'skillLevels' => GroupSessionRegistration::SKILL_LEVELS,
            'onlinePaymentMethods' => $onlinePaymentMethods,
            'selectedPaymentMethod' => $selectedPaymentMethod,
            'selectedPaymentAccount' => $selectedPaymentAccount,
        ])->layoutData([
            'themePreset' => $this->session->business?->resolvedThemePreset(),
        ])->title("{$this->session->title} — {$this->session->business?->name} | myreservation.space");
    }

    private function sessionKey(): string
    {
        return "myres.open_play_registration.{$this->session->id}";
    }
}
