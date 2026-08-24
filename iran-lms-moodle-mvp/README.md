# Iran LMS Moodle MVP Workspace

Checkpoint 1.1 delivers a real, running Moodle installation for an organizational LMS demo for the Iran market.

## Current running deployment

Final deployment approach for Checkpoint 1.1: **Native/Hybrid**.

Docker was not initially available in the environment, so the project was completed natively:

- MariaDB service installed/running on the host.
- Redis service installed/running on the host.
- Moodle installed with `admin/cli/install.php` using `php8.3`.
- HTTP served by PHP 8.3 built-in server on `0.0.0.0:8080` for the Arena live preview.

## Moodle source

- Upstream: `https://github.com/moodle/moodle.git`
- Selected branch: `MOODLE_405_STABLE`
- Checked out commit: `c7cedd4c4a16d68b42b0db7c357e84764ea525f3`
- Installed release: `4.5.13+ (Build: 20260818)`

The source is present in `./moodle` as a nested Git checkout.

## Paths

- Project: `/home/user/iran-lms-moodle-mvp`
- Moodle: `/home/user/iran-lms-moodle-mvp/moodle`
- moodledata: `/home/user/iran-lms-moodledata`
- Local URL: `http://localhost:8080`
- Arena access: live preview for port `8080`

## Start the native demo server

If the PHP web server is not already running:

```bash
cd /home/user/iran-lms-moodle-mvp
./scripts/start-native.sh
```

In Arena this command is normally started via the background process tool so port `8080` is exposed as a live preview.

## Verify the checkpoint

```bash
cd /home/user/iran-lms-moodle-mvp
php8.3 scripts/verify-checkpoint.php
./scripts/smoke-test-logins.sh
```

Evidence from the completed run is saved in:

- `CHECKPOINT-1.1-EVIDENCE.md`

## Test users

Usernames:

- Admin: `admin`
- Teacher: `teacher1`
- Learner: `learner1`

Passwords are intentionally not documented in this README or in `PROJECT-STATUS.md`; use the local `.env` file in the workspace or rotate them as needed.

## Docker artifacts

Docker/Compose files from Checkpoint 1 remain in the repository for future reproducible deployment work:

- `docker-compose.yml`
- `docker/php/Dockerfile`
- `docker/php/php.ini`
- `docker/nginx/default.conf`
- `scripts/bootstrap.sh`

They were not the final runtime path for Checkpoint 1.1 because Native deployment was faster and reliable in this environment.

## Checkpoint 1.2 plugins

Installed and verified MVP plugins:

- `mod_customcert` 4.4.13 (2024042221), path `moodle/mod/customcert`.
- `report_customsql` 4.4 for Moodle 4.5+ (2026021600), path `moodle/report/customsql`.

Checkpoint 1.2 artifacts:

- Certificate PDF: `artifacts/certificates/mvp-demo-customcert-learner1-http.pdf`
- Certificate verification HTML: `artifacts/certificates/customcert-verification.html`
- Report HTML: `artifacts/reports/mvp-test-users-report-view.html`
- Report CSV: `artifacts/reports/mvp-test-users-report-http.csv`
- Full evidence: `CHECKPOINT-1.2-EVIDENCE.md`

Verify:

```bash
cd /home/user/iran-lms-moodle-mvp
php8.3 scripts/verify-checkpoint-1.2.php
./scripts/smoke-test-logins.sh
```

## Checkpoint 4.1 Repository & Runtime Stabilization

The workspace was stabilized after the full audit. Moodle core was restored to the pinned 4.5.13+ commit, plugins were restored, `local_mvpapi` service/implementation consistency is checked, and the MVP health check now verifies runtime integrity.

Key commands:

```bash
cd /home/user/iran-lms-moodle-mvp
./scripts/seed-demo.sh
./scripts/verify-mvp.sh
php8.3 scripts/check-api-contract.php
```

Expected health check result:

```text
[PASS] MVP health check completed: 31 checks passed
```

Evidence: `CHECKPOINT-4.1-EVIDENCE.md`, `artifacts/stabilization/`.

## Checkpoint 3.3 Seed + Demo

The MVP can now be seeded and verified repeatably.

Bootstrap full demo:

```bash
cd /home/user/iran-lms-moodle-mvp
cp .env.example .env # if needed
./scripts/bootstrap-demo.sh
```

Run seed only:

```bash
./scripts/seed-demo.sh
```

Health check:

```bash
./scripts/verify-mvp.sh
```

Start services for live demo:

```bash
./scripts/start-native.sh
cd frontend && npm install && npm run dev
```

Demo URLs:

- Backend Moodle: `http://localhost:8080`
- React Frontend: `http://localhost:5173`

