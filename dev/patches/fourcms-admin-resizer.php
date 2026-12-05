<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
require_once ROOT_PATH . 'admin/fourcms-admin-raster.php';

function fourcmsResizerCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'select' => 'Prüfe Größen, Qualität und Bildauswahl.',
            'invalid_options' => 'Prüfe die markierten Einstellungen für die Vorschau.',
            'wrong_type' => 'Der Dateityp passt nicht zu dieser Aktion. Wähle den passenden Einstieg und prüfe die Dateien erneut.',
            'empty' => 'In dieser Auswahl können aktuell keine Bilder verkleinert werden.',
            'expired' => 'Die Vorschau ist abgelaufen. Prüfe die Bilder erneut.',
            'changed' => 'Datei oder Bilddatensatz hat sich seit der Vorschau geändert.',
            'busy' => 'Der Bildbestand wird gerade geändert. Versuche es erneut.',
            'recovery' => 'Richte vor dem Ersetzen ein privates Wiederherstellungsverzeichnis außerhalb des Webroots ein.',
            'failed' => 'Die Datei konnte nicht ersetzt werden.',
            'attention' => 'Das Ergebnis ist unklar. Prüfe Datei und Sicherung vor einem neuen Versuch.',
        ],
        'es' => [
            'select' => 'Comprueba el tamaño, la calidad y las imágenes seleccionadas.',
            'invalid_options' => 'Revisa los ajustes marcados para la vista previa.',
            'wrong_type' => 'El tipo de archivo no corresponde a esta acción. Abre la acción adecuada y vuelve a comprobar los archivos.',
            'empty' => 'No hay imágenes que se puedan reducir en esta selección.',
            'expired' => 'La vista previa caducó. Vuelve a comprobar las imágenes.',
            'changed' => 'El archivo o el registro cambió desde la vista previa.',
            'busy' => 'El catálogo de imágenes se está actualizando. Inténtalo de nuevo.',
            'recovery' => 'Configura un directorio de recuperación privado fuera de la raíz web antes de reemplazar archivos.',
            'failed' => 'No se pudo reemplazar el archivo.',
            'attention' => 'El resultado es incierto. Revisa el archivo y la copia antes de reintentar.',
        ],
        default => [
            'select' => 'Review the dimensions, quality and image selection.',
            'invalid_options' => 'Review the marked preview settings.',
            'wrong_type' => 'The file type does not match this action. Open the corresponding action and check the files again.',
            'empty' => 'No images in this selection can currently be reduced.',
            'expired' => 'The preview expired. Check the images again.',
            'changed' => 'The file or image record changed after the preview.',
            'busy' => 'The image catalogue is being updated. Try again.',
            'recovery' => 'Configure a private recovery directory outside the web root before replacing files.',
            'failed' => 'Could not replace the file.',
            'attention' => 'The result is uncertain. Check the file and recovery copy before retrying.',
        ],
    };
}

function fourcmsResizerShared(array $row, string $column, string $public): bool
{
    $other = $column === 'image_media_file' ? 'image_thumb_file' : 'image_media_file';
    $category = (int) $row['cat_id'];
    $name = $row[$column];
    $sameRoot = realpath(MEDIA_PATH) === realpath(THUMB_PATH);
    $parameters = [$category, (int) $row['image_id'], $name];
    $where = "(image_id <> ? AND $column = ?)";
    if ($sameRoot) {
        $where .= " OR $other = ?";
        $parameters[] = $name;
    }
    return fourcmsContentQuery('SELECT 1 FROM ' . IMAGES_TABLE . " WHERE cat_id=? AND ($where) LIMIT 1", $parameters)->fetch_row() !== null
        || fourcmsImageEditReferencedPath('/' . trim($public, '/') . '/' . $category . '/' . $name, $name)
        || ($sameRoot && fourcmsImageEditReferencedPath('/' . trim($public === MEDIA_DIR ? THUMB_DIR : MEDIA_DIR, '/')
            . '/' . $category . '/' . $name, $name));
}

