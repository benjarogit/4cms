<?php

if (!defined('FOURCMS_SETUP_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once FOURCMS_SETUP_ROOT . '/fourcms-setup-view.php';
require_once FOURCMS_SETUP_ROOT . '/fourcms-setup-storage.php';

function fourcmsSetupHttps(): bool
{
    return in_array(strtolower((string) ($_SERVER['HTTPS'] ?? '')), ['on', '1'], true);
}

function fourcmsSetupLoopback(): bool
{
    return getenv('FOURCMS_SETUP_ALLOW_HTTP') === '1'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:127\.0\.0\.1|\[::1\]|(?:[a-z0-9-]+\.)*localhost)(?::[0-9]{1,5})?\z/i', $_SERVER['HTTP_HOST'] ?? '') === 1;
}

function fourcmsSetupPrivateKey(): ?string
{
    $configured = getenv('FOURCMS_SETUP_KEY_FILE');
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($documentRoot === false || $documentRoot === DIRECTORY_SEPARATOR) {
        return null;
    }
    $path = $configured !== false && $configured !== '' ? $configured : dirname($documentRoot) . '/.fourcms-setup-key';
    clearstatcache(true, $path);
    $real = realpath($path);
    if ($real === false || !str_starts_with($path, DIRECTORY_SEPARATOR) || !is_file($real) || is_link($path)) {
        return null;
    }
    foreach ([$documentRoot, FOURCMS_SETUP_ROOT] as $public) {
        if ($real === $public || str_starts_with($real, rtrim($public, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            return null;
        }
    }
    $mode = @fileperms($real);
    if ($mode === false || (($mode & 0777) !== 0600 && ($mode & 0777) !== 0640)) {
        return null;
    }
    $key = @file_get_contents($real, false, null, 0, 130);
    if (!is_string($key) || strlen($key) > 66 || preg_match('/\A[a-fA-F0-9]{64}(?:\r?\n)?\z/', $key) !== 1) {
        return null;
    }
    return rtrim($key, "\r\n");
}

function fourcmsSetupConfirmAccess(): void
{
    $key = fourcmsSetupPrivateKey();
    $access = $_SESSION['fourcms_setup_access'] ?? [];
    if ($key === null || !isset($access['expires'], $access['fingerprint']) || (int) $access['expires'] < time()
        || !hash_equals(hash('sha256', $key), $access['fingerprint'])) {
        unset($_SESSION['fourcms_setup_access'], $_SESSION['fourcms_setup_review']);
        throw new FourcmsSetupFailure('key');
    }
}

function fourcmsSetupRequirements(bool $session): array
{
    return ['php' => PHP_VERSION_ID >= 80400, 'mysqli' => extension_loaded('mysqli'), 'argon' => defined('PASSWORD_ARGON2ID'),
        'session' => $session, 'schema' => fourcmsSetupSchema() !== null];
}

// These capabilities affect later gallery operations. Keep them separate
// from installation prerequisites and collect host details only after unlock.
function fourcmsSetupMediaReport(): array
{
    $directories = [];
    foreach (['media', 'thumbnails', 'tmp_media', 'tmp_thumbnails'] as $directory) {
        $path = FOURCMS_SETUP_ROOT . '/data/' . $directory;
        $directories[$directory] = match (true) {
            is_link(FOURCMS_SETUP_ROOT . '/data') || is_link($path) => 'linked',
            !is_dir($path) => 'missing',
            !is_writable($path) => 'readonly',
            PHP_OS_FAMILY !== 'Windows' && !function_exists('is_executable') => 'unknown_value',
            PHP_OS_FAMILY !== 'Windows' && !is_executable($path) => 'readonly',
            default => 'writable',
        };
    }
    $formats = [];
    foreach (['JPEG' => 'jpeg', 'PNG' => 'png', 'GIF' => 'gif', 'WebP' => 'webp'] as $name => $suffix) {
        $formats[$name] = function_exists('imagecreatefrom' . $suffix) && function_exists('image' . $suffix);
    }
    $space = function_exists('disk_free_space') ? @disk_free_space(FOURCMS_SETUP_ROOT) : false;
    return [
        'directories' => $directories, 'formats' => $formats, 'pages_dom' => extension_loaded('dom'),
        'uploads' => filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN) && (int) ini_get('max_file_uploads') > 0,
        'limits' => ['upload_max_filesize' => ini_get('upload_max_filesize'), 'post_max_size' => ini_get('post_max_size'),
            'memory_limit' => ini_get('memory_limit')],
        'freeMiB' => $space === false ? null : (int) floor($space / 1048576),
    ];
}

function fourcmsSetupDefaults(): array
{
    return ['db_host' => 'localhost', 'db_port' => '', 'db_name' => '', 'db_user' => '', 'table_prefix' => '4images_',
        'site_name' => '4images', 'site_url' => '', 'timezone' => 'UTC', 'admin_user' => '', 'admin_email' => ''];
}

function fourcmsSetupUrl(string $value): bool
{
    if ($value === '') {
        return true;
    }
    // The existing application uses FOURCMS_GALLERY_URL to build absolute links. Store only a clean origin and base path.
    if (!preg_match('#\Ahttps?://(?:[a-zA-Z0-9.-]+|\[[a-fA-F0-9:]+\])(?::[0-9]{1,5})?(?:/[a-zA-Z0-9._~%/-]*)?\z#D', $value)
        || filter_var($value, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $url = parse_url($value);
    if ($url['scheme'] !== 'https'
        && (!fourcmsSetupLoopback() || !preg_match('/\A(?:127\.0\.0\.1|\[::1\]|(?:[a-z0-9-]+\.)*localhost)\z/i', $url['host']))) {
        return false;
    }
    foreach (explode('/', rawurldecode($url['path'] ?? '')) as $element) {
        if ($element === '.' || $element === '..' || !preg_match('/\A[a-zA-Z0-9._~-]*\z/', $element)) {
            return false;
        }
    }
    return !isset($url['port']) || $url['port'] > 0;
}

function fourcmsSetupValues(array $post, string $lang): array
{
    $values = fourcmsSetupDefaults();
    $issues = [];
    foreach ($values as $key => $default) {
        $input = $post[$key] ?? null;
        if (!is_string($input) || strlen($input) > 1024 || preg_match('/\A[^\x00-\x1f\x7f]*\z/u', $input) !== 1) {
            $issues[$key] = $key;
        } else {
            $values[$key] = trim($input);
        }
    }
    $host = $values['db_host'];
    $checks = [
        'db_host' => preg_match('/\A[a-zA-Z0-9](?:[a-zA-Z0-9.-]{0,251}[a-zA-Z0-9])?\z/', $host) === 1,
        'db_port' => $values['db_port'] === '' || (preg_match('/\A[1-9][0-9]{0,4}\z/', $values['db_port']) === 1 && (int) $values['db_port'] <= 65535),
        'db_name' => $values['db_name'] !== '' && strlen($values['db_name']) <= 256,
        'db_user' => $values['db_user'] !== '' && strlen($values['db_user']) <= 255,
        'table_prefix' => preg_match('/\A[A-Za-z0-9_]{1,53}\z/', $values['table_prefix']) === 1,
        'site_name' => preg_match('/\A.{1,255}\z/u', $values['site_name']) === 1,
        'site_url' => fourcmsSetupUrl($values['site_url']),
        'timezone' => in_array($values['timezone'], timezone_identifiers_list(), true),
        'admin_user' => $values['admin_user'] !== '0' && preg_match('/\A.{1,100}\z/u', $values['admin_user']) === 1,
        'admin_email' => strlen($values['admin_email']) <= 255 && filter_var($values['admin_email'], FILTER_VALIDATE_EMAIL) !== false,
    ];
    foreach ($checks as $key => $valid) {
        if (!$valid) {
            $issues[$key] = $key;
        }
    }
    $values['site_url'] = rtrim($values['site_url'], '/');
    $values['install_lang'] = $lang;
    return [$values, array_values($issues)];
}

function fourcmsSetupPassword(array $post, string $key): ?string
{
    $value = $post[$key] ?? null;
    return is_string($value) && strlen($value) <= 1024 && !str_contains($value, "\0") ? $value : null;
}

function fourcmsSetupLanguage(array $input): string
{
    return ($input['install_lang'] ?? '') === 'deutsch' ? 'deutsch' : 'english';
}

function fourcmsSetupSendStatus(FourcmsSetupFailure $error, string $lang, array $data): never
{
    $issue = $error->issue;
    $status = match ($issue) {
        'partial' => 500,
        'busy', 'requirements', 'config' => 503,
        'prefix', 'inactive', 'review' => 409,
        'key', 'insecure' => 403,
        default => 422,
    };
    http_response_code($status);
    $data['phase'] = $error->phase;
    // The phase identifies where to inspect. Never return SQL, credentials or runtime exception details.
    $step = match ($issue) {
        'partial', 'inactive', 'insecure' => 'blocked',
        'requirements', 'config' => 'requirements',
        'key' => 'unlock',
        default => 'form',
    };
    fourcmsSetupView($lang, $step, $data, [$issue]);
}

function fourcmsSetupRun(): never
{
    ini_set('display_errors', '0');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'; img-src 'self' data:");
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $lang = fourcmsSetupLanguage($method === 'POST' ? $_POST : $_GET);
    $config = FOURCMS_SETUP_ROOT . '/config.php';
    if (fourcmsSetupConfigExists()) {
        if (is_file($config) && !is_link($config)) {
            require $config;
            if (defined('4IMAGES_ACTIVE')) {
                header('Location: index.php', true, 302);
                exit;
            }
        }
        fourcmsSetupSendStatus(new FourcmsSetupFailure('inactive'), $lang, []);
    }
    if (!$method || !in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        fourcmsSetupView($lang, 'blocked', [], ['method']);
    }
    $secure = fourcmsSetupHttps();
    if (!$secure && !fourcmsSetupLoopback()) {
        fourcmsSetupSendStatus(new FourcmsSetupFailure('insecure'), $lang, []);
    }
    $key = fourcmsSetupPrivateKey();
    if ($key === null) {
        http_response_code(503);
        fourcmsSetupView($lang, 'blocked', [], ['key']);
    }
    $session = false;
    if (session_status() === PHP_SESSION_NONE) {
        session_name('fourcmssetup' . substr(hash('sha256', FOURCMS_SETUP_ROOT), 0, 12));
        session_cache_limiter('');
        $session = @session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'use_trans_sid' => 0,
            'cookie_secure' => (int) $secure, 'cookie_path' => str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/install.php')),
            'cookie_domain' => '', 'cookie_httponly' => 1, 'cookie_samesite' => 'Strict']);
    }
    $checks = fourcmsSetupRequirements($session);
    if (!$session) {
        http_response_code(503);
        fourcmsSetupView($lang, 'requirements', ['checks' => $checks], ['session']);
    }
    $token = $_SESSION['fourcms_setup_csrf'] ??= bin2hex(random_bytes(32));
    $data = ['csrf' => $token, 'checks' => $checks, 'values' => fourcmsSetupDefaults(),
        'automatic_config' => fourcmsSetupStageDirectory() !== null];
    $action = $method === 'POST' ? ($_POST['action'] ?? '') : '';
    if ($method === 'POST' && (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf']))) {
        http_response_code(403);
        fourcmsSetupView($lang, 'blocked', $data, ['session']);
    }
    if ($action === 'unlock') {
        if (!is_string($_POST['setup_key'] ?? null) || !hash_equals($key, $_POST['setup_key'])) {
            http_response_code(403);
            fourcmsSetupView($lang, 'unlock', $data, ['key']);
        }
        if (!session_regenerate_id(true)) {
            http_response_code(503);
            fourcmsSetupView($lang, 'requirements', $data, ['session']);
        }
        $_SESSION = ['fourcms_setup_access' => ['fingerprint' => hash('sha256', $key), 'expires' => time() + 1800],
            'fourcms_setup_csrf' => bin2hex(random_bytes(32))];
        $data['csrf'] = $_SESSION['fourcms_setup_csrf'];
        $action = '';
    }
    try {
        fourcmsSetupConfirmAccess();
    } catch (FourcmsSetupFailure) {
        http_response_code($method === 'GET' ? 200 : 403);
        fourcmsSetupView($lang, 'unlock', $data, $method === 'GET' ? [] : ['key']);
    }
    $data['media_report'] = fourcmsSetupMediaReport();
    if (in_array(false, $checks, true)) {
        http_response_code(503);
        fourcmsSetupView($lang, 'requirements', $data, ['requirements']);
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $review = $_SESSION['fourcms_setup_review'] ?? [];
    if (isset($review['values']) && ($review['expires'] ?? 0) >= time()) {
        $data['values'] = $review['values'];
        $data['review'] = $review['nonce'];
    } else {
        unset($_SESSION['fourcms_setup_review']);
    }
    try {
        switch ($action) {
            case '':
                fourcmsSetupView($lang, isset($data['review']) ? 'review' : 'form', $data);
            case 'edit':
                unset($_SESSION['fourcms_setup_review'], $data['review']);
                fourcmsSetupView($lang, 'form', $data);
            case 'preview':
                unset($_SESSION['fourcms_setup_review'], $data['review']);
                [$values, $errors] = fourcmsSetupValues($_POST, $lang);
                $data['values'] = $values;
                $password = fourcmsSetupPassword($_POST, 'db_password');
                if ($password === null) {
                    $errors[] = 'db_password';
                }
                if (($_POST['license'] ?? null) !== '1' || !is_readable(FOURCMS_SETUP_ROOT . '/docs/Licence.' . $lang . '.txt')) {
                    $errors[] = 'license';
                }
                if ($errors !== []) {
                    http_response_code(422);
                    fourcmsSetupView($lang, 'form', $data, $errors);
                }
                $db = fourcmsSetupConnect($values, $password);
                try {
                    if (fourcmsSetupTables($db, $values['table_prefix']) !== []) {
                        throw new FourcmsSetupFailure('prefix');
                    }
                } finally {
                    $db->close();
                }
                $nonce = bin2hex(random_bytes(32));
                $values['automatic_config'] = $data['automatic_config'];
                $_SESSION['fourcms_setup_review'] = ['values' => $values, 'nonce' => $nonce, 'expires' => time() + 900];
                $data['review'] = $nonce;
                fourcmsSetupView($lang, 'review', $data);
            case 'install':
                if (!isset($data['review']) || !is_string($_POST['setup_review'] ?? null) || !hash_equals($data['review'], $_POST['setup_review'])) {
                    throw new FourcmsSetupFailure('review');
                }
                $dbPassword = fourcmsSetupPassword($_POST, 'db_password');
                $adminPassword = fourcmsSetupPassword($_POST, 'admin_password');
                $confirm = fourcmsSetupPassword($_POST, 'admin_password2');
                $errors = [];
                if ($dbPassword === null) {
                    $errors[] = 'db_password';
                }
                if ($adminPassword === null || $confirm === null || !hash_equals($adminPassword, $confirm)
                    || preg_match('/\A[^\x00-\x1f\x7f]{12,}\z/u', $adminPassword) !== 1 || trim($adminPassword) !== $adminPassword) {
                    $errors[] = 'admin_password';
                }
                if ($errors !== []) {
                    http_response_code(422);
                    fourcmsSetupView($lang, 'review', $data, $errors);
                }
                unset($_SESSION['fourcms_setup_review']);
                $attachment = fourcmsSetupInstall($data['values'], $dbPassword, $adminPassword);
                $_SESSION = [];
                session_destroy();
                if ($attachment !== null) {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="config.php"');
                    echo $attachment;
                    exit;
                }
                fourcmsSetupView($lang, 'complete', $data);
            default:
                http_response_code(400);
                fourcmsSetupView($lang, 'form', $data, ['method']);
        }
    } catch (FourcmsSetupFailure $error) {
        fourcmsSetupSendStatus($error, $lang, $data);
    } catch (mysqli_sql_exception) {
        fourcmsSetupSendStatus(new FourcmsSetupFailure('database'), $lang, $data);
    }
}
