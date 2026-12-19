# System Requirements Reference — `myreservation.space` (internal prefix: `myres`)

> **Purpose:** Authoritative product & stakeholder reference document derived from the **December 3, 2026 Software Team Online Meeting** and follow-up directives. Use this document alongside [AGENTS.md](../AGENTS.md) and [DEV_PLAN.md](../DEV_PLAN.md) when planning, prioritizing, and implementing the full system.

---

## 1. Document Metadata

| Field | Details |
| :--- | :--- |
| **Meeting Date** | December 3, 2026 (`12-3-2026`) |
| **Participants** | Jude Alexes M. Ramas & Software Team |
| **Subject** | Reservation App (Pickleball, Sports, and Any Business Needing Reservations) |
| **Proposed Domain** | `myreservation.space` *(updated from initial proposal `myreservation.store`)* |
| **Attribution / Branding** | **Powered by KA-FE Electronics Software Systems** *(with clickable link to company site)* |
| **Launch Priority** | **Phase 1: Pickleball Court Reservations & Open Play** → **Phase 2+: Pension Houses, Coffee Shops, Study Hubs, Function Halls & Other Businesses** |

---

## 2. Guiding Design & Operational Principles

1. **Plain, Simple, Easy to Use (*Dali Pagamit*):** Zero clutter. Landing page immediately presents a search bar so customers can find open slots in seconds.
2. **One-Time Flexible Build, Low Intervention:** Build the core once so it is flexible, independent, and self-service. Avoid constant manual code modifications; require minimal day-to-day intervention from both Super Admins and Business Owners. New features can be layered in as the platform grows.
3. **Pickleball First, Multi-Industry Ready:** Ship Pickleball court reservations and Pickleball Open Play first so the team can immediately pitch and onboard local pickleball owners/staff. Keep the underlying data model generalized so Pension Houses, Study Hubs, Coffee Shops, Function Halls, and other sports/businesses can be added seamlessly without rewriting the engine.
4. **Owner Autonomy Over Payments & Verification:** Give business owners full freedom to choose between **manual payment verification** (checking if proof is legitimate before approving) or **auto-approve** (instant confirmation, still subject to owner review/disapproval anytime or on-site verification).

---

## 3. Structured System Requirements

### REQ-01 — Instant Search, Category Filter & Natural-Language ("AI") Date/Time Search
* **Immediate Search Box:** Prominent search textbox directly on the landing page.
* **Date & Time Availability Search:** Searching by date and time displays **all vacant/available slots** across matching businesses.
* **Category Filter:** Options include **All (Default)**, **Pickleball Court**, **Pension House**, **Coffee Shop**, plus extensible categories (**Study Hubs**, **Function Halls**, other sports, etc.).
* **Category-Specific Result Cards:** For **Pension Houses / Hotels**, if a searched date and time matches availability, immediately display room details (available rooms, room types, rates).
* **Natural-Language / Free AI Search (Research Item):** Investigate whether a free AI or smart natural-language parser can interpret queries like `"2pm on Dec. 27, 2026"` directly from the search box and automatically search across all businesses or a selected category.
  * *Technical Note:* Can be implemented cleanly with a deterministic date/time NLP parser (zero API cost, instant latency) with optional free-tier LLM fallback if needed.

### REQ-02 — Guest-First Booking ("No Signup Needed") & Phone-Linked Customer History
* **No Signup Required:** Players and clients can book directly without creating an account.
* **Optional Customer Registration Nudge:** Remind guests during/after booking that registering an account unlocks **booking history, personal reports**, and faster repeat bookings.
* **Cellphone Number as Universal Reference ID:** Always store the customer's **cellphone number and name** with every booking. If an unregistered customer later registers using that same cellphone number, all previous guest transactions linked to that number automatically appear in their account history.

### REQ-03 — B2B SaaS Pricing, 1-Month Free Trial, Auto-Lock & Owner Payment Submission
* **Pricing Model:** Fixed flat monthly fee of **₱700 / month** (current pricing).
* **Free Trial:** **1 month FREE** for newly onboarded businesses.
* **Auto-Lock & Portal Reminders:**
  * Access automatically locks after the 1-month trial or paid cycle expires without renewal.
  * Display **automatic renewal reminders inside the Business Owner Portal** ahead of the cutoff date *(billing/money matters restricted to Owners per REQ-16)*.
* **Platform Subscription Payment Channels:** Business owners pay the platform via **GCash**, **GoTyme**, or **MariBank** (same mobile number across all three digital banks):
  * **Account Name:** Jude Alexes M. Ramas
  * **Account Number:** `09224689057`
* **Owner Screenshot Upload & Admin Approval:**
  * Owners upload their subscription payment screenshot directly inside their portal.
  * Super Admin reviews submitted screenshots in the **Admin Portal** and **approves/verifies** payments to extend access and prevent cutoff.
  * Approved subscription payments are automatically reflected in **Admin Financial Reports**.
