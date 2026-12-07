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

function fourcmsTagSynonymsAvailable(): bool
{
    static $available;
    global $site_db;
    return $available ??= Fourcms\TagSchema\hasSynonyms($site_db->connection, trim(fourcmsTagTables()['tags'], '`'));
}

function fourcmsTagEffectiveId(string $alias): string
{
    return fourcmsTagSynonymsAvailable() ? "COALESCE($alias.main_tag_id, $alias.id)" : "$alias.id";
}

function fourcmsTagNameById(int $id): ?string
{
    $table = fourcmsTagTables()['tags'];
    $mainId = fourcmsTagEffectiveId('entry');
    $name = fourcmsTagsQuery("SELECT main.name FROM $table entry JOIN $table main ON main.id = $mainId WHERE entry.id = ?",
        [$id])->fetch_column();
    return is_string($name) ? $name : null;
}

function fourcmsTagIdByName(string $name, bool $synonymOnly = false): ?int
{
    $table = fourcmsTagTables()['tags'];
    $mainId = fourcmsTagEffectiveId('entry');
    if ($synonymOnly && !fourcmsTagSynonymsAvailable()) {
        return null;
    }
    $scope = $synonymOnly ? ', entry.main_tag_id' : '';
    $exact = fourcmsTagsQuery(
        "SELECT $mainId$scope FROM $table entry WHERE entry.name_hash = UNHEX(?) AND BINARY entry.name = BINARY ?",
        [hash('sha256', $name), $name],
    )->fetch_row();
    if ($exact !== null) {
        return !$synonymOnly || $exact[1] !== null ? fourcmsTagId($exact[0]) : null;
    }
    if (!$synonymOnly) {
        return null;
    }
    $matches = fourcmsTagsQuery("SELECT DISTINCT main_tag_id FROM $table WHERE main_tag_id IS NOT NULL
        AND BINARY LOWER(name) = BINARY LOWER(?) LIMIT 2", [$name])->fetch_all(MYSQLI_NUM);
    return count($matches) === 1 ? fourcmsTagId($matches[0][0]) : null;
}

function fourcmsTagSynonyms(int $id): array
{
    if (!fourcmsTagSynonymsAvailable()) {
        return [];
    }
    $table = fourcmsTagTables()['tags'];
    return array_column(fourcmsTagsQuery("SELECT name FROM $table WHERE main_tag_id = ? ORDER BY name, id",
        [$id])->fetch_all(MYSQLI_NUM), 0);
}

function fourcmsImageTags(int $imageId): array
{
    ['tags' => $tags, 'images' => $links] = fourcmsTagTables();
    $mainId = fourcmsTagEffectiveId('entry');
    return fourcmsTagsQuery(
        "SELECT main.id, main.name FROM $links l JOIN $tags entry ON entry.id = l.tag_id
         JOIN $tags main ON main.id = $mainId WHERE l.image_id = ?
         GROUP BY main.id, main.name ORDER BY MIN(l.position), main.id",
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
    $tags = fourcmsTagTables()['tags'];
    $primary = fourcmsTagEffectiveId('entry');
    $name = fourcmsTagsQuery("SELECT entry.name FROM $tags entry WHERE entry.id = ? AND $primary = entry.id",
        [$id])->fetch_column();
    return is_string($name) ? $name : throw new DomainException('missing');
}

function fourcmsTagsAdminList(string $query, string $sort, string $direction, int $page, bool $exact = false, string $usage = ''): array
{
    fourcmsTagRequireAdmin();
    ['tags' => $tags, 'images' => $links] = fourcmsTagTables();
    $condition = $query === '' ? '1 = 1' : 'INSTR(LOWER(t.name), LOWER(?)) > 0';
    $mainId = fourcmsTagEffectiveId('entry');
    $mainScope = fourcmsTagSynonymsAvailable() ? 't.main_tag_id IS NULL' : '1 = 1';
    if ($exact && $query !== '') {
        $condition = 'name_hash = UNHEX(?) AND BINARY t.name = BINARY ?';
    }
    $parameters = match (true) {
        $query === '' => [],
        $exact => [hash('sha256', $query), $query],
        default => [$query],
    };
    if ($query !== '' && fourcmsTagSynonymsAvailable() && !$exact) {
        $condition = "($condition OR EXISTS (SELECT 1 FROM $tags alias WHERE alias.main_tag_id = t.id
            AND INSTR(LOWER(alias.name), LOWER(?)) > 0))";
        $parameters[] = $query;
    }
    $condition = "$mainScope AND ($condition)";
    if ($usage !== '') {
        $condition .= ($usage === 'unused' ? ' AND NOT EXISTS' : ' AND EXISTS')
            . " (SELECT 1 FROM $links l JOIN $tags entry ON entry.id = l.tag_id WHERE $mainId = t.id)";
    }
    $total = (int) fourcmsTagsQuery("SELECT COUNT(*) FROM $tags t WHERE $condition", $parameters)->fetch_row()[0];
    $page = max(1, min($page, intdiv(max(0, $total - 1), 50) + 1));
    $direction = $direction === 'desc' ? 'DESC' : 'ASC';
    $order = $sort === 'usage' ? "`usage` $direction, t.name ASC" : "t.name $direction";
    $rows = fourcmsTagsQuery(
        "SELECT t.id, t.name, (SELECT COUNT(DISTINCT l.image_id) FROM $links l JOIN $tags entry ON entry.id = l.tag_id WHERE $mainId = t.id) AS `usage`
         FROM $tags t WHERE $condition ORDER BY $order, t.id ASC LIMIT 50 OFFSET ?",
        [...$parameters, ($page - 1) * 50],
    )->fetch_all(MYSQLI_ASSOC);
    return ['rows' => $rows, 'total' => $total, 'page' => $page];
}

