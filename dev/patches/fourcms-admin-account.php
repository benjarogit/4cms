<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-date-range.php';

function fourcmsAccountCopy(string $key): string
{
    global $config;
    $translations = [
        'deutsch' => [
            'unavailable' => 'Das Kontoformular ist derzeit nicht verfügbar.', 'missing' => 'Dieses Konto ist nicht mehr verfügbar.',
            'stale' => 'Das Konto wurde inzwischen geändert. Prüfe die aktuellen Werte und sende das Formular erneut.',
            'role' => 'Mindestens ein Administratorkonto muss erhalten bleiben.', 'group' => 'Die persönliche Gruppe konnte dem Konto nicht eindeutig zugeordnet werden.',
            'failed' => 'Speichern fehlgeschlagen. Die bisherigen Werte wurden überprüft.',
            'partial' => 'Mindestens ein Ergebnis konnte nicht vollständig geprüft werden. Prüfe Konten und Gruppen vor einem erneuten Versuch.',
            'mail' => 'Das Konto wurde gespeichert. Die Aktivierungsnachricht konnte nicht versendet werden.',
            'created' => '%d von %d Konten wurden angelegt.',
        ],
        'spanish' => [
            'unavailable' => 'El formulario de cuenta no está disponible en este momento.', 'missing' => 'Esta cuenta ya no está disponible.',
            'stale' => 'La cuenta ha cambiado. Revisa los valores actuales antes de volver a guardar.',
            'role' => 'Debe quedar al menos una cuenta de administrador.', 'group' => 'No se pudo identificar de forma inequívoca el grupo personal de la cuenta.',
            'failed' => 'No se pudo guardar. Se han verificado los valores anteriores.',
            'partial' => 'No se pudo verificar al menos un resultado. Revisa las cuentas y los grupos antes de volver a intentarlo.',
            'mail' => 'Se guardó la cuenta. No se pudo enviar el mensaje de activación.',
            'created' => 'Se crearon %d de %d cuentas.',
        ],
        'english' => [
            'unavailable' => 'The account form is currently unavailable.', 'missing' => 'This account is no longer available.',
            'stale' => 'This account has changed. Review the current values before submitting again.',
            'role' => 'At least one administrator account must remain.', 'group' => 'The personal group could not be matched to this account unambiguously.',
            'failed' => 'The save failed. The previous values were verified.',
            'partial' => 'At least one result could not be verified. Check the accounts and groups before retrying.',
            'mail' => 'The account was saved. The activation message could not be sent.',
            'created' => 'Created %d of %d accounts.',
        ],
    ];
    return ($translations[$config['language_dir'] ?? ''] ?? $translations['english'])[$key];
}

function fourcmsAccountSql(string $sql, array $parameters = []): mysqli_result|true
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $parameters);
    if ($result === false) {
        throw new RuntimeException('Account query failed.');
    }
    return $result;
}

function fourcmsAccountIdentifier(string $column): string
{
    return '`' . str_replace('`', '``', $column) . '`';
}

function fourcmsAccountFields(): array
{
    global $user_table_fields, $additional_user_fields;
    $schema = array_column(fourcmsAccountSql('SHOW FULL COLUMNS FROM ' . USERS_TABLE)->fetch_all(MYSQLI_ASSOC), null, 'Field');
    $keys = ['user_id', 'user_name', 'user_email', 'user_level', 'user_password', 'user_homepage', 'user_icq', 'user_showemail',
        'user_allowemails', 'user_invisible', 'user_joindate', 'user_lastaction', 'user_lastvisit', 'user_activationkey', 'user_comments'];
    $columns = $collations = $extra = [];
    foreach ($keys as $key) {
        $field = $user_table_fields[$key] ?? '';
        if (!isset($schema[$field])) {
            throw new RuntimeException('A required account column is unavailable.');
        }
        $columns[$key] = fourcmsAccountIdentifier($field);
    }
    foreach (['user_name', 'user_email'] as $key) {
        $collation = $schema[$user_table_fields[$key]]['Collation'] ?? '';
        if (!preg_match('/\A([a-z0-9]+)_[a-z0-9_]+\z/i', $collation, $matches)) {
            throw new RuntimeException('The account collation is unavailable.');
        }
        $collations[$key] = [$matches[1], $collation];
    }
    foreach ($additional_user_fields ?? [] as $key => $meta) {
        if (!is_string($key) || !preg_match('/\A[a-zA-Z][a-zA-Z0-9_]*\z/', $key) || !isset($schema[$key])
            || isset($columns[$key]) || in_array($key, $user_table_fields, true)
            || in_array($key, ['action', 'activation', 'edit_revision', 'seen_lastaction', 'num_newusers', '__csrf'], true)) {
            continue;
        }
        $extra[$key] = ['label' => trim(strip_tags((string) $meta[0])), 'type' => (string) $meta[1], 'required' => (int) $meta[2] === 1];
        $columns[$key] = fourcmsAccountIdentifier($key);
    }
    return [$columns, $collations, $extra];
}

