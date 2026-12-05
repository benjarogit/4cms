<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-image-storage.php';
require_once ROOT_PATH . 'includes/fourcms-image-credit.php';
require_once ROOT_PATH . 'includes/fourcms-upload-file-limit.php';

function fourcmsImageEditCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'missing' => 'Dieses Bild ist nicht mehr verfügbar.',
            'invalid' => 'Prüfe den markierten Wert.',
            'invalid_date' => 'Gib ein gültiges Datum und eine vorhandene Uhrzeit in der angezeigten Zeitzone ein.',
            'stale' => 'Das Bild wurde seit dem Öffnen geändert. Prüfe den aktuellen Stand.',
            'failed' => 'Speichern fehlgeschlagen. Der bisherige Bildbestand wurde bestätigt.',
            'attention' => 'Das Ergebnis ist unklar. Prüfe Datensatz und Medien vor einem neuen Versuch.',
            'cleanup' => 'Das Bild ist gespeichert. Prüfe die verbliebenen Mediendateien.',
            'index' => 'Das Bild ist gespeichert. Der Suchindex konnte nicht vollständig aktualisiert werden.',
            'imported' => 'IPTC-Wert übernommen. Beim Speichern müssen eventuell zuvor ausgewählte Dateien erneut ausgewählt werden.',
        ],
        'es' => [
            'missing' => 'La imagen ya no está disponible.',
            'invalid' => 'Revisa el valor marcado.',
            'invalid_date' => 'Introduce una fecha y una hora válidas en la zona horaria indicada.',
            'stale' => 'La imagen ha cambiado. Revisa los datos actuales.',
            'failed' => 'No se pudo guardar. Se verificó el estado anterior.',
            'attention' => 'No se pudo verificar el resultado. Revisa el registro y sus archivos antes de reintentar.',
            'cleanup' => 'Se guardó la imagen. Revisa los archivos restantes.',
            'index' => 'Se guardó la imagen. No se pudo actualizar todo el índice de búsqueda.',
            'imported' => 'Se copió el valor IPTC. Vuelve a seleccionar los archivos antes de guardar.',
        ],
        default => [
            'missing' => 'This image is no longer available.',
            'invalid' => 'Check the marked value.',
            'invalid_date' => 'Enter a valid date and an existing time in the displayed time zone.',
            'stale' => 'This image changed after you opened the form. Review the current values.',
            'failed' => 'Could not save. The previous image record and media were verified.',
            'attention' => 'Could not verify the outcome. Review the record and files before trying again.',
            'cleanup' => 'The image was saved. Check the remaining media files.',
            'index' => 'The image was saved. The search index could not be fully updated.',
            'imported' => 'IPTC value copied. Reselect any files you chose earlier before saving.',
        ],
    };
}

function fourcmsImageEditAdditional(array $row): array
{
    global $additional_image_fields, $csrf_protection_name;
    $protected = ['image_id', 'image_name', 'image_description', 'image_keywords', 'cat_id', 'user_id', 'image_date',
        'image_media_file', 'image_thumb_file', 'image_download_url', 'image_active', 'image_allow_comments',
        'image_hits', 'image_votes', 'image_rating', 'image_downloads', 'image_comments', 'fourcms_credit',
        'action', 'revision', 'remote_file', 'remote_thumb_file', 'delete_thumb_file', 'update_counters', 'file', 'thumb_file', 'use_iptc',
        $csrf_protection_name];
    return array_filter(array_diff_key(array_intersect_key($additional_image_fields ?? [], $row), array_flip($protected)),
        static fn (mixed $definition, string $key): bool => preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $key) === 1
            && is_array($definition) && isset($definition[0], $definition[1]), ARRAY_FILTER_USE_BOTH);
}

function fourcmsImageEditRow(int $id): ?array
{
    return fourcmsReviewQuery('SELECT * FROM ' . IMAGES_TABLE . ' WHERE image_id = ?', [$id])->fetch_assoc();
}

function fourcmsImageEditCounters(): array
{
    return array_fill_keys(['image_downloads', 'image_votes', 'image_rating', 'image_hits'], true);
}

