<?php

if (!defined('ROOT_PATH') || !isset($site_template)) {
    http_response_code(404);
    exit;
}
require_once ROOT_PATH . 'includes/fourcms-gallery-lightbox.php';
require_once ROOT_PATH . 'includes/fourcms-gallery-account.php';
require_once ROOT_PATH . 'includes/fourcms-product.php';
$galleryLoginDestination = $fourcmsLoginDestination ?? fourcmsGalleryCurrentBrowseDestination(
    $self_url, $HTTP_GET_VARS, $fourcmsSearchReference ?? null,
);
$site_template->register_vars('fourcms_gallery_lightbox_label', fourcmsLightboxLabels($config['language_dir'])[2]);
$site_template->register_vars([
    // The template engine keeps conditional content for unregistered variables.
    // show_error_page supplies the localized title only when rendering an error.
    'lang_error' => '',
    'fourcms_gallery_nav_initial' => defined('FOURCMS_SIGNOUT_ROUTE') ? '' : 'open',
    'fourcms_gallery_detail_action' => '',
    'fourcms_gallery_keyword_input' => ($main_template ?? '') === 'fourcms_account'
        && in_array($action ?? '', ['editimage', 'updateimage', 'uploadform', 'uploadimage'], true),
    'fourcms_gallery_list_ref' => $fourcmsSearchReference ?? '',
    'fourcms_profile_label' => $lang['profile'],
    'fourcms_gallery_rating_label' => rtrim($lang['rating'], ': '),
    'fourcms_gallery_rating_max' => MAX_RATING,
    'fourcms_gallery_rating_unavailable' => fourcmsGalleryRatingUnavailableLabel($config['language_dir']),
    'fourcms_mail_label' => rtrim($lang['email'], ': '),
    'fourcms_homepage_label' => rtrim($lang['homepage'], ': '),
    'fourcms_gallery_home_label' => fourcmsLightboxLabels($config['language_dir'])[1],
    'fourcms_build_label' => fourcmsBuildLabel($config['language_dir']),
    'fourcms_copyright_notice' => fourcmsCopyrightNotice(),
    'fourcms_gallery_login_link' => fourcmsGalleryLoginLink($galleryLoginDestination),
    'fourcms_gallery_login_name' => htmlspecialchars($fourcmsLoginName ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
    'fourcms_gallery_login_destination' => htmlspecialchars(
        $galleryLoginDestination,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8',
    ),
]);

$galleryLabels = match ($config['language_dir'] ?? '') {
    'deutsch' => ['de', 'Zum Inhalt', 'Menü', 'Darstellung', 'System', 'Hell', 'Dunkel'],
    'spanish' => ['es', 'Saltar al contenido', 'Menú', 'Apariencia', 'Sistema', 'Claro', 'Oscuro'],
    default => ['en', 'Skip to content', 'Menu', 'Appearance', 'System', 'Light', 'Dark'],
};
$site_template->register_vars(array_combine([
    'fourcms_gallery_language', 'fourcms_gallery_skip', 'fourcms_gallery_menu', 'fourcms_gallery_appearance',
    'fourcms_gallery_system', 'fourcms_gallery_light', 'fourcms_gallery_dark',
], $galleryLabels));
unset($galleryLabels);

function fourcmsGalleryTrailLabel(): string
{
    global $config;

    return match ($config['language_dir']) {
        'deutsch' => 'Navigationspfad',
        'spanish' => 'Ruta de navegación',
        default => 'Breadcrumb',
    };
}

function fourcmsGalleryTrailLink(string $label, string $url): string
{
    return '<li><a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '">'
        . format_text($label, 2) . '</a></li>';
}

/** @param array<array{string, string}> $parents Pairs of plain labels and gallery URLs. */
function fourcmsGalleryTrail(string $current, array $parents = []): string
{
    global $lang, $site_sess;

    $items = fourcmsGalleryTrailLink($lang['home'], $site_sess->url(ROOT_PATH . 'index.php', '&'));
    foreach ($parents as [$label, $url]) {
        $items .= fourcmsGalleryTrailLink($label, $url);
    }

    return '<nav class="fourcms-gallery-trail" aria-label="' . fourcmsGalleryTrailLabel() . '">'
        . '<ol role="list">' . $items . '<li><span aria-current="page">' . format_text($current, 2)
        . '</span></li></ol></nav>';
}

function fourcmsGalleryTrailAlbums(int $id, int $page = 1, ?int $pageSize = null, ?int $returnChild = null): array
{
    global $cat_cache, $site_sess;

    $albums = [];
    while ($id !== 0) {
        if (isset($albums[$id]) || !isset($cat_cache[$id]['cat_parent_id']) || !check_permission('auth_viewcat', $id)) {
            return [];
        }
        $album = $cat_cache[$id];
        $path = ROOT_PATH . 'categories.php?' . URL_CAT_ID . '=' . $id;
        if ($returnChild !== null) {
            $path .= '&return_album=' . $returnChild . '#fourcms-subalbum-return';
            $returnChild = $id;
        } elseif ($albums === []) {
            if ($page > 1) {
                $path .= '&' . URL_PAGE . '=' . $page;
            }
            if ($pageSize !== null) {
                $path .= '&from_album_size=' . $pageSize . '#fourcms-category-options';
            }
        }
        $albums[$id] = [$album['cat_name'], $site_sess->url($path, '&')];
        $id = (int) $album['cat_parent_id'];
    }

    return array_reverse(array_values($albums));
}

function fourcmsGalleryCardAlbumParents(int $album): string
{
    $trail = fourcmsGalleryTrailAlbums($album);
    array_pop($trail);
    $parents = implode(' › ', array_column($trail, 0));
    return strtr(format_text($parents, 2), ['{' => '&#123;', '}' => '&#125;']);
}

$site_template->register_vars([
    'fourcms_gallery_trail_label' => fourcmsGalleryTrailLabel(),
    'fourcms_gallery_trail_home' => fourcmsGalleryTrailLink($lang['home'], $site_sess->url(ROOT_PATH . 'index.php', '&')),
    'fourcms_gallery_trail' => ($main_template ?? '') === 'lightbox' ? fourcmsGalleryTrail(fourcmsLightboxLabels($config['language_dir'])[2]) : '',
]);

function fourcmsGalleryValidRating(int $votes, float $rating): bool
{
    return $votes > 0 && $rating >= 0 && $rating <= MAX_RATING;
}

function fourcmsGalleryRatingUnavailableLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Bewertung nicht verfügbar',
        'spanish' => 'Valoración no disponible',
        default => 'Rating unavailable',
    };
}

function fourcmsGalleryRankingMetrics(): array
{
    return ['hits', 'rating', 'votes', 'downloads'];
}

function fourcmsGalleryRankingMetric(mixed $requested): string
{
    return in_array($requested, fourcmsGalleryRankingMetrics(), true) ? $requested : 'hits';
}

function fourcmsGalleryRankingPath(string $metric, int $category): string
{
    return 'top.php?rank=' . $metric . ($category > 0 ? '&' . URL_CAT_ID . '=' . $category : '');
}

function fourcmsGalleryMediaId(mixed $value): ?int
{
    return filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]) ?: null;
}

function fourcmsGalleryCanBrowseAlbum(int $category): bool
{
    global $cat_cache;

    return isset($cat_cache[$category]) && check_permission('auth_viewcat', $category)
        && check_permission('auth_viewimage', $category);
}

function fourcmsGalleryAlbumCardPath(array $origin, int $page, int $size): string
{
    return fourcmsGalleryAlbumPagePath($origin['category'], $page)
        . '&from_album_size=' . $size . '&return_image=' . $origin['image'] . '#fourcms-album-return';
}

function fourcmsGalleryAlbumReturnLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Zurück zum Album',
        'spanish' => 'Volver al álbum',
        default => 'Back to album',
    };
}

function fourcmsGalleryRankingReturnPath(array $ranking, ?int $imageId): string
{
    return fourcmsGalleryRankingPath($ranking['rank'], $ranking['category'])
        . ($imageId === null ? '' : '&return_image=' . $imageId . '#fourcms-ranking-return');
}

function fourcmsRankingEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

/** @return array{list<int>, bool} */
function fourcmsRankingScope(int $category): array
{
    global $cat_parent_cache;

    // Traverse only visible branches. The selector and query must agree even with nested group grants.
    $allowed = [];
    $seen = [];
    $stack = [0];
    while ($stack) {
        $id = array_pop($stack);
        if ($id !== 0) {
            if (isset($seen[$id]) || !check_permission('auth_viewcat', $id)) {
                continue;
            }
            $seen[$id] = true;
            if ((!$category || $id === $category) && check_permission('auth_viewimage', $id)) {
                $allowed[] = $id;
            }
        }
        foreach (array_reverse($cat_parent_cache[$id] ?? []) as $child) {
            if ((int)$child > 0) {
                $stack[] = (int)$child;
            }
        }
    }
    return [$allowed, isset($seen[$category])];
}

function fourcmsGalleryRankingQuery(array $allowed, string $metric, bool $homePreview = false): string
{
    $categories = implode(',', $allowed ?: [0]);
    $column = match ($metric) {
        'hits' => 'image_hits',
        'rating' => 'image_rating',
        'votes' => 'image_votes',
        'downloads' => 'image_downloads',
    };
    $metricFilter = $metric === 'rating' ? ' AND i.image_votes > 0 AND i.image_rating BETWEEN 0 AND ' . MAX_RATING : '';
    $limit = 10;
    if ($homePreview && $metric === 'hits') {
        $metricFilter = ' AND i.image_hits > 0';
        $limit = 8;
    }
    return 'SELECT i.image_id, i.cat_id, i.user_id, i.image_name, i.image_thumb_file,
        i.image_media_file, i.image_date, i.image_hits, i.image_downloads, i.image_rating, i.image_votes, c.cat_name'
        . get_user_table_field(', u.', 'user_name')
        . ' FROM ' . IMAGES_TABLE . ' i JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id'
        . ' LEFT JOIN ' . USERS_TABLE . ' u ON ' . get_user_table_field('u.', 'user_id') . ' = i.user_id'
        . " WHERE i.image_active = 1 AND i.cat_id IN ($categories)" . $metricFilter
        . " ORDER BY i.$column DESC, i.image_name ASC, i.image_id ASC LIMIT $limit";
}

