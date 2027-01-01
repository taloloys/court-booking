<?php

namespace App\Livewire\Owner;

use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Messages — myreservation.space')]
class OwnerMessages extends Component
{
    #[Locked]
    public int $businessId;

    public string $activeTab = 'customers'; // customers | admin_support

    public ?int $selectedThreadId = null;

    public string $replyBody = '';

    public ?string $errorMessage = null;

    public function mount(ChatService $chatService): void
    {
        $user = auth()->user();
        abort_unless($user !== null, 403);

        $business = $user->isSuperAdmin()
            ? Business::query()->orderBy('id')->firstOrFail()
            : $user->business()->firstOrFail();

        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($user, $business->id);
        $this->businessId = $business->id;

        $firstThread = $chatService->listThreadsForBusiness($business)->first();
        if ($firstThread !== null) {
            $this->selectedThreadId = $firstThread->id;
            $chatService->markReadByOwner($user, $firstThread);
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
            $adminThread = $chatService->getOrCreateOwnerAdminThread($business);
            $this->selectedThreadId = $adminThread->id;
            $chatService->markReadByOwner($user, $adminThread);
        } else {
            $firstThread = $chatService->listThreadsForBusiness($business)->first();
            $this->selectedThreadId = $firstThread?->id;
            if ($firstThread !== null) {
                $chatService->markReadByOwner($user, $firstThread);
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
                $this->errorMessage = 'Select a customer conversation first.';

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
            $this->dispatch('owner-chat-sent');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(ChatService $chatService): View
    {
        $user = auth()->user();
        $business = Business::query()->findOrFail($this->businessId);
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($user, $business->id);

        $customerThreads = $chatService->listThreadsForBusiness($business);
        $adminThread = $chatService->getOrCreateOwnerAdminThread($business);

        $activeThread = null;
        if ($this->activeTab === 'admin_support') {
            $activeThread = $adminThread;
        } elseif ($this->selectedThreadId !== null) {
            $activeThread = ChatThread::query()
                ->where('business_id', $business->id)
                ->where('channel_type', ChatThread::CHANNEL_CUSTOMER_BUSINESS)
                ->with('booking')
                ->find($this->selectedThreadId);
        }

        $messages = $activeThread !== null ? $activeThread->messages()->get() : collect();

        if ($activeThread !== null && $activeThread->last_message_at !== null) {
            if ($activeThread->owner_last_read_at === null || $activeThread->last_message_at->greaterThan($activeThread->owner_last_read_at)) {
                $chatService->markReadByOwner($user, $activeThread);
            }
        }

        return view('livewire.owner.owner-messages', [
            'business' => $business,
            'customerThreads' => $customerThreads,
            'adminThread' => $adminThread,
            'activeThread' => $activeThread,
            'messages' => $messages,
        ]);
    }
}
