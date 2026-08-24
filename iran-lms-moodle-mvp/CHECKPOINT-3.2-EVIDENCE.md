# Checkpoint 3.2 Evidence — Core MVP Interfaces

Date: 2026-08-24 (Asia/Tehran)

## Baseline inspected
```text
PROJECT-STATUS.md: Checkpoint 3.1 complete before this run.
API-CONTRACT.md: version 0.3.0; no new backend API contract required for 3.2.
CHECKPOINT-3.1-EVIDENCE.md: auth/bootstrap evidence preserved.
Frontend path: frontend/
Moodle/local_mvpapi preserved; no Moodle Core modifications.
```

## UI architecture
```text
React + Vite + TypeScript + React Router
RTL/Farsi UI, responsive CSS, AppShell, protected routes, role-aware navigation.
frontend/src/App.tsx
frontend/src/api/moodleClient.ts
frontend/src/auth/AuthContext.tsx
frontend/src/components/AppShell.tsx
frontend/src/components/ui.tsx
frontend/src/hooks/useAsyncData.ts
frontend/src/main.tsx
frontend/src/pages/AdminPages.tsx
frontend/src/pages/LearnerPages.tsx
frontend/src/pages/LoginPage.tsx
frontend/src/pages/OrganizationPages.tsx
frontend/src/pages/Placeholders.tsx
frontend/src/pages/TeacherPages.tsx
frontend/src/routes/ProtectedRoute.tsx
frontend/src/styles.css
frontend/src/types/auth.ts
frontend/src/types/reports.ts
frontend/src/vite-env.d.ts
```

## Build result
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
dist/assets/index-UFMyPzff.js   260.28 kB │ gzip: 79.59 kB

✓ built in 423ms
```

## Runtime route HTTP checks
```csv
route,http_status
/login,200
/app,200
/app/student,200
/app/student/courses,200
/app/student/progress,200
/app/student/certificates,200
/app/teacher,200
/app/teacher/courses,200
/app/teacher/learners,200
/app/teacher/reports,200
/app/organization,200
/app/organization/learners,200
/app/organization/courses,200
/app/organization/reports,200
/app/admin,200
/app/admin/organizations,200
/app/admin/users,200
/app/admin/courses,200
/app/admin/reports,200
```

## Real API data used by interfaces

### learner-dashboard
```json
{
  "success": true,
  "data": "{\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"fa\",\"timezone\":\"Asia/Tehran\"},\"courses\":[{\"id\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\",\"enrolled\":true,\"progress\":{\"totalActivities\":1,\"completedActivities\":1,\"remainingActivities\":0,\"progressPercent\":100,\"courseComplete\":true,\"timecompleted\":1787520341},\"activities\":[{\"cmid\":3,\"modname\":\"page\",\"name\":\"Golden Path: معرفی ساختار سازمانی\",\"completionstate\":1,\"complete\":true,\"timemodified\":1787520341}],\"certificate\":{\"available\":true,\"issued\":true,\"certificate\":{\"id\":1,\"cmid\":2,\"name\":\"گواهی پایان دوره نمونه MVP\"},\"issue\":{\"id\":1,\"code\":\"NzJk7SleUf\",\"timecreated\":1787519560},\"verifyUrl\":\"http://localhost:8080/mod/customcert/verify_certificate.php?contextid=23&code=NzJk7SleUf\"}}],\"dashboard\":{\"courseCount\":1}}",
  "error": "null"
}
```

### teacher-dashboard
```json
{
  "success": true,
  "data": "{\"course\":{\"id\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\"},\"summary\":{\"learnerCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100},\"learners\":[{\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"fa\",\"timezone\":\"Asia/Tehran\"},\"enrollment\":{\"enrolled\":true,\"status\":\"active\"},\"progress\":{\"totalActivities\":1,\"completedActivities\":1,\"remainingActivities\":0,\"progressPercent\":100,\"courseComplete\":true,\"timecompleted\":1787520341},\"certificate\":{\"issued\":true,\"code\":\"NzJk7SleUf\"}}]}",
  "error": "null"
}
```

### organization-dashboard
```json
{
  "success": true,
  "data": "{\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"summary\":{\"learnerCount\":1,\"teacherCount\":1,\"courseCount\":1,\"enrollmentCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100},\"courses\":[{\"courseid\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\",\"learnerCount\":1,\"teacherCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100}],\"cohorts\":[{\"id\":2,\"name\":\"MVP Demo Learners - شعبه مرکزی\",\"idnumber\":\"org-demo-learners\",\"memberCount\":1},{\"id\":3,\"name\":\"MVP Demo Managers - شعبه مرکزی\",\"idnumber\":\"org-demo-managers\",\"memberCount\":1}]}",
  "error": "null"
}
```

### admin-dashboard
```json
{
  "success": true,
  "data": "{\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"summary\":{\"learnerCount\":1,\"teacherCount\":1,\"courseCount\":1,\"enrollmentCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100},\"courses\":[{\"courseid\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\",\"learnerCount\":1,\"teacherCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100}],\"cohorts\":[{\"id\":2,\"name\":\"MVP Demo Learners - شعبه مرکزی\",\"idnumber\":\"org-demo-learners\",\"memberCount\":1},{\"id\":3,\"name\":\"MVP Demo Managers - شعبه مرکزی\",\"idnumber\":\"org-demo-managers\",\"memberCount\":1}]}",
  "error": "null"
}
```

### teacher-csv
```json
{
  "success": true,
  "data": "{\"filename\":\"teacher-course-report-MVP-DEMO-101.csv\",\"mime\":\"text/csv\",\"content\":\"userid,username,fullname,enrolled,progress_percent,course_complete,certificate_issued,certificate_code\\n4,learner1,\\\"فراگیر نمونه\\\",1,100,1,1,NzJk7SleUf\\n\"}",
  "error": "null"
}
```

## CSV export used by Teacher UI
```csv
userid,username,fullname,enrolled,progress_percent,course_complete,certificate_issued,certificate_code
4,learner1,"فراگیر نمونه",1,100,1,1,NzJk7SleUf

