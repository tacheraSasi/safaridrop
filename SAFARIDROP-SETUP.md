# SafariDrop — setup, customization & feature mapping

Repo: https://github.com/tacheraSasi/safaridrop — a single flattened mono-repo vendored
from the former fork `tacheraSasi/fleetbase` (deleted after vendoring) of
`fleetbase/fleetbase` v0.9.5 (AGPL-3.0). No submodules: `packages/*` are plain files
in this repo (see provenance in `docs/GOALS-AND-REQUIREMENTS.md`). Local: this directory,
`origin` = tacheraSasi/safaridrop. See `docs/GOALS-AND-REQUIREMENTS.md` for what must
be achieved and `README.md` for quickstart.

> AGPL-3.0: if this is ever offered as a hosted service to third parties, modifications
> must be open-sourced or a commercial Fleetbase license purchased. Internal use is fine.

## Run locally (Docker Desktop must be running)

```bash
export PATH="$HOME/.docker/bin:$PATH"   # Docker Desktop CLI is not on PATH by default here
bash scripts/docker-install.sh --non-interactive   # first run only: writes docker-compose.override.yml, builds, migrates
docker compose up -d                                 # subsequent runs
docker compose ps
```

- Console (staff dashboard): http://localhost:4200 — complete the onboarding wizard (first admin + organization)
- API: http://localhost:8000 (`/int/v1/...` internal/console API, `/v1/...` public API)
- Socket: ws://localhost:38000

First-run install log: `/private/var/folders/ff/y52f2pm966s_w9vfhdx8nrd80000gn/T/opencode/fleetbase-install.log`

Former submodules are vendored as plain directories under `packages/` (no `.gitmodules`).
Key ones: `packages/fleetops` (orders/dispatch/pricing/tracking), `packages/storefront`,
`packages/ledger`, `packages/customer-portal`, `packages/core-api`. Pinned commits are
recorded in `docs/GOALS-AND-REQUIREMENTS.md` for future manual upstream syncs.

## Feature mapping (verified against this codebase, v0.9.5)

| Requirement | Where it lives | Status |
|---|---|---|
| A. Customer booking website | No ready parcel-booking page. Build a small frontend calling the API: `POST /int/v1/service-quotes` (estimate) + order create, or Storefront (`packages/storefront/server/src/routes.php`: `storefront/v1/service-quotes`, `checkouts/capture`). FleetOps also has customer order create (`CustomerController@createOrder`, fleetops routes). | **To build** (thin frontend) |
| B. Staff booking | Console Operations → Orders, create for walk-in/phone customers | Built-in |
| C. Pricing engine (route + weight + type, admin-configurable) | `ServiceRate` + `ServiceRateParcelFee` (`packages/fleetops/server/src/Models/ServiceRate.php`): distance fees, parcel fees by weight/dimensions, zones/service areas, `rate_calculation_method` incl. `parcel`. `ServiceQuote` produces the estimate/charge. | Built-in — configure rates in console, nothing hardcoded |
| D. Booking management (view/approve/edit/confirm receipt) | Console order list + edit; approve/reject = movement along a custom activity flow (see E) | Built-in + flow config |
| E. Parcel tracking + statuses | `TrackingNumber::generateNumber()` (unique number + QR/barcode, `TrackingNumber.php:235`), public lookup `OrderController@lookup` (throttled, fleetops routes ~L561), tracking-page settings. Statuses come from an **Order Config activity flow** (`packages/fleetops/server/src/Flow/`, templates in `Support/OrderConfig/Templates/`). Default `transport` template is created→dispatched→… (system, read-only) — create a **custom** config for parcels. | Built-in + **to configure** (flow below) |
| F. Dispatch management | Manifests group stops/orders by destination/route (`Manifest`, `ManifestStop`), Orchestration API (`OrchestrationController@orders`, manifest proposals), vehicle/driver assignment | Built-in |
| G. Financials (charges, paid/unpaid, methods, reports) | `ServiceQuote` → core-api `Transaction`/`TransactionItem` (`packages/core-api/src/Models/Transaction.php`); richer accounting in `packages/ledger` (invoices, journals, reports) | Built-in basics; Ledger for reports |

