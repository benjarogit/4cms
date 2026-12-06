<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsBackupSnapshot(array $file, string $digest)
{
    if ($file['size'] > FOURCMS_BACKUP_SIZE_LIMIT) {
        throw new InvalidArgumentException('format');
    }
    $source = fourcmsBackupOpen($file);
    $path = dirname($file['path']) . '/.fourcms-restoring-' . bin2hex(random_bytes(16));
    $snapshot = @fopen($path, 'x+b');
    if ($snapshot === false) {
        fclose($source);
        throw new RuntimeException('Cannot open a private restore copy.');
    }
    try {
        if (!@unlink($path)) {
            throw new RuntimeException('Cannot detach private restore copy.');
        }
        if (stream_copy_to_stream($source, $snapshot, FOURCMS_BACKUP_SIZE_LIMIT + 1) !== $file['size']
            || !rewind($snapshot)) {
            throw new InvalidArgumentException('changed');
        }
        $hash = hash_init('sha256');
        if (hash_update_stream($hash, $snapshot) !== $file['size']
            || !hash_equals($digest, hash_final($hash)) || !rewind($snapshot)) {
            throw new InvalidArgumentException('changed');
        }
        if ($file['gzip'] && !@stream_filter_append($snapshot, 'zlib.inflate', STREAM_FILTER_READ, ['window' => 31])) {
            throw new RuntimeException('Cannot open compressed backup.');
        }
        return $snapshot;
    } catch (Throwable $exception) {
        fclose($snapshot);
        throw $exception;
    } finally {
        fclose($source);
    }
}

function fourcmsBackupLines($stream): Generator
{
    if (@fgets($stream, strlen(FOURCMS_BACKUP_HEADER) + 1) !== FOURCMS_BACKUP_HEADER) {
        throw new InvalidArgumentException('format');
    }
    $total = strlen(FOURCMS_BACKUP_HEADER);
    $hash = hash_init('sha256');
    hash_update($hash, FOURCMS_BACKUP_HEADER);
    while (($raw = @fgets($stream, FOURCMS_BACKUP_LINE_LIMIT + 1)) !== false) {
        $total += strlen($raw);
        if ($total > FOURCMS_BACKUP_SIZE_LIMIT || !str_ends_with($raw, "\n")) {
            throw new InvalidArgumentException('format');
        }
        if (preg_match('/\A# 4cms end sha256 ([a-f0-9]{64})\n\z/', $raw, $seal)) {
            if (!hash_equals(hash_final($hash), $seal[1]) || @fread($stream, 1) !== '' || !feof($stream)) {
                throw new InvalidArgumentException('format');
            }
            return;
        }
        hash_update($hash, $raw);
        yield trim($raw);
    }
    throw new InvalidArgumentException('format');
}

function fourcmsBackupDecodeValues(string $line): array
{
    $pattern = <<<'PCRE'
    ~\G(X'(?:[0-9a-f]{2})*+'|NULL|[-+]?\d+(?:\.\d+)?(?:E[-+]?\d+)?|'(?:[^'\\]++|\\.)*+')\s*(,\s*|\z)~i
    PCRE;
    $values = [];
    $offset = 0;
    do {
        if (!preg_match($pattern, $line, $match, 0, $offset)) {
            throw new InvalidArgumentException('format');
        }
        $literal = $match[1];
        if (strtoupper($literal[0]) === 'X') {
            $values[] = hex2bin(substr($literal, 2, -1));
        } elseif ($literal[0] === "'") {
            $values[] = preg_replace_callback('/\\\\(.)/s', static fn (array $escaped): string =>
                match ($escaped[1]) {
                    '0' => "\0", 'n' => "\n", 'r' => "\r", 'Z' => "\x1a",
                    default => $escaped[1],
                }, substr($literal, 1, -1));
        } else {
            $values[] = strcasecmp($literal, 'NULL') === 0 ? null : $literal;
        }
        $offset += strlen($match[0]);
    } while ($match[2] !== '');
    return $values;
}

function fourcmsBackupCheckSequence(array $columns, string $next): void
{
    $limits = [
        'tinyint' => ['127', '255'], 'smallint' => ['32767', '65535'],
        'mediumint' => ['8388607', '16777215'], 'int' => ['2147483647', '4294967295'],
        'bigint' => ['9223372036854775807', '18446744073709551615'],
    ];
    foreach ($columns as $column) {
        if ($column['Extra'] === 'auto_increment'
            && preg_match('/\A(tinyint|smallint|mediumint|int|bigint)\b/', $column['Type'], $match)) {
            $maximum = $limits[$match[1]][(int) str_contains($column['Type'], 'unsigned')];
            if (strlen($next) < strlen($maximum) || (strlen($next) === strlen($maximum) && strcmp($next, $maximum) <= 0)) {
                return;
            }
        }
    }
    throw new InvalidArgumentException('format');
}

