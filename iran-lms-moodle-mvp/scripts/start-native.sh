#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

sudo service mariadb start
sudo service redis-server start

exec php8.3 \
  -d max_input_vars=5000 \
  -d memory_limit=512M \
  -d post_max_size=128M \
  -d upload_max_filesize=128M \
  -S 0.0.0.0:${HTTP_PORT:-8080} \
  -t "$ROOT_DIR/moodle"
