# Deploying SafariDrop on Ekilie Cloud

Production deployment of the full SafariDrop stack (console + API + socket +
MySQL + Redis + queue/scheduler) on a single Ekilie site, behind one domain
with automatic HTTPS.

Companion: `USAGE-GUIDE.md` (daily operations), `SAFARIDROP-SETUP.md`
(architecture/branding), `scripts/ekilie/deploy.sh` (the deploy script),
`STAGING-DEPLOYMENT-RECORD.md` (what actually happened on staging + the
production redo checklist — read it before the real deployment).

## 1. The architecture in one picture

```
Browser (staff / customer)
   │  https://app.safaridroptz… (your domain, Let's Encrypt by Ekilie)
   ▼
Ekilie nginx  ──►  127.0.0.1:${PORT}   (the one port Ekilie assigns your site)
   │
   ▼
Compose frontproxy (nginx, this repo: docker/frontproxy/nginx.conf)
   ├── /int/  /v1/  /public/  /oauth/  ──► httpd ──► Octane API      (:8000 → API)
   ├── /socketcluster/ (websocket)    ──► socket                    (:38000 → socket)
   └── /* (everything else)           ──► console nginx (Ember SPA) (:4200)
Containers talk to each other by Compose service names
(application, database, cache, socket) — unchanged from local development.
MySQL/Redis/Octane are never published to the internet.
```

### Decisions baked into this design

- **One Ekilie site, one domain.** Ekilie assigns each site exactly one port and
  proxies its domain to `localhost:{port}`. The front proxy is that one port;
  everything else routes by path. Do **not** create separate sites for console
  and API: they'd fight over the same Compose stack (duplicate containers,
  different checkouts/databases).
- **Expose both console and backend — on the same origin.** Exposing only the
  console cannot work: the dashboard JavaScript runs in the visitor's browser
  and calls the API (`/int/v1/...`) and the websocket (`/socketcluster/`)
  directly. Same-origin path routing (above) is the fix, and it also makes
  session cookies first-party (no CORS exceptions).
- **"Will the web access the backend via localhost on the VPS?"** — two different
  localhosts:
  - *Server-side:* yes, exactly like local. Ekilie nginx → `127.0.0.1:${PORT}`
    → front proxy → containers by service name. Nothing about Docker networking
    changes on a VPS.
  - *Browser-side:* **no.** `localhost:8000` in browser JavaScript means the
    visitor's own computer. That's why the console is configured with the public
    domain (`API_HOST=https://<domain>`, socket `wss://<domain>:443/socketcluster/`)
    by the deploy script. Never ship a build configured with `localhost` to production.
- **No PM2 process needed.** Ekilie's deploy contract allows scripts that start
  no PM2 process (the static-site case). Our containers run detached with
  `restart: unless-stopped`; Docker supervises them, PM2 supervises nothing.
  The site's "process" is simply absent — verified pattern per Ekilie docs.
- **SSL requires a custom domain.** The automatic `{name}-{ip}.sslip.io`
  hostname gets **no** certificate. Add your domain (A record → server IP) and
  Ekilie provisions + renews Let's Encrypt automatically, redirecting HTTP→HTTPS.

## 2. Prerequisites and first checks

| Requirement | Detail |
|---|---|
| Server size | **Growth (2 vCPU / 8 GB) minimum, Scale (4/16) comfortable.** The stack (Octane ~1.2 GB, MySQL, 8 containers) plus the ~7-minute Ember production build will crawl or OOM on Starter (1 vCPU / 4 GB) |
| Docker | Verify in the site/server **Shell** tab: `docker --version && docker compose version`. Ekilie images come with common runtimes; Docker itself may need installing (the deploy script stops with a clear message if absent — install Docker Engine + Compose v2 on the instance, then Redeploy) |
| Repository access | This repo is **private**: connect the **GitHub App** when creating the site (private clones use a short-lived token). A public URL also works without the App |
| Domain | A subdomain you control (e.g. `app.safaridrop.co.tz`) with an **A record → server IP**. DNS must resolve before SSL issuance |
| Secrets (generate once) | In the Ekilie **Env** tab (Section 3). Hex passwords only — they are interpolated into `DATABASE_URL` |

First-deploy expectations: image pulls (API image is large) + Ember console
production build ≈ 10–20 minutes total on Growth. Later deploys reuse Docker
layer cache on the same server and are much faster. Watch the first deploy in
the Deployments tab; if it times out, note the limit from the log and ask
Ekilie support / split concerns with them (console build is the long pole).

## 3. Env tab variables (set once, keep forever)

Set these in the site's **Env** tab. They are written to the site `.env` before
every deploy; the deploy script reads them and generates
`docker-compose.override.yml`. **APP_KEY and DB passwords must never change
after the first deploy** or sessions break / the database rejects logins.

