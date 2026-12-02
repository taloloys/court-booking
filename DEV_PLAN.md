# RALLY / CourtPass — Complete Pickleball Engineering Development Plan & Checklist

> **Source of Truth:** Always follow [AGENTS.md](./AGENTS.md) for business rules, slot concurrency invariants, queuing mechanics, and architectural constraints.  
> **Reference System Plan:** See [docs/Court_Booking_Platform_System_Plan.md](./docs/Court_Booking_Platform_System_Plan.md) for stakeholder context.  
> **UI/UX & Color Theme Specification:** Always follow [docs/rally_color_theme_rationale.md](./docs/rally_color_theme_rationale.md) (**RALLY** palette: Deep Forest Green `#173F32`, Court Green `#24764E`, Electric Lime `#C8F169`, Warm Ivory `#F4F1E7`, Soft White `#FFFFFF`, Charcoal `#252B28`) combined with the **Onda.fit-inspired UX & layout architecture** defined below.  
> **Completion Gate (Every Milestone):** Run `php artisan test`, `vendor/bin/pint`, and `npm run build` (plus Desktop `1440×900` & Mobile `390×844` visual QA when UI changes) before marking any milestone complete.

---

## UI/UX Reference Architecture (Onda.fit Grammar × RALLY Palette)

Adopt **Onda.fit's** layout ergonomics, elevation grammar, typography hierarchy, and booking/operator interaction flows while strictly preserving the **RALLY** brand palette and **zero-payment Pickleball** business rules:

### Core Interaction & Layout Principles
1. **Two-Layer Cohesion:** Public player discovery (`/`, `/venues/{slug}`) uses dark/light editorial rhythm (`#173F32` Deep Forest hero & bands alternating with `#F4F1E7` Warm Ivory canvas and `#FFFFFF` Soft White cards); staff workspaces (`/owner`, `/admin`) use a clean, low-glare SaaS shell (subtle sidebar `#FAF8F3` framing crisp `#FFFFFF` workspace panels).
2. **Hairline Borders & Architectural Dividers:** Prefer crisp `1px` borders (`border-rally-border` / `border-white/12`) over heavy drop shadows, paired with court-blueprint dividers (`.rally-divider` — `|———————|`) and `tabular-nums` for times, counts, and queue numbers.
3. **Signature Micro-Interactions:**
   - **Inset Arrow-Chip CTAs (`[→]`):** `min-h-12` (`rounded-xl`) buttons with inset `6px`-rounded arrow chip and `--ease-onda` (`cubic-bezier(0.32, 0.72, 0, 1)`) press feedback (`active:scale-[0.98]`).
   - **Floating Dark Pill Docks (`.rally-pill-dock`):** Bottom-center dark forest segmented switchers (`[ Court Grid | Live Timeline ]`, `[ All | Confirmed | Waitlisted | Walk-In | Tournament ]`).
   - **Rounded-Top Bottom Sheets (`.rally-sheet-enter`):** Confirmation, waitlist holds, and registration drawers with drag handle, Escape/backdrop dismissal, and thumb-zone dual CTA bars.
4. **Accessibility & Court-Culture Ergonomics:**
   - Never communicate status by color alone; always pair semantic colors with explicit text labels (`Available`, `Your Pick`, `Booked · Join Queue (#N)`, `Walk-In Blocked`, `Passed`).
   - Always pair **Electric Lime (`#C8F169`)** with dark text (`#173F32` / `#252B28`) for WCAG AA/AAA contrast — never white text on lime.
   - Minimum `44×44px` touch targets on all interactive controls, full-viewport dark editorial mobile drawer on public pages, and thumb-zone bottom tab bar on staff portals.

### Design Token Translation Matrix

