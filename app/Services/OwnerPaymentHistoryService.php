<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\SubscriptionPaymentStatus;
use App\Models\Booking;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class OwnerPaymentHistoryService
{
    public function __construct(
        private readonly OwnerReportService $reportService,
    ) {}

    /**
     * @return array{start: ?CarbonImmutable, end: ?CarbonImmutable, label: string, preset: string}
     */
    public function resolveDateRange(string $preset, ?string $customFrom = null, ?string $customTo = null): array
    {
        return $this->reportService->resolveDateRange($preset, $customFrom, $customTo);
    }

    /**
     * Summary KPIs for customer e-wallet booking payments within the selected range.
     *
     * @param  array{start: ?CarbonImmutable, end: ?CarbonImmutable, label: string, preset: string}  $range
     * @return array<string, int|float>
     */
    public function bookingSummary(Business $business, array $range): array
    {
        $base = $this->baseBookingPaymentsQuery($business, $range);

        $verifiedCollected = (clone $base)
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
            ->where(function (Builder $q): void {
                $q->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
            })
            ->sum('total_amount');

        $pendingCount = (clone $base)
            ->where('status', BookingStatus::PendingVerification->value)
            ->count();

        $autoConfirmedCount = (clone $base)
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
            ->whereNotNull('payment_verified_at')
            ->whereNull('payment_verified_by_user_id')
            ->whereNull('payment_denied_at')
            ->where(function (Builder $q): void {
                $q->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
            })
            ->count();

        $manuallyVerifiedCount = (clone $base)
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
            ->whereNotNull('payment_verified_by_user_id')
            ->whereNull('payment_denied_at')
            ->where(function (Builder $q): void {
                $q->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
            })
            ->count();

        $deniedCount = (clone $base)
            ->whereNotNull('payment_denied_at')
            ->count();

        $expiredCount = (clone $base)
            ->where('status', BookingStatus::Expired->value)
            ->count();

        $refundedCount = (clone $base)
            ->where('refund_status', RefundStatus::Approved->value)
            ->count();

        return [
            'verified_collected' => (float) $verifiedCollected,
            'pending_count' => $pendingCount,
            'auto_confirmed_count' => $autoConfirmedCount,
            'manually_verified_count' => $manuallyVerifiedCount,
            'denied_count' => $deniedCount,
            'expired_count' => $expiredCount,
            'refunded_count' => $refundedCount,
        ];
    }

    /**
     * Paginated customer e-wallet payment ledger for a single business.
     *
     * @param  array{from: ?CarbonImmutable, to: ?CarbonImmutable, label: string, preset: string}  $range
     * @param  array{search?: string, method?: string, status?: string}  $filters
     */
    public function bookingPayments(
        Business $business,
        array $range,
        array $filters = [],
        int $perPage = 15,
    ): LengthAwarePaginator {
        $query = $this->baseBookingPaymentsQuery($business, $range)
            ->with(['slots.bookableUnit', 'paymentVerifiedBy', 'paymentDeniedBy']);

        $method = (string) ($filters['method'] ?? 'all');
        if (in_array($method, PaymentMethod::publicOnlineValues(), true)) {
            $query->where('payment_method', $method);
        }

        $status = (string) ($filters['status'] ?? 'all');
        match ($status) {
            'pending_verification' => $query->where('status', BookingStatus::PendingVerification->value),
            'auto_confirmed' => $query
                ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
                ->whereNotNull('payment_verified_at')
                ->whereNull('payment_verified_by_user_id')
                ->whereNull('payment_denied_at')
                ->where(function (Builder $q): void {
                    $q->whereNull('refund_status')
                        ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
                }),
            'manually_verified' => $query
                ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
                ->whereNotNull('payment_verified_by_user_id')
                ->whereNull('payment_denied_at')
                ->where(function (Builder $q): void {
                    $q->whereNull('refund_status')
                        ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
                }),
            'denied' => $query->whereNotNull('payment_denied_at'),
            'expired' => $query->where('status', BookingStatus::Expired->value),
            'refunded' => $query->where('refund_status', RefundStatus::Approved->value),
            default => null,
        };

        $search = mb_substr(trim((string) ($filters['search'] ?? '')), 0, 80);
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('booking_code', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'bookingsPage');
    }

    /**
     * Summary KPIs for the owner's platform SaaS subscription payments.
     *
     * @return array<string, int|float>
     */
    public function subscriptionSummary(Business $business): array
    {
        $base = SubscriptionPayment::query()->where('business_id', $business->id);

        return [
            'approved_total' => (float) (clone $base)
                ->where('status', SubscriptionPaymentStatus::Approved->value)
                ->sum('amount'),
            'pending_count' => (clone $base)
                ->where('status', SubscriptionPaymentStatus::Pending->value)
                ->count(),
            'approved_count' => (clone $base)
                ->where('status', SubscriptionPaymentStatus::Approved->value)
                ->count(),
            'rejected_count' => (clone $base)
                ->where('status', SubscriptionPaymentStatus::Rejected->value)
                ->count(),
        ];
    }

    /**
     * Paginated platform SaaS subscription payment history for a single business.
     */
    public function subscriptionPayments(Business $business, int $perPage = 12): LengthAwarePaginator
    {
        return SubscriptionPayment::query()
            ->with(['submittedBy', 'reviewedBy'])
            ->where('business_id', $business->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'subsPage');
    }

    /**
     * @param  array{start: ?CarbonImmutable, end: ?CarbonImmutable, label: string, preset: string}  $range
     */
    private function baseBookingPaymentsQuery(Business $business, array $range): Builder
    {
        $query = Booking::query()
            ->where('business_id', $business->id)
            ->where('booking_type', BookingType::Standard->value)
            ->whereIn('payment_method', PaymentMethod::publicOnlineValues());

        if ($range['start'] !== null && $range['end'] !== null) {
            $query->whereBetween('created_at', [
                $range['start']->startOfDay()->timezone(config('app.timezone', 'Asia/Manila')),
                $range['end']->endOfDay()->timezone(config('app.timezone', 'Asia/Manila')),
            ]);
        }

        return $query;
    }
}
