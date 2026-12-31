# Direct-to-Owner Payment Account Name & Per-Channel Details Improvement Plan

**Status:** Implemented & Verified (Completed in Phase 5 of [DEV_PLAN.md](../DEV_PLAN.md))  
**Date:** 2026-12-30  
**Target Portals:** Business Owner Settings (`/owner/settings`), Public Storefront Hourly & Stay Checkout (`/b/{slug}`), Digital Booking Pass (`/bookings/{code}`), and Open Play / Group Session Join Modal (`/sessions/{slug}`)  
**Triggering Partner Feedback:** Store owners reported that *"Send Payment"* appears to direct customers to the **store name** rather than the **registered GCash / Maya / GoTyme / MariBank account holder name**, and requested clear text fields to input each channel's registered account name and account number because business/store names frequently differ from registered e-wallet or bank account names.

---

## 1. Executive Summary & Core Objectives

An end-to-end audit of `OwnerSettings`, `Business`, `BusinessSlotBooking`, `DigitalBookingPass`, and `GroupSessionBoard` confirmed that the database (`businesses.gcash_account_name`, `businesses.gcash_account_number`, `businesses.payment_accounts`) and `PaymentMethod` enum (`gcash`, `maya`, `gotyme`, `maribank`, `bank_transfer`) **already support** per-channel account names and numbers — **but 5 UX, display, and normalization gaps** prevent owners from finding/configuring them reliably and prevent customers from clearly seeing the registered recipient name separate from the store name.

### Goals
1. **Unmistakable Owner Configuration (`/owner/settings`):** Expose **Registered Account Name** and **Account / Mobile #** fields directly inside every enabled payment channel card (`GCash`, `Maya`, `GoTyme`, `MariBank`, `Bank Transfer`) without hiding them behind a collapsed checkbox, while preserving optional shared-default inheritance for owners who reuse one account across channels.
2. **Clear Customer-Facing Separation of Store Name vs. Registered Account Name:** Replace inconsistent/unlabeled payment snippets with a single shared Blade component (`<x-myres.payment-recipient-card />`) that explicitly labels **Channel**, **Registered Account Name**, and **Account / Mobile #** (with 1-tap Copy) across **all 4 public payment surfaces** (Hourly desktop rail, Mobile booking bottom sheet, Stay/Lodging checkout rail, Open Play join modal, and Digital Booking Pass).
3. **Zero-Regression Data Integrity Fixes:** Fix the `GoTyme` / `MariBank` account number corruption bug in `OwnerSettings::loadFromBusiness()`, align `BusinessSlotBooking::mount()` initial payment method selection with configured channels, and align `DigitalBookingPass` channel options so guests cannot switch to an unconfigured blank channel.

---

## 2. Verified Findings & Root Causes

