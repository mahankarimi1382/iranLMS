#!/usr/bin/env bash
# Restore the full Moodle core + third-party plugins into ./moodle.
#
# The ~29k Moodle core files are too large to store in this workspace snapshot
# (the initial import was truncated at ~10k files). This script reproducibly
# restores core from the pinned upstream commit, while preserving the
# project-owned additions that are committed in Git:
#
#   moodle/local/mvpapi        (project plugin)
#   moodle/mod/customcert      (third-party plugin, v4.4.13)
#   moodle/report/customsql    (third-party plugin, 2026021600)
#
# Usage:
#   ./scripts/restore-moodle-core.sh
#
# Requires network access to https://github.com.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="$ROOT_DIR/moodle"
MOODLE_REPO="https://github.com/moodle/moodle.git"
MOODLE_BRANCH="MOODLE_405_STABLE"
MOODLE_COMMIT="c7cedd4c4a16d68b42b0db7c357e84764ea525f3"

PRESERVE=(
  "local/mvpapi"
  "mod/customcert"
  "report/customsql"
)

if [ ! -d "$MOODLE_DIR" ]; then
  echo "ERROR: $MOODLE_DIR not found. Run this from the MVP project root." >&2
  exit 1
fi

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

echo "Fetching Moodle core ($MOODLE_BRANCH @ $MOODLE_COMMIT)..."
mkdir -p "$TMP/moodle"
git -C "$TMP/moodle" init -q
git -C "$TMP/moodle" remote add origin "$MOODLE_REPO"
git -C "$TMP/moodle" fetch -q --depth 1 origin "$MOODLE_COMMIT"
git -C "$TMP/moodle" checkout -q FETCH_HEAD

echo "Preserving project-owned additions..."
for p in "${PRESERVE[@]}"; do
  if [ -e "$MOODLE_DIR/$p" ]; then
    mkdir -p "$TMP/preserve/$(dirname "$p")"
    mv "$MOODLE_DIR/$p" "$TMP/preserve/$p"
  fi
done

echo "Replacing truncated tree with full core..."
rm -rf "$MOODLE_DIR"
mkdir -p "$MOODLE_DIR"
tar --exclude='.git' -C "$TMP/moodle" -cf - . | tar -C "$MOODLE_DIR" -xf -

for p in "${PRESERVE[@]}"; do
  if [ -e "$TMP/preserve/$p" ]; then
    mkdir -p "$MOODLE_DIR/$(dirname "$p")"
    mv "$TMP/preserve/$p" "$MOODLE_DIR/$p"
  fi
done

echo "[PASS] Moodle core restored to $MOODLE_COMMIT (release $(grep -oE "4\.[0-9.]+[^']*" "$MOODLE_DIR/version.php" | head -1))"
