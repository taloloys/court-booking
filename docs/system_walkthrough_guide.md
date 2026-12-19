# myreservation.space — Full System Walkthrough & Operations Guide

> **Platform:** `myreservation.space` — Multi-Industry B2B2C Reservation, Waitlist, Group Session & Direct-to-Owner Payment Verification SaaS  
> **Timezone:** `Asia/Manila` | **SaaS Plan:** Flat ₱700/month (30-day free trial, 0% booking commission)

This guide provides a step-by-step walkthrough of how to onboard new businesses, create and manage owner/staff accounts, configure operations, and run every core workflow across all three `myreservation.space` portals.

---

## 1. System Architecture & Portals

`myreservation.space` is organized into three portals with strict role-based and tenant-isolated access:

| Portal | Key Routes | Who Uses It |
| :--- | :--- | :--- |
| **1. Public Customer Portal** | `/`, `/b/{slug}`, `/bookings/{booking_code}`, `/sessions/{slug}` | Public customers (no login required) & prospective business partners |
| **2. Owner & Staff Companion** | `/owner`, `/owner/check-in`, `/owner/sessions`, `/owner/reports`, `/owner/settings`, `/owner/staff`, `/owner/profile`, `/owner/billing-locked` | `business_owner` and `business_staff` (strictly scoped to their assigned `business_id`) |
| **3. Super Admin Console** | `/admin`, `/admin/businesses`, `/admin/reports`, `/admin/profile` | `super_admin` (platform-wide onboarding, monitoring, SaaS billing & cutoffs) |

### User Roles & Access Summary

- **`super_admin`**: Full platform access across `/admin/*`. Can onboard businesses, review partner applications, manage business owners/staff, manage units, record/approve SaaS renewals, suspend/reactivate businesses, and inspect global bookings and audit logs.
- **`business_owner`**: Full operational and configuration control for **their assigned business only**. Can manage daily agenda, verify QR payments, check in guests, host group sessions, manage business settings/units/promos, view financial reports, and create/manage `business_staff` accounts.
- **`business_staff`**: Operational access for **their assigned business only**, governed by 7 granular permissions configured by the Business Owner or Super Admin. Cannot access `/owner/settings`, `/owner/reports`, or `/owner/staff`.
- **Public Customers**: No account or password required. Customers book using their name and mobile number and manage their reservation via their unique Digital QR Booking Pass (`/bookings/{booking_code}`).

---

## 2. Prerequisites & Logging In

### Initial Seeded Accounts (Local / Staging)

Before seeding a fresh database, configure initial credentials in `.env`:

```env
SUPER_ADMIN_EMAIL=admin@myreservation.space
SUPER_ADMIN_INITIAL_PASSWORD=your-strong-admin-password
PILOT_OWNER_INITIAL_PASSWORD=your-strong-owner-password
```

Run migrations and seeders:

```bash
php artisan migrate
php artisan db:seed
```

This creates the Super Admin account and 4 pilot businesses (`Ormoc Pickleball Hub`, `Atelier Glow Salon & Spa`, `ClearView Dental & Wellness`, `Pulse Sound & Photo Studio`) with owner accounts (`owner@ormocpickleballhub.ph`, `owner@atelierglow.ph`, `owner@clearviewclinic.ph`, `owner@pulsestudio.ph`).

### Staff & Admin Login (`/login`)

