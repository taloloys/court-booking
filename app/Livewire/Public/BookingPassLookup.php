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
        $trackedCodes = session(NotificationService::SESSION_RECENT_CODES_KEY, []);
        if (! is_array($trackedCodes)) {
            $trackedCodes = [];
        }

        $lastCode = session('rally.last_booking_code');
        if (is_string($lastCode) && trim($lastCode) !== '') {
            array_unshift($trackedCodes, strtoupper(trim($lastCode)));
        }

        $orderedCodes = array_values(array_unique(array_filter(array_map(
            static fn (mixed $code): string => is_string($code) ? strtoupper(trim($code)) : '',
            $trackedCodes
        ))));

        $recentBookings = $orderedCodes !== []
            ? Booking::query()
                ->with(['business', 'slots.bookableUnit'])
                ->whereIn('booking_code', array_slice($orderedCodes, 0, 10))
                ->where('booking_type', BookingType::Standard->value)
                ->get()
                ->sortBy(static fn (Booking $booking): int => (int) array_search($booking->booking_code, $orderedCodes, true))
                ->values()
            : collect();

        return view('livewire.public.booking-pass-lookup', [
            'recentBooking' => $recentBookings->first(),
            'recentBookings' => $recentBookings,
        ]);
    }
}