```

## Auth E2E / role boundary regression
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

## Backend/API security regression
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

## Responsive / RTL verification
```text
CSS is RTL by default using :root direction: rtl.
Responsive breakpoints exist for max-width 900px and 430px.
1::root{font-family:Vazirmatn,Tahoma,Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#172033;background:#f3f6fb;direction:rtl}*{box-sizing:border-box}body{margin:0}a{color:#0f4c81;font-weight:800;text-decoration:none}button{font-family:inherit}.login-page{min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,#0f4c81,#29a3a3)}.login-card{width:min(420px,92vw);background:white;padding:32px;border-radius:22px;box-shadow:0 20px 70px rgba(0,0,0,.24);display:flex;flex-direction:column;gap:16px}.login-card h1,.page-title h1{margin:0;color:#0f4c81}.login-card p,.page-title p{margin:.35rem 0 0;color:#5d6b82}.login-card label{display:flex;flex-direction:column;gap:6px;font-weight:700}.login-card input{border:1px solid #d5ddea;border-radius:12px;padding:12px;font-size:16px}.login-card button,.user-box button,.actions button,.state-box button{border:0;border-radius:12px;background:#0f4c81;color:white;padding:12px 18px;font-weight:800;cursor:pointer}.login-card button:disabled,.actions button:disabled{opacity:.65;cursor:wait}.error,.error-state{background:#fff0f0!important;border:1px solid #ffb7b7!important;color:#9b1c1c}.hint,.muted,small{color:#718096;font-size:.92rem}.app-shell{min-height:100vh;display:grid;grid-template-columns:285px 1fr;grid-template-rows:72px 1fr}.app-header{grid-column:1/3;background:white;border-bottom:1px solid #e2e8f0;padding:0 24px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:10}.user-box{display:flex;align-items:center;gap:12px}.badge,.status{display:inline-flex;align-items:center;border-radius:999px;padding:4px 10px;font-weight:900;font-size:.82rem}.badge{background:#e6fffa;color:#09706b;border:1px solid #9ae6b4}.status.ok{background:#ecfdf3;color:#027a48;border:1px solid #abefc6}.status.warn{background:#fff7ed;color:#b54708;border:1px solid #fed7aa}.sidebar{background:#162033;color:white;padding:18px;display:flex;flex-direction:column;gap:8px;overflow:auto}.sidebar a{color:#dbe7ff;text-decoration:none;padding:10px 12px;border-radius:10px;font-weight:700}.sidebar a.active,.sidebar a:hover{background:#243b61;color:white}.main-content{padding:24px;overflow:auto}.panel,.center-card,.card,.state-box{background:white;border-radius:20px;padding:24px;box-shadow:0 10px 35px rgba(16,24,40,.08);margin-bottom:18px}.page-title{margin-bottom:18px}.grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:18px}.stat-card{background:white;border:1px solid #e2e8f0;border-radius:18px;padding:18px;box-shadow:0 8px 20px rgba(16,24,40,.05)}.stat-card span{display:block;color:#64748b;margin-bottom:8px}.stat-card strong{font-size:2rem;color:#0f4c81}.table-wrap{overflow:auto;background:white;border-radius:16px;border:1px solid #e2e8f0}table{width:100%;border-collapse:collapse;min-width:720px}th,td{padding:14px 16px;text-align:right;border-bottom:1px solid #edf2f7}th{background:#f8fafc;color:#475569;font-size:.88rem}tr:last-child td{border-bottom:0}.progress{height:28px;background:#e2e8f0;border-radius:999px;position:relative;overflow:hidden;min-width:120px}.progress span{display:block;height:100%;background:linear-gradient(90deg,#0f4c81,#29a3a3)}.progress b{position:absolute;inset:0;display:grid;place-items:center;font-size:.78rem;color:#0f172a}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}.top-actions{justify-content:flex-end}.state-box{display:flex;gap:12px;align-items:center}.empty-state{color:#64748b}.spinner{width:18px;height:18px;border:3px solid #dbeafe;border-top-color:#0f4c81;border-radius:999px;animation:spin 1s linear infinite}pre{direction:ltr;text-align:left;background:#0f172a;color:#d1e7ff;border-radius:12px;padding:16px;overflow:auto}@keyframes spin{to{transform:rotate(360deg)}}@media(max-width:900px){.app-shell{grid-template-columns:1fr;grid-template-rows:auto auto 1fr}.app-header{grid-column:1;position:static;align-items:flex-start;gap:10px;padding:14px;flex-direction:column}.sidebar{grid-column:1;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));max-height:none}.main-content{padding:14px}.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.grid-2{grid-template-columns:1fr}.user-box{flex-wrap:wrap}}@media(max-width:430px){.sidebar{grid-template-columns:1fr}.stats-grid{grid-template-columns:1fr}.login-card{padding:22px}.stat-card strong{font-size:1.55rem}table{min-width:620px}.main-content{padding:10px}}
Desktop/tablet/mobile routes returned HTTP 200; browser automation was unavailable in this environment.
```

## Problems / limitations
- Browser automation binary was unavailable; runtime was verified through Vite HTTP route checks, real API calls, and build.
- Dashboards are MVP-level interfaces, not a final design system.
- Certificate direct binary download remains via Moodle page/verification link; metadata and verification URL are real.
