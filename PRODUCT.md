# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Public Customers (No Login Required):** Players and local guests in the Philippines looking to check real-time availability by date and time window and book a slot without creating an account or messaging venue staff on Facebook/Viber. They use their name, Philippine mobile number, and an unguessable booking code to access their Digital QR Booking Pass, submit direct GCash/Maya proof when required, join per-slot waitlists, join capped group/Open Play sessions, or self-cancel.
- **Business Owners (`business_owner`):** Owners and reception staff of local slot- or space-based venues (pickleball and sports courts first, expanding to salons & spas, clinics & wellness centers, creative studios, coffee shops & study hubs, pension houses, rentals, and event spaces). They operate on mobile and desktop inside a strictly tenant-isolated portal to view today's agenda, approve/reject pending QR payment holds, trigger 1-tap walk-in blocks, scan QR passes for check-in, manually promote the next waitlisted customer, manage Open Play / group sessions, and configure rates, hours, terminology, and direct payment details.
- **Super Admins (`super_admin`):** Platform operators who onboard partner businesses, configure initial bookable units and owners, monitor global bookings and immutable audit logs, and manage flat monthly SaaS subscriptions (recording ₱700/+30-day renewals, manual suspension, and reactivation).

## Product Purpose

**myreservation.space** (internal platform codename: **RALLY**) replaces slow Facebook Messenger/Viber booking threads, paper notebooks, and double-bookings with a live 24/7 multi-industry reservation, waitlist queuing, group-session, and direct-to-owner payment verification platform.

Success means:
- Customers find an open slot and leave with a scannable QR Booking Pass in seconds without signing up.
- Venue owners fill idle and cancelled slots, prevent double-bookings across online and walk-in traffic, and keep 100% of every booking with zero gateway commission.

## Positioning

- **0% per-booking commission, flat ₱700/month SaaS** with a **30-day free trial** and no lock-in contracts.
- **Direct-to-owner payments (zero gateway splitting):** Customers pay directly to the business owner's GCash QR, Maya QR, or front desk. The platform never holds or splits customer funds; owners toggle between Instant Auto-Confirm and Manual QR Proof Verification with time-boxed slot holds and duplicate payment reference blocking.
- **Zero-friction guest access:** No customer accounts, passwords, or app downloads — a mobile number and unguessable QR Booking Pass handle proof upload, live waitlist tracking, reception check-in, and self-cancellation.

## Operating Context

- **Market & Timezone:** Local Philippine venues operating in `Asia/Manila` (GMT+8), currency in Philippine Peso (`₱`).
- **On-site realities:** Receptionists and owners frequently operate from a phone or counter desk between physical walk-ins; customers commonly arrive with a phone screenshot or live browser tab of their QR pass and pay via GCash, Maya, or cash on-site.
- **Owner onboarding & billing:** Direct human onboarding and flat monthly subscription renewals via GCash, GoTyme, or MariBank (current direct contact: Jude Alexes M. Ramas, `09224689057`).
- **Live operations cadence:** Public slot matrices, Open Play boards, and owner agendas auto-sync via live polling (`8s`–`10s`); daily scheduled checks suspend expired trials/subscriptions while preserving historical data.

## Capabilities and Constraints

- **Zero double-booking invariant:** Slot reservations, payment hold releases, queue promotions, and walk-in blocks are atomically locked at the database level so online and walk-in bookings cannot collide.
- **Anti-hoarding & anti-ghosting rules:** Per-business daily hour/slot caps across normalized PH mobile numbers; configurable unpaid QR hold windows (default 15 minutes) that automatically release expired holds; per-business unique payment reference enforcement to block reused receipts.
- **Waitlist & walk-in control:** Full slots accept sequential per-slot waitlist entries; owners manually promote the next waitlisted customer (`Promote Next in Queue`) and lock physical walk-ins in one tap.
- **Flexible venue terminology:** Each business configures its own `unit_label` (e.g., Court, Chair, Room, Studio, Table) and `session_label` (e.g., Open Play, Walk-In Queue, Group Session).
- **Strict multi-tenant isolation & subscription cutoff:** Business owners only access their assigned business. Expired trials/subscriptions or manual suspensions redirect `/owner/*` to `/owner/billing-locked` and pause new public bookings on `/b/{slug}` while keeping existing passes accessible.
- **Single-page public discovery:** `/` serves live directory search, embedded Booking Pass lookup (`#booking-pass`), multi-industry overview, and the For Business Owners pitch + interactive Empty Slot Revenue Calculator (`#for-business-owners`); `/for-business` and `/pass` 301-redirect to those sections.

