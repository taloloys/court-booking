<?php

namespace App\Providers;

use App\Http\Middleware\EnsureBusinessSubscriptionActive;
use App\Http\Middleware\EnsureHasStaffPermission;
use App\Http\Middleware\EnsureOwnerHasBusinessAccess;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
            EnsureUserHasRole::class,
            EnsureOwnerHasBusinessAccess::class,
            EnsureBusinessSubscriptionActive::class,
            EnsureHasStaffPermission::class,
        ]);
    }
}
