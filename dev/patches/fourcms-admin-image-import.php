<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';

function fourcmsImageImportCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'empty' => 'In dieser Auswahl wurden keine importierbaren Dateien gefunden.',
            'select' => 'Wähle Dateien aus der aktuellen Vorschau aus.',
            'title_error' => 'Prüfe die markierten Bildtitel.',
            'thumbnail_option' => 'Prüfe die Einstellung für Vorschaubilder.',
            'thumbnail_failed' => 'Die Vorschau konnte nicht erzeugt werden.',
            'thumbnail_created' => 'Vorschaubild erzeugt.',
            'expired' => 'Die Vorschau ist abgelaufen. Scanne das Verzeichnis erneut.',
            'changed' => 'Datei oder Kategorie hat sich geändert. Prüfe die nächste Vorschau.',
            'busy' => 'Der Bildbestand wird gerade geändert. Versuche es erneut.',
            'retry' => 'Das Bild wurde nicht angelegt. Scanne das Verzeichnis erneut.',
            'failed' => 'Der Import konnte nicht geprüft werden. Prüfe die Bildliste vor einem neuen Versuch.',
            'required' => 'Für Pflicht-Zusatzfelder steht der erweiterte Import zur Verfügung.',
            'registered' => 'Das Bild ist bereits registriert.',
        ],
        'es' => [
            'empty' => 'No se encontraron archivos importables en esta selección.',
            'select' => 'Selecciona archivos de la vista previa actual.',
            'title_error' => 'Revisa los títulos de imagen marcados.',
            'thumbnail_option' => 'Revisa la opción de miniaturas.',
            'thumbnail_failed' => 'No se pudo crear la miniatura.',
            'thumbnail_created' => 'Miniatura creada.',
            'expired' => 'La vista previa caducó. Vuelve a examinar el directorio.',
            'changed' => 'El archivo o la categoría cambió. Revisa la próxima vista previa.',
            'busy' => 'El catálogo de imágenes se está actualizando. Inténtalo de nuevo.',
            'retry' => 'No se creó la imagen. Vuelve a examinar el directorio.',
            'failed' => 'No se pudo verificar la importación. Revisa la lista antes de reintentar.',
            'required' => 'Usa la importación avanzada para los campos adicionales obligatorios.',
            'registered' => 'La imagen ya está registrada.',
        ],
        default => [
            'empty' => 'No importable files were found in this selection.',
            'select' => 'Select files from the current preview.',
            'title_error' => 'Review the marked image titles.',
            'thumbnail_option' => 'Review the thumbnail option.',
            'thumbnail_failed' => 'The thumbnail could not be generated.',
            'thumbnail_created' => 'Thumbnail generated.',
            'expired' => 'The preview expired. Scan the directory again.',
            'changed' => 'The file or category changed. Review it in the next scan.',
            'busy' => 'The image catalogue is being updated. Try again.',
            'retry' => 'The image was not created. Scan the directory again.',
            'failed' => 'The import could not be verified. Check the image list before retrying.',
            'required' => 'Use advanced import for required additional fields.',
            'registered' => 'The image is already registered.',
        ],
    };
}

function fourcmsImageImportDirectory(string $base, int $category): ?string
{
    $root = rtrim($base, '/');
    $path = $category === 0 ? $root : $root . '/' . $category;
    return !is_link($root) && !is_link($path) && is_dir($path) ? $path : null;
}

function fourcmsImageImportThumbnail(int $category, string $media): array
{
    $directory = fourcmsImageImportDirectory(THUMB_PATH, $category);
    $stem = get_file_name($media);
    if ($directory !== null && $stem !== false) {
        foreach (['jpg', 'JPG', 'jpeg', 'JPEG', 'gif', 'GIF', 'png', 'PNG'] as $suffix) {
            $name = $stem . '.' . $suffix;
            if (($identity = fourcmsLocalMediaIdentity($directory, $name, true)) !== null) {
                return [$name, $identity];
            }
        }
    }
    return ['', null];
}