| UI Role | Onda.fit Reference Pattern | RALLY Token Treatment |
| :--- | :--- | :--- |
| Dark Editorial Canvas | Deep Midnight Hero / Drawer | **Deep Forest Deep** `#0F2B22` & **Deep Forest** `#173F32` (`rally-forest`, `rally-forest-deep`) |
| Warm Page Canvas | Off-White Editorial Canvas | **Warm Ivory** `#F4F1E7` (`rally-ivory`) |
| Workspace / Card Surface | Pure White on Subtle Neutral Shell | **Soft White** `#FFFFFF` (`rally-surface`) on **Subtle** `#FAF8F3` (`rally-subtle`) / **Warm Ivory** |
| Primary Interactive CTA & Pick | Brand Accent Button & Selected Slot | **Electric Lime** `#C8F169` (`rally-lime`) with **Deep Forest** `#173F32` text |
| Secondary Active / Available | Soft Accent Available Slot | **Court Green** `#24764E` (`rally-court`) & **Available Bg** `#ECF8F1` (`slot-available-bg`) |
| Live Time Line / Urgency | Vibrant Live Timeline Marker | **Electric Lime** `#C8F169` on dark surfaces; **Court Green** `#24764E` or **Amber** `#E09112` on light timelines |
| Waitlist / Needs Attention | Warm Amber Attention Queue | **Slot Waitlist** `#FEF6E4` bg / `#9A4A06` text / `#E09112` border |
| Checked-In / Verified | Verified Desk Status | **Slot Checked** `#EBF3FE` bg / `#1D4ED8` text |
| Walk-In Blocked / Unavailable | Dashed Muted Block | **Slot Blocked** `#E9ECEA` bg / `#55615B` text with subtle dashed border |
| Typography & Numerals | Tight Display Leading + Tabular Nums | `Instrument Sans` + `JetBrains Mono` (Vite Bunny fonts), tight display leading (`leading-[0.98]`), `tabular-nums` |

---

## Quick Setup Reference

```bash
composer install
npm install
php artisan migrate:fresh --seed
php artisan serve        # backend
npm run dev              # Vite, in a second terminal
php artisan test         # run test suite
vendor/bin/pint          # format PHP code
npm run build            # production assets
```

---

## Progress Overview (Delivery Phases A–E × Roadmap Milestones)

### Phase A — RALLY × Onda Design System & Shared UI Primitives
- [x] **Design System Shell:** RALLY Tailwind v4 tokens, `.rally-divider`, `.rally-pill-dock`, `.rally-sheet-enter`, `@media print` pass rules, inset arrow-chip `button.blade.php`, geometric `court-backdrop.blade.php`, `court-net-diagram.blade.php`, shared `toast.blade.php`, editorial public layout with full-viewport mobile drawer (`app.blade.php`), and operator desktop sidebar + mobile bottom tab bar (`staff.blade.php`).

### Phase B — Database Foundation, Auth, Multi-Tenancy & Core Domain Services
- [x] **Milestone 1.1:** Database Foundation, 7 Enums, 8 Tables/Models, Factories & Ormoc Pilot Seeders (Zero-Payment Schema)
- [x] **Milestone 1.2:** Rate-Limited Staff Auth (`/login`, `POST /logout`), Multi-Venue Role Middleware (`court_owner` vs `super_admin`) & `AuditLogger`
- [x] **Milestone 1.3:** Core Domain Services (`SlotAvailabilityService`, `SlotBookingService`, `WalkInBlockerService`, `PhoneNormalizer`, `QrCodeGenerator`) & Unit/Feature Tests

### Phase C — Portal 1: Public Player Web App (Onda UX + Livewire 4)
- [x] **Milestone 1.6:** Livewire 4 Venue Discovery (`/`), Full-Day Multi-Court Slot Matrix (`/venues/{venue:slug}`), Instant Booking & Per-Slot Waitlist Bottom Sheets, Booking Pass Lookup (`/pass`), and Scannable ISO SVG QR Digital Pass (`/bookings/{booking:booking_code}`) with Self-Cancel

