<?php
// Marks course completion for the Golden Path learner after activity completion, mirroring completion task/cron aggregation.
define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/completion/criteria/completion_criteria.php');

global $DB;
$userid = $DB->get_field('user', 'id', ['username' => 'learner1', 'deleted' => 0], MUST_EXIST);
$courseid = $DB->get_field('course', 'id', ['shortname' => 'MVP-DEMO-101'], MUST_EXIST);
$result = core_completion\api::mark_course_completions_activity_criteria(['userid' => $userid, 'courseid' => $courseid]);
echo "course_completion_id=" . ($result ?: 'already-complete-or-nochange') . PHP_EOL;
