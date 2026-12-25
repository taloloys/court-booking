<?php

namespace App\Livewire\Owner;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PaymentMethod;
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

    public string $customFrom = '';

    public string $customTo = '';

    public string $ledgerFilter = 'all';

    public string $paymentMethodFilter = 'all';

    public string $ledgerSearch = '';

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->authorizeBusinessAction();

        $now = CarbonImmutable::now('Asia/Manila');
        $this->customFrom = $now->startOfMonth()->toDateString();
        $this->customTo = $now->toDateString();
    }

    public function setPeriod(string $period): void
    {
        $allowed = ['today', 'week', 'month', 'last_30_days', 'all_time', 'custom'];
        if (in_array($period, $allowed, true)) {
            $this->period = $period;
            $this->resetPage('ledgerPage');
        }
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

    public function updatingLedgerSearch(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function resetLedgerFilters(): void
    {
        $this->ledgerFilter = 'all';
        $this->paymentMethodFilter = 'all';
        $this->ledgerSearch = '';
        $this->resetPage('ledgerPage');
    }

    public function exportCsv(OwnerReportService $reportService): StreamedResponse
    {
        $this->authorizeBusinessAction();

        $range = $reportService->resolveDateRange($this->period, $this->customFrom, $this->customTo);
        $bookings = $this->buildLedgerQuery($range['start'], $range['end'])->get();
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

        $report = $reportService->buildReport(
            business: $this->business,
            preset: $this->period,
            customFrom: $this->customFrom,
            customTo: $this->customTo,
        );

        $ledgerQuery = $this->buildLedgerQuery(
            $report['range']['start'],
            $report['range']['end'],
        );

        $ledgerSummaryRows = (clone $ledgerQuery)->setEagerLoads([])->get(['status', 'refund_status', 'total_amount']);
        $ledgerTotals = [
            'count' => $ledgerSummaryRows->count(),
            'verified_income' => (float) $ledgerSummaryRows
                ->filter(fn (Booking $b) => $b->status->isSuccessful() && $b->refund_status !== RefundStatus::Approved)
                ->sum('total_amount'),
            'pending_qr' => (float) $ledgerSummaryRows
                ->where('status', BookingStatus::PendingVerification)
                ->sum('total_amount'),
            'refunded' => (float) $ledgerSummaryRows
                ->where('refund_status', RefundStatus::Approved)
                ->sum('total_amount'),
        ];

        $ledgerBookings = $ledgerQuery->paginate(15, ['*'], 'ledgerPage');

        $hasLedgerFilters = $this->ledgerFilter !== 'all'
            || $this->paymentMethodFilter !== 'all'
            || trim($this->ledgerSearch) !== '';

        return view('livewire.owner.owner-reports', [
            'report' => $report,
            'ledgerBookings' => $ledgerBookings,
            'ledgerTotals' => $ledgerTotals,
            'hasLedgerFilters' => $hasLedgerFilters,
            'paymentMethods' => PaymentMethod::cases(),
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Income & Activity Reports — {$this->business->name} | myreservation.space",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function buildLedgerQuery(?CarbonImmutable $start, ?CarbonImmutable $end): Builder
    {
        $query = Booking::query()
            ->with(['slots.bookableUnit'])
            ->where('business_id', $this->business->id)
            ->where(function (Builder $q): void {
                $q->where('booking_type', '!=', BookingType::GroupSession->value)
                    ->orWhere('phone', '!=', 'OPEN-PLAY');
            })
            ->latest('created_at');

        if ($start !== null && $end !== null) {
            $appTimezone = config('app.timezone', 'Asia/Manila');
            $query->whereBetween('created_at', [
                $start->timezone($appTimezone),
                $end->timezone($appTimezone),
            ]);
        }

        if ($this->paymentMethodFilter !== 'all' && PaymentMethod::tryFrom($this->paymentMethodFilter) !== null) {
            $query->where('payment_method', $this->paymentMethodFilter);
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
