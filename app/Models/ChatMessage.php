<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'chat_thread_id',
    'sender_type',
    'sender_user_id',
    'sender_name',
    'body',
])]
class ChatMessage extends Model
{
    public const SENDER_GUEST = 'guest';

    public const SENDER_CUSTOMER = 'customer';

    public const SENDER_BUSINESS_OWNER = 'business_owner';

    public const SENDER_BUSINESS_STAFF = 'business_staff';

    public const SENDER_SUPER_ADMIN = 'super_admin';

    protected function casts(): array
    {
        return [
            'chat_thread_id' => 'integer',
            'sender_user_id' => 'integer',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'chat_thread_id');
    }

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function isFromStaffOrAdmin(): bool
    {
        return in_array($this->sender_type, [
            self::SENDER_BUSINESS_OWNER,
            self::SENDER_BUSINESS_STAFF,
            self::SENDER_SUPER_ADMIN,
        ], true);
    }
}
