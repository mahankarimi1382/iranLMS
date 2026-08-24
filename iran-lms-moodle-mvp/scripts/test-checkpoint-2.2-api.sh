#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"
BASE_URL="${MOODLE_WWWROOT:-http://localhost:8080}"
ARTIFACT_DIR="$ROOT_DIR/artifacts/api"
mkdir -p "$ARTIFACT_DIR/responses"

if [ -f "$ARTIFACT_DIR/.tokens.env" ]; then
  set -a
  # shellcheck disable=SC1090
  source "$ARTIFACT_DIR/.tokens.env"
  set +a
else
  echo "Missing $ARTIFACT_DIR/.tokens.env; run scripts/setup-checkpoint-2.2.php first" >&2
  exit 1
fi

php_value() {
  local expr="$1"
  php8.3 -r "define('CLI_SCRIPT', true); require '$ROOT_DIR/moodle/config.php'; global \$DB; $expr"
}

LEARNER_ID="$(php_value 'echo $DB->get_field("user", "id", ["username" => "learner1", "deleted" => 0], MUST_EXIST);')"
TEACHER_ID="$(php_value 'echo $DB->get_field("user", "id", ["username" => "teacher1", "deleted" => 0], MUST_EXIST);')"
ADMIN_ID="$(php_value 'echo $DB->get_field("user", "id", ["username" => "admin", "deleted" => 0], MUST_EXIST);')"
COURSE_ID="$(php_value 'echo $DB->get_field("course", "id", ["shortname" => "MVP-DEMO-101"], MUST_EXIST);')"
PRIVATE_COURSE_ID="$(php_value 'echo $DB->get_field("course", "id", ["shortname" => "MVP-PRIVATE-999"], MUST_EXIST);')"

call_api() {
  local label="$1" token="$2" function="$3" expected="$4"
  shift 4
  local outfile="$ARTIFACT_DIR/responses/${label}.json"
  curl -sS "$BASE_URL/webservice/rest/server.php" \
    --data-urlencode "wstoken=$token" \
    --data-urlencode "moodlewsrestformat=json" \
    --data-urlencode "wsfunction=$function" \
    "$@" | jq . > "$outfile"
  local ok="no"
  if [ "$expected" = "success" ]; then
    if jq -e 'if type == "array" then true elif (.success == true) then true elif has("exception") then false else true end' "$outfile" >/dev/null; then ok="yes"; fi
  else
    if jq -e 'has("exception") or (.success == false)' "$outfile" >/dev/null; then ok="yes"; fi
  fi
  echo "$label,$function,$expected,$ok,$outfile" >> "$ARTIFACT_DIR/api-test-results.csv"
  if [ "$ok" != "yes" ]; then
    echo "ERROR: $label expected $expected but got:" >&2
    cat "$outfile" >&2
    exit 1
  fi
}

: > "$ARTIFACT_DIR/api-test-results.csv"
echo "label,function,expected,ok,response_file" > "$ARTIFACT_DIR/api-test-results.csv"

# Token generation via Moodle standard login/token.php for learner and teacher.
curl -sS "$BASE_URL/login/token.php" \
  --data-urlencode username=learner1 \
  --data-urlencode 'password=Learner123!ChangeMe' \
  --data-urlencode service=mvp_api | jq 'has("token") and (has("error")|not)' > "$ARTIFACT_DIR/login-token-learner-ok.txt"
curl -sS "$BASE_URL/login/token.php" \
  --data-urlencode username=teacher1 \
  --data-urlencode 'password=Teacher123!ChangeMe' \
  --data-urlencode service=mvp_api | jq 'has("token") and (has("error")|not)' > "$ARTIFACT_DIR/login-token-teacher-ok.txt"

