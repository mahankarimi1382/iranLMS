<?php
namespace local_mvpapi;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use context_course;
use context_coursecat;
use context_system;
use moodle_exception;
use required_capability_exception;

class external extends external_api {
    private static function response_parameters(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'True on success'),
            'data' => new external_value(PARAM_RAW, 'JSON encoded response payload object'),
            'error' => new external_value(PARAM_RAW, 'JSON encoded error object or null'),
        ]);
    }

    private static function ok(array $data): array {
        return ['success' => true, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'error' => 'null'];
    }

    private static function user_summary(\stdClass $user): array {
        return [
            'id' => (int)$user->id,
            'username' => $user->username,
            'firstname' => $user->firstname,
            'lastname' => $user->lastname,
            'fullname' => fullname($user),
            'email' => $user->email,
            'lang' => $user->lang,
            'timezone' => $user->timezone,
        ];
    }

    private static function get_course_or_throw(int $courseid): \stdClass {
        global $DB;
        $course = $DB->get_record('course', ['id' => $courseid], '*', IGNORE_MISSING);
        if (!$course || (int)$course->id === SITEID) {
            throw new moodle_exception('invalidcourseid', 'error', '', $courseid);
        }
        return $course;
    }

    private static function require_course_user_access(\stdClass $course, ?int $userid = null): context_course {
        global $USER;
        $context = context_course::instance($course->id);
        self::validate_context($context);
        $userid = $userid ?: $USER->id;
        if (!is_enrolled($context, (object)['id' => $userid], '', true) && !has_capability('moodle/course:view', $context)) {
            throw new required_capability_exception($context, 'moodle/course:view', 'nopermissions', '');
        }
        return $context;
    }

    private static function can_view_other_user_in_course(int $courseid, int $targetuserid): bool {
        global $USER;
        if ((int)$USER->id === (int)$targetuserid) {
            return true;
        }
        $context = context_course::instance($courseid);
        return has_capability('moodle/grade:viewall', $context) || has_capability('moodle/site:config', context_system::instance());
    }

    public static function get_current_user_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }
    public static function get_current_user(): array {
        global $USER;
        self::validate_parameters(self::get_current_user_parameters(), []);
        return self::ok(['user' => self::user_summary($USER), 'authenticated' => isloggedin() && !isguestuser()]);
    }
    public static function get_current_user_returns(): external_single_structure { return self::response_parameters(); }

    public static function get_organization_context_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }
    public static function get_organization_context(): array {
        global $DB, $USER;
        self::validate_parameters(self::get_organization_context_parameters(), []);
        $systemcontext = context_system::instance();
        self::validate_context($systemcontext);

        $profile = $DB->get_records_sql_menu("SELECT f.shortname, d.data
              FROM {user_info_field} f
              JOIN {user_info_data} d ON d.fieldid = f.id
             WHERE d.userid = :userid
               AND f.shortname IN ('mvp_organization', 'mvp_branch', 'mvp_org_role')", ['userid' => $USER->id]);
        $orgcat = $DB->get_record('course_categories', ['idnumber' => 'org-demo-mvp']);
        $branchcat = $DB->get_record('course_categories', ['idnumber' => 'org-demo-mvp-central']);
        $cohorts = [];
        $records = $DB->get_records_sql("SELECT c.id, c.name, c.idnumber
              FROM {cohort} c
              JOIN {cohort_members} cm ON cm.cohortid = c.id
             WHERE cm.userid = :userid
          ORDER BY c.idnumber", ['userid' => $USER->id]);
        foreach ($records as $c) {
            $cohorts[] = ['id' => (int)$c->id, 'name' => $c->name, 'idnumber' => $c->idnumber];
        }
        return self::ok([
            'organization' => ['id' => $orgcat ? (int)$orgcat->id : null, 'name' => $profile['mvp_organization'] ?? null, 'idnumber' => $orgcat->idnumber ?? null],
            'branch' => ['id' => $branchcat ? (int)$branchcat->id : null, 'name' => $profile['mvp_branch'] ?? null, 'idnumber' => $branchcat->idnumber ?? null],
            'organizationalRole' => $profile['mvp_org_role'] ?? null,
            'cohorts' => $cohorts,
        ]);
    }
    public static function get_organization_context_returns(): external_single_structure { return self::response_parameters(); }

    public static function get_course_certificate_parameters(): external_function_parameters {
        return new external_function_parameters(['courseid' => new external_value(PARAM_INT, 'Course id')]);
    }
    public static function get_course_certificate(int $courseid): array {
        global $DB, $USER, $CFG;
        ['courseid' => $courseid] = self::validate_parameters(self::get_course_certificate_parameters(), ['courseid' => $courseid]);
        $course = self::get_course_or_throw($courseid);
        $context = self::require_course_user_access($course, $USER->id);
        if (!is_enrolled($context, $USER, '', true) && !has_capability('moodle/site:config', context_system::instance())) {
            throw new required_capability_exception($context, 'moodle/course:view', 'nopermissions', '');
        }
        $cert = $DB->get_record('customcert', ['course' => $course->id], '*', IGNORE_MULTIPLE);
        if (!$cert) {
            throw new moodle_exception('notfound', 'error', '', 'customcert');
        }
        $cm = get_coursemodule_from_instance('customcert', $cert->id, $course->id, false, MUST_EXIST);
        $issue = $DB->get_record('customcert_issues', ['customcertid' => $cert->id, 'userid' => $USER->id], '*', IGNORE_MISSING);
        return self::ok([
            'courseid' => (int)$course->id,
            'certificate' => ['id' => (int)$cert->id, 'cmid' => (int)$cm->id, 'name' => $cert->name, 'available' => true],
            'issue' => $issue ? ['id' => (int)$issue->id, 'code' => $issue->code, 'timecreated' => (int)$issue->timecreated] : null,
            'downloadUrl' => $CFG->wwwroot . '/mod/customcert/view.php?id=' . $cm->id . '&downloadown=1',
            'verifyUrl' => $issue ? $CFG->wwwroot . '/mod/customcert/verify_certificate.php?contextid=' . \context_module::instance($cm->id)->id . '&code=' . rawurlencode($issue->code) : null,
        ]);
    }
    public static function get_course_certificate_returns(): external_single_structure { return self::response_parameters(); }

    public static function get_learner_progress_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'userid' => new external_value(PARAM_INT, 'Learner user id; use 0 for current user', VALUE_DEFAULT, 0),
        ]);
    }
    public static function get_learner_progress(int $courseid, int $userid = 0): array {
        global $DB, $USER;
        $params = self::validate_parameters(self::get_learner_progress_parameters(), ['courseid' => $courseid, 'userid' => $userid]);
        $course = self::get_course_or_throw($params['courseid']);
        $targetuserid = $params['userid'] ?: $USER->id;
        $context = self::require_course_user_access($course, $targetuserid);
        if (!self::can_view_other_user_in_course($course->id, $targetuserid)) {
            throw new required_capability_exception($context, 'moodle/grade:viewall', 'nopermissions', '');
        }
        $target = $DB->get_record('user', ['id' => $targetuserid, 'deleted' => 0], '*', MUST_EXIST);
        if (!is_enrolled($context, $target, '', true)) {
            throw new moodle_exception('notenrolled', 'error');
        }
        $activities = [];
        $modinfo = get_fast_modinfo($course, $targetuserid);
        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->uservisible || empty($cm->completion)) { continue; }
            $completion = $DB->get_record('course_modules_completion', ['userid' => $targetuserid, 'coursemoduleid' => $cm->id]);
            $activities[] = [
                'cmid' => (int)$cm->id,
                'modname' => $cm->modname,
                'name' => $cm->name,
                'completionstate' => $completion ? (int)$completion->completionstate : 0,
                'timemodified' => $completion ? (int)$completion->timemodified : null,
            ];
        }
        $cc = $DB->get_record('course_completions', ['course' => $course->id, 'userid' => $targetuserid]);
        return self::ok([
            'courseid' => (int)$course->id,
            'user' => self::user_summary($target),
            'activities' => $activities,
            'courseCompletion' => ['complete' => !empty($cc->timecompleted), 'timecompleted' => !empty($cc->timecompleted) ? (int)$cc->timecompleted : null],
        ]);
    }
    public static function get_learner_progress_returns(): external_single_structure { return self::response_parameters(); }

    public static function teacher_get_course_learners_parameters(): external_function_parameters {
        return new external_function_parameters(['courseid' => new external_value(PARAM_INT, 'Course id')]);
    }
    public static function teacher_get_course_learners(int $courseid): array {
        global $DB;
        ['courseid' => $courseid] = self::validate_parameters(self::teacher_get_course_learners_parameters(), ['courseid' => $courseid]);
        $course = self::get_course_or_throw($courseid);
        $context = context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/grade:viewall', $context);
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $learners = get_role_users($studentrole->id, $context, false, 'u.id, u.username, u.firstname, u.lastname, u.email', 'u.lastname, u.firstname');
        $data = [];
        foreach ($learners as $u) { $data[] = self::user_summary($u); }
        return self::ok(['courseid' => (int)$course->id, 'learners' => $data]);
    }
    public static function teacher_get_course_learners_returns(): external_single_structure { return self::response_parameters(); }

    public static function admin_get_organization_summary_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }
    public static function admin_get_organization_summary(): array {
        global $DB;
        self::validate_parameters(self::admin_get_organization_summary_parameters(), []);
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);
        $org = $DB->get_record('course_categories', ['idnumber' => 'org-demo-mvp'], '*', MUST_EXIST);
        $branch = $DB->get_record('course_categories', ['idnumber' => 'org-demo-mvp-central'], '*', MUST_EXIST);
        $cohort = $DB->get_record('cohort', ['idnumber' => 'org-demo-learners'], '*', MUST_EXIST);
        $cohortcount = $DB->count_records('cohort_members', ['cohortid' => $cohort->id]);
        $coursecount = $DB->count_records('course', ['category' => $branch->id]);
        return self::ok([
            'organization' => ['id' => (int)$org->id, 'name' => $org->name, 'idnumber' => $org->idnumber],
            'branch' => ['id' => (int)$branch->id, 'name' => $branch->name, 'idnumber' => $branch->idnumber],
            'cohort' => ['id' => (int)$cohort->id, 'idnumber' => $cohort->idnumber, 'memberCount' => (int)$cohortcount],
            'courseCount' => (int)$coursecount,
        ]);
    }
    public static function admin_get_organization_summary_returns(): external_single_structure { return self::response_parameters(); }
}
