<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsResizerViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'thumb_title' => 'Vorschaubilder verkleinern',
            'original_title' => 'Originaldateien ersetzen',
            'original_link' => 'Originaldateien als Wartungsaufgabe bearbeiten',
            'thumb_link' => 'Zu den Vorschaubildern',
            'thumb_intro' => 'Wähle die Zielmaße und prüfe vorhandene Vorschaubilder. Die Originaldateien bleiben unverändert.',
            'original_intro' => 'Diese Aktion ersetzt die Bilddatei, die die Galerie anzeigt und zum Download anbietet. Vor jeder Änderung wird eine private Wiederherstellungskopie erstellt.',
            'thumb_preview' => 'Vorschaubilder prüfen',
            'original_preview' => 'Originaldateien prüfen',
            'thumb_apply' => 'Ausgewählte Vorschaubilder verkleinern',
            'original_apply' => 'Ausgewählte Originale mit Sicherung ersetzen',
            'original_type' => 'Originaldatei',
            'thumb_type' => 'Vorschaubild',
            'all' => 'Alle Kategorien',
            'limit' => 'Maximal zu verkleinernde Dateien',
            'limited' => 'Das Limit von %d gilt jeweils für geeignete und für übrige Dateien. Die Zahlen beziehen sich auf die angezeigten Dateien.',
            'type' => 'Dateityp',
            'current_size' => 'Aktuelle Größe',
            'width' => 'Maximale Breite (px)',
            'height' => 'Maximale Höhe (px)',
            'mode_help' => 'Proportional nutzt beide Maße. Bei fester Breite oder Höhe genügt das jeweilige Maß.',
            'category_error' => 'Wähle eine vorhandene Kategorie oder alle Kategorien.',
            'limit_error' => 'Gib eine ganze Zahl zwischen 1 und 50 ein.',
            'mode_error' => 'Wähle eine Größenanpassung.',
            'dimension_error' => 'Gib eine ganze Zahl zwischen 1 und 8192 ein.',
            'quality_error' => 'Gib eine ganze Zahl zwischen 0 und 100 ein.',
            'choose' => 'Bitte auswählen',
            'mode' => 'Größenanpassung',
            'fit' => 'Proportional in Breite und Höhe einpassen',
            'review' => 'Maße vor der Änderung prüfen',
            'replace' => 'Vor dem Ersetzen jeder ausgewählten Datei legt der Resizer eine Kopie im privaten Wiederherstellungsverzeichnis an.',
            'select' => 'Diese Datei verkleinern',
            'select_all' => 'Alle geeigneten Dateien auswählen',
            'results' => 'Ergebnisse der Größenänderung',
            'backup' => 'Wiederherstellungskopie',
            'file' => 'Datei',
            'ready' => 'Auswählbar',
            'recovery_blocked' => 'Wiederherstellungskopie erforderlich',
            'unchanged' => 'Bereits innerhalb der Maße',
            'reference' => 'Dateiverweis',
            'unavailable' => 'Datei nicht verfügbar',
            'shared' => 'Gemeinsam genutzte Datei',
        ],
        'spanish' => [
            'thumb_title' => 'Reducir miniaturas',
            'original_title' => 'Reemplazar archivos originales',
            'original_link' => 'Abrir el mantenimiento de archivos originales',
            'thumb_link' => 'Volver a las miniaturas',
            'thumb_intro' => 'Elige las dimensiones y revisa las miniaturas existentes. Los archivos originales se conservan.',
            'original_intro' => 'Esta acción reemplaza el archivo que muestra la galería y ofrece para descargar. Se crea una copia de recuperación privada antes de modificarlo.',
            'thumb_preview' => 'Comprobar miniaturas',
            'original_preview' => 'Comprobar archivos originales',
            'thumb_apply' => 'Reducir las miniaturas seleccionadas',
            'original_apply' => 'Reemplazar los originales seleccionados con copia de recuperación',
            'original_type' => 'Archivo original',
            'thumb_type' => 'Miniatura',
            'all' => 'Todas las categorías',
            'limit' => 'Máximo de archivos para reducir',
            'limited' => 'El límite de %d se aplica por separado a los archivos aptos y a los demás. Los recuentos se refieren a los archivos mostrados.',
            'type' => 'Tipo de archivo',
            'current_size' => 'Tamaño actual',
            'width' => 'Ancho máximo (px)',
            'height' => 'Alto máximo (px)',
            'mode_help' => 'El ajuste proporcional usa ambas dimensiones. Con ancho o alto fijo, basta con la medida correspondiente.',
            'category_error' => 'Selecciona una categoría existente o todas las categorías.',
            'limit_error' => 'Introduce un número entero entre 1 y 50.',
            'mode_error' => 'Selecciona un modo de ajuste.',
            'dimension_error' => 'Introduce un número entero entre 1 y 8192.',
            'quality_error' => 'Introduce un número entero entre 0 y 100.',
            'choose' => 'Selecciona una opción',
            'mode' => 'Modo de ajuste',
            'fit' => 'Ajustar proporcionalmente al ancho y alto',
            'review' => 'Revisar las dimensiones antes de aplicar cambios',
            'replace' => 'Antes de reemplazar cada archivo seleccionado, se guarda una copia en el directorio privado de recuperación.',
            'select' => 'Reducir este archivo',
            'select_all' => 'Seleccionar todos los archivos aptos',
            'results' => 'Resultados del cambio de tamaño',
            'backup' => 'Copia de recuperación',
            'file' => 'Archivo',
            'ready' => 'Se puede reducir',
            'recovery_blocked' => 'Requiere una copia de recuperación',
            'unchanged' => 'Ya está dentro de las dimensiones',
            'reference' => 'Referencia a un archivo',
            'unavailable' => 'Archivo no disponible',
            'shared' => 'Archivo compartido',
        ],
        default => [
            'thumb_title' => 'Resize thumbnails',
            'original_title' => 'Replace original files',
            'original_link' => 'Open original file maintenance',
            'thumb_link' => 'Back to thumbnails',
            'thumb_intro' => 'Choose the target dimensions and check existing thumbnails. Original files are preserved.',
            'original_intro' => 'This action replaces the file displayed in the gallery and offered for download. A private recovery copy is created before each replacement.',
            'thumb_preview' => 'Check thumbnails',
            'original_preview' => 'Check original files',
            'thumb_apply' => 'Resize selected thumbnails',
            'original_apply' => 'Replace selected originals with recovery copies',
            'original_type' => 'Original file',
            'thumb_type' => 'Thumbnail',
            'all' => 'All categories',
            'limit' => 'Maximum files to resize',
            'limited' => 'A limit of %d applies separately to eligible files and other files. The counts apply to the files shown.',
            'type' => 'File type',
            'current_size' => 'Current size',
            'width' => 'Maximum width (px)',
            'height' => 'Maximum height (px)',
            'mode_help' => 'Proportional resizing uses both dimensions. For a fixed width or height, enter that dimension.',
            'category_error' => 'Choose an existing category or all categories.',
            'limit_error' => 'Enter a whole number from 1 to 50.',
            'mode_error' => 'Choose a resize mode.',
            'dimension_error' => 'Enter a whole number from 1 to 8192.',
            'quality_error' => 'Enter a whole number from 0 to 100.',
            'choose' => 'Choose an option',
            'mode' => 'Resize mode',
            'fit' => 'Fit proportionally within width and height',
            'review' => 'Review dimensions before resizing',
            'replace' => 'Before replacing each selected file, the resizer saves a copy in the private recovery directory.',
            'select' => 'Resize this file',
            'select_all' => 'Select all eligible files',
            'results' => 'Resize results',
            'backup' => 'Recovery copy',
            'file' => 'File',
            'ready' => 'Ready to resize',
            'recovery_blocked' => 'Recovery copy required',
            'unchanged' => 'Already within dimensions',
            'reference' => 'File reference',
            'unavailable' => 'File unavailable',
            'shared' => 'Shared file',
        ],
    };
}

