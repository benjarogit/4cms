<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsReviewEditForm(string $action): never
{
    global $lang, $config, $additional_image_fields, $fourcmsReviewPost;
    $filters = fourcmsQueueFilters(fourcmsQueueOrder(), $_GET);
    $backRoute = fourcmsQueueRoute($filters);
    $saveRoute = 'validateimages.php?' . http_build_query(['action' => 'updateimage'] + $filters);
    $lock = null;
    $row = fourcmsReviewEditor($action, $lock);
    $posted = $action === 'updateimage';
    $outcome = null;
    if ($posted) {
        try {
            $outcome = fourcmsReviewSaveEditor($row);
        } finally {
            fourcmsReviewUnlock($lock);
        }
        if (in_array($outcome, ['updated', 'cleanup'], true)) {
            fourcmsQueueRedirectWithResults($filters, [[$outcome, trim($fourcmsReviewPost['image_name'])]]);
        }
        http_response_code($outcome === 'attention' ? 409 : 422);
    }

    $id = (int) $row['image_id'];
    $label = fourcmsReviewLabels();
    $dateInvalid = $outcome === 'invalid_date';
    $escape = 'fourcmsAdminEscape';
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
    show_admin_header('<link rel="stylesheet" href="' . ROOT_PATH . 'admin/fourcms-image-queue.css">'
        . fourcmsAdminKeywordAssets());
    ?>
<div class="fourcms-image-queue fourcms-queue-editor">
    <a class="btn btn-outline-secondary" href="<?= fourcmsQueueHref($backRoute) ?>"><?= $escape($lang['nav_images_validate']) ?></a>
    <h2 class="mb-0"><?= $escape($row['image_name']) ?></h2>
    <?php if ($outcome !== null): ?>
        <p class="alert alert-danger mb-0" role="alert"><?= $escape($label[$dateInvalid ? 'bad_request' : $outcome]) ?></p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= fourcmsQueueHref($saveRoute) ?>" class="fourcms-queue-edit-form">
        <?php fourcmsReviewToken(); ?>
        <input type="hidden" name="action" value="updateimage">
        <input type="hidden" name="image_id" value="<?= $id ?>">
        <section class="card" aria-labelledby="queue-editor-details">
            <div class="card-body fourcms-queue-fieldset">
                <h3 id="queue-editor-details"><?= $escape($lang['nav_images_edit']) ?></h3>
                <label>
                    <span class="form-label"><?= $escape($lang['field_image_name']) ?></span>
                    <input class="form-control" name="image_name" value="<?= $escape($prefill('image_name')) ?>" maxlength="255" required>
                </label>
                <?php foreach (['image_description' => 'field_description_ext', 'image_keywords' => 'field_keywords_ext'] as $field => $description): ?>
                    <?php $parts = preg_split('~<br\s*/?>~i', $lang[$description], 2); ?>
                    <?php $fieldId = 'queue-editor-' . $field; ?>
                    <div>
                        <label class="form-label" for="<?= $fieldId ?>"><?= $escape(strip_tags($parts[0])) ?></label>
                        <textarea class="form-control" id="<?= $fieldId ?>" name="<?= $field ?>" rows="<?= $field === 'image_description' ? 5 : 2 ?>"
                            <?php if (isset($parts[1]) || $field === 'image_keywords'): ?>aria-describedby="<?= $fieldId ?>-hint"<?php endif; ?>
                            <?php if ($field === 'image_keywords'): ?>data-fourcms-keywords="<?= $fieldId ?>-hint"<?php endif; ?>><?= $escape($prefill($field)) ?></textarea>
                        <?php if (isset($parts[1]) || $field === 'image_keywords'): ?>
                            <small class="form-hint" id="<?= $fieldId ?>-hint"><?= $escape(strip_tags($parts[1] ?? '')) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="fourcms-queue-edit-columns">
                    <label>
                        <span class="form-label"><?= $escape($lang['field_category']) ?></span>
                        <select class="form-select" name="cat_id" required>
                            <option value=""><?= $escape($lang['select_category']) ?></option>
                            <?= fourcmsQueueCategoryOptions((int) $prefill('cat_id')) ?>
                        </select>
                    </label>
                    <label>
                        <span class="form-label"><?= $escape($lang['user']) ?></span>
                        <select class="form-select" name="user_id">
                            <option value="<?= GUEST ?>" <?= (int) $prefill('user_id') === GUEST ? 'selected' : '' ?>><?= $escape($lang['userlevel_guest']) ?></option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= (int) $user['member_id'] ?>" <?= (int) $user['member_id'] === (int) $prefill('user_id') ? 'selected' : '' ?>><?= format_text($user['member_name'], 2) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div>
                    <label class="form-label" for="queue-editor-date"><?= $escape($lang['field_date']) ?></label>
                    <input class="form-control<?= $dateInvalid ? ' is-invalid' : '' ?>" id="queue-editor-date" name="image_date"
                        value="<?= $escape($prefill('image_date', date('Y-m-d H:i:s', (int) $row['image_date']))) ?>"
                        aria-describedby="queue-editor-date-format<?= $dateInvalid ? ' queue-editor-date-error' : '' ?>"
                        <?= $dateInvalid ? 'aria-invalid="true"' : '' ?>>
                    <small class="form-hint" id="queue-editor-date-format">YYYY-MM-DD HH:MM:SS · <?= $escape($label['date_hint']) ?></small>
                    <?php if ($dateInvalid): ?>
                        <div class="invalid-feedback" id="queue-editor-date-error"><?= $escape($label['invalid_date']) ?></div>
                    <?php endif; ?>
                </div>
                <?php foreach (($additional_image_fields ?? []) as $field => $definition): ?>
                    <?php if (!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $field) || !array_key_exists($field, $row)) continue; ?>
                    <label>
                        <span class="form-label"><?= $escape(strip_tags($definition[0])) ?></span>
                        <?php if ($definition[1] === 'textarea'): ?>
                            <textarea class="form-control" name="<?= $field ?>" <?= ($definition[2] ?? 0) == 1 ? 'required' : '' ?>><?= $escape($prefill($field)) ?></textarea>
                        <?php elseif ($definition[1] === 'radio'): ?>
                            <select class="form-select" name="<?= $field ?>">
                                <option value="1" <?= $prefill($field) === '0' ? '' : 'selected' ?>><?= $escape($lang['yes']) ?></option>
                                <option value="0" <?= $prefill($field) === '0' ? 'selected' : '' ?>><?= $escape($lang['no']) ?></option>
                            </select>
                        <?php else: ?>
                            <input class="form-control" name="<?= $field ?>" value="<?= $escape($prefill($field)) ?>" <?= ($definition[2] ?? 0) == 1 ? 'required' : '' ?>>
                        <?php endif; ?>
                    </label>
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
                        <label class="d-block mb-2">
                            <span class="form-label"><?= $escape($title) ?></span>
                            <input class="form-control" type="file" name="<?= $field ?>">
                            <small class="form-hint"><?= $escape($lang['allowed_mediatypes_desc'] . $formats) ?></small>
                        </label>
                        <label class="d-block">
                            <span class="form-label">URL</span>
                            <input class="form-control" name="remote_<?= $field ?>" type="url" value="<?= $escape($prefill(
                                'remote_' . $field, fourcmsReviewRemote($row[$column], $thumbnail) ? $row[$column] : '',
                            )) ?>">
                        </label>
                        <?php if ($thumbnail && $row[$column] !== ''): ?>
                            <label class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="delete_thumb_file" value="1" <?= ($posted && ($fourcmsReviewPost['delete_thumb_file'] ?? '') === '1') ? 'checked' : '' ?>>
                                <span class="form-check-label"><?= $escape($lang['delete'] . ' · ' . $lang['thumb']) ?></span>
                            </label>
                        <?php endif; ?>
                    </fieldset>
                <?php endforeach; ?>
                <label>
                    <span class="form-label"><?= $escape($lang['field_download_url']) ?></span>
                    <input class="form-control" name="image_download_url" value="<?= $escape($prefill('image_download_url')) ?>">
                    <small class="form-hint"><?= $escape(strip_tags(str_replace('<br>', ' ', $lang['download_url_desc']))) ?></small>
                </label>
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
