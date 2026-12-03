<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        ?User $user,
        Business|int|null $business,
        string $action,
        string $subject,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        $businessId = $business instanceof Business ? $business->id : $business;

        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'business_id' => $businessId,
            'action' => $action,
            'subject' => $subject,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
