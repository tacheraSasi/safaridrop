#!/bin/bash
# SafariDrop — Ekilie Cloud deploy script (reference copy).
#
# HOW TO USE: Ekilie runs the script saved in the site's Deploy tab from the
# checkout directory (current/) with the dashboard Env values loaded. Paste
# this file's contents into that Deploy tab editor. The copy in git is the
# version-controlled source — keep the two in sync when editing.
#
# Required variables in the Ekilie Env tab (set once, stable across deploys):
#   SAFARIDROP_DOMAIN    e.g. app.safaridrop.co.tz  (custom domain, SSL auto)
#   APP_KEY              base64:<openssl rand -base64 32>   -- generate once with:
#                        openssl rand -base64 32  (prefix the output with "base64:")
#   DB_ROOT_PASSWORD     openssl rand -hex 20  (hex only: it goes into DATABASE_URL)
#   DB_PASSWORD          openssl rand -hex 20
# Optional: MAIL_FROM_ADDRESS, MAIL_HOST/PORT/USERNAME/PASSWORD, GOOGLE_MAPS_API_KEY
# Platform-injected (do not set): PORT, SITE_NAME, HOME
set -e

# Platform loads Env-tab values into this process already; source a written
# .env as a fallback if present (site root or checkout).
[ -f .env ] && set -a && . ./.env && set +a || true
[ -f ../.env ] && set -a && . ../.env && set +a || true

: "${PORT:?PORT not set - the platform assigns it}"
: "${SAFARIDROP_DOMAIN:?Set SAFARIDROP_DOMAIN in the Env tab}"
: "${APP_KEY:?Set APP_KEY in the Env tab (openssl rand -base64 32, prefixed base64:)}"
: "${DB_ROOT_PASSWORD:?Set DB_ROOT_PASSWORD in the Env tab (openssl rand -hex 20)}"
: "${DB_PASSWORD:?Set DB_PASSWORD in the Env tab (openssl rand -hex 20)}"

# Public scheme: https with a custom domain (auto SSL), http for the
# certificate-less sslip.io hostname used in testing.
SCHEME="${SAFARIDROP_SCHEME:-https}"
if [ "$SCHEME" = "https" ]; then SOCK_PORT=443; SOCK_SECURE=true; else SOCK_PORT=80; SOCK_SECURE=false; fi

if ! command -v docker >/dev/null 2>&1; then
  echo "ERROR: docker not found on this instance."
  echo "Install Docker + Compose v2 on the server first (Shell tab / docs/DEPLOY-EKILIE.md), then redeploy."
  exit 1
fi
docker compose version >/dev/null

# Stable socket-auth key for Compose substitution (persisted in checkout .env).
mkdir -p api
[ -f .env ] || touch .env
if ! grep -q '^SOCKETCLUSTER_AUTH_KEY=' .env; then
  printf 'SOCKETCLUSTER_AUTH_KEY=%s\n' "$(openssl rand -hex 32)" >> .env
fi
# api/.env is bind-mounted by Compose; it must exist as a file.
[ -f api/.env ] || printf '# SafariDrop server overrides (values come from docker-compose.override.yml)\n' > api/.env

# Console public URLs: runtime config (mounted over the built bundle) AND the
# baked production env must both point at the public domain, same-origin.
cat > console/fleetbase.config.json <<JSON
{
    "API_HOST": "${SCHEME}://${SAFARIDROP_DOMAIN}",
    "SOCKETCLUSTER_HOST": "${SAFARIDROP_DOMAIN}",
    "SOCKETCLUSTER_PORT": "${SOCK_PORT}",
    "SOCKETCLUSTER_SECURE": "${SOCK_SECURE}"
}
JSON

cat > console/environments/.env.production <<EOF
API_HOST=${SCHEME}://${SAFARIDROP_DOMAIN}
API_NAMESPACE=int/v1
API_SECURE=${SOCK_SECURE}
SOCKETCLUSTER_PATH=/socketcluster/
SOCKETCLUSTER_HOST=${SAFARIDROP_DOMAIN}
SOCKETCLUSTER_SECURE=${SOCK_SECURE}
SOCKETCLUSTER_PORT=${SOCK_PORT}
OSRM_HOST=https://router.project-osrm.org
EOF

