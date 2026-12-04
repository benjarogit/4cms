<?php

if (!defined('IN_CP') || !isset($route, $rows)) {
    http_response_code(404);
    exit;
}

$copy = match (fourcmsAdminLabels()[0]) {
    'de' => [
        'title' => 'Schlagwörter migrieren', 'preview' => 'Vorschau der Umwandlung',
        'hint' => 'Wähle nur Einträge aus, bei denen Leerzeichen einzelne alte Schlagwörter trennen. Felder mit Kommas werden ausgelassen. Ein Ausdruck wie „Blaue Stunde“ kann auch ein einziges Schlagwort sein.',
        'empty' => 'Auf dieser Seite gibt es keine Einträge mit möglichen alten Schlagwortlisten.',
        'before' => 'Gespeichert', 'after' => 'Nach der Umwandlung', 'next' => 'Weitere Einträge', 'first' => 'Zum Anfang',
        'confirm' => 'Ich habe geprüft, dass die Auswahl getrennte Schlagwörter enthalten soll.', 'apply' => 'Auswahl umwandeln',
        'done' => 'Umgewandelte und neu indizierte Einträge: %d.', 'failed' => 'Die Umwandlung wurde unterbrochen. Bestätigt aktualisierte Einträge: %d. Prüfe die Schlagwörter und den Suchindex vor einem erneuten Versuch.',
        'stale' => 'Die Vorschau ist abgelaufen oder ausgewählte Schlagwörter wurden geändert. Prüfe die aktuelle Vorschau erneut.',
        'select' => 'Wähle die zu ändernden Einträge aus und bestätige die Umwandlung.',
        'session' => 'Lade die Seite neu, um die Sitzung zu bestätigen.', 'busy' => 'Ein anderer Vorgang aktualisiert gerade die Mediendaten. Versuche es erneut.',
        'request' => 'Starte diese Aktion über das Formular.', 'unavailable' => 'Die Vorschau konnte nicht geladen werden.',
        'index' => 'Zur Suchindex-Wartung',
        'edit' => 'Betroffenes Bild bearbeiten',
        'uncertain' => 'Die vorherigen Schlagwörter für Bild #%d konnten nicht bestätigt werden. Bestätigt aktualisierte Einträge: %d. Prüfe das Bild und den Suchindex.',
    ],
    'es' => [
        'title' => 'Migrar palabras clave', 'preview' => 'Vista previa de la conversión',
        'hint' => 'Selecciona solo las entradas cuyos espacios separan palabras clave antiguas. Los campos con comas se omiten. Una expresión como «Hora azul» puede ser una sola palabra clave.',
        'empty' => 'Esta página no contiene listas antiguas de palabras clave.',
        'before' => 'Guardadas', 'after' => 'Tras la conversión', 'next' => 'Más entradas', 'first' => 'Ir al principio',
        'confirm' => 'He comprobado que la selección debe contener palabras clave separadas.', 'apply' => 'Convertir la selección',
        'done' => 'Entradas convertidas e indexadas: %d.', 'failed' => 'Se interrumpió la conversión. Entradas confirmadas: %d. Comprueba las palabras clave y el índice antes de reintentar.',
        'stale' => 'La vista previa caducó o las palabras clave cambiaron. Revisa la vista previa actual.',
        'select' => 'Selecciona las entradas que deseas cambiar y confirma la conversión.',
        'session' => 'Recarga la página para confirmar la sesión.', 'busy' => 'Otra operación está actualizando los datos. Inténtalo de nuevo.',
        'request' => 'Inicia esta acción desde el formulario.', 'unavailable' => 'No se pudo cargar la vista previa.',
        'index' => 'Mantenimiento del índice',
        'edit' => 'Editar la imagen afectada',
        'uncertain' => 'No se pudieron verificar las palabras clave anteriores de la imagen #%d. Entradas confirmadas: %d. Comprueba la imagen y el índice.',
    ],
    default => [
        'title' => 'Migrate keywords', 'preview' => 'Conversion preview',
        'hint' => 'Select only entries where spaces separate old keywords. Fields containing commas are skipped. A phrase such as “Blue hour” can also be one keyword.',
        'empty' => 'This page has no entries with possible legacy keyword lists.',
        'before' => 'Stored', 'after' => 'After conversion', 'next' => 'More entries', 'first' => 'Go to the beginning',
        'confirm' => 'I have checked that the selected entries should have separate keywords.', 'apply' => 'Convert selection',
        'done' => 'Entries converted and reindexed: %d.', 'failed' => 'Conversion was interrupted. Confirmed updates: %d. Check the keywords and search index before retrying.',
        'stale' => 'The preview expired or selected keywords changed. Review the current preview again.',
        'select' => 'Select the entries to change and confirm the conversion.',
        'session' => 'Reload the page to confirm the session.', 'busy' => 'Another operation is updating media. Try again.',
        'request' => 'Start this action from the form.', 'unavailable' => 'The preview could not be loaded.',
        'index' => 'Open search index maintenance',
        'edit' => 'Edit the affected image',
        'uncertain' => 'The previous keywords for image #%d could not be verified. Confirmed updates: %d. Check the image and the search index.',
    ],
};

