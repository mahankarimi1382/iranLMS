<?php
// MVP post-install script for the Iran LMS Moodle demo.
// Run inside the php container after admin/cli/install.php.

define('CLI_SCRIPT', true);

$configfile = '/var/www/html/config.php';
if (!file_exists($configfile)) {
    $configfile = dirname(__DIR__) . '/moodle/config.php';
}
require_once($configfile);
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/moodlelib.php');
require_once($CFG->libdir . '/accesslib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/cohort/lib.php');
require_once($CFG->dirroot . '/cache/stores/redis/lib.php');

use core_cache\config_writer;
use core_cache\store;

global $DB, $CFG;

function envv(string $name, string $default): string {
    $value = getenv($name);
    return ($value === false || $value === '') ? $default : $value;
}

cli_heading('MVP site settings');
set_config('lang', envv('MOODLE_LANG', 'fa'));
set_config('langmenu', '1');
set_config('timezone', envv('MOODLE_TIMEZONE', 'Asia/Tehran'));
set_config('country', 'IR');
set_config('forcelogin', '1');
set_config('passwordpolicy', '1');
set_config('minpasswordlength', '8');

$calendars = \core_calendar\type_factory::get_list_of_calendar_types();
if (array_key_exists('jalali', $calendars)) {
    set_config('calendartype', 'jalali');
    cli_writeln('Calendar type set to jalali.');
} else {
    set_config('calendartype', 'gregorian');
    cli_writeln('WARNING: Core Moodle checkout only contains the gregorian calendar type. Jalali cannot be enabled without adding a calendar type plugin; no third-party plugin was installed because it is out of scope for this checkpoint.');
}

cli_heading('Redis MUC cache store');
$redisname = 'redis_application';
try {
    $writer = config_writer::instance();
    $configuration = [
        'server' => envv('REDIS_HOST', 'redis') . ':' . envv('REDIS_PORT', '6379'),
        'prefix' => envv('REDIS_PREFIX', 'mvp_'),
        'password' => '',
        'serializer' => Redis::SERIALIZER_PHP,
        'compressor' => cachestore_redis::COMPRESSOR_NONE,
        'connectiontimeout' => 2,
        'clustermode' => 0,
        'encryption' => 0,
        'cafile' => '',
    ];
    $stores = cache_config::instance()->get_all_stores();
    if (!array_key_exists($redisname, $stores)) {
        $writer->add_store_instance($redisname, 'redis', $configuration);
        cli_writeln('Redis cache store instance created: ' . $redisname);
    } else {
        $writer->edit_store_instance($redisname, 'redis', $configuration);
        cli_writeln('Redis cache store instance updated: ' . $redisname);
    }
    $writer->set_mode_mappings([
        store::MODE_APPLICATION => [$redisname],
        store::MODE_SESSION => ['default_session'],
        store::MODE_REQUEST => ['default_request'],
    ]);
    cli_writeln('Application cache mode mapped to Redis.');
} catch (Throwable $e) {
    cli_writeln('WARNING: Redis cache store configuration failed: ' . $e->getMessage());
}

cli_heading('Cohort and demo course');
$systemcontext = context_system::instance();
$cohortidnumber = 'org-demo';
$cohort = $DB->get_record('cohort', ['idnumber' => $cohortidnumber]);
if (!$cohort) {
    $cohort = (object)[
        'contextid' => $systemcontext->id,
        'name' => 'گروه سازمانی نمونه',
        'idnumber' => $cohortidnumber,
        'description' => 'Cohort نمونه برای دموی MVP',
        'descriptionformat' => FORMAT_HTML,
        'visible' => 1,
    ];
    $cohort->id = cohort_add_cohort($cohort);
    cli_writeln('Created cohort: ' . $cohortidnumber);
} else {
    cli_writeln('Cohort already exists: ' . $cohortidnumber);
}

$course = $DB->get_record('course', ['shortname' => 'MVP-DEMO-101']);
if (!$course) {
    $course = create_course((object)[
        'fullname' => 'دوره نمونه MVP',
        'shortname' => 'MVP-DEMO-101',
        'category' => 1,
        'summary' => 'دوره خالی برای تست نقش مدرس و فراگیر در Checkpoint اول.',
        'summaryformat' => FORMAT_HTML,
        'format' => 'topics',
        'visible' => 1,
    ]);
    cli_writeln('Created demo course: MVP-DEMO-101');
} else {
    cli_writeln('Demo course already exists: MVP-DEMO-101');
}
$coursecontext = context_course::instance($course->id);

function ensure_user(string $username, string $password, string $firstname, string $lastname, string $email): stdClass {
    global $DB, $CFG;
    $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0]);
    if ($user) {
        return $user;
    }
    $new = (object)[
        'auth' => 'manual',
        'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => $username,
        'password' => $password,
        'firstname' => $firstname,
        'lastname' => $lastname,
        'email' => $email,
        'city' => 'Tehran',
        'country' => 'IR',
        'lang' => 'fa',
        'timezone' => 'Asia/Tehran',
    ];
    $new->id = user_create_user($new, true, true);
    return $DB->get_record('user', ['id' => $new->id], '*', MUST_EXIST);
}

$teacher = ensure_user(envv('MOODLE_TEACHER_USER', 'teacher1'), envv('MOODLE_TEACHER_PASS', 'Teacher123!ChangeMe'), 'مدرس', 'نمونه', 'teacher1@example.test');
$learner = ensure_user(envv('MOODLE_LEARNER_USER', 'learner1'), envv('MOODLE_LEARNER_PASS', 'Learner123!ChangeMe'), 'فراگیر', 'نمونه', 'learner1@example.test');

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
$learnerrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
$manual->enrol_user($manualinstance, $teacher->id, $teacherrole->id, time());
$manual->enrol_user($manualinstance, $learner->id, $learnerrole->id, time());
role_assign($teacherrole->id, $teacher->id, $coursecontext->id);
role_assign($learnerrole->id, $learner->id, $coursecontext->id);
cohort_add_member($cohort->id, $teacher->id);
cohort_add_member($cohort->id, $learner->id);

cli_writeln('Teacher user ready: ' . $teacher->username . ' (course role: editingteacher / مدرس)');
cli_writeln('Learner user ready: ' . $learner->username . ' (course role: student / فراگیر)');
cli_writeln('Post-install script finished.');