### Phase D — Portal 2 & Portal 3: Onda Operator Workspaces (Livewire 4)
- [ ] **Milestone 1.4:** Portal 3 — Super Admin Console (`/admin`, `/admin/venues`: KPI Cards, Court Occupancy Bars, Filterable Master Monitor + Pill Dock, Live Audit Feed, Full Venue/Court/Owner CRUD)
- [ ] **Milestone 1.5:** Portal 2 — Court Owner Companion (`/owner`, `/owner/check-in`, `/owner/settings`: Live Court Cards, `Needs Attention` Rail, `[ Court Grid | Live Timeline ]` Pill Dock with Live Time Line, 1-Tap Walk-In Blocker, Manual Queue Promotion, Camera + Manual QR Check-In & Persistent Venue Settings)

### Phase E — Community Open Play 2v2 Paddle Stack & Tournament Bridge (Phases 2 & 3)
- [ ] **Milestone 2.1:** *"Pamisa"*-Style Capped Open Play Sessions & Waitlist Engine (`OpenPlayQueueService`)
- [ ] **Milestone 2.2:** Dark Forest Scoreboard & Live 2v2 Net-Diagram Paddle Stack (`/open-play/{session}` read-only + registration; `/owner/open-play/{session}` Queue Master controls)
- [ ] **Milestone 3.1:** Multi-Court Tournament Block Booking & Tournament Live Standings Bridge
- [ ] **Milestone 3.2:** Hardening, Security Audit & Laravel Cloud Deployment

---

## Milestone 1.1: Database Foundation, Enums, Models, Factories & Pilot Seeders (Phase B)

### Backend & Schema Tasks
- [x] **Create Enums (`app/Enums/`):**
  - [x] `CourtEnvironment` (`indoor`, `outdoor` + labels and badge variants)
  - [x] `UserRole` (`court_owner`, `super_admin`)
  - [x] `VenueStatus` (`active`, `inactive`)
  - [x] `BookingType` (`hourly`, `open_play`, `tournament`, `walk_in`)
  - [x] `BookingStatus` (`confirmed`, `waitlisted`, `checked_in`, `cancelled`, `no_show`)
  - [x] `OpenPlayStatus` (`open`, `full`, `in_progress`, `completed`, `cancelled`)
  - [x] `RegistrationStatus` (`registered`, `waitlist`, `checked_in`, `on_court`, `cancelled`)
- [x] **Create Migrations (`database/migrations/`):**
  - [x] Create `venues` table (`id`, `name`, `slug` unique, `address`, `lat` nullable, `lng` nullable, `contact_phone`, `description` nullable, `rules` text nullable, `operating_open_time` default `06:00:00`, `operating_close_time` default `22:00:00`, `max_daily_hours_per_player` unsignedTinyInteger default `2`, `status` default `active`, timestamps)
  - [x] Add `role` and nullable `venue_id` (constrained to `venues`, `nullOnDelete`) to `users` table
  - [x] Create `courts` table (`id`, `venue_id` constrained cascadeOnDelete, `name`, `environment` (`indoor` | `outdoor`), `surface`, `is_active` default true, unique `[venue_id, name]`, timestamps)
  - [x] Create `bookings` table (`id`, `booking_code` unique, `venue_id` constrained cascadeOnDelete, `user_name`, `phone`, `booking_type`, `status` default `confirmed`, `queue_position` unsignedSmallInteger nullable, `tournament_standings_url` nullable, `cancelled_reason` nullable, timestamps)
  - [x] Create `booking_slots` table (`id`, `booking_id` constrained cascadeOnDelete, `court_id` constrained cascadeOnDelete, `date` date, `start_time` time, `end_time` time, `active_lock_key` nullable unique index enforcing at most one active primary booking (`confirmed` or `checked_in`) per `[court_id, date, start_time]`, plus composite index on `[court_id, date, start_time]`, timestamps)
  - [x] Create `open_play_sessions` table (`id`, `venue_id` constrained cascadeOnDelete, `court_id` constrained cascadeOnDelete, `session_date` date, `start_time` time, `end_time` time, `max_players` unsignedSmallInteger default `16`, `status` default `open`, timestamps)
  - [x] Create `open_play_registrations` table (`id`, `session_id` constrained `open_play_sessions` cascadeOnDelete, `booking_id` nullable constrained nullOnDelete, `player_name`, `contact`, `queue_number` unsignedSmallInteger, `status` default `registered`, unique `[session_id, queue_number]`, timestamps)
  - [x] Create `audit_logs` table (`id`, `user_id` nullable constrained nullOnDelete, `venue_id` nullable constrained nullOnDelete, `action`, `subject`, `old_values` JSON nullable, `new_values` JSON nullable, timestamps)
