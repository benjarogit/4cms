<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-tags.php';

function fourcmsPublicSearchSuggestionsRespond(mixed $value): never
{
    global $site_sess;

    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($method === 'HEAD') {
        exit;
    }
    if ($method !== 'GET') {
        header('Allow: GET, HEAD');
        http_response_code(405);
        echo '[]';
        exit;
    }
    $prefix = is_string($value) && strlen($value) <= 320
        ? preg_replace('/(*UCP)\A[[:space:]]+|[[:space:]]+\z/u', '', $value)
        : null;
    if ($prefix === null || !preg_match('/\A[^\p{Cc}]{2,80}\z/u', $prefix)) {
        echo '[]';
        exit;
    }

    $categories = array_intersect(
        explode(',', (string) get_auth_cat_sql('auth_viewcat', 'IN')),
        explode(',', (string) get_auth_cat_sql('auth_viewimage', 'IN')),
    );
    $visible = implode(',', array_map('intval', $categories)) ?: '0';
    $pattern = strtr($prefix, ['=' => '==', '%' => '=%', '_' => '=_']) . '%';
    try {
        $rows = fourcmsTagsQuery(
            'SELECT i.image_id, i.image_name, i.image_thumb_file, i.cat_id, c.cat_name
             FROM ' . IMAGES_TABLE . ' i JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id
             WHERE i.image_active = 1 AND i.cat_id IN (' . $visible . ')
                 AND i.image_name LIKE ? ESCAPE \'=\'
             ORDER BY i.image_name, i.image_id LIMIT 5',
            [$pattern],
        );
        $results = [];
        while ($row = $rows->fetch_assoc()) {
            $id = (int) $row['image_id'];
            $GLOBALS['fourcms_seo_media_names'][$id] = (string) $row['image_name'];
            $file = $row['image_thumb_file'];
            // Only offer the stored thumbnail in its category directory.
            $directory = THUMB_PATH . '/' . (int) $row['cat_id'];
            $preview = $file !== '' && basename($file) === $file && check_thumb_type($file)
                && is_file($directory . '/' . $file) ? $directory . '/' . rawurlencode($file) : '';
            $results[] = [
                'title' => html_entity_decode(format_text($row['image_name'], 2), ENT_QUOTES, 'UTF-8'),
                'album' => html_entity_decode(format_text($row['cat_name'], 2), ENT_QUOTES, 'UTF-8'),
                'url' => $site_sess->url(ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $id, '&'),
                'preview' => $preview,
            ];
        }
        echo json_encode($results, JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (RuntimeException) {
        http_response_code(503);
        echo '[]';
    }
    exit;
}

function fourcmsPublicSearchFilter(array $criteria, string $tablePrefix = ''): ?string
{
    global $cat_parent_cache;

    $clauses = [];
    if (array_key_exists('tag_id', $criteria)) {
        $tagId = fourcmsTagId($criteria['tag_id']);
        if ($tagId === null || !fourcmsTagsAvailable()) {
            return null;
        }
        ['tags' => $tags, 'images' => $links] = fourcmsTagTables();
        $mainId = fourcmsTagEffectiveId('entry');
        $requestedId = fourcmsTagEffectiveId('requested');
        $outer = $tablePrefix !== '' ? $tablePrefix : IMAGES_TABLE . '.';
        $clauses[] = "EXISTS (SELECT 1 FROM $links tag_link JOIN $tags entry ON entry.id = tag_link.tag_id
            JOIN $tags requested ON requested.id = $tagId AND $requestedId = $mainId
            WHERE tag_link.image_id = {$outer}image_id)";
    } elseif (array_key_exists('tag', $criteria)) {
        $tag = fourcmsPublicSearchTag($criteria['tag']);
        if ($tag === null) {
            return null;
        }
        if (fourcmsTagsAvailable()) {
            $tagId = fourcmsTagIdByName($tag);
            return $tagId === null ? null : fourcmsPublicSearchFilter(['tag_id' => $tagId] + $criteria, $tablePrefix);
        }
        $column = $tablePrefix . 'image_keywords';
        $separated = "REPLACE(REPLACE($column, CHAR(13), ','), CHAR(10), ',')";
        $trimmed = "REGEXP_REPLACE(REGEXP_REPLACE($separated, '[[:space:]]*,[[:space:]]*', ','), '^[[:space:]]+|[[:space:]]+$', '')";
        $clauses[] = "FIND_IN_SET(UNHEX('" . bin2hex($tag) . "'), CAST($trimmed AS BINARY)) > 0";
    }
    if (isset($criteria['profile_author'])) {
        $author = (int) $criteria['profile_author'];
        if (fourcmsPublicSearchProfileName($author) === '') {
            return null;
        }
        $clauses[] = $tablePrefix . 'user_id = ' . $author;
    }
    foreach (['image_ids' => 'image_id', 'user_ids' => 'user_id'] as $key => $column) {
        if (array_key_exists($key, $criteria)) {
            if ($criteria[$key] === '') {
                return null;
            }
            $ids = implode(',', array_map('intval', explode(',', $criteria[$key])));
            $clauses[] = $tablePrefix . $column . ' IN (' . $ids . ')';
        }
    }

    if (!empty($criteria['search_new_images'])) {
        $clauses[] = $tablePrefix . 'image_date >= ' . fourcmsGalleryNewMediaCutoff();
    }

    if (!empty($criteria['search_cat'])) {
        $category = (int)$criteria['search_cat'];
        if (!check_permission('auth_viewcat', $category)) {
            return null;
        }
        $descendants = get_subcat_ids($category, $category, $cat_parent_cache);
        $categories = array_map('intval', $descendants[$category] ?? []);
        $categories[] = $category;
        $clauses[] = $tablePrefix . 'cat_id IN (' . implode(',', $categories) . ')';
    }

    if (!$clauses) {
        return null;
    }
    foreach (['auth_viewcat', 'auth_viewimage'] as $permission) {
        $denied = get_auth_cat_sql($permission, 'NOTIN');
        $clauses[] = $tablePrefix . 'cat_id NOT IN (' . $denied . ')';
    }
    return 'AND ' . implode(' AND ', $clauses);
}

function fourcmsPublicSearchTag(mixed $value): ?string
{
    if (!is_string($value) || $value === '' || strlen($value) > 2048
        || !preg_match('/\A[^,\r\n\x00]+\z/u', $value)) {
        return null;
    }
    $trimmed = preg_replace('/(*UCP)\A[[:space:]]+|[[:space:]]+\z/u', '', $value);
    return $trimmed !== '' ? $trimmed : null;
}

function fourcmsPublicSearchTagFromToken(mixed $token): ?string
{
    if (!is_string($token) || strlen($token) > 4096 || !preg_match('/\A(?:[a-f0-9]{2})+\z/', $token)) {
        return null;
    }
    return fourcmsPublicSearchTag(hex2bin($token));
}

function fourcmsPublicSearchTagIdFromToken(mixed $token): ?int
{
    return is_string($token) && preg_match('/\Aid-([1-9][0-9]{0,18})\z/', $token, $match)
        ? fourcmsTagId($match[1]) : null;
}

function fourcmsPublicSearchVisibleTagName(int $id): ?string
{
    if (!fourcmsTagsAvailable()) {
        return null;
    }
    ['tags' => $tags, 'images' => $links] = fourcmsTagTables();
    $categories = get_auth_cat_sql('auth_viewcat', 'NOTIN');
    $images = get_auth_cat_sql('auth_viewimage', 'NOTIN');
    $mainId = fourcmsTagEffectiveId('entry');
    $requestedId = fourcmsTagEffectiveId('requested');
    return fourcmsTagsQuery(
        "SELECT t.name FROM $tags requested JOIN $tags t ON t.id = $requestedId WHERE requested.id = ? AND EXISTS (
           SELECT 1 FROM $links l JOIN $tags entry ON entry.id = l.tag_id JOIN " . IMAGES_TABLE . " i ON i.image_id = l.image_id
           JOIN " . CATEGORIES_TABLE . " c ON c.cat_id = i.cat_id
           WHERE $mainId = t.id AND i.image_active = 1 AND i.cat_id NOT IN ($categories) AND i.cat_id NOT IN ($images)
         )",
        [$id],
    )->fetch_row()[0] ?? null;
}

