<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/patches/fourcms-tag-schema.php';

if ($argc !== 3 || !in_array($argv[1], ['--apply','--check'], true) || !is_file($argv[2])) {
    fwrite(STDERR, "Usage: php 002-tags.php --check|--apply /private/path/to/gallery/config.php\n"
        . "Back up the gallery database and stop writes before applying or resuming migration 002.\n");
    exit(2);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require realpath($argv[2]);
    if (($db_servertype ?? null) !== 'mysqli' || !isset($db_host,$db_user,$db_password,$db_name,$table_prefix)) {
        throw new RuntimeException('Invalid 4cms database configuration.');
    }
    $db = new mysqli($db_host, $db_user, $db_password, $db_name);
    $checkOnly = $argv[1] === '--check';
    \Fourcms\TagSchema\install($db, $table_prefix, $checkOnly);
    echo $checkOnly ? "Tag migration 002 schema preflight passed. No data or schema changes were made.\n"
        : "Tag migration 002 is ready.\n";
} catch (Throwable $error) {
    // Connection failures may include account or host details.
    fwrite(STDERR, $error instanceof mysqli_sql_exception ? 'Database error ' . $error->getCode() . ".\n" : $error->getMessage() . "\n");
    exit(1);
}