- [x] **Create Models & Relationships (`app/Models/`):**
  - [x] Configure `#[Fillable]`, enum casts, and relationships for all 8 models (`Venue`, `Court`, `Booking`, `BookingSlot`, `OpenPlaySession`, `OpenPlayRegistration`, `AuditLog`, `User`)
- [x] **Create Factories & Pilot Seeders (`database/factories/`, `database/seeders/`):**
  - [x] Seed 1 `super_admin` user and 2 pilot `court_owner` users reading initial passwords from `.env` via `config/rally.php` (`SUPER_ADMIN_INITIAL_PASSWORD`, `PILOT_OWNER_INITIAL_PASSWORD`)
  - [x] Seed 2 pilot Pickleball venues in Ormoc City, Leyte:
    - **Pilot Venue 1 (Ormoc Pickleball Hub):** 2 indoor Pickleball courts (`Court 1`, `Court 2` — `indoor`, `Taraflex Pro`, `06:00` to `22:00`, max 2 hrs/day per player)
    - **Pilot Venue 2 (Uptown Pickle Yard Ormoc):** 2 outdoor Pickleball courts (`Court 1`, `Court 2` — `outdoor`, `Acrylic Pro`, `06:00` to `22:00`, max 2 hrs/day per player)

### Tests & Verification
- [x] Model & schema integrity tests asserting relationships, cascades, and unique `active_lock_key` constraints on `booking_slots` (`SchemaAndSeederTest`)
- [x] Seeder tests asserting idempotent pilot venue, court, and initial role account creation + failure when env passwords are missing
- [x] **Done:** `php artisan migrate:fresh --seed` and `php artisan test` pass with zero warnings.

---

## Milestone 1.2: Auth, Multi-Venue Role Middleware & Audit Logger (Phase A + B)

### Backend Tasks
- [x] **Authentication:**
  - [x] Build staff login and logout endpoints (`/login`, `POST /login`, `POST /logout`) with rate limiting (`5` attempts per minute per email+IP via `LoginRequest`)
  - [x] Redirect authenticated users by role (`/admin` for `super_admin`, `/owner` for `court_owner`)
- [x] **Authorization & Multi-Tenant Venue Isolation:**
  - [x] Create `EnsureUserHasRole` middleware (`role:super_admin`, `role:court_owner,super_admin`)
  - [x] Create `EnsureOwnerHasVenueAccess` middleware & static `assertCanAccessVenue()` server-side guard guaranteeing a `court_owner` can only access/mutate records belonging to `auth()->user()->venue_id`
- [x] **Audit Logging Service:**
  - [x] Build `app/Services/AuditLogger.php` recording `user_id`, `venue_id`, `action`, `subject`, `old_values`, and `new_values`

### Frontend Tasks (RALLY × Onda Design System Foundation — Phase A)
- [x] Configure **RALLY** Tailwind v4 theme tokens & Onda utility primitives in `resources/css/app.css` (`.rally-divider`, `.rally-pill-dock`, `.rally-sheet-enter`, `.no-scrollbar`, `@media print`)
- [x] Public guest layout (`resources/views/components/layouts/app.blade.php`) with Deep Forest Green navbar/footer, Warm Ivory canvas, and full-viewport editorial mobile overlay drawer
- [x] Responsive split-panel staff login page (`resources/views/auth/login.blade.php`) wired to `POST /login`
- [x] Shared operator staff layout (`resources/views/components/layouts/staff.blade.php`) with collapsible desktop sidebar, mobile bottom tab bar, visible venue/role context, and real `POST /logout`

