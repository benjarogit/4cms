<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-category-policy.php';
require_once ROOT_PATH . 'includes/fourcms-image-credit.php';

function fourcmsQueueApprovalCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'visibility' => 'Sichtbar nach Freigabe',
            AUTH_ALL => 'Öffentlich', AUTH_USER => 'Registrierte Benutzer',
            AUTH_ACL => 'Benutzer mit passenden Gruppenrechten', AUTH_ADMIN => 'Nur Administration',
            'unknown' => 'Sichtbarkeit nicht bestimmbar',
            'credit' => 'IPTC-Bildnachweis', 'none' => 'Kein auslesbarer Nachweis',
            'proposed' => 'Vorschlag vorhanden', 'confirmed' => 'Bestätigt',
            'changed' => 'Dateiangaben geändert', 'remote' => 'Dateiverweis · nicht prüfbar',
            'unreadable' => 'Quelldatei nicht verfügbar', 'inactive' => 'Nachweisfunktion nicht verfügbar',
        ],
        'es' => [
            'visibility' => 'Visible tras la aprobación',
            AUTH_ALL => 'Público', AUTH_USER => 'Usuarios registrados',
            AUTH_ACL => 'Usuarios con los permisos de grupo necesarios', AUTH_ADMIN => 'Solo administración',
            'unknown' => 'Visibilidad sin determinar',
            'credit' => 'Créditos IPTC', 'none' => 'No hay créditos legibles',
            'proposed' => 'Hay una sugerencia', 'confirmed' => 'Confirmados',
            'changed' => 'Los datos del archivo han cambiado', 'remote' => 'Enlace de archivo · no verificable',
            'unreadable' => 'Archivo de origen no disponible', 'inactive' => 'Función de créditos no disponible',
        ],
        default => [
            'visibility' => 'Visible after approval',
            AUTH_ALL => 'Public', AUTH_USER => 'Registered users',
            AUTH_ACL => 'Users with matching group permissions', AUTH_ADMIN => 'Administrators only',
            'unknown' => 'Visibility could not be determined',
            'credit' => 'IPTC image credit', 'none' => 'No readable credit',
            'proposed' => 'Suggestion available', 'confirmed' => 'Confirmed',
            'changed' => 'File details changed', 'remote' => 'File reference · cannot check',
            'unreadable' => 'Source file unavailable', 'inactive' => 'Image credit feature unavailable',
        ],
    };
}

function fourcmsQueueImageCreditStatus(array $row, string $mediaKind, bool $creditEnabled): string
{
    if (!$creditEnabled) {
        return 'inactive';
    }
    if ($mediaKind === 'remote') {
        return 'remote';
    }
    $name = $row['image_media_file'];
    if ($mediaKind !== 'local' || !is_readable(MEDIA_TEMP_PATH . '/' . $name)) {
        return 'unreadable';
    }
    $credit = fourcmsImageCreditRead(MEDIA_TEMP_PATH, $name);
    $approval = $row['fourcms_credit'];
    if ($approval !== null) {
        return $credit !== [] && hash_equals($approval, fourcmsImageCreditDigest($credit)) ? 'confirmed' : 'changed';
    }
    return $credit === [] ? 'none' : 'proposed';
}

function fourcmsQueueStylesheet(): string
{
    return '<link rel="stylesheet" href="' . ROOT_PATH . 'admin/fourcms-image-queue.css?v=453688801273">';
}

function fourcmsQueueRoute(array $filters): string
{
    return 'validateimages.php?' . http_build_query(['action' => 'validateimages'] + $filters);
}

function fourcmsQueueReturnToImage(array $filters, int $imageId): string
{
    return fourcmsQueueRoute($filters + ['return_image' => $imageId]) . '#image-review-return';
}

function fourcmsQueueRedirectWithResults(array $filters, array $messages): never
{
    global $site_sess;
    $receipt = bin2hex(random_bytes(16));
    $receipts = $site_sess->get_session_var('fourcms_image_review_receipts');
    $receipts = is_array($receipts) ? $receipts : [];
    $receipts[$receipt] = ['filters' => $filters, 'messages' => $messages];
    $site_sess->set_session_var('fourcms_image_review_receipts', array_slice($receipts, -12, null, true));
    redirect(fourcmsQueueRoute($filters + ['receipt' => $receipt]) . '#image-review-response');
}