/** @return array{rank: string, category: int}|null */
function fourcmsGalleryRankingContext(mixed $metric, mixed $scope): ?array
{
    global $cat_cache;

    $category = filter_var($scope, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0],
    ]);
    if (!in_array($metric, fourcmsGalleryRankingMetrics(), true) || $category === false) {
        return null;
    }

    // Rankings traverse from visible roots and never enter a hidden or detached branch.
    $seen = [];
    for ($id = $category; $id !== 0; $id = (int)$cat_cache[$id]['cat_parent_id']) {
        if (isset($seen[$id]) || !isset($cat_cache[$id]['cat_parent_id']) || !check_permission('auth_viewcat', $id)) {
            return null;
        }
        $seen[$id] = true;
    }
    if ($category && !check_permission('auth_viewimage', $category)) {
        return null;
    }

    return ['rank' => $metric, 'category' => $category];
}

function fourcmsGalleryDetailOrigin(array $input, string $mode, int $page): array
{
    global $user_info;

    $ranking = fourcmsGalleryRankingContext($input['from_rank'] ?? '', $input['from_rank_category'] ?? '0');
    $albumOriginSize = $mode === '' && $ranking === null
        ? fourcmsGalleryPageSize($input['from_album_size'] ?? null) : null;
    $albumQuery = $albumOriginSize !== null ? '&from_album_size=' . $albumOriginSize : '';
    $albumOrigin = null;
    if ($albumOriginSize !== null && ($input['mode'] ?? '') === '') {
        $albumCategory = fourcmsGalleryMediaId($input['from_album_category'] ?? null);
        $albumImage = fourcmsGalleryMediaId($input['from_album_image'] ?? null);
        if ($albumCategory !== null && $albumImage !== null && fourcmsGalleryCanBrowseAlbum($albumCategory)) {
            $albumOrigin = ['category' => $albumCategory, 'image' => $albumImage];
            $albumQuery .= '&from_album_category=' . $albumCategory . '&from_album_image=' . $albumImage;
        }
    }
    $searchQuery = '';
    $searchPage = 0;
    $searchOriginSize = null;
    $searchOriginImage = null;
    $lightboxQuery = '';
    $lightboxPage = 0;
    $lightboxOriginSize = null;
    $lightboxOriginImage = null;
    if ($mode === 'search' && (isset($input['from_search_ref']) || isset($input['from_search_page']) || isset($input['from_search_size']))) {
        require_once ROOT_PATH . 'includes/fourcms-public-search.php';
        $reference = $input['from_search_ref'] ?? null;
        $originPage = filter_var($input['from_search_page'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);
        $originSize = fourcmsGalleryPageSize($input['from_search_size'] ?? null);
        if ($originPage !== false && $originSize !== null && fourcmsPublicSearchReferenceMatches($reference)) {
            $searchPage = $originPage;
            $searchOriginSize = $originSize;
            $searchOriginImage = fourcmsPublicSearchImageId($input['from_search_image'] ?? null);
            $searchQuery = fourcmsPublicSearchDetailQuery($originPage, $originSize, $reference)
                . ($searchOriginImage === null ? '' : '&from_search_image=' . $searchOriginImage);
        } else {
            $mode = '';
        }
    }
    if ($mode === 'lightbox') {
        if ($user_info['user_level'] < USER) {
            $mode = '';
        } elseif (isset($input['from_lightbox_page']) || isset($input['from_lightbox_size'])) {
            $originPage = filter_var($input['from_lightbox_page'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 2147483647],
            ]);
            $originSize = fourcmsGalleryPageSize($input['from_lightbox_size'] ?? null);
            if ($originPage !== false && $originSize !== null) {
                $lightboxPage = $originPage;
                $lightboxOriginSize = $originSize;
                $lightboxOriginImage = fourcmsGalleryMediaId($input['from_lightbox_image'] ?? null);
                $lightboxQuery = fourcmsLightboxDetailQuery($originPage, $originSize, $lightboxOriginImage);
            } else {
                $mode = '';
            }
        }
    }
    $rankingQuery = $ranking !== null ? '&from_rank=' . $ranking['rank'] : '';
    if ($ranking !== null && $ranking['category'] > 0) {
        $rankingQuery .= '&from_rank_category=' . $ranking['category'];
    }
    $homeShelf = null;
    if ($mode === '') {
        $homeShelf = match ($input['from_home'] ?? null) {
            'latest' => $ranking === null ? 'latest' : null,
            'popular' => $ranking === ['rank' => 'hits', 'category' => 0] ? 'popular' : null,
            'box' => $ranking === null ? 'box' : null,
            default => null,
        };
    }
    $rankingOriginImage = $ranking !== null && $mode === '' && ($input['mode'] ?? '') === '' && $homeShelf === null
        ? fourcmsGalleryMediaId($input['from_rank_image'] ?? null) : null;
    if ($rankingOriginImage !== null) {
        $rankingQuery .= '&from_rank_image=' . $rankingOriginImage;
    }
    $spotlightOrigin = $mode === '' && ($input['mode'] ?? '') === '' && $ranking === null && $homeShelf === null
        ? fourcmsGallerySpotlightId($input['from_spotlight'] ?? null) : null;
    $homeQuery = $spotlightOrigin !== null ? '&from_spotlight=' . $spotlightOrigin
        : ($homeShelf === null ? '' : '&from_home=' . $homeShelf);
    if ($homeShelf !== null || $spotlightOrigin !== null) {
        $albumOriginSize = null;
        $albumOrigin = null;
        $albumQuery = '';
    }
    $modeQuery = match ($mode) {
        'search' => '&mode=search' . $searchQuery,
        'lightbox' => '&mode=lightbox' . $lightboxQuery,
        default => '',
    };
    $query = ($page > 1 ? '&' . URL_PAGE . '=' . $page : '') . $albumQuery . $modeQuery . $rankingQuery . $homeQuery;

    return compact('mode', 'ranking', 'rankingQuery', 'rankingOriginImage', 'homeShelf', 'homeQuery', 'spotlightOrigin', 'albumOriginSize', 'albumOrigin', 'albumQuery', 'searchQuery',
        'searchPage', 'searchOriginSize', 'searchOriginImage', 'lightboxQuery', 'lightboxPage', 'lightboxOriginSize', 'lightboxOriginImage', 'query');
}

function fourcmsGalleryReturnOrigin(array $input): array
{
    $mode = match ($input['mode'] ?? '') {
        'search' => isset($input['from_search_ref']) ? 'search' : '',
        'lightbox' => isset($input['from_lightbox_page']) ? 'lightbox' : '',
        default => '',
    };
    $page = filter_var($input[URL_PAGE] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]) ?: 1;

    return fourcmsGalleryDetailOrigin($input, $mode, $page) + ['page' => $page];
}

function fourcmsGalleryHomeShelfPath(string $shelf): string
{
    return 'index.php#fourcms-gallery-' . $shelf;
}

function fourcmsGalleryHomeShelfLabel(string $shelf, string $language): string
{
    if ($shelf === 'latest') {
        return match ($language) {
            'deutsch' => 'Zurück zu den neuen Bildern',
            'spanish' => 'Volver a las imágenes nuevas',
            default => 'Back to new images',
        };
    }
    if ($shelf === 'box') {
        return match ($language) {
            'deutsch' => 'Zurück zur ausgewählten Box',
            'spanish' => 'Volver a la caja seleccionada',
            default => 'Back to selected categories',
        };
    }
    return match ($language) {
        'deutsch' => 'Zurück zu den Top-Bildern',
        'spanish' => 'Volver a las imágenes destacadas',
        default => 'Back to top images',
    };
}

function fourcmsGallerySpotlightId(mixed $value): ?int
{
    return fourcmsGalleryMediaId($value);
}

function fourcmsGallerySpotlightPath(int $id): string
{
    return 'index.php?feature=' . $id . '#fourcms-spotlight-return';
}

function fourcmsGallerySpotlightReturnLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Zurück zur Startseitenvorschau',
        'spanish' => 'Volver a la selección de portada',
        default => 'Back to featured media',
    };
}

function fourcmsGalleryDetailBrowseReturn(array $origin, string $language): array
{
    if ($origin['homeShelf'] !== null) {
        return [fourcmsGalleryHomeShelfPath($origin['homeShelf']), fourcmsGalleryHomeShelfLabel($origin['homeShelf'], $language)];
    }
    if ($origin['ranking'] !== null) {
        $label = match ($language) {
            'deutsch' => 'Zurück zu den Top-Bildern',
            'spanish' => 'Volver a la clasificación',
            default => 'Back to rankings',
        };
        return [fourcmsGalleryRankingReturnPath($origin['ranking'], $origin['rankingOriginImage']), $label];
    }
    if ($origin['spotlightOrigin'] !== null) {
        return [fourcmsGallerySpotlightPath($origin['spotlightOrigin']), fourcmsGallerySpotlightReturnLabel($language)];
    }
    if ($origin['albumOrigin'] !== null) {
        return [fourcmsGalleryAlbumCardPath($origin['albumOrigin'], $origin['page'], $origin['albumOriginSize']),
            fourcmsGalleryAlbumReturnLabel($language)];
    }
    return ['', ''];
}

