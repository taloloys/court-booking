# myreservation.space — Multi-Industry B2B2C Reservation SaaS Development Plan

> **Source of Truth:** Always follow [AGENTS.md](./AGENTS.md) for business rules, SaaS subscription gating, direct-to-owner payment verification, concurrency invariants, and architectural constraints.  
> **UI/UX & Color Theme Specification:** Evolved from Midnight Slate & Royal Indigo ([docs/myres_color_theme_rationale.md](./docs/myres_color_theme_rationale.md)) to the softened **Velvet Slate Navy, Warm Linen, Ocean Sapphire & Mist Aqua** palette (`Host Grotesk` display + `Manrope` UI + `JetBrains Mono`) with Light/Dark mode and reduced-motion-safe interactive landing animations.  
> **Completion Gate:** Run `php artisan test`, `vendor/bin/pint`, and `npm run build` before marking any milestone complete.

---

## UI/UX Architecture (Onda Grammar × myres Palette)

1. **Two-Layer Cohesion:** Public discovery and business storefronts (`/`, `/b/{slug}`) pair Midnight Slate (`#111827`) editorial headers with Cool Porcelain (`#F6F7F9`) canvases and Pure White (`#FFFFFF`) cards; staff workspaces (`/owner`, `/admin`) use a crisp `#F9FAFB` sidebar/drawer framing `#FFFFFF` workspace panels.
2. **Hairline Borders & Architectural Dividers:** Crisp `1px` borders (`border-myres-border`), `.myres-divider`, and `tabular-nums` for times, rates (`₱`), countdowns, and queue ranks.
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

## Master Roadmap Overview