| # | Severity | Scope | Verified Finding & Exact Location |
| :--- | :--- | :--- | :--- |
| **1** | **High** | Digital Booking Pass (`/bookings/{code}`) | **Ambiguous Store-Name Heading & Unlabeled Recipient Line:** `resources/views/livewire/public/digital-booking-pass.blade.php` (lines 162, 174–199) renders `"Direct Payment to {{ $booking->business?->name }}"` and places `{{ $activePaymentAccount['account_name'] }} · {{ $activePaymentAccount['account_number'] }}` inline without explicit field labels. When `account_name` is blank (e.g., QR-only or number-only setup), only the store name appears, making customers think the e-wallet is registered under the store name. |
| **2** | **High** | Owner Settings (`/owner/settings`) | **Per-Channel Name & Number Inputs Hidden Behind Toggle:** `resources/views/livewire/owner/owner-settings.blade.php` (lines 251–327) hides per-channel `Account Name` and `Account / Mobile #` fields for `GCash`, `Maya`, `GoTyme`, and `MariBank` unless the owner discovers and ticks *"Use different account name or number per payment method"*. Furthermore, `OwnerSettings::saveSettings()` (line 294) silently ignores per-channel inputs if `$useSeparatePaymentAccounts` is `false`. |
| **3** | **High** | Public Storefront & Open Play (`/b/{slug}`, `/sessions/{slug}`) | **Missing Recipient Details in Stay Checkout & Open Play Modal:** `resources/views/livewire/public/business-slot-booking.blade.php` (lines 1504–1516) renders Stay/Lodging channel radio buttons with **no** recipient account name or number card. `resources/views/livewire/public/group-session-board.blade.php` (lines 384–405) and `GroupSessionBoard.php` likewise omit recipient account details when a participant selects an online payment channel. |
| **4** | **Medium** | Owner Settings (`OwnerSettings.php`) | **GoTyme / MariBank Account Number Normalization Bug:** `OwnerSettings::loadFromBusiness()` (line 996) only skips `PhoneNormalizer::normalize()` for `PaymentMethod::BankTransfer` instead of `$methodCase->usesBankAccountNumber()`. Because `PhoneNormalizer::normalize()` rewrites 10-digit numbers starting with `9` (prepending `0`) and 12-digit numbers starting with `639` (stripping `63`), valid GoTyme/MariBank account numbers matching those prefixes can be silently altered on reload. |
| **5** | **Medium** | Public Storefront & Booking Pass | **Unconfigured Channel Selection Mismatch:** `BusinessSlotBooking::mount()` (line 150) initializes `$this->paymentMethod` from `publicPaymentMethods()` (all checked channels) rather than `configuredPublicPaymentMethods()`, causing the selected radio state to desync from `$activeMethodEnum` if the first checked channel is unconfigured. Similarly, `DigitalBookingPass::render()` (line 467) lists `publicPaymentMethods()` even if a secondary channel (e.g., `bank_transfer`) has no bank name/number/QR configured yet. |
| **6** | **Low–Med** | Owner Settings (`/owner/settings`) | **Unclear Labeling & Silent Missing Account Name:** The shared input says `"Default Account Name (Shared)"` without stating that it should be the **registered e-wallet/bank account holder name** (which may differ from the store name), and owners receive no visual nudge when an active channel has a number/QR but no registered account name. |

---

## 3. Preserved Contracts & Zero-Regression Guardrails

To guarantee that **no existing feature, production business, or automated test breaks** after rollout:

1. **Zero Database Migrations Required:**
   - All columns (`businesses.gcash_account_name`, `businesses.gcash_account_number`, `businesses.gcash_qr_path`, `businesses.maya_qr_path`, `businesses.payment_accounts`, `businesses.accepted_payment_methods`) already exist in production and SQLite test databases.
2. **Existing Production Storefronts Stay 100% Live (`isPaymentMethodConfigured()` Preserved):**
   - `Business::isPaymentMethodConfigured(PaymentMethod $method)` **must NOT** suddenly require `account_name !== null`, because live businesses that currently have a QR image or account number without `account_name` would otherwise immediately switch to *"Payment setup in progress"* and block bookings.
   - Instead, `/owner/settings` surfaces a prominent, **non-blocking amber warning** on any enabled channel whose resolved `account_name` is empty, prompting the owner to add their registered account name without taking their storefront offline.
3. **Existing `Business::paymentAccountFor()` Fallback Contract Preserved:**
   - Blank per-channel `account_name` continues falling back to `businesses.gcash_account_name`.
   - Blank per-channel `account_number` continues falling back to `businesses.gcash_account_number` for non-`BankTransfer` channels (and remains `null` for `BankTransfer` unless explicitly entered).
   - Existing return array keys (`channel_label`, `bank_name`, `account_name`, `account_number`, `qr_path`) remain identical.
4. **Existing `OwnerSettings` Livewire Property Contract Preserved:**
   - Keep `public bool $useSeparatePaymentAccounts = false;` on `OwnerSettings` and keep its mount value derived from `$hasNonBankOverride` (`false` when `payment_accounts` has no non-bank name/number overrides, `true` when it does).
   - This preserves `PaymentVerificationAndHistoryTest::test_owner_can_configure_additional_payment_channels_and_separate_per_method_account_numbers` (`->assertSet('useSeparatePaymentAccounts', false)` and `->set('useSeparatePaymentAccounts', true)`) with zero breakage.
