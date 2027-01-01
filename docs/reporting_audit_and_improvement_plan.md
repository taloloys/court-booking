# Reporting Audit & Improvement Plan (Business Owners & Super Admin)

**Status:** Implemented & Verified (Completed in Phase 5 of [DEV_PLAN.md](../DEV_PLAN.md))  
**Date:** 2026-12-30  
**Target Portals:** Business Owner Portal (`/owner/reports`, `/owner/payments`) & Super Admin Portal (`/admin/reports`, `/admin`)  
**Primary Client Focus:** Sports Courts (hourly + Open Play) and Stays, Rooms & Boarding (staycations, pension houses, hotels, boarding houses)

---

## 1. Executive Summary & Confirmed Product Decisions

A code-level audit of the Business Owner and Super Admin reporting stack confirmed that the current reports already provide fast 1-tap access, clear direct-to-owner wallet breakdowns, and formula-safe CSV exports for simple hourly bookings — **but have 7 concrete accounting, timezone, and usability gaps** affecting **Sports Courts with Open Play**, **Stays/Rooms/Boarding** businesses, and **Super Admin SaaS reconciliation**.

### Confirmed Decisions (Locked In)
1. **Cash / On-Site Open Play Registrations** (`group_session_registrations` where `booking_id = null` and `payment_status = paid`):
   - **Decision (Option A):** Display as a dedicated, clearly labeled **additive metric/badge** (`+₱X Cash Open Play collected`) in Band 1 & Band 2 whenever `> 0`, keeping `Booking`-based `net_income` 100% consistent with `OwnerPaymentHistoryService` and existing financial tests.
2. **Staff Access to `/owner/reports`:**
   - **Decision (Option A):** Keep `/owner/reports` strictly restricted to `business_owner` and `super_admin` (zero auth/role surface expansion in this milestone).

---

## 2. Verified Findings & Accounting Discrepancies

| # | Severity | Scope | Finding & Exact Location |
| :--- | :--- | :--- | :--- |
| **1** | **High** | Super Admin (`/admin/reports`) | **8-Hour UTC Shift in Band 5 Payment Ledger & CSV:** `config/app.php` sets `'timezone' => 'Asia/Manila'`. `AdminReportService::buildReport()` filters `paid_at`/`created_at` in `Asia/Manila`, but `AdminReports::buildLedgerQuery()` converts `$range['start']->utc()` / `$range['end']->utc()`, shifting the ledger and Payment Ledger CSV 8 hours backward relative to Band 1 KPIs. |
| **2** | **High** | Business Owner (`/owner/reports`) | **Multi-Day & Monthly Stay Row Explosion:** `StayBookingService::buildStaySegments()` stores 1 `booking_slots` row per calendar day (up to 365+ rows for a 12-month boarding stay). Both `owner-reports.blade.php` and `OwnerReportService::exportCsvRows()` iterate every `booking_slots` row instead of using `$booking->isStayBooking()` + `$booking->staySummaryLabel()`, rendering 30–365 stacked lines inside one cell and bloating CSV exports. |
| **3** | **High** | Owner & Super Admin | **Open Play Revenue Mismatches:** (a) Online Open Play participant bookings have `booking_type = group_session` with zero `booking_slots` rows, so they count in Owner Band 1 `net_income` but disappear from Band 3 `Performance by Court` & `unit_totals['net_income']` and leave the ledger `Slot(s)` column blank. (b) Cash/on-site Open Play registrations (`booking_id = null`) are not surfaced in reports. (c) `AdminReportService` omits `->excludingOpenPlayBlocks()` on `buildReport()` and `buildSevenDayPulse()`, inflating Super Admin booking counts vs. Owner Reports. |
| **4** | **Medium** | Super Admin (`/admin/reports`) | **Band 1 Pending vs. Upcoming Renewal Double-Counting:** Card 3 adds `pending_amount + upcoming_renewal_amount`. An expiring business that already uploaded a pending renewal proof is counted in both (e.g., ₱1,400 instead of ₱700). Additionally, `past_due` businesses are counted in both Card 3 and Card 4 while Card 3's subtitle only displays `expiring_soon_count`. |
| **5** | **Medium** | Owner & Super Admin | **Consumable Overage Settlements Omitted:** Coffee shops & study hubs settle `actual_spend_amount` / `consumable_balance_due`, but reports only sum `total_amount` (the initial deposit). |
| **6** | **Medium** | Owner & Super Admin | **Hardcoded Billing Config & Lodging Rate Display:** `AdminReportService::MONTHLY_PLAN_RATE = 700.0`, `AdminDashboard` (`$paidCount * 700`), hardcoded channel lists, and `Acct: 09224689057` in `admin-reports.blade.php` bypass `config('billing.*')`. In Owner Band 3, `Rate` displays only hourly `$unit->rate` even for Short-Time, Per-Day, or Per-Month rooms. |
| **7** | **Low–Med** | Owner & Super Admin | **Excel Encoding, Memory Hydration & Daily Check UX:** CSV downloads omit a UTF-8 BOM (`\xEF\xBB\xBF`), causing Windows Excel to garble `₱` and Filipino characters; `AdminReports::render()` hydrates full `SubscriptionPayment` models for ledger totals instead of SQL `selectRaw`; Owner Reports only filters by `bookings.created_at` (no Play/Check-In Date toggle), has no booking-mode breakdown/filter, and KPI cards are not clickable drill-downs. |

