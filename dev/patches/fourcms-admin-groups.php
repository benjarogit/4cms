<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-groups-store.php';

function fourcmsGroupsNotice(string $code): array
{
    global $config;
    if ($code === '') {
        return [];
    }
    $translations = [
        'deutsch' => [
            'saved' => 'Änderungen gespeichert.', 'unchanged' => 'Es gab keine Änderungen.',
            'missing' => 'Das gewählte Konto, die Gruppe oder die Kategorie ist nicht mehr verfügbar.',
            'stale' => 'Die Auswahl oder ihre Berechtigungen wurden inzwischen geändert. Prüfe den aktuellen Stand.',
            'duplicate' => 'Eine Gruppe mit diesem Namen ist bereits vorhanden.',
            'invalid' => 'Prüfe den Namen, die Zeitangaben oder die gewählten Berechtigungen.',
            'confirm' => 'Bestätige ausdrücklich, dass alle bisherigen Zeiträume ersetzt oder entfernt werden dürfen.',
            'ambiguous' => 'Eine persönliche Gruppe ließ sich nicht eindeutig zuordnen.',
            'orphaned' => 'Die neue Gruppen-ID hat verwaiste Mitgliedschaften oder Rechte. Die Gruppe wurde zurückgenommen.',
            'busy' => 'Die Gruppenverwaltung ist vorübergehend nicht verfügbar. Versuche es erneut.',
            'restored' => 'Speichern fehlgeschlagen. Der vorherige Zustand wurde wiederhergestellt und geprüft.',
            'partial' => 'Das Ergebnis ist unklar. Prüfe Gruppe, Mitgliedschaften und Berechtigungen vor einem neuen Versuch.',
            'method' => 'Sende Änderungen über das Formular.',
        ],
        'spanish' => [
            'saved' => 'Se guardaron los cambios.', 'unchanged' => 'No hubo cambios.',
            'missing' => 'La cuenta, el grupo o la categoría seleccionados ya no están disponibles.',
            'stale' => 'La selección o sus permisos han cambiado. Revisa el estado actual.',
            'duplicate' => 'Ya existe un grupo con ese nombre.',
            'invalid' => 'Revisa el nombre, las fechas o los permisos seleccionados.',
            'confirm' => 'Confirma que se pueden sustituir o eliminar todos los períodos anteriores.',
            'ambiguous' => 'No se pudo identificar de forma inequívoca un grupo personal.',
            'orphaned' => 'El nuevo ID tiene miembros o permisos huérfanos. Se deshizo la creación del grupo.',
            'busy' => 'La gestión de grupos no está disponible temporalmente. Vuelve a intentarlo.',
            'restored' => 'No se pudo guardar. Se restauró y verificó el estado anterior.',
            'partial' => 'No se pudo verificar el resultado. Revisa el grupo, sus miembros y permisos antes de volver a intentarlo.',
            'method' => 'Envía los cambios mediante el formulario.',
        ],
        'english' => [
            'saved' => 'Changes saved.', 'unchanged' => 'There were no changes.',
            'missing' => 'The selected account, group or category is no longer available.',
            'stale' => 'The selection or its permissions have changed. Review the current state.',
            'duplicate' => 'A group with this name already exists.',
            'invalid' => 'Check the name, dates or selected permissions.',
            'confirm' => 'Confirm that all existing intervals may be replaced or removed.',
            'ambiguous' => 'A personal group could not be matched unambiguously.',
            'orphaned' => 'The new group ID has orphaned memberships or permissions. Group creation was undone.',
            'busy' => 'Group management is temporarily unavailable. Try again.',
            'restored' => 'The save failed. The previous state was restored and verified.',
            'partial' => 'The result could not be verified. Check the group, memberships and permissions before retrying.',
            'method' => 'Submit changes through the form.',
        ],
    ];
    $type = match ($code) {
        'saved', 'unchanged' => 'success',
        'partial', 'stale', 'ambiguous' => 'warning',
        default => 'danger',
    };
    return ['type' => $type, 'text' => ($translations[$config['language_dir'] ?? ''] ?? $translations['english'])[$code]];
}

