<?php

declare(strict_types=1);

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsStatsDefaults(): array
{
    return array_fill_keys(['cat_id', 'cat_hits', 'image_hits', 'image_downloads', 'image_rating', 'image_votes'], '');
}

function fourcmsStatsQuery(mysqli $db, string $sql, array $params = []): mysqli_result|true
{
    $result = $db->execute_query($sql, $params);
    if ($result === false) {
        throw new RuntimeException('Statistics query failed.');
    }
    return $result;
}

function fourcmsStatsCategories(mysqli $db): array
{
    $rows = [];
    foreach (fourcmsStatsQuery($db, 'SELECT cat_id, cat_parent_id, cat_name FROM ' . CATEGORIES_TABLE) as $row) {
        $rows[$row['cat_id']] = $row;
    }
    $paths = [];
    foreach (array_keys($rows) as $id) {
        $parts = [];
        for ($cursor = $id; isset($rows[$cursor]) && !isset($parts[$cursor]); $cursor = $rows[$cursor]['cat_parent_id']) {
            $parts[$cursor] = $rows[$cursor]['cat_name'];
        }
        $paths[$id] = implode(' / ', array_reverse($parts));
    }
    natcasesort($paths);
    return $paths;
}

function fourcmsStatsValidate(array $input, array $categories): array
{
    $values = fourcmsStatsDefaults();
    $errors = [];
    foreach ($values as $field => $_) {
        $raw = $input[$field] ?? '';
        if (!is_string($raw) || strlen($raw) > 64) {
            $errors[$field] = 'invalid';
            continue;
        }
        $value = $values[$field] = trim($raw);
        if ($field === 'cat_id') {
            if ($value !== '0' && !isset($categories[$value])) {
                $errors[$field] = 'missing';
            }
        } elseif ($value === '') {
            continue;
        } elseif ($field === 'image_rating') {
            $decimal = str_replace(',', '.', $value);
            if (!preg_match('/\A[0-9]{1,2}(?:\.[0-9]{1,2})?\z/', $decimal) || (float) $decimal > MAX_RATING) {
                $errors[$field] = 'invalid';
            } else {
                $values[$field] = number_format((float) $decimal, 2, '.', '');
            }
        } elseif (!preg_match('/\A[0-9]{1,10}\z/', $value) || (strlen($value) === 10 && strcmp($value, '4294967295') > 0)) {
            $errors[$field] = 'invalid';
        } else {
            $values[$field] = ltrim($value, '0') ?: '0';
        }
    }
    if (!$errors && !array_filter(array_slice($values, 1), 'strlen')) {
        $errors['_'] = 'empty';
    }
    return [$values, $errors];
}

function fourcmsStatsTargets(array $values): array
{
    $targets = [
        'categories' => [CATEGORIES_TABLE, 'cat_id', ['cat_hits']],
        'images' => [IMAGES_TABLE, 'image_id', ['image_hits', 'image_downloads', 'image_rating', 'image_votes']],
    ];
    foreach ($targets as $key => [$table, $id, $fields]) {
        $selected = array_filter(array_intersect_key($values, array_flip($fields)), 'strlen');
        $targets[$key] = [$table, $id, $selected];
    }
    return $targets;
}

