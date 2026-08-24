<?php
// Idempotently marks the Golden Path activity complete for learner1 and aggregates course completion.
define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/completion/criteria/completion_criteria.php');

global $DB;
$course = $DB->get_record('course', ['shortname' => 'MVP-DEMO-101'], '*', MUST_EXIST);
$learner = $DB->get_record('user', ['username' => 'learner1', 'deleted' => 0], '*', MUST_EXIST);
$pageid = $DB->get_field('page', 'id', ['course' => $course->id, 'name' => 'Golden Path: معرفی ساختار سازمانی'], MUST_EXIST);
$cm = get_coursemodule_from_instance('page', $pageid, $course->id, false, MUST_EXIST);
$completion = new completion_info($course);
$data = (object)[
    'id' => 0,
    'userid' => $learner->id,
    'coursemoduleid' => $cm->id,
    'completionstate' => COMPLETION_COMPLETE,
    'viewed' => COMPLETION_VIEWED,
    'timemodified' => time(),
    'overrideby' => null,
];
$current = $DB->get_record('course_modules_completion', ['userid' => $learner->id, 'coursemoduleid' => $cm->id]);
if ($current) {
    $data->id = $current->id;
}
$completion->internal_set_data($cm, $data, true);
core_completion\api::mark_course_completions_activity_criteria(['userid' => $learner->id, 'courseid' => $course->id]);
$coursecompletion = new completion_completion(['course' => $course->id, 'userid' => $learner->id]);
$coursecompletion->mark_complete(time());
echo "golden_path_activity_cmid={$cm->id}\n";
echo "learner={$learner->username}\n";
echo "activity_completion=complete\n";
$cc = $DB->get_record('course_completions', ['course' => $course->id, 'userid' => $learner->id]);
echo "course_completion=" . (!empty($cc->timecompleted) ? 'complete' : 'pending') . "\n";
