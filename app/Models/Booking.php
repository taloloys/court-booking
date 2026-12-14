<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use Carbon\CarbonImmutable;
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
    'is_consumable',
    'consumable_credit',
    'actual_spend_amount',
    'consumable_balance_due',
    'consumable_notes',
    'consumable_settled_at',
    'consumable_settled_by_user_id',
    'payment_proof_path',
    'payment_submitted_at',
    'payment_verified_at',
    'payment_verified_by_user_id',
    'payment_denied_at',
    'payment_denied_by_user_id',
    'hold_expires_at',
    'external_bridge_url',
    'cancelled_reason',
    'rescheduled_at',
    'reschedule_count',
    'reschedule_reason',
    'refund_status',
    'refund_reason',
    'refund_requested_at',
    'refund_resolved_at',
    'refund_resolved_by_user_id',
    'refund_notes',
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
            'is_consumable' => 'boolean',
            'consumable_credit' => 'float',
            'actual_spend_amount' => 'float',
            'consumable_balance_due' => 'float',
            'consumable_settled_at' => 'datetime',
            'payment_submitted_at' => 'datetime',
            'payment_verified_at' => 'datetime',
            'payment_denied_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'reschedule_count' => 'integer',
            'refund_status' => RefundStatus::class,
            'refund_requested_at' => 'datetime',
            'refund_resolved_at' => 'datetime',
        ];
    }

    public function scopePendingVerification(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::PendingVerification->value);
    }

    public function scopeExpiredHolds(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::PendingVerification->value)
            ->whereNull('payment_submitted_at')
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

    public function refundResolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refund_resolved_by_user_id');
    }

    public function paymentVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by_user_id');
    }

    public function paymentDeniedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_denied_by_user_id');
    }

    public function consumableSettledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consumable_settled_by_user_id');
    }

    public function hasConsumableCredit(): bool
    {
        return (bool) $this->is_consumable && (float) $this->consumable_credit > 0;
    }

    public function remainingConsumableCredit(): float
    {
        if (! $this->hasConsumableCredit()) {
            return 0.0;
        }

        if ($this->actual_spend_amount === null) {
            return round((float) $this->consumable_credit, 2);
        }

        return max(0.0, round((float) $this->consumable_credit - (float) $this->actual_spend_amount, 2));
    }

    public function computedConsumableBalanceDue(): float
    {
        if (! $this->hasConsumableCredit() || $this->actual_spend_amount === null) {
            return 0.0;
        }

        return max(0.0, round((float) $this->actual_spend_amount - (float) $this->consumable_credit, 2));
    }

    public function isConsumableSettled(): bool
    {
        return $this->consumable_settled_at !== null;
    }

    public function canRevealCheckInQr(): bool
    {
        return in_array($this->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true);
    }

    public function isAutoConfirmedPayment(): bool
    {
        return $this->payment_verified_at !== null
            && $this->payment_verified_by_user_id === null
            && $this->payment_method->requiresQrProof();
    }

    public function isManuallyVerifiedPayment(): bool
    {
        return $this->payment_verified_by_user_id !== null;
    }

    public function isPaymentDenied(): bool
    {
        return $this->payment_denied_at !== null;
    }

    /**
     * @return array{label: string, variant: string}
     */
    public function paymentVerificationBadge(): array
    {
        if ($this->refund_status === RefundStatus::Approved) {
            return ['label' => 'Refunded', 'variant' => 'cancelled'];
        }

        if ($this->payment_denied_at !== null) {
            return ['label' => 'Denied / Rejected', 'variant' => 'cancelled'];
        }

        if ($this->status === BookingStatus::Expired) {
            return ['label' => 'Expired', 'variant' => 'cancelled'];
        }

        if ($this->status === BookingStatus::Cancelled) {
            return ['label' => 'Cancelled', 'variant' => 'cancelled'];
        }

        if ($this->status === BookingStatus::NoShow) {
            return ['label' => 'No-Show', 'variant' => 'cancelled'];
        }

        if ($this->status === BookingStatus::PendingVerification) {
            return $this->payment_submitted_at !== null
                ? ['label' => 'Proof Submitted · Awaiting Approval', 'variant' => 'pending_verification']
                : ['label' => 'Awaiting Payment Proof', 'variant' => 'pending_verification'];
        }

        if ($this->payment_verified_by_user_id !== null) {
            return ['label' => 'Manually Verified', 'variant' => 'confirmed'];
        }

        if ($this->payment_verified_at !== null && $this->payment_method->requiresQrProof()) {
            return ['label' => 'Auto-Confirmed', 'variant' => 'confirmed'];
        }

        return ['label' => $this->status->label(), 'variant' => $this->status->badgeVariant()];
    }

    public function earliestSlotStart(): ?CarbonImmutable
    {
        $slots = $this->relationLoaded('slots') ? $this->slots : $this->slots()->get();
        $first = $slots->first();

        if ($first === null || $first->date === null) {
            return null;
        }

        return CarbonImmutable::parse(
            $first->date->toDateString().' '.BookingSlot::normalizeTime((string) $first->start_time),
            'Asia/Manila',
        );
    }

    public function canGuestReschedule(): bool
    {
        if ($this->booking_type !== BookingType::Standard) {
            return false;
        }

        if (! in_array($this->status, [BookingStatus::Confirmed, BookingStatus::PendingVerification], true)) {
            return false;
        }

        if (in_array($this->refund_status, [RefundStatus::Requested, RefundStatus::Approved], true)) {
            return false;
        }

        $earliest = $this->earliestSlotStart();
        if ($earliest === null) {
            return false;
        }

        return CarbonImmutable::now('Asia/Manila')->addMinutes(60)->lessThanOrEqualTo($earliest);
    }

    public function canRequestRefund(): bool
    {
        if ($this->booking_type !== BookingType::Standard) {
            return false;
        }

        if ($this->total_amount <= 0) {
            return false;
        }

        if (! in_array($this->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Cancelled], true)) {
            return false;
        }

        if ($this->refund_status !== null) {
            return false;
        }

        if ($this->payment_method === PaymentMethod::OnSite && $this->status !== BookingStatus::CheckedIn) {
            return false;
        }

        if (
            $this->payment_method->requiresQrProof()
            && $this->payment_submitted_at === null
            && $this->payment_verified_at === null
        ) {
            return false;
        }

        return true;
    }

    public function isHoldExpired(): bool
    {
        return $this->status === BookingStatus::PendingVerification
            && $this->payment_submitted_at === null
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
