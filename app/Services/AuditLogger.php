<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Venue;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        ?User $user,
        Venue|int|null $venue,
        string $action,
        string $subject,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        $venueId = $venue instanceof Venue ? $venue->id : $venue;

        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'venue_id' => $venueId,
            'action' => $action,
            'subject' => $subject,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