function fourcmsAccountRecord(array $columns, int $id): ?array
{
    $projection = [];
    foreach ($columns as $key => $column) {
        $projection[] = $column . ' AS ' . fourcmsAccountIdentifier($key);
    }
    return fourcmsAccountSql('SELECT ' . implode(', ', $projection) . ' FROM ' . USERS_TABLE
        . ' WHERE ' . $columns['user_id'] . ' = ?', [$id])->fetch_assoc();
}

function fourcmsAccountRevision(array $record): string
{
    global $site_sess;
    $secret = $site_sess->get_session_var('fourcms_account_revision');
    if ($secret === '') {
        $secret = bin2hex(random_bytes(32));
        $site_sess->set_session_var('fourcms_account_revision', $secret);
    }
    unset($record['user_lastaction'], $record['user_lastvisit'], $record['user_comments']);
    return hash_hmac('sha256', serialize($record), $secret);
}

function fourcmsAccountDisplay(array $row): array
{
    foreach (['user_joindate', 'user_lastaction'] as $key) {
        if (isset($row[$key])) {
            $row[$key] = (int) $row[$key] > 0 ? date('Y-m-d H:i:s', (int) $row[$key]) : '';
        }
    }
    return array_map(static fn ($value): string => (string) $value, array_replace($row, ['user_password' => '']));
}

function fourcmsAccountTimestamp(string $value): ?int
{
    $format = match (strlen($value)) {
        10 => 'Y-m-d',
        16 => 'Y-m-d H:i',
        default => 'Y-m-d H:i:s',
    };
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    if (!$date || $date->format($format) !== $value) {
        return null;
    }
    $timestamp = $date->getTimestamp();
    $wallTime = $timestamp + $date->getOffset();
    $previousOffset = null;
    foreach ($date->getTimezone()->getTransitions($timestamp - 172800, $timestamp + 172800) ?: [] as $transition) {
        $offset = $transition['offset'];
        if ($previousOffset !== null && $offset < $previousOffset
            && $wallTime >= $transition['ts'] + $offset && $wallTime < $transition['ts'] + $previousOffset) {
            return null;
        }
        $previousOffset = $offset;
    }
    return $timestamp >= 0 && $timestamp <= 4294967295 ? $timestamp : null;
}

function fourcmsAccountDefaults(array $extra): array
{
    $defaults = ['user_name' => '', 'user_email' => '', 'user_password' => '', 'user_level' => (string) USER,
        'user_homepage' => '', 'user_icq' => '', 'user_showemail' => '0', 'user_allowemails' => '1', 'user_invisible' => '0'];
    foreach ($extra as $key => $meta) {
        $defaults[$key] = $meta['type'] === 'radio' ? '1' : '';
    }
    return $defaults;
}

