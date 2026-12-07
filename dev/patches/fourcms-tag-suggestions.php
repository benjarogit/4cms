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

    // The public route reaches this endpoint after global.php added legacy SQL
    // escaping to $_GET, so a typed quote or backslash never matched. Re-read the
    // raw query string there; the ACP route snapshots its input before bootstrap.
    if (!$admin && is_string($_SERVER['QUERY_STRING'] ?? null)) {
        parse_str($_SERVER['QUERY_STRING'], $raw);
        if (is_array($raw)) {
            $input = $raw;
        }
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
        ['tags' => $tags, 'images' => $assignments] = fourcmsTagTables();
    } catch (RuntimeException) {
        http_response_code(503);
        echo '[]';
        exit;
    }
    $name = 'CAST(LOWER(t.name) AS BINARY)';
    $pattern = strtr($prefix, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    // A word inside a longer tag name must be reachable too: "Komposition" should
    // find "Geometrische Komposition mit ...". The lookbehind keeps "position"
    // from matching inside a word.
    $wordPattern = '(?i)(^|[^\\p{L}\\p{M}\\p{N}_])' . preg_quote($prefix, '/');
    $mainId = fourcmsTagEffectiveId('entry');
    // Match once per main tag and join the result. The previous correlated
    // EXISTS scanned the whole tag table for every row (O(n^2) with synonyms).
    $exclude = $input['exclude'] ?? [];
    $exclude = is_array($exclude) ? array_filter(array_slice($exclude, 0, 64), static fn (mixed $tag): bool =>
        is_string($tag) && strlen($tag) <= 2048 && preg_match('/\A[^,\r\n\x00]+\z/u', $tag)) : [];
    $excludeSql = '';
    $excludeArgs = [];
    foreach ($exclude as $tag) {
        $excludeSql .= ' AND BINARY t.name <> CAST(? AS BINARY)';
        $excludeArgs[] = $tag;
    }

    $visibilitySql = '';
    if (!$admin) {
        $categories = array_intersect(
            explode(',', (string) get_auth_cat_sql('auth_viewcat', 'IN')),
            explode(',', (string) get_auth_cat_sql('auth_viewimage', 'IN')),
        );
        $visible = implode(',', array_map('intval', $categories)) ?: '0';
        $visibilitySql = ' AND EXISTS (SELECT 1 FROM ' . $assignments . ' a JOIN ' . IMAGES_TABLE . ' i ON i.image_id = a.image_id'
            . ' JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id'
            . " JOIN $tags entry ON entry.id = a.tag_id WHERE $mainId = t.id"
            . ' AND i.image_active = 1 AND i.cat_id IN (' . $visible . '))';
    }

    $select = static function (string $matchSql, array $matchArgs) use ($tags, $mainId, $excludeSql, $excludeArgs,
        $visibilitySql, $name): array {
        // Visibility, exclusions and the deterministic order apply before the
        // group limit, so hidden or poorly ranked candidates cannot crowd out
        // visible ones. Each alias resolves to its main tag and is counted once.
        $matchArgs = array_merge($matchArgs, $excludeArgs);
        $sql = "SELECT DISTINCT t.name FROM $tags t JOIN $tags entry ON $mainId = t.id"
            . " WHERE ($matchSql) $excludeSql $visibilitySql ORDER BY $name, t.name LIMIT 5";
        return array_column(fourcmsTagsQuery($sql, $matchArgs)->fetch_all(MYSQLI_NUM), 0);
    };

    try {
        if ($phrase) {
            $names = $select("CAST(LOWER(entry.name) AS BINARY) LIKE CAST(LOWER(?) AS BINARY) ESCAPE '='"
                . " OR LOWER(entry.name) REGEXP ?", [$pattern, $wordPattern]);
        } else {
            $prefixHits = $select("CAST(LOWER(entry.name) AS BINARY) LIKE CAST(LOWER(?) AS BINARY) ESCAPE '='", [$pattern]);
            $wordHits = $select("LOWER(entry.name) REGEXP ? AND NOT (CAST(LOWER(entry.name) AS BINARY)"
                . " LIKE CAST(LOWER(?) AS BINARY) ESCAPE '=')", [$wordPattern, $pattern]);
            // Three prefix matches and two inner matches are visible; duplicates
            // from synonyms are removed before the five slots are filled.
            $visible = array_slice(array_merge(array_slice($prefixHits, 0, 3), array_slice($wordHits, 0, 2)), 0, 5);
            $visible = array_values(array_unique($visible));
            if (count($visible) < 5) {
                $visible = array_slice(array_values(array_unique(array_merge($visible, $prefixHits, $wordHits))), 0, 5);
            }
            $names = $visible;
        }
        echo json_encode(array_slice($names, 0, 5), JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (RuntimeException) {
        http_response_code(503);
        echo '[]';
    }
    exit;
}
