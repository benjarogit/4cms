<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-content-storage.php';

function fourcmsUploadThumbnailDefaults(array $config): array
{
    return [
        'dimension' => max(1, (int) (($config['auto_thumbnail_dimension'] ?? 0) ?: 100)),
        'resize_type' => (int) (($config['auto_thumbnail_resize_type'] ?? 0) ?: 1),
        'quality' => min(100, max(1, (int) (($config['auto_thumbnail_quality'] ?? 0) ?: 100))),
    ];
}

function fourcmsUploadThumbnailType(string $name): ?int
{
    return match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
        'jpg', 'jpeg' => IMAGETYPE_JPEG,
        'gif' => IMAGETYPE_GIF,
        'png' => IMAGETYPE_PNG,
        default => null,
    };
}

function fourcmsCreateUploadThumbnail(string $source, string $destination, array $config): bool
{
    global $convert_options;
    $type = fourcmsUploadThumbnailType($source);
    $info = $type === null ? false : @getimagesize($source);
    if ($info === false || $info[2] !== $type || $info[0] < 1 || $info[1] < 1) {
        return false;
    }

    require_once ROOT_PATH . 'includes/image_utils.php';
    $convert_options = init_convert_options();
    if ($convert_options['convert_error']) {
        return false;
    }
    // The legacy external converters interpolate paths into command strings.
    if ($convert_options['convert_tool'] !== 'gd' && (
        !preg_match('~\A[0-9a-z_./-]+\z~i', $source) || !preg_match('~\A[0-9a-z_./-]+\z~i', $destination))) {
        return false;
    }

    $options = fourcmsUploadThumbnailDefaults($config);
    $target = get_width_height($options['dimension'], $info[0], $info[1], $options['resize_type']);
    $sourcePixels = $info[0] * $info[1];
    $targetPixels = $target['width'] * $target['height'];
    $memory = ini_parse_quantity((string) ini_get('memory_limit'));
    if ($sourcePixels > 64_000_000 || $targetPixels < 1 || $targetPixels > 16_000_000
        || ($memory > 0 && ($sourcePixels + $targetPixels) * 8 > $memory - memory_get_usage(true))) {
        return false;
    }
    return @create_thumbnail($source, $destination, $options['quality'], $options['dimension'], $options['resize_type']);
}

function fourcmsReviewLocalName(string $name): bool
{
    return preg_match('/\A[^.\/\\\\\x00-\x1f\x7f][^\/\\\\\x00-\x1f\x7f]*\z/u', $name) === 1
        && preg_match('/\.(?:php[0-9]*|phtml|phar|pht|cgi|fcgi|pl|py|shtml|ssi|asp|aspx|jsp)(?:\.|\z)/i', $name) === 0;
}

function fourcmsReviewStat(string $root, string $name): ?array
{
    if (!fourcmsReviewLocalName($name) || !is_dir($root) || is_link($root)) {
        return null;
    }
    $file = $root . '/' . $name;
    clearstatcache(true, $file);
    if (is_link($file) || !is_file($file)) {
        return null;
    }
    $info = @stat($file);
    return $info === false ? null : array_intersect_key($info, array_flip(['dev', 'ino', 'size', 'mtime', 'ctime']));
}

function fourcmsLocalMediaIdentity(string $directory, string $name, bool $thumbnail = false, bool $classic = false, ?int $maxBytes = null): ?array
{
    static $mime = null;
    if ($mime === null) {
        $mime_type_match = [];
        require ROOT_PATH . 'includes/upload_definitions.php';
        $mime = $mime_type_match;
    }
    if (!fourcmsReviewLocalName($name) || (!$classic && !preg_match('/\A[\p{L}\p{N}_. -]+\z/u', $name))
        || !($thumbnail ? check_thumb_type($name) : check_media_type($name))) {
        return null;
    }
    $identity = fourcmsReviewStat($directory, $name);
    if ($identity === null || !is_readable($directory . '/' . $name)
        || ($maxBytes !== null && $identity['size'] > $maxBytes)) {
        return null;
    }
    $extension = get_file_extension($name);
    $format = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'gif' => IMAGETYPE_GIF, 'png' => IMAGETYPE_PNG];
    $path = $directory . '/' . $name;
    if (isset($format[$extension])) {
        $info = @getimagesize($path);
        if (($info[2] ?? null) !== $format[$extension]) {
            return null;
        }
    } elseif (!in_array((new finfo(FILEINFO_MIME_TYPE))->file($path), $mime[$extension] ?? [], true)) {
        return null;
    }
    if (!$classic) {
        $digest = false;
        if ($maxBytes === null) {
            $digest = @hash_file('sha256', $path);
        } elseif (($file = @fopen($path, 'rb')) !== false) {
            try {
                $context = hash_init('sha256');
                if (hash_update_stream($context, $file, $identity['size'] + 1) === $identity['size']) {
                    $digest = hash_final($context);
                }
            } finally {
                fclose($file);
            }
        }
        if (!is_string($digest)) {
            return null;
        }
    }
    if (fourcmsReviewStat($directory, $name) !== $identity) {
        return null;
    }
    return $classic ? $identity : $identity + ['sha256' => $digest];
}