function fourcmsGroupsId(array $input, string $key, int $max = 4294967295): int
{
    $value = $input[$key] ?? null;
    return is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/', $value) && (int) $value <= $max ? (int) $value : 0;
}

function fourcmsGroupsName(array $input): ?string
{
    $value = $input['group_name'] ?? null;
    if (!is_string($value) || strlen($value) > 400) {
        return null;
    }
    $name = trim($value);
    return preg_match('/\A[^\x00-\x1f\x7f]{1,100}\z/u', $name) === 1 ? $name : null;
}

function fourcmsGroupsRevision(string $screen, array $state): string
{
    global $site_sess;
    $key = $site_sess->get_session_var('fourcms_groups_revision');
    if (!is_string($key) || $key === '') {
        $key = bin2hex(random_bytes(32));
        $site_sess->set_session_var('fourcms_groups_revision', $key);
    }
    return hash_hmac('sha256', serialize([$screen, $state]), $key);
}

function fourcmsGroupsUser(int $id): ?array
{
    $identifier = get_user_table_field('', 'user_id');
    $name = get_user_table_field('', 'user_name');
    if ($id === 0 || $identifier === '' || $name === '') {
        return null;
    }
    $identifier = fourcmsAccountIdentifier($identifier);
    $name = fourcmsAccountIdentifier($name);
    return fourcmsContentQuery("SELECT $identifier AS user_id, $name AS user_name FROM " . USERS_TABLE . " WHERE $identifier = ?", [$id])->fetch_assoc();
}

function fourcmsGroupsDisplayTime(int $value): string
{
    return $value === 0 ? '' : date('Y-m-d H:i:s', $value);
}

