<?php

namespace App\Livewire\Owner;

use App\Enums\PaymentMethod;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.staff')]
class OwnerSettings extends Component
{
    public Business $business;

    public string $operatingOpenTime = '06:00';

    public string $operatingCloseTime = '22:00';

    public int $maxDailyHoursPerCustomer = 2;

    public string $unitLabel = 'Unit';

    public string $sessionLabel = 'Group Session';

    public bool $groupSessionsEnabled = false;

    public string $rules = '';

    // Direct-to-Owner Payment & Anti-Ghosting Controls
    public bool $autoConfirmBookings = true;

    public int $paymentHoldMinutes = 15;

    public string $gcashAccountName = '';

    public string $gcashAccountNumber = '';

    /** @var array<int, string> */
    public array $acceptedPaymentMethods = ['on_site'];

    /** @var array<int, array{id: int, name: string, rate: float, is_active: bool}> */
    public array $unitsState = [];

    public ?string $saveMessage = null;

    public function mount(): void
    {
        $this->business = $this->resolveBusiness();
        $this->loadFromBusiness();
    }

    public function saveSettings(AuditLogger $auditLogger): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $this->business->id);

        if (! $actor->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended.');
        }

        $this->validate([
            'operatingOpenTime' => ['required', 'date_format:H:i'],
            'operatingCloseTime' => ['required', 'date_format:H:i', 'after:operatingOpenTime'],
            'maxDailyHoursPerCustomer' => ['required', 'integer', 'min:1', 'max:12'],
            'unitLabel' => ['required', 'string', 'min:2', 'max:40'],
            'sessionLabel' => ['required', 'string', 'min:2', 'max:60'],
            'paymentHoldMinutes' => ['required', 'integer', 'min:5', 'max:120'],
            'gcashAccountName' => ['nullable', 'string', 'max:120'],
            'gcashAccountNumber' => ['nullable', 'string', 'max:32'],
            'acceptedPaymentMethods' => ['required', 'array', 'min:1'],
            'unitsState.*.rate' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        $validMethods = array_values(array_intersect(
            $this->acceptedPaymentMethods,
            array_map(static fn (PaymentMethod $m) => $m->value, PaymentMethod::cases()),
        ));

        if ($validMethods === []) {
            $validMethods = [PaymentMethod::OnSite->value];
        }

        $oldValues = [
            'operating_open_time' => $this->business->operating_open_time,
            'operating_close_time' => $this->business->operating_close_time,
            'max_daily_hours_per_customer' => $this->business->max_daily_hours_per_customer,
            'auto_confirm_bookings' => $this->business->auto_confirm_bookings,
            'payment_hold_minutes' => $this->business->payment_hold_minutes,
        ];

        $this->business->update([
            'operating_open_time' => $this->operatingOpenTime.':00',
            'operating_close_time' => $this->operatingCloseTime.':00',
            'max_daily_hours_per_customer' => $this->maxDailyHoursPerCustomer,
            'unit_label' => trim($this->unitLabel),
            'session_label' => trim($this->sessionLabel),
            'group_sessions_enabled' => $this->groupSessionsEnabled,
            'rules' => trim($this->rules),
            'auto_confirm_bookings' => $this->autoConfirmBookings,
            'payment_hold_minutes' => $this->paymentHoldMinutes,
            'gcash_account_name' => trim($this->gcashAccountName) ?: null,
            'gcash_account_number' => trim($this->gcashAccountNumber) ?: null,
            'accepted_payment_methods' => $validMethods,
        ]);

        foreach ($this->unitsState as $row) {
            BookableUnit::query()
                ->where('business_id', $this->business->id)
                ->whereKey($row['id'])
                ->update([
                    'rate' => (float) $row['rate'],
                    'is_active' => (bool) $row['is_active'],
                ]);
        }

        $auditLogger->log(
            user: $actor,
            business: $this->business,
            action: 'business.settings_updated',
            subject: $this->business->name,
            oldValues: $oldValues,
            newValues: [
                'operating_open_time' => $this->business->operating_open_time,
                'operating_close_time' => $this->business->operating_close_time,
                'max_daily_hours_per_customer' => $this->business->max_daily_hours_per_customer,
                'auto_confirm_bookings' => $this->business->auto_confirm_bookings,
                'payment_hold_minutes' => $this->business->payment_hold_minutes,
            ],
        );

        $this->saveMessage = 'Business settings & payment rules saved.';
        $this->dispatch('rally-toast', message: 'Business settings saved.');
    }

    public function render(): View
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanAccessBusiness($actor, $this->business->id);
        if (! $actor->isSuperAdmin() && $this->business->fresh()->isSubscriptionSuspended()) {
            abort(403, 'Subscription suspended.');
        }

        return view('livewire.owner.owner-settings', [
            'paymentMethods' => PaymentMethod::cases(),
        ])->layoutData([
            'portal' => 'owner',
            'title' => "Settings & Payments — {$this->business->name} | myreservation.store",
            'businessName' => $this->business->name,
            'subscriptionBadge' => $this->business->subscriptionBadgeText(),
        ]);
    }

    private function loadFromBusiness(): void
    {
        $this->operatingOpenTime = substr((string) $this->business->operating_open_time, 0, 5);
        $this->operatingCloseTime = substr((string) $this->business->operating_close_time, 0, 5);
        $this->maxDailyHoursPerCustomer = $this->business->max_daily_hours_per_customer;
        $this->unitLabel = $this->business->unit_label;
        $this->sessionLabel = $this->business->session_label;
        $this->groupSessionsEnabled = (bool) $this->business->group_sessions_enabled;
        $this->rules = (string) ($this->business->rules ?? '');
        $this->autoConfirmBookings = (bool) $this->business->auto_confirm_bookings;
        $this->paymentHoldMinutes = $this->business->payment_hold_minutes;
        $this->gcashAccountName = (string) ($this->business->gcash_account_name ?? '');
        $this->gcashAccountNumber = (string) ($this->business->gcash_account_number ?? '');
        $this->acceptedPaymentMethods = array_map(
            static fn (PaymentMethod $m) => $m->value,
            $this->business->acceptedPaymentMethods(),
        );

        $this->unitsState = $this->business->bookableUnits()
            ->orderBy('name')
            ->get()
            ->map(fn (BookableUnit $unit) => [
                'id' => $unit->id,
                'name' => $unit->name,
                'rate' => (float) $unit->rate,
                'is_active' => (bool) $unit->is_active,
            ])
            ->all();
    }

    private function resolveBusiness(): Business
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return Business::query()->firstOrFail();
        }

        if ($user->business === null) {
            abort(403);
        }

        return $user->business;
    }
}
