#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [ -f .env ]; then
  set -a
  # shellcheck disable=SC1091
  source .env
  set +a
fi

BASE_URL="${MOODLE_WWWROOT:-http://localhost:8080}"
ARTIFACT_DIR="$ROOT_DIR/artifacts/golden-path"
mkdir -p "$ARTIFACT_DIR"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

php_var() {
  local expr="$1"
  php8.3 -r "define('CLI_SCRIPT', true); require '$ROOT_DIR/moodle/config.php'; global \$DB; $expr"
}

COURSE_ID="$(php_var 'echo $DB->get_field("course", "id", ["shortname" => "MVP-DEMO-101"], MUST_EXIST);')"
PAGE_CMID="$(php_var 'echo get_coursemodule_from_instance("page", $DB->get_field("page", "id", ["name" => "Golden Path: معرفی ساختار سازمانی"], MUST_EXIST), null, false, MUST_EXIST)->id;')"
CERT_CMID="$(php_var 'echo get_coursemodule_from_instance("customcert", $DB->get_field("customcert", "id", ["name" => "گواهی پایان دوره نمونه MVP"], MUST_EXIST), null, false, MUST_EXIST)->id;')"
CERT_CONTEXT_ID="$(php_var 'echo context_module::instance(get_coursemodule_from_instance("customcert", $DB->get_field("customcert", "id", ["name" => "گواهی پایان دوره نمونه MVP"], MUST_EXIST), null, false, MUST_EXIST)->id)->id;')"
CERT_CODE="$(php_var 'echo $DB->get_field("customcert_issues", "code", ["customcertid" => $DB->get_field("customcert", "id", ["name" => "گواهی پایان دوره نمونه MVP"], MUST_EXIST), "userid" => $DB->get_field("user", "id", ["username" => "learner1", "deleted" => 0], MUST_EXIST)], MUST_EXIST);')"

