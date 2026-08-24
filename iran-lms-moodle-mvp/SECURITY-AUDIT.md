# SECURITY-AUDIT — Checkpoint 4.0

Date: 2026-08-24

## Scope

Reviewed current workspace files, checkpoint evidence, Moodle/local_mvpapi code shape, React frontend, scripts, config, artifacts and available runtime checks. No destructive changes were performed.

## Severity findings

### CRITICAL — Current backend filesystem cannot run Moodle

- Finding: Required Moodle core files are missing from the current workspace snapshot.
- Evidence: `moodle/lib/setup.php`, `moodle/login/token.php`, `moodle/admin/cli/upgrade.php` missing; PHP fatal when requiring `moodle/config.php`.
- Impact: Auth/API/security controls cannot be verified live from current backend code.
- Recommendation: restore Moodle source at pinned commit and rerun security tests.

### HIGH — Workspace contains plaintext secrets/tokens

- Finding: `.env` and `artifacts/api/.tokens.env` exist in workspace.
- Evidence: audit listed both files. `.gitignore` excludes them, but presence in workspace is still sensitive.
- Impact: demo credentials and service tokens could leak through file sharing or snapshots.
- Recommendation: rotate tokens before sharing; keep secrets outside workspace; use vault/secret manager for production.

### HIGH — API contract vs implementation drift risk

- Finding: `db/services.php` advertises functions not visible in current `classes/external.php` grep results.
- Impact: Role and reporting API failures can break authorization assumptions.
- Recommendation: add automated check: every `external_services_functions.functionname` maps to a real class method and is covered by tests.

### HIGH — Production transport/security not ready

- Finding: Demo uses HTTP, PHP built-in server, Vite dev server.
- Impact: Tokens travel over HTTP in local/demo mode; no security headers/reverse proxy/rate limits.
- Recommendation: HTTPS, reverse proxy, HSTS/security headers, production static frontend hosting, secure cookie/session/token policy.

### MEDIUM — React token storage uses localStorage

- Finding: `AuthContext` stores session in localStorage.
- Impact: XSS would expose token.
- MVP impact: acceptable for isolated MVP demo.
- Recommendation: production auth redesign; consider short-lived tokens, refresh/revoke model, HttpOnly cookie through BFF/API gateway.

### MEDIUM — Custom SQL/reporting plugin risk

- Finding: `report_customsql` exists and can execute administrator-defined SQL reports.
- Impact: If permissions are misconfigured, data exposure or unsafe SQL risk.
- Recommendation: restrict query definition to admins, audit queries, avoid granting report definition to teachers/org managers.

### MEDIUM — Browser E2E missing

- Finding: UI security boundaries are tested by scripts/API, not real browser DOM flows.
- Impact: UI route guard regressions may be missed.
- Recommendation: add Playwright tests for login, route denial, logout, token invalidation.

### MEDIUM — No rate limiting/brute force protection explicitly verified

- Finding: Moodle login/token endpoint used, but no infrastructure rate limiting verified.
- Impact: credential stuffing risk in production.
- Recommendation: reverse proxy rate limits, Moodle auth policies, monitoring.

### LOW — Error details may expose Moodle internals

- Finding: Moodle REST errors expose exception class names/errorcodes.
- Impact: acceptable for dev; reduce detail in production where possible.

## Authentication audit

- Implemented: Moodle token auth through `/login/token.php` and `mvp_api` service.
- Verified historically: admin/teacher/learner token and login flows in evidence.
- Current runtime: not verifiable due missing Moodle core files.
- Risk: token storage and transport are not production-grade.

## Authorization audit

- Design uses Moodle capabilities and `local_mvpapi` object checks.
- Historical tests cover learner/teacher/admin/org manager IDOR scenarios.
- Current implementation drift must be resolved before trusting authorization.

## Frontend security

- Route guards exist.
- Backend remains source of authorization.
- No direct DB access.
- No obvious use of dangerouslySetInnerHTML in reviewed architecture; full static scan recommended.
- localStorage token is the main frontend risk.

## Infrastructure security

- Current demo ports: 5173 frontend dev, MariaDB/Redis local/169.254 bindings observed historically/currently, no backend 8080 at audit moment.
- No HTTPS.
- No production process manager.
- No explicit backup/restore automation beyond demo backups/artifacts.

## Security verdict

MVP security design is acceptable for a local demo **only after restoring the missing Moodle tree and verifying tests again**. It is **not production-ready**. Current workspace state is **security-unverifiable for backend** due missing core files.