# Learner flow.
call_api learner_current_user "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_current_user success
call_api learner_site_info "$MVP_API_LEARNER_TOKEN" core_webservice_get_site_info success
call_api learner_my_courses "$MVP_API_LEARNER_TOKEN" core_enrol_get_users_courses success --data-urlencode "userid=$LEARNER_ID"
call_api learner_org_context "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_organization_context success
call_api learner_course_details "$MVP_API_LEARNER_TOKEN" core_course_get_courses_by_field success --data-urlencode field=shortname --data-urlencode value=MVP-DEMO-101
call_api learner_course_contents "$MVP_API_LEARNER_TOKEN" core_course_get_contents success --data-urlencode "courseid=$COURSE_ID"
call_api learner_activity_completion "$MVP_API_LEARNER_TOKEN" core_completion_get_activities_completion_status success --data-urlencode "courseid=$COURSE_ID" --data-urlencode "userid=$LEARNER_ID"
call_api learner_course_completion "$MVP_API_LEARNER_TOKEN" core_completion_get_course_completion_status success --data-urlencode "courseid=$COURSE_ID" --data-urlencode "userid=$LEARNER_ID"
call_api learner_certificate "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_course_certificate success --data-urlencode "courseid=$COURSE_ID"
call_api learner_progress_self "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_progress success --data-urlencode "courseid=$COURSE_ID" --data-urlencode userid=0

# Teacher flow.
call_api teacher_current_user "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_current_user success
call_api teacher_my_courses "$MVP_API_TEACHER_TOKEN" core_enrol_get_users_courses success --data-urlencode "userid=$TEACHER_ID"
call_api teacher_course_learners "$MVP_API_TEACHER_TOKEN" local_mvpapi_teacher_get_course_learners success --data-urlencode "courseid=$COURSE_ID"
call_api teacher_learner_progress "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_learner_progress success --data-urlencode "courseid=$COURSE_ID" --data-urlencode "userid=$LEARNER_ID"

# Admin flow.
call_api admin_current_user "$MVP_API_ADMIN_TOKEN" local_mvpapi_get_current_user success
call_api admin_org_summary "$MVP_API_ADMIN_TOKEN" local_mvpapi_admin_get_organization_summary success
call_api admin_course_learners "$MVP_API_ADMIN_TOKEN" local_mvpapi_teacher_get_course_learners success --data-urlencode "courseid=$COURSE_ID"

# Authorization / IDOR / error tests.
call_api attack_learner_teacher_progress "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_progress error --data-urlencode "courseid=$COURSE_ID" --data-urlencode "userid=$TEACHER_ID"
call_api attack_learner_admin_progress "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_progress error --data-urlencode "courseid=$COURSE_ID" --data-urlencode "userid=$ADMIN_ID"
call_api attack_learner_private_course "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_progress error --data-urlencode "courseid=$PRIVATE_COURSE_ID" --data-urlencode userid=0
call_api attack_learner_course_learners "$MVP_API_LEARNER_TOKEN" local_mvpapi_teacher_get_course_learners error --data-urlencode "courseid=$COURSE_ID"
call_api attack_learner_admin_summary "$MVP_API_LEARNER_TOKEN" local_mvpapi_admin_get_organization_summary error
call_api attack_learner_customcert_list_issues_not_in_service "$MVP_API_LEARNER_TOKEN" mod_customcert_list_issues error --data-urlencode "certificateid=1"
call_api invalid_token invalid-token local_mvpapi_get_current_user error
call_api invalid_parameter "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_course_certificate error --data-urlencode courseid=abc

# Minimal contract validation: all documented custom functions respond and required native functions are in service.
php8.3 -r "define('CLI_SCRIPT', true); require '$ROOT_DIR/moodle/config.php'; global \$DB; \$svc=\$DB->get_record('external_services',['shortname'=>'mvp_api'], '*', MUST_EXIST); echo 'service_id=' . \$svc->id . PHP_EOL; echo 'service_function_count=' . \$DB->count_records('external_services_functions',['externalserviceid'=>\$svc->id]) . PHP_EOL;" > "$ARTIFACT_DIR/service-configuration.txt"

echo "API tests completed. Results: $ARTIFACT_DIR/api-test-results.csv"
cat "$ARTIFACT_DIR/api-test-results.csv"