| Variable | Required | Value |
|---|---|---|
| `SAFARIDROP_DOMAIN` | ✅ | Your domain, e.g. `app.safaridrop.co.tz` (no scheme, no port) |
| `APP_KEY` | ✅ | `base64:` + output of `openssl rand -base64 32` |
| `DB_ROOT_PASSWORD` | ✅ | `openssl rand -hex 20` |
| `DB_PASSWORD` | ✅ | `openssl rand -hex 20` (different from root) |
| `SAFARIDROP_SCHEME` | optional | `https` (default) or `http` (sslip.io testing only — Ekilie actually auto-issues certs for sslip too; match whatever TLS the domain really serves, see STAGING-DEPLOYMENT-RECORD §3.5) |
| `GOOGLE_MAPS_API_KEY` | optional | Defaults to `not-configured` in the deploy script — must be *set* (any value) or the map-settings endpoint 500s (upstream null bug, §3.8 of the staging record) |
| `SOCKETCLUSTER_AUTH_ENABLED` / `SOCKETCLUSTER_AUTH_MODE` | optional | Defaults `true` / `log` in the deploy script; flip mode to `enforce` after verifying realtime |
| `MAIL_FROM_ADDRESS` | optional | Defaults to `hello@<domain>`; set a real address once mail exists |
| `MAIL_*`, `TWILIO_*` | optional later | Passed through examples in `docker-compose.override.yml.example`; mail/SMS is inert until configured |

Platform-injected (never set these): `PORT` (your site's assigned port — the
front proxy publishes exactly this), `SITE_NAME`, `HOME`.

## 4. Creating the site and first deploy

1. **New site** → name it `safaridrop`, connect the repo `tacheraSasi/safaridrop`
   via the GitHub App (private), branch `main`. Choose **Create only** first.
2. **Env tab:** add the Section 3 variables.
3. **Deploy tab:** replace the template script with the contents of
   `scripts/ekilie/deploy.sh` from this repo (keep the two in sync thereafter —
   edit the repo copy, then paste/update the tab).
4. **Custom domain:** add your domain in site settings; point its A record at
   the server IP; wait for the SSL status to show issued (usually < 1 minute
   after DNS resolves). HTTP redirects to HTTPS automatically.
5. **Deploy.** The script will: verify Docker → write console public config
   (runtime `fleetbase.config.json` + baked production env) → generate the
   production Compose override (loopback-only binds for MySQL/API/console/
   socket; front proxy alone on `$PORT`) → pull images + build the branded
   console → `up -d` → wait for MySQL → run migrations/seeding
   (`deploy.sh`, idempotent) → apply SafariDrop parcel flow + tracking
   branding scripts (idempotent) → health-check `http://127.0.0.1:${PORT}/`.
6. **Verify** (Section 5). Toggle **auto-deploy on push** as you prefer
   (on by default for GitHub-connected sites; every push to `main` then deploys).

Data persistence: MySQL data lives in `current/docker/database/mysql/` inside
the site directory and survives deploys (the checkout is pulled in place).
Deleting the site deletes the database with it — back up first (Section 7),
per Ekilie's own warning.

## 5. Verification checklist (first deploy)

- [ ] Deploy log ends with `Deploy complete` and the health check passes
- [ ] `https://<domain>/` loads the **SafariDrop** login screen (red branding);
      hard-refresh once (Cmd/Ctrl+Shift+R) — filenames are hashed, so a stale
      cached bundle is the only reason to see the old build
- [ ] Log in with the admin account; dashboard loads (proves browser → API path)
- [ ] Browser DevTools → Network: `/int/v1/...` calls return 200 on your domain;
      a `wss://<domain>/socketcluster/` websocket connects (see Section 8 if not)
- [ ] Create a test booking end-to-end following `USAGE-GUIDE.md` Appendix D
      (Dar→Dodoma, tracking number issued, walk statuses, customer tracking
      page at `https://<domain>/~/track-order?order=<number>` shows SafariDrop
      branding: red accent, powered-by off)
- [ ] From the Shell tab: `docker compose ps` all Up; `curl -I http://127.0.0.1:${PORT}/` 200;
      confirm `ss -tlnp` shows **only** the front proxy on `$PORT` plus loopback binds (no `0.0.0.0:3306/8000/4200`)

## 6. Updates and rollback

- **Normal update:** push to `main` (or click Deploy). Failed deploys keep the
  previous release serving; the log stays in Deployments history (30 days).
- **Rollback:** Deployments tab → **Redeploy** a previous release (exact frozen
  script + commit). Note: database migrations are forward-only in practice —
  rolling code back below a migration can break; snapshot the DB first (Section 7).
