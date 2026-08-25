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

# Ports/base URLs are configurable so this health check can run against a
# non-default deployment (e.g. alongside another Moodle on :8080).
HTTP_PORT="${HTTP_PORT:-8080}"
FRONTEND_PORT="${FRONTEND_PORT:-5173}"
BACKEND_BASE="${MOODLE_WWWROOT:-http://localhost:${HTTP_PORT}}"
FRONTEND_BASE="http://localhost:${FRONTEND_PORT}"
# e2e-auth.mjs uses MOODLE_BASE_URL (host-local) to reach the backend.
export MOODLE_BASE_URL="${MOODLE_BASE_URL:-http://127.0.0.1:${HTTP_PORT}}"

PASS_COUNT=0
FAIL_COUNT=0
TEMP_PIDS=()

pass(){ echo "[PASS] $1"; PASS_COUNT=$((PASS_COUNT+1)); }
fail(){ echo "[FAIL] $1" >&2; FAIL_COUNT=$((FAIL_COUNT+1)); }
need(){ if "$@" >/tmp/verify-mvp-last.out 2>/tmp/verify-mvp-last.err; then pass "$*"; else fail "$*"; cat /tmp/verify-mvp-last.err >&2 || true; return 1; fi }
cleanup(){ for pid in "${TEMP_PIDS[@]:-}"; do kill "$pid" >/dev/null 2>&1 || true; done; }
trap cleanup EXIT

sudo service mariadb start >/dev/null 2>&1 || true
sudo service redis-server start >/dev/null 2>&1 || true

if ! curl -fsS "${BACKEND_BASE}/login/index.php" >/dev/null 2>&1; then
  php8.3 -d max_input_vars=5000 -d memory_limit=512M -S 0.0.0.0:"${HTTP_PORT}" -t "$ROOT_DIR/moodle" >/tmp/moodle-health-server.log 2>&1 &
  TEMP_PIDS+=("$!")
  sleep 2
fi
if ! curl -fsS "${FRONTEND_BASE}/login" >/dev/null 2>&1; then
  (cd frontend && npm install >/dev/null)
  (cd frontend && npm run dev -- --port "${FRONTEND_PORT}" >/tmp/frontend-health-server.log 2>&1 & echo $! > /tmp/frontend-health.pid)
  TEMP_PIDS+=("$(cat /tmp/frontend-health.pid)")
  sleep 3
fi

need php8.3 -v
for corefile in moodle/lib/setup.php moodle/login/token.php moodle/admin/cli/install.php moodle/admin/cli/upgrade.php moodle/version.php moodle/mod/customcert/version.php moodle/report/customsql/version.php moodle/local/mvpapi/version.php; do
  [ -s "$corefile" ] && pass "Core/plugin file $corefile" || { fail "Core/plugin file $corefile"; exit 1; }
done
need php8.3 -l moodle/local/mvpapi/classes/external.php
need php8.3 scripts/check-api-contract.php
need php8.3 moodle/admin/cli/cfg.php --name=release
need mysql -u"${MYSQL_USER:-moodle}" -p"${MYSQL_PASSWORD:-moodlepass-change-me}" -h127.0.0.1 -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${MYSQL_DATABASE:-moodle}'"
need redis-cli ping
need curl -fsS "${BACKEND_BASE}/login/index.php"
need curl -fsS "${FRONTEND_BASE}/login"

LANGCFG=$(php8.3 moodle/admin/cli/cfg.php --name=lang)
[ "$LANGCFG" = "fa" ] && pass "Persian language fa" || fail "Persian language fa"
TZCFG=$(php8.3 moodle/admin/cli/cfg.php --name=timezone)
[ "$TZCFG" = "Asia/Tehran" ] && pass "Timezone Asia/Tehran" || fail "Timezone Asia/Tehran"

need php8.3 scripts/verify-checkpoint-1.2.php
need php8.3 scripts/verify-checkpoint-2.1.php
need ./scripts/e2e-checkpoint-2.1.sh
need ./scripts/test-checkpoint-2.2-api.sh
need ./scripts/test-checkpoint-2.3-reporting.sh
need ./scripts/smoke-test-logins.sh
need bash -lc 'cd frontend && npm install >/dev/null && npm run build'
need bash -lc 'cd frontend && npm run test:e2e'

# Explicit route health.
for route in /login /app/student /app/teacher /app/organization /app/admin; do
  code=$(curl -sS -o /dev/null -w '%{http_code}' "${FRONTEND_BASE}${route}")
  [ "$code" = "200" ] && pass "Frontend route ${route}" || fail "Frontend route ${route} HTTP ${code}"
done

if [ "$FAIL_COUNT" -eq 0 ]; then
  echo "[PASS] MVP health check completed: ${PASS_COUNT} checks passed"
  exit 0
else
  echo "[FAIL] MVP health check completed: ${FAIL_COUNT} failures, ${PASS_COUNT} passes" >&2
  exit 1
fi
