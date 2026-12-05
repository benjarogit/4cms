<?php

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Vary: Accept');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$nozip = 1;
define('ROOT_PATH', './');
define('GET_CACHES', 1);
define('FOURCMS_PERMISSIONS_ONLY', true);
define('FOURCMS_PASSIVE_SESSION', true);
require ROOT_PATH . 'global.php';
require ROOT_PATH . 'includes/sessions.php';
session_write_close();
require ROOT_PATH . 'includes/fourcms-gallery-webp.php';

// The upstream session bootstrap can replace cache headers.
header('Cache-Control: private, no-store');

function fourcmsThumbnailUnavailable(): never
{
    http_response_code(404);
    exit;
}

$id = filter_var($_GET[URL_IMAGE_ID] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $config['template_dir'] !== 'default_960px') {
    fourcmsThumbnailUnavailable();
}

$user_access = get_permission();
$row = $site_db->connection->execute_query(
    'SELECT cat_id, image_thumb_file FROM ' . IMAGES_TABLE . ' WHERE image_id = ? AND image_active = 1',
    [$id]
)->fetch_assoc();
$category = (int) ($row['cat_id'] ?? 0);
if ($category < 1 || !check_permission('auth_viewcat', $category) || !check_permission('auth_viewimage', $category)) {
    fourcmsThumbnailUnavailable();
}
$source = fourcmsWebpSource($category, (string) $row['image_thumb_file']);
if ($source === null) {
    fourcmsThumbnailUnavailable();
}
[$path, $type] = $source;
$bytes = @file_get_contents($path, false, null, 0, FOURCMS_WEBP_MAX_SOURCE + 1);
if ($bytes === false || strlen($bytes) > FOURCMS_WEBP_MAX_SOURCE) {
    fourcmsThumbnailUnavailable();
}
$size = @getimagesizefromstring($bytes);
if ($size === false || $size[2] !== $type) {
    fourcmsThumbnailUnavailable();
}

$mime = $size['mime'];
if ($size[0] * $size[1] <= 4_000_000 && fourcmsWebpSupported()
    && preg_match('~(?:^|,)\s*image/webp\s*(?:;q=(?:1(?:\.0+)?|0\.\d*[1-9]\d*))?\s*(?:,|$)~i', $_SERVER['HTTP_ACCEPT'] ?? '')) {
    $preview = fourcmsWebpCached($bytes, $type, $id, $cache_path);
    if ($preview !== null) {
        $bytes = $preview;
        $mime = 'image/webp';
    }
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . strlen($bytes));
if ($method === 'GET') {
    echo $bytes;
}
