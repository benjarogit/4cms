<?php

if (!defined('IN_CP') || !isset($url, $files)) {
    http_response_code(404);
    exit;
}

$locale = fourcmsAdminLabels()[0];
$copy = match ($locale) {
    'de' => [
        'title' => 'Datenbanksicherungen', 'create' => 'Sicherung erstellen', 'scope' => 'Tabellenauswahl anpassen',
        'database' => 'Standardmäßig werden alle Galerietabellen gesichert. Originaldateien, Vorschauen und die Serverkonfiguration sicherst du separat.',
        'gzip' => 'Als Gzip komprimieren', 'inventory' => 'Vorhandene Sicherungen', 'empty' => 'Es gibt noch keine Sicherungen.',
        'preview' => 'SQL ansehen', 'truncated' => 'Die Vorschau zeigt die ersten 16 KiB.',
        'download' => 'Herunterladen', 'reviewdelete' => 'Löschen prüfen', 'reviewrestore' => 'Wiederherstellung prüfen',
        'delete' => 'Sicherung löschen', 'restore' => 'Tabellen wiederherstellen', 'back' => 'Zurück zu den Sicherungen',
        'impact' => 'Diese Tabellen werden durch den Inhalt der Sicherung ersetzt. Die Wiederherstellung verwendet das aktuell installierte Tabellenschema.',
        'maintenance' => 'Schreibzugriffe sind angehalten, und eine separate aktuelle Sicherung liegt vor.',
        'delete_help' => 'Die ausgewählte Sicherungsdatei wird gelöscht.',
        'created' => 'Die Datenbanksicherung wurde erstellt.', 'deleted' => 'Die Sicherungsdatei wurde gelöscht.',
        'restored' => 'Die ausgewählten Tabellen wurden wiederhergestellt.', 'restore_warning' => 'Die Tabellen wurden wiederhergestellt. Die vorherigen Tabellen können noch unter ihren Übergangsnamen liegen.',
        'previous' => 'Sicherung des vorherigen Stands',
        'cache' => 'Galerie-Cache vor dem Ende der Wartung leeren', 'rows' => 'Datensätze',
        'unavailable' => 'Die Datenbanksicherung konnte nicht verarbeitet werden.', 'missing' => 'Diese Sicherung ist nicht verfügbar.',
        'storage' => 'Der private Sicherungsordner ist nicht verfügbar. Prüfe Pfad und Berechtigungen auf dem Server.',
        'selection' => 'Wähle mindestens eine vorhandene Tabelle der Galerie.',
        'changed' => 'Die Sicherung oder die Bestätigung hat sich geändert. Prüfe den aktuellen Stand.',
        'format' => 'Diese Sicherung hat kein unterstütztes Format für die Wiederherstellung im ACP.',
        'metadata' => 'Dem Datenbankkonto fehlt die Berechtigung, Trigger vollständig zu prüfen.',
        'dependencies' => 'Die betroffenen Tabellen verwenden Trigger oder Fremdschlüssel. Stelle sie in einer isolierten Datenbank wieder her.',
        'tag_scope' => 'Für die Wiederherstellung von Tag-IDs werden der Tag-Katalog, beide Zuordnungstabellen und beide Bildertabellen zusammen benötigt. Einzelne Bildertabellen lassen sich auch separat wiederherstellen.',
        'tag_sequence' => 'Die Sicherung reserviert höhere IDs als die aktuelle Tabelle. Stelle die beiden Bildertabellen mit dem Tag-Katalog und beiden Zuordnungstabellen gemeinsam wieder her.',
        'tag_state' => 'Der Migrationsstand der gesicherten Einstellungen passt nicht zur installierten Tag-Verwaltung.',
        'tag_mixed' => 'Diese Teilsicherung verbindet Bilder mit nicht transaktionsfähigen Tabellen. Für diese Kombination werden beide Bildertabellen, der Tag-Katalog und beide Zuordnungstabellen benötigt.',
        'tag_help' => 'Die vollständige Datenbanksicherung enthält Tag-IDs und Bildzuordnungen. Wähle bei einer Teilsicherung beide Bildertabellen, den Tag-Katalog und beide Zuordnungstabellen, um Tag-IDs zu erhalten. Bei einer einzelnen Bildertabelle werden die Zuordnungen anhand ihrer Tags neu aufgebaut.',
        'maintenance_needed' => 'Bestätige die Wartungsvorbereitung, bevor du Tabellen wiederherstellst.',
        'request' => 'Öffne die Aktion über das Formular.', 'busy' => 'Eine andere Sicherungsaktion läuft gerade.',
    ],
    'es' => [
        'title' => 'Copias de la base de datos', 'create' => 'Crear copia', 'scope' => 'Ajustar la selección de tablas',
        'database' => 'De forma predeterminada se incluyen todas las tablas de la galería. Guarda por separado los originales, las miniaturas y la configuración del servidor.',
        'gzip' => 'Comprimir con Gzip', 'inventory' => 'Copias guardadas', 'empty' => 'Todavía no hay copias.',
        'preview' => 'Ver SQL', 'truncated' => 'La vista previa muestra los primeros 16 KiB.',
        'download' => 'Descargar', 'reviewdelete' => 'Revisar eliminación', 'reviewrestore' => 'Revisar restauración',
        'delete' => 'Eliminar copia', 'restore' => 'Restaurar tablas', 'back' => 'Volver a las copias',
        'impact' => 'Estas tablas se reemplazarán con los datos de la copia. La restauración usa el esquema instalado.',
        'maintenance' => 'Las escrituras están detenidas y existe una copia actual independiente.',
        'delete_help' => 'Se eliminará el archivo seleccionado.',
        'created' => 'Se ha creado la copia de la base de datos.', 'deleted' => 'Se ha eliminado el archivo.',
        'restored' => 'Se han restaurado las tablas seleccionadas.', 'restore_warning' => 'Se han restaurado las tablas. Las tablas anteriores pueden conservar sus nombres provisionales.',
        'previous' => 'Copia del estado anterior',
        'cache' => 'Vaciar la caché antes de finalizar el mantenimiento', 'rows' => 'Registros',
        'unavailable' => 'No se pudo procesar la copia.', 'missing' => 'Esta copia no está disponible.',
        'storage' => 'La carpeta privada de copias no está disponible. Comprueba la ruta y los permisos en el servidor.',
        'selection' => 'Selecciona al menos una tabla de la galería.',
        'changed' => 'La copia o la confirmación ha cambiado. Revisa el estado actual.',
        'format' => 'Esta copia no tiene un formato compatible con la restauración desde la administración.',
        'metadata' => 'La cuenta de base de datos no puede comprobar todos los disparadores.',
        'dependencies' => 'Las tablas usan disparadores o claves foráneas. Restáuralas en una base de datos aislada.',
        'tag_scope' => 'Para restaurar los identificadores de etiquetas, incluye el catálogo, las dos tablas de asociaciones y las dos tablas de imágenes. También puedes restaurar las tablas de imágenes por separado.',
        'tag_sequence' => 'La copia reserva identificadores superiores a los de esta tabla. Restaura ambas tablas de imágenes junto con el catálogo y las dos tablas de asociaciones.',
        'tag_state' => 'La versión de migración de los ajustes guardados no coincide con la instalación de etiquetas.',
        'tag_mixed' => 'Esta copia parcial combina imágenes con tablas sin transacciones. Esta combinación requiere ambas tablas de imágenes, el catálogo y las dos tablas de asociaciones.',
        'tag_help' => 'La copia completa incluye los identificadores y las asociaciones de las etiquetas. Para conservarlos en una copia parcial, incluye ambas tablas de imágenes, el catálogo y ambas tablas de asociaciones. Al restaurar una tabla de imágenes por separado, se reconstruyen sus asociaciones.',
        'maintenance_needed' => 'Confirma la preparación del mantenimiento antes de restaurar las tablas.',
        'request' => 'Inicia la acción desde el formulario.', 'busy' => 'Hay otra operación de copia en curso.',
    ],
    default => [
        'title' => 'Database backups', 'create' => 'Create backup', 'scope' => 'Customize table selection',
        'database' => 'All gallery tables are selected by default. Back up originals, thumbnails and server configuration separately.',
        'gzip' => 'Compress with Gzip', 'inventory' => 'Saved backups', 'empty' => 'There are no backups yet.',
        'preview' => 'View SQL', 'truncated' => 'The preview shows the first 16 KiB.',
        'download' => 'Download', 'reviewdelete' => 'Review deletion', 'reviewrestore' => 'Review restore',
        'delete' => 'Delete backup', 'restore' => 'Restore tables', 'back' => 'Back to backups',
        'impact' => 'The data in these tables will be replaced by the backup. The restore uses the currently installed table schema.',
        'maintenance' => 'Writes are paused and a separate, current backup is available.',
        'delete_help' => 'The selected backup file will be deleted.',
        'created' => 'The database backup was created.', 'deleted' => 'The backup file was deleted.',
        'restored' => 'The selected tables were restored.', 'restore_warning' => 'The tables were restored. The previous tables may remain under their temporary names.',
        'previous' => 'Backup of the previous data',
        'cache' => 'Clear the gallery cache before ending maintenance', 'rows' => 'Rows',
        'unavailable' => 'The database backup could not be processed.', 'missing' => 'This backup is unavailable.',
        'storage' => 'The private backup directory is unavailable. Check its path and permissions on the server.',
        'selection' => 'Select at least one existing gallery table.',
        'changed' => 'The backup or confirmation changed. Review the current state.',
        'format' => 'This backup does not have a supported format for restoring through the ACP.',
        'metadata' => 'The database account does not have permission to verify all triggers.',
        'dependencies' => 'These tables use triggers or foreign keys. Restore them in an isolated database.',
        'tag_scope' => 'Restoring tag IDs requires the catalogue, both association tables and both image tables together. Image tables can also be restored separately.',
        'tag_sequence' => 'The backup reserves higher IDs than the current table. Restore both image tables together with the tag catalogue and both association tables.',
        'tag_state' => 'The saved settings contain a different tag migration state from this installation.',
        'tag_mixed' => 'This partial backup combines images with nontransactional tables. This combination requires both image tables, the tag catalogue and both association tables.',
        'tag_help' => 'Full database backups include tag IDs and image associations. To preserve IDs in a partial backup, include both image tables, the tag catalogue and both association tables. Restoring an image table on its own rebuilds its tag associations.',
        'maintenance_needed' => 'Confirm the maintenance preparation before restoring tables.',
        'request' => 'Start the action from the form.', 'busy' => 'Another backup operation is running.',
    ],
};
$tableLabels = [
    CATEGORIES_TABLE => ['Categories', 'Kategorien', 'Categorías'],
    COMMENTS_TABLE => ['Comments', 'Kommentare', 'Comentarios'],
    GROUP_ACCESS_TABLE => ['Group permissions', 'Gruppenberechtigungen', 'Permisos de grupos'],
    GROUP_MATCH_TABLE => ['Group memberships', 'Gruppenzuordnungen', 'Miembros de grupos'],
    GROUPS_TABLE => ['User groups', 'Benutzergruppen', 'Grupos de usuarios'],
    IMAGES_TABLE => ['Images', 'Bilder', 'Imágenes'],
    IMAGES_TEMP_TABLE => ['Pending images', 'Ausstehende Bilder', 'Imágenes pendientes'],
    LIGHTBOXES_TABLE => ['Lightboxes', 'Leuchtkästen', 'Mesas de luz'],
    POSTCARDS_TABLE => ['Postcards', 'Grußkarten', 'Postales'],
    SESSIONS_TABLE => ['Sessions', 'Sitzungen', 'Sesiones'],
    SESSIONVARS_TABLE => ['Session data', 'Sitzungsdaten', 'Datos de sesión'],
    SETTINGS_TABLE => ['Settings', 'Einstellungen', 'Ajustes'],
    USERS_TABLE => ['User accounts', 'Benutzerkonten', 'Cuentas de usuario'],
    WORDLIST_TABLE => ['Search terms', 'Suchbegriffe', 'Términos de búsqueda'],
    WORDMATCH_TABLE => ['Search matches', 'Suchzuordnungen', 'Coincidencias de búsqueda'],
];
[$tagCatalogue, $tagImages, $tagPending] = fourcmsBackupTagTables();
$tableLabels[$tagCatalogue] = ['Tag catalogue', 'Tag-Katalog', 'Catálogo de etiquetas'];
$tableLabels[$tagImages] = ['Image tag associations', 'Tag-Zuordnungen der Bilder', 'Etiquetas de imágenes'];
$tableLabels[$tagPending] = ['Pending image tag associations', 'Tag-Zuordnungen ausstehender Bilder', 'Etiquetas de imágenes pendientes'];
$language = match ($locale) {
    'de' => 1,
    'es' => 2,
    default => 0,
};
$escape = 'fourcmsAdminEscape';
show_admin_header('', ['title' => $copy['title']]);
?>
<?php if ($error !== null): ?>
    <p class="alert alert-warning" role="alert"><?= $escape($copy[$error]) ?></p>