function fourcmsAccountInput(array $post, string $suffix, array $extra, ?array $before, array &$errors): array
{
    global $lang;
    $old = $before === null ? fourcmsAccountDefaults($extra) : fourcmsAccountDisplay($before);
    $values = [];
    $keys = array_keys(fourcmsAccountDefaults($extra));
    if ($before !== null) {
        array_push($keys, 'user_joindate', 'user_lastaction');
    }
    foreach ($keys as $key) {
        $name = $key . $suffix;
        $raw = $post[$name] ?? $old[$key];
        if (!is_string($raw) || strlen($raw) > ($key === 'user_password' ? 1024 : 65535)
            || str_contains($raw, "\0") || preg_match('//u', $raw) !== 1) {
            $errors[$name] = $lang['lostfield_error'];
            $values[$key] = $key === 'user_password' ? '' : $old[$key];
            continue;
        }
        $value = trim($raw);
        $values[$key] = $value;
        $valid = match ($key) {
            'user_name' => $value !== '' && ($value === $old[$key] || preg_match('/\A[^\x00-\x1f\x7f]{1,100}\z/u', $value) === 1),
            'user_email' => $value !== '' && strlen($value) <= 255 && !preg_match('/[\r\n]/', $value) && check_email($value),
            'user_password' => $before !== null || $value !== '',
            'user_level' => in_array($value, [(string) ADMIN, (string) USER, (string) USER_AWAITING], true),
            'user_icq' => $value === '' || $value === $old[$key] || preg_match('/\A[0-9]{1,20}\z/', $value) === 1,
            'user_homepage' => preg_match('/\A[^\x00-\x1f\x7f]{0,255}\z/u', $value) === 1,
            'user_showemail', 'user_allowemails', 'user_invisible' => in_array($value, ['0', '1'], true),
            default => (!($extra[$key]['required'] ?? false) || $value !== '')
                && (($extra[$key]['type'] ?? '') !== 'radio' || in_array($value, ['0', '1'], true)),
        };
        if (!$valid) {
            $errors[$name] = $lang['lostfield_error'];
        }
    }
    return $values;
}

function fourcmsAccountFieldsMatch(array $record, array $expected): bool
{
    foreach ($expected as $key => $value) {
        if (!array_key_exists($key, $record) || (string) $record[$key] !== (string) $value) {
            return false;
        }
    }
    return true;
}

function fourcmsAccountWrite(array $columns, array $values, ?int $id = null): void
{
    $fields = array_map(static fn ($name) => $columns[$name], array_keys($values));
    if ($id === null) {
        $names = implode(', ', $fields);
        $bind = implode(', ', array_fill(0, count($fields), '?'));
        fourcmsAccountSql('INSERT INTO ' . USERS_TABLE . " ($names) VALUES ($bind)", array_values($values));
        return;
    }
    $assignments = implode(', ', array_map(static fn ($field) => "$field = ?", $fields));
    fourcmsAccountSql('UPDATE ' . USERS_TABLE . " SET $assignments WHERE " . $columns['user_id'] . ' = ?', [...array_values($values), $id]);
}

function fourcmsAccountDuplicates(array $rows, array $columns, array $collations, ?array $current, array &$errors): void
{
    global $lang;
    $id = $current['user_id'] ?? null;
    foreach ($rows as $index => $row) {
        $suffix = $id === null ? '_' . ($index + 1) : '';
        foreach (['user_name', 'user_email'] as $key) {
            if ($current !== null && $row[$key] === $current[$key]) {
                continue;
            }
            $field = $columns[$key];
            $query = 'SELECT 1 FROM ' . USERS_TABLE . " WHERE $field = ?";
            $parameters = [$row[$key]];
            if ($id !== null) {
                $query .= ' AND ' . $columns['user_id'] . ' <> ?';
                $parameters[] = $id;
            }
            $exists = fourcmsAccountSql($query . ' LIMIT 1', $parameters)->fetch_row() !== null;
            [$charset, $collation] = $collations[$key];
            for ($prior = 0; !$exists && $prior < $index; $prior++) {
                $cast = "CAST(? AS CHAR CHARACTER SET $charset) COLLATE $collation";
                $exists = (bool) fourcmsAccountSql("SELECT $cast = $cast", [$row[$key], $rows[$prior][$key]])->fetch_column();
            }
            if ($exists) {
                $errors[$key . $suffix] = $lang[$key . '_exists'];
            }
        }
    }
}

