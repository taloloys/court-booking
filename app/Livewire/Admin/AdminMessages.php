<?php

namespace App\Livewire\Admin;

use App\Models\Business;
use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Partner Messages — Super Admin')]
class AdminMessages extends Component
{
    public ?int $selectedThreadId = null;

    public string $replyBody = '';

    public ?string $errorMessage = null;

    public int $startBusinessId = 0;

    public function mount(ChatService $chatService): void
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        $firstThread = $chatService->listOwnerAdminThreadsForAdmin()->first();
        if ($firstThread !== null) {
            $this->selectedThreadId = $firstThread->id;
            $chatService->markReadByAdmin($user, $firstThread);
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
            $this->errorMessage = 'Select a partner business conversation first.';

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
            $this->dispatch('admin-chat-sent');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(ChatService $chatService): View
    {
        $user = auth()->user();
        abort_unless($user !== null && $user->isSuperAdmin(), 403);

        $threads = $chatService->listOwnerAdminThreadsForAdmin();
        $activeBusinesses = Business::query()->orderBy('name')->get(['id', 'name']);

        $activeThread = $this->selectedThreadId !== null
            ? ChatThread::query()
                ->where('channel_type', ChatThread::CHANNEL_OWNER_ADMIN)
                ->with('business')
                ->find($this->selectedThreadId)
            : null;

        $messages = $activeThread !== null ? $activeThread->messages()->get() : collect();

        if ($activeThread !== null && $activeThread->last_message_at !== null) {
            if ($activeThread->admin_last_read_at === null || $activeThread->last_message_at->greaterThan($activeThread->admin_last_read_at)) {
                $chatService->markReadByAdmin($user, $activeThread);
            }
        }

        return view('livewire.admin.admin-messages', [
            'threads' => $threads,
            'activeBusinesses' => $activeBusinesses,
            'activeThread' => $activeThread,
            'messages' => $messages,
        ]);
    }
}
