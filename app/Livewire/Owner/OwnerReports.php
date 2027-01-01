<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RefundStatus;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Services\OwnerReportService;
use App\Services\SlotBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.staff')]
class OwnerReports extends Component
{
    use WithPagination;

    #[Locked]
    public Business $business;

    #[Url(except: 'month')]
    public string $period = 'month';

    #[Url(except: 'created_at')]
    public string $dateBasis = OwnerReportService::DATE_BASIS_BOOKED;

    public string $customFrom = '';

    public string $customTo = '';

    public string $ledgerFilter = 'all';

    public string $paymentMethodFilter = 'all';

    public string $modeFilter = 'all';

    public string $ledgerSearch = '';

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeBusinessAction();

        $this->dateBasis = OwnerReportService::normalizeDateBasis($this->dateBasis);

        $now = CarbonImmutable::now('Asia/Manila');
        $this->customFrom = $now->startOfMonth()->toDateString();
        $this->customTo = $now->toDateString();
    }

    public function setPeriod(string $period): void
    {
        $this->authorizeBusinessAction();

        $allowed = ['today', 'week', 'month', 'last_30_days', 'all_time', 'custom'];
        if (in_array($period, $allowed, true)) {
            $this->period = $period;
            $this->resetPage('ledgerPage');
        }
    }

    public function setDateBasis(string $basis): void
    {
        $this->authorizeBusinessAction();

        $normalized = OwnerReportService::normalizeDateBasis($basis);
        if ($this->dateBasis !== $normalized) {
            $this->dateBasis = $normalized;
            $this->resetPage('ledgerPage');
        }
    }

    public function drillDownLedger(string $filter): void
    {
        $this->authorizeBusinessAction();

        $allowed = ['all', 'successful', 'pending_qr', 'moved', 'refunds', 'cancelled', 'walk_in'];
        if (! in_array($filter, $allowed, true)) {
            return;
        }

        $this->ledgerFilter = $filter;
        $this->resetPage('ledgerPage');
        $this->dispatch('owner-reports-scroll-ledger');
    }

    public function updatingCustomFrom(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingCustomTo(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingLedgerFilter(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingPaymentMethodFilter(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingModeFilter(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingLedgerSearch(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function resetLedgerFilters(): void
    {
        $this->authorizeBusinessAction();

        $this->ledgerFilter = 'all';
        $this->paymentMethodFilter = 'all';
        $this->modeFilter = 'all';
        $this->ledgerSearch = '';
        $this->resetPage('ledgerPage');
    }

    public function exportCsv(OwnerReportService $reportService): StreamedResponse
    {
        $this->authorizeBusinessAction();

        $range = $reportService->resolveDateRange($this->period, $this->customFrom, $this->customTo);
        $bookings = $this->buildLedgerQuery($reportService, $range)->get();
        $csvRows = $reportService->exportCsvRows($bookings);
        $filename = $this->business->slug.'-transactions-'.CarbonImmutable::now('Asia/Manila')->format('Y-m-d').'.csv';

        return $this->streamCsv($csvRows, $filename);
    }

    public function exportUnitSummaryCsv(OwnerReportService $reportService): StreamedResponse
    {
        $this->authorizeBusinessAction();

        $report = $reportService->buildReport(
            business: $this->business,
            preset: $this->period,
            customFrom: $this->customFrom,
            customTo: $this->customTo,
            dateBasis: $this->dateBasis,
        );
        $csvRows = $reportService->exportUnitSummaryCsvRows($this->business, $report);
        $filename = $this->business->slug.'-unit-summary-'.CarbonImmutable::now('Asia/Manila')->format('Y-m-d').'.csv';

        return $this->streamCsv($csvRows, $filename);
    }

    public function render(OwnerReportService $reportService, SlotBookingService $bookingService): View
    {
        $this->authorizeBusinessAction();
        $bookingService->releaseExpiredHolds($this->business->id);
        $this->business->refresh();

        $this->dateBasis = OwnerReportService::normalizeDateBasis($this->dateBasis);

        $report = $reportService->buildReport(
            business: $this->business,
            preset: $this->period,
            customFrom: $this->customFrom,
            customTo: $this->customTo,
            dateBasis: $this->dateBasis,
        );

        $ledgerQuery = $this->buildLedgerQuery($reportService, $report['range']);

        $successful = BookingStatus::successfulValues();
        $successfulPlaceholders = implode(', ', array_fill(0, count($successful), '?'));
        $refundApproved = RefundStatus::Approved->value;

        $ledgerSummaryRow = (clone $ledgerQuery)
            ->setEagerLoads([])
            ->reorder()
            ->toBase()
            ->selectRaw(
                "COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN status IN ({$successfulPlaceholders}) AND (refund_status IS NULL OR refund_status != ?) THEN total_amount ELSE 0 END), 0) as verified_income,
                COALESCE(SUM(CASE WHEN status = ? THEN total_amount ELSE 0 END), 0) as pending_qr,
                COALESCE(SUM(CASE WHEN refund_status = ? THEN total_amount ELSE 0 END), 0) as refunded",
                [
                    ...$successful,
                    $refundApproved,
                    BookingStatus::PendingVerification->value,
                    $refundApproved,
                ],
            )
            ->first();

        $ledgerTotals = [
            'count' => (int) ($ledgerSummaryRow->total_count ?? 0),
            'verified_income' => (float) ($ledgerSummaryRow->verified_income ?? 0),
            'pending_qr' => (float) ($ledgerSummaryRow->pending_qr ?? 0),
            'refunded' => (float) ($ledgerSummaryRow->refunded ?? 0),
        ];

        $ledgerBookings = $ledgerQuery->paginate(15, ['*'], 'ledgerPage');

        $scheduleSummaries = [];
        foreach ($ledgerBookings->items() as $booking) {
            $scheduleSummaries[$booking->id] = $reportService->formatBookingScheduleSummary($booking);
        }

        $activeModeRows = collect($report['mode_breakdown'] ?? [])
            ->filter(fn (array $m): bool => $m['count'] > 0 || in_array($m['value'], $this->business->enabledBookingModeValues(), true))
            ->values()
            ->all();

        $showModeControls = $this->business->hasLodgingModes()
            || count($this->business->enabledBookingModeValues()) > 1
            || collect($report['mode_breakdown'] ?? [])->where('count', '>', 0)->count() > 1;

        $hasLedgerFilters = $this->ledgerFilter !== 'all'
            || $this->paymentMethodFilter !== 'all'
            || $this->modeFilter !== 'all'
            || trim($this->ledgerSearch) !== '';

        return view('livewire.owner.owner-reports', [
            'report' => $report,
            'ledgerBookings' => $ledgerBookings,
            'scheduleSummaries' => $scheduleSummaries,
            'ledgerTotals' => $ledgerTotals,
            'hasLedgerFilters' => $hasLedgerFilters,
            'paymentMethods' => PaymentMethod::cases(),
            'pricingModels' => PricingModel::cases(),
            'activeModeRows' => $activeModeRows,
            'showModeControls' => $showModeControls,
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Income & Activity Reports — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    /**
     * @param  array{preset: string, label: string, start: ?CarbonImmutable, end: ?CarbonImmutable}  $range
     * @return Builder<Booking>
     */
    private function buildLedgerQuery(OwnerReportService $reportService, array $range): Builder
    {
        $query = Booking::query()
            ->with([
                'slots:id,booking_id,bookable_unit_id,date,start_time,end_time,unit_rate',
                'slots.bookableUnit:id,name',
                'groupSessionRegistrations:id,group_session_id,booking_id,assigned_unit_id',
                'groupSessionRegistrations.assignedUnit:id,name',
                'groupSessionRegistrations.session:id,bookable_unit_id,title,session_date,start_time,end_time',
                'groupSessionRegistrations.session.bookableUnit:id,name',
            ])
            ->where('business_id', $this->business->id)
            ->excludingOpenPlayBlocks()
            ->latest('created_at');

        $reportService->applyDateBasisScope($query, $range, $this->dateBasis);

        if ($this->paymentMethodFilter !== 'all' && PaymentMethod::tryFrom($this->paymentMethodFilter) !== null) {
            $query->where('payment_method', $this->paymentMethodFilter);
        }

        if ($this->modeFilter !== 'all' && PricingModel::tryFrom($this->modeFilter) !== null) {
            if ($this->modeFilter === PricingModel::PerHour->value) {
                $query->where(function (Builder $q): void {
                    $q->where('booking_mode', PricingModel::PerHour->value)
                        ->orWhereNull('booking_mode');
                });
            } else {
                $query->where('booking_mode', $this->modeFilter);
            }
        }

        $trimmedSearch = trim($this->ledgerSearch);
        if ($trimmedSearch !== '') {
            $like = '%'.mb_strtolower($trimmedSearch).'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->whereRaw('LOWER(booking_code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(customer_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(phone) LIKE ?', [$like]);
            });
        }

        return match ($this->ledgerFilter) {
            'successful' => $query
                ->whereIn('status', BookingStatus::successfulValues())
                ->where(function (Builder $q): void {
                    $q->whereNull('refund_status')
                        ->orWhere('refund_status', '!=', RefundStatus::Approved->value);
                }),
            'pending_qr' => $query->where('status', BookingStatus::PendingVerification->value),
            'moved' => $query->where('reschedule_count', '>', 0),
            'refunds' => $query->whereNotNull('refund_status'),
            'cancelled' => $query->whereIn('status', [BookingStatus::Cancelled->value, BookingStatus::NoShow->value, BookingStatus::Expired->value]),
            'walk_in' => $query->where('booking_type', BookingType::WalkIn->value),
            default => $query,
        };
    }

    /**
     * @param  array<int, array<int, string|int|float>>  $csvRows
     */
    private function streamCsv(array $csvRows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($csvRows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            foreach ($csvRows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveBusiness(): Business
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Business::query()->firstOrFail();
        }

        if ($user->business === null) {
            abort(403, 'No business is assigned to this owner account.');
        }

        return $user->business;
    }

    private function authorizeBusinessAction(): User
    {
        /** @var User $user */
        $user = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($user, $this->business->id);

        if (! $user->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended. Renew at /owner/billing-locked.');
        }

        return $user;
    }
}
