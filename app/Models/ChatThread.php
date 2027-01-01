<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'channel_type',
    'business_id',
    'booking_id',
    'user_id',
    'guest_token',
    'guest_name',
    'guest_phone',
    'last_message_at',
    'customer_last_read_at',
    'owner_last_read_at',
    'admin_last_read_at',
])]
class ChatThread extends Model
{
    public const CHANNEL_CUSTOMER_BUSINESS = 'customer_business';

    public const CHANNEL_OWNER_ADMIN = 'owner_admin';

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'booking_id' => 'integer',
            'user_id' => 'integer',
            'last_message_at' => 'datetime',
            'customer_last_read_at' => 'datetime',
            'owner_last_read_at' => 'datetime',
            'admin_last_read_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }
}
