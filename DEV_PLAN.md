# RALLY — Multi-Industry B2B2C Reservation SaaS Development Plan

> **Source of Truth:** Always follow [AGENTS.md](./AGENTS.md) for business rules, SaaS subscription gating, direct-to-owner payment verification, concurrency invariants, and architectural constraints.  
> **UI/UX & Color Theme Specification:** Evolved from Midnight Slate & Royal Indigo ([docs/rally_color_theme_rationale.md](./docs/rally_color_theme_rationale.md)) to the softened **Velvet Slate Navy, Warm Linen, Ocean Sapphire & Mist Aqua** palette (`Host Grotesk` display + `Manrope` UI + `JetBrains Mono`) with Light/Dark mode and reduced-motion-safe interactive landing animations.  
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

## Current Priority Queue

1. **Priority 1 — Server-Side Image Compression & EXIF Stripping (`ImageUploadService`):** Build native GD WebP/JPEG compression + EXIF stripping and wire it into `DigitalBookingPass` and `SubscriptionRenewalForm` uploads *(see Phase 5 → `ImageUploadService`)*.
2. **Priority 2 — Owner Agenda Calendar / Compact Schedule View (`/owner`):** Replace the tall vertical hourly list in `/owner` with an at-a-glance calendar / compact time-grid view and tap-to-act drawers/popovers *(see Phase 4 → Owner Agenda Calendar)*.
3. **Priority 3 — UI/UX Fixes (Light/Dark Mode Contrast & Missing Animations):** Fix light/dark text contrast regressions (e.g., `/owner` topbar business name) and restore absent UI transitions/micro-interactions across portals *(see Phase 4 → UI/UX Fixes)*.
4. **Priority 4 — Half-Hour (30-Min) Upsell Pricing & Full-Hour Continuation Cap (`REQ-15`):** Implement 30-min upsell pricing & continuation cap *(see Phase 4 → `REQ-15`)*.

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
- [x] **Milestone 3.2 — Landing Consolidation, Motion System & Light/Dark Mode:** Unified `/` with embedded `#booking-pass` and `#for-business-owners` smooth-scroll sections (`301` redirects for `/pass` and `/for-business`), `myreservation.space` + KA-FE Electronics branding, `"What else we have"` showcase, reduced-motion-safe ease-in entrances & sliding topbar scroll-spy, `PRODUCT.md`, and system-wide Light/Dark mode.
- [x] **Milestone 3.3 — Full Super Admin Portal, CRM & Financial Reports (REQ-03 Admin Side):** `BusinessAdminService` + full Business/Unit/Owner/Billing CRUD on `/admin/businesses` with Day-1 CRM metadata, `subscription_payments` table/ledger, `/admin/reports` (pending payment proof approvals, channel breakdown, 7-day pulse, Client CRM performance table, CSV export & print view), sticky viewport staff sidebar, and `SuperAdminPortalTest` (50/50 tests passing).

### Phase 4 — Owner Portal & Pickleball Launch Features (See `docs/system_requirements_reference.md`)
- [x] **Owner Subscription Alerts & Proof Upload (REQ-03):** Pre-expiry countdown banner in `/owner`, reusable `SubscriptionRenewalForm` on `/owner`, `/owner/settings`, and `/owner/billing-locked`, and private Super Admin screenshot proof viewer on `/admin/reports`.
- [ ] **Half-Hour (30-Min) Upsell Pricing & Full-Hour Continuation Cap (REQ-15):**
  - [ ] **Schema & Unit Config:** Add `allow_half_hour` toggle and `half_hour_rate` (e.g., ₱180/30 mins vs. ₱300/hr) to `bookable_units` and support 30-minute sub-slot atomic locking (`active_lock_key`) without breaking standard 1-hour defaults.
  - [ ] **Pricing & Continuation Cap Engine (`SlotBookingService` / `SlotAvailabilityService`):** Price standalone 30-minute bookings at `half_hour_rate` and full 1-hour bookings at `rate`; when a 30-minute reservation extends into the adjacent 30 minutes, cap total billing at the standard 1-hour `rate` (e.g., ₱300 total / ₱120 additional balance).
  - [ ] **Public Storefront & Owner Settings UI:** Surface 1-hour (best value) vs. 30-minute selection with savings callout on `/b/{slug}` and expose per-unit half-hour pricing controls in `/owner/settings`.
  - [ ] **Automated Tests:** Verify 30-minute vs. 1-hour atomic overlap locking, upsell rate calculation, and 30-minute-to-1-hour continuation billing cap.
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
- [x] **Multi-Industry UI Redesign & Interactive Landing Animations:** Softened Light/Dark palette (`Velvet Slate Navy`, `Warm Linen`, `Ocean Sapphire`, `Mist Aqua`), `Host Grotesk` + `Manrope` typography, hero pointer spotlight, breathing schedule grid, clickable booking/waitlist simulator, animated calculator keep-ratio bar, and scroll reveals.
- [x] **Natural-Language Directory Search (REQ-01):** `DirectorySearchParser` supporting free-text category/date/time queries, match-reason badges, and typo-tolerant suggestions, bounded to max 120 chars / 6 keywords to prevent SQL/CPU amplification.
- [x] **Login Bot & Brute-Force Protection — Self-Hosted ALTCHA Proof-of-Work + Optional Google reCAPTCHA v2 (REQ-18):** Replaced the static 3×3 SVG picture picker with a self-hosted **ALTCHA v1 SHA-256 Proof-of-Work** challenge (`LoginCaptchaService`, HMAC-signed salt with expiry, single-use replay protection via cache, Web Crypto + pure-JS SHA-256 solver in `login.blade.php`), strict optional Google reCAPTCHA v2 mode when keys are configured (zero downgrade bypass), bot honeypot (`website_hp`), and dual per-account + per-IP lockout throttling.
- [x] **Owner Disapprove / Cancel for Auto-Confirmed Bookings (Stakeholder Note):** Owner modal & `SlotBookingService::disapproveConfirmedBooking` releasing slot locks anytime with reason and audit trail.
- [ ] **Pagination Across Super Admin, Owner & Staff Portals:**
  - [ ] **Super Admin & Owner Lists:** Add Livewire pagination (`WithPagination`) with clean reset-on-filter behavior to long tables and feeds across `/admin`, `/admin/businesses`, `/admin/reports`, `/owner/reports`, and `/owner/sessions`.
  - [ ] **Staff Portal & Owner Staff Management (Conditional on Staff Creation):** Once owner-side staff creation and the `business_staff` role (REQ-16) are added, apply pagination to staff-facing operational lists and the owner's staff account list.
