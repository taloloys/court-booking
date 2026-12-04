<?php

namespace App\Livewire\Public;

use App\Models\Booking;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Find My Booking Pass | myreservation.store')]
class BookingPassLookup extends Component
{
    public string $bookingCode = '';

    public ?string $lookupError = null;

    public function findPass(): mixed
    {
        $this->lookupError = null;
        $code = strtoupper(trim($this->bookingCode));

        if ($code === '') {
            $this->lookupError = 'Enter your booking code (e.g. RL-20261203-X8F2K9).';

            return null;
        }

        $booking = Booking::query()->where('booking_code', $code)->first();

        if ($booking === null) {
            $this->lookupError = "No booking pass found for code {$code}. Check the code and try again.";

            return null;
        }

        return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
    }

    public function render(): View
    {
        $recentCode = session('rally.last_booking_code');
        $recentBooking = is_string($recentCode) && $recentCode !== ''
            ? Booking::query()->with(['business', 'slots.bookableUnit'])->where('booking_code', $recentCode)->first()
            : null;

        return view('livewire.public.booking-pass-lookup', [
            'recentBooking' => $recentBooking,
        ]);
    }
}
