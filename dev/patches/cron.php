<?php

// Token-protected maintenance entry for system cron and CLI. No daemon and no
// session are required; each call runs the jobs that are due.

define('ROOT_PATH', './');
require ROOT_PATH . 'global.php';
require ROOT_PATH . 'includes/fourcms-maintenance.php';

$cli = PHP_SAPI === 'cli';
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$expected = fourcmsMaintenanceToken();
if (!$cli && !hash_equals($expected, $token)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "forbidden\n";
    exit;
}

$results = [];
foreach (fourcmsMaintenanceDue(3) as $name) {
    $results[$name] = fourcmsMaintenanceRun($name);
}

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
foreach ($results as $name => $result) {
    echo $name . ': ' . ($result['ok'] ? 'ok' : $result['message']) . "\n";
}
