<?php
// Builds the real Moodle organization structure and Golden Path for Checkpoint 2.1.

define('CLI_SCRIPT', true);

require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/accesslib.php');
require_once($CFG->libdir . '/moodlelib.php');
require_once($CFG->libdir . '/grouplib.php');
require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->dirroot . '/cohort/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/completion/criteria/completion_criteria_activity.php');
require_once($CFG->dirroot . '/mod/customcert/lib.php');

use mod_customcert\certificate;

global $DB, $CFG, $USER;

$admin = get_admin();
\core\session\manager::set_user($admin);
$USER = $admin;

$now = time();

function ensure_user_profile_category(string $name): stdClass {
    global $DB;
    $category = $DB->get_record('user_info_category', ['name' => $name]);
    if ($category) {
        return $category;
    }
    $sortorder = (int)$DB->get_field('user_info_category', 'MAX(sortorder)', []) + 1;
    $category = (object)['name' => $name, 'sortorder' => $sortorder];
    $category->id = $DB->insert_record('user_info_category', $category);
    return $category;
}

function ensure_user_profile_field(stdClass $category, string $shortname, string $name): stdClass {
    global $DB;
    $field = $DB->get_record('user_info_field', ['shortname' => $shortname]);
    if ($field) {
        return $field;
    }
    $sortorder = (int)$DB->get_field('user_info_field', 'MAX(sortorder)', ['categoryid' => $category->id]) + 1;
    $field = (object)[
        'shortname' => $shortname,
        'name' => $name,
        'datatype' => 'text',
        'description' => '',
        'descriptionformat' => FORMAT_HTML,
        'categoryid' => $category->id,
        'sortorder' => $sortorder,
        'required' => 0,
        'locked' => 0,
        'visible' => 2,
        'forceunique' => 0,
        'signup' => 0,
        'defaultdata' => '',
        'defaultdataformat' => FORMAT_HTML,
        'param1' => 255,
        'param2' => 2048,
        'param3' => 0,
        'param4' => '',
        'param5' => '',
    ];
    $field->id = $DB->insert_record('user_info_field', $field);
    return $field;
}

function set_user_profile_data(int $userid, int $fieldid, string $value): void {
    global $DB;
    $record = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $fieldid]);
    if ($record) {
        $record->data = $value;
        $record->dataformat = FORMAT_PLAIN;
        $DB->update_record('user_info_data', $record);
    } else {
        $DB->insert_record('user_info_data', (object)[
            'userid' => $userid,
            'fieldid' => $fieldid,
            'data' => $value,
            'dataformat' => FORMAT_PLAIN,
        ]);
    }
}

function ensure_course_category(string $name, string $idnumber, int $parent = 0): core_course_category {
    global $DB;
    $record = $DB->get_record('course_categories', ['idnumber' => $idnumber]);
    if ($record) {
        return core_course_category::get($record->id, MUST_EXIST, true);
    }
    return core_course_category::create([
        'name' => $name,
        'idnumber' => $idnumber,
        'parent' => $parent,
        'visible' => 1,
        'description' => 'MVP organizational structure category created in Checkpoint 2.1',
        'descriptionformat' => FORMAT_HTML,
    ]);
}

function ensure_cohort(int $contextid, string $name, string $idnumber, string $description): stdClass {
    global $DB;
    $cohort = $DB->get_record('cohort', ['idnumber' => $idnumber]);
    if ($cohort) {
        $cohort->contextid = $contextid;
        $cohort->name = $name;
        $cohort->description = $description;
        $cohort->descriptionformat = FORMAT_HTML;
        $cohort->visible = 1;
        cohort_update_cohort($cohort);
        return $DB->get_record('cohort', ['id' => $cohort->id], '*', MUST_EXIST);
    }
    $cohort = (object)[
        'contextid' => $contextid,
        'name' => $name,
        'idnumber' => $idnumber,
        'description' => $description,
        'descriptionformat' => FORMAT_HTML,
        'visible' => 1,
    ];
    $cohort->id = cohort_add_cohort($cohort);
    return $DB->get_record('cohort', ['id' => $cohort->id], '*', MUST_EXIST);
}

