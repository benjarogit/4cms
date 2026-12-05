<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsImageEditViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'change_counters' => 'Zähler und Bewertung beim Speichern ändern',
            'details' => 'Bilddaten', 'visibility' => 'Sichtbarkeit und Kommentare', 'additional' => 'Zusätzliche Felder',
            'statistics' => 'Statistik und Bewertung', 'statistics_pending' => 'Zum Speichern ausgewählt',
            'statistics_hint' => 'Aktiviere diese Option, um alle vier Werte zu übernehmen.',
            'rating_hint' => 'Die Galerie zeigt Werte von 0 bis %d an, sobald Stimmen vorliegen.',
            'files' => 'Dateien', 'current' => 'Aktuelle Datei', 'replacement' => 'Datei ersetzen',
            'reference' => 'Dateiverweis', 'reference_hint' => 'Alternativ zum Hochladen einer Ersatzdatei.',
            'keywords_hint' => 'Trenne Tags durch Kommas.',
            'date_hint' => 'Zeitzone %s. Leer lassen für den aktuellen Zeitpunkt.',
            'remove_thumb' => 'Aktuelles Vorschaubild entfernen', 'visible' => 'In der Galerie veröffentlichen',
            'open_gallery' => 'Galerieseite in neuem Tab öffnen',
            'visible_hint' => 'Die Zugriffsrechte des Albums gelten weiterhin.',
            'comments_hint' => 'Ohne Häkchen blendet die Galerie die Diskussion aus.',
            'visibility_save' => 'Beide Einstellungen werden erst beim Speichern übernommen.',
            'apply_iptc' => 'IPTC-Vorschlag übernehmen', 'iptc_suggestion' => 'Vorschlag aus IPTC-Metadaten',
            'review' => 'Prüfe die markierten Felder.', 'cancel' => 'Abbrechen', 'back_to_batch' => 'Zurück zum Stapel',
            'back_to_list' => 'Zurück zur Bildliste',
        ],
        'spanish' => [
            'change_counters' => 'Cambiar los contadores y la valoración al guardar',
            'details' => 'Datos de la imagen', 'visibility' => 'Visibilidad y comentarios', 'additional' => 'Campos adicionales',
            'statistics' => 'Estadísticas y valoración', 'statistics_pending' => 'Seleccionado para guardar',
            'statistics_hint' => 'Activa esta opción para guardar los cuatro valores.',
            'rating_hint' => 'La galería muestra valores de 0 a %d cuando hay votos.',
            'files' => 'Archivos', 'current' => 'Archivo actual', 'replacement' => 'Reemplazar archivo',
            'reference' => 'Referencia a archivo', 'reference_hint' => 'Alternativa a subir un archivo de reemplazo.',
            'keywords_hint' => 'Separa las etiquetas con comas.',
            'date_hint' => 'Zona horaria %s. Si dejas el campo vacío, se usa la hora actual.',
            'remove_thumb' => 'Eliminar la miniatura actual', 'visible' => 'Publicar en la galería',
            'open_gallery' => 'Abrir la página de galería en otra pestaña',
            'visible_hint' => 'Los permisos del álbum siguen aplicándose.',
            'comments_hint' => 'Al desmarcar la casilla, la galería oculta la conversación.',
            'visibility_save' => 'Los cambios se aplican al guardar.',
            'apply_iptc' => 'Usar sugerencia IPTC', 'iptc_suggestion' => 'Sugerencia de los metadatos IPTC',
            'review' => 'Revisa los campos marcados.', 'cancel' => 'Cancelar', 'back_to_batch' => 'Volver al lote',
            'back_to_list' => 'Volver a la lista de imágenes',
        ],
        default => [
            'change_counters' => 'Change counters and rating when saving',
            'details' => 'Image details', 'visibility' => 'Visibility and comments', 'additional' => 'Additional fields',
            'statistics' => 'Statistics and rating', 'statistics_pending' => 'Selected for saving',
            'statistics_hint' => 'Enable this option to save all four values.',
            'rating_hint' => 'The gallery displays values from 0 to %d when votes exist.',
            'files' => 'Files', 'current' => 'Current file', 'replacement' => 'Replace file',
            'reference' => 'File reference', 'reference_hint' => 'An alternative to uploading a replacement file.',
            'keywords_hint' => 'Separate tags with commas.',
            'date_hint' => 'Time zone %s. Leave blank to use the current time.',
            'remove_thumb' => 'Remove current thumbnail', 'visible' => 'Publish in the gallery',
            'open_gallery' => 'Open gallery page in a new tab',
            'visible_hint' => 'The album’s access rules still apply.',
            'comments_hint' => 'Clearing this checkbox hides the discussion in the gallery.',
            'visibility_save' => 'Both settings take effect when you save.',
            'apply_iptc' => 'Use IPTC suggestion', 'iptc_suggestion' => 'Suggestion from IPTC metadata',
            'review' => 'Review the marked fields.', 'cancel' => 'Cancel', 'back_to_batch' => 'Back to batch',
            'back_to_list' => 'Back to the image list',
        ],
    };
}

