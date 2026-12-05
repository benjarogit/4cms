<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsGalleryBrowseDestination(string $route, array $query): string
{
    $fields = match ($route) {
        'categories.php' => ['cat_id', 'page', 'from_album_size', 'return_image'],
        'details.php' => [
            'image_id', 'page', 'mode', 'from_home', 'from_spotlight',
            'from_album_category', 'from_album_size', 'from_album_image',
            'from_rank', 'from_rank_category', 'from_rank_image',
            'from_search_ref', 'from_search_page', 'from_search_size', 'from_search_image',
            'from_lightbox_page', 'from_lightbox_size', 'from_lightbox_image',
        ],
        'search.php' => [
            'show_result', 'page', 'edit_search', 'search_expired', 'search_tag', 'profile_author',
            'from_search_ref', 'from_search_size', 'return_image',
        ],
        'top.php' => ['rank', 'cat_id', 'return_image'],
        'lightbox.php' => ['page', 'from_lightbox_size', 'return_image'],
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
    $fragment = '';
    if ($route === 'categories.php' && isset($query['return_album'])) {
        $albumIdRange = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
        $parentAlbum = filter_var($navigation['cat_id'] ?? null, FILTER_VALIDATE_INT, $albumIdRange);
        $returnAlbum = filter_var($query['return_album'], FILTER_VALIDATE_INT, $albumIdRange);
        if ($parentAlbum !== false && $returnAlbum !== false) {
            $navigation['return_album'] = $returnAlbum;
            $fragment = '#fourcms-subalbum-return';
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

function fourcmsGalleryLoginLink(string $self, array $query, ?string $searchReference): string
{
    global $site_sess;
    [$route, $current] = array_pad(explode('?', $self, 2), 2, '');
    parse_str(html_entity_decode($current, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $rendered);
    $query = $rendered + $query;
    if ($route === 'search.php' && $searchReference !== null) {
        $query['from_search_ref'] = $searchReference;
    }
    $destination = fourcmsGalleryBrowseDestination($route, $query);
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
