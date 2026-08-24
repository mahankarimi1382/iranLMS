# API Contract — Iran LMS Moodle MVP

Version: `0.3.0`  
Checkpoint: `3.1 — React Bootstrap + Auth`  
Date: 2026-08-24 (Asia/Tehran)

This document is the official API contract for the future React MVP frontend.

The API uses Moodle Web Services wherever possible. A small `local_mvpapi` plugin provides only the MVP-specific organization/certificate/progress functions that are not covered cleanly by Moodle Core.

---

## 1. Base URLs

### Token endpoint

```text
POST /login/token.php
```

### REST Web Service endpoint

```text
POST /webservice/rest/server.php
```

All Web Service calls use:

```text
moodlewsrestformat=json
wsfunction=<function_name>
wstoken=<token>
```

Example:

```bash
curl -X POST http://localhost:8080/webservice/rest/server.php \
  -d 'wstoken=REDACTED' \
  -d 'moodlewsrestformat=json' \
  -d 'wsfunction=local_mvpapi_get_current_user'
```

---

## 2. Authentication

### Method

Moodle Web Services token authentication.

### Token generation

```text
POST /login/token.php
```

Parameters:

| Name | Type | Required | Description |
|---|---|---:|---|
| `username` | string | yes | Moodle username |
| `password` | string | yes | Moodle password |
| `service` | string | yes | `mvp_api` |

Example request:

```bash
curl -X POST http://localhost:8080/login/token.php \
  -d 'username=learner1' \
  -d 'password=REDACTED' \
  -d 'service=mvp_api'
```

Example success:

```json
{
  "token": "REDACTED",
  "privatetoken": null
}
```

Example failure:

```json
{
  "error": "Invalid login, please try again",
  "errorcode": "invalidlogin"
}
```

### Sending token

Token is sent as `wstoken` form parameter to `/webservice/rest/server.php`.

### Lifecycle

- MVP token duration config: 14 days for tokens generated through `login/token.php`.
- Admin/CLI-provisioned demo tokens may be permanent until revoked in Moodle.
- Tokens are invalid if expired, revoked, the service is disabled, REST is disabled, or the user is suspended/deleted.

### Logout / termination

Moodle REST token logout is not session-based. React should discard the token client-side. Token revocation is handled in Moodle admin/token management or by deleting the row from Moodle `external_tokens`.

### Invalid token error

Native Moodle error format:

```json
{
  "exception": "core\\exception\\moodle_exception",
  "errorcode": "invalidtoken",
  "message": "Invalid token - token not found"
}
```

---

## 3. Response formats

### Native Moodle Web Service functions

Native functions keep Moodle's native JSON response and native error format. Do not wrap or transform these in the backend.

### Custom MVP functions

Custom `local_mvpapi_*` functions return this stable envelope on success:

```json
{
  "success": true,
  "data": "{...JSON encoded payload...}",
  "error": "null"
}
```

Notes:

- `data` is a JSON-encoded string because Moodle External API requires a fixed schema.
- React must parse `response.data` as JSON for custom functions.

Custom functions use native Moodle exception format for authorization, validation, not-found and invalid-token failures:

```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that"
}
```

---

## 4. Permission model

### Learner

Can access:

- Own current user context.
- Own organization context.
- Own enrolled courses.
- Own visible course contents.
- Own activity/course completion.
- Own certificate metadata and download URL.

Cannot access:

- Other users' progress.
- Teacher/admin user data through MVP custom functions.
- Course learners list.
- Admin organization summary.
- Courses outside enrollment/scope.

### Teacher

Can access:

- Own current user context.
- Own enrolled courses.
- Learner list for courses where they have teacher-grade permissions.
- Learner progress in those courses.

Required capability for teacher progress/list APIs:

```text
moodle/grade:viewall
```

### Organization Manager

Mapped to Moodle role `organizationmanager` at the organization category context. For MVP 2.2 this role is documented and available for future expansion; course learner/progress APIs currently rely on course-level teacher capability for object-level authorization.

### Admin

Site admin can call all functions in the MVP service, including admin organization summary.

---

## 5. Organization data mapping

The Checkpoint 2.1 organization model is implemented with standard Moodle primitives:

| Business concept | Moodle implementation |
|---|---|
| Organization | Course category `org-demo-mvp` |
| Branch / Unit | Sub-category `org-demo-mvp-central` |
| Learner cohort | Cohort `org-demo-learners` |
| Course branch group | Course group `MVP Branch Central` |
| Organizational user fields | Moodle custom profile fields: `mvp_organization`, `mvp_branch`, `mvp_org_role` |
| Organization Manager | Moodle role `organizationmanager` in organization category context |

