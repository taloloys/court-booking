<?php

namespace App\Livewire\Owner;

use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Models\Business;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class SubscriptionRenewalForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public Business $business;

    public bool $compact = false;

    public string $paymentChannel = 'GCash';

    public int $months = 1;

    public string $notes = '';

    public mixed $proofScreenshot = null;

    public ?string $submitError = null;

    public ?string $submitSuccess = null;

    public function mount(Business $business, bool $compact = false): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $business->id);

        $this->business = $business;
        $this->compact = $compact;
    }

    public function submitProof(SubscriptionService $subscriptionService): void
    {
        $this->submitError = null;
        $this->submitSuccess = null;

        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $this->business->id);

        $this->validate([
            'paymentChannel' => ['required', 'in:GCash,GoTyme,MariBank'],
            'months' => ['required', 'integer', 'in:1,2,3,6,12'],
            'proofScreenshot' => ['required', 'image', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:250'],
        ], [
            'proofScreenshot.required' => 'Attach a screenshot of your GCash, GoTyme, or MariBank transfer.',
        ]);

        $storedPath = $this->proofScreenshot->store('subscription-proofs');
        if (! is_string($storedPath) || $storedPath === '') {
            $this->submitError = 'Unable to save your receipt image right now. Please try again.';

            return;
        }

        try {
            $payment = $subscriptionService->submitOwnerPaymentProof(
                actor: $actor,
                business: $this->business,
                paymentChannel: $this->paymentChannel,
                months: $this->months,
                proofPath: $storedPath,
                notes: $this->notes,
            );

            $this->notes = '';
            $this->proofScreenshot = null;
            $this->submitSuccess = "Submitted {$payment->formattedAmount()} ({$payment->payment_channel} receipt screenshot) for Super Admin verification.";
            $this->dispatch('subscription-renewal-submitted');
            $this->dispatch('rally-toast', message: 'Subscription renewal proof submitted for approval.');
        } catch (InvalidArgumentException $e) {
            Storage::disk()->delete($storedPath);
            $this->submitError = $e->getMessage();
        } catch (\Throwable $e) {
            Storage::disk()->delete($storedPath);
            report($e);
            $this->submitError = 'Something went wrong while submitting your renewal proof. Please try again.';
        }
    }

    public function render(): View
    {
        /** @var User $actor */
        $actor = auth()->user();
        EnsureOwnerHasBusinessAccess::assertCanManageBusiness($actor, $this->business->id);

        $recentPayments = $this->business->subscriptionPayments()
            ->latest('id')
            ->limit(5)
            ->get();

        return view('livewire.owner.subscription-renewal-form', [
            'recentPayments' => $recentPayments,
            'expectedAmount' => $this->months * 700,
        ]);
    }
}
