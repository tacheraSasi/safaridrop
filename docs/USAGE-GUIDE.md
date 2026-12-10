# SafariDrop Operator's Guide

**For the person who will run SafariDrop day to day.** No technical background assumed.
If you can use a web browser and WhatsApp, you can run this system.

This guide covers everything: setting the system up on a computer, logging in,
taking bookings, receiving parcels, dispatching them to Dodoma / Moshi / Arusha,
recording payments, letting customers track their parcels, changing prices,
and what to do when something goes wrong.

> **Read first — 3 warnings**
> 1. **Prices are placeholders.** The money amounts currently in the system are
>    test values so the calculation works. **Do not quote them to real customers**
>    until the owner replaces them with the real SafariDrop tariff (Section 9).
> 2. **Never share or commit secret files** (`.env`, `docker-compose.override.yml`).
>    They contain database passwords. They are already excluded from git — keep it that way.
> 3. **This guide assumes the system already runs** on an office computer. Section 3
>    covers installing it from scratch on a new computer.

---

## Table of contents

1. [What this system is](#1-what-this-system-is)
2. [Words used in this guide](#2-words-used-in-this-guide)
3. [Initial setup (new computer / reinstall)](#3-initial-setup-new-computer--reinstall)
4. [Logging in the first time](#4-logging-in-the-first-time)
5. [The SafariDrop day at a glance](#5-the-safaridrop-day-at-a-glance)
6. [Taking a booking (customer at the counter / on WhatsApp)](#6-taking-a-booking-customer-at-the-counter--on-whatsapp)
7. [Receiving the parcel (drop-off)](#7-receiving-the-parcel-drop-off)
8. [Sorting, dispatching, and the journey upcountry](#8-sorting-dispatching-and-the-journey-upcountry)
9. [Prices: how they work and how to change them](#9-prices-how-they-work-and-how-to-change-them)
10. [Delivered: hand-over and proof](#10-delivered-hand-over-and-proof)
11. [When things go wrong with a parcel](#11-when-things-go-wrong-with-a-parcel)
12. [Letting customers track their parcel](#12-letting-customers-track-their-parcel)
13. [Payments and money](#13-payments-and-money)
14. [Regular business customers (Customer Portal)](#14-regular-business-customers-customer-portal)
15. [Settings you may need](#15-settings-you-may-need)
16. [Reports](#16-reports)
17. [Daily and weekly routine](#17-daily-and-weekly-routine)
18. [Backups](#18-backups)
19. [Troubleshooting](#19-troubleshooting)
20. [Appendix A: Addresses and links cheat-sheet](#20-appendix-a-addresses-and-links-cheat-sheet)
21. [Appendix B: Status transition cheat-sheet](#21-appendix-b-status-transition-cheat-sheet)
22. [Appendix C: Price formula examples](#22-appendix-c-price-formula-examples)
23. [Appendix D: A worked test booking](#23-appendix-d-a-worked-test-booking)

---

## 1. What this system is

SafariDrop moves parcels for customers between cities, starting with:

- **Dar es Salaam → Dodoma**
- **Dar es Salaam → Moshi → Arusha** (Moshi and Arusha are on the same route)

Customers hand parcels in at the Dar es Salaam drop-off point (or, in future,
book online). Staff record every parcel in the computer system, give the customer
a **tracking number**, and update the parcel's status as it moves:
received → sorted → dispatched → in transit → arrived → delivered.
The customer can check that status any time with the tracking number.

The system has four doors:

| Door | Address | Who uses it |
|---|---|---|
| **Staff dashboard** (the main app) | http://localhost:4200 | SafariDrop staff only, login required |
| **Customer tracking page** | http://localhost:4200/~/track-order?order=TRACKING-NUMBER | Customers, no login |
| **Customer Portal** (for registered business customers) | http://localhost:4200/customer-portal/auth/login | Regular customers with accounts |
| **System API** | http://localhost:8000 | Computers talking to the system (future website/app). Staff normally never open this |

Business facts used in this guide: phone/WhatsApp **+255 770 812 032**,
Instagram **@safaridroptz**, open **Monday–Saturday 9:00–21:00**.

## 2. Words used in this guide

| Word in the system | Meaning in plain English |
|---|---|
| **Order** | One booking. One customer sending (usually) one parcel from A to B. The booking reference shown to the customer is the order's public ID; the parcel's tracking number is separate (see below) |
| **Tracking number** | The long number printed on the parcel label, e.g. `FLB9746032358TZ`. This is what the customer types to follow the parcel |
| **Payload / Entities** | The parcel itself as recorded in the system ("Payload / Entities" panel on the booking form). One payload can contain several items |
| **Place** | Any address in the system: our drop-off point, destination offices, customer addresses |
| **Service Area (corridor)** | A route zone drawn on the map, e.g. the Dar–Dodoma corridor. Prices belong to corridors |
| **Service Rate** | A price rule for one route (see Section 9) |
| **Service Quote** | The calculated price for one specific booking, with its breakdown (base fee + per-kg fee) |
| **Purchase Rate panel** | On an order page: the locked-in price breakdown for that booking |
| **Manifest** | A dispatch batch: several parcels travelling together on one vehicle/trip |
| **Activity / Update activity** | The timeline of scans on a parcel, and the button to add the next scan |
| **Ledger** | The money part of the system: invoices and payments |

## 3. Initial setup (new computer / reinstall)

*Skip this section if the dashboard at http://localhost:4200 already opens with the
SafariDrop red branding.*

### 3.1 What you need
- A computer (Mac or Windows or Linux) that stays on during business hours
- **Docker Desktop** installed and running (the whale icon in the top menu bar on Mac)
- The SafariDrop code: clone the repository
  `https://github.com/tacheraSasi/safaridrop`
- Internet for the first install only (downloads the building blocks, takes 10–20 minutes)

### 3.2 Install (one time)
Open a terminal in the folder that contains the code and run:

```bash
# On this Mac only, Docker's program is not on the normal PATH:
export PATH="$HOME/.docker/bin:$PATH"

bash scripts/docker-install.sh --non-interactive
```

What happens, in order: the installer checks Docker is present, writes the local
settings file `docker-compose.override.yml` (database passwords, app key — **secret,
never share**), builds the staff dashboard, starts the database and services,
runs all database setup, and seeds the system. You will see a lot of text scrolling.
**Wait for `Fleetbase Installation Complete`** before doing anything else.
(One container called `scheduler` may show "unhealthy" — that is a known cosmetic
bug in the upstream image; its jobs still run. Ignore it.)

The non-interactive defaults are: address `localhost`, development mode, local
database, email written to logs instead of sent. Fine for the office computer.

### 3.3 After install: the four finishing steps
1. **Name the system SafariDrop.** Edit `docker-compose.override.yml` and change
   every `APP_NAME: "Fleetbase"` and `MAIL_FROM_NAME: "Fleetbase"` to `"SafariDrop"`
   (3 services). Then run `docker compose up -d`.
2. **Open the dashboard** at http://localhost:4200 and create the first admin
   account and the organization (name it exactly **SafariDrop**). This is the
   "onboarding wizard". Guard this account like the office safe key.
3. **Configure SafariDrop's parcel flow, places and placeholder prices:**
   ```bash
   docker cp scripts/safaridrop/setup-parcel-flow.php safaridrop-application-1:/tmp/setup-parcel-flow.php
   docker compose exec -T application php /tmp/setup-parcel-flow.php
   docker cp scripts/safaridrop/setup-tracking-branding.php safaridrop-application-1:/tmp/setup-tracking-branding.php
   docker compose exec -T application php /tmp/setup-tracking-branding.php
   ```
   (Container names can differ; `docker compose ps` shows them. Ask a developer
   if unsure — these two commands are recorded in `SAFARIDROP-SETUP.md`.)
4. **Verify:** `docker compose ps` should show all containers `Up`/`healthy`,
   and http://localhost:4200 should show the red SafariDrop login screen.

### 3.4 Starting and stopping every day
```bash
export PATH="$HOME/.docker/bin:$PATH"     # Mac only
docker compose up -d                       # start (run in the code folder)
docker compose ps                          # check everything is Up
docker compose down                        # stop at night (optional; leaving it running is fine)
```
The office computer should ideally stay on and logged in during business hours.

## 4. Logging in the first time

1. Open http://localhost:4200 in the browser.
2. Enter the admin email and password you created during onboarding.
3. A red **SafariDrop** dashboard appears. The card titled **SafariDrop** (top area)
   shows the WhatsApp number, Instagram, hours and drop-off address — a quick
   reference for staff.
4. **Forgot password:** use "Forgot password" on the login screen. On this local
   setup email is not really sent yet (it is written to the system logs), so if
   that fails, ask the developer/owner to reset it (Section 19).

**Staff accounts:** the owner creates one login per staff member (Section 15.3).
Never share the owner account. When a staff member leaves, disable their account.

## 5. The SafariDrop day at a glance

```
Customer hands in parcel (or books ahead)
        │
        ▼
1. BOOKING RECEIVED ── staff creates the booking, customer gets tracking number
        │              (status: Booking received)
        ▼
2. RECEIVED AT DROP-OFF ── parcel checked, weighed, payment agreed/collected
        ▼
3. READY FOR DISPATCH ── labelled and bagged with other parcels for same city
        ▼
4. DISPATCHED ── vehicle leaves Dar es Salaam (manifest/dispatch recorded)
        ▼
5. IN TRANSIT ── on the road
        ▼
6. ARRIVED AT DESTINATION ── at Dodoma / Moshi / Arusha office
        ▼
7. OUT FOR DELIVERY ── only if a courier is taking it to the recipient
        ▼
8. DELIVERED ── recipient has the parcel (picked up at office or delivered)
```

Exceptions at any early stage: **Cancelled** (customer changed mind / rejected).
After dispatch, problems become **Delivery failed** → retry or **Returned**.

**Golden rules**
- Every parcel gets scanned at every step. If a customer asks "where is my parcel?",
  the answer is only as good as your last scan.
- Scan **before** you tell the customer. Never scan ahead of the parcel.
- The tracking number is the customer's receipt. Read it out slowly / send it on WhatsApp.

## 6. Taking a booking (customer at the counter / on WhatsApp)

Today bookings are taken in person, by phone, or by WhatsApp/Instagram message,
and **staff type them into the dashboard**. (A public booking website is on the
roadmap; until it exists, this manual step is the process.)

Before you start, ask the customer for:
1. Sender: full name + phone number
2. Recipient: full name + phone number
3. Destination city (Dodoma / Moshi / Arusha …)
4. What is inside (plain description, e.g. "clothes", "phone parts") — point 7 below
5. Weight of the parcel (weigh it if they brought it; if booking ahead, take their word and verify at drop-off)

### Step-by-step in the dashboard
1. Left sidebar → **Orders** → **Create Order** (button on the orders list).
2. **Order Type:** choose **Parcel Delivery**.
3. **Route** panel:
   - **Pickup:** select **SafariDrop Drop-off — Dar es Salaam**
     (for a future pickup service this is where the collection address would go).
   - **Dropoff:** select the destination — type `Dodoma` (etc.) and pick the
     office place. If the recipient is at a specific address, open that place
     and make sure the recipient's name/phone are on it (see Section 15.1).
   - Leave **Return** and extra waypoints empty. One pickup → one dropoff.
4. **Payload / Entities** panel → **Add item**:
   - Type: **Parcel**
   - Name/description: what is inside ("Clothes", "Spare parts"…)
   - Weight: in **kg** (e.g. `5`)
   - Add a second item only if the customer sends separate parcels in one booking.
5. **Details** panel:
   - **Customer:** pick the sender if they already exist as a customer;
     otherwise create/select a contact (Section 14) or leave the name/phone in **Notes**.
   - **Schedule:** the drop-off/collection date and time agreed with the customer.
   - **Assign driver / vehicle:** leave empty for counter bookings — dispatch
     staff assign transport later (Section 8).
6. **Service Rate** panel: the route shown should be the matching
   "Parcel Delivery — Dar es Salaam to …" rate. Check the **price breakdown**
   (Base Fee + per-kg Service Fee) with the customer **before saving**.
   - ⚠️ The amounts are placeholders until the owner enters the real tariff (Section 9).
   - No rate appears? The route/weight combination is not covered — see Troubleshooting 19.
7. **Notes:** write anything operations must know: sender phone, "recipient to
   collect in Dodoma", payment agreed (cash on drop-off / on delivery), fragile items.
8. **Documents:** attach a photo of the parcel or ID if you took one (optional but wise).
9. Click **Save / Create**. The order page opens.
10. **Give the customer the tracking number** — it is on the order page
    (tracking panel; long number starting `FLB…TZ`). Send it by WhatsApp/SMS and
    tell them they can follow the parcel at
    `http://localhost:4200/~/track-order?order=<number>` (on the real server this
    will be your web address — Section 12).
11. Tell the customer the status is now **Booking received** and what happens next:
    "Bring the parcel to us; we scan it when it arrives."

### Editing a booking
Open the order → **Edit**. You can fix destination, items/weight, schedule and
notes before dispatch. If the weight changes after a quote was locked, the price
breakdown updates on the order's **Purchase Rate** panel — tell the customer the
new amount before continuing.

## 7. Receiving the parcel (drop-off)

1. Orders list → filter by status **Booking received**. Find the booking
   (search the tracking number or customer name).
2. Open it. Check: items match the description, weigh the parcel.
   - Weight different from booked? Edit the item weight (step 6 above), re-check price with customer.
   - Contents forbidden/damaged? Do **not** accept. Set status **Cancelled** (Section 11) and explain.
3. On the order page find the **Activity** panel → **Update activity** button
   (top-right of that panel) → choose **`Received at drop-off`** → confirm.
   The customer tracking page now shows the parcel is with SafariDrop.
4. Collect payment now, or agree payment on delivery — record it either way (Section 13).
5. Stick/print the label with the tracking number on the parcel (the tracking
   number and QR on the order page; print via the browser if you have a label printer).

> **First scan matters most.** From this moment the customer can see progress.
> A parcel sitting unscanned looks, to the customer, like a parcel that never arrived.

## 8. Sorting, dispatching, and the journey upcountry

### 8.1 Ready for dispatch (same day, before the vehicle leaves)
1. Filter Orders by **Received at drop-off**.
2. As each parcel is bagged/labelled for its destination city, open it →
   **Update activity** → **`Ready for dispatch`**.
   (Tip: work city by city — all Dodoma parcels, then Moshi, then Arusha.)

### 8.2 Grouping parcels into a dispatch (manifest)
1. Sidebar → **Orchestrator**.
2. The **Order Pool** shows parcels ready to move. Group by destination:
   select the Dodoma parcels (example) and build a dispatch/manifest for them;
   repeat for Moshi/Arusha.
3. On the manifest, record the transport: **vehicle** (own vehicle or the bus/
   truck plate/company reference) and **driver** if it is your vehicle.
   For third-party transport, write the bus company + plate in the manifest/notes
   so anyone can trace it later.
4. Dispatch the manifest when the vehicle leaves.

### 8.3 Scanning the journey
For every parcel on that manifest, update the Activity:
- **`Dispatched`** — vehicle has left Dar es Salaam (note departure time in Notes if useful)
- **`In transit`** — on the road (update when the driver/bus confirms progress, e.g. at a stop)
- **`Arrived at destination`** — arrived at the Dodoma/Moshi/Arusha office; check parcels off against the manifest, one by one. Anything missing: escalate immediately (Section 11).

Destination-office staff: your whole job is steps 8.1–8.3 in reverse —
receive against the manifest, scan **Arrived**, then Section 10.

## 9. Prices: how they work and how to change them

### 9.1 How a price is built
Every quote = **route base fee** + **per-kg fee × weight**, minimum billable weight 1 kg.

Current routes (placeholder values — replace with the real tariff):

| Route | Base fee | Per kg | Example: 5 kg | Example: 0.5 kg (bills as 1 kg) |
|---|---|---|---|---|
| Dar ↔ Dodoma | TZS 2,000 | TZS 1,200 | 2,000 + 5×1,200 = **8,000** | **3,200** |
| Dar ↔ Moshi | TZS 2,500 | TZS 1,500 | **10,000** | **4,000** |
| Dar ↔ Arusha (via Moshi) | TZS 3,000 | TZS 1,800 | **12,000** | **4,800** |

Worked check: 10 kg Dar→Arusha = 3,000 + 10×1,800 = **TZS 21,000**. ✔

Note: Dar→Moshi can show two route options in quotes (Moshi and Arusha corridors
overlap); the Moshi price is the lower one — that is the correct Moshi price.

### 9.2 Changing a price (owner/manager only)
1. Sidebar → **Service Rates**.
2. Open the route, click **Edit**.
3. **Base fee:** type the new handling fee.
4. **Custom algorithm:** edit the formula text. It is always:
   `max(1, {weight_kg}) * <per-kg price>`
   Change only the number after `*`. Examples of the available variables:
   `{weight_kg}`, `{distance_km}`, `{base_fee}`, `{parcels}` — with `max()`, `min()`, `round()`.
   Tiered example (first 10 kg normal, heavier cheaper):
   `max(1, {weight_kg}) * 1200 + max({weight_kg} - 10, 0) * 800`
5. Currency stays **TZS**; estimated days (1 for Dodoma/Moshi, 2 for Arusha) can be edited.
6. Save. **No restart needed** — the very next quote uses the new price.
7. Test: create a dummy booking (Section 6) with a known weight and check
   the breakdown matches your hand calculation. Then cancel the dummy.

### 9.3 Adding a new route (e.g. Zanzibar later)
1. **Places:** ensure both endpoint places exist with correct map positions (Section 15.1).
2. **Service Area:** create a corridor area whose shape contains **both** endpoint
   places (the route is only offered when both ends are inside the corridor).
3. **Service Rates → New:** name it "Parcel Delivery — <From> to <To>",
   service type `parcel_delivery`, link the corridor area and the
   **Parcel Delivery** order config, set base fee + algorithm as above, currency TZS.
4. Test-quote it (step 9.2.7) before announcing the route.

## 10. Delivered: hand-over and proof

Two endings are normal for SafariDrop:

**A. Recipient collects at the destination office** (most common)
1. Filter Orders by **Arrived at destination**. Ring/WhatsApp the recipient:
   parcel is ready, office address + hours (Mon–Sat 9–21).
2. When they come: check ID/name against the booking, ideally note the
   recipient's name + phone in **Notes**, take a photo into **Documents** if your office does this.
3. **Update activity** → **`Delivered`**. Done — this is a final status.

**B. Courier delivery (Out for delivery)**
1. Assign the parcel to a courier (driver/vehicle fields on the order).
2. **Update activity** → **`Out for delivery`** when the courier leaves with it.
3. On success → **`Delivered`**. On failure → **`Delivery failed`** (Section 11).

## 11. When things go wrong with a parcel

Use **Update activity** on the order page and pick the honest status. The customer
sees the coarse version of it on the tracking page, so accuracy protects trust.

| Situation | Do this |
|---|---|
| Customer cancels before handing in / before dispatch | **Update activity → Cancelled**. Any early stage can go to Cancelled. Tell the customer, refund/record payment reversal if money was taken (Section 13) |
| Booking is wrong/illegal contents at drop-off | Do not accept. **Cancelled** + note why |
| Recipient not available / wrong address (courier) | **Delivery failed** → note what happened → next day either retry (**Out for delivery** again) or send back (**Returned**) |
| Parcel returned to Dar es Salaam | **Returned to origin** → on arrival re-scan **Ready for dispatch** (re-send) or hand back to sender and **Delivered**-equivalent closure per manager instruction (ask owner — do not improvise) |
| Parcel missing from a manifest | Stop. Check every bag against the manifest. Note the parcel in the manifest + order Notes, inform the owner same day. Do not scan fake statuses |
| Customer says tracking page shows "scheduled/preparing" oddly | Known limitation of the current build (Section 12.3) — your scan history on the order page is the truth; tell the customer the latest scan in words |

Cancelled and Delivered are final: the **Update activity** button disables after
cancellation. To undo a wrong scan, ask the owner/manager — never edit history silently.

## 12. Letting customers track their parcel

### 12.1 The two links to share
- **Tracking page (no login):**
  `http://localhost:4200/~/track-order?order=<TRACKING-NUMBER>`
  *On the production server this address changes to your real domain — the format stays the same.*
- The QR/barcode printed on the label points to the same page.

All the customer needs is the tracking number. Example message you can paste to WhatsApp:
> Habari! Your SafariDrop parcel tracking number is **FLB9746032358TZ**.
> Follow it here: http://localhost:4200/~/track-order?order=FLB9746032358TZ
> Any question: WhatsApp +255 770 812 032 (Mon–Sat 9–21).

### 12.2 What the customer sees
- **Booking received / Received / Ready** → shown as preparing/scheduled stages
- **Dispatched / In transit / Arrived / Out for delivery** → in transit
- **Delivered** → delivered
- **Delivery failed / Returned** → issue (problem) stage
- With a one-time code sent to their phone/email, the recipient can unlock
  stop-by-stop detail on the same page (only enable customer messaging when
  SMS/email sending is configured — Section 15.4).

### 12.3 Known limitation (be aware, don't panic)
The coarse stage word on the tracking page is computed by the currently installed
build, which only recognises the old default statuses. A parcel scanned
**Delivered** through the new flow can still display "scheduled" on that page.
The fix is already written in the code repository and activates when a custom
API build is deployed (developer task, documented in `SAFARIDROP-SETUP.md`).
Until then: **the scan history inside the dashboard is the source of truth** —
read the latest scan to the customer instead of arguing with the webpage.

### 12.4 Branding of the tracking page
Already set to SafariDrop: red accent `#D61F26`, light theme, support phone and
Instagram, "powered by" hidden. To change it: Settings → **Tracking Page**
(owner/manager). Logo appears here once uploaded (Section 15.2).

## 13. Payments and money

**Rule: every quote becomes a charge on the order; every money movement becomes a record.**

1. **At booking**, the Service Rate panel locks in the price. After saving, the
   order's **Purchase Rate** panel shows the exact breakdown the customer agreed to.
2. **Collecting payment** (cash, M-Pesa, or bank — the method you agreed):
   - Open **Ledger** (sidebar) → **Billing → Invoices** → create the invoice
     from the order (order invoice action), or a manual invoice for walk-in cash sales.
   - On the invoice → **Record payment** → amount, **payment method**
     (Cash / M-Pesa / Bank), reference if any (e.g. M-Pesa code), date.
   - Paid invoices leave the unpaid list automatically.
3. **Unpaid work:** Billing → Invoices filtered to unpaid/open = your debtors list.
   Review it every evening (Section 17). Call/WhatsApp before releasing a parcel
   whose payment is outstanding — follow the owner's policy on pay-on-delivery vs pay-first.
4. **Refunds/cancellations with payment taken:** record the reversal in Ledger
   (refund on the invoice/transaction) — never just delete the invoice.
5. **Day-end cash-up:** money in hand (cash + M-Pesa float) must equal today's
   Ledger transactions. Investigate any difference the same evening.

Payment gateways (card payments from a website) are **not** switched on. The
settings exist under FleetOps Settings → Payments, but enabling online payments
is a developer/owner task, not a daily-operations task.

## 14. Regular business customers (Customer Portal)

For people/businesses who ship often, give them their own portal account instead
of typing everything at the counter:

1. Create the customer record first: **FleetOps → Contacts/Customers → New**
   (business name, contact person, phone, email).
2. The owner/manager enables portal access for that customer (portal settings
   under the customer / Settings → Customer Portal).
3. Share their access link: `http://localhost:4200/customer-access/<company>`
   — or point them to the login page http://localhost:4200/customer-portal/auth/login
   (there is also a **Customer Portal** button on the main login screen).
4. In the portal they can: place orders themselves, track them, see invoices
   and balances, download documents, open support requests.
5. Portal orders arrive in the same **Orders** list with the Parcel Delivery
   flow — operate them exactly like counter bookings from Section 6 onward.

There is no public self-signup: accounts are created by SafariDrop staff. That is deliberate.

## 15. Settings you may need

### 15.1 Places (addresses)
FleetOps → **Places** → New/Edit. Each place needs: name, street address, city,
country `TZ`, and a **correct map position** (prices and routes depend on it —
a place pinned in the wrong city breaks quotes). SafariDrop places already seeded:
drop-off point Dar es Salaam, Dar es Salaam, Dodoma, Moshi, Arusha.
When an office moves, edit the place and its map pin together.

### 15.2 Logo and theme (Admin → Branding)
Sidebar → **Admin** → **Branding**: upload the SafariDrop logo (login screen,
sidebar) and icon (browser tab), confirm default theme **Light**.
Until a logo is uploaded the login screen shows the default mark — text branding
(SafariDrop name, red colours) is already applied everywhere else.

### 15.3 People and roles (IAM)
Owner-only task. Staff logins, groups and roles live in the **IAM** area
(users / groups / roles / policies). Principles: one account per person;
counter/dispatch staff get operational roles; only the owner gets administrator
rights; disable leavers the same day. Seeded role templates include Operations
Manager, Fleet Supervisor, Service Coordinator, Finance roles from Ledger —
assign the closest fit, ask the owner before inventing new permissions.

### 15.4 Email, SMS, maps (currently minimal — read before changing)
- **Email:** this local install writes mail to logs; it does not send real email yet.
  Password resets and customer codes therefore need owner/developer help (Section 19).
- **SMS/WhatsApp:** not connected. All customer messaging is manual (your phone) for now.
- **Maps/routing:** distance quotes use the public OSRM service; fine at office scale.
Changing any of these means editing server settings (`docker-compose.override.yml`)
and restarting services — developer/owner task. Operators: don't experiment here.

### 15.5 The parcel flow itself (Order Config)
FleetOps → **Order Config** shows the **Parcel Delivery** flow diagram.
Read it, don't casually edit it: the codes (`booked`, `received`, …) are wired
into tracking pages and customer messages. Renaming a *label* is safe;
renaming/removing a *code* breaks tracking. Any structural change: owner + developer.

## 16. Reports

- **FleetOps → Reports** (Analytics): saved/custom reports over orders —
  deliveries by status/route/date. Build a report once, re-run it daily/weekly.
  Good defaults to ask the owner to set up: daily bookings, parcels by destination,
  average time booked→delivered.
- **Ledger reports** (sidebar → Ledger → Reports): income statement, cash flow,
  trial balance, AR aging (who owes us), wallet summary. Money questions are
  answered here, not by counting order pages.
- **Ad-hoc lists:** the Orders list filters (status, date, search by tracking
  number/customer) cover "where is everything right now" — export from the list
  view when you need a spreadsheet.

## 17. Daily and weekly routine

**Morning (opening)**
1. Computer on, Docker running, `docker compose up -d` if needed; check
   http://localhost:4200 loads (hard-refresh once: Cmd+Shift+R / Ctrl+Shift+R).
2. Orders list: everything in **Booking received** — ring customers who promised drop-off today.
3. **Received at drop-off** parcels: finish bagging/labelling → **Ready for dispatch**.

**During the day**
- Scan parcels the moment they are handed in / dispatched / arrive. No batch-scanning from memory at night.
- New bookings as they come (Section 6). Give every customer their tracking number before they leave.

**Departure time**
- Manifest per destination complete, vehicle/plate recorded, scans: **Dispatched** then **In transit**.

**Evening (closing)**
1. Destination scans done: **Arrived** checked against manifests.
2. Cash-up: cash + M-Pesa float vs Ledger transactions today. Query differences tonight, not tomorrow.
3. Unpaid invoices list reviewed; reminder messages sent.
4. Anything stuck in **Delivery failed** has a note + next action owner.
5. Optional: `docker compose down` (or leave running).

**Weekly**
- Backup (Section 18). Check Reports: volumes by route, average delivery time, unpaid aging.
- Review prices: any route losing money? (Owner adjusts per Section 9.)

## 18. Backups

The system's memory is the MySQL database in Docker (folder `docker/database/mysql`
on this computer — never delete or copy it while the system is running).

Weekly backup (terminal, in the code folder):
```bash
export PATH="$HOME/.docker/bin:$PATH"
mkdir -p backups
docker compose exec -T database sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" fleetbase' > backups/safaridrop-$(date +%Y%m%d).sql
```
Keep backups off this computer too (USB drive / cloud folder). Restoring a backup
is a developer task — don't experiment. Also back up `docker-compose.override.yml`
(it holds the database password) somewhere safe and offline; without it, recovery is painful.

## 19. Troubleshooting

Work top-to-bottom; stop and escalate (owner/developer) when marked 🛠.

| Problem | What to try |
|---|---|
| Dashboard blank/slow, old branding showing | Hard-refresh (Cmd/Ctrl+Shift+R). If still bad: `docker compose ps` — all `Up`? Then `docker compose logs --tail=50 console application` and 🛠 escalate with that output |
| `docker: command not found` (Mac) | The `export PATH="$HOME/.docker/bin:$PATH"` line (Section 3.2) — needed in every new terminal |
| Can't log in / forgot password | Check caps lock; try the owner's account once. Email reset does not really send on this install — 🛠 owner resets via terminal (Section 3.3 note / developer) |
| No price appears on a new booking | Checklist: Order Type = Parcel Delivery · Pickup **and** Dropoff places have map positions · both places inside one corridor (Section 9.3) · currency TZS · weight entered in kg · service type `parcel_delivery`. Still missing → 🛠 (route not servicable) |
| Wrong price (Moshi showing Arusha price) | Dar→Moshi matches two corridors; pick the **Moshi** rate (lower). If staff picked Arusha by mistake, edit the booking's service rate before dispatch |
| Customer tracking page says "scheduled" for a delivered parcel | Known limitation (Section 12.3). Read them the dashboard scan history. 🛠 fix = custom API build |
| Tracking number "not found" | Check they typed the full `FLB…TZ` number, no spaces. Search the same string in Orders. If the order exists but tracking link fails → 🛠 |
| **Update activity** button gone | Normal at **Cancelled** (final). At **Delivered** there is nowhere further to go. For a wrong scan, stop and ask the owner |
| A parcel is in the wrong status and buttons won't go back | Transitions are one-way by design (strict flow). 🛠 owner/developer corrects the record deliberately — never hack statuses quietly |
| Payment taken but invoice still unpaid | Open the invoice → check the payment transaction was recorded against **that** invoice (Section 13). Cash-up nightly catches the rest |
| Internet down | Quotes may fail (distance service) and maps may not load, but orders already created still work. Keep taking bookings on paper (name, phone, destination, weight, agreed price) and enter them when back — scan honestly with today's date noted |
| Computer restarted itself | Docker may need opening again (whale icon). Then `docker compose up -d` (Section 3.4) |

**When escalating, always collect:** a screenshot, the order/tracking number,
exact time it happened, and the output of `docker compose ps`. Ten seconds of
collecting saves hours of debugging.

## 20. Appendix A: Addresses and links cheat-sheet

| Thing | Address |
|---|---|
| Staff dashboard | http://localhost:4200 |
| Customer tracking | http://localhost:4200/~/track-order?order=<TRACKING-NUMBER> |
| Customer Portal login | http://localhost:4200/customer-portal/auth/login |
| Portal access link pattern | http://localhost:4200/customer-access/<company> |
| System API (developers) | http://localhost:8000 |
| SafariDrop WhatsApp | +255 770 812 032 |
| Instagram | @safaridroptz |
| Hours | Mon–Sat 9:00 AM – 9:00 PM |

## 21. Appendix B: Status transition cheat-sheet

Allowed moves (the system enforces these):

```
booked ──► received ──► sorted ──► dispatched ──► in_transit ──► arrived ──► out_for_delivery ──► delivered
  │           │           │                                                        │                 ▲
  └───────────┴───────────┴──► cancelled                                           delivery_failed ──┘ (retry)
                                                                                     │
returned ◄─────────────────────────────────────────────────────────────────────────┘
  └──► sorted (re-dispatch) or cancelled
arrived ──► delivered   (office pickup — skip Out for delivery)
```

| Status | Who sets it | Customer sees |
|---|---|---|
| Booking received | System (on creation) | Preparing |
| Received at drop-off | Counter staff | Preparing (with us) |
| Ready for dispatch | Sorting staff | Preparing |
| Dispatched | Dispatch staff | In transit |
| In transit | Driver/dispatch updates | In transit |
| Arrived at destination | Destination office | In transit → ready |
| Out for delivery | Courier dispatch | In transit |
| Delivered | Office/courier hand-over | Delivered |
| Delivery failed | Courier | Issue |
| Returned to origin | Transport back | Issue |
| Cancelled | Staff (customer cancelled/rejected) | Cancelled |

## 22. Appendix C: Price formula examples

Formula language (Admin → Service Rates → Custom algorithm). Variables are written
`{like_this}`. Supported helpers: `max()`, `min()`, `round()`, `ceil()`, `floor()`.
Operators: `+ - * /` and brackets.

| Want | Formula |
|---|---|
| Current model (base + per-kg, 1 kg min) | `max(1, {weight_kg}) * 1200` (+ base fee field) |
| Cheaper heavy parcels (tiered) | `max(1, {weight_kg}) * 1200 + max({weight_kg} - 10, 0) * 800` |
| Distance-based (per km, first 15 km free) | `max({distance_km} - 15, 0) * 25 + {base_fee}` |
| Per-parcel handling | `max(1, {weight_kg}) * 1200 + {parcels} * 500` |

⚠️ The base fee in the form is **added automatically** — do not also add
`{base_fee}` in the formula unless you mean to double-count it.

## 23. Appendix D: A worked test booking

A real test order was run through this system end-to-end:

- **Tracking number:** `FLB9746032358TZ` — Dar es Salaam drop-off → Dodoma, 5 kg parcel
- **Quote:** TZS 8,000 (base 2,000 + 5 kg × 1,200) — rechecked by changing the
  rate to 1,500/kg (quote became 9,500) and back, proving prices are console-editable
- **Walk:** Booking received → Received at drop-off → Ready for dispatch →
  Dispatched → In transit → Arrived at destination → Out for delivery → Delivered,
  with a matching customer-visible tracking event at every step (8 events)
- Try it yourself: create a 5 kg Dar→Dodoma test booking (Section 6), walk it
  with **Update activity**, then open its tracking link (Section 12) and cancel it at the end if you don't need it.

---

*Companion documents: `README.md` (quickstart), `SAFARIDROP-SETUP.md`
(technical setup/branding/performance), `docs/GOALS-AND-REQUIREMENTS.md`
(what must be achieved, status and blockers). Prices in this guide are the
seeded placeholders — Section 9 governs changing them.*