## Brand Commitments

- **Public Brand Name:** `myreservation.space` (`RALLY` is strictly the internal/codebase codename and must not replace `myreservation.space` as the customer-facing brand name).
- **Attribution:** Footer attribution to **KA-FE Electronics Software Systems** (`https://kafeelectronics.store`).
- **Tone & Voice:** Direct, practical, trustworthy, industry-agnostic, and free of hype or inflated claims. Controls name their exact action; pricing and rules are stated plainly (`30 days free`, `₱700/mo flat`, `0% commission`, `No signup needed`).
- **Binding Theme Authority:** Existing color palette rationale lives in `docs/rally_color_theme_rationale.md` (Midnight Slate `#111827` and Royal Indigo `#4338CA` with Cool Porcelain `#F6F7F9` canvas and semantic booking-status colors).

## Evidence on Hand

- **Seeded pilot venues (`database/seeders/PilotSeeder.php`):** Ormoc Pickleball Hub (including Friday Night Open Play Stack), Atelier Glow Salon & Spa, ClearView Dental & Wellness, and Pulse Sound & Photo Studio.
- **Verified product figures:** ₱700/month flat subscription, 30-day free trial, 0% booking commission, 15-minute default QR hold window, 2-slot default daily customer cap, interactive Empty Slot Revenue Calculator presets (`Pickleball Court`, `Study Table`, `Salon / Clinic`, `Pension Room`).
- **Absences — do not fabricate:** No customer testimonials, venue count milestones beyond live database counts, third-party press logos, or venue photography assets are currently on hand. Never invent testimonials, reviews, or unverified metrics.

## Product Principles

1. **Instant Guest Utility:** Public customers must be able to check live availability, reserve, and retrieve their QR Booking Pass without creating an account.
2. **Owner Operational Speed:** Every owner workflow (approving a payment proof, blocking a walk-in, scanning a QR pass, promoting the waitlist) must work cleanly one-handed on mobile at the reception desk.
3. **Zero-Ambiguity Slot Integrity:** Slot states (available, selected, waitlisted/pending QR hold, checked in, walk-in blocked, cancelled/expired) and business rules must stay consistent across UI, backend, and database.
4. **Industry-Agnostic by Default:** Lead with pickleball court depth while keeping copy, labels, and layouts naturally native for clinics, salons, studios, study hubs, pension houses, and event spaces.
5. **Transparent, Zero-Commission B2B Value:** Present pricing, direct-payment ownership, and break-even math plainly rather than hiding behind sales funnels.

## Accessibility & Inclusion

- **Contrast:** Body and placeholder text at least 4.5:1; large text at least 3:1; primary accent buttons always pair Royal Indigo (`#4338CA`) with white (`#FFFFFF`) text; dark surfaces use high-contrast Periwinkle (`#A5B4FC`) for accent text/icons.
- **Touch & Keyboard:** Minimum `44×44px` touch targets on all interactive buttons, pills, and slot cells; visible keyboard focus rings; full keyboard navigation for dialogs, drawers, and tabs.
- **Never color alone:** Every slot state, queue position, and subscription status pairs color with explicit text labels.
- **Motion safety:** Honor `prefers-reduced-motion: reduce` across page entrances, scroll reveals, overlays, smooth scrolling, and interactive numeric transitions while preserving clear state feedback.
