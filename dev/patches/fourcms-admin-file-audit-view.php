<?php

if (!defined('IN_CP') || !isset($route, $rows)) {
    http_response_code(404);
    exit;
}

$copy = match (fourcmsAdminLabels()[0]) {
    'de' => [
        'title' => 'Dateien prüfen', 'scan' => 'Prüfumfang', 'all' => 'Alle Kategorien', 'branch' => 'Unterkategorien einbeziehen',
        'size' => 'Bilder pro Durchgang', 'first' => 'Ab Bild-ID', 'first_help' => '0 prüft ab dem ersten Bild.',
        'thumbs' => 'Vorschaubilder prüfen', 'remote' => 'Öffentliche Dateilinks prüfen (bis zu 10 Bilder pro Durchgang)',
        'auto' => 'Automatisch fortfahren', 'start' => 'Prüfung starten', 'again' => 'Neue Prüfung starten',
        'continue' => 'Nächsten Durchgang prüfen', 'pause' => 'Automatik anhalten',
        'report' => 'Ergebnis der Dateiprüfung', 'current' => 'Letzter Durchgang', 'at_time' => 'Der Bericht zeigt den Zustand zum Zeitpunkt der Prüfung.',
        'media' => 'Original', 'thumb' => 'Vorschau', 'available' => 'Vorhanden', 'missing' => 'Fehlt',
        'unassigned' => 'Keine Vorschau hinterlegt', 'unchecked' => 'Nicht geprüft', 'unreachable' => 'Verfügbarkeit unklar',
        'changed' => 'Seit der Prüfung geändert', 'changed_selection' => 'Die Auswahl enthält geänderte Einträge oder keine aktuell fehlenden lokalen Dateien.',
        'checked' => 'Geprüfte Bilder: %d.', 'issues' => 'Auffällige Bilder: %d.',
        'limited' => 'Der Bericht zeigt die ersten %d Auffälligkeiten. Starte ab Bild #%d, um die weiteren Ergebnisse zu prüfen.',
        'empty' => 'Die Prüfung hat keine Auffälligkeiten gefunden.', 'empty_batch' => 'In diesem Durchgang waren keine Bilder vorhanden.',
        'gone' => 'Die Datensätze auf dieser Berichtsseite sind inzwischen nicht mehr vorhanden.',
        'edit' => 'Bild bearbeiten', 'gallery' => 'In Galerie öffnen', 'remove' => 'Löschauswahl prüfen',
        'previous' => 'Vorherige Ergebnisse', 'next' => 'Weitere Ergebnisse',
        'stale_report' => 'Dieser Prüfbericht ist nicht mehr verfügbar.',
        'open_current' => 'Aktuelle Dateiprüfung öffnen',
        'return_missing' => 'Das Bild ist auf dieser Berichtsseite nicht mehr verfügbar.',
        'session' => 'Lade die Seite neu, um die Sitzung zu bestätigen.', 'review' => 'Öffne die Aktion über das Formular.',
        'select' => 'Wähle die zu prüfenden Datensätze im aktuellen Bericht aus.', 'stale' => 'Dieser Durchgang ist veraltet. Verwende den aktuellen Bericht.',
        'invalid' => 'Prüfe die Kategorie und die Anzahl. Pro Durchgang sind 1 bis 100 Bilder möglich.',
        'unavailable' => 'Die Dateiprüfung ist gerade nicht verfügbar. Versuche es erneut.',
    ],
    'es' => [
        'title' => 'Comprobar archivos', 'scan' => 'Alcance de la comprobación', 'all' => 'Todas las categorías', 'branch' => 'Incluir subcategorías',
        'size' => 'Imágenes por lote', 'first' => 'Desde el ID de imagen', 'first_help' => '0 comprueba desde la primera imagen.',
        'thumbs' => 'Comprobar miniaturas', 'remote' => 'Comprobar enlaces públicos (hasta 10 imágenes por lote)',
        'auto' => 'Continuar automáticamente', 'start' => 'Iniciar comprobación', 'again' => 'Iniciar otra comprobación',
        'continue' => 'Comprobar el siguiente lote', 'pause' => 'Detener avance automático',
        'report' => 'Resultado de la comprobación', 'current' => 'Último lote', 'at_time' => 'El informe muestra el estado en el momento de la comprobación.',
        'media' => 'Original', 'thumb' => 'Miniatura', 'available' => 'Disponible', 'missing' => 'Falta',
        'unassigned' => 'Sin miniatura asignada', 'unchecked' => 'Sin comprobar', 'unreachable' => 'Disponibilidad sin confirmar',
        'changed' => 'Cambió después de la comprobación', 'changed_selection' => 'La selección contiene entradas modificadas o carece de archivos locales que falten.',
        'checked' => 'Imágenes comprobadas: %d.', 'issues' => 'Imágenes con incidencias: %d.',
        'limited' => 'El informe muestra las primeras %d incidencias. Empieza desde la imagen n.º %d para comprobar las demás.',
        'empty' => 'No se encontraron incidencias.', 'empty_batch' => 'Este lote no contenía imágenes.',
        'gone' => 'Los registros de esta página ya no están disponibles.',
        'edit' => 'Editar imagen', 'gallery' => 'Abrir en la galería', 'remove' => 'Revisar la selección para eliminar',
        'previous' => 'Resultados anteriores', 'next' => 'Más resultados',
        'stale_report' => 'Este informe ya no está disponible.',
        'open_current' => 'Abrir la comprobación actual',
        'return_missing' => 'La imagen ya no está disponible en esta página del informe.',
        'session' => 'Recarga la página para confirmar la sesión.', 'review' => 'Inicia la acción desde el formulario.',
        'select' => 'Selecciona las entradas del informe actual.', 'stale' => 'Este lote ya no está vigente. Usa el informe actual.',
        'invalid' => 'Comprueba la categoría y la cantidad. Se permiten entre 1 y 100 imágenes por lote.',
        'unavailable' => 'La comprobación no está disponible en este momento. Inténtalo de nuevo.',
    ],
    default => [
        'title' => 'Check files', 'scan' => 'Check scope', 'all' => 'All categories', 'branch' => 'Include subcategories',
        'size' => 'Images per batch', 'first' => 'Start at image ID', 'first_help' => '0 starts at the first image.',
        'thumbs' => 'Check thumbnails', 'remote' => 'Check public file links (up to 10 images per batch)',
        'auto' => 'Continue automatically', 'start' => 'Start check', 'again' => 'Start another check',
        'continue' => 'Check the next batch', 'pause' => 'Pause automatic checks',
        'report' => 'File check results', 'current' => 'Last batch', 'at_time' => 'The report reflects the files at the time of the check.',
        'media' => 'Original', 'thumb' => 'Thumbnail', 'available' => 'Available', 'missing' => 'Missing',
        'unassigned' => 'No thumbnail assigned', 'unchecked' => 'Not checked', 'unreachable' => 'Availability unconfirmed',
        'changed' => 'Changed since the check', 'changed_selection' => 'The selection contains changed records or has no local files currently missing.',
        'checked' => 'Images checked: %d.', 'issues' => 'Images with findings: %d.',
        'limited' => 'The report shows the first %d findings. Start at image #%d to review the remaining results.',
        'empty' => 'The check found no issues.', 'empty_batch' => 'This batch did not contain any images.',
        'gone' => 'The records on this report page are no longer available.',
        'edit' => 'Edit image', 'gallery' => 'Open in gallery', 'remove' => 'Review selected records for removal',
        'previous' => 'Previous results', 'next' => 'More results',
        'stale_report' => 'This file check report is no longer available.',
        'open_current' => 'Open the current file check',
        'return_missing' => 'The image is no longer available on this report page.',
        'session' => 'Reload the page to confirm the session.', 'review' => 'Start this action from the form.',
        'select' => 'Select records from the current report.', 'stale' => 'This batch is out of date. Use the current report.',
        'invalid' => 'Check the category and batch size. A batch can contain 1 to 100 images.',
        'unavailable' => 'The file check is unavailable right now. Try again.',
    ],
};

function fourcmsFileAuditToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

$escape = 'fourcmsAdminEscape';
$done = $job['done'] ?? false;
$auto = $error === null && $action !== 'intro' && $job !== null && !$done && $job['auto'];
$header = $auto ? '<script defer src="' . $escape(ROOT_PATH . 'admin/fourcms-admin-search-index.js') . '"></script>' : '';
$source = $rows !== [] && $method !== 'HEAD'
    ? fourcmsImagesRememberSource(fourcmsFileAuditReportRoute($route, $job, $page)) : null;
$auditLink = static fn (int $number): string => $escape($site_sess->url(
    ROOT_PATH . 'admin/' . fourcmsFileAuditReportRoute($route, $job, $number) . '#audit-results', '&',
));
$returnFound = $returnImage !== null && in_array($returnImage, array_map('intval', array_column($rows, 'image_id')), true);
show_admin_header($header, ['title' => $copy['title']]);
?>
<?php if ($error === 'stale_report'): ?>
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2"
        id="<?= isset($_GET['return_image']) ? 'audit-return' : 'audit-results' ?>" tabindex="-1">
        <p class="mb-0" role="status"><?= $escape($copy['stale_report']) ?></p>
        <a class="btn btn-sm" href="<?= $escape($url) ?>"><?= $escape($copy['open_current']) ?></a>
    </div>
