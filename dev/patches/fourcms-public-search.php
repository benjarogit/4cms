<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsPublicSearchFilter(array $criteria, string $tablePrefix = ''): ?string
{
    global $cat_parent_cache, $config;

    $clauses = [];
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
        $cutoff = time() - 86400 * $config['new_cutoff'];
        $clauses[] = $tablePrefix . 'image_date >= ' . (int)$cutoff;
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
    [$title, $back, $empty, $unavailable] = match ($config['language_dir']) {
        'deutsch' => ['Medien von %s', 'Zurück zum Profil', 'Keine sichtbaren Medien entsprechen diesen Filtern.', 'Dieses Profil ist nicht verfügbar.'],
        'spanish' => ['Archivos de %s', 'Volver al perfil', 'No hay archivos visibles que coincidan con los filtros.', 'Este perfil no está disponible.'],
        default => ['Media by %s', 'Back to profile', 'No visible media matches these filters.', 'This profile is unavailable.'],
    };
    $name = fourcmsPublicSearchProfileName($author);
    return [
        'title' => $name === '' ? $unavailable : htmlspecialchars(sprintf($title, $name), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'notice' => $name === '' ? '' : $empty,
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
    return !empty($values['new']) && ($values['keywords'] ?? '') === ''
        && ($values['user'] ?? '') === '' && empty($values['category']) && ($values['profile_author'] ?? null) === null;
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

function fourcmsPublicSearchForm(array $values, array $fields): array
{
    global $config, $lang;

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    [$newSearch, $allWords, $anyWord, $operators] = fourcmsPublicSearchRefinementLabels($config['language_dir']);

    $options = '';
    foreach (fourcmsPublicSearchFieldLabels($fields) as $field => $label) {
        $selected = $field === $values['fields'] ? ' selected' : '';
        $options .= '<option value="' . $escape($field) . '"' . $selected . '>' . $escape($label) . '</option>';
    }

    $form = [
        'search_keywords' => $escape($values['keywords']),
        'search_user' => $escape($values['user']),
        'fourcms_gallery_search_profile_active' => $values['profile_author'] !== null,
        'fourcms_gallery_search_profile_author' => (string) $values['profile_author'],
        'category_dropdown' => get_category_dropdown($values['category']),
        'fourcms_gallery_search_new_only' => $values['new'],
        'fourcms_gallery_search_reset_label' => $newSearch,
        'fourcms_gallery_search_all_label' => $allWords,
        'fourcms_gallery_search_any_label' => $anyWord,
        'fourcms_gallery_search_can_reset' => $values['keywords'] !== '' || $values['user'] !== ''
            || $values['profile_author'] !== null || $values['category'] || $values['new'] || $values['all'] || $values['fields'] !== 'all',
        'fourcms_gallery_search_match_all' => $values['all'],
        'fourcms_gallery_search_field_options' => $options,
    ];
    foreach (['keyword' => 'search_by_keyword', 'user' => 'search_by_username'] as $field => $key) {
        [$label, $hint] = array_pad(preg_split('/<br\s*\/?>/i', $lang[$key], 2), 2, '');
        $form['fourcms_gallery_search_' . $field . '_label'] = $escape(rtrim(strip_tags($label), ': '));
        $form['fourcms_gallery_search_' . $field . '_hint'] = $escape(strip_tags($hint));
    }
    $form['fourcms_gallery_search_keyword_hint'] .= ' ' . $escape($operators);
    return $form;
}

function fourcmsPublicSearchRefinementLabels(string $language): array
{
    return match ($language) {
        'deutsch' => ['Neue Suche', 'Alle Wörter', 'Mindestens ein Wort',
            'AND, OR und NOT wirken in „Mindestens ein Wort“. „Alle Wörter“ verknüpft die Suchwörter mit UND.',
            'Standardmäßig mindestens ein Wort'],
        'spanish' => ['Nueva búsqueda', 'Todas las palabras', 'Al menos una palabra',
            'AND, OR y NOT se aplican con «Al menos una palabra». «Todas las palabras» combina las palabras con AND.',
            'Al menos una palabra por defecto'],
        default => ['New search', 'All words', 'At least one word',
            'AND, OR and NOT apply in “At least one word” mode. “All words” combines search words with AND.',
            'At least one word by default'],
    };
}

function fourcmsPublicSearchCriteria(array $values): string
{
    global $cat_cache, $config, $lang, $search_match_fields;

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
    $category = $values['category'];
    if (isset($cat_cache[$category]) && check_permission('auth_viewcat', $category)) {
        $items[] = $cat_cache[$category]['cat_name'];
    }
    if ($values['new']) {
        $items[] = $lang['new_images_only'];
    }
    return htmlspecialchars(implode(' · ', $items), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
