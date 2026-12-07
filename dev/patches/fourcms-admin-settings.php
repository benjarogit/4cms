<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsSettingsSections(): array
{
    return [
        'general' => [
            'website' => [
                'site_name' => 'text', 'site_email' => 'email', 'template_dir' => 'select', 'language_dir' => 'select',
                'date_format' => 'text', 'time_format' => 'text',
            ],
            'mail' => ['use_smtp' => 'radio', 'smtp_host' => 'text', 'smtp_username' => 'text', 'smtp_password' => 'password'],
            'processing' => ['convert_tool' => 'select', 'convert_tool_path' => 'text'],
            'compression' => ['gz_compress' => 'radio', 'gz_compress_level' => 'integer'],
        ],
        'categories' => [
            '' => [
                'cat_order' => 'select', 'cat_sort' => 'select', 'cat_cells' => 'integer', 'cat_table_width' => 'width',
                'cat_table_cellspacing' => 'integer', 'cat_table_cellpadding' => 'integer', 'num_subcats' => 'integer',
            ],
        ],
        'images' => [
            '' => [
                'image_order' => 'select', 'image_sort' => 'select', 'new_cutoff' => 'integer', 'image_border' => 'integer',
                'image_table_width' => 'width', 'image_table_cellspacing' => 'integer', 'image_table_cellpadding' => 'integer',
            ],
            'gallery_page_size' => [
                'image_cells' => 'integer', 'default_image_rows' => 'integer', 'custom_row_steps' => 'integer',
            ],
        ],
        'uploads' => [
            'files' => ['upload_mode' => 'radio', 'allowed_mediatypes' => 'text'],
            'limits' => [
                'max_thumb_width' => 'integer', 'max_thumb_height' => 'integer', 'max_thumb_size' => 'integer',
                'max_image_width' => 'integer', 'max_image_height' => 'integer', 'max_media_size' => 'integer',
            ],
            'notifications' => ['upload_notify' => 'radio', 'upload_emails' => 'text'],
            'thumbnails' => [
                'auto_thumbnail' => 'radio', 'auto_thumbnail_dimension' => 'integer',
                'auto_thumbnail_resize_type' => 'radio', 'auto_thumbnail_quality' => 'integer',
            ],
        ],
        'comments' => [
            '' => [
                'badword_list' => 'textarea', 'badword_replace_char' => 'text', 'wordwrap_comments' => 'integer',
                'html_comments' => 'radio', 'bb_comments' => 'radio', 'bb_img_comments' => 'radio',
            ],
        ],
        'navigation' => [
            '' => ['paging_range' => 'integer'],
        ],
        'appearance' => [
            'homepage' => [
                'home_spotlight' => 'radio', 'home_popular_order' => 'integer',
                'home_latest_order' => 'integer', 'home_categories_order' => 'integer',
                'home_box_title' => 'text', 'home_box_categories' => 'categories',
                'home_box_order' => 'integer',
            ],
        ],
        'accounts' => [
            'permissions' => [
                'user_edit_image' => 'radio', 'user_delete_image' => 'radio',
                'user_edit_comments' => 'radio', 'user_delete_comments' => 'radio',
            ],
            'registration' => ['account_activation' => 'radio', 'activation_time' => 'integer'],
            'sessions' => ['session_timeout' => 'integer', 'display_whosonline' => 'radio', 'highlight_admin' => 'radio'],
        ],
    ];
}

function fourcmsSettingsUrl(?string $section = null): string
{
    return 'settings.php?' . http_build_query(['action' => 'modifysettings'] + ($section === null ? [] : ['section' => $section]));
}

function fourcmsSettingsNavigation(): array
{
    $labels = match (fourcmsAdminLabels()[0]) {
        'de' => ['Allgemein', 'Kategorien', 'Bilder', 'Uploads', 'Kommentare', 'Seitennavigation', 'Optik', 'Konten und Sitzungen'],
        'es' => ['General', 'Categorías', 'Imágenes', 'Subidas', 'Comentarios', 'Navegación', 'Apariencia', 'Cuentas y sesiones'],
        default => ['General', 'Categories', 'Images', 'Uploads', 'Comments', 'Page navigation', 'Appearance', 'Accounts and sessions'],
    };
    return array_combine(array_keys(fourcmsSettingsSections()), $labels);
}

function fourcmsSettingsCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'website' => 'Website und Sprache', 'mail' => 'E-Mail-Versand', 'processing' => 'Bildverarbeitung',
            'compression' => 'Kompression', 'files' => 'Dateitypen und Ablage', 'limits' => 'Größenlimits',
            'notifications' => 'Benachrichtigungen', 'thumbnails' => 'Vorschaubilder', 'permissions' => 'Benutzerrechte',
            'registration' => 'Registrierung', 'sessions' => 'Sitzungen und Anwesenheit',
            'gallery_page_size' => 'Medien pro Galerieseite', 'homepage' => 'Startseite',
            'category_order_only' => 'Nur Kategoriereihenfolge',
            'retained' => 'Leer lassen, um das gespeicherte Passwort zu behalten.',
            'clear' => 'Gespeichertes SMTP-Passwort entfernen',
            'choose' => 'Gespeicherter Wert', 'invalid' => 'Prüfe die markierten Einstellungen.',
            'field' => 'Gib einen gültigen Wert für dieses Feld ein.',
            'password_choice' => 'Gib ein neues Passwort ein oder wähle das Entfernen.',
            'method' => 'Öffne das Einstellungsformular, um Änderungen zu speichern.',
            'csrf' => 'Die Sitzung konnte nicht bestätigt werden. Öffne das Formular erneut.',
            'conflict' => 'Dieser Bereich wurde inzwischen geändert. Prüfe die aktuellen Werte und versuche es erneut.',
            'failed' => 'Die Einstellungen konnten nicht gespeichert werden. Die bisherigen Werte wurden beibehalten.',
            'uncertain' => 'Der Speichervorgang konnte nicht vollständig geprüft werden. Lade den Bereich erneut und kontrolliere die Werte.',
            'unavailable' => 'Die Einstellungen sind derzeit nicht verfügbar.',
            'unchanged' => 'In diesem Bereich gab es keine Änderungen.',
            'receipt_unavailable' => 'Die Bestätigung ist nicht mehr verfügbar. Unten siehst du die aktuell gespeicherten Werte.',
        ],
        'es' => [
            'website' => 'Sitio e idioma', 'mail' => 'Correo electrónico', 'processing' => 'Procesamiento de imágenes',
            'compression' => 'Compresión', 'files' => 'Tipos de archivo y almacenamiento', 'limits' => 'Límites de tamaño',
            'notifications' => 'Notificaciones', 'thumbnails' => 'Miniaturas', 'permissions' => 'Permisos de usuario',
            'registration' => 'Registro', 'sessions' => 'Sesiones y actividad',
            'gallery_page_size' => 'Archivos por página de la galería', 'homepage' => 'Página de inicio',
            'category_order_only' => 'Solo orden de categoría',
            'retained' => 'Déjalo vacío para conservar la contraseña guardada.',
            'clear' => 'Eliminar la contraseña SMTP guardada',
            'choose' => 'Valor guardado', 'invalid' => 'Revisa los ajustes marcados.',
            'field' => 'Introduce un valor válido en este campo.',
            'password_choice' => 'Introduce una contraseña nueva o elige eliminarla.',
            'method' => 'Abre el formulario de ajustes para guardar cambios.',
            'csrf' => 'No se pudo verificar la sesión. Abre de nuevo el formulario.',
            'conflict' => 'Esta sección ha cambiado. Revisa los valores actuales e inténtalo de nuevo.',
            'failed' => 'No se pudieron guardar los ajustes. Se conservaron los valores anteriores.',
            'uncertain' => 'No se pudo verificar el guardado. Vuelve a abrir la sección y comprueba los valores.',
            'unavailable' => 'Los ajustes no están disponibles en este momento.',
            'unchanged' => 'No había cambios en esta sección.',
            'receipt_unavailable' => 'La confirmación ya no está disponible. Debajo se muestran los valores guardados actualmente.',
        ],
        default => [
            'website' => 'Website and language', 'mail' => 'Email delivery', 'processing' => 'Image processing',
            'compression' => 'Compression', 'files' => 'File types and storage', 'limits' => 'Size limits',
            'notifications' => 'Notifications', 'thumbnails' => 'Thumbnails', 'permissions' => 'User permissions',
            'registration' => 'Registration', 'sessions' => 'Sessions and presence',
            'gallery_page_size' => 'Media per gallery page', 'homepage' => 'Home page',
            'category_order_only' => 'Category order only',
            'retained' => 'Leave blank to keep the stored password.',
            'clear' => 'Remove the stored SMTP password',
            'choose' => 'Stored value', 'invalid' => 'Review the marked settings.',
            'field' => 'Enter a valid value for this field.',
            'password_choice' => 'Enter a new password or choose to remove it.',
            'method' => 'Open the settings form to save changes.',
            'csrf' => 'The session could not be verified. Open the form again.',
            'conflict' => 'This section has changed. Check the current values and try again.',
            'failed' => 'The settings could not be saved. The previous values were retained.',
            'uncertain' => 'The save could not be fully verified. Reopen this section and check its values.',
            'unavailable' => 'Settings are currently unavailable.',
            'unchanged' => 'No settings changed in this section.',
            'receipt_unavailable' => 'This confirmation is no longer available. The currently saved values appear below.',
        ],
    };
}

