<?php

namespace App\Console\Commands;

use App\Services\SlotBookingService;
use Illuminate\Console\Command;

class ReleaseExpiredBookingHolds extends Command
{
    protected $signature = 'bookings:release-expired-holds';

    protected $description = 'Expire unpaid payment holds past their hold window and release their slot locks.';

    public function handle(SlotBookingService $bookingService): int
    {
        $released = $bookingService->releaseExpiredHolds();

        $this->info("Released {$released} expired booking hold(s).");

        return self::SUCCESS;
    }
}
