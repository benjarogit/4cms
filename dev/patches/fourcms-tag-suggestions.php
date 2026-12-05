<?php

if (!defined('ROOT_PATH') || !defined('IMAGES_TABLE')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-tags.php';

function fourcmsTagSuggestionsRespond(bool $admin, array $input): never
{
    global $user_info;

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');

    if ($admin && (!defined('IN_CP') || (int) ($user_info['user_level'] ?? 0) !== ADMIN)) {
        http_response_code(403);
        echo '[]';
        exit;
    }
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        echo '[]';
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
        exit;
    }

    $prefix = $input['q'] ?? '';
    $prefix = is_string($prefix) && strlen($prefix) <= 1024
        ? preg_replace('/(*UCP)\A[[:space:]]+|[[:space:]]+\z/u', '', $prefix) : null;
    if ($prefix === null || !preg_match('/\A[^,\r\n\x00]{2,256}\z/u', $prefix)) {
        echo '[]';
        exit;
    }

    try {
        // Earlier development instances can load the editor before the optional schema exists.
        if (!fourcmsTagsAvailable()) {
            echo '[]';
            exit;
        }
        ['tags' => $tags, 'images' => $assignments, 'pending' => $pending] = fourcmsTagTables();
    } catch (RuntimeException) {
        http_response_code(503);
        echo '[]';
        exit;
    }
    $name = 'CAST(LOWER(t.name) AS BINARY)';
    $sql = "SELECT t.name FROM $tags t WHERE $name LIKE CAST(LOWER(?) AS BINARY) ESCAPE '='";
    $arguments = [strtr($prefix, ['=' => '==', '%' => '=%', '_' => '=_']) . '%'];

    $exclude = $input['exclude'] ?? [];
    $exclude = is_array($exclude) ? array_filter(array_slice($exclude, 0, 64), static fn (mixed $tag): bool =>
        is_string($tag) && strlen($tag) <= 2048 && preg_match('/\A[^,\r\n\x00]+\z/u', $tag)) : [];
    foreach ($exclude as $tag) {
        $sql .= ' AND BINARY t.name <> CAST(? AS BINARY)';
        $arguments[] = $tag;
    }

    if ($admin) {
        $sql .= " AND (EXISTS (SELECT 1 FROM $assignments a WHERE a.tag_id = t.id)"
            . " OR EXISTS (SELECT 1 FROM $pending p WHERE p.tag_id = t.id))";
    } else {
        $categories = array_intersect(
            explode(',', (string) get_auth_cat_sql('auth_viewcat', 'IN')),
            explode(',', (string) get_auth_cat_sql('auth_viewimage', 'IN')),
        );
        $visible = implode(',', array_map('intval', $categories)) ?: '0';
        $sql .= ' AND EXISTS (SELECT 1 FROM ' . $assignments . ' a JOIN ' . IMAGES_TABLE . ' i ON i.image_id = a.image_id'
            . ' JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id'
            . ' WHERE a.tag_id = t.id AND i.image_active = 1 AND i.cat_id IN (' . $visible . '))';
    }

    try {
        $result = fourcmsTagsQuery($sql . " ORDER BY $name, t.name, t.id LIMIT 5", $arguments);
        echo json_encode(array_column($result->fetch_all(MYSQLI_NUM), 0), JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (RuntimeException) {
        http_response_code(503);
        echo '[]';
    }
    exit;
}