function fourcmsSettingsDirectories(string $directory, array $entryPoints): array
{
    $root = realpath($directory);
    $options = [];
    if ($root === false || !is_readable($root)) {
        return $options;
    }
    foreach (new FilesystemIterator($root, FilesystemIterator::SKIP_DOTS) as $entry) {
        $name = $entry->getFilename();
        $path = $entry->getRealPath();
        if (str_starts_with($name, '.') || !$entry->isDir() || $path === false || dirname($path) !== $root) {
            continue;
        }
        foreach ($entryPoints as $point) {
            $found = realpath($path . '/' . $point);
            if ($found === false || dirname($found) !== $path || !is_file($found) || !is_readable($found) || @filesize($found) <= 0) {
                continue 2;
            }
        }
        $options[$name] = $name;
    }
    uksort($options, 'strnatcasecmp');
    return $options;
}

function fourcmsSettingsOptions(): array
{
    global $convert_tool_optionlist, $cat_order_optionlist, $cat_sort_optionlist, $image_order_optionlist,
        $image_sort_optionlist, $upload_mode_optionlist, $auto_thumbnail_resize_type_optionlist, $account_activation_optionlist;
    $languages = fourcmsSettingsDirectories(ROOT_PATH . 'lang', ['main.php', 'admin.php']);
    $languages = array_replace($languages, array_intersect_key([
        'english' => 'English', 'deutsch' => 'Deutsch', 'spanish' => 'Español',
    ], $languages));
    $categoryOrder = [
        'cat_order, cat_name' => $cat_order_optionlist['cat_order'],
        'cat_order' => fourcmsSettingsCopy()['category_order_only'],
    ] + $cat_order_optionlist;
    return [
        'template_dir' => fourcmsSettingsDirectories(ROOT_PATH . TEMPLATE_DIR, [
            'header.html', 'home.html', 'footer.html', 'category_dropdown_form.html', 'setperpage_dropdown_form.html',
            'user_loginform.html', 'user_logininfo.html', 'thumbnail_bit.html', 'category_bit.html',
            'random_image.html', 'random_cat_image.html', 'whos_online.html',
        ]),
        'language_dir' => $languages, 'convert_tool' => $convert_tool_optionlist,
        'cat_order' => $categoryOrder, 'cat_sort' => $cat_sort_optionlist,
        'image_order' => $image_order_optionlist, 'image_sort' => $image_sort_optionlist,
        'upload_mode' => $upload_mode_optionlist, 'auto_thumbnail_resize_type' => $auto_thumbnail_resize_type_optionlist,
        'account_activation' => $account_activation_optionlist,
        'home_box_categories' => fourcmsSettingsCategoryChoices(),
    ];
}

