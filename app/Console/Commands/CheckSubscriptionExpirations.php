<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class CheckSubscriptionExpirations extends Command
{
    protected $signature = 'subscriptions:check-expirations';

    protected $description = 'Transition overdue trials/subscriptions to the 5-day Past Due grace period, suspend accounts unpaid past grace, and dispatch renewal warnings.';

    public function handle(SubscriptionService $subscriptionService): int
    {
        $count = $subscriptionService->expireOverdueSubscriptions();

        $this->info("Suspended {$count} expired business subscription(s).");

        return self::SUCCESS;
    }
}