- **Config-only changes** (prices, flow, branding logo) need no deploy at all —
  they are database/UI settings (see USAGE-GUIDE Sections 9/15).
- **Env changes** take effect on next deploy/restart; `APP_KEY`/DB passwords
  must never rotate casually (Section 3).

## 7. Backups (server)

Same command as local (USAGE-GUIDE Section 18), run from the site Shell tab /
SSH in the checkout directory. Keep copies off-server. Take one **before the
first production deploy changes** and before any rollback across migrations.

## 8. Troubleshooting specific to Ekilie

| Symptom | Likely cause / action |
|---|---|
| Deploy fails: `docker: command not found` | Docker isn't installed on this instance yet. Install Docker Engine + Compose v2, then Redeploy (script stops cleanly with this message by design) |
| Site loads but login/API spins or 404s | Console built with wrong public config. Redeploy (script rewrites both config files every deploy); check `current/console/fleetbase.config.json` contains your domain, port `443`, secure `true` |
| Page loads, API works, but realtime/live updates never arrive | WebSocket upgrade through Ekilie nginx → front proxy. Our proxy sends Upgrade headers; verify in DevTools (WS frame) and in the site's **Nginx tab** whether the generated vhost forwards `Upgrade`/`Connection`. If the tab is editable, add them to the `location /` proxy block; if read-only, ask Ekilie support — SocketCluster also falls back to polling, so the app still works, live dots just lag |
| SSL not issuing | DNS A record not yet resolving to this server, or port 80 validation blocked. Wait/retry (platform retries); check the SSL tab status |
| Deploy times out during console build | First-build cost (pulls + Ember prod build). Docker layer cache makes later deploys fast; check the log line it reached. Consider a bigger instance rather than shrinking the build |
| "Port already in use" | A previous stack is still bound. Shell: `docker compose ps`, `pm2 list`; down the old project from the same directory, then redeploy |
| MySQL rejects the app user after a redeploy | `DB_PASSWORD`/`DATABASE_URL` changed. Restore the original value from the Env tab (it must match the password the data directory was initialized with) |
| Tracking page coarse stage says "scheduled" for delivered parcels | Known prebuilt-image limitation; the fixed `TrackingView` from this repo activates on a custom API image build (developer task, see SAFARIDROP-SETUP.md) |
| Database container has no network / app can't resolve `database` | Host port 3306 taken by system MariaDB breaks the endpoint — bind MySQL loopback to **13306** (deploy script default since 2026-12-10); verify with `getent hosts database` in the app container |
| White "starting" screen, zero API calls in server logs | Baked `http://` config + prod runtime-config disabled (`disableRuntimeConfig`) + HTTPS redirect = mixed content. Rebuild with matching scheme; bump console version (cache key); front proxy sends `no-cache` on `/`. Full analysis: STAGING-DEPLOYMENT-RECORD §3.5–3.7 |
| `settings/map` returns 500 | `googleMapsApiKey()` null TypeError when `GOOGLE_MAPS_API_KEY` unset — set any placeholder value (deploy script defaults it); code fix in repo |
| `POST /int/v1/socket/token` 404 | By design while socket auth is disabled. Enable `SOCKETCLUSTER_AUTH_ENABLED=true` (start in `log` mode, then flip to `enforce`) |
| Deploy blocked: "already in progress" | A stale `pending` deployment record (e.g. after a timeout) blocks new ones — cancel it from the Deployments tab, then redeploy |

## 9. Security checklist

- [ ] Only `${PORT}` (front proxy, loopback) + 80/443 (Ekilie nginx) reachable;
      MySQL/Redis/Octane/console/httpd bound to `127.0.0.1` only (deploy script enforces)
- [ ] Secrets only in the Env tab (plain text on disk per Ekilie docs — treat
      instance access as sensitive); never commit `.env` / `docker-compose.override.yml`
- [ ] Public API keys (`flb_live_…`) and personal access tokens are **server-side
      only** — never embed in browser JavaScript or the public website bundle
- [ ] Repo stays private unless intentionally published; GitHub App access reviewed
- [ ] Backups taken and stored off-server (Section 7)
- [ ] Staff accounts: one per person, owner account guarded (USAGE-GUIDE Section 15.3)

## 10. Open items to confirm on first deploy

These are platform behaviours the docs don't fully specify — verify during the
first deploy and tick off here:

- [ ] Docker Engine + Compose v2 presence on a fresh Ekilie instance
- [ ] WebSocket upgrade handling in the generated Ekilie vhost (Section 8)
- [ ] Deploy duration limit vs first-build time on the chosen instance size
- [ ] Whether the Nginx tab is editable for this site (docs differ between pages)
- [ ] Checkout behaviour on redeploy of older releases (data dir untouched?)