$escape = 'fourcmsAdminEscape';
$pageRoute = $route . ($after > 0 ? '?after=' . $after : '');
show_admin_header('', ['title' => $copy['title']]);
?>
<?php if ($error !== null): ?>
    <p class="alert alert-warning" role="alert">
        <?= $escape(match ($error) {
            'failed' => sprintf($copy['failed'], $updated),
            'uncertain' => sprintf($copy['uncertain'], $uncertainId, $updated),
            default => $copy[$error],
        }) ?>
    </p>
    <?php if (in_array($error, ['failed', 'uncertain'], true)): ?>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <?php if ($uncertainId !== null): ?>
                <a class="btn" href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/images.php?action=editimage&image_id=' . $uncertainId, '&')) ?>"><?= $escape($copy['edit']) ?></a>
            <?php endif; ?>
            <a class="btn" href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/plugins/rebuild_searchindex.php', '&')) ?>"><?= $escape($copy['index']) ?></a>
        </div>
    <?php endif; ?>
<?php elseif (is_int($notice)): ?>
    <p class="alert alert-success" role="status"><?= $escape(sprintf($copy['done'], $notice)) ?></p>
<?php endif; ?>
<section class="card" aria-labelledby="keyword-migration-heading">
    <div class="card-header">
        <h2 class="card-title" id="keyword-migration-heading"><?= $escape($copy['preview']) ?></h2>
    </div>
    <div class="card-body">
        <p class="mb-0"><?= $escape($copy['hint']) ?></p>
    </div>
    <?php if ($rows === [] && $error !== 'unavailable'): ?>
        <div class="card-footer text-secondary"><?= $escape($copy['empty']) ?></div>
    <?php elseif ($rows !== []): ?>
        <form method="post" action="<?= $escape($site_sess->url($pageRoute, '&')) ?>">
            <?php if (!$csrf_protection_enable || !$csrf_protection_backend): ?>
                <?= csrf_form_input() ?>
            <?php endif; ?>
            <input type="hidden" name="action" value="migratekeywords">
            <input type="hidden" name="preview" value="<?= $escape($nonce) ?>">
            <ul class="list-group list-group-flush">
                <?php foreach ($rows as $row): ?>
                    <li class="list-group-item">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="images[]" value="<?= (int) $row['image_id'] ?>">
                            <span class="form-check-label fw-semibold text-break"><?= $escape($row['image_name']) ?> · #<?= (int) $row['image_id'] ?></span>
                        </label>
                        <dl class="row mb-0 g-2">
                            <div class="col-12 col-md-6">
                                <dt class="text-secondary"><?= $escape($copy['before']) ?></dt>
                                <dd class="text-break mb-0" data-keywords-before><?= $escape($row['image_keywords']) ?></dd>
                            </div>
                            <div class="col-12 col-md-6">
                                <dt class="text-secondary"><?= $escape($copy['after']) ?></dt>
                                <dd class="text-break mb-0" data-keywords-after><?= $escape($row['converted']) ?></dd>
                            </div>
                        </dl>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="card-footer d-flex gap-3 flex-wrap align-items-center justify-content-between">
                <label class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="confirm" value="1" required>
                    <span class="form-check-label"><?= $escape($copy['confirm']) ?></span>
                </label>
                <button class="btn btn-primary" type="submit"><?= $escape($copy['apply']) ?></button>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php if ($after > 0 || $next !== null): ?>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php if ($after > 0): ?>
            <a class="btn" href="<?= $escape($site_sess->url($route, '&')) ?>"><?= $escape($copy['first']) ?></a>
        <?php endif; ?>
        <?php if ($next !== null): ?>
            <a class="btn" rel="next" href="<?= $escape($site_sess->url($route . '?after=' . $next, '&')) ?>"><?= $escape($copy['next']) ?></a>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php
show_admin_footer();
