<?php

if (!defined('FOURCMS_SETUP_ENTRY')) {
    http_response_code(404);
    exit;
}

const FOURCMS_SETUP_SCHEMA = 'c12e65eda0466177e6949d41d9b90360ed0b1ebd51a9a0bbbfbea4e4e59f07a4';
const FOURCMS_SETUP_TABLES = [
    'categories', 'comments', 'groupaccess', 'groupmatch', 'groups', 'images', 'images_temp', 'lightboxes', 'pages',
    'postcards', 'sessions', 'sessionvars', 'settings', 'users', 'wordlist', 'wordmatch',
];

final class FourcmsSetupFailure extends RuntimeException
{
    public function __construct(public readonly string $issue, public readonly string $phase = '')
    {
        parent::__construct($issue);
    }
}

function fourcmsSetupSchema(): ?string
{
    $path = FOURCMS_SETUP_ROOT . '/data/database/default/mysqli_default.sql';
    if (!is_file($path) || is_link($path)) {
        return null;
    }
    $schema = @file_get_contents($path, false, null, 0, 262145);
    return is_string($schema) && hash_equals(FOURCMS_SETUP_SCHEMA, hash('sha256', $schema)) ? $schema : null;
}

function fourcmsSetupConfigExists(): bool
{
    $path = FOURCMS_SETUP_ROOT . '/config.php';
    clearstatcache(true, $path);
    return file_exists($path) || is_link($path);
}

function fourcmsSetupStageDirectory(): ?string
{
    $path = getenv('FOURCMS_SETUP_CONFIG_STAGE');
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if (!$path || !str_starts_with($path, DIRECTORY_SEPARATOR) || !$documentRoot || $documentRoot === DIRECTORY_SEPARATOR) {
        return null;
    }
    $directory = realpath($path);
    if ($directory === false || is_link($path) || !is_dir($directory) || !is_writable($directory)
        || !is_writable(FOURCMS_SETUP_ROOT) || (@fileperms($directory) & 0777) !== 0700) {
        return null;
    }
    foreach ([$documentRoot, FOURCMS_SETUP_ROOT] as $public) {
        if ($directory === $public || str_starts_with($directory, $public . DIRECTORY_SEPARATOR)) {
            return null;
        }
    }
    return $directory;
}

