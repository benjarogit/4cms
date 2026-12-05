<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsReviewEditForm(string $action): never
{
    global $lang, $config, $fourcmsReviewPost;
    $filters = fourcmsQueueFilters(fourcmsQueueOrder(), $_GET);
    $saveRoute = 'validateimages.php?' . http_build_query(['action' => 'updateimage'] + $filters) . '#queue-editor-feedback';
    $lock = null;
    $row = fourcmsReviewEditor($action, $lock);
    $id = (int) $row['image_id'];
    $backRoute = fourcmsQueueReturnToImage($filters, $id);
    $posted = $action === 'updateimage';
    $outcome = null;
    $errors = [];
    if ($posted) {
        try {
            $outcome = fourcmsReviewSaveEditor($row, $errors);
        } finally {
            fourcmsReviewUnlock($lock);
        }
        if (in_array($outcome, ['updated', 'cleanup'], true)) {
            fourcmsQueueRedirectWithResults($filters, [[$outcome, trim($fourcmsReviewPost['image_name']), 'pending_id' => $id]]);
        }
        http_response_code($outcome === 'attention' ? 409 : 422);
    }

    $label = fourcmsReviewLabels();
    $escape = 'fourcmsAdminEscape';
    $extraFields = fourcmsReviewEditorExtraFields($row);
    $fieldId = static fn(string $field): string => isset($extraFields[$field])
        ? 'queue-editor-extra-' . $field : 'queue-editor-' . ($field === 'image_date' ? 'date' : $field);
    $invalid = static fn(string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
    $describe = static function (string $field, string $help = '') use ($errors, $fieldId): string {
        $invalid = isset($errors[$field]);
        $ids = trim($help . ($invalid ? ' ' . $fieldId($field) . '-error' : ''));
        return ($invalid ? ' aria-invalid="true"' : '') . ($ids === '' ? '' : ' aria-describedby="' . $ids . '"');
    };
    $feedback = static function (string $field) use ($errors, $escape, $fieldId): void {
        if (isset($errors[$field])) {
            echo '<small class="invalid-feedback d-block mb-0" id="', $fieldId($field), '-error">', $escape($errors[$field]), '</small>';
        }
    };
    $fieldLabels = [
        'image_name' => $lang['field_image_name'], 'cat_id' => $lang['field_category'],
        'user_id' => $lang['user'], 'image_date' => $lang['field_date'],
        'image_download_url' => $lang['field_download_url'], 'file' => $lang['image_file'],
        'thumb_file' => $lang['thumb_file'], 'remote_file' => $lang['image_file'] . ' · URL',
        'remote_thumb_file' => $lang['thumb_file'] . ' · URL',
    ];
    foreach ($extraFields as $field => $definition) {
        $fieldLabels[$field] ??= strip_tags($definition[0]);
    }
    $retryFiles = $outcome !== null && array_filter(array_intersect_key($_FILES, ['file' => true, 'thumb_file' => true]),
        static fn(array $file): bool => ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    $prefill = static function (string $field, ?string $initial = null) use ($posted, $row, $fourcmsReviewPost): string {
        if ($posted && is_string($fourcmsReviewPost[$field] ?? null)) {
            return $fourcmsReviewPost[$field];
        }
        return $initial ?? (string) ($row[$field] ?? '');
    };
    $userId = get_user_table_field('u.', 'user_id');
    $userName = get_user_table_field('u.', 'user_name');
    $users = fourcmsReviewQuery(
        "SELECT $userId AS member_id, $userName AS member_name FROM " . USERS_TABLE . " u WHERE $userId <> ? ORDER BY $userName",
        [GUEST],
    )->fetch_all(MYSQLI_ASSOC);
    $selectedAccount = (int) $prefill('user_id');
    $savedAccount = (int) $row['user_id'];
    $orphaned = $savedAccount !== GUEST && $savedAccount !== 0
        && !in_array($savedAccount, array_map('intval', array_column($users, 'member_id')), true);
    show_admin_header(fourcmsQueueStylesheet()
        . fourcmsAdminKeywordAssets());
    ?>
<div class="fourcms-image-queue fourcms-queue-editor">
    <a class="btn btn-outline-secondary" href="<?= fourcmsQueueHref($backRoute) ?>"><?= $escape($label['return_image']) ?></a>
    <h2 class="mb-0"><?= $escape($row['image_name']) ?></h2>
    <?php if ($outcome !== null): ?>
        <section class="alert alert-danger mb-0" id="queue-editor-feedback" tabindex="-1" aria-labelledby="queue-editor-feedback-title">
            <h3 class="h4 mb-2" id="queue-editor-feedback-title"><?= $escape($errors === [] ? $label[$outcome] : $label['review_fields']) ?></h3>
            <?php if ($errors !== []): ?>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $field => $message): ?>
                        <li><a class="alert-link" href="#<?= $fieldId($field) ?>"><?= $escape($fieldLabels[$field]) ?></a>
                            · <?= $escape($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($retryFiles && $outcome !== 'attention'): ?>
                <p class="mb-0 mt-2"><?= $escape($label['retry_files']) ?></p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= fourcmsQueueHref($saveRoute) ?>" class="fourcms-queue-edit-form">
        <?php fourcmsReviewToken(); ?>
        <input type="hidden" name="action" value="updateimage">
        <input type="hidden" name="image_id" value="<?= $id ?>">
        <section class="card" aria-labelledby="queue-editor-details">
            <div class="card-body fourcms-queue-fieldset">
                <h3 id="queue-editor-details"><?= $escape($lang['nav_images_edit']) ?></h3>
                <div>
                    <label class="form-label" for="<?= $fieldId('image_name') ?>"><?= $escape($lang['field_image_name']) ?></label>
                    <input class="form-control<?= $invalid('image_name') ?>" id="<?= $fieldId('image_name') ?>" name="image_name"
                        value="<?= $escape($prefill('image_name')) ?>" maxlength="255" required<?= $describe('image_name') ?>>
                    <?php $feedback('image_name'); ?>
                </div>
                <?php foreach (['image_description' => 'field_description_ext', 'image_keywords' => 'field_keywords_ext'] as $field => $description): ?>
                    <?php $parts = preg_split('~<br\s*/?>~i', $lang[$description], 2); ?>
                    <?php $textId = $fieldId($field); ?>
                    <div>
                        <label class="form-label" for="<?= $textId ?>"><?= $escape(strip_tags($parts[0])) ?></label>
                        <textarea class="form-control" id="<?= $textId ?>" name="<?= $field ?>" rows="<?= $field === 'image_description' ? 5 : 2 ?>"
                            <?php if (isset($parts[1]) || $field === 'image_keywords'): ?>aria-describedby="<?= $textId ?>-hint"<?php endif; ?>
                            <?php if ($field === 'image_keywords'): ?>data-fourcms-keywords="<?= $textId ?>-hint"<?php endif; ?>><?= $escape($prefill($field)) ?></textarea>
                        <?php if (isset($parts[1]) || $field === 'image_keywords'): ?>
                            <small class="form-hint" id="<?= $textId ?>-hint"><?= $escape(strip_tags($parts[1] ?? '')) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="fourcms-queue-edit-columns">
                    <div>
                        <label class="form-label" for="<?= $fieldId('cat_id') ?>"><?= $escape($lang['field_category']) ?></label>
                        <select class="form-select<?= $invalid('cat_id') ?>" id="<?= $fieldId('cat_id') ?>" name="cat_id"
                            required<?= $describe('cat_id') ?>>
                            <option value=""><?= $escape($lang['select_category']) ?></option>
                            <?= fourcmsQueueCategoryOptions(isset($errors['cat_id']) ? 0 : (int) $prefill('cat_id')) ?>
                        </select>
                        <?php $feedback('cat_id'); ?>
                    </div>
                    <div>
                        <label class="form-label" for="<?= $fieldId('user_id') ?>"><?= $escape($lang['user']) ?></label>
                        <select class="form-select<?= $invalid('user_id') ?>" id="<?= $fieldId('user_id') ?>" name="user_id" required
                            <?= $describe('user_id') ?>>
                            <?php if (isset($errors['user_id'])): ?>
                                <option value="" selected disabled>—</option>
                            <?php endif; ?>
                            <?php if ($orphaned): ?>
                                <option value="<?= $savedAccount ?>" <?= !isset($errors['user_id']) && $selectedAccount === $savedAccount ? 'selected' : '' ?>><?= $escape($label['unavailable_account']) ?> · <?= $savedAccount ?></option>
                            <?php endif; ?>
                            <option value="<?= GUEST ?>" <?= !isset($errors['user_id']) && $selectedAccount === GUEST ? 'selected' : '' ?>><?= $escape($lang['userlevel_guest']) ?></option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= (int) $user['member_id'] ?>" <?= !isset($errors['user_id']) && (int) $user['member_id'] === $selectedAccount ? 'selected' : '' ?>><?= format_text($user['member_name'], 2) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php $feedback('user_id'); ?>
                    </div>
                </div>
                <div>
                    <?php [$dateType, $dateValue] = fourcmsAdminEditorTimeInput(
                        $prefill('image_date', date('Y-m-d H:i:s', (int) $row['image_date'])), isset($errors['image_date']),
                    ); ?>
                    <label class="form-label" for="queue-editor-date"><?= $escape($lang['field_date']) ?></label>
                    <input class="form-control<?= $invalid('image_date') ?>" type="<?= $dateType ?>" id="queue-editor-date" name="image_date"
                        value="<?= $escape($dateValue) ?>"<?= $dateType === 'datetime-local' ? ' step="1"' : '' ?>
                        <?= $describe('image_date', 'queue-editor-date-format') ?>>
                    <small class="form-hint" id="queue-editor-date-format"><?= $escape($label['date_hint']) ?></small>
                    <?php $feedback('image_date'); ?>
                </div>
                <?php foreach ($extraFields as $field => $definition): ?>
                    <div>
                        <label class="form-label" for="<?= $fieldId($field) ?>"><?= $escape(strip_tags($definition[0])) ?></label>
                        <?php if ($definition[1] === 'textarea'): ?>
                            <textarea class="form-control<?= $invalid($field) ?>" id="<?= $fieldId($field) ?>" name="<?= $field ?>" <?= ($definition[2] ?? 0) == 1 ? 'required' : '' ?><?= $describe($field) ?>><?= $escape($prefill($field)) ?></textarea>
                        <?php elseif ($definition[1] === 'radio'): ?>
                            <select class="form-select<?= $invalid($field) ?>" id="<?= $fieldId($field) ?>" name="<?= $field ?>"<?= $describe($field) ?>>
                                <option value="1" <?= $prefill($field) === '0' ? '' : 'selected' ?>><?= $escape($lang['yes']) ?></option>
                                <option value="0" <?= $prefill($field) === '0' ? 'selected' : '' ?>><?= $escape($lang['no']) ?></option>
                            </select>
                        <?php else: ?>
                            <input class="form-control<?= $invalid($field) ?>" id="<?= $fieldId($field) ?>" name="<?= $field ?>" value="<?= $escape($prefill($field)) ?>" <?= ($definition[2] ?? 0) == 1 ? 'required' : '' ?><?= $describe($field) ?>>
                        <?php endif; ?>
                        <?php $feedback($field); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="card" aria-labelledby="queue-editor-media">
            <div class="card-body fourcms-queue-fieldset">
                <h3 id="queue-editor-media"><?= $escape($lang['image']) ?> / <?= $escape($lang['thumb']) ?></h3>
                <p class="form-hint mb-0"><?= $escape(strip_tags($lang['upload_note'])) ?></p>
                <?php foreach ([
                    ['file', 'image_media_file', $lang['image_file'], $config['allowed_mediatypes'], false],
                    ['thumb_file', 'image_thumb_file', $lang['thumb_file'], 'jpg, jpeg, gif, png', true],
                ] as [$field, $column, $title, $formats, $thumbnail]): ?>
                    <fieldset>
                        <legend><?= $escape($title) ?></legend>
                        <?php $preview = fourcmsQueuePreview($row[$column], $thumbnail); ?>
                        <?php if ($preview !== null): ?>
                            <img class="fourcms-queue-preview" src="<?= $escape($preview) ?>" alt="" width="128" height="96">
                        <?php endif; ?>
                        <?php if ($row[$column] !== ''): ?><p class="mb-2"><?= $escape($row[$column]) ?></p><?php endif; ?>
                        <div class="mb-2">
                            <label class="form-label" for="<?= $fieldId($field) ?>"><?= $escape($title) ?></label>
                            <input class="form-control<?= $invalid($field) ?>" id="<?= $fieldId($field) ?>" type="file" name="<?= $field ?>"
                                <?= $describe($field, $fieldId($field) . '-hint') ?>>
                            <small class="form-hint" id="<?= $fieldId($field) ?>-hint"><?= $escape($lang['allowed_mediatypes_desc'] . $formats) ?></small>
                            <?php $feedback($field); ?>
                        </div>
                        <div>
                            <?php $remoteField = 'remote_' . $field; ?>
                            <label class="form-label" for="<?= $fieldId($remoteField) ?>"><?= $escape($fieldLabels[$remoteField]) ?></label>
                            <input class="form-control<?= $invalid($remoteField) ?>" id="<?= $fieldId($remoteField) ?>" name="<?= $remoteField ?>"
                                type="url" value="<?= $escape($prefill(
                                    $remoteField, fourcmsReviewRemote($row[$column], $thumbnail) ? $row[$column] : '',
                                )) ?>"<?= $describe($remoteField) ?>>
                            <?php $feedback($remoteField); ?>
                        </div>
                        <?php if ($thumbnail && $row[$column] !== ''): ?>
                            <label class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="delete_thumb_file" value="1" <?= ($posted && ($fourcmsReviewPost['delete_thumb_file'] ?? '') === '1') ? 'checked' : '' ?>>
                                <span class="form-check-label"><?= $escape($lang['delete'] . ' · ' . $lang['thumb']) ?></span>
                            </label>
                        <?php endif; ?>
                    </fieldset>
                <?php endforeach; ?>
                <div>
                    <label class="form-label" for="<?= $fieldId('image_download_url') ?>"><?= $escape($lang['field_download_url']) ?></label>
                    <input class="form-control<?= $invalid('image_download_url') ?>" id="<?= $fieldId('image_download_url') ?>"
                        name="image_download_url" value="<?= $escape($prefill('image_download_url')) ?>"
                        <?= $describe('image_download_url', 'queue-editor-image_download_url-hint') ?>>
                    <small class="form-hint" id="queue-editor-image_download_url-hint"><?= $escape(strip_tags(str_replace('<br>', ' ', $lang['download_url_desc']))) ?></small>
                    <?php $feedback('image_download_url'); ?>
                </div>
            </div>
        </section>
        <div class="fourcms-queue-apply">
            <button type="submit" class="btn btn-primary"><?= $escape($lang['save_changes']) ?></button>
        </div>
    </form>
</div>
<?php
    show_admin_footer();
    exit;
}
