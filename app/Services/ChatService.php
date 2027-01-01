<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\Business;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ChatService
{
    public const MAX_MESSAGE_LENGTH = 1000;

    public function findCustomerThread(Business $business, ?string $guestToken = null, ?Booking $booking = null): ?ChatThread
    {
        if ($booking !== null && $booking->business_id === $business->id) {
            $byBooking = ChatThread::query()
                ->where('channel_type', ChatThread::CHANNEL_CUSTOMER_BUSINESS)
                ->where('business_id', $business->id)
                ->where('booking_id', $booking->id)
                ->first();

            if ($byBooking !== null) {
                return $byBooking;
            }
        }

        $cleanToken = trim((string) $guestToken);
        if ($cleanToken === '') {
            return null;
        }

        return ChatThread::query()
            ->where('channel_type', ChatThread::CHANNEL_CUSTOMER_BUSINESS)
            ->where('business_id', $business->id)
            ->where('guest_token', $cleanToken)
            ->orderByDesc('last_message_at')
            ->first();
    }

    public function getOrCreateCustomerThread(
        Business $business,
        string $guestToken,
        string $guestName,
        string $guestPhone,
        ?Booking $booking = null,
        ?User $user = null,
    ): ChatThread {
        $cleanToken = trim($guestToken);
        $cleanName = mb_substr(trim($guestName), 0, 120);
        $cleanPhone = mb_substr(trim($guestPhone), 0, 32);

        if ($cleanToken === '') {
            throw new InvalidArgumentException('Guest session token is required.');
        }

        if (mb_strlen($cleanName) < 2) {
            throw new InvalidArgumentException('Please enter your name (at least 2 characters).');
        }

        $existing = $this->findCustomerThread($business, $cleanToken, $booking);
        if ($existing !== null) {
            $updates = [];
            if ($cleanName !== '' && $existing->guest_name !== $cleanName) {
                $updates['guest_name'] = $cleanName;
            }
            if ($cleanPhone !== '' && $existing->guest_phone !== $cleanPhone) {
                $updates['guest_phone'] = $cleanPhone;
            }
            if ($booking !== null && $booking->business_id === $business->id && $existing->booking_id === null) {
                $updates['booking_id'] = $booking->id;
            }
            if ($updates !== []) {
                $existing->update($updates);
            }

            return $existing->fresh();
        }

        return ChatThread::query()->create([
            'channel_type' => ChatThread::CHANNEL_CUSTOMER_BUSINESS,
            'business_id' => $business->id,
            'booking_id' => ($booking !== null && $booking->business_id === $business->id) ? $booking->id : null,
            'user_id' => $user?->id,
            'guest_token' => $cleanToken,
            'guest_name' => $cleanName,
            'guest_phone' => $cleanPhone !== '' ? $cleanPhone : null,
            'customer_last_read_at' => now(),
        ]);
    }

    public function getOrCreateOwnerAdminThread(Business $business): ChatThread
    {
        return ChatThread::query()->firstOrCreate(
            [
                'channel_type' => ChatThread::CHANNEL_OWNER_ADMIN,
                'business_id' => $business->id,
            ],
        );
    }

    public function sendCustomerMessage(
        ChatThread $thread,
        string $body,
        ?string $guestToken = null,
        ?User $user = null,
    ): ChatMessage {
        if ($thread->channel_type !== ChatThread::CHANNEL_CUSTOMER_BUSINESS) {
            throw new AuthorizationException('Invalid chat channel.');
        }

        $ownsViaUser = $user !== null && $thread->user_id !== null && $user->id === $thread->user_id;
        $ownsViaToken = $guestToken !== null && $guestToken !== '' && hash_equals((string) $thread->guest_token, $guestToken);

        if (! $ownsViaUser && ! $ownsViaToken) {
            throw new AuthorizationException('You are not authorized to post to this chat.');
        }

        $cleanBody = $this->normalizeBody($body);
        $senderType = $user !== null ? ChatMessage::SENDER_CUSTOMER : ChatMessage::SENDER_GUEST;
        $senderName = $user?->name ?? ($thread->guest_name ?: 'Guest');

        return DB::transaction(function () use ($thread, $senderType, $user, $senderName, $cleanBody): ChatMessage {
            $message = $thread->messages()->create([
                'sender_type' => $senderType,
                'sender_user_id' => $user?->id,
                'sender_name' => mb_substr($senderName, 0, 120),
                'body' => $cleanBody,
            ]);

            $thread->update([
                'last_message_at' => $message->created_at,
                'customer_last_read_at' => $message->created_at,
            ]);

            return $message;
        });
    }

    public function sendOwnerOrStaffMessage(User $actor, ChatThread $thread, string $body): ChatMessage
    {
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $thread->business_id);

        if (! in_array($thread->channel_type, [ChatThread::CHANNEL_CUSTOMER_BUSINESS, ChatThread::CHANNEL_OWNER_ADMIN], true)) {
            throw new AuthorizationException('Unsupported chat channel.');
        }

        $cleanBody = $this->normalizeBody($body);
        $senderType = $actor->role === UserRole::BusinessStaff
            ? ChatMessage::SENDER_BUSINESS_STAFF
            : ChatMessage::SENDER_BUSINESS_OWNER;

        return DB::transaction(function () use ($thread, $senderType, $actor, $cleanBody): ChatMessage {
            $message = $thread->messages()->create([
                'sender_type' => $senderType,
                'sender_user_id' => $actor->id,
                'sender_name' => mb_substr($actor->name, 0, 120),
                'body' => $cleanBody,
            ]);

            $thread->update([
                'last_message_at' => $message->created_at,
                'owner_last_read_at' => $message->created_at,
            ]);

            return $message;
        });
    }

    public function sendSuperAdminMessage(User $actor, ChatThread $thread, string $body): ChatMessage
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admin can reply in partner support threads.');
        }

        if ($thread->channel_type !== ChatThread::CHANNEL_OWNER_ADMIN) {
            throw new AuthorizationException('Super Admin can only reply to Owner–Admin support threads.');
        }

        $cleanBody = $this->normalizeBody($body);

        return DB::transaction(function () use ($thread, $actor, $cleanBody): ChatMessage {
            $message = $thread->messages()->create([
                'sender_type' => ChatMessage::SENDER_SUPER_ADMIN,
                'sender_user_id' => $actor->id,
                'sender_name' => mb_substr($actor->name, 0, 120),
                'body' => $cleanBody,
            ]);

            $thread->update([
                'last_message_at' => $message->created_at,
                'admin_last_read_at' => $message->created_at,
            ]);

            return $message;
        });
    }

    public function markReadByCustomer(ChatThread $thread): void
    {
        $thread->update(['customer_last_read_at' => now()]);
    }

    public function markReadByOwner(User $actor, ChatThread $thread): void
    {
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $thread->business_id);
        $thread->update(['owner_last_read_at' => now()]);
    }

    public function markReadByAdmin(User $actor, ChatThread $thread): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Super Admin access required.');
        }
        $thread->update(['admin_last_read_at' => now()]);
    }

    /**
     * @return Collection<int, ChatThread>
     */
    public function listThreadsForBusiness(Business $business): Collection
    {
        return ChatThread::query()
            ->where('business_id', $business->id)
            ->where('channel_type', ChatThread::CHANNEL_CUSTOMER_BUSINESS)
            ->whereNotNull('last_message_at')
            ->with(['booking', 'messages' => fn ($q) => $q->latest('id')->limit(1)])
            ->orderByDesc('last_message_at')
            ->limit(60)
            ->get();
    }

    /**
     * @return Collection<int, ChatThread>
     */
    public function listOwnerAdminThreadsForAdmin(): Collection
    {
        return ChatThread::query()
            ->where('channel_type', ChatThread::CHANNEL_OWNER_ADMIN)
            ->whereNotNull('last_message_at')
            ->with(['business', 'messages' => fn ($q) => $q->latest('id')->limit(1)])
            ->orderByDesc('last_message_at')
            ->limit(80)
            ->get();
    }

    public function unreadCountForCustomer(ChatThread $thread): int
    {
        return $thread->messages()
            ->whereIn('sender_type', [
                ChatMessage::SENDER_BUSINESS_OWNER,
                ChatMessage::SENDER_BUSINESS_STAFF,
                ChatMessage::SENDER_SUPER_ADMIN,
            ])
            ->when(
                $thread->customer_last_read_at !== null,
                fn ($q) => $q->where('created_at', '>', $thread->customer_last_read_at),
            )
            ->count();
    }

    public function unreadCountForBusiness(int $businessId): int
    {
        return ChatMessage::query()
            ->join('chat_threads', 'chat_threads.id', '=', 'chat_messages.chat_thread_id')
            ->where('chat_threads.business_id', $businessId)
            ->whereNotIn('chat_messages.sender_type', [
                ChatMessage::SENDER_BUSINESS_OWNER,
                ChatMessage::SENDER_BUSINESS_STAFF,
            ])
            ->where(function ($q): void {
                $q->whereNull('chat_threads.owner_last_read_at')
                    ->orWhereColumn('chat_messages.created_at', '>', 'chat_threads.owner_last_read_at');
            })
            ->count();
    }

    public function unreadCountForAdmin(): int
    {
        return ChatMessage::query()
            ->join('chat_threads', 'chat_threads.id', '=', 'chat_messages.chat_thread_id')
            ->where('chat_threads.channel_type', ChatThread::CHANNEL_OWNER_ADMIN)
            ->where('chat_messages.sender_type', '!=', ChatMessage::SENDER_SUPER_ADMIN)
            ->where(function ($q): void {
                $q->whereNull('chat_threads.admin_last_read_at')
                    ->orWhereColumn('chat_messages.created_at', '>', 'chat_threads.admin_last_read_at');
            })
            ->count();
    }

    private function normalizeBody(string $body): string
    {
        $clean = mb_substr(trim($body), 0, self::MAX_MESSAGE_LENGTH);
        if ($clean === '') {
            throw new InvalidArgumentException('Message cannot be empty.');
        }

        return $clean;
    }
}