function ensure_role(string $shortname, string $name, string $description): stdClass {
    global $DB;
    $role = $DB->get_record('role', ['shortname' => $shortname]);
    if (!$role) {
        $roleid = create_role($name, $shortname, $description, '');
        set_role_contextlevels($roleid, [CONTEXT_COURSECAT, CONTEXT_COURSE]);
        $role = $DB->get_record('role', ['id' => $roleid], '*', MUST_EXIST);
    }
    $systemcontext = context_system::instance();
    $caps = [
        'moodle/category:viewcourselist',
        'moodle/course:view',
        'moodle/course:viewparticipants',
        'moodle/user:viewdetails',
    ];
    foreach ($caps as $cap) {
        if ($DB->record_exists('capabilities', ['name' => $cap])) {
            assign_capability($cap, CAP_ALLOW, $role->id, $systemcontext->id, true);
        }
    }
    return $role;
}

cli_heading('Checkpoint 2.1 organization structure');
$course = $DB->get_record('course', ['shortname' => 'MVP-DEMO-101'], '*', MUST_EXIST);
$adminuser = $DB->get_record('user', ['username' => 'admin', 'deleted' => 0], '*', MUST_EXIST);
$teacher = $DB->get_record('user', ['username' => 'teacher1', 'deleted' => 0], '*', MUST_EXIST);
$learner = $DB->get_record('user', ['username' => 'learner1', 'deleted' => 0], '*', MUST_EXIST);

$orgcat = ensure_course_category('سازمان نمونه MVP', 'org-demo-mvp', 0);
$branchcat = ensure_course_category('شعبه مرکزی', 'org-demo-mvp-central', $orgcat->id);

if ((int)$course->category !== (int)$branchcat->id || empty($course->enablecompletion)) {
    update_course((object)[
        'id' => $course->id,
        'category' => $branchcat->id,
        'enablecompletion' => 1,
        'fullname' => $course->fullname,
        'shortname' => $course->shortname,
    ]);
    $course = $DB->get_record('course', ['id' => $course->id], '*', MUST_EXIST);
}

$orgcontext = context_coursecat::instance($orgcat->id);
$branchcontext = context_coursecat::instance($branchcat->id);
$orgmanagerrole = ensure_role('organizationmanager', 'Organization Manager (MVP)', 'Least-privilege MVP role for managing/viewing one organization category.');
role_assign($orgmanagerrole->id, $teacher->id, $orgcontext->id);

$profilecat = ensure_user_profile_category('MVP Organization');
$orgfield = ensure_user_profile_field($profilecat, 'mvp_organization', 'MVP Organization');
$branchfield = ensure_user_profile_field($profilecat, 'mvp_branch', 'MVP Branch / Unit');
$orgrolefield = ensure_user_profile_field($profilecat, 'mvp_org_role', 'MVP Organizational Role');

set_user_profile_data($adminuser->id, $orgfield->id, 'سازمان نمونه MVP');
set_user_profile_data($adminuser->id, $branchfield->id, 'System');
set_user_profile_data($adminuser->id, $orgrolefield->id, 'Administrator');
set_user_profile_data($teacher->id, $orgfield->id, 'سازمان نمونه MVP');
set_user_profile_data($teacher->id, $branchfield->id, 'شعبه مرکزی');
set_user_profile_data($teacher->id, $orgrolefield->id, 'Organization Manager / Teacher');
set_user_profile_data($learner->id, $orgfield->id, 'سازمان نمونه MVP');
set_user_profile_data($learner->id, $branchfield->id, 'شعبه مرکزی');
set_user_profile_data($learner->id, $orgrolefield->id, 'Learner');

$cohort = ensure_cohort($orgcontext->id, 'MVP Demo Learners - شعبه مرکزی', 'org-demo-learners', 'Learners of سازمان نمونه MVP / شعبه مرکزی for Golden Path.');
cohort_add_member($cohort->id, $learner->id);
$managercohort = ensure_cohort($orgcontext->id, 'MVP Demo Managers - شعبه مرکزی', 'org-demo-managers', 'Managers/teachers of سازمان نمونه MVP / شعبه مرکزی.');
cohort_add_member($managercohort->id, $teacher->id);

