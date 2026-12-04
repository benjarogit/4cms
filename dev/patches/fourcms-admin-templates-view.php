<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsTemplatesViewLabels(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'folder' => 'Vorlagensatz', 'active' => 'Aktiv', 'filter' => 'Dateiname', 'apply' => 'Anzeigen',
            'clear' => 'Filter entfernen', 'root' => 'Vorlagen und Dateien', 'media' => 'Medienvorlagen',
            'no_folders' => 'Es sind keine Vorlagensätze verfügbar.',
            'empty' => 'Dieser Vorlagensatz enthält keine verfügbaren Dateien.',
            'no_results' => 'Keine Datei entspricht dem Filter.',
            'back' => 'Zur Dateiliste', 'reload' => 'Gespeicherte Datei neu öffnen',
            'source' => 'Quelltext', 'current' => 'Gespeicherte Fassung', 'draft' => 'Dein Entwurf',
            'preview' => 'Änderungen ansehen', 'review' => 'Änderungen prüfen', 'difference' => 'Erster Unterschied in Zeile %d', 'jump' => 'Zur ersten Änderung', 'edit' => 'Weiter bearbeiten',
            'save' => 'Änderungen speichern', 'check' => 'Ich habe die Originaldatei gesichert und die Änderungen geprüft.',
            'warning' => 'Änderungen am aktiven Vorlagensatz können sofort sichtbar sein. Bei einem 4cms-Update musst du angepasste Dateien eventuell von Hand zusammenführen.',
            'copy' => 'Kopiere deinen Entwurf, bevor du diese Seite verlässt.',
            'saved' => 'Vorlage gespeichert.', 'unchanged' => 'Der Inhalt ist unverändert.',
            'readonly' => 'Diese Datei ist schreibgeschützt.', 'unsupported' => 'Der Editor unterstützt UTF-8-Text bis 2 MiB mit einheitlichen Zeilenenden.',
            'missing' => 'Der Vorlagensatz oder die Datei ist nicht mehr verfügbar.',
            'invalid' => 'Prüfe die Auswahl und den Entwurf. Die Datei benötigt Inhalt in UTF-8 und darf höchstens 2 MiB groß sein.',
            'stale' => 'Die Datei oder die Vorschau hat sich geändert. Öffne die gespeicherte Datei erneut.',
            'failed' => 'Der Vorgang konnte nicht abgeschlossen werden.',
            'uncertain' => 'Das Ergebnis ist unklar. Prüfe die gespeicherte Datei und die Sicherung vor einem weiteren Versuch.',
            'csrf' => 'Die Sitzung konnte nicht bestätigt werden. Öffne die Datei erneut.',
            'method' => 'Verwende das Formular für diese Aktion.', 'confirm' => 'Bestätige die Sicherung und die Prüfung.',
        ],
        'es' => [
            'folder' => 'Tema', 'active' => 'Activo', 'filter' => 'Nombre de archivo', 'apply' => 'Mostrar',
            'clear' => 'Quitar filtro', 'root' => 'Plantillas y archivos', 'media' => 'Plantillas multimedia',
            'no_folders' => 'No hay temas disponibles.', 'empty' => 'Este tema no contiene archivos disponibles.',
            'no_results' => 'Ningún archivo coincide con el filtro.',
            'back' => 'Volver a los archivos', 'reload' => 'Volver a abrir el archivo guardado',
            'source' => 'Código fuente', 'current' => 'Versión guardada', 'draft' => 'Tu borrador',
            'preview' => 'Ver cambios', 'review' => 'Revisar cambios', 'difference' => 'Primera diferencia en la línea %d', 'jump' => 'Ir al primer cambio', 'edit' => 'Seguir editando',
            'save' => 'Guardar cambios', 'check' => 'He guardado una copia del original y revisado los cambios.',
            'warning' => 'Los cambios en el tema activo pueden verse de inmediato. Al actualizar 4cms, puede que debas combinar los archivos modificados manualmente.',
            'copy' => 'Copia tu borrador antes de salir de esta página.',
            'saved' => 'Plantilla guardada.', 'unchanged' => 'El contenido no ha cambiado.',
            'readonly' => 'Este archivo es de solo lectura.', 'unsupported' => 'El editor admite texto UTF-8 de hasta 2 MiB con finales de línea uniformes.',
            'missing' => 'El tema o el archivo ya no está disponible.',
            'invalid' => 'Revisa la selección y el borrador. El archivo debe contener texto UTF-8 y no superar 2 MiB.',
            'stale' => 'El archivo o la vista previa ha cambiado. Vuelve a abrir el archivo guardado.',
            'failed' => 'No se pudo completar la operación.',
            'uncertain' => 'No se pudo verificar el resultado. Comprueba el archivo guardado y la copia antes de volver a intentarlo.',
            'csrf' => 'No se pudo verificar la sesión. Vuelve a abrir el archivo.',
            'method' => 'Usa el formulario para esta acción.', 'confirm' => 'Confirma la copia y la revisión.',
        ],
        default => [
            'folder' => 'Template set', 'active' => 'Active', 'filter' => 'File name', 'apply' => 'Show files',
            'clear' => 'Clear filter', 'root' => 'Templates and files', 'media' => 'Media templates',
            'no_folders' => 'No template sets are available.', 'empty' => 'This template set has no available files.',
            'no_results' => 'No files match this filter.',
            'back' => 'Back to files', 'reload' => 'Reopen saved file',
            'source' => 'Source', 'current' => 'Saved version', 'draft' => 'Your draft',
            'preview' => 'Preview changes', 'review' => 'Review changes', 'difference' => 'First difference on line %d', 'jump' => 'Go to first change', 'edit' => 'Continue editing',
            'save' => 'Save changes', 'check' => 'I have backed up the original file and reviewed the changes.',
            'warning' => 'Changes to the active template set may appear immediately. You may need to merge edited files manually when updating 4cms.',
            'copy' => 'Copy your draft before leaving this page.',
            'saved' => 'Template saved.', 'unchanged' => 'The content is unchanged.',
            'readonly' => 'This file is read-only.', 'unsupported' => 'The editor supports UTF-8 text up to 2 MiB with consistent line endings.',
            'missing' => 'The template set or file is no longer available.',
            'invalid' => 'Check the selection and draft. The file must contain UTF-8 text and be at most 2 MiB.',
            'stale' => 'The file or preview has changed. Reopen the saved file.',
            'failed' => 'The operation could not be completed.',
            'uncertain' => 'The outcome could not be verified. Check the saved file and backup before trying again.',
            'csrf' => 'The session could not be verified. Reopen the file.',
            'method' => 'Use the form for this action.', 'confirm' => 'Confirm the backup and review.',
        ],
    };
}

