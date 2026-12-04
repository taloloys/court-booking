<?php

namespace App\Livewire\Public;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Exceptions\DuplicatePaymentReferenceException;
use App\Exceptions\InvalidBookingStateException;
use App\Models\Booking;
use App\Services\QrCodeGenerator;
use App\Services\SlotBookingService;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class DigitalBookingPass extends Component
{
    use WithFileUploads;

    public Booking $booking;

    public bool $confirmingCancel = false;

    public ?string $actionError = null;

    public string $paymentReferenceNumber = '';

    public mixed $paymentProof = null;

    public ?string $paymentSuccess = null;

    public function mount(Booking $booking): void
    {
        if ($booking->booking_type !== BookingType::Standard) {
            abort(404);
        }

        $this->booking = $booking->load(['business', 'slots.bookableUnit']);
        $this->paymentReferenceNumber = (string) ($this->booking->payment_reference_number ?? '');
        session()->put('rally.last_booking_code', $this->booking->booking_code);
    }

    public function refreshPass(): void
    {
        $this->booking->refresh()->load(['business', 'slots.bookableUnit']);
    }

    public function submitPaymentProof(SlotBookingService $bookingService): void
    {
        $this->actionError = null;
        $this->paymentSuccess = null;

        $throttleKey = 'public:payment-proof:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->actionError = "Too many payment proof attempts. Please try again in {$seconds} seconds.";

            return;
        }
        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'paymentReferenceNumber' => ['required', 'string', 'min:4', 'max:80'],
            'paymentProof' => ['nullable', 'image', 'max:4096'],
        ], [
            'paymentReferenceNumber.required' => 'Enter the GCash or Maya transaction reference number.',
            'paymentReferenceNumber.min' => 'Reference number looks too short.',
        ]);

        $this->booking->refresh();
        if ($this->booking->status !== BookingStatus::PendingVerification || $this->booking->isHoldExpired()) {
            $this->paymentProof = null;
            $this->actionError = 'Payment proof can only be submitted while your verification hold is active.';

            return;
        }

        $previousProofPath = $this->booking->payment_proof_path;
        $storedPath = null;
        if ($this->paymentProof !== null) {
            $storedPath = $this->paymentProof->store('payment-proofs', 'local');
        }

        try {
            $this->booking = $bookingService->submitPaymentProof(
                booking: $this->booking,
                referenceNumber: $this->paymentReferenceNumber,
                proofPath: $storedPath,
            );

            if ($storedPath !== null && $previousProofPath !== null && $previousProofPath !== $storedPath) {
                Storage::disk('local')->delete($previousProofPath);
            }

            $this->paymentProof = null;
            $this->paymentSuccess = 'Payment proof submitted! The business owner will verify and confirm your booking shortly.';
            $this->dispatch('rally-toast', message: 'Payment proof submitted for verification.');
        } catch (DuplicatePaymentReferenceException|InvalidBookingStateException $e) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }
            $this->actionError = $e->getMessage();
        }
    }

    public function startCancel(): void
    {
        $this->actionError = null;
        $this->confirmingCancel = true;
    }

    public function abortCancel(): void
    {
        $this->confirmingCancel = false;
        $this->actionError = null;
    }

    public function confirmCancel(SlotBookingService $bookingService): void
    {
        $this->actionError = null;

        try {
            $this->booking = $bookingService->cancelOrMarkNoShow(
                booking: $this->booking,
                actor: null,
                newStatus: BookingStatus::Cancelled,
                reason: 'Customer self-cancelled via Digital Booking Pass',
            );
            $this->confirmingCancel = false;
            $this->dispatch('rally-toast', message: 'Booking cancelled and slot released.');
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
            $this->confirmingCancel = false;
        }
    }

    public function render(QrCodeGenerator $qrCodeGenerator): View
    {
        $this->booking->loadMissing(['business', 'slots.bookableUnit']);

        $passUrl = route('bookings.pass', ['booking' => $this->booking->booking_code]);
        $qrSvg = $qrCodeGenerator->svg($passUrl, 184);

        $firstSlotDate = $this->booking->slots->first()?->date;

        return view('livewire.public.digital-booking-pass', [
            'qrSvg' => $qrSvg,
            'formattedPhone' => PhoneNormalizer::format($this->booking->phone),
            'displayDate' => $firstSlotDate ? $firstSlotDate->format('D, M j, Y') : $this->booking->created_at?->format('D, M j, Y'),
            'canSelfCancel' => $this->booking->booking_type === BookingType::Standard
                && in_array($this->booking->status, [
                    BookingStatus::PendingVerification,
                    BookingStatus::Confirmed,
                    BookingStatus::Waitlisted,
                ], true),
        ])->title("Booking Pass {$this->booking->booking_code} | myreservation.store");
    }
}