function fourcmsAccountCreate(array $columns, array $values): string
{
    global $site_db;
    $now = time();
    $values += ['user_joindate' => $now, 'user_lastaction' => $now, 'user_lastvisit' => $now,
        'user_activationkey' => bin2hex(random_bytes(16)), 'user_comments' => 0];
    $name = $values['user_name'];
    $groupQuery = 'SELECT group_id FROM ' . GROUPS_TABLE . ' WHERE group_type = ? AND group_name = ?';
    try {
        if (fourcmsAccountSql($groupQuery, [GROUPTYPE_SINGLE, $name])->fetch_row() !== null) {
            return 'group';
        }
    } catch (RuntimeException) {
        return 'unavailable';
    }
    $lookup = 'SELECT ' . $columns['user_id'] . ' FROM ' . USERS_TABLE . ' WHERE ' . $columns['user_activationkey'] . ' = ?';
    $userId = $groupId = 0;
    $groupAttempted = false;
    $membershipAttempted = false;
    try {
        fourcmsAccountWrite($columns, $values);
        $userId = (int) $site_db->connection->insert_id;
        if ($userId < 1 || !fourcmsAccountFieldsMatch(fourcmsAccountRecord($columns, $userId) ?? [], $values)) {
            throw new RuntimeException('Account creation could not be verified.');
        }
        if (fourcmsAccountSql('SELECT 1 FROM ' . GROUP_MATCH_TABLE . ' WHERE user_id = ? LIMIT 1', [$userId])->fetch_row() !== null) {
            throw new RuntimeException('The new account ID already has group memberships.');
        }
        $groupAttempted = true;
        fourcmsAccountSql('INSERT INTO ' . GROUPS_TABLE . ' (group_name, group_type) VALUES (?, ?)', [$name, GROUPTYPE_SINGLE]);
        $groupId = (int) $site_db->connection->insert_id;
        if ($groupId < 1 || (int) fourcmsAccountSql($groupQuery, [GROUPTYPE_SINGLE, $name])->fetch_column() !== $groupId) {
            throw new RuntimeException('Personal group creation could not be verified.');
        }
        foreach ([GROUP_MATCH_TABLE, GROUP_ACCESS_TABLE] as $table) {
            if (fourcmsAccountSql("SELECT 1 FROM $table WHERE group_id = ? LIMIT 1", [$groupId])->fetch_row() !== null) {
                throw new RuntimeException('The new personal group ID already has dependent rows.');
            }
        }
        $membershipAttempted = true;
        fourcmsAccountSql('INSERT INTO ' . GROUP_MATCH_TABLE . ' (group_id, user_id, groupmatch_startdate, groupmatch_enddate) VALUES (?, ?, 0, 0)',
            [$groupId, $userId]);
        if ((int) fourcmsAccountSql('SELECT COUNT(*) FROM ' . GROUP_MATCH_TABLE
            . ' WHERE group_id = ? AND user_id = ? AND groupmatch_startdate = 0 AND groupmatch_enddate = 0', [$groupId, $userId])->fetch_column() !== 1) {
            throw new RuntimeException('Personal group membership could not be verified.');
        }
        return 'saved';
    } catch (RuntimeException) {
        try {
            // Some nontransactional tables can retain a row after a failed statement.
            $userId = $userId ?: (int) fourcmsAccountSql($lookup, [$values['user_activationkey']])->fetch_column();
            if ($groupAttempted && !$groupId) {
                $groupId = (int) fourcmsAccountSql($groupQuery, [GROUPTYPE_SINGLE, $name])->fetch_column();
            }
            if ($groupId > 0) {
                if ($membershipAttempted) {
                    fourcmsAccountSql('DELETE FROM ' . GROUP_MATCH_TABLE . ' WHERE group_id = ? AND user_id = ?', [$groupId, $userId]);
                }
                fourcmsAccountSql('DELETE FROM ' . GROUPS_TABLE . ' WHERE group_id = ?', [$groupId]);
            }
            if ($userId > 0) {
                fourcmsAccountSql('DELETE FROM ' . USERS_TABLE . ' WHERE ' . $columns['user_id'] . ' = ?', [$userId]);
            }
            return (($userId > 0 && fourcmsAccountRecord($columns, $userId) !== null)
                || ($groupId > 0 && (fourcmsAccountSql('SELECT 1 FROM ' . GROUPS_TABLE . ' WHERE group_id = ?', [$groupId])->fetch_row() !== null
                    || ($membershipAttempted && fourcmsAccountSql('SELECT 1 FROM ' . GROUP_MATCH_TABLE
                        . ' WHERE group_id = ? AND user_id = ? LIMIT 1', [$groupId, $userId])->fetch_row() !== null))))
                ? 'partial' : 'failed';
        } catch (RuntimeException) {
            return 'partial';
        }
    }
}