function fourcmsResizerRender(
    array $categories,
    int $category,
    int $limit,
    array $options,
    array $rows = [],
    ?string $ticket = null,
    array $results = [],
    ?string $notice = null,
    bool $isError = false,
    array $selectedIds = [],
    bool $recoveryBlocked = false,
    array $invalidOptions = [],
    bool $limited = false,
): never {
    global $lang, $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsResizerViewCopy();
    $counts = array_count_values(array_column($rows, 'state'));
    $canResize = $ticket !== null && ($counts['ready'] ?? 0) > 0;
    if ($recoveryBlocked && isset($counts['ready'])) {
        $counts['recovery_blocked'] = $counts['ready'];
        unset($counts['ready']);
    }
    $hasNotice = $notice !== null && $notice !== '';
    $responseTarget = ' id="resizer-response" tabindex="-1"';
    $statuses = [
        'ready' => 'bg-green-lt',
        'recovery_blocked' => 'bg-warning-lt',
        'unchanged' => 'bg-secondary-lt',
        'reference' => 'bg-secondary-lt',
        'unavailable' => 'bg-warning-lt',
        'shared' => 'bg-warning-lt',
    ];
    $resizeTypes = [1 => $copy['fit'], 2 => $lang['resize_fixed_width'], 3 => $lang['resize_fixed_height']];
    $resizeType = (int) $options['resize_type'];
    $originals = $options['image_type'] === 'media';
    $reviewAction = $originals ? 'selectoriginals' : 'selectoptions';
    $applyAction = $originals ? 'resizeoriginals' : 'resizeimages';
    $width = (int) $options['dimension'];
    $height = (int) $options['height'];
    $quality = (int) $options['quality'];
    $invalidAttributes = static fn (string $field): string => isset($invalidOptions[$field])
        ? ' aria-invalid="true" aria-describedby="image-resizer-error-' . $field . '"' : '';
    $renderError = static function (string $field, string $message) use ($invalidOptions, $escape): void {
        if (isset($invalidOptions[$field])) {
            echo '<p class="form-hint text-danger mb-0" id="image-resizer-error-', $field, '">', $escape($message), '</p>';
        }
    };
    show_admin_header('');
    ?>
    <div class="d-grid gap-3">
        <form class="card" method="get" action="<?= fourcmsImagesHref('resizer.php#resizer-response') ?>" aria-labelledby="image-resizer-scan">
            <input type="hidden" name="action" value="<?= $reviewAction ?>">
            <?php if ($site_sess->mode === 'get'): ?>
                <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
            <?php endif; ?>
            <?php if (is_string($l) && $l !== ''): ?>
                <input type="hidden" name="l" value="<?= $escape($l) ?>">
            <?php endif; ?>
            <div class="card-header d-flex flex-wrap gap-2">
                <h2 class="card-title" id="image-resizer-scan"><?= $escape($copy[$originals ? 'original_title' : 'thumb_title']) ?></h2>
                <a class="btn btn-sm ms-lg-auto" href="<?= fourcmsImagesHref('resizer.php?action=' . ($originals ? 'selectoptions' : 'selectoriginals') . '&cat_id=' . $category) ?>">
                    <?= $escape($copy[$originals ? 'thumb_link' : 'original_link']) ?>
                </a>
            </div>
            <div class="card-body d-grid gap-3">
                <p class="<?= $originals ? 'alert alert-warning ' : '' ?>mb-0"><?= $escape($copy[$originals ? 'original_intro' : 'thumb_intro']) ?></p>
                <div class="row g-3">
                    <div class="col-sm-8 col-xl-5">
                        <label class="form-label" for="image-resizer-category"><?= $escape($lang['field_category']) ?></label>
                        <select class="form-select" id="image-resizer-category" name="cat_id" required<?= $invalidAttributes('cat_id') ?>>
                            <?php if (isset($invalidOptions['cat_id'])): ?>
                                <option value="" selected><?= $escape($copy['choose']) ?></option>
                            <?php endif; ?>
                            <?php foreach ([0 => $copy['all']] + $categories as $id => $label): ?>
                                <option value="<?= (int) $id ?>"<?= !isset($invalidOptions['cat_id']) && (int) $id === $category ? ' selected' : '' ?>><?= $escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php $renderError('cat_id', $copy['category_error']); ?>
                    </div>
                    <div class="col-sm-4 col-xl-3">
                        <label class="form-label" for="image-resizer-limit"><?= $escape($copy['limit']) ?></label>
                        <input class="form-control" type="number" id="image-resizer-limit" name="num_newimages" min="1" max="50" value="<?= isset($invalidOptions['num_newimages']) ? '' : $limit ?>" required<?= $invalidAttributes('num_newimages') ?>>
                        <?php $renderError('num_newimages', $copy['limit_error']); ?>
                    </div>
                    <div class="col-sm-6 col-xl-5">
                        <label class="form-label" for="image-resizer-mode"><?= $escape($copy['mode']) ?></label>
                        <select class="form-select" id="image-resizer-mode" name="resize_type" required<?= isset($invalidOptions['resize_type']) ? $invalidAttributes('resize_type') : ' aria-describedby="image-resizer-mode-help"' ?>>
                            <?php if (isset($invalidOptions['resize_type'])): ?>
                                <option value="" selected><?= $escape($copy['choose']) ?></option>
                            <?php endif; ?>
                            <?php foreach ($resizeTypes as $type => $label): ?>
                                <option value="<?= $type ?>"<?= !isset($invalidOptions['resize_type']) && $type === $resizeType ? ' selected' : '' ?>><?= $escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php $renderError('resize_type', $copy['mode_error']); ?>
                        <p class="form-hint mb-0" id="image-resizer-mode-help"><?= $escape($copy['mode_help']) ?></p>
                    </div>
                    <div class="col-sm-4 col-xl">
                        <label class="form-label" for="image-resizer-width"><?= $escape($copy['width']) ?></label>
                        <input class="form-control" type="text" inputmode="numeric" id="image-resizer-width" name="dimension" value="<?= isset($invalidOptions['dimension']) ? '' : $width ?>"<?= $invalidAttributes('dimension') ?>>
                        <?php $renderError('dimension', $copy['dimension_error']); ?>
                    </div>
                    <div class="col-sm-4 col-xl">
                        <label class="form-label" for="image-resizer-height"><?= $escape($copy['height']) ?></label>
                        <input class="form-control" type="text" inputmode="numeric" id="image-resizer-height" name="height" value="<?= isset($invalidOptions['height']) ? '' : $height ?>"<?= $invalidAttributes('height') ?>>
                        <?php $renderError('height', $copy['dimension_error']); ?>
                    </div>
                    <div class="col-sm-4 col-xl">
                        <label class="form-label" for="image-resizer-quality"><?= $escape($lang['resize_new_quality']) ?> (0–100)</label>
                        <input class="form-control" type="number" id="image-resizer-quality" name="quality" min="0" max="100" value="<?= isset($invalidOptions['quality']) ? '' : $quality ?>" required<?= $invalidAttributes('quality') ?>>
                        <?php $renderError('quality', $copy['quality_error']); ?>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary" type="submit"><?= $escape($copy[$originals ? 'original_preview' : 'thumb_preview']) ?></button>
            </div>
        </form>

        <?php if ($hasNotice): ?>
            <p class="alert <?= $isError ? 'alert-danger' : 'alert-info' ?> mb-0 text-break" role="<?= $isError ? 'alert' : 'status' ?>"<?= $responseTarget ?>><?= $escape($notice) ?></p>
        <?php endif; ?>

        <?php if ($results !== []): ?>
            <section class="card" aria-labelledby="image-resizer-results"<?= !$hasNotice ? $responseTarget : '' ?>>
                <div class="card-header">
                    <h2 class="card-title" id="image-resizer-results"><?= $escape($copy['results']) ?></h2>
                </div>
                <ul class="list-group list-group-flush" role="list">
                    <?php foreach ($results as $result): ?>
                        <li class="list-group-item d-grid gap-2">
                            <div class="d-flex gap-2 flex-wrap align-items-center">
                                <strong class="text-break"><?= $escape($result['name']) ?></strong>
                                <span class="text-break"><?= $escape($result['message']) ?></span>
                                <?php if ($result['id'] !== null): ?>
                                    <a class="btn btn-sm ms-lg-auto" href="<?= fourcmsImagesHref('images.php?action=editimage&image_id=' . (int) $result['id']) ?>"
                                        aria-label="<?= $escape($lang['edit'] . ' · ' . $result['name']) ?>"><?= $escape($lang['edit']) ?></a>
                                <?php endif; ?>
                            </div>
                            <?php if ($result['backup'] !== null): ?>
                                <dl class="mb-0 text-break">
                                    <dt><?= $escape($copy['backup']) ?></dt>
                                    <dd class="mb-0"><?= $escape($result['backup']) ?></dd>
                                </dl>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php if ($rows !== [] || $ticket !== null): ?>
            <section class="card" aria-labelledby="image-resizer-review"<?= !$hasNotice && $results === [] ? $responseTarget : '' ?>>
                <div class="card-header">
                    <h2 class="card-title" id="image-resizer-review"><?= $escape($copy['review']) ?></h2>
                </div>
                <?php if ($rows === []): ?>
                    <p class="card-body mb-0"><?= $escape($lang['no_search_results']) ?></p>
                <?php else: ?>
                    <div class="card-body d-grid gap-3">
                        <dl class="d-flex flex-wrap gap-3 mb-0">
                            <div><dt><?= $escape($copy['type']) ?></dt><dd class="mb-0"><?= $escape($copy[$originals ? 'original_type' : 'thumb_type']) ?></dd></div>
                            <div><dt><?= $escape($copy['mode']) ?></dt><dd class="mb-0"><?= $escape($resizeTypes[$resizeType]) ?></dd></div>
                            <?php if ($resizeType !== 3): ?><div><dt><?= $escape($copy['width']) ?></dt><dd class="mb-0"><?= $width ?></dd></div><?php endif; ?>
                            <?php if ($resizeType !== 2): ?><div><dt><?= $escape($copy['height']) ?></dt><dd class="mb-0"><?= $height ?></dd></div><?php endif; ?>
                            <div><dt><?= $escape($lang['resize_new_quality']) ?></dt><dd class="mb-0"><?= $quality ?></dd></div>
                        </dl>
                        <?php if ($limited): ?>
                            <p class="alert alert-info mb-0" id="image-resizer-preview-limit"><?= $escape(sprintf($copy['limited'], $limit)) ?></p>
                        <?php endif; ?>
                        <dl class="d-flex flex-wrap gap-3 mb-0">
                            <?php foreach (array_keys($statuses) as $state): ?>
                                <?php if (isset($counts[$state])): ?>
                                    <div><dt><?= $escape($copy[$state]) ?></dt><dd class="mb-0"><?= $counts[$state] ?></dd></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </dl>
                        <?php if ($canResize): ?>
                            <p class="alert alert-warning text-body mb-0" id="image-resizer-replacement"><?= $escape($copy['replace']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($canResize): ?>
                        <form method="post" action="<?= fourcmsImagesHref('resizer.php?action=' . $applyAction . '#resizer-response') ?>" aria-labelledby="image-resizer-review"
                            aria-describedby="image-resizer-replacement" data-fourcms-bulk>
                            <?php fourcmsImagesToken(); ?>
                            <input type="hidden" name="resize_ticket" value="<?= $escape($ticket) ?>">
                            <label class="form-check mx-3 my-3" hidden>
                                <input class="form-check-input" type="checkbox" data-fourcms-select-all>
                                <span class="form-check-label"><?= $escape($copy['select_all']) ?></span>
                            </label>
                    <?php endif; ?>
                    <ul class="list-group list-group-flush" role="list">
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $id = (int) $row['image_id'];
                            $state = $row['state'] === 'ready' && $recoveryBlocked ? 'recovery_blocked' : $row['state'];
                            $categoryId = (int) $row['cat_id'];
                            $categoryLabel = $categories[$categoryId] ?? ($categoryId > 0 ? 'ID ' . $categoryId : $lang['no_category']);
                            ?>
                            <li class="list-group-item d-grid gap-2">
                                <div class="d-flex align-items-start flex-wrap gap-2">
                                    <h3 class="h4 mb-0 text-break" id="image-resizer-image-<?= $id ?>"><?= $escape($row['image_name']) ?></h3>
                                    <span class="badge text-body <?= $statuses[$state] ?>"><?= $escape($copy[$state]) ?></span>
                                </div>
                                <dl class="d-flex flex-wrap gap-3 text-break mb-0">
                                    <div><dt><?= $escape($lang['field_category']) ?></dt><dd class="mb-0"><?= $escape($categoryLabel) ?></dd></div>
                                    <div><dt><?= $escape($copy['file']) ?></dt><dd class="mb-0"><?= $escape($row['name']) ?></dd></div>
                                    <?php if (isset($row['width'], $row['height'])): ?>
                                        <div><dt><?= $escape($copy['current_size']) ?></dt><dd class="mb-0"><?= (int) $row['width'] ?> × <?= (int) $row['height'] ?> px</dd></div>
                                    <?php endif; ?>
                                    <?php if (isset($row['target_width'], $row['target_height'])): ?>
                                        <div><dt><?= $escape($lang['resize_new_size']) ?></dt><dd class="mb-0"><?= (int) $row['target_width'] ?> × <?= (int) $row['target_height'] ?> px</dd></div>
                                    <?php endif; ?>
                                </dl>
                                <?php if ($canResize && $row['state'] === 'ready'): ?>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="image_list[<?= $id ?>]" value="1" id="image-resizer-select-<?= $id ?>"
                                            aria-labelledby="image-resizer-label-<?= $id ?> image-resizer-image-<?= $id ?>" data-fourcms-select-row<?= isset($selectedIds[$id]) ? ' checked' : '' ?>>
                                        <label class="form-check-label" id="image-resizer-label-<?= $id ?>" for="image-resizer-select-<?= $id ?>"><?= $escape($copy['select']) ?></label>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($canResize): ?>
                            <div class="card-footer d-flex flex-wrap align-items-center gap-2">
                                <button class="btn btn-primary" type="submit"><?= $escape($copy[$originals ? 'original_apply' : 'thumb_apply']) ?></button>
                                <?php fourcmsAdminMediaPending(); ?>
                            </div>
                        </form>
                        <script defer src="<?= $escape(ROOT_PATH . 'admin/fourcms-admin-comments.js') ?>"></script>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}
