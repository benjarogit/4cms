<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsCommentsViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'advanced' => 'Weitere Filter und Sortierung',
            'review' => 'Prüfe die markierten Felder.',
            'clear' => 'Filter zurücksetzen',
            'select' => 'Kommentar auswählen',
            'select_all' => 'Alle auf dieser Seite auswählen',
            'delete_selected' => 'Auswahl löschen',
            'confirm_delete' => 'Ausgewählte Kommentare endgültig löschen?',
            'date_group' => 'Kommentardatum',
            'range' => 'Kommentare %d–%d von %d',
            'page' => 'Seite %d von %d',
            'previous' => 'Vorherige Seite',
            'cancel' => 'Abbrechen',
            'view_comment' => 'Kommentar in der Galerie ansehen',
            'preview_comment' => 'Galeriekommentar in neuem Tab öffnen',
        ],
        'spanish' => [
            'advanced' => 'Más filtros y orden',
            'review' => 'Revisa los campos marcados.',
            'clear' => 'Restablecer filtros',
            'select' => 'Seleccionar comentario',
            'select_all' => 'Seleccionar todos en esta página',
            'delete_selected' => 'Eliminar selección',
            'confirm_delete' => '¿Eliminar definitivamente los comentarios seleccionados?',
            'date_group' => 'Fecha del comentario',
            'range' => 'Comentarios %d–%d de %d',
            'page' => 'Página %d de %d',
            'previous' => 'Página anterior',
            'cancel' => 'Cancelar',
            'view_comment' => 'Ver comentario en la galería',
            'preview_comment' => 'Abrir comentario de la galería en una pestaña nueva',
        ],
        default => [
            'advanced' => 'More filters and sorting',
            'review' => 'Review the marked fields.',
            'clear' => 'Clear filters',
            'select' => 'Select comment',
            'select_all' => 'Select all on this page',
            'delete_selected' => 'Delete selected',
            'confirm_delete' => 'Permanently delete the selected comments?',
            'date_group' => 'Comment date',
            'range' => 'Comments %d–%d of %d',
            'page' => 'Page %d of %d',
            'previous' => 'Previous page',
            'cancel' => 'Cancel',
            'view_comment' => 'View comment in gallery',
            'preview_comment' => 'Open gallery comment in a new tab',
        ],
    };
}

function fourcmsCommentsRenderImageContext(int $imageId, int $commentId, array $image, string $linkLabel, bool $newTab = false): void
{
    $escape = 'fourcmsAdminEscape';
    $imageName = (string) ($image['image_name'] ?? '');
    $route = fourcmsCommentsGalleryRoute($imageId, $commentId, $image);
    ?>
    <span><?= $escape($imageName) ?> <span class="text-secondary">ID <?= $imageId ?></span></span>
    <?php if ($route !== null): ?>
        <a class="d-block" href="<?= fourcmsCommentsHref($route) ?>"<?= $newTab ? ' target="_blank" rel="noopener"' : '' ?>
           aria-label="<?= $escape($linkLabel . ' · ' . $commentId) ?>"><?= $escape($linkLabel) ?></a>
    <?php endif; ?>
    <?php
}