5. **Security, Expiry, Free-Booking & Authorization Invariants Preserved:**
   - **Expired / Cancelled / Denied Holds:** `DigitalBookingPass` continues hiding all payment recipient details (account name, account number, QR) whenever `$booking->status !== BookingStatus::PendingVerification || $isHoldExpiredNow`.
   - **Free (`₱0`) & On-Site Bookings:** Payment recipient card never renders for free selections (`<= 0`) or Open Play `"Pay at Court"` (`on_site`).
   - **XSS Safety:** All owner-entered text (`account_name`, `bank_name`, `account_number`) is rendered strictly with Blade auto-escaping (`{{ ... }}`) — never `{!! ... !!}`.
   - **Authorization & Multi-Tenant Isolation:** `OwnerSettings::saveSettings()` and `removePaymentQr()` remain protected by `$this->authorizeOwnerAction()` (`business_owner` + `super_admin` only; `business_staff` remains `403 Forbidden`).

---

## 4. Detailed Implementation Specification

### Phase 1 — Shared Customer-Facing Payment Recipient Component
- **Create `resources/views/components/myres/payment-recipient-card.blade.php`:**
  - Props:
    - `account` (`?array` from `Business::paymentAccountFor()`)
    - `method` (`PaymentMethod`)
    - `businessName` (`?string = null`)
    - `qrUrl` (`?string = null`)
    - `compact` (`bool = false`) — compact layout for checkout sidebars/modals; spacious layout for Digital Booking Pass
  - Rendering rules:
    - Renders only when `$account` has at least one of `account_name`, `account_number`, `bank_name`, or `$qrUrl` is non-empty.
    - Header line: **`Send {{ $account['channel_label'] }} Payment To`** (using `channel_label`, e.g., `GCash`, `Maya`, `GoTyme`, `MariBank`, `Bank Transfer (BDO)`).
    - Explicit labeled rows (using semantic `myres-*` tokens for Light/Dark & all 6 theme presets):
      - **Bank** (only when `$account['bank_name']` is present): `{{ $account['bank_name'] }}`
      - **Registered Account Name** (when `$account['account_name']` is present): `{{ $account['account_name'] }}` — clearly styled in bold `text-myres-ink` so customers immediately see the exact registered holder name even when it differs from `$businessName`.
      - **{{ $method->usesBankAccountNumber() ? 'Account / Mobile #' : 'Mobile #' }}** (when `$account['account_number']` is present): monospace `tabular-nums` number + accessible `Copy` button (`data-copy-text="{{ $account['account_number'] }}"`, `data-copy-message="Account number copied!"`, `min-h-10`/`min-h-11` touch target).
      - **Optional QR Image** (when `$qrUrl` is passed — used on `DigitalBookingPass`): responsive QR container + `"Scan this {{ $method->shortLabel() }} QR directly in your app"` caption.
    - Reassurance micro-copy (when `$account['account_name']` is present and differs case-insensitively from `$businessName`):
      - *"Registered account holder for {{ $businessName }}. Verify this name in your {{ $method->shortLabel() }} app before sending."*

