<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-upload-file-limit.php';

require_once ROOT_PATH . 'includes/fourcms-image-credit.php';

function fourcmsUploadEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fourcmsGalleryUploadEscapeView(string $value): string
{
    return strtr(fourcmsUploadEscape($value), ['{' => '&#123;', '}' => '&#125;']);
}

function fourcmsUploadText(array $form, string $key): string
{
    return stripslashes(trim($form[$key] ?? ''));
}

function fourcmsGalleryUploadLabels(): array
{
    global $config, $lang;
    $keys = ['file_label', 'url_label', 'source_help', 'retry_files', 'metadata_label', 'optional',
        'keywords_hint', 'no_categories', 'invalid_url', 'too_large', 'pending', 'published', 'saved',
        'view_image', 'again', 'category_unavailable', 'collision', 'too_long', 'uncertain', 'review_help', 'submitting',
        'limit_title', 'limit_retry', 'limit_help'];
    $labels = match ($config['language_dir']) {
        'deutsch' => ['Datei auswählen', 'Medien-URL', 'Wähle eine lokale Datei oder gib eine HTTP(S)-Adresse ein.',
            'Wähle lokale Dateien nach einem Fehler erneut aus.', 'Bilddaten', 'optional', 'Trenne Tags durch Kommas.',
            'In den sichtbaren Kategorien ist derzeit kein Upload möglich.', 'Prüfe die Medien- oder Vorschauadresse und ihre Dateiendung.',
            'Die Anfrage überschreitet das Dateilimit des Servers.', 'Zur Freigabe eingereicht', 'Bild veröffentlicht',
            'Bild gespeichert', 'Bild ansehen', 'Weiteres Bild hochladen',
            'Die Kategorie ist nicht mehr verfügbar. Wähle eine andere Kategorie oder versuche es erneut.',
            'Eine Datei mit diesem Namen ist bereits vorhanden.', 'Bildname, Beschreibung, Tags oder Adresse sind zu lang.',
            'Der Server konnte den Upload nicht bestätigen. Prüfe zuerst die Galerie oder frage die Verwaltung, bevor du es erneut versuchst.',
            'Ein Administrator prüft die Einreichung. Nach einer Freigabe gelten die Sichtbarkeitsregeln der Kategorie.',
            'Bild wird übermittelt. Das Ergebnis erscheint auf der nächsten Seite.',
            'Upload zu groß', 'Zurück zum Upload', 'Wähle kleinere Dateien und gib die Bilddaten erneut ein.'],
        'spanish' => ['Seleccionar archivo', 'URL del archivo', 'Selecciona un archivo local o indica una dirección HTTP(S).',
            'Vuelve a seleccionar los archivos locales después de un error.', 'Datos de la imagen', 'opcional',
            'Separa las etiquetas con comas.', 'No se puede subir a ninguna categoría visible en este momento.',
            'Comprueba la dirección del archivo o de la miniatura y su extensión.',
            'La solicitud supera el límite de tamaño del servidor.', 'Enviada para revisión', 'Imagen publicada',
            'Imagen guardada', 'Ver imagen', 'Subir otra imagen',
            'La categoría no está disponible. Selecciona otra o inténtalo de nuevo.',
            'Ya existe un archivo con ese nombre.', 'El título, la descripción, las etiquetas o una dirección son demasiado largos.',
            'El servidor no pudo confirmar la carga. Consulta la galería o pregunta a la administración antes de volver a intentarlo.',
            'Un administrador revisará el envío. Si se aprueba, se aplican las reglas de visibilidad de la categoría.',
            'Enviando la imagen. El resultado aparecerá en la siguiente página.',
            'Carga demasiado grande', 'Volver a la carga', 'Selecciona archivos más pequeños y vuelve a introducir los datos de la imagen.'],
        default => ['Choose a file', 'Media URL', 'Choose a local file or enter an HTTP(S) address.',
            'Choose local files again after an error.', 'Image details', 'optional', 'Separate tags with commas.',
            'Uploads are currently unavailable in the visible categories.',
            'Check the media or thumbnail address and its file extension.', 'The request exceeds the server upload limit.',
            'Submitted for review', 'Image published', 'Image saved', 'View image', 'Upload another image',
            'The category is no longer available. Choose another category or try again.',
            'A file already uses that name.', 'The title, description, tags or an address is too long.',
            'The server could not confirm the upload. Check the gallery or ask an administrator before trying again.',
            'An administrator will review your submission. If approved, it follows the category’s visibility rules.',
            'Submitting the image. The result will appear on the next page.',
            'Upload too large', 'Back to upload', 'Choose smaller files and enter the image details again.'],
    };
    return array_combine($keys, $labels) + [
        'keywords_label' => $lang['keywords'],
    ] + match ($config['language_dir']) {
        'deutsch' => ['review_fields' => 'Prüfe deine Eingaben', 'thumb_url_label' => 'Vorschau-URL'],
        'spanish' => ['review_fields' => 'Revisa los datos introducidos', 'thumb_url_label' => 'URL de la miniatura'],
        default => ['review_fields' => 'Check your entries', 'thumb_url_label' => 'Thumbnail URL'],
    };
}