// Stream rows in stable order. Only selected counters affect freshness. IDs and
// category membership bind the preview to the actual set of records.
function fourcmsStatsSnapshot(mysqli $db, array $values, $journal = null): array
{
    $current = hash_init('sha256');
    $expected = hash_init('sha256');
    $counts = $changed = [];
    $scope = $values['cat_id'];
    if (!preg_match('/\A[0-9]{1,10}\z/', $scope)) {
        throw new RuntimeException('Invalid statistics scope.');
    }
    foreach (fourcmsStatsTargets($values) as $key => [$table, $id, $selected]) {
        $counts[$key] = 0;
        $changed += array_fill_keys(array_keys($selected), 0);
        $columns = $key === 'categories' ? 'cat_id,cat_parent_id,cat_name' : 'image_id,cat_id';
        foreach ($selected as $field => $_) {
            $columns .= ',' . $field;
        }
        $sql = "SELECT $columns FROM $table" . ($scope ? " WHERE cat_id = $scope" : '') . " ORDER BY $id";
        $rows = $db->query($sql, MYSQLI_USE_RESULT);
        if (!$rows instanceof mysqli_result) {
            throw new RuntimeException('Cannot read statistics.');
        }
        try {
            while (($row = $rows->fetch_assoc()) !== null) {
                if ($row === false) {
                    throw new RuntimeException('Incomplete statistics read.');
                }
                $row = array_map('strval', $row);
                $counts[$key]++;
                hash_update($current, serialize([$key, $row]));
                $prior = [];
                foreach ($selected as $field => $value) {
                    if ((string) $row[$field] !== $value) {
                        $prior[$field] = (string) $row[$field];
                        $changed[$field]++;
                    }
                    $row[$field] = $value;
                }
                hash_update($expected, serialize([$key, $row]));
                if ($journal !== null && $prior) {
                    $line = json_encode([$key, $row[$id], $prior], JSON_THROW_ON_ERROR) . "\n";
                    if (fwrite($journal, $line) !== strlen($line)) {
                        throw new RuntimeException('Incomplete statistics journal.');
                    }
                }
            }
        } finally {
            $rows->free();
        }
    }
    return ['counts' => $counts, 'changed' => $changed, 'digest' => hash_final($current), 'expected' => hash_final($expected)];
}

function fourcmsStatsWrite(mysqli $db, string $table, array $fields, string $where, array $params): void
{
    $set = implode(' = ?, ', array_keys($fields)) . ' = ?';
    $same = implode(' = ? AND ', array_keys($fields)) . ' = ?';
    $values = array_values($fields);
    fourcmsStatsQuery($db, "UPDATE $table SET $set WHERE ($where) AND NOT ($same)", [...$values, ...$params, ...$values]);
}

// Original installations may use MyISAM. Keep the write locks through rollback,
// compensation and verification so another request cannot change the restored rows.
function fourcmsStatsRestore(mysqli $db, array $values, $journal, string $digest): bool
{
    if (!$db->rollback()) {
        return false;
    }
    if (fourcmsStatsSnapshot($db, $values)['digest'] === $digest) {
        return true;
    }
    if (!rewind($journal)) {
        return false;
    }
    $targets = fourcmsStatsTargets($values);
    while (($line = fgets($journal)) !== false) {
        [$key, $rowId, $prior] = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        [$table, $id, $selected] = $targets[$key];
        try {
            fourcmsStatsWrite($db, $table, array_intersect_key($prior, $selected), "$id = ?", [$rowId]);
        } catch (RuntimeException) {
            // A failed row must not prevent recovery of later MyISAM rows.
            // The full digest below decides whether recovery succeeded.
        }
    }
    return fourcmsStatsSnapshot($db, $values)['digest'] === $digest && $db->commit();
}

function fourcmsStatsApply(mysqli $db, array $review): string
{
    $values = $review['values'];
    $scope = $values['cat_id'];
    $journal = fopen('php://temp/maxmemory:2097152', 'w+b');
    if (!$journal || !$db->autocommit(false)) {
        return 'failed';
    }
    $locked = false;
    try {
        fourcmsStatsQuery($db, 'LOCK TABLES ' . CATEGORIES_TABLE . ' WRITE, ' . IMAGES_TABLE . ' WRITE');
        $locked = true;
        $paths = fourcmsStatsCategories($db);
        if ($scope && ($paths[$scope] ?? null) !== $review['path']) {
            return 'stale';
        }
        $before = fourcmsStatsSnapshot($db, $values, $journal);
        if ($before['digest'] !== $review['digest']) {
            return 'stale';
        }
        if (!array_sum($before['changed'])) {
            return 'unchanged';
        }
        if (!fflush($journal)) {
            return 'failed';
        }
        try {
            foreach (fourcmsStatsTargets($values) as [$table, , $selected]) {
                if ($selected) {
                    fourcmsStatsWrite($db, $table, $selected, $scope ? 'cat_id = ?' : '1', $scope ? [$scope] : []);
                }
            }
            if (fourcmsStatsSnapshot($db, $values)['digest'] !== $before['expected']) {
                throw new RuntimeException('Statistics verification failed.');
            }
        } catch (Throwable) {
            return fourcmsStatsRestore($db, $values, $journal, $before['digest']) ? 'failed' : 'uncertain';
        }
        return $db->commit() ? 'saved' : 'uncertain';
    } finally {
        fclose($journal);
        // Never let UNLOCK TABLES implicitly commit incomplete transactional work.
        if (!$db->rollback()) {
            throw new RuntimeException('Statistics transaction could not be closed.');
        }
        if ($locked) {
            fourcmsStatsQuery($db, 'UNLOCK TABLES');
        }
        if (!$db->autocommit(true)) {
            throw new RuntimeException('Cannot restore autocommit.');
        }
    }
}