function fourcmsPublicSearchTagLabel(array $values): ?string
{
    $id = fourcmsTagId($values['tag_id'] ?? null);
    $tag = $values['tag'] ?? null;
    if ($id === null && $tag !== null && fourcmsTagsAvailable()) {
        $id = fourcmsTagIdByName($tag);
    }
    return $id === null ? $tag : fourcmsPublicSearchVisibleTagName($id);
}

function fourcmsPublicSearchTagLinks(string $stored, int $imageId = 0): string
{
    global $config, $site_sess;

    $items = [];
    $linked = $imageId > 0 && fourcmsTagsAvailable();
    $tags = $linked ? fourcmsImageTags($imageId) : array_map(
        static fn(string $name): array => ['id' => null, 'name' => $name],
        preg_split('/[,\r\n]/', $stored),
    );
    foreach ($tags as ['id' => $id, 'name' => $value]) {
        $tag = $linked ? $value : fourcmsPublicSearchTag($value);
        $text = $tag ?? trim($value);
        $label = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        if ($label === '' || ($tag === null && preg_match('/(*UCP)\A[[:space:]]+\z/u', $value))) {
            continue;
        }
        if ($tag === null) {
            $item = '<li><span>' . $label . '</span></li>';
        } else {
            $token = $id === null ? bin2hex($tag) : 'id-' . $id;
            $url = $site_sess->url(ROOT_PATH . 'search.php?show_result=1&search_tag=' . $token, '&');
            $item = '<li><a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
                . $label . '</a></li>';
        }
        $items[$item] = preg_match('/\A.{1,48}\z/su', $text) === 1;
    }
    if ($items === []) {
        return '';
    }

    $list = static fn (array $tags): string => '<ul class="fourcms-detail-tag-list" role="list">' . implode('', $tags) . '</ul>';
    $visible = array_slice(array_keys(array_filter($items)), 0, 3);
    $additional = array_keys(array_diff_key($items, array_fill_keys($visible, true)));
    $markup = $visible === [] ? '' : $list($visible);
    if ($additional !== []) {
        $remaining = count($additional);
        [$more, $less, $all, $hide] = match ($config['language_dir']) {
            'deutsch' => [$remaining === 1 ? '+1 weiterer Tag' : "+$remaining weitere Tags", 'Weniger Tags',
                'Tags anzeigen', 'Tags ausblenden'],
            'spanish' => [$remaining === 1 ? '+1 etiqueta más' : "+$remaining etiquetas más", 'Menos etiquetas',
                'Mostrar etiquetas', 'Ocultar etiquetas'],
            default => [$remaining === 1 ? '+1 more tag' : "+$remaining more tags", 'Fewer tags', 'Show tags', 'Hide tags'],
        };
        if ($visible === []) {
            [$more, $less] = [$all, $hide];
        }
        $markup .= '<details class="fourcms-detail-tag-more"><summary><span class="fourcms-tags-more-label">' . $more
            . '</span><span class="fourcms-tags-less-label">' . $less . '</span></summary>'
            . $list($additional) . '</details>';
    }
    return strtr($markup, ['{' => '&#123;', '}' => '&#125;']);
}

