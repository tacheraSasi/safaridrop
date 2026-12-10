# SafariDrop

Internal operations platform for **SafariDrop** — parcel delivery & logistics in
Dar es Salaam, Tanzania (same-day local deliveries, pickups, and regional/upcountry
cargo). Customers book deliveries online; staff manage bookings, parcels,
dispatches, payments and deliveries from one dashboard.

Built on a customized, self-hosted [Fleetbase](https://github.com/fleetbase/fleetbase)
v0.9.5 (AGPL-3.0), flattened into this single mono-repo — no submodules.
Logo, blog, marketplace and other upstream surfaces are stripped/rebranded to SafariDrop.

- **Goals & requirements:** [docs/GOALS-AND-REQUIREMENTS.md](docs/GOALS-AND-REQUIREMENTS.md)
- **Operator's usage guide (start here to run SafariDrop):** [docs/USAGE-GUIDE.md](docs/USAGE-GUIDE.md)
- **Ekilie Cloud deployment:** [docs/DEPLOY-EKILIE.md](docs/DEPLOY-EKILIE.md) · deploy script: `scripts/ekilie/deploy.sh`
- **Setup, branding, feature mapping, customer access:** [SAFARIDROP-SETUP.md](SAFARIDROP-SETUP.md)
- **Upstream Fleetbase README:** [docs/fleetbase-upstream-README.md](docs/fleetbase-upstream-README.md)

## Quickstart (local)

Requires Docker Desktop (running) and Git. On this Mac the Docker CLI lives at
`~/.docker/bin` (not on PATH by default):

```bash
export PATH="$HOME/.docker/bin:$PATH"

bash scripts/docker-install.sh --non-interactive   # first run only: writes
                                                    # docker-compose.override.yml, builds, migrates, seeds
docker compose up -d                               # subsequent runs
docker compose ps
```

- Staff console: http://localhost:4200 — complete onboarding once (first admin + organization)
- API: http://localhost:8000 (`/int/v1/...` internal, `/v1/...` public)
- Customer tracking: http://localhost:4200/~/track-order?order=<tracking-number>
- Customer Portal (account customers): http://localhost:4200/customer-portal/auth/login

Helpline: WhatsApp +255 770 812 032 · Instagram [@safaridroptz](https://www.instagram.com/safaridroptz/) · Mon–Sat 9:00–21:00

## Layout

| Path | What |
|---|---|
| `docker-compose.yml` | Local stack: MySQL, Redis, API (FrankenPHP/Octane), queue, scheduler, socket, console |
| `api/` | Laravel API source (the Docker image is the prebuilt `fleetbase/fleetbase-api`; see setup doc) |
| `console/` | Ember.js staff console (SafariDrop-branded, production build) |
| `docker/console-brand/Dockerfile` | Branded console build: overlays local engines with the SafariDrop palette |
| `packages/` | Vendored Fleetbase packages: `fleetops` (orders/dispatch/pricing/tracking), `core-api`, `ember-core`, `ember-ui`, `iam-engine`, `ledger`, `customer-portal`, `storefront`, and others kept for completeness |
| `docs/` | Goals/requirements and upstream documentation |

## Configuration state

Branded (signal red `#D61F26` / jet black `#141414`, light theme, attribution off),
stripped to FleetOps + IAM + Ledger + Customer Portal in the console.
Still to configure: parcel status flow (custom Order Config), places/zones
(Dar es Salaam, Dodoma, Moshi, Arusha), Service Rates, logo upload, and the
public customer booking website. Details and checklists:
[docs/GOALS-AND-REQUIREMENTS.md](docs/GOALS-AND-REQUIREMENTS.md).
