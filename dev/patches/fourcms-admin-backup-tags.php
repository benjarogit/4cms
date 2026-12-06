<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'includes/fourcms-tag-schema.php';

function fourcmsBackupTagTables(): array
{
    global $table_prefix;
    return array_keys(\Fourcms\TagSchema\definitions($table_prefix));
}

/** The only dependencies whose full behavior is known to this restore implementation. */
function fourcmsBackupTagPlan(array $names, array $allowed): ?array
{
    global $site_db, $table_prefix;
    $derived = fourcmsBackupTagTables();
    $media = [IMAGES_TABLE, IMAGES_TEMP_TABLE];
    $family = [...$media, ...$derived];
    if (!array_intersect($derived, $allowed) || !array_intersect($family, $names)) {
        return null;
    }
    if (array_diff($family, $allowed)) {
        throw new InvalidArgumentException('dependencies');
    }
    $complete = !array_diff($family, $names);
    if (!$complete && array_intersect($derived, $names)) {
        throw new InvalidArgumentException('tag_scope');
    }
    $affected = array_values(array_unique([...$family, ...$names]));
    $marks = implode(',', array_fill(0, count($affected), '?'));
    $engines = fourcmsBackupQuery("SELECT ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($marks)", $affected)->fetch_all(MYSQLI_NUM);
    if (count($engines) !== count($affected) || (!$complete && array_diff(array_column($engines, 0), ['InnoDB']))) {
        throw new InvalidArgumentException('tag_mixed');
    }
    if (fourcmsBackupTagState(SETTINGS_TABLE) !== 'ready') {
        throw new InvalidArgumentException('dependencies');
    }
    \Fourcms\TagSchema\verifyStorage($site_db->connection, $table_prefix);
    $triggers = \Fourcms\TagSchema\triggers($table_prefix);
    foreach (array_keys($triggers) as $slot => $name) {
        if (!\Fourcms\TagSchema\installedTrigger($site_db->connection, $name, $slot, $triggers[$name], true)) {
            throw new InvalidArgumentException('dependencies');
        }
    }
    // verifyStorage checked all four known FK edges and both source columns.
    // The generic dependency check must reject additional edges and triggers,
    // including references from other schemas and trigger side effects.
    return ['complete' => $complete, 'media' => $media, 'derived' => $derived, 'affected' => $affected,
        'triggers' => count($triggers), 'references' => count($media) * 2];
}

function fourcmsBackupTagState(string $settings): ?string
{
    $table = fourcmsBackupTableName($settings);
    return fourcmsBackupQuery("SELECT setting_value FROM $table WHERE setting_name = ?",
        [\Fourcms\TagSchema\STATE_KEY])->fetch_row()[0] ?? null;
}

function fourcmsBackupRestoreTagRows(array $prepared, array $plan, string $directory, string $recoveryName, array $nextIds): array
{
    $all = $plan['affected'];
    $locks = [];
    foreach ($all as $table) {
        $locks[] = fourcmsBackupTableName($table) . ' WRITE';
    }
    foreach ($prepared as $stage) {
        $locks[] = fourcmsBackupTableName($stage) . ' READ';
    }
    // START TRANSACTION and nested LOCK TABLES would release the outer locks.
    // With autocommit disabled MariaDB holds these locks through the dump and commit.
    if ((int) fourcmsBackupQuery('SELECT @@autocommit')->fetch_row()[0] !== 1) {
        throw new RuntimeException('Unexpected transaction in database restore.');
    }
    fourcmsBackupQuery('SET autocommit=0');
    try {
        fourcmsBackupQuery('LOCK TABLES ' . implode(', ', $locks));
        try {
            $copy = fourcmsBackupWrite($directory, array_combine($all, $all), false, $recoveryName, alreadyLocked: true);
            foreach ($prepared as $table => $stage) {
                fourcmsBackupQuery('DELETE FROM ' . fourcmsBackupTableName($table));
                // The verified triggers regenerate media associations against live IDs.
                fourcmsBackupTagCopyRows($table, $stage);
            }
            foreach ($nextIds as $table => $minimum) {
                $actual = (string) fourcmsBackupQuery('SELECT AUTO_INCREMENT FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME=BINARY ?', [$table])->fetch_row()[0];
                if (strlen($actual) < strlen($minimum) || (strlen($actual) === strlen($minimum) && strcmp($actual, $minimum) < 0)) {
                    // Changing the live allocator with ALTER TABLE would implicitly
                    // commit an otherwise reversible partial restore. Use the complete
                    // family, which restores metadata on staged tables before exchange.
                    throw new InvalidArgumentException('tag_sequence');
                }
            }
            fourcmsBackupQuery('COMMIT');
        } catch (Throwable $exception) {
            fourcmsBackupQuery('ROLLBACK');
            throw $exception;
        } finally {
            fourcmsBackupQuery('UNLOCK TABLES');
        }
    } finally {
        fourcmsBackupQuery('SET autocommit=1');
    }
    return ['restored', $copy, []];
}