<?php endif; ?>
<?php if ($receipt !== null): ?>
    <div class="alert <?= $receipt[0] === 'restore_warning' ? 'alert-warning' : 'alert-success' ?>" role="status">
        <p class="mb-1"><?= $escape($copy[$receipt[0]]) ?></p>
        <?php if ($receipt[1] !== ''): ?>
            <p class="mb-0">
                <?php if ($receipt[0] !== 'created'): ?><?= $escape($copy['previous']) ?><?php endif; ?>
                <a href="<?= $escape($link(['action' => 'downloadbackup', 'file' => $receipt[1]])) ?>"><?= $escape($receipt[1]) ?></a>
            </p>
        <?php endif; ?>
        <?php if ($cache_enable && in_array($receipt[0], ['restored', 'restore_warning'], true)): ?>
            <p class="mt-2 mb-0"><a href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/plugins/clear_cache.php', '&')) ?>"><?= $escape($copy['cache']) ?></a></p>
        <?php endif; ?>
        <?php foreach ($receipt[2] as $entry): ?><code><?= $escape($entry) ?></code> <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($preview !== null): ?>
    <section class="card">
        <header class="card-header"><h2 class="card-title text-break"><?= $escape($file['name']) ?></h2></header>
        <div class="card-body">
            <?php if ($truncated): ?><p class="text-secondary"><?= $escape($copy['truncated']) ?></p><?php endif; ?>
            <div class="border rounded p-3 text-break" style="white-space: pre-wrap"><?= $escape(str_replace("\0", '�', $preview)) ?></div>
        </div>
        <div class="card-footer"><a class="btn" href="<?= $escape($url) ?>"><?= $escape($copy['back']) ?></a></div>
    </section>