<?php elseif ($error !== null): ?>
    <p class="alert alert-warning" role="alert"><?= $escape($copy[$error]) ?></p>
<?php endif; ?>
<?php if ($error !== 'stale_report' && ($job === null || $action === 'intro' || in_array($error, ['invalid', 'unavailable'], true))): ?>
    <form class="card mb-3" method="post" action="<?= $escape($url) ?>">
        <?php fourcmsFileAuditToken(); ?>
        <input type="hidden" name="action" value="checkimages">
        <div class="card-header">
            <h2 class="card-title"><?= $escape($copy['scan']) ?></h2>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <label class="form-label" for="audit-category"><?= $escape($lang['field_category']) ?></label>
                    <select class="form-select" id="audit-category" name="cat">
                        <option value="0"><?= $escape($copy['all']) ?></option>
                        <?php foreach ($categories as $id => $name): ?>
                            <option value="<?= (int) $id ?>"<?= $id === $values['category'] ? ' selected' : '' ?>><?= $escape($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label" for="audit-size"><?= $escape($copy['size']) ?></label>
                    <input class="form-control" type="number" id="audit-size" name="imchksize" min="1" max="100" value="<?= $values['size'] ?? '' ?>" required>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label" for="audit-start"><?= $escape($copy['first']) ?></label>
                    <input class="form-control" type="number" id="audit-start" name="start" min="0" max="4294967295"
                        value="<?= $values['start'] ?? '' ?>" aria-describedby="audit-start-help" required>
                    <div class="form-hint" id="audit-start-help"><?= $escape($copy['first_help']) ?></div>
                </div>
                <div class="col-12">
                    <?php foreach (['branch' => 'subcat', 'thumbs' => 'thumbs', 'remote' => 'remote', 'auto' => 'autoredirect'] as $key => $field): ?>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="<?= $field ?>" value="1"<?= $values[$key] ? ' checked' : '' ?>>
                            <span class="form-check-label"><?= $escape($copy[$key]) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary"><?= $escape($copy['start']) ?></button>
        </div>
    </form>
<?php endif; ?>
<?php if ($job !== null && $action !== 'intro'): ?>
    <section class="card" aria-labelledby="audit-results">
        <div class="card-header">
            <h2 class="card-title" id="audit-results" tabindex="-1"><?= $escape($copy[$done ? 'report' : 'current']) ?></h2>
        </div>
        <div class="card-body">
            <p class="fw-semibold mb-1" role="status"><?= $escape(sprintf($copy['checked'], $job['count'])) ?> <?= $escape(sprintf($copy['issues'], $job['findings'])) ?></p>
            <p class="text-secondary mb-0"><?= $escape($copy['at_time']) ?></p>
            <?php if ($returnImage !== null && !$returnFound): ?>
                <p class="alert alert-info mt-2 mb-0" id="audit-return" tabindex="-1" role="status"><?= $escape($copy['return_missing']) ?></p>
            <?php endif; ?>
            <?php if ($done && $job['findings'] > count($issues)): ?>
                <p class="alert alert-warning mt-2 mb-0"><?= $escape(sprintf($copy['limited'], count($issues), array_key_last($issues) + 1)) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($canReview): ?>
            <form method="post" action="<?= $auditLink($page) ?>">
                <?php fourcmsFileAuditToken(); ?>
                <input type="hidden" name="action" value="removeimage">
                <input type="hidden" name="report" value="<?= $escape($job['cursor']) ?>">
        <?php endif; ?>
        <?php if ($rows === []): ?>
            <div class="card-footer text-secondary"><?= $escape($copy[$done ? ($issues === [] ? 'empty' : 'gone') : 'empty_batch']) ?></div>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($rows as $row): ?>
                    <?php $id = (int) $row['image_id']; ?>
                    <li class="list-group-item"<?= $returnFound && $id === $returnImage ? ' id="audit-return" tabindex="-1"' : '' ?>>
                        <?php if ($done && $row['reviewable']): ?>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="images[]" value="<?= $id ?>">
                                <span class="form-check-label fw-semibold text-break"><?= $escape($row['image_name']) ?> · #<?= $id ?></span>
                            </label>
                        <?php else: ?>
                            <h3 class="h4 text-break"><?= $escape($row['image_name']) ?> · #<?= $id ?></h3>
                        <?php endif; ?>
                        <p class="text-secondary mb-2 text-break">
                            <?= $escape($categories[$row['cat_id']] ?? ('#' . (int) $row['cat_id'])) ?>
                            <?php if (!empty($row[$user_table_fields['user_name']])): ?>
                                · <?= $escape($row[$user_table_fields['user_name']]) ?>
                            <?php endif; ?>
                            <?php if (!empty($row['image_date'])): ?>
                                · <?= $escape(format_date($config['date_format'], $row['image_date'])) ?>
                            <?php endif; ?>
                        </p>
                        <dl class="row g-2 mb-2">
                            <?php foreach (['media' => 'image_media_file', 'thumb' => 'image_thumb_file'] as $type => $field): ?>
                                <?php
                                $status = $row[$type . '_state'];
                                if ($status === null) {
                                    continue;
                                }
                                $file = $row[$field];
                                $name = str_contains($file, '://') ? basename(parse_url($file, PHP_URL_PATH) ?: '') : basename($file);
                                $color = match ($status) { 'available' => 'bg-green-lt', 'missing' => 'bg-red-lt', default => 'bg-secondary-lt' };
                                ?>
                                <div class="col-12 col-sm-6">
                                    <dt class="text-secondary"><?= $escape($copy[$type]) ?></dt>
                                    <dd class="mb-0 d-flex flex-wrap gap-2 align-items-baseline">
                                        <span class="badge <?= $color ?>" data-file-state="<?= $status ?>"><?= $escape($copy[$status]) ?></span>
                                        <span class="text-break"><?= $escape($name) ?></span>
                                    </dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm" href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/' . fourcmsImagesActionRoute('editimage', $source, $id), '&')) ?>"><?= $escape($copy['edit']) ?></a>
                            <a class="btn btn-sm" href="<?= $escape($site_sess->url(ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $id, '&')) ?>"><?= $escape($copy['gallery']) ?></a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($canReview): ?>
                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-outline-danger" type="submit"><?= $escape($copy['remove']) ?></button>
                </div>
            </form>
        <?php elseif (!$done): ?>
            <form class="card-footer d-flex flex-wrap gap-2 justify-content-end" method="post" action="<?= $escape($url) ?>"<?= $auto ? ' data-auto-continue' : '' ?>>
                <?php fourcmsFileAuditToken(); ?>
                <input type="hidden" name="action" value="checkimages">
                <input type="hidden" name="cursor" value="<?= $escape($job['cursor']) ?>">
                <?php if ($job['auto']): ?>
                    <button class="btn" type="submit" name="pause_auto" value="1"><?= $escape($copy['pause']) ?></button>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit"><?= $escape($copy['continue']) ?></button>
            </form>
        <?php endif; ?>
    </section>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php if ($done && $page > 1): ?><a class="btn" rel="prev" href="<?= $auditLink($page - 1) ?>"><?= $escape($copy['previous']) ?></a><?php endif; ?>
        <?php if ($done && $page < $lastPage): ?><a class="btn" rel="next" href="<?= $auditLink($page + 1) ?>"><?= $escape($copy['next']) ?></a><?php endif; ?>
        <a class="btn" href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/' . $route . '?action=intro', '&')) ?>"><?= $escape($copy['again']) ?></a>
    </div>
<?php endif; ?>
<?php
show_admin_footer();
