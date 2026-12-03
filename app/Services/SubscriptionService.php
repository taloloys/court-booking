<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Record a ₱700/month SaaS payment and extend subscription access by $days (default 30).
     */
    public function recordPaymentAndExtend(User $actor, Business $business, int $days = 30): Business
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can record SaaS subscription payments.');
        }

        return DB::transaction(function () use ($actor, $business, $days): Business {
            $locked = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'subscription_status' => $locked->subscription_status->value,
                'subscription_ends_at' => $locked->subscription_ends_at?->toIso8601String(),
                'is_manually_suspended' => $locked->is_manually_suspended,
            ];

            $baseDate = ($locked->subscription_ends_at !== null && $locked->subscription_ends_at->isFuture())
                ? $locked->subscription_ends_at
                : now();

            $newEnd = $baseDate->copy()->addDays($days);

            $locked->update([
                'subscription_status' => SubscriptionStatus::Active,
                'subscription_ends_at' => $newEnd,
                'is_manually_suspended' => false,
                'suspension_reason' => null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'subscription.payment_recorded',
                subject: "{$locked->name} (+{$days} days)",
                oldValues: $oldValues,
                newValues: [
                    'subscription_status' => SubscriptionStatus::Active->value,
                    'subscription_ends_at' => $newEnd->toIso8601String(),
                    'is_manually_suspended' => false,
                ],
            );

            return $locked->fresh();
        });
    }

    /**
     * Manually suspend a business's SaaS access while preserving all data.
     */
    public function manuallySuspend(User $actor, Business $business, string $reason): Business
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can manually suspend business access.');
        }

        $cleanReason = trim($reason) !== '' ? trim($reason) : 'Manually suspended by Super Admin.';

        return DB::transaction(function () use ($actor, $business, $cleanReason): Business {
            $locked = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'subscription_status' => $locked->subscription_status->value,
                'is_manually_suspended' => $locked->is_manually_suspended,
                'suspension_reason' => $locked->suspension_reason,
            ];

            $locked->update([
                'subscription_status' => SubscriptionStatus::Suspended,
                'is_manually_suspended' => true,
                'suspension_reason' => $cleanReason,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'subscription.manually_suspended',
                subject: $locked->name,
                oldValues: $oldValues,
                newValues: [
                    'subscription_status' => SubscriptionStatus::Suspended->value,
                    'is_manually_suspended' => true,
                    'suspension_reason' => $cleanReason,
                ],
            );

            return $locked->fresh();
        });
    }

    /**
     * Reactivate a suspended business (restores Active or Trial if trial still valid, or extends 30 days).
     */
    public function reactivate(User $actor, Business $business): Business
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can reactivate business access.');
        }

        return DB::transaction(function () use ($actor, $business): Business {
            $locked = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'subscription_status' => $locked->subscription_status->value,
                'is_manually_suspended' => $locked->is_manually_suspended,
                'suspension_reason' => $locked->suspension_reason,
            ];

            $newStatus = SubscriptionStatus::Active;
            $subscriptionEndsAt = $locked->subscription_ends_at;

            if ($locked->trial_ends_at !== null && $locked->trial_ends_at->isFuture() && ($subscriptionEndsAt === null || $subscriptionEndsAt->isPast())) {
                $newStatus = SubscriptionStatus::Trial;
            } elseif ($subscriptionEndsAt === null || $subscriptionEndsAt->isPast()) {
                $subscriptionEndsAt = now()->addDays(30);
            }

            $locked->update([
                'subscription_status' => $newStatus,
                'subscription_ends_at' => $subscriptionEndsAt,
                'is_manually_suspended' => false,
                'suspension_reason' => null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'subscription.reactivated',
                subject: $locked->name,
                oldValues: $oldValues,
                newValues: [
                    'subscription_status' => $newStatus->value,
                    'subscription_ends_at' => $subscriptionEndsAt?->toIso8601String(),
                    'is_manually_suspended' => false,
                ],
            );

            return $locked->fresh();
        });
    }

    /**
     * Automatically suspend businesses whose trial or paid subscription window has expired.
     */
    public function expireOverdueSubscriptions(): int
    {
        $expiredBusinesses = Business::query()->subscriptionExpired()->get();
        $suspendedCount = 0;

        foreach ($expiredBusinesses as $business) {
            DB::transaction(function () use ($business, &$suspendedCount): void {
                $locked = Business::query()->whereKey($business->id)->lockForUpdate()->first();
                if ($locked === null || $locked->is_manually_suspended) {
                    return;
                }

                $previousStatus = $locked->subscription_status;
                $reason = $previousStatus === SubscriptionStatus::Trial
                    ? '30-day free trial expired. Renew ₱700/mo to restore owner portal access.'
                    : 'Monthly SaaS subscription expired. Renew ₱700/mo to restore owner portal access.';

                $locked->update([
                    'subscription_status' => SubscriptionStatus::Suspended,
                    'suspension_reason' => $reason,
                ]);

                $this->auditLogger->log(
                    user: null,
                    business: $locked,
                    action: 'subscription.auto_suspended',
                    subject: $locked->name,
                    oldValues: ['subscription_status' => $previousStatus->value],
                    newValues: [
                        'subscription_status' => SubscriptionStatus::Suspended->value,
                        'suspension_reason' => $reason,
                    ],
                );

                $suspendedCount++;
            });
        }

        return $suspendedCount;
    }
}
