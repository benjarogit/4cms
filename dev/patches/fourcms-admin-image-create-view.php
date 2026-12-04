<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fourcms-admin-image-edit-view.php';

function fourcmsImageCreateViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'empty' => 'Lege zuerst eine Kategorie an.',
            'count' => 'Anzahl der Bilder', 'new_batch' => 'Neue Stapelanlage öffnen',
            'batch_entries' => 'Bilder im Stapel', 'entry_error' => 'Eingaben prüfen',
            'start_category' => 'Startkategorie',
            'back_to_entries' => 'Zur Bildauswahl',
            'results' => 'Ergebnis der Stapelanlage', 'reselect' => 'Wähle die lokalen Dateien für die noch offenen Bilder erneut aus.',
            'visibility' => 'Sichtbarkeit', 'optional' => 'optional', 'local_file' => 'Lokale Datei',
            'source' => 'Wähle eine lokale Datei oder gib einen Dateiverweis an.',
            'submitting' => 'Bilder werden übermittelt. Das Ergebnis erscheint auf der nächsten Seite.',
        ],
        'spanish' => [
            'empty' => 'Crea primero una categoría.',
            'count' => 'Número de imágenes', 'new_batch' => 'Abrir un nuevo lote',
            'batch_entries' => 'Imágenes del lote', 'entry_error' => 'Revisar campos',
            'start_category' => 'Categoría inicial',
            'back_to_entries' => 'Volver a la selección de imágenes',
            'results' => 'Resultado de la carga por lotes', 'reselect' => 'Vuelve a seleccionar los archivos locales de las imágenes pendientes.',
            'visibility' => 'Visibilidad', 'optional' => 'opcional', 'local_file' => 'Archivo local',
            'source' => 'Selecciona un archivo local o indica una referencia a un archivo.',
            'submitting' => 'Enviando imágenes. El resultado aparecerá en la siguiente página.',
        ],
        default => [
            'empty' => 'Create a category before adding images.',
            'count' => 'Number of images', 'new_batch' => 'Open a new batch',
            'batch_entries' => 'Images in batch', 'entry_error' => 'Review fields',
            'start_category' => 'Starting category',
            'back_to_entries' => 'Back to entry selection',
            'results' => 'Batch results', 'reselect' => 'Select the local files again for the remaining images.',
            'visibility' => 'Visibility', 'optional' => 'optional', 'local_file' => 'Local file',
            'source' => 'Choose a local file or enter a file reference.',
            'submitting' => 'Submitting images. The result will appear on the next page.',
        ],
    };
}