* **Admin Client Directory / CRM Details:** Admin portal displays complete client/owner metadata for easy follow-up: **Day 1 / onboarding date**, **owner/staff cellphone number**, **business location**, **email**, subscription status, and payment history.

### REQ-04 — SMS / Text Notification Services (Research & Integration)
* **Cost Research Item:** Check online pricing for Philippine SMS providers (e.g., cost per 1,000 SMS credits across providers such as Semaphore, PhilSMS, Movider, etc.).
* **Target SMS Use Cases:**
  1. **Booking Confirmation SMS** when a reservation is confirmed.
  2. **Automated Pre-Schedule Reminder SMS** sent **1 hour before** or **30 minutes before** the scheduled slot.

### REQ-05 — Business Promos
* Business owners can create and publish promotional offers displayed on their business page/listing (e.g., **"3+1 Hours"**, **"Free Water"**, seasonal discounts, etc.).

### REQ-06 — Multi-Industry Applicability & "What Else We Have?" Showcase
* The platform serves **any sport** and **literally any reservation-based business**: Pickleball, other sports courts, Coffee Shops, Pension Houses/Hotels, Study Hubs, Function Halls (e.g., EVSU-style halls), Salons, Clinics, Studios, and Rentals.
* **Discovery Showcase:** Include a **"What else we have?"** section on the public site highlighting available business categories (Coffee Shops, Pension Houses, Study Hubs, etc.) to encourage cross-category discovery and B2B inquiries.

### REQ-07 — Schedule Moving / Rescheduling Rules (1-Hour Cutoff + Weather Override)
* **Customer Self-Reschedule Rule:** Customers can only move/reschedule a reservation **at least 1 hour before** their scheduled start time (prevents last-minute moves right before start time and gives other customers a fair chance to book the freed slot).
* **Outdoor / Uncovered Court Rain Policy (Owner Override):** Many pickleball courts are uncovered/outdoor, making booked slots unplayable during rain. **Business owners/staff** must be able to manually move/reschedule affected bookings in their portal to a new date/time so they do not have to issue a refund—protecting guaranteed revenue for the owner.

### REQ-08 — Customer Refund Requests (Owner-Handled)
* Customers can submit a **refund request** for any reason by typing their **reason for refund**.
* **Liability & Execution:** The **business owner** (never `business_staff` and never the platform/admin) approves and fulfills customer refunds directly *(per REQ-16 money-matters restriction)*.
* **Reporting Visibility:** All refund requests and completed refunds must be recorded and visible in the **Business Owner Reports**.

### REQ-09 — Domain & Platform Branding
* **Target Domain:** `myreservation.space` *(updated from initial proposal `myreservation.store`)*.
* **Platform Attribution:** Footer / branding badge reading **"Powered by KA-FE Electronics Software Systems"** with a link to the KA-FE Electronics website.

### REQ-10 — Visual Space, Table, Room & Function Hall Selection + Self-Service Unit Setup
* **Owner Self-Service Resource Management:** Inside their portal, owners can add and configure their own bookable units—courts, rooms, tables, or halls—including **custom unit names** (e.g., *Court A*, *Room 101*, *Table 4*, *EVSU Function Hall*).
* **Visual Area / Layout Photos:** Support uploading photos of the physical area/floor plan (e.g., table layout photo for Study Hubs / Coffee Shops so customers can easily pick a specific table).
* **Room Types & Capacity Details:** Support structured room/hall attributes for Pension Houses and Event Spaces (e.g., *Single*, *Good for 2*, *Family Room*, *Function Hall*).

### REQ-11 — Business Owner Financial & Activity Reports (KA-FE Electronics Style)
* **Business Owners only** *(strictly hidden from `business_staff` per REQ-16)* can generate operational and income reports modeled on the **KA-FE Electronics** report format, filterable by **Day**, **Week**, **Month**, or custom range, showing:
  * **Total Income**
  * **Successful / Confirmed Reservations**
  * **Moved / Rescheduled Reservations**
  * **Cancelled & Refunded Reservations** (with reasons)
  * **On-Site / Walk-In Bookings**

### REQ-12 — Business Onboarding: Admin Creation, Self-Registration & Account Hold
* **Dual Onboarding Paths:**
  1. **Admin-Created:** Super Admin can manually add a business and its owner account.
  2. **Self-Registration:** Business owners can self-register via a **short, simple signup form** (minimal fields so onboarding is fast), which enters a pending queue for **Super Admin Approval or Disapproval**.
* **Account Hold / Suspension:** Super Admin can put any business **on hold / suspended** (e.g., for unpaid subscription fees or policy violations) and reactivate it once resolved.

