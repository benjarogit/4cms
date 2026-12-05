<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsImageImportViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'scan' => 'Kategoriendateien prüfen',
            'intro' => 'Prüfe lokale Kategoriendateien und registriere die ausgewählten Bilder in der Galerie. Die Originaldateien bleiben an ihrem Speicherort.',
            'all' => 'Alle vorhandenen Kategorieordner',
            'subcategories' => 'Unterkategorien einbeziehen',
            'preview' => 'Geprüfte Dateien',
            'limited' => 'Die Vorschau zeigt höchstens 50 importierbare und 50 weitere Dateien. Die Zahlen beziehen sich auf die angezeigten Dateien.',
            'empty' => 'In den ausgewählten Ordnern wurden keine Dateien gefunden.',
            'select' => 'Für den Import auswählen',
            'title_error' => 'Gib einen Bildtitel mit 1 bis 255 Zeichen ein.',
            'instructions' => 'Wähle die Dateien aus, die du registrieren möchtest. Bei Bedarf kannst du ihre Bildtitel ändern.',
            'register' => 'Ausgewählte Bilder registrieren',
            'results' => 'Importergebnisse',
            'classic' => 'Klassische Importwerkzeuge öffnen',
            'classic_help' => 'Der klassische Import bietet IPTC- und Zusatzfelder. Originale lassen sich separat in der Originalwartung ersetzen.',
            'generate_thumbnails' => 'Fehlende Vorschaubilder erzeugen',
            'thumbnail_defaults' => 'Verwendet die Galerie-Einstellungen für Größe, Qualität und Anpassung.',
            'thumbnail_existing' => 'Vorschaubild vorhanden',
            'thumbnail_missing' => 'Vorschaubild fehlt',
            'thumbnail_unsupported' => 'Keine automatische Vorschau',
            'ready' => 'Importierbar',
            'registered' => 'Bereits registriert',
            'unsupported' => 'Nicht unterstützt',
            'unreadable' => 'Nicht lesbar',
        ],
        'spanish' => [
            'scan' => 'Revisar archivos de categorías',
            'intro' => 'Revisa los archivos locales de las categorías y registra las imágenes seleccionadas en la galería. Los archivos originales permanecen en su ubicación.',
            'all' => 'Todas las carpetas de categorías existentes',
            'subcategories' => 'Incluir subcategorías',
            'preview' => 'Archivos revisados',
            'limited' => 'La vista previa muestra hasta 50 archivos importables y otros 50 archivos. Los recuentos se refieren a los archivos que se muestran.',
            'empty' => 'No se encontraron archivos en las carpetas seleccionadas.',
            'select' => 'Seleccionar para importar',
            'title_error' => 'Introduce un título de entre 1 y 255 caracteres.',
            'instructions' => 'Selecciona los archivos que quieras registrar. Puedes cambiar sus títulos si lo necesitas.',
            'register' => 'Registrar las imágenes seleccionadas',
            'results' => 'Resultados de la importación',
            'classic' => 'Abrir herramientas de importación clásicas',
            'classic_help' => 'La importación clásica incluye IPTC y campos adicionales. Los archivos originales se reemplazan en una acción de mantenimiento separada.',
            'generate_thumbnails' => 'Crear miniaturas que falten',
            'thumbnail_defaults' => 'Usa el tamaño, la calidad y el modo de ajuste de la galería.',
            'thumbnail_existing' => 'Miniatura disponible',
            'thumbnail_missing' => 'Falta miniatura',
            'thumbnail_unsupported' => 'Sin miniatura automática',
            'ready' => 'Se puede importar',
            'registered' => 'Ya registrado',
            'unsupported' => 'No compatible',
            'unreadable' => 'No se puede leer',
        ],
        default => [
            'scan' => 'Check category files',
            'intro' => 'Check local category files and register the selected images in the gallery. The original files stay in place.',
            'all' => 'All existing category directories',
            'subcategories' => 'Include subcategories',
            'preview' => 'Checked files',
            'limited' => 'The preview shows up to 50 importable files and 50 other files. The counts apply to the files shown.',
            'empty' => 'No files were found in the selected directories.',
            'select' => 'Select for import',
            'title_error' => 'Enter an image title between 1 and 255 characters.',
            'instructions' => 'Select the files to register. You can change their image titles before submitting.',
            'register' => 'Register selected images',
            'results' => 'Import results',
            'classic' => 'Open classic import tools',
            'classic_help' => 'Classic import supports IPTC and additional fields. Original replacement is a separate maintenance action.',
            'generate_thumbnails' => 'Generate missing thumbnails',
            'thumbnail_defaults' => 'Uses the gallery size, quality and fit settings.',
            'thumbnail_existing' => 'Thumbnail available',
            'thumbnail_missing' => 'Thumbnail missing',
            'thumbnail_unsupported' => 'No automatic thumbnail',
            'ready' => 'Ready to import',
            'registered' => 'Already registered',
            'unsupported' => 'Unsupported',
            'unreadable' => 'Unreadable',
        ],
    };
}

