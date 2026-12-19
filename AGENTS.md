# AGENTS.md

Guidance for AI coding agents working on the **myreservation.space** (internal prefix: `myres`) repository. Read this fully before making changes.

---

## Project Overview

**myreservation.space** is a generalized, multi-industry **B2B2C reservation, waitlist queuing, optional group-session, and direct-to-owner payment verification SaaS platform** built with Laravel 13, Livewire 4, and Tailwind CSS v4.

It supports any slot- or resource-based business across categories including **Sports Courts (`sports_court`)**, **Salons & Spas (`salon_spa`)**, **Clinics & Wellness (`clinic`)**, **Studios & Creative (`studio`)**, **Rentals & Bays (`rental`)**, **Event Spaces (`events`)**, and **Other (`other`)**.

* **Public Customers (No Login Required):** Browse businesses on `/` by industry category, keyword, date, and time window; view live availability on `/b/{slug}`; reserve single or multi-unit slots (`BookableUnit`) with instant confirmation or direct-to-owner GCash/Maya QR payment verification; join per-slot waitlist queues when prime slots are full; receive a scannable Digital QR Booking Pass (`/bookings/{booking_code}`); self-cancel when plans change; or join optional capped Group/Batch Sessions (`/sessions/{session}`).
* **Business Owners (`business_owner`):** Log into a mobile-first companion portal scoped strictly to their assigned business (`/owner`, `/owner/check-in`, `/owner/settings`) to manage today's agenda, approve or reject pending QR payment holds, tap **"1-Tap Walk-In Block"** for physical walk-ins, scan booking QR passes for check-in, manually **"Promote Next in Queue"** when a slot opens, and configure operating hours, terminology (`unit_label`, `session_label`), payment QR details, and the Auto-Confirm vs. Manual Payment Approval toggle.
* **Super Admins (`super_admin`):** Onboard multi-industry businesses, configure initial units and owners, monitor global bookings/queues and immutable audit logs (`/admin`, `/admin/businesses`), and manage B2B SaaS subscriptions with 1-tap actions (**Record Payment / +30 Days**, **Manually Suspend Access**, **Reactivate Access**).

---

## B2B SaaS Monetization & Direct-to-Owner Payment Model

1. **Flat Monthly SaaS Subscription (₱700/month):**
   - Business owners pay a flat **₱700/month** subscription with a **30-day free trial**, **0% per-booking commission**, and **no lock-in**.
   - Businesses track `subscription_status` (`trial`, `active`, `past_due`, `suspended`), `trial_ends_at`, `subscription_ends_at`, `is_manually_suspended`, and `suspension_reason`.
   - When a business's trial or paid subscription expires (automatically flipped via daily `subscriptions:check-expirations` command) or is manually suspended by a `super_admin`, `EnsureBusinessSubscriptionActive` redirects `/owner/*` routes to `/owner/billing-locked` with renewal instructions while preserving all historical data, and public bookings on `/b/{slug}` pause gracefully.
2. **Direct-to-Owner Payment Verification (Zero Gateway Splitting — Payment-First Check-In QR Gating):**
   - myreservation.space does not process, hold, or split customer funds. All public online reservations require direct e-wallet payment to the business owner's **GCash** or **Maya** account (`PaymentMethod::OnSite` is retained strictly internally for 1-Tap Walk-In Blocks and historical cash reporting).
   - Every new online reservation locks the slot under a temporary hold (`pending_verification` with `hold_expires_at = now() + payment_hold_minutes`, default 15 minutes) in **both** modes, keeping the Check-In QR hidden until status is `confirmed` (or `checked_in`).
   - Customers must submit **both** a payment reference number and a receipt screenshot on their booking pass; duplicate reference numbers within the same business are blocked and logged.
   - **Auto-Confirm Mode (`auto_confirm_bookings = true`):** valid ref # + screenshot immediately transitions to `confirmed` and unlocks the Check-In QR while keeping the proof inspectable and disapprovable anytime by the owner.
   - **Manual Verification Mode (`auto_confirm_bookings = false`):** submitting proof stops hold expiry and queues the booking (`Proof Submitted · Awaiting Owner Approval`), keeping the Check-In QR hidden until the owner (or staff with `verify_qr_payments`) approves. Unpaid holds expire automatically and release their slot lock (`expired`).

---

## Tech Stack

* **Backend:** PHP 8.3+, Laravel 13
* **Database:** MySQL (`utf8mb4`) in production/local; SQLite `:memory:` supported for automated tests
* **Frontend:** Livewire 4 + Blade, Tailwind CSS v4 (via Vite), Alpine.js (bundled with Livewire 4)
* **Testing & Formatting:** PHPUnit (`php artisan test`), Laravel Pint (`vendor/bin/pint`)
* **Hosting:** Laravel Cloud (deploys from GitHub `main`)
* **Local Environment:** Windows + XAMPP, project at `C:\xampp\htdocs\court-booking`
* **Timezone:** `Asia/Manila`