function fourcmsImageImportThumbnailStatus(array $row): string
{
    if ($row['thumb'][0] !== '') {
        return 'thumbnail_existing';
    }
    return fourcmsUploadThumbnailType($row['name']) === null ? 'thumbnail_unsupported' : 'thumbnail_missing';
}

function fourcmsImageImportRegistered(int $category): array
{
    $rows = fourcmsContentQuery('SELECT image_media_file FROM ' . IMAGES_TABLE . ' WHERE cat_id = ?', [$category])
        ->fetch_all(MYSQLI_NUM);
    return array_fill_keys(array_column($rows, 0), true);
}

function fourcmsImageImportReferenced(int $category, string $name, bool $thumbnail = false): bool
{
    $base = trim($thumbnail ? THUMB_DIR : MEDIA_DIR, '/');
    $path = '/' . $base . ($category === 0 ? '' : '/' . $category) . '/' . $name;
    return fourcmsImageEditReferencedPath($path, $name);
}

function fourcmsImageImportScan(array $categories, int $category, bool $subcats): array
{
    global $site_db;
    $creditAvailable = isset($site_db->get_table_fields(IMAGES_TABLE)['fourcms_credit']);
    $ids = array_keys($categories);
    if ($category !== 0) {
        if (!$subcats) {
            $ids = [$category];
        } else {
            // Use stored parent IDs, since category names may contain the path separator.
            $parents = fourcmsContentQuery('SELECT cat_id, cat_parent_id FROM ' . CATEGORIES_TABLE)->fetch_all(MYSQLI_NUM);
            $children = [];
            foreach ($parents as [$id, $parent]) {
                $children[$parent][] = $id;
            }
            $branch = [];
            $queue = [$category];
            while ($queue !== []) {
                $id = array_pop($queue);
                if (!isset($branch[$id])) {
                    $branch[$id] = true;
                    array_push($queue, ...($children[$id] ?? []));
                }
            }
            $ids = array_values(array_intersect($ids, array_keys($branch)));
        }
    }

    $ready = $skipped = [];
    $limited = false;
    foreach ($ids as $id) {
        $directory = fourcmsImageImportDirectory(MEDIA_PATH, $id);
        if ($directory === null || !is_readable($directory)) {
            continue;
        }
        $registered = fourcmsImageImportRegistered($id);
        foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $entry) {
            $name = $entry->getFilename();
            if (str_starts_with($name, '.') || !$entry->isFile() && !$entry->isLink()) {
                continue;
            }
            $row = ['cat_id' => $id, 'name' => $name, 'title' => pathinfo($name, PATHINFO_FILENAME)];
            if (isset($registered[$name])) {
                $state = 'registered';
            } elseif ($entry->isLink() || !is_readable($entry->getPathname())) {
                $state = 'unreadable';
            } elseif (($identity = fourcmsLocalMediaIdentity($directory, $name)) !== null) {
                if (fourcmsImageImportReferenced($id, $name)) {
                    $state = 'registered';
                } else {
                    $credit = $creditAvailable ? fourcmsImageCreditRead($directory, $name) : [];
                    $ready[] = $row + ['state' => 'ready', 'media' => $identity,
                        'thumb' => fourcmsImageImportThumbnail($id, $name), 'credit' => $credit];
                    if (count($ready) === 50) {
                        $limited = true;
                        break 2;
                    }
                    continue;
                }
            } else {
                $state = 'unsupported';
            }
            if (count($skipped) < 50) {
                $skipped[] = $row + ['state' => $state];
            } else {
                $limited = true;
            }
        }
    }
    return [[...$ready, ...$skipped], $limited];
}

function fourcmsImageImportRedirect(string $receipt): never
{
    global $site_sess;
    header('Location: ' . $site_sess->url('checkimages.php?action=checkimages&import_receipt=' . $receipt . '#image-import-response', '&'), true, 303);
    exit;
}

