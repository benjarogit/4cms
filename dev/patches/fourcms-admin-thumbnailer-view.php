<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsThumbnailViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'intro' => 'Vorschaubilder werden aus lokalen Bilddateien erzeugt. Vorhandene Vorschaubilder bleiben erhalten. Externe Dateien werden nicht abgerufen.',
            'all' => 'Alle Kategorien',
            'find' => 'Bilder prüfen',
            'scan_scope' => 'Prüfumfang',
            'limit' => 'Prüflimit je Gruppe',
            'limited' => 'Das Limit von %d gilt jeweils für geeignete und für übrige Bilder. Die Zahlen beziehen sich auf die angezeigten Bilder.',
            'review' => 'Geprüfte Bilder',
            'select' => 'Vorschaubild für dieses Bild erstellen',
            'select_all' => 'Alle verfügbaren Bilder auswählen',
            'dimension' => 'Größe in Pixeln',
            'dimension_help' => 'Bei proportionaler Größe gilt der Wert für die längste Seite. Bei fester Breite oder Höhe gilt er für die gewählte Seite.',
            'quality_help' => 'Wert zwischen 0 und 100.',
            'dimension_error' => 'Gib eine ganze Zahl zwischen 1 und 8192 ein.',
            'quality_error' => 'Gib eine ganze Zahl zwischen 0 und 100 ein.',
            'resize_error' => 'Wähle eine Größenanpassung aus.',
            'file' => 'Datei',
            'results' => 'Ergebnisse',
            'ready' => 'Vorschaubild fehlt',
            'existing' => 'Vorschaubild vorhanden',
            'reference' => 'Dateiverweis',
            'unavailable' => 'Quelle fehlt oder ist nicht lesbar',
            'counts' => 'Angezeigte Bilder nach Status',
            'invalid_image' => 'Ungültige oder nicht unterstützte Bilddatei',
            'oversize' => 'Größenlimit überschritten',
            'unsafe_thumbnail' => 'Vorschaupfad kann nicht sicher verwendet werden',
            'create_standard' => 'Mit Galerie-Standards erzeugen',
            'standard_summary' => '%d px · %s · Qualität %d',
            'custom_settings' => 'Abweichende Einstellungen',
            'create_custom' => 'Mit diesen Einstellungen erzeugen',
        ],
        'spanish' => [
            'intro' => 'Las miniaturas se crean a partir de archivos de imagen locales. Las miniaturas existentes se conservan. No se accede a archivos externos.',
            'all' => 'Todas las categorías',
            'find' => 'Revisar imágenes',
            'scan_scope' => 'Alcance de la revisión',
            'limit' => 'Límite de revisión por grupo',
            'limited' => 'El límite de %d se aplica por separado a las imágenes aptas y a las demás. Los recuentos se refieren a las imágenes mostradas.',
            'review' => 'Imágenes revisadas',
            'select' => 'Crear una miniatura para esta imagen',
            'select_all' => 'Seleccionar todas las imágenes disponibles',
            'dimension' => 'Tamaño en píxeles',
            'dimension_help' => 'Con el cambio de tamaño proporcional, el valor se aplica al lado más largo. Con ancho o alto fijo, se aplica al lado elegido.',
            'quality_help' => 'Valor entre 0 y 100.',
            'dimension_error' => 'Introduce un número entero entre 1 y 8192.',
            'quality_error' => 'Introduce un número entero entre 0 y 100.',
            'resize_error' => 'Selecciona un modo de cambio de tamaño.',
            'file' => 'Archivo',
            'results' => 'Resultados',
            'ready' => 'Falta la miniatura',
            'existing' => 'Ya tiene miniatura',
            'reference' => 'Referencia a un archivo',
            'unavailable' => 'Origen ausente o ilegible',
            'counts' => 'Imágenes mostradas por estado',
            'invalid_image' => 'Imagen no válida o no compatible',
            'oversize' => 'Supera el límite de tamaño',
            'unsafe_thumbnail' => 'La ruta de la miniatura no se puede usar de forma segura',
            'create_standard' => 'Crear con los ajustes de la galería',
            'standard_summary' => '%d px · %s · calidad %d',
            'custom_settings' => 'Ajustes personalizados',
            'create_custom' => 'Crear con estos ajustes',
        ],
        default => [
            'intro' => 'Thumbnails are created from local image files. Existing thumbnails are kept. Remote files are never fetched.',
            'all' => 'All categories',
            'find' => 'Check images',
            'scan_scope' => 'Review scope',
            'limit' => 'Review limit per group',
            'limited' => 'A limit of %d applies separately to eligible images and other images. The counts apply to the images shown.',
            'review' => 'Checked images',
            'select' => 'Create a thumbnail for this image',
            'select_all' => 'Select all eligible images',
            'dimension' => 'Size in pixels',
            'dimension_help' => 'With proportional resizing, the value applies to the longest side. With a fixed width or height, it applies to the chosen side.',
            'quality_help' => 'Value from 0 to 100.',
            'dimension_error' => 'Enter a whole number from 1 to 8192.',
            'quality_error' => 'Enter a whole number from 0 to 100.',
            'resize_error' => 'Choose a resize mode.',
            'file' => 'File',
            'results' => 'Results',
            'ready' => 'Missing thumbnail',
            'existing' => 'Thumbnail exists',
            'reference' => 'File reference',
            'unavailable' => 'Source missing or unreadable',
            'counts' => 'Displayed images by status',
            'invalid_image' => 'Invalid or unsupported image file',
            'oversize' => 'Size limit exceeded',
            'unsafe_thumbnail' => 'Thumbnail path cannot be used safely',
            'create_standard' => 'Create using gallery defaults',
            'standard_summary' => '%d px · %s · quality %d',
            'custom_settings' => 'Custom settings',
            'create_custom' => 'Create with these settings',
        ],
    };
}