Demo users:

- `admin`
- `teacher1`
- `learner1`

Use local `.env` for demo passwords. Do not commit `.env` or generated token files.

Evidence: `CHECKPOINT-3.3-EVIDENCE.md`, `artifacts/demo/`.

## Checkpoint 3.2 Core MVP Interfaces

The React frontend now includes real MVP interfaces for Learner, Teacher, Organization Manager and Admin, backed by Moodle/local_mvpapi data.

Run:

```bash
cd /home/user/iran-lms-moodle-mvp/frontend
npm install
npm run dev
```

Build/test:

```bash
npm run build
npm run test:e2e
cd .. && ./scripts/test-checkpoint-2.3-reporting.sh && ./scripts/test-checkpoint-2.2-api.sh
```

Evidence: `CHECKPOINT-3.2-EVIDENCE.md`, `artifacts/frontend-interfaces/`.

## Checkpoint 3.1 React Bootstrap + Auth

React frontend lives in `frontend/`.

Run development server:

```bash
cd /home/user/iran-lms-moodle-mvp/frontend
cp .env.example .env.local # optional
npm install
npm run dev
```

Frontend URL: `http://localhost:5173`  
Backend Moodle URL: `http://localhost:8080`  
Vite proxy: `/moodle/*` → backend Moodle.

Build/test:

```bash
cd /home/user/iran-lms-moodle-mvp/frontend
npm run build
npm run test:e2e
```

Evidence: `CHECKPOINT-3.1-EVIDENCE.md`, `artifacts/frontend-auth/`.

## Checkpoint 2.3 Reporting MVP

Reporting MVP is implemented through the existing `local_mvpapi` plugin and `mvp_api` service.

- Contract: `API-CONTRACT.md` version `0.2.0`
- Evidence: `CHECKPOINT-2.3-EVIDENCE.md`
- Reporting test script: `scripts/test-checkpoint-2.3-reporting.sh`
- Responses: `artifacts/reporting/responses/*.json`
- CSV export: `artifacts/reporting/teacher-course-report.csv`

Verify:

```bash
cd /home/user/iran-lms-moodle-mvp
php8.3 scripts/setup-checkpoint-2.3.php
./scripts/test-checkpoint-2.3-reporting.sh
```

## Checkpoint 2.2 API + API Contract

The MVP API is implemented through Moodle Web Services plus a small custom local plugin.

- Contract: `API-CONTRACT.md`
- Custom plugin: `moodle/local/mvpapi`
- Service shortname: `mvp_api`
- REST endpoint: `/webservice/rest/server.php`
- Token endpoint: `/login/token.php`
- Evidence: `CHECKPOINT-2.2-EVIDENCE.md`

Verify:

```bash
cd /home/user/iran-lms-moodle-mvp
php8.3 scripts/setup-checkpoint-2.2.php
./scripts/test-checkpoint-2.2-api.sh
```

Token values are written to `artifacts/api/.tokens.env`, which is intentionally ignored by Git.

## Checkpoint 2.1 organization + Golden Path

Installed in the live Moodle site:

- Organization category: `سازمان نمونه MVP` / `org-demo-mvp`
- Branch category: `شعبه مرکزی` / `org-demo-mvp-central`
- Cohort: `org-demo-learners`
- Course group: `MVP Branch Central`
- Organization manager role: `organizationmanager`
- Golden Path activity: `Golden Path: معرفی ساختار سازمانی`
- Certificate after completion: `گواهی پایان دوره نمونه MVP`

Verify:

```bash
cd /home/user/iran-lms-moodle-mvp
php8.3 scripts/verify-checkpoint-2.1.php
./scripts/e2e-checkpoint-2.1.sh
```

Checkpoint 2.1 artifacts:

- Full evidence: `CHECKPOINT-2.1-EVIDENCE.md`
- Golden Path certificate PDF: `artifacts/golden-path/golden-path-learner1-certificate.pdf`
- Learner activity HTML: `artifacts/golden-path/learner-activity-page.html`
- Learner certificate HTML: `artifacts/golden-path/learner-certificate-page.html`
- Certificate verification HTML: `artifacts/golden-path/golden-path-certificate-verification.html`
- Organization profile CSV: `artifacts/golden-path/organization-user-profile-map.csv`

## Jalali calendar note

Core Moodle 4.5 in this checkout only includes `calendar/type/gregorian`. Jalali/Shamsi calendar requires adding or developing a calendar type plugin. Third-party calendar plugin installation remains outside the current checkpoint scope, so `calendartype` remains `gregorian` while Persian language and `Asia/Tehran` timezone are fully configured.