---

## 6. Service configuration

Service shortname:

```text
mvp_api
```

REST protocol enabled:

```text
webserviceprotocols=rest
```

Function count in service: `18`

---

## 7. API surface

### Summary

| Area | Function | Type | Native/Custom |
|---|---|---|---|
| Auth/current user | `core_webservice_get_site_info` | read | Native |
| Current user | `local_mvpapi_get_current_user` | read | Custom |
| Auth role/context detection | `local_mvpapi_get_access_context` | read | Custom |
| My courses | `core_enrol_get_users_courses` | read | Native |
| Course details | `core_course_get_courses_by_field` | read | Native |
| Course activities | `core_course_get_contents` | read | Native |
| Activity completion | `core_completion_get_activities_completion_status` | read | Native |
| Course completion | `core_completion_get_course_completion_status` | read | Native |
| Organization context | `local_mvpapi_get_organization_context` | read | Custom |
| Certificate | `local_mvpapi_get_course_certificate` | read | Custom |
| Learner progress | `local_mvpapi_get_learner_progress` | read | Custom |
| Teacher learner list | `local_mvpapi_teacher_get_course_learners` | read | Custom |
| Native enrolled users | `core_enrol_get_enrolled_users` | read | Native |
| Admin organization summary | `local_mvpapi_admin_get_organization_summary` | read | Custom |
| Learner report | `local_mvpapi_get_learner_report` | read | Custom |
| Teacher course report | `local_mvpapi_get_teacher_course_report` | read | Custom |
| Teacher report CSV export | `local_mvpapi_export_teacher_course_report_csv` | read | Custom |
| Organization report | `local_mvpapi_get_organization_report` | read | Custom |

---

## 8. Function contracts

All functions below use:

```text
POST /webservice/rest/server.php
```

with `wstoken`, `moodlewsrestformat=json`, and `wsfunction`.

### 8.1 `core_webservice_get_site_info`

Purpose: Native Moodle current user/site info; useful for validating token and retrieving user id.  
Authentication: required.  
Roles: learner/teacher/admin.  
Parameters: none.

Example success: native Moodle object including `userid`, `username`, `fullname`, `siteurl`, `functions`.

Errors: native Moodle errors, including `invalidtoken`, `accessexception`.

---

### 8.2 `local_mvpapi_get_current_user`

Purpose: MVP-normalized current authenticated user summary.  
Authentication: required.  
Roles: learner/teacher/admin.  
Parameters: none.

Example request:

```bash
curl -X POST /webservice/rest/server.php \
  -d 'wstoken=REDACTED' \
  -d 'moodlewsrestformat=json' \
  -d 'wsfunction=local_mvpapi_get_current_user'
```

Response payload inside `data`:

```json
{
  "user": {
    "id": 4,
    "username": "learner1",
    "firstname": "فراگیر",
    "lastname": "نمونه",
    "fullname": "فراگیر نمونه",
    "email": "learner1@example.test",
    "lang": "fa",
    "timezone": "Asia/Tehran"
  },
  "authenticated": true
}
```

HTTP status: `200` for both success and Moodle WS errors.  
Permission error: native `required_capability_exception` if service/protocol denied.  
Validation error: not applicable.

---

### 8.3 `local_mvpapi_get_organization_context`

Purpose: Get current user's organization/branch/role/cohort context using the Checkpoint 2.1 mapping.  
Authentication: required.  
Roles: learner/teacher/admin.  
Parameters: none.

Response payload inside `data`:

```json
{
  "organization": {"id": 2, "name": "سازمان نمونه MVP", "idnumber": "org-demo-mvp"},
  "branch": {"id": 3, "name": "شعبه مرکزی", "idnumber": "org-demo-mvp-central"},
  "organizationalRole": "Learner",
  "cohorts": [
    {"id": 2, "name": "MVP Demo Learners - شعبه مرکزی", "idnumber": "org-demo-learners"}
  ]
}
```

Permission: self only by token; no `userid` parameter, so no object-level IDOR surface.

---

### 8.4 `core_enrol_get_users_courses`

Purpose: List courses for a user. React should call it with the current user's id, obtained from `core_webservice_get_site_info` or `local_mvpapi_get_current_user`.  
Authentication: required.  
Roles: learner/teacher/admin.

Parameters:

| Name | Type | Required | Description |
|---|---|---:|---|
| `userid` | int | yes | Current user's Moodle user id |

Example:

```bash
curl -X POST /webservice/rest/server.php \
  -d 'wstoken=REDACTED' \
  -d 'moodlewsrestformat=json' \
  -d 'wsfunction=core_enrol_get_users_courses' \
  -d 'userid=4'
```

