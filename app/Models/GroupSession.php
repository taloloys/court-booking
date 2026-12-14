<?php

namespace App\Models;

use App\Enums\GroupSessionStatus;
use Carbon\CarbonImmutable;
use Database\Factories\GroupSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_id',
    'bookable_unit_id',
    'block_booking_id',
    'title',
    'slug',
    'session_date',
    'start_time',
    'end_time',
    'max_participants',
    'batch_size',
    'rate_per_participant',
    'status',
    'current_round_started_at',
])]
class GroupSession extends Model
{
    /** @use HasFactory<GroupSessionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'max_participants' => 'integer',
            'batch_size' => 'integer',
            'rate_per_participant' => 'float',
            'status' => GroupSessionStatus::class,
            'current_round_started_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function bookableUnit(): BelongsTo
    {
        return $this->belongsTo(BookableUnit::class);
    }

    public function blockBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'block_booking_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(GroupSessionRegistration::class, 'group_session_id')->orderBy('queue_number');
    }

    public function isAcceptingRegistrations(): bool
    {
        if (! in_array($this->status, [
            GroupSessionStatus::Open,
            GroupSessionStatus::Full,
            GroupSessionStatus::InProgress,
        ], true)) {
            return false;
        }

        if ($this->session_date !== null && $this->end_time) {
            $sessionEnd = CarbonImmutable::parse($this->session_date->toDateString().' '.$this->end_time, 'Asia/Manila');
            if ($sessionEnd->lessThanOrEqualTo(CarbonImmutable::now('Asia/Manila'))) {
                return false;
            }
        }

        return true;
    }

    public function formattedTimeWindow(): string
    {
        $start = CarbonImmutable::parse($this->start_time)->format('h:i A');
        $end = CarbonImmutable::parse($this->end_time)->format('h:i A');

        return "{$start} – {$end}";
    }

    public function formattedDate(): string
    {
        return $this->session_date?->format('D, M j, Y') ?? '';
    }

    public function formattedRate(): string
    {
        return $this->rate_per_participant > 0
            ? '₱'.number_format((float) $this->rate_per_participant, 0).'/player'
            : 'Free';
    }
}
