<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RefundStatus;
use App\Models\Booking;
use App\Models\Business;
use App\Models\GroupSessionRegistration;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class OwnerReportService
{
    public const DATE_BASIS_BOOKED = 'created_at';

    public const DATE_BASIS_SERVICE = 'service_date';

    public static function normalizeDateBasis(string $dateBasis): string
    {
        return $dateBasis === self::DATE_BASIS_SERVICE
            ? self::DATE_BASIS_SERVICE
            : self::DATE_BASIS_BOOKED;
    }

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
     * Apply either Booked Date (cash basis: created_at) or Play / Check-In Date (service_date)
     * without cross-month double-counting of multi-day or monthly stays.
     *
     * @param  Builder<Booking>  $query
     * @param  array{preset: string, label: string, start: ?CarbonImmutable, end: ?CarbonImmutable}  $range
     * @return Builder<Booking>
     */
    public function applyDateBasisScope(Builder $query, array $range, string $dateBasis = self::DATE_BASIS_BOOKED): Builder
    {
        if ($range['start'] === null || $range['end'] === null) {
            return $query;
        }

        $basis = self::normalizeDateBasis($dateBasis);
        $appTimezone = config('app.timezone', 'Asia/Manila');
        $startLocal = $range['start']->timezone($appTimezone);
        $endLocal = $range['end']->timezone($appTimezone);

        if ($basis === self::DATE_BASIS_BOOKED) {
            return $query->whereBetween('bookings.created_at', [$startLocal, $endLocal]);
        }

        $startDate = $startLocal->toDateString();
        $endDate = $endLocal->toDateString();

        return $query->where(function (Builder $q) use ($startLocal, $endLocal, $startDate, $endDate): void {
            // 1. Lodging / stay bookings are counted ONCE on their check_in_at timestamp (no cross-month double-count)
            $q->where(function (Builder $stay) use ($startLocal, $endLocal): void {
                $stay->whereNotNull('bookings.check_in_at')
                    ->whereBetween('bookings.check_in_at', [$startLocal, $endLocal]);
            })
            // 2. Open Play participant bookings match by their session_date
                ->orWhere(function (Builder $openPlay) use ($startDate, $endDate): void {
                    $openPlay->whereNull('bookings.check_in_at')
                        ->where('bookings.booking_type', BookingType::GroupSession->value)
                        ->whereHas('groupSessionRegistrations.session', function (Builder $sq) use ($startDate, $endDate): void {
                            $sq->whereDate('session_date', '>=', $startDate)
                                ->whereDate('session_date', '<=', $endDate);
                        });
                })
            // 3. Standard / walk-in hourly & table bookings match by earliest slot date (portable SQLite + MySQL)
                ->orWhere(function (Builder $hourly) use ($startDate, $endDate): void {
                    $hourly->whereNull('bookings.check_in_at')
                        ->where('bookings.booking_type', '!=', BookingType::GroupSession->value)
                        ->whereRaw(
                            '(SELECT DATE(MIN(bs.date)) FROM booking_slots bs WHERE bs.booking_id = bookings.id) BETWEEN ? AND ?',
                            [$startDate, $endDate],
                        );
                })
            // 4. Defensive fallback for any legacy slotless non-stay booking
                ->orWhere(function (Builder $fallback) use ($startLocal, $endLocal): void {
                    $fallback->whereNull('bookings.check_in_at')
                        ->where('bookings.booking_type', '!=', BookingType::GroupSession->value)
                        ->whereDoesntHave('slots')
                        ->whereBetween('bookings.created_at', [$startLocal, $endLocal]);
                });
        });
    }

    /**
     * Build a concise, single-line human-readable schedule summary for ledger UI & CSV export
     * so 30–365 day stays and Open Play passes never dump bloated or blank slot cells.
     */
    public function formatBookingScheduleSummary(Booking $booking): string
    {
        if ($booking->isStayBooking()) {
            $unitName = $booking->slots->first()?->bookableUnit?->name;
            $stayText = $booking->staySummaryLabel() ?? $booking->stayDurationLabel();

            return $unitName !== null && trim($unitName) !== ''
                ? "{$unitName} · {$stayText}"
                : $stayText;
        }

        if ($booking->isOpenPlayParticipantBooking()) {
            $registration = $booking->groupSessionRegistrations->first();
            $session = $registration?->session;
            $unitName = $registration?->assignedUnit?->name ?? $session?->bookableUnit?->name;

            if ($session !== null) {
                $parts = ["Open Play: {$session->title}"];
                if ($unitName !== null && trim($unitName) !== '') {
                    $parts[] = $unitName;
                }
                if ($session->session_date !== null) {
                    $dateStr = $session->session_date->format('M j, Y');
                    $timeRange = $this->formatTimePair($session->start_time, $session->end_time);
                    $parts[] = $timeRange !== '' ? "{$dateStr} · {$timeRange}" : $dateStr;
                }

                return implode(' · ', $parts);
            }

            return 'Open Play Session';
        }

        if ($booking->slots->isEmpty()) {
            return '—';
        }

        if ($booking->slots->count() > 3) {
            $unitNames = $booking->slots
                ->map(fn ($s) => $s->bookableUnit?->name ?? 'Unit')
                ->unique()
                ->values();
            $firstSlot = $booking->slots->first();
            $lastSlot = $booking->slots->last();
            $unitText = $unitNames->count() === 1 ? $unitNames->first() : $unitNames->implode(', ');
            $dateText = $firstSlot?->date?->format('M j, Y') ?? '';
            $timeSpan = ($firstSlot !== null && $lastSlot !== null)
                ? $this->formatTimePair($firstSlot->start_time, $lastSlot->end_time)
                : '';

            return trim(implode(' · ', array_filter([
                $unitText,
                $dateText,
                $booking->slots->count().' slots'.($timeSpan !== '' ? " ({$timeSpan})" : ''),
            ])));
        }

        return $booking->slots
            ->map(function ($slot): string {
                $unit = $slot->bookableUnit?->name ?? 'Unit';
                $date = $slot->date?->format('M j') ?? '';

                return trim("{$unit} · {$date} {$slot->formattedTimeRange()}");
            })
            ->implode('; ');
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
        string $dateBasis = self::DATE_BASIS_BOOKED,
    ): array {
        $resolvedDateBasis = self::normalizeDateBasis($dateBasis);
        $range = $this->resolveDateRange($preset, $customFrom, $customTo);

        $bookingsQuery = Booking::query()
            ->with([
                'slots:id,booking_id,bookable_unit_id,date,start_time,end_time,unit_rate',
                'slots.bookableUnit:id,name',
                'groupSessionRegistrations:id,group_session_id,booking_id,assigned_unit_id',
                'groupSessionRegistrations.assignedUnit:id,name',
                'groupSessionRegistrations.session:id,bookable_unit_id,title,session_date,start_time,end_time',
                'groupSessionRegistrations.session.bookableUnit:id,name',
            ])
            ->where('business_id', $business->id)
            ->excludingOpenPlayBlocks();

        $this->applyDateBasisScope($bookingsQuery, $range, $resolvedDateBasis);

        /** @var Collection<int, Booking> $bookings */
        $bookings = $bookingsQuery->get();

        // Lifetime verified net income strictly scoped to this business
        $lifetimeNetIncome = (float) Booking::query()
            ->where('business_id', $business->id)
            ->excludingOpenPlayBlocks()
            ->whereIn('status', BookingStatus::successfulValues())
            ->where(function ($q): void {
                $q->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
            })
            ->sum('total_amount');

        $successfulBookings = $bookings->filter(
            fn (Booking $b): bool => $b->status->isSuccessful()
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

        // Settled consumable overages (additive — preserves net_income contract)
        $settledConsumableOverages = $successfulBookings->filter(
            fn (Booking $b): bool => $b->consumable_settled_at !== null && (float) ($b->consumable_balance_due ?? 0) > 0
        );
        $consumableOverageIncome = (float) $settledConsumableOverages->sum('consumable_balance_due');
        $consumableOverageCount = $settledConsumableOverages->count();

        // Paid cash / on-site Open Play registrations (booking_id IS NULL) — additive Option A metric
        $cashOpenPlayStats = $this->queryCashOpenPlayStats($business->id, $range, $resolvedDateBasis);

        $confirmedCount = $bookings->where('status', BookingStatus::Confirmed)->count();
        $checkedInCount = $bookings->filter(fn (Booking $b): bool => in_array($b->status, [BookingStatus::CheckedIn, BookingStatus::CheckedOut], true))->count();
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

        // Booking Mode Breakdown (for multi-mode & lodging venues)
        $modeBreakdown = [];
        foreach (PricingModel::cases() as $modeCase) {
            $subset = $successfulBookings->filter(fn (Booking $b): bool => $b->resolvedBookingMode() === $modeCase);
            $amount = (float) $subset->sum('total_amount');
            $modeBreakdown[] = [
                'value' => $modeCase->value,
                'label' => $modeCase->label(),
                'short_label' => $modeCase->shortLabel(),
                'count' => $subset->count(),
                'amount' => $amount,
                'share' => $netIncome > 0 ? round(($amount / $netIncome) * 100) : 0,
            ];
        }

        // Per-Unit Financial & Operational Breakdown (includes online Open Play unit attribution)
        $units = $business->bookableUnits()->with('activeRatePackages')->orderBy('name')->get();
        $hasMultiUnitBookings = $bookings->contains(
            fn (Booking $b): bool => $b->slots->pluck('bookable_unit_id')->unique()->count() > 1
        );

        $unitRows = [];
        foreach ($units as $unit) {
            $unitBookings = $bookings->filter(fn (Booking $b): bool => $this->bookingAppliesToUnit($b, $unit->id));
            $unitSuccessful = $unitBookings->filter(
                fn (Booking $b): bool => $b->status->isSuccessful()
                    && $b->refund_status !== RefundStatus::Approved
            );
            $unitRefunded = $unitBookings->where('refund_status', RefundStatus::Approved);
            $unitPending = $unitBookings->where('status', BookingStatus::PendingVerification);

            $unitIncome = 0.0;
            foreach ($unitSuccessful as $b) {
                $unitIncome += $this->bookingAmountForUnit($b, $unit->id);
            }

            $unitRefundedAmount = 0.0;
            foreach ($unitRefunded as $b) {
                $unitRefundedAmount += $this->bookingAmountForUnit($b, $unit->id);
            }

            $unitPendingAmount = 0.0;
            foreach ($unitPending as $b) {
                $unitPendingAmount += $this->bookingAmountForUnit($b, $unit->id);
            }

            $unitRows[] = [
                'id' => $unit->id,
                'name' => $unit->name,
                'is_active' => $unit->is_active,
                'rate' => (float) $unit->rate,
                'rate_label' => $unit->formattedRateWithBasis($business->unit_label),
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

        $previousPeriod = $this->buildPreviousPeriodComparison($business->id, $range, $resolvedDateBasis, $netIncome);

        return [
            'range' => $range,
            'date_basis' => $resolvedDateBasis,
            'previous_period' => $previousPeriod,
            'has_multi_unit_bookings' => $hasMultiUnitBookings,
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
                'open_play_cash_count' => $cashOpenPlayStats['count'],
                'open_play_cash_income' => $cashOpenPlayStats['income'],
                'consumable_overage_count' => $consumableOverageCount,
                'consumable_overage_income' => $consumableOverageIncome,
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
            'mode_breakdown' => $modeBreakdown,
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
            $slotsLabel = $this->formatBookingScheduleSummary($booking);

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
     * Preserves exact column indices 0..9 for reconciliation tests.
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

    private function bookingAppliesToUnit(Booking $booking, int $unitId): bool
    {
        if ($booking->slots->isNotEmpty()) {
            return $booking->slots->contains('bookable_unit_id', $unitId);
        }

        if ($booking->groupSessionRegistrations->isNotEmpty()) {
            $reg = $booking->groupSessionRegistrations->first();
            $attributedUnitId = $reg?->assigned_unit_id ?? $reg?->session?->bookable_unit_id;

            return $attributedUnitId === $unitId;
        }

        return false;
    }

    private function bookingAmountForUnit(Booking $booking, int $unitId): float
    {
        if ($booking->slots->isNotEmpty()) {
            return (float) $booking->slots->where('bookable_unit_id', $unitId)->sum('unit_rate');
        }

        if ($booking->groupSessionRegistrations->isNotEmpty()) {
            $reg = $booking->groupSessionRegistrations->first();
            $attributedUnitId = $reg?->assigned_unit_id ?? $reg?->session?->bookable_unit_id;

            return $attributedUnitId === $unitId ? (float) $booking->total_amount : 0.0;
        }

        return 0.0;
    }

    /**
     * Query paid cash / on-site Open Play registrations (booking_id IS NULL) as an additive metric.
     *
     * @param  array{preset: string, label: string, start: ?CarbonImmutable, end: ?CarbonImmutable}  $range
     * @return array{count: int, income: float}
     */
    private function queryCashOpenPlayStats(int $businessId, array $range, string $dateBasis): array
    {
        $query = GroupSessionRegistration::query()
            ->whereNull('booking_id')
            ->where('payment_status', GroupSessionRegistration::PAYMENT_PAID)
            ->where('amount_paid', '>', 0)
            ->whereHas('session', fn (Builder $sq) => $sq->where('business_id', $businessId));

        if ($range['start'] !== null && $range['end'] !== null) {
            $appTimezone = config('app.timezone', 'Asia/Manila');
            $startLocal = $range['start']->timezone($appTimezone);
            $endLocal = $range['end']->timezone($appTimezone);

            if ($dateBasis === self::DATE_BASIS_SERVICE) {
                $startDate = $startLocal->toDateString();
                $endDate = $endLocal->toDateString();
                $query->whereHas('session', function (Builder $sq) use ($startDate, $endDate): void {
                    $sq->whereDate('session_date', '>=', $startDate)
                        ->whereDate('session_date', '<=', $endDate);
                });
            } else {
                $query->where(function (Builder $q) use ($startLocal, $endLocal): void {
                    $q->whereBetween('paid_at', [$startLocal, $endLocal])
                        ->orWhere(fn (Builder $sub) => $sub->whereNull('paid_at')->whereBetween('created_at', [$startLocal, $endLocal]));
                });
            }
        }

        $row = $query->toBase()
            ->selectRaw('COUNT(*) as reg_count, COALESCE(SUM(amount_paid), 0) as reg_income')
            ->first();

        return [
            'count' => (int) ($row->reg_count ?? 0),
            'income' => (float) ($row->reg_income ?? 0),
        ];
    }

    /**
     * Lightweight SQL previous-period comparison for bounded date presets.
     *
     * @param  array{preset: string, label: string, start: ?CarbonImmutable, end: ?CarbonImmutable}  $range
     * @return array{label: string, net_income: float, delta_amount: float, delta_pct: ?int}|null
     */
    private function buildPreviousPeriodComparison(int $businessId, array $range, string $dateBasis, float $currentNetIncome): ?array
    {
        if ($range['start'] === null || $range['end'] === null) {
            return null;
        }

        if ($range['preset'] === 'month') {
            $prevStart = $range['start']->subMonthNoOverflow()->startOfMonth();
            $prevEnd = $prevStart->endOfMonth();
            $prevLabel = $prevStart->format('M Y');
        } else {
            $spanDays = max(1, (int) $range['start']->startOfDay()->diffInDays($range['end']->startOfDay()) + 1);
            $prevEnd = $range['start']->subDay()->endOfDay();
            $prevStart = $prevEnd->subDays($spanDays - 1)->startOfDay();
            $prevLabel = match ($range['preset']) {
                'today' => 'yesterday',
                'week' => 'prev week',
                'last_30_days' => 'prev 30d',
                default => 'prev period',
            };
        }

        $prevRange = [
            'preset' => 'previous',
            'label' => $prevLabel,
            'start' => $prevStart,
            'end' => $prevEnd,
        ];

        $prevQuery = Booking::query()
            ->where('business_id', $businessId)
            ->excludingOpenPlayBlocks()
            ->whereIn('status', BookingStatus::successfulValues())
            ->where(function (Builder $q): void {
                $q->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
            });

        $this->applyDateBasisScope($prevQuery, $prevRange, $dateBasis);

        $prevIncome = (float) $prevQuery->sum('total_amount');
        $deltaAmount = round($currentNetIncome - $prevIncome, 2);
        $deltaPct = $prevIncome > 0
            ? (int) round(($deltaAmount / $prevIncome) * 100)
            : null;

        return [
            'label' => $prevLabel,
            'net_income' => $prevIncome,
            'delta_amount' => $deltaAmount,
            'delta_pct' => $deltaPct,
        ];
    }

    private function formatTimePair(?string $startTime, ?string $endTime): string
    {
        if (! is_string($startTime) || trim($startTime) === '' || ! is_string($endTime) || trim($endTime) === '') {
            return '';
        }

        try {
            $start = CarbonImmutable::parse($startTime, 'Asia/Manila')->format('g:i A');
            $end = CarbonImmutable::parse($endTime, 'Asia/Manila')->format('g:i A');

            return "{$start}–{$end}";
        } catch (\Throwable) {
            return '';
        }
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
            ->excludingOpenPlayBlocks()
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
