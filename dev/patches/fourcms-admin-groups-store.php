<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-content-storage.php';
require_once ROOT_PATH . 'includes/fourcms-category-policy.php';
require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
require_once ROOT_PATH . 'admin/fourcms-admin-account.php';

const FOURCMS_GROUP_FIELDS = ['auth_viewcat', 'auth_viewimage', 'auth_download', 'auth_upload', 'auth_directupload',
    'auth_vote', 'auth_sendpostcard', 'auth_readcomment', 'auth_postcomment'];

function fourcmsGroupsLocked(callable $work): array
{
    $lock = fourcmsCategoryWriteLock();
    if ($lock === null) {
        return ['busy', []];
    }
    $held = false;
    try {
        fourcmsContentQuery('LOCK TABLES ' . GROUPS_TABLE . ' WRITE, ' . GROUP_MATCH_TABLE . ' WRITE, '
            . GROUP_ACCESS_TABLE . ' WRITE, ' . CATEGORIES_TABLE . ' READ, ' . USERS_TABLE . ' READ');
        $held = true;
        $result = $work();
    } catch (RuntimeException) {
        $result = ['busy', []];
    } finally {
        if ($held) {
            try {
                fourcmsContentQuery('UNLOCK TABLES');
            } catch (RuntimeException) {
                $result = ['partial', $result[1] ?? []];
            }
        }
        fourcmsUploadCategoryRelease($lock);
    }
    return $result;
}

function fourcmsGroupsRead(string $table, string $where, array $parameters): array
{
    return fourcmsContentQuery("SELECT * FROM $table WHERE $where", $parameters)->fetch_all(MYSQLI_ASSOC);
}

function fourcmsGroupsInsert(string $table, array $row): void
{
    $fields = implode(', ', array_map('fourcmsAccountIdentifier', array_keys($row)));
    $values = implode(', ', array_fill(0, count($row), '?'));
    fourcmsContentQuery("INSERT INTO $table ($fields) VALUES ($values)", array_values($row));
}

function fourcmsGroupsApply(array $operations): string
{
    $attempted = [];
    try {
        foreach ($operations as [$table, $where, $parameters, $before, $after]) {
            if (fourcmsCategoryCanonicalRows($before) === fourcmsCategoryCanonicalRows($after)) {
                continue;
            }
            $attempted[] = [$table, $where, $parameters, $before];
            fourcmsContentQuery("DELETE FROM $table WHERE $where", $parameters);
            foreach ($after as $row) {
                fourcmsGroupsInsert($table, $row);
            }
            if (fourcmsCategoryCanonicalRows(fourcmsGroupsRead($table, $where, $parameters)) !== fourcmsCategoryCanonicalRows($after)) {
                throw new RuntimeException('Group change could not be verified.');
            }
        }
        return $attempted === [] ? 'unchanged' : 'saved';
    } catch (RuntimeException) {
        $restored = true;
        foreach (array_reverse($attempted) as [$table, $where, $parameters, $before]) {
            try {
                $expected = fourcmsCategoryCanonicalRows($before);
                $current = fourcmsGroupsRead($table, $where, $parameters);
                if (fourcmsCategoryCanonicalRows($current) === $expected) {
                    continue;
                }
                $present = array_count_values(fourcmsCategoryCanonicalRows($current));
                $allowed = array_count_values($expected);
                foreach ($present as $signature => $count) {
                    if ($count > ($allowed[$signature] ?? 0)) {
                        fourcmsContentQuery("DELETE FROM $table WHERE $where", $parameters);
                        $present = [];
                        break;
                    }
                }
                foreach ($before as $row) {
                    $signature = hash('sha256', serialize($row), true);
                    if (($present[$signature] ?? 0) > 0) {
                        $present[$signature]--;
                    } else {
                        fourcmsGroupsInsert($table, $row);
                    }
                }
                if (fourcmsCategoryCanonicalRows(fourcmsGroupsRead($table, $where, $parameters)) !== $expected) {
                    $restored = false;
                }
            } catch (RuntimeException) {
                $restored = false;
            }
        }
        return $restored ? 'restored' : 'partial';
    }
}

function fourcmsGroupsUpdateRows(string $table, string $where, array $parameters, array $before, array $changes): string
{
    $after = array_map(static fn (array $row): array => array_replace($row, $changes), $before);
    if (fourcmsCategoryCanonicalRows($before) === fourcmsCategoryCanonicalRows($after)) {
        return 'unchanged';
    }
    $fields = implode(', ', array_map(
        static fn (string $field): string => fourcmsAccountIdentifier($field) . ' = ?',
        array_keys($changes),
    ));
    try {
        fourcmsContentQuery("UPDATE $table SET $fields WHERE $where", [...array_values($changes), ...$parameters]);
        if (fourcmsCategoryCanonicalRows(fourcmsGroupsRead($table, $where, $parameters)) !== fourcmsCategoryCanonicalRows($after)) {
            throw new RuntimeException('Group update could not be verified.');
        }
        return 'saved';
    } catch (RuntimeException) {
        try {
            $current = fourcmsGroupsRead($table, $where, $parameters);
            $undo = fourcmsGroupsApply([[$table, $where, $parameters, $current, $before]]);
            return in_array($undo, ['saved', 'unchanged'], true) ? 'restored' : 'partial';
        } catch (RuntimeException) {
            return 'partial';
        }
    }
}

function fourcmsGroupsGroup(int $id): ?array
{
    return fourcmsContentQuery('SELECT * FROM ' . GROUPS_TABLE . ' WHERE group_id = ?', [$id])->fetch_assoc();
}

