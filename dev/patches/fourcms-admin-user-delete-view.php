<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsUserDeleteViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'confirm' => 'Ausgewählte Konten dauerhaft löschen',
            'external_confirm' => 'Galeriedaten dauerhaft entfernen',
            'impact' => 'Die ausgewählten Konten werden dauerhaft gelöscht. Lege fest, wie mit ihren Bildern und Kommentaren verfahren werden soll.',
            'external_impact' => 'Die Galerie entfernt die Daten gemäß deiner Auswahl dauerhaft. Die Konten werden weiterhin in der externen Benutzerverwaltung geführt.',
            'scope' => 'Zugehörige Galeriedaten',
            'published' => 'Veröffentlichte Bilder',
            'pending' => 'Bilder zur Freischaltung',
            'authored_comments' => 'Verfasste Kommentare',
            'image_comments' => 'Kommentare zu betroffenen Bildern',
            'postcards' => 'Postkarten',
            'lightboxes' => 'Merklisten',
            'memberships' => 'Gruppenmitgliedschaften',
            'sessions' => 'Galeriesitzungen',
            'overlap' => 'Verfasste Kommentare zu betroffenen Bildern können in beiden Kommentarzahlen enthalten sein.',
            'images' => 'Bilder',
            'images_keep' => 'Bilder behalten und dem Gastkonto zuordnen',
            'images_remove' => 'Veröffentlichte und ausstehende Bilder löschen',
            'images_impact' => 'Dabei werden zugehörige Kommentare, Postkarten und Verweise in Merklisten entfernt. Ausschließlich diesen Bildern zugeordnete lokale Dateien werden gelöscht, sofern ihre Zuordnung geprüft werden kann. Die Kommentarauswahl unten gilt für Kommentare zu anderen Bildern.',
            'comments' => 'Von den ausgewählten Konten verfasste Kommentare',
            'comments_keep' => 'Kommentare dem Gastkonto zuordnen und angezeigte Namen beibehalten',
            'comments_remove' => 'Verfasste Kommentare löschen',
            'cancel' => 'Abbrechen',
            'back' => 'Zum Benutzerverzeichnis',
        ],
        'spanish' => [
            'confirm' => 'Eliminar las cuentas seleccionadas definitivamente',
            'external_confirm' => 'Eliminar los datos de la galería definitivamente',
            'impact' => 'Las cuentas seleccionadas se eliminarán definitivamente. Decide qué hacer con sus imágenes y comentarios.',
            'external_impact' => 'La galería elimina definitivamente los datos según tus opciones. Las cuentas siguen en el sistema externo de gestión de usuarios.',
            'scope' => 'Datos asociados en la galería',
            'published' => 'Imágenes publicadas',
            'pending' => 'Imágenes pendientes de aprobación',
            'authored_comments' => 'Comentarios escritos',
            'image_comments' => 'Comentarios de las imágenes afectadas',
            'postcards' => 'Postales',
            'lightboxes' => 'Listas de imágenes guardadas',
            'memberships' => 'Membresías en grupos',
            'sessions' => 'Sesiones de la galería',
            'overlap' => 'Los comentarios escritos en imágenes afectadas pueden aparecer en ambos recuentos de comentarios.',
            'images' => 'Imágenes',
            'images_keep' => 'Conservar las imágenes y asignarlas a la cuenta de invitado',
            'images_remove' => 'Eliminar imágenes publicadas y pendientes',
            'images_impact' => 'También se eliminan los comentarios, las postales y las referencias en Lightbox de esas imágenes. Los archivos locales se eliminan si se puede confirmar su uso exclusivo. La opción de comentarios se aplica a los comentarios de otras imágenes.',
            'comments' => 'Comentarios escritos por las cuentas seleccionadas',
            'comments_keep' => 'Asignar los comentarios a la cuenta de invitado y conservar los nombres visibles',
            'comments_remove' => 'Eliminar los comentarios escritos',
            'cancel' => 'Cancelar',
            'back' => 'Volver al directorio de usuarios',
        ],
        default => [
            'confirm' => 'Permanently delete selected accounts',
            'external_confirm' => 'Permanently remove gallery data',
            'impact' => 'The selected accounts will be permanently deleted. Choose what to do with their images and comments.',
            'external_impact' => 'The gallery permanently removes data according to your choices. The accounts remain in the external user management system.',
            'scope' => 'Associated gallery data',
            'published' => 'Published images',
            'pending' => 'Images awaiting approval',
            'authored_comments' => 'Authored comments',
            'image_comments' => 'Comments on affected images',
            'postcards' => 'Postcards',
            'lightboxes' => 'Lightboxes',
            'memberships' => 'Group memberships',
            'sessions' => 'Gallery sessions',
            'overlap' => 'Comments written on affected images may appear in both comment counts.',
            'images' => 'Images',
            'images_keep' => 'Keep images and transfer ownership to Guest',
            'images_remove' => 'Delete published and pending images',
            'images_impact' => 'This also removes their comments, postcards and Lightbox references. Local files are deleted when their exclusive use can be verified. The comment choice below applies to comments on other images.',
            'comments' => 'Comments authored by the selected accounts',
            'comments_keep' => 'Transfer comments to Guest and keep the displayed names',
            'comments_remove' => 'Delete authored comments',
            'cancel' => 'Cancel',
            'back' => 'Return to the user directory',
        ],
    };
}

