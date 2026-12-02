<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Livewire\Public\BookingPassLookup;
use App\Livewire\Public\DigitalBookingPass;
use App\Livewire\Public\VenueDirectory;
use App\Livewire\Public\VenueSlotBooking;
use Illuminate\Support\Facades\Route;

// Portal 1 — Public Player App (Livewire 4 + Real Database)
Route::livewire('/', VenueDirectory::class)->name('venues.index');
Route::livewire('/venues/{venue:slug}', VenueSlotBooking::class)->name('venues.show');
Route::livewire('/pass', BookingPassLookup::class)->name('bookings.lookup');
Route::livewire('/bookings/{booking:booking_code}', DigitalBookingPass::class)->name('bookings.pass');

// Phase E Preview — Community Open Play (upgraded to Livewire in Phase E)
Route::get('/open-play/{session}', fn (string $session) => view('public.open-play.show', [
    'sessionSlug' => $session,
]))->name('open-play.show');

// Staff Authentication
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Portal 2 — Court Owner Companion (Protected by role + venue isolation; Livewire in Phase D)
Route::prefix('owner')
    ->name('owner.')
    ->middleware(['auth', 'role:court_owner,super_admin', 'owner.venue'])
    ->group(function () {
        Route::view('/', 'owner.agenda')->name('agenda');
        Route::view('/check-in', 'owner.check-in')->name('check-in');
        Route::view('/settings', 'owner.settings')->name('settings');
    });