1. Navigate to `/login`.
2. Enter your email and password.
3. Complete the self-hosted **ALTCHA** proof-of-work verification widget.
4. Click **Sign In**:
   - `super_admin` is routed to `/admin`.
   - `business_owner` and `business_staff` are routed to `/owner` (or `/owner/billing-locked` if the business's trial/subscription is expired or suspended).
5. Deactivated user accounts are blocked from logging in, and active sessions are immediately revoked upon deactivation.

### Updating Your Own Profile & Password

- **Super Admin:** `/admin/profile`
- **Owner / Staff:** `/owner/profile`
- Users can update their display name/email and change their own password at any time.

---

## 3. Walkthrough: Creating a New Business & Owner

There are **two ways** to create a new business in `myreservation.space`: direct onboarding by a Super Admin, or approving a self-service Partner Application submitted from the public landing page.

### Path A: Direct Onboarding by Super Admin (Recommended for Manual Setup)

1. Log in as a `super_admin` and go to **Partner Businesses** (`/admin/businesses`).
2. Click the **Onboard New Business** button to open the onboarding modal.
3. Fill in the **Business Profile**:
   - **Business Name** *(required, 2–120 chars)* — Automatically generates a unique public URL slug `/b/{slug}` (appending `-1`, `-2`, etc., if needed).
   - **Category** *(required)* — Selecting a category auto-fills sensible defaults:
     | Category Value | Display Label | Default Unit Label | Default Session Label |
     | :--- | :--- | :--- | :--- |
     | `sports_court` | Sports & Courts | `Court` | `Open Play` *(Group Sessions enabled by default)* |
     | `salon_spa` | Salon & Spa | `Chair` | `Walk-In Queue` |
     | `clinic` | Clinic & Wellness | `Room` | `Patient Queue` |
     | `studio` | Studio & Creative | `Studio` | `Group Session` |
     | `rental` | Rentals & Bays | `Bay` | `Batch Queue` |
     | `events` | Event Spaces | `Space` | `Guest Check-In` |
     | `other` | Other Services | `Slot` | `Group Session` |
   - **Unit Label** *(required, e.g., `Court`, `Chair`, `Room`, `Studio`)*.
   - **Address** *(required)* & **Contact Phone** *(required)*.
   - **Operating Hours** *(default `06:00` to `22:00`; close time must be after open time)*.
   - **Max Daily Hours per Customer** *(1–12, default `2`)* — Enforces the anti-hoarding cap per normalized PH phone number per day.
   - **Group Sessions Enabled** *(toggle)* — Enables `/owner/sessions` and public `/sessions/{slug}` boards.
4. Configure the **First Bookable Unit**:
   - **Unit Name** *(e.g., `Court 1` or `Styling Chair 1`)*.
   - **Rate (₱)** *(0–100,000, default `350`)*.
   - **Slot Duration** *(`30`, `45`, `60`, `90`, or `120` minutes; default `60`)*.
5. Create the **Initial Business Owner Account** *(optional during onboarding; can also be added later)*:
   - **Owner Name** *(optional; defaults to `{Business Name} Owner` if omitted)*.
   - **Owner Email** *(must be unique across `users`)*.
   - **Owner Password** *(required if Owner Email is provided; min 8 chars)*.
6. Submit the form.

**What happens automatically:**
- The business is created with `status = active`, `subscription_status = trial`, and `trial_ends_at = now() + 30 days`.
- Default payment settings are initialized (`accepted_payment_methods = ['gcash', 'on_site']`, `auto_confirm_bookings = true`, `payment_hold_minutes = 15`).
- The first `BookableUnit` is created and set to active.
- If an owner email was provided, a `business_owner` account bound to `business_id` is created and verified.
- A `business.onboarded` entry is recorded in `audit_logs`.

---

### Path B: Self-Service Partner Application & Super Admin Approval

1. A prospective business owner visits `/` and navigates to the **For Business Owners** section (`/#for-business-owners` or `/for-business`).
2. They complete the **Partner Application Form**:
   - Business Name, Category, Unit Type (`unit_label`), Number of Units (1–50), Starting Rate (₱), Location/Address, Contact Person, Mobile Number (10–13 digits), Work Email, and optional Notes.
   - Protected by a rate limit (5 submissions per 10 minutes per IP) and a hidden anti-bot honeypot.
3. Upon submission, the applicant receives a reference code (`PA-YYYYMMDD-XXXX`), and the application appears in the **Pending Applications** queue on `/admin/businesses`.
4. As `super_admin`, go to `/admin/businesses`:
   - **To Approve:** Click **Approve** on the pending application. Optionally enter an initial **Owner Password** (min 8 chars).
     - If you enter a password (and the applicant's email is not already taken), `myreservation.space` automatically creates the `business_owner` account using the applicant's contact name and email.
     - `myreservation.space` onboards the business on a **30-day free trial** and automatically provisions `Unit 1` through `Unit N` (capped safely at 20 units during approval) at the submitted starting rate.
     - Share the login URL (`/login`), email, and initial password with the owner (they can change it at `/owner/profile`).
   - **To Decline:** Click **Decline**, enter an optional reason, and confirm. The action is logged in `audit_logs`.

---

## 4. Walkthrough: Managing Owners, Staff & Bookable Units

### A. Adding or Managing Team Accounts as Super Admin (`/admin/businesses`)

On any business card in `/admin/businesses`, open the **Manage Team / Owners** modal:

1. **Assign a New Owner or Staff Member:**
   - Choose Role: `Business Owner` (`business_owner`) or `Business Staff` (`business_staff`).
   - Enter Name, Email (unique), and Password (min 8 chars).
   - If `Business Staff` is selected, choose their granular permissions.
   - Submit to immediately bind the user to that business.
2. **Edit an Existing Account:**
   - Update Name, Email, Role (promote staff to owner or adjust role), and Staff Permissions.
3. **Reset Password:**
   - Click **Reset Password** on any owner/staff user and set a new password (min 8 chars). Passwords are never written to audit logs.
4. **Deactivate / Reactivate Account:**
   - Toggling a user inactive immediately revokes their active sessions and blocks future logins without deleting historical audit records.

### B. Managing Staff Accounts as a Business Owner (`/owner/staff`)

Business Owners can create and manage their own floor staff without needing Super Admin assistance:

1. Go to **Staff** (`/owner/staff`).
2. Click **Add Staff** and enter Name, Email, and Password (min 8 chars).
3. Choose a **Permission Preset** or customize individual checkboxes:
   - **Standard Operations** *(default)*: All floor controls **except** QR payment verification.
   - **Front Desk Only**: `QR & Code Check-In` + `Walk-In Slot Block / Unblock`.
   - **View-Only Agenda**: Read-only access to the live daily schedule.
   - **Full Ops + QR Verify**: All 7 permissions including customer payment receipt approval.

| Permission Key | Label | Capabilities Granted |
| :--- | :--- | :--- |
| `check_in` | QR & Code Check-In | Access `/owner/check-in`, scan QR passes, and check in confirmed bookings |
| `manage_walk_ins` | Walk-In Slot Block / Unblock | 1-tap block/unblock open slots on `/owner` agenda |
| `manage_waitlists` | Promote Waitlist Queues | Manually promote the #1 waitlisted customer into an open slot |
| `reschedule_bookings` | Reschedule & Rain Override | Move bookings across same-rate slots/dates |
| `mark_no_show` | Mark No-Show | Mark confirmed bookings as No-Show and release their slot lock |
| `host_open_play` | Host Open Play Rotations | Access `/owner/sessions` and run live check-ins, walk-ins, and batch rotations |
| `verify_qr_payments` | Verify Customer QR Payments *(Opt-In)* | View customer payment proof screenshots and approve/reject pending holds |

4. Owners can also **Edit** staff details, update **Permissions**, **Reset Password**, or **Deactivate/Reactivate** staff accounts at any time.

### C. Managing Bookable Units (Courts, Chairs, Rooms, Studios)

- **Via Super Admin (`/admin/businesses`):** Click **Add Unit** or edit any existing unit on a business card to set Name, Description, Rate (₱), Slot Duration (`30`/`45`/`60`/`90`/`120` mins), Capacity (1–100), and Active/Paused toggle.
- **Via Business Owner (`/owner/settings`):** Owners can edit existing unit names, descriptions, rates, capacities, and active toggles, add new units, or delete unused units directly from their Settings page.

---

## 5. Walkthrough: Configuring Business Operations (`/owner/settings`)

Once a Business Owner logs in, they should configure `/owner/settings` before sharing their public booking link (`/b/{slug}`):

1. **Schedule & Terminology:**
   - Set **Operating Open Time** and **Operating Close Time**.
   - Set **Max Daily Hours per Customer** (1–12 hours; prevents slot hoarding across phone variants like `0917...` and `+63917...`).
   - Customize **Unit Label** (e.g., `Court`, `Chair`, `Room`) and **Session Label** (e.g., `Open Play`, `Walk-In Queue`).
   - Toggle **Group Sessions Enabled** on/off.
   - Add **House Rules** (displayed on the public booking page).
2. **Direct-to-Owner Payment & Anti-Ghosting Settings:**
   - Select **Accepted Payment Methods** (`GCash`, `Maya`, `On-Site` — at least one required).
   - Enter **GCash Account Name** and **GCash Account Number** (shown to customers on their booking pass).
   - Choose Booking Confirmation Mode:
     - **Auto-Confirm Bookings (`true`):** Bookings confirm immediately (`confirmed`) regardless of payment method.
     - **Manual Payment Approval (`false`):** Online QR bookings (`gcash` / `maya`) lock the slot as `pending_verification` for the configured **Payment Hold Minutes** (5–120 mins, default `15`). Unpaid holds expire automatically and release the slot. *(Note: `on_site` bookings still confirm immediately.)*
3. **Business Promos:**
   - Create promotional banners (or apply quick presets) with Title, Badge Text, Description, and optional Start/End dates. Toggle promos active/inactive or delete them anytime.
4. Click **Save Settings** — all changes are logged to `audit_logs`.

---

## 6. Walkthrough: Public Customer Booking & Pass Flow

### A. Discovering & Booking a Slot

1. Customer visits `/` (Business Directory) and filters by **Category**, **Keyword** (smart search), **Date**, and **Time Window**, then clicks a business to open `/b/{slug}`.
2. On `/b/{slug}`, the customer sees a live slot matrix (polled every 8 seconds via `wire:poll.8s`) showing:
   - **Available** slots (clickable to select one or multiple slots).
   - **Booked / Waitlist** slots (clickable to join the per-slot waitlist queue).
   - **Walk-In Blocked** or **Pending Hold** slots.
3. The customer selects available slot(s), enters their **Full Name**, **PH Mobile Number**, and **Payment Method**, and clicks **Confirm Booking**.
4. **Concurrency & Fairness Safeguards:**
   - Runs inside a database transaction with row locks (`lockForUpdate()`) and a unique `active_lock_key` on `booking_slots` to guarantee **zero double-bookings**.
   - Enforces the business's `max_daily_hours_per_customer` across normalized phone formats.
5. The customer is redirected to their **Digital QR Booking Pass** (`/bookings/{booking_code}`).

### B. Managing a Booking Pass (`/bookings/{booking_code}`)

Customers can reopen their pass anytime via the pass URL or by entering their booking code (`MR-YYYYMMDD-XXXXXX`; legacy `RL-` codes remain valid) at `/#booking-pass` (`/pass` redirects there):

- **If `pending_verification` (Manual QR Hold):**
  - Displays a live countdown until `hold_expires_at` and the owner's GCash/Maya payment details.
  - Customer submits their **Payment Reference Number** and uploads a **Screenshot Proof**.
  - Duplicate reference numbers within the same business are automatically blocked and logged to `audit_logs`.
- **If `confirmed`:**
  - Displays the scannable **Digital QR Code** for front-desk check-in.
  - **Self-Reschedule:** Customer can move their reservation to another available same-rate slot/date.
  - **Request Refund:** Customer can submit a refund request for owner review (when applicable).
  - **Self-Cancel:** Customer can cancel their booking, immediately releasing the `active_lock_key` so the slot opens up or can be promoted to waitlisted guests.

### C. Joining a Per-Slot Waitlist Queue

- If a prime slot is already booked, customers can click it on `/b/{slug}` and submit their name and mobile number to join the waitlist (`status = waitlisted`, sequential `queue_position` `1, 2, 3...`).
- Waitlisted bookings do not hold a slot lock. When the slot becomes free, the Business Owner manually promotes `#1` from `/owner`.

---

## 7. Walkthrough: Daily Operations (`/owner` & `/owner/check-in`)

### A. Live Daily Agenda (`/owner`)

1. Navigate to `/owner` (polled every 8 seconds).
2. Switch between dates, toggle **Hide Passed Slots**, filter/inspect specific units, or switch view modes.
3. **Needs Attention Queue:**
   - **Pending QR Payments:** View the customer's uploaded proof (`/owner/bookings/{booking}/payment-proof`), verify the reference number against your GCash/Maya app, and click **Approve** (`confirmed`) or **Reject/Disapprove** (releases the slot lock).
   - **Refund Requests:** Open the refund modal and **Approve** or **Reject** customer refund requests.
4. **1-Tap Walk-In Blocker:**
   - Tap any open slot to instantly lock it as `booking_type = walk_in` so online customers cannot double-book physical walk-ins.
   - Tap a walk-in block again to **Unblock** and reopen the slot.
5. **Waitlist Promotion:**
   - When a slot with a waitlist opens up, click **Promote Next in Queue** to promote the `#1` waitlisted customer into a confirmed booking.
6. **Booking Actions on Agenda:**
   - **Check In**, **Mark No-Show** (releases slot lock), or **Owner Reschedule / Rain Override** (move a booking to another same-rate unit/date/time).

### B. QR & Code Check-In (`/owner/check-in`)

1. Open `/owner/check-in` (requires `business_owner` or staff with `check_in` permission).
2. Scan the customer's Digital QR Booking Pass using the device camera **or** type/paste the `booking_code` manually.
3. Verify the customer's name, unit, time slot, and status, then click **Verify & Check In** to transition the booking to `checked_in`.

---

## 8. Walkthrough: Group Sessions / Open Play (`/owner/sessions`)

Available when **Group Sessions Enabled** is turned on for the business (ideal for Pickleball Open Play, workshops, or batch queues):

1. **Create a Session (`/owner/sessions`):**
   - Select the Bookable Unit, Session Title, Date, Start/End Time, Max Participants, Batch Size (e.g., `4` for doubles pickleball), and Rate per Participant.
   - Creating the session automatically creates a `group_session` block booking across the underlying unit's time slots so standard reservations cannot overlap it.
2. **Public Join Board (`/sessions/{slug}` or `/open-play/{slug}`):**
   - Customers view live capacity, current active batch, and upcoming queue, and register with their name, contact number, and optional skill level.
   - Once `max_participants` is reached, additional sign-ups automatically enter the session waitlist.
3. **Live Host Console (`/owner/sessions/{session}`):**
   - **Check In** registered players as they arrive.
   - **Add Walk-In Player** directly into the roster.
   - **Rotate Next Batch** (`rotateNextBatch`) to cycle active players and pull the next group up fairly.
   - **Promote Waitlist** or **Remove Player**.
   - **Complete Session** or **Cancel Session** (releasing the blocked slots if cancelled).

---

## 9. Walkthrough: SaaS Billing, Cutoffs & Reporting

### A. Subscription Lifecycle & Cutoff Gate

Every business starts on a **30-day free trial**, then renews at **₱700/month**:

- **Active / Trial:** Full access to `/owner/*` and public bookings on `/b/{slug}`.
- **Expired / Manually Suspended:**
  - `EnsureBusinessSubscriptionActive` middleware redirects all `/owner/*` operational routes to `/owner/billing-locked`.
  - Public bookings on `/b/{slug}` pause gracefully while preserving all historical data.
  - Daily scheduled command `php artisan subscriptions:check-expirations` (runs at `00:05 Asia/Manila` via `routes/console.php`, or manually triggered from `/admin` / `/admin/businesses`) automatically suspends overdue trials and subscriptions.

### B. Submitting & Approving SaaS Renewals

1. **Business Owner Side (`/owner` or `/owner/billing-locked`):**
   - Open the **Subscription Renewal Form**, select payment channel (`GCash`, `GoTyme`, `MariBank`, `Cash`), enter the payment reference number, upload proof of payment, and submit.
2. **Super Admin Side (`/admin/businesses` & `/admin/reports`):**
   - **Approve / Reject Submitted Proofs (`/admin/reports`):** Inspect the uploaded proof (`/admin/subscription-payments/{payment}/proof`) and click **Approve** (auto-extends subscription and reactivates if locked) or **Reject** (with reason).
   - **1-Tap +30 Days Payment (`/admin/businesses`):** Quickly record a ₱700 / +30-day renewal.
   - **Custom Billing & Trial Extension (`/admin/businesses` → Billing Modal):** Record multi-month renewals (`30`, `60`, `90`, `180`, `365` days) with channel and reference number, or extend a trial by `+7`, `+14`, or `+30` days.
   - **Manual Suspend / Reactivate (`/admin/businesses`):** Immediately lock a business with a custom `suspension_reason` or reactivate it with one click.

### C. Reporting & Audit Trail

- **Owner Reports (`/owner/reports`):** Period-filtered revenue, booking volume, payment method breakdown, unit utilization, searchable ledger, and **CSV Exports** (Booking Ledger CSV & Unit Summary CSV).
- **Super Admin Dashboard (`/admin`):** Platform-wide KPIs (total businesses, active units, paid vs. trial vs. suspended counts), searchable/filterable global bookings table, and immutable **Audit Trail** (`audit_logs`) tracking every sensitive mutation.
- **Super Admin Reports (`/admin/reports`):** Platform SaaS revenue metrics, pending/approved/rejected subscription payment ledger, and **CSV Exports**.

---

## 10. Quick Reference: Essential Artisan & Build Commands

```bash
# Database & Seeding
php artisan migrate
php artisan db:seed

# SaaS Subscription Expiration Cutoff Check (also scheduled daily at 00:05 Asia/Manila)
php artisan subscriptions:check-expirations

# Local Development Servers
php artisan serve
npm run dev

# Verification & Formatting
php artisan test
vendor/bin/pint
npm run build
```
