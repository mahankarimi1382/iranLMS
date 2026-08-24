# Checkpoint 3.1 Evidence — React Bootstrap + Auth

Date: 2026-08-24 (Asia/Tehran)

## Baseline inspected
```text
PROJECT-STATUS.md current checkpoint before this run: 2.3 — Reporting
API-CONTRACT.md upgraded from 0.2.0 to 0.3.0 because a role/access detection function was added.
Moodle local plugin extended: moodle/local/mvpapi
Moodle core was not modified.
```

## Stack and structure
```text
React + Vite + TypeScript + React Router
/frontend/.env.example
/frontend/index.html
/frontend/package-lock.json
/frontend/package.json
/frontend/scripts/e2e-auth.mjs
/frontend/src/App.tsx
/frontend/src/api/moodleClient.ts
/frontend/src/auth/AuthContext.tsx
/frontend/src/components/AppShell.tsx
/frontend/src/main.tsx
/frontend/src/pages/LoginPage.tsx
/frontend/src/pages/Placeholders.tsx
/frontend/src/routes/ProtectedRoute.tsx
/frontend/src/styles.css
/frontend/src/types/auth.ts
/frontend/src/vite-env.d.ts
/frontend/tsconfig.json
/frontend/tsconfig.node.json
/frontend/tsconfig.tsbuildinfo
/frontend/vite.config.ts
```

## Backend auth support setup
```text
service=mvp_api id=2
access_context_function=local_mvpapi_get_access_context
function_count=18
```

## Frontend build
```text

> iran-lms-mvp-frontend@0.1.0 build
> tsc -b && vite build

vite v8.2.2 building client environment for production...
transforming...
✓ 30 modules transformed.
rendering chunks...
computing gzip size...
dist/index.html                   0.36 kB │ gzip:  0.27 kB
dist/assets/index-F3IbCqpz.css    2.09 kB │ gzip:  0.88 kB
dist/assets/index-CLVl-8WB.js   240.91 kB │ gzip: 76.75 kB

✓ built in 312ms
```

## Frontend HTTP availability
```text
HTTP/1.1 200 OK
Vary: Origin
Content-Type: text/html
Cache-Control: no-cache
Etag: W/"207-Nqg8q6bu9aJG1zWwLqcmGJ+R2nk"
Date: Sun, 23 Aug 2026 22:21:02 GMT
Connection: keep-alive
Keep-Alive: timeout=5

vite_proxy_login_token_returns_token=true
```

## Real frontend auth/API E2E test
```text

> iran-lms-mvp-frontend@0.1.0 test:e2e
> node scripts/e2e-auth.mjs

test,expected,ok,details
admin_token,token,yes,"token received"
admin_current_user,admin,yes,"admin"
admin_role,admin,yes,"admin"
admin_redirect,/app/admin,yes,"/app/admin"
admin_can_admin_route,allowed,yes,{"isAdmin":true;"isOrganizationManager":true;"isTeacher":true;"isLearner":false}
teacher_token,token,yes,"token received"
teacher_current_user,teacher1,yes,"teacher1"
teacher_role,organization,yes,"organization"
teacher_redirect,/app/organization,yes,"/app/organization"
teacher_is_orgmanager,true,yes,{"isAdmin":false;"isOrganizationManager":true;"isTeacher":true;"isLearner":false}
teacher_cannot_admin_route,blocked,yes,{"isAdmin":false;"isOrganizationManager":true;"isTeacher":true;"isLearner":false}
learner_token,token,yes,"token received"
learner_current_user,learner1,yes,"learner1"
learner_role,student,yes,"student"
learner_redirect,/app/student,yes,"/app/student"
learner_cannot_teacher_route,blocked,yes,{"isAdmin":false;"isOrganizationManager":false;"isTeacher":false;"isLearner":true}
learner_cannot_org_route,blocked,yes,{"isAdmin":false;"isOrganizationManager":false;"isTeacher":false;"isLearner":true}
learner_cannot_admin_route,blocked,yes,{"isAdmin":false;"isOrganizationManager":false;"isTeacher":false;"isLearner":true}
bad_password,error,yes,{"error":"Invalid login; please try again";"errorcode":"invalidlogin";"stacktrace":null;"debuginfo":null;"reproductionlink":null}
invalid_token,error,yes,{"exception":"core\\exception\\moodle_exception";"errorcode":"invalidtoken";"message":"Invalid token - token not found"}
learner_teacher_api_denied,nopermissions,yes,{"exception":"core\\exception\\required_capability_exception";"errorcode":"nopermissions";"message":"Sorry; but you do not currently have permissions to do that (View grades of other users)."}
learner_org_api_denied,nopermissions,yes,{"exception":"core\\exception\\required_capability_exception";"errorcode":"nopermissions";"message":"Sorry; but you do not currently have permissions to do that (Manage categories)."}
teacher_admin_api_denied,nopermissions,yes,{"exception":"core\\exception\\required_capability_exception";"errorcode":"nopermissions";"message":"Sorry; but you do not currently have permissions to do that (Change site configuration)."}
```

## Role detection response artifacts

### admin-access-context
```json
{
  "success": true,
  "data": "{\"user\":{\"id\":2,\"username\":\"admin\",\"firstname\":\"مدیر\",\"lastname\":\"کاربر\",\"fullname\":\"مدیر کاربر\",\"email\":\"admin@example.test\",\"lang\":\"\",\"timezone\":\"99\"},\"roles\":{\"isAdmin\":true,\"isOrganizationManager\":true,\"isTeacher\":true,\"isLearner\":false},\"primaryRole\":\"admin\",\"teacherCourses\":[],\"learnerCourses\":[],\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"allowedRoutes\":[\"/app\",\"/app/teacher\",\"/app/organization\",\"/app/admin\"],\"defaultRoute\":\"/app/admin\"}",
  "error": "null"
}```