function fourcmsPublicSearchProfileId(mixed $value): ?int
{
    if ($value === null) {
        return null;
    }
    return is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/', $value)
        ? (int) filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : 0;
}

function fourcmsPublicSearchProfileName(int $author): string
{
    static $names = [];
    if ($author <= 0) {
        return '';
    }
    if (!isset($names[$author])) {
        $profile = get_user_info($author);
        $names[$author] = (string) ($profile['user_name'] ?? '');
    }
    return $names[$author];
}

function fourcmsPublicSearchProfileScope(?int $author): ?array
{
    global $config, $site_sess;
    if ($author === null) {
        return null;
    }
    [$title, $back, $unavailable] = match ($config['language_dir']) {
        'deutsch' => ['Medien von %s', 'Zurück zum Profil', 'Dieses Profil ist nicht verfügbar.'],
        'spanish' => ['Archivos de %s', 'Volver al perfil', 'Este perfil no está disponible.'],
        default => ['Media by %s', 'Back to profile', 'This profile is unavailable.'],
    };
    $name = fourcmsPublicSearchProfileName($author);
    return [
        'title' => $name === '' ? $unavailable : htmlspecialchars(sprintf($title, $name), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'url' => $name === '' ? '' : htmlspecialchars(
            $site_sess->url(ROOT_PATH . 'member.php?action=showprofile&' . URL_USER_ID . '=' . $author, '&'),
            ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
        ),
        'back' => $back,
    ];
}

function fourcmsPublicSearchLabels(string $language): array
{
    return match ($language) {
        'deutsch' => ['Suchergebnisse', 'Suche bearbeiten', 'Suchergebnisseiten'],
        'spanish' => ['Resultados de búsqueda', 'Editar búsqueda', 'Páginas de resultados'],
        default => ['Search results', 'Edit search', 'Search result pages'],
    };
}

function fourcmsPublicSearchIsNew(array $values): bool
{
    return !empty($values['new']) && ($values['tag_id'] ?? $values['tag'] ?? null) === null && ($values['keywords'] ?? '') === ''
        && ($values['user'] ?? '') === '' && empty($values['category']) && ($values['profile_author'] ?? null) === null;
}

function fourcmsPublicSearchOrder(array $values, string $tablePrefix = ''): string
{
    global $config;

    return ($values['newest_order'] ?? fourcmsPublicSearchIsNew($values)) ? fourcmsGalleryNewestOrder($tablePrefix)
        : $config['image_order'] . ' ' . $config['image_sort'] . ', ' . $tablePrefix . 'image_id ' . $config['image_sort'];
}

function fourcmsPublicSearchReferenceMatches(mixed $reference): bool
{
    global $site_sess;

    $current = $site_sess->get_session_var('fourcms_search_reference');
    return is_string($current) && is_string($reference)
        && preg_match('/\A[0-9a-f]{24}\z/', $reference) === 1 && hash_equals($current, $reference);
}

function fourcmsPublicSearchListQuery(int $size, string $reference): string
{
    return '&from_search_size=' . $size . '&from_search_ref=' . $reference;
}

function fourcmsPublicSearchDetailQuery(int $page, int $size, string $reference): string
{
    return '&from_search_page=' . $page . fourcmsPublicSearchListQuery($size, $reference);
}

function fourcmsPublicSearchImageId(mixed $value): ?int
{
    return filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]) ?: null;
}

