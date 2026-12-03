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

function fourcmsUploadCategoryAcquire(int $id): ?array
{
    global $site_db, $db_name, $user_info;
    $name = hash('sha256', $db_name . ':4cms-review:' . IMAGES_TEMP_TABLE);
    $db = $site_db->connection;
    $acquired = $authorized = false;
    try {
        $lock = $db->execute_query('SELECT GET_LOCK(?, 2)', [$name]);
        $acquired = $lock !== false && (int) $lock->fetch_row()[0] === 1;
        if (!$acquired || $id <= 0) {
            return null;
        }
        // The request may have loaded its category and ACL cache before the lock was available.
        $view = AUTH_ALL;
        $upload = $direct = null;
        $seen = [];
        for ($next = $id; $next !== 0;) {
            if (isset($seen[$next])) {
                return null;
            }
            $seen[$next] = true;
            $result = $db->execute_query('SELECT cat_parent_id, auth_viewcat, auth_upload, auth_directupload FROM '
                . CATEGORIES_TABLE . ' WHERE cat_id = ?', [$next]);
            if ($result === false || !($row = $result->fetch_assoc())) {
                return null;
            }
            $view = max($view, (int) $row['auth_viewcat']);
            if ($next === $id) {
                $upload = (int) $row['auth_upload'];
                $direct = (int) $row['auth_directupload'];
            }
            $next = (int) $row['cat_parent_id'];
        }

        $groups = [];
        if (in_array(AUTH_ACL, [$view, $upload, $direct], true) && $user_info['user_level'] != ADMIN) {
            $time = time();
            $result = $db->execute_query('SELECT a.auth_viewcat, a.auth_upload, a.auth_directupload FROM '
                . GROUP_ACCESS_TABLE . ' a JOIN ' . GROUP_MATCH_TABLE . ' m ON a.group_id = m.group_id'
                . ' WHERE a.cat_id = ? AND m.user_id = ? AND m.groupmatch_startdate <= ?'
                . ' AND (m.groupmatch_enddate = 0 OR m.groupmatch_enddate > ?)',
                [$id, (int) $user_info['user_id'], $time, $time]);
            if ($result === false) {
                return null;
            }
            $groups = $result->fetch_all(MYSQLI_ASSOC);
        }
        if (!fourcmsUploadCategoryAllowed($view, 'auth_viewcat', $groups)
            || !fourcmsUploadCategoryAllowed($upload, 'auth_upload', $groups)) {
            return null;
        }
        $authorized = true;
        return [$name, fourcmsUploadCategoryAllowed($direct, 'auth_directupload', $groups)];
    } catch (mysqli_sql_exception) {
        return null;
    } finally {
        if ($acquired && !$authorized) {
            fourcmsUploadCategoryRelease($name);
        }
    }
}