function fourcmsTagValidatedName(string $name, bool $creating = false): string
{
    $name = fourcmsTagTrim($name);
    $format = $creating ? '/\A[^,\p{Cc}]{1,255}\z/u' : '/\A[^,\r\n\x00]+\z/u';
    if (strlen($name) > 65535 || !preg_match($format, $name)) {
        throw new DomainException($creating ? 'invalid_create' : 'invalid');
    }
    return $name;
}

function fourcmsTagsAdminCreate(string $name): string
{
    fourcmsTagRequireAdmin();
    $name = fourcmsTagValidatedName($name, true);
    $table = fourcmsTagTables()['tags'];
    try {
        fourcmsTagsQuery("INSERT INTO $table (name, name_hash) VALUES (?, UNHEX(?))", [$name, hash('sha256', $name)]);
    } catch (RuntimeException $exception) {
        if ($exception->getCode() === 1062) {
            throw new DomainException('conflict', 0, $exception);
        }
        throw $exception;
    }
    return $name;
}

function fourcmsTagsRenameState(int $id, string $name, bool $lock, bool $synonym = false): array
{
    $name = fourcmsTagValidatedName($name, $synonym);
    ['tags' => $tags, 'images' => $images, 'pending' => $pending] = fourcmsTagTables();
    $suffix = $lock ? ' FOR UPDATE' : '';
    $main = fourcmsTagEffectiveId('entry');
    $old = fourcmsTagsQuery("SELECT entry.name FROM $tags entry WHERE entry.id = ? AND $main = entry.id" . $suffix,
        [$id])->fetch_row()[0] ?? null;
    if ($old === null) {
        throw new DomainException('missing');
    }
    if ($old === $name) {
        throw new DomainException('invalid');
    }
    $source = fourcmsTagIdByName($name);
    $synonyms = [];
    if ($synonym && !fourcmsTagSynonymsAvailable()) {
        throw new DomainException('failure');
    }
    if ($source !== null) {
        if (!$synonym || $source === $id || fourcmsTagNameById($source) !== $name) {
            throw new DomainException('conflict');
        }
        $synonyms = fourcmsTagsQuery("SELECT id, name FROM $tags WHERE id = ? OR main_tag_id = ? ORDER BY id" . $suffix,
            [$source, $source])->fetch_all(MYSQLI_ASSOC);
    }
    if (!$synonym && fourcmsTagSynonymsAvailable()) {
        $synonyms = fourcmsTagsQuery("SELECT id, name FROM $tags WHERE main_tag_id = ? ORDER BY id" . $suffix,
            [$id])->fetch_all(MYSQLI_ASSOC);
    }
    $entries = array_column($synonyms, 'id');
    if (!$synonym) {
        $entries[] = $id;
    }
    $assignments = $associationState = [];
    foreach ([$images, $pending] as $links) {
        $records = $entries === [] ? [] : fourcmsTagsQuery(
            "SELECT image_id, tag_id FROM $links WHERE tag_id IN (" . implode(',', array_fill(0, count($entries), '?'))
                . ") ORDER BY image_id, tag_id" . $suffix,
            $entries,
        )->fetch_all(MYSQLI_ASSOC);
        $associationState[] = $records;
        $assignments[] = array_values(array_unique(array_column($records, 'image_id')));
    }
    $revision = hash('sha256', serialize([$id, $old, $name, $associationState, $synonym, $synonyms]));
    return [
        'id' => $id,
        'old' => $old,
        'new' => $name,
        'published' => count($assignments[0]),
        'pending' => count($assignments[1]),
        'revision' => $revision,
        'assignments' => $assignments,
        'synonyms' => $synonyms,
    ];
}

