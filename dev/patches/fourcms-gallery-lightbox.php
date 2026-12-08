<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

const FOURCMS_ZIP_ENTRY_MAX_BYTES = 64 * 1024 * 1024;

function fourcmsLightboxCategoryIds(bool $download = false): string
{
    global $cat_cache;
    $ids = [-1];
    foreach (array_keys($cat_cache) as $category) {
        $category = (int) $category;
        if ($category > 0 && check_permission('auth_viewcat', $category) && check_permission('auth_viewimage', $category)
            && (!$download || check_permission('auth_download', $category))) {
            $ids[] = $category;
        }
    }
    return implode(',', $ids);
}

function fourcmsLightboxLabels(string $language): array
{
    return match ($language) {
        'deutsch' => ['Seiten der Merkliste', 'Galerie ansehen', 'Merkliste'],
        'spanish' => ['Páginas de imágenes guardadas', 'Ver la galería', 'Favoritos'],
        default => ['Saved image pages', 'Browse the gallery', 'Lightbox'],
    };
}

function fourcmsDownloadZipLimit(): int
{
    $configured = ini_parse_quantity((string) ini_get('memory_limit'));
    // The existing ZIP encoder holds the source and compressed data in memory.
    return $configured > 0 ? min(FOURCMS_ZIP_ENTRY_MAX_BYTES, intdiv(max(0, $configured - memory_get_usage(true)), 4))
        : FOURCMS_ZIP_ENTRY_MAX_BYTES;
}

/** @param list<int> $ids
 *  @return list<array{id: int, path: string, name: string, remote: bool}>|null
 */
function fourcmsLightboxArchiveEntries(array $ids): ?array
{
    global $site_db;
    if ($ids === []) {
        return [];
    }
    $result = $site_db->query('SELECT image_id, cat_id, image_media_file, image_download_url FROM ' . IMAGES_TABLE
        . ' WHERE image_active = 1 AND image_id IN (' . implode(',', $ids) . ')'
        . ' AND cat_id IN (' . fourcmsLightboxCategoryIds(download: true) . ') ORDER BY image_id');
    if (!$result) {
        return null;
    }
    $entries = [];
    $limit = fourcmsDownloadZipLimit();
    while ($row = $site_db->fetch_array($result)) {
        $override = (string) $row['image_download_url'];
        $original = (string) $row['image_media_file'];
        if ($override !== '' && !is_remote_file($override) && !is_local_file($override)) {
            continue;
        }
        $path = $override !== '' ? $override : $original;
        $remote = (bool) is_remote($path);
        if ($remote && !is_remote_file($path)) {
            continue;
        }
        $name = $override !== '' ? basename($path) : ($remote ? get_basefile($path) : $original);
        if (!$remote) {
            if ($path === '') {
                continue;
            }
            if (!is_local_file($path)) {
                $path = MEDIA_PATH . '/' . (int) $row['cat_id'] . '/' . $path;
            }
            if (!is_file($path)) {
                $path = preg_replace('#/{2,}#', '/', get_document_root() . '/' . $path);
            }
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }
            $size = @filesize($path);
            if ($size === false || $size > $limit) {
                continue;
            }
        }
        $entries[] = ['id' => (int) $row['image_id'], 'path' => $path, 'name' => $name, 'remote' => $remote];
    }
    return $entries;
}

function fourcmsLightboxZipCopy(string $language, int $count, bool $hasRemote): array
{
    [$one, $many, $externalOnly, $externalNote] = match ($language) {
        'deutsch' => ['1 Bild als ZIP laden', '%d Bilder als ZIP laden', 'Externe Dateien als ZIP laden',
            'Externe Dateien kommen hinzu, soweit sie beim Download erreichbar sind.'],
        'spanish' => ['Descargar 1 imagen en ZIP', 'Descargar %d imágenes en ZIP', 'Descargar archivos externos en ZIP',
            'Los archivos externos se incluyen si están disponibles al descargar.'],
        default => ['Download 1 image as ZIP', 'Download %d images as ZIP', 'Download external files as ZIP',
            'External files are included when they are reachable at download time.'],
    };
    if ($hasRemote && $count > 0) {
        [$one, $many] = match ($language) {
            'deutsch' => ['1 lokales Bild als ZIP laden', '%d lokale Bilder als ZIP laden'],
            'spanish' => ['Descargar 1 imagen local en ZIP', 'Descargar %d imágenes locales en ZIP'],
            default => ['Download 1 local image as ZIP', 'Download %d local images as ZIP'],
        };
    }
    return [
        $count === 0 ? $externalOnly : ($count === 1 ? $one : sprintf($many, $count)),
        $hasRemote ? $externalNote : '',
    ];
}

function fourcmsLightboxReturnLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Zurück zur Merkliste',
        'spanish' => 'Volver a las imágenes guardadas',
        default => 'Back to lightbox',
    };
}

function fourcmsLightboxDetailQuery(int $page, int $size, ?int $imageId = null): string
{
    return '&from_lightbox_page=' . $page . '&from_lightbox_size=' . $size
        . ($imageId === null ? '' : '&from_lightbox_image=' . $imageId);
}

function fourcmsLightboxPagePath(int $page, int $size, ?int $imageId = null): string
{
    return 'lightbox.php?from_lightbox_size=' . $size . ($page > 1 ? '&' . URL_PAGE . '=' . $page : '')
        . ($imageId === null ? '' : '&return_image=' . $imageId . '#fourcms-lightbox-return');
}

function fourcmsLightboxReturnMissingLabel(string $language): string
{
    return match ($language) {
        'deutsch' => 'Dieses Bild steht nicht mehr auf dieser Seite der Merkliste.',
        'spanish' => 'Esta imagen ya no está en esta página de favoritos.',
        default => 'This image is no longer on this page of your lightbox.',
    };
}

function fourcmsLightboxVisibleCount(array $ids, string $categories): ?int
{
    global $site_db;
    if ($ids === []) {
        return 0;
    }
    $result = $site_db->query_firstrow('SELECT COUNT(image_id) AS images FROM ' . IMAGES_TABLE
        . ' WHERE image_active = 1 AND image_id IN (' . implode(',', $ids) . ') AND cat_id IN (' . $categories . ')');
    return isset($result['images']) ? (int) $result['images'] : null;
}

function fourcmsGalleryAlbumPagePath(int $category, int $page): string
{
    return 'categories.php?' . URL_CAT_ID . '=' . $category . ($page > 1 ? '&' . URL_PAGE . '=' . $page : '');
}

function fourcmsLightboxActionQuery(string $path): string
{
    global $mode, $fourcmsSearchQuery, $fourcmsLightboxQuery, $fourcmsRankingQuery, $fourcmsAlbumQuery, $perpage;
    global $fourcmsSearchReference, $fourcmsHomeQuery;

    if (str_starts_with($path, 'details.php?')) {
        $context = match ($mode) {
            'search' => 'mode=search' . ($fourcmsSearchQuery ?? ''),
            'lightbox' => 'mode=lightbox' . ($fourcmsLightboxQuery ?? ''),
            default => '',
        };
        return ltrim($context . ($fourcmsRankingQuery ?? '') . ($fourcmsAlbumQuery ?? '') . ($fourcmsHomeQuery ?? ''), '&');
    }
    if (str_starts_with($path, 'categories.php?')) {
        return 'from_album_size=' . (int)$perpage;
    }
    if (str_starts_with($path, 'search.php?') && isset($fourcmsSearchReference)
        && fourcmsPublicSearchReferenceMatches($fourcmsSearchReference)) {
        return ltrim(fourcmsPublicSearchListQuery((int)$perpage, $fourcmsSearchReference), '&');
    }
    if ($path === 'lightbox.php' || str_starts_with($path, 'lightbox.php?')) {
        return 'from_lightbox_size=' . (int)$perpage;
    }
    return '';
}

function fourcmsLightboxClearLabels(string $language): array
{
    return match ($language) {
        'deutsch' => [
            'Merkliste leeren',
            'Alle Einträge aus der Merkliste entfernen, auch derzeit nicht sichtbare? Die Originaldateien bleiben erhalten.',
        ],
        'spanish' => [
            'Vaciar caja de favoritos',
            '¿Quitar todos los favoritos, incluidos los que no están visibles? Se conservarán los archivos originales.',
        ],
        default => [
            'Clear lightbox',
            'Remove all entries from your lightbox, including any that are currently hidden? The original files will be kept.',
        ],
    };
}

function fourcmsLightboxEmptyNotice(string $language, bool $hasSaved): string
{
    // An unavailable selection may still be cleared. Keep item details private.
    return match ($language) {
        'deutsch' => $hasSaved
            ? 'Ihre gespeicherten Medien sind hier derzeit nicht sichtbar.'
            : 'Ihre Merkliste ist leer. Öffnen Sie ein Bild in der Galerie und wählen Sie „Merken“.',
        'spanish' => $hasSaved
            ? 'Sus favoritos no están visibles aquí en este momento.'
            : 'Su caja de favoritos está vacía. Abra un elemento en la galería y añádalo a sus favoritos.',
        default => $hasSaved
            ? 'Your saved items are not visible here right now.'
            : 'Your lightbox is empty. Open an item in the gallery and add it to your lightbox.',
    };
}

