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
    'booking_id',
    'participant_name',
    'contact',
    'queue_number',
    'rotation_order',
    'games_played',
    'skill_level',
    'status',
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

    protected function casts(): array
    {
        return [
            'queue_number' => 'integer',
            'rotation_order' => 'integer',
            'games_played' => 'integer',
            'status' => RegistrationStatus::class,
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GroupSession::class, 'group_session_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function skillLabel(): string
    {
        $key = $this->skill_level ?? 'all_levels';

        return self::SKILL_LEVELS[$key] ?? 'All Levels';
    }
}
