<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-image-storage.php';

function fourcmsReviewLabels(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'keep' => 'Zurückstellen', 'approve' => 'Freigeben', 'reject' => 'Ablehnen und Dateien entfernen',
            'decision' => 'Entscheidung', 'apply' => 'Entscheidungen anwenden', 'previous' => 'Zurück', 'next' => 'Weiter',
            'missing' => 'Eintrag nicht mehr verfügbar.',
            'no_album' => 'Album fehlt. Wähle beim Bearbeiten ein vorhandenes Album.',
            'no_preview' => 'Vorschaudatei fehlt oder ist ungültig. Ersetze oder entferne sie beim Bearbeiten.',
            'no_original' => 'Mediendatei fehlt oder ist ungültig. Ergänze sie beim Bearbeiten.',
            'not_processed' => 'Übersprungen, weil eine frühere Entscheidung im Stapel nicht bestätigt werden konnte.',
            'empty' => 'Keine ausstehenden Bilder für diese Auswahl.', 'unchanged' => 'Keine Entscheidungen angewendet.',
            'approved' => 'Bild freigegeben.', 'rejected' => 'Bild abgelehnt.', 'updated' => 'Bild gespeichert.',
            'result_title' => 'Ergebnis der Bildprüfung',
            'return_image' => 'Zurück zum Eintrag', 'return_missing' => 'Dieses Bild steht nicht mehr auf dieser Seite der Warteschlange.',
            'review_fields' => 'Prüfe deine Eingaben',
            'required_field' => 'Fülle dieses Feld aus.',
            'invalid_album' => 'Wähle ein vorhandenes Album.',
            'invalid_account' => 'Wähle ein Konto aus der Liste.',
            'unavailable_account' => 'Konto nicht verfügbar',
            'invalid_download' => 'Gib eine gültige Adresse für diesen Download ein.',
            'invalid_remote' => 'Gib eine HTTP(S)-Adresse mit passender Dateiendung ein.',
            'retry_files' => 'Wähle lokale Ersatzdateien vor dem erneuten Speichern noch einmal aus.',
            'view_published' => 'In der Galerie ansehen',
            'failed' => 'Änderung fehlgeschlagen. Der Eintrag bleibt in der Warteschlange.',
            'attention' => 'Änderung konnte nicht vollständig bestätigt werden. Bitte Datenbank und Dateien vor einem neuen Versuch prüfen.',
            'cleanup' => 'Entscheidung gespeichert. Die Dateibereinigung oder der Suchindex braucht eine Prüfung.',
            'bad_request' => 'Die übermittelten Daten sind ungültig.', 'busy' => 'Die Bildfreischaltung ist gerade belegt. Bitte erneut versuchen.',
            'invalid_date' => 'Gib ein gültiges Datum mit Uhrzeit im angegebenen Format ein.',
            'date_hint' => 'Leer lassen, um das aktuelle Datum und die aktuelle Uhrzeit zu verwenden.',
            'post' => 'Diese Aktion erfordert das Freischaltungsformular.', 'csrf' => 'Die Sitzung konnte nicht bestätigt werden. Bitte das Formular erneut öffnen.',
        ],
        'es' => [
            'keep' => 'Dejar pendiente', 'approve' => 'Aprobar', 'reject' => 'Rechazar y eliminar archivos',
            'decision' => 'Decisión', 'apply' => 'Aplicar decisiones', 'previous' => 'Anterior', 'next' => 'Siguiente',
            'missing' => 'El elemento ya no está disponible.',
            'no_album' => 'Falta el álbum. Selecciona un álbum existente al editar.',
            'no_preview' => 'La vista previa falta o no es válida. Reemplázala o elimínala al editar.',
            'no_original' => 'El archivo multimedia falta o no es válido. Añádelo al editar.',
            'not_processed' => 'Sin procesar porque no se pudo confirmar una decisión anterior del lote.',
            'empty' => 'No hay imágenes pendientes para esta selección.', 'unchanged' => 'No se aplicaron decisiones.',
            'approved' => 'Imagen aprobada.', 'rejected' => 'Imagen rechazada.', 'updated' => 'Imagen guardada.',
            'result_title' => 'Resultado de la revisión',
            'return_image' => 'Volver al elemento', 'return_missing' => 'Esta imagen ya no está en esta página de la cola.',
            'review_fields' => 'Revisa los datos introducidos',
            'required_field' => 'Completa este campo.',
            'invalid_album' => 'Selecciona un álbum existente.',
            'invalid_account' => 'Selecciona una cuenta de la lista.',
            'unavailable_account' => 'Cuenta no disponible',
            'invalid_download' => 'Introduce una dirección válida para esta descarga.',
            'invalid_remote' => 'Introduce una dirección HTTP(S) con una extensión de archivo compatible.',
            'retry_files' => 'Vuelve a seleccionar los archivos locales de reemplazo antes de guardar.',
            'view_published' => 'Ver en la galería',
            'failed' => 'No se pudo guardar. La imagen sigue pendiente.',
            'attention' => 'No se pudo confirmar el cambio completo. Revisa la base de datos y los archivos antes de reintentar.',
            'cleanup' => 'Decisión guardada. Comprueba la limpieza de archivos o el índice de búsqueda.',
            'bad_request' => 'Los datos enviados no son válidos.', 'busy' => 'La revisión está ocupada. Inténtalo de nuevo.',
            'invalid_date' => 'Introduce una fecha y hora válidas con el formato indicado.',
            'date_hint' => 'Déjalo en blanco para usar la fecha y hora actuales.',
            'post' => 'Esta acción requiere el formulario de revisión.', 'csrf' => 'No se pudo verificar la sesión. Abre de nuevo el formulario.',
        ],
        default => [
            'keep' => 'Keep pending', 'approve' => 'Approve', 'reject' => 'Reject and remove files',
            'decision' => 'Decision', 'apply' => 'Apply decisions', 'previous' => 'Previous', 'next' => 'Next',
            'missing' => 'This item is no longer available.',
            'no_album' => 'The album is missing. Choose an existing album in the editor.',
            'no_preview' => 'The preview file is missing or invalid. Replace or remove it in the editor.',
            'no_original' => 'The media file is missing or invalid. Add it in the editor.',
            'not_processed' => 'Not processed because an earlier decision in this batch could not be confirmed.',
            'empty' => 'No pending images match this selection.', 'unchanged' => 'No decisions applied.',
            'approved' => 'Image approved.', 'rejected' => 'Image rejected.', 'updated' => 'Image saved.',
            'result_title' => 'Image review result',
            'return_image' => 'Return to the entry', 'return_missing' => 'This image is no longer on this page of the queue.',
            'review_fields' => 'Check your entries',
            'required_field' => 'Complete this field.',
            'invalid_album' => 'Choose an existing album.',
            'invalid_account' => 'Choose an account from the list.',
            'unavailable_account' => 'Account unavailable',
            'invalid_download' => 'Enter a valid address for this download.',
            'invalid_remote' => 'Enter an HTTP(S) address with a supported file extension.',
            'retry_files' => 'Select local replacement files again before saving.',
            'view_published' => 'View in gallery',
            'failed' => 'Could not save the change. The image remains pending.',
            'attention' => 'The change could not be fully confirmed. Check the database and files before retrying.',
            'cleanup' => 'Decision saved. File cleanup or the search index needs checking.',
            'bad_request' => 'The submitted data is invalid.', 'busy' => 'Image review is busy. Please try again.',
            'invalid_date' => 'Enter a valid date and time in the format shown.',
            'date_hint' => 'Leave blank to use the current date and time.',
            'post' => 'This action requires the review form.', 'csrf' => 'The session could not be verified. Open the form again.',
        ],
    };
}

