# RALLY — Multi-Industry B2B2C Reservation SaaS Development Plan

> **Source of Truth:** Always follow [AGENTS.md](./AGENTS.md) for business rules, SaaS subscription gating, direct-to-owner payment verification, concurrency invariants, and architectural constraints.  
> **UI/UX & Color Theme Specification:** Follow [docs/rally_color_theme_rationale.md](./docs/rally_color_theme_rationale.md) (**RALLY** Midnight Slate & Royal Indigo palette: Midnight Slate `#111827`, Royal Indigo `#4338CA`, Periwinkle Highlight `#A5B4FC`, Cool Porcelain `#F6F7F9`, Pure White `#FFFFFF`, Graphite `#1F2937`) combined with Onda-inspired editorial + SaaS workspace ergonomics.  
> **Completion Gate:** Run `php artisan test`, `vendor/bin/pint`, and `npm run build` before marking any milestone complete.

---

## UI/UX Architecture (Onda Grammar × RALLY Palette)

1. **Two-Layer Cohesion:** Public discovery and business storefronts (`/`, `/b/{slug}`) pair Midnight Slate (`#111827`) editorial headers with Cool Porcelain (`#F6F7F9`) canvases and Pure White (`#FFFFFF`) cards; staff workspaces (`/owner`, `/admin`) use a crisp `#F9FAFB` sidebar/drawer framing `#FFFFFF` workspace panels.
2. **Hairline Borders & Architectural Dividers:** Crisp `1px` borders (`border-rally-border`), `.rally-divider`, and `tabular-nums` for times, rates (`₱`), countdowns, and queue ranks.
3. **Accessibility & Mobile Ergonomics:**
   - Minimum `44×44px` touch targets across all slot cells, date chips, modals, and drawers.
   - Explicit text labels alongside semantic colors (`Available` Emerald, `Your Pick` Royal Indigo, `Pending Hold` / `Booked · Join Queue (#N)` Amber, `Walk-In Blocked` Slate).
   - Royal Indigo (`#4338CA`) always paired with white text (`#FFFFFF`, 8.6:1 AAA); Periwinkle (`#A5B4FC`) used for accent text/icons on dark `#111827` surfaces.
   - Escape, backdrop dismissal, and `aria-hidden`/`aria-modal` attributes on all drawers and bottom sheets (including the mobile staff navigation drawer).

---

## Quick Setup Reference

```bash
composer install
npm install
php artisan migrate:fresh --seed
php artisan serve
npm run dev
php artisan subscriptions:check-expirations
php artisan test
vendor/bin/pint
npm run build
```

---

## Delivery Phases & Milestone Checklist

### Phase 1 — Specs & Generalized Architecture Documentation
- [x] Rewrite `AGENTS.md`, `DEV_PLAN.md`, and `CLAUDE.md` for the generalized multi-industry B2B2C SaaS platform (`businesses`, `bookable_units`, ₱700/mo SaaS subscription cutoff, direct-to-owner GCash/Maya QR verification).

### Phase 2 — Generalized Database Layer, Auth, Cutoff Gate & Multi-Industry Portals
- [x] **Milestone 2.1 — Enums, Migrations, Models & Factories:**
  - [x] PHP Enums: `BusinessCategory`, `BusinessStatus`, `SubscriptionStatus`, `PaymentMethod`, `UserRole`, `BookingType`, `BookingStatus`, `GroupSessionStatus`, `RegistrationStatus`.
  - [x] 8 generalized tables: `businesses`, `users` (+ `role`, `business_id`), `bookable_units`, `bookings`, `booking_slots`, `group_sessions`, `group_session_registrations`, `audit_logs`.
  - [x] Eloquent models, relationships, query scopes (`active`, `category`, `acceptingBookings`, `subscriptionExpired`, `expiredHolds`), and factories.
- [x] **Milestone 2.2 — Multi-Tenant Auth, Subscription Cutoff Gate & Scheduled Command:**
  - [x] `EnsureUserHasRole` (`business_owner`, `super_admin`) & `EnsureOwnerHasBusinessAccess` (`owner.business`).
  - [x] `EnsureBusinessSubscriptionActive` (`business.subscription`) redirecting expired/suspended owners to `/owner/billing-locked` while preserving data.
  - [x] `SubscriptionService` + daily scheduled command `subscriptions:check-expirations` (`00:05 Asia/Manila`).
- [x] **Milestone 2.3 — Core Domain Services & Multi-Industry Pilot Seeders:**
  - [x] `SlotAvailabilityService`: dynamic slot durations, expired hold exclusion, cross-business date + time availability counting (`countOpenSlotsByBusinessForDate`).
  - [x] `SlotBookingService`: atomic `lockForUpdate()` + `active_lock_key`, auto-confirm vs. `pending_verification` temporary holds, duplicate `payment_reference_number` blocking per business, expired hold release, daily anti-hoarding cap, per-slot waitlists, manual owner promotion, owner payment approve/reject, and check-in.
  - [x] `WalkInBlockerService` & `AuditLogger` scoped to `business_id`.
  - [x] `PilotSeeder`: idempotent multi-industry seed data (Sports Court, Salon/Spa, Clinic, Studio + Super Admin).
