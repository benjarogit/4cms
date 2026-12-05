<?php

if (!defined('IN_CP') || !isset($site_sess, $user_info) || $user_info['user_level'] != ADMIN) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-images.php';
require_once ROOT_PATH . 'includes/fourcms-file-audit-remote.php';

const FOURCMS_FILE_AUDIT_REPORT_LIMIT = 500;

function fourcmsFileAuditNumber(mixed $value, int $min, int $max): ?int
{
    if (!is_string($value) || !preg_match('/\A[0-9]{1,10}\z/', $value)) {
        return null;
    }
    $number = (int) $value;
    return $number >= $min && $number <= $max ? $number : null;
}

function fourcmsFileAuditRecords(array $ids): mysqli_result
{
    $parameters = implode(',', array_fill(0, count($ids), '?'));
    return fourcmsImagesQuery('SELECT i.image_id, i.cat_id, i.image_name, i.image_media_file, i.image_thumb_file, i.image_date'
        . get_user_table_field(', u.', 'user_name') . ' FROM ' . IMAGES_TABLE . ' i LEFT JOIN ' . USERS_TABLE
        . ' u ON ' . get_user_table_field('u.', 'user_id') . " = i.user_id WHERE i.image_id IN ($parameters) ORDER BY i.image_id", $ids);
}

function fourcmsFileAuditBatch(array $job): array
{
    $sql = 'SELECT image_id, cat_id, image_name, image_media_file, image_thumb_file FROM ' . IMAGES_TABLE
        . ' WHERE image_id > ? AND image_id <= ?';
    $values = [$job['last'], $job['upper']];
    if ($job['category'] > 0) {
        [$paths, , $branch] = fourcmsImagesCategories($job['category']);
        if (!isset($paths[$job['category']])) {
            throw new InvalidArgumentException('Category unavailable.');
        }
        $ids = $job['branch'] ? $branch : [$job['category']];
        $sql .= ' AND cat_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        array_push($values, ...$ids);
    }
    $values[] = $job['size'] + 1;
    $rows = fourcmsImagesQuery($sql . ' ORDER BY image_id LIMIT ?', $values)->fetch_all(MYSQLI_ASSOC);
    $job['done'] = count($rows) <= $job['size'];
    $job['rows'] = [];
    foreach (array_slice($rows, 0, $job['size']) as $row) {
        $id = (int) $row['image_id'];
        $category = (int) $row['cat_id'];
        $media = fourcmsFileAuditState($row['image_media_file'], $category, false, $job['remote']);
        $thumb = $job['thumbs'] ? fourcmsFileAuditState($row['image_thumb_file'], $category, true, $job['remote']) : null;
        $job['last'] = $id;
        $job['count']++;
        $job['rows'][] = $row + ['media_state' => $media, 'thumb_state' => $thumb];
        if ($media !== 'available' || ($thumb !== null && $thumb !== 'available')) {
            $job['findings']++;
            if (count($job['issues']) < FOURCMS_FILE_AUDIT_REPORT_LIMIT) {
                $job['issues'][$id] = [$media, $thumb, fourcmsFileAuditIdentity($row)];
            }
        }
    }
    return $job;
}

function fourcmsFileAuditReportRoute(string $route, array $job, int $page): string
{
    $scope = $job['done'] ? '?action=final&page=' . $page . '&' : '?';
    return $route . $scope . 'report=' . rawurlencode($job['cursor']);
}