function fourcmsGroupsDescribe(string $screen, array $input, bool $write = false): array
{
    $groupId = fourcmsGroupsId($input, 'group_id');
    $userId = fourcmsGroupsId($input, 'user_id', 2147483647);
    if ($screen === 'list') {
        $rows = fourcmsContentQuery('SELECT g.group_id, g.group_name, COUNT(DISTINCT m.user_id) AS member_count FROM '
            . GROUPS_TABLE . ' g LEFT JOIN ' . GROUP_MATCH_TABLE . ' m ON m.group_id = g.group_id'
            . ' WHERE g.group_type = ? GROUP BY g.group_id, g.group_name ORDER BY g.group_name, g.group_id', [GROUPTYPE_GROUP]);
        return ['', ['groups' => $rows->fetch_all(MYSQLI_ASSOC), 'name' => ''], []];
    }
    if ($screen === 'edit' || $screen === 'remove') {
        $group = $groupId > 0 ? fourcmsGroupsGroup($groupId) : null;
        if ($group === null || (int) $group['group_type'] !== GROUPTYPE_GROUP) {
            return ['missing', [], []];
        }
        $members = $grants = [];
        if ($screen === 'remove') {
            $members = fourcmsGroupsRead(GROUP_MATCH_TABLE, 'group_id = ?', [$groupId]);
            $grants = fourcmsGroupsRead(GROUP_ACCESS_TABLE, 'group_id = ?', [$groupId]);
        }
        $state = ['group' => $group, 'members' => fourcmsCategoryCanonicalRows($members), 'grants' => fourcmsCategoryCanonicalRows($grants)];
        return ['', ['group' => $group, 'name' => $group['group_name'], 'revision' => fourcmsGroupsRevision($screen, $state),
            'members' => count($members), 'grants' => count($grants)], ['members' => $members, 'grants' => $grants]];
    }
    if ($screen === 'members') {
        $user = fourcmsGroupsUser($userId);
        if ($user === null) {
            return ['missing', [], []];
        }
        $groups = array_column(fourcmsContentQuery('SELECT group_id, group_name FROM ' . GROUPS_TABLE
            . ' WHERE group_type = ? ORDER BY group_name, group_id', [GROUPTYPE_GROUP])->fetch_all(MYSQLI_ASSOC), 'group_name', 'group_id');
        if ($groupId === 0 && !$write && !isset($input['group_id'])) {
            $groupId = (int) (array_key_first($groups) ?? 0);
        }
        if (($groupId !== 0 || $write || isset($input['group_id'])) && !isset($groups[$groupId])) {
            return ['missing', [], []];
        }
        $rows = $groupId > 0 ? fourcmsGroupsRead(GROUP_MATCH_TABLE, 'group_id = ? AND user_id = ?', [$groupId, $userId]) : [];
        $intervals = [];
        foreach ($rows as $row) {
            $start = (int) $row['groupmatch_startdate'];
            $end = (int) $row['groupmatch_enddate'];
            $intervals[$start . ':' . $end] = ['start' => fourcmsGroupsDisplayTime($start), 'end' => fourcmsGroupsDisplayTime($end)];
        }
        $schedule = array_values($intervals);
        $state = ['user' => $user, 'group_id' => $groupId, 'group_name' => $groups[$groupId] ?? '',
            'rows' => fourcmsCategoryCanonicalRows($rows)];
        return ['', ['user' => $user, 'groups' => $groups, 'group_id' => $groupId, 'revision' => fourcmsGroupsRevision($screen, $state),
            'member' => $rows !== [], 'start' => $schedule[0]['start'] ?? '', 'end' => $schedule[0]['end'] ?? '',
            'ambiguous' => count($schedule) > 1, 'schedule' => $schedule], ['rows' => $rows]];
    }

    $user = null;
    $ambiguous = false;
    if ($groupId > 0) {
        $group = fourcmsGroupsGroup($groupId);
        if ($group === null || (int) $group['group_type'] !== GROUPTYPE_GROUP) {
            return ['missing', [], []];
        }
    } else {
        $user = fourcmsGroupsUser($userId);
        if ($user === null) {
            return ['missing', [], []];
        }
        [$group, $ambiguous] = fourcmsGroupsPersonal($userId);
    }
    [$categories, $policies] = fourcmsGroupsCategories();
    $catId = fourcmsGroupsId($input, 'cat_id');
    if ($catId === 0 && !$write && !isset($input['cat_id'])) {
        foreach (array_keys($categories) as $candidate) {
            if (in_array(AUTH_ACL, $policies[$candidate], true)) {
                $catId = (int) $candidate;
                break;
            }
        }
        $catId = $catId ?: (int) (array_key_first($categories) ?? 0);
    }
    if (($catId !== 0 || $write || isset($input['cat_id'])) && !isset($categories[$catId])) {
        return ['missing', [], []];
    }
    $rows = $group !== null && $catId > 0 ? fourcmsGroupsRead(GROUP_ACCESS_TABLE, 'group_id = ? AND cat_id = ?', [$group['group_id'], $catId]) : [];
    $policy = $policies[$catId] ?? [];
    $state = ['user' => $user, 'group' => $group, 'ambiguous' => $ambiguous, 'category' => $catId, 'policy' => $policy,
        'rows' => fourcmsCategoryCanonicalRows($rows)];
    return ['', ['group' => $group, 'user' => $user, 'categories' => $categories, 'cat_id' => $catId, 'revision' => fourcmsGroupsRevision($screen, $state),
        'fields' => fourcmsGroupsGrantFields($policy, $rows), 'ambiguous' => $ambiguous], ['rows' => $rows]];
}