function fourcmsTagsAdminRenamePreview(int $id, string $name, bool $synonym = false): array
{
    fourcmsTagRequireAdmin();
    $state = fourcmsTagsRenameState($id, $name, false, $synonym);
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

function fourcmsTagsAdminRename(int $id, string $name, string $revision, bool $synonym = false): array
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
        $state = fourcmsTagsRenameState($id, $name, true, $synonym);
        if (!hash_equals($state['revision'], $revision)) {
            throw new DomainException('stale');
        }
        $tags = fourcmsTagTables()['tags'];
        $name = $state['new'];
        if (!$synonym) {
            fourcmsTagsQuery("UPDATE $tags SET name = ?, name_hash = UNHEX(?) WHERE id = ?", [$name, hash('sha256', $name), $id]);
        } elseif ($state['synonyms'] === []) {
            fourcmsTagsQuery("INSERT INTO $tags (name, name_hash, main_tag_id) VALUES (?, UNHEX(?), ?)",
                [$name, hash('sha256', $name), $id]);
        } else {
            foreach ($state['synonyms'] as $entry) {
                fourcmsTagsQuery("UPDATE $tags SET main_tag_id = ? WHERE id = ?", [$id, $entry['id']]);
            }
        }
        $names = array_column($state['synonyms'], 'name');
        foreach ([IMAGES_TABLE, IMAGES_TEMP_TABLE] as $index => $table) {
            foreach ($state['assignments'][$index] as $imageId) {
                $row = fourcmsTagsQuery("SELECT * FROM $table WHERE image_id = ? FOR UPDATE", [$imageId])->fetch_assoc();
                if ($row === null) {
                    throw new DomainException('stale');
                }
                $rewritten = $row['image_keywords'];
                if (!$synonym && $state['synonyms'] === []) {
                    $rewritten = fourcmsTagsReplaceName($rewritten, $state['old'], $name);
                } else {
                    $canonical = $synonym ? $state['old'] : $name;
                    $tokens = preg_split('/([,\r\n])/', $rewritten, flags: PREG_SPLIT_DELIM_CAPTURE);
                    $count = count($tokens);
                    $parts = [];
                    $separator = '';
                    $seenMain = false;
                    // A duplicate is dropped together with the separator before it, so merged
                    // keywords never keep an empty entry such as "Main," or "Main,,Other".
                    for ($position = 0; $position < $count; $position += 2) {
                        $label = fourcmsTagTrim($tokens[$position]);
                        if ($label === $state['old'] || in_array($label, $names, true)) {
                            if ($seenMain) {
                                continue;
                            }
                            $label = $canonical;
                            $seenMain = true;
                        }
                        $parts[] = ($parts === [] ? '' : $separator) . $label;
                        $separator = $tokens[$position + 1] ?? '';
                    }
                    $rewritten = implode('', $parts);
                }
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
        unset($state['assignments'], $state['synonyms']);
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