function fourcmsAccountUpdate(array $columns, array $current, array $changes): string
{
    $id = (int) $current['user_id'];
    if ((int) $current['user_level'] === ADMIN && (int) ($changes['user_level'] ?? ADMIN) !== ADMIN
        && (int) fourcmsAccountSql('SELECT COUNT(*) FROM ' . USERS_TABLE . ' WHERE ' . $columns['user_level'] . ' = ?', [ADMIN])->fetch_column() < 2) {
        return 'role';
    }
    $groupId = 0;
    if (isset($changes['user_name'])) {
        $groups = fourcmsAccountSql('SELECT DISTINCT ' . GROUPS_TABLE . '.group_id FROM ' . GROUPS_TABLE
            . ' JOIN ' . GROUP_MATCH_TABLE . ' ON ' . GROUP_MATCH_TABLE . '.group_id = ' . GROUPS_TABLE . '.group_id'
            . ' WHERE ' . GROUP_MATCH_TABLE . '.user_id = ? AND ' . GROUPS_TABLE . '.group_type = ?',
            [$id, GROUPTYPE_SINGLE])->fetch_all(MYSQLI_NUM);
        if (count($groups) > 1) {
            return 'group';
        }
        $groupId = (int) ($groups[0][0] ?? 0);
        if (fourcmsAccountSql('SELECT 1 FROM ' . GROUPS_TABLE . ' WHERE group_name = ? AND group_type = ? AND group_id <> ? LIMIT 1',
            [$changes['user_name'], GROUPTYPE_SINGLE, $groupId])->fetch_row() !== null
            || ($groupId > 0 && fourcmsAccountSql('SELECT 1 FROM ' . GROUP_MATCH_TABLE . ' WHERE group_id = ? AND user_id <> ? LIMIT 1',
                [$groupId, $id])->fetch_row() !== null)) {
            return 'group';
        }
    }
    if ($changes === []) {
        return 'saved';
    }
    $prior = array_intersect_key($current, $changes);
    $groupBefore = $groupId > 0 ? (string) fourcmsAccountSql('SELECT group_name FROM ' . GROUPS_TABLE . ' WHERE group_id = ?', [$groupId])->fetch_column() : '';
    try {
        if ($groupId > 0) {
            fourcmsAccountSql('UPDATE ' . GROUPS_TABLE . ' SET group_name = ? WHERE group_id = ?', [$changes['user_name'], $groupId]);
        }
        fourcmsAccountWrite($columns, $changes, $id);
        if (!fourcmsAccountFieldsMatch(fourcmsAccountRecord($columns, $id) ?? [], $changes)
            || ($groupId > 0 && fourcmsAccountSql('SELECT group_name FROM ' . GROUPS_TABLE . ' WHERE group_id = ?', [$groupId])->fetch_column() !== $changes['user_name'])) {
            throw new RuntimeException('Account update could not be verified.');
        }
        return 'saved';
    } catch (RuntimeException) {
        try {
            if (!fourcmsAccountFieldsMatch(fourcmsAccountRecord($columns, $id) ?? [], $prior)) {
                fourcmsAccountWrite($columns, $prior, $id);
            }
            if ($groupId > 0 && fourcmsAccountSql('SELECT group_name FROM ' . GROUPS_TABLE . ' WHERE group_id = ?', [$groupId])->fetch_column() !== $groupBefore) {
                fourcmsAccountSql('UPDATE ' . GROUPS_TABLE . ' SET group_name = ? WHERE group_id = ?', [$groupBefore, $groupId]);
            }
            return fourcmsAccountFieldsMatch(fourcmsAccountRecord($columns, $id) ?? [], $prior)
                && ($groupId === 0 || fourcmsAccountSql('SELECT group_name FROM ' . GROUPS_TABLE . ' WHERE group_id = ?', [$groupId])->fetch_column() === $groupBefore)
                ? 'failed' : 'partial';
        } catch (RuntimeException) {
            return 'partial';
        }
    }
}

function fourcmsAccountMail(array $saved): bool
{
    global $lang, $config;
    try {
        require_once ROOT_PATH . 'includes/email.php';
        require_once ROOT_PATH . 'includes/fourcms-gallery-mail.php';
        $mail = new Email();
        $mail->no_error = 1;
        $template = $mail->get_template('activation_success', $config['language_dir']);
        if ($template === '') {
            return false;
        }
        $mail->set_to($saved['user_email']);
        $mail->set_subject($lang['activation_success_emailsubject']);
        $mail->set_simple_body(strtr($template, ['{user_name}' => $saved['user_name'], '{site_name}' => $config['site_name']]));
        return fourcmsGallerySendMail($mail, 'account activation');
    } catch (Throwable) {
        return false;
    }
}