Response: native Moodle array of course objects.

Security note: React must not use this endpoint to enumerate arbitrary user ids. Backend tests verify custom IDOR-sensitive APIs reject cross-user access.

---

### 8.5 `core_course_get_courses_by_field`

Purpose: Retrieve course details by `id`, `shortname`, etc.  
Authentication: required.  
Roles: learner/teacher/admin.  
Parameters: native Moodle `field`, `value`.

MVP example:

```text
field=shortname
value=MVP-DEMO-101
```

Response: native Moodle object with `courses` and `warnings`.

---

### 8.6 `core_course_get_contents`

Purpose: Get course sections and activities/resources visible to the authenticated user.  
Authentication: required.  
Roles: learner/teacher/admin.  
Parameters:

| Name | Type | Required |
|---|---|---:|
| `courseid` | int | yes |

Response: native Moodle sections/modules array.

Permission: Moodle visibility and enrollment rules apply.

---

### 8.7 `core_completion_get_activities_completion_status`

Purpose: Get activity completion status for a learner in a course.  
Authentication: required.  
Roles: learner self, teacher/admin for allowed course scope.

Parameters:

| Name | Type | Required |
|---|---|---:|
| `courseid` | int | yes |
| `userid` | int | yes |

Response: native Moodle object with `statuses` array.

Security: use self for learner views. For teacher/admin views prefer `local_mvpapi_get_learner_progress`, which enforces object-level checks.

---

### 8.8 `core_completion_get_course_completion_status`

Purpose: Get course completion status.  
Authentication: required.  
Roles: learner self, teacher/admin for allowed course scope.

Parameters:

| Name | Type | Required |
|---|---|---:|
| `courseid` | int | yes |
| `userid` | int | yes |

Response: native Moodle object.

---

### 8.9 `local_mvpapi_get_course_certificate`

Purpose: Get current user's Custom Certificate metadata for a course.  
Authentication: required.  
Roles: learner/teacher/admin, but returns certificate only for the token user.  
Required permission: user must be enrolled in the course or have course access as admin.

Parameters:

| Name | Type | Required | Description |
|---|---|---:|---|
| `courseid` | int | yes | Moodle course id |

Response payload inside `data`:

```json
{
  "courseid": 2,
  "certificate": {
    "id": 1,
    "cmid": 2,
    "name": "گواهی پایان دوره نمونه MVP",
    "available": true
  },
  "issue": {
    "id": 1,
    "code": "NzJk7SleUf",
    "timecreated": 1787519560
  },
  "downloadUrl": "http://localhost:8080/mod/customcert/view.php?id=2&downloadown=1",
  "verifyUrl": "http://localhost:8080/mod/customcert/verify_certificate.php?contextid=23&code=NzJk7SleUf"
}
```

Security: no `userid` parameter exists. A learner cannot request another user's certificate through this API.

---

### 8.10 `local_mvpapi_get_learner_progress`

Purpose: Get learner activity and course completion progress.  
Authentication: required.

Parameters:

| Name | Type | Required | Description |
|---|---|---:|---|
| `courseid` | int | yes | Course id |
| `userid` | int | no | `0` or omitted = current user. Other user requires teacher/admin permission. |

Permissions:

- Learner: only self.
- Teacher: target learner in course, requires `moodle/grade:viewall` in course context.
- Admin: allowed.

Response payload inside `data`:

```json
{
  "courseid": 2,
  "user": {"id": 4, "username": "learner1", "fullname": "فراگیر نمونه"},
  "activities": [
    {
      "cmid": 3,
      "modname": "page",
      "name": "Golden Path: معرفی ساختار سازمانی",
      "completionstate": 1,
      "timemodified": 1787520341
    }
  ],
  "courseCompletion": {"complete": true, "timecompleted": 1787520341}
}
```

IDOR protection: tested with `learner1` attempting to request `teacher1` and `admin`; both reject with `nopermissions`.

---

### 8.11 `local_mvpapi_teacher_get_course_learners`

Purpose: Teacher/admin list learners in a course.  
Authentication: required.  
Roles: teacher/admin only.  
Required capability: `moodle/grade:viewall` in course context.

Parameters:

| Name | Type | Required |
|---|---|---:|
| `courseid` | int | yes |

Response payload inside `data`:

```json
{
  "courseid": 2,
  "learners": [
    {"id": 4, "username": "learner1", "fullname": "فراگیر نمونه", "email": "learner1@example.test"}
  ]
}
```

Learner calls are rejected with native Moodle `nopermissions`.

---

### 8.12 `core_enrol_get_enrolled_users`