function fourcmsImageEditSnapshot(array $row, bool $includeCounters = false): array
{
    unset($row['image_comments']);
    return $includeCounters ? $row : array_diff_key($row, fourcmsImageEditCounters());
}

function fourcmsImageEditRevision(array $row): string
{
    global $site_sess;
    $key = $site_sess->get_session_var('fourcms_image_edit_key');
    if (!is_string($key) || strlen($key) !== 64) {
        $key = bin2hex(random_bytes(32));
        $site_sess->set_session_var('fourcms_image_edit_key', $key);
    }
    $snapshot = [fourcmsImageEditSnapshot($row), date_default_timezone_get(), fourcmsAdminDateOffset()];
    return hash_hmac('sha256', serialize($snapshot), $key)
        . '.' . hash_hmac('sha256', serialize(array_intersect_key($row, fourcmsImageEditCounters())), $key);
}

function fourcmsImageEditDefaults(array $row, array $additional): array
{
    $keys = ['image_name', 'image_description', 'image_keywords', 'image_download_url', 'cat_id', 'user_id',
        'image_active', 'image_allow_comments', 'image_downloads', 'image_votes', 'image_rating', 'image_hits'];
    $values = array_map(static fn ($value): string => (string) $value,
        array_intersect_key($row, array_fill_keys($keys, true) + $additional));
    $values['image_date'] = format_date('Y-m-d H:i:s', (int) $row['image_date']);
    $values['delete_thumb_file'] = '0';
    $values['update_counters'] = '0';
    foreach (['remote_file' => 'image_media_file', 'remote_thumb_file' => 'image_thumb_file'] as $field => $column) {
        $file = $row[$column];
        $values[$field] = is_remote($file) || is_local_file($file) ? $file : '';
    }
    return $values;
}

function fourcmsImageEditOwners(): array
{
    global $user_table_fields, $lang;
    $owners = [GUEST => $lang['userlevel_guest']];
    if (!empty($user_table_fields['user_id']) && !empty($user_table_fields['user_name'])) {
        $id = '`' . str_replace('`', '``', $user_table_fields['user_id']) . '`';
        $name = '`' . str_replace('`', '``', $user_table_fields['user_name']) . '`';
        $result = fourcmsReviewQuery("SELECT $id, $name FROM " . USERS_TABLE . " WHERE $id <> ? ORDER BY $name,$id", [GUEST]);
        while ($owner = $result->fetch_row()) {
            $owners[(int) $owner[0]] = (string) $owner[1];
        }
    }
    return $owners;
}

function fourcmsImageEditInput(array $post, array $defaults, array $additional): array
{
    $values = $defaults;
    $errors = [];
    $invalid = fourcmsImageEditCopy()['invalid'];
    foreach ($defaults as $field => $_) {
        if (!array_key_exists($field, $post)) {
            if ($field === 'delete_thumb_file' || $field === 'update_counters') {
                $values[$field] = '0';
            }
            continue;
        }
        $value = $post[$field];
        if (!is_string($value) || strlen($value) > 65535 || !preg_match('//u', $value) || str_contains($value, "\0")
            || ($field === 'update_counters' && !in_array($value, ['0', '1'], true))) {
            $errors[$field] = $invalid;
        } else {
            $values[$field] = trim($value);
        }
    }
    foreach ($additional as $field => $definition) {
        if ((($definition[2] ?? 0) == 1 && $values[$field] === '')
            || ($definition[1] === 'radio' && !in_array($values[$field], ['0', '1'], true))) {
            $errors[$field] = $invalid;
        }
    }
    return [$values, $errors];
}

function fourcmsImageEditReference(string $value): bool
{
    if (str_contains($value, '://')) {
        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($value);
        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !isset($parts['user']) && !isset($parts['pass']);
    }
    foreach ([[MEDIA_DIR, MEDIA_PATH], [THUMB_DIR, THUMB_PATH]] as [$public, $root]) {
        $prefix = trim($public, '/') . '/';
        if (!str_starts_with($value, $prefix)) {
            continue;
        }
        if (strpbrk($value, '?#') === false
            && preg_match('~\A([1-9][0-9]{0,9})/([^/]+)\z~u', substr($value, strlen($prefix)), $parts) === 1
            && (int) $parts[1] <= 4294967295 && !str_contains($parts[2], '%') && fourcmsReviewLocalName($parts[2])
            && (check_media_type($parts[2]) || check_thumb_type($parts[2]))
            && fourcmsImagesStoredFile($root, (int) $parts[1], $parts[2]) !== null) {
            return true;
        }
    }
    return false;
}

