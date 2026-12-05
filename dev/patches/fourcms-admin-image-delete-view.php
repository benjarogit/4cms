<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsImageDeleteViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'title' => 'Bilder löschen',
            'confirm' => 'Bilder dauerhaft löschen',
            'impact' => 'Die ausgewählten Bilder, ihre Kommentare und Postkarten werden dauerhaft gelöscht. Die Galerie entfernt die Bilder auch aus der Merkliste und dem Suchindex.',
            'files' => 'Dateien auf dem Server',
            'remove_files' => 'Zugehörige lokale Bild- und Vorschaudateien löschen',
            'keep_files' => 'Alle Dateien behalten',
            'files_help' => 'Gemeinsam genutzte Dateien und Dateien, deren Zuordnung nicht geprüft werden kann, bleiben erhalten. Externe Dateien werden nicht abgerufen.',
            'ecards' => 'Postkarten',
            'selected' => 'Ausgewählte Bilder',
            'cancel' => 'Abbrechen',
            'back_to_batch' => 'Zurück zum Stapel',
            'back' => 'Zurück zur Bildsuche',
        ],
        'spanish' => [
            'title' => 'Eliminar imágenes',
            'confirm' => 'Eliminar imágenes definitivamente',
            'impact' => 'Las imágenes seleccionadas, sus comentarios y sus postales se eliminarán definitivamente. La galería también retirará las imágenes de la lista de guardados y del índice de búsqueda.',
            'files' => 'Archivos en el servidor',
            'remove_files' => 'Eliminar los archivos locales de imágenes y miniaturas asociados',
            'keep_files' => 'Conservar todos los archivos',
            'files_help' => 'Se conservarán los archivos compartidos y los archivos cuya relación no se pueda verificar. No se accederá a archivos externos.',
            'ecards' => 'Postales',
            'selected' => 'Imágenes seleccionadas',
            'cancel' => 'Cancelar',
            'back_to_batch' => 'Volver al lote',
            'back' => 'Volver a la búsqueda de imágenes',
        ],
        default => [
            'title' => 'Delete images',
            'confirm' => 'Permanently delete images',
            'impact' => 'The selected images, their comments and their e-cards will be permanently deleted. The gallery will also remove the images from the Lightbox and search index.',
            'files' => 'Files on the server',
            'remove_files' => 'Delete the associated local image and thumbnail files',
            'keep_files' => 'Keep all files',
            'files_help' => 'Shared files and files that cannot be verified as belonging to these images will be kept. Remote files will not be fetched.',
            'ecards' => 'E-cards',
            'selected' => 'Selected images',
            'cancel' => 'Cancel',
            'back_to_batch' => 'Back to batch',
            'back' => 'Return to image search',
        ],
    };
}