function fourcmsUserDeleteView(
    array $rows,
    array $counts,
    string $back,
    ?string $ticket = null,
    ?string $notice = null,
    string $kind = 'success',
    bool $external = false,
    array $selection = [],
): void {
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsUserDeleteViewCopy();
    $confirming = $rows !== [] && $ticket !== null;
    $backHref = fourcmsUsersHref($back === 'users.php' || str_starts_with($back, 'users.php?')
        ? $back : 'users.php?action=modifyusers');
    $label = $copy[$external ? 'external_confirm' : 'confirm'];
    $noticeStyle = match ($kind) { 'success' => 'success', 'warning' => 'warning', default => 'danger' };
    $countFields = ['published', 'pending', 'authored_comments', 'image_comments', 'postcards', 'lightboxes', 'memberships', 'sessions'];
    ?>
    <div class="d-grid gap-3">
        <?php if ($notice !== null && $notice !== ''): ?>
            <p class="alert alert-<?= $noticeStyle ?> text-body mb-0 text-break" role="<?= $noticeStyle === 'danger' ? 'alert' : 'status' ?>"><?= $escape($notice) ?></p>
        <?php endif; ?>
        <?php if ($confirming): ?>
            <form class="card" method="post" action="<?= fourcmsUsersHref('users.php?action=deleteuser') ?>" aria-labelledby="acp-user-delete-title">
                <?php fourcmsUsersToken(); ?>
                <input type="hidden" name="revision" value="<?= $escape($ticket) ?>">
                <div class="card-header">
                    <h2 class="card-title" id="acp-user-delete-title"><?= $escape($label) ?></h2>
                </div>
                <div class="card-body d-grid gap-3">
                    <p class="alert alert-warning text-body mb-0"><?= $escape($copy[$external ? 'external_impact' : 'impact']) ?></p>
                    <ul class="list-group" role="list">
                        <?php foreach ($rows as $row): ?>
                            <?php $id = (int) $row['user_id']; ?>
                            <li class="list-group-item d-flex gap-2 flex-wrap align-items-baseline">
                                <input type="hidden" name="deleteusers[]" value="<?= $id ?>">
                                <strong class="text-break"><?= $escape((string) $row['user_name']) ?></strong>
                                <span class="text-secondary">ID <?= $id ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="border-top pt-3">
                        <h3 class="h4"><?= $escape($copy['scope']) ?></h3>
                        <dl class="row g-2 mb-2">
                            <?php foreach ($countFields as $field): ?>
                                <div class="col-6 col-lg-3">
                                    <dt><?= $escape($copy[$field]) ?></dt>
                                    <dd class="mb-1"><?= (int) $counts[$field] ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                        <p class="form-hint mb-0"><?= $escape($copy['overlap']) ?></p>
                    </div>
                    <fieldset class="border-top pt-3">
                        <legend class="h4"><?= $escape($copy['images']) ?></legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="delimages" id="acp-user-delete-keep-images" value="0" required
                                <?= (string) ($selection['delimages'] ?? '0') !== '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="acp-user-delete-keep-images"><?= $escape($copy['images_keep']) ?></label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="radio" name="delimages" id="acp-user-delete-remove-images" value="1" required
                                aria-describedby="acp-user-delete-images-impact"<?= (string) ($selection['delimages'] ?? '0') === '1' ? ' checked' : '' ?>>
                            <label class="form-check-label" for="acp-user-delete-remove-images"><?= $escape($copy['images_remove']) ?></label>
                            <p class="form-hint mb-0" id="acp-user-delete-images-impact"><?= $escape($copy['images_impact']) ?></p>
                        </div>
                    </fieldset>
                    <fieldset class="border-top pt-3">
                        <legend class="h4"><?= $escape($copy['comments']) ?></legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="delcomments" id="acp-user-delete-keep-comments" value="0" required
                                <?= (string) ($selection['delcomments'] ?? '0') !== '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="acp-user-delete-keep-comments"><?= $escape($copy['comments_keep']) ?></label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="radio" name="delcomments" id="acp-user-delete-remove-comments" value="1" required
                                <?= (string) ($selection['delcomments'] ?? '0') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="acp-user-delete-remove-comments"><?= $escape($copy['comments_remove']) ?></label>
                        </div>
                    </fieldset>
                </div>
                <div class="card-footer d-flex gap-2 flex-wrap justify-content-end">
                    <a class="btn" href="<?= $backHref ?>"><?= $escape($copy['cancel']) ?></a>
                    <button class="btn btn-danger" type="submit"><?= $escape($label) ?></button>
                </div>
            </form>
        <?php else: ?>
            <div><a class="btn" href="<?= $backHref ?>"><?= $escape($copy['back']) ?></a></div>
        <?php endif; ?>
    </div>
    <?php
}
