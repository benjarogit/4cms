<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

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
    show_admin_header('<link rel="stylesheet" href="' . ROOT_PATH . 'admin/fourcms-admin-comments.css">');
}

function fourcmsCommentsToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

function fourcmsCommentsFail(string $key, int $status): never
{
    global $lang;
    http_response_code($status);
    fourcmsCommentsHeader();
    echo '<p class="alert alert-danger" role="alert">', fourcmsAdminEscape(fourcmsCommentsCopy()[$key]),
        '</p><a class="btn btn-outline-secondary" href="', fourcmsCommentsHref('comments.php?action=modifycomments'),
        '">', fourcmsAdminEscape($lang['back_overview']), '</a>';
    show_admin_footer();
    exit;
}

function fourcmsCommentsQuery(string $sql, array $parameters = []): mysqli_result|true
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $parameters);
    if ($result === false) {
        throw new RuntimeException('Comment query failed.');
    }
    return $result;
}

function fourcmsCommentsId(mixed $value): ?int
{
    if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $value) || (int) $value > 4294967295) {
        return null;
    }
    return (int) $value;
}

function fourcmsCommentsDate(string $value): ?int
{
    $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
    if (!$date || $date->format($format) !== $value) {
        return null;
    }
    $timestamp = fourcmsCommentsQuery('SELECT UNIX_TIMESTAMP(?)', [$value])->fetch_row()[0];
    return $timestamp === null || (int) $timestamp > 4294967295 ? null : (int) $timestamp;
}

function fourcmsCommentsList(array $input): never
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
    foreach (['dateafter' => '>', 'datebefore' => '<'] as $name => $operator) {
        $value = $input[$name] ?? '';
        $filters[$name] = is_string($value) ? trim($value) : '';
        if (!is_string($value) || strlen($value) > 19 || str_contains($value, "\0")) {
            $errors[$name] = $copy['date'];
            $filters[$name] = '';
        } elseif ($filters[$name] !== '') {
            $timestamp = fourcmsCommentsDate($filters[$name]);
            if ($timestamp === null) {
                $errors[$name] = $copy['date'];
            } else {
                $where[] = 'c.comment_date ' . $operator . ' ?';
                $parameters[] = $timestamp;
            }
        }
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
        . 'LEFT(c.comment_text, 241) AS comment_text,c.comment_date,i.image_name' . $from . $condition
        . ' ORDER BY ' . $filters['orderby'] . ' ' . $filters['direction'] . ', c.comment_id DESC LIMIT ? OFFSET ?',
        [...$parameters, $limit, ($page - 1) * $limit])->fetch_all(MYSQLI_ASSOC);
    fourcmsCommentsRenderList($filters, $orderBy, $rows, $total, $page);
}

function fourcmsCommentsRows(array $ids): array
{
    $markers = implode(',', array_fill(0, count($ids), '?'));
    return fourcmsCommentsQuery('SELECT *,FROM_UNIXTIME(comment_date) AS displayed_date FROM ' . COMMENTS_TABLE
        . ' WHERE comment_id IN (' . $markers . ') ORDER BY comment_id', $ids)->fetch_all(MYSQLI_ASSOC);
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
    $row['displayed_date'] = is_string($date) && strlen($date) <= 19 && !str_contains($date, "\0") ? trim($date) : '';
    $timestamp = $row['displayed_date'] === '' ? time() : fourcmsCommentsDate($row['displayed_date']);
    if (!is_string($date) || strlen($date) > 19 || str_contains($date, "\0") || $timestamp === null) {
        $errors['comment_date'] = $copy['date'];
    }
    return [$row, $errors, $timestamp];
}