### Tests & Verification
- [x] Feature test: Guests are redirected to `/login` on `/owner/*` and `/admin/*` (`StaffAuthAndAuthorizationTest`)
- [x] Feature test: `court_owner` receives `403 Forbidden` on `/admin/*`, login rate limit triggers after 5 failed attempts, and cross-tenant service mutations throw `AuthorizationException`

---

## Milestone 1.3: Core Domain Services & Unit Tests (Phase B)

### Service Implementation (`app/Services/` & `app/Support/`)
- [x] **`PhoneNormalizer` & `QrCodeGenerator`:**
  - [x] Normalize PH mobile number variants (`0917...`, `+63917...`, `63917...`, spaces/dashes) into canonical `09XXXXXXXXX` for anti-hoarding cap enforcement
  - [x] Generate genuine ISO-compliant inline SVG QR codes via `bacon/bacon-qr-code` styled in Deep Forest Green (`#173F32`)
- [x] **`SlotAvailabilityService`:**
  - [x] Build daily slot matrix for a venue's active courts from `operating_open_time` to `operating_close_time` in 1-hour increments with zero N+1 queries
  - [x] Classify each slot as `available`, `booked`, or `walk_in_blocked` (plus `is_past` flag in `Asia/Manila`)
  - [x] Attach `waitlist_count`, ordered `waitlist` entries by `queue_position`, and batch `countOpenSlotsByVenueForDate()` for directory views
- [x] **`SlotBookingService`:**
  - [x] `bookAvailableSlots(Venue $venue, string $userName, string $phone, array $requestedSlots)`: transactional `lockForUpdate()`, normalized daily anti-hoarding cap across `confirmed`, `checked_in`, and `waitlisted` slots, unique `active_lock_key` protection + race-condition catch, and `AuditLogger`
  - [x] `joinSlotWaitlist(Court $court, string $date, string $startTime, string $userName, string $phone)`: transactional court lock, rejects open/walk-in slots and duplicate phone waitlisting, enforces daily cap, assigns sequential `queue_position` (`1, 2, 3...`), and leaves `active_lock_key = null`
  - [x] `cancelOrMarkNoShow(Booking $booking, ?User $actor = null, BookingStatus $newStatus = BookingStatus::Cancelled, ?string $reason = null)`: transactional status update, clears `active_lock_key`, re-sequences remaining waitlisted positions if cancelling a waitlist entry, never auto-promotes waitlist, logs to `AuditLogger`
  - [x] `promoteNextInQueue(User $actor, Court $court, string $date, string $startTime, ?Booking $specificWaitlistBooking = null)`: tenant-scoped transactional promotion of lowest `queue_position` waitlisted player into `confirmed` with `active_lock_key`, re-sequences remaining queue, logs to `AuditLogger`
  - [x] `checkIn(User $actor, Booking $booking)`: tenant-scoped idempotent check-in (`confirmed -> checked_in`) with `AuditLogger`
- [x] **`WalkInBlockerService`:**
  - [x] `blockSlot(User $actor, Court $court, string $date, string $startTime, ?string $label = null)`: tenant-scoped atomic `walk_in` block with `active_lock_key` and `AuditLogger`
  - [x] `unblockSlot(User $actor, Booking $walkInBooking)`: tenant-scoped unblock releasing `active_lock_key` and logging to `AuditLogger`

### Tests & Verification
- [x] Unit tests for `SlotBookingService` (`SlotBookingServiceTest`: instant confirmation, double-booking rejection, daily cap across mixed statuses & PH phone variants, sequential waitlist ordering, self-cancel lock release, manual owner promotion, idempotent check-in)
- [x] Unit tests for `WalkInBlockerService` & `SlotAvailabilityService` (`WalkInBlockerServiceTest`: atomic walk-in block, public/waitlist rejection while blocked, unblocking)

---

## Milestone 1.6: Portal 1 — Public Player Booking Web App (Phase C — Completed)

