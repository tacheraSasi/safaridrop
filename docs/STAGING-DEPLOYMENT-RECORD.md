# Staging deployment record & production redo runbook

Everything that happened deploying SafariDrop to the **staging** Ekilie server,
every problem hit and how it was fixed, plus the exact checklist to redo it on
production. Written so production setup is a copy-the-steps exercise, not a
rediscovery.

Related: `DEPLOY-EKILIE.md` (target architecture), `USAGE-GUIDE.md` (operations),
`SAFARIDROP-SETUP.md` (branding/config), GitHub issues #1–#6 in
`tacheraSasi/safaridrop`.

## 1. Staging environment inventory (as built, 2026-12-10)

| Item | Value |
|---|---|
| Ekilie account | tacherasasi@gmail.com |
| Server | `ekilie-1` (VPS id 9), 109.199.119.13, 4 vCPU / 8 GB / 76.8 GB, agent connected |
| Ekilie site | id 12, name `safaridrop`, port **3000**, framework `docker` |
| Public URL | http://safaridrop-109-199-119-13.sslip.io (auto-issued cert → 301 to HTTPS) |
| Repo | https://github.com/tacheraSasi/safaridrop (made **public** for clone-without-App), branch `main` |
| Auto-deploy | off (`auto_deploy:false`), no deploy on create (`deploy_now:false`) |
| Access | SSH as `root@109.199.119.13` (key auth from operator Macs) |
| Checkout | `/opt/ekilie/sites/safaridrop/current` |
| Containers | project `current-*`: console, httpd, application, queue, scheduler, socket, database, cache, frontproxy |
| Host ports (loopback only) | frontproxy `127.0.0.1:3000` (Ekilie's), console 4200, httpd 8000, socket 38000, **database 13306** |
| Persistent data | MySQL: `current/docker/database/mysql/` · API extensions: Docker volume · OSRM data: `/opt/ekilie/sites/safaridrop/osrm-data/` |
| Onboarding | Done by owner (admin + org). Setup scripts then applied (parcel flow, rates, tracking branding) |
| Company currency | `TZS` (was empty → USD fallback in reports) |

Other tenants' sites also run on this server (system MariaDB on 3306, other
PM2/Laravel sites) — port/resource collisions are real (see issue #4 below).

## 2. Deployment timeline (Ekilie deployment records)

| ID | When (EAT) | Outcome | Notes |
|---|---|---|---|
| 97–99 | 14:01–14:03 | ❌ `git: exit status 128`, never started | Provisioning/clone failures at creation; no stderr surfaced. Later clones worked; exact cause unconfirmed (repo had just been made public) |
| 100 | 14:05 | ❌ failed `exit status 1` | The big first deploy: clone ✓, pulls ✓, Ember build in progress when the **30-min job timeout** killed it |
| 101 | 14:39 | ✅ success (finished ~15:0x EAT) | Dashboard deploy with HTTPS scheme; build continued server-side past the client timeout and completed; site flipped `active` |
| 102–103 | 14:47 | ❌ rejected instantly | API retry attempts collided with still-running 101 ("already in progress") |

Manual SSH completion was also used in between (see issue #3/#4) — the stack
was already running before 101 finished.

## 3. Issue log — symptom → cause → fix

### 3.1 Deploy timed out at 30 minutes
- **Symptom:** `[timeout] job limit 30m0s` during Ember production build; site `error`.
- **Cause:** first-deploy pulls (~3.8 GB API image etc.) + Ember build on 4 shared vCPUs simply exceed the undocumented 30-min job limit.
- **Fix/workaround:** the build process continued server-side after timeout and finished; caches persisted. Redeploys are minutes. **Permanent fix path:** prebuild console image in GitHub Actions and pull it (issue #5). **Redo rule:** pre-pull + pre-build over SSH *before* the first dashboard deploy (Section 5).

### 3.2 Zombie `pending` deployment blocks deploys
- **Symptom:** new deploys rejected "already in progress" pointing at a stale pending record.
- **Fix:** wait for/cancel the pending deployment (Deployments tab → Cancel, or `POST /sites/:id/deployments/:id/cancel`); the record eventually reconciled to failed. Ekilie-side improvement logged separately (auto-reconcile on timeout).

### 3.3 Database container with no network (3306 collision)
- **Symptom:** app containers can't resolve `database` ("Temporary failure in name resolution"); `docker inspect` shows database container with **empty Networks `{}`**; `docker network connect` fails `address already in use … 127.0.0.1:3306`.
- **Cause:** the host's system MariaDB (other Ekilie sites) already binds `127.0.0.1:3306`. Our loopback publish collided, endpoint programming failed silently.
- **Fix:** bind SafariDrop MySQL to `127.0.0.1:13306:3306` (deploy script template updated + server override). Recreate database container, verify `getent hosts database` inside application.
- **Redo rule:** always use 13306 for the MySQL host bind; check `ss -tlnp` for 4200/8000/38000/$PORT conflicts too.

### 3.4 Half-started stack after timeout kill
- **Symptom:** console/socket/cache `Up`, everything else `Created` forever; no compose process.
- **Fix:** `docker compose --profile ekilie up -d` over SSH (images already built/pulled — seconds), then grant + migrations (below).

### 3.5 Mixed-content white screen (baked HTTP config)
- **Symptom:** blank "starting" page; browser console: blocked `http://…` calls; server logs show JS loads but **zero** API calls arrive.
- **Cause (two layers):** (a) first build baked `http://` API/socket URLs (sslip http scheme at the time); (b) **`disableRuntimeConfig` defaults to true in production** (`console/config/environment.js`), so `fleetbase.config.json` edits are *ignored* in prod builds — only baked env counts. Ekilie meanwhile 301-redirects HTTP→HTTPS (it auto-issues certs even for sslip.io, contrary to docs), so every baked `http://` call is blocked.
- **Fix:** rebuild with `SAFARIDROP_SCHEME=https` (deploy script writes matching `.env.production` + runtime config). Verified: bundle contains only `https://` URLs.

### 3.6 Stale runtime-config in localStorage (1 h trap)
- **Symptom:** after fixing server config to HTTPS, returning browsers still used HTTP until cache expiry.
- **Cause:** production runtime config is fetched once then cached in localStorage (`fleetbase_runtime_config`, keyed by app version, 1 h TTL) — moot while runtime config is disabled in prod (3.5), but the same class of trap applies to cached `index.html`.
- **Fixes:** bump console `version` in `console/package.json` per release-ish change (cache key); front proxy sends `no-cache` for `/` (next section). User-side: hard-refresh / clear site data / private window.

### 3.7 Cached `index.html` trapping browsers on old builds
- **Fix:** front proxy `location = /` now sends `Cache-Control: no-cache, no-store, must-revalidate` (live-verified). Hashed assets still cache normally.

### 3.8 Map settings endpoint 500 (all map pages)
- **Symptom:** `GET /int/v1/fleet-ops/settings/map` → 500; Laravel: `SettingController::googleMapsApiKey(): Return value must be of type string, null returned`.
- **Cause:** upstream bug — `config('services.google_maps.api_key', …)` returns `null` (not the default) when `GOOGLE_MAPS_API_KEY` env is unset.
- **Fix (live):** set `GOOGLE_MAPS_API_KEY=not-configured` in the app env (map provider is Leaflet/OSRM; key unused). **Fix (code):** null-coalesce patch in `SettingController.php` (commit `c38fb0c1`, active on custom API image, issue #4).

### 3.9 Socket token 404 spam + socket auth disabled
- **Symptom:** `POST /int/v1/socket/token` 404 ×7 in browser; socket server warns auth OFF (every subscription allowed).
- **Cause:** by design — `SocketToken::enabled()` is false until `SOCKETCLUSTER_AUTH_ENABLED=true` (+ key ≥32 chars); the token endpoint 404s while disabled and the console client falls back to anonymous.
- **Fix applied:** enabled with `SOCKETCLUSTER_AUTH_MODE=log` on API services + socket (tokens now issue; log mode still allows anonymous fallback). **Remaining:** flip mode to `enforce` after confirming realtime works (then unauthenticated subscriptions are refused).

### 3.10 Dashboard widget errors + USD currency
- **Symptom:** revenue/expense widgets "error processing response".
- **Cause:** calls were made during the migration window; endpoints themselves are fine (200, empty data for a new company). Company `currency` was empty → revenue summary fell back to USD.
- **Fix:** set company currency to `TZS` (tinker, one-liner). Widgets show honest zeroes until real orders/payments exist.

### 3.11 Setup scripts ran before onboarding existed (deploy-script flaw)
- **Symptom:** first deploy would abort at `setup-parcel-flow.php` ("No company found") after migrations.
- **Fix:** deploy script now (a) grants sandbox DB privileges *before* `deploy.sh`, (b) treats setup scripts as warn-and-continue pre-onboarding. **Redo sequence is always:** deploy → onboard in browser → setup scripts (or redeploy, which re-runs them idempotently).

### 3.12 OSRM demo server in production path
- **Symptom:** console warning "You are using OSRM's demo server… NOT SUITABLE FOR PRODUCTION" (baked `OSRM_HOST=https://router.project-osrm.org`).
- **Fix in progress:** self-hosted OSRM (Tanzania extract). Download done (675 MB pbf in `/opt/ekilie/sites/safaridrop/osrm-data/`). First prepare attempt failed on a nonexistent image tag (`osrm/osrm-backend:v5.27.1` — verify tags before pinning!); restarted with `:latest` (extract → partition → customize, detached `nohup`, log `/tmp/osrm-prepare.log`).
- **Remaining wiring when graph is ready:** add `osrm` service (data volume, loopback/no host port), front-proxy `location /osrm/ → osrm:8000`, set env `OSRM_HOST=https://<domain>/osrm` in deploy template, rebuild console (baked env — see 3.5), verify route request. Internal-only routing (distance matrix) can use `http://osrm:8000` server-side.

### 3.13 Ekilie API quirks (automation)
- Non-browser User-Agent (Python urllib default) → Cloudflare 403 non-JSON. Use a browser UA.
- Env read/write are **async agent jobs**: `202 {job_id}`; poll `GET /sites/:id/jobs/:jobId`; env content is returned **once** via a one-time secret read on completed `read_env` jobs. Plan polling into any automation.
- Site `status: creating` persists until first *successful* deploy (by design in code) — create-only sites look stuck in the dashboard.
- Assigned port was **3000** (docs claim 4000–9000).
- Auto-SSL **does** issue for sslip.io subdomains (docs say it doesn't) and forces HTTPS redirects — plan schemes accordingly.

### 3.14 Scheduler container "unhealthy" (cosmetic)
- Image healthcheck probes FrankenPHP admin port 2019; the scheduler container runs cron, not Octane. Jobs run fine (logs show tasks DONE). Ignore / hide in prod override if desired.

## 4. Configuration inventory (staging, as-left)

**Ekilie Env tab** (names only — values live there, reveal in dashboard):
`APP_KEY` (never rotate), `DB_ROOT_PASSWORD`, `DB_PASSWORD`, `SAFARIDROP_DOMAIN`, `SAFARIDROP_SCHEME=https`.
Platform-injected: `PORT=3000`, `SITE_NAME`, `HOME`.

**Generated on server by deploy script** (do not hand-edit expectations):
`docker-compose.override.yml` (app env incl. `GOOGLE_MAPS_API_KEY=not-configured`, `SOCKETCLUSTER_AUTH_ENABLED=true`, `…_MODE=log`; loopback binds incl. MySQL **13306**), `.env` (socket auth key, stable), `api/.env` (placeholder), `console/fleetbase.config.json`, `console/environments/.env.production` (both public-URL configs).

**Database state:** migrated + seeded (851 permissions), 1 company (onboarded by owner), currency TZS, Parcel Delivery flow + places/corridors/rates applied, tracking branding applied. Diagnostic PATs were minted during troubleshooting (`diag`/`widget-test` names in `personal_access_tokens`) — delete unused ones in Settings → API tokens when convenient.

## 5. Production redo checklist (copy these steps exactly)

**Phase 0 — before touching Ekilie**
- [ ] Instance sized ≥ Growth (2 vCPU/8 GB), preferably Scale (4/16) for build headroom
- [ ] Domain ready (A record → new server IP) if HTTPS-from-day-one is wanted; else sslip first, custom domain + `SAFARIDROP_SCHEME=https` flip later (note 3.5: scheme must match what TLS actually does — with a custom domain Ekilie redirects to HTTPS, so use `https` from the start)
- [ ] Repo visibility decision: public URL (no GitHub App) **or** private + GitHub App connected
- [ ] Generate secrets: `openssl rand -base64 32` (prefix `base64:`) for `APP_KEY`; `openssl rand -hex 20` ×2 for DB passwords. Store in Env tab only

**Phase 1 — create site (no deploy)**
- [ ] Create site via dashboard or API (`POST /api/v1/vps/:id/sites`): name, `framework:"docker"`, repository URL, `branch:"main"`, `auto_deploy:false`, `deploy_now:false`, `health_check_path:"/"`, `deploy_script:` = current `scripts/ekilie/deploy.sh` from repo
- [ ] Env tab: `SAFARIDROP_DOMAIN`, `SAFARIDROP_SCHEME`, `APP_KEY`, `DB_ROOT_PASSWORD`, `DB_PASSWORD` (+ optional mail/maps keys)
- [ ] Confirm site port from creation response; note `ss -tlnp` on the server — ensure 13306 (chosen MySQL bind) is free

**Phase 2 — warm the cache over SSH (beats the 30-min limit)**
- [ ] SSH in; `cd /opt/ekilie/sites/safaridrop/current` (after first clone — if the checkout doesn't exist yet, do a dashboard **Sync** first, which clones without deploying)
- [ ] Pre-pull: `docker compose --profile ekilie pull` (detached `nohup` + log tail if slow)
- [ ] Pre-build console: `docker compose build console` (detached; ~10–20 min on 4 vCPU, no Ekilie job limit over SSH)
- [ ] Prepare OSRM data in parallel if self-hosting: download Geofabrik Tanzania pbf → `osrm-extract/partition/customize` with a **verified** `osrm/osrm-backend` tag (check `docker manifest inspect` first — v5.27.1 does not exist; `:latest` used on staging)

**Phase 3 — deploy**
- [ ] Dashboard **Deploy** (or API `POST /sites/:id/deploy` with the repo script). Expected now: mostly cache hits + migrations ≈ well under 30 min
- [ ] If it still times out: check server (`docker ps`, build cache), then finish manually per Phase 4 — the work persists even when the job record doesn't

**Phase 4 — manual completion fallback (SSH, if needed)**
```bash
cd /opt/ekilie/sites/safaridrop/current
export PORT=<assigned port>
docker compose --profile ekilie up -d
docker compose exec -T application getent hosts database   # MUST resolve; if not, check DB container networks + 13306 bind (issue 3.3)
ROOTPW=$(grep -oP 'MYSQL_ROOT_PASSWORD: "\K[^"]+' docker-compose.override.yml)
docker compose exec -T database mysql -uroot -p"$ROOTPW" -e "GRANT ALL PRIVILEGES ON *.* TO 'fleetbase'@'%'; FLUSH PRIVILEGES;"
nohup docker compose exec -T application bash -c "./deploy.sh" > /tmp/migrate.log 2>&1 &   # poll the log; detached survives session drops
```

**Phase 5 — onboard + SafariDrop data setup**
- [ ] Owner completes onboarding wizard at the site URL (admin + org `SafariDrop`)
- [ ] Run setup scripts (idempotent):
  `APPID=$(docker compose ps -q application); for f in setup-parcel-flow.php setup-tracking-branding.php; do docker cp scripts/safaridrop/$f $APPID:/tmp/$f; docker compose exec -T application php /tmp/$f; done`
- [ ] Set company currency `TZS` if empty (tinker one-liner, see 3.10)
- [ ] Socket auth: confirm `/int/v1/socket/token` returns 200 with a session, then flip `SOCKETCLUSTER_AUTH_MODE` env `log → enforce` (redeploy/restart socket+API)

**Phase 6 — verify (do not skip)**
- [ ] `curl -I https://<domain>/` → 200, `Cache-Control: no-cache` on `/`
- [ ] Built bundle contains **no** `http://<domain>` strings: `grep -r "http://<domain>" current-console-1:/usr/share/nginx/html/assets` (safety vs 3.5)
- [ ] WebSocket: `curl -H "Origin: https://<domain>" -H "Upgrade: websocket" … https://<domain>/socketcluster/` → `101`
- [ ] Login → onboarding wizard or dashboard renders; **Settings → Map** opens (no 500); socket/token POST ≠ 404 after login
- [ ] USAGE-GUIDE Appendix D test booking on production URL (quote math, tracking page branding, stage labels)

**Phase 7 — harden & hand over**
- [ ] Real tariff in Service Rates (placeholder warning, issue #3) — **before** any customer quoting
- [ ] Logo upload (Admin → Branding, issue #1), mail/SMS (issue #6), delete diagnostic PATs
- [ ] First off-server DB backup taken + restore path noted (USAGE-GUIDE §18)
- [ ] Update this record with production deltas (domain, port, instance size, deploy duration)

## 6. Open items carried over from staging

- OSRM self-host wiring (graph preparing at time of writing; then service + `/osrm/` route + console rebuild)
- GitHub issues #1–#6 (login branding, prod setup verification, tariff, custom API image, prebuilt console image, notifications)
- Socket auth `log → enforce` flip after realtime verification
- Custom domain + scheme flip if staging sslip URL is retired
- Ekilie platform feedback list (shared with the owner in chat 2026-12-10; not yet filed as Ekilie issues)
