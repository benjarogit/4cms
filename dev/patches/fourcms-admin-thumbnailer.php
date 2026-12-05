<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
require_once ROOT_PATH . 'admin/fourcms-admin-raster.php';

function fourcmsThumbnailCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'select' => 'Wähle mindestens ein Bild aus dem Prüfbericht.',
            'standards_changed' => 'Die Galerie-Standards wurden geändert. Prüfe die Bilder erneut.',
            'invalid_options' => 'Prüfe die markierten Einstellungen für das Vorschaubild.',
            'empty' => 'In dieser Auswahl brauchen keine unterstützten lokalen Bilder ein Vorschaubild.',
            'expired' => 'Die Vorschau ist abgelaufen. Prüfe die Bilder erneut.',
            'changed' => 'Bild oder Vorschaubild hat sich zwischenzeitlich geändert.',
            'busy' => 'Der Bildbestand wird gerade geändert. Versuche es erneut.',
            'failed' => 'Das Vorschaubild konnte nicht erstellt werden.',
            'attention' => 'Das Ergebnis ist unklar. Prüfe den Bilddatensatz und das Vorschaubildverzeichnis.',
        ],
        'es' => [
            'select' => 'Selecciona al menos una imagen del informe.',
            'standards_changed' => 'Los ajustes de la galería han cambiado. Revisa las imágenes otra vez.',
            'invalid_options' => 'Revisa los ajustes de miniatura marcados.',
            'empty' => 'Las imágenes locales compatibles de esta selección ya tienen miniatura.',
            'expired' => 'La vista previa caducó. Vuelve a comprobar las imágenes.',
            'changed' => 'La imagen o la miniatura cambió desde la revisión.',
            'busy' => 'El catálogo de imágenes se está actualizando. Inténtalo de nuevo.',
            'failed' => 'No se pudo crear la miniatura.',
            'attention' => 'El resultado es incierto. Revisa el registro y el directorio de miniaturas.',
        ],
        default => [
            'select' => 'Select at least one image from the report.',
            'standards_changed' => 'The gallery defaults have changed. Check the images again.',
            'invalid_options' => 'Review the marked thumbnail settings.',
            'empty' => 'No supported local images in this selection need a thumbnail.',
            'expired' => 'The preview expired. Check the images again.',
            'changed' => 'The image or its thumbnail changed since you checked it.',
            'busy' => 'The image catalogue is being updated. Try again.',
            'failed' => 'Could not create the thumbnail.',
            'attention' => 'The result is uncertain. Check the image record and thumbnail directory.',
        ],
    };
}

function fourcmsThumbnailCandidate(array $row): array
{
    $category = (int) $row['cat_id'];
    $media = $row['image_media_file'];
    $thumb = $row['image_thumb_file'];
    if (is_remote($thumb) || is_local_file($thumb)) {
        return ['existing', null];
    }
    $root = rtrim(THUMB_PATH, '/');
    $directory = $root . '/' . $category;
    if (is_link($root) || is_link($directory) || (file_exists($directory) && !is_dir($directory))) {
        return ['unsafe_thumbnail', null];
    }
    if ($thumb !== '') {
        if (!fourcmsReviewLocalName($thumb)) {
            return ['unsafe_thumbnail', null];
        }
        $path = $directory . '/' . $thumb;
        clearstatcache(true, $path);
        if (is_link($path)) {
            return ['unsafe_thumbnail', null];
        }
        if (file_exists($path)) {
            return [is_file($path) && is_readable($path) ? 'existing' : 'unsafe_thumbnail', null];
        }
    }
    if (is_remote($media) || is_local_file($media)) {
        return ['reference', null];
    }

    $source = fourcmsImagesStoredFile(MEDIA_PATH, $category, $media);
    if ($source === null) {
        return ['unavailable', null];
    }
    $identity = fourcmsReviewStat(dirname($source), $media);
    if ($identity === null || !is_readable($source)) {
        return ['unavailable', null];
    }
    if ($identity['size'] > 64 * 1024 * 1024) {
        return ['oversize', null];
    }
    $info = @getimagesize($source);
    if ($identity['size'] < 1 || $info === false || $info[0] < 1 || $info[1] < 1) {
        return ['invalid_image', null];
    }
    if ($info[0] * $info[1] > 64000000) {
        return ['oversize', null];
    }
    $proof = fourcmsLocalMediaIdentity(dirname($source), $media, true, maxBytes: 64 * 1024 * 1024);
    if ($proof === null) {
        return ['invalid_image', null];
    }
    return array_intersect_key($proof, $identity) === $identity
        ? ['ready', $proof] : ['unavailable', null];
}

