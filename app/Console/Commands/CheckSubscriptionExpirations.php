<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class CheckSubscriptionExpirations extends Command
{
    protected $signature = 'subscriptions:check-expirations';

    protected $description = 'Automatically suspend businesses whose 30-day trial or monthly subscription has expired.';

    public function handle(SubscriptionService $subscriptionService): int
    {
        $count = $subscriptionService->expireOverdueSubscriptions();

        $this->info("Suspended {$count} expired business subscription(s).");

        return self::SUCCESS;
    }
}
