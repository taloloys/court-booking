<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\SubscriptionPaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Booking;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AdminReportService
{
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
     * Build comprehensive SaaS financial, booking activity, channel breakdown, 7-day pulse, and per-business CRM reports.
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
            ->with(['owners' => fn ($q) => $q->orderBy('name')])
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
            $startUtc = $range['start']->utc();
            $endUtc = $range['end']->utc();
            $paymentsQuery->where(function ($q) use ($startUtc, $endUtc): void {
                $q->whereBetween('paid_at', [$startUtc, $endUtc])
                    ->orWhere(fn ($sub) => $sub->whereNull('paid_at')->whereBetween('created_at', [$startUtc, $endUtc]));
            });
        }
        $periodPayments = $paymentsQuery->get();

        // Lifetime approved SaaS payments per business for CRM column
        $lifetimePaidByBusiness = SubscriptionPayment::query()
            ->where('status', SubscriptionPaymentStatus::Approved->value)
            ->selectRaw('business_id, SUM(amount) as total_paid, COUNT(*) as payment_count')
            ->groupBy('business_id')
            ->get()
            ->keyBy('business_id');

        $approvedPayments = $periodPayments->where('status', SubscriptionPaymentStatus::Approved);
        $pendingPayments = $periodPayments->where('status', SubscriptionPaymentStatus::Pending);
        $rejectedPayments = $periodPayments->where('status', SubscriptionPaymentStatus::Rejected);

        $collectedRevenue = (float) $approvedPayments->sum('amount');
        $pendingAmount = (float) $pendingPayments->sum('amount');

        // Channel breakdown (GCash, GoTyme, MariBank, Cash)
        $channels = ['GCash', 'GoTyme', 'MariBank', 'Cash'];
        $channelBreakdown = [];
        foreach ($channels as $channel) {
            $subset = $approvedPayments->filter(
                fn (SubscriptionPayment $p) => strcasecmp($p->payment_channel, $channel) === 0
            );
            $amount = (float) $subset->sum('amount');
            $channelBreakdown[] = [
                'channel' => $channel,
                'count' => $subset->count(),
                'amount' => $amount,
                'share' => $collectedRevenue > 0 ? round(($amount / $collectedRevenue) * 100) : 0,
            ];
        }

        // Platform-wide bookings in selected range
        $bookingsQuery = Booking::query();
        if ($businessId !== null) {
            $bookingsQuery->where('business_id', $businessId);
        }
        if ($range['start'] !== null && $range['end'] !== null) {
            $bookingsQuery->whereBetween('created_at', [$range['start']->utc(), $range['end']->utc()]);
        }
        $periodBookings = $bookingsQuery->get();

        $activeMrr = $businesses->filter(
            fn (Business $b) => ! $b->isSubscriptionSuspended() && $b->subscription_status === SubscriptionStatus::Active
        )->count() * 700;

        $confirmedCount = $periodBookings->where('status', BookingStatus::Confirmed)->count();
        $checkedInCount = $periodBookings->where('status', BookingStatus::CheckedIn)->count();
        $pendingQrCount = $periodBookings->where('status', BookingStatus::PendingVerification)->count();
        $waitlistedCount = $periodBookings->where('status', BookingStatus::Waitlisted)->count();
        $walkInCount = $periodBookings->where('booking_type', BookingType::WalkIn)->count();
        $cancelledCount = $periodBookings->where('status', BookingStatus::Cancelled)->count();
        $noShowCount = $periodBookings->where('status', BookingStatus::NoShow)->count();
        $expiredCount = $periodBookings->where('status', BookingStatus::Expired)->count();

        $customerBookingVolume = (float) $periodBookings
            ->filter(fn (Booking $b) => in_array($b->status, [
                BookingStatus::Confirmed,
                BookingStatus::CheckedIn,
                BookingStatus::PendingVerification,
            ], true))
            ->sum('total_amount');

        // 7-day daily booking pulse (Asia/Manila)
        $pulse = $this->buildSevenDayPulse($businessId);

        // Per-business CRM & performance rows
        $bookingsByBusiness = $periodBookings->groupBy('business_id');
        $approvedPaymentsByBusiness = $approvedPayments->groupBy('business_id');

        $businessRows = $businesses->map(function (Business $biz) use ($bookingsByBusiness, $approvedPaymentsByBusiness, $lifetimePaidByBusiness): array {
            /** @var Collection<int, Booking> $bizBookings */
            $bizBookings = $bookingsByBusiness->get($biz->id, collect());
            /** @var Collection<int, SubscriptionPayment> $bizPayments */
            $bizPayments = $approvedPaymentsByBusiness->get($biz->id, collect());
            $lifetime = $lifetimePaidByBusiness->get($biz->id);
            $primaryOwner = $biz->owners->first();

            return [
                'id' => $biz->id,
                'name' => $biz->name,
                'slug' => $biz->slug,
                'category' => $biz->category->label(),
                'address' => $biz->address,
                'contact_phone' => $biz->contact_phone,
                'owner_name' => $primaryOwner?->name ?? 'Unassigned',
                'owner_email' => $primaryOwner?->email ?? '—',
                'onboarded_at' => $biz->created_at?->timezone('Asia/Manila')->format('M j, Y') ?? '—',
                'subscription_badge' => $biz->subscriptionBadgeText(),
                'subscription_variant' => $biz->isSubscriptionSuspended() ? 'suspended' : $biz->subscription_status->badgeVariant(),
                'active_units' => (int) $biz->active_units_count,
                'period_saas_paid' => (float) $bizPayments->sum('amount'),
                'lifetime_saas_paid' => (float) ($lifetime->total_paid ?? 0),
                'total_bookings' => $bizBookings->count(),
                'successful_bookings' => $bizBookings->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])->count(),
                'walk_in_bookings' => $bizBookings->where('booking_type', BookingType::WalkIn)->count(),
                'cancelled_or_lost' => $bizBookings->whereIn('status', [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired])->count(),
                'customer_volume' => (float) $bizBookings->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::PendingVerification])->sum('total_amount'),
            ];
        })->values()->all();

        return [
            'range' => $range,
            'saas' => [
                'collected_revenue' => $collectedRevenue,
                'approved_count' => $approvedPayments->count(),
                'pending_count' => $pendingPayments->count(),
                'pending_amount' => $pendingAmount,
                'rejected_count' => $rejectedPayments->count(),
                'active_mrr' => $activeMrr,
                'channels' => $channelBreakdown,
            ],
            'bookings' => [
                'total' => $periodBookings->count(),
                'confirmed' => $confirmedCount,
                'checked_in' => $checkedInCount,
                'pending_qr' => $pendingQrCount,
                'waitlisted' => $waitlistedCount,
                'walk_in' => $walkInCount,
                'cancelled' => $cancelledCount,
                'no_show' => $noShowCount,
                'expired' => $expiredCount,
                'customer_volume' => $customerBookingVolume,
            ],
            'pulse' => $pulse,
            'business_rows' => $businessRows,
        ];
    }

    /**
     * Format report rows into CSV lines for download.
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
            'SaaS Paid (Period PHP)',
            'SaaS Paid (Lifetime PHP)',
            'Total Bookings',
            'Confirmed / Checked-In',
            'Walk-Ins',
            'Cancelled / Lost',
            'Customer Volume (PHP)',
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
                    number_format((float) $row['period_saas_paid'], 2, '.', ''),
                    number_format((float) $row['lifetime_saas_paid'], 2, '.', ''),
                    $row['total_bookings'],
                    $row['successful_bookings'],
                    $row['walk_in_bookings'],
                    $row['cancelled_or_lost'],
                    number_format((float) $row['customer_volume'], 2, '.', ''),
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
     * @return array<int, array{date: string, label: string, bookings: int, height_pct: int}>
     */
    private function buildSevenDayPulse(?int $businessId): array
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $start = $today->subDays(6);

        $query = Booking::query()->where('created_at', '>=', $start->utc());
        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        $grouped = $query->get(['id', 'created_at'])->groupBy(
            fn (Booking $b) => $b->created_at->timezone('Asia/Manila')->toDateString()
        );

        $days = [];
        $max = 1;
        for ($i = 0; $i < 7; $i++) {
            $day = $start->addDays($i);
            $key = $day->toDateString();
            $count = $grouped->has($key) ? $grouped->get($key)->count() : 0;
            if ($count > $max) {
                $max = $count;
            }
            $days[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'short_date' => $day->format('M j'),
                'bookings' => $count,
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
