<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/fourcms-admin-backup-tags.php';

function fourcmsBackupTableName(string $name): string
{
    if (!preg_match('/\A[a-z0-9_]{1,64}\z/i', $name)) {
        throw new RuntimeException('Invalid table name.');
    }
    return '`' . $name . '`';
}

function fourcmsBackupQuery(string $sql, ?array $parameters = null, int $mode = MYSQLI_STORE_RESULT): mysqli_result|true
{
    global $site_db;
    $db = $site_db->connection;
    $result = $parameters === null ? $db->query($sql, $mode) : $db->execute_query($sql, $parameters);
    if ($result === false) {
        throw new RuntimeException('Backup database operation failed.');
    }
    return $result;
}

function fourcmsBackupDirectory(): string
{
    $app = realpath(ROOT_PATH);
    $web = realpath($_SERVER['DOCUMENT_ROOT'] ?? ROOT_PATH);
    if ($app === false || $web === false) {
        throw new RuntimeException('Cannot locate application roots.');
    }
    $default = dirname($web) . '/fourcms-database-backups-' . substr(hash('sha256', $app), 0, 24);
    $path = rtrim(getenv('FOURCMS_DATABASE_BACKUP_DIR', true) ?: $default, '/');
    $directory = realpath($path);
    if ($directory === false || $directory !== $path || !is_dir($directory) || !is_writable($directory)
        || !is_readable($directory) || (fileperms($directory) & 0077) !== 0
        || str_starts_with($directory . '/', $app . '/') || str_starts_with($directory . '/', $web . '/')) {
        throw new InvalidArgumentException('storage');
    }
    return $directory;
}

function fourcmsBackupFilename(mixed $name): bool
{
    return is_string($name) && strlen($name) <= 220
        && preg_match('~\A[^./\\\\\x00-\x1f\x7f][^/\\\\\x00-\x1f\x7f]*\.sql(?:\.gz)?\z~iu', $name) === 1;
}

function fourcmsBackupFile(string $directory, mixed $name): ?array
{
    if (!fourcmsBackupFilename($name)) {
        return null;
    }
    $path = $directory . DIRECTORY_SEPARATOR . $name;
    clearstatcache(true, $path);
    if (is_link($path) || realpath($path) !== $path || !is_file($path) || !is_readable($path)) {
        return null;
    }
    $stat = @stat($path);
    return $stat === false ? null : [
        'name' => $name, 'path' => $path, 'size' => $stat['size'], 'mtime' => $stat['mtime'],
        'gzip' => str_ends_with(strtolower($path), '.gz'), 'dev' => $stat['dev'], 'ino' => $stat['ino'],
    ];
}

function fourcmsBackupOpen(array $file, bool $decoded = false)
{
    if ($decoded && $file['gzip'] && !extension_loaded('zlib')) {
        throw new RuntimeException('Gzip is unavailable.');
    }
    $stream = @fopen($file['path'], 'rb');
    if ($stream === false) {
        throw new RuntimeException('Backup file unavailable.');
    }
    $stat = fstat($stream);
    if ($stat === false || $stat['dev'] !== $file['dev'] || $stat['ino'] !== $file['ino']) {
        fclose($stream);
        throw new RuntimeException('Backup file changed.');
    }
    if ($decoded && $file['gzip'] && !@stream_filter_append($stream, 'zlib.inflate', STREAM_FILTER_READ, ['window' => 31])) {
        fclose($stream);
        throw new RuntimeException('Cannot open compressed backup.');
    }
    return $stream;
}

function fourcmsBackupDigest(array $file): string
{
    $stream = fourcmsBackupOpen($file);
    try {
        $hash = hash_init('sha256');
        if (hash_update_stream($hash, $stream) !== $file['size']) {
            throw new RuntimeException('Backup file changed.');
        }
        return hash_final($hash);
    } finally {
        fclose($stream);
    }
}

function fourcmsBackupInventory(string $directory): array
{
    $files = [];
    foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $entry) {
        $file = fourcmsBackupFile($directory, $entry->getFilename());
        if ($file !== null) {
            $files[] = $file;
        }
    }
    usort($files, static fn (array $a, array $b): int => [$b['mtime'], $b['name']] <=> [$a['mtime'], $a['name']]);
    return $files;
}