<?php elseif ($review !== ''): ?>
    <form class="card" method="post" action="<?= $escape($url) ?>">
        <?php fourcmsUsersToken(); ?>
        <input type="hidden" name="action" value="<?= $review ?>">
        <input type="hidden" name="file" value="<?= $escape($file['name']) ?>">
        <input type="hidden" name="ticket" value="<?= $escape($revision) ?>">
        <header class="card-header"><h2 class="card-title text-break"><?= $escape($file['name']) ?></h2></header>
        <div class="card-body">
            <p><?= $escape($copy[$review === 'restorebackup' ? 'impact' : 'delete_help']) ?></p>
            <?php if ($review === 'restorebackup'): ?>
                <ul class="list-group mb-3">
                <?php foreach ($affected as $table => $count): ?>
                    <li class="list-group-item d-flex justify-content-between gap-2">
                        <code class="text-break"><?= $escape($table) ?></code>
                        <span class="text-nowrap"><?= $count ?> <?= $escape($copy['rows']) ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
                <label class="form-check">
                    <input class="form-check-input" type="checkbox" name="maintenance" value="1" required>
                    <span class="form-check-label"><?= $escape($copy['maintenance']) ?></span>
                </label>
            <?php endif; ?>
        </div>
        <div class="card-footer d-flex gap-2 flex-wrap justify-content-end">
            <a class="btn" href="<?= $escape($url) ?>"><?= $escape($copy['back']) ?></a>
            <button type="submit" class="btn btn-danger"><?= $escape($copy[$review === 'restorebackup' ? 'restore' : 'delete']) ?></button>
        </div>
    </form>