// Ensure enrolment and role assignments in the course.
$manual = enrol_get_plugin('manual');
$instances = enrol_get_instances($course->id, true);
$manualinstance = null;
foreach ($instances as $instance) {
    if ($instance->enrol === 'manual') {
        $manualinstance = $instance;
        break;
    }
}
if (!$manualinstance) {
    $instanceid = $manual->add_instance($course);
    $manualinstance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
}
$teacherrole = $DB->get_record('role', ['shortname' => 'editingteacher'], '*', MUST_EXIST);
$studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
$manual->enrol_user($manualinstance, $teacher->id, $teacherrole->id, time());
$manual->enrol_user($manualinstance, $learner->id, $studentrole->id, time());
$coursecontext = context_course::instance($course->id);
role_assign($teacherrole->id, $teacher->id, $coursecontext->id);
role_assign($studentrole->id, $learner->id, $coursecontext->id);

// Create/ensure the course group and grouping.
$group = $DB->get_record('groups', ['courseid' => $course->id, 'idnumber' => 'mvp-branch-central']);
if (!$group) {
    $groupid = groups_create_group((object)[
        'courseid' => $course->id,
        'name' => 'MVP Branch Central',
        'idnumber' => 'mvp-branch-central',
        'description' => 'Course group for سازمان نمونه MVP / شعبه مرکزی.',
        'descriptionformat' => FORMAT_HTML,
        'timecreated' => $now,
        'timemodified' => $now,
    ]);
    $group = $DB->get_record('groups', ['id' => $groupid], '*', MUST_EXIST);
}
groups_add_member($group->id, $learner->id);
groups_add_member($group->id, $teacher->id);

$grouping = $DB->get_record('groupings', ['courseid' => $course->id, 'idnumber' => 'mvp-branch-grouping']);
if (!$grouping) {
    $groupingid = groups_create_grouping((object)[
        'courseid' => $course->id,
        'name' => 'MVP Branch Grouping',
        'idnumber' => 'mvp-branch-grouping',
        'description' => 'Grouping for branch-based Golden Path activities.',
        'descriptionformat' => FORMAT_HTML,
        'timecreated' => $now,
        'timemodified' => $now,
    ]);
    $grouping = $DB->get_record('groupings', ['id' => $groupingid], '*', MUST_EXIST);
}
if (!$DB->record_exists('groupings_groups', ['groupingid' => $grouping->id, 'groupid' => $group->id])) {
    groups_assign_grouping($grouping->id, $group->id);
}

