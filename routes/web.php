<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$frontendVenues = [
    'ormoc-pickleball-hub' => [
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
            [
                'id' => 'c1',
                'name' => 'Court 1',
                'surface' => 'Taraflex Pro · Indoor',
                'slots' => [
                    ['id' => 'c1-16', 'time' => '04:00 PM', 'end' => '05:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'c1-17', 'time' => '05:00 PM', 'end' => '06:00 PM', 'status' => 'booked', 'waitlist_count' => 2, 'meta' => '2 players in waitlist'],
                    ['id' => 'c1-18', 'time' => '06:00 PM', 'end' => '07:00 PM', 'status' => 'available', 'waitlist_count' => 1],
                    ['id' => 'c1-19', 'time' => '07:00 PM', 'end' => '08:00 PM', 'status' => 'booked', 'waitlist_count' => 1, 'meta' => '1 player in waitlist'],
                    ['id' => 'c1-20', 'time' => '08:00 PM', 'end' => '09:00 PM', 'status' => 'walk_in_blocked', 'waitlist_count' => 0],
                    ['id' => 'c1-21', 'time' => '09:00 PM', 'end' => '10:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                ],
            ],
            [
                'id' => 'c2',
                'name' => 'Court 2',
                'surface' => 'Taraflex Pro · Indoor',
                'slots' => [
                    ['id' => 'c2-16', 'time' => '04:00 PM', 'end' => '05:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'c2-17', 'time' => '05:00 PM', 'end' => '06:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'c2-18', 'time' => '06:00 PM', 'end' => '07:00 PM', 'status' => 'booked', 'waitlist_count' => 0, 'meta' => 'Tournament Block'],
                    ['id' => 'c2-19', 'time' => '07:00 PM', 'end' => '08:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'c2-20', 'time' => '08:00 PM', 'end' => '09:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'c2-21', 'time' => '09:00 PM', 'end' => '10:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                ],
            ],
        ],
    ],
    'uptown-pickle-yard-ormoc' => [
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
            [
                'id' => 'p1',
                'name' => 'Court 1',
                'surface' => 'Acrylic Pro · Outdoor',
                'slots' => [
                    ['id' => 'p1-16', 'time' => '04:00 PM', 'end' => '05:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p1-17', 'time' => '05:00 PM', 'end' => '06:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p1-18', 'time' => '06:00 PM', 'end' => '07:00 PM', 'status' => 'booked', 'waitlist_count' => 1, 'meta' => '1 player in waitlist'],
                    ['id' => 'p1-19', 'time' => '07:00 PM', 'end' => '08:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p1-20', 'time' => '08:00 PM', 'end' => '09:00 PM', 'status' => 'walk_in_blocked', 'waitlist_count' => 0],
                    ['id' => 'p1-21', 'time' => '09:00 PM', 'end' => '10:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                ],
            ],
            [
                'id' => 'p2',
                'name' => 'Court 2',
                'surface' => 'Acrylic Pro · Outdoor',
                'slots' => [
                    ['id' => 'p2-16', 'time' => '04:00 PM', 'end' => '05:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p2-17', 'time' => '05:00 PM', 'end' => '06:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p2-18', 'time' => '06:00 PM', 'end' => '07:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p2-19', 'time' => '07:00 PM', 'end' => '08:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p2-20', 'time' => '08:00 PM', 'end' => '09:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                    ['id' => 'p2-21', 'time' => '09:00 PM', 'end' => '10:00 PM', 'status' => 'available', 'waitlist_count' => 0],
                ],
            ],
        ],
    ],
];

$bookingDates = [
    ['day' => 'Sun', 'num' => '29', 'label' => 'Sun, Nov 29, 2026'],
    ['day' => 'Mon', 'num' => '30', 'label' => 'Mon, Nov 30, 2026'],
    ['day' => 'Tue', 'num' => '01', 'label' => 'Tue, Dec 1, 2026'],
    ['day' => 'Wed', 'num' => '02', 'label' => 'Wed, Dec 2, 2026'],
    ['day' => 'Thu', 'num' => '03', 'label' => 'Thu, Dec 3, 2026'],
];

// Portal 1 — Public Player App (Frontend Only)
Route::get('/', fn () => view('public.venues.index', [
    'venues' => array_values($frontendVenues),
]))->name('venues.index');

Route::get('/venues/{slug}', function (string $slug) use ($frontendVenues, $bookingDates) {
    $venue = $frontendVenues[$slug] ?? abort(404);

    return view('public.venues.show', [
        'venue' => $venue,
        'dates' => $bookingDates,
    ]);
})->name('venues.show');

Route::get('/bookings/{code}', function (Request $request, string $code) {
    $isWaitlistSample = str_contains(strtoupper($code), 'W104') || $request->query('state') === 'waitlisted';

    $defaultCourt = $request->query('court', $isWaitlistSample ? 'Court 1' : 'Court 2');
    $defaultTime = $request->query('time', $isWaitlistSample ? '05:00 PM – 06:00 PM' : '07:00 PM – 08:00 PM');

    $slots = [];
    if ($request->filled('slots')) {
        $decoded = json_decode((string) $request->query('slots'), true);
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (is_array($item) && ! empty($item['court']) && ! empty($item['time'])) {
                    $slots[] = [
                        'court' => (string) $item['court'],
                        'time' => (string) $item['time'],
                    ];
                }
            }
        }
    }

    if ($slots === []) {
        $slots[] = ['court' => $defaultCourt, 'time' => $defaultTime];
    }

    $pass = [
        'code' => strtoupper($code),
        'status' => $request->query('state', $isWaitlistSample ? 'waitlisted' : 'confirmed'),
        'queue_position' => (int) $request->query('pos', 1),
        'venue' => $request->query('venue', 'Ormoc Pickleball Hub'),
        'court' => $slots[0]['court'],
        'date' => $request->query('date', 'Sun, Nov 29, 2026'),
        'time' => $slots[0]['time'],
        'slots' => $slots,
        'user' => $request->query('user', $isWaitlistSample ? 'Marco Reyes' : 'Camille Mendoza'),
        'phone' => $request->query('phone', $isWaitlistSample ? '0918 230 4411' : '0917 555 0194'),
    ];

    return view('public.bookings.pass', ['pass' => $pass]);
})->name('bookings.pass');

Route::get('/open-play/{session}', fn (string $session) => view('public.open-play.show', [
    'sessionSlug' => $session,
]))->name('open-play.show');

// Staff Authentication (Frontend Only)
Route::view('/login', 'auth.login')->name('login');

// Portal 2 — Court Owner Companion (Frontend Only)
Route::prefix('owner')->name('owner.')->group(function () {
    Route::view('/', 'owner.agenda')->name('agenda');
    Route::view('/check-in', 'owner.check-in')->name('check-in');
    Route::view('/settings', 'owner.settings')->name('settings');
});

// Portal 3 — Super Admin Console (Frontend Only)
Route::prefix('admin')->name('admin.')->group(function () use ($frontendVenues) {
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
        'venues' => array_values($frontendVenues),
    ]))->name('venues');
});