- [ ] **UI/UX Fixes — Light/Dark Mode Text Contrast & Missing Animations:**
  - [ ] **Light/Dark Mode Text Adaptation:** Audit and fix text elements that fail to switch colors cleanly between Light and Dark modes (e.g., dark text blending into dark headers/surfaces such as the business name in the `/owner` topbar) across public, owner, and admin portals.
  - [ ] **Missing Animations & Transitions:** Audit and restore absent UI transitions/micro-interactions across landing, storefront, and staff workspaces while preserving `prefers-reduced-motion` support.
- [ ] **Owner Agenda Calendar / Compact Schedule View (`/owner`):**
  - [ ] **Replace Long Vertical Time List:** Redesign the single-unit hourly list in `/owner` into an at-a-glance calendar / compact time-grid view (e.g., day/week calendar or compact multi-unit schedule grid with quick time-block jumps and tap-to-inspect action drawers/popovers) so owners do not have to scroll through a long vertical list of times to locate or manage a slot.
- [x] **Account & User Profile Settings (`super_admin`, `business_owner` & `business_staff`):**
  - [x] **Domain Service (`app/Services/UserProfileService.php`):** Centralized self-service `updateProfile()` (display name + normalized lowercase unique email) and `updatePassword()` strictly bound to the authenticated `$actor` (never accepting a client-supplied `user_id` to eliminate IDOR) with row-level `lockForUpdate()` inside `DB::transaction()`.
  - [x] **Security & Session Hardening:** Enforced current-password verification (`Hash::check`) for both email changes and password updates, strong password validation (`min:8, max:128`) and per-user rate limiting, `remember_token` rotation, revocation of all other active DB sessions (`id != current_session_id`), current session ID regeneration, strict immutability of `role`, `business_id`, `is_active`, and `staff_permissions`, and non-secret `audit_logs` recording.
  - [x] **Portal Routes & UI (`/admin/profile` & `/owner/profile`):** Exposed accessible profile settings (`UserProfile` Livewire component) from the sidebar profile card and mobile drawer in both portals (`auth`, `user.active`, role/business middleware), displaying read-only account context (role badge, assigned business, and for `business_staff`, a read-only summary of enabled operational permissions) alongside Profile Info and Change Password forms.
  - [x] **Automated Tests (`UserProfileSettingsTest`):** Verified `super_admin`, `business_owner`, and `business_staff` can update only their own profile/password; wrong current passwords, duplicate emails, rate-limit excess, deactivated accounts, suspended-business access, and password reuse are rejected; other DB sessions and `remember_token` are revoked on password change; and secrets never appear in `audit_logs`.

