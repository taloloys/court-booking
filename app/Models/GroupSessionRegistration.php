<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Database\Factories\GroupSessionRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'group_session_id',
    'assigned_unit_id',
    'booking_id',
    'participant_name',
    'contact',
    'queue_number',
    'rotation_order',
    'games_played',
    'is_paused',
    'consecutive_wins',
    'skill_level',
    'status',
    'payment_status',
    'payment_method',
    'amount_paid',
    'paid_at',
])]
class GroupSessionRegistration extends Model
{
    /** @use HasFactory<GroupSessionRegistrationFactory> */
    use HasFactory;

    public const SKILL_LEVELS = [
        'all_levels' => 'All Levels',
        'beginner' => 'Beginner',
        'intermediate' => 'Intermediate',
        'advanced' => 'Advanced',
    ];

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PENDING = 'pending_verification';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_WAIVED = 'waived';

    protected function casts(): array
    {
        return [
            'assigned_unit_id' => 'integer',
            'queue_number' => 'integer',
            'rotation_order' => 'integer',
            'games_played' => 'integer',
            'is_paused' => 'boolean',
            'consecutive_wins' => 'integer',
            'amount_paid' => 'float',
            'paid_at' => 'datetime',
            'status' => RegistrationStatus::class,
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GroupSession::class, 'group_session_id');
    }

    public function assignedUnit(): BelongsTo
    {
        return $this->belongsTo(BookableUnit::class, 'assigned_unit_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function isPaid(): bool
    {
        return in_array($this->payment_status, [self::PAYMENT_PAID, self::PAYMENT_WAIVED], true);
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PAID => 'Paid',
            self::PAYMENT_PENDING => 'Pending QR',
            self::PAYMENT_WAIVED => 'Free',
            default => 'Pay at Court',
        };
    }

    public function skillLabel(): string
    {
        $key = $this->skill_level ?? 'all_levels';

        return self::SKILL_LEVELS[$key] ?? 'All Levels';
    }
}