function fourcmsGalleryMediaRecoveryTarget(array $input, string $language): array
{
    global $site_sess;

    $origin = fourcmsGalleryReturnOrigin($input);
    [$path, $label] = fourcmsGalleryDetailBrowseReturn($origin, $language);
    if ($path !== '') {
        return [$path, $label];
    }

    if ($origin['mode'] === 'lightbox') {
        $path = fourcmsLightboxPagePath($origin['lightboxPage'], $origin['lightboxOriginSize'], $origin['lightboxOriginImage']);
        return [$path . ($origin['lightboxOriginImage'] === null ? '#fourcms-lightbox-options' : ''), fourcmsLightboxReturnLabel($language)];
    }
    if ($origin['mode'] === 'search') {
        $path = 'search.php?show_result=1' . ($origin['searchPage'] > 1 ? '&' . URL_PAGE . '=' . $origin['searchPage'] : '')
            . fourcmsPublicSearchListQuery($origin['searchOriginSize'], $input['from_search_ref']);
        $path .= $origin['searchOriginImage'] === null ? '#fourcms-search-options'
            : fourcmsPublicSearchCardTarget($origin['searchOriginImage']);
        $criteria = json_decode((string) $site_sess->get_session_var('fourcms_search_form'), true);
        return [$path, fourcmsPublicSearchReturnLabel($language, is_array($criteria) && fourcmsPublicSearchIsNew($criteria))];
    }
    if (($input['mode'] ?? '') === 'search') {
        return ['search.php?search_expired=1#fourcms-search-options', match ($language) {
            'deutsch' => 'Zur Suche',
            'spanish' => 'Volver a la búsqueda',
            default => 'Back to search',
        }];
    }
    return ['index.php', match ($language) {
        'deutsch' => 'Zur Galerie',
        'spanish' => 'Volver a la galería',
        default => 'Back to gallery',
    }];
}

