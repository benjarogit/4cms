<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-content-storage.php';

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

function fourcmsImageEditIndex(int $id, array $row): bool
{
    global $search_match_fields;
    require_once ROOT_PATH . 'includes/search_utils.php';
    $driver = new mysqli_driver();
    $report = $driver->report_mode;
    try {
        $driver->report_mode = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
        remove_searchwords((string) $id);
        add_searchwords($id, array_intersect_key($row, $search_match_fields));
        return true;
    } catch (mysqli_sql_exception) {
        return false;
    } finally {
        $driver->report_mode = $report;
    }
}