function fourcmsResizerCandidate(array $row, array $options): array
{
    global $config;
    $isThumb = $options['image_type'] === 'thumb';
    $column = $isThumb ? 'image_thumb_file' : 'image_media_file';
    $root = $isThumb ? THUMB_PATH : MEDIA_PATH;
    $name = $row[$column];
    $item = ['image_id' => $row['image_id'], 'image_name' => $row['image_name'], 'cat_id' => $row['cat_id'], 'name' => $name];
    if (is_remote($name) || is_local_file($name)) {
        return $item + ['state' => 'reference'];
    }
    $source = fourcmsImagesStoredFile($root, (int) $row['cat_id'], $name);
    $info = $source !== null ? @getimagesize($source) : false;
    if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 64000000
        || !check_thumb_type($name)) {
        return $item + ['state' => 'unavailable'];
    }

    $target = get_width_height($options['dimension'], $info[0], $info[1], $options['resize_type'], $options['height']);
    $item += ['width' => $info[0], 'height' => $info[1], 'target_width' => (int) $target['width'], 'target_height' => (int) $target['height']];
    if ($target['width'] >= $info[0] && $target['height'] >= $info[1]) {
        return $item + ['state' => 'unchanged'];
    }
    if ($target['width'] < 1 || $target['height'] < 1 || $target['width'] * $target['height'] > 16000000) {
        return $item + ['state' => 'unavailable'];
    }
    $proof = fourcmsLocalMediaIdentity(dirname($source), $name, true, maxBytes: 64 * 1024 * 1024);
    if ($proof === null) {
        return $item + ['state' => 'unavailable'];
    }
    $frames = $info[2] === IMAGETYPE_GIF ? fourcmsRasterGifFrames($source) : 1;
    if ($frames === null || ($frames > 1 && ($config['convert_tool'] !== 'im'
        || $info[0] * $info[1] * $frames > 64000000 || $target['width'] * $target['height'] * $frames > 16000000))) {
        return $item + ['state' => 'unavailable'];
    }
    if (fourcmsResizerShared($row, $column, $isThumb ? THUMB_DIR : MEDIA_DIR)) {
        return $item + ['state' => 'shared'];
    }
    return $item + ['state' => 'ready', 'proof' => $proof, 'frames' => $frames];
}

function fourcmsResizerRecoveryRoot(): ?string
{
    $web = realpath($_SERVER['DOCUMENT_ROOT'] ?? ROOT_PATH);
    $app = realpath(ROOT_PATH);
    if ($web === false || $app === false) {
        return null;
    }
    $configured = defined('FOURCMS_RESIZE_BACKUP_DIR') ? FOURCMS_RESIZE_BACKUP_DIR : dirname($web) . '/fourcms-resize-backups';
    if (!is_string($configured) || is_link($configured)) {
        return null;
    }
    $path = realpath($configured);
    if ($path === false || !is_dir($path) || !is_writable($path) || (fileperms($path) & 0077) !== 0
        || $path === $web || $path === $app || str_starts_with($path, $web . '/') || str_starts_with($path, $app . '/')) {
        return null;
    }
    return $path;
}

