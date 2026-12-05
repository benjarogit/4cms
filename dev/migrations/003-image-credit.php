<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 3 || !in_array($argv[1], ['--apply', '--check'], true) || !is_readable($argv[2])) {
    fwrite(STDERR, "Usage: php 003-image-credit.php --check|--apply /private/path/to/gallery/config.php\n"
        . "Back up the gallery database and stop writes before applying this migration.\n");
    exit(2);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require realpath($argv[2]);
    if (($db_servertype ?? null) !== 'mysqli' || !isset($db_host, $db_user, $db_password, $db_name, $table_prefix)
        || !preg_match('/\A[A-Za-z0-9_]{1,48}\z/', $table_prefix)) {
        throw new RuntimeException('Invalid 4cms database configuration.');
    }
    $db = new mysqli($db_host, $db_user, $db_password, $db_name);
    $missing = [];
    foreach (['images', 'images_temp'] as $suffix) {
        $table = $table_prefix . $suffix;
        $fields = $db->query("SHOW FULL COLUMNS FROM `$table` LIKE 'fourcms\\_credit'");
        $column = $fields->fetch_assoc();
        if ($column === null) {
            $missing[] = $table;
        } elseif ($column['Type'] !== 'char(64)' || $column['Collation'] !== 'ascii_bin'
            || $column['Null'] !== 'YES' || $column['Default'] !== null) {
            throw new RuntimeException('An incompatible fourcms_credit column exists. No schema changes were made.');
        }
    }
    if ($argv[1] === '--check') {
        echo $missing === [] ? "Image credit schema is ready.\n" : "Image credit migration can add the missing columns.\n";
        exit;
    }
    foreach ($missing as $table) {
        $db->query("ALTER TABLE `$table` ADD COLUMN fourcms_credit char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL");
    }
    echo "Image credit schema is ready.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof mysqli_sql_exception ? 'Database error ' . $error->getCode() . ".\n" : $error->getMessage() . "\n");
    exit(1);
}