login_user() {
  local username="$1"
  local password="$2"
  local cookie="$3"
  local loginpage="$TMP_DIR/${username}.login.html"
  local postpage="$TMP_DIR/${username}.post.html"
  local token
  curl -fsSL -c "$cookie" "$BASE_URL/login/index.php" -o "$loginpage"
  token="$(sed -n 's/.*name="logintoken" value="\([^"]*\)".*/\1/p' "$loginpage" | head -n 1)"
  if [ -z "$token" ]; then
    echo "ERROR: could not extract logintoken for $username" >&2
    return 1
  fi
  curl -fsSL -b "$cookie" -c "$cookie" \
    -d "anchor=" \
    --data-urlencode "logintoken=$token" \
    --data-urlencode "username=$username" \
    --data-urlencode "password=$password" \
    "$BASE_URL/login/index.php" -o "$postpage"
  if grep -qiE 'loginerrormessage|Invalid login|نام کاربری یا رمز' "$postpage"; then
    echo "ERROR: login failed for $username" >&2
    return 1
  fi
}

LEARNER_COOKIE="$TMP_DIR/learner.cookie"
TEACHER_COOKIE="$TMP_DIR/teacher.cookie"
ADMIN_COOKIE="$TMP_DIR/admin.cookie"

login_user "${MOODLE_LEARNER_USER:-learner1}" "${MOODLE_LEARNER_PASS:-Learner123!ChangeMe}" "$LEARNER_COOKIE"
login_user "${MOODLE_TEACHER_USER:-teacher1}" "${MOODLE_TEACHER_PASS:-Teacher123!ChangeMe}" "$TEACHER_COOKIE"
login_user "${MOODLE_ADMIN_USER:-admin}" "${MOODLE_ADMIN_PASS:-Admin123!ChangeMe}" "$ADMIN_COOKIE"

curl -fsSL -b "$ADMIN_COOKIE" "$BASE_URL/my/" -o "$ARTIFACT_DIR/admin-dashboard.html"
curl -fsSL -b "$TEACHER_COOKIE" "$BASE_URL/course/view.php?id=$COURSE_ID" -o "$ARTIFACT_DIR/teacher-course-view.html"
curl -fsSL -b "$LEARNER_COOKIE" "$BASE_URL/course/view.php?id=$COURSE_ID" -o "$ARTIFACT_DIR/learner-course-view.html"

# The real learner activity interaction: viewing the page triggers automatic activity completion.
curl -fsSL -b "$LEARNER_COOKIE" "$BASE_URL/mod/page/view.php?id=$PAGE_CMID" -o "$ARTIFACT_DIR/learner-activity-page.html"

ACTIVITY_STATE="$(php8.3 -r "define('CLI_SCRIPT', true); require '$ROOT_DIR/moodle/config.php'; global \$DB; \$userid=\$DB->get_field('user','id',['username'=>'learner1','deleted'=>0], MUST_EXIST); \$cmid=(int)'$PAGE_CMID'; \$completion=\$DB->get_record('course_modules_completion', ['userid'=>\$userid, 'coursemoduleid'=>\$cmid]); echo \$completion ? \$completion->completionstate : 'missing';")"
if [ "$ACTIVITY_STATE" != "1" ]; then
  echo "ERROR: learner activity completion was not recorded, state=$ACTIVITY_STATE" >&2
  exit 1
fi

# Course completion aggregation normally happens via completion tasks/cron. Run the core API explicitly for this E2E smoke.
php8.3 "$ROOT_DIR/scripts/mark-course-completion-2.1.php" > "$ARTIFACT_DIR/course-completion-aggregation.txt"

COURSE_COMPLETED="$(php8.3 -r "define('CLI_SCRIPT', true); require '$ROOT_DIR/moodle/config.php'; global \$DB; \$userid=\$DB->get_field('user','id',['username'=>'learner1','deleted'=>0], MUST_EXIST); \$cc=\$DB->get_record('course_completions', ['userid'=>\$userid, 'course'=>(int)'$COURSE_ID']); echo (!empty(\$cc->timecompleted)) ? 'yes' : 'no';")"
if [ "$COURSE_COMPLETED" != "yes" ]; then
  echo "ERROR: course completion not marked for learner1" >&2
  exit 1
fi

curl -fsSL -b "$LEARNER_COOKIE" "$BASE_URL/mod/customcert/view.php?id=$CERT_CMID" -o "$ARTIFACT_DIR/learner-certificate-page.html"
SESSKEY="$(grep -oE 'sesskey=[A-Za-z0-9]+' "$ARTIFACT_DIR/learner-certificate-page.html" | head -n 1 | cut -d= -f2)"
if [ -z "$SESSKEY" ]; then
  SESSKEY="$(grep -oE '"sesskey":"[A-Za-z0-9]+' "$ARTIFACT_DIR/learner-certificate-page.html" | head -n 1 | cut -d'"' -f4)"
fi
curl -fsSL -b "$LEARNER_COOKIE" -d "sesskey=$SESSKEY" "$BASE_URL/mod/customcert/view.php?id=$CERT_CMID&downloadown=1" \
  -D "$ARTIFACT_DIR/golden-path-certificate-download-headers.txt" \
  -o "$ARTIFACT_DIR/golden-path-learner1-certificate.pdf"

if ! file "$ARTIFACT_DIR/golden-path-learner1-certificate.pdf" | grep -q 'PDF document'; then
  echo "ERROR: certificate download did not produce a PDF" >&2
  exit 1
fi

curl -fsSL "$BASE_URL/mod/customcert/verify_certificate.php?contextid=$CERT_CONTEXT_ID&code=$CERT_CODE" \
  -o "$ARTIFACT_DIR/golden-path-certificate-verification.html"

if ! grep -q 'فراگیر نمونه\|گواهی پایان دوره نمونه MVP' "$ARTIFACT_DIR/golden-path-certificate-verification.html"; then
  echo "ERROR: certificate verification page does not contain expected issue details" >&2
  exit 1
fi

echo "Organization: سازمان نمونه MVP"
echo "Branch: شعبه مرکزی"
echo "Cohort: org-demo-learners"
echo "Learner: learner1"
echo "Course: MVP-DEMO-101 (id=$COURSE_ID)"
echo "Activity: Golden Path page (cmid=$PAGE_CMID) completion_state=$ACTIVITY_STATE"
echo "Course completion: $COURSE_COMPLETED"
echo "Certificate: cmid=$CERT_CMID PDF=$ARTIFACT_DIR/golden-path-learner1-certificate.pdf"
echo "Verification URL tested: $BASE_URL/mod/customcert/verify_certificate.php?contextid=$CERT_CONTEXT_ID&code=$CERT_CODE"
echo "Teacher course access: OK"
echo "Admin dashboard access: OK"