### Livewire 4 Components (`app/Livewire/Public/`)
- [x] **`VenueDirectory` (`/`):**
  - [x] Compact Deep Forest editorial hero with geometric court-line SVG backdrop, dual top mode switcher (`Book a Court` | `Open Play Stack`), integrated live search, environment pills (`All Courts`, `Indoor`, `Outdoor`), and 7-day horizontal date filter chips
  - [x] Onda-style Soft White `rounded-3xl` venue cards with hairline borders, batched live open-slot pill, surface/hours/daily-cap tags, architectural `rally-divider` footer, and Electric Lime inset-arrow `View Live Slots [→]` CTA
- [x] **`VenueSlotBooking` (`/venues/{venue:slug}`):**
  - [x] `wire:poll.8s` live refresh with venue context header, Onda date stepper (`< [Date Strip] >`), court filter pills, time-of-day period filters (`All Day`, `AM`, `PM`, `Evening`), and explicit 4-state legend
  - [x] Desktop (`md+`) full-day multi-court column matrix (`Time | Court 1 | Court 2...`) and Mobile (`< md`) stacked court cards with `>= 44×44px` tap targets
  - [x] **Mode A — Instant Slot Booking:** Electric Lime (`#C8F169` + `#173F32` text) multi-slot selection up to `max_daily_hours_per_player`, desktop sticky booking rail, mobile floating grouped summary bar (`Court 1: 5:00 PM · 6:00 PM`) + rounded-top Mobile Instant Booking bottom sheet, and concurrency collision fallback offering 1-tap waitlist join
  - [x] **Mode B — Per-Slot Waitlist Queue:** Tapping `Booked · Join Queue (#N)` opens rounded-top Waitlist bottom sheet (`You will be #N in line`) -> redirects to live waitlisted Digital Booking Pass
- [x] **`DigitalBookingPass` (`/bookings/{booking:booking_code}`):**
  - [x] `wire:poll.10s` live status banner (`Confirmed — Ready to Play`, `Waitlisted — Position #N in Queue`, `Checked In`, `Cancelled`, `No-Show`) that automatically flips waitlisted passes to Confirmed upon owner promotion
  - [x] Server-generated ISO-compliant inline SVG QR code, complete multi-slot breakdown (all booked courts & time ranges), optional `Live Standings ↗` bridge link, print-optimized `@media print`, and inline self-cancellation releasing the slot lock
- [x] **`BookingPassLookup` (`/pass`):**
  - [x] Guest booking code lookup and recent-pass shortcut linked from the public navigation bar and mobile editorial drawer

### Tests & Verification
- [x] Feature tests (`PublicPlayerPortalTest`, `FrontendRoutesTest`): venue filtering/search, multi-slot instant booking + QR pass display, concurrent slot collision waitlist fallback, waitlist join -> self-cancel -> owner manual promotion -> live pass flip, daily cap enforcement, and `/pass` lookup
- [x] Live Chrome Desktop (`1440×900`) & Mobile (`390×844`) QA passed with 0 console errors and 0 failed Livewire requests

---

## Milestone 1.4: Portal 3 — Super Admin Console (Phase D — Next)

### Livewire 4 Components (`app/Livewire/Admin/`)
- [ ] **`AdminDashboard` (`/admin`):**
  - [ ] 4 live operational KPI cards (Active Venues & Courts, Confirmed Bookings Today, Waitlisted Players, Checked-In Sessions Today)
  - [ ] Onda-inspired **Court Occupancy Overview** — lightweight By-Hour / By-Court slot utilization bars (zero financial metrics, pure court utilization)
  - [ ] Filterable **Master Bookings & Waitlist Queue Monitor** across all venues (filter by Venue, Date, Court, Status) with floating bottom-center dark pill filter dock (`[ All | Confirmed | Waitlisted | Walk-In | Tournament ]`), clean empty-filter state, and `Live Standings ↗` tournament bridge badges
  - [ ] Live immutable `audit_logs` feed on the right rail (walk-in blocks, queue promotions, cancellations, no-shows, venue config updates)