function fourcmsBackupTables(): array
{
    $managed = [CATEGORIES_TABLE, COMMENTS_TABLE, GROUP_ACCESS_TABLE, GROUP_MATCH_TABLE, GROUPS_TABLE,
        IMAGES_TABLE, IMAGES_TEMP_TABLE, LIGHTBOXES_TABLE, POSTCARDS_TABLE, SESSIONS_TABLE, SESSIONVARS_TABLE,
        SETTINGS_TABLE, USERS_TABLE, WORDLIST_TABLE, WORDMATCH_TABLE, ...fourcmsBackupTagTables()];
    $result = fourcmsBackupQuery("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    $tables = [];
    foreach ($result->fetch_all(MYSQLI_NUM) as [$name]) {
        if (in_array($name, $managed, true)) {
            $tables[] = $name;
        }
    }
    sort($tables, SORT_STRING);
    return $tables;
}

const FOURCMS_BACKUP_HEADER = "# 4cms gallery database backup v1\n";
const FOURCMS_BACKUP_SIZE_LIMIT = 536870912;
const FOURCMS_BACKUP_LINE_LIMIT = 4194304;

function fourcmsBackupSyncPath(string $path): void
{
    $stream = @fopen($path, 'rb');
    if ($stream === false) {
        throw new RuntimeException('Cannot open backup storage for synchronization.');
    }
    try {
        if (!@fsync($stream)) {
            throw new RuntimeException('Cannot synchronize backup storage.');
        }
    } finally {
        fclose($stream);
    }
}

function fourcmsBackupWriteRows(array $tables, callable $write, bool $alreadyLocked): void
{
    $sources = array_map(static fn (string $physical): string => fourcmsBackupTableName($physical) . ' READ', $tables);
    if (!$alreadyLocked) {
        fourcmsBackupQuery('LOCK TABLES ' . implode(', ', $sources));
    }
    try {
        foreach ($tables as $logical => $physical) {
            $identifier = fourcmsBackupTableName($logical);
            $source = fourcmsBackupTableName($physical);
            [, $definition] = fourcmsBackupQuery("SHOW CREATE TABLE $source")->fetch_row();
            $definition = preg_replace('/\ACREATE TABLE `[a-z0-9_]+`/i', 'CREATE TABLE ' . $identifier, $definition, 1, $changes);
            if ($changes !== 1) {
                throw new RuntimeException('Cannot read the table definition.');
            }
            $write("\nDROP TABLE IF EXISTS $identifier;\n" . $definition . ";\n");
            $expected = (int) fourcmsBackupQuery("SELECT COUNT(*) FROM $source")->fetch_row()[0];
            $copied = 0;
            $rows = fourcmsBackupQuery("SELECT * FROM $source", mode: MYSQLI_USE_RESULT);
            try {
                $metadata = $rows->fetch_fields();
                $fields = array_map(static fn ($field): string => fourcmsBackupTableName($field->name), $metadata);
                $columns = implode(',', $fields);
                while ($row = $rows->fetch_row()) {
                    $values = array_map(static function (mixed $value, object $field): string {
                        if ($value === null) {
                            return 'NULL';
                        }
                        if ($field->charsetnr === 63 && $field->type === MYSQLI_TYPE_STRING) {
                            return "X'" . bin2hex($value) . "'";
                        }
                        return "'" . strtr((string) $value, ["\\" => "\\\\", "'" => "\\'", "\0" => "\\0",
                            "\n" => "\\n", "\r" => "\\r", "\x1a" => "\\Z"]) . "'";
                    }, $row, $metadata);
                    $statement = "INSERT INTO $identifier ($columns) VALUES (" . implode(',', $values) . ");\n";
                    if (strlen($statement) > FOURCMS_BACKUP_LINE_LIMIT) {
                        throw new RuntimeException('A backup row exceeds the supported size.');
                    }
                    $write($statement);
                    $copied++;
                }
            } finally {
                $rows->free();
            }
            if ($copied !== $expected) {
                throw new RuntimeException('The source table read did not finish.');
            }
        }
    } finally {
        if (!$alreadyLocked) {
            fourcmsBackupQuery('UNLOCK TABLES');
        }
    }
}

function fourcmsBackupWrite(string $directory, array $tables, bool $gzip, ?string $name = null, bool $alreadyLocked = false): string
{
    if ($gzip && !extension_loaded('zlib')) {
        throw new RuntimeException('Gzip is unavailable.');
    }
    $name ??= 'backup-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.sql' . ($gzip ? '.gz' : '');
    $temporary = $directory . '/.fourcms-writing-' . bin2hex(random_bytes(16));
    $stream = @fopen($temporary, 'xb');
    if ($stream === false) {
        throw new RuntimeException('Cannot open backup destination.');
    }
    try {
        if (!chmod($temporary, 0600)) {
            throw new RuntimeException('Cannot protect backup destination.');
        }
        if ($gzip && !stream_filter_append($stream, 'zlib.deflate', STREAM_FILTER_WRITE, ['window' => 31, 'level' => 6])) {
            throw new RuntimeException('Cannot start gzip compression.');
        }
        $hash = hash_init('sha256');
        $length = 0;
        $write = static function (string $contents) use ($stream, $hash, &$length): void {
            $length += strlen($contents);
            if ($length > FOURCMS_BACKUP_SIZE_LIMIT || @fwrite($stream, $contents) !== strlen($contents)) {
                throw new RuntimeException('The backup write did not finish.');
            }
            hash_update($hash, $contents);
        };
        $write(FOURCMS_BACKUP_HEADER);
        fourcmsBackupWriteRows($tables, $write, $alreadyLocked);
        $write('# 4cms end sha256 ' . hash_final(hash_copy($hash)) . "\n");
        if (!fflush($stream) || !fclose($stream)) {
            throw new RuntimeException('Cannot finish the backup file.');
        }
        $stream = null;
        $check = @fopen(($gzip ? 'compress.zlib://' : '') . $temporary, 'rb');
        if ($check === false) {
            throw new RuntimeException('Cannot verify the backup file.');
        }
        try {
            $checkHash = hash_init('sha256');
            if (hash_update_stream($checkHash, $check, $length + 1) !== $length
                || !hash_equals(hash_final($hash), hash_final($checkHash))) {
                throw new RuntimeException('The backup file could not be verified.');
            }
        } finally {
            fclose($check);
        }
        fourcmsBackupSyncPath($temporary);
        if (!@link($temporary, $directory . '/' . $name)) {
            throw new RuntimeException('Cannot publish the backup file.');
        }
        fourcmsBackupSyncPath($directory);
        return $name;
    } finally {
        if (is_resource($stream)) {
            fclose($stream);
        }
        @unlink($temporary);
    }
}