function fourcmsResizerReplace(array $earlier, array $options, string $output, string $recoveryRoot, ?string &$backupPath): string
{
    $root = rtrim($options['image_type'] === 'thumb' ? THUMB_PATH : MEDIA_PATH, '/');
    $id = (int) $earlier['image_id'];
    $category = (int) $earlier['cat_id'];
    $name = $earlier['name'];
    $nonce = bin2hex(random_bytes(12));
    $stage = $root . '/' . $category . '/.fourcms-category-resize-' . $nonce;
    $recovery = $recoveryRoot . '/image-' . $id . '-' . $nonce;
    $extension = get_file_extension($name);
    $backup = $recovery . '/original.' . $extension;
    $replacement = $stage . '/replacement.' . $extension;
    $keepBackup = false;
    $ownedStage = false;
    $ownedRecovery = false;
    $locked = false;

    try {
        fourcmsContentQuery('LOCK TABLES ' . CATEGORIES_TABLE . ' READ, ' . IMAGES_TABLE . ' READ, ' . IMAGES_TEMP_TABLE . ' READ');
        $locked = true;
        $row = fourcmsImageEditRow($id);
        $categoryExists = fourcmsContentQuery('SELECT 1 FROM ' . CATEGORIES_TABLE . ' WHERE cat_id=?', [$category])->fetch_row() !== null;
        if ($row === null || !$categoryExists || (int) $row['cat_id'] !== $category) {
            return 'changed';
        }

        $now = fourcmsResizerCandidate($row, $options);
        if ($now['state'] !== 'ready' || array_intersect_key($now, $earlier) !== $earlier) {
            return 'changed';
        }
        $source = fourcmsImagesStoredFile($root, $category, $name);
        $digest = @hash_file('sha256', $output);
        if ($source === null || !is_string($digest) || !@mkdir($stage, 0700)) {
            return 'failed';
        }

        $ownedStage = true;
        if (@file_put_contents($stage . '/.htaccess', "Require all denied\n", LOCK_EX) !== strlen("Require all denied\n")
            || !@copy($output, $replacement) || @hash_file('sha256', $replacement) !== $digest
            || !@chmod($replacement, CHMOD_FILES) || !@mkdir($recovery, 0700)) {
            return 'failed';
        }
        $ownedRecovery = true;
        // A recovery copy has a separate inode, so later in-place edits cannot change it.
        if (!fourcmsRasterCopyExact($source, $backup, $earlier['proof']) || !@chmod($backup, 0600)) {
            return 'failed';
        }
        $record = json_encode([
            'image_id' => $id,
            'category_id' => $category,
            'image_type' => $options['image_type'],
            'restore_path' => trim($options['image_type'] === 'thumb' ? THUMB_DIR : MEDIA_DIR, '/') . '/' . $category . '/' . $name,
            'original_sha256' => $earlier['proof']['sha256'],
            'resized_sha256' => $digest,
            'created_at' => gmdate(DATE_ATOM),
        ], JSON_UNESCAPED_SLASHES);
        if ($record === false || @file_put_contents($recovery . '/recovery.json', $record . "\n", LOCK_EX) !== strlen($record) + 1
            || !@chmod($recovery . '/recovery.json', 0600)) {
            return 'failed';
        }
        $keepBackup = true;
        $backupPath = $backup;
        $original = fourcmsLocalMediaIdentity(dirname($source), $name, true, maxBytes: 64 * 1024 * 1024);
        if ($original !== $earlier['proof']) {
            return 'attention';
        }

        if (!@rename($replacement, $source)) {
            $keepBackup = fourcmsLocalMediaIdentity(dirname($source), $name, true, maxBytes: 64 * 1024 * 1024) !== $original;
            return $keepBackup ? 'attention' : 'failed';
        }
        $installed = fourcmsLocalMediaIdentity(dirname($source), $name, true, maxBytes: 64 * 1024 * 1024);
        return ($installed['sha256'] ?? null) === $digest ? 'saved' : 'attention';
    } catch (RuntimeException) {
        return $keepBackup ? 'attention' : 'failed';
    } finally {
        if ($ownedStage && is_dir($stage) && !is_link($stage)) {
            if (is_file($replacement)) {
                @unlink($replacement);
            }
            @unlink($stage . '/.htaccess');
            @rmdir($stage);
        }
        if ($ownedRecovery && !$keepBackup) {
            $manifest = $recovery . '/recovery.json';
            if ((!is_file($manifest) || @unlink($manifest)) && (!is_file($backup) || @unlink($backup))) {
                $backupPath = null;
                @rmdir($recovery);
            } else {
                error_log('4cms image resizing could not clean an unused recovery directory.');
            }
        }
        if ($locked) {
            try {
                fourcmsContentQuery('UNLOCK TABLES');
            } catch (RuntimeException) {
                error_log('4cms image resizing could not confirm table unlock.');
            }
        }
    }
}

function fourcmsResizerScan(array $categories, int $category, int $limit, array $options): array
{
    $ready = $skipped = [];
    $limited = false;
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
            $item = fourcmsResizerCandidate($row, $options);
            if ($item['state'] === 'ready') {
                $ready[] = $item;
                if (count($ready) === $limit) {
                    $limited = true;
                    break 2;
                }
            } elseif (count($skipped) < $limit) {
                $skipped[] = $item;
            } else {
                $limited = true;
            }
        }
    } while (count($records) === 100);

    return [[...$ready, ...$skipped], $limited];
}

