#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
say() { printf '==> %s\n' "$*"; }
die() { printf '[error] %s\n' "$*" >&2; exit 1; }
command -v docker >/dev/null || die 'Docker required'
docker info >/dev/null 2>&1 || die 'Docker daemon not ready'
docker compose version >/dev/null || die 'Docker Compose v2 required'
if [ ! -f .env ]; then
  # No tr|head pipeline: with pipefail that generator can terminate with SIGPIPE/141.
  gen() { od -An -N32 -tx1 /dev/urandom | tr -d ' \n'; }
  umask 077
  ROOT_PW="$(gen)"
  APP_PW="$(gen)"
  PORT="${HTTP_PORT:-8080}"
  MODE="${APP_DEPLOYMENT_MODE:-signed}"
  SITE_HOST="${APP_HOST:-127.0.0.1:${PORT}}"
  cat > .env <<EOF
HTTP_PORT=${PORT}
APP_DEPLOYMENT_MODE=${MODE}
APP_HOST=${SITE_HOST}
LICENSE_HOST=${SITE_HOST}
LICENSE_VERIFY_URL=
LICENSE_PUBLIC_KEY_FILE=/run/secrets/license-public.pem
LICENSE_FILE=/var/lib/wuxianpay/license.json
MYSQL_ROOT_PASSWORD=${ROOT_PW}
MYSQL_DATABASE=zfxt
MYSQL_USER=zfxt
MYSQL_PASSWORD=${APP_PW}
EOF
fi
set -a; . ./.env; set +a
: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD required}"
: "${MYSQL_PASSWORD:?MYSQL_PASSWORD required}"
: "${LICENSE_HOST:?LICENSE_HOST required}"
say 'Prepare runtime storage (no world-write permissions)'
mkdir -p private/bootstrap private/trust www/data www/includes/cache www/includes/logs www/assets/uploads
chmod 700 private/bootstrap
chmod 755 private/trust
for dir in www/data www/includes/cache www/includes/logs; do
  chown -R 1000:1000 "$dir" || die "Set owner uid/gid 1000 for $dir and rerun"
  chmod -R u+rwX,go-rwx "$dir"
done
chown -R 1000:1000 www/assets/uploads || die 'Set upload owner uid/gid 1000 and rerun'
find www/assets/uploads -type d -exec chmod 755 {} +
find www/assets/uploads -type f -exec chmod 644 {} +
say 'Build and initialize'
docker compose build php
docker compose up -d mysql
docker compose run --rm seed
docker compose run --rm seed php -d open_basedir= /opt/security-migrate.php
docker compose up -d php outbox nginx
if [ "${APP_DEPLOYMENT_MODE:-signed}" = self_hosted ]; then
  say 'Self-hosted software mode: no issuer key, signed lease or license renewal required.'
  say 'Login, merchant permissions, payment verification and atomic accounting stay enabled.'
else
if [ ! -s private/trust/license-public.pem ]; then
  say 'Issuer public key pending: place it in private/trust/license-public.pem.'
fi
say 'Strict license validation is enabled. Import an issuer-signed lease before opening the site.'
say 'Example: docker compose cp signed-license.json php:/tmp/license-import.json'
say '         docker compose exec -u www-data php php /var/www/html/apply-license.php --import /tmp/license-import.json'
say 'Then remove /tmp/license-import.json in the PHP container.'
fi
say 'Use an HTTPS reverse proxy. The application port is bound to loopback only.'
say 'Bootstrap credentials: private/bootstrap/INSTALL-CREDENTIALS.txt (not printed to logs).'
say 'Upgrade collectors to v2 and rotate existing callback keys before enabling mepay.'
