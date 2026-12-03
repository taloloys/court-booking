<?php

namespace App\Models;

use App\Enums\GroupSessionStatus;
use Database\Factories\GroupSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'business_id',
    'bookable_unit_id',
    'title',
    'slug',
    'session_date',
    'start_time',
    'end_time',
    'max_participants',
    'rate_per_participant',
    'status',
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
            'rate_per_participant' => 'float',
            'status' => GroupSessionStatus::class,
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

    public function registrations(): HasMany
    {
        return $this->hasMany(GroupSessionRegistration::class, 'group_session_id')->orderBy('queue_number');
    }
}
