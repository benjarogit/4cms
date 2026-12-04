<?php

if (!defined('IN_CP') || !isset($site_sess, $user_info) || $user_info['user_level'] != ADMIN) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
require_once ROOT_PATH . 'includes/fourcms-index-storage.php';

final class FourcmsKeywordRestoreUnconfirmed extends RuntimeException
{
    public function __construct(public readonly int $imageId, RuntimeException $error)
    {
        parent::__construct('Keyword recovery could not be verified.', 0, $error);
    }
}

function fourcmsKeywordMigrationSplit(string $keywords): string
{
    $words = preg_split('/\s+/u', $keywords, -1, PREG_SPLIT_NO_EMPTY);
    return $words === false ? $keywords : implode(',', array_unique($words));
}

function fourcmsKeywordMigrationPreview(int $after): array
{
    return fourcmsContentQuery('SELECT image_id, image_name, image_keywords FROM ' . IMAGES_TABLE
        . " WHERE image_id > ? AND LOCATE(',', image_keywords) = 0"
        . " AND image_keywords REGEXP '[^[:space:]][[:space:]]+[^[:space:]]'"
        . ' ORDER BY image_id LIMIT 26', [$after])->fetch_all(MYSQLI_ASSOC);
}

function fourcmsKeywordMigrationId(mixed $value): ?int
{
    return is_string($value) && preg_match('/\A[0-9]{1,10}\z/', $value) === 1 && (int) $value <= 4294967295
        ? (int) $value : null;
}

function fourcmsKeywordMigrationApply(array $ids, array $approved, int &$updated): void
{
    $tables = [IMAGES_TABLE, WORDMATCH_TABLE, WORDLIST_TABLE];
    $transactional = fourcmsIndexStorageTransactional($tables);
    fourcmsContentQuery($transactional ? 'START TRANSACTION' : 'LOCK TABLES ' . implode(' WRITE, ', $tables) . ' WRITE');
    try {
        $rows = [];
        $params = implode(', ', array_fill(0, count($ids), '?'));
        foreach (fourcmsContentQuery('SELECT * FROM ' . IMAGES_TABLE . " WHERE image_id IN ($params) ORDER BY image_id"
            . ($transactional ? ' FOR UPDATE' : ''), $ids) as $row) {
            $id = (int) $row['image_id'];
            if (!hash_equals($approved[$id], hash('sha256', $row['image_keywords']))) {
                throw new LogicException('A reviewed entry changed.');
            }
            $rows[] = $row;
        }
        if (count($rows) !== count($ids)) {
            throw new LogicException('A reviewed entry was removed.');
        }
        foreach ($rows as $row) {
            $id = (int) $row['image_id'];
            $before = $row['image_keywords'];
            $row['image_keywords'] = fourcmsKeywordMigrationSplit($before);
            try {
                fourcmsContentQuery('UPDATE ' . IMAGES_TABLE . ' SET image_keywords = ? WHERE image_id = ?', [$row['image_keywords'], $id]);
                $stored = fourcmsContentQuery('SELECT image_keywords FROM ' . IMAGES_TABLE . ' WHERE image_id = ?', [$id])->fetch_row();
                if (($stored[0] ?? null) !== $row['image_keywords']) {
                    throw new RuntimeException('The stored keywords did not match the preview.');
                }
                fourcmsIndexStorageReplace($row, $transactional);
            } catch (RuntimeException $error) {
                if (!$transactional) {
                    try {
                        fourcmsContentQuery('UPDATE ' . IMAGES_TABLE . ' SET image_keywords = ? WHERE image_id = ?', [$before, $id]);
                        $restored = fourcmsContentQuery('SELECT image_keywords FROM ' . IMAGES_TABLE . ' WHERE image_id = ?', [$id])->fetch_row();
                    } catch (RuntimeException $restoreError) {
                        throw new FourcmsKeywordRestoreUnconfirmed($id, $restoreError);
                    }
                    if (($restored[0] ?? null) !== $before) {
                        throw new FourcmsKeywordRestoreUnconfirmed($id, $error);
                    }
                }
                throw $error;
            }
            $updated++;
        }
        if ($transactional) {
            fourcmsContentQuery('COMMIT');
        }
    } catch (RuntimeException | LogicException $error) {
        if ($transactional) {
            fourcmsContentQuery('ROLLBACK');
            $updated = 0;
        }
        throw $error;
    } finally {
        if (!$transactional) {
            fourcmsContentQuery('UNLOCK TABLES');
        }
    }
}

