# Checkpoint 2.2 Evidence — API + API Contract

Date: 2026-08-24 (Asia/Tehran)

## API implementation

- Native Moodle Web Services enabled: REST protocol
- Custom plugin: local_mvpapi 0.1.0
- Service shortname: mvp_api
- Contract: API-CONTRACT.md

## Service setup output
```text
enablewebservices=1
webserviceprotocols=rest
service=mvp_api id=2 enabled=1 restrictedusers=0
function_count=13
tokens_file=/home/user/iran-lms-moodle-mvp/artifacts/api/.tokens.env
tokens_created_for=admin,teacher1,learner1
```

## Service configuration
```text
service_id=2
service_function_count=13
core_completion_get_activities_completion_status
core_completion_get_course_completion_status
core_course_get_contents
core_course_get_courses_by_field
core_enrol_get_enrolled_users
core_enrol_get_users_courses
core_webservice_get_site_info
local_mvpapi_admin_get_organization_summary
local_mvpapi_get_course_certificate
local_mvpapi_get_current_user
local_mvpapi_get_learner_progress
local_mvpapi_get_organization_context
local_mvpapi_teacher_get_course_learners
```

## Token generation tests (redacted)
```text
learner login/token.php returned token: true
teacher login/token.php returned token: true
admin token: provisioned server-side for admin/API tests; value intentionally not logged
```

## Real API test matrix
```csv
label,function,expected,ok,response_file
learner_current_user,local_mvpapi_get_current_user,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_current_user.json
learner_site_info,core_webservice_get_site_info,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_site_info.json
learner_my_courses,core_enrol_get_users_courses,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_my_courses.json
learner_org_context,local_mvpapi_get_organization_context,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_org_context.json
learner_course_details,core_course_get_courses_by_field,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_course_details.json
learner_course_contents,core_course_get_contents,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_course_contents.json
learner_activity_completion,core_completion_get_activities_completion_status,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_activity_completion.json
learner_course_completion,core_completion_get_course_completion_status,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_course_completion.json
learner_certificate,local_mvpapi_get_course_certificate,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_certificate.json
learner_progress_self,local_mvpapi_get_learner_progress,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/learner_progress_self.json
teacher_current_user,local_mvpapi_get_current_user,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/teacher_current_user.json
teacher_my_courses,core_enrol_get_users_courses,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/teacher_my_courses.json
teacher_course_learners,local_mvpapi_teacher_get_course_learners,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/teacher_course_learners.json
teacher_learner_progress,local_mvpapi_get_learner_progress,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/teacher_learner_progress.json
admin_current_user,local_mvpapi_get_current_user,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/admin_current_user.json
admin_org_summary,local_mvpapi_admin_get_organization_summary,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/admin_org_summary.json
admin_course_learners,local_mvpapi_teacher_get_course_learners,success,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/admin_course_learners.json
attack_learner_teacher_progress,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_teacher_progress.json
attack_learner_admin_progress,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_admin_progress.json
attack_learner_private_course,local_mvpapi_get_learner_progress,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_private_course.json
attack_learner_course_learners,local_mvpapi_teacher_get_course_learners,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_course_learners.json
attack_learner_admin_summary,local_mvpapi_admin_get_organization_summary,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_admin_summary.json
attack_learner_customcert_list_issues_not_in_service,mod_customcert_list_issues,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/attack_learner_customcert_list_issues_not_in_service.json
invalid_token,local_mvpapi_get_current_user,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/invalid_token.json
invalid_parameter,local_mvpapi_get_course_certificate,error,yes,/home/user/iran-lms-moodle-mvp/artifacts/api/responses/invalid_parameter.json
```

## Representative success responses

### learner_current_user
```json
{
  "success": true,
  "data": "{\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"\",\"timezone\":\"Asia/Tehran\"},\"authenticated\":true}",
  "error": "null"
}
```

### learner_org_context
```json
{
  "success": true,
  "data": "{\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"branch\":{\"id\":3,\"name\":\"شعبه مرکزی\",\"idnumber\":\"org-demo-mvp-central\"},\"organizationalRole\":\"Learner\",\"cohorts\":[{\"id\":1,\"name\":\"گروه سازمانی نمونه\",\"idnumber\":\"org-demo\"},{\"id\":2,\"name\":\"MVP Demo Learners - شعبه مرکزی\",\"idnumber\":\"org-demo-learners\"}]}",
  "error": "null"
}
```