function fourcmsBackupParse(array $file, array $allowed, string $digest, ?callable $insert = null, ?array &$nextIds = null): array
{
    $stream = fourcmsBackupSnapshot($file, $digest);
    $tables = [];
    $table = null;
    $expects = 'drop';
    try {
        foreach (fourcmsBackupLines($stream) as $line) {
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if ($expects === 'definition') {
                if (preg_match('/\A\).*;\z/', $line)) {
                    // Read only MariaDB's generated table option immediately following
                    // ENGINE. Text later inside a quoted COMMENT is never an ID option.
                    if (preg_match('/\A\) ENGINE=[a-z0-9_]+ AUTO_INCREMENT=([^ ;]+)(?=[ ;])/i', $line, $option)) {
                        if (!preg_match('/\A[1-9][0-9]{0,19}\z/', $option[1])
                            || (strlen($option[1]) === 20 && strcmp($option[1], '18446744073709551615') > 0)) {
                            throw new InvalidArgumentException('format');
                        }
                        $nextIds[$table] = $option[1];
                    }
                    $expects = 'rows';
                    continue;
                }
                if (preg_match('/\A(?:DROP|CREATE|INSERT|ALTER|RENAME)\b/i', $line)) {
                    throw new InvalidArgumentException('format');
                }
                continue;
            }
            if ($expects === 'create' && preg_match('/\ACREATE TABLE `?([a-z0-9_]+)`?\s*\(\z/i', $line, $match)
                && $match[1] === $table) {
                $tables[$table] = 0;
                $expects = 'definition';
                continue;
            }
            if (($expects === 'drop' || $expects === 'rows')
                && preg_match('/\ADROP TABLE IF EXISTS `?([a-z0-9_]+)`?;\z/i', $line, $match)) {
                $table = $match[1];
                if (isset($tables[$table]) || !in_array($table, $allowed, true)) {
                    throw new InvalidArgumentException('format');
                }
                $expects = 'create';
                continue;
            }
            if ($expects !== 'rows' || !preg_match('/\AINSERT INTO `?([a-z0-9_]+)`? \(([a-z0-9_`, ]+)\) VALUES \((.*)\);\z/i',
                $line, $match) || $match[1] !== $table) {
                throw new InvalidArgumentException('format');
            }
            $columns = array_map(static fn (string $column): string => trim(trim($column), '`'), explode(',', $match[2]));
            $values = fourcmsBackupDecodeValues($match[3]);
            if (count($columns) !== count($values) || count($columns) !== count(array_unique($columns))
                || in_array('', $columns, true)) {
                throw new InvalidArgumentException('format');
            }
            $tables[$table]++;
            if ($insert !== null) {
                $insert($table, $columns, $values);
            }
        }
    } finally {
        fclose($stream);
    }
    if ($tables === [] || $expects !== 'rows') {
        throw new InvalidArgumentException('format');
    }
    return $tables;
}

