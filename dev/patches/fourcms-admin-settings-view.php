<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsSettingsHelp(string $help): void
{
    // Keep references in the supplied language packs without rendering their layout markup.
    $text = html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', "\n", $help)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    foreach (preg_split('~(https?://[^\s<>()]+)~i', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $index => $part) {
        $escaped = fourcmsAdminEscape($part);
        if ($index % 2 === 1 && filter_var($part, FILTER_VALIDATE_URL)) {
            echo '<a href="', $escaped, '">', $escaped, '</a>';
        } else {
            echo nl2br($escaped, false);
        }
    }
}

function fourcmsSettingLabel(string $key): array
{
    global $setting;
    if (str_starts_with($key, 'home_')) {
        return match (fourcmsAdminLabels()[0]) {
            'de' => [
                'home_spotlight' => ['Startseiten-Slider', 'Blendet die hervorgehobene Vorschau im Kopf der Startseite ein oder aus.'],
                'home_popular_order' => ['Position „Top-Bilder“', '0 blendet den Abschnitt aus. 1–5 setzt seine Reihenfolge unter den Startseitenabschnitten.'],
                'home_latest_order' => ['Position „Neue Bilder“', '0 blendet den Abschnitt aus. 1–5 setzt seine Reihenfolge unter den Startseitenabschnitten.'],
                'home_categories_order' => ['Position „Kategorien“', '0 blendet den Abschnitt aus. 1–5 setzt seine Reihenfolge unter den Startseitenabschnitten.'],
                'home_box_title' => ['Titel der Box', 'Optionaler Titel über den Bildern. Leer bleibt der Name „Bilder aus ausgewählten Kategorien“.'],
                'home_box_categories' => ['Kategorien der Box', 'Mehrfachauswahl mit Strg/Cmd. Die Box zeigt nur sichtbare Bilder dieser Kategorien.'],
                'home_box_order' => ['Position der Box', '0 blendet die Box aus. 1–5 sortiert sie zwischen den Startseitenabschnitten ein.'],
            ][$key],
            'es' => [
                'home_spotlight' => ['Portada destacada', 'Muestra u oculta la vista previa destacada en la cabecera de la página de inicio.'],
                'home_popular_order' => ['Posición de «Más vistos»', '0 oculta la sección. 1–5 define su orden entre las secciones de la portada.'],
                'home_latest_order' => ['Posición de «Nuevos archivos»', '0 oculta la sección. 1–5 define su orden entre las secciones de la portada.'],
                'home_categories_order' => ['Posición de «Categorías»', '0 oculta la sección. 1–5 define su orden entre las secciones de la portada.'],
                'home_box_title' => ['Título de la caja', 'Título opcional sobre las imágenes. Vacío mantiene «Imágenes de categorías seleccionadas».'],
                'home_box_categories' => ['Categorías de la caja', 'Selección múltiple con Ctrl/Cmd. La caja solo muestra imágenes visibles de estas categorías.'],
                'home_box_order' => ['Posición de la caja', '0 oculta la caja. 1–5 la ordena entre las secciones de la portada.'],
            ][$key],
            default => [
                'home_spotlight' => ['Home page slider', 'Shows or hides the featured preview in the home page header.'],
                'home_popular_order' => ['“Top images” position', '0 hides the section. 1–5 sets its order among the home page sections.'],
                'home_latest_order' => ['“New images” position', '0 hides the section. 1–5 sets its order among the home page sections.'],
                'home_categories_order' => ['“Categories” position', '0 hides the section. 1–5 sets its order among the home page sections.'],
                'home_box_title' => ['Box title', 'Optional heading above the images. Leave blank for “Images from selected categories”.'],
                'home_box_categories' => ['Box categories', 'Multiple selection with Ctrl/Cmd. The box only shows visible images from these categories.'],
                'home_box_order' => ['Box position', '0 hides the box. 1–5 places it among the home page sections.'],
            ][$key],
        };
    }
    if ($key === 'num_subcats') {
        return match (fourcmsAdminLabels()[0]) {
            'de' => ['Unterkategorien pro Vorschau', 'Legt die Zahl der direkten Links auf Kategoriekarten fest. Bei 0 entfallen diese Links. Auf der Kategorieseite sind alle sichtbaren Unterkategorien erreichbar.'],
            'es' => ['Subcategorías por vista previa', 'Define el número de enlaces directos en las tarjetas de categoría. Con 0 se omiten los enlaces. Todas las subcategorías visibles se muestran en la página de la categoría.'],
            default => ['Subcategories per preview', 'Sets the number of direct links on category cards. Use 0 to hide those links. The category page lists every visible subcategory.'],
        };
    }
    if (in_array($key, ['image_cells', 'default_image_rows', 'custom_row_steps'], true)) {
        return match (fourcmsAdminLabels()[0]) {
            'de' => [
                'image_cells' => ['Schrittweite der Seitengröße', 'Für die Standardgröße wird dieser Wert mit den Standardzeilen multipliziert. In klassischen Vorlagen bestimmt er auch die Zahl der Spalten.'],
                'default_image_rows' => ['Standardzeilen pro Seite', 'Legt zusammen mit der Schrittweite fest, wie viele Medien eine Galerieseite standardmäßig zeigt.'],
                'custom_row_steps' => ['Auswahlstufen für Besucher', 'Die Stufen sind Vielfache der Schrittweite. Die Auswahl enthält auch die Standardgröße und die aktuell verwendete Größe. Bei 0 blendet die moderne Galerie die Auswahl aus.'],
            ][$key],
            'es' => [
                'image_cells' => ['Incremento del tamaño de página', 'Se multiplica por las filas predeterminadas. Las plantillas clásicas también lo usan como número de columnas.'],
                'default_image_rows' => ['Filas predeterminadas por página', 'Determina junto con el incremento cuántos archivos muestra por defecto cada página.'],
                'custom_row_steps' => ['Incrementos disponibles para visitantes', 'Los niveles son múltiplos del incremento. La selección también incluye el tamaño predeterminado y el actual. El valor 0 oculta la selección en la galería moderna.'],
            ][$key],
            default => [
                'image_cells' => ['Page size increment', 'Multiply this by the default rows to get the default page size. Classic templates also use it as the number of columns.'],
                'default_image_rows' => ['Default rows per page', 'Together with the increment, this sets how many items each gallery page shows by default.'],
                'custom_row_steps' => ['Size increments available to visitors', 'The configured steps are multiples of the increment. The selector also includes the default and active sizes. Use 0 to hide the selector in the modern gallery.'],
            ][$key],
        };
    }
    [$title, $help] = array_pad(preg_split('~<br\s*/?>~i', $setting[$key] ?? $key, 2), 2, '');
    return [html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $help];
}