---

## 3. Preserved Contracts & Zero-Regression Guardrails

- **Zero Database Migrations:** All required columns (`check_in_at`, `check_out_at`, `booking_mode`, `consumable_balance_due`, `consumable_settled_at`, `group_session_registrations`, `subscription_payments`) already exist.
- **Backward-Compatible Defaults & Array Keys:**
  - `OwnerReportService::buildReport()` keeps `$dateBasis = 'created_at'` default and preserves all existing keys (`range`, `summary`, `payment_breakdown`, `pulse`, `unit_rows`, `unit_totals`). All new metrics are strictly additive.
  - `AdminReportService::buildReport()` preserves all existing `saas.*`, `bookings.*`, `business_rows.*`, `totals.*`, and `pulse.*` keys.
  - `OwnerReports` view preserves `ledgerTotals` keys (`count`, `verified_income`, `pending_qr`, `refunded`).
- **CSV Column Index Preservation & Formula Safety:**
  - `OwnerReportService::exportUnitSummaryCsvRows()` preserves exact indices `0..9` (`[0]` = unit name / `TOTAL`, `[9]` = `Net Income (PHP)`).
  - `AdminReportService::exportCsvRows()` preserves exact indices `0..4` (`Business`, `Category`, `Day 1 Onboarded`, `Location`, `Contact Phone`).
  - UTF-8 BOM (`\xEF\xBB\xBF`) is written strictly inside `streamCsv()` HTTP output (never inside array-returning CSV builders), keeping spreadsheet formula-injection neutralization (`sanitizeCsvCell`) intact.
- **SQLite & MySQL Parity:** All new query scopes and SQL aggregates use portable ANSI SQL (`CASE WHEN`, `COALESCE`, `MIN`, `BETWEEN`) verified on SQLite `:memory:` and compatible with MySQL `utf8mb4`.
- **Authorization & Tenant Isolation:** Every new Livewire action calls `$this->authorizeBusinessAction()` (Owner) or `abort_unless(auth()->user()?->isSuperAdmin(), 403)` (Super Admin) and strictly whitelists filter values.

---

## 4. Implementation Specification

### Phase 1 — Super Admin Accuracy & Reconciliation Fixes
- **`app/Livewire/Admin/AdminReports.php`:**
  - Fix `buildLedgerQuery()` date range filtering to use `$range['start']->timezone(config('app.timezone', 'Asia/Manila'))` and `$range['end']->timezone(config('app.timezone', 'Asia/Manila'))`.
  - Replace `(clone $ledgerQuery)->get(['status', 'amount', 'days_extended'])` in `render()` with a single SQL `selectRaw` aggregate query.
  - Derive channel filters from `AdminReportService::paymentChannels()`.
  - Prepend UTF-8 BOM (`"\xEF\xBB\xBF"`) in `streamCsv()`.
- **`app/Services/AdminReportService.php` & `app/Livewire/Admin/AdminDashboard.php`:**
  - Add `->excludingOpenPlayBlocks()` to both `$bookingsQuery` in `buildReport()` and `$query` in `buildSevenDayPulse()`.
  - Add `AdminReportService::monthlyPlanRate(): float` (`config('billing.monthly_rate', 700)`) and `AdminReportService::paymentChannels(): array` (`[...config('billing.channels'), 'Cash']`); replace hardcoded `700` in `AdminReportService` and `AdminDashboard`.
  - Exclude businesses with an active pending `SubscriptionPayment` (`$pendingBusinessIds`) from `upcoming_renewal_amount` and expose `expiring_soon_unsubmitted_count` & `past_due_unsubmitted_count`.
- **`resources/views/livewire/admin/admin-reports.blade.php`:**
  - Replace hardcoded `Acct: 09224689057` with `{{ config('billing.account_number') }}`.
  - Render dynamic channel filter options and clarify Card 3's subtitle (`expiring_soon_unsubmitted_count` + `past_due_unsubmitted_count`).