function fourcmsGalleryUploadTooLarge(int $category): never
{
    global $config, $site_sess;
    $locale = match ($config['language_dir']) {
        'deutsch' => 'de',
        'spanish' => 'es',
        default => 'en',
    };
    $copy = fourcmsGalleryUploadLabels();
    $title = fourcmsUploadEscape($copy['limit_title']);
    $url = $site_sess->url(ROOT_PATH . 'member.php?action=uploadform'
        . ($category > 0 && fourcmsGalleryCanUpload($category) ? '&amp;' . URL_CAT_ID . '=' . $category : ''));
    http_response_code(413);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="', $locale, '"', fourcmsMemberThemeAttribute(), '><meta charset="utf-8">',
        '<meta name="viewport" content="width=device-width, initial-scale=1">',
        '<title>', $title, '</title><link rel="stylesheet" href="templates/default_960px/fourcms-gallery.css">',
        '<body class="fourcms-recovery"><main class="fourcms-recovery-main"><h1>', $title, '</h1><p>',
        fourcmsUploadEscape($copy['too_large']), ' ', fourcmsUploadEscape($copy['limit_help']),
        '</p><p><a href="', $url, '">', fourcmsUploadEscape($copy['limit_retry']), '</a></p></main></body></html>';
    exit;
}

function fourcmsGalleryCanUpload(int $id): bool
{
    return check_permission('auth_viewcat', $id) && check_permission('auth_upload', $id);
}

function fourcmsGalleryStoreUploadReceipt(array $result): string
{
    global $site_sess, $user_info;

    $key = bin2hex(random_bytes(12));
    $receipts = (array) $site_sess->get_session_var('fourcms_upload_receipts');
    $receipts[$key] = $result + ['owner' => (int) $user_info['user_id'], 'expires' => time() + 1800];
    $site_sess->set_session_var('fourcms_upload_receipts', array_slice($receipts, -5, null, true));

    return $key;
}

function fourcmsGalleryTakeUploadReceipt(mixed $key, bool $consume): ?array
{
    global $site_sess, $user_info;

    if (!is_string($key) || !preg_match('/\A[a-f0-9]{24}\z/', $key)) {
        return null;
    }

    $receipts = $site_sess->get_session_var('fourcms_upload_receipts');
    $receipt = is_array($receipts) ? ($receipts[$key] ?? null) : null;
    if (!is_array($receipt) || ($receipt['owner'] ?? null) !== (int) $user_info['user_id']
        || ($receipt['expires'] ?? 0) < time()) {
        return null;
    }

    if ($consume) {
        unset($receipts[$key]);
        $site_sess->set_session_var('fourcms_upload_receipts', $receipts);
    }

    return $receipt;
}

function fourcmsGalleryUploadReceiptImage(array $result): string
{
    global $site_db, $site_sess, $user_info;

    if (!$result['direct']) {
        return '';
    }

    $imageId = (int) $result['id'];
    try {
        $rows = $site_db->connection->execute_query(
            'SELECT cat_id FROM ' . IMAGES_TABLE . ' WHERE image_id = ? AND user_id = ? AND image_active = 1',
            [$imageId, (int) $user_info['user_id']],
        );
    } catch (mysqli_sql_exception) {
        return '';
    }

    $image = $rows instanceof mysqli_result ? $rows->fetch_assoc() : null;
    $category = (int) ($image['cat_id'] ?? 0);
    if ($category > 0 && check_permission('auth_viewcat', $category) && check_permission('auth_viewimage', $category)) {
        return $site_sess->url(ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $imageId);
    }

    return '';
}

