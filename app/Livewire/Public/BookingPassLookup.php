<?php

namespace App\Livewire\Public;

use App\Enums\BookingType;
use App\Models\Booking;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Find My Booking Pass | myreservation.space')]
class BookingPassLookup extends Component
{
    public string $bookingCode = '';

    public ?string $lookupError = null;

    public function findPass(): mixed
    {
        $this->lookupError = null;

        $throttleKey = 'public:pass-lookup:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 15)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->lookupError = "Too many lookup attempts. Please wait {$seconds} seconds and try again.";

            return null;
        }
        RateLimiter::hit($throttleKey, 60);

        $code = strtoupper(trim($this->bookingCode));

        if ($code === '') {
            $this->lookupError = 'Enter your booking code (e.g. RL-20261203-X8F2K9).';

            return null;
        }

        $booking = Booking::query()
            ->where('booking_code', $code)
            ->where('booking_type', BookingType::Standard->value)
            ->first();

        if ($booking === null) {
            $this->lookupError = "No booking pass found for code {$code}. Check the code and try again.";

            return null;
        }

        NotificationService::trackGuestBookingCode($booking->booking_code);

        return $this->redirectRoute('bookings.pass', ['booking' => $booking->booking_code]);
    }

    public function render(): View
    {
        $recentCode = session('rally.last_booking_code');
        $recentBooking = is_string($recentCode) && $recentCode !== ''
            ? Booking::query()
                ->with(['business', 'slots.bookableUnit'])
                ->where('booking_code', $recentCode)
                ->where('booking_type', BookingType::Standard->value)
                ->first()
            : null;

        return view('livewire.public.booking-pass-lookup', [
            'recentBooking' => $recentBooking,
        ]);
    }
}