function fourcmsGroupsSaveMembership(array $data, array $before, array $post): string
{
    $member = $post['member'] ?? null;
    if (!in_array($member, ['0', '1'], true)) {
        return 'invalid';
    }
    if ($data['ambiguous'] && ($post['replace_schedule'] ?? null) !== '1') {
        return 'confirm';
    }
    $table = GROUP_MATCH_TABLE;
    $scope = 'group_id = ? AND user_id = ?';
    $parameters = [$data['group_id'], $data['user']['user_id']];
    if ($member === '0') {
        return fourcmsGroupsApply([[$table, $scope, $parameters, $before, []]]);
    }
    $times = [];
    foreach (['start' => 'groupmatch_startdate', 'end' => 'groupmatch_enddate'] as $name => $field) {
        $value = $post[$name] ?? '';
        if (!is_string($value) || strlen($value) > 19 || str_contains($value, "\0")) {
            return 'invalid';
        }
        $value = trim($value);
        if (!$data['ambiguous'] && $before !== [] && $value === $data[$name]) {
            $times[$field] = (int) $before[0][$field];
        } else {
            $times[$field] = $value === '' || $value === '0' ? 0 : fourcmsAccountTimestamp($value);
        }
        if ($times[$field] === null) {
            return 'invalid';
        }
    }
    if ($times['groupmatch_enddate'] > 0 && $times['groupmatch_enddate'] <= $times['groupmatch_startdate']) {
        return 'invalid';
    }
    if ($before !== []) {
        return fourcmsGroupsUpdateRows($table, $scope, $parameters, $before, $times);
    }
    $row = ['group_id' => $parameters[0], 'user_id' => (int) $parameters[1]] + $times;
    return fourcmsGroupsApply([[$table, $scope, $parameters, [], [$row]]]);
}

function fourcmsGroupsSavePermissions(array $data, array $before, array $post): string
{
    if ($data['ambiguous']) {
        return 'ambiguous';
    }
    $submitted = $post['grants'] ?? [];
    if (!is_array($submitted) || array_diff_key($submitted, $data['fields']) !== []) {
        return 'invalid';
    }
    $changes = [];
    foreach ($data['fields'] as $field => $saved) {
        $value = $submitted[$field] ?? '0';
        if (!in_array($value, ['0', '1'], true)) {
            return 'invalid';
        }
        if ((bool) $value !== $saved) {
            $changes[$field] = (int) $value;
        }
    }
    if ($changes === []) {
        return 'unchanged';
    }
    $group = $data['group'];
    $created = $group === null;
    $operations = [];
    if ($created) {
        $user = $data['user'];
        $name = fourcmsGroupsName(['group_name' => $user['user_name']]);
        if ($name === null) {
            return 'invalid';
        }
        [$outcome, $group] = fourcmsGroupsCreate($name, GROUPTYPE_SINGLE);
        if ($outcome !== 'saved') {
            return $outcome;
        }
        $membership = ['group_id' => (int) $group['group_id'], 'user_id' => (int) $user['user_id'],
            'groupmatch_startdate' => 0, 'groupmatch_enddate' => 0];
        $operations[] = [GROUP_MATCH_TABLE, 'group_id = ?', [$group['group_id']], [], [$membership]];
    }
    $parameters = [(int) $group['group_id'], $data['cat_id']];
    $scope = 'group_id = ? AND cat_id = ?';
    if ($before !== []) {
        return fourcmsGroupsUpdateRows(GROUP_ACCESS_TABLE, $scope, $parameters, $before, $changes);
    }
    $row = ['group_id' => $parameters[0], 'cat_id' => $parameters[1]] + array_replace(array_fill_keys(FOURCMS_GROUP_FIELDS, 0), $changes);
    $operations[] = [GROUP_ACCESS_TABLE, $scope, $parameters, [], [$row]];
    $result = fourcmsGroupsApply($operations);
    if ($created && $result === 'restored') {
        $undo = fourcmsGroupsApply([[GROUPS_TABLE, 'group_id = ?', [$group['group_id']], [$group], []]]);
        return $undo === 'saved' ? 'restored' : 'partial';
    }
    return $result;
}