### Phase 2 — Owner Settings Form Redesign & Normalization Fix
- **`app/Livewire/Owner/OwnerSettings.php`:**
  1. **Fix `loadFromBusiness()` normalization bug (line 996):**
     - Change `$methodCase === PaymentMethod::BankTransfer` to `$methodCase->usesBankAccountNumber()` so `GoTyme`, `MariBank`, and `BankTransfer` strip non-digits only and never pass through `PhoneNormalizer::normalize()`.
  2. **Always validate & persist typed per-channel fields for enabled channels in `saveSettings()`:**
     - In `paymentAccounts.*.account_number` validation closure (lines 197–228): remove the `if (! $this->useSeparatePaymentAccounts && $methodKey !== PaymentMethod::BankTransfer->value) return;` early bypass so any non-empty account number typed into an enabled channel is always validated (`8–20` digits for `usesBankAccountNumber()`, strict 11-digit `09XXXXXXXXX` for GCash/Maya).
     - In `saveSettings()` persistence loop (line 294): always read `$this->paymentAccounts[$methodCase->value] ?? []` for every enabled `$methodCase` (do not discard inputs when `$useSeparatePaymentAccounts` is `false`).
     - Recompute `$this->useSeparatePaymentAccounts` after saving (`true` if any non-bank enabled channel saved a non-empty `account_name` or `account_number`, else `false`).
     - When `payment_accounts` entries are cleared back to empty strings, strip `null` keys cleanly via `array_filter()` while preserving any stored `qr_path` for that channel.
     - Add non-secret `accepted_payment_methods` count/list to the `business.settings_updated` audit log `newValues` for traceability.
  3. **Pass per-channel resolved preview / missing-name diagnostics to the view (in `render()`):**
     - Compute which enabled channels currently lack a resolved `account_name` (neither per-channel nor shared default) so Blade can show a clear amber warning badge without blocking save.
- **`resources/views/livewire/owner/owner-settings.blade.php`:**
  1. **Clarify shared default labels & helper text (lines 213–237):**
     - Rename `"Default Account Name (Shared)"` → **`Default Registered Account Name (Shared)`** with helper: *"Exact account holder name registered on your e-wallet/bank (e.g. Juan Dela Cruz — may differ from your store name)."*
     - Rename `"Default Mobile # (Shared)"` → **`Default Mobile # (GCash / Maya Shared)`** with helper: *"Optional fallback when multiple channels share the same 09XX number."*
  2. **Replace the hidden toggle section with always-visible Per-Channel Cards (lines 251–363):**
     - For every checked channel in `$acceptedPaymentMethods`, render ONE unified card combining:
       - Channel title + status badge (`Configured` / `Add Registered Name` amber badge / `Incomplete — add account # or QR` warning for Bank Transfer).
       - **Bank Name** (for `BankTransfer`, e.g., `BDO, BPI, UnionBank`).
       - **Registered Account Name** text input (`wire:model="paymentAccounts.{{ $m->value }}.account_name"`), placeholder showing either `"Inherits default: {$gcashAccountName}"` or `"e.g. Juan Dela Cruz (as registered on {$m->shortLabel()})"`.
       - **{{ $usesBankDigits ? 'Account / Mobile #' : 'Mobile #' }}** input (`wire:model="paymentAccounts.{{ $m->value }}.account_number"`), with `data-ph-mobile` ONLY on `GCash`/`Maya` and `data-max-digits="20"` on `GoTyme`/`MariBank`/`BankTransfer`.
       - **Optional QR Image Upload** (merged neatly into the same channel card instead of a separate disconnected grid below, keeping view/remove QR links intact).
     - Add a compact live preview note at the bottom of each card (or helper text) showing what customers will see when a field is left blank (`Inherits default` vs. custom value).

### Phase 3 — Public Checkout & Digital Booking Pass Alignment
- **`app/Livewire/Public/BusinessSlotBooking.php` & `resources/views/livewire/public/business-slot-booking.blade.php`:**
  1. In `mount()` (line 150): initialize `$this->paymentMethod` from `$this->business->configuredPublicPaymentMethods()` (falling back to `$this->business->publicPaymentMethods()` only if empty) so the selected radio button always matches `$activeMethodEnum` on first load.
  2. Pass `'activePaymentMethod' => $activeMethodEnum` to the view in `render()`.
  3. Replace inline payment boxes in:
     - **Hourly Desktop Checkout Rail** (lines 1215–1240)
     - **Mobile Booking Bottom Sheet** (lines 1671–1696)
     with `<x-myres.payment-recipient-card :account="$selectedPaymentAccount" :method="$activePaymentMethod" :business-name="$business->name" :compact="true" />`.
  4. **Add the missing recipient card to the Stay / Lodging Checkout Rail** (lines 1504–1516), right below the `Direct Payment Channel` radio buttons, using the exact same `<x-myres.payment-recipient-card />` component.
