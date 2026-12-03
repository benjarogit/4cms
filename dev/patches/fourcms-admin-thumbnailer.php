<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';

function fourcmsThumbnailCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'select' => 'Wähle Bilder aus der Vorschau und prüfe Größe und Qualität.',
            'empty' => 'In dieser Auswahl brauchen keine unterstützten lokalen Bilder ein Vorschaubild.',
            'expired' => 'Die Vorschau ist abgelaufen. Prüfe die Bilder erneut.',
            'changed' => 'Bild oder Vorschaubild hat sich zwischenzeitlich geändert.',
            'busy' => 'Der Bildbestand wird gerade geändert. Versuche es erneut.',
            'failed' => 'Das Vorschaubild konnte nicht erstellt werden.',
            'attention' => 'Das Ergebnis ist unklar. Prüfe den Bilddatensatz und das Vorschaubildverzeichnis.',
        ],
        'es' => [
            'select' => 'Selecciona imágenes de la vista previa y comprueba el tamaño y la calidad.',
            'empty' => 'Las imágenes locales compatibles de esta selección ya tienen miniatura.',
            'expired' => 'La vista previa caducó. Vuelve a comprobar las imágenes.',
            'changed' => 'La imagen o la miniatura cambió desde la revisión.',
            'busy' => 'El catálogo de imágenes se está actualizando. Inténtalo de nuevo.',
            'failed' => 'No se pudo crear la miniatura.',
            'attention' => 'El resultado es incierto. Revisa el registro y el directorio de miniaturas.',
        ],
        default => [
            'select' => 'Select images from the preview and review the size and quality.',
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
    if ($thumb !== '') {
        if (!fourcmsReviewLocalName($thumb)) {
            return ['unavailable', null];
        }
        $root = rtrim(THUMB_PATH, '/');
        $directory = $root . '/' . $category;
        $path = $directory . '/' . $thumb;
        if (is_link($root) || is_link($directory) || is_link($path)) {
            return ['unavailable', null];
        }
        clearstatcache(true, $path);
        if (file_exists($path)) {
            return ['existing', null];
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
    $info = @getimagesize($source);
    if ($identity === null || $identity['size'] < 1 || $identity['size'] > 64 * 1024 * 1024
        || $info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 64000000) {
        return ['unavailable', null];
    }
    $proof = fourcmsLocalMediaIdentity(dirname($source), $media, true, maxBytes: 64 * 1024 * 1024);
    return $proof !== null && array_intersect_key($proof, $identity) === $identity
        ? ['ready', $proof] : ['unavailable', null];
}

function fourcmsThumbnailScan(array $categories, int $category, int $limit): array
{
    $ready = $skipped = [];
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
                $ready[] = $row;
                if (count($ready) === $limit) {
                    break 2;
                }
            } elseif (count($skipped) < $limit) {
                $skipped[] = $row;
            }
        }
    } while (count($records) === 100);

    return [...$ready, ...$skipped];
}

function fourcmsThumbnailRun(array $arguments, string $input, string $output, string $tracked, int $maxBytes): bool
{
    if (!function_exists('proc_open') || !is_executable($arguments[0])) {
        return false;
    }
    $discard = DIRECTORY_SEPARATOR === '/' ? '/dev/null' : 'NUL';
    $descriptors = [0 => ['file', $input, 'r'], 1 => ['file', $output, 'w'], 2 => ['file', $discard, 'w']];
    $process = @proc_open($arguments, $descriptors, $pipes);
    if (!is_resource($process)) {
        return false;
    }
    $deadline = hrtime(true) + 15_000_000_000;
    do {
        $status = proc_get_status($process);
        clearstatcache(true, $tracked);
        $size = @filesize($tracked);
        if (!$status['running']) {
            $closed = proc_close($process);
            $exit = $status['exitcode'] >= 0 ? $status['exitcode'] : $closed;
            return $exit === 0 && $size !== false && $size > 0 && $size <= $maxBytes;
        }
        if (hrtime(true) >= $deadline || ($size !== false && $size > $maxBytes)) {
            proc_terminate($process, 9);
            proc_close($process);
            return false;
        }
        usleep(20000);
    } while (true);
}

