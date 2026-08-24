# Checkpoint 3.3 Evidence — Seed + Demo

Date: 2026-08-24 (Asia/Tehran)

## Seed architecture
```text
Seed entrypoint: scripts/seed-demo.sh
Idempotent orchestration of existing setup scripts; no destructive reset attached.
Demo secrets read from .env (ignored); .env.example has samples.
```

## Bootstrap flow
```text
#!/usr/bin/env bash
set -euo pipefail
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example; review demo credentials before exposing the instance."
fi

./scripts/seed-demo.sh

if [ ! -d frontend/node_modules ]; then
  (cd frontend && npm install)
fi
(cd frontend && npm run build)

./scripts/verify-mvp.sh

echo "Demo bootstrap completed."
echo "Backend:  http://localhost:8080"
echo "Frontend: http://localhost:5173"
```

## Idempotency counts
```text
before | after first seed | after second seed
users=3	users=3	users=3
org_categories=2	org_categories=2	org_categories=2
courses=1	courses=1	courses=1
cohorts=2	cohorts=2	cohorts=2
groups=1	groups=1	groups=1
pages=1	pages=1	pages=1
customcerts=1	customcerts=1	customcerts=1
issues=1	issues=1	issues=1
```

## Final health check
```text
[PASS] php8.3 -v
[PASS] mysql -umoodle -pmoodlepass-change-me -h127.0.0.1 -e SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='moodle'
[PASS] redis-cli ping
[PASS] curl -fsS http://localhost:8080/login/index.php
[PASS] curl -fsS http://localhost:5173/login
[PASS] Persian language fa
[PASS] Timezone Asia/Tehran
[PASS] php8.3 scripts/verify-checkpoint-1.2.php
[PASS] php8.3 scripts/verify-checkpoint-2.1.php
[PASS] ./scripts/e2e-checkpoint-2.1.sh
[PASS] ./scripts/test-checkpoint-2.2-api.sh
[PASS] ./scripts/test-checkpoint-2.3-reporting.sh
[PASS] ./scripts/smoke-test-logins.sh
[PASS] bash -lc cd frontend && npm install >/dev/null && npm run build
[PASS] bash -lc cd frontend && npm run test:e2e
[PASS] Frontend route /login
[PASS] Frontend route /app/student
[PASS] Frontend route /app/teacher
[PASS] Frontend route /app/organization
[PASS] Frontend route /app/admin
[PASS] MVP health check completed: 20 checks passed
```

## Golden Path E2E
```text
Organization: سازمان نمونه MVP
Branch: شعبه مرکزی
Cohort: org-demo-learners
Learner: learner1
Course: MVP-DEMO-101 (id=2)
Activity: Golden Path page (cmid=3) completion_state=1
Course completion: yes
Certificate: cmid=2 PDF=/home/user/iran-lms-moodle-mvp/artifacts/golden-path/golden-path-learner1-certificate.pdf
Verification URL tested: http://localhost:8080/mod/customcert/verify_certificate.php?contextid=14&code=2Qwyu593ma
Teacher course access: OK
Admin dashboard access: OK
```

## Role/API E2E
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
bad_password,error,yes,{"error":"ورود نامعتبر، لطفاً دوباره سعی کنید.";"errorcode":"invalidlogin";"stacktrace":null;"debuginfo":null;"reproductionlink":null}
invalid_token,error,yes,{"exception":"core\\exception\\moodle_exception";"errorcode":"invalidtoken";"message":"Invalid token - token not found"}
learner_teacher_api_denied,nopermissions,yes,{"exception":"core\\exception\\required_capability_exception";"errorcode":"nopermissions";"message":"متأسفیم، در حال حاضر شما مجوز انجام این کار را ندارید (دیدن نمره‌های دیگران)"}
learner_org_api_denied,nopermissions,yes,{"exception":"core\\exception\\required_capability_exception";"errorcode":"nopermissions";"message":"متأسفیم، در حال حاضر شما مجوز انجام این کار را ندارید (مدیریت طبقه‌ها)"}
teacher_admin_api_denied,nopermissions,yes,{"exception":"core\\exception\\required_capability_exception";"errorcode":"nopermissions";"message":"متأسفیم، در حال حاضر شما مجوز انجام این کار را ندارید (تغییر پیکربندی سایت)"}
```

## Reporting/API regression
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
```

## Frontend verification
```text

> iran-lms-mvp-frontend@0.1.0 build
> tsc -b && vite build

vite v8.2.2 building client environment for production...
transforming...
✓ 36 modules transformed.
rendering chunks...
computing gzip size...
dist/index.html                   0.36 kB │ gzip:  0.27 kB
dist/assets/index-CVdBLBhY.css    4.47 kB │ gzip:  1.57 kB
dist/assets/index-BuLVI6da.js   258.42 kB │ gzip: 79.34 kB

✓ built in 223ms
Route checks:
/login 200
/app/student 200
/app/teacher 200
/app/organization 200
/app/admin 200
/app/student/certificates 200
/app/teacher/reports 200
/app/organization/reports 200
/app/admin/reports 200
```