function fourcmsImageDeleteRender(
    array $rows,
    array $categories,
    string $back,
    ?string $revision = null,
    ?string $notice = null,
    bool $isError = false,
    bool $removeFiles = true,
    bool $isWarning = false,
    ?string $source = null,
): never {
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsImageDeleteViewCopy();
    $confirming = $revision !== null && $rows !== [];
    $backRoute = $back === 'images.php' || str_starts_with($back, 'images.php?') || fourcmsImagesIsAuditRoute($back)
        ? $back : 'images.php?action=modifyimages';
    if ($confirming && count($rows) === 1 && $source !== null) {
        $rowRoute = fourcmsImagesBack($source, (int) $rows[0]['image_id']);
        if (str_contains($rowRoute, '#')) {
            $backRoute = $rowRoute;
        }
    }
    if (!str_contains($backRoute, '#')) {
        $backRoute .= '#image-search-results';
    }
    $backHref = fourcmsImagesHref($backRoute);
    $fromBatch = fourcmsImagesIsBatchRoute($backRoute);
    $fromAudit = fourcmsImagesIsAuditRoute($backRoute);
    $backLabel = $fromAudit ? fourcmsImagesAuditBackLabel() : $copy[$fromBatch ? 'back_to_batch' : 'back'];
    $noticeStyle = $isError ? 'alert-danger' : ($isWarning ? 'alert-warning' : 'alert-success');
    show_admin_header('', [
        'title' => $copy['title'],
        'parents' => [[$fromBatch || $fromAudit ? $backLabel : $lang['nav_images_edit'], $backRoute]],
    ]);
    ?>
    <div class="d-grid gap-3">
        <?php if ($notice !== null && $notice !== ''): ?>
            <p class="alert <?= $noticeStyle ?> mb-0 text-break" id="image-delete-response" tabindex="-1" role="<?= $isError ? 'alert' : 'status' ?>">
                <?= $escape($notice) ?>
            </p>
        <?php endif; ?>
        <?php if ($confirming): ?>
            <form class="card" method="post" action="<?= fourcmsImagesHref(fourcmsImagesActionRoute('deleteimage', $source)) ?>#image-delete-response" aria-labelledby="image-delete-title">
                <?php fourcmsImagesToken(); ?>
                <input type="hidden" name="revision" value="<?= $escape($revision) ?>">
                <div class="card-header">
                    <h2 class="card-title" id="image-delete-title"><?= $escape($copy['confirm']) ?></h2>
                </div>
                <div class="card-body d-grid gap-3">
                    <p class="alert alert-warning mb-0"><?= $escape($copy['impact']) ?></p>
                    <dl class="d-flex flex-wrap column-gap-4 row-gap-2 mb-0" id="image-delete-totals">
                        <div><dt><?= $escape($copy['selected']) ?></dt><dd class="mb-0"><?= count($rows) ?></dd></div>
                        <div><dt><?= $escape($lang['nav_comments_main']) ?></dt><dd class="mb-0"><?= array_sum(array_column($rows, 'delete_comments')) ?></dd></div>
                        <div><dt><?= $escape($copy['ecards']) ?></dt><dd class="mb-0"><?= array_sum(array_column($rows, 'delete_ecards')) ?></dd></div>
                    </dl>
                    <ul class="list-group" role="list">
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $id = (int) $row['image_id'];
                            $categoryId = (int) $row['cat_id'];
                            $category = $categories[$categoryId] ?? ($categoryId > 0 ? 'ID ' . $categoryId : $lang['no_category']);
                            $preview = fourcmsImagesPreview($categoryId, (string) $row['image_thumb_file']);
                            ?>
                            <li class="list-group-item d-flex gap-3 align-items-start">
                                <input type="hidden" name="deleteimages[]" value="<?= $id ?>">
                                <?php if ($preview !== null): ?>
                                    <span class="avatar avatar-lg flex-shrink-0">
                                        <img src="<?= $escape($preview) ?>" alt="" loading="lazy" decoding="async">
                                    </span>
                                <?php endif; ?>
                                <div class="text-break">
                                    <h3 class="h4 mb-1"><?= $escape((string) $row['image_name']) ?></h3>
                                    <dl class="d-flex flex-wrap column-gap-3 row-gap-2 mb-0">
                                        <div><dt>ID</dt><dd class="mb-0"><?= $id ?></dd></div>
                                        <div><dt><?= $escape($lang['field_category']) ?></dt><dd class="mb-0"><?= $escape($category) ?></dd></div>
                                        <div><dt><?= $escape($lang['nav_comments_main']) ?></dt><dd class="mb-0"><?= (int) $row['delete_comments'] ?></dd></div>
                                        <div><dt><?= $escape($copy['ecards']) ?></dt><dd class="mb-0"><?= (int) $row['delete_ecards'] ?></dd></div>
                                    </dl>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <fieldset aria-describedby="image-delete-files-help">
                        <legend class="h4"><?= $escape($copy['files']) ?></legend>
                        <p class="form-hint mt-0" id="image-delete-files-help"><?= $escape($copy['files_help']) ?></p>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="delfromserver" id="image-delete-remove-files" value="1"<?= $removeFiles ? ' checked' : '' ?>>
                            <label class="form-check-label" for="image-delete-remove-files"><?= $escape($copy['remove_files']) ?></label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="radio" name="delfromserver" id="image-delete-keep-files" value="0"<?= $removeFiles ? '' : ' checked' ?>>
                            <label class="form-check-label" for="image-delete-keep-files"><?= $escape($copy['keep_files']) ?></label>
                        </div>
                    </fieldset>
                </div>
                <div class="card-footer d-flex justify-content-end flex-wrap gap-2">
                    <a class="btn" href="<?= $backHref ?>"><?= $escape($copy['cancel']) ?></a>
                    <button class="btn btn-danger" type="submit"><?= $escape($copy['confirm']) ?></button>
                </div>
            </form>
        <?php else: ?>
            <div><a class="btn" href="<?= $backHref ?>"><?= $escape($backLabel) ?></a></div>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}