function fourcmsPublicSearchCardTarget(?int $imageId): string
{
    return $imageId === null ? '' : '&return_image=' . $imageId . '#fourcms-search-return';
}

function fourcmsPublicSearchEscape(string $text): string
{
    return strtr(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        ['{' => '&#123;', '}' => '&#125;']);
}

function fourcmsPublicSearchMissingResultLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Das zuvor geöffnete Medium steht nicht mehr auf dieser Ergebnisseite.',
        'spanish' => 'El medio que abriste ya no está en esta página de resultados.',
        default => 'The item you opened is no longer on this results page.',
    };
}

function fourcmsPublicSearchReturnLabel(string $language, bool $new): string
{
    return match ($language) {
        'deutsch' => $new ? 'Zurück zu den neuen Bildern' : 'Zurück zu den Suchergebnissen',
        'spanish' => $new ? 'Volver a las imágenes nuevas' : 'Volver a los resultados de búsqueda',
        default => $new ? 'Back to new images' : 'Back to search results',
    };
}

function fourcmsPublicSearchExpiredLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Die vorige Suche ist nicht mehr aktiv. Du kannst hier eine neue Suche starten.',
        'spanish' => 'La búsqueda anterior ya no está activa. Puedes iniciar una nueva búsqueda aquí.',
        default => 'The previous search is no longer active. You can start a new search here.',
    };
}

