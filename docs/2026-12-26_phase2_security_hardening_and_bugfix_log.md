# 2026-12-26 — Phase 2 Security Hardening & Bugfix Log

**Branch:** `main`  
**Pulled Baseline Commits:**
- `462f905` — `feat: add owner system manual video and UI resources`
- `cf017c1` — `feat: add staff layout, showroom component, system manual, and theme configuration`
- `ff857ea` — `feat: add password reset controller, business and session management livewire components, models, and tests`

**Purpose:** Record every security vulnerability, critical bug, concurrency hazard, and edge case identified and fixed after pulling the 3 latest remote commits (`462f905` → `ff857ea`), including the parallel `Security & Auth Auditor` and `Edge-Case & Concurrency Reviewer` passes, so changes can be tracked and backtracked cleanly.

---

## 1. Security Fixes

| ID | Severity | Area | Root Cause | Fix Applied | Files | Verified By |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| SEC-01 | **HIGH** | Partner Onboarding Email Enumeration | `RateLimiter::hit()` ran **after** `$this->validate()`, so unauthenticated probes triggering the `contactEmail` error (`already registered`) bypassed throttling completely. | Moved `RateLimiter::hit($rateKey, 600)` **before** `$this->validate()`, checked both `users.email` and pending `partner_applications.contact_email` with one neutral message, and enforced the same uniqueness check inside the DB transaction. | `app/Livewire/Public/PartnerApplicationForm.php`, `app/Services/PartnerApplicationService.php` | `Phase2SecurityAndBugfixesTest::test_partner_application_throttles_failed_email_probes_and_uses_neutral_error` |
| SEC-02 | **HIGH** | Plaintext Password in Livewire Snapshots / DOM | `ownerPassword` and `ownerPasswordConfirmation` used `wire:model` on a public Livewire form, serializing plaintext passwords in Livewire JSON snapshots and DOM on `.live` updates or validation failures. | Switched Blade inputs to Alpine-only state submitted via `@submit.prevent="$wire.submit(ownerPassword, ownerPasswordConfirmation)"`, added `#[\SensitiveParameter]` to password params, cleared Alpine inputs via `partner-app-submitted` event, and scrubbed PHP properties in a `finally` block. | `app/Livewire/Public/PartnerApplicationForm.php`, `resources/views/livewire/public/partner-application-form.blade.php` | `Phase2SecurityAndBugfixesTest::test_partner_application_throttles_failed_email_probes_and_uses_neutral_error` |
| SEC-03 | **MEDIUM** | Password Hash Retention & Whitespace Handling | `partner_applications.owner_password` hashes were retained indefinitely after approval/rejection; `trim()` silently stripped valid leading/trailing password spaces and turned space-only passwords into `null`; `Hash::isHashed()` trusted raw public input. | Purged `owner_password => null` on both `approveApplication()` and `rejectApplication()`. Stopped trimming passwords (rejecting whitespace-only passwords in validation) and always hashed raw input via `Hash::make()`. | `app/Services/PartnerApplicationService.php`, `app/Livewire/Public/PartnerApplicationForm.php` | `Phase2SecurityAndBugfixesTest::test_partner_application_rejects_whitespace_passwords_blocks_duplicate_pending_email_and_purges_hash_on_review` |
| SEC-04 | **MEDIUM** | Open Play Payment Confirmation Auth Bypass | `GroupSessionService::markParticipantPaid()` (gated only by default-enabled `HostOpenPlay`) confirmed linked `PendingVerification` online QR bookings without requiring `VerifyQrPayments`, without checking session status/expiry, and without logging `payment.approved`. | Required `StaffPermission::VerifyQrPayments` when confirming a pending linked booking, enforced `$lockedSession->isAcceptingRegistrations()` and non-expired holds, preserved submitted online `payment_method`, and logged `payment.approved` to `audit_logs`. | `app/Services/GroupSessionService.php` | `Phase2SecurityAndBugfixesTest::test_host_open_play_staff_cannot_confirm_pending_qr_booking_without_verify_qr_payments_permission` |
| SEC-05 | **MEDIUM** | Password Reset Bounds & Deactivated Account Enumeration | `PasswordResetController::storeReset()` lacked server-side `max:128` validation and disclosed deactivated account status **before** verifying the reset token. | Added `'max:128'` server-side and moved the deactivated check behind `Password::broker()->tokenExists()`, deleting the token if valid before returning the error. | `app/Http/Controllers/Auth/PasswordResetController.php` | `Phase2SecurityAndBugfixesTest::test_password_reset_enforces_max_length_hides_deactivated_status_without_valid_token_and_revokes_sessions` |
| SEC-06 | **LOW** | Admin Password Override Length & Whitespace | `BusinessManager::confirmApproveApplication()` validated `approveOwnerPassword` with `min:8` only (no `max:128` or whitespace-only rejection). | Added `'max:128'` and a closure rejecting whitespace-only overrides. | `app/Livewire/Admin/BusinessManager.php` | Code review + full suite |
| SEC-07 | **LOW** | Unnecessary Pending Hold Query for Non-Finance Staff | `OwnerAgenda` queried `openPlayPendingBookings` (and unused `bookableUnits`/`bookableUnit` relations) even when `! $canVerifyQrPayments`. | Gated query behind `if ($canVerifyQrPayments)` and trimmed eager load to `groupSessionRegistrations.session`. | `app/Livewire/Owner/OwnerAgenda.php` | Code review + `Phase2SecurityAndBugfixesTest` |

