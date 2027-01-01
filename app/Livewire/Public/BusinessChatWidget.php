<?php

namespace App\Livewire\Public;

use App\Models\Booking;
use App\Models\Business;
use App\Models\ChatThread;
use App\Rules\PhilippineMobileNumber;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BusinessChatWidget extends Component
{
    #[Locked]
    public int $businessId;

    #[Locked]
    public string $businessName;

    #[Locked]
    public ?int $bookingId = null;

    #[Locked]
    public bool $inline = false;

    public bool $isOpen = false;

    public string $guestName = '';

    public string $guestPhone = '';

    public string $messageBody = '';

    public ?string $chatError = null;

    #[Locked]
    public string $guestToken = '';

    public function mount(Business $business, ?Booking $booking = null, bool $inline = false, ?ChatService $chatService = null): void
    {
        $this->businessId = $business->id;
        $this->businessName = $business->name;
        $this->bookingId = ($booking !== null && $booking->business_id === $business->id) ? $booking->id : null;
        $this->inline = $inline;
        if ($inline) {
            $this->isOpen = true;
        }
        $this->guestToken = $this->resolveGuestToken();

        if ($booking !== null) {
            $this->guestName = (string) $booking->customer_name;
            $this->guestPhone = (string) $booking->phone;
        } elseif (auth()->check()) {
            $this->guestName = (string) auth()->user()->name;
        } else {
            $this->guestName = (string) session('myres_chat_guest_name', '');
            $this->guestPhone = (string) session('myres_chat_guest_phone', '');
        }

        if ($chatService !== null) {
            $existing = $chatService->findCustomerThread($business, $this->guestToken, $booking);
            if ($existing !== null) {
                $this->guestName = $existing->guest_name ?: $this->guestName;
                $this->guestPhone = $existing->guest_phone ?: $this->guestPhone;
            }
        }
    }

    public function toggleChat(ChatService $chatService): void
    {
        $this->isOpen = ! $this->isOpen;
        $this->chatError = null;

        if ($this->isOpen) {
            $thread = $this->resolveExistingThread($chatService);
            if ($thread !== null) {
                $chatService->markReadByCustomer($thread);
            }
        }
    }

    public function sendMessage(ChatService $chatService): void
    {
        $this->chatError = null;

        $throttleKey = 'public:chat:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 25)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->chatError = "You're sending messages too fast. Please wait {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($throttleKey, 60);

        $business = Business::query()->findOrFail($this->businessId);
        $booking = $this->bookingId !== null ? Booking::query()->find($this->bookingId) : null;
        $thread = $chatService->findCustomerThread($business, $this->guestToken, $booking);

        if ($thread === null) {
            $this->validate([
                'guestName' => ['required', 'string', 'min:2', 'max:120'],
                'guestPhone' => ['required', 'string', new PhilippineMobileNumber],
                'messageBody' => ['required', 'string', 'min:1', 'max:'.ChatService::MAX_MESSAGE_LENGTH],
            ], [
                'guestName.required' => 'Enter your name to start chatting.',
                'guestPhone.required' => 'Enter your 11-digit mobile number.',
                'messageBody.required' => 'Type a message before sending.',
            ]);

            session([
                'myres_chat_guest_name' => trim($this->guestName),
                'myres_chat_guest_phone' => trim($this->guestPhone),
            ]);

            $thread = $chatService->getOrCreateCustomerThread(
                business: $business,
                guestToken: $this->guestToken,
                guestName: $this->guestName,
                guestPhone: $this->guestPhone,
                booking: $booking,
                user: auth()->user(),
            );
        } else {
            $this->validate([
                'messageBody' => ['required', 'string', 'min:1', 'max:'.ChatService::MAX_MESSAGE_LENGTH],
            ], [
                'messageBody.required' => 'Type a message before sending.',
            ]);
        }

        try {
            $chatService->sendCustomerMessage(
                thread: $thread,
                body: $this->messageBody,
                guestToken: $this->guestToken,
                user: auth()->user(),
            );
            $this->messageBody = '';
            $this->isOpen = true;
            $this->dispatch('chat-message-sent');
        } catch (\Throwable $e) {
            $this->chatError = $e->getMessage();
        }
    }

    public function render(ChatService $chatService): View
    {
        $thread = $this->resolveExistingThread($chatService);
        $messages = collect();
        $unreadCount = 0;

        if ($thread !== null) {
            if ($this->isOpen) {
                $messages = $thread->messages()->latest('id')->limit(100)->get()->reverse()->values();
                if ($thread->last_message_at !== null && ($thread->customer_last_read_at === null || $thread->last_message_at->greaterThan($thread->customer_last_read_at))) {
                    $chatService->markReadByCustomer($thread);
                }
            } else {
                $unreadCount = $chatService->unreadCountForCustomer($thread);
            }
        }

        return view('livewire.public.business-chat-widget', [
            'thread' => $thread,
            'messages' => $messages,
            'unreadCount' => $unreadCount,
        ]);
    }

    private function resolveExistingThread(ChatService $chatService): ?ChatThread
    {
        $business = Business::query()->find($this->businessId);
        if ($business === null) {
            return null;
        }

        $booking = $this->bookingId !== null ? Booking::query()->find($this->bookingId) : null;

        return $chatService->findCustomerThread($business, $this->guestToken, $booking);
    }

    private function resolveGuestToken(): string
    {
        $sessionToken = session('myres_chat_guest_token');
        if (is_string($sessionToken) && strlen($sessionToken) >= 16) {
            return $sessionToken;
        }

        $cookieToken = request()->cookie('myres_chat_guest_token');
        if (is_string($cookieToken) && strlen($cookieToken) >= 16 && strlen($cookieToken) <= 64) {
            session(['myres_chat_guest_token' => $cookieToken]);

            return $cookieToken;
        }

        $fresh = Str::random(40);
        session(['myres_chat_guest_token' => $fresh]);
        Cookie::queue('myres_chat_guest_token', $fresh, 60 * 24 * 30);

        return $fresh;
    }
}