### REQ-13 — Concurrency Locking System & Live Viewer Presence ("Somebody Is Viewing Now")
* **Atomic Slot Locking:** Hard database-level concurrency locking prevents two customers from double-booking the same unit/date/time simultaneously.
* **Live Viewer Presence Indicator (Urgency Signal):** When browsing available times/dates, if another visitor has clicked or is currently filling out the booking form for that same slot/time, display an indicator (e.g., eye icon + legend **"Somebody is viewing now"**) so customers feel healthy urgency (*paunhanay*) to complete their reservation.

### REQ-14 — Pickleball Open Play (Phase 1 Priority Feature)
* **Stakeholder Directive:** Launch Pickleball Court Reservations **together with Pickleball Open Play** first.
* **What Pickleball Open Play Means in Practice:**
  * Drop-in community sessions scheduled on one or more courts (e.g., *6:00 PM – 9:00 PM Open Play*, flat per-player fee, capped max players such as 16 or 24).
  * **Registration & Waitlist:** Players register individually (no full group needed); once the cap is reached, additional signups join an ordered waitlist.
  * **Digital Paddle Stack / 4-Player Rotation Queue:** Replaces physical paddle racks or paper lists (*listahan*) with a live board showing:
    * **Now Playing (4 players per active court)**
    * **On Deck / Next Up (next 4 players)**
    * **Waiting Queue (ordered by check-in / rotation)**
  * **1-Tap Rotation:** When a game finishes (typically to 11 points), the court owner/host taps once to rotate the next 4 players onto the court and cycle finishing players back to the stack.

### REQ-15 — Half-Hour (30-Minute) Upsell Pricing & Full-Hour Billing Cap
* **Standard 1-Hour Baseline:** Standard court bookings remain **1-hour blocks** (e.g., `1:00–2:00 PM`, `3:00–5:00 PM`).
* **Strategic Half-Hour Option (Conversion & Margin Nudge):** Businesses may optionally enable **30-minute (half-hour)** reservations priced proportionally higher than half the hourly rate to attract hesitant players and encourage upgrading to a full hour.
  * **Reference Pricing Example:**
    * Standard 1-hour rate: **₱300 / hr**
    * Half-hour (30-min) rate: **₱180 / 30 mins**
    * **Full-Hour Continuation Cap:** If a customer books 30 minutes (**₱180**) and chooses to continue/extend to complete the full 1 hour, their **total billing is capped at ₱300** (paying only the **₱120** balance instead of ₱360).
* **Behavioral Goal:** Players see clear savings in choosing or upgrading to 1 full hour instead of paying ₱180 for 30 minutes, driving full-hour bookings while capturing higher margin on genuine 30-minute sessions.
* **Slot Locking & Configurability:**
  * Configurable per `BookableUnit` (`allow_half_hour` toggle + `half_hour_rate`) so owners opt in per court/unit.
  * Atomic locking must prevent any overlap between a 30-minute reservation and a 1-hour reservation on the same unit.

### REQ-16 — Two-Tier Business Accounts (Owner vs. Staff) & Admin Profile Management `[Needs Confirmation]`
* **Rollout Priority:** Implement first for **Pickleball** courts while keeping the exact same account architecture reusable across all industries.
* **Super Admin User Profile Management:** Super Admins can create, edit, reset credentials for, and deactivate multiple user profiles under each business—assigning either **Business Owner** or **Business Staff** roles.
* **Account Tier 1 — Business Staff (`business_staff`) — Operations Only (Zero Money Matters):**
  * **Allowed:** Viewing daily agenda/reservations/timeline, reservation & QR check-in verification, locking/unlocking courts (1-tap walk-in block/unblock), manual walk-in bookings, rescheduling / rain-override moves, waitlist promotion, and Open Play paddle-stack rotation.
  * **Strictly Restricted (No Money Matters):** No access to income/financial reports (`/owner/reports`), revenue totals/KPIs, SaaS subscription billing/renewal uploads, unit pricing/payment QR/payout settings, or refund approvals/financial settlements.
* **Account Tier 2 — Business Owner (`business_owner`) — Full Operational + Administrative & Financial Access:**
  * **Allowed:** Everything `business_staff` can do **plus** all administrative and money-related capabilities—financial & income reports (`/owner/reports`), business & payment QR configuration (`/owner/settings`), hourly & half-hour rate management, promos, SaaS subscription renewals, and refund/money approvals.
* **`[Needs Confirmation]`:** Confirm whether `business_staff` should be allowed to approve/reject customer GCash/Maya booking payment proof screenshots (as part of operational reservation verification) or if payment proof approval stays `business_owner`-only.

