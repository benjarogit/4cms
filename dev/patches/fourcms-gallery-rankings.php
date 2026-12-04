<?php

if (!defined('ROOT_PATH') || !isset($site_template)) {
    http_response_code(404);
    exit;
}

function fourcmsRankingLabels(string $language): array
{
    $labels = match ($language) {
        'deutsch' => ['Alle Kategorien', 'Anzeigen', 'Rangfolge', 'Aufrufe', 'Bewertung', 'Stimmen', 'Downloads',
            'Kategorie nicht verfügbar', 'Für diese Auswahl sind keine Bilder verfügbar.', 'Keine vergleichbaren Bewertungen für diese Auswahl.'],
        'spanish' => ['Todas las categorías', 'Mostrar', 'Clasificación', 'Visitas', 'Puntuación', 'Votos', 'Descargas',
            'Categoría no disponible', 'No hay imágenes disponibles para esta selección.', 'No hay valoraciones comparables para esta selección.'],
        default => ['All categories', 'Show', 'Rank by', 'Views', 'Rating', 'Votes', 'Downloads',
            'Category unavailable', 'No images are available for this selection.', 'No comparable ratings are available for this selection.'],
    };
    return array_combine(['all', 'apply', 'order', 'hits', 'rating', 'votes', 'downloads', 'unavailable', 'empty', 'rating_empty'], $labels);
}

function fourcmsRankingEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

function fourcmsRankingAuthor(array $image): string
{
    global $lang, $site_sess, $url_show_profile, $user_table_fields;

    $name = $image[$user_table_fields['user_name']] ?? '';
    $id = (int)$image['user_id'];
    if ($id <= 0 || $name === '') {
        return fourcmsRankingEscape($lang['userlevel_guest']);
    }
    $path = empty($url_show_profile)
        ? ROOT_PATH . 'member.php?action=showprofile&amp;' . URL_USER_ID . '=' . $id
        : str_replace('{user_id}', (string)$id, $url_show_profile);
    return '<a href="' . fourcmsRankingEscape($site_sess->url($path)) . '">' . fourcmsRankingEscape($name) . '</a>';
}

function fourcmsRankingPreview(array $image): string
{
    $media = $image['image_media_file'];
    if (!check_media_type($media)) {
        return '';
    }
    // Avoid fetching remote dimensions for each card.
    return get_file_path($image['image_thumb_file'], 'thumb', (int)$image['cat_id'], 0, 0, false) ?: '';
}

function fourcmsRankingScope(int $category, string $unavailable): array
{
    global $cat_cache, $cat_parent_cache;

    // Traverse only visible branches. The selector and query must agree even with nested group grants.
    $options = '';
    $allowed = [];
    $seen = [];
    $stack = [[0, 0]];
    while ($stack) {
        [$id, $depth] = array_pop($stack);
        if ($id !== 0) {
            if (isset($seen[$id]) || !check_permission('auth_viewcat', $id)) {
                continue;
            }
            $seen[$id] = true;
            $selected = $id === $category ? ' selected' : '';
            $options .= '<option value="' . $id . '"' . $selected . '>' . str_repeat('– ', $depth - 1)
                . fourcmsRankingEscape($cat_cache[$id]['cat_name']) . '</option>';
            if ((!$category || $id === $category) && check_permission('auth_viewimage', $id)) {
                $allowed[] = $id;
            }
        }
        foreach (array_reverse($cat_parent_cache[$id] ?? []) as $child) {
            if ((int)$child > 0) {
                $stack[] = [(int)$child, $depth + 1];
            }
        }
    }
    if ($category && !isset($seen[$category])) {
        $options .= '<option value="' . $category . '" selected>' . $unavailable . '</option>';
    }
    return [$options, $allowed, isset($seen[$category])];
}

