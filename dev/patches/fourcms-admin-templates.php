<?php

declare(strict_types=1);

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

const FOURCMS_TEMPLATE_LIMIT = 2097152;

function fourcmsTemplatesName(string $name): bool
{
    return $name !== '' && $name[0] !== '.' && preg_match('~\A[^/\\\\\x00-\x1f\x7f]+\z~u', $name) === 1;
}

function fourcmsTemplatesFolders(string $root): array
{
    if (realpath($root) !== $root) {
        return [];
    }
    $folders = [];
    foreach (@scandir($root) ?: [] as $name) {
        $path = $root . '/' . $name;
        if (fourcmsTemplatesName($name) && is_dir($path) && !is_link($path)) {
            $folders[] = $name;
        }
    }
    natcasesort($folders);
    return array_values($folders);
}

function fourcmsTemplatesFiles(string $folder): array
{
    $files = [];
    foreach (['', 'media/'] as $prefix) {
        $directory = rtrim($folder . '/' . $prefix, '/');
        if (realpath($directory) !== $directory || !is_dir($directory)) {
            continue;
        }
        foreach (@scandir($directory) ?: [] as $name) {
            $path = $directory . '/' . $name;
            if (!fourcmsTemplatesName($name) || !preg_match('/\.(?:html?|xml|css|js|txt)\z/i', $name)
                || preg_match('/\.(?:php[0-9]*|phtml|phar|cgi|pl|shtml)\./i', $name)
                || is_link($path) || !is_file($path)) {
                continue;
            }
            $files[$prefix . $name] = $path;
        }
    }
    uksort($files, 'strnatcasecmp');
    return $files;
}

function fourcmsTemplatesText(string $bytes, int $limit = FOURCMS_TEMPLATE_LIMIT): bool
{
    return strlen($bytes) <= $limit && !str_contains($bytes, "\0") && preg_match('//u', $bytes) === 1;
}

function fourcmsTemplatesLF(string $text): string
{
    return str_replace(["\r\n", "\r"], "\n", $text);
}

// Browsers normalize textarea line endings. Only offer an edit when we can
// reproduce the original bytes, including a leading UTF-8 signature.
function fourcmsTemplatesDecode(string $bytes): ?array
{
    if (!fourcmsTemplatesText($bytes)) {
        return null;
    }
    $bom = str_starts_with($bytes, "\xEF\xBB\xBF") ? "\xEF\xBB\xBF" : '';
    $text = substr($bytes, strlen($bom));
    $eol = str_contains($text, "\r\n") ? "\r\n" : (str_contains($text, "\r") ? "\r" : "\n");
    $source = fourcmsTemplatesLF($text);
    if (str_replace("\n", $eol, $source) !== $text) {
        return null;
    }
    return compact('bom', 'eol', 'source');
}

function fourcmsTemplatesWritable(string $path, array $stat): bool
{
    return defined('EXEC_PHP_CODE') && (int) EXEC_PHP_CODE === 0
        && !preg_match('/(?:license|licence|copyright|notice)\.txt\z/i', basename($path))
        && $stat['nlink'] === 1 && ($stat['mode'] & 07000) === 0
        && (!function_exists('posix_geteuid') || posix_geteuid() === $stat['uid'])
        && is_writable($path) && is_writable(dirname($path));
}

function fourcmsTemplatesRevision(string $path, string $bytes, array $stat): string
{
    return hash('sha256', serialize([$path, $stat['dev'], $stat['ino'], $stat['mode'], $stat['uid'], $stat['gid'], $bytes]));
}

function fourcmsTemplatesCurrent(string $path, string $revision): bool
{
    clearstatcache(true);
    if (realpath($path) !== $path || !is_file($path)) {
        return false;
    }
    $stat = @stat($path);
    $bytes = @file_get_contents($path, false, null, 0, FOURCMS_TEMPLATE_LIMIT + 1);
    return $stat && $bytes !== false && fourcmsTemplatesWritable($path, $stat)
        && hash_equals($revision, fourcmsTemplatesRevision($path, $bytes, $stat));
}