Purpose: Native Moodle enrolled users list for admin/teacher use when a native response is desired.  
Authentication: required.  
Roles: teacher/admin.  
Parameters: native Moodle `courseid`, optional filters/options.

Security: Moodle capability checks apply. For React MVP prefer `local_mvpapi_teacher_get_course_learners` because it exposes fewer fields.

---

### 8.13 `local_mvpapi_admin_get_organization_summary`

Purpose: Admin dashboard summary of the MVP organization.  
Authentication: required.  
Roles: admin only.  
Required capability: `moodle/site:config`.

Parameters: none.

Response payload inside `data`:

```json
{
  "organization": {"id": 2, "name": "سازمان نمونه MVP", "idnumber": "org-demo-mvp"},
  "branch": {"id": 3, "name": "شعبه مرکزی", "idnumber": "org-demo-mvp-central"},
  "cohort": {"id": 2, "idnumber": "org-demo-learners", "memberCount": 1},
  "courseCount": 1
}
```

Learner and teacher calls without site config capability are rejected.

---

## 9. Error mapping

| Case | Native Moodle error example | React handling |
|---|---|---|
| Invalid token | `errorcode=invalidtoken` | Clear token and show login |
| Permission denied | `errorcode=nopermissions` | Show 403/unauthorized state |
| Invalid parameter | `errorcode=invalidparameter` | Client validation bug or bad URL state |
| Course not found | `invalidcourseid` / exception | Show not-found page |
| Function not in service | `accessexception` | Contract/client mismatch |

Moodle REST usually returns HTTP `200` with an error JSON body. React must check response body for `exception` or `errorcode`, not just HTTP status.

---

## 10. Security notes

- No passwords are stored by `local_mvpapi`.
- Tokens are not written to documentation; demo tokens are stored only in local ignored file `artifacts/api/.tokens.env`.
- All custom functions use Moodle parameter validation.
- SQL uses Moodle DML APIs / parameterized queries.
- Custom functions expose a minimal field set and avoid sensitive profile data.
- IDOR-sensitive custom functions check object-level authorization before returning user progress or course learner lists.
- Certificate API has no `userid` parameter, so learners cannot request another user's certificate through the API surface.
- React should avoid logging tokens and should store tokens only in an appropriate secure client-side storage strategy decided in Phase 3.

---

## 11. Contract validation evidence

The implementation was validated by `scripts/test-checkpoint-2.2-api.sh`.

Evidence files:

- `CHECKPOINT-2.2-EVIDENCE.md`
- `artifacts/api/api-test-results.csv`
- `artifacts/api/responses/*.json`
- `artifacts/api/service-configuration.txt`

Every function listed in this contract was called successfully or intentionally rejected in negative tests.

---

## 12. Reporting MVP functions added in Checkpoint 2.3

These custom functions extend `local_mvpapi` release `0.2.0` and are part of the same `mvp_api` Moodle Web Service. They use the custom success envelope and native Moodle exception errors described above.

### 12.1 `local_mvpapi_get_learner_report`

Purpose: Learner dashboard report for the authenticated user, including courses, enrollment state, activity completion/progress, course completion, and certificate status.

Authentication: required.

Roles:

- Learner: self only.
- Admin: may request another `userid` for support/debug.

Parameters:

| Name | Type | Required | Description |
|---|---|---:|---|
| `userid` | int | no | `0` means current user. Non-zero other user requires admin. |

Example request:

```bash
curl -X POST /webservice/rest/server.php \
  -d "wstoken=REDACTED" \
  -d "moodlewsrestformat=json" \
  -d "wsfunction=local_mvpapi_get_learner_report" \
  -d "userid=0"
```

Response payload inside `data`:

```json
{
  "user": {"id": 4, "username": "learner1", "fullname": "فراگیر نمونه"},
  "courses": [
    {
      "id": 2,
      "shortname": "MVP-DEMO-101",
      "enrolled": true,
      "progress": {
        "totalActivities": 1,
        "completedActivities": 1,
        "remainingActivities": 0,
        "progressPercent": 100,
        "courseComplete": true
      },
      "activities": [
        {"cmid": 3, "modname": "page", "completionstate": 1, "complete": true}
      ],
      "certificate": {"available": true, "issued": true}
    }
  ],
  "dashboard": {"courseCount": 1}
}
```

Security: learner attempts to request teacher/admin report by changing `userid` are rejected with `nopermissions`.

### 12.2 `local_mvpapi_get_teacher_course_report`

Purpose: Teacher dashboard report for one course: learners, enrollment state, progress, completion, certificate status and course summary.

Authentication: required.

Required capability: `moodle/grade:viewall` in the course context.