- [x] **Milestone 2.4 — Public Discovery, Storefront & B2B Owner Calculator (Livewire 4):**
  - [x] `/` (`BusinessDirectory`): industry category pills, cross-business date + time-of-day availability search, generalized multi-industry cards, and **"For Business Owners"** section with ₱700/mo pricing + interactive Empty Slot Revenue Calculator.
  - [x] `/b/{business:slug}` (`BusinessSlotBooking` + `/venues/{slug}` 301 redirect): dynamic `unit_label`, unit rates, payment method selector, graceful pause banner when suspended, fixed multi-slot summary preserving unit/time/rate, and date-tab reset fix.
  - [x] `/bookings/{booking:booking_code}` (`DigitalBookingPass`) & `/pass` (`BookingPassLookup`): live QR pass, direct-to-owner GCash/Maya proof + reference number submission for `pending_verification` holds, duplicate-reference error feedback, and self-cancel.
- [x] **Milestone 2.5 — Business Owner Companion & Super Admin Console (Livewire 4):**
  - [x] `/owner`, `/owner/check-in`, `/owner/settings`, `/owner/billing-locked`: Livewire-backed daily agenda with real date-tab loading, pending QR payment approval/rejection queue, 1-tap walk-in block/unblock, manual waitlist promotion, QR check-in, persistent Auto-Accept vs. Manual Payment Approval toggle, and mobile staff navigation drawer.
  - [x] `/admin`, `/admin/businesses` (`/admin/venues` redirect): real DB KPIs, filterable master monitor, immutable audit feed, business onboarding, and 1-tap Super Admin subscription controls (`Record Payment +30 Days`, `Suspend Access`, `Reactivate Access`).
- [x] **Milestone 2.6 — Verification, Theme Modernization & Bug Fixes:**
  - [x] Adopted Option 1 (**Midnight Slate & Royal Indigo**) multi-industry theme across Tailwind v4 tokens, all Blade/Livewire components, QR generator, and docs.
  - [x] Removed unused `welcome.blade.php`; verified Escape/backdrop/`aria-hidden` handling across all modals/drawers.
  - [x] Comprehensive Unit & Feature test suite (`SchemaAndSeederTest`, `StaffAuthAndAuthorizationTest`, `SubscriptionAndCutoffTest`, `SlotBookingServiceTest`, `WalkInBlockerServiceTest`, `PublicPlayerPortalTest`, `FrontendRoutesTest`).

### Phase 3 — Group Sessions Engine, Complete Super Admin & UX Modernization
- [x] **Milestone 3.1 — Pickleball Open Play / Group Sessions Engine (REQ-14):** Livewire-backed `GroupSessionService`, rotation/lock migration, `/sessions/{session}` & `/open-play/{session}` live 4-player paddle stack board, `/owner/sessions` & `/owner/sessions/{session}` rotation console, and `GroupSessionEngineTest`.
- [x] **Milestone 3.2 — Landing Consolidation, Motion System & Light/Dark Mode:** Unified `/` with embedded `#booking-pass` and `#for-business-owners` smooth-scroll sections (`301` redirects for `/pass` and `/for-business`), `myreservation.store` + KA-FE Electronics branding, `"What else we have"` showcase, reduced-motion-safe ease-in entrances & sliding topbar scroll-spy, `PRODUCT.md`, and system-wide Light/Dark mode.
- [x] **Milestone 3.3 — Full Super Admin Portal, CRM & Financial Reports (REQ-03 Admin Side):** `BusinessAdminService` + full Business/Unit/Owner/Billing CRUD on `/admin/businesses` with Day-1 CRM metadata, `subscription_payments` table/ledger, `/admin/reports` (pending payment proof approvals, channel breakdown, 7-day pulse, Client CRM performance table, CSV export & print view), sticky viewport staff sidebar, and `SuperAdminPortalTest` (50/50 tests passing).

### Phase 4 — Owner Portal Launch Features (See `docs/system_requirements_reference.md`)
- [ ] **Owner Subscription Alerts & Proof Upload (REQ-03):** Pre-expiry countdown banner in `/owner` and screenshot upload form submitting into Super Admin's `/admin/reports` approval queue.
- [ ] **Schedule Moving / Reschedule + Rain Override (REQ-07):** Customer 1-hour-cutoff reschedule + owner weather override moving slot locks atomically.
- [ ] **Customer Refund Requests & Owner Tracking (REQ-08):** Guest refund request form with reason on `/bookings/{code}` + owner mark-refunded controls.
- [ ] **Owner Reports Page — `/owner/reports` (REQ-11):** KA-FE Electronics-style Day/Week/Month income, confirmed, moved, cancelled/refunded, and walk-in reports (CSV + print).
- [ ] **Owner Self-Service Unit Add/Delete & Business Promos (REQ-05, REQ-10):** Add/delete units in `/owner/settings` and publish promos (`3+1 hrs`, `Free water`, etc.) on `/b/{slug}`.
- [ ] **Live "Somebody Is Viewing Now" Indicator (REQ-13):** Cache-backed active slot viewer heartbeat + eye icon legend on the slot matrix.

### Phase 5 — Multi-Industry Expansion & Production Hardening
- [ ] **Business Self-Registration + Admin Approval Queue (REQ-12):** Public `/register-business` short form with Super Admin Approve / Disapprove workflow.
- [ ] **Expanded Categories, Layout Photos & Room Types (REQ-01, REQ-06, REQ-10):** Add `Pension House`, `Coffee Shop`, `Study Hub` categories, area/floor-plan photo uploads, and structured room types.
- [ ] **Phone-Linked Optional Customer Accounts & Natural-Language Date/Time Search (REQ-01, REQ-02).**
- [ ] **PH SMS Confirmation & Pre-Slot Reminders (REQ-04).**
- [ ] **Cloud Storage Hardening & Final QA:** S3/R2 object storage for uploaded QR codes/receipts on Laravel Cloud, domain DNS cutover (`myreservation.store`), and full Desktop (`1440×900`) + Mobile (`390×844`) Light/Dark browser QA.