function fourcmsGalleryUploadConfirmCredit(array $receipt): bool
{
    global $site_db, $db_name;
    if (empty($receipt['credit']) || !fourcmsGalleryCanUpload((int) $receipt['category'])) {
        return false;
    }
    $db = $site_db->connection;
    $table = $receipt['direct'] ? IMAGES_TABLE : IMAGES_TEMP_TABLE;
    $directory = $receipt['direct'] ? MEDIA_PATH . '/' . $receipt['category'] : MEDIA_TEMP_PATH;
    // Use the moderation lock so approval cannot copy an older pending row.
    $lock = hash('sha256', $db_name . ':4cms-review:' . IMAGES_TEMP_TABLE);
    try {
        $acquired = $db->execute_query('SELECT GET_LOCK(?, 2)', [$lock]);
        if (!$acquired instanceof mysqli_result || (int) $acquired->fetch_column() !== 1) {
            return false;
        }
        try {
            $credit = fourcmsImageCreditRead($directory, $receipt['media']);
            if ($credit !== $receipt['credit']) {
                return false;
            }
            $db->execute_query(
                "UPDATE $table SET fourcms_credit = ? WHERE image_id = ? AND cat_id = ? AND user_id = ?
                    AND image_media_file = ? AND fourcms_credit IS NULL",
                [fourcmsImageCreditDigest($credit), $receipt['id'], $receipt['category'], $receipt['owner'], $receipt['media']],
            );
            return $db->affected_rows === 1;
        } finally {
            $db->execute_query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    } catch (mysqli_sql_exception) {
        return false;
    }
}

function fourcmsGalleryUploadReceiptContext(array $result, string $key, ?bool $confirmed): array
{
    global $lang, $site_sess;

    $albums = fourcmsGalleryTrailAlbums((int) $result['category']);

    $copy = fourcmsImageCreditCopy();
    return [
        'fourcms_credit_label' => $copy['proposal'],
        'fourcms_credit_text' => $confirmed === null && !empty($result['credit'])
            ? fourcmsGalleryUploadEscapeView(fourcmsImageCreditText($result['credit'])) : '',
        'fourcms_credit_confirm' => $copy['confirm'],
        'fourcms_credit_status' => $confirmed === null ? '' : $copy[$confirmed ? 'confirmed' : 'changed'],
        'fourcms_credit_action' => fourcmsGalleryUploadEscapeView(htmlspecialchars_decode(
            $site_sess->url(ROOT_PATH . 'member.php?action=uploadreceipt&amp;receipt=' . $key), ENT_QUOTES)),
        'fourcms_gallery_upload_title' => fourcmsGalleryUploadEscapeView($result['title']),
        'fourcms_gallery_upload_album_label' => fourcmsGalleryUploadEscapeView($lang['category']),
        'fourcms_gallery_upload_album_path' => fourcmsGalleryUploadEscapeView(implode(' › ', array_column($albums, 0))),
    ];
}

function fourcmsGalleryUploadOptions(int $selected, string $attributes = ''): string
{
    global $cat_cache, $cat_parent_cache, $lang;
    $walk = static function (int $id, array $parents) use (&$walk, $selected, $cat_cache, $cat_parent_cache): string {
        if (isset($parents[$id]) || !isset($cat_cache[$id]) || !check_permission('auth_viewcat', $id)) {
            return '';
        }
        $parents[$id] = $cat_cache[$id]['cat_name'];
        $options = fourcmsGalleryCanUpload($id)
            ? '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>'
            . fourcmsGalleryUploadEscapeView(implode(' / ', $parents)) . '</option>'
            : '';
        foreach ($cat_parent_cache[$id] ?? [] as $child) {
            $options .= $walk((int)$child, $parents);
        }
        return $options;
    };

    $options = '';
    foreach ($cat_parent_cache[0] ?? [] as $root) {
        $options .= $walk((int)$root, []);
    }
    return $options === '' ? '' : '<select id="fourcms-upload-category" name="cat_id" required' . $attributes . '><option value="">'
        . fourcmsGalleryUploadEscapeView($lang['select_category']) . '</option>' . $options . '</select>';
}

function fourcmsGalleryUploadFields(array $definitions, bool $includePending = true): array
{
    global $site_db;
    if (!$definitions) {
        return [];
    }
    $columns = $site_db->get_table_fields(IMAGES_TABLE);
    if ($includePending) {
        $columns = array_intersect_key($columns, $site_db->get_table_fields(IMAGES_TEMP_TABLE));
    }
    $reserved = ['image_id', 'cat_id', 'user_id', 'image_name', 'image_description', 'image_keywords', 'image_date',
        'image_media_file', 'image_thumb_file', 'image_download_url', 'image_allow_comments', 'image_active',
        'image_hits', 'image_downloads', 'image_votes', 'image_rating', 'image_comments'];
    return array_filter(array_diff_key(array_intersect_key($definitions, $columns), array_flip($reserved)),
        static fn(string $name): bool => (bool)preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $name), ARRAY_FILTER_USE_KEY);
}