# Production Compose override generated from the stable Env-tab secrets.
# Loopback-bind every base-Compose host port except the front proxy, which
# alone publishes the platform $PORT. MySQL/Redis/Octane are never public.
cat > docker-compose.override.yml <<YAML
services:
  application:
    environment:
      APP_KEY: "${APP_KEY}"
      GOOGLE_MAPS_API_KEY: "${GOOGLE_MAPS_API_KEY:-not-configured}"
      SOCKETCLUSTER_AUTH_ENABLED: "${SOCKETCLUSTER_AUTH_ENABLED:-true}"
      SOCKETCLUSTER_AUTH_MODE: "${SOCKETCLUSTER_AUTH_MODE:-log}"
      APP_NAME: "SafariDrop"
      APP_URL: "${SCHEME}://${SAFARIDROP_DOMAIN}"
      CONSOLE_HOST: "${SCHEME}://${SAFARIDROP_DOMAIN}"
      ENVIRONMENT: "production"
      APP_DEBUG: "false"
      DATABASE_URL: "mysql://fleetbase:${DB_PASSWORD}@database/fleetbase"
      SESSION_DOMAIN: "${SAFARIDROP_DOMAIN}"
      FRONTEND_HOSTS: "${SAFARIDROP_DOMAIN}"
      MAIL_FROM_NAME: "SafariDrop"
      MAIL_FROM_ADDRESS: "${MAIL_FROM_ADDRESS:-hello@${SAFARIDROP_DOMAIN}}"
      SOCKETCLUSTER_ORIGIN: "${SCHEME}://${SAFARIDROP_DOMAIN}"
  queue:
    environment:
      APP_KEY: "${APP_KEY}"
      GOOGLE_MAPS_API_KEY: "${GOOGLE_MAPS_API_KEY:-not-configured}"
      SOCKETCLUSTER_AUTH_ENABLED: "${SOCKETCLUSTER_AUTH_ENABLED:-true}"
      SOCKETCLUSTER_AUTH_MODE: "${SOCKETCLUSTER_AUTH_MODE:-log}"
      APP_NAME: "SafariDrop"
      APP_URL: "${SCHEME}://${SAFARIDROP_DOMAIN}"
      CONSOLE_HOST: "${SCHEME}://${SAFARIDROP_DOMAIN}"
      ENVIRONMENT: "production"
      APP_DEBUG: "false"
      DATABASE_URL: "mysql://fleetbase:${DB_PASSWORD}@database/fleetbase"
      SESSION_DOMAIN: "${SAFARIDROP_DOMAIN}"
      MAIL_FROM_NAME: "SafariDrop"
      MAIL_FROM_ADDRESS: "${MAIL_FROM_ADDRESS:-hello@${SAFARIDROP_DOMAIN}}"
      SOCKETCLUSTER_ORIGIN: "${SCHEME}://${SAFARIDROP_DOMAIN}"
  scheduler:
    environment:
      APP_KEY: "${APP_KEY}"
      GOOGLE_MAPS_API_KEY: "${GOOGLE_MAPS_API_KEY:-not-configured}"
      SOCKETCLUSTER_AUTH_ENABLED: "${SOCKETCLUSTER_AUTH_ENABLED:-true}"
      SOCKETCLUSTER_AUTH_MODE: "${SOCKETCLUSTER_AUTH_MODE:-log}"
      APP_NAME: "SafariDrop"
      APP_URL: "${SCHEME}://${SAFARIDROP_DOMAIN}"
      CONSOLE_HOST: "${SCHEME}://${SAFARIDROP_DOMAIN}"
      ENVIRONMENT: "production"
      APP_DEBUG: "false"
      DATABASE_URL: "mysql://fleetbase:${DB_PASSWORD}@database/fleetbase"
      SESSION_DOMAIN: "${SAFARIDROP_DOMAIN}"
      MAIL_FROM_NAME: "SafariDrop"
      MAIL_FROM_ADDRESS: "${MAIL_FROM_ADDRESS:-hello@${SAFARIDROP_DOMAIN}}"
      SOCKETCLUSTER_ORIGIN: "${SCHEME}://${SAFARIDROP_DOMAIN}"
  socket:
    environment:
      SOCKETCLUSTER_OPTIONS: '{"origins":"${SCHEME}://${SAFARIDROP_DOMAIN}:*"}'
      SOCKETCLUSTER_AUTH_ENABLED: "${SOCKETCLUSTER_AUTH_ENABLED:-true}"
      SOCKETCLUSTER_AUTH_MODE: "${SOCKETCLUSTER_AUTH_MODE:-log}"
    ports: !override
      - "127.0.0.1:38000:8000"
  database:
    # 13306: Ekilie hosts run a system MariaDB on 127.0.0.1:3306 already;
    # binding 3306 here breaks this container's network endpoint entirely.
    ports: !override
      - "127.0.0.1:13306:3306"
    environment:
      MYSQL_ROOT_PASSWORD: "${DB_ROOT_PASSWORD}"
      MYSQL_DATABASE: "fleetbase"
      MYSQL_USER: "fleetbase"
      MYSQL_PASSWORD: "${DB_PASSWORD}"
      MYSQL_ALLOW_EMPTY_PASSWORD: "no"
  httpd:
    ports: !override
      - "127.0.0.1:8000:80"
  console:
    ports: !override
      - "127.0.0.1:4200:4200"
YAML

echo "Pulling images and building console (branded production build)..."
docker compose --profile ekilie pull || true
docker compose --profile ekilie up -d --build

echo "Waiting for database..."
for i in $(seq 1 60); do
  if docker compose exec -T database mysqladmin -uroot -p"${DB_ROOT_PASSWORD}" ping >/dev/null 2>&1; then
    echo "Database ready."
    break
  fi
  sleep 3
done

echo "Granting sandbox DB privileges for the app user (needed by sandbox:migrate)..."
docker compose exec -T database mysql -uroot -p"${DB_ROOT_PASSWORD}" \
  -e "GRANT ALL PRIVILEGES ON *.* TO 'fleetbase'@'%'; FLUSH PRIVILEGES;"

echo "Running migrations and seeding (idempotent)..."
docker compose exec -T application bash -c "./deploy.sh"

echo "Applying SafariDrop parcel flow + tracking branding (idempotent; needs onboarding first)..."
APP_ID=$(docker compose ps -q application)
for f in setup-parcel-flow.php setup-tracking-branding.php; do
  docker cp "scripts/safaridrop/${f}" "${APP_ID}:/tmp/${f}"
  docker compose exec -T application php "/tmp/${f}" || \
    echo "WARN: ${f} skipped (no company yet - complete console onboarding, then redeploy or run it manually)"
done

echo "Health check via the site port..."
curl -fs "http://127.0.0.1:${PORT}/" >/dev/null && echo "OK: http://127.0.0.1:${PORT}/ responds"

echo "Deploy complete: ${SCHEME}://${SAFARIDROP_DOMAIN} (console), API and socket same-origin."
