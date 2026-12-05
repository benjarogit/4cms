<?php

if (!defined('ROOT_PATH') || !isset($site_template)) {
    http_response_code(404);
    exit;
}

function fourcmsRankingLabels(string $language): array
{
    $labels = match ($language) {
        'deutsch' => ['Alle Alben', 'Anzeigen', 'Rangfolge', 'Aufrufe', 'Bewertung', 'Stimmen', 'Downloads',
            'Album nicht verfügbar', 'Für diese Auswahl sind keine Bilder verfügbar.', 'Keine vergleichbaren Bewertungen für diese Auswahl.',
            'Rang', 'Eintrag', 'Einträge', 'Dieses Bild steht nicht mehr in dieser Rangliste.',
            'Album', 'Die Rangliste eines Albums zählt nur Medien direkt in diesem Album.'],
        'spanish' => ['Todos los álbumes', 'Mostrar', 'Clasificación', 'Visitas', 'Puntuación', 'Votos', 'Descargas',
            'Álbum no disponible', 'No hay imágenes disponibles para esta selección.', 'No hay valoraciones comparables para esta selección.',
            'Puesto', 'resultado', 'resultados', 'Esta imagen ya no está en esta clasificación.',
            'Álbum', 'La clasificación de un álbum solo incluye los archivos que están directamente en él.'],
        default => ['All albums', 'Show', 'Rank by', 'Views', 'Rating', 'Votes', 'Downloads',
            'Album unavailable', 'No images are available for this selection.', 'No comparable ratings are available for this selection.',
            'Rank', 'entry', 'entries', 'This image is no longer in these rankings.',
            'Album', 'An album ranking includes only media directly in that album.'],
    };
    return array_combine(['all', 'apply', 'order', 'hits', 'rating', 'votes', 'downloads', 'unavailable', 'empty', 'rating_empty',
        'position', 'entry', 'entries', 'return_missing', 'album', 'album_hint'], $labels);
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

/** @return array{string, int, bool} */
function fourcmsRankingCards(array $allowed, string $metric, int $category, array $labels, ?int $returnImage): array
{
    global $config, $lang, $site_db, $site_template, $site_sess, $user_info;

    if (!$allowed) {
        return ['', 0, false];
    }
    $result = $site_db->query(fourcmsGalleryRankingQuery($allowed, $metric));

    $cards = '';
    $rank = 0;
    $returnFound = false;
    $origin = '&from_rank=' . $metric . ($category > 0 ? '&from_rank_category=' . $category : '');
    $lightboxLabels = $user_info['user_level'] >= USER ? fourcmsGalleryDetailLabels($config['language_dir']) : [];
    $actionUrl = $site_sess->url(ROOT_PATH . fourcmsGalleryRankingPath($metric, $category), '&');
    $cutoff = time() - 86400 * $config['new_cutoff'];
    while ($image = $site_db->fetch_array($result)) {
        $imageId = (int) $image['image_id'];
        $isReturn = $imageId === $returnImage;
        $returnFound = $returnFound || $isReturn;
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
        $albumParents = fourcmsGalleryCardAlbumParents((int)$image['cat_id']);
        $site_template->register_vars([
            'ranking_position' => ++$rank,
            'ranking_return_target' => $isReturn,
            'ranking_position_label' => $labels['position'],
            'ranking_image' => fourcmsRankingEscape($image['image_name']),
            'ranking_media_kind' => fourcmsGalleryMediaPresentation((string)$image['image_media_file'])['fourcms_gallery_media_kind'],
            'ranking_preview' => fourcmsRankingEscape($preview),
            'ranking_placeholder' => $preview === '' ? fourcmsGalleryMediaPlaceholder(get_file_extension($image['image_media_file'])) : '',
            'ranking_new' => (int) $image['image_date'] >= $cutoff,
            'ranking_new_label' => fourcmsRankingEscape($lang['new']),
            'ranking_detail' => fourcmsRankingEscape($site_sess->url(ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $imageId . $origin . '&from_rank_image=' . $imageId, '&')),
            'ranking_category' => fourcmsRankingEscape($image['cat_name']),
            'ranking_category_parents' => $albumParents,
            'ranking_has_category_parents' => $albumParents !== '',
            'ranking_album' => fourcmsRankingEscape($site_sess->url(ROOT_PATH . 'categories.php?' . URL_CAT_ID . '=' . (int)$image['cat_id'])),
            'ranking_author' => fourcmsRankingAuthor($image),
            'ranking_values' => $values,
            'ranking_lightbox' => $lightbox,
        ]);
        $cards .= $site_template->parse_template('fourcms_ranking_card');
    }
    $site_db->free_result($result);
    return [$cards, $rank, $returnFound];
}

function fourcmsRenderRankings(): void
{
    global $HTTP_GET_VARS, $cat_id, $config, $lang, $msg, $site_sess, $site_template;

    $labels = fourcmsRankingLabels($config['language_dir']);
    $metrics = fourcmsGalleryRankingMetrics();
    $metric = fourcmsGalleryRankingMetric($HTTP_GET_VARS['rank'] ?? null);
    $category = (int)$cat_id;
    $links = '';
    foreach ($metrics as $key) {
        $path = ROOT_PATH . fourcmsGalleryRankingPath($key, $category);
        $current = $metric === $key ? ' aria-current="page"' : '';
        $links .= '<a href="' . fourcmsRankingEscape($site_sess->url($path, '&') . '#fourcms-ranking-results')
            . '"' . $current . '>' . $labels[$key] . '</a>';
    }

    [$allowed, $visible] = fourcmsRankingScope($category);
    $trail = $visible ? fourcmsGalleryTrailAlbums($category) : [];
    $returnImage = fourcmsGalleryMediaId($_GET['return_image'] ?? null);
    [$cards, $count, $returnFound] = fourcmsRankingCards($allowed, $metric, $category, $labels, $returnImage);
    $site_template->register_vars([
        'ranking_global' => !$category,
        'ranking_scope' => !$category ? $labels['all']
            : ($visible ? format_text(implode(' › ', array_column($trail, 0)), 2) : $labels['unavailable']),
        'ranking_reset' => $category
            ? fourcmsRankingEscape($site_sess->url(ROOT_PATH . fourcmsGalleryRankingPath($metric, 0), '&') . '#fourcms-ranking-results') : '',
        'msg' => $msg ?? '',
        'prepend_head_title' => $lang['top_images'] . ' · ' . $labels[$metric] . ' - ',
        'fourcms_gallery_trail' => fourcmsGalleryTrail($lang['top_images'], $trail),
        'ranking_apply' => $labels['apply'],
        'ranking_order' => $labels['order'],
        'ranking_metric' => $metric,
        'ranking_metric_label' => $labels[$metric],
        'ranking_links' => $links,
        'ranking_category_key' => URL_CAT_ID,
        'ranking_all' => $labels['all'],
        'ranking_album_label' => $labels['album'],
        'ranking_album_hint' => $labels['album_hint'],
        'ranking_unavailable' => $category && !$visible ? $labels['unavailable'] : '',
        'ranking_unavailable_id' => $category,
        'ranking_empty' => $labels[$metric === 'rating' && $allowed ? 'rating_empty' : 'empty'],
        'ranking_cards' => $cards,
        'ranking_return_missing' => $returnImage !== null && !$returnFound ? $labels['return_missing'] : '',
        'ranking_count' => $count ? $count . ' ' . $labels[$count === 1 ? 'entry' : 'entries'] : '',
    ]);
    $site_template->print_template($site_template->parse_template('top'));
}

fourcmsRenderRankings();