function fourcmsSettingsFinder(array $sections, string $current, array $copy, Closure $href): void
{
    $escape = 'fourcmsAdminEscape';
    $names = fourcmsSettingsNavigation();
    [$label, $clear, $matches, $empty, $unsaved] = match (fourcmsAdminLabels()[0]) {
        'de' => ['Alle Einstellungen durchsuchen', 'Suche löschen', 'Treffer', 'Keine passende Einstellung gefunden.',
            'Ungespeicherte Änderungen. Speichere diesen Bereich vor dem Wechsel.'],
        'es' => ['Buscar en todos los ajustes', 'Borrar búsqueda', 'Resultados', 'No se encontraron ajustes.',
            'Hay cambios sin guardar. Guarda esta sección antes de cambiar.'],
        default => ['Search all settings', 'Clear search', 'Matches', 'No matching settings.',
            'Unsaved changes. Save this section before switching.'],
    };
    // Index only labels and stable field names. Never include configuration values.
    ?>
    <div class="fourcms-settings-finder" hidden>
        <div role="search" aria-label="<?= $escape($label) ?>">
            <label class="form-label" for="settings-query"><?= $escape($label) ?></label>
            <div class="input-group">
                <span class="input-group-text" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>
                    </svg>
                </span>
                <input id="settings-query" type="text" role="searchbox" class="form-control" autocomplete="off"
                    aria-controls="settings-matches">
                <button type="button" class="btn btn-icon" aria-label="<?= $escape($clear) ?>" hidden>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>
            <p class="fourcms-settings-unsaved" role="status" hidden><?= $escape($unsaved) ?></p>
            <div role="status" data-count="<?= $escape($matches) ?>" data-empty="<?= $escape($empty) ?>"></div>
            <ul id="settings-matches" hidden>
                <?php foreach ($sections as $section => $groups):
                    $base = $section === $current ? '' : $href(fourcmsSettingsUrl($section === 'general' ? null : $section));
                    foreach ($groups as $group => $items):
                        $context = $names[$section] . ($group === '' ? '' : ' › ' . $copy[$group]);
                        foreach (array_keys($items) as $key): ?>
                            <li>
                                <a href="<?= $base ?>#settings-<?= $escape($key) ?>">
                                    <strong><?= $escape(fourcmsSettingLabel($key)[0]) ?></strong>
                                    <span><?= $escape($context) ?></span>
                                </a>
                            </li>
                        <?php endforeach;
                    endforeach;
                endforeach; ?>
            </ul>
        </div>
    </div>
    <?php
}