function fourcmsImageEditFields(array $row, array $values, array $categories, array $owners, array $additional): array
{
    $invalid = fourcmsImageEditCopy()['invalid'];
    $errors = [];
    foreach (['image_name', 'image_download_url', 'remote_file', 'remote_thumb_file'] as $key) {
        if (!preg_match('/\A[^\x00-\x1f\x7f]{0,255}\z/u', $values[$key]) || ($key === 'image_name' && $values[$key] === '')) {
            $errors[$key] = $invalid;
        }
    }
    if ($values['image_download_url'] !== '' && $values['image_download_url'] !== $row['image_download_url']
        && !fourcmsImageEditReference($values['image_download_url'])) {
        $errors['image_download_url'] = $invalid;
    }
    if (!isset($categories[$values['cat_id']]) || $values['cat_id'] === '0') {
        $errors['cat_id'] = $invalid;
    }
    if (!isset($owners[$values['user_id']]) && $values['user_id'] !== (string) $row['user_id']) {
        $errors['user_id'] = $invalid;
    }
    $date = $values['image_date'];
    // Keep accepting a calendar date without a time, as in the list filters.
    $timestamp = fourcmsReviewEditorTimestamp(strlen($date) === 10 ? $date . ' 00:00:00' : $date,
        isset($row['image_date']) ? (int) $row['image_date'] : null, fourcmsAdminDateOffset());
    if ($timestamp === null) {
        $errors['image_date'] = fourcmsImageEditCopy()['invalid_date'];
    }
    $fields = [
        'cat_id' => (int) $values['cat_id'], 'user_id' => (int) $values['user_id'], 'image_date' => $timestamp,
        'image_name' => $values['image_name'], 'image_description' => $values['image_description'],
        'image_keywords' => $values['image_keywords'] === $row['image_keywords'] ? $row['image_keywords']
            : implode(',', array_unique(array_filter(array_map('trim', preg_split('/[,\r\n]+/', $values['image_keywords'])), 'strlen'))),
        'image_download_url' => $values['image_download_url'],
        'image_media_file' => $row['image_media_file'], 'image_thumb_file' => $row['image_thumb_file'],
    ];
    foreach (['image_active', 'image_allow_comments', 'delete_thumb_file'] as $key) {
        if (!in_array($values[$key], ['0', '1'], true)) {
            $errors[$key] = $invalid;
        }
        if ($key !== 'delete_thumb_file') {
            $fields[$key] = (int) $values[$key];
        }
    }
    if ($values['update_counters'] === '1') {
        foreach (['image_downloads', 'image_votes', 'image_hits'] as $key) {
            if (!preg_match('/\A[0-9]{0,10}\z/', $values[$key]) || (int) $values[$key] > 4294967295) {
                $errors[$key] = $invalid;
            }
            $fields[$key] = (int) $values[$key];
        }
        if ($values['image_rating'] !== '' && !preg_match('/\A-?[0-9]{1,2}(?:\.[0-9]{1,2})?\z/', $values['image_rating'])) {
            $errors['image_rating'] = $invalid;
        }
        $fields['image_rating'] = number_format((float) $values['image_rating'], 2, '.', '');
    }
    return [$fields + array_intersect_key($values, $additional), $errors];
}

function fourcmsImageEditUpload(string $field, bool $thumbnail): ?array
{
    $file = $_FILES[$field] ?? null;
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($file['name'] ?? null)
        || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Invalid upload.');
    }
    $name = filterFileName($file['name']);
    $extension = get_file_extension($name);
    $mime_type_match = [];
    require ROOT_PATH . 'includes/upload_definitions.php';
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!fourcmsReviewLocalName($name) || !($thumbnail ? check_thumb_type($name) : check_media_type($name))
        || !in_array($type, $mime_type_match[$extension] ?? [], true)) {
        throw new InvalidArgumentException('Invalid upload type.');
    }
    return [$file['tmp_name'], $name];
}

