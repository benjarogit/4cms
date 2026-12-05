<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsGalleryBrowseDestination(string $route, array $query): string
{
    $fields = match ($route) {
        'index.php' => [],
        'categories.php' => ['cat_id', 'page', 'from_album_size'],
        'details.php' => [
            'image_id', 'page', 'mode', 'from_home', 'from_spotlight',
            'from_album_category', 'from_album_size', 'from_album_image',
            'from_rank', 'from_rank_category', 'from_rank_image',
            'from_search_ref', 'from_search_page', 'from_search_size', 'from_search_image',
            'from_lightbox_page', 'from_lightbox_size', 'from_lightbox_image',
        ],
        'search.php' => [
            'show_result', 'page', 'edit_search', 'search_expired', 'search_tag', 'profile_author',
            'from_search_ref', 'from_search_size',
        ],
        'top.php' => ['rank', 'cat_id'],
        'lightbox.php' => ['page', 'from_lightbox_size'],
        default => null,
    };
    if ($fields === null) {
        return 'index.php';
    }

    $navigation = [];
    foreach ($fields as $field) {
        $value = $query[$field] ?? null;
        if (is_string($value) && preg_match('/\A[a-zA-Z0-9_-]{1,512}\z/', $value)) {
            $navigation[$field] = $value;
        }
    }
    $idRange = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
    $focusTargets = match ($route) {
        'index.php' => ['feature' => 'fourcms-spotlight-return'],
        'categories.php' => filter_var($navigation['cat_id'] ?? null, FILTER_VALIDATE_INT, $idRange) !== false
            ? ['return_image' => 'fourcms-album-return', 'return_album' => 'fourcms-subalbum-return'] : [],
        'search.php' => ['return_image' => 'fourcms-search-return'],
        'top.php' => ['return_image' => 'fourcms-ranking-return'],
        'lightbox.php' => ['return_image' => 'fourcms-lightbox-return'],
        default => [],
    };
    $fragment = '';
    foreach ($focusTargets as $field => $target) {
        $id = filter_var($query[$field] ?? null, FILTER_VALIDATE_INT, $idRange);
        if ($id !== false) {
            $navigation[$field] = $id;
            $fragment = '#' . $target;
        }
    }
    return $route . ($navigation === [] ? '' : '?' . http_build_query($navigation, '', '&', PHP_QUERY_RFC3986))
        . $fragment;
}

function fourcmsGalleryLoginDestination(mixed $destination): string
{
    if (!is_string($destination) || strlen($destination) > 2048) {
        return 'index.php';
    }
    $destination = html_entity_decode($destination, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $destination = explode('#', $destination, 2)[0];
    [$route, $query] = array_pad(explode('?', $destination, 2), 2, '');
    parse_str($query, $parameters);
    return fourcmsGalleryBrowseDestination($route, $parameters);
}

function fourcmsGalleryCurrentBrowseDestination(string $self, array $query, ?string $searchReference): string
{
    [$route, $current] = array_pad(explode('?', $self, 2), 2, '');
    parse_str(html_entity_decode($current, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $rendered);
    $query = $rendered + $query;
    if ($route === 'search.php' && $searchReference !== null) {
        $query['from_search_ref'] = $searchReference;
    }
    return fourcmsGalleryBrowseDestination($route, $query);
}

function fourcmsGalleryLoginLink(string $destination): string
{
    global $site_sess;
    $path = ROOT_PATH . 'login.php';
    if ($destination !== 'index.php') {
        $path .= '?url=' . rawurlencode($destination);
    }
    return htmlspecialchars($site_sess->url($path, '&'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsGalleryRegistrationFields(array $definitions, array $submitted): string
{
    global $site_db, $lang;
    if (!$definitions) {
        return '';
    }

    $columns = $site_db->get_table_fields(USERS_TABLE);
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '';
    foreach ($definitions as $name => $definition) {
        if (!isset($columns[$name]) || !preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $name)) {
            continue;
        }
        $label = $escape((string)$definition[0]);
        $value = isset($submitted[$name]) && is_string($submitted[$name]) ? stripslashes($submitted[$name]) : '';
        if ($definition[1] === 'radio') {
            $selected = $value === '' ? 1 : (int)$value;
            $html .= '<fieldset class="fourcms-account-choice"><legend>' . $label . '</legend>';
            foreach ([1 => 'yes', 0 => 'no'] as $option => $key) {
                $html .= '<label><input type="radio" name="' . $name . '" value="' . $option . '"'
                    . ($selected === $option ? ' checked' : '') . '> ' . $escape($lang[$key]) . '</label>';
            }
            $html .= '</fieldset>';
        } else {
            $html .= '<label>' . $label . '<input type="text" name="' . $name . '" value="' . $escape($value) . '"'
                . (!empty($definition[2]) ? ' required' : '') . '></label>';
        }
    }
    return $html;
}