function fourcmsResizerDispatch(string $action, array $input): never
{
    global $config, $site_sess, $user_info, $lang;
    header('Cache-Control: no-store');
    if (!in_array($action, ['selectoptions', 'selectoriginals', 'resizeimages', 'resizeoriginals'], true)) {
        http_response_code(404);
        exit;
    }
    $originals = in_array($action, ['selectoriginals', 'resizeoriginals'], true);
    $writing = in_array($action, ['resizeimages', 'resizeoriginals'], true);
    $kind = $originals ? 'media' : 'thumb';
    if ($writing || ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        fourcmsReviewRequirePost();
    }
    require_once ROOT_PATH . 'includes/image_utils.php';
    [$categories] = fourcmsImagesCategories();
    $copy = fourcmsResizerCopy();
    $owner = (int) $user_info['user_id'];
    $state = $site_sess->get_session_var('fourcms_resizer');
    $state = is_array($state) ? $state : [];
    $rawCategory = $input['cat_id'] ?? '0';
    $category = is_string($rawCategory) && isset($categories[$rawCategory]) ? (int) $rawCategory : 0;
    $rawLimit = $input['num_newimages'] ?? '10';
    $limit = is_string($rawLimit) && preg_match('/\A(?:[1-9]|[1-4][0-9]|50)\z/', $rawLimit) ? (int) $rawLimit : 10;
    $defaults = fourcmsUploadThumbnailDefaults($config);
    $width = $originals ? ($config['max_image_width'] ?: 1000) : $defaults['dimension'];
    $height = $originals ? ($config['max_image_height'] ?: 1000) : $defaults['dimension'];
    $options = [
        'image_type' => $kind,
        'dimension' => min(8192, max(1, (int) $width)),
        'height' => min(8192, max(1, (int) $height)),
        'resize_type' => in_array($defaults['resize_type'], [1, 2, 3], true) ? $defaults['resize_type'] : 1,
        'quality' => $originals ? 100 : $defaults['quality'],
    ];
    if (!$writing) {
        $receipt = $input['resize_receipt'] ?? null;
        if ($receipt !== null) {
            $entry = is_string($receipt) ? ($state[$receipt] ?? []) : [];
            if (isset($entry['results']) && $entry['owner'] === $owner && $entry['expires'] >= time()
                && ($entry['options']['image_type'] ?? null) === $kind) {
                unset($state[$receipt]);
                $site_sess->set_session_var('fourcms_resizer', $state);
                fourcmsResizerRender($categories, $entry['category'], $entry['limit'], $entry['options'], results: $entry['results']);
            }
            http_response_code(409);
            fourcmsResizerRender($categories, $category, $limit, $options, notice: $copy['expired'], isError: true);
        }
        if (!isset($input['num_newimages'])) {
            fourcmsResizerRender($categories, $category, $limit, $options);
        }

        $invalidOptions = [];
        if ((string) $category !== $rawCategory) {
            $invalidOptions['cat_id'] = true;
        }
        if ((string) $limit !== $rawLimit) {
            $invalidOptions['num_newimages'] = true;
        }
        // Old links may carry a type. A contradictory type cannot change this action's scope.
        if (array_key_exists('image_type', $input) && $input['image_type'] !== $kind) {
            $invalidOptions['image_type'] = true;
        }
        $mode = $input['resize_type'] ?? null;
        if (in_array($mode, ['1', '2', '3'], true)) {
            $options['resize_type'] = (int) $mode;
        } else {
            $invalidOptions['resize_type'] = true;
        }
        $unusedDimension = match ($mode) { '2' => 'height', '3' => 'dimension', default => null };
        foreach (['dimension' => [1, 8192], 'height' => [1, 8192], 'quality' => [0, 100]] as $field => [$min, $max]) {
            $value = $input[$field] ?? null;
            if (is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,3})\z/', $value)
                && (int) $value >= $min && (int) $value <= $max) {
                $options[$field] = (int) $value;
            } elseif ($field !== $unusedDimension) {
                $invalidOptions[$field] = true;
            }
        }
        if ($invalidOptions !== []) {
            http_response_code(422);
            fourcmsResizerRender($categories, $category, $limit, $options,
                notice: isset($invalidOptions['image_type']) ? $copy['wrong_type'] : $copy['invalid_options'],
                isError: true, invalidOptions: $invalidOptions);
        }

        [$rows, $limited] = fourcmsResizerScan($categories, $category, $limit, $options);
        $ready = array_filter($rows, static fn (array $row): bool => $row['state'] === 'ready');
        $ticket = null;
        if ($ready !== [] && fourcmsResizerRecoveryRoot() === null) {
            http_response_code(503);
            fourcmsResizerRender($categories, $category, $limit, $options, $rows,
                notice: $copy['recovery'], isError: true, recoveryBlocked: true, limited: $limited);
        }
        if ($ready !== []) {
            $ticket = bin2hex(random_bytes(24));
            $state[$ticket] = ['rows' => $rows, 'owner' => $owner, 'category' => $category, 'limit' => $limit,
                'options' => $options, 'limited' => $limited, 'expires' => time() + 1800];
            $site_sess->set_session_var('fourcms_resizer', array_slice($state, -6, null, true));
        }
        fourcmsResizerRender($categories, $category, $limit, $options, $rows, $ticket,
            notice: $ticket === null ? $copy['empty'] : null, limited: $limited);
    }

    $ticket = $input['resize_ticket'] ?? null;
    $entry = is_string($ticket) ? ($state[$ticket] ?? []) : [];
    if (!isset($entry['rows']) || $entry['owner'] !== $owner || $entry['expires'] < time()
        || ($entry['options']['image_type'] ?? null) !== $kind) {
        http_response_code(409);
        fourcmsResizerRender($categories, $category, $limit, $options, notice: $copy['expired'], isError: true);
    }
    $category = $entry['category'];
    $limit = $entry['limit'];
    $rows = $entry['rows'];
    $options = $entry['options'];
    $limited = $entry['limited'] ?? false;
    $available = array_column(array_filter($rows, static fn (array $row): bool => $row['state'] === 'ready'), null, 'image_id');
    $list = $input['image_list'] ?? null;
    $selectedIds = [];
    if (is_array($list)) {
        foreach (array_keys($available) as $id) {
            if (($list[$id] ?? null) === '1') {
                $selectedIds[$id] = true;
            }
        }
    }
    if ($selectedIds === [] || count($selectedIds) !== count($list) || count($selectedIds) > $limit) {
        http_response_code(422);
        fourcmsResizerRender($categories, $category, $limit, $options, $rows, $ticket,
            notice: $copy['select'], isError: true, selectedIds: $selectedIds, limited: $limited);
    }

    $recoveryRoot = fourcmsResizerRecoveryRoot();
    if ($recoveryRoot === null) {
        http_response_code(503);
        fourcmsResizerRender($categories, $category, $limit, $options, $rows, $ticket,
            notice: $copy['recovery'], isError: true, selectedIds: $selectedIds, recoveryBlocked: true, limited: $limited);
    }
    $lock = fourcmsCategoryWriteLock();
    if ($lock === null) {
        http_response_code(503);
        fourcmsResizerRender($categories, $category, $limit, $options, $rows, $ticket,
            notice: $copy['busy'], isError: true, selectedIds: $selectedIds, limited: $limited);
    }
    unset($state[$ticket]);
    $site_sess->set_session_var('fourcms_resizer', $state);
    $results = [];

    try {
        $root = $options['image_type'] === 'thumb' ? THUMB_PATH : MEDIA_PATH;
        foreach (array_keys($list) as $id) {
            $selected = $available[$id];
            $source = fourcmsImagesStoredFile($root, (int) $selected['cat_id'], $selected['name']);
            $backup = null;
            $status = 'changed';
            if ($source !== null) {
                $status = fourcmsRasterWithOutput($source, $selected['proof'], $options + ['frames' => $selected['frames']],
                    static function (string $output) use ($selected, $options, $recoveryRoot, &$backup): string {
                        return fourcmsResizerReplace($selected, $options, $output, $recoveryRoot, $backup);
                    });
            }
            $results[] = [
                'name' => $selected['name'], 'id' => $status === 'saved' ? (int) $id : null,
                'message' => $status === 'saved' ? $lang['resizing_image_success'] : $copy[$status], 'backup' => $backup,
            ];
        }
    } catch (RuntimeException) {
        $results[] = ['name' => '', 'id' => null, 'message' => $copy['attention'], 'backup' => null];
    } finally {
        fourcmsUploadCategoryRelease($lock);
    }

    $receipt = bin2hex(random_bytes(24));
    $state[$receipt] = ['category' => $category, 'limit' => $limit, 'options' => $options,
        'results' => $results, 'owner' => $owner, 'expires' => time() + 1800];
    $site_sess->set_session_var('fourcms_resizer', array_slice($state, -6, null, true));
    $reviewAction = $originals ? 'selectoriginals' : 'selectoptions';
    header('Location: ' . $site_sess->url('resizer.php?action=' . $reviewAction . '&resize_receipt=' . $receipt . '#resizer-response', '&'), true, 303);
    exit;
}
