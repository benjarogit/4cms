<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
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

function fourcmsCommentsRows(array $ids): array
{
    $markers = implode(',', array_fill(0, count($ids), '?'));
    return fourcmsCommentsQuery('SELECT *,FROM_UNIXTIME(comment_date) AS displayed_date FROM ' . COMMENTS_TABLE
        . ' WHERE comment_id IN (' . $markers . ') ORDER BY comment_id', $ids)->fetch_all(MYSQLI_ASSOC);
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