function fourcmsRankingCards(array $allowed, string $metric, int $category, array $labels): string
{
    global $config, $lang, $site_db, $site_template, $site_sess, $user_info;

    if (!$allowed) {
        return '';
    }
    $categories = implode(',', $allowed);
    $column = match ($metric) {
        'hits' => 'image_hits',
        'rating' => 'image_rating',
        'votes' => 'image_votes',
        'downloads' => 'image_downloads',
    };
    $ratingFilter = $metric === 'rating' ? ' AND i.image_votes > 0 AND i.image_rating BETWEEN 0 AND ' . MAX_RATING : '';
    $result = $site_db->query('SELECT i.image_id, i.cat_id, i.user_id, i.image_name, i.image_thumb_file,
        i.image_media_file, i.image_date, i.image_hits, i.image_downloads, i.image_rating, i.image_votes, c.cat_name'
        . get_user_table_field(', u.', 'user_name')
        . ' FROM ' . IMAGES_TABLE . ' i JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id'
        . ' LEFT JOIN ' . USERS_TABLE . ' u ON ' . get_user_table_field('u.', 'user_id') . ' = i.user_id'
        . " WHERE i.image_active = 1 AND i.cat_id IN ($categories)" . $ratingFilter
        . " ORDER BY i.$column DESC, i.image_name ASC, i.image_id ASC LIMIT 10");

    $cards = '';
    $rank = 0;
    $origin = '&from_rank=' . $metric . ($category > 0 ? '&from_rank_category=' . $category : '');
    $lightboxLabels = $user_info['user_level'] >= USER ? fourcmsGalleryDetailLabels($config['language_dir']) : [];
    $actionUrl = $site_sess->url(ROOT_PATH . fourcmsGalleryRankingPath($metric, $category), '&');
    $cutoff = time() - 86400 * $config['new_cutoff'];
    while ($image = $site_db->fetch_array($result)) {
        $votes = (int) $image['image_votes'];
        $validRating = fourcmsGalleryValidRating($votes, (float) $image['image_rating']);
        $metrics = match (true) {
            $metric === 'rating' => ['rating', 'votes'],
            $metric === 'votes' || $validRating => [$metric, 'rating'],
            default => [$metric],
        };
        $values = '';
        foreach ($metrics as $key) {
            $value = $image['image_' . $key];
            if ($key === 'rating') {
                $value = match (true) {
                    $votes === 0 => fourcmsGalleryDetailLabels($config['language_dir'])['unrated'],
                    $validRating => $value . ' / ' . MAX_RATING,
                    default => fourcmsGalleryRatingUnavailableLabel($config['language_dir']),
                };
            }
            $values .= '<div><dt>' . $labels[$key] . '</dt><dd>' . fourcmsRankingEscape((string)$value) . '</dd></div>';
        }
        $lightbox = '';
        if ($lightboxLabels !== []) {
            $saved = check_lightbox($image['image_id']);
            $lightbox = fourcmsLightboxForm($actionUrl, '', (int)$image['image_id'], $saved,
                $lightboxLabels[$saved ? 'remove' : 'save'], $image['image_name']);
        }
        $preview = fourcmsRankingPreview($image);
        $site_template->register_vars([
            'ranking_position' => ++$rank,
            'ranking_image' => fourcmsRankingEscape($image['image_name']),
            'ranking_media_kind' => fourcmsGalleryMediaPresentation((string)$image['image_media_file'])['fourcms_gallery_media_kind'],
            'ranking_preview' => fourcmsRankingEscape($preview),
            'ranking_placeholder' => $preview === '' ? fourcmsGalleryMediaPlaceholder(get_file_extension($image['image_media_file'])) : '',
            'ranking_new' => (int) $image['image_date'] >= $cutoff,
            'ranking_new_label' => fourcmsRankingEscape($lang['new']),
            'ranking_detail' => fourcmsRankingEscape($site_sess->url(ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . (int)$image['image_id'] . $origin, '&')),
            'ranking_category' => fourcmsRankingEscape($image['cat_name']),
            'ranking_album' => fourcmsRankingEscape($site_sess->url(ROOT_PATH . 'categories.php?' . URL_CAT_ID . '=' . (int)$image['cat_id'])),
            'ranking_author' => fourcmsRankingAuthor($image),
            'ranking_values' => $values,
            'ranking_lightbox' => $lightbox,
        ]);
        $cards .= $site_template->parse_template('fourcms_ranking_card');
    }
    $site_db->free_result($result);
    return $cards;
}

function fourcmsRenderRankings(): void
{
    global $HTTP_GET_VARS, $cat_id, $cat_cache, $config, $lang, $msg, $site_sess, $site_template;

    $labels = fourcmsRankingLabels($config['language_dir']);
    $metrics = fourcmsGalleryRankingMetrics();
    $metric = fourcmsGalleryRankingMetric($HTTP_GET_VARS['rank'] ?? null);
    $category = (int)$cat_id;
    $links = '';
    foreach ($metrics as $key) {
        $path = ROOT_PATH . fourcmsGalleryRankingPath($key, $category);
        $current = $metric === $key ? ' aria-current="page"' : '';
        $links .= '<a href="' . fourcmsRankingEscape($site_sess->url($path, '&')) . '"' . $current . '>' . $labels[$key] . '</a>';
    }

    [$options, $allowed, $visible] = fourcmsRankingScope($category, $labels['unavailable']);
    $site_template->register_vars([
        'ranking_global' => !$category,
        'ranking_scope' => !$category ? $labels['all']
            : ($visible ? fourcmsRankingEscape($cat_cache[$category]['cat_name']) : $labels['unavailable']),
        'ranking_reset' => $category
            ? fourcmsRankingEscape($site_sess->url(ROOT_PATH . fourcmsGalleryRankingPath($metric, 0))) : '',
        'msg' => $msg ?? '',
        'prepend_head_title' => $lang['top_images'] . ' · ' . $labels[$metric] . ' - ',
        'fourcms_gallery_trail' => fourcmsGalleryTrail($lang['top_images'], $visible ? fourcmsGalleryTrailAlbums($category) : []),
        'ranking_apply' => $labels['apply'],
        'ranking_order' => $labels['order'],
        'ranking_metric' => $metric,
        'ranking_links' => $links,
        'ranking_category_key' => URL_CAT_ID,
        'ranking_all' => $labels['all'],
        'ranking_options' => $options,
        'ranking_empty' => $labels[$metric === 'rating' && $allowed ? 'rating_empty' : 'empty'],
        'ranking_cards' => fourcmsRankingCards($allowed, $metric, $category, $labels),
    ]);
    $site_template->print_template($site_template->parse_template('top'));
}

fourcmsRenderRankings();
