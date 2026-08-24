# PROJECT STATUS — Iran LMS Moodle MVP

Last updated: 2026-08-24 (Asia/Tehran)

## آخرین Checkpoint

**Checkpoint 4.1 — Repository & Runtime Stabilization**

**وضعیت:** کامل / PASS.

در پاسخ به Audit قبلی، workspace فعلی restore و تثبیت شد. Moodle core از upstream رسمی به commit پین‌شده قبلی برگردانده شد، پلاگین‌ها restore شدند، `local_mvpapi` با `services.php` سازگار شد، Git root جدید ایجاد شد، seed دوبار اجرا شد، و health check نهایی با 31 PASS انجام شد.

## نسخه‌ها و مسیرها

| مورد | مقدار |
|---|---|
| OS | Debian GNU/Linux 13 (trixie) |
| Moodle release | 4.5.13+ (Build: 20260818) |
| Moodle commit | c7cedd4c4a16d68b42b0db7c357e84764ea525f3 |
| PHP | 8.3.33 |
| MariaDB | 11.8.6 |
| Redis | 8.0.2 |
| Moodle path | `/home/user/iran-lms-moodle-mvp/moodle` |
| moodledata path | `/home/user/iran-lms-moodledata` |
| React path | `/home/user/iran-lms-moodle-mvp/frontend` |
| Backend URL | `http://localhost:8080` |
| Frontend URL | `http://localhost:5173` |

## Restored Moodle core

Restored from official Moodle GitHub:

```text
branch: MOODLE_405_STABLE
commit: c7cedd4c4a16d68b42b0db7c357e84764ea525f3
release: 4.5.13+ (Build: 20260818)
```

Verified files:

- `moodle/lib/setup.php`
- `moodle/login/token.php`
- `moodle/admin/cli/install.php`
- `moodle/admin/cli/upgrade.php`
- `moodle/version.php`

## Restored plugins

| Plugin | Version |
|---|---|
| `mod_customcert` | 4.4.13 / `2024042221` |
| `report_customsql` | `2026021600` |
| `local_mvpapi` | 0.3.0 / `2026082402` |

## API / local_mvpapi

Added checker:

```bash
php8.3 scripts/check-api-contract.php
```

Result:

```text
[PASS] local_mvpapi service declarations match implementation: 11 functions
```

## Seed / Demo

Primary scripts:

- `scripts/seed-demo.sh`
- `scripts/bootstrap-demo.sh`
- `scripts/verify-mvp.sh`

Seed was executed twice and object counts remained stable:

```text
users=3
org_categories=2
courses=1
cohorts=2
groups=1
pages=1
customcerts=1
issues=1
```

## Health check

Command:

```bash
./scripts/verify-mvp.sh
```

Final result:

```text
[PASS] MVP health check completed: 31 checks passed
```

Health check now includes:

- Moodle core files
- plugin files
- PHP syntax
- API contract checker
- Moodle CLI
- DB
- Redis
- Moodle HTTP
- React HTTP
- Persian/timezone
- plugin verification
- Golden Path
- API regression
- Reporting regression
- login smoke tests
- frontend build
- frontend auth E2E

## Git

Previous root Git metadata was absent in the workspace snapshot. A new root Git repository was initialized and the stabilized baseline was committed.

Sensitive files remain ignored:

- `.env`
- `artifacts/api/.tokens.env`
- `frontend/node_modules/`
- `frontend/dist/`

## Evidence

- `CHECKPOINT-4.1-EVIDENCE.md`
- `artifacts/stabilization/verify-mvp-final.log`
- `artifacts/stabilization/check-api-contract.log`
- `artifacts/stabilization/api-regression.log`
- `artifacts/stabilization/reporting-regression.log`
- `artifacts/stabilization/frontend-build.log`
- `artifacts/stabilization/frontend-auth-e2e.log`
- `artifacts/stabilization/smoke-logins.log`
- `artifacts/stabilization/counts-before.txt`
- `artifacts/stabilization/counts-after-1.txt`
- `artifacts/stabilization/counts-after-2.txt`

## Known remaining issues

- Browser automation is still not available; Browser E2E remains for Checkpoint 4.2.
- Runtime is still Native/Hybrid demo-grade, not production deployment.
- Jalali calendar remains unresolved.
- Production hardening is still pending.