function fourcmsSettingsCategoryChoices(): array
{
    try {
        $result = fourcmsSettingsQuery($GLOBALS['site_db']->connection,
            'SELECT cat_id, cat_name, cat_parent_id FROM ' . CATEGORIES_TABLE . ' ORDER BY cat_order, cat_name');
    } catch (Throwable) {
        return [];
    }
    $rows = [];
    while ($row = $result->fetch_row()) {
        $rows[(int) $row[0]] = [(string) $row[1], (int) $row[2]];
    }
    $choices = [];
    $walk = static function (int $parent, int $depth) use (&$walk, &$choices, $rows): void {
        if ($depth > 8) {
            return;
        }
        foreach ($rows as $id => $row) {
            if ($row[1] !== $parent) {
                continue;
            }
            $choices[$id] = ($depth === 0 ? '' : str_repeat('› ', $depth)) . $row[0];
            $walk($id, $depth + 1);
        }
    };
    $walk(0, 0);
    return $choices;
}

function fourcmsSettingsRange(string $name): array
{
    return match ($name) {
        'gz_compress_level' => [0, 9],
        'auto_thumbnail_quality', 'custom_row_steps' => [0, 100],
        'cat_cells', 'image_cells', 'default_image_rows' => [1, 100],
        'num_subcats', 'paging_range' => [0, 1000],
        'home_popular_order', 'home_latest_order', 'home_categories_order', 'home_box_order' => [0, 5],
        'auto_thumbnail_dimension' => [1, 4096],
        'session_timeout' => [1, 2147483647],
        default => [0, 2147483647],
    };
}

function fourcmsSettingsFields(array $sections): array
{
    $fields = [];
    foreach ($sections as $groups) {
        foreach ($groups as $group) {
            $fields += $group;
        }
    }
    return $fields;
}

function fourcmsSettingsQuery(mysqli $db, string $sql, array $params = []): mysqli_result|true
{
    $result = $db->execute_query($sql, $params);
    if ($result === false) {
        throw new RuntimeException('Settings query failed.');
    }
    return $result;
}

function fourcmsSettingsRead(mysqli $db, bool $lockRows = false): array
{
    $result = fourcmsSettingsQuery($db, 'SELECT setting_name, setting_value FROM ' . SETTINGS_TABLE . ($lockRows ? ' FOR UPDATE' : ''));
    $stored = [];
    while ($row = $result->fetch_row()) {
        $stored[$row[0]] = $row[1];
    }
    return $stored;
}

function fourcmsSettingsRevision(array $stored, array $fields): string
{
    global $site_sess;
    $key = $site_sess->get_session_var('fourcms_settings_revision_key');
    if (!is_string($key) || strlen($key) !== 64) {
        $key = bin2hex(random_bytes(32));
        $site_sess->set_session_var('fourcms_settings_revision_key', $key);
    }
    $values = array_intersect_key($stored, $fields);
    ksort($values, SORT_STRING);
    return hash_hmac('sha256', serialize($values), $key);
}

