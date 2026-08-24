#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"
BASE_URL="${MOODLE_WWWROOT:-http://localhost:8080}"
ARTIFACT_DIR="$ROOT_DIR/artifacts/reporting"
mkdir -p "$ARTIFACT_DIR/responses"

if [ ! -f artifacts/api/.tokens.env ]; then
  php8.3 scripts/setup-checkpoint-2.2.php >/dev/null
fi
set -a
# shellcheck disable=SC1091
source artifacts/api/.tokens.env
set +a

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
  echo "$label,$function,$expected,$ok,$outfile" >> "$ARTIFACT_DIR/reporting-test-results.csv"
  if [ "$ok" != "yes" ]; then
    echo "ERROR: $label expected $expected but got:" >&2
    cat "$outfile" >&2
    exit 1
  fi
}

echo "label,function,expected,ok,response_file" > "$ARTIFACT_DIR/reporting-test-results.csv"

# Learner reporting.
call_api learner_self_report "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_report success --data-urlencode userid=0
call_api learner_course_progress_report "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_progress success --data-urlencode "courseid=$COURSE_ID" --data-urlencode userid=0
call_api learner_certificate_report "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_course_certificate success --data-urlencode "courseid=$COURSE_ID"
call_api learner_attempt_teacher_report "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_report error --data-urlencode "userid=$TEACHER_ID"
call_api learner_attempt_admin_report "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_learner_report error --data-urlencode "userid=$ADMIN_ID"

# Teacher reporting.
call_api teacher_course_report "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_teacher_course_report success --data-urlencode "courseid=$COURSE_ID"
call_api teacher_learners_report "$MVP_API_TEACHER_TOKEN" local_mvpapi_teacher_get_course_learners success --data-urlencode "courseid=$COURSE_ID"
call_api teacher_learner_progress_report "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_learner_progress success --data-urlencode "courseid=$COURSE_ID" --data-urlencode "userid=$LEARNER_ID"
call_api teacher_course_report_csv "$MVP_API_TEACHER_TOKEN" local_mvpapi_export_teacher_course_report_csv success --data-urlencode "courseid=$COURSE_ID"
call_api teacher_attempt_private_course "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_teacher_course_report error --data-urlencode "courseid=$PRIVATE_COURSE_ID"

# Organization/Admin reporting.
call_api orgmanager_org_report "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_organization_report success --data-urlencode organizationidnumber=org-demo-mvp
call_api orgmanager_attempt_other_org "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_organization_report error --data-urlencode organizationidnumber=org-other-mvp
call_api learner_attempt_org_report "$MVP_API_LEARNER_TOKEN" local_mvpapi_get_organization_report error --data-urlencode organizationidnumber=org-demo-mvp
call_api admin_org_report "$MVP_API_ADMIN_TOKEN" local_mvpapi_get_organization_report success --data-urlencode organizationidnumber=org-demo-mvp
call_api admin_old_org_summary "$MVP_API_ADMIN_TOKEN" local_mvpapi_admin_get_organization_summary success

# Error/security basics.
call_api invalid_token_reporting invalid-token local_mvpapi_get_learner_report error --data-urlencode userid=0
call_api invalid_parameter_reporting "$MVP_API_TEACHER_TOKEN" local_mvpapi_get_teacher_course_report error --data-urlencode courseid=abc

# Extract CSV export content as a real CSV artifact for MVP export evidence.
jq -r '.data | fromjson | .content' "$ARTIFACT_DIR/responses/teacher_course_report_csv.json" > "$ARTIFACT_DIR/teacher-course-report.csv"

# Store normalized summary snippets for easier review.
for f in learner_self_report teacher_course_report orgmanager_org_report admin_org_report; do
  jq -r '.data | fromjson' "$ARTIFACT_DIR/responses/${f}.json" > "$ARTIFACT_DIR/responses/${f}.decoded.json"
done

echo "Reporting API tests completed. Results: $ARTIFACT_DIR/reporting-test-results.csv"
cat "$ARTIFACT_DIR/reporting-test-results.csv"
