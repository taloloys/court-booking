<?php

use App\Models\UserNotification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:release-expired-holds')
    ->everyMinute()
    ->timezone('Asia/Manila')
    ->onOneServer();

Schedule::command('subscriptions:check-expirations')
    ->dailyAt('00:05')
    ->timezone('Asia/Manila')
    ->onOneServer();

Schedule::call(static function (): void {
    UserNotification::query()
        ->whereNull('user_id')
        ->where('created_at', '<', now()->subDays(30))
        ->delete();
})
    ->name('notifications:prune-old-guest-rows')
    ->dailyAt('02:30')
    ->timezone('Asia/Manila')
    ->onOneServer();
