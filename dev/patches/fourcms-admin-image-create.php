<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';

function fourcmsImageCreateCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'retry' => 'Das Bild wurde nicht angelegt. Prüfe die Eingaben und wähle lokale Dateien erneut aus.',
            'attention' => 'Das Ergebnis ist unklar. Prüfe Bildliste und Dateien vor einem neuen Versuch.',
            'expired' => 'Das Formular wurde bereits abgesendet oder ist abgelaufen. Öffne ein neues Formular.',
            'unavailable' => 'Die Bilddaten konnten nicht geladen werden.',
            'category_missing' => 'Diese Kategorie ist nicht mehr verfügbar. Öffne einen Stapel und wähle eine andere Kategorie.',
        ],
        'es' => [
            'retry' => 'No se creó la imagen. Revisa los datos y vuelve a seleccionar los archivos locales.',
            'attention' => 'El resultado es incierto. Revisa la lista y los archivos antes de reintentar.',
            'expired' => 'El formulario ya se envió o caducó. Abre uno nuevo.',
            'unavailable' => 'No se pudieron cargar los datos de las imágenes.',
            'category_missing' => 'Esa categoría ya no está disponible. Abre un lote y elige otra categoría.',
        ],
        default => [
            'retry' => 'The image was not created. Review the fields and select local files again.',
            'attention' => 'The result is uncertain. Check the image list and files before trying again.',
            'expired' => 'The form was already submitted or has expired. Open a new form.',
            'unavailable' => 'Could not load the image settings.',
            'category_missing' => 'This category is unavailable. Open a batch and choose a different category.',
        ],
    };
}

function fourcmsImageCreateReference(string $value, bool $thumbnail): bool
{
    if (!fourcmsImageEditReference($value)) {
        return false;
    }
    if (is_remote($value)) {
        return (bool) ($thumbnail ? check_remote_thumb($value) : check_remote_media($value));
    }
    return (bool) ($thumbnail ? check_thumb_type($value) : check_media_type($value));
}

function fourcmsImageCreateValidate(array $input, array $rows, array $categories, array $owners, array $additional): array
{
    global $lang, $user_info;
    $errors = $fields = $uploads = [];
    foreach ($rows as $number => $defaults) {
        $post = [];
        foreach (array_keys($defaults) as $field) {
            if (array_key_exists($field . '_' . $number, $input)) {
                $post[$field] = $input[$field . '_' . $number];
            }
        }
        [$values, $errors[$number]] = fourcmsImageEditInput($post, $defaults, $additional);
        $values['user_id'] = $values['user_id'] === '0' ? (string) $user_info['user_id'] : $values['user_id'];
        $rows[$number] = $values;
        $empty = ['user_id' => $user_info['user_id'], 'image_download_url' => '', 'image_keywords' => '',
            'image_media_file' => '', 'image_thumb_file' => ''];
        [$fields[$number], $fieldErrors] = fourcmsImageEditFields($empty, $values + [
            'image_date' => '', 'delete_thumb_file' => '0', 'update_counters' => '0',
        ], $categories, $owners, $additional);
        $errors[$number] += $fieldErrors;
        foreach (['file' => false, 'thumb_file' => true] as $field => $thumbnail) {
            $reference = $values['remote_' . $field];
            $column = $thumbnail ? 'image_thumb_file' : 'image_media_file';
            $sizeError = fourcmsUploadFileLimitError($_FILES[$field . '_' . $number] ?? null);
            if ($sizeError !== null) {
                $errors[$number][$field] = $sizeError;
                continue;
            }
            try {
                $uploads[$number][$column] = fourcmsImageEditUpload($field . '_' . $number, $thumbnail);
            } catch (InvalidArgumentException) {
                $errors[$number][$field] = $lang['invalid_file_type'];
                continue;
            }
            if ($reference !== '') {
                if (!fourcmsImageCreateReference($reference, $thumbnail)) {
                    $errors[$number]['remote_' . $field] = $lang['invalid_file_type'];
                } else {
                    $fields[$number][$column] = $reference;
                }
            } elseif (!$thumbnail && $uploads[$number][$column] === null) {
                $errors[$number][$field] = $lang['no_image_file'];
            }
        }
    }
    return [$rows, array_filter($errors), $fields, $uploads];
}

