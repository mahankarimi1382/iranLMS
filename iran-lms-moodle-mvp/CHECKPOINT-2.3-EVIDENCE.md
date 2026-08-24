# Checkpoint 2.3 Evidence — Reporting MVP

Date: 2026-08-24 (Asia/Tehran)

## Current baseline inspected

- PROJECT-STATUS.md: Checkpoint 2.2 complete
- API-CONTRACT.md: existing Moodle Web Service/API contract extended to v0.2.0
- CHECKPOINT-2.2-EVIDENCE.md: previous API tests preserved
- local/mvpapi: extended; Moodle core not modified

## What was built

- Learner self report API
- Teacher course report API
- Teacher CSV export API
- Organization/Admin report API
- Negative test organization/course for authorization testing: org-other-mvp / MVP-PRIVATE-999

## Setup output
```text
service=mvp_api id=2
total_function_count=17
reporting_functions=local_mvpapi_get_learner_report,local_mvpapi_get_teacher_course_report,local_mvpapi_export_teacher_course_report_csv,local_mvpapi_get_organization_report
negative_test_org=org-other-mvp
negative_test_course=MVP-PRIVATE-999
```

## Service functions after Reporting extension
```text
service_id=2
service_function_count=17
core_completion_get_activities_completion_status
core_completion_get_course_completion_status
core_course_get_contents
core_course_get_courses_by_field
core_enrol_get_enrolled_users
core_enrol_get_users_courses
core_webservice_get_site_info
local_mvpapi_admin_get_organization_summary
local_mvpapi_export_teacher_course_report_csv
local_mvpapi_get_course_certificate
local_mvpapi_get_current_user
local_mvpapi_get_learner_progress
local_mvpapi_get_learner_report
local_mvpapi_get_organization_context
local_mvpapi_get_organization_report
local_mvpapi_get_teacher_course_report
local_mvpapi_teacher_get_course_learners
```

## Real Reporting API test matrix
```csv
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
```

## Learner Reporting evidence

### learner_self_report
```json
{
  "success": true,
  "data": "{\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"fa\",\"timezone\":\"Asia/Tehran\"},\"courses\":[{\"id\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\",\"enrolled\":true,\"progress\":{\"totalActivities\":1,\"completedActivities\":1,\"remainingActivities\":0,\"progressPercent\":100,\"courseComplete\":true,\"timecompleted\":1787520341},\"activities\":[{\"cmid\":3,\"modname\":\"page\",\"name\":\"Golden Path: معرفی ساختار سازمانی\",\"completionstate\":1,\"complete\":true,\"timemodified\":1787520341}],\"certificate\":{\"available\":true,\"issued\":true,\"certificate\":{\"id\":1,\"cmid\":2,\"name\":\"گواهی پایان دوره نمونه MVP\"},\"issue\":{\"id\":1,\"code\":\"NzJk7SleUf\",\"timecreated\":1787519560},\"verifyUrl\":\"http://localhost:8080/mod/customcert/verify_certificate.php?contextid=23&code=NzJk7SleUf\"}}],\"dashboard\":{\"courseCount\":1}}",
  "error": "null"
}
```

### learner_course_progress_report
```json
{
  "success": true,
  "data": "{\"courseid\":2,\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"fa\",\"timezone\":\"Asia/Tehran\"},\"activities\":[{\"cmid\":3,\"modname\":\"page\",\"name\":\"Golden Path: معرفی ساختار سازمانی\",\"completionstate\":1,\"timemodified\":1787520341}],\"courseCompletion\":{\"complete\":true,\"timecompleted\":1787520341}}",
  "error": "null"
}
```

### learner_certificate_report
```json
{
  "success": true,
  "data": "{\"courseid\":2,\"certificate\":{\"id\":1,\"cmid\":2,\"name\":\"گواهی پایان دوره نمونه MVP\",\"available\":true},\"issue\":{\"id\":1,\"code\":\"NzJk7SleUf\",\"timecreated\":1787519560},\"downloadUrl\":\"http://localhost:8080/mod/customcert/view.php?id=2&downloadown=1\",\"verifyUrl\":\"http://localhost:8080/mod/customcert/verify_certificate.php?contextid=23&code=NzJk7SleUf\"}",
  "error": "null"
}
```

## Teacher Reporting evidence

### teacher_course_report
```json
{
  "success": true,
  "data": "{\"course\":{\"id\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\"},\"summary\":{\"learnerCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100},\"learners\":[{\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"fa\",\"timezone\":\"Asia/Tehran\"},\"enrollment\":{\"enrolled\":true,\"status\":\"active\"},\"progress\":{\"totalActivities\":1,\"completedActivities\":1,\"remainingActivities\":0,\"progressPercent\":100,\"courseComplete\":true,\"timecompleted\":1787520341},\"certificate\":{\"issued\":true,\"code\":\"NzJk7SleUf\"}}]}",
  "error": "null"
}
```

### teacher_learners_report
```json
{
  "success": true,
  "data": "{\"courseid\":2,\"learners\":[{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":null,\"timezone\":null}]}",
  "error": "null"
}
```

### teacher_learner_progress_report
```json
{
  "success": true,
  "data": "{\"courseid\":2,\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"fa\",\"timezone\":\"Asia/Tehran\"},\"activities\":[{\"cmid\":3,\"modname\":\"page\",\"name\":\"Golden Path: معرفی ساختار سازمانی\",\"completionstate\":1,\"timemodified\":1787520341}],\"courseCompletion\":{\"complete\":true,\"timecompleted\":1787520341}}",
  "error": "null"
}
```

