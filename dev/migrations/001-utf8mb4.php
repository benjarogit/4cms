<?php

declare(strict_types=1);

namespace Fourcms\Migration001;

use mysqli;
use RuntimeException;

const SOURCE_COLLATION = 'utf8mb3_general_ci';
const TARGET_COLLATION = 'utf8mb4_unicode_520_ci';

function identifier(string $name): string
{
    if (!preg_match('/\A[A-Za-z0-9_]{1,64}\z/', $name)) {
        throw new RuntimeException('Invalid database identifier.');
    }

    return "`$name`";
}

function tableName(string $schema, string $table): string
{
    return identifier($schema) . '.' . identifier($table);
}

function tables(mysqli $db, string $schema): array
{
    $result = $db->execute_query(
        'SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION, AUTO_INCREMENT
         FROM information_schema.TABLES WHERE BINARY TABLE_SCHEMA = BINARY ? ORDER BY BINARY TABLE_NAME',
        [$schema],
    );

    return array_column($result->fetch_all(MYSQLI_ASSOC), null, 'TABLE_NAME');
}

function columns(mysqli $db, string $schema, string $table, string $collation): array
{
    $result = $db->execute_query(
        'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, GENERATION_EXPRESSION, COLLATION_NAME
         FROM information_schema.COLUMNS WHERE BINARY TABLE_SCHEMA = BINARY ? AND BINARY TABLE_NAME = BINARY ? ORDER BY ORDINAL_POSITION',
        [$schema, $table],
    );

    $columns = [];
    foreach ($result->fetch_all(MYSQLI_ASSOC) as $column) {
        if ($column['COLLATION_NAME'] !== null && $column['COLLATION_NAME'] !== $collation) {
            throw new RuntimeException("Unexpected column collation in $table.");
        }
        // Compare whether the column has a collation after checking its expected value.
        $column['COLLATION_NAME'] = $column['COLLATION_NAME'] !== null;
        $columns[$column['COLUMN_NAME']] = $column;
    }
    return $columns;
}

function indexes(mysqli $db, string $schema, string $table): array
{
    return $db->execute_query(
        'SELECT INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, NON_UNIQUE, COLLATION, SUB_PART, INDEX_TYPE, IGNORED
         FROM information_schema.STATISTICS WHERE BINARY TABLE_SCHEMA = BINARY ? AND BINARY TABLE_NAME = BINARY ?
         ORDER BY BINARY INDEX_NAME, SEQ_IN_INDEX',
        [$schema, $table],
    )->fetch_all(MYSQLI_ASSOC);
}

function checkedQuery(mysqli $db, string $sql, string $operation): void
{
    try {
        $db->query($sql);
    } catch (\mysqli_sql_exception $error) {
        throw new RuntimeException("$operation failed (database error " . $error->getCode() . ').');
    }
    if ($db->warning_count !== 0) {
        throw new RuntimeException("$operation produced database warnings.");
    }
}

function rowSignature(mysqli $db, string $qualifiedTable, array $columns): array
{
    $columnSql = implode(', ', $columns);
    // Use fixed-length sort keys so MariaDB cannot truncate a TEXT value's sort key.
    $keys = array_map(static fn(string $column): string => "COALESCE(SHA2(CAST($column AS BINARY), 256), '-')", $columns);
    $keysSql = implode(', ', $keys);
    $result = $db->query("SELECT $columnSql FROM $qualifiedTable ORDER BY SHA2(CONCAT_WS(':', $keysSql), 256)", MYSQLI_USE_RESULT);
    $hash = hash_init('sha256');
    $count = 0;
    while ($row = $result->fetch_row()) {
        hash_update($hash, serialize($row));
        $count++;
    }
    $result->free();

    return [$count, hash_final($hash)];
}

/**
 * Copy a quiescent, restored 4images schema into a dedicated empty staging database.
 * The connection must have SELECT-only access to the restored source.
 */