function fourcmsImageImportRender(
    array $categories,
    int $category,
    array $rows = [],
    ?string $ticket = null,
    array $results = [],
    ?string $notice = null,
    bool $isError = false,
    bool $subcats = false,
    bool $limited = false,
    bool $generateThumbnails = true,
): never {
    global $lang, $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsImageImportViewCopy();
    $counts = array_count_values(array_column($rows, 'state'));
    $canRegister = $ticket !== null && ($counts['ready'] ?? 0) > 0;
    $hasNotice = $notice !== null && $notice !== '';
    $responseTarget = ' id="image-import-response" tabindex="-1"';
    $classicRoute = 'checkimages.php?' . http_build_query([
        'classic' => '1', 'cat_id' => $category > 0 ? $category : null, 'subcats' => $category > 0 && $subcats ? '1' : null,
    ], '', '&', PHP_QUERY_RFC3986);
    $statuses = [
        'ready' => 'bg-green-lt',
        'registered' => 'bg-secondary-lt',
        'unsupported' => 'bg-secondary-lt',
        'unreadable' => 'bg-warning-lt',
    ];
    show_admin_header('');
    ?>
    <div class="d-grid gap-3">
        <form class="card" method="get" action="<?= fourcmsImagesHref('checkimages.php#image-import-response') ?>" aria-labelledby="image-import-scan">
            <input type="hidden" name="action" value="checkimages">
            <?php if ($site_sess->mode === 'get'): ?>
                <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
            <?php endif; ?>
            <?php if (is_string($l) && $l !== ''): ?>
                <input type="hidden" name="l" value="<?= $escape($l) ?>">
            <?php endif; ?>
            <div class="card-header">
                <h2 class="card-title" id="image-import-scan"><?= $escape($copy['scan']) ?></h2>
            </div>
            <div class="card-body d-grid gap-3">
                <p class="mb-0"><?= $escape($copy['intro']) ?></p>
                <div class="row g-3">
                    <div class="col-md-8 col-lg-6">
                        <label class="form-label" for="image-import-category"><?= $escape($lang['field_category']) ?></label>
                        <select class="form-select" id="image-import-category" name="cat_id">
                            <?php foreach ([0 => $copy['all']] + $categories as $id => $label): ?>
                                <option value="<?= (int) $id ?>"<?= (int) $id === $category ? ' selected' : '' ?>><?= $escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" id="image-import-subcategories" name="subcats" value="1"<?= $subcats ? ' checked' : '' ?>>
                    <label class="form-check-label" for="image-import-subcategories"><?= $escape($copy['subcategories']) ?></label>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary" type="submit"><?= $escape($copy['scan']) ?></button>
            </div>
        </form>

        <?php if ($hasNotice): ?>
            <p class="alert <?= $isError ? 'alert-danger' : 'alert-info' ?> mb-0 text-break" role="<?= $isError ? 'alert' : 'status' ?>"<?= $responseTarget ?>><?= $escape($notice) ?></p>
        <?php endif; ?>

        <?php if ($results !== []): ?>
            <section class="card" aria-labelledby="image-import-results"<?= !$hasNotice ? $responseTarget : '' ?>>
                <div class="card-header">
                    <h2 class="card-title" id="image-import-results"><?= $escape($copy['results']) ?></h2>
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
            <section class="card" aria-labelledby="image-import-preview"<?= !$hasNotice && $results === [] ? $responseTarget : '' ?>>
                <div class="card-header">
                    <h2 class="card-title" id="image-import-preview"><?= $escape($copy['preview']) ?></h2>
                </div>
                <?php if ($rows === []): ?>
                    <p class="card-body mb-0"><?= $escape($copy['empty']) ?></p>
                <?php else: ?>
                    <div class="card-body d-grid gap-2">
                        <?php if ($limited): ?>
                            <p class="alert alert-info mb-0" id="image-import-preview-limit"><?= $escape($copy['limited']) ?></p>
                        <?php endif; ?>
                        <dl class="d-flex flex-wrap gap-3 mb-0">
                            <?php foreach (array_keys($statuses) as $state): ?>
                                <div><dt><?= $escape($copy[$state]) ?></dt><dd class="mb-0"><?= $counts[$state] ?? 0 ?></dd></div>
                            <?php endforeach; ?>
                        </dl>
                        <?php if ($canRegister): ?><p class="mb-0" id="image-import-instructions"><?= $escape($copy['instructions']) ?></p><?php endif; ?>
                    </div>
                    <?php if ($canRegister): ?>
                        <form method="post" action="<?= fourcmsImagesHref('checkimages.php?action=importfiles#image-import-response') ?>" aria-labelledby="image-import-preview" aria-describedby="image-import-instructions">
                            <?php fourcmsImagesToken(); ?>
                            <input type="hidden" name="import_ticket" value="<?= $escape($ticket) ?>">
                            <div class="form-check mx-3 my-3">
                                <input class="form-check-input" type="checkbox" name="generate_thumbnails" value="1"
                                    id="image-import-generate-thumbnails" aria-describedby="image-import-thumbnail-defaults"<?= $generateThumbnails ? ' checked' : '' ?>>
                                <label class="form-check-label" for="image-import-generate-thumbnails"><?= $escape($copy['generate_thumbnails']) ?></label>
                                <p class="form-hint mb-0" id="image-import-thumbnail-defaults"><?= $escape($copy['thumbnail_defaults']) ?></p>
                            </div>
                    <?php endif; ?>
                    <ul class="list-group list-group-flush" role="list">
                        <?php foreach ($rows as $index => $row): ?>
                            <?php
                            $id = (int) $index;
                            $state = $row['state'];
                            $categoryId = (int) $row['cat_id'];
                            $filename = $row['name'];
                            $categoryLabel = $categories[$categoryId] ?? 'ID ' . $categoryId;
                            ?>
                            <li class="list-group-item d-grid gap-2">
                                <div class="d-flex align-items-start flex-wrap gap-2">
                                    <h3 class="h4 mb-0 text-break" id="image-import-name-<?= $id ?>"><?= $escape($filename) ?></h3>
                                    <span class="badge <?= $statuses[$state] ?>"><?= $escape($copy[$state]) ?></span>
                                    <?php if ($state === 'ready'): ?>
                                        <span class="badge bg-secondary-lt"><?= $escape($copy[fourcmsImageImportThumbnailStatus($row)]) ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-secondary mb-0 text-break"><?= $escape($categoryLabel) ?></p>
                                <?php if ($canRegister && $state === 'ready'): ?>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="selected[]" value="<?= $id ?>"
                                            id="image-import-select-<?= $id ?>" aria-labelledby="image-import-label-<?= $id ?> image-import-name-<?= $id ?>"<?= !empty($row['selected']) ? ' checked' : '' ?>>
                                        <label class="form-check-label" id="image-import-label-<?= $id ?>" for="image-import-select-<?= $id ?>"><?= $escape($copy['select']) ?></label>
                                    </div>
                                    <div>
                                        <label class="form-label" for="image-import-title-<?= $id ?>" id="image-import-title-label-<?= $id ?>"><?= $escape($lang['field_image_name']) ?></label>
                                        <input class="form-control" type="text" name="title[<?= $id ?>]" id="image-import-title-<?= $id ?>"
                                            value="<?= $escape($row['title']) ?>" maxlength="255" aria-labelledby="image-import-title-label-<?= $id ?> image-import-name-<?= $id ?>"
                                            <?= !empty($row['title_error']) ? 'aria-invalid="true" aria-describedby="image-import-title-error-' . $id . '"' : '' ?>>
                                        <?php if (!empty($row['title_error'])): ?>
                                            <p class="form-hint text-danger mb-0" id="image-import-title-error-<?= $id ?>"><?= $escape($copy['title_error']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($row['credit'])): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="confirm_credit[<?= $id ?>]" value="1"
                                                id="image-import-credit-<?= $id ?>" aria-describedby="image-import-credit-text-<?= $id ?>"<?= !empty($row['confirm_credit']) ? ' checked' : '' ?>>
                                            <label class="form-check-label" for="image-import-credit-<?= $id ?>"><?= $escape(fourcmsImageCreditCopy()['confirm']) ?></label>
                                            <p class="form-hint mb-0 text-break" id="image-import-credit-text-<?= $id ?>"><?= $escape(fourcmsImageCreditText($row['credit'])) ?></p>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($canRegister): ?>
                            <div class="card-footer d-flex flex-wrap align-items-center gap-2">
                                <button class="btn btn-primary" type="submit"><?= $escape($copy['register']) ?></button>
                                <?php fourcmsAdminMediaPending(); ?>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <p class="mb-0">
            <a href="<?= fourcmsImagesHref($classicRoute) ?>"><?= $escape($copy['classic']) ?></a>
            <span class="d-block text-secondary"><?= $escape($copy['classic_help']) ?></span>
        </p>
    </div>
    <?php
    show_admin_footer();
    exit;
}