function fourcmsAccountPage(array $origin, bool $create, array $rows, array $extra, array $errors = [], array $notice = [], ?array $current = null,
    bool $notify = false, int $status = 200, ?string $seen = null, int $accountId = 0): never
{
    global $action, $config;
    $action = $create ? 'addusers' : 'edituser';
    $pending = $current !== null && (int) $current['user_level'] === USER_AWAITING && (int) $config['account_activation'] === 2;
    foreach ($rows as &$row) {
        $row['user_password'] = '';
    }
    unset($row);
    http_response_code($status);
    show_admin_header();
    fourcmsAccountView($create, $rows, $extra, $errors, $notice, (int) ($current['user_id'] ?? $accountId), $pending, $notify,
        $current === null ? '' : fourcmsAccountRevision($current),
        $seen ?? ($current === null ? '' : fourcmsAccountDisplay($current)['user_lastaction']), $origin);
    show_admin_footer();
    exit;
}

function fourcmsAccountNotice(string $key): array
{
    return ['type' => $key === 'mail' || $key === 'partial' ? 'warning' : 'danger', 'text' => fourcmsAccountCopy($key)];
}

function fourcmsAccountDispatch(string $action, array $post, array $query): never
{
    global $csrf_protection_enable, $csrf_protection_backend, $lang, $config;
    $create = $action === 'addusers' || $action === 'saveusers';
    $save = $action === 'saveusers' || $action === 'updateuser';
    $origin = $create ? [] : fourcmsUsersDirectoryOrigin($post + $query);
    if ($save && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
    if ($save && (!$csrf_protection_enable || !$csrf_protection_backend)) {
        csrf_check();
    }
    if (defined('USER_INTEGRATION') && strtolower((string) USER_INTEGRATION) !== 'none') {
        fourcmsAccountPage($origin, $create, [], [], notice: fourcmsAccountNotice('unavailable'), status: 403);
    }
    $input = $save ? $post + $query : $query + $post;
    $idValue = $input['user_id'] ?? '';
    $id = is_string($idValue) && preg_match('/\A[1-9][0-9]{0,9}\z/', $idValue) && (int) $idValue <= 2147483647 ? (int) $idValue : 0;
    $batch = $input['num_newusers'] ?? '1';
    $validBatch = is_string($batch) && preg_match('/\A(?:[1-9]|10)\z/', $batch);
    $count = $create && $validBatch ? (int) $batch : 1;
    try {
        [$columns, $collations, $extra] = fourcmsAccountFields();
        $current = !$create && $id > 0 ? fourcmsAccountRecord($columns, $id) : null;
        if (!$create && $current === null) {
            fourcmsAccountPage($origin, false, [], [], notice: fourcmsAccountNotice('missing'), status: 404, accountId: $id);
        }
        $notify = ($input['activation'] ?? ($save ? '0' : '1')) === '1';
        if (!$save) {
            $rows = $create ? array_fill(0, $count, fourcmsAccountDefaults($extra)) : [fourcmsAccountDisplay($current)];
            fourcmsAccountPage($origin, $create, $rows, $extra, current: $current, notify: $notify);
        }
        $revision = $post['edit_revision'] ?? '';
        if ($current !== null && (!is_string($revision) || !hash_equals(fourcmsAccountRevision($current), $revision))) {
            fourcmsAccountPage($origin, false, [fourcmsAccountDisplay($current)], $extra,
                notice: fourcmsAccountNotice('stale'), current: $current, notify: $notify, status: 409);
        }
        $lastAction = $post['seen_lastaction'] ?? null;
        $seen = is_string($lastAction) && strlen($lastAction) <= 19 ? $lastAction : null;
        $errors = [];
        if ($create && !$validBatch) {
            $errors['num_newusers'] = $lang['lostfield_error'];
        }
        if (!$create && isset($post['activation']) && !in_array($post['activation'], ['0', '1'], true)) {
            $errors['activation'] = $lang['lostfield_error'];
        }
        $rows = $hashes = [];
        for ($index = 0; $index < $count; $index++) {
            $rows[] = fourcmsAccountInput($post, $create ? '_' . ($index + 1) : '', $extra, $current, $errors);
        }
        $timestamps = [];
        if (!$create) {
            $displayed = fourcmsAccountDisplay($current);
            foreach (['user_joindate', 'user_lastaction'] as $key) {
                $original = $key === 'user_lastaction' ? $seen : $displayed[$key];
                $submittedDate = fourcmsAdminNormalizeEditorTime($rows[0][$key]);
                if (isset($post[$key]) && $submittedDate !== '' && $submittedDate !== $original) {
                    $timestamps[$key] = fourcmsAccountTimestamp($submittedDate);
                    if ($timestamps[$key] === null) {
                        $errors[$key] = $lang['lostfield_error'];
                    }
                }
            }
        }
        if ($errors !== []) {
            fourcmsAccountPage($origin, $create, $rows, $extra, $errors, current: $current, notify: $notify, status: 422, seen: $seen);
        }
        foreach ($rows as $index => &$row) {
            if ($row['user_password'] !== '') {
                $hashes[$index] = fourcms_hash_password(addslashes($row['user_password']));
            }
            unset($row['user_password']);
        }
        unset($row);
        $result = 'saved';
        $created = 0;
        $mailed = false;
        fourcmsAccountSql('LOCK TABLES ' . USERS_TABLE . ' WRITE, ' . GROUPS_TABLE . ' WRITE, ' . GROUP_MATCH_TABLE . ' WRITE, '
            . GROUP_ACCESS_TABLE . ' READ');
        try {
            if (!$create) {
                $current = fourcmsAccountRecord($columns, $id);
                if ($current === null || !is_string($revision) || !hash_equals(fourcmsAccountRevision($current), $revision)) {
                    $result = 'stale';
                }
            }
            if ($result === 'saved') {
                fourcmsAccountDuplicates($rows, $columns, $collations, $current, $errors);
                if ($errors === [] && $create) {
                    foreach ($rows as $index => $row) {
                        $outcome = fourcmsAccountCreate($columns, $row + ['user_password' => $hashes[$index]]);
                        if ($outcome === 'saved') {
                            $created++;
                        } else {
                            $result = $outcome;
                            break;
                        }
                    }
                } elseif ($errors === [] && $current !== null) {
                    $changes = array_diff_assoc($timestamps + array_diff_key($rows[0], ['user_joindate' => true, 'user_lastaction' => true]), $current);
                    if (isset($hashes[0])) {
                        $changes['user_password'] = $hashes[0];
                    }
                    $activated = (int) $current['user_level'] === USER_AWAITING && (int) $rows[0]['user_level'] !== USER_AWAITING;
                    if ($activated || ((int) $current['user_level'] === USER_AWAITING && isset($changes['user_email']))) {
                        $changes['user_activationkey'] = bin2hex(random_bytes(16));
                    }
                    $result = fourcmsAccountUpdate($columns, $current, $changes);
                    if ($result === 'saved') {
                        $current = array_replace($current, $changes);
                        $mailed = $activated && $notify && (int) $config['account_activation'] === 2;
                    }
                }
            }
        } finally {
            try {
                fourcmsAccountSql('UNLOCK TABLES');
            } catch (RuntimeException) {
                $result = 'partial';
            }
        }
        if ($result === 'stale') {
            fourcmsAccountPage($origin, false, $current === null ? [] : [fourcmsAccountDisplay($current)], $extra,
                notice: fourcmsAccountNotice($current === null ? 'missing' : 'stale'), current: $current,
                status: $current === null ? 404 : 409, accountId: $id);
        }
        if ($errors !== []) {
            fourcmsAccountPage($origin, $create, $rows, $extra, $errors, current: $current, notify: $notify, status: 422, seen: $seen);
        }
        if ($create) {
            $summary = sprintf(fourcmsAccountCopy('created'), $created, $count);
            $notice = $result === 'saved' ? ['type' => 'success', 'text' => $summary] : fourcmsAccountNotice($result);
            if ($result !== 'saved') {
                $notice['text'] = $summary . ' ' . $notice['text'];
            }
            fourcmsAccountPage($origin, true, [], $extra, notice: $notice, status: $result === 'saved' ? 200 : 409);
        }
        if ($result === 'saved' && $mailed && !fourcmsAccountMail($current)) {
            $result = 'mail';
        }
        $notice = $result === 'saved' ? ['type' => 'success', 'text' => $lang['user_edit_success']] : fourcmsAccountNotice($result);
        fourcmsAccountPage($origin, false, $result === 'partial' ? [] : [fourcmsAccountDisplay($current)], $extra, notice: $notice, current: $current,
            status: in_array($result, ['saved', 'mail'], true) ? 200 : 409);
    } catch (RuntimeException) {
        fourcmsAccountPage($origin, $create, [], [], notice: fourcmsAccountNotice('unavailable'), status: 503, accountId: $create ? 0 : $id);
    }
}