function fourcmsImageEditMedia(array $row, array $values, array &$fields, array &$created, array &$obsolete): ?string
{
    global $config;
    $category = $fields['cat_id'];
    $previous = (int) $row['cat_id'];
    foreach ([['file', 'image_media_file', MEDIA_PATH, false], ['thumb_file', 'image_thumb_file', THUMB_PATH, true]]
        as [$field, $column, $root, $thumbnail]) {
        $root = rtrim($root, '/');
        $directory = $root . '/' . $previous;
        $name = $row[$column];
        $isReference = is_remote($name) || is_local_file($name);
        $remote = $values['remote_' . $field];
        $info = $previous > 0 && !is_link($root) && !$isReference ? fourcmsReviewStat($directory, $name) : null;
        $source = null;
        $candidate = $name;
        if ($thumbnail && $values['delete_thumb_file'] === '1') {
            $fields[$column] = '';
        } else {
            try {
                $upload = fourcmsImageEditUpload($field, $thumbnail);
            } catch (InvalidArgumentException) {
                return $field;
            }
            if ($upload !== null) {
                [$source, $candidate] = $upload;
                if ($previous === $category && $candidate === $name && (int) $config['upload_mode'] === 1) {
                    $candidate = get_file_name($candidate) . '_' . bin2hex(random_bytes(4)) . '.' . get_file_extension($candidate);
                }
            } elseif ($remote !== '' && $remote !== $name) {
                $path = (string) parse_url($remote, PHP_URL_PATH);
                if (!fourcmsImageEditReference($remote) || !($thumbnail ? check_thumb_type($path) : check_media_type($path))) {
                    return 'remote_' . $field;
                }
                $fields[$column] = $remote;
            } elseif ($previous !== $category && !$isReference && $name !== '') {
                if ($info === null) {
                    return $field;
                }
                $source = $directory . '/' . $name;
            }
        }
        if ($source !== null) {
            $fields[$column] = fourcmsReviewPublishFile($source, $root, $category, $candidate, $column, $created);
            if ($upload === null && fourcmsReviewStat($directory, $name) !== $info) {
                throw new RuntimeException('Source media changed while copying.');
            }
        }
        if ($info !== null && ($category !== $previous || $fields[$column] !== $name)) {
            $obsolete[$column] = [$directory, $name, $info];
        }
    }
    return null;
}

function fourcmsImageEditWrite(int $id, array $fields): void
{
    $assignments = implode(', ', array_map(static fn (string $field): string => '`' . $field . '` = ?', array_keys($fields)));
    fourcmsReviewQuery('UPDATE ' . IMAGES_TABLE . " SET $assignments WHERE image_id = ?", [...array_values($fields), $id]);
}

function fourcmsImageEditStoredValues(array $fields, ?array $row): bool
{
    if ($row === null) {
        return false;
    }
    foreach ($fields as $key => $value) {
        if ((string) $row[$key] !== (string) $value) {
            return false;
        }
    }
    return true;
}

function fourcmsImageEditCommit(array $row, array $fields): string
{
    $id = (int) $row['image_id'];
    $includesCounters = array_intersect_key($fields, fourcmsImageEditCounters()) !== [];
    fourcmsReviewQuery('LOCK TABLES ' . IMAGES_TABLE . ' WRITE', []);
    try {
        $latest = fourcmsImageEditRow($id);
        if ($latest === null || fourcmsImageEditSnapshot($latest, $includesCounters) !== fourcmsImageEditSnapshot($row, $includesCounters)) {
            return 'stale';
        }
        try {
            fourcmsImageEditWrite($id, $fields);
            if (fourcmsImageEditStoredValues($fields, fourcmsImageEditRow($id))) {
                return 'saved';
            }
        } catch (FourcmsReviewQueryError) {
            // MyISAM can retain a partial write. Verify the record before removing media.
        }
        $original = array_intersect_key($row, $fields);
        try {
            if (!fourcmsImageEditStoredValues($original, fourcmsImageEditRow($id))) {
                fourcmsImageEditWrite($id, $original);
            }
            return fourcmsImageEditStoredValues($original, fourcmsImageEditRow($id)) ? 'failed' : 'attention';
        } catch (FourcmsReviewQueryError) {
            return 'attention';
        }
    } finally {
        fourcmsReviewQuery('UNLOCK TABLES', []);
    }
}