- **`app/Livewire/Public/DigitalBookingPass.php` & `resources/views/livewire/public/digital-booking-pass.blade.php`:**
  1. In `DigitalBookingPass::render()` (line 467): resolve `$publicMethods` from `$business?->configuredPublicPaymentMethods() ?: ($business?->publicPaymentMethods() ?: PaymentMethod::publicOnlineCases())`, ensuring `$this->booking->payment_method` (if online) is always included so an existing booking's chosen channel never disappears.
  2. In `digital-booking-pass.blade.php` (lines 160–205):
     - Clarify the outer heading from `"Direct Payment to {{ $booking->business?->name }}"` to **`{{ $booking->hasConsumableCredit() ? 'Consumable Deposit — ' : 'Direct Payment — ' }}{{ $booking->business?->name }}`** so the store name is clearly the venue context rather than the e-wallet recipient name.
     - Render `<x-myres.payment-recipient-card :account="$activePaymentAccount" :method="$activePaymentMethod" :business-name="$booking->business?->name" :qr-url="$activePaymentQrUrl" />` inside the pending payment panel (still strictly gated behind `$booking->status === BookingStatus::PendingVerification && ! $isHoldExpiredNow`).
- **`app/Livewire/Public/GroupSessionBoard.php` & `resources/views/livewire/public/group-session-board.blade.php`:**
  1. In `GroupSessionBoard::render()`: when `$this->session->supportsOnlinePayment()` and `$this->paymentChoice !== PaymentMethod::OnSite->value`, resolve `$selectedOnlineMethod = PaymentMethod::tryFrom($this->paymentChoice)` (verifying it is in `$onlinePaymentMethods`) and pass `selectedPaymentMethod` + `selectedPaymentAccount` to the view.
  2. In `group-session-board.blade.php` (lines 384–405): when `$selectedPaymentMethod && $selectedPaymentAccount`, render `<x-myres.payment-recipient-card :account="$selectedPaymentAccount" :method="$selectedPaymentMethod" :business-name="$business?->name" :compact="true" />` right below the payment radio buttons inside the Join modal.

---

## 5. Edge Cases & Risk Analysis (Preventing New Issues)

| Edge Case / Risk | Potential Failure Mode | Mitigation Built Into Plan |
| :--- | :--- | :--- |
| **Live businesses with no `account_name` set yet** | Storefront gets blocked as "Payment setup in progress" | Keep `Business::isPaymentMethodConfigured()` backward-compatible; show non-blocking amber prompt in `/owner/settings`. |
| **GoTyme / MariBank numbers starting with `9` (10 digits) or `639` (12 digits)** | `PhoneNormalizer::normalize()` corrupts bank account numbers on settings reload | Switch `OwnerSettings::loadFromBusiness()` to check `$methodCase->usesBankAccountNumber()` and preserve raw digits. |
| **Existing test `assertSet('useSeparatePaymentAccounts', false)`** | Removing or changing default of `useSeparatePaymentAccounts` breaks `PaymentVerificationAndHistoryTest` | Keep the property initialized from `$hasNonBankOverride` and synced on save while always rendering & persisting per-channel cards. |
| **Owner clears a per-channel override but keeps uploaded QR** | Clearing text inputs accidentally deletes `qr_path` in `payment_accounts` JSON | Keep `qr_path` merged into `$entryData` independently of `account_name` / `account_number` in `saveSettings()`. |
| **Owner enters a non-PH mobile or invalid digits into GCash/Maya vs. GoTyme/MariBank** | Validation either blocks valid 12-digit GoTyme/MariBank accounts or allows garbage into GCash | Enforce `PhoneNormalizer::isValid()` (`09XXXXXXXXX`) on GCash/Maya and `/^\d{8,20}$/` on `usesBankAccountNumber()` channels both client-side (`data-ph-mobile` vs `data-max-digits="20"`) and server-side. |
| **Owner checks Bank Transfer without Bank Name or Account #** | Channel appears checked in Settings, then silently disappears from public checkout | Display an explicit inline warning badge on the Bank Transfer card when Bank Name or Account # (and QR) is missing. |
| **Expired hold visited directly on `/bookings/{code}`** | Leaking owner account name/number after hold expiration | Keep `<x-myres.payment-recipient-card />` strictly inside `@if ($booking->status === BookingStatus::PendingVerification && ! $isHoldExpiredNow)`. |
| **Stay mode or Open Play with `₱0` / Pay at Court** | Showing e-wallet transfer details when payment is free or on-site | Gate card rendering on `! ($staySelectedSummary['is_free'] ?? false)` and `$paymentChoice !== 'on_site'`. |
| **Account name equals store name vs. differs from store name** | Confusing or redundant reassurance note | Only show the *"Registered account holder for [Store Name]"* clarification sub-note when `mb_strtolower(trim($account['account_name'])) !== mb_strtolower(trim($businessName))`. |
| **Copy button inside Livewire re-rendered sections (switching payment radios)** | Event listener fails after `wire:model.live` DOM morph | Confirm `myres-ui.js` uses delegated `document.addEventListener('click', ...)` on `[data-copy-text]` (works seamlessly across Livewire DOM updates). |