- [ ] **`VenueManager` (`/admin/venues`):**
  - [ ] Full CRUD (replacing Phase A preview): Onboard/edit partner venues, operating hours (`operating_open_time`, `operating_close_time`), `max_daily_hours_per_player` anti-hoarding limit, contact info, rules, and status (`active`/`inactive`)
  - [ ] Create/edit/toggle Pickleball courts per venue (name, `indoor`/`outdoor`, surface, active status)
  - [ ] Assign/manage `court_owner` accounts per venue
  - [ ] Create multi-court Tournament Block bookings with `tournament_standings_url`

### Tests & Verification
- [ ] Feature test: Super Admin can onboard a venue, configure daily slot caps, add/toggle courts, assign owners, filter global bookings/queues, and inspect live audit logs
- [ ] Security test: `court_owner` cannot access or invoke any `AdminDashboard` or `VenueManager` Livewire actions (`403`)

---

## Milestone 1.5: Portal 2 — Court Owner Companion Portal (Phase D — Next)

### Livewire 4 Components (`app/Livewire/Owner/`)
- [ ] **`DailyCourtAgenda` (`/owner`):**
  - [ ] Strict tenant scoping (`$venue->id === auth()->user()->venue_id`) enforced inside every Livewire action
  - [ ] Top utility bar: venue context, live `Asia/Manila` clock, `[ Scan QR ]` button, and Electric Lime `[ + 1-Tap Walk-In ]` CTA
  - [ ] **Live Court View Status Strip (Onda Signature):** Compact live court cards showing current status & remaining time progress bar (`Free at 5 PM · 37 min left`, `Next: Ana Santos at 5 PM`)
  - [ ] **Right-Hand `Needs Attention` Rail (Collapsible on Mobile):** Surfaces (a) open slots with waiting queues (`1-Tap Promote #1`), and (b) un-checked-in upcoming bookings (`1-Tap Check In` / `No-Show`)
  - [ ] **Floating Bottom-Center Dark Pill Dock (`[ Court Grid | Live Timeline ]`)** with `wire:poll.8s`:
    - **Court Grid:** Date stepper (`< Today >`), court columns/tabs, `>= 44×44px` 1-tap `Block Walk-In` on available slots, 1-tap Electric Lime `Promote Next in Queue (#1: Name - Phone)` on open slots with waitlists, `Unblock` with confirmation on walk-in blocks, and `Check In` / `Cancel` / `No-Show` on confirmed bookings
    - **Live Timeline:** Multi-court day timeline sliced by a live `Asia/Manila` current-time indicator line
- [ ] **`BookingCheckInScanner` (`/owner/check-in`):**
  - [ ] Real server-validated `booking_code` lookup scoped strictly to `auth()->user()->venue_id` with idempotent check-in (`SlotBookingService::checkIn()`)
  - [ ] Lightweight browser camera QR scanner integration with instant manual code fallback
- [ ] **`OwnerCourtSettings` (`/owner/settings`):**
  - [ ] Persist venue operating hours, `max_daily_hours_per_player`, venue rules, and per-court active toggles with automatic `AuditLogger` entries

### Tests & Verification
- [ ] Feature test: Court Owner can 1-tap block and unblock walk-in slots (immediately blocking/unblocking public confirmation)
- [ ] Feature test: Court Owner can verify/check in bookings idempotently, mark No-Show/Cancelled, and manually promote `#1` waitlisted player into `confirmed`
- [ ] Feature test: Court Owner can update venue operating hours, daily cap, and court active toggles with `audit_logs` recorded
- [ ] Security test: Court Owner A receives `403` and cannot view, check in, block, promote, or edit Court Owner B's venue or bookings

---

## Milestone 2.1 – 2.2: Phase E — Community Open Play & 2v2 Paddle Stack Engine

### Backend Service (`app/Services/OpenPlayQueueService.php`)
- [ ] Create capped Open Play sessions (`max_players`, e.g. `16` players, zero payment)
- [ ] Transactional `registerPlayer()`: lock `OpenPlaySession` row (`lockForUpdate()`), count active registrations, assign sequential `queue_number`, set `status = registered` if `< max_players` or `status = waitlist` if full
- [ ] Transactional `cancelRegistration()`: auto-promote first `waitlist` player into `registered` when a `registered` spot opens
- [ ] Transactional `rotateNextFour()`: tenant-scoped Queue Master rotation moving the current 4 `on_court` players to the back of the paddle stack and advancing the next 4 `ON DECK` players onto the court

