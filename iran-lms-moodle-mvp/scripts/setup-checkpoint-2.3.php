<?php
// Configures Checkpoint 2.3 Reporting MVP extensions.

define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/accesslib.php');

global $DB;

// Ensure local_mvpapi reporting functions are installed/upgraded before this script is run.
$service = $DB->get_record('external_services', ['shortname' => 'mvp_api'], '*', MUST_EXIST);
$required = [
    'local_mvpapi_get_learner_report',
    'local_mvpapi_get_teacher_course_report',
    'local_mvpapi_export_teacher_course_report_csv',
    'local_mvpapi_get_organization_report',
];
foreach ($required as $function) {
    if (!$DB->record_exists('external_functions', ['name' => $function])) {
        echo "MISSING_FUNCTION {$function}\n";
        continue;
    }
    if (!$DB->record_exists('external_services_functions', ['externalserviceid' => $service->id, 'functionname' => $function])) {
        $DB->insert_record('external_services_functions', (object)['externalserviceid' => $service->id, 'functionname' => $function]);
    }
}

// Ensure an out-of-scope organization and private course exist for negative security tests.
if (!$DB->record_exists('course_categories', ['idnumber' => 'org-other-mvp'])) {
    core_course_category::create([
        'name' => 'سازمان خارج از محدوده',
        'idnumber' => 'org-other-mvp',
        'parent' => 0,
        'visible' => 1,
        'description' => 'Out-of-scope organization for Checkpoint 2.3 authorization tests.',
        'descriptionformat' => FORMAT_HTML,
    ]);
}
if (!$DB->record_exists('course', ['shortname' => 'MVP-PRIVATE-999'])) {
    create_course((object)[
        'fullname' => 'Private Reporting Authorization Test Course',
        'shortname' => 'MVP-PRIVATE-999',
        'category' => 1,
        'summary' => 'Hidden course for Reporting MVP negative authorization tests.',
        'summaryformat' => FORMAT_HTML,
        'format' => 'topics',
        'visible' => 0,
        'enablecompletion' => 1,
    ]);
}

purge_all_caches();

echo "service={$service->shortname} id={$service->id}\n";
echo "total_function_count=" . $DB->count_records('external_services_functions', ['externalserviceid' => $service->id]) . "\n";
echo "reporting_functions=" . implode(',', $required) . "\n";
echo "negative_test_org=org-other-mvp\n";
echo "negative_test_course=MVP-PRIVATE-999\n";
