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
    'status',
])]
class GroupSessionRegistration extends Model
{
    /** @use HasFactory<GroupSessionRegistrationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'queue_number' => 'integer',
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
}