function fourcmsBackupTagCopyRows(string $target, string $stage): void
{
    global $site_db;
    fourcmsBackupQuery('INSERT INTO ' . fourcmsBackupTableName($target) . ' SELECT * FROM ' . fourcmsBackupTableName($stage));
    if ($site_db->connection->warning_count !== 0) {
        throw new InvalidArgumentException('format');
    }
}

/** Prepare an independent FK graph before the same atomic swap used for ordinary tables. */
function fourcmsBackupStageTagFamily(array $prepared, array $plan, string $suffix): void
{
    global $table_prefix;
    [$tags, $published, $pending] = $plan['derived'];
    $catalogue = fourcmsBackupTableName($prepared[$tags]);
    if (fourcmsBackupQuery("SELECT 1 FROM $catalogue WHERE id = 0 OR OCTET_LENGTH(name) = 0
        OR name_hash <> UNHEX(SHA2(BINARY name, 256)) LIMIT 1")->num_rows) {
        throw new InvalidArgumentException('format');
    }
    if (\Fourcms\TagSchema\hasSynonyms($GLOBALS['site_db']->connection, $prepared[$tags])
        && fourcmsBackupQuery("SELECT 1 FROM $catalogue entry LEFT JOIN $catalogue main ON main.id = entry.main_tag_id
            WHERE entry.main_tag_id IS NOT NULL AND (main.id IS NULL OR main.main_tag_id IS NOT NULL) LIMIT 1")->num_rows) {
        throw new InvalidArgumentException('format');
    }
    foreach ([$published, $pending] as $index => $logicalLinks) {
        $links = fourcmsBackupTableName($prepared[$logicalLinks]);
        $media = fourcmsBackupTableName($prepared[$plan['media'][$index]]);
        fourcmsBackupQuery("ALTER TABLE $links
            ADD CONSTRAINT `fc002r_{$suffix}_media$index` FOREIGN KEY (image_id) REFERENCES $media (image_id) ON UPDATE CASCADE ON DELETE CASCADE,
            ADD CONSTRAINT `fc002r_{$suffix}_tag$index` FOREIGN KEY (tag_id) REFERENCES $catalogue (id) ON DELETE CASCADE");
        fourcmsBackupCheckTagMappings($media, $links, $catalogue);
    }
    // Stage rows are complete. No DML may be issued on these tables until the
    // swap: the trigger bodies intentionally use the final live identifiers.
    foreach (array_values(\Fourcms\TagSchema\triggers($table_prefix)) as $slot => [$table, $event, $body]) {
        $stage = fourcmsBackupTableName($prepared[$table]);
        fourcmsBackupQuery("CREATE TRIGGER `fc002r_{$suffix}_$slot` AFTER $event ON $stage FOR EACH ROW $body");
    }
}

/** Compare archived IDs and ordinal positions with the original CSV mirror. */
function fourcmsBackupCheckTagMappings(string $media, string $links, string $catalogue): void
{
    $cursor = -1;
    while ($rows = fourcmsBackupQuery("SELECT image_id, image_keywords FROM $media WHERE image_id > ?
        ORDER BY image_id LIMIT 32", [$cursor])->fetch_all(MYSQLI_NUM)) {
        $expected = [];
        foreach ($rows as [$id, $csv]) {
            $names = [];
            foreach (preg_split('/[,\r\n]/', (string) $csv) as $name) {
                $name = preg_replace('/(*UCP)\A[[:space:]]+|[[:space:]]+\z/u', '', $name);
                if ($name === null) {
                    throw new InvalidArgumentException('format');
                }
                if ($name !== '') {
                    $names[hash('sha256', $name)] = true;
                }
            }
            $expected[$id] = array_keys($names);
        }
        $first = (int) $rows[0][0];
        $cursor = (int) end($rows)[0];
        $result = fourcmsBackupQuery("SELECT l.image_id, l.position, LOWER(HEX(t.name_hash))
            FROM $links l JOIN $catalogue t ON t.id = l.tag_id WHERE l.image_id BETWEEN $first AND $cursor",
            mode: MYSQLI_USE_RESULT);
        try {
            while ($link = $result->fetch_row()) {
                [$id, $position, $hash] = $link;
                if (($expected[$id][$position] ?? null) !== $hash) {
                    throw new InvalidArgumentException('format');
                }
                unset($expected[$id][$position]);
            }
        } finally {
            $result->free();
        }
        if (array_filter($expected)) {
            throw new InvalidArgumentException('format');
        }
    }
}

function fourcmsBackupDropTables(array $tables, ?array $plan): void
{
    if ($plan['complete'] ?? false) {
        // MariaDB processes a multi-table DROP from left to right.
        $children = array_intersect_key($tables, array_flip(array_slice($plan['derived'], 1)));
        $tables = $children + $tables;
    }
    fourcmsBackupQuery('DROP TABLE IF EXISTS ' . implode(', ', array_map('fourcmsBackupTableName', $tables)));
}