function fourcmsLightboxIds(string $ids): array
{
    $values = preg_split('/\s+/', trim($ids), -1, PREG_SPLIT_NO_EMPTY);
    $numbers = array_map('intval', array_filter($values, 'ctype_digit'));
    return array_values(array_unique(array_filter($numbers, static fn(int $id): bool => $id > 0)));
}

function fourcmsLightboxHomeShelf(mixed $value): ?string
{
    if (is_string($value) && preg_match('/\Abox-[1-9][0-9]{0,9}\z/', $value) === 1) {
        return $value;
    }
    return match ($value) {
        'popular', 'latest' => $value,
        default => null,
    };
}

function fourcmsLightboxForm(string $url, string $mode, int $imageId, bool $saved, string $label, ?string $itemName = null,
    ?string $homeShelf = null): string
{
    global $self_url;

    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    $action = $saved ? 'removefromlightbox' : 'addtolightbox';
    $caption = $escape($label);
    $accessibleName = $itemName === null ? '' : ' aria-label="' . $escape($label . ' · ' . $itemName) . '"';
    $shelf = fourcmsLightboxHomeShelf($homeShelf);
    $symbol = $saved ? 'M15 5h6' : 'M15 5h6m-3-3v6';
    $context = fourcmsLightboxActionQuery($self_url);
    if ($context !== '') {
        $url .= (str_contains($url, '?') ? '&' : '?') . $context;
    }
    return '<form class="fourcms-gallery-lightbox-action' . ($saved ? ' fourcms-gallery-lightbox-action--saved' : '') . '" method="post" action="' . $escape($url) . '">'
        . '<input type="hidden" name="action" value="' . $action . '">'
        . '<input type="hidden" name="id" value="' . $imageId . '">'
        . '<input type="hidden" name="mode" value="' . $escape($mode) . '">'
        . ($shelf === null ? '' : '<input type="hidden" name="lightbox_shelf" value="' . $shelf . '">')
        . '<button class="fourcms-gallery-detail-action" type="submit" title="' . $caption . '"' . $accessibleName
        . ($saved ? ' aria-pressed="true"' : ' aria-pressed="false"') . '>'
        . '<svg class="fourcms-lightbox-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<path d="M12 4H5v16l5-3 5 3V11' . $symbol . '"/></svg>'
        . '<span class="fourcms-lightbox-label">' . $caption . '</span></button>'
        . '</form>';
}

function fourcmsLightboxChange(string $action, int $imageId, int $userId): ?array
{
    global $site_db;

    $available = '';
    if ($action === 'addtolightbox') {
        $image = $site_db->query_firstrow('SELECT cat_id FROM ' . IMAGES_TABLE
            . " WHERE image_active = 1 AND image_id = $imageId");
        if (!$image || !check_permission('auth_viewcat', $image['cat_id'])
            || !check_permission('auth_viewimage', $image['cat_id'])) {
            return null;
        }

        // Recheck existence in the same statement as the list write. ACP deletion locks both tables.
        $category = (int) $image['cat_id'];
        $available = ' AND EXISTS (SELECT 1 FROM ' . IMAGES_TABLE
            . " WHERE image_id = $imageId AND image_active = 1 AND cat_id = $category)";
    }

    // Keep an edit from another tab when both requests start with the same list.
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $record = $site_db->query_firstrow('SELECT lightbox_id, lightbox_image_ids FROM ' . LIGHTBOXES_TABLE
            . " WHERE user_id = $userId ORDER BY lightbox_id LIMIT 1");
        if (!$record) {
            return null;
        }
        $stored = (string)$record['lightbox_image_ids'];
        $ids = fourcmsLightboxIds($stored);
        $next = match ($action) {
            'addtolightbox' => array_unique([...$ids, $imageId]),
            'removefromlightbox' => array_diff($ids, [$imageId]),
            'clearlightbox' => [],
        };
        $serialized = implode(' ', $next);
        if ($stored === $serialized) {
            return $next;
        }

        $previous = $site_db->escape($stored);
        $rowId = $site_db->escape($record['lightbox_id']);
        $now = time();
        $written = $site_db->query('UPDATE ' . LIGHTBOXES_TABLE
            . " SET lightbox_image_ids = '$serialized', lightbox_lastaction = $now"
            . " WHERE user_id = $userId AND lightbox_id = '$rowId'"
            . " AND BINARY COALESCE(lightbox_image_ids, '') = BINARY '$previous'" . $available . ' LIMIT 1');
        if (!$written) {
            return null;
        }
        if ($site_db->affected_rows() === 1) {
            return $next;
        }
    }
    return null;
}