function fourcmsTemplatesHref(array $params = []): string
{
    global $site_sess;
    $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    return fourcmsAdminEscape($site_sess->url('templates.php' . ($query === '' ? '' : '?' . $query), '&'));
}

function fourcmsTemplatesList(array $state, array $labels): void
{
    global $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    if (!$state['folders']) {
        echo '<p class="card card-body">', $escape($labels['no_folders']), '</p>';
        return;
    }
    $groups = ['root' => [], 'media' => []];
    foreach ($state['files'] as $name) {
        $groups[str_starts_with($name, 'media/') ? 'media' : 'root'][] = $name;
    }
    ?>
    <form method="get" action="templates.php" class="row g-2 align-items-end mb-4">
        <input type="hidden" name="action" value="modifytemplates">
        <?php if (($site_sess->mode ?? '') === 'get'): ?>
            <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
        <?php endif; ?>
        <?php if (!empty($l)): ?><input type="hidden" name="l" value="<?= $escape($l) ?>"><?php endif; ?>
        <div class="col-12 col-md">
            <label class="form-label" for="templates-folder"><?= $escape($labels['folder']) ?></label>
            <select class="form-select" id="templates-folder" name="template_folder">
                <?php foreach ($state['folders'] as $folder): ?>
                    <option value="<?= $escape($folder) ?>"<?= $folder === $state['folder'] ? ' selected' : '' ?>><?= $escape($folder . ($folder === $state['active'] ? ' · ' . $labels['active'] : '')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md">
            <label class="form-label" for="templates-filter"><?= $escape($labels['filter']) ?></label>
            <input class="form-control" id="templates-filter" type="search" name="q" value="<?= $escape($state['q']) ?>">
        </div>
        <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit"><?= $escape($labels['apply']) ?></button>
            <?php if ($state['q'] !== ''): ?>
                <a class="btn" href="<?= fourcmsTemplatesHref(['action' => 'modifytemplates', 'template_folder' => $state['folder']]) ?>"><?= $escape($labels['clear']) ?></a>
            <?php endif; ?>
        </div>
    </form>
    <?php if (!$state['files']): ?>
        <p class="card card-body"><?= $escape($labels[$state['q'] === '' ? 'empty' : 'no_results']) ?></p>
    <?php endif; ?>
    <div class="row g-3">
        <?php foreach ($groups as $key => $files): ?>
            <?php if (!$files) continue; ?>
            <section class="col-12<?= $groups['root'] && $groups['media'] ? ($key === 'root' ? ' col-xl-8' : ' col-xl-4') : '' ?>">
                <div class="card">
                    <div class="card-header gap-2">
                        <h2 class="card-title"><?= $escape($labels[$key]) ?></h2>
                        <span class="text-secondary"><?= count($files) ?></span>
                    </div>
                    <ul class="row g-0 list-unstyled mb-0">
                        <?php foreach ($files as $name): ?>
                            <?php $href = fourcmsTemplatesHref(['action' => 'loadtemplate', 'template_folder' => $state['folder'],
                                'template_file_name' => $name, 'q' => $state['q']]); ?>
                            <li class="col-12 border-bottom<?= $key === 'root' ? ' col-md-6' : '' ?>">
                                <a class="d-block px-3 py-3 text-break" href="<?= $href ?>"><?= $escape($name) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <?php
}

function fourcmsTemplatesArea(string $id, string $label, string $value, bool $readonly, bool $submit): void
{
    // HTML removes the first newline after the opening tag. Supply it explicitly.
    ?>
    <label class="form-label" for="<?= $id ?>"><?= fourcmsAdminEscape($label) ?></label>
    <textarea class="form-control font-monospace" id="<?= $id ?>" rows="20" spellcheck="false" autocapitalize="off"
        autocomplete="off" dir="ltr"<?= $readonly ? ' readonly' : '' ?><?= $submit ? ' name="content"' : '' ?>><?= "\n", fourcmsAdminEscape($value) ?></textarea>
    <?php
}

function fourcmsTemplatesEditor(array $state, array $labels, string $message): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    $escape = 'fourcmsAdminEscape';
    $selection = ['template_folder' => $state['folder'], 'q' => $state['q']];
    if ($state['folder'] === '') {
        unset($selection['template_folder']);
    }
    $target = $selection + ['template_file_name' => $state['file']];
    $editable = $state['writable'] && $state['source'] !== null
        && !in_array($message, ['readonly', 'unsupported', 'missing', 'stale', 'failed', 'uncertain', 'csrf', 'method'], true);
    $review = $editable && $state['proof'] !== '' && $state['draft'] !== null;
    ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <a href="<?= fourcmsTemplatesHref(['action' => 'modifytemplates'] + $selection) ?>"><?= $escape($labels['back']) ?></a>
        <?php if (!$editable && $message !== 'missing'): ?>
            <a href="<?= fourcmsTemplatesHref(['action' => 'loadtemplate'] + $target) ?>"><?= $escape($labels['reload']) ?></a>
        <?php endif; ?>
    </div>
    <section class="card">
        <div class="card-header flex-wrap gap-2">
            <h2 class="card-title text-break"><?= $escape($state['folder'] . '/' . $state['file']) ?></h2>
            <?php if ($state['folder'] === $state['active']): ?>
                <span class="badge bg-green-lt"><?= $escape($labels['active']) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($editable): ?>
            <form method="post" enctype="multipart/form-data" action="<?= fourcmsTemplatesHref() ?>">
                <?php if (!$csrf_protection_enable || !$csrf_protection_backend) echo csrf_form_input(); ?>
                <?php foreach ($target + ['revision' => $state['revision']] as $name => $value): ?>
                    <input type="hidden" name="<?= $name ?>" value="<?= $escape($value) ?>">
                <?php endforeach; ?>
                <?php if ($review): ?>
                    <input type="hidden" name="proof" value="<?= $escape($state['proof']) ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="previewtemplate">
                <?php endif; ?>
        <?php endif; ?>
        <div class="card-body">
            <?php if ($review): ?>
                <h3 class="h3"><?= $escape($labels['review']) ?></h3>
                <?php
                $offset = 0;
                $limit = min(strlen($state['source']), strlen($state['draft']));
                while ($offset < $limit && $state['source'][$offset] === $state['draft'][$offset]) {
                    $offset++;
                }
                $line = 1 + substr_count($state['source'], "\n", 0, $offset);
                ?>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span><?= $escape(sprintf($labels['difference'], $line)) ?></span>
                    <button type="button" hidden class="btn btn-sm" data-template-difference="<?= $line ?>"
                        aria-controls="templates-saved templates-content"><?= $escape($labels['jump']) ?></button>
                </div>
            <?php endif; ?>
            <?php if (!$editable && $state['draft'] !== null): ?>
                <p role="status"><?= $escape($labels['copy']) ?></p>
            <?php endif; ?>
            <div class="row g-3">
                <?php if ($review || (!$editable && $state['source'] !== null)): ?>
                    <div class="col-12<?= $state['draft'] !== null ? ' col-xl-6' : '' ?>">
                        <?php fourcmsTemplatesArea('templates-saved', $labels['current'], $state['source'], true, false); ?>
                    </div>
                <?php endif; ?>
                <?php if ($editable || $state['draft'] !== null): ?>
                    <div class="col-12<?= $review || (!$editable && $state['source'] !== null) ? ' col-xl-6' : '' ?>">
                        <?php fourcmsTemplatesArea('templates-content', $labels[$review || !$editable ? 'draft' : 'source'],
                            $state['draft'] ?? $state['source'], !$editable || $review, $editable); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($editable): ?>
            <div class="card-footer">
                <p class="text-secondary"><?= $escape($labels['warning']) ?></p>
                <?php if ($review): ?>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="confirm" value="1" required
                            <?= $message === 'confirm' ? 'aria-invalid="true" aria-describedby="templates-message"' : '' ?>>
                        <span class="form-check-label"><?= $escape($labels['check']) ?></span>
                    </label>
                <?php endif; ?>
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    <?php if ($review): ?>
                        <button class="btn text-wrap" type="submit" name="action" value="edittemplate" formnovalidate><?= $escape($labels['edit']) ?></button>
                        <button class="btn btn-primary text-wrap" type="submit" name="action" value="savetemplate"><?= $escape($labels['save']) ?></button>
                    <?php else: ?>
                        <button class="btn btn-primary text-wrap" type="submit"><?= $escape($labels['preview']) ?></button>
                    <?php endif; ?>
                </div>
            </div>
            </form>
        <?php endif; ?>
    </section>
    <?php
}

function fourcmsTemplatesView(array $state): never
{
    $labels = fourcmsTemplatesViewLabels();
    $message = $state['message'];
    if ($message === '' && $state['file'] !== '' && !$state['writable']) {
        $message = $state['source'] === null ? 'unsupported' : 'readonly';
    }
    show_admin_header($state['proof'] === '' ? '' : '<script defer src="' . ROOT_PATH . 'admin/fourcms-admin-templates.js"></script>');
    ?>
    <div class="fourcms-templates text-break">
        <?php if ($message !== ''): ?>
            <?php $info = in_array($message, ['saved', 'unchanged', 'readonly', 'unsupported'], true); ?>
            <p id="templates-message" class="alert text-body <?= $info ? 'alert-info' : 'alert-danger' ?>"
                role="<?= $info ? 'status' : 'alert' ?>"><?= fourcmsAdminEscape($labels[$message] ?? $labels['failed']) ?></p>
        <?php endif; ?>
        <?php if ($state['file'] === ''): ?>
            <?php fourcmsTemplatesList($state, $labels); ?>
        <?php else: ?>
            <?php fourcmsTemplatesEditor($state, $labels, $message); ?>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}