function fourcmsStatsDispatch(string $action, array $input): never
{
    global $site_db, $site_sess, $csrf_protection_name;
    $categories = [];
    $values = fourcmsStatsDefaults();
    $fail = static function (string $problem, int $status, ?array $review = null) use (&$categories, &$values): never {
        http_response_code($status);
        fourcmsStatsView($categories, $values, ['_' => $problem], $review);
    };
    $post = in_array($action, ['previewstats', 'editstats', 'updatestats'], true);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== ($post ? 'POST' : 'GET')) {
        header('Allow: ' . ($post ? 'POST' : 'GET'));
        $fail('method', 405);
    }
    if ($post && (!is_string($input[$csrf_protection_name] ?? null) || csrf_check() === false)) {
        $fail('csrf', 403);
    }
    $db = $site_db->connection;
    try {
        $categories = fourcmsStatsCategories($db);
    } catch (Throwable) {
        $fail('failed', 503);
    }
    if (!$post) {
        $notice = $site_sess->get_session_var('fourcms_stats_notice');
        $site_sess->drop_session_var('fourcms_stats_notice');
        fourcmsStatsView($categories, $values, [], null, in_array($notice, ['saved', 'unchanged'], true) ? $notice : null);
    }
    if ($action === 'previewstats') {
        $site_sess->drop_session_var('fourcms_stats_review');
        [$values, $errors] = fourcmsStatsValidate($input, $categories);
        if ($errors) {
            http_response_code(422);
            fourcmsStatsView($categories, $values, $errors);
        }
        try {
            $snapshot = fourcmsStatsSnapshot($db, $values);
            $review = $snapshot + ['nonce' => bin2hex(random_bytes(32)), 'expires' => time() + 900,
                'values' => $values, 'path' => $categories[$values['cat_id']] ?? null];
        } catch (Throwable) {
            $fail('failed', 503);
        }
        $site_sess->set_session_var('fourcms_stats_review', $review);
        fourcmsStatsView($categories, $values, [], $review);
    }
    $review = $site_sess->get_session_var('fourcms_stats_review');
    if (!is_array($review) || !is_string($input['nonce'] ?? null) || !hash_equals($review['nonce'], $input['nonce'])
        || $review['expires'] < time()) {
        $fail('stale', 409);
    }
    $values = $review['values'];
    if ($action === 'editstats') {
        $site_sess->drop_session_var('fourcms_stats_review');
        fourcmsStatsView($categories, $values);
    }
    $scope = $values['cat_id'];
    if ($scope && ($categories[$scope] ?? null) !== $review['path']) {
        $site_sess->drop_session_var('fourcms_stats_review');
        $fail('stale', 409);
    }
    if (($input['confirm'] ?? '') !== '1') {
        http_response_code(422);
        fourcmsStatsView($categories, $values, ['confirm' => 'confirm'], $review);
    }
    $site_sess->drop_session_var('fourcms_stats_review');
    try {
        $result = fourcmsStatsApply($db, $review);
    } catch (Throwable) {
        $result = 'uncertain';
    }
    if (!in_array($result, ['saved', 'unchanged'], true)) {
        $fail($result, $result === 'stale' ? 409 : 503);
    }
    $site_sess->set_session_var('fourcms_stats_notice', $result);
    redirect('stats.php?action=resetstats');
}
