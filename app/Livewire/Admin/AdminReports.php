<?php

namespace App\Livewire\Admin;

use App\Enums\SubscriptionPaymentStatus;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\AdminReportService;
use App\Services\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.staff')]
class AdminReports extends Component
{
    use WithPagination;

    #[Url(except: 'month')]
    public string $period = 'month';

    public string $customFrom = '';

    public string $customTo = '';

    public string $businessFilter = 'all';

    public string $ledgerStatusFilter = 'all';

    public string $ledgerChannelFilter = 'all';

    public string $ledgerSearch = '';

    // Reject Subscription Payment Modal
    public bool $showRejectModal = false;

    public ?int $rejectPaymentId = null;

    public string $rejectPaymentLabel = '';

    public string $rejectionReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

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

    public function updatingBusinessFilter(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingLedgerStatusFilter(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingLedgerChannelFilter(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function updatingLedgerSearch(): void
    {
        $this->resetPage('ledgerPage');
    }

    public function resetLedgerFilters(): void
    {
        $this->ledgerStatusFilter = 'all';
        $this->ledgerChannelFilter = 'all';
        $this->ledgerSearch = '';
        $this->resetPage('ledgerPage');
    }

    public function approvePayment(int $paymentId, SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $payment = SubscriptionPayment::query()->with('business')->findOrFail($paymentId);

        try {
            $approved = $subscriptionService->approveSubscriptionPayment($actor, $payment);
            $this->dispatch(
                'myres-toast',
                message: "Approved {$approved->formattedAmount()} from {$approved->business?->name} (+{$approved->days_extended} days).",
            );
        } catch (\InvalidArgumentException $e) {
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function openRejectModal(int $paymentId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $payment = SubscriptionPayment::query()->with('business')->findOrFail($paymentId);
        $this->rejectPaymentId = $payment->id;
        $this->rejectPaymentLabel = "{$payment->business?->name} ({$payment->formattedAmount()} · {$payment->payment_channel})";
        $this->rejectionReason = 'Uploaded screenshot does not match received digital bank transfer.';
        $this->showRejectModal = true;
    }

    public function closeRejectModal(): void
    {
        $this->showRejectModal = false;
        $this->rejectPaymentId = null;
        $this->rejectPaymentLabel = '';
        $this->rejectionReason = '';
    }

    public function confirmRejectPayment(SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        if ($this->rejectPaymentId === null) {
            return;
        }

        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $payment = SubscriptionPayment::query()->findOrFail($this->rejectPaymentId);

        try {
            $rejected = $subscriptionService->rejectSubscriptionPayment($actor, $payment, $this->rejectionReason);
            $this->closeRejectModal();
            $this->dispatch('myres-toast', message: "Rejected subscription payment for {$rejected->business?->name}.");
        } catch (\InvalidArgumentException $e) {
            $this->closeRejectModal();
            $this->dispatch('myres-toast', message: $e->getMessage());
        }
    }

    public function exportCsv(AdminReportService $reportService): StreamedResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $businessId = $this->businessFilter !== 'all' ? (int) $this->businessFilter : null;
        $report = $reportService->buildReport(
            preset: $this->period,
            customFrom: $this->customFrom,
            customTo: $this->customTo,
            businessId: $businessId,
        );
        $csvRows = $reportService->exportCsvRows($report);
        $filename = 'myreservation-admin-report-'.CarbonImmutable::now('Asia/Manila')->format('Y-m-d').'.csv';

        return $this->streamCsv($csvRows, $filename);
    }

    public function exportLedgerCsv(AdminReportService $reportService): StreamedResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $businessId = $this->businessFilter !== 'all' ? (int) $this->businessFilter : null;
        $range = $reportService->resolveDateRange($this->period, $this->customFrom, $this->customTo);
        $payments = $this->buildLedgerQuery($businessId, $range)->get();
        $csvRows = $reportService->exportLedgerCsvRows($payments);
        $filename = 'myreservation-saas-payment-ledger-'.CarbonImmutable::now('Asia/Manila')->format('Y-m-d').'.csv';

        return $this->streamCsv($csvRows, $filename);
    }

    public function render(AdminReportService $reportService): View
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $businesses = Business::query()->orderBy('name')->get(['id', 'name']);
        $businessId = $this->businessFilter !== 'all' ? (int) $this->businessFilter : null;

        $report = $reportService->buildReport(
            preset: $this->period,
            customFrom: $this->customFrom,
            customTo: $this->customTo,
            businessId: $businessId,
        );

        $pendingQueue = SubscriptionPayment::query()
            ->with(['business.owners', 'submittedBy'])
            ->where('status', SubscriptionPaymentStatus::Pending->value)
            ->latest('id')
            ->get();

        $ledgerQuery = $this->buildLedgerQuery($businessId, $report['range']);

        // Single-query SQL aggregate for filtered ledger totals (avoids hydrating full Eloquent models)
        $ledgerSummaryRow = (clone $ledgerQuery)
            ->setEagerLoads([])
            ->reorder()
            ->toBase()
            ->selectRaw(
                'COUNT(*) as total_count,
                COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as approved_amount,
                COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as pending_amount,
                COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as rejected_amount,
                COALESCE(SUM(CASE WHEN status = ? THEN days_extended ELSE 0 END), 0) as days_extended',
                [
                    SubscriptionPaymentStatus::Approved->value,
                    SubscriptionPaymentStatus::Pending->value,
                    SubscriptionPaymentStatus::Rejected->value,
                    SubscriptionPaymentStatus::Approved->value,
                ],
            )
            ->first();

        $ledgerTotals = [
            'count' => (int) ($ledgerSummaryRow->total_count ?? 0),
            'approved_amount' => (float) ($ledgerSummaryRow->approved_amount ?? 0),
            'pending_amount' => (float) ($ledgerSummaryRow->pending_amount ?? 0),
            'rejected_amount' => (float) ($ledgerSummaryRow->rejected_amount ?? 0),
            'days_extended' => (int) ($ledgerSummaryRow->days_extended ?? 0),
        ];

        $ledgerPayments = $ledgerQuery->paginate(10, ['*'], 'ledgerPage');

        $hasLedgerFilters = $this->ledgerStatusFilter !== 'all'
            || $this->ledgerChannelFilter !== 'all'
            || trim($this->ledgerSearch) !== '';

        return view('livewire.admin.admin-reports', [
            'businesses' => $businesses,
            'report' => $report,
            'pendingQueue' => $pendingQueue,
            'ledgerPayments' => $ledgerPayments,
            'ledgerTotals' => $ledgerTotals,
            'hasLedgerFilters' => $hasLedgerFilters,
            'paymentChannels' => AdminReportService::paymentChannels(),
        ])->layoutData([
            'portal' => 'admin',
            'title' => 'Reports & Billing — Super Admin | myreservation.space',
            'businessName' => 'All Partner Businesses',
        ]);
    }

    /**
     * @param  array{preset: string, label: string, start: ?CarbonImmutable, end: ?CarbonImmutable}  $range
     * @return Builder<SubscriptionPayment>
     */
    private function buildLedgerQuery(?int $businessId, array $range): Builder
    {
        $query = SubscriptionPayment::query()
            ->with(['business', 'reviewedBy', 'submittedBy'])
            ->latest('id');

        if ($businessId !== null) {
            $query->where('business_id', $businessId);
        }

        if ($this->ledgerStatusFilter !== 'all' && SubscriptionPaymentStatus::tryFrom($this->ledgerStatusFilter) !== null) {
            $query->where('status', $this->ledgerStatusFilter);
        }

        if ($this->ledgerChannelFilter !== 'all' && in_array($this->ledgerChannelFilter, AdminReportService::paymentChannels(), true)) {
            $query->whereRaw('LOWER(payment_channel) = ?', [mb_strtolower($this->ledgerChannelFilter)]);
        }

        $trimmedSearch = trim($this->ledgerSearch);
        if ($trimmedSearch !== '') {
            $like = '%'.mb_strtolower($trimmedSearch).'%';
            $query->where(function (Builder $q) use ($like): void {
                $q->whereRaw('LOWER(payment_channel) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(notes, '')) LIKE ?", [$like])
                    ->orWhereHas('business', fn (Builder $bq) => $bq->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        if ($range['start'] !== null && $range['end'] !== null) {
            $appTimezone = config('app.timezone', 'Asia/Manila');
            $startLocal = $range['start']->timezone($appTimezone);
            $endLocal = $range['end']->timezone($appTimezone);
            $query->where(function (Builder $q) use ($startLocal, $endLocal): void {
                $q->whereBetween('paid_at', [$startLocal, $endLocal])
                    ->orWhere(fn (Builder $sub) => $sub->whereNull('paid_at')->whereBetween('created_at', [$startLocal, $endLocal]));
            });
        }

        return $query;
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
}
