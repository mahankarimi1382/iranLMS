# FRONTEND-AUDIT — Checkpoint 4.0

## Existing frontend

- Path: `frontend/`
- Stack: React, Vite, TypeScript, React Router.
- Key files:
  - `src/api/moodleClient.ts`
  - `src/auth/AuthContext.tsx`
  - `src/routes/ProtectedRoute.tsx`
  - `src/components/AppShell.tsx`
  - `src/pages/LearnerPages.tsx`
  - `src/pages/TeacherPages.tsx`
  - `src/pages/OrganizationPages.tsx`
  - `src/pages/AdminPages.tsx`

## Verified during audit

- Frontend source files exist.
- `package.json` exists.
- Current `npm run build` fails without `npm install` because `node_modules` are absent in the snapshot; this is expected if dependencies are excluded, but it means fresh build requires install first.

## Functional status by interface

| Interface | Status | Evidence basis | Notes |
|---|---|---|---|
| Student | Partial / claimed | Source files and prior evidence | Current live data cannot be verified because backend broken |
| Teacher | Partial / claimed | Source files and prior evidence | CSV UI exists in source/evidence |
| Organization | Partial / claimed | Source files and prior evidence | Depends on `local_mvpapi_get_organization_report` |
| Admin | Partial / claimed | Source files and prior evidence | Admin user management is summary-level |

## Route guards

- `ProtectedRoute` exists.
- AuthContext and canRoleAccess design exist.
- Frontend route guards are client-side only; backend authorization must remain source of truth.

## API integration

- API client handles:
  - base URL from env
  - token requests
  - Moodle REST errors with HTTP 200
  - custom `data` JSON string parsing
  - timeout/network errors

## UI/UX

- RTL direction in CSS.
- Persian labels.
- Cards/tables/progress/badges.
- Loading, error, empty components.
- Responsive breakpoints.

## Gaps

1. No browser automation.
2. No visual screenshot evidence in current audit.
3. Token in localStorage.
4. UI production polish incomplete.
5. Some pages are MVP summaries, not full admin/product features.
6. Build requires `npm install`; dependencies use `latest` and should be pinned.

## Frontend verdict

Frontend is structurally present and consistent with MVP claims, but current runtime cannot be fully verified because backend is broken and browser E2E is missing. Status: **MVP UI source complete, runtime verification currently partial/unverified**.
