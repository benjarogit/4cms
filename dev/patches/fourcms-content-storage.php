<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsContentQuery(string $sql, array $parameters = []): mysqli_result|true
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $parameters);
    if ($result === false) {
        throw new RuntimeException('Content query failed.');
    }
    return $result;
}

function fourcmsCategoryRowsFor(string $table, string $key, array $ids): array
{
    $rows = [];
    foreach (array_chunk($ids, 200) as $chunk) {
        $params = implode(', ', array_fill(0, count($chunk), '?'));
        $result = fourcmsContentQuery("SELECT * FROM $table WHERE $key IN ($params)", $chunk);
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function fourcmsCategoryCanonicalRows(array $rows): array
{
    $values = array_map(static fn ($row) => hash('sha256', serialize($row), true), $rows);
    sort($values, SORT_STRING);
    return $values;
}

function fourcmsCategoryRestoreRows(array $operations): bool
{
    $restored = true;
    foreach (array_reverse($operations) as [$table, $key, $ids, $expected]) {
        try {
            $current = fourcmsCategoryRowsFor($table, $key, $ids);
            if (fourcmsCategoryCanonicalRows($current) === fourcmsCategoryCanonicalRows($expected)) {
                continue;
            }
            $present = array_count_values(fourcmsCategoryCanonicalRows($current));
            foreach ($expected as $row) {
                $signature = hash('sha256', serialize($row), true);
                if (!empty($present[$signature])) {
                    $present[$signature]--;
                    continue;
                }
                $columns = implode(', ', array_map(
                    static fn ($column) => chr(96) . str_replace(chr(96), chr(96) . chr(96), $column) . chr(96),
                    array_keys($row),
                ));
                $parameters = implode(', ', array_fill(0, count($row), '?'));
                fourcmsContentQuery("INSERT INTO $table ($columns) VALUES ($parameters)", array_values($row));
            }
            if (fourcmsCategoryCanonicalRows(fourcmsCategoryRowsFor($table, $key, $ids)) !== fourcmsCategoryCanonicalRows($expected)) {
                $restored = false;
            }
        } catch (RuntimeException) {
            $restored = false;
        }
    }
    return $restored;
}
