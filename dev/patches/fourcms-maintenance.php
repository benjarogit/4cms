<?php

// Planned maintenance jobs: one registry, one lock, one record per job.
// Fresh installations only; the table is created on first use.

if (!defined('ROOT_PATH') || !defined('IMAGES_TABLE')) {
    http_response_code(404);
    exit;
}

function fourcmsMaintenanceTable(): string
{
    global $table_prefix;
    return ($table_prefix ?? '4images_') . 'fourcms_jobs';
}

function fourcmsMaintenanceQuery(string $sql, array $parameters = []): mysqli_result|bool
{
    global $site_db;
    return $site_db->connection->execute_query($sql, $parameters);
}

function fourcmsMaintenanceSchema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    $table = fourcmsMaintenanceTable();
    fourcmsMaintenanceQuery("CREATE TABLE IF NOT EXISTS $table (
        name VARCHAR(64) NOT NULL,
        interval_seconds INT UNSIGNED NOT NULL DEFAULT 86400,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        last_run INT UNSIGNED NULL,
        next_run INT UNSIGNED NULL,
        last_status VARCHAR(16) NULL,
        last_duration INT UNSIGNED NULL,
        last_message VARCHAR(255) NULL,
        state TEXT NULL,
        PRIMARY KEY (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_520_ci COMMENT='4cms maintenance jobs'");
    try {
        fourcmsMaintenanceQuery("ALTER TABLE $table ADD COLUMN IF NOT EXISTS state TEXT NULL");
    } catch (Throwable) {
        // Older development tables may predate the cursor column.
    }
    foreach (fourcmsMaintenanceJobs() as $name => $job) {
        fourcmsMaintenanceQuery("INSERT IGNORE INTO $table (name, interval_seconds, enabled) VALUES (?, ?, 1)",
            [$name, $job['interval']]);
    }
    $ready = true;
}

function fourcmsMaintenanceJobs(): array
{
    return [
        'searchindex' => [
            'group' => 'search',
            'label' => ['deutsch' => 'Suchindex neu aufbauen', 'spanish' => 'Recrear el índice de búsqueda',
                'default' => 'Rebuild search index'],
            'interval' => 604800,
            'run' => 'fourcmsMaintenanceSearchIndex',
        ],
        'comments' => [
            'label' => ['deutsch' => 'Kommentarzähler aktualisieren', 'spanish' => 'Actualizar contadores de comentarios',
                'default' => 'Refresh comment counters'],
            'group' => 'content',
            'interval' => 86400,
            'run' => 'fourcmsMaintenanceComments',
        ],
        'cache' => [
            'label' => ['deutsch' => 'Cache leeren', 'spanish' => 'Vaciar la caché', 'default' => 'Clear cache'],
            'group' => 'system',
            'interval' => 604800,
            'run' => 'fourcmsMaintenanceCache',
        ],
    ];
}

function fourcmsMaintenanceLabel(array $job): string
{
    global $config;
    return $job['label'][$config['language_dir'] ?? ''] ?? $job['label']['default'];
}

function fourcmsMaintenanceToken(bool $regenerate = false): string
{
    global $config;
    $name = 'fourcms_cron_token';
    if (!$regenerate) {
        $row = fourcmsMaintenanceQuery('SELECT setting_value FROM ' . SETTINGS_TABLE . ' WHERE setting_name = ?', [$name])->fetch_row();
        if (is_array($row) && is_string($row[0]) && preg_match('/\A[a-f0-9]{48}\z/', $row[0])) {
            return $row[0];
        }
    }
    $token = bin2hex(random_bytes(24));
    fourcmsMaintenanceQuery('INSERT INTO ' . SETTINGS_TABLE . ' (setting_name, setting_value) VALUES (?, ?)'
        . ' ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$name, $token]);
    return $token;
}

function fourcmsMaintenanceComments(): array
{
    $result = fourcmsMaintenanceQuery('UPDATE ' . IMAGES_TABLE . ' i SET i.image_comments = ('
        . 'SELECT COUNT(*) FROM ' . COMMENTS_TABLE . ' c WHERE c.image_id = i.image_id)');
    return ['changed' => $result === false ? 0 : mysqli_affected_rows($GLOBALS['site_db']->connection)];
}

function fourcmsMaintenanceCache(): array
{
    $directory = defined('CACHE_PATH') ? CACHE_PATH : ROOT_PATH . 'cache/';
    $removed = 0;
    foreach (glob(rtrim($directory, '/') . '/*') ?: [] as $path) {
        if (is_file($path) && @unlink($path)) {
            $removed++;
        }
    }
    return ['removed' => $removed];
}

function fourcmsMaintenanceSearchIndex(): array
{
    require_once ROOT_PATH . 'includes/search_utils.php';
    global $search_match_fields, $search_index_types;
    if (!is_array($search_match_fields)) {
        $search_match_fields = ['image_name' => 'name_match', 'image_description' => 'desc_match',
            'image_keywords' => 'keys_match'];
        $GLOBALS['search_match_fields'] = $search_match_fields;
    }
    if (!is_array($search_index_types)) {
        $search_index_types = ['image_name' => 'fulltext', 'image_description' => 'fulltext',
            'image_keywords' => 'keywords'];
        $GLOBALS['search_index_types'] = $search_index_types;
    }

    $table = fourcmsMaintenanceTable();
    $row = fourcmsMaintenanceQuery("SELECT state FROM $table WHERE name = 'searchindex'")->fetch_assoc();
    $state = is_array($row) && is_string($row['state'] ?? null) ? json_decode($row['state'], true) : null;
    $after = 0;
    if (!is_array($state)) {
        // A fresh run rebuilds the whole keyword index from scratch.
        fourcmsMaintenanceQuery('DELETE FROM ' . WORDMATCH_TABLE);
    } else {
        $after = (int) ($state['after'] ?? 0);
    }
    $images = fourcmsMaintenanceQuery('SELECT * FROM ' . IMAGES_TABLE . ' WHERE image_id > ? ORDER BY image_id LIMIT 200',
        [$after])->fetch_all(MYSQLI_ASSOC);
    foreach ($images as $image) {
        $id = (int) $image['image_id'];
        fourcmsMaintenanceQuery('DELETE FROM ' . WORDMATCH_TABLE . ' WHERE image_id = ?', [$id]);
        add_searchwords($id, array_intersect_key($image, $search_match_fields));
        $after = $id;
    }
    $more = fourcmsMaintenanceQuery('SELECT 1 FROM ' . IMAGES_TABLE . ' WHERE image_id > ? LIMIT 1', [$after])->fetch_row() !== null;
    fourcmsMaintenanceQuery("UPDATE $table SET state = ? WHERE name = 'searchindex'",
        [$more ? json_encode(['after' => $after]) : null]);
    return ['indexed' => count($images), 'continue' => $more];
}

function fourcmsMaintenanceRun(string $name, bool $force = false): array
{
    fourcmsMaintenanceSchema();
    $jobs = fourcmsMaintenanceJobs();
    if (!isset($jobs[$name])) {
        return ['ok' => false, 'message' => 'unknown'];
    }
    $table = fourcmsMaintenanceTable();
    $row = fourcmsMaintenanceQuery("SELECT * FROM $table WHERE name = ?", [$name])->fetch_assoc();
    if ($row === null) {
        return ['ok' => false, 'message' => 'unknown'];
    }
    $now = time();
    if (!$force && (!$row['enabled'] || ($row['next_run'] !== null && (int) $row['next_run'] > $now))) {
        return ['ok' => false, 'message' => 'not-due'];
    }
    $lock = fourcmsMaintenanceQuery('SELECT GET_LOCK(?, 0)', ['4cms:jobs']);
    if ((int) ($lock->fetch_row()[0] ?? 0) !== 1) {
        return ['ok' => false, 'message' => 'busy'];
    }
    $started = microtime(true);
    try {
        $result = ($jobs[$name]['run'])();
        $duration = (int) round((microtime(true) - $started) * 1000);
        $continue = !empty($result['continue']);
        $message = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        fourcmsMaintenanceQuery("UPDATE $table SET last_run = ?, next_run = ?, last_status = 'ok',"
            . ' last_duration = ?, last_message = ? WHERE name = ?',
            [$now, $continue ? $now : $now + (int) $row['interval_seconds'], $duration, $message, $name]);
        return ['ok' => true, 'message' => $message, 'duration' => $duration];
    } catch (Throwable $error) {
        $duration = (int) round((microtime(true) - $started) * 1000);
        fourcmsMaintenanceQuery("UPDATE $table SET last_run = ?, next_run = ?, last_status = 'error',"
            . ' last_duration = ?, last_message = ? WHERE name = ?',
            [$now, $now + (int) $row['interval_seconds'], $duration, substr($error->getMessage(), 0, 250), $name]);
        return ['ok' => false, 'message' => 'error'];
    } finally {
        fourcmsMaintenanceQuery('SELECT RELEASE_LOCK(?)', ['4cms:jobs']);
    }
}

function fourcmsMaintenanceDue(int $limit = 3): array
{
    fourcmsMaintenanceSchema();
    $now = time();
    $rows = fourcmsMaintenanceQuery('SELECT name FROM ' . fourcmsMaintenanceTable()
        . ' WHERE enabled = 1 AND (next_run IS NULL OR next_run <= ?) ORDER BY COALESCE(next_run, 0), name LIMIT ' . max(1, $limit),
        [$now])->fetch_all(MYSQLI_NUM);
    return array_column($rows, 0);
}
