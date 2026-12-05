<?php

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsTagTables(): array
{
    require_once ROOT_PATH . 'includes/fourcms-tag-schema.php';
    $prefix = substr(IMAGES_TABLE, 0, -strlen('images'));
    return [
        'tags' => '`' . Fourcms\TagSchema\table($prefix, 'fourcms_tags') . '`',
        'images' => '`' . Fourcms\TagSchema\table($prefix, 'fourcms_image_tags') . '`',
        'pending' => '`' . Fourcms\TagSchema\table($prefix, 'fourcms_pending_image_tags') . '`',
    ];
}

function fourcmsTagsQuery(string $sql, array $parameters = []): mysqli_result|bool
{
    global $site_db;
    $result = $site_db->connection->execute_query($sql, $parameters);
    if ($result === false) {
        throw new RuntimeException('4cms tag query failed.', $site_db->connection->errno);
    }
    return $result;
}

function fourcmsTagsAvailable(): bool
{
    static $available;
    if ($available === null) {
        $tables = array_map(static fn(string $table): string => trim($table, '`'), fourcmsTagTables());
        $tablesReady = (int) fourcmsTagsQuery(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?)',
            array_values($tables),
        )->fetch_row()[0] === 3;
        $available = $tablesReady && fourcmsTagsQuery(
            'SELECT setting_value FROM ' . SETTINGS_TABLE . ' WHERE setting_name = ?',
            [Fourcms\TagSchema\STATE_KEY],
        )->fetch_column() === 'ready';
    }
    return $available;
}

function fourcmsTagId(mixed $value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
}

function fourcmsTagTrim(string $name): string
{
    return preg_replace('/(*UCP)\A[[:space:]]+|[[:space:]]+\z/u', '', $name) ?? trim($name);
}

function fourcmsTagNameById(int $id): ?string
{
    $table = fourcmsTagTables()['tags'];
    return fourcmsTagsQuery("SELECT name FROM $table WHERE id = ?", [$id])->fetch_row()[0] ?? null;
}

function fourcmsTagIdByName(string $name): ?int
{
    $table = fourcmsTagTables()['tags'];
    return fourcmsTagId(fourcmsTagsQuery(
        "SELECT id FROM $table WHERE name_hash = UNHEX(?) AND BINARY name = BINARY ?",
        [hash('sha256', $name), $name],
    )->fetch_row()[0] ?? null);
}

function fourcmsImageTags(int $imageId): array
{
    ['tags' => $tags, 'images' => $links] = fourcmsTagTables();
    return fourcmsTagsQuery(
        "SELECT t.id, t.name FROM $links l JOIN $tags t ON t.id = l.tag_id WHERE l.image_id = ? ORDER BY l.position, t.id",
        [$imageId],
    )->fetch_all(MYSQLI_ASSOC);
}

function fourcmsTagRequireAdmin(): void
{
    if (!defined('IN_CP') || !fourcmsTagsAvailable()) {
        throw new RuntimeException('The 4cms tag catalogue is unavailable.');
    }
}

function fourcmsTagsAdminName(int $id): string
{
    fourcmsTagRequireAdmin();
    return fourcmsTagNameById($id) ?? throw new DomainException('missing');
}

function fourcmsTagsAdminList(string $query, string $sort, string $direction, int $page, bool $exact = false, string $usage = ''): array
{
    fourcmsTagRequireAdmin();
    ['tags' => $tags, 'images' => $links] = fourcmsTagTables();
    $condition = $query === '' ? '1 = 1' : 'INSTR(LOWER(t.name), LOWER(?)) > 0';
    if ($exact && $query !== '') {
        $condition = 'name_hash = UNHEX(?) AND BINARY t.name = BINARY ?';
    }
    $parameters = match (true) {
        $query === '' => [],
        $exact => [hash('sha256', $query), $query],
        default => [$query],
    };
    if ($usage !== '') {
        $condition .= ($usage === 'unused' ? ' AND NOT EXISTS' : ' AND EXISTS')
            . " (SELECT 1 FROM $links l WHERE l.tag_id = t.id)";
    }
    $total = (int) fourcmsTagsQuery("SELECT COUNT(*) FROM $tags t WHERE $condition", $parameters)->fetch_row()[0];
    $page = max(1, min($page, intdiv(max(0, $total - 1), 50) + 1));
    $direction = $direction === 'desc' ? 'DESC' : 'ASC';
    $order = $sort === 'usage' ? "`usage` $direction, t.name ASC" : "t.name $direction";
    $rows = fourcmsTagsQuery(
        "SELECT t.id, t.name, (SELECT COUNT(*) FROM $links l WHERE l.tag_id = t.id) AS `usage`
         FROM $tags t WHERE $condition ORDER BY $order, t.id ASC LIMIT 50 OFFSET ?",
        [...$parameters, ($page - 1) * 50],
    )->fetch_all(MYSQLI_ASSOC);
    return ['rows' => $rows, 'total' => $total, 'page' => $page];
}

function fourcmsTagValidatedName(string $name): string
{
    $name = fourcmsTagTrim($name);
    if ($name === '' || strlen($name) > 65535 || !preg_match('/\A[^,\r\n\x00]+\z/u', $name)) {
        throw new DomainException('invalid');
    }
    return $name;
}