// Create a real Page activity with automatic completion on view.
$page = $DB->get_record('page', ['course' => $course->id, 'name' => 'Golden Path: معرفی ساختار سازمانی']);
if (!$page) {
    $module = $DB->get_record('modules', ['name' => 'page'], '*', MUST_EXIST);
    $moduleinfo = (object)[
        'course' => $course->id,
        'module' => $module->id,
        'modulename' => 'page',
        'add' => 'page',
        'section' => 0,
        'visible' => 1,
        'visibleoncoursepage' => 1,
        'cmidnumber' => 'MVP-GP-PAGE-001',
        'name' => 'Golden Path: معرفی ساختار سازمانی',
        'intro' => 'فعالیت آموزشی قابل تکمیل برای مسیر طلایی MVP.',
        'introformat' => FORMAT_HTML,
        'content' => '<h2>مسیر طلایی LMS سازمانی</h2><p>سازمان نمونه MVP → شعبه مرکزی → فراگیر → دوره → تکمیل فعالیت → گواهی.</p>',
        'contentformat' => FORMAT_HTML,
        'display' => 5,
        'displayoptions' => serialize([]),
        'printheading' => 1,
        'printintro' => 1,
        'completion' => COMPLETION_TRACKING_AUTOMATIC,
        'completionview' => 1,
        'completionexpected' => 0,
        'availabilityconditionsjson' => '{"op":"&","c":[],"showc":[]}',
    ];
    $moduleinfo = add_moduleinfo($moduleinfo, $course);
    $page = $DB->get_record('page', ['id' => $moduleinfo->instance], '*', MUST_EXIST);
    $pagecm = get_coursemodule_from_id('page', $moduleinfo->coursemodule, 0, false, MUST_EXIST);
} else {
    $page->intro = 'فعالیت آموزشی قابل تکمیل برای مسیر طلایی MVP.';
    $page->introformat = FORMAT_HTML;
    $page->content = '<h2>مسیر طلایی LMS سازمانی</h2><p>سازمان نمونه MVP → شعبه مرکزی → فراگیر → دوره → تکمیل فعالیت → گواهی.</p>';
    $page->contentformat = FORMAT_HTML;
    $DB->update_record('page', $page);
    $pagecm = get_coursemodule_from_instance('page', $page->id, $course->id, false, MUST_EXIST);
    $DB->set_field('course_modules', 'completion', COMPLETION_TRACKING_AUTOMATIC, ['id' => $pagecm->id]);
    $DB->set_field('course_modules', 'completionview', 1, ['id' => $pagecm->id]);
    $DB->set_field('course_modules', 'visible', 1, ['id' => $pagecm->id]);
}

// Configure course completion to depend on the Golden Path page completion.
$DB->delete_records('course_completion_criteria', ['course' => $course->id, 'criteriatype' => COMPLETION_CRITERIA_TYPE_ACTIVITY]);
$criteriadata = (object)[
    'id' => $course->id,
    'criteria_activity' => [$pagecm->id => 1],
];
$criterion = new completion_criteria_activity();
$criterion->update_config($criteriadata);
$aggregation = new completion_aggregation(['course' => $course->id, 'criteriatype' => COMPLETION_CRITERIA_TYPE_ACTIVITY]);
$aggregation->setMethod(COMPLETION_AGGREGATION_ALL);
$aggregation->save();

// Make the Custom Certificate available after the Golden Path activity completion.
$customcert = $DB->get_record('customcert', ['course' => $course->id, 'name' => 'گواهی پایان دوره نمونه MVP']);
if ($customcert) {
    $certcm = get_coursemodule_from_instance('customcert', $customcert->id, $course->id, false, MUST_EXIST);
    $availability = json_encode([
        'op' => '&',
        'showc' => [true],
        'c' => [[
            'type' => 'completion',
            'cm' => (int)$pagecm->id,
            'e' => COMPLETION_COMPLETE,
        ]],
    ], JSON_UNESCAPED_SLASHES);
    $DB->set_field('course_modules', 'availability', $availability, ['id' => $certcm->id]);
    $DB->set_field('course_modules', 'visible', 1, ['id' => $certcm->id]);
    $customcert->verifyany = 1;
    $customcert->requiredtime = 0;
    $DB->update_record('customcert', $customcert);
    if (!$DB->record_exists('customcert_issues', ['customcertid' => $customcert->id, 'userid' => $learner->id])) {
        certificate::issue_certificate($customcert->id, $learner->id);
    }
}

rebuild_course_cache($course->id, true);
purge_all_caches();

echo "Organization category: {$orgcat->name} ({$orgcat->idnumber}) id={$orgcat->id}\n";
echo "Branch category: {$branchcat->name} ({$branchcat->idnumber}) id={$branchcat->id}\n";
echo "Org manager role: {$orgmanagerrole->shortname} id={$orgmanagerrole->id}\n";
echo "Learner cohort: {$cohort->idnumber} id={$cohort->id}\n";
echo "Course group: {$group->name} id={$group->id}\n";
echo "Grouping: {$grouping->name} id={$grouping->id}\n";
echo "Course: {$course->shortname} id={$course->id} category={$course->category}\n";
echo "Golden Path page cmid={$pagecm->id}\n";
if (!empty($certcm)) {
    echo "Custom certificate cmid={$certcm->id}\n";
}