### teacher_course_report_csv
```json
{
  "success": true,
  "data": "{\"filename\":\"teacher-course-report-MVP-DEMO-101.csv\",\"mime\":\"text/csv\",\"content\":\"userid,username,fullname,enrolled,progress_percent,course_complete,certificate_issued,certificate_code\\n4,learner1,\\\"فراگیر نمونه\\\",1,100,1,1,NzJk7SleUf\\n\"}",
  "error": "null"
}
```

## CSV export artifact
```csv
userid,username,fullname,enrolled,progress_percent,course_complete,certificate_issued,certificate_code
4,learner1,"فراگیر نمونه",1,100,1,1,NzJk7SleUf

```

## Organization/Admin Reporting evidence

### orgmanager_org_report
```json
{
  "success": true,
  "data": "{\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"summary\":{\"learnerCount\":1,\"teacherCount\":1,\"courseCount\":1,\"enrollmentCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100},\"courses\":[{\"courseid\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\",\"learnerCount\":1,\"teacherCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100}],\"cohorts\":[{\"id\":2,\"name\":\"MVP Demo Learners - شعبه مرکزی\",\"idnumber\":\"org-demo-learners\",\"memberCount\":1},{\"id\":3,\"name\":\"MVP Demo Managers - شعبه مرکزی\",\"idnumber\":\"org-demo-managers\",\"memberCount\":1}]}",
  "error": "null"
}
```

### admin_org_report
```json
{
  "success": true,
  "data": "{\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"summary\":{\"learnerCount\":1,\"teacherCount\":1,\"courseCount\":1,\"enrollmentCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100},\"courses\":[{\"courseid\":2,\"shortname\":\"MVP-DEMO-101\",\"fullname\":\"دوره نمونه MVP\",\"learnerCount\":1,\"teacherCount\":1,\"completionCount\":1,\"certificateIssuedCount\":1,\"averageProgressPercent\":100}],\"cohorts\":[{\"id\":2,\"name\":\"MVP Demo Learners - شعبه مرکزی\",\"idnumber\":\"org-demo-learners\",\"memberCount\":1},{\"id\":3,\"name\":\"MVP Demo Managers - شعبه مرکزی\",\"idnumber\":\"org-demo-managers\",\"memberCount\":1}]}",
  "error": "null"
}
```

### admin_old_org_summary
```json
{
  "success": true,
  "data": "{\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"branch\":{\"id\":3,\"name\":\"شعبه مرکزی\",\"idnumber\":\"org-demo-mvp-central\"},\"cohort\":{\"id\":2,\"idnumber\":\"org-demo-learners\",\"memberCount\":1},\"courseCount\":1}",
  "error": "null"
}
```

## Security / IDOR / Error evidence

### learner_attempt_teacher_report
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (View user profiles)."
}
```

### learner_attempt_admin_report
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (View user profiles)."
}
```

### teacher_attempt_private_course
```json
{
  "exception": "core\\exception\\require_login_exception",
  "errorcode": "requireloginerror",
  "message": "Course or activity not accessible."
}
```

### orgmanager_attempt_other_org
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (Manage categories)."
}
```

### learner_attempt_org_report
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (Manage categories)."
}
```

### invalid_token_reporting
```json
{
  "exception": "core\\exception\\moodle_exception",
  "errorcode": "invalidtoken",
  "message": "Invalid token - token not found"
}
```

### invalid_parameter_reporting
```json
{
  "exception": "core\\exception\\invalid_parameter_exception",
  "errorcode": "invalidparameter",
  "message": "Invalid parameter value detected"
}
```

## Contract validation
```text
API-CONTRACT.md updated to v0.2.0 and documents the four new Reporting functions.
scripts/test-checkpoint-2.3-reporting.sh called all new Reporting functions with learner/teacher/orgmanager/admin tokens.
All positive Reporting calls returned ok=yes and all negative/IDOR/error calls returned ok=yes.
No failed Reporting tests.
```

## Post-reporting smoke tests
```text
OK: login smoke test passed for admin
OK: login smoke test passed for teacher1
OK: login smoke test passed for learner1
attack_learner_teacher_progress,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_teacher_progress.json
attack_learner_admin_progress,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_admin_progress.json
attack_learner_private_course,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_private_course.json
attack_learner_course_learners,local_mvpapi_teacher_get_course_learners,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_course_learners.json
attack_learner_admin_summary,local_mvpapi_admin_get_organization_summary,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_admin_summary.json
attack_learner_customcert_list_issues_not_in_service,mod_customcert_list_issues,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_customcert_list_issues_not_in_service.json
invalid_token,local_mvpapi_get_current_user,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/invalid_token.json
invalid_parameter,local_mvpapi_get_course_certificate,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/invalid_parameter.json
Learner profile role: Learner
Activity: Golden Path: معرفی ساختار سازمانی cmid=3 completion=2 completionview=1
Activity completion state for learner: 1
Course completion criterion for activity exists: yes
Course completed for learner: yes
Certificate: گواهی پایان دوره نمونه MVP cmid=2 verifyany=1
Certificate availability references page: yes
Certificate issue for learner: yes id=1 code=NzJk7SleUf
Golden Path PDF exists: yes bytes=203939
Admin user exists: yes id=2
```
