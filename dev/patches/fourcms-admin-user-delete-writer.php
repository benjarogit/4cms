<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-groups-store.php';

function fourcmsUserDeleteDrop(string $table, string $key, array $ids, array $rows, array &$undo): void
{
    if ($ids === [] || $rows === []) {
        return;
    }
    $undo[] = static fn (): bool => fourcmsCategoryRestoreRows([[$table, $key, $ids, $rows]]);
    foreach (array_chunk($ids, 200) as $chunk) {
        $parameters = implode(', ', array_fill(0, count($chunk), '?'));
        fourcmsContentQuery("DELETE FROM $table WHERE $key IN ($parameters)", $chunk);
    }
    if (fourcmsCategoryRowsFor($table, $key, $ids) !== []) {
        throw new RuntimeException('An account dependency was not deleted.');
    }
}

function fourcmsUserDeleteUpdate(string $table, string $key, array $ids, array $values): void
{
    $set = implode(', ', array_map(
        static fn (string $field): string => fourcmsAccountIdentifier($field) . ' = ?',
        array_keys($values),
    ));
    foreach (array_chunk($ids, 200) as $chunk) {
        $markers = implode(', ', array_fill(0, count($chunk), '?'));
        fourcmsContentQuery("UPDATE $table SET $set WHERE $key IN ($markers)", [...array_values($values), ...$chunk]);
    }
}

function fourcmsUserDeleteGuest(string $table, string $key, array $rows, array &$undo): void
{
    if ($rows === []) {
        return;
    }
    $ids = array_column($rows, $key);
    $undo[] = static function () use ($table, $key, $ids, $rows): bool {
        $actual = array_column(fourcmsCategoryRowsFor($table, $key, $ids), null, $key);
        foreach ($rows as $row) {
            $id = $row[$key];
            if (!isset($actual[$id])) {
                fourcmsGroupsInsert($table, $row);
                continue;
            }
            $restore = [];
            foreach ($row as $field => $value) {
                if ($field !== $key && $actual[$id][$field] !== $value) {
                    $restore[$field] = $value;
                }
            }
            if ($restore !== []) {
                fourcmsUserDeleteUpdate($table, $key, [$id], $restore);
            }
        }
        return fourcmsCategoryCanonicalRows(fourcmsCategoryRowsFor($table, $key, $ids)) === fourcmsCategoryCanonicalRows($rows);
    };
    fourcmsUserDeleteUpdate($table, $key, $ids, ['user_id' => GUEST]);
    $expected = array_map(static fn (array $row): array => array_replace($row, ['user_id' => GUEST]), $rows);
    if (fourcmsCategoryCanonicalRows(fourcmsCategoryRowsFor($table, $key, $ids)) !== fourcmsCategoryCanonicalRows($expected)) {
        throw new RuntimeException('Guest ownership could not be verified.');
    }
}

function fourcmsUserDeleteLightboxes(array $selection, array $imageIds, array $lightboxes, array &$undo): void
{
    if ($imageIds === []) {
        fourcmsUserDeleteDrop(LIGHTBOXES_TABLE, 'user_id', $selection, $lightboxes['own'], $undo);
        return;
    }
    $images = array_fill_keys($imageIds, true);
    $byId = [];
    foreach ($lightboxes['rows'] as $row) {
        $byId[$row['lightbox_id']][] = $row;
    }
    foreach (array_chunk($lightboxes['keys'], 200) as $keys) {
        $before = $after = [];
        foreach ($keys as $key) {
            foreach ($byId[$key] ?? [] as $row) {
                $before[] = $row;
                if (in_array((int) $row['user_id'], $selection, true)) {
                    continue;
                }
                $parts = preg_split('/[[:space:]]+/', trim((string) $row['lightbox_image_ids']), flags: PREG_SPLIT_NO_EMPTY);
                $remaining = array_filter($parts, static fn (string $id): bool => !ctype_digit($id) || !isset($images[(int) $id]));
                if (count($parts) !== count($remaining)) {
                    $row['lightbox_image_ids'] = implode(' ', $remaining);
                }
                $after[] = $row;
            }
        }
        if (fourcmsCategoryCanonicalRows($before) === fourcmsCategoryCanonicalRows($after)) {
            continue;
        }
        $scope = 'BINARY lightbox_id IN (' . implode(', ', array_fill(0, count($keys), '?')) . ')';
        $undo[] = static function () use ($scope, $keys, $before): bool {
            $current = fourcmsCategoryRowsFor(LIGHTBOXES_TABLE, 'BINARY lightbox_id', $keys);
            return in_array(fourcmsGroupsApply([[LIGHTBOXES_TABLE, $scope, $keys, $current, $before]]), ['saved', 'unchanged'], true);
        };
        if (fourcmsGroupsApply([[LIGHTBOXES_TABLE, $scope, $keys, $before, $after]]) !== 'saved') {
            throw new RuntimeException('Lightbox changes could not be verified.');
        }
    }
}

