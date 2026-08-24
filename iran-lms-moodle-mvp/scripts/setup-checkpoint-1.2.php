<?php
// Creates real Checkpoint 1.2 test artifacts in the existing Moodle site.

define('CLI_SCRIPT', true);

require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/mod/customcert/lib.php');
require_once($CFG->dirroot . '/report/customsql/locallib.php');

use mod_customcert\certificate;
use mod_customcert\template;

global $DB, $USER, $CFG;

$admin = get_admin();
\core\session\manager::set_user($admin);
$USER = $admin;

$course = $DB->get_record('course', ['shortname' => 'MVP-DEMO-101'], '*', MUST_EXIST);
$learner = $DB->get_record('user', ['username' => 'learner1', 'deleted' => 0], '*', MUST_EXIST);

$artifactsdir = dirname(__DIR__) . '/artifacts';
@mkdir($artifactsdir . '/certificates', 0775, true);
@mkdir($artifactsdir . '/reports', 0775, true);

// Ensure the Custom Certificate activity exists in the real demo course.
$customcert = $DB->get_record('customcert', ['course' => $course->id, 'name' => 'گواهی پایان دوره نمونه MVP']);
if (!$customcert) {
    $module = $DB->get_record('modules', ['name' => 'customcert'], '*', MUST_EXIST);
    $moduleinfo = (object)[
        'course' => $course->id,
        'module' => $module->id,
        'modulename' => 'customcert',
        'add' => 'customcert',
        'section' => 0,
        'visible' => 1,
        'visibleoncoursepage' => 1,
        'cmidnumber' => 'MVP-CERT-001',
        'name' => 'گواهی پایان دوره نمونه MVP',
        'intro' => 'گواهی واقعی تولیدشده برای Checkpoint 1.2 MVP.',
        'introformat' => FORMAT_HTML,
        'deliveryoption' => certificate::DELIVERY_OPTION_DOWNLOAD,
        'usecustomfilename' => 1,
        'customfilenamepattern' => 'MVP-CERT-{FIRST_NAME}-{LAST_NAME}-{COURSE_SHORT_NAME}-{ISSUE_DATE}',
        'emailstudents' => 0,
        'emailteachers' => 0,
        'emailothers' => '',
        'verifyany' => 1,
        'requiredtime' => 0,
        'protection_print' => 0,
        'protection_modify' => 0,
        'protection_copy' => 0,
        'language' => 'fa',
        'completion' => COMPLETION_TRACKING_NONE,
        'availabilityconditionsjson' => '{"op":"&","c":[],"showc":[]}',
    ];
    $moduleinfo = add_moduleinfo($moduleinfo, $course);
    $customcert = $DB->get_record('customcert', ['id' => $moduleinfo->instance], '*', MUST_EXIST);
    echo "Created customcert activity id={$customcert->id}, cmid={$moduleinfo->coursemodule}\n";
} else {
    echo "Customcert activity already exists id={$customcert->id}\n";
}

$cm = get_coursemodule_from_instance('customcert', $customcert->id, $course->id, false, MUST_EXIST);
$context = context_module::instance($cm->id);

// Make sure certificate verification is open for this certificate.
$customcert->verifyany = 1;
$customcert->deliveryoption = certificate::DELIVERY_OPTION_DOWNLOAD;
$customcert->language = 'fa';
$DB->update_record('customcert', $customcert);
set_config('verifyallcertificates', 1, 'customcert');

$template = $DB->get_record('customcert_templates', ['id' => $customcert->templateid], '*', MUST_EXIST);
$page = $DB->get_record('customcert_pages', ['templateid' => $template->id], '*', IGNORE_MULTIPLE);
if (!$page) {
    $tmpl = new template($template);
    $pageid = $tmpl->add_page(false);
    $page = $DB->get_record('customcert_pages', ['id' => $pageid], '*', MUST_EXIST);
}

// Replace generated test elements idempotently.
$existing = $DB->get_records('customcert_elements', ['pageid' => $page->id]);
foreach ($existing as $element) {
    if (str_starts_with($element->name, 'MVP ')) {
        $DB->delete_records('customcert_elements', ['id' => $element->id]);
    }
}

$now = time();
$seq = 1;
$addelement = function(string $name, string $element, ?string $data, string $font, int $fontsize, string $colour, int $x, int $y, int $width = 0, string $alignment = 'C') use ($DB, $page, &$seq, $now): int {
    $record = (object)[
        'pageid' => $page->id,
        'name' => $name,
        'element' => $element,
        'data' => $data,
        'font' => $font,
        'fontsize' => $fontsize,
        'colour' => $colour,
        'posx' => $x,
        'posy' => $y,
        'width' => $width,
        'refpoint' => 0,
        'alignment' => $alignment,
        'sequence' => $seq++,
        'timecreated' => $now,
        'timemodified' => $now,
    ];
    return $DB->insert_record('customcert_elements', $record);
};