header('Cache-Control: no-store');
$route = 'plugins/files_check.php';
$url = $site_sess->url(ROOT_PATH . 'admin/' . $route, '&');
$stateKey = 'fourcms_file_audit';
$owner = (int) $user_info['user_id'];
$job = $site_sess->get_session_var($stateKey);
if (($job['owner'] ?? null) !== $owner) {
    $job = null;
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$values = $job ?? ['category' => 0, 'size' => 50, 'start' => 0, 'branch' => true, 'thumbs' => true, 'remote' => false, 'auto' => false];
$error = null;
$page = fourcmsFileAuditNumber($_GET['page'] ?? '1', 1, 4294967295) ?? 1;
$reading = in_array($method, ['GET', 'HEAD'], true);
$returnImage = $reading ? fourcmsFileAuditNumber($_GET['return_image'] ?? null, 1, 4294967295) : null;

try {
    [$categories] = fourcmsImagesCategories();
} catch (RuntimeException) {
    $categories = [];
    http_response_code(503);
    $error = 'unavailable';
}

if (isset($_GET['report']) && ($reading || $action === 'removeimage')
    && ($job === null || $_GET['report'] !== $job['cursor'])) {
    http_response_code(409);
    $error = 'stale_report';
    $job = null;
} elseif ($error === null && $method === 'POST') {
    if (!is_string($_POST[$csrf_protection_name] ?? null)) {
        http_response_code(403);
        $error = 'session';
    } elseif (!in_array($action, ['checkimages', 'removeimage'], true)) {
        http_response_code($action === 'deleteimage' ? 405 : 400);
        $error = 'review';
    } else {
        if (!$csrf_protection_enable || !$csrf_protection_backend) {
            csrf_check();
        }
        if ($action === 'removeimage') {
            $selected = $_POST['images'] ?? null;
            $ids = is_array($selected) && count($selected) <= 25
                ? array_unique(array_map(static fn ($id) => fourcmsFileAuditNumber($id, 1, 4294967295), $selected), SORT_REGULAR) : [];
            $known = $job !== null && $job['done'] && ($_POST['report'] ?? '') === $job['cursor']
                ? array_slice($job['issues'], ($page - 1) * 25, 25, true) : [];
            if ($ids !== [] && !in_array(null, $ids, true) && array_diff($ids, array_keys($known)) === []) {
                try {
                    $eligible = [];
                    foreach (fourcmsFileAuditRecords($ids) as $row) {
                        $id = (int) $row['image_id'];
                        if (fourcmsFileAuditCurrent($row, $known[$id])['reviewable']) {
                            $eligible[] = $id;
                        }
                    }
                    if (count($eligible) === count($ids)) {
                        $source = fourcmsImagesRememberSource(fourcmsFileAuditReportRoute($route, $job, $page));
                        $ticket = bin2hex(random_bytes(16));
                        $site_sess->set_session_var('fourcms_file_audit_removal', [
                            'ticket' => $ticket, 'source' => $source, 'owner' => $owner, 'expires' => time() + 1800,
                            'findings' => array_intersect_key($known, array_fill_keys($eligible, true)),
                        ]);
                        $query = http_build_query(['action' => 'removeimage', 'deleteimages' => $eligible,
                            'source' => $source, 'audit' => $ticket], '', '&', PHP_QUERY_RFC3986);
                        header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/images.php?' . $query, '&'), true, 303);
                        exit;
                    }
                    http_response_code(409);
                    $error = 'changed_selection';
                } catch (RuntimeException) {
                    http_response_code(503);
                    $error = 'unavailable';
                }
            } else {
                http_response_code(422);
                $error = 'select';
            }
        } else {
            if (isset($_POST['cursor'])) {
                if ($job === null || $job['done'] || $_POST['cursor'] !== $job['cursor']) {
                    http_response_code(409);
                    $error = 'stale';
                }
            } else {
                $remote = ($_POST['remote'] ?? '') === '1';
                $values = [
                    'category' => fourcmsFileAuditNumber($_POST['cat'] ?? null, 0, 4294967295),
                    'size' => fourcmsFileAuditNumber($_POST['imchksize'] ?? null, 1, 100),
                    'start' => fourcmsFileAuditNumber($_POST['start'] ?? '0', 0, 4294967295),
                    'branch' => ($_POST['subcat'] ?? '') === '1', 'thumbs' => ($_POST['thumbs'] ?? '') === '1',
                    'remote' => $remote, 'auto' => ($_POST['autoredirect'] ?? '') === '1',
                ];
                if (in_array(null, $values, true) || ($values['category'] !== 0 && !isset($categories[$values['category']]))) {
                    http_response_code(422);
                    $error = 'invalid';
                } elseif ($remote) {
                    $values['size'] = min($values['size'], 10);
                }
            }
            if ($error === null) {
                try {
                    if (!isset($_POST['cursor'])) {
                        $job = $values + ['owner' => $owner, 'last' => max(0, $values['start'] - 1), 'count' => 0, 'findings' => 0, 'issues' => [], 'rows' => [],
                            'upper' => (int) fourcmsImagesQuery('SELECT MAX(image_id) FROM ' . IMAGES_TABLE)->fetch_row()[0]];
                    }
                    if (($_POST['pause_auto'] ?? '') === '1' && isset($_POST['cursor'])) {
                        $job['auto'] = false;
                    } else {
                        $job = fourcmsFileAuditBatch($job);
                        $job['cursor'] = bin2hex(random_bytes(16));
                    }
                    $site_sess->set_session_var($stateKey, $job);
                    $destination = fourcmsFileAuditReportRoute($route, $job, 1) . '#audit-results';
                    header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/' . $destination, '&'), true, 303);
                    exit;
                } catch (InvalidArgumentException) {
                    http_response_code(422);
                    $error = 'invalid';
                } catch (RuntimeException) {
                    http_response_code(503);
                    $error = 'unavailable';
                }
            }
        }
    }
} elseif (!in_array($method, ['GET', 'HEAD'], true) || in_array($action, ['checkimages', 'removeimage', 'deleteimage'], true)) {
    http_response_code(405);
    header('Allow: ' . ($action === 'checkimages' || $action === 'removeimage' ? 'POST' : 'GET, HEAD, POST'));
    $error = 'review';
}

$rows = $job['rows'] ?? [];
$issues = $job['issues'] ?? [];
$lastPage = max(1, (int) ceil(count($issues) / 25));
$page = min($page, $lastPage);
if ($job !== null && $job['done']) {
    $rows = [];
    $ids = array_slice(array_keys($issues), ($page - 1) * 25, 25);
    if ($ids !== []) {
        try {
            foreach (fourcmsFileAuditRecords($ids) as $row) {
                $rows[] = $row + fourcmsFileAuditCurrent($row, $issues[(int) $row['image_id']]);
            }
        } catch (RuntimeException) {
            http_response_code(503);
            $error = 'unavailable';
        }
    }
} elseif ($returnImage !== null) {
    foreach ($rows as $offset => $snapshot) {
        if ((int) $snapshot['image_id'] === $returnImage) {
            unset($rows[$offset]);
            try {
                $current = fourcmsFileAuditRecords([$returnImage])->fetch_assoc();
                if (is_array($current)) {
                    $rows[$offset] = $current + fourcmsFileAuditCurrent($current, [
                        $snapshot['media_state'], $snapshot['thumb_state'], fourcmsFileAuditIdentity($snapshot),
                    ]);
                    ksort($rows);
                }
            } catch (RuntimeException) {
                http_response_code(503);
                $error = 'unavailable';
            }
            break;
        }
    }
}
$canReview = $job !== null && $job['done'] && array_filter($rows,
    static fn (array $row): bool => $row['reviewable']) !== [];
require ROOT_PATH . 'admin/fourcms-admin-file-audit-view.php';