### learner_my_courses
```json
[
  {
    "id": 2,
    "shortname": "MVP-DEMO-101",
    "fullname": "دوره نمونه MVP",
    "displayname": "دوره نمونه MVP",
    "enrolledusercount": 2,
    "idnumber": "",
    "visible": 1,
    "summary": "دوره خالی برای تست نقش مدرس و فراگیر در Checkpoint اول.",
    "summaryformat": 1,
    "format": "topics",
    "courseimage": "http://localhost:8080/pluginfile.php/11/course/generated/course.svg",
    "showgrades": true,
    "lang": "",
    "enablecompletion": true,
    "completionhascriteria": true,
    "completionusertracked": true,
    "category": 3,
    "progress": 100,
    "completed": true,
    "startdate": 0,
    "enddate": 0,
    "marker": 0,
    "lastaccess": 1787520556,
    "isfavourite": false,
    "hidden": false,
    "overviewfiles": [],
    "showactivitydates": false,
    "showcompletionconditions": true,
    "timemodified": 1787520306
  }
]
```

### learner_course_contents
```json
[
  {
    "id": 1,
    "name": "General",
    "visible": 1,
    "summary": "",
    "summaryformat": 1,
    "section": 0,
    "hiddenbynumsections": 0,
    "uservisible": true,
    "component": null,
    "itemid": null,
    "modules": [
      {
        "id": 1,
        "url": "http://localhost:8080/mod/forum/view.php?id=1",
        "name": "تالار اعلانات",
        "instance": 1,
        "contextid": 24,
        "visible": 1,
        "uservisible": true,
        "visibleoncoursepage": 1,
        "modicon": "http://localhost:8080/theme/image.php/boost/forum/1787521855/monologo?filtericon=1",
        "modname": "forum",
        "purpose": "collaboration",
        "branded": false,
        "modplural": "Forums",
        "indent": 0,
        "onclick": "",
        "afterlink": null,
        "activitybadge": [],
        "customdata": "{\"trackingtype\":\"1\"}",
        "noviewlink": false,
        "completion": 0,
        "downloadcontent": 1,
        "dates": [],
        "groupmode": 0
      },
      {
        "id": 2,
        "url": "http://localhost:8080/mod/customcert/view.php?id=2",
        "name": "گواهی پایان دوره نمونه MVP",
        "instance": 1,
        "contextid": 23,
        "visible": 1,
        "uservisible": true,
        "visibleoncoursepage": 1,
        "modicon": "http://localhost:8080/theme/image.php/boost/customcert/1787521855/monologo?filtericon=1",
        "modname": "customcert",
        "purpose": "other",
        "branded": false,
        "modplural": "Custom certificates",
        "indent": 0,
        "onclick": "",
        "afterlink": null,
        "customdata": "\"\"",
        "noviewlink": false,
        "completion": 0,
        "downloadcontent": 1,
        "dates": [],
        "groupmode": 0
      },
      {
        "id": 3,
        "url": "http://localhost:8080/mod/page/view.php?id=3",
        "name": "Golden Path: معرفی ساختار سازمانی",
        "instance": 1,
        "contextid": 27,
        "visible": 1,
        "uservisible": true,
        "visibleoncoursepage": 1,
        "modicon": "http://localhost:8080/theme/image.php/boost/page/1787521855/monologo?filtericon=1",
        "modname": "page",
        "purpose": "content",
        "branded": false,
        "modplural": "Pages",
        "indent": 0,
        "onclick": "",
        "afterlink": null,
        "customdata": "\"\"",
        "noviewlink": false,
        "completion": 2,
        "completiondata": {
          "state": 1,
          "timecompleted": 1787520341,
          "overrideby": null,
          "valueused": true,
          "hascompletion": true,
          "isautomatic": true,
          "istrackeduser": true,
          "uservisible": true,
          "details": [
            {
              "rulename": "completionview",
              "rulevalue": {
                "status": 1,
                "description": "View"
              }
            }
          ],
          "isoverallcomplete": true
        },
        "downloadcontent": 1,
        "dates": [],
        "groupmode": 0,
        "contents": [
          {
            "type": "file",
            "filename": "index.html",
            "filepath": "/",
            "filesize": 0,
            "fileurl": "http://localhost:8080/webservice/pluginfile.php/27/mod_page/content/index.html?forcedownload=1",
            "timecreated": null,
            "timemodified": 1787520306,
            "sortorder": 1,
            "userid": null,
            "author": null,
            "license": null
          }
        ],
        "contentsinfo": {
          "filescount": 1,
          "filessize": 0,
          "lastmodified": 1787520306,
          "mimetypes": [],
          "repositorytype": ""
        }
      }
    ]
  }
]
```

### learner_activity_completion
```json
{
  "statuses": [
    {
      "cmid": 3,
      "modname": "page",
      "instance": 1,
      "state": 1,
      "timecompleted": 1787520341,
      "tracking": 2,
      "overrideby": null,
      "valueused": true,
      "hascompletion": true,
      "isautomatic": true,
      "istrackeduser": true,
      "uservisible": true,
      "details": [
        {
          "rulename": "completionview",
          "rulevalue": {
            "status": 1,
            "description": "View"
          }
        }
      ],
      "isoverallcomplete": true
    }
  ],
  "warnings": []
}
```