function fourcmsQueueTakeResults(mixed $receipt, array $filters): array
{
    global $site_sess;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        return [];
    }
    if ($receipt === null) {
        $messages = $site_sess->get_session_var('fourcms_image_review_results');
        $site_sess->drop_session_var('fourcms_image_review_results');
        return is_array($messages) ? $messages : [];
    }
    if (!is_string($receipt) || preg_match('/\A[a-f0-9]{32}\z/', $receipt) !== 1) {
        return [];
    }
    $receipts = $site_sess->get_session_var('fourcms_image_review_receipts');
    if (!is_array($receipts) || ($receipts[$receipt]['filters'] ?? null) !== $filters) {
        return [];
    }
    $messages = $receipts[$receipt]['messages'];
    unset($receipts[$receipt]);
    $site_sess->set_session_var('fourcms_image_review_receipts', $receipts);
    return $messages;
}

function fourcmsQueueHref(string $route): string
{
    global $site_sess;
    return fourcmsAdminEscape($site_sess->url($route, '&'));
}

function fourcmsQueueCategoryOptions(int $selected): string
{
    global $drop_down_cat_cache, $cat_parent_cache;
    $drop_down_cat_cache = $cat_parent_cache;
    $options = get_category_dropdown_bits($selected);
    // A direct link can refer to a category outside the rooted dropdown.
    // Preserve its numeric filter even if the category is no longer listed.
    if ($selected > 0 && !str_contains($options, '<option value="' . $selected . '" selected')) {
        $options .= '<option value="' . $selected . '" selected>#' . $selected . '</option>';
    }
    return $options;
}

function fourcmsQueuePreview(string $name, bool $thumbnail = false): ?string
{
    $root = $thumbnail ? THUMB_TEMP_PATH : MEDIA_TEMP_PATH;
    if (!check_thumb_type($name) || fourcmsReviewStat($root, $name) === null) {
        return null;
    }
    $info = @getimagesize($root . '/' . $name);
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
        return null;
    }
    return $root . '/' . rawurlencode($name);
}

function fourcmsQueueOrder(): array
{
    global $lang;
    return [
        'i.image_date' => $lang['field_date'], 'i.image_name' => $lang['field_image_name'],
        'i.cat_id' => $lang['field_category'], get_user_table_field('u.', 'user_name') => $lang['field_username'],
    ];
}

function fourcmsQueueFilters(array $order, array $input): array
{
    $integer = static function (string $key, int $default) use ($input): int {
        $value = $input[$key] ?? null;
        return is_string($value) && preg_match('/\A[0-9]{1,10}\z/', $value) ? (int) $value : $default;
    };
    $category = min(4294967295, $integer('cat_id', 0));
    $sort = $input['orderby'] ?? '';
    $sort = is_string($sort) && isset($order[$sort]) ? $sort : 'i.image_date';
    $direction = ($input['direction'] ?? '') === 'DESC' ? 'DESC' : 'ASC';
    $limit = max(1, min(100, $integer('limitnumber', 10)));
    $page = max(1, $integer('page', intdiv(max(0, $integer('limitstart', 1) - 1), $limit) + 1));
    return ['cat_id' => $category, 'orderby' => $sort, 'direction' => $direction, 'limitnumber' => $limit, 'page' => $page];
}

function fourcmsQueuePublishedLinks(array $messages): array
{
    $ids = array_values(array_filter(array_column($messages, 2), 'is_int'));
    if ($ids === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $images = fourcmsReviewQuery('SELECT image_id, cat_id FROM ' . IMAGES_TABLE
            . ' WHERE image_active = 1 AND image_id IN (' . $placeholders . ')', $ids);
    } catch (FourcmsReviewQueryError) {
        error_log('4cms could not load gallery links for media approval results.');
        return [];
    }
    $links = [];
    while ($image = $images->fetch_assoc()) {
        $category = (int) $image['cat_id'];
        if (check_permission('auth_viewcat', $category) && check_permission('auth_viewimage', $category)) {
            $id = (int) $image['image_id'];
            $links[$id] = fourcmsQueueHref(ROOT_PATH . 'details.php?' . URL_IMAGE_ID . '=' . $id);
        }
    }
    return $links;
}