function fourcmsThumbnailConvert(string $input, string $output, array $info, array $target, array $options): bool
{
    global $convert_options;
    $width = (int) $target['width'];
    $height = (int) $target['height'];
    $format = (int) $info[2];
    if ($convert_options['convert_tool'] === 'gd') {
        $suffix = match ($format) {
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_JPEG => 'jpeg',
            IMAGETYPE_PNG => 'png',
        };
        $read = 'imagecreatefrom' . $suffix;
        $write = 'image' . $suffix;
        if (!function_exists($read) || !function_exists($write) || ($source = @$read($input)) === false) {
            return false;
        }
        $trueColor = $convert_options['convert_gd2'];
        $destination = $trueColor ? @imagecreatetruecolor($width, $height) : @imagecreate($width, $height);
        if ($destination === false) {
            return false;
        }
        if ($trueColor && $format === IMAGETYPE_PNG) {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
        }
        $scale = $trueColor ? 'imagecopyresampled' : 'imagecopyresized';
        if (!@$scale($destination, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1])) {
            return false;
        }
        return match ($format) {
            IMAGETYPE_GIF => @$write($destination, $output),
            IMAGETYPE_JPEG => @$write($destination, $output, $options['quality']),
            IMAGETYPE_PNG => @$write($destination, $output, 9),
        };
    }
    $quality = (string) $options['quality'];
    $discard = DIRECTORY_SEPARATOR === '/' ? '/dev/null' : 'NUL';
    if ($convert_options['convert_tool'] === 'im') {
        return fourcmsThumbnailRun([$convert_options['convert_path'], '-limit', 'memory', '256MiB',
            '-limit', 'map', '256MiB', '-limit', 'disk', '256MiB', '-limit', 'time', '15', '-limit', 'thread', '1',
            '-define', 'registry:temporary-path=' . dirname($output), $input . '[0]',
            '-resize', $width . 'x' . $height . '!', '-strip', '-quality', $quality, $output],
            $discard, $discard, $output, 64 * 1024 * 1024);
    }

    $bin = static fn (string $name): string => $convert_options['convert_path'] . '/' . check_executable($name);
    $reader = match ($format) {
        IMAGETYPE_GIF => [$bin('giftopnm'), '-image=1'],
        IMAGETYPE_PNG => [$bin('pngtopnm')],
        IMAGETYPE_JPEG => [$bin('jpegtopnm')],
    };
    $pnm = dirname($output) . '/original.pnm';
    $scaled = dirname($output) . '/scaled.pnm';
    if (!fourcmsThumbnailRun($reader, $input, $pnm, $pnm, 256 * 1024 * 1024)
        || !fourcmsThumbnailRun([$bin('pnmscale'), '-xsize', (string) $width, '-ysize', (string) $height],
            $pnm, $scaled, $scaled, 64 * 1024 * 1024)) {
        return false;
    }

    if ($format === IMAGETYPE_GIF) {
        $palette = dirname($output) . '/palette.pnm';
        return fourcmsThumbnailRun([$bin('ppmquant'), '256'], $scaled, $palette, $palette, 64 * 1024 * 1024)
            && fourcmsThumbnailRun([$bin('ppmtogif')], $palette, $output, $output, 64 * 1024 * 1024);
    }
    $writer = $format === IMAGETYPE_PNG ? [$bin('pnmtopng')]
        : [is_executable($bin('pnmtojpeg')) ? $bin('pnmtojpeg') : $bin('ppmtojpeg'), '--quality=' . $quality];
    return fourcmsThumbnailRun($writer, $scaled, $output, $output, 64 * 1024 * 1024);
}

