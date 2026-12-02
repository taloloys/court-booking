<?php

namespace App\Models;

use App\Enums\OpenPlayStatus;
use Database\Factories\OpenPlaySessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'venue_id',
    'court_id',
    'session_date',
    'start_time',
    'end_time',
    'max_players',
    'status',
])]
class OpenPlaySession extends Model
{
    /** @use HasFactory<OpenPlaySessionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'max_players' => 'integer',
            'status' => OpenPlayStatus::class,
        ];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(OpenPlayRegistration::class, 'session_id')->orderBy('queue_number');
    }
}
