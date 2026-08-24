# Checkpoint 4.1 Evidence — Repository & Runtime Stabilization

Date: 2026-08-24 (Asia/Tehran)

## Phase 1 — Initial inspection

Initial audit confirmed the current workspace was broken before restore:

```text
MISSING moodle/lib/setup.php
MISSING moodle/login/token.php
MISSING moodle/admin/cli/install.php
MISSING moodle/admin/cli/upgrade.php
OK moodle/config.php
OK moodle/version.php
MISSING moodle/mod/customcert/version.php
MISSING moodle/report/customsql/version.php
MISSING .git
```

The root Git repository was not recoverable from the snapshot, so a new root repository was initialized after restoring pinned sources.

## Phase 2 — Moodle core restoration

Restored Moodle from official upstream GitHub source:

```text
Repository: https://github.com/moodle/moodle.git
Branch: MOODLE_405_STABLE
Pinned commit: c7cedd4c4a16d68b42b0db7c357e84764ea525f3
Release: 4.5.13+ (Build: 20260818)
```

Verified restored files:

```text
OK moodle/lib/setup.php
OK moodle/login/token.php
OK moodle/admin/cli/install.php
OK moodle/admin/cli/upgrade.php
OK moodle/version.php
```

## Phase 3 — Plugin restoration

Restored plugin sources:

```text
mod_customcert: official GitHub tag v4.4.13, versiondb 2024042221
report_customsql: official GitHub main matching versiondb 2026021600
local_mvpapi: restored from project implementation and reconciled with services.php
```

Verified plugin files:

```text
OK moodle/mod/customcert/version.php
OK moodle/report/customsql/version.php
OK moodle/local/mvpapi/version.php
OK moodle/local/mvpapi/db/services.php
OK moodle/local/mvpapi/classes/external.php
```

## Phase 4 — local_mvpapi consistency

New checker:

```text
scripts/check-api-contract.php
```

Executed:

```text
php8.3 scripts/check-api-contract.php
[PASS] local_mvpapi service declarations match implementation: 11 functions
```

The checker validates that every function declared in `moodle/local/mvpapi/db/services.php` has:

- class exists
- static method exists
- `<method>_parameters` exists
- `<method>_returns` exists

## Phase 5 — Runtime / DB / Redis

Runtime packages restored/verified:

```text
PHP 8.3.33
MariaDB 11.8.6
Redis 8.0.2
Node v20.20.2
npm 10.8.2
Composer 2.8.8
```

DB was not destructively reset. The seed script only installs Moodle DB if it is empty.

## Phase 6 — Seed and MVP verification

Executed idempotent seed twice:

```text
./scripts/seed-demo.sh
./scripts/seed-demo.sh
```

Idempotency counts remained stable:

```text
users=3              users=3              users=3
org_categories=2     org_categories=2     org_categories=2
courses=1            courses=1            courses=1
cohorts=2            cohorts=2            cohorts=2
groups=1             groups=1             groups=1
pages=1              pages=1              pages=1
customcerts=1        customcerts=1        customcerts=1
issues=1             issues=1             issues=1
```

## Phase 7 — Frontend dependency reproducibility

`frontend/package.json` dependency versions were pinned instead of `latest`:

```text
@vitejs/plugin-react 6.1.0
vite 8.2.2
typescript 7.0.2
react 19.2.8
react-dom 19.2.8
react-router-dom 7.18.2
@types/react 19.2.18
@types/react-dom 19.2.5
```

Executed:

```text
cd frontend
npm install
npm run build
npm run test:e2e
```

## Phase 8 — Regression tests

Executed and passed:

```text
./scripts/test-checkpoint-2.2-api.sh
./scripts/test-checkpoint-2.3-reporting.sh
./scripts/smoke-test-logins.sh
cd frontend && npm run test:e2e
```

## Phase 9 — Git restoration

Because the previous root Git metadata was not present in the current workspace, a new root Git repository was initialized.

Sensitive files are ignored:

```text
.env
artifacts/api/.tokens.env
frontend/node_modules/
frontend/dist/
```

## Phase 10 — Health check

Executed:

```text
./scripts/verify-mvp.sh
```

Final result:

```text
[PASS] php8.3 -v
[PASS] Core/plugin file moodle/lib/setup.php
[PASS] Core/plugin file moodle/login/token.php
[PASS] Core/plugin file moodle/admin/cli/install.php
[PASS] Core/plugin file moodle/admin/cli/upgrade.php
[PASS] Core/plugin file moodle/version.php
[PASS] Core/plugin file moodle/mod/customcert/version.php
[PASS] Core/plugin file moodle/report/customsql/version.php
[PASS] Core/plugin file moodle/local/mvpapi/version.php
[PASS] php8.3 -l moodle/local/mvpapi/classes/external.php
[PASS] php8.3 scripts/check-api-contract.php
[PASS] php8.3 moodle/admin/cli/cfg.php --name=release
[PASS] Database
[PASS] Redis
[PASS] Moodle HTTP
[PASS] React HTTP
[PASS] Persian language fa
[PASS] Timezone Asia/Tehran
[PASS] Plugins
[PASS] Organization / Golden Path
[PASS] API regression
[PASS] Reporting regression
[PASS] Login smoke tests
[PASS] Frontend build
[PASS] Frontend auth E2E
[PASS] Frontend role routes
[PASS] MVP health check completed: 31 checks passed
```

Full output saved in:

```text
artifacts/stabilization/verify-mvp-final.log
```

## Files changed/added in 4.1

- Restored full `moodle/` tree and required plugins.
- Reconciled `moodle/local/mvpapi` implementation.
- Added `scripts/check-api-contract.php`.
- Updated `scripts/verify-mvp.sh` to include core file checks, PHP syntax check, Moodle CLI, and API contract checker.
- Pinned frontend dependency versions.
- Added stabilization artifacts under `artifacts/stabilization/`.
