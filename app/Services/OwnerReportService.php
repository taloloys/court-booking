<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Models\Booking;
use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class OwnerReportService
{
    /**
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
     * Build financial and operational report strictly scoped to a single Business.
     *
     * @return array<string, mixed>
     */
    public function buildReport(
        Business $business,
        string $preset = 'month',
        ?string $customFrom = null,
        ?string $customTo = null,
    ): array {
        $range = $this->resolveDateRange($preset, $customFrom, $customTo);

        $bookingsQuery = Booking::query()
            ->with(['slots.bookableUnit'])
            ->where('business_id', $business->id)
            ->where('booking_type', '!=', BookingType::GroupSession->value);

        if ($range['start'] !== null && $range['end'] !== null) {
            $appTimezone = config('app.timezone', 'Asia/Manila');
            $bookingsQuery->whereBetween('created_at', [
                $range['start']->timezone($appTimezone),
                $range['end']->timezone($appTimezone),
            ]);
        }

        /** @var Collection<int, Booking> $bookings */
        $bookings = $bookingsQuery->get();

        // Lifetime verified net income strictly scoped to this business
        $lifetimeNetIncome = (float) Booking::query()
            ->where('business_id', $business->id)
            ->where('booking_type', '!=', BookingType::GroupSession->value)
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value])
            ->where(function ($q): void {
                $q->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
            })
            ->sum('total_amount');

        $successfulBookings = $bookings->filter(
            fn (Booking $b): bool => in_array($b->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)
                && $b->refund_status !== RefundStatus::Approved
        );
        $pendingVerificationBookings = $bookings->where('status', BookingStatus::PendingVerification);
        $refundedBookings = $bookings->where('refund_status', RefundStatus::Approved);
        $pendingRefundBookings = $bookings->where('refund_status', RefundStatus::Requested);
        $lostBookings = $bookings->filter(
            fn (Booking $b): bool => in_array($b->status, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired], true)
                && $b->refund_status !== RefundStatus::Approved
        );

        $netIncome = (float) $successfulBookings->sum('total_amount');
        $walkInIncome = (float) $successfulBookings->where('booking_type', BookingType::WalkIn)->sum('total_amount');
        $onlineIncome = (float) $successfulBookings->filter(fn (Booking $b): bool => $b->payment_method->requiresQrProof())->sum('total_amount');
        $pendingVerificationAmount = (float) $pendingVerificationBookings->sum('total_amount');
        $refundedAmount = (float) $refundedBookings->sum('total_amount');
        $pendingRefundAmount = (float) $pendingRefundBookings->sum('total_amount');
        $lostAmount = (float) $lostBookings->sum('total_amount');
        $grossIncome = $netIncome + $refundedAmount;
        $avgBookingValue = $successfulBookings->isNotEmpty()
            ? round($netIncome / $successfulBookings->count(), 2)
            : 0.0;

        $confirmedCount = $bookings->where('status', BookingStatus::Confirmed)->count();
        $checkedInCount = $bookings->where('status', BookingStatus::CheckedIn)->count();
        $movedCount = $bookings->filter(fn (Booking $b): bool => (int) ($b->reschedule_count ?? 0) > 0)->count();
        $cancelledCount = $bookings->where('status', BookingStatus::Cancelled)->count();
        $noShowCount = $bookings->where('status', BookingStatus::NoShow)->count();
        $expiredCount = $bookings->where('status', BookingStatus::Expired)->count();
        $waitlistedCount = $bookings->where('status', BookingStatus::Waitlisted)->count();
        $walkInCount = $successfulBookings->where('booking_type', BookingType::WalkIn)->count();
        $pendingVerificationCount = $pendingVerificationBookings->count();

        // Payment Method Breakdown (verified net income + pending QR hold amounts per method)
        $paymentBreakdown = [];
        foreach (PaymentMethod::cases() as $method) {
            $subset = $successfulBookings->where('payment_method', $method);
            $pendingSubset = $pendingVerificationBookings->where('payment_method', $method);
            $amount = (float) $subset->sum('total_amount');
            $paymentBreakdown[] = [
                'value' => $method->value,
                'method' => $method->label(),
                'short_label' => $method->shortLabel(),
                'count' => $subset->count(),
                'amount' => $amount,
                'pending_count' => $pendingSubset->count(),
                'pending_amount' => (float) $pendingSubset->sum('total_amount'),
                'share' => $netIncome > 0 ? round(($amount / $netIncome) * 100) : 0,
            ];
        }

        // Per-Unit Financial & Operational Breakdown
        $units = $business->bookableUnits()->orderBy('name')->get();
        $unitRows = [];
        foreach ($units as $unit) {
            $unitBookings = $bookings->filter(
                fn (Booking $b): bool => $b->slots->contains('bookable_unit_id', $unit->id)
            );
            $unitSuccessful = $unitBookings->filter(
                fn (Booking $b): bool => in_array($b->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true)
                    && $b->refund_status !== RefundStatus::Approved
            );
            $unitRefunded = $unitBookings->where('refund_status', RefundStatus::Approved);
            $unitPending = $unitBookings->where('status', BookingStatus::PendingVerification);

            $unitIncome = 0.0;
            foreach ($unitSuccessful as $b) {
                $unitIncome += (float) $b->slots->where('bookable_unit_id', $unit->id)->sum('unit_rate');
            }

            $unitRefundedAmount = 0.0;
            foreach ($unitRefunded as $b) {
                $unitRefundedAmount += (float) $b->slots->where('bookable_unit_id', $unit->id)->sum('unit_rate');
            }

            $unitPendingAmount = 0.0;
            foreach ($unitPending as $b) {
                $unitPendingAmount += (float) $b->slots->where('bookable_unit_id', $unit->id)->sum('unit_rate');
            }

            $unitRows[] = [
                'id' => $unit->id,
                'name' => $unit->name,
                'is_active' => $unit->is_active,
                'rate' => (float) $unit->rate,
                'successful' => $unitSuccessful->count(),
                'walk_in' => $unitSuccessful->where('booking_type', BookingType::WalkIn)->count(),
                'moved' => $unitBookings->filter(fn (Booking $b): bool => (int) ($b->reschedule_count ?? 0) > 0)->count(),
                'cancelled_or_refunded' => $unitBookings->filter(
                    fn (Booking $b): bool => in_array($b->status, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired], true)
                        || $b->refund_status === RefundStatus::Approved
                )->count(),
                'refunded_amount' => $unitRefundedAmount,
                'pending_amount' => $unitPendingAmount,
                'net_income' => $unitIncome,
            ];
        }

        $unitTotals = [
            'successful' => $successfulBookings->count(),
            'walk_in' => $walkInCount,
            'moved' => $movedCount,
            'cancelled_or_refunded' => $bookings->filter(
                fn (Booking $b): bool => in_array($b->status, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired], true)
                    || $b->refund_status === RefundStatus::Approved
            )->count(),
            'refunded_amount' => array_sum(array_column($unitRows, 'refunded_amount')),
            'pending_amount' => array_sum(array_column($unitRows, 'pending_amount')),
            'net_income' => array_sum(array_column($unitRows, 'net_income')),
        ];

        return [
            'range' => $range,
            'summary' => [
                'total_bookings' => $bookings->count(),
                'gross_income' => $grossIncome,
                'net_income' => $netIncome,
                'lifetime_net_income' => $lifetimeNetIncome,
                'online_income' => $onlineIncome,
                'walk_in_income' => $walkInIncome,
                'avg_booking_value' => $avgBookingValue,
                'pending_verification_amount' => $pendingVerificationAmount,
                'refunded_amount' => $refundedAmount,
                'pending_refund_amount' => $pendingRefundAmount,
                'lost_amount' => $lostAmount,
                'successful' => $successfulBookings->count(),
                'confirmed' => $confirmedCount,
                'checked_in' => $checkedInCount,
                'moved' => $movedCount,
                'cancelled' => $cancelledCount,
                'no_show' => $noShowCount,
                'expired' => $expiredCount,
                'waitlisted' => $waitlistedCount,
                'walk_in' => $walkInCount,
                'pending_verification' => $pendingVerificationCount,
                'refund_requested' => $pendingRefundBookings->count(),
                'refund_approved' => $refundedBookings->count(),
            ],
            'payment_breakdown' => $paymentBreakdown,
            'pulse' => $this->buildSevenDayPulse($business->id),
            'unit_rows' => $unitRows,
            'unit_totals' => $unitTotals,
        ];
    }

    /**
     * Format booking transactions into formula-safe CSV rows for download.
     *
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<int, string|int|float>>
     */
    public function exportCsvRows(Collection $bookings): array
    {
        $rows = [[
            'Date Created',
            'Booking Code',
            'Customer',
            'Phone',
            'Type',
            'Slots',
            'Status',
            'Rescheduled Count',
            'Refund Status',
            'Refund Reason',
            'Payment Method',
            'Amount (PHP)',
        ]];

        foreach ($bookings as $booking) {
            $slotsLabel = $booking->slots
                ->map(fn ($s) => ($s->bookableUnit?->name ?? 'Unit').' '.$s->date?->format('Y-m-d').' '.$s->formattedTimeRange())
                ->implode('; ');

            $rows[] = array_map(
                $this->sanitizeCsvCell(...),
                [
                    $booking->created_at?->timezone('Asia/Manila')->format('Y-m-d H:i') ?? '',
                    $booking->booking_code,
                    $booking->customer_name,
                    $booking->phone,
                    $booking->booking_type->value,
                    $slotsLabel,
                    $booking->status->label(),
                    $booking->reschedule_count,
                    $booking->refund_status?->label() ?? 'None',
                    (string) ($booking->refund_reason ?? ''),
                    $booking->payment_method->shortLabel(),
                    number_format((float) $booking->total_amount, 2, '.', ''),
                ],
            );
        }

        return $rows;
    }

    /**
     * Format per-unit financial summary rows into formula-safe CSV lines.
     *
     * @param  array<string, mixed>  $report
     * @return array<int, array<int, string|int|float>>
     */
    public function exportUnitSummaryCsvRows(Business $business, array $report): array
    {
        $rows = [[
            $business->unit_label,
            'Status',
            'Standard Rate (PHP)',
            'Successful Bookings',
            'Walk-Ins',
            'Moved / Rescheduled',
            'Cancelled / Refunded',
            'Pending QR Holds (PHP)',
            'Refunded (PHP)',
            'Net Income (PHP)',
        ]];

        foreach ($report['unit_rows'] as $row) {
            $rows[] = array_map(
                $this->sanitizeCsvCell(...),
                [
                    $row['name'],
                    $row['is_active'] ? 'Active' : 'Paused',
                    number_format((float) $row['rate'], 2, '.', ''),
                    $row['successful'],
                    $row['walk_in'],
                    $row['moved'],
                    $row['cancelled_or_refunded'],
                    number_format((float) $row['pending_amount'], 2, '.', ''),
                    number_format((float) $row['refunded_amount'], 2, '.', ''),
                    number_format((float) $row['net_income'], 2, '.', ''),
                ],
            );
        }

        $totals = $report['unit_totals'] ?? [];
        if ($report['unit_rows'] !== []) {
            $rows[] = [
                'TOTAL',
                '',
                '',
                (int) ($totals['successful'] ?? 0),
                (int) ($totals['walk_in'] ?? 0),
                (int) ($totals['moved'] ?? 0),
                (int) ($totals['cancelled_or_refunded'] ?? 0),
                number_format((float) ($totals['pending_amount'] ?? 0), 2, '.', ''),
                number_format((float) ($totals['refunded_amount'] ?? 0), 2, '.', ''),
                number_format((float) ($totals['net_income'] ?? 0), 2, '.', ''),
            ];
        }

        return $rows;
    }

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
     * @return array<int, array{date: string, label: string, short_date: string, bookings: int, income: float, height_pct: int}>
     */
    private function buildSevenDayPulse(int $businessId): array
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $start = $today->subDays(6);

        $grouped = Booking::query()
            ->where('business_id', $businessId)
            ->where('booking_type', '!=', BookingType::GroupSession->value)
            ->where('created_at', '>=', $start->timezone(config('app.timezone', 'Asia/Manila')))
            ->get(['id', 'status', 'refund_status', 'total_amount', 'created_at'])
            ->groupBy(fn (Booking $b) => $b->created_at->timezone('Asia/Manila')->toDateString());

        $days = [];
        $max = 1;
        for ($i = 0; $i < 7; $i++) {
            $day = $start->addDays($i);
            $key = $day->toDateString();
            /** @var Collection<int, Booking> $dayBookings */
            $dayBookings = $grouped->has($key) ? $grouped->get($key) : collect();
            $count = $dayBookings->count();
            $income = (float) $dayBookings
                ->filter(fn (Booking $b) => in_array($b->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true) && $b->refund_status !== RefundStatus::Approved)
                ->sum('total_amount');

            if ($count > $max) {
                $max = $count;
            }
            $days[] = [
                'date' => $key,
                'label' => $day->format('D'),
                'short_date' => $day->format('M j'),
                'bookings' => $count,
                'income' => $income,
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
