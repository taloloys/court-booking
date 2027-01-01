<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AdminReportService
{
    public const MONTHLY_PLAN_RATE = 700.0;

    public static function monthlyPlanRate(): float
    {
        $configured = (float) config('billing.monthly_rate', self::MONTHLY_PLAN_RATE);

        return $configured > 0 ? $configured : self::MONTHLY_PLAN_RATE;
    }

    /**
     * Ordered list of platform SaaS payment channels derived from config('billing.channels') plus Cash.
     *
     * @return array<int, string>
     */
    public static function paymentChannels(): array
    {
        $configured = config('billing.channels', ['GCash', 'GoTyme', 'MariBank']);
        $raw = is_array($configured) ? [...$configured, 'Cash'] : ['GCash', 'GoTyme', 'MariBank', 'Cash'];

        $channels = [];
        $seen = [];
        foreach ($raw as $channel) {
            $clean = trim((string) $channel);
            $key = mb_strtolower($clean);
            if ($clean !== '' && ! isset($seen[$key])) {
                $seen[$key] = true;
                $channels[] = $clean;
            }
        }

        return $channels !== [] ? $channels : ['GCash', 'GoTyme', 'MariBank', 'Cash'];
    }

    /**
     * Resolve a timezone-aware (Asia/Manila) date window for Super Admin reports.
     *
     * @return array{preset: string, label: string, start: ?CarbonImmutable, end: ?CarbonImmutable}
     */
    public function resolveDateRange(string $preset, ?string $customFrom = null, ?string $customTo = null): array
    {
        $now = CarbonImmutable::now('Asia/Manila');

        return match ($preset) {
            'today' => [
                'preset' => 'today',
                'label' => 'Today · '.$now->format('M j, Y'),
                'start' => $now->startOfDay(),
                'end' => $now->endOfDay(),
            ],
            'week' => [
                'preset' => 'week',
                'label' => 'This Week · '.$now->startOfWeek()->format('M j').' – '.$now->endOfWeek()->format('M j, Y'),
                'start' => $now->startOfWeek(),
                'end' => $now->endOfWeek(),
            ],
            'month' => [
                'preset' => 'month',
                'label' => $now->format('F Y'),
                'start' => $now->startOfMonth(),
                'end' => $now->endOfMonth(),
            ],
            'last_30_days' => [
                'preset' => 'last_30_days',
                'label' => 'Last 30 Days',
                'start' => $now->subDays(29)->startOfDay(),
                'end' => $now->endOfDay(),
            ],
            'custom' => $this->resolveCustomRange($customFrom, $customTo, $now),
            default => [
                'preset' => 'all_time',
                'label' => 'All Time',
                'start' => null,
                'end' => null,
            ],
        };
    }

    /**
     * Build comprehensive SaaS financial, receivables/at-risk revenue, customer GMV & refund breakdown,
     * payment channel reconciliation, 7-day pulse, and per-business CRM financial reports.
     *
     * @return array<string, mixed>
     */
    public function buildReport(
        string $preset = 'month',
        ?string $customFrom = null,
        ?string $customTo = null,
        ?int $businessId = null,
    ): array {
        $range = $this->resolveDateRange($preset, $customFrom, $customTo);

        $businessesQuery = Business::query()
            ->with([
                'businessCategory',
                'owners' => fn ($q) => $q->orderBy('name'),
            ])
            ->withCount(['activeUnits', 'bookableUnits'])
            ->orderBy('name');

        if ($businessId !== null) {
            $businessesQuery->whereKey($businessId);
        }

        $businesses = $businessesQuery->get();

        // SaaS Subscription Payments in selected range
        $paymentsQuery = SubscriptionPayment::query()->with(['business', 'reviewedBy']);
        if ($businessId !== null) {
            $paymentsQuery->where('business_id', $businessId);
        }
        if ($range['start'] !== null && $range['end'] !== null) {
            $appTimezone = config('app.timezone', 'Asia/Manila');
            $startLocal = $range['start']->timezone($appTimezone);
            $endLocal = $range['end']->timezone($appTimezone);
            $paymentsQuery->where(function ($q) use ($startLocal, $endLocal): void {
                $q->whereBetween('paid_at', [$startLocal, $endLocal])
                    ->orWhere(fn ($sub) => $sub->whereNull('paid_at')->whereBetween('created_at', [$startLocal, $endLocal]));
            });
        }
        $periodPayments = $paymentsQuery->get();

        // Lifetime approved SaaS payments per business (and global total for filtered scope)
        $lifetimeQuery = SubscriptionPayment::query()
            ->where('status', SubscriptionPaymentStatus::Approved->value);
        if ($businessId !== null) {
            $lifetimeQuery->where('business_id', $businessId);
        }
        $lifetimePaidByBusiness = $lifetimeQuery
            ->selectRaw('business_id, SUM(amount) as total_paid, COUNT(*) as payment_count')
            ->groupBy('business_id')
            ->get()
            ->keyBy('business_id');

        $lifetimeTotalCollected = (float) $lifetimePaidByBusiness->sum('total_paid');
        $lifetimeApprovedCount = (int) $lifetimePaidByBusiness->sum('payment_count');

        // Global pending SaaS payments across selected scope (regardless of period so nothing slips through)
        $allPendingQuery = SubscriptionPayment::query()
            ->where('status', SubscriptionPaymentStatus::Pending->value);
        if ($businessId !== null) {
            $allPendingQuery->where('business_id', $businessId);
        }
        $allPendingPayments = $allPendingQuery->get();
        $pendingByBusiness = $allPendingPayments->groupBy('business_id');

        $approvedPayments = $periodPayments->where('status', SubscriptionPaymentStatus::Approved);
        $pendingPayments = $periodPayments->where('status', SubscriptionPaymentStatus::Pending);
        $rejectedPayments = $periodPayments->where('status', SubscriptionPaymentStatus::Rejected);

        $collectedRevenue = (float) $approvedPayments->sum('amount');
        $pendingAmount = (float) $allPendingPayments->sum('amount');
        $periodPendingAmount = (float) $pendingPayments->sum('amount');
        $rejectedAmount = (float) $rejectedPayments->sum('amount');

        // SaaS Subscription Cohort & Receivable Financials
        $paidBusinesses = $businesses->filter(
            fn (Business $b) => ! $b->isSubscriptionSuspended() && ! $b->isInGracePeriod() && $b->subscription_status === SubscriptionStatus::Active
        );
        $trialBusinesses = $businesses->filter(
            fn (Business $b) => ! $b->isSubscriptionSuspended() && ! $b->isInGracePeriod() && $b->subscription_status === SubscriptionStatus::Trial
        );
        $pastDueBusinesses = $businesses->filter(fn (Business $b) => $b->isInGracePeriod());
        $suspendedBusinesses = $businesses->filter(fn (Business $b) => $b->isSubscriptionSuspended());
        $expiringSoonBusinesses = $businesses->filter(fn (Business $b) => $b->isExpiringSoon(7));

        $paidCount = $paidBusinesses->count();
        $trialCount = $trialBusinesses->count();
        $pastDueCount = $pastDueBusinesses->count();
        $suspendedCount = $suspendedBusinesses->count();
        $expiringSoonCount = $expiringSoonBusinesses->count();

        $planRate = self::monthlyPlanRate();
        $pendingBusinessIds = $allPendingPayments->pluck('business_id')->unique()->all();
        $expiringSoonUnsubmittedCount = $expiringSoonBusinesses
            ->reject(fn (Business $b): bool => in_array($b->id, $pendingBusinessIds, true))
            ->count();
        $pastDueUnsubmittedCount = $pastDueBusinesses
            ->reject(fn (Business $b): bool => in_array($b->id, $pendingBusinessIds, true))
            ->count();

        $activeMrr = $paidCount * $planRate;
        $projectedArr = $activeMrr * 12;
        $trialPipelineMrr = $trialCount * $planRate;
        $pastDueMrr = $pastDueCount * $planRate;
        $upcomingRenewalAmount = ($expiringSoonUnsubmittedCount + $pastDueUnsubmittedCount) * $planRate;
        $atRiskMrr = ($suspendedCount + $pastDueCount) * $planRate;

        // Channel breakdown (derived from config('billing.channels') + Cash) — approved + pending awaiting reconciliation
        $channels = self::paymentChannels();
        $channelBreakdown = [];
        foreach ($channels as $channel) {
            $approvedSubset = $approvedPayments->filter(
                fn (SubscriptionPayment $p) => strcasecmp($p->payment_channel, $channel) === 0
            );
            $pendingSubset = $allPendingPayments->filter(
                fn (SubscriptionPayment $p) => strcasecmp($p->payment_channel, $channel) === 0
            );
            $amount = (float) $approvedSubset->sum('amount');
            $channelBreakdown[] = [
                'channel' => $channel,
                'count' => $approvedSubset->count(),
                'amount' => $amount,
                'pending_count' => $pendingSubset->count(),
                'pending_amount' => (float) $pendingSubset->sum('amount'),
                'share' => $collectedRevenue > 0 ? round(($amount / $collectedRevenue) * 100) : 0,
            ];
        }

        // Platform-wide customer bookings in selected range (Direct-to-Owner GMV; excluding internal Open Play host blocks)
        $bookingsQuery = Booking::query()->excludingOpenPlayBlocks();
        if ($businessId !== null) {
            $bookingsQuery->where('business_id', $businessId);
        }
        if ($range['start'] !== null && $range['end'] !== null) {
            $appTimezone = config('app.timezone', 'Asia/Manila');
            $bookingsQuery->whereBetween('created_at', [
                $range['start']->timezone($appTimezone),
                $range['end']->timezone($appTimezone),
            ]);
        }
        /** @var Collection<int, Booking> $periodBookings */
        $periodBookings = $bookingsQuery->get();

        $verifiedBookings = $periodBookings->filter(
            fn (Booking $b): bool => $b->status->isSuccessful()
                && $b->refund_status !== RefundStatus::Approved
        );
        $pendingQrBookings = $periodBookings->where('status', BookingStatus::PendingVerification);
        $refundedBookings = $periodBookings->where('refund_status', RefundStatus::Approved);
        $pendingRefundBookings = $periodBookings->where('refund_status', RefundStatus::Requested);
        $lostBookings = $periodBookings->filter(
            fn (Booking $b): bool => in_array($b->status, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired], true)
                && $b->refund_status !== RefundStatus::Approved
        );

        $confirmedCount = $periodBookings->where('status', BookingStatus::Confirmed)->count();
        $checkedInCount = $periodBookings->filter(fn (Booking $b): bool => in_array($b->status, [BookingStatus::CheckedIn, BookingStatus::CheckedOut], true))->count();
        $pendingQrCount = $pendingQrBookings->count();
        $waitlistedCount = $periodBookings->where('status', BookingStatus::Waitlisted)->count();
        $walkInCount = $periodBookings->where('booking_type', BookingType::WalkIn)->count();
        $movedCount = $periodBookings->filter(fn (Booking $b): bool => (int) ($b->reschedule_count ?? 0) > 0)->count();
        $cancelledCount = $periodBookings->where('status', BookingStatus::Cancelled)->count();
        $noShowCount = $periodBookings->where('status', BookingStatus::NoShow)->count();
        $expiredCount = $periodBookings->where('status', BookingStatus::Expired)->count();

        $netCustomerVolume = (float) $verifiedBookings->sum('total_amount');
        $consumableOverageVolume = (float) $verifiedBookings
            ->filter(fn (Booking $b): bool => $b->consumable_settled_at !== null && (float) ($b->consumable_balance_due ?? 0) > 0)
            ->sum('consumable_balance_due');
        $pendingQrVolume = (float) $pendingQrBookings->sum('total_amount');
        $refundedAmount = (float) $refundedBookings->sum('total_amount');
        $pendingRefundAmount = (float) $pendingRefundBookings->sum('total_amount');
        $lostVolume = (float) $lostBookings->sum('total_amount');
        $grossCustomerVolume = $netCustomerVolume + $refundedAmount;

        // Customer Payment Method Breakdown (Direct-to-Owner verified bookings)
        $customerPaymentBreakdown = [];
        foreach (PaymentMethod::cases() as $method) {
            $subset = $verifiedBookings->where('payment_method', $method);
            $amount = (float) $subset->sum('total_amount');
            $customerPaymentBreakdown[] = [
                'method' => $method->label(),
                'short_label' => $method->shortLabel(),
                'count' => $subset->count(),
                'amount' => $amount,
                'share' => $netCustomerVolume > 0 ? round(($amount / $netCustomerVolume) * 100) : 0,
            ];
        }

        // 7-day daily booking & customer-volume pulse (Asia/Manila)
        $pulse = $this->buildSevenDayPulse($businessId);

        // Per-business CRM & financial performance rows
        $bookingsByBusiness = $periodBookings->groupBy('business_id');
        $approvedPaymentsByBusiness = $approvedPayments->groupBy('business_id');

        $businessRows = $businesses->map(function (Business $biz) use (
            $bookingsByBusiness,
            $approvedPaymentsByBusiness,
            $pendingByBusiness,
            $lifetimePaidByBusiness
        ): array {
            /** @var Collection<int, Booking> $bizBookings */
            $bizBookings = $bookingsByBusiness->get($biz->id, collect());
            /** @var Collection<int, SubscriptionPayment> $bizPayments */
            $bizPayments = $approvedPaymentsByBusiness->get($biz->id, collect());
            /** @var Collection<int, SubscriptionPayment> $bizPending */
            $bizPending = $pendingByBusiness->get($biz->id, collect());
            $lifetime = $lifetimePaidByBusiness->get($biz->id);
            $primaryOwner = $biz->owners->first();

            $bizVerified = $bizBookings->filter(
                fn (Booking $b): bool => $b->status->isSuccessful()
                    && $b->refund_status !== RefundStatus::Approved
            );
            $bizRefunded = $bizBookings->where('refund_status', RefundStatus::Approved);
            $bizPendingQr = $bizBookings->where('status', BookingStatus::PendingVerification);
            $expiryDate = $biz->renewalExpiryDate();

            return [
                'id' => $biz->id,
                'name' => $biz->name,
                'slug' => $biz->slug,
                'category' => $biz->categoryLabel(),
                'address' => $biz->address,
                'contact_phone' => $biz->contact_phone,
                'owner_name' => $primaryOwner?->name ?? 'Unassigned',
                'owner_email' => $primaryOwner?->email ?? '—',
                'onboarded_at' => $biz->created_at?->timezone('Asia/Manila')->format('M j, Y') ?? '—',
                'renewal_due_at' => $expiryDate?->timezone('Asia/Manila')->format('M j, Y') ?? '—',
                'is_expiring_soon' => $biz->isExpiringSoon(7),
                'subscription_badge' => $biz->subscriptionBadgeText(),
                'subscription_variant' => $biz->isSubscriptionSuspended()
                    ? 'suspended'
                    : ($biz->isInGracePeriod() ? 'waitlisted' : $biz->subscription_status->badgeVariant()),
                'active_units' => (int) $biz->active_units_count,
                'period_saas_paid' => (float) $bizPayments->sum('amount'),
                'pending_saas_amount' => (float) $bizPending->sum('amount'),
                'lifetime_saas_paid' => (float) ($lifetime->total_paid ?? 0),
                'total_bookings' => $bizBookings->count(),
                'successful_bookings' => $bizVerified->count(),
                'walk_in_bookings' => $bizBookings->where('booking_type', BookingType::WalkIn)->count(),
                'moved_bookings' => $bizBookings->filter(fn (Booking $b): bool => (int) ($b->reschedule_count ?? 0) > 0)->count(),
                'cancelled_or_lost' => $bizBookings->whereIn('status', [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired])->count(),
                'refunded_count' => $bizRefunded->count(),
                'refunded_amount' => (float) $bizRefunded->sum('total_amount'),
                'pending_qr_volume' => (float) $bizPendingQr->sum('total_amount'),
                'customer_volume' => (float) $bizVerified->sum('total_amount'),
            ];
        })->values()->all();

        $totals = [
            'period_saas_paid' => array_sum(array_column($businessRows, 'period_saas_paid')),
            'pending_saas_amount' => array_sum(array_column($businessRows, 'pending_saas_amount')),
            'lifetime_saas_paid' => array_sum(array_column($businessRows, 'lifetime_saas_paid')),
            'total_bookings' => array_sum(array_column($businessRows, 'total_bookings')),
            'successful_bookings' => array_sum(array_column($businessRows, 'successful_bookings')),
            'walk_in_bookings' => array_sum(array_column($businessRows, 'walk_in_bookings')),
            'moved_bookings' => array_sum(array_column($businessRows, 'moved_bookings')),
            'cancelled_or_lost' => array_sum(array_column($businessRows, 'cancelled_or_lost')),
            'refunded_amount' => array_sum(array_column($businessRows, 'refunded_amount')),
            'pending_qr_volume' => array_sum(array_column($businessRows, 'pending_qr_volume')),
            'customer_volume' => array_sum(array_column($businessRows, 'customer_volume')),
        ];

        return [
            'range' => $range,
            'saas' => [
                'collected_revenue' => $collectedRevenue,
                'approved_count' => $approvedPayments->count(),
                'lifetime_collected' => $lifetimeTotalCollected,
                'lifetime_approved_count' => $lifetimeApprovedCount,
                'pending_count' => $allPendingPayments->count(),
                'pending_amount' => $pendingAmount,
                'period_pending_amount' => $periodPendingAmount,
                'rejected_count' => $rejectedPayments->count(),
                'rejected_amount' => $rejectedAmount,
                'active_mrr' => $activeMrr,
                'projected_arr' => $projectedArr,
                'paid_businesses_count' => $paidCount,
                'trial_businesses_count' => $trialCount,
                'trial_pipeline_mrr' => $trialPipelineMrr,
                'past_due_businesses_count' => $pastDueCount,
                'past_due_unsubmitted_count' => $pastDueUnsubmittedCount,
                'past_due_mrr' => $pastDueMrr,
                'expiring_soon_count' => $expiringSoonCount,
                'expiring_soon_unsubmitted_count' => $expiringSoonUnsubmittedCount,
                'upcoming_renewal_amount' => $upcomingRenewalAmount,
                'suspended_businesses_count' => $suspendedCount,
                'at_risk_mrr' => $atRiskMrr,
                'channels' => $channelBreakdown,
            ],
            'bookings' => [
                'total' => $periodBookings->count(),
                'confirmed' => $confirmedCount,
                'checked_in' => $checkedInCount,
                'successful' => $verifiedBookings->count(),
                'pending_qr' => $pendingQrCount,
                'pending_qr_volume' => $pendingQrVolume,
                'waitlisted' => $waitlistedCount,
                'walk_in' => $walkInCount,
                'moved' => $movedCount,
                'cancelled' => $cancelledCount,
                'no_show' => $noShowCount,
                'expired' => $expiredCount,
                'refunded_count' => $refundedBookings->count(),
                'refunded_amount' => $refundedAmount,
                'pending_refund_count' => $pendingRefundBookings->count(),
                'pending_refund_amount' => $pendingRefundAmount,
                'lost_volume' => $lostVolume,
                'gross_customer_volume' => $grossCustomerVolume,
                'customer_volume' => $netCustomerVolume,
                'consumable_overage_volume' => $consumableOverageVolume,
                'payment_methods' => $customerPaymentBreakdown,
            ],
            'pulse' => $pulse,
            'business_rows' => $businessRows,
            'totals' => $totals,
        ];
    }

    /**
     * Format client & financial summary rows into CSV lines for download.
     * Preserves columns 0..4 (Business, Category, Day 1 Onboarded, Location, Contact Phone) for spreadsheet safety tests.
     *
     * @param  array<string, mixed>  $report
     * @return array<int, array<int, string|int|float>>
     */
    public function exportCsvRows(array $report): array
    {
        $rows = [[
            'Business',
            'Category',
            'Day 1 Onboarded',
            'Location',
            'Contact Phone',
            'Owner Email',
            'Subscription Status',
            'Next Renewal / Expiry',
            'SaaS Paid (Period PHP)',
            'SaaS Pending (PHP)',
            'SaaS Paid (Lifetime PHP)',
            'Total Bookings',
            'Confirmed / Checked-In',
            'Walk-Ins',
            'Moved / Rescheduled',
            'Cancelled / Lost',
            'Customer Refunds (PHP)',
            'Pending QR Holds (PHP)',
            'Net Customer Volume (PHP)',
        ]];

        foreach ($report['business_rows'] as $row) {
            $rows[] = array_map(
                $this->sanitizeCsvCell(...),
                [
                    $row['name'],
                    $row['category'],
                    $row['onboarded_at'],
                    $row['address'],
                    $row['contact_phone'],
                    $row['owner_email'],
                    $row['subscription_badge'],
                    $row['renewal_due_at'],
                    number_format((float) $row['period_saas_paid'], 2, '.', ''),
                    number_format((float) $row['pending_saas_amount'], 2, '.', ''),
                    number_format((float) $row['lifetime_saas_paid'], 2, '.', ''),
                    $row['total_bookings'],
                    $row['successful_bookings'],
                    $row['walk_in_bookings'],
                    $row['moved_bookings'],
                    $row['cancelled_or_lost'],
                    number_format((float) $row['refunded_amount'], 2, '.', ''),
                    number_format((float) $row['pending_qr_volume'], 2, '.', ''),
                    number_format((float) $row['customer_volume'], 2, '.', ''),
                ],
            );
        }

        $totals = $report['totals'] ?? [];
        if ($report['business_rows'] !== []) {
            $rows[] = [
                'TOTAL',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                number_format((float) ($totals['period_saas_paid'] ?? 0), 2, '.', ''),
                number_format((float) ($totals['pending_saas_amount'] ?? 0), 2, '.', ''),
                number_format((float) ($totals['lifetime_saas_paid'] ?? 0), 2, '.', ''),
                (int) ($totals['total_bookings'] ?? 0),
                (int) ($totals['successful_bookings'] ?? 0),
                (int) ($totals['walk_in_bookings'] ?? 0),
                (int) ($totals['moved_bookings'] ?? 0),
                (int) ($totals['cancelled_or_lost'] ?? 0),
                number_format((float) ($totals['refunded_amount'] ?? 0), 2, '.', ''),
                number_format((float) ($totals['pending_qr_volume'] ?? 0), 2, '.', ''),
                number_format((float) ($totals['customer_volume'] ?? 0), 2, '.', ''),
            ];
        }

        return $rows;
    }

    /**
     * Format itemized SaaS subscription payment ledger rows into bank-reconciliation CSV lines.
     *
     * @param  Collection<int, SubscriptionPayment>  $payments
     * @return array<int, array<int, string|int|float>>
     */
    public function exportLedgerCsvRows(Collection $payments): array
    {
        $rows = [[
            'Date (Asia/Manila)',
            'Partner Business',
            'Channel',
            'Status',
            'Amount (PHP)',
            'Days Extended',
            'Reviewed By',
            'Notes / Rejection Reason',
        ]];

        foreach ($payments as $payment) {
            $rows[] = array_map(
                $this->sanitizeCsvCell(...),
                [
                    ($payment->paid_at ?? $payment->created_at)?->timezone('Asia/Manila')->format('Y-m-d H:i') ?? '—',
                    $payment->business?->name ?? 'Unknown',
                    $payment->payment_channel,
                    $payment->status->label(),
                    number_format((float) $payment->amount, 2, '.', ''),
                    $payment->days_extended,
                    $payment->reviewedBy?->name ?? 'Awaiting review',
                    $payment->rejection_reason ?: ($payment->notes ?? ''),
                ],
            );
        }

        return $rows;
    }

    /**
     * Neutralize spreadsheet formula prefixes (=, +, -, @, tab, CR) to prevent CSV formula injection.
     */
    private function sanitizeCsvCell(string|int|float $value): string|int|float
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @return array<int, array{date: string, label: string, short_date: string, bookings: int, volume: float, height_pct: int}>
     */
    private function buildSevenDayPulse(?int $businessId): array
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $start = $today->subDays(6);

        $query = Booking::query()
            ->excludingOpenPlayBlocks()
            ->where('created_at', '>=', $start->timezone(config('app.timezone', 'Asia/Manila')));
        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        $grouped = $query->get(['id', 'status', 'refund_status', 'total_amount', 'created_at'])->groupBy(
            fn (Booking $b) => $b->created_at->timezone('Asia/Manila')->toDateString()
        );

        $days = [];
        $max = 1;
        for ($i = 0; $i < 7; $i++) {
            $day = $start->addDays($i);
            $key = $day->toDateString();
            /** @var Collection<int, Booking> $dayBookings */
            $dayBookings = $grouped->has($key) ? $grouped->get($key) : collect();
            $count = $dayBookings->count();
            $volume = (float) $dayBookings
                ->filter(fn (Booking $b) => $b->status->isSuccessful() && $b->refund_status !== RefundStatus::Approved)
                ->sum('total_amount');

            if ($count > $max) {
                $max = $count;
            }
            $days[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'short_date' => $day->format('M j'),
                'bookings' => $count,
                'volume' => $volume,
            ];
        }

        return array_map(static function (array $item) use ($max): array {
            $item['height_pct'] = $item['bookings'] > 0
                ? max(14, (int) round(($item['bookings'] / $max) * 100))
                : 6;

            return $item;
        }, $days);
    }

    /**
     * @return array{preset: string, label: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    private function resolveCustomRange(?string $customFrom, ?string $customTo, CarbonImmutable $fallbackNow): array
    {
        try {
            $start = $customFrom ? CarbonImmutable::parse($customFrom, 'Asia/Manila')->startOfDay() : $fallbackNow->startOfMonth();
        } catch (\Throwable) {
            $start = $fallbackNow->startOfMonth();
        }

        try {
            $end = $customTo ? CarbonImmutable::parse($customTo, 'Asia/Manila')->endOfDay() : $fallbackNow->endOfDay();
        } catch (\Throwable) {
            $end = $fallbackNow->endOfDay();
        }

        if ($end->lessThan($start)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        return [
            'preset' => 'custom',
            'label' => $start->format('M j, Y').' – '.$end->format('M j, Y'),
            'start' => $start,
            'end' => $end,
        ];
    }
}
