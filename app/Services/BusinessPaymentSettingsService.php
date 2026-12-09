<?php

namespace App\Services;

use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BusinessPaymentSettingsService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Toggle Auto-Confirm vs. Manual Verification mode for a business (Owner / Super Admin only).
     * Does not bulk-confirm already-pending holds when switching to Auto-Confirm.
     */
    public function setAutoConfirm(User $actor, Business $business, bool $enabled): Business
    {
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        return DB::transaction(function () use ($actor, $business, $enabled): Business {
            $locked = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previous = (bool) $locked->auto_confirm_bookings;
            if ($previous === $enabled) {
                return $locked;
            }

            $locked->update([
                'auto_confirm_bookings' => $enabled,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'settings.auto_confirm_toggled',
                subject: "Business {$locked->name}",
                oldValues: ['auto_confirm_bookings' => $previous],
                newValues: ['auto_confirm_bookings' => $enabled],
            );

            return $locked->fresh();
        });
    }
}