function fourcmsBackupRestorePlan(array $names, array $allowed): ?array
{
    // Metadata queries only list triggers visible to this database account.
    $canInspectTriggers = fourcmsBackupQuery("SELECT EXISTS (
        SELECT 1 FROM information_schema.SCHEMA_PRIVILEGES
        WHERE BINARY DATABASE() LIKE BINARY TABLE_SCHEMA AND PRIVILEGE_TYPE = 'TRIGGER'
          AND REPLACE(GRANTEE, CHAR(39), '') = CURRENT_USER()
        UNION ALL
        SELECT 1 FROM information_schema.USER_PRIVILEGES
        WHERE PRIVILEGE_TYPE = 'TRIGGER' AND REPLACE(GRANTEE, CHAR(39), '') = CURRENT_USER()
    )")->fetch_row()[0];
    if ((int) $canInspectTriggers !== 1) {
        throw new InvalidArgumentException('metadata');
    }
    $plan = fourcmsBackupTagPlan($names, $allowed);
    $names = $plan['affected'] ?? $names;
    $marks = implode(',', array_fill(0, count($names), '?'));
    $triggers = fourcmsBackupQuery("SELECT COUNT(*) FROM information_schema.TRIGGERS
        WHERE EVENT_OBJECT_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE IN ($marks)", $names)->fetch_row()[0];
    $references = fourcmsBackupQuery("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
        WHERE REFERENCED_TABLE_NAME IS NOT NULL AND ((TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($marks))
          OR (REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IN ($marks)))",
        [...$names, ...$names])->fetch_row()[0];
    if ((int) $triggers !== ($plan['triggers'] ?? 0) || (int) $references !== ($plan['references'] ?? 0)) {
        throw new InvalidArgumentException('dependencies');
    }

    return $plan;
}

function fourcmsBackupRestore(array $file, string $digest, string $directory, array $allowed): array
{
    global $site_db;
    $nextIds = [];
    $tables = fourcmsBackupParse($file, $allowed, $digest, nextIds: $nextIds);
    $names = array_keys($tables);
    $plan = fourcmsBackupRestorePlan($names, $allowed);
    $suffix = bin2hex(random_bytes(12));
    $recoveryName = 'before-restore-' . gmdate('Ymd-His') . '-' . $suffix . '.sql';
    $prepared = $retired = $exchange = $expectedColumns = [];
    $swapped = false;
    try {
        foreach ($names as $index => $table) {
            $stage = 'fourcms_restore_' . $suffix . '_' . $index;
            $previous = 'fourcms_previous_' . $suffix . '_' . $index;
            $current = fourcmsBackupTableName($table);
            fourcmsBackupQuery('CREATE TABLE ' . fourcmsBackupTableName($stage) . ' LIKE ' . $current);
            $prepared[$table] = $stage;
            $columns = fourcmsBackupQuery('SHOW COLUMNS FROM ' . fourcmsBackupTableName($stage))->fetch_all(MYSQLI_ASSOC);
            $expectedColumns[$table] = array_column($columns, 'Field');
            if (isset($nextIds[$table])) {
                fourcmsBackupCheckSequence($columns, $nextIds[$table]);
            }
            $retired[$table] = $previous;
            $exchange[] = $current . ' TO ' . fourcmsBackupTableName($previous);
            $exchange[] = fourcmsBackupTableName($stage) . ' TO ' . $current;
        }
        $tagCatalogue = ($plan['complete'] ?? false) ? $plan['derived'][0] : null;
        $loaded = fourcmsBackupParse($file, $allowed, $digest, static function (string $table, array $columns, array $values)
            use ($prepared, $expectedColumns, $site_db, $tagCatalogue): void {
            $expected = $expectedColumns[$table];
            // Older complete tag backups have no synonym column. Let its nullable default apply.
            if ($table === $tagCatalogue && !in_array('main_tag_id', $columns, true)) {
                $expected = array_diff($expected, ['main_tag_id']);
            }
            if (count($columns) !== count($expected) || array_diff($columns, $expected) !== []) {
                throw new InvalidArgumentException('format');
            }
            $fields = implode(',', array_map('fourcmsBackupTableName', $columns));
            $params = implode(',', array_fill(0, count($columns), '?'));
            fourcmsBackupQuery('INSERT INTO ' . fourcmsBackupTableName($prepared[$table])
                . " ($fields) VALUES ($params)", $values);
            if ($site_db->connection->warning_count !== 0) {
                throw new InvalidArgumentException('format');
            }
        });
        if ($loaded !== $tables) {
            throw new InvalidArgumentException('changed');
        }
        foreach ($prepared as $table => $stage) {
            $count = fourcmsBackupQuery('SELECT COUNT(*) FROM ' . fourcmsBackupTableName($stage))->fetch_row()[0];
            if ((int) $count !== $tables[$table]) {
                throw new InvalidArgumentException('format');
            }
            if (isset($nextIds[$table])) {
                // SQL receives only the validated unsigned decimal, never archive DDL.
                fourcmsBackupQuery('ALTER TABLE ' . fourcmsBackupTableName($stage) . ' AUTO_INCREMENT=' . $nextIds[$table]);
                $actual = fourcmsBackupQuery('SELECT AUTO_INCREMENT FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA=DATABASE() AND BINARY TABLE_NAME=BINARY ?', [$stage])->fetch_row()[0] ?? null;
                if ((string) $actual !== $nextIds[$table]) {
                    throw new InvalidArgumentException('format');
                }
            }
        }
        if (isset($prepared[SETTINGS_TABLE]) && fourcmsBackupTagState($prepared[SETTINGS_TABLE]) !== fourcmsBackupTagState(SETTINGS_TABLE)) {
            throw new InvalidArgumentException('tag_state');
        }
        if ($plan['complete'] ?? false) {
            fourcmsBackupStageTagFamily($prepared, $plan, $suffix);
        } elseif ($plan !== null) {
            return fourcmsBackupRestoreTagRows($prepared, $plan, $directory, $recoveryName, $nextIds);
        }
        $journal = fourcmsBackupJournal($directory, $suffix, [
            'file' => $file['name'], 'sha256' => $digest, 'prepared' => $prepared, 'previous' => $retired,
            'recovery_backup' => $recoveryName,
        ]);
        fourcmsBackupQuery('RENAME TABLE ' . implode(', ', $exchange));
        $swapped = true;
    } finally {
        if (!$swapped && $prepared !== []) {
            fourcmsBackupDropTables($prepared, $plan);
        }
    }

    try {
        $copy = fourcmsBackupWrite($directory, $retired, false, $recoveryName);
        fourcmsBackupDropTables($retired, $plan);
        @unlink($journal);
        return ['restored', $copy, []];
    } catch (RuntimeException) {
        // Keep the original data available when the copy or final cleanup fails.
        return ['restore_warning', $copy ?? '', array_values($retired)];
    }
}

function fourcmsBackupJournal(string $directory, string $suffix, array $record): string
{
    $path = $directory . '/.fourcms-restore-' . $suffix . '.json';
    $stream = @fopen($path, 'xb');
    if ($stream === false) {
        throw new RuntimeException('Cannot open restore record.');
    }
    try {
        $body = json_encode($record, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) . "\n";
        if (!chmod($path, 0600) || fwrite($stream, $body) !== strlen($body) || !fflush($stream) || !fsync($stream)) {
            throw new RuntimeException('Cannot write restore record.');
        }
    } finally {
        fclose($stream);
    }
    fourcmsBackupSyncPath($directory);
    return $path;
}