Do not introduce Bootstrap, React, Vue, Inertia, or complex DDD/repository layers.

---

## Commands

```bash
composer install
npm install
php artisan migrate
php artisan db:seed
php artisan serve                          # backend
npm run dev                                # Vite, in a second terminal
php artisan subscriptions:check-expirations # auto-suspend expired trials/subscriptions
php artisan test                           # run the test suite
vendor/bin/pint                            # format PHP code
npm run build                              # production assets
```

Run `php artisan test`, `vendor/bin/pint`, and `npm run build` before considering any task done.

---

## URL Architecture, Roles, and Permissions

Roles live in a `role` column on `users` (`business_owner`, `super_admin`), plus a nullable `business_id` foreign key on `users` that binds a `business_owner` to their specific business. Customers book or join queues as public guests using their name, phone number, and an unguessable `booking_code` pass URL.

| Route | Portal / Purpose | Middleware |
| :--- | :--- | :--- |
| `/` | Multi-industry business directory, date/time availability search & B2B owner calculator | Public |
| `/b/{business:slug}` | Business landing, live slot matrix, instant/QR hold booking & waitlist (`/venues/{slug}` 301 redirects here) | Public |
| `/pass` | Guest booking code lookup | Public |
| `/bookings/{booking:booking_code}` | Scannable Digital QR Booking Pass, QR payment proof submission & self-cancel | Public |
| `/sessions/{session}` | Optional Group / Batch Queue Session board (`/open-play/{session}` alias) | Public |
| `/login`, `POST /login`, `POST /logout` | Rate-limited staff authentication | Public / Auth |
| `/owner` | Business Owner Companion — Today's Agenda, Needs Attention & Live Timeline | `auth`, `role:business_owner,super_admin`, `owner.business`, `business.subscription` |
| `/owner/check-in` | QR & booking code verification check-in | `auth`, `role:business_owner,super_admin`, `owner.business`, `business.subscription` |
| `/owner/payments` | Owner-only 2-tab Payment History (Customer Booking Payments + Platform Subscription Payments) | `auth`, `user.active`, `role:business_owner,super_admin`, `owner.business`, `business.subscription` |
| `/owner/settings` | Business hours, labels, unit rates/toggles, payment QR & auto-confirm settings | `auth`, `role:business_owner,super_admin`, `owner.business`, `business.subscription` |
| `/owner/billing-locked` | Subscription cutoff lock screen with renewal instructions | `auth`, `role:business_owner,super_admin`, `owner.business` |
| `/admin` | Super Admin Operations Monitor, KPIs, bookings & audit trail | `auth`, `user.active`, `role:super_admin` |
| `/admin/businesses` | Business onboarding, unit management & subscription cutoff controls (`/admin/venues` redirects here) | `auth`, `user.active`, `role:super_admin` |
| `/admin/categories` | Dynamic business category CRUD, display order, landing showcase & search keyword management | `auth`, `user.active`, `role:super_admin` |

**Authorization & Multi-Tenant Isolation Rules:**
1. Authorization is enforced server-side inside every Livewire action (`EnsureOwnerHasBusinessAccess::assertCanAccessBusiness()` or explicit role check), never only via route middleware or hidden buttons.
2. Every `business_owner` query and action **must** verify `$business->id === auth()->user()->business_id`. A Business Owner must never read or mutate another business's units, bookings, payment proofs, or queues.
3. All `/owner/*` operational routes (except `/owner/billing-locked`) **must** pass `EnsureBusinessSubscriptionActive`.

---

## Data Model (Core Tables)