function fourcmsGroupsCreate(string $name, int $type): array
{
    global $site_db;
    $where = 'group_name = ? AND group_type = ?';
    $values = [$name, $type];
    if (fourcmsGroupsRead(GROUPS_TABLE, $where, $values) !== []) {
        return ['duplicate', null];
    }
    $id = 0;
    try {
        fourcmsGroupsInsert(GROUPS_TABLE, ['group_name' => $name, 'group_type' => $type]);
        $id = (int) $site_db->connection->insert_id;
        $row = $id > 0 ? fourcmsGroupsGroup($id) : null;
        if ($row === null || $row['group_name'] !== $name || (int) $row['group_type'] !== $type) {
            throw new RuntimeException('Group creation could not be verified.');
        }
        foreach ([GROUP_MATCH_TABLE, GROUP_ACCESS_TABLE] as $table) {
            if (fourcmsContentQuery("SELECT 1 FROM $table WHERE group_id = ? LIMIT 1", [$id])->fetch_row() !== null) {
                $undo = fourcmsGroupsApply([[GROUPS_TABLE, 'group_id = ?', [$id], [$row], []]]);
                return [$undo === 'saved' ? 'orphaned' : 'partial', null];
            }
        }
        return ['saved', $row];
    } catch (RuntimeException) {
        try {
            $scope = $id > 0 ? ['group_id = ?', [$id]] : [$where, $values];
            $current = fourcmsGroupsRead(GROUPS_TABLE, ...$scope);
            $result = fourcmsGroupsApply([[GROUPS_TABLE, ...$scope, $current, []]]);
            return [in_array($result, ['saved', 'unchanged'], true) ? 'restored' : 'partial', null];
        } catch (RuntimeException) {
            return ['partial', null];
        }
    }
}

function fourcmsGroupsRename(array $group, string $name): string
{
    if ($group['group_name'] === $name) {
        return 'unchanged';
    }
    $id = (int) $group['group_id'];
    if (fourcmsContentQuery('SELECT 1 FROM ' . GROUPS_TABLE
        . ' WHERE group_name = ? AND group_type = ? AND group_id <> ? LIMIT 1', [$name, GROUPTYPE_GROUP, $id])->fetch_row() !== null) {
        return 'duplicate';
    }
    try {
        fourcmsContentQuery('UPDATE ' . GROUPS_TABLE . ' SET group_name = ? WHERE group_id = ?', [$name, $id]);
        if (fourcmsGroupsGroup($id) !== array_replace($group, ['group_name' => $name])) {
            throw new RuntimeException('Group rename could not be verified.');
        }
        return 'saved';
    } catch (RuntimeException) {
        try {
            if (fourcmsGroupsGroup($id) !== $group) {
                fourcmsContentQuery('UPDATE ' . GROUPS_TABLE . ' SET group_name = ? WHERE group_id = ?', [$group['group_name'], $id]);
            }
            return fourcmsGroupsGroup($id) === $group ? 'restored' : 'partial';
        } catch (RuntimeException) {
            return 'partial';
        }
    }
}

function fourcmsGroupsPersonal(int $userId): array
{
    $groups = fourcmsContentQuery('SELECT DISTINCT ' . GROUPS_TABLE . '.group_id FROM ' . GROUPS_TABLE
        . ' JOIN ' . GROUP_MATCH_TABLE . ' ON ' . GROUP_MATCH_TABLE . '.group_id = ' . GROUPS_TABLE . '.group_id'
        . ' WHERE user_id = ? AND group_type = ?', [$userId, GROUPTYPE_SINGLE])->fetch_all(MYSQLI_NUM);
    if (count($groups) > 1) {
        return [null, true];
    }
    $id = (int) ($groups[0][0] ?? 0);
    if ($id === 0) {
        return [null, false];
    }
    $shared = fourcmsContentQuery('SELECT 1 FROM ' . GROUP_MATCH_TABLE . ' WHERE group_id = ? AND user_id <> ? LIMIT 1',
        [$id, $userId])->fetch_row() !== null;
    return [fourcmsGroupsGroup($id), $shared];
}

function fourcmsGroupsCategories(): array
{
    $flags = implode(', ', FOURCMS_GROUP_FIELDS);
    $rows = array_column(fourcmsContentQuery('SELECT cat_id, cat_parent_id, cat_name, ' . $flags . ' FROM ' . CATEGORIES_TABLE
        . ' WHERE cat_id > 0')->fetch_all(MYSQLI_ASSOC), null, 'cat_id');
    $levels = fourcmsCategoryViewLevels($rows);
    $labels = $policies = [];
    foreach ($rows as $id => $row) {
        $path = $seen = [];
        $policy = array_map('intval', array_intersect_key($row, array_flip(FOURCMS_GROUP_FIELDS)));
        for ($next = $id; $next !== 0; $next = (int) $rows[$next]['cat_parent_id']) {
            if (isset($seen[$next]) || !isset($rows[$next])) {
                continue 2;
            }
            $seen[$next] = true;
            $path[] = $rows[$next]['cat_name'];
        }
        $policy['auth_viewcat'] = $levels[$id];
        $labels[$id] = implode(' / ', array_reverse($path));
        $policies[$id] = $policy;
    }
    natcasesort($labels);
    return [$labels, $policies];
}

function fourcmsGroupsGrantFields(array $policy, array $rows): array
{
    $grants = [];
    foreach ($policy as $field => $level) {
        if ($level === AUTH_ACL) {
            $grants[$field] = in_array(1, array_map('intval', array_column($rows, $field)), true);
        }
    }
    return $grants;
}
