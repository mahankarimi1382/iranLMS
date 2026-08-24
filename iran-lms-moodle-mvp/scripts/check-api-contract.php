<?php
// Verifies local_mvpapi db/services.php declarations match implemented external methods.
define('CLI_SCRIPT', true);
require_once(dirname(__DIR__) . '/moodle/config.php');

$servicesfile = dirname(__DIR__) . '/moodle/local/mvpapi/db/services.php';
$functions = [];
require($servicesfile);

$failures = [];
foreach ($functions as $functionname => $definition) {
    $class = $definition['classname'] ?? '';
    $method = $definition['methodname'] ?? '';
    if ($class === '' || $method === '') {
        $failures[] = "$functionname missing classname/methodname";
        continue;
    }
    if (!class_exists($class)) {
        $failures[] = "$functionname class not found: $class";
        continue;
    }
    foreach ([$method, $method . '_parameters', $method . '_returns'] as $requiredmethod) {
        if (!method_exists($class, $requiredmethod)) {
            $failures[] = "$functionname missing implementation method {$class}::{$requiredmethod}";
        }
    }
}

if ($failures) {
    echo "[FAIL] local_mvpapi service/implementation mismatch\n";
    foreach ($failures as $failure) {
        echo " - {$failure}\n";
    }
    exit(1);
}

echo "[PASS] local_mvpapi service declarations match implementation: " . count($functions) . " functions\n";
