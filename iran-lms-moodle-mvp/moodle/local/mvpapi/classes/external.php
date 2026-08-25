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

    private static function is_complete_state(int $state): bool {
        // COMPLETION_COMPLETE (1) and COMPLETION_COMPLETE_PASS (2) both count as complete.
        return $state === 1 || $state === 2;
    }

    private static function course_progress(int $courseid, int $userid): array {
        global $DB;
        $course = self::get_course_or_throw($courseid);
        $activities = [];
        $completed = 0;
        $modinfo = get_fast_modinfo($course, $userid);
        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->uservisible || empty($cm->completion)) {
                continue;
            }
            $completion = $DB->get_record('course_modules_completion', ['userid' => $userid, 'coursemoduleid' => $cm->id]);
            $state = $completion ? (int)$completion->completionstate : 0;
            if (self::is_complete_state($state)) {
                $completed++;
            }
            $activities[] = [
                'cmid' => (int)$cm->id,
                'modname' => $cm->modname,
                'name' => $cm->name,
                'completionstate' => $state,
                'complete' => self::is_complete_state($state),
                'timemodified' => $completion ? (int)$completion->timemodified : null,
            ];
        }
        $total = count($activities);
        $cc = $DB->get_record('course_completions', ['course' => $courseid, 'userid' => $userid]);
        $coursecomplete = !empty($cc->timecompleted);
        return [
            'summary' => [
                'totalActivities' => $total,
                'completedActivities' => $completed,
                'remainingActivities' => $total - $completed,
                'progressPercent' => $total > 0 ? round(($completed / $total) * 100, 2) : null,
                'courseComplete' => $coursecomplete,
                'timecompleted' => $coursecomplete ? (int)$cc->timecompleted : null,
            ],
            'activities' => $activities,
        ];
    }

    private static function course_certificate_status(int $courseid, int $userid): array {
        global $DB, $CFG;
        self::get_course_or_throw($courseid);
        $cert = $DB->get_record('customcert', ['course' => $courseid], '*', IGNORE_MULTIPLE);
        if (!$cert) {
            return ['available' => false, 'issued' => false, 'certificate' => null, 'issue' => null, 'verifyUrl' => null];
        }
        $cm = get_coursemodule_from_instance('customcert', $cert->id, $courseid, false, IGNORE_MISSING);
        $issue = $DB->get_record('customcert_issues', ['customcertid' => $cert->id, 'userid' => $userid], '*', IGNORE_MISSING);
        return [
            'available' => true,
            'issued' => (bool)$issue,
            'certificate' => ['id' => (int)$cert->id, 'cmid' => $cm ? (int)$cm->id : null, 'name' => $cert->name],
            'issue' => $issue ? ['id' => (int)$issue->id, 'code' => $issue->code, 'timecreated' => (int)$issue->timecreated] : null,
            'verifyUrl' => ($issue && $cm) ? $CFG->wwwroot . '/mod/customcert/verify_certificate.php?contextid=' . \context_module::instance($cm->id)->id . '&code=' . rawurlencode($issue->code) : null,
        ];
    }

    public static function get_access_context_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }
    public static function get_access_context(): array {
        global $DB, $USER;
        self::validate_parameters(self::get_access_context_parameters(), []);
        $systemcontext = context_system::instance();
        self::validate_context($systemcontext);

        $isadmin = is_siteadmin() || has_capability('moodle/site:config', $systemcontext);

        $orgcat = $DB->get_record('course_categories', ['idnumber' => 'org-demo-mvp'], '*', IGNORE_MISSING);
        $organization = null;
        $isorgmanager = false;
        if ($orgcat) {
            $organization = ['id' => (int)$orgcat->id, 'name' => $orgcat->name, 'idnumber' => $orgcat->idnumber];
            if ($isadmin) {
                $isorgmanager = true;
            } else {
                $orgmanagerrole = $DB->get_record('role', ['shortname' => 'organizationmanager'], '*', IGNORE_MISSING);
                if ($orgmanagerrole && $DB->record_exists('role_assignments', [
                    'userid' => $USER->id, 'roleid' => $orgmanagerrole->id, 'contextid' => context_coursecat::instance($orgcat->id)->id,
                ])) {
                    $isorgmanager = true;
                }
            }
        }

        $teachercourses = get_user_capability_course('moodle/grade:viewall', $USER->id, true, 'id, shortname, fullname', 'sortorder');
        $teacherlist = [];
        $teacherids = [];
        foreach ($teachercourses as $course) {
            if ((int)$course->id === (int)SITEID) {
                continue;
            }
            $teacherids[(int)$course->id] = true;
            $teacherlist[] = ['id' => (int)$course->id, 'shortname' => $course->shortname, 'fullname' => $course->fullname];
        }
        $isteacher = !empty($teacherlist);

        $enrolled = enrol_get_my_courses('id, shortname, fullname', 'sortorder');
        $learnerlist = [];
        foreach ($enrolled as $course) {
            if (isset($teacherids[(int)$course->id])) {
                continue;
            }
            $learnerlist[] = ['id' => (int)$course->id, 'shortname' => $course->shortname, 'fullname' => $course->fullname];
        }
        $islearner = !empty($learnerlist);

        $primaryrole = 'student';
        if ($isadmin) {
            $primaryrole = 'admin';
        } else if ($isorgmanager) {
            $primaryrole = 'organization';
        } else if ($isteacher) {
            $primaryrole = 'teacher';
        } else if ($islearner) {
            $primaryrole = 'student';
        }

        $allowedroutes = ['/app'];
        if ($islearner || $isteacher || $isorgmanager || $isadmin) {
            $allowedroutes[] = '/app/student';
        }
        if ($isteacher) {
            $allowedroutes[] = '/app/teacher';
        }
        if ($isorgmanager) {
            $allowedroutes[] = '/app/organization';
        }
        if ($isadmin) {
            $allowedroutes[] = '/app/admin';
        }

        $defaultroute = '/app/student';
        if ($primaryrole === 'admin') {
            $defaultroute = '/app/admin';
        } else if ($primaryrole === 'organization') {
            $defaultroute = '/app/organization';
        } else if ($primaryrole === 'teacher') {
            $defaultroute = '/app/teacher';
        }

        return self::ok([
            'user' => self::user_summary($USER),
            'roles' => [
                'isAdmin' => $isadmin,
                'isOrganizationManager' => $isorgmanager,
                'isTeacher' => $isteacher,
                'isLearner' => $islearner,
            ],
            'primaryRole' => $primaryrole,
            'teacherCourses' => $teacherlist,
            'learnerCourses' => $learnerlist,
            'organization' => $organization,
            'allowedRoutes' => $allowedroutes,
            'defaultRoute' => $defaultroute,
        ]);
    }
    public static function get_access_context_returns(): external_single_structure { return self::response_parameters(); }

    public static function get_learner_report_parameters(): external_function_parameters {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Learner user id; use 0 for current user', VALUE_DEFAULT, 0),
        ]);
    }
    public static function get_learner_report(int $userid = 0): array {
        global $DB, $USER;
        $params = self::validate_parameters(self::get_learner_report_parameters(), ['userid' => $userid]);
        $systemcontext = context_system::instance();
        self::validate_context($systemcontext);
        $targetuserid = $params['userid'] ?: $USER->id;
        if ((int)$targetuserid !== (int)$USER->id) {
            require_capability('moodle/site:config', $systemcontext);
        }
        $target = $DB->get_record('user', ['id' => $targetuserid, 'deleted' => 0], '*', MUST_EXIST);

        $courses = [];
        $mycourses = enrol_get_users_courses($targetuserid, true, 'id, shortname, fullname', 'sortorder');
        foreach ($mycourses as $course) {
            $progress = self::course_progress($course->id, $targetuserid);
            $certificate = self::course_certificate_status($course->id, $targetuserid);
            $courses[] = [
                'id' => (int)$course->id,
                'shortname' => $course->shortname,
                'fullname' => $course->fullname,
                'enrolled' => true,
                'progress' => $progress['summary'],
                'activities' => $progress['activities'],
                'certificate' => $certificate,
            ];
        }
        return self::ok([
            'user' => self::user_summary($target),
            'courses' => $courses,
            'dashboard' => ['courseCount' => count($courses)],
        ]);
    }
    public static function get_learner_report_returns(): external_single_structure { return self::response_parameters(); }

    public static function get_teacher_course_report_parameters(): external_function_parameters {
        return new external_function_parameters(['courseid' => new external_value(PARAM_INT, 'Course id')]);
    }
    public static function get_teacher_course_report(int $courseid): array {
        global $DB;
        $params = self::validate_parameters(self::get_teacher_course_report_parameters(), ['courseid' => $courseid]);
        $course = self::get_course_or_throw($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/grade:viewall', $context);
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $students = get_role_users($studentrole->id, $context, false, 'u.id, u.username, u.firstname, u.lastname, u.email, u.lang, u.timezone', 'u.lastname, u.firstname');
        $learners = [];
        $completioncount = 0;
        $certcount = 0;
        $progresssum = 0;
        foreach ($students as $u) {
            $progress = self::course_progress($course->id, $u->id);
            $certificate = self::course_certificate_status($course->id, $u->id);
            if ($progress['summary']['courseComplete']) {
                $completioncount++;
            }
            if ($certificate['issued']) {
                $certcount++;
            }
            $progresssum += $progress['summary']['progressPercent'] ?? 0;
            $learners[] = [
                'user' => self::user_summary($u),
                'enrollment' => ['enrolled' => true, 'status' => 'active'],
                'progress' => $progress['summary'],
                'certificate' => ['issued' => $certificate['issued'], 'code' => $certificate['issue']['code'] ?? null],
            ];
        }
        $count = count($learners);
        return self::ok([
            'course' => ['id' => (int)$course->id, 'shortname' => $course->shortname, 'fullname' => $course->fullname],
            'summary' => [
                'learnerCount' => $count,
                'completionCount' => $completioncount,
                'certificateIssuedCount' => $certcount,
                'averageProgressPercent' => $count > 0 ? round($progresssum / $count, 2) : null,
            ],
            'learners' => $learners,
        ]);
    }
    public static function get_teacher_course_report_returns(): external_single_structure { return self::response_parameters(); }

    public static function export_teacher_course_report_csv_parameters(): external_function_parameters {
        return new external_function_parameters(['courseid' => new external_value(PARAM_INT, 'Course id')]);
    }
    public static function export_teacher_course_report_csv(int $courseid): array {
        global $DB;
        $params = self::validate_parameters(self::export_teacher_course_report_csv_parameters(), ['courseid' => $courseid]);
        $course = self::get_course_or_throw($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/grade:viewall', $context);
        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $students = get_role_users($studentrole->id, $context, false, 'u.id, u.username, u.firstname, u.lastname', 'u.lastname, u.firstname');
        $rows = ['userid,username,fullname,enrolled,progress_percent,course_complete,certificate_issued,certificate_code'];
        foreach ($students as $u) {
            $progress = self::course_progress($course->id, $u->id);
            $certificate = self::course_certificate_status($course->id, $u->id);
            $rows[] = $u->id . ',' . $u->username . ',"' . fullname($u) . '",1,'
                . ($progress['summary']['progressPercent'] ?? '') . ','
                . ($progress['summary']['courseComplete'] ? '1' : '0') . ','
                . ($certificate['issued'] ? '1' : '0') . ','
                . ($certificate['issue']['code'] ?? '');
        }
        return self::ok([
            'filename' => 'teacher-course-report-' . $course->shortname . '.csv',
            'mime' => 'text/csv',
            'content' => implode("\n", $rows) . "\n",
        ]);
    }
    public static function export_teacher_course_report_csv_returns(): external_single_structure { return self::response_parameters(); }

    public static function get_organization_report_parameters(): external_function_parameters {
        return new external_function_parameters([
            'organizationidnumber' => new external_value(PARAM_TEXT, 'Organization category idnumber', VALUE_DEFAULT, 'org-demo-mvp'),
        ]);
    }
    public static function get_organization_report(string $organizationidnumber = 'org-demo-mvp'): array {
        global $DB;
        $params = self::validate_parameters(self::get_organization_report_parameters(), ['organizationidnumber' => $organizationidnumber]);
        $systemcontext = context_system::instance();
        self::validate_context($systemcontext);
        $org = $DB->get_record('course_categories', ['idnumber' => $params['organizationidnumber']], '*', IGNORE_MISSING);
        if (!$org) {
            throw new moodle_exception('notfound', 'error', '', 'organization');
        }
        if (!is_siteadmin() && !has_capability('moodle/site:config', $systemcontext)) {
            require_capability('moodle/category:manage', context_coursecat::instance($org->id));
        }

        $studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
        $teacherrole = $DB->get_record('role', ['shortname' => 'editingteacher'], '*', MUST_EXIST);

        $courseids = $DB->get_fieldset_sql(
            "SELECT c.id FROM {course} c
              WHERE c.id <> :siteid
                AND (c.category = :orgid OR c.category IN (SELECT id FROM {course_categories} WHERE parent = :orgid2))",
            ['siteid' => SITEID, 'orgid' => $org->id, 'orgid2' => $org->id]
        );

        $courses = [];
        $learnerids = [];
        $teacherids = [];
        $enrollmentcount = 0;
        $completioncount = 0;
        $certcount = 0;
        $progresssum = 0;
        $progresscount = 0;

        foreach ($courseids as $courseid) {
            $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
            $context = context_course::instance($course->id);
            $students = get_role_users($studentrole->id, $context, false, 'u.id', 'u.id');
            $teachers = get_role_users($teacherrole->id, $context, false, 'u.id', 'u.id');
            $clearners = count($students);
            $ccompleted = 0;
            $ccerts = 0;
            $cprog = 0;
            foreach ($students as $stu) {
                $learnerids[(int)$stu->id] = true;
                $enrollmentcount++;
                $progress = self::course_progress($course->id, $stu->id);
                if ($progress['summary']['courseComplete']) {
                    $ccompleted++;
                    $completioncount++;
                }
                $certificate = self::course_certificate_status($course->id, $stu->id);
                if ($certificate['issued']) {
                    $ccerts++;
                    $certcount++;
                }
                $p = $progress['summary']['progressPercent'];
                if ($p !== null) {
                    $cprog += $p;
                    $progresssum += $p;
                    $progresscount++;
                }
            }
            foreach ($teachers as $t) {
                $teacherids[(int)$t->id] = true;
            }
            $courses[] = [
                'courseid' => (int)$course->id,
                'shortname' => $course->shortname,
                'fullname' => $course->fullname,
                'learnerCount' => $clearners,
                'teacherCount' => count($teachers),
                'completionCount' => $ccompleted,
                'certificateIssuedCount' => $ccerts,
                'averageProgressPercent' => $clearners > 0 ? round($cprog / $clearners, 2) : null,
            ];
        }

        $cohorts = [];
        $cohortrecords = $DB->get_records_sql(
            "SELECT c.id, c.name, c.idnumber, (SELECT COUNT(*) FROM {cohort_members} cm WHERE cm.cohortid = c.id) AS membercount
               FROM {cohort} c
              WHERE c.contextid = :ctxid
           ORDER BY c.idnumber",
            ['ctxid' => context_coursecat::instance($org->id)->id]
        );
        foreach ($cohortrecords as $c) {
            $cohorts[] = ['id' => (int)$c->id, 'name' => $c->name, 'idnumber' => $c->idnumber, 'memberCount' => (int)$c->membercount];
        }

        return self::ok([
            'organization' => ['id' => (int)$org->id, 'name' => $org->name, 'idnumber' => $org->idnumber],
            'summary' => [
                'learnerCount' => count($learnerids),
                'teacherCount' => count($teacherids),
                'courseCount' => count($courses),
                'enrollmentCount' => $enrollmentcount,
                'completionCount' => $completioncount,
                'certificateIssuedCount' => $certcount,
                'averageProgressPercent' => $progresscount > 0 ? round($progresssum / $progresscount, 2) : null,
            ],
            'courses' => $courses,
            'cohorts' => $cohorts,
        ]);
    }
    public static function get_organization_report_returns(): external_single_structure { return self::response_parameters(); }
}
