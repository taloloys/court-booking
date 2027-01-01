<?php

use App\Http\Controllers\Account\UserThemePreferenceController;
use App\Http\Controllers\Admin\SubscriptionPaymentProofController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Owner\BookingPaymentProofController;
use App\Http\Controllers\Owner\SubscriptionPaymentProofController as OwnerSubscriptionPaymentProofController;
use App\Http\Controllers\Public\PaymentQrController;
use App\Http\Controllers\Public\ShowroomPhotoController;
use App\Livewire\Account\UserProfile;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\AdminMessages;
use App\Livewire\Admin\AdminReports;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerCheckIn;
use App\Livewire\Owner\OwnerMessages;
use App\Livewire\Owner\OwnerPayments;
use App\Livewire\Owner\OwnerReports;
use App\Livewire\Owner\OwnerSessionConsole;
use App\Livewire\Owner\OwnerSessions;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Owner\OwnerShowroom;
use App\Livewire\Owner\OwnerStaff;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Livewire\Public\FacilityShowroom;
use App\Livewire\Public\GroupSessionBoard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Portal 1 — Public Multi-Industry Discovery & Slot Booking
Route::livewire('/', BusinessDirectory::class)->name('businesses.index');
Route::livewire('/showroom', FacilityShowroom::class)->name('showroom.index');
Route::redirect('/for-business', '/#for-business-owners', 301)->name('for-business');
Route::livewire('/b/{business:slug}', BusinessSlotBooking::class)->name('businesses.show');
Route::get('/b/{business:slug}/payment-qr/{method}', [PaymentQrController::class, 'show'])
    ->name('businesses.payment-qr');
Route::get('/b/{business:slug}/showroom/{photoId}', [ShowroomPhotoController::class, 'show'])
    ->name('businesses.showroom-photo');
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
Route::get('/forgot-password', [PasswordResetController::class, 'createLink'])
    ->middleware('guest')
    ->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'storeLink'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'createReset'])
    ->middleware('guest')
    ->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'storeReset'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('password.update');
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
        Route::get('/subscription-payments/{payment}/proof', [OwnerSubscriptionPaymentProofController::class, 'show'])
            ->middleware('role:business_owner,super_admin')
            ->name('subscription-payments.proof');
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
            Route::view('/system-manual', 'owner.system-manual')->name('system-manual');
            Route::livewire('/check-in', OwnerCheckIn::class)
                ->middleware('staff.permission:check_in')
                ->name('check-in');
            Route::livewire('/messages', OwnerMessages::class)->name('messages');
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
                Route::livewire('/reports', OwnerReports::class)->name('reports');
                Route::livewire('/showroom', OwnerShowroom::class)->name('showroom');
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
        Route::livewire('/messages', AdminMessages::class)->name('messages');
        Route::livewire('/profile', UserProfile::class)->name('profile');
        Route::get('/subscription-payments/{payment}/proof', [SubscriptionPaymentProofController::class, 'show'])
            ->name('subscription-payments.proof');
        Route::redirect('/venues', '/admin/businesses', 301)->name('venues.legacy');
    });
