<?php

declare(strict_types=1);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

define('ROOT_PATH', '/fixture/');
require ROOT_PATH . 'db_mysqli.php';
require ROOT_PATH . 'db_utils.php';

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function scalar(mysqli $connection, string $sql, array $params = []): mixed
{
    return $connection->execute_query($sql, $params)->fetch_row()[0] ?? null;
}

$legacy = new Db('127.0.0.1', 'fourcms', getenv('FOURCMS_FIXTURE_PASSWORD'), 'fresh_schema');
$db = $legacy->connection;
check($db->character_set_name() === 'utf8mb4', 'MySQLi driver did not negotiate utf8mb4.');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
check(scalar($db, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()") === 0,
    'The fixture database must be empty.');

$sql = file_get_contents(ROOT_PATH . 'mysqli_default.sql');
foreach (split_sql_dump(str_replace('4images_', 'fixture_', $sql)) as $statement) {
    check(!preg_match('/^DROP\s/i', $statement), 'Fresh schema contains a destructive statement.');
    check($db->query($statement) === true && $db->warning_count === 0, 'Schema statement failed or emitted a warning.');
}

$tableSql = 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()';
check(scalar($db, $tableSql) === 16, 'Wrong table count.');
check(scalar($db, $tableSql . " AND TABLE_COLLATION = 'utf8mb4_unicode_520_ci'") === 16,
    'Some tables did not use the explicit Unicode collation.');
check(scalar($db, $tableSql . " AND ENGINE = 'InnoDB' AND ROW_FORMAT = 'Dynamic'") === 3,
    'Expected three InnoDB tables with dynamic row format.');
check(scalar($db, $tableSql . " AND TABLE_NAME = 'fixture_sessions' AND ENGINE = 'MEMORY'") === 1,
    'Expected the original MEMORY engine for sessions.');
check(scalar($db, "SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fixture_users'
      AND COLUMN_NAME = 'user_language'") === 1,
    'Member language preference column is missing.');
$db->execute_query("INSERT INTO fixture_users (user_id,user_name) VALUES (2,?)", ['Language default fixture']);
check(scalar($db, 'SELECT user_language FROM fixture_users WHERE user_id = 2') === '',
    'Member language preference did not default to no saved choice.');
$db->execute_query('DELETE FROM fixture_users WHERE user_id = 2');
check(scalar($db, "SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fixture_pages'
      AND INDEX_NAME = 'page_slug' AND NON_UNIQUE = 0 AND SUB_PART IS NULL") === 1,
    'Pages slug is not protected by a full unique index.');
check(scalar($db, 'SELECT COUNT(*) FROM fixture_pages') === 0, 'Fresh Pages table must be empty.');

$indexes = "SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND SUB_PART IS NULL
      AND ((TABLE_NAME = 'fixture_settings' AND INDEX_NAME = 'PRIMARY' AND COLUMN_NAME = 'setting_name')
        OR (TABLE_NAME = 'fixture_users' AND INDEX_NAME = 'user_name' AND COLUMN_NAME = 'user_name'))";
check(scalar($db, $indexes) === 2, 'The long indexes were not preserved at full length.');
check(scalar($db, 'SELECT COUNT(*) FROM fixture_users') === 2, 'Expected legacy seed accounts.');

$key = str_repeat('🖼', 255);
$value = 'Berlin · Grüße · 日本 · 😀';
$db->execute_query('INSERT INTO fixture_settings (setting_name, setting_value) VALUES (?, ?)', [$key, $value]);
check(scalar($db, 'SELECT setting_value FROM fixture_settings WHERE setting_name = ?', [$key]) === $value,
    'Four-byte setting did not round-trip.');
$db->execute_query('INSERT INTO fixture_wordlist (word_text) VALUES (?), (?)', ['😀', '😁']);
check(scalar($db, 'SELECT COUNT(*) FROM fixture_wordlist WHERE word_text = ?', ['😀']) === 1,
    'Unicode collation merged two distinct supplementary characters.');
$db->execute_query("UPDATE fixture_users SET user_name = ? WHERE user_id = 1", ['Test 😀']);
check(scalar($db, 'SELECT user_id FROM fixture_users WHERE user_name = ?', ['TEST 😀']) === 1
    && scalar($db, 'SELECT user_id FROM fixture_users WHERE user_name = ?', ['TEST 😁']) === null,
    'The username comparison lost case insensitivity or supplementary-character distinctions.');

printf("PHP %s / MariaDB %s: 16 tables, Pages/user-language schema, full indexes and four-byte Unicode checks passed.\n",
    PHP_VERSION, $db->server_info);
