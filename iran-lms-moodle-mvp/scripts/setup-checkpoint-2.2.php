<?php
// Configures Moodle Web Services and MVP API tokens for Checkpoint 2.2.

define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->libdir . '/externallib.php');
require_once($CFG->libdir . '/accesslib.php');
require_once($CFG->dirroot . '/course/lib.php');

global $DB, $CFG;

set_config('enablewebservices', 1);
set_config('webserviceprotocols', 'rest');
set_config('enablewsdocumentation', 1);
set_config('tokenduration', 60 * 60 * 24 * 14); // 14 days for MVP demo tokens created via login/token.php.

$systemcontext = context_system::instance();
$authrole = $DB->get_record('role', ['shortname' => 'user'], '*', MUST_EXIST);
assign_capability('moodle/webservice:createtoken', CAP_ALLOW, $authrole->id, $systemcontext->id, true);
assign_capability('webservice/rest:use', CAP_ALLOW, $authrole->id, $systemcontext->id, true);

$service = $DB->get_record('external_services', ['shortname' => 'mvp_api'], '*', MUST_EXIST);
$service->enabled = 1;
$service->restrictedusers = 0;
$service->downloadfiles = 1;
$service->uploadfiles = 0;
$DB->update_record('external_services', $service);

$required = [
    'core_webservice_get_site_info',
    'core_enrol_get_users_courses',
    'core_course_get_courses_by_field',
    'core_course_get_contents',
    'core_completion_get_activities_completion_status',
    'core_completion_get_course_completion_status',
    'core_enrol_get_enrolled_users',
    'local_mvpapi_get_current_user',
    'local_mvpapi_get_organization_context',
    'local_mvpapi_get_course_certificate',
    'local_mvpapi_get_learner_progress',
    'local_mvpapi_teacher_get_course_learners',
    'local_mvpapi_admin_get_organization_summary',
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

function ensure_ws_token(stdClass $service, string $username): string {
    global $DB;
    $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0], '*', MUST_EXIST);
    $token = $DB->get_record('external_tokens', [
        'userid' => $user->id,
        'externalserviceid' => $service->id,
        'tokentype' => EXTERNAL_TOKEN_PERMANENT,
    ], '*', IGNORE_MULTIPLE);
    if (!$token) {
        $token = (object)[
            'token' => md5($username . '-' . random_string(40) . '-' . microtime(true)),
            'privatetoken' => random_string(64),
            'tokentype' => EXTERNAL_TOKEN_PERMANENT,
            'userid' => $user->id,
            'externalserviceid' => $service->id,
            'sid' => null,
            'contextid' => context_system::instance()->id,
            'creatorid' => get_admin()->id,
            'iprestriction' => null,
            'validuntil' => 0,
            'timecreated' => time(),
            'lastaccess' => null,
            'name' => 'Checkpoint 2.2 MVP API token for ' . $username,
        ];
        $token->id = $DB->insert_record('external_tokens', $token);
    }
    return $token->token;
}

$tokens = [];
foreach (['admin', 'teacher1', 'learner1'] as $username) {
    $tokens[$username] = ensure_ws_token($service, $username);
}

// Private course used only for authorization/IDOR negative tests; learner1 is intentionally not enrolled.
if (!$DB->record_exists('course', ['shortname' => 'MVP-PRIVATE-999'])) {
    create_course((object)[
        'fullname' => 'Private API Authorization Test Course',
        'shortname' => 'MVP-PRIVATE-999',
        'category' => 1,
        'summary' => 'Hidden course for Checkpoint 2.2 negative authorization tests.',
        'summaryformat' => FORMAT_HTML,
        'format' => 'topics',
        'visible' => 0,
        'enablecompletion' => 1,
    ]);
}

@mkdir(dirname(__DIR__) . '/artifacts/api', 0775, true);
$tokenfile = dirname(__DIR__) . '/artifacts/api/.tokens.env';
file_put_contents($tokenfile,
    "MVP_API_SERVICE=mvp_api\n" .
    "MVP_API_LEARNER_TOKEN={$tokens['learner1']}\n" .
    "MVP_API_TEACHER_TOKEN={$tokens['teacher1']}\n" .
    "MVP_API_ADMIN_TOKEN={$tokens['admin']}\n"
);
chmod($tokenfile, 0600);

echo "enablewebservices=" . get_config('core', 'enablewebservices') . "\n";
echo "webserviceprotocols=" . get_config('core', 'webserviceprotocols') . "\n";
echo "service={$service->shortname} id={$service->id} enabled={$service->enabled} restrictedusers={$service->restrictedusers}\n";
echo "function_count=" . $DB->count_records('external_services_functions', ['externalserviceid' => $service->id]) . "\n";
echo "tokens_file={$tokenfile}\n";
echo "tokens_created_for=admin,teacher1,learner1\n";