function fourcmsQueueRender(string $action): never
{
    global $config, $lang, $cat_cache, $site_sess, $site_db, $url_show_profile;
    $label = fourcmsReviewLabels();
    $escape = 'fourcmsAdminEscape';
    $userId = get_user_table_field('u.', 'user_id');
    $userName = get_user_table_field('u.', 'user_name');
    $order = fourcmsQueueOrder();
    $filters = fourcmsQueueFilters($order, $_GET + $_POST);
    if ($action === 'saveimages') {
        fourcmsReviewRequirePost();
        fourcmsQueueRedirectWithResults($filters, fourcmsReviewApply());
    }

    $conditions = $filters['cat_id'] === 0 ? '' : ' WHERE i.cat_id = ?';
    $parameters = $conditions === '' ? [] : [$filters['cat_id']];
    $total = (int) fourcmsReviewQuery(
        'SELECT COUNT(*) FROM ' . IMAGES_TEMP_TABLE . ' i' . $conditions, $parameters,
    )->fetch_row()[0];
    $limit = $filters['limitnumber'];
    $pages = max(1, (int) ceil($total / $limit));
    $receiptFilters = $filters;
    $filters['page'] = $page = min($filters['page'], $pages);
    $offset = ($page - 1) * $limit;
    $sort = $filters['orderby'];
    $direction = $filters['direction'];
    $pendingCredit = isset($site_db->get_table_fields(IMAGES_TEMP_TABLE)['fourcms_credit']);
    $creditEnabled = $pendingCredit && isset($site_db->get_table_fields(IMAGES_TABLE)['fourcms_credit']);
    $creditColumn = $pendingCredit ? 'i.fourcms_credit' : 'NULL';
    $result = fourcmsReviewQuery(
        "SELECT i.image_id, i.cat_id, c.cat_id AS album_id, i.user_id, i.image_name, i.image_date, i.image_media_file,
            i.image_thumb_file, $creditColumn AS fourcms_credit, $userName AS reviewer_display_name
         FROM " . IMAGES_TEMP_TABLE . ' i LEFT JOIN ' . USERS_TABLE . " u ON $userId = i.user_id"
         . ' LEFT JOIN ' . CATEGORIES_TABLE . ' c ON c.cat_id = i.cat_id'
         . $conditions . " ORDER BY $sort $direction, i.image_id ASC LIMIT ? OFFSET ?", [...$parameters, $limit, $offset],
    );
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $audiences = fourcmsCategoryViewLevels($cat_cache);
    $approvalCopy = fourcmsQueueApprovalCopy();
    $rules = [AUTH_ALL, AUTH_USER, AUTH_ACL, AUTH_ADMIN];
    $visibleIds = array_map('intval', array_column($rows, 'image_id'));
    $requestedReturn = $_GET['return_image'] ?? null;
    $returnId = is_string($requestedReturn) && preg_match('/\A[1-9][0-9]{0,9}\z/', $requestedReturn)
        && (int) $requestedReturn <= 4294967295 ? (int) $requestedReturn : null;
    $returnVisible = $returnId !== null && in_array($returnId, $visibleIds, true);
    // Keep an unread receipt available if loading the queue itself fails.
    $messages = fourcmsQueueTakeResults($_GET['receipt'] ?? null, $receiptFilters);
    $publishedLinks = fourcmsQueuePublishedLinks($messages);
    $category = $filters['cat_id'];
    $links = $category === 0 ? [] : [[
        $lang['field_category'] . ' · ' . ($cat_cache[$category]['cat_name'] ?? '#' . $category),
        fourcmsQueueRoute(array_replace($filters, ['cat_id' => 0, 'page' => 1])) . '#image-review-results',
    ]];
    show_admin_header(fourcmsQueueStylesheet());
    ?>
<div class="fourcms-image-queue">
    <?php if ($messages !== []): ?>
        <section id="image-review-response" tabindex="-1" aria-labelledby="image-review-response-title">
            <h2 id="image-review-response-title" class="h3 mb-2"><?= $escape($label['result_title']) ?></h2>
            <ul class="fourcms-queue-results" role="list">
                <?php foreach ($messages as $message): ?>
                    <?php
                    [$result, $name] = $message;
                    $publishedLink = $publishedLinks[$message[2] ?? 0] ?? null;
                    $pendingId = $message['pending_id'] ?? null;
                    $pendingLink = is_int($pendingId) && in_array($pendingId, $visibleIds, true)
                        ? fourcmsQueueHref(fourcmsQueueReturnToImage($filters, $pendingId)) : null;
                    $style = match ($result) {
                        'approved', 'rejected', 'updated' => 'success',
                        'attention', 'failed' => 'danger',
                        'cleanup' => 'warning',
                        default => 'info',
                    }; ?>
                    <li class="alert alert-<?= $style ?>">
                        <?php if ($name !== ''): ?><strong><?= $escape($name) ?></strong><?php endif; ?>
                        <?= $escape($label[$result]) ?>
                        <?php if ($publishedLink !== null): ?>
                            <div class="mt-1">
                                <a class="alert-link" href="<?= $publishedLink ?>" aria-label="<?= $escape($label['view_published'] . ' · ' . $name) ?>"><?= $escape($label['view_published']) ?></a>
                            </div>
                        <?php elseif ($pendingLink !== null): ?>
                            <div class="mt-1">
                                <a class="alert-link" href="<?= $pendingLink ?>"><?= $escape($label['return_image']) ?></a>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
    <?php if ($returnId !== null && !$returnVisible): ?>
        <p class="alert alert-info mb-0" id="image-review-return" tabindex="-1"><?= $escape($label['return_missing']) ?></p>
    <?php endif; ?>
    <form class="card" method="get" action="<?= fourcmsQueueHref('validateimages.php#image-review-results') ?>">
        <div class="card-body fourcms-queue-filters">
            <input type="hidden" name="action" value="validateimages">
            <?php if ($site_sess->mode === 'get'): ?>
                <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
            <?php endif; ?>
            <?php if (!empty($GLOBALS['l'])): ?>
                <input type="hidden" name="l" value="<?= $escape($GLOBALS['l']) ?>">
            <?php endif; ?>
            <label>
                <span class="form-label"><?= $escape($lang['field_category']) ?></span>
                <select class="form-select" name="cat_id">
                    <option value="0"><?= $escape($lang['all_categories']) ?></option>
                    <?= fourcmsQueueCategoryOptions($filters['cat_id']) ?>
                </select>
            </label>
            <label>
                <span class="form-label"><?= $escape($lang['order_by']) ?></span>
                <select class="form-select" name="orderby">
                    <?php foreach ($order as $field => $description): ?>
                        <option value="<?= $escape($field) ?>" <?= $field === $sort ? 'selected' : '' ?>><?= $escape($description) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span class="form-label"><?= $escape($lang['asc'] . ' / ' . $lang['desc']) ?></span>
                <select class="form-select" name="direction">
                    <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>><?= $escape($lang['asc']) ?></option>
                    <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>><?= $escape($lang['desc']) ?></option>
                </select>
            </label>
            <label>
                <span class="form-label"><?= $escape($lang['results_per_page']) ?></span>
                <input class="form-control" type="number" name="limitnumber" min="1" max="100" value="<?= $limit ?>">
            </label>
            <button type="submit" class="btn btn-outline-primary"><?= $escape($lang['search']) ?></button>
        </div>
    </form>
    <?php if ($rows === []): ?>
        <section class="card card-body mb-0">
            <h2 class="h3 mb-0" id="image-review-results" tabindex="-1"><?= $escape($label['empty']) ?></h2>
            <?php fourcmsAdminActiveFilters($links); ?>
        </section>
    <?php else: ?>
        <h2 class="fourcms-queue-count h3 mb-0" id="image-review-results" tabindex="-1"><?= $escape($lang['showing']) ?> <?= $offset + 1 ?>–<?= $offset + count($rows) ?> · <?= $escape($lang['found']) ?> <?= $total ?></h2>
        <?php fourcmsAdminActiveFilters($links); ?>
        <form method="post" action="<?= fourcmsQueueHref('validateimages.php?action=saveimages') ?>">
            <?php fourcmsReviewToken(); ?>
            <input type="hidden" name="action" value="saveimages">
            <?php foreach ($filters as $key => $value): ?>
                <input type="hidden" name="<?= $escape($key) ?>" value="<?= $escape((string) $value) ?>">
            <?php endforeach; ?>
            <ul class="fourcms-queue-list">
                <?php foreach ($rows as $row): ?>
                    <?php
                    $id = (int) $row['image_id'];
                    $categoryId = (int) $row['cat_id'];
                    $memberId = (int) $row['user_id'];
                    $name = $row['image_media_file'];
                    $mediaKind = fourcmsReviewSourceKind($name, fourcmsReviewStat(MEDIA_TEMP_PATH, $name) !== null, false);
                    $thumbnail = $row['image_thumb_file'];
                    $previewKind = fourcmsReviewSourceKind($thumbnail, fourcmsReviewStat(THUMB_TEMP_PATH, $thumbnail) !== null, true);
                    $media = match ($mediaKind) {
                        'local' => MEDIA_TEMP_PATH . '/' . rawurlencode($name),
                        'remote' => $name,
                        default => null,
                    };
                    $issues = array_filter([
                        $row['album_id'] === null ? 'no_album' : null,
                        $mediaKind === 'unavailable' ? 'no_original' : null,
                        $previewKind === 'unavailable' ? 'no_preview' : null,
                    ]);
                    $preview = fourcmsQueuePreview($row['image_thumb_file'], true) ?? fourcmsQueuePreview($name);
                    $albumAudience = $audiences[$categoryId] ?? null;
                    $imageRule = $cat_cache[$categoryId]['auth_viewimage'] ?? null;
                    $imageAudience = $imageRule === null ? null : (int) $imageRule;
                    $visibility = $row['album_id'] !== null && in_array($albumAudience, $rules, true)
                        && in_array($imageAudience, $rules, true) ? max($albumAudience, $imageAudience) : 'unknown';
                    $creditStatus = fourcmsQueueImageCreditStatus($row, $mediaKind, $creditEnabled);
                    $caption = 'queue-image-' . $id;
                    ?>
                    <li class="card"<?= $returnId === $id ? ' id="image-review-return" tabindex="-1" aria-labelledby="' . $caption . '"' : '' ?>>
                        <div class="card-body fourcms-queue-row">
                            <?php if ($preview !== null): ?>
                                <img class="fourcms-queue-preview" src="<?= $escape($preview) ?>" alt="" width="128" height="96" loading="lazy">
                            <?php else: ?>
                                <span class="fourcms-queue-preview fourcms-queue-preview-empty" aria-hidden="true"></span>
                            <?php endif; ?>
                            <div class="fourcms-queue-meta">
                                <h2 id="<?= $caption ?>"><?= format_text($row['image_name'], 2) ?></h2>
                                <p class="text-secondary">ID <?= $id ?></p>
                                <?php if ($media !== null): ?>
                                    <a class="fourcms-queue-filename" href="<?= $escape($media) ?>" rel="noopener noreferrer" target="_blank"><?= $escape($name) ?></a>
                                <?php else: ?>
                                    <?php if ($name !== ''): ?><p class="fourcms-queue-filename"><?= $escape($name) ?></p><?php endif; ?>
                                <?php endif; ?>
                                <dl>
                                    <div>
                                        <dt><?= $escape($lang['field_category']) ?></dt>
                                        <dd>
                                            <?php if (isset($cat_cache[$categoryId]['cat_name'])): ?>
                                                <a href="<?= fourcmsQueueHref(ROOT_PATH . 'categories.php?' . http_build_query([URL_CAT_ID => $categoryId])) ?>"><?= format_text($cat_cache[$categoryId]['cat_name'], 2) ?></a>
                                            <?php else: ?>—<?php endif; ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($lang['field_username']) ?></dt>
                                        <dd>
                                            <?php $member = $row['reviewer_display_name'] ?? ($memberId === GUEST ? $lang['userlevel_guest'] : '—'); ?>
                                            <?php if ($memberId > 0 && $row['reviewer_display_name'] !== null && empty($url_show_profile)): ?>
                                                <a href="<?= fourcmsQueueHref(ROOT_PATH . 'member.php?' . http_build_query(['action' => 'showprofile', URL_USER_ID => $memberId])) ?>"><?= format_text($member, 2) ?></a>
                                            <?php else: ?>
                                                <?= format_text($member, 2) ?>
                                            <?php endif; ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($lang['field_date']) ?></dt>
                                        <dd><time datetime="<?= gmdate('c', (int) $row['image_date']) ?>"><?= $escape(format_date($config['date_format'] . ' ' . $config['time_format'], $row['image_date'])) ?></time></dd>
                                    </div>
                                </dl>
                                <?php if ($issues !== []): ?>
                                    <ul id="<?= $caption ?>-issues" class="fourcms-queue-issues">
                                        <?php foreach ($issues as $issue): ?><li><?= $escape($label[$issue]) ?></li><?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                            <div class="fourcms-queue-decision">
                                <dl class="fourcms-queue-approval" id="<?= $caption ?>-approval">
                                    <div>
                                        <dt><?= $escape($approvalCopy['visibility']) ?></dt>
                                        <dd><?= $escape($approvalCopy[$visibility]) ?></dd>
                                    </div>
                                    <div>
                                        <dt><?= $escape($approvalCopy['credit']) ?></dt>
                                        <dd><?= $escape($approvalCopy[$creditStatus]) ?></dd>
                                    </div>
                                </dl>
                                <label>
                                    <span id="<?= $caption ?>-decision" class="form-label"><?= $escape($label['decision']) ?></span>
                                    <select class="form-select" name="image_list[<?= $id ?>]" aria-labelledby="<?= $caption ?>-decision <?= $caption ?>" aria-describedby="<?= $caption ?>-approval<?= $issues !== [] ? ' ' . $caption . '-issues' : '' ?>">
                                        <option value="2"><?= $escape($label['keep']) ?></option>
                                        <option value="1"<?= $issues !== [] ? ' disabled' : '' ?>><?= $escape($label['approve']) ?></option>
                                        <option value="0"><?= $escape($label['reject']) ?></option>
                                    </select>
                                </label>
                                <a class="btn btn-outline-secondary" aria-describedby="<?= $caption ?>" href="<?= fourcmsQueueHref('validateimages.php?' . http_build_query(['action' => 'editimage', 'image_id' => $id] + $filters)) ?>"><?= $escape($lang['edit']) ?></a>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="fourcms-queue-apply">
                <button class="btn btn-primary" type="submit"><?= $escape($label['apply']) ?></button>
            </div>
        </form>
        <?php if ($pages > 1): ?>
            <nav class="fourcms-queue-pages" aria-label="<?= $escape($lang['nav_images_validate']) ?>">
                <?php if ($page > 1): ?><a rel="prev" class="btn btn-outline-secondary" href="<?= fourcmsQueueHref(fourcmsQueueRoute(array_replace($filters, ['page' => $page - 1])) . '#image-review-results') ?>"><?= $escape($label['previous']) ?></a><?php endif; ?>
                <span aria-current="page"><?= $page ?> / <?= $pages ?></span>
                <?php if ($page < $pages): ?><a rel="next" class="btn btn-outline-secondary" href="<?= fourcmsQueueHref(fourcmsQueueRoute(array_replace($filters, ['page' => $page + 1])) . '#image-review-results') ?>"><?= $escape($label['next']) ?></a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
    show_admin_footer();
    exit;
}