$addelement('MVP Title', 'text', 'گواهی پایان دوره', 'freesansb', 26, '#1f4e79', 20, 35, 170, 'C');
$addelement('MVP Awarded text', 'text', 'این گواهی به کاربر زیر اعطا می‌شود:', 'freesans', 14, '#333333', 20, 62, 170, 'C');
$addelement('MVP Student name', 'studentname', null, 'freesansb', 22, '#000000', 20, 80, 170, 'C');
$addelement('MVP Course name', 'coursename', '2', 'freesans', 16, '#000000', 20, 105, 170, 'C');
$addelement('MVP Issue date', 'date', json_encode(['dateitem' => 'issue', 'dateformat' => 1]), 'freesans', 12, '#333333', 20, 130, 170, 'C');
$addelement('MVP Verification code', 'code', null, 'freemono', 11, '#555555', 20, 248, 170, 'C');
$addelement('MVP QR code', 'qrcode', json_encode(['width' => 25, 'height' => 25]), 'freesans', 10, '#000000', 92, 215, 25, 'C');

// Issue a real certificate to learner1, if not already issued.
$issue = $DB->get_record('customcert_issues', ['customcertid' => $customcert->id, 'userid' => $learner->id]);
if (!$issue) {
    $issueid = certificate::issue_certificate($customcert->id, $learner->id);
    $issue = $DB->get_record('customcert_issues', ['id' => $issueid], '*', MUST_EXIST);
    echo "Issued certificate issueid={$issue->id}\n";
} else {
    echo "Certificate already issued issueid={$issue->id}\n";
}

$tmpl = new template($template);
$pdfcontents = $tmpl->generate_pdf(false, (int)$learner->id, true);
$pdffile = $artifactsdir . '/certificates/mvp-demo-customcert-learner1.pdf';
file_put_contents($pdffile, $pdfcontents);
echo "Certificate PDF: {$pdffile}\n";
echo "Certificate code: {$issue->code}\n";
echo "Certificate verify URL: {$CFG->wwwroot}/mod/customcert/verify_certificate.php?contextid={$context->id}&code={$issue->code}\n";

// Create a real Custom SQL report.
$category = $DB->get_record('report_customsql_categories', ['name' => 'MVP reports']);
if (!$category) {
    $category = (object)['name' => 'MVP reports'];
    $category->id = $DB->insert_record('report_customsql_categories', $category);
}
$querysql = "SELECT u.id AS userid, u.username, u.firstname, u.lastname, u.email, u.confirmed, u.suspended\n" .
    "FROM {user} u\n" .
    "WHERE u.deleted = 0 AND u.username IN ('admin', 'teacher1', 'learner1')\n" .
    "ORDER BY u.id";
$report = $DB->get_record('report_customsql_queries', ['displayname' => 'MVP test users report']);
$record = (object)[
    'displayname' => 'MVP test users report',
    'description' => 'Real Checkpoint 1.2 report listing the three MVP test accounts.',
    'descriptionformat' => FORMAT_HTML,
    'querysql' => $querysql,
    'queryparams' => null,
    'querylimit' => 50,
    'capability' => 'moodle/site:config',
    'lastrun' => 0,
    'lastexecutiontime' => null,
    'runable' => 'manual',
    'singlerow' => 0,
    'at' => null,
    'emailto' => null,
    'emailwhat' => null,
    'categoryid' => $category->id,
    'customdir' => null,
    'usermodified' => $admin->id,
    'timecreated' => $now,
    'timemodified' => $now,
];
if ($report) {
    $record->id = $report->id;
    $record->timecreated = $report->timecreated;
    $DB->update_record('report_customsql_queries', $record);
    $reportid = $report->id;
} else {
    $reportid = $DB->insert_record('report_customsql_queries', $record);
}
$report = $DB->get_record('report_customsql_queries', ['id' => $reportid], '*', MUST_EXIST);

$csvtimestamp = report_customsql_generate_csv($report, time());
[$csvfile] = report_customsql_csv_filename($report, $csvtimestamp);
$reportcsv = $artifactsdir . '/reports/mvp-test-users-report.csv';
copy($csvfile, $reportcsv);
echo "Report id: {$reportid}\n";
echo "Report CSV: {$reportcsv}\n";
echo "Report URL: {$CFG->wwwroot}/report/customsql/view.php?id={$reportid}\n";