function fourcmsThumbnailScan(array $categories, int $category, int $limit): array
{
    $ready = $skipped = [];
    $limited = false;
    // Read bounded windows so large galleries do not load all their image rows into PHP.
    $lastId = 0;
    do {
        $filter = $category === 0 ? '' : ' AND cat_id=?';
        $ids = $category === 0 ? [$lastId] : [$lastId, $category];
        $records = fourcmsContentQuery('SELECT image_id, cat_id, image_name, image_media_file, image_thumb_file FROM '
            . IMAGES_TABLE . " WHERE image_id>?$filter ORDER BY image_id LIMIT 100", $ids)->fetch_all(MYSQLI_ASSOC);
        foreach ($records as $row) {
            $lastId = (int) $row['image_id'];
            if (!isset($categories[$row['cat_id']])) {
                continue;
            }
            [$state, $proof] = fourcmsThumbnailCandidate($row);
            $row += ['state' => $state, 'proof' => $proof];
            if ($state === 'ready') {
                if (count($ready) === $limit) {
                    $limited = true;
                    break 2;
                }
                $ready[] = $row;
            } elseif (count($skipped) < $limit) {
                $skipped[] = $row;
            } else {
                $limited = true;
            }
        }
    } while (count($records) === 100);

    return [[...$ready, ...$skipped], $limited];
}

function fourcmsThumbnailGenerate(array $row, array $proof, array $options): string
{
    $category = (int) $row['cat_id'];
    $media = $row['image_media_file'];
    $source = fourcmsImagesStoredFile(MEDIA_PATH, $category, $media);
    if ($source === null) {
        return 'changed';
    }
    return fourcmsRasterWithOutput($source, $proof, $options, static function (string $output) use ($row, $proof, $category, $media): string {
        if (fourcmsThumbnailCandidate($row) !== ['ready', $proof]) {
            return 'changed';
        }

        $created = [];
        try {
            $name = 'thumb-' . $row['image_id'] . '-' . bin2hex(random_bytes(8)) . '.' . get_file_extension($media);
            $published = fourcmsReviewPublishFile($output, rtrim(THUMB_PATH, '/'), $category, $name, 'image_thumb_file', $created);
            $status = fourcmsImageEditCommit($row, ['image_thumb_file' => $published]);
            if ($status === 'saved' || $status === 'attention') {
                return $status;
            }
            return fourcmsReviewDiscard($created) ? ($status === 'stale' ? 'changed' : 'failed') : 'attention';
        } catch (RuntimeException) {
            // A failure after publishing may leave a referenced file.
            return $created === [] ? 'failed' : 'attention';
        }
    });
}