function fourcmsImageCreateRow(int $number, int $position, array $values, array $categories, array $owners, array $additional, array $errors): void
{
    global $lang, $config;
    $escape = 'fourcmsAdminEscape';
    $edit = fourcmsImageEditViewCopy();
    $copy = fourcmsImageCreateViewCopy();
    $yesNo = ['1' => $lang['yes'], '0' => $lang['no']];
    $rowFieldErrors = array_diff_key($errors, ['general' => true]);
    $fieldErrors = [];
    foreach ($rowFieldErrors as $field => $message) {
        $fieldErrors[$field . '_' . $number] = $message;
    }

    $renderField = static function (
        string $field,
        string $label,
        string $type = 'text',
        ?array $options = null,
        string $hint = '',
        bool $required = false,
        ?int $maxLength = null,
    ) use ($number, $values, $fieldErrors): void {
        fourcmsImageEditField(
            $field . '_' . $number,
            $label,
            (string) ($values[$field] ?? ''),
            $fieldErrors,
            $type,
            $options,
            $hint,
            required: $required,
            maxLength: $maxLength,
        );
    };
    $formats = (string) ($config['allowed_mediatypes'] ?? '');
    ?>
    <section class="card" id="image-create-entry-<?= $number ?>" aria-labelledby="create-image-row-<?= $number ?>"
        data-image-create-entry<?= $errors !== [] ? ' data-entry-error' : '' ?>>
        <div class="card-header">
            <h2 class="card-title" id="create-image-row-<?= $number ?>"><?= $escape($lang['image']) ?> <?= $position ?></h2>
        </div>
        <div class="card-body fourcms-image-edit-stack">
            <?php if ($errors !== []): ?>
                <div class="alert alert-danger mb-0" role="alert">
                    <?php if (isset($errors['general'])): ?><p class="mb-0"><?= $escape($errors['general']) ?></p><?php endif; ?>
                    <?php if ($rowFieldErrors !== []): ?>
                        <p class="fw-semibold mb-1"><?= $escape($edit['review']) ?></p>
                        <ul class="mb-0">
                            <?php foreach (array_unique($rowFieldErrors) as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="fourcms-image-edit-form">
                <div class="fourcms-image-edit-stack">
                    <fieldset class="fourcms-image-edit-media">
                        <legend><?= $escape($edit['details']) ?></legend>
                        <div class="fourcms-image-edit-fields">
                            <div class="fourcms-image-edit-wide">
                                <?php $renderField('image_name', $lang['field_image_name'], required: true, maxLength: 255); ?>
                            </div>
                            <?php
                            $renderField('cat_id', $lang['field_category'], options: ['' => $lang['select_category']] + $categories, required: true);
                            $renderField('user_id', $lang['user'], options: $owners);
                            $renderField('image_description', $lang['field_description'], 'textarea');
                            $renderField('image_keywords', $lang['field_keywords'], 'textarea', hint: $edit['keywords_hint']);
                            ?>
                        </div>
                    </fieldset>
                    <fieldset class="fourcms-image-edit-media">
                        <legend><?= $escape($copy['visibility']) ?></legend>
                        <div class="fourcms-image-edit-fields">
                            <?php
                            $renderField('image_active', $edit['visible'], 'checkbox', hint: $edit['visible_hint']);
                            $renderField('image_allow_comments', $lang['field_allow_comments'], 'checkbox', hint: $edit['comments_hint']);
                            ?>
                        </div>
                    </fieldset>
                    <?php if ($additional !== []): ?>
                        <fieldset class="fourcms-image-edit-media">
                            <legend><?= $escape($edit['additional']) ?></legend>
                            <div class="fourcms-image-edit-fields">
                                <?php foreach ($additional as $field => [$label, $type, $required]): ?>
                                    <?php
                                    $renderField(
                                        $field,
                                        strip_tags($label),
                                        $type === 'textarea' ? 'textarea' : 'text',
                                        $type === 'radio' ? $yesNo : null,
                                        required: (int) $required === 1,
                                    );
                                    ?>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endif; ?>
                </div>
                <div class="fourcms-image-edit-stack">
                    <fieldset class="fourcms-image-edit-media">
                        <legend><?= $escape($lang['image_file']) ?></legend>
                        <p class="form-hint mb-0"><?= $escape($copy['source']) ?></p>
                        <?php
                        $renderField('file', $copy['local_file'], 'file', hint: $formats !== '' ? $lang['allowed_mediatypes_desc'] . $formats : '');
                        $renderField('remote_file', $edit['reference']);
                        ?>
                    </fieldset>
                    <fieldset class="fourcms-image-edit-media">
                        <legend><?= $escape($lang['thumb'] . ' (' . $copy['optional'] . ')') ?></legend>
                        <?php
                        $renderField('thumb_file', $copy['local_file'], 'file', hint: $lang['allowed_mediatypes_desc'] . 'jpg, gif, png');
                        $renderField('remote_thumb_file', $edit['reference']);
                        ?>
                    </fieldset>
                    <?php $renderField('image_download_url', $lang['field_download_url'], maxLength: 255); ?>
                </div>
            </div>
        </div>
    </section>
    <?php
}

function fourcmsImageCreateRender(
    array $rows,
    array $categories,
    array $owners,
    array $additional,
    array $errors = [],
    array $results = [],
    string $ticket = '',
    ?int $destination = null,
    array $positions = [],
): never {
    global $lang, $site_sess, $l, $config;
    $escape = 'fourcmsAdminEscape';
    $edit = fourcmsImageEditViewCopy();
    $copy = fourcmsImageCreateViewCopy();
    $count = count($rows);
    $overallErrors = $errors[0] ?? [];
    show_admin_header('<link rel="stylesheet" href="' . $escape(ROOT_PATH . 'admin/fourcms-admin-image-edit.css') . '">'
        . '<script defer src="' . $escape(ROOT_PATH . 'admin/fourcms-admin-image-create.js') . '"></script>'
        . '<script defer src="' . $escape(ROOT_PATH . 'templates/fourcms-upload-status.js') . '"></script>'
        . fourcmsAdminKeywordAssets());
    ?>
    <div class="fourcms-image-edit">
        <form class="card" method="get" action="<?= fourcmsImagesHref('images.php') ?>#image-create-batch">
            <input type="hidden" name="action" value="addimages">
            <?php if ($destination !== null): ?>
                <input type="hidden" name="cat_id" value="<?= $destination ?>">
            <?php endif; ?>
            <?php if ($site_sess->mode === 'get'): ?>
                <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
            <?php endif; ?>
            <?php if (is_string($l) && $l !== ''): ?>
                <input type="hidden" name="l" value="<?= $escape($l) ?>">
            <?php endif; ?>
            <div class="card-body fourcms-image-edit-fields">
                <div>
                    <label class="form-label" for="image-create-count"><?= $escape($copy['count']) ?></label>
                    <select class="form-select" id="image-create-count" name="num_newimages">
                        <?php for ($number = 1; $number <= 10; $number++): ?>
                            <option value="<?= $number ?>"<?= $number === max(1, $count) ? ' selected' : '' ?>><?= $number ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <button class="btn align-self-end" type="submit"><?= $escape($copy['new_batch']) ?></button>
            </div>
        </form>

        <?php if ($overallErrors !== []): ?>
            <div class="alert alert-danger mb-0" role="alert">
                <?php foreach (array_unique($overallErrors) as $error): ?><p class="mb-0"><?= $escape($error) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($results !== []): ?>
            <section class="card" aria-labelledby="image-create-results">
                <div class="card-header">
                    <h2 class="card-title" id="image-create-results"><?= $escape($copy['results']) ?></h2>
                </div>
                <ul class="list-group list-group-flush" role="list">
                    <?php foreach ($results as $number => $result): ?>
                        <li class="list-group-item fourcms-image-edit-heading">
                            <?php if ($number > 0): ?><strong><?= $escape($lang['image']) ?> <?= (int) $number ?></strong><?php endif; ?>
                            <span class="text-break"><?= $escape($result['message']) ?></span>
                            <?php if ($result['id'] !== null): ?>
                                <a class="btn btn-sm ms-lg-auto" href="<?= fourcmsImagesHref('images.php?action=editimage&image_id=' . (int) $result['id']) ?>"
                                    aria-label="<?= $escape($lang['edit'] . ' · ' . $lang['image'] . ' ' . (int) $result['id']) ?>"><?= $escape($lang['edit']) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php if ($rows !== [] && $categories === []): ?>
            <div class="card" id="image-create-batch">
                <div class="card-body">
                    <p><?= $escape($copy['empty']) ?></p>
                    <a class="btn btn-primary" href="<?= fourcmsImagesHref('categories.php?action=addcat') ?>"><?= $escape($lang['nav_categories_add']) ?></a>
                </div>
            </div>
        <?php elseif ($rows !== []): ?>
            <?php if ($errors !== [] || $results !== []): ?>
                <p class="alert alert-info mb-0" role="status"><?= $escape($copy['reselect']) ?></p>
            <?php endif; ?>
            <?php
                $saveRoute = 'images.php?' . http_build_query([
                    'action' => 'saveimages', 'retry_count' => $count, 'retry_category' => $destination,
                    'upload_lang' => $config['language_dir'],
                ], '', '&', PHP_QUERY_RFC3986);
            ?>
            <form class="fourcms-image-edit-stack" method="post" enctype="multipart/form-data"
                action="<?= fourcmsImagesHref($saveRoute) ?>" data-image-create-batch>
                <?php fourcmsImagesToken(); ?>
                <input type="hidden" name="num_newimages" value="<?= $count ?>">
                <input type="hidden" name="batch_ticket" value="<?= $escape($ticket) ?>">
                <section class="card fourcms-image-create-index" id="image-create-batch" tabindex="-1" aria-labelledby="image-create-batch-title">
                    <div class="card-body">
                        <h2 id="image-create-batch-title">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 4h15v14H5zM2 7v14h15M8 15l3-3 2 2 2-3 3 4M10 8h.01"/>
                            </svg>
                            <?= $escape($copy['batch_entries']) ?> <span class="badge"><?= $count ?></span>
                        </h2>
                        <?php if ($destination !== null): ?>
                            <p class="form-hint mt-1 mb-0 text-break">
                                <?= $escape($copy['start_category']) ?>
                                <a href="<?= fourcmsImagesHref('categories.php?action=editcat&cat_id=' . $destination) ?>"><?= $escape($categories[$destination]) ?></a>
                            </p>
                        <?php endif; ?>
                        <?php if ($count > 1): ?>
                            <nav aria-labelledby="image-create-batch-title">
                                <div class="fourcms-image-create-tabs" data-image-create-tabs>
                                    <?php foreach (array_keys($rows) as $number): ?>
                                        <a class="btn" href="#image-create-entry-<?= $number ?>" id="image-create-tab-<?= $number ?>">
                                            <?= $escape($lang['image']) ?> <?= $positions[$number - 1] ?? $number ?>
                                            <?php if (isset($errors[$number])): ?>
                                                <span class="badge fourcms-image-create-error"><?= $escape($copy['entry_error']) ?></span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>
                <?php foreach ($rows as $number => $values): ?>
                    <?php fourcmsImageCreateRow($number, $positions[$number - 1] ?? $number, $values, $categories, $owners, $additional, $errors[$number] ?? []); ?>
                <?php endforeach; ?>
                <div>
                    <div class="fourcms-image-edit-actions">
                        <?php if ($count > 1): ?>
                            <a class="btn" href="#image-create-batch"><?= $escape($copy['back_to_entries']) ?></a>
                        <?php endif; ?>
                        <a class="btn" href="<?= fourcmsImagesHref('images.php?action=modifyimages') ?>"><?= $escape($edit['cancel']) ?></a>
                        <button class="btn btn-primary" type="submit"><?= $escape($lang['nav_images_add']) ?></button>
                    </div>
                    <div role="status" class="text-secondary" data-fourcms-upload-status="<?= $escape($copy['submitting']) ?>"></div>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}
