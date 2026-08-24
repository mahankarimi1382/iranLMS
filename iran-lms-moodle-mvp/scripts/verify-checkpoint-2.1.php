<?php
// Verification helper for Checkpoint 2.1 organizational structure and Golden Path.

define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->libdir . '/completionlib.php');

global $DB, $CFG;

function yesno(bool $value): string { return $value ? 'yes' : 'no'; }

$orgcat = $DB->get_record('course_categories', ['idnumber' => 'org-demo-mvp'], '*', MUST_EXIST);
$branchcat = $DB->get_record('course_categories', ['idnumber' => 'org-demo-mvp-central'], '*', MUST_EXIST);
$course = $DB->get_record('course', ['shortname' => 'MVP-DEMO-101'], '*', MUST_EXIST);
$teacher = $DB->get_record('user', ['username' => 'teacher1', 'deleted' => 0], '*', MUST_EXIST);
$learner = $DB->get_record('user', ['username' => 'learner1', 'deleted' => 0], '*', MUST_EXIST);
$admin = $DB->get_record('user', ['username' => 'admin', 'deleted' => 0], '*', MUST_EXIST);
$cohort = $DB->get_record('cohort', ['idnumber' => 'org-demo-learners'], '*', MUST_EXIST);
$managercohort = $DB->get_record('cohort', ['idnumber' => 'org-demo-managers'], '*', MUST_EXIST);
$group = $DB->get_record('groups', ['courseid' => $course->id, 'idnumber' => 'mvp-branch-central'], '*', MUST_EXIST);
$grouping = $DB->get_record('groupings', ['courseid' => $course->id, 'idnumber' => 'mvp-branch-grouping'], '*', MUST_EXIST);
$page = $DB->get_record('page', ['course' => $course->id, 'name' => 'Golden Path: معرفی ساختار سازمانی'], '*', MUST_EXIST);
$pagecm = get_coursemodule_from_instance('page', $page->id, $course->id, false, MUST_EXIST);
$cert = $DB->get_record('customcert', ['course' => $course->id, 'name' => 'گواهی پایان دوره نمونه MVP'], '*', MUST_EXIST);
$certcm = get_coursemodule_from_instance('customcert', $cert->id, $course->id, false, MUST_EXIST);
$issue = $DB->get_record('customcert_issues', ['customcertid' => $cert->id, 'userid' => $learner->id], '*', MUST_EXIST);
$orgrole = $DB->get_record('role', ['shortname' => 'organizationmanager'], '*', MUST_EXIST);
$teacherrole = $DB->get_record('role', ['shortname' => 'editingteacher'], '*', MUST_EXIST);
$studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
$orgcontext = context_coursecat::instance($orgcat->id);
$coursecontext = context_course::instance($course->id);
$completion = $DB->get_record('course_modules_completion', ['userid' => $learner->id, 'coursemoduleid' => $pagecm->id]);
$coursecompletion = $DB->get_record('course_completions', ['userid' => $learner->id, 'course' => $course->id]);
$activitycriteria = $DB->record_exists('course_completion_criteria', ['course' => $course->id, 'moduleinstance' => $pagecm->id]);
$certavailablejson = $DB->get_field('course_modules', 'availability', ['id' => $certcm->id]);

$artdir = dirname(__DIR__) . '/artifacts/golden-path';
$certpdf = $artdir . '/golden-path-learner1-certificate.pdf';

// Profile fields proof.
$profiledata = $DB->get_records_sql_menu("SELECT f.shortname, d.data
    FROM {user_info_field} f
    JOIN {user_info_data} d ON d.fieldid = f.id
    WHERE d.userid = :userid AND f.shortname IN ('mvp_organization', 'mvp_branch', 'mvp_org_role')", ['userid' => $learner->id]);

echo "Moodle release: " . ($CFG->release ?? 'unknown') . "\n";
echo "Organization: {$orgcat->name} idnumber={$orgcat->idnumber} id={$orgcat->id}\n";
echo "Branch: {$branchcat->name} idnumber={$branchcat->idnumber} parent={$branchcat->parent}\n";
echo "Course: {$course->shortname} id={$course->id} category={$course->category} enablecompletion={$course->enablecompletion}\n";
echo "Organization manager role exists: yes id={$orgrole->id}\n";
echo "Teacher assigned organizationmanager at org category: " . yesno(user_has_role_assignment($teacher->id, $orgrole->id, $orgcontext->id)) . "\n";
echo "Teacher assigned editingteacher in course: " . yesno(user_has_role_assignment($teacher->id, $teacherrole->id, $coursecontext->id)) . "\n";
echo "Learner assigned student in course: " . yesno(user_has_role_assignment($learner->id, $studentrole->id, $coursecontext->id)) . "\n";
echo "Learner enrolled in course: " . yesno(is_enrolled($coursecontext, $learner, '', true)) . "\n";
echo "Teacher enrolled in course: " . yesno(is_enrolled($coursecontext, $teacher, '', true)) . "\n";
echo "Cohort: {$cohort->idnumber} id={$cohort->id} learner_member=" . yesno($DB->record_exists('cohort_members', ['cohortid' => $cohort->id, 'userid' => $learner->id])) . "\n";
echo "Manager cohort: {$managercohort->idnumber} teacher_member=" . yesno($DB->record_exists('cohort_members', ['cohortid' => $managercohort->id, 'userid' => $teacher->id])) . "\n";
echo "Group: {$group->name} id={$group->id} learner_member=" . yesno(groups_is_member($group->id, $learner->id)) . " teacher_member=" . yesno(groups_is_member($group->id, $teacher->id)) . "\n";
echo "Grouping: {$grouping->name} group_assigned=" . yesno($DB->record_exists('groupings_groups', ['groupingid' => $grouping->id, 'groupid' => $group->id])) . "\n";
echo "Learner profile organization: " . ($profiledata['mvp_organization'] ?? 'missing') . "\n";
echo "Learner profile branch: " . ($profiledata['mvp_branch'] ?? 'missing') . "\n";
echo "Learner profile role: " . ($profiledata['mvp_org_role'] ?? 'missing') . "\n";
echo "Activity: {$page->name} cmid={$pagecm->id} completion={$pagecm->completion} completionview={$pagecm->completionview}\n";
echo "Activity completion state for learner: " . ($completion->completionstate ?? 'missing') . "\n";
echo "Course completion criterion for activity exists: " . yesno($activitycriteria) . "\n";
echo "Course completed for learner: " . yesno(!empty($coursecompletion->timecompleted)) . "\n";
echo "Certificate: {$cert->name} cmid={$certcm->id} verifyany={$cert->verifyany}\n";
echo "Certificate availability references page: " . yesno(str_contains((string)$certavailablejson, '"cm":' . $pagecm->id)) . "\n";
echo "Certificate issue for learner: yes id={$issue->id} code={$issue->code}\n";
echo "Golden Path PDF exists: " . yesno(is_readable($certpdf)) . " bytes=" . (is_readable($certpdf) ? filesize($certpdf) : 0) . "\n";
echo "Admin user exists: yes id={$admin->id}\n";
