# SafariDrop — what we need to achieve

The business objective, the MVP scope, decisions taken, current status, and what
remains. Companion docs: `../SAFARIDROP-SETUP.md` (setup, branding, feature mapping,
customer access, performance), `../README.md` (quickstart).

## 1. Main objective

Build a system that lets customers **book parcel deliveries online** while giving the
internal SafariDrop team the ability to **manage bookings, parcels, dispatches,
payments and deliveries from one central dashboard**.

SafariDrop is a parcel delivery & logistics service based in Dar es Salaam, Tanzania
(region marketed as "mikoani" / upcountry shipping):

- Phone / WhatsApp: **+255 770 812 032**
- Hours: Monday–Saturday, 9:00 AM – 9:00 PM
- Instagram: [@safaridroptz](https://www.instagram.com/safaridroptz/)
- Address on file: "84, Dar es Salaam 14115" — **street name still to confirm**
- Real-world services today: same-day deliveries within Dar es Salaam, pickups,
  and regional/upcountry cargo for individuals and businesses
- Capacity at MVP: ~100 deliveries/day, must scale beyond that

Brand: signal red `#D61F26`, white `#FFFFFF`, jet black `#141414`, kraft tan
`#C69C6D` (tan reserved as accent). Working company display name: **SafariDrop**.
Logo files: to be supplied later (Admin → Branding upload).

## 2. Core MVP requirements (the original brief)

### A. Customer booking (website)
- [ ] Customers book deliveries through a website
- [ ] Sender and recipient details
- [ ] Origin and destination selection
- [ ] Parcel type, description and weight
- [ ] Estimated delivery charge shown before submission
- [ ] Unique booking reference after submission

### B. Staff booking
- [x] Console supports staff-created bookings for customers who call/visit
- [ ] Staff access to all bookings (roles/permissions to finalize)

### C. Pricing engine
- [x] Charges calculated from **route × weight** (corridor base fee + per-kg × weight,
      1 kg minimum; configured via `scripts/safaridrop/setup-parcel-flow.php`)
- [ ] Parcel-**type** price differentiation (types are collected on the booking;
      the placeholder formula currently prices by weight only — add type
      multipliers when the real tariff is supplied)
- [x] Rules configurable from the admin dashboard — **never hardcoded**
      (ServiceRates are DB rows, algorithm + base fee editable in Admin)
- [ ] **PLACEHOLDER PRICES** are seeded (base TZS 2,000–3,000, per-kg TZS 1,200–1,800
      by route) solely so quotes compute end-to-end. The business price table
      (TZS per route/weight) is **not yet provided** — replace before customer use

### D. Booking management
- [ ] View all incoming bookings; approve or reject; edit details
- [ ] Confirm parcel receipt
- [ ] Unique parcel tracking references generated automatically

### E. Parcel management & tracking
Unique tracking number per parcel (built-in, with QR/barcode). Status lifecycle —
industry-standard scan-event flow configured 2026-12-10 (supersedes the original
wording; same business meaning, standard carrier events):
`booked` Booking received → `received` Received at drop-off (accept) →
`sorted` Ready for dispatch → `dispatched` Dispatched →
`in_transit` In transit → `arrived` Arrived at destination →
`out_for_delivery` Out for delivery → `delivered` Delivered;
exceptions: `cancelled` (incl. reject from `booked`), `delivery_failed`, `returned`.
- [x] Custom Order Config "Parcel Delivery" configured with the flow above
      (strict transitions; approve = `booked→received`, reject = `booked→cancelled`)
- [x] Customers track parcels by reference number (public page:
      `/~/track-order?order=<number>`, SafariDrop-branded accent/contacts,
      powered-by off). Note: the coarse customer "stage" mapping in the prebuilt
      API image only recognises legacy codes — patched in
      `packages/fleetops/server/src/Support/TrackingPage/TrackingView.php`,
      effective once a custom API image is built (see SAFARIDROP-SETUP.md)

### F. Dispatch management
- [ ] Group parcels by destination; organize dispatches
- [ ] Record departure dates; assign vehicle/transport references
- [ ] Parcels update once dispatched (built-in manifests/orchestration support this)

### G. Basic financial management
- [ ] Record delivery charges; track paid vs unpaid; record payment methods
- [ ] Basic delivery and revenue reports (Ledger extension kept for this)

## 3. Routes & operations

- **Phase 1 (domestic):** Dar es Salaam–Dodoma; Dar es Salaam–Moshi–Arusha;
  other inter-region routes added as the business expands
- **Phase 2 (international):** China–Dar es Salaam; India–Dar es Salaam
- Collection: **drop-off only for the MVP** (pickups/same-day remain a Phase-2
  decision even though the business offers them today — confirm before Phase 2)

Places to seed (coordinates known): Dar es Salaam (−6.7924, 39.2833),
Dodoma (−6.1731, 35.7419), Moshi (−3.3350, 37.3402), Arusha (−3.3869, 36.6830).

## 4. Decisions taken

- **Base system:** Fleetbase (self-hosted fork lineage), customized — not built from scratch
- **Use:** internal operations only (no reselling/hosting the software to others)
- **Brand:** fully SafariDrop — app name, red/black palette, light default theme,
  Fleetbase attribution disabled, blog/marketplace/AI/dev/storefront/valhalla/vroom
  console engines stripped (see `SAFARIDROP-SETUP.md`)
- **Customer-facing booking:** branded React frontend calling the Fleetbase API
  (server-side API key) — still to build; Customer Portal + public tracking page
  serve account customers/guests until then
- **License:** codebase is Fleetbase-derived under AGPL-3.0; internal use is fine.
  Offering it as a hosted service to third parties would require open-sourcing
  modifications or a commercial Fleetbase license

## 5. Status checklist

Done:
- [x] Fork created, cloned locally, Docker install completed and verified
      (console :4200 / API :8000 responding)
- [x] Onboarding completed (organization "safari drop", first admin)
- [x] SafariDrop branding: app name, palette (`sky`+`blue` ramps → signal red,
      neutrals → jet black), light theme, attribution off, blog/GitHub widgets
      replaced with a SafariDrop dashboard widget
- [x] Console stripped to FleetOps + IAM + Ledger + Customer Portal engines;
      production build (vendor.js 14.5 MB → 7.1 MB, vendor.css 11.1 MB → 750 KB)
- [x] Flattened into this mono-repo (`tacheraSasi/safaridrop`); old fork deleted

Next (in order):
- [x] Create Places for Dar (drop-off + city), Dodoma, Moshi, Arusha (`setup-parcel-flow.php`)
- [x] Corridor ServiceAreas + placeholder ServiceRates (Dar–Dodoma, Dar–Moshi,
      Dar–Moshi–Arusha) — Dar→Moshi currently matches two corridor rates and the
      quote endpoint returns both options; cheapest-selection picks Moshi
- [x] Custom "Parcel Delivery" Order Config with the industry-standard flow (Section 2E)
- [x] End-to-end test passed (`scripts/safaridrop/test-booking-flow.php`):
      booking created with tracking number, walked booked→…→delivered with tracking
      events syncing each step; HTTP preliminary quote returned TZS 8,000
      (5 kg Dar→Dodoma: 2,000 base + 5 × 1,200); public tracking lookup branded
- [ ] Confirm full drop-off street address in Dar es Salaam (seeded as given)
- [ ] Supply real TZS price table → replace placeholder rates in Admin
      (also decide parcel-type multipliers)
- [ ] Console click-through of the new flow (approve/reject buttons, dispatch
      grouping into a manifest, record a payment → paid/unpaid views)
- [ ] Build branded public React booking + tracking website (anonymous customers)
- [ ] Upload logo/icon in Admin → Branding; set real MAIL_FROM_ADDRESS with domain/SMTP
- [ ] Build a custom API image from `docker/Dockerfile` so backend patches
      (tracking stage mapping) and eventual backend stripping take effect
- [ ] Phase 2 candidates: international routes, pickups/same-day flow, SMS/WhatsApp/
      email notifications, richer Ledger reports, driver/Navigator app if drivers are introduced

Blockers needing business input: **real price table (TZS)**, **full drop-off address**,
**logo files**, **mail domain/SMTP**.

## 6. Provenance (for future upstream syncs)

Vendored from `fleetbase/fleetbase` v0.9.5 (merge commit `0f2a585`) with submodules
pinned at these commits (formerly `.gitmodules`, now plain directories):

| Package | Commit | Version |
|---|---|---|
| ai | ed48e0c | 0.1.0 |
| core-api | fcbf81b | 2.0.7 |
| customer-portal | 13d0e94 | 0.1.0 |
| dev-engine | 461abda | 0.2.18 |
| ember-core | 0e1944f | 0.4.3 |
| ember-ui | ae839f8 | 0.4.7 |
| fleetbase-extensions-indexer | db26b8a | 0.0.5 |
| fleetops | a672cd1 | 0.7.5 |
| fleetops-data | 30ac97c | 0.2.6 |
| iam-engine | caf12a1 | 0.1.13 |
| ledger | 159c6df | 0.1.1 |
| pallet | d1b07c8 | 0.1.0 |
| registry-bridge | 86db1f7 | 0.5.0 |
| storefront | 1b6c0b0 | 0.5.1 |

Upstream's original README is preserved at `docs/fleetbase-upstream-README.md`.
Syncing upstream updates is now manual: compare with a fresh clone of
`fleetbase/fleetbase` and re-apply the SafariDrop changes documented in
`SAFARIDROP-SETUP.md` (branding configs, brand Dockerfile, stripped engines, widgets).