function fourcmsImageCreateAutomaticThumbnail(string $name, int $category, array &$created, ?array $sourceProof = null): string
{
    global $config;
    if (fourcmsUploadThumbnailType($name) === null || ($sourceProof !== null && $sourceProof['size'] > 64 * 1024 * 1024)) {
        return '';
    }
    $temp = realpath(sys_get_temp_dir());
    $webRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? ROOT_PATH);
    if ($temp === false || $webRoot === false || $temp === $webRoot || str_starts_with($temp, $webRoot . '/')) {
        return '';
    }
    $nonce = bin2hex(random_bytes(12));
    $stage = $temp . '/fourcms-thumb-' . $nonce;
    if (!@mkdir($stage, 0700)) {
        return '';
    }
    $extension = get_file_extension($name);
    $destination = $stage . '/preview.' . $extension;
    $snapshot = $stage . '/source.' . $extension;
    try {
        $source = rtrim(MEDIA_PATH, '/') . '/' . $category . '/' . $name;
        $outputName = $name;
        if ($sourceProof !== null) {
            require_once ROOT_PATH . 'admin/fourcms-admin-raster.php';
            if (!fourcmsRasterCopyExact($source, $snapshot, $sourceProof)) {
                return '';
            }
            $source = $snapshot;
            // Do not turn a generated preview into a stem match for a different file.
            $outputName = 'thumb-import-' . $nonce . '.' . $extension;
        }
        return fourcmsCreateUploadThumbnail($source, $destination, $config)
            ? fourcmsReviewPublishFile($destination, rtrim(THUMB_PATH, '/'), $category, $outputName, 'image_thumb_file', $created)
            : '';
    } catch (RuntimeException | ValueError) {
        return '';
    } finally {
        foreach ([$destination, $snapshot] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        @rmdir($stage);
    }
}

function fourcmsImageCreateInsert(array $fields, array $uploads, bool $transactional, ?array $thumbnailSourceProof = null): array
{
    global $site_db, $config;
    $created = [];
    try {
        $category = $fields['cat_id'];
        foreach (['image_media_file' => MEDIA_PATH, 'image_thumb_file' => THUMB_PATH] as $column => $root) {
            if ($uploads[$column] !== null) {
                [$source, $name] = $uploads[$column];
                if ($column === 'image_thumb_file' && $uploads['image_media_file'] !== null) {
                    $name = get_file_name($fields['image_media_file']) . '.' . get_file_extension($name);
                }
                $fields[$column] = fourcmsReviewPublishFile($source, rtrim($root, '/'), $category, $name, $column, $created);
            }
        }
        if ($fields['image_thumb_file'] === '' && ($thumbnailSourceProof !== null
            || ($uploads['image_media_file'] !== null && (int) $config['auto_thumbnail'] === 1))) {
            $name = $fields['image_media_file'];
            $fields['image_thumb_file'] = fourcmsImageCreateAutomaticThumbnail($name, $category, $created, $thumbnailSourceProof);
            if ($thumbnailSourceProof !== null
                && fourcmsLocalMediaIdentity(rtrim(MEDIA_PATH, '/') . '/' . $category, $name) !== $thumbnailSourceProof) {
                return [fourcmsReviewDiscard($created) ? 'changed' : 'attention', null];
            }
        }
        if (!$transactional) {
            // MyISAM can retain a failed insert. The table lock makes this check unambiguous.
            $lastId = (int) fourcmsReviewQuery('SELECT MAX(image_id) FROM ' . IMAGES_TABLE, [])->fetch_row()[0];
        }
    } catch (RuntimeException) {
        return [fourcmsReviewDiscard($created) ? 'retry' : 'attention', null];
    }

    if ($transactional) {
        return [...fourcmsImageCreateTaggedInsert($fields, $created), $fields['image_thumb_file']];
    }

    $id = null;
    $confirmed = false;
    try {
        $columns = implode(', ', array_map(static fn (string $field): string => "`$field`", array_keys($fields)));
        $markers = implode(', ', array_fill(0, count($fields), '?'));
        fourcmsReviewQuery('INSERT INTO ' . IMAGES_TABLE . " ($columns) VALUES ($markers)", array_values($fields));
        $id = (int) $site_db->connection->insert_id;
        $confirmed = $id > 0 && fourcmsImageEditStoredValues($fields, fourcmsImageEditRow($id));
    } catch (FourcmsReviewQueryError) {
        // A single-row MyISAM insert can survive a failed AFTER INSERT trigger.
    }

    if ($confirmed) {
        return [fourcmsImageEditIndex($id, $fields, managedWrite: true) ? 'saved' : 'index', $id, $fields['image_thumb_file']];
    }

    try {
        $inserted = fourcmsReviewQuery('SELECT image_id FROM ' . IMAGES_TABLE . ' WHERE image_id > ? ORDER BY image_id LIMIT 2',
            [$lastId])->fetch_all(MYSQLI_NUM);
        $insertedId = isset($inserted[0][0]) ? (int) $inserted[0][0] : null;
        if (count($inserted) > 1 || ($id !== null && $id > 0 && $insertedId !== $id)) {
            return ['attention', null];
        }
        if ($insertedId !== null) {
            fourcmsReviewQuery('DELETE FROM ' . IMAGES_TABLE . ' WHERE image_id = ?', [$insertedId]);
            if (fourcmsImageEditRow($insertedId) !== null) {
                return ['attention', null];
            }
        }
        return [fourcmsReviewDiscard($created) ? 'retry' : 'attention', null];
    } catch (FourcmsReviewQueryError) {
        return ['attention', null];
    }
}