function fourcmsPublicSearchHasFilters(array $values): bool
{
    return ($values['tag_id'] ?? $values['tag'] ?? null) !== null || $values['keywords'] !== '' || $values['user'] !== '' || $values['category'] || $values['new'];
}

function fourcmsPublicSearchRemoveFilter(array $input): never
{
    global $site_sess;

    header('Cache-Control: no-store');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
    csrf_check();
    $form = json_decode((string) $site_sess->get_session_var('fourcms_search_form'), true);
    $payload = $site_sess->get_session_var('search_id');
    $criteria = $payload ? unserialize($payload, ['allowed_classes' => false]) : [];
    $size = fourcmsGalleryPageSize($input['filter_page_size'] ?? null);
    $filter = $input['remove_search_filter'] ?? null;
    $active = match ($filter) {
        'album' => !empty($criteria['search_cat']),
        'tag' => isset($criteria['tag_id']) || isset($criteria['tag']),
        default => false,
    };
    if (!fourcmsPublicSearchReferenceMatches($input['from_search_ref'] ?? null)
        || !is_array($form) || !is_array($criteria) || $size === null || !$active) {
        http_response_code(303);
        redirect('search.php?search_expired=1#fourcms-search-keywords');
    }

    // Keep the resolved word and author matches and the original sort mode.
    $form['newest_order'] ??= fourcmsPublicSearchIsNew($form);
    if ($filter === 'album') {
        unset($criteria['search_cat']);
        $form['category'] = 0;
    } else {
        unset($criteria['tag'], $criteria['tag_id']);
        $form['tag'] = $form['tag_id'] = null;
    }
    $browse = fourcmsPublicSearchHasFilters($form) || ($form['profile_author'] ?? null) !== null;
    $form['refinement_page_size'] = $size;

    $reference = bin2hex(random_bytes(12));
    $site_sess->set_session_var('search_id', serialize($criteria));
    $site_sess->set_session_var('fourcms_search_form', json_encode($form, JSON_INVALID_UTF8_SUBSTITUTE));
    $site_sess->set_session_var('fourcms_search_reference', $reference);
    $site_sess->set_session_var('fourcms_search_page', 1);
    http_response_code(303);
    redirect($browse
        ? 'search.php?show_result=1' . fourcmsPublicSearchListQuery($size, $reference) . '#fourcms-search-options'
        : 'search.php?edit_search=1&from_search_ref=' . $reference . '#fourcms-search-keywords');
}

