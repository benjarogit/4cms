<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsImagesHref(string $route): string
{
    global $site_sess;
    return fourcmsAdminEscape($site_sess->url($route, '&'));
}

function fourcmsImagesGalleryDestination(array $row, bool $hasCategory): array
{
    global $config;
    $labels = match ($config['language_dir'] ?? '') {
        'deutsch' => ['Veröffentlicht', 'Ausgeblendet', 'Galerieseite nicht verfügbar'],
        'spanish' => ['Publicada', 'Oculta', 'Página de galería no disponible'],
        default => ['Published', 'Hidden', 'Gallery page unavailable'],
    };
    if ((int) $row['image_active'] !== 1) {
        return [$labels[1], null];
    }
    $category = (int) $row['cat_id'];
    if (!$hasCategory || !check_permission('auth_viewcat', $category) || !check_permission('auth_viewimage', $category)) {
        return [$labels[2], null];
    }
    return [$labels[0], '../details.php?' . URL_IMAGE_ID . '=' . (int) $row['image_id']];
}

function fourcmsImagesRoute(array $filters, int $page): string
{
    $values = array_filter($filters, static fn (string $value): bool => $value !== '');
    return 'images.php?' . http_build_query(['action' => 'findimages'] + $values + ['page' => $page], '', '&', PHP_QUERY_RFC3986);
}

function fourcmsImagesRememberSource(string $route): string
{
    global $site_sess;
    $sources = $site_sess->get_session_var('fourcms_image_list_sources');
    $sources = is_array($sources) ? $sources : [];
    $existing = array_search($route, $sources, true);
    if (is_string($existing)) {
        return $existing;
    }
    $source = bin2hex(random_bytes(16));
    $sources[$source] = $route;
    $site_sess->set_session_var('fourcms_image_list_sources', array_slice($sources, -12, null, true));
    return $source;
}

function fourcmsImageCreateReceiptRoute(string $receipt): string
{
    return 'images.php?action=addimages&batch_receipt=' . $receipt;
}

function fourcmsImagesBatchReceipt(string $source): ?array
{
    global $site_sess, $user_info;
    $batches = $site_sess->get_session_var('fourcms_image_create');
    $batch = is_array($batches) ? ($batches[$source] ?? []) : [];
    return isset($batch['receipt']) && $batch['expires'] >= time() && $batch['owner'] === (int) $user_info['user_id']
        ? $batch['receipt'] : null;
}

function fourcmsImagesSource(mixed $source): ?string
{
    global $site_sess;
    $sources = $site_sess->get_session_var('fourcms_image_list_sources');
    return is_string($source) && preg_match('/\A[a-f0-9]{32}\z/', $source) === 1
        && ((is_array($sources) && isset($sources[$source])) || fourcmsImagesBatchReceipt($source) !== null) ? $source : null;
}

function fourcmsImagesIsBatchRoute(string $route): bool
{
    return str_starts_with($route, 'images.php?action=addimages&batch_receipt=');
}

function fourcmsImagesIsAuditRoute(string $route): bool
{
    return str_starts_with($route, 'plugins/files_check.php?') || $route === 'plugins/files_check.php';
}

function fourcmsImagesAuditBackLabel(): string
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => 'Zurück zur Dateiprüfung',
        'es' => 'Volver a la comprobación de archivos',
        default => 'Back to the file check',
    };
}

function fourcmsImagesBack(?string $source, ?int $imageId = null): string
{
    global $site_sess;
    if ($source !== null) {
        $receipt = fourcmsImagesBatchReceipt($source);
        if ($receipt !== null) {
            return fourcmsImageCreateReceiptRoute($source) . ($receipt[0] !== [] ? '#image-create-entry-1' : '#image-create-results');
        }
    }
    $sources = $site_sess->get_session_var('fourcms_image_list_sources');
    $route = $sources[$source ?? ''] ?? null;
    if ($route === null) {
        return 'images.php?action=modifyimages';
    }
    if (fourcmsImagesIsAuditRoute($route)) {
        if (!preg_match('/[?&]report=/', $route)) {
            $route .= (str_contains($route, '?') ? '&' : '?') . 'report=0';
        }
        if ($imageId === null) {
            return $route . '#audit-results';
        }
        return $route . (str_contains($route, '?') ? '&' : '?') . 'return_image=' . $imageId . '#audit-return';
    }
    return $imageId === null ? $route : $route . '&return_image=' . $imageId . '#image-search-return';
}

