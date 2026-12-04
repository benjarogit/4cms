<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsStatsViewLabels(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'scope' => 'Geltungsbereich', 'choose' => 'Bereich auswählen', 'all' => 'Alle Kategorien',
            'scope_hint' => 'Bei einer einzelnen Kategorie bleiben Unterkategorien unverändert. Inaktive Bilder zählen mit. Ausstehende Uploads und die Abstimmungshistorie bleiben unverändert.',
            'categories' => 'Kategorien', 'images' => 'Bilder', 'fields' => 'Neue Werte',
            'instructions' => 'Der eingetragene Wert gilt für jeden passenden Eintrag. Eine 0 setzt den Wert zurück. Leere Felder bleiben unverändert.',
            'cat_hits' => 'Kategorieaufrufe', 'image_hits' => 'Bildaufrufe', 'image_downloads' => 'Downloads',
            'image_rating' => 'Bewertung', 'image_votes' => 'Stimmen',
            'range' => 'Ganze Zahl von 0 bis 4294967295.', 'rating' => '0 bis %d mit bis zu zwei Nachkommastellen.',
            'preview' => 'Änderungen ansehen', 'review' => 'Änderungen prüfen', 'expiry' => 'Die Vorschau gilt 15 Minuten. Ändert sich ein ausgewählter Zähler, ist eine neue Vorschau nötig.', 'edit' => 'Auswahl bearbeiten',
            'new' => 'Neuer Wert', 'changed' => 'Betroffene Einträge', 'apply' => 'Änderungen übernehmen',
            'backup' => 'Die bisherigen Werte werden überschrieben. Für eine Wiederherstellung brauchst du eine Datenbanksicherung.',
            'check' => 'Ich habe die Datenbank gesichert und den Umfang geprüft.',
            'invalid' => 'Prüfe die Eingabe.', 'empty' => 'Gib mindestens einen neuen Wert ein.',
            'missing' => 'Wähle eine verfügbare Kategorie oder alle Kategorien.',
            'csrf' => 'Die Sitzung konnte nicht bestätigt werden. Öffne das Formular erneut.',
            'method' => 'Verwende das Formular für diese Aktion.',
            'stale' => 'Die Vorschau ist nicht mehr aktuell. Prüfe die Auswahl erneut.',
            'failed' => 'Die Änderung konnte nicht abgeschlossen werden.',
            'uncertain' => 'Das Ergebnis ist unklar. Prüfe die Datenbank und die Sicherung vor einem weiteren Versuch.',
            'saved' => 'Statistik aktualisiert.', 'unchanged' => 'Für diese Auswahl sind keine Änderungen nötig.',
            'confirm' => 'Bestätige die Sicherung und den Umfang.',
        ],
        'es' => [
            'scope' => 'Alcance', 'choose' => 'Seleccionar alcance', 'all' => 'Todas las categorías',
            'scope_hint' => 'Al elegir una categoría se excluyen sus subcategorías. Se incluyen las imágenes inactivas. Las subidas pendientes y el historial de votos se conservan.',
            'categories' => 'Categorías', 'images' => 'Imágenes', 'fields' => 'Nuevos valores',
            'instructions' => 'Cada registro seleccionado recibirá el valor indicado. Escribe 0 para restablecerlo o deja el campo vacío para conservarlo.',
            'cat_hits' => 'Visitas a la categoría', 'image_hits' => 'Visitas a la imagen', 'image_downloads' => 'Descargas',
            'image_rating' => 'Puntuación', 'image_votes' => 'Votos',
            'range' => 'Número entero de 0 a 4294967295.', 'rating' => 'De 0 a %d con hasta dos decimales.',
            'preview' => 'Ver cambios', 'review' => 'Revisar cambios', 'expiry' => 'La vista previa dura 15 minutos. Si cambia un contador seleccionado, vuelve a revisar los cambios.', 'edit' => 'Editar selección',
            'new' => 'Nuevo valor', 'changed' => 'Registros afectados', 'apply' => 'Aplicar cambios',
            'backup' => 'Se sobrescribirán los valores anteriores. Para recuperarlos necesitarás una copia de la base de datos.',
            'check' => 'He hecho una copia de la base de datos y he revisado el alcance.',
            'invalid' => 'Revisa el valor.', 'empty' => 'Introduce al menos un valor nuevo.',
            'missing' => 'Selecciona una categoría disponible o todas las categorías.',
            'csrf' => 'No se pudo verificar la sesión. Vuelve a abrir el formulario.',
            'method' => 'Usa el formulario para esta acción.',
            'stale' => 'La vista previa ya no está vigente. Revisa la selección de nuevo.',
            'failed' => 'No se pudo completar el cambio.',
            'uncertain' => 'No se pudo verificar el resultado. Comprueba la base de datos y la copia antes de reintentar.',
            'saved' => 'Estadísticas actualizadas.', 'unchanged' => 'Esta selección no requiere cambios.',
            'confirm' => 'Confirma la copia de seguridad y el alcance.',
        ],
        default => [
            'scope' => 'Scope', 'choose' => 'Choose scope', 'all' => 'All categories',
            'scope_hint' => 'A single category excludes its subcategories. Inactive images are included. Pending uploads and voting history stay unchanged.',
            'categories' => 'Categories', 'images' => 'Images', 'fields' => 'New values',
            'instructions' => 'Each matching record receives the value you enter. Enter 0 to reset a value. Leave a field blank to keep its current value.',
            'cat_hits' => 'Category views', 'image_hits' => 'Image views', 'image_downloads' => 'Downloads',
            'image_rating' => 'Rating', 'image_votes' => 'Votes',
            'range' => 'Whole number from 0 to 4294967295.', 'rating' => '0 to %d with up to two decimal places.',
            'preview' => 'Preview changes', 'review' => 'Review changes', 'expiry' => 'The preview expires after 15 minutes. If a selected counter changes, preview again.', 'edit' => 'Edit selection',
            'new' => 'New value', 'changed' => 'Affected records', 'apply' => 'Apply changes',
            'backup' => 'Applying these changes overwrites the previous values. Restoring them requires a database backup.',
            'check' => 'I have backed up the database and checked the scope.',
            'invalid' => 'Check this value.', 'empty' => 'Enter at least one new value.',
            'missing' => 'Choose an available category or all categories.',
            'csrf' => 'The session could not be verified. Reopen the form.',
            'method' => 'Use the form for this action.',
            'stale' => 'The preview is out of date. Review the selection again.',
            'failed' => 'The change could not be completed.',
            'uncertain' => 'The result could not be verified. Check the database and backup before retrying.',
            'saved' => 'Statistics updated.', 'unchanged' => 'No changes are needed for this selection.',
            'confirm' => 'Confirm the backup and scope.',
        ],
    };
}

