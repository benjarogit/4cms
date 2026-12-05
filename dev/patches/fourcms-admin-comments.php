<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-comment-storage.php';
require_once ROOT_PATH . 'admin/fourcms-admin-date-range.php';

function fourcmsCommentsCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'missing' => 'Der ausgewählte Kommentar ist nicht mehr verfügbar.',
            'selection' => 'Wähle mindestens einen Kommentar aus.',
            'invalid' => 'Prüfe den eingegebenen Wert.',
            'date' => 'Gib ein gültiges Datum im angezeigten Format ein.',
            'stale' => 'Die Auswahl hat sich geändert. Prüfe die aktuellen Kommentare, bevor du es erneut versuchst.',
            'failed' => 'Der Vorgang konnte nicht abgeschlossen werden. Prüfe den aktuellen Stand vor einem neuen Versuch.',
            'edit_restored' => 'Speichern fehlgeschlagen. Der vorherige Kommentar wurde wiederhergestellt.',
            'restored' => 'Löschen fehlgeschlagen. Die bisherigen Kommentare und Zähler wurden wiederhergestellt.',
            'partial' => 'Löschen oder Wiederherstellung ließen sich nicht vollständig prüfen. Prüfe die Kommentare und ihre Zähler.',
            'method' => 'Sende diese Änderung über das Formular.',
            'csrf' => 'Öffne das Formular erneut, um die Sitzung zu bestätigen.',
        ],
        'es' => [
            'missing' => 'El comentario seleccionado ya no está disponible.',
            'selection' => 'Selecciona al menos un comentario.',
            'invalid' => 'Revisa el valor introducido.',
            'date' => 'Introduce una fecha válida en el formato indicado.',
            'stale' => 'La selección cambió. Revisa los comentarios actuales antes de reintentar.',
            'failed' => 'No se pudo completar la operación. Revisa el estado antes de reintentar.',
            'edit_restored' => 'No se pudo guardar el cambio. Se restauró el comentario anterior.',
            'restored' => 'No se pudo eliminar la selección. Se restauraron los comentarios y sus contadores.',
            'partial' => 'No se pudo verificar la eliminación o la restauración completa. Revisa los comentarios y sus contadores.',
            'method' => 'Envía este cambio desde el formulario.',
            'csrf' => 'Abre el formulario de nuevo para verificar la sesión.',
        ],
        default => [
            'missing' => 'The selected comment is no longer available.',
            'selection' => 'Select at least one comment.',
            'invalid' => 'Check the value you entered.',
            'date' => 'Enter a valid date in the displayed format.',
            'stale' => 'The selection changed. Review the current comments before trying again.',
            'failed' => 'Could not complete the operation. Check the current state before trying again.',
            'edit_restored' => 'Saving failed. The previous comment was restored.',
            'restored' => 'Removal failed. The original comments and counts were restored.',
            'partial' => 'Could not verify the removal or full recovery. Check the comments and their counts.',
            'method' => 'Submit this change from the form.',
            'csrf' => 'Open the form again to verify your session.',
        ],
    };
}

function fourcmsCommentsHref(string $route): string
{
    global $site_sess;
    return fourcmsAdminEscape($site_sess->url($route, '&'));
}

function fourcmsCommentsHeader(): void
{
    show_admin_header('<link rel="stylesheet" href="' . ROOT_PATH . 'admin/fourcms-admin-comments.css?v=45dcb201ab4a">');
}

function fourcmsCommentsToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

function fourcmsCommentsFail(string $key, int $status, ?string $listContext = null): never
{
    global $lang;
    http_response_code($status);
    fourcmsCommentsHeader();
    echo '<p id="comment-moderation-feedback" class="alert alert-danger" role="alert" tabindex="-1">', fourcmsAdminEscape(fourcmsCommentsCopy()[$key]),
        '</p><a class="btn btn-outline-secondary" href="', fourcmsCommentsHref(fourcmsCommentsRoute('modifycomments', $listContext) . '#comment-moderation-results'),
        '">', fourcmsAdminEscape($lang['back_overview']), '</a>';
    show_admin_footer();
    exit;
}