### REQ-17 — In-App Customer-to-Store Chat ("Lazada-Style") & Future Paid Bot Auto-Reply Add-On *(Future Roadmap)* `[Needs Confirmation]`
* **Zero Per-Message Cost Advantage:** Unlike SMS (`REQ-04`) or external email volume quotas, native in-app chat stored in the platform database (powered by Livewire polling, with optional WebSocket/Laravel Reverb upgrade later) is **free per message** to operate.
* **Lazada-Style Direct Store Chat (Registered Users Only):**
  * Restricted strictly to **registered/logged-in customers** *(depends on `REQ-02` Customer Accounts)* so customers have an extra incentive to register while preventing anonymous spam.
  * Logged-in customers can click **"Chat with Store"** on a business page (`/b/{slug}`) to message the store directly in a persistent thread; unregistered guests see a clean sign-in / free-signup prompt.
  * Business portal includes a dedicated **Messages / Inbox** with unread badges and thread history scoped strictly to that business.
* **Future Paid Add-On — Automated Bot Replies (`[Future Monetization]`):**
  * Planned as an **optional small monthly add-on** on top of the base ₱700/month SaaS subscription for business owners who want automated bot replies (e.g., instant greeting, FAQ/keyword auto-responses, and after-hours auto-replies).
  * Managed as a modular per-business entitlement so standard owner-to-customer chat remains free while bot automation is billed separately when enabled in the future.
* **`[Needs Confirmation]`:** Confirm (1) whether `business_staff` can also reply to customer chat inquiries or if store chat is `business_owner`-only, and (2) the exact monthly add-on price for Automated Bot Replies.

### REQ-18 — Login Bot & Brute-Force Protection (POS-Format 3×3 Visual Picture CAPTCHA + Optional Google reCAPTCHA v2)
* **Target Form:** Staff Sign In page (`/login`, `POST /login`).
* **Built-In Visual Picture Challenge (Zero API Keys Required):** Mirrors KA-FE POS's exact 3-step **"I'm not a robot"** flow (`LoginCaptchaService`): clicking the checkbox opens a 3×3 illustrated street-scene picture grid (`bus`, `traffic light`, `bicycle`, `fire hydrant`, `crosswalk`, `car`) streamed via opaque session-bound SVG tile tokens (`/login/captcha/challenge`, `/login/captcha/tile/{token}`, `/login/captcha/verify`), rotates immediately on wrong picks, and issues a one-time session token upon verification.
* **Optional Google reCAPTCHA v2 Upgrade:** When `RECAPTCHA_SITE_KEY` and `RECAPTCHA_SECRET_KEY` are configured in `.env`, `/login` automatically renders official Google reCAPTCHA v2 with a 4-second offline fallback to the built-in 3×3 picture challenge.
* **Defense-in-Depth:** Combines visual human verification with a hidden bot honeypot (`website_hp`) and dual throttling (5 attempts/min per account+IP + 15 attempts/5 min per IP against credential stuffing).

---

## 4. Alignment With Current Codebase (`court-booking` / `myreservation.space`)

> Snapshot verified against `AGENTS.md`, `DEV_PLAN.md`, `PRODUCT.md`, `app/`, `routes/web.php`, and `database/migrations/` as of **December 4, 2026** (commit `e1a22ad`, 50/50 automated tests passing).

