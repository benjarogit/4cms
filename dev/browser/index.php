<?php

declare(strict_types=1);

// Only this directory is public during preparation. The package, archive and
// resulting gallery must stay outside the temporary document root.
ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if (realpath($_SERVER['DOCUMENT_ROOT'] ?? '') !== __DIR__) {
    http_response_code(503);
    exit('Use dev/browser as the temporary document root. / dev/browser als temporäres Webverzeichnis verwenden.');
}

define('FOURCMS_SETUP_ENTRY', true);
define('FOURCMS_SETUP_ROOT', dirname(__DIR__) . '/patches');
require FOURCMS_SETUP_ROOT . '/fourcms-setup.php';
require dirname(__DIR__) . '/browser-view.php';

$lang = ($_GET['lang'] ?? '') === 'de' ? 'de' : 'en';
if (!fourcmsSetupHttps() && !fourcmsSetupLoopback()) {
    http_response_code(403);
    exit('HTTPS required. / HTTPS erforderlich.');
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if (isset($_GET['asset'])) {
    $asset = match ($_GET['asset']) {
        'tabler' => ['text/css', 'fourcms-tabler.min.css'],
        'setup' => ['text/css', 'fourcms-setup.css'],
        'theme' => ['text/javascript', 'fourcms-admin.js'],
        default => null,
    };
    if (!$asset) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $asset[0] . '; charset=utf-8');
    readfile(FOURCMS_SETUP_ROOT . '/' . $asset[1]);
    exit;
}

define('FOURCMS_BROWSER_INTEGRATION', true);
require dirname(__DIR__) . '/integrate.php';

// Only the server operator can select a restored gallery. Never accept a
// filesystem target or an integration command from the request.
$route = $_GET['route'] ?? (isset($_GET['source']) ? 'fresh' : 'choose');
if (!in_array($route, ['fresh', 'existing'], true)) {
    archivePage($lang, 'choose', 'choose', $method === 'GET' ? 200 : 400);
}
$existing = $route === 'existing';
$restoredSite = getenv('FOURCMS_EXISTING_SITE', true);
if ($existing && (!is_string($restoredSite) || !str_starts_with($restoredSite, '/'))) {
    archivePage($lang, $route, 'configure', $method === 'GET' ? 200 : 503);
}

$local = dirname(__DIR__, 2) . '/.local';
$target = $local . '/integrations/browser';
if (!$existing && (file_exists($target) || is_link($target))) {
    archivePage($lang, $route, 'occupied', 409);
}
$key = getenv('FOURCMS_SETUP_KEY_FILE') ? fourcmsSetupPrivateKey() : null;
if ($key === null || PHP_VERSION_ID < 80400 || !class_exists(ZipArchive::class)) {
    archivePage($lang, $route, 'requirements', 503);
}
session_name('fourcms_archive');
session_cache_limiter('');
if (!session_start([
    'use_trans_sid' => 0, 'cookie_domain' => '', 'cookie_lifetime' => 0,
    'use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1,
    'cookie_secure' => fourcmsSetupHttps(), 'cookie_samesite' => 'Strict', 'cookie_path' => '/',
])) {
    archivePage($lang, $route, 'requirements', 503);
}
$_SESSION['archive_csrf'] ??= bin2hex(random_bytes(32));
if ($method === 'GET') {
    archivePage($lang, $route, 'form', 200);
}
if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    archivePage($lang, $route, 'size', 413);
}
if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['archive_csrf'], $_POST['csrf'])
    || !is_string($_POST['key'] ?? null) || !hash_equals($key, $_POST['key'])) {
    archivePage($lang, $route, 'access', 403);
}
if (($_POST['route'] ?? null) !== $route) {
    archivePage($lang, 'choose', 'choose', 400);
}
if (($_POST['confirm'] ?? null) !== '1') {
    archivePage($lang, $route, 'confirm', 422);
}
$source = $_POST['source'] ?? null;
if ($source === 'upload') {
    $file = $_FILES['archive'] ?? [];
    if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        archivePage($lang, $route, 'size', 413);
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        archivePage($lang, $route, 'invalid', 422);
    }
    $archive = $file['tmp_name'];
} elseif ($source === 'server') {
    try {
        integrationDirectory($local, false);
    } catch (RuntimeException) {
        archivePage($lang, $route, 'invalid', 422);
    }
    $archive = $local . '/4images1.11.zip';
    if (realpath($archive) !== $archive || is_link($archive)) {
        archivePage($lang, $route, 'invalid', 422);
    }
} elseif (!$existing && $source === 'github' && extension_loaded('curl')) {
    $archive = '--from-github';
} else {
    archivePage($lang, $route, 'invalid', 422);
}

try {
    if ($existing) {
        $summary = integrate($archive, '--plan-existing', null, $restoredSite);
        archivePage($lang, $route, 'preview', 200, $summary);
    }
    integrate($archive, '--apply', 'browser', null, newOnly: true);
} catch (IntegrationTargetExists) {
    archivePage($lang, $route, 'occupied', 409);
} catch (IntegrationSourceFailure) {
    archivePage($lang, $route, $source === 'github' ? 'download' : 'invalid', 422);
} catch (Throwable $error) {
    error_log('4cms file preparation failed (' . $error::class . '): ' . $error->getMessage());
    archivePage($lang, $route, 'failed', 503);
}
unset($_SESSION['archive_csrf']);
session_write_close();
archivePage($lang, $route, 'ready', 201);