function fourcmsTemplatesDraft(string $transport): ?string
{
    // A browser can double the byte count when it sends LF as CRLF. Keep a
    // correctable draft even when the reconstructed file exceeds the disk limit.
    if (!fourcmsTemplatesText($transport, 2 * FOURCMS_TEMPLATE_LIMIT)) {
        return null;
    }
    return fourcmsTemplatesLF($transport);
}

function fourcmsTemplatesReplace(string $path, string $revision, string $bytes): string
{
    // Concurrent ACP writers lock the original inode. A waiter must recheck
    // the path after acquiring the lock because the first writer may have renamed it.
    $original = @fopen($path, 'rb');
    if (!$original) {
        return 'failed';
    }
    $temp = null;
    $stream = null;
    $published = false;
    try {
        if (!flock($original, LOCK_EX) || !fourcmsTemplatesCurrent($path, $revision)) {
            return 'stale';
        }
        $stat = fstat($original);
        if (!$stat || $stat['ino'] !== fileinode($path)) {
            return 'stale';
        }
        $candidate = dirname($path) . '/.fourcms-' . bin2hex(random_bytes(16)) . '.tmp';
        $mask = umask(0077);
        try {
            $stream = @fopen($candidate, 'xb');
        } finally {
            umask($mask);
        }
        if (!$stream) {
            return 'failed';
        }
        $temp = $candidate;
        $staged = fstat($stream);
        if (!$staged || $staged['uid'] !== $stat['uid']
            || ($staged['gid'] !== $stat['gid'] && !@chgrp($temp, $stat['gid']))
            || @fwrite($stream, $bytes) !== strlen($bytes) || !fflush($stream)
            || !@chmod($temp, $stat['mode'] & 0777) || !fsync($stream)
            || @file_get_contents($temp) !== $bytes) {
            return 'failed';
        }
        $staged = fstat($stream);
        if (!$staged || $staged['mode'] !== $stat['mode'] || $staged['gid'] !== $stat['gid']) {
            return 'failed';
        }
        if (!fourcmsTemplatesCurrent($path, $revision)) {
            return 'stale';
        }
        if (!@rename($temp, $path)) {
            return 'failed';
        }
        $published = true;
        $temp = null;
        clearstatcache(true);
        return @file_get_contents($path) === $bytes ? 'saved' : 'uncertain';
    } catch (Throwable) {
        return $published ? 'uncertain' : 'failed';
    } finally {
        if (is_resource($stream)) {
            fclose($stream);
        }
        if ($temp !== null) {
            @unlink($temp);
        }
        fclose($original);
    }
}