### Livewire 4 Components & Strict Role Separation
- [ ] **Public Live Board (`/open-play/{session}` — `App\Livewire\Public\OpenPlayBoard`):**
  - [ ] Dark Forest Scoreboard canvas (`#0F2B22` / `#173F32`) with `wire:poll.5s`
  - [ ] Onda-style **Capacity Progress Bar** (Court Green -> Electric Lime gradient: `16 / 16 joined · 3 on waitlist`)
  - [ ] **Visual 2v2 Court Net Diagram (`court-net-diagram.blade.php`):** 4 `Now Playing` player badges positioned across the net with a live centered match timer
  - [ ] `ON DECK` (Next 4), numbered Paddle Stack (`#1–#N`), Session Waitlist rail, and rounded-top `Join Session / Join Waitlist` bottom sheet
  - [ ] Strictly read-only + guest player registration (no rotation/admin buttons on public route)
- [ ] **Authenticated Queue Master Controls (`/owner/open-play/{session}` — `App\Livewire\Owner\OwnerOpenPlayManager`):**
  - [ ] Tenant-scoped `Rotate Next 4 Onto Court`, `Check In Player`, `Remove / No-Show` (triggering automatic waitlist promotion), and session status controls (`Open`, `In Progress`, `Completed`)

---

## Milestone 3.1 – 3.2: Phase E — Tournament Bridge & Production Hardening

- [ ] **Tournament Block Booking & Standings Bridge:**
  - [ ] Allow Super Admins / Court Owners to reserve multi-court blocks under `booking_type = tournament`
  - [ ] Attach or auto-generate the live tournament URL (`tournament_standings_url`) linking to the **Tournament Live Standings** application on confirmed passes, Admin monitor, and venue schedules
- [ ] **Security Audit & Production Readiness:**
  - [ ] Full security audit across all Livewire actions (role checks, `venue_id` ownership checks, daily anti-hoarding enforcement, phone normalization, rate limiting, XSS/CSRF)
  - [ ] Verify N+1 query prevention (`with(['courts', 'bookings.slots'])`) and DB indexes across all portals
  - [ ] Remove remaining static preview helpers from `resources/js/rally-ui.js` once Phases D & E are live on Livewire
  - [ ] Run full test suite (`php artisan test`), code formatter (`vendor/bin/pint`), production build (`npm run build`), and final Desktop (`1440×900`) & Mobile (`390×844`) live browser QA

---

## Key Risks, Mitigations & Verification Standards

| Risk / Edge Case | Mitigation |
| :--- | :--- |
| **Double-booking race conditions** under concurrent instant-confirm / walk-in / promotion requests | Enforce `DB::transaction()` + `lockForUpdate()` on `courts` row AND unique DB index on `booking_slots.active_lock_key` (`null` when `waitlisted`/`cancelled`/`no_show`). |
| **Cross-tenant data leaks** between Court Owners | Enforce `$venue->id === auth()->user()->venue_id` via `EnsureOwnerHasVenueAccess::assertCanAccessVenue()` inside every Livewire action and service method, backed by negative `403` security tests. |
| **Daily anti-hoarding bypass** via waitlist + instant mix or phone format tricks (`0917...` vs `+63917...`) | Normalize PH mobile numbers via `PhoneNormalizer` before querying daily cap across `confirmed`, `checked_in`, and `waitlisted` slots. |
| **Mobile overcrowding** on multi-court day matrices | Use court-segmented tabs/cards on `< md` viewports and side-by-side column matrix on `>= md`, keeping every interactive target `>= 44×44px` with zero horizontal overflow. |
| **QR code scannability** | Generate genuine ISO-compliant SVG QR codes server-side via `bacon/bacon-qr-code` (`QrCodeGenerator`) and pair `/owner/check-in` with a real browser camera QR scanner + manual code fallback. |