function fourcmsLightboxFeedbackScope(string $script, array $query): array
{
    unset($query['lightbox_receipt'], $query['l'], $query[SESSION_NAME]);
    ksort($query);
    return [$script, $query];
}

function fourcmsLightboxRedirectWithFeedback(string $route, string $action, bool $success, ?int $albumImage = null): never
{
    global $site_sess, $user_info;

    [$script, $query] = array_pad(explode('?', $route, 2), 2, '');
    parse_str($query, $parameters);
    $receipts = $site_sess->get_session_var('fourcms_lightbox_receipts');
    $receipts = is_array($receipts) ? $receipts : [];
    $key = bin2hex(random_bytes(12));
    $receipts[$key] = [
        'scope' => fourcmsLightboxFeedbackScope($script, $parameters),
        'user' => (int) $user_info['user_id'],
        'action' => $action,
        'success' => $success,
        'album_image' => $albumImage,
    ];
    $site_sess->set_session_var('fourcms_lightbox_receipts', array_slice($receipts, -6, null, true));
    header('Cache-Control: no-store');
    redirect($route . ($query === '' ? '?' : '&') . 'lightbox_receipt=' . $key . '#fourcms-lightbox-feedback');
}

function fourcmsLightboxFeedback(string $script): array
{
    global $site_sess, $user_info, $config, $site_template;
    if ($script === 'index.php') {
        $site_template->register_vars([
            'fourcms_lightbox_popular_message' => '',
            'fourcms_lightbox_latest_message' => '',
        ]);
    }
    if ($script === 'lightbox.php') {
        $site_template->register_vars([
            'fourcms_lightbox_collection_message' => '',
            'fourcms_lightbox_collection_role' => 'status',
        ]);
    }
    if ($script === 'categories.php') {
        $site_template->register_vars([
            'fourcms_lightbox_album_message' => '',
            'fourcms_lightbox_album_role' => 'status',
            'fourcms_lightbox_album_open' => '',
            'fourcms_lightbox_album_jump' => '',
            'fourcms_lightbox_album_card_found' => false,
            'fourcms_lightbox_album_title' => '',
        ]);
    }

    $key = $_GET['lightbox_receipt'] ?? null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !is_string($key) || preg_match('/\A[a-f0-9]{24}\z/', $key) !== 1) {
        return ['', ''];
    }

    $receipts = $site_sess->get_session_var('fourcms_lightbox_receipts');
    $receipt = is_array($receipts) ? ($receipts[$key] ?? []) : [];
    if (($receipt['user'] ?? null) !== (int) $user_info['user_id']
        || ($receipt['scope'] ?? null) !== fourcmsLightboxFeedbackScope($script, $_GET)) {
        return ['', ''];
    }
    unset($receipts[$key]);
    $site_sess->set_session_var('fourcms_lightbox_receipts', $receipts);
    header('Cache-Control: no-store');

    [$added, $removed, $cleared, $failed, $open] = match ($config['language_dir']) {
        'deutsch' => ['In der Merkliste gespeichert.', 'Aus der Merkliste entfernt.', 'Merkliste geleert.',
            'Die Änderung an der Merkliste konnte nicht gespeichert werden.', 'Merkliste öffnen'],
        'spanish' => ['Añadido a tus favoritos.', 'Quitado de tus favoritos.', 'Se han quitado todos los favoritos.',
            'No se pudo guardar el cambio en tus favoritos.', 'Abrir favoritos'],
        default => ['Added to your lightbox.', 'Removed from your lightbox.', 'Your lightbox was cleared.',
            'The lightbox change could not be saved.', 'Open lightbox'],
    };
    $action = $receipt['action'];
    $success = $receipt['success'];
    $message = !$success ? $failed : match ($action) {
        'addtolightbox' => $added,
        'removefromlightbox' => $removed,
        'clearlightbox' => $cleared,
    };
    $open = $success && $action === 'addtolightbox' && $script !== 'lightbox.php' ? $open : '';
    if ($script === 'categories.php' && $config['template_dir'] === 'default_960px') {
        $site_template->register_vars([
            'fourcms_lightbox_album_image' => $receipt['album_image'] ?? 0,
            'fourcms_lightbox_album_message' => $message,
            'fourcms_lightbox_album_open' => $open,
            'fourcms_lightbox_album_role' => $success ? 'status' : 'alert',
            'fourcms_lightbox_album_jump' => match ($config['language_dir']) {
                'deutsch' => 'Zum Bild im Album',
                'spanish' => 'Ir a la imagen del álbum',
                default => 'Go to image in album',
            },
        ]);
        return ['', ''];
    }
    if ($script === 'lightbox.php') {
        $site_template->register_vars([
            'fourcms_lightbox_collection_message' => $message,
            'fourcms_lightbox_collection_role' => $success ? 'status' : 'alert',
        ]);
        return ['', ''];
    }
    $shelf = $script === 'index.php' ? fourcmsLightboxHomeShelf($_GET['lightbox_shelf'] ?? null) : null;
    if ($shelf !== null) {
        $site_template->register_vars('fourcms_lightbox_' . $shelf . '_message', $message);
        $message = '';
    }

    return [$message, $open];
}