<?php elseif ($directory !== null): ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <section class="card">
                <header class="card-header"><h2 class="card-title"><?= $escape($copy['inventory']) ?></h2></header>
                <?php if ($files === []): ?>
                    <div class="card-body text-secondary"><?= $escape($copy['empty']) ?></div>
                <?php endif; ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($files as $item): ?>
                    <li class="list-group-item">
                        <div class="fw-semibold text-break"><?= $escape($item['name']) ?></div>
                        <p class="text-secondary mb-2">
                            <?= $escape(format_date($config['date_format'] . ' ' . $config['time_format'], $item['mtime'])) ?> ·
                            <?= $escape(format_file_size($item['size'])) ?>
                        </p>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php foreach (['downloadbackup' => 'download', 'showbackup' => 'preview',
                                'reviewrestore' => 'reviewrestore', 'reviewdelete' => 'reviewdelete'] as $entry => $label): ?>
                                <a class="btn btn-sm" href="<?= $escape($link(['action' => $entry, 'file' => $item['name']])) ?>"><?= $escape($copy[$label]) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>
        <?php if ($tables !== []): ?>
        <div class="col-lg-5">
            <form class="card" method="post" action="<?= $escape($url) ?>">
                <?php fourcmsUsersToken(); ?>
                <input type="hidden" name="action" value="makebackup">
                <header class="card-header"><h2 class="card-title"><?= $escape($copy['create']) ?></h2></header>
                <div class="card-body">
                    <p class="text-secondary"><?= $escape($copy['database']) ?></p>
                    <?php if (in_array($tagCatalogue, $tables, true)): ?><p class="text-secondary"><?= $escape($copy['tag_help']) ?></p><?php endif; ?>
                    <details class="border rounded p-3">
                        <summary id="backup-scope" class="fw-semibold"><?= $escape($copy['scope']) ?></summary>
                        <fieldset class="mt-3" aria-labelledby="backup-scope">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-1 row-cols-xl-2 g-2">
                                <?php foreach ($tables as $table): ?>
                                    <div class="col">
                                        <label class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="db_tables[]" value="<?= $escape($table) ?>" checked>
                                            <span class="form-check-label">
                                                <?= $escape($tableLabels[$table][$language]) ?>
                                                <code class="d-block text-break"><?= $escape($table) ?></code>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    </details>
                    <?php if (extension_loaded('zlib')): ?>
                    <label class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="gzip" value="1"<?= (int) $config['gz_compress'] === 1 ? ' checked' : '' ?>>
                        <span class="form-check-label"><?= $escape($copy['gzip']) ?></span>
                    </label>
                    <?php endif; ?>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-primary" type="submit"><?= $escape($copy['create']) ?></button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php show_admin_footer(); ?>
