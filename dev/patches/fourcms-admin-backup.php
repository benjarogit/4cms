<?php

if (!defined('IN_CP') || (int) ($user_info['user_level'] ?? GUEST) !== ADMIN) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-backup-storage.php';
require_once ROOT_PATH . 'admin/fourcms-admin-backup-restore.php';
require_once ROOT_PATH . 'admin/fourcms-admin-users.php';

header('Cache-Control: private, no-store');
$url = $site_sess->url(ROOT_PATH . 'admin/backup.php', '&');
$link = static fn (array $query): string => $site_sess->url(
    ROOT_PATH . 'admin/backup.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986), '&'
);
$owner = (int) $user_info['user_id'];
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$action = $method === 'POST' ? ($_POST['action'] ?? '') : ($_GET['action'] ?? 'modifybackups');
$fileName = $method === 'POST' ? ($_POST['file'] ?? '') : ($_GET['file'] ?? '');
$fileName = is_string($fileName) ? stripslashes($fileName) : $fileName;
$directory = $error = $revision = $preview = $receipt = null;
$truncated = false;
$affected = $files = $tables = [];
$review = '';

try {
    $directory = fourcmsBackupDirectory();
    $tables = fourcmsBackupTables();
    $files = fourcmsBackupInventory($directory);
    $writeActions = ['makebackup', 'deletebackup', 'restorebackup'];
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true) || ($method !== 'POST' && in_array($action, $writeActions, true))) {
        http_response_code(405);
        $error = 'request';
    } elseif ($method === 'POST') {
        if (!is_string($_POST[$csrf_protection_name] ?? null)) {
            http_response_code(403);
            exit;
        }
        if (!$csrf_protection_enable || !$csrf_protection_backend) {
            csrf_check();
        }
        if (!in_array($action, $writeActions, true)) {
            throw new InvalidArgumentException('request');
        }
        $lockName = 'fourcms_backup_' . substr(hash('sha256', $db_name . ':' . $table_prefix), 0, 44);
        if ((int) fourcmsBackupQuery('SELECT GET_LOCK(?, 0)', [$lockName])->fetch_row()[0] !== 1) {
            throw new InvalidArgumentException('busy');
        }
        try {
            if ($action === 'makebackup') {
                $selected = $_POST['db_tables'] ?? null;
                if (!is_array($selected) || $selected === [] || count($selected) > count($tables)) {
                    throw new InvalidArgumentException('selection');
                }
                foreach ($selected as $table) {
                    if (!is_string($table) || !in_array($table, $tables, true)) {
                        throw new InvalidArgumentException('selection');
                    }
                }
                $tables = array_values(array_unique($selected));
                $gzip = ($_POST['gzip'] ?? '') === '1';
                $name = fourcmsBackupWrite($directory, array_combine($tables, $tables), $gzip);
                $result = ['created', $name, []];
            } else {
                $saved = $site_sess->get_session_var('fourcms_backup_review');
                if (($saved['owner'] ?? null) !== $owner || $saved['expires'] < time() || $saved['action'] !== $action
                    || $saved['ticket'] !== ($_POST['ticket'] ?? null) || $saved['name'] !== $fileName) {
                    throw new InvalidArgumentException('changed');
                }
                $file = fourcmsBackupFile($directory, $fileName);
                if ($file === null || !hash_equals($saved['digest'], fourcmsBackupDigest($file))) {
                    throw new InvalidArgumentException('changed');
                }
                if ($action === 'restorebackup' && ($_POST['maintenance'] ?? null) !== '1') {
                    throw new InvalidArgumentException('maintenance_needed');
                }
                $site_sess->drop_session_var('fourcms_backup_review');
                if (!@session_write_close() || !@session_start() || $site_sess->load_session_info() === false
                    || $site_sess->get_session_var('fourcms_backup_review') !== '') {
                    throw new RuntimeException('Cannot consume the backup confirmation.');
                }
                if ($action === 'deletebackup') {
                    if (!@unlink($file['path'])) {
                        throw new RuntimeException('Cannot delete the backup.');
                    }
                    $result = ['deleted', '', []];
                } else {
                    $result = fourcmsBackupRestore($file, $saved['digest'], $directory, $tables);
                }
            }
            $id = bin2hex(random_bytes(16));
            $site_sess->set_session_var('fourcms_backup_result', ['id' => $id, 'owner' => $owner, 'result' => $result]);
        } finally {
            fourcmsBackupQuery('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
        header('Location: ' . $link(['receipt' => $id]), true, 303);
        exit;
    } elseif (in_array($action, ['showbackup', 'downloadbackup', 'reviewdelete', 'reviewrestore'], true)) {
        $file = fourcmsBackupFile($directory, $fileName);
        if ($file === null) {
            http_response_code(404);
            $error = 'missing';
        } elseif ($action === 'downloadbackup') {
            $stream = fourcmsBackupOpen($file);
            $ascii = preg_replace('/[^a-z0-9._-]/i', '_', $file['name']);
            session_write_close();
            header('X-Content-Type-Options: nosniff');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($file['name']));
            if (!ini_get('zlib.output_compression') && !ini_get('output_handler')) {
                header('Content-Length: ' . $file['size']);
            }
            if ($method === 'GET') {
                fpassthru($stream);
            }
            fclose($stream);
            exit;
        } elseif ($action === 'showbackup') {
            $stream = fourcmsBackupOpen($file, true);
            try {
                $preview = stream_get_contents($stream, 16385);
                if ($preview === false) {
                    throw new RuntimeException('Cannot preview backup.');
                }
                $truncated = strlen($preview) > 16384;
                $preview = substr($preview, 0, 16384);
            } finally {
                fclose($stream);
            }
        } elseif ($method === 'GET') {
            $digest = fourcmsBackupDigest($file);
            if ($action === 'reviewrestore') {
                $affected = fourcmsBackupParse($file, $tables, $digest);
                fourcmsBackupRestorePlan(array_keys($affected), $tables);
            }
            $review = $action === 'reviewdelete' ? 'deletebackup' : 'restorebackup';
            $revision = bin2hex(random_bytes(16));
            $site_sess->set_session_var('fourcms_backup_review', ['owner' => $owner, 'expires' => time() + 900,
                'ticket' => $revision, 'action' => $review, 'name' => $file['name'], 'digest' => $digest]);
        }
    } elseif ($action === 'modifybackups') {
        $saved = $site_sess->get_session_var('fourcms_backup_result');
        if (($saved['owner'] ?? null) === $owner && ($saved['id'] ?? null) === ($_GET['receipt'] ?? null)) {
            $receipt = $saved['result'];
        }
    } else {
        throw new InvalidArgumentException('request');
    }
} catch (InvalidArgumentException $exception) {
    $error = $exception->getMessage();
    http_response_code(match ($error) {
        'storage' => 503,
        'changed', 'busy' => 409,
        default => 422,
    });
} catch (RuntimeException) {
    http_response_code(503);
    $error = 'unavailable';
}

require ROOT_PATH . 'admin/fourcms-admin-backup-view.php';
