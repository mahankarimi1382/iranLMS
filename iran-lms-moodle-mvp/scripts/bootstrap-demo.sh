#!/usr/bin/env bash
set -euo pipefail
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example; review demo credentials before exposing the instance."
fi

./scripts/seed-demo.sh

if [ ! -d frontend/node_modules ]; then
  (cd frontend && npm install)
fi
(cd frontend && npm run build)

./scripts/verify-mvp.sh

echo "Demo bootstrap completed."
echo "Backend:  http://localhost:8080"
echo "Frontend: http://localhost:5173"