function fourcmsImageEditCommitTagged(array $row, array $fields): string
{
    global $site_db, $search_match_fields, $search_index_types;
    require_once ROOT_PATH . 'includes/search_utils.php';
    $db = $site_db->connection;
    $driver = new mysqli_driver();
    $report = $driver->report_mode;
    $driver->report_mode = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
    $commitStarted = false;
    $id = (int) $row['image_id'];
    $includesCounters = array_intersect_key($fields, fourcmsImageEditCounters()) !== [];
    try {
        $db->begin_transaction();
        $latest = fourcmsReviewQuery('SELECT * FROM ' . IMAGES_TABLE . ' WHERE image_id = ? FOR UPDATE', [$id])->fetch_assoc();
        if ($latest === null || fourcmsImageEditSnapshot($latest, $includesCounters) !== fourcmsImageEditSnapshot($row, $includesCounters)) {
            $db->rollback();
            return 'stale';
        }
        fourcmsImageEditWrite($id, $fields);
        $stored = fourcmsImageEditRow($id);
        if (!fourcmsImageEditStoredValues($fields, $stored)) {
            throw new RuntimeException('The stored image could not be verified.');
        }
        fourcmsReviewQuery('DELETE FROM ' . WORDMATCH_TABLE . ' WHERE image_id = ?', [$id]);
        add_searchwords($id, array_intersect_key($stored, $search_match_fields));
        $commitStarted = true;
        $db->commit();
        return 'saved';
    } catch (RuntimeException) {
        try {
            $db->rollback();
        } catch (RuntimeException) {
            return 'attention';
        }
        return $commitStarted ? 'attention' : 'failed';
    } finally {
        $driver->report_mode = $report;
    }
}

function fourcmsImageEditIptc(array $row): array
{
    $path = fourcmsImagesStoredFile(MEDIA_PATH, (int) $row['cat_id'], $row['image_media_file']);
    if ($path === null || !is_readable($path) || !preg_match('/\.jpe?g\z/i', $path)) {
        return [];
    }
    $info = @getimagesize($path, $metadata);
    if (($info[2] ?? null) !== IMAGETYPE_JPEG || !isset($metadata['APP13'])) {
        return [];
    }
    $parsed = get_iptc_info($metadata['APP13']);
    $result = [];
    foreach (['image_name' => 'object_name', 'image_description' => 'caption', 'image_keywords' => 'keyword', 'image_date' => 'date_created'] as $field => $tag) {
        $value = $parsed[$tag] ?? '';
        if ($field === 'image_date') {
            $value = preg_match('/\A(\d{2})\.(\d{2})\.(\d{4})\z/', $value, $parts)
                ? $parts[3] . '-' . $parts[2] . '-' . $parts[1] . ' 00:00:00' : '';
        }
        if ($value !== '' && preg_match('//u', $value)) {
            $result[$field] = $value;
        }
    }
    return $result;
}

function fourcmsImageEditApply(array $row, array $values, array $fields): array
{
    require_once ROOT_PATH . 'includes/fourcms-tags.php';
    $transactional = $fields['image_keywords'] !== $row['image_keywords'] && fourcmsTagsAvailable();
    $created = $obsolete = [];
    try {
        $invalid = fourcmsImageEditMedia($row, $values, $fields, $created, $obsolete);
    } catch (RuntimeException) {
        return [fourcmsReviewDiscard($created) ? 'failed' : 'attention'];
    }
    if ($invalid !== null) {
        return fourcmsReviewDiscard($created) ? ['invalid', $invalid] : ['attention'];
    }
    try {
        $outcome = $transactional ? fourcmsImageEditCommitTagged($row, $fields) : fourcmsImageEditCommit($row, $fields);
    } catch (FourcmsReviewQueryError) {
        return ['attention'];
    }
    if ($outcome !== 'saved') {
        if ($outcome !== 'attention' && !fourcmsReviewDiscard($created)) {
            $outcome = 'attention';
        }
        return [$outcome];
    }
    $clean = fourcmsImageEditClean($obsolete, (int) $row['cat_id']);
    $index = $transactional || fourcmsImageEditIndex((int) $row['image_id'], $fields + $row);
    return ['saved', array_filter([$clean ? null : 'cleanup', $index ? null : 'index'])];
}