### teacher-access-context
```json
{
  "success": true,
  "data": "{\"user\":{\"id\":3,\"username\":\"teacher1\",\"firstname\":\"مدرس\",\"lastname\":\"نمونه\",\"fullname\":\"مدرس نمونه\",\"email\":\"teacher1@example.test\",\"lang\":\"\",\"timezone\":\"Asia/Tehran\"},\"roles\":{\"isAdmin\":false,\"isOrganizationManager\":true,\"isTeacher\":true,\"isLearner\":false},\"primaryRole\":\"organization\",\"teacherCourses\":[{\"id\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\"}],\"learnerCourses\":[],\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"allowedRoutes\":[\"/app\",\"/app/teacher\",\"/app/organization\"],\"defaultRoute\":\"/app/organization\"}",
  "error": "null"
}```

### learner-access-context
```json
{
  "success": true,
  "data": "{\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"\",\"timezone\":\"Asia/Tehran\"},\"roles\":{\"isAdmin\":false,\"isOrganizationManager\":false,\"isTeacher\":false,\"isLearner\":true},\"primaryRole\":\"student\",\"teacherCourses\":[],\"learnerCourses\":[{\"id\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\"}],\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"allowedRoutes\":[\"/app\",\"/app/student\"],\"defaultRoute\":\"/app/student\"}",
  "error": "null"
}```

### bad-login
```json
{
  "error": "Invalid login, please try again",
  "errorcode": "invalidlogin",
  "stacktrace": null,
  "debuginfo": null,
  "reproductionlink": null
}```

### invalid-token
```json
{
  "exception": "core\\exception\\moodle_exception",
  "errorcode": "invalidtoken",
  "message": "Invalid token - token not found"
}```

### learner-teacher-api-denied
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (View grades of other users)."
}```

### learner-org-api-denied
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (Manage categories)."
}```

### teacher-admin-api-denied
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (Change site configuration)."
}```

## Backend security regression tests
```text
Reporting API tests completed. Results: /home/user/iran-lms-moodle-mvp/artifacts/reporting/reporting-test-results.csv
label,function,expected,ok,response_file
learner_self_report,local_mvpapi_get_learner_report,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/learner_self_report.json
learner_course_progress_report,local_mvpapi_get_learner_progress,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/learner_course_progress_report.json
learner_certificate_report,local_mvpapi_get_course_certificate,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/learner_certificate_report.json
learner_attempt_teacher_report,local_mvpapi_get_learner_report,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/learner_attempt_teacher_report.json
learner_attempt_admin_report,local_mvpapi_get_learner_report,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/learner_attempt_admin_report.json
teacher_course_report,local_mvpapi_get_teacher_course_report,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/teacher_course_report.json
teacher_learners_report,local_mvpapi_teacher_get_course_learners,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/teacher_learners_report.json
teacher_learner_progress_report,local_mvpapi_get_learner_progress,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/teacher_learner_progress_report.json
teacher_course_report_csv,local_mvpapi_export_teacher_course_report_csv,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/teacher_course_report_csv.json
teacher_attempt_private_course,local_mvpapi_get_teacher_course_report,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/teacher_attempt_private_course.json
orgmanager_org_report,local_mvpapi_get_organization_report,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/orgmanager_org_report.json
orgmanager_attempt_other_org,local_mvpapi_get_organization_report,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/orgmanager_attempt_other_org.json
learner_attempt_org_report,local_mvpapi_get_organization_report,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/learner_attempt_org_report.json
admin_org_report,local_mvpapi_get_organization_report,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/admin_org_report.json
admin_old_org_summary,local_mvpapi_admin_get_organization_summary,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/admin_old_org_summary.json
invalid_token_reporting,local_mvpapi_get_learner_report,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/invalid_token_reporting.json
invalid_parameter_reporting,local_mvpapi_get_teacher_course_report,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/reporting/responses/invalid_parameter_reporting.json
attack_learner_teacher_progress,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_teacher_progress.json
attack_learner_admin_progress,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_admin_progress.json
attack_learner_private_course,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_private_course.json
attack_learner_course_learners,local_mvpapi_teacher_get_course_learners,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_course_learners.json
attack_learner_admin_summary,local_mvpapi_admin_get_organization_summary,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_admin_summary.json
attack_learner_customcert_list_issues_not_in_service,mod_customcert_list_issues,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_customcert_list_issues_not_in_service.json
invalid_token,local_mvpapi_get_current_user,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/invalid_token.json
invalid_parameter,local_mvpapi_get_course_certificate,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/invalid_parameter.json
OK: login smoke test passed for admin
OK: login smoke test passed for teacher1
OK: login smoke test passed for learner1
```

## Environment configuration
```text
# Browser-facing Moodle base URL. In Vite dev this uses the proxy in vite.config.ts.
VITE_MOODLE_BASE_URL=/moodle
VITE_MOODLE_SERVICE=mvp_api
VITE_MOODLE_PROXY_TARGET=http://127.0.0.1:8080
VITE_FRONTEND_PORT=5173
```

## Notes
- Browser automation binaries were not present; E2E validation used real HTTP/API requests against Moodle and Vite proxy.
- Frontend stores token in localStorage for MVP only; this is documented and isolated behind AuthContext for future replacement.