| Req ID | Feature Area | Current Status | Notes on Existing Code vs. Work Needed |
| :--- | :--- | :--- | :--- |
| **REQ-01** | Simple Search + Category Filter + Date/Time Vacancy | **Partial** | Directory search by category, keyword, date & time window exists on `/`. Still needed: dedicated `Pension House`, `Coffee Shop`, `Study Hub` enum categories, room-detail previews on search results, and natural-language (`"2pm on Dec. 27, 2026"`) date/time parsing. |
| **REQ-02** | No Signup Needed + Phone-Linked Customer Accounts | **Partial** | Guest booking (no signup), phone normalization (`PhoneNormalizer`), and embedded Booking Pass lookup (`#booking-pass`) exist. Still needed: optional customer account registration + history/report portal linked by cellphone number. |
| **REQ-03** | ₱700/mo Fee, 1-Mo Free Trial, Auto-Lock, Owner Proof Upload & Admin Payment Reports | **Done** | ₱700/mo flat fee, 30-day trial, auto-suspension (`subscriptions:check-expirations`), `/owner/billing-locked` + `/owner` pre-expiry countdown banner + `/owner/settings` renewal proof upload (`SubscriptionRenewalForm`), private Super Admin screenshot viewer, `subscription_payments` ledger, Admin Payment Approval Queue & Financial Reports (`/admin/reports`), and Client CRM metadata. |
| **REQ-04** | SMS Confirmation & 30–60 Min Reminders | **Not Built** | Needs PH SMS gateway cost evaluation (Semaphore / PhilSMS / Movider) + queued SMS notification integration (confirmation + scheduled 30m/1h pre-slot reminder job). |
| **REQ-05** | Business Promos (`3+1 hrs`, `Free water`, etc.) | **Done** | `business_promos` table & `BusinessPromo` model, Owner Portal promo CRUD + presets in `/owner/settings`, and public promo badges/banners on `/` and `/b/{slug}`. |
| **REQ-06** | Multi-Industry Support + "What Else We Have?" Section | **Partial (Showcase Done)** | **Done:** Multi-industry schema (`businesses`, `bookable_units`, `unit_label`, `session_label`) and **"What else we have"** discovery showcase on `/`. **Still needed:** expand `BusinessCategory` enum with dedicated `Pension House / Hotel`, `Coffee Shop`, and `Study Hub` cases. |
| **REQ-07** | Move Schedule (1-Hr Customer Cutoff + Owner Rain Override) | **Done** | `SlotBookingService::rescheduleBooking` enforcing `>= 1 hour before start_time` for guests on `/bookings/{code}` and Owner Portal weather/rain override in `/owner` with atomic slot lock transfer and audit logging. |
| **REQ-08** | Customer Refund Request + Reason + Owner Tracking | **Done** | Refund columns & `RefundStatus` enum on `bookings`, guest refund request form on `/bookings/{code}`, Owner Approve/Decline modal in `/owner` releasing slot locks on approval, and full visibility in `/owner/reports`. |
| **REQ-09** | `myreservation.space` Domain & KA-FE Electronics Attribution | **Done (App Branding)** | **Done:** `myreservation.space` branding across all portals and clickable **"Powered by KA-FE Electronics Software Systems"** footer attribution (`https://kafeelectronics.store`). *Operational action remaining:* domain registration & DNS wiring to Laravel Cloud. |
| **REQ-10** | Visual Area/Table Photos, Room Types & Owner Unit CRUD | **Partial (Unit CRUD Done)** | **Done:** `bookable_units` schema, Super Admin full unit CRUD, and Owner self-service Add/Rename/Rate/Capacity/Pause/Delete-Unused unit management in `/owner/settings`. **Still needed:** area/table layout photo upload and structured room-type selector (*Single*, *Good for 2*, *Family*, *Function Hall*). |
| **REQ-11** | KA-FE Electronics-Style Owner Income & Activity Reports | **Done** | `/owner/reports` (`OwnerReportService` + `OwnerReports`) with Day/Week/Month/Last-30/All-Time/Custom filters summarizing net income, successful bookings, moved schedules, cancelled/refunded bookings, on-site walk-ins, per-unit performance, formula-safe CSV export, and print view. |
| **REQ-12** | Admin Business Creation + Simple Self-Registration + Hold | **Partial (Admin Side Complete)** | **Done:** Full Super Admin business onboarding, editing, owner assignment/password reset, and manual hold/suspension/reactivation in `/admin/businesses`. **Still needed:** public self-service business registration form (`/register-business`) with pending-approval status and Admin Approve / Disapprove workflow. |
| **REQ-13** | Slot Locking System + Live "Somebody Is Viewing Now" Indicator | **Done** | Atomic slot locking (`lockForUpdate()` + `active_lock_key`) plus cache-backed `SlotPresenceService` displaying an eye icon + **"Somebody is viewing now"** legend and live slot pill on `/b/{slug}`. |
| **REQ-14** | Pickleball Open Play (Capped Session + Paddle Stack) | **Done** | **Done:** `GroupSessionService`, migration for rotation/lock columns, live public `/sessions/{session}` & `/open-play/{session}` board (*On Court Now / On Deck / Waiting*), `/owner/sessions` & `/owner/sessions/{session}` 1-tap 4-player paddle stack rotation console, and `GroupSessionEngineTest`. |
| **REQ-15** | Half-Hour (30-Min) Upsell Pricing & Full-Hour Cap | **Not Built** | Needs `allow_half_hour` & `half_hour_rate` columns on `bookable_units`, 30-minute atomic sub-slot locking, continuation billing cap (e.g., ₱180/30m capped at ₱300 total when extended to 1 hr), storefront duration picker with savings nudge, and unit rate controls in `/owner/settings`. |
| **REQ-16** | Business Owner vs. Staff Accounts & Admin Profile CRUD `[Needs Confirmation]` | **Not Built** | Currently only `business_owner` and `super_admin` exist in `UserRole`. Needs `business_staff` role, Super Admin multi-profile CRUD per business (Owner + Staff accounts), Staff operational access (view, verify, lock/unlock, manual reserve/reschedule), and strict server-side + UI blocks hiding all money/reports/billing/pricing from Staff. *Pending confirmation:* whether Staff may approve/reject customer QR payment proof screenshots. |
| **REQ-17** | Lazada-Style Store Chat (Registered Only) & Future Bot Auto-Reply Add-On `[Needs Confirmation]` | **Not Built *(Future Roadmap)*** | Depends on `REQ-02` (Registered Customer Accounts). Core DB-backed chat has zero per-message cost (`chat_conversations` + `chat_messages` + Livewire polling). Future paid Bot Auto-Reply add-on will be gated per business as a small monthly add-on on top of the ₱700/mo plan. *Pending confirmation:* Staff vs. Owner chat reply access and exact monthly bot add-on pricing. |
| **REQ-18** | Login Bot & Brute-Force Protection (POS-Format 3×3 Visual Picture CAPTCHA + Optional Google reCAPTCHA v2) | **Done** | `LoginCaptchaService` + `AuthenticatedSessionController` + `LoginRequest` serving opaque session-bound 3×3 street-scene SVG tiles, automatic rotation on wrong guess, one-time token consumption, optional Google reCAPTCHA v2 upgrade, hidden honeypot (`website_hp`), and dual per-account + per-IP throttling. |