### Phase 2 — Business Owner Accounting Fixes & Client Usability Upgrades
- **`app/Services/OwnerReportService.php`:**
  - Add optional trailing parameter `string $dateBasis = 'created_at'` to `buildReport()` and implement shared `applyDateBasisScope(Builder $query, array $range, string $dateBasis): Builder`:
    - `'created_at'` (**Booked Date / Cash Basis** — default): filters by `bookings.created_at`.
    - `'service_date'` (**Play / Check-In Date**): matches stay bookings by `check_in_at` within range (counted once on check-in date, never double-counted across months), hourly/standard bookings by earliest `booking_slots.date`, and Open Play participant bookings by `group_sessions.session_date`.
  - Add `formatBookingScheduleSummary(Booking $booking): string` returning concise 1-line stay summaries (`$booking->staySummaryLabel()`), Open Play session + unit + date/time labels, or compact hourly slot labels; use it in both `exportCsvRows()` and the Owner Ledger Blade view.
  - Attribute Open Play participant bookings (`slots->isEmpty()` with `groupSessionRegistrations`) to `$reg->assigned_unit_id ?? $reg->session?->bookable_unit_id` inside `unit_rows` so Band 3 `unit_totals['net_income']` reconciles 100% with Band 1 `summary['net_income']`.
  - Query paid on-site/cash `GroupSessionRegistration` records (`booking_id = null`, `payment_status = paid`) scoped to `$business->id` and expose additive `summary['open_play_cash_count']` and `summary['open_play_cash_income']` (Option A).
  - Expose additive `summary['consumable_overage_income']` (settled `consumable_balance_due > 0`), `mode_breakdown` (verified count & income per `PricingModel`), mode-aware `unit_rows[*]['rate_label']`, and lightweight SQL `previous_period` delta for bounded presets.
  - Scope eager-loaded columns (`slots:id,booking_id,bookable_unit_id,date,start_time,end_time,unit_rate`, `groupSessionRegistrations:id,group_session_id,booking_id,assigned_unit_id`, `groupSessionRegistrations.session:id,bookable_unit_id,title,session_date,start_time,end_time`).
- **`app/Livewire/Owner/OwnerReports.php`:**
  - Add `#[Url(except: 'created_at')] public string $dateBasis = 'created_at'`, `public string $modeFilter = 'all'`, `setDateBasis(string $basis)`, and `drillDownLedger(string $filter)` (all protected by `$this->authorizeBusinessAction()`).
  - Apply `OwnerReportService::applyDateBasisScope()` and `$modeFilter` inside `buildLedgerQuery()` so Band 1–4 and CSV exports stay synchronized.
  - Prepend UTF-8 BOM (`"\xEF\xBB\xBF"`) in `streamCsv()`.
- **`resources/views/livewire/owner/owner-reports.blade.php`:**
  - Add a clean 1-tap **Booked Date** vs. **Play / Check-In Date** toggle in the filter bar (with `44×44px` touch targets and `.no-print`).
  - Show previous-period delta pill, optional `+₱X Cash Open Play` / `+₱X consumable overage` sub-badges (only when `> 0`), and a compact **By Stay / Booking Type** strip + ledger mode filter for lodging/multi-mode businesses.
  - Make Band 1 (*Pending QR Verification*, *Refunds*) and Band 2 (*Walk-Ins*, *Moved*, *Cancelled*) cards clickable drill-downs into `#owner-ledger`.
  - Render clean 1-line stay & Open Play summaries + mode badges in Band 4 and mode-aware `rate_label` in Band 3 (with multi-unit unique-booking footnote when applicable).

### Phase 3 — Automated Tests & Quality Gate
- **`tests/Feature/SuperAdminPortalTest.php`:**
  - Late-evening PHT (`20:00`–`23:59 Asia/Manila`) ledger vs. Band 1 date-window parity test.
  - Open Play host block exclusion parity with Owner Reports.
  - Non-double-counted pending + expiring-soon renewal calculation.
  - Dynamic `config('billing.monthly_rate')` respect + SQL `ledgerTotals` accuracy + UTF-8 BOM CSV verification.
- **`tests/Feature/OwnerReportsAndSettingsTest.php`:**
  - 30-day & monthly stay summary rendering (1 clean stay summary line, not 30 daily slot rows) in UI and CSV.
  - `dateBasis` toggle (`created_at` vs. `service_date`) across advance court bookings, multi-day stays (no cross-month double-count), and Open Play passes.
  - Open Play online unit attribution reconciling Band 1 and Band 3 `unit_totals['net_income']`, plus additive cash Open Play metric (Option A).
  - Booking mode breakdown & ledger filter, consumable overage reporting, clickable drill-down action, strict `business_staff` `403` lockout (Option A), and UTF-8 BOM CSV stream.
- **Completion Gate:** Run `php artisan test`, `vendor/bin/pint`, and `npm run build` with zero errors.