function stage(mysqli $db, string $source, string $target, string $prefix, string $ddlPath): array
{
    identifier($source);
    identifier($target);
    if (strtolower($source) === strtolower($target) || !preg_match('/\A[A-Za-z0-9_]{1,53}\z/', $prefix)) {
        throw new RuntimeException('Distinct databases and a valid table prefix are required.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (!preg_match('/\A10\.11\.\d+-MariaDB(?:-|$)/i', $db->server_info)) {
        throw new RuntimeException('This migration supports the tested MariaDB 10.11 series.');
    }
    $db->set_charset('utf8mb4');
    $schemas = $db->execute_query(
        'SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE BINARY SCHEMA_NAME IN (BINARY ?, BINARY ?)',
        [$source, $target],
    )->fetch_row();
    if ((int) $schemas[0] !== 2) {
        throw new RuntimeException('Use the exact names of both existing fixture databases.');
    }
    $db->select_db($target);
    $db->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION,NO_AUTO_VALUE_ON_ZERO'");

    $lock = hash('sha256', '4cms:migration:' . strtolower($target));
    $acquired = $db->execute_query('SELECT GET_LOCK(?, 0)', [$lock])->fetch_row();
    if ((int) ($acquired[0] ?? 0) !== 1) {
        throw new RuntimeException('The migration target is already locked.');
    }
    try {
        return copySnapshot($db, $source, $target, $prefix, $ddlPath);
    } finally {
        $db->execute_query('DO RELEASE_LOCK(?)', [$lock]);
    }
}

function copySnapshot(mysqli $db, string $source, string $target, string $prefix, string $ddlPath): array
{
    $manifestPath = dirname(__DIR__) . '/patches/mysqli-fresh-schema.json';
    $manifest = json_decode(file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
    $ddl = file_get_contents($ddlPath);
    if ($ddl === false || !hash_equals($manifest['after'], hash('sha256', $ddl))) {
        throw new RuntimeException('The verified fresh 4cms schema file is required.');
    }

    preg_match_all('/^CREATE TABLE 4images_([a-z_]+) \(.*?^\)[^\n]*;/ms', $ddl, $schema, PREG_SET_ORDER);
    if (count($schema) !== 15) {
        throw new RuntimeException('Unexpected 4cms schema manifest.');
    }

    if (tables($db, $target) !== []) {
        throw new RuntimeException('The migration target must be an empty dedicated database.');
    }
    $origin = tables($db, $source);
    $expected = array_map(static fn(array $definition): string => $prefix . $definition[1], $schema);
    sort($expected, SORT_STRING);
    if (array_keys($origin) !== $expected) {
        throw new RuntimeException('The source must contain exactly the 15 supported 4images tables.');
    }
    foreach ($origin as $table => $metadata) {
        $expectedEngine = $table === $prefix . 'sessions' ? 'MEMORY' : 'MyISAM';
        if ($metadata['TABLE_TYPE'] !== 'BASE TABLE' || $metadata['ENGINE'] !== $expectedEngine
            || $metadata['TABLE_COLLATION'] !== SOURCE_COLLATION) {
            throw new RuntimeException("Unsupported source table definition: $table.");
        }
    }

    $customConstraints = $db->execute_query(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE BINARY TABLE_SCHEMA = BINARY ? AND CONSTRAINT_TYPE IN ('CHECK', 'FOREIGN KEY')",
        [$source],
    )->fetch_row();
    if ((int) $customConstraints[0] !== 0) {
        throw new RuntimeException('The source has unsupported check or foreign-key constraints.');
    }

    $textKeys = [
        ['settings', 'setting_name', false],
        ['users', 'user_name', false],
        ['users', 'user_email', true],
        ['wordlist', 'word_text', false],
    ];
    foreach ($textKeys as [$name, $field, $onlyNewEquivalence]) {
        $table = tableName($source, $prefix . $name);
        $fieldSql = identifier($field);
        $collation = TARGET_COLLATION;
        $matches = $onlyNewEquivalence ? "COUNT(DISTINCT $fieldSql)" : 'COUNT(*)';
        $duplicate = $db->query(
            "SELECT 1 FROM $table GROUP BY CONVERT($fieldSql USING utf8mb4) COLLATE $collation HAVING $matches > 1 LIMIT 1",
        )->fetch_row();
        if ($duplicate !== null) {
            throw new RuntimeException("Collation conflict in $name.$field. Resolve it in the source snapshot first.");
        }
    }

    foreach ($schema as [$create, $name]) {
        $create = preg_replace('/\ACREATE TABLE 4images_[a-z_]+/', 'CREATE TABLE ' . tableName($target, $prefix . $name), $create);
        checkedQuery($db, $create, "Create $name");
    }

    $tableColumns = [];
    foreach ($expected as $table) {
        $before = columns($db, $source, $table, SOURCE_COLLATION);
        $after = columns($db, $target, $table, TARGET_COLLATION);
        if ($before !== $after || indexes($db, $source, $table) !== indexes($db, $target, $table)) {
            throw new RuntimeException("Column or index mismatch in $table.");
        }
        $tableColumns[$table] = array_map(identifier(...), array_keys($before));
    }

    $counts = [];
    foreach ($tableColumns as $table => $columns) {
        $sourceTable = tableName($source, $table);
        $targetTable = tableName($target, $table);
        $columnSql = implode(', ', $columns);
        $signature = rowSignature($db, $sourceTable, $columns);
        checkedQuery($db, "INSERT INTO $targetTable ($columnSql) SELECT $columnSql FROM $sourceTable", "Copy $table");

        $next = $origin[$table]['AUTO_INCREMENT'];
        if ($next !== null) {
            if (!ctype_digit((string) $next)) {
                throw new RuntimeException("Invalid auto-increment metadata for $table.");
            }
            checkedQuery($db, "ALTER TABLE $targetTable AUTO_INCREMENT = $next", "Restore sequence for $table");
        }
        if ($signature !== rowSignature($db, $targetTable, $columns)) {
            throw new RuntimeException("Row verification failed for $table.");
        }
        $counts[$table] = $signature[0];
    }

    $destination = tables($db, $target);
    foreach ($origin as $name => $metadata) {
        $expectedEngine = in_array($name, [$prefix . 'settings', $prefix . 'users'], true) ? 'InnoDB' : $metadata['ENGINE'];
        if ($destination[$name]['ENGINE'] !== $expectedEngine || $destination[$name]['TABLE_COLLATION'] !== TARGET_COLLATION
            || $destination[$name]['AUTO_INCREMENT'] !== $metadata['AUTO_INCREMENT']) {
            throw new RuntimeException("Target metadata verification failed for $name.");
        }
    }

    return $counts;
}
