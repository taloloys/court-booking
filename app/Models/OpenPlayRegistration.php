<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Database\Factories\OpenPlayRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'session_id',
    'booking_id',
    'player_name',
    'contact',
    'queue_number',
    'status',
])]
class OpenPlayRegistration extends Model
{
    /** @use HasFactory<OpenPlayRegistrationFactory> */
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
        return $this->belongsTo(OpenPlaySession::class, 'session_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
