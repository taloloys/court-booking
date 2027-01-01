<?php

namespace App\Livewire\Owner;

use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OwnerChatWidget extends Component
{
    #[Locked]
    public int $businessId;

    public bool $isOpen = false;

    public string $activeTab = 'customers'; // customers | admin_support

    public ?int $selectedThreadId = null;

    public string $replyBody = '';

    public ?string $errorMessage = null;

    public function mount(Business $business): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($user, $business->id);
        $this->businessId = $business->id;
    }

    public function toggleChat(ChatService $chatService): void
    {
        $this->isOpen = ! $this->isOpen;
        $this->errorMessage = null;

        if ($this->isOpen) {
            $user = auth()->user();
            $business = Business::query()->findOrFail($this->businessId);
            if ($this->activeTab === 'admin_support') {
                $thread = $chatService->getOrCreateOwnerAdminThread($business);
                $this->selectedThreadId = $thread->id;
                $chatService->markReadByOwner($user, $thread);
            } else {
                $first = $chatService->listThreadsForBusiness($business)->first();
                if ($first !== null) {
                    $this->selectedThreadId = $this->selectedThreadId ?? $first->id;
                    $active = ChatThread::query()->where('business_id', $business->id)->find($this->selectedThreadId);
                    if ($active !== null) {
                        $chatService->markReadByOwner($user, $active);
                    }
                }
            }
        }
    }

    public function setTab(string $tab, ChatService $chatService): void
    {
        if (! in_array($tab, ['customers', 'admin_support'], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->errorMessage = null;
        $this->replyBody = '';

        $user = auth()->user();
        $business = Business::query()->findOrFail($this->businessId);

        if ($tab === 'admin_support') {
            $thread = $chatService->getOrCreateOwnerAdminThread($business);
            $this->selectedThreadId = $thread->id;
            $chatService->markReadByOwner($user, $thread);
        } else {
            $first = $chatService->listThreadsForBusiness($business)->first();
            $this->selectedThreadId = $first?->id;
            if ($first !== null) {
                $chatService->markReadByOwner($user, $first);
            }
        }
    }

    public function selectThread(int $threadId, ChatService $chatService): void
    {
        $user = auth()->user();
        $thread = ChatThread::query()
            ->where('business_id', $this->businessId)
            ->findOrFail($threadId);

        $this->selectedThreadId = $thread->id;
        $this->errorMessage = null;
        $chatService->markReadByOwner($user, $thread);
    }

    public function sendReply(ChatService $chatService): void
    {
        $this->errorMessage = null;

        $this->validate([
            'replyBody' => ['required', 'string', 'min:1', 'max:'.ChatService::MAX_MESSAGE_LENGTH],
        ], [
            'replyBody.required' => 'Type a message before sending.',
        ]);

        $user = auth()->user();
        $business = Business::query()->findOrFail($this->businessId);

        if ($this->activeTab === 'admin_support') {
            $thread = $chatService->getOrCreateOwnerAdminThread($business);
        } else {
            if ($this->selectedThreadId === null) {
                $this->errorMessage = 'Select a customer chat first.';

                return;
            }
            $thread = ChatThread::query()
                ->where('business_id', $this->businessId)
                ->findOrFail($this->selectedThreadId);
        }

        try {
            $chatService->sendOwnerOrStaffMessage($user, $thread, $this->replyBody);
            $this->replyBody = '';
            $this->selectedThreadId = $thread->id;
            $this->dispatch('owner-widget-sent');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(ChatService $chatService): View
    {
        $user = auth()->user();
        $business = Business::query()->findOrFail($this->businessId);
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($user, $business->id);

        $unreadCount = $chatService->unreadCountForBusiness($business->id);
        $customerThreads = $this->isOpen ? $chatService->listThreadsForBusiness($business) : collect();

        $activeThread = null;
        $messages = collect();
        if ($this->isOpen) {
            if ($this->activeTab === 'admin_support') {
                $activeThread = $chatService->getOrCreateOwnerAdminThread($business);
            } elseif ($this->selectedThreadId !== null) {
                $activeThread = ChatThread::query()
                    ->where('business_id', $business->id)
                    ->where('channel_type', ChatThread::CHANNEL_CUSTOMER_BUSINESS)
                    ->with('booking')
                    ->find($this->selectedThreadId);
            } elseif ($customerThreads->isNotEmpty()) {
                $activeThread = $customerThreads->first();
                $this->selectedThreadId = $activeThread?->id;
            }

            if ($activeThread !== null) {
                $messages = $activeThread->messages()->latest('id')->limit(100)->get()->reverse()->values();
                if ($activeThread->last_message_at !== null && ($activeThread->owner_last_read_at === null || $activeThread->last_message_at->greaterThan($activeThread->owner_last_read_at))) {
                    $chatService->markReadByOwner($user, $activeThread);
                    $unreadCount = $chatService->unreadCountForBusiness($business->id);
                }
            }
        }

        return view('livewire.owner.owner-chat-widget', [
            'business' => $business,
            'unreadCount' => $unreadCount,
            'customerThreads' => $customerThreads,
            'activeThread' => $activeThread,
            'messages' => $messages,
        ]);
    }
}