function fourcmsCommentsCounters(array $comments, bool $updateUsers): array
{
    global $user_table_fields;
    $sources = [[IMAGES_TABLE, 'image_id', 'image_comments', 'image_id']];
    if ($updateUsers) {
        $sources[] = [USERS_TABLE, $user_table_fields['user_id'], $user_table_fields['user_comments'], 'user_id'];
    }
    $counters = [];
    foreach ($sources as [$table, $key, $field, $source]) {
        $key = '`' . str_replace('`', '``', $key) . '`';
        $field = '`' . str_replace('`', '``', $field) . '`';
        foreach (array_unique(array_column($comments, $source)) as $id) {
            $id = (int) $id;
            if ($source === 'user_id' && ($id === (int) GUEST || $id === 0)) {
                continue;
            }
            $row = fourcmsCommentsQuery('SELECT ' . $field . ' FROM ' . $table . ' WHERE ' . $key . '=?', [$id])->fetch_row();
            if ($row !== null) {
                $counters[] = [$table, $key, $field, $source, $id, (int) $row[0]];
            }
        }
    }
    return $counters;
}

function fourcmsCommentsSetCounter(array $counter, int $count): void
{
    [$table, $key, $field, , $id] = $counter;
    fourcmsCommentsQuery('UPDATE ' . $table . ' SET ' . $field . '=? WHERE ' . $key . '=?', [$count, $id]);
    $row = fourcmsCommentsQuery('SELECT ' . $field . ' FROM ' . $table . ' WHERE ' . $key . '=?', [$id])->fetch_row();
    if ($row === null || (int) $row[0] !== $count) {
        throw new RuntimeException('Comment count verification failed.');
    }
}

function fourcmsCommentsRestore(array $rows, array $counters): bool
{
    $verified = true;
    foreach ($rows as $row) {
        try {
            $id = (int) $row['comment_id'];
            if (fourcmsCommentsRows([$id]) === []) {
                $data = $row;
                unset($data['displayed_date']);
                $fields = array_map(static fn (string $field): string => '`' . str_replace('`', '``', $field) . '`', array_keys($data));
                $parameters = implode(',', array_fill(0, count($data), '?'));
                fourcmsCommentsQuery('INSERT INTO ' . COMMENTS_TABLE . ' (' . implode(',', $fields) . ') VALUES ('
                    . $parameters . ')', array_values($data));
            }
            $verified = (fourcmsCommentsRows([$id]) === [$row]) && $verified;
        } catch (RuntimeException) {
            $verified = false;
        }
    }
    foreach ($counters as $counter) {
        [$table, $key, $field, , $id, $previous] = $counter;
        try {
            $row = fourcmsCommentsQuery('SELECT ' . $field . ' FROM ' . $table . ' WHERE ' . $key . '=?', [$id])->fetch_row();
            if ($row === null || (int) $row[0] !== $previous) {
                fourcmsCommentsSetCounter($counter, $previous);
            }
        } catch (RuntimeException) {
            $verified = false;
        }
    }
    return $verified;
}

function fourcmsCommentsDelete(array $rows, bool $updateUsers): string
{
    global $site_db;
    $counters = fourcmsCommentsCounters($rows, $updateUsers);
    try {
        foreach ($rows as $row) {
            fourcmsCommentsQuery('DELETE FROM ' . COMMENTS_TABLE . ' WHERE comment_id=?', [(int) $row['comment_id']]);
            if ($site_db->connection->affected_rows !== 1) {
                throw new RuntimeException('Comment removal verification failed.');
            }
        }
        foreach ($counters as $counter) {
            [, , , $source, $id] = $counter;
            $count = fourcmsCommentsQuery('SELECT COUNT(*) FROM ' . COMMENTS_TABLE . ' WHERE ' . $source . '=?', [$id])->fetch_row()[0];
            fourcmsCommentsSetCounter($counter, (int) $count);
        }
    } catch (RuntimeException) {
        return fourcmsCommentsRestore($rows, $counters) ? 'restored' : 'partial';
    }
    return 'deleted';
}