function fourcmsSettingsValid(string $name, string $type, string $value, array $options): bool
{
    if ($type === 'categories') {
        if ($value === '') {
            return true;
        }
        $ids = array_values(array_unique(explode(',', $value)));
        foreach ($ids as $id) {
            if (preg_match('/\A[1-9][0-9]{0,9}\z/', $id) !== 1) {
                return false;
            }
        }
        $params = implode(',', array_fill(0, count($ids), '?'));
        try {
            $result = fourcmsSettingsQuery($GLOBALS['site_db']->connection,
                'SELECT COUNT(*) FROM ' . CATEGORIES_TABLE . " WHERE cat_id IN ($params)", array_map('intval', $ids));
        } catch (Throwable) {
            return false;
        }
        $row = $result->fetch_row();
        return (int) ($row[0] ?? 0) === count($ids);
    }
    if (isset($options[$name])) {
        return array_key_exists($value, $options[$name]);
    }
    if ($type === 'radio') {
        return $value === '0' || $value === '1';
    }
    if ($type === 'integer') {
        if (!preg_match('/\A[0-9]{1,10}\z/', $value)) {
            return false;
        }
        $number = (int) $value;
        [$minimum, $maximum] = fourcmsSettingsRange($name);
        return $minimum <= $number && $number <= $maximum;
    }
    if ($type === 'width') {
        return preg_match('/\A[0-9]{1,10}%?\z/', $value) === 1;
    }
    if (preg_match($type === 'textarea' ? '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/' : '/[\x00-\x1f\x7f]/', $value)) {
        return false;
    }
    return match ($name) {
        'site_email' => $value === '' || filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
        'smtp_host' => fourcmsSettingsMailHost($value),
        'upload_emails' => !array_filter(array_map('trim', explode(',', $value)),
            static fn ($email) => $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)),
        'allowed_mediatypes' => preg_match('/\A[a-z0-9]+(?: *, *[a-z0-9]+)*\z/i', $value) === 1,
        'convert_tool_path' => $value === '' || preg_match('~\A(?:[A-Za-z]:)?/[A-Za-z0-9._/-]*\z~', $value) === 1,
        default => true,
    };
}