function fourcmsReviewFail(string $message, int $status): never
{
    http_response_code($status);
    show_admin_header();
    echo '<p class="alert alert-danger" role="alert">', fourcmsAdminEscape(fourcmsReviewLabels()[$message]), '</p>';
    show_admin_footer();
    exit;
}

function fourcmsReviewRequirePost(): void
{
    global $csrf_protection_name;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        fourcmsReviewFail('post', 405);
    }
    if (!is_string($_POST[$csrf_protection_name] ?? null) || csrf_check() === false) {
        fourcmsReviewFail('csrf', 403);
    }
}

function fourcmsReviewToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

final class FourcmsReviewQueryError extends RuntimeException
{
}

function fourcmsReviewQuery(string $sql, array $parameters): mysqli_result|true
{
    global $site_db;
    try {
        $result = $site_db->connection->execute_query($sql, $parameters);
    } catch (mysqli_sql_exception $error) {
        throw new FourcmsReviewQueryError('Review query failed.', 0, $error);
    }
    if ($result === false) {
        throw new FourcmsReviewQueryError('Review query failed.');
    }
    return $result;
}

function fourcmsReviewLock(): string
{
    global $db_name;
    $name = hash('sha256', $db_name . ':4cms-review:' . IMAGES_TEMP_TABLE);
    try {
        $result = fourcmsReviewQuery('SELECT GET_LOCK(?, 2)', [$name]);
        if ((int) $result->fetch_row()[0] === 1) {
            return $name;
        }
    } catch (FourcmsReviewQueryError) {
        // The operator can retry without a partial moderation write.
    }
    fourcmsReviewFail('busy', 503);
}