function fourcmsCommentsWrite(array $row): void
{
    fourcmsCommentsQuery('UPDATE ' . COMMENTS_TABLE . ' SET user_name=?,comment_headline=?,comment_text=?,'
        . 'comment_ip=?,comment_date=? WHERE comment_id=?', [$row['user_name'], $row['comment_headline'],
            $row['comment_text'], $row['comment_ip'], (int) $row['comment_date'], (int) $row['comment_id']]);
}

function fourcmsCommentsSave(array $original, array $new): string
{
    $ids = [(int) $original['comment_id']];
    try {
        fourcmsCommentsWrite($new);
        $actual = fourcmsCommentsRows($ids)[0] ?? null;
        if ($actual !== null && (int) $actual['comment_date'] === (int) $new['comment_date']
            && $actual['user_name'] === $new['user_name'] && $actual['comment_headline'] === $new['comment_headline']
            && $actual['comment_text'] === $new['comment_text'] && $actual['comment_ip'] === $new['comment_ip']) {
            return 'updated';
        }
    } catch (RuntimeException) {
        // A failed statement still requires checking the current MyISAM row.
    }
    try {
        if (fourcmsCommentsRows($ids) !== [$original]) {
            fourcmsCommentsWrite($original);
        }
        return fourcmsCommentsRows($ids) === [$original] ? 'edit_restored' : 'failed';
    } catch (RuntimeException) {
        return 'failed';
    }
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
    $write = in_array($action, ['updatecomment', 'deletecomment'], true);
    if ($write && $method !== 'POST') {
        header('Allow: POST');
        fourcmsCommentsFail('method', 405);
    }
    if ($write && (!is_string($input[$csrf_protection_name] ?? null) || csrf_check() === false)) {
        fourcmsCommentsFail('csrf', 403);
    }
    try {
        if (in_array($action, ['', 'modifycomments', 'findcomments'], true)) {
            fourcmsCommentsList($action === 'findcomments' ? ($method === 'POST' ? $input : $query) : []);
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
            fourcmsCommentsFail('selection', 422);
        }
        foreach ($rawIds as $value) {
            $id = fourcmsCommentsId($value);
            if ($id === null) {
                fourcmsCommentsFail('selection', 422);
            }
            $ids[$id] = $id;
        }
        $ids = array_values($ids);
        if ($ids === [] || (!in_array($action, ['removecomment', 'deletecomment'], true) && count($ids) !== 1)) {
            fourcmsCommentsFail($action === 'removecomment' ? 'selection' : 'missing', $action === 'removecomment' ? 422 : 404);
        }
        if ($write) {
            $result = fourcmsCommentsMutate($action, $ids, $input);
            $code = array_shift($result);
            if ($code === 'form') {
                http_response_code(422);
                [$row, $revision, $errors] = $result;
                $row['comment_date'] = $row['displayed_date'];
                fourcmsCommentsRenderEdit($row, $revision, $errors);
            }
            if (!in_array($code, ['updated', 'deleted'], true)) {
                fourcmsCommentsFail($code, $code === 'stale' ? 409 : 500);
            }
            $site_sess->set_session_var('fourcms_comment_result', $code);
            redirect('comments.php?action=modifycomments');
        }
        $rows = fourcmsCommentsRows($ids);
        if (count($rows) !== count($ids)) {
            fourcmsCommentsFail('missing', 404);
        }
        if ($action === 'removecomment') {
            fourcmsCommentsRenderDelete($rows, fourcmsCommentsRevision($rows, 'deletecomment'));
        }
        if ($action === 'editcomment') {
            $revision = fourcmsCommentsRevision($rows, 'updatecomment');
            $rows[0]['comment_date'] = (string) $rows[0]['displayed_date'];
            fourcmsCommentsRenderEdit($rows[0], $revision);
        }
    } catch (RuntimeException) {
        fourcmsCommentsFail('failed', 503);
    }
    fourcmsCommentsFail('missing', 404);
}