function fourcmsTemplatesDispatch(string $action, array $input): never
{
    global $config, $site_sess, $csrf_protection_name;
    $state = [
        'folders' => [], 'active' => (string) $config['template_dir'], 'folder' => '', 'files' => [],
        'q' => '', 'file' => '', 'source' => null, 'draft' => null, 'writable' => false,
        'revision' => '', 'proof' => '', 'message' => '',
    ];
    $render = static function (string $message = '', int $status = 200) use (&$state): never {
        http_response_code($status);
        $state['message'] = $message;
        fourcmsTemplatesView($state);
    };
    $editing = in_array($action, ['previewtemplate', 'edittemplate', 'savetemplate'], true);
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true) || ($editing && $method !== 'POST')) {
        header('Allow: ' . ($editing ? 'POST' : 'GET, POST'));
        $render('method', 405);
    }
    if ($method === 'POST' && (!is_string($input[$csrf_protection_name] ?? null) || csrf_check() === false)) {
        $render('csrf', 403);
    }
    $read = static fn (string $key): string => is_string($input[$key] ?? null) ? $input[$key] : '';
    $root = dirname(__DIR__) . '/' . TEMPLATE_DIR;
    $state['folders'] = fourcmsTemplatesFolders($root);
    $state['q'] = trim($read('q'));
    if (strlen($state['q']) > 512 || !fourcmsTemplatesText($state['q'])) {
        $state['q'] = '';
        $render('invalid', 422);
    }
    if ($editing) {
        $state['draft'] = fourcmsTemplatesDraft($read('content'));
    }
    $load = $editing || $action === 'loadtemplate';
    $state['file'] = $load ? $read('template_file_name') : '';
    $folder = $read('template_folder');
    if (!$load && !isset($input['template_folder'])) {
        if (!$state['folders']) {
            $render();
        }
        $folder = in_array($state['active'], $state['folders'], true) ? $state['active'] : $state['folders'][0];
    }
    if (!in_array($folder, $state['folders'], true)) {
        $render('missing', 404);
    }
    $state['folder'] = $folder;
    $files = fourcmsTemplatesFiles($root . '/' . $folder);
    $state['files'] = array_values(array_filter(array_keys($files),
        static fn (string $file): bool => stripos($file, $state['q']) !== false));
    if (!$load) {
        $render();
    }
    $path = $files[$state['file']] ?? null;
    if ($path === null || realpath($path) !== $path) {
        $render('missing', 404);
    }
    $stat = @stat($path);
    $bytes = @file_get_contents($path, false, null, 0, FOURCMS_TEMPLATE_LIMIT + 1);
    if (!$stat || $bytes === false) {
        $render('failed', 503);
    }
    $decoded = fourcmsTemplatesDecode($bytes);
    if ($decoded === null) {
        $render('unsupported', 422);
    }
    $state['source'] = $decoded['source'];
    $state['revision'] = fourcmsTemplatesRevision($path, $bytes, $stat);
    $state['writable'] = fourcmsTemplatesWritable($path, $stat);
    if (!$editing) {
        $saved = $site_sess->get_session_var('fourcms_template_saved');
        $site_sess->drop_session_var('fourcms_template_saved');
        $render($saved === $state['revision'] ? 'saved' : '');
    }
    if (!$state['writable']) {
        $render('readonly', 403);
    }
    if (!hash_equals($state['revision'], $read('revision'))) {
        $render('stale', 409);
    }
    $draft = $state['draft'];
    if ($draft === null || trim($draft) === '') {
        $render('invalid', 422);
    }
    $proposed = $decoded['bom'] . str_replace("\n", $decoded['eol'], $draft);
    if (strlen($proposed) > FOURCMS_TEMPLATE_LIMIT) {
        $render('invalid', 422);
    }
    if ($proposed === $bytes) {
        $render('unchanged');
    }

    // Bind the exact reviewed bytes and source revision to this administrator's
    // session without storing potentially large template drafts in the session.
    $key = $site_sess->get_session_var('fourcms_template_review_key');
    if (!is_string($key) || strlen($key) !== 64) {
        $key = bin2hex(random_bytes(32));
        $site_sess->set_session_var('fourcms_template_review_key', $key);
    }
    $proof = hash_hmac('sha256', $state['revision'] . $proposed, $key);
    if ($action === 'previewtemplate') {
        $state['proof'] = $proof;
        $render();
    }
    if (!hash_equals($proof, $read('proof'))) {
        $render('stale', 409);
    }
    if ($action === 'edittemplate') {
        $render();
    }
    $state['proof'] = $proof;
    if ($read('confirm') !== '1') {
        $render('confirm', 422);
    }
    $result = fourcmsTemplatesReplace($path, $state['revision'], $proposed);
    if ($result !== 'saved') {
        // The pre-lock source may already be obsolete. Keep the submitted draft.
        $state['source'] = null;
        $render($result, $result === 'stale' ? 409 : 503);
    }
    $stat = @stat($path);
    if (!$stat) {
        $state['source'] = null;
        $render('uncertain', 503);
    }
    $site_sess->set_session_var('fourcms_template_saved', fourcmsTemplatesRevision($path, $proposed, $stat));
    redirect('templates.php?' . http_build_query(['action' => 'loadtemplate', 'template_folder' => $folder,
        'template_file_name' => $state['file'], 'q' => $state['q']], '', '&', PHP_QUERY_RFC3986));
}