function fourcmsGalleryUploadFeedback(array $errors, array $definitions, bool $hasForm, string $general): array
{
    global $lang;
    $labels = fourcmsGalleryUploadLabels();
    $fields = [
        'cat_id' => ['fourcms-upload-category', $lang['category'], ''],
        'media_file' => ['fourcms-upload-media-file', $lang['media_file'], ''],
        'remote_media_file' => ['fourcms-upload-media-url', $labels['url_label'], 'fourcms-upload-media-limits fourcms-upload-source-help'],
        'thumb_file' => ['fourcms-upload-thumb-file', $lang['thumb_file'], ''],
        'remote_thumb_file' => ['fourcms-upload-thumb-url', $labels['thumb_url_label'], 'fourcms-upload-thumb-limits'],
        'image_name' => ['fourcms-upload-name', $lang['image_name'], ''],
        'image_description' => ['fourcms-upload-description', $lang['description'], ''],
        'image_keywords' => ['fourcms-upload-keywords', $labels['keywords_label'], 'fourcms-upload-keywords-help'],
        'captcha' => ['captcha_input', $lang['captcha'], 'fourcms-upload-captcha-help'],
    ];
    $vars = [];
    foreach ($fields as $key => [$id, , $help]) {
        if ($key === 'media_file' || $key === 'thumb_file') {
            continue;
        }
        [$attributes, $message] = fourcmsGalleryFieldFeedback($id, $errors[$key] ?? '', $help);
        $vars['fourcms_upload_attributes_' . $key] = $attributes;
        $vars['fourcms_upload_error_' . $key] = $message;
    }

    foreach ($definitions as $name => $definition) {
        $fields[$name] ??= ['fourcms-extra-' . $name, (string) $definition[0], ''];
    }
    $items = '';
    foreach ($errors as $key => $message) {
        [$id, $label] = $fields[$key] ?? ['', ''];
        $message = fourcmsGalleryUploadEscapeView($message);
        $items .= $hasForm && $id !== ''
            ? '<li><a href="#' . $id . '">' . fourcmsGalleryUploadEscapeView(rtrim($label, ': ')) . '</a> · ' . $message . '</li>'
            : '<li>' . $message . '</li>';
    }
    $vars['fourcms_upload_feedback'] = $items !== '' ? '<ul>' . $items . '</ul>'
        : ($general !== '' ? '<p>' . fourcmsGalleryUploadEscapeView(html_entity_decode(strip_tags($general), ENT_QUOTES | ENT_HTML5, 'UTF-8')) . '</p>' : '');

    return $vars;
}

function fourcmsGalleryUploadExtraMarkup(array $definitions, array $submitted, array $errors = []): string
{
    global $lang;
    $html = '';
    foreach ($definitions as $name => $definition) {
        $label = fourcmsGalleryUploadEscapeView((string)$definition[0]);
        $value = fourcmsUploadText($submitted, $name);
        $id = 'fourcms-extra-' . $name;
        [$feedbackAttributes, $feedback] = fourcmsGalleryFieldFeedback($id, $errors[$name] ?? '');
        $required = empty($definition[2]) ? '' : ' required';
        if ($definition[1] === 'radio') {
            $selected = $value === '' ? 1 : (int)$value;
            $html .= '<fieldset class="fourcms-account-choice"><legend>' . $label . '</legend>';
            foreach ([1 => 'yes', 0 => 'no'] as $option => $key) {
                $html .= '<label><input type="radio" name="' . $name . '" value="' . $option . '"'
                    . ($selected === $option ? ' checked' : '') . $feedbackAttributes . '> ' . fourcmsGalleryUploadEscapeView($lang[$key]) . '</label>';
            }
            $html .= $feedback . '</fieldset>';
        } else {
            $control = $definition[1] === 'textarea'
                ? '<textarea id="' . $id . '" name="' . $name . '"' . $required . $feedbackAttributes . '>' . fourcmsGalleryUploadEscapeView($value) . '</textarea>'
                : '<input type="text" id="' . $id . '" name="' . $name . '" value="' . fourcmsGalleryUploadEscapeView($value) . '"' . $required . $feedbackAttributes . '>';
            $html .= '<div class="fourcms-account-field"><label for="' . $id . '">' . $label . '</label>'
                . $control . $feedback . '</div>';
        }
    }
    return $html;
}