---

## 2. Critical Functional, Concurrency & Edge-Case Fixes

| ID | Impact | Issue | Fix Applied | Files |
| :--- | :--- | :--- | :--- | :--- |
| BUG-01 | **CRITICAL** | Open Play online-paying players redirected to `/bookings/{code}` hit **404** because `DigitalBookingPass` only allowed `BookingType::Standard`. Owners also had no UI in `/owner` or `/owner/payments` to approve/reject Manual-mode Open Play receipts, QR check-in excluded them, refund requests blocked them, and `OwnerReportService` KPIs disagreed with `OwnerReports` ledger. During full-suite verification, using `phone !== 'OPEN-PLAY'` was also found to misclassify blocks without that magic phone and let `WalkIn` into `OwnerCheckIn`. | Replaced the magic `'OPEN-PLAY'` phone check with relational `groupSessionRegistrations` existence in `Booking::isOpenPlayParticipantBooking()`, `isOpenPlayBlock()`, `scopeExcludingOpenPlayBlocks()`, and added positive `scopePublicPasses()` (allows `Standard` or `GroupSession` with `groupSessionRegistrations`, strictly excluding `WalkIn`, `EventBlock`, and court blocks). Enabled `DigitalBookingPass` (+ Open Play session card & Back to Board link), `BookingPassLookup`, `Booking::canRequestRefund()`, `OwnerAgenda` Needs Attention, `OwnerPaymentHistoryService`, `OwnerCheckIn` (with `can_check_out = false` and registration check-in sync), `OwnerReportService`, and `OwnerReports`. | `app/Models/Booking.php`, `app/Livewire/Public/DigitalBookingPass.php`, `app/Livewire/Public/BookingPassLookup.php`, `resources/views/livewire/public/digital-booking-pass.blade.php`, `app/Services/OwnerPaymentHistoryService.php`, `app/Services/OwnerReportService.php`, `app/Livewire/Owner/OwnerReports.php`, `app/Livewire/Owner/OwnerAgenda.php`, `app/Livewire/Owner/OwnerCheckIn.php` |
| BUG-02 | **CRITICAL** | 24-hour midnight slot (`23:00:00 → 00:00:00`) broke string overlap comparisons (`'23:00:00' < '00:00:00'` is false), allowing double-booking via half-hour slots, walk-in blocks, or stay bookings; marked `23:00–00:00` as `has_ended` all day; hid `23:00–00:00` Open Play sessions; and broke directory range searches and session creation ending at midnight. | Added `BookingSlot::comparableEndTime()`, `rangesOverlap()`, `durationMinutesBetween()`, and `scopeOverlappingTimeRange()` (verified compatible with both SQLite and MySQL `TIME`). Applied across `SlotBookingService`, `SlotAvailabilityService`, `WalkInBlockerService`, `StayBookingService`, `GroupSessionService`, `GroupSession::resolvedEndAt()` / `isAcceptingRegistrations()`, `BusinessSlotBooking`, `DigitalBookingPass`, and `OwnerAgenda`. | `app/Models/BookingSlot.php`, `app/Models/GroupSession.php`, `app/Services/SlotBookingService.php`, `app/Services/SlotAvailabilityService.php`, `app/Services/WalkInBlockerService.php`, `app/Services/StayBookingService.php`, `app/Services/GroupSessionService.php`, `app/Livewire/Public/BusinessSlotBooking.php`, `app/Livewire/Public/DigitalBookingPass.php`, `app/Livewire/Owner/OwnerAgenda.php` |
| BUG-03 | **HIGH** | Open Play booking & registration lifecycle desync: expired holds, rejected receipts, disapproved payments, and approved refunds left registrations active (`Registered`/`paid`); leaving/cancelling sessions orphaned bookings; `checkInParticipant` didn't sync `Booking` to `CheckedIn`; `checkIn` didn't block cancelled Open Play registrations; unpaid check-in allowed when `allow_pay_at_court = false`; `winners_stay` had no cap; `paidCount`/`collectedRevenue` counted cancelled regs. | Implemented full bidirectional sync inside transactions, guarded `submitPaymentProof`/`approvePendingBooking` updates with `status != 'cancelled'`, blocked public self-leave on already-paid `Confirmed` Open Play bookings (directing to Digital Booking Pass), cancelled active registrations and linked bookings on `cancelSession()`, blocked unpaid check-in when `allow_pay_at_court = false`, rejected check-in on cancelled/ended Open Play passes, capped `winners_stay` winners per court at `max(1, floor(batchSize / 2))`, and excluded cancelled registrations from `paidCount`/`collectedRevenue`. | `app/Services/SlotBookingService.php`, `app/Services/GroupSessionService.php`, `app/Livewire/Public/GroupSessionBoard.php` |
| BUG-04 | **HIGH** | Opposite lock ordering (AB-BA deadlock risk on MySQL InnoDB) between `SlotBookingService` (`bookings → registrations → sessions`) and `GroupSessionService` (`sessions → registrations → bookings`). | Standardized canonical lock ordering in `SlotBookingService::syncLinkedGroupSessionRegistration()` (locks `group_sessions` in ascending ID order first, then `group_session_registrations` in ascending ID order) and added `attempts: 3` transaction retries on Open Play sync paths across both services. | `app/Services/SlotBookingService.php`, `app/Services/GroupSessionService.php` |
| BUG-05 | **MEDIUM** | Strict `09XXXXXXXXX` phone `oninput` sanitizer mangled pasted `+63 917 555 0194` into `63917555019`; edit modals in `BusinessManager` and `OwnerSettings` stripped punctuation without converting `+639` → `09`. | Updated all digit-only mobile `oninput` handlers to normalize leading `639` → `09` before slicing to 11 digits, and used `PhoneNormalizer::normalize()` when loading existing phones in `BusinessManager::openEditModal()` and `OwnerSettings::loadFromBusiness()`. | `app/Livewire/Admin/BusinessManager.php`, `app/Livewire/Owner/OwnerSettings.php`, `resources/views/livewire/admin/business-manager.blade.php`, `resources/views/livewire/owner/owner-session-console.blade.php`, `resources/views/livewire/owner/owner-settings.blade.php`, `resources/views/livewire/public/business-slot-booking.blade.php`, `resources/views/livewire/public/group-session-board.blade.php`, `resources/views/livewire/public/partner-application-form.blade.php` |
| BUG-06 | **MEDIUM** | `OwnerSettings::addRatePackage()` fell back to stale legacy scalar `$newPackageLabel` when the per-unit label was blank; `GroupSessionService::getBoardState()` had an N+1 query on `assignedUnit`; `system-manual.blade.php` called `@filemtime(public_path(...))` inline and referenced an unconfigured `myres.owner_guide_video_version` key. | Removed fallback to legacy scalars when `$newPackages[$unitId]` exists, eager-loaded `['assignedUnit', 'booking']` in `getBoardState()`, and added `'owner_guide_video_version' => env('OWNER_GUIDE_VIDEO_VERSION', '2')` to `config/myres.php` while using it in `system-manual.blade.php`. | `app/Livewire/Owner/OwnerSettings.php`, `app/Services/GroupSessionService.php`, `config/myres.php`, `resources/views/owner/system-manual.blade.php` |

