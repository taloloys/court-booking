<?php

namespace Tests\Concerns;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Business;
use App\Services\SlotBookingService;
use Illuminate\Support\Str;

trait CreatesConfirmedBookings
{
    /**
     * Reserve slot(s) via the payment-first flow and complete proof submission so the booking is Confirmed.
     *
     * @param  array<int, array{bookable_unit_id: int, date: string, start_time: string, duration_minutes?: int}>  $requestedSlots
     */
    protected function createConfirmedBooking(
        Business $business,
        string $customerName,
        string $phone,
        array $requestedSlots,
        PaymentMethod $paymentMethod = PaymentMethod::GCash,
        ?string $referenceNumber = null,
        string $proofPath = 'payment-proofs/test-receipt.jpg',
    ): Booking {
        $service = app(SlotBookingService::class);
        $wasAutoConfirm = (bool) $business->auto_confirm_bookings;

        if (! $wasAutoConfirm) {
            $business->update(['auto_confirm_bookings' => true]);
        }

        $hold = $service->bookAvailableSlots(
            business: $business->fresh(),
            customerName: $customerName,
            phone: $phone,
            requestedSlots: $requestedSlots,
            paymentMethod: $paymentMethod,
        );

        $confirmed = $service->submitPaymentProof(
            booking: $hold,
            referenceNumber: $referenceNumber ?? 'REF-'.Str::upper(Str::random(10)),
            proofPath: $proofPath,
            paymentMethod: $paymentMethod,
        );

        if (! $wasAutoConfirm) {
            $business->update(['auto_confirm_bookings' => false]);
        }

        if ($confirmed->status !== BookingStatus::Confirmed) {
            $this->fail('Expected helper createConfirmedBooking() to produce a Confirmed booking.');
        }

        return $confirmed;
    }
}