function fourcmsImageImportDispatch(bool $writing, array $input): never
{
    global $site_sess, $site_db, $user_info, $lang;
    header('Cache-Control: no-store');
    if ($writing) {
        fourcmsReviewRequirePost();
    }

    [$categories] = fourcmsImagesCategories();
    $copy = fourcmsImageImportCopy();
    $owner = (int) $user_info['user_id'];
    $state = $site_sess->get_session_var('fourcms_image_import');
    $state = is_array($state) ? $state : [];
    $rawCategory = $input['cat_id'] ?? '0';
    $category = is_string($rawCategory) && preg_match('/\A[0-9]{1,10}\z/', $rawCategory)
        && isset($categories[(int) $rawCategory]) ? (int) $rawCategory : 0;
    $subcats = ($input['subcats'] ?? null) === '1';

    $receipt = $input['import_receipt'] ?? null;
    if (!$writing && $receipt !== null) {
        $entry = is_string($receipt) ? ($state[$receipt] ?? []) : [];
        if (isset($entry['results']) && $entry['owner'] === $owner && $entry['expires'] >= time()) {
            unset($state[$receipt]);
            $site_sess->set_session_var('fourcms_image_import', $state);
            fourcmsImageImportRender($categories, $entry['category'], results: $entry['results'], subcats: $entry['subcats']);
        }
        http_response_code(409);
        fourcmsImageImportRender($categories, $category, notice: $copy['expired'], isError: true, subcats: $subcats);
    }

    $fields = fourcmsImageEditAdditional($site_db->get_table_fields(IMAGES_TABLE));
    foreach ($fields as $definition) {
        if (!empty($definition[2])) {
            fourcmsImageImportRender($categories, $category, notice: $copy['required'], subcats: $subcats);
        }
    }
    if (!$writing) {
        if (!array_key_exists('cat_id', $input)) {
            fourcmsImageImportRender($categories, $category);
        }
        if ($rawCategory !== '0' && $category === 0) {
            http_response_code(404);
            fourcmsImageImportRender($categories, $category, notice: $copy['changed'], isError: true);
        }
        try {
            [$rows, $limited] = fourcmsImageImportScan($categories, $category, $subcats);
        } catch (RuntimeException) {
            http_response_code(503);
            fourcmsImageImportRender($categories, $category, notice: $copy['failed'], isError: true, subcats: $subcats);
        }
        $ticket = null;
        if ($rows !== [] && $rows[0]['state'] === 'ready') {
            $ticket = bin2hex(random_bytes(24));
            $state[$ticket] = ['rows' => $rows, 'owner' => $owner, 'category' => $category, 'subcats' => $subcats, 'limited' => $limited, 'expires' => time() + 1800];
            $site_sess->set_session_var('fourcms_image_import', array_slice($state, -6, null, true));
        }
        fourcmsImageImportRender($categories, $category, $rows, $ticket, notice: $ticket === null ? $copy['empty'] : null, subcats: $subcats, limited: $limited);
    }

    $ticket = $input['import_ticket'] ?? null;
    $entry = is_string($ticket) ? ($state[$ticket] ?? []) : [];
    if (!isset($entry['rows']) || $entry['owner'] !== $owner || $entry['expires'] < time()) {
        http_response_code(409);
        fourcmsImageImportRender($categories, $category, notice: $copy['expired'], isError: true);
    }
    $category = $entry['category'];
    $subcats = $entry['subcats'];
    $thumbnailOption = $input['generate_thumbnails'] ?? '0';
    $generateThumbnails = $thumbnailOption === '1';
    $invalidThumbnailOption = !in_array($thumbnailOption, ['0', '1'], true);
    $rows = $entry['rows'];
    $limited = $entry['limited'] ?? false;
    $ordered = $input['selected'] ?? null;
    $titles = $input['title'] ?? null;
    $chosen = [];
    $invalidSelection = !is_array($ordered) || !array_is_list($ordered) || count($ordered) > 50 || !is_array($titles);
    $invalidTitle = false;
    if (!$invalidSelection) {
        foreach ($ordered as $key) {
            if (!is_string($key) || !preg_match('/\A[0-9]{1,2}\z/', $key) || ($rows[$key]['state'] ?? '') !== 'ready') {
                $invalidSelection = true;
                continue;
            }

            $rows[$key]['selected'] = true;
            $rows[$key]['confirm_credit'] = !empty($rows[$key]['credit'])
                && ($input['confirm_credit'][$key] ?? null) === '1';
            $title = $titles[$key] ?? null;
            $normalized = is_string($title) ? trim($title) : '';
            if (preg_match('/\A[^\x00-\x1f\x7f]{1,255}\z/u', $normalized)) {
                $chosen[$key] = $normalized;
                $rows[$key]['title'] = $normalized;
                continue;
            }

            $rows[$key]['title'] = is_string($title) && strlen($title) <= 1020
                && preg_match('/\A[^\x00-\x1f\x7f]*\z/u', $title) ? $title : '';
            $rows[$key]['title_error'] = true;
            $invalidTitle = true;
        }
    }
    if ($invalidSelection || $invalidTitle || $invalidThumbnailOption || $chosen === []) {
        http_response_code(422);
        $error = $invalidThumbnailOption ? 'thumbnail_option' : ($invalidSelection || !$invalidTitle ? 'select' : 'title_error');
        fourcmsImageImportRender($categories, $category, $rows, $ticket, notice: $copy[$error],
            isError: true, subcats: $subcats, limited: $limited, generateThumbnails: $generateThumbnails);
    }

    $lock = fourcmsCategoryWriteLock();
    if ($lock === null) {
        http_response_code(503);
        fourcmsImageImportRender($categories, $category, $rows, $ticket, notice: $copy['busy'], isError: true, subcats: $subcats, limited: $limited, generateThumbnails: $generateThumbnails);
    }
    $results = [];
    unset($state[$ticket]);
    $site_sess->set_session_var('fourcms_image_import', $state);
    $locked = false;
    try {
        require_once ROOT_PATH . 'includes/fourcms-tags.php';
        $transactional = fourcmsTagsAvailable();
        if (!$transactional) {
            fourcmsContentQuery('LOCK TABLES ' . CATEGORIES_TABLE . ' READ, ' . IMAGES_TABLE . ' WRITE, '
                . WORDMATCH_TABLE . ' WRITE, ' . WORDLIST_TABLE . ' WRITE, ' . IMAGES_TEMP_TABLE . ' READ');
            $locked = true;
        }
        [$latest] = fourcmsImagesCategories();
        $registered = [];
        foreach ($chosen as $key => $title) {
            $row = $rows[$key];
            $id = $row['cat_id'];
            $name = $row['name'];
            $imageId = null;
            $directory = isset($latest[$id]) ? fourcmsImageImportDirectory(MEDIA_PATH, $id) : null;
            if ($directory === null || fourcmsLocalMediaIdentity($directory, $name) !== $row['media']
                || fourcmsImageImportThumbnail($id, $name) !== $row['thumb']
                || (!empty($rows[$key]['confirm_credit']) && fourcmsImageCreditRead($directory, $name) !== $row['credit'])) {
                $message = $copy['changed'];
            } else {
                $registered[$id] ??= fourcmsImageImportRegistered($id);
                if (isset($registered[$id][$name]) || fourcmsImageImportReferenced($id, $name)) {
                    $message = $copy['registered'];
                } else {
                    $thumbnailRequested = $generateThumbnails && fourcmsImageImportThumbnailStatus($row) === 'thumbnail_missing';
                    $import = fourcmsImageCreateInsert([
                        'cat_id' => $id, 'user_id' => $owner, 'image_name' => $title, 'image_description' => '',
                        'image_keywords' => '', 'image_active' => 1, 'image_allow_comments' => 1, 'image_date' => time(),
                        'image_media_file' => $name, 'image_thumb_file' => $row['thumb'][0], 'image_download_url' => '',
                    ] + (!empty($rows[$key]['confirm_credit'])
                        ? ['fourcms_credit' => fourcmsImageCreditDigest($row['credit'])] : []),
                        ['image_media_file' => null, 'image_thumb_file' => null], $transactional,
                        thumbnailSourceProof: $thumbnailRequested ? $row['media'] : null);
                    [$status, $imageId] = $import;
                    $message = match ($status) {
                        'saved' => $lang['image_add_success'],
                        'index' => fourcmsImageEditCopy()['index'],
                        'retry', 'changed' => $copy[$status],
                        default => $copy['failed'],
                    };
                    if ($imageId !== null) {
                        $registered[$id][$name] = true;
                        if ($thumbnailRequested) {
                            $message .= ' ' . $copy[($import[2] ?? '') === '' ? 'thumbnail_failed' : 'thumbnail_created'];
                        }
                    }
                }
            }
            $results[] = ['name' => $name, 'message' => $message, 'id' => $imageId];
        }
    } catch (RuntimeException) {
        $results[] = ['name' => '', 'message' => $copy['failed'], 'id' => null];
    } finally {
        if ($locked) {
            try {
                fourcmsContentQuery('UNLOCK TABLES');
            } catch (RuntimeException) {
                error_log('4cms image import could not confirm table unlock.');
            }
        }
        fourcmsUploadCategoryRelease($lock);
    }

    $receipt = bin2hex(random_bytes(24));
    $state[$receipt] = ['results' => $results, 'owner' => $owner, 'category' => $category,
        'subcats' => $subcats, 'expires' => time() + 1800];
    $site_sess->set_session_var('fourcms_image_import', array_slice($state, -6, null, true));
    fourcmsImageImportRedirect($receipt);
}

