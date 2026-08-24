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

BASE_URL="${MOODLE_WWWROOT:-http://localhost:8080}"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

login_check() {
  local username="$1"
  local password="$2"
  local cookie="$TMP_DIR/${username}.cookies"
  local loginpage="$TMP_DIR/${username}.login.html"
  local postpage="$TMP_DIR/${username}.post.html"
  local dashpage="$TMP_DIR/${username}.dashboard.html"
  local token

  curl -fsSL -c "$cookie" "$BASE_URL/login/index.php" -o "$loginpage"
  token="$(sed -n 's/.*name="logintoken" value="\([^"]*\)".*/\1/p' "$loginpage" | head -n 1)"

  if [ -z "$token" ]; then
    echo "ERROR: could not extract Moodle logintoken for $username" >&2
    return 1
  fi

  curl -fsSL -b "$cookie" -c "$cookie" \
    -d "anchor=" \
    --data-urlencode "logintoken=$token" \
    --data-urlencode "username=$username" \
    --data-urlencode "password=$password" \
    "$BASE_URL/login/index.php" -o "$postpage"

  if grep -qiE 'loginerrormessage|Invalid login|نام کاربری یا رمز' "$postpage"; then
    echo "ERROR: login failed for $username" >&2
    return 1
  fi

  curl -fsSL -b "$cookie" "$BASE_URL/my/" -o "$dashpage"
  if grep -qiE 'logout|خروج|Dashboard|میز کار|my/courses.php|user/menu' "$dashpage"; then
    echo "OK: login smoke test passed for $username"
  else
    echo "ERROR: dashboard check failed for $username" >&2
    return 1
  fi
}

login_check "${MOODLE_ADMIN_USER:-admin}" "${MOODLE_ADMIN_PASS:-Admin123!ChangeMe}"
login_check "${MOODLE_TEACHER_USER:-teacher1}" "${MOODLE_TEACHER_PASS:-Teacher123!ChangeMe}"
login_check "${MOODLE_LEARNER_USER:-learner1}" "${MOODLE_LEARNER_PASS:-Learner123!ChangeMe}"