### Parcel status flow to configure (custom Order Config)

`pending_review → confirmed → received_at_dropoff → ready_for_dispatch → in_transit →
arrived_at_destination → delivered`, plus `cancelled` reachable from early steps.
Approve/reject = moving `pending_review → confirmed` / `→ cancelled` in the console.
(initial status code on tracking number creation defaults to `CREATED` in
`TrackingNumber.php:410` — align the flow's initial activity code accordingly.)

### Zones / routes to create (places with coordinates)

| Place | Lat, Lng |
|---|---|
| Dar es Salaam (drop-off / collection point — street address TBD) | -6.7924, 39.2833 |
| Dodoma | -6.1731, 35.7419 |
| Moshi | -3.3350, 37.3402 |
| Arusha | -3.3869, 36.6830 |

Create Zones/Service Areas for Dar–Dodoma and Dar–Moshi–Arusha, then Service Rates per
route × weight bracket × parcel type. **Pricing table (TZS per route/weight) still needed
from the business — do not guess prices.**

International (China/India → Dar es Salaam): Phase 2, same Zone/Rate mechanism.

## Branding — SafariDrop (applied)

Business details (from owner): phone/WhatsApp **+255 770 812 032** · Mon–Sat 9:00–21:00 ·
Instagram [@safaridroptz](https://www.instagram.com/safaridroptz/) · address given as
"84, Dar es Salaam 14115" (**street name incomplete — confirm full drop-off address**).
Real-world services also include same-day Dar deliveries and pickups; the MVP spec says
drop-off only for Phase 1 — confirm pickups stay Phase 2.

Brand palette (sampled from logo/trucks/uniforms): primary signal red **#D61F26**,
white **#FFFFFF**, jet black **#141414**, kraft tan **#C69C6D** (tan reserved as accent
for the customer site; no console token uses it yet).

Applied in this fork:

1. **App name** `SafariDrop` — `APP_NAME` + `MAIL_FROM_NAME` in
   `docker-compose.override.yml` (all 3 API services). `MAIL_FROM_ADDRESS` still
   `hello@fleetbase.io` (log mailer locally) — change with the real domain/SMTP later.
2. **Default theme = light** (brand is mostly white) — `branding.default_theme` setting
   via `Setting::configure` (Admin → Branding can change it; users can override).
3. **Primary color red** — the upstream `sky` blue ramp is remapped to a red ramp
   around #D61F26 (`500: '#D61F26'`), and blue-gray `night`/`nightsky`/`moregray`
   ramps shifted to #141414-family neutrals, in **both**
   `console/tailwind.config.js` and `packages/ember-ui/tailwind.config.js`;
   hard-coded blues in `packages/ember-ui/addon/styles/components/chat.css` replaced
   to match. Token name stays `sky` (templates reference `sky-*` classes).
   **Round 2 (remaining blue):** Tailwind's default `blue-*` palette — used across
   templates and never overridden — is remapped to the same red ramp (`blue:` block),
   and literal `rgb(59 130 246 / …)`-style triplets plus remaining blue hexes in the
   retained addons were remapped (572 replacements total across fleetops/ember-ui/
   ledger/iam/customer-portal/console sources). The brand Dockerfile now overlays
   **all retained engines** (ember-ui, fleetops, customer-portal, ledger, iam), not
   just ember-ui. Verified in the built CSS: 85× `rgb(214 31 38)`, 0× old blues.
   Map tiles and a few third-party chart/calendar defaults may still show blue-ish
   tones — those are library/map artwork, not brand tokens.
4. **Branded console build** — `docker/console-brand/Dockerfile` (repo-root context)
   overlays local `packages/ember-ui` onto the npm addon after `pnpm install`.
   This is required because ember-ui compiles CSS through *its own*
   `tailwind.config.js` (`packages/ember-ui/lib/postcss-options.js`) and the stock
   `console/Dockerfile` builds against the published npm addon. Upstream
   `console/Dockerfile` is untouched (release/bake builds still produce stock blue
   unless switched to the brand Dockerfile). `docker-compose.yml` console service
   points at the brand Dockerfile. Verified: built CSS contains `rgb(214 31 38)`
   and zero occurrences of the old blue.
5. **Logo/icon: pending** — upload later via Console → Admin → Branding
   (`console/app/templates/console/admin/branding.hbs`; API
   `GET/POST /int/v1/settings/branding`). Until then the login screen shows the
   default Fleetbase logo from the API image config.

Rebuild after palette/logo-adjacent changes: `docker compose build console && docker compose up -d console`.

## Stripped from the console (SafariDrop-only surface)

Removed from `console/package.json` (lockfile regenerated with pinned pnpm 11.0.9;
the extension generator only builds engines that are installed, and the loader
intersects its allowlist with the build-time index, so these simply vanish):
`@fleetbase/ai-engine`, `@fleetbase/dev-engine`, `@fleetbase/registry-bridge-engine`
(extensions marketplace), `@fleetbase/storefront-engine`, `@fleetbase/valhalla-engine`,
`@fleetbase/vroom-engine`. Kept: fleetops, iam, ledger, customer-portal (+ ember-core/ui,
fleetops-data, leaflet-routing-machine libraries).
**Caveat:** the prebuilt API image still contains the removed extensions' backends
(routes/permissions seeded). They have no UI and are inert for internal use; truly
removing them needs a custom API image build (Phase 2).

Also stripped/replaced in `console/app`: Fleetbase Blog widget + GitHub card
(components deleted) → replaced with a **SafariDrop dashboard widget**
(`safaridrop-info.hbs`: WhatsApp +255 770 812 032, @safaridroptz, hours, drop-off);
install-page Fleetbase docs/cloud links → SafariDrop support links.
`DISABLE_FLEETBASE_ATTRIBUTION=true` is set in the compose console build args, so
`<FleetbaseAttribution/>` (login/install/sidebar footers) renders nothing — verified
`disableFleetbaseAttribution:!0` in the built bundle.

## How customers reach the system

There is **no public customer website** in Fleetbase. The reachable customer surfaces
today, all served by the console host on :4200:

- **Storefront ≠ a website.** It is a headless commerce API (`storefront/v1/...`,
  store API key) plus a staff console engine (now stripped). End customers never
  visit a Storefront URL; a frontend (mobile app / website) must call the API.
  Not used for parcel bookings unless we choose the cart/checkout model instead of
  direct FleetOps orders.
- **Customer Portal** (kept): account-based self-service at
  `http://localhost:4200/customer-portal/auth/login` (also a "Customer Portal"
  button on the login page; shareable access link pattern `/customer-access/<company>`
  redirects guests into the portal for that company). Customers with accounts can
  list/track orders, **place new orders**, view invoices, support, documents.
  Portal accounts are created by staff — there is no public sign-up route.
- **Public tracking:** `http://localhost:4200/~/track-order?order=<tracking-number>`
  (FleetOps tracking page; QR labels print this path). Backed by the public
  `public/track/...` JSON API (throttled, tracking number only).
- **Planned (Step 7):** branded public React site for anonymous booking + tracking
  on the same APIs — still the recommended customer-facing booking flow.

## Console performance

Was slow because the console was a **development Ember build**: vendor.js 14.5 MB +
vendor.css 11.1 MB unminified (API itself measured ~12 ms locally — not the bottleneck).
Now: `ENVIRONMENT=production` in the compose console args + engines stripped →
vendor.js 7.1 MB, vendor.css 750 KB (minified, gzip already on in nginx.conf).
Hard-refresh the browser (Cmd+Shift+R) once to drop the old dev bundle.
Remaining local overhead is Docker-on-Mac itself; production hosting will be faster.

## Roadmap

- **Phase 1 (this setup):** local fork running → onboarding ✅ (org "safari drop" created)
  → branding ✅ (above) → custom parcel Order Config + flow, Places/Zones, Service Rates
  (needs price table), staff booking test, public tracking lookup test. Then build the
  customer booking page (server-side API key, never expose a full-access key in browser JS).
- **Phase 2:** international routes, Ledger reports, SMS/email/WhatsApp notifications
  (Twilio settings exist in installer/`docker-compose.override.yml.example`), Navigator
  driver app branding if drivers are added.