---

## 6. Verification Strategy

### Automated Feature Tests (New & Extended)
Extend `tests/Feature/PaymentVerificationAndHistoryTest.php` and `tests/Feature/Phase2UpgradesTest.php`:
1. **Direct per-channel save without toggling `useSeparatePaymentAccounts`:** Owner sets distinct registered account names & numbers for GCash, Maya, GoTyme, MariBank, and Bank Transfer directly in `OwnerSettings` without setting `useSeparatePaymentAccounts = true`; verify all channels persist cleanly, render properly, and `useSeparatePaymentAccounts` syncs to `true`.
2. **GoTyme / MariBank normalization regression test:** Save a 10-digit GoTyme number starting with `9` (e.g., `9123456789`) and a 12-digit MariBank number starting with `639` (e.g., `639123456789`), remount `OwnerSettings`, and assert the exact numbers reload unmodified (no leading `0` prepended, no `63` stripped).
3. **Clearing a per-channel override preserves QR & falls back to shared default:** Upload a GoTyme QR + custom name, then clear the custom name and save; verify QR remains active and `account_name` falls back to `gcash_account_name`.
4. **Stay / Lodging checkout displays Registered Account Name & Account #:** Mount `BusinessSlotBooking` for a `per_day` lodging business, switch between GCash and GoTyme, and assert both **Registered Account Name** and **Account / Mobile #** appear in the Stay checkout rail.
5. **Open Play join modal displays Registered Account Name & Account # for online channels and hides them for `Pay at Court`:** Mount `GroupSessionBoard`, open join modal, select GCash / GoTyme and assert registered account name & number render; switch to `on_site` and assert they disappear.
6. **Digital Booking Pass clearly labels Registered Account Name separately from store name:** Assert `Registered Account Name` and the actual registered holder name appear cleanly for `PendingVerification` holds, and remain completely hidden on expired holds.
7. **Authorization & Tenant Isolation:** Verify `business_staff` receives `403` on `/owner/settings`, and updating one business's payment accounts never affects another business.

### Manual & Browser Checks
- Verify `/owner/settings` on desktop & mobile viewports (Light & Dark modes): checking/unchecking GCash, Maya, GoTyme, MariBank, Bank Transfer immediately reveals/hides each channel card with Registered Account Name, Account/Mobile #, and QR upload.
- Verify Copy Number button works after switching payment channels on `/b/{slug}` (Hourly + Stay + Mobile sheet), `/sessions/{slug}` modal, and `/bookings/{code}`.

### Mandatory Completion Gate
```bash
php artisan test
vendor/bin/pint
npm run build
```