function fourcmsPublicSearchFilterActions(array $values, int $size, string $reference): string
{
    global $config, $site_sess;

    [$label, $albumLabel, $tagLabel, $unavailable, $remove] = match ($config['language_dir']) {
        'deutsch' => ['Aktive Filter', 'Album', 'Tag', 'nicht verfügbar', '%s entfernen'],
        'spanish' => ['Filtros activos', 'Álbum', 'Etiqueta', 'no disponible', 'Quitar %s'],
        default => ['Active filters', 'Album', 'Tag', 'unavailable', 'Remove %s'],
    };
    $items = [];
    if (!empty($values['category'])) {
        [$album] = fourcmsPublicSearchAlbumScope((int) $values['category']);
        $items['album'] = $albumLabel . ': ' . ($album !== '' ? $album : $unavailable);
    }
    if (($values['tag_id'] ?? $values['tag'] ?? null) !== null) {
        $items['tag'] = $tagLabel . ': ' . (fourcmsPublicSearchTagLabel($values) ?? $unavailable);
    }
    if ($items === []) {
        return '';
    }

    $action = fourcmsPublicSearchEscape($site_sess->url(ROOT_PATH . 'search.php', '&'));
    $html = '<form class="fourcms-search-filter-actions" method="post" action="' . $action
        . '" aria-label="' . fourcmsPublicSearchEscape($label) . '">'
        . '<input type="hidden" name="from_search_ref" value="' . fourcmsPublicSearchEscape($reference) . '">'
        . '<input type="hidden" name="filter_page_size" value="' . $size . '">';
    if (empty($GLOBALS['csrf_protection_enable']) || empty($GLOBALS['csrf_protection_frontend'])) {
        $html .= csrf_form_input();
    }
    foreach ($items as $type => $name) {
        $html .= '<button type="submit" name="remove_search_filter" value="' . $type . '" aria-label="'
            . fourcmsPublicSearchEscape(sprintf($remove, $name)) . '"><span>' . fourcmsPublicSearchEscape($name)
            . '</span><span class="fourcms-search-filter-dismiss" aria-hidden="true">×</span></button>';
    }
    return $html . '</form>';
}

function fourcmsPublicSearchOutcome(array $values, ?array $profile): array
{
    global $config, $cat_cache;

    $category = $values['category'];
    $kind = match (true) {
        $profile !== null && $profile['url'] === '' => 'profile',
        $category && (!isset($cat_cache[$category]) || !check_permission('auth_viewcat', $category)) => 'category',
        $profile !== null && !fourcmsPublicSearchHasFilters($values) => 'profile-empty',
        $profile === null && !fourcmsPublicSearchHasFilters($values) => 'empty',
        default => 'no-matches',
    };
    $labels = match ($config['language_dir']) {
        'deutsch' => [
            'profile' => ['Keine Medien verfügbar', 'Starte eine neue Suche in der Galerie.', 'In der gesamten Galerie suchen'],
            'profile-empty' => ['Keine sichtbaren Medien', 'Dieses Profil hat zurzeit keine Medien, die du ansehen kannst.', 'In der gesamten Galerie suchen'],
            'category' => ['Album nicht verfügbar', 'Wähle ein anderes Album oder suche in allen Alben.'],
            'empty' => ['Suchkriterien auswählen', 'Gib einen Suchbegriff oder einen Benutzernamen ein, wähle ein Album oder beschränke die Suche auf neue Medien.'],
            'no-matches' => ['Keine Treffer', 'Ändere einen Suchbegriff oder entferne einen Filter.'],
        ],
        'spanish' => [
            'profile' => ['No hay archivos disponibles', 'Inicia una nueva búsqueda en la galería.', 'Buscar en toda la galería'],
            'profile-empty' => ['No hay archivos visibles', 'Este perfil no tiene archivos que puedas ver en este momento.', 'Buscar en toda la galería'],
            'category' => ['Álbum no disponible', 'Elige otro álbum o busca en todos los álbumes.'],
            'empty' => ['Elige algún criterio de búsqueda', 'Introduce un término de búsqueda o un usuario, elige un álbum o limita la búsqueda a archivos nuevos.'],
            'no-matches' => ['No hay resultados', 'Cambia un término de búsqueda o elimina un filtro.'],
        ],
        default => [
            'profile' => ['No media available', 'Start a new search in the gallery.', 'Search the entire gallery'],
            'profile-empty' => ['No visible media', 'This profile currently has no media you can view.', 'Search the entire gallery'],
            'category' => ['Album unavailable', 'Choose another album or search across all albums.'],
            'empty' => ['Choose search criteria', 'Enter a search term or username, choose an album, or limit the search to new media.'],
            'no-matches' => ['No matches', 'Change a search term or remove a filter.'],
        ],
    };
    [$title, $help, $action] = array_pad($labels[$kind], 3, '');
    return compact('kind', 'title', 'help', 'action');
}