function fourcmsImageEditClean(array $obsolete, int $category): bool
{
    $clean = true;
    foreach ($obsolete as $column => [$directory, $name, $expected]) {
        $match = $column . ' = ?';
        $params = [$category, $name];
        if (rtrim(MEDIA_PATH, '/') === rtrim(THUMB_PATH, '/')) {
            $match = 'image_media_file = ? OR image_thumb_file = ?';
            $params[] = $name;
        }
        try {
            if (fourcmsContentQuery('SELECT 1 FROM ' . IMAGES_TABLE . ' WHERE cat_id = ? AND (' . $match . ') LIMIT 1', $params)->fetch_row() !== null) {
                continue;
            }
            $base = $column === 'image_media_file' ? MEDIA_DIR : THUMB_DIR;
            $relative = '/' . trim($base, '/') . '/' . $category . '/' . $name;
            if (fourcmsImageEditReferencedPath($relative, $name)) {
                continue;
            }
            $path = $directory . '/' . $name;
            $current = fourcmsReviewStat($directory, $name);
            if (($current !== null && ($current !== $expected || !@unlink($path)))
                || ($current === null && (file_exists($path) || is_link($path)))) {
                $clean = false;
            }
        } catch (RuntimeException) {
            $clean = false;
        }
    }
    return $clean;
}

function fourcmsImageEditReferencedPath(string $relative, string $name): bool
{
    $columns = ['image_media_file', 'image_thumb_file', 'image_download_url'];
    foreach ([IMAGES_TABLE, IMAGES_TEMP_TABLE] as $table) {
        $conditions = $parameters = [];
        foreach ($columns as $column) {
            $path = "SUBSTRING_INDEX(SUBSTRING_INDEX($column, '?', 1), '#', 1)";
            $conditions[] = "RIGHT($path, CHAR_LENGTH(?)) = ? OR (LOCATE('/', $path) > 0 AND LOCATE('%', $path) > 0)"
                . " OR (LOCATE('/', $column) > 0 AND LOCATE('&', $column) > 0)";
            array_push($parameters, '/' . $name, '/' . $name);
        }
        $candidates = fourcmsContentQuery('SELECT ' . implode(',', $columns) . ' FROM ' . $table . ' WHERE '
            . implode(' OR ', $conditions), $parameters);
        while ($row = $candidates->fetch_assoc()) {
            foreach ($row as $value) {
                if (!is_string($value) || $value === '') {
                    continue;
                }
                // Legacy records may contain links encoded for HTML attributes.
                foreach (array_unique([$value, html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')]) as $reference) {
                    $path = parse_url($reference, PHP_URL_PATH);
                    if (!is_string($path) || !str_contains($path, '/')) {
                        continue;
                    }
                    $segments = [];
                    foreach (explode('/', rawurldecode($path)) as $segment) {
                        if ($segment === '..') {
                            array_pop($segments);
                        } elseif ($segment !== '' && $segment !== '.') {
                            $segments[] = $segment;
                        }
                    }
                    // Installed URL prefixes can vary, so compare the managed path suffix.
                    if (str_ends_with('/' . implode('/', $segments), $relative)) {
                        return true;
                    }
                }
            }
        }
    }
    return false;
}

function fourcmsImageEditIndex(int $id, array $row, bool $managedWrite = false): bool
{
    global $site_db, $search_match_fields, $search_index_types;
    require_once ROOT_PATH . 'includes/search_utils.php';
    require_once ROOT_PATH . 'includes/fourcms-tags.php';
    $driver = new mysqli_driver();
    $report = $driver->report_mode;
    $transaction = false;
    try {
        $driver->report_mode = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
        // A caller that owns a transaction or table locks controls its own write scope.
        if (!$managedWrite && fourcmsTagsAvailable()) {
            $site_db->connection->begin_transaction();
            $transaction = true;
            // A global rename and a delayed upload/edit index update must index the same committed row.
            $row = fourcmsTagsQuery('SELECT * FROM ' . IMAGES_TABLE . ' WHERE image_id = ? FOR UPDATE', [$id])->fetch_assoc();
            fourcmsTagsQuery('DELETE FROM ' . WORDMATCH_TABLE . ' WHERE image_id = ?', [$id]);
        } else {
            remove_searchwords((string) $id);
        }
        if ($row !== null) {
            add_searchwords($id, array_intersect_key($row, $search_match_fields));
        }
        if ($transaction) {
            $site_db->connection->commit();
        }
        return true;
    } catch (RuntimeException) {
        if ($transaction) {
            $site_db->connection->rollback();
        }
        return false;
    } finally {
        $driver->report_mode = $report;
    }
}
