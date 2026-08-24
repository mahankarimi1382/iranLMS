<?php
// Checkpoint 3.1 backend support: ensure React auth role-detection function is available.

define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');

global $DB;
$service = $DB->get_record('external_services', ['shortname' => 'mvp_api'], '*', MUST_EXIST);
$function = 'local_mvpapi_get_access_context';
if (!$DB->record_exists('external_functions', ['name' => $function])) {
    echo "MISSING_FUNCTION {$function}\n";
    exit(1);
}
if (!$DB->record_exists('external_services_functions', ['externalserviceid' => $service->id, 'functionname' => $function])) {
    $DB->insert_record('external_services_functions', (object)['externalserviceid' => $service->id, 'functionname' => $function]);
}
set_config('enablewebservices', 1);
set_config('webserviceprotocols', 'rest');
purge_all_caches();
echo "service={$service->shortname} id={$service->id}\n";
echo "access_context_function={$function}\n";
echo "function_count=" . $DB->count_records('external_services_functions', ['externalserviceid' => $service->id]) . "\n";