### Phase 5 — Multi-Industry Expansion & Laravel Cloud Production Hardening
- [x] **Business Self-Registration + Admin Approval Queue (REQ-12):** Public partner onboarding form (`PartnerApplicationForm` + `PartnerApplicationService`) with honeypot/rate limiting and Super Admin Approve / Decline modals in `/admin/businesses` (`PartnerApplicationFlowTest`).
- [ ] **Laravel Cloud Deployment Preparation (Pre-Launch Blockers):**
  - [x] **Persistent Object Storage (Cloudflare R2 / S3):** Installed `league/flysystem-aws-s3-v3 "^3.0"`, replaced hardcoded `'local'` disk calls in `DigitalBookingPass`, `BookingPaymentProofController`, `SubscriptionRenewalForm`, and `SubscriptionPaymentProofController` with default `Storage::disk()` (following `FILESYSTEM_DISK`). *(Attach a private Cloud Object Storage bucket as default disk in Laravel Cloud.)*
  - [x] **Trusted Reverse Proxy (`NV-01`):** Configured `$middleware->trustProxies(at: '*')` in `bootstrap/app.php` so `$request->ip()`, HTTPS scheme detection, Livewire signed upload URLs, and per-IP rate limiters resolve real visitor IPs behind Laravel Cloud's load balancer.
  - [x] **Multi-Replica Scheduler Lock:** Added `->onOneServer()` to `subscriptions:check-expirations` in `routes/console.php`. *(Enable Laravel Cloud Scheduler and attach MySQL + Valkey/database cache in Laravel Cloud.)*
  - [ ] **Cloud Provisioning, Secrets & Cutover:** Attach MySQL + Valkey + private Cloud Object Storage bucket, enable Laravel Cloud Scheduler, configure production env vars/secrets (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `CAPTCHA_ENABLED=true`, `ALTCHA_MAX_NUMBER=100000`, initial admin seed password), set build (`composer install --no-dev --optimize-autoloader && npm ci && npm run build`) & deploy (`php artisan migrate --force`) commands, verify `myreservation.space` DNS/SSL, and run Desktop (`1440×900`) + Mobile (`390×844`) Light/Dark smoke QA.
- [ ] **Server-Side Image Compression & EXIF Stripping on Upload (`ImageUploadService`):**
  - [ ] **Shared Compression Service (`app/Services/ImageUploadService.php`):** Native PHP GD pipeline (`imagecreatefromstring` → EXIF auto-orientation → aspect-ratio-preserving downscale without upscaling → re-encode to WebP with JPEG fallback → write via `Storage::disk($disk)->put(...)` with UUID filename) supporting profile presets: `receipt` (`max 1600px`, WebP q80), `photo` (`max 1600px`, WebP q78), and `qr` (`max 1000px`, WebP q90 / PNG to preserve crisp QR edges).
  - [ ] **Wire Into Active Upload Flows:** Replace raw `$file->store(...)` in `DigitalBookingPass::submitPaymentProof()` (`payment-proofs`, default private disk) and `SubscriptionRenewalForm::submitProof()` (`subscription-proofs`, default private disk), keeping strict validation (`mimes:jpg,jpeg,png,webp`, `max:5120`, max pixel guard against decompression bombs) and cleanup on failure.
  - [ ] **Reusable for Future Uploads:** Reuse `ImageUploadService` for upcoming `cover_photo_path`, `gallery_photos` (public disk), and `gcash_qr_path` / `maya_qr_path` uploads.
  - [ ] **Automated Tests (`ImageUploadServiceTest` + feature assertions):** Verify downscaling, WebP output & size reduction, EXIF stripping, decompression-bomb / invalid-image rejection, and cleanup on failed booking/subscription submission.
- [ ] **Expanded Categories, Layout Photos & Room Types (REQ-01, REQ-06, REQ-10):** Add `Pension House`, `Coffee Shop`, `Study Hub` categories, area/floor-plan photo uploads (using a public Cloud bucket named `public`), and structured room types.
- [ ] **Multi-Hour Rate Packages & Overnight Stays (Lodge / Inn / Short-Time Support):**
  - [ ] **Schema & Package Rates (`unit_rate_packages`):** Add a per-unit rate package table (e.g., `3 hrs = ₱450`, `6 hrs = ₱750`, `12 hrs = ₱1,100`, `24 hrs / Overnight = ₱1,600`) with duration in minutes, fixed package price, label, and active toggle alongside standard hourly rates.
  - [ ] **Atomic Multi-Slot & Cross-Midnight Locking (`SlotBookingService` / `SlotAvailabilityService`):** Selecting a duration package locks all underlying time blocks atomically via `lockForUpdate()` and `active_lock_key` across the full stay window, including optional overnight / cross-midnight spans (e.g., 9:00 PM → 9:00 AM next day) and 24-hour operating schedules.
  - [ ] **Package-Aware Daily Cap:** Allow lodge/inn businesses to raise or disable `max_daily_hours_per_customer` (currently capped at 12) so 12-hour and 24-hour package bookings are not blocked by anti-hoarding limits.
  - [ ] **Storefront & Owner Settings UI:** Let customers pick a check-in time + duration package on `/b/{slug}` with clear package pricing, and let owners manage rate packages per unit in `/owner/settings`.
  - [ ] **Automated Tests:** Verify multi-hour package pricing, atomic overlap prevention across consecutive/cross-midnight slots, expiration/cancellation lock release, and package-aware daily cap enforcement.
- [ ] **Phone-Linked Optional Customer Accounts (REQ-02).**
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
