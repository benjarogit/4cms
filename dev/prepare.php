<?php

declare(strict_types=1);

function removeStagingDirectory(string $path): void
{
    foreach (new FilesystemIterator($path) as $entry) {
        if ($entry->isDir() && !$entry->isLink()) {
            removeStagingDirectory($entry->getPathname());
        } else {
            unlink($entry->getPathname());
        }
    }

    rmdir($path);
}

function prepare(string $archivePath, bool $verifyOnly): void
{
    $baseline = json_decode(file_get_contents(__DIR__ . '/baseline.json'), true, flags: JSON_THROW_ON_ERROR);
    if (!is_file($archivePath) || !is_readable($archivePath)) {
        throw new RuntimeException('Provide the path to a readable local 4images 1.11 ZIP.');
    }

    $archive = file_get_contents($archivePath, length: $baseline['archiveBytes'] + 1);
    if ($archive === false || strlen($archive) !== $baseline['archiveBytes']
        || hash('sha256', $archive) !== $baseline['archiveSha256']) {
        throw new RuntimeException('The ZIP does not match the supported 4images 1.11 archive.');
    }
    if ($verifyOnly) {
        fwrite(STDOUT, "Verified 4images 1.11 ZIP.\n");
        return;
    }
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Enable the PHP zip extension for staging.');
    }

    $local = dirname(__DIR__) . '/.local';
    if (is_link($local) || (!is_dir($local) && !mkdir($local, 0700) && !is_dir($local))) {
        throw new RuntimeException('Could not open a private .local directory.');
    }

    $lockPath = $local . '/prepare.lock';
    if (is_link($lockPath) || (file_exists($lockPath) && !is_file($lockPath))) {
        throw new RuntimeException('The preparation lock must be a regular file.');
    }
    $lock = fopen($lockPath, 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Could not acquire the preparation lock.');
    }

    try {
        $site = $local . '/site';
        if (file_exists($site) || is_link($site)) {
            throw new RuntimeException('The local site already exists. Its files were preserved.');
        }

        $stage = $local . '/prepare-' . bin2hex(random_bytes(12));
        if (!mkdir($stage, 0700)) {
            throw new RuntimeException('Could not create the staging directory.');
        }
        try {
            // Extract the exact bytes verified above. The original path is never reopened.
            $snapshot = $stage . '/original.zip';
            if (file_put_contents($snapshot, $archive) !== strlen($archive)) {
                throw new RuntimeException('Could not stage the verified ZIP.');
            }
            $zip = new ZipArchive();
            if ($zip->open($snapshot, ZipArchive::CHECKCONS | ZipArchive::RDONLY) !== true) {
                throw new RuntimeException('Could not open the staged ZIP.');
            }
            try {
                if (!$zip->extractTo($stage)) {
                    throw new RuntimeException('Could not extract the staged ZIP.');
                }
            } finally {
                $zip->close();
            }

            $env = $local . '/compose.env';
            if (is_link($env) || (file_exists($env) && !is_file($env))) {
                throw new RuntimeException('The local Compose environment path is not a regular file.');
            }
            if (!file_exists($env)) {
                $credentials = "MARIADB_DATABASE=fourcms\nMARIADB_USER=fourcms\n"
                    . 'MARIADB_PASSWORD=' . bin2hex(random_bytes(24)) . "\n"
                    . 'MARIADB_ROOT_PASSWORD=' . bin2hex(random_bytes(24)) . "\n";
                $stagedEnv = $stage . '/compose.env';
                if (file_put_contents($stagedEnv, $credentials) !== strlen($credentials)
                    || !chmod($stagedEnv, 0600) || !rename($stagedEnv, $env)) {
                    throw new RuntimeException('Could not write the private Compose environment file.');
                }
            } else {
                $credentials = file_get_contents($env, length: 256);
                $mode = fileperms($env);
                $pattern = '/\AMARIADB_DATABASE=fourcms\nMARIADB_USER=fourcms\n'
                    . 'MARIADB_PASSWORD=[a-f0-9]{48}\nMARIADB_ROOT_PASSWORD=[a-f0-9]{48}\n\z/';
                if ($credentials === false || $mode === false || ($mode & 0077) !== 0
                    || !preg_match($pattern, $credentials)) {
                    throw new RuntimeException('The existing Compose credentials do not match the private local format.');
                }
            }
            if (!rename($stage . '/4images', $site)) {
                throw new RuntimeException('Could not activate the local baseline.');
            }
        } finally {
            removeStagingDirectory($stage);
        }
    } finally {
        fclose($lock);
    }

    fwrite(STDOUT, "Prepared the local 4images baseline and Compose credentials.\n");
}

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc < 2 || $argc > 3 || ($argc === 3 && $argv[2] !== '--verify')) {
    fwrite(STDERR, "Usage: php dev/prepare.php ORIGINAL.zip [--verify]\n");
    exit(2);
}

try {
    prepare($argv[1], $argc === 3);
} catch (RuntimeException | JsonException $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