---

## 3. Complete Changed Files Index

### Models & Config
- `config/myres.php`
- `app/Models/Booking.php`
- `app/Models/BookingSlot.php`
- `app/Models/GroupSession.php`

### Controllers & Services
- `app/Http/Controllers/Auth/PasswordResetController.php`
- `app/Services/PartnerApplicationService.php`
- `app/Services/SlotBookingService.php`
- `app/Services/GroupSessionService.php`
- `app/Services/SlotAvailabilityService.php`
- `app/Services/WalkInBlockerService.php`
- `app/Services/StayBookingService.php`
- `app/Services/OwnerPaymentHistoryService.php`
- `app/Services/OwnerReportService.php`

### Livewire Components
- `app/Livewire/Public/PartnerApplicationForm.php`
- `app/Livewire/Public/DigitalBookingPass.php`
- `app/Livewire/Public/BookingPassLookup.php`
- `app/Livewire/Public/GroupSessionBoard.php`
- `app/Livewire/Public/BusinessSlotBooking.php`
- `app/Livewire/Owner/OwnerAgenda.php`
- `app/Livewire/Owner/OwnerCheckIn.php`
- `app/Livewire/Owner/OwnerReports.php`
- `app/Livewire/Owner/OwnerSettings.php`
- `app/Livewire/Admin/BusinessManager.php`

