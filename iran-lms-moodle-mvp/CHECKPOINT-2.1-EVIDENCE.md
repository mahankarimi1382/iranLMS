# Checkpoint 2.1 Evidence — Organization Structure + Golden Path

Date: 2026-08-24 (Asia/Tehran)

## Setup command output
```text
== Checkpoint 2.1 organization structure ==
Error: lib/moodlelib.php email_to_user(): Invalid address:  (From): noreply@localhost
Error: lib/moodlelib.php email_to_user(): Invalid address:  (From): noreply@localhost
Organization category: سازمان نمونه MVP (org-demo-mvp) id=2
Branch category: شعبه مرکزی (org-demo-mvp-central) id=3
Org manager role: organizationmanager id=9
Learner cohort: org-demo-learners id=2
Course group: MVP Branch Central id=1
Grouping: MVP Branch Grouping id=1
Course: MVP-DEMO-101 id=2 category=3
Golden Path page cmid=3
Custom certificate cmid=2
```

## E2E Golden Path command output
```text
Organization: سازمان نمونه MVP
Branch: شعبه مرکزی
Cohort: org-demo-learners
Learner: learner1
Course: MVP-DEMO-101 (id=2)
Activity: Golden Path page (cmid=3) completion_state=1
Course completion: yes
Certificate: cmid=2 PDF=/home/user/iran-lms-moodle-mvp/artifacts/golden-path/golden-path-learner1-certificate.pdf
Verification URL tested: http://localhost:8080/mod/customcert/verify_certificate.php?contextid=23&code=NzJk7SleUf
Teacher course access: OK
Admin dashboard access: OK
```

## Structured verification
```text
Moodle release: 4.5.13+ (Build: 20260818)
Organization: سازمان نمونه MVP idnumber=org-demo-mvp id=2
Branch: شعبه مرکزی idnumber=org-demo-mvp-central parent=2
Course: MVP-DEMO-101 id=2 category=3 enablecompletion=1
Organization manager role exists: yes id=9
Teacher assigned organizationmanager at org category: yes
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
Certificate issue for learner: yes id=1 code=NzJk7SleUf
Golden Path PDF exists: yes bytes=203111
Admin user exists: yes id=2
```

## Login smoke tests after organization/role changes
```text
OK: login smoke test passed for admin
OK: login smoke test passed for teacher1
OK: login smoke test passed for learner1
```

## HTTP / Artifact evidence
```text
login_page_http=200
artifacts/golden-path/golden-path-learner1-certificate.pdf: PDF document, version 1.7, 1 page(s)
203111 artifacts/golden-path/golden-path-learner1-certificate.pdf
artifacts/golden-path/learner-activity-page.html:                HTML document, Unicode text, UTF-8 text, with very long lines (10461)
artifacts/golden-path/learner-certificate-page.html:             HTML document, Unicode text, UTF-8 text, with very long lines (10461)
artifacts/golden-path/golden-path-certificate-verification.html: HTML document, Unicode text, UTF-8 text, with very long lines (10461)
137325 artifacts/golden-path/learner-activity-page.html
136817 artifacts/golden-path/learner-certificate-page.html
 29375 artifacts/golden-path/golden-path-certificate-verification.html
303517 total
```

Certificate download headers:
```http
HTTP/1.1 200 OK
Host: localhost:8080
Date: Sun, 23 Aug 2026 21:28:21 GMT
Connection: close
X-Powered-By: PHP/8.3.33
Content-Description: File Transfer
Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1
Pragma: public
Expires: Sat, 26 Jul 1997 05:00:00 GMT
Last-Modified: Sun, 23 Aug 2026 21:28:21 GMT
Content-Type: application/force-download
Content-Type: application/octet-stream
Content-Type: application/download
Content-Type: application/pdf
Content-Disposition: attachment; filename="MVP-CERT---MVP-DEMO-101-2026-08-24.pdf"; filename*=UTF-8''MVP-CERT---MVP-DEMO-101-2026-08-24.pdf
Content-Transfer-Encoding: binary
Content-Length: 203111

```

Organization profile CSV:
```csv
username,field,value
admin,mvp_branch,System
admin,mvp_org_role,Administrator
admin,mvp_organization,سازمان نمونه MVP
learner1,mvp_branch,شعبه مرکزی
learner1,mvp_org_role,Learner
learner1,mvp_organization,سازمان نمونه MVP
teacher1,mvp_branch,شعبه مرکزی
teacher1,mvp_org_role,Organization Manager / Teacher
teacher1,mvp_organization,سازمان نمونه MVP
```

