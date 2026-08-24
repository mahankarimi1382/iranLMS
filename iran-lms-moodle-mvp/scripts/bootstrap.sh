#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if ! command -v docker >/dev/null 2>&1; then
  echo "ERROR: docker is not installed or is not available in PATH." >&2
  exit 127
fi

if ! docker compose version >/dev/null 2>&1; then
  echo "ERROR: docker compose plugin is not available." >&2
  exit 127
fi

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example. Review credentials before production use."
fi

set -a
# shellcheck disable=SC1091
source .env
set +a

docker compose build
docker compose up -d mariadb redis php nginx

echo "Installing/updating Composer dependencies inside the PHP container..."
docker compose exec -T php composer install --no-interaction --prefer-dist --no-dev --optimize-autoloader

echo "Ensuring Moodle dataroot permissions..."
docker compose exec -T -u root php sh -lc 'mkdir -p /var/moodledata && chown -R www-data:www-data /var/moodledata'

if docker compose exec -T php sh -lc 'test -f /var/www/html/config.php'; then
  echo "Moodle config.php already exists; skipping admin/cli/install.php."
else
  echo "Running non-interactive Moodle CLI installer..."
  docker compose exec -T php php admin/cli/install.php \
    --non-interactive \
    --agree-license \
    --lang="${MOODLE_LANG:-fa}" \
    --wwwroot="${MOODLE_WWWROOT:-http://localhost:8080}" \
    --dataroot=/var/moodledata \
    --dbtype=mysqli \
    --dbhost=mariadb \
    --dbname="${MYSQL_DATABASE:-moodle}" \
    --dbuser="${MYSQL_USER:-moodle}" \
    --dbpass="${MYSQL_PASSWORD:-moodlepass-change-me}" \
    --prefix=mdl_ \
    --fullname="${MOODLE_FULLNAME:-سامانه مدیریت یادگیری سازمانی ایران - MVP}" \
    --shortname="${MOODLE_SHORTNAME:-Iran LMS MVP}" \
    --summary="${MOODLE_SUMMARY:-دموی اولیه LMS سازمانی مبتنی بر Moodle برای بازار ایران}" \
    --adminuser="${MOODLE_ADMIN_USER:-admin}" \
    --adminpass="${MOODLE_ADMIN_PASS:-Admin123!ChangeMe}" \
    --adminemail="${MOODLE_ADMIN_EMAIL:-admin@example.test}"
fi

echo "Applying MVP post-install configuration, Redis cache store, and test users..."
docker compose exec -T php php /opt/project/scripts/postinstall.php

echo "Purging Moodle caches..."
docker compose exec -T php php admin/cli/purge_caches.php

echo "Running login smoke tests..."
./scripts/smoke-test-logins.sh

echo "Done. Moodle should be available at ${MOODLE_WWWROOT:-http://localhost:8080}"