---

## 5. Recommended Phased Execution Roadmap

### Phase 1 — Pickleball Launch MVP (Pitch-Ready for Court Owners)
- [x] **Branding & Landing Consolidation (REQ-06, REQ-09):** Applied `myreservation.space` branding, **"Powered by KA-FE Electronics Software Systems"** footer link, **"What else we have"** showcase, unified `#booking-pass` + `#for-business-owners` smooth-scroll landing page, and system-wide Light/Dark mode. *(Domain registration & production DNS remain an ops task.)*
- [x] **Pickleball Open Play (REQ-14):** Completed `GroupSessionService`, public Open Play registration/waitlist board (`/sessions/{slug}`), and owner 1-tap 4-player paddle stack rotation console (`/owner/sessions/{session}`).
- [x] **Super Admin Portal, Billing Ledger & Reports (REQ-03 Admin Side):** Built full Business/Unit/Owner CRUD (`/admin/businesses`), Day-1 Client CRM metadata, `subscription_payments` ledger, Pending Payment Approval Queue, and KA-FE style Admin Financial & Venue Performance Reports (`/admin/reports`, CSV + print).
- [x] **Owner Subscription Alerts & Proof Upload (REQ-03 Owner Side):** Added pre-expiry countdown banner inside `/owner`, reusable `SubscriptionRenewalForm` (GCash/GoTyme/MariBank `09224689057 - Jude Alexes M. Ramas`) in `/owner`, `/owner/settings`, and `/owner/billing-locked`, and private Super Admin screenshot viewer on `/admin/reports`.
- [ ] **Half-Hour (30-Min) Upsell Pricing & Full-Hour Continuation Cap (REQ-15):**
  - [ ] Add `allow_half_hour` toggle and `half_hour_rate` (e.g., ₱180 vs. ₱300/hr) to `bookable_units` and support 30-minute sub-slot atomic locking that prevents overlap with 1-hour bookings.
  - [ ] Implement pricing & continuation cap logic so a 30-minute booking extended to a full 1 hour caps total billing at the 1-hour `rate` (₱300 total; customer pays only the ₱120 difference).
  - [ ] Update `/b/{slug}` booking UI with 1-hour (default/best value) vs. 30-minute option + savings callout, and expose half-hour rate controls in `/owner/settings`.
- [ ] **Two-Tier Business Accounts — Owner vs. Staff & Admin Profile CRUD (REQ-16) `[Needs Confirmation]`:**
  - [ ] Add `business_staff` role alongside `business_owner` and enforce role-based access in middleware and every Livewire action.
  - [ ] Enable Super Admin in `/admin/businesses` to create, edit, reset passwords for, and deactivate multiple Owner & Staff user profiles per business.
  - [ ] Restrict `business_staff` strictly to operations (viewing reservations, verification/check-in, locking/unlocking courts, manual bookings & rescheduling, waitlist & Open Play) with zero access to money matters (income reports, revenue KPIs, billing/subscriptions, pricing/payment QR settings, refunds). *(Confirm whether Staff may approve/reject customer QR payment screenshots.)*
  - [ ] Keep full operational + administrative/financial access (reports, billing, pricing, refunds) exclusively for `business_owner`.
