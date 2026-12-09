<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsCategoryViewLabels(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'more' => 'Weitere anzeigen',
            'filter' => 'Name, Pfad oder #ID',
            'show' => 'Im Baum zeigen',
            'path_hint' => 'Beispiel für einen Pfad: Stadt / Wege',
            'clear' => 'Filter zurücksetzen',
            'scope' => 'Kategorie filtern',
            'all_categories' => 'Alle Kategorien',
            'category_total' => 'Kategorien gesamt', 'image_total' => 'Zugeordnete Bilder',
            'without' => 'Ohne Bilder und Uploads',
            'inactive_filter' => 'Mit inaktiven Bildern',
            'pending_filter' => 'Mit offenen Freigaben',
            'restricted_filter' => 'Sichtbarkeit eingeschränkt',
            'current_path' => 'Aktueller Pfad',
            'view_levels' => ['Öffentlich', 'Nur angemeldet', 'Gruppenfreigabe', 'Nur Administration'],
            'view_unknown' => 'Zugriff prüfen', 'view_inherited' => 'geerbt',
            'view_saved' => 'Gespeicherte Sichtbarkeit', 'view_initial' => 'Sichtbarkeit der Startwerte',
            'edit_conflict' => 'Die Kategorie oder ihre Platzierung hat sich seit dem Öffnen geändert. Dein Entwurf steht unten.',
            'edit_latest' => 'Aktuellen Stand bearbeiten (neuer Tab)',
            'edit_draft_placement' => 'Gewählte Platzierung im Entwurf',
            'view_preview' => 'Vorschau der Sichtbarkeit', 'view_limited' => 'Durch die Oberkategorie begrenzt',
            'view_parent' => 'Oberkategorie bearbeiten (neuer Tab)',
            'view_edit_rule' => 'Sichtbarkeitsregel ändern',
            'view_hint' => 'Die Sichtbarkeit gilt für die Kategorie. Für Bilder und Downloads gelten die jeweiligen Zugriffsrechte.',
            'toggle_public' => 'Öffentlich sichtbar', 'toggle_admin' => 'Nur Administration',
            'toggle_switch' => 'Sichtbarkeit schnell umschalten',
            'inactive' => 'Inaktiv',
            'awaiting' => 'Zur Freigabe',
            'keep_access' => 'Gespeicherten Sonderwert beibehalten', 'choose_access' => 'Berechtigung auswählen',
            'move_to' => 'Kategorie verschieben',
            'drag_handle' => 'Ziehen oder Ziel wählen',
            'move_filtered_hint' => 'Wähle im Menü Aktionen der Kategorie den Eintrag Kategorie verschieben.',
            'move_filtered_scope' => 'Die Position wird unter allen Kategorien dieser Zielebene berechnet.',
            'move_hint' => 'An den Rand einer Zeile ziehen, um zu sortieren. Auf die Mitte ziehen, um die Kategorie darunter einzuordnen. Über den Griff kannst du das Ziel auch auswählen.',
            'move_note' => 'Ziehen am Griff sortiert oder ordnet unter; das Zeilenmenü bietet „Kategorie verschieben“.',
            'move_branch_count' => 'Unterkategorien im Zweig: %d',
            'move_parent' => 'Oberkategorie am Ziel', 'move_root' => 'Hauptebene',
            'move_path' => 'Neuer Pfad und Position',
            'move_current' => 'Aktuelle Oberkategorie', 'move_branch' => 'Vorhandene Unterkategorien ziehen mit.',
            'move_access_before' => 'Sichtbarkeit bisher', 'move_access_after' => 'Sichtbarkeit am Ziel',
            'move_access_children' => 'Die geerbte Sichtbarkeit wird für Unterkategorien ebenfalls neu berechnet.',
            'new_position' => 'Neue Position',
            'start' => 'An den Anfang',
            'after_item' => 'Nach',
            'before_item' => 'Vor',
            'position_summary' => 'Position %1$d von %2$d',
            'current_position_summary' => 'Aktuelle Position %1$d von %2$d',
            'position_unchanged' => 'Position unverändert',
            'save_order' => 'Speichern',
            'permission_groups' => ['Sichtbarkeit und Download', 'Beiträge und Versand', 'Kommentare und Bewertungen', 'Weitere Rechte'],
            'comment_post_hint' => 'In der modernisierten Galerie ist zum Schreiben auch das Leserecht nötig.',
            'list_help' => 'Hinweise zur Kategorieübersicht',
            'help_topics' => ['Bildbestand', 'Sichtbarkeit', 'Reihenfolge'],
            'counts_hint' => 'Gezählt werden die Bilder dieser Kategorie einschließlich inaktiver Bilder. Offene Freigaben stehen separat. Bilder aus Unterkategorien zählen dort.',
            'matches' => 'Treffer',
            'no_matches' => 'Keine passende Kategorie gefunden.',
            'empty' => 'Lege eine Kategorie an, um Bilder in der Galerie zu organisieren.',
            'keep' => 'Position beibehalten',
            'open_all' => 'Alle aufklappen', 'close_all' => 'Alle zuklappen',
            'branches' => 'Zweige',
            'opened_all' => 'Alle Zweige sind aufgeklappt.', 'closed_all' => 'Alle Zweige sind zugeklappt.',
            'position' => 'Wähle für eine genaue Position eine Kategorie unter demselben übergeordneten Eintrag.',
            'review' => 'Prüfe die markierten Felder.',
            'unlinked' => 'Kategorien außerhalb der Baumstruktur',
            'pending' => 'Bilder in der Freigabe',
            'permission_defaults' => 'Die Startwerte stammen aus der übergeordneten Kategorie. Gespeichert werden die hier ausgewählten Rechte.',
            'delete_title' => 'Kategorie löschen',
            'delete_warning' => 'Dieser Vorgang entfernt die Kategorie, ihre Unterkategorien und die zugehörigen Bilder, Kommentare und Postkarten.',
            'delete_pending' => 'Bearbeite die ausstehenden Bilder in der Bildfreischaltung, bevor du diese Kategorie löschst.',
            'cancel' => 'Abbrechen',
            'actions' => 'Aktionen', 'gallery' => 'In der Galerie ansehen',
            'copy_gallery' => 'Galerielink kopieren', 'gallery_copied' => 'Galerielink kopiert.',
            'copy_gallery_manually' => 'Kopiere den Galerielink manuell.',
            'saved_album' => 'Album öffnen', 'saved_gallery' => 'Gespeichertes Album öffnen (neuer Tab)',
            'details' => 'Name und Beschreibung', 'placement' => 'Platz im Kategoriebaum',
            'description_hint' => 'Erscheint auf der Kategorieseite über den Bildern.',
            'hits_hint' => 'Wird bei der öffentlichen Ansicht gezählt; der Wert lässt sich hier korrigieren.',
            'summary' => 'Überblick', 'column_category' => 'Kategorie', 'column_visibility' => 'Sichtbarkeit', 'column_media' => 'Medien', 'restricted_total' => 'Eingeschränkt',
            'subcategory' => 'Unterkategorie',
        ],
        'spanish' => [
            'more' => 'Mostrar más',
            'filter' => 'Nombre, ruta o #ID',
            'show' => 'Mostrar en el árbol',
            'path_hint' => 'Ejemplo de ruta: Ciudad / Caminos',
            'clear' => 'Restablecer filtros',
            'scope' => 'Filtrar categorías',
            'all_categories' => 'Todas las categorías',
            'category_total' => 'Categorías en total', 'image_total' => 'Imágenes asignadas',
            'without' => 'Sin contenido propio',
            'inactive_filter' => 'Con imágenes inactivas',
            'pending_filter' => 'Con revisiones pendientes',
            'restricted_filter' => 'Visibilidad restringida',
            'current_path' => 'Ruta actual',
            'view_levels' => ['Pública', 'Solo usuarios registrados', 'Acceso por grupo', 'Solo administración'],
            'view_unknown' => 'Revisar acceso', 'view_inherited' => 'heredada',
            'view_saved' => 'Visibilidad guardada', 'view_initial' => 'Visibilidad inicial',
            'edit_conflict' => 'La categoría o su ubicación han cambiado desde que abriste el formulario. Tu borrador sigue disponible abajo.',
            'edit_latest' => 'Editar la versión actual (nueva pestaña)',
            'edit_draft_placement' => 'Ubicación seleccionada en el borrador',
            'view_preview' => 'Vista previa de visibilidad', 'view_limited' => 'Limitada por la categoría superior',
            'view_parent' => 'Editar categoría superior (nueva pestaña)',
            'view_edit_rule' => 'Cambiar la regla de visibilidad',
            'view_hint' => 'La visibilidad corresponde a la categoría. Las imágenes y descargas tienen sus propios permisos.',
            'toggle_public' => 'Visible al público', 'toggle_admin' => 'Solo administración',
            'toggle_switch' => 'Cambiar la visibilidad rápidamente',
            'inactive' => 'Inactivas',
            'awaiting' => 'Por revisar',
            'keep_access' => 'Conservar el valor personalizado', 'choose_access' => 'Seleccionar permiso',
            'move_to' => 'Mover categoría',
            'drag_handle' => 'Arrastrar o elegir destino',
            'move_filtered_hint' => 'Elige Mover categoría en el menú de acciones de la categoría.',
            'move_filtered_scope' => 'La posición se calcula entre todas las categorías del nivel de destino.',
            'move_hint' => 'Arrastra hacia el borde de una fila para ordenar o hacia el centro para anidar. También puedes pulsar el control para elegir el destino.',
            'move_note' => 'Arrastra el tirador para ordenar o anidar; el menú de la fila ofrece «Mover categoría».',
            'move_branch_count' => 'Subcategorías en la rama: %d',
            'move_parent' => 'Categoría superior de destino', 'move_root' => 'Nivel principal',
            'move_path' => 'Ruta y posición nuevas',
            'move_current' => 'Categoría superior actual', 'move_branch' => 'Las subcategorías se moverán con la categoría.',
            'move_access_before' => 'Visibilidad actual', 'move_access_after' => 'Visibilidad en el destino',
            'move_access_children' => 'También se vuelve a calcular la visibilidad heredada de las subcategorías.',
            'new_position' => 'Nueva posición',
            'start' => 'Al principio',
            'after_item' => 'Después de',
            'before_item' => 'Antes de',
            'position_summary' => 'Posición %1$d de %2$d',
            'current_position_summary' => 'Posición actual %1$d de %2$d',
            'position_unchanged' => 'Posición sin cambios',
            'save_order' => 'Guardar',
            'permission_groups' => ['Visibilidad y descarga', 'Subidas y envíos', 'Comentarios y votos', 'Otros permisos'],
            'comment_post_hint' => 'En la galería modernizada, publicar comentarios requiere permiso para leerlos.',
            'list_help' => 'Ayuda de la lista de categorías',
            'help_topics' => ['Número de imágenes', 'Visibilidad', 'Orden'],
            'counts_hint' => 'Las cifras solo incluyen imágenes asignadas directamente. Las inactivas cuentan en el total. Las pendientes se indican aparte.',
            'matches' => 'Coincidencias',
            'no_matches' => 'No se encontraron categorías.',
            'empty' => 'Crea una categoría para organizar las imágenes de la galería.',
            'keep' => 'Conservar la posición',
            'open_all' => 'Expandir todas', 'close_all' => 'Contraer todas',
            'branches' => 'Ramas',
            'opened_all' => 'Todas las ramas están desplegadas.', 'closed_all' => 'Todas las ramas están contraídas.',
            'position' => 'Para indicar una posición exacta, elige una categoría del mismo nivel bajo la misma categoría superior.',
            'review' => 'Revisa los campos marcados.',
            'unlinked' => 'Categorías fuera de la jerarquía',
            'pending' => 'Imágenes pendientes de aprobación',
            'permission_defaults' => 'Los valores iniciales proceden de la categoría superior. Se guardarán los permisos seleccionados aquí.',
            'delete_title' => 'Eliminar categoría',
            'delete_warning' => 'Esta acción elimina la categoría, sus subcategorías y las imágenes, los comentarios y las postales asociados.',
            'delete_pending' => 'Revisa las imágenes pendientes en la cola de aprobación antes de eliminar esta categoría.',
            'cancel' => 'Cancelar',
            'actions' => 'Acciones', 'gallery' => 'Ver en la galería',
            'copy_gallery' => 'Copiar enlace de la galería', 'gallery_copied' => 'Enlace de la galería copiado.',
            'copy_gallery_manually' => 'Copia el enlace de la galería manualmente.',
            'saved_album' => 'Abrir álbum', 'saved_gallery' => 'Abrir álbum guardado (nueva pestaña)',
            'details' => 'Nombre y descripción', 'placement' => 'Ubicación en la jerarquía',
            'description_hint' => 'Aparece en la página de la categoría sobre las imágenes.',
            'hits_hint' => 'Se cuenta en la vista pública; el valor puede corregirse aquí.',
            'summary' => 'Resumen', 'column_category' => 'Categoría', 'column_visibility' => 'Visibilidad', 'column_media' => 'Medios', 'restricted_total' => 'Restringidas',
            'subcategory' => 'Subcategoría',
        ],
        default => [
            'more' => 'Show more',
            'filter' => 'Name, path or #ID',
            'show' => 'Show in tree',
            'path_hint' => 'Example path: City / Roads',
            'clear' => 'Reset filters',
            'scope' => 'Filter categories',
            'all_categories' => 'All categories',
            'category_total' => 'Total categories', 'image_total' => 'Assigned images',
            'without' => 'No direct images or uploads',
            'inactive_filter' => 'With inactive images',
            'pending_filter' => 'Awaiting review',
            'restricted_filter' => 'Restricted visibility',
            'current_path' => 'Current path',
            'view_levels' => ['Public', 'Signed-in users only', 'Group access', 'Administrators only'],
            'view_unknown' => 'Review access', 'view_inherited' => 'inherited',
            'view_saved' => 'Saved visibility', 'view_initial' => 'Initial visibility',
            'edit_conflict' => 'The category or its placement changed while this form was open. Your draft is still shown below.',
            'edit_latest' => 'Edit the current version (new tab)',
            'edit_draft_placement' => 'Placement selected in the draft',
            'view_preview' => 'Visibility preview', 'view_limited' => 'Restricted by the parent category',
            'view_parent' => 'Edit parent category (opens in a new tab)',
            'view_edit_rule' => 'Change visibility rule',
            'view_hint' => 'Visibility applies to the category. Images and downloads use their own access rules.',
            'toggle_public' => 'Publicly visible', 'toggle_admin' => 'Administrators only',
            'toggle_switch' => 'Quickly switch visibility',
            'inactive' => 'Inactive',
            'awaiting' => 'Awaiting review',
            'keep_access' => 'Keep stored custom value', 'choose_access' => 'Choose permission',
            'move_to' => 'Move category',
            'drag_handle' => 'Drag or choose a destination',
            'move_filtered_hint' => 'Choose Move category from the category’s Actions menu.',
            'move_filtered_scope' => 'The position includes all categories at the destination level.',
            'move_hint' => 'Drag to the edge of a row to reorder or to its center to nest. You can also activate the handle to choose a destination.',
            'move_note' => 'Drag the handle to reorder or nest; the row menu also offers “Move category”.',
            'move_branch_count' => 'Subcategories in this branch: %d',
            'move_parent' => 'Destination parent', 'move_root' => 'Top level',
            'move_path' => 'New path and position',
            'move_current' => 'Current parent', 'move_branch' => 'Existing subcategories will move with this category.',
            'move_access_before' => 'Current visibility', 'move_access_after' => 'Visibility at destination',
            'move_access_children' => 'Inherited visibility is also recalculated for subcategories.',
            'new_position' => 'New position',
            'start' => 'At the start',
            'after_item' => 'After',
            'before_item' => 'Before',
            'position_summary' => 'Position %1$d of %2$d',
            'current_position_summary' => 'Current position %1$d of %2$d',
            'position_unchanged' => 'Position unchanged',
            'save_order' => 'Save',
            'permission_groups' => ['Visibility and downloads', 'Uploads and sharing', 'Comments and ratings', 'Other permissions'],
            'comment_post_hint' => 'In the modern gallery, posting comments requires permission to read them.',
            'list_help' => 'About this category list',
            'help_topics' => ['Image counts', 'Visibility', 'Ordering'],
            'counts_hint' => 'Counts cover directly assigned images only. Totals include inactive images. Uploads awaiting review are listed separately.',
            'matches' => 'Matches',
            'no_matches' => 'No matching categories.',
            'empty' => 'Create a category to organize images in the gallery.',
            'keep' => 'Keep position',
            'open_all' => 'Expand all', 'close_all' => 'Collapse all',
            'branches' => 'Branches',
            'opened_all' => 'All branches expanded.', 'closed_all' => 'All branches collapsed.',
            'position' => 'For an exact position, choose a category under the same parent.',
            'review' => 'Review the marked fields.',
            'unlinked' => 'Categories outside the hierarchy',
            'pending' => 'Images awaiting approval',
            'permission_defaults' => 'Initial values come from the parent category. The permissions selected here are saved.',
            'delete_title' => 'Delete category',
            'delete_warning' => 'This action removes the category, its subcategories, and their images, comments, and postcards.',
            'delete_pending' => 'Review the pending images in the validation queue before deleting this category.',
            'cancel' => 'Cancel',
            'actions' => 'Actions', 'gallery' => 'View in gallery',
            'copy_gallery' => 'Copy gallery link', 'gallery_copied' => 'Gallery link copied.',
            'copy_gallery_manually' => 'Copy the gallery link manually.',
            'saved_album' => 'Open album', 'saved_gallery' => 'Open album (saved version, new tab)',
            'details' => 'Name and description', 'placement' => 'Placement in category tree',
            'description_hint' => 'Shown on the category page above the images.',
            'hits_hint' => 'Counted on the public view; the value can be corrected here.',
            'summary' => 'Overview', 'column_category' => 'Category', 'column_visibility' => 'Visibility', 'column_media' => 'Media', 'restricted_total' => 'Restricted',
            'subcategory' => 'Subcategory',
        ],
    };
}