1. **`business_categories`**: `id`, `name`, `slug` (unique), `summary` (nullable), `default_unit_label`, `default_session_label`, `default_group_sessions_enabled` (bool), `search_keywords` (nullable), `sort_order` (unsigned small int), `is_active` (bool), `show_in_showcase` (bool). Managed dynamically by `super_admin` via `/admin/categories` (`BusinessCategoryService`).
2. **`businesses`**: `id`, `name`, `slug` (unique), `business_category_id` (FK to `business_categories`, restrict on delete), `unit_label` (e.g. `Court`, `Chair`, `Room`, `Studio`), `session_label` (e.g. `Open Play`, `Walk-In Queue`, `Group Session`), `group_sessions_enabled` (bool), `address`, `lat` (nullable), `lng` (nullable), `contact_phone`, `description` (nullable), `rules` (nullable), `cover_photo_path` (nullable), `gallery_photos` (JSON nullable), `operating_open_time` (default `06:00:00`), `operating_close_time` (default `22:00:00`), `max_daily_hours_per_customer` (unsigned tiny int, default `2`), `status` (`active` | `inactive`), `subscription_status` (`trial` | `active` | `past_due` | `suspended`), `trial_ends_at` (nullable), `subscription_ends_at` (nullable), `is_manually_suspended` (bool), `suspension_reason` (nullable), `gcash_qr_path` (nullable), `maya_qr_path` (nullable), `gcash_account_name` (nullable), `gcash_account_number` (nullable), `accepted_payment_methods` (JSON nullable), `auto_confirm_bookings` (bool, default `true`), `payment_hold_minutes` (unsigned small int, default `15`).
3. **`bookable_units`**: `id`, `business_id` (FK), `name` (e.g. `Court 1`, `Styling Chair 1`, `Room A`), `description` (nullable), `rate` (decimal 10,2, default `0`), `slot_duration_minutes` (unsigned small int, default `60`), `capacity` (unsigned small int, default `1`), `metadata` (JSON nullable), `is_active` (bool).
4. **`bookings`**: `id`, `booking_code` (unique, e.g. `MR-20261203-X8F2K9`; legacy `RL-` codes remain valid in lookup and QR check-in), `business_id` (FK), `customer_name`, `phone`, `booking_type` (`standard` | `group_session` | `event_block` | `walk_in`), `status` (`pending_verification` | `confirmed` | `waitlisted` | `checked_in` | `cancelled` | `no_show` | `expired`), `queue_position` (unsigned small int, nullable), `payment_method` (`gcash` | `maya` | `on_site`), `total_amount` (decimal 10,2), `payment_reference_number` (nullable, unique per `business_id`), `payment_proof_path` (nullable), `payment_submitted_at` (nullable), `payment_verified_at` (nullable), `payment_verified_by_user_id` (nullable FK), `payment_denied_at` (nullable), `payment_denied_by_user_id` (nullable FK), `hold_expires_at` (nullable), `is_duplicate_reference_flagged` (bool), `external_bridge_url` (nullable), `cancelled_reason` (nullable).
5. **`booking_slots`**: `id`, `booking_id` (FK), `bookable_unit_id` (FK), `date`, `start_time`, `end_time`, `unit_rate` (decimal 10,2), `active_lock_key` (nullable unique string set only when parent booking holds a slot lock: `pending_verification`, `confirmed`, or `checked_in`).
6. **`group_sessions`**: `id`, `business_id` (FK), `bookable_unit_id` (FK), `title`, `slug` (unique), `session_date`, `start_time`, `end_time`, `max_participants`, `rate_per_participant`, `status` (`open` | `full` | `in_progress` | `completed` | `cancelled`).
7. **`group_session_registrations`**: `id`, `group_session_id` (FK), `booking_id` (nullable FK), `participant_name`, `contact`, `queue_number`, `status` (`registered` | `waitlist` | `checked_in` | `active` | `cancelled`).
8. **`audit_logs`**: `id`, `user_id` (nullable FK), `business_id` (nullable FK), `action`, `subject`, `old_values` (JSON nullable), `new_values` (JSON nullable), `timestamps`.
9. **`users`**: standard Laravel table plus `role` (`business_owner` | `business_staff` | `super_admin`) and `business_id` (nullable FK to `businesses`).

---

## Core Business Rules & Invariants

1. **Zero Double-Booking Invariant:**
   * All slot reservations, payment hold releases, queue promotions, and walk-in blocks must run inside `DB::transaction()` using row locks (`lockForUpdate()`) and the unique database constraint on `booking_slots.active_lock_key` so two concurrent requests can never lock the same `(bookable_unit_id, date, start_time)`.
2. **Subscription Cutoff Gate:**
   * `EnsureBusinessSubscriptionActive` blocks suspended or expired-trial/expired-subscription owners from `/owner/*` (redirecting to `/owner/billing-locked`).
   * Daily Artisan command `subscriptions:check-expirations` marks expired `trial` and `active` businesses as `suspended` and logs `subscription.auto_suspended` to `audit_logs`.
   * Public bookings on `/b/{slug}` pause gracefully when a business is suspended while preserving all records.