function fourcmsSetupConfigStage(string $directory, #[SensitiveParameter] string $content): string
{
    $path = $directory . '/.fourcms-config-' . bin2hex(random_bytes(16));
    $mask = umask(0077);
    try {
        $handle = @fopen($path, 'xb');
    } finally {
        umask($mask);
    }
    if ($handle === false) {
        throw new FourcmsSetupFailure('config');
    }
    $valid = false;
    try {
        $stat = fstat($handle);
        $valid = $stat !== false && ($stat['mode'] & 0777) === 0600
            && fwrite($handle, $content) === strlen($content) && fflush($handle) && fsync($handle);
    } finally {
        $valid = fclose($handle) && $valid;
        if (!$valid) {
            @unlink($path);
        }
    }
    if (!$valid || @hash_file('sha256', $path) !== hash('sha256', $content)) {
        @unlink($path);
        throw new FourcmsSetupFailure('config');
    }
    return $path;
}

function fourcmsSetupCanPublish(string $directory): bool
{
    try {
        $staged = fourcmsSetupConfigStage($directory, "<?php\n");
    } catch (FourcmsSetupFailure) {
        return false;
    }
    $link = FOURCMS_SETUP_ROOT . '/' . basename($staged) . '.php';
    $linked = false;
    try {
        $linked = @link($staged, $link);
        return $linked && @file_get_contents($link) === "<?php\n";
    } finally {
        if ($linked) {
            @unlink($link);
        }
        @unlink($staged);
    }
}

function fourcmsSetupHost(array $values): string
{
    // Use the same host representation in preflight and the installed DB adapter.
    $host = $values['db_host'];
    return $values['db_port'] === '' ? $host : ($host === 'localhost' ? '127.0.0.1' : $host) . ':' . $values['db_port'];
}

function fourcmsSetupConnect(array $values, #[SensitiveParameter] string $password): mysqli
{
    try {
        $db = mysqli_init();
        if ($db === false || !$db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5)
            || !$db->real_connect(fourcmsSetupHost($values), $values['db_user'], $password, $values['db_name'])
            || !$db->set_charset('utf8mb4')) {
            throw new FourcmsSetupFailure('connection');
        }
        $collation = $db->query("SELECT COUNT(*) FROM information_schema.COLLATIONS
            WHERE COLLATION_NAME = 'utf8mb4_unicode_520_ci'")->fetch_column();
        $engines = $db->query("SELECT COUNT(*) FROM information_schema.ENGINES
            WHERE ENGINE IN ('InnoDB','MyISAM','MEMORY') AND SUPPORT IN ('YES','DEFAULT')")->fetch_column();
        if ((int) $collation !== 1 || (int) $engines !== 3) {
            $db->close();
            throw new FourcmsSetupFailure('database');
        }
        return $db;
    } catch (mysqli_sql_exception|ValueError) {
        throw new FourcmsSetupFailure('connection');
    }
}

function fourcmsSetupTables(mysqli $db, string $prefix): array
{
    $tables = [];
    foreach ($db->query('SHOW FULL TABLES')->fetch_all(MYSQLI_NUM) as [$table, $type]) {
        if (str_starts_with(strtolower($table), strtolower($prefix))) {
            $tables[$table] = $type;
        }
    }
    ksort($tables, SORT_STRING);
    return $tables;
}

function fourcmsSetupStatements(string $schema, string $prefix): array
{
    $commentsRemoved = preg_replace('/^#.*(?:\R|\z)/m', '', $schema);
    $commands = $expected = [];
    foreach (preg_split('/;\h*(?:\R|\z)/', $commentsRemoved, -1, PREG_SPLIT_NO_EMPTY) as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        if (!preg_match('/\A(CREATE TABLE|INSERT INTO) 4images_([a-z_]+)\b/', $statement, $match)
            || !in_array($match[2], FOURCMS_SETUP_TABLES, true)) {
            throw new FourcmsSetupFailure('requirements');
        }
        $table = $prefix . $match[2];
        if ($match[1] === 'CREATE TABLE') {
            if (isset($expected[$table]) || !preg_match('/\bENGINE=([a-z]+)\b/i', $statement, $engine)) {
                throw new FourcmsSetupFailure('requirements');
            }
            $indexes = [];
            preg_match_all('/^\h*(PRIMARY KEY|(?:UNIQUE )?KEY\h+([a-z_]+))\h*\(([^\r\n]+)\)\h*,?$/mi', $statement, $keys, PREG_SET_ORDER);
            foreach ($keys as $key) {
                $name = $key[2] === '' ? 'PRIMARY' : $key[2];
                $unique = $name === 'PRIMARY' || str_starts_with($key[1], 'UNIQUE');
                foreach (explode(',', $key[3]) as $index => $column) {
                    $column = trim($column);
                    if (!preg_match('/\A([a-z_]+)(?:\(([0-9]+)\))?\z/i', $column, $parts)) {
                        throw new FourcmsSetupFailure('requirements');
                    }
                    $indexes[$name][$index + 1] = [$parts[1], isset($parts[2]) ? (int) $parts[2] : null, (int) !$unique];
                }
            }
            ksort($indexes, SORT_STRING);
            $expected[$table] = [strtoupper($engine[1]) === 'HEAP' ? 'MEMORY' : strtoupper($engine[1]), $indexes];
        } elseif ($match[2] === 'users') {
            // Never install the stock credentials, even transiently during a failed setup.
            continue;
        }
        $commands[] = $match[1] . ' `' . $table . '`' . substr($statement, strlen($match[0]));
    }
    if (count($expected) !== count(FOURCMS_SETUP_TABLES)) {
        throw new FourcmsSetupFailure('requirements');
    }
    ksort($expected, SORT_STRING);
    return [$commands, $expected];
}

function fourcmsSetupVerify(mysqli $db, array $expected): void
{
    foreach ($expected as $table => [$engine, $indexes]) {
        $meta = $db->execute_query('SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND BINARY TABLE_NAME = BINARY ?', [$table])->fetch_row();
        if ($meta === null || strtoupper((string) $meta[0]) !== $engine || $meta[1] !== 'utf8mb4_unicode_520_ci') {
            throw new FourcmsSetupFailure('verification');
        }
        $actual = [];
        foreach ($db->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $row) {
            $actual[$row['Key_name']][(int) $row['Seq_in_index']] = [$row['Column_name'], $row['Sub_part'] === null ? null : (int) $row['Sub_part'], (int) $row['Non_unique']];
        }
        ksort($actual, SORT_STRING);
        foreach ($actual as &$index) {
            ksort($index, SORT_NUMERIC);
        }
        unset($index);
        if ($actual !== $indexes) {
            throw new FourcmsSetupFailure('verification');
        }
    }
}

function fourcmsSetupConfig(array $values, #[SensitiveParameter] string $password): string
{
    $content = "<?php\n\n// Local configuration for 4images 1.11 with 4cms.\n";
    $variables = ['db_servertype' => 'mysqli', 'db_host' => fourcmsSetupHost($values), 'db_name' => $values['db_name'],
        'db_user' => $values['db_user'], 'db_password' => $password, 'table_prefix' => $values['table_prefix']];
    foreach ($variables as $name => $value) {
        $content .= '$' . $name . ' = ' . var_export($value, true) . ";\n";
    }
    $content .= "\ndate_default_timezone_set(" . var_export($values['timezone'], true) . ");\n";
    if ($values['site_url'] !== '') {
        $content .= "define('FOURCMS_GALLERY_URL', " . var_export($values['site_url'], true) . ");\n";
    }
    return $content . "define('4IMAGES_ACTIVE', 1);\n?>";
}

function fourcmsSetupInstall(array $values, #[SensitiveParameter] string $dbPassword, #[SensitiveParameter] string $adminPassword): ?string
{
    $lock = @fopen(FOURCMS_SETUP_ROOT . '/install.php', 'rb');
    if ($lock === false || !@flock($lock, LOCK_EX | LOCK_NB)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new FourcmsSetupFailure('busy');
    }
    $staged = $db = null;
    $phase = '';
    try {
        fourcmsSetupConfirmAccess();
        if (fourcmsSetupConfigExists()) {
            throw new FourcmsSetupFailure('inactive');
        }
        $schema = fourcmsSetupSchema();
        if ($schema === null) {
            throw new FourcmsSetupFailure('requirements');
        }
        [$commands, $expected] = fourcmsSetupStatements($schema, $values['table_prefix']);
        $hash = password_hash($adminPassword, PASSWORD_ARGON2ID);
        $db = fourcmsSetupConnect($values, $dbPassword);
        if ((int) $db->query("SELECT GET_LOCK(SHA2(CONCAT('4cms:setup:', LOWER(DATABASE())), 256), 0)")->fetch_column() !== 1) {
            throw new FourcmsSetupFailure('busy');
        }
        if (fourcmsSetupTables($db, $values['table_prefix']) !== []) {
            throw new FourcmsSetupFailure('prefix');
        }
        if ((int) $db->execute_query("SELECT CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_520_ci = 'Guest'", [$values['admin_user']])->fetch_column() === 1) {
            throw new FourcmsSetupFailure('admin_user');
        }
        if (fourcmsSetupConfigExists()) {
            throw new FourcmsSetupFailure('config');
        }
        $content = fourcmsSetupConfig($values, $dbPassword);
        if ($values['automatic_config']) {
            $directory = fourcmsSetupStageDirectory();
            if ($directory === null || !fourcmsSetupCanPublish($directory)) {
                throw new FourcmsSetupFailure('config');
            }
            $staged = fourcmsSetupConfigStage($directory, $content);
        }
        $phase = 'schema';
        foreach ($commands as $command) {
            $db->query($command);
        }
        $phase = 'verify';
        $prefix = $values['table_prefix'];
        $settings = ['site_name' => $values['site_name'], 'site_email' => $values['admin_email'], 'language_dir' => $values['install_lang']];
        foreach ($settings as $key => $value) {
            $db->execute_query("UPDATE `{$prefix}settings` SET setting_value = ? WHERE setting_name = ?", [$value, $key]);
        }
        $db->execute_query("INSERT INTO `{$prefix}users` (user_id,user_level,user_name,user_password,user_email,user_activationkey,user_joindate)
            VALUES (-1,-1,'Guest','','',?,0),(1,9,?,?,?,?,?)",
            [bin2hex(random_bytes(16)), $values['admin_user'], $hash, $values['admin_email'], bin2hex(random_bytes(16)), time()]);
        fourcmsSetupVerify($db, $expected);
        if (fourcmsSetupTables($db, $prefix) !== array_fill_keys(array_keys($expected), 'BASE TABLE')) {
            throw new FourcmsSetupFailure('verification');
        }
        require_once FOURCMS_SETUP_ROOT . '/includes/fourcms-tag-schema.php';
        try {
            \Fourcms\TagSchema\install($db, $prefix);
        } catch (RuntimeException $error) {
            error_log('4cms tag schema installation failed: ' . $error->getMessage());
            throw new FourcmsSetupFailure('verification');
        }
        // Use the future application account to exercise required lock permissions.
        $locks = implode(' WRITE, ', array_map(static fn ($table) => "`$table`", array_keys($expected)));
        $db->query('LOCK TABLES ' . $locks . ' WRITE');
        try {
            $users = $db->query("SELECT user_id,user_level,user_name,user_password,user_email FROM `{$prefix}users` ORDER BY user_id")->fetch_all(MYSQLI_ASSOC);
            if (count($users) !== 2 || (int) $users[0]['user_id'] !== -1 || (int) $users[0]['user_level'] !== -1
                || $users[0]['user_name'] !== 'Guest' || (int) $users[1]['user_id'] !== 1 || (int) $users[1]['user_level'] !== 9
                || $users[1]['user_name'] !== $values['admin_user'] || $users[1]['user_email'] !== $values['admin_email']
                || !hash_equals($hash, $users[1]['user_password']) || !password_verify($adminPassword, $users[1]['user_password'])) {
                throw new FourcmsSetupFailure('verification');
            }
            foreach ($settings as $key => $value) {
                $stored = $db->execute_query("SELECT setting_value FROM `{$prefix}settings` WHERE setting_name = ?", [$key])->fetch_column();
                if ($stored !== $value) {
                    throw new FourcmsSetupFailure('verification');
                }
            }
            $phase = 'config';
            fourcmsSetupConfirmAccess();
            if (fourcmsSetupConfigExists() || ($staged !== null && !@link($staged, FOURCMS_SETUP_ROOT . '/config.php'))) {
                throw new FourcmsSetupFailure('config');
            }
        } finally {
            $db->query('UNLOCK TABLES');
        }
        return $staged === null ? $content : null;
    } catch (mysqli_sql_exception|FourcmsSetupFailure $error) {
        if ($phase !== '') {
            throw new FourcmsSetupFailure('partial', $phase);
        }
        throw $error instanceof FourcmsSetupFailure ? $error : new FourcmsSetupFailure('database');
    } finally {
        if ($db instanceof mysqli) {
            $db->close();
        }
        if ($staged !== null) {
            @unlink($staged);
        }
        fclose($lock);
    }
}