function fourcmsImageEditField(
    string $field,
    string $label,
    string $value,
    array $errors,
    string $type = 'text',
    ?array $options = null,
    string $hint = '',
    ?string $suggestion = null,
    bool $required = false,
    ?int $maxLength = null,
): void {
    $escape = 'fourcmsAdminEscape';
    $name = $escape($field);
    $id = 'image-edit-' . $name;
    $error = $errors[$field] ?? null;
    if ($type === 'datetime-local') {
        [$type, $value] = fourcmsAdminEditorTimeInput($value, $error !== null);
    }
    $hasSuggestion = $suggestion !== null && $suggestion !== '';
    $described = array_filter([
        $hint !== '' ? $id . '-hint' : '',
        $error !== null ? $id . '-error' : '',
        $hasSuggestion ? $id . '-iptc' : '',
    ]);
    $attributes = $described === [] ? '' : ' aria-describedby="' . implode(' ', $described) . '"';
    $attributes .= $error !== null ? ' aria-invalid="true"' : '';
    $attributes .= $required ? ' required' : '';
    $attributes .= $maxLength !== null ? ' maxlength="' . $maxLength . '"' : '';
    if ($type === 'textarea' && preg_match('/\Aimage_keywords(?:_[0-9]+)?\z/', $field)) {
        $attributes .= ' data-fourcms-keywords="' . $id . '-hint"';
    }
    $invalid = $error !== null ? ' is-invalid' : '';
    ?>
    <div<?= $type === 'textarea' ? ' class="fourcms-image-edit-wide"' : '' ?>>
        <?php if ($type === 'checkbox'): ?>
            <input type="hidden" name="<?= $name ?>" value="0">
            <label class="form-check">
                <input class="form-check-input<?= $invalid ?>" type="checkbox" id="<?= $id ?>" name="<?= $name ?>" value="1"
                    <?= $value === '1' ? 'checked' : '' ?><?= $attributes ?>>
                <span class="form-check-label"><?= $escape($label) ?></span>
            </label>
        <?php else: ?>
            <label class="form-label" for="<?= $id ?>"><?= $escape($label) ?></label>
        <?php endif; ?>
        <?php if ($options !== null): ?>
            <select class="form-select<?= $invalid ?>" id="<?= $id ?>" name="<?= $name ?>"<?= $attributes ?>>
                <?php foreach ($options as $key => $title): ?>
                    <option value="<?= $escape((string) $key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= $escape($title) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($type === 'textarea'): ?>
            <textarea class="form-control<?= $invalid ?>" id="<?= $id ?>" name="<?= $name ?>" rows="4"<?= $attributes ?>><?= $escape($value) ?></textarea>
        <?php elseif ($type === 'file'): ?>
            <input class="form-control<?= $invalid ?>" type="file" id="<?= $id ?>" name="<?= $name ?>"<?= $attributes ?>>
        <?php elseif ($type !== 'checkbox'): ?>
            <input class="form-control<?= $invalid ?>" type="<?= $type === 'datetime-local' ? 'datetime-local' : 'text' ?>" id="<?= $id ?>" name="<?= $name ?>" value="<?= $escape($value) ?>"<?= $attributes ?>
                <?= $type === 'datetime-local' ? 'step="1"' : '' ?>
                <?= in_array($type, ['numeric', 'decimal'], true) ? 'inputmode="' . $type . '"' : '' ?>>
        <?php endif; ?>
        <?php if ($hint !== ''): ?>
            <p class="form-hint mb-0" id="<?= $id ?>-hint"><?= $escape($hint) ?></p>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p class="invalid-feedback d-block mb-0" id="<?= $id ?>-error"><?= $escape($error) ?></p>
        <?php endif; ?>
        <?php if ($hasSuggestion): ?>
            <?php $copy = fourcmsImageEditViewCopy(); ?>
            <div class="fourcms-image-edit-iptc">
                <p id="<?= $id ?>-iptc"><strong><?= $escape($copy['iptc_suggestion']) ?></strong><span><?= $escape($suggestion) ?></span></p>
                <button class="btn btn-sm" type="submit" name="use_iptc" value="<?= $name ?>" formnovalidate
                    aria-label="<?= $escape($copy['apply_iptc'] . ' · ' . $label) ?>"><?= $escape($copy['apply_iptc']) ?></button>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function fourcmsImageEditRender(
    array $row,
    array $values,
    array $categories,
    array $owners,
    array $additional,
    string $revision,
    array $errors = [],
    ?string $notice = null,
    array $iptc = [],
    ?string $source = null,
    bool $saved = false,
): never {
    global $lang, $config;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsImageEditViewCopy();
    $creditCopy = fourcmsImageCreditCopy();
    $credit = array_key_exists('fourcms_credit', $row)
        ? fourcmsImageCreditRead(MEDIA_PATH . '/' . (int) $row['cat_id'], $row['image_media_file']) : [];
    $creditDigest = $credit === [] ? null : fourcmsImageCreditDigest($credit);
    $id = (int) $row['image_id'];
    $back = fourcmsImagesBack($source, $id);
    $fromBatch = fourcmsImagesIsBatchRoute($back);
    $fromAudit = fourcmsImagesIsAuditRoute($back);
    $backLabel = $fromAudit ? fourcmsImagesAuditBackLabel() : $copy[$fromBatch ? 'back_to_batch' : 'back_to_list'];
    [$galleryState, $galleryRoute] = fourcmsImagesGalleryDestination($row, isset($categories[(int) $row['cat_id']]));
    $preview = fourcmsImagesPreview((int) $row['cat_id'], $row['image_thumb_file']);
    $yesNo = ['1' => $lang['yes'], '0' => $lang['no']];
    $thumbError = $errors['delete_thumb_file'] ?? null;
    $counterFields = [
        'image_hits' => $lang['field_hits'], 'image_downloads' => $lang['field_downloads'],
        'image_rating' => $lang['field_rating'], 'image_votes' => $lang['field_votes'],
    ];
    $fieldLabels = [
        'image_name' => $lang['field_image_name'], 'cat_id' => $lang['field_category'],
        'user_id' => $lang['user'], 'image_description' => $lang['field_description'],
        'image_keywords' => $lang['field_keywords'], 'image_date' => $lang['field_date'],
        'image_active' => $copy['visible'], 'image_allow_comments' => $lang['field_allow_comments'],
        'update_counters' => $copy['change_counters'],
        'file' => $copy['replacement'] . ' · ' . $lang['image_file'],
        'remote_file' => $copy['reference'] . ' · ' . $lang['image_file'],
        'thumb_file' => $copy['replacement'] . ' · ' . $lang['thumb'],
        'remote_thumb_file' => $copy['reference'] . ' · ' . $lang['thumb'],
        'image_download_url' => $lang['field_download_url'],
    ] + $counterFields;
    if ($row['image_thumb_file'] !== '') {
        $fieldLabels['delete_thumb_file'] = $copy['remove_thumb'];
    }
    foreach ($additional as $field => $definition) {
        $fieldLabels[$field] = strip_tags($definition[0]);
    }
    $counterOptionError = $errors['update_counters'] ?? null;
    $updateCounters = ($values['update_counters'] ?? '0') === '1';
    $statisticsOpen = $updateCounters || $counterOptionError !== null || array_intersect_key($errors, $counterFields) !== [];
    show_admin_header('<link rel="stylesheet" href="' . $escape(ROOT_PATH . 'admin/fourcms-admin-image-edit.css?v=5c52aa617943') . '">'
        . fourcmsAdminKeywordAssets(), [
        'title' => trim((string) $row['image_name']) !== '' ? $row['image_name'] : 'ID ' . $id,
        'parents' => [[$fromBatch || $fromAudit ? $backLabel : $lang['nav_images_edit'], $back]],
    ]);
    ?>
    <div class="fourcms-image-edit">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <p class="d-flex flex-wrap align-items-center gap-2 text-secondary mb-0">
                <span>ID <?= $id ?></span>
                <span class="badge"><?= $escape($galleryState) ?></span>
            </p>
            <?php if ($galleryRoute !== null): ?>
                <a class="btn" href="<?= fourcmsImagesHref($galleryRoute) ?>" target="_blank" rel="noopener"><?= $escape($copy['open_gallery']) ?></a>
            <?php endif; ?>
        </div>
        <?php if ($saved): ?>
            <div class="alert alert-info mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <p class="mb-0" id="image-edit-response" role="status" tabindex="-1"><?= $escape($notice) ?></p>
                <a class="btn" href="<?= fourcmsImagesHref($back) ?>"><?= $escape($backLabel) ?></a>
            </div>
        <?php elseif ($notice !== null && $notice !== ''): ?>
            <p class="alert alert-info mb-0" role="status"<?= $errors === [] ? ' id="image-edit-response" tabindex="-1"' : '' ?>><?= $escape($notice) ?></p>
        <?php endif; ?>
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger mb-0" role="alert">
                <p class="fw-semibold mb-1" id="image-edit-response" tabindex="-1"><?= $escape($copy['review']) ?></p>
                <ul class="mb-0">
                    <?php foreach ($errors as $field => $error): ?>
                        <li>
                            <?php if ($field !== 'general' && isset($fieldLabels[$field])): ?>
                                <a class="alert-link" href="#image-edit-<?= $escape($field) ?>"><?= $escape($fieldLabels[$field]) ?></a>
                            <?php endif; ?>
                            <?= $escape($error) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php
            $saveRoute = fourcmsImagesActionRoute('updateimage', $source) . '&' . http_build_query([
                'retry_image' => $id, 'upload_lang' => $config['language_dir'],
            ], '', '&', PHP_QUERY_RFC3986);
        ?>
        <form class="fourcms-image-edit-form" method="post" enctype="multipart/form-data" action="<?= fourcmsImagesHref($saveRoute) ?>#image-edit-response">
            <?php fourcmsImagesToken(); ?>
            <input type="hidden" name="image_id" value="<?= $id ?>">
            <input type="hidden" name="revision" value="<?= $escape($revision) ?>">
            <?php if ($iptc !== []): ?>
                <?php // Keep Enter in a text field assigned to saving the form. ?>
                <button type="submit" hidden><?= $escape($lang['save_changes']) ?></button>
            <?php endif; ?>
            <div class="fourcms-image-edit-stack">
                <?php if ($creditDigest !== null): ?>
                    <section class="card" id="image-edit-credit" aria-labelledby="image-edit-credit-title">
                        <div class="card-header">
                            <h3 class="card-title" id="image-edit-credit-title"><?= $escape($creditCopy['proposal']) ?></h3>
                        </div>
                        <div class="card-body">
                            <p class="text-break"><?= $escape(fourcmsImageCreditText($credit)) ?></p>
                            <?php if ($row['fourcms_credit'] === $creditDigest): ?>
                                <p><?= $escape($creditCopy['confirmed']) ?></p>
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_credit" value="1">
                                    <span class="form-check-label"><?= $escape($creditCopy['remove']) ?></span>
                                </label>
                            <?php else: ?>
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="confirm_credit" value="<?= $escape($creditDigest) ?>">
                                    <span class="form-check-label"><?= $escape($creditCopy['confirm']) ?></span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>
                <section class="card" aria-labelledby="image-edit-details">
                    <div class="card-header">
                        <h3 class="card-title" id="image-edit-details"><?= $escape($copy['details']) ?></h3>
                    </div>
                    <div class="card-body fourcms-image-edit-fields">
                        <div class="fourcms-image-edit-wide">
                            <?php fourcmsImageEditField('image_name', $fieldLabels['image_name'], $values['image_name'], $errors, suggestion: $iptc['image_name'] ?? null, required: true, maxLength: 255); ?>
                        </div>
                        <?php
                        fourcmsImageEditField('cat_id', $fieldLabels['cat_id'], $values['cat_id'], $errors, options: ['' => $lang['select_category']] + $categories, required: true);
                        fourcmsImageEditField('user_id', $fieldLabels['user_id'], $values['user_id'], $errors, options: $owners);
                        fourcmsImageEditField('image_description', $fieldLabels['image_description'], $values['image_description'], $errors, 'textarea', suggestion: $iptc['image_description'] ?? null);
                        fourcmsImageEditField('image_keywords', $fieldLabels['image_keywords'], $values['image_keywords'], $errors, 'textarea', hint: $copy['keywords_hint'], suggestion: $iptc['image_keywords'] ?? null);
                        fourcmsImageEditField('image_date', $fieldLabels['image_date'], $values['image_date'], $errors, 'datetime-local',
                            hint: sprintf($copy['date_hint'], fourcmsAdminDateZone()), suggestion: $iptc['image_date'] ?? null);
                        ?>
                    </div>
                </section>
                <section class="card" aria-labelledby="image-edit-visibility">
                    <div class="card-header">
                        <h3 class="card-title" id="image-edit-visibility"><?= $escape($copy['visibility']) ?></h3>
                    </div>
                    <div class="card-body">
                        <p class="form-hint mt-0 mb-3"><?= $escape($copy['visibility_save']) ?></p>
                        <div class="fourcms-image-edit-fields">
                            <?php
                            fourcmsImageEditField('image_active', $fieldLabels['image_active'], $values['image_active'], $errors, 'checkbox', hint: $copy['visible_hint']);
                            fourcmsImageEditField('image_allow_comments', $fieldLabels['image_allow_comments'], $values['image_allow_comments'], $errors, 'checkbox', hint: $copy['comments_hint']);
                            ?>
                        </div>
                    </div>
                </section>
                <details class="card fourcms-image-edit-counters"<?= $statisticsOpen ? ' open' : '' ?>>
                    <summary class="card-header">
                        <span class="card-title"><?= $escape($copy['statistics']) ?></span>
                        <span class="badge fourcms-image-edit-counters-state"><?= $escape($copy['statistics_pending']) ?></span>
                    </summary>
                    <div class="card-body fourcms-image-edit-fields">
                        <div class="fourcms-image-edit-wide">
                            <label class="form-check mb-0">
                                <input class="form-check-input<?= $counterOptionError !== null ? ' is-invalid' : '' ?>"
                                    type="checkbox" id="image-edit-update_counters" name="update_counters" value="1"<?= $updateCounters ? ' checked' : '' ?>
                                    aria-describedby="image-edit-counters-hint<?= $counterOptionError !== null ? ' image-edit-counters-error' : '' ?>"<?= $counterOptionError !== null ? ' aria-invalid="true"' : '' ?>>
                                <span class="form-check-label"><?= $escape($fieldLabels['update_counters']) ?></span>
                            </label>
                            <p class="form-hint mb-0" id="image-edit-counters-hint"><?= $escape($copy['statistics_hint']) ?></p>
                            <?php if ($counterOptionError !== null): ?>
                                <p class="invalid-feedback d-block mb-0" id="image-edit-counters-error"><?= $escape($counterOptionError) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php foreach ($counterFields as $field => $label): ?>
                            <?php
                            $isRating = $field === 'image_rating';
                            fourcmsImageEditField($field, $label, $values[$field], $errors,
                                $isRating ? 'decimal' : 'numeric', hint: $isRating ? sprintf($copy['rating_hint'], MAX_RATING) : '');
                            ?>
                        <?php endforeach; ?>
                    </div>
                </details>
                <?php if ($additional !== []): ?>
                    <section class="card" aria-labelledby="image-edit-additional">
                        <div class="card-header">
                            <h3 class="card-title" id="image-edit-additional"><?= $escape($copy['additional']) ?></h3>
                        </div>
                        <div class="card-body fourcms-image-edit-fields">
                            <?php foreach ($additional as $field => [, $type, $required]): ?>
                                <?php
                                $value = $values[$field] ?? '';
                                $options = $type === 'radio' ? $yesNo : null;
                                fourcmsImageEditField($field, $fieldLabels[$field], $value, $errors, $type === 'textarea' ? 'textarea' : 'text', $options, required: (int) $required === 1);
                                ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
            <section class="card" aria-labelledby="image-edit-files">
                <div class="card-header">
                    <h3 class="card-title" id="image-edit-files"><?= $escape($copy['files']) ?></h3>
                </div>
                <div class="card-body fourcms-image-edit-stack">
                    <fieldset class="fourcms-image-edit-media">
                        <legend><?= $escape($lang['image_file']) ?></legend>
                        <?php if ($row['image_media_file'] !== ''): ?>
                            <p class="fourcms-image-edit-current"><strong><?= $escape($copy['current']) ?></strong><span><?= $escape($row['image_media_file']) ?></span></p>
                        <?php endif; ?>
                        <?php
                        $formats = (string) ($config['allowed_mediatypes'] ?? '');
                        fourcmsImageEditField('file', $fieldLabels['file'], '', $errors, 'file', hint: $formats !== '' ? $lang['allowed_mediatypes_desc'] . $formats : '');
                        fourcmsImageEditField('remote_file', $fieldLabels['remote_file'], $values['remote_file'], $errors, hint: $copy['reference_hint']);
                        ?>
                    </fieldset>
                    <fieldset class="fourcms-image-edit-media">
                        <legend><?= $escape($lang['thumb']) ?></legend>
                        <?php if ($preview !== null): ?>
                            <img class="fourcms-image-edit-preview" src="<?= $escape($preview) ?>" alt="" decoding="async">
                        <?php endif; ?>
                        <?php if ($row['image_thumb_file'] !== ''): ?>
                            <p class="fourcms-image-edit-current"><strong><?= $escape($copy['current']) ?></strong><span><?= $escape($row['image_thumb_file']) ?></span></p>
                            <div>
                                <label class="form-check">
                                    <input class="form-check-input<?= $thumbError !== null ? ' is-invalid' : '' ?>" type="checkbox" id="image-edit-delete_thumb_file" name="delete_thumb_file" value="1"
                                        <?= $values['delete_thumb_file'] === '1' ? 'checked' : '' ?><?= $thumbError !== null ? ' aria-invalid="true" aria-describedby="image-edit-thumb-error"' : '' ?>>
                                    <span class="form-check-label"><?= $escape($fieldLabels['delete_thumb_file']) ?></span>
                                </label>
                                <?php if ($thumbError !== null): ?>
                                    <p class="invalid-feedback d-block mb-0" id="image-edit-thumb-error"><?= $escape($thumbError) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php
                        fourcmsImageEditField('thumb_file', $fieldLabels['thumb_file'], '', $errors, 'file');
                        fourcmsImageEditField('remote_thumb_file', $fieldLabels['remote_thumb_file'], $values['remote_thumb_file'], $errors, hint: $copy['reference_hint']);
                        ?>
                    </fieldset>
                    <?php fourcmsImageEditField('image_download_url', $fieldLabels['image_download_url'], $values['image_download_url'], $errors); ?>
                </div>
            </section>
            <div class="fourcms-image-edit-actions">
                <a class="btn" href="<?= fourcmsImagesHref($back) ?>"><?= $escape($fromBatch || $fromAudit ? $backLabel : $copy['cancel']) ?></a>
                <button class="btn" type="reset"><?= $escape($lang['reset']) ?></button>
                <button class="btn btn-primary" type="submit"><?= $escape($lang['save_changes']) ?></button>
            </div>
        </form>
    </div>
    <?php
    show_admin_footer();
    exit;
}
