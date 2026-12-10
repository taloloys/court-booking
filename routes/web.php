<?php

use App\Http\Controllers\Account\UserThemePreferenceController;
use App\Http\Controllers\Admin\SubscriptionPaymentProofController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Owner\BookingPaymentProofController;
use App\Http\Controllers\Owner\SubscriptionPaymentProofController as OwnerSubscriptionPaymentProofController;
use App\Livewire\Account\UserProfile;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\AdminReports;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerCheckIn;
use App\Livewire\Owner\OwnerPayments;
use App\Livewire\Owner\OwnerReports;
use App\Livewire\Owner\OwnerSessionConsole;
use App\Livewire\Owner\OwnerSessions;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Owner\OwnerStaff;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Livewire\Public\GroupSessionBoard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Portal 1 — Public Multi-Industry Discovery & Slot Booking
Route::livewire('/', BusinessDirectory::class)->name('businesses.index');
Route::redirect('/for-business', '/#for-business-owners', 301)->name('for-business');
Route::livewire('/b/{business:slug}', BusinessSlotBooking::class)->name('businesses.show');
Route::get('/venues/{slug}', function (Request $request, string $slug) {
    $query = $request->getQueryString();
    $target = route('businesses.show', ['business' => $slug]);

    return redirect($query ? "{$target}?{$query}" : $target, 301);
})->name('venues.show.legacy');

Route::redirect('/pass', '/#booking-pass', 301)->name('bookings.lookup');
Route::livewire('/bookings/{booking:booking_code}', DigitalBookingPass::class)
    ->middleware('throttle:40,1')
    ->name('bookings.pass');

// Live Pickleball Open Play & Group Session Board
Route::livewire('/sessions/{session:slug}', GroupSessionBoard::class)->name('sessions.show');
Route::livewire('/open-play/{session:slug}', GroupSessionBoard::class)->name('open-play.show');

// Staff Authentication & Self-Hosted ALTCHA Proof-of-Work Challenge
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::get('/login/captcha/challenge', [AuthenticatedSessionController::class, 'captchaChallenge'])
    ->middleware('throttle:40,1')
    ->name('login.captcha.challenge');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::post('/preferences/theme', [UserThemePreferenceController::class, 'update'])
    ->middleware(['auth', 'user.active', 'throttle:60,1'])
    ->name('preferences.theme.update');
Route::post('/preferences/public-landing-theme', [UserThemePreferenceController::class, 'updatePublicLanding'])
    ->middleware(['auth', 'user.active', 'role:super_admin', 'throttle:60,1'])
    ->name('preferences.theme.public-landing');

// Portal 2 — Business Owner & Staff Companion (Role + Business Isolation + SaaS Subscription Cutoff Gate)
Route::prefix('owner')
    ->name('owner.')
    ->middleware(['auth', 'user.active', 'role:business_owner,business_staff,super_admin', 'owner.business'])
    ->group(function () {
        Route::view('/billing-locked', 'owner.billing-locked')->name('billing-locked');
        Route::get('/manual', function () {
            $path = public_path('docs/business-owner-manual.pdf');
            abort_unless(is_file($path), 404);

            return response()->download($path, 'myreservation-space-business-owner-manual.pdf', [
                'Content-Type' => 'application/pdf',
            ]);
        })->name('manual');

        Route::middleware(['business.subscription'])->group(function () {
            Route::livewire('/', OwnerAgenda::class)->name('agenda');
            Route::livewire('/profile', UserProfile::class)->name('profile');
            Route::livewire('/check-in', OwnerCheckIn::class)
                ->middleware('staff.permission:check_in')
                ->name('check-in');
            Route::livewire('/sessions', OwnerSessions::class)
                ->middleware('staff.permission:host_open_play')
                ->name('sessions');
            Route::livewire('/sessions/{session}', OwnerSessionConsole::class)
                ->middleware('staff.permission:host_open_play')
                ->name('sessions.show');
            Route::get('/bookings/{booking}/payment-proof', [BookingPaymentProofController::class, 'show'])
                ->middleware('staff.permission:verify_qr_payments')
                ->name('bookings.payment-proof');

            Route::middleware(['role:business_owner,super_admin'])->group(function () {
                Route::livewire('/payments', OwnerPayments::class)->name('payments');
                Route::get('/subscription-payments/{payment}/proof', [OwnerSubscriptionPaymentProofController::class, 'show'])
                    ->name('subscription-payments.proof');
                Route::livewire('/reports', OwnerReports::class)->name('reports');
                Route::livewire('/settings', OwnerSettings::class)->name('settings');
                Route::livewire('/staff', OwnerStaff::class)->name('staff');
            });
        });
    });

// Portal 3 — Super Admin Console
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'user.active', 'role:super_admin'])
    ->group(function () {
        Route::livewire('/', AdminDashboard::class)->name('dashboard');
        Route::livewire('/businesses', BusinessManager::class)->name('businesses');
        Route::livewire('/categories', CategoryManager::class)->name('categories');
        Route::livewire('/reports', AdminReports::class)->name('reports');
        Route::livewire('/profile', UserProfile::class)->name('profile');
        Route::get('/subscription-payments/{payment}/proof', [SubscriptionPaymentProofController::class, 'show'])
            ->name('subscription-payments.proof');
        Route::redirect('/venues', '/admin/businesses', 301)->name('venues.legacy');
    });