function fourcmsCommentsErrorSummary(array $errors, string $title, string $target, array $fields): void
{
    if ($errors === []) {
        return;
    }
    ?>
    <div id="<?= $target ?>" class="alert alert-danger mb-0" role="region" aria-labelledby="<?= $target ?>-title" tabindex="-1">
        <p id="<?= $target ?>-title" class="fw-semibold mb-1"><?= fourcmsAdminEscape($title) ?></p>
        <ul class="mb-0">
            <?php foreach ($errors as $name => $error): ?>
                <li>
                    <?php if (isset($fields[$name])): ?>
                        <a href="#comments-<?= $name ?>"><?= fourcmsAdminEscape($fields[$name]) ?></a>
                        <span> · <?= fourcmsAdminEscape($error) ?></span>
                    <?php else: ?>
                        <?= fourcmsAdminEscape($error) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function fourcmsCommentsField(
    string $name,
    string $label,
    string $value,
    array $errors,
    string $type = 'text',
    array $options = [],
    string $hint = '',
    bool $required = false,
): void {
    $escape = 'fourcmsAdminEscape';
    $id = 'comments-' . $name;
    $error = $errors[$name] ?? null;
    if ($type === 'datetime-local') {
        [$type, $value] = fourcmsAdminEditorTimeInput($value, $error !== null);
    }
    $described = array_filter([$hint !== '' ? $id . '-hint' : '', $error !== null ? $id . '-error' : '']);
    $attributes = $described === [] ? '' : ' aria-describedby="' . implode(' ', $described) . '"';
    $attributes .= $error !== null ? ' aria-invalid="true"' : '';
    $attributes .= $required ? ' required' : '';
    $invalid = $error !== null ? ' is-invalid' : '';
    ?>
    <div<?= $type === 'textarea' ? ' class="fourcms-comments-field-wide"' : '' ?>>
        <label class="form-label" for="<?= $id ?>"><?= $escape($label) ?></label>
        <?php if ($type === 'select'): ?>
            <select class="form-select<?= $invalid ?>" id="<?= $id ?>" name="<?= $name ?>"<?= $attributes ?>>
                <?php foreach ($options as $key => $title): ?>
                    <option value="<?= $escape((string) $key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= $escape($title) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($type === 'textarea'): ?>
            <textarea class="form-control<?= $invalid ?>" id="<?= $id ?>" name="<?= $name ?>" rows="8"<?= $attributes ?>><?= $escape($value) ?></textarea>
        <?php else: ?>
            <input class="form-control<?= $invalid ?>" type="<?= $type === 'datetime-local' ? 'datetime-local' : 'text' ?>" id="<?= $id ?>" name="<?= $name ?>" value="<?= $escape($value) ?>"<?= $attributes ?><?= $type === 'datetime-local' ? ' step="1"' : '' ?><?= $type === 'numeric' ? ' inputmode="numeric"' : '' ?>>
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

function fourcmsCommentsRenderList(
    array $filters,
    array $orderBy,
    array $rows,
    int $total,
    int $page,
    array $errors = [],
    ?string $listContext = null,
    ?string $result = null,
): never {
    global $lang, $config, $url_show_profile, $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsCommentsViewCopy();
    $list = fourcmsCommentsHref('comments.php?action=modifycomments#comment-moderation-results');
    $limit = max(1, (int) ($filters['limitnumber'] !== '' ? $filters['limitnumber'] : '50'));
    $lastPage = max(1, (int) ceil($total / $limit));
    $start = ($page - 1) * $limit + 1;
    $advancedDefaults = ['image_id' => '', 'comment_headline' => '', 'dateafter' => '', 'datebefore' => '',
        'orderby' => 'c.comment_date', 'direction' => 'DESC', 'limitnumber' => '50'];
    $advancedOpen = $errors !== [] && (array_intersect_key($errors, $advancedDefaults) !== []
        || array_diff_assoc($advancedDefaults, $filters) !== []);
    $searchRoute = static fn (array $criteria, int $number): string => 'comments.php?' . http_build_query(
        ['action' => 'findcomments'] + $criteria + ['page' => $number], '', '&', PHP_QUERY_RFC3986,
    ) . '#comment-moderation-results';
    $pageHref = static fn (int $number): string => fourcmsCommentsHref($searchRoute($filters, $number));
    $fieldLabels = [
        'comment_text' => $lang['field_comment_contains'], 'image_name' => $lang['field_image_name_contains'],
        'user_name' => $lang['field_username_contains'], 'image_id' => $lang['field_image_id_contains'],
        'comment_headline' => $lang['field_headline_contains'],
    ] + fourcmsAdminDateLabels($copy['date_group'], $filters);
    $links = [];
    if ($errors === []) {
        foreach (array_intersect_key($filters, $fieldLabels) as $name => $value) {
            if ($value !== '') {
                $remaining = $filters;
                unset($remaining[$name]);
                $links[] = [$fieldLabels[$name] . ' · ' . $value, $searchRoute($remaining, 1)];
            }
        }
    }
    $sortSummary = [$orderBy[$filters['orderby']], $filters['direction'] === 'ASC' ? $lang['asc'] : $lang['desc'], $limit];
    $showSort = array_diff_assoc(array_slice($advancedDefaults, -3), $filters) !== [];
    $status = match ($result) {
        'updated' => $lang['comment_edit_success'],
        'deleted' => $lang['comment_delete_success'],
        default => null,
    };
    fourcmsCommentsHeader();
    ?>
    <div class="fourcms-comments">
        <?php if ($status !== null): ?>
            <div id="comment-moderation-response" class="alert alert-success mb-0" role="region" aria-label="<?= $escape($status) ?>" tabindex="-1">
                <?= $escape($status) ?>
            </div>
        <?php endif; ?>
        <?php fourcmsCommentsErrorSummary($errors, $copy['review'], 'comment-moderation-results', $fieldLabels); ?>
        <form class="card fourcms-comments-search" method="get" action="<?= fourcmsCommentsHref('comments.php#comment-moderation-results') ?>">
            <input type="hidden" name="action" value="findcomments">
            <?php if ($site_sess->mode === 'get'): ?>
                <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
            <?php endif; ?>
            <?php if (is_string($l) && $l !== ''): ?>
                <input type="hidden" name="l" value="<?= $escape($l) ?>">
            <?php endif; ?>
            <div class="card-header">
                <h2 class="card-title"><?= $escape($lang['search']) ?></h2>
            </div>
            <div class="card-body fourcms-comments-fields">
                <?php
                fourcmsCommentsField('comment_text', $lang['field_comment_contains'], $filters['comment_text'], $errors);
                fourcmsCommentsField('image_name', $lang['field_image_name_contains'], $filters['image_name'], $errors);
                fourcmsCommentsField('user_name', $lang['field_username_contains'], $filters['user_name'], $errors);
                ?>
                <details class="fourcms-comments-advanced fourcms-comments-field-wide"<?= $advancedOpen ? ' open' : '' ?>>
                    <summary><?= $escape($copy['advanced']) ?><?php if ($showSort): ?> <span class="text-secondary fw-normal">· <?= $escape(implode(' · ', $sortSummary)) ?></span><?php endif; ?></summary>
                    <div class="fourcms-comments-fields">
                        <?php
                        fourcmsCommentsField('image_id', $lang['field_image_id_contains'], $filters['image_id'], $errors, 'numeric');
                        fourcmsCommentsField('comment_headline', $lang['field_headline_contains'], $filters['comment_headline'], $errors);
                        ?>
                        <div class="fourcms-comments-field-wide">
                            <?php fourcmsAdminDateFields('comments-', $copy['date_group'], $filters, $errors, databaseTimes: true); ?>
                        </div>
                        <?php
                        fourcmsCommentsField('orderby', $lang['order_by'], $filters['orderby'], $errors, 'select', $orderBy);
                        fourcmsCommentsField('direction', $lang['sort_options'], $filters['direction'], $errors, 'select', ['ASC' => $lang['asc'], 'DESC' => $lang['desc']]);
                        fourcmsCommentsField('limitnumber', $lang['results_per_page'], $filters['limitnumber'], $errors, 'numeric');
                        ?>
                    </div>
                </details>
            </div>
            <div class="card-footer fourcms-comments-actions">
                <a class="btn" href="<?= $list ?>"><?= $escape($copy['clear']) ?></a>
                <button class="btn btn-primary" type="submit"><?= $escape($lang['search']) ?></button>
            </div>
        </form>
        <?php if ($rows === [] && $errors === []): ?>
            <section class="card card-body fourcms-comments-empty">
                <h2 id="comment-moderation-results" tabindex="-1"><?= $escape($lang['no_search_results']) ?></h2>
                <?php fourcmsAdminActiveFilters($links); ?>
            </section>
        <?php elseif ($rows !== []): ?>
            <form class="fourcms-comments-results" method="post" action="<?= fourcmsCommentsHref(fourcmsCommentsRoute('removecomment', $listContext) . '#comment-moderation-feedback') ?>" data-comments-bulk>
                <?php fourcmsCommentsToken(); ?>
                <div class="fourcms-comments-results-header">
                    <h2 id="comment-moderation-results" tabindex="-1"><?= $escape(sprintf($copy['range'], $start, $start + count($rows) - 1, $total)) ?></h2>
                    <?php fourcmsAdminActiveFilters($links); ?>
                    <div class="fourcms-comments-actions">
                        <label class="fourcms-comments-select-all" hidden>
                            <input class="form-check-input" type="checkbox" data-comments-select-all>
                            <span><?= $escape($copy['select_all']) ?></span>
                        </label>
                        <button class="btn btn-outline-danger" type="submit"><?= $escape($copy['delete_selected']) ?></button>
                    </div>
                </div>
                <ul class="fourcms-comments-list" role="list">
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $id = (int) $row['comment_id'];
                        $imageId = (int) $row['image_id'];
                        $userId = (int) $row['user_id'];
                        $date = (int) $row['comment_date'];
                        $headline = (string) $row['comment_headline'];
                        $text = (string) $row['comment_text'];
                        if (preg_match('/\A(.{240})./su', $text, $excerpt) === 1) {
                            $text = $excerpt[1] . '…';
                        }
                        ?>
                        <li class="card fourcms-comments-item">
                            <input class="form-check-input" type="checkbox" name="deletecomments[]" value="<?= $id ?>" aria-label="<?= $escape($copy['select'] . ' · ' . $headline . ' · ' . $id) ?>">
                            <div class="fourcms-comments-content">
                                <h3><?= $escape($headline) ?></h3>
                                <p><?= $escape($text) ?></p>
                                <dl>
                                    <div>
                                        <dt><?= $escape($lang['field_username']) ?></dt>
                                        <dd>
                                            <?php if ($userId > 0 && !defined('USER_INTEGRATION') && empty($url_show_profile)): ?>
                                                <a href="<?= fourcmsCommentsHref('../member.php?action=showprofile&' . URL_USER_ID . '=' . $userId) ?>"><?= $escape((string) $row['user_name']) ?></a>
                                            <?php else: ?>
                                                <?= $escape((string) $row['user_name']) ?>
                                            <?php endif; ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($lang['image']) ?></dt>
                                        <dd>
                                            <?php fourcmsCommentsRenderImageContext($imageId, $id, $row, $copy['view_comment']); ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($lang['field_date']) ?></dt>
                                        <dd><time datetime="<?= $escape(date('c', $date)) ?>"><?= $escape(format_date($config['date_format'] . ' ' . $config['time_format'], $date)) ?></time></dd>
                                    </div>
                                </dl>
                            </div>
                            <div class="fourcms-comments-item-actions">
                                <a class="btn btn-sm" aria-label="<?= $escape($lang['edit'] . ' · ' . $headline . ' · ' . $id) ?>" href="<?= fourcmsCommentsHref(fourcmsCommentsRoute('editcomment', $listContext, $id)) ?>"><?= $escape($lang['edit']) ?></a>
                                <a class="btn btn-sm btn-outline-danger" aria-label="<?= $escape($lang['delete'] . ' · ' . $headline . ' · ' . $id) ?>" href="<?= fourcmsCommentsHref(fourcmsCommentsRoute('removecomment', $listContext, $id)) ?>"><?= $escape($lang['delete']) ?></a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </form>
            <script defer src="<?= $escape(ROOT_PATH . 'admin/fourcms-admin-comments.js') ?>"></script>
        <?php endif; ?>
        <?php if ($errors === [] && $lastPage > 1): ?>
            <nav class="fourcms-comments-pagination" aria-label="<?= $escape(sprintf($copy['page'], $page, $lastPage)) ?>">
                <?php if ($page > 1): ?>
                    <a class="btn" rel="prev" href="<?= $pageHref($page - 1) ?>"><?= $escape($copy['previous']) ?></a>
                <?php endif; ?>
                <span><?= $escape(sprintf($copy['page'], $page, $lastPage)) ?></span>
                <?php if ($page < $lastPage): ?>
                    <a class="btn" rel="next" href="<?= $pageHref($page + 1) ?>"><?= $escape($lang['search_next_page']) ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}

function fourcmsCommentsRenderEdit(array $row, string $revision, array $errors = [], ?string $listContext = null): never
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsCommentsViewCopy();
    $imageId = (int) $row['image_id'];
    $image = fourcmsCommentsImageContexts([$row])[$imageId] ?? [];
    fourcmsCommentsHeader();
    ?>
    <div class="fourcms-comments">
        <?php fourcmsCommentsErrorSummary($errors, $copy['review'], 'comment-moderation-feedback', [
            'user_name' => $lang['field_username'], 'comment_headline' => $lang['field_headline'],
            'comment_text' => $lang['field_comment'], 'comment_ip' => $lang['field_ip'],
            'comment_date' => $lang['field_date'],
        ]); ?>
        <form class="card fourcms-comments-edit" method="post" action="<?= fourcmsCommentsHref(fourcmsCommentsRoute('updatecomment', $listContext) . '#comment-moderation-feedback') ?>">
            <?php fourcmsCommentsToken(); ?>
            <input type="hidden" name="comment_id" value="<?= (int) $row['comment_id'] ?>">
            <input type="hidden" name="revision" value="<?= $escape($revision) ?>">
            <div class="card-header d-block text-break">
                <h2 class="card-title"><?= $escape($lang['image']) ?></h2>
                <?php fourcmsCommentsRenderImageContext($imageId, (int) $row['comment_id'], $image, $copy['preview_comment'], newTab: true); ?>
            </div>
            <div class="card-body fourcms-comments-fields">
                <?php
                fourcmsCommentsField('user_name', $lang['field_username'], (string) $row['user_name'], $errors, required: true);
                fourcmsCommentsField('comment_headline', $lang['field_headline'], (string) $row['comment_headline'], $errors, required: true);
                fourcmsCommentsField('comment_text', $lang['field_comment'], (string) $row['comment_text'], $errors, 'textarea', required: true);
                fourcmsCommentsField('comment_ip', $lang['field_ip'], (string) $row['comment_ip'], $errors);
                fourcmsCommentsField('comment_date', $lang['field_date'], (string) $row['comment_date'], $errors, 'datetime-local');
                ?>
            </div>
            <div class="card-footer fourcms-comments-actions">
                <a class="btn" href="<?= fourcmsCommentsHref(fourcmsCommentsRoute('modifycomments', $listContext) . '#comment-moderation-results') ?>"><?= $escape($copy['cancel']) ?></a>
                <button class="btn" type="reset"><?= $escape($lang['reset']) ?></button>
                <button class="btn btn-primary" type="submit"><?= $escape($lang['save_changes']) ?></button>
            </div>
        </form>
    </div>
    <?php
    show_admin_footer();
    exit;
}

function fourcmsCommentsRenderDelete(array $rows, string $revision, ?string $listContext): never
{
    global $lang;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsCommentsViewCopy();
    $images = fourcmsCommentsImageContexts($rows);
    fourcmsCommentsHeader();
    ?>
    <div class="fourcms-comments">
        <form class="card fourcms-comments-confirm" method="post" action="<?= fourcmsCommentsHref(fourcmsCommentsRoute('deletecomment', $listContext) . '#comment-moderation-feedback') ?>">
            <?php fourcmsCommentsToken(); ?>
            <input type="hidden" name="revision" value="<?= $escape($revision) ?>">
            <div class="card-header">
                <h2 class="card-title" id="comment-moderation-feedback" tabindex="-1"><?= $escape($copy['confirm_delete']) ?></h2>
            </div>
            <div class="card-body">
                <ul class="fourcms-comments-delete-list" role="list">
                    <?php foreach ($rows as $row): ?>
                        <li class="text-break">
                            <input type="hidden" name="deletecomments[]" value="<?= (int) $row['comment_id'] ?>">
                            <strong><?= $escape((string) $row['comment_headline']) ?></strong>
                            <span class="text-secondary"><?= $escape((string) $row['user_name']) ?> · ID <?= (int) $row['comment_id'] ?></span>
                            <div>
                                <span class="text-secondary"><?= $escape($lang['image']) ?></span>
                                <?php fourcmsCommentsRenderImageContext(
                                    (int) $row['image_id'], (int) $row['comment_id'], $images[$row['image_id']] ?? [],
                                    $copy['preview_comment'], newTab: true,
                                ); ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="card-footer fourcms-comments-actions">
                <a class="btn" href="<?= fourcmsCommentsHref(fourcmsCommentsRoute('modifycomments', $listContext) . '#comment-moderation-results') ?>"><?= $escape($copy['cancel']) ?></a>
                <button class="btn btn-danger" type="submit"><?= $escape($lang['delete']) ?></button>
            </div>
        </form>
    </div>
    <?php
    show_admin_footer();
    exit;
}