function fourcmsImageImportClassicCredit(string $directory, string $filename, int $index): string
{
    global $site_db;
    if (!isset($site_db->get_table_fields(IMAGES_TABLE)['fourcms_credit'])) {
        return '';
    }
    $credit = fourcmsImageCreditRead($directory, $filename);
    if ($credit === []) {
        return '';
    }
    $copy = fourcmsImageCreditCopy();
    return '<label class="form-check"><input class="form-check-input" type="checkbox" name="confirm_credit_' . $index
        . '" value="' . fourcmsImageCreditDigest($credit) . '"> <span class="form-check-label">'
        . fourcmsAdminEscape($copy['confirm']) . '</span></label><p class="form-hint text-break">'
        . fourcmsAdminEscape(fourcmsImageCreditText($credit)) . '</p>';
}

function fourcmsImageImportClassicGuard(string $action, array $input): void
{
    if ($action !== 'savenewimages' && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ($input['classic'] ?? null) === '1') {
            $category = $input['cat_id'] ?? null;
            if (is_string($category) && preg_match('/\A[1-9][0-9]{0,9}\z/', $category)) {
                [$categories] = fourcmsImagesCategories();
                if (isset($categories[(int) $category])) {
                    // The classic form reads these display defaults before a scan is submitted.
                    global $HTTP_POST_VARS;
                    $HTTP_POST_VARS['cat_id_p'] = $category;
                    $HTTP_POST_VARS['subcats'] = ($input['subcats'] ?? null) === '1' ? '1' : '0';
                }
            }
        }
        return;
    }
    fourcmsReviewRequirePost();
    $count = $input['num_newimages'] ?? '30';
    if (!is_string($count) || preg_match('/\A(?:[1-9][0-9]?|100)\z/', $count) !== 1) {
        fourcmsReviewFail('bad_request', 400);
    }
    foreach ($input as $value) {
        if (!is_string($value)) {
            fourcmsReviewFail('bad_request', 400);
        }
    }
    if ($action !== 'savenewimages') {
        return;
    }
    if (($input['auto_resize'] ?? '0') === '1' || ($input['annotate'] ?? '0') === '1' || ($input['big'] ?? '0') === '1') {
        fourcmsReviewFail('bad_request', 400);
    }
    foreach (['auto_resize', 'auto_thumbs', 'big', 'annotate', 'detailed'] as $flag) {
        if (!in_array($input[$flag] ?? '0', ['', '0', '1'], true)) {
            fourcmsReviewFail('bad_request', 400);
        }
    }
    $folder = $input['big_folder'] ?? 'big';
    if (($input['big'] ?? '0') === '1' && !preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,80}\z/', $folder)) {
        fourcmsReviewFail('bad_request', 400);
    }

    // The classic script owns the rest of the response and connection lifetime.
    fourcmsReviewLock();
    [$categories] = fourcmsImagesCategories();
    $sources = [];
    for ($i = 1; $i <= (int) $count; $i++) {
        $selected = $input['addimage_' . $i] ?? '0';
        if (!in_array($selected, ['', '0', '1'], true)) {
            fourcmsReviewFail('bad_request', 400);
        }
        if ($selected !== '1') {
            continue;
        }
        $old = $input['old_cat_id_' . $i] ?? '';
        $new = $input['cat_id_' . $i] ?? '';
        $name = $input['image_media_file_' . $i] ?? '';
        $thumb = $input['image_thumb_file_' . $i] ?? '';
        if (!preg_match('/\A[0-9]{1,10}\z/', $old) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $new)
            || ((int) $old !== 0 && !isset($categories[(int) $old])) || !isset($categories[(int) $new])
            || $name !== trim($name) || $thumb !== trim($thumb)
            || !fourcmsReviewLocalName($name) || !check_media_type($name)
            || ($thumb !== '' && $thumb !== '0' && (!fourcmsReviewLocalName($thumb) || !check_thumb_type($thumb)))) {
            fourcmsReviewFail('bad_request', 400);
        }

        $source = fourcmsImageImportDirectory(MEDIA_PATH, (int) $old);
        if ($source === null || fourcmsLocalMediaIdentity($source, $name, classic: true) === null
            || isset($sources[(int) $old][$name]) || isset(fourcmsImageImportRegistered((int) $old)[$name])
            || fourcmsImageImportReferenced((int) $old, $name)) {
            fourcmsReviewFail('bad_request', 409);
        }
        $sources[(int) $old][$name] = true;
        foreach ([MEDIA_PATH, THUMB_PATH] as $base) {
            $root = fourcmsImageImportDirectory($base, 0);
            if ($root === null || is_link($root . '/' . (int) $new)
                || ($base === THUMB_PATH && (int) $old !== 0 && is_link($root . '/' . (int) $old))) {
                fourcmsReviewFail('bad_request', 400);
            }
        }
        $thumbFolder = fourcmsImageImportDirectory(THUMB_PATH, (int) $old);
        if ($thumb !== '' && $thumb !== '0' && $thumbFolder !== null
            && (is_link($thumbFolder . '/' . $thumb) || fourcmsImageImportReferenced((int) $old, $thumb, true)
            || fourcmsContentQuery('SELECT 1 FROM ' . IMAGES_TABLE . ' WHERE cat_id=? AND image_thumb_file=? LIMIT 1',
                [(int) $old, $thumb])->fetch_row() !== null)) {
            fourcmsReviewFail('bad_request', 409);
        }
        if ((int) $new !== (int) $old && $thumb !== '' && $thumb !== '0') {
            $destination = rtrim(THUMB_PATH, '/') . '/' . (int) $new . '/';
            $candidate = filterFileName(get_file_name($name) . '.' . get_file_extension($thumb));
            if (file_exists($destination . $candidate) || is_link($destination . $candidate)) {
                fourcmsReviewFail('bad_request', 409);
            }
        }
        if (($input['big'] ?? '0') === '1' && (is_link($source . '/' . $folder)
            || is_link($source . '/' . $folder . '/' . $name)
            || is_link(rtrim(MEDIA_PATH, '/') . '/' . (int) $new . '/' . $folder))) {
            fourcmsReviewFail('bad_request', 400);
        }
    }
}