function fourcmsReviewUnlock(string $name): void
{
    try {
        fourcmsReviewQuery('SELECT RELEASE_LOCK(?)', [$name]);
    } catch (FourcmsReviewQueryError) {
        // Closing the connection also releases the lock.
    }
}

function fourcmsReviewRow(int $id): ?array
{
    return fourcmsReviewQuery('SELECT * FROM ' . IMAGES_TEMP_TABLE . ' WHERE image_id = ?', [$id])->fetch_assoc();
}

function fourcmsReviewRemote(string $value, bool $thumbnail): bool
{
    if (!filter_var($value, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parts = parse_url($value);
    if (!in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }
    $path = $parts['path'] ?? '';
    return $thumbnail ? check_thumb_type($path) : check_media_type($path);
}

function fourcmsReviewFiles(array $row): array
{
    $files = [];
    foreach (['image_media_file' => MEDIA_TEMP_PATH, 'image_thumb_file' => THUMB_TEMP_PATH] as $column => $root) {
        $name = $row[$column];
        $info = fourcmsReviewStat($root, $name);
        if ($info !== null) {
            $files[$column] = [$root, $name, $info];
        }
    }
    return $files;
}

function fourcmsReviewSourceKind(string $name, bool $hasFile, bool $thumbnail): string
{
    if ($thumbnail && $name === '') {
        return 'omitted';
    }
    if (fourcmsReviewRemote($name, $thumbnail)) {
        return 'remote';
    }
    return $hasFile && ($thumbnail ? check_thumb_type($name) : check_media_type($name)) ? 'local' : 'unavailable';
}

function fourcmsReviewClean(array $files): bool
{
    $clean = true;
    foreach ($files as $column => [$root, $name, $expected]) {
        try {
            $remaining = fourcmsReviewQuery(
                'SELECT 1 FROM ' . IMAGES_TEMP_TABLE . " WHERE $column = ? LIMIT 1", [$name],
            )->fetch_row();
            if ($remaining !== null) {
                continue;
            }
            $current = fourcmsReviewStat($root, $name);
            if ($current !== null && ($current !== $expected || !@unlink($root . '/' . $name))) {
                $clean = false;
            }
        } catch (FourcmsReviewQueryError) {
            $clean = false;
        }
    }
    return $clean;
}

function fourcmsReviewPublishFile(string $source, string $root, int $category, string $name, string $column, array &$created): string
{
    $directory = $root . '/' . $category;
    if (!is_dir($root) || is_link($root) || (!is_dir($directory) && !@mkdir($directory, 0755))) {
        throw new RuntimeException('Invalid review storage.');
    }
    return fourcmsReviewPlaceFile($source, $directory, $name, IMAGES_TABLE, $column, $category, $created);
}

function fourcmsReviewPlaceFile(string $source, string $directory, string $name, string $table, string $column, ?int $category, array &$created): string
{
    global $config;
    if (!fourcmsReviewLocalName($name) || !is_dir($directory) || is_link($directory)) {
        throw new RuntimeException('Invalid review storage.');
    }
    $staged = @tempnam($directory, '.review-');
    if ($staged === false || dirname($staged) !== realpath($directory)) {
        if ($staged !== false) {
            @unlink($staged);
        }
        throw new RuntimeException('Could not stage review file.');
    }
    $published = null;
    try {
        if (!@copy($source, $staged) || !@chmod($staged, 0644)) {
            throw new RuntimeException('Could not copy review file.');
        }
        for ($number = 1; $number <= 1000; $number++) {
            $candidate = $number === 1 ? $name : get_file_name($name) . '_' . $number . '.' . get_file_extension($name);
            $destination = $directory . '/' . $candidate;
            $where = $category === null ? "$column = ?" : "cat_id = ? AND $column = ?";
            $params = $category === null ? [$candidate] : [$category, $candidate];
            $existing = fourcmsReviewQuery("SELECT 1 FROM $table WHERE $where LIMIT 1", $params)->fetch_row();
            if ($existing === null && !is_link($destination) && !file_exists($destination) && @link($staged, $destination)) {
                $published = $candidate;
                break;
            }
            if ((int) $config['upload_mode'] !== 2 || ($existing === null && !file_exists($destination) && !is_link($destination))) {
                break;
            }
        }
    } finally {
        @unlink($staged);
    }
    if ($published === null) {
        throw new RuntimeException('Could not publish review file without a collision.');
    }
    // Unlinking the staging name also changes the published inode's ctime.
    $created[] = [$directory, $published, fourcmsReviewStat($directory, $published)];
    return $published;
}

function fourcmsReviewDiscard(array $created): bool
{
    $clean = true;
    foreach ($created as [$directory, $name, $expected]) {
        $current = fourcmsReviewStat($directory, $name);
        $path = $directory . '/' . $name;
        if ($expected === null || ($current === null && (file_exists($path) || is_link($path)))
            || ($current !== null && ($expected !== $current || !@unlink($path)))) {
            $clean = false;
        }
    }
    return $clean;
}

function fourcmsReviewDropPending(int $id): bool
{
    global $site_db;
    $connection = $site_db->connection;
    fourcmsReviewQuery('DELETE FROM ' . IMAGES_TEMP_TABLE . ' WHERE image_id = ?', [$id]);
    return $connection->affected_rows === 1;
}

/** @return array{string, ?int} Status and confirmed published ID. */
function fourcmsReviewApprove(array $row, array $files): array
{
    global $site_db, $additional_image_fields, $search_match_fields;
    $id = (int) $row['image_id'];
    $category = (int) $row['cat_id'];
    $connection = $site_db->connection;
    if (!fourcmsReviewQuery('SELECT 1 FROM ' . CATEGORIES_TABLE . ' WHERE cat_id = ?', [$category])->fetch_row()) {
        return ['failed', null];
    }

    $fields = [
        'cat_id' => $category, 'user_id' => (int) $row['user_id'], 'image_name' => $row['image_name'],
        'image_description' => $row['image_description'], 'image_keywords' => $row['image_keywords'],
        'image_date' => time(), 'image_media_file' => $row['image_media_file'],
        'image_thumb_file' => $row['image_thumb_file'], 'image_download_url' => $row['image_download_url'],
    ];
    if (!empty($additional_image_fields)) {
        $columns = $site_db->get_table_fields(IMAGES_TABLE);
        foreach (array_keys($additional_image_fields) as $column) {
            if (preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $column) && isset($columns[$column], $row[$column])) {
                $fields[$column] ??= $row[$column];
            }
        }
    }
    $created = [];
    try {
        foreach (['image_media_file' => MEDIA_PATH, 'image_thumb_file' => THUMB_PATH] as $column => $root) {
            $thumbnail = $column === 'image_thumb_file';
            $value = $fields[$column];
            $kind = fourcmsReviewSourceKind($value, isset($files[$column]), $thumbnail);
            if ($kind === 'omitted' || $kind === 'remote') {
                continue;
            }
            if ($kind === 'unavailable') {
                throw new RuntimeException('Pending file unavailable.');
            }
            [$sourceRoot, $sourceName] = $files[$column];
            $candidate = $thumbnail
                ? get_file_name(parse_url($fields['image_media_file'], PHP_URL_PATH) ?? '') . '.' . get_file_extension($value)
                : filterFileName($value);
            $fields[$column] = fourcmsReviewPublishFile(
                $sourceRoot . '/' . $sourceName, $root, $category, $candidate, $column, $created,
            );
        }
    } catch (RuntimeException) {
        return [fourcmsReviewDiscard($created) ? 'failed' : 'attention', null];
    }

    try {
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        $columns = implode(chr(96) . ', ' . chr(96), array_keys($fields));
        fourcmsReviewQuery(
            'INSERT INTO ' . IMAGES_TABLE . " (\x60$columns\x60) VALUES ($placeholders)", array_values($fields),
        );
        $published = $connection->insert_id;
        if ($connection->affected_rows !== 1 || $published <= 0) {
            return ['attention', null];
        }
    } catch (FourcmsReviewQueryError) {
        // MyISAM can retain writes even when a later part of the statement fails.
        // Confirm no published row references the copies before removing them.
        try {
            $reference = fourcmsReviewQuery(
                'SELECT 1 FROM ' . IMAGES_TABLE . ' WHERE cat_id = ? AND (image_media_file = ?'
                    . " OR (image_thumb_file <> '' AND image_thumb_file = ?)) LIMIT 1",
                [$category, $fields['image_media_file'], $fields['image_thumb_file']],
            )->fetch_row();
            if ($reference === null) {
                return [fourcmsReviewDiscard($created) ? 'failed' : 'attention', null];
            }
        } catch (FourcmsReviewQueryError) {
            // An uncertain outcome needs operator reconciliation.
        }
        return ['attention', null];
    }

    try {
        if (!fourcmsReviewDropPending($id)) {
            return ['attention', null];
        }
    } catch (FourcmsReviewQueryError) {
        // Compensate only after confirming the source record still exists.
        try {
            if (fourcmsReviewRow($id) !== null) {
                fourcmsReviewQuery('DELETE FROM ' . IMAGES_TABLE . ' WHERE image_id = ?', [$published]);
                if ($connection->affected_rows === 1) {
                    return [fourcmsReviewDiscard($created) ? 'failed' : 'attention', null];
                }
            }
        } catch (FourcmsReviewQueryError) {
            // The source is intentionally retained when the outcome is uncertain.
        }
        return ['attention', null];
    }

    $clean = fourcmsReviewClean($files);
    $driver = new mysqli_driver();
    $report = $driver->report_mode;
    try {
        // The shared indexer uses the legacy adapter and otherwise ignores false returns.
        $driver->report_mode = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
        add_searchwords($published, array_intersect_key($row, $search_match_fields));
    } catch (mysqli_sql_exception) {
        $clean = false;
    } finally {
        $driver->report_mode = $report;
    }
    return [$clean ? 'approved' : 'cleanup', $published];
}

function fourcmsReviewApply(): array
{
    $items = $_POST['image_list'] ?? [];
    if (!is_array($items) || count($items) > 100) {
        fourcmsReviewFail('bad_request', 400);
    }
    foreach ($items as $id => $decision) {
        if (!is_int($id) || $id < 1 || $id > 4294967295 || !in_array($decision, ['0', '1', '2'], true)) {
            fourcmsReviewFail('bad_request', 400);
        }
    }
    $items = array_filter($items, static fn ($value) => $value !== '2');
    if ($items === []) {
        return [['unchanged', '']];
    }
    $lock = fourcmsReviewLock();
    $messages = [];
    $halted = false;
    try {
        foreach ($items as $id => $decision) {
            if ($halted) {
                $messages[] = ['not_processed', '#' . $id];
                continue;
            }
            $name = '#' . $id;
            $publishedId = null;
            try {
                $row = fourcmsReviewRow($id);
                if ($row === null) {
                    $messages[] = ['missing', $name];
                    continue;
                }
                $name = $row['image_name'];
                $files = fourcmsReviewFiles($row);
                if ($decision === '1') {
                    [$result, $publishedId] = fourcmsReviewApprove($row, $files);
                } elseif (!fourcmsReviewDropPending($id)) {
                    $result = 'missing';
                } else {
                    $result = fourcmsReviewClean($files) ? 'rejected' : 'cleanup';
                }
            } catch (FourcmsReviewQueryError) {
                $result = 'attention';
            }
            $messages[] = [$result, $name, $publishedId];
            $halted = $result === 'attention';
        }
    } finally {
        fourcmsReviewUnlock($lock);
    }
    return $messages;
}

function fourcmsReviewEditor(string $action, ?string &$lock): array
{
    global $fourcmsReviewPost;

    $write = $action === 'updateimage';
    if ($write) {
        fourcmsReviewRequirePost();
    }
    $id = ($write ? $fourcmsReviewPost : $_GET)['image_id'] ?? null;
    if (!is_string($id) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $id) || (int) $id > 4294967295) {
        fourcmsReviewFail('bad_request', 400);
    }
    if ($write) {
        $lock = fourcmsReviewLock();
    }
    $row = fourcmsReviewRow((int) $id);
    if ($row === null) {
        fourcmsReviewFail('missing', 404);
    }
    if (!$write) {
        return $row;
    }

    foreach (['image_name', 'image_description', 'image_keywords', 'cat_id', 'user_id',
        'image_date', 'remote_file', 'remote_thumb_file', 'image_download_url'] as $field) {
        if (!is_string($fourcmsReviewPost[$field] ?? null)) {
            fourcmsReviewFail('bad_request', 400);
        }
    }
    return $row;
}