function fourcmsSettingsField(string $key, string $type, array $context): void
{
    global $config, $lang;
    $escape = 'fourcmsAdminEscape';
    [$stored, $submitted, $options, $errors, $copy] = $context;
    [$title, $help] = fourcmsSettingLabel($key);
    if ($type === 'integer' && ($help === '' || in_array($key, ['image_cells', 'default_image_rows', 'custom_row_steps'], true))) {
        [$minimum, $maximum] = fourcmsSettingsRange($key);
        if ($maximum < 2147483647) {
            $help = trim($help . " {$minimum}–{$maximum}.");
        }
    }
    $id = 'settings-' . $key;
    $name = 'setting_item[' . $key . ']';
    $defaults = ['home_spotlight' => '1', 'home_popular_order' => '2', 'home_latest_order' => '3',
        'home_categories_order' => '4', 'home_box_order' => '0'];
    $current = (string) ($stored[$key] ?? ($defaults[$key] ??
        (in_array($type, ['radio', 'select'], true) ? '' : ($config[$key] ?? ''))));
    $value = $type === 'password' ? '' : (string) ($submitted[$key] ?? $current);
    $choices = $options[$key] ?? ($type === 'radio' ? [1 => $lang['yes'], 0 => $lang['no']] : []);
    $error = $errors[$key] ?? null;
    if (($type === 'radio' || $type === 'select') && !array_key_exists($value, $choices)) {
        if ($error !== null) {
            $value = $current;
        }
        if ($value === '') {
            $value = (string) array_key_first($choices);
        } elseif (!array_key_exists($value, $choices)) {
            $choices[$value] = $copy['choose'] . ' · ' . $value;
        }
    }
    $description = [];
    if ($help !== '' || $type === 'password') {
        $description[] = $id . '-hint';
    }
    if ($error !== null) {
        $description[] = $id . '-error';
    }
    $attributes = $description === [] ? '' : ' aria-describedby="' . implode(' ', $description) . '"';
    $attributes .= $error === null ? '' : ' aria-invalid="true"';
    $classes = $error === null ? '' : ' is-invalid';
    $wide = in_array($type, ['textarea', 'password'], true) || in_array($key, [
        'site_name', 'site_email', 'use_smtp', 'allowed_mediatypes', 'convert_tool_path', 'upload_emails',
    ], true);
    ?>
    <<?= $type === 'radio' ? 'fieldset id="' . $id . '"' : 'div' ?> class="fourcms-settings-field<?= $wide ? ' fourcms-settings-field-wide' : '' ?>">
        <?php if ($type === 'radio'): ?>
            <legend class="form-label"><?= $escape($title) ?></legend>
            <div class="fourcms-settings-choices">
                <?php foreach ($choices as $option => $label): ?>
                    <label class="form-check">
                        <input class="form-check-input<?= $classes ?>" type="radio" name="<?= $name ?>" value="<?= $escape((string) $option) ?>" <?= $value === (string) $option ? 'checked' : '' ?><?= $attributes ?>>
                        <span class="form-check-label"><?= $escape($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <label class="form-label" for="<?= $id ?>"><?= $escape($title) ?></label>
            <?php if ($type === 'select'): ?>
                <select class="form-select<?= $classes ?>" id="<?= $id ?>" name="<?= $name ?>"<?= $attributes ?>>
                    <?php foreach ($choices as $option => $label): ?>
                        <option value="<?= $escape((string) $option) ?>" <?= $value === (string) $option ? 'selected' : '' ?>><?= $escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($type === 'categories'):
                $selectedCategories = array_filter(array_map('trim', explode(',', $value))); ?>
                <select class="form-select<?= $classes ?>" id="<?= $id ?>" name="<?= $name ?>[]" multiple size="8"<?= $attributes ?>>
                    <?php foreach ($choices as $option => $label): ?>
                        <option value="<?= $escape((string) $option) ?>" <?= in_array((string) $option, $selectedCategories, true) ? 'selected' : '' ?>><?= $escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($type === 'textarea'): ?>
                <textarea class="form-control<?= $classes ?>" id="<?= $id ?>" name="<?= $name ?>" rows="5"<?= $attributes ?>><?= $escape($value) ?></textarea>
            <?php else: ?>
                <input class="form-control<?= $classes ?>" id="<?= $id ?>" name="<?= $name ?>" value="<?= $escape($value) ?>"
                    type="<?= in_array($type, ['password', 'email'], true) ? $type : 'text' ?>"<?= $attributes ?>
                    <?= $type === 'password' ? 'autocomplete="new-password"' : '' ?>
                    <?= $type === 'integer' ? 'inputmode="numeric"' : '' ?>>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($help !== '' || $type === 'password'): ?>
            <div class="form-hint" id="<?= $id ?>-hint">
                <?php if ($type === 'password'): ?><?= $escape($copy['retained']) ?>
                <?php else: ?><?php fourcmsSettingsHelp($help); ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p class="fourcms-settings-error mb-0" id="<?= $id ?>-error"><?= $escape($copy[$error]) ?></p>
        <?php endif; ?>
        <?php if ($type === 'password' && ($stored[$key] ?? '') !== ''): ?>
            <label class="form-check fourcms-settings-clear">
                <input class="form-check-input" type="checkbox" name="clear_smtp_password" value="1">
                <span class="form-check-label"><?= $escape($copy['clear']) ?></span>
            </label>
        <?php endif; ?>
    </<?= $type === 'radio' ? 'fieldset' : 'div' ?>>
    <?php
}

function fourcmsSettingsPageSizePreview(array $stored, array $submitted): void
{
    global $config;
    [$title, $default, $choices, $hidden, $invalid] = match (fourcmsAdminLabels()[0]) {
        'de' => ['Vorschau für die moderne Galerie', 'Medien pro Seite beim ersten Besuch', 'Auswahl beim ersten Besuch',
            'Seitengrößenauswahl ausgeblendet', 'Gib gültige Werte ein, um die Vorschau zu sehen.'],
        'es' => ['Vista previa de la galería moderna', 'Archivos por página en la primera visita', 'Opciones en la primera visita',
            'Selector de tamaño de página oculto', 'Introduce valores válidos para ver la vista previa.'],
        default => ['Modern gallery preview', 'Items per page on a first visit', 'Choices on a first visit',
            'Page-size selector hidden', 'Enter valid values to see the preview.'],
    };
    $keys = ['image_cells', 'default_image_rows', 'custom_row_steps'];
    $values = $submitted + $stored + $config;
    $limits = [];
    $valid = true;
    foreach ($keys as $key) {
        $limits[$key] = fourcmsSettingsRange($key);
        $valid = fourcmsSettingsValid($key, 'integer', trim((string) ($values[$key] ?? '')), []) && $valid;
    }
    $defaultSize = $valid ? fourcmsGalleryDefaultPageSize($values) : null;
    $sizes = $valid ? fourcmsGalleryPageSizeChoices($values, $defaultSize) : [];
    $visibleSizes = count($sizes) > 8 ? implode(', ', array_slice($sizes, 0, 7)) . ', … ' . end($sizes) : implode(', ', $sizes);
    $escape = 'fourcmsAdminEscape';
    ?>
    <div class="fourcms-page-size-preview" aria-live="polite" aria-atomic="true"
        data-page-size-preview data-limits="<?= $escape(json_encode($limits, JSON_THROW_ON_ERROR)) ?>"
        data-hidden="<?= $escape($hidden) ?>">
        <p class="fw-semibold mb-2"><?= $escape($title) ?></p>
        <dl class="mb-0" data-page-size-values<?= $valid ? '' : ' hidden' ?>>
            <div>
                <dt><?= $escape($default) ?></dt>
                <dd data-page-size-default><?= $defaultSize ?></dd>
            </div>
            <div>
                <dt><?= $escape($choices) ?></dt>
                <dd data-page-size-choices><?= $escape(count($sizes) <= 1 ? $hidden : $visibleSizes) ?></dd>
            </div>
        </dl>
        <p class="text-secondary mb-0" data-page-size-invalid<?= $valid ? ' hidden' : '' ?>><?= $escape($invalid) ?></p>
    </div>
    <?php
}

function fourcmsSettingsPage(string $action, array $rawPost): never
{
    global $lang, $site_db, $site_sess, $csrf_protection_name, $csrf_protection_enable, $csrf_protection_backend;
    global $user_info;
    $allSections = fourcmsSettingsSections();
    $sectionInput = $action === 'updatesettings' ? ($rawPost['settings_section'] ?? null) : ($_GET['section'] ?? null);
    $validSection = is_string($sectionInput) && isset($allSections[$sectionInput]);
    $section = $validSection ? $sectionInput : 'general';
    $fields = fourcmsSettingsFields([$allSections[$section]]);
    $copy = fourcmsSettingsCopy();
    $escape = 'fourcmsAdminEscape';
    $href = static fn ($path) => fourcmsAdminEscape($site_sess->url($path, '&'));
    $result = null;
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $account = (int) $user_info['user_id'];
    $errors = $submitted = [];

    if ($action === 'updatesettings' && $method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        $result = 'method';
    } elseif ($action === 'updatesettings' && (!is_string($rawPost[$csrf_protection_name] ?? null) || csrf_check() === false)) {
        http_response_code(403);
        $result = 'csrf';
    } elseif (!in_array($action, ['', 'modifysettings', 'updatesettings'], true)) {
        http_response_code(404);
        $result = 'unavailable';
    }

    $stored = $options = [];
    try {
        $db = $site_db->connection;
        if (!$db instanceof mysqli) {
            throw new RuntimeException('MySQLi is required for settings.');
        }
        if ($result === null) {
            $options = fourcmsSettingsOptions();
            if ($action === 'updatesettings') {
                if ($sectionInput !== null && !$validSection) {
                    $result = 'invalid';
                } else {
                    $permitted = $validSection ? $fields : fourcmsSettingsFields($allSections);
                    $receiptKey = bin2hex(random_bytes(16));
                    [$result, $errors, $submitted] = fourcmsSettingsSave($db, $rawPost, $permitted, $options, $validSection);
                }
                if ($result === 'saved' || $result === 'unchanged') {
                    $receipts = (array) $site_sess->get_session_var('fourcms_settings_receipts');
                    $receipts[$receiptKey] = ['account' => $account, 'section' => $section, 'result' => $result];
                    $site_sess->set_session_var('fourcms_settings_receipts', array_slice($receipts, -12, null, true));
                    header('Cache-Control: private, no-store');
                    redirect(fourcmsSettingsUrl($validSection ? $section : null) . '&receipt=' . $receiptKey . '#settings-save-feedback');
                }
                http_response_code(match ($result) {
                    'conflict' => 409,
                    'invalid' => 422,
                    'unavailable' => 503,
                    default => 500,
                });
            }
            if ($result !== 'uncertain') {
                $stored = fourcmsSettingsRead($db);
            }
        }
    } catch (RuntimeException | Random\RandomException) {
        http_response_code(503);
        $result = 'unavailable';
    }
    $showForm = !in_array($result, ['method', 'csrf', 'unavailable', 'uncertain'], true);
    $flash = null;
    $receiptKey = $_GET['receipt'] ?? null;
    if ($result === null && $method === 'GET' && ($sectionInput === null || $validSection)
        && is_string($receiptKey) && preg_match('/\A[a-f0-9]{32}\z/', $receiptKey)
    ) {
        $receipts = (array) $site_sess->get_session_var('fourcms_settings_receipts');
        $receipt = $receipts[$receiptKey] ?? null;
        if (($receipt['account'] ?? null) === $account && $receipt['section'] === $section) {
            $flash = $receipt['result'];
            unset($receipts[$receiptKey]);
            $site_sess->set_session_var('fourcms_settings_receipts', $receipts);
        } else {
            $flash = 'receipt_unavailable';
        }
    }

    show_admin_header('<link rel="stylesheet" href="' . ROOT_PATH . 'admin/fourcms-admin-settings.css?v=c7202df41bd6">'
        . '<script defer src="' . ROOT_PATH . 'admin/fourcms-admin-settings.js?v=8461cac90e10"></script>');
    ?>
<div class="fourcms-settings">
    <?php if ($result !== null): ?>
        <div class="alert alert-danger" role="alert">
            <p class="mb-0"><?= $escape($copy[$result]) ?></p>
            <?php if ($errors !== []): ?>
                <ul class="mt-2 mb-0">
                    <?php foreach ($errors as $key => $error): ?>
                        <li><a href="#settings-<?= $escape($key) ?>"><?= $escape(fourcmsSettingLabel($key)[0]) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php elseif ($flash): ?>
        <div id="settings-save-feedback" tabindex="-1">
            <p class="alert <?= $flash === 'saved' ? 'alert-success' : 'alert-info' ?>" role="status"><?= $escape(
                $flash === 'saved' ? $lang['save_settings_success'] : $copy[$flash],
            ) ?></p>
        </div>
    <?php endif; ?>
    <?php if ($showForm): ?>
        <?php fourcmsSettingsFinder($allSections, $section, $copy, $href); ?>
        <form method="post" class="fourcms-settings-form" action="<?= $href('settings.php?action=updatesettings') ?>"<?= $submitted !== [] ? ' data-returned-input' : '' ?>>
            <?php if (!$csrf_protection_enable || !$csrf_protection_backend): ?><?= csrf_form_input() ?><?php endif; ?>
            <input type="hidden" name="action" value="updatesettings">
            <input type="hidden" name="settings_section" value="<?= $escape($section) ?>">
            <input type="hidden" name="settings_revision" value="<?= fourcmsSettingsRevision($stored, $fields) ?>">
            <div class="fourcms-settings-groups">
                <?php foreach ($allSections[$section] as $group => $items):
                    $wideGroup = $group === '' || $group === 'gallery_page_size';
                    ?>
                    <section class="fourcms-settings-group<?= $wideGroup ? ' fourcms-settings-group-wide' : '' ?>">
                        <?php if ($group !== ''): ?><h2><?= $escape($copy[$group]) ?></h2><?php endif; ?>
                        <div class="fourcms-settings-fields">
                            <?php foreach ($items as $name => $type): ?>
                                <?php fourcmsSettingsField($name, $type, [$stored, $submitted, $options, $errors, $copy]); ?>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($group === 'gallery_page_size') { fourcmsSettingsPageSizePreview($stored, $submitted); } ?>
                    </section>
                <?php endforeach; ?>
            </div>
            <footer class="fourcms-settings-actions">
                <button class="btn btn-primary" type="submit"><?= $escape($lang['save_changes']) ?></button>
            </footer>
        </form>
    <?php endif; ?>
</div>
<?php
    show_admin_footer();
    exit;
}