function fourcmsImageCreateTaggedInsert(array $fields, array $created): array
{
    global $site_db, $search_match_fields, $search_index_types;
    require_once ROOT_PATH . 'includes/search_utils.php';
    $db = $site_db->connection;
    $driver = new mysqli_driver();
    $report = $driver->report_mode;
    $driver->report_mode = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
    $committing = false;
    try {
        $db->begin_transaction();
        $columns = implode(', ', array_map(static fn(string $field): string => "`$field`", array_keys($fields)));
        $markers = implode(', ', array_fill(0, count($fields), '?'));
        fourcmsReviewQuery('INSERT INTO ' . IMAGES_TABLE . " ($columns) VALUES ($markers)", array_values($fields));
        $id = (int) $db->insert_id;
        if ($id < 1 || !fourcmsImageEditStoredValues($fields, fourcmsImageEditRow($id))) {
            throw new RuntimeException('The stored image could not be verified.');
        }
        add_searchwords($id, array_intersect_key($fields, $search_match_fields));
        $committing = true;
        $db->commit();
        return ['saved', $id];
    } catch (RuntimeException) {
        try {
            $db->rollback();
        } catch (RuntimeException) {
            return ['attention', null];
        }
        // A lost commit reply can hide a persisted image. Preserve its files in that case.
        return [!$committing && fourcmsReviewDiscard($created) ? 'retry' : 'attention', null];
    } finally {
        $driver->report_mode = $report;
    }
}

function fourcmsImageCreateCredit(int $id): array
{
    $row = fourcmsImageEditRow($id);
    return $row === null ? [] : fourcmsImageCreditRead(MEDIA_PATH . '/' . (int) $row['cat_id'], $row['image_media_file']);
}

function fourcmsImageCreateRedirect(string $receipt, bool $hasOpenImages): never
{
    global $site_sess;
    $route = fourcmsImageCreateReceiptRoute($receipt);
    header('Location: ' . $site_sess->url($route, '&') . ($hasOpenImages ? '#image-create-entry-1' : '#image-create-results'), true, 303);
    exit;
}