function fourcmsImagesActionRoute(string $action, ?string $source, ?int $imageId = null): string
{
    $query = ['action' => $action];
    if ($imageId !== null) {
        $query['image_id'] = $imageId;
    }
    if ($source !== null) {
        $query['source'] = $source;
    }
    return 'images.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function fourcmsImagesToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

function fourcmsImagesQuery(string $sql, array $parameters = []): mysqli_result
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $parameters);
    if (!$result instanceof mysqli_result) {
        throw new RuntimeException('Image search query failed.');
    }
    return $result;
}

function fourcmsImagesDateOffset(): int
{
    return defined('TIME_OFFSET') ? (int) (3600 * TIME_OFFSET) : 0;
}

function fourcmsImagesDateZone(): string
{
    $zone = date_default_timezone_get();
    $offset = fourcmsImagesDateOffset();
    return $offset === 0 ? $zone : sprintf('%s (%+g h)', $zone, $offset / 3600);
}

function fourcmsImagesDate(string $value): ?int
{
    $format = 'Y-m-d H:i:s';
    if (strlen($value) === 10) {
        $value .= ' 00:00:00';
    }
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    if (!$date || $date->format($format) !== $value) {
        return null;
    }
    $timestamp = $date->getTimestamp() - fourcmsImagesDateOffset();
    return $timestamp >= 0 && $timestamp <= 4294967295 ? $timestamp : null;
}

function fourcmsImagesStoredFile(string $root, int $category, string $name): ?string
{
    if (!preg_match('~\A[^./\\\\\x00-\x1f\x7f][^/\\\\\x00-\x1f\x7f]*\z~u', $name)) {
        return null;
    }
    $root = rtrim($root, '/');
    $directory = $root . '/' . $category;
    $file = $directory . '/' . $name;
    return $category > 0 && !is_link($root) && !is_link($directory) && !is_link($file) && is_file($file)
        ? $file : null;
}

function fourcmsImagesPreview(int $category, string $name): ?string
{
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $types = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG,
        'gif' => IMAGETYPE_GIF, 'webp' => IMAGETYPE_WEBP];
    if (!isset($types[$extension])
        || preg_match('/\.(?:php[0-9]*|phtml|phar|pht|cgi|fcgi|pl|py|shtml|ssi|asp|aspx|jsp)\./i', $name)) {
        return null;
    }
    $path = fourcmsImagesStoredFile(THUMB_PATH, $category, $name);
    if ($path === null || !is_readable($path)) {
        return null;
    }
    // Missing or malformed thumbnail data has no preview. Never fetch a remote reference.
    $info = @getimagesize($path);
    return ($info[2] ?? null) === $types[$extension]
        ? ROOT_PATH . rtrim(THUMB_DIR, '/') . '/' . $category . '/' . rawurlencode($name) : null;
}