### Blade Views
- `resources/views/livewire/public/partner-application-form.blade.php`
- `resources/views/livewire/public/digital-booking-pass.blade.php`
- `resources/views/livewire/public/business-slot-booking.blade.php`
- `resources/views/livewire/public/group-session-board.blade.php`
- `resources/views/livewire/admin/business-manager.blade.php`
- `resources/views/livewire/owner/owner-session-console.blade.php`
- `resources/views/livewire/owner/owner-settings.blade.php`
- `resources/views/owner/system-manual.blade.php`

### Tests & Documentation
- `tests/Feature/Phase2SecurityAndBugfixesTest.php`
- `docs/2026-12-26_phase2_security_hardening_and_bugfix_log.md`

---

## 4. Verification Checklist

- [x] Baseline `php artisan test` on `ff857ea`: 181 tests, 2,081 assertions passed (1m54s)
- [x] `vendor/bin/pint` — passed cleanly (auto-fixed formatting on `BusinessManager.php` and `Phase2SecurityAndBugfixesTest.php` in earlier pass; final check passed with 0 issues)
- [x] Full `php artisan test` — **190 passed / 190 total, 2,210 assertions** (28.1s)
- [x] `npm run build` — passed (built in 409ms)
- [x] Parallel independent audit (`Security & Auth Auditor` + `Edge-Case & Concurrency Reviewer`) — all confirmed findings fixed and covered by regression tests

---

## 5. Known Remaining Items / Operational Notes (Out of Scope for This Patch)

1. **`public/videos/business-owner-guide.mp4`** remains publicly reachable without auth and committed as a binary (~3.27 MB) in Git. If it should be owner-only, move it to `storage/app/private/` behind an authenticated `Range`-supporting controller or host it on object storage/CDN.
2. **Pre-existing non-DB sessions (`file`/`redis`):** `EnsureUserIsActive` skips `hash_equals()` if `auth.password_hash` is absent from a legacy session (e.g., pre-deployment or remember-me login). Consider a follow-up `Login` event listener to backfill `auth.password_hash` or force re-login when missing.
3. **Partner onboarding architecture:** Longer term, replacing the applicant-chosen password field with an approval-triggered signed "Set Your Password" email link (using `BrandedResetPasswordNotification`) removes password storage from `partner_applications` completely and verifies email ownership.
4. **Magic string `'OPEN-PLAY'` removed from query/model invariants:** Open Play court blocks vs. participant bookings are now distinguished strictly via the `groupSessionRegistrations` relation (`Booking::isOpenPlayParticipantBooking()`, `isOpenPlayBlock()`, `scopeExcludingOpenPlayBlocks()`, and `scopePublicPasses()`), with no schema migration required.
