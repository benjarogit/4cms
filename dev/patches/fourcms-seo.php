<?php

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsSeoEnabled(): bool
{
    global $config;
    return ($config['seo_urls_enabled'] ?? '0') === '1';
}

function fourcmsSeoSlug(string $value, string $fallback): string
{
    $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = strtr($value, [
        'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Å' => 'Aa', 'à' => 'a', 'á' => 'a',
        'â' => 'a', 'ã' => 'a', 'å' => 'aa', 'Æ' => 'Ae', 'æ' => 'ae', 'Ç' => 'C', 'ç' => 'c',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'è' => 'e', 'é' => 'e', 'ê' => 'e',
        'ë' => 'e', 'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I', 'ì' => 'i', 'í' => 'i',
        'î' => 'i', 'ï' => 'i', 'Ñ' => 'N', 'ñ' => 'n', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O',
        'Õ' => 'O', 'Ø' => 'Oe', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'oe',
        'Œ' => 'Oe', 'œ' => 'oe', 'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'ù' => 'u', 'ú' => 'u',
        'û' => 'u', 'Ý' => 'Y', 'Ÿ' => 'Y', 'ý' => 'y', 'ÿ' => 'y',
    ]);
    $slug = strtolower($value);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = is_string($slug) ? trim($slug, '-') : '';
    $slug = substr($slug, 0, 80);
    $slug = rtrim($slug, '-');
    return $slug !== '' ? $slug : $fallback;
}

function fourcmsSeoBasePath(): string
{
    global $script_url;
    $base = parse_url((string) $script_url, PHP_URL_PATH);
    $base = is_string($base) ? '/' . trim($base, '/') : '/';
    return $base === '//' ? '/' : rtrim($base, '/') . '/';
}