- [x] **Reschedule & Rain Override (REQ-07):** Implemented customer reschedule (locked within 1 hour of start) + owner manual reschedule override for rain/uncovered courts with atomic lock transfer.
- [x] **Refund Requests (REQ-08):** Added customer refund request form with reason on `/bookings/{code}` + Owner refund approval/decline tracking & slot release.
- [x] **Owner Self-Service Units & Promos (REQ-05, REQ-10):** Owners can add/rename/delete-unused units in `/owner/settings` and publish promos (`3+1 hrs`, `Free water`, etc.) shown on `/` and `/b/{slug}`.
- [x] **Owner Reports (REQ-11):** Built daily/weekly/monthly/custom KA-FE Electronics-style Owner Reports (`/owner/reports` — net income, confirmed, moved, cancelled/refunded, on-site walk-ins, CSV/print).
- [x] **Live "Somebody Is Viewing Now" Indicator (REQ-13):** Added cache-backed active slot viewer heartbeat (`SlotPresenceService`) + eye icon legend & slot badge on `/b/{slug}`.
- [x] **Login Bot & Brute-Force Protection — POS-Format 3×3 Visual Picture CAPTCHA + Optional Google reCAPTCHA v2 (REQ-18):** Ported KA-FE POS's exact 3-step "I'm not a robot" checkbox & 3×3 street-scene image-selection modal (`LoginCaptchaService`, opaque SVG tile endpoints, one-time token verification, optional Google reCAPTCHA v2 upgrade), bot honeypot, and dual per-account + per-IP throttling on `/login`.

### Phase 2 — Multi-Industry Scale & Automation
- [ ] **Business Self-Registration + Admin Approval (REQ-12):** Fast public self-signup page (`/register-business`) with Admin Approve / Disapprove / Hold controls.
- [ ] **Multi-Industry Categories & Visual Space Selection (REQ-01, REQ-06, REQ-10):** Add Pension House, Coffee Shop, Study Hub, and Function Hall categories; area/table layout photo uploads; room types (*Single*, *Good for 2*, *Family*, *Function Hall*) visible directly in availability search results.
- [ ] **Optional Customer Accounts Linked by Cellphone (REQ-02):** Guest-to-registered seamless history lookup using normalized cellphone number as reference ID.
- [ ] **Natural-Language Date/Time Search (REQ-01):** Parse freeform queries like `"2pm on Dec. 27, 2026"` directly in the main search box.
- [ ] **SMS Notifications & Reminders (REQ-04):** Finalize PH SMS provider cost benchmark (per 1,000 texts) and enable booking confirmation + 30-minute / 1-hour pre-schedule SMS reminders.

### Phase 3 — Future Roadmap & Paid Add-On Modules *(Post-Launch / Future)*
- [ ] **In-App Customer-to-Store Chat — Lazada-Style, Registered Users Only (REQ-17; depends on REQ-02) `[Needs Confirmation]`:**
  - [ ] Design DB-backed `chat_conversations` and `chat_messages` tables (zero per-message cost compared to SMS/email) scoped strictly per `(business_id, customer_user_id)`.
  - [ ] Add storefront **"Chat with Store"** drawer/panel on `/b/{slug}` unlocked exclusively for registered/logged-in customers (unregistered guests see a sign-in / free-registration nudge).
  - [ ] Build the Business Portal **Messages / Inbox** view with unread indicators, Livewire polling (upgradable to WebSockets/Laravel Reverb), and strict multi-tenant authorization. *(Confirm whether `business_staff` may reply to chat or Owner-only.)*
- [ ] **[Future Paid Add-On] Automated Store Bot Replies (REQ-17 — Monthly Add-On Upsell) `[Needs Confirmation]`:**
  - [ ] Add per-business paid add-on entitlement (`bot_reply_addon_enabled` + Super Admin add-on billing tracking on top of the base ₱700/mo subscription). *(Confirm exact monthly add-on price.)*
  - [ ] Let subscribed store owners configure instant greetings, FAQ/keyword auto-replies, and away-hours automated bot responses inside their chat settings.

---

## 6. Appendix — Original Meeting Notes (Verbatim)

> Preserved exactly as shared on **December 3, 2026** for full historical reference.