function fourcmsImageEditDispatch(string $action, array $input): never
{
    global $lang, $site_sess, $user_info;
    $saving = $action === 'updateimage';
    $requestedSource = $_GET['source'] ?? null;
    $source = fourcmsImagesSource($requestedSource);
    if ($saving) {
        fourcmsReviewRequirePost();
    }
    $rawId = $input['image_id'] ?? null;
    $id = is_string($rawId) && preg_match('/\A[1-9][0-9]{0,9}\z/', $rawId) && (int) $rawId <= 4294967295 ? (int) $rawId : 0;
    $lock = $saving ? fourcmsReviewLock() : null;
    $result = $notice = null;
    $errors = [];
    $copy = fourcmsImageEditCopy();
    try {
        $row = $id > 0 ? fourcmsImageEditRow($id) : null;
        if ($row !== null) {
            $additional = fourcmsImageEditAdditional($row);
            $values = fourcmsImageEditDefaults($row, $additional);
            [$categories] = fourcmsImagesCategories();
            $owners = fourcmsImageEditOwners();
            $owners[(int) $row['user_id']] ??= (string) $row['user_id'];
            $revision = fourcmsImageEditRevision($row);
            if ($saving) {
                $submitted = $input['revision'] ?? null;
                $changingCounters = ($input['update_counters'] ?? null) === '1';
                if (!is_string($submitted) || !($changingCounters ? hash_equals($revision, $submitted)
                    : hash_equals(explode('.', $revision, 2)[0], explode('.', $submitted, 2)[0]))) {
                    $result = ['stale'];
                } else {
                    $currentCounters = array_intersect_key($values, fourcmsImageEditCounters());
                    [$values, $errors] = fourcmsImageEditInput($input, $values, $additional);
                    if (!$changingCounters) {
                        $values = $currentCounters + $values;
                    }
                    if (isset($input['use_iptc'])) {
                        $iptc = fourcmsImageEditIptc($row);
                        $field = $input['use_iptc'];
                        if (is_string($field) && isset($iptc[$field])) {
                            $separator = match ($field) { 'image_description' => "\n", 'image_keywords' => ',', default => '' };
                            $values[$field] = $separator !== '' && $values[$field] !== ''
                                ? $values[$field] . $separator . $iptc[$field] : $iptc[$field];
                            unset($errors[$field]);
                            $notice = $copy['imported'];
                        } else {
                            $errors['general'] = $copy['invalid'];
                        }
                    } else {
                        [$fields, $fieldErrors] = fourcmsImageEditFields($row, $values, $categories, $owners, $additional);
                        $errors += $fieldErrors;
                        $fileError = fourcmsUploadFileLimitError($_FILES['file'] ?? null);
                        if ($fileError !== null) {
                            $errors['file'] = $fileError;
                        }
                        if ($values['delete_thumb_file'] !== '1') {
                            $thumbError = fourcmsUploadFileLimitError($_FILES['thumb_file'] ?? null);
                            if ($thumbError !== null) {
                                $errors['thumb_file'] = $thumbError;
                            }
                        }
                        if (array_key_exists('fourcms_credit', $row)) {
                            $replacement = ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
                                || ($values['remote_file'] !== '' && $values['remote_file'] !== $row['image_media_file']);
                            $choice = $input['confirm_credit'] ?? null;
                            if ($replacement || ($input['remove_credit'] ?? null) === '1') {
                                $fields['fourcms_credit'] = null;
                            }
                            if ($choice !== null) {
                                $credit = fourcmsImageCreditRead(MEDIA_PATH . '/' . (int) $row['cat_id'], $row['image_media_file']);
                                if ($replacement || $credit === [] || !is_string($choice)
                                    || !hash_equals(fourcmsImageCreditDigest($credit), $choice)) {
                                    $errors['general'] = fourcmsImageCreditCopy()['changed'];
                                } else {
                                    $fields['fourcms_credit'] = $choice;
                                }
                            }
                        }
                        if ($errors === []) {
                            $result = fourcmsImageEditApply($row, $values, $fields);
                        }
                    }
                }
            }
        }
    } catch (RuntimeException) {
        $result = ['attention'];
    } finally {
        if ($lock !== null) {
            fourcmsReviewUnlock($lock);
        }
    }
    if (($result[0] ?? null) === 'saved') {
        $messages = [$lang['image_edit_success']];
        foreach ($result[1] as $code) {
            $messages[] = $copy[$code];
        }
        $key = bin2hex(random_bytes(16));
        $receipts = (array) $site_sess->get_session_var('fourcms_image_edit_receipts');
        $receipts[$key] = [
            'image' => $id,
            'source' => $source,
            'user' => (int) $user_info['user_id'],
            'message' => implode(' ', $messages),
        ];
        $site_sess->set_session_var('fourcms_image_edit_receipts', array_slice($receipts, -12, null, true));
        header('Cache-Control: no-store');
        redirect(fourcmsImagesActionRoute('editimage', $source, $id) . '&receipt=' . $key . '#image-edit-response');
    }
    if ($result !== null) {
        $code = $result[0];
        http_response_code(match ($code) { 'stale', 'attention' => 409, 'invalid' => 422, default => 500 });
        $errors[$result[1] ?? 'general'] = $copy[$code];
        if ($code === 'stale' || $code === 'attention') {
            show_admin_header();
            echo '<p class="alert alert-warning" id="image-edit-response" role="alert" tabindex="-1">', fourcmsAdminEscape($copy[$code]),
                '</p><a class="btn" href="', fourcmsImagesHref(fourcmsImagesActionRoute('editimage', $source, $id)),
                '">', fourcmsAdminEscape($lang['edit']), '</a>';
            show_admin_footer();
            exit;
        }
    }
    if (!isset($row)) {
        http_response_code(404);
        $back = fourcmsImagesBack($source);
        $fromAudit = fourcmsImagesIsAuditRoute($back);
        $back = $fromAudit ? fourcmsImagesBack($source, $id) : $back;
        $backLabel = $fromAudit ? fourcmsImagesAuditBackLabel()
            : (fourcmsImagesIsBatchRoute($back) ? fourcmsImageEditViewCopy()['back_to_batch'] : $lang['nav_images_edit']);
        show_admin_header();
        echo '<p class="alert alert-warning" id="image-edit-response" role="alert" tabindex="-1">', fourcmsAdminEscape($copy['missing']),
            '</p><a class="btn" href="', fourcmsImagesHref($back), '">',
            fourcmsAdminEscape($backLabel), '</a>';
        show_admin_footer();
        exit;
    }
    if ($result === null && $errors !== []) {
        http_response_code(422);
    }
    $saved = false;
    $key = $_GET['receipt'] ?? null;
    if (!$saving && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
        && is_string($key) && preg_match('/\A[a-f0-9]{32}\z/', $key) === 1) {
        $receipts = (array) $site_sess->get_session_var('fourcms_image_edit_receipts');
        $receipt = $receipts[$key] ?? null;
        if ($receipt !== null && $receipt['image'] === $id && $receipt['source'] === $requestedSource
            && $receipt['user'] === (int) $user_info['user_id']) {
            $notice = $receipt['message'];
            $saved = true;
            unset($receipts[$key]);
            $site_sess->set_session_var('fourcms_image_edit_receipts', $receipts);
            header('Cache-Control: no-store');
        }
    }
    fourcmsImageEditRender($row, $values, $categories, $owners, $additional, $revision, $errors, $notice,
        $iptc ?? fourcmsImageEditIptc($row), $source, $saved);
}