function fourcmsPublicSearchFieldLabels(array $fields): array
{
    global $lang;

    $choices = [
        'all' => $lang['all_fields'],
        'image_name' => $lang['name_only'],
        'image_description' => $lang['description_only'],
        'image_keywords' => $lang['keywords_only'],
    ];
    foreach ($fields as $field => $column) {
        if (isset($lang[$field . '_only'])) {
            $choices[$field] = $lang[$field . '_only'];
        }
    }
    return $choices;
}

/** @return array{string, bool} Search scope label and whether the selected album is absent from the tree. */
function fourcmsPublicSearchAlbumScope(int $category): array
{
    global $cat_cache;

    if ($category === 0 || !isset($cat_cache[$category]) || !check_permission('auth_viewcat', $category)) {
        return ['', false];
    }

    $trail = fourcmsGalleryTrailAlbums($category);
    $names = $trail ? implode(' › ', array_column($trail, 0)) : $cat_cache[$category]['cat_name'];
    return [html_entity_decode($names, ENT_QUOTES, 'UTF-8'), $trail === []];
}

function fourcmsPublicSearchForm(array $values, array $fields): array
{
    global $config, $lang, $site_sess, $show_result, $perpage;

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    [$newSearch, $allWords, $anyWord, $operators] = fourcmsPublicSearchRefinementLabels($config['language_dir']);

    $options = '';
    foreach (fourcmsPublicSearchFieldLabels($fields) as $field => $label) {
        $selected = $field === $values['fields'] ? ' selected' : '';
        $options .= '<option value="' . $escape($field) . '"' . $selected . '>' . $escape($label) . '</option>';
    }

    $author = $values['profile_author'];
    $hasFilters = fourcmsPublicSearchHasFilters($values) || $values['all'] || $values['fields'] !== 'all';
    [$clearFilters, $searchAll] = match ($config['language_dir']) {
        'deutsch' => ['Profilfilter zurücksetzen', 'In der gesamten Galerie suchen'],
        'spanish' => ['Restablecer filtros del perfil', 'Buscar en toda la galería'],
        default => ['Reset profile filters', 'Search the entire gallery'],
    };
    $resetProfile = $author > 0 && $hasFilters && fourcmsPublicSearchProfileName($author) !== ''
        ? $escape($site_sess->url(ROOT_PATH . 'search.php?show_result=1&profile_author=' . $author, '&')) : '';
    $tag = fourcmsPublicSearchTagLabel($values);
    $tagId = fourcmsTagId($values['tag_id'] ?? null);
    $keepTag = match ($config['language_dir']) {
        'deutsch' => 'Tag beibehalten · „%s“',
        'spanish' => 'Mantener etiqueta · «%s»',
        default => 'Keep tag · “%s”',
    };
    [$album, $allAlbums, $albumHint] = match ($config['language_dir']) {
        'deutsch' => ['Album', 'Alle Alben', 'Die Suche im gewählten Album schließt seine Unteralben ein.'],
        'spanish' => ['Álbum', 'Todos los álbumes', 'La búsqueda en el álbum seleccionado incluye sus subálbumes.'],
        default => ['Album', 'All albums', 'Searching an album also includes its subalbums.'],
    };
    $category = (int) $values['category'];
    [$albumName, $directAlbum] = fourcmsPublicSearchAlbumScope($category);

    $form = [
        'search_keywords' => $escape($values['keywords']),
        'fourcms_gallery_search_refinement_page_size' => isset($values['refinement_page_size'])
            ? (int) ($show_result == 1 ? $perpage : $values['refinement_page_size']) : 0,
        'fourcms_gallery_search_tag_token' => $tag === null ? '' : ($tagId === null ? bin2hex($tag) : 'id-' . $tagId),
        'fourcms_gallery_search_keep_tag' => $tag === null ? '' : fourcmsPublicSearchEscape(sprintf($keepTag, $tag)),
        'search_user' => $escape($values['user']),
        'fourcms_gallery_search_profile_active' => $values['profile_author'] !== null,
        'fourcms_gallery_search_profile_author' => (string) $values['profile_author'],
        'fourcms_gallery_search_album_label' => $album,
        'fourcms_gallery_search_all_albums' => $allAlbums,
        'fourcms_gallery_search_album_hint' => $albumHint,
        'fourcms_gallery_search_direct_album_option' => $directAlbum
            ? '<option value="' . $category . '" selected>' . fourcmsPublicSearchEscape($albumName) . '</option>' : '',
        'fourcms_gallery_search_new_only' => $values['new'],
        'fourcms_gallery_search_reset_label' => $author === null ? $newSearch : $searchAll,
        'fourcms_gallery_search_reset_profile' => $resetProfile,
        'fourcms_gallery_search_reset_profile_label' => $clearFilters,
        'fourcms_gallery_search_all_label' => $allWords,
        'fourcms_gallery_search_any_label' => $anyWord,
        'fourcms_gallery_search_can_reset' => $hasFilters || $author !== null,
        'fourcms_gallery_search_match_all' => $values['all'],
        'fourcms_gallery_search_field_options' => $options,
    ];
    foreach (['keyword' => 'search_by_keyword', 'user' => 'search_by_username'] as $field => $key) {
        [$label, $hint] = array_pad(preg_split('/<br\s*\/?>/i', $lang[$key], 2), 2, '');
        $form['fourcms_gallery_search_' . $field . '_label'] = $escape(rtrim(strip_tags($label), ': '));
        $form['fourcms_gallery_search_' . $field . '_hint'] = $escape(strip_tags($hint));
    }
    $form['fourcms_gallery_search_keyword_hint'] = $escape($operators);
    return $form;
}