function fourcmsGalleryUploadUrl(string $value): string
{
    if ($value === '') {
        return '';
    }
    $url = preg_match('~\Ahttps?://~i', $value) ? $value : 'http://' . $value;
    if (!filter_var($url, FILTER_VALIDATE_URL) || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
        return '';
    }
    $parts = parse_url($url);
    if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
        return '';
    }
    return $url;
}

function fourcmsGalleryUploadRemote(string $value, array $extensions, bool $thumbnail): string
{
    $url = fourcmsGalleryUploadUrl($value);
    if ($url === '' || !in_array(strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)), $extensions, true)) {
        return '';
    }

    // Existing public media templates still use the legacy URL shape.
    $stored = fourcmsUploadEscape($url);
    return ($thumbnail ? check_remote_thumb($stored) : check_remote_media($stored)) ? $stored : '';
}

final class FourcmsGalleryUploadFileValidation extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}

final class FourcmsGalleryUploadFiles
{
    private array $created = [];

    public function __construct(private int $mode)
    {
    }

    public function local(array $file, string $directory, Upload $policy, string $kind, ?string $preferredStem = null): string
    {
        global $lang;
        $field = $kind === 'media' ? 'media_file' : 'thumb_file';
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new FourcmsGalleryUploadFileValidation($field, in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? $lang['invalid_file_size'] : $lang['file_upload_error']);
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new FourcmsGalleryUploadFileValidation($field, $lang['file_upload_error']);
        }
        $name = preg_replace('/[^.\w-]/', '', str_replace(' ', '_', $file['name']));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $stem = trim($preferredStem ?? pathinfo($name, PATHINFO_FILENAME), '.');
        if ($stem === '' || !in_array($extension, $policy->accepted_extensions[$kind], true)) {
            throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_file_type']);
        }

