<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsUploadCategoryRelease(string $name): void
{
    global $site_db;
    try {
        $site_db->connection->execute_query('SELECT RELEASE_LOCK(?)', [$name]);
    } catch (mysqli_sql_exception) {
        // Closing the connection also releases the lock.
    }
}

function fourcmsUploadCategoryAllowed(int $permission, string $field, array $groups): bool
{
    global $user_info;
    if ($permission === AUTH_ALL || $user_info['user_level'] == ADMIN) {
        return true;
    }
    if ($user_info['user_level'] == GUEST || $user_info['user_level'] == USER_AWAITING) {
        return false;
    }
    if ($permission === AUTH_USER) {
        return true;
    }
    if ($permission === AUTH_ACL) {
        foreach ($groups as $group) {
            if ((int) $group[$field] === 1) {
                return true;
            }
        }
    }
    return false;
}

function fourcmsCategoryWriteLock(): ?string
{
    global $site_db, $db_name;
    $name = hash('sha256', $db_name . ':4cms-review:' . IMAGES_TEMP_TABLE);
    try {
        $result = $site_db->connection->execute_query('SELECT GET_LOCK(?, 2)', [$name]);
        return $result !== false && (int) $result->fetch_row()[0] === 1 ? $name : null;
    } catch (mysqli_sql_exception) {
        return null;
    }
}

function fourcmsCategoryCurrentPermissions(int $id, array $fields): ?array
{
    global $site_db, $user_info;
    $supported = ['auth_viewcat', 'auth_upload', 'auth_directupload', 'auth_viewimage', 'auth_sendpostcard', 'auth_readcomment'];
    $fields = array_values(array_intersect($supported, ['auth_viewcat', ...$fields]));
    $columns = implode(', ', $fields);
    $db = $site_db->connection;
    if ((int) $user_info['user_id'] !== GUEST) {
        $col = [];
        foreach (['user_id', 'user_level', 'user_password'] as $name) {
            $field = get_user_table_field('', $name);
            if ($field === '') {
                return null;
            }
            $col[] = '`' . str_replace('`', '``', $field) . '`';
        }
        [$userId, $level, $password] = $col;
        $active = $db->execute_query("SELECT 1 FROM " . USERS_TABLE . " WHERE $userId = ? AND $level = ? AND BINARY $password = BINARY ?",
            [(int) $user_info['user_id'], (int) $user_info['user_level'], (string) $user_info['user_password']]);
        if ($active === false || $active->fetch_row() === null) {
            return null;
        }
    }
    $view = AUTH_ALL;
    $permissions = [];
    $seen = [];
    for ($next = $id; $next !== 0;) {
        if (isset($seen[$next])) {
            return null;
        }
        $seen[$next] = true;
        $result = $db->execute_query('SELECT cat_parent_id, ' . $columns . ' FROM '
            . CATEGORIES_TABLE . ' WHERE cat_id = ?', [$next]);
        if ($result === false || !($row = $result->fetch_assoc())) {
            return null;
        }
        $view = max($view, (int) $row['auth_viewcat']);
        if ($next === $id) {
            $permissions = array_map('intval', array_intersect_key($row, array_flip($fields)));
        }
        $next = (int) $row['cat_parent_id'];
    }
    if (!$permissions) {
        return null;
    }
    $permissions['auth_viewcat'] = $view;

    $groups = [];
    if (in_array(AUTH_ACL, $permissions, true) && $user_info['user_level'] != ADMIN) {
        $time = time();
        $result = $db->execute_query('SELECT a.' . implode(', a.', $fields) . ' FROM '
            . GROUP_ACCESS_TABLE . ' a JOIN ' . GROUP_MATCH_TABLE . ' m ON a.group_id = m.group_id'
            . ' WHERE a.cat_id = ? AND m.user_id = ? AND m.groupmatch_startdate <= ?'
            . ' AND (m.groupmatch_enddate = 0 OR m.groupmatch_enddate > ?)',
            [$id, (int) $user_info['user_id'], $time, $time]);
        if ($result === false) {
            return null;
        }
        $groups = $result->fetch_all(MYSQLI_ASSOC);
    }

    $allowed = [];
    foreach ($permissions as $field => $permission) {
        $allowed[$field] = fourcmsUploadCategoryAllowed($permission, $field, $groups);
    }
    return $allowed;
}

function fourcmsUploadCategoryAcquire(int $id): ?array
{
    if ($id <= 0 || ($lock = fourcmsCategoryWriteLock()) === null) {
        return null;
    }
    $authorized = false;
    try {
        $allowed = fourcmsCategoryCurrentPermissions($id, ['auth_upload', 'auth_directupload']);
        $authorized = $allowed !== null && $allowed['auth_viewcat'] && $allowed['auth_upload'];
        return $authorized ? [$lock, $allowed['auth_directupload']] : null;
    } catch (mysqli_sql_exception) {
        return null;
    } finally {
        if (!$authorized) {
            fourcmsUploadCategoryRelease($lock);
        }
    }
}