function fourcmsCategoryAccessLabels(): array
{
    global $lang;
    return [
        AUTH_ALL => $lang['all'],
        AUTH_USER => $lang['userlevel_registered'],
        AUTH_ACL => $lang['private'],
        AUTH_ADMIN => $lang['userlevel_admin'],
    ];
}

function fourcmsCategoryList(array $rows, array $children, ?array $flash, int $awaiting, ?array $moveError = null): never
{
    global $lang;
    $labels = fourcmsCategoryViewLabels();
    $escape = 'fourcmsAdminEscape';
    $add = fourcmsCategoryHref('categories.php?action=addcat');
    $review = fourcmsCategoryHref('validateimages.php?action=validateimages');
    $seen = [];
    foreach (fourcmsCategoryViewLevels($rows) as $id => $level) {
        $rows[$id]['view_level'] = $level;
    }
    $record = $flash['record'] ?? null;
    $recordPath = $record !== null ? fourcmsCategoryPath($rows, $record) : null;
    $receiptPath = $recordPath === null ? null
        : implode(' › ', array_map(static fn (int $id): string => $rows[$id]['cat_name'], array_reverse($recordPath)));
    $resultCode = $flash['code'] ?? null;
    $receiptPosition = null;
    if ($receiptPath !== null && $resultCode === 'ordered') {
        $siblings = $children[(int) $rows[$record]['cat_parent_id']] ?? [];
        $index = array_search($record, $siblings, true);
        if ($index !== false) {
            $receiptPosition = sprintf($labels['current_position_summary'], $index + 1, count($siblings));
        }
    }
    $inlineReceipt = $receiptPath !== null && in_array($resultCode, ['ordered', 'moved'], true) ? [
        'record' => $record,
        'message' => $flash['message'],
        'path' => $receiptPath,
        'position' => $receiptPosition,
    ] : null;
    $access = array_combine([AUTH_ALL, AUTH_USER, AUTH_ACL, AUTH_ADMIN], $labels['view_levels']);
    $closeId = fourcmsCategoryId($_GET['closecat'] ?? null);
    $openId = $inlineReceipt['record'] ?? $moveError['record'] ?? fourcmsCategoryId($_GET['opencat'] ?? null);
    $outlineTarget = $openId !== null && isset($rows[$openId]) ? $openId : null;
    $outlineOverride = ($closeId !== null && isset($rows[$closeId]))
        || ($_GET['openall'] ?? null) === '1' || ($_GET['closeall'] ?? null) === '1';
    $openPath = [];
    while ($openId !== null && isset($rows[$openId]) && !isset($openPath[$openId])) {
        $openPath[$openId] = true;
        $openId = (int) $rows[$openId]['cat_parent_id'];
    }
    $openAll = ($_GET['closeall'] ?? null) !== '1' && ($openPath === [] || ($_GET['openall'] ?? null) === '1');
    $openBranch = static fn (int $id): bool => $id !== $closeId && ($openAll || isset($openPath[$id]));
    fourcmsCategoryHeader();
    ?>
    <div class="fourcms-categories"<?= $outlineOverride ? ' data-category-outline-override' : '' ?><?= $outlineTarget !== null ? ' data-category-outline-target="' . $outlineTarget . '"' : '' ?>>
        <p class="fourcms-acp-snackbar" role="status" aria-atomic="true"
            data-gallery-copied="<?= $escape($labels['gallery_copied']) ?>"></p>
        <?php if ($moveError !== null): ?>
            <p class="alert alert-danger" role="alert" data-move-error-fallback><?= $escape($moveError['message']) ?>
                <a href="<?= fourcmsCategoryHref('categories.php?action=editcat&cat_id=' . $moveError['record']) ?>"><?= $escape($lang['nav_categories_edit']) ?></a>
            </p>
        <?php endif; ?>
        <?php if ($flash !== null && $inlineReceipt === null): ?>
            <?php $style = in_array($flash['style'], ['success', 'warning', 'danger', 'info'], true) ? $flash['style'] : 'danger'; ?>
            <div class="alert alert-<?= $style ?> mb-0 fourcms-category-receipt">
                <p class="mb-0" id="category-result" tabindex="-1" role="<?= $style === 'danger' ? 'alert' : 'status' ?>">
                    <strong><?= $escape($flash['message']) ?></strong>
                    <?php if ($recordPath !== null): ?>
                        <span class="d-block"><?= $escape($labels['current_path']) ?> · <?= $escape($receiptPath) ?></span>
                        <span class="d-block"><?= $escape($lang['auth_viewcat']) ?> · <?= $escape($access[$rows[$record]['view_level']] ?? $labels['view_unknown']) ?></span>
                    <?php elseif ($record !== null): ?>
                        <span class="d-block"><?= $escape(fourcmsCategoryCopy()['missing']) ?></span>
                    <?php endif; ?>
                </p>
                <?php if ($recordPath !== null): ?>
                    <nav class="fourcms-category-context-actions" aria-label="<?= $escape($labels['actions']) ?>">
                        <a class="btn" data-category-result-locate href="<?= fourcmsCategoryHref(fourcmsCategoryOutlineRoute($record)) ?>"><?= $escape($labels['show']) ?></a>
                        <a class="btn" href="<?= fourcmsCategoryHref('../categories.php?cat_id=' . $record) ?>"><?= $escape($labels['gallery']) ?></a>
                        <?php if ($flash['created']): ?>
                            <a class="btn" href="<?= fourcmsCategoryHref('images.php?action=addimages&cat_id=' . $record . '#image-create-batch') ?>">
                                <?= $escape($lang['nav_images_add']) ?>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($rows === []): ?>
            <div class="card card-body fourcms-category-empty">
                <h2><?= $escape($lang['no_categories']) ?></h2>
                <p><?= $escape($labels['empty']) ?></p>
                <div class="fourcms-category-footer">
                    <?php if ($awaiting > 0): ?>
                        <a class="btn btn-outline-secondary" href="<?= $review ?>"><?= $escape($labels['awaiting']) ?> · <?= $awaiting ?></a>
                    <?php endif; ?>
                    <a class="btn btn-primary" href="<?= $add ?>"><?= $escape($lang['nav_categories_add']) ?></a>
                </div>
            </div>
        <?php else: ?>
            <?php
            $images = array_sum(array_column($rows, 'num_images'));
            $restricted = count(array_filter($rows, static fn (array $row): bool => (int) ($row['view_level'] ?? AUTH_ALL) !== AUTH_ALL));
            ?>
            <div class="fourcms-categories-toolbar">
                <div class="fourcms-category-toolbar-summary">
                    <dl class="fourcms-category-totals">
                        <div>
                            <dt><?= $escape($labels['category_total']) ?></dt>
                            <dd><?= count($rows) ?></dd>
                        </div>
                        <div>
                            <dt><?= $escape($labels['image_total']) ?></dt>
                            <dd><?= $images ?></dd>
                        </div>
                        <div>
                            <dt><?= $escape($labels['awaiting']) ?></dt>
                            <dd><?php if ($awaiting > 0): ?>
                                <a href="<?= $review ?>"><?= $awaiting ?><span class="visually-hidden"> · <?= $escape($labels['awaiting']) ?></span></a>
                            <?php else: ?>0<?php endif; ?></dd>
                        </div>
                        <div>
                            <dt><?= $escape($labels['restricted_total']) ?></dt>
                            <dd><?= $restricted ?></dd>
                        </div>
                    </dl>
                    <a class="btn btn-primary" href="<?= $add ?>"><?= $escape($lang['nav_categories_add']) ?></a>
                </div>
                <div class="fourcms-category-toolbar-controls">
                    <div class="fourcms-category-filter" hidden>
                        <div class="fourcms-category-search">
                            <label class="visually-hidden" for="category-filter"><?= $escape($labels['filter']) ?></label>
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"
                                aria-hidden="true" focusable="false"><circle cx="9" cy="9" r="5.5"/><path d="m13.2 13.2 3.3 3.3"/></svg>
                            <input class="form-control" type="search" id="category-filter" autocomplete="off"
                                placeholder="<?= $escape($labels['filter']) ?>" aria-describedby="category-path-hint">
                        </div>
                        <label class="visually-hidden" for="category-scope"><?= $escape($labels['scope']) ?></label>
                        <select class="form-select" id="category-scope" aria-describedby="category-counts-hint">
                            <?php foreach (['' => 'all_categories', 'without' => 'without', 'inactive' => 'inactive_filter',
                                'pending' => 'pending_filter', 'restricted' => 'restricted_filter'] as $value => $label): ?>
                                <option value="<?= $value ?>"><?= $escape($labels[$label]) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-outline-secondary fourcms-category-clear" type="button" hidden
                            aria-label="<?= $escape($labels['clear']) ?>" title="<?= $escape($labels['clear']) ?>">
                            <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor"
                                stroke-width="1.75" stroke-linecap="round" aria-hidden="true" focusable="false">
                                <path d="m4 4 10 10M14 4 4 14"/>
                            </svg>
                        </button>
                    </div>
                    <div class="fourcms-category-expand" role="group" aria-label="<?= $escape($labels['branches']) ?>"
                         data-opened="<?= $escape($labels['opened_all']) ?>" data-closed="<?= $escape($labels['closed_all']) ?>">
                        <a class="btn btn-outline-secondary" href="<?= fourcmsCategoryHref('categories.php?action=modifycats&openall=1') ?>" data-category-expand="open" title="<?= $escape($labels['open_all']) ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6-6 6 6M6 15l6 6 6-6"/></svg>
                            <span><?= $escape($labels['open_all']) ?></span>
                        </a>
                        <a class="btn btn-outline-secondary" href="<?= fourcmsCategoryHref('categories.php?action=modifycats&closeall=1') ?>" data-category-expand="close" title="<?= $escape($labels['close_all']) ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 3 6 6 6-6M6 21l6-6 6 6"/></svg>
                            <span><?= $escape($labels['close_all']) ?></span>
                        </a>
                    </div>
                </div>
            </div>
            <dialog class="fourcms-sort-dialog" aria-labelledby="sort-title"
                <?php if ($moveError !== null): ?>
                    data-move-retry="<?= $moveError['record'] ?>"
                    data-move-retry-parent="<?= $moveError['parent'] ?>"
                    data-move-retry-position="<?= $moveError['position'] ?>"
                <?php endif; ?>
                data-move="<?= $escape($labels['move_to']) ?>" data-drag-handle="<?= $escape($labels['drag_handle']) ?>"
                data-start="<?= $escape($labels['start']) ?>"
                data-after="<?= $escape($labels['after_item']) ?>" data-root="<?= $escape($labels['move_root']) ?>"
                data-before="<?= $escape($labels['before_item']) ?>"
                data-position-summary="<?= $escape($labels['position_summary']) ?>"
                data-position-unchanged="<?= $escape($labels['position_unchanged']) ?>"
                data-public-view-level="<?= AUTH_ALL ?>"
                data-view-levels="<?= $escape(json_encode(array_combine([AUTH_ALL, AUTH_USER, AUTH_ACL, AUTH_ADMIN], $labels['view_levels']), JSON_THROW_ON_ERROR)) ?>"
                data-unknown-view-level="<?= $escape($labels['view_unknown']) ?>"
                data-branch-count="<?= $escape($labels['move_branch_count']) ?>"
                data-root-revision="<?= fourcmsCategoryTargetRevision($rows, $children, 0) ?>">
                <form method="post" action="<?= fourcmsCategoryHref('categories.php?action=ordercat') ?>">
                    <?php fourcmsCategoryToken(); ?>
                    <input type="hidden" name="cat_id">
                    <input type="hidden" name="move" value="position">
                    <input type="hidden" name="order_revision">
                    <input type="hidden" name="source_parent_revision">
                    <input type="hidden" name="target_revision">
                    <input type="hidden" name="source_view_rule">
                    <header class="fourcms-sort-heading">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 8a2 2 0 0 1 2-2h4l2 2h2m5 5h4m-2-2 2 2-2 2M3 8v10a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2v-5"/>
                        </svg>
                        <div>
                            <h2 id="sort-title"></h2>
                            <p><span><?= $escape($labels['move_current']) ?></span> <b data-current-parent></b></p>
                        </div>
                    </header>
                    <?php if ($moveError !== null): ?>
                        <p class="alert alert-danger" role="alert" tabindex="-1" data-move-error>
                            <?= $escape($moveError['message']) ?> <span hidden><?= $escape(fourcmsCategoryCopy()['invalid_move']) ?></span>
                        </p>
                    <?php endif; ?>
                    <div class="fourcms-sort-fields">
                        <div>
                            <label class="form-label" for="sort-parent"><?= $escape($labels['move_parent']) ?></label>
                            <select class="form-select" name="destination_parent" id="sort-parent" required></select>
                            <?php fourcmsCategoryRenderParentPicker($labels, 'sort-parent', attributes: ' autofocus'); ?>
                        </div>
                        <div>
                            <label class="form-label" for="sort-position"><?= $escape($labels['new_position']) ?></label>
                            <select class="form-select" name="position" id="sort-position" required></select>
                        </div>
                        <div class="fourcms-sort-preview">
                            <span id="sort-preview-label"><?= $escape($labels['move_path']) ?></span>
                            <output for="sort-parent sort-position" aria-labelledby="sort-preview-label" aria-atomic="true">
                                <span data-move-preview></span>
                                <span data-move-placement></span>
                            </output>
                            <p id="sort-filtered-scope" data-move-filtered hidden><?= $escape($labels['move_filtered_scope']) ?></p>
                            <p data-move-branch><?= $escape($labels['move_branch']) ?></p>
                            <div role="status" aria-atomic="true" class="fourcms-sort-access">
                                <div data-move-access hidden>
                                    <dl>
                                        <div><dt><?= $escape($labels['move_access_before']) ?></dt>
                                            <dd class="fourcms-category-visibility" data-move-view-before></dd></div>
                                        <div><dt><?= $escape($labels['move_access_after']) ?></dt>
                                            <dd class="fourcms-category-visibility" data-move-view-after></dd></div>
                                    </dl>
                                    <p><?= $escape($labels['view_hint']) ?></p>
                                    <p data-move-access-children hidden><?= $escape($labels['move_access_children']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="fourcms-category-footer">
                        <button class="btn" type="button" data-cancel-move><?= $escape($labels['cancel']) ?></button>
                        <button class="btn btn-primary" type="submit"><?= $escape($labels['save_order']) ?></button>
                    </div>
                </form>
            </dialog>
            <p id="category-path-hint" class="fourcms-category-path-hint text-secondary mb-0" hidden><?= $escape($labels['path_hint']) ?></p>
            <p class="fourcms-category-results mb-0" role="status" aria-atomic="true"
                data-matches="<?= $escape($labels['matches']) ?>" data-empty="<?= $escape($labels['no_matches']) ?>"></p>
            <p class="fourcms-sort-note" id="fourcms-sort-note" hidden><?= $escape($labels['move_note']) ?></p>
            <div class="fourcms-category-list">
                <?php fourcmsCategoryRenderTree($children[0] ?? [], $rows, $children, $seen, $labels, 'fourcms-category-tree', $openBranch, inlineReceipt: $inlineReceipt); ?>
                <?php if (count($seen) < count($rows)): ?>
                    <h2 class="fourcms-category-unlinked h4 mb-0"><?= $escape($labels['unlinked']) ?></h2>
                    <?php fourcmsCategoryRenderTree(array_keys(array_diff_key($rows, $seen)), $rows, $children, $seen, $labels, 'fourcms-category-tree', $openBranch, false, $inlineReceipt); ?>
                <?php endif; ?>
            </div>
            <details class="fourcms-category-help">
                <summary>
                    <svg class="fourcms-category-help-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>
                    </svg>
                    <span><?= $escape($labels['list_help']) ?></span>
                    <svg class="fourcms-category-help-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6"/>
                    </svg>
                </summary>
                <dl class="fourcms-category-help-body">
                    <div>
                        <dt><?= $escape($labels['help_topics'][0]) ?></dt>
                        <dd id="category-counts-hint"><?= $escape($labels['counts_hint']) ?></dd>
                    </div>
                    <div>
                        <dt><?= $escape($labels['help_topics'][1]) ?></dt>
                        <dd><?= $escape($labels['view_hint']) ?></dd>
                    </div>
                    <div class="fourcms-sort-hint" hidden>
                        <dt><?= $escape($labels['help_topics'][2]) ?></dt>
                        <dd class="fourcms-sort-hint-unfiltered"><?= $escape($labels['move_hint']) ?></dd>
                        <dd class="fourcms-sort-hint-filtered"><?= $escape($labels['move_filtered_hint']) ?></dd>
                    </div>
                </dl>
            </details>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}

function fourcmsCategoryOrderRevision(int $parent, array $siblings): string
{
    return hash('sha256', $parent . '/' . implode(',', $siblings));
}

function fourcmsCategoryPath(array $rows, int $start): ?array
{
    $path = [];
    for ($id = $start; $id !== 0; $id = (int) $rows[$id]['cat_parent_id']) {
        if (!isset($rows[$id]) || isset($path[$id])) {
            return null;
        }
        $path[$id] = true;
    }
    return array_keys($path);
}

function fourcmsCategoryTrailParents(array $rows, int $parent): array
{
    $ids = array_reverse(fourcmsCategoryPath($rows, $parent) ?? []);
    return array_map(static fn (int $id): array => [$rows[$id]['cat_name'],
        'categories.php?action=editcat&' . URL_CAT_ID . '=' . $id], $ids);
}

function fourcmsCategoryTargetRevision(array $rows, array $children, int $parent): ?string
{
    $path = fourcmsCategoryPath($rows, $parent);
    if ($path === null) {
        return null;
    }
    $rules = array_map(static fn (int $id): string => $id . ':' . (int) $rows[$id]['auth_viewcat'], $path);
    return hash('sha256', implode(',', $rules) . '/' . implode(',', $children[$parent] ?? []));
}

function fourcmsCategoryRenderTree(
    array $ids,
    array $rows,
    array $children,
    array &$seen,
    array $labels,
    string $class,
    Closure $openBranch,
    bool $linked = true,
    ?array $inlineReceipt = null,
): void {
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $access = array_combine([AUTH_ALL, AUTH_USER, AUTH_ACL, AUTH_ADMIN], $labels['view_levels']);
    $pending = array_values(array_filter($ids, static fn (int $id): bool => isset($rows[$id]) && !isset($seen[$id])));
    if ($pending === []) {
        return;
    }

    $parent = (int) $rows[$pending[0]]['cat_parent_id'];
    $sortable = $linked && $pending === ($children[$parent] ?? []);
    $revision = $sortable ? ' data-order-revision="' . fourcmsCategoryOrderRevision($parent, $pending) . '"' : '';
    echo '<ul class="', $class, '" role="list"', $revision, '>';
    foreach ($pending as $id) {
        if (isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $row = $rows[$id];
        $name = (string) $row['cat_name'];
        $query = '&cat_id=' . $id;
        $branch = array_values(array_filter($children[$id] ?? [], static fn (int $child): bool => isset($rows[$child]) && !isset($seen[$child])));
        $total = (int) ($row['num_images'] ?? 0);
        $inactive = (int) ($row['inactive_images'] ?? 0);
        $pendingCount = (int) ($row['pending_images'] ?? 0);
        $visibility = $row['view_level'];
        // A quick switch is only safe while the record owns a plain public or
        // admin-only rule. Group and signed-in rules stay informational so the
        // switch never flattens a deliberate restriction.
        $localVisibility = (int) $row['auth_viewcat'];
        $switchable = $linked && in_array($localVisibility, [AUTH_ALL, AUTH_ADMIN], true)
            && $localVisibility === (int) $visibility;
        $switchPublic = $localVisibility === AUTH_ALL;
        $targetRevision = $linked ? fourcmsCategoryTargetRevision($rows, $children, $id) : null;
        $showReceipt = ($inlineReceipt['record'] ?? null) === $id;
        $states = array_keys(array_filter([
            'without' => !$total && !$pendingCount,
            'inactive' => $inactive > 0,
            'pending' => $pendingCount > 0,
            'restricted' => $visibility !== AUTH_ALL,
        ]));
        ?>
        <li class="fourcms-category-<?= $branch !== [] ? 'parent' : 'leaf' ?>" data-category-id="<?= $id ?>" data-category-states="<?= implode(' ', $states) ?>" id="category-<?= $id ?>" tabindex="-1"<?php if ($showReceipt): ?>
            data-category-placement-result aria-labelledby="category-name-<?= $id ?>" aria-describedby="category-result"<?php endif; ?><?php if ($linked): ?>
            data-view-rule="<?= (int) $row['auth_viewcat'] ?>" data-view-level="<?= $visibility ?>"
            data-target-revision="<?= $targetRevision ?>"<?php endif; ?>>
            <div class="fourcms-category-row">
                <div class="fourcms-category-leading"></div>
                <div class="fourcms-category-info">
                    <div class="fourcms-category-name-line">
                        <a class="fourcms-category-name"<?= $showReceipt ? ' id="category-name-' . $id . '"' : '' ?> href="<?= fourcmsCategoryHref('categories.php?action=editcat' . $query) ?>"><?= $escape($name) ?></a>
                        <span class="fourcms-category-id">#<?= $id ?></span>
                        <?php if (($childCount = count($children[$id] ?? [])) > 0): ?>
                            <span class="fourcms-category-subcount"><?= $childCount ?> <?= $escape($childCount === 1 ? $labels['subcategory'] : $lang['sub_categories']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="fourcms-category-access-line">
                        <?php
                        $visibilityKind = match ($visibility) {
                            AUTH_ALL => 'public',
                            AUTH_USER => 'registered',
                            AUTH_ACL => 'group',
                            AUTH_ADMIN => 'admin',
                            default => 'unknown',
                        };
                        $visibilityInherited = $linked && $visibility !== (int) $row['auth_viewcat'];
                        $visibilityTitle = $labels['column_visibility'] . ': ' . ($access[$visibility] ?? $labels['view_unknown'])
                            . ($visibilityInherited ? ' · ' . $labels['view_inherited'] : '');
                        ?>
                        <?php if (!$switchable): ?>
                        <span class="fourcms-category-visibility fourcms-category-visibility-icon<?= $visibility !== AUTH_ALL ? ' fourcms-category-restricted' : '' ?>"
                            data-visibility="<?= $visibilityKind ?>" title="<?= $escape($visibilityTitle) ?>">
                            <?php if ($visibilityKind === 'public'): ?>
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1.8 10s2.8-4.8 8.2-4.8 8.2 4.8 8.2 4.8-2.8 4.8-8.2 4.8S1.8 10 1.8 10Z"/><circle cx="10" cy="10" r="2.1"/></svg>
                            <?php elseif ($visibilityKind === 'admin'): ?>
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="8" width="13" height="9" rx="1.8"/><path d="M6.5 8V5.8a3.5 3.5 0 0 1 7 0V8"/></svg>
                            <?php elseif ($visibilityKind === 'group'): ?>
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7" cy="7" r="2.5"/><path d="M2.5 16v-1.2a4.5 4.5 0 0 1 9 0V16m2-7.5a2.3 2.3 0 1 0 0-4.6M14 11a4.1 4.1 0 0 1 3.5 4v1"/></svg>
                            <?php else: ?>
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="7" r="3"/><path d="M4 17v-1.4a6 6 0 0 1 12 0V17"/></svg>
                            <?php endif; ?>
                            <span class="visually-hidden"><?= $escape($visibilityTitle) ?></span>
                        </span>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-sm fourcms-category-locate" hidden
                        aria-label="<?= $escape($labels['show'] . ': ' . $name . ' (#' . $id . ')') ?>"><?= $escape($labels['show']) ?></button>
                </div>
                <div class="fourcms-category-side">
                    <?php if ($switchable): ?>
                        <?php $switchTitle = $labels['toggle_switch'] . ': ' . $name . ' · '
                            . ($switchPublic ? $labels['toggle_public'] : $labels['toggle_admin']); ?>
                        <form class="fourcms-category-switch" method="post" action="<?= fourcmsCategoryHref('categories.php?action=togglecat') ?>">
                            <?php fourcmsCategoryToken(); ?>
                            <input type="hidden" name="cat_id" value="<?= $id ?>">
                            <input type="hidden" name="visible" value="<?= $switchPublic ? '0' : '1' ?>">
                            <?php if ($targetRevision !== null): ?>
                                <input type="hidden" name="target_revision" value="<?= $escape($targetRevision) ?>">
                            <?php endif; ?>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input m-0" type="checkbox" role="switch" id="category-visible-<?= $id ?>"
                                    <?= $switchPublic ? 'checked' : '' ?> aria-label="<?= $escape($switchTitle) ?>" title="<?= $escape($switchTitle) ?>"
                                    onchange="this.form.submit()">
                                <label class="visually-hidden" for="category-visible-<?= $id ?>"><?= $escape($switchTitle) ?></label>
                            </div>
                            <noscript><button class="btn btn-sm" type="submit"><?= $escape($lang['save_changes']) ?></button></noscript>
                        </form>
                    <?php endif; ?>
                    <div class="fourcms-category-media-cell">
                        <a class="fourcms-category-count" href="<?= fourcmsCategoryHref('images.php?action=findimages' . $query) ?>"
                            title="<?= $total ?> <?= $escape($lang[$total === 1 ? 'image' : 'images']) ?>">
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="3.5" width="15" height="13" rx="1.8"/><circle cx="7" cy="8" r="1.35"/><path d="m4.5 14 4-4 2.5 2 2-1.7L16 13v2H4.5Z"/></svg>
                            <strong><?= $total ?></strong>
                            <span class="visually-hidden"> <?= $escape($lang[$total === 1 ? 'image' : 'images']) ?> · <?= $escape($name) ?> #<?= $id ?></span>
                        </a>
                        <?php if ($inactive): ?>
                            <span class="fourcms-category-state fourcms-category-inactive"
                                title="<?= $inactive ?> <?= $escape($labels['inactive']) ?>">
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="3.5" width="15" height="13" rx="1.8"/><circle cx="7" cy="8" r="1.35"/><path d="M3.6 16.4 16.4 3.6"/></svg>
                                <strong><?= $inactive ?></strong>
                                <span class="visually-hidden"> <?= $escape($labels['inactive']) ?> · <?= $escape($name) ?> #<?= $id ?></span>
                            </span>
                        <?php endif; ?>
                        <?php if ($pendingCount): ?>
                            <a class="fourcms-category-state fourcms-category-pending" href="<?= fourcmsCategoryHref('validateimages.php?action=validateimages' . $query) ?>"
                                title="<?= $pendingCount ?> <?= $escape($labels['awaiting']) ?>">
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="10" r="7.2"/><path d="M10 5.8V10l2.8 1.8"/></svg>
                                <strong><?= $pendingCount ?></strong>
                                <span class="visually-hidden"> <?= $escape($labels['awaiting']) ?> · <?= $escape($name) ?> #<?= $id ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                    <details class="fourcms-category-menu" name="fourcms-category-actions">
                        <summary class="btn btn-sm" aria-label="<?= $escape($labels['actions'] . ': ' . $name) ?>" title="<?= $escape($labels['actions']) ?>">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" focusable="false">
                                <circle cx="4" cy="10" r="1.5"/><circle cx="10" cy="10" r="1.5"/><circle cx="16" cy="10" r="1.5"/>
                            </svg>
                        </summary>
                        <div class="fourcms-category-actions">
                            <a href="<?= fourcmsCategoryHref('images.php?action=addimages' . $query) ?>#image-create-batch"><?= $escape($lang['nav_images_add']) ?></a>
                            <a class="fourcms-category-menu-add-child" href="<?= fourcmsCategoryHref('categories.php?action=addcat&cat_parent_id=' . $id) ?>"><?= $escape($lang['add_subcategory']) ?></a>
                            <a data-category-gallery-link href="<?= fourcmsCategoryHref('../categories.php?cat_id=' . $id) ?>"><?= $escape($labels['gallery']) ?></a>
                            <button type="button" data-copy-category-gallery hidden><?= $escape($labels['copy_gallery']) ?></button>
                            <label class="fourcms-category-copy-fallback" data-copy-category-fallback hidden>
                                <span><?= $escape($labels['copy_gallery_manually']) ?></span>
                                <input class="form-control" type="url" readonly>
                            </label>
                            <button type="button" data-move-category hidden aria-haspopup="dialog"><?= $escape($labels['move_to']) ?></button>
                            <a class="fourcms-category-delete-link" href="<?= fourcmsCategoryHref('categories.php?action=removecat' . $query) ?>"><?= $escape($lang['delete']) ?></a>
                        </div>
                    </details>
                </div>
            </div>
            <?php if ($showReceipt): ?>
                <div class="fourcms-category-inline-receipt">
                    <p class="mb-0" id="category-result" role="status" aria-atomic="true">
                        <strong><?= $escape($inlineReceipt['message']) ?></strong>
                        <span><?= $escape($inlineReceipt['path']) ?></span>
                        <?php if ($inlineReceipt['position'] !== null): ?>
                            <span data-category-result-position> · <?= $escape($inlineReceipt['position']) ?></span>
                        <?php endif; ?>
                    </p>
                    <a href="<?= fourcmsCategoryHref('../categories.php?cat_id=' . $id) ?>"><?= $escape($labels['gallery']) ?></a>
                </div>
            <?php endif; ?>
            <?php if ($branch !== []): ?>
                <details class="fourcms-category-branch"<?= $openBranch($id) ? ' open' : '' ?>>
                    <summary data-branch-label="<?= $escape($lang['sub_categories'] . ': ' . $name) ?>"
                        aria-label="<?= $escape($lang['sub_categories'] . ': ' . $name . ' (' . count($branch) . ')') ?>"
                        title="<?= $escape($lang['sub_categories'] . ' (' . count($branch) . ')') ?>">
                        <span><?= $escape($lang['sub_categories']) ?></span>
                        <span><?= count($branch) ?></span>
                    </summary>
                    <?php fourcmsCategoryRenderTree($branch, $rows, $children, $seen, $labels, 'fourcms-category-children', $openBranch, $linked, $inlineReceipt); ?>
                </details>
            <?php endif; ?>
        </li>
        <?php
    }
    echo '</ul>';
}

function fourcmsCategoryField(string $name, string $type, string $label, string $value, array $errors, array $options = [], string $hint = '', array $parentRows = [], bool $required = false, array $accessKinds = []): void
{
    $escape = 'fourcmsAdminEscape';
    $id = 'category-' . $name;
    $error = $errors[$name] ?? null;
    $described = array_filter([$hint !== '' ? $id . '-hint' : '', $error !== null ? $id . '-error' : '']);
    $attributes = $described === [] ? '' : ' aria-describedby="' . implode(' ', $described) . '"';
    if ($required) $attributes .= ' required';
    $attributes .= $error !== null ? ' aria-invalid="true"' : '';
    $state = $error !== null ? ' is-invalid' : '';
    ?>
    <div<?= $type === 'textarea' ? ' class="fourcms-category-field-wide"' : '' ?>>
        <label class="form-label" id="<?= $id ?>-label" for="<?= $id ?>"><?= $escape($label) ?></label>
        <?php if ($type === 'select'): ?>
            <select class="form-select<?= $state ?>" id="<?= $id ?>" name="<?= $name ?>"<?= $attributes ?><?php if ($accessKinds !== []): ?>
                data-category-access="<?= $escape($accessKinds[$value] ?? 'review') ?>"<?php endif; ?>>
                <?php foreach ($options as $option => $text): ?>
                    <?php if (is_array($text)): ?>
                        <optgroup label="<?= $escape($text['label']) ?>" data-category-parent="<?= (int) $option ?>">
                            <?php foreach ($text['options'] as $key => $title): ?>
                                <option value="<?= $escape((string) $key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= $escape($title) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php else: ?>
                        <?php $row = $parentRows[$option] ?? null; ?>
                        <option value="<?= $escape((string) $option) ?>"<?= (string) $option === $value ? ' selected' : '' ?><?php if ($row): ?>
                            data-parent="<?= (int) $row['cat_parent_id'] ?>" data-name="<?= $escape($row['cat_name']) ?>"
                            data-view-level="<?= $row['view_level'] ?>"
                            data-parent-editor="<?= fourcmsCategoryHref('categories.php?action=editcat&cat_id=' . (int) $option) ?>"<?php endif; ?><?php if ($accessKinds !== []): ?>
                            data-access-kind="<?= $escape($accessKinds[$option] ?? 'review') ?>"<?php endif; ?>><?= $escape($text) ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <?php if ($name === 'cat_parent_id' && count($options) > 1): ?>
                <?php fourcmsCategoryRenderParentPicker(fourcmsCategoryViewLabels(), 'category-parent', $state, $attributes); ?>
            <?php endif; ?>
        <?php elseif ($type === 'textarea'): ?>
            <textarea class="form-control<?= $state ?>" id="<?= $id ?>" name="<?= $name ?>" rows="4"<?= $attributes ?>><?= $escape($value) ?></textarea>
        <?php else: ?>
            <input class="form-control<?= $state ?>" id="<?= $id ?>" name="<?= $name ?>" value="<?= $escape($value) ?>"<?= $attributes ?>
                <?= $type === 'number' ? 'type="number" min="0" step="1"' : 'type="text" required maxlength="255"' ?>>
        <?php endif; ?>
        <?php if ($hint !== ''): ?>
            <p class="form-hint mb-0" id="<?= $id ?>-hint"><?= $escape($hint) ?></p>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p class="invalid-feedback d-block mb-0" id="<?= $id ?>-error"><?= $escape($error) ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function fourcmsCategoryRenderParentPicker(array $labels, string $id, string $state = '', string $attributes = ''): void
{
    $escape = 'fourcmsAdminEscape';
    ?>
    <div class="fourcms-parent-picker" hidden>
        <button type="button" class="form-select<?= $state ?>" id="<?= $id ?>-toggle"
            aria-expanded="false" aria-controls="<?= $id ?>-panel"<?= $attributes ?>></button>
        <div class="fourcms-parent-panel" id="<?= $id ?>-panel" hidden>
            <label for="<?= $id ?>-query" class="form-label"><?= $escape($labels['filter']) ?></label>
            <input type="search" class="form-control" id="<?= $id ?>-query" autocomplete="off">
            <p class="form-hint" role="status" data-count="<?= $escape($labels['matches']) ?>"
                data-empty="<?= $escape($labels['no_matches']) ?>"></p>
            <div class="fourcms-parent-results"></div>
            <button type="button" class="btn btn-sm" hidden><?= $escape($labels['more']) ?></button>
        </div>
    </div>
    <?php
}

function fourcmsCategoryParentOptions(array $rows, array $children, array $excluded, string $root): array
{
    $options = [0 => $root];
    $pending = [];
    foreach (array_reverse($children[0] ?? []) as $id) {
        $pending[] = [$id, 0];
    }
    while ($pending !== []) {
        [$id, $depth] = array_pop($pending);
        if (isset($options[$id]) || !isset($rows[$id]) || isset($excluded[$id])) {
            continue;
        }
        $options[$id] = str_repeat('— ', min(4, $depth)) . $rows[$id]['cat_name'] . ' · ' . $id;
        foreach (array_reverse($children[$id] ?? []) as $child) {
            $pending[] = [$child, $depth + 1];
        }
    }
    return $options;
}

function fourcmsCategoryForm(
    array $rows,
    array $children,
    array $values,
    bool $editing,
    array $errors = [],
    ?int $originalHits = null,
    bool $conflict = false,
    array $lostPlacement = [],
): never
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $labels = fourcmsCategoryViewLabels();
    $id = (int) $values['cat_id'];
    fourcmsCategoryInventory($rows);
    $selectedParent = (int) $values['cat_parent_id'];
    $levels = fourcmsCategoryViewLevels($rows);
    $lostParent = fourcmsCategoryId($lostPlacement['cat_parent_id'] ?? null, true);
    $lostPosition = $lostPlacement['cat_position'] ?? '';
    $lostSibling = is_string($lostPosition) && str_starts_with($lostPosition, 'after:')
        ? fourcmsCategoryId(substr($lostPosition, 6)) : null;
    $lostPositionLabel = match ($lostPosition) {
        'keep' => $labels['keep'],
        'first' => $lang['at_beginning'],
        'last' => $lang['at_end'],
        default => $lostSibling === null ? '' : $lang['after'] . ' ' . trim(($rows[$lostSibling]['cat_name'] ?? '') . ' #' . $lostSibling),
    };
    $excluded = $editing ? array_fill_keys(fourcmsCategoryBranch($children, $id), true) : [];
    $parents = fourcmsCategoryParentOptions($rows, $children, $excluded, $lang['main_category']);
    $positions = $editing ? ['keep' => $labels['keep']] : [];
    $positions += ['first' => $lang['at_beginning'], 'last' => $lang['at_end']];
    foreach ($parents as $parent => $name) {
        $options = [];
        foreach ($children[$parent] ?? [] as $sibling) {
            if (isset($rows[$sibling]) && !isset($excluded[$sibling])) {
                $options['after:' . $sibling] = $lang['after'] . ' ' . $rows[$sibling]['cat_name'] . ' · ' . $sibling;
            }
        }
        if ($options !== []) {
            $positions[$parent] = ['label' => $name, 'options' => $options];
        }
    }
    $access = fourcmsCategoryAccessLabels();
    $accessKinds = [AUTH_ALL => 'public', AUTH_USER => 'registered', AUTH_ACL => 'group', AUTH_ADMIN => 'admin'];
    $visibilityNames = array_combine(array_keys($accessKinds), $labels['view_levels']);
    $parentLevel = $selectedParent === 0 ? AUTH_ALL : ($levels[$selectedParent] ?? AUTH_ADMIN);
    $visibility = $editing ? $levels[$id] : max($parentLevel, (int) $values['auth_viewcat']);
    if (!$editing && (isset($errors['cat_parent_id']) || isset($errors['auth_viewcat']))) {
        $visibility = null;
    }
    $snapshotParent = $editing ? (int) $rows[$id]['cat_parent_id'] : $selectedParent;
    $snapshotLocal = (int) ($editing ? $rows[$id]['auth_viewcat'] : $values['auth_viewcat']);
    $limited = $visibility !== null && $snapshotParent !== 0
        && isset($parents[$snapshotParent]) && $visibility > $snapshotLocal;
    $previewCaption = $editing ? 'view_saved' : ($errors === [] ? 'view_initial' : 'view_preview');
    foreach ($levels as $categoryId => $level) {
        $rows[$categoryId]['view_level'] = $level;
    }
    // Keep new permissions editable even before they have a dedicated group.
    $permissions = fourcmsCategoryPermissions();
    $groups = [
        ['auth_viewcat', 'auth_viewimage', 'auth_download'],
        ['auth_upload', 'auth_directupload', 'auth_sendpostcard'],
        ['auth_readcomment', 'auth_postcomment', 'auth_vote'],
    ];
    $groups[] = array_diff(array_keys($permissions), ...$groups);
    $action = $editing ? 'updatecat' : 'savecat';
    $returnId = $editing ? $id : (isset($rows[$selectedParent]) && !isset($errors['cat_parent_id']) ? $selectedParent : 0);
    if ($editing) {
        fourcmsCategoryHeader($rows[$id]['cat_name'], fourcmsCategoryTrailParents($rows, $snapshotParent), $returnId);
    } elseif ($returnId > 0) {
        fourcmsCategoryHeader($lang['nav_categories_add'], fourcmsCategoryTrailParents($rows, $returnId), $returnId);
    } else {
        fourcmsCategoryHeader();
    }
    ?>
    <div class="fourcms-categories">
        <?php if ($conflict || $errors !== []): ?>
            <div class="alert alert-<?= $conflict ? 'warning' : 'danger' ?> mb-0" role="alert">
                <?php if ($conflict): ?>
                    <p class="mb-1 fw-bold"><?= $escape($labels['edit_conflict']) ?></p>
                    <a class="alert-link" target="_blank" rel="noopener" href="<?= fourcmsCategoryHref('categories.php?action=editcat&cat_id=' . $id) ?>">
                        <?= $escape($labels['edit_latest']) ?>
                    </a>
                <?php else: ?>
                    <p class="mb-1 fw-bold"><?= $escape($labels['review']) ?></p>
                <?php endif; ?>
                <?php if ($errors !== []): ?>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($lostParent !== null || $lostPositionLabel !== ''): ?>
                    <p class="mt-2 mb-1 fw-bold"><?= $escape($labels['edit_draft_placement']) ?></p>
                    <ul class="mb-0">
                        <?php if ($lostParent !== null): ?>
                            <li><?= $escape($lang['field_parent']) ?> · <?= $escape($lostParent === 0 ? $lang['main_category']
                                : trim(($rows[$lostParent]['cat_name'] ?? '') . ' #' . $lostParent)) ?></li>
                        <?php endif; ?>
                        <?php if ($lostPositionLabel !== ''): ?>
                            <li><?= $escape($lang['cat_order'] . ' · ' . $lostPositionLabel) ?></li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($editing): ?>
            <nav class="fourcms-category-editor-actions fourcms-category-context-actions" aria-label="<?= $escape($labels['actions']) ?>">
                <span class="fourcms-category-id">#<?= $id ?></span>
                <?php if (fourcmsCategoryPath($rows, $id) !== null): ?>
                    <a class="btn" target="_blank" rel="noopener" aria-label="<?= $escape($labels['saved_gallery']) ?>"
                        href="<?= fourcmsCategoryHref('../categories.php?cat_id=' . $id) ?>">
                        <?= $escape($labels['saved_album']) ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M13 5h6v6m0-6-9 9m7-1v5H6V7h5"/>
                        </svg>
                    </a>
                <?php endif; ?>
                <a class="btn" href="<?= fourcmsCategoryHref('images.php?action=addimages&cat_id=' . $id . '#image-create-batch') ?>"><?= $escape($lang['nav_images_add']) ?></a>
            </nav>
        <?php endif; ?>
        <?php if ($editing): ?>
            <?php
            $summaryRow = $rows[$id];
            $summaryVisibility = (int) ($summaryRow['view_level'] ?? $levels[$id] ?? AUTH_ALL);
            $summaryStats = [
                [$lang['images'], (int) ($summaryRow['num_images'] ?? 0)],
                [$labels['inactive'], (int) ($summaryRow['inactive_images'] ?? 0)],
                [$labels['awaiting'], (int) ($summaryRow['pending_images'] ?? 0)],
                [$lang['sub_categories'], count($children[$id] ?? [])],
            ];
            ?>
            <section class="fourcms-category-summary" aria-label="<?= $escape($labels['summary']) ?>">
                <div class="fourcms-category-summary-state">
                    <span class="fourcms-category-summary-caption"><?= $escape($labels['column_visibility']) ?></span>
                    <span class="fourcms-category-visibility<?= $summaryVisibility !== AUTH_ALL ? ' fourcms-category-restricted' : '' ?>">
                        <?= $escape($access[$summaryVisibility] ?? $labels['view_unknown']) ?>
                    </span>
                </div>
                <dl class="fourcms-category-summary-stats">
                    <?php foreach ($summaryStats as [$statLabel, $statValue]): ?>
                        <div>
                            <dt><?= $escape($statLabel) ?></dt>
                            <dd><?= $statValue ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endif; ?>
        <form class="fourcms-category-form" method="post" action="<?= fourcmsCategoryHref('categories.php?action=' . $action) ?>"
            <?php if ($editing): ?>data-category-original-parent="<?= (int) $rows[$id]['cat_parent_id'] ?>"<?php endif; ?>>
            <?php fourcmsCategoryToken(); ?>
            <?php if ($editing): ?><input type="hidden" name="cat_id" value="<?= $id ?>"><?php endif; ?>
            <?php if ($editing && !$conflict): ?>
                <input type="hidden" name="category_edit_revision" value="<?= fourcmsCategoryEditRevision($rows[$id], $levels[$id]) ?>">
                <input type="hidden" name="category_parent_views"
                    value="<?= $escape(json_encode([0 => AUTH_ALL] + array_intersect_key($levels, $parents), JSON_THROW_ON_ERROR)) ?>">
                <input type="hidden" name="category_hits_at_open" value="<?= $originalHits ?? (int) $rows[$id]['cat_hits'] ?>">
            <?php endif; ?>
            <section class="card" aria-labelledby="category-details-heading">
                <div class="card-header">
                    <h2 class="card-title" id="category-details-heading"><?= $escape($labels['details']) ?></h2>
                </div>
                <div class="card-body fourcms-category-fields">
                    <?php
                    fourcmsCategoryField('cat_name', 'text', $lang['field_category_name'], (string) $values['cat_name'], $errors);
                    fourcmsCategoryField('cat_description', 'textarea', $lang['field_description'], (string) $values['cat_description'], $errors, hint: $labels['description_hint']);
                    ?>
                </div>
            </section>
            <section class="card" aria-labelledby="category-placement-heading">
                <div class="card-header">
                    <h2 class="card-title" id="category-placement-heading"><?= $escape($labels['placement']) ?></h2>
                </div>
                <div class="card-body fourcms-category-fields">
                    <?php
                    fourcmsCategoryField('cat_parent_id', 'select', $lang['field_parent'], (string) $values['cat_parent_id'], $errors, $parents, parentRows: $rows);
                    fourcmsCategoryField('cat_position', 'select', $lang['cat_order'], (string) $values['cat_position'], $errors, $positions, $labels['position']);
                    if ($editing) {
                        fourcmsCategoryField('cat_hits', 'number', $lang['field_hits'], (string) $values['cat_hits'], $errors, hint: $labels['hits_hint']);
                    }
                    ?>
                </div>
            </section>
            <section class="card" aria-labelledby="category-permissions-heading">
                <div class="card-header">
                    <h2 class="card-title" id="category-permissions-heading"><?= $escape($lang['permissions']) ?></h2>
                </div>
                <div class="card-body fourcms-category-permissions">
                    <div class="fourcms-category-permission-preview fourcms-category-field-wide"
                        data-visibility-preview="<?= $escape(json_encode($visibilityNames, JSON_THROW_ON_ERROR)) ?>"
                        data-preview-label="<?= $escape($labels['view_preview']) ?>"
                        data-unknown="<?= $escape($labels['view_unknown']) ?>" data-root-level="<?= AUTH_ALL ?>">
                        <span class="fourcms-category-permission-caption"><?= $escape($labels[$previewCaption]) ?></span>
                        <output aria-live="polite">
                            <span class="fourcms-category-visibility<?= $visibility !== AUTH_ALL ? ' fourcms-category-restricted' : '' ?>"><?= $escape($visibilityNames[$visibility ?? -1] ?? $labels['view_unknown']) ?></span>
                            <span data-visibility-limited<?= !$limited ? ' hidden' : '' ?>><?= $escape($labels['view_limited']) ?></span>
                            <?php if ($editing): ?>
                                <span class="fourcms-category-saved-visibility" data-saved-visibility="<?= $visibility ?>"
                                    hidden><?= $escape($labels['view_saved']) ?> · <?= $escape($visibilityNames[$visibility] ?? $labels['view_unknown']) ?></span>
                            <?php endif; ?>
                        </output>
                        <div class="fourcms-category-permission-links">
                            <a href="#category-auth_viewcat"><?= $escape($labels['view_edit_rule']) ?></a>
                            <a data-visibility-parent target="_blank" rel="noopener"<?= $limited
                                ? ' href="' . fourcmsCategoryHref('categories.php?action=editcat&cat_id=' . $snapshotParent) . '"' : ' hidden' ?>>
                                <?= $escape($labels['view_parent']) ?>
                            </a>
                        </div>
                        <p class="form-hint mb-0"><?= $escape($labels['view_hint']) ?></p>
                    </div>
                    <?php if (!$editing && $errors === [] && isset($rows[$selectedParent])): ?>
                        <p class="form-hint fourcms-category-field-wide mb-0"><?= $escape($labels['permission_defaults']) ?></p>
                    <?php endif; ?>
                    <?php foreach ($groups as $index => $fields):
                        $fields = array_intersect($fields, array_keys($permissions));
                        if (!$fields) continue;
                        ?>
                        <fieldset>
                            <legend><?= $escape($labels['permission_groups'][$index]) ?></legend>
                            <?php foreach ($fields as $field): ?>
                                <?php
                                $options = $access;
                                $value = (string) ($values[$field] ?? $permissions[$field]);
                                $stored = $editing ? (string) ($rows[$id][$field] ?? '') : '';
                                // A browser selects the first option when no value matches.
                                // Preserve a custom value only on the record that already owns it.
                                if ($stored !== '' && !isset($access[$stored])) {
                                    $options[$stored] = $labels['keep_access'] . ' (' . $stored . ')';
                                }
                                $choose = !isset($options[$value]) || isset($errors[$field]);
                                if ($choose) {
                                    $options = ['' => $labels['choose_access']] + $options;
                                    $value = '';
                                }
                                $hint = $field === 'auth_postcomment' ? $labels['comment_post_hint'] : '';
                                fourcmsCategoryField($field, 'select', $lang[$field], $value, $errors, $options, hint: $hint, required: $choose, accessKinds: $accessKinds);
                                ?>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endforeach; ?>
                </div>
            </section>
            <div class="fourcms-category-footer">
                <a class="btn" href="<?= fourcmsCategoryHref(fourcmsCategoryOutlineRoute($returnId)) ?>"><?= $escape($labels['cancel']) ?></a>
                <button class="btn btn-primary" type="submit"<?= $conflict ? ' disabled' : '' ?>><?= $escape($editing ? $lang['save_changes'] : $lang['nav_categories_add']) ?></button>
            </div>
        </form>
        <link rel="stylesheet" href="<?= $escape(ROOT_PATH . 'templates/fourcms-jodit.css') ?>">
        <script defer src="<?= $escape(ROOT_PATH . 'templates/fourcms-jodit.js') ?>"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (!window.Jodit) return;
                var textarea = document.getElementById('category-cat_description');
                if (!textarea || textarea.__jodit) return;
                var buttons = ['bold', 'italic', 'underline', 'strikethrough', '|', 'ul', 'ol', '|', 'link', '|', 'undo', 'redo'];
                var editor = Jodit.make(textarea, {
                    language: <?= json_encode(fourcmsAdminLabels()[0] === 'de' ? 'de' : 'en', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                    theme: document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'default',
                    toolbarButtonSize: 'small',
                    buttons: buttons,
                    buttonsMD: buttons,
                    buttonsSM: buttons,
                    buttonsXS: buttons,
                    height: 220,
                    statusbar: false,
                    showCharsCounter: false,
                    showWordsCounter: false,
                    showXPathInStatusbar: false,
                    disablePlugins: [
                        'about', 'ai-assistant', 'color', 'copy-format', 'file', 'filebrowser',
                        'font', 'fullsize', 'iframe', 'image', 'image-caption', 'image-processor',
                        'image-properties', 'media', 'poweredByJodit', 'preview', 'print', 'search',
                        'source', 'speech-recognize', 'spellcheck', 'symbols', 'table', 'table-keyboard-navigation',
                        'video', 'video-properties',
                    ],
                });
                textarea.__jodit = editor;
                if (editor.editor) {
                    editor.editor.setAttribute('role', 'textbox');
                    editor.editor.setAttribute('aria-multiline', 'true');
                    editor.editor.setAttribute('aria-labelledby', textarea.id + '-label');
                    editor.editor.setAttribute('aria-describedby', 'category-cat_description-hint');
                    editor.editor.setAttribute('tabindex', '0');
                }
            });
        </script>
    </div>
    <?php
    show_admin_footer();
    exit;
}

function fourcmsCategoryConfirm(array $rows, int $id, int $descendants, int $images, int $pending, string $revision, ?string $problem = null): never
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $labels = fourcmsCategoryViewLabels();
    $row = $rows[$id];
    fourcmsCategoryHeader($labels['delete_title'], fourcmsCategoryTrailParents($rows, $id), $id);
    ?>
    <div class="fourcms-categories">
        <form class="card fourcms-category-confirm" action="<?= fourcmsCategoryHref('categories.php?action=deletecat') ?>" method="post">
            <?php fourcmsCategoryToken(); ?>
            <input type="hidden" name="cat_id" value="<?= (int) $row['cat_id'] ?>">
            <input type="hidden" name="category_revision" value="<?= $escape($revision) ?>">
            <div class="card-header">
                <h2 class="card-title"><?= $escape($row['cat_name']) ?></h2>
            </div>
            <div class="card-body">
                <p><?= $escape($labels['delete_warning']) ?></p>
                <dl class="fourcms-category-permissions mb-0">
                    <div><dt><?= $escape($lang['sub_categories']) ?></dt><dd class="mb-0"><?= $descendants ?></dd></div>
                    <div><dt><?= $escape($lang['images']) ?></dt><dd class="mb-0"><?= $images ?></dd></div>
                    <div><dt><?= $escape($labels['pending']) ?></dt><dd class="mb-0"><?= $pending ?></dd></div>
                </dl>
                <?php if ($pending > 0): ?>
                    <div class="alert alert-warning mt-3 mb-0" id="category-delete-pending">
                        <p class="mb-1"><?= $escape($labels['delete_pending']) ?></p>
                        <a class="alert-link" href="<?= fourcmsCategoryHref('validateimages.php?action=validateimages') ?>"><?= $escape($lang['nav_images_validate']) ?></a>
                    </div>
                <?php endif; ?>
                <?php if ($problem !== null): ?>
                    <p class="alert alert-warning mt-3 mb-0" id="category-delete-media"><?= $escape($problem) ?></p>
                <?php endif; ?>
            </div>
            <div class="card-footer fourcms-category-footer">
                <a class="btn" href="<?= fourcmsCategoryHref(fourcmsCategoryOutlineRoute($id)) ?>"><?= $escape($labels['cancel']) ?></a>
                <button class="btn btn-danger" type="submit"<?= $pending > 0 || $problem !== null ? ' disabled' : '' ?>><?= $escape($lang['delete']) ?></button>
            </div>
        </form>
    </div>
    <?php
    show_admin_footer();
    exit;
}