function fourcmsImageCreateDispatch(bool $writing, array $input): never
{
    global $site_db, $site_sess, $user_info, $lang, $action;
    $action = 'addimages';
    header('Cache-Control: no-store');
    if ($writing) {
        fourcmsReviewRequirePost();
    }
    $copy = fourcmsImageCreateCopy();
    $count = $input['num_newimages'] ?? '1';
    if (!is_string($count) || preg_match('/\A(?:[1-9]|10)\z/', $count) !== 1) {
        fourcmsReviewFail('bad_request', 400);
    }
    $ticket = $writing ? ($input['batch_ticket'] ?? null) : null;
    $session = $site_sess->get_session_var('fourcms_image_create');
    $batches = is_array($session) ? $session : [];
    $receipt = $input[$writing ? 'batch_context' : 'batch_receipt'] ?? null;
    $batchKey = $receipt ?? $ticket;
    $batch = is_string($batchKey) ? ($batches[$batchKey] ?? []) : [];
    $owned = $batch !== [] && $batch['expires'] >= time() && $batch['owner'] === (int) $user_info['user_id'];
    $hasReceipt = $owned && isset($batch['receipt']);
    $errors = $results = [];

    if ($writing && (!is_string($ticket) || !$owned || ($batch['count'] ?? null) !== (int) $count
        || ($receipt !== null ? !$hasReceipt || ($batch['ticket'] ?? null) !== $ticket : $hasReceipt))) {
        http_response_code(409);
        fourcmsImageCreateRender([], [], [], [], [0 => ['general' => $copy['expired']]]);
    }
    if (!$writing && $receipt !== null && !$hasReceipt) {
        http_response_code(410);
        fourcmsImageCreateRender([], [], [], [], [0 => ['general' => $copy['expired']]]);
    }

    try {
        [$categories] = fourcmsImagesCategories();
        $owners = fourcmsImageEditOwners();
        $additional = fourcmsImageEditAdditional($site_db->get_table_fields(IMAGES_TABLE));
    } catch (RuntimeException) {
        http_response_code(503);
        fourcmsImageCreateRender([], [], [], [], [0 => ['general' => $copy['unavailable']]]);
    }

    $destination = $writing || $hasReceipt ? ($batch['destination'] ?? null) : null;
    if (!$writing && $receipt === null && array_key_exists('cat_id', $input)) {
        $category = is_string($input['cat_id'])
            ? filter_var($input['cat_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($category === false || !isset($categories[$category])) {
            http_response_code(404);
            fourcmsImageCreateRender([], $categories, $owners, $additional, [0 => ['general' => $copy['category_missing']]]);
        }
        $destination = $category;
    }

    $defaults = [
        'image_name' => '', 'image_description' => '', 'image_keywords' => '', 'remote_file' => '', 'remote_thumb_file' => '',
        'image_download_url' => '', 'cat_id' => $writing ? '0' : (string) ($destination ?? 0), 'user_id' => (string) $user_info['user_id'],
        'image_active' => '1', 'image_allow_comments' => '1',
    ];
    foreach ($additional as $field => $definition) {
        $defaults[$field] = $definition[1] === 'radio' ? '1' : '';
    }
    $rows = array_fill(1, (int) $count, $defaults);
    $positions = $writing || $hasReceipt ? ($batch['positions'] ?? []) : [];
    if ($hasReceipt) {
        $results = $batch['receipt'][2];
        if (!$writing) {
            [$rows, $errors] = $batch['receipt'];
            $ticket = $batch['ticket'] ?? '';
        }
    }
    if ($destination !== null && !isset($categories[$destination])) {
        $destination = null;
    }

    if ($writing) {
        [$rows, $errors, $fields, $uploads] = fourcmsImageCreateValidate($input, $rows, $categories, $owners, $additional);
        if ($errors === []) {
            $lock = fourcmsCategoryWriteLock();
            if ($lock === null) {
                $errors[0] = ['general' => fourcmsReviewLabels()['busy']];
                if ($receipt !== null) {
                    $batches[$receipt]['receipt'] = [$rows, $errors, $results];
                    $site_sess->set_session_var('fourcms_image_create', $batches);
                }
                http_response_code(503);
                fourcmsImageCreateRender($rows, $categories, $owners, $additional,
                    $errors, $results, $ticket, $destination, $positions, $receipt);
            }
            // Invalidate the current form under the session lock before writing any image.
            unset($batches[$batchKey]);
            $site_sess->set_session_var('fourcms_image_create', $batches);
            try {
                require_once ROOT_PATH . 'includes/fourcms-tags.php';
                $transactional = fourcmsTagsAvailable();
                if (!$transactional) {
                    fourcmsReviewQuery('LOCK TABLES ' . CATEGORIES_TABLE . ' READ, ' . USERS_TABLE . ' READ, '
                        . IMAGES_TABLE . ' WRITE, ' . WORDMATCH_TABLE . ' WRITE, ' . WORDLIST_TABLE . ' WRITE', []);
                }
                try {
                    [$latestCategories] = fourcmsImagesCategories();
                    $latestOwners = fourcmsImageEditOwners();
                    foreach ($fields as $number => $image) {
                        if (!isset($latestCategories[$image['cat_id']], $latestOwners[$image['user_id']])) {
                            $errors[$number][!isset($latestCategories[$image['cat_id']]) ? 'cat_id' : 'user_id']
                                = fourcmsImageEditCopy()['invalid'];
                            continue;
                        }
                        foreach (['image_media_file' => 'remote_file', 'image_thumb_file' => 'remote_thumb_file']
                            as $column => $field) {
                            if ($uploads[$number][$column] === null && $image[$column] !== ''
                                && !fourcmsImageCreateReference($image[$column], $column === 'image_thumb_file')) {
                                $errors[$number][$field] = $lang['invalid_file_type'];
                            }
                        }
                        if ($image['image_download_url'] !== '' && !fourcmsImageEditReference($image['image_download_url'])) {
                            $errors[$number]['image_download_url'] = fourcmsImageEditCopy()['invalid'];
                        }
                        if (isset($errors[$number])) {
                            continue;
                        }
                        [$status, $id] = fourcmsImageCreateInsert($image, $uploads[$number], $transactional);
                        if ($status === 'retry') {
                            $errors[$number]['general'] = $copy['retry'];
                            continue;
                        }
                        $message = match ($status) {
                            'saved' => $lang['image_add_success'],
                            'index' => fourcmsImageEditCopy()['index'],
                            default => $copy['attention'],
                        };
                        $position = $positions[$number - 1] ?? $number;
                        $credit = $id !== null && isset($site_db->get_table_fields(IMAGES_TABLE)['fourcms_credit'])
                            ? fourcmsImageCreateCredit($id) : [];
                        $results[$position] = ['id' => $id, 'message' => $message, 'title' => $image['image_name'], 'credit' => $credit];
                        unset($rows[$number]);
                    }
                } finally {
                    if (!$transactional) {
                        fourcmsReviewQuery('UNLOCK TABLES', []);
                    }
                }
            } catch (RuntimeException) {
                $errors[0]['general'] = $copy['attention'];
                $rows = [];
            } finally {
                fourcmsUploadCategoryRelease($lock);
            }
            // Form fields use consecutive indexes even when retry entries keep their original labels.
            $retryRows = $retryErrors = $retryPositions = [];
            foreach ($rows as $number => $row) {
                $newNumber = count($retryRows) + 1;
                $retryRows[$newNumber] = $row;
                $retryErrors[$newNumber] = $errors[$number];
                $retryPositions[] = $positions[$number - 1] ?? $number;
            }
            if (isset($errors[0])) {
                $retryErrors[0] = $errors[0];
            }
            $receipt ??= bin2hex(random_bytes(16));
            ksort($results);
            $batches[$receipt] = ['owner' => (int) $user_info['user_id'], 'expires' => time() + 1800,
                'count' => count($retryRows), 'ticket' => $retryRows !== [] ? bin2hex(random_bytes(16)) : null,
                'receipt' => [$retryRows, $retryErrors, $results], 'destination' => $destination, 'positions' => $retryPositions];
            $site_sess->set_session_var('fourcms_image_create', array_slice($batches, -6, null, true));
            fourcmsImageCreateRedirect($receipt, $retryRows !== []);
        }
        unset($batches[$batchKey]);
        http_response_code(422);
    }

    if (!$hasReceipt || $writing || ($rows !== [] && $ticket === '')) {
        $ticket = bin2hex(random_bytes(16));
        $batch = ['count' => count($rows), 'expires' => time() + 1800,
            'owner' => (int) $user_info['user_id'], 'destination' => $destination, 'positions' => $positions];
        if ($receipt !== null) {
            $batch['ticket'] = $ticket;
            $batch['receipt'] = [$rows, $errors, $results];
        }
        $batches[$receipt ?? $ticket] = $batch;
        $site_sess->set_session_var('fourcms_image_create', array_slice($batches, -6, null, true));
    }
    fourcmsImageCreateRender($rows, $categories, $owners, $additional, $errors, $results, $ticket, $destination, $positions, $receipt);
}