## Backend verification summary
```text
Teacher assigned editingteacher in course: yes
Learner assigned student in course: yes
Learner enrolled in course: yes
Teacher enrolled in course: yes
Cohort: org-demo-learners id=2 learner_member=yes
Manager cohort: org-demo-managers teacher_member=yes
Group: MVP Branch Central id=1 learner_member=yes teacher_member=yes
Grouping: MVP Branch Grouping group_assigned=yes
Learner profile organization: سازمان نمونه MVP
Learner profile branch: شعبه مرکزی
Learner profile role: Learner
Activity: Golden Path: معرفی ساختار سازمانی cmid=3 completion=2 completionview=1
Activity completion state for learner: 1
Course completion criterion for activity exists: yes
Course completed for learner: yes
Certificate: گواهی پایان دوره نمونه MVP cmid=2 verifyany=1
Certificate availability references page: yes
Certificate issue for learner: yes id=1 code=2Qwyu593ma
Golden Path PDF exists: yes bytes=203379
Admin user exists: yes id=2
mod_customcert versiondb: 2024042221
mod_customcert release: 4.4.13
mod_customcert enabled: yes
customcert cmid: 2
customcert instance: 1
customcert verifyany: 1
certificate issue id: 1
certificate issued to: learner1
certificate code: 2Qwyu593ma
certificate PDF exists: no
certificate PDF bytes: 0
report_customsql installed: yes
report_customsql versiondb: 2026021600
report_customsql release: 4.4 for Moodle 4.5+ and compatible with Moodle 5.0+
report id: 1
report runable: manual
report rows from DB: 3
report last run: 1787546389
report CSV exists: no
report CSV bytes: 0
```

## Demo data
```text
Organization: سازمان نمونه MVP / org-demo-mvp
Branch: شعبه مرکزی / org-demo-mvp-central
Users: admin, teacher1, learner1
Cohort: org-demo-learners
Group: MVP Branch Central
Course: MVP-DEMO-101
Activity: Golden Path: معرفی ساختار سازمانی
Certificate: گواهی پایان دوره نمونه MVP for learner1
Reporting: learner, teacher, organization, admin reports through mvp_api
Frontend: four role interfaces on /app/student, /app/teacher, /app/organization, /app/admin
```

## Seed run tails
```text
Run 1:
Custom certificate cmid=2
golden_path_activity_cmid=3
learner=learner1
activity_completion=complete
course_completion=complete
enablewebservices=1
webserviceprotocols=rest
service=mvp_api id=2 enabled=1 restrictedusers=0
function_count=18
tokens_file=/home/user/iran-lms-moodle-mvp/artifacts/api/.tokens.env
tokens_created_for=admin,teacher1,learner1
service=mvp_api id=2
total_function_count=18
reporting_functions=local_mvpapi_get_learner_report,local_mvpapi_get_teacher_course_report,local_mvpapi_export_teacher_course_report_csv,local_mvpapi_get_organization_report
negative_test_org=org-other-mvp
negative_test_course=MVP-PRIVATE-999
service=mvp_api id=2
access_context_function=local_mvpapi_get_access_context
function_count=18
[PASS] Seed completed idempotently
Run 2:
Custom certificate cmid=2
golden_path_activity_cmid=3
learner=learner1
activity_completion=complete
course_completion=complete
enablewebservices=1
webserviceprotocols=rest
service=mvp_api id=2 enabled=1 restrictedusers=0
function_count=18
tokens_file=/home/user/iran-lms-moodle-mvp/artifacts/api/.tokens.env
tokens_created_for=admin,teacher1,learner1
service=mvp_api id=2
total_function_count=18
reporting_functions=local_mvpapi_get_learner_report,local_mvpapi_get_teacher_course_report,local_mvpapi_export_teacher_course_report_csv,local_mvpapi_get_organization_report
negative_test_org=org-other-mvp
negative_test_course=MVP-PRIVATE-999
service=mvp_api id=2
access_context_function=local_mvpapi_get_access_context
function_count=18
[PASS] Seed completed idempotently
```

## Known issues
- Browser automation binary is unavailable; Demo E2E uses real HTTP/API tests plus React build/runtime route checks.
- Native/Hybrid runtime is intentionally retained; Docker migration is not part of this checkpoint.
- Reporting PDF export is not implemented; JSON and CSV cover MVP demo needs.
- Jalali calendar remains a known issue requiring a calendar type plugin.