function fourcmsUserDeleteCleanMedia(array $files): bool
{
    $clean = true;
    foreach ($files as $item) {
        if ($item === null) {
            $clean = false;
            continue;
        }
        [$directory, $name, $expected] = $item;
        $real = realpath($directory);
        $aliases = [];
        try {
            foreach (fourcmsUserDeleteMediaAreas() as [$table, $field, $root, $relative]) {
                $base = realpath($root);
                if ($base === false || $real === false) {
                    continue;
                }
                $category = basename($real);
                if ($table === IMAGES_TABLE && dirname($real) === $base && ctype_digit($category)) {
                    if (fourcmsContentQuery("SELECT 1 FROM $table WHERE cat_id = ? AND $field = ? LIMIT 1", [(int) $category, $name])->fetch_row() !== null) {
                        continue 2;
                    }
                    $aliases[] = '/' . trim($relative, '/') . '/' . $category . '/' . $name;
                } elseif ($table === IMAGES_TEMP_TABLE && $real === $base) {
                    if (fourcmsContentQuery("SELECT 1 FROM $table WHERE $field = ? LIMIT 1", [$name])->fetch_row() !== null) {
                        continue 2;
                    }
                    $aliases[] = '/' . trim($relative, '/') . '/' . $name;
                }
            }
            if ($aliases === []) {
                $clean = false;
                continue;
            }
            foreach (array_unique($aliases) as $alias) {
                if (fourcmsImageEditReferencedPath($alias, $name)) {
                    continue 2;
                }
            }
            $current = fourcmsReviewStat($directory, $name);
            $path = $directory . '/' . $name;
            if ($current !== null ? ($current !== $expected || !@unlink($path)) : (file_exists($path) || is_link($path))) {
                $clean = false;
            }
        } catch (RuntimeException) {
            $clean = false;
        }
    }
    return $clean;
}

function fourcmsUserDeleteApply(array $ids, array $plan, bool $deleteImages, bool $deleteComments): string
{
    global $user_table_fields;
    $images = $deleteImages ? array_column($plan['published'], 'image_id') : [];
    $deletedImageIds = array_fill_keys($images, true);
    $remove = $deleteComments ? array_column($plan['authored'], null, 'comment_id') : [];
    if ($deleteImages) {
        $remove += array_column($plan['imagePlan']['comments'], null, 'comment_id');
    }
    $kept = array_values(array_diff_key(array_column($plan['authored'], null, 'comment_id'), $remove));
    $comments = array_values($remove);
    $impacted = array_merge($comments, $kept);
    $counters = array_values(array_filter(fourcmsCommentsCounters($impacted, !empty($user_table_fields['user_comments'])),
        static fn (array $counter): bool => $counter[3] === 'user_id'
            ? $plan['external'] || !in_array($counter[4], $ids, true)
            : !isset($deletedImageIds[$counter[4]])));
    $sessionIds = array_column($plan['sessions'], 'session_id');
    $sessionVars = fourcmsCategoryRowsFor(SESSIONVARS_TABLE, 'BINARY session_id', $sessionIds);
    $groups = array_column($plan['groups'], 'group_id');
    $undo = [];
    try {
        if ($deleteImages) {
            foreach ($plan['imagePlan']['operations'] as [$table, $key, $values, $rows]) {
                if ($table !== COMMENTS_TABLE) {
                    fourcmsUserDeleteDrop($table, $key, $values, $rows, $undo);
                }
            }
            fourcmsUserDeleteDrop(IMAGES_TEMP_TABLE, 'image_id', array_column($plan['pending'], 'image_id'), $plan['pending'], $undo);
        } else {
            fourcmsUserDeleteGuest(IMAGES_TABLE, 'image_id', $plan['published'], $undo);
            fourcmsUserDeleteGuest(IMAGES_TEMP_TABLE, 'image_id', $plan['pending'], $undo);
        }
        fourcmsUserDeleteDrop(COMMENTS_TABLE, 'comment_id', array_column($comments, 'comment_id'), $comments, $undo);
        fourcmsUserDeleteGuest(COMMENTS_TABLE, 'comment_id', $kept, $undo);
        fourcmsUserDeleteLightboxes($ids, $images, $plan['lightboxes'], $undo);
        fourcmsUserDeleteDrop(GROUP_MATCH_TABLE, 'user_id', $ids, $plan['members'], $undo);
        fourcmsUserDeleteDrop(GROUP_ACCESS_TABLE, 'group_id', $groups, $plan['grants'], $undo);
        fourcmsUserDeleteDrop(GROUPS_TABLE, 'group_id', $groups, $plan['groups'], $undo);
        fourcmsUserDeleteDrop(SESSIONVARS_TABLE, 'BINARY session_id', $sessionIds, $sessionVars, $undo);
        fourcmsUserDeleteDrop(SESSIONS_TABLE, 'session_user_id', $ids, $plan['sessions'], $undo);
        $undo[] = static fn (): bool => fourcmsCommentsRestore([], $counters);
        foreach ($counters as $counter) {
            [, , , $source, $id] = $counter;
            $count = fourcmsContentQuery('SELECT COUNT(*) FROM ' . COMMENTS_TABLE . " WHERE $source = ?", [$id])->fetch_column();
            fourcmsCommentsSetCounter($counter, (int) $count);
        }
        if (!$plan['external']) {
            fourcmsUserDeleteDrop(USERS_TABLE, fourcmsAccountIdentifier($plan['fields']['user_id']), $ids, $plan['users'], $undo);
        }
    } catch (RuntimeException) {
        $restored = true;
        foreach (array_reverse($undo) as $restore) {
            try {
                $restored = $restore() && $restored;
            } catch (RuntimeException) {
                $restored = false;
            }
        }
        return $restored ? 'restored' : 'uncertain';
    }
    return !$deleteImages || fourcmsUserDeleteCleanMedia($plan['media']) ? 'deleted' : 'media';
}
