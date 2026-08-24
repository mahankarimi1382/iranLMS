<?php
// Verification helper for Checkpoint 1.1. Does not print passwords.

define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

global $DB, $CFG;

echo "Moodle release: " . ($CFG->release ?? 'unknown') . "\n";
echo "Moodle version: " . ($CFG->version ?? 'unknown') . "\n";
echo "PHP version: " . PHP_VERSION . "\n";
echo "DB server: " . $DB->get_server_info()['description'] . "\n";
echo "DB tables: " . count($DB->get_tables()) . "\n";
echo "Site default language: " . get_config('core', 'lang') . "\n";
echo "Timezone: " . get_config('core', 'timezone') . "\n";
echo "Calendar type: " . get_config('core', 'calendartype') . "\n";

$users = ['admin', 'teacher1', 'learner1'];
foreach ($users as $username) {
    $user = $DB->get_record('user', ['username' => $username, 'deleted' => 0], 'id,username,confirmed,suspended', MUST_EXIST);
    echo "User {$username}: id={$user->id}, confirmed={$user->confirmed}, suspended={$user->suspended}\n";
}

$config = cache_config::instance();
$stores = $config->get_all_stores();
if (isset($stores['redis_application'])) {
    echo "Redis MUC store: configured (plugin={$stores['redis_application']['plugin']})\n";
} else {
    echo "Redis MUC store: NOT CONFIGURED\n";
}

$cache = cache::make('core', 'string');
$key = 'checkpoint11redisprobe';
$value = 'ok-' . time();
$cache->set($key, $value);
$readback = $cache->get($key);
echo "Moodle cache write/read via core/string: " . (($readback === $value) ? 'ok' : 'failed') . "\n";

$redis = new Redis();
$redis->connect(getenv('REDIS_HOST') ?: '127.0.0.1', (int)(getenv('REDIS_PORT') ?: 6379), 2.0);
$redis->set('moodle_checkpoint11_direct_probe', 'ok');
echo "Redis direct ping: " . ($redis->ping() ? 'ok' : 'failed') . "\n";
echo "Redis direct read/write: " . ($redis->get('moodle_checkpoint11_direct_probe') === 'ok' ? 'ok' : 'failed') . "\n";