function fourcmsReviewReplacement(string $field, string $root, string $column, bool $thumbnail, array &$created): ?string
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
        throw new InvalidArgumentException('Unsupported upload.');
    }
    return fourcmsReviewPlaceFile($file['tmp_name'], $root, $name, IMAGES_TEMP_TABLE, $column, null, $created);
}

function fourcmsReviewEditorTimestamp(string $date, ?int $stored, int $displayOffset = 0): ?int
{
    $format = 'Y-m-d H:i:s';
    if ($date === '') {
        return time();
    }
    if ($stored !== null && $date === date($format, $stored + $displayOffset)) {
        // The same local time can represent two instants when daylight saving time ends.
        return $stored;
    }
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $date)) {
        return null;
    }
    $time = DateTimeImmutable::createFromFormat('!' . $format, $date);
    if (!$time || $time->format($format) !== $date) {
        return null;
    }
    $timestamp = $time->getTimestamp() - $displayOffset;
    return $timestamp >= 0 && $timestamp <= 4294967295 ? $timestamp : null;
}

function fourcmsReviewEditorExtraFields(array $row): array
{
    global $additional_image_fields;
    $reserved = ['action', 'image_id', 'cat_id', 'user_id', 'image_name', 'image_description', 'image_keywords', 'image_date',
        'image_media_file', 'image_thumb_file', 'image_download_url', 'image_allow_comments', 'image_active',
        'image_hits', 'image_downloads', 'image_votes', 'image_rating', 'image_comments', 'file', 'thumb_file',
        'remote_file', 'remote_thumb_file', 'delete_thumb_file'];
    return array_filter(array_diff_key(array_intersect_key($additional_image_fields ?? [], $row), array_flip($reserved)),
        static fn(string $name): bool => preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $name) === 1, ARRAY_FILTER_USE_KEY);
}