function fourcmsThumbnailDispatch(bool $writing, array $input): never
{
    global $config, $site_sess, $user_info, $lang;
    header('Cache-Control: no-store');
    if ($writing || ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        fourcmsReviewRequirePost();
    }
    [$categories] = fourcmsImagesCategories();
    $copy = fourcmsThumbnailCopy();
    $owner = (int) $user_info['user_id'];
    $state = $site_sess->get_session_var('fourcms_thumbnailer');
    $state = is_array($state) ? $state : [];
    $rawCategory = $input['cat_id'] ?? '0';
    $category = is_string($rawCategory) && isset($categories[$rawCategory]) ? (int) $rawCategory : 0;
    $rawLimit = $input['num_newimages'] ?? '10';
    $limit = is_string($rawLimit) && preg_match('/\A(?:[1-9]|[1-4][0-9]|50)\z/', $rawLimit) ? (int) $rawLimit : 10;
    $standards = fourcmsUploadThumbnailDefaults($config);
    $standardSnapshot = $standards + [
        'convert_tool' => $config['convert_tool'] ?? '',
        'convert_tool_path' => rtrim((string) ($config['convert_tool_path'] ?? ''), '/'),
    ];
    $options = $standards;

    if (!$writing) {
        $receipt = $input['thumbnail_receipt'] ?? null;
        if ($receipt !== null) {
            $entry = is_string($receipt) ? ($state[$receipt] ?? []) : [];
            if (isset($entry['results']) && $entry['owner'] === $owner && $entry['expires'] >= time()) {
                unset($state[$receipt]);
                $site_sess->set_session_var('fourcms_thumbnailer', $state);
                fourcmsThumbnailRender($categories, $entry['category'], $entry['limit'], $options, results: $entry['results']);
            }
            http_response_code(409);
            fourcmsThumbnailRender($categories, $category, $limit, $options, notice: $copy['expired'], isError: true);
        }
        if (!isset($input['num_newimages'])) {
            fourcmsThumbnailRender($categories, $category, $limit, $options);
        }
        if (!is_string($rawLimit) || (string) $limit !== $rawLimit || (string) $category !== $rawCategory) {
            http_response_code(422);
            fourcmsThumbnailRender($categories, $category, $limit, $options, notice: $copy['select'], isError: true);
        }

        [$rows, $limited] = fourcmsThumbnailScan($categories, $category, $limit);
        $ready = array_filter($rows, static fn (array $row): bool => $row['state'] === 'ready');
        $ticket = null;
        if ($ready !== []) {
            $ticket = bin2hex(random_bytes(24));
            $state[$ticket] = ['rows' => $rows, 'owner' => $owner, 'category' => $category, 'limit' => $limit, 'limited' => $limited,
                'standards' => $standardSnapshot, 'expires' => time() + 1800];
            $site_sess->set_session_var('fourcms_thumbnailer', array_slice($state, -6, null, true));
        }
        fourcmsThumbnailRender($categories, $category, $limit, $options, $rows, $ticket,
            notice: $ticket === null ? $copy['empty'] : null, limited: $limited);
    }

    $ticket = $input['thumbnail_ticket'] ?? null;
    $entry = is_string($ticket) ? ($state[$ticket] ?? []) : [];
    if (!isset($entry['rows']) || $entry['owner'] !== $owner || $entry['expires'] < time()) {
        http_response_code(409);
        fourcmsThumbnailRender($categories, $category, $limit, $options, notice: $copy['expired'], isError: true);
    }
    $category = $entry['category'];
    $limit = $entry['limit'];
    $rows = $entry['rows'];
    $limited = $entry['limited'] ?? false;
    $available = array_column(array_filter($rows, static fn (array $row): bool => $row['state'] === 'ready'), null, 'image_id');
    $list = $input['image_list'] ?? null;
    $selected = [];
    if (is_array($list)) {
        foreach (array_keys($available) as $id) {
            if (($list[$id] ?? null) === '1') {
                $selected[$id] = true;
            }
        }
    }
    $selectionValid = $selected !== [] && count($selected) === count($list) && count($selected) <= $limit;
    $mode = $input['thumbnail_mode'] ?? 'standard';
    if ($mode === 'standard' && ($entry['standards'] ?? null) !== $standardSnapshot) {
        http_response_code(409);
        fourcmsThumbnailRender($categories, $category, $limit, $standards,
            notice: $copy['standards_changed'], isError: true);
    }
    $custom = $mode === 'custom';
    $invalidOptions = [];
    if ($custom) {
        foreach (['dimension' => [1, 8192], 'resize_type' => [1, 3], 'quality' => [0, 100]] as $field => [$min, $max]) {
            $value = $input[$field] ?? null;
            if (!is_string($value) || !preg_match('/\A(?:0|[1-9][0-9]{0,3})\z/', $value)
                || (int) $value < $min || (int) $value > $max) {
                $invalidOptions[$field] = true;
                $options[$field] = '';
            } else {
                $options[$field] = (int) $value;
            }
        }
    }
    if (!$selectionValid || (!$custom && $mode !== 'standard') || $invalidOptions !== []) {
        http_response_code(422);
        fourcmsThumbnailRender($categories, $category, $limit, $options, $rows, $ticket,
            notice: $invalidOptions !== [] ? $copy['invalid_options'] : $copy['select'], isError: true,
            selected: $selected, invalidOptions: $invalidOptions, limited: $limited, standards: $standards, custom: $custom);
    }

    $lock = fourcmsCategoryWriteLock();
    if ($lock === null) {
        http_response_code(503);
        fourcmsThumbnailRender($categories, $category, $limit, $options, $rows, $ticket, notice: $copy['busy'], isError: true, selected: $selected, limited: $limited, standards: $standards, custom: $custom);
    }
    unset($state[$ticket]);
    $site_sess->set_session_var('fourcms_thumbnailer', $state);
    $results = [];
    try {
        [$latest] = fourcmsImagesCategories();
        foreach (array_keys($list) as $id) {
            $earlier = $available[$id];
            $row = fourcmsImageEditRow((int) $id);
            $status = 'changed';
            if ($row !== null && isset($latest[$row['cat_id']]) && (int) $row['cat_id'] === (int) $earlier['cat_id']
                && $row['image_media_file'] === $earlier['image_media_file'] && $row['image_thumb_file'] === $earlier['image_thumb_file']
                && fourcmsThumbnailCandidate($row) === ['ready', $earlier['proof']]) {
                $status = fourcmsThumbnailGenerate($row, $earlier['proof'], $options);
            }
            $results[] = ['name' => $earlier['image_name'], 'id' => $status === 'saved' ? (int) $id : null,
                'message' => $status === 'saved' ? $lang['creating_thumbnail_success'] : $copy[$status]];
        }
    } catch (RuntimeException) {
        $results[] = ['name' => '', 'id' => null, 'message' => $copy['attention']];
    } finally {
        fourcmsUploadCategoryRelease($lock);
    }

    $receipt = bin2hex(random_bytes(24));
    $state[$receipt] = ['category' => $category, 'limit' => $limit, 'results' => $results, 'owner' => $owner, 'expires' => time() + 1800];
    $site_sess->set_session_var('fourcms_thumbnailer', array_slice($state, -6, null, true));
    header('Location: ' . $site_sess->url('thumbnailer.php?action=checkthumbnails&thumbnail_receipt=' . $receipt . '#thumbnail-response', '&'), true, 303);
    exit;
}
