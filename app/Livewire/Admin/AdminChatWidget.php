<?php

namespace App\Livewire\Admin;

use App\Models\Business;
use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class AdminChatWidget extends Component
{
    public bool $isOpen = false;

    public ?int $selectedThreadId = null;

    public int $startBusinessId = 0;

    public string $replyBody = '';

    public ?string $errorMessage = null;

    public function toggleChat(ChatService $chatService): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        $this->isOpen = ! $this->isOpen;
        $this->errorMessage = null;

        if ($this->isOpen) {
            $first = $chatService->listOwnerAdminThreadsForAdmin()->first();
            if ($first !== null) {
                $this->selectedThreadId = $this->selectedThreadId ?? $first->id;
                $active = ChatThread::query()->where('channel_type', ChatThread::CHANNEL_OWNER_ADMIN)->find($this->selectedThreadId);
                if ($active !== null) {
                    $chatService->markReadByAdmin($user, $active);
                }
            }
        }
    }

    public function selectThread(int $threadId, ChatService $chatService): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        $thread = ChatThread::query()
            ->where('channel_type', ChatThread::CHANNEL_OWNER_ADMIN)
            ->findOrFail($threadId);

        $this->selectedThreadId = $thread->id;
        $this->errorMessage = null;
        $chatService->markReadByAdmin($user, $thread);
    }

    public function startThreadWithBusiness(ChatService $chatService): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        if ($this->startBusinessId <= 0) {
            return;
        }

        $business = Business::query()->findOrFail($this->startBusinessId);
        $thread = $chatService->getOrCreateOwnerAdminThread($business);
        $this->selectedThreadId = $thread->id;
        $this->startBusinessId = 0;
        $this->errorMessage = null;
    }

    public function sendReply(ChatService $chatService): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        $this->errorMessage = null;

        if ($this->selectedThreadId === null) {
            $this->errorMessage = 'Select a partner business first.';

            return;
        }

        $this->validate([
            'replyBody' => ['required', 'string', 'min:1', 'max:'.ChatService::MAX_MESSAGE_LENGTH],
        ], [
            'replyBody.required' => 'Type a message before sending.',
        ]);

        $thread = ChatThread::query()
            ->where('channel_type', ChatThread::CHANNEL_OWNER_ADMIN)
            ->findOrFail($this->selectedThreadId);

        try {
            $chatService->sendSuperAdminMessage($user, $thread, $this->replyBody);
            $this->replyBody = '';
            $this->dispatch('admin-widget-sent');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(ChatService $chatService): View
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        $unreadCount = $chatService->unreadCountForAdmin();
        $threads = $this->isOpen ? $chatService->listOwnerAdminThreadsForAdmin() : collect();
        $activeBusinesses = $this->isOpen ? Business::query()->orderBy('name')->get(['id', 'name']) : collect();

        $activeThread = null;
        $messages = collect();
        if ($this->isOpen) {
            if ($this->selectedThreadId !== null) {
                $activeThread = ChatThread::query()
                    ->where('channel_type', ChatThread::CHANNEL_OWNER_ADMIN)
                    ->with('business')
                    ->find($this->selectedThreadId);
            } elseif ($threads->isNotEmpty()) {
                $activeThread = $threads->first();
                $this->selectedThreadId = $activeThread?->id;
            }

            if ($activeThread !== null) {
                $messages = $activeThread->messages()->latest('id')->limit(100)->get()->reverse()->values();
                if ($activeThread->last_message_at !== null && ($activeThread->admin_last_read_at === null || $activeThread->last_message_at->greaterThan($activeThread->admin_last_read_at))) {
                    $chatService->markReadByAdmin($user, $activeThread);
                    $unreadCount = $chatService->unreadCountForAdmin();
                }
            }
        }

        return view('livewire.admin.admin-chat-widget', [
            'unreadCount' => $unreadCount,
            'threads' => $threads,
            'activeBusinesses' => $activeBusinesses,
            'activeThread' => $activeThread,
            'messages' => $messages,
        ]);
    }
}
