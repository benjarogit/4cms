<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsPublicSearchFilter(array $criteria, string $tablePrefix = ''): ?string
{
    global $cat_parent_cache, $config;

    $clauses = [];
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

function fourcmsPublicSearchLabels(string $language): array
{
    return match ($language) {
        'deutsch' => ['Suchergebnisse', 'Suche bearbeiten', 'Suchergebnisseiten'],
        'spanish' => ['Resultados de búsqueda', 'Editar búsqueda', 'Páginas de resultados'],
        default => ['Search results', 'Edit search', 'Search result pages'],
    };
}

function fourcmsPublicSearchForm(array $values, array $fields): array
{
    global $lang;

    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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

    $options = '';
    foreach ($choices as $field => $label) {
        $selected = $field === $values['fields'] ? ' selected' : '';
        $options .= '<option value="' . $escape($field) . '"' . $selected . '>' . $escape($label) . '</option>';
    }

    $form = [
        'search_keywords' => $escape($values['keywords']),
        'search_user' => $escape($values['user']),
        'category_dropdown' => get_category_dropdown($values['category']),
        'fourcms_gallery_search_new_only' => $values['new'],
        'fourcms_gallery_search_match_all' => $values['all'],
        'fourcms_gallery_search_field_options' => $options,
    ];
    foreach (['keyword' => 'search_by_keyword', 'user' => 'search_by_username'] as $field => $key) {
        [$label, $hint] = array_pad(preg_split('/<br\s*\/?>/i', $lang[$key], 2), 2, '');
        $form['fourcms_gallery_search_' . $field . '_label'] = $escape(rtrim(strip_tags($label), ': '));
        $form['fourcms_gallery_search_' . $field . '_hint'] = $escape(strip_tags($hint));
    }
    return $form;
}

function fourcmsPublicSearchCriteria(array $values): string
{
    global $cat_cache, $lang;

    $items = [];
    if ($values['keywords'] !== '') {
        $items[] = '“' . $values['keywords'] . '”';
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