| Phase | Main Topic | Status | Location |
| :--- | :--- | :--- | :--- |
| **Phase 1** | Specs & Generalized Architecture Documentation | Done | [Completed (Done) → Phase 1](#phase-1--specs--generalized-architecture-documentation) |
| **Phase 2** | Generalized Database Layer, Auth, Cutoff Gate & Multi-Industry Portals (Milestones 2.1–2.6) | Done | [Completed (Done) → Phase 2](#phase-2--generalized-database-layer-auth-cutoff-gate--multi-industry-portals) |
| **Phase 3** | Group Sessions Engine, Complete Super Admin & UX Modernization (Milestones 3.1–3.3) | Done | [Completed (Done) → Phase 3](#phase-3--group-sessions-engine-complete-super-admin--ux-modernization) |
| **Phase 4** | Owner Portal & Pickleball Launch Features (4A, 4B, 4C) | Done | [Completed (Done) → Phase 4](#phase-4--owner-portal--pickleball-launch-features-see-docssystem_requirements_referencemd) |
| **Phase 5** | Multi-Industry Expansion & Laravel Cloud Production Hardening | In Progress | [Backlog → Phase 5](#phase-5--multi-industry-expansion--laravel-cloud-production-hardening-remaining) & [Completed (Done) → Phase 5](#phase-5--multi-industry-expansion--laravel-cloud-production-hardening-completed-items) |
| **Phase 6** | Future Roadmap & Paid Add-On Modules *(Post-Launch / Future)* | Backlog | [Backlog → Phase 6](#phase-6--future-roadmap--paid-add-on-modules-post-launch--future) |

---

## Backlog (Remaining & Planned Work)

### Current Priority Queue

1. **Priority 1 — Reporting Accuracy Fixes & Client Usability Upgrades (`/owner/reports`, `/admin/reports`):** Fix Super Admin UTC ledger shift, multi-day/monthly stay row explosion, Open Play unit reconciliation, renewal double-counting, and billing config hardcoding; add Booked vs. Play/Check-In Date toggle, booking mode breakdown/filter, clickable KPI drill-downs, and Excel UTF-8 BOM (see [docs/reporting_audit_and_improvement_plan.md](./docs/reporting_audit_and_improvement_plan.md)).
2. **Priority 2 — Phone-Linked Optional Customer Accounts & Client Portal (`/my`) (`REQ-02`):** Add optional customer signup/login, privacy-safe history claiming, and `/my` reservation hub.
3. **Priority 3 — Stakeholder No-Sign-Up Booking UX & Owner Agenda Enhancements:** Add per-booking color-coding & grouped Needs Attention cards on `/owner`, optional guest email, and 1-step payment screenshot upload on `/b/{slug}`.
4. **Priority 4 — PH SMS Confirmation & Pre-Slot Reminders (`REQ-04`):** Evaluate PH SMS gateway costs and add queued confirmation & 30–60 min pre-slot reminder notifications.

### Phase 5 — Multi-Industry Expansion & Laravel Cloud Production Hardening (Remaining)
- [ ] **Reporting Accuracy Fixes & Client Usability Upgrades (`/owner/reports`, `/admin/reports`) — [Full Plan](./docs/reporting_audit_and_improvement_plan.md):**
  - [ ] **Super Admin Accuracy & Reconciliation Fixes (`AdminReportService`, `AdminReports`, `AdminDashboard`):** Fix `AdminReports::buildLedgerQuery()` UTC-to-`Asia/Manila` date-window mismatch so Band 5 ledger and CSV match Band 1 KPIs; add `->excludingOpenPlayBlocks()` to `AdminReportService`; deduplicate pending vs. upcoming renewals in Band 1; centralize `config('billing.monthly_rate')`, `config('billing.account_number')`, and `config('billing.channels')` across services/views; convert `AdminReports` ledger summary to SQL `selectRaw`; prepend UTF-8 BOM in `streamCsv()`.
  - [ ] **Business Owner Accounting & Lodging/Open Play Fixes (`OwnerReportService`, `OwnerReports`):** Render clean 1-line stay summaries (`staySummaryLabel()`) and Open Play session labels in Band 4 ledger & Transactions CSV instead of dumping 30–365 daily `booking_slots` rows; attribute online Open Play participant bookings to their `bookable_unit_id` so Band 1 and Band 3 `unit_totals['net_income']` reconcile 100%; surface paid on-site/cash Open Play registrations (`booking_id = null`) as a clearly labeled additive metric when `> 0` (Option A); surface settled `consumable_balance_due` overages when `> 0`; display mode-aware `rate_label` in Band 3; prepend UTF-8 BOM in `streamCsv()`; keep `/owner/reports` strictly `business_owner` + `super_admin` (Option A).
  - [ ] **Client Ease-of-Use Upgrades ("Dali Pagcheck" for Courts & Stays/Boarding):** Add 1-tap `Booked Date` vs. `Play / Check-In Date` (`dateBasis`) toggle defaulting to `created_at`; add Booking Mode breakdown strip & ledger `modeFilter` for multi-mode/lodging venues; make Band 1 & Band 2 KPIs clickable 1-tap drill-downs into `#owner-ledger`; add lightweight previous-period delta pill for bounded date presets.
  - [ ] **Automated Regression Tests (`OwnerReportsAndSettingsTest`, `SuperAdminPortalTest`):** Verify late-evening PHT ledger parity, Open Play host block exclusion & unit reconciliation, additive cash Open Play metric, 30-day/monthly stay 1-line rendering, `dateBasis` toggle without cross-month double-counting, non-double-counted renewals, dynamic billing config, CSV column preservation + UTF-8 BOM, and `business_staff` `403` lockout.
- [ ] **Phone-Linked Optional Customer Accounts & Client Portal (`/my`) (REQ-02):**
  - [ ] **Schema & Role Extension (`UserRole::Customer`):** Add nullable unique normalized `phone` to `users`, nullable `user_id` FK on `bookings` and `group_session_registrations`, `UserRole::Customer` (`customer`) enum case, and `User::isCustomer()` helper while keeping guest booking ("no signup required") 100% intact.
  - [ ] **Registration, Role-Aware Login & Privacy-Safe History Claiming:** Add public `/register` (Name, Phone, Email, Password + self-hosted ALTCHA PoW bot guard) and role-aware `/login` redirect (`customer` → `/my`); automatically link all new bookings created while logged in; protect historical guest booking lookup against phone-number snooping by requiring a 1-time past `booking_code` verification to claim pre-registration guest bookings (upgradable to SMS OTP once `REQ-04` ships).
  - [ ] **Customer Dashboard (`/my`) & Profile (`/my/profile`):**
    - **Upcoming & Active Reservations:** Confirmed passes (1-tap Check-In QR), Pending Payment holds (live countdown + 1-tap Upload Proof), and active Waitlists (`#N in Queue`) with direct Pass / Move Schedule / Refund / Cancel shortcuts.
    - **Booking & Payment History:** Filterable cross-business timeline (business, unit, date/time, code, status, GCash/Maya ref #, amount, owner denial/refund notes) plus 1-tap **"Book Again"** links.
    - **Open Play & Group Sessions:** Registered session list with queue number and direct link to live paddle stack boards (`/sessions/{slug}`).
    - **Personal Summary & Live Alerts:** Compact stats strip (upcoming, completed sessions/hours, total spent, frequently visited venues) and `NotificationBell` alerts for payment approval/denial, waitlist promotions, schedule moves, and refunds.
    - **Fast Checkout Auto-Fill & Guest Nudge:** Reuse `UserProfileService` on `/my/profile`, auto-fill customer name & phone on `/b/{slug}` and `/sessions/{slug}` when signed in, and show a non-intrusive free-signup nudge on `/bookings/{code}` for guests.
  - [ ] **Automated Tests (`CustomerPortalTest`):** Verify registration, ALTCHA guard, login redirect to `/my`, booking auto-linking, booking-code claim verification (blocking unauthorized snooping of another phone's guest history), cross-customer isolation, `403` lockout of `customer` from `/owner/*` and `/admin/*`, and unchanged guest checkout flow.
- [ ] **Stakeholder No-Sign-Up Booking UX & Owner Agenda Enhancements:**
  - [ ] **Per-Booking Color-Coding & Multi-Hour Grouping on `/owner`:** Assign distinct per-booking visual accents/group styling on the Owner Agenda single-unit grid and All-Units Timeline so consecutive time blocks booked by different customers (e.g., Customer A `5:00–8:00 PM` vs. Customer B `8:00–10:00 PM`) are distinguishable at a glance while keeping explicit status labels; deduplicate multi-hour reservations into a single grouped card (showing full time span & slot count) in the `/owner` **Needs Attention** rail (`pendingVerifications`, `awaitingCheckIn`).
  - [ ] **Optional Guest Email & 1-Step Payment Screenshot Upload (`/b/{slug}`):** Add nullable `customer_email` to `bookings` and surface an optional **Email** input on the no-sign-up reservation form; allow guests to view payment QR/account details and upload their single payment screenshot (covering all selected hours) directly when clicking **Send Reservation** instead of requiring a separate second step on `/bookings/{code}`, preserving atomic `lockForUpdate()` locking and `ImageUploadService` compression *(`[Needs Confirmation]`: confirm whether payment reference number stays required on the 1-step form for duplicate-receipt blocking or becomes optional)*.
  - [ ] **Additional Direct-to-Owner Payment Channels (MariBank / Bank Transfer):** Extend `PaymentMethod`, `businesses` payment settings (`/owner/settings`), and public checkout beyond `GCash` and `Maya` so businesses can optionally enable and display additional direct-to-owner channels (e.g., `MariBank`, `GoTyme`, bank transfer QR/account details).
  - [ ] **Automated Tests:** Verify owner agenda per-booking visual grouping & deduplicated Needs Attention cards, optional `customer_email` storage, 1-step screenshot upload with atomic slot-lock collision handling and file cleanup, and validation/selection of newly enabled payment methods.
- [ ] **PH SMS Confirmation & Pre-Slot Reminders (REQ-04).**
- [ ] **Optional Third-Party CAPTCHA Upgrade:** Optionally configure `RECAPTCHA_SITE_KEY` + `RECAPTCHA_SECRET_KEY` (or Cloudflare Turnstile) if IP/browser-reputation scoring is needed beyond self-hosted ALTCHA Proof-of-Work.

### Phase 6 — Future Roadmap & Paid Add-On Modules *(Post-Launch / Future)*
- [ ] **In-App Customer-to-Store Chat — "Lazada-Style", Registered Users Only (REQ-17; depends on REQ-02) `[Needs Confirmation]`:**
  - [ ] **Zero-Cost DB Messaging Schema:** Add `chat_conversations` and `chat_messages` tables scoped per `(business_id, customer_user_id)` so in-app messaging incurs zero per-message external fees (unlike SMS/email).
  - [ ] **Registered-Only Storefront Chat UI (`/b/{slug}`):** Add a **"Chat with Store"** widget/drawer for logged-in registered customers; display a login/free-signup prompt to guest visitors to prevent anonymous spam and drive account signups.
  - [ ] **Business Messages Inbox (`/owner/messages`):** Build a Lazada-style inbox with conversation list, unread badges, and live updates via Livewire polling (upgradable to Laravel Reverb WebSockets), enforcing strict `business_id` tenant isolation. *(`[Needs Confirmation]`: confirm whether `business_staff` may reply to customer chat inquiries or Owner-only.)*
  - [ ] **Automated Tests:** Verify guest access is blocked from sending messages, registered customers can only view their own threads, and businesses cannot read or reply to another business's conversations.
- [ ] **[Future Paid Add-On] Automated Store Bot Replies (REQ-17 — Monthly Add-On Monetization) `[Needs Confirmation]`:**
  - [ ] **Add-On Entitlement & Billing Hook:** Add per-business paid add-on flag/billing tracking (small monthly fee on top of the ₱700/mo base subscription) controlled via Super Admin. *(`[Needs Confirmation]`: confirm exact monthly add-on price.)*
  - [ ] **Owner Bot Reply Builder & Auto-Responder:** Allow subscribed store owners to configure greeting messages, keyword/FAQ triggers, and off-hours automated replies in their chat inbox.
  - [ ] **Automated Tests:** Verify bot auto-replies trigger only for businesses with an active paid add-on entitlement and respect configured rules/hours.

---

## Completed (Done)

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
- [x] **Milestone 3.2 — Landing Consolidation, Motion System & Light/Dark Mode:** Unified `/` with embedded `#booking-pass` and `#for-business-owners` smooth-scroll sections (`301` redirects for `/pass` and `/for-business`), `myreservation.space` + KA-FE Electronics branding, `"What else we have"` showcase, reduced-motion-safe ease-in entrances & sliding topbar scroll-spy, `PRODUCT.md`, and system-wide Light/Dark mode.
- [x] **Milestone 3.3 — Full Super Admin Portal, CRM & Financial Reports (REQ-03 Admin Side):** `BusinessAdminService` + full Business/Unit/Owner/Billing CRUD on `/admin/businesses` with Day-1 CRM metadata, `subscription_payments` table/ledger, `/admin/reports` (pending payment proof approvals, channel breakdown, 7-day pulse, Client CRM performance table, CSV export & print view), sticky viewport staff sidebar, and `SuperAdminPortalTest` (50/50 tests passing).

### Phase 4 — Owner Portal & Pickleball Launch Features (See `docs/system_requirements_reference.md`)

#### 4A — Core Launch & Operational Features
- [x] **Owner Subscription Alerts & Proof Upload (REQ-03):** Pre-expiry countdown banner in `/owner`, reusable `SubscriptionRenewalForm` on `/owner`, `/owner/settings`, and `/owner/billing-locked`, and private Super Admin screenshot proof viewer on `/admin/reports`.
- [x] **Half-Hour (30-Min) Upsell Pricing & Full-Hour Continuation Cap (REQ-15):**
  - [x] **Schema & Unit Config:** Add `allow_half_hour` toggle and `half_hour_rate` (e.g., ₱180/30 mins vs. ₱300/hr) to `bookable_units` and support 30-minute sub-slot atomic locking (`active_lock_key`) without breaking standard 1-hour defaults.
  - [x] **Pricing & Continuation Cap Engine (`SlotBookingService` / `SlotAvailabilityService`):** Price standalone 30-minute bookings at `half_hour_rate` and full 1-hour bookings at `rate`; when a 30-minute reservation extends into the adjacent 30 minutes, cap total billing at the standard 1-hour `rate` (e.g., ₱300 total / ₱120 additional balance).
  - [x] **Public Storefront & Owner Settings UI:** Surface 1-hour (best value) vs. 30-minute selection with savings callout on `/b/{slug}` and expose per-unit half-hour pricing controls in `/owner/settings`.
  - [x] **Automated Tests:** Verify 30-minute vs. 1-hour atomic overlap locking, upsell rate calculation, and 30-minute-to-1-hour continuation billing cap (`HalfHourUpsellAndPhase4Test`).
- [x] **Two-Tier Business Accounts (`business_owner` vs. `business_staff`), Granular Staff Permissions & Owner/Admin Profile CRUD (REQ-16):**
  - [x] **Role & Granular Permission Model:** Added `UserRole::BusinessStaff`, `StaffPermission` enum (`check_in`, `manage_walk_ins`, `manage_waitlists`, `reschedule_bookings`, `mark_no_show`, `host_open_play`, plus opt-in `verify_qr_payments`), `EnsureUserIsActive` + 4-layer session revocation (`remember_token` rotation, DB session purge, `Auth::once()` non-enumerating login check, Livewire persistent middleware), and `EnsureHasStaffPermission`.
  - [x] **Super Admin Multi-Profile CRUD (`/admin/businesses`):** Upgraded Team Profiles modal (`BusinessManager` + `BusinessUserService`) to create, edit, change role (`Business Owner` ↔ `Business Staff`), manage granular permissions, reset passwords, and deactivate/reactivate multiple Owner and Staff accounts per business.
  - [x] **Owner-Side Staff & Permission Management (`/owner/staff`):** Built owner-scoped `OwnerStaff` Livewire workspace with presets (`Standard Operations`, `Front Desk Only`, `View-Only Agenda`, `Full Ops + QR Verify`), per-staff granular permission toggles, profile editing, password resets, and immediate deactivation/reactivation.
  - [x] **Staff Operational Scope & Owner-Only Financial Guardrails:** Strictly locked `/owner/reports`, `/owner/settings`, `/owner/staff`, SaaS renewal forms, refund approvals, confirmed-booking disapproval, Open Play creation/cancellation, and cross-rate rescheduling to `business_owner` / `super_admin` (`403 Forbidden` at routes, Livewire actions, and domain services), with neutral `/owner/billing-locked` state for staff.
  - [x] **Automated Tests:** Added `OwnerStaffManagementTest` and extended `StaffAuthAndAuthorizationTest`, `SuperAdminPortalTest`, and `SecurityHardeningTest` covering granular permission enforcement, Zero-Money-Matters guardrails, session revocation, cross-tenant isolation, and anti-escalation.
- [x] **Schedule Moving / Reschedule + Rain Override (REQ-07):** Customer 1-hour-cutoff reschedule on `/bookings/{code}` + owner weather override moving slot locks atomically in `/owner`; hardened so online-paid (`GCash`/`Maya`) guest moves cannot escalate to higher-rate units or run while a refund is pending/approved.
- [x] **Customer Refund Requests & Owner Tracking (REQ-08):** Guest refund request form with reason on `/bookings/{code}` + Owner refund approval/decline modal in `/owner` and cash-flow reconciliation in `/owner/reports`; hardened to block unpaid `OnSite` / unsubmitted manual-QR refund requests and prevent re-submission from overwriting declined owner decisions.
- [x] **Owner Reports Page — `/owner/reports` (REQ-11):** Redesigned Owner & Super Admin financial reports with cash-flow reconciliation, 7-day pulse, refund/moved/walk-in tracking, ledger filters, and formula-safe CSV exports & print views.
- [x] **Owner Self-Service Unit Add/Delete & Business Promos (REQ-05, REQ-10):** Add/rename/update/delete-unused units and publish promos (`3+1 hrs`, `Free water`, etc.) in `/owner/settings`, surfaced on `/` and `/b/{slug}`.
- [x] **Live "Somebody Is Viewing Now" Indicator (REQ-13):** Cache-backed active slot viewer heartbeat (`SlotPresenceService`) + eye icon legend & slot pill on `/b/{slug}`.
- [x] **Natural-Language Directory Search (REQ-01):** `DirectorySearchParser` supporting free-text category/date/time queries, match-reason badges, and typo-tolerant suggestions, bounded to max 120 chars / 6 keywords to prevent SQL/CPU amplification.

#### 4B — Security, Access & Account Hardening
- [x] **Login Bot & Brute-Force Protection — Self-Hosted ALTCHA Proof-of-Work + Optional Google reCAPTCHA v2 (REQ-18):** Replaced the static 3×3 SVG picture picker with a self-hosted **ALTCHA v1 SHA-256 Proof-of-Work** challenge (`LoginCaptchaService`, HMAC-signed salt with expiry, single-use replay protection via cache, Web Crypto + pure-JS SHA-256 solver in `login.blade.php`), strict optional Google reCAPTCHA v2 mode when keys are configured (zero downgrade bypass), bot honeypot (`website_hp`), and dual per-account + per-IP lockout throttling.
- [x] **Owner Disapprove / Cancel for Auto-Confirmed Bookings (Stakeholder Note):** Owner modal & `SlotBookingService::disapproveConfirmedBooking` releasing slot locks anytime with reason and audit trail.
- [x] **Account & User Profile Settings (`super_admin`, `business_owner` & `business_staff`):**
  - [x] **Domain Service (`app/Services/UserProfileService.php`):** Centralized self-service `updateProfile()` (display name + normalized lowercase unique email) and `updatePassword()` strictly bound to the authenticated `$actor` (never accepting a client-supplied `user_id` to eliminate IDOR) with row-level `lockForUpdate()` inside `DB::transaction()`.
  - [x] **Security & Session Hardening:** Enforced current-password verification (`Hash::check`) for both email changes and password updates, strong password validation (`min:8, max:128`) and per-user rate limiting, `remember_token` rotation, revocation of all other active DB sessions (`id != current_session_id`), current session ID regeneration, strict immutability of `role`, `business_id`, `is_active`, and `staff_permissions`, and non-secret `audit_logs` recording.
  - [x] **Portal Routes & UI (`/admin/profile` & `/owner/profile`):** Exposed accessible profile settings (`UserProfile` Livewire component) from the sidebar profile card and mobile drawer in both portals (`auth`, `user.active`, role/business middleware), displaying read-only account context (role badge, assigned business, and for `business_staff`, a read-only summary of enabled operational permissions) alongside Profile Info and Change Password forms.
  - [x] **Automated Tests (`UserProfileSettingsTest`):** Verified `super_admin`, `business_owner`, and `business_staff` can update only their own profile/password; wrong current passwords, duplicate emails, rate-limit excess, deactivated accounts, suspended-business access, and password reuse are rejected; other DB sessions and `remember_token` are revoked on password change; and secrets never appear in `audit_logs`.

#### 4C — UI/UX Polish, Navigation & Agenda Experience
- [x] **Multi-Industry UI Redesign & Interactive Landing Animations:** Softened Light/Dark palette (`Velvet Slate Navy`, `Warm Linen`, `Ocean Sapphire`, `Mist Aqua`), `Host Grotesk` + `Manrope` typography, hero pointer spotlight, breathing schedule grid, clickable booking/waitlist simulator, animated calculator keep-ratio bar, and scroll reveals.
- [x] **Pagination Across Super Admin, Owner & Staff Portals:**
  - [x] **Super Admin & Owner Lists:** Added Livewire pagination (`WithPagination`) with clean reset-on-filter behavior to long tables and feeds across `/admin`, `/admin/businesses`, `/admin/reports`, `/owner/reports`, and `/owner/sessions`.
  - [x] **Staff Portal & Owner Staff Management:** Applied pagination to `/owner/staff` (`staffPage`) with filter resets.
- [x] **UI/UX Fixes — Light/Dark Mode Text Contrast & Missing Animations:**
  - [x] **Light/Dark Mode Text Adaptation:** Fixed Light/Dark text contrast across public, owner, and admin portals (including `/owner` & `/admin` topbars), added per-user Theme Customizer (`Deep & Light Plum` + 5 curated presets synced per login), and locked `/` to the signature Deep & Light Plum brand theme.
  - [x] **Missing Animations & Transitions:** Added cinema-grade bidirectional scroll in/out reveals, scroll-progress ribbon, parallax, 3D card sheen, top-left SweetAlert sound notifications, and mobile-hardened transitions while preserving `prefers-reduced-motion` support.
- [x] **Owner Agenda Calendar / Compact Schedule View (`/owner`):**
  - [x] **Replace Long Vertical Time List:** Redesigned the single-unit hourly list in `/owner` into an at-a-glance compact 2–3 column calendar tile grid with `All Day` / `Morning` / `Afternoon` / `Evening` quick-jump pills and a tap-to-act slot inspection drawer.

### Phase 5 — Multi-Industry Expansion & Laravel Cloud Production Hardening (Completed Items)
- [x] **Structured Room Types (`REQ-06`, `REQ-10`):**
  - [x] **Enum, Schema & Model Helpers (`RoomType`):** Added `App\Enums\RoomType` (13 structured types across *Stays & Lodging*, *Work, Study & Dining*, and *Events & Venues* with `label()`, `shortLabel()`, `group()`, `groupedOptions()`, `synonyms()`, `matchingValuesForToken()`, `matchingValuesForQuery()`, and `stripMatchedPhrases()`), migration `2026_12_19_000002_add_room_type_to_bookable_units_table.php`, `BookableUnit` helpers (`roomTypeLabel()`, `roomTypeShortLabel()`, `roomTypeBadge()`), `Business::distinctRoomTypes()`, and `BookableUnitFactory::withRoomType()`.
  - [x] **Owner & Super Admin CRUD + Audit Trail:** Added grouped optional `room_type` selection & strict validation (`Rule::in(RoomType::values())`) to `OwnerSettings` (`addUnit()`, `saveSettings()`, tenant-scoped unit updates, owner-only access), `BusinessAdminService` (`addUnit()`, `updateUnit()` normalizing empty/invalid values to `null` with `audit_logs` recording), and `BusinessManager` (`saveUnit()` / `unitRoomType`).
  - [x] **Storefront Filters, Directory Search & Pass/Agenda Display:** Added room-type quick-filter pills on `/b/{slug}` (hidden when a business has fewer than 2 distinct room types; filters both hourly grid and `per_day` lodging stays, clearing incompatible selections and resetting invalid `?room_type=` URL params), `/` directory quick-filter bar & natural-language phrase parsing (`"family room"`, `"good for 2"`, `"function hall"`) with `Room Type:` match reason badges and storefront `?room_type=` pass-through links, plus room-type badges/labels on `/bookings/{code}` and `/owner`.
  - [x] **Automated Tests (`StructuredRoomTypesTest`):** Covered enum & phrase-stripping behavior, Owner/Admin CRUD & validation, `business_staff` `403` lockout & cross-tenant isolation, storefront hourly & stay-mode filtering, directory filtering/natural-language search & match badges, and Digital Booking Pass room-type display.
- [x] **Dynamic Multi-Mode Reservations — Short-Time, Per-Day, Per-Month & Room Check-Out:**
  - [x] **3-Layer Dynamic Mode Schema & Models:** Added migration `2026_12_19_000001_add_multi_mode_reservation_and_checkout_support` (`business_categories.default_booking_modes` + `Apartment & Boarding House` baseline category, `businesses.enabled_booking_modes` / `check_in_time` / `check_out_time` / `max_advance_booking_days`, `bookable_units.daily_rate` / `monthly_rate`, `unit_rate_packages` table & `UnitRatePackage` model, `bookings.booking_mode` / `unit_rate_package_id` / `package_label` / `check_in_at` / `check_out_at` / `stay_units_count` / `checked_in_at` / `checked_out_at` / `checked_out_by_user_id`, and `partner_applications.preferred_booking_modes`), extended `PricingModel` (`short_time`, `per_day`, `per_month`) and `BookingStatus::CheckedOut` + `BookingStatus::successfulValues()` across all financial reports & payment ledgers.
  - [x] **Unified Atomic Locking & Stay Engine (`StayBookingService` + `SlotAvailabilityService`):** Implemented atomic `BookableUnit::lockForUpdate()` + batched segment overlap prevention across Short-Time (including cross-midnight), Per-Day (with same-day check-out/check-in turnaround gap), and Per-Month (`addMonthsNoOverflow`), plus 1-Tap Walk-In Stay blocking, 1-Tap Check-Out / Early Move-Out (releasing remaining slot locks while preserving revenue), Owner-Only Extend Stay, and Short-Time Rate Package CRUD (`3h/6h/12h/24h` presets).
  - [x] **Dynamic Admin, Partner, Storefront & Owner Portals:** Wired mode selection into `/admin/categories`, `/admin/businesses`, `/register-business`, and `/owner/settings`; built adaptive mode switching & Short-Time/Per-Day/Monthly checkout on `/b/{slug}` and stay-aware pass details on `/bookings/{code}`; added Stays & Occupancy view, Extend Stay modal, Walk-In Stay modal, and 1-Tap Check-Out to `/owner` and `/owner/check-in`.
  - [x] **Automated Tests (`MultiModeLodgingAndCheckOutTest` + Full Suite):** Verified category defaults, cross-midnight & turnaround locking, monthly early move-out lock release & revenue preservation across all reports, owner-only financial guardrails, cross-tenant isolation, and end-to-end storefront/pass/check-out flows (166/166 tests passing).
- [x] **Server-Side Image Compression & EXIF Stripping on Upload (`ImageUploadService`):**
  - [x] **Shared Compression Service (`app/Services/ImageUploadService.php` + `InvalidImageUploadException`):** Native PHP GD pipeline (`getimagesizefromstring()` pre-decode decompression-bomb guard up to 8000px / 25 MP → `imagecreatefromstring()` + palette-to-truecolor normalization → EXIF auto-orientation via `php://temp` → aspect-ratio-preserving downscale without upscaling → WebP encoding with white-canvas JPEG / crisp PNG fallbacks → `Storage::disk($disk)->put(...)` with UUID filename) supporting presets `receipt` (`max 1600px`, WebP q80), `photo` (`max 1600px`, WebP q78), and `qr` (`max 1000px`, WebP q90 / PNG fallback).
  - [x] **Wired Into All Active Upload Flows:** Replaced every raw `$file->store(...)` across `DigitalBookingPass::submitPaymentProof()` (`payment-proofs`), `SubscriptionRenewalForm::submitProof()` (`subscription-proofs`), `OwnerSettings::saveSettings()` (`payment-qrs` with post-commit old-file deletion & rollback cleanup), and `ShowroomMediaService::addPhoto()` (`showroom-photos` via `OwnerShowroom` & `OwnerSettings`), standardizing validation (`mimes:jpg,jpeg,png,webp`, `max:5120`).
  - [x] **Automated Tests (`ImageUploadServiceTest` + `ImageUploadCompressionFlowsTest`):** Verified downscaling, no-upscaling, WebP compression, EXIF orientation rotation & metadata stripping, palette/transparent PNG & fallback encoding, decompression-bomb / corrupt-file rejection, and cleanup on failed persistence (161/161 tests passing).
- [x] **Dynamic Business Categories & Super Admin Category Console (`/admin/categories`, `REQ-01` / `REQ-06`):**
  - [x] **Relational Schema & Migration Backfill (`business_categories`):** Replaced the hardcoded `App\Enums\BusinessCategory` enum with a database-backed `business_categories` table (`name`, `slug`, `summary`, `default_unit_label`, `default_session_label`, `default_group_sessions_enabled`, `search_keywords`, `sort_order`, `is_active`, `show_in_showcase`), migrated and backfilled `businesses.business_category_id` and `partner_applications.business_category_id` with `restrictOnDelete()`, and seeded 10 baseline categories (including `Pension House & Stays`, `Coffee Shop & Tables`, and `Study Hub & Co-Working`).
  - [x] **Domain Service & Super Admin Console (`BusinessCategoryService` + `/admin/categories`):** Built cached CRUD, up/down ordering, archive/activate toggle, safe delete with atomic reassignment of linked businesses/applications, last-active-category protection, reserved `'all'` slug guard, and full `audit_logs` tracking inside `CategoryManager` + Admin navigation.
  - [x] **Dynamic Public Discovery, Showcase & Search:** Wired `/`, the `"What else we have?"` showcase grid, `DirectorySearchParser` keyword synonyms, `PartnerApplicationForm`, `BusinessManager`, `AdminDashboard`, and `AdminReportService` to read dynamically from `BusinessCategoryService` with eager-loaded `businessCategory` relations (`BusinessCategoryManagementTest`).
- [x] **Payment-First Check-In QR Gating, Owner Dashboard Controls & Dedicated Payment History (`/owner/payments`):**
  - [x] **Pay-First Public Checkout & Check-In QR Gating (`SlotBookingService` + `BusinessSlotBooking` + `DigitalBookingPass`):** Removed `Pay On-Site` from public online checkout (`/b/{slug}`) and `/owner/settings` (retaining `on_site` strictly internally for 1-Tap Walk-In Blocks & reporting); required both GCash/Maya reference # and receipt screenshot before confirmation or manual review; locked new online bookings under `pending_verification` in both modes and gated the Check-In QR until `confirmed`/`checked_in`; stopped hold expiry once proof is submitted in Manual mode; updated waitlist promotions to enter a `pending_verification` payment hold with e-wallet selection on the pass; added `payment_verified_by_user_id`, `payment_denied_at`, and `payment_denied_by_user_id` migration + `PaymentDenialReason` enum.
  - [x] **Owner Dashboard Quick Mode Toggle, Anytime Spot-Check & Unified Denial Modal (`/owner`):** Added owner-only `Auto-Confirm` ↔ `Manual Verify` quick toggle (`BusinessPaymentSettingsService`), exposed verification badge, ref #, and `View Receipt ↗` spot-check in the Slot Inspection Drawer for confirmed & checked-in bookings, and replaced Reject Hold / Disapprove Booking with a shared `<x-myres.payment-denial-modal />` (common reasons dropdown + custom reason textbox).
  - [x] **Updated Business Settings Notes (`/owner/settings`) & Dedicated Owner Payment History (`/owner/payments`):** Rewrote Auto-Confirm vs. Manual Verification helper notes and limited public checkout toggles to GCash/Maya; built owner-only 2-tab `OwnerPayments` + `OwnerPaymentHistoryService` + owner-scoped `SubscriptionPaymentProofController`, linked in sidebar/mobile drawer and cross-linked from `/owner/reports`.
  - [x] **Automated Tests (`PaymentVerificationAndHistoryTest` + Full Suite):** Verified all payment-first flows, QR gating, mode toggle, spot-check, unified denial modal, `/owner/payments` 2-tab filtering, tenant isolation, and `403` lockout for `business_staff` (119/119 passing).
- [x] **Business Self-Registration + Admin Approval Queue (REQ-12):** Public partner onboarding form (`PartnerApplicationForm` + `PartnerApplicationService`) with honeypot/rate limiting and Super Admin Approve / Decline modals in `/admin/businesses` (`PartnerApplicationFlowTest`).
- [x] **Laravel Cloud Deployment & Production Cutover:**
  - [x] **Persistent Object Storage (Cloudflare R2 / S3):** Installed `league/flysystem-aws-s3-v3 "^3.0"`, replaced hardcoded `'local'` disk calls in `DigitalBookingPass`, `BookingPaymentProofController`, `SubscriptionRenewalForm`, and `SubscriptionPaymentProofController` with default `Storage::disk()` (following `FILESYSTEM_DISK`).
  - [x] **Trusted Reverse Proxy (`NV-01`):** Configured `$middleware->trustProxies(at: '*')` in `bootstrap/app.php` so `$request->ip()`, HTTPS scheme detection, Livewire signed upload URLs, and per-IP rate limiters resolve real visitor IPs behind Laravel Cloud's load balancer.
  - [x] **Multi-Replica Scheduler Lock:** Added `->onOneServer()` to `subscriptions:check-expirations` in `routes/console.php`.
  - [x] **Cloud Provisioning, Secrets & Production Deployment:** System deployed on Laravel Cloud (`myreservation.space`) with MySQL, Valkey, private Cloud Object Storage, Scheduler, build/deploy pipeline, and production environment configuration.