header('Cache-Control: no-store');
$route = ROOT_PATH . 'admin/plugins/migrate_keywords.php';
$stateKey = 'fourcms_keyword_migration_previews';
$noticeKey = 'fourcms_keyword_migration_notice';
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$owner = (int) $user_info['user_id'];
$after = fourcmsKeywordMigrationId($_GET['after'] ?? '0') ?? 0;
$previews = $site_sess->get_session_var($stateKey);
$previews = is_array($previews) ? array_filter($previews, static fn (array $preview): bool => $preview['expires'] >= time()) : [];
$updated = 0;
$uncertainId = null;
$error = $notice = null;
if ($method === 'POST') {
    $nonce = $_POST['preview'] ?? null;
    $preview = is_string($nonce) ? ($previews[$nonce] ?? null) : null;
    $selected = $_POST['images'] ?? [];
    if (!is_string($_POST[$csrf_protection_name] ?? null)) {
        http_response_code(403);
        $error = 'session';
    } elseif (($_POST['action'] ?? '') !== 'migratekeywords') {
        http_response_code(400);
        $error = 'request';
    } elseif ($preview === null || $preview['owner'] !== $owner) {
        http_response_code(409);
        $error = 'stale';
    } elseif (($_POST['confirm'] ?? '') !== '1' || !is_array($selected) || $selected === []
        || count($selected) > 25) {
        http_response_code(422);
        $error = 'select';
    } else {
        if (!$csrf_protection_enable || !$csrf_protection_backend) {
            csrf_check();
        }
        $after = $preview['after'];
        $ids = array_unique(array_map('fourcmsKeywordMigrationId', $selected), SORT_REGULAR);
        if (in_array(null, $ids, true) || array_diff($ids, array_keys($preview['images'])) !== []) {
            http_response_code(422);
            $error = 'select';
        } elseif (($lock = fourcmsCategoryWriteLock()) === null) {
            http_response_code(503);
            $error = 'busy';
        } else {
            unset($previews[$nonce]);
            $site_sess->set_session_var($stateKey, $previews);
            try {
                fourcmsKeywordMigrationApply($ids, $preview['images'], $updated);
                $site_sess->set_session_var($noticeKey, $updated);
                header('Location: ' . $site_sess->url($route . '?after=' . $after, '&'), true, 303);
            } catch (LogicException) {
                http_response_code(409);
                $error = 'stale';
            } catch (FourcmsKeywordRestoreUnconfirmed $failure) {
                http_response_code(503);
                $uncertainId = $failure->imageId;
                $error = 'uncertain';
            } catch (RuntimeException) {
                http_response_code(503);
                $error = 'failed';
            } finally {
                fourcmsUploadCategoryRelease($lock);
            }
            if ($error === null) {
                exit;
            }
        }
    }
} elseif (!in_array($method, ['GET', 'HEAD'], true) || ($_GET['action'] ?? '') === 'migratekeywords') {
    http_response_code(405);
    header('Allow: ' . (($_GET['action'] ?? '') === 'migratekeywords' ? 'POST' : 'GET, HEAD, POST'));
    $error = 'request';
} elseif ($method === 'GET') {
    $notice = $site_sess->get_session_var($noticeKey);
    $site_sess->drop_session_var($noticeKey);
}

$rows = [];
$next = null;
$nonce = '';
try {
    $rows = fourcmsKeywordMigrationPreview($after);
    if (count($rows) > 25) {
        array_pop($rows);
        $next = (int) $rows[24]['image_id'];
    }
    if ($rows !== [] && $method !== 'HEAD') {
        $nonce = bin2hex(random_bytes(16));
        $hashes = [];
        foreach ($rows as &$row) {
            $hashes[(int) $row['image_id']] = hash('sha256', $row['image_keywords']);
            $row['converted'] = fourcmsKeywordMigrationSplit($row['image_keywords']);
        }
        unset($row);
        $previews[$nonce] = ['owner' => $owner, 'after' => $after, 'images' => $hashes, 'expires' => time() + 900];
        $site_sess->set_session_var($stateKey, array_slice($previews, -6, null, true));
    }
} catch (RuntimeException) {
    if ($error === null) {
        http_response_code(503);
        $error = 'unavailable';
    }
}
if ($method === 'HEAD') {
    exit;
}
require ROOT_PATH . 'admin/fourcms-admin-keyword-migration-view.php';