function fourcmsImagesCategories(?int $branchRoot = null): array
{
    $nodes = $names = [];
    $result = fourcmsImagesQuery('SELECT cat_id,cat_name,cat_parent_id FROM ' . CATEGORIES_TABLE);
    while ($row = $result->fetch_assoc()) {
        $id = (int) $row['cat_id'];
        $nodes[$id] = (int) $row['cat_parent_id'];
        $names[$id] = $row['cat_name'];
    }
    $paths = $branch = [];
    foreach ($names as $id => $name) {
        $parts = [$name];
        $seen = [$id => true];
        for ($parent = $nodes[$id]; isset($nodes[$parent]) && !isset($seen[$parent]); $parent = $nodes[$parent]) {
            $parts[] = $names[$parent];
            $seen[$parent] = true;
        }
        // The cycle-safe path already contains every ancestor, including the row itself.
        if ($branchRoot !== null && isset($seen[$branchRoot])) {
            $branch[] = $id;
        }
        $paths[$id] = implode(' / ', array_reverse($parts));
    }
    natcasesort($paths);
    return [$paths, $names, $branch];
}

function fourcmsImagesList(array $input): never
{
    global $lang, $user_table_fields, $site_sess;
    require_once ROOT_PATH . 'includes/fourcms-tags.php';
    $order = [
        'i.image_date' => $lang['field_date'], 'i.image_name' => $lang['field_image_name'],
        'i.image_media_file' => $lang['field_image_file'], 'i.image_thumb_file' => $lang['field_thumb_file'],
        'i.cat_id' => $lang['field_category'], 'i.image_downloads' => $lang['field_downloads'],
        'i.image_rating' => $lang['field_rating'], 'i.image_votes' => $lang['field_votes'], 'i.image_hits' => $lang['field_hits'],
    ];
    $fields = [
        'image_id' => 'field_image_id_contains', 'image_name' => 'field_image_name_contains',
        'image_description' => 'field_description_contains', 'image_keywords' => 'field_keywords_contains',
        'cat_id' => 'field_category', 'image_media_file' => 'field_image_file_contains',
        'image_thumb_file' => 'field_thumb_file_contains', 'dateafter' => 'field_date_after', 'datebefore' => 'field_date_before',
        'downloadsupper' => 'field_downloads_upper', 'downloadslower' => 'field_downloads_lower',
        'ratingupper' => 'field_rating_upper', 'ratinglower' => 'field_rating_lower',
        'votesupper' => 'field_votes_upper', 'voteslower' => 'field_votes_lower',
        'hitsupper' => 'field_hits_upper', 'hitslower' => 'field_hits_lower',
        'orderby' => 'order_by', 'direction' => 'sort_options', 'limitnumber' => 'results_per_page',
    ];
    $labels = ['fields' => array_map(static fn (string $key): string => $lang[$key], $fields), 'order' => $order];
    $errors = $filters = $where = $parameters = [];
    foreach ($fields as $key => $_) {
        $value = $input[$key] ?? '';
        if (!is_string($value) || strlen($value) > 255 || !preg_match('//u', $value) || str_contains($value, "\0")) {
            $errors[$key] = $lang['lostfield_error'];
            $value = '';
        }
        $filters[$key] = trim($value);
    }
    $filters['cat_id'] = $filters['cat_id'] !== '' ? $filters['cat_id'] : '0';
    foreach (['cat_id', 'image_id'] as $key) {
        if (preg_match('/\A[0-9]{1,10}\z/', $filters[$key])) {
            $filters[$key] = (string) (int) $filters[$key];
        }
    }
    $filters['orderby'] = isset($order[$filters['orderby']]) ? $filters['orderby'] : 'i.image_date';
    $filters['direction'] = $filters['direction'] === 'ASC' ? 'ASC' : 'DESC';
    $limit = preg_match('/\A[1-9][0-9]{0,8}\z/', $filters['limitnumber']) ? min((int) $filters['limitnumber'], 100) : 50;
    $filters['limitnumber'] = (string) $limit;
    $filters['include_children'] = ($input['include_children'] ?? '') === '1' ? '1' : '';
    $exactTag = $input['exact_tag_id'] ?? '';
    $filters['exact_tag_id'] = '';
    $tagName = null;
    if ($exactTag !== '') {
        $tagId = fourcmsTagId($exactTag);
        $tagName = $tagId !== null && fourcmsTagsAvailable() ? fourcmsTagNameById($tagId) : null;
        if ($tagName === null) {
            $errors['exact_tag_id'] = $lang['lostfield_error'];
        } else {
            $filters['exact_tag_id'] = (string) $tagId;
            $links = fourcmsTagTables()['images'];
            $where[] = "EXISTS (SELECT 1 FROM $links tag_link WHERE tag_link.image_id = i.image_id AND tag_link.tag_id = ?)";
            $parameters[] = $tagId;
        }
    }
    $overview = [];
    foreach (['tag_query', 'tag_sort', 'tag_direction', 'tag_page', 'tag_exact', 'tag_usage'] as $name) {
        $value = $input[$name] ?? null;
        if (is_string($value) && preg_match('/\A[^\x00]{0,255}\z/su', $value)) {
            $overview[$name] = $value;
        }
    }
    $filters += $overview;
    $labels['tag_name'] = $tagName;
    $filters['tag_status'] = $input['tag_status'] ?? '';
    if (!in_array($filters['tag_status'], ['', 'with', 'without'], true)) {
        $errors['tag_status'] = $lang['lostfield_error'];
        $filters['tag_status'] = '';
    }
    if ($filters['tag_status'] !== '') {
        if (fourcmsTagsAvailable()) {
            $links = fourcmsTagTables()['images'];
            $operator = $filters['tag_status'] === 'with' ? 'EXISTS' : 'NOT EXISTS';
            $where[] = "$operator (SELECT 1 FROM $links tag_link WHERE tag_link.image_id = i.image_id)";
        } else {
            $operator = $filters['tag_status'] === 'with' ? 'REGEXP' : 'NOT REGEXP';
            $where[] = "i.image_keywords $operator '[^,[:space:]]'";
        }
    }
    $categories = [0 => $lang['all_categories']];
    try {
        $root = $filters['include_children'] === '1' && $filters['cat_id'] !== '0' ? (int) $filters['cat_id'] : null;
        [$paths, , $branch] = fourcmsImagesCategories($root);
        $categories += $paths;
        if (!isset($categories[$filters['cat_id']])) {
            $errors['cat_id'] = $lang['lostfield_error'];
        } elseif ($filters['cat_id'] !== '0') {
            $ids = $root === null ? [(int) $filters['cat_id']] : $branch;
            $where[] = 'i.cat_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            array_push($parameters, ...$ids);
        }
        foreach (['image_id', 'image_name', 'image_description', 'image_keywords', 'image_media_file', 'image_thumb_file'] as $key) {
            $value = $filters[$key];
            if ($value === '') {
                continue;
            }
            if ($key === 'image_id' && !preg_match('/\A[0-9]{1,10}\z/', $value)) {
                $errors[$key] = $lang['lostfield_error'];
                continue;
            }
            $where[] = 'INSTR(LOWER(i.' . $key . '), LOWER(?)) > 0';
            $parameters[] = $value;
        }
        foreach (['dateafter' => '>', 'datebefore' => '<'] as $key => $operator) {
            if ($filters[$key] === '') {
                continue;
            }
            $date = fourcmsImagesDate($filters[$key]);
            if ($date === null) {
                $errors[$key] = $lang['lostfield_error'];
            } else {
                $where[] = 'i.image_date ' . $operator . ' ?';
                $parameters[] = $date;
            }
        }
        foreach (['downloads', 'rating', 'votes', 'hits'] as $field) {
            foreach (['upper' => '>', 'lower' => '<'] as $suffix => $operator) {
                $key = $field . $suffix;
                $value = $filters[$key];
                if ($value === '') {
                    continue;
                }
                $pattern = $field === 'rating' ? '/\A-?[0-9]{1,10}(?:\.[0-9]{1,8})?\z/' : '/\A-?[0-9]{1,10}\z/';
                if (!preg_match($pattern, $value)) {
                    $errors[$key] = $lang['lostfield_error'];
                } else {
                    $where[] = 'i.image_' . $field . ' ' . $operator . ' ?';
                    $parameters[] = $field === 'rating' ? (float) $value : (int) $value;
                }
            }
        }
        if ($errors !== []) {
            http_response_code(422);
            fourcmsImagesRender($filters, $labels, $categories, [], 0, 1, $errors);
        }
        $condition = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $from = ' FROM ' . IMAGES_TABLE . ' i';
        $total = (int) fourcmsImagesQuery('SELECT COUNT(*)' . $from . $condition, $parameters)->fetch_row()[0];
        $page = $input['page'] ?? '';
        $start = $input['limitstart'] ?? '';
        $page = is_string($page) && preg_match('/\A[1-9][0-9]{0,8}\z/', $page) ? (int) $page
            : (is_string($start) && preg_match('/\A[1-9][0-9]{0,8}\z/', $start) ? intdiv((int) $start - 1, $limit) + 1 : 1);
        $page = min($page, intdiv(max(0, $total - 1), $limit) + 1);

        $ownerField = $user_table_fields['user_name'] ?? '';
        $userKey = $user_table_fields['user_id'] ?? '';
        $owner = 'NULL';
        if ($ownerField !== '' && $userKey !== '') {
            $owner = 'u.`' . str_replace('`', '``', $ownerField) . '`';
            $from .= ' LEFT JOIN ' . USERS_TABLE . ' u ON u.`' . str_replace('`', '``', $userKey) . '` = i.user_id';
        }
        $tagCount = '';
        if (fourcmsTagsAvailable()) {
            $links = fourcmsTagTables()['images'];
            $tagCount = "(SELECT COUNT(*) FROM $links tag_link WHERE tag_link.image_id = i.image_id) AS tag_count,";
        }
        $rows = fourcmsImagesQuery('SELECT i.image_id,i.cat_id,i.user_id,i.image_name,i.image_date,i.image_active,'
            . 'i.image_rating,i.image_votes,i.image_media_file,i.image_thumb_file,i.image_keywords,'
            . $tagCount . $owner . ' AS owner_name' . $from . $condition
            . ' ORDER BY ' . $filters['orderby'] . ' ' . $filters['direction'] . ',i.image_id DESC LIMIT ? OFFSET ?',
            [...$parameters, $limit, ($page - 1) * $limit])->fetch_all(MYSQLI_ASSOC);
    } catch (RuntimeException) {
        http_response_code(503);
        fourcmsImagesRender($filters, $labels, $categories, [], 0, 1, ['general' => strip_tags($lang['general_error'])]);
    }
    foreach ($rows as &$row) {
        $category = (int) $row['cat_id'];
        $file = $row['image_media_file'];
        $row['category_name'] = $paths[$category] ?? null;
        $row['media_state'] = match (true) {
            is_remote($file) || is_local_file($file) => 'reference',
            fourcmsImagesStoredFile(MEDIA_PATH, $category, $file) !== null => 'available',
            default => 'missing',
        };
        $row['preview'] = fourcmsImagesPreview($category, $row['image_thumb_file']);
        if (isset($row['tag_count'])) {
            $row['tag_count'] = (int) $row['tag_count'];
        } else {
            $tags = array_map('fourcmsTagTrim', preg_split('/[,\r\n]/', $row['image_keywords']));
            $row['tag_count'] = count(array_unique(array_filter($tags, 'strlen')));
        }
    }
    unset($row);
    $route = fourcmsImagesRoute($filters, $page);
    $site_sess->set_session_var('back_url', $route);
    $source = $rows !== [] ? fourcmsImagesRememberSource($route) : null;
    $returnImage = $input['return_image'] ?? null;
    $returnImage = is_string($returnImage) && preg_match('/\A[1-9][0-9]{0,9}\z/', $returnImage)
        ? (int) $returnImage : null;
    fourcmsImagesRender($filters, $labels, $categories, $rows, $total, $page, source: $source, returnImage: $returnImage);
}