Parameters:

| Name | Type | Required |
|---|---|---:|
| `courseid` | int | yes |

Response payload inside `data`:

```json
{
  "course": {"id": 2, "shortname": "MVP-DEMO-101"},
  "summary": {
    "learnerCount": 1,
    "completionCount": 1,
    "certificateIssuedCount": 1,
    "averageProgressPercent": 100
  },
  "learners": [
    {
      "user": {"id": 4, "username": "learner1"},
      "enrollment": {"enrolled": true, "status": "active"},
      "progress": {"progressPercent": 100, "courseComplete": true},
      "certificate": {"issued": true, "code": "..."}
    }
  ]
}
```

Security: teacher calls for courses outside their scope are rejected. Learner calls are rejected.

### 12.3 `local_mvpapi_export_teacher_course_report_csv`

Purpose: CSV export for the teacher course report. This is the MVP export format for Checkpoint 2.3.

Authentication and permissions: same as `local_mvpapi_get_teacher_course_report`.

Parameters:

| Name | Type | Required |
|---|---|---:|
| `courseid` | int | yes |

Response payload inside `data`:

```json
{
  "filename": "teacher-course-report-MVP-DEMO-101.csv",
  "mime": "text/csv",
  "content": "userid,username,fullname,enrolled,progress_percent,course_complete,certificate_issued,certificate_code\n..."
}
```

React can create a Blob from `content` for download.

### 12.4 `local_mvpapi_get_organization_report`

Purpose: Organization/Admin summary report: learner count, teacher count, courses, enrollments, completions, average progress, issued certificates, course breakdown and cohort breakdown.

Authentication: required.

Roles:

- Organization Manager: only organizations where user has `organizationmanager` role at category context.
- Admin: any organization.

Parameters:

| Name | Type | Required | Default |
|---|---|---:|---|
| `organizationidnumber` | string | no | `org-demo-mvp` |

Response payload inside `data`:

```json
{
  "organization": {"id": 2, "name": "سازمان نمونه MVP", "idnumber": "org-demo-mvp"},
  "summary": {
    "learnerCount": 1,
    "teacherCount": 1,
    "courseCount": 1,
    "enrollmentCount": 1,
    "completionCount": 1,
    "certificateIssuedCount": 1,
    "averageProgressPercent": 100
  },
  "courses": [
    {"shortname": "MVP-DEMO-101", "learnerCount": 1, "completionCount": 1}
  ],
  "cohorts": [
    {"idnumber": "org-demo-learners", "memberCount": 1}
  ]
}
```

Security: `teacher1` as organization manager can access `org-demo-mvp` but is rejected for `org-other-mvp`. `learner1` is rejected. Admin succeeds.

---

## 13. Reporting evidence

Checkpoint 2.3 was validated by `scripts/test-checkpoint-2.3-reporting.sh`. Evidence files:

- `CHECKPOINT-2.3-EVIDENCE.md`
- `artifacts/reporting/reporting-test-results.csv`
- `artifacts/reporting/responses/*.json`
- `artifacts/reporting/teacher-course-report.csv`


---

## 14. React Auth function added in Checkpoint 3.1

### `local_mvpapi_get_access_context`

Purpose: After React obtains a Moodle token, detect the authenticated user's real access context and route permissions without hardcoding usernames.

Authentication: required Moodle Web Service token.

Roles: learner, teacher, organization manager, admin.

Parameters: none.

Response payload inside `data`:

```json
{
  "user": {"id": 4, "username": "learner1", "fullname": "فراگیر نمونه"},
  "roles": {
    "isAdmin": false,
    "isOrganizationManager": false,
    "isTeacher": false,
    "isLearner": true
  },
  "primaryRole": "student",
  "teacherCourses": [],
  "learnerCourses": [{"id": 2, "shortname": "MVP-DEMO-101", "fullname": "دوره نمونه MVP"}],
  "organization": {"id": 2, "name": "سازمان نمونه MVP", "idnumber": "org-demo-mvp"},
  "allowedRoutes": ["/app", "/app/student"],
  "defaultRoute": "/app/student"
}
```

Role detection is based on Moodle state and capabilities:

- Admin: `is_siteadmin` / `moodle/site:config`.
- Organization Manager: `organizationmanager` role assignment in the organization category context.
- Teacher: enrolled course with `moodle/grade:viewall`.
- Learner: enrolled course without teacher/admin role.

React route guards must use `allowedRoutes`/`roles`, but backend authorization remains enforced by Moodle APIs.

Evidence: `CHECKPOINT-3.1-EVIDENCE.md` and `artifacts/frontend-auth/*`.
