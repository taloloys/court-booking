# myreservation.space — Multi-Industry Color Theme Rationale (Midnight Slate & Royal Indigo)

## 1. Brand Direction

**Brand concept:** myreservation.space (internal prefix: `myres`) — Multi-Industry B2B2C Reservation, Queue & Direct-QR Platform  
**Brand personality:** Modern, trustworthy, crisp, and industry-agnostic  
**Design direction:** Universal SaaS elegance that feels equally native for **clinics & wellness centers**, **salons & spas**, **creative studios**, **event spaces**, **rentals**, and **sports courts**.

The palette pairs **Midnight Slate** (`#111827`) as the dark structural foundation with **Royal Indigo** (`#4338CA`) for primary actions and selected slots, resting on a clean **Cool Porcelain** (`#F6F7F9`) canvas with **Pure White** (`#FFFFFF`) cards.

---

## 2. Selected Color Palette

| Color | Hex Code | Tailwind Token | Role & Contrast |
| :--- | :--- | :--- | :--- |
| **Midnight Slate** | `#111827` (Deep `#0B0F19`) | `myres-ink` / `myres-ink-deep` | Navbar, dark hero, footer, headings, QR foreground |
| **Royal Indigo** | `#4338CA` (Hover `#3730A3`) | `myres-accent` / `myres-accent-hover` | Primary CTAs & selected slots — **always pair with `#FFFFFF` text (8.6:1 AAA)** |
| **Soft Indigo Tint** | `#EEF2FF` | `myres-accent-soft` | Subtle active highlights, badges, selected summary chips |
| **Periwinkle Highlight** | `#A5B4FC` | `myres-accent-light` | High-contrast accent text & icons on dark `myres-ink` surfaces (9.3:1 AAA) |
| **Cool Porcelain** | `#F6F7F9` | `myres-canvas` | Main page background behind cards |
| **Pure White** | `#FFFFFF` | `myres-surface` | Cards, booking matrices, drawers, modals, dashboard panels |
| **Graphite** | `#1F2937` (Muted `#5B6472`) | `myres-charcoal` / `myres-muted` | Body copy, form labels, secondary metadata |

---

## 3. Semantic Booking Matrix States (Zero Brand Collision)

Because the primary brand accent is **Royal Indigo (`#4338CA`)**, every booking status remains visually unmistakable without colliding with the CTA or selected slot color:

| Slot / Booking Status | Background | Text / Border | Token Pair |
| :--- | :--- | :--- | :--- |
| **Available** | `#ECFDF5` | `#047857` / `#059669` | `slot-available-bg`, `slot-available-fg`, `slot-available-border` |
| **Your Pick (Selected)** | `#4338CA` | `#FFFFFF` / `#3730A3` | `myres-accent`, `white`, `myres-accent-hover` |
| **Booked · Join Queue / Pending QR Hold** | `#FEF3C7` | `#92400E` / `#D97706` | `slot-waitlist-bg`, `slot-waitlist-fg`, `slot-waitlist-border` |
| **Checked In (Verified)** | `#EFF6FF` | `#1D4ED8` | `slot-checked-bg`, `slot-checked-fg` |
| **Walk-In Blocked** | `#F1F5F9` | `#475569` | `slot-blocked-bg`, `slot-blocked-fg` |
| **Cancelled / No-Show / Expired / Suspended** | `#FEE2E2` | `#B91C1C` | `slot-danger-bg`, `slot-danger-fg` |

---

## 4. Accessibility & Usage Rules

- **Primary Accent (`#4338CA`):** Always pair with pure white text (`#FFFFFF`, 8.6:1 contrast). Never place dark `#111827` text on `#4338CA`.
- **Dark Surface Highlights:** On `#111827` / `#0B0F19` backgrounds, use **Periwinkle Highlight (`#A5B4FC`)** for accent headlines, dots, and icons (9.3:1 contrast) rather than dark indigo.
- **Never color alone:** Every slot cell, queue badge, and subscription pill pairs color with an explicit text label and maintains `>= 44×44px` minimum mobile touch targets.
