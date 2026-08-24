<?php
// Verification helper for Checkpoint 1.2 plugin evidence.

define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

global $DB, $CFG;

$plugins = core_plugin_manager::instance()->get_plugins();
$customcertinfo = $plugins['mod']['customcert'] ?? null;
$customsqlinfo = $plugins['report']['customsql'] ?? null;

$customcert = $DB->get_record('customcert', ['name' => 'گواهی پایان دوره نمونه MVP'], '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('customcert', $customcert->id, 0, false, MUST_EXIST);
$issue = $DB->get_record('customcert_issues', ['customcertid' => $customcert->id], '*', MUST_EXIST);
$learner = $DB->get_record('user', ['id' => $issue->userid], 'id,username,firstname,lastname', MUST_EXIST);
$report = $DB->get_record('report_customsql_queries', ['displayname' => 'MVP test users report'], '*', MUST_EXIST);
$reportrows = $DB->get_records_sql("SELECT u.id, u.username FROM {user} u WHERE u.deleted = 0 AND u.username IN ('admin', 'teacher1', 'learner1') ORDER BY u.id");

$pdffile = dirname(__DIR__) . '/artifacts/certificates/mvp-demo-customcert-learner1-http.pdf';
$reportcsv = dirname(__DIR__) . '/artifacts/reports/mvp-test-users-report-http.csv';

echo "Moodle release: " . ($CFG->release ?? 'unknown') . "\n";
echo "mod_customcert installed: " . ($customcertinfo ? 'yes' : 'no') . "\n";
echo "mod_customcert versiondb: " . get_config('mod_customcert', 'version') . "\n";
echo "mod_customcert release: " . ($customcertinfo ? $customcertinfo->release : 'unknown') . "\n";
echo "mod_customcert enabled: " . (!$DB->get_field('modules', 'visible', ['name' => 'customcert']) ? 'no' : 'yes') . "\n";
echo "customcert cmid: {$cm->id}\n";
echo "customcert instance: {$customcert->id}\n";
echo "customcert verifyany: {$customcert->verifyany}\n";
echo "certificate issue id: {$issue->id}\n";
echo "certificate issued to: {$learner->username}\n";
echo "certificate code: {$issue->code}\n";
echo "certificate PDF exists: " . (is_readable($pdffile) ? 'yes' : 'no') . "\n";
echo "certificate PDF bytes: " . (is_readable($pdffile) ? filesize($pdffile) : 0) . "\n";
echo "report_customsql installed: " . ($customsqlinfo ? 'yes' : 'no') . "\n";
echo "report_customsql versiondb: " . get_config('report_customsql', 'version') . "\n";
echo "report_customsql release: " . ($customsqlinfo ? $customsqlinfo->release : 'unknown') . "\n";
echo "report id: {$report->id}\n";
echo "report runable: {$report->runable}\n";
echo "report rows from DB: " . count($reportrows) . "\n";
echo "report last run: {$report->lastrun}\n";
echo "report CSV exists: " . (is_readable($reportcsv) ? 'yes' : 'no') . "\n";
echo "report CSV bytes: " . (is_readable($reportcsv) ? filesize($reportcsv) : 0) . "\n";