        $limits = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'gif' => IMAGETYPE_GIF, 'png' => IMAGETYPE_PNG];
        $info = isset($limits[$extension]) ? @getimagesize($file['tmp_name']) : null;
        if (isset($limits[$extension]) && ($info[2] ?? null) !== $limits[$extension]) {
            throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_file_type']);
        }
        $mime = $info['mime'] ?? strtolower(explode(';', $file['type'], 2)[0]);
        if (!in_array($mime, (array)($policy->accepted_mime_types[$extension] ?? []), true)) {
            throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_file_type']);
        }

        $size = filesize($file['tmp_name']);
        if ($size === false || $size === 0 || ($policy->max_size[$kind] > 0 && $size > $policy->max_size[$kind])) {
            throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_file_size']);
        }
        if ($info && $policy->max_width[$kind] > 0 && $info[0] > $policy->max_width[$kind]) {
            throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_image_width']);
        }
        if ($info && $policy->max_height[$kind] > 0 && $info[1] > $policy->max_height[$kind]) {
            throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_image_height']);
        }
        if ($info) {
            $read = match ($info[2]) {
                IMAGETYPE_JPEG => 'imagecreatefromjpeg',
                IMAGETYPE_GIF => 'imagecreatefromgif',
                IMAGETYPE_PNG => 'imagecreatefrompng',
            };
            if (function_exists($read)) {
                $memoryLimit = ini_parse_quantity((string)ini_get('memory_limit'));
                if ($memoryLimit > 0 && $info[0] * $info[1] > intdiv(max(0, $memoryLimit - memory_get_usage(true)), 8)) {
                    throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_file_size']);
                }
                if (!@$read($file['tmp_name'])) {
                    throw new FourcmsGalleryUploadFileValidation($field, $lang['invalid_file_type']);
                }
            }
        }

        $stage = $this->stagingDirectory($directory);
        try {
            $staged = "$stage/upload.$extension";
            if (!@move_uploaded_file($file['tmp_name'], $staged)) {
                throw new RuntimeException($lang['file_upload_error']);
            }
            return $this->publish($staged, $directory, substr($stem, 0, 100), $extension);
        } finally {
            if (is_file($staged)) {
                unlink($staged);
            }
            $this->removeStage($stage);
        }
    }

    public function automaticThumbnail(string $source, string $directory, array $config): string
    {
        if (!preg_match('/\.(?:jpe?g|gif|png)\z/i', $source)) {
            return '';
        }
        $stage = null;
        try {
            $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
            $stage = $this->stagingDirectory($directory);
            $staged = "$stage/preview.$extension";
            require_once ROOT_PATH . 'includes/fourcms-image-storage.php';
            if (!fourcmsCreateUploadThumbnail($source, $staged, $config)) {
                return '';
            }
            return $this->publish($staged, $directory, pathinfo($source, PATHINFO_FILENAME), $extension);
        } catch (RuntimeException | ValueError) {
            return '';
        } finally {
            if ($stage !== null) {
                if (isset($staged) && is_file($staged)) {
                    unlink($staged);
                }
                $this->removeStage($stage);
            }
        }
    }

    private function stagingDirectory(string $directory): string
    {
        global $lang;
        $real = realpath($directory);
        if ($real === false || realpath(dirname($directory)) . '/' . basename($directory) !== $real) {
            throw new RuntimeException($lang['file_upload_error']);
        }
        $path = $real . '/.fourcms-category-upload-' . bin2hex(random_bytes(12));
        if (!@mkdir($path, 0700)) {
            throw new RuntimeException($lang['file_upload_error']);
        }
        if (@file_put_contents("$path/.htaccess", "Require all denied\n") === false) {
            rmdir($path);
            throw new RuntimeException($lang['file_upload_error']);
        }
        return $path;
    }

    private function removeStage(string $stage): void
    {
        unlink("$stage/.htaccess");
        rmdir($stage);
    }

    private function publish(string $staged, string $directory, string $stem, string $extension): string
    {
        global $lang;
        $identity = @lstat($staged);
        if (!$identity || !@chmod($staged, CHMOD_FILES)) {
            throw new RuntimeException($lang['file_upload_error']);
        }
        for ($number = 1; $number <= 1000; $number++) {
            $name = $stem . ($number === 1 ? '' : "_$number") . '.' . $extension;
            $destination = "$directory/$name";
            if (@link($staged, $destination)) {
                $this->created[$destination] = $identity;
                return $name;
            }
            if (!file_exists($destination) && !is_link($destination)) {
                break;
            }
            if (!in_array($this->mode, [1, 2], true)) {
                throw new RuntimeException(fourcmsGalleryUploadLabels()['collision']);
            }
        }
        throw new RuntimeException($lang['file_upload_error']);
    }

    public function commit(): void
    {
        $this->created = [];
    }

    public function rollback(): void
    {
        foreach ($this->created as $path => $created) {
            clearstatcache(true, $path);
            $current = @lstat($path);
            if ($current && $current['dev'] === $created['dev'] && $current['ino'] === $created['ino'] && !@unlink($path)) {
                error_log('4cms public upload could not remove a staged file.');
            }
        }
    }
}

function fourcmsGalleryUploadSelectedFile(array $files, string $key): ?array
{
    global $lang;
    $file = $files[$key] ?? null;
    if ($file === null || (is_array($file) && ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE)) {
        return null;
    }
    if (!is_array($file) || !is_int($file['error'] ?? null) || !is_string($file['tmp_name'] ?? null)
        || !is_string($file['name'] ?? null) || !is_string($file['type'] ?? null)) {
        throw new RuntimeException($lang['file_upload_error']);
    }
    return $file;
}

