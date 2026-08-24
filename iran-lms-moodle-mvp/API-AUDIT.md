# API-AUDIT — Checkpoint 4.0

## API service inventory

Service shortname intended: `mvp_api`.

## Native Moodle functions documented/used

| Function | Purpose | Auth | Consumer | Risk | Future .NET destination |
|---|---|---|---|---|---|
| `core_webservice_get_site_info` | Token/current site info | token | React/API tests | Low | Identity/session facade |
| `core_enrol_get_users_courses` | User courses | token | React/API | IDOR if misused | Course service |
| `core_course_get_courses_by_field` | Course details | token | React/API | Low/medium | Course service |
| `core_course_get_contents` | Sections/activities | token | Student course view | Low | Course content service |
| `core_completion_get_activities_completion_status` | Activity completion | token | Progress | Medium | Progress service |
| `core_completion_get_course_completion_status` | Course completion | token | Progress | Medium | Progress service |
| `core_enrol_get_enrolled_users` | Enrolled users | token/capability | Teacher/admin | Excessive data if exposed | Enrollment/user service |

## Custom local_mvpapi functions documented/used

| Function | Purpose | Auth/Authz | Current implementation status | Frontend consumer | Risk | .NET destination |
|---|---|---|---|---|---|---|
| `local_mvpapi_get_current_user` | Normalized user | token | Present | Auth | Low | Identity profile |
| `local_mvpapi_get_access_context` | Role/access routes | token + Moodle roles | Declared in docs; current implementation not visible in audit grep | Auth/route guard | High if drift | Auth/authorization service |
| `local_mvpapi_get_organization_context` | User org/branch/cohorts | token | Present | Auth/org UI | Medium | Organization service |
| `local_mvpapi_get_course_certificate` | Current user's certificate | token + course access | Present | Student certs | Medium | Certificate service |
| `local_mvpapi_get_learner_progress` | Progress for self/teacher scope | token + capability | Present | Student/teacher | Medium | Progress service |
| `local_mvpapi_teacher_get_course_learners` | Course learner list | teacher/admin cap | Present | Teacher UI | Medium | Enrollment/reporting service |
| `local_mvpapi_admin_get_organization_summary` | Admin org summary | site config | Present | Admin | Medium | Organization/reporting service |
| `local_mvpapi_get_learner_report` | Learner dashboard report | self/admin | Declared; current implementation not visible in audit grep | Student UI | High if missing | Dashboard/report service |
| `local_mvpapi_get_teacher_course_report` | Teacher course report | `moodle/grade:viewall` | Declared; current implementation not visible in audit grep | Teacher UI | High if missing | Reporting service |
| `local_mvpapi_export_teacher_course_report_csv` | CSV export | teacher cap | Declared; current implementation not visible in audit grep | Teacher Reports | Medium | Reporting/export service |
| `local_mvpapi_get_organization_report` | Org report | orgmanager/admin | Declared; current implementation not visible in audit grep | Org/Admin UI | High if missing | Reporting/org service |

## Contract consistency

- `API-CONTRACT.md` is comprehensive and indicates v0.3.0.
- Current audit found service declarations but not all matching methods in `classes/external.php` via grep.
- Current Moodle cannot load because core files are missing; runtime API consistency cannot be verified.

## Error handling

- Contract correctly notes Moodle REST errors often return HTTP 200.
- React client has logic to parse Moodle exceptions and custom `data` JSON string.

## API security

Historically verified:
- invalid token
- invalid parameter
- learner cross-user access denied
- learner org/admin access denied
- teacher admin access denied
- org manager other org denied

Current audit status: **UNVERIFIED at runtime** due broken Moodle tree.

## Recommendations

1. Restore Moodle codebase and rerun API test scripts.
2. Add static contract check in CI:
   - service function exists in `db/services.php`
   - external class method exists
   - test response artifact exists
3. Reduce custom envelope oddity if future BFF/.NET is introduced.
4. Limit Native Moodle functions exposed to React to the minimum required.