Golden Path HTML markers:
```text
artifacts/golden-path/learner-activity-page.html:5:    <title>MVP-DEMO-101: Golden Path: معرفی ساختار سازمانی | Iran LMS MVP</title>
artifacts/golden-path/learner-activity-page.html:8:<meta name="keywords" content="moodle, MVP-DEMO-101: Golden Path: معرفی ساختار سازمانی | Iran LMS MVP" />
artifacts/golden-path/learner-activity-page.html:203:                                                        <span class="userinitials size-35" title="فراگیر نمونه" aria-label="فراگیر نمونه" role="img">فن</span>
artifacts/golden-path/learner-activity-page.html:420:                        MVP-DEMO-101
artifacts/golden-path/learner-activity-page.html:490:                                        <div class="no-overflow">فعالیت آموزشی قابل تکمیل برای مسیر طلایی MVP.</div>
artifacts/golden-path/learner-activity-page.html:493:                        <div role="main"><div class="box py-3 generalbox center clearfix"><div class="no-overflow"><h2>مسیر طلایی LMS سازمانی</h2><p>سازمان نمونه MVP → شعبه مرکزی → فراگیر → دوره → تکمیل فعالیت → گواهی.</p></div></div><div class="modified">Last modified: Monday, 24 August 2026, 12:55 AM</div></div>
artifacts/golden-path/learner-activity-page.html:516:                        <div class="logininfo">You are logged in as <a href="http://localhost:8080/user/profile.php?id=4">فراگیر نمونه</a> (<a href="http://localhost:8080/login/logout.php?sesskey=MczUPD40ac">Log out</a>)</div>
artifacts/golden-path/learner-certificate-page.html:5:    <title>گواهی پایان دوره نمونه MVP | Iran LMS MVP</title>
artifacts/golden-path/learner-certificate-page.html:8:<meta name="keywords" content="moodle, گواهی پایان دوره نمونه MVP | Iran LMS MVP" />
artifacts/golden-path/learner-certificate-page.html:203:                                                        <span class="userinitials size-35" title="فراگیر نمونه" aria-label="فراگیر نمونه" role="img">فن</span>
artifacts/golden-path/learner-certificate-page.html:420:                        MVP-DEMO-101
artifacts/golden-path/learner-certificate-page.html:436:                        گواهی پایان دوره نمونه MVP
artifacts/golden-path/learner-certificate-page.html:457:        <h1 class="h2 mb-0">گواهی پایان دوره نمونه MVP</h1>
artifacts/golden-path/learner-certificate-page.html:477:                                    <div data-region="activity-information" data-activityname="گواهی پایان دوره نمونه MVP" class="activity-information">
artifacts/golden-path/learner-certificate-page.html:519:                        <div class="logininfo">You are logged in as <a href="http://localhost:8080/user/profile.php?id=4">فراگیر نمونه</a> (<a href="http://localhost:8080/login/logout.php?sesskey=MczUPD40ac">Log out</a>)</div>
artifacts/golden-path/golden-path-certificate-verification.html:5:    <title>گواهی پایان دوره نمونه MVP | Iran LMS MVP</title>
artifacts/golden-path/golden-path-certificate-verification.html:8:<meta name="keywords" content="moodle, گواهی پایان دوره نمونه MVP | Iran LMS MVP" />
artifacts/golden-path/golden-path-certificate-verification.html:154:        <h1 class="h2 mb-0">گواهی پایان دوره نمونه MVP</h1>
artifacts/golden-path/golden-path-certificate-verification.html:229:            <li><strong>Full name:</strong> <a href="http://localhost:8080/user/view.php?id=4&amp;course=2">فراگیر نمونه</a></li>
artifacts/golden-path/golden-path-certificate-verification.html:231:            <li><strong>Certificate:</strong> گواهی پایان دوره نمونه MVP</li>
```

## Service status
```text
● mariadb.service - MariaDB 11.8.6 database server
     Loaded: loaded (/usr/lib/systemd/system/mariadb.service; enabled; preset: enabled)
     Active: active (running) since Sun 2026-08-23 20:56:49 UTC; 31min ago
 Invocation: c5f9b10c78b34ca5b9cd2b09b144445a
       Docs: man:mariadbd(8)
             https://mariadb.com/kb/en/library/systemd/
   Main PID: 14015 (mariadbd)
     Status: "Taking your SQL requests now..."
● redis-server.service - Advanced key-value store
     Loaded: loaded (/usr/lib/systemd/system/redis-server.service; enabled; preset: enabled)
     Active: active (running) since Sun 2026-08-23 20:56:50 UTC; 31min ago
 Invocation: 8447d5f95faf442299bf46746dd4e3cd
       Docs: http://redis.io/documentation,
             man:redis-server(1)
   Main PID: 14063 (redis-server)
     Status: "Ready to accept connections"
LISTEN 0      80         127.0.0.1:3306       0.0.0.0:*                                     
LISTEN 0      511        127.0.0.1:6379       0.0.0.0:*                                     
LISTEN 0      4096         0.0.0.0:8080       0.0.0.0:*    users:(("php8.3",pid=32993,fd=5))
LISTEN 0      5       169.254.0.21:6379       0.0.0.0:*                                     
LISTEN 0      5       169.254.0.21:3306       0.0.0.0:*                                     
LISTEN 0      511            [::1]:6379          [::]:*                                     
```