```text
Meeting online with Software Team
Date: 12-3-2026
Subject: Reservation app (for pickle, sports and any other business that needs reservations).

During the meeting:
We discussed the following:
1. Site is plain simple and dali pagamit. Naa dayon search textbox. (makita tanan vacant sa search if magsearch by time ug date) naa option to select pickle ball court, pension house, coffee shop or all, default: all). For pension/hotel, if maigo sa ila time and date ang pagsearch nya free. mo appear dayon ang details like rooms etc. Naa ba free AI nga mo type raka sa search nga "2pm on Dec. 27, 2026" then siya na search ana sa tanan or particular?
2. NO SIGNUP NEEDED. Pwede ra direct makapareserve ang players/clients with/without registering. Remind nga ang registered players/client kay naa option to view history/reports, etc. as discussed.
3. Fixed monthly fee (700 / month as of now. We will give FREE 1 month free. locked automatic after 1 month, but will remind them sa ila portal. Send screenshot of payment thru my gcash/gotyme/maribank - same number sa 3 digital banks - 09224689057 - Jude Alexes M. Ramas. Makita nako sa admin portal ila payments and reflected in reports.
4. Text services available. check online pila ang per 1000 text or etc. Use ani is for confirmed booking, or reminder ba kaha nga magtext at least 1 hr before or maybe 30mins. before.
5. PROMO. - Business owners can publish their promos like 3+1 hrs, or free water, etc.
6. The system is useful for any sports, not only pickleball. System is applicable to any businesses with reservations services like study hubs, coffeeshops , literally any businesses.
7. MOVE SCHEDULE of reservations 1 hr. before schedule (to give chance sa uban nga makapareserve also). As discussed ganina, di pwede nga diha2x magmove. (take note naa pickleball court nga dili covered so inig ulan, way gamit ang gipareserve. Si owner/staff na magadjust ana sa iya system to manually set sa lain schedule para dili na magrefund. Sure income sa owner.
8. REFUND. For whaever reasons magparefund si customer. naa itype reason or unsa ba, then si business owner/staff na magrefund. dili kita. (makita sa report also).
9. Makita sa site nato (choose a name maybe myreservation.store - akoa na try wala pa na site.) Unaha ni kay bayaran dayon nako para makuha ang name. Make sure naa sa site like "what else we have..? we have coffeshop, pension house, study hubs, etc.
10. If study hubs or pension house maka pili ug table or rooms, etc. Naa pud sa ila portal picture of area for tables location (sayon pagpili) or room with room types - good for 2, single, family , etc. function hall like EVSU)
11. REPORTS. Business owner/staff can view reports like sa kafe electronics report on income for the day, week, etc. successful reserved, moved, cancelled/refund and on-site.
12. Maka add ta as administrator sa business or business mag register sa ila self (simple lang para di dugay pagregister sa ila portal and admin mo approved/disapprove). Even put on hold sa business if later wa pa kabayad, etc.
13. LOCKING SYSTEM.

*** Additional info:
1. Maka add sila details sa ila portal like add courts, add rooms (with name if naa name ang room or court)
2. Save cellphone & name etc para nig mo register na siya makita iya previous transactions. so i think registered no. is known as reference id para even at first wala siya nagregister . naka save iya transactions by cell number.
3. Auto remind sa owner/staff sa ila portal during magend na 1month / monthly fee nila. Sa admin portal makita ang details sa atoa client like day1 nila pirme, cell number of owner/staff, location, email etc para dali nato pagcontact incase need ta makig talk nila. Need to send payment sa atoa pud system ila screenshots, then kita na magapprove also if successful or ok ila payment para di ma cut-off.
4. System nato. naa powered by KA-FE Electronics Software systems. link also sa atoa site.
5. While browsing sa time/day makita sa nagbrowse nga naa pud nagkainterest ani or nagview ani nga time karon like naa mata ba kaha. butangi legend like "somebody is viewing now" like magkadungan sila click sa time ug date, while nagfill up pa sila. Para magdali/paunhanay na. d:)

Note: Lastly, make the system one-time but flexible and independent, etc. dili needed magcgeg modify unless naa ta features puhon madiscover. dapat less intervention sa atoa as admin/owner. Mao pud sa atoa clients. Let's give them the freedom to check if legit nagsend or they will send auto approve (but subject to check anytime / ma disapprove or during on-site ma verify) Unahon nato ang pickle ball system reservations kay akoa suroyon or iinform and owners/staff nila puhon. other features isunod like pension house, etc. growing ta while working na ang systems. Thanks kaayo everyone.

Domain link shared: http://myreservation.store

Follow-up — Jude Alexes (Thu 6:48 PM):
Pls. Ko una sa pickle ball reservation lang then maka add ra others like pension house, study hub.. same rana tanan once maka start one.. also add sa pickle ball kanang gitawag ug open play.. search pickleball open play para naa idea.. tnx kaayo

Follow-up — Jude Alexes (Dec 4, 2026):
Ang court daw is good for 1hr gyud.. mao daw tanan….so 1-2 , 3-5pm etc
But naa ko idea para mas madani ang user let us offer half hr pero mas mahal gamay.. mas income or mapugos pa reserve..
Example.. 300/hr nga court.. if half hr rate is 180…. Then if mopadayon na… total billing is 300 lang gihapon… so instead half mag 1hr nalang…
Maka save pero madani ug pugos1 hr…

Unaha pickle.. all systems are the same… kita sa admin can add user profiles sa court owner…
2 accounts
Staff- limited to reservation, verification, viewing… locking, unlocking sa court, manual reserve/resched etc
Owner-all + admin account like reports etc… wala money matters ang staff.. si owner lang…

Follow-up — Jude Alexes (Dec 5, 2026):
Chat services free raman no? Compared sa email and txt?
Implement chat for registered user only to store owner.. murag lazada ba..
Then in the future if the store owner wants bot replies.. they will have to add small amount per month.
```
