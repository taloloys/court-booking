# CLAUDE.md

@AGENTS.md
@DEV_PLAN.md

`AGENTS.md` is the single source of truth for **myreservation.space** (Multi-Industry B2B2C Reservation SaaS, internal prefix: `myres`): scope, business rules, B2B subscription cutoff rules, direct-to-owner payment verification, data model, waitlist & group-session queuing rules, and architecture. `DEV_PLAN.md` tracks the phase-by-phase implementation checklist. Everything below adds working guardrails. If the files ever disagree, `AGENTS.md` wins.

---

## How to Work in This Repo

1. Before writing code, restate the task in one or two lines and name the exact files you will touch.
2. Keep changes small and incremental: one feature, service, or component per step, paired with tests.
3. After editing PHP code, always run `php artisan test` and `vendor/bin/pint`, and report the actual terminal result.
4. Prefer project skills in `.agents/skills/` (`laravel-best-practices`, `livewire-development`, `tailwindcss-development`, `testing-best-practices`, `security-audit`, `systematic-debugging`). Never use Bootstrap, React, or Vue skills.
5. When a priority task in `DEV_PLAN.md` is completed, move it to `Completed (Done)`, shift the remaining priorities up, and promote the next uncompleted backlog task into the last priority slot.

---

## Non-Negotiable Guardrails

* **Direct-to-owner payments only (no gateway splitting):** Customers pay directly to the business owner's GCash QR, Maya QR, or on-site. Never add payment gateway splitting, escrow ledgers, or per-booking commission calculators. Business monetization is strictly the flat ₱700/month SaaS subscription.
* **Never allow double-booking:** Every slot booking, temporary payment hold, queue promotion, and walk-in block must go through `SlotBookingService` / `WalkInBlockerService` inside `DB::transaction()` with `lockForUpdate()` and the unique `booking_slots.active_lock_key` constraint.
* **Enforce subscription cutoffs & anti-hoarding limits:** `/owner/*` operational routes must pass `EnsureBusinessSubscriptionActive`. Bookings enforce `$business->max_daily_hours_per_customer` per normalized phone number per day, block duplicate payment reference numbers per business, and release expired `pending_verification` holds.
* **Never leak cross-business data:** Every `business_owner` Livewire component and action must scope queries to `auth()->user()->business_id` and authorize server-side via `EnsureOwnerHasBusinessAccess::assertCanAccessBusiness()`.
* **Never edit deployed migrations, commit `.env`, or hardcode initial passwords.**
* **Do not expand scope** unless explicitly asked.

---

## Asking vs. Proceeding

Ask a clarifying question only when a wrong assumption would break a Business Rule in `AGENTS.md`, affect queue ordering/payment-hold behavior, or compromise slot concurrency. For minor UI/UX details, state your assumption in one line and proceed.
