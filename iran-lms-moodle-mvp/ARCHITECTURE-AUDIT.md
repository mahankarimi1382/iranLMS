# ARCHITECTURE-AUDIT — Checkpoint 4.0

## Current intended architecture

```text
React Frontend (Vite, TypeScript, React Router)
  -> Moodle Web Services REST
  -> mvp_api service
  -> local_mvpapi custom functions
  -> Moodle Core APIs / Moodle DB
  -> MariaDB + Redis
```

## What exists

- `frontend/` React app with auth, role routing, dashboards and API client.
- `moodle/local/mvpapi` plugin directory.
- Moodle configuration and partial/full Moodle source tree, but current tree is missing critical core files.
- Scripts for seed, bootstrap, health check, tests.
- Docker artifacts retained but not current runtime.
- Documentation and checkpoint evidence.

## Good design choices

- React does not connect to DB directly.
- Moodle remains source of truth for LMS entities.
- `local_mvpapi` is isolated as a local plugin rather than modifying Moodle core.
- `API-CONTRACT.md` creates a boundary for future frontend/backend evolution.
- Role and organization logic is centralized in backend API rather than hardcoded in React.
- Seed scripts aim to be idempotent and non-destructive.

## Architecture concerns

1. Current filesystem is not a stable release artifact.
   - Missing Moodle core/plugin files break runtime.
2. Root Git repository missing at audit start.
   - The current project is not reliably versioned in this snapshot.
3. React is still tightly coupled to Moodle REST quirks.
   - Custom API data is a JSON string envelope.
   - Moodle errors return HTTP 200.
4. Organization model is Moodle-specific.
   - Course categories, cohorts, groups, profile fields encode business domain.
5. Reporting logic is inside Moodle plugin.
   - Reasonable for MVP, but not ideal for scalable analytics.
6. Runtime architecture is demo-only.
   - PHP built-in server and Vite dev server are not production deployment.

## Separation of concerns

- Frontend: presentation, routing, auth state.
- API client: handles Moodle REST quirks.
- local_mvpapi: BFF-like normalization and authorization checks.
- Moodle core: LMS data and capabilities.

This is acceptable for MVP. For production, introduce a formal BFF/API gateway or harden `local_mvpapi` heavily.

## What should remain in Moodle for now

- Course/activity/enrollment/completion core LMS behavior.
- Custom certificate generation until a replacement is designed.
- Moodle authentication unless an identity strategy is chosen.
- Plugin-based MVP API until frontend contract stabilizes.

## What may move later

- Organization domain model.
- Reporting/analytics aggregation.
- API contract facade/BFF.
- Certificate registry/verification if Moodle is eventually replaced.

## Architecture verdict

Architecturally sound for MVP demo **in design**, but current codebase snapshot has release integrity problems. Stabilize repository/source tree before any .NET or production architecture work.