function fourcmsCommentsId(mixed $value): ?int
{
    if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $value) || (int) $value > 4294967295) {
        return null;
    }
    return (int) $value;
}

function fourcmsCommentsTimestamp(string $value, bool $verifyWallTime = false): ?int
{
    $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
    if (!$date || $date->format($format) !== $value) {
        return null;
    }
    $result = fourcmsCommentsQuery(
        'SELECT instant, FROM_UNIXTIME(instant) AS local_time FROM (SELECT UNIX_TIMESTAMP(?) AS instant) AS parsed',
        [$value],
    )->fetch_assoc();
    $timestamp = $result['instant'];
    if ($timestamp === null || (int) $timestamp > 4294967295
        || ($verifyWallTime && $result['local_time'] !== $date->format('Y-m-d H:i:s'))) {
        return null;
    }
    return (int) $timestamp;
}

function fourcmsCommentsRoute(string $action, ?string $listContext, ?int $commentId = null): string
{
    $query = ['action' => $action === 'modifycomments' && $listContext !== null ? 'findcomments' : $action];
    if ($commentId !== null) {
        $query['comment_id'] = $commentId;
    }
    if ($listContext !== null) {
        $query['results'] = $listContext;
    }
    return 'comments.php?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}

function fourcmsCommentsListContext(mixed $requested): ?string
{
    global $site_sess;
    $lists = $site_sess->get_session_var('fourcms_comment_lists');
    return is_string($requested) && preg_match('/\A[a-f0-9]{32}\z/', $requested) === 1 && isset($lists[$requested])
        ? $requested : null;
}

function fourcmsCommentsRememberList(array $filters, int $page): string
{
    global $site_sess;
    $criteria = $filters + ['page' => (string) $page];
    $lists = (array) $site_sess->get_session_var('fourcms_comment_lists');
    $existing = array_search($criteria, $lists, true);
    if (is_string($existing)) {
        return $existing;
    }
    $key = bin2hex(random_bytes(16));
    $lists[$key] = $criteria;
    $site_sess->set_session_var('fourcms_comment_lists', array_slice($lists, -12, null, true));
    return $key;
}

function fourcmsCommentsTakeResult(mixed $receipt, ?string $listContext): ?string
{
    global $site_sess;
    if (!is_string($receipt) || preg_match('/\A[a-f0-9]{32}\z/', $receipt) !== 1) {
        return null;
    }
    $notices = (array) $site_sess->get_session_var('fourcms_comment_result');
    $notice = $notices[$receipt] ?? null;
    if (!is_array($notice) || $notice['context'] !== $listContext) {
        return null;
    }
    unset($notices[$receipt]);
    $site_sess->set_session_var('fourcms_comment_result', $notices);
    return $notice['code'];
}

function fourcmsCommentsList(array $input, bool $isSearch, ?string $returningContext, mixed $receipt): never
{
    global $lang;
    $orderBy = [
        'c.comment_date' => $lang['field_date'], 'i.image_name' => $lang['field_image_name'],
        'c.image_id' => $lang['image'] . ' ID', 'c.user_name' => $lang['field_username'],
        'c.comment_headline' => $lang['field_headline'],
    ];
    $filters = $errors = $where = $parameters = [];
    $copy = fourcmsCommentsCopy();
    foreach (['image_id' => 'c.image_id', 'image_name' => 'i.image_name', 'user_name' => 'c.user_name',
        'comment_headline' => 'c.comment_headline', 'comment_text' => 'c.comment_text'] as $name => $column) {
        $value = $input[$name] ?? '';
        if (!is_string($value) || strlen($value) > 1024 || !preg_match('//u', $value)) {
            $errors[$name] = $copy['invalid'];
            $value = '';
        }
        $filters[$name] = trim($value);
        if ($filters[$name] !== '') {
            if ($name === 'image_id' && !ctype_digit($filters[$name])) {
                $errors[$name] = $copy['invalid'];
            } else {
                $where[] = 'INSTR(LOWER(' . $column . '), LOWER(?)) > 0';
                $parameters[] = $filters[$name];
            }
        }
    }
    $dates = fourcmsAdminDateRange($input, fourcmsCommentsTimestamp(...));
    $filters += $dates['values'];
    $errors += $dates['errors'];
    if ($dates['intervals'] !== []) {
        $where[] = fourcmsAdminDateCondition('c.comment_date', $dates['intervals']);
        array_push($parameters, ...array_merge(...$dates['intervals']));
    }
    $sort = $input['orderby'] ?? null;
    $filters['orderby'] = is_string($sort) && isset($orderBy[$sort]) ? $sort : 'c.comment_date';
    $filters['direction'] = ($input['direction'] ?? null) === 'ASC' ? 'ASC' : 'DESC';
    $limit = min(fourcmsCommentsId($input['limitnumber'] ?? null) ?? 50, 100);
    $filters['limitnumber'] = (string) $limit;
    $page = fourcmsCommentsId($input['page'] ?? null)
        ?? intdiv((fourcmsCommentsId($input['limitstart'] ?? null) ?? 1) - 1, $limit) + 1;
    if ($errors !== []) {
        http_response_code(422);
        fourcmsCommentsRenderList($filters, $orderBy, [], 0, 1, $errors);
    }

    $from = ' FROM ' . COMMENTS_TABLE . ' c LEFT JOIN ' . IMAGES_TABLE . ' i ON c.image_id = i.image_id';
    $condition = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    $total = (int) fourcmsCommentsQuery('SELECT COUNT(*)' . $from . $condition, $parameters)->fetch_row()[0];
    $page = min($page, intdiv(max(0, $total - 1), $limit) + 1);
    $rows = fourcmsCommentsQuery('SELECT c.comment_id,c.image_id,c.user_id,c.user_name,c.comment_headline,'
        . 'LEFT(c.comment_text, 241) AS comment_text,c.comment_date,i.image_name,i.cat_id,i.image_active,i.image_allow_comments'
        . $from . $condition
        . ' ORDER BY ' . $filters['orderby'] . ' ' . $filters['direction'] . ', c.comment_id DESC LIMIT ? OFFSET ?',
        [...$parameters, $limit, ($page - 1) * $limit])->fetch_all(MYSQLI_ASSOC);
    $listContext = $isSearch && $rows !== [] ? fourcmsCommentsRememberList($filters, $page) : null;
    fourcmsCommentsRenderList($filters, $orderBy, $rows, $total, $page,
        listContext: $listContext, result: fourcmsCommentsTakeResult($receipt, $returningContext));
}

function fourcmsCommentsImageContexts(array $rows): array
{
    $imageIds = array_values(array_unique(array_map('intval', array_column($rows, 'image_id'))));
    $placeholders = implode(',', array_fill(0, count($imageIds), '?'));
    $images = fourcmsCommentsQuery('SELECT image_id,image_name,cat_id,image_active,image_allow_comments FROM '
        . IMAGES_TABLE . ' WHERE image_id IN (' . $placeholders . ')', $imageIds)->fetch_all(MYSQLI_ASSOC);
    return array_column($images, null, 'image_id');
}

function fourcmsCommentsGalleryRoute(int $imageId, int $commentId, array $image): ?string
{
    if ((int) ($image['image_active'] ?? 0) !== 1 || (int) ($image['image_allow_comments'] ?? 0) !== 1) {
        return null;
    }

    $categoryId = (int) $image['cat_id'];
    if (!check_permission('auth_viewcat', $categoryId)
        || !check_permission('auth_viewimage', $categoryId)
        || !check_permission('auth_readcomment', $categoryId)) {
        return null;
    }

    return '../details.php?' . URL_IMAGE_ID . '=' . $imageId . '#comment' . $commentId;
}

function fourcmsCommentsRevision(array $rows, string $action): string
{
    global $site_sess;
    $key = $site_sess->get_session_var('fourcms_comment_revision_key');
    if (!is_string($key) || strlen($key) !== 64) {
        $key = bin2hex(random_bytes(32));
        $site_sess->set_session_var('fourcms_comment_revision_key', $key);
    }
    return hash_hmac('sha256', serialize([$action, $rows]), $key);
}

function fourcmsCommentsEditValues(array $post, array $row): array
{
    $copy = fourcmsCommentsCopy();
    $errors = [];
    foreach (['user_name' => 100, 'comment_headline' => 255, 'comment_text' => 65535, 'comment_ip' => 20] as $name => $limit) {
        $value = $post[$name] ?? null;
        if (!is_string($value) || !preg_match('//u', $value) || str_contains($value, "\0")) {
            $errors[$name] = $copy['invalid'];
            continue;
        }
        $row[$name] = trim($value);
        $minimum = $name === 'comment_ip' ? 0 : 1;
        if ($name === 'comment_text' ? ($row[$name] === '' || strlen($row[$name]) > $limit)
            : !preg_match('/\A[^\x00-\x1f\x7f]{' . $minimum . ',' . $limit . '}\z/u', $row[$name])) {
            $errors[$name] = $copy['invalid'];
        }
    }
    $date = $post['comment_date'] ?? null;
    $originalDate = (string) $row['displayed_date'];
    $row['displayed_date'] = is_string($date) && strlen($date) <= 19 && !str_contains($date, "\0") ? trim($date) : '';
    $submittedDate = fourcmsAdminNormalizeEditorTime($row['displayed_date']);
    $timestamp = match (true) {
        $submittedDate === $originalDate => (int) $row['comment_date'],
        $submittedDate === '' => time(),
        default => fourcmsCommentsTimestamp($submittedDate, verifyWallTime: true),
    };
    if (!is_string($date) || strlen($date) > 19 || str_contains($date, "\0") || $timestamp === null) {
        $errors['comment_date'] = $copy['date'];
    }
    return [$row, $errors, $timestamp];
}

function fourcmsCommentsMutate(string $action, array $ids, array $post): array
{
    global $user_table_fields;
    $delete = $action === 'deletecomment';
    $tables = [COMMENTS_TABLE];
    $updateUsers = $delete && !empty($user_table_fields['user_comments']) && !empty($user_table_fields['user_id']);
    if ($delete) {
        $tables[] = IMAGES_TABLE;
        if ($updateUsers) {
            $tables[] = USERS_TABLE;
        }
    }
    fourcmsCommentsQuery('LOCK TABLES ' . implode(' WRITE, ', $tables) . ' WRITE');
    try {
        $rows = fourcmsCommentsRows($ids);
        $revision = $post['revision'] ?? null;
        if (count($rows) !== count($ids) || !is_string($revision) || !hash_equals(fourcmsCommentsRevision($rows, $action), $revision)) {
            return ['stale'];
        }
        if (!$delete) {
            [$row, $errors, $date] = fourcmsCommentsEditValues($post, $rows[0]);
            if ($errors !== []) {
                return ['form', $row, $revision, $errors];
            }
            $row['comment_date'] = $date;
            return [fourcmsCommentsSave($rows[0], $row)];
        }
        return [fourcmsCommentsDelete($rows, $updateUsers)];
    } catch (RuntimeException) {
        return ['failed'];
    } finally {
        fourcmsCommentsQuery('UNLOCK TABLES');
    }
}

function fourcmsCommentsDispatch(string $action, array $input, array $query): never
{
    global $csrf_protection_name, $site_sess;
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    $listContext = fourcmsCommentsListContext($query['results'] ?? null);
    $write = in_array($action, ['updatecomment', 'deletecomment'], true);
    if ($write && $method !== 'POST') {
        header('Allow: POST');
        fourcmsCommentsFail('method', 405, $listContext);
    }
    if ($write && (!is_string($input[$csrf_protection_name] ?? null) || csrf_check() === false)) {
        fourcmsCommentsFail('csrf', 403, $listContext);
    }
    try {
        if (in_array($action, ['', 'modifycomments', 'findcomments'], true)) {
            $isSearch = $action === 'findcomments';
            $criteria = $listContext !== null
                ? $site_sess->get_session_var('fourcms_comment_lists')[$listContext]
                : ($method === 'POST' ? $input : $query);
            // Attribute results only to the same return route and search context as the write.
            $returnAction = $listContext === null ? 'modifycomments' : 'findcomments';
            $receipt = $method === 'GET' && $action === $returnAction && ($query['results'] ?? null) === $listContext
                ? ($query['receipt'] ?? null) : null;
            fourcmsCommentsList($isSearch ? $criteria : [], $isSearch, $listContext, $receipt);
        }
        $ids = [];
        $single = ($method === 'POST' ? $input : $query)['comment_id'] ?? null;
        if ($single !== null && $action !== 'deletecomment') {
            $rawIds = [$single];
        } else {
            $rawIds = $method === 'POST' && in_array($action, ['removecomment', 'deletecomment'], true)
                ? $input['deletecomments'] ?? [] : [];
        }
        if (!is_array($rawIds) || count($rawIds) > 100) {
            fourcmsCommentsFail('selection', 422, $listContext);
        }
        foreach ($rawIds as $value) {
            $id = fourcmsCommentsId($value);
            if ($id === null) {
                fourcmsCommentsFail('selection', 422, $listContext);
            }
            $ids[$id] = $id;
        }
        $ids = array_values($ids);
        if ($ids === [] || (!in_array($action, ['removecomment', 'deletecomment'], true) && count($ids) !== 1)) {
            fourcmsCommentsFail($action === 'removecomment' ? 'selection' : 'missing', $action === 'removecomment' ? 422 : 404, $listContext);
        }
        if ($write) {
            $result = fourcmsCommentsMutate($action, $ids, $input);
            $code = array_shift($result);
            if ($code === 'form') {
                http_response_code(422);
                [$row, $revision, $errors] = $result;
                $row['comment_date'] = $row['displayed_date'];
                fourcmsCommentsRenderEdit($row, $revision, $errors, $listContext);
            }
            if (!in_array($code, ['updated', 'deleted'], true)) {
                fourcmsCommentsFail($code, $code === 'stale' ? 409 : 500, $listContext);
            }
            $receipt = bin2hex(random_bytes(16));
            $notices = (array) $site_sess->get_session_var('fourcms_comment_result');
            $notices[$receipt] = ['context' => $listContext, 'code' => $code];
            $site_sess->set_session_var('fourcms_comment_result', array_slice($notices, -12, null, true));
            redirect(fourcmsCommentsRoute('modifycomments', $listContext) . '&receipt=' . $receipt . '#comment-moderation-response');
        }
        $rows = fourcmsCommentsRows($ids);
        if (count($rows) !== count($ids)) {
            fourcmsCommentsFail('missing', 404, $listContext);
        }
        if ($action === 'removecomment') {
            fourcmsCommentsRenderDelete($rows, fourcmsCommentsRevision($rows, 'deletecomment'), $listContext);
        }
        if ($action === 'editcomment') {
            $revision = fourcmsCommentsRevision($rows, 'updatecomment');
            $rows[0]['comment_date'] = (string) $rows[0]['displayed_date'];
            fourcmsCommentsRenderEdit($rows[0], $revision, listContext: $listContext);
        }
    } catch (RuntimeException) {
        fourcmsCommentsFail('failed', 503, $listContext);
    }
    fourcmsCommentsFail('missing', 404, $listContext);
}
