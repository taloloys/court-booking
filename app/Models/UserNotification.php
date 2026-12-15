<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'business_id',
    'booking_code',
    'type',
    'severity',
    'title',
    'body',
    'action_url',
    'read_at',
])]
class UserNotification extends Model
{
    public const SEVERITY_INFO = 'info';

    public const SEVERITY_SUCCESS = 'success';

    public const SEVERITY_WARNING = 'warning';

    public const SEVERITY_DANGER = 'danger';

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * @param  array<int, string>  $bookingCodes
     */
    public function scopeForGuestBookingCodes(Builder $query, array $bookingCodes): Builder
    {
        if ($bookingCodes === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereNull('user_id')
            ->whereIn('booking_code', $bookingCodes);
    }
}
