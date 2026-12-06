<?php

namespace App\Services;

use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SubscriptionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Record a ₱700/month SaaS payment and extend subscription access by $days (default 30).
     */
    public function recordPaymentAndExtend(
        User $actor,
        Business $business,
        int $days = 30,
        ?string $paymentReference = null,
        ?string $paymentChannel = null,
    ): Business {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can record SaaS subscription payments.');
        }

        $cleanReference = $paymentReference !== null && trim($paymentReference) !== '' ? trim($paymentReference) : null;
        $cleanChannel = $paymentChannel !== null && trim($paymentChannel) !== '' ? trim($paymentChannel) : null;

        return DB::transaction(function () use ($actor, $business, $days, $cleanReference, $cleanChannel): Business {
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

            $computedAmount = round(($days / 30) * 700, 2);
            SubscriptionPayment::query()->create([
                'business_id' => $locked->id,
                'submitted_by_user_id' => $actor->id,
                'reviewed_by_user_id' => $actor->id,
                'amount' => $computedAmount,
                'days_extended' => $days,
                'payment_channel' => $cleanChannel ?? 'GCash',
                'reference_number' => $cleanReference,
                'status' => SubscriptionPaymentStatus::Approved,
                'notes' => 'Recorded directly by Super Admin',
                'paid_at' => now(),
                'reviewed_at' => now(),
            ]);

            $subjectSuffix = array_filter([
                "+{$days} days",
                $cleanChannel,
                $cleanReference ? "Ref {$cleanReference}" : null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'subscription.payment_recorded',
                subject: "{$locked->name} (".implode(' · ', $subjectSuffix).')',
                oldValues: $oldValues,
                newValues: array_filter([
                    'subscription_status' => SubscriptionStatus::Active->value,
                    'subscription_ends_at' => $newEnd->toIso8601String(),
                    'is_manually_suspended' => false,
                    'amount' => $computedAmount,
                    'days_added' => $days,
                    'payment_channel' => $cleanChannel,
                    'payment_reference' => $cleanReference,
                ], static fn ($value): bool => $value !== null),
            );

            return $locked->fresh();
        });
    }

    /**
     * Business Owner submits a SaaS subscription payment proof (GCash/GoTyme/MariBank) into the Super Admin approval queue.
     */
    public function submitOwnerPaymentProof(
        User $actor,
        Business $business,
        string $paymentChannel,
        string $referenceNumber,
        int $months = 1,
        ?string $proofPath = null,
        ?string $notes = null,
    ): SubscriptionPayment {
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $business->id);

        $allowedChannels = ['GCash', 'GoTyme', 'MariBank', 'Cash'];
        $cleanChannel = in_array(trim($paymentChannel), $allowedChannels, true)
            ? trim($paymentChannel)
            : 'GCash';

        $cleanReference = strtoupper(trim($referenceNumber));
        if ($cleanReference === '') {
            throw new InvalidArgumentException('Enter your transfer reference number.');
        }

        $safeMonths = max(1, min(12, $months));
        $daysExtended = $safeMonths * 30;
        $amount = round($safeMonths * 700.0, 2);
        $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        return DB::transaction(function () use (
            $actor,
            $business,
            $cleanChannel,
            $cleanReference,
            $daysExtended,
            $amount,
            $proofPath,
            $cleanNotes,
        ): SubscriptionPayment {
            $lockedBusiness = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $duplicateExists = SubscriptionPayment::query()
                ->where('business_id', $lockedBusiness->id)
                ->where('reference_number', $cleanReference)
                ->whereIn('status', [
                    SubscriptionPaymentStatus::Pending->value,
                    SubscriptionPaymentStatus::Approved->value,
                ])
                ->exists();

            if ($duplicateExists) {
                throw new InvalidArgumentException("Reference number {$cleanReference} has already been submitted for {$lockedBusiness->name}.");
            }

            $payment = SubscriptionPayment::query()->create([
                'business_id' => $lockedBusiness->id,
                'submitted_by_user_id' => $actor->id,
                'reviewed_by_user_id' => null,
                'amount' => $amount,
                'days_extended' => $daysExtended,
                'payment_channel' => $cleanChannel,
                'reference_number' => $cleanReference,
                'proof_path' => $proofPath,
                'status' => SubscriptionPaymentStatus::Pending,
                'notes' => $cleanNotes ?? "Owner renewal proof ({$daysExtended} days)",
                'paid_at' => now(),
                'reviewed_at' => null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $lockedBusiness,
                action: 'subscription.proof_submitted',
                subject: "{$lockedBusiness->name} ({$payment->formattedAmount()} · {$cleanChannel})",
                newValues: [
                    'payment_id' => $payment->id,
                    'amount' => $amount,
                    'days_extended' => $daysExtended,
                    'payment_channel' => $cleanChannel,
                    'reference_number' => $cleanReference,
                    'has_proof_image' => $proofPath !== null,
                ],
            );

            return $payment->fresh(['business', 'submittedBy']);
        });
    }

    /**
     * Approve a pending owner-submitted SaaS subscription payment and extend business access.
     */
    public function approveSubscriptionPayment(User $actor, SubscriptionPayment $payment): SubscriptionPayment
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can approve SaaS subscription payments.');
        }

        return DB::transaction(function () use ($actor, $payment): SubscriptionPayment {
            $lockedPayment = SubscriptionPayment::query()
                ->with('business')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== SubscriptionPaymentStatus::Pending) {
                throw new InvalidArgumentException('Only pending subscription payments can be approved.');
            }

            $lockedBusiness = Business::query()
                ->whereKey($lockedPayment->business_id)
                ->lockForUpdate()
                ->firstOrFail();

            $baseDate = ($lockedBusiness->subscription_ends_at !== null && $lockedBusiness->subscription_ends_at->isFuture())
                ? $lockedBusiness->subscription_ends_at
                : now();

            $newEnd = $baseDate->copy()->addDays($lockedPayment->days_extended);

            $lockedBusiness->update([
                'subscription_status' => SubscriptionStatus::Active,
                'subscription_ends_at' => $newEnd,
                'is_manually_suspended' => false,
                'suspension_reason' => null,
            ]);

            $lockedPayment->update([
                'status' => SubscriptionPaymentStatus::Approved,
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
                'paid_at' => $lockedPayment->paid_at ?? now(),
                'rejection_reason' => null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $lockedBusiness,
                action: 'subscription.payment_approved',
                subject: "{$lockedBusiness->name} ({$lockedPayment->formattedAmount()} · {$lockedPayment->payment_channel})",
                oldValues: ['payment_status' => SubscriptionPaymentStatus::Pending->value],
                newValues: [
                    'payment_id' => $lockedPayment->id,
                    'payment_status' => SubscriptionPaymentStatus::Approved->value,
                    'amount' => $lockedPayment->amount,
                    'days_extended' => $lockedPayment->days_extended,
                    'reference_number' => $lockedPayment->reference_number,
                    'subscription_ends_at' => $newEnd->toIso8601String(),
                ],
            );

            return $lockedPayment->fresh(['business', 'reviewedBy']);
        });
    }

    /**
     * Reject a pending owner-submitted SaaS subscription payment with a reason.
     */
    public function rejectSubscriptionPayment(User $actor, SubscriptionPayment $payment, string $reason): SubscriptionPayment
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can reject SaaS subscription payments.');
        }

        $cleanReason = trim($reason) !== '' ? trim($reason) : 'Payment reference could not be verified.';

        return DB::transaction(function () use ($actor, $payment, $cleanReason): SubscriptionPayment {
            $lockedPayment = SubscriptionPayment::query()
                ->with('business')
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== SubscriptionPaymentStatus::Pending) {
                throw new InvalidArgumentException('Only pending subscription payments can be rejected.');
            }

            $lockedPayment->update([
                'status' => SubscriptionPaymentStatus::Rejected,
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
                'rejection_reason' => $cleanReason,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $lockedPayment->business,
                action: 'subscription.payment_rejected',
                subject: "{$lockedPayment->business?->name} ({$lockedPayment->formattedAmount()} · {$lockedPayment->payment_channel})",
                oldValues: ['payment_status' => SubscriptionPaymentStatus::Pending->value],
                newValues: [
                    'payment_id' => $lockedPayment->id,
                    'payment_status' => SubscriptionPaymentStatus::Rejected->value,
                    'rejection_reason' => $cleanReason,
                ],
            );

            return $lockedPayment->fresh(['business', 'reviewedBy']);
        });
    }

    /**
     * Extend a business's free trial window by the given number of days.
     */
    public function extendTrial(User $actor, Business $business, int $days = 14): Business
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Only Super Admins can extend trial access.');
        }

        return DB::transaction(function () use ($actor, $business, $days): Business {
            $locked = Business::query()->whereKey($business->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'subscription_status' => $locked->subscription_status->value,
                'trial_ends_at' => $locked->trial_ends_at?->toIso8601String(),
                'is_manually_suspended' => $locked->is_manually_suspended,
            ];

            $baseDate = ($locked->trial_ends_at !== null && $locked->trial_ends_at->isFuture())
                ? $locked->trial_ends_at
                : now();

            $newTrialEnd = $baseDate->copy()->addDays($days);

            $locked->update([
                'subscription_status' => SubscriptionStatus::Trial,
                'trial_ends_at' => $newTrialEnd,
                'is_manually_suspended' => false,
                'suspension_reason' => null,
            ]);

            $this->auditLogger->log(
                user: $actor,
                business: $locked,
                action: 'subscription.trial_extended',
                subject: "{$locked->name} (+{$days}d trial)",
                oldValues: $oldValues,
                newValues: [
                    'subscription_status' => SubscriptionStatus::Trial->value,
                    'trial_ends_at' => $newTrialEnd->toIso8601String(),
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