function fourcmsLightboxHandleAction(): void
{
    global $action, $self_url, $user_info, $HTTP_POST_VARS, $cat_cache, $cat_id, $page, $perpage, $site_db;
    global $main_template, $HTTP_GET_VARS;

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($HTTP_POST_VARS['action'] ?? '') !== $action
        || !in_array($action, ['addtolightbox', 'removefromlightbox', 'clearlightbox'], true)) {
        return;
    }
    if ($user_info['user_level'] < USER) {
        redirect('lightbox.php');
    }

    $rankingReturn = null;
    if ($main_template === 'top') {
        $metric = fourcmsGalleryRankingMetric($HTTP_GET_VARS['rank'] ?? null);
        $ranking = fourcmsGalleryRankingContext($metric, $HTTP_GET_VARS[URL_CAT_ID] ?? '0');
        if ($ranking === null) {
            redirect(fourcmsGalleryRankingPath($metric, 0));
        }
        $rankingReturn = fourcmsGalleryRankingPath($metric, $ranking['category']);
    }

    $imageId = (int)filter_var($HTTP_POST_VARS['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $inCollection = $main_template === 'lightbox' && defined('MAIN_SCRIPT') && basename(MAIN_SCRIPT) === 'lightbox.php';
    $errorMode = $site_db->no_error;
    $site_db->no_error = 1;
    try {
        $saved = ($imageId > 0 || $action === 'clearlightbox')
            ? fourcmsLightboxChange($action, $imageId, (int)$user_info['user_id']) : null;
        $visible = $inCollection && $page > 1
            ? fourcmsLightboxVisibleCount($saved ?? fourcmsLightboxIds((string)($user_info['lightbox_image_ids'] ?? '')),
                fourcmsLightboxCategoryIds())
            : null;
    } finally {
        $site_db->no_error = $errorMode;
    }
    if ($inCollection) {
        $targetPage = $visible === null ? (int) $page : min((int) $page, max(1, (int) ceil($visible / $perpage)));
        http_response_code(303);
        fourcmsLightboxRedirectWithFeedback(fourcmsLightboxPagePath($targetPage, (int)$perpage), $action, $saved !== null);
    }

    $homeShelf = $action !== 'clearlightbox' && $main_template === 'home'
        && defined('MAIN_SCRIPT') && basename(MAIN_SCRIPT) === 'index.php'
        ? fourcmsLightboxHomeShelf($HTTP_POST_VARS['lightbox_shelf'] ?? null) : null;
    $returnUrl = $homeShelf !== null ? 'index.php?lightbox_shelf=' . $homeShelf
        : ($rankingReturn ?? str_replace('&amp;', '&', $self_url));
    if (!preg_match('/\A(?:index|categories|search|top|lightbox|details|member)\.php(?:\?[a-zA-Z0-9_=&]*)?\z/', $returnUrl)) {
        $returnUrl = 'lightbox.php';
    }
    $albumImage = null;
    if (str_starts_with($returnUrl, 'categories.php?')) {
        if (!$cat_id || !isset($cat_cache[$cat_id]) || !check_permission('auth_viewcat', $cat_id)) {
            redirect('index.php');
        }
        require_once ROOT_PATH . 'includes/paging.php';
        $count = check_permission('auth_viewimage', $cat_id) ? ($cat_cache[$cat_id]['num_images'] ?? 0) : 0;
        $album = new Paging($page, $perpage, $count);
        $returnUrl = fourcmsGalleryAlbumPagePath((int)$cat_id, $album->page);
        if ($action !== 'clearlightbox') {
            $albumImage = $imageId;
        }
    }
    $context = fourcmsLightboxActionQuery($returnUrl);
    if ($context !== '') {
        $returnUrl .= (str_contains($returnUrl, '?') ? '&' : '?') . $context;
    }
    fourcmsLightboxRedirectWithFeedback($returnUrl, $action, $saved !== null, $albumImage);
}