3. **Direct-to-Owner Payment Verification & Anti-Ghosting (Payment-First):**
   * Public online bookings accept `gcash` / `maya` only (`on_site` is internal to Walk-In Blocks & reporting) and always start as `pending_verification` with `hold_expires_at = now() + payment_hold_minutes`. Check-In QR stays hidden until `confirmed` or `checked_in`.
   * Both payment reference number and receipt screenshot are required on proof submission. In Auto-Confirm mode (`auto_confirm_bookings = true`), valid proof confirms immediately (`payment_verified_by_user_id = null`, audit `payment.auto_confirmed`); in Manual mode, valid proof stops hold expiry and awaits owner/staff approval (`payment_verified_by_user_id = $actor->id`).
   * Submitting a duplicate `payment_reference_number` within the same `business_id` is blocked (`DuplicatePaymentReferenceException` + unique DB index `[business_id, payment_reference_number]`) and logged to `audit_logs`.
   * Expired unpaid holds (without submitted proof) automatically release their `active_lock_key` and transition to `expired`.
4. **Daily Anti-Hoarding Cap:**
   * `SlotBookingService` enforces `$business->max_daily_hours_per_customer` across normalized PH phone variants (`PhoneNormalizer`) for statuses `pending_verification`, `confirmed`, `checked_in`, and `waitlisted`.
5. **Per-Slot Waitlist Queue & Manual Owner Promotion:**
   * Already-booked slots allow guests to join a sequential waitlist (`queue_position` `1, 2, 3...`, `active_lock_key = null`).
   * Releasing a slot does not auto-promote; the Business Owner triggers **"Promote Next in Queue"** (`promoteNextInQueue()`).
6. **1-Tap Walk-In Blocker:**
   * Owners can lock/unblock open slots on-site as `booking_type = walk_in` (`WalkInBlockerService`).
7. **Audit Trail:**
   * Bookings, payment submissions/approvals/rejections, duplicate-reference blocks, expired holds, walk-in blocks, queue promotions, check-ins, settings updates, and subscription changes are logged in `audit_logs`.

---

## Frontend and UX (myreservation.space Brand & Color Theme)

> **Design Source of Truth:** Follow [docs/myres_color_theme_rationale.md](./docs/myres_color_theme_rationale.md) for the **myreservation.space** color palette (Midnight Slate & Royal Indigo) and contrast rules.

* **myreservation.space Multi-Industry Color Palette:**
  * **Midnight Slate (`#111827` / `myres-ink`, Deep `#0B0F19` / `myres-ink-deep`):** Primary brand foundation — navbar, footer, hero headers, major headings, and QR foreground.
  * **Royal Indigo (`#4338CA` / `myres-accent`, Hover `#3730A3` / `myres-accent-hover`):** Primary CTAs and selected slots. **Always pair with `#FFFFFF` white text (8.6:1 AAA); never dark text on indigo.**
  * **Periwinkle Highlight (`#A5B4FC` / `myres-accent-light`):** High-contrast accent text, icons, and live dots on dark `myres-ink` surfaces (9.3:1 AAA).
  * **Soft Indigo Tint (`#EEF2FF` / `myres-accent-soft`):** Subtle active badges and selected summary chips on light surfaces.
  * **Cool Porcelain (`#F6F7F9` / `myres-canvas`):** Main page canvas behind cards.
  * **Pure White (`#FFFFFF` / `myres-surface`):** Card surfaces, booking rails, modals, and dashboard panels.
  * **Graphite (`#1F2937` / `myres-charcoal`):** Body copy and labels.
  * **Semantic Slot States:** Emerald (`#ECFDF5` / `#047857`) for Available, Royal Indigo (`#4338CA` / `#FFFFFF`) for Your Pick, Warm Amber (`#FEF3C7` / `#92400E`) for Booked/Waitlist/Pending QR Hold, Slate (`#F1F5F9` / `#475569`) for Walk-In Blocked, Blue (`#EFF6FF` / `#1D4ED8`) for Checked In, Crimson (`#FEE2E2` / `#B91C1C`) for Cancelled/Expired/Suspended.
* **Accessibility & Live Updates:**
  * Minimum `44x44px` touch targets on all interactive buttons/slots; never convey slot status by color alone.
  * Use `wire:poll.8s` on public slot booking and owner agenda matrices.

---

## Working Agreement

1. Follow the roadmap in [DEV_PLAN.md](./DEV_PLAN.md).
2. Maintain the **Current Priority Queue** in [DEV_PLAN.md](./DEV_PLAN.md): whenever a priority task is completed, move it to `Completed (Done)`, shift the remaining priority tasks up, and backfill the last priority slot with the next uncompleted backlog item from `DEV_PLAN.md` (if one exists) so the queue stays populated.
3. Keep business logic in `app/Services`, never inside Livewire components or Blade views.
4. Never commit `.env` or hardcoded credentials. Seed initial accounts from `.env` (`SUPER_ADMIN_INITIAL_PASSWORD`, `PILOT_OWNER_INITIAL_PASSWORD`).
5. Run `php artisan test`, `vendor/bin/pint`, and `npm run build` after every implementation milestone.
