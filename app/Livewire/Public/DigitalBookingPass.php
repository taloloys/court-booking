<?php

namespace App\Livewire\Public;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingStateException;
use App\Models\Booking;
use App\Services\QrCodeGenerator;
use App\Services\SlotBookingService;
use App\Support\PhoneNormalizer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class DigitalBookingPass extends Component
{
    public Booking $booking;

    public bool $confirmingCancel = false;

    public ?string $actionError = null;

    public function mount(Booking $booking): void
    {
        $this->booking = $booking->load(['venue', 'slots.court']);
        session()->put('rally.last_booking_code', $this->booking->booking_code);
    }

    public function refreshPass(): void
    {
        $this->booking->refresh()->load(['venue', 'slots.court']);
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
                reason: 'Player self-cancelled via Digital Booking Pass',
            );
            $this->confirmingCancel = false;
            $this->dispatch('rally-toast', message: 'Booking cancelled and court slot released.');
        } catch (InvalidBookingStateException $e) {
            $this->actionError = $e->getMessage();
            $this->confirmingCancel = false;
        }
    }

    public function render(QrCodeGenerator $qrCodeGenerator): View
    {
        $this->booking->loadMissing(['venue', 'slots.court']);

        $passUrl = route('bookings.pass', ['booking' => $this->booking->booking_code]);
        $qrSvg = $qrCodeGenerator->svg($passUrl, 184);

        $firstSlotDate = $this->booking->slots->first()?->date;

        return view('livewire.public.digital-booking-pass', [
            'qrSvg' => $qrSvg,
            'formattedPhone' => PhoneNormalizer::format($this->booking->phone),
            'displayDate' => $firstSlotDate ? $firstSlotDate->format('D, M j, Y') : $this->booking->created_at?->format('D, M j, Y'),
            'canSelfCancel' => in_array($this->booking->status, [BookingStatus::Confirmed, BookingStatus::Waitlisted], true),
        ])->title("Booking Pass {$this->booking->booking_code} | RALLY");
    }
}