function fourcmsThumbnailGenerate(array $row, array $proof, array $options): string
{
    global $convert_options;
    $category = (int) $row['cat_id'];
    $media = $row['image_media_file'];
    $source = fourcmsImagesStoredFile(MEDIA_PATH, $category, $media);
    if ($source === null) {
        return 'changed';
    }
    require_once ROOT_PATH . 'includes/image_utils.php';
    $convert_options = init_convert_options();
    $temp = realpath(sys_get_temp_dir());
    $webRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? ROOT_PATH);
    if ($convert_options['convert_error'] || $temp === false || $webRoot === false || $temp === $webRoot
        || str_starts_with($temp, $webRoot . '/')) {
        return 'failed';
    }
    $stage = $temp . '/fourcms-thumbnail-' . bin2hex(random_bytes(12));
    if (!@mkdir($stage, 0700)) {
        return 'failed';
    }
    $extension = get_file_extension($media);
    $input = "$stage/source.$extension";
    $output = "$stage/preview.$extension";
    $created = [];
    try {
        $reader = @fopen($source, 'rb');
        $writer = @fopen($input, 'xb');
        $written = false;
        try {
            if ($reader !== false && $writer !== false) {
                $written = stream_copy_to_stream($reader, $writer, $proof['size'] + 1);
            }
        } finally {
            if ($reader !== false) {
                fclose($reader);
            }
            if ($writer !== false) {
                fclose($writer);
            }
        }
        if ($written !== $proof['size'] || @hash_file('sha256', $input) !== $proof['sha256']) {
            return 'changed';
        }
        $info = @getimagesize($input);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            return 'failed';
        }
        $target = get_width_height($options['dimension'], $info[0], $info[1], $options['resize_type']);
        $sourcePixels = $info[0] * $info[1];
        $outputPixels = $target['width'] * $target['height'];
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($sourcePixels > 64000000 || $outputPixels < 1 || $outputPixels > 16000000
            || ($memory > 0 && ($sourcePixels + $outputPixels) * 8 > $memory - memory_get_usage(true))) {
            return 'failed';
        }

        if (!fourcmsThumbnailConvert($input, $output, $info, $target, $options)
            || fourcmsLocalMediaIdentity($stage, basename($output), true, classic: true, maxBytes: 64 * 1024 * 1024) === null) {
            return 'failed';
        }
        $actual = @getimagesize($output);
        if ($actual === false || $actual[0] !== (int) $target['width'] || $actual[1] !== (int) $target['height']) {
            return 'failed';
        }
        if (fourcmsThumbnailCandidate($row) !== ['ready', $proof]) {
            return 'changed';
        }

        $name = 'thumb-' . $row['image_id'] . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
        $published = fourcmsReviewPublishFile($output, rtrim(THUMB_PATH, '/'), $category, $name, 'image_thumb_file', $created);
        $status = fourcmsImageEditCommit($row, ['image_thumb_file' => $published]);
        if ($status === 'saved' || $status === 'attention') {
            return $status;
        }
        return fourcmsReviewDiscard($created) ? ($status === 'stale' ? 'changed' : 'failed') : 'attention';
    } catch (RuntimeException | ValueError) {
        // A failure after publishing may leave a referenced file.
        return $created === [] ? 'failed' : 'attention';
    } finally {
        foreach (new FilesystemIterator($stage, FilesystemIterator::SKIP_DOTS) as $entry) {
            if ($entry->isFile() || $entry->isLink()) {
                @unlink($entry->getPathname());
            }
        }
        @rmdir($stage);
    }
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
    $options = [
        'dimension' => (int) $config['auto_thumbnail_dimension'] ?: 100,
        'resize_type' => (int) $config['auto_thumbnail_resize_type'] ?: 1,
        'quality' => (int) $config['auto_thumbnail_quality'],
    ];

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

        $rows = fourcmsThumbnailScan($categories, $category, $limit);
        $ready = array_filter($rows, static fn (array $row): bool => $row['state'] === 'ready');
        $ticket = null;
        if ($ready !== []) {
            $ticket = bin2hex(random_bytes(24));
            $state[$ticket] = ['rows' => $rows, 'owner' => $owner, 'category' => $category, 'limit' => $limit, 'expires' => time() + 1800];
            $site_sess->set_session_var('fourcms_thumbnailer', array_slice($state, -6, null, true));
        }
        fourcmsThumbnailRender($categories, $category, $limit, $options, $rows, $ticket,
            notice: $ticket === null ? $copy['empty'] : null);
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
    $available = array_column(array_filter($rows, static fn (array $row): bool => $row['state'] === 'ready'), null, 'image_id');
    $list = $input['image_list'] ?? null;
    $valid = is_array($list) && $list !== [] && count($list) <= $limit;
    if ($valid) {
        foreach ($list as $id => $flag) {
            if (!isset($available[$id]) || $flag !== '1') {
                $valid = false;
                break;
            }
        }
    }
    foreach (['dimension' => [1, 8192], 'resize_type' => [1, 3], 'quality' => [0, 100]] as $field => [$min, $max]) {
        $value = $input[$field] ?? null;
        if (!is_string($value) || !preg_match('/\A(?:0|[1-9][0-9]{0,3})\z/', $value)
            || (int) $value < $min || (int) $value > $max) {
            $valid = false;
        } else {
            $options[$field] = (int) $value;
        }
    }
    if (!$valid) {
        http_response_code(422);
        fourcmsThumbnailRender($categories, $category, $limit, $options, $rows, $ticket, notice: $copy['select'], isError: true);
    }

    $lock = fourcmsCategoryWriteLock();
    if ($lock === null) {
        http_response_code(503);
        fourcmsThumbnailRender($categories, $category, $limit, $options, $rows, $ticket, notice: $copy['busy'], isError: true);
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
    header('Location: ' . $site_sess->url('thumbnailer.php?action=checkthumbnails&thumbnail_receipt=' . $receipt, '&'), true, 303);
    exit;
}