function fourcmsSettingsMailHost(string $value): bool
{
    if ($value === '') {
        return true;
    }
    if (!preg_match('~\A(?:\[[0-9a-f:]+\]|[a-z0-9.-]+)\z~i', $value)) {
        return false;
    }
    return str_starts_with($value, '[')
        ? filter_var(substr($value, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
        : filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
}

function fourcmsSettingsUpsert(mysqli $db, array $values): void
{
    if ($values === []) {
        return;
    }
    $params = [];
    foreach ($values as $name => $value) {
        $params[] = $name;
        $params[] = $value;
    }
    $placeholders = implode(', ', array_fill(0, count($values), '(?, ?)'));
    fourcmsSettingsQuery($db, 'INSERT INTO ' . SETTINGS_TABLE . " (setting_name, setting_value) VALUES $placeholders"
        . ' ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', $params);
}

function fourcmsSettingsRestore(mysqli $db, array $prior, array $attempted): bool
{
    $current = array_intersect_key(fourcmsSettingsRead($db), $attempted);
    $prior = array_intersect_key($prior, $attempted);
    $inserted = array_keys(array_diff_key($current, $prior));
    if ($inserted !== []) {
        $params = implode(', ', array_fill(0, count($inserted), '?'));
        fourcmsSettingsQuery($db, 'DELETE FROM ' . SETTINGS_TABLE . " WHERE setting_name IN ($params)", $inserted);
    }
    fourcmsSettingsUpsert($db, array_diff_assoc($prior, $current));
    $restored = array_intersect_key(fourcmsSettingsRead($db), $attempted);
    ksort($prior);
    ksort($restored);
    return $prior === $restored;
}

function fourcmsSettingsSave(mysqli $db, array $input, array $fields, array $options, bool $sectionForm): array
{
    $submitted = $input['setting_item'] ?? [];
    if (!is_array($submitted) || array_diff_key($submitted, $fields) !== []) {
        return ['invalid', [], []];
    }
    foreach ($fields as $key => $type) {
        if ($type === 'categories' && !array_key_exists($key, $submitted)) {
            $submitted[$key] = [];
        }
    }
    foreach ($submitted as $key => $value) {
        if (($fields[$key] ?? '') === 'categories') {
            if (!is_array($value)) {
                return ['invalid', [], []];
            }
            $ids = [];
            foreach ($value as $id) {
                if (!is_string($id) || preg_match('/\A[1-9][0-9]{0,9}\z/', $id) !== 1) {
                    return ['invalid', [], []];
                }
                $ids[] = $id;
            }
            $submitted[$key] = implode(',', array_values(array_unique($ids)));
        } elseif (!is_string($value)) {
            return ['invalid', [], []];
        }
    }
    $clearSecret = $input['clear_smtp_password'] ?? null;
    if ($clearSecret !== null && ($clearSecret !== '1' || !isset($fields['smtp_password']))) {
        return ['invalid', [], []];
    }

    $engine = null;
    $locked = false;
    $writeStarted = false;
    $committing = false;
    $before = $changes = [];
    try {
        $row = fourcmsSettingsQuery($db, 'SELECT ENGINE FROM information_schema.TABLES'
            . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [SETTINGS_TABLE])->fetch_row();
        $engine = strtolower((string) ($row[0] ?? ''));
        if ($engine === 'innodb') {
            $locked = $db->begin_transaction();
        } elseif ($engine === 'myisam') {
            $lockTables = SETTINGS_TABLE . ' WRITE';
            if (in_array('categories', $fields, true)) {
                $lockTables .= ', ' . CATEGORIES_TABLE . ' READ';
            }
            fourcmsSettingsQuery($db, 'LOCK TABLES ' . $lockTables);
            $locked = true;
        }
        if (!$locked) {
            return ['unavailable', [], []];
        }

        $before = fourcmsSettingsRead($db, $engine === 'innodb');
        if ($sectionForm) {
            $revision = $input['settings_revision'] ?? null;
            if (!is_string($revision) || !hash_equals(fourcmsSettingsRevision($before, $fields), $revision)) {
                return ['conflict', [], []];
            }
        }

        $errors = [];
        foreach ($submitted as $key => $value) {
            $type = $fields[$key];
            $value = $type === 'password' ? $value : trim($value);
            if (($type === 'password' && $value === '') || ($before[$key] ?? null) === $value) {
                continue;
            }
            if (!fourcmsSettingsValid($key, $type, $value, $options)) {
                $errors[$key] = 'field';
            } else {
                $changes[$key] = $value;
            }
        }
        if ($clearSecret === '1') {
            if (($submitted['smtp_password'] ?? '') !== '') {
                $errors['smtp_password'] = 'password_choice';
            } elseif (($before['smtp_password'] ?? '') !== '') {
                $changes['smtp_password'] = '';
            }
        }
        unset($submitted['smtp_password']);
        if ($errors !== []) {
            return ['invalid', $errors, $submitted];
        }
        if ($changes === []) {
            return ['unchanged', [], []];
        }
        $writeStarted = true;
        fourcmsSettingsUpsert($db, $changes);
        $after = fourcmsSettingsRead($db);
        if (array_diff_assoc($changes, $after) !== []) {
            throw new RuntimeException('Settings verification failed.');
        }
        if ($engine === 'innodb') {
            $committing = true;
            if (!$db->commit()) {
                throw new RuntimeException('Settings commit failed.');
            }
            $locked = false;
        }
        $cacheDirectory = defined('CACHE_PATH') ? CACHE_PATH : ROOT_PATH . 'cache/';
        foreach (glob(rtrim($cacheDirectory, '/') . '/*') ?: [] as $cacheFile) {
            if (is_file($cacheFile)) {
                @unlink($cacheFile);
            }
        }
        return ['saved', [], []];
    } catch (RuntimeException) {
        if (!$writeStarted) {
            return ['unavailable', [], []];
        }
        if (!$committing) {
            try {
                if ($engine === 'innodb' && $db->rollback()) {
                    $locked = false;
                    return ['failed', [], []];
                }
                if ($engine === 'myisam' && fourcmsSettingsRestore($db, $before, $changes)) {
                    return ['failed', [], []];
                }
            } catch (RuntimeException) {
                // A failed connection or trigger can prevent reconciliation.
            }
        }
        return ['uncertain', [], []];
    } finally {
        if ($locked) {
            try {
                if ($engine === 'innodb') {
                    @$db->rollback();
                } else {
                    @$db->query('UNLOCK TABLES');
                }
            } catch (mysqli_sql_exception) {
                // Disconnecting at the end of the request also releases database locks.
            }
        }
    }
}
