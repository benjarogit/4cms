<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-image-deletion.php';
require_once ROOT_PATH . 'admin/fourcms-admin-account.php';

function fourcmsUserDeleteStorageFields(): array
{
    global $user_table_fields;
    $required = ['user_id', 'user_name', 'user_level', 'user_password'];
    $fields = [];
    foreach ($required as $field) {
        $column = $user_table_fields[$field] ?? '';
        if ($column === '') {
            throw new RuntimeException('An account field is unavailable.');
        }
        $fields[$field] = $column;
    }
    return $fields;
}

function fourcmsUserDeleteMediaAreas(): array
{
    return [
        [IMAGES_TABLE, 'image_media_file', MEDIA_PATH, MEDIA_DIR],
        [IMAGES_TABLE, 'image_thumb_file', THUMB_PATH, THUMB_DIR],
        [IMAGES_TEMP_TABLE, 'image_media_file', MEDIA_TEMP_PATH, MEDIA_TEMP_DIR],
        [IMAGES_TEMP_TABLE, 'image_thumb_file', THUMB_TEMP_PATH, THUMB_TEMP_DIR],
    ];
}

function fourcmsUserDeleteMediaPlan(array $published, array $pending): array
{
    $items = [];
    foreach (fourcmsUserDeleteMediaAreas() as [$table, $field, $root]) {
        $root = rtrim($root, '/');
        foreach ($table === IMAGES_TABLE ? $published : $pending as $image) {
            $name = $image[$field];
            if ($name === '' || is_remote($name) || is_local_file($name)) {
                continue;
            }
            $directory = $table === IMAGES_TABLE ? $root . '/' . (int) $image['cat_id'] : $root;
            $key = $directory . '/' . $name;
            if (!fourcmsReviewLocalName($name) || strpbrk($name, "&<>\"'?#%") !== false || is_link($root) || is_link($directory)) {
                $items[$key] = null;
                continue;
            }
            $stat = fourcmsReviewStat($directory, $name);
            if ($stat !== null) {
                $items[$key] = [$directory, $name, $stat];
            } elseif (file_exists($key) || is_link($key)) {
                $items[$key] = null;
            }
        }
    }
    ksort($items, SORT_STRING);
    return $items;
}

function fourcmsUserDeleteRows(array $ids, string $table, string $key = 'user_id'): array
{
    return fourcmsCategoryRowsFor($table, fourcmsAccountIdentifier($key), $ids);
}

function fourcmsUserDeleteLightboxPlan(array $selected, array $imageIds): array
{
    $picks = [];
    if ($imageIds !== []) {
        // Bound each expression without restricting the number of images a user owns.
        foreach (array_chunk($imageIds, 200) as $chunk) {
            $pattern = '(^|[[:space:]])0*(' . implode('|', $chunk) . ')([[:space:]]|$)';
            $result = fourcmsContentQuery('SELECT DISTINCT BINARY lightbox_id FROM ' . LIGHTBOXES_TABLE . ' WHERE lightbox_image_ids REGEXP ?', [$pattern]);
            while ($row = $result->fetch_row()) {
                $picks[] = $row[0];
            }
        }
    }
    $own = fourcmsUserDeleteRows($selected, LIGHTBOXES_TABLE);
    $keys = array_values(array_unique([...$picks, ...array_column($own, 'lightbox_id')]));
    $rows = fourcmsCategoryRowsFor(LIGHTBOXES_TABLE, 'BINARY lightbox_id', $keys);
    return ['own' => $own, 'keys' => $keys, 'rows' => $rows];
}

function fourcmsUserDeletePlan(array $ids, bool $external): ?array
{
    $fields = fourcmsUserDeleteStorageFields();
    $users = fourcmsUserDeleteRows($ids, USERS_TABLE, $fields['user_id']);
    if (count($users) !== count($ids)) {
        return null;
    }
    $published = fourcmsUserDeleteRows($ids, IMAGES_TABLE);
    $pending = fourcmsUserDeleteRows($ids, IMAGES_TEMP_TABLE);
    $imagePlan = fourcmsImageDeletionPlan($published, false);
    $authored = fourcmsUserDeleteRows($ids, COMMENTS_TABLE);
    $members = fourcmsUserDeleteRows($ids, GROUP_MATCH_TABLE);
    $groups = $grants = [];
    $groupIds = array_values(array_unique(array_column($members, 'group_id')));
    $related = fourcmsUserDeleteRows($groupIds, GROUP_MATCH_TABLE, 'group_id');
    $survivingGroups = [];
    foreach ($related as $membership) {
        if (!in_array((int) $membership['user_id'], $ids, true)) {
            $survivingGroups[(int) $membership['group_id']] = true;
        }
    }
    foreach (fourcmsUserDeleteRows($groupIds, GROUPS_TABLE, 'group_id') as $group) {
        if ((int) $group['group_type'] === GROUPTYPE_SINGLE && !isset($survivingGroups[(int) $group['group_id']])) {
            $groups[] = $group;
        }
    }
    if ($groups !== []) {
        $grants = fourcmsUserDeleteRows(array_column($groups, 'group_id'), GROUP_ACCESS_TABLE, 'group_id');
    }
    $sessions = $external ? [] : fourcmsUserDeleteRows($ids, SESSIONS_TABLE, 'session_user_id');
    $lightboxes = fourcmsUserDeleteLightboxPlan($ids, array_column($published, 'image_id'));
    return compact('fields', 'users', 'published', 'pending', 'imagePlan', 'authored', 'members', 'groups', 'grants', 'sessions', 'lightboxes')
        + ['media' => fourcmsUserDeleteMediaPlan($published, $pending), 'external' => $external];
}

function fourcmsUserDeleteVersion(array $plan): string
{
    global $user_table_fields;
    $ignore = array_flip(array_filter(array_map(static fn ($field) => $user_table_fields[$field] ?? '',
        ['user_lastaction', 'user_lastvisit', 'user_location', 'user_comments'])));
    $userRows = array_map(static fn (array $row): array => array_diff_key($row, $ignore), $plan['users']);
    $stats = array_flip(['image_hits', 'image_downloads', 'image_votes', 'image_rating', 'image_comments']);
    $imageRows = array_map(static fn (array $row): array => array_diff_key($row, $stats), $plan['published']);
    $scopes = [$userRows, $imageRows, $plan['pending'], $plan['authored'], $plan['imagePlan']['comments'], $plan['imagePlan']['cards'],
        $plan['members'], $plan['groups'], $plan['grants'], $plan['lightboxes']['own']];
    $sessionIds = array_column($plan['sessions'], 'session_id');
    sort($sessionIds, SORT_STRING);
    return hash('sha256', serialize([$plan['external'], array_map('fourcmsCategoryCanonicalRows', $scopes), $sessionIds, $plan['media']]));
}

function fourcmsUserDeleteSummary(array $plan): array
{
    $fields = $plan['fields'];
    $rows = array_map(static fn (array $row): array => ['user_id' => (int) $row[$fields['user_id']], 'user_name' => $row[$fields['user_name']]], $plan['users']);
    usort($rows, static fn (array $a, array $b): int => $a['user_id'] <=> $b['user_id']);
    return [$rows, [
        'published' => count($plan['published']), 'pending' => count($plan['pending']), 'authored_comments' => count($plan['authored']),
        'image_comments' => count($plan['imagePlan']['comments']), 'postcards' => count($plan['imagePlan']['cards']),
        'lightboxes' => count($plan['lightboxes']['own']), 'memberships' => count($plan['members']), 'sessions' => count($plan['sessions']),
    ]];
}