function fourcmsTagsAdminCreate(string $name): array
{
    fourcmsTagRequireAdmin();
    $name = fourcmsTagValidatedName($name);
    if (!preg_match('/\A[^\p{Cc}]{1,255}\z/u', $name)) {
        throw new DomainException('invalid_create');
    }

    global $site_db;
    $table = fourcmsTagTables()['tags'];
    try {
        fourcmsTagsQuery("INSERT INTO $table (name, name_hash) VALUES (?, UNHEX(?))", [$name, hash('sha256', $name)]);
    } catch (RuntimeException $exception) {
        if ($exception->getCode() === 1062) {
            throw new DomainException('conflict', 0, $exception);
        }
        throw $exception;
    }
    return ['id' => (int) $site_db->connection->insert_id, 'new' => $name];
}

function fourcmsTagsRenameState(int $id, string $name, bool $lock): array
{
    $name = fourcmsTagValidatedName($name);
    ['tags' => $tags, 'images' => $images, 'pending' => $pending] = fourcmsTagTables();
    $suffix = $lock ? ' FOR UPDATE' : '';
    $old = fourcmsTagsQuery("SELECT name FROM $tags WHERE id = ?" . $suffix, [$id])->fetch_row()[0] ?? null;
    if ($old === null) {
        throw new DomainException('missing');
    }
    if ($old === $name) {
        throw new DomainException('invalid');
    }
    if (fourcmsTagIdByName($name) !== null) {
        throw new DomainException('conflict');
    }
    $assignments = [];
    foreach ([$images, $pending] as $links) {
        $assignments[] = array_column(fourcmsTagsQuery(
            "SELECT image_id FROM $links WHERE tag_id = ? ORDER BY image_id" . $suffix,
            [$id],
        )->fetch_all(MYSQLI_ASSOC), 'image_id');
    }
    $revision = hash('sha256', serialize([$id, $old, $name, $assignments]));
    return [
        'id' => $id,
        'old' => $old,
        'new' => $name,
        'published' => count($assignments[0]),
        'pending' => count($assignments[1]),
        'revision' => $revision,
        'assignments' => $assignments,
    ];
}

function fourcmsTagsAdminRenamePreview(int $id, string $name): array
{
    fourcmsTagRequireAdmin();
    $state = fourcmsTagsRenameState($id, $name, false);
    unset($state['assignments']);
    return $state;
}

function fourcmsTagsReplaceName(string $csv, string $previous, string $name): string
{
    $tokens = preg_split('/([,\r\n])/', $csv, flags: PREG_SPLIT_DELIM_CAPTURE);
    foreach ($tokens as $index => &$token) {
        if ($index % 2 === 0 && fourcmsTagTrim($token) === $previous) {
            $token = $name;
        }
    }
    unset($token);
    return implode('', $tokens);
}

function fourcmsTagsAdminRename(int $id, string $name, string $revision): array
{
    global $site_db, $search_match_fields, $search_index_types;
    fourcmsTagRequireAdmin();
    require_once ROOT_PATH . 'includes/search_utils.php';
    require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
    $writeLock = fourcmsCategoryWriteLock();
    if ($writeLock === null) {
        throw new DomainException('busy');
    }
    $db = $site_db->connection;
    $driver = new mysqli_driver();
    $report = $driver->report_mode;
    $driver->report_mode = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;
    try {
        $db->begin_transaction();
        $state = fourcmsTagsRenameState($id, $name, true);
        if (!hash_equals($state['revision'], $revision)) {
            throw new DomainException('stale');
        }
        $tags = fourcmsTagTables()['tags'];
        $name = $state['new'];
        fourcmsTagsQuery("UPDATE $tags SET name = ?, name_hash = UNHEX(?) WHERE id = ?", [$name, hash('sha256', $name), $id]);
        foreach ([IMAGES_TABLE, IMAGES_TEMP_TABLE] as $index => $table) {
            foreach ($state['assignments'][$index] as $imageId) {
                $row = fourcmsTagsQuery("SELECT * FROM $table WHERE image_id = ? FOR UPDATE", [$imageId])->fetch_assoc();
                if ($row === null) {
                    throw new DomainException('stale');
                }
                $rewritten = fourcmsTagsReplaceName($row['image_keywords'], $state['old'], $name);
                if ($rewritten === $row['image_keywords']) {
                    throw new DomainException('stale');
                }
                if (strlen($rewritten) > 65535) {
                    throw new DomainException('invalid');
                }
                $row['image_keywords'] = $rewritten;
                fourcmsTagsQuery("UPDATE $table SET image_keywords = ? WHERE image_id = ?", [$rewritten, $imageId]);
                if ($index === 0) {
                    fourcmsTagsQuery('DELETE FROM ' . WORDMATCH_TABLE . ' WHERE image_id = ?', [$imageId]);
                    add_searchwords($imageId, array_intersect_key($row, $search_match_fields));
                }
            }
        }
        $db->commit();
        unset($state['assignments']);
        return $state;
    } catch (Throwable $error) {
        $db->rollback();
        if ($error instanceof mysqli_sql_exception && $error->getCode() === 1062) {
            throw new DomainException('conflict', previous: $error);
        }
        throw $error;
    } finally {
        $driver->report_mode = $report;
        fourcmsUploadCategoryRelease($writeLock);
    }
}