function fourcmsPublicSearchRefinementLabels(string $language): array
{
    return match ($language) {
        'deutsch' => ['Neue Suche', 'Alle Wörter', 'Mindestens ein Wort',
            'Mit * findest du Wortteile. AND, OR und NOT wirken in „Mindestens ein Wort“.',
            'Standardmäßig mindestens ein Wort'],
        'spanish' => ['Nueva búsqueda', 'Todas las palabras', 'Al menos una palabra',
            'Usa * para buscar partes de palabras. AND, OR y NOT se aplican en «Al menos una palabra».',
            'Al menos una palabra por defecto'],
        default => ['New search', 'All words', 'At least one word',
            'Use * to match part of a word. AND, OR and NOT apply in “At least one word” mode.',
            'At least one word by default'],
    };
}

function fourcmsPublicSearchCriteria(array $values): string
{
    global $config, $lang, $search_match_fields;

    $items = [];
    if ($values['keywords'] !== '') {
        $items[] = '“' . $values['keywords'] . '”';
        $fields = fourcmsPublicSearchFieldLabels($search_match_fields ?? []);
        if ($values['fields'] !== 'all' && isset($fields[$values['fields']])) {
            $items[] = $fields[$values['fields']];
        }
        // Describe the saved form choice. The result IDs may have been produced
        // using another language's stopword list and explicit word operators.
        if ($values['all'] || preg_match('/\S\s+\S/u', trim($values['keywords']))) {
            [, $all, , , $default] = fourcmsPublicSearchRefinementLabels($config['language_dir']);
            $items[] = $values['all'] ? $all : $default;
        }
    }
    if ($values['user'] !== '') {
        $items[] = '@' . $values['user'];
    }
    if ($values['new']) {
        $items[] = $lang['new_images_only'];
    }
    return fourcmsPublicSearchEscape(implode(' · ', $items));
}