function fourcmsSeoQuery(string $query): array
{
    $query = html_entity_decode(ltrim($query, '?&'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $values = [];
    parse_str($query, $values);
    unset($values['l']);
    return $values;
}

function fourcmsSeoBuild(string $route, array $query = []): string
{
    global $script_url;

    $segments = trim($route, '/');
    $url = rtrim((string) $script_url, '/') . '/' . $segments . '/';
    $query = array_filter($query, static fn(mixed $value): bool => $value !== null && $value !== '');
    if ($query !== []) {
        $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    return $url;
}

function fourcmsSeoMediaHref(int $id, string $title, string $query = ''): string
{
    if (!fourcmsSeoEnabled()) {
        return ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $id . ($query === '' ? '' : '&' . ltrim($query, '&'));
    }
    $values = fourcmsSeoQuery($query);
    unset($values[URL_IMAGE_ID], $values['image_id']);
    return fourcmsSeoBuild('media/' . $id . '-' . fourcmsSeoSlug($title, 'image'), $values);
}

function fourcmsSeoAlbumHref(int $id, string $name, string $query = ''): string
{
    if (!fourcmsSeoEnabled()) {
        return ROOT_PATH . 'categories.php?' . URL_CAT_ID . '=' . $id . ($query === '' ? '' : '&' . ltrim($query, '&'));
    }
    $values = fourcmsSeoQuery($query);
    unset($values[URL_CAT_ID], $values['cat_id']);
    return fourcmsSeoBuild('album/' . $id . '-' . fourcmsSeoSlug($name, 'album'), $values);
}

function fourcmsSeoUserHref(int $id, string $name, string $query = ''): string
{
    if (!fourcmsSeoEnabled()) {
        return ROOT_PATH . 'member.php?action=showprofile&' . URL_USER_ID . '=' . $id
            . ($query === '' ? '' : '&' . ltrim($query, '&'));
    }
    $values = fourcmsSeoQuery($query);
    unset($values['action'], $values[URL_USER_ID], $values['user_id']);
    return fourcmsSeoBuild('user/' . $id . '-' . fourcmsSeoSlug($name, 'member'), $values);
}

function fourcmsSeoNormalizeLink(string $url): string
{
    global $script_url, $cat_cache, $user_info;
    if (!fourcmsSeoEnabled()) {
        return $url;
    }
    $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $parts = parse_url($url);
    if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host'])
        || isset($parts['user']) || isset($parts['pass'])) {
        return $url;
    }
    $path = (string) ($parts['path'] ?? '');
    $relativePath = ltrim($path, './');
    if (str_starts_with($path, '../') || preg_match('~(?:\A|/)admin/~i', $relativePath)) {
        return $url;
    }
    $script = basename($path);
    $query = fourcmsSeoQuery((string) ($parts['query'] ?? ''));
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
    $idRange = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];

    if ($script === 'index.php' && $query === []) {
        return rtrim((string) $script_url, '/') . '/' . $fragment;
    }
    if ($script === 'categories.php') {
        $id = filter_var($query[URL_CAT_ID] ?? $query['cat_id'] ?? null, FILTER_VALIDATE_INT, $idRange);
        if ($id === false) {
            return rtrim((string) $script_url, '/') . '/' . $fragment;
        }
        $name = (string) ($cat_cache[$id]['cat_name'] ?? 'album');
        unset($query[URL_CAT_ID], $query['cat_id']);
        return fourcmsSeoBuild('album/' . $id . '-' . fourcmsSeoSlug($name, 'album'), $query) . $fragment;
    }
    if ($script === 'details.php') {
        $id = filter_var($query[URL_IMAGE_ID] ?? $query['image_id'] ?? null, FILTER_VALIDATE_INT, $idRange);
        if ($id === false) {
            return $url;
        }
        $name = (string) ($GLOBALS['fourcms_seo_media_names'][$id] ?? 'image');
        unset($query[URL_IMAGE_ID], $query['image_id']);
        return fourcmsSeoBuild('media/' . $id . '-' . fourcmsSeoSlug($name, 'image'), $query) . $fragment;
    }
    if ($script === 'member.php') {
        $action = $query['action'] ?? '';
        $id = filter_var($query[URL_USER_ID] ?? $query['user_id'] ?? null, FILTER_VALIDATE_INT, $idRange);
        if ($action === 'showprofile' && $id !== false) {
            $name = (string) ($GLOBALS['fourcms_seo_user_names'][$id]
                ?? (((int) ($user_info['user_id'] ?? 0) === $id) ? ($user_info['user_name'] ?? '') : 'member'));
            unset($query['action'], $query[URL_USER_ID], $query['user_id']);
            return fourcmsSeoBuild('user/' . $id . '-' . fourcmsSeoSlug($name, 'member'), $query) . $fragment;
        }
        $accountRoutes = [
            'editprofile' => 'account',
            'updateprofile' => 'account/profile/update',
            'updatepassword' => 'account/password/update',
            'lostpassword' => 'account/lost-password',
            'passwordreset' => 'account/password/reset',
            'sendpassword' => 'account/password/reset-request',
            'uploadform' => 'account/upload',
            'uploadimage' => 'account/upload/save',
            'uploadreceipt' => 'account/upload/receipt',
            'contributorreceipt' => 'account/submission/receipt',
            'editimage' => 'account/media/edit',
            'updateimage' => 'account/media/update',
            'removeimage' => 'account/media/remove',
            'deleteimage' => 'account/media/delete',
            'editcomment' => 'account/comments/edit',
            'updatecomment' => 'account/comments/update',
            'removecomment' => 'account/comments/remove',
            'deletecomment' => 'account/comments/delete',
            'mailform' => 'contact',
        ];
        if (isset($accountRoutes[$action])) {
            unset($query['action']);
            return fourcmsSeoBuild($accountRoutes[$action], $query) . $fragment;
        }
        return $url;
    }
    if ($script === 'download.php' || $script === 'thumbnail.php') {
        $id = filter_var($query[URL_IMAGE_ID] ?? $query['image_id'] ?? null, FILTER_VALIDATE_INT, $idRange);
        if ($id === false) {
            return $url;
        }
        unset($query[URL_IMAGE_ID], $query['image_id']);
        return fourcmsSeoBuild($script === 'download.php' ? 'download/' . $id : 'thumbnail/' . $id, $query) . $fragment;
    }

    $fixed = [
        'search.php' => 'search',
        'top.php' => 'top',
        'lightbox.php' => 'lightbox',
        'login.php' => 'login',
        'register.php' => 'register',
        'logout.php' => 'logout',
        'language.php' => 'language',
        'captcha.php' => 'captcha',
        'rss.php' => 'rss',
        'postcards.php' => 'postcards',
    ];
    if (!isset($fixed[$script])) {
        if ($script === 'pages.php' && is_string($query['slug'] ?? null) && fourcmsPageSlugValid($query['slug'])) {
            return rtrim((string) $script_url, '/') . '/' . rawurlencode($query['slug']) . '/' . $fragment;
        }
        return $url;
    }
    $route = $fixed[$script];
    if ($script === 'top.php' && in_array($query['rank'] ?? '', ['hits', 'rating', 'votes', 'downloads'], true)) {
        $route .= '/' . $query['rank'];
        unset($query['rank']);
    }
    if ($script === 'postcards.php') {
        $id = filter_var($query[URL_IMAGE_ID] ?? $query['image_id'] ?? null, FILTER_VALIDATE_INT, $idRange);
        if ($id !== false) {
            $name = (string) ($GLOBALS['fourcms_seo_media_names'][$id] ?? 'image');
            $route .= '/' . $id . '-' . fourcmsSeoSlug($name, 'image');
            unset($query[URL_IMAGE_ID], $query['image_id']);
        }
    }
    return fourcmsSeoBuild($route, $query) . $fragment;
}
