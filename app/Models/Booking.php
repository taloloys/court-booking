<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_code',
    'business_id',
    'customer_name',
    'phone',
    'booking_type',
    'status',
    'queue_position',
    'payment_method',
    'total_amount',
    'payment_reference_number',
    'payment_proof_path',
    'payment_submitted_at',
    'payment_verified_at',
    'hold_expires_at',
    'is_duplicate_reference_flagged',
    'external_bridge_url',
    'cancelled_reason',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'booking_type' => BookingType::class,
            'status' => BookingStatus::class,
            'queue_position' => 'integer',
            'payment_method' => PaymentMethod::class,
            'total_amount' => 'float',
            'payment_submitted_at' => 'datetime',
            'payment_verified_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'is_duplicate_reference_flagged' => 'boolean',
        ];
    }

    public function scopePendingVerification(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::PendingVerification->value);
    }

    public function scopeExpiredHolds(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::PendingVerification->value)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now());
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class)->orderBy('date')->orderBy('start_time');
    }

    public function groupSessionRegistrations(): HasMany
    {
        return $this->hasMany(GroupSessionRegistration::class);
    }

    public function isHoldExpired(): bool
    {
        return $this->status === BookingStatus::PendingVerification
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->lessThanOrEqualTo(now());
    }

    public function formattedTotalAmount(): string
    {
        if ($this->total_amount <= 0) {
            return '₱0';
        }

        return '₱'.number_format($this->total_amount, 0);
    }
}