function fourcmsThumbnailRender(
    array $categories,
    int $category,
    int $limit,
    array $options,
    array $rows = [],
    ?string $ticket = null,
    array $results = [],
    ?string $notice = null,
    bool $isError = false,
    array $selected = [],
    array $invalidOptions = [],
    bool $limited = false,
    ?array $standards = null,
    bool $custom = false,
): never {
    global $lang, $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsThumbnailViewCopy();
    $standards ??= $options;
    $counts = array_count_values(array_column($rows, 'state'));
    $canCreate = $ticket !== null && ($counts['ready'] ?? 0) > 0;
    $hasNotice = $notice !== null && $notice !== '';
    $responseTarget = ' id="thumbnail-response" tabindex="-1"';
    $statuses = [
        'ready' => 'bg-green-lt',
        'existing' => 'bg-secondary-lt',
        'reference' => 'bg-secondary-lt',
        'unavailable' => 'bg-warning-lt',
        'invalid_image' => 'bg-warning-lt',
        'oversize' => 'bg-warning-lt',
        'unsafe_thumbnail' => 'bg-warning-lt',
    ];
    $resizeTypes = [
        1 => $lang['resize_proportionally'],
        2 => $lang['resize_fixed_width'],
        3 => $lang['resize_fixed_height'],
    ];
    $standardSummary = sprintf($copy['standard_summary'], $standards['dimension'],
        $resizeTypes[$standards['resize_type']] ?? $resizeTypes[1], $standards['quality']);
    $qualityLabel = explode('<br', $lang['convert_thumbnail_quality'], 2)[0];
    show_admin_header('');
    ?>
    <div class="d-grid gap-3">
        <form class="card" method="get" action="<?= fourcmsImagesHref('thumbnailer.php#thumbnail-response') ?>" aria-labelledby="thumbnail-scan">
            <input type="hidden" name="action" value="checkthumbnails">
            <?php if ($site_sess->mode === 'get'): ?>
                <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
            <?php endif; ?>
            <?php if (is_string($l) && $l !== ''): ?>
                <input type="hidden" name="l" value="<?= $escape($l) ?>">
            <?php endif; ?>
            <div class="card-header">
                <h2 class="card-title" id="thumbnail-scan"><?= $escape($copy['scan_scope']) ?></h2>
            </div>
            <div class="card-body d-grid gap-3">
                <p class="mb-0"><?= $escape($copy['intro']) ?></p>
                <div class="row g-3">
                    <div class="col-sm-8 col-lg-5">
                        <label class="form-label" for="thumbnail-category"><?= $escape($lang['field_category']) ?></label>
                        <select class="form-select" id="thumbnail-category" name="cat_id">
                            <?php foreach ([0 => $copy['all']] + $categories as $id => $label): ?>
                                <option value="<?= (int) $id ?>"<?= (int) $id === $category ? ' selected' : '' ?>><?= $escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-4 col-lg-3">
                        <label class="form-label" for="thumbnail-limit"><?= $escape($copy['limit']) ?></label>
                        <input class="form-control" type="number" id="thumbnail-limit" name="num_newimages" min="1" max="50" value="<?= $limit ?>" required>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary" type="submit"><?= $escape($copy['find']) ?></button>
            </div>
        </form>

        <?php if ($hasNotice): ?>
            <p class="alert <?= $isError ? 'alert-danger' : 'alert-info' ?> mb-0 text-break" role="<?= $isError ? 'alert' : 'status' ?>"<?= $responseTarget ?>><?= $escape($notice) ?></p>
        <?php endif; ?>

        <?php if ($results !== []): ?>
            <section class="card" aria-labelledby="thumbnail-results"<?= !$hasNotice ? $responseTarget : '' ?>>
                <div class="card-header">
                    <h2 class="card-title" id="thumbnail-results"><?= $escape($copy['results']) ?></h2>
                </div>
                <ul class="list-group list-group-flush" role="list">
                    <?php foreach ($results as $result): ?>
                        <li class="list-group-item d-flex gap-2 flex-wrap align-items-center">
                            <strong class="text-break"><?= $escape($result['name']) ?></strong>
                            <span class="text-break"><?= $escape($result['message']) ?></span>
                            <?php if ($result['id'] !== null): ?>
                                <a class="btn btn-sm ms-lg-auto" href="<?= fourcmsImagesHref('images.php?action=editimage&image_id=' . (int) $result['id']) ?>"
                                    aria-label="<?= $escape($lang['edit'] . ' · ' . $result['name']) ?>"><?= $escape($lang['edit']) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php if ($rows !== [] || $ticket !== null): ?>
            <section class="card" aria-labelledby="thumbnail-review"<?= !$hasNotice && $results === [] ? $responseTarget : '' ?>>
                <div class="card-header">
                    <h2 class="card-title" id="thumbnail-review"><?= $escape($copy['review']) ?></h2>
                </div>
                <?php if ($rows === []): ?>
                    <p class="card-body mb-0"><?= $escape($lang['no_search_results']) ?></p>
                <?php else: ?>
                    <div class="card-body d-grid gap-2">
                        <?php if ($limited): ?>
                            <p class="alert alert-info mb-0" id="thumbnail-preview-limit"><?= $escape(sprintf($copy['limited'], $limit)) ?></p>
                        <?php endif; ?>
                        <p class="text-secondary mb-0"><?= $escape($copy['counts']) ?></p>
                        <dl class="d-flex flex-wrap gap-3 mb-0">
                            <?php foreach (array_keys($statuses) as $state): ?>
                                <?php if (!isset($counts[$state]) && $state !== 'ready') { continue; } ?>
                                <div><dt><?= $escape($copy[$state]) ?></dt><dd class="mb-0"><?= $counts[$state] ?? 0 ?></dd></div>
                            <?php endforeach; ?>
                        </dl>
                    </div>
                    <?php if ($canCreate): ?>
                        <form method="post" action="<?= fourcmsImagesHref('thumbnailer.php?action=createthumbnails#thumbnail-response') ?>" aria-labelledby="thumbnail-review" data-fourcms-bulk>
                            <?php fourcmsImagesToken(); ?>
                            <input type="hidden" name="thumbnail_ticket" value="<?= $escape($ticket) ?>">
                            <label class="form-check mx-3 my-3" hidden>
                                <input class="form-check-input" type="checkbox" data-fourcms-select-all>
                                <span class="form-check-label"><?= $escape($copy['select_all']) ?></span>
                            </label>
                    <?php endif; ?>
                    <ul class="list-group list-group-flush" role="list">
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $id = (int) $row['image_id'];
                            $state = $row['state'];
                            $categoryId = (int) $row['cat_id'];
                            $categoryLabel = $categories[$categoryId] ?? ($categoryId > 0 ? 'ID ' . $categoryId : $lang['no_category']);
                            ?>
                            <li class="list-group-item d-grid gap-2">
                                <div class="d-flex align-items-start flex-wrap gap-2">
                                    <h3 class="h4 mb-0 text-break" id="thumbnail-image-<?= $id ?>"><?= $escape($row['image_name']) ?></h3>
                                    <span class="badge <?= $statuses[$state] ?>"><?= $escape($copy[$state]) ?></span>
                                </div>
                                <dl class="d-flex flex-wrap gap-3 text-break mb-0">
                                    <div><dt><?= $escape($lang['field_category']) ?></dt><dd class="mb-0"><?= $escape($categoryLabel) ?></dd></div>
                                    <div><dt><?= $escape($copy['file']) ?></dt><dd class="mb-0"><?= $escape($row['image_media_file']) ?></dd></div>
                                </dl>
                                <?php if ($canCreate && $state === 'ready'): ?>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="image_list[<?= $id ?>]" value="1" id="thumbnail-select-<?= $id ?>"
                                            aria-labelledby="thumbnail-label-<?= $id ?> thumbnail-image-<?= $id ?>" data-fourcms-select-row<?= isset($selected[$id]) ? ' checked' : '' ?>>
                                        <label class="form-check-label" id="thumbnail-label-<?= $id ?>" for="thumbnail-select-<?= $id ?>"><?= $escape($copy['select']) ?></label>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($canCreate): ?>
                            <div class="card-footer d-grid gap-3">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <button class="btn btn-primary" type="submit" name="thumbnail_mode" value="standard"
                                        formnovalidate aria-describedby="thumbnail-gallery-defaults"><?= $escape($copy['create_standard']) ?></button>
                                    <span class="text-secondary" id="thumbnail-gallery-defaults"><?= $escape($standardSummary) ?></span>
                                </div>
                                <details class="border-top pt-3" id="thumbnail-custom-settings"<?= $custom ? ' open' : '' ?>>
                                    <summary class="fw-semibold"><?= $escape($copy['custom_settings']) ?></summary>
                                    <div class="d-grid gap-3 pt-3">
                                        <fieldset class="m-0">
                                            <legend class="h3"><?= $escape($lang['convert_options']) ?></legend>
                                            <div class="row g-3 mb-3">
                                                <div class="col-sm-6 col-lg-4">
                                                    <label class="form-label" for="thumbnail-dimension"><?= $escape($copy['dimension']) ?></label>
                                                    <input class="form-control" type="number" name="dimension" id="thumbnail-dimension" min="1" max="8192"
                                                        value="<?= $escape((string) $options['dimension']) ?>" aria-describedby="thumbnail-dimension-<?= isset($invalidOptions['dimension']) ? 'error' : 'help' ?>" required<?= isset($invalidOptions['dimension']) ? ' aria-invalid="true"' : '' ?>>
                                                    <?php if (isset($invalidOptions['dimension'])): ?>
                                                        <p class="form-hint text-danger mb-0" id="thumbnail-dimension-error"><?= $escape($copy['dimension_error']) ?></p>
                                                    <?php else: ?>
                                                        <p class="form-hint mb-0" id="thumbnail-dimension-help"><?= $escape($copy['dimension_help']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-sm-6 col-lg-4">
                                                    <label class="form-label" for="thumbnail-quality"><?= $escape($qualityLabel) ?></label>
                                                    <input class="form-control" type="number" name="quality" id="thumbnail-quality" min="0" max="100"
                                                        value="<?= $escape((string) $options['quality']) ?>" aria-describedby="thumbnail-quality-<?= isset($invalidOptions['quality']) ? 'error' : 'help' ?>" required<?= isset($invalidOptions['quality']) ? ' aria-invalid="true"' : '' ?>>
                                                    <?php if (isset($invalidOptions['quality'])): ?>
                                                        <p class="form-hint text-danger mb-0" id="thumbnail-quality-error"><?= $escape($copy['quality_error']) ?></p>
                                                    <?php else: ?>
                                                        <p class="form-hint mb-0" id="thumbnail-quality-help"><?= $escape($copy['quality_help']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <fieldset>
                                                <legend class="h4"><?= $escape($lang['resize_proportions_desc']) ?></legend>
                                                <?php if (isset($invalidOptions['resize_type'])): ?>
                                                    <p class="form-hint text-danger mb-1" id="thumbnail-resize-error"><?= $escape($copy['resize_error']) ?></p>
                                                <?php endif; ?>
                                                <?php foreach ($resizeTypes as $type => $label): ?>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="radio" name="resize_type" id="thumbnail-resize-<?= $type ?>" value="<?= $type ?>"
                                                            <?= (int) $options['resize_type'] === $type ? 'checked' : '' ?><?= $type === 1 ? ' required' : '' ?>
                                                            <?= isset($invalidOptions['resize_type']) ? 'aria-invalid="true" aria-describedby="thumbnail-resize-error"' : '' ?>>
                                                        <label class="form-check-label" for="thumbnail-resize-<?= $type ?>"><?= $escape($label) ?></label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </fieldset>
                                        </fieldset>
                                        <div>
                                            <button class="btn btn-outline-primary" type="submit" name="thumbnail_mode"
                                                value="custom"><?= $escape($copy['create_custom']) ?></button>
                                        </div>
                                    </div>
                                </details>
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
