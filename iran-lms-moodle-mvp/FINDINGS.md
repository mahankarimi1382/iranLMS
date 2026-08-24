# FINDINGS — Checkpoint 4.0 Full Technical & Security Audit

Date: 2026-08-24

## Critical

### C-01 — Current Moodle code tree is incomplete / runtime is not verifiable

- Evidence: `moodle/lib/setup.php`, `moodle/login/token.php`, `moodle/admin/cli/upgrade.php`, `moodle/mod/customcert/version.php`, and `moodle/report/customsql/version.php` are missing in the current workspace snapshot.
- Evidence command output captured during audit: PHP cannot load `moodle/config.php` because it requires missing `moodle/lib/setup.php`.
- Impact: Moodle backend cannot run; Moodle CLI, Web Services, plugins and seed/health scripts cannot be trusted in the current filesystem state.
- MVP impact: Blocks live demo from this exact current tree until Moodle source/plugins are restored.
- Production impact: Critical blocker.
- Recommendation: restore Moodle core tree at pinned commit `c7cedd4c...`, restore required plugins, and make repository/submodule strategy durable before next phase.

### C-02 — Git repository root is missing in current workspace

- Evidence: `git status` and `git log` return `fatal: not a git repository`.
- Impact: Last checkpoint commits claimed in reports are not verifiable from current root workspace.
- MVP impact: Blocks reliable handoff and reproducibility audit.
- Production impact: Critical blocker for release management.
- Recommendation: re-establish a real Git repository with a robust submodule/vendor strategy; do not rely on transient snapshot state.

## High

### H-01 — `local_mvpapi` service declarations are inconsistent with current implementation

- Evidence: `moodle/local/mvpapi/db/services.php` declares reporting and access functions including `local_mvpapi_get_learner_report`, `local_mvpapi_get_teacher_course_report`, `local_mvpapi_get_organization_report`, and `local_mvpapi_get_access_context`; current `classes/external.php` audit grep only shows older methods and not all declared implementation methods.
- Impact: Even if Moodle core tree were restored, some Web Service calls may fail with `Missing implementation method` unless current plugin code is restored.
- MVP impact: Blocks API/React/reporting flows.
- Production impact: High.
- Recommendation: reconcile `db/services.php`, `classes/external.php`, version.php, and API-CONTRACT.md; add automated contract-vs-implementation test.

### H-02 — Secrets exist in workspace plaintext files

- Evidence: `.env` exists and `artifacts/api/.tokens.env` exists; `.gitignore` excludes them, but they are present in the workspace.
- Impact: Local workspace leak could expose demo passwords/tokens.
- MVP impact: acceptable only for isolated demo sandbox.
- Production impact: High.
- Recommendation: rotate demo tokens/passwords before any wider sharing; keep `.env` out of artifacts; use secret manager for production.

### H-03 — Frontend dependency strategy uses `latest`

- Evidence: `frontend/package.json` uses `latest` for Vite, React, React Router, TypeScript and plugin.
- Impact: Builds are not reproducible over time despite package-lock in current workspace.
- MVP impact: Medium/high for repeatability.
- Production impact: High.
- Recommendation: pin semver versions, commit lockfile, use `npm ci` in CI.

## Medium

### M-01 — Browser-level E2E not implemented

- Evidence: Previous evidence relies on API/HTTP/build tests; no Playwright/Cypress screenshots or DOM assertions.
- Impact: UI claims are weaker than backend/API claims.
- Recommendation: next checkpoint should add Playwright browser E2E.

### M-02 — Native/Hybrid demo runtime is not production-grade

- Evidence: PHP built-in server and Vite dev server used.
- Impact: not suitable for production.
- Recommendation: introduce nginx/php-fpm and static frontend hosting in hardening phase.

### M-03 — Token storage in React localStorage

- Evidence: `frontend/src/auth/AuthContext.tsx` uses localStorage.
- Impact: XSS can steal token.
- Recommendation: production auth design required.

### M-04 — Moodle cron not production configured

- Evidence: completion aggregation uses scripts in demo.
- Impact: scheduled tasks/completion/email/reporting may not run automatically.
- Recommendation: configure cron/systemd timer.

## Low / Info

### L-01 — Jalali calendar remains unresolved

- Non-blocker for backend MVP; important for Iran localization.

### L-02 — Reporting PDF export absent

- Not required for MVP because JSON/CSV exist.

### L-03 — Admin user management UI is MVP-level

- Admin screens use summary/report data, not full CRUD.