function fourcmsGalleryUploadSubmit(int $category, array $form, array $files, array $definitions): array
{
    global $config, $lang, $site_db, $user_info, $captcha_enable_upload;

    $title = fourcmsUploadText($form, 'image_name');
    $description = fourcmsUploadText($form, 'image_description');
    // Older detail views interpret stored descriptions as markup and BBCode.
    $storedDescription = strtr(fourcmsUploadEscape($description), ['[' => '&#91;', ']' => '&#93;']);
    $keywords = preg_split('/[,\r\n]/', fourcmsUploadText($form, 'image_keywords'));
    $keywords = implode(',', array_unique(array_filter(array_map('trim', $keywords), static fn(string $word): bool => $word !== '')));
    $errors = [];
    $labels = fourcmsGalleryUploadLabels();
    if (!fourcmsGalleryCanUpload($category)) {
        $errors['cat_id'] = $labels['category_unavailable'];
    }
    if ($title === '') {
        $errors['image_name'] = str_replace('{field_name}', rtrim($lang['image_name'], ':'), $lang['field_required']);
    }
    $extra = [];
    foreach ($definitions as $name => $definition) {
        $value = fourcmsUploadText($form, $name);
        if (!empty($definition[2]) && $value === '' && $definition[1] !== 'radio') {
            $errors[$name] = str_replace('{field_name}', (string)$definition[0], $lang['field_required']);
        }
        $extra[$name] = $definition[1] === 'radio' ? (int)($value !== '0') : $value;
    }

    require_once ROOT_PATH . 'includes/upload.php';
    $policy = new Upload();
    try {
        $mediaUpload = fourcmsGalleryUploadSelectedFile($files, 'media_file');
        $thumbUpload = fourcmsGalleryUploadSelectedFile($files, 'thumb_file');
    } catch (RuntimeException $error) {
        return ['error' => $error->getMessage()];
    }
    $mediaUrl = fourcmsUploadText($form, 'remote_media_file');
    $thumbUrl = fourcmsUploadText($form, 'remote_thumb_file');
    $media = $mediaUpload === null ? fourcmsGalleryUploadRemote($mediaUrl, $policy->accepted_extensions['media'], false) : '';
    $thumb = $thumbUpload === null ? fourcmsGalleryUploadRemote($thumbUrl, $policy->accepted_extensions['thumb'], true) : '';
    $download = fourcmsUploadEscape(fourcmsGalleryUploadUrl(fourcmsUploadText($form, 'image_download_url')));
    if ($mediaUpload === null && $media === '') {
        $errors[$mediaUrl === '' ? 'media_file' : 'remote_media_file'] =
            $mediaUrl === '' ? $lang['image_file_required'] : $labels['invalid_url'];
    }
    if ($thumbUpload === null && $thumb === '' && $thumbUrl !== '') {
        $errors['remote_thumb_file'] = $labels['invalid_url'];
    }
    if ($captcha_enable_upload && !captcha_validate(fourcmsUploadText($form, 'captcha'))) {
        $errors['captcha'] = $lang['captcha_required'];
    }
    foreach (['image_name' => [preg_match_all('/./us', $title), 255], 'image_description' => [strlen($storedDescription), 65535],
        'image_keywords' => [strlen($keywords), 65535], 'remote_media_file' => [strlen($media), 255],
        'remote_thumb_file' => [strlen($thumb), 255], 'image_download_url' => [strlen($download), 255]] as $field => [$length, $limit]) {
        if ($length > $limit) {
            $errors[$field] = $labels['too_long'];
        }
    }
    $fileErrors = array_filter([
        'media_file' => fourcmsUploadFileLimitError($mediaUpload),
        'thumb_file' => fourcmsUploadFileLimitError($thumbUpload),
    ]);
    $errors = array_replace($errors, $fileErrors);
    if ($errors !== []) {
        return ['error' => $labels['review_fields'], 'field_errors' => $errors, 'reselect' => isset($errors['cat_id'])];
    }

    require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
    $guard = fourcmsUploadCategoryAcquire($category);
    if ($guard === null) {
        return ['error' => $labels['category_unavailable'], 'field_errors' => ['cat_id' => $labels['category_unavailable']], 'reselect' => true];
    }

    [$lock, $direct] = $guard;
    $mediaRoot = $direct ? MEDIA_PATH . "/$category" : MEDIA_TEMP_PATH;
    $thumbRoot = $direct ? THUMB_PATH . "/$category" : THUMB_TEMP_PATH;
    $storage = new FourcmsGalleryUploadFiles((int)$config['upload_mode']);
    try {
        if ($mediaUpload !== null) {
            $media = $storage->local($mediaUpload, $mediaRoot, $policy, 'media');
        }
        if ($thumbUpload !== null) {
            $mediaName = get_basefile($media);
            $stem = trim(preg_replace('/[^.\w-]/', '', pathinfo($mediaName, PATHINFO_FILENAME)), '.');
            $thumb = $storage->local($thumbUpload, $thumbRoot, $policy, 'thumb', $stem ?: null);
        } elseif ($thumb === '' && $mediaUpload !== null && $config['auto_thumbnail'] == 1) {
            $thumb = $storage->automaticThumbnail("$mediaRoot/$media", $thumbRoot, $config);
        }

        $active = (int)(($form['image_active'] ?? '1') !== '0');
        $columns = [
            'cat_id' => $category, 'user_id' => (int)$user_info['user_id'], 'image_name' => $title,
            'image_description' => $storedDescription, 'image_keywords' => $keywords, 'image_date' => time(),
            'image_media_file' => $media, 'image_thumb_file' => $thumb,
            'image_download_url' => $download,
        ];
        if ($direct) {
            $columns += ['image_active' => $active, 'image_allow_comments' => (int)(($form['image_allow_comments'] ?? '1') !== '0')];
        }
        unset($extra['fourcms_credit']);
        $columns += $extra;
        $table = $direct ? IMAGES_TABLE : IMAGES_TEMP_TABLE;
        $names = implode(', ', array_keys($columns));
        $parameters = implode(', ', array_fill(0, count($columns), '?'));
        $db = $site_db->connection;
        if (!$db->execute_query("INSERT INTO $table ($names) VALUES ($parameters)", array_values($columns))) {
            if (in_array($db->errno, [2006, 2013, 2055], true)) {
                // A lost reply can hide a committed row. Keep its references available for reconciliation.
                $storage->commit();
                error_log('4cms public upload could not determine the database write outcome.');
                return ['error' => fourcmsGalleryUploadLabels()['uncertain'], 'uncertain' => true];
            }
            return ['error' => $lang['general_error']];
        }
        $imageId = (int)$db->insert_id;
        $storage->commit();

        if ($direct) {
            fourcmsGalleryUploadIndex($imageId, ['image_description' => $description] + $columns);
        }
    } catch (FourcmsGalleryUploadFileValidation $error) {
        return ['error' => $labels['review_fields'], 'field_errors' => [$error->field => $error->getMessage()]];
    } catch (RuntimeException $error) {
        return ['error' => $error instanceof mysqli_sql_exception ? $lang['general_error'] : $error->getMessage()];
    } finally {
        $storage->rollback();
        fourcmsUploadCategoryRelease($lock);
    }

    if (!$direct && $config['upload_notify'] == 1) {
        fourcmsGalleryUploadNotify($category, $title, $media);
    }
    $credit = $mediaUpload !== null && isset($site_db->get_table_fields($table)['fourcms_credit'])
        ? fourcmsImageCreditRead($mediaRoot, $media) : [];
    return ['direct' => $direct, 'id' => $imageId, 'title' => $title, 'media' => $media, 'credit' => $credit];
}

function fourcmsGalleryUploadIndex(int $imageId, array $columns): void
{
    require_once ROOT_PATH . 'includes/fourcms-image-storage.php';
    if (!fourcmsImageEditIndex($imageId, $columns)) {
        error_log('4cms public upload could not index the saved image.');
    }
}

function fourcmsGalleryUploadNotify(int $category, string $title, string $media): void
{
    global $config, $lang, $cat_cache, $script_url;
    require_once ROOT_PATH . 'includes/email.php';
    require_once ROOT_PATH . 'includes/fourcms-gallery-mail.php';
    $mail = new Email();
    $mail->set_to($config['site_email']);
    $mail->set_subject($lang['new_upload_emailsubject']);
    $mail->register_vars([
        'image_name' => $title, 'file_name' => $media, 'cat_name' => $cat_cache[$category]['cat_name'],
        'validation_url' => "$script_url/admin/index.php?goto=" . rawurlencode('validateimages.php?action=validateimages'),
        'site_name' => $config['site_name'],
    ]);
    $mail->set_body('upload_notify', $config['language_dir_default']);
    $mail->set_bcc(explode(',', str_replace(' ', '', $config['upload_emails'])));
    fourcmsGallerySendMail($mail, 'upload');
}
