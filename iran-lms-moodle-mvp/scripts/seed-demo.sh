#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [ -f .env ]; then
  set -a
  # shellcheck disable=SC1091
  source .env
  set +a
fi
export REDIS_HOST="${REDIS_HOST:-127.0.0.1}"
export REDIS_PORT="${REDIS_PORT:-6379}"
export REDIS_PREFIX="${REDIS_PREFIX:-mvp_}"

sudo service mariadb start >/dev/null 2>&1 || true
sudo service redis-server start >/dev/null 2>&1 || true

# Ensure DB user/database exists. This is non-destructive.
sudo mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE:-moodle}\` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${MYSQL_USER:-moodle}'@'localhost' IDENTIFIED BY '${MYSQL_PASSWORD:-moodlepass-change-me}';
ALTER USER '${MYSQL_USER:-moodle}'@'localhost' IDENTIFIED BY '${MYSQL_PASSWORD:-moodlepass-change-me}';
CREATE USER IF NOT EXISTS '${MYSQL_USER:-moodle}'@'127.0.0.1' IDENTIFIED BY '${MYSQL_PASSWORD:-moodlepass-change-me}';
ALTER USER '${MYSQL_USER:-moodle}'@'127.0.0.1' IDENTIFIED BY '${MYSQL_PASSWORD:-moodlepass-change-me}';
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE:-moodle}\`.* TO '${MYSQL_USER:-moodle}'@'localhost';
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE:-moodle}\`.* TO '${MYSQL_USER:-moodle}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

# If DB is empty, install using existing config.php and current Moodle tree.
TABLE_COUNT=$(mysql -u"${MYSQL_USER:-moodle}" -p"${MYSQL_PASSWORD:-moodlepass-change-me}" -h127.0.0.1 -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${MYSQL_DATABASE:-moodle}';")
if [ "$TABLE_COUNT" = "0" ]; then
  php8.3 -d max_input_vars=5000 -d memory_limit=512M moodle/admin/cli/install_database.php \
    --agree-license \
    --lang="${MOODLE_LANG:-fa}" \
    --adminuser="${MOODLE_ADMIN_USER:-admin}" \
    --adminpass="${MOODLE_ADMIN_PASS:-Admin123!ChangeMe}" \
    --adminemail="${MOODLE_ADMIN_EMAIL:-admin@example.test}" \
    --fullname="${MOODLE_FULLNAME:-سامانه مدیریت یادگیری سازمانی ایران - MVP}" \
    --shortname="${MOODLE_SHORTNAME:-Iran LMS MVP}" \
    --summary="${MOODLE_SUMMARY:-دموی اولیه LMS سازمانی مبتنی بر Moodle برای بازار ایران}"
fi

php8.3 -d max_input_vars=5000 -d memory_limit=512M moodle/admin/cli/upgrade.php --non-interactive >/dev/null
php8.3 scripts/postinstall.php
php8.3 -d max_input_vars=5000 scripts/setup-checkpoint-1.2.php
php8.3 -d max_input_vars=5000 scripts/setup-checkpoint-2.1.php
php8.3 scripts/mark-golden-path-complete.php
php8.3 scripts/setup-checkpoint-2.2.php
php8.3 scripts/setup-checkpoint-2.3.php
php8.3 scripts/setup-checkpoint-3.1.php
php8.3 moodle/admin/cli/purge_caches.php >/dev/null

echo "[PASS] Seed completed idempotently"