function fourcmsGalleryUnavailableDetail(array $input): never
{
    global $config, $site_sess, $site_template;
    // The upstream footer normally runs at page scope and needs its request state here.
    global $site_db, $start_time, $do_gzip_compress, $HTTP_SERVER_VARS;

    $language = $config['language_dir'];
    $title = match ($language) {
        'deutsch' => 'Medium nicht verfügbar',
        'spanish' => 'Archivo no disponible',
        default => 'Media unavailable',
    };
    [$path, $label] = fourcmsGalleryMediaRecoveryTarget($input, $language);

    http_response_code(404);
    header('Cache-Control: private, no-store');
    $site_template->register_vars([
        'prepend_head_title' => $title . ' · ',
        'fourcms_detail_unavailable_title' => $title,
        'fourcms_detail_unavailable_href' => htmlspecialchars($site_sess->url(ROOT_PATH . $path, '&'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'fourcms_detail_unavailable_label' => $label,
        'fourcms_gallery_trail' => fourcmsGalleryTrail($title),
    ]);
    $site_template->print_template($site_template->parse_template('fourcms_gallery_detail_unavailable'));
    require ROOT_PATH . 'includes/page_footer.php';
    exit;
}

if (($main_template ?? '') === 'details') {
    $detailOrigin = fourcmsGalleryDetailOrigin($_GET, $mode, (int)$page);
    [
        'mode' => $mode,
        'ranking' => $ranking,
        'rankingQuery' => $fourcmsRankingQuery,
        'rankingOriginImage' => $fourcmsRankingOriginImage,
        'homeShelf' => $fourcmsHomeShelf,
        'homeQuery' => $fourcmsHomeQuery,
        'spotlightOrigin' => $fourcmsSpotlightOrigin,
        'albumOriginSize' => $fourcmsAlbumOriginSize,
        'albumOrigin' => $fourcmsAlbumOrigin,
        'albumQuery' => $fourcmsAlbumQuery,
        'searchQuery' => $fourcmsSearchQuery,
        'searchPage' => $fourcmsSearchPage,
        'searchOriginSize' => $fourcmsSearchOriginSize,
        'searchOriginImage' => $fourcmsSearchOriginImage,
        'lightboxQuery' => $fourcmsLightboxQuery,
        'lightboxPage' => $fourcmsLightboxPage,
        'lightboxOriginSize' => $fourcmsLightboxOriginSize,
        'lightboxOriginImage' => $fourcmsLightboxOriginImage,
        'query' => $fourcmsDetailOriginQuery,
    ] = $detailOrigin;
    $detailQuery = '?' . URL_IMAGE_ID . '=' . (int)$image_id . $fourcmsDetailOriginQuery;
    [$returnPath, $returnLabel] = fourcmsGalleryDetailBrowseReturn($detailOrigin + ['page' => (int)$page], $config['language_dir']);
    $returnUrl = $returnPath === '' ? '' : htmlspecialchars($site_sess->url(ROOT_PATH . $returnPath, '&'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $fourcmsHomeReturn = $fourcmsHomeShelf === null ? '' : $returnUrl;
    $fourcmsRankingTrail = $ranking === null ? null : $ranking + ['url' => $returnUrl];
    $site_template->register_vars([
        'fourcms_gallery_ranking_return' => $ranking === null ? '' : $returnUrl,
        'fourcms_gallery_list_return' => $ranking === null ? $returnUrl : '',
        'fourcms_gallery_list_return_class' => $fourcmsAlbumOrigin === null ? 'fourcms-detail-search-return' : 'fourcms-detail-album-return',
        'fourcms_gallery_list_return_label' => $returnLabel,
        'fourcms_gallery_detail_action' => htmlspecialchars($site_sess->url(ROOT_PATH . 'details.php' . $detailQuery, '&'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        'fourcms_gallery_postcard_action' => fourcmsGalleryDetailAction(
            $site_sess->url(ROOT_PATH . 'postcards.php' . $detailQuery, '&'),
            fourcmsGalleryDetailLabels($config['language_dir'])['postcard'],
        ),
        'fourcms_gallery_ranking_return_label' => $returnLabel,
    ]);
    unset($detailOrigin, $ranking, $returnPath, $returnLabel, $returnUrl, $detailQuery);
}

$galleryFeedCopy = match ($config['language_dir'] ?? '') {
    'deutsch' => [
        'Neue Bilder abonnieren', 'Neue Bilder dieses Albums abonnieren', 'Kommentare zu diesem Bild abonnieren',
        'Feed-Adresse kopieren', 'Feed-Adresse kopiert.', 'Kopiere diese Feed-Adresse manuell.',
    ],
    'spanish' => [
        'Suscribirse a las imágenes nuevas', 'Suscribirse a las imágenes nuevas de este álbum',
        'Suscribirse a los comentarios de esta imagen', 'Copiar dirección del feed',
        'Dirección del feed copiada.', 'Copia esta dirección del feed manualmente.',
    ],
    default => [
        'Subscribe to new images', 'Subscribe to new images in this album', 'Subscribe to comments on this image',
        'Copy feed address', 'Feed address copied.', 'Copy this feed address manually.',
    ],
};
$galleryFeedScope = match ($main_template ?? '') {
    'details' => 2,
    'categories' => 1,
    default => 0,
};
$site_template->register_vars([
    'fourcms_gallery_rss_locale' => empty($l) ? '' : '&amp;l=' . rawurlencode($l),
    'fourcms_gallery_rss_label' => $galleryFeedCopy[$galleryFeedScope],
    'fourcms_gallery_rss_copy' => $galleryFeedCopy[3],
    'fourcms_gallery_rss_copied' => $galleryFeedCopy[4],
    'fourcms_gallery_rss_manual' => $galleryFeedCopy[5],
]);
unset($galleryFeedCopy, $galleryFeedScope);
$fourcmsHomePageSize = defined('MAIN_SCRIPT') && basename(MAIN_SCRIPT) === 'index.php' && ($main_template ?? '') === 'home';
$fourcmsPageSizeCopy = match ($config['language_dir'] ?? '') {
    'deutsch' => ['Medien pro Seite in Listen', 'Für Listen übernehmen', 'Seitengröße für Listen übernommen: %d.',
        'Diese Seitengröße konnte nicht übernommen werden. Für Listen gilt weiterhin %d.'],
    'spanish' => ['Archivos por página en las listas', 'Aplicar a las listas', 'Tamaño aplicado a las listas: %d por página.',
        'No se pudo aplicar ese tamaño. Las listas siguen usando %d por página.'],
    default => ['Media per page in lists', 'Apply to lists', 'Page size applied to lists: %d.',
        'That page size could not be applied. Lists still use %d per page.'],
};
$site_template->register_vars([
    'fourcms_gallery_size_label' => $fourcmsHomePageSize ? $fourcmsPageSizeCopy[0] : $lang['images_per_page'],
    'fourcms_feature_return' => false,
    'fourcms_feature_unavailable' => '',
    'fourcms_gallery_size_return' => $fourcmsHomePageSize ? '#fourcms-home-page-size' : '',
    'fourcms_gallery_home_size_panel' => '',
    'fourcms_gallery_home_size_status' => '',
    'fourcms_gallery_home_size_error' => '',
]);
$site_template->register_vars(match ($config['language_dir'] ?? '') {
    'deutsch' => [
        'fourcms_gallery_footer_label' => 'Galerie im Überblick',
        'fourcms_gallery_back_top' => 'Nach oben',
        'fourcms_gallery_community_credit' => 'Inoffizielle Community-Erweiterung für 4images',
        'fourcms_gallery_open_category' => 'Öffnen',
        'fourcms_gallery_apply_size' => $fourcmsHomePageSize ? $fourcmsPageSizeCopy[1] : 'Übernehmen',
    ],
    'spanish' => [
        'fourcms_gallery_footer_label' => 'Explorar la galería',
        'fourcms_gallery_back_top' => 'Volver arriba',
        'fourcms_gallery_community_credit' => 'Extensión no oficial de la comunidad para 4images',
        'fourcms_gallery_open_category' => 'Abrir',
        'fourcms_gallery_apply_size' => $fourcmsHomePageSize ? $fourcmsPageSizeCopy[1] : 'Aplicar',
    ],
    default => [
        'fourcms_gallery_footer_label' => 'Browse the gallery',
        'fourcms_gallery_back_top' => 'Back to top',
        'fourcms_gallery_community_credit' => 'Unofficial community extension for 4images',
        'fourcms_gallery_open_category' => 'Open',
        'fourcms_gallery_apply_size' => $fourcmsHomePageSize ? $fourcmsPageSizeCopy[1] : 'Apply',
    ],
});

function fourcmsGalleryCategoryNavigation(array $categories, array $children, int $current, int $selected, callable $categoryUrl, string $openLabel, string $moreLabel): array
{
    $currentTrail = [];
    for ($id = $current; isset($categories[$id]) && !isset($currentTrail[$id]); $id = (int) $categories[$id]['cat_parent_id']) {
        $currentTrail[$id] = true;
    }

    $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    $openLabel = $escape($openLabel);
    // Collect only the two nearby levels and roots during the permission-filtered walk.
    $parentId = (int) ($categories[$current]['cat_parent_id'] ?? 0);
    $groups = array_fill_keys([0, $current, $parentId], []);
    $headings = [];
    $visited = [];
    $options = [];
    $branch = static function (int $parent, string $parentPath) use (
        &$branch, &$visited, &$groups, &$headings, &$options, $children, $categories,
        $current, $selected, $currentTrail, $categoryUrl, $openLabel, $escape
    ): string {
        $items = '';
        foreach ($children[$parent] ?? [] as $child) {
            $id = (int) $child;
            if ($id < 1 || isset($visited[$id]) || !isset($categories[$id]) || !check_permission('auth_viewcat', $id)) {
                continue;
            }
            $visited[$id] = true;
            $name = strtr($escape($categories[$id]['cat_name']), ['{' => '&#123;', '}' => '&#125;']);
            $href = $escape($categoryUrl($id));
            $active = $id === $current ? ' aria-current="page"' : '';
            $link = '<a href="' . $href . '"' . $active . '>' . $name . '</a>';
            $path = $parentPath === '' ? $name : $parentPath . ' › ' . $name;
            $options[] = '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . $path . '</option>';
            if (isset($groups[$parent])) {
                $groups[$parent][$id] = '<li>' . $link . '</li>';
            }
            if (isset($groups[$id])) {
                $headings[$id] = $id === $current ? $name : $link;
            }
            $nested = $branch($id, $path);
            if ($nested === '') {
                $items .= '<li>' . $link . '</li>';
                continue;
            }

            $open = isset($currentTrail[$id]) ? ' open' : '';
            $items .= '<li><details class="fourcms-gallery-category-branch"' . $open . '>'
                . '<summary>' . $name . '</summary><ul><li><a href="' . $href . '"' . $active
                . ' aria-label="' . $name . ' · ' . $openLabel . '">' . $openLabel . '</a></li>'
                . $nested . '</ul></details></li>';
        }
        return $items;
    };

    $items = $branch(0, '');
    $list = static function (array $links) use ($moreLabel, $escape, $current): string {
        if (!$links) {
            return '';
        }
        $html = '<ul>' . implode('', array_slice($links, 0, 8)) . '</ul>';
        $extra = array_slice($links, 8, null, true);
        if ($extra) {
            $open = isset($extra[$current]) ? ' open' : '';
            $html .= '<details' . $open . '><summary>' . $escape($moreLabel) . ' (' . count($extra) . ')</summary><ul>'
                . implode('', $extra) . '</ul></details>';
        }
        return $html;
    };
    $nearby = '';
    if (isset($headings[$current])) {
        $group = $groups[$current] ? $current : $parentId;
        if ($group > 0 && isset($headings[$group])) {
            $links = $groups[$group];
            unset($links[$current]);
            if ($links || !isset($groups[0][$group])) {
                $nearby = '<div class="fourcms-footer-albums"><h2>' . $headings[$group] . '</h2>'
                    . $list($links) . '</div>';
            }
        }
    }
    return [
        'fourcms_gallery_category_navigation' => $items === '' ? '' : '<ul class="fourcms-gallery-category-tree">' . $items . '</ul>',
        'fourcms_gallery_category_options' => implode('', $options),
        'fourcms_footer_roots' => $list($groups[0]),
        'fourcms_footer_nearby' => $nearby,
    ];
}

$galleryOpenAlbum = match ($config['language_dir'] ?? '') {
    'deutsch' => 'Album öffnen',
    'spanish' => 'Abrir álbum',
    default => 'Open album',
};
$galleryCurrentAlbum = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'categories.php' ? (int) ($cat_id ?? 0) : 0;
$gallerySelectedAlbum = ($main_template ?? '') === 'search' ? ($form_values['category'] ?? 0) : ($cat_id ?? 0);
$site_template->register_vars(fourcmsGalleryCategoryNavigation(
    $cat_cache ?? [],
    $cat_parent_cache ?? [],
    $galleryCurrentAlbum,
    (int) $gallerySelectedAlbum,
    static fn (int $id): string => $site_sess->url(ROOT_PATH . 'categories.php?' . URL_CAT_ID . '=' . $id),
    $galleryOpenAlbum,
    match ($config['language_dir'] ?? '') {
        'deutsch' => 'Weitere Kategorien',
        'spanish' => 'Más categorías',
        default => 'More categories',
    },
));
unset($galleryOpenAlbum, $galleryCurrentAlbum, $gallerySelectedAlbum);

$site_template->register_vars(array_combine(
    ['fourcms_album_filter', 'fourcms_album_clear', 'fourcms_album_matches', 'fourcms_album_empty'],
    match ($config['language_dir'] ?? '') {
        'deutsch' => ['Kategorien durchsuchen', 'Filter löschen', 'Treffer', 'Keine passende Kategorie gefunden.'],
        'spanish' => ['Buscar categorías', 'Borrar filtro', 'Resultados', 'No se encontraron categorías.'],
        default => ['Find categories', 'Clear filter', 'Matches', 'No matching categories.'],
    },
));

$site_template->register_vars(array_combine(
    ['fourcms_view_label', 'fourcms_view_grid', 'fourcms_view_list', 'fourcms_view_full'],
    match ($config['language_dir'] ?? '') {
        'deutsch' => ['Bildansicht', 'Raster', 'Kompakte Liste', 'Große Vorschau mit Angaben'],
        'spanish' => ['Vista de imágenes', 'Cuadrícula', 'Lista compacta', 'Vista previa grande con datos'],
        default => ['Image view', 'Grid', 'Compact list', 'Large previews with details'],
    },
));

function fourcmsGalleryDetailLabels(string $language): array
{
    $keys = ['information', 'navigation', 'score', 'refresh', 'captcha_help', 'save', 'remove', 'postcard', 'download'];
    $labels = match ($language) {
        'deutsch' => ['Bilddetails', 'Bildnavigation', 'Punkte', 'Neues Prüfzeichen', 'Gib die Zeichen aus dem Bild ein.', 'Merken', 'Aus Merkliste entfernen', 'E-Card senden', 'Herunterladen'],
        'spanish' => ['Detalles de la imagen', 'Navegación de imágenes', 'Puntuación', 'Renovar la imagen de verificación', 'Escribe los caracteres de la imagen.', 'Añadir a la caja de luz', 'Quitar de la caja de luz', 'Enviar una postal', 'Descargar'],
        default => ['Image details', 'Image navigation', 'Score', 'Refresh verification image', 'Enter the characters shown in the image.', 'Add to lightbox', 'Remove from lightbox', 'Send an eCard', 'Download'],
    };
    [$yourRating, $unrated, $votes] = match ($language) {
        'deutsch' => ['Deine Bewertung', 'Noch keine Bewertungen', 'Stimmen'],
        'spanish' => ['Tu valoración', 'Sin valoraciones', 'Votos'],
        default => ['Your rating', 'No ratings yet', 'Votes'],
    };
    return array_combine($keys, $labels) + [
        'your_rating' => $yourRating, 'unrated' => $unrated, 'votes' => $votes,
        'previous' => match ($language) {
            'deutsch' => 'Vorheriges Medium',
            'spanish' => 'Contenido anterior',
            default => 'Previous item',
        },
        'next' => match ($language) {
            'deutsch' => 'Nächstes Medium',
            'spanish' => 'Siguiente contenido',
            default => 'Next item',
        },
        'exif' => match ($language) {
            'deutsch' => 'Aufnahmedaten',
            'spanish' => 'Datos de captura',
            default => 'Capture data',
        },
        'iptc' => match ($language) {
            'deutsch' => 'Redaktionelle Bilddaten',
            'spanish' => 'Datos editoriales de la imagen',
            default => 'Editorial image data',
        },
        'back_to_media' => match ($language) {
            'deutsch' => 'Zurück zum Medium',
            'spanish' => 'Volver al contenido multimedia',
            default => 'Back to media',
        },
        'comment_save_error' => match ($language) {
            'deutsch' => 'Der Kommentar konnte nicht gespeichert werden. Deine Eingaben sind noch im Formular.',
            'spanish' => 'No se pudo guardar el comentario. El formulario conserva lo que escribiste.',
            default => 'The comment could not be saved. Your draft is still in the form.',
        },
    ];
}

function fourcmsGalleryHasRated(int $imageId): bool
{
    global $site_sess, $session_info, $HTTP_COOKIE_VARS;
    $prefix = defined('COOKIE_NAME') ? COOKIE_NAME : '4images_';
    $recent = $HTTP_COOKIE_VARS[$prefix . 'rated'] ?? '';
    $current = $session_info['rated_imgs'] ?? $site_sess->get_session_var('rated_imgs');
    $id = (string) $imageId;
    return (is_string($current) && in_array($id, explode(' ', $current), true))
        || (is_string($recent) && in_array($id, explode(' ', stripslashes($recent)), true));
}

function fourcmsGallerySubmitRating(int $imageId, int $category, string $origin): never
{
    global $site_sess, $site_db, $HTTP_COOKIE_VARS;
    $score = $_POST['rating'] ?? null;
    $submittedId = $_POST['id'] ?? null;
    $valid = ($_GET[URL_IMAGE_ID] ?? null) === (string) $imageId
        && $submittedId === (string) $imageId && is_string($score)
        && preg_match('/\A[1-9][0-9]{0,2}\z/', $score) === 1 && (int) $score <= MAX_RATING;
    $outcome = match (true) {
        !check_permission('auth_vote', $category) => 'restricted',
        !$valid => 'invalid',
        fourcmsGalleryHasRated($imageId) => 'duplicate',
        default => '',
    };
    if ($outcome === '') {
        $previousErrorMode = $site_db->no_error;
        $site_db->no_error = 1;
        try {
            $outcome = update_image_rating($imageId, (int) $score) ? 'saved' : 'failed';
        } finally {
            $site_db->no_error = $previousErrorMode;
        }
    }

    if ($outcome === 'saved') {
        $previous = $site_sess->get_session_var('rated_imgs');
        $site_sess->set_session_var('rated_imgs', trim((is_string($previous) ? $previous : '') . ' ' . $imageId));
        $cookie = (defined('COOKIE_NAME') ? COOKIE_NAME : '4images_') . 'rated';
        $recent = $HTTP_COOKIE_VARS[$cookie] ?? '';
        $recent = is_string($recent) ? stripslashes($recent) : '';
        setcookie($cookie, trim($recent . ' ' . $imageId), time() + 345600, COOKIE_PATH, COOKIE_DOMAIN, COOKIE_SECURE);
    }

    $receipts = $site_sess->get_session_var('fourcms_rating_receipts');
    $receipts = is_array($receipts) ? $receipts : [];
    $key = bin2hex(random_bytes(12));
    $receipts[$key] = ['image' => $imageId, 'outcome' => $outcome, 'score' => $valid ? (int) $score : 0];
    $site_sess->set_session_var('fourcms_rating_receipts', array_slice($receipts, -6, null, true));
    $path = ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $imageId . $origin . '&rating_receipt=' . $key;
    header('Cache-Control: no-store');
    header('Location: ' . $site_sess->url($path, '&') . '#fourcms-gallery-rating', true, 303);
    exit;
}

function fourcmsGalleryRatingMessage(int $imageId, bool $alreadyRated): string
{
    global $site_sess, $config;
    $outcome = $alreadyRated ? 'duplicate' : '';
    $score = 0;
    $key = $_GET['rating_receipt'] ?? null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && is_string($key) && preg_match('/\A[a-f0-9]{24}\z/', $key) === 1) {
        $receipts = $site_sess->get_session_var('fourcms_rating_receipts');
        $receipt = is_array($receipts) ? ($receipts[$key] ?? []) : [];
        if (($receipt['image'] ?? null) === $imageId) {
            header('Cache-Control: no-store');
            $outcome = $receipt['outcome'];
            $score = $receipt['score'];
            unset($receipts[$key]);
            $site_sess->set_session_var('fourcms_rating_receipts', $receipts);
        }
    }
    $copy = match ($config['language_dir']) {
        'deutsch' => ['Du hast %d von %d Punkten vergeben.', 'Du hast dieses Medium bereits bewertet.',
            'Wähle eine Bewertung auf der angezeigten Skala.', 'Du darfst dieses Medium derzeit nicht bewerten.',
            'Die Bewertung konnte nicht gespeichert werden. Versuche es erneut.'],
        'spanish' => ['Has dado %d de %d puntos.', 'Ya has valorado este contenido.',
            'Elige una valoración de la escala que se muestra.', 'Ahora no puedes valorar este contenido.',
            'No se pudo guardar tu valoración. Inténtalo de nuevo.'],
        default => ['You gave this item %d out of %d.', 'You have already rated this item.',
            'Choose a rating on the displayed scale.', 'You do not currently have permission to rate this item.',
            'Your rating could not be saved. Try again.'],
    };
    [$saved, $duplicate, $invalid, $restricted, $failed] = $copy;
    return match ($outcome) {
        'saved' => sprintf($saved, $score, MAX_RATING),
        'duplicate' => $duplicate,
        'invalid' => $invalid,
        'restricted' => $restricted,
        'failed' => $failed,
        default => '',
    };
}

function fourcmsGalleryDetailAction(string $url, string $label, bool $newWindow = false): string
{
    $href = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    $text = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $target = $newWindow ? ' target="_blank" rel="noopener"' : '';
    return '<a class="fourcms-gallery-detail-action" href="' . $href . '"' . $target . '>' . $text . '</a>';
}

foreach (fourcmsGalleryDetailLabels($config['language_dir'] ?? '') as $galleryKey => $galleryLabel) {
    $site_template->register_vars('fourcms_gallery_detail_' . $galleryKey, $galleryLabel);
}
unset($galleryKey, $galleryLabel);

function fourcmsGalleryAlbumCards(mysqli_result $result, int $category, string $detailPage, ?int $returnImage): string
{
    return fourcmsGalleryCollectionCards($result, '', $detailPage . '&amp;from_album_category=' . $category, $returnImage);
}

function fourcmsGalleryGridPicture(string $image, int $id, int $category, string $name, array|false $size): string
{
    require_once ROOT_PATH . 'includes/fourcms-gallery-webp.php';
    return fourcmsWebpPicture($image, $id, $category, $name, $size);
}

function fourcmsGalleryCollectionCards(mysqli_result $result, string $mode, string $detailArgs, ?int $returnImage): string
{
    global $site_db, $site_template;

    $collection = $mode === 'lightbox' ? 'lightbox' : 'album';
    $cards = '<ul class="fourcms-gallery-grid" role="list">';
    while ($image = $site_db->fetch_array($result)) {
        $id = (int) $image['image_id'];
        show_image($image, $mode, 1, 0, $detailArgs . '&amp;from_' . $collection . '_image=' . $id);
        $attributes = '';
        if ($id === $returnImage) {
            $name = strtr(format_text($image['image_name'], 2), ['{' => '&#123;', '}' => '&#125;']);
            $attributes = ' id="fourcms-' . $collection . '-return" tabindex="-1" aria-label="' . $name . '"';
            $site_template->register_vars('fourcms_gallery_' . $collection . '_return_missing', '');
            if ($collection === 'album' && $id === ($site_template->val_cache['fourcms_lightbox_album_image'] ?? null)) {
                $site_template->register_vars([
                    'fourcms_lightbox_album_card_found' => true,
                    'fourcms_lightbox_album_title' => $name,
                ]);
            }
        }
        $cards .= '<li' . $attributes . '>' . $site_template->parse_template('thumbnail_bit') . '</li>';
    }
    return $cards . '</ul>';
}

function fourcmsGalleryCategoryLabels(string $language): array
{
    $keys = ['images', 'upload', 'pages', 'views', 'restricted_message', 'previous', 'next', 'page', 'summary', 'sections', 'empty_parent', 'return_missing', 'child_return_missing'];
    $labels = match ($language) {
        'deutsch' => ['Bilder', 'Bild hochladen', 'Kategorieseiten', 'Aufrufe', 'Du hast keine Berechtigung, Bilder in dieser Kategorie anzusehen.', 'Vorherige Seite', 'Nächste Seite', 'Seite %d', '%d insgesamt · Seite %d von %d · Angezeigt %s',
            'In diesem Album', 'Dieses Album enthält Unteralben. Öffne eines davon, um seine Inhalte anzusehen.', 'Dieses Bild steht nicht mehr auf dieser Albumseite.', 'Dieses Unteralbum ist hier nicht mehr verfügbar.'],
        'spanish' => ['Imágenes', 'Subir imagen', 'Páginas de la categoría', 'Visitas', 'No tienes permiso para ver las imágenes de esta categoría.', 'Página anterior', 'Página siguiente', 'Página %d', '%d en total · Página %d de %d · Mostradas %s',
            'En este álbum', 'Este álbum contiene subálbumes. Abre uno para ver su contenido.', 'Esta imagen ya no está en esta página del álbum.', 'Este subálbum ya no está disponible aquí.'],
        default => ['Images', 'Upload an image', 'Category pages', 'Views', 'You do not have permission to view images in this category.', 'Previous page', 'Next page', 'Page %d', '%d total · Page %d of %d · Showing %s',
            'In this album', 'This album contains subalbums. Open one to browse its contents.', 'This image is no longer on this album page.', 'This subalbum is no longer available here.'],
    };
    return array_combine($keys, $labels);
}

$galleryCategoryLabels = fourcmsGalleryCategoryLabels($config['language_dir'] ?? '');
foreach ($galleryCategoryLabels as $galleryKey => $galleryLabel) {
    $site_template->register_vars('fourcms_gallery_category_' . $galleryKey, $galleryLabel);
}

// GET forms replace the action's query, so keep the routing context in hidden inputs.
$galleryQuery = '';
if (!empty($l)) {
    $galleryQuery .= '<input type="hidden" name="l" value="' . htmlspecialchars($l, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
}
if ($site_sess->mode === 'get') {
    $galleryQuery .= '<input type="hidden" name="' . SESSION_NAME . '" value="'
        . htmlspecialchars($site_sess->session_id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
}
$site_template->register_vars([
    'fourcms_gallery_category_select' => $lang['select_category'],
    'fourcms_gallery_category_param' => URL_CAT_ID,
    'fourcms_gallery_category_query_fields' => $galleryQuery,
]);
unset($galleryCategoryLabels, $galleryKey, $galleryLabel, $galleryQuery);

// Only use a local thumbnail from an already authorized row. Never substitute the original.
function fourcmsGalleryLocalPreview(?array $row): string
{
    $file = (string)($row['image_thumb_file'] ?? '');
    $id = (int)($row['cat_id'] ?? 0);
    if ($id < 1 || $file === '' || basename($file) !== $file || !check_thumb_type($file)) {
        return '';
    }
    $path = get_file_path($file, 'thumb', $id, 0, 0, false);
    return $path ? htmlspecialchars(dirname($path) . '/' . rawurlencode($file), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '';
}

function fourcmsGalleryMediaType(string|false|null $extension): string
{
    return match ($extension) {
        'gif', 'jpg', 'jpeg', 'png' => 'image',
        'aif', 'au', 'mp3', 'wav' => 'audio',
        'avi', 'mov', 'mpg' => 'video',
        'zip' => 'archive',
        'mid', 'pdf', 'ppt', 'ra', 'rm', 'swf' => 'file',
        default => 'other',
    };
}

function fourcmsGalleryMediaPlaceholder(string|false|null $extension): string
{
    $type = fourcmsGalleryMediaType($extension);
    $path = match ($type) {
        'image' => 'M5 4h14a1 1 0 0 1 1 1v14H4V5a1 1 0 0 1 1-1ZM4 16l5-5 5 5 2-2 4 4M15 8h.01',
        'audio' => 'M3 9v6m4-8v10m5-13v16m5-13v10m4-8v6',
        'video' => 'M4 5h16v14H4zM10 9l5 3-5 3z',
        'archive' => 'M4 8h16v12H4zM3 4h18v4H3zM10 12h4',
        default => 'M13 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9zM13 3v6h6M8 13h8m-8 4h6',
    };

    return '<span class="fourcms-media-placeholder" data-media-type="' . $type . '" aria-hidden="true">'
        . '<span class="fourcms-media-symbol">'
        . '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" '
        . 'stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="' . $path . '"/></svg>'
        . '</span></span>';
}

function fourcmsGalleryNeighborPreview(?array $row): string
{
    if ($row === null) {
        return '';
    }

    $src = fourcmsGalleryLocalPreview($row);
    if ($src !== '') {
        return '<img src="' . $src . '" width="80" height="80" loading="lazy" alt="">';
    }

    return fourcmsGalleryMediaPlaceholder(get_file_extension((string) ($row['image_media_file'] ?? '')));
}

function fourcmsGalleryNewMediaCutoff(): int
{
    global $config;

    return time() - 86400 * (int) $config['new_cutoff'];
}

function fourcmsGalleryNewestOrder(string $tablePrefix = ''): string
{
    return $tablePrefix . 'image_date DESC, ' . $tablePrefix . 'image_id DESC';
}

function fourcmsGalleryHomeLatestLimit(): int
{
    global $config;

    return max(1, min(12, (int) $config['image_cells'] * (int) $config['default_image_rows']));
}

function fourcmsGalleryFeatureExcerpt(string $description): string
{
    $description = preg_replace('~<(script|style)\b[^>]*>.*?(?:</\1\s*>|\z)~is', ' ', $description) ?? '';
    $description = preg_replace('~<br\s*/?>|</(?:p|div|li|h[1-6])>~i', ' ', $description) ?? '';
    $text = html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/[\p{Z}\s]+/u', ' ', $text) ?? '');

    // Keep an intact grapheme at the limit and prefer a nearby word boundary.
    if (preg_match('/\A((?:\X){150})(?=\X)/u', $text, $match)) {
        $excerpt = $match[1];
        if (preg_match('/\A((?:\X){115,150})\s/u', $excerpt, $word)) {
            $excerpt = $word[1];
        }
        $text = rtrim($excerpt) . '…';
    }

    return strtr(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), [
        '{' => '&#123;', '}' => '&#125;',
    ]);
}

function fourcmsGalleryMediaPresentation(string $filename, string $description = ''): array
{
    global $config;

    $extension = get_file_extension($filename);
    $kind = fourcmsGalleryMediaType($extension);
    [$audio, $video, $actions] = match ($config['language_dir']) {
        'deutsch' => ['Audio', 'Video', ['image' => 'Bilddetails', 'audio' => 'Audiodetails', 'video' => 'Videodetails', 'file' => 'Dateidetails', 'other' => 'Details ansehen']],
        'spanish' => ['Audio', 'Vídeo', ['image' => 'Detalles de la imagen', 'audio' => 'Detalles del audio', 'video' => 'Detalles del vídeo', 'file' => 'Detalles del archivo', 'other' => 'Ver detalles']],
        default => ['Audio', 'Video', ['image' => 'Image details', 'audio' => 'Audio details', 'video' => 'Video details', 'file' => 'File details', 'other' => 'View details']],
    };
    $badge = match ($kind) {
        'audio' => $audio,
        'video' => $video,
        'file', 'archive' => strtoupper($extension),
        default => '',
    };
    $home = defined('MAIN_SCRIPT') && basename(MAIN_SCRIPT) === 'index.php';
    return [
        'fourcms_gallery_media_kind' => $badge,
        'fourcms_gallery_feature_action' => $home ? $actions[$kind === 'archive' ? 'file' : $kind] : '',
        'fourcms_gallery_feature_excerpt' => $home && $description !== '' ? fourcmsGalleryFeatureExcerpt($description) : '',
    ];
}

function fourcmsGalleryMissingLocalOriginal(string $filename, int $category): bool
{
    if ($filename === '') {
        return true;
    }
    if ($category < 1 || basename($filename) !== $filename || str_contains($filename, '\\')) {
        return false;
    }

    return !is_file(MEDIA_PATH . '/' . $category . '/' . $filename);
}

function fourcmsGalleryMediaTemplate(string $extension): ?string
{
    global $site_template;

    foreach ($extension === 'jpeg' ? ['jpeg', 'jpg'] : [$extension] as $format) {
        if (!preg_match('/\A[a-z0-9][a-z0-9_-]*\z/', $format)) {
            continue;
        }
        $template = 'media/' . $format;
        $path = $site_template->template_path . '/' . $template . '.' . $site_template->template_extension;
        if (isset($site_template->template_cache[$template]) || (is_file($path) && is_readable($path) && filesize($path) > 0)) {
            return $template;
        }
    }
    return null;
}

function fourcmsGalleryRegisterFilePreview(?string $extension, int $category, string $previewFile, ?string $problem = null): void
{
    global $config, $site_template;

    $problem ??= $extension === null ? 'missing' : null;
    $kind = $problem !== null ? 'unavailable' : match ($extension) {
        'pdf', 'ppt' => 'document',
        'zip' => 'archive',
        'mid', 'ra', 'rm', 'swf' => 'legacy',
        default => null,
    };
    if ($kind === null) {
        return;
    }

    $labels = match ($config['language_dir']) {
        'deutsch' => [
            'document' => 'Dokument', 'archive' => 'Archiv', 'legacy' => 'Älteres Medienformat',
            'unavailable' => 'Vorschau nicht verfügbar', 'missing' => 'Die Mediendatei konnte nicht geladen werden.',
            'format' => 'Für dieses Format ist keine Vorschau eingerichtet.',
            'disabled' => 'Für dieses Format ist die Vorschau deaktiviert.',
            'download' => 'Diese Datei kannst du herunterladen.', 'restricted' => 'Für diese Datei ist kein Download verfügbar.',
        ],
        'spanish' => [
            'document' => 'Documento', 'archive' => 'Archivo comprimido', 'legacy' => 'Formato multimedia antiguo',
            'unavailable' => 'Vista previa no disponible', 'missing' => 'No se pudo cargar el archivo multimedia.',
            'format' => 'No hay una vista previa configurada para este formato.',
            'disabled' => 'La vista previa de este formato está desactivada.',
            'download' => 'Puedes descargar este archivo.', 'restricted' => 'La descarga de este archivo no está disponible.',
        ],
        default => [
            'document' => 'Document', 'archive' => 'Archive', 'legacy' => 'Legacy media format',
            'unavailable' => 'Preview unavailable', 'missing' => 'The media file could not be loaded.',
            'format' => 'No preview is configured for this format.',
            'disabled' => 'Preview is disabled for this format.',
            'download' => 'You can download this file.', 'restricted' => 'This file is unavailable for download.',
        ],
    };
    $format = $extension !== null && preg_match('/\A[a-z0-9]{1,12}\z/', $extension) ? strtoupper($extension) : '';
    $site_template->register_vars([
        'fourcms_file_format' => $format,
        'fourcms_file_title' => $labels[$kind],
        'fourcms_file_message' => $problem === null ? '' : $labels[$problem],
        'fourcms_file_download' => $labels['download'],
        'fourcms_file_no_download' => $labels['restricted'],
        'fourcms_file_placeholder' => fourcmsGalleryMediaPlaceholder($extension),
        'fourcms_file_thumbnail' => fourcmsGalleryLocalPreview(['cat_id' => $category, 'image_thumb_file' => $previewFile]),
        'iptc_info' => '',
        'exif_info' => '',
    ]);
}

function fourcmsGalleryAlbumCardLabel(int $count, bool $canViewMedia): string
{
    global $config;
    [$restricted, $single, $multiple] = match ($config['language_dir']) {
        'deutsch' => ['Medien beschränkt', '%d Medium', '%d Medien'],
        'spanish' => ['Archivos restringidos', '%d archivo', '%d archivos'],
        default => ['Restricted media', '%d media item', '%d media items'],
    };
    if (!$canViewMedia && $count === 0) {
        return $restricted;
    }
    return sprintf($count === 1 ? $single : $multiple, $count);
}

function fourcmsGalleryAlbumCardChildren(int $parent, array $children, int $limit): string
{
    global $cat_cache, $config, $site_sess;
    if (!$children) {
        return '';
    }
    $albumUrl = static fn(int $id): string => htmlspecialchars(
        $site_sess->url(ROOT_PATH . 'categories.php?' . URL_CAT_ID . '=' . $id, '&'),
        ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false
    );
    $links = '';
    foreach (array_slice($children, 0, $limit) as $child) {
        $links .= '<li><a href="' . $albumUrl($child) . '">' . format_text($cat_cache[$child]['cat_name'], 2) . '</a></li>';
    }
    $remaining = count($children) - $limit;
    if ($remaining > 0) {
        [$single, $multiple] = match ($config['language_dir']) {
            'deutsch' => ['%d weitere Unterkategorie', '%d weitere Unterkategorien'],
            'spanish' => ['%d subcategoría más', '%d subcategorías más'],
            default => ['%d more subcategory', '%d more subcategories'],
        };
        $label = sprintf($remaining === 1 ? $single : $multiple, $remaining);
        $links .= '<li><a class="fourcms-category-more" href="' . $albumUrl($parent) . '#fourcms-category-children" aria-label="'
            . $label . ' · ' . format_text($cat_cache[$parent]['cat_name'], 2) . '">' . $label . '</a></li>';
    }
    return '<ul class="fourcms-gallery-category-sub" role="list">' . $links . '</ul>';
}

// Resolve one local preview per displayed branch including nested albums.
function fourcmsGalleryCovers(array $roots, array $children): array
{
    global $site_db;

    $owners = [];
    $visited = [];
    foreach ($roots as $root) {
        $pending = [(int)$root];
        while ($pending) {
            $id = array_pop($pending);
            if ($id < 1 || isset($visited[$id]) || !check_permission('auth_viewcat', $id)) {
                continue;
            }
            $visited[$id] = true;
            if (check_permission('auth_viewimage', $id)) {
                $owners[$id] = (int)$root;
            }
            foreach ($children[$id] ?? [] as $child) {
                $pending[] = (int)$child;
            }
        }
    }
    if (!$owners) {
        return [];
    }

    $table = IMAGES_TABLE;
    $covers = [];
    $pending = $owners;
    $skipped = [];
    // Retry only missing previews, in batches. Bound work even for broken media libraries.
    for ($attempt = 0; $pending && $attempt < 4; ++$attempt) {
        $ids = implode(',', array_keys($pending));
        $exclude = $skipped ? ' AND image_id NOT IN (' . implode(',', $skipped) . ')' : '';
        $result = $site_db->query("SELECT i.image_id, i.cat_id, i.image_thumb_file FROM $table i
            JOIN (SELECT MAX(image_id) AS image_id FROM $table
                  WHERE image_active = 1 AND image_thumb_file <> '' AND cat_id IN ($ids) $exclude
                  GROUP BY cat_id) latest ON latest.image_id = i.image_id
            ORDER BY i.image_id DESC");
        $pending = [];
        while ($row = $site_db->fetch_array($result)) {
            $id = (int)$row['cat_id'];
            $owner = $owners[$id];
            if (isset($covers[$owner])) {
                continue;
            }
            $preview = fourcmsGalleryLocalPreview($row);
            if ($preview !== '') {
                $covers[$owner] = $preview;
            } else {
                $skipped[] = (int)$row['image_id'];
                $pending[$id] = $owner;
            }
        }
        $site_db->free_result($result);
        $pending = array_filter($pending, static fn(int $owner): bool => !isset($covers[$owner]));
    }
    return $covers;
}

function fourcmsGalleryFormEscape(string $text): string
{
    return strtr(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), ['{' => '&#123;', '}' => '&#125;']);
}

function fourcmsGalleryFieldFeedback(string $id, string $message, string $help = ''): array
{
    $descriptions = $help;
    $attributes = $feedback = '';
    if ($message !== '') {
        $errorId = $id . '-error';
        $descriptions = trim($descriptions . ' ' . $errorId);
        $attributes = ' aria-invalid="true"';
        $feedback = '<small class="fourcms-account-field-error" id="' . fourcmsGalleryFormEscape($errorId) . '">'
            . fourcmsGalleryFormEscape($message) . '</small>';
    }
    if ($descriptions !== '') {
        $attributes .= ' aria-describedby="' . fourcmsGalleryFormEscape($descriptions) . '"';
    }
    return [$attributes, $feedback];
}

function fourcmsGalleryCommentFormFeedback(array $errors): array
{
    $fields = [
        'user_name' => 'fourcms-gallery-comment-name',
        'comment_headline' => 'fourcms-gallery-comment-headline',
        'comment_text' => 'fourcms-gallery-comment-text',
        'captcha' => 'captcha_input',
        'guest_comment_answer' => 'fourcms-guest-comment-answer',
    ];
    $vars = [];
    foreach ($fields as $field => $id) {
        [$attributes, $message] = fourcmsGalleryFieldFeedback(
            $id, $errors[$field] ?? '', $field === 'captcha' ? 'fourcms-gallery-captcha-help' : '',
        );
        $vars['fourcms_comment_attributes_' . $field] = $attributes;
        $vars['fourcms_comment_error_' . $field] = $message;
    }

    $items = '';
    foreach (array_intersect_key($errors, $fields) as $field => $error) {
        $items .= '<li><a href="#' . $fields[$field] . '">' . fourcmsGalleryFormEscape($error) . '</a></li>';
    }
    $general = array_diff_key($errors, $fields);
    $vars['fourcms_comment_feedback'] = implode('<br>', array_map('fourcmsGalleryFormEscape', $general));
    $vars['fourcms_comment_feedback_links'] = $items === '' ? '' : '<ul>' . $items . '</ul>';
    return $vars;
}

function fourcmsGalleryDiscussion(int $count, bool $canPost): array
{
    global $lang;

    return [
        'fourcms_discussion_label' => rtrim($lang['comments'], ': '),
        'fourcms_comment_count' => (string)$count,
        'fourcms_has_comments' => $count > 0,
        'fourcms_no_comments' => $lang['no_comments'],
        'fourcms_jump_to_form' => $count > 0 && $canPost,
    ];
}

function fourcmsGalleryCommentComposer(string $language, bool $bbcode, bool $open, string $preview): array
{
    $labels = [
        'write' => ['Write a comment', 'Kommentar schreiben', 'Escribir un comentario'],
        'formatting_label' => ['Comment formatting', 'Kommentar formatieren', 'Formato del comentario'],
        'bold' => ['Bold', 'Fett', 'Negrita'],
        'italic' => ['Italic', 'Kursiv', 'Cursiva'],
        'link' => ['Link', 'Link', 'Enlace'],
        'more' => ['More', 'Mehr', 'Más'],
        'underline' => ['Underline', 'Unterstreichen', 'Subrayado'],
        'code' => ['Code', 'Code', 'Código'],
        'list' => ['List', 'Liste', 'Lista'],
        'image' => ['Image', 'Bild', 'Imagen'],
        'address' => ['Web address', 'Webadresse', 'Dirección web'],
        'insert' => ['Insert', 'Einfügen', 'Insertar'],
        'cancel' => ['Cancel', 'Abbrechen', 'Cancelar'],
        'address_error' => [
            'Enter a complete web address starting with https:// or http://.',
            'Gib eine vollständige Webadresse ein, die mit https:// oder http:// beginnt.',
            'Introduce una dirección completa que empiece por https:// o http://.',
        ],
        'preview' => ['Preview', 'Vorschau', 'Vista previa'],
    ];
    $locale = match ($language) {
        'deutsch' => 1,
        'spanish' => 2,
        default => 0,
    };
    $vars = [
        'fourcms_guest_comment_check_id' => '',
        'fourcms_guest_comment_question' => '',
        'fourcms_comment_formatting' => $bbcode,
        'fourcms_comment_open' => $open ? ' open' : '',
        'fourcms_comment_preview_document' => $preview,
    ];
    foreach ($labels as $key => $translations) {
        $vars['fourcms_comment_' . $key] = $translations[$locale];
    }
    return $vars;
}

function fourcmsGalleryCommentPreview(string $text): string
{
    global $config;

    $formatted = format_text($text, $config['html_comments'], $config['wordwrap_comments'],
        $config['bb_comments'], $config['bb_img_comments']);
    if (!class_exists(DOMDocument::class)) {
        return nl2br(fourcmsGalleryFormEscape($text));
    }

    $document = new DOMDocument('1.0', 'UTF-8');
    if (!$document->loadHTML('<!doctype html><meta charset="utf-8"><body>' . $formatted,
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
        return nl2br(fourcmsGalleryFormEscape($text));
    }
    $body = $document->getElementsByTagName('body')->item(0);
    $preview = $body ? fourcmsGalleryCommentPreviewMarkup($body) : '';
    if (trim(strip_tags($preview)) !== '') {
        return $preview;
    }
    return match ($config['language_dir']) {
        'deutsch' => 'Der Entwurf enthält keinen Text für die Vorschau.',
        'spanish' => 'El borrador no contiene texto para la vista previa.',
        default => 'The draft has no text to preview.',
    };
}

/** Rebuild the preview from inert formatting. The legacy formatter can permit arbitrary HTML. */
function fourcmsGalleryCommentPreviewMarkup(DOMNode $parent): string
{
    $markup = '';
    foreach ($parent->childNodes as $node) {
        if ($node instanceof DOMText) {
            $markup .= fourcmsGalleryFormEscape($node->data);
            continue;
        }
        if (!$node instanceof DOMElement) {
            continue;
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'template', 'svg', 'math'], true)) {
            continue;
        }
        $content = fourcmsGalleryCommentPreviewMarkup($node);
        if ($tag === 'br' || $tag === 'hr') {
            $markup .= '<' . $tag . '>';
        } elseif ($tag === 'a') {
            $url = trim($node->getAttribute('href'));
            $markup .= preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL)
                ? '<a href="' . fourcmsGalleryFormEscape($url) . '" target="_blank" rel="noopener noreferrer nofollow">'
                    . $content . '</a>'
                : $content;
        } elseif (in_array($tag, ['b', 'strong', 'i', 'em', 'u', 's', 'p', 'div', 'ul', 'ol', 'li',
            'pre', 'code', 'blockquote', 'sub', 'sup', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $type = $tag === 'ol' ? $node->getAttribute('type') : '';
            $attributes = in_array($type, ['1', 'a', 'A', 'i', 'I'], true) ? ' type="' . $type . '"' : '';
            $markup .= '<' . $tag . $attributes . '>' . $content . '</' . $tag . '>';
        } else {
            $markup .= $content;
        }
    }
    return $markup;
}

function fourcmsGalleryCommentDraft(array $values): array
{
    $draft = [];
    foreach (['user_name', 'comment_headline', 'comment_text'] as $name) {
        $value = $values[$name] ?? '';
        $draft[$name] = fourcmsGalleryFormEscape(is_string($value) ? stripslashes($value) : '');
    }
    return $draft;
}

function fourcmsGuestCommentCheck(int $imageId): array
{
    global $site_sess, $config;

    $checks = $site_sess->get_session_var('fourcms_guest_comment_checks');
    $checks = is_array($checks) ? $checks : [];
    $now = time();
    $checks = array_filter($checks, static fn(array $check): bool => $check['expires'] > $now);
    if (!isset($checks[$imageId])) {
        $checks[$imageId] = [
            'id' => bin2hex(random_bytes(16)),
            'left' => random_int(2, 9),
            'right' => random_int(2, 9),
            'expires' => $now + 600,
        ];
        $site_sess->set_session_var('fourcms_guest_comment_checks', array_slice($checks, -12, null, true));
    }
    $check = $checks[$imageId];
    $question = match ($config['language_dir']) {
        'deutsch' => 'Wie viel ist %d plus %d?',
        'spanish' => '¿Cuánto es %d más %d?',
        default => 'What is %d plus %d?',
    };
    return [
        'fourcms_guest_comment_check_id' => $check['id'],
        'fourcms_guest_comment_question' => sprintf($question, $check['left'], $check['right']),
    ];
}

function fourcmsVerifyGuestCommentCheck(int $imageId, mixed $id, mixed $answer): string
{
    global $site_sess, $config;

    $checks = $site_sess->get_session_var('fourcms_guest_comment_checks');
    $checks = is_array($checks) ? $checks : [];
    $check = $checks[$imageId] ?? null;
    if (!$check || !is_string($id) || !hash_equals($check['id'], $id)) {
        $expired = true;
    } else {
        unset($checks[$imageId]);
        $site_sess->set_session_var('fourcms_guest_comment_checks', $checks);
        $expired = $check['expires'] <= time();
        if (!$expired && is_string($answer) && trim($answer) === (string) ($check['left'] + $check['right'])) {
            return '';
        }
    }

    return match ($config['language_dir']) {
        'deutsch' => $expired
            ? 'Die Prüffrage ist abgelaufen. Beantworte die jetzt angezeigte Frage.'
            : 'Die Antwort war nicht richtig. Beantworte die neue Prüffrage.',
        'spanish' => $expired
            ? 'La pregunta ha caducado. Responde la que se muestra ahora.'
            : 'La respuesta no era correcta. Responde la nueva pregunta.',
        default => $expired
            ? 'The verification question expired. Answer the question now shown.'
            : 'The answer was incorrect. Answer the new verification question.',
    };
}

function fourcmsGalleryHomeRanks(array $config): array
{
    $rank = static function (string $key, int $default) use ($config): int {
        $value = $config[$key] ?? '';
        return is_numeric($value) ? max(0, min(5, (int) $value)) : $default;
    };
    return [
        'popular' => $rank('home_popular_order', 2),
        'latest' => $rank('home_latest_order', 3),
        'categories' => $rank('home_categories_order', 4),
        'box' => $rank('home_box_order', 0),
    ];
}

function fourcmsGalleryHomeBox(array $config, array $lang): array
{
    global $site_db;
    $ids = [];
    foreach (explode(',', (string) ($config['home_box_categories'] ?? '')) as $id) {
        if (preg_match('/\A[1-9][0-9]{0,9}\z/', trim($id)) === 1) {
            $ids[] = (int) $id;
        }
    }
    $ids = array_values(array_unique($ids));
    $title = trim((string) ($config['home_box_title'] ?? ''));
    if ($title === '') {
        $title = match ($config['language_dir'] ?? '') {
            'deutsch' => 'Bilder aus ausgewählten Kategorien',
            'spanish' => 'Imágenes de categorías seleccionadas',
            default => 'Images from selected categories',
        };
    }
    if ($ids === [] || !isset($site_db) || !is_object($site_db)) {
        return ['', $title];
    }
    $list = implode(',', $ids);
    $sql = 'SELECT i.*, c.cat_name, c.cat_parent_id, u.user_name FROM ' . IMAGES_TABLE . ' i'
        . ' INNER JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id'
        . ' LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = i.user_id'
        . ' WHERE i.image_active = 1 AND i.cat_id IN (' . $list . ')'
        . ' AND i.cat_id NOT IN (' . get_auth_cat_sql('auth_viewcat', 'NOTIN') . ')'
        . ' AND i.cat_id NOT IN (' . get_auth_cat_sql('auth_viewimage', 'NOTIN') . ')'
        . ' ORDER BY ' . (function_exists('fourcmsGalleryNewestOrder') ? fourcmsGalleryNewestOrder('i.') : 'i.image_date DESC')
        . ' LIMIT 8';
    $items = '';
    try {
        $result = $site_db->query($sql);
    } catch (Throwable) {
        return ['', $title];
    }
    while ($image = $site_db->fetch_array($result)) {
        show_image($image, '', 1, 0, '&amp;from_home=box', 'box');
        $items .= '<li>' . $GLOBALS['site_template']->parse_template('thumbnail_bit') . '</li>';
    }
    if ($items === '') {
        return ['', $title];
    }
    return ['<section class="fourcms-gallery-section" aria-labelledby="fourcms-gallery-box">'
        . '<div class="fourcms-gallery-section-heading"><h2 id="fourcms-gallery-box" tabindex="-1">'
        . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h2></div>'
        . '<ul class="fourcms-gallery-grid" role="list">' . $items . '</ul></section>', $title];
}

function fourcmsGalleryHomeSections($site_template, array $config, array $lang, string $newImages, array $labels, $site_sess): void
{
    $ranks = fourcmsGalleryHomeRanks($config);
    $popular = (string) ($site_template->val_cache['fourcms_gallery_popular_images'] ?? '');
    $categories = (string) ($site_template->val_cache['categories'] ?? '');
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $topUrl = $escape((string) $site_sess->url(ROOT_PATH . 'top.php'));
    $latestUrl = $escape((string) $site_sess->url(ROOT_PATH . 'search.php?search_new_images=1'));
    $popularLink = $escape((string) ($labels[1] ?? ''));
    $latestLink = $escape((string) ($labels[2] ?? ''));
    [$boxHtml, $boxTitle] = $ranks['box'] > 0 ? fourcmsGalleryHomeBox($config, $lang) : ['', ''];
    $blocks = [
        'popular' => [$ranks['popular'], $popular === '' ? '' :
            '<section class="fourcms-gallery-section" aria-labelledby="fourcms-gallery-popular">'
            . '<div class="fourcms-gallery-section-heading"><h2 id="fourcms-gallery-popular" tabindex="-1">'
            . $escape((string) ($lang['top_images'] ?? '')) . '</h2><a href="' . $topUrl . '" title="' . $popularLink
            . '"><span class="fourcms-shelf-label">' . $popularLink . '</span> <span aria-hidden="true">→</span></a></div>'
            . $popular . '</section>'],
        'latest' => [$ranks['latest'],
            '<section class="fourcms-gallery-section" aria-labelledby="fourcms-gallery-latest">'
            . '<div class="fourcms-gallery-section-heading"><h2 id="fourcms-gallery-latest" tabindex="-1">'
            . $escape((string) ($lang['new_images'] ?? '')) . '</h2><a href="' . $latestUrl . '" title="' . $latestLink
            . '"><span class="fourcms-shelf-label">' . $latestLink . '</span> <span aria-hidden="true">→</span></a></div>'
            . $newImages . '</section>'],
        'categories' => [$ranks['categories'], $categories === '' ? '' :
            '<section class="fourcms-gallery-section" aria-labelledby="fourcms-gallery-categories">'
            . '<h2 id="fourcms-gallery-categories">' . $escape((string) ($lang['categories'] ?? '')) . '</h2>'
            . $categories . '</section>'],
        'box' => [$ranks['box'], $boxHtml],
    ];
    $keys = array_keys($blocks);
    $base = array_flip($keys);
    usort($keys, static fn(string $a, string $b): int => ($blocks[$a][0] <=> $blocks[$b][0]) ?: ($base[$a] <=> $base[$b]));
    $html = '';
    foreach ($keys as $key) {
        if ($blocks[$key][0] > 0) {
            $html .= $blocks[$key][1];
        }
    }
    $site_template->register_vars([
        'fourcms_home_sections' => $html,
        'fourcms_home_show_popular' => $ranks['popular'] > 0 && $popular !== '',
        'fourcms_home_show_latest' => $ranks['latest'] > 0,
        'fourcms_home_show_categories' => $ranks['categories'] > 0 && $categories !== '',
        'fourcms_home_show_box' => $ranks['box'] > 0 && $boxHtml !== '',
        'fourcms_home_box_label' => htmlspecialchars($boxTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
    ]);
    $site_template->register_vars('fourcms_home_show_spotlight', (string) ($config['home_spotlight'] ?? '1') !== '0');
}