function fourcmsGroupsDispatch(string $action, array $post, array $query): never
{
    global $csrf_protection_backend, $csrf_protection_enable;
    $screens = ['' => 'list', 'modifygroups' => 'list', 'addgroup' => 'list', 'editgroup' => 'edit', 'updategroup' => 'edit',
        'removegroup' => 'remove', 'deletegroup' => 'remove', 'edituser' => 'members', 'updateuser' => 'members',
        'editpermissions' => 'permissions', 'updatepermissions' => 'permissions'];
    $screen = $screens[$action] ?? 'error';
    $origin = in_array($screen, ['members', 'permissions'], true) ? fourcmsUsersDirectoryOrigin($post + $query) : [];
    $write = in_array($action, ['addgroup', 'updategroup', 'deletegroup', 'updateuser', 'updatepermissions'], true);
    if ($write && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        fourcmsGroupsPage($origin, 'error', [], 'method', 405);
    }
    if ($write && (!$csrf_protection_enable || !$csrf_protection_backend)) {
        csrf_check();
    }
    if ($screen === 'error') {
        fourcmsGroupsPage($origin, 'error', [], 'missing', 404);
    }
    $input = $write ? $post : $query + $post;
    $outcome = '';
    $draft = [];
    try {
        if ($write) {
            [$outcome, $draft] = fourcmsGroupsLocked(function () use ($action, $screen, $input): array {
                if ($action === 'addgroup') {
                    $name = fourcmsGroupsName($input);
                    return [$name === null ? 'invalid' : fourcmsGroupsCreate($name, GROUPTYPE_GROUP)[0], ['name' => $name ?? '']];
                }
                [$state, $data, $snapshot] = fourcmsGroupsDescribe($screen, $input, true);
                if ($state !== '') {
                    return [$state, []];
                }
                if (!is_string($input['revision'] ?? null) || !hash_equals($data['revision'], $input['revision'])) {
                    return ['stale', []];
                }
                if ($action === 'updategroup') {
                    $name = fourcmsGroupsName($input);
                    return [$name === null ? 'invalid' : fourcmsGroupsRename($data['group'], $name), ['name' => $name ?? '']];
                }
                if ($action === 'deletegroup') {
                    $group = $data['group'];
                    $id = [$group['group_id']];
                    return [fourcmsGroupsApply([
                        [GROUP_ACCESS_TABLE, 'group_id = ?', $id, $snapshot['grants'], []],
                        [GROUP_MATCH_TABLE, 'group_id = ?', $id, $snapshot['members'], []],
                        [GROUPS_TABLE, 'group_id = ?', $id, [$group], []],
                    ]), []];
                }
                if ($action === 'updateuser') {
                    return [fourcmsGroupsSaveMembership($data, $snapshot['rows'], $input), []];
                }
                return [fourcmsGroupsSavePermissions($data, $snapshot['rows'], $input), []];
            });
            if ($outcome === 'missing' || $outcome === 'busy' || $outcome === 'partial') {
                fourcmsGroupsPage($origin, 'error', [], $outcome, $outcome === 'missing' ? 404 : 503);
            }
            if (in_array($action, ['updategroup', 'deletegroup'], true) && in_array($outcome, ['saved', 'unchanged'], true)) {
                $screen = 'list';
                $draft = [];
            } elseif ($outcome === 'saved') {
                $draft = [];
            }
        }
        [$state, $data] = fourcmsGroupsDescribe($screen, $input);
        if ($state !== '') {
            fourcmsGroupsPage($origin, 'error', [], $state, 404);
        }
        $status = match ($outcome) {
            'invalid', 'confirm' => 422,
            'stale', 'duplicate', 'ambiguous', 'orphaned', 'restored' => 409,
            default => 200,
        };
        fourcmsGroupsPage($origin, $screen, $draft + $data, $outcome, $status);
    } catch (RuntimeException) {
        fourcmsGroupsPage($origin, 'error', [], 'busy', 503);
    }
}

function fourcmsGroupsPage(array $origin, string $screen, array $data, string $outcome, int $status): never
{
    http_response_code($status);
    show_admin_header();
    fourcmsGroupsView($screen, $data, fourcmsGroupsNotice($outcome), $origin);
    show_admin_footer();
    exit;
}
