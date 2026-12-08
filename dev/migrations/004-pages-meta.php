<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 3 || !in_array($argv[1], ['--check', '--apply'], true) || !is_readable($argv[2])) {
    fwrite(STDERR, "Usage: php 004-pages-meta.php --check|--apply /private/path/to/gallery/config.php\n"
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
    $table = $table_prefix . 'pages';
    $expected = [
        'page_meta_title_en' => "varchar(255) NOT NULL DEFAULT ''",
        'page_meta_description_en' => "varchar(320) NOT NULL DEFAULT ''",
        'page_meta_title_de' => "varchar(255) NOT NULL DEFAULT ''",
        'page_meta_description_de' => "varchar(320) NOT NULL DEFAULT ''",
        'page_social_image' => "varchar(2048) NOT NULL DEFAULT ''",
    ];
    $missing = [];
    foreach ($expected as $column => $definition) {
        $fields = $db->query("SHOW FULL COLUMNS FROM `$table` LIKE '" . $db->real_escape_string($column) . "'");
        $current = $fields->fetch_assoc();
        $type = strtolower((string) ($current['Type'] ?? ''));
        $wanted = strtolower(substr($definition, 0, (int) strpos($definition, ' ')));
        if ($current === null) {
            $missing[$column] = $definition;
        } elseif ($type !== $wanted || $current['Null'] !== 'NO' || $current['Default'] !== '') {
            throw new RuntimeException("An incompatible $column column exists. No schema changes were made.");
        }
    }
    if ($argv[1] === '--check') {
        echo $missing === [] ? "Page metadata schema is ready.\n" : "Page metadata migration can add the missing columns.\n";
        exit;
    }
    foreach ($missing as $column => $definition) {
        $db->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
    echo "Page metadata schema is ready.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof mysqli_sql_exception
        ? 'Database error ' . $error->getCode() . ': ' . $error->getMessage() . "\n"
        : $error->getMessage() . "\n");
    exit(1);
}
