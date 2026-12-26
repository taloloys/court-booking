<?php

namespace App\Models;

use App\Enums\GroupSessionStatus;
use Carbon\CarbonImmutable;
use Database\Factories\GroupSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'business_id',
    'bookable_unit_id',
    'block_booking_id',
    'title',
    'description',
    'slug',
    'session_date',
    'start_time',
    'end_time',
    'max_participants',
    'batch_size',
    'skill_tier',
    'rotation_mode',
    'rate_per_participant',
    'allow_pay_at_court',
    'status',
    'current_round_started_at',
])]
class GroupSession extends Model
{
    /** @use HasFactory<GroupSessionFactory> */
    use HasFactory;

    public const SKILL_TIERS = [
        'all_levels' => 'All Levels',
        'beginner' => 'Beginner (2.0 – 3.0)',
        'intermediate' => 'Intermediate (3.5+)',
        'advanced' => 'Advanced (4.0+)',
    ];

    public const ROTATION_MODES = [
        'paddle_stack' => 'Paddle Stack (FIFO)',
        'four_on_four_off' => '4-On / 4-Off',
        'winners_stay' => 'Winners Stay (Max 2)',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'max_participants' => 'integer',
            'batch_size' => 'integer',
            'rate_per_participant' => 'float',
            'allow_pay_at_court' => 'boolean',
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

    public function bookableUnits(): BelongsToMany
    {
        return $this->belongsToMany(BookableUnit::class, 'group_session_units')
            ->withTimestamps()
            ->orderBy('bookable_units.name');
    }

    /**
     * @return Collection<int, BookableUnit>
     */
    public function resolvedUnits(): Collection
    {
        $units = $this->relationLoaded('bookableUnits')
            ? $this->bookableUnits
            : $this->bookableUnits()->get();

        if ($units->isNotEmpty()) {
            return $units;
        }

        $primary = $this->relationLoaded('bookableUnit')
            ? $this->bookableUnit
            : $this->bookableUnit()->first();

        return $primary !== null ? collect([$primary]) : collect();
    }

    public function courtSummaryLabel(): string
    {
        $names = $this->resolvedUnits()->pluck('name')->filter()->values()->all();

        return $names !== [] ? implode(', ', $names) : ($this->bookableUnit?->name ?? 'Court');
    }

    public function activeCourtCount(): int
    {
        return max(1, $this->resolvedUnits()->count());
    }

    public function totalActiveCapacity(): int
    {
        return max(2, (int) $this->batch_size) * $this->activeCourtCount();
    }

    public function skillTierLabel(): string
    {
        return self::SKILL_TIERS[$this->skill_tier ?? 'all_levels'] ?? 'All Levels';
    }

    public function rotationModeLabel(): string
    {
        return self::ROTATION_MODES[$this->rotation_mode ?? 'paddle_stack'] ?? 'Paddle Stack (FIFO)';
    }

    public function supportsOnlinePayment(): bool
    {
        return (float) $this->rate_per_participant > 0.0
            && $this->business !== null
            && $this->business->hasOnlinePaymentConfigured();
    }

    public function allowsPayAtCourt(): bool
    {
        if ((float) $this->rate_per_participant <= 0.0) {
            return true;
        }

        if (! $this->supportsOnlinePayment()) {
            return true;
        }

        return (bool) ($this->allow_pay_at_court ?? true);
    }

    public function blockBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'block_booking_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(GroupSessionRegistration::class, 'group_session_id')->orderBy('queue_number');
    }

    public function resolvedEndAt(): ?CarbonImmutable
    {
        if ($this->session_date === null || ! $this->end_time) {
            return null;
        }

        $normalizedEnd = BookingSlot::normalizeTime((string) $this->end_time);
        $date = CarbonImmutable::parse($this->session_date->toDateString(), 'Asia/Manila')->startOfDay();

        if ($normalizedEnd === '00:00:00') {
            return $date->addDay();
        }

        return CarbonImmutable::parse($date->toDateString().' '.$normalizedEnd, 'Asia/Manila');
    }

    public function isLiveOrOpen(): bool
    {
        return in_array($this->status, [
            GroupSessionStatus::Open,
            GroupSessionStatus::Full,
            GroupSessionStatus::InProgress,
        ], true);
    }

    public function isAcceptingRegistrations(): bool
    {
        if (! $this->isLiveOrOpen()) {
            return false;
        }

        $sessionEnd = $this->resolvedEndAt();
        if ($sessionEnd !== null && $sessionEnd->lessThanOrEqualTo(CarbonImmutable::now('Asia/Manila'))) {
            return false;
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