// Portal 3 — Super Admin Console (Protected by super_admin role; Livewire in Phase D)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:super_admin'])
    ->group(function () {
        Route::get('/', fn () => view('admin.dashboard', [
            'bookings' => [
                ['code' => 'CP-20261129-M3K1', 'venue_key' => 'ormoc-pickleball-hub', 'venue' => 'Ormoc Pickleball Hub', 'court' => 'Court 1', 'slot' => '05:00 PM', 'user' => 'Ana Santos', 'filter_status' => 'confirmed', 'pill_variant' => 'confirmed', 'status_label' => 'Confirmed', 'meta' => '2 queued'],
                ['code' => 'CP-20261129-W104', 'venue_key' => 'ormoc-pickleball-hub', 'venue' => 'Ormoc Pickleball Hub', 'court' => 'Court 1', 'slot' => '05:00 PM', 'user' => 'Marco Reyes', 'filter_status' => 'waitlisted', 'pill_variant' => 'waitlisted', 'status_label' => 'Waitlist #1', 'meta' => 'Per-slot queue'],
                ['code' => 'CP-20261129-R8P2', 'venue_key' => 'ormoc-pickleball-hub', 'venue' => 'Ormoc Pickleball Hub', 'court' => 'Court 1', 'slot' => '07:00 PM', 'user' => 'Diego Navarro', 'filter_status' => 'checked_in', 'pill_variant' => 'checked_in', 'status_label' => 'Checked In', 'meta' => 'QR Verified'],
                ['code' => 'CP-20261129-T700', 'venue_key' => 'ormoc-pickleball-hub', 'venue' => 'Ormoc Pickleball Hub', 'court' => 'Court 2', 'slot' => '06:00 PM', 'user' => 'Ormoc Open Doubles', 'filter_status' => 'tournament', 'pill_variant' => 'tournament', 'status_label' => 'Tournament', 'standings_url' => 'https://standings.rally.app/ormoc-doubles-2026', 'meta' => ''],
                ['code' => 'WI-20261129-001', 'venue_key' => 'ormoc-pickleball-hub', 'venue' => 'Ormoc Pickleball Hub', 'court' => 'Court 1', 'slot' => '08:00 PM', 'user' => 'On-Site Walk-In', 'filter_status' => 'walk_in', 'pill_variant' => 'walk_in', 'status_label' => 'Walk-In Block', 'meta' => 'Caretaker Desk'],
                ['code' => 'CP-20261129-B2A8', 'venue_key' => 'uptown-pickle-yard-ormoc', 'venue' => 'Uptown Pickle Yard Ormoc', 'court' => 'Court 1', 'slot' => '06:00 PM', 'user' => 'Jerome Bautista', 'filter_status' => 'confirmed', 'pill_variant' => 'confirmed', 'status_label' => 'Confirmed', 'meta' => '1 queued'],
            ],
            'auditLogs' => [
                ['action' => 'walk_in.blocked', 'time' => '5:12 PM', 'detail' => 'Blocked Court 1 (08:00 PM) for physical walk-in', 'actor' => 'Court Owner · Ormoc Pickleball Hub'],
                ['action' => 'booking.checked_in', 'time' => '4:58 PM', 'detail' => 'Verified QR pass CP-20261129-R8P2 (Diego Navarro)', 'actor' => 'Court Owner · Ormoc Pickleball Hub'],
                ['action' => 'booking.cancelled', 'time' => '4:40 PM', 'detail' => 'Player released Court 1 (06:00 PM) — #1 waitlist ready', 'actor' => 'Public Player Self-Cancel'],
                ['action' => 'tournament.linked', 'time' => '3:15 PM', 'detail' => 'Attached Live Standings bridge URL to Court 2 Tournament Block', 'actor' => 'Super Admin'],
                ['action' => 'venue.updated', 'time' => '1:05 PM', 'detail' => 'Confirmed daily anti-hoarding cap: 2 hrs/player/day', 'actor' => 'Super Admin'],
            ],
        ]))->name('dashboard');

        Route::get('/venues', fn () => view('admin.venues', [
            'venues' => [
                [
                    'slug' => 'ormoc-pickleball-hub',
                    'name' => 'Ormoc Pickleball Hub',
                    'environment' => 'indoor',
                    'environment_label' => 'Indoor',
                    'surface' => 'Taraflex Pro',
                    'address' => 'Real St., Ormoc City, Leyte',
                    'phone' => '0917 800 1122',
                    'hours' => '06:00 AM – 10:00 PM',
                    'max_daily_hours' => 2,
                    'court_count' => 2,
                    'open_slots_today' => 8,
                    'owner_email' => 'owner@ormocpickleballhub.ph',
                    'description' => 'Rain-or-shine indoor pickleball hub in Ormoc City with high ceilings, tournament-grade Taraflex surfaces, instant slot booking, and Friday night open-play paddle queues.',
                    'courts' => [
                        ['id' => 'c1', 'name' => 'Court 1', 'surface' => 'Taraflex Pro · Indoor'],
                        ['id' => 'c2', 'name' => 'Court 2', 'surface' => 'Taraflex Pro · Indoor'],
                    ],
                ],
                [
                    'slug' => 'uptown-pickle-yard-ormoc',
                    'name' => 'Uptown Pickle Yard Ormoc',
                    'environment' => 'outdoor',
                    'environment_label' => 'Outdoor',
                    'surface' => 'Acrylic Pro',
                    'address' => 'Brgy. Cogon Combado, Ormoc City, Leyte',
                    'phone' => '0917 800 3344',
                    'hours' => '06:00 AM – 10:00 PM',
                    'max_daily_hours' => 2,
                    'court_count' => 2,
                    'open_slots_today' => 10,
                    'owner_email' => 'owner@uptownpickleyard.ph',
                    'description' => 'Community outdoor pickleball yard in uptown Ormoc featuring cushioned pro-grade acrylic hard courts, stadium LED lighting, open-play nights, and fair per-slot waitlists.',
                    'courts' => [
                        ['id' => 'p1', 'name' => 'Court 1', 'surface' => 'Acrylic Pro · Outdoor'],
                        ['id' => 'p2', 'name' => 'Court 2', 'surface' => 'Acrylic Pro · Outdoor'],
                    ],
                ],
            ],
        ]))->name('venues');
    });