function fourcmsStatsFormFields(string $action, ?string $nonce = null): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
    echo '<input type="hidden" name="action" value="', fourcmsAdminEscape($action), '">';
    if ($nonce !== null) {
        echo '<input type="hidden" name="nonce" value="', fourcmsAdminEscape($nonce), '">';
    }
}

function fourcmsStatsView(
    array $categories,
    array $values,
    array $errors = [],
    ?array $review = null,
    ?string $notice = null,
): never {
    global $site_sess;
    $labels = fourcmsStatsViewLabels();
    $escape = 'fourcmsAdminEscape';
    $text = static fn (string $key): string => fourcmsAdminEscape($labels[$key] ?? $labels['failed']);
    $url = $escape($site_sess->url('stats.php', '&'));
    $scope = (string) ($values['cat_id'] ?? '');
    $options = [0 => $labels['all']];
    foreach ($categories as $id => $path) {
        if ((string) $id !== '0') {
            $options[$id] = '#' . $id . ' · ' . $path;
        }
    }
    $fields = ['cat_hits', 'image_hits', 'image_downloads', 'image_rating', 'image_votes'];
    show_admin_header();
    ?>
    <div class="fourcms-stats row g-3 text-break">
        <div class="col-12 col-xl-10 col-xxl-8">
            <?php foreach (array_unique(array_filter([$notice, $errors['_'] ?? null])) as $message): ?>
                <?php $ok = in_array($message, ['saved', 'unchanged'], true); ?>
                <p class="alert text-body <?= $ok ? 'alert-success' : 'alert-danger' ?>" role="<?= $ok ? 'status' : 'alert' ?>"><?= $text($message) ?></p>
            <?php endforeach; ?>
            <?php if ($review === null): ?>
            <form class="card" method="post" action="<?= $url ?>">
                <?php fourcmsStatsFormFields('previewstats'); ?>
                <div class="card-body">
                    <label class="form-label" for="stats-category"><?= $text('scope') ?></label>
                    <select class="form-select<?= isset($errors['cat_id']) ? ' is-invalid' : '' ?>" name="cat_id" id="stats-category"
                        required aria-describedby="stats-scope<?= isset($errors['cat_id']) ? ' stats-category-error' : '' ?>"
                        <?= isset($errors['cat_id']) ? 'aria-invalid="true"' : '' ?>>
                        <option value=""><?= $text('choose') ?></option>
                        <?php foreach ($options as $id => $path): ?>
                            <option value="<?= $escape((string) $id) ?>"<?= (string) $id === $scope ? ' selected' : '' ?>><?= $escape($path) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['cat_id'])): ?>
                        <div class="invalid-feedback" id="stats-category-error"><?= $text('missing') ?></div>
                    <?php endif; ?>
                    <p class="form-hint mb-0" id="stats-scope"><?= $text('scope_hint') ?></p>
                </div>
                <div class="card-body">
                    <h2 class="card-title"><?= $text('fields') ?></h2>
                    <p><?= $text('instructions') ?></p>
                    <div class="row g-3">
                        <?php foreach ($fields as $field): ?>
                            <?php $rating = $field === 'image_rating'; $invalid = isset($errors[$field]); ?>
                            <div class="col-12 col-sm-6 col-lg-4">
                                <label class="form-label" for="stats-<?= $field ?>"><?= $text($field) ?></label>
                                <input type="text" class="form-control<?= $invalid ? ' is-invalid' : '' ?>"
                                    id="stats-<?= $field ?>" name="<?= $field ?>" value="<?= $escape($values[$field] ?? '') ?>"
                                    inputmode="<?= $rating ? 'decimal' : 'numeric' ?>" autocomplete="off"
                                    <?php if ($invalid || $rating): ?>aria-describedby="stats-<?= $field ?>-hint"<?php endif; ?>
                                    <?= $invalid ? 'aria-invalid="true"' : '' ?>>
                                <?php if ($invalid || $rating): ?>
                                    <div class="<?= $invalid ? 'invalid-feedback' : 'form-hint' ?>" id="stats-<?= $field ?>-hint">
                                        <?= $rating ? sprintf($text('rating'), MAX_RATING) : $text('range') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-primary text-wrap" type="submit"><?= $text('preview') ?></button>
                </div>
            </form>
            <?php else: ?>
            <section class="card" aria-labelledby="stats-review">
                <div class="card-body">
                    <h2 class="card-title" id="stats-review"><?= $text('review') ?></h2>
                    <p class="fw-bold text-break"><?= $escape($options[$scope] ?? $labels['missing']) ?></p>
                    <dl class="row mb-0">
                        <?php foreach (['categories', 'images'] as $group): ?>
                            <div class="col-6">
                                <dt class="text-secondary"><?= $text($group) ?></dt>
                                <dd class="fs-2"><?= (int) $review['counts'][$group] ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                    <p class="text-secondary mb-0"><?= $text('scope_hint') ?></p>
                </div>
                <dl class="list-group list-group-flush mb-0">
                    <?php foreach ($review['changed'] as $field => $count): ?>
                        <div class="list-group-item row d-flex flex-wrap g-2 align-items-center mx-0">
                            <dt class="col-12 col-md-5"><?= $text($field) ?></dt>
                            <dd class="col-6 col-md mb-0">
                                <span class="d-block small text-secondary"><?= $text('new') ?></span>
                                <strong><?= $escape($values[$field]) ?></strong>
                            </dd>
                            <dd class="col-6 col-md mb-0">
                                <span class="d-block small text-secondary"><?= $text('changed') ?></span>
                                <?= (int) $count ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <div class="card-body">
                    <form method="post" action="<?= $url ?>" id="stats-edit">
                        <?php fourcmsStatsFormFields('editstats', $review['nonce']); ?>
                    </form>
                    <?php if (array_sum($review['changed']) > 0): ?>
                        <form method="post" action="<?= $url ?>">
                            <?php fourcmsStatsFormFields('updatestats', $review['nonce']); ?>
                            <p><?= $text('expiry') ?></p>
                            <p class="alert alert-warning text-body"><?= $text('backup') ?></p>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="confirm" value="1" required
                                    <?= isset($errors['confirm']) ? 'aria-invalid="true" aria-describedby="stats-confirm-error"' : '' ?>>
                                <span class="form-check-label"><?= $text('check') ?></span>
                            </label>
                            <?php if (isset($errors['confirm'])): ?>
                                <p class="text-danger" id="stats-confirm-error"><?= $text('confirm') ?></p>
                            <?php endif; ?>
                            <div class="d-flex flex-wrap justify-content-between gap-2 mt-3">
                                <button class="btn text-wrap" type="submit" form="stats-edit"><?= $text('edit') ?></button>
                                <button class="btn btn-danger text-wrap" type="submit"><?= $text('apply') ?></button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p role="status"><?= $text('unchanged') ?></p>
                        <button class="btn text-wrap" type="submit" form="stats-edit"><?= $text('edit') ?></button>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </div>
    <?php
    show_admin_footer();
    exit;
}