function fourcmsReviewSaveEditor(array $row, array &$errors): string
{
    global $site_db, $user_info, $fourcmsReviewPost, $cat_cache, $lang;
    $labels = fourcmsReviewLabels();
    $name = trim($fourcmsReviewPost['image_name']);
    if ($name === '') {
        $errors['image_name'] = $labels['required_field'];
    }
    if (!ctype_digit($fourcmsReviewPost['cat_id']) || !isset($cat_cache[(int) $fourcmsReviewPost['cat_id']]['cat_name'])) {
        $errors['cat_id'] = $labels['invalid_album'];
    }
    $account = (int) $fourcmsReviewPost['user_id'];
    if (!preg_match('/\A-?[0-9]{1,10}\z/', $fourcmsReviewPost['user_id'])) {
        $errors['user_id'] = $labels['invalid_account'];
    } elseif ($account !== GUEST && $account !== 0 && $account !== (int) $row['user_id']) {
        $userId = get_user_table_field('u.', 'user_id');
        try {
            $available = fourcmsReviewQuery('SELECT 1 FROM ' . USERS_TABLE . " u WHERE $userId = ?", [$account])->num_rows === 1;
        } catch (FourcmsReviewQueryError) {
            return 'failed';
        }
        if (!$available) {
            $errors['user_id'] = $labels['invalid_account'];
        }
    }
    $timestamp = fourcmsReviewEditorTimestamp(trim($fourcmsReviewPost['image_date'], " \t\r\n"), (int) $row['image_date']);
    if ($timestamp === null) {
        $errors['image_date'] = $labels['invalid_date'];
    }
    $download = trim($fourcmsReviewPost['image_download_url']);
    if ($download !== '' && $download !== $row['image_download_url']) {
        $parts = parse_url($download);
        $web = filter_var($download, FILTER_VALIDATE_URL) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !isset($parts['user']) && !isset($parts['pass']);
        $local = $parts !== false && array_diff(array_keys($parts), ['path', 'query']) === []
            && preg_match('~\A/?[A-Za-z0-9_/-]+\.[A-Za-z0-9]{1,8}\z~', $parts['path'] ?? '') === 1;
        if (!$web && !$local) {
            $errors['image_download_url'] = $labels['invalid_download'];
        }
    }

    $fields = [
        'image_name' => $name, 'image_description' => trim($fourcmsReviewPost['image_description']),
        'image_keywords' => implode(',', array_unique(array_filter(array_map('trim', preg_split('/[,\r\n]+/', $fourcmsReviewPost['image_keywords'])), 'strlen'))),
        'cat_id' => (int) $fourcmsReviewPost['cat_id'], 'user_id' => $account ?: (int) $user_info['user_id'],
        'image_date' => $timestamp, 'image_download_url' => $download,
        'image_media_file' => $row['image_media_file'], 'image_thumb_file' => $row['image_thumb_file'],
    ];
    foreach (fourcmsReviewEditorExtraFields($row) as $column => $definition) {
        if (!array_key_exists($column, $fourcmsReviewPost)) {
            continue;
        }
        if (!is_string($fourcmsReviewPost[$column]) || (($definition[2] ?? 0) == 1 && trim($fourcmsReviewPost[$column]) === '')) {
            $errors[$column] = $labels['required_field'];
            continue;
        }
        $fields[$column] = trim($fourcmsReviewPost[$column]);
    }

    $deleteThumbnail = ($fourcmsReviewPost['delete_thumb_file'] ?? '') === '1';
    $references = [
        'file' => trim($fourcmsReviewPost['remote_file']),
        'thumb_file' => $deleteThumbnail ? '' : trim($fourcmsReviewPost['remote_thumb_file']),
    ];
    foreach ($references as $field => $remote) {
        if ($remote !== '' && !fourcmsReviewRemote($remote, $field === 'thumb_file')) {
            $errors['remote_' . $field] = $labels['invalid_remote'];
        }
    }
    if ($errors !== []) {
        return 'bad_request';
    }

    $id = (int) $row['image_id'];
    $files = fourcmsReviewFiles($row);
    $created = [];
    try {
        foreach ([
            ['file', 'image_media_file', MEDIA_TEMP_PATH, false],
            ['thumb_file', 'image_thumb_file', THUMB_TEMP_PATH, true],
        ] as [$field, $column, $root, $thumbnail]) {
            if ($thumbnail && $deleteThumbnail) {
                $fields[$column] = '';
            } else {
                $remote = $references[$field];
                $fields[$column] = fourcmsReviewReplacement($field, $root, $column, $thumbnail, $created)
                    ?? ($remote !== '' ? $remote : $fields[$column]);
            }
        }
    } catch (InvalidArgumentException) {
        if (!fourcmsReviewDiscard($created)) {
            return 'attention';
        }
        $uploadError = $_FILES[$field]['error'] ?? null;
        $errors[$field] = match ($uploadError) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => $lang['invalid_file_size'],
            UPLOAD_ERR_OK => $lang['invalid_file_type'],
            default => $lang['file_upload_error'],
        };
        return 'bad_request';
    } catch (RuntimeException) {
        return fourcmsReviewDiscard($created) ? 'failed' : 'attention';
    }

    $assignments = implode(', ', array_map(static fn ($column) => "\x60$column\x60 = ?", array_keys($fields)));
    try {
        fourcmsReviewQuery('UPDATE ' . IMAGES_TEMP_TABLE . " SET $assignments WHERE image_id = ?", [...array_values($fields), $id]);
        if ($site_db->connection->affected_rows !== 1 && fourcmsReviewRow($id) === null) {
            return 'attention';
        }
    } catch (FourcmsReviewQueryError) {
        try {
            $stored = fourcmsReviewRow($id);
            if ($stored !== null && $stored['image_media_file'] === $row['image_media_file']
                && $stored['image_thumb_file'] === $row['image_thumb_file']) {
                return fourcmsReviewDiscard($created) ? 'failed' : 'attention';
            }
        } catch (FourcmsReviewQueryError) {
            // The staged files may already be referenced. Keep them for reconciliation.
        }
        return 'attention';
    }
    $obsolete = array_filter($files, static fn ($column) => $row[$column] !== $fields[$column], ARRAY_FILTER_USE_KEY);
    return fourcmsReviewClean($obsolete) ? 'updated' : 'cleanup';
}