### learner_course_completion
```json
{
  "completionstatus": {
    "completed": true,
    "aggregation": 1,
    "completions": [
      {
        "type": 4,
        "title": "Activity completion",
        "status": "Yes",
        "complete": true,
        "timecompleted": 1787520341,
        "details": {
          "type": "Activity completion",
          "criteria": "<a href=\"http://localhost:8080/mod/page/view.php?id=3\">Golden Path: معرفی ساختار سازمانی</a>",
          "requirement": "Viewing the page",
          "status": ""
        }
      }
    ]
  },
  "warnings": []
}
```

### learner_certificate
```json
{
  "success": true,
  "data": "{\"courseid\":2,\"certificate\":{\"id\":1,\"cmid\":2,\"name\":\"گواهی پایان دوره نمونه MVP\",\"available\":true},\"issue\":{\"id\":1,\"code\":\"NzJk7SleUf\",\"timecreated\":1787519560},\"downloadUrl\":\"http://localhost:8080/mod/customcert/view.php?id=2&downloadown=1\",\"verifyUrl\":\"http://localhost:8080/mod/customcert/verify_certificate.php?contextid=23&code=NzJk7SleUf\"}",
  "error": "null"
}
```

### teacher_course_learners
```json
{
  "success": true,
  "data": "{\"courseid\":2,\"learners\":[{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":null,\"timezone\":null}]}",
  "error": "null"
}
```

### teacher_learner_progress
```json
{
  "success": true,
  "data": "{\"courseid\":2,\"user\":{\"id\":4,\"username\":\"learner1\",\"firstname\":\"فراگیر\",\"lastname\":\"نمونه\",\"fullname\":\"فراگیر نمونه\",\"email\":\"learner1@example.test\",\"lang\":\"fa\",\"timezone\":\"Asia/Tehran\"},\"activities\":[{\"cmid\":3,\"modname\":\"page\",\"name\":\"Golden Path: معرفی ساختار سازمانی\",\"completionstate\":1,\"timemodified\":1787520341}],\"courseCompletion\":{\"complete\":true,\"timecompleted\":1787520341}}",
  "error": "null"
}
```

### admin_org_summary
```json
{
  "success": true,
  "data": "{\"organization\":{\"id\":2,\"name\":\"سازمان نمونه MVP\",\"idnumber\":\"org-demo-mvp\"},\"branch\":{\"id\":3,\"name\":\"شعبه مرکزی\",\"idnumber\":\"org-demo-mvp-central\"},\"cohort\":{\"id\":2,\"idnumber\":\"org-demo-learners\",\"memberCount\":1},\"courseCount\":1}",
  "error": "null"
}
```

## Representative security/error responses

### attack_learner_teacher_progress
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (View grades of other users)."
}
```

### attack_learner_admin_progress
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (View courses without participation)."
}
```

### attack_learner_private_course
```json
{
  "exception": "core\\exception\\require_login_exception",
  "errorcode": "requireloginerror",
  "message": "Course or activity not accessible."
}
```

### attack_learner_course_learners
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (View grades of other users)."
}
```

### attack_learner_admin_summary
```json
{
  "exception": "core\\exception\\required_capability_exception",
  "errorcode": "nopermissions",
  "message": "Sorry, but you do not currently have permissions to do that (Change site configuration)."
}
```

### attack_learner_customcert_list_issues_not_in_service
```json
{
  "exception": "webservice_access_exception",
  "errorcode": "accessexception",
  "message": "Access control exception"
}
```

### invalid_token
```json
{
  "exception": "core\\exception\\moodle_exception",
  "errorcode": "invalidtoken",
  "message": "Invalid token - token not found"
}
```

### invalid_parameter
```json
{
  "exception": "core\\exception\\invalid_parameter_exception",
  "errorcode": "invalidparameter",
  "message": "Invalid parameter value detected"
}
```

## Contract validation
```text
API-CONTRACT.md documents all 13 functions in service mvp_api.
scripts/test-checkpoint-2.2-api.sh called all documented custom functions and required native MVP functions.
All success calls returned ok=yes and all negative/IDOR/error calls returned ok=yes.
No failed API tests.
```

## Post-API smoke tests
```text
OK: login smoke test passed for admin
OK: login smoke test passed for teacher1
OK: login smoke test passed for learner1
Learner profile role: Learner
Activity: Golden Path: معرفی ساختار سازمانی cmid=3 completion=2 completionview=1
Activity completion state for learner: 1
Course completion criterion for activity exists: yes
Course completed for learner: yes
Certificate: گواهی پایان دوره نمونه MVP cmid=2 verifyany=1
Certificate availability references page: yes
Certificate issue for learner: yes id=1 code=NzJk7SleUf
Golden Path PDF exists: yes bytes=202967
Admin user exists: yes id=2
```
