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

    public function approvePayment(int $paymentId, SubscriptionService $subscriptionService): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        abort_unless($actor?->isSuperAdmin(), 403);

        $payment = SubscriptionPayment::query()->with('business')->findOrFail($paymentId);
        $approved = $subscriptionService->approveSubscriptionPayment($actor, $payment);

        $this->dispatch(
            'rally-toast',
            message: "Approved {$approved->formattedAmount()} from {$approved->business?->name} (+{$approved->days_extended} days).",
        );
    }

    public function openRejectModal(int $paymentId): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $payment = SubscriptionPayment::query()->with('business')->findOrFail($paymentId);
        $this->rejectPaymentId = $payment->id;
        $this->rejectPaymentLabel = "{$payment->business?->name} ({$payment->formattedAmount()} · {$payment->payment_channel})";
        $this->rejectionReason = 'Reference number does not match received digital bank transfer.';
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
        $rejected = $subscriptionService->rejectSubscriptionPayment($actor, $payment, $this->rejectionReason);

        $this->closeRejectModal();
        $this->dispatch('rally-toast', message: "Rejected subscription payment for {$rejected->business?->name}.");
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

        $ledgerQuery = SubscriptionPayment::query()
            ->with(['business', 'reviewedBy', 'submittedBy'])
            ->latest('id');

        if ($businessId !== null) {
            $ledgerQuery->where('business_id', $businessId);
        }

        if ($this->ledgerStatusFilter !== 'all' && SubscriptionPaymentStatus::tryFrom($this->ledgerStatusFilter) !== null) {
            $ledgerQuery->where('status', $this->ledgerStatusFilter);
        }

        $range = $report['range'];
        if ($range['start'] !== null && $range['end'] !== null) {
            $startUtc = $range['start']->utc();
            $endUtc = $range['end']->utc();
            $ledgerQuery->where(function ($q) use ($startUtc, $endUtc): void {
                $q->whereBetween('paid_at', [$startUtc, $endUtc])
                    ->orWhere(fn ($sub) => $sub->whereNull('paid_at')->whereBetween('created_at', [$startUtc, $endUtc]));
            });
        }

        $ledgerPayments = $ledgerQuery->paginate(10, ['*'], 'ledgerPage');

        return view('livewire.admin.admin-reports', [
            'businesses' => $businesses,
            'report' => $report,
            'pendingQueue' => $pendingQueue,
            'ledgerPayments' => $ledgerPayments,
        ])->layoutData([
            'portal' => 'admin',
            'title' => 'Reports & Billing — Super Admin | myreservation.store',
            'businessName' => 'All Partner Businesses',
        ]);
    }
}
